<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

class Peminjaman extends Model
{
    use HasFactory, LogsActivity;

    // Menetapkan nama tabel secara eksplisit
    protected $table = 'peminjaman';

    // Mengizinkan semua kolom untuk diisi secara massal (termasuk kolom 'site')
    protected $guarded = [];

    /**
     * Konfigurasi Spatie Activity Log
     */
    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logUnguarded() // Otomatis mencatat seluruh kolom termasuk kolom 'site'
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs()
            ->useLogName('peminjaman')
            ->setDescriptionForEvent(fn(string $eventName) => "Transaksi peminjaman aset telah di-{$eventName}");
    }

    // ── Relasi ──────────────────────────────────────────────────────────────

    /**
     * Relasi ke model Aset
     */
    public function aset(): BelongsTo
    {
        return $this->belongsTo(Aset::class, 'aset_id');
    }

    /**
     * Relasi ke model Assignment (tugas/work order peminjaman)
     */
    public function assignment(): BelongsTo
    {
        return $this->belongsTo(Assignment::class, 'assignment_id');
    }

    /**
     * Relasi ke unit pool khusus peminjaman
     */
    public function lendingUnit(): BelongsTo
    {
        return $this->belongsTo(MasterLendingUnit::class, 'lending_unit_id');
    }
}