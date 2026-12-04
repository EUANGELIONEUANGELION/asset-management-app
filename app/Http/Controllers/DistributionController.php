<?php

namespace App\Http\Controllers;

use App\Models\Assignment;
use App\Models\Aset;
use App\Models\DokumentasiAset;
use App\Models\MasterLokasi;
use App\Models\MasterDepartemen;
use App\Models\MasterRuangan;
use App\Models\MasterAssetCategory;
use App\Models\MasterBrand;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Http\JsonResponse;

class DistributionController extends Controller
{
    private function cekHakAksesModul(): void
    {
        $role = strtolower(Auth::user()->role ?? '');
        if (!in_array($role, ['officer', 'supervisor', 'admin'], true)) {
            abort(403, 'Akses ditolak. Hanya Officer, Supervisor, dan Admin yang berwenang.');
        }
    }

    private function namaUser(): string
    {
        $u = Auth::user();
        return (string) ($u->nama ?? $u->name ?? 'System Engine');
    }

    private function bersihkanTeksMaster(?string $text): string
    {
        if ($text === null) {
            return '';
        }
        $clean = preg_replace('/\s+/', ' ', trim($text));
        return ($clean === '-' || $clean === '—') ? '' : $clean;
    }

    /**
     * Normalisasi nilai kondisi fisik ke 2 standar baku: 'aman' atau 'dengan_catatan'.
     */
    private function normalisasiKondisiDistribusi(?string $kondisi): ?string
    {
        if ($kondisi === null || trim($kondisi) === '') {
            return null;
        }

        return match (strtolower(str_replace(' ', '_', trim($kondisi)))) {
            'baru', 'baik', 'aman'                          => 'aman',
            'rusak_ringan', 'rusak_berat', 'dengan_catatan' => 'dengan_catatan',
            default                                         => 'dengan_catatan',
        };
    }

    // ────────────────────────────────────────────────────────
    // HELPER — AUDIT TRAIL ACTIVITY LOG, MASTER SYNC & ATRIBUT
    // ────────────────────────────────────────────────────────

    private function rekamActivityLogDistribusi(string $event, string $description, ?int $assignmentId, array $properties = []): void
    {
        if (Schema::hasTable('activity_log')) {
            DB::table('activity_log')->insert([
                'log_name'     => 'distribusi',
                'description'  => $description,
                'subject_type' => 'App\\Models\\Assignment',
                'subject_id'   => $assignmentId,
                'causer_type'  => 'App\\Models\\User',
                'causer_id'    => Auth::id(),
                'properties'   => json_encode($properties, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                'event'        => $event,
                'created_at'   => now(),
                'updated_at'   => now(),
            ]);
        }
    }

    private function syncMasterDistribusi(
        string $brand,
        string $divisi,
        string $subDept,
        string $lokasi,
        string $ruangan,
        array $specValues = [],
        ?string $kodeKategori = null,
        ?int $assignmentId = null
    ): array {
        $penambahanMaster = [];

        // 1. Sync Master Brand
        $bClean = $this->bersihkanTeksMaster($brand);
        if (Schema::hasTable('master_brand') && $bClean !== '') {
            $existBrand = DB::table('master_brand')
                ->whereRaw('LOWER(TRIM(nama_brand)) = ?', [strtolower($bClean)])
                ->lockForUpdate()
                ->first();

            if (!$existBrand) {
                $ins = [
                    'nama_brand' => $bClean,
                    'is_active'  => true,
                    'created_at' => now(),
                    'updated_at' => now(),
                ];
                if (Schema::hasColumn('master_brand', 'kode_brand')) {
                    $ins['kode_brand'] = strtoupper(substr(preg_replace('/[^A-Za-z0-9]/', '', $bClean), 0, 5)) ?: 'BRD';
                }
                $brandId = DB::table('master_brand')->insertGetId($ins);

                $penambahanMaster[] = "Brand Baru: {$bClean}";
                $this->rekamActivityLogDistribusi('created', "Penambahan Master Brand baru [{$bClean}]", $assignmentId, [
                    'master' => 'master_brand',
                    'id'     => $brandId,
                    'nama'   => $bClean,
                ]);
            }
        }

        // 2. Sync Master Divisi (PARENT)
        $parentDeptId = null;
        $dClean       = $this->bersihkanTeksMaster($divisi);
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
                $this->rekamActivityLogDistribusi('created', "Penambahan Master Divisi baru [{$dClean}]", $assignmentId, [
                    'master' => 'master_departemen',
                    'id'     => $parentDeptId,
                    'nama'   => $dClean,
                ]);
            } else {
                $parentDeptId = $dRecord->id;
            }
        }

