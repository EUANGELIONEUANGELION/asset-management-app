<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Jobs\SendWhatsAppJob;
use App\Models\Aset;
use App\Models\Assignment;
use App\Models\MasterDepartemen;
use App\Models\MasterLokasi;
use App\Models\MasterRuangan;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use App\Services\LocalAlertService;

/**
 * API MOBILE — Aset Masuk
 *
 * Cakupan mobile (sengaja dibatasi):
 *   - Monitoring   : daftar, ringkasan, detail, progress, riwayat (terbuka untuk semua role)
 *   - Tahap 1      : ACC Supervisor (tugaskan ke tim) / kembalikan untuk revisi
 *   - Checkpoint   : pengerjaan checklist oleh Tim
 *   - Tahap 2      : Verifikasi Final Supervisor (ACC / tolak)
 *
 * Input & edit data aset HANYA lewat Web Dashboard.
 * Setiap aksi yang mengubah data tercatat di assignment_revision_logs
 * DAN activity_log (properties.via = "mobile").
 */
class AssetAssignmentController extends Controller
{
    private const JENIS_TUGAS     = ['input_officer', 'direct_input', 'input_baru'];
    private const ROLE_SUPERVISOR = ['supervisor', 'admin', 'superadmin'];
    private const ROLE_TIM        = ['tim', 'staff', 'technical support'];
    private const STATUS_AKTIF    = ['menunggu_approval', 'ditugaskan', 'menunggu_verifikasi'];

    // ────────────────────────────────────────────────────────
    // HELPERS
    // ────────────────────────────────────────────────────────

    private function role(): string
    {
        return strtolower(Auth::user()->role ?? '');
    }

    private function isSupervisor(): bool
    {
        return in_array($this->role(), self::ROLE_SUPERVISOR, true);
    }

    private function isTim(): bool
    {
        return in_array($this->role(), self::ROLE_TIM, true);
    }

    private function namaUser($user, string $fallback = 'Sistem'): string
    {
        return $user->nama ?? $user->name ?? $fallback;
    }

    /** Query penugasan — terbuka untuk seluruh role pada akses baca & monitoring. */
    private function scopedAssignments()
    {
        return Assignment::query()->whereIn('jenis_tugas', self::JENIS_TUGAS);
    }

    /** Seluruh role yang terautentikasi berhak melihat detail & riwayat aset masuk. */
    private function bolehLihat(Assignment $assignment): bool
    {
        return Auth::check();
    }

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

    /**
     * Catat ke assignment_revision_logs (timeline di UI) dan activity_log (audit trail).
     * Semua aksi mobile ditandai properties.via = "mobile".
     */
    private function rekamAuditLog(
        int $assignmentId,
        int $asetId,
        string $actionType,
        string $event,
        string $description,
        int $progress,
        array $properties = [],
        ?int $petugasTimId = null,
        ?int $reassignedToId = null,
        ?array $checkpointSnapshot = null
    ): void {
        $actorNama = $this->namaUser(Auth::user());

        if (Schema::hasTable('assignment_revision_logs')) {
            $revRow = [
                'assignment_id'    => $assignmentId,
                'aset_id'          => $asetId,
                'action_type'      => $actionType,
                'actor_id'         => Auth::id(),
                'actor_nama'       => $actorNama,
                'progress_percent' => $progress,
                'catatan'          => $description,
                'created_at'       => now(),
            ];
            if (Schema::hasColumn('assignment_revision_logs', 'petugas_tim_id')) {
                $revRow['petugas_tim_id'] = $petugasTimId ?? Auth::id();
            }
            if (Schema::hasColumn('assignment_revision_logs', 'reassigned_to_id')) {
                $revRow['reassigned_to_id'] = $reassignedToId;
            }
            if (Schema::hasColumn('assignment_revision_logs', 'checkpoints_snapshot')) {
                $revRow['checkpoints_snapshot'] = $checkpointSnapshot ? json_encode($checkpointSnapshot) : null;
            }
            DB::table('assignment_revision_logs')->insert($revRow);
        }

        if (Schema::hasTable('activity_log')) {
            $properties['via']        = 'mobile';
            $properties['aksi']       = $actionType;
            $properties['ip']         = request()->ip();
            $properties['user_agent'] = substr((string) request()->userAgent(), 0, 255);
            $properties['actor_role'] = $this->role();

            DB::table('activity_log')->insert([
                'log_name'     => 'assignment',
                'description'  => '[Mobile] ' . $description,
                'subject_type' => 'App\\Models\\Assignment',
                'subject_id'   => $assignmentId,
                'causer_type'  => 'App\\Models\\User',
                'causer_id'    => Auth::id(),
                'properties'   => json_encode($properties, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                'event'        => $event,
                'created_at'   => now(),
                'updated_at'   => now(),
            ]);
        }
    }

    private function tglBeliRaw($tgl): string
    {
        if (empty($tgl) || !strtotime((string) $tgl)) {
            return '';
        }
        try {
            return Carbon::parse($tgl)->format('Y-m-d');
        } catch (\Throwable $e) {
            return '';
        }
    }

    private function tglBeliFmt($tgl, $tahun): string
    {
        $raw = $this->tglBeliRaw($tgl);
        if ($raw !== '') {
            return Carbon::parse($raw)->format('d/m/Y');
        }
        return is_numeric($tahun) ? (string) $tahun : '—';
    }

    private function normalisasiKondisi(?string $kondisi): ?string
    {
        if ($kondisi === null || trim($kondisi) === '') {
            return null;
        }

        return match (strtolower(trim($kondisi))) {
            'baru', 'baik', 'aman' => 'aman',
            default => 'dengan_catatan',
        };
    }

    private function mapSpekLabel(string $rawKey): string
    {
        if (Schema::hasTable('master_spec_fields')) {
            $fromMaster = DB::table('master_spec_fields')
                ->where('field_key', $rawKey)
                ->value('label');

            if ($fromMaster) {
                return $fromMaster;
            }
        }

        $labels = [
            'spec_processor'      => 'Tipe Processor',
            'spec_ram'            => 'Kapasitas RAM',
            'spec_storage'        => 'Kapasitas Penyimpanan',
            'spec_vga'            => 'Model Kartu Grafis / VGA',
            'spec_ukuran_layar'   => 'Ukuran Layar',
            'spec_sistem_operasi' => 'Sistem Operasi',
            'spec_psu'            => 'Kapasitas Power Supply (PSU)',
            'spec_resolusi'       => 'Resolusi Layar',
            'spec_refresh_rate'   => 'Refresh Rate Layar',
            'spec_jenis_panel'    => 'Jenis Panel Layar',
            'spec_port'           => 'Ketersediaan Port Input',
            'serial_number'       => 'Serial Number Pabrik',
            'ip_address'          => 'IP Address Perangkat',
            'mac_address'         => 'Mac Address',
            'jenis'               => 'Kategori Perangkat',
            'brand'               => 'Brand / Merek',
            'tipe'                => 'Tipe / Model',
            'nomor_ppa'           => 'Nomor Dokumen PPA',
            'nama_pengguna'       => 'Nama Pemegang',
            'departemen'          => 'Divisi',
            'sub_departemen'      => 'Departemen',
            'lokasi_ruang'        => 'Lokasi Penempatan',
            'ruangan'             => 'Ruangan Kerja',
            'no_edoc_referensi'   => 'No eDoc Referensi',
            'tanggal_pembelian'   => 'Tanggal Pembelian',
            'tahun_pembelian'     => 'Tahun Pembelian',
        ];

        return $labels[$rawKey] ?? ucwords(str_replace('_', ' ', $rawKey));
    }

    private function mapActorLogs(array $assignmentIds): array
    {
        if (empty($assignmentIds)) {
            return [];
        }

        $rows = DB::table('assignment_revision_logs')
            ->whereIn('assignment_id', $assignmentIds)
            ->whereIn('action_type', [
                'submit_officer',
                'assign_tim',
                'acc_supervisor',
                'submit_checkpoint',
                'submit_checkpoint_tim',
                'verifikasi_acc',
                'verifikasi_final_acc',
            ])
            ->orderBy('id')
            ->get(['assignment_id', 'action_type', 'actor_nama', 'created_at']);

        $map = [];
        foreach ($rows as $r) {
            $key = match ($r->action_type) {
                'acc_supervisor'        => 'assign_tim',
                'submit_checkpoint_tim' => 'submit_checkpoint',
                'verifikasi_final_acc'  => 'verifikasi_acc',
                default                 => $r->action_type,
            };
            $map[$r->assignment_id][$key] = [
                'nama' => $r->actor_nama,
                'at'   => $r->created_at ? Carbon::parse($r->created_at)->format('d/m/Y H:i') : null,
            ];
        }
        return $map;
    }

    // ────────────────────────────────────────────────────────
    // 1. REFERENSI FORM (hanya yang dibutuhkan ACC: tim & checkpoint)
    // ────────────────────────────────────────────────────────

    public function getMasterFormData(): JsonResponse
    {
        try {
            $timUsers = User::whereIn('role', ['tim', 'officer', 'staff', 'technical support'])
                ->get()
                ->map(fn($u) => [
                    'id'   => $u->id,
                    'nama' => $this->namaUser($u, 'Staff'),
                    'role' => $u->role ?? 'tim',
                ]);

            $checkpoints = DB::table('master_checkpoints')->pluck('nama_poin')->values();

            return response()->json([
                'success'          => true,
                'tim_users'        => $timUsers,
                'saran_checkpoint' => $checkpoints,
            ]);
        } catch (\Throwable $th) {
            Log::error('API Master Data Error: ' . $th->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan server: ' . $th->getMessage(),
            ], 500);
        }
    }

