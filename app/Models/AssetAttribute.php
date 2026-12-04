<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

class AssetAttribute extends Model
{
    use LogsActivity;

    // Mengunci nama tabel EAV atribut dinamis PT Wismilak
    protected $table = 'asset_attributes';

    protected $fillable = [
        'aset_id',
        'attribute_name',
        'attribute_value',
    ];

    /**
     * Konfigurasi Spatie Activity Log
     */
    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['aset_id', 'attribute_name', 'attribute_value'])
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs()
            ->useLogName('asset_attribute')
            ->setDescriptionForEvent(fn(string $eventName) => "Atribut aset telah di-{$eventName}");
    }

    /**
     * Relasi Balik ke Induk Aset (BelongsTo)
     */
    public function aset(): BelongsTo
    {
        return $this->belongsTo(Aset::class, 'aset_id', 'id');
    }
}