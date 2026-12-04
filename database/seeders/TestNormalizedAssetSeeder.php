<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use App\Models\Aset;
use App\Models\Assignment;
use App\Models\MasterPtPemilik;
use App\Models\MasterDepartemen;
use App\Models\MasterSubDepartemen;
use App\Models\MasterLokasi;
use App\Models\MasterRuangan;
use App\Models\MasterBrand;
use App\Models\MasterAssetCategory;

/**
 * Seeder TAMBAHAN untuk file Test_Normalized_Asset_Master.xlsx
 * (hasil normalize_test.py, 36 kolom: 35 kolom urutan Asset_Master_Vismilak_Matched_Spek + PT Pemilik).
 *
 * Kolom ke-36 "PT Pemilik" menentukan pt_pemilik_id (PT Gawih Jaya / PT Gelora Djaja); bila kosong dipakai PT default GD.
 * Hanya sheet "Asset Master Format" (data bersih: Notebook + Monitor) yang dimasukkan.
 * Sheet "Data Ganda" sengaja TIDAK di-seed. Kolom Nomor SAP / No Accounting yang kosong dibiarkan:
 * no_aset otomatis memakai Nomor IT, no_sap dibiarkan null.
 *
 * Berbeda dengan LegacyMatchedAssetSeeder, seeder ini TIDAK mengosongkan tabel apa pun.
 * Data hanya DITAMBAH. Aset yang sudah ada di database (no_aset, Nomor IT/rfid_code, atau Nomor SAP sama)
 * dianggap ganda: dilewati dan dilaporkan lengkap, TIDAK ditimpa. Aman dijalankan ulang.
 *
 * Jalankan:  php artisan db:seed --class=TestNormalizedAssetSeeder
 */
class TestNormalizedAssetSeeder extends Seeder
{
    /** ID role admin di tabel roles */
    private const ADMIN_ROLE_ID = 9;

    /**
     * true  = baris yang kode IT-nya (rfid_code) sudah dipakai aset LAIN dilewati dan dilaporkan.
     * false = tetap dimasukkan (hanya aman bila kolom rfid_code tidak unik).
     */
    private const SKIP_RFID_BENTROK = true;

    /**
     * false = aset yang no_aset-nya sudah ada di database dilewati (tidak ditimpa).
     * true  = perilaku lama: data aset & atributnya ditimpa (updateOrCreate).
     */
    private const TIMPA_YANG_ADA = false;

    /**
     * true = untuk aset lama yang dilewati (no_aset sudah ada), hanya kolom pt_pemilik_id yang disesuaikan
     * dengan kolom "PT Pemilik" di Excel. Kolom lain tidak disentuh. Dipakai untuk memperbaiki aset yang
     * dulu masuk semua ke PT default.
     */
    private const PERBARUI_PT_ASET_LAMA = true;

    /** Kolom Excel (indeks) => attribute_name di asset_attributes. */
    private function kolomAtribut(): array
    {
        return [
            13 => 'spec_processor',   14 => 'spec_ram',          15 => 'spec_storage',
            16 => 'spec_vga',         17 => 'spec_ukuran_layar', 18 => 'spec_resolusi',
            19 => 'spec_refresh_rate', 20 => 'spec_jenis_panel', 21 => 'spec_port',
            22 => 'spec_psu',         23 => 'spec_sistem_operasi',
            24 => 'jenis_printer',    25 => 'warna_monokrom',    26 => 'konektivitas',
            27 => 'jumlah_port',      28 => 'kecepatan_port',    29 => 'managed_unmanaged',
            30 => 'poe',              31 => 'kapasitas_daya',    32 => 'baterai',
            33 => 'serial_number',
        ];
    }

    /** Nama PT di kolom "PT Pemilik" (kolom ke-36) => kode_pt untuk master_pt_pemilik. */
    private const PT_KODE = [
        'pt gelora djaja' => 'GD',
        'pt gawih jaya'   => 'GJ',
    ];