    // ────────────────────────────────────────────────────────
    // 2. MONITORING — RINGKASAN
    // ────────────────────────────────────────────────────────

    public function monitoring(): JsonResponse
    {
        try {
            $baseQuery = $this->scopedAssignments();

            $menungguApproval   = (clone $baseQuery)->where('status', 'menunggu_approval')->count();
            $ditugaskan         = (clone $baseQuery)->where('status', 'ditugaskan')->count();
            $menungguVerifikasi = (clone $baseQuery)->where('status', 'menunggu_verifikasi')->count();
            $selesai            = (clone $baseQuery)->where('status', 'selesai')->count();
            $direvisi           = (clone $baseQuery)->where('status', 'direvisi')->count();

            $aktifTotal = $menungguApproval + $ditugaskan + $menungguVerifikasi;

            $macet3Hari = (clone $baseQuery)
                ->whereIn('status', ['menunggu_approval', 'ditugaskan', 'menunggu_verifikasi'])
                ->where('updated_at', '<=', now()->subDays(3))
                ->count();

            $rataProgress = (int) round(
                (clone $baseQuery)
                    ->whereIn('status', ['menunggu_approval', 'ditugaskan', 'menunggu_verifikasi'])
                    ->avg('progress_percent') ?? 0
            );

            $aktivitasTerbaru = [];
            if (Schema::hasTable('activity_log')) {
                $aktivitasTerbaru = DB::table('activity_log')
                    ->where('log_name', 'assignment')
                    ->orderBy('created_at', 'desc')
                    ->limit(5)
                    ->get()
                    ->map(fn($r) => [
                        'id'          => (int) $r->id,
                        'description' => (string) $r->description,
                        'at'          => Carbon::parse($r->created_at)->format('d/m/Y H:i'),
                    ])
                    ->values()
                    ->toArray();
            }

            return response()->json([
                'success' => true,
                'summary' => [
                    'menunggu_approval'   => $menungguApproval,
                    'ditugaskan'          => $ditugaskan,
                    'menunggu_verifikasi' => $menungguVerifikasi,
                    'selesai'             => $selesai,
                    'direvisi'            => $direvisi,
                    'aktif_total'         => $aktifTotal,
                    'macet_3_hari'        => $macet3Hari,
                    'rata_progress_aktif' => $rataProgress,
                ],
                'aktivitas_terbaru' => $aktivitasTerbaru,
            ]);
        } catch (\Throwable $e) {
            Log::error('[API AssetAssignment] Monitoring error: ' . $e->getMessage());
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

    // ────────────────────────────────────────────────────────
    // 3. MONITORING — DAFTAR
    // ────────────────────────────────────────────────────────

    public function liveSearch(Request $request): JsonResponse
    {
        $query = $this->scopedAssignments()
            ->with(['aset.attributes', 'aset.ptPemilik', 'aset.dokumentasi', 'sender', 'receiver', 'checkpoints']);

        if ($request->filled('filter_status')) {
            $statuses = array_filter(array_map('trim', explode(',', (string) $request->filter_status)));
            if (count($statuses) === 1) {
                $query->where('status', $statuses[0]);
            } elseif (count($statuses) > 1) {
                $query->whereIn('status', $statuses);
            }
        }

        if ($request->filled('keyword')) {
            $search = '%' . trim($request->keyword) . '%';
            $query->where(function ($q) use ($search) {
                $q->where('deskripsi', 'like', $search)
                    ->orWhereHas('sender', fn($sq) => $sq->where('nama', 'like', $search))
                    ->orWhereHas('receiver', fn($rq) => $rq->where('nama', 'like', $search))
                    ->orWhereHas('aset', fn($aq) => $aq->where('no_aset', 'like', $search)
                        ->orWhere('no_sap', 'like', $search)
                        ->orWhere('hostname', 'like', $search)
                        ->orWhere('nomor_dokumen', 'like', $search)
                        ->orWhere('rfid_code', 'like', $search))
                    ->orWhereHas('aset.attributes', fn($atq) => $atq->whereIn('attribute_name', ['nama_pengguna', 'departemen', 'sub_departemen', 'lokasi_ruang', 'ruangan', 'nomor_ppa'])
                        ->where('attribute_value', 'like', $search));
            });
        }

        $perPage   = min(max((int) $request->input('per_page', 15), 1), 100);
        $paginated = $query->latest()->paginate($perPage);
        $actorMap  = $this->mapActorLogs($paginated->getCollection()->pluck('id')->all());

        $transformed = $paginated->getCollection()->map(function ($task) use ($actorMap) {
            $aset  = $task->aset;
            $attrs = $aset ? $aset->attributes : collect();
            $attr  = fn(string $name) => $attrs->where('attribute_name', $name)->first()?->attribute_value;

            $subDept = $attr('sub_departemen') ?? '';
            $ruang   = $attr('ruangan') ?? '';

            $photos = ($aset && $aset->relationLoaded('dokumentasi'))
                ? $aset->dokumentasi->where('jenis_dokumentasi', 'input_aset')
                    ->whereNotNull('url_foto')
                    ->where('url_foto', '!=', '')
                    ->filter(fn($f) => Storage::disk('public')->exists($f->url_foto))
                    ->pluck('url_foto')
                    ->map(fn($f) => asset('storage/' . $f))
                    ->values()
                    ->toArray()
                : [];

            $cps     = $task->checkpoints ?? collect();
            $cpTotal = $cps->count();
            $cpTim   = $cps->filter(fn($c) => (bool) $c->is_checked_tim)->count();
            $cpSvp   = $cps->filter(fn($c) => (bool) $c->is_checked_svp)->count();

            return [
                'id'                => $task->id,
                'deskripsi'         => $task->deskripsi,
                'status'            => $task->status,
                'progress'          => $task->progress_percent ?? 0,
                'assigned_by'       => $task->assigned_by,
                'assigned_to'       => $task->assigned_to,
                'petugas'           => $this->namaUser($task->receiver, '—'),
                'sender_nama'       => $this->namaUser($task->sender, 'Officer'),
                'no_aset'           => $aset?->no_aset ?? '—',
                'no_sap'            => $aset?->no_sap ?? '—',
                'hostname'          => $aset?->hostname ?? '—',
                'nomor_ppa'         => $aset?->nomor_dokumen ?? ($attr('nomor_ppa') ?? '—'),
                'rfid_code'         => $aset?->rfid_code,
                'pt_pemilik'        => $aset?->ptPemilik?->nama_pt ?? '—',
                'tanggal_pembelian' => $this->tglBeliFmt($attr('tanggal_pembelian'), $attr('tahun_pembelian')),
                'jenis'             => $attr('jenis') ?? '—',
                'brand'             => $attr('brand') ?? '—',
                'tipe'              => $attr('tipe') ?? '—',
                'pemakai'           => $attr('nama_pengguna') ?? '—',
                'departemen'        => ($attr('departemen') ?? '—') . ($subDept !== '' ? ' - ' . $subDept : ''),
                'lokasi'            => ($attr('lokasi_ruang') ?? '—') . ($ruang !== '' ? ' (' . $ruang . ')' : ''),
                'photos'            => $photos,
                'checkpoints'       => $cps,
                'checkpoint_total'  => $cpTotal,
                'checkpoint_tim'    => $cpTim,
                'checkpoint_svp'    => $cpSvp,
                'updated_at'        => $task->updated_at?->format('d/m/Y H:i'),
                'submit_by'         => $actorMap[$task->id]['submit_officer']['nama'] ?? $task->sender?->nama,
                'submit_at'         => $actorMap[$task->id]['submit_officer']['at'] ?? null,
                'acc_by'            => $actorMap[$task->id]['assign_tim']['nama'] ?? null,
                'acc_at'            => $actorMap[$task->id]['assign_tim']['at'] ?? null,
                'checkpoint_by'     => $actorMap[$task->id]['submit_checkpoint']['nama'] ?? null,
                'checkpoint_at'     => $actorMap[$task->id]['submit_checkpoint']['at'] ?? null,
                'verifikasi_by'     => $actorMap[$task->id]['verifikasi_acc']['nama'] ?? null,
                'verifikasi_at'     => $actorMap[$task->id]['verifikasi_acc']['at'] ?? null,
            ];
        });

        return response()->json([
            'success'      => true,
            'data'         => $transformed,
            'current_page' => $paginated->currentPage(),
            'last_page'    => $paginated->lastPage(),
            'total'        => $paginated->total(),
        ]);
    }

    // ────────────────────────────────────────────────────────
    // 4. MONITORING — DETAIL
    // ────────────────────────────────────────────────────────

    public function getSpesifikasi(int $id): JsonResponse
    {
        $assignment = Assignment::with([
            'aset.ptPemilik', 'aset.attributes', 'aset.dokumentasi', 'sender', 'receiver', 'checkpoints',
        ])->findOrFail($id);

        if (!$this->bolehLihat($assignment)) {
            return response()->json(['success' => false, 'message' => 'Akses ditolak!'], 403);
        }

        $aset = $assignment->aset;
        if (!$aset) {
            return response()->json(['success' => false, 'message' => 'Data aset tidak ditemukan.'], 404);
        }

        $rawAttributes = ($aset->attributes ?? collect())
            ->whereNotIn('attribute_name', ['catatan_supervisor'])
            ->sortBy('attribute_name');

        $attrMap = [];
        foreach ($rawAttributes as $attr) {
            $key = trim($attr->attribute_name);
            $val = $attr->attribute_value ?? '';
            $attrMap[$key] = $val;
            $attrMap[strtolower($key)] = $val;
        }

        $attributes = $rawAttributes->map(fn($attr) => [
            'attribute_name'  => trim($attr->attribute_name),
            'attribute_value' => $attr->attribute_value ?? '',
            'attribute_label' => $this->mapSpekLabel(trim($attr->attribute_name)),
        ])->values();

        $dokList     = ($aset->dokumentasi ?? collect())->where('jenis_dokumentasi', 'input_aset');
        $dokumentasi = $dokList->first();

        $fotos = $dokList->pluck('url_foto')
            ->filter(fn($p) => !empty($p) && Storage::disk('public')->exists($p))
            ->map(fn($p) => asset('storage/' . $p))
            ->values()
            ->toArray();

        $officer = $assignment->sender
            ?? ($assignment->assigned_by ? DB::table('users')->where('id', $assignment->assigned_by)->first() : null);
        $teknisi = $assignment->receiver
            ?? ($assignment->assigned_to ? DB::table('users')->where('id', $assignment->assigned_to)->first() : null);

        $waktuAwal      = $assignment->assigned_at ?? $assignment->created_at;
        $formattedWaktu = (!empty($waktuAwal) && strtotime((string) $waktuAwal) !== false)
            ? date('d M Y H:i', strtotime((string) $waktuAwal))
            : '—';

        // Catatan penolakan terakhir dari supervisor (jika ada) agar tim tahu apa yang harus diperbaiki
        $catatanSvp = DB::table('asset_attributes')
            ->where('aset_id', $aset->id)
            ->where('attribute_name', 'catatan_supervisor')
            ->value('attribute_value');

        return response()->json([
            'success'            => true,
            'assignment_id'      => $assignment->id,
            'assigned_to'        => $assignment->assigned_to,
            'status'             => $assignment->status,
            'progress'           => $assignment->progress_percent ?? 0,
            'deskripsi'          => $assignment->deskripsi ?? 'Periksa kelayakan fisik dan selesaikan semua checklist tugas.',
            'catatan_supervisor' => $catatanSvp,
            'officer_nama'       => $this->namaUser($officer, 'Officer'),
            'officer_email'      => $officer->email ?? '—',
            'teknisi_nama'       => $this->namaUser($teknisi, '—'),
            'teknisi_email'      => $teknisi->email ?? '—',
            'waktu_penugasan'    => $formattedWaktu,
            'checkpoints'        => $assignment->checkpoints,
            'photos'             => $fotos,
            'kondisi'            => $this->normalisasiKondisi($dokumentasi->kondisi ?? null),
            'keterangan'         => $dokumentasi->keterangan ?? null,
            'aset'               => [
                'id'                    => $aset->id,
                'no_sap'                => $aset->no_sap ?? '',
                'no_aset'               => $aset->no_aset ?? '',
                'hostname'              => $aset->hostname ?? '',
                'nomor_ppa'             => $aset->nomor_dokumen ?? '',
                'nomor_dokumen'         => $aset->nomor_dokumen ?? '',
                'pt_pemilik_id'         => $aset->pt_pemilik_id ?? null,
                'pt_pemilik'            => $aset->ptPemilik->nama_pt ?? '—',
                'tanggal_pembelian'     => $this->tglBeliRaw($attrMap['tanggal_pembelian'] ?? null),
                'tanggal_pembelian_fmt' => $this->tglBeliFmt($attrMap['tanggal_pembelian'] ?? null, $attrMap['tahun_pembelian'] ?? null),
                'status'                => $aset->status ?? 'draft',
                'rfid_code'             => $aset->rfid_code ?? '—',
            ],
            'attributes'         => $attributes,
            'attr_map'           => $attrMap,
        ]);
    }

    // ────────────────────────────────────────────────────────
    // 5. MONITORING — RIWAYAT / KRONOLOGI
    // ────────────────────────────────────────────────────────

    public function getHistory(int $id): JsonResponse
    {
        try {
            $assignment = Assignment::with(['aset.ptPemilik', 'aset.attributes'])->findOrFail($id);

            if (!$this->bolehLihat($assignment)) {
                return response()->json(['success' => false, 'message' => 'Akses ditolak!'], 403);
            }

            $aset            = $assignment->aset;
            $attrsCollection = $aset?->attributes ?? collect();

            $asetData = [
                'jenis_alat'        => $attrsCollection->firstWhere('attribute_name', 'jenis')->attribute_value ?? '—',
                'no_sap'            => $aset?->no_sap ?? '—',
                'no_aset'           => $aset?->no_aset ?? '—',
                'hostname'          => $aset?->hostname ?? '—',
                'nomor_ppa'         => $aset?->nomor_dokumen ?? '—',
                'pt_pemilik'        => $aset?->ptPemilik->nama_pt ?? '—',
                'tanggal_pembelian' => $this->tglBeliFmt(
                    $attrsCollection->firstWhere('attribute_name', 'tanggal_pembelian')->attribute_value ?? null,
                    $attrsCollection->firstWhere('attribute_name', 'tahun_pembelian')->attribute_value ?? null
                ),
                'rfid_code'         => $aset?->rfid_code ?? 'Belum Terbit',
                'status'            => $aset?->status ?? 'draft',
            ];

            $spekTeknis = [];
            foreach ($attrsCollection->whereNotIn('attribute_name', ['catatan_supervisor', 'keterangan', 'tanggal_pembelian'])->sortBy('attribute_name') as $attr) {
                $spekTeknis[] = [
                    'key'   => $attr->attribute_name,
                    'label' => $this->mapSpekLabel($attr->attribute_name),
                    'value' => $attr->attribute_value ?? '—',
                ];
            }

            $statusMap = [
                'draft'                  => 'DISIMPAN SEBAGAI DRAFT',
                'submit_officer'         => 'TAHAP 0: DATA DIINPUT OFFICER (WEB)',
                'edit_aset'              => 'PERUBAHAN DATA PENDAFTARAN ASET (WEB)',
                'approval_acc'           => 'TAHAP 1: DISETUJUI SUPERVISOR',
                'acc_supervisor'         => 'TAHAP 1: DISETUJUI SUPERVISOR',
                'assign_tim'             => 'TAHAP 1: ACC & PENUGASAN KE TIM',
                'approval_revisi'        => 'TAHAP 1: DIKEMBALIKAN UNTUK REVISI',
                'revisi_supervisor'      => 'TAHAP 1: DIKEMBALIKAN UNTUK REVISI',
                'reassign_tim'           => 'PENUGASAN DIALIHKAN KE TEKNISI LAIN',
                'edit_checkpoint'        => 'PERUBAHAN DAFTAR CHECKPOINT TIM',
                'edit_penugasan'         => 'PEMBARUAN INSTRUKSI & CHECKPOINT TUGAS',
                'submit_checkpoint'      => 'CHECKPOINT DISUBMIT TIM',
                'submit_checkpoint_tim'  => 'CHECKPOINT DISUBMIT TIM',
                'verifikasi_acc'         => 'TAHAP 2: VERIFIKASI FINAL — TERDISTRIBUSI',
                'verifikasi_final_acc'   => 'TAHAP 2: VERIFIKASI FINAL — TERDISTRIBUSI',
                'verifikasi_tolak'       => 'TAHAP 2: VERIFIKASI DITOLAK — ULANGI CHECKPOINT',
                'verifikasi_final_tolak' => 'TAHAP 2: VERIFIKASI DITOLAK — ULANGI CHECKPOINT',
            ];

            $logs = DB::table('assignment_revision_logs')
                ->where('assignment_id', $id)
                ->orderBy('created_at', 'asc')
                ->orderBy('id', 'asc')
                ->get()
                ->map(function ($rlog) use ($statusMap) {
                    $ts = (!empty($rlog->created_at) && strtotime((string) $rlog->created_at) !== false)
                        ? strtotime((string) $rlog->created_at)
                        : 0;

                    $notes = $rlog->catatan ?? '-';
                    if ($rlog->action_type === 'verifikasi_tolak' && !empty($rlog->checkpoints_snapshot)) {
                        $snap = json_decode($rlog->checkpoints_snapshot, true);
                        if (is_array($snap)) {
                            $gagal = collect($snap)->pluck('nama_poin')->filter()->map(fn($n) => '❌ ' . $n)->all();
                            if (!empty($gagal)) {
                                $notes .= ' | Gagal: ' . implode(', ', $gagal);
                            }
                        }
                    }

                    return [
                        'status_activity' => $statusMap[$rlog->action_type] ?? strtoupper(str_replace('_', ' ', (string) $rlog->action_type)),
                        'formatted_time'  => $ts > 0 ? date('d M Y H:i', $ts) : '—',
                        'actor_name'      => $rlog->actor_nama ?? 'Sistem',
                        'notes'           => $notes,
                        'progress'        => $rlog->progress_percent ?? null,
                    ];
                })
                ->values();

            return response()->json([
                'success'     => true,
                'aset'        => $asetData,
                'spek_teknis' => $spekTeknis,
                'logs'        => $logs,
            ]);
        } catch (\Throwable $e) {
            Log::error("API History Error [ID: {$id}]: " . $e->getMessage());
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

    // ────────────────────────────────────────────────────────
    // 6. INPUT / EDIT → WEB SAJA
    // ────────────────────────────────────────────────────────

    public function storeInput(): JsonResponse
    {
        return response()->json([
            'success' => false,
            'message' => 'Input & edit data aset hanya dapat dilakukan melalui Web Dashboard.',
        ], 403);
    }

    // ────────────────────────────────────────────────────────
    // 7. TAHAP 1 — ACC SUPERVISOR / REVISI
    //    (tidak ada lagi koreksi identitas; data hanya bisa diubah di Web)
    // ────────────────────────────────────────────────────────

    public function prosesApproval(Request $request, int $id): JsonResponse
    {
        if (!$this->isSupervisor()) {
            return response()->json(['success' => false, 'message' => 'Akses ditolak! Hanya Supervisor/Admin.'], 403);
        }

        $rules = [
            'keputusan' => 'required|in:acc,revisi',
            'catatan'   => 'nullable|string|max:1000',
        ];

        if ($request->keputusan === 'acc') {
            $rules['assigned_to']   = ['required', Rule::exists('users', 'id')->whereIn('role', self::ROLE_TIM)];
            $rules['deskripsi']     = 'required|string|max:500';
            $rules['checkpoints']   = 'required|array|min:1';
            $rules['checkpoints.*'] = 'nullable|string|max:255';
        } else {
            $rules['catatan'] = 'required|string|max:1000';
        }

        $request->validate($rules, [
            'assigned_to.required' => 'Petugas Tim wajib dipilih saat menyetujui aset!',
            'assigned_to.exists'   => 'Petugas yang dipilih bukan anggota Tim lapangan.',
            'checkpoints.required' => 'Minimal pilih 1 checkpoint tugas untuk Tim!',
            'catatan.required'     => 'Catatan wajib diisi saat mengembalikan data untuk revisi!',
        ]);

        return DB::transaction(function () use ($request, $id) {
            $assignment = Assignment::with('aset')->lockForUpdate()->findOrFail($id);
            if ($assignment->status !== 'menunggu_approval') {
                return response()->json([
                    'success' => false,
                    'message' => "Status tugas sudah '{$assignment->status}'. Tidak dapat diproses ulang.",
                ], 422);
            }

            $aset       = Aset::lockForUpdate()->findOrFail($assignment->aset_id);
            $supervisor = Auth::user();
            $actorNama  = $this->namaUser($supervisor, 'Supervisor');

            $snapshotLama = [
                'no_aset'   => $aset->no_aset,
                'no_sap'    => $aset->no_sap,
                'hostname'  => $aset->hostname ?? '—',
                'nomor_ppa' => $aset->nomor_dokumen ?? '—',
                'status'    => strtoupper($assignment->status),
            ];

            if ($request->keputusan === 'acc') {
                $cleanPoints = collect($request->checkpoints)
                    ->map(fn($p) => trim((string) $p))
                    ->filter()
                    ->unique()
                    ->values();

                if ($cleanPoints->isEmpty()) {
                    return response()->json(['success' => false, 'message' => 'Minimal pilih 1 checkpoint tugas untuk Tim!'], 422);
                }

                DB::table('assignment_checkpoints')->where('assignment_id', $id)->delete();

                $poinTeksWA = '';
                foreach ($cleanPoints as $cleanPoin) {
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

                $assignment->update([
                    'status'           => 'ditugaskan',
                    'assigned_to'      => $request->assigned_to,
                    'deskripsi'        => $request->deskripsi,
                    'progress_percent' => 50,
                    'assigned_at'      => now(),
                ]);
                $aset->update(['status' => 'ditugaskan']);

                $tim     = User::find($request->assigned_to);
                $timNama = $this->namaUser($tim, 'Teknisi Tim');
                $descLog = "Tahap 1 — Supervisor {$actorNama} ACC aset [{$aset->no_aset}] & menugaskan ke {$timNama} dengan {$cleanPoints->count()} checkpoint. Instruksi: {$request->deskripsi}";
                if ($request->filled('catatan')) {
                    $descLog .= " | Catatan: {$request->catatan}";
                }

                $this->rekamAuditLog(
                    $id,
                    $aset->id,
                    'assign_tim',
                    'updated',
                    $descLog,
                    50,
                    [
                        'old'        => $snapshotLama,
                        'attributes' => [
                            'status_tugas' => 'DITUGASKAN',
                            'teknisi'      => $timNama,
                            'instruksi'    => $request->deskripsi,
                            'checkpoints'  => $cleanPoints->all(),
                        ],
                    ],
                    (int) $request->assigned_to
                );

                if ($tim && $tim->no_telepon) {
                    $this->kirimWa(
                        $tim->no_telepon,
                        "🚨 *PENUGASAN CHECKLIST TEKNIS BARU* 🚨\n\n" .
                        "Halo *{$timNama}*,\n" .
                        "Aset baru telah ditugaskan oleh *{$actorNama}*:\n\n" .
                        "📦 No SAP: *{$aset->no_sap}*\n" .
                        "📝 Instruksi: _\"{$request->deskripsi}\"_\n\n" .
                        "*📋 CHECKPOINT WAJIB:*\n{$poinTeksWA}\n" .
                        "Silakan lakukan pengujian fisik unit dan selesaikan checklist di aplikasi."
                    );
                }

                return response()->json(['success' => true, 'message' => 'Aset disetujui dan berhasil ditugaskan ke Tim!']);
            }

            // ── REVISI ──
            $catatan = trim((string) $request->catatan);
            $aset->update(['status' => 'draft']);
            $assignment->update(['status' => 'direvisi', 'progress_percent' => 10]);

            DB::table('asset_attributes')->updateOrInsert(
                ['aset_id' => $aset->id, 'attribute_name' => 'catatan_supervisor'],
                ['attribute_value' => $catatan, 'updated_at' => now()]
            );

            $this->rekamAuditLog(
                $id,
                $aset->id,
                'approval_revisi',
                'updated',
                "Tahap 1 — Supervisor {$actorNama} mengembalikan aset [{$aset->no_aset}] untuk direvisi: {$catatan}",
                10,
                [
                    'old'        => $snapshotLama,
                    'attributes' => ['status_tugas' => 'DIREVISI', 'catatan' => $catatan],
                ],
                $assignment->assigned_to
            );

            $officer = User::find($assignment->assigned_by);
            if ($officer && $officer->no_telepon) {
                $this->kirimWa(
                    $officer->no_telepon,
                    "🔄 *DATA ASET PERLU DIREVISI* 🔄\n\n" .
                    "Halo *{$officer->nama}*,\n" .
                    "Data aset No SAP *{$aset->no_sap}* dikembalikan oleh *{$actorNama}*.\n" .
                    "💬 Catatan: \"{$catatan}\"\n\n" .
                    "Mohon perbaiki data melalui Web Dashboard pada menu *Aset Masuk*."
                );
            }

            return response()->json(['success' => true, 'message' => 'Data dikembalikan ke Officer untuk revisi di Web.']);
        });
    }

    // ────────────────────────────────────────────────────────
    // 8. CHECKPOINT TIM
    // ────────────────────────────────────────────────────────

    public function submitCheckpoint(Request $request, int $id): JsonResponse
    {
        $request->validate([
            'checked_points'   => 'required|array|min:1',
            'checked_points.*' => 'integer',
        ]);

        return DB::transaction(function () use ($request, $id) {
            $tim        = Auth::user();
            $assignment = Assignment::with('aset')->lockForUpdate()->findOrFail($id);

            if ($this->isTim() && (int) $assignment->assigned_to !== (int) $tim->id) {
                return response()->json(['success' => false, 'message' => 'Akses ditolak! Tugas ini bukan milik Anda.'], 403);
            }

            if (!$this->isTim() && !$this->isSupervisor()) {
                return response()->json(['success' => false, 'message' => 'Akses ditolak! Hanya Tim lapangan yang mengerjakan checkpoint.'], 403);
            }

            if ($assignment->status !== 'ditugaskan') {
                return response()->json(['success' => false, 'message' => 'Checkpoint sudah disubmit atau tugas tidak dalam status ditugaskan.'], 422);
            }

            $existingIds = DB::table('assignment_checkpoints')->where('assignment_id', $id)->pluck('id')->toArray();
            $validIds    = array_values(array_intersect(array_map('intval', $request->checked_points), $existingIds));

            if (empty($validIds)) {
                return response()->json(['success' => false, 'message' => 'Checkpoint yang dikirim tidak valid untuk tugas ini.'], 422);
            }

            DB::table('assignment_checkpoints')->where('assignment_id', $id)->update(['is_checked_tim' => false]);
            DB::table('assignment_checkpoints')->where('assignment_id', $id)
                ->whereIn('id', $validIds)
                ->update(['is_checked_tim' => true, 'updated_at' => now()]);

            $totalCheck      = count($existingIds);
            $totalCheckedTim = count($validIds);
            $percentTim      = $totalCheck > 0 ? round(($totalCheckedTim / $totalCheck) * 100) : 0;
            $progressCalc    = 50 + round($percentTim * 0.25);

            $assignment->update([
                'status'           => 'menunggu_verifikasi',
                'progress_percent' => $progressCalc,
                'confirmed_at'     => now(),
            ]);
            $assignment->aset->update(['status' => 'menunggu_verifikasi']);

            $timNama = $this->namaUser($tim, 'Tim');
            $poinSelesai = DB::table('assignment_checkpoints')
                ->where('assignment_id', $id)->where('is_checked_tim', true)->pluck('nama_poin')->all();

            $this->rekamAuditLog(
                $id,
                $assignment->aset_id,
                'submit_checkpoint',
                'updated',
                "Tim {$timNama} menyelesaikan checklist teknis aset #{$assignment->aset?->no_aset} ({$totalCheckedTim}/{$totalCheck} poin / {$percentTim}%). Menunggu verifikasi final Supervisor.",
                (int) $progressCalc,
                [
                    'old'        => ['status' => 'DITUGASKAN'],
                    'attributes' => [
                        'status'          => 'MENUNGGU_VERIFIKASI',
                        'progress_tim'    => "{$percentTim}%",
                        'teknisi'         => $timNama,
                        'poin_selesai'    => $poinSelesai,
                    ],
                ],
                $tim->id
            );

            $supervisors = User::whereIn('role', ['supervisor', 'admin'])->get();
            foreach ($supervisors as $sv) {
                if ($sv->no_telepon) {
                    $this->kirimWa(
                        $sv->no_telepon,
                        "🔔 *CHECKPOINT SELESAI — PERLU VERIFIKASI* 🔔\n\n" .
                        "Halo *{$sv->nama}*,\n" .
                        "Tim *{$timNama}* telah menyelesaikan checklist teknis aset:\n" .
                        "📦 No SAP: *{$assignment->aset->no_sap}*\n" .
                        "📊 Progress Tim: *{$percentTim}%*\n\n" .
                        "Mohon segera lakukan *Verifikasi Final*."
                    );
                }
            }

            return response()->json(['success' => true, 'message' => 'Checkpoint berhasil disubmit! Menunggu verifikasi akhir Supervisor.']);
        });
    }

    // ────────────────────────────────────────────────────────
    // 9. TAHAP 2 — VERIFIKASI FINAL SUPERVISOR
    // ────────────────────────────────────────────────────────

    public function verifikasiFinal(Request $request, int $id): JsonResponse
    {
        if (!$this->isSupervisor()) {
            return response()->json(['success' => false, 'message' => 'Akses ditolak! Hanya Supervisor/Admin.'], 403);
        }

        $request->validate([
            'keputusan'         => 'required|in:acc,tolak',
            'catatan'           => $request->keputusan === 'tolak' ? 'required|string|max:1000' : 'nullable|string|max:1000',
            'svp_checkpoints'   => 'nullable|array',
            'svp_checkpoints.*' => 'integer',
            'reassign_to'       => ['nullable', Rule::exists('users', 'id')->whereIn('role', self::ROLE_TIM)],
        ], [
            'catatan.required'   => 'Catatan perbaikan wajib diisi saat menolak.',
            'reassign_to.exists' => 'Teknisi tujuan bukan anggota Tim lapangan.',
        ]);

        return DB::transaction(function () use ($request, $id) {
            $assignment = Assignment::with('aset')->lockForUpdate()->findOrFail($id);
            if ($assignment->status !== 'menunggu_verifikasi') {
                return response()->json([
                    'success' => false,
                    'message' => "Status tugas '{$assignment->status}'. Hanya bisa diverifikasi pada status 'menunggu_verifikasi'.",
                ], 422);
            }

            $aset        = Aset::lockForUpdate()->findOrFail($assignment->aset_id);
            $existingIds = DB::table('assignment_checkpoints')->where('assignment_id', $id)->pluck('id')->toArray();
            $totalCheck  = count($existingIds);

            $svpDikirim  = array_values(array_unique(array_filter(array_map('intval', (array) $request->input('svp_checkpoints', [])))));
            $validSvpIds = array_values(array_intersect($svpDikirim, $existingIds));

            if ($request->keputusan === 'acc' && $totalCheck > 0 && count($validSvpIds) !== $totalCheck) {
                return response()->json([
                    'success' => false,
                    'message' => 'Anda WAJIB memverifikasi seluruh checkpoint tugas sebelum melakukan ACC Final.',
                ], 422);
            }

            $supervisor  = Auth::user();
            $actorNama   = $this->namaUser($supervisor, 'Supervisor');
            $petugasLama = User::find($assignment->assigned_to);

            DB::table('assignment_checkpoints')->where('assignment_id', $id)->update(['is_checked_svp' => false]);
            if (!empty($validSvpIds)) {
                DB::table('assignment_checkpoints')->where('assignment_id', $id)
                    ->whereIn('id', $validSvpIds)
                    ->update(['is_checked_svp' => true, 'updated_at' => now()]);
            }

            // ── ACC FINAL ──
            if ($request->keputusan === 'acc') {
                $attrs = DB::table('asset_attributes')->where('aset_id', $aset->id)->pluck('attribute_value', 'attribute_name');

                $aset->update(['status' => 'terdistribusi', 'is_siap_distribusi' => 0]);

                if (Schema::hasTable('perpindahan_aset')) {
                    $masterDept  = MasterDepartemen::where('nama_departemen', $attrs['departemen'] ?? '')->first();
                    $masterLok   = MasterLokasi::where('nama_lokasi', $attrs['lokasi_ruang'] ?? '')->first();
                    $masterRuang = MasterRuangan::where('nama_ruangan', $attrs['ruangan'] ?? '')->first();

                    $fotoBukti = DB::table('dokumentasi_aset')
                        ->where('aset_id', $aset->id)
                        ->where('jenis_dokumentasi', 'input_aset')
                        ->whereNotNull('url_foto')
                        ->where('url_foto', '!=', '')
                        ->value('url_foto');

                    $insertPindah = [
                        'aset_id'              => $aset->id,
                        'assignment_id'        => $id,
                        'kurir_id'             => Auth::id(),
                        'master_lokasi_id'     => $masterLok?->id,
                        'master_departemen_id' => $masterDept?->id,
                        'no_edoc_referensi'    => $attrs['nomor_ppa'] ?? ($attrs['no_edoc_referensi'] ?? ($aset->nomor_dokumen ?? null)),
                        'nama_penerima'        => $attrs['nama_pengguna'] ?? 'Penerima Awal',
                        'departemen'           => $attrs['departemen'] ?? '—',
                        'sub_departemen'       => $attrs['sub_departemen'] ?? null,
                        'lokasi_ruang'         => $attrs['lokasi_ruang'] ?? '—',
                        'keterangan_lapangan'  => 'Registrasi terintegrasi langsung dengan alokasi pemegang (Verifikasi Mobile).',
                        'url_foto_bukti'       => $fotoBukti,
                        'created_at'           => now(),
                        'updated_at'           => now(),
                    ];

                    if (Schema::hasColumn('perpindahan_aset', 'master_ruangan_id')) {
                        $insertPindah['master_ruangan_id'] = $masterRuang?->id;
                    }
                    if (Schema::hasColumn('perpindahan_aset', 'ruangan')) {
                        $insertPindah['ruangan'] = $attrs['ruangan'] ?? null;
                    }

                    DB::table('perpindahan_aset')->insert($insertPindah);
                }

                $assignment->update(['status' => 'selesai', 'progress_percent' => 100, 'completed_at' => now()]);

                DB::table('asset_attributes')->where('aset_id', $aset->id)
                    ->where('attribute_name', 'catatan_supervisor')->delete();

                $penerimaTeks = $attrs['nama_pengguna'] ?? 'Penerima';
                $descLog = "Tahap 2 — Verifikasi final sukses oleh {$actorNama}. Unit #{$aset->no_aset} resmi TERDISTRIBUSI kepada {$penerimaTeks} ({$totalCheck}/{$totalCheck} checkpoint terverifikasi)."
                    . ($request->filled('catatan') ? " Catatan: {$request->catatan}" : '');

                $this->rekamAuditLog(
                    $id,
                    $aset->id,
                    'verifikasi_acc',
                    'updated',
                    $descLog,
                    100,
                    [
                        'old'        => ['status_aset' => 'MENUNGGU_VERIFIKASI'],
                        'attributes' => [
                            'status_aset' => 'TERDISTRIBUSI',
                            'pemegang'    => $penerimaTeks,
                            'divisi'      => $attrs['departemen'] ?? '—',
                            'lokasi'      => $attrs['lokasi_ruang'] ?? '—',
                        ],
                    ],
                    $assignment->assigned_to
                );

                if ($petugasLama && $petugasLama->no_telepon) {
                    $this->kirimWa(
                        $petugasLama->no_telepon,
                        "✅ *TUGAS SELESAI — TERVERIFIKASI* ✅\n\n" .
                        "Halo *{$petugasLama->nama}*,\n" .
                        "Pengerjaan unit No SAP *{$aset->no_sap}* telah disetujui final oleh *{$actorNama}*.\n" .
                        "Unit resmi terdistribusi kepada *{$penerimaTeks}*."
                    );
                }

                $officer = User::find($assignment->assigned_by);
                if ($officer && $officer->no_telepon && $officer->id !== ($petugasLama->id ?? 0)) {
                    $this->kirimWa(
                        $officer->no_telepon,
                        "🎉 *ASET RESMI TERDISTRIBUSI* 🎉\n\n" .
                        "Halo *{$officer->nama}*,\n" .
                        "Aset yang Anda daftarkan (No SAP: *{$aset->no_sap}*) telah selesai diverifikasi dan resmi terdistribusi kepada *{$penerimaTeks}*."
                    );
                }

                return response()->json([
                    'success' => true,
                    'message' => "Aset sukses diverifikasi dan resmi terdistribusi kepada {$penerimaTeks}!",
                ]);
            }

            // ── TOLAK ──
            $targetPetugasId = $request->reassign_to ?? $assignment->assigned_to;
            $catatanTolak    = trim((string) $request->catatan);

            DB::table('assignment_checkpoints')->where('assignment_id', $id)
                ->where('is_checked_svp', false)
                ->update(['is_checked_tim' => false]);

            $failedSnapshot = DB::table('assignment_checkpoints')
                ->where('assignment_id', $id)
                ->where('is_checked_svp', false)
                ->get(['id', 'nama_poin'])
                ->toArray();

            $assignment->update([
                'status'           => 'ditugaskan',
                'assigned_to'      => $targetPetugasId,
                'progress_percent' => 50,
            ]);
            $aset->update(['status' => 'ditugaskan']);

            DB::table('asset_attributes')->updateOrInsert(
                ['aset_id' => $aset->id, 'attribute_name' => 'catatan_supervisor'],
                ['attribute_value' => 'REVISI FINAL: ' . $catatanTolak, 'updated_at' => now()]
            );

            $isReassign = $request->filled('reassign_to') && (int) $request->reassign_to !== (int) $assignment->getOriginal('assigned_to');
            $targetUser = User::find($targetPetugasId);

            $this->rekamAuditLog(
                $id,
                $aset->id,
                'verifikasi_tolak',
                'updated',
                "Tahap 2 — Verifikasi final ditolak oleh {$actorNama}. Dikembalikan ke " . $this->namaUser($targetUser, 'tim') . ": {$catatanTolak}",
                50,
                [
                    'old'        => ['status_tugas' => 'MENUNGGU_VERIFIKASI'],
                    'attributes' => [
                        'status_tugas'  => 'DITUGASKAN_ULANG',
                        'catatan_tolak' => $catatanTolak,
                        'poin_gagal'    => collect($failedSnapshot)->pluck('nama_poin')->all(),
                        'dialihkan'     => $isReassign,
                    ],
                ],
                (int) $targetPetugasId,
                $isReassign ? (int) $targetPetugasId : null,
                $failedSnapshot
            );

            if ($targetUser && $targetUser->no_telepon) {
                $this->kirimWa(
                    $targetUser->no_telepon,
                    "⚠️ *REVISI PENUGASAN CHECKPOINT* ⚠️\n\n" .
                    "Halo *{$targetUser->nama}*,\n" .
                    "Hasil pengerjaan unit *{$aset->no_sap}* ditolak/perlu diperbaiki oleh *{$actorNama}*.\n" .
                    "💬 Catatan: \"{$catatanTolak}\"\n\n" .
                    "Mohon cek poin yang belum di-ACC dan submit ulang."
                );
            }

            return response()->json([
                'success' => true,
                'message' => 'Verifikasi ditolak. Checkpoint dikembalikan kepada Tim Lapangan.',
            ]);
        });
    }
}