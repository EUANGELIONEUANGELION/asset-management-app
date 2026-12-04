<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

class AssignmentCheckpoint extends Model
{
    use LogsActivity;

    protected $table = 'assignment_checkpoints';

    protected $fillable = [
        'assignment_id',
        'nama_poin',
        'is_checked',
        'is_checked_tim',
        'is_checked_svp',
    ];

    /**
     * Auto-casting kolom checkbox ke boolean.
     */
    protected $casts = [
        'is_checked'     => 'boolean',
        'is_checked_tim' => 'boolean',
        'is_checked_svp' => 'boolean',
    ];

    /**
     * Konfigurasi Spatie Activity Log
     */
    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly([
                'assignment_id',
                'nama_poin',
                'is_checked',
                'is_checked_tim',
                'is_checked_svp',
            ])
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs()
            ->useLogName('assignment_checkpoint')
            ->setDescriptionForEvent(fn(string $eventName) => "Checkpoint penugasan telah di-{$eventName}");
    }

    /**
     * Relasi Balik ke Induk Assignment (BelongsTo)
     */
    public function assignment(): BelongsTo
    {
        return $this->belongsTo(Assignment::class, 'assignment_id');
    }
}