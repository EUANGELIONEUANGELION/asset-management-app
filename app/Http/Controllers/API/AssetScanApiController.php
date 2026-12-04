<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Controllers\MasterAssetController;
use App\Models\Aset;
use App\Models\MasterAssetCategory;
use App\Models\MasterBrand;
use App\Models\MasterPtPemilik;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class AssetScanApiController extends Controller
{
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
            } catch (\Throwable $e) {
            }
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
            if ($d->y > 0) $potong[] = $d->y . ' thn';
            if ($d->m > 0) $potong[] = $d->m . ' bln';
            if ($d->y === 0) $potong[] = $d->d . ' hr';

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

    private function normalisasiKondisi(?string $kondisi): ?string
    {
        if ($kondisi === null || trim($kondisi) === '') return null;
        return match (strtolower(trim($kondisi))) {
            'baru', 'baik', 'aman'                          => 'aman',
            'rusak_ringan', 'rusak_berat', 'dengan_catatan' => 'dengan_catatan',
            default                                         => 'dengan_catatan',
        };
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

    /**
     * Pencarian dinamis aset dari hasil scan kamera QR/Barcode ATAU ketik manual
     */
    public function scan(Request $request): JsonResponse
    {
        $rawKode = trim((string) $request->query('kode', $request->query('q', '')));
        if ($rawKode === '') {
            return response()->json(['success' => false, 'message' => 'Kata kunci atau kode barcode/QR kosong.'], 422);
        }

        $kode = $rawKode;
        if (filter_var($kode, FILTER_VALIDATE_URL)) {
            $path     = parse_url($kode, PHP_URL_PATH);
            $segments = array_values(array_filter(explode('/', (string) $path)));
            if (!empty($segments)) {
                $kode = end($segments);
            }
        }

        $lower = strtolower($kode);

        // 1. Exact Match
        $exactMatches = Aset::where(function ($q) use ($lower) {
            $q->whereRaw('LOWER(TRIM(rfid_code)) = ?', [$lower])
              ->orWhereRaw('LOWER(TRIM(no_aset)) = ?', [$lower])
              ->orWhereRaw('LOWER(TRIM(no_sap)) = ?', [$lower])
              ->orWhereRaw('LOWER(TRIM(hostname)) = ?', [$lower])
              ->orWhereRaw('LOWER(TRIM(nomor_garansi)) = ?', [$lower])
              ->orWhereRaw('LOWER(TRIM(nomor_dokumen)) = ?', [$lower]);
        })->get();

        if ($exactMatches->count() === 1) {
            $res = $this->show($exactMatches->first()->id)->getData(true);
            $res['mode'] = 'single';
            return response()->json($res);
        }

        // 2. Dynamic Multi-Column Search
        $like = '%' . $kode . '%';
        $matches = Aset::with(['attributes', 'ptPemilik'])
            ->where(function ($q) use ($like) {
                $q->where('rfid_code', 'like', $like)
                  ->orWhere('no_aset', 'like', $like)
                  ->orWhere('no_sap', 'like', $like)
                  ->orWhere('hostname', 'like', $like)
                  ->orWhere('nomor_garansi', 'like', $like)
                  ->orWhere('nomor_dokumen', 'like', $like)
                  ->orWhereHas('attributes', function ($qa) use ($like) {
                      $qa->whereIn('attribute_name', [
                          'brand', 'tipe', 'jenis', 'kategori',
                          'serial_number', 'no_serial', 'nomor_ppa',
                          'nama_pengguna', 'departemen', 'sub_departemen',
                          'lokasi_ruang', 'ruangan', 'ip_address', 'mac_address',
                      ])->where('attribute_value', 'like', $like);
                  });

                if (Schema::hasTable('perpindahan_aset')) {
                    $q->orWhereIn('id', function ($sub) use ($like) {
                        $sub->select('aset_id')
                            ->from('perpindahan_aset')
                            ->where('nama_penerima', 'like', $like)
                            ->orWhere('departemen', 'like', $like)
                            ->orWhere('sub_departemen', 'like', $like)
                            ->orWhere('lokasi_ruang', 'like', $like);
                    });
                }
            })
            ->orderByDesc('id')
            ->limit(25)
            ->get();

        if ($matches->isEmpty()) {
            return response()->json([
                'success' => false,
                'message' => "Tidak ditemukan aset yang cocok dengan [{$kode}].",
            ], 404);
        }

        if ($matches->count() === 1) {
            $res = $this->show($matches->first()->id)->getData(true);
            $res['mode'] = 'single';
            return response()->json($res);
        }

        $items = $matches->map(function (Aset $a) {
            $attrs = $a->attributes
                ? $a->attributes->pluck('attribute_value', 'attribute_name')->toArray()
                : [];

            $namaBarang = trim(($attrs['brand'] ?? '') . ' ' . ($attrs['tipe'] ?? ''));
            if ($namaBarang === '') {
                $namaBarang = $attrs['jenis'] ?? ($attrs['kategori'] ?? 'Perangkat IT');
            }

            return [
                'id'              => $a->id,
                'no_aset'         => $a->no_aset ?? '—',
                'no_sap'          => $a->no_sap ?? '—',
                'rfid_code'       => $a->rfid_code ?? '—',
                'hostname'        => $a->hostname ?? '—',
                'nama_barang'     => $namaBarang,
                'pt_pemilik_nama' => $a->ptPemilik?->nama_pt ?? '—',
                'status'          => strtolower((string) $a->status),
                'pemakai'         => $attrs['nama_pengguna'] ?? '—',
                'departemen'      => $attrs['departemen'] ?? '—',
            ];
        })->values();

        return response()->json([
            'success' => true,
            'mode'    => 'multiple',
            'items'   => $items,
        ]);
    }

    /**
     * Detail lengkap aset selaras 100% dengan MasterAssetController@show di web:
     * Identitas, Usia, Spesifikasi, Foto Dokumentasi, Riwayat Preventive, Servis,
     * Distribusi/Mutasi, Penarikan/Pindah Aset, Peminjaman, Audit Log, & Rollback.
     */
    public function show($id): JsonResponse
    {
        $asset = Aset::with(['creator', 'ptPemilik'])->findOrFail($id);

        $rawAttrs = DB::table('asset_attributes')
            ->where('aset_id', $id)
            ->whereNotIn('attribute_name', ['catatan_supervisor'])
            ->get();

        $attrsMap = $rawAttrs->pluck('attribute_value', 'attribute_name')->toArray();

        $tglBeli        = $this->ambilTanggalBeli($asset, $attrsMap, $this->kolomTanggalBeli($asset->getTable()));
        $tahunRaw       = $attrsMap['tahun_pembelian'] ?? ($attrsMap['tahun_perolehan'] ?? ($asset->tahun_pembelian ?? null));
        $tahunAttr      = (is_numeric($tahunRaw) && (int) $tahunRaw > 1900) ? (int) $tahunRaw : null;
        $usia           = $this->hitungUsia($tglBeli, $tahunAttr);
        $tahunPerolehan = $tglBeli ? $tglBeli->year : $tahunAttr;

        // Mutasi aktif terbaru
        $distAktif = null;
        if (Schema::hasTable('perpindahan_aset')) {
            $q = DB::table('perpindahan_aset')->where('aset_id', $id);
            if (Schema::hasColumn('perpindahan_aset', 'direset_at')) {
                $distAktif = (clone $q)->whereNull('direset_at')->orderByDesc('id')->first();
            }
            $distAktif ??= $q->orderByDesc('id')->first();
        }

        $pemakai = $distAktif->nama_penerima ?? ($attrsMap['nama_pengguna'] ?? '—');
        $divisi  = $distAktif->departemen ?? ($attrsMap['departemen'] ?? ($attrsMap['divisi'] ?? '—'));
        $subDept = $distAktif->sub_departemen ?? ($attrsMap['sub_departemen'] ?? '');
        $lokasi  = $distAktif->lokasi_ruang ?? ($attrsMap['lokasi_ruang'] ?? '—');
        $ruangan = $distAktif->ruangan ?? ($attrsMap['ruangan'] ?? '');

        $spesifikasi = [];
        foreach ($rawAttrs as $att) {
            $nilai = $att->attribute_value;
            $namaAttr = strtolower(trim($att->attribute_name));

            if ($namaAttr === 'tanggal_pembelian' && $nilai) {
                try {
                    $nilai = Carbon::parse($nilai)->format('d/m/Y');
                } catch (\Throwable $e) {
                }
            }

            if ($distAktif) {
                if ($namaAttr === 'nama_pengguna' && !empty($distAktif->nama_penerima)) {
                    $nilai = $distAktif->nama_penerima;
                } elseif (in_array($namaAttr, ['departemen', 'divisi'], true) && !empty($distAktif->departemen)) {
                    $nilai = $distAktif->departemen;
                } elseif (in_array($namaAttr, ['sub_departemen', 'sub_dept'], true) && !empty($distAktif->sub_departemen)) {
                    $nilai = $distAktif->sub_departemen;
                } elseif ($namaAttr === 'lokasi_ruang' && !empty($distAktif->lokasi_ruang)) {
                    $nilai = $distAktif->lokasi_ruang;
                } elseif ($namaAttr === 'ruangan' && !empty($distAktif->ruangan)) {
                    $nilai = $distAktif->ruangan;
                }
            }

            $spesifikasi[] = [
                'key'   => $att->attribute_name,
                'label' => $this->mapSpekLabel($att->attribute_name),
                'value' => $nilai,
            ];
        }

        // 1. Foto Dokumentasi
        $fotos = DB::table('dokumentasi_aset')
            ->where('aset_id', $id)
            ->orderByDesc('id')
            ->get(['url_foto', 'kondisi', 'keterangan', 'created_at', 'jenis_dokumentasi'])
            ->map(function ($f) {
                $f->full_url      = $f->url_foto ? asset('storage/' . ltrim($f->url_foto, '/')) : null;
                $f->kondisi_label = ($this->normalisasiKondisi($f->kondisi) === 'aman') ? 'Aman' : 'Dengan Catatan';
                $f->formatted_time = $f->created_at ? Carbon::parse($f->created_at)->format('d M Y H:i') : '—';
                return $f;
            })->values();

        // 2. Riwayat Preventive Maintenance
        $riwayatPreventif = collect();
        if (Schema::hasTable('preventif_records')) {
            $riwayatPreventif = DB::table('preventif_records')
                ->where('aset_id', $id)
                ->orderByDesc('tanggal_pelaksanaan')
                ->orderByDesc('id')
                ->get();

            $recordIds = $riwayatPreventif->pluck('id')->toArray();
            $preventifItems = Schema::hasTable('preventif_record_items') && !empty($recordIds)
                ? DB::table('preventif_record_items')
                    ->whereIn('preventif_record_id', $recordIds)
                    ->get()
                    ->groupBy('preventif_record_id')
                : collect();

            $riwayatPreventif = $riwayatPreventif->map(function ($pr) use ($preventifItems) {
                $items = $preventifItems->get($pr->id, collect());
                $pr->status       = $pr->status ?? 'selesai';
                $pr->total_items  = $items->count();
                $pr->repair_count = $items->where('status_cek', 'repair')->count();
                return $pr;
            })->values();
        }

        // 3. Riwayat Servis / Perbaikan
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
                ->get()
                ->map(function ($sr) {
                    $sr->formatted_date = !empty($sr->created_at)
                        ? Carbon::parse($sr->created_at)->format('d M Y H:i')
                        : '—';
                    return $sr;
                })->values();
        }

        // 4. Riwayat Distribusi / Mutasi Pemegang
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
                ->get()
                ->map(function ($d) {
                    $d->formatted_date = !empty($d->created_at)
                        ? Carbon::parse($d->created_at)->format('d M Y H:i')
                        : '—';
                    return $d;
                })->values();
        }

        // 5. Riwayat Penarikan / Pindah Aset
        $riwayatPenarikan = collect();
        if (Schema::hasTable('pindah_aset')) {
            $riwayatPenarikan = DB::table('pindah_aset')
                ->leftJoin('users as spv', 'pindah_aset.supervisor_id', '=', 'spv.id')
                ->where('pindah_aset.aset_id', $id)
                ->select('pindah_aset.*', 'spv.nama as nama_spv')
                ->orderByDesc('pindah_aset.id')
                ->get();

            $pindahIds = $riwayatPenarikan->pluck('id')->toArray();
            $dokPindah = !empty($pindahIds)
                ? DB::table('dokumentasi_aset')
                    ->whereIn('perpindahan_id', $pindahIds)
                    ->where('jenis_dokumentasi', 'perpindahan')
                    ->get()
                    ->keyBy('perpindahan_id')
                : collect();

            $riwayatPenarikan = $riwayatPenarikan->map(function ($rp) use ($dokPindah) {
                $dokItem = $dokPindah->get($rp->id);
                $rawKond = $dokItem->kondisi ?? ($rp->kondisi_akhir ?? 'aman');
                $rp->kondisi_label   = ($this->normalisasiKondisi($rawKond) === 'aman') ? 'Aman' : 'Dengan Catatan';
                $rp->catatan_kondisi = $dokItem->keterangan ?? ($rp->keterangan_lapangan ?? null);
                $rp->formatted_date  = !empty($rp->created_at)
                    ? Carbon::parse($rp->created_at)->format('d M Y H:i')
                    : '—';
                return $rp;
            })->values();
        }

        // 6. Riwayat Peminjaman Device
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
                ->get()
                ->map(function ($pm) {
                    $pm->tgl_mulai_fmt   = !empty($pm->tanggal_mulai) ? Carbon::parse($pm->tanggal_mulai)->format('d/m/Y') : '—';
                    $pm->tgl_selesai_fmt = !empty($pm->tanggal_selesai) ? Carbon::parse($pm->tanggal_selesai)->format('d/m/Y') : '—';
                    return $pm;
                })->values();
        }

        // 7. Audit / Activity Logs
        $auditLogs = Schema::hasTable('assignment_revision_logs')
            ? DB::table('assignment_revision_logs')
                ->leftJoin('users', 'assignment_revision_logs.actor_id', '=', 'users.id')
                ->where('assignment_revision_logs.aset_id', $id)
                ->select('assignment_revision_logs.*', 'users.nama as nama_aktor')
                ->orderByDesc('assignment_revision_logs.created_at')
                ->get()
                ->map(function ($lg) {
                    $lg->formatted_time = !empty($lg->created_at)
                        ? Carbon::parse($lg->created_at)->format('d M Y H:i')
                        : '—';
                    $lg->actor_display = $lg->actor_nama ?: ($lg->nama_aktor ?: 'Sistem');
                    return $lg;
                })->values()
            : collect();

        $pendingRollback = Schema::hasTable('aset_disposisi')
            ? DB::table('aset_disposisi')
                ->leftJoin('users', 'aset_disposisi.requested_by', '=', 'users.id')
                ->where('aset_disposisi.aset_id', $id)
                ->where('aset_disposisi.status_approval', 'pending')
                ->select('aset_disposisi.*', 'users.nama as nama_pemohon')
                ->latest('aset_disposisi.id')
                ->first()
            : null;

        return response()->json([
            'success' => true,
            'data'    => [
                'aset' => [
                    'id'                 => $asset->id,
                    'no_aset'            => $asset->no_aset,
                    'no_sap'             => $asset->no_sap,
                    'rfid_code'          => $asset->rfid_code,
                    'hostname'           => $asset->hostname,
                    'nomor_garansi'      => $asset->nomor_garansi,
                    'nomor_dokumen'      => $asset->nomor_dokumen,
                    'pt_pemilik_id'      => $asset->pt_pemilik_id,
                    'pt_pemilik_nama'    => $asset->ptPemilik?->nama_pt ?? '—',
                    'creator_nama'       => $asset->creator?->nama ?? ($asset->creator?->name ?? '—'),
                    'status'             => strtolower((string) $asset->status),
                    'disposisi'          => strtolower((string) ($asset->disposisi ?? '')),
                    'is_siap_distribusi' => (bool) $asset->is_siap_distribusi,
                    'jenis'              => $attrsMap['jenis'] ?? ($attrsMap['kategori'] ?? ''),
                    'brand'              => $attrsMap['brand'] ?? '',
                    'tipe'               => $attrsMap['tipe'] ?? '',
                    'kondisi'            => $attrsMap['kondisi'] ?? 'aman',
                    'keterangan'         => $attrsMap['keterangan'] ?? '',
                    'tanggal_pembelian'  => $tglBeli ? $tglBeli->format('d/m/Y') : ($attrsMap['tanggal_pembelian'] ?? ''),
                    'tahun_perolehan'    => $tahunPerolehan,
                    'usia'               => $usia,
                    'pemakai'            => $pemakai,
                    'divisi'             => $divisi,
                    'sub_departemen'     => $subDept,
                    'lokasi'             => $lokasi,
                    'ruangan'            => $ruangan,
                ],
                'spesifikasi'        => $spesifikasi,
                'fotos'              => $fotos,
                'riwayat_preventif'  => $riwayatPreventif,
                'riwayat_servis'     => $riwayatServis,
                'riwayat_distribusi' => $riwayatDistribusi,
                'riwayat_penarikan'  => $riwayatPenarikan,
                'riwayat_peminjaman' => $riwayatPeminjaman,
                'audit_logs'         => $auditLogs,
                'pending_rollback'   => $pendingRollback,
                'master_options'     => [
                    'pt_pemilik' => MasterPtPemilik::where('is_active', true)->orderBy('nama_pt')->get(['id', 'nama_pt']),
                    'kategori'   => MasterAssetCategory::where('is_active', true)->orderBy('kode')->pluck('kode'),
                    'brand'      => MasterBrand::where('is_active', true)->orderBy('nama_brand')->pluck('nama_brand'),
                ],
            ],
        ]);
    }

    public function update(Request $request, $id): JsonResponse
    {
        app(MasterAssetController::class)->update($request, $id);
        if (session('toast_error')) {
            return response()->json(['success' => false, 'message' => session('toast_error')], 403);
        }
        return response()->json(['success' => true, 'message' => session('toast_success') ?? 'Data aset diperbarui.']);
    }

    public function tandaiTerjual($id): JsonResponse
    {
        app(MasterAssetController::class)->tandaiTerjual($id);
        if (session('toast_error')) {
            return response()->json(['success' => false, 'message' => session('toast_error')], 422);
        }
        return response()->json(['success' => true, 'message' => session('toast_success') ?? 'Aset ditandai Terjual.']);
    }

    public function tandaiLiquidated($id): JsonResponse
    {
        app(MasterAssetController::class)->tandaiLiquidated($id);
        if (session('toast_error')) {
            return response()->json(['success' => false, 'message' => session('toast_error')], 422);
        }
        return response()->json(['success' => true, 'message' => session('toast_success') ?? 'Aset ditandai Liquidated.']);
    }

    public function prosesRollback(Request $request, int $id): JsonResponse
    {
        app(MasterAssetController::class)->prosesRollback($request, $id);
        if (session('toast_error')) {
            return response()->json(['success' => false, 'message' => session('toast_error')], 422);
        }
        return response()->json(['success' => true, 'message' => session('toast_success') ?? 'Rollback berhasil diproses.']);
    }

    public function approveRollback(Request $request, int $id): JsonResponse
    {
        app(MasterAssetController::class)->approveRollback($request, $id);
        if (session('toast_error')) {
            return response()->json(['success' => false, 'message' => session('toast_error')], 422);
        }
        return response()->json([
            'success' => true,
            'message' => session('toast_success') ?? session('toast_warning') ?? 'Keputusan rollback disimpan.',
        ]);
    }

    public function getFormChecklist($asetId): JsonResponse
    {
        $aset = Aset::with(['attributes', 'ptPemilik'])->findOrFail($asetId);
        $status = strtolower((string) $aset->status);
        $disp   = strtolower((string) ($aset->disposisi ?? ''));

        if (in_array($status, ['dijual', 'liquidated'], true) || in_array($disp, ['dijual', 'liquidated'], true)) {
            return response()->json([
                'success' => false,
                'message' => "Unit [{$aset->no_aset}] sudah berstatus final ({$status}) dan tidak dapat dilakukan preventive.",
            ], 403);
        }

        $detail = $this->show($asetId)->getData(true)['data']['aset'];

        $checklists = DB::table('master_preventive_table')
            ->where('is_active', true)
            ->orderBy('urutan', 'asc')
            ->get()
            ->groupBy('task')
            ->map(fn($items, $task) => [
                'task'  => $task,
                'items' => $items->map(fn($it) => [
                    'id'        => (int) $it->id,
                    'deskripsi' => $it->deskripsi,
                ])->values(),
            ])
            ->values();

        return response()->json([
            'success' => true,
            'data'    => [
                'aset'       => $detail,
                'checklists' => $checklists,
                'today'      => Carbon::today()->toDateString(),
            ],
        ]);
    }

    public function storeChecklist(Request $request): JsonResponse
    {
        $request->validate([
            'aset_id'             => 'required|exists:aset,id',
            'pemakai_nama'        => 'required|string',
            'departemen'          => 'required|string',
            'lokasi_ruang'        => 'required|string',
            'tanggal_pelaksanaan' => 'required|date',
            'check'               => 'required|array',
            'check.*'             => 'required|in:ok,repair,na',
            'catatan_kondisi'     => 'nullable|string|max:1000',
        ]);

        $recordId = DB::transaction(function () use ($request) {
            $aset = DB::table('aset')->where('id', $request->aset_id)->lockForUpdate()->first();
            if ($aset && (in_array(strtolower($aset->status ?? ''), ['dijual', 'liquidated'], true)
                || in_array(strtolower($aset->disposisi ?? ''), ['dijual', 'liquidated'], true))) {
                abort(422, "Unit [{$aset->no_aset}] sudah berstatus final (Terjual/Liquidated).");
            }

            $id = DB::table('preventif_records')->insertGetId([
                'aset_id'             => $request->aset_id,
                'no_dokumen'          => null,
                'no_ref'              => '2100208103.C.11.01.005.F04',
                'pemakai_nama'        => trim($request->pemakai_nama),
                'departemen'          => trim($request->departemen),
                'lokasi_ruang'        => trim($request->lokasi_ruang),
                'tanggal_pelaksanaan' => $request->tanggal_pelaksanaan,
                'catatan_kondisi'     => $request->catatan_kondisi,
                'status'              => 'selesai',
                'teknisi_id'          => Auth::id(),
                'teknisi_nama'        => Auth::user()->nama ?? Auth::user()->name ?? 'Teknisi TS',
                'created_at'          => now(),
                'updated_at'          => now(),
            ]);

            $masterItems = DB::table('master_preventive_table')
                ->whereIn('id', array_keys($request->check))
                ->get()
                ->keyBy('id');

            foreach ($request->check as $itemId => $statusCek) {
                if (isset($masterItems[$itemId])) {
                    DB::table('preventif_record_items')->insert([
                        'preventif_record_id' => $id,
                        'task'                => $masterItems[$itemId]->task,
                        'deskripsi'           => $masterItems[$itemId]->deskripsi,
                        'status_cek'          => $statusCek,
                        'created_at'          => now(),
                        'updated_at'          => now(),
                    ]);
                }
            }

            $noAsetTeks = $aset->no_aset ?? $aset->rfid_code ?? '-';
            $actorNama  = Auth::user()->nama ?? Auth::user()->name ?? 'Teknisi TS';
            if (Schema::hasTable('assignment_revision_logs')) {
                DB::table('assignment_revision_logs')->insert([
                    'assignment_id'    => null,
                    'aset_id'          => $request->aset_id,
                    'action_type'      => 'submit_preventif_checklist',
                    'actor_id'         => Auth::id(),
                    'actor_nama'       => $actorNama,
                    'progress_percent' => 100,
                    'catatan'          => "Preventive Maintenance (Mobile Scan) submit: Aset {$noAsetTeks} (Pemakai: {$request->pemakai_nama}) | Oleh: {$actorNama}.",
                    'created_at'       => now(),
                ]);
            }

            return $id;
        });

        return response()->json([
            'success'   => true,
            'message'   => 'Form Preventive Maintenance berhasil disimpan.',
            'record_id' => $recordId,
        ]);
    }
}