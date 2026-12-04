<?php

namespace App\Services;

use App\Jobs\SendWhatsAppJob;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class LocalAlertService
{
    private function cleanDigits(?string $phone): string
    {
        return preg_replace('/[^0-9]/', '', (string) $phone) ?? '';
    }

    private function insertNotif(
        int $userId,
        string $modul,
        string $judul,
        string $pesan,
        array $payload = []
    ): void {
        if (!Schema::hasTable('notifications')) {
            return;
        }

        $sudahAda = DB::table('notifications')
            ->where('notifiable_type', User::class)
            ->where('notifiable_id', $userId)
            ->where('created_at', '>=', now()->subMinutes(2))
            ->where('data', 'like', '%"modul":' . json_encode($modul, JSON_UNESCAPED_UNICODE) . '%')
            ->where('data', 'like', '%"judul":' . json_encode($judul, JSON_UNESCAPED_UNICODE) . '%')
            ->where('data', 'like', '%"pesan":' . json_encode($pesan, JSON_UNESCAPED_UNICODE) . '%')
            ->exists();

        if ($sudahAda) {
            return;
        }

        $json = json_encode([
            'modul'   => $modul,
            'judul'   => $judul,
            'pesan'   => $pesan,
            'payload' => $payload,
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        DB::table('notifications')->insert([
            'id'              => (string) Str::uuid(),
            'type'            => 'App\\Notifications\\LocalSystemNotification',
            'notifiable_type' => User::class,
            'notifiable_id'   => $userId,
            'data'            => $json,
            'read_at'         => null,
            'created_at'      => now(),
            'updated_at'      => now(),
        ]);
    }

    public function sendToUser(
        User $user,
        string $modul,
        string $judul,
        string $pesan,
        array $payload = [],
        ?string $waMessage = null
    ): void {
        try {
            $this->insertNotif((int) $user->id, $modul, $judul, $pesan, $payload);
        } catch (\Throwable $e) {
            Log::error('[LocalAlert] sendToUser gagal: ' . $e->getMessage());
        }

        if (!empty($waMessage) && !empty($user->no_telepon)) {
            $nomor = $this->cleanDigits((string) $user->no_telepon);
            if ($nomor !== '' && class_exists(SendWhatsAppJob::class)) {
                try {
                    SendWhatsAppJob::dispatch($nomor, $waMessage)->afterCommit();
                } catch (\Throwable $e) {
                    Log::error('[LocalAlert] Dispatch WA gagal: ' . $e->getMessage());
                }
            }
        }
    }

    public function sendToRoles(
        array $roles,
        string $modul,
        string $judul,
        string $pesan,
        array $payload = [],
        ?string $waMessage = null,
        ?int $excludeUserId = null
    ): void {
        try {
            $users = User::whereIn('role', $roles)
                ->when($excludeUserId, fn ($q) => $q->where('id', '!=', $excludeUserId))
                ->get();

            foreach ($users as $user) {
                $this->sendToUser($user, $modul, $judul, $pesan, $payload, $waMessage);
            }
        } catch (\Throwable $e) {
            Log::error('[LocalAlert] sendToRoles gagal: ' . $e->getMessage());
        }
    }

    public function recordFromWhatsApp(string $nomorTarget, string $rawWaMessage): void
    {
        if (!Schema::hasTable('notifications')) {
            return;
        }

        $digits = $this->cleanDigits($nomorTarget);
        if ($digits === '') {
            return;
        }

        $varian0  = str_starts_with($digits, '62') ? '0' . substr($digits, 2) : $digits;
        $varian62 = str_starts_with($digits, '0') ? '62' . substr($digits, 1) : $digits;
        $tail9    = strlen($digits) >= 9 ? substr($digits, -9) : $digits;

        $users = User::whereNotNull('no_telepon')->get()->filter(function ($u) use ($varian0, $varian62, $tail9, $digits) {
            $uDigits = $this->cleanDigits((string) $u->no_telepon);
            if ($uDigits === '') {
                return false;
            }
            return $uDigits === $digits
                || $uDigits === $varian0
                || $uDigits === $varian62
                || ($tail9 !== '' && str_ends_with($uDigits, $tail9));
        });

        if ($users->isEmpty()) {
            return;
        }

        [$modul, $judul, $pesan] = $this->parseWaMessage($rawWaMessage);

        foreach ($users as $user) {
            $this->insertNotif((int) $user->id, $modul, $judul, $pesan, ['source' => 'whatsapp_mirror']);
        }
    }

    private function parseWaMessage(string $raw): array
    {
        $lines = array_values(array_filter(array_map('trim', explode("\n", $raw))));
        $firstLine = $lines[0] ?? 'Penugasan Baru';

        $judul = trim(preg_replace('/[*_`]/', '', $firstLine));
        $judul = trim(preg_replace('/^[^\p{L}\p{N}]+/u', '', $judul));
        $judul = trim(preg_replace('/[^\p{L}\p{N}\)\]]+$/u', '', $judul));
        if ($judul === '') {
            $judul = 'Penugasan Baru';
        }

        $lower = strtolower($raw);
        $modul = match (true) {
            str_contains($lower, 'preventif') || str_contains($lower, 'preventive') => 'preventif',
            str_contains($lower, 'servis') || str_contains($lower, 'woli')          => 'servis',
            str_contains($lower, 'laptop') || str_contains($lower, 'peminjaman') || str_contains($lower, 'jatuh tempo') => 'peminjaman',
            str_contains($lower, 'rollback') || str_contains($lower, 'disposisi')   => 'inventory',
            str_contains($lower, 'checkpoint') || str_contains($lower, 'approval') || str_contains($lower, 'aset') => 'aset_masuk',
            default => 'sistem',
        };

        $pelaku = null;
        foreach ($lines as $line) {
            $clean = trim(preg_replace('/[*_`]/', '', $line));
            if (preg_match('/ditugaskan\s+oleh\s+([^:.,\n]+)/i', $clean, $m)) {
                $pelaku = trim($m[1]);
                break;
            }
            if (preg_match('/oleh\s+([^:.,\n]+)/i', $clean, $m)) {
                $pelaku = trim($m[1]);
                break;
            }
        }

        $pesan = match (true) {
            str_contains($lower, 'penugasan checklist teknis baru') || str_contains($lower, 'aset baru telah ditugaskan') =>
                'Penugasan pengerjaan aset baru sudah ditugaskan' . ($pelaku ? " oleh {$pelaku}." : '.'),

            str_contains($lower, 'data aset & alokasi penerima baru') =>
                'Data aset baru telah disubmit' . ($pelaku ? " oleh {$pelaku} dan menunggu approval." : ' dan menunggu approval.'),

            str_contains($lower, 'data aset perlu direvisi') =>
                'Data aset dikembalikan untuk direvisi' . ($pelaku ? " oleh {$pelaku}." : '.'),

            str_contains($lower, 'checkpoint selesai') || str_contains($lower, 'menunggu verifikasi') =>
                'Checklist pengerjaan selesai dan menunggu verifikasi akhir.',

            str_contains($lower, 'tugas selesai') || str_contains($lower, 'aset resmi terdistribusi') =>
                'Pengerjaan aset telah diverifikasi dan selesai.',

            str_contains($lower, 'permohonan servis masuk') =>
                'Permohonan servis baru masuk dan menunggu penugasan teknisi.',

            str_contains($lower, 'penugasan servis') || str_contains($lower, 'update penugasan servis') =>
                'Penugasan servis perangkat telah ditetapkan untuk dikerjakan.',

            str_contains($lower, 'permohonan rollback') =>
                'Permohonan rollback status aset masuk dan menunggu persetujuan.',

            str_contains($lower, 'pengajuan rollback disetujui') =>
                'Pengajuan rollback status aset telah disetujui.',

            str_contains($lower, 'pengajuan rollback ditolak') =>
                'Pengajuan rollback status aset ditolak.',

            str_contains($lower, 'reminder') || str_contains($lower, 'jatuh tempo') || str_contains($lower, 'peringatan') =>
                $judul . ' — segera periksa dan tindak lanjuti di sistem.',

            default => $this->ringkasFallback($lines, $judul),
        };

        return [$modul, $judul, $pesan];
    }

    private function ringkasFallback(array $lines, string $judul): string
    {
        foreach (array_slice($lines, 1) as $line) {
            if (str_starts_with($line, 'Halo ') || str_starts_with($line, '📌')) {
                continue;
            }
            $clean = trim(preg_replace('/[*_`•\-]+/', ' ', $line));
            $clean = trim(preg_replace('/^[^\p{L}\p{N}]+/u', '', $clean));
            $clean = trim(preg_replace('/\s+/', ' ', $clean));
            if ($clean !== '' && !preg_match('/^(silakan|mohon|pastikan|terima kasih)/i', $clean)) {
                return mb_strlen($clean) > 160 ? mb_substr($clean, 0, 157) . '...' : $clean;
            }
        }

        return $judul . '.';
    }
}