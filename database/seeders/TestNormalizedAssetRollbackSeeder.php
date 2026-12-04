<?php

namespace Database\Seeders;

use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use App\Models\Aset;
use App\Models\Assignment;
use App\Models\ServisRequest;

/**
 * ROLLBACK untuk TestNormalizedAssetSeeder.
 *
 * Membaca Test_Normalized_Asset_Master.xlsx (sheet "Asset Master Format"), mencari aset yang cocok di database,
 * lalu menghapusnya beserta data turunannya (atribut, assignment, perpindahan, pindah/disposisi, dokumentasi, servis).
 * Aset lain di database tidak disentuh.
 *
 * PENCOCOKAN: no_aset (No Accounting, atau Nomor IT bila kosong) DAN rfid_code = Nomor IT harus sama persis.
 * Seeder tidak bisa membedakan aset hasil seeding dari aset lama yang kebetulan sama, jadi:
 *   - pakai file Excel yang SAMA dengan yang dipakai waktu seeding,
 *   - bandingkan "Aset ditemukan di DB" dengan jumlah "baru" di log seeding, lalu jawab konfirmasi.
 *
 * TIDAK dihapus (data master bersama): brand, departemen, sub departemen, lokasi, ruangan, kategori,
 * PT pemilik, dan opsi dropdown spesifikasi yang mungkin ditambahkan seeder.
 *
 * Jalankan:  php artisan db:seed --class=TestNormalizedAssetRollbackSeeder
 * Tanpa interaksi (CI): ROLLBACK_YAKIN=1 php artisan db:seed --class=TestNormalizedAssetRollbackSeeder --no-interaction
 */
class TestNormalizedAssetRollbackSeeder extends Seeder
{
    /** Nama file Excel (tanpa .xlsx) yang dicari di database/seeders/ lalu root project. */
    private const NAMA_FILE = 'Test_Normalized_Asset_Master';

    /** Berapa contoh aset yang ditampilkan sebelum konfirmasi. */
    private const CONTOH = 10;

    private function bersih($v): string
    {
        if (is_float($v) && floor($v) === $v) {
            $v = (string) (int) $v;
        }
        $v = trim((string) (preg_replace('/\s+/u', ' ', (string) $v) ?? $v));

        return in_array(mb_strtolower($v), ['—', '-', '?', 'null', 'n/a', 'nan'], true) ? '' : $v;
    }

    /** Baca [no_aset => rfid_code] dari Excel (aturan sama dengan seeder asal). */
    private function bacaPasangan(): ?array
    {
        $nama     = self::NAMA_FILE;
        $kandidat = [database_path("seeders/{$nama}.xlsx"), base_path("{$nama}.xlsx")];
        $path     = collect($kandidat)->first(fn($p) => file_exists($p));

        if (!$path) {
            $this->command->error("File {$nama}.xlsx tidak ditemukan! Taruh di database/seeders/ atau root project.");
            return null;
        }
        if (!class_exists('\PhpOffice\PhpSpreadsheet\IOFactory')) {
            $this->command->error('PhpSpreadsheet tidak ditemukan! Install phpoffice/phpspreadsheet.');
            return null;
        }

        $this->command->info("Membaca data dari: {$path}");
        $spreadsheet = \PhpOffice\PhpSpreadsheet\IOFactory::load($path);
        $sheet = $spreadsheet->getSheetByName('Asset Master Format') ?? $spreadsheet->getSheet(0);
        $rows  = $sheet->toArray(null, true, false, false);
        array_shift($rows);

        $pasangan = [];
        foreach ($rows as $row) {
            $noIt   = $this->bersih($row[0] ?? '');     // Nomor IT
            $noAset = $this->bersih($row[1] ?? '');     // No Accounting
            if ($noAset === '' && $noIt === '') {
                continue;
            }
            if ($noAset === '') {
                $noAset = $noIt;                        // no_aset memakai Nomor IT bila No Accounting kosong
            }
            $pasangan[$noAset] = $noIt !== '' ? $noIt : $noAset;   // rfid_code = Nomor IT
        }

        return $pasangan;
    }

