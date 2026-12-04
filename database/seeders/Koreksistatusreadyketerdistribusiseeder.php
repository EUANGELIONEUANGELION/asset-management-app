<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use App\Models\Aset;
use App\Models\Assignment;
use App\Models\MasterDepartemen;
use App\Models\MasterSubDepartemen;
use App\Models\MasterLokasi;
use App\Models\MasterRuangan;
use App\Models\MasterBrand;
use App\Models\MasterAssetCategory;

/**
 * Seeder KOREKSI: mengubah aset yang salah berstatus "ready" menjadi "terdistribusi",
 * lengkap dengan data bawaan distribusi (assignment + perpindahan_aset) seperti pada
 * LegacyMatchedAssetSeeder / TestNormalizedAssetSeeder.
 *
 * Sumber kebenaran: baris berstatus "ready" di
 *   - Asset_Master_Vismilak_Matched_Spek.xlsx   (data legacy)
 *   - Test_Normalized_Asset_Master.xlsx          (sheet "Asset Master Format")
 * Semua baris itu sebenarnya sudah terdistribusi.
 *
 * TIDAK mengosongkan tabel apa pun. Aman dijalankan ulang (idempoten).
 * Hanya aset yang di DATABASE masih berstatus "ready" yang disentuh. Aset yang sudah
 * diubah lewat aplikasi (status bukan ready lagi) dibiarkan apa adanya.
 *
 * Aset "ready" di DB yang TIDAK ada di daftar ready Excel (mis. stok baru yang memang
 * ready) juga tidak disentuh.
 *
 * Aset dilewati + dilaporkan bila:
 *   - ada riwayat pindah_aset (retur / liquidasi) -> kemungkinan ready yang sah
 *   - ada assignment distribusi_divisi yang belum selesai_acc (sedang berjalan)
 *
 * Kolom aset yang diubah: status, disposisi, is_siap_distribusi.
 * Atribut penempatan (nama_pengguna, departemen, dst) hanya DIISI bila belum ada / kosong,
 * jadi hasil edit manual lewat aplikasi tidak tertimpa. Spesifikasi teknis tidak disentuh.
 *
 * Jalankan:  php artisan db:seed --class=KoreksiStatusReadyKeTerdistribusiSeeder
 * Seeder akan menawarkan DRY-RUN dulu (default: ya). Dengan --no-interaction seeder
 * otomatis berjalan sebagai dry-run (tidak menyimpan apa pun).
 */
class KoreksiStatusReadyKeTerdistribusiSeeder extends Seeder
{
    /** ID role admin di tabel roles */
    private const ADMIN_ROLE_ID = 9;

    /**
     * Nama pengguna (huruf kecil) yang DIKECUALIKAN dari koreksi, mis. ['gudang ts']
     * bila ternyata ada aset yang memang benar-benar stok di gudang. Default: tidak ada.
     */
    private const KECUALIKAN_PENGGUNA = [];

    /** Sumber data: nama file (tanpa ekstensi) => nama sheet yang dibaca (null = sheet pertama). */
    private const SUMBER = [
        'Asset_Master_Vismilak_Matched_Spek' => null,
        'Test_Normalized_Asset_Master'       => 'Asset Master Format',
    ];

    // ------------------------------------------------------------------ //
    // Helper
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

    private function sel($row, int $i, string $default = ''): string
    {
        return $this->bersihkanNilai($row[$i] ?? null) ?? $default;
    }

