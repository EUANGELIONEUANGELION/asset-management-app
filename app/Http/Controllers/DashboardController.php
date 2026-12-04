<?php

namespace App\Http\Controllers;

use App\Models\Aset;
use App\Models\Assignment;
use App\Models\PindahAset;
use App\Models\ServisRequest;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Carbon\Carbon;

class DashboardController extends Controller
{
    private const MAX_TABEL = 6;

    // Status final / afkir: dikeluarkan dari seluruh KPI operasional
    private const STATUS_FINAL = ['liquidated', 'dijual', 'rusak_total', 'nonaktif'];

    private const STATUS_READY         = ['ready', 'ready_stock'];
    // Dikunci khusus modul peminjaman (diset 'ready_lending' oleh LaptopLendingController)
    private const STATUS_READY_LENDING = ['ready_lending'];
    private const STATUS_TERSEBAR      = ['terdistribusi'];
    private const STATUS_DIPINJAM      = ['dipinjamkan'];
    // 'maintenance' diset ServisController; sisanya dipertahankan untuk kompatibilitas
    private const STATUS_MAINTENANCE   = ['maintenance', 'maintenance_preventif', 'process_internal', 'process_vendor'];
    // Unit yang masih di alur registrasi (AssetAssignmentController: draft -> ditugaskan -> menunggu_verifikasi)
    private const STATUS_REGISTRASI    = ['draft', 'ditugaskan', 'menunggu_verifikasi', 'menunggu_approval', 'direvisi'];

