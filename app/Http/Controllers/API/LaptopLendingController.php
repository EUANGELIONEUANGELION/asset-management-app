<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Controllers\LaptopLendingController as WebLaptopLendingController;
use App\Models\Assignment;
use App\Models\Aset;
use App\Models\MasterLendingUnit;
use App\Models\Peminjaman;
use App\Models\MasterDepartemen;
use App\Models\MasterLokasi;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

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

    private function rekamLogRevisi(?int $assignment_id, string $action_type, int $progress, ?string $catatan = null, ?int $aset_id = null): void
    {
        if (Schema::hasTable('assignment_revision_logs')) {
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
    }

    private function rekamActivityLogPeminjaman(string $event, string $description, ?int $peminjamanId, array $properties = []): void
    {
        if (Schema::hasTable('activity_log')) {
            DB::table('activity_log')->insert([
                'log_name'     => 'peminjaman',
                'description'  => '[Mobile] ' . $description,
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

    private function canManagePool(): bool
    {
        $role = strtolower(Auth::user()->role ?? '');
        return in_array($role, ['admin', 'supervisor', 'superadmin', 'officer'], true);
    }

    /**
     * 1. GET /api/lending
     */
    public function index(Request $request): JsonResponse
    {
        $today = Carbon::today();

        // Sinkronkan notifikasi jatuh tempo / terlambat ke LocalAlertService & WA (1x/hari/transaksi)
        try {
            app(WebLaptopLendingController::class)->notifikasiKeterlambatanAktif(false);
        } catch (\Throwable $e) {
            Log::error('[API Lending overdue alert trigger]: ' . $e->getMessage());
        }

        $historyAssignments = Assignment::with([
                'aset.attributes',
                'aset.ptPemilik',
                'peminjaman.lendingUnit',
                'assigner',
            ])
            ->where(function ($q) {
                $q->whereIn('jenis_tugas', self::ALLOWED_LENDING_TYPES)
                  ->orWhereHas('peminjaman');
            })
            ->orderByDesc('id')
            ->get();

        $unitByAsetId = MasterLendingUnit::where('status', '!=', 'nonaktif')
            ->get()
            ->keyBy('aset_id');

        $historyList = $historyAssignments->map(function ($task) use ($today, $unitByAsetId) {
            if ($task->peminjaman && !$task->peminjaman->lendingUnit && $task->aset_id && $unitByAsetId->has($task->aset_id)) {
                $task->peminjaman->setRelation('lendingUnit', $unitByAsetId->get($task->aset_id));
            }

            $pmj     = $task->peminjaman;
            $unitObj = $pmj?->lendingUnit;

            $statusDeadline = 'normal';
            $sisaHari       = null;

            if ($pmj && $pmj->tanggal_selesai) {
                $tglSelesai = Carbon::parse($pmj->tanggal_selesai)->startOfDay();
                $sisaHari   = (int) $today->diffInDays($tglSelesai, false);
                if ($sisaHari < 0)       $statusDeadline = 'expired';
                elseif ($sisaHari === 0) $statusDeadline = 'today';
                elseif ($sisaHari === 1) $statusDeadline = 'h_minus_1';
            }

            $fotoSerah   = $pmj?->url_foto_serah ? asset('storage/' . $pmj->url_foto_serah) : null;
            $fotoKembali = $pmj?->url_foto_pengembalian ? asset('storage/' . $pmj->url_foto_pengembalian) : null;

            return [
                'id'                      => $task->id,
                'status'                  => $task->status,
                'status_deadline'         => $statusDeadline,
                'sisa_hari'               => $sisaHari,
                'deskripsi'               => $task->deskripsi,
                'hostname'                => $unitObj?->hostname ?: ($task->aset?->hostname ?: '—'),
                'kategori_perangkat'      => strtoupper($unitObj?->kategori_perangkat ?? 'LAPTOP'),
                'brand_tipe'              => trim(($unitObj?->brand ?? '') . ' ' . ($unitObj?->tipe ?? '')),
                'site'                    => strtoupper((string) ($pmj?->site ?: ($unitObj?->site ?: 'BELUM DILABELI'))),
                'no_aset'                 => $unitObj?->no_aset ?: ($task->aset?->no_aset ?? '—'),
                'no_sap'                  => $unitObj?->no_sap ?: ($task->aset?->no_sap ?? '—'),
                'rfid_code'               => trim($unitObj?->rfid_code ?: ($task->aset?->rfid_code ?: ($unitObj?->no_aset ?: '—'))),
                'nama_penerima'           => $pmj?->nama_penerima ?? '—',
                'departemen'              => $pmj?->departemen ?? '—',
                'sub_departemen'          => $pmj?->sub_departemen ?? '',
                'lokasi_ruang'            => $pmj?->lokasi_ruang ?? '—',
                'tanggal_mulai'           => $pmj?->tanggal_mulai ? Carbon::parse($pmj->tanggal_mulai)->format('d/m/Y') : '—',
                'tanggal_selesai'         => $pmj?->tanggal_selesai ? Carbon::parse($pmj->tanggal_selesai)->format('d/m/Y') : '—',
                'keterangan_pengembalian' => $pmj?->keterangan_pengembalian,
                'foto_serah_url'          => $fotoSerah,
                'foto_pengembalian_url'   => $fotoKembali,
                'foto_aktif_url'          => $fotoKembali ?: $fotoSerah,
            ];
        })->values();

        $allUnitsRaw = MasterLendingUnit::with(['ptPemilik', 'aset', 'peminjamanAktif.assignment'])
            ->withCount(['riwayatPeminjaman as total_dipinjam' => function ($q) {
                $q->whereHas('assignment', fn($sq) => $sq->whereIn('status', ['dipinjamkan', 'dikembalikan']));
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

        $unitsList = $allUnitsRaw->map(function ($unit) use ($today, $activeAssignmentByAset) {
            $pmj = $unit->peminjamanAktif;
            if (!$pmj && $unit->aset_id && $activeAssignmentByAset->has($unit->aset_id)) {
                $pmj = $activeAssignmentByAset->get($unit->aset_id)->peminjaman;
            }

            $statusDinamis = 'ready';
            $sisaHari      = null;

            if ($unit->status !== 'ready' || $pmj) {
                if ($pmj && $pmj->tanggal_selesai) {
                    $tglSelesai = Carbon::parse($pmj->tanggal_selesai)->startOfDay();
                    $diff       = (int) $today->diffInDays($tglSelesai, false);
                    $sisaHari   = $diff;
                    if ($diff < 0)       $statusDinamis = 'terlambat';
                    elseif ($diff === 0) $statusDinamis = 'hari_ini';
                    elseif ($diff === 1) $statusDinamis = 'h_minus_1';
                    else                 $statusDinamis = 'dipinjam';
                } else {
                    $statusDinamis = 'dipinjam';
                }
            }

            return [
                'id'                 => $unit->id,
                'aset_id'            => $unit->aset_id,
                'hostname'           => $unit->hostname,
                'kategori_perangkat' => $unit->kategori_perangkat,
                'site'               => $unit->site ?: 'unlabeled',
                'brand'              => $unit->brand,
                'tipe'               => $unit->tipe,
                'no_aset'            => $unit->no_aset,
                'no_sap'             => $unit->no_sap,
                'rfid_code'          => $unit->rfid_code,
                'nomor_garansi'      => $unit->nomor_garansi,
                'processor'          => $unit->processor,
                'ram'                => $unit->ram,
                'storage'            => $unit->storage,
                'os'                 => $unit->os,
                'status'             => $unit->status,
                'status_dinamis'     => $statusDinamis,
                'total_dipinjam'     => $unit->total_dipinjam ?? 0,
                'peminjam_nama'      => $pmj?->nama_penerima,
                'tanggal_selesai'    => $pmj?->tanggal_selesai ? Carbon::parse($pmj->tanggal_selesai)->format('d/m/Y') : null,
                'sisa_hari'          => $sisaHari,
            ];
        })->values();

        $masterDepartemen = MasterDepartemen::with(['subDepartemen' => function ($q) {
                $q->where('is_active', true)->orderBy('nama_sub_departemen', 'asc');
            }])
            ->where('is_active', true)
            ->orderBy('nama_departemen', 'asc')
            ->get()
            ->map(fn($d) => [
                'id'              => $d->id,
                'nama_departemen' => $d->nama_departemen,
                'sub_departemen'  => $d->subDepartemen->pluck('nama_sub_departemen')->values(),
            ]);

        $masterLokasi = MasterLokasi::where('is_active', true)
            ->orderBy('nama_lokasi', 'asc')
            ->pluck('nama_lokasi')
            ->values();

        return response()->json([
            'success'    => true,
            'can_manage' => $this->canManagePool(),
            'summary'    => [
                'total'     => $unitsList->count(),
                'ready'     => $unitsList->where('status', 'ready')->count(),
                'dipinjam'  => $unitsList->where('status', 'dipinjamkan')->count(),
                'terlambat' => $historyList->where('status', 'dipinjamkan')->where('status_deadline', 'expired')->count(),
            ],
            'history'     => $historyList,
            'units'       => $unitsList,
            'ready_units' => $unitsList->where('status', 'ready')->values(),
            'departemen'  => $masterDepartemen,
            'lokasi'      => $masterLokasi,
        ], 200);
    }

    /**
     * 2. GET /api/lending/cari-pool
     */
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

                $rawJenis    = strtolower($attrs->get('jenis', ''));
                $isPc        = str_contains($rawJenis, 'pc') || str_contains($rawJenis, 'desktop') || str_contains(strtolower($a->no_aset ?? ''), 'pc');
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
                    'processor'          => $attrs->get('spec_processor', $attrs->get('processor', '—')),
                    'ram'                => $attrs->get('spec_ram', $attrs->get('ram', '—')),
                    'storage'            => $attrs->get('spec_storage', $attrs->get('storage', '—')),
                ];
            });

            return response()->json(['success' => true, 'data' => $items], 200);
        } catch (\Throwable $e) {
            Log::error('[API Lending cariAsetTersedia]: ' . $e->getMessage());
            return response()->json(['success' => false, 'message' => 'Gagal memuat daftar aset pool.'], 500);
        }
    }

    /**
     * 3. POST /api/lending/unit/daftarkan
     */
    public function daftarkanUnit(Request $request): JsonResponse
    {
        if (!$this->canManagePool()) {
            return response()->json(['success' => false, 'message' => 'Akses ditolak.'], 403);
        }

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
                    throw new \DomainException("Tindakan ditolak: Aset [{$aset->no_aset}] berstatus final (Terjual/Liquidated).");
                }

                $rawHostname = trim($aset->hostname ?? '');
                if (empty($rawHostname)) {
                    throw new \DomainException("Gagal mengunci unit: Aset [{$aset->no_aset}] belum memiliki Hostname resmi.");
                }

                $hostname = strtoupper($rawHostname);
                $hostDipakaiAsetLain = MasterLendingUnit::where('hostname', $hostname)
                    ->where('aset_id', '!=', $aset->id)
                    ->where('status', '!=', 'nonaktif')
                    ->exists();

                if ($hostDipakaiAsetLain) {
                    throw new \DomainException("Hostname [{$hostname}] sudah dipakai oleh unit lain di pool peminjaman.");
                }

                $attrs = $aset->attributes ? $aset->attributes->mapWithKeys(
                    fn($x) => [strtolower(trim($x->attribute_name)) => $x->attribute_value]
                ) : collect();

                $fotoDok = Schema::hasTable('dokumentasi_aset')
                    ? DB::table('dokumentasi_aset')->where('aset_id', $aset->id)->latest('id')->value('url_foto')
                    : null;

                $namaPt = (!empty($aset->pt_pemilik_id) && Schema::hasTable('master_pt_pemilik'))
                    ? DB::table('master_pt_pemilik')->where('id', $aset->pt_pemilik_id)->value('nama_pt')
                    : null;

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

                $this->rekamLogRevisi(null, 'lending_lock_unit', 100, "Unit [{$hostname}] dikunci ke Lending Pool ({$request->site}) via Mobile", $aset->id);
                $this->rekamActivityLogPeminjaman('created', "Pendaftaran unit [{$hostname}] ke Lending Pool ({$request->site}) via Mobile", null, [
                    'attributes' => [
                        'hostname' => $hostname,
                        'site'     => strtoupper($request->site),
                        'kategori' => strtoupper($request->kategori_perangkat),
                        'no_aset'  => $aset->no_aset,
                        'status'   => 'READY',
                    ]
                ]);

                return $unit;
            });

            return response()->json([
                'success' => true,
                'message' => "Unit [{$unitBaru->hostname}] (" . strtoupper($request->site) . ") berhasil dikunci di Lending Pool.",
            ], 201);
        } catch (\DomainException $de) {
            return response()->json(['success' => false, 'message' => $de->getMessage()], 422);
        } catch (\Throwable $e) {
            Log::error('[API Lending daftarkanUnit]: ' . $e->getMessage());
            return response()->json(['success' => false, 'message' => 'Gagal mengunci unit: ' . $e->getMessage()], 500);
        }
    }

    /**
     * 4. PUT /api/lending/unit/{id}/ubah-site
     */
    public function ubahSite(Request $request, $id): JsonResponse
    {
        if (!$this->canManagePool()) {
            return response()->json(['success' => false, 'message' => 'Akses ditolak.'], 403);
        }

        $request->validate([
            'site' => 'required|in:factory,graha',
        ]);

        return DB::transaction(function () use ($request, $id) {
            $unit = MasterLendingUnit::lockForUpdate()->findOrFail($id);

            if ($unit->status === 'dipinjamkan') {
                return response()->json(['success' => false, 'message' => "Site unit [{$unit->hostname}] tidak dapat diubah saat sedang dipinjam."], 422);
            }

            $oldSiteRaw = strtolower(trim((string) $unit->site));
            $newSiteRaw = strtolower(trim((string) $request->site));

            if ($oldSiteRaw === $newSiteRaw) {
                return response()->json(['success' => false, 'message' => "Unit [{$unit->hostname}] sudah berada di site {$request->site}."], 422);
            }

            $oldSite = $unit->site ? strtoupper($unit->site) : 'BELUM DILABELI';
            $newSite = strtoupper($request->site);

            $unit->update(['site' => $request->site]);

            $namaAktor = Auth::user()->nama ?? Auth::user()->name ?? 'Petugas';
            $this->rekamLogRevisi(null, 'lending_site_change', 100, "Perubahan site unit [{$unit->hostname}] ({$oldSite} → {$newSite}) oleh {$namaAktor}", $unit->aset_id);
            $this->rekamActivityLogPeminjaman('updated', "Perubahan site unit {$unit->hostname} ({$oldSite} → {$newSite}) via Mobile", null, [
                'old'        => ['site' => $oldSite, 'hostname' => $unit->hostname],
                'attributes' => ['site' => $newSite, 'hostname' => $unit->hostname],
            ]);

            return response()->json([
                'success' => true,
                'message' => "Label site unit [{$unit->hostname}] berhasil diubah menjadi {$newSite}.",
            ], 200);
        });
    }

    /**
     * 5. DELETE /api/lending/unit/{id}/lepas
     */
    public function lepaskanUnit($id): JsonResponse
    {
        if (!$this->canManagePool()) {
            return response()->json(['success' => false, 'message' => 'Akses ditolak.'], 403);
        }

        try {
            $unitDilepas = DB::transaction(function () use ($id) {
                $unit = MasterLendingUnit::lockForUpdate()->findOrFail($id);

                if ($unit->status === 'dipinjamkan') {
                    throw new \DomainException("Unit [{$unit->hostname}] sedang dipinjam! Selesaikan peminjaman terlebih dahulu sebelum melepaskannya.");
                }

                if ($unit->aset_id) {
                    $meta = json_decode($unit->catatan, true);
                    Aset::where('id', $unit->aset_id)->update([
                        'status'             => $meta['status_asal'] ?? 'ready',
                        'is_siap_distribusi' => $meta['siap_distribusi_asal'] ?? 1,
                    ]);
                }

                $hostname = $unit->hostname;
                $oldSite  = $unit->site;
                $unit->update(['status' => 'nonaktif']);

                $this->rekamLogRevisi(null, 'lending_release_unit', 100, "Unit [{$hostname}] dilepaskan dari Lending Pool ke Master Aset via Mobile", $unit->aset_id);
                $this->rekamActivityLogPeminjaman('deleted', "Pelepasan unit [{$hostname}] dari Lending Pool via Mobile", null, [
                    'old' => [
                        'hostname' => $hostname,
                        'site'     => strtoupper($oldSite ?? '—'),
                        'status'   => 'DILEPASKAN/NONAKTIF',
                    ]
                ]);

                return $unit;
            });

            return response()->json([
                'success' => true,
                'message' => "Unit [{$unitDilepas->hostname}] berhasil dilepaskan kembali ke Master Aset.",
            ], 200);
        } catch (\DomainException $de) {
            return response()->json(['success' => false, 'message' => $de->getMessage()], 422);
        } catch (\Throwable $e) {
            Log::error('[API Lending lepaskanUnit]: ' . $e->getMessage());
            return response()->json(['success' => false, 'message' => 'Gagal melepaskan unit: ' . $e->getMessage()], 500);
        }
    }

    /**
     * Alias agar pemanggilan lama lepasUnit tetap berjalan.
     */
    public function lepasUnit($id): JsonResponse
    {
        return $this->lepaskanUnit($id);
    }

    /**
     * 6. POST /api/lending/store
     */
    public function store(Request $request): JsonResponse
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
        ]);

        $tglMulai   = Carbon::parse($request->tanggal_mulai)->startOfDay();
        $tglSelesai = Carbon::parse($request->tanggal_selesai)->startOfDay();
        if ($tglMulai->diffInDays($tglSelesai) > 30) {
            return response()->json([
                'success' => false,
                'message' => 'Durasi peminjaman perangkat dibatasi maksimal 30 hari kalender.',
            ], 422);
        }

        $pathFotoSerah = null;

        try {
            $hasil = DB::transaction(function () use ($request, &$pathFotoSerah) {
                $unit = MasterLendingUnit::where('id', $request->lending_unit_id)
                    ->lockForUpdate()
                    ->firstOrFail();

                if (strtolower(trim((string) $unit->status)) !== 'ready') {
                    throw new \DomainException("Unit [{$unit->hostname}] sedang tidak tersedia (Status: {$unit->status}).");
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

                $penambahanMaster = $this->syncMasterLending($divisiClean, $subDeptClean, $lokasiClean, $peminjaman->id);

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

                $catatanLog = "Peminjaman unit [{$unit->hostname}] diserahkan kepada {$peminjamClean} ({$divisiClean}"
                    . ($subDeptClean !== '' ? " - {$subDeptClean}" : '')
                    . ") di {$lokasiClean} s/d " . Carbon::parse($request->tanggal_selesai)->format('d/m/Y') . '.';

                $this->rekamLogRevisi($assignment->id, 'lending_start', 100, $catatanLog, $unit->aset_id);
                $this->rekamActivityLogPeminjaman('created', "Peminjaman unit {$unit->hostname} oleh {$peminjamClean} ({$divisiClean}) via Mobile", $peminjaman->id, [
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
                ]);

                return "Peminjaman unit [{$unit->hostname}] kepada {$peminjamClean} berhasil dicatat!";
            });

            return response()->json(['success' => true, 'message' => $hasil], 201);
        } catch (\DomainException $de) {
            if ($pathFotoSerah) Storage::disk('public')->delete($pathFotoSerah);
            return response()->json(['success' => false, 'message' => $de->getMessage()], 422);
        } catch (\Throwable $e) {
            if ($pathFotoSerah) Storage::disk('public')->delete($pathFotoSerah);
            Log::error('[API Lending store]: ' . $e->getMessage());
            return response()->json(['success' => false, 'message' => 'Gagal menyimpan peminjaman: ' . $e->getMessage()], 500);
        }
    }

    /**
     * 7. POST /api/lending/pengembalian/{id}
     */
    public function ajukanPengembalian(Request $request, int $id): JsonResponse
    {
        $request->validate([
            'foto_pengembalian'       => 'nullable|image|mimes:jpg,jpeg,png,webp|max:20480',
            'keterangan_pengembalian' => 'nullable|string|max:1000',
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
                    throw new \DomainException("Transaksi ini tidak berstatus dipinjamkan.");
                }

                $peminjaman = $task->peminjaman;
                if (!$peminjaman) {
                    throw new \DomainException("Data peminjaman terkait tidak ditemukan.");
                }

                if ($peminjaman->tanggal_selesai) {
                    $tglSelesai = Carbon::parse($peminjaman->tanggal_selesai)->startOfDay();
                    $selisih = (int) Carbon::today()->diffInDays($tglSelesai, false);
                    if ($selisih < 0) {
                        $infoTelat = ' (Diselesaikan terlambat ' . abs($selisih) . ' hari)';
                    }
                }

                $oldPhotoPath = $peminjaman->url_foto_pengembalian;
                $updateData = ['keterangan_pengembalian' => $request->keterangan_pengembalian];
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

                $namaAktor = Auth::user()->nama ?? Auth::user()->name ?? 'Petugas';
                $hostName  = $peminjaman->lendingUnit->hostname ?? 'Unit';
                $this->rekamLogRevisi($task->id, 'lending_return', 100, "Peminjaman unit [{$hostName}] diselesaikan oleh {$namaAktor} via Mobile", $task->aset_id);
                $this->rekamActivityLogPeminjaman('updated', "Penyelesaian peminjaman unit {$hostName} dari {$peminjaman->nama_penerima} via Mobile", $peminjaman->id, [
                    'old'        => ['status_unit' => 'DIPINJAMKAN', 'pengembalian' => 'Dalam Peminjaman'],
                    'attributes' => ['status_unit' => 'READY', 'pengembalian' => 'Selesai', 'unit' => $hostName],
                ]);
            });

            if ($newPhotoPath && $oldPhotoPath) {
                Storage::disk('public')->delete($oldPhotoPath);
            }

            return response()->json([
                'success' => true,
                'message' => 'Peminjaman perangkat berhasil diselesaikan dan unit kembali Ready.' . $infoTelat,
            ], 200);
        } catch (\DomainException $de) {
            if ($newPhotoPath) Storage::disk('public')->delete($newPhotoPath);
            return response()->json(['success' => false, 'message' => $de->getMessage()], 422);
        } catch (\Throwable $e) {
            if ($newPhotoPath) Storage::disk('public')->delete($newPhotoPath);
            Log::error('[API Lending ajukanPengembalian]: ' . $e->getMessage());
            return response()->json(['success' => false, 'message' => 'Gagal menyelesaikan peminjaman perangkat.'], 500);
        }
    }

    /**
     * 8. POST /api/lending/batal/{id}
     */
    public function batalPeminjaman(int $id): JsonResponse
    {
        if (!$this->canManagePool()) {
            return response()->json(['success' => false, 'message' => 'Akses ditolak.'], 403);
        }

        return DB::transaction(function () use ($id) {
            $task = Assignment::with('peminjaman.lendingUnit')
                ->where(function ($q) {
                    $q->whereIn('jenis_tugas', self::ALLOWED_LENDING_TYPES)
                      ->orWhereHas('peminjaman');
                })
                ->lockForUpdate()
                ->findOrFail($id);

            if ($task->status !== 'dipinjamkan') {
                return response()->json(['success' => false, 'message' => "Hanya transaksi berstatus 'dipinjamkan' yang dapat dibatalkan."], 422);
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

            $namaAktor = Auth::user()->nama ?? Auth::user()->name ?? 'Petugas';
            $hostName  = $task->peminjaman?->lendingUnit?->hostname ?? 'Unit';

            $this->rekamLogRevisi($task->id, 'lending_cancel', 0, "Pembatalan tiket peminjaman [{$hostName}] oleh {$namaAktor} via Mobile", $task->aset_id);
            $this->rekamActivityLogPeminjaman('updated', "Pembatalan transaksi peminjaman unit {$hostName} via Mobile", $task->peminjaman?->id, [
                'old'        => ['status_tiket' => 'DIPINJAMKAN', 'status_unit' => 'DIPINJAMKAN'],
                'attributes' => ['status_tiket' => 'DIBATALKAN', 'status_unit' => 'READY', 'unit' => $hostName],
            ]);

            return response()->json([
                'success' => true,
                'message' => "Transaksi peminjaman [{$hostName}] dibatalkan dan unit kembali Ready.",
            ], 200);
        });
    }

    /**
     * 9. GET /api/lending/history/{id}
     */
    public function getTaskHistory(int $id): JsonResponse
    {
        $assignment = Assignment::with(['peminjaman.lendingUnit', 'aset.ptPemilik', 'aset.attributes', 'assigner'])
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

        $adminPetugas = $assignment->assigner->nama ?? $assignment->assigner->name ?? 'Petugas IT';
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
                'lending_overdue_alert',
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
        foreach ($revisionLogs as $rlog) {
            $logs[] = [
                'status_activity' => $actionLabelMap[$rlog->action_type] ?? strtoupper(str_replace('_', ' ', (string) $rlog->action_type)),
                'formatted_time'  => Carbon::parse($rlog->created_at)->format('d M Y H:i'),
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
            'success'     => true,
            'aset'        => $asetData,
            'spek_teknis' => $spekTeknis,
            'logs'        => $logs,
        ], 200);
    }
}