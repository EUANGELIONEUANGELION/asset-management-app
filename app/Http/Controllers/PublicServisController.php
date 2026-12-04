<?php

namespace App\Http\Controllers;

use App\Models\Aset;
use App\Models\Assignment;
use App\Models\ServisRequest;
use App\Models\MasterDepartemen;
use App\Models\MasterSubDepartemen;
use App\Models\MasterLokasi;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

class PublicServisController extends Controller
{
    /**
     * Helper wajib perekaman log aktivitas sistem ke assignment_revision_logs
     */
    private function rekamLog(string $action_type, string $catatan, $aset_id = null, $assignment_id = null, ?string $actorNamaOverride = null): void
    {
        DB::table('assignment_revision_logs')->insert([
            'assignment_id'    => $assignment_id,
            'aset_id'          => $aset_id,
            'action_type'      => $action_type,
            'actor_id'         => Auth::id() ?? null,
            'actor_nama'       => $actorNamaOverride ?? Auth::user()->nama ?? Auth::user()->name ?? 'Sistem',
            'progress_percent' => 10,
            'catatan'          => $catatan,
            'created_at'       => now(),
        ]);
    }

    /**
     * Kirim notifikasi WA menggunakan konfigurasi terpusat di config/services.php (.env)
     */
    private function kirimWa($nomorTarget, $pesan): void
    {
        $nomorTarget = preg_replace('/[^0-9]/', '', (string)$nomorTarget);
        if (empty($nomorTarget)) return;

        if (str_starts_with($nomorTarget, '62')) {
            $nomorTarget = '0' . substr($nomorTarget, 2);
        }

        // Catat notifikasi in-app (HP) langsung & sinkron, tidak bergantung queue / gateway WA.
        try {
            app(\App\Services\LocalAlertService::class)->recordFromWhatsApp((string) $nomorTarget, (string) $pesan);
        } catch (\Throwable $e) {
            \Log::error('[LocalAlert] Gagal mencatat notifikasi in-app: ' . $e->getMessage());
        }

        $waConfig = config('services.whatsapp');
        if (empty($waConfig['url'])) {
            Log::warning('WA Gateway Servis Publik: Endpoint gateway belum diatur di environment.');
            return;
        }

        try {
            Http::withOptions([
                'verify'          => false,
                'timeout'         => (int) ($waConfig['timeout'] ?? 30),
                'connect_timeout' => (int) ($waConfig['connect_timeout'] ?? 15),
            ])->asJson()->post($waConfig['url'], [
                'account' => $waConfig['account'] ?? 'wismilak',
                'to'      => $nomorTarget,
                'message' => $pesan,
            ]);
        } catch (\Throwable $e) {
            Log::error('WA Gateway Servis Publik Error: ' . $e->getMessage());
        }
    }

    public function index()
    {
        $masterDepartemen = MasterDepartemen::where('is_active', true)->orderBy('nama_departemen')->get();
        $masterLokasi = MasterLokasi::where('is_active', true)->orderBy('nama_lokasi')->get();

        return view('public.servis_request', compact('masterDepartemen', 'masterLokasi'));
    }

    public function getSubDepartemenByDept(Request $request)
    {
        $deptName = trim($request->get('departemen', ''));
        $dept = MasterDepartemen::where('nama_departemen', $deptName)->first();

        if (!$dept) return response()->json([]);

        $subs = MasterSubDepartemen::where('departemen_id', $dept->id)
            ->where('is_active', true)
            ->orderBy('nama_sub_departemen')
            ->pluck('nama_sub_departemen');

        return response()->json($subs);
    }

