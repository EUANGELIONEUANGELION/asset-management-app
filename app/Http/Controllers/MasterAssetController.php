<?php

namespace App\Http\Controllers;

use App\Jobs\SendWhatsAppJob;
use App\Models\Aset;
use App\Models\Assignment;
use App\Models\DokumentasiAset;
use App\Models\MasterAssetCategory;
use App\Models\MasterBrand;
use App\Models\MasterPtPemilik;
use App\Models\MasterDepartemen;
use App\Models\MasterLokasi;
use App\Models\MasterRuangan;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\StreamedResponse;
use App\Exports\InventoryAsetExport;
use Maatwebsite\Excel\Facades\Excel;

class MasterAssetController extends Controller
{
    /**
     * Helper kirim notifikasi WhatsApp via queue job
     */
    private function kirimWa(string $nomorTarget, string $pesan): void
    {
        $nomor = preg_replace('/[^0-9]/', '', $nomorTarget);
        if ($nomor === '') return;

        // Catat notifikasi in-app (HP) langsung & sinkron, tidak bergantung queue / gateway WA.
        try {
            app(\App\Services\LocalAlertService::class)->recordFromWhatsApp((string) $nomor, (string) $pesan);
        } catch (\Throwable $e) {
            \Log::error('[LocalAlert] Gagal mencatat notifikasi in-app: ' . $e->getMessage());
        }

        try {
            if (class_exists(SendWhatsAppJob::class)) {
                SendWhatsAppJob::dispatch($nomor, $pesan)->afterCommit();
            }
        } catch (\Throwable $e) {
            Log::error('[WA Gateway MasterAsset] Gagal dispatch: ' . $e->getMessage());
        }
    }

    private function rekamLog($aset_id, $action_type, $catatan = null, $assignment_id = null): void
    {
        try {
            DB::table('assignment_revision_logs')->insert([
                'assignment_id'    => $assignment_id,
                'aset_id'          => $aset_id,
                'action_type'      => $action_type,
                'actor_id'         => Auth::id(),
                'actor_nama'       => Auth::user()->nama ?? Auth::user()->name ?? 'Sistem',
                'progress_percent' => 100,
                'catatan'          => $catatan,
                'created_at'       => now(),
            ]);
        } catch (\Exception $e) {
            Log::error('[MasterAssetController] Gagal rekam log: ' . $e->getMessage());
        }
    }

    private function rekamActivityLogAset(string $event, string $description, ?int $asetId, array $properties = []): void
    {
        if (Schema::hasTable('activity_log')) {
            DB::table('activity_log')->insert([
                'log_name'     => 'inventory_aset',
                'description'  => $description,
                'subject_type' => 'App\\Models\\Aset',
                'subject_id'   => $asetId,
                'causer_type'  => 'App\\Models\\User',
                'causer_id'    => Auth::id(),
                'properties'   => json_encode($properties, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                'event'        => $event,
                'created_at'   => now(),
                'updated_at'   => now(),
            ]);
        }
    }

    /** Normalisasi kondisi legacy ke standar 2 kondisi */
    private function normalisasiKondisi(?string $kondisi): ?string
    {
        if ($kondisi === null || trim($kondisi) === '') return null;

        return match (strtolower(trim($kondisi))) {
            'baru', 'baik', 'aman'                          => 'aman',
            'rusak_ringan', 'rusak_berat', 'dengan_catatan' => 'dengan_catatan',
            default                                         => 'dengan_catatan',
        };
    }

    /**
     * Resolusi status operasional murni sebelum aset ditandai Terjual / Liquidated.
     * Mendukung data hasil migrasi yang belum memiliki log disposisi_sebelum valid
     * dengan mendeteksi keberadaan data pemakai/penerima di perpindahan_aset & asset_attributes.
     */
    private function resolveStatusSebelumDisposisi(int $asetId): string
    {
        $statusFinalList = ['dijual', 'liquidated', 'nonaktif', ''];

        if (Schema::hasTable('aset_disposisi')) {
            $lastDisposisi = DB::table('aset_disposisi')
                ->where('aset_id', $asetId)
                ->whereIn('disposisi_sesudah', ['dijual', 'liquidated'])
                ->latest('id')
                ->first();

            if ($lastDisposisi && !empty($lastDisposisi->disposisi_sebelum)) {
                $prev = strtolower(trim((string) $lastDisposisi->disposisi_sebelum));

                if (in_array($prev, ['ditahan', 'ready'], true) && !empty($lastDisposisi->pindah_aset_id) && Schema::hasTable('pindah_aset')) {
                    $statusTiketAsal = DB::table('pindah_aset')->where('id', $lastDisposisi->pindah_aset_id)->value('status_sebelum');
                    if (!empty($statusTiketAsal) && !in_array(strtolower(trim((string) $statusTiketAsal)), $statusFinalList, true)) {
                        return strtolower(trim((string) $statusTiketAsal));
                    }
                }

                if (!in_array($prev, array_merge($statusFinalList, ['ditahan']), true)) {
                    return $prev;
                }
            }
        }

        if (Schema::hasTable('pindah_aset')) {
            $tiket = DB::table('pindah_aset')
                ->where('aset_id', $asetId)
                ->where('status', 'selesai_acc')
                ->latest('id')
                ->first();

            if ($tiket && !empty($tiket->status_sebelum)) {
                $stTiket = strtolower(trim((string) $tiket->status_sebelum));
                if (!in_array($stTiket, $statusFinalList, true)) {
                    return $stTiket;
                }
            }
        }

        if (Schema::hasTable('perpindahan_aset')) {
            $adaMutasiPenerima = DB::table('perpindahan_aset')
                ->where('aset_id', $asetId)
                ->whereNotNull('nama_penerima')
                ->whereNotIn(DB::raw('TRIM(nama_penerima)'), ['', '-', '—', 'User Terdaftar'])
                ->exists();

            if ($adaMutasiPenerima) {
                return 'terdistribusi';
            }
        }

        if (Schema::hasTable('asset_attributes')) {
            $adaAttrPengguna = DB::table('asset_attributes')
                ->where('aset_id', $asetId)
                ->where('attribute_name', 'nama_pengguna')
                ->whereNotNull('attribute_value')
                ->whereNotIn(DB::raw('TRIM(attribute_value)'), ['', '-', '—'])
                ->exists();

            if ($adaAttrPengguna) {
                return 'terdistribusi';
            }
        }

        return 'ready';
    }

    /**
     * Pemetaan disposisi & flag kesiapan distribusi berdasarkan status operasional pemulihan.
     */
    private function mapDisposisiDariStatus(string $targetStatus): array
    {
        return match (strtolower(trim($targetStatus))) {
            'terdistribusi' => ['disposisi' => 'siap_distribusi', 'is_siap' => 0],
            'ready'         => ['disposisi' => 'siap_distribusi', 'is_siap' => 1],
            'dipinjamkan'   => ['disposisi' => 'siap_distribusi', 'is_siap' => 0],
            'maintenance'   => ['disposisi' => 'ditahan',         'is_siap' => 0],
            default         => ['disposisi' => 'ditahan',         'is_siap' => 0],
        };
    }

    /**
     * Memulihkan relasi pemegang terakhir pada perpindahan_aset & asset_attributes
     * apabila target status rollback adalah 'terdistribusi' (termasuk data migrasi).
     */
    private function pulihkanPemegangJikaTerdistribusi(Aset $asset, string $targetStatus): string
    {
        if (strtolower(trim($targetStatus)) !== 'terdistribusi') {
            return '—';
        }

        if (Schema::hasTable('perpindahan_aset')) {
            $mutasiTerakhir = DB::table('perpindahan_aset')
                ->where('aset_id', $asset->id)
                ->orderByDesc('id')
                ->first();

            if ($mutasiTerakhir) {
                if (Schema::hasColumn('perpindahan_aset', 'direset_at')) {
                    DB::table('perpindahan_aset')
                        ->where('id', $mutasiTerakhir->id)
                        ->update([
                            'direset_at'       => null,
                            'direset_oleh'     => null,
                            'keterangan_reset' => null,
                        ]);
                }

                $restoreAttrs = [
                    'nama_pengguna'  => $mutasiTerakhir->nama_penerima ?? null,
                    'departemen'     => $mutasiTerakhir->departemen ?? null,
                    'sub_departemen' => $mutasiTerakhir->sub_departemen ?? null,
                    'lokasi_ruang'   => $mutasiTerakhir->lokasi_ruang ?? null,
                    'ruangan'        => $mutasiTerakhir->ruangan ?? null,
                ];

                foreach ($restoreAttrs as $attrKey => $attrVal) {
                    if (!empty($attrVal)) {
                        DB::table('asset_attributes')->updateOrInsert(
                            ['aset_id' => $asset->id, 'attribute_name' => $attrKey],
                            ['attribute_value' => $attrVal, 'updated_at' => now()]
                        );
                    }
                }

                return trim(($mutasiTerakhir->nama_penerima ?? '') . ' (' . ($mutasiTerakhir->departemen ?? '') . ')');
            }
        }

        if (Schema::hasTable('asset_attributes')) {
            $nama = DB::table('asset_attributes')->where('aset_id', $asset->id)->where('attribute_name', 'nama_pengguna')->value('attribute_value');
            $dept = DB::table('asset_attributes')->where('aset_id', $asset->id)->where('attribute_name', 'departemen')->value('attribute_value');
            if (!empty($nama)) {
                return trim($nama . (!empty($dept) ? " ({$dept})" : ''));
            }
        }

        return '—';
    }

    private function getMasterSpekPerKategori(): array
    {
        if (!Schema::hasTable('master_asset_categories') || !Schema::hasTable('master_spec_fields')) {
            return [];
        }

        return MasterAssetCategory::where('is_active', true)
            ->with(['specFields.options'])
            ->orderBy('kode')
            ->get()
            ->mapWithKeys(fn($kat) => [
                $kat->kode => $kat->specFields->map(fn($f) => [
                    'field_key'   => $f->field_key,
                    'label'       => $f->label,
                    'input_type'  => $f->input_type,
                    'placeholder' => $f->placeholder,
                    'is_required' => (bool) $f->is_required,
                    'is_optional' => (bool) $f->is_optional,
                    'options'     => $f->options ? $f->options->pluck('value')->toArray() : [],
                ])->values()->toArray()
            ])
            ->toArray();
    }

    /** Kolom tanggal pembelian di tabel aset, urut prioritas. */
    private const KOLOM_TANGGAL_BELI = ['tanggal_pembelian', 'tgl_pembelian', 'tanggal_perolehan', 'tanggal_beli'];

    private function kolomTanggalBeli(string $asetTable): ?string
    {
        foreach (self::KOLOM_TANGGAL_BELI as $k) {
            if (Schema::hasColumn($asetTable, $k)) {
                return $k;
            }
        }

        return null;
    }

    /**
     * Ekspresi SQL tanggal pembelian multi-format
     */
    private function sqlTanggalBeli(string $asetTable): string
    {
        $bagian = [];

        if ($kolom = $this->kolomTanggalBeli($asetTable)) {
            $tipe = strtolower((string) Schema::getColumnType($asetTable, $kolom));
            $bagian[] = in_array($tipe, ['date', 'datetime', 'timestamp'], true)
                ? "DATE({$asetTable}.{$kolom})"
                : "COALESCE(
                    STR_TO_DATE(NULLIF({$asetTable}.{$kolom}, ''), '%Y-%m-%d'),
                    STR_TO_DATE(NULLIF({$asetTable}.{$kolom}, ''), '%d/%m/%Y'),
                    STR_TO_DATE(NULLIF({$asetTable}.{$kolom}, ''), '%Y-%m-%d %H:%i:%s')
                )";
        }

        $bagian[] = "COALESCE(
            STR_TO_DATE((SELECT NULLIF(aa.attribute_value, '') FROM asset_attributes aa WHERE aa.aset_id = {$asetTable}.id AND aa.attribute_name = 'tanggal_pembelian' LIMIT 1), '%Y-%m-%d'),
            STR_TO_DATE((SELECT NULLIF(aa.attribute_value, '') FROM asset_attributes aa WHERE aa.aset_id = {$asetTable}.id AND aa.attribute_name = 'tanggal_pembelian' LIMIT 1), '%d/%m/%Y'),
            STR_TO_DATE((SELECT NULLIF(aa.attribute_value, '') FROM asset_attributes aa WHERE aa.aset_id = {$asetTable}.id AND aa.attribute_name = 'tanggal_pembelian' LIMIT 1), '%Y-%m-%d %H:%i:%s')
        )";

