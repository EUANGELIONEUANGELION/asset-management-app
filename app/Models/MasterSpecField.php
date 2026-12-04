<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MasterSpecField extends Model
{
    protected $fillable = ['category_id', 'field_key', 'label', 'input_type', 'placeholder', 'is_required', 'is_optional', 'sort_order'];

    public function category()
    {
        return $this->belongsTo(MasterAssetCategory::class, 'category_id');
    }

    public function options()
    {
        return $this->hasMany(MasterSpecOption::class, 'field_id')->orderBy('sort_order');
    }
}
