<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

class AssetMigrationSeeder extends Seeder
{
    /** Cache nama_lokasi => id, supaya tidak query berulang untuk lokasi yang sama */
    private array $lokasiCache = [];

    /** Cache nama_departemen => id, supaya tidak query berulang untuk departemen yang sama */
    private array $departemenCache = [];

    /**
     * Pemetaan kolom "*_cleaned" -> attribute_name, khusus per kategori (jenis, huruf kecil).
     * Kalau kategori tidak terdaftar di sini, dipakai $defaultCleanedMap sebagai fallback.
     */
    private array $categoryCleanedMap = [
        'printer' => [
            'metode_cleaned' => 'jenis_printer',
            'color_cleaned'  => 'warna_monokrom',
        ],
        'komputer' => [
            'processor_cleaned' => 'spec_processor',
            'ram_cleaned'       => 'spec_ram',
            'hdd_cleaned'       => 'spec_storage',
        ],
        'notebook' => [
            'processor_cleaned' => 'spec_processor',
            'ram_cleaned'       => 'spec_ram',
            'hdd_cleaned'       => 'spec_storage',
        ],
        'monitor' => [
            'layar_cleaned' => 'spec_ukuran_layar',
        ],
        'switch hub' => [
            'port_cleaned'  => 'jumlah_port',
            'speed_cleaned' => 'kecepatan_port',
        ],
        'switch' => [
            'port_cleaned'  => 'jumlah_port',
            'speed_cleaned' => 'kecepatan_port',
        ],
    ];

    /** Fallback kalau kategori tidak ada di $categoryCleanedMap di atas */
    private array $defaultCleanedMap = [
        'processor_cleaned' => 'processor',
        'ram_cleaned'       => 'ram',
        'hdd_cleaned'       => 'hdd',
        'layar_cleaned'     => 'layar',
        'metode_cleaned'    => 'metode',
        'color_cleaned'     => 'warna',
        'port_cleaned'      => 'port',
        'speed_cleaned'     => 'speed',
    ];

