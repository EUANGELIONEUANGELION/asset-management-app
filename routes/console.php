<?php


// Tambahkan ke routes/console.php (bukan web.php)

use Illuminate\Support\Facades\Schedule;

// Jalankan setiap jam agar cache TTL 2 jam langsung terpicu
Schedule::command('asset:send-reminders')->hourly();

Schedule::command('asset:send-reminders')
    ->hourly()
    ->between('08:00', '17:00')
    ->withoutOverlapping();
