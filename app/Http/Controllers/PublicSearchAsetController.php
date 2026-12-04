<?php

namespace App\Http\Controllers;

use App\Models\Aset;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

class PublicSearchAsetController extends Controller
{
    public function index()
    {
        return view('public.search_aset');
    }

    // ─────────────────────────────────────────────────────────────────────
    // HELPER
    // ─────────────────────────────────────────────────────────────────────

    /** Format tanggal; nilai kosong/invalid menjadi "—". */
    private function tgl($value, string $format = 'd/m/Y'): string
    {
        $ts = $value ? strtotime((string) $value) : false;

        return $ts ? date($format, $ts) : '—';
    }

    /** "kondisi_akhir" → "KONDISI AKHIR"; nilai kosong menjadi "—". */
    private function label($value): string
    {
        return $value ? strtoupper(str_replace('_', ' ', (string) $value)) : '—';
    }

    /**
     * Jalankan satu bagian riwayat secara aman: tabel harus ada, dan bila query/map
     * gagal (kolom tidak ada, dll.) cukup dicatat di log — halaman tetap tampil
     * dengan bagian itu kosong, bukan error 500.
     */
    private function riwayat(string $table, string $nama, callable $fn): array
    {
        if (! Schema::hasTable($table)) {
            return [];
        }

        try {
            return collect($fn())->values()->all();
        } catch (\Throwable $e) {
            Log::warning("Riwayat '{$nama}' gagal dimuat: " . $e->getMessage());

            return [];
        }
    }

    /**
     * Resolusi penempatan, pemegang, departemen, dan lokasi fisik unit saat ini
     */
    private function resolveHolderData(Aset $aset): array
    {
        $namaPemakai = '';
        $departemen  = '';
        $subDept     = '';
        $lokasi      = '';
        $kontak      = '';

        // 1. Cek tabel distributions / distribution
        foreach (['distributions', 'distribution'] as $tblDist) {
            if (Schema::hasTable($tblDist)) {
                $dist = DB::table($tblDist)
                    ->where('aset_id', $aset->id)
                    ->orderByDesc('id')
                    ->first();

                if ($dist) {
                    if (!empty($dist->user_id_penerima) || !empty($dist->user_id) || !empty($dist->penerima_id)) {
                        $u = User::find($dist->user_id_penerima ?? $dist->user_id ?? $dist->penerima_id);
                        if ($u) {
                            $namaPemakai = $u->nama ?? $u->name ?? '';
                            $kontak      = $u->no_telepon ?? $u->telepon ?? '';
                        }
                    }
                    if (empty($namaPemakai)) {
                        $namaPemakai = $dist->nama_penerima ?? $dist->penerima ?? $dist->nama_pengguna ?? '';
                    }
                    $departemen = $dist->departemen_tujuan ?? $dist->departemen ?? $dist->dept ?? '';
                    $subDept    = $dist->sub_departemen_tujuan ?? $dist->sub_departemen ?? $dist->divisi ?? '';
                    $lokasi     = $dist->lokasi_tujuan ?? $dist->lokasi_ruang ?? $dist->lokasi ?? $dist->ruang ?? $dist->wilayah ?? '';

                    if (empty($kontak)) {
                        $kontak = $dist->no_telepon ?? $dist->kontak ?? $dist->telepon ?? '';
                    }
                    break;
                }
            }
        }

        // 2. Cek tabel perpindahan_aset
        if ((empty($namaPemakai) || empty($lokasi)) && Schema::hasTable('perpindahan_aset')) {
            $mutasi = DB::table('perpindahan_aset')
                ->where('aset_id', $aset->id)
                ->orderByDesc('id')
                ->first();

            if ($mutasi) {
                if (empty($namaPemakai)) {
                    if (!empty($mutasi->user_id_penerima) || !empty($mutasi->user_id)) {
                        $u = User::find($mutasi->user_id_penerima ?? $mutasi->user_id);
                        if ($u) {
                            $namaPemakai = $u->nama ?? $u->name ?? '';
                            if (empty($kontak)) $kontak = $u->no_telepon ?? $u->telepon ?? '';
                        }
                    }
                    if (empty($namaPemakai)) {
                        $namaPemakai = $mutasi->nama_penerima ?? $mutasi->penerima ?? $mutasi->nama_pengguna ?? '';
                    }
                }
                if (empty($departemen)) {
                    $departemen = $mutasi->departemen_tujuan ?? $mutasi->departemen ?? $mutasi->nama_departemen ?? '';
                }
                if (empty($subDept)) {
                    $subDept = $mutasi->sub_departemen_tujuan ?? $mutasi->sub_departemen ?? $mutasi->divisi ?? '';
                }
                if (empty($lokasi)) {
                    $lokasi = $mutasi->lokasi_tujuan ?? $mutasi->lokasi ?? $mutasi->nama_lokasi ?? $mutasi->lokasi_ruang ?? '';
                }
                if (empty($kontak)) {
                    $kontak = $mutasi->no_telepon ?? $mutasi->kontak ?? $mutasi->telepon ?? '';
                }
            }
        }

        // 3. Fallback atribut model aset
        if (empty($namaPemakai)) $namaPemakai = $aset->nama_pengguna ?? $aset->current_holder ?? $aset->pemegang ?? '';
        if (empty($departemen))  $departemen  = $aset->departemen ?? $aset->current_department ?? '';
        if (empty($subDept))     $subDept     = $aset->sub_departemen ?? $aset->divisi ?? '';
        if (empty($lokasi))      $lokasi      = $aset->lokasi ?? $aset->current_location ?? $aset->lokasi_ruang ?? '';

        // 4. Resolusi ID foreign key numerik ke nama asli
        if (is_numeric($departemen) && Schema::hasTable('master_departemen')) {
            $d = DB::table('master_departemen')->where('id', $departemen)->value('nama_departemen');
            if ($d) $departemen = $d;
        }
        if (is_numeric($subDept) && Schema::hasTable('master_sub_departemen')) {
            $s = DB::table('master_sub_departemen')->where('id', $subDept)->value('nama_sub_departemen');
            if ($s) $subDept = $s;
        }
        if (is_numeric($lokasi)) {
            if (Schema::hasTable('master_lokasi')) {
                $l = DB::table('master_lokasi')->where('id', $lokasi)->value('nama_lokasi')
                  ?? DB::table('master_lokasi')->where('id', $lokasi)->value('nama');
                if ($l) $lokasi = $l;
            } elseif (Schema::hasTable('master_wilayah')) {
                $l = DB::table('master_wilayah')->where('id', $lokasi)->value('nama_wilayah');
                if ($l) $lokasi = $l;
            }
        }

        return [
            'pemakai'    => $namaPemakai ?: 'Belum Ditetapkan',
            'departemen' => $departemen ?: 'Operasional',
            'sub_dept'   => $subDept,
            'lokasi'     => $lokasi ?: 'Gudang / Storage TS',
            'kontak'     => $kontak ?: '—',
        ];
    }

