<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\Gate; // 👈 PASTIKAN INI DI-IMPORT
use App\Models\User;                 // 👈 PASTIKAN INI DI-IMPORT

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // 👇 DAFTARKAN GATE Admin DI SINI 👇
        Gate::define('isAdmin', function (User $user) {
            return strtolower(trim($user->role)) === 'admin';
        });
    }
}