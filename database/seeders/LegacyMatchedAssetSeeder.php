<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use App\Models\Aset;
use App\Models\Assignment;
use App\Models\ServisRequest;
use App\Models\MasterPtPemilik;
use App\Models\MasterDepartemen;
use App\Models\MasterSubDepartemen;
use App\Models\MasterLokasi;
use App\Models\MasterRuangan;
use App\Models\MasterBrand;
use App\Models\MasterAssetCategory;

class LegacyMatchedAssetSeeder extends Seeder
{
    /** ID role admin di tabel roles */
    private const ADMIN_ROLE_ID = 9;

    /**
     * Penyeragaman nama kategori yang duplikat di sumber data
     */
    private array $jenisAlias = [
        '4-20ma signal isolator and converter' => '4-20ma Signal Isolator dan Converter',
    ];

    /**
     * Blueprint spesifikasi untuk kategori-kategori utama
     */
    private function getBlueprintSpesifikasi(): array
    {
        return [
            'Komputer' => [
                ['key' => 'spec_processor',      'label' => 'Tipe Processor Desktop',        'type' => 'text',   'required' => true],
                ['key' => 'spec_ram',            'label' => 'Kapasitas RAM Desktop',         'type' => 'text',   'required' => true],
                ['key' => 'spec_storage',        'label' => 'Kapasitas Penyimpanan HDD/SSD', 'type' => 'text',   'required' => true],
                ['key' => 'spec_vga',            'label' => 'Model VGA Dedicated',           'type' => 'text',   'required' => false],
                ['key' => 'spec_psu',            'label' => 'Kapasitas Power Supply (PSU)',  'type' => 'text',   'required' => false],
                ['key' => 'spec_sistem_operasi', 'label' => 'Sistem Operasi',                'type' => 'text',   'required' => false],
                ['key' => 'serial_number',       'label' => 'Serial Number Unit',            'type' => 'text',   'required' => false],
            ],
            'Notebook' => [
                ['key' => 'spec_processor',      'label' => 'Tipe Processor Laptop',         'type' => 'text',   'required' => true],
                ['key' => 'spec_ram',            'label' => 'Kapasitas RAM Laptop',          'type' => 'text',   'required' => true],
                ['key' => 'spec_storage',        'label' => 'Kapasitas Penyimpanan / SSD',   'type' => 'text',   'required' => true],
                ['key' => 'spec_vga',            'label' => 'Model Kartu Grafis / VGA',      'type' => 'text',   'required' => false],
                ['key' => 'spec_ukuran_layar',   'label' => 'Ukuran Layar Laptop',           'type' => 'text',   'required' => false],
                ['key' => 'spec_sistem_operasi', 'label' => 'Sistem Operasi',                'type' => 'text',   'required' => false],
                ['key' => 'serial_number',       'label' => 'Serial Number Unit',            'type' => 'text',   'required' => false],
            ],
            'Monitor' => [
                ['key' => 'spec_ukuran_layar',   'label' => 'Ukuran Layar Monitor',          'type' => 'text',   'required' => true],
                ['key' => 'spec_resolusi',       'label' => 'Resolusi Layar Maksimal',       'type' => 'text',   'required' => false],
                ['key' => 'spec_refresh_rate',   'label' => 'Refresh Rate Layar',            'type' => 'text',   'required' => false],
                ['key' => 'spec_jenis_panel',    'label' => 'Jenis Panel Layar',             'type' => 'text',   'required' => false],
                ['key' => 'spec_port',           'label' => 'Ketersediaan Port Input',       'type' => 'text',   'required' => false],
                ['key' => 'serial_number',       'label' => 'Serial Number Monitor',         'type' => 'text',   'required' => false],
            ],
            'Printer' => [
                ['key' => 'jenis_printer',       'label' => 'Jenis Printer',                 'type' => 'text',   'required' => true],
                ['key' => 'warna_monokrom',      'label' => 'Warna Cetak Output',            'type' => 'text',   'required' => false],
                ['key' => 'konektivitas',        'label' => 'Konektivitas Interface',        'type' => 'text',   'required' => false],
                ['key' => 'ip_address',          'label' => 'IP Address Printer Network',    'type' => 'text',   'required' => false],
                ['key' => 'serial_number',       'label' => 'Serial Number Mesin Printer',   'type' => 'text',   'required' => false],
            ],
            'UPS' => [
                ['key' => 'kapasitas_daya',      'label' => 'Kapasitas Daya (VA/Watt)',      'type' => 'text',   'required' => true],
                ['key' => 'baterai',             'label' => 'Tipe / Jumlah Baterai',         'type' => 'text',   'required' => false],
                ['key' => 'serial_number',       'label' => 'Serial Number UPS',             'type' => 'text',   'required' => false],
            ],
            'Switch Hub' => [
                ['key' => 'jumlah_port',         'label' => 'Jumlah Port Switch',            'type' => 'text',   'required' => true],
                ['key' => 'kecepatan_port',      'label' => 'Kecepatan Transfer Port',       'type' => 'text',   'required' => false],
                ['key' => 'managed_unmanaged',   'label' => 'Jenis Management Switch',       'type' => 'select', 'required' => false, 'options' => ['Unmanaged', 'Smart Managed', 'Fully Managed L2/L3']],
                ['key' => 'poe',                 'label' => 'Dukungan Fitur PoE',            'type' => 'select', 'required' => false, 'options' => ['Non-PoE', 'PoE', 'PoE+']],
                ['key' => 'ip_address',          'label' => 'IP Address Switch Hub',         'type' => 'text',   'required' => false],
                ['key' => 'serial_number',       'label' => 'Serial Number Switch Hub',      'type' => 'text',   'required' => false],
            ],
            'Router' => [
                ['key' => 'versi_routeros',      'label' => 'Versi RouterOS / Firmware',     'type' => 'text',   'required' => false],
                ['key' => 'jumlah_port_lan',     'label' => 'Jumlah Port LAN (Ethernet)',    'type' => 'text',   'required' => false],
                ['key' => 'jumlah_port_sfp',     'label' => 'Jumlah Port SFP / SFP+',        'type' => 'text',   'required' => false],
                ['key' => 'ip_address',          'label' => 'IP Address Router',             'type' => 'text',   'required' => false],
                ['key' => 'mac_address',         'label' => 'Mac Address Port Utama',        'type' => 'text',   'required' => false],
                ['key' => 'serial_number',       'label' => 'Serial Number Perangkat',       'type' => 'text',   'required' => false],
            ],
        ];
    }