    // ─────────────────────────────────────────────────────────────────────
    // ENDPOINT
    // ─────────────────────────────────────────────────────────────────────

    /**
     * Endpoint live search untuk dropdown pencarian publik
     */
    public function search(Request $request): JsonResponse
    {
        $query = trim($request->get('q', ''));
        if (mb_strlen($query) < 2) {
            return response()->json([]);
        }

        $items = Aset::with(['attributes', 'ptPemilik', 'dokumentasi'])
            ->where(function ($q) use ($query) {
                $q->where('rfid_code', 'like', "%{$query}%")
                  ->orWhere('no_aset', 'like', "%{$query}%")
                  ->orWhere('no_sap', 'like', "%{$query}%")
                  ->orWhere('hostname', 'like', "%{$query}%")
                  ->orWhereHas('attributes', function ($qa) use ($query) {
                      $qa->whereIn('attribute_name', ['serial_number', 'no_serial', 'serial_no', 'brand', 'tipe'])
                         ->where('attribute_value', 'like', "%{$query}%");
                  });
            })
            ->limit(10)
            ->get()
            ->map(function ($aset) {
                $attrs = $aset->attributes ? $aset->attributes->mapWithKeys(
                    fn($a) => [strtolower(trim($a->attribute_name)) => $a->attribute_value]
                ) : collect();

                $brand = $attrs->get('brand', '');
                $tipe  = $attrs->get('tipe', '');
                $namaBarang = (!empty($brand) || !empty($tipe)) ? trim($brand . ' ' . $tipe) : ($aset->jenis_aset ?? 'Perangkat IT');

                $proc = $attrs->get('processor', $attrs->get('spec_processor', ''));
                $ram  = $attrs->get('ram', $attrs->get('spec_ram', ''));
                $disk = $attrs->get('storage', $attrs->get('spec_storage', $attrs->get('ssd', '')));
                $ringkasanSpek = array_filter([$proc, $ram ? $ram . ' RAM' : '', $disk]);

                $fotoDoc = $aset->dokumentasi->where('jenis_dokumentasi', 'input_aset')->first()?->url_foto;

                return [
                    'id'           => $aset->id,
                    'no_aset'      => $aset->no_aset,
                    'no_sap'       => $aset->no_sap ?? '—',
                    'rfid_code'    => $aset->rfid_code ?: ($aset->no_aset ?? '—'),
                    'hostname'     => $aset->hostname ?: '—',
                    'nama_barang'  => $namaBarang,
                    'kategori'     => strtoupper($attrs->get('jenis', $attrs->get('kategori', $aset->jenis_aset ?? 'HARDWARE'))),
                    'pt_pemilik'   => $aset->ptPemilik?->nama_pt ?? 'PT Wismilak',
                    'spek_ringkas' => !empty($ringkasanSpek) ? implode(' • ', $ringkasanSpek) : 'Hardware Unit',
                    'status_aset'  => $this->label($aset->status),
                    'url_foto'     => $fotoDoc ? asset('storage/' . $fotoDoc) : null,
                ];
            });

        return response()->json($items);
    }