        $tahun = "NULLIF(CAST(COALESCE(
                    (SELECT NULLIF(aa.attribute_value, '') FROM asset_attributes aa WHERE aa.aset_id = {$asetTable}.id AND aa.attribute_name = 'tahun_pembelian' LIMIT 1),
                    (SELECT NULLIF(aa.attribute_value, '') FROM asset_attributes aa WHERE aa.aset_id = {$asetTable}.id AND aa.attribute_name = 'tahun_perolehan' LIMIT 1)
                ) AS UNSIGNED), 0)";
        $bagian[] = "STR_TO_DATE(CONCAT({$tahun}, '-12-31'), '%Y-%m-%d')";

        return 'COALESCE(' . implode(', ', $bagian) . ')';
    }

    /** Ambil tanggal beli sebagai objek Carbon dari kolom atau atribut */
    private function ambilTanggalBeli($asset, array $attrs, ?string $kolom): ?Carbon
    {
        $raw = $kolom ? $asset->{$kolom} : null;
        if (empty($raw)) {
            $raw = $attrs['tanggal_pembelian'] ?? null;
        }
        if (empty($raw) || $raw === '-' || $raw === '—') {
            return null;
        }

        if ($raw instanceof \DateTimeInterface) {
            return Carbon::instance($raw);
        }

        $rawStr = trim((string) $raw);
        $formats = ['Y-m-d', 'd/m/Y', 'Y-m-d H:i:s', 'd-m-Y'];
        foreach ($formats as $fmt) {
            try {
                return Carbon::createFromFormat($fmt, $rawStr)->startOfDay();
            } catch (\Throwable $e) {}
        }

        try {
            return Carbon::parse($rawStr)->startOfDay();
        } catch (\Throwable $e) {
            return null;
        }
    }

    /** 
     * Hitung usia aset 
     */
    private function hitungUsia(?Carbon $tgl, $tahunSaja = null): ?array
    {
        $tahunSajaInt = (is_numeric($tahunSaja) && (int) $tahunSaja > 1900) ? (int) $tahunSaja : null;
        $hariIni = now()->startOfDay();

        if ($tgl) {
            $tgl = $tgl->copy()->startOfDay();
            if ($tgl->gt($hariIni)) {
                return [
                    'tepat' => true,
                    'valid' => false,
                    'tahun' => null,
                    'bulan' => null,
                    'hari'  => null,
                    'label' => 'Tanggal di masa depan',
                ];
            }
            $d = $tgl->diff($hariIni);
            $potong = [];
            if ($d->y > 0) { $potong[] = $d->y . ' thn'; }
            if ($d->m > 0) { $potong[] = $d->m . ' bln'; }
            if ($d->y === 0) { $potong[] = $d->d . ' hr'; }

            return [
                'tepat' => true,
                'valid' => true,
                'tahun' => $d->y,
                'bulan' => $d->m,
                'hari'  => $d->d,
                'label' => implode(' ', $potong) ?: '0 hr',
            ];
        }

        if ($tahunSajaInt && $tahunSajaInt <= (int) date('Y')) {
            $selisihTahun = (int) date('Y') - $tahunSajaInt;
            return [
                'tepat' => false,
                'valid' => true,
                'tahun' => $selisihTahun,
                'bulan' => 0,
                'hari'  => 0,
                'label' => $selisihTahun > 0 ? "± {$selisihTahun} thn" : '< 1 thn',
            ];
        }

        return null;
    }

    private function mapSpekLabel(string $rawKey): string
    {
        if (Schema::hasTable('master_spec_fields')) {
            $fromMaster = DB::table('master_spec_fields')
                ->where('field_key', $rawKey)
                ->value('label');
            if ($fromMaster) return $fromMaster;
        }

        $labels = [
            'departemen'          => 'Divisi',
            'divisi'              => 'Divisi',
            'sub_departemen'      => 'Departemen',
            'sub_dept'            => 'Departemen',
            'spec_processor'      => 'Tipe Processor',
            'processor'           => 'Tipe Processor',
            'spec_ram'            => 'Kapasitas RAM',
            'ram'                 => 'Kapasitas RAM',
            'spec_storage'        => 'Kapasitas Penyimpanan',
            'storage'             => 'Kapasitas Penyimpanan',
            'spec_vga'            => 'Model Kartu Grafis / VGA',
            'vga'                 => 'Model Kartu Grafis / VGA',
            'spec_ukuran_layar'   => 'Ukuran Layar',
            'spec_sistem_operasi' => 'Sistem Operasi',
            'os'                  => 'Sistem Operasi',
            'spec_psu'            => 'Kapasitas Power Supply (PSU)',
            'spec_resolusi'       => 'Resolusi Layar',
            'spec_refresh_rate'   => 'Refresh Rate Layar',
            'spec_jenis_panel'    => 'Jenis Panel Layar',
            'spec_port'           => 'Ketersediaan Port Input',
            'serial_number'       => 'Serial Number',
            'ip_address'          => 'IP Address',
            'mac_address'         => 'Mac Address',
            'jumlah_port_lan'     => 'Jumlah Port LAN (Ethernet)',
            'jumlah_port_sfp'     => 'Jumlah Port SFP / SFP+',
            'versi_routeros'      => 'Versi RouterOS',
            'jenis_printer'       => 'Jenis Printer',
            'warna_monokrom'      => 'Warna Cetak Output',
            'konektivitas'        => 'Konektivitas Interface',
            'jumlah_port'         => 'Jumlah Port Switch',
            'kecepatan_port'      => 'Kecepatan Transfer Port',
            'managed_unmanaged'   => 'Jenis Management Switch',
            'poe'                 => 'Dukungan Fitur PoE',
            'kapasitas_daya'      => 'Kapasitas Daya (UPS)',
            'baterai'             => 'Baterai (UPS)',
            'jenis'               => 'Kategori Perangkat',
            'brand'               => 'Brand',
            'tipe'                => 'Tipe / Model',
            'tahun_pembelian'     => 'Tahun Perolehan',
            'tanggal_pembelian'   => 'Tanggal Pembelian',
            'kondisi'             => 'Kondisi Fisik',
            'legacy_id'           => 'Legacy ID',
        ];

        return $labels[$rawKey] ?? ucwords(str_replace('_', ' ', preg_replace('/^spec_/', '', $rawKey)));
    }

    public function index(Request $request)
    {
        $perPageOptions = [10, 25, 50, 100];
        $perPage = (int) $request->input('per_page', 25);
        if (!in_array($perPage, $perPageOptions, true)) {
            $perPage = 25;
        }

        $query     = Aset::with(['ptPemilik', 'dokumentasi']);
        $asetTable = $query->getModel()->getTable();
        $sqlTgl    = $this->sqlTanggalBeli($asetTable);
        $kolomTgl  = $this->kolomTanggalBeli($asetTable);

        // 1. FILTER KHUSUS: PERMOHONAN ROLLBACK PENDING DARI OFFICER
        if ($request->input('filter_status') === 'pending_rollback') {
            $query->whereIn('id', function($sub) {
                $sub->select('aset_id')->from('aset_disposisi')->where('status_approval', 'pending');
            });
        } elseif ($request->filled('filter_status')) {
            $query->where('status', trim($request->filter_status));
        }

        // 2. PENCARIAN GLOBAL
        if ($request->filled('search')) {
            $rawSearch = trim($request->search);
            $search    = '%' . $rawSearch . '%';

            $query->where(function ($q) use ($search, $rawSearch, $sqlTgl) {
                $q->where('no_aset', 'like', $search)
                  ->orWhere('no_sap', 'like', $search)
                  ->orWhere('rfid_code', 'like', $search)
                  ->orWhere('hostname', 'like', $search)
                  ->orWhere('nomor_garansi', 'like', $search)
                  ->orWhere('nomor_dokumen', 'like', $search)
                  ->orWhere('status', 'like', $search);

                $q->orWhereHas('ptPemilik', function ($qp) use ($search) {
                    $qp->where('nama_pt', 'like', $search)
                       ->orWhere('kode_pt', 'like', $search);
                });

                $q->orWhereHas('attributes', function ($qa) use ($search) {
                    $qa->where('attribute_value', 'like', $search);
                });

                if (Schema::hasTable('perpindahan_aset')) {
                    $q->orWhereIn('id', function ($sub) use ($search) {
                        $sub->select('perpindahan_aset.aset_id')
                            ->from('perpindahan_aset')
                            ->leftJoin('master_departemen', 'perpindahan_aset.master_departemen_id', '=', 'master_departemen.id')
                            ->leftJoin('master_lokasi', 'perpindahan_aset.master_lokasi_id', '=', 'master_lokasi.id');

                        if (Schema::hasTable('master_ruangan')) {
                            $sub->leftJoin('master_ruangan', 'perpindahan_aset.master_ruangan_id', '=', 'master_ruangan.id');
                        }

                        $sub->where(function ($sq) use ($search) {
                            $sq->where('perpindahan_aset.nama_penerima', 'like', $search)
                               ->orWhere('perpindahan_aset.departemen', 'like', $search)
                               ->orWhere('perpindahan_aset.sub_departemen', 'like', $search)
                               ->orWhere('perpindahan_aset.lokasi_ruang', 'like', $search)
                               ->orWhere('perpindahan_aset.no_edoc_referensi', 'like', $search)
                               ->orWhere('master_departemen.nama_departemen', 'like', $search)
                               ->orWhere('master_lokasi.nama_lokasi', 'like', $search);

                            if (Schema::hasColumn('perpindahan_aset', 'ruangan')) {
                                $sq->orWhere('perpindahan_aset.ruangan', 'like', $search);
                            }
                            if (Schema::hasTable('master_ruangan')) {
                                $sq->orWhere('master_ruangan.nama_ruangan', 'like', $search);
                            }
                        });
                    });
                }

                if (Schema::hasTable('peminjaman')) {
                    $q->orWhereIn('id', function ($sub) use ($search) {
                        $sub->select('aset_id')
                            ->from('peminjaman')
                            ->where('nama_penerima', 'like', $search)
                            ->orWhere('departemen', 'like', $search)
                            ->orWhere('sub_departemen', 'like', $search)
                            ->orWhere('lokasi_ruang', 'like', $search);
                    });
                }

                if (is_numeric($rawSearch) && strlen($rawSearch) === 4) {
                    $q->orWhereRaw("YEAR({$sqlTgl}) = ?", [(int) $rawSearch]);
                }
                if (preg_match('#^(\d{1,2})[/-](\d{1,2})[/-](\d{4})$#', $rawSearch, $mt)) {
                    $q->orWhereRaw("{$sqlTgl} = ?", [sprintf('%04d-%02d-%02d', $mt[3], $mt[2], $mt[1])]);
                } elseif (preg_match('#^\d{4}-\d{2}-\d{2}$#', $rawSearch)) {
                    $q->orWhereRaw("{$sqlTgl} = ?", [$rawSearch]);
                }
            });
        }

        // 3. Filter PT Pemilik
        if ($request->filled('filter_pt')) {
            $query->where('pt_pemilik_id', $request->filter_pt);
        }

        // 4. Filter Divisi
        if ($request->filled('filter_divisi')) {
            $divisi = trim($request->filter_divisi);
            $query->where(function ($q) use ($divisi, $asetTable) {
                if (Schema::hasColumn($asetTable, 'departemen')) {
                    $q->orWhere('departemen', $divisi);
                }
                if (Schema::hasColumn($asetTable, 'divisi')) {
                    $q->orWhere('divisi', $divisi);
                }
                if (Schema::hasTable('perpindahan_aset')) {
                    $q->orWhereIn('id', function ($sub) use ($divisi) {
                        $sub->select('perpindahan_aset.aset_id')
                            ->from('perpindahan_aset')
                            ->leftJoin('master_departemen', 'perpindahan_aset.master_departemen_id', '=', 'master_departemen.id')
                            ->where(function ($subQ) use ($divisi) {
                                $subQ->where('perpindahan_aset.departemen', $divisi)
                                     ->orWhere('master_departemen.nama_departemen', $divisi);
                            });
                    });
                }
                $q->orWhereHas('attributes', function ($qa) use ($divisi) {
                    $qa->whereIn('attribute_name', ['departemen', 'dept', 'divisi'])
                       ->where('attribute_value', $divisi);
                });
            });
        }

        // 5. Filter Departemen
        if ($request->filled('filter_departemen')) {
            $departemen = trim($request->filter_departemen);
            $query->where(function ($q) use ($departemen, $asetTable) {
                if (Schema::hasColumn($asetTable, 'sub_departemen')) {
                    $q->orWhere('sub_departemen', $departemen);
                }
                if (Schema::hasTable('perpindahan_aset') && Schema::hasColumn('perpindahan_aset', 'sub_departemen')) {
                    $q->orWhereIn('id', function ($sub) use ($departemen) {
                        $sub->select('perpindahan_aset.aset_id')
                            ->from('perpindahan_aset')
                            ->where('sub_departemen', $departemen);
                    });
                }
                $q->orWhereHas('attributes', function ($qa) use ($departemen) {
                    $qa->whereIn('attribute_name', ['sub_departemen', 'sub_dept', 'bagian'])
                       ->where('attribute_value', $departemen);
                });
            });
        }

        // 6. Filter Lokasi Gedung
        if ($request->filled('filter_lokasi')) {
            $lokasi = trim($request->filter_lokasi);
            $query->where(function ($q) use ($lokasi) {
                if (Schema::hasTable('perpindahan_aset')) {
                    $q->orWhereIn('id', function ($sub) use ($lokasi) {
                        $sub->select('perpindahan_aset.aset_id')
                            ->from('perpindahan_aset')
                            ->leftJoin('master_lokasi', 'perpindahan_aset.master_lokasi_id', '=', 'master_lokasi.id')
                            ->where(function ($subQ) use ($lokasi) {
                                $subQ->where('perpindahan_aset.lokasi_ruang', $lokasi)
                                     ->orWhere('master_lokasi.nama_lokasi', $lokasi);
                            });
                    });
                }
                $q->orWhereHas('attributes', function ($qa) use ($lokasi) {
                    $qa->whereIn('attribute_name', ['lokasi', 'lokasi_ruang', 'gedung'])
                       ->where('attribute_value', $lokasi);
                });
            });
        }

        // 7. Filter Ruangan
        if ($request->filled('filter_ruangan')) {
            $ruangan = trim($request->filter_ruangan);
            $query->where(function ($q) use ($ruangan) {
                if (Schema::hasTable('perpindahan_aset')) {
                    $q->orWhereIn('id', function ($sub) use ($ruangan) {
                        $sub->select('perpindahan_aset.aset_id')
                            ->from('perpindahan_aset')
                            ->leftJoin('master_ruangan', 'perpindahan_aset.master_ruangan_id', '=', 'master_ruangan.id')
                            ->where(function ($subQ) use ($ruangan) {
                                if (Schema::hasColumn('perpindahan_aset', 'ruangan')) {
                                    $subQ->where('perpindahan_aset.ruangan', $ruangan);
                                }
                                if (Schema::hasTable('master_ruangan')) {
                                    $subQ->orWhere('master_ruangan.nama_ruangan', $ruangan);
                                }
                            });
                    });
                }
                $q->orWhereHas('attributes', function ($qa) use ($ruangan) {
                    $qa->whereIn('attribute_name', ['ruang', 'ruangan'])
                       ->where('attribute_value', $ruangan);
                });
            });
        }

        // 8. Filter Kategori Perangkat
        if ($request->filled('filter_jenis')) {
            $kat = trim($request->filter_jenis);
            $query->whereHas('attributes', function ($q) use ($kat) {
                $q->whereIn('attribute_name', ['jenis', 'kategori', 'jenis_alat'])
                  ->where('attribute_value', $kat);
            });
        }

        // 9. Filter Usia
        $usiaFilter = (string) $request->input('filter_usia', '');
        $mapUsia = [
            'gte_5' => ['<=', 5],  '>=5'  => ['<=', 5],
            'lt_5'  => ['>', 5],   '<5'   => ['>', 5],   '5'  => ['>', 5],
            'gte_3' => ['<=', 3],  '>=3'  => ['<=', 3],
            'lt_3'  => ['>', 3],   '<3'   => ['>', 3],   '3'  => ['>', 3],
            'gte_10' => ['<=', 10], '>=10' => ['<=', 10],
            'lt_10' => ['>', 10],  '<10'  => ['>', 10],  '10' => ['>', 10],
            'lt_1'  => ['>', 1],   '<1'   => ['>', 1],   '1'  => ['>', 1],
        ];
        if (isset($mapUsia[$usiaFilter])) {
            [$operator, $batasTahun] = $mapUsia[$usiaFilter];
            $query->whereRaw("({$sqlTgl}) IS NOT NULL AND ({$sqlTgl}) {$operator} DATE_SUB(CURDATE(), INTERVAL " . (int) $batasTahun . " YEAR)");
        }

        // 10. Sorting
        $sortBy  = (string) $request->input('sort_by', 'tahun');
        $sortDir = strtolower((string) $request->input('sort_dir', 'desc')) === 'asc' ? 'asc' : 'desc';

        if ($sortBy === 'tahun') {
            $query->orderByRaw("({$sqlTgl}) IS NULL ASC")
                  ->orderByRaw("({$sqlTgl}) {$sortDir}");
        } else {
            $query->orderBy("{$asetTable}.id", $sortDir);
        }

        // 11. Pagination
        $assets = $query->paginate($perPage)->withQueryString();
        $assetIds = $assets->pluck('id')->toArray();

        $assetAttributesMap = [];
        if (!empty($assetIds)) {
            $assetAttributesMap = DB::table('asset_attributes')
                ->whereIn('aset_id', $assetIds)
                ->get()
                ->groupBy('aset_id')
                ->map(fn ($items) => $items->pluck('attribute_value', 'attribute_name')->toArray())
                ->toArray();
        }

        // ── PEMETAAN USIA ASET DENGAN PARSER TANGGAL & TAHUN YANG KEBAL ERROR ──
        $assets->getCollection()->each(function ($asset) use ($assetAttributesMap, $kolomTgl) {
            $attrs = $assetAttributesMap[$asset->id] ?? [];
            
            $tahunRaw  = $attrs['tahun_pembelian'] ?? ($attrs['tahun_perolehan'] ?? ($asset->tahun_pembelian ?? null));
            $tahunAttr = (is_numeric($tahunRaw) && (int) $tahunRaw > 1900) ? (int) $tahunRaw : null;

            $tgl = $this->ambilTanggalBeli($asset, $attrs, $kolomTgl);

            $asset->tgl_beli        = $tgl;
            $asset->tahun_perolehan = $tgl ? $tgl->year : $tahunAttr;
            $asset->usia            = $this->hitungUsia($tgl, $tahunAttr);
            $asset->usia_tahun      = $asset->usia['tahun'] ?? null;
        });

        // 12. Metadata Riwayat Tambahan
        $latestPeminjaman = collect();
        if (Schema::hasTable('peminjaman') && !empty($assetIds)) {
            $latestPeminjaman = DB::table('peminjaman')
                ->leftJoin('master_lending_units', 'peminjaman.lending_unit_id', '=', 'master_lending_units.id')
                ->whereIn('peminjaman.aset_id', $assetIds)
                ->select('peminjaman.*', 'master_lending_units.hostname as lending_hostname', 'master_lending_units.status as lending_status')
                ->orderByDesc('peminjaman.id')
                ->get()->unique('aset_id')->keyBy('aset_id');
        }

        // ── SINKRONISASI DISTRIBUSI TERAKHIR: UTAMAKAN YANG BELUM DIRESET ──
        $latestDistribusi = collect();
        if (Schema::hasTable('perpindahan_aset') && !empty($assetIds)) {
            $hasMasterRuangan = Schema::hasColumn('perpindahan_aset', 'master_ruangan_id') && Schema::hasTable('master_ruangan');
            $hasRuanganCol    = Schema::hasColumn('perpindahan_aset', 'ruangan');
            $hasResetCol      = Schema::hasColumn('perpindahan_aset', 'direset_at');

            $distQuery = DB::table('perpindahan_aset')
                ->leftJoin('master_lokasi', 'perpindahan_aset.master_lokasi_id', '=', 'master_lokasi.id')
                ->leftJoin('master_departemen', 'perpindahan_aset.master_departemen_id', '=', 'master_departemen.id');

            if ($hasMasterRuangan) {
                $distQuery->leftJoin('master_ruangan', 'perpindahan_aset.master_ruangan_id', '=', 'master_ruangan.id');
            }

            $selectDist = [
                'perpindahan_aset.*',
                DB::raw('COALESCE(master_lokasi.nama_lokasi, perpindahan_aset.lokasi_ruang) as nama_lokasi_terbaru'),
                DB::raw('COALESCE(master_departemen.nama_departemen, perpindahan_aset.departemen) as nama_dept_terbaru'),
            ];

            if ($hasMasterRuangan && $hasRuanganCol) {
                $selectDist[] = DB::raw('COALESCE(master_ruangan.nama_ruangan, perpindahan_aset.ruangan) as nama_ruangan_terbaru');
            } elseif ($hasMasterRuangan) {
                $selectDist[] = DB::raw('master_ruangan.nama_ruangan as nama_ruangan_terbaru');
            } elseif ($hasRuanganCol) {
                $selectDist[] = DB::raw('perpindahan_aset.ruangan as nama_ruangan_terbaru');
            } else {
                $selectDist[] = DB::raw('NULL as nama_ruangan_terbaru');
            }

            $allDistRecords = $distQuery->whereIn('perpindahan_aset.aset_id', $assetIds)
                ->select($selectDist)
                ->orderByDesc('perpindahan_aset.id')
                ->get();

            $latestDistribusi = $allDistRecords->groupBy('aset_id')->map(function ($items) use ($hasResetCol) {
                if ($hasResetCol) {
                    $active = $items->firstWhere('direset_at', null);
                    if ($active) return $active;
                }
                return $items->first();
            });
        }

        $latestPenarikan = collect();
        if (Schema::hasTable('pindah_aset') && !empty($assetIds)) {
            $latestPenarikan = DB::table('pindah_aset')
                ->whereIn('aset_id', $assetIds)
                ->orderByDesc('id')
                ->get()->unique('aset_id')->keyBy('aset_id');
        }

        // ── AMBIL RIWAYAT PREVENTIF (SERTALAHKAN STATUS BATAL / AKTIF) ──
        $latestPreventif = collect();
        if (Schema::hasTable('preventif_records') && !empty($assetIds)) {
            $prevQuery = DB::table('preventif_records')
                ->whereIn('aset_id', $assetIds);

            if (Schema::hasColumn('preventif_records', 'status')) {
                $prevQuery->where('status', '!=', 'dibatalkan');
            }

            $latestPreventif = $prevQuery->orderByDesc('id')
                ->get()->unique('aset_id')->keyBy('aset_id');
        }

        // 13. PEMETAAN DIVISI -> DEPARTEMEN
        $ptPemilikList         = MasterPtPemilik::where('is_active', true)->orderBy('nama_pt')->get();
        $masterSpekPerKategori = $this->getMasterSpekPerKategori();

        $pasanganDivisiDept = [];
        if (Schema::hasTable('perpindahan_aset')) {
            $rawPasangan = DB::table('perpindahan_aset')
                ->leftJoin('master_departemen', 'perpindahan_aset.master_departemen_id', '=', 'master_departemen.id')
                ->select(
                    DB::raw("COALESCE(master_departemen.nama_departemen, perpindahan_aset.departemen) as div_name"),
                    'perpindahan_aset.sub_departemen as dept_name'
                )
                ->whereNotNull('perpindahan_aset.departemen')
                ->whereNotIn('perpindahan_aset.departemen', ['', '—', '-'])
                ->distinct()
                ->get();

            foreach ($rawPasangan as $row) {
                $div = trim($row->div_name);
                $dept = trim((string)$row->dept_name);
                if (!isset($pasanganDivisiDept[$div])) {
                    $pasanganDivisiDept[$div] = [];
                }
                if ($dept !== '' && !in_array($dept, ['', '—', '-'], true) && !in_array($dept, $pasanganDivisiDept[$div], true)) {
                    $pasanganDivisiDept[$div][] = $dept;
                }
            }
        }

        if (Schema::hasTable('master_departemen')) {
            $allMasterDept = MasterDepartemen::where('is_active', true)->orderBy('nama_departemen')->pluck('nama_departemen')->toArray();
            foreach ($allMasterDept as $md) {
                if (!isset($pasanganDivisiDept[$md])) {
                    $pasanganDivisiDept[$md] = [];
                }
            }
        }

        $daftarDivisi = array_keys($pasanganDivisiDept);
        sort($daftarDivisi);

        foreach ($pasanganDivisiDept as $k => &$arr) {
            sort($arr);
        }
        unset($arr);

        $selectedDivisi = trim((string)$request->input('filter_divisi'));
        if ($selectedDivisi !== '' && isset($pasanganDivisiDept[$selectedDivisi])) {
            $daftarDepartemenTampil = $pasanganDivisiDept[$selectedDivisi];
        } else {
            $semuaDeptUnik = [];
            foreach ($pasanganDivisiDept as $subDepts) {
                $semuaDeptUnik = array_merge($semuaDeptUnik, $subDepts);
            }
            $daftarDepartemenTampil = array_values(array_unique($semuaDeptUnik));
            sort($daftarDepartemenTampil);
        }

        // 14. Master Lokasi & Ruangan Tambahan
        $masterLokasiList = MasterLokasi::where('is_active', true)->orderBy('nama_lokasi')->get();
        $masterRuanganList = Schema::hasTable('master_ruangan') 
            ? MasterRuangan::where('is_active', true)->orderBy('nama_ruangan')->get() 
            : collect();

        // 15. Master Brand & Kategori
        $brandList   = MasterBrand::where('is_active', true)->orderBy('nama_brand')->get(['id', 'nama_brand', 'kode_brand']);
        $brandMaster = $brandList->pluck('nama_brand')->toArray();
        $brandLama   = DB::table('asset_attributes')->where('attribute_name', 'brand')->distinct()->pluck('attribute_value')->filter()->toArray();
        $saranBrand  = array_values(array_unique(array_merge($brandMaster, $brandLama)));
        sort($saranBrand);

        $saranTipe = DB::table('asset_attributes')->where('attribute_name', 'tipe')
            ->distinct()->pluck('attribute_value')->filter()->values()->toArray();

        $qrPoolList = [];
        if (Schema::hasTable('qr_pool')) {
            $qrPoolList = DB::table('qr_pool')
                ->where('status', 'kosong')
                ->orderBy('kode_qr')
                ->get(['id', 'kode_qr']);
        }

        $kategoriMaster = MasterAssetCategory::where('is_active', true)->pluck('kode')->toArray();
        $kategoriEav    = DB::table('asset_attributes')
            ->whereIn('attribute_name', ['jenis', 'kategori', 'jenis_alat'])
            ->distinct()
            ->pluck('attribute_value')
            ->filter()
            ->toArray();

        $semuaKategori = array_values(array_unique(array_merge($kategoriMaster, $kategoriEav)));
        sort($semuaKategori);

        $kategoriEdit = $kategoriMaster;
        sort($kategoriEdit);

        // 16. Counter Pending Rollback untuk Navigasi Tab
        $totalPendingRollback = 0;
        if (Schema::hasTable('aset_disposisi')) {
            $totalPendingRollback = DB::table('aset_disposisi')
                ->where('status_approval', 'pending')
                ->count();
        }

        return view('inventory_aset.index', compact(
            'assets',
            'assetAttributesMap',
            'latestPeminjaman',
            'latestDistribusi',
            'latestPenarikan',
            'latestPreventif',
            'semuaKategori',
            'kategoriEdit',
            'ptPemilikList',
            'daftarDivisi',
            'daftarDepartemenTampil',
            'pasanganDivisiDept',
            'masterLokasiList',
            'masterRuanganList',
            'brandList',
            'saranBrand',
            'saranTipe',
            'qrPoolList',
            'masterSpekPerKategori',
            'perPageOptions',
            'perPage',
            'sortBy',
            'sortDir',
            'totalPendingRollback'
        ));
    }

    /**
     * ── EXPORT SELURUH DATA INVENTORY ASET KE EXCEL / CSV ──
     */
    public function exportExcel(Request $request)
    {
        $fileName = 'Data_Inventory_Aset_' . date('Ymd_His') . '.xlsx';
        return Excel::download(new InventoryAsetExport($request), $fileName);
    }

    public function update(Request $request, $id)
    {
        $user = Auth::user();
        $userRole = strtolower($user->role ?? '');

        if (!in_array($userRole, ['officer', 'admin', 'supervisor'], true)) {
            return redirect()->back()->with('toast_error', '⛔ Hak akses ditolak! Hanya Officer, Admin, dan Supervisor yang dapat mengedit data aset.');
        }

        $asset = Aset::findOrFail($id);

        $request->validate([
            'no_aset' => [
                'required', 'string', 'max:100',
                Rule::unique('aset', 'no_aset')->ignore($asset->id),
            ],
            'no_sap' => [
                'required', 'string', 'max:100',
                Rule::unique('aset', 'no_sap')->ignore($asset->id),
            ],
            'hostname' => [
                'nullable', 'string', 'max:100',
                Rule::unique('aset', 'hostname')->ignore($asset->id),
            ],
            'nomor_garansi'  => 'nullable|string|max:100',
            'nomor_dokumen'  => 'nullable|string|max:100',
            'pt_pemilik_id'  => 'required|exists:master_pt_pemilik,id',
            'jenis'          => 'required|string|max:100',
            'brand'          => 'required|string|max:100',
            'tipe'           => 'required|string|max:150',
            'status_kondisi' => 'nullable|in:aman,dengan_catatan',
            'keterangan_dokumentasi' => 'required_if:status_kondisi,dengan_catatan|nullable|string|max:1000',
            'tanggal_pembelian' => 'nullable|date|before_or_equal:today',
        ], [
            'tanggal_pembelian.date'            => 'Format Tanggal Pembelian tidak valid!',
            'tanggal_pembelian.before_or_equal' => 'Tanggal Pembelian tidak boleh di masa depan!',
            'no_aset.required'       => 'Nomor Accounting (No. Aset) wajib diisi!',
            'no_aset.unique'         => 'Nomor Accounting sudah terdaftar pada aset lain!',
            'no_sap.required'        => 'Nomor SAP wajib diisi!',
            'no_sap.unique'          => 'Nomor SAP sudah terdaftar!',
            'hostname.unique'        => 'Hostname ini sudah dipakai pada aset lain! Hostname tidak boleh kembar.',
            'pt_pemilik_id.required' => 'Perusahaan Pemilik (PT) wajib dipilih!',
            'brand.required'         => 'Brand / Merek perangkat wajib diisi atau dipilih!',
            'jenis.required'         => 'Kategori perangkat wajib dipilih!',
            'status_kondisi.in'                  => 'Status kondisi tidak valid!',
            'keterangan_dokumentasi.required_if' => 'Catatan wajib diisi jika kondisi "Dengan Catatan"!',
        ]);

        $this->validasiDariMaster($request, $asset);

        return DB::transaction(function () use ($request, $asset, $user) {
            $kodeQrFinal = strtoupper(trim((string)$request->input('rfid_code')));

            if ($asset->rfid_code && $asset->rfid_code !== $kodeQrFinal && Schema::hasTable('qr_pool')) {
                DB::table('qr_pool')->where('kode_qr', $asset->rfid_code)
                    ->where('aset_id', $asset->id)
                    ->update(['status' => 'kosong', 'aset_id' => null, 'updated_at' => now()]);

                if (!empty($kodeQrFinal)) {
                    DB::table('qr_pool')->whereRaw('UPPER(TRIM(kode_qr)) = ?', [$kodeQrFinal])
                        ->update(['status' => 'terisi', 'aset_id' => $asset->id, 'updated_at' => now()]);
                }
            }

            $tanggalBeli = $request->filled('tanggal_pembelian')
                ? Carbon::parse($request->tanggal_pembelian)->format('Y-m-d')
                : null;
            $kolomTgl = $this->kolomTanggalBeli($asset->getTable());

            $asset->update([
                'no_aset'       => trim($request->no_aset),
                'no_sap'        => trim($request->no_sap),
                'hostname'      => $request->filled('hostname') ? strtoupper(trim($request->hostname)) : null,
                'nomor_garansi' => $request->filled('nomor_garansi') ? trim($request->nomor_garansi) : null,
                'nomor_dokumen' => $request->filled('nomor_dokumen') ? trim($request->nomor_dokumen) : null,
                'pt_pemilik_id' => $request->pt_pemilik_id,
                'rfid_code'     => !empty($kodeQrFinal) ? $kodeQrFinal : null,
            ]);

            if ($kolomTgl && $tanggalBeli) {
                DB::table($asset->getTable())->where('id', $asset->id)->update([$kolomTgl => $tanggalBeli]);
            }

            $skipKeys = [
                '_token', '_method', 'no_aset', 'no_sap', 'hostname', 'nomor_garansi',
                'nomor_dokumen', 'pt_pemilik_id', 'rfid_code', 'is_siap_distribusi',
                'status_kondisi', 'keterangan_dokumentasi', 'tanggal_pembelian'
            ];

            $kondisiBaru    = $request->input('status_kondisi');
            $catatanKondisi = $request->filled('keterangan_dokumentasi') ? trim($request->keterangan_dokumentasi) : null;

            $baseAttributes = [
                'jenis' => trim($request->jenis),
                'brand' => trim($request->brand),
                'tipe'  => trim($request->tipe),
            ];

            if ($kondisiBaru) {
                $baseAttributes['kondisi'] = $kondisiBaru;
            }

            if ($tanggalBeli) {
                $baseAttributes['tanggal_pembelian'] = $tanggalBeli;
                $baseAttributes['tahun_pembelian']   = (string) Carbon::parse($tanggalBeli)->year;
            } elseif ($request->filled('tahun_pembelian')) {
                $baseAttributes['tahun_pembelian'] = trim($request->tahun_pembelian);
            }

            foreach ($baseAttributes as $k => $v) {
                DB::table('asset_attributes')->updateOrInsert(
                    ['aset_id' => $asset->id, 'attribute_name' => $k],
                    ['attribute_value' => (string) $v, 'updated_at' => now()]
                );
            }

            if ($kondisiBaru) {
                $dokTerakhir = DokumentasiAset::where('aset_id', $asset->id)->latest('id')->first();
                if ($dokTerakhir) {
                    $dokTerakhir->update([
                        'kondisi'    => $kondisiBaru,
                        'keterangan' => $catatanKondisi,
                    ]);
                } else {
                    DokumentasiAset::create([
                        'aset_id'           => $asset->id,
                        'jenis_dokumentasi' => 'input_aset',
                        'kondisi'           => $kondisiBaru,
                        'keterangan'        => $catatanKondisi,
                        'created_by'        => Auth::id(),
                    ]);
                }

                if ($catatanKondisi !== null) {
                    DB::table('asset_attributes')->updateOrInsert(
                        ['aset_id' => $asset->id, 'attribute_name' => 'keterangan'],
                        ['attribute_value' => $catatanKondisi, 'updated_at' => now()]
                    );
                } else {
                    DB::table('asset_attributes')
                        ->where('aset_id', $asset->id)
                        ->where('attribute_name', 'keterangan')
                        ->delete();
                }
            }

            foreach ($request->except(array_merge($skipKeys, array_keys($baseAttributes))) as $specKey => $specVal) {
                if ($specVal === null || $specVal === '' || is_array($specVal)) continue;

                DB::table('asset_attributes')->updateOrInsert(
                    ['aset_id' => $asset->id, 'attribute_name' => $specKey],
                    ['attribute_value' => trim((string)$specVal), 'updated_at' => now()]
                );
            }

            $this->rekamLog(
                $asset->id,
                'edit_aset',
                "Data aset #{$asset->no_aset} (SAP: {$asset->no_sap}) diperbarui lengkap oleh " . ($user->nama ?? $user->name) . " ({$user->role})."
            );

            return redirect()->back()->with('toast_success', "Data aset [#{$asset->no_aset}] beserta spesifikasinya berhasil diperbarui!");
        });
    }

    private function validasiDariMaster(Request $request, Aset $asset): void
    {
        $error = [];
        $lama  = DB::table('asset_attributes')->where('aset_id', $asset->id)->pluck('attribute_value', 'attribute_name')->toArray();
        $sama  = fn($a, $b) => mb_strtolower(trim((string) $a)) === mb_strtolower(trim((string) $b));

        $jenis = trim((string) $request->jenis);
        if (!MasterAssetCategory::where('kode', $jenis)->exists() && !$sama($jenis, $lama['jenis'] ?? '')) {
            $error['jenis'] = 'Kategori harus dipilih dari Master Kategori.';
        }

        $brand = trim((string) $request->brand);
        if (!MasterBrand::whereRaw('LOWER(nama_brand) = ?', [mb_strtolower($brand)])->exists() && !$sama($brand, $lama['brand'] ?? '')) {
            $error['brand'] = 'Brand harus dipilih dari Master Brand.';
        }

        if (Schema::hasTable('master_spec_fields')) {
            $kategori = MasterAssetCategory::where('kode', $jenis)->with('specFields.options')->first();
            foreach (($kategori?->specFields ?? []) as $f) {
                $opsi = $f->options ? $f->options->pluck('value')->all() : [];
                $nilai = $request->input($f->field_key);
                if (empty($opsi) || $nilai === null || $nilai === '' || is_array($nilai)) {
                    continue;
                }
                if (!in_array(trim((string) $nilai), $opsi, true) && !$sama($nilai, $lama[$f->field_key] ?? '')) {
                    $error[$f->field_key] = "{$f->label}: pilih salah satu nilai dari master.";
                }
            }
        }

        if (!empty($error)) {
            throw ValidationException::withMessages($error);
        }
    }

    public function generateHostname(Request $request)
    {
        $prefix = strtoupper(trim($request->input('prefix', 'AST')));

        $lastHostname = Aset::where('hostname', 'like', "{$prefix}-%")
            ->orderByRaw('LENGTH(hostname) DESC')
            ->orderBy('hostname', 'desc')
            ->value('hostname');

        $nextNumber = 1;
        if ($lastHostname) {
            $parts = explode('-', $lastHostname);
            $lastNumber = end($parts);
            if (is_numeric($lastNumber)) {
                $nextNumber = ((int)$lastNumber) + 1;
            }
        }

        $generated = sprintf('%s-%03d', $prefix, $nextNumber);

        return response()->json([
            'success'  => true,
            'hostname' => $generated,
        ]);
    }

    public function show($id)
    {
        $asset = Aset::with(['creator', 'ptPemilik'])->findOrFail($id);

        $rawAttributes = DB::table('asset_attributes')
            ->where('aset_id', $id)
            ->whereNotIn('attribute_name', ['catatan_supervisor'])
            ->get();

        $attrsAsso = $rawAttributes->pluck('attribute_value', 'attribute_name')->toArray();
        $tglBeli   = $this->ambilTanggalBeli($asset, $attrsAsso, $this->kolomTanggalBeli($asset->getTable()));

        $tahunRaw       = $attrsAsso['tahun_pembelian'] ?? ($attrsAsso['tahun_perolehan'] ?? ($asset->tahun_pembelian ?? null));
        $tahunAttr      = (is_numeric($tahunRaw) && (int) $tahunRaw > 1900) ? (int) $tahunRaw : null;
        $usia           = $this->hitungUsia($tglBeli, $tahunAttr);
        $tahunPerolehan = $tglBeli ? $tglBeli->year : $tahunAttr;

        // Ambil data mutasi aktif terbaru
        $distribusiAktif = null;
        if (Schema::hasTable('perpindahan_aset')) {
            $distAktifQuery = DB::table('perpindahan_aset')->where('aset_id', $id);
            if (Schema::hasColumn('perpindahan_aset', 'direset_at')) {
                $distribusiAktif = (clone $distAktifQuery)->whereNull('direset_at')->orderByDesc('id')->first();
            }
            if (!$distribusiAktif) {
                $distribusiAktif = $distAktifQuery->orderByDesc('id')->first();
            }
        }

        $attributes = $rawAttributes->map(function ($attr) use ($distribusiAktif) {
            $nilai = $attr->attribute_value;
            $namaAttr = strtolower(trim($attr->attribute_name));

            if ($namaAttr === 'tanggal_pembelian' && $nilai) {
                try { $nilai = Carbon::parse($nilai)->format('d/m/Y'); } catch (\Throwable $e) {}
            }

            if ($distribusiAktif) {
                if ($namaAttr === 'nama_pengguna' && !empty($distribusiAktif->nama_penerima)) {
                    $nilai = $distribusiAktif->nama_penerima;
                } elseif (in_array($namaAttr, ['departemen', 'divisi']) && !empty($distribusiAktif->departemen)) {
                    $nilai = $distribusiAktif->departemen;
                } elseif (in_array($namaAttr, ['sub_departemen', 'sub_dept']) && !empty($distribusiAktif->sub_departemen)) {
                    $nilai = $distribusiAktif->sub_departemen;
                } elseif ($namaAttr === 'lokasi_ruang' && !empty($distribusiAktif->lokasi_ruang)) {
                    $nilai = $distribusiAktif->lokasi_ruang;
                } elseif ($namaAttr === 'ruangan' && isset($distribusiAktif->ruangan) && !empty($distribusiAktif->ruangan)) {
                    $nilai = $distribusiAktif->ruangan;
                }
            }

            return (object)[
                'attribute_name'  => $attr->attribute_name,
                'attribute_value' => $nilai,
                'attribute_label' => $this->mapSpekLabel($attr->attribute_name),
            ];
        });

        $fotos = DB::table('dokumentasi_aset')
            ->where('aset_id', $id)
            ->get(['url_foto', 'kondisi', 'keterangan', 'created_at', 'jenis_dokumentasi'])
            ->map(function ($item) {
                $item->kondisi_label = ($this->normalisasiKondisi($item->kondisi) === 'aman') ? 'Aman' : 'Dengan Catatan';
                return $item;
            });

        $riwayatPeminjaman = collect();
        if (Schema::hasTable('peminjaman')) {
            $riwayatPeminjaman = DB::table('peminjaman')
                ->leftJoin('assignments', 'peminjaman.assignment_id', '=', 'assignments.id')
                ->leftJoin('master_lending_units', 'peminjaman.lending_unit_id', '=', 'master_lending_units.id')
                ->where('peminjaman.aset_id', $id)
                ->select(
                    'peminjaman.*',
                    'assignments.status as status_assignment',
                    'assignments.deskripsi as deskripsi_tugas',
                    'assignments.completed_at as tanggal_selesai_tugas',
                    'master_lending_units.hostname as lending_hostname'
                )
                ->orderByDesc('peminjaman.id')
                ->get();
        }

        $riwayatDistribusi = collect();
        if (Schema::hasTable('perpindahan_aset')) {
            $hasMasterRuangan = Schema::hasColumn('perpindahan_aset', 'master_ruangan_id') && Schema::hasTable('master_ruangan');
            $hasRuanganCol    = Schema::hasColumn('perpindahan_aset', 'ruangan');

            $distQuery = DB::table('perpindahan_aset')
                ->leftJoin('users as kurir', 'perpindahan_aset.kurir_id', '=', 'kurir.id')
                ->leftJoin('assignments', 'perpindahan_aset.assignment_id', '=', 'assignments.id')
                ->leftJoin('master_lokasi', 'perpindahan_aset.master_lokasi_id', '=', 'master_lokasi.id')
                ->leftJoin('master_departemen', 'perpindahan_aset.master_departemen_id', '=', 'master_departemen.id');

            if ($hasMasterRuangan) {
                $distQuery->leftJoin('master_ruangan', 'perpindahan_aset.master_ruangan_id', '=', 'master_ruangan.id');
            }

            $selectDist = [
                'perpindahan_aset.*',
                'kurir.nama as nama_kurir',
                'assignments.status as status_tugas',
                DB::raw('COALESCE(master_lokasi.nama_lokasi, perpindahan_aset.lokasi_ruang) as nama_lokasi_terbaru'),
                DB::raw('COALESCE(master_departemen.nama_departemen, perpindahan_aset.departemen) as nama_dept_terbaru'),
            ];

            if ($hasMasterRuangan && $hasRuanganCol) {
                $selectDist[] = DB::raw('COALESCE(master_ruangan.nama_ruangan, perpindahan_aset.ruangan) as nama_ruangan_terbaru');
            } elseif ($hasMasterRuangan) {
                $selectDist[] = DB::raw('master_ruangan.nama_ruangan as nama_ruangan_terbaru');
            } elseif ($hasRuanganCol) {
                $selectDist[] = DB::raw('perpindahan_aset.ruangan as nama_ruangan_terbaru');
            } else {
                $selectDist[] = DB::raw('NULL as nama_ruangan_terbaru');
            }

            $riwayatDistribusi = $distQuery->where('perpindahan_aset.aset_id', $id)
                ->select($selectDist)
                ->orderByDesc('perpindahan_aset.id')
                ->get();
        }

        $riwayatPenarikan = collect();
        if (Schema::hasTable('pindah_aset')) {
            $riwayatPenarikan = DB::table('pindah_aset')
                ->leftJoin('users as spv', 'pindah_aset.supervisor_id', '=', 'spv.id')
                ->where('pindah_aset.aset_id', $id)
                ->select('pindah_aset.*', 'spv.nama as nama_spv')
                ->orderByDesc('pindah_aset.id')
                ->get();

            $pindahIds = $riwayatPenarikan->pluck('id')->toArray();
            $dokPindah = DB::table('dokumentasi_aset')
                ->whereIn('perpindahan_id', $pindahIds)
                ->where('jenis_dokumentasi', 'perpindahan')
                ->get()
                ->keyBy('perpindahan_id');

            foreach ($riwayatPenarikan as $rp) {
                $dokItem = $dokPindah->get($rp->id);
                $rawKond = $dokItem->kondisi ?? ($rp->kondisi_akhir ?? 'aman');
                $rp->kondisi_label = ($this->normalisasiKondisi($rawKond) === 'aman') ? 'Aman' : 'Dengan Catatan';
                $rp->catatan_kondisi = $dokItem->keterangan ?? $rp->keterangan_lapangan;
            }
        }

        // ── AMBIL RIWAYAT PREVENTIF DENGAN INFORMASI STATUS PEMBATALAN ──
        $riwayatPreventif = collect();
        if (Schema::hasTable('preventif_records')) {
            $riwayatPreventif = DB::table('preventif_records')
                ->where('aset_id', $id)
                ->orderByDesc('tanggal_pelaksanaan')
                ->get();

            $recordIds = $riwayatPreventif->pluck('id')->toArray();
            $preventifItems = DB::table('preventif_record_items')
                ->whereIn('preventif_record_id', $recordIds)
                ->get()
                ->groupBy('preventif_record_id');

            foreach ($riwayatPreventif as $pr) {
                $pr->items = $preventifItems->get($pr->id, collect())->groupBy('task');
                $pr->status = $pr->status ?? 'selesai';
            }
        }

        $riwayatServis = collect();
        if (Schema::hasTable('servis_requests')) {
            $riwayatServis = DB::table('servis_requests')
                ->leftJoin('assignments', 'servis_requests.assignment_id', '=', 'assignments.id')
                ->leftJoin('users as teknisi', 'assignments.assigned_to', '=', 'teknisi.id')
                ->where('servis_requests.aset_id', $id)
                ->select(
                    'servis_requests.*',
                    'teknisi.nama as nama_teknisi'
                )
                ->orderByDesc('servis_requests.id')
                ->get();
        }

        $auditLogs = DB::table('assignment_revision_logs')
            ->leftJoin('users', 'assignment_revision_logs.actor_id', '=', 'users.id')
            ->where('assignment_revision_logs.aset_id', $id)
            ->select('assignment_revision_logs.*', 'users.nama as nama_aktor')
            ->orderByDesc('assignment_revision_logs.created_at')
            ->get();

        // ── KUNCI: AMBIL STATUS MURNI SEBELUM ASET DITANDAI TERJUAL / LIQUIDATED ──
        $statusSebelumDisposisi = $this->resolveStatusSebelumDisposisi((int) $id);

        // Ambil pending rollback jika ada
        $pendingRollback = null;
        if (Schema::hasTable('aset_disposisi')) {
            $pendingRollback = DB::table('aset_disposisi')
                ->leftJoin('users', 'aset_disposisi.requested_by', '=', 'users.id')
                ->where('aset_disposisi.aset_id', $id)
                ->where('aset_disposisi.status_approval', 'pending')
                ->select('aset_disposisi.*', 'users.nama as nama_pemohon')
                ->latest('aset_disposisi.id')
                ->first();
        }

        return view('inventory_aset.show', compact(
            'asset',
            'attributes',
            'tglBeli',
            'usia',
            'tahunPerolehan',
            'fotos',
            'riwayatPeminjaman',
            'riwayatDistribusi',
            'riwayatPenarikan',
            'riwayatPreventif',
            'riwayatServis',
            'auditLogs',
            'pendingRollback',
            'statusSebelumDisposisi'
        ));
    }

    public function tandaiLiquidated($id)
    {
        return $this->eksekusiDisposisiLangsung($id, 'liquidated');
    }

    public function tandaiTerjual($id)
    {
        return $this->eksekusiDisposisiLangsung($id, 'dijual');
    }

    private function eksekusiDisposisiLangsung(int $id, string $targetPilihan)
    {
        $user = Auth::user();
        $userRole = strtolower($user->role ?? '');

        if (!in_array($userRole, ['officer', 'supervisor', 'admin'], true)) {
            return redirect()->back()->with('toast_error', ' Akses ditolak! Anda tidak memiliki wewenang menandai unit ini.');
        }

        $labelTarget = ($targetPilihan === 'liquidated') ? 'Liquidated' : 'Terjual';

        return DB::transaction(function () use ($id, $targetPilihan, $labelTarget, $user, $userRole) {
            $asset = Aset::lockForUpdate()->findOrFail($id);

            if (in_array(strtolower($asset->status ?? ''), ['dijual', 'liquidated'], true)) {
                return redirect()->back()->with('toast_error', " Unit [#{$asset->no_aset}] sudah berstatus final ({$asset->status}) dan tidak dapat diubah kembali.");
            }

            $statusProses = ['draft', 'menunggu_approval', 'ditugaskan', 'menunggu_verifikasi'];
            if (in_array(strtolower($asset->status ?? ''), $statusProses, true)) {
                return redirect()->back()->with('toast_error', " Unit [#{$asset->no_aset}] masih dalam proses registrasi/verifikasi ({$asset->status}).");
            }

            if (Schema::hasTable('master_lending_units')) {
                $inLending = DB::table('master_lending_units')
                    ->where('aset_id', $id)
                    ->where('status', '!=', 'nonaktif')
                    ->exists();

                if ($inLending) {
                    return redirect()->back()->with('toast_error', " Unit [#{$asset->no_aset}] sedang terdaftar aktif di Lending Pool. Lepas unit terlebih dahulu.");
                }
            }

            if (Schema::hasTable('assignments')) {
                $hasActiveTask = Assignment::where('aset_id', $id)
                    ->whereIn('status', [
                        'dipinjamkan', 
                        'ditugaskan', 
                        'menunggu_approval', 
                        'menunggu_verifikasi', 
                        'dalam_distribusi'
                    ])
                    ->exists();

                if ($hasActiveTask) {
                    return redirect()->back()->with('toast_error', " Unit [#{$asset->no_aset}] memiliki penugasan atau distribusi yang sedang berjalan.");
                }
            }

            // KUNCI: Rekam status operasional tepat sebelum ditandai Terjual / Liquidated
            $statusSebelum = $asset->status ?: 'ready';
            $namaPelaku    = $user->nama ?? $user->name ?? 'User';
            $actorWithRole = "{$namaPelaku} ({$userRole})";

            $asset->update([
                'status'             => $targetPilihan,
                'disposisi'          => $targetPilihan,
                'is_siap_distribusi' => 0,
            ]);

            if (Schema::hasTable('aset_disposisi')) {
                DB::table('aset_disposisi')->insert([
                    'aset_id'           => $asset->id,
                    'pindah_aset_id'    => null,
                    'disposisi_sebelum' => $statusSebelum,
                    'disposisi_sesudah' => $targetPilihan,
                    'status_approval'   => 'none',
                    'tanggal_jual'      => null,
                    'pembeli'           => null,
                    'nilai_jual'        => null,
                    'jenis_pelepasan'   => null,
                    'komponen_diambil'  => null,
                    'alasan'            => null,
                    'catatan'           => 'Diubah dari Inventory',
                    'actor_id'          => $user->id,
                    'actor_nama'        => $actorWithRole,
                    'created_at'        => now(),
                    'updated_at'        => now(),
                ]);
            }

            if (Schema::hasTable('perpindahan_aset')) {
                $resetData = [];
                if (Schema::hasColumn('perpindahan_aset', 'direset_at')) {
                    $resetData['direset_at'] = now();
                }
                if (Schema::hasColumn('perpindahan_aset', 'direset_oleh')) {
                    $resetData['direset_oleh'] = $actorWithRole;
                }
                if (Schema::hasColumn('perpindahan_aset', 'keterangan_reset')) {
                    $resetData['keterangan_reset'] = "Unit ditandai {$labelTarget} dari Inventory Aset.";
                }

                if (!empty($resetData)) {
                    DB::table('perpindahan_aset')
                        ->where('aset_id', $asset->id)
                        ->whereNull('direset_at')
                        ->update($resetData);
                }
            }

            $this->rekamLog(
                $asset->id,
                'disposisi_inventory_final',
                "Unit ditandai sebagai {$labelTarget} permanen dari Inventory Aset oleh {$actorWithRole}. Status final: {$targetPilihan}."
            );

            return redirect()->back()->with(
                'toast_success', 
                "Unit [#{$asset->no_aset}] telah berhasil ditandai sebagai {$labelTarget}."
            );
        });
    }

    /**
     * Memproses Rollback MURNI HANYA ke status sebelum aset ditandai Terjual / Liquidated
     */
    public function prosesRollback(Request $request, int $id)
    {
        $user = Auth::user();
        $userRole = strtolower($user->role ?? '');

        if (!in_array($userRole, ['officer', 'supervisor', 'admin'], true)) {
            return redirect()->back()->with('toast_error', ' Akses ditolak! Anda tidak memiliki wewenang memproses rollback.');
        }

        $request->validate([
            'alasan_rollback' => 'required|string|max:500',
        ], [
            'alasan_rollback.required' => 'Alasan pembatalan (rollback) wajib diisi.',
        ]);

        return DB::transaction(function () use ($request, $id, $user, $userRole) {
            $asset = Aset::lockForUpdate()->findOrFail($id);

            $statusLama    = strtolower((string)$asset->status);
            $disposisiLama = strtolower((string)$asset->disposisi);

            if (!in_array($statusLama, ['dijual', 'liquidated'], true) && !in_array($disposisiLama, ['dijual', 'liquidated'], true)) {
                return redirect()->back()->with('toast_error', " Unit [#{$asset->no_aset}] tidak dalam status Terjual atau Liquidated.");
            }

            $targetStatus    = $this->resolveStatusSebelumDisposisi((int) $id);
            $labelStatusLama = ($statusLama === 'liquidated' || $disposisiLama === 'liquidated') ? 'Liquidated' : 'Terjual';
            $alasan          = trim($request->alasan_rollback);
            $namaPelaku      = $user->nama ?? $user->name ?? 'User';
            $actorWithRole   = "{$namaPelaku} ({$userRole})";

            // ════════════════════════════════════════════════════════
            // JIKA OFFICER: AJUKAN PERMOHONAN KE STATUS SEBELUMNYA
            // ════════════════════════════════════════════════════════
            if ($userRole === 'officer') {
                if (Schema::hasTable('aset_disposisi')) {
                    DB::table('aset_disposisi')->insert([
                        'aset_id'           => $asset->id,
                        'pindah_aset_id'    => null,
                        'disposisi_sebelum' => $statusLama,
                        'disposisi_sesudah' => $disposisiLama ?: $statusLama,
                        'status_approval'   => 'pending',
                        'requested_by'      => $user->id,
                        'target_status'     => $targetStatus,
                        'alasan'            => $alasan,
                        'catatan'           => "Pengajuan Rollback dari {$labelStatusLama} kembali ke status sebelumnya (" . strtoupper($targetStatus) . ") oleh Officer",
                        'actor_id'          => $user->id,
                        'actor_nama'        => $actorWithRole,
                        'created_at'        => now(),
                        'updated_at'        => now(),
                    ]);
                }

                $this->rekamLog(
                    $asset->id,
                    'request_rollback_disposisi',
                    "Officer {$namaPelaku} mengajukan permohonan rollback status {$labelStatusLama} kembali ke status sebelumnya: " . strtoupper($targetStatus) . ". Menunggu persetujuan Admin/Supervisor. Alasan: {$alasan}"
                );

                $this->rekamActivityLogAset(
                    'created',
                    "Pengajuan permohonan rollback aset [#{$asset->no_aset}] dari {$labelStatusLama} ke status sebelumnya (" . strtoupper($targetStatus) . ") oleh Officer {$namaPelaku}",
                    $asset->id,
                    [
                        'attributes' => [
                            'no_aset'         => $asset->no_aset,
                            'status_saat_ini' => strtoupper($statusLama),
                            'target_status'   => strtoupper($targetStatus),
                            'pemohon'         => $namaPelaku,
                            'alasan'          => $alasan,
                            'status_approval' => 'PENDING',
                        ]
                    ]
                );

                $supervisors = User::whereIn('role', ['supervisor', 'admin'])->whereNotNull('no_telepon')->get();
                foreach ($supervisors as $sv) {
                    $this->kirimWa(
                        $sv->no_telepon,
                        " *PERMOHONAN ROLLBACK ASET MASUK* \n\n" .
                        "Halo *{$sv->nama}*,\n" .
                        "Officer *{$namaPelaku}* mengajukan rollback aset:\n" .
                        " No Accounting: *#{$asset->no_aset}*\n" .
                        " No SAP: *{$asset->no_sap}*\n" .
                        " Status Saat Ini: *{$labelStatusLama}*\n" .
                        " Status Sebelumnya: *" . strtoupper($targetStatus) . "*\n" .
                        " Alasan: _{$alasan}_\n\n" .
                        "Mohon login ke sistem untuk menyetujui atau menolak permohonan ini."
                    );
                }

                return redirect()->back()->with(
                    'toast_success',
                    "⏳ Pengajuan rollback unit [#{$asset->no_aset}] ke status sebelumnya (" . strtoupper($targetStatus) . ") berhasil dikirim. Notifikasi WhatsApp telah diteruskan ke Admin & Supervisor."
                );
            }

            // ════════════════════════════════════════════════════════
            // JIKA ADMIN / SUPERVISOR: DIRECT ROLLBACK KE STATUS SEBELUMNYA
            // ════════════════════════════════════════════════════════
            $mapped          = $this->mapDisposisiDariStatus($targetStatus);
            $targetDisposisi = $mapped['disposisi'];
            $isSiap          = $mapped['is_siap'];

            $asset->update([
                'status'             => $targetStatus,
                'disposisi'          => $targetDisposisi,
                'is_siap_distribusi' => $isSiap,
            ]);

            $pemegangDipulihkan = $this->pulihkanPemegangJikaTerdistribusi($asset, $targetStatus);

            if ($targetStatus === 'terdistribusi' && Schema::hasTable('pindah_aset')) {
                DB::table('pindah_aset')
                    ->where('aset_id', $asset->id)
                    ->where('status', 'selesai_acc')
                    ->update([
                        'catatan_supervisor' => "[DIBATALKAN VIA ROLLBACK] {$alasan}",
                        'updated_at'         => now(),
                    ]);
            }

            if (Schema::hasTable('aset_disposisi')) {
                DB::table('aset_disposisi')->insert([
                    'aset_id'           => $asset->id,
                    'pindah_aset_id'    => null,
                    'disposisi_sebelum' => $statusLama,
                    'disposisi_sesudah' => $targetDisposisi,
                    'status_approval'   => 'approved',
                    'requested_by'      => $user->id,
                    'target_status'     => $targetStatus,
                    'alasan'            => $alasan,
                    'catatan'           => "Rollback langsung kembali ke status sebelumnya ({$targetStatus}) oleh {$actorWithRole}",
                    'actor_id'          => $user->id,
                    'actor_nama'        => $actorWithRole,
                    'created_at'        => now(),
                    'updated_at'        => now(),
                ]);
            }

            $this->rekamLog(
                $asset->id,
                'rollback_disposisi_direct',
                "Pembatalan status {$labelStatusLama} (Direct Rollback). Unit dikembalikan persis ke status sebelumnya: " . strtoupper($targetStatus) . ($pemegangDipulihkan !== '—' ? " (Pemegang: {$pemegangDipulihkan})" : '') . " oleh {$actorWithRole}. Alasan: {$alasan}"
            );

            $this->rekamActivityLogAset(
                'updated',
                "Rollback langsung status aset [#{$asset->no_aset}] dari {$labelStatusLama} kembali ke status sebelumnya (" . strtoupper($targetStatus) . ")",
                $asset->id,
                [
                    'old' => [
                        'status'    => strtoupper($statusLama),
                        'disposisi' => strtoupper($disposisiLama ?: '—'),
                    ],
                    'attributes' => [
                        'status'              => strtoupper($targetStatus),
                        'disposisi'           => strtoupper($targetDisposisi),
                        'pemegang_dipulihkan' => $pemegangDipulihkan,
                        'alasan'              => $alasan,
                        'eksekutor'           => $namaPelaku,
                    ]
                ]
            );

            return redirect()->back()->with(
                'toast_success',
                " Berhasil! Status unit [#{$asset->no_aset}] telah di-rollback murni kembali ke status sebelumnya (" . strtoupper($targetStatus) . ")."
            );
        });
    }

    /**
     * Admin / Supervisor menyetujui atau menolak permohonan rollback dari Officer
     */
    public function approveRollback(Request $request, int $id)
    {
        $user = Auth::user();
        $userRole = strtolower($user->role ?? '');

        if (!in_array($userRole, ['admin', 'supervisor'], true)) {
            return redirect()->back()->with('toast_error', ' Akses ditolak! Hanya Admin atau Supervisor yang dapat menyetujui permohonan.');
        }

        $request->validate([
            'keputusan' => 'required|in:setuju,tolak',
            'catatan'   => 'nullable|string|max:500',
        ]);

        return DB::transaction(function () use ($request, $id, $user) {
            $asset = Aset::lockForUpdate()->findOrFail($id);

            $pendingRequest = DB::table('aset_disposisi')
                ->where('aset_id', $id)
                ->where('status_approval', 'pending')
                ->latest('id')
                ->first();

            if (!$pendingRequest) {
                return redirect()->back()->with('toast_error', ' Tidak ada pengajuan rollback yang berstatus pending untuk unit ini.');
            }

            $namaAdmin = $user->nama ?? $user->name ?? 'Admin';
            $labelStatusLama = strtoupper($asset->status);
            $pemohon = User::find($pendingRequest->requested_by);

            if ($request->keputusan === 'setuju') {
                $targetStatus    = strtolower(trim((string) ($pendingRequest->target_status ?: 'ready')));
                $mapped          = $this->mapDisposisiDariStatus($targetStatus);
                $targetDisposisi = $mapped['disposisi'];
                $isSiap          = $mapped['is_siap'];

                $asset->update([
                    'status'             => $targetStatus,
                    'disposisi'          => $targetDisposisi,
                    'is_siap_distribusi' => $isSiap,
                ]);

                $pemegangDipulihkan = $this->pulihkanPemegangJikaTerdistribusi($asset, $targetStatus);

                if ($targetStatus === 'terdistribusi' && Schema::hasTable('pindah_aset')) {
                    DB::table('pindah_aset')
                        ->where('aset_id', $asset->id)
                        ->where('status', 'selesai_acc')
                        ->update([
                            'catatan_supervisor' => "[DIBATALKAN VIA ROLLBACK] Disetujui oleh {$namaAdmin}",
                            'updated_at'         => now(),
                        ]);
                }

                DB::table('aset_disposisi')->where('id', $pendingRequest->id)->update([
                    'status_approval'   => 'approved',
                    'disposisi_sesudah' => $targetDisposisi,
                    'catatan'           => DB::raw("CONCAT(catatan, ' | Disetujui oleh {$namaAdmin}')"),
                    'updated_at'        => now(),
                ]);

                $this->rekamLog(
                    $asset->id,
                    'rollback_approved',
                    "Admin {$namaAdmin} MENYETUJUI pengajuan rollback. Status unit [#{$asset->no_aset}] dipulihkan kembali ke status sebelumnya: " . strtoupper($targetStatus) . ($pemegangDipulihkan !== '—' ? " (Pemegang: {$pemegangDipulihkan})" : '') . ". Catatan: " . ($request->catatan ?: 'ACC')
                );

                $this->rekamActivityLogAset(
                    'updated',
                    "Admin {$namaAdmin} menyetujui rollback status unit [#{$asset->no_aset}] kembali ke status sebelumnya: " . strtoupper($targetStatus),
                    $asset->id,
                    [
                        'old'        => ['status' => $labelStatusLama],
                        'attributes' => [
                            'status'              => strtoupper($targetStatus),
                            'pemegang_dipulihkan' => $pemegangDipulihkan,
                            'approved_by'         => $namaAdmin,
                        ]
                    ]
                );

                if ($pemohon && $pemohon->no_telepon) {
                    $this->kirimWa(
                        $pemohon->no_telepon,
                        " *PENGAJUAN ROLLBACK DISETUJUI* \n\n" .
                        "Halo *{$pemohon->nama}*,\n" .
                        "Pengajuan rollback aset Anda (#{$asset->no_aset}) telah *DISETUJUI* oleh Admin *{$namaAdmin}*.\n" .
                        "Status unit kini resmi dikembalikan ke status sebelumnya: *" . strtoupper($targetStatus) . "*."
                    );
                }

                return redirect()->back()->with('toast_success', " Pengajuan rollback disetujui. Unit resmi dipulihkan ke status sebelumnya (" . strtoupper($targetStatus) . ").");
            } else {
                DB::table('aset_disposisi')->where('id', $pendingRequest->id)->update([
                    'status_approval' => 'rejected',
                    'catatan'         => DB::raw("CONCAT(catatan, ' | Ditolak oleh {$namaAdmin}: " . addslashes($request->catatan ?? 'Ditolak') . "')"),
                    'updated_at'      => now(),
                ]);

                $this->rekamLog(
                    $asset->id,
                    'rollback_rejected',
                    "Admin {$namaAdmin} MENOLAK pengajuan rollback unit [#{$asset->no_aset}]. Catatan: " . ($request->catatan ?: 'Ditolak')
                );

                $this->rekamActivityLogAset(
                    'updated',
                    "Admin {$namaAdmin} MENOLAK pengajuan rollback unit [#{$asset->no_aset}]",
                    $asset->id,
                    [
                        'old'        => ['status' => $labelStatusLama],
                        'attributes' => ['status_approval' => 'REJECTED', 'rejected_by' => $namaAdmin, 'catatan' => $request->catatan ?: 'Ditolak']
                    ]
                );

                if ($pemohon && $pemohon->no_telepon) {
                    $this->kirimWa(
                        $pemohon->no_telepon,
                        " *PENGAJUAN ROLLBACK DITOLAK* \n\n" .
                        "Halo *{$pemohon->nama}*,\n" .
                        "Pengajuan rollback aset Anda (#{$asset->no_aset}) telah *DITOLAK* oleh Admin *{$namaAdmin}*.\n" .
                        " Catatan: \"" . ($request->catatan ?: 'Ditolak') . "\"."
                    );
                }

                return redirect()->back()->with('toast_warning', "⚠️ Pengajuan rollback ditolak. Status unit tetap {$labelStatusLama}.");
            }
        });
    }

    /**
     * Diberi safeguard agar aset tidak dapat dimusnahkan secara bebas
     */
    public function destroy($id)
    {
        return redirect()->back()->with('toast_error', '⛔ Aset dilindungi oleh sistem: Data aset fisik tidak diizinkan untuk dihapus secara permanen.');
    }
}