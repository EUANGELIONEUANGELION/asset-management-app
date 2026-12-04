<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MasterSubDepartemen extends Model
{
    protected $table = 'master_sub_departemen';
    
    protected $fillable = [
        'departemen_id',
        'nama_sub_departemen',
        'is_active',
    ];

    public function departemen(): BelongsTo
    {
        return $this->belongsTo(MasterDepartemen::class, 'departemen_id');
    }
}