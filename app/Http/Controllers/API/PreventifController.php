<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Aset;
use App\Models\User;
use App\Services\LocalAlertService;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Carbon\Carbon;

class PreventifController extends Controller
{
    private function rekamLog(string $action_type, string $catatan, $aset_id = null, $assignment_id = null): void
    {
        if (Schema::hasTable('assignment_revision_logs')) {
            DB::table('assignment_revision_logs')->insert([
                'assignment_id'    => $assignment_id,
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

    private function rekamActivityLogPreventif(string $event, string $description, ?int $recordId, array $properties = []): void
    {
        if (Schema::hasTable('activity_log')) {
            DB::table('activity_log')->insert([
                'log_name'     => 'preventif',
                'description'  => '[Mobile] ' . $description,
                'subject_type' => 'App\\Models\\PreventifRecord',
                'subject_id'   => $recordId,
                'causer_type'  => 'App\\Models\\User',
                'causer_id'    => Auth::id(),
                'properties'   => json_encode($properties, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                'event'        => $event,
                'created_at'   => now(),
                'updated_at'   => now(),
            ]);
        }
    }

    private function kirimAlertPreventifRoles(array $roles, string $judul, string $pesan, array $payload = [], ?int $excludeUserId = null): void
    {
        try {
            if (class_exists(LocalAlertService::class)) {
                app(LocalAlertService::class)->sendToRoles(
                    $roles,
                    'preventif',
                    $judul,
                    $pesan,
                    $payload,
                    null,
                    $excludeUserId
                );
            }
        } catch (\Throwable $e) {
            Log::error('[LocalAlert API Preventif] Gagal kirim ke role: ' . $e->getMessage());
        }
    }

    private function kirimAlertPreventifUser(?User $user, string $judul, string $pesan, array $payload = [], ?int $actorId = null): void
    {
        try {
            if ($user && (int) $user->id !== (int) $actorId && class_exists(LocalAlertService::class)) {
                app(LocalAlertService::class)->sendToUser(
                    $user,
                    'preventif',
                    $judul,
                    $pesan,
                    $payload
                );
            }
        } catch (\Throwable $e) {
            Log::error('[LocalAlert API Preventif] Gagal kirim ke user: ' . $e->getMessage());
        }
    }

    private function resolveLokasiName($val): string
    {
        if (empty($val) || $val === '-' || $val === '—') return '';

        if (is_numeric($val)) {
            if (Schema::hasTable('master_lokasi')) {
                $nama = DB::table('master_lokasi')->where('id', $val)->value('nama_lokasi')
                     ?? DB::table('master_lokasi')->where('id', $val)->value('nama');
                if ($nama) return trim($nama);
            }
            if (Schema::hasTable('master_wilayah')) {
                $nama = DB::table('master_wilayah')->where('id', $val)->value('nama_wilayah');
                if ($nama) return trim($nama);
            }
            if (Schema::hasTable('locations')) {
                $nama = DB::table('locations')->where('id', $val)->value('name')
                     ?? DB::table('locations')->where('id', $val)->value('nama');
                if ($nama) return trim($nama);
            }
        }

        return trim((string) $val);
    }

    private function resolveDepartemenName($val): string
    {
        if (empty($val) || $val === '-' || $val === '—') return '';

        if (is_numeric($val)) {
            if (Schema::hasTable('master_departemen')) {
                $nama = DB::table('master_departemen')->where('id', $val)->value('nama_departemen')
                     ?? DB::table('master_departemen')->where('id', $val)->value('nama');
                if ($nama) return trim($nama);
            }
            if (Schema::hasTable('departments')) {
                $nama = DB::table('departments')->where('id', $val)->value('name');
                if ($nama) return trim($nama);
            }
        }

        return trim((string) $val);
    }

    private function resolveSubDepartemenName($val): string
    {
        if (empty($val) || $val === '-' || $val === '—') return '';

        if (is_numeric($val)) {
            if (Schema::hasTable('master_sub_departemen')) {
                $nama = DB::table('master_sub_departemen')->where('id', $val)->value('nama_sub_departemen')
                     ?? DB::table('master_sub_departemen')->where('id', $val)->value('nama');
                if ($nama) return trim($nama);
            }
        }

        return trim((string) $val);
    }

    private function resolveHolderData($aset): array
    {
        $pemakai = '';
        $dept    = '';
        $subDept = '';
        $lokasi  = '';

        if (Schema::hasTable('distribution_items')) {
            $distItem = DB::table('distribution_items')
                ->where('aset_id', $aset->id)
                ->orderBy('id', 'desc')
                ->first();

            if ($distItem) {
                $lokasi  = $distItem->lokasi_tujuan ?? $distItem->lokasi_ruang ?? $distItem->lokasi ?? $distItem->ruang ?? '';
                $pemakai = $distItem->nama_penerima ?? $distItem->penerima ?? $distItem->user_penerima ?? '';
                $dept    = $distItem->departemen_tujuan ?? $distItem->departemen ?? $distItem->dept ?? '';
                $subDept = $distItem->sub_departemen_tujuan ?? $distItem->sub_departemen ?? $distItem->divisi ?? '';
            }
        }

        if (empty($lokasi) || empty($pemakai)) {
            foreach (['distributions', 'distribution'] as $tblDist) {
                if (Schema::hasTable($tblDist)) {
                    $dist = DB::table($tblDist)
                        ->where('aset_id', $aset->id)
                        ->orderBy('id', 'desc')
                        ->first();

                    if ($dist) {
                        if (empty($pemakai)) {
                            if (!empty($dist->user_id_penerima) || !empty($dist->user_id) || !empty($dist->penerima_id)) {
                                $u = User::find($dist->user_id_penerima ?? $dist->user_id ?? $dist->penerima_id);
                                if ($u) $pemakai = $u->nama ?? $u->name ?? '';
                            }
                            if (empty($pemakai)) {
                                $pemakai = $dist->nama_penerima ?? $dist->penerima ?? $dist->nama_pengguna ?? '';
                            }
                        }

                        if (empty($dept)) {
                            $dept = $dist->departemen_tujuan ?? $dist->departemen ?? $dist->dept ?? '';
                        }

                        if (empty($subDept)) {
                            $subDept = $dist->sub_departemen_tujuan ?? $dist->sub_departemen ?? $dist->divisi ?? '';
                        }

                        if (empty($lokasi)) {
                            $lokasi = $dist->lokasi_tujuan
                                   ?? $dist->lokasi_ruang
                                   ?? $dist->lokasi
                                   ?? $dist->ruang
                                   ?? $dist->lokasi_id
                                   ?? $dist->wilayah ?? '';
                        }

                        if (!empty($pemakai) && !empty($lokasi)) {
                            break;
                        }
                    }
                }
            }
        }

        if ((empty($pemakai) || empty($lokasi)) && Schema::hasTable('perpindahan_aset')) {
            $mutasi = DB::table('perpindahan_aset')
                ->where('aset_id', $aset->id)
                ->orderBy('id', 'desc')
                ->first();

            if ($mutasi) {
                if (empty($pemakai)) {
                    if (!empty($mutasi->user_id_penerima) || !empty($mutasi->user_id)) {
                        $u = User::find($mutasi->user_id_penerima ?? $mutasi->user_id);
                        if ($u) $pemakai = $u->nama ?? $u->name ?? '';
                    }
                    if (empty($pemakai)) {
                        $pemakai = $mutasi->nama_penerima ?? $mutasi->penerima ?? $mutasi->nama_pengguna ?? '';
                    }
                }
                if (empty($dept)) {
                    $dept = $mutasi->departemen_tujuan ?? $mutasi->departemen ?? $mutasi->nama_departemen ?? '';
                }
                if (empty($subDept)) {
                    $subDept = $mutasi->sub_departemen_tujuan ?? $mutasi->sub_departemen ?? $mutasi->divisi ?? '';
                }
                if (empty($lokasi)) {
                    $lokasi = $mutasi->lokasi_tujuan
                           ?? $mutasi->lokasi_ruang
                           ?? $mutasi->lokasi
                           ?? $mutasi->nama_lokasi
                           ?? $mutasi->ruang ?? '';
                }
            }
        }

        if ((empty($pemakai) || empty($lokasi)) && Schema::hasTable('assignments')) {
            $assign = DB::table('assignments')
                ->where('aset_id', $aset->id)
                ->orderBy('id', 'desc')
                ->first();

            if ($assign) {
                if (empty($pemakai)) {
                    if (!empty($assign->user_id) || !empty($assign->pic_id) || !empty($assign->penerima_id)) {
                        $u = User::find($assign->penerima_id ?? $assign->user_id ?? $assign->pic_id);
                        if ($u) $pemakai = $u->nama ?? $u->name ?? '';
                    }
                    if (empty($pemakai)) {
                        $pemakai = $assign->nama_penerima ?? $assign->penerima ?? $assign->nama_pengguna ?? '';
                    }
                }
                if (empty($dept)) {
                    $dept = $assign->departemen ?? $assign->dept ?? '';
                }
                if (empty($subDept)) {
                    $subDept = $assign->sub_departemen ?? $assign->divisi ?? '';
                }
                if (empty($lokasi)) {
                    $lokasi = $assign->lokasi ?? $assign->lokasi_ruang ?? $assign->ruang ?? '';
                }
            }
        }

        if (Schema::hasTable('asset_attributes')) {
            if (empty($lokasi)) {
                $lokasiAttr = DB::table('asset_attributes')
                    ->where('aset_id', $aset->id)
                    ->where(function ($q) {
                        $q->whereRaw('LOWER(attribute_name) LIKE ?', ['%lokasi%'])
                          ->orWhereRaw('LOWER(attribute_name) LIKE ?', ['%ruang%'])
                          ->orWhereRaw('LOWER(attribute_name) LIKE ?', ['%wilayah%']);
                    })
                    ->value('attribute_value');
                if ($lokasiAttr) $lokasi = $lokasiAttr;
            }

            if (empty($subDept)) {
                $subAttr = DB::table('asset_attributes')
                    ->where('aset_id', $aset->id)
                    ->where(function ($q) {
                        $q->whereRaw('LOWER(attribute_name) LIKE ?', ['%sub%dept%'])
                          ->orWhereRaw('LOWER(attribute_name) LIKE ?', ['%divisi%']);
                    })
                    ->value('attribute_value');
                if ($subAttr) $subDept = $subAttr;
            }
        }

        if (empty($pemakai)) $pemakai = $aset->nama_pengguna ?? $aset->current_holder ?? $aset->user ?? $aset->pic ?? '';
        if (empty($dept))    $dept    = $aset->departemen ?? $aset->dept ?? '';
        if (empty($subDept)) $subDept = $aset->sub_departemen ?? $aset->divisi ?? '';
        if (empty($lokasi))  $lokasi  = $aset->lokasi_ruang ?? $aset->ruang ?? $aset->lokasi_aset ?? $aset->wilayah ?? '';

        $resolvedLokasi  = $this->resolveLokasiName($lokasi);
        $resolvedDept    = $this->resolveDepartemenName($dept);
        $resolvedSubDept = $this->resolveSubDepartemenName($subDept);

        return [
            'pemakai'  => !empty(trim($pemakai)) ? trim($pemakai) : 'User Terdaftar',
            'dept'     => !empty($resolvedDept) ? $resolvedDept : 'Operasional',
            'sub_dept' => !empty($resolvedSubDept) ? $resolvedSubDept : '',
            'lokasi'   => !empty($resolvedLokasi) ? $resolvedLokasi : 'Belum Ditentukan',
        ];
    }

    public function index(Request $request): JsonResponse
    {
        $query = DB::table('preventif_records')
            ->join('aset', 'preventif_records.aset_id', '=', 'aset.id')
            ->leftJoin('master_pt_pemilik', 'aset.pt_pemilik_id', '=', 'master_pt_pemilik.id')
            ->select(
                'preventif_records.*',
                'aset.no_aset',
                'aset.no_sap',
                'aset.rfid_code',
                'aset.hostname',
                'aset.nomor_garansi',
                'master_pt_pemilik.nama_pt as pt_pemilik_nama'
            );

        if ($request->filled('filter_status')) {
            $query->where('preventif_records.status', $request->filter_status);
        }

        if ($request->filled('search')) {
            $q = '%' . trim($request->search) . '%';
            $query->where(function ($sub) use ($q) {
                $sub->where('aset.no_aset', 'like', $q)
                    ->orWhere('aset.rfid_code', 'like', $q)
                    ->orWhere('aset.no_sap', 'like', $q)
                    ->orWhere('aset.hostname', 'like', $q)
                    ->orWhere('preventif_records.pemakai_nama', 'like', $q)
                    ->orWhere('preventif_records.teknisi_nama', 'like', $q)
                    ->orWhere('preventif_records.lokasi_ruang', 'like', $q);
            });
        }

        if ($request->filled('tanggal')) {
            $query->whereDate('preventif_records.tanggal_pelaksanaan', $request->tanggal);
        }

        $riwayat = $query->orderByDesc('preventif_records.id')->get();

        $asetIdsTanpaGaransi = $riwayat
            ->filter(fn($r) => empty($r->nomor_garansi) || in_array($r->nomor_garansi, ['—', '-']))
            ->pluck('aset_id')
            ->unique()
            ->toArray();

        $garansiMap = [];
        if (!empty($asetIdsTanpaGaransi)) {
            $garansiMap = DB::table('asset_attributes')
                ->whereIn('aset_id', $asetIdsTanpaGaransi)
                ->where(function ($q) {
                    $q->whereRaw('LOWER(TRIM(attribute_name)) = ?', ['nomor_garansi'])
                      ->orWhereRaw('LOWER(TRIM(attribute_name)) = ?', ['garansi'])
                      ->orWhereRaw('LOWER(attribute_name) LIKE ?', ['%garansi%']);
                })
                ->whereNotNull('attribute_value')
                ->where('attribute_value', '!=', '')
                ->where('attribute_value', '!=', '—')
                ->pluck('attribute_value', 'aset_id')
                ->toArray();
        }

        $currentUserId = (int) Auth::id();
        $currentRole   = strtolower(Auth::user()->role ?? '');

        $riwayat->transform(function ($row) use ($garansiMap, $currentUserId, $currentRole) {
            if (empty($row->nomor_garansi) || in_array($row->nomor_garansi, ['—', '-'])) {
                $row->nomor_garansi = $garansiMap[$row->aset_id] ?? '—';
            }
            $row->lokasi_ruang   = $this->resolveLokasiName($row->lokasi_ruang) ?: '—';
            $row->departemen     = $this->resolveDepartemenName($row->departemen) ?: '—';
            $row->sub_departemen = $row->sub_departemen ?? '';
            $row->status         = $row->status ?? 'selesai';

            $row->can_ajukan_batal     = ($row->status === 'selesai') && ((int) ($row->teknisi_id ?? 0) === $currentUserId);
            $row->can_konfirmasi_batal = ($row->status === 'menunggu_batal') && in_array($currentRole, ['supervisor', 'admin'], true);

            return $row;
        });

        return response()->json([
            'success' => true,
            'data'    => $riwayat,
        ], 200);
    }

    public function searchTerdistribusi(Request $request): JsonResponse
    {
        $q = trim($request->get('q', ''));
        if (strlen($q) < 2) {
            return response()->json(['success' => true, 'data' => []], 200);
        }

        $items = Aset::with(['attributes', 'ptPemilik'])
            ->where('status', 'terdistribusi')
            ->whereNotIn(DB::raw('LOWER(status)'), ['dijual', 'liquidated'])
            ->where(function ($sq) {
                $sq->whereNull('disposisi')
                   ->orWhereNotIn(DB::raw('LOWER(disposisi)'), ['dijual', 'liquidated']);
            })
            ->where(function ($query) use ($q) {
                $query->where('rfid_code', 'like', "%{$q}%")
                      ->orWhere('no_aset', 'like', "%{$q}%")
                      ->orWhere('no_sap', 'like', "%{$q}%")
                      ->orWhere('hostname', 'like', "%{$q}%");
            })
            ->limit(15)
            ->get()
            ->map(function ($aset) {
                $attrs = $aset->attributes->mapWithKeys(
                    fn($a) => [strtolower(trim($a->attribute_name)) => $a->attribute_value]
                );
                $brand = $attrs->get('brand', '');
                $tipe  = $attrs->get('tipe', '');
                $namaBarang = trim($brand . ' ' . $tipe) ?: 'Perangkat IT';
                $holder = $this->resolveHolderData($aset);

                return [
                    'id'          => $aset->id,
                    'no_aset'     => $aset->no_aset,
                    'rfid_code'   => $aset->rfid_code ?? '—',
                    'no_sap'      => $aset->no_sap ?? '—',
                    'hostname'    => $aset->hostname ?: '—',
                    'nama_barang' => $namaBarang,
                    'pemakai'     => $holder['pemakai'],
                    'departemen'  => $holder['dept'],
                    'sub_dept'    => $holder['sub_dept'],
                    'lokasi'      => $holder['lokasi'],
                ];
            });

        return response()->json([
            'success' => true,
            'data'    => $items,
        ], 200);
    }

    public function formMaster($asetId): JsonResponse
    {
        $aset = Aset::with(['attributes', 'ptPemilik'])->find($asetId);
        if (!$aset) {
            return response()->json(['success' => false, 'message' => 'Aset tidak ditemukan.'], 404);
        }

        if (in_array(strtolower($aset->status ?? ''), ['dijual', 'liquidated'], true) ||
            in_array(strtolower($aset->disposisi ?? ''), ['dijual', 'liquidated'], true)) {
            return response()->json([
                'success' => false,
                'message' => "Unit [{$aset->no_aset}] sudah berstatus final (Terjual/Liquidated) dan tidak dapat dilakukan preventive maintenance.",
            ], 403);
        }

        $attrs = $aset->attributes->mapWithKeys(
            fn($a) => [strtolower(trim($a->attribute_name)) => $a->attribute_value]
        );
        $namaTipeBarang = trim($attrs->get('brand', '') . ' ' . $attrs->get('tipe', '')) ?: 'Desktop / Laptop Maintenance';
        $holder = $this->resolveHolderData($aset);

        $checklists = DB::table('master_preventive_table')
            ->where('is_active', true)
            ->orderBy('urutan', 'asc')
            ->get()
            ->groupBy('task');

        return response()->json([
            'success' => true,
            'aset' => [
                'id'          => $aset->id,
                'no_aset'     => $aset->no_aset,
                'rfid_code'   => $aset->rfid_code ?? '—',
                'hostname'    => $aset->hostname ?: '—',
                'nama_barang' => $namaTipeBarang,
                'pemakai'     => $holder['pemakai'],
                'departemen'  => $holder['dept'],
                'sub_dept'    => $holder['sub_dept'],
                'lokasi'      => $holder['lokasi'],
            ],
            'checklists' => $checklists,
        ], 200);
    }

    public function store(Request $request): JsonResponse
    {
        $request->validate([
            'aset_id'             => 'required|exists:aset,id',
            'pemakai_nama'        => 'required|string',
            'departemen'          => 'required|string',
            'lokasi_ruang'        => 'required|string',
            'tanggal_pelaksanaan' => 'required|date',
            'check'               => 'required|array',
            'check.*'             => 'required|in:ok,repair,na',
            'catatan_kondisi'     => 'nullable|string',
        ]);

        try {
            DB::transaction(function () use ($request) {
                $aset = DB::table('aset')->where('id', $request->aset_id)->lockForUpdate()->first();
                if ($aset && (in_array(strtolower($aset->status ?? ''), ['dijual', 'liquidated'], true) ||
                              in_array(strtolower($aset->disposisi ?? ''), ['dijual', 'liquidated'], true))) {
                    throw new \DomainException("Gagal: Unit [{$aset->no_aset}] sudah berstatus final (Terjual/Liquidated).");
                }

                $insertData = [
                    'aset_id'             => $request->aset_id,
                    'no_dokumen'          => null,
                    'no_ref'              => '2100208103.C.11.01.005.F04',
                    'pemakai_nama'        => trim($request->pemakai_nama),
                    'departemen'          => trim($request->departemen),
                    'lokasi_ruang'        => trim($request->lokasi_ruang),
                    'tanggal_pelaksanaan' => $request->tanggal_pelaksanaan,
                    'catatan_kondisi'     => $request->catatan_kondisi,
                    'status'              => 'selesai',
                    'teknisi_id'          => Auth::id(),
                    'teknisi_nama'        => Auth::user()->nama ?? Auth::user()->name ?? 'Teknisi TS',
                    'created_at'          => now(),
                    'updated_at'          => now(),
                ];

                if ($request->filled('sub_departemen') && Schema::hasColumn('preventif_records', 'sub_departemen')) {
                    $insertData['sub_departemen'] = trim($request->sub_departemen);
                }

                $recordId = DB::table('preventif_records')->insertGetId($insertData);

                $masterItems = DB::table('master_preventive_table')
                    ->whereIn('id', array_keys($request->check))
                    ->get()
                    ->keyBy('id');

                foreach ($request->check as $itemId => $statusCek) {
                    if (isset($masterItems[$itemId])) {
                        DB::table('preventif_record_items')->insert([
                            'preventif_record_id' => $recordId,
                            'task'                => $masterItems[$itemId]->task,
                            'deskripsi'           => $masterItems[$itemId]->deskripsi,
                            'status_cek'          => $statusCek,
                            'created_at'          => now(),
                            'updated_at'          => now(),
                        ]);
                    }
                }

                $noAsetTeks     = $aset->no_aset ?? $aset->rfid_code ?? '-';
                $catatanTeknisi = !empty($request->catatan_kondisi) ? $request->catatan_kondisi : 'Pemeriksaan rutin berkala';
                $actorNama      = Auth::user()->nama ?? Auth::user()->name ?? 'Teknisi TS';

                $catatanLog = "Preventive Maintenance #{$recordId} selesai: Aset {$noAsetTeks} (Pemakai: {$request->pemakai_nama}) | Lokasi: {$request->lokasi_ruang} | Catatan: \"{$catatanTeknisi}\" | Oleh: {$actorNama}.";
                $this->rekamLog('submit_preventif_checklist', $catatanLog, $request->aset_id);

                $this->rekamActivityLogPreventif(
                    'created',
                    "Pelaksanaan Preventive Maintenance unit {$noAsetTeks} ({$request->pemakai_nama})",
                    $recordId,
                    [
                        'attributes' => [
                            'no_aset'             => $noAsetTeks,
                            'hostname'            => $aset->hostname ?? '—',
                            'pemakai'             => trim($request->pemakai_nama),
                            'departemen'          => trim($request->departemen),
                            'lokasi'              => trim($request->lokasi_ruang),
                            'tanggal_pelaksanaan' => $request->tanggal_pelaksanaan,
                            'status'              => 'SELESAI',
                        ],
                    ]
                );
            });
        } catch (\DomainException $de) {
            return response()->json([
                'success' => false,
                'message' => $de->getMessage(),
            ], 422);
        }

        return response()->json([
            'success' => true,
            'message' => 'Form Preventive Maintenance berhasil disimpan.',
        ], 201);
    }

    public function ajukanBatal(Request $request, $id): JsonResponse
    {
        $request->validate([
            'alasan_batal' => 'required|string|max:1000',
        ], [
            'alasan_batal.required' => 'Alasan pembatalan preventive wajib diisi!',
        ]);

        return DB::transaction(function () use ($request, $id) {
            $record = DB::table('preventif_records')->where('id', $id)->lockForUpdate()->first();

            if (!$record) {
                return response()->json(['success' => false, 'message' => 'Data preventive tidak ditemukan.'], 404);
            }

            if ((int) $record->teknisi_id !== (int) Auth::id()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Akses ditolak! Pembatalan hanya dapat diajukan oleh personil yang menginput preventive ini.',
                ], 403);
            }

            if (($record->status ?? 'selesai') === 'dibatalkan') {
                return response()->json(['success' => false, 'message' => 'Data preventive ini sudah berstatus dibatalkan.'], 422);
            }

            if (($record->status ?? '') === 'menunggu_batal') {
                return response()->json([
                    'success' => false,
                    'message' => 'Pembatalan untuk record ini sudah diajukan dan sedang menunggu konfirmasi Supervisor.',
                ], 422);
            }

            $user       = Auth::user();
            $actorNama  = $user->nama ?? $user->name ?? 'Teknisi';
            $aset       = DB::table('aset')->where('id', $record->aset_id)->first();
            $noAset     = $aset->no_aset ?? ('ID #' . $record->aset_id);
            $alasanTrim = trim($request->alasan_batal);

            $updateData = [
                'status'     => 'menunggu_batal',
                'updated_at' => now(),
            ];
            if (Schema::hasColumn('preventif_records', 'alasan_batal')) {
                $updateData['alasan_batal'] = $alasanTrim;
            }
            if (Schema::hasColumn('preventif_records', 'requested_batal_by')) {
                $updateData['requested_batal_by'] = $user->id;
            }
            if (Schema::hasColumn('preventif_records', 'requested_batal_nama')) {
                $updateData['requested_batal_nama'] = $actorNama;
            }
            if (Schema::hasColumn('preventif_records', 'requested_batal_at')) {
                $updateData['requested_batal_at'] = now();
            }

            DB::table('preventif_records')->where('id', $id)->update($updateData);

            $this->rekamLog(
                'request_batal_preventif',
                "Pengajuan pembatalan preventive #{$id} [Aset {$noAset}] diajukan oleh penginput ({$actorNama}). Alasan: \"{$alasanTrim}\". Menunggu approval Supervisor/Admin.",
                $record->aset_id
            );

            $this->rekamActivityLogPreventif(
                'updated',
                "Pengajuan pembatalan preventive unit {$noAset} oleh {$actorNama}",
                (int) $id,
                [
                    'old' => [
                        'no_aset' => $noAset,
                        'status'  => 'SELESAI',
                    ],
                    'attributes' => [
                        'no_aset'      => $noAset,
                        'status'       => 'MENUNGGU_BATAL',
                        'alasan_batal' => $alasanTrim,
                    ],
                ]
            );

            $this->kirimAlertPreventifRoles(
                ['supervisor', 'admin'],
                'Pengajuan Pembatalan Preventive',
                "Unit {$noAset} diajukan batal oleh {$actorNama}. Alasan: {$alasanTrim}",
                ['id' => (int) $id, 'aset_id' => $record->aset_id],
                (int) $user->id
            );

            return response()->json([
                'success' => true,
                'message' => "Pengajuan pembatalan unit [{$noAset}] berhasil dikirim. Menunggu konfirmasi Supervisor / Admin.",
            ], 200);
        });
    }

    public function konfirmasiBatal(Request $request, $id): JsonResponse
    {
        $userRole = strtolower(Auth::user()->role ?? '');
        if (!in_array($userRole, ['supervisor', 'admin'])) {
            return response()->json([
                'success' => false,
                'message' => 'Akses ditolak! Hanya Supervisor atau Admin yang berhak menyetujui pembatalan.',
            ], 403);
        }

        $request->validate([
            'keputusan' => 'required|in:acc,tolak',
            'catatan'   => 'nullable|string|max:1000',
        ]);

        return DB::transaction(function () use ($request, $id) {
            $record = DB::table('preventif_records')->where('id', $id)->lockForUpdate()->first();

            if (!$record) {
                return response()->json(['success' => false, 'message' => 'Data preventive tidak ditemukan.'], 404);
            }

            if (($record->status ?? '') !== 'menunggu_batal') {
                return response()->json(['success' => false, 'message' => 'Record ini tidak sedang dalam antrean pengajuan pembatalan.'], 422);
            }

            $approver  = Auth::user();
            $actorNama = $approver->nama ?? $approver->name ?? 'Supervisor';
            $aset      = DB::table('aset')->where('id', $record->aset_id)->first();
            $noAset    = $aset->no_aset ?? ('ID #' . $record->aset_id);
            $penginput = User::find($record->teknisi_id);

            if ($request->keputusan === 'acc') {
                $catatanAcc = $request->catatan ?: 'Disetujui oleh Supervisor/Admin';
                $updateAcc = [
                    'status'     => 'dibatalkan',
                    'updated_at' => now(),
                ];
                if (Schema::hasColumn('preventif_records', 'approved_batal_by')) {
                    $updateAcc['approved_batal_by'] = $approver->id;
                }
                if (Schema::hasColumn('preventif_records', 'approved_batal_nama')) {
                    $updateAcc['approved_batal_nama'] = $actorNama;
                }
                if (Schema::hasColumn('preventif_records', 'approved_batal_at')) {
                    $updateAcc['approved_batal_at'] = now();
                }
                if (Schema::hasColumn('preventif_records', 'catatan_approval_batal')) {
                    $updateAcc['catatan_approval_batal'] = $catatanAcc;
                }

                DB::table('preventif_records')->where('id', $id)->update($updateAcc);

                $this->rekamLog(
                    'acc_batal_preventif',
                    "Supervisor ({$actorNama}) menyetujui pembatalan preventive #{$id} [Aset {$noAset}]. Catatan: {$catatanAcc}.",
                    $record->aset_id
                );

                $this->rekamActivityLogPreventif(
                    'updated',
                    "Persetujuan pembatalan preventive unit {$noAset} oleh {$actorNama}",
                    (int) $id,
                    [
                        'old' => [
                            'no_aset' => $noAset,
                            'status'  => 'MENUNGGU_BATAL',
                        ],
                        'attributes' => [
                            'no_aset'            => $noAset,
                            'status'             => 'DIBATALKAN',
                            'catatan_supervisor' => $catatanAcc,
                        ],
                    ]
                );

                $this->kirimAlertPreventifUser(
                    $penginput,
                    'Pembatalan Preventive Disetujui',
                    "Pembatalan preventive unit {$noAset} disetujui oleh {$actorNama}.",
                    ['id' => (int) $id, 'aset_id' => $record->aset_id],
                    (int) $approver->id
                );

                return response()->json([
                    'success' => true,
                    'message' => "Pembatalan preventive unit [{$noAset}] disetujui (Status: Dibatalkan).",
                ], 200);
            }

            $catatanTolak = $request->catatan ?: 'Data preventive tetap dipertahankan.';
            $updateTolak = [
                'status'     => 'selesai',
                'updated_at' => now(),
            ];
            if (Schema::hasColumn('preventif_records', 'approved_batal_by')) {
                $updateTolak['approved_batal_by'] = $approver->id;
            }
            if (Schema::hasColumn('preventif_records', 'approved_batal_nama')) {
                $updateTolak['approved_batal_nama'] = $actorNama;
            }
            if (Schema::hasColumn('preventif_records', 'approved_batal_at')) {
                $updateTolak['approved_batal_at'] = now();
            }
            if (Schema::hasColumn('preventif_records', 'catatan_approval_batal')) {
                $updateTolak['catatan_approval_batal'] = 'Penolakan pembatalan: ' . $catatanTolak;
            }

            DB::table('preventif_records')->where('id', $id)->update($updateTolak);

            $this->rekamLog(
                'tolak_batal_preventif',
                "Supervisor ({$actorNama}) menolak pengajuan pembatalan preventive #{$id} [Aset {$noAset}]. Data maintenance tetap aktif.",
                $record->aset_id
            );

            $this->rekamActivityLogPreventif(
                'updated',
                "Penolakan pembatalan preventive unit {$noAset} oleh {$actorNama}",
                (int) $id,
                [
                    'old' => [
                        'no_aset' => $noAset,
                        'status'  => 'MENUNGGU_BATAL',
                    ],
                    'attributes' => [
                        'no_aset'            => $noAset,
                        'status'             => 'SELESAI',
                        'catatan_supervisor' => $catatanTolak,
                    ],
                ]
            );

            $this->kirimAlertPreventifUser(
                $penginput,
                'Pembatalan Preventive Ditolak',
                "Pengajuan pembatalan preventive unit {$noAset} ditolak oleh {$actorNama}. Data tetap berlaku.",
                ['id' => (int) $id, 'aset_id' => $record->aset_id],
                (int) $approver->id
            );

            return response()->json([
                'success' => true,
                'message' => "Pengajuan pembatalan unit [{$noAset}] ditolak. Data preventive tetap sah.",
            ], 200);
        });
    }

    public function getDetail($id): JsonResponse
    {
        $record = DB::table('preventif_records')
            ->join('aset', 'preventif_records.aset_id', '=', 'aset.id')
            ->leftJoin('master_pt_pemilik', 'aset.pt_pemilik_id', '=', 'master_pt_pemilik.id')
            ->select(
                'preventif_records.*',
                'aset.no_aset',
                'aset.no_sap',
                'aset.rfid_code',
                'aset.hostname',
                'aset.nomor_garansi',
                'master_pt_pemilik.nama_pt as pt_pemilik_nama'
            )
            ->where('preventif_records.id', $id)
            ->first();

        if (!$record) {
            return response()->json(['success' => false, 'message' => 'Data tidak ditemukan.'], 404);
        }

        if (empty($record->nomor_garansi) || in_array($record->nomor_garansi, ['—', '-'])) {
            $record->nomor_garansi = DB::table('asset_attributes')
                ->where('aset_id', $record->aset_id)
                ->where(function ($q) {
                    $q->whereRaw('LOWER(TRIM(attribute_name)) = ?', ['nomor_garansi'])
                      ->orWhereRaw('LOWER(TRIM(attribute_name)) = ?', ['garansi'])
                      ->orWhereRaw('LOWER(attribute_name) LIKE ?', ['%garansi%']);
                })
                ->whereNotNull('attribute_value')
                ->where('attribute_value', '!=', '')
                ->where('attribute_value', '!=', '—')
                ->value('attribute_value') ?? '—';
        }

        $record->lokasi_ruang = $this->resolveLokasiName($record->lokasi_ruang) ?: '—';
        $record->departemen   = $this->resolveDepartemenName($record->departemen) ?: '—';
        $record->status       = strtolower($record->status ?? 'selesai');

        $items = DB::table('preventif_record_items')
            ->where('preventif_record_id', $id)
            ->orderBy('id', 'asc')
            ->get()
            ->groupBy('task');

        $logs = [];
        $waktuSubmit = !empty($record->created_at)
            ? Carbon::parse($record->created_at)->format('d M Y H:i')
            : (!empty($record->tanggal_pelaksanaan) ? Carbon::parse($record->tanggal_pelaksanaan)->format('d M Y') : '—');
        $tglPelaksanaanFmt = !empty($record->tanggal_pelaksanaan)
            ? Carbon::parse($record->tanggal_pelaksanaan)->format('d M Y')
            : '—';

        $logs[] = [
            'status_activity' => 'PELAKSANAAN PREVENTIVE (CHECKLIST SELESAI)',
            'badge_type'      => 'success',
            'formatted_time'  => $waktuSubmit,
            'actor_name'      => $record->teknisi_nama ?? 'Teknisi TS',
            'notes'           => "Pemeriksaan rutin dilakukan pada tanggal {$tglPelaksanaanFmt} untuk pemegang {$record->pemakai_nama} ({$record->departemen} - {$record->lokasi_ruang})."
                               . (!empty($record->catatan_kondisi) ? " Catatan: \"{$record->catatan_kondisi}\"" : ''),
        ];

        if (!empty($record->requested_batal_at) || !empty($record->requested_batal_nama) || in_array($record->status, ['menunggu_batal', 'dibatalkan'], true)) {
            $waktuReqBatal = !empty($record->requested_batal_at)
                ? Carbon::parse($record->requested_batal_at)->format('d M Y H:i')
                : (!empty($record->updated_at) ? Carbon::parse($record->updated_at)->format('d M Y H:i') : '—');

            $logs[] = [
                'status_activity' => 'PENGAJUAN PEMBATALAN PREVENTIVE',
                'badge_type'      => 'warning',
                'formatted_time'  => $waktuReqBatal,
                'actor_name'      => $record->requested_batal_nama ?? $record->teknisi_nama ?? 'Penginput',
                'notes'           => !empty($record->alasan_batal)
                    ? "Mengajukan pembatalan dokumen preventive. Alasan: \"{$record->alasan_batal}\""
                    : 'Mengajukan pembatalan dokumen preventive.',
            ];
        }

        if (!empty($record->approved_batal_at) || !empty($record->approved_batal_nama) || $record->status === 'dibatalkan') {
            $waktuAppr = !empty($record->approved_batal_at)
                ? Carbon::parse($record->approved_batal_at)->format('d M Y H:i')
                : (!empty($record->updated_at) ? Carbon::parse($record->updated_at)->format('d M Y H:i') : '—');

            $isAcc = ($record->status === 'dibatalkan');
            $logs[] = [
                'status_activity' => $isAcc ? 'PEMBATALAN DISETUJUI (DIBATALKAN)' : 'PENGAJUAN PEMBATALAN DITOLAK (TETAP SAH)',
                'badge_type'      => $isAcc ? 'danger' : 'info',
                'formatted_time'  => $waktuAppr,
                'actor_name'      => $record->approved_batal_nama ?? 'Supervisor / Admin',
                'notes'           => !empty($record->catatan_approval_batal)
                    ? $record->catatan_approval_batal
                    : ($isAcc ? 'Pembatalan disetujui oleh Supervisor/Admin.' : 'Pengajuan pembatalan ditolak; dokumen preventive tetap berlaku.'),
            ];
        }

        return response()->json([
            'success' => true,
            'record'  => $record,
            'items'   => $items,
            'logs'    => $logs,
        ], 200);
    }
}