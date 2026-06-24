<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PerpindahanAset extends Model
{
    use HasFactory;

    protected $table = 'perpindahan_aset';

    protected $fillable = [
        'assignment_id',
        'aset_id',
        'kurir_id',
        'nama_penerima',
        'departemen',
        'sub_departemen',
        'lokasi_ruang',
        'keterangan_lapangan',
        'url_foto_bukti',
        'url_foto_bast',
        'url_dokumen_bast_pdf',
    ];

    // Jembatan pembalik logika bjiir
    public function assignment()
    {
        return $this->belongsTo(Assignment::class, 'assignment_id');
    }
}