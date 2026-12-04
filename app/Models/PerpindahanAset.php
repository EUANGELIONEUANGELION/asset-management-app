<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PerpindahanAset extends Model
{
    protected $table = 'perpindahan_aset';

    protected $fillable = [
        'assignment_id',
        'aset_id',
        'kurir_id',
        'master_lokasi_id',
        'master_departemen_id',
        'no_edoc_referensi',
        'nama_penerima',
        'departemen',
        'sub_departemen',
        'lokasi_ruang',
        'keterangan_lapangan',
        'url_foto_bukti',
    ];

    public function masterLokasi(): BelongsTo
    {
        return $this->belongsTo(MasterLokasi::class, 'master_lokasi_id');
    }

    public function masterDepartemen(): BelongsTo
    {
        return $this->belongsTo(MasterDepartemen::class, 'master_departemen_id');
    }

    public function aset(): BelongsTo
    {
        return $this->belongsTo(Aset::class, 'aset_id');
    }

    public function assignment(): BelongsTo
    {
        return $this->belongsTo(Assignment::class, 'assignment_id');
    }
}