<?php

namespace App\Http\Controllers;

use App\Models\Assignment;
use App\Models\Aset;
use App\Models\User;
use App\Models\Peminjaman;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class LaptopLendingController extends Controller
{
    /**
     * Integrasi Notifikasi Telegram/WhatsApp Wismilak Gateway
     */
    private function kirimWaInternalWismilak($nomorTarget, $pesan)
    {
        $nomorTarget = preg_replace('/[^0-9]/', '', $nomorTarget);
        if (empty($nomorTarget)) return;
        if (strpos($nomorTarget, '62') === 0) $nomorTarget = '0' . substr($nomorTarget, 2);

        try {
            $response = Http::withOptions(['verify' => false, 'timeout' => 30])
                ->asJson()->post('http://wa-ge.wim-bms.com:8080/send-text', [
                    'account' => 'wismilak',
                    'to'      => $nomorTarget,
                    'message' => $pesan,
                ]);
            if ($response->successful()) {
                Log::info("WA Gateway Sukses: {$nomorTarget}");
            } else {
                Log::error("WA Gateway Gagal: " . $response->body());
            }
        } catch (\Exception $e) {
            Log::error('WA Gateway Exception: ' . $e->getMessage());
        }
    }

    /**
     * Rekam Log Audit Trail Kronologis Rantai Suplai (EAV-Model History)
     */
    private function rekamLogRevisi($assignment_id, $action_type, $progress, $catatan = null)
    {
        DB::table('assignment_revision_logs')->insert([
            'assignment_id'    => $assignment_id,
            'aset_id'          => Assignment::find($assignment_id)->aset_id ?? null,
            'action_type'      => $action_type,
            'actor_id'         => Auth::id(),
            'actor_nama'       => Auth::user()->nama ?? 'Sistem Engine',
            'progress_percent' => $progress,
            'catatan'          => $catatan,
            'created_at'       => now(),
        ]);
    }

    /**
     * Display Alur Kerja Sirkulasi Peminjaman & Pengembalian Laptop
     */
    public function index(Request $request)
    {
       $latestIds = Assignment::where('jenis_tugas', 'peminjaman_laptop')
    ->select(DB::raw('MAX(id) as id'))
    ->groupBy('aset_id')
    ->pluck('id');

        $query = Assignment::with(['aset', 'receiver', 'sender'])->whereIn('id', $latestIds);

        // Filter proteksi data berdasarkan hak akses role user
        if (Auth::user()->role !== 'supervisor' && Auth::user()->role !== 'admin') {
            $query->where(function($q) {
                $q->where('assigned_to', Auth::user()->id)
                  ->orWhere('assigned_by', Auth::user()->id);
            });
        }

        // Jalur Pencarian Filter Global Jitu
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('deskripsi', 'like', "%{$search}%")
                  ->orWhereHas('aset', function($asetQuery) use ($search) {
                      $asetQuery->where('no_aset', 'like', "%{$search}%")
                                ->orWhere('no_sap', 'like', "%{$search}%")
                                ->orWhere('rfid_code', 'like', "%{$search}%");
                  })
                  ->orWhereHas('receiver', function($userQuery) use ($search) {
                      $userQuery->where('nama', 'like', "%{$search}%");
                  });
            });
        }

        if ($request->filled('filter_status')) {
            $query->where('status', $request->filter_status);
        }

        $lendingItems = $query->latest()->get();

        // Map detail entitas peminjaman terbaru ke tiap objek task
        foreach ($lendingItems as $task) {
            $task->peminjaman = Peminjaman::where('assignment_id', $task->id)->latest()->first();
        }

        // Amankan dropdown petugas tim pelaksana (Murni Nama Bersih)
        $timUsers = User::whereIn('role', ['tim', 'officer', 'staff', 'technical support'])->get();

        // Tarik notebook stock ready gudang supply chain
        $readyLaptops = Aset::with('attributes')
            ->whereIn('status', ['ready', 'ready_lending'])
            ->whereHas('attributes', function ($q) {
                $q->where('attribute_name', 'jenis')
                  ->where('attribute_value', 'like', '%Notebook%');
            })->get();

        return view('lending.index', compact('lendingItems', 'readyLaptops', 'timUsers'));
    }

    /**
     * Menerbitkan Request Peminjaman Baru (Fase Penyerahan Dimulai)
     */
    public function store(Request $request)
    {
        $request->validate([
            'aset_id'        => 'required|exists:aset,id',
            'nama_penerima'  => 'required|string|max:255',
            'departemen'     => 'required|string',
            'sub_departemen' => 'required|string|max:255',
            'lokasi_ruang'   => 'required|string|max:255',
            'deskripsi'      => 'required|string',
        ]);

        $aset = Aset::findOrFail($request->aset_id);

        DB::transaction(function () use ($request, $aset) {
            // Ubah status perangkat agar ter-booking sistem
            $aset->update(['status' => 'ready_lending']);

            $assignment = Assignment::create([
                'aset_id'          => $request->aset_id,
                'assigned_by'      => Auth::id(),
                'assigned_to'      => Auth::id(), 
                'jenis_tugas'      => 'peminjaman_laptop',
                'status'           => 'menunggu_approval_atasan',
                'deskripsi'        => $request->deskripsi,
                'progress_percent' => 30,
                'created_at'       => now(),
            ]);

            Peminjaman::create([
                'assignment_id'  => $assignment->id,
                'aset_id'        => $request->aset_id,
                'nama_penerima'  => $request->nama_penerima,
                'departemen'     => $request->departemen,
                'sub_departemen' => $request->sub_departemen,
                'lokasi_ruang'   => $request->lokasi_ruang,
                'created_at'     => now(),
            ]);

            $this->rekamLogRevisi($assignment->id, 'submit', 30, 'Request peminjaman dicatat sistem. Menunggu persetujuan awal atasan.');

            // Kirim WhatsApp Alert Otomatis ke Atasan
            $supervisors = User::whereIn('role', ['supervisor', 'admin'])->get();
            foreach ($supervisors as $spv) {
                if ($spv->no_telepon) {
                    $this->kirimWaInternalWismilak($spv->no_telepon,
                        "🚨 *APPROVAL PEMINJAMAN BARU* 🚨\n\nHalo *{$spv->nama}*,\nRequest peminjaman laptop unit *{$aset->no_aset}* menanti ACC Anda di sistem.");
                }
            }
    });

        return redirect()->back()->with('toast_success', 'Request Peminjaman Berhasil Dibuat dan langsung diteruskan ke Atasan.');
    }

    /**
     * Validasi Konfirmasi Persetujuan Atasan (Fase 1 / Serah Terima)
     */
    public function validatePeminjaman(Request $request, $id)
    {
        $task = Assignment::with(['aset'])->findOrFail($id);

        DB::transaction(function () use ($request, $task) {
            if ($request->keputusan === 'acc') {
                $task->update(['status' => 'menunggu_input_serah_terima', 'progress_percent' => 50]);
                $this->rekamLogRevisi($task->id, 'acc', 50, 'Peminjaman disetujui Atasan. Menunggu tim mengunggah berkas BAST lapangan.');
            } else {
                $task->update(['status' => 'ditolak_tahap_1', 'progress_percent' => 10]);
                Aset::where('id', $task->aset_id)->update(['status' => 'ready']);
                $this->rekamLogRevisi($task->id, 'revisi', 10, 'Request Peminjaman Ditolak: ' . $request->catatan);
            }
    });

        if ($request->keputusan === 'reject') {
            return redirect()->back()->with('toast_warning', 'Request peminjaman telah ditolak dan dikembalikan.');
        }

        return redirect()->back()->with('toast_success', 'Validasi Atasan berhasil diproses.');
    }

    /**
     * Mengunggah Berkas Foto Serah Lapangan & PDF BAST (Menuju Progress 80%)
     */
    public function submitSerahTerima(Request $request, $id)
    {
        $task = Assignment::findOrFail($id);

        $request->validate([
            'foto_serah'  => 'required|image|mimes:jpg,jpeg,png,webp|max:10240',
            'dokumen_pdf' => 'required|mimes:pdf|max:5120',
            'keterangan'  => 'nullable|string',
        ]);

        DB::transaction(function () use ($request, $task) {
            $pathFoto = $request->file('foto_serah')->store('lending_doc', 'public');
            $pathPdf  = $request->file('dokumen_pdf')->store('lending_pdf', 'public');

            Peminjaman::updateOrCreate(
                ['assignment_id' => $task->id],
                [
                    'aset_id'        => $task->aset_id,
                    'url_foto_serah' => $pathFoto,
                    'url_pdf_bast'   => $pathPdf,
                    'keterangan'     => $request->keterangan,
                    'updated_at'     => now(),
                ]
            );

            $task->update([
                'status'           => 'menunggu_verifikasi_final',
                'progress_percent' => 80,
            ]);

            $this->rekamLogRevisi($task->id, 'submit', 80, 'Foto fisik serah terima & PDF BAST lapangan diunggah. Menunggu verifikasi final Supervisor.');
    });

        return redirect()->back()->with('toast_success', 'Dokumentasi Foto Serah Terima dan Berkas BAST berhasil diunggah.');
    }

    /**
     * Verifikasi Final Pengesahan BAST (Fase Peminjaman Selesai 100% - Dipinjamkan)
     */
    public function validateBastFinal(Request $request, $id)
    {
        $task = Assignment::findOrFail($id);
        $request->validate([
            'keputusan' => 'required|in:acc,reject',
            'catatan'   => 'nullable|string',
        ]);

        DB::transaction(function () use ($request, $task) {
            if ($request->keputusan === 'acc') {
                // ALUR PEMINJAMAN SELESAI MUTLAK 100% ➔ STATUS "DIPINJAMKAN"
                $task->update(['status' => 'dipinjamkan', 'progress_percent' => 100]);
                Aset::where('id', $task->aset_id)->update(['status' => 'dipinjamkan']);
                $this->rekamLogRevisi($task->id, 'acc', 100, 'Verifikasi Final BAST disahkan oleh Atasan. Status Alur Peminjaman 100% Selesai (Unit Dipinjamkan).');
            } else {
                $task->update(['status' => 'menunggu_input_serah_terima', 'progress_percent' => 50]);
                $this->rekamLogRevisi($task->id, 'revisi', 50, 'Verifikasi Final BAST ditolak: ' . $request->catatan . ' (Harap unggah ulang berkas BAST valid).');
            }
    });

        if ($request->keputusan === 'reject') {
            return redirect()->back()->with('toast_warning', 'Verifikasi final ditolak, berkas dikembalikan ke tim.');
        }

        return redirect()->back()->with('toast_success', 'Verifikasi final berhasil, perangkat resmi berstatus dipinjamkan.');
    }

    /**
     * ── ALUR BARU: PENGAJUAN PENGEMBALIAN INDEPENDENT ──
     * Perhitungan direset segar terpisah dari transaksi peminjaman awal
     */
   public function ajukanPengembalian(Request $request, $id)
    {
        $request->validate([
            'foto_pengembalian'      => 'required|image|mimes:jpg,jpeg,png,webp|max:5120',
            'dokumen_pengembalian'   => 'nullable|mimes:pdf|max:10240',
            'keterangan_pengembalian' => 'nullable|string|max:1000',
        ]);

        $task = Assignment::with(['aset', 'receiver'])->findOrFail($id);

        if ($task->status !== 'dipinjamkan') {
            return redirect()->back()->with('toast_warning', 'Pengembalian hanya bisa diajukan untuk perangkat yang sedang dipinjamkan.');
        }

        DB::transaction(function () use ($request, $task) {
            $peminjaman = $task->peminjaman;
            
            // Buat record baru jika relasinya belum ada di database, atur lokasi default ke "HO"
            if (!$peminjaman) {
                $peminjaman = new \App\Models\Peminjaman([
                    'assignment_id' => $task->id,
                    'aset_id'       => $task->aset_id,
                    'nama_penerima' => $task->receiver->nama ?? '—',
                    'departemen'    => $task->receiver->departemen ?? '—',
                  'lokasi_ruang'  => $task->receiver->lokasi_ruang ?? 'HO',
                ]);
            }

            // Upload Foto Pengembalian Akhir (Wajib)
            if ($request->hasFile('foto_pengembalian')) {
                if ($peminjaman->url_foto_pengembalian) {
                    Storage::disk('public')->delete($peminjaman->url_foto_pengembalian);
                }
                $peminjaman->url_foto_pengembalian = $request->file('foto_pengembalian')->store('pengembalian/foto', 'public');
            }

            // Upload PDF Berita Acara Pengembalian (Opsional)
            if ($request->hasFile('dokumen_pengembalian')) {
                if ($peminjaman->url_pdf_pengembalian) {
                    Storage::disk('public')->delete($peminjaman->url_pdf_pengembalian);
                }
                $peminjaman->url_pdf_pengembalian = $request->file('dokumen_pengembalian')->store('pengembalian/pdf', 'public');
            }

            $peminjaman->keterangan_pengembalian = $request->keterangan_pengembalian;
            $peminjaman->save();

            // Reset kalkulasi progress khusus lajur pemulangan barang (0%)
            $task->update([
                'status'           => 'menunggu_approval_pengembalian',
                'progress_percent' => 0, 
            ]);

            $pengaju = Auth::user()->nama ?? 'User Lapangan';
            $this->rekamLogRevisi($task->id, 'return_submit', 0, "Alur pengembalian dimulai oleh {$pengaju}. Progres direset 0% (Menunggu Validasi Atasan). Catatan: " . ($request->keterangan_pengembalian ?? '—'));

            // Kirim Alarm Alert ke Atasan via Gateway
            $supervisors = User::whereIn('role', ['supervisor', 'admin'])->get();
            foreach ($supervisors as $spv) {
                if ($spv->no_telepon) {
                    $this->kirimWaInternalWismilak($spv->no_telepon,
                        "📦 *VALIDASI PENGEMBALIAN BARANG* 📦\n\nHalo *{$spv->nama}*,\nDevice unit *{$task->aset->no_aset}* telah dipulangkan dan menanti audit persetujuan Anda di sistem.");
                }
            }
        });

        return redirect()->back()->with('toast_success', 'Pengajuan pengembalian unit berhasil dikirim. Menunggu audit Supervisor.');
    }
    /**
     * ── VALIDASI PENGEMBALIAN FINAL (Supervisor / Admin) ──
     * ACC ➔ Aset kembali "Ready" di gudang logistik, Tugas ditutup ("dikembalikan")
     */
    public function validatePengembalian(Request $request, $id)
    {
        if (Auth::user()->role !== 'supervisor' && Auth::user()->role !== 'admin') {
            abort(403, 'Akses ditolak.');
        }

        $task = Assignment::findOrFail($id);
        $request->validate([
            'keputusan' => 'required|in:acc,reject',
            'catatan'   => 'nullable|string',
        ]);

        DB::transaction(function () use ($request, $task) {
            if ($request->keputusan === 'acc') {
                // ALUR KEMBALI SELESAI PENUH (100% VALID) ➔ UNIT GUDANG KEMBALI READY STOCK
                $task->update(['status' => 'dikembalikan', 'progress_percent' => 100]);
                Aset::where('id', $task->aset_id)->update(['status' => 'ready']);
                $this->rekamLogRevisi($task->id, 'return_acc', 100, 'Validasi pengembalian disetujui Atasan. Unit ditarik penuh dan dikembalikan ke status Ready Stock di gudang.');
            } else {
                // TOLAK KEMBALI ➔ BALIKKAN KE STATUS DIPINJAMKAN (PROGRES DIKUNCI KEMBALI KE 100% PINJAMAN)
                $task->update(['status' => 'dipinjamkan', 'progress_percent' => 100]);
                $this->rekamLogRevisi($task->id, 'return_reject', 100, 'Pengajuan pengembalian ditolak oleh Atasan: ' . $request->catatan . ' (Unit dikembalikan ke status sedang dipinjam).');
            }
    });

        if ($request->keputusan === 'reject') {
            return redirect()->back()->with('toast_warning', 'Pengujian validasi ditolak. Berkas pengembalian dibatalkan.');
        }

        return redirect()->back()->with('toast_success', 'Validasi sukses, unit perangkat berhasil ditarik masuk kembali ke gudang.');
    }

    /**
     * API Pull Audit Trail Logs Kronologis Terpadu
     */
    public function getTaskHistory($id)
    {
        $assignment = Assignment::with(['aset', 'receiver', 'sender'])->findOrFail($id);
        $asetData   = $assignment->aset ? [
            'jenis_alat' => 'Laptop / Notebook',
            'no_sap'     => $assignment->aset->no_sap ?? '—',
            'no_aset'    => $assignment->aset->no_aset ?? '—',
            'rfid_code'  => $assignment->aset->rfid_code ?? '—',
        ] : null;

        $logs = [];
        if ($assignment->created_at) {
            $logs[] = [
                'status_activity' => 'MANDAT REQUEST TERBIT',
                'formatted_time'  => date('d M Y H:i', strtotime($assignment->created_at)),
                'actor_name'      => 'Sistem Engine',
                'notes'           => 'Draf tiket penugasan peminjaman logistik dialokasikan.',
            ];
        }

        $revisionLogs = DB::table('assignment_revision_logs')
            ->where('assignment_id', $id)
            ->orderBy('created_at', 'asc')
            ->orderBy('id', 'asc')
            ->get();

        foreach ($revisionLogs as $rlog) {
            $act = strtolower($rlog->action_type);
            
            // Pemetaan Label Aktivitas Khusus Biar Dinamis & Jelas
            $labelActivity = 'PERUBAHAN ALUR';
            if ($act === 'submit') $labelActivity = 'SUBMIT BERKAS BAST';
            if ($act === 'acc') $labelActivity = 'PENGESAHAN ATASAN (ACC 1)';
            if ($act === 'return_submit') $labelActivity = 'PENGAJUAN KEMBALI UNIT';
            if ($act === 'return_acc') $labelActivity = 'PENGEMBALIAN SAH (END)';
            if ($act === 'return_reject') $labelActivity = 'PENGAJUAN KEMBALI DITOLAK';

            $logs[] = [
                'status_activity' => $labelActivity,
                'formatted_time'  => date('d M Y H:i', strtotime($rlog->created_at)),
                'actor_name'      => $rlog->actor_nama ?? 'User',
                'notes'           => $rlog->catatan ?? "Progres pembaruan data sirkulasi logistik. (Progress: {$rlog->progress_percent}%)",
            ];
        }

        return response()->json(['aset' => $asetData, 'logs' => $logs]);
    }

    /**
     * API Get Spesifikasi Hardware Perangkat EAV-Model (Autofill Filter)
     */
    public function getAsetDetail($id)
    {
        $aset = Aset::with(['attributes'])->findOrFail($id);

        $SKIP_ATTR = ['jenis', 'kategori', 'tipe_aset'];
        $LABEL_MAP = [
            'spec_processor'      => 'Processor',
            'spec_ram'             => 'RAM',
            'spec_storage'         => 'Storage / SSD',
            'spec_vga'             => 'VGA Card',
            'spec_ukuran_layar'    => 'Ukuran Layar',
            'spec_sistem_operasi'  => 'Sistem Operasi / OS',
            'serial_number'        => 'Serial Number',
        ];

        $ACRONYMS = ['ram', 'vga', 'ssd', 'hdd', 'cpu', 'gpu', 'os'];

        $spesifikasi = [];
        foreach ($aset->attributes as $attr) {
            $key = strtolower(trim($attr->attribute_name));
            if (in_array($key, $SKIP_ATTR)) continue;

            $val = trim($attr->attribute_value ?? '');
            if ($val === '' || $val === '-') continue;

            if (isset($LABEL_MAP[$key])) {
                $label = $LABEL_MAP[$key];
            } else {
                $namaBersih = preg_replace('/^spec_/', '', $key);
                $label = implode(' ', array_map(function ($word) use ($ACRONYMS) {
                    return in_array($word, $ACRONYMS) ? strtoupper($word) : ucfirst($word);
                }, explode('_', $namaBersih)));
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

        return response()->json([
            'id'          => $aset->id,
            'no_aset'     => $aset->no_aset,
            'no_sap'      => $aset->no_sap ?? '—',
            'rfid_code'   => $aset->rfid_code ?? null,
            'status'      => str_replace('_', ' ', $aset->status),
            'kondisi'     => $dok->kondisi   ?? 'Ready',
            'keterangan'  => $dok->keterangan ?? 'Tidak ada catatan.',
            'url_foto'    => $dok?->url_foto ? asset('storage/' . $dok->url_foto) : null,
            'spesifikasi' => $spesifikasi,
        ]);
    }
}