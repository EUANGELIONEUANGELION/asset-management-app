<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MasterPtPemilik extends Model
{
    use HasFactory;

    protected $table = 'master_pt_pemilik';

    protected $fillable = [
        'kode_pt',
        'nama_pt',
        'keterangan',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    public function asets(): HasMany
    {
        return $this->hasMany(Aset::class, 'pt_pemilik_id');
    }
}