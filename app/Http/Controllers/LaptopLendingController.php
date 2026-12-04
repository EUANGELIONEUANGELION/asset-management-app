<?php

namespace App\Http\Controllers;

use App\Jobs\SendWhatsAppJob;
use App\Models\Assignment;
use App\Models\Aset;
use App\Models\MasterLendingUnit;
use App\Models\Peminjaman;
use App\Models\MasterDepartemen;
use App\Models\MasterLokasi;
use App\Models\MasterPtPemilik;
use App\Models\MasterBrand;
use App\Models\MasterRuangan;
use App\Models\User;
use App\Services\LocalAlertService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpFoundation\Response;

class LaptopLendingController extends Controller
{
    private const ALLOWED_LENDING_TYPES = [
        'peminjaman_laptop',
        'peminjaman_langsung_admin',
        'peminjaman_device',
    ];

    private function bersihkanTeksLending(?string $text): string
    {
        if ($text === null) {
            return '';
        }
        $clean = preg_replace('/\s+/', ' ', trim($text));
        return ($clean === '-' || $clean === '—') ? '' : $clean;
    }

    private function kirimNotifikasiLending(string $nomorTarget, string $pesan): void
    {
        $nomor = preg_replace('/[^0-9]/', '', $nomorTarget);
        if ($nomor === '') {
            return;
        }

        try {
            if (class_exists(LocalAlertService::class)) {
                app(LocalAlertService::class)->recordFromWhatsApp((string) $nomor, (string) $pesan);
            }
        } catch (\Throwable $e) {
            Log::error('[LocalAlert Lending] Gagal mencatat notifikasi in-app: ' . $e->getMessage());
        }

        try {
            if (class_exists(SendWhatsAppJob::class)) {
                SendWhatsAppJob::dispatch($nomor, $pesan)->afterCommit();
            }
        } catch (\Throwable $e) {
            Log::error('[WA Gateway Lending] Gagal dispatch: ' . $e->getMessage());
        }
    }

    /**
     * Kirim notifikasi keterlambatan / jatuh tempo peminjaman (maksimal 1x per assignment per hari)
     * agar web maupun mobile/polling bisa memicu alert tanpa duplikasi spam.
     */
    public function notifikasiKeterlambatanAktif(bool $force = false): int
    {
        $today = Carbon::today();
        $todayStr = $today->toDateString();
        $terkirim = 0;

        $aktifAssignments = Assignment::with(['peminjaman.lendingUnit', 'aset'])
            ->whereIn('jenis_tugas', self::ALLOWED_LENDING_TYPES)
            ->where('status', 'dipinjamkan')
            ->whereHas('peminjaman', function ($q) use ($todayStr) {
                $q->whereNotNull('tanggal_selesai')
                  ->whereDate('tanggal_selesai', '<=', $todayStr);
            })
            ->get();

        if ($aktifAssignments->isEmpty()) {
            return 0;
        }

        $penerimaList = User::whereIn('role', ['admin', 'supervisor', 'superadmin', 'officer'])
            ->whereNotNull('no_telepon')
            ->get();

        foreach ($aktifAssignments as $task) {
            $pmj = $task->peminjaman;
            if (!$pmj || !$pmj->tanggal_selesai) {
                continue;
            }

            $tglSelesai = Carbon::parse($pmj->tanggal_selesai)->startOfDay();
            $sisaHari   = (int) $today->diffInDays($tglSelesai, false);
            if ($sisaHari > 0) {
                continue;
            }

            $hostName = $pmj->lendingUnit?->hostname
                ?: ($task->aset?->hostname ?: ($task->aset?->no_aset ?: 'Unit'));

            if (!$force && Schema::hasTable('assignment_revision_logs')) {
                $sudahDikirimHariIni = DB::table('assignment_revision_logs')
                    ->where('assignment_id', $task->id)
                    ->where('action_type', 'lending_overdue_alert')
                    ->whereDate('created_at', $todayStr)
                    ->exists();

                if ($sudahDikirimHariIni) {
                    continue;
                }
            }

            $statusLabel = $sisaHari < 0
                ? 'TERLAMBAT ' . abs($sisaHari) . ' HARI'
                : 'JATUH TEMPO HARI INI';

            $pesan = "⏰ *PERINGATAN JATUH TEMPO PEMINJAMAN ({$statusLabel})* ⏰\n\n"
                . "Unit: *{$hostName}*\n"
                . "Peminjam: *{$pmj->nama_penerima}* ({$pmj->departemen})\n"
                . "Lokasi: *{$pmj->lokasi_ruang}*\n"
                . "Jatuh Tempo: *" . $tglSelesai->format('d/m/Y') . "*\n\n"
                . "Segera tindak lanjuti atau selesaikan peminjaman unit di sistem.";

            foreach ($penerimaList as $user) {
                $this->kirimNotifikasiLending((string) $user->no_telepon, $pesan);
            }

            if (Schema::hasTable('assignment_revision_logs')) {
                DB::table('assignment_revision_logs')->insert([
                    'assignment_id'    => $task->id,
                    'aset_id'          => $task->aset_id,
                    'action_type'      => 'lending_overdue_alert',
                    'actor_id'         => Auth::id(),
                    'actor_nama'       => Auth::user()->nama ?? Auth::user()->name ?? 'Sistem Reminder',
                    'progress_percent' => 100,
                    'catatan'          => "Notifikasi {$statusLabel} dikirim untuk unit [{$hostName}] (Peminjam: {$pmj->nama_penerima}, Jatuh Tempo: " . $tglSelesai->format('d/m/Y') . ").",
                    'created_at'       => now(),
                ]);
            }

            $terkirim++;
        }

        return $terkirim;
    }