    /**
     * Cari aset sekaligus AUTO-GET data pemakai, kontak, departemen, sub departemen, dan lokasi
     */
    public function searchAset(Request $request)
    {
        $query = trim($request->get('q', ''));
        if (strlen($query) < 2) return response()->json([]);

        // 1. Ambil ID aset yang saat ini masih memiliki permohonan servis aktif
        $asetSedangServis = ServisRequest::whereIn('status_servis', [
            'menunggu_penugasan', 
            'dikerjakan', 
            'menunggu_verifikasi'
        ])->pluck('aset_id')->toArray();

        // 2. Cari unit berdasarkan No IT, No Accounting, atau No SAP
        $items = Aset::with(['attributes', 'ptPemilik', 'dokumentasi'])
            ->whereIn('status', ['terdistribusi', 'dipinjamkan'])
            ->where(function ($q) use ($query) {
                $q->where('rfid_code', 'like', "%{$query}%")
                  ->orWhere('no_aset', 'like', "%{$query}%")
                  ->orWhere('no_sap', 'like', "%{$query}%");
            })
            ->limit(10)
            ->get()
            ->map(function ($aset) use ($asetSedangServis) {
                $attrs = $aset->attributes->mapWithKeys(
                    fn($a) => [strtolower(trim($a->attribute_name)) => $a->attribute_value]
                );

                $brand = $attrs->get('brand', '');
                $tipe  = $attrs->get('tipe', '');
                $nama  = (!empty($brand) || !empty($tipe)) ? trim($brand . ' ' . $tipe) : ($aset->jenis_aset ?? 'Perangkat IT');

                $proc = $attrs->get('processor', $attrs->get('spec_processor', ''));
                $ram  = $attrs->get('ram', $attrs->get('spec_ram', ''));
                $disk = $attrs->get('storage', $attrs->get('spec_storage', $attrs->get('ssd', '')));
                $ringkasanSpek = array_filter([$proc, $ram ? $ram . ' RAM' : '', $disk]);

                $fotoDoc = $aset->dokumentasi->where('jenis_dokumentasi', 'input_aset')->first()?->url_foto;

                // 3. Resolusi data pemegang, departemen, sub departemen, lokasi, dan kontak
                $namaPemakai = '';
                $departemen  = '';
                $subDept     = '';
                $lokasi      = '';
                $kontak      = '';

                // A. Cek tabel distributions / distribution
                foreach (['distributions', 'distribution'] as $tblDist) {
                    if (Schema::hasTable($tblDist)) {
                        $dist = DB::table($tblDist)
                            ->where('aset_id', $aset->id)
                            ->orderBy('id', 'desc')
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

                // B. Cek tabel perpindahan_aset jika belum lengkap
                if ((empty($namaPemakai) || empty($lokasi)) && Schema::hasTable('perpindahan_aset')) {
                    $mutasi = DB::table('perpindahan_aset')
                        ->where('aset_id', $aset->id)
                        ->orderBy('id', 'desc')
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

                // C. Fallback ke kolom bawaan aset
                if (empty($namaPemakai)) $namaPemakai = $aset->nama_pengguna ?? $aset->current_holder ?? $aset->pemegang ?? '';
                if (empty($departemen))  $departemen  = $aset->departemen ?? $aset->current_department ?? '';
                if (empty($subDept))     $subDept     = $aset->sub_departemen ?? $aset->divisi ?? '';
                if (empty($lokasi))      $lokasi      = $aset->lokasi ?? $aset->current_location ?? $aset->lokasi_ruang ?? '';

                // D. Konversi ID master foreign key angka ke teks nama asli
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
                    'id'                  => $aset->id,
                    'no_aset'             => $aset->no_aset,
                    'no_sap'              => $aset->no_sap ?? '—',
                    'rfid_code'           => $aset->rfid_code ?? '—',
                    'hostname'            => $aset->hostname ?: '—',
                    'nama_barang'         => $nama,
                    'kategori'            => strtoupper($attrs->get('jenis', $attrs->get('kategori', $aset->jenis_aset ?? 'HARDWARE'))),
                    'pt_pemilik'          => $aset->ptPemilik?->nama_pt ?? '—',
                    'spek_ringkas'        => !empty($ringkasanSpek) ? implode(' • ', $ringkasanSpek) : 'Spesifikasi hardware standar',
                    'status_aset'         => strtoupper(str_replace('_', ' ', $aset->status)),
                    'url_foto'            => $fotoDoc ? asset('storage/' . $fotoDoc) : null,
                    'sedang_diservis'     => in_array($aset->id, $asetSedangServis),
                    
                    // Data Auto-Fill
                    'auto_pemakai'        => $namaPemakai,
                    'auto_departemen'     => $departemen,
                    'auto_sub_departemen' => $subDept,
                    'auto_lokasi'         => $lokasi,
                    'auto_kontak'         => $kontak,
                ];
            });

        return response()->json($items);
    }

    public function store(Request $request)
    {
        $request->validate([
            'aset_id'            => 'required|exists:aset,id',
            'nama_pelapor'       => 'required|string|max:255',
            'departemen_pelapor' => 'required|string|max:255',
            'sub_departemen'     => 'nullable|string|max:255',
            'lokasi_ruang'       => 'required|string|max:255',
            'kontak_pelapor'     => 'required|string|max:50',
            'keluhan'            => 'required|string|max:2000',
            'no_woli'            => 'nullable|string|max:100',
        ]);

        $aset = Aset::findOrFail($request->aset_id);

        $sudahAda = ServisRequest::where('aset_id', $aset->id)
            ->whereIn('status_servis', ['menunggu_penugasan', 'dikerjakan', 'menunggu_verifikasi'])
            ->exists();

        if ($sudahAda) {
            return redirect()->back()
                ->withInput()
                ->with('toast_error', "⛔ Perangkat {$aset->no_aset} sudah memiliki permohonan servis yang sedang aktif dalam sistem dan belum selesai ditangani.");
        }

        $systemUserId = User::whereIn('role', ['admin', 'supervisor'])->value('id') ?? 1;

        DB::transaction(function () use ($request, $aset, $systemUserId) {
            $deptGabung = trim($request->departemen_pelapor);
            if ($request->filled('sub_departemen')) {
                $deptGabung .= ' (' . trim($request->sub_departemen) . ')';
            }

            $assignment = Assignment::create([
                'aset_id'          => $aset->id,
                'assigned_by'      => $systemUserId,
                'assigned_to'      => $systemUserId,
                'jenis_tugas'      => 'servis',
                'status'           => 'menunggu_penugasan',
                'deskripsi'        => '[Servis Publik - ' . $request->nama_pelapor . ' / ' . $deptGabung . ']: ' . $request->keluhan,
                'progress_percent' => 10,
                'created_at'       => now(),
            ]);

            ServisRequest::create([
                'aset_id'            => $aset->id,
                'assignment_id'      => $assignment->id,
                'nama_pelapor'       => trim($request->nama_pelapor),
                'departemen_pelapor' => $deptGabung,
                'sub_departemen'     => $request->sub_departemen ? trim($request->sub_departemen) : null,
                'lokasi_ruang'       => trim($request->lokasi_ruang),
                'kontak_pelapor'     => trim($request->kontak_pelapor),
                'keluhan'            => trim($request->keluhan),
                'no_woli'            => $request->filled('no_woli') ? trim($request->no_woli) : null,
                'status_servis'      => 'menunggu_penugasan',
            ]);

            // Perekaman log wajib ke assignment_revision_logs via helper
            $actorNama = trim($request->nama_pelapor) . ' (' . $deptGabung . ')';
            $catatanLog = "Permohonan Servis submit: Aset {$aset->no_aset} | Pelapor: {$request->nama_pelapor} ({$deptGabung}) | Lokasi: {$request->lokasi_ruang} | No Woli: " . ($request->no_woli ?: '—') . " | Oleh: {$actorNama}.";

            $this->rekamLog('submit_servis_publik', $catatanLog, $aset->id, $assignment->id, $actorNama);

            // Notifikasi WA Gateway ke Supervisor & Admin yang memiliki nomor telepon
            $supervisors = User::whereIn('role', ['supervisor', 'admin'])
                ->whereNotNull('no_telepon')
                ->where('no_telepon', '!=', '')
                ->get();

            $pesanWa = "🛠️ *PERMOHONAN SERVIS MASUK (PORTAL PUBLIK)* 🛠️️\n\n"
                     . "• *Unit Aset:* {$aset->no_aset} (" . ($aset->hostname ?: 'Tanpa Hostname') . ")\n"
                     . "• *Pelapor:* {$request->nama_pelapor}\n"
                     . "• *Departemen:* {$deptGabung}\n"
                     . "• *Lokasi Unit:* {$request->lokasi_ruang}\n"
                     . "• *Kontak:* {$request->kontak_pelapor}\n"
                     . "• *Tiket Woli:* " . ($request->no_woli ?: '_Belum Diisi_') . "\n"
                     . "• *Keluhan:* {$request->keluhan}\n\n"
                     . "Silakan buka sistem dashboard untuk menugaskan teknisi.";

            foreach ($supervisors as $spv) {
                $this->kirimWa($spv->no_telepon, $pesanWa);
            }
        });

        return redirect()->route('public.servis.sukses')
            ->with('servis_berhasil', true)
            ->with('no_aset', $aset->no_aset)
            ->with('nama_pelapor', $request->nama_pelapor);
    }

    public function sukses()
    {
        if (!session('servis_berhasil')) {
            return redirect()->route('public.servis.index');
        }
        return view('public.servis_sukses');
    }
}