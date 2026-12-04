<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

class Notifikasi extends Model
{
    use HasFactory, LogsActivity;

    // Menentukan nama tabel secara eksplisit sesuai ERD Anda
    protected $table = 'notifikasi';

    protected $fillable = [
        'user_id',
        'aset_id',
        'pesan',
        'channel', // 'whatsapp', 'system', dll.
        'is_read',
    ];

    /**
     * Atribut yang harus di-cast secara otomatis.
     */
    protected $casts = [
        'is_read' => 'boolean',
    ];

    /**
     * Konfigurasi Spatie Activity Log
     */
    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly([
                'user_id',
                'aset_id',
                'pesan',
                'channel',
                'is_read',
            ])
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs()
            ->useLogName('notifikasi')
            ->setDescriptionForEvent(fn(string $eventName) => "Notifikasi telah di-{$eventName}");
    }

    /**
     * Relasi ke data User (Membaca siapa yang menerima notifikasi ini)
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * Relasi ke data Aset (Membaca aset mana yang memicu notifikasi ini)
     */
    public function aset(): BelongsTo
    {
        return $this->belongsTo(Aset::class, 'aset_id');
    }
}