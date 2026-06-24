<?php

namespace App\Http\Controllers;

use App\Models\Assignment;
use App\Models\Aset;
use App\Models\User;
use App\Models\DokumentasiAset;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;

class DistributionController extends Controller
{
    /**
     * PRIVATE ENGINE — API WhatsApp Gateway PT Wismilak
     * Sesuai dengan skema Postman yang sukses menggunakan key 'to' dan format '08...'
     */
    private function kirimWaInternalWismilak($nomorTarget, $pesan)
    {
        // 1. Sanitasi Nomor Target (Hapus spasi, strip, atau karakter non-angka)
        $nomorTarget = preg_replace('/[^0-9]/', '', $nomorTarget);

        if (empty($nomorTarget)) {
            Log::warning('WA Gateway: Nomor target kosong.');
            return;
        }

        // 2. Normalisasi: Jika nomor tidak sengaja diawali '628...', ubah kembali ke '08...'
        if (strpos($nomorTarget, '62') === 0) {
            $nomorTarget = '0' . substr($nomorTarget, 2);
        }

        try {
            $response = Http::withOptions([
                'verify'          => false,
                'timeout'         => 15,
                'connect_timeout' => 5,
            ])->asJson()->post('http://wa-ge.wim-bms.com:8080/send-text', [
                'account'  => 'wismilak',
                'to'       => $nomorTarget, // Fix: Menggunakan 'to' sesuai spek gateway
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

    /**
     * APPEND-ONLY AUDIT ENGINE: Pencatat riwayat log transisi rantai pasok logistik transparan
     */
    private function rekamLogRevisiDistribusi($assignment_id, $action_type, $progress_percent, $catatan = null, $snapshots = null)
    {
        $assignment = Assignment::find($assignment_id);
        if (!$assignment) return;

        DB::table('assignment_revision_logs')->insert([
            'assignment_id'        => $assignment->id,
            'aset_id'              => $assignment->aset_id,
            'action_type'          => $action_type,
            'actor_id'             => Auth::id(),
            'actor_nama'           => Auth::user()->nama ?? 'System Engine',
            'petugas_tim_id'       => $assignment->assigned_to,
            'progress_percent'     => $progress_percent,
            'catatan'              => $catatan,
            'checkpoints_snapshot' => $snapshots ? json_encode($snapshots) : null,
            'created_at'           => now(),
        ]);
    }

    /**
     * HELPER LOG KPI: Pencatat log performa kinerja anggota tim
     */
    private function rekamKpiLogs($task_id, $supervisor_id, $user_tim_id, $progress, $catatan)
    {
        DB::table('kpi_performance_logs')->insert([
            'task_id'            => $task_id,
            'supervisor_id'      => $supervisor_id,
            'user_tim_id'        => $user_tim_id,
            'progress_percent'   => $progress,
            'response_time_logs' => 0,
            'catatan_audit'      => $catatan,
            'created_at'         => now(),
        ]);
    }

    /**
     * 1. INDEX — Monitoring Mutasi Logistik (Terfilter: 1 Aset = 1 Baris Paling Baru)
     */
   public function index(Request $request)
    {
        // 1. Ambil ID Penugasan TERBARU (Latest) untuk setiap aset_id agar tidak duplikat
        $latestAssignmentIds = Assignment::whereIn('jenis_tugas', ['distribusi_divisi', 'pembuatan_bast'])
            ->select(DB::raw('MAX(id) as id'))
            ->groupBy('aset_id')
            ->pluck('id');

        // 2. Tarik data lengkap hanya untuk ID penugasan terbaru tersebut
        $query = Assignment::with(['aset', 'aset.attributes', 'receiver', 'sender'])
            ->whereIn('id', $latestAssignmentIds);

        // 3. Hak akses filter (Supervisor / Admin / Tim) tetap aman
        if (Auth::user()->role === 'supervisor') {
            $query->where('assigned_by', Auth::user()->id);
        } elseif (!in_array(Auth::user()->role, ['admin'])) {
            $query->where('assigned_to', Auth::user()->id);
        }

        // 4. Fitur pencarian barang
        if ($request->filled('search')) {
            $search = '%' . trim($request->search) . '%';
            $query->where(function ($q) use ($search) {
                $q->where('deskripsi', 'like', $search)
                  ->orWhereHas('receiver', function ($uq) use ($search) {
                      $uq->where('nama', 'like', $search);
                  })
                  ->orWhereHas('aset', function ($aq) use ($search) {
                      $aq->where('no_aset', 'like', $search)
                         ->orWhere('no_sap', 'like', $search);
                  });
            });
        }

        // 5. Eksekusi data
        $kirimBarang = $query->latest()->get();

        foreach ($kirimBarang as $task) {
            $task->detail_pindah = DB::table('perpindahan_aset')
                ->where('aset_id', $task->aset_id)
                ->first();
        }

        $timUsers = User::whereIn('role', ['tim', 'officer', 'staff', 'technical support'])->get();
        
        // ─── 🛡️ PENGAMAN TINGKAT TINGGI (MODUL DROP DOWN FILTER) ───
        // Cari semua ID aset yang sedang aktif berada di modul antrean peminjaman laptop (kecuali reject)
        $lendingAssetIds = Assignment::where('jenis_tugas', 'peminjaman_laptop')
            ->whereNotIn('status', ['ditolak_tahap_1'])
            ->pluck('aset_id');

        // Tampilkan stock ready dengan syarat mutlak: bukan status 'dipinjamkan' dan tidak ada di antrean lending
        $readyAssets = Aset::with('attributes')
            ->where('status', 'ready')
            ->where('status', '!=', 'dipinjamkan')
            ->whereNotIn('id', $lendingAssetIds)
            ->get();

        return view('perpindahan.kirim_barang', compact('kirimBarang', 'timUsers', 'readyAssets'));
    }
    /**
     * 2. SUPERVISOR/ADMIN — Menerbitkan Penugasan Distribusi
     * BPMN: Status awal diset 'belum_dikonfirmasi' (0% progress)
     */
    public function tugaskanDistribusi(Request $request)
    {
        $this->cekHakSupervisorAdmin();

        $request->validate([
            'aset_id'     => 'required|exists:aset,id',
            'assigned_to' => 'required|exists:users,id',
            'deskripsi'   => 'required|string',
        ]);

        $asetCek = Aset::findOrFail($request->aset_id);
        if (in_array($asetCek->status, ['dalam_distribusi', 'pending_reassignment'])) {
            return redirect()->back()->with('toast_error', '⚠️ Gagal! Aset ini sedang berjalan dalam proses distribusi lain.');
        }

        try {
            $task = DB::transaction(function () use ($request, $asetCek) {
                $asetCek->update(['status' => 'dalam_distribusi']);

                $assignment = Assignment::create([
                    'aset_id'      => $request->aset_id,
                    'assigned_by'  => Auth::user()->id,
                    'assigned_to'  => $request->assigned_to,
                    'jenis_tugas'  => 'distribusi_divisi',
                    'status'       => 'belum_dikonfirmasi',
                    'deskripsi'    => $request->deskripsi,
                    'progress_percent' => 0,
                    'confirmed_at' => null, 
                    'created_at'   => now(),
                ]);

                $this->rekamLogRevisiDistribusi($assignment->id, 'revisi', 0, 'Mandat penugasan kirim barang diterbitkan (Progress: 0%).');
                $this->rekamKpiLogs($assignment->id, Auth::id(), $request->assigned_to, 0, 'Penugasan distribusi diserahkan.');
                return $assignment;
            });
        } catch (\Exception $e) {
            Log::error('tugaskanDistribusi gagal: ' . $e->getMessage());
            return redirect()->back()->with('toast_error', 'Gagal menerbitkan penugasan.');
        }

        $task->load(['receiver', 'aset']);

        if ($task->receiver && $task->receiver->no_telepon) {
            $this->kirimWaInternalWismilak(
                $task->receiver->no_telepon,
                "*ORDER PENUGASAN BARU — SEGERA KONFIRMASI*\n\n" .
                "Halo " . $task->receiver->nama . ",\n" .
                "Surat kirim barang diterbitkan dengan ID: #" . $task->id . ".\n" .
                "📦 Unit Asset: *" . ($task->aset?->no_aset ?? '-') . "*\n" .
                "📝 Instruksi: " . $task->deskripsi . "\n\n" .
                "Klik 'Konfirmasi Ambil Barang' di gudang sebelum pengiriman!"
            );
        }

        return redirect()->back()->with('toast_success', 'Surat penugasan berhasil dirilis! Menunggu konfirmasi pengambilan barang.');
    }

    /**
     * USER TIM — Konfirmasi pengambilan fisik barang di gudang
     * BPMN Trigger: Mengubah status 'belum_dikonfirmasi' -> 'sedang_dikerjakan' (Progress naik 25%)
     */
    public function konfirmasiAmbilBarang($id)
    {
        $task = Assignment::findOrFail($id);

        if ($task->assigned_to != Auth::id()) {
            abort(403);
        }

        if ($task->status !== 'belum_dikonfirmasi') {
            return redirect()->back()->with('toast_warning', '⚠️ Tugas ini sudah dikonfirmasi sebelumnya.');
        }

        try {
            DB::transaction(function () use ($task) {
                $task->update([
                    'status'           => 'sedang_dikerjakan', 
                    'progress_percent' => 25, 
                    'confirmed_at'     => now(),             
                ]);
                $this->rekamLogRevisiDistribusi($task->id, 'submit', 25, 'Kurir logistik konfirmasi ambil barang dari gudang (Progress: 25%).');
                $this->rekamKpiLogs($task->id, $task->assigned_by, $task->assigned_to, 25, 'Barang diambil dari gudang.');
            });
            
            return redirect()->back()->with('toast_success', '📦 Konfirmasi berhasil! Barang resmi Anda ambil dari gudang. Silakan lakukan pengiriman dan input data penerima.');
        } catch (\Exception $e) {
            Log::error('konfirmasiAmbilBarang gagal: ' . $e->getMessage());
            return redirect()->back()->with('toast_error', 'Gagal melakukan konfirmasi.');
        }
    }

    /**
     * 3. SUPERVISOR/ADMIN — Edit Penugasan (termasuk pemindahan rute re-assign)
     * BPMN Reset Stage: Jika tugas sudah dikonfirmasi, di-reset ke belum_dikonfirmasi (0%)
     */
    public function editPenugasan(Request $request, $id)
    {
        $this->cekHakSupervisorAdmin();

        $task = Assignment::with(['aset', 'receiver'])->findOrFail($id);

        if (!in_array($task->status, ['belum_dikonfirmasi', 'sedang_dikerjakan'])) {
            return redirect()->back()->with('toast_error', '⚠️ Penugasan tidak dapat diedit karena sudah masuk proses validasi atau telah selesai.');
        }

        $request->validate([
            'assigned_to' => 'required|exists:users,id',
            'deskripsi'   => 'required|string',
        ]);

        $oldAssignedTo = $task->assigned_to;
        $oldStatus     = $task->status;
        $oldPetugas    = $task->receiver; 
        $isReassigned  = (int) $oldAssignedTo !== (int) $request->assigned_to;

        $petugasLamaSudahPegangBarang = $task->jenis_tugas === 'distribusi_divisi'
            && $oldStatus === 'sedang_dikerjakan'
            && !is_null($task->confirmed_at);

        $perluKonfirmasiUlang = $isReassigned && $petugasLamaSudahPegangBarang;

        try {
            DB::transaction(function () use ($request, $task, $isReassigned, $perluKonfirmasiUlang, $oldAssignedTo) {
                $dataUpdate = [
                    'assigned_to' => $request->assigned_to,
                    'deskripsi'   => $request->deskripsi,
                ];

                if ($perluKonfirmasiUlang) {
                    $dataUpdate['status']           = 'belum_dikonfirmasi';
                    $dataUpdate['confirmed_at']     = null;
                    $dataUpdate['progress_percent'] = 0;
                    $dataUpdate['catatan_supervisor'] = null;
                }

                $task->update($dataUpdate);

                $catatanLog = $isReassigned
                    ? "Tugas dialihkan oleh Supervisor ke Petugas ID #{$request->assigned_to} (Progress: {$task->progress_percent}%)."
                    : "Instruksi penugasan kerja distribusi direvisi Atasan (Progress: {$task->progress_percent}%).";

                if ($perluKonfirmasiUlang) {
                    $catatanLog .= ' Status di-reset ke Menunggu Kurir karena pengalihan rute memerlukan konfirmasi ulang unit fisik.';
                }

                $this->rekamLogRevisiDistribusi($task->id, 'revisi', $task->progress_percent, $catatanLog);
                $this->rekamKpiLogs($task->id, Auth::id(), $request->assigned_to, $task->progress_percent, 'Penugasan/Instruksi diedit atasan.');
            });
        } catch (\Exception $e) {
            Log::error('editPenugasan gagal: ' . $e->getMessage());
            return redirect()->back()->with('toast_error', 'Gagal mengupdate penugasan.');
        }

        $task->load(['receiver', 'aset']);

        if ($task->receiver && $task->receiver->no_telepon) {
            if ($isReassigned) {
                $pesanBaru = "🔄 *TUGAS BARU DILIMPAHKAN KE ANDA*\n\n" .
                    "Halo " . $task->receiver->nama . ",\n" .
                    "Anda menerima limpahan tugas (#" . $task->id . ") unit *" . ($task->aset?->no_aset ?? '-') . "*.\n" .
                    "📝 Instruksi: " . $task->deskripsi . "\n\n";

                if ($perluKonfirmasiUlang) {
                    $pesanBaru .= "⚠️ *Perhatian:* Tugas ini sempat ditangani rekan sebelumnya. Anda WAJIB melakukan konfirmasi ulang unit fisik dan mengklik tombol 'Konfirmasi Ambil Barang' sebelum pengiriman.";
                } else {
                    $pesanBaru .= "Silakan konfirmasi ambil barang di gudang terlebih dahulu.";
                }
                $this->kirimWaInternalWismilak($task->receiver->no_telepon, $pesanBaru);
            } else {
                $this->kirimWaInternalWismilak(
                    $task->receiver->no_telepon,
                    "✏️ *PENUGASAN DISTRIBUSI DIPERBARUI*\n\n" .
                    "Halo " . $task->receiver->nama . ",\n" .
                    "Penugasan unit *" . ($task->aset?->no_aset ?? '-') . "* (#" . $task->id . ") telah diperbarui oleh Supervisor.\n" .
                    "📝 Instruksi: " . $task->deskripsi . "\n\n" .
                    "Silakan cek kembali platform."
                );
            }
        }

        if ($isReassigned && $oldPetugas && $oldPetugas->no_telepon) {
            $this->kirimWaInternalWismilak(
                $oldPetugas->no_telepon,
                "↪️ *TUGAS DIALIHKAN KE PETUGASAN LAIN*\n\n" .
                "Halo " . $oldPetugas->nama . ",\n" .
                "Tugas (#" . $task->id . ") untuk unit *" . ($task->aset?->no_aset ?? '-') . "* dialihkan ke petugas lain oleh Supervisor."
            );
        }

        return redirect()->back()->with('toast_success', 'Penugasan berhasil diperbarui dan disinkronkan.');
    }

    /**
     * 4. SUPERVISOR/ADMIN — Hapus Penugasan
     */
    public function hapusPenugasan($id)
    {
        $this->cekHakSupervisorAdmin();

        $task = Assignment::with(['aset'])->findOrFail($id);

        if ($task->status === 'selesai_acc') {
            return redirect()->back()->with('toast_error', '⚠️ Penugasan selesai tidak dapat dihapus.');
        }

        try {
            DB::transaction(function () use ($task) {
                if ($task->jenis_tugas === 'distribusi_divisi') {
                    $task->aset?->update(['status' => 'ready']);
                    DB::table('perpindahan_aset')->where('aset_id', $task->aset_id)->delete();
                }

                if ($task->jenis_tugas === 'pembuatan_bast') {
                    $task->aset?->update(['status' => 'dalam_distribusi']);
                    DB::table('perpindahan_aset')->where('aset_id', $task->aset_id)->update([
                        'url_foto_bast'        => null,
                        'url_dokumen_bast_pdf' => null,
                        'updated_at'           => now(),
                    ]);
                }

                DB::table('assignment_revision_logs')->where('assignment_id', $task->id)->update(['assignment_id' => null]);
                DB::table('kpi_performance_logs')->where('task_id', $task->id)->delete();

                DokumentasiAset::where('assignment_id', $task->id)->delete();
                $task->delete();
            });
        } catch (\Exception $e) {
            Log::error('hapusPenugasan gagal: ' . $e->getMessage());
            return redirect()->back()->with('toast_error', 'Gagal menghapus penugasan.');
        }

        $pesanSukses = $task->jenis_tugas === 'pembuatan_bast'
            ? 'Penugasan BAST berhasil dihapus. Berkas BAST yang belum tervalidasi telah dibersihkan dan status aset dikembalikan ke "Dalam Distribusi".'
            : 'Penugasan berhasil dihapus dan status aset dikembalikan ke "Ready".';

        return redirect()->back()->with('toast_success', $pesanSukses);
    }

    /**
     * 5. USER TIM — Input Data Penerima & Upload Foto Serah Terima (Progress: 67%)
     */
  public function simpanInputPenerima(Request $request, $id)
    {
        $task = Assignment::with(['sender', 'aset'])->findOrFail($id);

        if ($task->assigned_to != Auth::id()) {
            abort(403);
        }

        if ($task->status !== 'sedang_dikerjakan' || $task->jenis_tugas !== 'distribusi_divisi') {
            return back()->with('toast_warning', '⚠️ Gagal: Status alur kerja tidak valid untuk penginputan.');
        }

        $request->validate([
            'nama_penerima'  => 'required|string|max:255',
            'departemen'     => ['required', Rule::in(['Factory', 'Filter Rods', 'Marketing', 'Sales Field', 'Human Resource', 'Information Technology', 'Finance, Accounting & Tax', 'Support'])],
            'sub_departemen' => 'required|string|max:255',
            'lokasi'         => 'required|string|max:255',
            'keterangan'     => 'nullable|string',
            'foto_bukti'     => 'required|image|mimes:jpg,jpeg,png|max:20480', 
        ]);

        try {
            DB::transaction(function () use ($request, $id, $task) {
                $pathFoto = $request->file('foto_bukti')->store('dokumentasi_distribusi', 'public');

                DB::table('perpindahan_aset')->updateOrInsert(
                    ['aset_id' => $task->aset_id],
                    [
                        'assignment_id'       => $task->id,
                        'kurir_id'            => $task->assigned_to,
                        'nama_penerima'       => $request->nama_penerima,
                        'departemen'          => $request->departemen,
                        'sub_departemen'      => $request->sub_departemen,
                        'lokasi_ruang'        => $request->lokasi,
                        'keterangan_lapangan' => $request->keterangan,
                        'url_foto_bukti'      => $pathFoto,
                        'created_at'          => now(),
                        'updated_at'          => now(),
                    ]
                );

                $task->update([
                    'status'             => 'menunggu_validasi',
                    'progress_percent'   => 67, // Laporan serah terima harian = 67%
                    'catatan_supervisor' => null,
                ]);

                DokumentasiAset::create([
                    'aset_id'           => $task->aset_id,
                    'assignment_id'     => $task->id,
                    'created_by'        => Auth::id(),
                    'jenis_dokumentasi' => 'perpindahan',
                    'kondisi'           => 'baik',
                    'keterangan'        => 'Tim input data serah terima fisik di divisi ' . $request->departemen,
                    'url_foto'          => $pathFoto,
                ]);

                $this->rekamLogRevisiDistribusi($task->id, 'submit', 67, 'Laporan penerimaan serah terima lapangan disubmit Tim Pelaksana (Progress: 67%).');
                $this->rekamKpiLogs($task->id, $task->assigned_by, $task->assigned_to, 67, 'Submit pelaporan penerimaan awal logistik.');
            });
        } catch (\Exception $e) {
            Log::error('simpanInputPenerima gagal: ' . $e->getMessage());
            return redirect()->back()->with('toast_error', 'Gagal menyimpan laporan.');
        }

        if ($task->sender && $task->sender->no_telepon) {
            $this->kirimWaInternalWismilak(
                $task->sender->no_telepon,
                "📢 *LAPORAN SERAH TERIMA MASUK — MOHON SEGERA VALIDASI*\n\n" .
                "Halo Supervisor " . $task->sender->nama . ",\n" .
                "Tim telah menyelesaikan pengiriman lapangan unit *" . ($task->aset?->no_aset ?? '-') . "*.\n" .
                "📋 ID Penugasan: #" . $task->id . "\n" .
                "👤 Penerima: " . $request->nama_penerima . " (" . $request->departemen . ")\n\n" .
                "Mohon segera lakukan pengecekan!"
            );
        }

        return redirect()->back()->with('toast_success', 'Laporan serah terima berhasil disimpan! Status: Menunggu Validasi Supervisor.');
    }
    /**
     * 6. SUPERVISOR/ADMIN — Validasi Laporan Distribusi Awal (ACC 100% / REJECT Re-assign 67%)
     */
   public function validasiSupervisor(Request $request, $id)
    {
        $this->cekHakSupervisorAdmin();

        $task = Assignment::with(['aset', 'receiver'])->findOrFail($id);

        if ($task->status !== 'menunggu_validasi' || $task->jenis_tugas !== 'distribusi_divisi') {
            return redirect()->back()->with('toast_error', '⚠️ Penugasan ini tidak dalam status menunggu validasi distribusi awal.');
        }

        $request->validate([
            'keputusan' => 'required|in:acc,reject',
            'catatan'   => 'nullable|string',
        ]);

        $detailPindah = DB::table('perpindahan_aset')->where('aset_id', $task->aset_id)->first();

        if ($request->keputusan === 'acc') {
            try {
                DB::transaction(function () use ($task, $detailPindah, $request) {
                    $task->update([
                        'status'             => 'selesai_acc',
                        'progress_percent'   => 100, // ACC Distribusi awal = 100%
                        'catatan_supervisor' => 'Distribusi awal valid. Perintah BAST aktif.',
                    ]);

                    $this->rekamLogRevisiDistribusi($task->id, 'acc', 100, 'Distribusi awal divalidasi dan disetujui penuh (ACC) oleh Supervisor (Progress: 100%).');

                    DB::table('kpi_performance_logs')->insert([
                        'task_id'            => $task->id,
                        'supervisor_id'      => Auth::id(),
                        'user_tim_id'        => $task->assigned_to,
                        'progress_percent'   => 100,
                        'response_time_logs' => $task->response_time_logs ?? 0,
                        'catatan_audit'      => 'Validasi distribusi awal disetujui penuh atasan: ' . ($request->catatan ?? 'Disetujui'),
                        'created_at'         => now(),
                    ]);

                    Assignment::create([
                        'aset_id'      => $task->aset_id,
                        'assigned_by'  => Auth::user()->id,
                        'assigned_to'  => $task->assigned_to,
                        'jenis_tugas'  => 'pembuatan_bast',
                        'status'       => 'sedang_dikerjakan', 
                        'deskripsi'    => 'PERINTAH RESMI BAST: Temui kembali ' .
                            ($detailPindah->nama_penerima ?? 'Staff') .
                            ' dari divisi ' . ($detailPindah->departemen ?? 'Divisi') .
                            ', ambil berkas fisik BAST bertandatangan, lalu upload di sini.',
                        'created_at'   => now(),
                    ]);
                });
            } catch (\Exception $e) {
                Log::error('validasiSupervisor ACC gagal: ' . $e->getMessage());
                return redirect()->back()->with('toast_error', 'Gagal menyimpan keputusan.');
            }

            if ($task->receiver && $task->receiver->no_telepon) {
                $this->kirimWaInternalWismilak(
                    $task->receiver->no_telepon,
                    "✅ *DISTRIBUSI ACC — PERINTAH BAST AKTIF*\n\n" .
                    "Halo " . $task->receiver->nama . ",\n\n" .
                    "Laporan serah terima unit *" . ($task->aset?->no_aset ?? '-') . "* disetujui.\n" .
                    "📄 *Tugas Anda Sekarang:*\n" .
                    "Ambil cetakan dokumen BAST fisik, minta tanda tangan basah penerima, foto bersama user, kemudian upload kembali di sistem!"
                );
            }

            return redirect()->back()->with('toast_success', 'Laporan ACC! Sub-tugas BAST otomatis dirilis & notifikasi WhatsApp dikirim ke Tim.');
        }

        if (empty($request->catatan)) {
            return redirect()->back()->with('toast_error', '⚠️ Catatan koreksi wajib diisi saat menolak laporan.');
        }

        try {
            DB::transaction(function () use ($task, $request) {
                $task->update([
                    'status'             => 'sedang_dikerjakan', 
                    'progress_percent'   => 67,
                    'catatan_supervisor' => $request->catatan,
                ]);
                
                $this->rekamLogRevisiDistribusi($task->id, 'revisi', 67, 'Supervisor menolak/revisi laporan lapangan: ' . $request->catatan);

                DB::table('kpi_performance_logs')->insert([
                    'task_id'            => $task->id,
                    'supervisor_id'      => Auth::id(),
                    'user_tim_id'        => $task->assigned_to,
                    'progress_percent'   => 67,
                    'response_time_logs' => $task->response_time_logs ?? 0,
                    'catatan_audit'      => 'Tolak laporan, butuh perbaikan lapangan. Catatan: ' . $request->catatan,
                    'created_at'         => now(),
                ]);
            });
        } catch (\Exception $e) {
            Log::error('validasiSupervisor Reject gagal: ' . $e->getMessage());
            return redirect()->back()->with('toast_error', 'Gagal menyimpan keputusan.');
        }

        if ($task->receiver && $task->receiver->no_telepon) {
            $this->kirimWaInternalWismilak(
                $task->receiver->no_telepon,
                "⚠️ *LAPORAN DISTRIBUSI DITOLAK — MOHON PERBAIKI*\n\n" .
                "Halo " . $task->receiver->nama . ",\n" .
                "Laporan unit *" . ($task->aset?->no_aset ?? '-') . "* dikembalikan oleh Supervisor.\n" .
                "💬 *Catatan Koreksi:* \"" . $request->catatan . "\"\n\n" .
                "Segera buka form dan perbaiki data lapangan sesuai instruksi di atas."
            );
        }

        return redirect()->back()->with('toast_warning', 'Laporan ditolak! Tugas otomatis dikembalikan ke Tim dengan catatan revisi.');
    }

    /**
     * 7. USER TIM — Upload Dokumen BAST (Progress: 85%)
     */
   public function simpanBast(Request $request, $id)
    {
        $task = Assignment::with(['sender', 'aset'])->findOrFail($id);

        if ($task->assigned_to != Auth::id()) {
            abort(403);
        }

        if ($task->jenis_tugas !== 'pembuatan_bast' || $task->status !== 'sedang_dikerjakan') {
            return back()->with('toast_warning', '⚠️ Gagal: Status alur kerja tidak valid untuk upload BAST.');
        }

        $request->validate([
            'foto_bast'    => 'required|image|mimes:jpg,jpeg,png|max:20480',
            'dokumen_bast' => 'nullable|mimes:pdf|max:5120',
            'keterangan'   => 'nullable|string',
        ]);

        try {
            DB::transaction(function () use ($request, $id, $task) {
                $pathFotoBast = $request->file('foto_bast')->store('dokumentasi_bast', 'public');
                $pathDokBast  = $request->hasFile('dokumen_bast')
                    ? $request->file('dokumen_bast')->store('dokumen_bast_pdf', 'public')
                    : null;

                DB::table('perpindahan_aset')
                    ->where('aset_id', $task->aset_id)
                    ->update([
                        'url_foto_bast'        => $pathFotoBast,
                        'url_dokumen_bast_pdf' => $pathDokBast,
                        'updated_at'           => now(),
                    ]);

                $task->update([
                    'status'             => 'menunggu_validasi',
                    'progress_percent'   => 85,
                    'catatan_supervisor' => null,
                ]);

                $task->aset?->update(['status' => 'dalam_distribusi']);

                DokumentasiAset::create([
                    'aset_id'           => $task->aset_id,
                    'assignment_id'     => $task->id,
                    'created_by'        => Auth::id(),
                    'jenis_dokumentasi' => 'perpindahan', 
                    'kondisi'           => 'baik',
                    'keterangan'        => $request->keterangan ?? 'Dokumen Berita Acara Serah Terima (BAST) selesai di-upload Tim.',
                    'url_foto'          => $pathFotoBast,
                ]);

                $this->rekamLogRevisiDistribusi($task->id, 'submit', 85, 'Tim lapangan mengunggah berkas/dokumen fisik Berita Acara Serah Terima (BAST).');

                DB::table('kpi_performance_logs')->insert([
                    'task_id'            => $task->id,
                    'supervisor_id'      => $task->assigned_by,
                    'user_tim_id'        => $task->assigned_to,
                    'progress_percent'   => 85,
                    'response_time_logs' => $task->response_time_logs ?? 0,
                    'catatan_audit'      => 'Submit/Upload dokumen pelengkap serah terima BAST oleh tim pelaksana.',
                    'created_at'         => now(),
                ]);
            }); 

        } catch (\Exception $e) {
            Log::error('simpanBast gagal total. Detail Error: ' . $e->getMessage() . ' | Line: ' . $e->getLine());
            return redirect()->back()->with('toast_error', 'Gagal mengupload BAST. Detail: ' . $e->getMessage());
        }

        if ($task->sender && $task->sender->no_telepon) {
            $this->kirimWaInternalWismilak(
                $task->sender->no_telepon,
                "📄 *DOKUMEN BAST SELESAI DIUPLOAD — SEGERA VERIFIKASI*\n" .
                "Halo Supervisor " . $task->sender->nama . ",\n\n" .
                "Tim telah merampungkan upload berkas fisik BAST unit *" . ($task->aset?->no_aset ?? '-') . "*.\n" .
                "📋 ID Penugasan BAST: #" . $task->id . "\n\n" .
                "Mohon lakukan verifikasi final dokumen BAST untuk menyelesaikan alur distribusi barang."
            );
        }

        return redirect()->back()->with('toast_success', 'Dokumen BAST berhasil diupload! Menunggu validasi Supervisor.');
    }

    /**
     * 8. SUPERVISOR/ADMIN — Validasi BAST Final
     */
    public function validasiBast(Request $request, $id)
    {
        $this->cekHakSupervisorAdmin();

        $task = Assignment::with(['aset', 'receiver'])->findOrFail($id);

        if ($task->status !== 'menunggu_validasi' || $task->jenis_tugas !== 'pembuatan_bast') {
            return redirect()->back()->with('toast_error', '⚠️ Penugasan BAST ini tidak dalam status menunggu validasi.');
        }

        $request->validate([
            'keputusan' => 'required|in:acc,reject',
            'catatan'   => 'nullable|string',
        ]);

        if ($request->keputusan === 'acc') {
            try {
                DB::transaction(function () use ($task) {
                    $task->update([
                        'status'             => 'selesai_acc',
                        'progress_percent'   => 100, 
                        'catatan_supervisor' => 'BAST valid. Distribusi selesai penuh.',
                    ]);

                    $task->aset?->update(['status' => 'terdistribusi']);
                    
                    $this->rekamLogRevisiDistribusi($task->id, 'acc', 100, 'BAST divalidasi dan disetujui (ACC) final. Rantai pasok aset terdistribusi.');

                    DB::table('kpi_performance_logs')->insert([
                        'task_id'            => $task->id,
                        'supervisor_id'      => Auth::id(),
                        'user_tim_id'        => $task->assigned_to,
                        'progress_percent'   => 100,
                        'response_time_logs' => $task->response_time_logs ?? 0,
                        'catatan_audit'      => 'BAST diverifikasi final dan disetujui (ACC Sempurna).',
                        'created_at'         => now(),
                    ]);
                });
            } catch (\Exception $e) {
                Log::error('validasiBast ACC gagal. Detail Error: ' . $e->getMessage());
                return redirect()->back()->with('toast_error', 'Gagal menyimpan keputusan BAST. Silakan coba lagi.');
            }

            if ($task->receiver && $task->receiver->no_telepon) {
                $this->kirimWaInternalWismilak(
                    $task->receiver->no_telepon,
                    "🎉 *DISTRIBUSI SELESAI PENUH — BAST VALID*\n" .
                    "Halo " . ($task->receiver->nama ?? 'Tim') . ",\n\n" .
                    "Berkas fisik BAST unit *" . ($task->aset?->no_aset ?? '-') . "* resmi diverifikasi sah oleh Atasan.\n" .
                    "✅ Seluruh rangkaian mutasi logistik barang dinyatakan selesai penuh dan tercatat sah dalam sistem. Terima kasih!"
                );
            }

            return redirect()->back()->with('toast_success', 'BAST ACC! Proses distribusi selesai penuh. Aset resmi terdistribusi.');
        }

        if (empty($request->catatan)) {
            return redirect()->back()->with('toast_error', '⚠️ Catatan koreksi wajib diisi saat menolak BAST.');
        }

        try {
            DB::transaction(function () use ($task, $request) {
                $task->update([
                    'status'             => 'sedang_dikerjakan',
                    'progress_percent'   => 85,
                    'catatan_supervisor' => $request->catatan,
                ]);
                
                $task->aset?->update(['status' => 'dalam_distribusi']);
                
                $this->rekamLogRevisiDistribusi($task->id, 'revisi', 85, 'Dokumen BAST ditolak atasan/supervisor. Meminta kurir mengunggah ulang BAST.');

                DB::table('kpi_performance_logs')->insert([
                    'task_id'            => $task->id,
                    'supervisor_id'      => Auth::id(),
                    'user_tim_id'        => $task->assigned_to,
                    'progress_percent'   => 85,
                    'response_time_logs' => $task->response_time_logs ?? 0,
                    'catatan_audit'      => 'BAST ditolak, butuh upload ulang berkas. Catatan: ' . $request->catatan,
                    'created_at'         => now(),
                ]);
            });
        } catch (\Exception $e) {
            Log::error('validasiBast Reject gagal. Detail Error: ' . $e->getMessage());
            return redirect()->back()->with('toast_error', 'Gagal menyimpan keputusan BAST. Silakan coba lagi.');
        }

        if ($task->receiver && $task->receiver->no_telepon) {
            $this->kirimWaInternalWismilak(
                $task->receiver->no_telepon,
                "⚠️ *DOKUMEN BAST DITOLAK — UPLOAD ULANG*\n\n" .
                "Halo " . ($task->receiver->nama ?? 'Tim') . ",\n" .
                "Dokumen BAST unit *" . ($task->aset?->no_aset ?? '-') . "* (#" . $task->id . ") ditolak oleh Supervisor.\n" .
                "💬 *Catatan Koreksi:* \"" . $request->catatan . "\"\n\n" .
                "Akses upload ulang telah dibuka. Silakan upload kembali foto/PDF BAST yang sah sesuai catatan di atas!"
            );
        }

        return redirect()->back()->with('toast_warning', 'BAST ditolak! Kurir diminta melakukan upload ulang berkas BAST yang benar.');
    }
   public function getCheckpoints($assignment_id)
    {
        $checkpoints = DB::table('assignment_checkpoints')->where('assignment_id', $assignment_id)->get();
        return response()->json($checkpoints);
    }

   public function getTaskHistory($id)
{
    $assignment = Assignment::with(['aset', 'receiver', 'sender'])->findOrFail($id);
    $asetData = null;

    if ($assignment->aset) {
        $jenisAlat = DB::table('asset_attributes')->where('aset_id', $assignment->aset_id)->where('attribute_name', 'jenis')->value('attribute_value');
        $asetData = [
            'jenis_alat' => $jenisAlat ?? 'Notebook / Komputer',
            'no_sap'     => $assignment->aset->no_sap ?? 'Menunggu Input...',
            'no_aset'    => $assignment->aset->no_aset ?? '—',
            'rfid_code'  => $assignment->aset->rfid_code ?? 'Belum Terbit',
        ];
    }

    // 🔗 RANTAI PASOK ENGINE — FIX LOG HILANG SAAT NAIK KE FASE BAST:
    // Satu siklus distribusi sebenarnya terdiri dari 2 baris Assignment
    // TERPISAH (distribusi_divisi -> pembuatan_bast) yang hanya terhubung
    // via aset_id (lihat validasiSupervisor: Assignment::create baru saat
    // ACC). Sebelumnya log cuma difilter where('assignment_id', $id), jadi
    // saat dibuka dari assignment BAST (id baru), seluruh log milik
    // assignment distribusi lamanya tidak pernah ikut tertarik — padahal
    // datanya tetap ada di tabel. Di sini kita cari pasangannya dulu,
    // baru gabungkan kedua assignment_id ke pencarian log.
    $assignmentDistribusi = $assignment;
    $assignmentBast       = null;

    if ($assignment->jenis_tugas === 'pembuatan_bast') {
        $assignmentBast = $assignment;
        $assignmentDistribusi = Assignment::with('sender')
            ->where('aset_id', $assignment->aset_id)
            ->where('jenis_tugas', 'distribusi_divisi')
            ->where('id', '<', $assignment->id)
            ->orderByDesc('id')
            ->first() ?? $assignment;
    } elseif ($assignment->jenis_tugas === 'distribusi_divisi') {
        $assignmentBast = Assignment::where('aset_id', $assignment->aset_id)
            ->where('jenis_tugas', 'pembuatan_bast')
            ->where('id', '>', $assignment->id)
            ->orderBy('id')
            ->first();
    }

    $assignmentIdsChain = array_filter([
        $assignmentDistribusi->id,
        $assignmentBast?->id,
    ]);

    // perpindahan_aset disimpan UNIK per aset_id (updateOrInsert keyed aset_id
    // di simpanInputPenerima), jadi cari berdasarkan aset_id — bukan
    // assignment_id — supaya tetap ketemu mau dibuka dari sisi distribusi
    // ataupun sisi BAST.
    $perpindahanAset = DB::table('perpindahan_aset')->where('aset_id', $assignment->aset_id)->first();

    $logsRantaiPasok = DB::table('assignment_revision_logs')
        ->whereIn('assignment_id', $assignmentIdsChain)
        ->orderBy('created_at', 'asc')
        ->orderBy('id', 'asc')
        ->get();

    $logs = [];

    // Rintisan awal rilis penugasan (Progress: 0%) — selalu diambil dari titik
    // mula rantai (assignment distribusi_divisi), bukan dari assignment yang
    // sedang dibuka, supaya urutan histori tetap kronologis & utuh.
    if ($assignmentDistribusi->created_at || $assignmentDistribusi->assigned_at) {
        $logs[] = [
            'status_activity' => 'TUGAS DITERBITKAN',
            'formatted_time'  => date('d M Y H:i', strtotime($assignmentDistribusi->created_at ?? $assignmentDistribusi->assigned_at)),
            'raw_time'        => $assignmentDistribusi->created_at ?? $assignmentDistribusi->assigned_at,
            'actor_name'      => $assignmentDistribusi->sender ? $assignmentDistribusi->sender->nama : 'Supervisor Logistik',
            'notes'           => $assignmentDistribusi->deskripsi . " (Progress matrix: 0%)",
        ];
    }

    foreach ($logsRantaiPasok as $logRs) {
        $actType      = strtolower($logRs->action_type);
        $catatan      = $logRs->catatan ?? '';
        $catatanLower = strtolower($catatan);

        if ($actType === 'revisi' && str_contains($catatanLower, 'dirilis/ditugaskan')) {
            continue;
        }

        if (str_contains($catatanLower, 'dipindahkan oleh supervisor')) {
            $statusActivity = 'TUGAS DIPINDAHKAN KE PETUGAS LAIN';
        } elseif (str_contains($catatanLower, 'mengonfirmasi pengambilan')) {
            $statusActivity = 'KONFIRMASI AMBIL BARANG FISIK';
        } elseif (str_contains($catatanLower, 'disubmit tim pelaksana')) {
            $statusActivity = 'LAPORAN PENERIMAAN LAPANGAN DISUBMIT';
            if ($perpindahanAset && $perpindahanAset->nama_penerima) {
                $catatan .= " | Penerima: {$perpindahanAset->nama_penerima} ({$perpindahanAset->departemen})";
            }
        } elseif (str_contains($catatanLower, 'mengunggah berkas/dokumen fisik')) {
            $statusActivity = 'UPLOAD BERKAS BAST';
        } elseif ($actType === 'acc' && str_contains($catatanLower, 'final')) {
            $statusActivity = 'BAST DISETUJUI (ACC FINAL) — DISTRIBUSI SELESAI';
        } elseif ($actType === 'acc') {
            $statusActivity = 'DISETUJUI (ACC) — LANJUT KE BAST';
        } elseif (str_contains($catatanLower, 'menolak/revisi laporan lapangan')) {
            $statusActivity = 'LAPORAN LAPANGAN DITOLAK';
        } elseif (str_contains($catatanLower, 'ditolak atasan/supervisor')) {
            $statusActivity = 'DOKUMEN BAST DITOLAK';
        } elseif (str_contains($catatanLower, 'diperbarui supervisor')) {
            $statusActivity = 'PENUGASAN DIPERBARUI';
        } elseif ($actType === 'submit') {
            $statusActivity = 'LAPORAN DISUBMIT';
        } else {
            $statusActivity = 'REVISI / KOREKSI';
        }

        $logs[] = [
            'status_activity' => $statusActivity,
            'formatted_time'  => date('d M Y H:i', strtotime($logRs->created_at)),
            'raw_time'        => $logRs->created_at,
            'actor_name'      => $logRs->actor_nama ?? 'Atasan / Sistem Engine',
            'notes'           => $catatan . " (Progress Matrix: {$logRs->progress_percent}%)",
        ];
    }

    usort($logs, function ($a, $b) {
        return strtotime($a['raw_time']) <=> strtotime($b['raw_time']);
    });

    foreach ($logs as &$logEntry) {
        unset($logEntry['raw_time']);
    }

    return response()->json([
        'aset' => $asetData,
        'logs' => $logs
    ]);
}
    private function cekHakSupervisorAdmin()
    {
        if (!in_array(Auth::user()->role, ['supervisor', 'admin'])) {
            abort(403, 'Akses ditolak. Hanya Supervisor dan Admin yang berwenang.');
        }
    }
}