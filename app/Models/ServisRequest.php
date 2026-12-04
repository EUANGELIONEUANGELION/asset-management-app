<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ServisRequest extends Model
{
    protected $table = 'servis_requests';

    protected $fillable = [
        'aset_id',
        'assignment_id',
        'nama_pelapor',
        'departemen_pelapor',
        'kontak_pelapor',
        'keluhan',
        'no_woli',
        'jalur_servis',
        'nama_vendor',
        'tanggal_tenggat',
        'status_servis',
        'status_akhir_barang',
        'tindakan_perbaikan',
        'foto_pengerjaan',
    ];

    // FIX BUG 1: Wajib di-cast ke array agar tidak lolos sebagai string JSON
    protected $casts = [
        'foto_pengerjaan' => 'array',
        'tanggal_tenggat' => 'date',
    ];

    public function aset(): BelongsTo
    {
        return $this->belongsTo(Aset::class, 'aset_id');
    }

    public function assignment(): BelongsTo
    {
        return $this->belongsTo(Assignment::class, 'assignment_id');
    }
}