        // 3. Sync Master Sub-Departemen (CHILD)
        $sdClean = $this->bersihkanTeksMaster($subDept);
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
                $this->rekamActivityLogDistribusi('created', "Penambahan Sub-Departemen baru [{$sdClean}] di bawah Divisi [{$dClean}]", $assignmentId, [
                    'master'        => 'master_sub_departemen',
                    'id'            => $subId,
                    'nama'          => $sdClean,
                    'departemen_id' => $parentDeptId,
                ]);
            }
        }

        // 4. Sync Master Lokasi Gedung
        $lClean = $this->bersihkanTeksMaster($lokasi);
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
                $this->rekamActivityLogDistribusi('created', "Penambahan Master Lokasi baru [{$lClean}]", $assignmentId, [
                    'master' => 'master_lokasi',
                    'id'     => $lokId,
                    'nama'   => $lClean,
                ]);
            }
        }

        // 5. Sync Master Ruangan
        $rClean = $this->bersihkanTeksMaster($ruangan);
        if (Schema::hasTable('master_ruangan') && $rClean !== '') {
            $existRuang = DB::table('master_ruangan')
                ->whereRaw('LOWER(TRIM(nama_ruangan)) = ?', [strtolower($rClean)])
                ->lockForUpdate()
                ->first();

            if (!$existRuang) {
                $ins = [
                    'nama_ruangan' => $rClean,
                    'is_active'    => true,
                    'created_at'   => now(),
                    'updated_at'   => now(),
                ];
                if (Schema::hasColumn('master_ruangan', 'kode_ruangan')) {
                    $ins['kode_ruangan'] = strtoupper(substr(preg_replace('/[^A-Za-z0-9]/', '', $rClean), 0, 5)) ?: 'RNG';
                }
                $ruangId = DB::table('master_ruangan')->insertGetId($ins);

                $penambahanMaster[] = "Ruangan Baru: {$rClean}";
                $this->rekamActivityLogDistribusi('created', "Penambahan Master Ruangan baru [{$rClean}]", $assignmentId, [
                    'master' => 'master_ruangan',
                    'id'     => $ruangId,
                    'nama'   => $rClean,
                ]);
            }
        }

        // 6. Sync Opsi Spesifikasi Dinamis
        $optionTable = Schema::hasTable('master_spec_field_options')
            ? 'master_spec_field_options'
            : (Schema::hasTable('master_spec_fields_options') ? 'master_spec_fields_options' : null);

        if ($optionTable && Schema::hasTable('master_spec_fields') && !empty($specValues)) {
            $kategoriId = $kodeKategori
                ? DB::table('master_asset_categories')->whereRaw('LOWER(TRIM(kode)) = ?', [strtolower(trim($kodeKategori))])->value('id')
                : null;

            $fkCol = Schema::hasColumn($optionTable, 'spec_field_id')
                ? 'spec_field_id'
                : 'master_spec_field_id';

            foreach ($specValues as $specKey => $specVal) {
                $kClean = trim((string) $specKey);
                $vClean = $this->bersihkanTeksMaster((string) $specVal);
                if ($kClean === '' || $vClean === '') {
                    continue;
                }

                $fieldQuery = DB::table('master_spec_fields')
                    ->whereRaw('LOWER(TRIM(field_key)) = ?', [strtolower($kClean)]);
                if ($kategoriId) {
                    $fieldQuery->where('category_id', $kategoriId);
                }
                $field = $fieldQuery->lockForUpdate()->first();

                if (!$field) {
                    $field = DB::table('master_spec_fields')
                        ->whereRaw('LOWER(TRIM(field_key)) = ?', [strtolower($kClean)])
                        ->lockForUpdate()
                        ->first();
                }

                if ($field) {
                    $existOpt = DB::table($optionTable)
                        ->where($fkCol, $field->id)
                        ->whereRaw('LOWER(TRIM(value)) = ?', [strtolower($vClean)])
                        ->lockForUpdate()
                        ->exists();

                    if (!$existOpt) {
                        DB::table($optionTable)->insert([
                            $fkCol       => $field->id,
                            'value'      => $vClean,
                            'created_at' => now(),
                            'updated_at' => now(),
                        ]);
                        $penambahanMaster[] = "Opsi Spek ({$kClean}): {$vClean}";
                    }
                }
            }
        }

        return $penambahanMaster;
    }

    private function masterSpekKategori(?string $kodeKategori): array
    {
        $kodeKategori = trim((string) $kodeKategori);
        if ($kodeKategori === '' || $kodeKategori === '—') {
            return [];
        }

        $kategori = MasterAssetCategory::whereRaw('LOWER(TRIM(kode)) = ?', [strtolower($kodeKategori)])
            ->with(['specFields.options'])
            ->first();

        if (!$kategori) {
            return [];
        }

        return $kategori->specFields->map(fn ($f) => [
            'key'         => (string) $f->field_key,
            'label'       => (string) $f->label,
            'input_type'  => $f->input_type,
            'placeholder' => $f->placeholder,
            'is_required' => (bool) $f->is_required,
            'options'     => $f->options ? $f->options->pluck('value')->toArray() : [],
        ])->values()->all();
    }

    private function kunciAtributTerlindungi(): array
    {
        return [
            'jenis', 'kategori', 'jenis_alat', 'kategori_perangkat', 'device_type',
            'nama_pengguna', 'departemen', 'sub_departemen', 'lokasi_ruang', 'ruangan',
            'nomor_ppa', 'no_edoc_referensi', 'catatan_supervisor',
        ];
    }

    private function kunciAtributIdentitas(): array
    {
        return ['brand', 'tipe', 'serial_number', 'tahun_pembelian', 'tahun_perolehan', 'kondisi', 'status_kondisi', 'keterangan', 'catatan'];
    }

    private function setAtributAset(int $asetId, string $nama, ?string $nilai): void
    {
        $nilai = $nilai === null ? '' : trim((string) $nilai);
        $q = DB::table('asset_attributes')
            ->where('aset_id', $asetId)
            ->whereRaw('LOWER(TRIM(attribute_name)) = ?', [strtolower($nama)]);

        if ($nilai === '') {
            $q->delete();
            return;
        }

        if ((clone $q)->exists()) {
            $q->update(['attribute_value' => $nilai, 'updated_at' => now()]);
        } else {
            DB::table('asset_attributes')->insert([
                'aset_id'         => $asetId,
                'attribute_name'  => $nama,
                'attribute_value' => $nilai,
                'created_at'      => now(),
                'updated_at'      => now(),
            ]);
        }
    }

    private function kodeKategoriAset(int $asetId, $aset = null): ?string
    {
        $attrs = DB::table('asset_attributes')
            ->where('aset_id', $asetId)
            ->get(['attribute_name', 'attribute_value']);

        foreach (['jenis', 'kategori', 'jenis_alat', 'kategori_perangkat', 'device_type'] as $nama) {
            $hit = $attrs->first(function ($a) use ($nama) {
                $v = trim((string) $a->attribute_value);
                return strtolower(trim($a->attribute_name)) === $nama && $v !== '' && $v !== '—';
            });
            if ($hit) return trim((string) $hit->attribute_value);
        }

        $kol = $aset ? trim((string) $aset->getAttribute('jenis_alat')) : '';
        return $kol !== '' ? $kol : null;
    }

    private function responDistribusi(Request $request, bool $ok, string $pesan, int $status = 200, bool $withInput = false)
    {
        if ($request->expectsJson() || $request->ajax()) {
            if ($ok) {
                session()->flash('toast_success', $pesan);
            }
            return response()->json([
                'success' => $ok,
                'ok'      => $ok,
                'message' => $pesan
            ], $ok ? 200 : $status);
        }

        $r = redirect()->back();
        if ($withInput) {
            $r = $r->withInput();
        }
        return $r->with($ok ? 'toast_success' : 'toast_error', $pesan);
    }

    private function rekamLogRevisiDistribusi($assignment_id, $action_type, $progress_percent, $catatan = null): void
    {
        $assignment = Assignment::find($assignment_id);
        if (!$assignment) return;

        DB::table('assignment_revision_logs')->insert([
            'assignment_id'    => $assignment->id,
            'aset_id'          => $assignment->aset_id,
            'action_type'      => $action_type,
            'actor_id'         => Auth::id(),
            'actor_nama'       => $this->namaUser(),
            'petugas_tim_id'   => Auth::id(),
            'progress_percent' => $progress_percent,
            'catatan'          => $catatan,
            'created_at'       => now(),
        ]);
    }

    // ────────────────────────────────────────────────────────
    // INDEX & DATATABLE
    // ────────────────────────────────────────────────────────

    public function index(Request $request)
    {
        $this->cekHakAksesModul();

        $activeLendingAssetIds = Assignment::where('jenis_tugas', 'peminjaman_laptop')
            ->whereNotIn('status', ['ditolak_tahap_1', 'dikembalikan'])
            ->pluck('aset_id');

        $rawReadyAssets = Aset::with(['attributes', 'dokumentasi'])
            ->where('status', 'ready')
            ->where('is_siap_distribusi', true)
            ->whereNotIn('id', $activeLendingAssetIds)
            ->get();

        $labelMap = Schema::hasTable('master_spec_fields')
            ? array_change_key_case(DB::table('master_spec_fields')->pluck('label', 'field_key')->toArray(), CASE_LOWER)
            : [];

        $skipKeys = [
            'jenis', 'kategori', 'jenis_alat', 'kategori_perangkat', 'device_type',
            'brand', 'tipe', 'kondisi', 'status_kondisi', 'keterangan', 'catatan', 'catatan_supervisor',
            'serial_number', 'no_aset', 'no_sap', 'hostname', 'nomor_garansi', 'nomor_dokumen', 'rfid_code',
            'tahun_pembelian', 'tahun_perolehan', 'imei'
        ];

        $readyAssets = $rawReadyAssets->map(function ($aset) use ($labelMap, $skipKeys) {
            $attrMap = [];
            foreach ($aset->attributes as $attr) {
                $key = strtolower(trim($attr->attribute_name));
                $attrMap[$key] = $attr->attribute_value;
            }

            $kondisiFix = $aset->kondisi
                ?? $aset->status_kondisi
                ?? $attrMap['kondisi']
                ?? $attrMap['status_kondisi']
                ?? 'aman';

            $keteranganFix = $aset->keterangan
                ?? $attrMap['keterangan']
                ?? $attrMap['catatan']
                ?? 'AMAN';

            $aset->resolved_kondisi    = $this->normalisasiKondisiDistribusi($kondisiFix) ?? 'aman';
            $aset->resolved_keterangan = $keteranganFix;
            $aset->resolved_attrs      = $attrMap;
            $aset->resolved_jenis      = $attrMap['jenis'] ?? $attrMap['kategori'] ?? $attrMap['jenis_alat'] ?? ($aset->jenis_alat ?? null);

            $aset->resolved_specs      = collect($attrMap)
                ->reject(fn($v, $k) => in_array($k, $skipKeys, true)
                    || $v === null || trim((string)$v) === '' || (string)$v === '—')
                ->map(fn($v, $k) => [
                    'label' => $labelMap[$k] ?? ucwords(str_replace('_', ' ', preg_replace('/^spec_/', '', $k))),
                    'value' => (string)$v,
                ])
                ->values()
                ->all();

            return $aset;
        });

        $masterLokasi = MasterLokasi::where('is_active', true)
            ->orderBy('nama_lokasi', 'asc')
            ->get();

        $masterRuangan = MasterRuangan::where('is_active', true)
            ->orderBy('nama_ruangan', 'asc')
            ->get();

        $masterDepartemen = MasterDepartemen::with(['subDepartemen' => function ($q) {
                $q->where('is_active', true)->orderBy('nama_sub_departemen', 'asc');
            }])
            ->where('is_active', true)
            ->orderBy('nama_departemen', 'asc')
            ->get();

        $kategoriMaster = MasterAssetCategory::where('is_active', true)
            ->orderBy('kode')->pluck('kode')->toArray();

        $dbJenisLama = DB::table('asset_attributes')
            ->where('attribute_name', 'jenis')->distinct()
            ->pluck('attribute_value')->filter()->toArray();

        $saranJenis = array_values(array_unique(array_merge($kategoriMaster, $dbJenisLama)));
        sort($saranJenis);

        $masterBrands = MasterBrand::where('is_active', true)
            ->orderBy('nama_brand', 'asc')
            ->pluck('nama_brand')
            ->toArray();

        return view('perpindahan.kirim_barang', compact(
            'readyAssets',
            'masterLokasi',
            'masterDepartemen',
            'masterRuangan',
            'saranJenis',
            'masterBrands'
        ));
    }

    public function datatable(Request $request): JsonResponse
    {
        $this->cekHakAksesModul();

        $query = Assignment::with(['aset', 'receiver', 'sender'])
            ->where('jenis_tugas', 'distribusi_divisi');

        if ($request->filled('search') && trim((string)$request->search) !== '') {
            $search = '%' . trim((string)$request->search) . '%';
            $query->where(function ($q) use ($search) {
                $q->where('deskripsi', 'like', $search)
                  ->orWhereIn('id', function ($sub) use ($search) {
                      $sub->select('assignment_id')->from('perpindahan_aset')
                          ->where(function ($w) use ($search) {
                              $w->where('nama_penerima', 'like', $search)
                                ->orWhere('departemen', 'like', $search)
                                ->orWhere('sub_departemen', 'like', $search)
                                ->orWhere('lokasi_ruang', 'like', $search)
                                ->orWhere('no_edoc_referensi', 'like', $search);
                          });
                  })
                  ->orWhereHas('aset', fn($aq) => $aq->where('no_sap', 'like', $search)
                      ->orWhere('no_aset', 'like', $search)
                      ->orWhere('hostname', 'like', $search)
                      ->orWhere('nomor_garansi', 'like', $search)
                      ->orWhere('nomor_dokumen', 'like', $search)
                      ->orWhere('rfid_code', 'like', $search));
            });
        }

        if ($request->filled('kategori') && trim((string)$request->kategori) !== '') {
            $kat = strtolower(trim((string)$request->kategori));
            $hasJenisAlatCol = Schema::hasColumn('aset', 'jenis_alat');

            $query->whereHas('aset', function ($q) use ($kat, $hasJenisAlatCol) {
                $q->where(function ($subQ) use ($kat, $hasJenisAlatCol) {
                    if ($hasJenisAlatCol) {
                        $subQ->whereRaw('LOWER(TRIM(jenis_alat)) = ?', [$kat])
                             ->orWhereIn('id', function ($sub) use ($kat) {
                                 $sub->select('aset_id')
                                     ->from('asset_attributes')
                                     ->whereIn(DB::raw('LOWER(TRIM(attribute_name))'), ['jenis', 'kategori', 'jenis_alat', 'kategori_perangkat'])
                                     ->whereRaw('LOWER(TRIM(attribute_value)) = ?', [$kat]);
                             });
                    } else {
                        $subQ->whereIn('id', function ($sub) use ($kat) {
                            $sub->select('aset_id')
                                ->from('asset_attributes')
                                ->whereIn(DB::raw('LOWER(TRIM(attribute_name))'), ['jenis', 'kategori', 'jenis_alat', 'kategori_perangkat'])
                                ->whereRaw('LOWER(TRIM(attribute_value)) = ?', [$kat]);
                        });
                    }
                });
            });
        }

        if ($request->filled('status') && trim((string)$request->status) !== '') {
            $query->where('status', trim((string)$request->status));
        }

        $totalFiltered = (clone $query)->count();
        $totalAll      = Assignment::where('jenis_tugas', 'distribusi_divisi')->count();

        $start  = max(0, (int) $request->input('start', 0));
        $length = max(1, (int) $request->input('length', 25));
        if ($length > 500) $length = 500;

        $tasks = $query->orderByDesc('id')->skip($start)->take($length)->get();
        $currentUser = Auth::user();

        $asetIds = $tasks->pluck('aset_id')->filter()->unique()->toArray();
        $attributesBatch = DB::table('asset_attributes')
            ->whereIn('aset_id', $asetIds)
            ->get()
            ->groupBy('aset_id');

        $latestTaskPerAset = Assignment::where('jenis_tugas', 'distribusi_divisi')
            ->whereIn('aset_id', $asetIds)
            ->select('aset_id', DB::raw('MAX(id) as max_id'))
            ->groupBy('aset_id')
            ->pluck('max_id', 'aset_id')
            ->toArray();

        $taskIds = $tasks->pluck('id')->toArray();

        $hasRuanganCol = Schema::hasColumn('perpindahan_aset', 'ruangan');
        $hasMasterRuanganIdCol = Schema::hasColumn('perpindahan_aset', 'master_ruangan_id');

        $pindahQuery = DB::table('perpindahan_aset')
            ->leftJoin('master_lokasi', 'perpindahan_aset.master_lokasi_id', '=', 'master_lokasi.id')
            ->leftJoin('master_departemen', 'perpindahan_aset.master_departemen_id', '=', 'master_departemen.id');

        if ($hasMasterRuanganIdCol) {
            $pindahQuery->leftJoin('master_ruangan', 'perpindahan_aset.master_ruangan_id', '=', 'master_ruangan.id');
        }

        $selects = [
            'perpindahan_aset.*',
            DB::raw('COALESCE(master_lokasi.nama_lokasi, perpindahan_aset.lokasi_ruang) as nama_lokasi_terbaru'),
            DB::raw('COALESCE(master_departemen.nama_departemen, perpindahan_aset.departemen) as nama_dept_terbaru'),
        ];

        if ($hasMasterRuanganIdCol && $hasRuanganCol) {
            $selects[] = DB::raw('COALESCE(master_ruangan.nama_ruangan, perpindahan_aset.ruangan) as nama_ruangan_terbaru');
        } elseif ($hasMasterRuanganIdCol) {
            $selects[] = DB::raw('master_ruangan.nama_ruangan as nama_ruangan_terbaru');
        } elseif ($hasRuanganCol) {
            $selects[] = DB::raw('perpindahan_aset.ruangan as nama_ruangan_terbaru');
        } else {
            $selects[] = DB::raw('NULL as nama_ruangan_terbaru');
        }

        $pindahBatch = $pindahQuery->whereIn('perpindahan_aset.assignment_id', $taskIds)
            ->select($selects)
            ->get()
            ->keyBy('assignment_id');

        $logBatch = [];
        if (!empty($taskIds)) {
            $logRows = DB::table('assignment_revision_logs')
                ->whereIn('assignment_id', $taskIds)
                ->whereIn('action_type', ['acc', 'revisi'])
                ->orderBy('id')
                ->get(['assignment_id', 'action_type', 'actor_nama', 'created_at']);

            foreach ($logRows as $lr) {
                $logBatch[$lr->assignment_id][$lr->action_type] = [
                    'nama' => $lr->actor_nama,
                    'at'   => $lr->created_at ? Carbon::parse($lr->created_at)->format('d/m/Y H:i') : null,
                ];
            }
        }

        $kunciSpekDisembunyikan = array_merge($this->kunciAtributTerlindungi(), ['catatan', 'keterangan']);

        $data = $tasks->map(function ($task) use ($currentUser, $attributesBatch, $pindahBatch, $logBatch, $kunciSpekDisembunyikan, $latestTaskPerAset) {
            $attrs = $attributesBatch->get($task->aset_id, collect());

            $detectedJenis = null;
            foreach ($attrs as $attr) {
                $cleanAttrName = strtolower(trim($attr->attribute_name));
                if (in_array($cleanAttrName, ['jenis', 'kategori', 'jenis_alat', 'kategori_perangkat', 'device_type'], true)) {
                    if (!empty($attr->attribute_value) && trim($attr->attribute_value) !== '—') {
                        $detectedJenis = trim($attr->attribute_value);
                        break;
                    }
                }
            }

            if (!$detectedJenis && $task->aset && !empty($task->aset->getAttribute('jenis_alat'))) {
                $detectedJenis = trim((string)$task->aset->getAttribute('jenis_alat'));
            }

            $brand = $attrs->first(fn($a) => strtolower(trim($a->attribute_name)) === 'brand')?->attribute_value ?? '';
            $tipe  = $attrs->first(fn($a) => strtolower(trim($a->attribute_name)) === 'tipe')?->attribute_value ?? '';
            $namaBarang = trim($brand . ' ' . $tipe) ?: 'Unit Aset';

            $detailPindah = $pindahBatch->get($task->id);

            $spekText = $attrs
                ->filter(fn($a) => !in_array(strtolower(trim($a->attribute_name)), $kunciSpekDisembunyikan, true)
                    && trim((string) $a->attribute_value) !== '' && (string) $a->attribute_value !== '—')
                ->map(fn($a) => ucwords(str_replace('_', ' ', preg_replace('/^spec_/', '', $a->attribute_name))) . ': ' . $a->attribute_value)
                ->implode(' | ');

            $logTask = $logBatch[$task->id] ?? [];

            $noEdocRef = $detailPindah->no_edoc_referensi ?? '—';
            if ($noEdocRef === '—' && preg_match('/eDoc Ref:\s*([^\s\)]+)/', (string)$task->deskripsi, $m)) {
                $noEdocRef = $m[1];
            }

            $isLatest = isset($latestTaskPerAset[$task->aset_id]) && ((int)$latestTaskPerAset[$task->aset_id] === (int)$task->id);

            return [
                'id'                 => $task->id,
                'no_edoc_referensi'  => $noEdocRef,
                'status'             => $task->status,
                'progress_percent'   => 100,
                'spek_text'          => $spekText !== '' ? $spekText : 'Belum diinput',
                'input_by'           => $task->sender?->nama ?? $task->sender?->name ?? null,
                'input_at'           => $task->created_at ? Carbon::parse($task->created_at)->format('d/m/Y H:i') : null,
                'acc_by'             => $logTask['acc']['nama'] ?? ($task->sender?->nama ?? $task->sender?->name ?? null),
                'acc_at'             => $logTask['acc']['at']   ?? ($task->confirmed_at ? Carbon::parse($task->confirmed_at)->format('d/m/Y H:i') : null),
                'edit_by'            => $logTask['revisi']['nama'] ?? null,
                'edit_at'            => $logTask['revisi']['at']   ?? null,
                'deskripsi'          => $task->deskripsi,
                'catatan_supervisor' => $task->catatan_supervisor,
                'assigned_to'        => $task->assigned_to,
                'assigned_to_nama'   => $detailPindah->nama_penerima ?? '—',
                'current_user_id'    => $currentUser->id,
                'current_user_role'  => $currentUser->role,
                'is_latest'          => $isLatest,
                'aset' => [
                    'id'            => $task->aset?->id,
                    'no_aset'       => $task->aset?->no_aset ?? '—',
                    'no_sap'        => $task->aset?->no_sap ?? '—',
                    'nomor_garansi' => $task->aset?->nomor_garansi ?? '—',
                    'rfid_code'     => $task->aset?->rfid_code ?? null,
                    'nama'          => $namaBarang,
                    'kategori'      => $detectedJenis ?: '—',
                ],
                'detail_pindah' => $detailPindah ? [
                    'no_edoc_referensi'   => $detailPindah->no_edoc_referensi ?? '',
                    'nama_penerima'       => $detailPindah->nama_penerima ?? '—',
                    'departemen'          => $detailPindah->nama_dept_terbaru ?? $detailPindah->departemen ?? '—',
                    'sub_departemen'      => $detailPindah->sub_departemen ?? '',
                    'ruangan'             => $detailPindah->nama_ruangan_terbaru ?? ($detailPindah->ruangan ?? ''),
                    'lokasi_ruang'        => $detailPindah->nama_lokasi_terbaru ?? $detailPindah->lokasi_ruang ?? '—',
                    'keterangan_lapangan' => $detailPindah->keterangan_lapangan ?? '',
                    'url_foto_bukti'      => $detailPindah->url_foto_bukti ? asset('storage/' . $detailPindah->url_foto_bukti) : null,
                ] : null,
            ];
        });

        return response()->json([
            'draw'            => (int) $request->input('draw', 1),
            'recordsTotal'    => $totalAll,
            'recordsFiltered' => $totalFiltered,
            'data'            => $data->values(),
        ]);
    }

    // ────────────────────────────────────────────────────────
    // CREATE: TUGASKAN DISTRIBUSI
    // ────────────────────────────────────────────────────────

    public function tugaskanDistribusi(Request $request)
    {
        $this->cekHakAksesModul();

        $validator = Validator::make($request->all(), [
            'aset_id'               => 'required|exists:aset,id',
            'no_edoc_referensi'     => 'nullable|string|max:255',
            'direct_nama_penerima'  => 'required|string|max:255',
            'direct_lokasi'         => 'required|string|max:255',
            'direct_departemen'     => 'required|string|max:255',
            'direct_sub_departemen' => 'nullable|string|max:255',
            'direct_ruangan'        => 'nullable|string|max:255',
            'deskripsi'             => 'nullable|string',
            'direct_keterangan'     => 'nullable|string',
            'direct_foto_bukti'     => 'nullable|image|mimes:jpg,jpeg,png,webp|max:20480',
        ], [
            'aset_id.required'                => 'Silakan pilih unit aset terlebih dahulu.',
            'aset_id.exists'                  => 'Unit aset yang dipilih tidak ditemukan.',
            'direct_nama_penerima.required'   => 'Nama Penerima wajib diisi.',
            'direct_departemen.required'      => 'Divisi tujuan wajib dipilih.',
            'direct_lokasi.required'          => 'Lokasi Kantor wajib dipilih.',
            'direct_foto_bukti.image'         => 'Foto bukti harus berupa gambar (jpg, jpeg, png, webp).',
            'direct_foto_bukti.mimes'         => 'Foto bukti harus berformat jpg, jpeg, png, atau webp.',
            'direct_foto_bukti.max'           => 'Ukuran foto bukti maksimal 20 MB.',
            'direct_foto_bukti.uploaded'      => 'Foto gagal diunggah. Ukuran file kemungkinan melebihi batas upload server.',
        ]);

        if ($validator->fails()) {
            return $this->responDistribusi($request, false, '⚠️ ' . $validator->errors()->first(), 422, true);
        }

        $pathFoto = null;

        try {
            DB::transaction(function () use ($request, &$pathFoto) {
                $asetCek = Aset::where('id', $request->aset_id)->lockForUpdate()->first();

                if (!$asetCek) {
                    throw new \RuntimeException('⚠️ Gagal! Unit aset tidak ditemukan.');
                }

                if ($asetCek->status !== 'ready' || !$asetCek->is_siap_distribusi) {
                    throw new \RuntimeException(
                        '⚠️ Gagal! Unit ini tidak berstatus ready / siap distribusi (status saat ini: '
                        . ($asetCek->status ?: '—') . '). Muat ulang halaman untuk memperbarui daftar unit.'
                    );
                }

                $sedangDipinjam = Assignment::where('aset_id', $asetCek->id)
                    ->where('jenis_tugas', 'peminjaman_laptop')
                    ->whereNotIn('status', ['ditolak_tahap_1', 'dikembalikan'])
                    ->exists();

                if ($sedangDipinjam) {
                    throw new \RuntimeException('⚠️ Gagal! Unit ini sedang dalam proses peminjaman aktif.');
                }

                if ($request->hasFile('direct_foto_bukti')) {
                    $pathFoto = $request->file('direct_foto_bukti')->store('dokumentasi_distribusi', 'public');
                }

                $penerimaStr = $this->bersihkanTeksMaster($request->direct_nama_penerima);
                $divisiStr   = $this->bersihkanTeksMaster($request->direct_departemen);
                $subDeptStr  = $this->bersihkanTeksMaster($request->input('direct_sub_departemen', ''));
                $lokasiStr   = $this->bersihkanTeksMaster($request->direct_lokasi);
                $ruanganStr  = $this->bersihkanTeksMaster($request->input('direct_ruangan', ''));

                $penambahanMaster = $this->syncMasterDistribusi(
                    '',
                    $divisiStr,
                    $subDeptStr,
                    $lokasiStr,
                    $ruanganStr
                );

                $masterDept  = MasterDepartemen::whereRaw('LOWER(TRIM(nama_departemen)) = ?', [strtolower($divisiStr)])->first();
                $masterLok   = MasterLokasi::whereRaw('LOWER(TRIM(nama_lokasi)) = ?', [strtolower($lokasiStr)])->first();
                $masterRuang = $ruanganStr !== ''
                    ? MasterRuangan::whereRaw('LOWER(TRIM(nama_ruangan)) = ?', [strtolower($ruanganStr)])->first()
                    : null;

                if (Schema::hasColumn('perpindahan_aset', 'direset_at')) {
                    $resetPayload = ['direset_at' => now()];
                    if (Schema::hasColumn('perpindahan_aset', 'direset_oleh')) {
                        $resetPayload['direset_oleh'] = Auth::id();
                    }
                    if (Schema::hasColumn('perpindahan_aset', 'keterangan_reset')) {
                        $resetPayload['keterangan_reset'] = 'Aset didistribusikan ulang via eDoc Ref: ' . ($request->no_edoc_referensi ?? '—');
                    }

                    DB::table('perpindahan_aset')
                        ->where('aset_id', $asetCek->id)
                        ->whereNull('direset_at')
                        ->update($resetPayload);
                }

                $asetCek->update([
                    'status'             => 'terdistribusi',
                    'is_siap_distribusi' => false,
                    'diaktifkan_at'      => null,
                    'diaktifkan_oleh'    => null,
                ]);

                $attrSinkron = [
                    'nama_pengguna'     => $penerimaStr,
                    'departemen'        => $divisiStr,
                    'sub_departemen'    => $subDeptStr,
                    'lokasi_ruang'      => $lokasiStr,
                    'ruangan'           => $ruanganStr,
                    'no_edoc_referensi' => trim((string)$request->input('no_edoc_referensi', '')),
                ];
                foreach ($attrSinkron as $k => $v) {
                    $this->setAtributAset($asetCek->id, $k, $v);
                }

                $refLabel = $request->filled('no_edoc_referensi') ? (' (eDoc Ref: ' . trim($request->no_edoc_referensi) . ')') : '';
                $deskripsiFinal = trim((string) $request->deskripsi)
                    ?: ('Distribusi unit' . $refLabel . ' kepada ' . $penerimaStr . ' (' . $divisiStr . ')');

                $assignment = Assignment::create([
                    'aset_id'            => $asetCek->id,
                    'assigned_by'        => Auth::id(),
                    'assigned_to'        => Auth::id(),
                    'jenis_tugas'        => 'distribusi_divisi',
                    'status'             => 'selesai_acc',
                    'deskripsi'          => $deskripsiFinal,
                    'progress_percent'   => 100,
                    'confirmed_at'       => now(),
                    'catatan_supervisor' => 'Distribusi selesai langsung' . ($request->filled('no_edoc_referensi') ? ' via eDoc Ref #' . trim($request->no_edoc_referensi) : ''),
                    'created_at'         => now(),
                ]);

                $insertPindah = [
                    'aset_id'              => $assignment->aset_id,
                    'assignment_id'        => $assignment->id,
                    'kurir_id'             => Auth::id(),
                    'master_lokasi_id'     => $masterLok?->id,
                    'master_departemen_id' => $masterDept?->id,
                    'no_edoc_referensi'    => $request->filled('no_edoc_referensi') ? trim($request->no_edoc_referensi) : null,
                    'nama_penerima'        => $penerimaStr,
                    'departemen'           => $divisiStr,
                    'sub_departemen'       => $subDeptStr !== '' ? $subDeptStr : null,
                    'lokasi_ruang'         => $lokasiStr,
                    'keterangan_lapangan'  => $request->direct_keterangan,
                    'url_foto_bukti'       => $pathFoto,
                    'created_at'           => now(),
                    'updated_at'           => now(),
                ];

                if (Schema::hasColumn('perpindahan_aset', 'master_ruangan_id')) {
                    $insertPindah['master_ruangan_id'] = $masterRuang?->id;
                }
                if (Schema::hasColumn('perpindahan_aset', 'ruangan')) {
                    $insertPindah['ruangan'] = $ruanganStr !== '' ? $ruanganStr : null;
                }

                DB::table('perpindahan_aset')->insert($insertPindah);

                if ($pathFoto) {
                    DokumentasiAset::create([
                        'aset_id'           => $assignment->aset_id,
                        'assignment_id'     => $assignment->id,
                        'created_by'        => Auth::id(),
                        'jenis_dokumentasi' => 'perpindahan',
                        'kondisi'           => 'aman',
                        'keterangan'        => 'Distribusi serah terima' . ($request->filled('no_edoc_referensi') ? ' eDoc Ref #' . trim($request->no_edoc_referensi) : ''),
                        'url_foto'          => $pathFoto,
                    ]);
                }

                $catatanLogRevisi = 'Distribusi langsung selesai' . ($request->filled('no_edoc_referensi') ? ' (eDoc Ref: ' . trim($request->no_edoc_referensi) . ')' : '') . '.';
                if (!empty($penambahanMaster)) {
                    $catatanLogRevisi .= ' | Master Terdaftar Baru: ' . implode(', ', $penambahanMaster);
                }

                $this->rekamLogRevisiDistribusi($assignment->id, 'acc', 100, $catatanLogRevisi);

                $this->rekamActivityLogDistribusi(
                    'created',
                    "Distribusi unit [{$asetCek->no_aset}] kepada {$penerimaStr} ({$divisiStr})",
                    $assignment->id,
                    [
                        'attributes' => [
                            'no_aset'        => $asetCek->no_aset,
                            'no_sap'         => $asetCek->no_sap ?? '—',
                            'hostname'       => $asetCek->hostname ?? '—',
                            'nama_penerima'  => $penerimaStr,
                            'divisi'         => $divisiStr,
                            'departemen'     => $subDeptStr !== '' ? $subDeptStr : '—',
                            'lokasi'         => $lokasiStr,
                            'ruangan'        => $ruanganStr !== '' ? $ruanganStr : '—',
                            'edoc_referensi' => $request->no_edoc_referensi ?? '—',
                            'status_unit'    => 'TERDISTRIBUSI',
                        ],
                        'auto_master' => $penambahanMaster,
                    ]
                );
            });
        } catch (\RuntimeException $e) {
            if ($pathFoto) Storage::disk('public')->delete($pathFoto);
            return $this->responDistribusi($request, false, $e->getMessage(), 422);
        } catch (\Throwable $e) {
            if ($pathFoto) Storage::disk('public')->delete($pathFoto);
            Log::error('tugaskanDistribusi gagal: ' . $e->getMessage());
            return $this->responDistribusi($request, false, 'Gagal memproses distribusi aset: ' . $e->getMessage(), 500);
        }

        return $this->responDistribusi($request, true, '⚡ Distribusi unit berhasil disimpan!');
    }

    // ────────────────────────────────────────────────────────
    // UPDATE: PERBARUI DATA DISTRIBUSI
    // ────────────────────────────────────────────────────────

    public function updateDistribusi(Request $request, $id)
    {
        $this->cekHakAksesModul();

        $task = Assignment::with(['aset'])
            ->where('jenis_tugas', 'distribusi_divisi')
            ->findOrFail($id);

        $asetId = (int) $task->aset_id;

    $validator = Validator::make($request->all(), [
            'edit_no_aset'           => ['required', 'string', 'max:100', Rule::unique('aset', 'no_aset')->ignore($asetId, 'id')],
            'edit_no_sap'            => ['required', 'string', 'max:100'], // Validasi unique dimatikan agar boleh double SAP
            'edit_hostname'          => ['nullable', 'string', 'max:100', Rule::unique('aset', 'hostname')->ignore($asetId, 'id')],
            'edit_nomor_dokumen'     => 'nullable|string|max:100',
            'edit_brand'             => 'nullable|string|max:100',
            'edit_tipe'              => 'nullable|string|max:100',
            'edit_serial_number'     => 'nullable|string|max:150',
            'edit_tahun_pembelian'   => 'nullable|string|max:20',
            'edit_kondisi'           => 'nullable|in:aman,dengan_catatan,baru,baik,rusak_ringan,rusak_berat',
            'edit_keterangan_aset'   => 'nullable|string|max:1000',
            'edit_spec'              => 'nullable|array',
            'edit_no_edoc_referensi' => 'nullable|string|max:255',
            'edit_nama_penerima'     => 'required|string|max:255',
            'edit_departemen'        => 'required|string|max:255',
            'edit_sub_departemen'    => 'nullable|string|max:255',
            'edit_ruangan'           => 'nullable|string|max:255',
            'edit_lokasi'            => 'required|string|max:255',
            'edit_deskripsi'         => 'nullable|string',
            'edit_keterangan'        => 'nullable|string',
            'edit_foto_bukti'        => 'nullable|image|mimes:jpg,jpeg,png,webp|max:20480',
        ], [
            'edit_no_aset.required'    => 'Nomor Accounting (No. Aset) wajib diisi!',
            'edit_no_aset.unique'      => 'Nomor Accounting sudah terdaftar pada aset lain!',
            'edit_no_sap.required'     => 'Nomor SAP wajib diisi!',
            'edit_hostname.unique'     => 'Hostname ini sudah dipakai pada aset lain!',
            'edit_foto_bukti.image'    => 'Foto bukti harus berupa gambar (jpg, jpeg, png, webp).',
            'edit_foto_bukti.max'      => 'Ukuran foto bukti maksimal 20 MB.',
            'edit_foto_bukti.uploaded' => 'Foto gagal diunggah. Ukuran file kemungkinan melebihi batas upload server.',
        ]);

        if ($validator->fails()) {
            return $this->responDistribusi($request, false, '⚠️ ' . $validator->errors()->first(), 422, true);
        }

        $kodeKategoriAset = $this->kodeKategoriAset($asetId, $task->aset);
        $kunciBukanSpek = array_merge($this->kunciAtributTerlindungi(), $this->kunciAtributIdentitas());
        $specMasterMap = collect($this->masterSpekKategori($kodeKategoriAset))
            ->reject(fn ($f) => in_array(strtolower($f['key']), $kunciBukanSpek, true))
            ->keyBy(fn ($f) => strtolower($f['key']))
            ->all();

        $pindah = DB::table('perpindahan_aset')->where('assignment_id', $task->id)->first();
        if (!$pindah) {
            return $this->responDistribusi($request, false, 'Data serah terima untuk distribusi ini tidak ditemukan, perubahan dibatalkan.', 404);
        }

        $idTerbaru = (int) Assignment::where('aset_id', $asetId)
            ->where('jenis_tugas', 'distribusi_divisi')
            ->max('id');
        $isTerbaru = ($idTerbaru === (int) $task->id);
        $namaUser  = $this->namaUser();

        try {
            DB::transaction(function () use ($request, $task, $pindah, $asetId, $specMasterMap, $isTerbaru, $namaUser, $kodeKategoriAset) {
                $brandClean   = $this->bersihkanTeksMaster($request->edit_brand);
                $penerimaStr  = $this->bersihkanTeksMaster($request->edit_nama_penerima);
                $divisiStr    = $this->bersihkanTeksMaster($request->edit_departemen);
                $subDeptStr   = $this->bersihkanTeksMaster($request->input('edit_sub_departemen', ''));
                $lokasiStr    = $this->bersihkanTeksMaster($request->edit_lokasi);
                $ruanganStr   = $this->bersihkanTeksMaster($request->input('edit_ruangan', ''));

                $penambahanMaster = $this->syncMasterDistribusi(
                    $brandClean,
                    $divisiStr,
                    $subDeptStr,
                    $lokasiStr,
                    $ruanganStr,
                    (array) $request->input('edit_spec', []),
                    $kodeKategoriAset,
                    $task->id
                );

                $masterDept  = MasterDepartemen::whereRaw('LOWER(TRIM(nama_departemen)) = ?', [strtolower($divisiStr)])->first();
                $masterLok   = MasterLokasi::whereRaw('LOWER(TRIM(nama_lokasi)) = ?', [strtolower($lokasiStr)])->first();
                $masterRuang = $ruanganStr !== ''
                    ? MasterRuangan::whereRaw('LOWER(TRIM(nama_ruangan)) = ?', [strtolower($ruanganStr)])->first()
                    : null;

                // ══════════ A. PERUBAHAN DATA ASET ══════════
                $perubahanAset = [];
                $asetLama = DB::table('aset')->where('id', $asetId)->first();
                $blank = fn($v) => ($v === null || trim((string) $v) === '') ? null : trim((string) $v);

                $kondisiInput = $this->normalisasiKondisiDistribusi($request->input('edit_kondisi'));

                $kolomAset = [
                    'no_aset'       => trim((string)$request->edit_no_aset),
                    'no_sap'        => trim((string)$request->edit_no_sap),
                    'hostname'      => $request->filled('edit_hostname') ? strtoupper(trim((string)$request->edit_hostname)) : null,
                    'nomor_dokumen' => $blank($request->edit_nomor_dokumen),
                ];
                if (!empty($kondisiInput)) {
                    foreach (['kondisi', 'status_kondisi'] as $kol) {
                        if (Schema::hasColumn('aset', $kol)) $kolomAset[$kol] = $kondisiInput;
                    }
                }
                if (Schema::hasColumn('aset', 'keterangan')) {
                    $kolomAset['keterangan'] = $blank($request->edit_keterangan_aset);
                }

                $labelKolom = [
                    'no_aset' => 'No Accounting', 'no_sap' => 'No SAP', 'hostname' => 'Hostname',
                    'nomor_dokumen' => 'Nomor PPA/Dokumen',
                    'kondisi' => 'Kondisi', 'status_kondisi' => 'Kondisi', 'keterangan' => 'Keterangan Aset',
                ];

                $updateAset = [];
                foreach ($kolomAset as $kol => $val) {
                    if (!Schema::hasColumn('aset', $kol)) continue;
                    $updateAset[$kol] = $val;
                    $lama = (string) ($asetLama->{$kol} ?? '');
                    if ($lama !== (string) ($val ?? '')) {
                        $lamaFmt = in_array($kol, ['kondisi', 'status_kondisi'], true)
                            ? ($this->normalisasiKondisiDistribusi($lama) === 'dengan_catatan' ? 'Dengan Catatan' : ($lama !== '' ? 'Aman' : '—'))
                            : ($lama !== '' ? $lama : '—');
                        $baruFmt = in_array($kol, ['kondisi', 'status_kondisi'], true)
                            ? ($val === 'dengan_catatan' ? 'Dengan Catatan' : 'Aman')
                            : ($val ?? '—');
                        $perubahanAset[$labelKolom[$kol] ?? $kol] = $lamaFmt . ' → ' . $baruFmt;
                    }
                }
                if (!empty($updateAset)) {
                    if (Schema::hasColumn('aset', 'updated_at')) $updateAset['updated_at'] = now();
                    DB::table('aset')->where('id', $asetId)->update($updateAset);
                }

                $attrLama = [];
                foreach (DB::table('asset_attributes')->where('aset_id', $asetId)->get() as $r) {
                    $attrLama[strtolower(trim($r->attribute_name))] = (string) $r->attribute_value;
                }

                $brandFinal = $brandClean;
                if ($brandFinal !== '') {
                    $brandFinal = MasterBrand::whereRaw('LOWER(TRIM(nama_brand)) = ?', [strtolower($brandFinal)])->value('nama_brand') ?? $brandFinal;
                }

                $atributIdentitas = [
                    'brand'           => ['Brand', $brandFinal],
                    'tipe'            => ['Tipe', $request->edit_tipe],
                    'serial_number'   => ['Serial Number', $request->edit_serial_number],
                    'tahun_pembelian' => ['Tahun Pembelian', $request->edit_tahun_pembelian],
                    'keterangan'      => ['Keterangan Aset', $request->edit_keterangan_aset],
                ];

                foreach ($atributIdentitas as $key => [$label, $nilaiBaru]) {
                    $lama = $attrLama[$key] ?? ($key === 'tahun_pembelian' ? ($attrLama['tahun_perolehan'] ?? '') : '');
                    $baru = trim((string) $nilaiBaru);
                    if ($lama !== $baru) {
                        $perubahanAset[$label] = ($lama !== '' ? $lama : '—') . ' → ' . ($baru !== '' ? $baru : '—');
                    }
                    $this->setAtributAset($asetId, $key, $baru);
                }
                $this->setAtributAset($asetId, 'tahun_perolehan', null);

                if (!empty($kondisiInput)) {
                    $adaKolomKondisi = Schema::hasColumn('aset', 'kondisi') || Schema::hasColumn('aset', 'status_kondisi');
                    foreach (['kondisi', 'status_kondisi'] as $ak) {
                        if (array_key_exists($ak, $attrLama) || (!$adaKolomKondisi && $ak === 'kondisi')) {
                            $this->setAtributAset($asetId, $ak, $kondisiInput);
                        }
                    }
                }

                foreach ((array) $request->input('edit_spec', []) as $key => $val) {
                    $k = strtolower(trim((string) $key));
                    if (!isset($specMasterMap[$k])) continue;

                    $field = $specMasterMap[$k];
                    $lama  = (string) ($attrLama[$k] ?? '');
                    $baru  = trim((string) $val);

                    if ($lama !== $baru) {
                        $perubahanAset['Spek ' . $field['label']] = ($lama !== '' ? $lama : '—') . ' → ' . ($baru !== '' ? $baru : '—');
                    }
                    $this->setAtributAset($asetId, $field['key'], $baru);
                }

                $dokUpdate = [];
                if (!empty($kondisiInput)) $dokUpdate['kondisi'] = $kondisiInput;
                if ($request->has('edit_keterangan_aset')) $dokUpdate['keterangan'] = $blank($request->edit_keterangan_aset);
                if (!empty($dokUpdate)) {
                    DokumentasiAset::where('aset_id', $asetId)
                        ->where('jenis_dokumentasi', 'input_aset')
                        ->update($dokUpdate);
                }

                // ══════════ B. DATA DISTRIBUSI & PENERIMA ══════════
                $pathFoto = $pindah->url_foto_bukti;
                if ($request->hasFile('edit_foto_bukti')) {
                    if ($pathFoto && Storage::disk('public')->exists($pathFoto)) {
                        Storage::disk('public')->delete($pathFoto);
                    }

                    $pathFoto = $request->file('edit_foto_bukti')->store('dokumentasi_distribusi', 'public');

                    DokumentasiAset::create([
                        'aset_id'           => $task->aset_id,
                        'assignment_id'     => $task->id,
                        'created_by'        => Auth::id(),
                        'jenis_dokumentasi' => 'perpindahan',
                        'kondisi'           => $kondisiInput ?: 'aman',
                        'keterangan'        => 'Update foto bukti serah terima (Koreksi Data)',
                        'url_foto'          => $pathFoto,
                    ]);
                    $perubahanAset['Foto bukti'] = 'diganti';
                }

                $refLabel = $request->filled('edit_no_edoc_referensi') ? (' (eDoc Ref: ' . trim($request->edit_no_edoc_referensi) . ')') : '';
                $deskripsiFinal = trim((string) $request->edit_deskripsi)
                    ?: ('Distribusi unit' . $refLabel . ' kepada ' . $penerimaStr . ' (' . $divisiStr . ')');

                $task->update([
                    'deskripsi'          => $deskripsiFinal,
                    'catatan_supervisor' => 'Data distribusi disesuaikan oleh ' . $namaUser,
                ]);

                $oldDiffSnapshot = [
                    'no_aset'       => (string) ($asetLama->no_aset ?? '—'),
                    'no_sap'        => (string) ($asetLama->no_sap ?? '—'),
                    'hostname'      => (string) ($asetLama->hostname ?? '—'),
                    'nama_penerima' => (string) ($pindah->nama_penerima ?? '—'),
                    'divisi'        => (string) ($pindah->departemen ?? '—'),
                    'departemen'    => (string) ($pindah->sub_departemen ?? '—'),
                    'lokasi'        => (string) ($pindah->lokasi_ruang ?? '—'),
                    'ruangan'       => (string) ($pindah->ruangan ?? '—'),
                    'edoc_ref'      => (string) ($pindah->no_edoc_referensi ?? '—'),
                ];

                $newDiffSnapshot = [
                    'no_aset'       => trim((string)$request->edit_no_aset),
                    'no_sap'        => trim((string)$request->edit_no_sap),
                    'hostname'      => $request->filled('edit_hostname') ? strtoupper(trim((string)$request->edit_hostname)) : '—',
                    'nama_penerima' => $penerimaStr,
                    'divisi'        => $divisiStr,
                    'departemen'    => $subDeptStr !== '' ? $subDeptStr : '—',
                    'lokasi'        => $lokasiStr,
                    'ruangan'       => $ruanganStr !== '' ? $ruanganStr : '—',
                    'edoc_ref'      => trim((string)$request->input('edit_no_edoc_referensi', '—')) ?: '—',
                ];

                if (trim((string)$pindah->nama_penerima) !== $penerimaStr) {
                    $perubahanAset['Nama Penerima'] = ($pindah->nama_penerima ?: '—') . ' → ' . $penerimaStr;
                }
                if (trim((string)$pindah->departemen) !== $divisiStr) {
                    $perubahanAset['Divisi'] = ($pindah->departemen ?: '—') . ' → ' . $divisiStr;
                }
                if (trim((string)($pindah->sub_departemen ?? '')) !== $subDeptStr) {
                    $perubahanAset['Departemen'] = ($pindah->sub_departemen ?: '—') . ' → ' . ($subDeptStr !== '' ? $subDeptStr : '—');
                }
                if (trim((string)$pindah->lokasi_ruang) !== $lokasiStr) {
                    $perubahanAset['Lokasi Kantor'] = ($pindah->lokasi_ruang ?: '—') . ' → ' . $lokasiStr;
                }
                if (trim((string)($pindah->ruangan ?? '')) !== $ruanganStr) {
                    $perubahanAset['Ruangan'] = ($pindah->ruangan ?: '—') . ' → ' . ($ruanganStr !== '' ? $ruanganStr : '—');
                }
                if (trim((string)($pindah->no_edoc_referensi ?? '')) !== trim((string)$request->input('edit_no_edoc_referensi', ''))) {
                    $perubahanAset['eDoc Ref'] = ($pindah->no_edoc_referensi ?: '—') . ' → ' . ($request->edit_no_edoc_referensi ?: '—');
                }

                $updatePindah = [
                    'master_lokasi_id'     => $masterLok?->id,
                    'master_departemen_id' => $masterDept?->id,
                    'no_edoc_referensi'    => $blank($request->edit_no_edoc_referensi),
                    'nama_penerima'        => $penerimaStr,
                    'departemen'           => $divisiStr,
                    'sub_departemen'       => $subDeptStr !== '' ? $subDeptStr : null,
                    'lokasi_ruang'         => $lokasiStr,
                    'keterangan_lapangan'  => $blank($request->edit_keterangan),
                    'url_foto_bukti'       => $pathFoto,
                    'updated_at'           => now(),
                ];

                if (Schema::hasColumn('perpindahan_aset', 'master_ruangan_id')) {
                    $updatePindah['master_ruangan_id'] = $masterRuang?->id;
                }
                if (Schema::hasColumn('perpindahan_aset', 'ruangan')) {
                    $updatePindah['ruangan'] = $ruanganStr !== '' ? $ruanganStr : null;
                }

                DB::table('perpindahan_aset')
                    ->where('assignment_id', $task->id)
                    ->update($updatePindah);

                if ($isTerbaru) {
                    $this->setAtributAset($asetId, 'nama_pengguna', $penerimaStr);
                    $this->setAtributAset($asetId, 'departemen', $divisiStr);
                    $this->setAtributAset($asetId, 'sub_departemen', $subDeptStr !== '' ? $subDeptStr : null);
                    $this->setAtributAset($asetId, 'lokasi_ruang', $lokasiStr);
                    $this->setAtributAset($asetId, 'ruangan', $ruanganStr !== '' ? $ruanganStr : null);
                    $this->setAtributAset($asetId, 'no_edoc_referensi', $blank($request->edit_no_edoc_referensi));
                }

                // ══════════ C. REKAM ACTIVITY LOG BERFORMAT DIFF ══════════
                $catatanPerubahan = 'Perubahan data distribusi oleh ' . $namaUser;
                if (!$isTerbaru) {
                    $catatanPerubahan .= ' [Koreksi riwayat lampau: data pemegang saat ini tidak diubah]';
                }

                if (!empty($perubahanAset)) {
                    $ringkas = [];
                    foreach ($perubahanAset as $label => $nilai) {
                        $ringkas[] = $label . ': ' . $nilai;
                    }
                    $catatanPerubahan .= ' | ' . implode('; ', $ringkas);
                } else {
                    $catatanPerubahan .= ' | Keterangan: Data disimpan tanpa perubahan nilai kolom';
                }

                if (!empty($penambahanMaster)) {
                    $catatanPerubahan .= ' | Master Terdaftar Baru: ' . implode(', ', $penambahanMaster);
                }

                $this->rekamLogRevisiDistribusi($task->id, 'revisi', 100, Str::limit($catatanPerubahan, 950, '…'));

                $this->rekamActivityLogDistribusi(
                    'updated',
                    "Perubahan data distribusi unit [{$task->aset?->no_aset}]",
                    $task->id,
                    [
                        'old'         => $oldDiffSnapshot,
                        'attributes'  => $newDiffSnapshot,
                        'auto_master' => $penambahanMaster,
                    ]
                );
            });
        } catch (\Throwable $e) {
            Log::error('updateDistribusi gagal: ' . $e->getMessage());
            return $this->responDistribusi($request, false, 'Gagal memperbarui data distribusi: ' . $e->getMessage(), 500);
        }

        $pesan = 'Data unit & distribusi berhasil diperbarui dan terekam di Activity Log!';
        if (!$isTerbaru) {
            $pesan .= ' (Koreksi baris riwayat: data pemegang aset saat ini tetap dipertahankan.)';
        }
        return $this->responDistribusi($request, true, $pesan);
    }

    // ────────────────────────────────────────────────────────
    // DELETE: BATALKAN / HAPUS DISTRIBUSI
    // ────────────────────────────────────────────────────────

    public function destroy($id)
    {
        $this->cekHakAksesModul();

        return DB::transaction(function () use ($id) {
            $task = Assignment::with('aset')
                ->where('jenis_tugas', 'distribusi_divisi')
                ->lockForUpdate()
                ->findOrFail($id);

            $aset = Aset::lockForUpdate()->find($task->aset_id);
            $pindah = DB::table('perpindahan_aset')->where('assignment_id', $task->id)->first();

            $penerima = $pindah?->nama_penerima ?? '—';
            $divisi   = $pindah?->departemen ?? '—';
            $noAset   = $aset?->no_aset ?? ('ID #' . $task->aset_id);

            $this->rekamActivityLogDistribusi(
                'deleted',
                "Pembatalan/penghapusan transaksi distribusi unit [{$noAset}] dari {$penerima} ({$divisi})",
                $task->id,
                [
                    'old' => [
                        'no_aset'       => $noAset,
                        'nama_penerima' => $penerima,
                        'divisi'        => $divisi,
                        'status'        => 'TERDISTRIBUSI',
                    ]
                ]
            );

            if ($aset) {
                $aset->update([
                    'status'             => 'ready',
                    'is_siap_distribusi' => true,
                ]);

                $this->setAtributAset($aset->id, 'nama_pengguna', null);
                $this->setAtributAset($aset->id, 'departemen', null);
                $this->setAtributAset($aset->id, 'sub_departemen', null);
                $this->setAtributAset($aset->id, 'lokasi_ruang', null);
                $this->setAtributAset($aset->id, 'ruangan', null);
                $this->setAtributAset($aset->id, 'no_edoc_referensi', null);
            }

            if ($pindah && !empty($pindah->url_foto_bukti) && Storage::disk('public')->exists($pindah->url_foto_bukti)) {
                Storage::disk('public')->delete($pindah->url_foto_bukti);
            }

            DB::table('perpindahan_aset')->where('assignment_id', $task->id)->delete();
            DB::table('assignment_revision_logs')->where('assignment_id', $task->id)->delete();
            $task->delete();

            return redirect()->back()->with('toast_success', "🗑️ Distribusi unit [{$noAset}] berhasil dibatalkan dan unit kembali Ready di Pool.");
        });
    }

    // ────────────────────────────────────────────────────────
    // TASK HISTORY
    // ────────────────────────────────────────────────────────

    public function getTaskHistory($id): JsonResponse
    {
        $this->cekHakAksesModul();

        try {
            $assignment = Assignment::with(['aset', 'aset.attributes', 'receiver', 'sender'])
                ->where('jenis_tugas', 'distribusi_divisi')
                ->findOrFail($id);
            $asetData   = null;

            if ($assignment->aset) {
                $allAttrs = $assignment->aset->attributes->mapWithKeys(function ($a) {
                    return [strtolower(trim($a->attribute_name)) => $a->attribute_value];
                });

                $jenisAlat = $this->kodeKategoriAset((int) $assignment->aset_id, $assignment->aset) ?: '—';

                $dokInput = DokumentasiAset::where('aset_id', $assignment->aset_id)
                    ->where('jenis_dokumentasi', 'input_aset')->orderBy('id')->first();

                $kondisiFix = $assignment->aset->kondisi
                    ?? $assignment->aset->status_kondisi
                    ?? $allAttrs->get('kondisi')
                    ?? $allAttrs->get('status_kondisi')
                    ?? $dokInput?->kondisi
                    ?? 'aman';

                $kondisiNorm = $this->normalisasiKondisiDistribusi($kondisiFix) ?? 'aman';

                $keteranganFix = $assignment->aset->keterangan
                    ?? $allAttrs->get('keterangan')
                    ?? $allAttrs->get('catatan')
                    ?? $dokInput?->keterangan
                    ?? '';

                $identitas = [
                    'Jenis Alat'      => $jenisAlat,
                    'No SAP'          => $assignment->aset->no_sap        ?? '—',
                    'No Aset'         => $assignment->aset->no_aset       ?? '—',
                    'Nomor Garansi'   => $assignment->aset->nomor_garansi ?? '—',
                    'RFID / QR Code'  => $assignment->aset->rfid_code     ?? 'Belum Terbit',
                    'Brand'           => $allAttrs->get('brand',            '—'),
                    'Tipe'            => $allAttrs->get('tipe',             '—'),
                    'Kondisi'         => $kondisiNorm === 'dengan_catatan' ? 'Dengan Catatan' : 'Aman',
                    'Tahun Pembelian' => $allAttrs->get('tahun_pembelian',  $allAttrs->get('tahun_perolehan', '—')),
                    'Serial Number'   => $allAttrs->get('serial_number',    '—'),
                    'IMEI'            => $allAttrs->get('imei',             '—'),
                ];

                $identitasKeys = ['jenis', 'brand', 'tipe', 'kondisi', 'status_kondisi', 'tahun_pembelian', 'tahun_perolehan', 'serial_number', 'imei', 'keterangan', 'catatan'];

                $spesifikasi = $allAttrs
                    ->reject(fn($v, $k) => in_array($k, $identitasKeys, true) || $v === null || trim((string)$v) === '' || (string)$v === '—')
                    ->toArray();

                $kunciKhusus = array_merge($this->kunciAtributTerlindungi(), $this->kunciAtributIdentitas());

                $specFields = collect($this->masterSpekKategori($jenisAlat))
                    ->reject(fn ($f) => in_array(strtolower($f['key']), $kunciKhusus, true))
                    ->map(function ($f) use ($allAttrs) {
                        $v = (string) $allAttrs->get(strtolower($f['key']), '');
                        $f['value'] = ($v === '—') ? '' : $v;
                        return $f;
                    })
                    ->values()
                    ->all();

                $katMaster    = MasterAssetCategory::whereRaw('LOWER(TRIM(kode)) = ?', [strtolower(trim($jenisAlat))])->first();
                $kategoriNama = $katMaster?->nama_tampil ?? $katMaster?->nama_kategori ?? $katMaster?->nama ?? $katMaster?->name ?? null;

                $editData = [
                    'no_aset'         => $assignment->aset->no_aset ?? '',
                    'no_sap'          => $assignment->aset->no_sap ?? '',
                    'hostname'        => $assignment->aset->hostname ?? '',
                    'nomor_dokumen'   => $assignment->aset->nomor_dokumen ?? '',
                    'rfid_code'       => $assignment->aset->rfid_code ?? '',
                    'brand'           => $allAttrs->get('brand', ''),
                    'tipe'            => $allAttrs->get('tipe', ''),
                    'serial_number'   => $allAttrs->get('serial_number', ''),
                    'tahun_pembelian' => $allAttrs->get('tahun_pembelian', $allAttrs->get('tahun_perolehan', '')),
                    'kondisi'         => $kondisiNorm,
                    'keterangan'      => $keteranganFix,
                    'spec_fields'     => $specFields,
                    'kategori_nama'   => $kategoriNama,
                ];

                $asetData = [
                    'jenis'         => $jenisAlat,
                    'edit'          => $editData,
                    'no_sap'        => $assignment->aset->no_sap ?? '—',
                    'no_aset'       => $assignment->aset->no_aset ?? '—',
                    'nomor_garansi' => $assignment->aset->nomor_garansi ?? '—',
                    'rfid_code'     => $assignment->aset->rfid_code ?? null,
                    'brand'         => $allAttrs->get('brand', '—'),
                    'tipe'          => $allAttrs->get('tipe', '—'),
                    'identitas'     => $identitas,
                    'spesifikasi'   => $spesifikasi,
                    'keterangan'    => $keteranganFix ?: 'AMAN',
                ];
            }

            $perpindahanAset = DB::table('perpindahan_aset')->where('assignment_id', $assignment->id)->first();

            $pembuatAwal = $assignment->sender?->nama ?? $assignment->sender?->name ?? 'Officer / Admin';
            $refDocText  = ($perpindahanAset && $perpindahanAset->no_edoc_referensi)
                ? ' (eDoc Ref: ' . $perpindahanAset->no_edoc_referensi . ')'
                : '';

            $rawTimeline = [];

            $rawTimeline[] = [
                'timestamp'       => Carbon::parse($assignment->created_at)->timestamp,
                'status_activity' => 'INPUT DISTRIBUSI UNIT',
                'color'           => '#1c84c6',
                'formatted_time'  => date('d M Y H:i', strtotime($assignment->created_at)),
                'actor_name'      => $pembuatAwal,
                'notes'           => 'Pencatatan distribusi diterbitkan' . $refDocText . '. Keperluan: ' . ($assignment->deskripsi ?: 'Operasional divisi'),
            ];

            if ($perpindahanAset) {
                $subDept = $perpindahanAset->sub_departemen ? ' - ' . $perpindahanAset->sub_departemen : '';
                $ruangText = (!empty($perpindahanAset->ruangan)) ? ' [Ruang: ' . $perpindahanAset->ruangan . ']' : '';
                $rawTimeline[] = [
                    'timestamp'       => Carbon::parse($perpindahanAset->created_at)->timestamp,
                    'status_activity' => 'SERAH TERIMA UNIT KE DIVISI',
                    'color'           => '#1ab394',
                    'formatted_time'  => date('d M Y H:i', strtotime($perpindahanAset->created_at)),
                    'actor_name'      => $pembuatAwal,
                    'notes'           => 'Alokasi ke penerima: ' . $perpindahanAset->nama_penerima . ' [' . $perpindahanAset->departemen . $subDept . ']' . $ruangText . ' di lokasi: ' . $perpindahanAset->lokasi_ruang,
                ];
            }

            $waktuSelesai = $assignment->confirmed_at ?? $assignment->updated_at ?? $assignment->created_at;
            $rawTimeline[] = [
                'timestamp'       => Carbon::parse($waktuSelesai)->timestamp,
                'status_activity' => 'DISTRIBUSI TUNTAS (SELESAI ACC)',
                'color'           => '#1ab394',
                'formatted_time'  => date('d M Y H:i', strtotime($waktuSelesai)),
                'actor_name'      => 'Sistem / ' . $pembuatAwal,
                'notes'           => 'Status distribusi sah 100%. Unit berstatus terdistribusi.',
            ];

            $logsRevisi = DB::table('assignment_revision_logs')
                ->where('assignment_id', $assignment->id)
                ->where('action_type', 'revisi')
                ->get();

            foreach ($logsRevisi as $rev) {
                $rawTimeline[] = [
                    'timestamp'       => Carbon::parse($rev->created_at)->timestamp,
                    'status_activity' => 'DATA DISTRIBUSI DIEDIT / DIREVISI',
                    'color'           => '#f8ac59',
                    'formatted_time'  => date('d M Y H:i', strtotime($rev->created_at)),
                    'actor_name'      => $rev->actor_nama ?? 'Petugas',
                    'notes'           => $rev->catatan ?? 'Perubahan data identitas penerima, ruangan, atau lokasi unit.',
                ];
            }

            usort($rawTimeline, fn($a, $b) => $a['timestamp'] <=> $b['timestamp']);

            $logs = array_map(function ($item) {
                unset($item['timestamp']);
                return $item;
            }, $rawTimeline);

            return response()->json([
                'aset'            => $asetData,
                'perpindahan'     => $perpindahanAset,
                'logs'            => $logs,
                'progress_persen' => 100,
                'status'          => 'selesai_acc',
            ]);
        } catch (\Throwable $e) {
            Log::error('getTaskHistory Error: ' . $e->getMessage());
            return response()->json([
                'error'   => true,
                'message' => 'Gagal memuat histori: ' . $e->getMessage(),
            ], 500);
        }
    }
}