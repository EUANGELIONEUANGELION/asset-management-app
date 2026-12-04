<?php

namespace App\Http\Controllers;

use App\Models\Aset;
use App\Models\Assignment;
use App\Models\ServisRequest;
use App\Models\User;
use App\Models\MasterDepartemen;
use App\Models\MasterLokasi;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

class ServisController extends Controller
{
    /**
     * Helper wajib perekaman log aktivitas sistem ke assignment_revision_logs & Spatie activity_log
     */
    private function rekamLog(string $action_type, string $catatan, $aset_id = null, $assignment_id = null, int $progress_percent = 100, ?int $subjectId = null, array $properties = [], string $event = 'updated'): void
    {
        DB::table('assignment_revision_logs')->insert([
            'assignment_id'    => $assignment_id,
            'aset_id'          => $aset_id,
            'action_type'      => $action_type,
            'actor_id'         => Auth::id(),
            'actor_nama'       => Auth::user()->nama ?? Auth::user()->name ?? 'Sistem',
            'progress_percent' => $progress_percent,
            'catatan'          => $catatan,
            'created_at'       => now(),
        ]);

        if (Schema::hasTable('activity_log')) {
            try {
                DB::table('activity_log')->insert([
                    'log_name'     => 'servis',
                    'description'  => $catatan,
                    'subject_type' => $subjectId ? 'App\\Models\\ServisRequest' : ($aset_id ? 'App\\Models\\Aset' : null),
                    'subject_id'   => $subjectId ?? $aset_id,
                    'causer_type'  => 'App\\Models\\User',
                    'causer_id'    => Auth::id(),
                    'properties'   => json_encode($properties, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                    'event'        => $event,
                    'created_at'   => now(),
                    'updated_at'   => now(),
                ]);
            } catch (\Throwable $e) {
                Log::error('[Servis] Gagal insert ke activity_log: ' . $e->getMessage());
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
    private function kirimWa($nomorTarget, $pesan): void
    {
        $nomorTarget = preg_replace('/[^0-9]/', '', (string)$nomorTarget);
        if (empty($nomorTarget)) {
            return;
        }

        if (str_starts_with($nomorTarget, '62')) {
            $nomorTarget = '0' . substr($nomorTarget, 2);
        }

        // Catat notifikasi in-app (HP) langsung & sinkron, tidak bergantung queue / gateway WA.
        try {
            app(\App\Services\LocalAlertService::class)->recordFromWhatsApp((string) $nomorTarget, (string) $pesan);
        } catch (\Throwable $e) {
            \Log::error('[LocalAlert] Gagal mencatat notifikasi in-app: ' . $e->getMessage());
        }

        $waConfig = config('services.whatsapp');
        if (empty($waConfig['url'])) {
            Log::warning('WA Servis: URL gateway belum disetel di config services/env.');
            return;
        }

        try {
            Http::withOptions([
                'verify'          => false,
                'timeout'         => (int) ($waConfig['timeout'] ?? 30),
                'connect_timeout' => (int) ($waConfig['connect_timeout'] ?? 15),
            ])->asJson()->post($waConfig['url'], [
                'account' => $waConfig['account'] ?? 'wismilak',
                'to'      => $nomorTarget,
                'message' => $pesan,
            ]);
        } catch (\Throwable $e) {
            Log::error('WA Gateway Servis Exception: ' . $e->getMessage());
        }
    }

    /**
     * Format dan kirim notifikasi WhatsApp ke pemohon servis saat unit selesai diproses.
     */
    private function kirimNotifikasiServisSelesai($servis, $aset, $statusAkhir): void
    {
        if (empty($servis->kontak_pelapor)) {
            return;
        }

        $namaPelapor = $servis->nama_pelapor ?: 'Bapak/Ibu';
        $noAset      = $aset->no_aset ?: '—';
        $hostname    = $aset->hostname ? " ({$aset->hostname})" : '';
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
     * Dashboard utama modul servis internal.
     */
    public function index()
    {
        $timUsers = User::where('role', 'tim')->orderBy('nama')->get();
        $masterDepartemen = MasterDepartemen::where('is_active', true)->orderBy('nama_departemen')->get();
        $masterLokasi = MasterLokasi::where('is_active', true)->orderBy('nama_lokasi')->get();

        return view('servis.index', compact('timUsers', 'masterDepartemen', 'masterLokasi'));
    }

    /**
     * Ambil data pemakai, departemen, lokasi, dan spesifikasi aset terkini
     */
    public function getAsetInfo($id)
    {
        try {
            $aset = Aset::with('attributes')->findOrFail($id);

            $namaPemakai = '';
            $departemen  = '';
            $subDept     = '';
            $lokasi      = '';
            $ruangan     = '';
            $kontak      = '';

            foreach (['distributions', 'distribution'] as $tblDist) {
                if (Schema::hasTable($tblDist)) {
                    $dist = DB::table($tblDist)
                        ->where('aset_id', $aset->id)
                        ->orderBy('id', 'desc')
                        ->first();

                    if ($dist) {
                        if (!empty($dist->user_id_penerima) || !empty($dist->user_id) || !empty($dist->penerima_id)) {
                            $u = User::find($dist->user_id_penerima ?? $dist->user_id ?? $dist->penerima_id);
                            if ($u) {
                                $namaPemakai = $u->nama ?? $u->name ?? '';
                                $kontak      = $u->no_telepon ?? $u->telepon ?? '';
                            }
                        }
                        if (empty($namaPemakai)) {
                            $namaPemakai = $dist->nama_penerima ?? $dist->penerima ?? $dist->nama_pengguna ?? '';
                        }
                        $departemen = $dist->departemen_tujuan ?? $dist->departemen ?? $dist->dept ?? '';
                        $subDept    = $dist->sub_departemen_tujuan ?? $dist->sub_departemen ?? '';
                        $lokasi     = $dist->lokasi_tujuan ?? $dist->lokasi_ruang ?? $dist->lokasi ?? $dist->wilayah ?? '';
                        $ruangan    = $dist->ruang ?? $dist->ruangan ?? '';

                        if (empty($kontak)) {
                            $kontak = $dist->no_telepon ?? $dist->kontak ?? $dist->telepon ?? '';
                        }
                        break;
                    }
                }
            }

            if ((empty($namaPemakai) || empty($lokasi)) && Schema::hasTable('perpindahan_aset')) {
                $mutasi = DB::table('perpindahan_aset')
                    ->where('aset_id', $aset->id)
                    ->orderBy('id', 'desc')
                    ->first();

                if ($mutasi) {
                    if (empty($namaPemakai)) {
                        if (!empty($mutasi->user_id_penerima) || !empty($mutasi->user_id)) {
                            $u = User::find($mutasi->user_id_penerima ?? $mutasi->user_id);
                            if ($u) {
                                $namaPemakai = $u->nama ?? $u->name ?? '';
                                if (empty($kontak)) $kontak = $u->no_telepon ?? $u->telepon ?? '';
                            }
                        }
                        if (empty($namaPemakai)) {
                            $namaPemakai = $mutasi->nama_penerima ?? $mutasi->penerima ?? $mutasi->nama_pengguna ?? '';
                        }
                    }

                    if (empty($departemen)) {
                        $departemen = $mutasi->departemen_tujuan ?? $mutasi->departemen ?? $mutasi->nama_departemen ?? '';
                    }
                    if (empty($subDept)) {
                        $subDept = $mutasi->sub_departemen_tujuan ?? $mutasi->sub_departemen ?? '';
                    }
                    if (empty($lokasi)) {
                        $lokasi = $mutasi->lokasi_tujuan ?? $mutasi->lokasi ?? $mutasi->nama_lokasi ?? $mutasi->lokasi_ruang ?? '';
                    }
                    if (empty($ruangan)) {
                        $ruangan = $mutasi->ruang ?? $mutasi->ruangan ?? '';
                    }
                    if (empty($kontak)) {
                        $kontak = $mutasi->no_telepon ?? $mutasi->kontak ?? $mutasi->telepon ?? '';
                    }
                }
            }

            if (empty($namaPemakai)) {
                $namaPemakai = $aset->nama_pengguna ?? $aset->current_holder ?? '';
            }
            if (empty($departemen)) {
                $departemen = $aset->departemen ?? $aset->current_department ?? '';
            }
            if (empty($lokasi)) {
                $lokasi = $aset->lokasi ?? $aset->current_location ?? '';
            }

            if (is_numeric($departemen) && Schema::hasTable('master_departemen')) {
                $d = DB::table('master_departemen')->where('id', $departemen)->value('nama_departemen');
                if ($d) $departemen = $d;
            }
            if (is_numeric($lokasi)) {
                if (Schema::hasTable('master_lokasi')) {
                    $l = DB::table('master_lokasi')->where('id', $lokasi)->value('nama_lokasi')
                      ?? DB::table('master_lokasi')->where('id', $lokasi)->value('nama');
                    if ($l) $lokasi = $l;
                } elseif (Schema::hasTable('master_wilayah')) {
                    $l = DB::table('master_wilayah')->where('id', $lokasi)->value('nama_wilayah');
                    if ($l) $lokasi = $l;
                }
            }

            $attrs = $aset->attributes ? $aset->attributes->mapWithKeys(
                fn($a) => [strtolower(trim($a->attribute_name)) => $a->attribute_value]
            ) : collect();

            return response()->json([
                'status'         => 'success',
                'pemakai'        => $namaPemakai,
                'departemen'     => $departemen,
                'sub_departemen' => $subDept ?: $attrs->get('sub_departemen', ''),
                'lokasi'         => $lokasi,
                'ruangan'        => $ruangan ?: $attrs->get('ruangan', ''),
                'kontak'         => $kontak,
                'spesifikasi'    => [
                    'processor' => $attrs->get('spec_processor', $attrs->get('processor', '—')),
                    'ram'       => $attrs->get('spec_ram', $attrs->get('ram', '—')),
                    'storage'   => $attrs->get('spec_storage', $attrs->get('storage', '—')),
                    'os'        => $attrs->get('spec_sistem_operasi', $attrs->get('os', '—')),
                ],
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status'     => 'error',
                'pemakai'    => '',
                'departemen' => '',
                'lokasi'     => '',
                'kontak'     => '',
            ], 200);
        }
    }

    /**
     * Endpoint API DataTables (4 Tab Kontrol).
     */
    public function datatable(Request $request)
    {
        $query = ServisRequest::with(['aset.attributes', 'aset.ptPemilik', 'assignment.receiver']);

        $tab = $request->get('tab', 'antrean');
        if ($tab === 'antrean') {
            $query->where('status_servis', 'menunggu_penugasan');
        } elseif ($tab === 'aktif') {
            $query->where('status_servis', 'dikerjakan');
        } elseif ($tab === 'verifikasi') {
            $query->where('status_servis', 'menunggu_verifikasi');
        } elseif ($tab === 'riwayat') {
            $query->whereIn('status_servis', ['selesai', 'rusak_total', 'batal']);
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

        if ($request->filled('filter_pt')) {
            $ptNama = trim($request->filter_pt);
            $query->whereHas('aset.ptPemilik', function ($pq) use ($ptNama) {
                $pq->where('nama_pt', $ptNama);
            });
        }

        $records = $query->latest('id')->paginate($request->get('per_page', 20));
        $now = now()->startOfDay();

        $transformed = $records->getCollection()->map(function ($row) use ($now) {
            $aset = $row->aset;
            $attrs = $aset ? $aset->attributes->mapWithKeys(fn($a) => [strtolower(trim($a->attribute_name)) => $a->attribute_value]) : collect();
            $namaUnit = trim(($attrs->get('brand', '') . ' ' . $attrs->get('tipe', ''))) ?: ($aset->jenis_aset ?? 'Device');

            $statusH1 = 'aman';
            $sisaHari = null;
            if ($row->tanggal_tenggat && in_array($row->status_servis, ['menunggu_penugasan', 'dikerjakan'])) {
                $tenggat = \Carbon\Carbon::parse($row->tanggal_tenggat)->startOfDay();
                $sisaHari = (int) $now->diffInDays($tenggat, false);

                if ($sisaHari < 0) {
                    $statusH1 = 'terlambat';
                } elseif ($sisaHari <= 1) {
                    $statusH1 = 'kritis';
                }
            }

            $checkpoints = ($row->assignment_id && $row->jalur_servis !== 'vendor')
                ? DB::table('assignment_checkpoints')->where('assignment_id', $row->assignment_id)->get()->map(fn($cp) => [
                    'id'             => (int) $cp->id,
                    'nama_poin'      => (string) $cp->nama_poin,
                    'is_checked_tim' => (bool) $cp->is_checked_tim,
                    'is_checked_svp' => (bool) $cp->is_checked_svp,
                ])->values()->toArray()
                : [];

            $fotoArr = is_array($row->foto_pengerjaan) 
                ? $row->foto_pengerjaan 
                : (json_decode($row->foto_pengerjaan ?? '[]', true) ?: []);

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
                'catatan_rusak_sebagian' => $row->catatan_rusak_sebagian ?? null,
                'tindakan_perbaikan'     => $row->tindakan_perbaikan ?? '—',
                'jalur_servis'           => $row->jalur_servis,
                'nama_vendor'            => $row->nama_vendor ?? '—',
                'tanggal_tenggat'        => $row->tanggal_tenggat ? $row->tanggal_tenggat->format('d/m/Y') : '—',
                'tanggal_tenggat_raw'    => $row->tanggal_tenggat ? $row->tanggal_tenggat->format('Y-m-d') : '',
                'is_self_handled'        => ($row->jalur_servis === 'internal' && (int)($row->assignment?->assigned_to ?? 0) === (int)($row->assignment?->assigned_by ?? 0) && (int)($row->assignment?->assigned_to ?? 0) > 0),
                'status_h1'              => $statusH1,
                'sisa_hari'              => $sisaHari,
                'petugas'                => $namaPetugas,
                'petugas_id'             => (int) ($row->assignment?->assigned_to ?? 0),
                'checkpoints'            => $checkpoints,
                'foto_pengerjaan'        => $fotoArr,
                'no_aset'                => $aset?->no_aset ?? '—',
                'no_sap'                 => $aset?->no_sap ?? '—',
                'rfid_code'              => $aset?->rfid_code ?? '—',
                'hostname'               => $aset?->hostname ?? '—',
                'nama_unit'              => $namaUnit,
                'pt_pemilik'             => $aset?->ptPemilik?->nama_pt ?? '—',
            ];
        });

        return response()->json([
            'data'         => $transformed,
            'current_page' => $records->currentPage(),
            'last_page'    => $records->lastPage(),
            'total'        => $records->total(),
        ]);
    }

    /**
     * Rincian Lengkap & Log Tindakan Servis.
     */
    public function detailLog($id)
    {
        $servis = ServisRequest::with([
            'aset.attributes',
            'aset.ptPemilik',
            'assignment.receiver',
            'assignment.sender',
            'assignment.checkpoints'
        ])->findOrFail($id);

        $aset = $servis->aset;

        $spesifikasi = [];
        if ($aset && $aset->attributes) {
            foreach ($aset->attributes as $attr) {
                if (!in_array(strtolower(trim($attr->attribute_name)), ['catatan_supervisor', 'jenis'])) {
                    $spesifikasi[] = [
                        'label' => ucwords(str_replace('_', ' ', $attr->attribute_name)),
                        'value' => $attr->attribute_value ?: '—'
                    ];
                }
            }
        }

        $logs = [];
        if ($servis->assignment_id) {
            $logs = DB::table('assignment_revision_logs')
                ->where('assignment_id', $servis->assignment_id)
                ->orderBy('created_at', 'desc')
                ->get()
                ->map(function ($log) {
                    return [
                        'action_type'    => strtoupper(str_replace('_', ' ', $log->action_type ?? 'AKTIVITAS')),
                        'actor_name'     => $log->actor_nama ?: 'Sistem',
                        'notes'          => $log->catatan ?: null,
                        'progress'       => $log->progress_percent ?? 0,
                        'formatted_time' => \Carbon\Carbon::parse($log->created_at)->translatedFormat('d M Y, H:i') . ' WIB',
                    ];
                });
        }

        $checkpoints = [];
        if ($servis->jalur_servis !== 'vendor' && $servis->assignment && $servis->assignment->checkpoints) {
            $checkpoints = $servis->assignment->checkpoints->map(function ($cp) {
                return [
                    'nama_poin'      => $cp->nama_poin,
                    'is_checked_tim' => (bool) $cp->is_checked_tim,
                    'is_checked_svp' => (bool) $cp->is_checked_svp,
                ];
            });
        }

        $namaTeknisi = 'Belum Ditugaskan';
        if ($servis->jalur_servis === 'vendor') {
            $namaTeknisi = 'Vendor: ' . ($servis->nama_vendor ?: 'Pihak Ketiga');
        } elseif ($servis->assignment?->receiver) {
            $namaTeknisi = $servis->assignment->receiver->nama ?? $servis->assignment->receiver->name;
        }

        $fotoList = is_array($servis->foto_pengerjaan)
            ? $servis->foto_pengerjaan
            : (json_decode($servis->foto_pengerjaan ?? '[]', true) ?: []);

        return response()->json([
            'servis' => [
                'id'                     => $servis->id,
                'nama_pelapor'           => $servis->nama_pelapor,
                'departemen_pelapor'     => $servis->departemen_pelapor,
                'kontak_pelapor'         => $servis->kontak_pelapor ?: '—',
                'keluhan'                => $servis->keluhan,
                'no_woli'                => $servis->no_woli ?: '—',
                'status_servis'          => strtoupper(str_replace('_', ' ', $servis->status_servis)),
                'status_akhir_barang'    => $servis->status_akhir_barang ? strtoupper(str_replace('_', ' ', $servis->status_akhir_barang)) : 'BELUM DITENTUKAN',
                'catatan_rusak_sebagian' => $servis->catatan_rusak_sebagian ?? null,
                'tindakan_perbaikan'     => $servis->tindakan_perbaikan ?: 'Belum ada tindakan yang diinputkan.',
                'jalur_servis'           => strtoupper($servis->jalur_servis),
                'nama_vendor'            => $servis->nama_vendor ?: '—',
                'tanggal_tenggat'        => $servis->tanggal_tenggat ? $servis->tanggal_tenggat->format('d/m/Y') : '—',
                'teknisi'                => $namaTeknisi,
                'foto_pengerjaan'        => $fotoList,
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
     * Store Servis Mandiri (Internal & Vendor)
     */
    public function storeMandiri(Request $request)
    {
        $isVendor = ($request->jalur_servis === 'vendor');
        $isSelfHandled = $request->boolean('is_self_handled');
        $isTim = (strtolower(Auth::user()->role ?? '') === 'tim');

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
            return redirect()->back()
                ->withInput()
                ->with('toast_error', "Perangkat {$aset->no_aset} sedang dalam antrean atau proses servis aktif.");
        }

        try {
            DB::transaction(function () use ($request, $aset, $isVendor, $isSelfHandled, $isTim) {
                $deptGabung = trim($request->departemen_pelapor);
                if ($request->filled('sub_departemen') && !str_contains($deptGabung, trim($request->sub_departemen))) {
                    $deptGabung .= ' (' . trim($request->sub_departemen) . ')';
                }

                $targetPetugasId = ($isVendor || $isSelfHandled || $isTim || empty($request->assigned_to))
                    ? Auth::id()
                    : (int)$request->assigned_to;

                $assignment = Assignment::create([
                    'aset_id'          => $aset->id,
                    'assigned_by'      => Auth::id(),
                    'assigned_to'      => $targetPetugasId,
                    'jenis_tugas'      => 'servis',
                    'status'           => 'dikerjakan',
                    'deskripsi'        => '[Servis Mandiri - ' . $request->nama_pelapor . ' / ' . $deptGabung . ']: ' . $request->keluhan,
                    'progress_percent' => 30,
                    'created_at'       => now(),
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
                        'Running Test & QC Sistem'
                    ];

                    foreach ($cps as $cp) {
                        if (!empty(trim($cp))) {
                            DB::table('assignment_checkpoints')->insert([
                                'assignment_id'  => $assignment->id,
                                'nama_poin'      => trim($cp),
                                'is_checked_tim' => false,
                                'is_checked_svp' => false,
                                'created_at'     => now(),
                            ]);
                        }
                    }
                }

                Aset::where('id', $aset->id)->update(['status' => 'maintenance']);

                $namaActor = Auth::user()->nama ?? Auth::user()->name ?? 'Petugas';
                $targetUser = User::find($targetPetugasId);
                if ($isVendor) {
                    $catatanLog = "Servis Vendor unit #{$aset->no_aset} didaftarkan oleh {$namaActor} ke rekanan: {$request->nama_vendor}. Tenggat: {$request->tanggal_tenggat}.";
                } elseif ($isSelfHandled) {
                    $catatanLog = "Servis mandiri dibuat dan ditangani langsung oleh Supervisor ({$namaActor}).";
                } elseif ($isTim) {
                    $catatanLog = "Servis mandiri dibuat dan langsung dikerjakan mandiri oleh Tim ({$namaActor}).";
                } else {
                    $catatanLog = "Servis mandiri unit #{$aset->no_aset} ditugaskan ke " . ($targetUser->nama ?? 'Teknisi') . ". Tenggat: {$request->tanggal_tenggat}.";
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

                if (!$isVendor && !$isSelfHandled && !$isTim && (int)$targetPetugasId !== (int)Auth::id()) {
                    if ($targetUser && $targetUser->no_telepon) {
                        $pesan = "🛠️ *PENUGASAN SERVIS BARU (INTERNAL)*\n\nHalo *{$targetUser->nama}*,\nAnda ditugaskan menangani perbaikan unit *{$aset->no_aset}* ({$aset->hostname}).\n• Pemakai: {$request->nama_pelapor} ({$deptGabung})\n• Kontak: " . ($request->kontak_pelapor ?: '-') . "\n• Keluhan: {$request->keluhan}\n• Tenggat: " . date('d-m-Y', strtotime($request->tanggal_tenggat));
                        $this->kirimWa($targetUser->no_telepon, $pesan);
                    }
                }
            });

            return redirect()->route('servis.index')->with('toast_success', 'Servis baru berhasil didaftarkan dan masuk antrean pengerjaan.');
        } catch (\Exception $e) {
            Log::error('Gagal simpan servis mandiri: ' . $e->getMessage());
            return redirect()->back()->withInput()->with('toast_error', 'Terjadi kesalahan saat menyimpan: ' . $e->getMessage());
        }
    }

    /**
     * Penugasan & Perubahan Penugasan teknisi/vendor dan checkpoint oleh Supervisor/Admin.
     */
    public function assignPetugas(Request $request, $id)
    {
        $isVendor = ($request->jalur_servis === 'vendor');
        $isSelfHandled = $request->boolean('is_self_handled');

        $request->validate([
            'jalur_servis'    => 'required|in:internal,vendor',
            'nama_vendor'     => 'required_if:jalur_servis,vendor|nullable|string|max:255',
            'assigned_to'     => ($isVendor || $isSelfHandled) ? 'nullable' : 'required|exists:users,id',
            'is_self_handled' => 'nullable|boolean',
            'tanggal_tenggat' => 'required|date',
            'checkpoints'     => (!$isVendor && !$isSelfHandled) ? 'required|array|min:1' : 'nullable|array',
            'no_woli'         => 'nullable|string|max:100',
        ]);

        DB::transaction(function () use ($request, $id, $isVendor, $isSelfHandled) {
            $servis = ServisRequest::lockForUpdate()->findOrFail($id);

            if (in_array($servis->status_servis, ['selesai', 'rusak_total', 'batal'])) {
                abort(400, 'Tiket servis yang sudah ditutup tidak dapat diubah penugasannya.');
            }

            $isReassign = ($servis->status_servis !== 'menunggu_penugasan');
            $targetPetugasId = ($isVendor || $isSelfHandled) ? Auth::id() : (int) $request->assigned_to;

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
                    'created_at'       => now(),
                ]);
                $servis->assignment_id = $assignment->id;
            } else {
                $assignment->update([
                    'assigned_by'      => Auth::id(),
                    'assigned_to'      => $targetPetugasId,
                    'status'           => 'dikerjakan',
                    'progress_percent' => 30,
                ]);
            }

            $servis->update([
                'assignment_id'   => $assignment->id,
                'jalur_servis'    => $request->jalur_servis,
                'nama_vendor'     => $isVendor ? trim($request->nama_vendor) : null,
                'tanggal_tenggat' => $request->tanggal_tenggat,
                'status_servis'   => 'dikerjakan',
                'no_woli'         => $request->filled('no_woli') ? trim($request->no_woli) : $servis->no_woli,
            ]);

            DB::table('assignment_checkpoints')->where('assignment_id', $assignment->id)->delete();

            if (!$isVendor && !$isSelfHandled && $request->filled('checkpoints')) {
                foreach ($request->checkpoints as $cp) {
                    if (!empty(trim($cp))) {
                        DB::table('assignment_checkpoints')->insert([
                            'assignment_id'  => $assignment->id,
                            'nama_poin'      => trim($cp),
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
                $catatanLog = "{$prefixLog}Servis unit #" . ($aset?->no_aset ?? $servis->aset_id) . " dialihkan ke Rekanan Vendor: {$request->nama_vendor}. Tenggat: {$request->tanggal_tenggat}.";
            } elseif ($isSelfHandled) {
                $catatanLog = "{$prefixLog}Servis unit #" . ($aset?->no_aset ?? $servis->aset_id) . " ditangani langsung sendiri oleh Supervisor (" . (Auth::user()->nama ?? 'SPV') . "). Tenggat: {$request->tanggal_tenggat}.";
            } else {
                $catatanLog = "{$prefixLog}Tugas servis unit #" . ($aset?->no_aset ?? $servis->aset_id) . " diserahkan ke " . ($targetUser->nama ?? 'Teknisi') . ". Tenggat: {$request->tanggal_tenggat}.";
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
                        'jalur_servis'    => $request->jalur_servis,
                        'nama_vendor'     => $isVendor ? trim($request->nama_vendor) : '—',
                        'petugas'         => $isVendor ? "Vendor: {$request->nama_vendor}" : ($targetUser?->nama ?? '—'),
                        'tanggal_tenggat' => $request->tanggal_tenggat,
                    ],
                ],
                $isReassign ? 'updated' : 'assigned'
            );

            if ($isReassign && $jalurLama === 'internal' && $petugasLamaId && (int)$petugasLamaId !== (int)$targetPetugasId && (int)$petugasLamaId !== (int)Auth::id()) {
                $oldUser = User::find($petugasLamaId);
                if ($oldUser && $oldUser->no_telepon) {
                    $pesanLama = "ℹ️ *PENGALIHAN TUGAS SERVIS*\n\nHalo *{$oldUser->nama}*,\nPenugasan servis untuk unit *" . ($aset?->no_aset ?? '-') . "* (" . ($aset?->hostname ?? '-') . ") telah dialihkan oleh Supervisor ke petugas/jalur lain.";
                    $this->kirimWa($oldUser->no_telepon, $pesanLama);
                }
            }

            if (!$isVendor && !$isSelfHandled && (int)$targetPetugasId !== (int)Auth::id()) {
                if ($targetUser && $targetUser->no_telepon) {
                    $judulWa = $isReassign ? "🔄 *UPDATE PENUGASAN SERVIS*" : "🛠️ *PENUGASAN SERVIS BARU*";
                    $pesan = "{$judulWa}\n\nHalo *{$targetUser->nama}*,\nAnda ditugaskan menangani servis unit *" . ($aset?->no_aset ?? '-') . "* (" . ($aset?->hostname ?? '-') . ").\n• Pelapor: {$servis->nama_pelapor} ({$servis->departemen_pelapor})\n• Keluhan: {$servis->keluhan}\n• Batas Tenggat: " . date('d-m-Y', strtotime($request->tanggal_tenggat));
                    $this->kirimWa($targetUser->no_telepon, $pesan);
                }
            }
        });

        return redirect()->back()->with('toast_success', 'Penugasan servis berhasil ditetapkan.');
    }

    /**
     * Submit tindakan perbaikan & hasil servis unit (Internal & Vendor Sederhana).
     */
    public function submitHasilKerja(Request $request, $id)
    {
        $request->validate([
            'status_akhir_barang'    => 'required|in:berhasil_diperbaiki,rusak_sebagian,rusak_total',
            'catatan_rusak_sebagian' => 'required_if:status_akhir_barang,rusak_sebagian|nullable|string|max:1000',
            'tindakan_perbaikan'     => 'required|string|max:2000',
            'foto_bukti.*'           => 'nullable|image|max:3072',
            'checkpoint_ids'         => 'nullable|array',
        ]);

        $currentUser = Auth::user();

        DB::transaction(function () use ($request, $id, $currentUser) {
            $servis = ServisRequest::lockForUpdate()->findOrFail($id);
            $assignment = Assignment::lockForUpdate()->findOrFail($servis->assignment_id);

            $isVendor = ($servis->jalur_servis === 'vendor');
            $isSupervisor = in_array(strtolower($currentUser->role), ['supervisor', 'admin']);
            $isPetugasAssigned = ((int)$assignment->assigned_to === (int)$currentUser->id);

            if (!$isPetugasAssigned && !$isSupervisor && !$isVendor) {
                abort(403, 'Anda tidak memiliki hak akses untuk memproses penugasan servis unit ini.');
            }

            if (in_array($servis->status_servis, ['selesai', 'rusak_total'])) {
                abort(400, 'Servis unit ini sudah selesai diproses sebelumnya.');
            }

            $isBypassRole = $isSupervisor;
            $isRusakTotal = ($request->status_akhir_barang === 'rusak_total');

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

            $aset = Aset::find($servis->aset_id);
            $labelJalur = $isVendor ? " [Vendor: {$servis->nama_vendor}]" : '';

            if ($isBypassRole) {
                $statusServisFinal = $isRusakTotal ? 'rusak_total' : 'selesai';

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

                $statusAset = $isRusakTotal ? 'rusak_total' : 'terdistribusi';
                if ($aset) {
                    $aset->update(['status' => $statusAset]);
                    $this->sinkronKondisiFisikAset(
                        $aset->id,
                        $request->status_akhir_barang,
                        $catatanRusakSebagian ?: ($isRusakTotal ? $request->tindakan_perbaikan : null)
                    );
                }

                $namaActor = $currentUser->nama ?? $currentUser->name ?? 'Supervisor';
                $extraLog = $catatanRusakSebagian ? " Detail Kerusakan: \"{$catatanRusakSebagian}\"." : "";
                $this->rekamLog(
                    'return_acc',
                    "Servis unit #" . ($aset?->no_aset ?? $servis->aset_id) . "{$labelJalur} tuntas disahkan langsung oleh {$namaActor}. Kondisi Akhir: {$request->status_akhir_barang}.{$extraLog} Aset berstatus '{$statusAset}'.",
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
                $extraLog = $catatanRusakSebagian ? " Detail Kerusakan: \"{$catatanRusakSebagian}\"." : "";
                $this->rekamLog(
                    'submit',
                    "Hasil servis unit #" . ($aset?->no_aset ?? $servis->aset_id) . "{$labelJalur} diinput oleh {$namaActor}. Kondisi Akhir: {$request->status_akhir_barang}.{$extraLog} Menunggu ACC Supervisor.",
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
            }
        });

        return redirect()->back()->with('toast_success', 'Laporan hasil servis berhasil dikirim.');
    }

    /**
     * Keputusan verifikasi akhir oleh Supervisor (ACC / Revisi).
     */
    public function verifikasiFinal(Request $request, $id)
    {
        if (!in_array(strtolower(Auth::user()->role), ['supervisor', 'admin'])) {
            abort(403, 'Hanya supervisor atau admin yang dapat melakukan verifikasi akhir.');
        }

        $request->validate([
            'keputusan' => 'required|in:acc,reject',
            'catatan'   => 'required_if:keputusan,reject|nullable|string|max:1000',
        ], [
            'catatan.required_if' => 'Instruksi revisi wajib diisi jika menolak hasil servis.',
        ]);

        DB::transaction(function () use ($request, $id) {
            $servis = ServisRequest::lockForUpdate()->findOrFail($id);
            $assignment = Assignment::lockForUpdate()->findOrFail($servis->assignment_id);

            if ($servis->status_servis !== 'menunggu_verifikasi') {
                abort(400, 'Tiket ini tidak sedang dalam status menunggu verifikasi.');
            }

            $aset = Aset::find($servis->aset_id);
            $namaActor = Auth::user()->nama ?? Auth::user()->name ?? 'Supervisor';
            $isVendor = ($servis->jalur_servis === 'vendor');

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
                    "Verifikasi perbaikan unit #" . ($aset?->no_aset ?? $servis->aset_id) . " disetujui Supervisor ({$namaActor}). Aset kembali '{$statusAsetFinal}'.",
                    $servis->aset_id,
                    $assignment->id,
                    100,
                    $servis->id,
                    [
                        'old' => [
                            'status_servis' => 'menunggu_verifikasi',
                        ],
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
                if ($teknisi && $teknisi->no_telepon && (int)$teknisi->id !== (int)Auth::id()) {
                    $this->kirimWa($teknisi->no_telepon, "✅ *HASIL SERVIS DISETUJUI (ACC)*\n\nHalo *{$teknisi->nama}*,\nLaporan servis unit *" . ($aset?->no_aset ?? '-') . "* telah diverifikasi dan disetujui oleh Supervisor (*{$namaActor}*).");
                }
            } else {
                $servis->update(['status_servis' => 'dikerjakan']);
                $assignment->update(['status' => 'dikerjakan', 'progress_percent' => 50]);

                $this->rekamLog(
                    'return_reject',
                    "Hasil servis unit #" . ($aset?->no_aset ?? $servis->aset_id) . " DITOLAK Supervisor ({$namaActor}). Instruksi revisi: " . $request->catatan,
                    $servis->aset_id,
                    $assignment->id,
                    50,
                    $servis->id,
                    [
                        'old' => [
                            'status_servis' => 'menunggu_verifikasi',
                        ],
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
            }
        });

        $pesan = ($request->keputusan === 'acc') ? 'Servis berhasil diverifikasi dan ditutup.' : 'Laporan dikembalikan ke teknisi untuk direvisi.';
        return redirect()->back()->with('toast_success', $pesan);
    }

    public function getCheckpointTemplates(Request $request)
    {
        $q = trim($request->get('q', ''));
        
        $query = DB::table('master_servis_checkpoints')->where('is_active', true);
        if ($q !== '') {
            $query->where('nama_poin', 'like', "%{$q}%");
        }

        $items = $query->orderBy('nama_poin', 'asc')->get(['id', 'nama_poin']);

        return response()->json($items);
    }

    public function storeMasterCheckpoint(Request $request)
    {
        $request->validate([
            'nama_poin' => 'required|string|max:255'
        ]);

        $namaPoin = trim($request->nama_poin);

        $item = DB::transaction(function () use ($namaPoin) {
            $record = DB::table('master_servis_checkpoints')->where('nama_poin', $namaPoin)->first();
            if (!$record) {
                $id = DB::table('master_servis_checkpoints')->insertGetId([
                    'nama_poin'  => $namaPoin,
                    'is_active'  => true,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
                $record = (object)['id' => $id, 'nama_poin' => $namaPoin];

                $actorNama = Auth::user()->nama ?? Auth::user()->name ?? 'Sistem';
                $catatanLog = "Master Checkpoint Servis tambah: \"{$namaPoin}\" | Status: Aktif | Oleh: {$actorNama}.";
                $this->rekamLog(
                    'tambah_master_checkpoint',
                    $catatanLog,
                    null,
                    null,
                    100,
                    null,
                    ['attributes' => ['master' => 'master_servis_checkpoints', 'nama_poin' => $namaPoin]],
                    'created'
                );
            }

            return $record;
        });

        return response()->json(['status' => 'success', 'data' => $item]);
    }

    public function deleteMasterCheckpoint($id)
    {
        $item = DB::table('master_servis_checkpoints')->where('id', $id)->first();

        if ($item) {
            DB::transaction(function () use ($item, $id) {
                $actorNama = Auth::user()->nama ?? Auth::user()->name ?? 'Sistem';
                $catatanLog = "Master Checkpoint Servis hapus: \"{$item->nama_poin}\" | Status: Dihapus | Oleh: {$actorNama}.";

                $this->rekamLog(
                    'hapus_master_checkpoint',
                    $catatanLog,
                    null,
                    null,
                    100,
                    null,
                    ['old' => ['master' => 'master_servis_checkpoints', 'nama_poin' => $item->nama_poin]],
                    'deleted'
                );

                DB::table('master_servis_checkpoints')->where('id', $id)->delete();
            });
        }

        return response()->json(['status' => 'success']);
    }
}