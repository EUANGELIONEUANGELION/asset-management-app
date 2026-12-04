<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MasterAssetCategory extends Model
{
    protected $fillable = ['kode', 'nama_tampil', 'is_active'];

    public function specFields()
    {
        return $this->hasMany(MasterSpecField::class, 'category_id')->orderBy('sort_order');
    }
}