    private array $ptCache = [];

    /** Kolom tanggal pembelian di tabel aset (dipakai bila ada, urut prioritas). */
    private const KOLOM_TANGGAL_BELI = ['tanggal_pembelian', 'tgl_pembelian', 'tanggal_perolehan', 'tanggal_beli'];

    /** Tanggal dari sel Excel (serial angka, objek tanggal, atau teks) menjadi 'Y-m-d'; null bila kosong/tidak terbaca. */
    private function parseTanggal($v): ?string
    {
        if ($v === null || $v === '' || $v === '—') {
            return null;
        }
        try {
            if ($v instanceof \DateTimeInterface) {
                return $v->format('Y-m-d');
            }
            if (is_numeric($v) && $v > 20000 && $v < 80000) {          // serial tanggal Excel
                return \PhpOffice\PhpSpreadsheet\Shared\Date::excelToDateTimeObject($v)->format('Y-m-d');
            }

            return \Carbon\Carbon::parse(trim((string) $v))->format('Y-m-d');
        } catch (\Throwable $e) {
            return null;
        }
    }

    /**
     * PT pemilik dari kolom "PT Pemilik". Dicocokkan dengan master_pt_pemilik.nama_pt (tidak peka huruf);
     * bila belum ada dibuat baru. Bila kolom kosong, dipakai PT default (GD).
     */
    private function ptDariBaris(?string $nama, $ptDefault)
    {
        $nama = $this->bersihkanNilai($nama);
        if ($nama === null) {
            return $ptDefault;
        }
        $k = mb_strtolower($nama);
        if (!isset($this->ptCache[$k])) {
            $ada = MasterPtPemilik::whereRaw('LOWER(nama_pt) = ?', [$k])->first();
            if (!$ada) {
                $kode = self::PT_KODE[$k] ?? strtoupper(substr(preg_replace('/[^A-Za-z0-9]/', '', $nama), 0, 5));
                $ada  = MasterPtPemilik::firstOrCreate(['kode_pt' => $kode], ['nama_pt' => $nama, 'is_active' => true]);
            }
            $this->ptCache[$k] = $ada;
        }

        return $this->ptCache[$k];
    }

    /** Cache opsi dropdown yang sudah ada: kategori => field_key => [lowercase => nilai]. */
    private array $opsiCache = [];
    private array $opsiBaru  = [];

    // ------------------------------------------------------------------ //
    // Pembersihan & normalisasi nilai (sama dengan LegacyMatchedAssetSeeder)
    // ------------------------------------------------------------------ //

    private function bersihkanNilai($v): ?string
    {
        if (is_float($v) && floor($v) === $v) {
            $v = (string) (int) $v;                       // 1.7122E+9 -> 1712284265
        }
        $v = str_replace(['Â', '®', '™'], '', (string) $v);
        $v = trim((string) (preg_replace('/\s+/u', ' ', $v) ?? $v));

        if ($v === '' || in_array(mb_strtolower($v), ['—', '-', '?', 'null', 'n/a', 'nan'], true)) {
            return null;
        }

        return $v;
    }

    private function normalisasiSpek(string $key, $raw): ?string
    {
        $v = $this->bersihkanNilai($raw);
        if ($v === null) {
            return null;
        }

        switch ($key) {
            case 'spec_processor':    return $this->normProcessor($v);
            case 'spec_ram':          return $this->normRam($v);
            case 'spec_storage':      return $this->normStorage($v);
            case 'spec_vga':          return $this->normVga($v);
            case 'spec_psu':          return $this->normPsu($v);
            case 'spec_ukuran_layar': return $this->normUkuranLayar($v);
        }

        return $v;
    }

