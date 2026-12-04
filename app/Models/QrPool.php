<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

class QrPool extends Model
{
    use HasFactory, LogsActivity;

    // Nama tabel di database sesuai migration Anda
    protected $table = 'qr_pool';

    // Mass fillable attributes untuk keamanan transaksi data
    protected $fillable = [
        'kode_qr',
        'aset_id',
        'generated_by',
        'generated_at',
        'status',
        'catatan',
    ];

    // Casting field waktu agar dibaca sebagai objek Carbon/Datetime otomatis
    protected $casts = [
        'generated_at' => 'datetime',
    ];

    /**
     * Konfigurasi Spatie Activity Log
     */
    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly([
                'kode_qr',
                'aset_id',
                'generated_by',
                'generated_at',
                'status',
                'catatan',
            ])
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs()
            ->useLogName('qr_pool')
            ->setDescriptionForEvent(fn(string $eventName) => "Kode QR ({$this->kode_qr}) telah di-{$eventName}");
    }

    /**
     * Relasi ke model Aset (FK: aset_id)
     * Menghubungkan QR Code ke spesifikasi aset terkait
     */
    public function aset(): BelongsTo
    {
        return $this->belongsTo(Aset::class, 'aset_id');
    }

    /**
     * Relasi ke model User (FK: generated_by)
     * Mengidentifikasi aktor supervisor/admin yang melakukan generate batch
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'generated_by');
    }
}