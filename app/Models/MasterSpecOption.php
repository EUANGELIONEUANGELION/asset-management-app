<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MasterSpecOption extends Model
{
    protected $fillable = ['field_id', 'value', 'sort_order'];

    public function field()
    {
        return $this->belongsTo(MasterSpecField::class, 'field_id');
    }
}