    /**
     * Endpoint / aksi web untuk memicu pengecekan & pengiriman notifikasi keterlambatan peminjaman.
     */
    public function kirimAlertTelat(Request $request)
    {
        $this->authorizeAdmin();
        $jumlah = $this->notifikasiKeterlambatanAktif($request->boolean('force', false));
        $msg = $jumlah > 0
            ? "Notifikasi keterlambatan / jatuh tempo berhasil dikirim untuk {$jumlah} transaksi peminjaman."
            : 'Tidak ada peminjaman terlambat baru yang perlu dinotifikasi saat ini.';

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'success' => true,
                'count'   => $jumlah,
                'message' => $msg,
            ]);
        }

        return redirect()->back()->with(
            $jumlah > 0 ? 'toast_warning' : 'toast_success',
            $msg
        );
    }

    /**
     * Rekam riwayat alur internal peminjaman ke tabel assignment_revision_logs
     */
    private function rekamLogRevisi(?int $assignment_id, string $action_type, int $progress, ?string $catatan = null, ?int $aset_id = null): void
    {
        DB::table('assignment_revision_logs')->insert([
            'assignment_id'    => $assignment_id,
            'aset_id'          => $aset_id ?: ($assignment_id ? (Assignment::find($assignment_id)->aset_id ?? null) : null),
            'action_type'      => $action_type,
            'actor_id'         => Auth::id(),
            'actor_nama'       => Auth::user()->nama ?? Auth::user()->name ?? 'Sistem Engine',
            'progress_percent' => $progress,
            'catatan'          => $catatan,
            'created_at'       => now(),
        ]);
    }

    /**
     * Rekam aktivitas murni ke tabel activity_log sebagai PEMINJAMAN
     */
    private function rekamActivityLogPeminjaman(string $event, string $description, ?int $peminjamanId, array $properties = []): void
    {
        if (Schema::hasTable('activity_log')) {
            DB::table('activity_log')->insert([
                'log_name'     => 'peminjaman',
                'description'  => $description,
                'subject_type' => 'App\\Models\\Peminjaman',
                'subject_id'   => $peminjamanId,
                'causer_type'  => 'App\\Models\\User',
                'causer_id'    => Auth::id(),
                'properties'   => json_encode($properties, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                'event'        => $event,
                'created_at'   => now(),
                'updated_at'   => now(),
            ]);
        }
    }

    private function syncMasterLending(string $divisi, string $subDept, string $lokasi, ?int $peminjamanId = null): array
    {
        $penambahanMaster = [];

        $parentDeptId = null;
        $dClean       = $this->bersihkanTeksLending($divisi);
        if (Schema::hasTable('master_departemen') && $dClean !== '') {
            $dRecord = DB::table('master_departemen')
                ->whereRaw('LOWER(TRIM(nama_departemen)) = ?', [strtolower($dClean)])
                ->lockForUpdate()
                ->first();

            if (!$dRecord) {
                $ins = [
                    'nama_departemen' => $dClean,
                    'is_active'       => true,
                    'created_at'      => now(),
                    'updated_at'      => now(),
                ];
                if (Schema::hasColumn('master_departemen', 'kode_departemen')) {
                    $ins['kode_departemen'] = strtoupper(substr(preg_replace('/[^A-Za-z0-9]/', '', $dClean), 0, 5)) ?: 'DIV';
                }
                $parentDeptId = DB::table('master_departemen')->insertGetId($ins);

                $penambahanMaster[] = "Divisi Baru: {$dClean}";
                $this->rekamActivityLogPeminjaman('created', "Penambahan Master Divisi baru [{$dClean}] dari modul Lending", $peminjamanId, [
                    'master' => 'master_departemen',
                    'id'     => $parentDeptId,
                    'nama'   => $dClean,
                ]);
            } else {
                $parentDeptId = $dRecord->id;
            }
        }

        $sdClean = $this->bersihkanTeksLending($subDept);
        if (Schema::hasTable('master_sub_departemen') && $sdClean !== '') {
            $querySub = DB::table('master_sub_departemen')
                ->whereRaw('LOWER(TRIM(nama_sub_departemen)) = ?', [strtolower($sdClean)]);

            if ($parentDeptId) {
                if (Schema::hasColumn('master_sub_departemen', 'departemen_id')) {
                    $querySub->where('departemen_id', $parentDeptId);
                } elseif (Schema::hasColumn('master_sub_departemen', 'master_departemen_id')) {
                    $querySub->where('master_departemen_id', $parentDeptId);
                }
            }

            $existSub = $querySub->lockForUpdate()->first();

            if (!$existSub) {
                $ins = [
                    'nama_sub_departemen' => $sdClean,
                    'is_active'           => true,
                    'created_at'          => now(),
                    'updated_at'          => now(),
                ];

                $fkTarget = $parentDeptId ?: DB::table('master_departemen')->value('id');
                if ($fkTarget) {
                    if (Schema::hasColumn('master_sub_departemen', 'departemen_id')) {
                        $ins['departemen_id'] = $fkTarget;
                    } elseif (Schema::hasColumn('master_sub_departemen', 'master_departemen_id')) {
                        $ins['master_departemen_id'] = $fkTarget;
                    }
                }

                $subId = DB::table('master_sub_departemen')->insertGetId($ins);

                $penambahanMaster[] = "Departemen Baru: {$sdClean}";
                $this->rekamActivityLogPeminjaman('created', "Penambahan Sub-Departemen baru [{$sdClean}] di bawah Divisi [{$dClean}] dari modul Lending", $peminjamanId, [
                    'master'        => 'master_sub_departemen',
                    'id'            => $subId,
                    'nama'          => $sdClean,
                    'departemen_id' => $parentDeptId,
                ]);
            }
        }

        $lClean = $this->bersihkanTeksLending($lokasi);
        if (Schema::hasTable('master_lokasi') && $lClean !== '') {
            $existLok = DB::table('master_lokasi')
                ->whereRaw('LOWER(TRIM(nama_lokasi)) = ?', [strtolower($lClean)])
                ->lockForUpdate()
                ->first();

            if (!$existLok) {
                $ins = [
                    'nama_lokasi' => $lClean,
                    'is_active'   => true,
                    'created_at'  => now(),
                    'updated_at'  => now(),
                ];
                if (Schema::hasColumn('master_lokasi', 'kode_lokasi')) {
                    $ins['kode_lokasi'] = strtoupper(substr(preg_replace('/[^A-Za-z0-9]/', '', $lClean), 0, 5)) ?: 'LOK';
                }
                $lokId = DB::table('master_lokasi')->insertGetId($ins);

                $penambahanMaster[] = "Lokasi Baru: {$lClean}";
                $this->rekamActivityLogPeminjaman('created', "Penambahan Master Lokasi baru [{$lClean}] dari modul Lending", $peminjamanId, [
                    'master' => 'master_lokasi',
                    'id'     => $lokId,
                    'nama'   => $lClean,
                ]);
            }
        }

        return $penambahanMaster;
    }

    private function authorizeAdmin(): void
    {
        $role = Auth::user()->role ?? null;
        abort_if(!in_array($role, ['admin', 'supervisor', 'superadmin', 'officer']), Response::HTTP_FORBIDDEN, 'Akses ditolak.');
    }

    // =========================================================================
    // 1. INDEX
    // =========================================================================
    public function index(Request $request)
    {
        $today = Carbon::today();

        // Trigger notifikasi keterlambatan otomatis saat halaman lending dibuka (1x/hari/transaksi)
        try {
            $this->notifikasiKeterlambatanAktif(false);
        } catch (\Throwable $e) {
            Log::error('[Lending overdue alert trigger]: ' . $e->getMessage());
        }

        $tab1Query = Assignment::with([
                'aset.attributes',
                'aset.ptPemilik',
                'peminjaman.lendingUnit',
                'assigner',
                'receiver'
            ])
            ->where(function ($q) {
                $q->whereIn('jenis_tugas', self::ALLOWED_LENDING_TYPES)
                  ->orWhereHas('peminjaman');
            });

        $historyAssignments = $tab1Query->orderByDesc('id')->get();

        $unitByAsetId = MasterLendingUnit::where('status', '!=', 'nonaktif')
            ->get()
            ->keyBy('aset_id');

        $historyAssignments->transform(function ($task) use ($today, $unitByAsetId) {
            $statusDeadline = 'normal';
            $sisaHari = null;

            if ($task->peminjaman && !$task->peminjaman->lendingUnit && $task->aset_id && $unitByAsetId->has($task->aset_id)) {
                $task->peminjaman->setRelation('lendingUnit', $unitByAsetId->get($task->aset_id));
            }

            if ($task->peminjaman && $task->peminjaman->tanggal_selesai) {
                $tglSelesai = Carbon::parse($task->peminjaman->tanggal_selesai)->startOfDay();
                $sisaHari   = (int) $today->diffInDays($tglSelesai, false);

                if ($sisaHari < 0) {
                    $statusDeadline = 'expired';
                } elseif ($sisaHari === 0) {
                    $statusDeadline = 'today';
                } elseif ($sisaHari === 1) {
                    $statusDeadline = 'h_minus_1';
                }
            }

            $task->status_deadline = $statusDeadline;
            $task->sisa_hari       = $sisaHari;
            return $task;
        });

        $allUnits = MasterLendingUnit::with([
                'ptPemilik',
                'aset',
                'peminjamanAktif.assignment'
            ])
            ->withCount(['riwayatPeminjaman as total_dipinjam' => function ($q) {
                $q->whereHas('assignment', function ($sq) {
                    $sq->whereIn('status', ['dipinjamkan', 'dikembalikan']);
                });
            }])
            ->where('status', '!=', 'nonaktif')
            ->orderBy('hostname')
            ->get();

        $activeAssignmentByAset = Assignment::with('peminjaman')
            ->whereIn('jenis_tugas', self::ALLOWED_LENDING_TYPES)
            ->where('status', 'dipinjamkan')
            ->latest('id')
            ->get()
            ->keyBy('aset_id');

        $allUnits->transform(function ($unit) use ($today, $activeAssignmentByAset) {
            $unit->peminjam_nama   = null;
            $unit->tanggal_selesai = null;
            $unit->sisa_hari       = null;

            $pmj = $unit->peminjamanAktif;
            if (!$pmj && $unit->aset_id && $activeAssignmentByAset->has($unit->aset_id)) {
                $pmj = $activeAssignmentByAset->get($unit->aset_id)->peminjaman;
            }

            if ($unit->status === 'ready' && !$pmj) {
                $unit->status_dinamis = 'ready';
                return $unit;
            }

            if ($pmj) {
                $unit->peminjam_nama   = $pmj->nama_penerima;
                $unit->tanggal_selesai = $pmj->tanggal_selesai ? Carbon::parse($pmj->tanggal_selesai)->format('d/m/Y') : '—';

                if ($pmj->tanggal_selesai) {
                    $tglSelesai = Carbon::parse($pmj->tanggal_selesai)->startOfDay();
                    $diff       = (int) $today->diffInDays($tglSelesai, false);
                    $unit->sisa_hari = $diff;

                    if ($diff < 0) {
                        $unit->status_dinamis = 'terlambat';
                    } elseif ($diff === 0) {
                        $unit->status_dinamis = 'hari_ini';
                    } elseif ($diff === 1) {
                        $unit->status_dinamis = 'h_minus_1';
                    } else {
                        $unit->status_dinamis = 'dipinjam';
                    }
                } else {
                    $unit->status_dinamis = 'dipinjam';
                }
            } else {
                $unit->status_dinamis = 'dipinjam';
            }

            return $unit;
        });

        $readyUnits = MasterLendingUnit::with(['ptPemilik', 'aset'])
            ->where('status', 'ready')
            ->orderBy('hostname')
            ->get();

        $lendingUnitsDropdown = MasterLendingUnit::where('status', '!=', 'nonaktif')
            ->orderBy('hostname', 'asc')
            ->get(['id', 'hostname', 'no_aset', 'brand', 'tipe', 'site', 'kategori_perangkat']);

        $terlambatCount = Assignment::whereIn('jenis_tugas', self::ALLOWED_LENDING_TYPES)
            ->where('status', 'dipinjamkan')
            ->whereHas('peminjaman', function ($q) use ($today) {
                $q->where('tanggal_selesai', '<', $today->toDateString());
            })
            ->count();

        $summary = [
            'total'     => MasterLendingUnit::where('status', '!=', 'nonaktif')->count(),
            'ready'     => MasterLendingUnit::where('status', 'ready')->count(),
            'dipinjam'  => MasterLendingUnit::where('status', 'dipinjamkan')->count(),
            'terlambat' => $terlambatCount,
            'factory'   => MasterLendingUnit::where('status', '!=', 'nonaktif')->where('site', 'factory')->count(),
            'graha'     => MasterLendingUnit::where('status', '!=', 'nonaktif')->where('site', 'graha')->count(),
            'unlabeled' => MasterLendingUnit::where('status', '!=', 'nonaktif')->whereNull('site')->count(),
        ];

        $masterLokasi = MasterLokasi::where('is_active', true)->orderBy('nama_lokasi', 'asc')->get();
        $masterRuangan = MasterRuangan::where('is_active', true)->orderBy('nama_ruangan', 'asc')->get();
        $masterDepartemen = MasterDepartemen::with(['subDepartemen' => function ($q) {
                $q->where('is_active', true)->orderBy('nama_sub_departemen', 'asc');
            }])
            ->where('is_active', true)
            ->orderBy('nama_departemen', 'asc')
            ->get();
        $masterPt     = MasterPtPemilik::where('is_active', true)->orderBy('nama_pt')->get();
        $masterBrands = MasterBrand::where('is_active', true)->orderBy('nama_brand')->get();

        return view('lending.index', compact(
            'historyAssignments',
            'allUnits',
            'readyUnits',
            'lendingUnitsDropdown',
            'summary',
            'masterDepartemen',
            'masterLokasi',
            'masterRuangan',
            'masterPt',
            'masterBrands'
        ));
    }

    // =========================================================================
    // 2. INTEGRASI POOL ASET & MANAJEMEN UNIT
    // =========================================================================

    public function cariAsetTersedia(Request $request): JsonResponse
    {
        try {
            $kw = trim($request->get('q', ''));
            $terdaftarIds = MasterLendingUnit::where('status', '!=', 'nonaktif')
                ->pluck('aset_id')
                ->filter()
                ->toArray();

            $query = Aset::query()
                ->whereNotIn('id', $terdaftarIds)
                ->whereIn(DB::raw('LOWER(status)'), ['ready', 'ready_stock', 'ready stock'])
                ->whereNotIn(DB::raw('LOWER(status)'), ['dijual', 'liquidated'])
                ->where(function ($q) {
                    $q->whereNull('disposisi')
                      ->orWhereNotIn(DB::raw('LOWER(disposisi)'), ['dijual', 'liquidated']);
                });

            $query->where(function ($q) {
                $q->whereHas('attributes', function ($sub) {
                    $sub->whereIn('attribute_name', ['jenis', 'kategori'])
                        ->where(function ($s) {
                            $s->where('attribute_value', 'like', '%Laptop%')
                              ->orWhere('attribute_value', 'like', '%Notebook%')
                              ->orWhere('attribute_value', 'like', '%PC%')
                              ->orWhere('attribute_value', 'like', '%Desktop%')
                              ->orWhere('attribute_value', 'like', '%Computer%');
                        });
                })
                ->orWhere('no_aset', 'like', '%LPT%')
                ->orWhere('no_aset', 'like', '%PC%');
            });

            if (strlen($kw) >= 2 && strtoupper($kw) !== 'SAP') {
                $query->where(function ($q) use ($kw) {
                    $q->where('no_aset', 'like', "%{$kw}%")
                      ->orWhere('no_sap', 'like', "%{$kw}%")
                      ->orWhere('rfid_code', 'like', "%{$kw}%")
                      ->orWhere('hostname', 'like', "%{$kw}%")
                      ->orWhereHas('attributes', function ($qa) use ($kw) {
                          $qa->where('attribute_value', 'like', "%{$kw}%");
                      });
                });
            }

            $items = $query->with(['attributes'])->latest('id')->limit(15)->get()->map(function ($a) {
                $attrs = $a->attributes ? $a->attributes->mapWithKeys(
                    fn($x) => [strtolower(trim($x->attribute_name)) => $x->attribute_value]
                ) : collect();

                $rawJenis = strtolower($attrs->get('jenis', ''));
                $isPc = str_contains($rawJenis, 'pc') || str_contains($rawJenis, 'desktop') || str_contains(strtolower($a->no_aset ?? ''), 'pc');
                $hasHostname = !empty(trim($a->hostname ?? ''));

                return [
                    'id'                 => $a->id,
                    'no_aset'            => $a->no_aset ?? '—',
                    'no_sap'             => $a->no_sap ?? '—',
                    'rfid_code'          => $a->rfid_code ?: ($a->no_aset ?? '—'),
                    'hostname'           => $hasHostname ? strtoupper(trim($a->hostname)) : null,
                    'perlu_hostname'     => !$hasHostname,
                    'kategori_perangkat' => $isPc ? 'pc' : 'laptop',
                    'brand'              => $attrs->get('brand', '—'),
                    'tipe'               => $attrs->get('tipe', 'Perangkat IT'),
                    'serial_number'      => $attrs->get('serial_number', $attrs->get('no_serial', '—')),
                    'nomor_garansi'      => $a->nomor_garansi ?: ($attrs->get('nomor_garansi', '—')),
                    'processor'          => $attrs->get('spec_processor', $attrs->get('processor', '—')),
                    'ram'                => $attrs->get('spec_ram', $attrs->get('ram', '—')),
                    'storage'            => $attrs->get('spec_storage', $attrs->get('storage', '—')),
                    'vga'                => $attrs->get('spec_vga', $attrs->get('vga', '—')),
                    'os'                 => $attrs->get('spec_sistem_operasi', $attrs->get('os', '—')),
                    'psu'                => $attrs->get('spec_psu', $attrs->get('psu', '—')),
                ];
            });

            return response()->json($items);

        } catch (\Throwable $e) {
            Log::error('[Lending cariAsetTersedia Error]: ' . $e->getMessage(), ['trace' => $e->getTraceAsString()]);
            return response()->json(['error' => true, 'message' => 'Gagal memuat data aset.'], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    public function daftarkanUnit(Request $request)
    {
        $this->authorizeAdmin();

        $request->validate([
            'aset_id'            => 'required|exists:aset,id',
            'kategori_perangkat' => 'required|in:laptop,pc',
            'site'               => 'required|in:factory,graha',
        ]);

        try {
            $unitBaru = DB::transaction(function () use ($request) {
                $aset = Aset::with(['attributes'])->lockForUpdate()->findOrFail($request->aset_id);

                $statusAset    = strtolower(trim($aset->status ?? ''));
                $disposisiAset = strtolower(trim($aset->disposisi ?? ''));

                if (in_array($statusAset, ['dijual', 'liquidated'], true) || in_array($disposisiAset, ['dijual', 'liquidated'], true)) {
                    $statusLabel = strtoupper($statusAset === 'dijual' || $disposisiAset === 'dijual' ? 'Terjual' : 'Liquidated');
                    throw new \DomainException("Tindakan ditolak: Aset [{$aset->no_aset}] berstatus {$statusLabel} (Final/Permanen) dan tidak dapat didaftarkan ke Lending Pool.");
                }

                $rawHostname = trim($aset->hostname ?? '');
                if (empty($rawHostname)) {
                    throw new \DomainException("Gagal mengunci unit: Aset [{$aset->no_aset}] belum memiliki Hostname resmi. Harap lakukan pembuatan Hostname terlebih dahulu.");
                }

                $hostname = strtoupper($rawHostname);

                $hostDipakaiAsetLain = MasterLendingUnit::where('hostname', $hostname)
                    ->where('aset_id', '!=', $aset->id)
                    ->where('status', '!=', 'nonaktif')
                    ->exists();

                if ($hostDipakaiAsetLain) {
                    throw new \DomainException("Hostname [{$hostname}] sudah dipakai oleh unit aset lain di pool peminjaman.");
                }

                $attrs = $aset->attributes ? $aset->attributes->mapWithKeys(
                    fn($x) => [strtolower(trim($x->attribute_name)) => $x->attribute_value]
                ) : collect();

                $fotoDok = null;
                if (Schema::hasTable('dokumentasi_aset')) {
                    $fotoDok = DB::table('dokumentasi_aset')->where('aset_id', $aset->id)->latest('id')->value('url_foto');
                }

                $namaPt = null;
                if (!empty($aset->pt_pemilik_id) && Schema::hasTable('master_pt_pemilik')) {
                    $namaPt = DB::table('master_pt_pemilik')->where('id', $aset->pt_pemilik_id)->value('nama_pt');
                }

                $metaData = [
                    'status_asal'          => $aset->status ?? 'ready',
                    'siap_distribusi_asal' => $aset->is_siap_distribusi ?? 1,
                ];

                $unit = MasterLendingUnit::updateOrCreate(
                    ['aset_id' => $aset->id],
                    [
                        'kategori_perangkat' => $request->kategori_perangkat,
                        'site'               => $request->site,
                        'hostname'           => $hostname,
                        'no_aset'            => $aset->no_aset ?? '-',
                        'no_sap'             => $aset->no_sap ?? '-',
                        'rfid_code'          => $aset->rfid_code ?: ($aset->no_aset ?: 'QR-' . $aset->id),
                        'serial_number'      => $attrs->get('serial_number', $attrs->get('no_serial', null)),
                        'nomor_garansi'      => $aset->nomor_garansi ?: ($attrs->get('nomor_garansi', null)),
                        'brand'              => $attrs->get('brand', 'Unknown'),
                        'tipe'               => $attrs->get('tipe', 'Unit'),
                        'processor'          => $attrs->get('spec_processor', $attrs->get('processor', null)),
                        'ram'                => $attrs->get('spec_ram', $attrs->get('ram', null)),
                        'storage'            => $attrs->get('spec_storage', $attrs->get('storage', null)),
                        'vga'                => $attrs->get('spec_vga', $attrs->get('vga', null)),
                        'os'                 => $attrs->get('spec_sistem_operasi', $attrs->get('os', null)),
                        'psu'                => $attrs->get('spec_psu', $attrs->get('psu', null)),
                        'pt_pemilik_id'      => $aset->pt_pemilik_id,
                        'pt_pemilik_nama'    => $namaPt,
                        'kondisi'            => 'baik',
                        'status'             => 'ready',
                        'url_foto'           => $fotoDok,
                        'catatan'            => json_encode($metaData),
                    ]
                );

                $aset->update([
                    'status'             => 'ready_lending',
                    'is_siap_distribusi' => 0,
                ]);

                $this->rekamLogRevisi(
                    null,
                    'lending_lock_unit',
                    100,
                    "Unit [{$hostname}] dikunci ke Lending Pool ({$request->site})",
                    $aset->id
                );

                $this->rekamActivityLogPeminjaman(
                    'created',
                    "Pendaftaran unit [{$hostname}] ke Lending Pool ({$request->site})",
                    null,
                    [
                        'attributes' => [
                            'hostname' => $hostname,
                            'site'     => strtoupper($request->site),
                            'kategori' => strtoupper($request->kategori_perangkat),
                            'no_aset'  => $aset->no_aset,
                            'no_sap'   => $aset->no_sap,
                            'status'   => 'READY',
                        ]
                    ]
                );

                return $unit;
            });

            $siteUpper = strtoupper($request->site);
            $msgSuccess = "Unit [{$unitBaru->hostname}] ({$siteUpper}) berhasil dikunci di Lending Pool.";

            if ($request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'success' => true,
                    'message' => $msgSuccess,
                    'unit'    => $unitBaru
                ]);
            }

            return redirect()->route('lending.index')->with('toast_success', $msgSuccess);

        } catch (\DomainException $de) {
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json(['success' => false, 'message' => $de->getMessage()], 422);
            }
            return redirect()->back()->with('toast_error', $de->getMessage());
        } catch (\Throwable $e) {
            Log::error('[Gagal Daftarkan Unit Lending]: ' . $e->getMessage());
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json(['success' => false, 'message' => 'Gagal menyimpan unit: ' . $e->getMessage()], 500);
            }
            return redirect()->back()->with('toast_error', 'Gagal menyimpan unit: ' . $e->getMessage());
        }
    }

    public function ubahSite(Request $request, $id)
    {
        $this->authorizeAdmin();

        $request->validate([
            'site' => 'required|in:factory,graha',
        ]);

        return DB::transaction(function () use ($request, $id) {
            $unit = MasterLendingUnit::lockForUpdate()->findOrFail($id);

            if ($unit->status === 'dipinjamkan') {
                return redirect()->back()->with('toast_error', "Site unit [{$unit->hostname}] tidak dapat diubah saat sedang dipinjam.");
            }

            if ($unit->aset_id) {
                $aset = Aset::find($unit->aset_id);
                if ($aset && (in_array(strtolower($aset->status ?? ''), ['dijual', 'liquidated'], true) || in_array(strtolower($aset->disposisi ?? ''), ['dijual', 'liquidated'], true))) {
                    return redirect()->back()->with('toast_error', "Unit [{$unit->hostname}] sudah berstatus final (Terjual/Liquidated) dan tidak dapat dimodifikasi.");
                }
            }

            $oldSiteRaw = strtolower(trim((string) $unit->site));
            $newSiteRaw = strtolower(trim((string) $request->site));

            if ($oldSiteRaw === $newSiteRaw) {
                return redirect()->back()->with('toast_warning', "Unit [{$unit->hostname}] sudah berada di site {$request->site}. Tidak ada perubahan.");
            }

            $oldSite = $unit->site ? strtoupper($unit->site) : 'BELUM DILABELI';
            $newSite = strtoupper($request->site);

            $unit->update(['site' => $request->site]);

            $namaAktor = Auth::user()->nama ?? Auth::user()->name ?? 'Petugas';
            $catatanDiff = "Perubahan penempatan site unit [{$unit->hostname}] oleh {$namaAktor} | Penempatan Site: {$oldSite} → {$newSite}";

            $this->rekamLogRevisi(
                null,
                'lending_site_change',
                100,
                $catatanDiff,
                $unit->aset_id
            );

            $this->rekamActivityLogPeminjaman(
                'updated',
                "Perubahan site unit {$unit->hostname} ({$oldSite} → {$newSite})",
                null,
                [
                    'old' => [
                        'site'     => $oldSite,
                        'hostname' => $unit->hostname,
                    ],
                    'attributes' => [
                        'site'     => $newSite,
                        'hostname' => $unit->hostname,
                    ]
                ]
            );

            return redirect()->back()->with('toast_success', "Label site unit [{$unit->hostname}] berhasil diubah dari {$oldSite} menjadi {$newSite}.");
        });
    }

    public function lepaskanUnit(Request $request, $id)
    {
        $this->authorizeAdmin();

        try {
            $unitDilepas = DB::transaction(function () use ($id) {
                $unit = MasterLendingUnit::lockForUpdate()->findOrFail($id);

                if ($unit->status === 'dipinjamkan') {
                    throw new \DomainException("Unit [{$unit->hostname}] sedang dipinjam! Selesaikan peminjaman terlebih dahulu sebelum melepaskannya.");
                }

                if ($unit->aset_id) {
                    $meta = json_decode($unit->catatan, true);
                    $statusAsal = $meta['status_asal'] ?? 'ready';
                    $distAsal   = $meta['siap_distribusi_asal'] ?? 1;

                    Aset::where('id', $unit->aset_id)->update([
                        'status'             => $statusAsal,
                        'is_siap_distribusi' => $distAsal,
                    ]);
                }

                $hostname = $unit->hostname;
                $oldSite  = $unit->site;
                $unit->update(['status' => 'nonaktif']);

                $this->rekamLogRevisi(
                    null,
                    'lending_release_unit',
                    100,
                    "Unit [{$hostname}] dilepaskan dari Lending Pool ke Master Aset",
                    $unit->aset_id
                );

                $this->rekamActivityLogPeminjaman(
                    'deleted',
                    "Pelepasan unit [{$hostname}] dari Lending Pool kembali ke Master Aset",
                    null,
                    [
                        'old' => [
                            'hostname' => $hostname,
                            'site'     => strtoupper($oldSite ?? '—'),
                            'status'   => 'DILEPASKAN/NONAKTIF'
                        ]
                    ]
                );

                return $unit;
            });

            $msgSuccess = "Unit [{$unitDilepas->hostname}] telah dilepaskan dari pool peminjaman dan dikembalikan ke Master Aset.";

            if ($request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'success' => true,
                    'message' => $msgSuccess,
                    'unit_id' => $unitDilepas->id,
                    'aset_id' => $unitDilepas->aset_id
                ]);
            }

            return redirect()->back()->with('toast_success', $msgSuccess);

        } catch (\DomainException $de) {
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json(['success' => false, 'message' => $de->getMessage()], 422);
            }
            return redirect()->back()->with('toast_error', $de->getMessage());
        } catch (\Throwable $e) {
            Log::error('[Gagal Lepaskan Unit Lending]: ' . $e->getMessage());
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json(['success' => false, 'message' => 'Gagal melepaskan unit: ' . $e->getMessage()], 500);
            }
            return redirect()->back()->with('toast_error', 'Gagal melepaskan unit: ' . $e->getMessage());
        }
    }

    /**
     * Alias agar pemanggilan lama lepasUnit tetap berjalan.
     */
    public function lepasUnit(Request $request, $id)
    {
        return $this->lepaskanUnit($request, $id);
    }

    // =========================================================================
    // 3. TRANSAKSI PEMINJAMAN & PENYELESAIAN
    // =========================================================================

    public function store(Request $request)
    {
        $request->validate([
            'lending_unit_id' => 'required|exists:master_lending_units,id',
            'nama_penerima'   => 'required|string|max:255',
            'departemen'      => 'required|string|max:255',
            'sub_departemen'  => 'nullable|string|max:255',
            'lokasi_ruang'    => 'required|string|max:255',
            'tanggal_mulai'   => 'required|date',
            'tanggal_selesai' => 'required|date|after_or_equal:tanggal_mulai',
            'deskripsi'       => 'required|string|max:1000',
            'foto_serah'      => 'nullable|image|mimes:jpg,jpeg,png,webp|max:20480',
        ], [
            'lending_unit_id.required'       => 'Pilih unit perangkat yang akan dipinjamkan.',
            'nama_penerima.required'         => 'Nama peminjam wajib diisi.',
            'departemen.required'            => 'Divisi peminjam wajib dipilih atau diisi.',
            'lokasi_ruang.required'          => 'Lokasi gedung/ruang wajib dipilih atau diisi.',
            'tanggal_selesai.after_or_equal' => 'Tanggal jatuh tempo tidak boleh sebelum tanggal mulai pinjam.',
            'deskripsi.required'             => 'Keperluan peminjaman wajib diisi.',
            'foto_serah.image'               => 'Foto bukti penyerahan harus berupa gambar.',
            'foto_serah.max'                 => 'Ukuran foto maksimal 20 MB.',
        ]);

        $tglMulai   = Carbon::parse($request->tanggal_mulai)->startOfDay();
        $tglSelesai = Carbon::parse($request->tanggal_selesai)->startOfDay();
        $durasiHari = $tglMulai->diffInDays($tglSelesai);

        if ($durasiHari > 30) {
            return redirect()->back()
                ->withInput()
                ->with('toast_error', 'Durasi peminjaman perangkat dibatasi maksimal 30 hari kalender.');
        }

        $pathFotoSerah = null;

        try {
            return DB::transaction(function () use ($request, &$pathFotoSerah) {
                $unit = MasterLendingUnit::where('id', $request->lending_unit_id)
                    ->lockForUpdate()
                    ->firstOrFail();

                if (strtolower(trim((string) $unit->status)) !== 'ready') {
                    return redirect()->back()
                        ->withInput()
                        ->with('toast_error', "Unit [{$unit->hostname}] sedang tidak tersedia (Status: {$unit->status}).");
                }

                $peminjamClean = $this->bersihkanTeksLending($request->nama_penerima);
                $divisiClean   = $this->bersihkanTeksLending($request->departemen);
                $subDeptClean  = $this->bersihkanTeksLending($request->sub_departemen);
                $lokasiClean   = $this->bersihkanTeksLending($request->lokasi_ruang);
                $deskripsiText = trim((string) $request->deskripsi);

                if ($request->hasFile('foto_serah')) {
                    $pathFotoSerah = $request->file('foto_serah')->store('peminjaman/foto', 'public');
                }

                $assignment = new Assignment();
                $assignment->forceFill([
                    'aset_id'            => $unit->aset_id,
                    'assigned_by'        => Auth::id(),
                    'assigned_to'        => Auth::id(),
                    'jenis_tugas'        => 'peminjaman_laptop',
                    'status'             => 'dipinjamkan',
                    'deskripsi'          => $deskripsiText,
                    'progress_percent'   => 100,
                    'confirmed_at'       => now(),
                    'catatan_supervisor' => 'Peminjaman unit ' . $unit->hostname . ' oleh ' . $peminjamClean,
                ])->save();

                $peminjaman = new Peminjaman();
                $pmjData = [
                    'assignment_id'   => $assignment->id,
                    'lending_unit_id' => $unit->id,
                    'site'            => $unit->site,
                    'nama_penerima'   => $peminjamClean,
                    'departemen'      => $divisiClean,
                    'sub_departemen'  => $subDeptClean !== '' ? $subDeptClean : null,
                    'lokasi_ruang'    => $lokasiClean,
                    'tanggal_mulai'   => $request->tanggal_mulai,
                    'tanggal_selesai' => $request->tanggal_selesai,
                    'url_foto_serah'  => $pathFotoSerah,
                ];
                if (Schema::hasColumn($peminjaman->getTable(), 'aset_id')) {
                    $pmjData['aset_id'] = $unit->aset_id;
                }
                $peminjaman->forceFill($pmjData)->save();

                $penambahanMaster = $this->syncMasterLending(
                    $divisiClean,
                    $subDeptClean,
                    $lokasiClean,
                    $peminjaman->id
                );

                $unit->update([
                    'status'         => 'dipinjamkan',
                    'total_dipinjam' => ($unit->total_dipinjam ?? 0) + 1,
                ]);

                if ($unit->aset_id) {
                    Aset::where('id', $unit->aset_id)->update([
                        'status'             => 'dipinjamkan',
                        'is_siap_distribusi' => 0,
                    ]);
                }

                if (Schema::hasTable('activity_log')) {
                    DB::table('activity_log')
                        ->where('log_name', 'assignment')
                        ->where('subject_type', 'App\\Models\\Assignment')
                        ->where('subject_id', $assignment->id)
                        ->where('created_at', '>=', now()->subSeconds(5))
                        ->delete();
                }

                $catatanLog = "Peminjaman unit [{$unit->hostname}] diserahkan kepada {$peminjamClean} ({$divisiClean}"
                    . ($subDeptClean !== '' ? " - {$subDeptClean}" : '')
                    . ") di {$lokasiClean} s/d " . Carbon::parse($request->tanggal_selesai)->format('d/m/Y') . '.';
                if (!empty($penambahanMaster)) {
                    $catatanLog .= ' | Master Terdaftar Baru: ' . implode(', ', $penambahanMaster);
                }

                $this->rekamLogRevisi(
                    $assignment->id,
                    'lending_start',
                    100,
                    $catatanLog,
                    $unit->aset_id
                );

                $this->rekamActivityLogPeminjaman(
                    'created',
                    "Peminjaman unit {$unit->hostname} oleh {$peminjamClean} ({$divisiClean})",
                    $peminjaman->id,
                    [
                        'attributes' => [
                            'hostname'        => $unit->hostname,
                            'site'            => strtoupper((string) ($unit->site ?? '—')),
                            'nama_peminjam'   => $peminjamClean,
                            'divisi'          => $divisiClean,
                            'departemen'      => $subDeptClean !== '' ? $subDeptClean : '—',
                            'lokasi'          => $lokasiClean,
                            'tanggal_mulai'   => $request->tanggal_mulai,
                            'tanggal_selesai' => $request->tanggal_selesai,
                            'status'          => 'DIPINJAMKAN',
                        ],
                        'auto_master' => $penambahanMaster,
                    ]
                );

                $toastMsg = "Peminjaman unit [{$unit->hostname}] kepada {$peminjamClean} berhasil dicatat!";
                if (!empty($penambahanMaster)) {
                    $toastMsg .= ' (Auto-Master ditambahkan: ' . implode(', ', $penambahanMaster) . ')';
                }

                return redirect()->route('lending.index')
                    ->with('toast_success', $toastMsg);
            });
        } catch (\Throwable $e) {
            if ($pathFotoSerah) {
                Storage::disk('public')->delete($pathFotoSerah);
            }
            Log::error('[LaptopLendingController@store] Error: ' . $e->getMessage());
            return redirect()->back()
                ->withInput()
                ->with('toast_error', 'Gagal menyimpan peminjaman: ' . $e->getMessage());
        }
    }

    public function selesaikanPeminjaman(Request $request, int $id)
    {
        $request->validate([
            'foto_pengembalian'       => 'nullable|image|mimes:jpg,jpeg,png,webp|max:10240',
            'keterangan_pengembalian' => 'nullable|string|max:1000',
        ], [
            'foto_pengembalian.image' => 'File bukti penyelesaian harus berupa gambar.',
            'foto_pengembalian.max'   => 'Ukuran foto bukti penyelesaian maksimal 10 MB.',
        ]);

        $newPhotoPath = null;
        $oldPhotoPath = null;
        $infoTelat    = '';

        try {
            if ($request->hasFile('foto_pengembalian')) {
                $newPhotoPath = $request->file('foto_pengembalian')->store('pengembalian/foto', 'public');
            }

            DB::transaction(function () use ($request, $id, $newPhotoPath, &$oldPhotoPath, &$infoTelat) {
                $task = Assignment::with(['peminjaman.lendingUnit'])
                    ->where(function ($q) {
                        $q->whereIn('jenis_tugas', self::ALLOWED_LENDING_TYPES)
                          ->orWhereHas('peminjaman');
                    })
                    ->lockForUpdate()
                    ->findOrFail($id);

                if ($task->status !== 'dipinjamkan') {
                    throw new \DomainException("Tugas ini tidak dalam status dipinjamkan.");
                }

                $peminjaman = $task->peminjaman;
                if (!$peminjaman) {
                    throw new \DomainException("Data peminjaman terkait tidak ditemukan.");
                }

                if ($peminjaman->tanggal_selesai) {
                    $tglSelesai = Carbon::parse($peminjaman->tanggal_selesai)->startOfDay();
                    $selisih = (int) Carbon::today()->diffInDays($tglSelesai, false);
                    if ($selisih < 0) {
                        $infoTelat = ' (Catatan: Diselesaikan terlambat ' . abs($selisih) . ' hari dari jatuh tempo)';
                    }
                }

                $oldPhotoPath = $peminjaman->url_foto_pengembalian;

                $updateData = [
                    'keterangan_pengembalian' => $request->keterangan_pengembalian,
                ];
                if ($newPhotoPath) {
                    $updateData['url_foto_pengembalian'] = $newPhotoPath;
                }

                $peminjaman->update($updateData);

                if ($peminjaman->lending_unit_id) {
                    MasterLendingUnit::where('id', $peminjaman->lending_unit_id)
                        ->where('status', '!=', 'nonaktif')
                        ->update(['status' => 'ready']);
                } elseif ($task->aset_id) {
                    MasterLendingUnit::where('aset_id', $task->aset_id)
                        ->where('status', '!=', 'nonaktif')
                        ->update(['status' => 'ready']);
                }

                if ($task->aset_id) {
                    Aset::where('id', $task->aset_id)->update(['status' => 'ready_lending']);
                }

                $task->update([
                    'status'           => 'dikembalikan',
                    'progress_percent' => 100,
                    'completed_at'     => now(),
                ]);

                if (Schema::hasTable('activity_log')) {
                    DB::table('activity_log')
                        ->where('log_name', 'assignment')
                        ->where('subject_type', 'App\\Models\\Assignment')
                        ->where('subject_id', $task->id)
                        ->where('event', 'updated')
                        ->where('created_at', '>=', now()->subSeconds(5))
                        ->delete();
                }

                $namaAktor = Auth::user()->nama ?? Auth::user()->name ?? 'Petugas';
                $hostName  = $peminjaman->lendingUnit->hostname ?? 'Unit';
                $catatanDiff = "Penyelesaian peminjaman unit [{$hostName}] oleh {$namaAktor} | Status Unit: DIPINJAMKAN → READY; Status: Selesai";

                $this->rekamLogRevisi(
                    $task->id,
                    'lending_return',
                    100,
                    $catatanDiff,
                    $task->aset_id
                );

                $this->rekamActivityLogPeminjaman(
                    'updated',
                    "Penyelesaian peminjaman unit {$hostName} dari {$peminjaman->nama_penerima} (Status kembali Ready)",
                    $peminjaman->id,
                    [
                        'old' => ['status_unit' => 'DIPINJAMKAN', 'pengembalian' => 'Dalam Peminjaman'],
                        'attributes' => ['status_unit' => 'READY', 'pengembalian' => 'Selesai', 'unit' => $hostName]
                    ]
                );
            });

            if ($newPhotoPath && $oldPhotoPath) {
                Storage::disk('public')->delete($oldPhotoPath);
            }

            if ($infoTelat !== '') {
                return redirect()->back()->with('toast_warning', 'Peminjaman perangkat berhasil diselesaikan dan unit kembali Ready.' . $infoTelat);
            }

            return redirect()->back()->with('toast_success', 'Peminjaman perangkat berhasil diselesaikan dan unit kembali Ready.');

        } catch (\DomainException $de) {
            if ($newPhotoPath) Storage::disk('public')->delete($newPhotoPath);
            return redirect()->back()->with('toast_error', $de->getMessage());
        } catch (\Throwable $e) {
            if ($newPhotoPath) Storage::disk('public')->delete($newPhotoPath);
            Log::error('[Lending Complete Error]: ' . $e->getMessage());
            return redirect()->back()->with('toast_error', 'Gagal menyelesaikan peminjaman perangkat.');
        }
    }

    /**
     * Alias agar pemanggilan lama ajukanPengembalian tetap berjalan.
     */
    public function ajukanPengembalian(Request $request, int $id)
    {
        return $this->selesaikanPeminjaman($request, $id);
    }

    public function batalPeminjaman(Request $request, int $id)
    {
        $this->authorizeAdmin();

        return DB::transaction(function () use ($id) {
            $task = Assignment::with('peminjaman.lendingUnit')
                ->where(function ($q) {
                    $q->whereIn('jenis_tugas', self::ALLOWED_LENDING_TYPES)
                      ->orWhereHas('peminjaman');
                })
                ->lockForUpdate()
                ->findOrFail($id);

            if ($task->status !== 'dipinjamkan') {
                return redirect()->back()->with('toast_error', "Hanya transaksi berstatus aktif 'dipinjamkan' yang dapat dibatalkan.");
            }

            if ($task->peminjaman && $task->peminjaman->lending_unit_id) {
                MasterLendingUnit::where('id', $task->peminjaman->lending_unit_id)
                    ->where('status', '!=', 'nonaktif')
                    ->update(['status' => 'ready']);
            } elseif ($task->aset_id) {
                MasterLendingUnit::where('aset_id', $task->aset_id)
                    ->where('status', '!=', 'nonaktif')
                    ->update(['status' => 'ready']);
            }

            if ($task->aset_id) {
                Aset::where('id', $task->aset_id)->update(['status' => 'ready_lending']);
            }

            $task->update([
                'status'           => 'dibatalkan',
                'progress_percent' => 0,
            ]);

            if (Schema::hasTable('activity_log')) {
                DB::table('activity_log')
                    ->where('log_name', 'assignment')
                    ->where('subject_type', 'App\\Models\\Assignment')
                    ->where('subject_id', $task->id)
                    ->where('event', 'updated')
                    ->where('created_at', '>=', now()->subSeconds(5))
                    ->delete();
            }

            $namaAktor = Auth::user()->nama ?? Auth::user()->name ?? 'Petugas';
            $hostName  = $task->peminjaman?->lendingUnit?->hostname ?? 'Unit';
            $catatanDiff = "Pembatalan tiket peminjaman [{$hostName}] oleh {$namaAktor} | Status Tiket: DIPINJAMKAN → DIBATALKAN; Status Unit: Dipinjamkan → Ready";

            $this->rekamLogRevisi(
                $task->id,
                'lending_cancel',
                0,
                $catatanDiff,
                $task->aset_id
            );

            $this->rekamActivityLogPeminjaman(
                'updated',
                "Pembatalan transaksi peminjaman unit {$hostName}",
                $task->peminjaman?->id,
                [
                    'old' => ['status_tiket' => 'DIPINJAMKAN', 'status_unit' => 'DIPINJAMKAN'],
                    'attributes' => ['status_tiket' => 'DIBATALKAN', 'status_unit' => 'READY', 'unit' => $hostName]
                ]
            );

            return redirect()->back()->with('toast_warning', "Pencatatan peminjaman unit [{$hostName}] telah dibatalkan dan unit kembali Ready.");
        });
    }

    public function getTaskHistory(int $id): JsonResponse
    {
        $assignment = Assignment::with([
                'peminjaman.lendingUnit',
                'aset.ptPemilik',
                'aset.attributes',
                'assigner'
            ])
            ->where(function ($q) {
                $q->whereIn('jenis_tugas', self::ALLOWED_LENDING_TYPES)
                  ->orWhereHas('peminjaman');
            })
            ->findOrFail($id);

        $unit = $assignment->peminjaman?->lendingUnit;
        if (!$unit && $assignment->aset_id) {
            $unit = MasterLendingUnit::where('aset_id', $assignment->aset_id)->latest('id')->first();
        }
        $aset = $assignment->aset;
        $pmj  = $assignment->peminjaman;

        $attrs = $aset && $aset->attributes ? $aset->attributes->mapWithKeys(
            fn($x) => [strtolower(trim($x->attribute_name)) => $x->attribute_value]
        ) : collect();

        $spekTeknis = [];
        $rawSpecs = [
            'Processor'      => $unit?->processor ?: $attrs->get('spec_processor', $attrs->get('processor')),
            'RAM'            => $unit?->ram ?: $attrs->get('spec_ram', $attrs->get('ram')),
            'Penyimpanan'    => $unit?->storage ?: $attrs->get('spec_storage', $attrs->get('storage')),
            'VGA / Grafis'   => $unit?->vga ?: $attrs->get('spec_vga', $attrs->get('vga')),
            'Sistem Operasi' => $unit?->os ?: $attrs->get('spec_sistem_operasi', $attrs->get('os')),
            'Power Supply'   => $unit?->psu ?: $attrs->get('spec_psu', $attrs->get('psu')),
            'Brand / Merek'  => $unit?->brand ?: $attrs->get('brand'),
            'Tipe / Model'   => $unit?->tipe ?: $attrs->get('tipe'),
        ];

        foreach ($rawSpecs as $lbl => $val) {
            if (!empty($val) && $val !== '—' && $val !== '-') {
                $spekTeknis[] = ['label' => $lbl, 'value' => $val];
            }
        }

        $adminPetugas = $assignment->assigner->nama
            ?? $assignment->assigner->name
            ?? Auth::user()->nama
            ?? 'Petugas IT';

        $siteSnapshot = $pmj?->site ?: ($unit?->site ?: null);

        $asetData = [
            'hostname'      => $unit?->hostname ?? ($aset?->hostname ?? '—'),
            'jenis_alat'    => $unit ? strtoupper($unit->kategori_perangkat) : ($attrs->get('jenis', 'Perangkat IT')),
            'site'          => $siteSnapshot ? strtoupper($siteSnapshot) : 'BELUM DILABELI',
            'no_sap'        => $unit?->no_sap ?? ($aset?->no_sap ?? '—'),
            'no_aset'       => $unit?->no_aset ?? ($aset?->no_aset ?? '—'),
            'nomor_garansi' => $unit?->nomor_garansi ?? ($aset?->nomor_garansi ?? '—'),
            'rfid_code'     => $unit?->rfid_code ?? ($aset?->rfid_code ?? '—'),
            'pt_pemilik'    => $unit?->pt_pemilik_nama ?? ($aset?->ptPemilik->nama_pt ?? 'PT Wismilak'),
            'peminjam'      => $pmj?->nama_penerima ?? '—',
            'departemen'    => ($pmj?->departemen ?? '—') . (!empty($pmj?->sub_departemen) ? ' (' . $pmj->sub_departemen . ')' : ''),
            'lokasi'        => $pmj?->lokasi_ruang ?? '—',
            'admin_petugas' => $adminPetugas,
            'status'        => strtoupper(str_replace('_', ' ', $assignment->status)),
        ];

        $revisionLogs = DB::table('assignment_revision_logs')
            ->where('assignment_id', $id)
            ->whereIn('action_type', [
                'lending_start',
                'lending_return',
                'lending_cancel',
                'lending_site_change',
                'lending_release_unit',
                'lending_overdue_alert'
            ])
            ->orderBy('created_at', 'asc')
            ->get();

        $actionLabelMap = [
            'lending_start'         => 'PENYERAHAN UNIT (PINJAM AKTIF)',
            'lending_return'        => 'PENYELESAIAN PEMINJAMAN UNIT',
            'lending_cancel'        => 'PEMBATALAN TRANSAKSI',
            'lending_site_change'   => 'PERUBAHAN SITE UNIT',
            'lending_release_unit'  => 'PELEPASAN UNIT DARI POOL',
            'lending_overdue_alert' => 'NOTIFIKASI JATUH TEMPO / TELAT',
        ];

        $logs = [];
        $seenLogSignatures = [];

        foreach ($revisionLogs as $rlog) {
            $waktuFmt = Carbon::parse($rlog->created_at)->format('d M Y H:i');
            $signature = $rlog->action_type . '_' . $waktuFmt . '_' . trim($rlog->catatan ?? '');

            if (isset($seenLogSignatures[$signature])) {
                continue;
            }
            $seenLogSignatures[$signature] = true;

            $logs[] = [
                'status_activity' => $actionLabelMap[$rlog->action_type] ?? strtoupper(str_replace('_', ' ', (string) $rlog->action_type)),
                'formatted_time'  => $waktuFmt,
                'actor_name'      => $rlog->actor_nama ?? 'Sistem Engine',
                'notes'           => $rlog->catatan ?? 'Aktivitas peminjaman tercatat.',
            ];
        }

        if (empty($logs)) {
            $logs[] = [
                'status_activity' => 'PENYERAHAN UNIT (PINJAM AKTIF)',
                'formatted_time'  => Carbon::parse($assignment->created_at)->format('d M Y H:i'),
                'actor_name'      => $adminPetugas,
                'notes'           => "Peminjaman unit kepada {$asetData['peminjam']} ({$asetData['departemen']}) berhasil dicatat.",
            ];
        }

        return response()->json([
            'aset'        => $asetData,
            'spek_teknis' => $spekTeknis,
            'logs'        => $logs
        ]);
    }
}