<?php

namespace App\Models;

use App\Models\Concerns\HanyaAktif;                    // ← baru
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MasterDepartemen extends Model
{
    use HanyaAktif;                                    // ← baru

    protected $table = 'master_departemen';
    protected $fillable = ['nama_departemen', 'is_active'];

    public function subDepartemen(): HasMany
    {
        return $this->hasMany(MasterSubDepartemen::class, 'departemen_id');
    }
}