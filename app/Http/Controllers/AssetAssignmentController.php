<?php

namespace App\Http\Controllers;

use App\Jobs\SendWhatsAppJob;
use App\Models\Aset;
use App\Models\Assignment;
use App\Models\DokumentasiAset;
use App\Models\MasterAssetCategory;
use App\Models\MasterBrand;
use App\Models\MasterDepartemen;
use App\Models\MasterLokasi;
use App\Models\MasterPtPemilik;
use App\Models\MasterRuangan;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class AssetAssignmentController extends Controller
{
    // ────────────────────────────────────────────────────────
    // PRIVATE HELPERS
    // ────────────────────────────────────────────────────────

    private function kirimWa(string $nomorTarget, string $pesan): void
    {
        $nomor = preg_replace('/[^0-9]/', '', $nomorTarget);
        if ($nomor === '') {
            Log::warning('[WA Gateway] Nomor target kosong.');
            return;
        }

        try {
            app(\App\Services\LocalAlertService::class)->recordFromWhatsApp((string) $nomor, (string) $pesan);
        } catch (\Throwable $e) {
            \Log::error('[LocalAlert] Gagal mencatat notifikasi in-app: ' . $e->getMessage());
        }

        try {
            SendWhatsAppJob::dispatch($nomor, $pesan)->afterCommit();
        } catch (\Throwable $e) {
            Log::error('[WA Gateway] Dispatch gagal: ' . $e->getMessage());
        }
    }

    private function rekamActivityLog(string $event, string $description, ?int $subjectId, array $properties = []): void
    {
        if (Schema::hasTable('activity_log')) {
            DB::table('activity_log')->insert([
                'log_name' => 'assignment',
                'description' => $description,
                'subject_type' => 'App\\Models\\Assignment',
                'subject_id' => $subjectId,
                'causer_type' => 'App\\Models\\User',
                'causer_id' => Auth::id(),
                'properties' => json_encode($properties, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                'event' => $event,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    private function tglBeliRaw($tgl): string
    {
        if (empty($tgl) || !strtotime((string) $tgl)) {
            return '';
        }
        try {
            return Carbon::parse($tgl)->format('Y-m-d');
        } catch (\Throwable $e) {
            return '';
        }
    }

    private function tglBeliFmt($tgl, $tahun): string
    {
        $raw = $this->tglBeliRaw($tgl);
        if ($raw !== '') {
            return Carbon::parse($raw)->format('d/m/Y');
        }
        return is_numeric($tahun) ? (string) $tahun : '—';
    }

    private function getMasterSpekPerKategori(): array
    {
        return MasterAssetCategory::where('is_active', true)
            ->with(['specFields.options'])
            ->orderBy('kode')
            ->get()
            ->mapWithKeys(fn($kat) => [
                $kat->kode => $kat->specFields->map(fn($f) => [
                    'field_key' => $f->field_key,
                    'label' => $f->label,
                    'input_type' => $f->input_type,
                    'placeholder' => $f->placeholder,
                    'is_required' => (bool) $f->is_required,
                    'is_optional' => (bool) $f->is_optional,
                    'options' => $f->options ? $f->options->pluck('value')->toArray() : [],
                ])->values()->toArray()
            ])
            ->toArray();
    }

    private function mapSpekLabel(string $rawKey): string
    {
        if (Schema::hasTable('master_spec_fields')) {
            $fromMaster = DB::table('master_spec_fields')
                ->where('field_key', $rawKey)
                ->value('label');

            if ($fromMaster) {
                return $fromMaster;
            }
        }

        $labels = [
            'spec_processor' => 'Tipe Processor',
            'spec_ram' => 'Kapasitas RAM',
            'spec_storage' => 'Kapasitas Penyimpanan',
            'spec_vga' => 'Model Kartu Grafis / VGA',
            'spec_ukuran_layar' => 'Ukuran Layar',
            'spec_sistem_operasi' => 'Sistem Operasi',
            'spec_psu' => 'Kapasitas Power Supply (PSU)',
            'spec_resolusi' => 'Resolusi Layar',
            'spec_refresh_rate' => 'Refresh Rate Layar',
            'spec_jenis_panel' => 'Jenis Panel Layar',
            'spec_port' => 'Ketersediaan Port Input',
            'serial_number' => 'Serial Number Pabrik',
            'ip_address' => 'IP Address Perangkat',
            'mac_address' => 'Mac Address',
            'jumlah_port_lan' => 'Jumlah Port LAN (Ethernet)',
            'jumlah_port_sfp' => 'Jumlah Port SFP / SFP+',
            'versi_routeros' => 'Versi RouterOS',
            'jenis_printer' => 'Jenis Printer',
            'warna_monokrom' => 'Warna Cetak Output',
            'konektivitas' => 'Konektivitas Interface',
            'jumlah_port' => 'Jumlah Port Switch',
            'kecepatan_port' => 'Kecepatan Transfer Port',
            'managed_unmanaged' => 'Jenis Management Switch',
            'poe' => 'Dukungan Fitur PoE',
            'jenis' => 'Kategori Perangkat',
            'brand' => 'Brand',
            'tipe' => 'Tipe / Model',
            'nomor_ppa' => 'Nomor Dokumen PPA',
            'nama_pengguna' => 'Nama Pemegang',
            'departemen' => 'Divisi',
            'sub_departemen' => 'Departemen',
            'lokasi_ruang' => 'Lokasi Penempatan',
            'ruangan' => 'Ruangan Kerja',
            'no_edoc_referensi' => 'No Edoc Referensi',
            'tanggal_pembelian' => 'Tanggal Pembelian',
            'tahun_pembelian' => 'Tahun Pembelian',
        ];

        return $labels[$rawKey] ?? ucwords(str_replace('_', ' ', $rawKey));
    }

    private function susunDiffPerubahan(array $dataLama, array $dataBaru, array $labelMap): array
    {
        $ringkas = [];
        foreach ($dataBaru as $key => $nilaiBaru) {
            $lama = trim((string) ($dataLama[$key] ?? ''));
            $baru = trim((string) ($nilaiBaru ?? ''));

            if ($lama !== $baru && ($lama !== '' || $baru !== '')) {
                $label = $labelMap[$key] ?? ucwords(str_replace('_', ' ', $key));
                $ringkas[] = $label . ': ' . ($lama !== '' ? $lama : '—') . ' → ' . ($baru !== '' ? $baru : '—');
            }
        }
        return $ringkas;
    }

    private function normalisasiKondisi(?string $kondisi): ?string
    {
        if ($kondisi === null || trim($kondisi) === '') {
            return null;
        }

        return match (strtolower(trim($kondisi))) {
            'baru', 'baik', 'aman' => 'aman',
            'rusak_ringan', 'rusak_berat', 'dengan_catatan' => 'dengan_catatan',
            default => 'dengan_catatan',
        };
    }

    private function bersihkanTeksMaster(?string $text): string
    {
        if ($text === null) {
            return '';
        }
        $clean = preg_replace('/\s+/', ' ', trim($text));
        return ($clean === '-' || $clean === '—') ? '' : $clean;
    }

    private function syncNilaiKeTabelMaster(string $jenis, string $brand, string $divisi, string $subDept, string $lokasi, string $ruangan, array $extraAttrs = [], ?int $assignmentId = null): array
    {
        $penambahanMaster = [];

        $bClean = $this->bersihkanTeksMaster($brand);
        if (Schema::hasTable('master_brand') && $bClean !== '') {
            $existBrand = DB::table('master_brand')
                ->whereRaw('LOWER(TRIM(nama_brand)) = ?', [strtolower($bClean)])
                ->lockForUpdate()
                ->first();

            if (!$existBrand) {
                $ins = [
                    'nama_brand' => $bClean,
                    'is_active' => true,
                    'created_at' => now(),
                    'updated_at' => now(),
                ];
                if (Schema::hasColumn('master_brand', 'kode_brand')) {
                    $ins['kode_brand'] = strtoupper(substr(preg_replace('/[^A-Za-z0-9]/', '', $bClean), 0, 5)) ?: 'BRD';
                }

                $brandId = DB::table('master_brand')->insertGetId($ins);

                $penambahanMaster[] = "Brand Baru: {$bClean}";
                $this->rekamActivityLog('created', "Penambahan Master Brand baru [{$bClean}]", $assignmentId, [
                    'master' => 'master_brand',
                    'id' => $brandId,
                    'nama' => $bClean,
                ]);
            }
        }

        $kategoriId = null;
        $jClean = $this->bersihkanTeksMaster($jenis);
        if (Schema::hasTable('master_asset_categories') && $jClean !== '') {
            $catRecord = DB::table('master_asset_categories')
                ->where(function ($q) use ($jClean) {
                    $q->whereRaw('LOWER(TRIM(kode)) = ?', [strtolower($jClean)]);
                    if (Schema::hasColumn('master_asset_categories', 'nama_tampil')) {
                        $q->orWhereRaw('LOWER(TRIM(nama_tampil)) = ?', [strtolower($jClean)]);
                    }
                })
                ->lockForUpdate()
                ->first();

            if (!$catRecord) {
                $namaLabel = ucwords(str_replace('_', ' ', $jClean));
                $ins = [
                    'kode' => $jClean,
                    'is_active' => true,
                    'created_at' => now(),
                    'updated_at' => now(),
                ];

                if (Schema::hasColumn('master_asset_categories', 'nama_tampil')) {
                    $ins['nama_tampil'] = $namaLabel;
                }
                if (Schema::hasColumn('master_asset_categories', 'nama')) {
                    $ins['nama'] = $namaLabel;
                }

                $kategoriId = DB::table('master_asset_categories')->insertGetId($ins);

                $penambahanMaster[] = "Kategori Baru: {$jClean}";
                $this->rekamActivityLog('created', "Penambahan Master Kategori baru [{$jClean}]", $assignmentId, [
                    'master' => 'master_asset_categories',
                    'id' => $kategoriId,
                    'kode' => $jClean,
                    'nama_tampil' => $namaLabel,
                ]);
            } else {
                $kategoriId = $catRecord->id;
            }
        }

        $parentDeptId = null;
        $dClean = $this->bersihkanTeksMaster($divisi);
        if (Schema::hasTable('master_departemen') && $dClean !== '') {
            $dRecord = DB::table('master_departemen')
                ->whereRaw('LOWER(TRIM(nama_departemen)) = ?', [strtolower($dClean)])
                ->lockForUpdate()
                ->first();

            if (!$dRecord) {
                $ins = [
                    'nama_departemen' => $dClean,
                    'is_active' => true,
                    'created_at' => now(),
                    'updated_at' => now(),
                ];
                if (Schema::hasColumn('master_departemen', 'kode_departemen')) {
                    $ins['kode_departemen'] = strtoupper(substr(preg_replace('/[^A-Za-z0-9]/', '', $dClean), 0, 5)) ?: 'DIV';
                }

                $parentDeptId = DB::table('master_departemen')->insertGetId($ins);

                $penambahanMaster[] = "Divisi Baru: {$dClean}";
                $this->rekamActivityLog('created', "Penambahan Master Divisi baru [{$dClean}]", $assignmentId, [
                    'master' => 'master_departemen',
                    'id' => $parentDeptId,
                    'nama' => $dClean,
                ]);
            } else {
                $parentDeptId = $dRecord->id;
            }
        }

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
                    'is_active' => true,
                    'created_at' => now(),
                    'updated_at' => now(),
                ];

                if ($parentDeptId) {
                    if (Schema::hasColumn('master_sub_departemen', 'departemen_id')) {
                        $ins['departemen_id'] = $parentDeptId;
                    } elseif (Schema::hasColumn('master_sub_departemen', 'master_departemen_id')) {
                        $ins['master_departemen_id'] = $parentDeptId;
                    }
                } else {
                    $fallbackDeptId = DB::table('master_departemen')->value('id');
                    if ($fallbackDeptId) {
                        if (Schema::hasColumn('master_sub_departemen', 'departemen_id')) {
                            $ins['departemen_id'] = $fallbackDeptId;
                        } elseif (Schema::hasColumn('master_sub_departemen', 'master_departemen_id')) {
                            $ins['master_departemen_id'] = $fallbackDeptId;
                        }
                    }
                }

                $subId = DB::table('master_sub_departemen')->insertGetId($ins);

                $penambahanMaster[] = "Departemen Baru: {$sdClean} (dibawah {$dClean})";
                $this->rekamActivityLog('created', "Penambahan Sub-Departemen baru [{$sdClean}] di bawah Divisi [{$dClean}]", $assignmentId, [
                    'master' => 'master_sub_departemen',
                    'id' => $subId,
                    'nama' => $sdClean,
                    'departemen_id' => $parentDeptId,
                ]);
            }
        }

        $lClean = $this->bersihkanTeksMaster($lokasi);
        if (Schema::hasTable('master_lokasi') && $lClean !== '') {
            $existLok = DB::table('master_lokasi')
                ->whereRaw('LOWER(TRIM(nama_lokasi)) = ?', [strtolower($lClean)])
                ->lockForUpdate()
                ->first();

            if (!$existLok) {
                $ins = [
                    'nama_lokasi' => $lClean,
                    'is_active' => true,
                    'created_at' => now(),
                    'updated_at' => now(),
                ];
                if (Schema::hasColumn('master_lokasi', 'kode_lokasi')) {
                    $ins['kode_lokasi'] = strtoupper(substr(preg_replace('/[^A-Za-z0-9]/', '', $lClean), 0, 5)) ?: 'LOK';
                }

                $lokId = DB::table('master_lokasi')->insertGetId($ins);

                $penambahanMaster[] = "Lokasi Gedung Baru: {$lClean}";
                $this->rekamActivityLog('created', "Penambahan Master Lokasi baru [{$lClean}]", $assignmentId, [
                    'master' => 'master_lokasi',
                    'id' => $lokId,
                    'nama' => $lClean,
                ]);
            }
        }

        $rClean = $this->bersihkanTeksMaster($ruangan);
        if (Schema::hasTable('master_ruangan') && $rClean !== '') {
            $existRuang = DB::table('master_ruangan')
                ->whereRaw('LOWER(TRIM(nama_ruangan)) = ?', [strtolower($rClean)])
                ->lockForUpdate()
                ->first();

            if (!$existRuang) {
                $ins = [
                    'nama_ruangan' => $rClean,
                    'is_active' => true,
                    'created_at' => now(),
                    'updated_at' => now(),
                ];
                if (Schema::hasColumn('master_ruangan', 'kode_ruangan')) {
                    $ins['kode_ruangan'] = strtoupper(substr(preg_replace('/[^A-Za-z0-9]/', '', $rClean), 0, 5)) ?: 'RNG';
                }

                $ruangId = DB::table('master_ruangan')->insertGetId($ins);

                $penambahanMaster[] = "Ruangan Baru: {$rClean}";
                $this->rekamActivityLog('created', "Penambahan Master Ruangan baru [{$rClean}]", $assignmentId, [
                    'master' => 'master_ruangan',
                    'id' => $ruangId,
                    'nama' => $rClean,
                ]);
            }
        }

        $optionTable = Schema::hasTable('master_spec_field_options')
            ? 'master_spec_field_options'
            : (Schema::hasTable('master_spec_fields_options') ? 'master_spec_fields_options' : null);

        if (Schema::hasTable('master_spec_fields') && !empty($extraAttrs)) {
            $skipGeneral = [
                '_token',
                '_method',
                'no_aset',
                'no_sap',
                'hostname',
                'nomor_garansi',
                'nomor_dokumen',
                'pt_pemilik_id',
                'kode_qr',
                'jenis',
                'jenis_custom',
                'status_kondisi',
                'keterangan_dokumentasi',
                'foto_dokumentasi',
                'checked_points',
                'checkpoints',
                'new_checkpoints',
                'aksi',
                'assignment_id',
                'penerima_nama',
                'penerima_departemen',
                'penerima_sub_departemen',
                'penerima_lokasi',
                'penerima_ruangan',
                'nomor_ppa',
                'no_edoc_referensi',
                'tanggal_pembelian',
                'tahun_pembelian',
                'brand',
                'tipe',
            ];

            $processedKeys = [];

            foreach ($extraAttrs as $attrKey => $attrVal) {
                $keyClean = trim((string) $attrKey);
                if ($keyClean === '' || in_array($keyClean, $skipGeneral, true) || str_ends_with($keyClean, '_manual')) {
                    continue;
                }
                if ($attrVal === null || is_array($attrVal)) {
                    continue;
                }

                $valClean = $this->bersihkanTeksMaster((string) $attrVal);
                if ($valClean === '') {
                    continue;
                }

                $dedupSign = strtolower($keyClean) . '::' . strtolower($valClean);
                if (isset($processedKeys[$dedupSign])) {
                    continue;
                }
                $processedKeys[$dedupSign] = true;

                $fieldQuery = DB::table('master_spec_fields')
                    ->whereRaw('LOWER(TRIM(field_key)) = ?', [strtolower($keyClean)]);

                if ($kategoriId) {
                    $fieldQuery->where('category_id', $kategoriId);
                }

                $field = $fieldQuery->lockForUpdate()->first();

                if (!$field) {
                    $field = DB::table('master_spec_fields')
                        ->whereRaw('LOWER(TRIM(field_key)) = ?', [strtolower($keyClean)])
                        ->lockForUpdate()
                        ->first();
                }

                if (!$field && $kategoriId) {
                    $fieldIdToSync = DB::table('master_spec_fields')->insertGetId([
                        'category_id' => $kategoriId,
                        'field_key' => $keyClean,
                        'label' => $this->mapSpekLabel($keyClean),
                        'input_type' => 'select',
                        'is_required' => false,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);

                    $penambahanMaster[] = "Field Spesifikasi Baru: {$keyClean}";
                    $this->rekamActivityLog('created', "Penambahan Master Field Spesifikasi [{$keyClean}]", $assignmentId, [
                        'master' => 'master_spec_fields',
                        'field_key' => $keyClean,
                    ]);
                } else {
                    $fieldIdToSync = $field?->id;
                }

                if ($fieldIdToSync && $optionTable) {
                    $fkCol = Schema::hasColumn($optionTable, 'spec_field_id')
                        ? 'spec_field_id'
                        : 'master_spec_field_id';

                    $existOpt = DB::table($optionTable)
                        ->where($fkCol, $fieldIdToSync)
                        ->whereRaw('LOWER(TRIM(value)) = ?', [strtolower($valClean)])
                        ->lockForUpdate()
                        ->exists();

                    if (!$existOpt) {
                        DB::table($optionTable)->insert([
                            $fkCol => $fieldIdToSync,
                            'value' => $valClean,
                            'created_at' => now(),
                            'updated_at' => now(),
                        ]);

                        $penambahanMaster[] = "Opsi Baru ({$keyClean}): {$valClean}";
                        $this->rekamActivityLog('created', "Penambahan Opsi Spesifikasi baru [{$valClean}] untuk field [{$keyClean}]", $assignmentId, [
                            'master' => $optionTable,
                            'field_id' => $fieldIdToSync,
                            'value' => $valClean,
                        ]);
                    }
                }
            }
        }

        return $penambahanMaster;
    }

    private function simpanAtributAset(int $asetId, Request $request, string $jenisFinal): void
    {
        DB::table('asset_attributes')->where('aset_id', $asetId)->delete();

        DB::table('asset_attributes')->insert([
            'aset_id' => $asetId,
            'attribute_name' => 'jenis',
            'attribute_value' => $jenisFinal,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $skipKeys = [
            '_token',
            '_method',
            'no_aset',
            'no_sap',
            'hostname',
            'nomor_garansi',
            'nomor_dokumen',
            'pt_pemilik_id',
            'kode_qr',
            'jenis',
            'jenis_custom',
            'status_kondisi',
            'keterangan_dokumentasi',
            'foto_dokumentasi',
            'checked_points',
            'checkpoints',
            'new_checkpoints',
            'aksi',
            'assignment_id',
            'penerima_nama',
            'penerima_departemen',
            'penerima_sub_departemen',
            'penerima_lokasi',
            'penerima_ruangan',
            'nomor_ppa',
            'no_edoc_referensi',
            'penerima_departemen_manual',
            'penerima_sub_departemen_manual',
            'penerima_lokasi_manual',
            'penerima_ruangan_manual',
            'jenis_manual',
            'brand_manual'
        ];

        foreach ($request->except($skipKeys) as $key => $value) {
            if ($value === null || $value === '' || $value === '-' || is_array($value) || str_ends_with($key, '_manual')) {
                continue;
            }

            DB::table('asset_attributes')->insert([
                'aset_id' => $asetId,
                'attribute_name' => $key,
                'attribute_value' => (string) $value,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        if ($request->filled('tanggal_pembelian')) {
            DB::table('asset_attributes')->insert([
                'aset_id' => $asetId,
                'attribute_name' => 'tahun_pembelian',
                'attribute_value' => substr($request->tanggal_pembelian, 0, 4),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        $alokasiPenerima = [
            'nama_pengguna' => $request->penerima_nama,
            'departemen' => $request->penerima_departemen,
            'sub_departemen' => $request->penerima_sub_departemen,
            'lokasi_ruang' => $request->penerima_lokasi,
            'ruangan' => $request->penerima_ruangan,
            'nomor_ppa' => $request->nomor_ppa,
            'no_edoc_referensi' => $request->nomor_ppa ?? $request->no_edoc_referensi,
        ];

        foreach ($alokasiPenerima as $k => $v) {
            if (!empty($v)) {
                DB::table('asset_attributes')->insert([
                    'aset_id' => $asetId,
                    'attribute_name' => $k,
                    'attribute_value' => (string) $v,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }

        if ($request->filled('keterangan_dokumentasi')) {
            DB::table('asset_attributes')->insert([
                'aset_id' => $asetId,
                'attribute_name' => 'keterangan',
                'attribute_value' => $request->keterangan_dokumentasi,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    private function simpanFotoAset(int $asetId, int $assignmentId, Request $request): void
    {
        if (!$request->hasFile('foto_dokumentasi')) {
            $dokLama = DokumentasiAset::where('aset_id', $asetId)
                ->where('jenis_dokumentasi', 'input_aset')
                ->first();

            if ($dokLama) {
                $dokLama->update([
                    'kondisi' => $request->status_kondisi,
                    'keterangan' => $request->keterangan_dokumentasi ?? null,
                ]);
            } elseif ($request->filled('status_kondisi')) {
                $isNullable = false;
                try {
                    $col = DB::select("SHOW COLUMNS FROM `dokumentasi_aset` LIKE 'url_foto'");
                    if (!empty($col) && strtolower($col[0]->Null ?? '') === 'yes') {
                        $isNullable = true;
                    }
                } catch (\Throwable $e) {
                }

                DokumentasiAset::create([
                    'aset_id' => $asetId,
                    'assignment_id' => $assignmentId,
                    'jenis_dokumentasi' => 'input_aset',
                    'kondisi' => $request->status_kondisi,
                    'keterangan' => $request->keterangan_dokumentasi ?? null,
                    'url_foto' => $isNullable ? null : '',
                    'created_by' => Auth::id(),
                ]);
            }
            return;
        }

        $fotoLama = DokumentasiAset::where('aset_id', $asetId)
            ->where('jenis_dokumentasi', 'input_aset')
            ->get();

        foreach ($fotoLama as $fl) {
            if (!empty($fl->url_foto) && Storage::disk('public')->exists($fl->url_foto)) {
                Storage::disk('public')->delete($fl->url_foto);
            }
            $fl->delete();
        }

        foreach ($request->file('foto_dokumentasi') as $foto) {
            $path = $foto->store('dokumentasi/' . $asetId, 'public');
            DokumentasiAset::create([
                'aset_id' => $asetId,
                'assignment_id' => $assignmentId,
                'jenis_dokumentasi' => 'input_aset',
                'kondisi' => $request->status_kondisi,
                'keterangan' => $request->keterangan_dokumentasi ?? null,
                'url_foto' => $path,
                'created_by' => Auth::id(),
            ]);
        }
    }

    private function mapActorLogs(array $assignmentIds): array
    {
        if (empty($assignmentIds)) {
            return [];
        }

        $rows = DB::table('assignment_revision_logs')
            ->whereIn('assignment_id', $assignmentIds)
            ->whereIn('action_type', ['submit_officer', 'assign_tim', 'submit_checkpoint', 'verifikasi_acc'])
            ->orderBy('id')
            ->get(['assignment_id', 'action_type', 'actor_nama', 'created_at']);

        $map = [];
        foreach ($rows as $r) {
            $map[$r->assignment_id][$r->action_type] = [
                'nama' => $r->actor_nama,
                'at' => $r->created_at ? Carbon::parse($r->created_at)->format('d/m/Y H:i') : null,
            ];
        }
        return $map;
    }

    private function catatLog(
        int $assignmentId,
        int $asetId,
        string $actionType,
        string $catatan,
        int $progress = 0,
        ?int $petugasTimId = null,
        ?int $reassignedToId = null,
        ?array $checkpointSnapshot = null
    ): void {
        DB::table('assignment_revision_logs')->insert([
            'assignment_id' => $assignmentId,
            'aset_id' => $asetId,
            'action_type' => $actionType,
            'actor_id' => Auth::id(),
            'actor_nama' => Auth::user()->nama ?? Auth::user()->name ?? 'Sistem',
            'petugas_tim_id' => $petugasTimId ?? Auth::id(),
            'reassigned_to_id' => $reassignedToId,
            'progress_percent' => $progress,
            'catatan' => $catatan,
            'checkpoints_snapshot' => $checkpointSnapshot ? json_encode($checkpointSnapshot) : null,
            'created_at' => now(),
        ]);
    }

    public function index(Request $request)
    {
        $this->sinkronkanQrPoolOtomatis();

        $perPage = (int) $request->input('per_page', 25);

        $query = Assignment::with([
            'aset.ptPemilik',
            'aset.attributes',
            'aset.dokumentasi',
            'receiver',
            'sender',
            'checkpoints'
        ])->whereIn('jenis_tugas', ['input_officer', 'direct_input', 'input_baru']);

        if ($request->filled('search')) {
            $search = '%' . trim($request->search) . '%';
            $query->where(function ($q) use ($search) {
                $q->where('deskripsi', 'like', $search)
                    ->orWhereHas('receiver', fn($uq) => $uq->where('nama', 'like', $search))
                    ->orWhereHas('aset', fn($aq) => $aq->where('no_sap', 'like', $search)
                        ->orWhere('no_aset', 'like', $search)
                        ->orWhere('hostname', 'like', $search)
                        ->orWhere('nomor_dokumen', 'like', $search)
                        ->orWhere('rfid_code', 'like', $search))
                    ->orWhereHas('aset.attributes', fn($atq) => $atq->whereIn('attribute_name', ['nama_pengguna', 'departemen', 'sub_departemen', 'lokasi_ruang', 'ruangan', 'nomor_ppa'])
                        ->where('attribute_value', 'like', $search));
            });
        }

        if ($request->filled('filter_status')) {
            $query->where('status', $request->filter_status);
        }

        if ($request->filled('filter_pt')) {
            $ptId = $request->filter_pt;
            $query->whereHas('aset', function ($q) use ($ptId) {
                $q->where('pt_pemilik_id', $ptId);
            });
        }

        if ($request->filled('filter_jenis')) {
            $query->whereHas('aset', function ($q) use ($request) {
                $q->whereIn('id', function ($sub) use ($request) {
                    $sub->select('aset_id')->from('asset_attributes')
                        ->where('attribute_name', 'jenis')
                        ->where('attribute_value', $request->filter_jenis);
                });
            });
        }

        $assignments = $query->latest()->paginate($perPage)->withQueryString();
        $actorMap = $this->mapActorLogs($assignments->pluck('id')->all());

        $kategoriMaster = MasterAssetCategory::where('is_active', true)
            ->orderBy('kode')->pluck('kode')->toArray();

        $dbJenisLama = DB::table('asset_attributes')
            ->where('attribute_name', 'jenis')->distinct()
            ->pluck('attribute_value')->filter()->toArray();

        $saranJenis = array_values(array_unique(array_merge($kategoriMaster, $dbJenisLama)));
        sort($saranJenis);

        $timUsers = User::whereIn('role', ['tim', 'officer', 'staff', 'technical support'])->get();
        $saranCheckpoints = DB::table('master_checkpoints')->pluck('nama_poin')->toArray();

        $kategoriList = MasterAssetCategory::where('is_active', true)->orderBy('kode')->get();
        $ptPemilikList = MasterPtPemilik::where('is_active', true)->orderBy('nama_pt')->get();
        $masterSpekPerKategori = $this->getMasterSpekPerKategori();

        $qrPoolList = DB::table('qr_pool')
            ->where('status', 'kosong')
            ->whereNotIn(DB::raw('UPPER(TRIM(kode_qr))'), function ($q) {
                $q->select(DB::raw('UPPER(TRIM(rfid_code))'))
                    ->from('aset')
                    ->whereNotNull('rfid_code')
                    ->where('rfid_code', '!=', '');
            })
            ->orderBy('kode_qr', 'asc')
            ->get(['id', 'kode_qr', 'status', 'catatan', 'created_at']);

        $assignment = null;
        $oldAttributes = [];

        $brandMaster = MasterBrand::where('is_active', true)
            ->orderBy('nama_brand')
            ->pluck('nama_brand')
            ->toArray();

        $brandLama = DB::table('asset_attributes')
            ->where('attribute_name', 'brand')
            ->distinct()
            ->pluck('attribute_value')
            ->filter()
            ->toArray();

        $saranBrand = array_values(array_unique(array_merge($brandMaster, $brandLama)));
        sort($saranBrand);

        $brandList = MasterBrand::where('is_active', true)
            ->orderBy('nama_brand', 'asc')
            ->get(['id', 'nama_brand', 'kode_brand']);

        $saranTipe = DB::table('asset_attributes')->where('attribute_name', 'tipe')
            ->distinct()->pluck('attribute_value')->filter()->values()->toArray();

        return view('master_aset.index', compact(
            'assignments',
            'saranJenis',
            'timUsers',
            'saranCheckpoints',
            'kategoriList',
            'ptPemilikList',
            'masterSpekPerKategori',
            'brandList',
            'saranBrand',
            'saranTipe',
            'perPage',
            'qrPoolList',
            'assignment',
            'oldAttributes',
            'actorMap'
        ));
    }

    public function formInput(?int $id = null)
    {
        $masterSpekPerKategori = $this->getMasterSpekPerKategori();
        $kategoriList = MasterAssetCategory::where('is_active', true)->orderBy('kode')->get();
        $ptPemilikList = MasterPtPemilik::where('is_active', true)->orderBy('nama_pt')->get();

        $brandList = MasterBrand::where('is_active', true)->orderBy('nama_brand')->get(['id', 'nama_brand', 'kode_brand']);
        $brandMaster = $brandList->pluck('nama_brand')->toArray();
        $brandLama = DB::table('asset_attributes')->where('attribute_name', 'brand')->distinct()->pluck('attribute_value')->filter()->toArray();
        $saranBrand = array_values(array_unique(array_merge($brandMaster, $brandLama)));
        sort($saranBrand);

        if ($id) {
            $assignment = Assignment::with('aset')->findOrFail($id);

            if (!in_array(Auth::user()->role, ['admin', 'supervisor']) && $assignment->assigned_by !== Auth::id()) {
                return redirect()->route('master_aset.index')->with('toast_error', '🔒 Akses Ditolak!');
            }

            if (!in_array($assignment->status, ['draft', 'direvisi', 'menunggu_approval'])) {
                return redirect()->route('master_aset.index')
                    ->with('toast_error', 'Data sedang dikerjakan di lapangan atau sudah disetujui, tidak bisa diedit kembali.');
            }

            $oldAttributes = DB::table('asset_attributes')
                ->where('aset_id', $assignment->aset_id)
                ->pluck('attribute_value', 'attribute_name')->toArray();

            if ($assignment->aset) {
                $oldAttributes['no_aset'] = $assignment->aset->no_aset ?? '';
                $oldAttributes['no_sap'] = $assignment->aset->no_sap ?? '';
                $oldAttributes['hostname'] = $assignment->aset->hostname ?? '';
                $oldAttributes['nomor_ppa'] = $assignment->aset->nomor_dokumen ?? ($oldAttributes['nomor_ppa'] ?? '');
                $oldAttributes['nomor_dokumen'] = $assignment->aset->nomor_dokumen ?? '';
                $oldAttributes['pt_pemilik_id'] = $assignment->aset->pt_pemilik_id ?? '';
                $oldAttributes['rfid_code'] = $assignment->aset->rfid_code ?? '';
            }

            $dokLama = DB::table('dokumentasi_aset')
                ->where('aset_id', $assignment->aset_id)
                ->where('jenis_dokumentasi', 'input_aset')
                ->whereNotNull('url_foto')
                ->where('url_foto', '!=', '')
                ->orderBy('id')
                ->get(['url_foto', 'kondisi', 'keterangan']);

            if ($dokLama->isNotEmpty()) {
                $dokPertama = $dokLama->first();
                if (!empty($dokPertama->kondisi)) {
                    $oldAttributes['status_kondisi'] = $this->normalisasiKondisi($dokPertama->kondisi);
                }
                if (empty($oldAttributes['keterangan']) && !empty($dokPertama->keterangan)) {
                    $oldAttributes['keterangan'] = $dokPertama->keterangan;
                }
            }

            $fotoLama = $dokLama->pluck('url_foto')->filter()
                ->map(fn($p) => asset('storage/' . ltrim($p, '/')))
                ->values()->all();

            $qrPoolList = DB::table('qr_pool')
                ->where(function ($q) use ($assignment) {
                    $q->where('status', 'kosong')
                        ->whereNotIn(DB::raw('UPPER(TRIM(kode_qr))'), function ($sub) use ($assignment) {
                            $sub->select(DB::raw('UPPER(TRIM(rfid_code))'))
                                ->from('aset')
                                ->whereNotNull('rfid_code')
                                ->where('rfid_code', '!=', '')
                                ->when($assignment->aset_id, fn($w) => $w->where('id', '!=', $assignment->aset_id));
                        });

                    if ($assignment->aset_id) {
                        $q->orWhere('aset_id', $assignment->aset_id);
                    }
                })
                ->orderBy('kode_qr')
                ->get(['id', 'kode_qr', 'status', 'catatan', 'created_at']);

            return view('master_aset.form_input_officer', compact(
                'assignment',
                'oldAttributes',
                'fotoLama',
                'kategoriList',
                'masterSpekPerKategori',
                'ptPemilikList',
                'qrPoolList',
                'brandList',
                'saranBrand'
            ));
        }

        $assignment = null;
        $oldAttributes = [];

        $qrPoolList = DB::table('qr_pool')
            ->where('status', 'kosong')
            ->whereNotIn(DB::raw('UPPER(TRIM(kode_qr))'), function ($q) {
                $q->select(DB::raw('UPPER(TRIM(rfid_code))'))
                    ->from('aset')
                    ->whereNotNull('rfid_code')
                    ->where('rfid_code', '!=', '');
            })
            ->orderBy('kode_qr')
            ->get(['id', 'kode_qr', 'status', 'catatan', 'created_at']);

        return view('master_aset.form_input_officer', compact(
            'assignment',
            'oldAttributes',
            'kategoriList',
            'masterSpekPerKategori',
            'ptPemilikList',
            'qrPoolList',
            'brandList',
            'saranBrand'
        ));
    }

    public function storeInput(Request $request)
    {
        $isEdit = $request->filled('assignment_id');
        $assignmentId = $request->input('assignment_id');
        $aksi = $request->input('aksi');

        $targetAsetId = null;
        if ($isEdit) {
            $existingAssignment = Assignment::with('aset')->findOrFail($assignmentId);
            $user = Auth::user();

            if (!in_array($user->role, ['admin', 'supervisor']) && $existingAssignment->assigned_by !== $user->id) {
                return redirect()->route('master_aset.index')->with('toast_error', '🔒 Anda tidak memiliki wewenang mengedit data aset ini!');
            }

            if (!in_array($existingAssignment->status, ['draft', 'direvisi', 'menunggu_approval'])) {
                return redirect()->route('master_aset.index')->with('toast_error', '⛔ Aset sedang dalam penugasan teknisi atau sudah ready, perubahan ditolak.');
            }

            if ($existingAssignment->aset && in_array(strtolower($existingAssignment->aset->status), ['ready', 'ready_lending', 'dipinjamkan', 'terdistribusi'])) {
                return redirect()->route('master_aset.index')->with('toast_error', '⛔ Aset sudah berstatus operasional/terdistribusi, perubahan ditolak.');
            }

            $targetAsetId = $existingAssignment->aset_id;
        }

        $hostnameRule = [
            'nullable',
            'string',
            'max:100',
            $isEdit
            ? Rule::unique('aset', 'hostname')->ignore($targetAsetId, 'id')
            : 'unique:aset,hostname',
        ];

        $request->validate([
            'no_aset' => [
                'required',
                'string',
                'max:100',
                $isEdit
                ? Rule::unique('aset', 'no_aset')->ignore($targetAsetId, 'id')
                : 'unique:aset,no_aset',
            ],
            'no_sap' => [
                'required',
                'string',
                'max:100',
            ],
            'hostname' => $hostnameRule,
            'tanggal_pembelian' => ['nullable', 'date_format:Y-m-d', 'before_or_equal:today', Rule::requiredIf($aksi === 'submit')],
            'nomor_ppa' => 'nullable|string|max:100',
            'pt_pemilik_id' => 'required|exists:master_pt_pemilik,id',
            'kode_qr' => [
                'required',
                'string',
                function ($attribute, $value, $fail) use ($isEdit, $targetAsetId) {
                    $kodeQrUpper = strtoupper(trim((string) $value));

                    $asetBentrok = DB::table('aset')
                        ->whereRaw('UPPER(TRIM(rfid_code)) = ?', [$kodeQrUpper])
                        ->when($isEdit && $targetAsetId, fn($q) => $q->where('id', '!=', $targetAsetId))
                        ->first(['id', 'no_aset', 'no_sap', 'status']);

                    if ($asetBentrok) {
                        DB::table('qr_pool')
                            ->whereRaw('UPPER(TRIM(kode_qr)) = ?', [$kodeQrUpper])
                            ->where('status', 'kosong')
                            ->update([
                                'status' => 'terisi',
                                'aset_id' => $asetBentrok->id,
                                'updated_at' => now(),
                            ]);

                        $noAset = $asetBentrok->no_aset ?: '—';
                        $noSap = $asetBentrok->no_sap ?: '—';
                        $fail("Bentrok Lintas Jalur! Nomor IT / QR [{$kodeQrUpper}] sudah terdaftar sebagai RFID pada aset lain (No. Aset: {$noAset}, SAP: {$noSap}, Status: {$asetBentrok->status}). Silakan pilih Kode QR lain.");
                        return;
                    }

                    $qrExist = DB::table('qr_pool')
                        ->whereRaw('UPPER(TRIM(kode_qr)) = ?', [$kodeQrUpper])
                        ->where(function ($q) use ($targetAsetId) {
                        $q->where('status', 'kosong');
                        if ($targetAsetId) {
                            $q->orWhere('aset_id', $targetAsetId);
                        }
                    })->exists();

                    if (!$qrExist) {
                        $fail("Nomor IT / Kode QR [{$kodeQrUpper}] tidak ditemukan di Pool atau sudah digunakan aset lain.");
                    }
                },
            ],
            'jenis' => 'required|string',
            'jenis_custom' => 'required_if:jenis,__CUSTOM__|nullable|string|max:100',
            'brand' => 'required|string|max:100',
            'tipe' => 'required|string|max:100',
            'penerima_nama' => 'required|string|max:255',
            'penerima_departemen' => 'required|string|max:255',
            'penerima_sub_departemen' => 'nullable|string|max:255',
            'penerima_lokasi' => 'required|string|max:255',
            'penerima_ruangan' => 'required|string|max:255',
            'status_kondisi' => 'required|in:aman,dengan_catatan',
            'keterangan_dokumentasi' => 'required_if:status_kondisi,dengan_catatan|nullable|string|max:1000',
            'foto_dokumentasi' => 'nullable|array|max:5',
            'foto_dokumentasi.*' => 'file|image|mimes:jpg,jpeg,png,webp|max:5120',
        ], [
            'no_aset.required' => 'Nomor Accounting (No. Aset) wajib diisi!',
            'no_aset.unique' => 'Nomor Accounting sudah terdaftar pada aset lain!',
            'no_sap.required' => 'Nomor SAP wajib diisi!',
            'hostname.unique' => 'Hostname ini sudah dipakai pada aset lain! Hostname tidak boleh double.',
            'tanggal_pembelian.required' => 'Tanggal Pembelian aset wajib diisi saat submit!',
            'tanggal_pembelian.date_format' => 'Format Tanggal Pembelian tidak valid!',
            'tanggal_pembelian.before_or_equal' => 'Tanggal Pembelian tidak boleh melebihi hari ini!',
            'pt_pemilik_id.required' => 'Perusahaan Pemilik (PT) wajib dipilih!',
            'kode_qr.required' => 'Nomor IT / Kode QR wajib dipilih dari pool!',
            'brand.required' => 'Brand / Merek perangkat wajib diisi atau dipilih!',
            'penerima_nama.required' => 'Nama User Pemegang wajib diisi!',
            'penerima_departemen.required' => 'Departemen / Divisi pemegang wajib dipilih!',
            'penerima_lokasi.required' => 'Lokasi Gedung / Penempatan wajib dipilih!',
            'penerima_ruangan.required' => 'Ruangan Kerja wajib dipilih!',
            'status_kondisi.required' => 'Status kondisi wajib dipilih!',
            'status_kondisi.in' => 'Status kondisi tidak valid!',
            'keterangan_dokumentasi.required_if' => 'Catatan wajib diisi jika kondisi "Dengan Catatan"!',
        ]);

        try {
            DB::transaction(function () use ($request, $isEdit, $assignmentId, $aksi) {
                $officer = Auth::user();
                $kodeQrDipilih = strtoupper(trim($request->kode_qr));
                $jenisFinal = $request->jenis === '__CUSTOM__' ? trim($request->jenis_custom) : trim($request->jenis);

                $bentrokLock = DB::table('aset')
                    ->whereRaw('UPPER(TRIM(rfid_code)) = ?', [$kodeQrDipilih])
                    ->when($isEdit, function ($q) use ($assignmentId) {
                        $asetIdEdit = DB::table('assignment')->where('id', $assignmentId)->value('aset_id');
                        if ($asetIdEdit) {
                            $q->where('id', '!=', $asetIdEdit);
                        }
                    })
                    ->lockForUpdate()
                    ->first(['no_aset', 'no_sap']);

                if ($bentrokLock) {
                    throw new \RuntimeException(
                        "Nomor IT / QR [{$kodeQrDipilih}] baru saja dipakai oleh aset lain (No. Aset: " . ($bentrokLock->no_aset ?: '—') . ", SAP: " . ($bentrokLock->no_sap ?: '—') . ")."
                    );
                }

                $penambahanMaster = $this->syncNilaiKeTabelMaster(
                    $jenisFinal,
                    $request->brand,
                    $request->penerima_departemen,
                    $request->penerima_sub_departemen ?? '',
                    $request->penerima_lokasi,
                    $request->penerima_ruangan,
                    $request->all(),
                    $isEdit ? $assignmentId : null
                );

                $statusAset = $aksi === 'draft' ? 'draft' : 'menunggu_approval';
                $statusAssignment = $aksi === 'draft' ? 'draft' : 'menunggu_approval';

                $deskripsiTugas = "Alokasi {$jenisFinal} {$request->brand} {$request->tipe} kepada {$request->penerima_nama} ({$request->penerima_departemen})";
                if ($request->filled('nomor_ppa')) {
                    $deskripsiTugas .= " [PPA: {$request->nomor_ppa}]";
                }

                if ($isEdit) {
                    $assignment = Assignment::lockForUpdate()->findOrFail($assignmentId);
                    $aset = Aset::lockForUpdate()->findOrFail($assignment->aset_id);

                    $attrLamaMap = DB::table('asset_attributes')->where('aset_id', $aset->id)->pluck('attribute_value', 'attribute_name')->toArray();
                    $dataLamaSnapshot = [
                        'no_aset' => (string) $aset->no_aset,
                        'no_sap' => (string) $aset->no_sap,
                        'hostname' => (string) $aset->hostname,
                        'nomor_ppa' => (string) $aset->nomor_dokumen,
                        'kode_qr' => (string) $aset->rfid_code,
                        'brand' => (string) ($attrLamaMap['brand'] ?? ''),
                        'tipe' => (string) ($attrLamaMap['tipe'] ?? ''),
                        'tanggal_pembelian' => (string) ($attrLamaMap['tanggal_pembelian'] ?? ''),
                        'penerima_nama' => (string) ($attrLamaMap['nama_pengguna'] ?? ''),
                        'penerima_departemen' => (string) ($attrLamaMap['departemen'] ?? ''),
                        'penerima_sub_departemen' => (string) ($attrLamaMap['sub_departemen'] ?? ''),
                        'penerima_lokasi' => (string) ($attrLamaMap['lokasi_ruang'] ?? ''),
                        'penerima_ruangan' => (string) ($attrLamaMap['ruangan'] ?? ''),
                    ];

                    if ($aset->rfid_code && strtoupper(trim($aset->rfid_code)) !== $kodeQrDipilih) {
                        DB::table('qr_pool')
                            ->whereRaw('UPPER(TRIM(kode_qr)) = ?', [strtoupper(trim($aset->rfid_code))])
                            ->where('aset_id', $aset->id)
                            ->update(['status' => 'kosong', 'aset_id' => null, 'updated_at' => now()]);
                    }

                    $aset->update([
                        'no_aset' => $request->filled('no_aset') ? trim($request->no_aset) : $aset->no_aset,
                        'no_sap' => trim($request->no_sap),
                        'hostname' => $request->filled('hostname') ? strtoupper(trim($request->hostname)) : null,
                        'nomor_dokumen' => $request->filled('nomor_ppa') ? trim($request->nomor_ppa) : null,
                        'pt_pemilik_id' => $request->filled('pt_pemilik_id') ? $request->pt_pemilik_id : null,
                        'rfid_code' => $kodeQrDipilih,
                        'status' => $statusAset,
                    ]);

                    $assignment->update([
                        'status' => $statusAssignment,
                        'deskripsi' => $deskripsiTugas,
                        'progress_percent' => $aksi === 'draft' ? 10 : 20,
                    ]);

                    DB::table('qr_pool')->whereRaw('UPPER(TRIM(kode_qr)) = ?', [$kodeQrDipilih])
                        ->update(['status' => 'terisi', 'aset_id' => $aset->id, 'updated_at' => now()]);

                    $this->simpanAtributAset($aset->id, $request, $jenisFinal);
                    $this->simpanFotoAset($aset->id, $assignment->id, $request);

                    $dataBaruSnapshot = [
                        'no_aset' => trim((string) $request->no_aset),
                        'no_sap' => trim((string) $request->no_sap),
                        'hostname' => $request->filled('hostname') ? strtoupper(trim((string) $request->hostname)) : '',
                        'nomor_ppa' => trim((string) $request->nomor_ppa),
                        'kode_qr' => $kodeQrDipilih,
                        'brand' => trim((string) $request->brand),
                        'tipe' => trim((string) $request->tipe),
                        'tanggal_pembelian' => trim((string) $request->tanggal_pembelian),
                        'penerima_nama' => trim((string) $request->penerima_nama),
                        'penerima_departemen' => trim((string) $request->penerima_departemen),
                        'penerima_sub_departemen' => trim((string) $request->penerima_sub_departemen),
                        'penerima_lokasi' => trim((string) $request->penerima_lokasi),
                        'penerima_ruangan' => trim((string) $request->penerima_ruangan),
                    ];

                    $labelMap = [
                        'no_aset' => 'No Accounting',
                        'no_sap' => 'No SAP',
                        'hostname' => 'Hostname',
                        'nomor_ppa' => 'No PPA',
                        'kode_qr' => 'Nomor IT (QR)',
                        'brand' => 'Brand',
                        'tipe' => 'Tipe',
                        'tanggal_pembelian' => 'Tgl Beli',
                        'penerima_nama' => 'Nama Pemegang',
                        'penerima_departemen' => 'Divisi',
                        'penerima_sub_departemen' => 'Departemen',
                        'penerima_lokasi' => 'Lokasi Gedung',
                        'penerima_ruangan' => 'Ruangan Kerja',
                    ];

                    $diffs = $this->susunDiffPerubahan($dataLamaSnapshot, $dataBaruSnapshot, $labelMap);
                    $namaAktor = $officer->nama ?? $officer->name ?? 'Officer';

                    $catatanLog = "Revisi data pendaftaran unit oleh {$namaAktor}";
                    if (!empty($diffs)) {
                        $catatanLog .= ' | ' . implode('; ', $diffs);
                    }
                    if (!empty($penambahanMaster)) {
                        $catatanLog .= ' | Master Terdaftar Baru: ' . implode(', ', $penambahanMaster);
                    }

                    $this->catatLog(
                        $assignment->id,
                        $aset->id,
                        'edit_aset',
                        $catatanLog,
                        $assignment->progress_percent
                    );

                    $this->rekamActivityLog(
                        'updated',
                        "Perubahan data pendaftaran aset #{$aset->no_aset} (SAP: {$aset->no_sap})",
                        $assignment->id,
                        [
                            'old' => $dataLamaSnapshot,
                            'attributes' => $dataBaruSnapshot,
                            'auto_master' => $penambahanMaster
                        ]
                    );
                } else {
                    $aset = Aset::create([
                        'no_aset' => $request->filled('no_aset') ? trim($request->no_aset) : 'DRAFT-' . strtoupper(Str::random(8)),
                        'no_sap' => trim($request->no_sap),
                        'hostname' => $request->filled('hostname') ? strtoupper(trim($request->hostname)) : null,
                        'nomor_dokumen' => $request->filled('nomor_ppa') ? trim($request->nomor_ppa) : null,
                        'pt_pemilik_id' => $request->filled('pt_pemilik_id') ? $request->pt_pemilik_id : null,
                        'rfid_code' => $kodeQrDipilih,
                        'status' => $statusAset,
                        'created_by' => Auth::id(),
                    ]);

                    $assignment = Assignment::create([
                        'aset_id' => $aset->id,
                        'assigned_by' => Auth::id(),
                        'assigned_to' => Auth::id(),
                        'jenis_tugas' => 'input_officer',
                        'status' => $statusAssignment,
                        'deskripsi' => $deskripsiTugas,
                        'progress_percent' => $aksi === 'draft' ? 10 : 20,
                        'assigned_at' => now(),
                    ]);

                    DB::table('qr_pool')->whereRaw('UPPER(TRIM(kode_qr)) = ?', [$kodeQrDipilih])
                        ->update(['status' => 'terisi', 'aset_id' => $aset->id, 'updated_at' => now()]);

                    $this->simpanAtributAset($aset->id, $request, $jenisFinal);
                    $this->simpanFotoAset($aset->id, $assignment->id, $request);

                    $catatanLog = "Officer mendaftarkan aset dan alokasi penerima {$request->penerima_nama} [{$request->penerima_departemen}].";
                    if ($request->filled('nomor_ppa')) {
                        $catatanLog .= " (No. PPA: {$request->nomor_ppa})";
                    }
                    if (!empty($penambahanMaster)) {
                        $catatanLog .= ' | Master Terdaftar Baru: ' . implode(', ', $penambahanMaster);
                    }

                    $this->catatLog(
                        $assignment->id,
                        $aset->id,
                        $aksi === 'draft' ? 'draft' : 'submit_officer',
                        $aksi === 'draft' ? 'Menyimpan sebagai draft sementara.' : $catatanLog,
                        $assignment->progress_percent
                    );

                    $this->rekamActivityLog(
                        'created',
                        "Pendaftaran aset baru #{$aset->no_aset} ({$request->brand} {$request->tipe}) ke pemegang {$request->penerima_nama}",
                        $assignment->id,
                        [
                            'attributes' => [
                                'no_aset' => $aset->no_aset,
                                'no_sap' => $aset->no_sap,
                                'hostname' => $aset->hostname ?? '—',
                                'nomor_it' => $kodeQrDipilih,
                                'brand' => $request->brand,
                                'tipe' => $request->tipe,
                                'penerima' => $request->penerima_nama,
                                'divisi' => $request->penerima_departemen,
                            ],
                            'auto_master' => $penambahanMaster
                        ]
                    );
                }

                if ($aksi === 'submit') {
                    $supervisors = User::whereIn('role', ['supervisor', 'admin'])->get();
                    foreach ($supervisors as $sv) {
                        if ($sv->no_telepon) {
                            $this->kirimWa(
                                $sv->no_telepon,
                                "🔔 *DATA ASET & ALOKASI PENERIMA BARU* 🔔\n\n" .
                                "Halo *{$sv->nama}*,\n" .
                                "Officer *{$officer->nama}* telah mendaftarkan aset baru langsung ke pemegang:\n" .
                                "👤 Pemegang: *{$request->penerima_nama}* ({$request->penerima_departemen})\n" .
                                "📦 No SAP: *{$request->no_sap}*\n" .
                                "📋 No PPA: *" . ($request->nomor_ppa ?? '—') . "*\n" .
                                "🏷️ Brand: *{$request->brand}* - {$request->tipe}\n" .
                                "🔲 Nomor IT: `{$kodeQrDipilih}`\n\n" .
                                "Mohon segera direview & assign ke tim pengerjaan teknis.\n\n" .
                                "📌 *Cara ACC:* buka menu *Aset Masuk*, cari data aset ini, lalu klik tombol *ACC Supervisor*."
                            );
                        }
                    }
                }
            });

            if ($aksi === 'draft') {
                return redirect()->route('master_aset.index')->with('toast_warning', '⚠️ Data berhasil disimpan sebagai DRAFT (Belum masuk ke Supervisor).');
            }
            return redirect()->route('master_aset.index')->with('toast_success', '✅ Data aset dan alokasi penerima berhasil disubmit dan menunggu approval Supervisor.');

        } catch (\Illuminate\Database\UniqueConstraintViolationException $e) {
            $rawError = $e->errorInfo[2] ?? $e->getMessage();

            $pesanSpesifik = match (true) {
                str_contains($rawError, 'rfid_code') => '⛔ Nomor IT / Kode QR sudah terdaftar sebagai RFID pada aset lain! Silakan pilih Kode QR lain.',
                str_contains($rawError, 'no_aset') => '⛔ Nomor Accounting (No. Aset) sudah terdaftar pada aset lain!',
                str_contains($rawError, 'hostname') => '⛔ Hostname sudah digunakan pada aset lain!',
                default => '⛔ Bentrok data unik database: ' . $rawError,
            };

            return redirect()->back()
                ->withInput()
                ->with('toast_error', $pesanSpesifik);
        } catch (\Exception $e) {
            return redirect()->back()
                ->withInput()
                ->with('toast_error', '⛔ Gagal menyimpan data: ' . $e->getMessage());
        }
    }

    public function formApproval(int $id)
    {
        $assignment = Assignment::with([
            'aset.ptPemilik',
            'aset.attributes',
            'sender',
        ])->findOrFail($id);

        if (!in_array(Auth::user()->role, ['supervisor', 'admin'])) {
            return redirect()->route('master_aset.index')->with('toast_error', '🔒 Hanya Supervisor/Admin yang berhak melakukan approval.');
        }

        $attrs = DB::table('asset_attributes')
            ->where('aset_id', $assignment->aset_id)
            ->get()->unique('attribute_name');

        $fotos = DokumentasiAset::where('aset_id', $assignment->aset_id)
            ->where('jenis_dokumentasi', 'input_aset')
            ->whereNotNull('url_foto')
            ->where('url_foto', '!=', '')
            ->get();

        $timUsers = User::whereIn('role', ['tim', 'officer'])->get();
        $ptPemilikList = MasterPtPemilik::where('is_active', true)->orderBy('nama_pt')->get();
        $masterSpekPerKategori = $this->getMasterSpekPerKategori();
        $kategoriList = MasterAssetCategory::where('is_active', true)->orderBy('kode')->get();
        $saranCheckpoints = DB::table('master_checkpoints')->pluck('nama_poin')->toArray();

        $brandList = MasterBrand::where('is_active', true)->orderBy('nama_brand')->get(['id', 'nama_brand', 'kode_brand']);

        return view('master_aset.form_approval_supervisor', compact(
            'assignment',
            'attrs',
            'fotos',
            'timUsers',
            'ptPemilikList',
            'masterSpekPerKategori',
            'kategoriList',
            'saranCheckpoints',
            'brandList'
        ));
    }

    public function prosesApproval(Request $request, int $id)
    {
        if (!in_array(Auth::user()->role, ['supervisor', 'admin'])) {
            return redirect()->route('master_aset.index')->with('toast_error', '🔒 Akses ditolak! Hanya Supervisor atau Admin.');
        }

        $rules = [
            'keputusan' => 'required|in:acc,revisi',
            'catatan' => 'nullable|string|max:1000',
            'edit_no_aset' => 'nullable|string|max:100',
            'edit_no_sap' => 'nullable|string|max:100',
            'edit_hostname' => 'nullable|string|max:100',
            'edit_nomor_ppa' => 'nullable|string|max:100',
            'edit_nomor_dokumen' => 'nullable|string|max:100',
            'edit_pt_pemilik_id' => 'nullable|exists:master_pt_pemilik,id',
            'attributes' => 'nullable|array',
            'attributes.tanggal_pembelian' => 'nullable|date_format:Y-m-d|before_or_equal:today',
        ];

        if ($request->keputusan === 'acc') {
            $rules['assigned_to'] = 'required|exists:users,id';
            $rules['deskripsi'] = 'required|string|max:500';
            $rules['checkpoints'] = 'required|array|min:1';
        } else {
            $rules['catatan'] = 'required|string|max:1000';
        }

        $request->validate($rules, [
            'assigned_to.required' => 'Petugas Tim wajib dipilih saat menyetujui aset!',
            'checkpoints.required' => 'Minimal pilih 1 checkpoint tugas untuk Tim!',
            'catatan.required' => 'Catatan wajib diisi saat mengembalikan data untuk revisi!',
        ]);

        return DB::transaction(function () use ($request, $id) {
            $assignment = Assignment::with('aset')->lockForUpdate()->findOrFail($id);

            if ($assignment->status !== 'menunggu_approval') {
                return redirect()->route('master_aset.index')
                    ->with('toast_error', "⛔ Status tugas sudah '{$assignment->status}'. Tidak dapat melakukan approval ulang.");
            }

            $aset = Aset::lockForUpdate()->findOrFail($assignment->aset_id);

            if ($request->filled('edit_hostname')) {
                $newHostname = strtoupper(trim($request->edit_hostname));
                $hostExist = Aset::where('hostname', $newHostname)
                    ->where('id', '!=', $aset->id)
                    ->exists();

                if ($hostExist) {
                    return redirect()->back()->with('toast_error', "⛔ Hostname [{$newHostname}] sudah digunakan aset lain!");
                }
            }

            $supervisor = Auth::user();

            $diffsSupervisor = [];
            if ($request->filled('edit_no_aset') && trim($request->edit_no_aset) !== (string) $aset->no_aset) {
                $diffsSupervisor[] = 'No Accounting: ' . ($aset->no_aset ?: '—') . ' → ' . trim($request->edit_no_aset);
            }
            if ($request->filled('edit_no_sap') && trim($request->edit_no_sap) !== (string) $aset->no_sap) {
                $diffsSupervisor[] = 'No SAP: ' . ($aset->no_sap ?: '—') . ' → ' . trim($request->edit_no_sap);
            }
            if ($request->has('edit_hostname')) {
                $hostBaru = $request->filled('edit_hostname') ? strtoupper(trim($request->edit_hostname)) : '';
                if ($hostBaru !== (string) $aset->hostname) {
                    $diffsSupervisor[] = 'Hostname: ' . ($aset->hostname ?: '—') . ' → ' . ($hostBaru ?: '—');
                }
            }

            $updateAset = [];
            if ($request->filled('edit_no_aset')) {
                $updateAset['no_aset'] = trim($request->edit_no_aset);
            }
            if ($request->filled('edit_no_sap')) {
                $updateAset['no_sap'] = trim($request->edit_no_sap);
            }
            if ($request->has('edit_hostname')) {
                $updateAset['hostname'] = $request->filled('edit_hostname') ? strtoupper(trim($request->edit_hostname)) : null;
            }

            $dokumenVal = $request->filled('edit_nomor_ppa') ? trim($request->edit_nomor_ppa) : ($request->filled('edit_nomor_dokumen') ? trim($request->edit_nomor_dokumen) : null);
            if ($request->has('edit_nomor_ppa') || $request->has('edit_nomor_dokumen')) {
                $updateAset['nomor_dokumen'] = $dokumenVal;
            }

            if ($request->filled('edit_pt_pemilik_id')) {
                $updateAset['pt_pemilik_id'] = $request->edit_pt_pemilik_id;
            }

            if (!empty($updateAset)) {
                $aset->update($updateAset);
            }

            $inputAttributes = $request->input('attributes');
            if (!empty($inputAttributes) && is_array($inputAttributes)) {
                $this->syncNilaiKeTabelMaster(
                    $inputAttributes['jenis'] ?? '',
                    $inputAttributes['brand'] ?? '',
                    $inputAttributes['departemen'] ?? '',
                    $inputAttributes['sub_departemen'] ?? '',
                    $inputAttributes['lokasi_ruang'] ?? '',
                    $inputAttributes['ruangan'] ?? '',
                    $inputAttributes,
                    $id
                );

                foreach ($inputAttributes as $attrKey => $attrValue) {
                    $cleanKey = trim($attrKey);
                    if ($cleanKey === '' || $attrValue === null) {
                        continue;
                    }

                    DB::table('asset_attributes')->updateOrInsert(
                        ['aset_id' => $aset->id, 'attribute_name' => $cleanKey],
                        [
                            'attribute_value' => (string) $attrValue,
                            'updated_at' => now(),
                        ]
                    );
                }
            }

            if (!empty($inputAttributes['tanggal_pembelian'])) {
                DB::table('asset_attributes')->updateOrInsert(
                    ['aset_id' => $aset->id, 'attribute_name' => 'tahun_pembelian'],
                    ['attribute_value' => substr($inputAttributes['tanggal_pembelian'], 0, 4), 'updated_at' => now()]
                );
            }

            if ($request->keputusan === 'acc') {
                DB::table('assignment_checkpoints')->where('assignment_id', $id)->delete();

                $poinTeksWA = '';
                foreach ($request->checkpoints as $poin) {
                    $cleanPoin = trim($poin);
                    if ($cleanPoin === '') {
                        continue;
                    }

                    DB::table('master_checkpoints')->updateOrInsert(['nama_poin' => $cleanPoin]);
                    DB::table('assignment_checkpoints')->insert([
                        'assignment_id' => $id,
                        'nama_poin' => $cleanPoin,
                        'is_checked_tim' => false,
                        'is_checked_svp' => false,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                    $poinTeksWA .= "• {$cleanPoin}\n";
                }

                $assignment->update([
                    'status' => 'ditugaskan',
                    'assigned_to' => $request->assigned_to,
                    'deskripsi' => $request->deskripsi,
                    'progress_percent' => 50,
                    'assigned_at' => now(),
                ]);

                $aset->update(['status' => 'ditugaskan']);

                $catatanSpvLog = 'Supervisor ACC inputan officer dan menugaskan ke Tim. Instruksi: ' . $request->deskripsi;
                if (!empty($diffsSupervisor)) {
                    $catatanSpvLog .= ' | ' . implode('; ', $diffsSupervisor);
                }

                $this->catatLog(
                    $id,
                    $aset->id,
                    'assign_tim',
                    $catatanSpvLog,
                    50,
                    $request->assigned_to
                );

                $tim = User::find($request->assigned_to);

                $this->rekamActivityLog(
                    'updated',
                    "Penugasan teknis aset #{$aset->no_aset} ke Teknisi " . ($tim?->nama ?? 'Tim'),
                    $assignment->id,
                    [
                        'attributes' => [
                            'status_tugas' => 'DITUGASKAN',
                            'teknisi' => $tim?->nama ?? 'Tim',
                            'instruksi' => $request->deskripsi,
                        ]
                    ]
                );

                if ($tim && $tim->no_telepon) {
                    $this->kirimWa(
                        $tim->no_telepon,
                        "🚨 *PENUGASAN CHECKLIST TEKNIS BARU* 🚨\n\n" .
                        "Halo *{$tim->nama}*,\n" .
                        "Aset baru telah ditugaskan oleh *{$supervisor->nama}*:\n\n" .
                        "📦 No SAP: *{$aset->no_sap}*\n" .
                        "📝 Instruksi: _\"{$request->deskripsi}\"_\n\n" .
                        "*📋 CHECKPOINT WAJIB:*\n{$poinTeksWA}\n" .
                        "Silakan lakukan pengujian fisik unit dan selesaikan checklist di sistem.\n\n" .
                        "📌 *Cara mengerjakan:* buka menu *Aset Masuk*, cari data aset ini, lalu klik tombol *Checkpoint Tim*."
                    );
                }

                return redirect()->route('master_aset.index')
                    ->with('toast_success', '✅ Aset disetujui dan berhasil ditugaskan ke Tim!');
            } else {
                $catatan = $request->catatan;

                $aset->update(['status' => 'draft']);
                $assignment->update([
                    'status' => 'direvisi',
                    'progress_percent' => 10,
                ]);

                DB::table('asset_attributes')->updateOrInsert(
                    ['aset_id' => $aset->id, 'attribute_name' => 'catatan_supervisor'],
                    ['attribute_value' => $catatan, 'updated_at' => now()]
                );

                $this->catatLog(
                    $id,
                    $aset->id,
                    'approval_revisi',
                    'Supervisor menolak pengajuan. Dikembalikan untuk direvisi: ' . $catatan,
                    10,
                    $assignment->assigned_to
                );

                $this->rekamActivityLog(
                    'updated',
                    "Pengajuan aset #{$aset->no_aset} dikembalikan untuk direvisi: {$catatan}",
                    $assignment->id,
                    [
                        'attributes' => [
                            'status_tugas' => 'DIREVISI',
                            'catatan' => $catatan,
                        ]
                    ]
                );

                $officer = User::find($assignment->assigned_by);
                if ($officer && $officer->no_telepon) {
                    $this->kirimWa(
                        $officer->no_telepon,
                        "🔄 *DATA ASET PERLU DIREVISI* 🔄\n\n" .
                        "Halo *{$officer->nama}*,\n" .
                        "Data aset No SAP *{$aset->no_sap}* dikembalikan oleh *{$supervisor->nama}*.\n" .
                        "💬 Catatan: \"{$catatan}\"\n\n" .
                        "Mohon perbaiki data pada sistem.\n\n" .
                        "📌 *Cara merevisi:* buka menu *Aset Masuk*, cari data aset ini, lalu klik tombol *Edit Aset*. Setelah diperbaiki, submit ulang agar masuk antrean ACC Supervisor."
                    );
                }

                return redirect()->route('master_aset.index')
                    ->with('toast_warning', '⚠️ Data ditolak dan dikembalikan ke Officer untuk direvisi.');
            }
        });
    }

    public function editPenugasan(Request $request, int $id)
    {
        $request->validate([
            'assigned_to' => 'required|exists:users,id',
            'deskripsi' => 'required|string|max:500',
            'checkpoints' => 'required|array|min:1',
        ]);

        $assignment = Assignment::with('aset')->findOrFail($id);

        if (!in_array($assignment->status, ['ditugaskan', 'menunggu_verifikasi'])) {
            return redirect()->back()->with('toast_error', '⛔ Penugasan tidak dapat diedit pada status ini.');
        }

        DB::transaction(function () use ($request, $id, $assignment) {
            $supervisor = Auth::user();
            $petugasLama = User::find($assignment->assigned_to);
            $petugasBaru = User::findOrFail($request->assigned_to);

            $teknisiLamaId = (int) $assignment->assigned_to;
            $teknisiBaruId = (int) $request->assigned_to;
            $isTeknisiBerubah = ($teknisiLamaId !== $teknisiBaruId);

            $deskripsiLama = trim((string) $assignment->deskripsi);
            $deskripsiBaru = trim((string) $request->deskripsi);
            $isDeskripsiBerubah = ($deskripsiLama !== $deskripsiBaru);

            $oldCheckpoints = DB::table('assignment_checkpoints')
                ->where('assignment_id', $id)
                ->pluck('nama_poin')
                ->map(fn($p) => trim((string) $p))
                ->filter()
                ->values()
                ->toArray();

            $newCheckpoints = collect($request->checkpoints)
                ->map(fn($p) => trim((string) $p))
                ->filter()
                ->unique()
                ->values()
                ->toArray();

            $addedCheckpoints = array_values(array_diff($newCheckpoints, $oldCheckpoints));
            $removedCheckpoints = array_values(array_diff($oldCheckpoints, $newCheckpoints));

            $existingCheckedMap = DB::table('assignment_checkpoints')
                ->where('assignment_id', $id)
                ->get()
                ->keyBy(fn($row) => strtolower(trim((string) $row->nama_poin)));

            DB::table('assignment_checkpoints')->where('assignment_id', $id)->delete();

            $poinTeksWA = '';
            foreach ($newCheckpoints as $cleanPoin) {
                DB::table('master_checkpoints')->updateOrInsert(['nama_poin' => $cleanPoin]);

                $prevRow = $existingCheckedMap->get(strtolower($cleanPoin));
                $keepCheckedTim = (!$isTeknisiBerubah && $prevRow) ? (bool) $prevRow->is_checked_tim : false;
                $keepCheckedSvp = (!$isTeknisiBerubah && $prevRow) ? (bool) $prevRow->is_checked_svp : false;

                DB::table('assignment_checkpoints')->insert([
                    'assignment_id' => $id,
                    'nama_poin' => $cleanPoin,
                    'is_checked_tim' => $keepCheckedTim,
                    'is_checked_svp' => $keepCheckedSvp,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);

                $poinTeksWA .= "• {$cleanPoin}\n";
            }

            $totalCheck = count($newCheckpoints);
            $totalCheckedTim = DB::table('assignment_checkpoints')
                ->where('assignment_id', $id)
                ->where('is_checked_tim', true)
                ->count();
            $percentTim = $totalCheck > 0 ? round(($totalCheckedTim / $totalCheck) * 100) : 0;
            $progressCalc = 50 + round($percentTim * 0.25);

            $assignment->update([
                'assigned_to' => $teknisiBaruId,
                'deskripsi' => $deskripsiBaru,
                'status' => 'ditugaskan',
                'progress_percent' => $progressCalc,
            ]);

            if ($assignment->aset) {
                $assignment->aset->update(['status' => 'ditugaskan']);
            }

            $rincianPerubahan = [];
            $namaLama = $petugasLama?->nama ?? $petugasLama?->name ?? 'Teknisi Sebelumnya';
            $namaBaru = $petugasBaru->nama ?? $petugasBaru->name ?? 'Teknisi Baru';

            if ($isTeknisiBerubah) {
                $rincianPerubahan[] = "Teknisi: {$namaLama} → {$namaBaru}";
            }
            if ($isDeskripsiBerubah) {
                $rincianPerubahan[] = "Instruksi diubah: \"{$deskripsiBaru}\"";
            }
            if (!empty($addedCheckpoints)) {
                $rincianPerubahan[] = "Tambah Checkpoint (+): " . implode(', ', $addedCheckpoints);
            }
            if (!empty($removedCheckpoints)) {
                $rincianPerubahan[] = "Hapus Checkpoint (-): " . implode(', ', $removedCheckpoints);
            }

            if ($isTeknisiBerubah && empty($addedCheckpoints) && empty($removedCheckpoints) && !$isDeskripsiBerubah) {
                $actionTypeLog = 'reassign_tim';
                $catatanLog = "Supervisor mengalihkan penugasan teknisi dari {$namaLama} ke {$namaBaru}.";
            } elseif (!$isTeknisiBerubah && (!empty($addedCheckpoints) || !empty($removedCheckpoints)) && !$isDeskripsiBerubah) {
                $actionTypeLog = 'edit_checkpoint';
                $catatanLog = "Supervisor memperbarui daftar checkpoint tugas ({$namaBaru}) | " . implode(' ; ', $rincianPerubahan);
            } else {
                $actionTypeLog = $isTeknisiBerubah ? 'reassign_tim' : 'edit_penugasan';
                $detailTeks = !empty($rincianPerubahan)
                    ? implode(' ; ', $rincianPerubahan)
                    : "Pembaruan rincian tugas teknis pada {$namaBaru}.";
                $catatanLog = "Supervisor memperbarui penugasan teknis | {$detailTeks}";
            }

            $this->catatLog(
                $id,
                $assignment->aset_id,
                $actionTypeLog,
                $catatanLog,
                $progressCalc,
                $teknisiBaruId,
                $isTeknisiBerubah ? $teknisiBaruId : null
            );

            $this->rekamActivityLog(
                'updated',
                $catatanLog . " (Unit #{$assignment->aset?->no_aset})",
                $assignment->id,
                [
                    'old' => [
                        'teknisi' => $namaLama,
                        'instruksi' => $deskripsiLama,
                        'checkpoints' => $oldCheckpoints,
                    ],
                    'attributes' => [
                        'teknisi' => $namaBaru,
                        'instruksi' => $deskripsiBaru,
                        'checkpoints' => $newCheckpoints,
                        'checkpoint_ditambah' => $addedCheckpoints,
                        'checkpoint_dihapus' => $removedCheckpoints,
                    ],
                ]
            );

            if ($petugasBaru->no_telepon) {
                $judulWa = $isTeknisiBerubah
                    ? "🚨 *PENGALIHAN PENUGASAN TEKNIS ASET* 🚨"
                    : "📝 *UPDATE CHECKPOINT & PENUGASAN ASET* 📝";

                $infoPerubahanWa = !empty($rincianPerubahan)
                    ? "\n*🔄 Rincian Pembaruan:*\n• " . implode("\n• ", $rincianPerubahan) . "\n"
                    : "";

                $this->kirimWa(
                    $petugasBaru->no_telepon,
                    "{$judulWa}\n\n" .
                    "Halo *{$namaBaru}*,\n" .
                    "Tugas pengerjaan unit *{$assignment->aset->no_sap}* telah diperbarui oleh Supervisor *{$supervisor->nama}*.\n" .
                    "📝 Instruksi: _{$deskripsiBaru}_\n" .
                    "{$infoPerubahanWa}\n" .
                    "*📋 DAFTAR CHECKPOINT TERKINI:*\n{$poinTeksWA}\n" .
                    "📌 *Cara mengerjakan:* buka menu *Aset Masuk*, cari data aset ini, lalu klik tombol *Checkpoint Tim*."
                );
            }
        });

        return redirect()->route('master_aset.index')->with('toast_success', '✅ Penugasan tim dan checkpoint berhasil diperbarui.');
    }

    public function formCheckpoint(int $id)
    {
        $assignment = Assignment::with(['aset.ptPemilik', 'sender'])->findOrFail($id);
        $userRole = strtolower(Auth::user()->role ?? '');

        if (in_array($userRole, ['tim', 'staff', 'technical support']) && (int) $assignment->assigned_to !== (int) Auth::id()) {
            return redirect()->route('master_aset.index')->with('toast_error', '🔒 Akses Ditolak! Tugas ini bukan milik Anda.');
        }

        $checkpoints = DB::table('assignment_checkpoints')
            ->where('assignment_id', $id)->get();

        $attrs = DB::table('asset_attributes')
            ->where('aset_id', $assignment->aset_id)
            ->whereNotIn('attribute_name', ['catatan_supervisor'])
            ->get()->unique('attribute_name');

        $fotos = DokumentasiAset::where('aset_id', $assignment->aset_id)
            ->where('jenis_dokumentasi', 'input_aset')
            ->whereNotNull('url_foto')
            ->where('url_foto', '!=', '')
            ->get();

        return view('master_aset.form_checkpoint_tim', compact(
            'assignment',
            'checkpoints',
            'attrs',
            'fotos'
        ));
    }

    public function submitCheckpoint(Request $request, int $id)
    {
        $request->validate([
            'checked_points' => 'required|array|min:1',
        ], [
            'checked_points.required' => 'Wajib mencentang minimal satu checkpoint yang telah diselesaikan.',
        ]);

        return DB::transaction(function () use ($request, $id) {
            $tim = Auth::user();
            $userRole = strtolower($tim->role ?? '');

            $assignment = Assignment::with('aset')->where('id', $id)->lockForUpdate()->findOrFail($id);

            if (in_array($userRole, ['tim', 'staff', 'technical support']) && (int) $assignment->assigned_to !== (int) $tim->id) {
                return redirect()->route('master_aset.index')->with('toast_error', '🔒 Akses ditolak! Tugas ini bukan milik Anda.');
            }

            if ($assignment->status !== 'ditugaskan') {
                return redirect()->route('master_aset.index')
                    ->with('toast_warning', '⚠️ Checkpoint sudah disubmit dan sedang menunggu verifikasi.');
            }

            DB::table('assignment_checkpoints')
                ->where('assignment_id', $id)
                ->update(['is_checked_tim' => false]);

            DB::table('assignment_checkpoints')
                ->where('assignment_id', $id)
                ->whereIn('id', $request->checked_points)
                ->update(['is_checked_tim' => true, 'updated_at' => now()]);

            $totalCheck = DB::table('assignment_checkpoints')->where('assignment_id', $id)->count();
            $totalCheckedTim = DB::table('assignment_checkpoints')->where('assignment_id', $id)->where('is_checked_tim', true)->count();

            $percentTim = $totalCheck > 0 ? round(($totalCheckedTim / $totalCheck) * 100) : 0;
            $progressCalc = 50 + round($percentTim * 0.25);

            $assignment->update([
                'status' => 'menunggu_verifikasi',
                'progress_percent' => $progressCalc,
                'confirmed_at' => now(),
            ]);

            $assignment->aset->update(['status' => 'menunggu_verifikasi']);

            $this->catatLog(
                $id,
                $assignment->aset_id,
                'submit_checkpoint',
                "Tim {$tim->nama} menyelesaikan checklist ($percentTim%). Menunggu verifikasi akhir Supervisor.",
                $progressCalc,
                $tim->id
            );

            $this->rekamActivityLog(
                'updated',
                "Tim {$tim->nama} menyelesaikan checklist teknis aset #{$assignment->aset?->no_aset} ({$percentTim}%)",
                $assignment->id,
                [
                    'attributes' => [
                        'status' => 'menunggu_verifikasi',
                        'progress_tim' => "{$percentTim}%",
                        'teknisi' => $tim->nama,
                    ]
                ]
            );

            $supervisors = User::whereIn('role', ['supervisor', 'admin'])->get();
            foreach ($supervisors as $sv) {
                if ($sv->no_telepon) {
                    $this->kirimWa(
                        $sv->no_telepon,
                        "🔔 *CHECKPOINT SELESAI — PERLU VERIFIKASI* 🔔\n\n" .
                        "Halo *{$sv->nama}*,\n" .
                        "Tim *{$tim->nama}* telah menyelesaikan checklist teknis aset:\n" .
                        "📦 No SAP: *{$assignment->aset->no_sap}*\n" .
                        "📊 Progress Tim: *{$percentTim}%*\n\n" .
                        "📌 *Cara verifikasi:* buka menu *Aset Masuk*, cari data aset ini, lalu klik tombol *Verifikasi Final*."
                    );
                }
            }

            return redirect()->route('master_aset.index')
                ->with('toast_success', '✅ Checkpoint berhasil disubmit! Tugas kini menunggu verifikasi akhir.');
        });
    }

    public function formVerifikasiAkhir(int $id)
    {
        $assignment = Assignment::with(['aset.ptPemilik', 'receiver', 'sender'])->findOrFail($id);

        if (!in_array(Auth::user()->role, ['supervisor', 'admin'])) {
            return redirect()->route('master_aset.index')->with('toast_error', '🔒 Hanya Supervisor/Admin yang dapat melakukan verifikasi akhir.');
        }

        $checkpoints = DB::table('assignment_checkpoints')->where('assignment_id', $id)->get();
        $timUsers = User::whereIn('role', ['tim', 'officer'])->get();

        return view('master_aset.form_verifikasi_akhir', compact('assignment', 'checkpoints', 'timUsers'));
    }

    public function verifikasiFinal(Request $request, int $id)
    {
        if (!in_array(Auth::user()->role, ['supervisor', 'admin'])) {
            return redirect()->route('master_aset.index')->with('toast_error', '🔒 Akses ditolak! Hanya Supervisor atau Admin.');
        }

        $request->validate([
            'keputusan' => 'required|in:acc,tolak',
            'catatan' => 'nullable|string|max:1000',
            'svp_checkpoints' => 'nullable|array',
            'reassign_to' => [
                'nullable',
                Rule::exists('users', 'id')->where(function ($query) {
                    $query->whereIn('role', ['staff', 'tim', 'technical support']);
                }),
            ],
        ]);

        return DB::transaction(function () use ($request, $id) {
            $assignment = Assignment::with('aset')->lockForUpdate()->findOrFail($id);

            if ($assignment->status !== 'menunggu_verifikasi') {
                return redirect()->route('master_aset.index')
                    ->with('toast_error', "⛔ Status tugas '{$assignment->status}'. Verifikasi final hanya bisa diproses pada status 'menunggu_verifikasi'.");
            }

            $aset = Aset::lockForUpdate()->findOrFail($assignment->aset_id);

            $existingCheckpoints = DB::table('assignment_checkpoints')
                ->where('assignment_id', $id)
                ->get();
            $existingIds = $existingCheckpoints->pluck('id')->toArray();
            $totalCheck = count($existingIds);

            $rawSvpInput = $request->input('svp_checkpoints', []);
            $svpDikirim = array_values(array_unique(array_filter(array_map('intval', (array) $rawSvpInput))));
            $validSvpIds = array_values(array_intersect($svpDikirim, $existingIds));

            if ($request->keputusan === 'acc') {
                if ($totalCheck > 0 && count($validSvpIds) !== $totalCheck) {
                    return redirect()->back()->with('toast_error', '⛔ Anda WAJIB memverifikasi seluruh checkpoint tugas yang valid sebelum melakukan ACC Final.');
                }
            }

            $supervisor = Auth::user();
            $petugasLama = User::find($assignment->assigned_to);

            DB::table('assignment_checkpoints')->where('assignment_id', $id)->update(['is_checked_svp' => false]);
            if (!empty($validSvpIds)) {
                DB::table('assignment_checkpoints')->where('assignment_id', $id)
                    ->whereIn('id', $validSvpIds)
                    ->update(['is_checked_svp' => true, 'updated_at' => now()]);
            }

            if ($request->keputusan === 'acc') {
                $attrs = DB::table('asset_attributes')->where('aset_id', $aset->id)->pluck('attribute_value', 'attribute_name');

                $aset->update([
                    'status' => 'terdistribusi',
                    'is_siap_distribusi' => 0,
                ]);

                if (Schema::hasTable('perpindahan_aset')) {
                    $masterDept = MasterDepartemen::where('nama_departemen', $attrs['departemen'] ?? '')->first();
                    $masterLok = MasterLokasi::where('nama_lokasi', $attrs['lokasi_ruang'] ?? '')->first();
                    $masterRuang = MasterRuangan::where('nama_ruangan', $attrs['ruangan'] ?? '')->first();

                    $fotoBukti = DB::table('dokumentasi_aset')
                        ->where('aset_id', $aset->id)
                        ->where('jenis_dokumentasi', 'input_aset')
                        ->whereNotNull('url_foto')
                        ->where('url_foto', '!=', '')
                        ->value('url_foto');

                    $noDocRef = $attrs['nomor_ppa'] ?? ($attrs['no_edoc_referensi'] ?? ($aset->nomor_dokumen ?? null));

                    $insertPindah = [
                        'aset_id' => $aset->id,
                        'assignment_id' => $id,
                        'kurir_id' => Auth::id(),
                        'master_lokasi_id' => $masterLok?->id,
                        'master_departemen_id' => $masterDept?->id,
                        'no_edoc_referensi' => $noDocRef,
                        'nama_penerima' => $attrs['nama_pengguna'] ?? 'Penerima Awal',
                        'departemen' => $attrs['departemen'] ?? '—',
                        'sub_departemen' => $attrs['sub_departemen'] ?? null,
                        'lokasi_ruang' => $attrs['lokasi_ruang'] ?? '—',
                        'keterangan_lapangan' => 'Registrasi terintegrasi langsung dengan alokasi pemegang.',
                        'url_foto_bukti' => $fotoBukti,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ];

                    if (Schema::hasColumn('perpindahan_aset', 'master_ruangan_id')) {
                        $insertPindah['master_ruangan_id'] = $masterRuang?->id;
                    }
                    if (Schema::hasColumn('perpindahan_aset', 'ruangan')) {
                        $insertPindah['ruangan'] = $attrs['ruangan'] ?? null;
                    }

                    DB::table('perpindahan_aset')->insert($insertPindah);
                }

                $assignment->update([
                    'status' => 'selesai',
                    'progress_percent' => 100,
                    'completed_at' => now(),
                ]);

                DB::table('asset_attributes')->where('aset_id', $aset->id)
                    ->where('attribute_name', 'catatan_supervisor')->delete();

                $penerimaTeks = $attrs['nama_pengguna'] ?? 'Penerima';
                $this->catatLog(
                    $id,
                    $aset->id,
                    'verifikasi_acc',
                    "Verifikasi final sukses. Aset resmi berstatus TERDISTRIBUSI kepada {$penerimaTeks}. " . ($request->catatan ?? ''),
                    100,
                    $assignment->assigned_to
                );

                $this->rekamActivityLog(
                    'updated',
                    "Verifikasi final sukses. Unit #{$aset->no_aset} resmi berstatus TERDISTRIBUSI kepada {$penerimaTeks}",
                    $assignment->id,
                    [
                        'attributes' => [
                            'status_aset' => 'TERDISTRIBUSI',
                            'pemegang' => $penerimaTeks,
                            'divisi' => $attrs['departemen'] ?? '—',
                        ]
                    ]
                );

                if ($petugasLama && $petugasLama->no_telepon) {
                    $this->kirimWa(
                        $petugasLama->no_telepon,
                        "✅ *TUGAS SELESAI — TERVERIFIKASI* ✅\n\n" .
                        "Halo *{$petugasLama->nama}*,\n" .
                        "Pengerjaan unit No SAP *{$aset->no_sap}* telah disetujui final oleh *{$supervisor->nama}*.\n" .
                        "Unit resmi terdistribusi kepada {$penerimaTeks}.\n\n" .
                        "📌 Riwayat lengkap dapat dilihat di menu *Aset Masuk* → tombol *Activity Log*."
                    );
                }

                $officer = User::find($assignment->assigned_by);
                if ($officer && $officer->no_telepon && $officer->id !== ($petugasLama->id ?? 0)) {
                    $this->kirimWa(
                        $officer->no_telepon,
                        "🎉 *ASET RESMI TERDISTRIBUSI* 🎉\n\n" .
                        "Halo *{$officer->nama}*,\n" .
                        "Aset yang Anda daftarkan (No SAP: *{$aset->no_sap}*) telah selesai diverifikasi dan resmi berstatus terdistribusi kepada *{$penerimaTeks}*.\n\n" .
                        "📌 Riwayat lengkap dapat dilihat di menu *Aset Masuk* → tombol *Activity Log*."
                    );
                }

                return redirect()->route('master_aset.index')
                    ->with('toast_success', "✅ Aset sukses diverifikasi dan resmi terdistribusi kepada {$penerimaTeks}!");
            } else {
                $targetPetugasId = $request->reassign_to ?? $assignment->assigned_to;
                $catatanTolak = $request->catatan ?? 'Ada poin teknis yang belum sesuai standar.';

                DB::table('assignment_checkpoints')->where('assignment_id', $id)
                    ->where('is_checked_svp', false)
                    ->update(['is_checked_tim' => false]);

                $failedCheckpointsSnapshot = DB::table('assignment_checkpoints')
                    ->where('assignment_id', $id)
                    ->where('is_checked_svp', false)
                    ->get(['id', 'nama_poin'])
                    ->toArray();

                $assignment->update([
                    'status' => 'ditugaskan',
                    'assigned_to' => $targetPetugasId,
                    'progress_percent' => 50,
                ]);

                $aset->update(['status' => 'ditugaskan']);

                DB::table('asset_attributes')->updateOrInsert(
                    ['aset_id' => $aset->id, 'attribute_name' => 'catatan_supervisor'],
                    ['attribute_value' => 'REVISI FINAL: ' . $catatanTolak, 'updated_at' => now()]
                );

                $this->catatLog(
                    $id,
                    $aset->id,
                    'verifikasi_tolak',
                    'Verifikasi akhir ditolak. Dikembalikan ke tim: ' . $catatanTolak,
                    50,
                    $targetPetugasId,
                    null,
                    $failedCheckpointsSnapshot
                );

                $this->rekamActivityLog(
                    'updated',
                    "Verifikasi final ditolak oleh Supervisor. Dikembalikan ke tim: {$catatanTolak}",
                    $assignment->id,
                    [
                        'attributes' => [
                            'status_tugas' => 'DITUGASKAN_ULANG',
                            'catatan_tolak' => $catatanTolak,
                        ]
                    ]
                );

                $targetUser = User::find($targetPetugasId);
                if ($targetUser && $targetUser->no_telepon) {
                    $this->kirimWa(
                        $targetUser->no_telepon,
                        "⚠️ *REVISI PENUGASAN CHECKPOINT* ⚠️\n\n" .
                        "Halo *{$targetUser->nama}*,\n" .
                        "Hasil pengerjaan unit *{$aset->no_sap}* ditolak/perlu diperbaiki.\n" .
                        "💬 Catatan: \"{$catatanTolak}\"\n\n" .
                        "Mohon cek poin yang belum di-ACC dan submit ulang di sistem.\n\n" .
                        "📌 *Cara merevisi:* buka menu *Aset Masuk*, cari data aset ini, lalu klik tombol *Checkpoint Tim*."
                    );
                }

                return redirect()->route('master_aset.index')->with('toast_warning', '⚠️ Verifikasi ditolak. Checkpoint dikembalikan kepada Tim Lapangan.');
            }
        });
    }

    public function destroy(int $id)
    {
        if (!in_array(Auth::user()->role, ['supervisor', 'admin'])) {
            return redirect()->route('master_aset.index')->with('toast_error', '🔒 Akses ditolak! Hanya Supervisor atau Admin yang berhak menghapus aset.');
        }

        return DB::transaction(function () use ($id) {
            $assignment = Assignment::lockForUpdate()->findOrFail($id);
            $asetId = $assignment->aset_id;
            $aset = Aset::lockForUpdate()->find($asetId);

            if (Schema::hasTable('master_lending_units')) {
                $inLendingPool = DB::table('master_lending_units')
                    ->where('aset_id', $asetId)
                    ->where('status', '!=', 'nonaktif')
                    ->exists();

                if ($inLendingPool) {
                    return redirect()->route('master_aset.index')
                        ->with('toast_error', '⛔ Aset ini sedang terdaftar di Pool Lending! Lepas unit dari Lending Pool sebelum menghapus.');
                }
            }

            if (Schema::hasTable('perpindahan_aset')) {
                DB::table('perpindahan_aset')->where('aset_id', $asetId)->delete();
            }

            $dokList = DokumentasiAset::where('aset_id', $asetId)->get();
            foreach ($dokList as $dok) {
                if (!empty($dok->url_foto) && Storage::disk('public')->exists($dok->url_foto)) {
                    Storage::disk('public')->delete($dok->url_foto);
                }
            }

            $qrDeletedCodes = [];
            if (Schema::hasTable('qr_pool')) {
                $qrQuery = DB::table('qr_pool')->where(function ($q) use ($asetId, $aset) {
                    $q->where('aset_id', $asetId);
                    if ($aset && !empty($aset->rfid_code)) {
                        $q->orWhere('kode_qr', $aset->rfid_code);
                    }
                });

                $qrDeletedCodes = $qrQuery->pluck('kode_qr')->toArray();
                $qrQuery->delete();
            }

            $qrInfo = !empty($qrDeletedCodes)
                ? ' dan QR Code [' . implode(', ', $qrDeletedCodes) . '] dihapus permanen'
                : '';

            if (Schema::hasTable('kpi_performance_logs')) {
                DB::table('kpi_performance_logs')->where('task_id', $id)->update(['task_id' => null]);
            }

            $noAsetTeks = $aset ? $aset->no_aset : ('#' . $asetId);

            $this->rekamActivityLog(
                'deleted',
                "Penghapusan permanen data aset [{$noAsetTeks}] oleh Supervisor/Admin",
                $id,
                [
                    'old' => [
                        'no_aset' => $noAsetTeks,
                        'no_sap' => $aset?->no_sap ?? '—',
                        'hostname' => $aset?->hostname ?? '—',
                    ]
                ]
            );

            DB::table('assignment_revision_logs')->where('assignment_id', $id)->delete();
            DB::table('assignment_checkpoints')->where('assignment_id', $id)->delete();
            $assignment->delete();

            DB::table('asset_attributes')->where('aset_id', $asetId)->delete();
            DB::table('dokumentasi_aset')->where('aset_id', $asetId)->delete();
            if (Schema::hasTable('master_lending_units')) {
                DB::table('master_lending_units')->where('aset_id', $asetId)->delete();
            }

            if ($aset) {
                $aset->delete();
            }

            return redirect()->route('master_aset.index')
                ->with('toast_warning', "🗑️ Data aset [{$noAsetTeks}]{$qrInfo} dan data alokasi berhasil dihapus permanen.");
        });
    }

    public function generateHostname(Request $request): JsonResponse
    {
        $rawJenis = trim((string) $request->input('prefix', $request->input('jenis', '')));
        $jenisNorm = strtolower($rawJenis);

        $prefixMap = [
            'laptop' => 'LAP',
            'notebook' => 'LAP',
            'ultrabook' => 'LAP',
            'macbook' => 'LAP',
            'komputer' => 'PC',
            'pc' => 'PC',
            'pc desktop' => 'PC',
            'desktop' => 'PC',
            'all in one' => 'AIO',
            'aio' => 'AIO',
            'monitor' => 'MON',
            'printer' => 'PRT',
            'scanner' => 'SCN',
            'ups' => 'UPS',
            'switch' => 'SWT',
            'switch hub' => 'SWT',
            'router' => 'RTR',
            'access point' => 'AP',
            'ap' => 'AP',
            'server' => 'SRV',
            'tablet' => 'TAB',
            'ipad' => 'TAB',
            'handphone' => 'HP',
            'smartphone' => 'HP',
            'cctv' => 'CAM',
            'proyektor' => 'PRJ',
            'projector' => 'PRJ',
            'barcode scanner' => 'BCS',
            'handheld' => 'HHD',
        ];

        if ($jenisNorm === '' || $jenisNorm === '__custom__') {
            $prefix = 'AST';
        } elseif (isset($prefixMap[$jenisNorm])) {
            $prefix = $prefixMap[$jenisNorm];
        } else {
            $matchedPrefix = null;
            foreach ($prefixMap as $keyword => $kodePrefix) {
                if (str_contains($jenisNorm, $keyword)) {
                    $matchedPrefix = $kodePrefix;
                    break;
                }
            }

            if ($matchedPrefix) {
                $prefix = $matchedPrefix;
            } else {
                $cleanChars = preg_replace('/[^A-Za-z0-9]/', '', $rawJenis);
                $prefix = strtoupper(substr($cleanChars, 0, 3)) ?: 'AST';
            }
        }

        $existingHostnames = Aset::where('hostname', 'like', "{$prefix}-%")
            ->pluck('hostname');

        $maxNumber = 0;
        foreach ($existingHostnames as $host) {
            if (preg_match('/^' . preg_quote($prefix, '/') . '-(\d+)$/i', trim((string) $host), $matches)) {
                $num = (int) $matches[1];
                if ($num > $maxNumber) {
                    $maxNumber = $num;
                }
            }
        }

        $nextNumber = $maxNumber + 1;
        $generated = sprintf('%s-%03d', $prefix, $nextNumber);

        return response()->json([
            'success' => true,
            'prefix' => $prefix,
            'hostname' => $generated,
        ]);
    }

    public function getHistory(int $id): JsonResponse
    {
        try {
            $assignment = Assignment::with([
                'aset.ptPemilik',
                'aset.attributes',
                'aset.dokumentasi'
            ])->find($id);

            if (!$assignment) {
                return response()->json([
                    'success' => false,
                    'message' => 'Data penugasan tidak ditemukan.'
                ], 404);
            }

            $asetData = null;
            $spekTeknis = [];

            if ($assignment->aset) {
                $aset = $assignment->aset;
                $attrsCollection = $aset->attributes ?? collect();

                $jenisAlat = $attrsCollection->firstWhere('attribute_name', 'jenis')->attribute_value ?? null;

                $asetData = [
                    'jenis_alat' => $jenisAlat ?? '—',
                    'no_sap' => $aset->no_sap ?? '—',
                    'no_aset' => $aset->no_aset ?? '—',
                    'hostname' => $aset->hostname ?? '—',
                    'nomor_ppa' => $aset->nomor_dokumen ?? '—',
                    'nomor_dokumen' => $aset->nomor_dokumen ?? '—',
                    'pt_pemilik' => $aset->ptPemilik->nama_pt ?? '—',
                    'tanggal_pembelian' => $this->tglBeliFmt(
                        $attrsCollection->firstWhere('attribute_name', 'tanggal_pembelian')->attribute_value ?? null,
                        $attrsCollection->firstWhere('attribute_name', 'tahun_pembelian')->attribute_value ?? null
                    ),
                    'rfid_code' => $aset->rfid_code ?? 'Belum Terbit',
                    'status' => $aset->status ?? 'draft',
                ];

                $rawAttributes = $attrsCollection
                    ->whereNotIn('attribute_name', ['catatan_supervisor', 'keterangan', 'tanggal_pembelian'])
                    ->sortBy('attribute_name');

                foreach ($rawAttributes as $attr) {
                    $spekTeknis[] = [
                        'key' => $attr->attribute_name,
                        'label' => $this->mapSpekLabel($attr->attribute_name),
                        'value' => $attr->attribute_value ?? '—',
                    ];
                }
            }

            $dokumentasi = ($assignment->aset && $assignment->aset->dokumentasi)
                ? $assignment->aset->dokumentasi->where('jenis_dokumentasi', 'input_aset')->whereNotNull('url_foto')->where('url_foto', '!=', '')->first()
                : null;

            $logs = [];

            $waktuAwal = $assignment->assigned_at ?? $assignment->created_at;
            if (!empty($waktuAwal) && strtotime($waktuAwal) !== false) {
                $senderUser = DB::table('users')->where('id', $assignment->assigned_by)->first();
                $namaSender = $senderUser->nama ?? $senderUser->name ?? 'Officer';

                $logs[] = [
                    'status_activity' => 'TAHAP 1: DATA ADMINISTRASI & PENERIMA DIINPUT',
                    'formatted_time' => date('d M Y H:i', strtotime($waktuAwal)),
                    'actor_name' => $namaSender,
                    'notes' => 'Identitas awal aset & alokasi pemegang berhasil didaftarkan.',
                    '_sort_time' => strtotime($waktuAwal),
                ];
            }

            $statusMap = [
                'draft' => 'DISIMPAN SEBAGAI DRAFT',
                'submit_officer' => 'TAHAP 1: SUBMIT DATA & ALOKASI',
                'approval_acc' => 'DISETUJUI SUPERVISOR',
                'approval_revisi' => 'DIKEMBALIKAN UNTUK REVISI',
                'assign_tim' => 'PENUGASAN DIKIRIM KE TIM',
                'reassign_tim' => 'PENUGASAN DIALIHKAN KE TEKNISI LAIN',
                'edit_checkpoint' => 'PERUBAHAN DAFTAR CHECKPOINT TIM',
                'edit_penugasan' => 'PEMBARUAN INSTRUKSI & CHECKPOINT TUGAS',
                'submit_checkpoint' => 'TAHAP 2: CHECKPOINT DISUBMIT TIM',
                'verifikasi_acc' => 'VERIFIKASI FINAL — TERDISTRIBUSI',
                'verifikasi_tolak' => 'VERIFIKASI DITOLAK — ULANGI CHECKPOINT',
                'edit_aset' => 'PERUBAHAN DATA PENDAFTARAN ASET',
            ];
            $revisionLogs = DB::table('assignment_revision_logs')
                ->where('assignment_id', $id)
                ->orderBy('created_at', 'asc')
                ->get();

            $batasAwal = !empty($assignment->created_at) ? strtotime($assignment->created_at) - 60 : 0;

            foreach ($revisionLogs as $rlog) {
                $waktuLog = (!empty($rlog->created_at) && strtotime($rlog->created_at) !== false) ? strtotime($rlog->created_at) : 0;
                if ($batasAwal > 0 && $waktuLog > 0 && $waktuLog < $batasAwal) {
                    continue;
                }
                $formattedTime = $waktuLog > 0 ? date('d M Y H:i', $waktuLog) : '—';
                $catatanText = $rlog->catatan ?? '-';

                if ($rlog->action_type === 'verifikasi_tolak' && !empty($rlog->checkpoints_snapshot)) {
                    $snapshot = json_decode($rlog->checkpoints_snapshot, true);
                    if (is_array($snapshot)) {
                        $poinGagal = [];
                        foreach ($snapshot as $cp) {
                            $namaP = $cp['nama_poin'] ?? ($cp->nama_poin ?? null);
                            if ($namaP) {
                                $poinGagal[] = '❌ ' . $namaP;
                            }
                        }
                        if (!empty($poinGagal)) {
                            $catatanText .= ' | Gagal: ' . implode(', ', $poinGagal);
                        }
                    }
                }

                $logs[] = [
                    'status_activity' => $statusMap[$rlog->action_type] ?? strtoupper(str_replace('_', ' ', $rlog->action_type)),
                    'formatted_time' => $formattedTime,
                    'actor_name' => $rlog->actor_nama ?? 'Sistem',
                    'notes' => $catatanText,
                    '_sort_time' => $waktuLog,
                ];
            }

            usort($logs, fn($a, $b) => ($a['_sort_time'] ?? 0) <=> ($b['_sort_time'] ?? 0));
            foreach ($logs as &$l) {
                unset($l['_sort_time']);
            }

            return response()->json([
                'success' => true,
                'aset' => $asetData,
                'spek_teknis' => $spekTeknis,
                'kondisi' => $this->normalisasiKondisi($dokumentasi->kondisi ?? null),
                'keterangan' => $dokumentasi->keterangan ?? null,
                'logs' => $logs,
            ]);
        } catch (\Throwable $e) {
            Log::error("API Task History Error [ID: {$id}]: " . $e->getMessage() . " in " . $e->getFile() . ":" . $e->getLine());
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

    public function getSpesifikasi(int $id): JsonResponse
    {
        $assignment = Assignment::with([
            'aset.ptPemilik',
            'aset.attributes',
            'aset.dokumentasi',
            'sender',
            'receiver',
            'checkpoints'
        ])->findOrFail($id);

        if (!$assignment->aset) {
            return response()->json([
                'aset' => null,
                'attr_map' => [],
                'attributes' => [],
                'photos' => [],
                'officer_nama' => '—',
                'officer_email' => '—',
                'teknisi_nama' => '—',
                'teknisi_email' => '—',
            ]);
        }

        $aset = $assignment->aset;

        $excludedKeys = ['catatan_supervisor'];
        $rawAttributes = ($aset->attributes ?? collect())
            ->whereNotIn('attribute_name', $excludedKeys)
            ->sortBy('attribute_name');

        $attrMap = [];
        foreach ($rawAttributes as $attr) {
            $key = trim($attr->attribute_name);
            $val = $attr->attribute_value ?? '';
            $attrMap[$key] = $val;

            $keyLower = strtolower($key);
            if ($keyLower !== $key) {
                $attrMap[$keyLower] = $val;
            }
        }

        $identityFields = [
            'no_aset' => $aset->no_aset,
            'no_sap' => $aset->no_sap,
            'hostname' => $aset->hostname,
            'nomor_ppa' => $aset->nomor_dokumen,
            'nomor_dokumen' => $aset->nomor_dokumen,
            'rfid_code' => $aset->rfid_code,
        ];
        foreach ($identityFields as $k => $v) {
            if (!isset($attrMap[$k]) && $v !== null) {
                $attrMap[$k] = $v;
            }
        }

        $attributes = $rawAttributes->map(fn($attr) => [
            'attribute_name' => trim($attr->attribute_name),
            'attribute_value' => $attr->attribute_value ?? '',
            'attribute_label' => $this->mapSpekLabel(trim($attr->attribute_name)),
        ])->values();

        $dokumentasi = ($aset->dokumentasi ?? collect())
            ->where('jenis_dokumentasi', 'input_aset')
            ->first();

        $fotos = ($aset->dokumentasi ?? collect())
            ->where('jenis_dokumentasi', 'input_aset')
            ->pluck('url_foto')
            ->filter()
            ->filter(fn($path) => !empty($path) && Storage::disk('public')->exists($path))
            ->map(fn($path) => asset('storage/' . $path))
            ->values()
            ->toArray();

        $supervisorLog = DB::table('assignment_revision_logs')
            ->where('assignment_id', $id)
            ->whereIn('action_type', ['assign_tim', 'reassign_tim'])
            ->latest('id')
            ->first();

        if ($supervisorLog && !empty($supervisorLog->actor_nama)) {
            $namaPemberiTugas = $supervisorLog->actor_nama;
        } else {
            $spvUser = User::whereIn('role', ['supervisor', 'admin'])->orderBy('id')->first();
            $namaPemberiTugas = $spvUser->nama ?? $spvUser->name ?? 'Supervisor';
        }

        $officer = $assignment->sender;
        if (!$officer && $assignment->assigned_by) {
            $officer = DB::table('users')->where('id', $assignment->assigned_by)->first();
        }
        if (!$officer && !empty($aset->created_by)) {
            $officer = DB::table('users')->where('id', $aset->created_by)->first();
        }

        $officerNama = $officer->nama ?? $officer->name ?? 'Officer';
        $officerEmail = $officer->email ?? $officer->user_email ?? $officer->username ?? '—';
        if (empty(trim((string) $officerEmail))) {
            $officerEmail = '—';
        }

        $teknisi = $assignment->receiver;
        if (!$teknisi && $assignment->assigned_to) {
            $teknisi = DB::table('users')->where('id', $assignment->assigned_to)->first();
        }

        $teknisiNama = $teknisi->nama ?? $teknisi->name ?? '—';
        $teknisiEmail = $teknisi->email ?? $teknisi->user_email ?? $teknisi->username ?? '—';
        if (empty(trim((string) $teknisiEmail))) {
            $teknisiEmail = '—';
        }

        $waktuAwal = $assignment->assigned_at ?? $assignment->created_at;
        $formattedWaktu = (!empty($waktuAwal) && strtotime($waktuAwal) !== false)
            ? date('d M Y H:i', strtotime($waktuAwal))
            : '—';

        return response()->json([
            'assignment_id' => $assignment->id,
            'assigned_to' => $assignment->assigned_to,
            'status' => $assignment->status,
            'deskripsi' => $assignment->deskripsi ?? 'Periksa kelayakan fisik dan selesaikan semua checklist tugas.',
            'pemberi_tugas' => $namaPemberiTugas,
            'officer_nama' => $officerNama,
            'officer_email' => $officerEmail,
            'teknisi_nama' => $teknisiNama,
            'teknisi_email' => $teknisiEmail,
            'waktu_penugasan' => $formattedWaktu,
            'checkpoints' => $assignment->checkpoints,
            'photos' => $fotos,
            'aset' => [
                'id' => $aset->id,
                'no_sap' => $aset->no_sap ?? '',
                'no_aset' => $aset->no_aset ?? '',
                'hostname' => $aset->hostname ?? '',
                'nomor_ppa' => $aset->nomor_dokumen ?? '',
                'nomor_dokumen' => $aset->nomor_dokumen ?? '',
                'pt_pemilik_id' => $aset->pt_pemilik_id ?? null,
                'pt_pemilik' => $aset->ptPemilik->nama_pt ?? null,
                'tanggal_pembelian' => $this->tglBeliRaw($attrMap['tanggal_pembelian'] ?? null),
                'tanggal_pembelian_fmt' => $this->tglBeliFmt($attrMap['tanggal_pembelian'] ?? null, $attrMap['tahun_pembelian'] ?? null),
                'status' => $aset->status ?? 'draft',
                'rfid_code' => $aset->rfid_code ?? '',
            ],
            'kondisi' => $this->normalisasiKondisi($dokumentasi->kondisi ?? null),
            'keterangan' => $dokumentasi->keterangan ?? null,
            'attributes' => $attributes,
            'attr_map' => $attrMap,
        ]);
    }

    public function liveSearch(Request $request): JsonResponse
    {
        $query = Assignment::with([
            'aset.attributes',
            'aset.ptPemilik',
            'aset.dokumentasi',
            'sender',
            'receiver',
            'checkpoints'
        ])
            ->whereIn('jenis_tugas', ['input_officer', 'direct_input', 'input_baru']);

        if ($request->filled('filter_pt')) {
            $ptId = $request->filter_pt;
            $query->whereHas('aset', function ($q) use ($ptId) {
                $q->where('pt_pemilik_id', $ptId);
            });
        }

        if ($request->filled('filter_status')) {
            $query->where('status', $request->filter_status);
        }

        if ($request->filled('filter_jenis')) {
            $jenis = strtolower(trim($request->filter_jenis));
            $query->whereHas('aset.attributes', function ($q) use ($jenis) {
                $q->where('attribute_name', 'jenis')
                    ->whereRaw('LOWER(attribute_value) LIKE ?', ["%{$jenis}%"]);
            });
        }

        if ($request->filled('keyword')) {
            $search = '%' . trim($request->keyword) . '%';
            $query->where(function ($q) use ($search) {
                $q->where('deskripsi', 'like', $search)
                    ->orWhereHas('sender', fn($sq) => $sq->where('nama', 'like', $search))
                    ->orWhereHas('receiver', fn($rq) => $rq->where('nama', 'like', $search))
                    ->orWhereHas('aset', function ($aq) use ($search) {
                        $aq->where('no_aset', 'like', $search)
                            ->orWhere('no_sap', 'like', $search)
                            ->orWhere('hostname', 'like', $search)
                            ->orWhere('nomor_dokumen', 'like', $search)
                            ->orWhere('rfid_code', 'like', $search)
                            ->orWhereHas('ptPemilik', fn($ptQ) => $ptQ->where('nama_pt', 'like', $search));
                    })
                    ->orWhereHas('aset.attributes', fn($atq) => $atq->whereIn('attribute_name', ['nama_pengguna', 'departemen', 'sub_departemen', 'lokasi_ruang', 'ruangan', 'nomor_ppa'])
                        ->where('attribute_value', 'like', $search));
            });
        }

        $perPage = (int) $request->input('per_page', 25);
        $paginated = $query->latest()->paginate($perPage);

        $actorMap = $this->mapActorLogs($paginated->getCollection()->pluck('id')->all());

        $transformed = $paginated->getCollection()->map(function ($task) use ($actorMap) {
            $aset = $task->aset;
            $attrs = $aset ? $aset->attributes : collect();

            $jenisBarang = $attrs->where('attribute_name', 'jenis')->first()?->attribute_value
                ?? $aset?->jenis_alat
                ?? '';

            $pemakai = $attrs->where('attribute_name', 'nama_pengguna')->first()?->attribute_value ?? '—';
            $dept = $attrs->where('attribute_name', 'departemen')->first()?->attribute_value ?? '—';
            $subDept = $attrs->where('attribute_name', 'sub_departemen')->first()?->attribute_value ?? '';
            $lokasi = $attrs->where('attribute_name', 'lokasi_ruang')->first()?->attribute_value ?? '—';
            $ruang = $attrs->where('attribute_name', 'ruangan')->first()?->attribute_value ?? '';

            $photos = ($aset && $aset->relationLoaded('dokumentasi'))
                ? $aset->dokumentasi->where('jenis_dokumentasi', 'input_aset')
                    ->whereNotNull('url_foto')
                    ->where('url_foto', '!=', '')
                    ->filter(fn($f) => !empty($f->url_foto) && Storage::disk('public')->exists($f->url_foto))
                    ->pluck('url_foto')
                    ->map(fn($f) => asset('storage/' . $f))
                    ->values()
                    ->toArray()
                : [];

            return [
                'id' => $task->id,
                'deskripsi' => $task->deskripsi,
                'status' => $task->status,
                'progress' => $task->progress_percent ?? 0,
                'assigned_by' => $task->assigned_by,
                'assigned_to' => $task->assigned_to,
                'petugas' => $task->receiver?->nama ?? '—',
                'sender_nama' => $task->sender?->nama ?? 'Officer',
                'no_aset' => $aset?->no_aset ?? '—',
                'no_sap' => $aset?->no_sap ?? '—',
                'nomor_ppa' => $aset?->nomor_dokumen ?? ($attrs->where('attribute_name', 'nomor_ppa')->first()?->attribute_value ?? '—'),
                'rfid_code' => $aset?->rfid_code ?? null,
                'tanggal_pembelian' => $this->tglBeliFmt(
                    $attrs->where('attribute_name', 'tanggal_pembelian')->first()?->attribute_value,
                    $attrs->where('attribute_name', 'tahun_pembelian')->first()?->attribute_value
                ),
                'pt_pemilik' => $aset?->ptPemilik?->nama_pt ?? null,
                'jenis' => $jenisBarang,
                'pemakai' => $pemakai,
                'departemen' => $dept . ($subDept ? ' - ' . $subDept : ''),
                'lokasi' => $lokasi,
                'ruangan' => $ruang,
                'photos' => $photos,
                'checkpoints' => $task->checkpoints ?? [],
                'submit_by' => $actorMap[$task->id]['submit_officer']['nama'] ?? ($task->sender?->nama ?? null),
                'submit_at' => $actorMap[$task->id]['submit_officer']['at'] ?? null,
                'acc_by' => $actorMap[$task->id]['assign_tim']['nama'] ?? null,
                'acc_at' => $actorMap[$task->id]['assign_tim']['at'] ?? null,
                'checkpoint_by' => $actorMap[$task->id]['submit_checkpoint']['nama'] ?? null,
                'checkpoint_at' => $actorMap[$task->id]['submit_checkpoint']['at'] ?? null,
                'verifikasi_by' => $actorMap[$task->id]['verifikasi_acc']['nama'] ?? null,
                'verifikasi_at' => $actorMap[$task->id]['verifikasi_acc']['at'] ?? null,
            ];
        });

        return response()->json([
            'data' => $transformed,
            'current_page' => $paginated->currentPage(),
            'last_page' => $paginated->lastPage(),
            'total' => $paginated->total(),
            'from' => $paginated->firstItem(),
            'to' => $paginated->lastItem(),
            'per_page' => $paginated->perPage(),
        ]);
    }

    private function sinkronkanQrPoolOtomatis(): void
    {
        if (!Schema::hasTable('qr_pool') || !Schema::hasTable('aset')) {
            return;
        }

        $qrBentrok = DB::table('qr_pool as qp')
            ->join('aset as a', DB::raw('UPPER(TRIM(qp.kode_qr))'), '=', DB::raw('UPPER(TRIM(a.rfid_code))'))
            ->where('qp.status', 'kosong')
            ->whereNotNull('a.rfid_code')
            ->where('a.rfid_code', '!=', '')
            ->select('qp.id as qr_id', 'a.id as aset_id')
            ->get();

        foreach ($qrBentrok as $row) {
            DB::table('qr_pool')
                ->where('id', $row->qr_id)
                ->update([
                    'status' => 'terisi',
                    'aset_id' => $row->aset_id,
                    'updated_at' => now(),
                ]);
        }
    }
}