    public function index()
    {
        $today = Carbon::today();

        // 1. Query dasar aset operasional aktif (case-insensitive, konsisten dgn PreventifController)
        $baseAsetQuery = Aset::whereNotIn(DB::raw('LOWER(status)'), self::STATUS_FINAL)
            ->where(function ($q) {
                $q->whereNull('disposisi')
                  ->orWhereNotIn(DB::raw('LOWER(disposisi)'), ['liquidated', 'dijual', 'nonaktif']);
            });

        // 2. KPI Utama: 1 query GROUP BY menggantikan 6 query count() terpisah
        $statusCounts = (clone $baseAsetQuery)
            ->select(DB::raw('LOWER(status) as st'), DB::raw('count(*) as c'))
            ->groupBy(DB::raw('LOWER(status)'))
            ->pluck('c', 'st')
            ->map(fn($v) => (int) $v)
            ->all();

        $sum = fn(array $keys) => array_sum(array_map(fn($k) => $statusCounts[$k] ?? 0, $keys));

        $totalAset        = array_sum($statusCounts);
        $asetReady        = $sum(self::STATUS_READY);
        $asetReadyLending = $sum(self::STATUS_READY_LENDING);
        $asetTersebar     = $sum(self::STATUS_TERSEBAR);
        $asetDipinjam     = $sum(self::STATUS_DIPINJAM);
        $asetMaintenance  = $sum(self::STATUS_MAINTENANCE);
        $asetRegistrasi   = $sum(self::STATUS_REGISTRASI);
        $asetLainnya      = max(0, $totalAset - ($asetReady + $asetReadyLending + $asetTersebar
                                + $asetDipinjam + $asetMaintenance + $asetRegistrasi));

        // 3. Pie: semua slice dijumlah = Total Aset (Registrasi & Lainnya ditambahkan agar pie utuh)
        $flotPieStatus = [
            ['label' => 'Ready Stock',          'data' => $asetReady,        'color' => '#1ab394'],
            ['label' => 'Pool Peminjaman',      'data' => $asetReadyLending, 'color' => '#8fd6c7'],
            ['label' => 'Terdistribusi Divisi', 'data' => $asetTersebar,     'color' => '#1c84c6'],
            ['label' => 'Dipinjamkan',          'data' => $asetDipinjam,     'color' => '#23c6c8'],
            ['label' => 'Servis / Maintenance', 'data' => $asetMaintenance,  'color' => '#f8ac59'],
            ['label' => 'Proses Registrasi',    'data' => $asetRegistrasi,   'color' => '#7367f0'],
        ];
        if ($asetLainnya > 0) {
            $flotPieStatus[] = ['label' => 'Lainnya', 'data' => $asetLainnya, 'color' => '#d1d5db'];
        }

        // 4. Sebaran per Divisi (kolom `departemen` = Divisi, `sub_departemen` = Departemen)
        //    Hanya mutasi TERKINI per aset (MAX(id)) dan yang belum di-reset (`direset_at` NULL),
        //    supaya riwayat mutasi lama tidak ikut terhitung ke divisi sebelumnya.
        $latestMutasi = DB::table('perpindahan_aset')
            ->select(DB::raw('MAX(id)'))
            ->when(Schema::hasColumn('perpindahan_aset', 'direset_at'), fn($q) => $q->whereNull('direset_at'))
            ->groupBy('aset_id');

        $divisiStats = DB::table('perpindahan_aset')
            ->join('aset', 'perpindahan_aset.aset_id', '=', 'aset.id')
            ->whereIn('perpindahan_aset.id', $latestMutasi)
            ->whereRaw('LOWER(aset.status) = ?', ['terdistribusi'])
            ->whereNotNull('perpindahan_aset.departemen')
            ->whereNotIn('perpindahan_aset.departemen', ['', '—', '-'])
            ->select('perpindahan_aset.departemen as label', DB::raw('count(DISTINCT perpindahan_aset.aset_id) as total'))
            ->groupBy('perpindahan_aset.departemen')
            ->orderByDesc('total')
            ->take(8)
            ->get();

        if ($divisiStats->isEmpty()) {
            $divisiStats = DB::table('asset_attributes')
                ->whereIn('aset_id', (clone $baseAsetQuery)->select('id'))
                ->whereIn('attribute_name', ['departemen', 'divisi', 'dept'])
                ->whereNotNull('attribute_value')
                ->whereNotIn('attribute_value', ['', '—', '-'])
                ->select('attribute_value as label', DB::raw('count(DISTINCT aset_id) as total'))
                ->groupBy('attribute_value')
                ->orderByDesc('total')
                ->take(8)
                ->get();
        }

        $lineDivisiTicks = [];
        $lineDivisiData  = [];
        foreach ($divisiStats as $idx => $d) {
            $lbl = mb_strlen($d->label) > 13 ? mb_substr($d->label, 0, 11) . '..' : $d->label;
            $lineDivisiTicks[] = [$idx, $lbl];
            $lineDivisiData[]  = [$idx, (int) $d->total];
        }

        // 5. Kategori Hardware: 1 aset = 1 kategori (prioritas jenis > kategori > jenis_alat),
        //    nilai dinormalisasi (trim + case-insensitive) agar persentase tidak > 100%.
        $prioritas = ['jenis' => 1, 'kategori' => 2, 'jenis_alat' => 3];

        $kategoriPerAset = DB::table('asset_attributes')
            ->whereIn('aset_id', (clone $baseAsetQuery)->select('id'))
            ->whereIn('attribute_name', array_keys($prioritas))
            ->whereNotNull('attribute_value')
            ->whereNotIn('attribute_value', ['', '—', '-'])
            ->select('aset_id', 'attribute_name', 'attribute_value')
            ->get()
            ->groupBy('aset_id')
            ->map(fn($rows) => $rows->sortBy(fn($r) => $prioritas[$r->attribute_name] ?? 9)->first()->attribute_value);

        $allCategoriesData = $kategoriPerAset
            ->groupBy(fn($v) => mb_strtolower(trim($v)))
            ->map(fn($g) => [
                'label' => trim($g->first()),
                'total' => $g->count(),
                'pct'   => $totalAset > 0 ? round(($g->count() / $totalAset) * 100, 1) : 0,
            ])
            ->sortByDesc('total')
            ->values()
            ->toArray();

        // 6. Antrean Approval Lintas Modul
        $pendingRegis = Assignment::with(['aset', 'sender'])
            ->whereIn('jenis_tugas', ['input_officer', 'direct_input', 'input_baru'])
            ->whereIn('status', ['menunggu_approval', 'menunggu_verifikasi', 'menunggu_validasi'])
            ->latest()->get();

        $pendingDist = Assignment::with(['aset', 'receiver'])
            ->where('jenis_tugas', 'distribusi_divisi')
            ->whereIn('status', ['menunggu_validasi', 'dalam_distribusi', 'pending_reassignment'])
            ->latest()->get();

        $pendingServ = ServisRequest::with(['aset'])
            ->whereIn('status_servis', ['menunggu_penugasan', 'menunggu_verifikasi'])
            ->latest()->get();

        // Pembatalan Preventif yang menunggu persetujuan (PreventifController: status 'menunggu_batal')
        $pendingPreventif = collect();
        if (Schema::hasTable('preventif_records')) {
            $pendingPreventif = DB::table('preventif_records')
                ->leftJoin('aset', 'preventif_records.aset_id', '=', 'aset.id')
                ->where('preventif_records.status', 'menunggu_batal')
                ->select('preventif_records.*', 'aset.hostname', 'aset.no_aset')
                ->orderByDesc('preventif_records.updated_at')
                ->get();
        }

        // Tiket Pindah/Tarik Aset yang belum tuntas.
        // Pembatalan tiket dicatat di log (bukan kolom status), jadi yang sudah dibatalkan dikeluarkan lewat log.
        $pendingPindah = PindahAset::with(['aset', 'supervisor'])
            ->whereNotIn('status', ['selesai_acc', 'dibatalkan'])
            ->when(Schema::hasTable('assignment_revision_logs'), function ($q) {
                $q->whereNotIn('id', DB::table('assignment_revision_logs')
                    ->where('action_type', 'tiket_dibatalkan')
                    ->whereNotNull('assignment_id')
                    ->select('assignment_id'));
            })
            ->latest()->get();

        $antreanApproval = collect()
            ->concat($pendingRegis->map(fn($i) => [
                'hostname' => $i->aset?->hostname ?: ($i->aset?->no_aset ?? 'DRAFT'),
                'pengaju'  => $i->sender->nama ?? 'Officer',
                'modul'    => 'Registrasi Aset',
                'status'   => str_replace('_', ' ', $i->status),
                'warna'    => '#4f46e5',
                'waktu'    => $i->created_at,
            ]))
            ->concat($pendingServ->map(fn($i) => [
                'hostname' => $i->aset?->hostname ?: ($i->aset?->no_aset ?? '—'),
                'pengaju'  => $i->nama_pelapor . ($i->departemen_pelapor ? ' (' . $i->departemen_pelapor . ')' : ''),
                'modul'    => 'Permohonan Servis',
                'status'   => str_replace('_', ' ', $i->status_servis),
                'warna'    => '#d97706',
                'waktu'    => $i->created_at,
            ]))
            ->concat($pendingDist->map(fn($i) => [
                'hostname' => $i->aset?->hostname ?: ($i->aset?->no_aset ?? '—'),
                'pengaju'  => $i->receiver->nama ?? 'Kurir',
                'modul'    => 'Distribusi Divisi',
                'status'   => str_replace('_', ' ', $i->status),
                'warna'    => '#2563eb',
                'waktu'    => $i->created_at,
            ]))
            ->concat($pendingPreventif->map(fn($i) => [
                'hostname' => $i->hostname ?: ($i->no_aset ?? '—'),
                'pengaju'  => $i->requested_batal_nama ?: ($i->teknisi_nama ?? 'Teknisi'),
                'modul'    => 'Batal Preventif',
                'status'   => 'menunggu batal',
                'warna'    => '#db2777',
                'waktu'    => Carbon::parse($i->updated_at ?? $i->created_at),
            ]))
            ->concat($pendingPindah->map(fn($i) => [
                'hostname' => $i->aset?->hostname ?: ($i->aset?->no_aset ?? '—'),
                'pengaju'  => $i->supervisor->nama ?? 'Supervisor',
                'modul'    => 'Pindah / Tarik Aset',
                'status'   => str_replace('_', ' ', $i->status),
                'warna'    => '#0d9488',
                'waktu'    => $i->created_at,
            ]))
            ->sortByDesc('waktu')
            ->take(self::MAX_TABEL)
            ->values();

        $totalPendingApproval = $pendingRegis->count() + $pendingDist->count() + $pendingServ->count()
                              + $pendingPreventif->count() + $pendingPindah->count();

        // 7. Penugasan Aktif Lapangan
        $statusPenugasanAktif = [
            'pending', 'in_progress', 'process', 'sedang_dikerjakan',
            'ditugaskan', 'dikerjakan', 'menunggu_verifikasi',
            'dalam_distribusi', 'menunggu_penugasan', 'menunggu_approval',
        ];

        $penugasanAktif = Assignment::with(['aset', 'receiver'])
            ->whereIn('status', $statusPenugasanAktif)
            ->latest('updated_at')
            ->take(self::MAX_TABEL)
            ->get();

        $totalPenugasanAktif = Assignment::whereIn('status', $statusPenugasanAktif)->count();

        // 8. Ringkasan Servis (status_servis dari ServisController)
        $servisCounts = ServisRequest::whereIn('status_servis', ['menunggu_penugasan', 'dikerjakan', 'menunggu_verifikasi'])
            ->select('status_servis', DB::raw('count(*) as c'))
            ->groupBy('status_servis')
            ->pluck('c', 'status_servis');

        $ringkasanServis = [
            'antrean'    => (int) ($servisCounts['menunggu_penugasan'] ?? 0),
            'dikerjakan' => (int) ($servisCounts['dikerjakan'] ?? 0),
            'verifikasi' => (int) ($servisCounts['menunggu_verifikasi'] ?? 0),
        ];

        // 9. Ringkasan Preventif & Stok QR
        $ringkasanPreventif = ['bulan_ini' => 0, 'menunggu_batal' => $pendingPreventif->count()];
        if (Schema::hasTable('preventif_records')) {
            $ringkasanPreventif['bulan_ini'] = DB::table('preventif_records')
                ->where('status', 'selesai')
                ->whereBetween('tanggal_pelaksanaan', [
                    $today->copy()->startOfMonth()->toDateString(),
                    $today->copy()->endOfMonth()->toDateString(),
                ])->count();
        }

        $ringkasanQr = ['total' => 0, 'kosong' => 0, 'terisi' => 0];
        if (Schema::hasTable('qr_pool')) {
            $qr = DB::table('qr_pool')->select('status', DB::raw('count(*) as c'))->groupBy('status')->pluck('c', 'status');
            $ringkasanQr = [
                'total'  => (int) $qr->sum(),
                'kosong' => (int) ($qr['kosong'] ?? 0),
                'terisi' => (int) ($qr['terisi'] ?? 0),
            ];
        }

        // 10. Peminjaman Unit Aktif (istilah deadline sama dgn LaptopLendingController@index)
        $semuaPeminjaman = Assignment::with(['aset.ptPemilik', 'peminjaman.lendingUnit'])
            ->whereIn('jenis_tugas', ['peminjaman_laptop', 'peminjaman_langsung_admin'])
            ->where('status', 'dipinjamkan')
            ->latest('created_at')
            ->get()
            ->map(function ($task) use ($today) {
                $statusDeadline = 'normal';
                $sisaHari = null;
                if ($task->peminjaman && $task->peminjaman->tanggal_selesai) {
                    $tglSelesai = Carbon::parse($task->peminjaman->tanggal_selesai)->startOfDay();
                    $sisaHari   = (int) $today->diffInDays($tglSelesai, false);
                    if ($sisaHari < 0)        $statusDeadline = 'expired';
                    elseif ($sisaHari === 0)  $statusDeadline = 'today';
                    elseif ($sisaHari === 1)  $statusDeadline = 'h_minus_1';
                }
                $task->status_deadline = $statusDeadline;
                $task->sisa_hari       = $sisaHari;
                return $task;
            });

        $ringkasanPeminjaman = [
            'total'     => $semuaPeminjaman->count(),
            'expired'   => $semuaPeminjaman->where('status_deadline', 'expired')->count(),
            'today'     => $semuaPeminjaman->where('status_deadline', 'today')->count(),
            'h_minus_1' => $semuaPeminjaman->where('status_deadline', 'h_minus_1')->count(),
        ];

        $daftarPeminjamanAktif = $semuaPeminjaman
            ->sortBy(fn($t) => ['expired' => 0, 'today' => 1, 'h_minus_1' => 2, 'normal' => 3][$t->status_deadline])
            ->take(self::MAX_TABEL)
            ->values();

        // 11. Live Activity Log
        $recentActivities = collect();
        if (Schema::hasTable('assignment_revision_logs')) {
            $recentActivities = DB::table('assignment_revision_logs')
                ->leftJoin('aset', 'assignment_revision_logs.aset_id', '=', 'aset.id')
                ->select('assignment_revision_logs.*', 'aset.no_aset', 'aset.hostname')
                ->latest('assignment_revision_logs.created_at')
                ->take(self::MAX_TABEL)
                ->get()
                ->map(fn($log) => (object) [
                    'causer_name' => $log->actor_nama ?: 'Sistem',
                    'description' => $log->catatan ?: strtoupper(str_replace('_', ' ', $log->action_type)),
                    'hostname'    => $log->hostname ?: ($log->no_aset ?: '—'),
                    'created_at'  => Carbon::parse($log->created_at),
                ]);
        }

        return view('dashboard.index', compact(
            'totalAset',
            'asetReady',
            'asetReadyLending',
            'asetTersebar',
            'asetDipinjam',
            'asetMaintenance',
            'asetRegistrasi',
            'flotPieStatus',
            'lineDivisiTicks',
            'lineDivisiData',
            'allCategoriesData',
            'antreanApproval',
            'totalPendingApproval',
            'penugasanAktif',
            'totalPenugasanAktif',
            'ringkasanServis',
            'ringkasanPreventif',
            'ringkasanQr',
            'ringkasanPeminjaman',
            'daftarPeminjamanAktif',
            'recentActivities'
        ));
    }
}