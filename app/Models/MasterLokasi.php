<?php

namespace App\Models;

use App\Models\Concerns\HanyaAktif;   // ← baru
use Illuminate\Database\Eloquent\Model;

class MasterLokasi extends Model
{
    use HanyaAktif;                   // ← baru

    protected $table = 'master_lokasi';
    protected $fillable = ['nama_lokasi', 'is_active'];
}