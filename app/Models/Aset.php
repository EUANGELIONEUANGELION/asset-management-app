<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Facades\Schema;

class Aset extends Model
{
    use HasFactory;

    // Mengunci nama tabel utama logistik sesuai skema database PT Wismilak
    protected $table = 'aset';

    // Definisikan atribut inti mass-assignable agar sinkron dengan form pengisian
    protected $fillable = [
        'no_aset',
        'no_sap',
        'hostname',
        'nomor_garansi',
        'nomor_dokumen',
        'pt_pemilik_id',
        'rfid_code',
        'status',
        'created_by',
        'pengguna_id',
        'disposisi',            // tambahan disposisi
        'is_siap_distribusi',   // status ketersediaan alokasi
    ];

    /**
     * Booted function untuk sinkronisasi otomatis ke modul Lending Pool & Relasi
     */
    protected static function booted()
    {
        // ── 1. SINKRONISASI OTOMATIS SAAT DATA ASET DIUPDATE ──
        static::updated(function ($aset) {
            if (Schema::hasTable('master_lending_units')) {
                $payloadUpdate = [];

                if ($aset->wasChanged('hostname')) {
                    $payloadUpdate['hostname'] = $aset->hostname ? strtoupper(trim($aset->hostname)) : null;
                }
                if ($aset->wasChanged('no_aset')) {
                    $payloadUpdate['no_aset'] = $aset->no_aset;
                }
                if ($aset->wasChanged('no_sap')) {
                    $payloadUpdate['no_sap'] = $aset->no_sap;
                }
                if ($aset->wasChanged('rfid_code')) {
                    $payloadUpdate['rfid_code'] = $aset->rfid_code;
                }
                if ($aset->wasChanged('nomor_garansi')) {
                    $payloadUpdate['nomor_garansi'] = $aset->nomor_garansi;
                }

                if (!empty($payloadUpdate)) {
                    $payloadUpdate['updated_at'] = now();

                    MasterLendingUnit::where('aset_id', $aset->id)
                        ->where('status', '!=', 'nonaktif')
                        ->update($payloadUpdate);
                }
            }
        });

        // ── 2. CLEANUP SAAT ASET DIHAPUS (MENCEGAH ORPHAN RECORD) ──
        static::deleted(function ($aset) {
            if (Schema::hasTable('master_lending_units')) {
                MasterLendingUnit::where('aset_id', $aset->id)->delete();
            }
        });
    }

    // ════════════════════════════════════════════════════════════════════════
    // CORE FIX RELATIONSHIP: Menghubungkan Aset ke Tabel Dinamis & Foto
    // ════════════════════════════════════════════════════════════════════════

    /**
     * Relasi ke Atribut Dinamis EAV (One-to-Many).
     */
    public function attributes(): HasMany
    {
        return $this->hasMany(AssetAttribute::class, 'aset_id', 'id');
    }

    /**
     * Relasi ke model DokumentasiAset (One-to-Many).
     */
    public function dokumentasi(): HasMany
    {
        return $this->hasMany(DokumentasiAset::class, 'aset_id', 'id');
    }

    /**
     * Relasi ke Master PT Pemilik Entitas Aset (BelongsTo).
     */
    public function ptPemilik(): BelongsTo
    {
        return $this->belongsTo(MasterPtPemilik::class, 'pt_pemilik_id', 'id');
    }

    // ════════════════════════════════════════════════════════════════════════
    // RELATIONSHIPS PENUNJANG TRACKING & WORKFLOW
    // ════════════════════════════════════════════════════════════════════════

    /**
     * Relasi Balik ke Unit Terkunci Khusus Lending Pool (One-to-One).
     */
    public function lendingUnit(): HasOne
    {
        return $this->hasOne(MasterLendingUnit::class, 'aset_id', 'id');
    }

    /**
     * Relasi Balik ke Data Penugasan Kerja Lapangan (One-to-Many).
     */
    public function assignments(): HasMany
    {
        return $this->hasMany(Assignment::class, 'aset_id', 'id');
    }

    /**
     * Relasi ke data Pengguna Pembuat Entitas (BelongsTo).
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by', 'id');
    }

    /**
     * Relasi Alias untuk mendukung MasterAssetController lama (Eager Loading Guard).
     */
    public function created_by_user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by', 'id');
    }

    /**
     * Relasi ke Pengguna/User pemegang aset saat ini.
     */
    public function pengguna(): BelongsTo
    {
        return $this->belongsTo(User::class, 'pengguna_id', 'id');
    }

    /**
     * Relasi ke riwayat perpindahan / mutasi aset.
     */
    public function perpindahanAset(): HasMany
    {
        return $this->hasMany(PerpindahanAset::class, 'aset_id', 'id');
    }

    /**
     * Relasi ke riwayat disposisi status aset.
     */
    public function riwayatDisposisi(): HasMany
    {
        return $this->hasMany(AsetDisposisi::class, 'aset_id')->latest();
    }

    // ════════════════════════════════════════════════════════════════════════
    // UTILITY BUSINESS LOGIC METHODS
    // ════════════════════════════════════════════════════════════════════════

    /**
     * Helper Check Kelayakan Cetak Label.
     */
    public function isReadyToPrint(): bool
    {
        return $this->status === 'ready' && !empty($this->rfid_code);
    }

    public const DISPOSISI_DITAHAN         = 'ditahan';
    public const DISPOSISI_SIAP_DISTRIBUSI = 'siap_distribusi';
    public const DISPOSISI_DIJUAL          = 'dijual';
    public const DISPOSISI_LIQUIDATED      = 'liquidated';
    public const DISPOSISI_NONAKTIF        = 'nonaktif';

    // Status Aset yang Boleh Ditarik
    public const STATUS_BOLEH_DITARIK = [
        'terdistribusi',
        'distributed',
        'aktif',
        'digunakan',
        'rusak_total',
    ];

    public static function daftarDisposisi(): array
    {
        return [
            self::DISPOSISI_DITAHAN => [
                'label' => 'Di Storage TS',
                'color' => '#6b7280', // Abu-abu
                'bg'    => 'bg-gray-100 text-gray-700 border-gray-300',
                'final' => false,
            ],
            self::DISPOSISI_SIAP_DISTRIBUSI => [
                'label' => 'Siap Digunakan / Dikirim',
                'color' => '#1ab394', // Hijau
                'bg'    => 'bg-[#1ab394] text-white border-[#1ab394]',
                'final' => false,
            ],
            self::DISPOSISI_DIJUAL => [
                'label' => 'Dijual',
                'color' => '#1c84c6', // Biru
                'bg'    => 'bg-[#1c84c6] text-white border-[#1c84c6]',
                'final' => true,
            ],
            self::DISPOSISI_LIQUIDATED => [
                'label' => 'Liquidated (Kanibalisme / Scrap)',
                'color' => '#9b59b6', // Ungu
                'bg'    => 'bg-[#9b59b6] text-white border-[#9b59b6]',
                'final' => true,
            ],
            self::DISPOSISI_NONAKTIF => [
                'label' => 'Nonaktif (Rusak Total)',
                'color' => '#ed5565', // Merah
                'bg'    => 'bg-red-500 text-white border-red-500',
                'final' => false,
            ],
        ];
    }
}