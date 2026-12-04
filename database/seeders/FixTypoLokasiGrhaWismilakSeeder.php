<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

/**
 * Koreksi typo lokasi: "Graha Wismilak" -> "Grha Wismilak".
 *
 * Jalankan HANYA seeder ini:
 *   php artisan db:seed --class=FixTypoLokasiGrhaWismilakSeeder --force
 *
 * Aman dijalankan berulang (idempotent).
 */
class FixTypoLokasiGrhaWismilakSeeder extends Seeder
{
    private string $namaSalah = 'Graha Wismilak';
    private string $namaBenar = 'Grha Wismilak';

    public function run(): void
    {
        DB::transaction(function () {
            $salah = DB::table('master_lokasi')->where('nama_lokasi', $this->namaSalah)->first();

            if (!$salah) {
                $this->command?->info('Tidak ada entri typo. Tidak ada yang diubah.');
                return;
            }

            $benar    = DB::table('master_lokasi')->where('nama_lokasi', $this->namaBenar)->first();
            $adaTs    = Schema::hasColumn('master_lokasi', 'updated_at');
            $targetId = $benar->id ?? $salah->id;

            if (!$benar) {
                DB::table('master_lokasi')->where('id', $salah->id)->update(
                    ['nama_lokasi' => $this->namaBenar] + ($adaTs ? ['updated_at' => now()] : [])
                );
            }

            $terdampak = 0;
            if (Schema::hasTable('perpindahan_aset')) {
                $terdampak = DB::table('perpindahan_aset')
                    ->where(function ($q) use ($salah, $targetId) {
                        $q->whereIn('master_lokasi_id', [$salah->id, $targetId])
                          ->orWhere('lokasi_ruang', $this->namaSalah);
                    })
                    ->update([
                        'master_lokasi_id' => $targetId,
                        'lokasi_ruang'     => $this->namaBenar,
                    ]);
            }

            if ($benar) {
                DB::table('master_lokasi')->where('id', $salah->id)->update(
                    ['is_active' => 0] + ($adaTs ? ['updated_at' => now()] : [])
                );
            }

            $pesan = "Fix typo lokasi: '{$this->namaSalah}' -> '{$this->namaBenar}'. "
                   . "Baris perpindahan_aset terdampak: {$terdampak}.";
            Log::info($pesan);
            $this->command?->info($pesan);
        });
    }
}