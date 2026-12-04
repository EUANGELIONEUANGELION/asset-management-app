<?php

namespace App\Providers;

use App\Services\LocalAlertService;
use Illuminate\Http\Client\Events\RequestSending;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Tangkap setiap pengiriman HTTP langsung ke WA Gateway (mis. dari ServisController & PublicServisController)
        // dan cerminkan otomatis ke tabel notifications tanpa mengubah controller.
        Event::listen(RequestSending::class, function (RequestSending $event) {
            $data = $event->request->data();

            if (is_array($data) && isset($data['to'], $data['message'])) {
                try {
                    app(LocalAlertService::class)->recordFromWhatsApp(
                        (string) $data['to'],
                        (string) $data['message']
                    );
                } catch (\Throwable $e) {
                    Log::warning('[LocalAlert HTTP Listener] Gagal mencatat notifikasi: ' . $e->getMessage());
                }
            }
        });
    }
}