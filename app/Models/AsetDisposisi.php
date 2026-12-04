<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AsetDisposisi extends Model
{
    protected $table = 'aset_disposisi';

    protected $fillable = [
        'aset_id',
        'pindah_aset_id',
        'disposisi_sebelum',
        'disposisi_sesudah',
        'actor_id',
        'actor_nama',
        'catatan',
        'tanggal_jual',
        'pembeli',
        'nilai_jual',
        'jenis_pelepasan',
        'komponen_diambil',
        'dipasang_ke_aset_id',
        'alasan',
    ];

    protected $casts = [
        'tanggal_jual' => 'date',
        'nilai_jual'   => 'decimal:2',
    ];

    public function aset(): BelongsTo
    {
        return $this->belongsTo(Aset::class, 'aset_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }
}