    /** Baca satu file sumber. Kembalikan baris data (tanpa header) atau null bila gagal. */
    private function bacaSumber(string $nama, ?string $namaSheet): ?array
    {
        $kandidat = [
            database_path("seeders/{$nama}.xlsx"),
            base_path("{$nama}.xlsx"),
            database_path("seeders/{$nama}.csv"),
        ];
        $path = collect($kandidat)->first(fn($p) => file_exists($p));

        if (!$path) {
            $this->command->warn("  File {$nama}.xlsx tidak ditemukan (database/seeders/ atau root project), dilewati.");
            return null;
        }
        $this->command->info("Membaca: {$path}");

        if (str_ends_with($path, '.csv')) {
            $handle = fopen($path, 'r');
            $baris1 = (string) fgets($handle);
            if (substr($baris1, 0, 3) === "\xEF\xBB\xBF") {
                $baris1 = substr($baris1, 3);
            }
            $delim = substr_count($baris1, ';') > substr_count($baris1, ',') ? ';' : ',';
            $rows  = [];
            while (($d = fgetcsv($handle, 0, $delim)) !== false) {
                $rows[] = $d;
            }
            fclose($handle);

            return $rows;
        }

        if (!class_exists('\PhpOffice\PhpSpreadsheet\IOFactory')) {
            $this->command->error('PhpSpreadsheet tidak ditemukan! Install phpoffice/phpspreadsheet atau pakai CSV.');
            return null;
        }

        $spreadsheet = \PhpOffice\PhpSpreadsheet\IOFactory::load($path);
        $sheet = ($namaSheet ? $spreadsheet->getSheetByName($namaSheet) : null) ?? $spreadsheet->getSheet(0);
        $rows  = $sheet->toArray(null, true, false, false);   // nilai mentah, tanpa format sel
        array_shift($rows);                                    // buang header

        return $rows;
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

    /** Isi atribut EAV hanya bila belum ada / kosong (tidak menimpa hasil edit lewat aplikasi). */
    private function isiAtributBilaKosong(int $asetId, string $nama, ?string $nilai): void
    {
        if ($nilai === null || $nilai === '') {
            return;
        }

        $ada = DB::table('asset_attributes')
            ->where('aset_id', $asetId)->where('attribute_name', $nama)->first();

        if (!$ada) {
            DB::table('asset_attributes')->insert([
                'aset_id'         => $asetId,
                'attribute_name'  => $nama,
                'attribute_value' => $nilai,
                'created_at'      => now(),
                'updated_at'      => now(),
            ]);
        } elseif (trim((string) $ada->attribute_value) === '') {
            DB::table('asset_attributes')->where('id', $ada->id)
                ->update(['attribute_value' => $nilai, 'updated_at' => now()]);
        }
    }

    // ------------------------------------------------------------------ //
    // Proses utama
    // ------------------------------------------------------------------ //

    public function run(): void
    {
        $dryRun = $this->command->confirm(
            'Jalankan sebagai DRY-RUN dulu (hanya simulasi, tidak ada data yang disimpan)?',
            true
        );
        $this->command->warn($dryRun
            ? 'MODE DRY-RUN: semua perubahan akan di-rollback di akhir.'
            : 'MODE SIMPAN: perubahan akan disimpan ke database.');

        $actorId = $this->findAdminId();
        if (!$actorId) {
            $this->command->error('Tabel users kosong! Buat minimal 1 user dulu, lalu jalankan ulang seeder ini.');
            return;
        }

        // 1. Kumpulkan seluruh baris "ready" dari semua file sumber
        $targets = [];
        foreach (self::SUMBER as $nama => $sheet) {
            $rows = $this->bacaSumber($nama, $sheet);
            if ($rows === null) {
                continue;
            }
            $ready = 0;
            foreach ($rows as $idx => $row) {
                if (strtolower($this->sel($row, 11)) !== 'ready') {
                    continue;
                }
                $ready++;
                $targets[] = ['file' => $nama, 'baris' => $idx + 2, 'row' => $row];
            }
            $this->command->line("  {$ready} baris berstatus ready di {$nama}");
        }

        if (empty($targets)) {
            $this->command->warn('Tidak ada baris ready di file sumber. Tidak ada yang dikerjakan.');
            return;
        }

        $tbAset       = (new Aset())->getTable();
        $diproses     = [];      // aset_id => true (hindari proses ganda antar file)
        $berhasil     = 0;
        $tidakDitemu  = [];
        $sudahBerubah = [];
        $dilewati     = [];
        $dikecualikan = 0;
        $perJenis     = [];

        DB::beginTransaction();

        try {
            foreach ($targets as $t) {
                $row   = $t['row'];
                $label = "{$t['file']} baris {$t['baris']}";

                $noIt     = $this->sel($row, 0);
                $noAset   = $this->sel($row, 1);
                $jenis    = preg_replace('/\s+/', ' ', $this->sel($row, 3, 'Perangkat IT'));
                $divisi   = $this->sel($row, 6, 'Support');
                $dept     = $this->sel($row, 7, 'General');
                $pengguna = $this->sel($row, 8, 'User Terdaftar');
                $lokasi   = $this->sel($row, 9);              // boleh kosong
                $ruangan  = $this->sel($row, 10);

                if ($noAset === '' && $noIt === '') {
                    continue;
                }
                if ($noAset === '') {
                    $noAset = $noIt;                          // aturan yang sama dengan seeder lama
                }

                if (in_array(mb_strtolower($pengguna), self::KECUALIKAN_PENGGUNA, true)) {
                    $dikecualikan++;
                    continue;
                }

                // 2. Cari aset di database (no_aset dulu, cadangan: rfid_code = Nomor IT)
                $aset = Aset::where('no_aset', $noAset)->first();
                if (!$aset && $noIt !== '') {
                    $aset = Aset::where('rfid_code', $noIt)->first();
                }
                if (!$aset) {
                    $tidakDitemu[] = "{$label}: no_aset '{$noAset}' (Nomor IT {$noIt}) tidak ada di database";
                    continue;
                }
                if (isset($diproses[$aset->id])) {
                    continue;
                }
                $diproses[$aset->id] = true;

                // 3. Hanya sentuh yang di DB masih "ready"
                if (strtolower((string) $aset->status) !== 'ready') {
                    $sudahBerubah[] = "{$aset->no_aset}: status di DB sudah '{$aset->status}', tidak disentuh";
                    continue;
                }

                // 4. Pengaman: jangan timpa ready yang sah / distribusi yang sedang berjalan
                if (Schema::hasTable('pindah_aset') && DB::table('pindah_aset')->where('aset_id', $aset->id)->exists()) {
                    $dilewati[] = "{$aset->no_aset}: punya riwayat pindah_aset (retur/liquidasi), cek manual";
                    continue;
                }
                $distribusiAda = Assignment::where('aset_id', $aset->id)
                    ->where('jenis_tugas', 'distribusi_divisi')->first();
                if ($distribusiAda && $distribusiAda->status !== 'selesai_acc') {
                    $dilewati[] = "{$aset->no_aset}: ada distribusi_divisi berstatus '{$distribusiAda->status}' (sedang berjalan), cek manual";
                    continue;
                }

                // 5. Master data pendukung (firstOrCreate: aman, tidak menghapus apa pun)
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
                $masterRuanganId = $ruangan !== ''
                    ? MasterRuangan::firstOrCreate(['nama_ruangan' => $ruangan], ['is_active' => true])->id
                    : null;

                // 6. Ubah status aset: ready -> terdistribusi (sama dengan seeder lama untuk status terdistribusi)
                $aset->update([
                    'status'             => 'terdistribusi',
                    'disposisi'          => 'ditahan',
                    'is_siap_distribusi' => 0,
                ]);

                // 7. Atribut penempatan: hanya diisi bila belum ada
                $this->isiAtributBilaKosong($aset->id, 'nama_pengguna',  $pengguna);
                $this->isiAtributBilaKosong($aset->id, 'departemen',     $divisi);
                $this->isiAtributBilaKosong($aset->id, 'sub_departemen', $dept !== '' ? $dept : null);
                $this->isiAtributBilaKosong($aset->id, 'lokasi_ruang',   $lokasi !== '' ? $lokasi : null);
                $this->isiAtributBilaKosong($aset->id, 'ruangan',        $ruangan !== '' ? $ruangan : null);

                // 8. Riwayat distribusi bawaan (persis seperti seeder lama)
                $assignment = Assignment::firstOrCreate(
                    ['aset_id' => $aset->id, 'jenis_tugas' => 'distribusi_divisi'],
                    [
                        'assigned_by'        => $actorId,
                        'assigned_to'        => $actorId,
                        'status'             => 'selesai_acc',
                        'deskripsi'          => "Distribusi bawaan (koreksi status ready) kepada {$pengguna} ({$divisi})",
                        'progress_percent'   => 100,
                        'confirmed_at'       => now(),
                        'catatan_supervisor' => 'Koreksi status ready -> terdistribusi dari master data Excel',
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
                        'keterangan_lapangan'  => 'Distribusi bawaan koreksi status ready dari master data Excel',
                        'created_at'           => now(),
                        'updated_at'           => now(),
                    ]
                );

                $perJenis[$jenis] = ($perJenis[$jenis] ?? 0) + 1;
                $berhasil++;
            }

            $dryRun ? DB::rollBack() : DB::commit();
        } catch (\Throwable $e) {
            DB::rollBack();
            $this->command->error('Terjadi error, SEMUA perubahan dibatalkan: ' . $e->getMessage());
            throw $e;
        }

        // 9. Laporan
        $this->command->newLine();
        $this->command->info(($dryRun ? '[DRY-RUN] ' : '') . "SELESAI! {$berhasil} aset " . ($dryRun ? 'AKAN diubah' : 'diubah') . ' dari ready menjadi terdistribusi.');
        $this->command->line(sprintf(
            '  Ringkasan: %d baris ready di Excel = %d diubah + %d sudah berubah di DB + %d dilewati (pengaman) + %d tidak ditemukan + %d dikecualikan',
            count($targets), $berhasil, count($sudahBerubah), count($dilewati), count($tidakDitemu), $dikecualikan
        ));

        ksort($perJenis);
        foreach ($perJenis as $nama => $jml) {
            $this->command->line(sprintf('    %-30s %d', $nama, $jml));
        }

        $sisaReady = DB::table($tbAset)->whereRaw('LOWER(status) = ?', ['ready'])->count();
        $this->command->line($dryRun
            ? "  Aset berstatus ready di DB saat ini: {$sisaReady} (belum berubah karena dry-run)"
            : "  Aset berstatus ready di DB sekarang: {$sisaReady} (yang tersisa bukan bagian dari daftar koreksi / dilewati)");

        foreach ([
            'Dilewati karena pengaman (cek manual)'           => $dilewati,
            'Tidak ditemukan di database'                     => $tidakDitemu,
            'Status di DB sudah bukan ready (tidak disentuh)' => $sudahBerubah,
        ] as $judul => $daftar) {
            if (empty($daftar)) {
                continue;
            }
            $this->command->warn($judul . ': ' . count($daftar));
            foreach (array_slice($daftar, 0, 50) as $d) {
                $this->command->line('  - ' . $d);
            }
            if (count($daftar) > 50) {
                $this->command->line('  ... dan ' . (count($daftar) - 50) . ' lainnya');
            }
        }

        if ($dryRun) {
            $this->command->warn('Tidak ada data yang disimpan. Jalankan ulang dan jawab "no" pada pertanyaan dry-run untuk menyimpan.');
        }
    }
}