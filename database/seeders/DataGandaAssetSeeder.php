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
 * Seeder TAMBAHAN untuk file Data_Ganda.xlsx (sheet "Sheet1", 22 kolom, 109 baris:
 * Notebook, Komputer, Monitor yang sebelumnya disaring sebagai "ganda").
 *
 * Kolom dibaca BERDASARKAN NAMA HEADER (bukan urutan), jadi aman bila urutan kolom berubah.
 * Kolom "Keterangan Ganda" dipakai sebagai petunjuk:
 *   - "Ganda dengan master"     : sangat mungkin aset yang sama dengan yang sudah ada di database.
 *                                 Dilewati bila No Accounting / Nomor SAP / Nomor IT-nya sudah ada.
 *   - "Ganda di file sendiri"   : umumnya Nomor IT-nya kembar dengan aset LAIN (No Accounting dan Nomor SAP
 *                                 berbeda), jadi sebenarnya aset yang berbeda. Dimasukkan, dan rfid_code dibuat
 *                                 unik dengan format "NomorIT-NomorSAP". Nomor IT asli tetap disimpan di
 *                                 atribut legacy_id.
 *
 * PT Pemilik: dari kolom "PT Pemilik" (bila ada), lalu dari segmen PT pada No Accounting (GJ/GD), lalu PT default.
 *
 * Identitas aset: No Accounting (no_aset) dan Nomor SAP dianggap pasti. Nomor IT hanya dianggap identitas
 * bila baris tidak punya keduanya, atau baris ditandai "Ganda dengan master".
 *
 * Seeder ini TIDAK mengosongkan tabel apa pun dan TIDAK menimpa aset yang sudah ada. Aman dijalankan ulang.
 *
 * Jalankan:  php artisan db:seed --class=DataGandaAssetSeeder
 * Uji dulu:  ubah DRY_RUN menjadi true (semua diproses lalu di-rollback, laporan tetap tampil).
 */
class DataGandaAssetSeeder extends Seeder
{
    /** ID role admin di tabel roles */
    private const ADMIN_ROLE_ID = 9;

    /** Nama file sumber (tanpa ekstensi). Dicari di database/seeders/ dan root project. */
    private const NAMA_FILE = 'Data_Ganda';

    /** true = jalankan semua lalu rollback (tidak ada data yang tersimpan), hanya untuk melihat laporan. */
    private const DRY_RUN = false;

    /**
     * true  = bila Nomor IT / no_aset sudah dipakai aset LAIN, nilai baru dibuat unik (sufiks Nomor SAP).
     * false = baris seperti itu dilewati dan dilaporkan.
     */
    private const BUAT_UNIK_BILA_BENTROK = true;

    /** PT yang dipakai bila PT tidak bisa dibaca dari No Accounting (baris tanpa No Accounting). */
    private const PT_DEFAULT_KODE = 'GD';

    /** Kode PT (segmen ke-2 No Accounting, mis. A.GJ25.OE... -> GJ) => nama PT. */
    private const PT_NAMA = [
        'GD' => 'PT Gelora Djaja',
        'GJ' => 'PT Gawih Jaya',
    ];

    /** Nama header Excel (huruf kecil) => kunci internal. Alias pertama yang ditemukan dipakai. */
    private const ALIAS_KOLOM = [
        'sheet'            => ['sheet sumber'],
        'baris_sumber'     => ['baris sumber'],
        'ket'              => ['keterangan ganda'],
        'it'               => ['nomor it'],
        'acc'              => ['no accounting (no aset)', 'no accounting', 'no aset'],
        'sap'              => ['nomor sap', 'no sap'],
        'jenis'            => ['kategori jenis aset', 'jenis'],
        'brand'            => ['brand'],
        'tipe'             => ['tipe model', 'tipe'],
        'divisi'           => ['divisi'],
        'dept'             => ['departemen'],
        'pengguna'         => ['nama pengguna (pemegang)', 'nama pengguna'],
        'lokasi'           => ['lokasi gedung', 'lokasi'],
        'ruangan'          => ['ruangan penempatan', 'ruangan'],
        'status'           => ['status sistem', 'status'],
        'tahun'            => ['tahun perolehan', 'tahun'],
        'pt'               => ['pt pemilik', 'perusahaan'],
        // kolom spesifikasi: kunci = attribute_name di asset_attributes
        'spec_processor'      => ['tipe processor'],
        'spec_ram'            => ['kapasitas ram'],
        'spec_storage'        => ['kapasitas penyimpanan'],
        'spec_vga'            => ['model vga'],
        'spec_ukuran_layar'   => ['ukuran layar'],
        'spec_sistem_operasi' => ['sistem operasi'],
    ];

