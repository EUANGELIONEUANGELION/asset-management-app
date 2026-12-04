<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Jobs\SendWhatsAppJob;
use App\Models\Aset;
use App\Models\Assignment;
use App\Models\MasterAssetCategory;
use App\Models\MasterBrand;
use App\Models\MasterDepartemen;
use App\Models\MasterLokasi;
use App\Models\MasterPtPemilik;
use App\Models\MasterRuangan;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use App\Services\LocalAlertService;

/**
 * API Inventory Aset (Mobile) - disamakan dengan Web\MasterAssetController.
 * Fitur edit & hapus aset SENGAJA tidak disediakan di API.
 */
class InventoryAssetController extends Controller
{
    // ──────────────────────────────────────────────────────────
    // PRIVATE HELPERS
    // ──────────────────────────────────────────────────────────

private function kirimWa(string $nomorTarget, string $pesan): void
{
    $nomor = preg_replace('/[^0-9]/', '', $nomorTarget);
    if ($nomor === '') {
        return;
    }

    try {
        app(LocalAlertService::class)->recordFromWhatsApp((string) $nomor, (string) $pesan);
    } catch (\Throwable $e) {
        Log::error('[LocalAlert] Gagal mencatat notifikasi in-app: ' . $e->getMessage());
    }

    try {
        if (class_exists(SendWhatsAppJob::class)) {
            SendWhatsAppJob::dispatch($nomor, $pesan)->afterCommit();
        }
    } catch (\Throwable $e) {
        Log::error('[WA Gateway] Gagal dispatch: ' . $e->getMessage());
    }
}

    /** Audit trail. Tidak boleh menggagalkan proses utama. */
    private function rekamLog($asetId, string $actionType, ?string $catatan = null, ?int $assignmentId = null): void
    {
        try {
            if (!Schema::hasTable('assignment_revision_logs')) return;

            $user = Auth::user();
            $data = [
                'assignment_id'    => $assignmentId,
                'aset_id'          => $asetId,
                'action_type'      => $actionType,
                'actor_id'         => $user ? $user->id : null,
                'actor_nama'       => $user ? ($user->nama ?? $user->name ?? 'Sistem') : 'Sistem',
                'progress_percent' => 100,
                'catatan'          => $catatan,
                'created_at'       => now(),
            ];

            if (Schema::hasColumn('assignment_revision_logs', 'petugas_tim_id')) {
                $data['petugas_tim_id'] = $user ? $user->id : null;
            }

            DB::table('assignment_revision_logs')->insert($data);
        } catch (\Throwable $e) {
            Log::error('[Api\InventoryAssetController] Gagal rekam log: ' . $e->getMessage());
        }
    }

    private function rekamActivityLogAset(string $event, string $description, ?int $asetId, array $properties = []): void
    {
        try {
            if (!Schema::hasTable('activity_log')) return;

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
        } catch (\Throwable $e) {
            Log::error('[Api\InventoryAssetController] Gagal rekam activity log: ' . $e->getMessage());
        }
    }