    public function run(): void
    {
        DB::disableQueryLog();
        ini_set('memory_limit', '512M');
        set_time_limit(0);

        $pathAssets = database_path('seeders/asset_cleaned.csv');

        if (!File::exists($pathAssets)) {
            $this->command->error("File CSV tidak ditemukan di database/seeders/asset_cleaned.csv");
            return;
        }

        $defaultUserId = DB::table('users')->whereIn('role', ['admin', 'supervisor'])->value('id')
            ?? DB::table('users')->value('id')
            ?? 1;

        $defaultPtPemilikId = DB::table('master_pt_pemilik')->where('is_active', true)->orderBy('id')->value('id')
            ?? DB::table('master_pt_pemilik')->value('id');

        if (!$defaultPtPemilikId) {
            $this->command->error("Tidak ada data di master_pt_pemilik. Isi tabel master_pt_pemilik terlebih dahulu sebelum migrasi.");
            return;
        }

        DB::statement('SET FOREIGN_KEY_CHECKS=0;');

        try {
            $this->command->info("Mengimpor data aset, spesifikasi, & distribusi dari asset_cleaned.csv...");

            $file = fopen($pathAssets, 'r');

            // 🟡 Delimiter file ini TAB, bukan koma.
            $header = fgetcsv($file, 0, "\t");

            // 🟡 Bersihkan BOM (Byte Order Mark) UTF-8 & trim spasi di setiap nama kolom header.
            $header = array_map(function ($h) {
                $h = preg_replace('/^\xEF\xBB\xBF/', '', (string) $h);
                return trim($h);
            }, $header);

            $expectedCols = count($header);
            $rowNumber    = 1; // baris 1 = header
            $counter      = 0; // penomoran urut khusus baris data (untuk label AST-OLD & dedupe)

            $seenNoAset = [];
            $seenNoSap  = [];

            $skippedRows     = [];
            $totalAset       = 0;
            $totalDistribusi = 0;

            while (($row = fgetcsv($file, 0, "\t")) !== false) {
                $rowNumber++;

                if ($row === [null]) {
                    continue;
                }

                if (count($row) !== $expectedCols) {
                    $skippedRows[] = [
                        'baris'        => $rowNumber,
                        'jumlah_kolom' => count($row),
                        'diharapkan'   => $expectedCols,
                        'cuplikan'     => mb_substr(implode(' | ', array_map(fn($v) => (string) $v, $row)), 0, 120),
                    ];
                    continue;
                }

                $counter++;
                $data = array_combine($header, $row);

                $rfidCode = !empty($data['kode']) ? trim((string) $data['kode']) : null;

                // Tangani no_aset kosong & duplikat (pakai nomor urut baris, bukan id lama yg sudah tidak ada)
                $rawNoAset = (!empty($data['noasset']) && trim($data['noasset']) !== '')
                    ? trim($data['noasset'])
                    : 'AST-OLD-' . str_pad((string) $counter, 6, '0', STR_PAD_LEFT);

                if (isset($seenNoAset[$rawNoAset])) {
                    $rawNoAset .= '-' . $counter;
                }
                $seenNoAset[$rawNoAset] = true;

                $rawNoSap = (!empty($data['nosap']) && trim($data['nosap']) !== '')
                    ? trim($data['nosap'])
                    : null;

                if ($rawNoSap !== null) {
                    if (isset($seenNoSap[$rawNoSap])) {
                        $rawNoSap .= '-' . $counter;
                    }
                    $seenNoSap[$rawNoSap] = true;
                }

                $dept     = trim($data['dept']     ?? '');
                $pengguna = trim($data['pengguna'] ?? '');
                $lokasi   = trim($data['lokasi']   ?? '');
                $ruang    = trim($data['ruang']    ?? '');
                $adaDistribusi = ($dept !== '' || $pengguna !== '' || $lokasi !== '' || $ruang !== '');

                // ── 1. INSERT ASET (id auto-increment dari DB) ──────────────
                $asetId = DB::table('aset')->insertGetId([
                    'no_sap'        => $rawNoSap,
                    'no_aset'       => $rawNoAset,
                    'rfid_code'     => $rfidCode,
                    'hostname'      => null,
                    'nomor_garansi' => null,
                    'nomor_dokumen' => null,
                    'pt_pemilik_id' => $defaultPtPemilikId,
                    'status'        => $adaDistribusi ? 'terdistribusi' : 'ready',
                    'is_siap_distribusi' => !$adaDistribusi,
                    'created_by'    => $defaultUserId,
                    'created_at'    => now(),
                    'updated_at'    => now(),
                ]);

                // ── 2. QR POOL ───────────────────────────────────────────────
                if ($rfidCode) {
                    DB::table('qr_pool')->upsert([
                        'kode_qr'      => $rfidCode,
                        'aset_id'      => $asetId,
                        'status'       => 'terisi',
                        'generated_by' => $defaultUserId,
                        'created_at'   => now(),
                        'updated_at'   => now(),
                    ], ['kode_qr'], ['aset_id', 'status', 'generated_by', 'updated_at']);
                }

                // ── 3. ASSIGNMENT "direct_input" (registrasi unit) ────────────
                DB::table('assignments')->insert([
                    'aset_id'            => $asetId,
                    'assigned_by'        => $defaultUserId,
                    'assigned_to'        => $defaultUserId,
                    'jenis_tugas'        => 'direct_input',
                    'status'             => 'selesai',
                    'deskripsi'          => 'Migrasi Data Existing Aset: ' . trim(($data['brand'] ?? '') . ' ' . ($data['tipe'] ?? ($data['jenis'] ?? 'Device'))),
                    'progress_percent'   => 100,
                    'assigned_at'        => now(),
                    'confirmed_at'       => now(),
                    'completed_at'       => now(),
                    'response_time_logs' => 0,
                    'created_at'         => now(),
                    'updated_at'         => now(),
                ]);

                // ── 4. ATRIBUT SPESIFIKASI (EAV) ──────────────────────────────
                $jenisRaw   = trim($data['jenis'] ?? '');
                $jenisLower = strtolower($jenisRaw);

                $attrsBatch = [];
                if ($jenisRaw !== '') {
                    $attrsBatch[] = ['attribute_name' => 'jenis', 'attribute_value' => $jenisRaw];
                }
                if (!empty($data['brand'])) {
                    $attrsBatch[] = ['attribute_name' => 'brand', 'attribute_value' => trim($data['brand'])];
                }
                if (!empty($data['tipe'])) {
                    $attrsBatch[] = ['attribute_name' => 'tipe', 'attribute_value' => trim($data['tipe'])];
                }

                $mapUntukKategori = $this->categoryCleanedMap[$jenisLower] ?? [];

                foreach ($this->defaultCleanedMap as $kolomCleaned => $fallbackAttrName) {
                    $nilai = trim($data[$kolomCleaned] ?? '');
                    if ($nilai === '' || strtoupper($nilai) === 'NAN') continue;

                    $attrName = $mapUntukKategori[$kolomCleaned] ?? $fallbackAttrName;
                    $attrsBatch[] = ['attribute_name' => $attrName, 'attribute_value' => $nilai];
                }

                if (!empty($attrsBatch)) {
                    DB::table('asset_attributes')->insert(array_map(fn($a) => [
                        'aset_id'         => $asetId,
                        'attribute_name'  => $a['attribute_name'],
                        'attribute_value' => $a['attribute_value'],
                        'created_at'      => now(),
                        'updated_at'      => now(),
                    ], $attrsBatch));
                }

                // ── 5. DISTRIBUSI (kalau ada info dept/pengguna/lokasi/ruang) ──
                if ($adaDistribusi) {
                    $masterLokasiId = $this->findOrCreateLokasi($lokasi);
                    $masterDeptId   = $this->findOrCreateDepartemen($dept);

                    $namaPenerimaFinal = $pengguna !== '' ? $pengguna : '—';
                    $deptFinal         = $dept !== '' ? $dept : '—';
                    $lokasiFinal       = $lokasi !== '' ? $lokasi : '—';

                    $distribusiAssignmentId = DB::table('assignments')->insertGetId([
                        'aset_id'            => $asetId,
                        'assigned_by'        => $defaultUserId,
                        'assigned_to'        => $defaultUserId,
                        'jenis_tugas'        => 'distribusi_divisi',
                        'status'             => 'selesai_acc',
                        'deskripsi'          => 'Migrasi Data Distribusi Existing: unit kepada ' . $namaPenerimaFinal . ' (' . $deptFinal . ')',
                        'progress_percent'   => 100,
                        'confirmed_at'       => now(),
                        'catatan_supervisor' => 'Migrasi data distribusi lama (data existing sebelum sistem berjalan).',
                        'created_at'         => now(),
                        'updated_at'         => now(),
                    ]);

                    DB::table('perpindahan_aset')->insert([
                        'aset_id'              => $asetId,
                        'assignment_id'        => $distribusiAssignmentId,
                        'kurir_id'             => $defaultUserId,
                        'master_lokasi_id'     => $masterLokasiId,
                        'master_departemen_id' => $masterDeptId,
                        'no_edoc_referensi'    => null,
                        'nama_penerima'        => $namaPenerimaFinal,
                        'departemen'           => $deptFinal,
                        'sub_departemen'       => null,
                        'lokasi_ruang'         => $ruang !== '' ? $ruang : $lokasiFinal,
                        'keterangan_lapangan'  => 'Data migrasi dari sistem lama.',
                        'url_foto_bukti'       => null,
                        'created_at'           => now(),
                        'updated_at'           => now(),
                    ]);

                    $totalDistribusi++;
                }

                $totalAset++;
            }

            fclose($file);

            $this->command->info("-> {$totalAset} aset berhasil diimpor ({$totalDistribusi} di antaranya punya data distribusi).");

            if (!empty($skippedRows)) {
                $this->command->warn(count($skippedRows) . " baris dilewati karena jumlah kolom tidak sesuai:");
                foreach ($skippedRows as $sr) {
                    $this->command->warn("  - Baris {$sr['baris']}: {$sr['jumlah_kolom']} kolom (harusnya {$sr['diharapkan']}) | {$sr['cuplikan']}...");
                }
            }

            $this->command->info("SEMUA PROSES MIGRASI SELESAI DENGAN SUKSES!");

        } catch (\Exception $e) {
            $this->command->error("Terjadi kendala: " . $e->getMessage());
        } finally {
            DB::statement('SET FOREIGN_KEY_CHECKS=1;');
        }
    }

    private function findOrCreateLokasi(string $nama): ?int
    {
        if ($nama === '') {
            return null;
        }
        if (array_key_exists($nama, $this->lokasiCache)) {
            return $this->lokasiCache[$nama];
        }

        $id = DB::table('master_lokasi')->where('nama_lokasi', $nama)->value('id');
        if (!$id) {
            $id = DB::table('master_lokasi')->insertGetId([
                'nama_lokasi' => $nama,
                'is_active'   => true,
                'created_at'  => now(),
                'updated_at'  => now(),
            ]);
        }

        return $this->lokasiCache[$nama] = $id;
    }

    private function findOrCreateDepartemen(string $nama): ?int
    {
        if ($nama === '') {
            return null;
        }
        if (array_key_exists($nama, $this->departemenCache)) {
            return $this->departemenCache[$nama];
        }

        $id = DB::table('master_departemen')->where('nama_departemen', $nama)->value('id');
        if (!$id) {
            $id = DB::table('master_departemen')->insertGetId([
                'nama_departemen' => $nama,
                'is_active'       => true,
                'created_at'      => now(),
                'updated_at'      => now(),
            ]);
        }

        return $this->departemenCache[$nama] = $id;
    }
}