    /** Isi kolom "PT Pemilik" (huruf kecil) => kode_pt. */
    private const PT_KODE_DARI_NAMA = [
        'pt gelora djaja' => 'GD',
        'gelora'          => 'GD',
        'pt gawih jaya'   => 'GJ',
        'gawih'           => 'GJ',
    ];

    private const KOLOM_SPEK = [
        'spec_processor', 'spec_ram', 'spec_storage', 'spec_vga', 'spec_ukuran_layar', 'spec_sistem_operasi',
    ];

    /** kunci internal => indeks kolom di file. */
    private array $peta = [];

    private array $ptCache = [];

    /** Cache opsi dropdown yang sudah ada: kategori => field_key => [lowercase => nilai]. */
    private array $opsiCache = [];
    private array $opsiBaru  = [];

    // ------------------------------------------------------------------ //
    // Pembersihan & normalisasi nilai (sama dengan TestNormalizedAssetSeeder)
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

    private function normUkuranLayar(string $v): ?string
    {
        if (preg_match('/(\d+(?:[.,]\d+)?)/', $v, $m)) {
            return str_replace(',', '.', $m[1]) . ' Inch';
        }

        return $v;
    }

    // ------------------------------------------------------------------ //
    // PT pemilik (dibaca dari No Accounting)
    // ------------------------------------------------------------------ //

    /**
     * No Accounting berformat "A.GJ25.OE.xxxxx.xxxxx.AA": segmen ke-2 diawali kode PT (GJ / GD).
     * Bila tidak terbaca (mis. No Accounting kosong), dipakai PT default.
     */
    private function ptDariNoAset(string $acc, $ptDefault)
    {
        if (!preg_match('/^[A-Z]\.([A-Z]{2})\d{2}\./i', $acc, $m)) {
            return $ptDefault;
        }
        $kode = strtoupper($m[1]);

        return isset(self::PT_NAMA[$kode]) ? $this->ptByKode($kode) : $ptDefault;
    }

    private function ptByKode(string $kode)
    {
        if (!isset($this->ptCache[$kode])) {
            $this->ptCache[$kode] = MasterPtPemilik::firstOrCreate(
                ['kode_pt' => $kode],
                ['nama_pt' => self::PT_NAMA[$kode], 'is_active' => true]
            );
        }

        return $this->ptCache[$kode];
    }

    /**
     * Urutan: (1) kolom "PT Pemilik" di file, (2) segmen PT pada No Accounting, (3) PT default.
     */
    private function tentukanPt(string $namaPt, string $acc, $ptDefault)
    {
        $kode = self::PT_KODE_DARI_NAMA[mb_strtolower($namaPt)] ?? null;
        if ($kode !== null) {
            return $this->ptByKode($kode);
        }

        return $this->ptDariNoAset($acc, $ptDefault);
    }

    // ------------------------------------------------------------------ //
    // Opsi dropdown: pakai opsi yang sudah ada, tambah bila belum ada
    // ------------------------------------------------------------------ //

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
        $cache[$l]        = $nilai;
        $this->opsiBaru[] = "{$kodeKategori}.{$key}: {$nilai}";

