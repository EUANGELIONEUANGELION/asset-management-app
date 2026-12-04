<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

class Assignment extends Model
{
    use HasFactory, LogsActivity;

    protected $table = 'assignments';

    protected $fillable = [
        'aset_id',
        'assigned_by',
        'assigned_to',
        'jenis_tugas',
        'status',
        'deskripsi',
        'assigned_at',
        'confirmed_at',
        'completed_at',
        'atribut_distribusi',
        'catatan_supervisor',
        'progress_percent',
        'response_time_logs',
    ];

    /**
     * Auto-casting kolom ke tipe data yang sesuai.
     */
    protected $casts = [
        'atribut_distribusi' => 'array',
        'progress_percent'   => 'integer',
        'response_time_logs' => 'integer',
        'assigned_at'        => 'datetime',
        'confirmed_at'       => 'datetime',
        'completed_at'       => 'datetime',
    ];

    /**
     * Konfigurasi Spatie Activity Log
     */
    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly([
                'aset_id',
                'assigned_by',
                'assigned_to',
                'jenis_tugas',
                'status',
                'deskripsi',
                'progress_percent',
                'catatan_supervisor',
                'assigned_at',
                'confirmed_at',
                'completed_at',
            ])
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs()
            ->useLogName('assignment')
            ->setDescriptionForEvent(fn(string $eventName) => "Penugasan aset (Assignment) telah di-{$eventName}");
    }

    // ════════════════════════════════════════════════════════════════════════
    // RELASI
    // ════════════════════════════════════════════════════════════════════════

    /**
     * Aset yang terikat ke assignment ini.
     */
    public function aset(): BelongsTo
    {
        return $this->belongsTo(Aset::class, 'aset_id');
    }

    /**
     * User pelaksana tugas (Tim Lapangan).
     */
    public function receiver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    /**
     * User pembuat tugas (Supervisor / Admin).
     */
    public function sender(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_by');
    }

    public function assigner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_by');
    }

    /**
     * Detail perpindahan aset jika jenis_tugas adalah mutasi/distribusi.
     */
    public function perpindahanAsetDetail(): HasOne
    {
        return $this->hasOne(PerpindahanAset::class, 'assignment_id');
    }

    public function peminjaman(): HasOne
    {
        return $this->hasOne(Peminjaman::class, 'assignment_id');
    }

    public function checkpoints(): HasMany
    {
        return $this->hasMany(\App\Models\AssignmentCheckpoint::class, 'assignment_id');
    }

    public function preventif(): HasOne
    {
        return $this->hasOne(Preventif::class, 'assignment_id');
    }
}