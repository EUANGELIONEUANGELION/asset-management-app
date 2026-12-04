<?php

namespace App\Console\Commands;

use App\Jobs\SendWhatsAppJob;
use App\Models\Assignment;
use App\Models\Peminjaman;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class SendAssetTaskReminders extends Command
{
    protected $signature   = 'asset:send-reminders';
    protected $description = 'Kirim reminder WA via queue untuk approval stagnan dan tenggat peminjaman laptop.';

    // Batas minimal mengendap (Jam) sebelum reminder pertama dikirim
    private const BATAS_JAM = [
        'menunggu_approval'   => 2,  // Dikirim jika mengendap minimal 2 jam
        'ditugaskan'          => 24, // Minimal 24 jam belum selesai checklist
        'menunggu_verifikasi' => 2,  // Minimal 2 jam menunggu verifikasi akhir
        'direvisi'            => 12, // Minimal 12 jam
    ];

    // Jeda pengulangan reminder per entitas (Jam)
    private const JEDA_REMINDER = [
        'menunggu_approval'   => 2,  // Diulang tiap 2 jam sekali
        'menunggu_verifikasi' => 2,  // Diulang tiap 2 jam sekali
        'ditugaskan'          => 12,
        'revisi_officer'      => 12,
        'eskalasi_revisi'     => 24,
        'lending_h_minus_1'   => 20, // 1x per hari
        'lending_today'       => 12, // Diingatkan pagi/siang
        'lending_overdue'     => 12, // Tiap 12 jam jika belum kembali
    ];

    public function handle(): int
    {
        $now = Carbon::now();

        $supervisors = User::whereIn('role', ['supervisor', 'admin'])
            ->whereNotNull('no_telepon')
            ->where('no_telepon', '!=', '')
            ->get();

        // ── 1. APPROVAL ASET (DIULANG TIAP 2 JAM) ─────────────────────
        $this->reminderMenungguApproval($now,$supervisors);

        // ── 2. CHECKPOINT TEKNISI LAPANGAN ──────────────────────────
        $this->reminderDitugaskanBelumSelesai($now);

        // ── 3. VERIFIKASI AKHIR SUPERVISOR (DIULANG TIAP 2 JAM) ─────
        $this->reminderMenungguVerifikasi($now,$supervisors);

        // ── 4. REVISI OFFICER TERLANTAR ──────────────────────────────
        $this->reminderDirevisiTerlantar($now,$supervisors);

        // ── 5. MONITORING PENGEMBALIAN LAPTOP (LENDING) ──────────────
        $this->reminderPengembalianLaptop($now,$supervisors);

        $this->info('[' .$now->format('d/m/Y H:i') . '] Semua reminder berhasil dievaluasi.');
        return Command::SUCCESS;
    }

    // ────────────────────────────────────────────────────────────────
    // 1. Menunggu Approval (Tiap 2 Jam)
    // ────────────────────────────────────────────────────────────────
    private function reminderMenungguApproval(Carbon $now,$supervisors): void
    {
        $batas =$now->copy()->subHours(self::BATAS_JAM['menunggu_approval']);

        $tasks = Assignment::with(['aset', 'sender'])
            ->whereIn('jenis_tugas', ['input_officer', 'direct_input', 'input_baru'])
            ->where('status', 'menunggu_approval')
            ->where('updated_at', '<=', $batas)
            ->get();

        if ($tasks->isEmpty()) return;

        foreach ($tasks as$task) {
            if ($this->sudahPernahKirim($task->id, 'menunggu_approval')) continue;

            $nomorId     =$this->resolveNomorIdentitas($task);$officerNama = trim($task->sender->nama ?? $task->sender->name ?? 'Officer');
            $lamanya     = $now->diffForHumans($task->updated_at, true);

            foreach ($supervisors as $svp) {$namaSvp = trim($svp->nama ?? $svp->name ?? 'Supervisor');

                $pesan = "⏰ *REMINDER APPROVAL ASET (TIAP 2 JAM)* ⏰\n\n"
                    . "Halo *{$namaSvp}*,\n"
                    . "Pengajuan aset ini masih menunggu persetujuan Anda (*{$lamanya}* mengendap):\n\n"
                    . "🔲 Nomor IT : `{$nomorId}`\n"
                    . "📦 No SAP   : *{$task->aset?->no_sap}*\n"
                    . "👤 Penginput: *{$officerNama}*\n\n"
                    . "Mohon segera buka sistem untuk memproses persetujuan.";

                $this->kirimWa($svp->no_telepon,$pesan);
            }

            $this->catatSudahKirim($task->id, 'menunggu_approval', self::JEDA_REMINDER['menunggu_approval']);
        }
    }

    // ────────────────────────────────────────────────────────────────
    // 2. Ditugaskan, Tim Belum Submit Checkpoint
    // ────────────────────────────────────────────────────────────────
    private function reminderDitugaskanBelumSelesai(Carbon $now): void
    {
        $batas =$now->copy()->subHours(self::BATAS_JAM['ditugaskan']);

        $tasks = Assignment::with(['aset', 'receiver'])
            ->whereIn('jenis_tugas', ['input_officer', 'direct_input', 'input_baru'])
            ->where('status', 'ditugaskan')
            ->whereNotNull('assigned_to')
            ->where('updated_at', '<=', $batas)
            ->get();

        if ($tasks->isEmpty()) return;

        foreach ($tasks as$task) {
            if ($this->sudahPernahKirim($task->id, 'ditugaskan')) continue;

            $tim =$task->receiver;
            if ($tim && !empty($tim->no_telepon)) {
                $nomorId  =$this->resolveNomorIdentitas($task);$lamanya  = $now->diffForHumans($task->updated_at, true);
                $progress =$task->progress_percent ?? 0;
                $namaTim  = trim($tim->nama ?? $tim->name ?? 'Teknisi');

                $pesan = "⏰ *REMINDER CHECKPOINT BELUM SELESAI* ⏰\n\n"
                    . "Halo *{$namaTim}*,\n"
                    . "Tugas pemeriksaan unit belum diselesaikan (*{$lamanya}* lalu ditugaskan):\n\n"
                    . "🔲 Nomor IT : `{$nomorId}`\n"
                    . "📦 No SAP   : *{$task->aset?->no_sap}*\n"
                    . "📝 Instruksi: _{$task->deskripsi}_\n"
                    . "📊 Progres  : *{$progress}%*\n\n"
                    . "Mohon segera selesaikan seluruh checkpoint dan submit ke sistem.";

                $this->kirimWa($tim->no_telepon,$pesan);
                $this->catatSudahKirim($task->id, 'ditugaskan', self::JEDA_REMINDER['ditugaskan']);
            }
        }
    }

    // ────────────────────────────────────────────────────────────────
    // 3. Menunggu Verifikasi Akhir Supervisor (Tiap 2 Jam)
    // ────────────────────────────────────────────────────────────────
    private function reminderMenungguVerifikasi(Carbon $now,$supervisors): void
    {
        $batas =$now->copy()->subHours(self::BATAS_JAM['menunggu_verifikasi']);

        $tasks = Assignment::with(['aset', 'receiver'])
            ->whereIn('jenis_tugas', ['input_officer', 'direct_input', 'input_baru'])
            ->where('status', 'menunggu_verifikasi')
            ->where('updated_at', '<=', $batas)
            ->get();

        if ($tasks->isEmpty()) return;

        foreach ($tasks as$task) {
            if ($this->sudahPernahKirim($task->id, 'menunggu_verifikasi')) continue;

            $nomorId     = $this->resolveNomorIdentitas($task);
            $lamanya     =$now->diffForHumans($task->updated_at, true);$teknisiNama = trim($task->receiver->nama ?? $task->receiver->name ?? 'Teknisi');

            foreach ($supervisors as $svp) {$namaSvp = trim($svp->nama ?? $svp->name ?? 'Supervisor');

                $pesan = "⏰ *REMINDER VERIFIKASI AKHIR ASET (TIAP 2 JAM)* ⏰\n\n"
                    . "Halo *{$namaSvp}*,\n"
                    . "Teknisi *{$teknisiNama}* telah menyelesaikan checklist (*{$lamanya}* lalu) dan menunggu verifikasi Anda:\n\n"
                    . "🔲 Nomor IT : `{$nomorId}`\n"
                    . "📦 No SAP   : *{$task->aset?->no_sap}*\n"
                    . "📊 Progres  : *{$task->progress_percent}%*\n\n"
                    . "Mohon buka menu *Verifikasi Final* di sistem untuk mengesahkan unit menjadi *READY*.";

                $this->kirimWa($svp->no_telepon,$pesan);
            }

            $this->catatSudahKirim($task->id, 'menunggu_verifikasi', self::JEDA_REMINDER['menunggu_verifikasi']);
        }
    }

    // ────────────────────────────────────────────────────────────────
    // 4. Status Direvisi, Officer Belum Perbaiki
    // ────────────────────────────────────────────────────────────────
    private function reminderDirevisiTerlantar(Carbon $now,$supervisors): void
    {
        $batas =$now->copy()->subHours(self::BATAS_JAM['direvisi']);

        $tasks = Assignment::with(['aset', 'sender'])
            ->whereIn('jenis_tugas', ['input_officer', 'direct_input', 'input_baru'])
            ->where('status', 'direvisi')
            ->where('updated_at', '<=', $batas)
            ->get();

        if ($tasks->isEmpty()) return;

        foreach ($tasks as $task) {$nomorId     = $this->resolveNomorIdentitas($task);
            $lamanya     =$now->diffForHumans($task->updated_at, true);$officerNama = trim($task->sender->nama ?? $task->sender->name ?? 'Officer');

            $catatanRevisi = DB::table('asset_attributes')
                ->where('aset_id', $task->aset_id)
                ->where('attribute_name', 'catatan_supervisor')
                ->value('attribute_value') ?? 'Silakan periksa kembali data yang diinput.';

            $officer =$task->sender;
            if ($officer && !empty($officer->no_telepon) && !$this->sudahPernahKirim($task->id, 'revisi_officer')) {$pesan = "⏰ *REMINDER DATA ASET PERLU DIREVISI* ⏰\n\n"
                    . "Halo *{$officerNama}*,\n"
                    . "Data aset berikut sudah *{$lamanya}* berstatus DIREVISI dan belum diperbaiki:\n\n"
                    . "🔲 Nomor IT  : `{$nomorId}`\n"
                    . "📦 No SAP    : *{$task->aset?->no_sap}*\n"
                    . "💬 Catatan   : _{$catatanRevisi}_\n\n"
                    . "Mohon perbaiki data dan submit ulang ke Supervisor.";

                $this->kirimWa($officer->no_telepon,$pesan);
                $this->catatSudahKirim($task->id, 'revisi_officer', self::JEDA_REMINDER['revisi_officer']);
            }

            // Eskalasi ke Supervisor jika lewat 24 jam
            $batasEskalasi =$now->copy()->subHours(self::BATAS_JAM['direvisi'] * 2);
            if ($task->updated_at <=$batasEskalasi && !$this->sudahPernahKirim($task->id, 'eskalasi_revisi')) {
                foreach ($supervisors as $svp) {$namaSvp = trim($svp->nama ?? $svp->name ?? 'Supervisor');

                    $pesan = "🚨 *ESKALASI: REVISI TIDAK DITINDAKLANJUTI* 🚨\n\n"
                        . "Halo *{$namaSvp}*,\n"
                        . "Officer *{$officerNama}* belum memperbaiki data aset sejak *{$lamanya}* lalu:\n\n"
                        . "🔲 Nomor IT : `{$nomorId}`\n"
                        . "📦 No SAP   : *{$task->aset?->no_sap}*\n\n"
                        . "Silakan lakukan follow-up langsung ke officer terkait.";

                    $this->kirimWa($svp->no_telepon,$pesan);
                }
                $this->catatSudahKirim($task->id, 'eskalasi_revisi', self::JEDA_REMINDER['eskalasi_revisi']);
            }
        }
    }

    // ────────────────────────────────────────────────────────────────
    // 5. Monitoring Pengembalian Laptop Belum Kembali
    // ────────────────────────────────────────────────────────────────
    private function reminderPengembalianLaptop(Carbon $now,$supervisors): void
    {
        $today =$now->copy()->startOfDay();

        // Ambil peminjaman yang berstatus masih dipinjamkan
        $activeLendings = Assignment::with([
                'aset',
                'peminjaman.lendingUnit'
            ])
            ->whereIn('jenis_tugas', ['peminjaman_laptop', 'peminjaman_langsung_admin'])
            ->where('status', 'dipinjamkan')
            ->get();

        if ($activeLendings->isEmpty()) return;

        foreach ($activeLendings as$task) {
            $peminjaman =$task->peminjaman;
         if (!$peminjaman || empty($peminjaman->tanggal_selesai)) continue;

            $tglSelesai = Carbon::parse($peminjaman->tanggal_selesai)->startOfDay();$sisaHari   = (int) $today->diffInDays($tglSelesai, false);

            $nomorId     =$this->resolveNomorIdentitas($task);$namaUnit    = $peminjaman->lendingUnit->hostname ?? $task->aset?->hostname ?? 'Laptop';
            $peminjam    =$peminjaman->nama_penerima ?? 'Peminjam';
            $departemen  =$peminjaman->departemen ?? 'Divisi';

            // Kasus A: H-1 Sebelum Jatuh Tempo
            if ($sisaHari === 1) {
                if ($this->sudahPernahKirim($task->id, 'lending_h_minus_1')) continue;

                foreach ($supervisors as $svp) {$pesan = "⏳ *PEMBERITAHUAN JATUH TEMPO (H-1)* ⏳\n\n"
                        . "Halo *{$svp->nama}*,\n"
                        . "Perangkat peminjaman unit akan jatuh tempo besok:\n\n"
                        . "💻 Unit      : *{$namaUnit}* (`{$nomorId}`)\n"
                        . "👤 Peminjam  : *{$peminjam}* ({$departemen})\n"
                        . "📅 Jatuh Tempo: *" . $tglSelesai->format('d/m/Y') . "*\n\n"
                        . "Mohon koordinasikan kesiapan pengembalian unit perangkat.";

                    $this->kirimWa($svp->no_telepon,$pesan);
                }
                $this->catatSudahKirim($task->id, 'lending_h_minus_1', self::JEDA_REMINDER['lending_h_minus_1']);
            }

            // Kasus B: Hari H Jatuh Tempo
            elseif ($sisaHari === 0) {
                if ($this->sudahPernahKirim($task->id, 'lending_today')) continue;

                foreach ($supervisors as $svp) {$pesan = "🔔 *JATUH TEMPO HARI INI* 🔔\n\n"
                        . "Halo *{$svp->nama}*,\n"
                        . "Peminjaman laptop berikut wajib dikembalikan *HARI INI*:\n\n"
                        . "💻 Unit      : *{$namaUnit}* (`{$nomorId}`)\n"
                        . "👤 Peminjam  : *{$peminjam}* ({$departemen})\n"
                        . "📅 Batas     : *Hari ini (" . $tglSelesai->format('d/m/Y') . ")*\n\n"
                        . "Pastikan fisik perangkat diperiksa saat serah terima pengembalian.";

                    $this->kirimWa($svp->no_telepon,$pesan);
                }
                $this->catatSudahKirim($task->id, 'lending_today', self::JEDA_REMINDER['lending_today']);
            }

            // Kasus C: Terlambat / Belum Dibalikan (sisaHari < 0)
            elseif ($sisaHari < 0) {
                if ($this->sudahPernahKirim($task->id, 'lending_overdue')) continue;

                $hariTelat = abs($sisaHari);

                foreach ($supervisors as $svp) {$pesan = "🚨 *PERINGATAN: LAPTOP BELUM DIKEMBALIKAN* 🚨\n\n"
                        . "Halo *{$svp->nama}*,\n"
                        . "Perangkat berikut *TERLAMBAT {$hariTelat} HARI* dan belum dikembalikan ke pool:\n\n"
                        . "💻 Unit      : *{$namaUnit}* (`{$nomorId}`)\n"
                        . "👤 Peminjam  : *{$peminjam}* ({$departemen})\n"
                        . "📅 Jatuh Tempo: *" . $tglSelesai->format('d/m/Y') . "*\n"
                        . "⚠️ Keterlambatan: *{$hariTelat} Hari*\n\n"
                        . "Mohon segera hubungi peminjam untuk menarik kembali perangkat ke pool lending.";

                    $this->kirimWa($svp->no_telepon,$pesan);
                }
                $this->catatSudahKirim($task->id, 'lending_overdue', self::JEDA_REMINDER['lending_overdue']);
            }
        }
    }

    // ────────────────────────────────────────────────────────────────
    // ANTI-SPAM HELPER (DYNAMIC TTL)
    // ────────────────────────────────────────────────────────────────
    private function sudahPernahKirim(int $taskId, string$jenis): bool
    {
        return Cache::has("wa_reminder_{$jenis}_{$taskId}");
    }

    private function catatSudahKirim(int $taskId, string $jenis, int$jamJeda): void
    {
        Cache::put("wa_reminder_{$jenis}_{$taskId}", true, now()->addHours($jamJeda));
    }

    // ────────────────────────────────────────────────────────────────
    // HELPER: Standarisasi Nomor & Dispatch Queue
    // ────────────────────────────────────────────────────────────────
    private function kirimWa(string $nomorTarget, string$pesan): void
    {
        $nomorBersih = preg_replace('/[^0-9]/', '',$nomorTarget);
        if (empty($nomorBersih)) {
            Log::warning('[Reminder] Nomor WA kosong, dilewati.');
            return;
        }

        if (str_starts_with($nomorBersih, '62')) {
            $nomorBersih = '0' . substr($nomorBersih, 2);
        }

        SendWhatsAppJob::dispatch($nomorBersih, $pesan);$this->line("    → Dispatched ke Queue: {$nomorBersih}");
    }

    private function resolveNomorIdentitas(Assignment $task): string
    {
        if (!empty($task->aset?->rfid_code)) {
            return $task->aset->rfid_code;
        }

        if (!empty($task->aset?->no_aset) && !str_starts_with($task->aset->no_aset, 'DRAFT-')) {
            return $task->aset->no_aset;
        }

        return $task->aset?->no_sap ?: 'Unit Aset';
    }
}