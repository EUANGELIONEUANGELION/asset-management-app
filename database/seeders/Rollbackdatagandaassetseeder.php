<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use App\Models\Assignment;

/**
 * ROLLBACK untuk DataGandaAssetSeeder.
 *
 * Aset yang dimasukkan DataGandaAssetSeeder dikenali dari riwayat distribusinya, yaitu assignment dengan
 * catatan_supervisor = 'Distribusi awal dari Data_Ganda'. Aset lama (hasil seeder lain / input manual)
 * tidak punya penanda itu, jadi TIDAK ikut terhapus.
 *
 * Yang dihapus per aset: asset_attributes, perpindahan_aset, assignments, aset_disposisi, pindah_aset, lalu aset.
 * Yang TIDAK dihapus: data master (kategori, brand, departemen, lokasi, ruangan, PT, opsi dropdown) karena
 * bisa jadi dipakai aset lain.
 *
 * Catatan: aset berstatus "ready" dari Data_Ganda tidak punya assignment sehingga tidak bisa dikenali otomatis.
 * Bila ada yang perlu ikut dihapus, isi EXTRA_NO_ASET di bawah.
 *
 * Jalankan:  php artisan db:seed --class=RollbackDataGandaAssetSeeder
 * Default DRY_RUN = true (hanya menampilkan apa yang akan dihapus). Ubah ke false untuk benar-benar menghapus.
 */
class RollbackDataGandaAssetSeeder extends Seeder
{
    /** true = hitung & tampilkan saja, lalu rollback. Ubah ke false untuk menghapus sungguhan. */
    private const DRY_RUN = false;

    /** Penanda yang ditulis DataGandaAssetSeeder pada assignment. */
    private const PENANDA = 'Distribusi awal dari Data_Ganda';

    /** no_aset tambahan yang ingin ikut dihapus (mis. aset "ready" dari Data_Ganda). */
    private const EXTRA_NO_ASET = [
        // 'N.GJ25.OE.00000.00000.AA',
    ];

    public function run(): void
    {
        $tabelAssignment = (new Assignment())->getTable();

        $idAset = DB::table($tabelAssignment)
            ->where('jenis_tugas', 'distribusi_divisi')
            ->where('catatan_supervisor', self::PENANDA)
            ->pluck('aset_id')
            ->map(fn($v) => (int) $v)
            ->all();

        if (!empty(self::EXTRA_NO_ASET)) {
            $tambahan = DB::table('aset')->whereIn('no_aset', self::EXTRA_NO_ASET)->pluck('id')->map(fn($v) => (int) $v)->all();
            $idAset = array_merge($idAset, $tambahan);
        }

        $idAset = array_values(array_unique($idAset));

        if (empty($idAset)) {
            $this->command->info('Tidak ada aset hasil DataGandaAssetSeeder yang ditemukan. Tidak ada yang dihapus.');
            return;
        }

        $this->command->info(count($idAset) . ' aset hasil DataGandaAssetSeeder ditemukan'
            . (self::DRY_RUN ? ' [DRY RUN: tidak ada yang dihapus]' : '') . '.');

        $hapus = [];

        DB::beginTransaction();

        try {
            foreach (array_chunk($idAset, 500) as $chunk) {
                $hapus['aset_disposisi']   = ($hapus['aset_disposisi'] ?? 0)
                    + DB::table('aset_disposisi')->whereIn('aset_id', $chunk)->delete();
                $hapus['pindah_aset']      = ($hapus['pindah_aset'] ?? 0)
                    + DB::table('pindah_aset')->whereIn('aset_id', $chunk)->delete();
                $hapus['perpindahan_aset'] = ($hapus['perpindahan_aset'] ?? 0)
                    + DB::table('perpindahan_aset')->whereIn('aset_id', $chunk)->delete();
                $hapus[$tabelAssignment]   = ($hapus[$tabelAssignment] ?? 0)
                    + DB::table($tabelAssignment)->whereIn('aset_id', $chunk)->delete();
                $hapus['asset_attributes'] = ($hapus['asset_attributes'] ?? 0)
                    + DB::table('asset_attributes')->whereIn('aset_id', $chunk)->delete();
                $hapus['aset']             = ($hapus['aset'] ?? 0)
                    + DB::table('aset')->whereIn('id', $chunk)->delete();
            }

            if (self::DRY_RUN) {
                DB::rollBack();
            } else {
                DB::commit();
            }
        } catch (\Throwable $e) {
            DB::rollBack();
            $this->command->error('Rollback gagal, tidak ada data yang berubah: ' . $e->getMessage());
            $this->command->line('Bila error berupa foreign key, ada tabel lain yang merujuk aset ini; hapus/lepaskan dulu rujukannya.');
            throw $e;
        }

        $this->command->info(self::DRY_RUN ? 'Yang AKAN dihapus:' : 'SELESAI! Data yang dihapus:');
        foreach ($hapus as $tabel => $jml) {
            $this->command->line(sprintf('  %-22s %d baris', $tabel, $jml));
        }
        if (self::DRY_RUN) {
            $this->command->warn('Ubah DRY_RUN menjadi false lalu jalankan lagi untuk menghapus sungguhan.');
        }
    }
}