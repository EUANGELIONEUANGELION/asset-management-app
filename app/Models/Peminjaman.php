<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Peminjaman extends Model
{
    use HasFactory;

    // Menetapkan nama tabel secara eksplisit jika berbeda dari bentuk jamak default
    protected $table = 'peminjaman';

    // Mengizinkan semua kolom untuk diisi secara massal
    protected $guarded = [];

    // Definisikan relasi ke model Aset jika diperlukan
    public function aset()
    {
        return $this->belongsTo(Aset::class, 'aset_id');
    }

    // Definisikan relasi ke model Assignment jika diperlukan
    public function assignment()
    {
        return $this->belongsTo(Assignment::class, 'assignment_id');
    }
}