<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class MasterLendingUnit extends Model
{
    protected $table = 'master_lending_units';

    protected $fillable = [
        'aset_id',
        'kategori_perangkat',
        'site',
        'hostname',
        'no_aset',
        'no_sap',
        'rfid_code',
        'serial_number',
        'nomor_garansi',
        'brand',
        'tipe',
        'processor',
        'ram',
        'storage',
        'vga',
        'os',
        'psu',
        'pt_pemilik_id',
        'pt_pemilik_nama',
        'kondisi',
        'status',
        'url_foto',
        'catatan',
    ];

    public function aset(): BelongsTo
    {
        return $this->belongsTo(Aset::class, 'aset_id');
    }

    public function ptPemilik(): BelongsTo
    {
        return $this->belongsTo(MasterPtPemilik::class, 'pt_pemilik_id');
    }

    // Peminjaman yang sedang aktif berjalan
    public function peminjamanAktif(): HasOne
    {
        return $this->hasOne(Peminjaman::class, 'lending_unit_id')
            ->whereHas('assignment', function ($q) {$q->where('status', 'dipinjamkan');
            })
            ->latest('id');
    }

    // Seluruh riwayat peminjaman untuk perhitungan frekuensi
    public function riwayatPeminjaman(): HasMany
    {
        return $this->hasMany(Peminjaman::class, 'lending_unit_id');
    }
}