    private function normProcessor(string $v): ?string
    {
        if (preg_match('/ryzen\s*([3579])/i', $v, $m))  return 'AMD Ryzen ' . $m[1];
        if (preg_match('/core\s*i([3579])/i', $v, $m))  return 'Intel Core i' . $m[1];
        if (preg_match('/2\s*-?\s*(duo|quad)/i', $v, $m)) return 'Intel Core 2 ' . ucfirst(strtolower($m[1]));
        if (preg_match('/celeron/i', $v))   return 'Intel Celeron';
        if (preg_match('/pentium/i', $v))   return 'Intel Pentium';
        if (preg_match('/athlon/i', $v))    return 'AMD Athlon';
        if (preg_match('/^(amd|intel)$/i', $v)) return null;

        return $v;
    }

    /** RAM: "N GB" (tanpa DDR), konsisten dengan opsi dropdown di seeder legacy. */
    private function normRam(string $v): ?string
    {
        $tanpaDdr = preg_replace('/ddr\d?/i', '', $v);
        if (stripos($tanpaDdr, 'ssd') !== false || !preg_match('/(\d+(?:[.,]\d+)?)\s*(gb|g|mb|tb)?/i', $tanpaDdr, $m)) {
            return null;
        }
        $n = (float) str_replace(',', '.', $m[1]);
        $u = strtolower($m[2] ?? 'gb');
        if ($u === 'tb') return null;
        if ($u === 'mb') $n = $n / 1024;
        $n = (int) round($n);

        return ($n < 1 || $n > 128) ? null : $n . ' GB';
    }

    private function normStorage(string $v): ?string
    {
        if (!preg_match('/(\d+(?:[.,]\d+)?)\s*(tb|gb)/i', $v, $m)) {
            return null;
        }
        $n    = (float) str_replace(',', '.', $m[1]);
        $unit = strtoupper($m[2]);
        if (($unit === 'TB' ? $n * 1024 : $n) < 16) {
            return null;
        }

        $tipe = '';
        if (preg_match('/nvme|m\.2/i', $v))           $tipe = ' NVMe SSD';
        elseif (preg_match('/ssd|solid state/i', $v)) $tipe = ' SSD';
        elseif (preg_match('/hdd/i', $v))             $tipe = ' HDD';

        return rtrim(rtrim(number_format($n, 1, '.', ''), '0'), '.') . ' ' . $unit . $tipe;
    }

    private function normVga(string $v): ?string
    {
        if (preg_match('/on\s*board/i', $v)) return 'Onboard';
        $v = preg_replace('/nvidia/i', 'NVIDIA', $v);
        $v = preg_replace('/ge?-?force/i', 'GeForce', $v);

        return $v;
    }

    private function normPsu(string $v): ?string
    {
        if (preg_match('/dvd/i', $v)) return null;
        if (preg_match('/^(\d{3,4})\s*(?:w|v|watt)?\b/i', $v, $m)) return $m[1] . ' W';

        return $v;
    }

    private function normUkuranLayar(string $v): ?string
    {
        if (preg_match('/(\d+(?:[.,]\d+)?)/', $v, $m)) {
            return str_replace(',', '.', $m[1]) . ' Inch';
        }

        return $v;
    }

    // ------------------------------------------------------------------ //
    // Opsi dropdown: pakai opsi yang sudah ada, tambah bila belum ada
    // ------------------------------------------------------------------ //

