<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use App\Models\Assignment;

/**
 * Menghapus SATU baris aset palsu yang berasal dari catatan Excel:
 * "2. Aset / perangkat yang berada di ruangan ini menjadi tanggungjawab Supervisor dan Manager ..."
 *
 * Baris dicari dari isi teksnya (bukan dari ID), dan seeder berhenti tanpa menghapus apa pun
 * bila yang cocok BUKAN tepat 1 aset.
 *
 * Jalankan:  php artisan db:seed --class=HapusAsetCatatanRuanganSeeder --force
 */
class HapusAsetCatatanRuanganSeeder extends Seeder
{
    private const TEKS = 'Aset / perangkat yang berada di ruangan ini menjadi tanggungjawab';

    public function run(): void
    {
        $cocok = DB::table('aset')
            ->where(function ($q) {
                $q->where('no_aset', 'like', '%' . self::TEKS . '%')
                  ->orWhere('rfid_code', 'like', '%' . self::TEKS . '%');
            })
            ->get(['id', 'no_aset', 'rfid_code']);

        if ($cocok->count() !== 1) {
            $this->command->warn('Ditemukan ' . $cocok->count() . ' aset yang cocok (seharusnya tepat 1). Tidak ada yang dihapus.');
            foreach ($cocok as $a) {
                $this->command->line("  id {$a->id} | no_aset: {$a->no_aset} | rfid: {$a->rfid_code}");
            }
            return;
        }

        $a  = $cocok->first();
        $id = $a->id;
        $this->command->info("Menghapus aset id {$id}: " . mb_substr((string) $a->no_aset, 0, 60) . '...');

        $tabelAssignment = (new Assignment())->getTable();

        DB::beginTransaction();
        try {
            DB::table('aset_disposisi')->where('aset_id', $id)->delete();
            DB::table('pindah_aset')->where('aset_id', $id)->delete();
            DB::table('perpindahan_aset')->where('aset_id', $id)->delete();
            DB::table($tabelAssignment)->where('aset_id', $id)->delete();
            DB::table('asset_attributes')->where('aset_id', $id)->delete();
            DB::table('aset')->where('id', $id)->delete();
            DB::commit();
        } catch (\Throwable $e) {
            DB::rollBack();
            $this->command->error('Gagal, tidak ada data yang berubah: ' . $e->getMessage());
            throw $e;
        }

        $this->command->info('SELESAI! 1 aset catatan beserta data turunannya dihapus.');
    }
}