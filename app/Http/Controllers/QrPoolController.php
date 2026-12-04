<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Barryvdh\DomPDF\Facade\Pdf;
use App\Models\QrPool;
use App\Models\Aset;
use Illuminate\Validation\ValidationException;

class QrPoolController extends Controller
{
    /**
     * Helper perekaman log aktivitas sistem:
     * 1. Mencatat ke tabel assignment_revision_logs (log operasional internal)
     * 2. Mencatat ke tabel activity_log (Audit Trail global modul qr_pool)
     */
    private function rekamLog(
        string $action_type, 
        string $catatan, 
        $aset_id = null, 
        $assignment_id = null,
        string $event = 'created',
        array $properties = []
    ): void {
        // 1. Catat ke tabel assignment_revision_logs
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

        // 2. Catat ke tabel activity_log (Audit Trail)
        if (Schema::hasTable('activity_log')) {
            DB::table('activity_log')->insert([
                'log_name'     => 'qr_pool',
                'description'  => $catatan,
                'subject_type' => 'App\\Models\\QrPool',
                'subject_id'   => null,
                'causer_type'  => 'App\\Models\\User',
                'causer_id'    => Auth::id(),
                'properties'   => json_encode($properties, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                'event'        => $event,
                'created_at'   => now(),
                'updated_at'   => now(),
            ]);
        }
    }

    // ════════════════════════════════════════════════════════════════════════
    // INDEX — Halaman Daftar QR Pool
    // ════════════════════════════════════════════════════════════════════════
// ════════════════════════════════════════════════════════════════════════
    // INDEX — Halaman Daftar QR Pool
    // ════════════════════════════════════════════════════════════════════════
    public function index(Request $request)
    {
        // Otomatis sinkronkan status 'kosong' -> 'terisi' sebelum query tampilan & statistik dijalankan
        $this->sinkronkanQrDenganAset();

        $query = DB::table('qr_pool')
            ->leftJoin('users', 'qr_pool.generated_by', '=', 'users.id')
            ->leftJoin('aset', 'qr_pool.aset_id', '=', 'aset.id')
            ->select(
                'qr_pool.id',
                'qr_pool.kode_qr',
                'qr_pool.status',
                'qr_pool.catatan',
                'qr_pool.generated_at',
                'qr_pool.generated_by',
                'qr_pool.aset_id',
                'users.nama as nama_pembuat',
                'aset.no_sap as aset_no_sap'
            );

        $user         = Auth::user();
        $isPrivileged = in_array($user->role, ['admin', 'supervisor']);

        if ($request->filled('filter_status')) {
            $query->where('qr_pool.status', $request->filter_status);
        }

        if ($request->filled('search')) {
            $keyword = '%' . trim($request->search) . '%';
            $query->where('qr_pool.kode_qr', 'like', $keyword);
        }

        // Ambil seluruh baris agar pagination, live search, dan export DataTables bekerja penuh
        $qrList = $query->orderByDesc('qr_pool.generated_at')->get();

        $stats = [
            'total'  => DB::table('qr_pool')->count(),
            'kosong' => DB::table('qr_pool')->where('status', 'kosong')->count(),
            'terisi' => DB::table('qr_pool')->where('status', 'terisi')->count(),
        ];

        return view('qr_pool.index', compact('qrList', 'stats', 'isPrivileged'));
    }

    // ════════════════════════════════════════════════════════════════════════
    // STORE — Generate QR (Manual + Range Otomatis)
    // ════════════════════════════════════════════════════════════════════════
   public function store(Request $request)
    {
        $request->validate([
            'mode'           => 'required|in:manual,range,campuran',
            'catatan'        => 'nullable|string|max:255',
            'kode_manual'    => 'required_if:mode,manual|nullable|array',
            'kode_manual.*'  => 'nullable|string|max:100',
            'range_dari'     => 'required_if:mode,range|nullable|array',
            'range_dari.*'   => 'required_if:mode,range|nullable|integer|min:1',
            'range_sampai'   => 'required_if:mode,range|nullable|array',
            'range_sampai.*' => 'required_if:mode,range|nullable|integer|min:1',
            'range_padding'  => 'nullable|array',
            'range_padding.*'=> 'nullable|integer|min:1|max:10',
        ], [
            'kode_manual.required_if'   => 'Isi minimal satu kode QR manual.',
            'range_dari.required_if'    => 'Angka awal range wajib diisi.',
            'range_sampai.required_if'  => 'Angka akhir range wajib diisi.',
        ]);

        if ($request->mode === 'campuran') {
            $adaManual = !empty(array_filter(array_map('trim', $request->kode_manual ?? [])));
            $adaRange  = !empty(array_filter($request->range_dari ?? [])) && !empty(array_filter($request->range_sampai ?? []));

            if (!$adaManual && !$adaRange) {
                return back()
                    ->withErrors(['kode_manual' => 'Mode campuran: isi minimal kode manual atau konfigurasi range nomor otomatis.'])
                    ->with('toast_error', '⛔ Mode campuran: isi minimal kode manual atau konfigurasi range nomor otomatis.')
                    ->withInput();
            }
        }

        $semuaKode = [];

        if (in_array($request->mode, ['manual', 'campuran']) && $request->filled('kode_manual')) {
            foreach ($request->kode_manual as $kode) {
                $kode = trim((string) $kode);
                if ($kode !== '') {
                    $semuaKode[] = strtoupper($kode);
                }
            }
        }

        if (in_array($request->mode, ['range', 'campuran']) && $request->filled('range_dari')) {
            $dariArr   = (array) $request->range_dari;
            $sampaiArr = (array) $request->range_sampai;
            $padArr    = (array) ($request->range_padding ?? []);

            foreach ($dariArr as $idx => $valDari) {
                $dari    = (int) $valDari;
                $sampai  = (int) ($sampaiArr[$idx] ?? 0);
                $padding = (int) ($padArr[$idx] ?? 3);

                if (!$dari || !$sampai) {
                    continue;
                }

                if ($dari > $sampai) {
                    return back()
                        ->withErrors(['range_dari' => "Angka awal ({$dari}) tidak boleh lebih besar dari angka akhir ({$sampai})."])
                        ->with('toast_error', "⛔ Angka awal ({$dari}) tidak boleh lebih besar dari angka akhir ({$sampai}).")
                        ->withInput();
                }

                if (($sampai - $dari + 1) > 1000) {
                    return back()
                        ->withErrors(['range_sampai' => 'Maksimal 1000 QR per range rentang nomor.'])
                        ->with('toast_error', '⛔ Maksimal 1000 QR per range rentang nomor.')
                        ->withInput();
                }

                for ($i = $dari; $i <= $sampai; $i++) {
                    $semuaKode[] = str_pad((string) $i, $padding, '0', STR_PAD_LEFT);
                }
            }
        }

        if (empty($semuaKode)) {
            return back()
                ->withErrors(['kode_manual' => 'Tidak ada kode QR valid yang bisa digenerate.'])
                ->with('toast_error', '⛔ Tidak ada kode QR valid yang bisa digenerate.')
                ->withInput();
        }

        $semuaKode = array_values(array_unique($semuaKode));

        $sudahAdaDiPool = DB::table('qr_pool')
            ->whereIn(DB::raw('UPPER(TRIM(kode_qr))'), $semuaKode)
            ->pluck('kode_qr')
            ->toArray();

        if (!empty($sudahAdaDiPool)) {
            $listDuplikat = implode(', ', array_slice($sudahAdaDiPool, 0, 10));
            $sisanya      = count($sudahAdaDiPool) > 10 ? ' ... dan ' . (count($sudahAdaDiPool) - 10) . ' lainnya' : '';
            $pesanPool    = "⛔ Gagal Generate! Kode QR berikut sudah terdaftar di QR Pool: {$listDuplikat}{$sisanya}";

            return back()
                ->withErrors(['kode_manual' => $pesanPool])
                ->with('toast_error', $pesanPool)
                ->withInput();
        }

        $sudahAdaDiAset = DB::table('aset')
            ->whereNotNull('rfid_code')
            ->where('rfid_code', '!=', '')
            ->whereIn(DB::raw('UPPER(TRIM(rfid_code))'), $semuaKode)
            ->get(['rfid_code', 'no_aset', 'no_sap', 'status']);

        if ($sudahAdaDiAset->isNotEmpty()) {
            $detailBentrok = $sudahAdaDiAset->take(5)->map(function ($a) {
                $noAset = $a->no_aset ?: '—';
                $noSap  = $a->no_sap ?: '—';
                return "{$a->rfid_code} (No. Aset: {$noAset}, SAP: {$noSap}, Status: {$a->status})";
            })->implode('; ');

            $sisanya   = $sudahAdaDiAset->count() > 5 ? ' ... dan ' . ($sudahAdaDiAset->count() - 5) . ' lainnya' : '';
            $pesanAset = "⛔ Bentrok Lintas Jalur! Nomor berikut sudah terpakai sebagai RFID / Nomor IT pada Master Aset: {$detailBentrok}{$sisanya}";

            return back()
                ->withErrors(['kode_manual' => $pesanAset])
                ->with('toast_error', $pesanAset)
                ->withInput();
        }

        $now    = now();
        $userId = Auth::id();
        $rows   = [];

        foreach ($semuaKode as $kode) {
            $rows[] = [
                'kode_qr'      => $kode,
                'aset_id'      => null,
                'generated_by' => $userId,
                'generated_at' => $now,
                'status'       => 'kosong',
                'catatan'      => $request->catatan,
                'created_at'   => $now,
                'updated_at'   => $now,
            ];
        }

        $totalGenerated = count($rows);

        DB::transaction(function () use ($rows, $totalGenerated, $request) {
            DB::table('qr_pool')->insert($rows);

            $actorNama   = Auth::user()->nama ?? Auth::user()->name ?? 'Sistem';
            $previewKode = count($rows) <= 3
                ? implode(', ', array_column($rows, 'kode_qr'))
                : $rows[0]['kode_qr'] . ' s/d ' . end($rows)['kode_qr'];

            $catatanLog = "QR Pool generate: Sebanyak {$totalGenerated} kode QR [{$previewKode}] | Mode: {$request->mode} | Status: Kosong | Oleh: {$actorNama}.";

            $this->rekamLog('tambah_qr_pool', $catatanLog, null, null, 'created', [
                'attributes' => [
                    'total_qr'   => $totalGenerated,
                    'rentang_qr' => $previewKode,
                    'mode'       => strtoupper($request->mode),
                    'status'     => 'KOSONG',
                    'catatan'    => $request->catatan ?: '—',
                ]
            ]);
        });

        return redirect()->route('qr_pool.index')
            ->with('toast_success', "✅ {$totalGenerated} QR Code nomor berhasil digenerate!");
    }

    // ════════════════════════════════════════════════════════════════════════
    // DESTROY — Hapus QR Satuan
    // ════════════════════════════════════════════════════════════════════════
    public function destroy($id)
    {
        $qr = DB::table('qr_pool')->where('id', $id)->first();

        if (!$qr) {
            return redirect()->route('qr_pool.index')
                ->with('toast_error', '⛔ QR tidak ditemukan.');
        }

        if ($qr->status === 'terisi') {
            return redirect()->route('qr_pool.index')
                ->with('toast_error', '⛔ QR ini sudah terikat ke data aset dan tidak bisa dihapus.');
        }

        DB::transaction(function () use ($qr, $id) {
            $actorNama = Auth::user()->nama ?? Auth::user()->name ?? 'Sistem';
            $catatanLog = "QR Pool hapus: Kode [{$qr->kode_qr}] | Status: Dihapus | Oleh: {$actorNama}.";

            // Rekam log SEBELUM data dihapus (event: deleted)
            $this->rekamLog('hapus_qr_pool', $catatanLog, null, null, 'deleted', [
                'old' => [
                    'kode_qr' => $qr->kode_qr,
                    'status'  => strtoupper($qr->status),
                ]
            ]);

            DB::table('qr_pool')->where('id', $id)->delete();
        });

        return redirect()->route('qr_pool.index')
            ->with('toast_success', "🗑️ QR Code [{$qr->kode_qr}] berhasil dihapus.");
    }

    // ════════════════════════════════════════════════════════════════════════
    // DESTROY BATCH — Hapus QR yang Dipilih
    // ════════════════════════════════════════════════════════════════════════
    public function destroyBatch(Request $request)
    {
        $request->validate([
            'ids'   => 'required|array|min:1',
            'ids.*' => 'integer|exists:qr_pool,id',
        ]);

        $qrList  = DB::table('qr_pool')->whereIn('id', $request->ids)->get();
        $diTolak = [];
        $dihapus = [];
        $kodeDihapus = [];

        foreach ($qrList as $qr) {
            if ($qr->status === 'terisi') {
                $diTolak[] = $qr->kode_qr . ' (sudah terisi)';
                continue;
            }
            $dihapus[]     = $qr->id;
            $kodeDihapus[] = $qr->kode_qr;
        }

        if (!empty($dihapus)) {
            DB::transaction(function () use ($dihapus, $kodeDihapus) {
                $totalHapus = count($dihapus);
                $previewKode = $totalHapus <= 5 
                    ? implode(', ', $kodeDihapus) 
                    : $kodeDihapus[0] . ' ... (' . $totalHapus . ' item)';

                $actorNama = Auth::user()->nama ?? Auth::user()->name ?? 'Sistem';
                $catatanLog = "QR Pool hapus batch: Sebanyak {$totalHapus} kode QR [{$previewKode}] | Status: Dihapus | Oleh: {$actorNama}.";

                // Rekam log SEBELUM data dihapus (event: deleted)
                $this->rekamLog('hapus_batch_qr_pool', $catatanLog, null, null, 'deleted', [
                    'old' => [
                        'total_dihapus' => $totalHapus,
                        'daftar_kode'   => $previewKode,
                    ]
                ]);

                DB::table('qr_pool')->whereIn('id', $dihapus)->delete();
            });
        }

        $pesanOk  = count($dihapus) > 0 ? count($dihapus) . ' QR berhasil dihapus.' : '';
        $pesanErr = !empty($diTolak) ? ' Dilewati: ' . implode(', ', $diTolak) . '.' : '';
        $level    = empty($dihapus) ? 'toast_error' : 'toast_success';

        return redirect()->route('qr_pool.index')->with($level, trim($pesanOk . $pesanErr));
    }

    // ════════════════════════════════════════════════════════════════════════
    // API — Fetch QR Kosong untuk Selector di Form Input Aset
    // ════════════════════════════════════════════════════════════════════════
    public function apiKosong(Request $request)
    {
        $keyword = trim((string) $request->input('q', ''));

        $results = DB::table('qr_pool')
            ->where('status', 'kosong')
            ->whereNotIn(DB::raw('UPPER(TRIM(kode_qr))'), function ($q) {
                $q->select(DB::raw('UPPER(TRIM(rfid_code))'))
                  ->from('aset')
                  ->whereNotNull('rfid_code')
                  ->where('rfid_code', '!=', '');
            })
            ->when($keyword !== '', fn($q) => $q->where('kode_qr', 'like', '%' . $keyword . '%'))
            ->orderBy('kode_qr')
            ->limit(30)
            ->get(['id', 'kode_qr', 'catatan']);

        return response()->json($results);
    }

    // ════════════════════════════════════════════════════════════════════════
    // API — Spesifikasi Lengkap Aset (untuk Modal Spesifikasi)
    // ════════════════════════════════════════════════════════════════════════
    public function asetSpec($asetId)
    {
        $aset = DB::table('aset')
            ->leftJoin('users as pic', 'aset.pic_id', '=', 'pic.id')
            ->select(
                'aset.id',
                'aset.no_sap',
                'aset.nama_aset',
                'aset.kategori',
                'aset.sub_kategori',
                'aset.merk_model',
                'aset.serial_number',
                'aset.kondisi',
                'aset.lokasi',
                'aset.ruangan',
                'aset.departemen',
                'aset.unit',
                'aset.tanggal_pembelian',
                'aset.nilai_perolehan',
                'aset.masa_manfaat',
                'aset.vendor',
                'aset.keterangan',
                'aset.foto',
                'pic.nama as pic_nama',
                'pic.nik as pic_nik',
                'pic.jabatan as pic_jabatan',
                'pic.no_hp as pic_kontak',
            )
            ->where('aset.id', $asetId)
            ->first();

        if (!$aset) {
            return response()->json(['error' => 'Aset tidak ditemukan.'], 404);
        }

        $fotoUrl = null;
        if (!empty($aset->foto)) {
            $fotoUrl = asset('storage/' . $aset->foto);
        }

        $tglPembelian = null;
        if (!empty($aset->tanggal_pembelian)) {
            try {
                $tglPembelian = \Carbon\Carbon::parse($aset->tanggal_pembelian)->translatedFormat('d F Y');
            } catch (\Exception $e) {
                $tglPembelian = $aset->tanggal_pembelian;
            }
        }

        return response()->json([
            'id'               => $aset->id,
            'no_sap'           => $aset->no_sap,
            'nama_aset'        => $aset->nama_aset,
            'kategori'         => $aset->kategori,
            'sub_kategori'     => $aset->sub_kategori,
            'merk_model'       => $aset->merk_model,
            'serial_number'    => $aset->serial_number,
            'kondisi'          => $aset->kondisi,
            'lokasi'           => $aset->lokasi,
            'ruangan'          => $aset->ruangan,
            'departemen'       => $aset->departemen,
            'unit'             => $aset->unit,
            'tanggal_pembelian'=> $tglPembelian,
            'nilai_perolehan'  => $aset->nilai_perolehan,
            'masa_manfaat'     => $aset->masa_manfaat,
            'vendor'           => $aset->vendor,
            'keterangan'       => $aset->keterangan,
            'foto_url'         => $fotoUrl,
            'pic_nama'         => $aset->pic_nama,
            'pic_nik'          => $aset->pic_nik,
            'pic_jabatan'      => $aset->pic_jabatan,
            'pic_kontak'       => $aset->pic_kontak,
        ]);
    }

    // ════════════════════════════════════════════════════════════════════════
    // DOWNLOAD PDF — Cetak QR Code
    // ════════════════════════════════════════════════════════════════════════
    public function downloadPdf(Request $request)
    {
        $request->validate([
            'ids'   => 'required|array',
            'ids.*' => 'exists:qr_pool,id',
        ]);

        $qrList = QrPool::whereIn('id', $request->ids)->get();

        $customPaper = [0, 0, 141.73, 141.73];

        $pdf = Pdf::loadView('qr_pool.pdf_cetak', compact('qrList'))
                  ->setPaper($customPaper, 'portrait')
                  ->setOption(['isRemoteEnabled' => true]);

        return $pdf->stream('Cetak_QR_Logistik.pdf');
    }

    // ════════════════════════════════════════════════════════════════════════
    // API — Detail Aset Lengkap dengan Atribut Dinamis
    // ════════════════════════════════════════════════════════════════════════
    public function asetDetail($asetId)
    {
        $aset = Aset::with(['attributes'])->findOrFail($asetId);

        $SKIP_ATTR = ['jenis', 'kategori', 'tipe_aset'];

        $LABEL_MAP = [
            'spec_processor'      => 'Processor',
            'processor'           => 'Processor',
            'cpu'                 => 'Processor',
            'prosesor'            => 'Processor',
            'spec_ram'            => 'RAM',
            'ram'                 => 'RAM',
            'memori'              => 'RAM',
            'spec_storage'        => 'Storage / SSD',
            'storage'             => 'Storage',
            'ssd'                 => 'Storage / SSD',
            'hdd'                 => 'Storage / HDD',
            'harddisk'            => 'Storage / HDD',
            'penyimpanan'         => 'Storage',
            'spec_vga'            => 'VGA / GPU',
            'vga'                 => 'VGA / GPU',
            'gpu'                 => 'VGA / GPU',
            'grafis'              => 'VGA / GPU',
            'spec_sistem_operasi' => 'Sistem Operasi',
            'sistem_operasi'      => 'Sistem Operasi',
            'os'                  => 'Sistem Operasi',
            'spec_ukuran_layar'   => 'Ukuran Layar',
            'ukuran_layar'        => 'Ukuran Layar',
            'serial_number'       => 'Serial Number',
            'brand'               => 'Brand',
            'tipe'                => 'Tipe / Model',
            'supplier'            => 'Supplier',
            'tahun_pembelian'     => 'Tahun Pembelian',
            'tahun_perolehan'     => 'Tahun Pembelian',
            'ip_address'          => 'IP Address',
            'mac_address'         => 'MAC Address',
            'jumlah_port'         => 'Jumlah Port',
            'jumlah_port_lan'     => 'Port LAN',
            'jumlah_port_sfp'     => 'Port SFP',
            'versi_routeros'      => 'Versi RouterOS',
            'managed_unmanaged'   => 'Tipe Management',
            'poe'                 => 'PoE Support',
            'kecepatan_port'      => 'Kecepatan Port',
            'spec_resolusi'       => 'Resolusi',
            'spec_refresh_rate'   => 'Refresh Rate',
            'spec_jenis_panel'    => 'Jenis Panel',
            'spec_port'           => 'Port Input',
            'spec_psu'            => 'Power Supply (PSU)',
            'jenis_printer'       => 'Jenis Printer',
            'warna_monokrom'      => 'Output Warna',
            'konektivitas'        => 'Konektivitas',
        ];

        $ACRONYMS = ['ram', 'vga', 'ssd', 'hdd', 'cpu', 'gpu', 'os', 'psu', 'poe', 'lan', 'sfp'];

        $spesifikasi  = [];
        $specificData = [
            'ram'             => 'Tidak diketahui',
            'storage'         => 'Tidak diketahui',
            'processor'       => 'Tidak diketahui',
            'os'              => 'Tidak diketahui',
            'vga'             => 'Tidak diketahui',
            'tahun_pembelian' => 'Tidak diketahui',
        ];

        foreach ($aset->attributes as $attr) {
            $key = strtolower(trim($attr->attribute_name));
            if (in_array($key, $SKIP_ATTR)) continue;

            $val = trim($attr->attribute_value ?? '');
            if ($val === '' || $val === '-') continue;

            if (in_array($key, ['spec_ram', 'ram', 'memori'])) {
                $specificData['ram'] = $val;
            } elseif (in_array($key, ['spec_storage', 'storage', 'ssd', 'hdd', 'harddisk', 'penyimpanan']) || str_contains($key, 'storage') || str_contains($key, 'penyimpanan') || str_contains($key, 'harddisk')) {
                $specificData['storage'] = $val;
            } elseif (in_array($key, ['spec_processor', 'processor', 'cpu', 'prosesor']) || str_contains($key, 'processor') || str_contains($key, 'prosesor')) {
                $specificData['processor'] = $val;
            } elseif (in_array($key, ['spec_sistem_operasi', 'sistem_operasi', 'os']) || str_contains($key, 'sistem_operasi') || str_contains($key, 'windows') || str_contains($key, 'linux')) {
                $specificData['os'] = $val;
            } elseif (in_array($key, ['spec_vga', 'vga', 'gpu', 'grafis']) || str_contains($key, 'vga') || str_contains($key, 'gpu') || str_contains($key, 'grafis')) {
                $specificData['vga'] = $val;
            } elseif (in_array($key, ['tahun_pembelian', 'tahun_perolehan']) || str_contains($key, 'tahun')) {
                $specificData['tahun_pembelian'] = $val;
            }

            if (isset($LABEL_MAP[$key])) {
                $label = $LABEL_MAP[$key];
            } else {
                $namaBarsih = preg_replace('/^spec_/', '', $key);
                $label = implode(' ', array_map(function ($word) use ($ACRONYMS) {
                    return in_array($word, $ACRONYMS) ? strtoupper($word) : ucfirst($word);
                }, explode('_', $namaBarsih)));
            }

            if (isset($spesifikasi[$label]) && $spesifikasi[$label] !== $val) {
                $spesifikasi[$label] .= ', ' . $val;
            } else {
                $spesifikasi[$label] = $val;
            }
        }

        $dok = DB::table('dokumentasi_aset')
            ->where('aset_id', $aset->id)
            ->whereNotNull('url_foto')
            ->orderBy('id', 'desc')
            ->first();

        return response()->json(array_merge([
            'id'         => $aset->id,
            'no_aset'    => $aset->no_aset,
            'no_sap'     => $aset->no_sap ?? '—',
            'rfid_code'  => $aset->rfid_code ?? null,
            'status'     => str_replace('_', ' ', $aset->status),
            'kondisi'    => $dok->kondisi    ?? 'Ready',
            'keterangan' => $dok->keterangan ?? 'Tidak ada catatan.',
            'url_foto'   => $dok?->url_foto ? asset('storage/' . $dok->url_foto) : null,
            'spesifikasi'=> $spesifikasi,
        ], $specificData));
    }

    /**
     * Auto-reconcile: Sinkronkan status qr_pool yang masih 'kosong'
     * jika kode_qr tersebut ternyata sudah dipakai di tabel aset (hasil seeder/migrasi).
     */
    private function sinkronkanQrDenganAset(): void
    {
        if (!Schema::hasTable('qr_pool') || !Schema::hasTable('aset')) {
            return;
        }

        // Cari semua qr_pool berstatus 'kosong' yang kode_qr-nya sudah dipakai di aset.rfid_code
        $qrBentrok = DB::table('qr_pool as qp')
            ->join('aset as a', DB::raw('UPPER(TRIM(qp.kode_qr))'), '=', DB::raw('UPPER(TRIM(a.rfid_code))'))
            ->where('qp.status', 'kosong')
            ->whereNotNull('a.rfid_code')
            ->where('a.rfid_code', '!=', '')
            ->select('qp.id as qr_id', 'a.id as aset_id')
            ->get();

        if ($qrBentrok->isEmpty()) {
            return;
        }

        foreach ($qrBentrok as $row) {
            DB::table('qr_pool')
                ->where('id', $row->qr_id)
                ->update([
                    'status'     => 'terisi',
                    'aset_id'    => $row->aset_id,
                    'updated_at' => now(),
                ]);
        }
    }
}       