<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AssetAttribute extends Model
{
    // Mengunci nama tabel EAV atribut dinamis PT Wismilak
    protected $table = 'asset_attributes';

    protected $fillable = [
        'aset_id',
        'attribute_name',
        'attribute_value',
    ];

    /**
     * Relasi Balik ke Induk Aset (BelongsTo)
     */
    public function aset(): BelongsTo
    {
        return $this->belongsTo(Aset::class, 'aset_id', 'id');
    }
}