    /**
     * Samakan nilai dengan opsi dropdown yang sudah ada (tidak peka huruf besar/kecil).
     * Bila field berupa select dan nilainya belum ada, opsi baru ditambahkan (tidak menghapus apa pun).
     */
    private function samakanDenganOpsi(string $kodeKategori, string $key, string $nilai): string
    {
        if (!Schema::hasTable('master_spec_options')) {
            return $nilai;
        }

        if (!isset($this->opsiCache[$kodeKategori][$key])) {
            $this->opsiCache[$kodeKategori][$key] = [];

            $kategori = MasterAssetCategory::where('kode', $kodeKategori)->first();
            $field    = $kategori
                ? DB::table('master_spec_fields')
                    ->where('category_id', $kategori->id)->where('field_key', $key)->first()
                : null;

            if ($field && $field->input_type === 'select') {
                $this->opsiCache[$kodeKategori][$key]['__field_id'] = $field->id;
                foreach (DB::table('master_spec_options')->where('field_id', $field->id)->pluck('value') as $val) {
                    $this->opsiCache[$kodeKategori][$key][mb_strtolower((string) $val)] = (string) $val;
                }
            }
        }

        $cache = &$this->opsiCache[$kodeKategori][$key];
        if (!isset($cache['__field_id'])) {
            return $nilai;                                // bukan select / field belum ada: teks bebas
        }

        $l = mb_strtolower($nilai);
        if (isset($cache[$l])) {
            return $cache[$l];
        }

        $urut = (int) DB::table('master_spec_options')->where('field_id', $cache['__field_id'])->max('sort_order');
        DB::table('master_spec_options')->insert([
            'field_id'   => $cache['__field_id'],
            'value'      => $nilai,
            'sort_order' => $urut + 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $cache[$l]         = $nilai;
        $this->opsiBaru[]  = "{$kodeKategori}.{$key}: {$nilai}";

        return $nilai;
    }

    // ------------------------------------------------------------------ //
    // Sumber data
    // ------------------------------------------------------------------ //

    /** Baca Excel/CSV sumber. Kembalikan [header, rows] atau null jika gagal. */
    private function bacaSumber(): ?array
    {
        $nama      = 'Test_Normalized_Asset_Master';
        $kandidat  = [
            database_path("seeders/{$nama}.xlsx"),
            base_path("{$nama}.xlsx"),
            database_path("seeders/{$nama}.csv"),
        ];
        $path = collect($kandidat)->first(fn($p) => file_exists($p));

        if (!$path) {
            $this->command->error("File {$nama}.xlsx tidak ditemukan! Taruh di database/seeders/ atau root project.");
            return null;
        }
        $this->command->info("Membaca data dari: {$path}");

        if (str_ends_with($path, '.csv')) {
            $handle = fopen($path, 'r');
            $baris1 = (string) fgets($handle);
            if (substr($baris1, 0, 3) === "\xEF\xBB\xBF") {
                $baris1 = substr($baris1, 3);
            }
            $delim  = substr_count($baris1, ';') > substr_count($baris1, ',') ? ';' : ',';
            $header = str_getcsv($baris1, $delim);
            $rows   = [];
            while (($d = fgetcsv($handle, 0, $delim)) !== false) {
                $rows[] = $d;
            }
            fclose($handle);

            return [$header, $rows];
        }

        if (!class_exists('\PhpOffice\PhpSpreadsheet\IOFactory')) {
            $this->command->error('PhpSpreadsheet tidak ditemukan! Install phpoffice/phpspreadsheet atau pakai CSV.');
            return null;
        }

        $spreadsheet = \PhpOffice\PhpSpreadsheet\IOFactory::load($path);
        $sheet = $spreadsheet->getSheetByName('Asset Master Format') ?? $spreadsheet->getSheet(0);
        $rows  = $sheet->toArray(null, true, false, false);   // nilai mentah, tanpa format sel
        $header = array_shift($rows);

        return [$header, $rows];
    }

    private function findAdminId(): ?int
    {
        if (Schema::hasColumn('users', 'role_id')) {
            $id = DB::table('users')->where('role_id', self::ADMIN_ROLE_ID)->orderBy('id')->value('id');
            if ($id) return (int) $id;
        }
        if (Schema::hasTable('model_has_roles')) {
            $id = DB::table('model_has_roles')
                ->where('role_id', self::ADMIN_ROLE_ID)->where('model_type', 'like', '%User')
                ->orderBy('model_id')->value('model_id');
            if ($id) return (int) $id;
        }

        $this->command->warn('User admin tidak ditemukan, memakai user pertama.');
        $id = DB::table('users')->orderBy('id')->value('id');

        return $id ? (int) $id : null;
    }

    private function sel($row, int $i, string $default = ''): string
    {
        return $this->bersihkanNilai($row[$i] ?? null) ?? $default;
    }

    // ------------------------------------------------------------------ //
    // Proses utama
    // ------------------------------------------------------------------ //

    public function run(): void
    {
        $sumber = $this->bacaSumber();
        if ($sumber === null) {
            return;
        }
        [$header, $rows] = $sumber;

        if (count($header) < 34) {
            $this->command->error('Kolom file kurang dari 34. Pastikan memakai hasil normalize_test.py (35 kolom).');
            return;
        }

        $ptDefault = MasterPtPemilik::firstOrCreate(
            ['kode_pt' => 'GD'],
            ['nama_pt' => 'PT Gelora Djaja', 'is_active' => true]
        );

        $actorId = $this->findAdminId();
        if (!$actorId) {
            $this->command->error('Tabel users kosong! Buat minimal 1 user dulu, lalu jalankan ulang seeder ini.');
            return;
        }

        $kolomAtribut = $this->kolomAtribut();
        $this->command->info('Memulai seeding ' . count($rows) . ' baris (mode tambah, tanpa menghapus data lama)...');

        $count = 0;
        $baru = 0;
        $diperbarui = 0;
        $sudahDipakai = [];
        $rfidDalamFile = [];
        $sapDalamFile = [];
        $dilewati = [];
        $alasanHitung = [];
        $barisKosong = 0;
        $ptDiperbarui = 0;
        $catat = function (string $alasan, string $pesan) use (&$dilewati, &$alasanHitung) {
            $dilewati[] = $pesan;
            $alasanHitung[$alasan] = ($alasanHitung[$alasan] ?? 0) + 1;
        };
        $fallbackNoIt = 0;
        $perJenis = [];

        DB::beginTransaction();

        try {
            foreach ($rows as $idx => $row) {
                $baris = $idx + 2;

                $noIt     = $this->sel($row, 0);
                $noAset   = $this->sel($row, 1);
                $noSap    = $this->sel($row, 2);
                $jenis    = preg_replace('/\s+/', ' ', $this->sel($row, 3, 'Perangkat IT'));
                $brand    = $this->sel($row, 4, 'Unknown');
                $tipe     = $this->sel($row, 5, '—');
                $divisi   = $this->sel($row, 6, 'Support');
                $dept     = $this->sel($row, 7, 'General');
                $pengguna = $this->sel($row, 8, 'User Terdaftar');
                $lokasi   = $this->sel($row, 9);              // boleh kosong (mis. area Logistik)
                $ruangan  = $this->sel($row, 10);
                $status   = strtolower($this->sel($row, 11, 'terdistribusi'));

                if ($noAset === '' && $noIt === '') {
                    $barisKosong++;
                    continue;                                 // baris kosong
                }
                if ($noAset === '') {
                    $noAset = $noIt;
                    $fallbackNoIt++;
                }

                $rfid = $noIt !== '' ? $noIt : $noAset;

                // 1) Ganda di dalam file (no_aset / Nomor IT / Nomor SAP kembar dengan baris sebelumnya)
                $key = strtolower($noAset);
                if (isset($sudahDipakai[$key])) {
                    $catat('Ganda di file: no_aset', "Baris {$baris}: no_aset '{$noAset}' kembar dengan baris {$sudahDipakai[$key]} di file");
                    continue;
                }
                if (isset($rfidDalamFile[strtolower($rfid)])) {
                    $catat('Ganda di file: Nomor IT', "Baris {$baris}: Nomor IT '{$rfid}' kembar dengan baris {$rfidDalamFile[strtolower($rfid)]} di file");
                    continue;
                }
                if ($noSap !== '' && isset($sapDalamFile[strtolower($noSap)])) {
                    $catat('Ganda di file: Nomor SAP', "Baris {$baris}: Nomor SAP '{$noSap}' kembar dengan baris {$sapDalamFile[strtolower($noSap)]} di file");
                    continue;
                }

                // 2) Ganda dengan database (tidak ditimpa)
                if (!self::TIMPA_YANG_ADA && ($asetAda = Aset::where('no_aset', $noAset)->first())) {
                    if (self::PERBARUI_PT_ASET_LAMA && $this->bersihkanNilai($row[35] ?? null) !== null) {
                        $ptBaris = $this->ptDariBaris($row[35], $ptDefault);
                        if ((int) $asetAda->pt_pemilik_id !== (int) $ptBaris->id) {
                            $asetAda->update(['pt_pemilik_id' => $ptBaris->id]);
                            $ptDiperbarui++;
                        }
                    }
                    $catat('Sudah ada di database: no_aset', "Baris {$baris}: no_aset '{$noAset}' sudah ada di database (tidak ditimpa)");
                    continue;
                }
                if (self::SKIP_RFID_BENTROK
                    && Aset::where('rfid_code', $rfid)->where('no_aset', '!=', $noAset)->exists()) {
                    $catat('Sudah ada di database: Nomor IT', "Baris {$baris}: Nomor IT '{$rfid}' sudah dipakai aset lain di database (no_aset {$noAset}, {$pengguna})");
                    continue;
                }
                if ($noSap !== '' && Aset::where('no_sap', $noSap)->where('no_aset', '!=', $noAset)->exists()) {
                    $catat('Sudah ada di database: Nomor SAP', "Baris {$baris}: Nomor SAP '{$noSap}' sudah dipakai aset lain di database (no_aset {$noAset}, {$pengguna})");
                    continue;
                }

                // Baris ini lolos semua pengecekan ganda -> tandai sebagai terpakai
                $sudahDipakai[$key] = $baris;
                $rfidDalamFile[strtolower($rfid)] = $baris;
                if ($noSap !== '') {
                    $sapDalamFile[strtolower($noSap)] = $baris;
                }

                // Tahun
                $tahunBeli = 'Belum Ada Tahun';
                $rawTahun  = $this->sel($row, 12);
                if ($rawTahun !== '' && preg_match('/\b(19\d{2}|20\d{2})\b/', $rawTahun, $mt)) {
                    $tahunBeli = $mt[1];
                }

                // Master data pendukung
                MasterAssetCategory::firstOrCreate(['kode' => $jenis], ['nama_tampil' => $jenis, 'is_active' => true]);

                if ($brand !== 'Unknown') {
                    MasterBrand::firstOrCreate(
                        ['nama_brand' => $brand],
                        [
                            'kode_brand' => strtoupper(substr(preg_replace('/[^A-Za-z0-9]/', '', $brand), 0, 5)),
                            'keterangan' => 'Import Test Normalized',
                            'is_active'  => true,
                        ]
                    );
                }

                $masterDept = MasterDepartemen::firstOrCreate(['nama_departemen' => $divisi], ['is_active' => true]);
                if ($dept !== '') {
                    MasterSubDepartemen::firstOrCreate(
                        ['departemen_id' => $masterDept->id, 'nama_sub_departemen' => $dept],
                        ['is_active' => true]
                    );
                }

                $masterLokasi = $lokasi !== ''
                    ? MasterLokasi::firstOrCreate(['nama_lokasi' => $lokasi], ['is_active' => true])
                    : null;

                $masterRuanganId = null;
                if ($ruangan !== '') {
                    $masterRuanganId = MasterRuangan::firstOrCreate(['nama_ruangan' => $ruangan], ['is_active' => true])->id;
                }

                $isReady      = ($status === 'ready');
                $isLiquidated = ($status === 'liquidated');
                $disposisi    = match ($status) {
                    'liquidated' => 'liquidated',
                    'ready'      => 'siap_distribusi',
                    default      => 'ditahan',
                };

                $dataAset = [
                    'no_sap'             => $noSap !== '' ? $noSap : null,
                    'rfid_code'          => $rfid,
                    'pt_pemilik_id'      => $this->ptDariBaris($row[35] ?? null, $ptDefault)->id,
                    'status'             => $status,
                    'disposisi'          => $disposisi,
                    'is_siap_distribusi' => $isReady ? 1 : 0,
                ];

                if (Schema::hasColumn('aset', 'tahun_pembelian')) {
                    $tipeKolom = Schema::getColumnType('aset', 'tahun_pembelian');
                    $dataAset['tahun_pembelian'] = in_array($tipeKolom, ['integer', 'int', 'year', 'smallint'])
                        ? (is_numeric($tahunBeli) ? (int) $tahunBeli : null)
                        : $tahunBeli;
                }

                // Tanggal pembelian lengkap (kolom ke-38 di Excel)
                $tanggalBeli = $this->parseTanggal($row[37] ?? null);
                foreach (self::KOLOM_TANGGAL_BELI as $kolomTgl) {
                    if (Schema::hasColumn('aset', $kolomTgl)) {
                        $dataAset[$kolomTgl] = $tanggalBeli;
                        break;
                    }
                }

                $aset = Aset::updateOrCreate(['no_aset' => $noAset], $dataAset);
                $aset->wasRecentlyCreated ? $baru++ : $diperbarui++;

                // Atribut EAV
                $attributes = [
                    'jenis'           => $jenis,
                    'brand'           => $brand,
                    'tipe'            => $tipe,
                    'kondisi'         => $isLiquidated ? 'rusak_berat' : 'baik',
                    'legacy_id'       => $noIt,
                    'tahun_pembelian' => $tahunBeli,
                    'tanggal_pembelian' => $tanggalBeli,
                    'nama_pengguna'   => $pengguna,
                    'departemen'      => $divisi,
                    'sub_departemen'  => $dept,
                    'lokasi_ruang'    => $lokasi,
                    'ruangan'         => $ruangan,
                ];

                foreach ($kolomAtribut as $col => $attrName) {
                    $nilai = $this->normalisasiSpek($attrName, $row[$col] ?? null);
                    if ($nilai !== null) {
                        $nilai = $this->samakanDenganOpsi($jenis, $attrName, $nilai);
                    }
                    $attributes[$attrName] = $nilai;
                }

                DB::table('asset_attributes')->where('aset_id', $aset->id)->delete();
                foreach ($attributes as $nama => $nilai) {
                    if ($nilai === null || $nilai === '' || $nilai === '—') {
                        continue;
                    }
                    DB::table('asset_attributes')->insert([
                        'aset_id'         => $aset->id,
                        'attribute_name'  => $nama,
                        'attribute_value' => (string) $nilai,
                        'created_at'      => now(),
                        'updated_at'      => now(),
                    ]);
                }

                // Riwayat distribusi awal
                if ($status === 'terdistribusi') {
                    $assignment = Assignment::firstOrCreate(
                        ['aset_id' => $aset->id, 'jenis_tugas' => 'distribusi_divisi'],
                        [
                            'assigned_by'        => $actorId,
                            'assigned_to'        => $actorId,
                            'status'             => 'selesai_acc',
                            'deskripsi'          => "Distribusi bawaan migrasi data Test kepada {$pengguna} ({$divisi})",
                            'progress_percent'   => 100,
                            'confirmed_at'       => now(),
                            'catatan_supervisor' => 'Distribusi awal dari Test_Normalized_Asset_Master',
                            'created_at'         => now(),
                        ]
                    );

                    DB::table('perpindahan_aset')->updateOrInsert(
                        ['aset_id' => $aset->id],
                        [
                            'assignment_id'        => $assignment->id,
                            'kurir_id'             => $actorId,
                            'nama_penerima'        => $pengguna,
                            'departemen'           => $divisi,
                            'sub_departemen'       => $dept,
                            'master_departemen_id' => $masterDept->id,
                            'lokasi_ruang'         => $lokasi !== '' ? $lokasi : '—',
                            'master_lokasi_id'     => $masterLokasi?->id,
                            'ruangan'              => $ruangan !== '' ? $ruangan : '—',
                            'master_ruangan_id'    => $masterRuanganId,
                            'keterangan_lapangan'  => 'Distribusi bawaan data Test_Normalized_Asset_Master',
                            'created_at'           => now(),
                            'updated_at'           => now(),
                        ]
                    );
                }

                // Aset liquidated -> catat di pindah_aset
                if ($isLiquidated && !DB::table('pindah_aset')->where('aset_id', $aset->id)->exists()) {
                    $pindahId = DB::table('pindah_aset')->insertGetId([
                        'no_pindah'             => 'RET-LEGACY-' . $aset->id,
                        'aset_id'               => $aset->id,
                        'supervisor_id'         => $actorId,
                        'status'                => 'selesai_acc',
                        'status_sebelum'        => 'liquidated',
                        'alasan_pemindahan'     => 'Aset afkir/liquidated dari data historis',
                        'lokasi_penyimpanan_ts' => $ruangan !== '' ? $ruangan : 'Storage TS / Gudang Waste',
                        'kondisi_akhir'         => 'rusak_berat',
                        'keterangan_lapangan'   => 'Auto-inject migrasi data liquidated',
                        'confirmed_at'          => now(),
                        'completed_at'          => now(),
                        'created_at'            => now(),
                        'updated_at'            => now(),
                    ]);

                    DB::table('aset_disposisi')->insert([
                        'aset_id'           => $aset->id,
                        'pindah_aset_id'    => $pindahId,
                        'disposisi_sebelum' => null,
                        'disposisi_sesudah' => 'liquidated',
                        'actor_id'          => $actorId,
                        'actor_nama'        => 'Migrasi Seeder',
                        'catatan'           => 'Auto-inject ke Storage TS berstatus Liquidated.',
                        'created_at'        => now(),
                        'updated_at'        => now(),
                    ]);
                }

                $perJenis[$jenis] = ($perJenis[$jenis] ?? 0) + 1;
                $count++;
            }

            DB::commit();
        } catch (\Throwable $e) {
            DB::rollBack();
            $this->command->error('Terjadi error saat proses seeding: ' . $e->getMessage());
            throw $e;
        }

        $totalData = count($rows) - $barisKosong;
        $this->command->info("SELESAI! {$count} aset diproses ({$baru} baru, {$diperbarui} diperbarui).");
        $this->command->line(sprintf(
            '  Ringkasan: %d baris data = %d masuk + %d dilewati (ganda)%s',
            $totalData, $count, count($dilewati),
            $totalData === $count + count($dilewati) ? '' : '  <-- TIDAK COCOK, periksa!'
        ));
        if ($ptDiperbarui > 0) {
            $this->command->line("  PT Pemilik diperbaiki pada {$ptDiperbarui} aset lama (kolom lain tidak diubah).");
        }
        foreach ($alasanHitung as $alasan => $jml) {
            $this->command->line(sprintf('    - %-38s %d', $alasan, $jml));
        }

        ksort($perJenis);
        foreach ($perJenis as $namaJenis => $jml) {
            $this->command->line(sprintf('  %-30s %d', $namaJenis, $jml));
        }

        if ($fallbackNoIt > 0) {
            $this->command->warn("{$fallbackNoIt} baris tidak punya No Accounting, memakai Nomor IT sebagai no_aset.");
        }
        if (!empty($this->opsiBaru)) {
            $this->command->warn('Opsi dropdown baru ditambahkan: ' . count($this->opsiBaru));
            foreach (array_slice($this->opsiBaru, 0, 30) as $o) {
                $this->command->line('  + ' . $o);
            }
        }
        if (!empty($dilewati)) {
            $this->command->warn('Baris dilewati: ' . count($dilewati));
            foreach ($dilewati as $d) {
                $this->command->line('  - ' . $d);
            }
        }
    }
}