        return $nilai;
    }

    // ------------------------------------------------------------------ //
    // Sumber data
    // ------------------------------------------------------------------ //

    /** Baca Excel/CSV sumber. Kembalikan [header, rows] atau null jika gagal. */
    private function bacaSumber(): ?array
    {
        $nama     = self::NAMA_FILE;
        $kandidat = [
            database_path("seeders/{$nama}.xlsx"),
            base_path("{$nama}.xlsx"),
            database_path("seeders/{$nama}.csv"),
            base_path("{$nama}.csv"),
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
        $sheet  = $spreadsheet->getSheetByName('Sheet1') ?? $spreadsheet->getSheet(0);
        $rows   = $sheet->toArray(null, true, false, false);   // nilai mentah, tanpa format sel
        $header = array_shift($rows);

        return [$header, $rows];
    }

    /** Petakan header file ke kunci internal. */
    private function petaKolom(array $header): array
    {
        $norm = [];
        foreach ($header as $i => $h) {
            $h = preg_replace('/^\xEF\xBB\xBF/', '', (string) $h);
            $norm[mb_strtolower(trim($h))] = $i;
        }

        $peta = [];
        foreach (self::ALIAS_KOLOM as $kunci => $alias) {
            foreach ($alias as $a) {
                if (isset($norm[$a])) {
                    $peta[$kunci] = $norm[$a];
                    break;
                }
            }
        }

        return $peta;
    }

    private function mentah(array $row, string $kunci)
    {
        $i = $this->peta[$kunci] ?? null;

        return $i === null ? null : ($row[$i] ?? null);
    }

    private function sel(array $row, string $kunci, string $default = ''): string
    {
        return $this->bersihkanNilai($this->mentah($row, $kunci)) ?? $default;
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

        $this->peta = $this->petaKolom($header);
        foreach (['it', 'acc', 'sap', 'jenis'] as $wajib) {
            if (!isset($this->peta[$wajib])) {
                $this->command->error("Kolom wajib '{$wajib}' tidak ditemukan di header file. Header terbaca: " . implode(' | ', array_map('strval', $header)));
                return;
            }
        }

        $ptDefault = MasterPtPemilik::firstOrCreate(
            ['kode_pt' => self::PT_DEFAULT_KODE],
            ['nama_pt' => self::PT_NAMA[self::PT_DEFAULT_KODE] ?? 'PT Default', 'is_active' => true]
        );

        $actorId = $this->findAdminId();
        if (!$actorId) {
            $this->command->error('Tabel users kosong! Buat minimal 1 user dulu, lalu jalankan ulang seeder ini.');
            return;
        }

        $this->command->info('Memulai seeding ' . count($rows) . ' baris (mode tambah, tanpa menghapus data lama)'
            . (self::DRY_RUN ? ' [DRY RUN: tidak disimpan]' : '') . '...');

        $count        = 0;
        $barisKosong  = 0;
        $dilewati     = [];
        $alasanHitung = [];
        $disesuaikan  = [];          // baris yang masuk tetapi nilainya dibuat unik / dikosongkan
        $perJenis     = [];
        $barisNoAset  = [];          // no_aset => baris (untuk label "ganda di file")
        $barisSap     = [];          // no_sap  => baris
        $fallbackNoIt = 0;
        $ptDefaultDipakai = 0;

        $catat = function (string $alasan, string $pesan) use (&$dilewati, &$alasanHitung) {
            $dilewati[] = $pesan;
            $alasanHitung[$alasan] = ($alasanHitung[$alasan] ?? 0) + 1;
        };

        DB::beginTransaction();

        try {
            foreach ($rows as $idx => $row) {
                $baris = $idx + 2;

                $ket      = $this->sel($row, 'ket');
                $noIt     = $this->sel($row, 'it');
                $acc      = $this->sel($row, 'acc');
                $noSap    = $this->sel($row, 'sap');
                $jenis    = preg_replace('/\s+/', ' ', $this->sel($row, 'jenis', 'Perangkat IT'));
                $brand    = $this->sel($row, 'brand', 'Unknown');
                $tipe     = $this->sel($row, 'tipe', '—');
                $divisi   = $this->sel($row, 'divisi', 'Support');
                $dept     = $this->sel($row, 'dept', 'General');
                $pengguna = $this->sel($row, 'pengguna', 'User Terdaftar');
                $lokasi   = $this->sel($row, 'lokasi');           // boleh kosong (mis. area Logistik)
                $ruangan  = $this->sel($row, 'ruangan');
                $status   = strtolower($this->sel($row, 'status', 'terdistribusi'));
                $namaPt   = $this->sel($row, 'pt');

                if ($acc === '' && $noIt === '' && $noSap === '') {
                    $barisKosong++;
                    continue;                                       // baris kosong
                }

                $asal  = trim($this->sel($row, 'sheet') . ' #' . $this->sel($row, 'baris_sumber'), ' #');
                $label = "Baris {$baris}" . ($asal !== '' ? " ({$asal})" : '') . " [{$jenis}]";

                if ($acc === '' && $noIt === '') {
                    $catat('Tidak ada Nomor IT / No Accounting', "{$label}: tidak punya Nomor IT maupun No Accounting (SAP {$noSap})");
                    continue;
                }

                $dariMaster = str_contains(mb_strtolower($ket), 'master');
                $punyaIdKuat = ($acc !== '' || $noSap !== '');
                // Nomor IT hanya jadi identitas bila tidak ada identitas lain, atau baris ditandai "ganda dengan master"
                $itSebagaiIdentitas = $dariMaster || !$punyaIdKuat;

                $noAset = $acc !== '' ? $acc : $noIt;               // tanpa No Accounting: pakai Nomor IT
                $rfid   = $noIt !== '' ? $noIt : $noAset;
                $catatan = [];

                // 1) Ganda di dalam file
                if ($acc !== '' && isset($barisNoAset[strtolower($acc)])) {
                    $catat('Ganda di file: No Accounting', "{$label}: No Accounting '{$acc}' kembar dengan baris {$barisNoAset[strtolower($acc)]} di file");
                    continue;
                }
                // Satu Nomor SAP dipakai beberapa baris (mis. CPU + Monitor satu paket) -> baris berikutnya no_sap dikosongkan
                $sapBersama = $noSap !== '' && isset($barisSap[strtolower($noSap)]);

                // 2) Ganda dengan database (tidak ditimpa)
                if ($acc !== '' && Aset::where('no_aset', $acc)->exists()) {
                    $catat('Sudah ada di database: No Accounting', "{$label}: no_aset '{$acc}' sudah ada di database");
                    continue;
                }
                if ($noSap !== '' && !$sapBersama && Aset::where('no_sap', $noSap)->exists()) {
                    $catat('Sudah ada di database: Nomor SAP', "{$label}: Nomor SAP '{$noSap}' sudah ada di database");
                    continue;
                }
                if ($acc === '' && ($ada = Aset::where('no_aset', $noIt)->first())) {
                    $sapAda = trim((string) $ada->no_sap);
                    // SAP salah satunya kosong -> tidak bisa dibedakan, anggap aset yang sama
                    if ($sapAda === '' || $noSap === '') {
                        $catat('Sudah ada di database: Nomor IT sbg no_aset', "{$label}: no_aset '{$noIt}' sudah ada di database (kemungkinan aset yang sama)");
                        continue;
                    }
                    // SAP berbeda -> aset lain yang kebetulan memakai Nomor IT sama; no_aset dibuat unik di bawah
                }
                if ($itSebagaiIdentitas && Aset::where('rfid_code', $rfid)->exists()) {
                    $catat('Sudah ada di database: Nomor IT', "{$label}: Nomor IT '{$rfid}' sudah ada di database ({$pengguna})");
                    continue;
                }

                // 3) Aset berbeda tetapi nilainya bentrok -> buat unik dengan sufiks Nomor SAP
                if ($acc === '' && Aset::where('no_aset', $noAset)->exists()) {
                    if (!self::BUAT_UNIK_BILA_BENTROK || $noSap === '') {
                        $catat('Bentrok no_aset (dilewati)', "{$label}: no_aset '{$noAset}' sudah dipakai aset lain dan tidak ada Nomor SAP untuk membuatnya unik");
                        continue;
                    }
                    $lama   = $noAset;
                    $noAset = "{$noIt}-{$noSap}";
                    if (Aset::where('no_aset', $noAset)->exists()) {
                        $catat('Bentrok no_aset (dilewati)', "{$label}: no_aset '{$noAset}' sudah ada di database");
                        continue;
                    }
                    $catatan[] = "no_aset '{$lama}' dipakai aset lain -> dibuat '{$noAset}'";
                }
                if (Aset::where('rfid_code', $rfid)->exists()) {
                    $sufiks = $noSap !== '' ? $noSap : ($acc !== '' ? $acc : '');
                    if (!self::BUAT_UNIK_BILA_BENTROK || $sufiks === '') {
                        $catat('Bentrok Nomor IT (dilewati)', "{$label}: Nomor IT '{$rfid}' sudah dipakai aset lain (no_aset {$noAset}, {$pengguna})");
                        continue;
                    }
                    $lama = $rfid;
                    $rfid = "{$rfid}-{$sufiks}";
                    if (Aset::where('rfid_code', $rfid)->exists()) {
                        $catat('Bentrok Nomor IT (dilewati)', "{$label}: rfid_code '{$rfid}' sudah ada di database");
                        continue;
                    }
                    $catatan[] = "Nomor IT '{$lama}' kembar dengan aset lain -> rfid_code '{$rfid}' (Nomor IT asli di legacy_id)";
                }
                if ($sapBersama) {
                    $catatan[] = "Nomor SAP '{$noSap}' dipakai bersama baris {$barisSap[strtolower($noSap)]} -> no_sap dikosongkan";
                }

                // Baris ini lolos semua pengecekan -> tandai sebagai terpakai
                $barisNoAset[strtolower($noAset)] = $baris;
                if ($noSap !== '' && !$sapBersama) {
                    $barisSap[strtolower($noSap)] = $baris;
                }
                if ($catatan) {
                    $disesuaikan[] = "{$label}: " . implode('; ', $catatan);
                }
                if ($acc === '') {
                    $fallbackNoIt++;
                    if ($namaPt === '') {
                        $ptDefaultDipakai++;
                    }
                }

                // Tahun
                $tahunBeli = 'Belum Ada Tahun';
                $rawTahun  = $this->sel($row, 'tahun');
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
                            'keterangan' => 'Import Data Ganda',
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
                    'no_aset'            => $noAset,
                    'no_sap'             => ($noSap !== '' && !$sapBersama) ? $noSap : null,
                    'rfid_code'          => $rfid,
                    'pt_pemilik_id'      => $this->tentukanPt($namaPt, $acc, $ptDefault)->id,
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

                $aset = Aset::create($dataAset);

                // Atribut EAV
                $attributes = [
                    'jenis'           => $jenis,
                    'brand'           => $brand,
                    'tipe'            => $tipe,
                    'kondisi'         => $isLiquidated ? 'rusak_berat' : 'baik',
                    'legacy_id'       => $noIt,                    // Nomor IT asli, apa adanya dari file
                    'tahun_pembelian' => $tahunBeli,
                    'nama_pengguna'   => $pengguna,
                    'departemen'      => $divisi,
                    'sub_departemen'  => $dept,
                    'lokasi_ruang'    => $lokasi,
                    'ruangan'         => $ruangan,
                ];

                foreach (self::KOLOM_SPEK as $attrName) {
                    $nilai = $this->normalisasiSpek($attrName, $this->mentah($row, $attrName));
                    if ($nilai !== null) {
                        $nilai = $this->samakanDenganOpsi($jenis, $attrName, $nilai);
                    }
                    $attributes[$attrName] = $nilai;
                }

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
                            'deskripsi'          => "Distribusi bawaan migrasi data Ganda kepada {$pengguna} ({$divisi})",
                            'progress_percent'   => 100,
                            'confirmed_at'       => now(),
                            'catatan_supervisor' => 'Distribusi awal dari Data_Ganda',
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
                            'keterangan_lapangan'  => 'Distribusi bawaan data Data_Ganda',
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

            if (self::DRY_RUN) {
                DB::rollBack();
            } else {
                DB::commit();
            }
        } catch (\Throwable $e) {
            DB::rollBack();
            $this->command->error('Terjadi error saat proses seeding: ' . $e->getMessage());
            throw $e;
        }

        // ------------------------------------------------------------------ //
        // Laporan
        // ------------------------------------------------------------------ //
        $totalData = count($rows) - $barisKosong;
        $this->command->info(self::DRY_RUN
            ? "DRY RUN SELESAI: {$count} aset AKAN dimasukkan (tidak ada yang disimpan)."
            : "SELESAI! {$count} aset baru dimasukkan.");
        $this->command->line(sprintf(
            '  Ringkasan: %d baris data = %d masuk + %d dilewati%s',
            $totalData, $count, count($dilewati),
            $totalData === $count + count($dilewati) ? '' : '  <-- TIDAK COCOK, periksa!'
        ));
        foreach ($alasanHitung as $alasan => $jml) {
            $this->command->line(sprintf('    - %-46s %d', $alasan, $jml));
        }

        ksort($perJenis);
        foreach ($perJenis as $namaJenis => $jml) {
            $this->command->line(sprintf('  %-30s %d', $namaJenis, $jml));
        }

        if ($fallbackNoIt > 0) {
            $this->command->warn("{$fallbackNoIt} baris tanpa No Accounting: no_aset memakai Nomor IT.");
        }
        if ($ptDefaultDipakai > 0) {
            $this->command->warn("{$ptDefaultDipakai} baris tanpa kolom PT Pemilik dan tanpa No Accounting: PT memakai default (" . self::PT_DEFAULT_KODE . '). Periksa PT-nya bila perlu.');
        }
        if (!empty($disesuaikan)) {
            $this->command->warn('Baris masuk dengan nilai disesuaikan: ' . count($disesuaikan));
            foreach ($disesuaikan as $d) {
                $this->command->line('  ~ ' . $d);
            }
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