    /** Opsi (dropdown) per kategori => field_key => daftar nilai. Diisi oleh kumpulkanOpsi(). */
    private array $opsiSpek = [];

    /** Peta penyeragaman nilai: kategori => field_key => [lowercase => nilai kanonik]. */
    private array $kanonSpek = [];

    /**
     * Field spesifikasi yang berupa PILIHAN (select), beserta indeks kolom sumbernya di Excel.
     * Nilai opsi diambil dari data Excel (nilai unik per kolom).
     * Field yang tidak ada di sini (serial number, IP, MAC, dll) tetap berupa teks bebas.
     */
    private function kolomSpek(): array
    {
        return [
            'Komputer' => [
                'spec_processor' => 13, 'spec_ram' => 14, 'spec_storage' => 15,
                'spec_vga' => 16, 'spec_psu' => 22, 'spec_sistem_operasi' => 23,
            ],
            'Notebook' => [
                'spec_processor' => 13, 'spec_ram' => 14, 'spec_storage' => 15,
                'spec_vga' => 16, 'spec_ukuran_layar' => 17, 'spec_sistem_operasi' => 23,
            ],
            'Monitor' => [
                'spec_ukuran_layar' => 17, 'spec_resolusi' => 18, 'spec_refresh_rate' => 19,
                'spec_jenis_panel' => 20, 'spec_port' => 21,
            ],
            'Printer' => [
                'jenis_printer' => 24, 'warna_monokrom' => 25, 'konektivitas' => 26,
            ],
            'UPS' => [
                'kapasitas_daya' => 31, 'baterai' => 32,
            ],
            'Switch Hub' => [
                'jumlah_port' => 27, 'kecepatan_port' => 28, 'managed_unmanaged' => 29, 'poe' => 30,
            ],
        ];
    }

    /**
     * Opsi baku yang selalu tersedia di dropdown, walaupun belum ada di data Excel.
     * Ditampilkan paling atas, lalu disusul nilai dari Excel (urut terbanyak).
     */
    private function opsiBawaan(): array
    {
        $processor = [
            'Intel Core i3', 'Intel Core i5', 'Intel Core i7', 'Intel Core i9',
            'AMD Ryzen 3', 'AMD Ryzen 5', 'AMD Ryzen 7', 'AMD Ryzen 9',
        ];
        $ram     = ['4 GB', '8 GB', '16 GB', '32 GB'];
        $storage = ['256 GB NVMe SSD', '512 GB NVMe SSD', '1 TB NVMe SSD'];
        $os      = ['Windows 10 Pro', 'Windows 11 Pro'];

        return [
            'Komputer' => ['spec_processor' => $processor, 'spec_ram' => $ram, 'spec_storage' => $storage, 'spec_sistem_operasi' => $os],
            'Notebook' => ['spec_processor' => $processor, 'spec_ram' => $ram, 'spec_storage' => $storage, 'spec_sistem_operasi' => $os],
            'Router'   => [
                'jumlah_port_lan' => ['1 Port', '2 Port', '4 Port', '5 Port', '8 Port', '10 Port', '16 Port', '24 Port'],
                'jumlah_port_sfp' => ['0 Port', '1 Port', '2 Port', '4 Port', '8 Port'],
            ],
        ];
    }

    private function normalisasiJenis($jenis): string
    {
        $jenis = trim((string) preg_replace('/\s+/', ' ', trim((string) $jenis)));
        if ($jenis === '') {
            $jenis = 'Perangkat IT';
        }

        return $this->jenisAlias[strtolower($jenis)] ?? $jenis;
    }

    /** Rapikan nilai spek; kembalikan null jika kosong / placeholder. */
    private function bersihkanNilai($v): ?string
    {
        $v = str_replace(['Â', '®', '™'], '', (string) $v);   // sisa encoding rusak, mis. "NVIDIAÂ® GeForceÂ®"
        $v = trim((string) (preg_replace('/\s+/u', ' ', $v) ?? $v));

        if ($v === '' || in_array(mb_strtolower($v), ['—', '-', '?', 'null', 'n/a'], true)) {
            return null;
        }

        return $v;
    }

    /**
     * Kumpulkan opsi dropdown tiap field spesifikasi: opsi baku + nilai unik dari Excel.
     * Nilai yang sama beda huruf besar/kecil (mis. "Onboard" / "onboard") digabung ke satu opsi.
     */
    private function kumpulkanOpsi(array $rows): void
    {
        $kolom  = $this->kolomSpek();
        $bawaan = $this->opsiBawaan();

        $cnt = [];
        foreach ($rows as $row) {
            $jenis = $this->normalisasiJenis($row[3] ?? '');
            foreach ($kolom[$jenis] ?? [] as $key => $col) {
                $v = $this->normalisasiSpek($jenis, $key, $row[$col] ?? null);
                if ($v === null) {
                    continue;
                }
                $cnt[$jenis][$key][$v] = ($cnt[$jenis][$key][$v] ?? 0) + 1;
            }
        }

        $this->opsiSpek  = [];
        $this->kanonSpek = [];

        foreach ($this->getBlueprintSpesifikasi() as $kat => $fields) {
            foreach ($fields as $f) {
                $key = $f['key'];
                if (!isset($kolom[$kat][$key]) && empty($bawaan[$kat][$key]) && empty($f['options'])) {
                    continue; // field teks bebas
                }

                $daftar = [];
                $kanon  = [];
                $tambah = function ($v) use (&$daftar, &$kanon) {
                    $v = (string) $v;
                    $l = mb_strtolower($v);
                    if (!isset($kanon[$l])) {
                        $kanon[$l] = $v;
                        $daftar[]  = $v;
                    }
                };

                foreach (array_merge($bawaan[$kat][$key] ?? [], $f['options'] ?? []) as $v) {
                    $tambah($v);
                }

                // Nilai dari Excel: gabung varian huruf besar/kecil, pakai varian terbanyak, urut total terbanyak
                $grup = [];
                foreach ($cnt[$kat][$key] ?? [] as $v => $n) {
                    $v = (string) $v;
                    $l = mb_strtolower($v);
                    $grup[$l]['total'] = ($grup[$l]['total'] ?? 0) + $n;
                    if ($n > ($grup[$l]['maks'] ?? 0)) {
                        $grup[$l]['maks'] = $n;
                        $grup[$l]['v']    = $v;
                    }
                }
                uasort($grup, fn($x, $y) => $y['total'] <=> $x['total']);
                foreach ($grup as $g) {
                    $tambah($g['v']);
                }

                // Varian lain dari nilai yang sama menunjuk ke nilai kanonik
                $this->opsiSpek[$kat][$key]  = $daftar;
                $this->kanonSpek[$kat][$key] = $kanon;
            }
        }
    }

