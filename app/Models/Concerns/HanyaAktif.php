<?php

namespace App\Models\Concerns;

use Illuminate\Database\Eloquent\Builder;

trait HanyaAktif
{
    protected static function bootHanyaAktif(): void
    {
        static::addGlobalScope('aktif', function (Builder $query) {
            $query->where($query->getModel()->getTable() . '.is_active', true);
        });
    }
}