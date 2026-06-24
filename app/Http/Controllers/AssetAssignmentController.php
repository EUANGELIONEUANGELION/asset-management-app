<?php

namespace App\Http\Controllers;

use App\Models\Aset;
use App\Models\Assignment;
use App\Models\DokumentasiAset;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class AssetAssignmentController extends Controller
{
    // ════════════════════════════════════════════════════════════════════════
    // API WhatsApp Gateway Internal Engine PT Wismilak
    // ════════════════════════════════════════════════════════════════════════
    private function kirimWaInternalWismilak($nomorTarget, $pesan)
    {
        $nomorTarget = preg_replace('/[^0-9]/', '', $nomorTarget);

        if (empty($nomorTarget)) {
            Log::warning('WA Gateway: Nomor target kosong.');
            return;
        }

        if (strpos($nomorTarget, '62') === 0) {
            $nomorTarget = '0' . substr($nomorTarget, 2);
        }

        try {
            $response = Http::withOptions([
                'verify'          => false,
                'timeout'         => 30,
                'connect_timeout' => 15,
            ])->asJson()->post('http://wa-ge.wim-bms.com:8080/send-text', [
                'account'  => 'wismilak',
                'to'       => $nomorTarget,
                'message'  => $pesan,
                'mentions' => [],
            ]);

            if ($response->successful()) {
                Log::info("WA Gateway Sukses: Terkirim ke {$nomorTarget}. Respon: " . $response->body());
            } else {
                Log::error("WA Gateway Gagal: Status " . $response->status() . " | Body: " . $response->body());
            }
        } catch (\Exception $e) {
            Log::error('WA Gateway Exception Error : ' . $e->getMessage());
        }
    }

    // ════════════════════════════════════════════════════════════════════════
    // INDEX — Halaman Monitoring Utama (Workflow & KPI Switch View)
    // ════════════════════════════════════════════════════════════════════════
    public function index(Request $request)
    {
        $query = Assignment::with(['aset', 'receiver'])->where('jenis_tugas', 'input_baru');

        // Filter Berdasarkan Kategori Perangkat (EAV Table Join)
        if ($request->filled('filter_jenis')) {
            $query->whereHas('aset', function ($q) use ($request) {
                $q->whereIn('id', function ($sub) use ($request) {
                    $sub->select('aset_id')
                        ->from('asset_attributes')
                        ->where('attribute_name', 'jenis')
                        ->where('attribute_value', $request->filter_jenis);
                });
            });
        }

        // Filter Berdasarkan Status Alur
        if ($request->filled('filter_status')) {
            $status = $request->filter_status;
            $query->whereHas('aset', function ($q) use ($status) {
                $q->where('status', $status);
            });
        }

        // Global Search
        if ($request->filled('search')) {
            $search = '%' . trim($request->search) . '%';
            $query->where(function ($q) use ($search) {
                $q->where('deskripsi', 'like', $search)
                  ->orWhereHas('receiver', function ($uq) use ($search) {
                      $uq->where('nama', 'like', $search);
                  })
                  ->orWhereHas('aset', function ($aq) use ($search) {
                      $aq->where('no_sap', 'like', $search)
                        ->orWhere('no_aset', 'like', $search);
                  });
            });
        }

        $assignments = $query->latest()->get();
        $timUsers = User::whereIn('role', ['tim', 'officer', 'staff', 'technical support'])->get();

        // Master Checkpoints Autocomplete
        $saranCheckpoints = DB::table('master_checkpoints')->pluck('nama_poin')->toArray();

        $fotoDataPerTask = [];
        foreach ($assignments as $task) {
            $fotos = DokumentasiAset::where('aset_id', $task->aset_id)->where('jenis_dokumentasi', 'input_aset')->get();
            if ($fotos->count() > 0) {
                $fotoDataPerTask[$task->id] = [
                    'kondisi'    => $fotos->first()->kondisi,
                    'keterangan' => $fotos->first()->keterangan,
                    'fotos'      => $fotos->map(fn($f) => asset('storage/' . $f->url_foto))->toArray(),
                ];
            }
        }

        return view('master_aset.index', compact('assignments', 'timUsers', 'saranCheckpoints', 'fotoDataPerTask'));
    }

    // ════════════════════════════════════════════════════════════════════════
    // TIM LAPANGAN — Form Input (AUTO FILTER SISA POIN REVISI YANG BELUM VALID)
    // ════════════════════════════════════════════════════════════════════════
    public function formInput($id)
    {
        $assignment = Assignment::with(['aset.dokumentasi'])->findOrFail($id);

        if (Auth::user()->role !== 'admin' && Auth::user()->role !== 'supervisor' && $assignment->assigned_to !== Auth::id()) {
            return redirect()->route('master_aset.index')->with('toast_error', '🔒 Akses Ditolak! Tugas ini didelegasikan kepada petugas lain.');
        }

        // ✨ AUTO FILTER REVISION ENGINE: Tim lapangan murni hanya melihat draf checkpoint yang gagal divalidasi oleh atasan!
        $checkpoints = DB::table('assignment_checkpoints')
            ->where('assignment_id', $id)
            ->where('is_checked_svp', false)
            ->get();

        $saranBrand = DB::table('asset_attributes')->where('attribute_name', 'brand')->distinct()->pluck('attribute_value')->toArray();
        $saranTipe  = DB::table('asset_attributes')->where('attribute_name', 'tipe')->distinct()->pluck('attribute_value')->toArray();

        return view('master_aset.form_input', compact('assignment', 'checkpoints', 'saranBrand', 'saranTipe'));
    }

    // ════════════════════════════════════════════════════════════════════════
    // SUPERVISOR — Halaman Tinjauan Validasi Approval (Dual-Checking Base View)
    // ════════════════════════════════════════════════════════════════════════
    public function formApproval($id)
    {
        $assignment  = Assignment::with('aset')->findOrFail($id);

        $checkpoints = DB::table('assignment_checkpoints')
            ->where('assignment_id', $id)
            ->get();

        $fotos = DokumentasiAset::where('assignment_id', $id)->where('jenis_dokumentasi', 'input_aset')->get();

        return view('master_aset.form_approval', compact('assignment', 'checkpoints', 'fotos'));
    }

    // ════════════════════════════════════════════════════════════════════════
    // 1. SUPERVISOR — Terbitkan Instruksi Tugas & Checkpoint Baru
    // ════════════════════════════════════════════════════════════════════════
    public function storeTask(Request $request)
    {
        $request->validate([
            'assigned_to' => 'required|exists:users,id',
            'deskripsi'   => 'required|string',
            'checkpoints' => 'required|array|min:1',
        ]);

        DB::transaction(function () use ($request) {
            $aset = Aset::create([
                'no_aset'    => 'AST-' . strtoupper(Str::random(8)),
                'status'     => 'pending',
                'created_by' => Auth::id(),
            ]);

            $assignment = Assignment::create([
                'aset_id'         => $aset->id,
                'assigned_by'     => Auth::id(),
                'assigned_to'     => $request->assigned_to,
                'jenis_tugas'     => 'input_baru',
                'status'          => 'pending',
                'deskripsi'       => $request->deskripsi,
                'progress_percent'=> 0,
                'assigned_at'     => now(),
            ]);

            $poinTeksWA = "";
            foreach ($request->checkpoints as $poin) {
                $cleanPoin = trim($poin);
                if ($cleanPoin === '') continue;

                DB::table('master_checkpoints')->updateOrInsert(['nama_poin' => $cleanPoin]);
                DB::table('assignment_checkpoints')->insert([
                    'assignment_id'  => $assignment->id,
                    'nama_poin'      => $cleanPoin,
                    'is_checked_tim' => false,
                    'is_checked_svp' => false,
                    'created_at'     => now(),
                    'updated_at'     => now(),
                ]);
                $poinTeksWA .= "• {$cleanPoin}\n";
            }

            $userTim = User::find($request->assigned_to);
            if ($userTim && $userTim->no_telepon) {
                $this->kirimWaInternalWismilak(
                    $userTim->no_telepon,
                    "🚨 *NOTIFIKASI PENUGASAN BARU* 🚨\n\nHalo *{$userTim->nama}*,\nSupervisor merilis perintah pendaftaran aset baru:\n📝 _\"{$request->deskripsi}\"_\n\n*📋 DAFTAR CHECKPOINT TUGAS WAJIB:*\n{$poinTeksWA}\nSilakan masuk sistem untuk merespon tugas."
                );
            }
        });

        return redirect()->route('master_aset.index')->with('toast_success', 'Tugas logistik baru berhasil diterbitkan!');
    }

    // ════════════════════════════════════════════════════════════════════════
    // SUPERVISOR — Edit Tugas / Pengalihan Re-Assignment (Sebelum Tim Konfirmasi)
    // ════════════════════════════════════════════════════════════════════════
    public function updateTask(Request $request, $id)
    {
        $request->validate([
            'deskripsi'   => 'required|string',
            'assigned_to' => 'required|exists:users,id',
            'checkpoints' => 'required|array|min:1',
        ]);

        DB::transaction(function () use ($request, $id) {
            $assignment = Assignment::findOrFail($id);
            $userLama = User::find($assignment->assigned_to);
            $userBaru = User::find($request->assigned_to);

            $assignment->update([
                'deskripsi'   => $request->deskripsi,
                'assigned_to' => $request->assigned_to,
            ]);

            DB::table('assignment_checkpoints')->where('assignment_id', $id)->delete();

            $poinTeksWA = "";
            foreach ($request->checkpoints as $poin) {
                $cleanPoin = trim($poin);
                if ($cleanPoin === '') continue;

                DB::table('master_checkpoints')->updateOrInsert(['nama_poin' => $cleanPoin]);
                DB::table('assignment_checkpoints')->insert([
                    'assignment_id'  => $id,
                    'nama_poin'      => $cleanPoin,
                    'is_checked_tim' => false,
                    'is_checked_svp' => false,
                    'created_at'     => now(),
                    'updated_at'     => now(),
                ]);
                $poinTeksWA .= "• {$cleanPoin}\n";
            }

            if ($userBaru && $userBaru->no_telepon) {
                $this->kirimWaInternalWismilak(
                    $userBaru->no_telepon,
                    "🔄 *DELEGASI ALIHAN PENUGASAN* 🔄\n\nHalo *{$userBaru->nama}*,\nTugas pendaftaran aset dialihkan kepada Anda dari rekan sebelumnya (" . ($userLama?->nama ?? '-') . "):\n📝 _\"{$request->deskripsi}\"_\n\n*📋 ATRIBUT CHECKPOINT:*\n{$poinTeksWA}"
                );
            }
        });

        return redirect()->route('master_aset.index')->with('toast_success', 'Data penugasan & delegasi sukses diperbarui!');
    }

    // ════════════════════════════════════════════════════════════════════════
    // 2. TIM LAPANGAN — Konfirmasi Terima Tugas
    // ════════════════════════════════════════════════════════════════════════
    public function confirmTask($id)
    {
        $assignment = Assignment::findOrFail($id);

        if ($assignment->assigned_to !== Auth::id()) {
            return redirect()->route('master_aset.index')->with('toast_error', '🔒 Gagal! Anda bukan petugas yang ditunjuk untuk mandat ini.');
        }

        $waktuRilis = $assignment->assigned_at;
        $waktuSekarang = now();

        $lamaWaktuResponMenit = round(abs(strtotime($waktuSekarang) - strtotime($waktuRilis)) / 60);

        $assignment->update([
            'status'             => 'process',
            'confirmed_at'       => $waktuSekarang,
            'response_time_logs' => $lamaWaktuResponMenit,
        ]);

        return redirect()->route('master_aset.index')->with('toast_success', "Tugas diterima! Kecepatan respon Anda tercatat: {$lamaWaktuResponMenit} Menit.");
    }

    // ════════════════════════════════════════════════════════════════════════
    // 3. TIM LAPANGAN — Submit Data Spesifikasi (FIX SINKRONISASI REVISI PARSIAL)
    // ════════════════════════════════════════════════════════════════════════
    public function submitAssetData(Request $request, $id)
    {
        $request->validate([
            'no_sap'           => 'required|string',
            'jenis'            => 'required|string',
            'brand'            => 'required|string',
            'tipe'             => 'required|string',
            'status_kondisi'   => 'required|string|in:baru,baik,rusak_ringan,rusak_berat',
            'checked_points'   => 'required|array|min:1',
            'foto_dokumentasi' => 'required|array|min:1|max:5',
        ]);

        $assignment = Assignment::findOrFail($id);
        if ($assignment->assigned_to !== Auth::id()) {
            return redirect()->route('master_aset.index')->with('toast_error', '🔒 Tindakan ditolak! Hak pengisian form terkunci.');
        }

        DB::transaction(function () use ($request, $id, $assignment) {
            $aset = Aset::findOrFail($assignment->aset_id);
            $generatedQrCode = strtoupper($request->jenis) . '-' . trim($request->no_sap);

            $aset->update([
                'no_sap'    => $request->no_sap,
                'rfid_code' => $generatedQrCode,
                'status'    => 'pending_approval',
            ]);

            // ✨ UPDATE PARSIAL: Hanya nyalakan true pada poin yang sedang dikerjakan ulang oleh tim pelaksana
            if ($request->has('checked_points')) {
                DB::table('assignment_checkpoints')
                    ->where('assignment_id', $id)
                    ->whereIn('id', $request->checked_points)
                    ->update(['is_checked_tim' => true, 'updated_at' => now()]);
            }

            // Hitung akumulasi progres live murni dari kacamata tim pelaksana lapangan
            $totalCheck = DB::table('assignment_checkpoints')->where('assignment_id', $id)->count();
            $totalCheckedTim = DB::table('assignment_checkpoints')->where('assignment_id', $id)->where('is_checked_tim', true)->count();
            $percentTim = ($totalCheck > 0) ? round(($totalCheckedTim / $totalCheck) * 100) : 0;

            $assignment->update([
                'status'           => 'menunggu_validasi',
                'progress_percent' => $percentTim,
            ]);

            // Clean Up Atribut Spesifikasi EAV harian
            DB::table('asset_attributes')->where('aset_id', $aset->id)->delete();

            $skipKeys = [
                '_token', 'no_sap', 'checked_points', 'new_checked_points',
                'new_checkpoints', 'checkpoint_names', 'keterangan_dokumentasi', 'foto_dokumentasi'
            ];

            foreach ($request->except($skipKeys) as $key => $value) {
                if ($value !== null && $value !== '' && !is_array($value)) {
                    DB::table('asset_attributes')->insert([
                        'aset_id'         => $aset->id,
                        'attribute_name'  => $key,
                        'attribute_value' => (string) $value,
                        'created_at'      => now(),
                    ]);
                }
            }

            foreach ($request->file('foto_dokumentasi') as $foto) {
                $path = $foto->store('dokumentasi/' . $aset->id, 'public');
                DokumentasiAset::create([
                    'aset_id'           => $aset->id,
                    'assignment_id'     => $id,
                    'jenis_dokumentasi' => 'input_aset',
                    'kondisi'           => $request->status_kondisi,
                    'url_foto'          => $path,
                    'created_by'        => Auth::id(),
                ]);
            }

            $supervisor = User::find($assignment->assigned_by);

            // ✨ APPEND-ONLY LOG: catat setiap submit/resubmit tim lapangan ke
            // assignment_revision_logs supaya getTaskHistory() bisa menampilkan
            // SEMUA putaran submit, bukan cuma submission yang paling akhir.
            DB::table('assignment_revision_logs')->insert([
                'assignment_id'    => $id,
                'aset_id'          => $aset->id,
                'action_type'      => 'submit',
                'actor_id'         => Auth::id(),
                'actor_nama'       => Auth::user()->nama ?? null,
                'petugas_tim_id'   => $assignment->assigned_to,
                'progress_percent' => $percentTim,
                'catatan'          => null,
                'created_at'       => now(),
            ]);

            if ($supervisor && $supervisor->no_telepon) {
                $this->kirimWaInternalWismilak(
                    $supervisor->no_telepon,
                    "🔔 *NOTIFIKASI VERIFIKASI MASUK* 🔔\n\nHalo *{$supervisor->nama}*,\nPetugas telah submit data spesifikasi harian.\n📊 Progres Tim Lapangan: *{$percentTim}%*\nMohon lakukan silang check balik di sistem."
                );
            }
        });

        return redirect()->route('master_aset.index')->with('toast_success', 'Data spesifikasi unit berhasil diajukan!');
    }

    // ════════════════════════════════════════════════════════════════════════
    // 4. SUPERVISOR — ACC atau Re-Assignment Balikan Koreksi (BUG FREE FIXED)
    // ════════════════════════════════════════════════════════════════════════
  // ════════════════════════════════════════════════════════════════════════
// 4. SUPERVISOR — ACC atau Re-Assignment Balikan Koreksi (BUG FREE FIXED)
// ════════════════════════════════════════════════════════════════════════
public function verifyApproval(Request $request, $id)
{
    // 1. Validasi Payload Pengajuan dari Form Approval Atasan
    $request->validate([
        'status_keputusan' => 'required|in:acc,tolak',
        'catatan'          => 'nullable|string',
        'svp_checkpoints'  => 'nullable|array',
        'reassign_to'      => 'nullable|exists:users,id',
    ]);

    // 🛡️ GUARDIAN LOCK ACC: Supervisor HANYA boleh menerbitkan keputusan ACC
    // jika SELURUH checkpoint sudah tercentang valid olehnya. Jika ada satu
    // pun poin yang belum dicentang, request ditolak di sini sebelum masuk
    // transaksi — tidak boleh ada assignment 'completed' dengan poin kosong.
    if ($request->status_keputusan === 'acc') {
        $totalCheckpointAwal = DB::table('assignment_checkpoints')
            ->where('assignment_id', $id)
            ->count();

        $svpIdsTerkirim = array_unique($request->svp_checkpoints ?? []);
        $totalValidDicentang = DB::table('assignment_checkpoints')
            ->where('assignment_id', $id)
            ->whereIn('id', $svpIdsTerkirim)
            ->count();

        if ($totalCheckpointAwal > 0 && $totalValidDicentang < $totalCheckpointAwal) {
            return redirect()->route('master_aset.index')->with(
                'toast_error',
                '⚠️ ACC Ditolak Sistem! Masih ada checkpoint yang belum dicentang/divalidasi. Centang semua poin terlebih dahulu, atau ajukan sebagai Revisi.'
            );
        }
    }

    DB::transaction(function () use ($request, $id) {
        $assignment = Assignment::findOrFail($id);
        $aset       = Aset::findOrFail($assignment->aset_id);
        $supervisor = Auth::user();
        $petugasLama = User::find($assignment->assigned_to);

        // 2. Update status centang pembanding murni dari kacamata objektif Supervisor
        DB::table('assignment_checkpoints')->where('assignment_id', $id)->update(['is_checked_svp' => false]);
        if ($request->has('svp_checkpoints')) {
            DB::table('assignment_checkpoints')
                ->where('assignment_id', $id)
                ->whereIn('id', $request->svp_checkpoints)
                ->update(['is_checked_svp' => true]);
        }

        // 3. Hitung persentase murni total yang disetujui atasan
        $totalCheck = DB::table('assignment_checkpoints')->where('assignment_id', $id)->count();
        $totalCheckedSvp = DB::table('assignment_checkpoints')->where('assignment_id', $id)->where('is_checked_svp', true)->count();
        $finalPercent = ($totalCheck > 0) ? round(($totalCheckedSvp / $totalCheck) * 100) : 0;

        $assignment->update(['progress_percent' => $finalPercent]);

        // 4. Amankan log audit performa abadi ke tabel KPI
        DB::table('kpi_performance_logs')->insert([
            'task_id'            => $assignment->id,
            'supervisor_id'      => $supervisor->id,
            'user_tim_id'        => $assignment->assigned_to,
            'progress_percent'   => $finalPercent,
            'response_time_logs' => $assignment->response_time_logs ?? 0,
            'catatan_audit'      => $request->catatan ?? ($request->status_keputusan === 'acc' ? 'Disetujui penuh' : 'Ditolak sebagian'),
            'created_at'         => now(),
        ]);

        // 5. 🔥 GERBANG PEMISAH MUTLAK: Status ACC 100% dan Tolak Re-Assignment Berjalan Terpisah
        if ($request->status_keputusan === 'acc') {

            // 🟢 SKENARIO 1: JIKA KEPUTUSAN ACC (DISETUJUI), Status READY, Lahir QR Code
            $kategori = DB::table('asset_attributes')->where('aset_id', $aset->id)->where('attribute_name', 'jenis')->value('attribute_value') ?? 'AST';
            $generatedQrCode = strtoupper(str_replace(' ', '', $kategori)) . '-' . trim($aset->no_sap);

            $aset->update(['status' => 'ready', 'rfid_code' => $generatedQrCode]);
            $assignment->update(['status' => 'completed', 'completed_at' => now()]);

            // ✨ APPEND-ONLY LOG: rekam keputusan ACC sebelum catatan_supervisor dihapus,
            // supaya riwayat ACC tetap bisa dibaca di getTaskHistory() walau atribut
            // 'catatan_supervisor' di bawah ini dihapus.
            DB::table('assignment_revision_logs')->insert([
                'assignment_id'    => $id,
                'aset_id'          => $aset->id,
                'action_type'      => 'acc',
                'actor_id'         => $supervisor->id,
                'actor_nama'       => $supervisor->nama ?? null,
                'petugas_tim_id'   => $assignment->assigned_to,
                'progress_percent' => $finalPercent,
                'catatan'          => $request->catatan ?? 'Disetujui penuh 100% oleh sistem administrasi',
                'created_at'       => now(),
            ]);

            // Hapus catatan supervisor pada jalur ACC agar bersih, riwayat log audit tetap aman
            // tersimpan baik di tabel log KPI independen maupun assignment_revision_logs di atas.
            DB::table('asset_attributes')->where('aset_id', $aset->id)->where('attribute_name', 'catatan_supervisor')->delete();

            $userTim = User::find($assignment->assigned_to);
            if ($userTim && $userTim->no_telepon) {
                $this->kirimWaInternalWismilak($userTim->no_telepon, "✅ *VALIDASI SUKSES (100%)* ✅\n\nHalo *{$userTim->nama}*,\nSpesifikasi lolos uji 2 arah oleh Supervisor *{$supervisor->nama}*.\nQR Code resmi aktif: `{$generatedQrCode}`.");
            }

        } else {

            // 🔴 SKENARIO 2: JIKA KEPUTUSAN ADALAH TOLAK / REVISI (AUTO FILTER REVISION ENGINE)
            $targetPetugasId = $request->reassign_to ?? $assignment->assigned_to;

            // Saring poin yang tidak dicentang (is_checked_svp = false) oleh Supervisor
            $checkpointsGagal = DB::table('assignment_checkpoints')
                ->where('assignment_id', $id)
                ->where('is_checked_svp', false)
                ->get();

            $idGagalArray = $checkpointsGagal->pluck('id')->toArray();

            // Reset poin gagal agar tim pelaksana wajib verifikasi ulang di lapangan harian
            DB::table('assignment_checkpoints')
                ->where('assignment_id', $id)
                ->whereIn('id', $idGagalArray)
                ->update(['is_checked_tim' => false, 'updated_at' => now()]);

            // Hapus poin yang lolos dari rincian checkpoint agar form input tim hanya memuat sisa revisi
            DB::table('assignment_checkpoints')
                ->where('assignment_id', $id)
                ->where('is_checked_svp', true)
                ->delete();

            $poinTeksWA = "";
            foreach ($checkpointsGagal as $cpGagal) {
                $poinTeksWA .= "❌ *{$cpGagal->nama_poin}* (Belum Valid)\n";
            }

            $catatanRevisi = $request->catatan ?? "Pengerjaan belum tuntas, baru mencapai {$finalPercent}%. Mohon diperbaiki kembali.";

            // Set status ke 'process' revisi agar tombol Edit di index tetap terkunci, status menjadi PROSES INPUT di index
            $aset->update(['status' => 'pending']);
            $assignment->update([
                'status'           => 'process',
                'assigned_to'      => $request->reassign_to ?? $assignment->assigned_to,
                'progress_percent' => $finalPercent,
                'confirmed_at'     => now(),
            ]);

            DB::table('asset_attributes')->updateOrInsert(
                ['aset_id' => $aset->id, 'attribute_name' => 'catatan_supervisor'],
                ['attribute_value' => $catatanRevisi, 'updated_at' => now()]
            );

            // ✨ APPEND-ONLY LOG: simpan snapshot checkpoint yang gagal sebagai JSON
            // SEBELUM baris-baris itu dihapus/direset di atas, supaya riwayat revisi ini
            // tetap utuh selamanya di assignment_revision_logs — tidak lagi bergantung
            // pada baris assignment_checkpoints yang justru dimutasi tiap siklus revisi.
            DB::table('assignment_revision_logs')->insert([
                'assignment_id'        => $id,
                'aset_id'              => $aset->id,
                'action_type'          => 'revisi',
                'actor_id'             => $supervisor->id,
                'actor_nama'           => $supervisor->nama ?? null,
                'petugas_tim_id'       => $assignment->assigned_to, // sudah ter-update ke target baru di atas
                'reassigned_to_id'     => $request->reassign_to,
                'progress_percent'     => $finalPercent,
                'catatan'              => $catatanRevisi,
                'checkpoints_snapshot' => json_encode($checkpointsGagal->map(fn($c) => [
                    'id'        => $c->id,
                    'nama_poin' => $c->nama_poin,
                ])->values()),
                'created_at'           => now(),
            ]);

            $petugasTarget = User::find($request->reassign_to ?? $assignment->assigned_to);
            if ($petugasTarget && $petugasTarget->no_telepon) {
                $konteksDelegasi = ($petugasTarget->id == $assignment->assigned_to)
                    ? "dikembalikan kepada Anda untuk diperbaiki"
                    : "DIALIHKAN kepada Anda dari rekan sebelumnya (*" . ($petugasLama?->nama ?? '-') . "*)";

                $this->kirimWaInternalWismilak(
                    $petugasTarget->no_telepon,
                    "❌ *INSTRUKSI RE-ASSIGNMENT KOREKSI* ❌\n\nHalo *{$petugasTarget->nama}*,\n\nTugas dengan deskripsi:\n📝 _\"{$assignment->deskripsi}\"_\n\nMenyatakan *BELUM SELESAI* setelah dicek oleh Supervisor *{$supervisor->nama}*.\n📊 Progress Aktual Valid: {$finalPercent}%\n\n⚠️ *DAFTAR COMPONENT REVISI:*\n{$poinTeksWA}\n💬 *CATATAN KOREKSI ATASAN:* \n_\"{$catatanRevisi}\"_\n\nMandat ini resmi {$konteksDelegasi}. Segera perbaiki kekurangan di atas dan submit ulang spesifikasinya lewat sistem agar bisa dicek ulang. Terima kasih!"
                );
            }
        }
    });

    return redirect()->route('master_aset.index')->with('toast_success', 'Matriks audit keputusan dua arah sukses dieksekusi.');
}

    // ════════════════════════════════════════════════════════════════════════
    // 5. SUPERVISOR — Hapus Tugas Cascading (Performa KPI Saved Abadi)
    // ════════════════════════════════════════════════════════════════════════
    public function destroyTask($id)
    {
        DB::transaction(function () use ($id) {
            $assignment = Assignment::findOrFail($id);
            $asetId     = $assignment->aset_id;

            $dokList = DokumentasiAset::where('aset_id', $asetId)->get();
            foreach ($dokList as $dok) { Storage::disk('public')->delete($dok->url_foto); }

            DB::table('kpi_performance_logs')->where('task_id', $id)->update(['task_id' => null]);

            // ✨ Jangan dihapus — lepas referensinya saja, sama seperti pola kpi_performance_logs
            // di atas. Riwayat revisi tugas yang sudah dihapus tetap bisa diaudit lewat
            // assignment_revision_logs walau assignment-nya sendiri sudah tidak ada.
            DB::table('assignment_revision_logs')->where('assignment_id', $id)->update(['assignment_id' => null]);

            DB::table('assignment_checkpoints')->where('assignment_id', $id)->delete();
            $assignment->delete();
            DB::table('asset_attributes')->where('aset_id', $asetId)->delete();
            DB::table('dokumentasi_aset')->where('aset_id', $asetId)->delete();
            Aset::where('id', $asetId)->delete();
        });

        return redirect()->route('master_aset.index')->with('toast_success', 'Tugas fisik dihapus permanen, draf statistik KPI tim tetap aman disimpan!');
    }

    // ════════════════════════════════════════════════════════════════════════
    // API ENDPOINTS — AJAX JSON Fetch Engine
    // ════════════════════════════════════════════════════════════════════════
public function getTaskHistory($id)
    {
        $assignment = Assignment::with(['aset', 'receiver', 'sender'])->findOrFail($id);
        $asetData = null;

        if ($assignment->aset) {
            $jenisAlat = DB::table('asset_attributes')->where('aset_id', $assignment->aset_id)->where('attribute_name', 'jenis')->value('attribute_value');
            $asetData = [
                'jenis_alat' => $jenisAlat ?? 'Menunggu Input...',
                'no_sap'     => $assignment->aset->no_sap ?? 'Menunggu Input...',
                'no_aset'    => $assignment->aset->no_aset ?? '—',
                'rfid_code'  => $assignment->aset->rfid_code ?? 'Belum Terbit',
            ];
        }

        $logs = [];
        $supervisor = User::find($assignment->assigned_by);
        $petugasTim = User::find($assignment->assigned_to);

        // 1. TAHAP 1: Rilis / Delegasi Penugasan
        if ($assignment->assigned_at) {
            $logs[] = [
                'status_activity' => 'TUGAS DITERBITKAN',
                'formatted_time'  => date('d M Y H:i', strtotime($assignment->assigned_at)),
                'actor_name'      => $supervisor ? $supervisor->nama : 'Supervisor IT',
                'notes'           => "Instruksi rilis/delegasi awal penugasan sistem.",
            ];
        }

        // 2. TAHAP 2: Konfirmasi Terima Tugas oleh Tim
        if ($assignment->confirmed_at) {
            $logs[] = [
                'status_activity' => 'CONFIRM TUGAS',
                'formatted_time'  => date('d M Y H:i', strtotime($assignment->confirmed_at)),
                'actor_name'      => $petugasTim ? $petugasTim->nama : 'Tim Pelaksana',
                'notes'           => "Mandat diterima pelaksana. Kecepatan respon: " . ($assignment->response_time_logs ?? 0) . " Menit.",
            ];
        }

        // 3 & 4. SIKLUS SUBMIT <-> REVISI/ACC — dibaca dari assignment_revision_logs
        $revisionLogs = DB::table('assignment_revision_logs')
            ->where('assignment_id', $id)
            ->orderBy('created_at', 'asc')
            ->orderBy('id', 'asc')
            ->get();

        foreach ($revisionLogs as $rlog) {
            if ($rlog->action_type === 'submit') {
                $logs[] = [
                    'status_activity' => 'SUBMIT SPESIFIKASI',
                    'formatted_time'  => date('d M Y H:i', strtotime($rlog->created_at)),
                    'actor_name'      => $rlog->actor_nama ?? 'Tim Pelaksana',
                    'notes'           => "Pengajuan data spesifikasi & dokumentasi unit selesai di-input. Progress Mandat: " . ($rlog->progress_percent ?? 0) . "%",
                ];
            } elseif ($rlog->action_type === 'acc') {
                $logs[] = [
                    'status_activity' => 'DISETUJUI / ACC ADMIN',
                    'formatted_time'  => date('d M Y H:i', strtotime($rlog->created_at)),
                    'actor_name'      => $rlog->actor_nama ?? 'Supervisor IT',
                    'notes'           => "Evaluasi Atasan: \"{$rlog->catatan}\" — Akumulasi Valid: " . ($rlog->progress_percent ?? 0) . "%",
                ];
            } elseif ($rlog->action_type === 'revisi') {
                $poinGagal = '';
                $snapshot = json_decode($rlog->checkpoints_snapshot ?? '[]', true) ?: [];
                foreach ($snapshot as $cp) {
                    $poinGagal .= "❌ {$cp['nama_poin']} ";
                }

                $logs[] = [
                    'status_activity' => 'REASSIGN KOREKSI (REVISI)',
                    'formatted_time'  => date('d M Y H:i', strtotime($rlog->created_at)),
                    'actor_name'      => $rlog->actor_nama ?? 'Supervisor IT',
                    'notes'           => "Evaluasi Atasan: \"{$rlog->catatan}\" — Akumulasi Valid: " . ($rlog->progress_percent ?? 0) . "% | Gagal: {$poinGagal}",
                ];
            }
        }

        // Fallback: Penugasan dibuat sebelum migrasi revision_logs (data legacy)
        if ($revisionLogs->isEmpty()) {
            $submissionCheck = DokumentasiAset::where('assignment_id', $id)
                ->where('jenis_dokumentasi', 'input_aset')
                ->latest()
                ->first();

            if ($submissionCheck) {
                $logs[] = [
                    'status_activity' => 'SUBMIT SPESIFIKASI',
                    'formatted_time'  => date('d M Y H:i', strtotime($submissionCheck->created_at)),
                    'actor_name'      => $petugasTim ? $petugasTim->nama : 'Tim Pelaksana',
                    'notes'           => "Pengajuan data spesifikasi & dokumentasi unit selesai di-input. Progress Mandat: " . ($assignment->progress_percent ?? 0) . "%",
                ];
            }

            $catatanSvp = DB::table('asset_attributes')
                ->where('aset_id', $assignment->aset_id)
                ->where('attribute_name', 'catatan_supervisor')
                ->first();

            $isCompleted = ($assignment->aset?->status === 'ready' || $assignment->status === 'completed');

            if ($catatanSvp || $isCompleted) {
                $statusLabel = $isCompleted ? 'DISETUJUI / ACC ADMIN' : 'REASSIGN KOREKSI (REVISI)';
                $waktuAudit = $catatanSvp ? $catatanSvp->updated_at : ($assignment->completed_at ?? now());

                $logs[] = [
                    'status_activity' => $statusLabel,
                    'formatted_time'  => date('d M Y H:i', strtotime($waktuAudit)),
                    'actor_name'      => $supervisor ? $supervisor->nama : 'Supervisor IT',
                    'notes'           => "Evaluasi Atasan: \"" . ($catatanSvp->attribute_value ?? 'Disetujui penuh 100% oleh sistem administrasi') . "\" — Akumulasi Valid: " . ($assignment->progress_percent ?? 0) . "%",
                ];
            }
        }

        return response()->json([
            'aset' => $asetData,
            'logs' => $logs
        ]);
    }
}