    /**
     * Endpoint detail lengkap seluruh riwayat perangkat untuk portal publik
     */
    public function detail($id): JsonResponse
    {
        $aset = Aset::with(['attributes', 'ptPemilik', 'dokumentasi'])->findOrFail($id);

        $attrs = $aset->attributes ? $aset->attributes->mapWithKeys(
            fn($a) => [strtolower(trim($a->attribute_name)) => $a->attribute_value]
        ) : collect();

        $skipKeys = ['brand', 'tipe', 'serial_number', 'no_serial', 'catatan_supervisor'];
        $spesifikasi = [];
        if ($aset->attributes) {
            foreach ($aset->attributes as $att) {
                $k = strtolower(trim($att->attribute_name));
                $v = trim($att->attribute_value ?? '');
                if (!in_array($k, $skipKeys) && $v !== '' && $v !== '-') {
                    $label = ucwords(str_replace(['spec_', '_'], ['', ' '], $k));
                    $spesifikasi[$label] = $v;
                }
            }
        }

        $holder    = $this->resolveHolderData($aset);
        $fotoUtama = $aset->dokumentasi->where('jenis_dokumentasi', 'input_aset')->first()?->url_foto;

        // 1. Riwayat Distribusi
        $riwayatDistribusi = $this->riwayat('perpindahan_aset', 'distribusi', fn() =>
            DB::table('perpindahan_aset')
                ->where('aset_id', $aset->id)
                ->orderByDesc('id')
                ->get()
                ->map(fn($d) => [
                    'tanggal'    => $this->tgl(data_get($d, 'tanggal_penyerahan') ?: data_get($d, 'created_at')),
                    'penerima'   => data_get($d, 'nama_penerima') ?: 'User Terdaftar',
                    'departemen' => trim(data_get($d, 'departemen', '') . (data_get($d, 'sub_departemen') ? ' - ' . data_get($d, 'sub_departemen') : '')) ?: '—',
                    'lokasi'     => data_get($d, 'lokasi_ruang') ?: '—',
                    'keterangan' => data_get($d, 'alasan_pemindahan')
                                    ?: data_get($d, 'keterangan_lapangan')
                                    ?: data_get($d, 'keterangan')
                                    ?: 'Penyerahan unit operasional',
                ])
        );

        // 2. Riwayat Peminjaman
        $riwayatPeminjaman = $this->riwayat('peminjaman', 'peminjaman', fn() =>
            DB::table('peminjaman')
                ->where('aset_id', $aset->id)
                ->orderByDesc('id')
                ->get()
                ->map(fn($p) => [
                    'tanggal_mulai'   => $this->tgl(data_get($p, 'tanggal_mulai')),
                    'tanggal_selesai' => $this->tgl(data_get($p, 'tanggal_selesai')),
                    'peminjam'        => data_get($p, 'nama_penerima') ?: '—',
                    'departemen'      => data_get($p, 'departemen') ?: '—',
                    'lokasi'          => data_get($p, 'lokasi_ruang') ?: '—',
                    'keperluan'       => data_get($p, 'keterangan') ?: 'Peminjaman unit kerja',
                ])
        );

        // 3. Riwayat Servis
        $riwayatServis = $this->riwayat('servis_requests', 'servis', fn() =>
            DB::table('servis_requests')
                ->where('aset_id', $aset->id)
                ->orderByDesc('id')
                ->get()
                ->map(fn($s) => [
                    'tanggal'  => $this->tgl(data_get($s, 'created_at'), 'd/m/Y H:i'),
                    'pelapor'  => data_get($s, 'nama_pelapor') ?: '—',
                    'keluhan'  => data_get($s, 'keluhan') ?: '—',
                    'no_woli'  => data_get($s, 'no_woli') ?: '—',
                    'status'   => $this->label(data_get($s, 'status_servis')),
                    'tindakan' => data_get($s, 'tindakan_perbaikan') ?: 'Dalam antrean verifikasi / penugasan teknisi',
                ])
        );

        // 4. Riwayat Preventive Maintenance
        $riwayatPreventif = $this->riwayat('preventif_records', 'preventif', fn() =>
            DB::table('preventif_records')
                ->where('aset_id', $aset->id)
                ->orderByDesc('tanggal_pelaksanaan')
                ->get()
                ->map(fn($pr) => [
                    'tanggal' => $this->tgl(data_get($pr, 'tanggal_pelaksanaan')),
                    'teknisi' => data_get($pr, 'teknisi_nama') ?: '—',
                    'catatan' => data_get($pr, 'catatan_kondisi') ?: 'Pemeriksaan SOP berkala selesai tanpa kendala',
                ])
        );

        // 5. Riwayat Pindah Aset / Storage TS
        $riwayatStorage = $this->riwayat('pindah_aset', 'storage', fn() =>
            DB::table('pindah_aset')
                ->where('aset_id', $aset->id)
                ->orderByDesc('id')
                ->get()
                ->map(fn($pa) => [
                    'tanggal'       => $this->tgl(data_get($pa, 'created_at'), 'd/m/Y H:i'),
                    'alasan'        => data_get($pa, 'alasan_pemindahan') ?: '—',
                    'lokasi_rak'    => data_get($pa, 'lokasi_penyimpanan_ts') ?: '—',
                    'kondisi_akhir' => $this->label(data_get($pa, 'kondisi_akhir')),
                    'status'        => $this->label(data_get($pa, 'status')),
                ])
        );

        // 6. Audit Activity Log
        $auditLogs = $this->riwayat('assignment_revision_logs', 'audit log', fn() =>
            DB::table('assignment_revision_logs')
                ->where('aset_id', $aset->id)
                ->orderByDesc('created_at')
                ->take(15)
                ->get()
                ->map(fn($l) => [
                    'waktu'     => $this->tgl(data_get($l, 'created_at'), 'd/m/Y H:i'),
                    'aktivitas' => $this->label(data_get($l, 'action_type')),
                    'aktor'     => data_get($l, 'actor_nama') ?: 'Sistem',
                    'catatan'   => data_get($l, 'catatan') ?: '—',
                ])
        );

        return response()->json([
            'id'            => $aset->id,
            'no_aset'       => $aset->no_aset,
            'no_sap'        => $aset->no_sap ?? '—',
            'rfid_code'     => $aset->rfid_code ?: ($aset->no_aset ?? '—'),
            'hostname'      => $aset->hostname ?: '—',
            'brand'         => $attrs->get('brand', '—'),
            'tipe'          => $attrs->get('tipe', '—'),
            'nama_barang'   => trim($attrs->get('brand', '') . ' ' . $attrs->get('tipe', '')) ?: ($aset->jenis_aset ?? 'Hardware Unit'),
            'kategori'      => strtoupper($attrs->get('jenis', $attrs->get('kategori', $aset->jenis_aset ?? 'HARDWARE'))),
            'serial_number' => $attrs->get('serial_number', $attrs->get('no_serial', '—')),
            'garansi'       => $aset->nomor_garansi ?: ($attrs->get('nomor_garansi', '—')),
            'pt_pemilik'    => $aset->ptPemilik?->nama_pt ?? 'PT Wismilak',
            'status'        => $this->label($aset->status),
            'foto'          => $fotoUtama ? asset('storage/' . $fotoUtama) : null,

            // Status Kesiapan & Pemegang
            'pemakai'     => $holder['pemakai'],
            'departemen'  => $holder['departemen'] . ($holder['sub_dept'] ? ' - ' . $holder['sub_dept'] : ''),
            'lokasi'      => $holder['lokasi'],
            'kontak'      => $holder['kontak'],
            'spesifikasi' => $spesifikasi,

            // Seluruh Log & Riwayat Perangkat
            'riwayat_distribusi' => $riwayatDistribusi,
            'riwayat_peminjaman' => $riwayatPeminjaman,
            'riwayat_servis'     => $riwayatServis,
            'riwayat_preventif'  => $riwayatPreventif,
            'riwayat_storage'    => $riwayatStorage,
            'audit_logs'         => $auditLogs,
        ]);
    }
}