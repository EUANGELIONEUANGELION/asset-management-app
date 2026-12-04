<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PreventifChecklist extends Model
{
    protected $table = 'preventif_checklists';

    protected $fillable = [
        'aset_id',
        'assignment_id',
        'no_dokumen',
        'frekuensi',
        'tanggal_pelaksanaan',
        'checklist_items',
        'catatan_kondisi',
        'foto_sebelum',
        'foto_sesudah',
        'teknisi_id',
        'supervisor_id',
        'signed_at',
        'status',
    ];

    protected $casts = [
        'checklist_items'     => 'array',
        'foto_sebelum'        => 'array',
        'foto_sesudah'        => 'array',
        'tanggal_pelaksanaan' => 'date',
        'signed_at'           => 'datetime',
    ];

    public function aset(): BelongsTo
    {
        return $this->belongsTo(Aset::class, 'aset_id');
    }

    public function teknisi(): BelongsTo
    {
        return $this->belongsTo(User::class, 'teknisi_id');
    }

    public function supervisor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'supervisor_id');
    }
}