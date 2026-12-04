<?php

namespace App\Jobs;

use App\Services\LocalAlertService;
use Carbon\Carbon;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;


class SendWhatsAppJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $timeout = 30;
    public int $expiresAt;   // timestamp tetap, ditentukan saat dispatch
    public bool $localNotifRecorded = false; // cegah duplikasi saat job WA di-retry

    public function __construct(
        public string $nomorTarget,
        public string $pesan
    ) {
        // Pesan dianggap basi setelah 24 jam sejak dibuat
        $this->expiresAt = now()->addHours(24)->timestamp;
    }

    public function retryUntil(): \DateTimeInterface
    {
        return Carbon::createFromTimestamp($this->expiresAt);
    }

    public function handle(): void
    {
        // 1. Catat ke tabel notifications (In-App / Local Notification Flutter) 1x secara real-time
        if (!$this->localNotifRecorded) {
            try {
                app(LocalAlertService::class)
                    ->recordFromWhatsApp($this->nomorTarget, $this->pesan);
                $this->localNotifRecorded = true;
            } catch (\Throwable $e) {
                Log::warning('SendWhatsAppJob (LocalAlert): ' . $e->getMessage());
            }
        }

        // 2. Jalankan pengiriman WhatsApp asli sesuai jam kerja (08:00 - 17:00) & mekanisme retry
        $now = Carbon::now();
        $jam = $now->hour;

        // Di luar jam kerja → tunda ke 08:00 (+ jitter 0-5 menit agar tidak burst)
        if ($jam < 8 || $jam >= 17) {
            $nextRun = $jam >= 17
                ? Carbon::tomorrow()->setTime(8, 0)
                : Carbon::today()->setTime(8, 0);

            $this->release((int) $now->diffInSeconds($nextRun) + random_int(0, 300));
            return;
        }

        $target = preg_replace('/[^0-9]/', '', $this->nomorTarget);
        if ($target === '') {
            Log::warning('SendWhatsAppJob: Nomor target kosong.');
            return;
        }
        if (str_starts_with($target, '0')) {
            $target = '62' . substr($target, 1);
        }

        $cfg = config('services.whatsapp');
        if (empty($cfg['url'])) {
            Log::error('SendWhatsAppJob: services.whatsapp.url belum disetel.');
            return;
        }

        try {
            $response = Http::withOptions([
                'verify'          => false,
                'timeout'         => (int) ($cfg['timeout'] ?? 25),
                'connect_timeout' => (int) ($cfg['connect_timeout'] ?? 10),
            ])->asJson()->post($cfg['url'], [
                'account'  => $cfg['account'] ?? 'wismilak',
                'to'       => $target,
                'message'  => $this->pesan,
                'mentions' => [],
            ]);

            if ($response->successful()) {
                Log::info("WA Queue Sukses: {$target}");
                return;
            }

            $status = $response->status();
            Log::error("WA Queue Gagal {$target}: {$status} | {$response->body()}");

            // 4xx (selain 429) = kesalahan permanen, jangan di-retry
            if ($status >= 400 && $status < 500 && $status !== 429) {
                return;
            }
            $this->release(3600);
        } catch (\Throwable $e) {
            Log::error("WA Queue Exception {$target}: " . $e->getMessage());
            $this->release(3600);
        }
    }
}