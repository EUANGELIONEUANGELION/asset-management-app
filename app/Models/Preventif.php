<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOneThrough;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

class Preventif extends Model
{
    use LogsActivity;

    protected $table = 'preventifs';
    protected $guarded = [];

    /**
     * Konfigurasi Spatie Activity Log
     */
    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logUnguarded() // Mengikuti $guarded = [] untuk otomatis mencatat seluruh kolom
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs()
            ->useLogName('preventif')
            ->setDescriptionForEvent(fn(string $eventName) => "Data pemeliharaan preventif telah di-{$eventName}");
    }

    /**
     * Relasi ke tugas / assignment induk
     */
    public function assignment(): BelongsTo
    {
        return $this->belongsTo(Assignment::class, 'assignment_id');
    }

    /**
     * Relasi langsung ke Master Aset menembus model Assignment
     */
    public function aset(): HasOneThrough
    {
        return $this->hasOneThrough(
            Aset::class,
            Assignment::class,
            'id',            // Foreign key di tabel assignments (assignment.id)
            'id',            // Foreign key di tabel aset (aset.id)
            'assignment_id', // Local key di tabel preventifs (preventif.assignment_id)
            'aset_id'        // Local key di tabel assignments (assignment.aset_id)
        );
    }
}