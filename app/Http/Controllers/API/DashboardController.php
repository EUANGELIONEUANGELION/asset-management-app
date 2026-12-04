<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Aset;
use App\Models\Assignment;
use App\Models\PindahAset;
use App\Models\ServisRequest;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

class DashboardController extends Controller
{
    private const MAX_TABEL = 6;
    private const KOLOM_PENERIMA = 'assigned_to';
    private const ROLE_APPROVER = ['supervisor', 'admin', 'superadmin'];
    private const STATUS_FINAL = ['liquidated', 'dijual', 'rusak_total', 'nonaktif'];

    private const STATUS_READY         = ['ready', 'ready_stock'];
    private const STATUS_READY_LENDING = ['ready_lending'];
    private const STATUS_TERSEBAR      = ['terdistribusi'];
    private const STATUS_DIPINJAM      = ['dipinjamkan'];
    private const STATUS_MAINTENANCE   = ['maintenance', 'maintenance_preventif', 'process_internal', 'process_vendor'];
    private const STATUS_REGISTRASI    = ['draft', 'ditugaskan', 'menunggu_verifikasi', 'menunggu_approval', 'direvisi'];

    public function index(Request $request): JsonResponse
    {
        try {
            $user = $request->user();
            if (!$user) {
                return response()->json(['success' => false, 'message' => 'Unauthenticated.'], 401);
            }

            $today      = Carbon::today();
            $userId     = $user->id;
            $isApprover = in_array($this->resolveRole($user), self::ROLE_APPROVER, true);

            $kolomPenerima = Schema::hasColumn('assignments', self::KOLOM_PENERIMA)
                ? self::KOLOM_PENERIMA
                : (Schema::hasColumn('assignments', 'receiver_id') ? 'receiver_id' : 'assigned_to');

            $baseAsetQuery = Aset::whereNotIn(DB::raw('LOWER(status)'), self::STATUS_FINAL);

            if (Schema::hasColumn('aset', 'disposisi')) {
                $baseAsetQuery->where(function ($q) {
                    $q->whereNull('disposisi')
                      ->orWhereNotIn(DB::raw('LOWER(disposisi)'), ['liquidated', 'dijual', 'nonaktif']);
                });
            }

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

            $chartStatus = [
                ['label' => 'Ready Stock',          'total' => $asetReady,        'color' => '#1ab394'],
                ['label' => 'Pool Peminjaman',      'total' => $asetReadyLending, 'color' => '#8fd6c7'],
                ['label' => 'Terdistribusi Divisi', 'total' => $asetTersebar,     'color' => '#1c84c6'],
                ['label' => 'Dipinjamkan',          'total' => $asetDipinjam,     'color' => '#23c6c8'],
                ['label' => 'Servis / Maintenance', 'total' => $asetMaintenance,  'color' => '#f8ac59'],
                ['label' => 'Proses Registrasi',    'total' => $asetRegistrasi,   'color' => '#7367f0'],
            ];
            if ($asetLainnya > 0) {
                $chartStatus[] = ['label' => 'Lainnya', 'total' => $asetLainnya, 'color' => '#d1d5db'];
            }

            $divisiStats = collect();
            if (Schema::hasTable('perpindahan_aset')) {
                $latestMutasi = DB::table('perpindahan_aset')
                    ->select(DB::raw('MAX(id)'))
                    ->when(Schema::hasColumn('perpindahan_aset', 'direset_at'), fn($q) => $q->whereNull('direset_at'))
                    ->groupBy('aset_id');

                $divisiStats = DB::table('perpindahan_aset')
                    ->join('aset', 'perpindahan_aset.aset_id', '=', 'aset.id')
                    ->whereIn('perpindahan_aset.id', $latestMutasi)
                    ->whereRaw('LOWER(aset.status) = ?', ['terdistribusi'])
                    ->whereNotNull('perpindahan_aset.departemen')
                    ->whereNotIn('perpindahan_aset.departemen', ['', '—', '-', 'null'])
                    ->select('perpindahan_aset.departemen as label', DB::raw('count(DISTINCT perpindahan_aset.aset_id) as total'))
                    ->groupBy('perpindahan_aset.departemen')
                    ->orderByDesc('total')
                    ->get();
            }

            if ($divisiStats->isEmpty() && Schema::hasTable('asset_attributes')) {
                $divisiStats = DB::table('asset_attributes')
                    ->whereIn('aset_id', (clone $baseAsetQuery)->select('id'))
                    ->whereIn('attribute_name', ['departemen', 'divisi', 'dept', 'divisi_pemakai', 'lokasi_departemen'])
                    ->whereNotNull('attribute_value')
                    ->whereNotIn('attribute_value', ['', '—', '-', 'null'])
                    ->select('attribute_value as label', DB::raw('count(DISTINCT aset_id) as total'))
                    ->groupBy('attribute_value')
                    ->orderByDesc('total')
                    ->get();
            }

            $chartDivisi = $divisiStats->map(fn($item) => [
                'label' => trim($item->label),
                'total' => (int) $item->total,
            ])->values();

            $prioritas = ['jenis' => 1, 'kategori' => 2, 'jenis_alat' => 3];

            $kategoriPerAset = Schema::hasTable('asset_attributes')
                ? DB::table('asset_attributes')
                    ->whereIn('aset_id', (clone $baseAsetQuery)->select('id'))
                    ->whereIn('attribute_name', array_keys($prioritas))
                    ->whereNotNull('attribute_value')
                    ->whereNotIn('attribute_value', ['', '—', '-', 'null'])
                    ->select('aset_id', 'attribute_name', 'attribute_value')
                    ->get()
                    ->groupBy('aset_id')
                    ->map(fn($rows) => $rows->sortBy(fn($r) => $prioritas[$r->attribute_name] ?? 9)->first()->attribute_value)
                : collect();

            $chartCategories = $kategoriPerAset
                ->groupBy(fn($v) => mb_strtolower(trim($v)))
                ->map(fn($g) => [
                    'label' => trim($g->first()),
                    'total' => $g->count(),
                    'pct'   => $totalAset > 0 ? round(($g->count() / $totalAset) * 100, 1) : 0,
                ])
                ->sortByDesc('total')
                ->values();

            $allPendingSorted = $isApprover ? $this->antreanApproval() : collect();

            $statusPenugasanAktif = [
                'pending', 'in_progress', 'process', 'sedang_dikerjakan',
                'ditugaskan', 'dikerjakan', 'menunggu_verifikasi',
                'dalam_distribusi', 'menunggu_penugasan', 'menunggu_approval',
            ];

            $penugasanQuery = fn() => Assignment::whereIn('status', $statusPenugasanAktif)
                ->where($kolomPenerima, $userId);

            $totalPenugasanAktif = $penugasanQuery()->count();

            $penugasanAktif = $penugasanQuery()
                ->with(['aset', 'receiver'])
                ->latest('updated_at')
                ->take(self::MAX_TABEL)
                ->get()
                ->map(function ($tugas) {
                    $progress = (int) ($tugas->progress_percent ?? 0);
                    return [
                        'no_aset'      => $tugas->aset?->no_aset ?? '—',
                        'no_sap'       => $tugas->aset?->no_sap ?? '—',
                        'status'       => strtoupper(str_replace('_', ' ', $tugas->status ?? '-')),
                        'progress'     => "{$progress}%",
                        '_jenis_tugas' => strtoupper(str_replace('_', ' ', $tugas->jenis_tugas ?? '-')),
                        '_hostname'    => $tugas->aset?->hostname ?: ($tugas->aset?->no_aset ?? '—'),
                        '_time_ago'    => $tugas->created_at ? $tugas->created_at->diffForHumans() : '-',
                        '_raw_status'  => strtolower($tugas->status ?? ''),
                    ];
                });

            $ringkasanServis = ['antrean' => 0, 'dikerjakan' => 0, 'verifikasi' => 0];
            if (Schema::hasTable('servis_requests')) {
                $servisCounts = ServisRequest::whereIn('status_servis', ['menunggu_penugasan', 'dikerjakan', 'menunggu_verifikasi'])
                    ->select('status_servis', DB::raw('count(*) as c'))
                    ->groupBy('status_servis')
                    ->pluck('c', 'status_servis');

                $ringkasanServis = [
                    'antrean'    => (int) ($servisCounts['menunggu_penugasan'] ?? 0),
                    'dikerjakan' => (int) ($servisCounts['dikerjakan'] ?? 0),
                    'verifikasi' => (int) ($servisCounts['menunggu_verifikasi'] ?? 0),
                ];
            }

            $ringkasanPreventif = ['bulan_ini' => 0, 'menunggu_batal' => 0];
            if (Schema::hasTable('preventif_records')) {
                if ($isApprover) {
                    $ringkasanPreventif['menunggu_batal'] = DB::table('preventif_records')
                        ->where('status', 'menunggu_batal')
                        ->count();
                }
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

            $semuaPeminjaman = Assignment::with(['aset.ptPemilik', 'peminjaman.lendingUnit'])
                ->whereIn('jenis_tugas', ['peminjaman_laptop', 'peminjaman_langsung_admin'])
                ->where('status', 'dipinjamkan')
                ->when(!$isApprover, fn($q) => $q->where($kolomPenerima, $userId))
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
                ->values()
                ->map(fn($t) => [
                    'no_aset'          => $t->aset?->no_aset ?? '—',
                    'no_sap'           => $t->aset?->no_sap ?? '—',
                    'status'           => strtoupper(str_replace('_', ' ', $t->status ?? 'DIPINJAMKAN')),
                    'progress'         => ((int) ($t->progress_percent ?? 0)) . '%',
                    '_hostname'        => $t->peminjaman?->lendingUnit?->hostname ?: ($t->aset?->hostname ?: ($t->aset?->no_aset ?? '—')),
                    '_peminjam'        => $t->peminjaman?->nama_penerima ?? '—',
                    '_departemen'      => $t->peminjaman?->departemen ?? '—',
                    '_status_deadline' => $t->status_deadline,
                    '_sisa_hari'       => $t->sisa_hari,
                ]);

            $recentActivities = collect();
            if (Schema::hasTable('assignment_revision_logs')) {
                $recentActivities = DB::table('assignment_revision_logs')
                    ->leftJoin('aset', 'assignment_revision_logs.aset_id', '=', 'aset.id')
                    ->select('assignment_revision_logs.*', 'aset.no_aset', 'aset.no_sap', 'aset.hostname')
                    ->when(!$isApprover, function ($q) use ($user, $userId) {
                        if (Schema::hasColumn('assignment_revision_logs', 'actor_id')) {
                            $q->where('assignment_revision_logs.actor_id', $userId);
                        } else {
                            $q->where('assignment_revision_logs.actor_nama', $user->nama ?? $user->name ?? '');
                        }
                    })
                    ->latest('assignment_revision_logs.created_at')
                    ->take(self::MAX_TABEL)
                    ->get()
                    ->map(function ($log) {
                        $aksi = strtoupper(str_replace('_', ' ', $log->action_type ?? 'AKTIVITAS'));
                        $unit = $log->no_aset ?: ($log->hostname ?: '—');
                        return [
                            'no_aset'      => $log->no_aset ?? '—',
                            'no_sap'       => $log->no_sap ?? '—',
                            'status'       => $aksi,
                            'progress'     => ((int) ($log->progress_percent ?? 100)) . '%',
                            '_causer'      => $log->actor_nama ?: 'Sistem',
                            '_hostname'    => $log->hostname ?: ($log->no_aset ?: '—'),
                            '_description' => "{$aksi} pada unit {$unit}. Untuk detail lebih lanjut bisa dicek lewat peramban web.",
                            '_time'        => Carbon::parse($log->created_at)->format('H:i'),
                            '_time_ago'    => Carbon::parse($log->created_at)->diffForHumans(),
                        ];
                    });
            }

            $badgeAsetMasuk = Assignment::whereIn('jenis_tugas', ['input_officer', 'direct_input', 'input_baru'])
                ->where(function ($q) use ($userId, $isApprover) {
                    if ($isApprover) {
                        $q->whereIn('status', ['menunggu_approval', 'menunggu_verifikasi', 'menunggu_validasi']);
                    } else {
                        $q->where('status', 'ditugaskan');
                    }
                })
                ->when(!$isApprover, fn($q) => $q->where($kolomPenerima, $userId))
                ->count();

            $badgeServis = 0;
            if (Schema::hasTable('servis_requests')) {
                $badgeServis = ServisRequest::where(function ($q) use ($userId, $kolomPenerima, $isApprover) {
                    if ($isApprover) {
                        $q->whereIn('status_servis', ['menunggu_penugasan', 'menunggu_verifikasi']);
                    } else {
                        $q->where('status_servis', 'dikerjakan')
                          ->whereHas('assignment', fn($aq) => $aq->where($kolomPenerima, $userId));
                    }
                })->count();
            }

            $badgePreventif = (int) ($ringkasanPreventif['menunggu_batal'] ?? 0);

            $badgePindahAset = 0;
            if (Schema::hasTable('pindah_aset')) {
                $badgePindahAset += PindahAset::whereNotIn('status', ['selesai_acc', 'dibatalkan'])
                    ->when(Schema::hasTable('assignment_revision_logs'), function ($q) {
                        $q->whereNotIn('id', DB::table('assignment_revision_logs')
                            ->where('action_type', 'tiket_dibatalkan')
                            ->whereNotNull('assignment_id')
                            ->select('assignment_id'));
                    })->count();
            }
            if ($isApprover && Schema::hasTable('aset_disposisi') && Schema::hasColumn('aset_disposisi', 'status_approval')) {
                $badgePindahAset += DB::table('aset_disposisi')
                    ->where('status_approval', 'pending')
                    ->count();
            }

            $badgePinjamLaptop = (int) ($ringkasanPeminjaman['expired'] ?? 0)
                + (int) ($ringkasanPeminjaman['today'] ?? 0)
                + (int) ($ringkasanPeminjaman['h_minus_1'] ?? 0);

            $modulBadges = [
                'Aset Masuk'    => $badgeAsetMasuk,
                'Servis'        => $badgeServis,
                'Preventif'     => $badgePreventif,
                'Pindah Aset'   => $badgePindahAset,
                'Pinjam Laptop' => $badgePinjamLaptop,
            ];

            return response()->json([
                'success' => true,
                'data'    => [
                    'meta' => [
                        'is_approver' => $isApprover,
                        'scope'       => $isApprover ? 'all' : 'mine',
                    ],
                    'kpi' => [
                        'total_aset'    => $totalAset,
                        'ready'         => $asetReady,
                        'ready_lending' => $asetReadyLending,
                        'terdistribusi' => $asetTersebar,
                        'dipinjam'      => $asetDipinjam,
                        'maintenance'   => $asetMaintenance,
                        'registrasi'    => $asetRegistrasi,
                    ],
                    'charts' => [
                        'status_alokasi'    => $chartStatus,
                        'sebaran_divisi'    => $chartDivisi,
                        'kategori_hardware' => $chartCategories,
                    ],
                    'pending_approvals' => [
                        'total' => $allPendingSorted->count(),
                        'all'   => $allPendingSorted->take(self::MAX_TABEL)->values(),
                    ],
                    'penugasan_aktif' => [
                        'total' => $totalPenugasanAktif,
                        'items' => $penugasanAktif,
                    ],
                    'ringkasan_operasional' => [
                        'servis'     => $ringkasanServis,
                        'preventif'  => $ringkasanPreventif,
                        'qr_pool'    => $ringkasanQr,
                        'peminjaman' => $ringkasanPeminjaman,
                    ],
                    'modul_badges'      => $modulBadges,
                    'peminjaman_aktif'  => $daftarPeminjamanAktif,
                    'recent_activities' => $recentActivities,
                ],
            ]);
        } catch (\Throwable $e) {
            Log::error('[Api\DashboardController@index] Error: ' . $e->getMessage(), [
                'file' => $e->getFile(),
                'line' => $e->getLine(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Gagal memuat data dashboard: ' . $e->getMessage(),
            ], 500);
        }
    }

    private function resolveRole($user): string
    {
        $raw = $user->role ?? $user->role_name ?? '';
        if (is_object($raw)) {
            $raw = $raw->name ?? $raw->nama ?? '';
        }
        return strtolower(trim((string) $raw));
    }

    private function antreanApproval(): Collection
    {
        $pendingRegistrasi = Assignment::with(['aset', 'sender'])
            ->whereIn('jenis_tugas', ['input_officer', 'direct_input', 'input_baru'])
            ->whereIn('status', ['menunggu_approval', 'menunggu_verifikasi', 'menunggu_validasi'])
            ->latest()->get()
            ->map(fn($i) => [
                'no_aset'     => $i->aset?->no_aset ?? 'DRAFT',
                'no_sap'      => $i->aset?->no_sap ?? '—',
                'status'      => strtoupper(str_replace('_', ' ', $i->status ?? '-')),
                'progress'    => ((int) ($i->progress_percent ?? 0)) . '%',
                '_hostname'   => $i->aset?->hostname ?: ($i->aset?->no_aset ?? 'DRAFT'),
                '_pengaju'    => $i->sender?->nama ?? $i->sender?->name ?? 'Officer',
                '_modul'      => 'Registrasi Aset',
                '_created_at' => $i->created_at?->diffForHumans(),
                '_timestamp'  => $i->created_at,
            ]);

        $pendingServis = Schema::hasTable('servis_requests')
            ? ServisRequest::with(['aset'])
                ->whereIn('status_servis', ['menunggu_penugasan', 'menunggu_verifikasi'])
                ->latest()->get()
                ->map(fn($i) => [
                    'no_aset'     => $i->aset?->no_aset ?? '—',
                    'no_sap'      => $i->aset?->no_sap ?? '—',
                    'status'      => strtoupper(str_replace('_', ' ', $i->status_servis ?? '-')),
                    'progress'    => '10%',
                    '_hostname'   => $i->aset?->hostname ?: ($i->aset?->no_aset ?? '—'),
                    '_pengaju'    => $i->nama_pelapor . ($i->departemen_pelapor ? ' (' . $i->departemen_pelapor . ')' : ''),
                    '_modul'      => 'Permohonan Servis',
                    '_created_at' => $i->created_at?->diffForHumans(),
                    '_timestamp'  => $i->created_at,
                ])
            : collect();

        $pendingDistribusi = Assignment::with(['aset', 'receiver'])
            ->where('jenis_tugas', 'distribusi_divisi')
            ->whereIn('status', ['menunggu_validasi', 'dalam_distribusi', 'pending_reassignment'])
            ->latest()->get()
            ->map(fn($i) => [
                'no_aset'     => $i->aset?->no_aset ?? '—',
                'no_sap'      => $i->aset?->no_sap ?? '—',
                'status'      => strtoupper(str_replace('_', ' ', $i->status ?? '-')),
                'progress'    => ((int) ($i->progress_percent ?? 0)) . '%',
                '_hostname'   => $i->aset?->hostname ?: ($i->aset?->no_aset ?? '—'),
                '_pengaju'    => $i->receiver?->nama ?? $i->receiver?->name ?? 'Kurir',
                '_modul'      => 'Distribusi Divisi',
                '_created_at' => $i->created_at?->diffForHumans(),
                '_timestamp'  => $i->created_at,
            ]);

        $pendingPreventif = collect();
        if (Schema::hasTable('preventif_records')) {
            $pendingPreventif = DB::table('preventif_records')
                ->leftJoin('aset', 'preventif_records.aset_id', '=', 'aset.id')
                ->where('preventif_records.status', 'menunggu_batal')
                ->select('preventif_records.*', 'aset.hostname', 'aset.no_aset', 'aset.no_sap')
                ->orderByDesc('preventif_records.updated_at')
                ->get()
                ->map(function ($i) {
                    $waktu = Carbon::parse($i->updated_at ?? $i->created_at);
                    return [
                        'no_aset'     => $i->no_aset ?? '—',
                        'no_sap'      => $i->no_sap ?? '—',
                        'status'      => 'MENUNGGU BATAL',
                        'progress'    => '50%',
                        '_hostname'   => $i->hostname ?: ($i->no_aset ?? '—'),
                        '_pengaju'    => $i->requested_batal_nama ?: ($i->teknisi_nama ?? 'Teknisi'),
                        '_modul'      => 'Batal Preventif',
                        '_created_at' => $waktu->diffForHumans(),
                        '_timestamp'  => $waktu,
                    ];
                });
        }

        $pendingPenarikan = Schema::hasTable('pindah_aset')
            ? PindahAset::with(['aset', 'supervisor'])
                ->whereNotIn('status', ['selesai_acc', 'dibatalkan'])
                ->when(Schema::hasTable('assignment_revision_logs'), function ($q) {
                    $q->whereNotIn('id', DB::table('assignment_revision_logs')
                        ->where('action_type', 'tiket_dibatalkan')
                        ->whereNotNull('assignment_id')
                        ->select('assignment_id'));
                })
                ->latest()->get()
                ->map(fn($i) => [
                    'no_aset'     => $i->aset?->no_aset ?? '—',
                    'no_sap'      => $i->aset?->no_sap ?? '—',
                    'status'      => strtoupper(str_replace('_', ' ', $i->status ?? '-')),
                    'progress'    => '50%',
                    '_hostname'   => $i->aset?->hostname ?: ($i->aset?->no_aset ?? '—'),
                    '_pengaju'    => $i->supervisor?->nama ?? $i->supervisor?->name ?? 'Supervisor',
                    '_modul'      => 'Pindah / Tarik Aset',
                    '_created_at' => $i->created_at?->diffForHumans(),
                    '_timestamp'  => $i->created_at,
                ])
            : collect();

        return collect()
            ->concat($pendingRegistrasi)
            ->concat($pendingServis)
            ->concat($pendingDistribusi)
            ->concat($pendingPreventif)
            ->concat($pendingPenarikan)
            ->sortByDesc('_timestamp')
            ->values();
    }
}