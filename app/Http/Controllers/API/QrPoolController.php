<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use App\Models\Aset;

class QrPoolController extends Controller
{
    private function rekamLog(string $action_type, string $catatan, $aset_id = null): void
    {
        if (Schema::hasTable('assignment_revision_logs')) {
            DB::table('assignment_revision_logs')->insert([
                'assignment_id'    => null,
                'aset_id'          => $aset_id,
                'action_type'      => $action_type,
                'actor_id'         => Auth::id(),
                'actor_nama'       => Auth::user()->nama ?? Auth::user()->name ?? 'Sistem',
                'progress_percent' => 100,
                'catatan'          => $catatan,
                'created_at'       => now(),
            ]);
        }
    }

    private function rekamActivityLogQr(string $event, string $description, ?int $qrId, array $properties = []): void
    {
        if (Schema::hasTable('activity_log')) {
            DB::table('activity_log')->insert([
                'log_name'     => 'qr_pool',
                'description'  => $description,
                'subject_type' => 'App\\Models\\QrPool',
                'subject_id'   => $qrId,
                'causer_type'  => 'App\\Models\\User',
                'causer_id'    => Auth::id(),
                'properties'   => json_encode($properties, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                'event'        => $event,
                'created_at'   => now(),
                'updated_at'   => now(),
            ]);
        }
    }

    public function index(Request $request): JsonResponse
    {
        $query = DB::table('qr_pool')
            ->leftJoin('users', 'qr_pool.generated_by', '=', 'users.id')
            ->leftJoin('aset', 'qr_pool.aset_id', '=', 'aset.id')
            ->select(
                'qr_pool.id',
                'qr_pool.kode_qr',
                'qr_pool.status',
                'qr_pool.catatan',
                'qr_pool.generated_at',
                'qr_pool.aset_id',
                'users.nama as nama_pembuat',
                'aset.no_sap as aset_no_sap',
                'aset.no_aset as aset_no_accounting'
            );

        if ($request->filled('status')) {
            $query->where('qr_pool.status', strtolower(trim($request->status)));
        }

        if ($request->filled('search')) {
            $keyword = '%' . trim($request->search) . '%';
            $query->where(function ($q) use ($keyword) {
                $q->where('qr_pool.kode_qr', 'like', $keyword)
                  ->orWhere('qr_pool.catatan', 'like', $keyword)
                  ->orWhere('users.nama', 'like', $keyword);
            });
        }

        $qrList = $query->orderByDesc('qr_pool.generated_at')->get();

        $stats = [
            'total'  => DB::table('qr_pool')->count(),
            'kosong' => DB::table('qr_pool')->where('status', 'kosong')->count(),
            'terisi' => DB::table('qr_pool')->where('status', 'terisi')->count(),
        ];

        return response()->json([
            'success' => true,
            'stats'   => $stats,
            'data'    => $qrList,
        ], 200);
    }

    public function store(Request $request): JsonResponse
    {
        $request->validate([
            'mode'           => 'required|in:manual,range,campuran',
            'catatan'        => 'nullable|string|max:255',
            'kode_manual'    => 'required_if:mode,manual|nullable|array',
            'kode_manual.*'  => 'nullable|string|max:100',
            'range_dari'     => 'required_if:mode,range|nullable|array',
            'range_dari.*'   => 'required_if:mode,range|nullable|integer|min:1',
            'range_sampai'   => 'required_if:mode,range|nullable|array',
            'range_sampai.*' => 'required_if:mode,range|nullable|integer|min:1',
            'range_padding'  => 'nullable|array',
            'range_padding.*'=> 'nullable|integer|min:1|max:10',
        ]);

        $semuaKode = [];

        if (in_array($request->mode, ['manual', 'campuran']) && $request->filled('kode_manual')) {
            foreach ($request->kode_manual as $kode) {
                $k = trim($kode);
                if ($k !== '') {
                    $semuaKode[] = strtoupper($k);
                }
            }
        }

        if (in_array($request->mode, ['range', 'campuran']) && $request->filled('range_dari')) {
            $dariArr   = (array) $request->range_dari;
            $sampaiArr = (array) $request->range_sampai;
            $padArr    = (array) ($request->range_padding ?? []);

            foreach ($dariArr as $idx => $valDari) {
                $dari    = (int) $valDari;
                $sampai  = (int) ($sampaiArr[$idx] ?? 0);
                $padding = (int) ($padArr[$idx] ?? 3);

                if (!$dari || !$sampai || $dari > $sampai) continue;

                if (($sampai - $dari + 1) > 1000) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Rentang nomor terlalu besar (maksimal 1.000 QR per range).',
                    ], 422);
                }

                for ($i = $dari; $i <= $sampai; $i++) {
                    $semuaKode[] = str_pad($i, $padding, '0', STR_PAD_LEFT);
                }
            }
        }

        if (empty($semuaKode)) {
            return response()->json([
                'success' => false,
                'message' => 'Tidak ada kode Nomor IT valid yang dimasukkan.',
            ], 422);
        }

        $semuaKode = array_values(array_unique($semuaKode));

        $sudahAda = DB::table('qr_pool')
            ->whereIn('kode_qr', $semuaKode)
            ->pluck('kode_qr')
            ->toArray();

        if (!empty($sudahAda)) {
            $previewDuplikat = implode(', ', array_slice($sudahAda, 0, 5));
            return response()->json([
                'success' => false,
                'message' => "Nomor IT berikut sudah terdaftar: {$previewDuplikat}",
            ], 422);
        }

        $now    = now();
        $userId = Auth::id();
        $rows   = [];

        foreach ($semuaKode as $kode) {
            $rows[] = [
                'kode_qr'      => $kode,
                'aset_id'      => null,
                'generated_by' => $userId,
                'generated_at' => $now,
                'status'       => 'kosong',
                'catatan'      => $request->catatan,
                'created_at'   => $now,
                'updated_at'   => $now,
            ];
        }

        $totalGenerated = count($rows);

        DB::transaction(function () use ($rows, $semuaKode, $totalGenerated, $request) {
            DB::table('qr_pool')->insert($rows);

            $actorNama  = Auth::user()->nama ?? Auth::user()->name ?? 'Sistem';
            $previewStr = implode(', ', array_slice($semuaKode, 0, 5)) . ($totalGenerated > 5 ? ' ...' : '');
            $catatanLog = "Mobile API: Generate {$totalGenerated} Nomor IT baru ({$previewStr}) via mode {$request->mode} oleh {$actorNama}.";

            $this->rekamLog('tambah_qr_pool', $catatanLog);
            $this->rekamActivityLogQr(
                'created',
                "Generate {$totalGenerated} Nomor IT baru ({$previewStr}) via Mobile",
                null,
                [
                    'attributes' => [
                        'jumlah_qr' => $totalGenerated,
                        'mode'      => strtoupper($request->mode),
                        'kode_qr'   => $previewStr,
                        'status'    => 'KOSONG',
                        'catatan'   => $request->catatan ?: '—',
                    ],
                ]
            );
        });

        return response()->json([
            'success' => true,
            'message' => "Berhasil generate {$totalGenerated} Nomor IT baru!",
        ], 201);
    }

    public function destroy($id): JsonResponse
    {
        $qr = DB::table('qr_pool')->where('id', $id)->first();

        if (!$qr) {
            return response()->json([
                'success' => false,
                'message' => 'Nomor IT tidak ditemukan.',
            ], 404);
        }

        if ($qr->status === 'terisi') {
            return response()->json([
                'success' => false,
                'message' => 'Nomor IT sudah terhubung dengan aset aktif dan tidak boleh dihapus.',
            ], 422);
        }

        DB::transaction(function () use ($qr, $id) {
            $actorNama = Auth::user()->nama ?? Auth::user()->name ?? 'Sistem';

            $this->rekamLog('hapus_qr_pool', "Mobile API: Menghapus Nomor IT [{$qr->kode_qr}] oleh {$actorNama}.");
            $this->rekamActivityLogQr(
                'deleted',
                "Penghapusan Nomor IT [{$qr->kode_qr}] dari QR Pool via Mobile oleh {$actorNama}",
                (int) $id,
                [
                    'old' => [
                        'kode_qr' => $qr->kode_qr,
                        'status'  => strtoupper($qr->status),
                        'catatan' => $qr->catatan ?: '—',
                    ],
                ]
            );

            DB::table('qr_pool')->where('id', $id)->delete();
        });

        return response()->json([
            'success' => true,
            'message' => "Nomor IT {$qr->kode_qr} berhasil dihapus.",
        ], 200);
    }

    public function asetDetail($asetId): JsonResponse
    {
        $aset = Aset::with(['attributes'])->find($asetId);

        if (!$aset) {
            return response()->json([
                'success' => false,
                'message' => 'Data unit aset tidak ditemukan.',
            ], 404);
        }

        $spesifikasi = [];
        if ($aset->attributes) {
            foreach ($aset->attributes as $attr) {
                $name = str_replace(['spec_', '_'], ['', ' '], strtolower($attr->attribute_name));
                $val  = trim($attr->attribute_value ?? '');
                if ($val !== '' && $val !== '-') {
                    $spesifikasi[ucwords($name)] = $val;
                }
            }
        }

        $dok = DB::table('dokumentasi_aset')
            ->where('aset_id', $aset->id)
            ->whereNotNull('url_foto')
            ->latest('id')
            ->first();

        return response()->json([
            'success'     => true,
            'id'          => $aset->id,
            'no_aset'     => $aset->no_aset ?? '—',
            'no_sap'      => $aset->no_sap ?? '—',
            'status'      => str_replace('_', ' ', $aset->status ?? 'ready'),
            'kondisi'     => $dok->kondisi ?? 'Baik',
            'spesifikasi' => $spesifikasi,
        ], 200);
    }
}