    /** Nilai spek yang dibuang karena tidak valid (mis. kolom tertukar), untuk dilaporkan di akhir. */
    private array $spekDibuang = [];

    /**
     * Normalisasi nilai spesifikasi per field supaya seragam (dipakai untuk opsi dropdown
     * sekaligus nilai atribut aset). Kembalikan null jika nilai kosong / tidak valid.
     */
    private function normalisasiSpek(string $jenis, string $key, $raw): ?string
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
            case 'kapasitas_daya':    return $this->normKapasitasUps($v);
            case 'baterai':           return $this->normBaterai($v);
            case 'managed_unmanaged':
                if (preg_match('/unmanaged/i', $v)) return 'Unmanaged';
                if (preg_match('/smart/i', $v))     return 'Smart Managed';
                if (preg_match('/fully|managed/i', $v)) return 'Fully Managed L2/L3';
                return $v;
            case 'poe':
                if (preg_match('/non/i', $v))              return 'Non-PoE';
                if (preg_match('/poe\s*\+|poe\s*plus/i', $v)) return 'PoE+';
                if (preg_match('/poe/i', $v))              return 'PoE';
                return $v;
        }

        return $v;
    }

    /** Processor: diseragamkan ke level keluarga (Intel Core i5, AMD Ryzen 5, Intel Core 2 Duo, dst). */
    private function normProcessor(string $v): ?string
    {
        if (preg_match('/ryzen\s*([3579])/i', $v, $m))  return 'AMD Ryzen ' . $m[1];
        if (preg_match('/core\s*i([3579])/i', $v, $m))  return 'Intel Core i' . $m[1];
        if (preg_match('/2\s*-?\s*(duo|quad)/i', $v, $m)) return 'Intel Core 2 ' . ucfirst(strtolower($m[1]));
        if (preg_match('/celeron/i', $v))   return 'Intel Celeron';
        if (preg_match('/pentium/i', $v))   return 'Intel Pentium';
        if (preg_match('/centrino/i', $v))  return 'Intel Centrino';
        if (preg_match('/intel/i', $v) && preg_match('/dual-?\s*core/i', $v)) return 'Intel Dual-Core';
        if (preg_match('/athlon/i', $v))    return 'AMD Athlon';
        if (preg_match('/\bFX\b/i', $v))    return 'AMD FX';
        if (preg_match('/amd/i', $v) && preg_match('/\bA(4|6|8|10|12)\b/i', $v)) return 'AMD A-Series';
        if (preg_match('/amd/i', $v) && preg_match('/\bE\d\b/i', $v))            return 'AMD E-Series';
        if (preg_match('/^(amd|intel)$/i', $v) || preg_match('/\d\s*series/i', $v)) return null; // terlalu umum
        return $v;
    }

    /** RAM: "N GB" (tanpa DDR). Nilai bertipe storage (TB / > 128 GB / SSD) dianggap salah kolom. */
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

    /** Storage: "N GB|TB [SSD|NVMe SSD|HDD]". Kapasitas < 16 GB dianggap salah kolom. */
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
        if (preg_match('/nvme|m\.2/i', $v))            $tipe = ' NVMe SSD';
        elseif (preg_match('/ssd|solid state/i', $v))  $tipe = ' SSD';
        elseif (preg_match('/hdd/i', $v))              $tipe = ' HDD';

        return rtrim(rtrim(number_format($n, 1, '.', ''), '0'), '.') . ' ' . $unit . $tipe;
    }

    private function normVga(string $v): ?string
    {
        $v = trim((string) preg_replace('/^(nvmevga:\s*|vga\s+|video\s+)/i', '', $v));
        if (preg_match('/on\s*board/i', $v)) return 'Onboard';
        if (preg_match('/^compaq$/i', $v))   return null;
        if (preg_match('/gforce\s+gt\s*(\d+)/i', $v, $m)) return 'NVIDIA GeForce GT ' . $m[1];

        $v = preg_replace('/nvidia/i', 'NVIDIA', $v);
        $v = preg_replace('/ge?-?force/i', 'GeForce', $v);
        if (preg_match('/^NVIDIA( GeForce)?$/', $v)) return 'NVIDIA GeForce';
        if (preg_match('/intel.*\bhd graphics/i', $v)) return 'Intel HD Graphics';
        if (preg_match('/media accelerator/i', $v))    return 'Intel Graphics Media Accelerator';
        if (preg_match('/^amd radeon graphic$/i', $v)) return 'AMD Radeon Graphics';

        return $v;
    }

    /** PSU: "N W". Nilai non-angka dibiarkan (mis. Enlight EN400), kecuali yang jelas salah kolom. */
    private function normPsu(string $v): ?string
    {
        if (preg_match('/dvd/i', $v)) return null;
        if (preg_match('/^(\d{3,4})\s*(?:w|v|watt)?\b/i', $v, $m)) return $m[1] . ' W';

        return preg_replace_callback('/\ben(\d+)/i', fn($x) => 'EN' . $x[1], $v);
    }

    private function normUkuranLayar(string $v): ?string
    {
        if (preg_match('/(\d+(?:[.,]\d+)?)/', $v, $m)) {
            return str_replace(',', '.', $m[1]) . ' Inch';
        }

        return $v;
    }

    /** Kapasitas UPS: "N VA" (angka polos dianggap VA) atau "N W" bila satuannya watt. */
    private function normKapasitasUps(string $v): ?string
    {
        if (preg_match('/^(\d+)\s*(?:w|watt)\b/i', $v, $m)) return $m[1] . ' W';
        if (preg_match('/(\d+)/', $v, $m)) {
            $n = (int) $m[1];
            if ($n === 7001) $n = 700; // salah ketik di sumber
            return $n . ' VA';
        }

        return $v;
    }

    /** Baterai UPS: "12 V", "12 V 7 Ah", "12 V x 2", atau "12 Ah". */
    private function normBaterai(string $v): ?string
    {
        $volt = preg_match('/(\d+)\s*v\b/i', $v, $mv) ? $mv[1] : null;
        $amp  = preg_match('/(\d+)\s*(?:ah|amp|a)\b/i', $v, $ma) ? $ma[1] : null;

        if ($volt && $amp) return "{$volt} V {$amp} Ah";
        if ($volt) return preg_match('/x\s*(\d+)/i', $v, $mx) ? "{$volt} V x {$mx[1]}" : "{$volt} V";
        if ($amp)  return "{$amp} Ah";
        if (ctype_digit($v)) return $v . ' V';

        return $v;
    }

    /** Samakan nilai atribut aset dengan nilai ternormalisasi / opsi kanonik agar cocok dengan dropdown. */
    private function terapkanKanon(string $jenis, array $attributes, string $noAset = ''): array
    {
        foreach ($this->kanonSpek[$jenis] ?? [] as $key => $kanon) {
            if (!isset($attributes[$key])) {
                continue;
            }
            $asli = (string) $attributes[$key];
            $v    = $this->normalisasiSpek($jenis, $key, $asli);

            if ($v === null) {
                if ($this->bersihkanNilai($asli) !== null) {
                    $this->spekDibuang[] = "{$noAset} [{$jenis}.{$key}]: '{$asli}'";
                }
                $attributes[$key] = null;
                continue;
            }
            $attributes[$key] = $kanon[mb_strtolower($v)] ?? $v;
        }

        return $attributes;
    }

    /**
     * Sinkronkan blueprint spesifikasi inti (label field + opsi dropdown) tanpa menghapus kategori yang ada.
     * Harus dipanggil setelah kumpulkanOpsi().
     */
    private function sinkronkanBlueprintSpesifikasi(): void
    {
        $this->command->info('Menyelaraskan blueprint spesifikasi untuk kategori inti...');
        $blueprint  = $this->getBlueprintSpesifikasi();
        $adaOpsiTbl = Schema::hasTable('master_spec_options');

        if (!$adaOpsiTbl) {
            $this->command->warn('  Tabel master_spec_options tidak ada, opsi dropdown dilewati (field tetap teks). Jalankan migrate dulu.');
        }

        foreach ($blueprint as $kodeKategori => $fields) {
            $kategori = MasterAssetCategory::firstOrCreate(
                ['kode' => $kodeKategori],
                ['nama_tampil' => $kodeKategori, 'is_active' => true]
            );

            // Hapus opsi lama dulu agar tidak jadi yatim, baru field-nya
            $idLama = DB::table('master_spec_fields')->where('category_id', $kategori->id)->pluck('id')->all();
            if ($adaOpsiTbl && !empty($idLama)) {
                DB::table('master_spec_options')->whereIn('field_id', $idLama)->delete();
            }
            DB::table('master_spec_fields')->where('category_id', $kategori->id)->delete();

            foreach ($fields as $urutanField => $f) {
                $opsi = $adaOpsiTbl ? ($this->opsiSpek[$kodeKategori][$f['key']] ?? []) : [];
                $tipe = !empty($opsi) ? 'select' : $f['type'];

                $fieldId = DB::table('master_spec_fields')->insertGetId([
                    'category_id' => $kategori->id,
                    'field_key'   => $f['key'],
                    'label'       => $f['label'],
                    'input_type'  => $tipe,
                    'is_required' => $f['required'] ? 1 : 0,
                    'placeholder' => $this->placeholderField($f, $tipe),
                    'is_optional' => $f['required'] ? 0 : 1,
                    'sort_order'  => $urutanField + 1,
                    'created_at'  => now(),
                    'updated_at'  => now(),
                ]);

                if (empty($opsi)) {
                    continue;
                }

                $batch = [];
                foreach (array_values($opsi) as $i => $nilai) {
                    $batch[] = [
                        'field_id'   => $fieldId,
                        'value'      => $nilai,
                        'sort_order' => $i + 1,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ];
                }
                foreach (array_chunk($batch, 200) as $chunk) {
                    DB::table('master_spec_options')->insert($chunk);
                }

                $this->command->line(sprintf('  ✓ %-11s %-22s %d opsi', $kodeKategori, $f['key'], count($opsi)));
            }
        }
    }

    /** Placeholder yang tampil di form: contoh isian untuk teks, ajakan memilih untuk dropdown. */
    private function placeholderField(array $f, string $tipe): string
    {
        if ($tipe === 'select') {
            return 'Pilih ' . $f['label'];
        }

        $contoh = [
            'serial_number'   => 'Contoh: SN123456789',
            'ip_address'      => 'Contoh: 192.168.1.1',
            'mac_address'     => 'Contoh: AA:BB:CC:DD:EE:FF',
            'versi_routeros'  => 'Contoh: RouterOS 7.14.3',
        ];

        return $contoh[$f['key']] ?? ('Isi ' . $f['label']);
    }

    /** Baca CSV/Excel sumber. Kembalikan [header, rows] atau null jika gagal. */
    private function bacaSumber(): ?array
    {
        $csvPath  = database_path('seeders/Asset_Master_Vismilak_Matched_Spek.csv');
        $xlsxPath = database_path('seeders/Asset_Master_Vismilak_Matched_Spek.xlsx');
        $rootXlsx = base_path('Asset_Master_Vismilak_Matched_Spek.xlsx');

        $rows   = [];
        $header = [];

        if (file_exists($csvPath)) {
            $this->command->info("Membaca data dari CSV: {$csvPath}");
            $handle = fopen($csvPath, 'r');
            if ($handle !== false) {
                $barisPertama = (string) fgets($handle);
                if (substr($barisPertama, 0, 3) === "\xEF\xBB\xBF") {
                    $barisPertama = substr($barisPertama, 3);
                }
                $delim = substr_count($barisPertama, ';') > substr_count($barisPertama, ',') ? ';' : ',';
                $header = str_getcsv($barisPertama, $delim);

                while (($data = fgetcsv($handle, 0, $delim)) !== false) {
                    $rows[] = $data;
                }
                fclose($handle);
            }
        } elseif (file_exists($xlsxPath) || file_exists($rootXlsx)) {
            $targetPath = file_exists($xlsxPath) ? $xlsxPath : $rootXlsx;
            $this->command->info("Membaca data dari Excel: {$targetPath}");
            if (class_exists('\PhpOffice\PhpSpreadsheet\IOFactory')) {
                $spreadsheet = \PhpOffice\PhpSpreadsheet\IOFactory::load($targetPath);
                $sheet = $spreadsheet->getActiveSheet();
                $rows = $sheet->toArray();
                $header = array_shift($rows);
            } else {
                $this->command->error('PhpSpreadsheet tidak ditemukan! Harap gunakan file CSV atau install phpoffice/phpspreadsheet.');
                return null;
            }
        } else {
            $this->command->error('File Asset_Master_Vismilak_Matched_Spek tidak ditemukan!');
            return null;
        }

        return [$header, $rows];
    }

    /**
     * Daftar tabel yang dikosongkan sebelum import data.
     */
    private function tablesToReset(): array
    {
        return [
            'aset_disposisi',
            'pindah_aset',
            'perpindahan_aset',
            // Log & checkpoint terikat assignment_id; kalau tidak ikut dikosongkan, ID baru
            // akan "mewarisi" riwayat lama (activity log bertanggal mundur).
            'assignment_revision_logs',
            'assignment_checkpoints',
            'dokumentasi_aset',
            // Modul turunan yang menunjuk ke aset_id / assignment_id (servis, preventif, peminjaman, distribusi)
            (new ServisRequest())->getTable(),
            'preventif_record_items',
            'preventif_records',
            'master_lending_units',
            'distribution_items',
            'distributions',
            'distribution',
            (new Assignment())->getTable(),
            'asset_attributes',
            (new Aset())->getTable(),
            (new MasterSubDepartemen())->getTable(),
            (new MasterDepartemen())->getTable(),
            (new MasterRuangan())->getTable(),
            (new MasterLokasi())->getTable(),
            (new MasterBrand())->getTable(),
            (new MasterPtPemilik())->getTable(),
        ];
    }

    private function resetTables(): void
    {
        Schema::disableForeignKeyConstraints();

        foreach ($this->tablesToReset() as $table) {
            if (Schema::hasTable($table)) {
                DB::table($table)->truncate();
                $this->command->warn("  ✓ Tabel transaksi dikosongkan: {$table}");
            }
        }

        // QR Pool TIDAK dihapus (stiker fisik sudah tercetak): cukup dilepas dari aset lama.
        if (Schema::hasTable('qr_pool')) {
            $dilepas = DB::table('qr_pool')
                ->where(fn($q) => $q->whereNotNull('aset_id')->orWhere('status', '!=', 'kosong'))
                ->update(['status' => 'kosong', 'aset_id' => null, 'updated_at' => now()]);
            $this->command->warn("  ✓ QR Pool dilepas dari aset lama (status → kosong): {$dilepas} kode");
        }

        // Log KPI dipertahankan, tapi referensi task lama dilepas agar tidak menunjuk assignment baru.
        if (Schema::hasTable('kpi_performance_logs') && Schema::hasColumn('kpi_performance_logs', 'task_id')) {
            DB::table('kpi_performance_logs')->whereNotNull('task_id')->update(['task_id' => null]);
            $this->command->warn('  ✓ kpi_performance_logs: task_id dikosongkan');
        }

        Schema::enableForeignKeyConstraints();
    }

    private function findAdminId(): ?int
    {
        $adminNames = ['admin', 'superadmin', 'super_admin', 'super-admin', 'administrator'];

        if (Schema::hasColumn('users', 'role_id')) {
            $id = DB::table('users')->where('role_id', self::ADMIN_ROLE_ID)->orderBy('id')->value('id');
            if ($id) return (int) $id;
        }

        if (Schema::hasTable('model_has_roles')) {
            $id = DB::table('model_has_roles')
                ->where('role_id', self::ADMIN_ROLE_ID)
                ->where('model_type', 'like', '%User')
                ->orderBy('model_id')
                ->value('model_id');
            if ($id) return (int) $id;
        }

        if (Schema::hasTable('role_user')) {
            $id = DB::table('role_user')->where('role_id', self::ADMIN_ROLE_ID)->orderBy('user_id')->value('user_id');
            if ($id) return (int) $id;
        }

        foreach (['role', 'roles', 'level', 'user_type', 'tipe_user'] as $col) {
            if (Schema::hasColumn('users', $col)) {
                $id = DB::table('users')
                    ->whereIn(DB::raw("LOWER({$col})"), $adminNames)
                    ->orderBy('id')
                    ->value('id');
                if ($id) return (int) $id;
            }
        }

        if (Schema::hasTable('roles') && Schema::hasTable('model_has_roles')) {
            $id = DB::table('model_has_roles')
                ->join('roles', 'roles.id', '=', 'model_has_roles.role_id')
                ->whereIn(DB::raw('LOWER(roles.name)'), $adminNames)
                ->where('model_has_roles.model_type', 'like', '%User')
                ->orderBy('model_has_roles.model_id')
                ->value('model_has_roles.model_id');
            if ($id) return (int) $id;
        }

        $this->command->warn('User admin tidak ditemukan, memakai user pertama.');
        $id = DB::table('users')->orderBy('id')->value('id');

        return $id ? (int) $id : null;
    }

    private function tampilkanPemetaanKolom(array $header): void
    {
        $dipakai = [
            0 => 'no_it', 1 => 'no_aset', 2 => 'no_sap', 3 => 'jenis', 4 => 'brand', 5 => 'tipe',
            6 => 'divisi', 7 => 'departemen', 8 => 'pengguna', 9 => 'lokasi', 10 => 'ruangan',
            11 => 'status', 12 => 'tahun', 13 => 'processor', 14 => 'ram', 15 => 'storage',
            16 => 'vga', 17 => 'layar', 18 => 'resolusi', 19 => 'refresh', 20 => 'panel',
            21 => 'port_input', 22 => 'psu', 23 => 'os', 24 => 'printer_tipe', 25 => 'warna_print',
            26 => 'koneksi', 27 => 'jml_port', 28 => 'speed_port', 29 => 'mgmt_switch', 30 => 'poe',
            31 => 'kap_daya_ups', 32 => 'baterai_ups', 33 => 'serial_no',
        ];

        $this->command->info('Pemetaan kolom (indeks seeder <=> header di file):');
        foreach ($dipakai as $idx => $label) {
            $namaHeader = trim((string) ($header[$idx] ?? '(tidak ada)'));
            $this->command->line(sprintf('  [%2d] %-14s <=> %s', $idx, $label, $namaHeader));
        }
    }

    private function cekKetidakcocokanSpek(string $jenis, array $s): ?string
    {
        $isi = fn(string $k) => ($s[$k] ?? '—') !== '—' && ($s[$k] ?? '') !== '';
        $j   = strtolower($jenis);

        $punyaSpekKomputer = $isi('proc') || $isi('ram') || $isi('storage');
        $punyaSpekPrinter  = $isi('printerTipe') || $isi('warnaPrint');
        $punyaSpekUps      = $isi('kapDayaUps') || $isi('bateraiUps');

        if ($j === 'printer' && $punyaSpekKomputer) {
            return 'berlabel Printer tetapi berspek komputer (Processor/RAM/Storage terisi)';
        }
        if (in_array($j, ['notebook', 'komputer'], true) && ($punyaSpekPrinter || $punyaSpekUps)) {
            return "berlabel {$jenis} tetapi berspek printer/UPS";
        }
        if ($j === 'monitor' && ($punyaSpekUps || $punyaSpekKomputer)) {
            return 'berlabel Monitor tetapi berspek UPS/komputer';
        }
        if ($j === 'ups' && ($isi('layar') || $isi('resolusi') || $punyaSpekKomputer)) {
            return 'berlabel UPS tetapi berspek monitor/komputer';
        }

        return null;
    }

    public function run(): void
    {
        if (app()->environment('production')) {
            $this->command->error('PERINGATAN: seeder ini akan MENGHAPUS SEMUA data transaksi aset di PRODUCTION.');
            if (!$this->command->confirm('Yakin ingin melanjutkan?', false)) {
                $this->command->info('Dibatalkan.');
                return;
            }
        }

        // 1. Baca file CSV atau Excel
        $sumber = $this->bacaSumber();
        if ($sumber === null) {
            return;
        }
        [$header, $rows] = $sumber;

        // 2. Kumpulkan opsi dropdown dari data, lalu sinkronkan kategori inti, field & opsinya
        $this->kumpulkanOpsi($rows);
        $this->sinkronkanBlueprintSpesifikasi();

        $this->tampilkanPemetaanKolom($header);

        // 3. Bersihkan transaksi data lama
        $this->command->info('Mengosongkan tabel transaksi aset...');
        $this->resetTables();

        $ptDefault = MasterPtPemilik::firstOrCreate(
            ['kode_pt' => 'GD'],
            ['nama_pt' => 'PT Gelora Djaja', 'is_active' => true]
        );

        $actorId = $this->findAdminId();
        if (!$actorId) {
            $this->command->error('Tabel users kosong! Buat minimal 1 user dulu, lalu jalankan ulang seeder ini.');
            return;
        }
        $this->command->info("Memakai user ID {$actorId} sebagai pelaksana/kurir/supervisor (prioritas: admin).");

        $totalData = count($rows);
        $this->command->info("Memulai proses seeding {$totalData} data aset...");

        // Inisialisasi variabel pelacak di awal fungsi run()
        $count        = 0;
        $sudahDipakai = [];
        $dilewati     = [];
        $mismatch     = [];
        $perJenis     = [];
        $fallbackNoIt = 0;

        DB::beginTransaction();

        try {
            foreach ($rows as $idx => $row) {
                $baris = $idx + 2;

                // 1. Identitas & Penempatan
                $noIt       = trim((string) ($row[0] ?? ''));
                $noAset     = trim((string) ($row[1] ?? ''));
                $noSap      = trim((string) ($row[2] ?? ''));
                $jenis      = trim((string) ($row[3] ?? 'Perangkat IT'));
                $brand      = trim((string) ($row[4] ?? 'Unknown'));
                $tipe       = trim((string) ($row[5] ?? '—'));
                $divisi     = trim((string) ($row[6] ?? 'Support'));
                $dept       = trim((string) ($row[7] ?? 'General'));
                $pengguna   = trim((string) ($row[8] ?? 'User Terdaftar'));
                $lokasi     = trim((string) ($row[9] ?? 'GD Factory - Buntaran 09'));
                $ruangan    = trim((string) ($row[10] ?? '—'));
                $status     = strtolower(trim((string) ($row[11] ?? 'terdistribusi')));

                $jenis = preg_replace('/\s+/', ' ', $jenis);
                if ($jenis === '') {
                    $jenis = 'Perangkat IT';
                }
                $jenis = $this->jenisAlias[strtolower($jenis)] ?? $jenis;

                // 2. Tahun Pembelian
                $rawTahun = trim((string) ($row[12] ?? ''));
                if ($rawTahun === '' || $rawTahun === '—' || $rawTahun === '-' || $rawTahun === '?' || strtolower($rawTahun) === 'null') {
                    $tahunBeli = 'Belum Ada Tahun';
                } elseif (preg_match('/\b(19\d{2}|20\d{2})\b/', $rawTahun, $matches)) {
                    $tahunBeli = $matches[1];
                } else {
                    $tahunBeli = !empty($rawTahun) ? $rawTahun : 'Belum Ada Tahun';
                }

                // 3. Spesifikasi Teknis Lengkap dari Kolom Excel
                $proc        = trim((string) ($row[13] ?? '—'));
                $ram         = trim((string) ($row[14] ?? '—'));
                $storage     = trim((string) ($row[15] ?? '—'));
                $vga         = trim((string) ($row[16] ?? '—'));
                $layar       = trim((string) ($row[17] ?? '—'));
                $resolusi    = trim((string) ($row[18] ?? '—'));
                $refresh     = trim((string) ($row[19] ?? '—'));
                $panel       = trim((string) ($row[20] ?? '—'));
                $portInput   = trim((string) ($row[21] ?? '—'));
                $psu         = trim((string) ($row[22] ?? '—'));
                $os          = trim((string) ($row[23] ?? '—'));
                $printerTipe = trim((string) ($row[24] ?? '—'));
                $warnaPrint  = trim((string) ($row[25] ?? '—'));
                $koneksi     = trim((string) ($row[26] ?? '—'));
                $jmlPort     = trim((string) ($row[27] ?? '—'));
                $speedPort   = trim((string) ($row[28] ?? '—'));
                $mgmtSwitch  = trim((string) ($row[29] ?? '—'));
                $poe         = trim((string) ($row[30] ?? '—'));
                $kapDayaUps  = trim((string) ($row[31] ?? '—'));
                $bateraiUps  = trim((string) ($row[32] ?? '—'));
                $serialNo    = trim((string) ($row[33] ?? '—'));

                if (empty($noAset) && empty($noIt)) {
                    continue;
                }

                if ($noAset === '' || $noAset === '—' || $noAset === '-') {
                    $noAset = $noIt;
                    $fallbackNoIt++;
                }

                $cekDuplikatKey = strtolower($noAset);
                if (isset($sudahDipakai[$cekDuplikatKey])) {
                    $dilewati[] = "Baris {$baris}: no_aset '{$noAset}' duplikat dengan baris {$sudahDipakai[$cekDuplikatKey]} ({$jenis} {$brand} {$tipe})";
                    continue;
                }
                $sudahDipakai[$cekDuplikatKey] = $baris;

                $alasan = $this->cekKetidakcocokanSpek($jenis, [
                    'proc' => $proc, 'ram' => $ram, 'storage' => $storage, 'layar' => $layar,
                    'resolusi' => $resolusi, 'printerTipe' => $printerTipe, 'warnaPrint' => $warnaPrint,
                    'kapDayaUps' => $kapDayaUps, 'bateraiUps' => $bateraiUps,
                ]);
                if ($alasan !== null) {
                    $mismatch[] = "Baris {$baris} ({$noAset}): {$alasan}";
                }

                // Daftarkan kategori otomatis jika belum ada di blueprint
                MasterAssetCategory::firstOrCreate(
                    ['kode' => $jenis],
                    ['nama_tampil' => $jenis, 'is_active' => true]
                );

                if (!empty($brand) && $brand !== 'Unknown') {
                    MasterBrand::firstOrCreate(
                        ['nama_brand' => $brand],
                        [
                            'kode_brand' => strtoupper(substr(preg_replace('/[^A-Za-z0-9]/', '', $brand), 0, 5)),
                            'keterangan' => 'Import Master Excel',
                            'is_active'  => true,
                        ]
                    );
                }

                $masterDept = MasterDepartemen::firstOrCreate(
                    ['nama_departemen' => $divisi],
                    ['is_active' => true]
                );

                if (!empty($dept)) {
                    MasterSubDepartemen::firstOrCreate([
                        'departemen_id'       => $masterDept->id,
                        'nama_sub_departemen' => $dept,
                    ], ['is_active' => true]);
                }

                $masterLokasi = MasterLokasi::firstOrCreate(
                    ['nama_lokasi' => $lokasi],
                    ['is_active' => true]
                );

                $masterRuanganId = null;
                if (!empty($ruangan) && $ruangan !== '—') {
                    $masterRuang = MasterRuangan::firstOrCreate(
                        ['nama_ruangan' => $ruangan],
                        ['is_active' => true]
                    );
                    $masterRuanganId = $masterRuang->id;
                }

                $isReady      = ($status === 'ready');
                $isLiquidated = ($status === 'liquidated');

                $disposisiNilai = match ($status) {
                    'liquidated' => 'liquidated',
                    'ready'      => 'siap_distribusi',
                    default      => 'ditahan',
                };

                $dataAset = [
                    'no_sap'             => (!empty($noSap) && $noSap !== '—') ? $noSap : null,
                    'rfid_code'          => (!empty($noIt) && $noIt !== '—') ? $noIt : $noAset,
                    'pt_pemilik_id'      => $ptDefault->id,
                    'status'             => $status,
                    'disposisi'          => $disposisiNilai,
                    'is_siap_distribusi' => $isReady ? 1 : 0,
                ];

                if (Schema::hasColumn('aset', 'tahun_pembelian')) {
                    $colType = Schema::getColumnType('aset', 'tahun_pembelian');
                    if (in_array($colType, ['integer', 'int', 'year', 'smallint'])) {
                        $dataAset['tahun_pembelian'] = is_numeric($tahunBeli) ? (int) $tahunBeli : null;
                    } else {
                        $dataAset['tahun_pembelian'] = $tahunBeli;
                    }
                }

                $aset = Aset::updateOrCreate(
                    ['no_aset' => $noAset],
                    $dataAset
                );

                // Pemetaan Atribut Spesifikasi EAV Lengkap
                $attributes = [
                    'jenis'               => $jenis,
                    'brand'               => $brand,
                    'tipe'                => $tipe,
                    'kondisi'             => $isLiquidated ? 'rusak_berat' : 'baik',
                    'legacy_id'           => $noIt,
                    'tahun_pembelian'     => $tahunBeli,
                    'nama_pengguna'       => $pengguna,
                    'departemen'          => $divisi,
                    'sub_departemen'      => $dept,
                    'lokasi_ruang'        => $lokasi,
                    'ruangan'             => $ruangan,

                    // Spesifikasi Komputer & Notebook
                    'spec_processor'      => ($proc !== '—' && $proc !== '') ? $proc : null,
                    'spec_ram'            => ($ram !== '—' && $ram !== '') ? $ram : null,
                    'spec_storage'        => ($storage !== '—' && $storage !== '') ? $storage : null,
                    'spec_vga'            => ($vga !== '—' && $vga !== '') ? $vga : null,
                    'spec_ukuran_layar'   => ($layar !== '—' && $layar !== '') ? $layar : null,
                    'spec_psu'            => ($psu !== '—' && $psu !== '') ? $psu : null,
                    'spec_sistem_operasi' => ($os !== '—' && $os !== '') ? $os : null,

                    // Spesifikasi Monitor
                    'spec_resolusi'       => ($resolusi !== '—' && $resolusi !== '') ? $resolusi : null,
                    'spec_refresh_rate'   => ($refresh !== '—' && $refresh !== '') ? $refresh : null,
                    'spec_jenis_panel'    => ($panel !== '—' && $panel !== '') ? $panel : null,
                    'spec_port'           => ($portInput !== '—' && $portInput !== '') ? $portInput : null,

                    // Spesifikasi Printer
                    'jenis_printer'       => ($printerTipe !== '—' && $printerTipe !== '') ? $printerTipe : null,
                    'warna_monokrom'      => ($warnaPrint !== '—' && $warnaPrint !== '') ? $warnaPrint : null,
                    'konektivitas'        => ($koneksi !== '—' && $koneksi !== '') ? $koneksi : null,

                    // Spesifikasi Switch & Jaringan
                    'jumlah_port'         => ($jmlPort !== '—' && $jmlPort !== '') ? $jmlPort : null,
                    'kecepatan_port'      => ($speedPort !== '—' && $speedPort !== '') ? $speedPort : null,
                    'managed_unmanaged'   => ($mgmtSwitch !== '—' && $mgmtSwitch !== '') ? $mgmtSwitch : null,
                    'poe'                 => ($poe !== '—' && $poe !== '') ? $poe : null,

                    // Spesifikasi UPS
                    'kapasitas_daya'      => ($kapDayaUps !== '—' && $kapDayaUps !== '') ? $kapDayaUps : null,
                    'baterai'             => ($bateraiUps !== '—' && $bateraiUps !== '') ? $bateraiUps : null,

                    // Serial Number Pabrik
                    'serial_number'       => ($serialNo !== '—' && $serialNo !== '') ? $serialNo : null,
                ];

                $attributes = $this->terapkanKanon($jenis, $attributes, $noAset);

                DB::table('asset_attributes')->where('aset_id', $aset->id)->delete();

                foreach ($attributes as $attrName => $attrValue) {
                    if ($attrValue === null || $attrValue === '—' || $attrValue === '') {
                        continue;
                    }

                    DB::table('asset_attributes')->insert([
                        'aset_id'         => $aset->id,
                        'attribute_name'  => $attrName,
                        'attribute_value' => (string) $attrValue,
                        'created_at'      => now(),
                        'updated_at'      => now(),
                    ]);
                }

                // Injeksi Riwayat Distribusi
                if ($status === 'terdistribusi') {
                    $assignment = Assignment::firstOrCreate(
                        [
                            'aset_id'     => $aset->id,
                            'jenis_tugas' => 'distribusi_divisi',
                        ],
                        [
                            'assigned_by'        => $actorId,
                            'assigned_to'        => $actorId,
                            'status'             => 'selesai_acc',
                            'deskripsi'          => "Distribusi bawaan migrasi master Excel kepada {$pengguna} ({$divisi})",
                            'progress_percent'   => 100,
                            'confirmed_at'       => now(),
                            'catatan_supervisor' => 'Distribusi awal dari master data Excel',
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
                            'lokasi_ruang'         => $lokasi,
                            'master_lokasi_id'     => $masterLokasi->id,
                            'ruangan'              => $ruangan,
                            'master_ruangan_id'    => $masterRuanganId,
                            'keterangan_lapangan'  => 'Distribusi bawaan master data Excel',
                            'created_at'           => now(),
                            'updated_at'           => now(),
                        ]
                    );
                }

                // Injeksi Pindah Aset jika Liquidated
                if ($isLiquidated) {
                    $adaDiStorage = DB::table('pindah_aset')->where('aset_id', $aset->id)->first();
                    if (!$adaDiStorage) {
                        $pindahId = DB::table('pindah_aset')->insertGetId([
                            'no_pindah'             => 'RET-LEGACY-' . $aset->id,
                            'aset_id'               => $aset->id,
                            'supervisor_id'         => $actorId,
                            'status'                => 'selesai_acc',
                            'status_sebelum'        => 'liquidated',
                            'alasan_pemindahan'     => 'Aset afkir/liquidated dari data historis',
                            'lokasi_penyimpanan_ts' => ($ruangan && $ruangan !== '—') ? $ruangan : 'Storage TS / Gudang Waste',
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
                }

                $perJenis[$jenis] = ($perJenis[$jenis] ?? 0) + 1;
                $count++;
            }

            DB::commit();
            $this->command->info("SELESAI! Sebanyak {$count} aset berhasil dimasukkan lengkap dengan spesifikasinya.");

            ksort($perJenis);
            $this->command->info('Rekap per kategori:');
            foreach ($perJenis as $namaJenis => $jml) {
                $this->command->line(sprintf('  %-45s %d', $namaJenis, $jml));
            }

            if ($fallbackNoIt > 0) {
                $this->command->warn("{$fallbackNoIt} baris tidak punya no_aset, memakai no_it sebagai no_aset.");
            }

            if (!empty($dilewati)) {
                $this->command->warn('Baris dilewati karena no_aset duplikat: ' . count($dilewati));
                foreach (array_slice($dilewati, 0, 50) as $d) {
                    $this->command->line('  - ' . $d);
                }
            }

            if (!empty($mismatch)) {
                $this->command->warn('Kategori tidak cocok dengan spesifikasi: ' . count($mismatch) . ' baris (kemungkinan kolom bergeser / data tertukar)');
                foreach (array_slice($mismatch, 0, 50) as $m) {
                    $this->command->line('  - ' . $m);
                }
            }

            if (!empty($this->spekDibuang)) {
                $this->command->warn('Nilai spek dibuang karena tidak valid / salah kolom: ' . count($this->spekDibuang));
                foreach (array_slice($this->spekDibuang, 0, 50) as $d) {
                    $this->command->line('  - ' . $d);
                }
            }

        } catch (\Exception $e) {
            DB::rollBack();
            $this->command->error('Terjadi error saat proses seeding: ' . $e->getMessage());
            throw $e;
        }
    }
}