    private function normalisasiKondisi(?string $kondisi): ?string
    {
        if ($kondisi === null || trim($kondisi) === '') return null;

        return match (strtolower(trim($kondisi))) {
            'baru', 'baik', 'aman' => 'aman',
            default                => 'dengan_catatan',
        };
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
                    'is_optional' => (bool) ($f->is_optional ?? false),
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

    /** Ekspresi SQL tanggal pembelian multi-format (sama dengan versi web). */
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
        foreach (['Y-m-d', 'd/m/Y', 'Y-m-d H:i:s', 'd-m-Y'] as $fmt) {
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

    private function hitungUsia(?Carbon $tgl, $tahunSaja = null): ?array
    {
        $tahunSajaInt = (is_numeric($tahunSaja) && (int) $tahunSaja > 1900) ? (int) $tahunSaja : null;
        $hariIni = now()->startOfDay();

        if ($tgl) {
            $tgl = $tgl->copy()->startOfDay();
            if ($tgl->gt($hariIni)) {
                return [
                    'tepat' => true, 'valid' => false,
                    'tahun' => null, 'bulan' => null, 'hari' => null,
                    'label' => 'Tanggal di masa depan',
                ];
            }
            $d = $tgl->diff($hariIni);
            $potong = [];
            if ($d->y > 0) { $potong[] = $d->y . ' thn'; }
            if ($d->m > 0) { $potong[] = $d->m . ' bln'; }
            if ($d->y === 0) { $potong[] = $d->d . ' hr'; }

            return [
                'tepat' => true, 'valid' => true,
                'tahun' => $d->y, 'bulan' => $d->m, 'hari' => $d->d,
                'label' => implode(' ', $potong) ?: '0 hr',
            ];
        }

        if ($tahunSajaInt && $tahunSajaInt <= (int) date('Y')) {
            $selisih = (int) date('Y') - $tahunSajaInt;
            return [
                'tepat' => false, 'valid' => true,
                'tahun' => $selisih, 'bulan' => 0, 'hari' => 0,
                'label' => $selisih > 0 ? "± {$selisih} thn" : '< 1 thn',
            ];
        }

        return null;
    }

    private function mapSpekLabel(string $rawKey): string
    {
        if (Schema::hasTable('master_spec_fields')) {
            $fromMaster = DB::table('master_spec_fields')->where('field_key', $rawKey)->value('label');
            if ($fromMaster) return trim($fromMaster);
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

    /**
     * Query riwayat distribusi lengkap dengan nama lokasi/divisi/ruangan dari master.
     * $withRelasi = true menambahkan nama kurir & status tugas (untuk halaman detail).
     */
    private function distribusiQuery(bool $withRelasi = false): \Illuminate\Database\Query\Builder
    {
        $hasMasterRuangan = Schema::hasColumn('perpindahan_aset', 'master_ruangan_id') && Schema::hasTable('master_ruangan');
        $hasRuanganCol    = Schema::hasColumn('perpindahan_aset', 'ruangan');

        $q = DB::table('perpindahan_aset')
            ->leftJoin('master_lokasi', 'perpindahan_aset.master_lokasi_id', '=', 'master_lokasi.id')
            ->leftJoin('master_departemen', 'perpindahan_aset.master_departemen_id', '=', 'master_departemen.id');

        $select = [
            'perpindahan_aset.*',
            DB::raw('COALESCE(master_lokasi.nama_lokasi, perpindahan_aset.lokasi_ruang) as nama_lokasi_terbaru'),
            DB::raw('COALESCE(master_departemen.nama_departemen, perpindahan_aset.departemen) as nama_dept_terbaru'),
        ];

        if ($withRelasi) {
            $q->leftJoin('users as kurir', 'perpindahan_aset.kurir_id', '=', 'kurir.id')
              ->leftJoin('assignments', 'perpindahan_aset.assignment_id', '=', 'assignments.id');
            $select[] = 'kurir.nama as nama_kurir';
            $select[] = 'assignments.status as status_tugas';
        }

        if ($hasMasterRuangan) {
            $q->leftJoin('master_ruangan', 'perpindahan_aset.master_ruangan_id', '=', 'master_ruangan.id');
        }

        if ($hasMasterRuangan && $hasRuanganCol) {
            $select[] = DB::raw('COALESCE(master_ruangan.nama_ruangan, perpindahan_aset.ruangan) as nama_ruangan_terbaru');
        } elseif ($hasMasterRuangan) {
            $select[] = DB::raw('master_ruangan.nama_ruangan as nama_ruangan_terbaru');
        } elseif ($hasRuanganCol) {
            $select[] = DB::raw('perpindahan_aset.ruangan as nama_ruangan_terbaru');
        } else {
            $select[] = DB::raw('NULL as nama_ruangan_terbaru');
        }

        return $q->select($select);
    }

    /** Pasangan divisi => [departemen], sama dengan logika web. */
    private function buildPasanganDivisiDept(): array
    {
        $pasangan = [];

        if (Schema::hasTable('perpindahan_aset')) {
            $raw = DB::table('perpindahan_aset')
                ->leftJoin('master_departemen', 'perpindahan_aset.master_departemen_id', '=', 'master_departemen.id')
                ->select(
                    DB::raw("COALESCE(master_departemen.nama_departemen, perpindahan_aset.departemen) as div_name"),
                    'perpindahan_aset.sub_departemen as dept_name'
                )
                ->whereNotNull('perpindahan_aset.departemen')
                ->whereNotIn('perpindahan_aset.departemen', ['', '—', '-'])
                ->distinct()
                ->get();

            foreach ($raw as $row) {
                $div  = trim((string) $row->div_name);
                $dept = trim((string) $row->dept_name);
                if ($div === '' || in_array($div, ['—', '-'], true)) continue;

                $pasangan[$div] ??= [];
                if ($dept !== '' && !in_array($dept, ['—', '-'], true) && !in_array($dept, $pasangan[$div], true)) {
                    $pasangan[$div][] = $dept;
                }
            }
        }

        if (Schema::hasTable('master_departemen')) {
            foreach (MasterDepartemen::where('is_active', true)->pluck('nama_departemen') as $md) {
                $pasangan[$md] ??= [];
            }
        }

        ksort($pasangan);
        foreach ($pasangan as &$arr) { sort($arr); }
        unset($arr);

        return $pasangan;
    }

    /** Distribusi terakhir per aset: utamakan yang belum direset. */
    private function latestDistribusiMap(array $assetIds)
    {
        if (empty($assetIds) || !Schema::hasTable('perpindahan_aset')) return collect();

        $hasResetCol = Schema::hasColumn('perpindahan_aset', 'direset_at');

        return $this->distribusiQuery()
            ->whereIn('perpindahan_aset.aset_id', $assetIds)
            ->orderByDesc('perpindahan_aset.id')
            ->get()
            ->groupBy('aset_id')
            ->map(function ($items) use ($hasResetCol) {
                if ($hasResetCol) {
                    $active = $items->firstWhere('direset_at', null);
                    if ($active) return $active;
                }
                return $items->first();
            });
    }

    /** Pencarian global, setara dengan versi web. */
    private function applySearch($query, string $raw, string $asetTable, string $sqlTgl): void
    {
        $like = '%' . $raw . '%';

        $query->where(function ($q) use ($like, $raw, $asetTable, $sqlTgl) {
            $q->where("{$asetTable}.no_aset", 'like', $like)
              ->orWhere("{$asetTable}.no_sap", 'like', $like)
              ->orWhere("{$asetTable}.rfid_code", 'like', $like)
              ->orWhere("{$asetTable}.hostname", 'like', $like)
              ->orWhere("{$asetTable}.nomor_garansi", 'like', $like)
              ->orWhere("{$asetTable}.nomor_dokumen", 'like', $like)
              ->orWhere("{$asetTable}.status", 'like', $like);

            $q->orWhereHas('ptPemilik', function ($qp) use ($like) {
                $qp->where('nama_pt', 'like', $like)->orWhere('kode_pt', 'like', $like);
            });

            $q->orWhereHas('attributes', fn($qa) => $qa->where('attribute_value', 'like', $like));

            if (Schema::hasTable('perpindahan_aset')) {
                $q->orWhereIn("{$asetTable}.id", function ($sub) use ($like) {
                    $sub->select('perpindahan_aset.aset_id')
                        ->from('perpindahan_aset')
                        ->leftJoin('master_departemen', 'perpindahan_aset.master_departemen_id', '=', 'master_departemen.id')
                        ->leftJoin('master_lokasi', 'perpindahan_aset.master_lokasi_id', '=', 'master_lokasi.id');

                    if (Schema::hasTable('master_ruangan')) {
                        $sub->leftJoin('master_ruangan', 'perpindahan_aset.master_ruangan_id', '=', 'master_ruangan.id');
                    }

                    $sub->where(function ($sq) use ($like) {
                        $sq->where('perpindahan_aset.nama_penerima', 'like', $like)
                           ->orWhere('perpindahan_aset.departemen', 'like', $like)
                           ->orWhere('perpindahan_aset.sub_departemen', 'like', $like)
                           ->orWhere('perpindahan_aset.lokasi_ruang', 'like', $like)
                           ->orWhere('perpindahan_aset.no_edoc_referensi', 'like', $like)
                           ->orWhere('master_departemen.nama_departemen', 'like', $like)
                           ->orWhere('master_lokasi.nama_lokasi', 'like', $like);

                        if (Schema::hasColumn('perpindahan_aset', 'ruangan')) {
                            $sq->orWhere('perpindahan_aset.ruangan', 'like', $like);
                        }
                        if (Schema::hasTable('master_ruangan')) {
                            $sq->orWhere('master_ruangan.nama_ruangan', 'like', $like);
                        }
                    });
                });
            }

            if (Schema::hasTable('peminjaman')) {
                $q->orWhereIn("{$asetTable}.id", function ($sub) use ($like) {
                    $sub->select('aset_id')->from('peminjaman')
                        ->where(function ($sq) use ($like) {
                            $sq->where('nama_penerima', 'like', $like)
                               ->orWhere('departemen', 'like', $like)
                               ->orWhere('sub_departemen', 'like', $like)
                               ->orWhere('lokasi_ruang', 'like', $like);
                        });
                });
            }

            if (is_numeric($raw) && strlen($raw) === 4) {
                $q->orWhereRaw("YEAR({$sqlTgl}) = ?", [(int) $raw]);
            }
            if (preg_match('#^(\d{1,2})[/-](\d{1,2})[/-](\d{4})$#', $raw, $mt)) {
                $q->orWhereRaw("{$sqlTgl} = ?", [sprintf('%04d-%02d-%02d', $mt[3], $mt[2], $mt[1])]);
            } elseif (preg_match('#^\d{4}-\d{2}-\d{2}$#', $raw)) {
                $q->orWhereRaw("{$sqlTgl} = ?", [$raw]);
            }
        });
    }

    // ──────────────────────────────────────────────────────────
    // 1. FILTER OPTIONS & MASTER DATA
    // ──────────────────────────────────────────────────────────

    public function filterOptions(): JsonResponse
    {
        $pt = Schema::hasTable('master_pt_pemilik')
            ? MasterPtPemilik::where('is_active', true)->orderBy('nama_pt')->get(['id', 'nama_pt', 'kode_pt'])
            : collect();

        $pasangan = $this->buildPasanganDivisiDept();

        $kategoriMaster = Schema::hasTable('master_asset_categories')
            ? MasterAssetCategory::where('is_active', true)->pluck('kode')->toArray()
            : [];

        $kategoriAtribut = Schema::hasTable('asset_attributes')
            ? DB::table('asset_attributes')->whereIn('attribute_name', ['jenis', 'kategori', 'jenis_alat'])->distinct()->pluck('attribute_value')->filter()->toArray()
            : [];

        $kategori = array_values(array_unique(array_merge($kategoriMaster, $kategoriAtribut)));
        sort($kategori);

        $brands = Schema::hasTable((new MasterBrand())->getTable())
            ? MasterBrand::where('is_active', true)->orderBy('nama_brand')->get(['id', 'nama_brand', 'kode_brand'])
            : collect();

        $brandLama = Schema::hasTable('asset_attributes')
            ? DB::table('asset_attributes')->where('attribute_name', 'brand')->distinct()->pluck('attribute_value')->filter()->toArray()
            : [];
        $saranBrand = array_values(array_unique(array_merge($brands->pluck('nama_brand')->toArray(), $brandLama)));
        sort($saranBrand);

        $qrPool = Schema::hasTable('qr_pool')
            ? DB::table('qr_pool')->where('status', 'kosong')->orderBy('kode_qr')->pluck('kode_qr')->toArray()
            : [];

        $saranTipe = Schema::hasTable('asset_attributes')
            ? DB::table('asset_attributes')->where('attribute_name', 'tipe')->distinct()->pluck('attribute_value')->filter()->values()->toArray()
            : [];

        $lokasi = Schema::hasTable('master_lokasi')
            ? MasterLokasi::where('is_active', true)->orderBy('nama_lokasi')->get(['id', 'nama_lokasi'])
            : collect();

        $ruangan = Schema::hasTable('master_ruangan')
            ? MasterRuangan::where('is_active', true)->orderBy('nama_ruangan')->get(['id', 'nama_ruangan'])
            : collect();

        return response()->json([
            'success' => true,
            'data'    => [
                'pt'                       => $pt,
                'divisi'                   => array_map('strval', array_keys($pasangan)),
                'departemen_by_divisi'     => (object) $pasangan,
                'kategori'                 => $kategori,
                'brands'                   => $brands,
                'saran_brand'              => $saranBrand,
                'qr_pool'                  => $qrPool,
                'saran_tipe'               => $saranTipe,
                'lokasi'                   => $lokasi,
                'ruangan'                  => $ruangan,
                'per_page_options'         => [10, 25, 50, 100],
                'master_spek_per_kategori' => $this->getMasterSpekPerKategori(),
            ],
        ]);
    }

    // ──────────────────────────────────────────────────────────
    // 2. GENERATE HOSTNAME
    // ──────────────────────────────────────────────────────────

    public function generateHostname(Request $request): JsonResponse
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
                $nextNumber = ((int) $lastNumber) + 1;
            }
        }

        return response()->json([
            'success'  => true,
            'hostname' => sprintf('%s-%03d', $prefix, $nextNumber),
        ]);
    }

    // ──────────────────────────────────────────────────────────
    // 3. DAFTAR INVENTARIS ASET
    // ──────────────────────────────────────────────────────────

    public function index(Request $request): JsonResponse
    {
        $perPage = max(1, min(100, (int) $request->input('per_page', 25)));

        $query     = Aset::with(['ptPemilik']);
        $asetTable = $query->getModel()->getTable();
        $sqlTgl    = $this->sqlTanggalBeli($asetTable);
        $kolomTgl  = $this->kolomTanggalBeli($asetTable);

        // 1. Filter status (termasuk permohonan rollback pending)
        if ($request->input('filter_status') === 'pending_rollback') {
            $query->whereIn("{$asetTable}.id", function ($sub) {
                $sub->select('aset_id')->from('aset_disposisi')->where('status_approval', 'pending');
            });
        } elseif ($request->filled('filter_status')) {
            $query->where("{$asetTable}.status", trim($request->filter_status));
        }

        // 2. Pencarian global
        if ($request->filled('search')) {
            $this->applySearch($query, trim($request->search), $asetTable, $sqlTgl);
        }

        // 3. Filter PT
        if ($request->filled('filter_pt')) {
            $query->where("{$asetTable}.pt_pemilik_id", $request->filter_pt);
        }

        // 4. Filter Divisi
        if ($request->filled('filter_divisi')) {
            $divisi = trim($request->filter_divisi);
            $query->where(function ($q) use ($divisi, $asetTable) {
                if (Schema::hasColumn($asetTable, 'departemen')) {
                    $q->orWhere("{$asetTable}.departemen", $divisi);
                }
                if (Schema::hasColumn($asetTable, 'divisi')) {
                    $q->orWhere("{$asetTable}.divisi", $divisi);
                }
                if (Schema::hasTable('perpindahan_aset')) {
                    $q->orWhereIn("{$asetTable}.id", function ($sub) use ($divisi) {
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

        // 5. Filter Departemen (sub-departemen)
        if ($request->filled('filter_departemen')) {
            $departemen = trim($request->filter_departemen);
            $query->where(function ($q) use ($departemen, $asetTable) {
                if (Schema::hasColumn($asetTable, 'sub_departemen')) {
                    $q->orWhere("{$asetTable}.sub_departemen", $departemen);
                }
                if (Schema::hasTable('perpindahan_aset') && Schema::hasColumn('perpindahan_aset', 'sub_departemen')) {
                    $q->orWhereIn("{$asetTable}.id", function ($sub) use ($departemen) {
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
            $query->where(function ($q) use ($lokasi, $asetTable) {
                if (Schema::hasTable('perpindahan_aset')) {
                    $q->orWhereIn("{$asetTable}.id", function ($sub) use ($lokasi) {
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
            $query->where(function ($q) use ($ruangan, $asetTable) {
                if (Schema::hasTable('perpindahan_aset')) {
                    $q->orWhereIn("{$asetTable}.id", function ($sub) use ($ruangan) {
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

        // 9. Filter Usia (berbasis tanggal, sama dengan web)
        $mapUsia = [
            'gte_5'  => ['<=', 5],  '>=5'  => ['<=', 5],
            'lt_5'   => ['>', 5],   '<5'   => ['>', 5],   '5'  => ['>', 5],
            'gte_3'  => ['<=', 3],  '>=3'  => ['<=', 3],
            'lt_3'   => ['>', 3],   '<3'   => ['>', 3],   '3'  => ['>', 3],
            'gte_10' => ['<=', 10], '>=10' => ['<=', 10],
            'lt_10'  => ['>', 10],  '<10'  => ['>', 10],  '10' => ['>', 10],
            'lt_1'   => ['>', 1],   '<1'   => ['>', 1],   '1'  => ['>', 1],
        ];
        $usiaKey = strtolower(trim((string) $request->input('filter_usia', '')));
        if (isset($mapUsia[$usiaKey])) {
            [$operator, $batasTahun] = $mapUsia[$usiaKey];
            $query->whereRaw("({$sqlTgl}) IS NOT NULL AND ({$sqlTgl}) {$operator} DATE_SUB(CURDATE(), INTERVAL " . (int) $batasTahun . " YEAR)");
        }

        // 10. Sorting
        $sortBy  = (string) $request->input('sort_by', 'tahun');
        $sortDir = strtolower((string) $request->input('sort_dir', 'desc')) === 'asc' ? 'asc' : 'desc';

        if ($sortBy === 'tahun') {
            $query->orderByRaw("({$sqlTgl}) IS NULL ASC")
                  ->orderByRaw("({$sqlTgl}) {$sortDir}")
                  ->orderBy("{$asetTable}.id", 'desc');
        } else {
            $query->orderBy("{$asetTable}.id", $sortDir);
        }

        // 11. Pagination
        $paginated = $query->paginate($perPage);
        $assetIds  = $paginated->pluck('id')->toArray();

        // 12. Data pendukung
        $attributesMap = [];
        if (!empty($assetIds) && Schema::hasTable('asset_attributes')) {
            $attributesMap = DB::table('asset_attributes')
                ->whereIn('aset_id', $assetIds)
                ->get()
                ->groupBy('aset_id')
                ->map(fn($items) => $items->pluck('attribute_value', 'attribute_name')->toArray())
                ->toArray();
        }

        $peminjamanMap = collect();
        if (!empty($assetIds) && Schema::hasTable('peminjaman')) {
            $peminjamanMap = DB::table('peminjaman')
                ->leftJoin('master_lending_units', 'peminjaman.lending_unit_id', '=', 'master_lending_units.id')
                ->whereIn('peminjaman.aset_id', $assetIds)
                ->select('peminjaman.*', 'master_lending_units.hostname as lending_hostname', 'master_lending_units.status as lending_status')
                ->orderByDesc('peminjaman.id')
                ->get()->unique('aset_id')->keyBy('aset_id');
        }

        $distribusiMap = $this->latestDistribusiMap($assetIds);

        $penarikanMap = collect();
        if (!empty($assetIds) && Schema::hasTable('pindah_aset')) {
            $penarikanMap = DB::table('pindah_aset')
                ->whereIn('aset_id', $assetIds)
                ->orderByDesc('id')
                ->get()->unique('aset_id')->keyBy('aset_id');
        }

        $preventifMap = collect();
        if (!empty($assetIds) && Schema::hasTable('preventif_records')) {
            $prevQuery = DB::table('preventif_records')->whereIn('aset_id', $assetIds);
            if (Schema::hasColumn('preventif_records', 'status')) {
                $prevQuery->where('status', '!=', 'dibatalkan');
            }
            $preventifMap = $prevQuery->orderByDesc('id')->get()->unique('aset_id')->keyBy('aset_id');
        }

        // 13. Transformasi
        $items = $paginated->getCollection()->map(
            function ($asset) use ($attributesMap, $distribusiMap, $peminjamanMap, $penarikanMap, $preventifMap, $kolomTgl) {
                $attrs = $attributesMap[$asset->id] ?? [];

                $tahunRaw  = $attrs['tahun_pembelian'] ?? ($attrs['tahun_perolehan'] ?? ($asset->tahun_pembelian ?? null));
                $tahunAttr = (is_numeric($tahunRaw) && (int) $tahunRaw > 1900) ? (int) $tahunRaw : null;

                $tgl  = $this->ambilTanggalBeli($asset, $attrs, $kolomTgl);
                $usia = $this->hitungUsia($tgl, $tahunAttr);

                $pemakai = $departemen = $subDepartemen = $lokasi = $ruangan = null;

                $p = $peminjamanMap->get($asset->id);
                $d = $distribusiMap->get($asset->id);

                if (strtolower((string) $asset->status) === 'dipinjamkan' && $p) {
                    $pemakai       = $p->nama_peminjam ?? ($p->nama_penerima ?? null);
                    $departemen    = $p->departemen ?? null;
                    $subDepartemen = $p->sub_departemen ?? null;
                    $lokasi        = $p->lokasi_ruang ?? null;
                } elseif ($d) {
                    $pemakai       = $d->nama_penerima ?? null;
                    $departemen    = $d->nama_dept_terbaru ?? ($d->departemen ?? null);
                    $subDepartemen = $d->sub_departemen ?? null;
                    $lokasi        = $d->nama_lokasi_terbaru ?? ($d->lokasi_ruang ?? null);
                    $ruangan       = $d->nama_ruangan_terbaru ?? null;
                }

                if (empty($pemakai))       $pemakai    = $attrs['nama_pengguna'] ?? ($attrs['pemakai'] ?? '—');
                if (empty($departemen))    $departemen = $attrs['departemen'] ?? ($attrs['divisi'] ?? ($attrs['dept'] ?? '—'));
                if (empty($subDepartemen)) $subDepartemen = $attrs['sub_departemen'] ?? ($attrs['sub_dept'] ?? null);
                if (empty($lokasi))        $lokasi     = $attrs['lokasi_ruang'] ?? ($attrs['lokasi'] ?? null);
                if (empty($ruangan))       $ruangan    = $attrs['ruangan'] ?? ($attrs['ruang'] ?? null);

                $pn = $penarikanMap->get($asset->id);
                $pv = $preventifMap->get($asset->id);

                return [
                    'id'                 => $asset->id,
                    'no_aset'            => $asset->no_aset,
                    'no_sap'             => $asset->no_sap ?? '—',
                    'hostname'           => $asset->hostname ?? '—',
                    'rfid_code'          => $asset->rfid_code,
                    'nomor_garansi'      => $asset->nomor_garansi ?? '—',
                    'nomor_dokumen'      => $asset->nomor_dokumen ?? '—',
                    'pt_pemilik'         => $asset->ptPemilik?->nama_pt ?: 'PT Wismilak',
                    'pt_pemilik_id'      => $asset->pt_pemilik_id,
                    'status'             => $asset->status,
                    'disposisi'          => $asset->disposisi ?? null,
                    'is_siap_distribusi' => (bool) ($asset->is_siap_distribusi ?? false),
                    'kategori'           => $attrs['jenis'] ?? ($attrs['kategori'] ?? 'Perangkat IT'),
                    'brand'              => $attrs['brand'] ?? '—',
                    'tipe'               => $attrs['tipe'] ?? '—',
                    'tanggal_pembelian'  => $tgl ? $tgl->format('Y-m-d') : null,
                    'tahun_perolehan'    => $tgl ? $tgl->year : $tahunAttr,
                    'usia'               => $usia,
                    'usia_tahun'         => $usia['tahun'] ?? null,
                    'pemakai'            => $pemakai,
                    'departemen'         => $departemen,
                    'sub_departemen'     => $subDepartemen ?: '—',
                    'lokasi'             => $lokasi ?: '—',
                    'ruangan'            => $ruangan ?: '—',
                    'peminjaman_terakhir' => $p ? [
                        'id'              => $p->id,
                        'lending_hostname' => $p->lending_hostname ?? null,
                        'lending_status'  => $p->lending_status ?? null,
                    ] : null,
                    'penarikan_terakhir' => $pn ? [
                        'id'         => $pn->id,
                        'status'     => $pn->status ?? null,
                        'created_at' => $pn->created_at ?? null,
                    ] : null,
                    'preventif_terakhir' => $pv ? [
                        'id'      => $pv->id,
                        'status'  => $pv->status ?? 'selesai',
                        'tanggal' => $pv->tanggal_pelaksanaan ?? null,
                    ] : null,
                    'specs'              => $attrs,
                ];
            }
        );

        $totalPendingRollback = Schema::hasTable('aset_disposisi')
            ? DB::table('aset_disposisi')->where('status_approval', 'pending')->count()
            : 0;

        return response()->json([
            'success'                => true,
            'current_page'           => $paginated->currentPage(),
            'last_page'              => $paginated->lastPage(),
            'per_page'               => $paginated->perPage(),
            'total'                  => $paginated->total(),
            'total_pending_rollback' => $totalPendingRollback,
            'data'                   => $items,
        ]);
    }

    // ──────────────────────────────────────────────────────────
    // 4. RINCIAN LENGKAP INVENTARIS ASET
    // ──────────────────────────────────────────────────────────

    public function show(int $id): JsonResponse
    {
        try {
            $asset = Aset::with(['creator', 'ptPemilik'])->findOrFail($id);

            $rawAttributes = collect();
            if (Schema::hasTable('asset_attributes')) {
                $rawAttributes = DB::table('asset_attributes')
                    ->where('aset_id', $id)
                    ->whereNotIn('attribute_name', ['catatan_supervisor'])
                    ->get();
            }

            $attrsAsso = $rawAttributes->pluck('attribute_value', 'attribute_name')->toArray();
            $tglBeli   = $this->ambilTanggalBeli($asset, $attrsAsso, $this->kolomTanggalBeli($asset->getTable()));

            $tahunRaw       = $attrsAsso['tahun_pembelian'] ?? ($attrsAsso['tahun_perolehan'] ?? ($asset->tahun_pembelian ?? null));
            $tahunAttr      = (is_numeric($tahunRaw) && (int) $tahunRaw > 1900) ? (int) $tahunRaw : null;
            $usia           = $this->hitungUsia($tglBeli, $tahunAttr);
            $tahunPerolehan = $tglBeli ? $tglBeli->year : $tahunAttr;

            // Mutasi aktif terbaru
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
                $nilai    = $attr->attribute_value;
                $namaAttr = strtolower(trim($attr->attribute_name));

                if ($namaAttr === 'tanggal_pembelian' && $nilai) {
                    try { $nilai = Carbon::parse($nilai)->format('d/m/Y'); } catch (\Throwable $e) {}
                }

                if ($distribusiAktif) {
                    if ($namaAttr === 'nama_pengguna' && !empty($distribusiAktif->nama_penerima)) {
                        $nilai = $distribusiAktif->nama_penerima;
                    } elseif (in_array($namaAttr, ['departemen', 'divisi'], true) && !empty($distribusiAktif->departemen)) {
                        $nilai = $distribusiAktif->departemen;
                    } elseif (in_array($namaAttr, ['sub_departemen', 'sub_dept'], true) && !empty($distribusiAktif->sub_departemen)) {
                        $nilai = $distribusiAktif->sub_departemen;
                    } elseif ($namaAttr === 'lokasi_ruang' && !empty($distribusiAktif->lokasi_ruang)) {
                        $nilai = $distribusiAktif->lokasi_ruang;
                    } elseif ($namaAttr === 'ruangan' && !empty($distribusiAktif->ruangan ?? null)) {
                        $nilai = $distribusiAktif->ruangan;
                    }
                }

                return [
                    'key'   => $attr->attribute_name,
                    'label' => $this->mapSpekLabel($attr->attribute_name),
                    'value' => $nilai,
                ];
            })->values();

            $fotos = collect();
            if (Schema::hasTable('dokumentasi_aset')) {
                $fotos = DB::table('dokumentasi_aset')->where('aset_id', $id)->get()->map(fn($f) => [
                    'id'                => $f->id ?? null,
                    'url'               => asset('storage/' . $f->url_foto),
                    'kondisi'           => $f->kondisi ?? 'aman',
                    'kondisi_label'     => $this->normalisasiKondisi($f->kondisi ?? null) === 'aman' ? 'Aman' : 'Dengan Catatan',
                    'keterangan'        => $f->keterangan ?? '',
                    'jenis_dokumentasi' => $f->jenis_dokumentasi ?? null,
                    'created_at'        => $f->created_at ?? null,
                ]);
            }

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
                $riwayatDistribusi = $this->distribusiQuery(true)
                    ->where('perpindahan_aset.aset_id', $id)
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

                $dokPindah = DB::table('dokumentasi_aset')
                    ->whereIn('perpindahan_id', $riwayatPenarikan->pluck('id')->toArray())
                    ->where('jenis_dokumentasi', 'perpindahan')
                    ->get()
                    ->keyBy('perpindahan_id');

                foreach ($riwayatPenarikan as $rp) {
                    $dokItem = $dokPindah->get($rp->id);
                    $rawKond = $dokItem->kondisi ?? ($rp->kondisi_akhir ?? 'aman');
                    $rp->kondisi_label   = $this->normalisasiKondisi($rawKond) === 'aman' ? 'Aman' : 'Dengan Catatan';
                    $rp->catatan_kondisi = $dokItem->keterangan ?? ($rp->keterangan_lapangan ?? null);
                }
            }

            $riwayatPreventif = collect();
            if (Schema::hasTable('preventif_records')) {
                $riwayatPreventif = DB::table('preventif_records')
                    ->where('aset_id', $id)
                    ->orderByDesc('tanggal_pelaksanaan')
                    ->get();

                $preventifItems = Schema::hasTable('preventif_record_items')
                    ? DB::table('preventif_record_items')
                        ->whereIn('preventif_record_id', $riwayatPreventif->pluck('id')->toArray())
                        ->get()
                        ->groupBy('preventif_record_id')
                    : collect();

                foreach ($riwayatPreventif as $pr) {
                    $pr->items  = $preventifItems->get($pr->id, collect())->groupBy('task');
                    $pr->status = $pr->status ?? 'selesai';
                }
            }

            $riwayatServis = collect();
            if (Schema::hasTable('servis_requests')) {
                $riwayatServis = DB::table('servis_requests')
                    ->leftJoin('assignments', 'servis_requests.assignment_id', '=', 'assignments.id')
                    ->leftJoin('users as teknisi', 'assignments.assigned_to', '=', 'teknisi.id')
                    ->where('servis_requests.aset_id', $id)
                    ->select('servis_requests.*', 'teknisi.nama as nama_teknisi')
                    ->orderByDesc('servis_requests.id')
                    ->get();
            }

            $auditLogs = collect();
            if (Schema::hasTable('assignment_revision_logs')) {
                $auditLogs = DB::table('assignment_revision_logs')
                    ->leftJoin('users', 'assignment_revision_logs.actor_id', '=', 'users.id')
                    ->where('assignment_revision_logs.aset_id', $id)
                    ->select('assignment_revision_logs.*', 'users.nama as nama_aktor')
                    ->orderByDesc('assignment_revision_logs.created_at')
                    ->get();
            }

            // Status murni sebelum ditandai Terjual / Liquidated
            $statusSebelumDisposisi = 'ready';
            $pendingRollback        = null;
            if (Schema::hasTable('aset_disposisi')) {
                $lastDisposisi = DB::table('aset_disposisi')
                    ->where('aset_id', $id)
                    ->whereIn('disposisi_sesudah', ['dijual', 'liquidated'])
                    ->latest('id')
                    ->first();

                if ($lastDisposisi && !empty($lastDisposisi->disposisi_sebelum)) {
                    $statusSebelumDisposisi = $lastDisposisi->disposisi_sebelum;
                }

                $pendingRollback = DB::table('aset_disposisi')
                    ->leftJoin('users', 'aset_disposisi.requested_by', '=', 'users.id')
                    ->where('aset_disposisi.aset_id', $id)
                    ->where('aset_disposisi.status_approval', 'pending')
                    ->select('aset_disposisi.*', 'users.nama as nama_pemohon')
                    ->latest('aset_disposisi.id')
                    ->first();
            }

            $creatorNama = $asset->creator->nama ?? $asset->creator->name ?? 'Supervisor / Admin';

            return response()->json([
                'success' => true,
                'data'    => [
                    'asset' => [
                        'id'                 => $asset->id,
                        'no_aset'            => $asset->no_aset ?? '-',
                        'no_sap'             => $asset->no_sap ?? '—',
                        'hostname'           => $asset->hostname ?? '—',
                        'rfid_code'          => $asset->rfid_code ?? null,
                        'nomor_garansi'      => $asset->nomor_garansi ?? '—',
                        'nomor_dokumen'      => $asset->nomor_dokumen ?? '—',
                        'status'             => $asset->status ?? 'ready',
                        'disposisi'          => $asset->disposisi ?? null,
                        'is_siap_distribusi' => (bool) ($asset->is_siap_distribusi ?? false),
                        'pt_pemilik'         => $asset->ptPemilik?->nama_pt ?: 'PT Wismilak',
                        'pt_pemilik_id'      => $asset->pt_pemilik_id ?? null,
                        'creator_nama'       => $creatorNama,
                        'created_at'         => $asset->created_at ? $asset->created_at->format('d/m/Y H:i') : '—',
                        'tanggal_pembelian'  => $tglBeli ? $tglBeli->format('Y-m-d') : null,
                        'tahun_perolehan'    => $tahunPerolehan,
                        'usia'               => $usia,
                    ],
                    'attributes'                => $attributes,
                    'fotos'                     => $fotos,
                    'riwayat_preventif'         => $riwayatPreventif,
                    'riwayat_peminjaman'        => $riwayatPeminjaman,
                    'riwayat_distribusi'        => $riwayatDistribusi,
                    'riwayat_servis'            => $riwayatServis,
                    'riwayat_penarikan'         => $riwayatPenarikan,
                    'audit_logs'                => $auditLogs,
                    'pending_rollback'          => $pendingRollback,
                    'status_sebelum_disposisi'  => $statusSebelumDisposisi,
                ],
            ]);

        } catch (ModelNotFoundException $e) {
            return response()->json(['success' => false, 'message' => 'Aset tidak ditemukan.'], 404);
        } catch (\Throwable $th) {
            Log::error("API Detail Asset Error [ID: {$id}]: " . $th->getMessage() . ' in ' . $th->getFile() . ':' . $th->getLine());

            $payload = ['success' => false, 'message' => 'Gagal memuat detail aset.'];
            if (config('app.debug')) {
                $payload['error'] = $th->getMessage();
                $payload['file']  = $th->getFile();
                $payload['line']  = $th->getLine();
            }

            return response()->json($payload, 500);
        }
    }

    // ──────────────────────────────────────────────────────────
    // 5. DISPOSISI: TERJUAL / LIQUIDATED
    // ──────────────────────────────────────────────────────────

  public function tandaiLiquidated(Request $request, int $id): JsonResponse
{
    return $this->eksekusiDisposisiLangsung($request, $id, 'liquidated');
}

public function tandaiTerjual(Request $request, int $id): JsonResponse
{
    return $this->eksekusiDisposisiLangsung($request, $id, 'dijual');
}

    private function eksekusiDisposisiLangsung(Request $request, int $id, string $targetPilihan): JsonResponse
    {
        $user     = Auth::user();
        $userRole = strtolower((string) ($user->role ?? ''));

        if (!in_array($userRole, ['officer', 'supervisor', 'admin'], true)) {
            return response()->json(['success' => false, 'message' => 'Akses ditolak! Anda tidak memiliki wewenang menandai unit ini.'], 403);
        }

        $labelTarget = ($targetPilihan === 'liquidated') ? 'Liquidated' : 'Terjual';

        try {
            return DB::transaction(function () use ($id, $targetPilihan, $labelTarget, $user, $userRole) {
                $asset = Aset::lockForUpdate()->findOrFail($id);
                $statusAsset = strtolower((string) ($asset->status ?? ''));

                if (in_array($statusAsset, ['dijual', 'liquidated'], true)) {
                    return response()->json(['success' => false, 'message' => "Unit [#{$asset->no_aset}] sudah berstatus final ({$asset->status}) dan tidak dapat diubah kembali."], 422);
                }

                if (in_array($statusAsset, ['draft', 'menunggu_approval', 'ditugaskan', 'menunggu_verifikasi'], true)) {
                    return response()->json(['success' => false, 'message' => "Unit [#{$asset->no_aset}] masih dalam proses registrasi/verifikasi ({$asset->status})."], 422);
                }

                if (Schema::hasTable('master_lending_units')) {
                    $inLending = DB::table('master_lending_units')
                        ->where('aset_id', $id)->where('status', '!=', 'nonaktif')->exists();
                    if ($inLending) {
                        return response()->json(['success' => false, 'message' => "Unit [#{$asset->no_aset}] sedang terdaftar aktif di Lending Pool. Lepas unit terlebih dahulu."], 422);
                    }
                }

                if (Schema::hasTable('assignments')) {
                    $hasActiveTask = Assignment::where('aset_id', $id)
                        ->whereIn('status', ['dipinjamkan', 'ditugaskan', 'menunggu_approval', 'menunggu_verifikasi', 'dalam_distribusi'])
                        ->exists();
                    if ($hasActiveTask) {
                        return response()->json(['success' => false, 'message' => "Unit [#{$asset->no_aset}] memiliki penugasan atau distribusi yang sedang berjalan."], 422);
                    }
                }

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
                        'catatan'           => 'Diubah dari Inventory (Mobile)',
                        'actor_id'          => $user->id,
                        'actor_nama'        => $actorWithRole,
                        'created_at'        => now(),
                        'updated_at'        => now(),
                    ]);
                }

                if (Schema::hasTable('perpindahan_aset')) {
                    $resetData = [];
                    if (Schema::hasColumn('perpindahan_aset', 'direset_at'))        $resetData['direset_at'] = now();
                    if (Schema::hasColumn('perpindahan_aset', 'direset_oleh'))      $resetData['direset_oleh'] = $actorWithRole;
                    if (Schema::hasColumn('perpindahan_aset', 'keterangan_reset'))  $resetData['keterangan_reset'] = "Unit ditandai {$labelTarget} dari Inventory Aset.";

                    if (!empty($resetData) && Schema::hasColumn('perpindahan_aset', 'direset_at')) {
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

                return response()->json([
                    'success' => true,
                    'message' => "Unit [#{$asset->no_aset}] telah berhasil ditandai sebagai {$labelTarget}.",
                ]);
            });
        } catch (ModelNotFoundException $e) {
            return response()->json(['success' => false, 'message' => 'Aset tidak ditemukan.'], 404);
        }
    }

    // ──────────────────────────────────────────────────────────
    // 6. ROLLBACK DISPOSISI
    // ──────────────────────────────────────────────────────────

    /** Rollback MURNI ke status sebelum aset ditandai Terjual / Liquidated. */
    public function prosesRollback(Request $request, int $id): JsonResponse
    {
        $user     = Auth::user();
        $userRole = strtolower((string) ($user->role ?? ''));

        if (!in_array($userRole, ['officer', 'supervisor', 'admin'], true)) {
            return response()->json(['success' => false, 'message' => 'Akses ditolak! Anda tidak memiliki wewenang memproses rollback.'], 403);
        }

        $request->validate([
            'alasan_rollback' => 'required|string|max:500',
        ], [
            'alasan_rollback.required' => 'Alasan pembatalan (rollback) wajib diisi.',
        ]);

        try {
            return DB::transaction(function () use ($request, $id, $user, $userRole) {
                $asset = Aset::lockForUpdate()->findOrFail($id);

                $statusLama    = strtolower((string) $asset->status);
                $disposisiLama = strtolower((string) $asset->disposisi);

                if (!in_array($statusLama, ['dijual', 'liquidated'], true) && !in_array($disposisiLama, ['dijual', 'liquidated'], true)) {
                    return response()->json(['success' => false, 'message' => "Unit [#{$asset->no_aset}] tidak dalam status Terjual atau Liquidated."], 422);
                }

                $targetStatus = 'ready';
                if (Schema::hasTable('aset_disposisi')) {
                    $lastDisposisi = DB::table('aset_disposisi')
                        ->where('aset_id', $id)
                        ->whereIn('disposisi_sesudah', ['dijual', 'liquidated'])
                        ->latest('id')
                        ->first();

                    if ($lastDisposisi && !empty($lastDisposisi->disposisi_sebelum)) {
                        $targetStatus = strtolower(trim($lastDisposisi->disposisi_sebelum));
                    }
                }

                $labelStatusLama = ($statusLama === 'liquidated' || $disposisiLama === 'liquidated') ? 'Liquidated' : 'Terjual';
                $alasan          = trim($request->alasan_rollback);
                $namaPelaku      = $user->nama ?? $user->name ?? 'User';
                $actorWithRole   = "{$namaPelaku} ({$userRole})";

                // ── OFFICER: AJUKAN PERMOHONAN ──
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
                        ['attributes' => [
                            'no_aset'         => $asset->no_aset,
                            'status_saat_ini' => strtoupper($statusLama),
                            'target_status'   => strtoupper($targetStatus),
                            'pemohon'         => $namaPelaku,
                            'alasan'          => $alasan,
                            'status_approval' => 'PENDING',
                        ]]
                    );

                    $approvers = User::whereIn('role', ['supervisor', 'admin'])->whereNotNull('no_telepon')->get();
                    foreach ($approvers as $sv) {
                        $this->kirimWa(
                            $sv->no_telepon,
                            "*PERMOHONAN ROLLBACK ASET MASUK*\n\n" .
                            "Halo *{$sv->nama}*,\n" .
                            "Officer *{$namaPelaku}* mengajukan rollback aset:\n" .
                            "No Accounting: *#{$asset->no_aset}*\n" .
                            "No SAP: *{$asset->no_sap}*\n" .
                            "Status Saat Ini: *{$labelStatusLama}*\n" .
                            "Status Sebelumnya: *" . strtoupper($targetStatus) . "*\n" .
                            "Alasan: _{$alasan}_\n\n" .
                            "Mohon login ke sistem untuk menyetujui atau menolak permohonan ini."
                        );
                    }

                    return response()->json([
                        'success' => true,
                        'pending' => true,
                        'message' => "Pengajuan rollback unit [#{$asset->no_aset}] ke status sebelumnya (" . strtoupper($targetStatus) . ") berhasil dikirim. Notifikasi WhatsApp telah diteruskan ke Admin & Supervisor.",
                    ]);
                }

                // ── ADMIN / SUPERVISOR: DIRECT ROLLBACK ──
                $targetDisposisi = ($targetStatus === 'ready') ? 'siap_distribusi' : 'ditahan';
                $isSiap          = in_array($targetStatus, ['ready', 'siap_distribusi'], true) ? 1 : 0;

                $asset->update([
                    'status'             => $targetStatus,
                    'disposisi'          => $targetDisposisi,
                    'is_siap_distribusi' => $isSiap,
                ]);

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
                    "Pembatalan status {$labelStatusLama} (Direct Rollback). Unit dikembalikan persis ke status sebelumnya: " . strtoupper($targetStatus) . " oleh {$actorWithRole}. Alasan: {$alasan}"
                );

                $this->rekamActivityLogAset(
                    'updated',
                    "Rollback langsung status aset [#{$asset->no_aset}] dari {$labelStatusLama} kembali ke status sebelumnya (" . strtoupper($targetStatus) . ")",
                    $asset->id,
                    [
                        'old'        => ['status' => strtoupper($statusLama), 'disposisi' => strtoupper($disposisiLama ?: '—')],
                        'attributes' => ['status' => strtoupper($targetStatus), 'disposisi' => strtoupper($targetDisposisi), 'alasan' => $alasan, 'eksekutor' => $namaPelaku],
                    ]
                );

                return response()->json([
                    'success' => true,
                    'pending' => false,
                    'message' => "Berhasil! Status unit [#{$asset->no_aset}] telah di-rollback kembali ke status sebelumnya (" . strtoupper($targetStatus) . ").",
                ]);
            });
        } catch (ModelNotFoundException $e) {
            return response()->json(['success' => false, 'message' => 'Aset tidak ditemukan.'], 404);
        }
    }

    /** Admin / Supervisor menyetujui atau menolak permohonan rollback dari Officer. */
    public function approveRollback(Request $request, int $id): JsonResponse
    {
        $user     = Auth::user();
        $userRole = strtolower((string) ($user->role ?? ''));

        if (!in_array($userRole, ['admin', 'supervisor'], true)) {
            return response()->json(['success' => false, 'message' => 'Akses ditolak! Hanya Admin atau Supervisor yang dapat menyetujui permohonan.'], 403);
        }

        $request->validate([
            'keputusan' => 'required|in:setuju,tolak',
            'catatan'   => 'nullable|string|max:500',
        ]);

        try {
            return DB::transaction(function () use ($request, $id, $user) {
                $asset = Aset::lockForUpdate()->findOrFail($id);

                $pendingRequest = DB::table('aset_disposisi')
                    ->where('aset_id', $id)
                    ->where('status_approval', 'pending')
                    ->latest('id')
                    ->first();

                if (!$pendingRequest) {
                    return response()->json(['success' => false, 'message' => 'Tidak ada pengajuan rollback yang berstatus pending untuk unit ini.'], 422);
                }

                $namaAdmin       = $user->nama ?? $user->name ?? 'Admin';
                $labelStatusLama = strtoupper((string) $asset->status);
                $pemohon         = User::find($pendingRequest->requested_by);
                $catatanLama     = (string) ($pendingRequest->catatan ?? '');

                if ($request->keputusan === 'setuju') {
                    $targetStatus    = $pendingRequest->target_status ?: 'ready';
                    $targetDisposisi = ($targetStatus === 'ready') ? 'siap_distribusi' : 'ditahan';
                    $isSiap          = in_array($targetStatus, ['ready', 'siap_distribusi'], true) ? 1 : 0;

                    $asset->update([
                        'status'             => $targetStatus,
                        'disposisi'          => $targetDisposisi,
                        'is_siap_distribusi' => $isSiap,
                    ]);

                    // Catatan digabung di PHP (bukan DB::raw) supaya aman dari injeksi SQL
                    DB::table('aset_disposisi')->where('id', $pendingRequest->id)->update([
                        'status_approval'   => 'approved',
                        'disposisi_sesudah' => $targetDisposisi,
                        'catatan'           => $catatanLama . " | Disetujui oleh {$namaAdmin}",
                        'updated_at'        => now(),
                    ]);

                    $this->rekamLog(
                        $asset->id,
                        'rollback_approved',
                        "Admin {$namaAdmin} MENYETUJUI pengajuan rollback. Status unit [#{$asset->no_aset}] dipulihkan kembali ke status sebelumnya: " . strtoupper($targetStatus) . ". Catatan: " . ($request->catatan ?: 'ACC')
                    );

                    $this->rekamActivityLogAset(
                        'updated',
                        "Admin {$namaAdmin} menyetujui rollback status unit [#{$asset->no_aset}] kembali ke status sebelumnya: " . strtoupper($targetStatus),
                        $asset->id,
                        ['old' => ['status' => $labelStatusLama], 'attributes' => ['status' => strtoupper($targetStatus), 'approved_by' => $namaAdmin]]
                    );

                    if ($pemohon && $pemohon->no_telepon) {
                        $this->kirimWa(
                            $pemohon->no_telepon,
                            "*PENGAJUAN ROLLBACK DISETUJUI*\n\n" .
                            "Halo *{$pemohon->nama}*,\n" .
                            "Pengajuan rollback aset Anda (#{$asset->no_aset}) telah *DISETUJUI* oleh Admin *{$namaAdmin}*.\n" .
                            "Status unit kini resmi dikembalikan ke status sebelumnya: *" . strtoupper($targetStatus) . "*."
                        );
                    }

                    return response()->json([
                        'success' => true,
                        'message' => "Pengajuan rollback disetujui. Unit resmi dipulihkan ke status sebelumnya (" . strtoupper($targetStatus) . ").",
                    ]);
                }

                // ── TOLAK ──
                $catatanTolak = $request->catatan ?: 'Ditolak';

                DB::table('aset_disposisi')->where('id', $pendingRequest->id)->update([
                    'status_approval' => 'rejected',
                    'catatan'         => $catatanLama . " | Ditolak oleh {$namaAdmin}: {$catatanTolak}",
                    'updated_at'      => now(),
                ]);

                $this->rekamLog(
                    $asset->id,
                    'rollback_rejected',
                    "Admin {$namaAdmin} MENOLAK pengajuan rollback unit [#{$asset->no_aset}]. Catatan: {$catatanTolak}"
                );

                $this->rekamActivityLogAset(
                    'updated',
                    "Admin {$namaAdmin} MENOLAK pengajuan rollback unit [#{$asset->no_aset}]",
                    $asset->id,
                    ['old' => ['status' => $labelStatusLama], 'attributes' => ['status_approval' => 'REJECTED', 'rejected_by' => $namaAdmin, 'catatan' => $catatanTolak]]
                );

                if ($pemohon && $pemohon->no_telepon) {
                    $this->kirimWa(
                        $pemohon->no_telepon,
                        "*PENGAJUAN ROLLBACK DITOLAK*\n\n" .
                        "Halo *{$pemohon->nama}*,\n" .
                        "Pengajuan rollback aset Anda (#{$asset->no_aset}) telah *DITOLAK* oleh Admin *{$namaAdmin}*.\n" .
                        "Catatan: \"{$catatanTolak}\"."
                    );
                }

                return response()->json([
                    'success' => true,
                    'message' => "Pengajuan rollback ditolak. Status unit tetap {$labelStatusLama}.",
                ]);
            });
        } catch (ModelNotFoundException $e) {
            return response()->json(['success' => false, 'message' => 'Aset tidak ditemukan.'], 404);
        }
    }
}