    public function run(): void
    {
        $pasangan = $this->bacaPasangan();
        if ($pasangan === null) {
            return;
        }

        // Jika model Aset memakai SoftDeletes, ikutkan yang sudah terhapus lunak dan hapus permanen
        // supaya no_aset benar-benar bebas untuk seeding ulang.
        $softDelete = in_array(SoftDeletes::class, class_uses_recursive(Aset::class), true);

        // Cari aset yang cocok (no_aset + rfid_code sama persis)
        $ids   = [];
        $contoh = [];
        foreach (array_chunk(array_keys($pasangan), 500) as $chunk) {
            $q = $softDelete ? Aset::withTrashed() : Aset::query();
            foreach ($q->whereIn('no_aset', $chunk)->get(['id', 'no_aset', 'rfid_code']) as $a) {
                if (($pasangan[$a->no_aset] ?? null) === $a->rfid_code) {
                    $ids[] = $a->id;
                    if (count($contoh) < self::CONTOH) {
                        $contoh[] = "{$a->no_aset}  (rfid {$a->rfid_code})";
                    }
                }
            }
        }

        $this->command->info('Aset di Excel      : ' . count($pasangan));
        $this->command->info('Aset ditemukan di DB: ' . count($ids));
        if (count($ids) < count($pasangan)) {
            $this->command->line('  (' . (count($pasangan) - count($ids)) . ' aset di Excel tidak ada di database / tidak cocok no_aset + Nomor IT, dibiarkan)');
        }

        if (empty($ids)) {
            $this->command->info('Tidak ada yang perlu di-rollback.');
            return;
        }

        $this->command->line('Contoh aset yang akan dihapus:');
        foreach ($contoh as $c) {
            $this->command->line("  - {$c}");
        }

        // Ringkasan data turunan yang ikut terhapus
        $this->ringkasTurunan($ids);

        $this->command->warn('Aset di atas beserta atribut, assignment, perpindahan, dan data turunannya akan DIHAPUS PERMANEN.');
        $yakin = getenv('ROLLBACK_YAKIN') === '1'
            || $this->command->confirm('Yakin ingin melanjutkan rollback?', false);
        if (!$yakin) {
            $this->command->info('Dibatalkan. Tidak ada yang berubah.');
            return;
        }

        DB::beginTransaction();

        try {
            foreach (array_chunk($ids, 500) as $chunk) {
                // Turunan dari assignment
                $assignTbl = (new Assignment())->getTable();
                $assignIds = Schema::hasTable($assignTbl)
                    ? DB::table($assignTbl)->whereIn('aset_id', $chunk)->pluck('id')->all()
                    : [];
                if (!empty($assignIds)) {
                    foreach (['assignment_revision_logs', 'assignment_checkpoints'] as $t) {
                        if (Schema::hasTable($t) && Schema::hasColumn($t, 'assignment_id')) {
                            DB::table($t)->whereIn('assignment_id', $assignIds)->delete();
                        }
                    }
                }

                // Tabel yang menunjuk ke aset_id (anak dulu, aset terakhir)
                foreach ($this->tabelTurunan() as $t) {
                    if (Schema::hasTable($t) && Schema::hasColumn($t, 'aset_id')) {
                        $n = DB::table($t)->whereIn('aset_id', $chunk)->delete();
                        if ($n > 0) {
                            $this->command->line(sprintf('  ✓ %-28s %d baris dihapus', $t, $n));
                        }
                    }
                }

                // QR Pool tidak dihapus, hanya dilepas dari aset
                if (Schema::hasTable('qr_pool') && Schema::hasColumn('qr_pool', 'aset_id')) {
                    DB::table('qr_pool')->whereIn('aset_id', $chunk)
                        ->update(['status' => 'kosong', 'aset_id' => null, 'updated_at' => now()]);
                }

                $softDelete
                    ? Aset::withTrashed()->whereIn('id', $chunk)->forceDelete()
                    : Aset::whereIn('id', $chunk)->delete();
            }

            DB::commit();
        } catch (\Throwable $e) {
            DB::rollBack();
            $this->command->error('Rollback gagal, tidak ada yang berubah: ' . $e->getMessage());
            throw $e;
        }

        $this->command->info('SELESAI! ' . count($ids) . ' aset berhasil di-rollback.');
        $this->command->line('Data master (brand, departemen, lokasi, ruangan, kategori, PT, opsi dropdown) dibiarkan.');
    }

    /** Tabel anak yang punya kolom aset_id (urutan hapus: anak dulu, aset terakhir). */
    private function tabelTurunan(): array
    {
        return [
            'aset_disposisi', 'pindah_aset', 'perpindahan_aset', 'dokumentasi_aset',
            (new ServisRequest())->getTable(),
            (new Assignment())->getTable(),
            'asset_attributes',
        ];
    }

    /** Tampilkan jumlah data turunan yang akan ikut terhapus, supaya terlihat sebelum konfirmasi. */
    private function ringkasTurunan(array $ids): void
    {
        $this->command->line('Data turunan yang ikut terhapus:');
        $ada = false;
        foreach ($this->tabelTurunan() as $t) {
            if (!Schema::hasTable($t) || !Schema::hasColumn($t, 'aset_id')) {
                continue;
            }
            $n = 0;
            foreach (array_chunk($ids, 500) as $chunk) {
                $n += DB::table($t)->whereIn('aset_id', $chunk)->count();
            }
            if ($n > 0) {
                $ada = true;
                $this->command->line(sprintf('  - %-28s %d baris', $t, $n));
            }
        }
        if (!$ada) {
            $this->command->line('  (tidak ada)');
        }
    }
}