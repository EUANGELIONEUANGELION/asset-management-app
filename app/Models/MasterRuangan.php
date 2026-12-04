<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MasterRuangan extends Model
{
    use HasFactory;

    protected $table = 'master_ruangan';

    protected $fillable = [
        'master_lokasi_id',
        'nama_ruangan',
        'kode_ruangan',
        'keterangan',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    public function lokasi(): BelongsTo
    {
        return $this->belongsTo(MasterLokasi::class, 'master_lokasi_id');
    }
}