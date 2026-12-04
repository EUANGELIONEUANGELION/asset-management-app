<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Aset;
use App\Models\Assignment;
use App\Models\ServisRequest;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use App\Services\LocalAlertService;

class ServisController extends Controller
{
    /**
     * Helper wajib perekaman log aktivitas sistem ke assignment_revision_logs & Spatie activity_log
     */
    private function rekamLog(
        string $actionType,
        string $catatan,
        $asetId = null,
        $assignmentId = null,
        int $progressPercent = 100,
        ?int $subjectId = null,
        array $properties = [],
        string $event = 'updated'
    ): void {
        if (Schema::hasTable('assignment_revision_logs')) {
            DB::table('assignment_revision_logs')->insert([
                'assignment_id'    => $assignmentId,
                'aset_id'          => $asetId,
                'action_type'      => $actionType,
                'actor_id'         => Auth::id(),
                'actor_nama'       => Auth::user()->nama ?? Auth::user()->name ?? 'Sistem',
                'progress_percent' => $progressPercent,
                'catatan'          => $catatan,
                'created_at'       => now(),
            ]);
        }

        if (Schema::hasTable('activity_log')) {
            try {
                DB::table('activity_log')->insert([
                    'log_name'     => 'servis',
                    'description'  => $catatan,
                    'subject_type' => $subjectId ? 'App\\Models\\ServisRequest' : ($asetId ? 'App\\Models\\Aset' : null),
                    'subject_id'   => $subjectId ?? $asetId,
                    'causer_type'  => 'App\\Models\\User',
                    'causer_id'    => Auth::id(),
                    'properties'   => json_encode($properties, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                    'event'        => $event,
                    'created_at'   => now(),
                    'updated_at'   => now(),
                ]);
            } catch (\Throwable $e) {
                Log::error('[API Servis] Gagal insert ke activity_log: ' . $e->getMessage());
            }
        }
    }

    /**
     * Sinkronisasi kondisi fisik aset (aman / dengan_catatan) setelah selesai servis
     */
    private function sinkronKondisiFisikAset(int $asetId, string $statusAkhirBarang, ?string $detailKerusakan = null): void
    {
        if (!Schema::hasTable('asset_attributes')) {
            return;
        }

        $kondisiBaru = ($statusAkhirBarang === 'berhasil_diperbaiki') ? 'aman' : 'dengan_catatan';

        DB::table('asset_attributes')->updateOrInsert(
            ['aset_id' => $asetId, 'attribute_name' => 'kondisi'],
            ['attribute_value' => $kondisiBaru, 'updated_at' => now()]
        );

        if (!empty(trim((string) $detailKerusakan))) {
            DB::table('asset_attributes')->updateOrInsert(
                ['aset_id' => $asetId, 'attribute_name' => 'keterangan'],
                ['attribute_value' => trim($detailKerusakan), 'updated_at' => now()]
            );
        }
    }

    /**
     * Kirim notifikasi pesan via gateway WhatsApp menggunakan konfigurasi environment
     */
private function kirimWa(string $nomorTarget, string $pesan): void
{
    $nomor = preg_replace('/[^0-9]/', '', $nomorTarget);
    if ($nomor === '') {
        return;
    }

    try {
        app(LocalAlertService::class)->recordFromWhatsApp((string) $nomor, (string) $pesan);
    } catch (\Throwable $e) {
        Log::error('[LocalAlert] Gagal mencatat notifikasi in-app: ' . $e->getMessage());
    }

    try {
        if (class_exists(SendWhatsAppJob::class)) {
            SendWhatsAppJob::dispatch($nomor, $pesan)->afterCommit();
        }
    } catch (\Throwable $e) {
        Log::error('[WA Gateway] Gagal dispatch: ' . $e->getMessage());
    }
}

    /**
     * Format dan kirim notifikasi WhatsApp ke pemohon servis saat unit selesai diproses
     */
    private function kirimNotifikasiServisSelesai($servis, $aset, string $statusAkhir): void
    {
        if (empty($servis->kontak_pelapor)) {
            return;
        }

        $namaPelapor = $servis->nama_pelapor ?: 'Bapak/Ibu';
        $noAset      = $aset?->no_aset ?: '—';
        $hostname    = $aset?->hostname ? " ({$aset->hostname})" : '';
        $noWoli      = $servis->no_woli ? "\n• *No. Tiket Woli:* {$servis->no_woli}" : '';
        $infoVendor  = ($servis->jalur_servis === 'vendor' && $servis->nama_vendor)
            ? "\n• *Penanganan Vendor:* {$servis->nama_vendor}"
            : '';

        if ($statusAkhir === 'berhasil_diperbaiki') {
            $pesan = "🔔 *PEMBERITAHUAN SERVIS PERANGKAT SELESAI*\n\n"
                   . "Halo *{$namaPelapor}*,\n"
                   . "Perangkat IT yang Anda ajukan perbaikan telah *SELESAI DIPERBAIKI* dan dinyatakan siap digunakan kembali.\n\n"
                   . "• *Unit Aset:* {$noAset}{$hostname}{$noWoli}{$infoVendor}\n"
                   . "• *Detail Perbaikan:* " . ($servis->tindakan_perbaikan ?: 'Pemeriksaan & penanganan teknis tuntas') . "\n"
                   . "• *Kondisi Akhir:* Aman & Siap Digunakan\n\n"
                   . "📍 *Silakan mengambil unit perangkat di Ruang IT Support* pada jam operasional kerja.\n\n"
                   . "Terima kasih,\n_Tim IT Support & Maintenance_";
        } elseif ($statusAkhir === 'rusak_sebagian') {
            $catatanKhusus = $servis->catatan_rusak_sebagian ?: 'Fungsi tertentu mengalami penurunan.';
            $pesan = "⚠️ *PEMBERITAHUAN HASIL SERVIS (DENGAN CATATAN)*\n\n"
                   . "Halo *{$namaPelapor}*,\n"
                   . "Pemeriksaan teknis untuk perangkat Anda telah selesai dengan kondisi *DENGAN CATATAN / RUSAK SEBAGIAN* (unit masih dapat beroperasi dengan fungsi terbatas).\n\n"
                   . "• *Unit Aset:* {$noAset}{$hostname}{$noWoli}{$infoVendor}\n"
                   . "• *Detail Perbaikan:* " . ($servis->tindakan_perbaikan ?: 'Penanganan parsial') . "\n"
                   . "• *Detail Kerusakan:* {$catatanKhusus}\n\n"
                   . "📍 *Silakan mengambil/berkoordinasi dengan Ruang IT Support*.\n\n"
                   . "Terima kasih,\n_Tim IT Support & Maintenance_";
        } else {
            $pesan = "⚠️ *PEMBERITAHUAN HASIL SERVIS PERANGKAT*\n\n"
                   . "Halo *{$namaPelapor}*,\n"
                   . "Pemeriksaan teknis untuk perangkat Anda telah selesai dilakukan dengan hasil *RUSAK TOTAL* (tidak dapat diperbaiki/komponen kritis rusak permanen).\n\n"
                   . "• *Unit Aset:* {$noAset}{$hostname}{$noWoli}{$infoVendor}\n"
                   . "• *Catatan Teknis:* " . ($servis->tindakan_perbaikan ?: 'Kerusakan permanen') . "\n\n"
                   . "Terima kasih,\n_Tim IT Support & Maintenance_";
        }

        $this->kirimWa($servis->kontak_pelapor, $pesan);
    }

    /**
     * 1. Data Master Referensi Servis (Tim, PT Pemilik, Saran Checkpoint)
     */
    public function getMasterData(): JsonResponse
    {
        try {
            $timUsers = User::where('role', 'tim')
                ->orderBy('nama')
                ->get()
                ->map(fn($u) => [
                    'id'   => (int) $u->id,
                    'nama' => $u->nama ?? $u->name ?? 'Teknisi',
                    'role' => $u->role ?? 'tim',
                ]);

            $ptList = Schema::hasTable('master_pt_pemilik')
                ? DB::table('master_pt_pemilik')->where('is_active', true)->orderBy('nama_pt')->pluck('nama_pt')->values()
                : collect();

            $checkpoints = Schema::hasTable('master_servis_checkpoints')
                ? DB::table('master_servis_checkpoints')
                    ->where('is_active', true)
                    ->orderBy('nama_poin')
                    ->get(['id', 'nama_poin'])
                : collect([
                    ['id' => 0, 'nama_poin' => 'Diagnosis Komponen & Kerusakan Fisik'],
                    ['id' => 0, 'nama_poin' => 'Tindakan Servis / Penggantian Part'],
                    ['id' => 0, 'nama_poin' => 'Running Test & QC Sistem'],
                ]);

            return response()->json([
                'success'          => true,
                'tim_users'        => $timUsers,
                'pt_pemilik'       => $ptList,
                'saran_checkpoint' => $checkpoints,
            ]);
        } catch (\Throwable $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

    /**
     * 2. Simpan Master Checkpoint Baru dari Mobile
     */
    public function storeMasterCheckpoint(Request $request): JsonResponse
    {
        $request->validate(['nama_poin' => 'required|string|max:255']);
        $namaPoin = trim($request->nama_poin);

        if (!Schema::hasTable('master_servis_checkpoints')) {
            return response()->json(['success' => true, 'data' => ['id' => 0, 'nama_poin' => $namaPoin]]);
        }

        $record = DB::transaction(function () use ($namaPoin) {
            $exist = DB::table('master_servis_checkpoints')->where('nama_poin', $namaPoin)->first();
            if (!$exist) {
                $id = DB::table('master_servis_checkpoints')->insertGetId([
                    'nama_poin'  => $namaPoin,
                    'is_active'  => true,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
                $exist = (object) ['id' => $id, 'nama_poin' => $namaPoin];

                $actorNama = Auth::user()->nama ?? Auth::user()->name ?? 'Sistem';
                $this->rekamLog(
                    'tambah_master_checkpoint',
                    "Master Checkpoint Servis tambah: \"{$namaPoin}\" | Status: Aktif | Oleh: {$actorNama} via Mobile.",
                    null,
                    null,
                    100,
                    null,
                    ['attributes' => ['master' => 'master_servis_checkpoints', 'nama_poin' => $namaPoin]],
                    'created'
                );
            }
            return $exist;
        });

        return response()->json(['success' => true, 'data' => $record]);
    }

    /**
     * 3. Live Search Perangkat Lengkap (Identitas, PT, Spek, Pemegang, Guard Sedang Diservis)
     */
    public function searchAset(Request $request): JsonResponse
    {
        $q = trim((string) $request->input('q', ''));
        $query = Aset::with(['attributes', 'ptPemilik'])
            ->whereNotIn('status', ['draft', 'rusak_total', 'liquidated', 'terjual', 'nonaktif']);

        if ($q !== '') {
            $like = "%{$q}%";
            $query->where(function ($sub) use ($like) {
                $sub->where('no_aset', 'like', $like)
                    ->orWhere('no_sap', 'like', $like)
                    ->orWhere('rfid_code', 'like', $like)
                    ->orWhere('hostname', 'like', $like);
            });
        }

        $activeServisAsetIds = ServisRequest::whereIn('status_servis', ['menunggu_penugasan', 'dikerjakan', 'menunggu_verifikasi'])
            ->pluck('aset_id')
            ->toArray();

        $items = $query->latest('id')->limit(30)->get()->map(function ($aset) use ($activeServisAsetIds) {
            $attrs = $aset->attributes->mapWithKeys(
                fn($a) => [strtolower(trim($a->attribute_name)) => $a->attribute_value]
            );
            $brandTipe = trim(($attrs->get('brand', '') . ' ' . $attrs->get('tipe', '')));
            return [
                'id'              => (int) $aset->id,
                'no_aset'         => $aset->no_aset ?? '—',
                'no_sap'          => $aset->no_sap ?? '—',
                'rfid_code'       => $aset->rfid_code ?? '—',
                'hostname'        => $aset->hostname ?? '—',
                'kategori'        => strtoupper($attrs->get('jenis', 'DEVICE')),
                'nama_unit'       => $brandTipe !== '' ? $brandTipe : ($attrs->get('jenis', 'Device')),
                'pt_pemilik'      => $aset->ptPemilik?->nama_pt ?? '—',
                'status_aset'     => strtoupper($aset->status ?? '—'),
                'sedang_diservis' => in_array((int) $aset->id, $activeServisAsetIds, true),
                'pemakai'         => $attrs->get('nama_pengguna', $aset->nama_pengguna ?? '—'),
                'departemen'      => $attrs->get('departemen', $aset->departemen ?? '—'),
                'sub_departemen'  => $attrs->get('sub_departemen', ''),
                'lokasi'          => $attrs->get('lokasi_ruang', $aset->lokasi ?? '—'),
                'ruangan'         => $attrs->get('ruangan', ''),
                'processor'       => $attrs->get('spec_processor', $attrs->get('processor', '—')),
                'ram'             => $attrs->get('spec_ram', $attrs->get('ram', '—')),
                'storage'         => $attrs->get('spec_storage', $attrs->get('storage', '—')),
                'os'              => $attrs->get('spec_sistem_operasi', $attrs->get('os', '—')),
            ];
        });

        return response()->json(['success' => true, 'data' => $items]);
    }

    /**
     * 4. Auto-fill Info Pemakai, Departemen, Lokasi & Spesifikasi Aset
     */
    public function getAsetInfo(int $id): JsonResponse
    {
        try {
            $aset = Aset::with(['attributes', 'ptPemilik'])->findOrFail($id);

            $namaPemakai = '';
            $departemen  = '';
            $subDept     = '';
            $lokasi      = '';
            $ruangan     = '';
            $kontak      = '';

            foreach (['distributions', 'distribution'] as $tblDist) {
                if (Schema::hasTable($tblDist)) {
                    $dist = DB::table($tblDist)->where('aset_id', $aset->id)->orderBy('id', 'desc')->first();
                    if ($dist) {
                        if (!empty($dist->user_id_penerima) || !empty($dist->user_id) || !empty($dist->penerima_id)) {
                            $u = User::find($dist->user_id_penerima ?? $dist->user_id ?? $dist->penerima_id);
                            if ($u) {
                                $namaPemakai = $u->nama ?? $u->name ?? '';
                                $kontak      = $u->no_telepon ?? $u->telepon ?? '';
                            }
                        }
                        if ($namaPemakai === '') {
                            $namaPemakai = $dist->nama_penerima ?? $dist->penerima ?? $dist->nama_pengguna ?? '';
                        }
                        $departemen = $dist->departemen_tujuan ?? $dist->departemen ?? $dist->dept ?? '';
                        $subDept    = $dist->sub_departemen_tujuan ?? $dist->sub_departemen ?? '';
                        $lokasi     = $dist->lokasi_tujuan ?? $dist->lokasi_ruang ?? $dist->lokasi ?? $dist->wilayah ?? '';
                        $ruangan    = $dist->ruang ?? $dist->ruangan ?? '';
                        if ($kontak === '') {
                            $kontak = $dist->no_telepon ?? $dist->kontak ?? $dist->telepon ?? '';
                        }
                        break;
                    }
                }
            }

            if (($namaPemakai === '' || $lokasi === '') && Schema::hasTable('perpindahan_aset')) {
                $mutasi = DB::table('perpindahan_aset')->where('aset_id', $aset->id)->orderBy('id', 'desc')->first();
                if ($mutasi) {
                    if ($namaPemakai === '') {
                        if (!empty($mutasi->user_id_penerima) || !empty($mutasi->user_id)) {
                            $u = User::find($mutasi->user_id_penerima ?? $mutasi->user_id);
                            if ($u) {
                                $namaPemakai = $u->nama ?? $u->name ?? '';
                                if ($kontak === '') {
                                    $kontak = $u->no_telepon ?? $u->telepon ?? '';
                                }
                            }
                        }
                        if ($namaPemakai === '') {
                            $namaPemakai = $mutasi->nama_penerima ?? $mutasi->penerima ?? $mutasi->nama_pengguna ?? '';
                        }
                    }
                    if ($departemen === '') {
                        $departemen = $mutasi->departemen_tujuan ?? $mutasi->departemen ?? $mutasi->nama_departemen ?? '';
                    }
                    if ($subDept === '') {
                        $subDept = $mutasi->sub_departemen_tujuan ?? $mutasi->sub_departemen ?? '';
                    }
                    if ($lokasi === '') {
                        $lokasi = $mutasi->lokasi_tujuan ?? $mutasi->lokasi ?? $mutasi->nama_lokasi ?? $mutasi->lokasi_ruang ?? '';
                    }
                    if ($ruangan === '') {
                        $ruangan = $mutasi->ruang ?? $mutasi->ruangan ?? '';
                    }
                    if ($kontak === '') {
                        $kontak = $mutasi->no_telepon ?? $mutasi->kontak ?? $mutasi->telepon ?? '';
                    }
                }
            }

            $attrs = $aset->attributes ? $aset->attributes->mapWithKeys(
                fn($a) => [strtolower(trim($a->attribute_name)) => $a->attribute_value]
            ) : collect();

            if ($namaPemakai === '') {
                $namaPemakai = $attrs->get('nama_pengguna', $aset->nama_pengguna ?? $aset->current_holder ?? '');
            }
            if ($departemen === '') {
                $departemen = $attrs->get('departemen', $aset->departemen ?? $aset->current_department ?? '');
            }
            if ($lokasi === '') {
                $lokasi = $attrs->get('lokasi_ruang', $aset->lokasi ?? $aset->current_location ?? '');
            }

            if (is_numeric($departemen) && Schema::hasTable('master_departemen')) {
                $d = DB::table('master_departemen')->where('id', $departemen)->value('nama_departemen');
                if ($d) {
                    $departemen = $d;
                }
            }
            if (is_numeric($lokasi)) {
                if (Schema::hasTable('master_lokasi')) {
                    $l = DB::table('master_lokasi')->where('id', $lokasi)->value('nama_lokasi')
                      ?? DB::table('master_lokasi')->where('id', $lokasi)->value('nama');
                    if ($l) {
                        $lokasi = $l;
                    }
                } elseif (Schema::hasTable('master_wilayah')) {
                    $l = DB::table('master_wilayah')->where('id', $lokasi)->value('nama_wilayah');
                    if ($l) {
                        $lokasi = $l;
                    }
                }
            }

            return response()->json([
                'success'        => true,
                'pemakai'        => $namaPemakai,
                'departemen'     => $departemen,
                'sub_departemen' => $subDept ?: $attrs->get('sub_departemen', ''),
                'lokasi'         => $lokasi,
                'ruangan'        => $ruangan ?: $attrs->get('ruangan', ''),
                'kontak'         => $kontak,
                'pt_pemilik'     => $aset->ptPemilik?->nama_pt ?? '—',
                'spesifikasi'    => [
                    'processor' => $attrs->get('spec_processor', $attrs->get('processor', '—')),
                    'ram'       => $attrs->get('spec_ram', $attrs->get('ram', '—')),
                    'storage'   => $attrs->get('spec_storage', $attrs->get('storage', '—')),
                    'os'        => $attrs->get('spec_sistem_operasi', $attrs->get('os', '—')),
                ],
            ]);
        } catch (\Throwable $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 404);
        }
    }

    /**
     * 5. Daftar Tiket Servis & Summary Tab
     */
    public function listServis(Request $request): JsonResponse
    {
        $summary = [
            'antrean'    => ServisRequest::where('status_servis', 'menunggu_penugasan')->count(),
            'aktif'      => ServisRequest::where('status_servis', 'dikerjakan')->count(),
            'verifikasi' => ServisRequest::where('status_servis', 'menunggu_verifikasi')->count(),
            'riwayat'    => ServisRequest::whereIn('status_servis', ['selesai', 'rusak_total', 'batal'])->count(),
        ];

        $query = ServisRequest::with(['aset.attributes', 'aset.ptPemilik', 'assignment.receiver']);

        if ($request->filled('tab')) {
            $tab = $request->tab;
            if ($tab === 'antrean') {
                $query->where('status_servis', 'menunggu_penugasan');
            } elseif ($tab === 'aktif') {
                $query->where('status_servis', 'dikerjakan');
            } elseif ($tab === 'verifikasi') {
                $query->where('status_servis', 'menunggu_verifikasi');
            } elseif ($tab === 'riwayat') {
                $query->whereIn('status_servis', ['selesai', 'rusak_total', 'batal']);
            }
        }

        if ($request->filled('filter_pt')) {
            $ptNama = trim($request->filter_pt);
            $query->whereHas('aset.ptPemilik', fn($pq) => $pq->where('nama_pt', $ptNama));
        }

        if ($request->filled('keyword')) {
            $kw = '%' . trim($request->keyword) . '%';
            $query->where(function ($q) use ($kw) {
                $q->where('nama_pelapor', 'like', $kw)
                  ->orWhere('departemen_pelapor', 'like', $kw)
                  ->orWhere('no_woli', 'like', $kw)
                  ->orWhere('nama_vendor', 'like', $kw)
                  ->orWhereHas('aset', function ($aq) use ($kw) {
                      $aq->where('no_aset', 'like', $kw)
                         ->orWhere('no_sap', 'like', $kw)
                         ->orWhere('rfid_code', 'like', $kw)
                         ->orWhere('hostname', 'like', $kw);
                  });
            });
        }

        $records = $query->latest('id')->paginate((int) $request->input('per_page', 15));
        $now = now()->startOfDay();

        $transformed = $records->getCollection()->map(function ($row) use ($now) {
            $aset  = $row->aset;
            $attrs = $aset ? $aset->attributes->mapWithKeys(fn($a) => [strtolower(trim($a->attribute_name)) => $a->attribute_value]) : collect();
            $namaUnit = trim(($attrs->get('brand', '') . ' ' . $attrs->get('tipe', ''))) ?: ($attrs->get('jenis', 'Device'));

            $statusH1 = 'aman';
            $sisaHari = null;
            if ($row->tanggal_tenggat && in_array($row->status_servis, ['menunggu_penugasan', 'dikerjakan'], true)) {
                $tenggat  = Carbon::parse($row->tanggal_tenggat)->startOfDay();
                $sisaHari = (int) $now->diffInDays($tenggat, false);
                if ($sisaHari < 0) {
                    $statusH1 = 'terlambat';
                } elseif ($sisaHari <= 1) {
                    $statusH1 = 'kritis';
                }
            }

            $checkpoints = ($row->assignment_id && $row->jalur_servis !== 'vendor')
                ? DB::table('assignment_checkpoints')
                    ->where('assignment_id', $row->assignment_id)
                    ->get()
                    ->map(fn($cp) => [
                        'id'             => (int) $cp->id,
                        'nama_poin'      => (string) $cp->nama_poin,
                        'is_checked_tim' => (bool) $cp->is_checked_tim,
                        'is_checked_svp' => (bool) $cp->is_checked_svp,
                    ])->values()->toArray()
                : [];

            $fotoRaw = is_array($row->foto_pengerjaan)
                ? $row->foto_pengerjaan
                : (json_decode($row->foto_pengerjaan ?? '[]', true) ?: []);

            $fotoUrls = collect($fotoRaw)
                ->filter()
                ->map(fn($p) => str_starts_with((string) $p, 'http') ? $p : asset('storage/' . ltrim((string) $p, '/')))
                ->values()
                ->toArray();

            $namaPetugas = 'Belum Ditugaskan';
            if ($row->jalur_servis === 'vendor') {
                $namaPetugas = $row->nama_vendor ?: 'Vendor Pihak Ketiga';
            } elseif ($row->assignment?->receiver) {
                $namaPetugas = $row->assignment->receiver->nama ?? $row->assignment->receiver->name;
            }

            return [
                'id'                     => (int) $row->id,
                'assignment_id'          => (int) ($row->assignment_id ?? 0),
                'nama_pelapor'           => $row->nama_pelapor,
                'departemen_pelapor'     => $row->departemen_pelapor,
                'kontak_pelapor'         => $row->kontak_pelapor ?? '—',
                'keluhan'                => $row->keluhan,
                'no_woli'                => $row->no_woli ?? '—',
                'status_servis'          => $row->status_servis,
                'status_akhir_barang'    => $row->status_akhir_barang,
                'catatan_rusak_sebagian' => $row->catatan_rusak_sebagian,
                'tindakan_perbaikan'     => $row->tindakan_perbaikan ?? '—',
                'jalur_servis'           => $row->jalur_servis ?? 'internal',
                'nama_vendor'            => $row->nama_vendor ?? '—',
                'tanggal_tenggat'        => $row->tanggal_tenggat ? $row->tanggal_tenggat->format('d/m/Y') : '—',
                'tanggal_tenggat_raw'    => $row->tanggal_tenggat ? $row->tanggal_tenggat->format('Y-m-d') : '',
                'is_self_handled'        => ($row->jalur_servis === 'internal' && (int) ($row->assignment?->assigned_to ?? 0) === (int) ($row->assignment?->assigned_by ?? 0) && (int) ($row->assignment?->assigned_to ?? 0) > 0),
                'status_h1'              => $statusH1,
                'sisa_hari'              => $sisaHari,
                'petugas'                => $namaPetugas,
                'petugas_id'             => (int) ($row->assignment?->assigned_to ?? 0),
                'checkpoints'            => $checkpoints,
                'foto_pengerjaan'        => $fotoUrls,
                'no_aset'                => $aset?->no_aset ?? '—',
                'no_sap'                 => $aset?->no_sap ?? '—',
                'rfid_code'              => $aset?->rfid_code ?? '—',
                'hostname'               => $aset?->hostname ?? '—',
                'nama_unit'              => $namaUnit,
                'pt_pemilik'             => $aset?->ptPemilik?->nama_pt ?? '—',
            ];
        });

        return response()->json([
            'success'      => true,
            'summary'      => $summary,
            'data'         => $transformed,
            'current_page' => $records->currentPage(),
            'last_page'    => $records->lastPage(),
            'total'        => $records->total(),
        ]);
    }

    /**
     * 6. Detail Lengkap, Spesifikasi Hardware & Semua Riwayat Log Servis
     */
    public function detailLog(int $id): JsonResponse
    {
        $servis = ServisRequest::with([
            'aset.attributes',
            'aset.ptPemilik',
            'assignment.receiver',
            'assignment.sender',
            'assignment.checkpoints',
        ])->findOrFail($id);

        $aset = $servis->aset;
        $spesifikasi = [];
        if ($aset && $aset->attributes) {
            foreach ($aset->attributes as $attr) {
                if (!in_array(strtolower(trim($attr->attribute_name)), ['catatan_supervisor', 'jenis'], true)) {
                    $spesifikasi[] = [
                        'label' => ucwords(str_replace('_', ' ', $attr->attribute_name)),
                        'value' => $attr->attribute_value ?: '—',
                    ];
                }
            }
        }

        $logsQuery = DB::table('assignment_revision_logs');
        if ($servis->assignment_id) {
            $logsQuery->where('assignment_id', $servis->assignment_id);
        } elseif ($servis->aset_id) {
            $logsQuery->where('aset_id', $servis->aset_id)
                ->whereIn('action_type', ['assign', 'reassign', 'submit', 'return_acc', 'return_reject']);
        } else {
            $logsQuery->whereRaw('1 = 0');
        }

        $logs = $logsQuery->orderBy('created_at', 'desc')
            ->get()
            ->map(fn($log) => [
                'action_type'    => strtoupper(str_replace('_', ' ', $log->action_type ?? 'AKTIVITAS')),
                'actor_name'     => $log->actor_nama ?: 'Sistem',
                'notes'          => $log->catatan ?: null,
                'progress'       => $log->progress_percent ?? 0,
                'formatted_time' => Carbon::parse($log->created_at)->format('d M Y, H:i') . ' WIB',
            ])
            ->values();

        if ($logs->isEmpty() && Schema::hasTable('activity_log')) {
            $logs = DB::table('activity_log')
                ->where('log_name', 'servis')
                ->where('subject_id', $servis->id)
                ->orderBy('created_at', 'desc')
                ->get()
                ->map(function ($al) {
                    $actor = $al->causer_id ? (User::find($al->causer_id)?->nama ?? 'Sistem') : 'Sistem';
                    return [
                        'action_type'    => strtoupper($al->event ?? 'AKTIVITAS'),
                        'actor_name'     => $actor,
                        'notes'          => $al->description,
                        'progress'       => 100,
                        'formatted_time' => Carbon::parse($al->created_at)->format('d M Y, H:i') . ' WIB',
                    ];
                })
                ->values();
        }

        $checkpoints = [];
        if ($servis->jalur_servis !== 'vendor' && $servis->assignment && $servis->assignment->checkpoints) {
            $checkpoints = $servis->assignment->checkpoints->map(fn($cp) => [
                'nama_poin'      => $cp->nama_poin,
                'is_checked_tim' => (bool) $cp->is_checked_tim,
                'is_checked_svp' => (bool) $cp->is_checked_svp,
            ])->values();
        }

        $namaTeknisi = 'Belum Ditugaskan';
        if ($servis->jalur_servis === 'vendor') {
            $namaTeknisi = 'Vendor: ' . ($servis->nama_vendor ?: 'Pihak Ketiga');
        } elseif ($servis->assignment?->receiver) {
            $namaTeknisi = $servis->assignment->receiver->nama ?? $servis->assignment->receiver->name;
        }

        $fotoRaw = is_array($servis->foto_pengerjaan)
            ? $servis->foto_pengerjaan
            : (json_decode($servis->foto_pengerjaan ?? '[]', true) ?: []);

        $fotoUrls = collect($fotoRaw)
            ->filter()
            ->map(fn($p) => str_starts_with((string) $p, 'http') ? $p : asset('storage/' . ltrim((string) $p, '/')))
            ->values()
            ->toArray();

        return response()->json([
            'success' => true,
            'servis'  => [
                'id'                     => $servis->id,
                'nama_pelapor'           => $servis->nama_pelapor,
                'departemen_pelapor'     => $servis->departemen_pelapor,
                'kontak_pelapor'         => $servis->kontak_pelapor ?: '—',
                'keluhan'                => $servis->keluhan,
                'no_woli'                => $servis->no_woli ?: '—',
                'status_servis'          => strtoupper(str_replace('_', ' ', $servis->status_servis)),
                'status_akhir_barang'    => $servis->status_akhir_barang ? strtoupper(str_replace('_', ' ', $servis->status_akhir_barang)) : 'BELUM DITENTUKAN',
                'catatan_rusak_sebagian' => $servis->catatan_rusak_sebagian,
                'tindakan_perbaikan'     => $servis->tindakan_perbaikan ?: 'Belum ada tindakan yang diinputkan.',
                'jalur_servis'           => strtoupper($servis->jalur_servis ?? 'INTERNAL'),
                'nama_vendor'            => $servis->nama_vendor ?: '—',
                'tanggal_tenggat'        => $servis->tanggal_tenggat ? $servis->tanggal_tenggat->format('d/m/Y') : '—',
                'teknisi'                => $namaTeknisi,
                'foto_pengerjaan'        => $fotoUrls,
                'checkpoints'            => $checkpoints,
            ],
            'aset' => [
                'no_aset'       => $aset?->no_aset ?: '—',
                'no_sap'        => $aset?->no_sap ?: '—',
                'rfid_code'     => $aset?->rfid_code ?: '—',
                'hostname'      => $aset?->hostname ?: '—',
                'nomor_garansi' => $aset?->nomor_garansi ?: '—',
                'pt_pemilik'    => $aset?->ptPemilik?->nama_pt ?: '—',
                'status_aset'   => strtoupper(str_replace('_', ' ', $aset?->status ?: '—')),
            ],
            'spesifikasi' => $spesifikasi,
            'logs'        => $logs,
        ]);
    }

    /**
     * 7. Store Servis Mandiri (Internal & Vendor)
     */
    public function storeMandiri(Request $request): JsonResponse
    {
        $isVendor      = ($request->jalur_servis === 'vendor');
        $isSelfHandled = filter_var($request->input('is_self_handled', false), FILTER_VALIDATE_BOOLEAN);
        $isTim         = (strtolower(Auth::user()->role ?? '') === 'tim');

        $request->merge(['is_self_handled' => $isSelfHandled]);

        $request->validate([
            'aset_id'            => 'required|exists:aset,id',
            'nama_pelapor'       => 'required|string|max:255',
            'kontak_pelapor'     => 'nullable|string|max:50',
            'departemen_pelapor' => 'required|string|max:255',
            'sub_departemen'     => 'nullable|string|max:255',
            'lokasi_ruang'       => 'nullable|string|max:255',
            'keluhan'            => 'required|string|max:2000',
            'no_woli'            => 'nullable|string|max:100',
            'jalur_servis'       => 'required|in:internal,vendor',
            'nama_vendor'        => $isVendor ? 'required|string|max:255' : 'nullable|string|max:255',
            'assigned_to'        => (!$isVendor && !$isSelfHandled && !$isTim) ? 'required|exists:users,id' : 'nullable',
            'tanggal_tenggat'    => 'required|date',
            'checkpoints'        => 'nullable|array',
        ]);

        $aset = Aset::findOrFail($request->aset_id);

        $sudahAda = ServisRequest::where('aset_id', $aset->id)
            ->whereIn('status_servis', ['menunggu_penugasan', 'dikerjakan', 'menunggu_verifikasi'])
            ->exists();

        if ($sudahAda) {
            return response()->json([
                'success' => false,
                'message' => "Perangkat {$aset->no_aset} sedang dalam antrean atau proses servis aktif.",
            ], 422);
        }

        try {
            DB::transaction(function () use ($request, $aset, $isVendor, $isSelfHandled, $isTim) {
                $deptGabung = trim($request->departemen_pelapor);
                if ($request->filled('sub_departemen') && !str_contains($deptGabung, trim($request->sub_departemen))) {
                    $deptGabung .= ' (' . trim($request->sub_departemen) . ')';
                }

                $targetPetugasId = ($isVendor || $isSelfHandled || $isTim || empty($request->assigned_to))
                    ? Auth::id()
                    : (int) $request->assigned_to;

                $assignment = Assignment::create([
                    'aset_id'          => $aset->id,
                    'assigned_by'      => Auth::id(),
                    'assigned_to'      => $targetPetugasId,
                    'jenis_tugas'      => 'servis',
                    'status'           => 'dikerjakan',
                    'deskripsi'        => '[Servis Mandiri - ' . $request->nama_pelapor . ' / ' . $deptGabung . ']: ' . $request->keluhan,
                    'progress_percent' => 30,
                    'assigned_at'      => now(),
                ]);

                $servis = ServisRequest::create([
                    'aset_id'            => $aset->id,
                    'assignment_id'      => $assignment->id,
                    'nama_pelapor'       => trim($request->nama_pelapor),
                    'kontak_pelapor'     => $request->filled('kontak_pelapor') ? trim($request->kontak_pelapor) : null,
                    'departemen_pelapor' => $deptGabung,
                    'sub_departemen'     => $request->sub_departemen ? trim($request->sub_departemen) : null,
                    'lokasi_ruang'       => $request->lokasi_ruang ? trim($request->lokasi_ruang) : null,
                    'keluhan'            => trim($request->keluhan),
                    'no_woli'            => $request->filled('no_woli') ? trim($request->no_woli) : null,
                    'jalur_servis'       => $request->jalur_servis,
                    'nama_vendor'        => $isVendor ? trim($request->nama_vendor) : null,
                    'tanggal_tenggat'    => $request->tanggal_tenggat,
                    'status_servis'      => 'dikerjakan',
                    'foto_pengerjaan'    => [],
                ]);

                if (!$isVendor && !$isSelfHandled) {
                    $cps = $request->checkpoints ?? [
                        'Diagnosis Komponen & Kerusakan Fisik',
                        'Tindakan Servis / Penggantian Part',
                        'Running Test & QC Sistem',
                    ];

                    foreach ($cps as $cp) {
                        if (!empty(trim((string) $cp))) {
                            DB::table('assignment_checkpoints')->insert([
                                'assignment_id'  => $assignment->id,
                                'nama_poin'      => trim((string) $cp),
                                'is_checked_tim' => false,
                                'is_checked_svp' => false,
                                'created_at'     => now(),
                            ]);
                        }
                    }
                }

                Aset::where('id', $aset->id)->update(['status' => 'maintenance']);

                $namaActor  = Auth::user()->nama ?? Auth::user()->name ?? 'Petugas';
                $targetUser = User::find($targetPetugasId);
                if ($isVendor) {
                    $catatanLog = "Servis Vendor unit #{$aset->no_aset} didaftarkan oleh {$namaActor} ke rekanan: {$request->nama_vendor}. Tenggat: {$request->tanggal_tenggat} via Mobile.";
                } elseif ($isSelfHandled) {
                    $catatanLog = "Servis mandiri dibuat dan ditangani langsung oleh Supervisor ({$namaActor}) via Mobile.";
                } elseif ($isTim) {
                    $catatanLog = "Servis mandiri dibuat dan langsung dikerjakan mandiri oleh Tim ({$namaActor}) via Mobile.";
                } else {
                    $catatanLog = "Servis mandiri unit #{$aset->no_aset} ditugaskan ke " . ($targetUser->nama ?? 'Teknisi') . ". Tenggat: {$request->tanggal_tenggat} via Mobile.";
                }

                $this->rekamLog(
                    'assign',
                    $catatanLog,
                    $aset->id,
                    $assignment->id,
                    30,
                    $servis->id,
                    [
                        'attributes' => [
                            'no_aset'         => $aset->no_aset,
                            'no_sap'          => $aset->no_sap,
                            'nama_pelapor'    => $servis->nama_pelapor,
                            'jalur_servis'    => $servis->jalur_servis,
                            'nama_vendor'     => $servis->nama_vendor,
                            'assigned_to'     => $isVendor ? "Vendor: {$request->nama_vendor}" : ($targetUser?->nama ?? $namaActor),
                            'tanggal_tenggat' => $request->tanggal_tenggat,
                            'keluhan'         => $servis->keluhan,
                        ],
                    ],
                    'created'
                );

                if (!$isVendor && !$isSelfHandled && !$isTim && (int) $targetPetugasId !== (int) Auth::id()) {
                    if ($targetUser && $targetUser->no_telepon) {
                        $pesan = "🛠️ *PENUGASAN SERVIS BARU (INTERNAL)*\n\nHalo *{$targetUser->nama}*,\nAnda ditugaskan menangani perbaikan unit *{$aset->no_aset}* ({$aset->hostname}).\n• Pemakai: {$request->nama_pelapor} ({$deptGabung})\n• Kontak: " . ($request->kontak_pelapor ?: '-') . "\n• Keluhan: {$request->keluhan}\n• Tenggat: " . date('d-m-Y', strtotime($request->tanggal_tenggat));
                        $this->kirimWa($targetUser->no_telepon, $pesan);
                    }
                }
            });

            return response()->json([
                'success' => true,
                'message' => 'Servis baru berhasil didaftarkan dan masuk antrean pengerjaan.',
            ]);
        } catch (\Throwable $e) {
            Log::error('[API Servis] Store mandiri gagal: ' . $e->getMessage());
            return response()->json(['success' => false, 'message' => 'Gagal menyimpan: ' . $e->getMessage()], 500);
        }
    }

    /**
     * 8. Penugasan & Perubahan Penugasan teknisi/vendor dan checkpoint oleh Supervisor/Admin.
     * (Mendukung tiket masuk dari Portal Servis Publik maupun perubahan penugasan aktif)
     */
    public function assignPetugas(Request $request, int $id): JsonResponse
    {
        if (!in_array(strtolower(Auth::user()->role ?? ''), ['supervisor', 'admin', 'superadmin'], true)) {
            return response()->json(['success' => false, 'message' => 'Akses ditolak!'], 403);
        }

        $jalur         = strtolower(trim((string) $request->input('jalur_servis', 'internal')));
        $isVendor      = ($jalur === 'vendor');
        $isSelfHandled = filter_var($request->input('is_self_handled', false), FILTER_VALIDATE_BOOLEAN);

        $request->merge([
            'jalur_servis'    => $jalur,
            'is_self_handled' => $isSelfHandled,
        ]);

        $request->validate([
            'jalur_servis'    => 'required|in:internal,vendor',
            'nama_vendor'     => $isVendor ? 'required|string|max:255' : 'nullable|string|max:255',
            'assigned_to'     => ($isVendor || $isSelfHandled) ? 'nullable' : 'required|integer|exists:users,id',
            'is_self_handled' => 'nullable|boolean',
            'tanggal_tenggat' => 'required|date',
            'checkpoints'     => (!$isVendor && !$isSelfHandled) ? 'required|array|min:1' : 'nullable|array',
            'no_woli'         => 'nullable|string|max:100',
        ], [
            'nama_vendor.required'     => 'Nama rekanan vendor wajib diisi.',
            'assigned_to.required'     => 'Silakan pilih anggota tim lapangan terlebih dahulu.',
            'assigned_to.exists'       => 'Teknisi yang dipilih tidak ditemukan.',
            'tanggal_tenggat.required' => 'Tanggal tenggat wajib diisi.',
            'checkpoints.required'     => 'Minimal 1 checkpoint pengerjaan wajib diisi.',
        ]);

        try {
            return DB::transaction(function () use ($request, $id, $jalur, $isVendor, $isSelfHandled) {
                $servis = ServisRequest::lockForUpdate()->findOrFail($id);

                if (in_array($servis->status_servis, ['selesai', 'rusak_total', 'batal'], true)) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Tiket servis yang sudah ditutup tidak dapat diubah penugasannya.',
                    ], 422);
                }

                $isReassign      = ($servis->status_servis !== 'menunggu_penugasan');
                $targetPetugasId = ($isVendor || $isSelfHandled) ? (int) Auth::id() : (int) $request->assigned_to;

                $assignment = null;
                if (!empty($servis->assignment_id)) {
                    $assignment = Assignment::lockForUpdate()->find($servis->assignment_id);
                }

                $petugasLamaId   = $assignment?->assigned_to;
                $petugasLamaNama = $petugasLamaId ? (User::find($petugasLamaId)?->nama ?? '—') : 'Belum Ditugaskan';
                $jalurLama       = $servis->jalur_servis;
                $vendorLama      = $servis->nama_vendor;
                $tenggatLama     = $servis->tanggal_tenggat ? $servis->tanggal_tenggat->format('Y-m-d') : '—';

                if (!$assignment) {
                    $assignment = Assignment::create([
                        'aset_id'          => $servis->aset_id,
                        'assigned_by'      => Auth::id(),
                        'assigned_to'      => $targetPetugasId,
                        'jenis_tugas'      => 'servis',
                        'status'           => 'dikerjakan',
                        'deskripsi'        => '[Servis - ' . $servis->nama_pelapor . ']: ' . $servis->keluhan,
                        'progress_percent' => 30,
                        'assigned_at'      => now(),
                    ]);
                    $servis->assignment_id = $assignment->id;
                } else {
                    $assignment->update([
                        'assigned_by'      => Auth::id(),
                        'assigned_to'      => $targetPetugasId,
                        'status'           => 'dikerjakan',
                        'progress_percent' => 30,
                        'assigned_at'      => now(),
                    ]);
                }

                $servis->update([
                    'assignment_id'   => $assignment->id,
                    'jalur_servis'    => $jalur,
                    'nama_vendor'     => $isVendor ? trim((string) $request->nama_vendor) : null,
                    'tanggal_tenggat' => $request->tanggal_tenggat,
                    'status_servis'   => 'dikerjakan',
                    'no_woli'         => $request->filled('no_woli') ? trim((string) $request->no_woli) : $servis->no_woli,
                ]);

                DB::table('assignment_checkpoints')->where('assignment_id', $assignment->id)->delete();

                if (!$isVendor && !$isSelfHandled && $request->filled('checkpoints')) {
                    foreach ($request->checkpoints as $cp) {
                        $poin = trim((string) $cp);
                        if ($poin !== '') {
                            DB::table('assignment_checkpoints')->insert([
                                'assignment_id'  => $assignment->id,
                                'nama_poin'      => $poin,
                                'is_checked_tim' => false,
                                'is_checked_svp' => false,
                                'created_at'     => now(),
                            ]);
                        }
                    }
                }

                $aset = Aset::find($servis->aset_id);
                if ($aset) {
                    $aset->update(['status' => 'maintenance']);
                }

                $targetUser = User::find($targetPetugasId);
                $prefixLog  = $isReassign ? '[Perubahan Penugasan] ' : '';
                if ($isVendor) {
                    $catatanLog = "{$prefixLog}Servis unit #" . ($aset?->no_aset ?? $servis->aset_id) . " dialihkan ke Rekanan Vendor: {$request->nama_vendor}. Tenggat: {$request->tanggal_tenggat} via Mobile.";
                } elseif ($isSelfHandled) {
                    $catatanLog = "{$prefixLog}Servis unit #" . ($aset?->no_aset ?? $servis->aset_id) . " ditangani langsung sendiri oleh Supervisor (" . (Auth::user()->nama ?? 'SPV') . "). Tenggat: {$request->tanggal_tenggat} via Mobile.";
                } else {
                    $catatanLog = "{$prefixLog}Tugas servis unit #" . ($aset?->no_aset ?? $servis->aset_id) . " diserahkan ke " . ($targetUser->nama ?? 'Teknisi') . ". Tenggat: {$request->tanggal_tenggat} via Mobile.";
                }

                $this->rekamLog(
                    $isReassign ? 'reassign' : 'assign',
                    $catatanLog,
                    $servis->aset_id,
                    $assignment->id,
                    30,
                    $servis->id,
                    [
                        'old' => [
                            'jalur_servis'    => $jalurLama ?? '—',
                            'nama_vendor'     => $vendorLama ?? '—',
                            'petugas'         => $petugasLamaNama,
                            'tanggal_tenggat' => $tenggatLama,
                        ],
                        'attributes' => [
                            'no_aset'         => $aset?->no_aset ?? '—',
                            'jalur_servis'    => $jalur,
                            'nama_vendor'     => $isVendor ? trim((string) $request->nama_vendor) : '—',
                            'petugas'         => $isVendor ? "Vendor: {$request->nama_vendor}" : ($targetUser?->nama ?? '—'),
                            'tanggal_tenggat' => $request->tanggal_tenggat,
                        ],
                    ],
                    $isReassign ? 'updated' : 'assigned'
                );

                // Notifikasi WA pengalihan ke petugas lama jika di-reassign ke pihak lain
                if ($isReassign && $jalurLama === 'internal' && $petugasLamaId && (int) $petugasLamaId !== (int) $targetPetugasId && (int) $petugasLamaId !== (int) Auth::id()) {
                    $oldUser = User::find($petugasLamaId);
                    if ($oldUser && $oldUser->no_telepon) {
                        $pesanLama = "ℹ️ *PENGALIHAN TUGAS SERVIS*\n\nHalo *{$oldUser->nama}*,\nPenugasan servis untuk unit *" . ($aset?->no_aset ?? '-') . "* (" . ($aset?->hostname ?? '-') . ") telah dialihkan oleh Supervisor ke petugas/jalur lain.";
                        $this->kirimWa($oldUser->no_telepon, $pesanLama);
                    }
                }

                // Notifikasi WA penugasan ke petugas baru
                if (!$isVendor && !$isSelfHandled && (int) $targetPetugasId !== (int) Auth::id()) {
                    if ($targetUser && $targetUser->no_telepon) {
                        $judulWa = $isReassign ? "🔄 *UPDATE PENUGASAN SERVIS*" : "🛠️ *PENUGASAN SERVIS BARU*";
                        $pesan   = "{$judulWa}\n\nHalo *{$targetUser->nama}*,\nAnda ditugaskan menangani servis unit *" . ($aset?->no_aset ?? '-') . "* (" . ($aset?->hostname ?? '-') . ").\n• Pelapor: {$servis->nama_pelapor} ({$servis->departemen_pelapor})\n• Keluhan: {$servis->keluhan}\n• Batas Tenggat: " . date('d-m-Y', strtotime($request->tanggal_tenggat));
                        $this->kirimWa($targetUser->no_telepon, $pesan);
                    }
                }

                return response()->json([
                    'success' => true,
                    'message' => 'Penugasan servis berhasil ditetapkan.',
                ]);
            });
        } catch (\Throwable $e) {
            Log::error('[API Servis] Assign petugas gagal: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Gagal menetapkan penugasan: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * 9. Submit Laporan Hasil Pengerjaan Servis (Internal & Vendor)
     */
    public function submitHasilKerja(Request $request, int $id): JsonResponse
    {
        $request->validate([
            'status_akhir_barang'    => 'required|in:berhasil_diperbaiki,rusak_sebagian,rusak_total',
            'catatan_rusak_sebagian' => 'required_if:status_akhir_barang,rusak_sebagian|nullable|string|max:1000',
            'tindakan_perbaikan'     => 'required|string|max:2000',
            'foto_bukti.*'           => 'nullable|image|max:5120',
            'checkpoint_ids'         => 'nullable|array',
        ]);

        $currentUser = Auth::user();

        try {
            return DB::transaction(function () use ($request, $id, $currentUser) {
                $servis     = ServisRequest::lockForUpdate()->findOrFail($id);
                $assignment = Assignment::lockForUpdate()->findOrFail($servis->assignment_id);

                $isVendor          = ($servis->jalur_servis === 'vendor');
                $isSupervisor      = in_array(strtolower($currentUser->role ?? ''), ['supervisor', 'admin', 'superadmin'], true);
                $isPetugasAssigned = ((int) $assignment->assigned_to === (int) $currentUser->id);

                if (!$isPetugasAssigned && !$isSupervisor && !$isVendor) {
                    return response()->json(['success' => false, 'message' => 'Anda tidak memiliki hak akses untuk memproses penugasan servis unit ini.'], 403);
                }

                if (in_array($servis->status_servis, ['selesai', 'rusak_total'], true)) {
                    return response()->json(['success' => false, 'message' => 'Servis unit ini sudah selesai diproses sebelumnya.'], 422);
                }

                $isRusakTotal   = ($request->status_akhir_barang === 'rusak_total');
                $uploadedPhotos = is_array($servis->foto_pengerjaan)
                    ? $servis->foto_pengerjaan
                    : (json_decode($servis->foto_pengerjaan ?? '[]', true) ?: []);

                if ($request->hasFile('foto_bukti')) {
                    foreach ($request->file('foto_bukti') as $file) {
                        $uploadedPhotos[] = $file->store('servis/dokumentasi', 'public');
                    }
                }

                if (!$isVendor && $request->filled('checkpoint_ids')) {
                    DB::table('assignment_checkpoints')
                        ->where('assignment_id', $assignment->id)
                        ->whereIn('id', $request->checkpoint_ids)
                        ->update(['is_checked_tim' => true, 'updated_at' => now()]);
                }

                $catatanRusakSebagian = !empty(trim((string) $request->catatan_rusak_sebagian))
                    ? trim((string) $request->catatan_rusak_sebagian)
                    : null;

                $aset       = Aset::find($servis->aset_id);
                $labelJalur = $isVendor ? " [Vendor: {$servis->nama_vendor}]" : '';

                if ($isSupervisor) {
                    $statusServisFinal = $isRusakTotal ? 'rusak_total' : 'selesai';
                    $statusAset        = $isRusakTotal ? 'rusak_total' : 'terdistribusi';

                    $servis->update([
                        'status_servis'          => $statusServisFinal,
                        'status_akhir_barang'    => $request->status_akhir_barang,
                        'catatan_rusak_sebagian' => $catatanRusakSebagian,
                        'tindakan_perbaikan'     => $request->tindakan_perbaikan,
                        'foto_pengerjaan'        => $uploadedPhotos,
                    ]);

                    $assignment->update([
                        'status'           => 'completed',
                        'progress_percent' => 100,
                        'completed_at'     => now(),
                    ]);

                    if ($aset) {
                        $aset->update(['status' => $statusAset]);
                        $this->sinkronKondisiFisikAset(
                            $aset->id,
                            $request->status_akhir_barang,
                            $catatanRusakSebagian ?: ($isRusakTotal ? $request->tindakan_perbaikan : null)
                        );
                    }

                    $namaActor = $currentUser->nama ?? $currentUser->name ?? 'Supervisor';
                    $extraLog  = $catatanRusakSebagian ? " Detail Kerusakan: \"{$catatanRusakSebagian}\"." : "";
                    $this->rekamLog(
                        'return_acc',
                        "Servis unit #" . ($aset?->no_aset ?? $servis->aset_id) . "{$labelJalur} tuntas disahkan langsung oleh {$namaActor} via Mobile. Kondisi Akhir: {$request->status_akhir_barang}.{$extraLog} Aset berstatus '{$statusAset}'.",
                        $servis->aset_id,
                        $assignment->id,
                        100,
                        $servis->id,
                        [
                            'attributes' => [
                                'no_aset'             => $aset?->no_aset ?? '—',
                                'jalur_servis'        => $servis->jalur_servis,
                                'nama_vendor'         => $servis->nama_vendor,
                                'status_servis'       => $statusServisFinal,
                                'status_akhir_barang' => $request->status_akhir_barang,
                                'detail_perbaikan'    => $request->tindakan_perbaikan,
                                'detail_kerusakan'    => $catatanRusakSebagian ?? '—',
                                'status_aset'         => $statusAset,
                            ],
                        ],
                        'completed'
                    );

                    $this->kirimNotifikasiServisSelesai($servis, $aset, $request->status_akhir_barang);

                    return response()->json(['success' => true, 'message' => 'Servis berhasil disahkan dan ditutup.']);
                } else {
                    $servis->update([
                        'status_servis'          => 'menunggu_verifikasi',
                        'status_akhir_barang'    => $request->status_akhir_barang,
                        'catatan_rusak_sebagian' => $catatanRusakSebagian,
                        'tindakan_perbaikan'     => $request->tindakan_perbaikan,
                        'foto_pengerjaan'        => $uploadedPhotos,
                    ]);

                    $assignment->update([
                        'status'           => 'menunggu_verifikasi',
                        'progress_percent' => 85,
                    ]);

                    $namaActor = $currentUser->nama ?? $currentUser->name ?? 'Tim';
                    $extraLog  = $catatanRusakSebagian ? " Detail Kerusakan: \"{$catatanRusakSebagian}\"." : "";
                    $this->rekamLog(
                        'submit',
                        "Hasil servis unit #" . ($aset?->no_aset ?? $servis->aset_id) . "{$labelJalur} diinput oleh {$namaActor} via Mobile. Kondisi Akhir: {$request->status_akhir_barang}.{$extraLog} Menunggu ACC Supervisor.",
                        $servis->aset_id,
                        $assignment->id,
                        85,
                        $servis->id,
                        [
                            'attributes' => [
                                'no_aset'             => $aset?->no_aset ?? '—',
                                'jalur_servis'        => $servis->jalur_servis,
                                'nama_vendor'         => $servis->nama_vendor,
                                'status_servis'       => 'menunggu_verifikasi',
                                'status_akhir_barang' => $request->status_akhir_barang,
                                'detail_perbaikan'    => $request->tindakan_perbaikan,
                                'detail_kerusakan'    => $catatanRusakSebagian ?? '—',
                            ],
                        ],
                        'updated'
                    );

                    $supervisors = User::whereIn('role', ['supervisor', 'admin'])
                        ->whereNotNull('no_telepon')
                        ->where('no_telepon', '!=', '')
                        ->get();

                    foreach ($supervisors as $spv) {
                        $this->kirimWa($spv->no_telepon, "🔔 *SERVIS{$labelJalur} MENUNGGU VERIFIKASI*\n\nUnit *" . ($aset?->no_aset ?? '-') . "* selesai diinput oleh *{$namaActor}*.\nKondisi Akhir: {$request->status_akhir_barang}\nDetail Perbaikan: {$request->tindakan_perbaikan}\n\nSilakan periksa dan beri persetujuan final.");
                    }

                    return response()->json(['success' => true, 'message' => 'Laporan hasil servis dikirim dan menunggu verifikasi Supervisor.']);
                }
            });
        } catch (\Throwable $e) {
            Log::error('[API Servis] Submit hasil kerja gagal: ' . $e->getMessage());
            return response()->json(['success' => false, 'message' => 'Gagal menyimpan hasil kerja: ' . $e->getMessage()], 500);
        }
    }

    /**
     * 10. Keputusan Verifikasi Final oleh Supervisor (ACC / Revisi)
     */
    public function verifikasiFinal(Request $request, int $id): JsonResponse
    {
        if (!in_array(strtolower(Auth::user()->role ?? ''), ['supervisor', 'admin', 'superadmin'], true)) {
            return response()->json(['success' => false, 'message' => 'Hanya supervisor atau admin yang dapat melakukan verifikasi akhir.'], 403);
        }

        $request->validate([
            'keputusan' => 'required|in:acc,reject',
            'catatan'   => 'required_if:keputusan,reject|nullable|string|max:1000',
        ], [
            'catatan.required_if' => 'Instruksi revisi wajib diisi jika menolak hasil servis.',
        ]);

        try {
            return DB::transaction(function () use ($request, $id) {
                $servis     = ServisRequest::lockForUpdate()->findOrFail($id);
                $assignment = Assignment::lockForUpdate()->findOrFail($servis->assignment_id);

                if ($servis->status_servis !== 'menunggu_verifikasi') {
                    return response()->json(['success' => false, 'message' => 'Tiket ini tidak sedang dalam status menunggu verifikasi.'], 422);
                }

                $aset      = Aset::find($servis->aset_id);
                $namaActor = Auth::user()->nama ?? Auth::user()->name ?? 'Supervisor';
                $isVendor  = ($servis->jalur_servis === 'vendor');

                if ($request->keputusan === 'acc') {
                    $isRusakTotal      = ($servis->status_akhir_barang === 'rusak_total');
                    $statusServisFinal = $isRusakTotal ? 'rusak_total' : 'selesai';
                    $statusAsetFinal   = $isRusakTotal ? 'rusak_total' : 'terdistribusi';

                    $servis->update(['status_servis' => $statusServisFinal]);

                    $assignment->update([
                        'status'           => 'completed',
                        'progress_percent' => 100,
                        'completed_at'     => now(),
                    ]);

                    if (!$isVendor) {
                        DB::table('assignment_checkpoints')
                            ->where('assignment_id', $assignment->id)
                            ->update(['is_checked_svp' => true]);
                    }

                    if ($aset) {
                        $aset->update(['status' => $statusAsetFinal]);
                        $this->sinkronKondisiFisikAset(
                            $aset->id,
                            $servis->status_akhir_barang,
                            $servis->catatan_rusak_sebagian ?: ($isRusakTotal ? $servis->tindakan_perbaikan : null)
                        );
                    }

                    $this->rekamLog(
                        'return_acc',
                        "Verifikasi perbaikan unit #" . ($aset?->no_aset ?? $servis->aset_id) . " disetujui Supervisor ({$namaActor}) via Mobile. Aset kembali '{$statusAsetFinal}'.",
                        $servis->aset_id,
                        $assignment->id,
                        100,
                        $servis->id,
                        [
                            'old'        => ['status_servis' => 'menunggu_verifikasi'],
                            'attributes' => [
                                'no_aset'             => $aset?->no_aset ?? '—',
                                'status_servis'       => $statusServisFinal,
                                'status_akhir_barang' => $servis->status_akhir_barang,
                                'status_aset'         => $statusAsetFinal,
                            ],
                        ],
                        'verified'
                    );

                    $this->kirimNotifikasiServisSelesai($servis, $aset, $servis->status_akhir_barang);

                    $teknisi = User::find($assignment->assigned_to);
                    if ($teknisi && $teknisi->no_telepon && (int) $teknisi->id !== (int) Auth::id()) {
                        $this->kirimWa($teknisi->no_telepon, "✅ *HASIL SERVIS DISETUJUI (ACC)*\n\nHalo *{$teknisi->nama}*,\nLaporan servis unit *" . ($aset?->no_aset ?? '-') . "* telah diverifikasi dan disetujui oleh Supervisor (*{$namaActor}*).");
                    }

                    return response()->json(['success' => true, 'message' => 'Servis berhasil diverifikasi dan ditutup.']);
                } else {
                    $servis->update(['status_servis' => 'dikerjakan']);
                    $assignment->update(['status' => 'dikerjakan', 'progress_percent' => 50]);

                    $this->rekamLog(
                        'return_reject',
                        "Hasil servis unit #" . ($aset?->no_aset ?? $servis->aset_id) . " DITOLAK Supervisor ({$namaActor}) via Mobile. Instruksi revisi: " . $request->catatan,
                        $servis->aset_id,
                        $assignment->id,
                        50,
                        $servis->id,
                        [
                            'old'        => ['status_servis' => 'menunggu_verifikasi'],
                            'attributes' => [
                                'no_aset'        => $aset?->no_aset ?? '—',
                                'status_servis'  => 'dikerjakan',
                                'catatan_revisi' => $request->catatan,
                            ],
                        ],
                        'rejected'
                    );

                    $teknisi = User::find($assignment->assigned_to);
                    if ($teknisi && $teknisi->no_telepon) {
                        $this->kirimWa($teknisi->no_telepon, "⚠️ *REVISI HASIL SERVIS*\n\nHalo *{$teknisi->nama}*,\nLaporan servis unit *" . ($aset?->no_aset ?? '-') . "* ditolak oleh Supervisor (*{$namaActor}*).\nCatatan: \"{$request->catatan}\"\nSilakan periksa kembali unit dan kirim ulang hasil pengerjaan.");
                    }

                    return response()->json(['success' => true, 'message' => 'Laporan dikembalikan ke teknisi untuk direvisi.']);
                }
            });
        } catch (\Throwable $e) {
            Log::error('[API Servis] Verifikasi final gagal: ' . $e->getMessage());
            return response()->json(['success' => false, 'message' => 'Gagal memproses verifikasi: ' . $e->getMessage()], 500);
        }
    }
}