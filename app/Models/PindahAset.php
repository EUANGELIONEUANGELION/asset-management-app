<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

class PindahAset extends Model
{
    use HasFactory, LogsActivity;

    protected $table = 'pindah_aset';

protected $fillable = [
        'no_pindah',
        'aset_id',
        'supervisor_id',
        'status',          // selesai_acc, dibatalkan
        'status_sebelum',   // status aset awal sebelum penarikan
        'alasan_pemindahan',
        'lokasi_penyimpanan_ts',
        'kondisi_akhir',
        'keterangan_lapangan',
        'confirmed_at',
        'completed_at',

    // protected $casts = [
    //     'progress_percent' => 'integer',
    //     'confirmed_at'     => 'datetime',
    //     'completed_at'     => 'datetime',
    ];

    /**
     * Konfigurasi Spatie Activity Log
     */
    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly([
                'no_pindah',
                'aset_id',
                'supervisor_id',
                'kurir_id',
                'status',
                'progress_percent',
                'instruksi_supervisor',
                'alasan_pemindahan',
                'lokasi_penyimpanan_ts',
                'kondisi_akhir',
                'keterangan_lapangan',
                'catatan_supervisor',
                'url_dokumen_bast_pdf',
                'confirmed_at',
                'completed_at',
            ])
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs()
            ->useLogName('pindah_aset')
            ->setDescriptionForEvent(fn(string $eventName) => "Transaksi pemindahan aset ({$this->no_pindah}) telah di-{$eventName}");
    }

    // ── Relasi ──────────────────────────────────────────────────────────────

    public function aset(): BelongsTo
    {
        return $this->belongsTo(Aset::class, 'aset_id');
    }

    public function supervisor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'supervisor_id');
    }

    public function kurir(): BelongsTo
    {
        return $this->belongsTo(User::class, 'kurir_id');
    }

    /**
     * Relasi ke dokumentasi aset berdasarkan transaksi pemindahan ini
     */
    public function dokumentasi(): HasMany
    {
        return $this->hasMany(DokumentasiAset::class, 'aset_id', 'aset_id');
    }
}