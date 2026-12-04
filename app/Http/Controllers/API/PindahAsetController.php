<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Jobs\SendWhatsAppJob;
use App\Models\Aset;
use App\Models\AsetDisposisi;
use App\Models\DokumentasiAset;
use App\Models\PindahAset;
use App\Models\User;
use App\Services\LocalAlertService;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

/**
 * API (Android) untuk modul Pindah Aset.
 * Akses catatPenarikan & tindakLanjut dibuka untuk officer, supervisor, dan admin;
 * konfirmasi di mobile memakai double confirmation (tanpa ketik manual) & mengirim notifikasi ke supervisor bila dilakukan officer.
 */
class PindahAsetController extends Controller
{
    private const PER_PAGE_DEFAULT = 10;
    private const PER_PAGE_MAX     = 30;

    private function perPage(Request $request): int
    {
        return min(max((int) $request->input('per_page', self::PER_PAGE_DEFAULT), 1), self::PER_PAGE_MAX);
    }

    private function perluMeta(Request $request): bool
    {
        return (int) $request->input('page', 1) <= 1 || $request->boolean('with_meta');
    }

    private function hitungPendingRollback(): int
    {
        if (!$this->punyaKolomApproval()) {
            return 0;
        }

        return (int) DB::table('aset_disposisi')
            ->where('status_approval', 'pending')
            ->distinct()
            ->count('aset_id');
    }

    private function roleUser(): string
    {
        return strtolower((string) (Auth::user()->role ?? ''));
    }

    private function isSupervisorOrAdmin(): bool
    {
        return in_array($this->roleUser(), ['supervisor', 'admin'], true);
    }

    private function isOperasional(): bool
    {
        return in_array($this->roleUser(), ['officer', 'supervisor', 'admin'], true);
    }

    private function cekHakSupervisorAdmin(): ?JsonResponse
    {
        if (!$this->isSupervisorOrAdmin()) {
            return response()->json([
                'success' => false,
                'message' => 'Akses ditolak. Tindakan ini hanya boleh dilakukan oleh Supervisor / Admin.',
            ], 403);
        }
        return null;
    }

    private function cekHakOperasional(): ?JsonResponse
    {
        if (!$this->isOperasional()) {
            return response()->json([
                'success' => false,
                'message' => 'Akses ditolak. Hanya Officer, Supervisor, atau Admin yang diizinkan.',
            ], 403);
        }
        return null;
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

    private function kirimNotifikasiTindakLanjutOfficer(
        Aset $aset,
        string $labelTarget,
        string $labelKesiapan
    ): void {
        $pelaku     = Auth::user();
        $rolePelaku = $this->roleUser();
        if ($rolePelaku !== 'officer') {
            return;
        }

        $namaPelaku = $pelaku->nama ?? $pelaku->name ?? 'Officer';
        $noAset     = $aset->no_aset ?? '—';
        $noSap      = $aset->no_sap ?? '—';
        $hostname   = $aset->hostname ?? '—';

        $judul = 'Tindak Lanjut Pindah Aset oleh Officer';
        $pesan = "Officer {$namaPelaku} menandai unit {$noAset} (SAP: {$noSap}, Hostname: {$hostname}) menjadi {$labelTarget} ({$labelKesiapan}).";
        $waMsg = "📌 *TINDAK LANJUT PINDAH ASET (OFFICER)* 📌\n\n"
            . "Halo Supervisor/Admin,\n"
            . "Officer *{$namaPelaku}* telah memproses tindak lanjut unit:\n"
            . "• No. Accounting: *{$noAset}*\n"
            . "• No. SAP: *{$noSap}*\n"
            . "• Hostname: *{$hostname}*\n"
            . "• Status Baru: *{$labelTarget}*\n"
            . "• Kesiapan: *{$labelKesiapan}*";

        try {
            if (class_exists(LocalAlertService::class)) {
                app(LocalAlertService::class)->sendToRoles(
                    ['supervisor', 'admin'],
                    'pindah_aset',
                    $judul,
                    $pesan,
                    [
                        'aset_id'    => (int) $aset->id,
                        'no_aset'    => $noAset,
                        'no_sap'     => $noSap,
                        'disposisi'  => $aset->disposisi,
                        'actor_id'   => Auth::id(),
                        'actor_nama' => $namaPelaku,
                    ],
                    $waMsg,
                    Auth::id() ? (int) Auth::id() : null
                );
            }
        } catch (\Throwable $e) {
            Log::error('[LocalAlert TindakLanjut] Gagal kirim ke supervisor/admin: ' . $e->getMessage());
        }
    }

    private function namaActor(): string
    {
        return (Auth::user()->nama ?? Auth::user()->name ?? 'System') . ' (' . (Auth::user()->role ?? 'admin') . ')';
    }

    private function labelProses(?string $site): string
    {
        return strtolower(trim((string) $site)) === 'factory' ? 'Pengembalian' : 'Pemindahan';
    }

    private function rekamActivityLog(
        string $event,
        string $description,
        ?int $subjectId,
        array $properties = [],
        string $subjectType = 'App\\Models\\PindahAset'
    ): void {
        if (Schema::hasTable('activity_log')) {
            try {
                $properties['via']        = 'mobile';
                $properties['ip']         = request()->ip();
                $properties['user_agent'] = substr((string) request()->userAgent(), 0, 255);
                $properties['actor_role'] = $this->roleUser();

                DB::table('activity_log')->insert([
                    'log_name'     => 'pindah_aset',
                    'description'  => '[Mobile] ' . $description,
                    'subject_type' => $subjectType,
                    'subject_id'   => $subjectId,
                    'causer_type'  => 'App\\Models\\User',
                    'causer_id'    => Auth::id(),
                    'properties'   => json_encode($properties, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                    'event'        => $event,
                    'created_at'   => now(),
                    'updated_at'   => now(),
                ]);
            } catch (\Throwable $e) {
                Log::error('[API PindahAset] Gagal insert activity_log: ' . $e->getMessage());
            }
        }
    }

    private function catatLog(int $pindahId, string $action, ?string $catatan = null): void
    {
        $pindah = PindahAset::find($pindahId);
        if (!$pindah) {
            return;
        }

        try {
            DB::table('assignment_revision_logs')->insert([
                'assignment_id'    => $pindah->id,
                'aset_id'          => $pindah->aset_id,
                'action_type'      => $action,
                'actor_id'         => Auth::id(),
                'actor_nama'       => $this->namaActor(),
                'petugas_tim_id'   => null,
                'progress_percent' => 100,
                'catatan'          => $catatan,
                'created_at'       => now(),
            ]);
        } catch (\Throwable $e) {
            Log::error('[API PindahAset] Gagal rekam log audit: ' . $e->getMessage());
        }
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
            'nama_pengguna'       => 'Nama Pengguna',
            'lokasi_ruang'        => 'Lokasi Ruang',
            'ruangan'             => 'Ruangan',
            'tahun_pembelian'     => 'Tahun Pembelian',
            'tanggal_pembelian'   => 'Tanggal Pembelian',
            'legacy_id'           => 'Legacy ID',
        ];

        return $labels[$rawKey] ?? ucwords(str_replace(['spec_', '_'], ['', ' '], $rawKey));
    }

    private function normalisasiKondisi(?string $kondisi): ?string
    {
        if ($kondisi === null || trim($kondisi) === '') {
            return null;
        }

        return match (strtolower(trim($kondisi))) {
            'baru', 'baik', 'aman'                          => 'aman',
            'rusak_ringan', 'rusak_berat', 'dengan_catatan' => 'dengan_catatan',
            default                                         => 'dengan_catatan',
        };
    }

    private function resolveStatusKesiapanDistribusi(?Aset $aset): array
    {
        if (!$aset) {
            return [
                'is_siap'     => false,
                'kode'        => 'tidak_diketahui',
                'label'       => 'Tidak Diketahui',
                'keterangan'  => 'Data unit tidak ditemukan',
                'badge_class' => 'bg-gray-100 text-gray-600 border-gray-300',
                'icon'        => 'fa-question-circle',
            ];
        }

        $status    = strtolower(trim((string) ($aset->status ?? '')));
        $disposisi = strtolower(trim((string) ($aset->disposisi ?? '')));
        $siapFlag  = (bool) ($aset->is_siap_distribusi ?? false);

        if ($status === 'dijual' || $disposisi === Aset::DISPOSISI_DIJUAL) {
            return [
                'is_siap'     => false,
                'kode'        => 'terjual',
                'label'       => 'Tidak Siap (Terjual)',
                'keterangan'  => 'Unit sudah berstatus final Terjual',
                'badge_class' => 'bg-rose-50 text-rose-700 border-rose-200',
                'icon'        => 'fa-ban',
            ];
        }

        if ($status === 'liquidated' || $disposisi === Aset::DISPOSISI_LIQUIDATED) {
            return [
                'is_siap'     => false,
                'kode'        => 'liquidated',
                'label'       => 'Tidak Siap (Liquidated)',
                'keterangan'  => 'Unit sudah dilepas / Liquidated',
                'badge_class' => 'bg-slate-100 text-slate-700 border-slate-300',
                'icon'        => 'fa-recycle',
            ];
        }

        if ($status === 'nonaktif' || $disposisi === Aset::DISPOSISI_NONAKTIF) {
            return [
                'is_siap'     => false,
                'kode'        => 'nonaktif',
                'label'       => 'Belum Siap (Nonaktif)',
                'keterangan'  => 'Unit berstatus nonaktif di Storage TS',
                'badge_class' => 'bg-gray-100 text-gray-700 border-gray-300',
                'icon'        => 'fa-pause-circle',
            ];
        }

        if ($status === 'terdistribusi') {
            return [
                'is_siap'     => false,
                'kode'        => 'terdistribusi',
                'label'       => 'Sudah Terdistribusi',
                'keterangan'  => 'Unit sedang digunakan oleh user operasional',
                'badge_class' => 'bg-blue-50 text-blue-700 border-blue-200',
                'icon'        => 'fa-user-check',
            ];
        }

        if (in_array($status, ['dipinjamkan', 'ready_lending'], true)) {
            return [
                'is_siap'     => false,
                'kode'        => 'lending',
                'label'       => 'Pool Lending',
                'keterangan'  => 'Unit dialokasikan untuk peminjaman laptop',
                'badge_class' => 'bg-indigo-50 text-indigo-700 border-indigo-200',
                'icon'        => 'fa-laptop',
            ];
        }

        if ($status === 'ready' && $siapFlag) {
            return [
                'is_siap'     => true,
                'kode'        => 'siap_distribusi',
                'label'       => 'Siap Distribusi',
                'keterangan'  => 'Unit aktif & tersedia di menu Distribusi Barang',
                'badge_class' => 'bg-emerald-50 text-emerald-700 border-emerald-300',
                'icon'        => 'fa-check-circle',
            ];
        }

        return [
            'is_siap'     => false,
            'kode'        => 'ditahan_storage',
            'label'       => 'Menunggu Tindak Lanjut',
            'keterangan'  => 'Ditahan di Storage TS (belum diaktifkan untuk distribusi)',
            'badge_class' => 'bg-amber-50 text-amber-800 border-amber-300',
            'icon'        => 'fa-clock-o',
        ];
    }

    private function ambilKondisiFisikDinamis(Aset $aset): array
    {
        $rawKondisi = null;
        $catatan    = null;

        if (Schema::hasTable('dokumentasi_aset')) {
            $dok = DB::table('dokumentasi_aset')
                ->where('aset_id', $aset->id)
                ->whereIn('jenis_dokumentasi', ['input_aset', 'perpindahan'])
                ->latest('id')
                ->first();

            if ($dok) {
                $rawKondisi = $dok->kondisi;
                $catatan    = $dok->keterangan;
            }
        }

        if (empty($rawKondisi) && Schema::hasTable('asset_attributes')) {
            $rawKondisi = DB::table('asset_attributes')
                ->where('aset_id', $aset->id)
                ->where('attribute_name', 'kondisi')
                ->value('attribute_value');

            $catatan = DB::table('asset_attributes')
                ->where('aset_id', $aset->id)
                ->where('attribute_name', 'keterangan')
                ->value('attribute_value');
        }

        $normalized = $this->normalisasiKondisi($rawKondisi) ?? 'aman';

        return [
            'raw'        => $rawKondisi,
            'normalized' => $normalized,
            'label'      => ($normalized === 'aman') ? 'Aman' : 'Dengan Catatan',
            'catatan'    => $catatan ?: '—',
        ];
    }

    private function daftarDisposisiTampil(): array
    {
        $daftar = Aset::daftarDisposisi();
        $label  = [
            'siap_distribusi' => 'Aktif (Siap Distribusi)',
            'liquidated'      => 'Liquidated',
            'dijual'          => 'Terjual',
            'ditahan'         => 'Di Storage TS',
            'nonaktif'        => 'Nonaktif',
        ];
        foreach ($label as $key => $teks) {
            if (isset($daftar[$key])) {
                $daftar[$key]['label'] = $teks;
            }
        }
        return $daftar;
    }

    private function nomorAsetKonfirmasiValid(Aset $aset, Request $request): bool
    {
        return trim((string) $request->input('konfirmasi_no_aset')) === trim((string) $aset->no_aset);
    }

    /**
     * Untuk mobile: validasi double confirmation (2 langkah konfirmasi tanpa ketik manual),
     * namun tetap mendukung konfirmasi_no_aset jika dikirim.
     */
    private function konfirmasiMobileTindakLanjutValid(Aset $aset, Request $request): bool
    {
        if ($this->nomorAsetKonfirmasiValid($aset, $request)) {
            return true;
        }
        return $request->boolean('double_confirm') === true;
    }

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

    private function mapDisposisiDariStatus(string $targetStatus): array
    {
        return match (strtolower(trim($targetStatus))) {
            'terdistribusi' => ['disposisi' => Aset::DISPOSISI_SIAP_DISTRIBUSI, 'is_siap' => 0],
            'ready'         => ['disposisi' => Aset::DISPOSISI_SIAP_DISTRIBUSI, 'is_siap' => 1],
            'dipinjamkan'   => ['disposisi' => Aset::DISPOSISI_SIAP_DISTRIBUSI, 'is_siap' => 0],
            'maintenance'   => ['disposisi' => Aset::DISPOSISI_DITAHAN,         'is_siap' => 0],
            default         => ['disposisi' => Aset::DISPOSISI_DITAHAN,         'is_siap' => 0],
        };
    }

    private function pulihkanPemegangJikaTerdistribusi(Aset $aset, string $targetStatus): string
    {
        if (strtolower(trim($targetStatus)) !== 'terdistribusi') {
            return '—';
        }

        if (Schema::hasTable('perpindahan_aset')) {
            $mutasiTerakhir = DB::table('perpindahan_aset')
                ->where('aset_id', $aset->id)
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
                            ['aset_id' => $aset->id, 'attribute_name' => $attrKey],
                            ['attribute_value' => $attrVal, 'updated_at' => now()]
                        );
                    }
                }

                return trim(($mutasiTerakhir->nama_penerima ?? '') . ' (' . ($mutasiTerakhir->departemen ?? '') . ')');
            }
        }

        if (Schema::hasTable('asset_attributes')) {
            $nama = DB::table('asset_attributes')->where('aset_id', $aset->id)->where('attribute_name', 'nama_pengguna')->value('attribute_value');
            $dept = DB::table('asset_attributes')->where('aset_id', $aset->id)->where('attribute_name', 'departemen')->value('attribute_value');
            if (!empty($nama)) {
                return trim($nama . (!empty($dept) ? " ({$dept})" : ''));
            }
        }

        return '—';
    }

    private function punyaKolomApproval(): bool
    {
        return Schema::hasTable('aset_disposisi') && Schema::hasColumn('aset_disposisi', 'status_approval');
    }

    private function ambilPendingRollback(array $asetIds = []): Collection
    {
        if (!$this->punyaKolomApproval()) {
            return collect();
        }

        $q = DB::table('aset_disposisi')
            ->leftJoin('users', 'aset_disposisi.requested_by', '=', 'users.id')
            ->where('aset_disposisi.status_approval', 'pending')
            ->select('aset_disposisi.*', 'users.nama as nama_pemohon')
            ->orderByDesc('aset_disposisi.id');

        if (!empty($asetIds)) {
            $q->whereIn('aset_disposisi.aset_id', $asetIds);
        }

        return $q->get()->unique('aset_id')->keyBy('aset_id');
    }

    private function formatPendingRollback($row): ?array
    {
        if (!$row) {
            return null;
        }

        return [
            'id'            => (int) $row->id,
            'pemohon'       => $row->nama_pemohon ?? '—',
            'alasan'        => $row->alasan ?? '—',
            'target_status' => strtoupper((string) ($row->target_status ?? '')),
            'tanggal'       => !empty($row->created_at) ? Carbon::parse($row->created_at)->format('d M Y H:i') : null,
        ];
    }

    private function asetBolehDitarik(Aset $aset): array
    {
        $statusAset    = strtolower(trim((string) ($aset->status ?? '')));
        $disposisiAset = strtolower(trim((string) ($aset->disposisi ?? '')));

        if (in_array($statusAset, ['dijual', 'liquidated'], true) || in_array($disposisiAset, ['dijual', 'liquidated'], true)) {
            $label = strtoupper($statusAset === 'dijual' || $disposisiAset === 'dijual' ? 'Terjual' : 'Liquidated');
            return [
                'boleh' => false,
                'pesan' => "Unit [{$aset->no_aset}] sudah berstatus final ({$label}) dan tidak dapat ditarik kembali ke Storage TS.",
            ];
        }

        $adaTiketAktif = PindahAset::where('aset_id', $aset->id)
            ->whereNotIn('status', ['selesai_acc', 'dibatalkan'])
            ->exists();

        if ($adaTiketAktif) {
            return [
                'boleh' => false,
                'pesan' => 'Unit ini sedang dalam proses pemindahan aktif yang belum tuntas.',
            ];
        }

        if (!in_array($aset->status, Aset::STATUS_BOLEH_DITARIK)) {
            return [
                'boleh' => false,
                'pesan' => "Status aset ({$aset->status}) tidak diizinkan untuk dipindah ke Storage TS.",
            ];
        }

        return ['boleh' => true, 'pesan' => ''];
    }

    private function simpanDokumentasi(int $asetId, int $pindahId, string $kondisi, ?string $pathFoto, ?string $keterangan = null): void
    {
        DokumentasiAset::create([
            'aset_id'           => $asetId,
            'perpindahan_id'    => $pindahId,
            'jenis_dokumentasi' => 'perpindahan',
            'kondisi'           => $kondisi,
            'url_foto'          => $pathFoto ? trim($pathFoto, '"\' ') : null,
            'keterangan'        => $keterangan ?: 'Dokumentasi penempatan unit di Storage TS',
            'created_by'        => Auth::id(),
        ]);
    }

    private function resolveLokasiName($val): string
    {
        if (empty($val) || $val === '-' || $val === '—') {
            return '';
        }

        if (is_numeric($val)) {
            if (Schema::hasTable('master_lokasi')) {
                $nama = DB::table('master_lokasi')->where('id', $val)->value('nama_lokasi')
                    ?? DB::table('master_lokasi')->where('id', $val)->value('nama');
                if ($nama) {
                    return trim($nama);
                }
            }
            if (Schema::hasTable('master_wilayah')) {
                $nama = DB::table('master_wilayah')->where('id', $val)->value('nama_wilayah');
                if ($nama) {
                    return trim($nama);
                }
            }
            if (Schema::hasTable('locations')) {
                $nama = DB::table('locations')->where('id', $val)->value('name')
                    ?? DB::table('locations')->where('id', $val)->value('nama');
                if ($nama) {
                    return trim($nama);
                }
            }
        }

        return trim((string) $val);
    }

    private function resolveHolderData(Aset $aset): array
    {
        $pemakai    = '';
        $divisi     = '';
        $departemen = '';
        $lokasi     = '';
        $ruangan    = '';

        if (Schema::hasTable('perpindahan_aset')) {
            $mutasiQuery = DB::table('perpindahan_aset')->where('aset_id', $aset->id);

            if (Schema::hasColumn('perpindahan_aset', 'direset_at')) {
                $mutasi = (clone $mutasiQuery)->whereNull('direset_at')->orderByDesc('id')->first()
                    ?? $mutasiQuery->orderByDesc('id')->first();
            } else {
                $mutasi = $mutasiQuery->orderByDesc('id')->first();
            }

            if ($mutasi) {
                $pemakai    = $mutasi->nama_penerima ?? '';
                $divisi     = $mutasi->departemen ?? '';
                $departemen = $mutasi->sub_departemen ?? '';
                $lokasi     = $mutasi->lokasi_ruang ?? '';
                $ruangan    = $mutasi->ruangan ?? '';
            }
        }

        if (empty($pemakai) || empty($divisi)) {
            $attrs = $aset->attributes ? $aset->attributes->pluck('attribute_value', 'attribute_name')->toArray() : [];
            if (empty($pemakai)) {
                $pemakai = $attrs['nama_pengguna'] ?? '';
            }
            if (empty($divisi)) {
                $divisi = $attrs['departemen'] ?? ($attrs['divisi'] ?? '');
            }
            if (empty($departemen)) {
                $departemen = $attrs['sub_departemen'] ?? '';
            }
            if (empty($lokasi)) {
                $lokasi = $attrs['lokasi_ruang'] ?? '';
            }
            if (empty($ruangan)) {
                $ruangan = $attrs['ruangan'] ?? '';
            }
        }

        return [
            'pemakai'    => !empty(trim($pemakai)) ? trim($pemakai) : 'User Terdaftar',
            'divisi'     => !empty(trim($divisi)) ? trim($divisi) : 'Operasional',
            'departemen' => !empty(trim($departemen)) ? trim($departemen) : '',
            'lokasi'     => !empty($this->resolveLokasiName($lokasi)) ? $this->resolveLokasiName($lokasi) : 'Belum Ditentukan',
            'ruangan'    => trim((string) $ruangan),
        ];
    }

    private function hitungStatsStorage(): array
    {
        return [
            'ditahan'         => Aset::whereIn('status', ['ready', 'nonaktif'])
                ->where(fn($q) => $q->whereNull('disposisi')->orWhere('disposisi', Aset::DISPOSISI_DITAHAN))
                ->count(),
            'siap_distribusi' => Aset::where('status', 'ready')
                ->where('is_siap_distribusi', true)
                ->count(),
            'dijual'          => Aset::where(fn($q) => $q->where('status', 'dijual')->orWhere('disposisi', Aset::DISPOSISI_DIJUAL))
                ->count(),
            'liquidated'      => Aset::where(fn($q) => $q->where('status', 'liquidated')->orWhere('disposisi', Aset::DISPOSISI_LIQUIDATED))
                ->count(),
        ];
    }

    private function izinFrontend(): array
    {
        return [
            'can_catat_penarikan'  => $this->isOperasional(),
            'can_tindak_lanjut'    => $this->isOperasional(),
            'can_manage'           => $this->isSupervisorOrAdmin(),
            'can_request_rollback' => $this->isOperasional(),
            'can_approve_rollback' => $this->isSupervisorOrAdmin(),
            'role'                 => $this->roleUser(),
        ];
    }

    public function index(Request $request): JsonResponse
    {
        try {
            $sertakanMeta = $this->perluMeta($request);
            $stats        = $sertakanMeta ? $this->hitungStatsStorage() : null;

            $scopeAktif = function ($q) {
                $q->where('status', '!=', 'dibatalkan')
                    ->where(function ($sub) {
                        $sub->whereNull('catatan_supervisor')
                            ->orWhere('catatan_supervisor', 'not like', '[DIBATALKAN]%');
                    })
                    ->whereNotIn('id', function ($sub) {
                        $sub->select('assignment_id')
                            ->from('assignment_revision_logs')
                            ->where('action_type', 'tiket_dibatalkan');
                    });
            };

            $scopeBatal = function ($q) {
                $q->where(function ($sub) {
                    $sub->where('status', 'dibatalkan')
                        ->orWhere('catatan_supervisor', 'like', '[DIBATALKAN]%')
                        ->orWhereIn('id', function ($inner) {
                            $inner->select('assignment_id')
                                ->from('assignment_revision_logs')
                                ->where('action_type', 'tiket_dibatalkan');
                        });
                });
            };

            $disposisiSelesai = [
                Aset::DISPOSISI_SIAP_DISTRIBUSI,
                Aset::DISPOSISI_DIJUAL,
                Aset::DISPOSISI_LIQUIDATED,
            ];

            $tabCounts = !$sertakanMeta ? null : [
                'perlu_tindakan' => PindahAset::where($scopeAktif)
                    ->whereHas('aset', fn($qa) => $qa->whereNull('disposisi')->orWhere('disposisi', Aset::DISPOSISI_DITAHAN))
                    ->count(),
                'selesai'        => PindahAset::where($scopeAktif)
                    ->whereHas('aset', fn($qa) => $qa->whereIn('disposisi', $disposisiSelesai))
                    ->count(),
                'dibatalkan'     => PindahAset::where($scopeBatal)->count(),
            ];

            $query = PindahAset::with(['aset', 'aset.attributes', 'supervisor']);

            $tab = trim((string) $request->input('tab', 'perlu_tindakan'));
            if ($tab === 'dibatalkan') {
                $query->where($scopeBatal);
            } elseif ($tab === 'selesai') {
                $query->where($scopeAktif)
                    ->whereHas('aset', fn($qa) => $qa->whereIn('disposisi', $disposisiSelesai));
            } else {
                $query->where($scopeAktif)
                    ->whereHas('aset', fn($qa) => $qa->whereNull('disposisi')->orWhere('disposisi', Aset::DISPOSISI_DITAHAN));
            }

            if ($request->filled('disposisi')) {
                $query->whereHas('aset', fn($q) => $q->where('disposisi', $request->disposisi));
            }

            if ($request->filled('kesiapan')) {
                if ($request->kesiapan === 'siap') {
                    $query->whereHas('aset', fn($q) => $q->where('status', 'ready')->where('is_siap_distribusi', true));
                } elseif ($request->kesiapan === 'belum_siap') {
                    $query->whereHas('aset', fn($q) => $q->where(function ($sub) {
                        $sub->where('is_siap_distribusi', false)
                            ->orWhereNull('is_siap_distribusi')
                            ->orWhere('status', '!=', 'ready');
                    }));
                }
            }

            if ($request->filled('site')) {
                $query->where('site', $request->site);
            }

            if ($request->filled('search')) {
                $kw          = '%' . trim((string) $request->search) . '%';
                $hasHostname = Schema::hasColumn('aset', 'hostname');
                $query->where(function ($q) use ($kw, $hasHostname) {
                    $q->where('alasan_pemindahan', 'like', $kw)
                        ->orWhere('no_pindah', 'like', $kw)
                        ->orWhereHas('aset', function ($qa) use ($kw, $hasHostname) {
                            $qa->where('no_aset', 'like', $kw)
                                ->orWhere('no_sap', 'like', $kw)
                                ->orWhere('rfid_code', 'like', $kw);
                            if ($hasHostname) {
                                $qa->orWhere('hostname', 'like', $kw);
                            }
                        });
                });
            }

            $perPage   = $this->perPage($request);
            $paginated = $query->latest('id')->paginate($perPage);
            $tasks     = $paginated->getCollection();
            $taskIds   = $tasks->pluck('id');
            $asetIds   = $tasks->pluck('aset_id')->unique()->filter()->values()->all();

            $pendingMap = $this->ambilPendingRollback($asetIds);

            $tiketBatalIds = DB::table('assignment_revision_logs')
                ->whereIn('assignment_id', $taskIds)
                ->where('action_type', 'tiket_dibatalkan')
                ->pluck('assignment_id')
                ->flip()
                ->all();

            $dokMap = DokumentasiAset::whereIn('perpindahan_id', $taskIds)
                ->where('jenis_dokumentasi', 'perpindahan')
                ->orderBy('id')
                ->get(['perpindahan_id', 'url_foto', 'kondisi', 'keterangan'])
                ->groupBy('perpindahan_id');

            $daftarDisposisi = $this->daftarDisposisiTampil();

            $data = $tasks->map(function ($task) use ($dokMap, $daftarDisposisi, $tiketBatalIds, $pendingMap) {
                $attrs      = $task->aset?->attributes?->pluck('attribute_value', 'attribute_name') ?? collect();
                $namaBarang = trim(($attrs->get('brand', '')) . ' ' . ($attrs->get('tipe', 'unit')));

                $dokItems = $dokMap[$task->id] ?? collect();
                $fotoList = $dokItems->pluck('url_foto')
                    ->filter()
                    ->map(fn($pth) => asset('storage/' . ltrim(trim((string) $pth, '"\' '), '/')))
                    ->values()
                    ->all();

                $kondisiDok   = $dokItems->first()?->kondisi ?? ($task->aset?->attributes?->where('attribute_name', 'kondisi')->first()?->attribute_value ?? 'aman');
                $norm         = $this->normalisasiKondisi($kondisiDok);
                $kondisiLabel = ($norm === 'aman') ? 'Aman' : 'Dengan Catatan';

                $dispKey  = $task->aset?->disposisi ?? 'ditahan';
                $dispMeta = $daftarDisposisi[$dispKey] ?? ['label' => strtoupper($dispKey), 'color' => '#6b7280'];
                $kesiapan = $this->resolveStatusKesiapanDistribusi($task->aset);

                $isDibatalkan = $task->status === 'dibatalkan'
                    || isset($tiketBatalIds[$task->id])
                    || str_starts_with((string) ($task->catatan_supervisor ?? ''), '[DIBATALKAN]');

                $isFinalUnit     = in_array($kesiapan['kode'], ['terjual', 'liquidated', 'nonaktif'], true);
                $statusSebelumRb = ($task->aset && $isFinalUnit)
                    ? strtoupper($this->resolveStatusSebelumDisposisi((int) $task->aset->id))
                    : null;
                $pending         = $pendingMap->get($task->aset_id);

                return [
                    'id'                   => (int) $task->id,
                    'no_pindah'            => $task->no_pindah ?? '—',
                    'aset_id'              => (int) $task->aset_id,
                    'no_aset'              => $task->aset?->no_aset ?? '—',
                    'no_sap'               => $task->aset?->no_sap ?? '—',
                    'rfid_code'            => $task->aset?->rfid_code ?? $task->aset?->no_aset ?? '—',
                    'hostname'             => $task->aset?->hostname ?? '—',
                    'nama_barang'          => $namaBarang,
                    'alasan_pemindahan'    => $task->alasan_pemindahan ?? '—',
                    'keterangan_lapangan'  => $task->keterangan_lapangan ?? '',
                    'kondisi_akhir'        => $kondisiLabel,
                    'kondisi_kode'         => $norm,
                    'pencatat'             => $task->supervisor?->nama ?? 'System',
                    'tanggal'              => Carbon::parse($task->created_at)->format('d M Y H:i'),
                    'foto_bukti'           => $fotoList[0] ?? null,
                    'foto_bukti_list'      => $fotoList,
                    'site'                 => $task->site ?? null,
                    'jenis_proses'         => $this->labelProses($task->site ?? null),
                    'status_aset'          => strtolower(trim((string) ($task->aset?->status ?? ''))),
                    'is_siap_distribusi'   => $kesiapan['is_siap'],
                    'kesiapan_kode'        => $kesiapan['kode'],
                    'kesiapan_label'       => $kesiapan['label'],
                    'kesiapan_keterangan'  => $kesiapan['keterangan'],
                    'kesiapan_badge_class' => $kesiapan['badge_class'],
                    'kesiapan_icon'        => $kesiapan['icon'],
                    'disposisi'            => $dispKey,
                    'disposisi_label'      => $dispMeta['label'],
                    'disposisi_color'      => $dispMeta['color'] ?? '#6b7280',
                    'status_tiket'         => $isDibatalkan ? 'dibatalkan' : $task->status,
                    'has_pending_rollback' => $pending !== null,
                    'pending_rollback'     => $this->formatPendingRollback($pending),
                    'status_sebelum_rb'    => $statusSebelumRb,
                ];
            })->values();

            return response()->json(array_merge([
                'success'                => true,
                'stats'                  => $stats,
                'tab_counts'             => $tabCounts,
                'total_pending_rollback' => $this->hitungPendingRollback(),
                'data'                   => $data,
                'current_page'           => $paginated->currentPage(),
                'last_page'              => $paginated->lastPage(),
                'total'                  => $paginated->total(),
            ], $this->izinFrontend()));
        } catch (\Throwable $e) {
            Log::error('[API PindahAset@index] Error: ' . $e->getMessage());
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

    public function storage(Request $request): JsonResponse
    {
        try {
            $perPage       = $this->perPage($request);
            $onlyPendingRb = $request->input('filter_storage') === 'pending_rollback';

            $query = Aset::with(['attributes'])
                ->whereIn('status', ['ready', 'nonaktif', 'dijual', 'liquidated'])
                ->where(function ($q) {
                    $q->whereNull('disposisi')
                        ->orWhereIn('disposisi', [
                            Aset::DISPOSISI_DITAHAN,
                            Aset::DISPOSISI_DIJUAL,
                            Aset::DISPOSISI_LIQUIDATED,
                        ]);
                });

            if ($onlyPendingRb && $this->punyaKolomApproval()) {
                $query->whereIn('id', function ($sub) {
                    $sub->select('aset_id')->from('aset_disposisi')->where('status_approval', 'pending');
                });
            }

            if ($request->filled('search')) {
                $kw          = '%' . trim((string) $request->search) . '%';
                $hasHostname = Schema::hasColumn('aset', 'hostname');
                $query->where(function ($q) use ($kw, $hasHostname) {
                    $q->where('no_aset', 'like', $kw)
                        ->orWhere('no_sap', 'like', $kw)
                        ->orWhere('rfid_code', 'like', $kw);
                    if ($hasHostname) {
                        $q->orWhere('hostname', 'like', $kw);
                    }
                });
            }

            $paginated  = $query->latest('updated_at')->paginate($perPage);
            $assets     = $paginated->getCollection();
            $pendingMap = $this->ambilPendingRollback($assets->pluck('id')->all());
            $daftar     = $this->daftarDisposisiTampil();

            $data = $assets->map(function ($aset) use ($pendingMap, $daftar) {
                $attrs      = $aset->attributes ? $aset->attributes->pluck('attribute_value', 'attribute_name') : collect();
                $namaBarang = trim(($attrs->get('brand', '')) . ' ' . ($attrs->get('tipe', ''))) ?: 'Hardware Unit';
                $kesiapan   = $this->resolveStatusKesiapanDistribusi($aset);
                $dispKey    = $aset->disposisi ?? 'ditahan';
                $dispMeta   = $daftar[$dispKey] ?? ['label' => strtoupper($dispKey), 'color' => '#6b7280'];
                $pending    = $pendingMap->get($aset->id);

                return [
                    'id'                   => (int) $aset->id,
                    'no_aset'              => $aset->no_aset ?? '—',
                    'no_sap'               => $aset->no_sap ?? '—',
                    'rfid_code'            => $aset->rfid_code ?? '—',
                    'hostname'             => $aset->hostname ?? '—',
                    'nama_barang'          => $namaBarang,
                    'status_aset'          => strtolower(trim((string) $aset->status)),
                    'disposisi'            => $dispKey,
                    'disposisi_label'      => $dispMeta['label'],
                    'kesiapan_kode'        => $kesiapan['kode'],
                    'kesiapan_label'       => $kesiapan['label'],
                    'kesiapan_keterangan'  => $kesiapan['keterangan'],
                    'status_sebelum_rb'    => in_array($kesiapan['kode'], ['terjual', 'liquidated', 'nonaktif'], true)
                        ? strtoupper($this->resolveStatusSebelumDisposisi((int) $aset->id))
                        : null,
                    'has_pending_rollback' => $pending !== null,
                    'pending_rollback'     => $this->formatPendingRollback($pending),
                ];
            })->values();

            return response()->json(array_merge([
                'success'                => true,
                'stats'                  => $this->perluMeta($request) ? $this->hitungStatsStorage() : null,
                'total_pending_rollback' => $this->hitungPendingRollback(),
                'data'                   => $data,
                'current_page'           => $paginated->currentPage(),
                'last_page'              => $paginated->lastPage(),
                'total'                  => $paginated->total(),
            ], $this->izinFrontend()));
        } catch (\Throwable $e) {
            Log::error('[API PindahAset@storage] Error: ' . $e->getMessage());
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

    public function searchAsetBolehPindah(Request $request): JsonResponse
    {
        $q = trim((string) $request->get('q', ''));
        if (strlen($q) < 2) {
            return response()->json(['success' => true, 'data' => []]);
        }

        $hasHostname = Schema::hasColumn('aset', 'hostname');

        $asets = Aset::with(['attributes'])
            ->whereIn('status', Aset::STATUS_BOLEH_DITARIK)
            ->whereNotIn(DB::raw('LOWER(status)'), ['dijual', 'liquidated'])
            ->where(function ($sq) {
                $sq->whereNull('disposisi')
                    ->orWhereNotIn(DB::raw('LOWER(disposisi)'), ['dijual', 'liquidated']);
            })
            ->where(function ($query) use ($q, $hasHostname) {
                $query->where('rfid_code', 'like', "%{$q}%")
                    ->orWhere('no_aset', 'like', "%{$q}%")
                    ->orWhere('no_sap', 'like', "%{$q}%");

                if ($hasHostname) {
                    $query->orWhere('hostname', 'like', "%{$q}%");
                }

                $query->orWhereHas('attributes', function ($qa) use ($q) {
                    $qa->whereIn('attribute_name', ['serial_number', 'no_serial', 'serial_no', 'sn'])
                        ->where('attribute_value', 'like', "%{$q}%");
                });
            })
            ->limit(10)
            ->get();

        if ($asets->isEmpty()) {
            return response()->json(['success' => true, 'data' => []]);
        }

        $asetIds = $asets->pluck('id')->all();

        $tiketAktifIds = PindahAset::whereIn('aset_id', $asetIds)
            ->whereNotIn('status', ['selesai_acc', 'dibatalkan'])
            ->pluck('aset_id')
            ->flip()
            ->all();

        $mutasiMap = collect();
        if (Schema::hasTable('perpindahan_aset')) {
            $mutasiQuery = DB::table('perpindahan_aset')->whereIn('aset_id', $asetIds);
            if (Schema::hasColumn('perpindahan_aset', 'direset_at')) {
                $mutasiQuery->whereNull('direset_at');
            }
            $mutasiMap = $mutasiQuery->orderByDesc('id')->get()->unique('aset_id')->keyBy('aset_id');
        }

        $dokMap = collect();
        if (Schema::hasTable('dokumentasi_aset')) {
            $dokMap = DB::table('dokumentasi_aset')
                ->whereIn('aset_id', $asetIds)
                ->whereIn('jenis_dokumentasi', ['input_aset', 'perpindahan'])
                ->orderByDesc('id')
                ->get(['aset_id', 'kondisi', 'keterangan'])
                ->unique('aset_id')
                ->keyBy('aset_id');
        }

        $lokasiCache = Schema::hasTable('master_lokasi')
            ? DB::table('master_lokasi')->pluck('nama_lokasi', 'id')->all()
            : [];

        $items = $asets->map(function ($aset) use ($tiketAktifIds, $mutasiMap, $dokMap, $lokasiCache) {
            $attrs = $aset->attributes ? $aset->attributes->mapWithKeys(
                fn($a) => [strtolower(trim($a->attribute_name)) => $a->attribute_value]
            ) : collect();

            $brand      = $attrs->get('brand', '');
            $tipe       = $attrs->get('tipe', '');
            $namaBarang = trim($brand . ' ' . $tipe) ?: 'Hardware Unit';

            $mutasi     = $mutasiMap->get($aset->id);
            $pemakai    = $mutasi->nama_penerima ?? $attrs->get('nama_pengguna', '');
            $divisi     = $mutasi->departemen ?? $attrs->get('departemen', $attrs->get('divisi', ''));
            $departemen = $mutasi->sub_departemen ?? $attrs->get('sub_departemen', '');
            $rawLokasi  = $mutasi->lokasi_ruang ?? $attrs->get('lokasi_ruang', '');
            $lokasi     = is_numeric($rawLokasi) ? ($lokasiCache[$rawLokasi] ?? $rawLokasi) : $rawLokasi;

            $dok        = $dokMap->get($aset->id);
            $rawKondisi = $dok->kondisi ?? $attrs->get('kondisi');
            $catatan    = $dok->keterangan ?? $attrs->get('keterangan') ?? '—';
            $normKond   = $this->normalisasiKondisi($rawKondisi) ?? 'aman';
            $kesiapan   = $this->resolveStatusKesiapanDistribusi($aset);

            $adaTiketAktif = isset($tiketAktifIds[$aset->id]);

            return [
                'id'             => (int) $aset->id,
                'no_aset'        => $aset->no_aset,
                'rfid_code'      => $aset->rfid_code ?? '—',
                'no_sap'         => $aset->no_sap ?? '—',
                'hostname'       => $aset->hostname ?? '—',
                'serial_no'      => $attrs->get('serial_number', $attrs->get('no_serial', '—')),
                'nama_barang'    => $namaBarang,
                'pemakai'        => trim((string) $pemakai) ?: 'User Terdaftar',
                'divisi'         => trim((string) $divisi) ?: 'Operasional',
                'departemen'     => trim((string) $departemen),
                'lokasi'         => trim((string) $lokasi) ?: 'Belum Ditentukan',
                'kondisi_fisik'  => ($normKond === 'aman') ? 'Aman' : 'Dengan Catatan',
                'kondisi_kode'   => $normKond,
                'catatan_fisik'  => $catatan ?: '—',
                'status_aset'    => strtoupper(str_replace('_', ' ', (string) $aset->status)),
                'kesiapan_label' => $kesiapan['label'],
                'boleh_dipindah' => !$adaTiketAktif,
                'pesan_validasi' => $adaTiketAktif ? 'Unit ini sedang dalam proses pemindahan aktif yang belum tuntas.' : '',
            ];
        })->values();

        return response()->json(['success' => true, 'data' => $items]);
    }

    public function getAsetDetail(Request $request, $id = null): JsonResponse
    {
        try {
            $query = Aset::with(['attributes']);

            if ($id && is_numeric($id)) {
                $aset = $query->find($id);
            } elseif ($request->filled('keyword')) {
                $kw          = trim((string) $request->keyword);
                $hasHostname = Schema::hasColumn('aset', 'hostname');

                $aset = $query->where(function ($q) use ($kw, $hasHostname) {
                    $q->where('no_aset', $kw)
                        ->orWhere('no_sap', $kw)
                        ->orWhere('rfid_code', $kw);

                    if ($hasHostname) {
                        $q->orWhere('hostname', $kw);
                    }

                    $q->orWhereHas('attributes', function ($qa) use ($kw) {
                        $qa->whereIn('attribute_name', ['serial_number', 'no_serial', 'serial_no', 'sn'])
                            ->where('attribute_value', $kw);
                    });
                })->first();
            } else {
                return response()->json(['success' => false, 'message' => 'Parameter pencarian tidak valid.'], 400);
            }

            if (!$aset) {
                return response()->json(['success' => false, 'message' => 'Data unit tidak ditemukan.'], 404);
            }

            $cek          = $this->asetBolehDitarik($aset);
            $holder       = $this->resolveHolderData($aset);
            $kondisiFisik = $this->ambilKondisiFisikDinamis($aset);
            $kesiapan     = $this->resolveStatusKesiapanDistribusi($aset);

            $dokAwal = Schema::hasTable('dokumentasi_aset')
                ? DB::table('dokumentasi_aset')
                    ->where('aset_id', $aset->id)
                    ->where('jenis_dokumentasi', 'input_aset')
                    ->latest('id')
                    ->first()
                : null;

            $kondisiAwalNorm  = $dokAwal ? ($this->normalisasiKondisi($dokAwal->kondisi) ?? 'aman') : 'aman';
            $kondisiAwalLabel = ($kondisiAwalNorm === 'aman') ? 'Aman' : 'Dengan Catatan';
            $catatanAwal      = $dokAwal?->keterangan ?: 'Tidak ada catatan saat registrasi.';

            $fotoUtama = null;
            if (Schema::hasTable('dokumentasi_aset')) {
                $dokRaw = DB::table('dokumentasi_aset')
                    ->where('aset_id', $aset->id)
                    ->whereNotNull('url_foto')
                    ->latest('id')
                    ->value('url_foto');

                if ($dokRaw) {
                    $decoded   = json_decode($dokRaw, true);
                    $fotoPath  = (is_array($decoded) && !empty($decoded)) ? $decoded[0] : trim($dokRaw, "[]\"' ");
                    $fotoUtama = str_starts_with($fotoPath, 'http') ? $fotoPath : asset('storage/' . ltrim($fotoPath, '/'));
                }
            }

            $garansi = $aset->nomor_garansi ?? null;
            if (empty($garansi) || $garansi === '—' || $garansi === '-') {
                $garansi = '—';
                if (Schema::hasTable('asset_attributes')) {
                    $garansi = DB::table('asset_attributes')
                        ->where('aset_id', $aset->id)
                        ->where(function ($q) {
                            $q->whereRaw('LOWER(TRIM(attribute_name)) = ?', ['nomor_garansi'])
                                ->orWhereRaw('LOWER(TRIM(attribute_name)) = ?', ['garansi']);
                        })
                        ->value('attribute_value') ?? '—';
                }
            }

            $attrs = $aset->attributes ? $aset->attributes->mapWithKeys(
                fn($a) => [strtolower(trim($a->attribute_name)) => $a->attribute_value]
            ) : collect();

            $namaBarang  = trim(($attrs->get('brand', '')) . ' ' . ($attrs->get('tipe', ''))) ?: ($aset->no_aset ?? 'Unit Aset');
            $spesifikasi = [];
            if ($aset->attributes) {
                foreach ($aset->attributes as $att) {
                    $k = strtolower(trim($att->attribute_name));
                    $v = trim((string) ($att->attribute_value ?? ''));
                    if ($v !== '' && $v !== '-' && !in_array($k, ['catatan_supervisor', 'url_foto', 'kondisi'], true)) {
                        $spesifikasi[$this->mapSpekLabel($k)] = $v;
                    }
                }
            }

            return response()->json([
                'success'             => true,
                'boleh_dipindah'      => $cek['boleh'],
                'pesan_validasi'      => $cek['pesan'],
                'id'                  => (int) $aset->id,
                'no_aset'             => $aset->no_aset ?? '—',
                'no_sap'              => $aset->no_sap ?? '—',
                'rfid_code'           => $aset->rfid_code ?? $aset->no_aset ?? '—',
                'hostname'            => $aset->hostname ?? '—',
                'status'              => str_replace('_', ' ', (string) ($aset->status ?? 'terdistribusi')),
                'disposisi'           => $aset->disposisi ?? 'ditahan',
                'is_siap_distribusi'  => (bool) $aset->is_siap_distribusi,
                'kesiapan_distribusi' => $kesiapan,
                'kondisi_fisik'       => $kondisiFisik['label'],
                'kondisi_kode'        => $kondisiFisik['normalized'],
                'catatan_fisik'       => $kondisiFisik['catatan'],
                'kondisi_registrasi'  => $kondisiAwalLabel,
                'catatan_registrasi'  => $catatanAwal,
                'nama_barang'         => $namaBarang,
                'foto_utama'          => $fotoUtama,
                'serial_no'           => $attrs->get('serial_number', $attrs->get('no_serial', '—')),
                'garansi'             => $garansi ?: '—',
                'spesifikasi'         => $spesifikasi,
                'pemakai'             => $holder['pemakai'],
                'divisi'              => $holder['divisi'],
                'departemen'          => $holder['departemen'],
                'lokasi'              => $holder['lokasi'],
            ]);
        } catch (\Throwable $e) {
            Log::error('[API PindahAset@getAsetDetail] Error: ' . $e->getMessage());
            return response()->json(['success' => false, 'message' => 'Server Error: ' . $e->getMessage()], 500);
        }
    }

    /**
     * Catat penarikan ke Storage TS (dibuka untuk officer, supervisor, admin).
     */
    public function catatPenarikan(Request $request): JsonResponse
    {
        if ($deny = $this->cekHakOperasional()) {
            return $deny;
        }

        $request->validate([
            'aset_id'             => 'required|exists:aset,id',
            'konfirmasi_no_aset'  => 'required|string',
            'alasan_pemindahan'   => 'required|string',
            'kondisi_akhir'       => 'required|in:aman,dengan_catatan',
            'keterangan_lapangan' => 'required_if:kondisi_akhir,dengan_catatan|nullable|string|max:1000',
            'site'                => 'required|in:factory,graha',
            'foto_bukti'          => 'nullable|array|max:5',
            'foto_bukti.*'        => 'image|max:20480',
        ], [
            'konfirmasi_no_aset.required'     => 'Konfirmasi nomor aset wajib dilakukan sebelum menyimpan.',
            'site.required'                   => 'Pilih Site (Factory / Graha) terlebih dahulu.',
            'kondisi_akhir.required'          => 'Pilih kondisi fisik unit.',
            'kondisi_akhir.in'                => 'Status kondisi fisik tidak valid (hanya Aman / Dengan Catatan).',
            'keterangan_lapangan.required_if' => 'Catatan fisik wajib diisi jika kondisi "Dengan Catatan".',
            'foto_bukti.max'                  => 'Foto bukti maksimal 5 file.',
            'foto_bukti.*.image'              => 'Setiap file bukti harus berupa gambar.',
            'foto_bukti.*.max'                => 'Ukuran tiap foto maksimal 20MB.',
        ]);

        return DB::transaction(function () use ($request) {
            $aset = Aset::where('id', $request->aset_id)->lockForUpdate()->firstOrFail();

            if (!$this->nomorAsetKonfirmasiValid($aset, $request)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Nomor aset konfirmasi tidak sesuai. Tindakan dibatalkan.',
                ], 422);
            }

            $cek = $this->asetBolehDitarik($aset);
            if (!$cek['boleh']) {
                return response()->json(['success' => false, 'message' => $cek['pesan']], 422);
            }

            $holderSebelum = $this->resolveHolderData($aset);
            $statusSebelum = $aset->status;
            $disposisiLama = $aset->disposisi;
            $noPindah      = 'RET-' . date('YmdHis') . '-' . strtoupper(substr(uniqid(), -4));
            $kondisiInput  = $request->kondisi_akhir;
            $proses        = $this->labelProses($request->site);

            $aset->update([
                'status'             => 'ready',
                'disposisi'          => Aset::DISPOSISI_DITAHAN,
                'is_siap_distribusi' => 0,
            ]);

            $pindah = PindahAset::create([
                'no_pindah'             => $noPindah,
                'aset_id'               => $aset->id,
                'supervisor_id'         => Auth::id(),
                'status'                => 'selesai_acc',
                'status_sebelum'        => $statusSebelum,
                'alasan_pemindahan'     => $request->alasan_pemindahan,
                'lokasi_penyimpanan_ts' => 'Storage TS',
                'keterangan_lapangan'   => $request->keterangan_lapangan,
                'confirmed_at'          => now(),
                'completed_at'          => now(),
            ]);

            $pindah->forceFill(['site' => $request->site])->save();

            DB::table('asset_attributes')->updateOrInsert(
                ['aset_id' => $aset->id, 'attribute_name' => 'kondisi'],
                ['attribute_value' => $kondisiInput, 'updated_at' => now()]
            );

            if ($request->filled('keterangan_lapangan')) {
                DB::table('asset_attributes')->updateOrInsert(
                    ['aset_id' => $aset->id, 'attribute_name' => 'keterangan'],
                    ['attribute_value' => trim((string) $request->keterangan_lapangan), 'updated_at' => now()]
                );
            }

            if (Schema::hasTable('perpindahan_aset') && Schema::hasColumn('perpindahan_aset', 'direset_at')) {
                DB::table('perpindahan_aset')
                    ->where('aset_id', $aset->id)
                    ->whereNull('direset_at')
                    ->update([
                        'direset_at'       => now(),
                        'direset_oleh'     => Auth::id(),
                        'keterangan_reset' => "Unit ditarik kembali ke Storage TS via tiket {$noPindah}",
                    ]);
            }

            DB::table('asset_attributes')
                ->where('aset_id', $aset->id)
                ->whereIn('attribute_name', ['nama_pengguna', 'departemen', 'sub_departemen', 'ruangan'])
                ->delete();

            $fotoFiles = (array) $request->file('foto_bukti', []);
            if (!empty($fotoFiles)) {
                foreach ($fotoFiles as $fileFoto) {
                    $pathFoto = $fileFoto->store('pindah_aset/retur', 'public');
                    $this->simpanDokumentasi($aset->id, $pindah->id, $kondisiInput, $pathFoto, $request->keterangan_lapangan);
                }
            } else {
                $this->simpanDokumentasi($aset->id, $pindah->id, $kondisiInput, null, $request->keterangan_lapangan ?: 'Serah terima unit di Storage TS');
            }

            $labelKondisi = ($kondisiInput === 'aman') ? 'Aman' : 'Dengan Catatan';
            $this->catatLog($pindah->id, 'penarikan_disimpan', "{$proses} dicatat (" . strtoupper($request->site) . "). Kondisi: {$labelKondisi}, Kesiapan Distribusi: Ditahan (Belum Siap), Alasan: {$request->alasan_pemindahan}");

            AsetDisposisi::create([
                'aset_id'           => $aset->id,
                'pindah_aset_id'    => $pindah->id,
                'disposisi_sebelum' => $disposisiLama,
                'disposisi_sesudah' => Aset::DISPOSISI_DITAHAN,
                'actor_id'          => Auth::id(),
                'actor_nama'        => $this->namaActor(),
                'catatan'           => "{$proses} unit ke Storage TS berhasil (Kesiapan Distribusi: Ditahan).",
            ]);

            $this->rekamActivityLog(
                'created',
                "{$proses} unit #{$aset->no_aset} (SAP: {$aset->no_sap}) ke Storage TS dari {$holderSebelum['pemakai']} ({$holderSebelum['divisi']})",
                $pindah->id,
                [
                    'old' => [
                        'status'    => $statusSebelum,
                        'disposisi' => $disposisiLama ?? '—',
                        'pemegang'  => $holderSebelum['pemakai'],
                        'divisi'    => $holderSebelum['divisi'],
                        'lokasi'    => $holderSebelum['lokasi'],
                    ],
                    'attributes' => [
                        'no_pindah'           => $noPindah,
                        'no_aset'             => $aset->no_aset,
                        'no_sap'              => $aset->no_sap,
                        'site'                => strtoupper($request->site),
                        'status'              => 'ready',
                        'disposisi'           => 'ditahan (Di Storage TS)',
                        'kesiapan_distribusi' => 'Belum Siap (Ditahan di Storage TS)',
                        'kondisi'             => $labelKondisi,
                        'alasan'              => $request->alasan_pemindahan,
                        'keterangan'          => $request->keterangan_lapangan ?? '—',
                    ],
                ]
            );

            return response()->json([
                'success' => true,
                'message' => "{$proses} unit {$aset->no_aset} ke Storage TS berhasil disimpan.",
            ]);
        });
    }

    /**
     * Tindak lanjut di mobile:
     * - Terbuka untuk officer, supervisor, dan admin.
     * - Memakai double confirmation (tanpa ketik manual nomor aset).
     * - Jika dilakukan oleh officer, mengirim notifikasi ke supervisor & admin.
     */
    public function tindakLanjut(Request $request, int $asetId): JsonResponse
    {
        if ($deny = $this->cekHakOperasional()) {
            return $deny;
        }

        $request->validate([
            'disposisi'          => 'required|in:siap_distribusi,dijual,liquidated',
            'konfirmasi_no_aset' => 'nullable|string',
            'double_confirm'     => 'nullable|boolean',
        ]);

        return DB::transaction(function () use ($request, $asetId) {
            $aset = Aset::where('id', $asetId)->lockForUpdate()->firstOrFail();

            if (!$this->konfirmasiMobileTindakLanjutValid($aset, $request)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Konfirmasi ganda belum lengkap. Tindakan dibatalkan.',
                ], 422);
            }

            $tiketTerakhir = PindahAset::where('aset_id', $aset->id)
                ->where('status', 'selesai_acc')
                ->latest('id')
                ->first();

            $statusStorageValid = ['ready', 'nonaktif'];
            $isDiStorage = in_array(strtolower(trim((string) $aset->status)), $statusStorageValid, true)
                || strtolower(trim((string) ($aset->disposisi ?? ''))) === Aset::DISPOSISI_DITAHAN
                || $tiketTerakhir !== null;

            if (!$isDiStorage) {
                return response()->json([
                    'success' => false,
                    'message' => "Unit belum ditarik ke Storage TS (Status saat ini: {$aset->status}). Silakan lakukan Catat Pemindahan / Pengembalian terlebih dahulu.",
                ], 422);
            }

            $disposisiFinal = [Aset::DISPOSISI_DIJUAL, Aset::DISPOSISI_LIQUIDATED];
            if (in_array($aset->disposisi, $disposisiFinal, true) || in_array(strtolower((string) $aset->status), ['dijual', 'liquidated'], true)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Status unit ini sudah final (Terjual/Liquidated) dan tidak dapat diubah lagi.',
                ], 422);
            }

            $statusLama    = $aset->status;
            $disposisiLama = $aset->disposisi ?? 'ditahan';
            $disposisiBaru = $request->disposisi;
            $isSiapBaru    = ($disposisiBaru === Aset::DISPOSISI_SIAP_DISTRIBUSI) ? 1 : 0;

            $statusAlurAset = match ($disposisiBaru) {
                Aset::DISPOSISI_SIAP_DISTRIBUSI => 'ready',
                Aset::DISPOSISI_DIJUAL          => 'dijual',
                Aset::DISPOSISI_LIQUIDATED      => 'liquidated',
                default                         => 'ready',
            };

            $aset->update([
                'status'             => $statusAlurAset,
                'disposisi'          => $disposisiBaru,
                'is_siap_distribusi' => $isSiapBaru,
            ]);

            $labelTarget = match ($disposisiBaru) {
                Aset::DISPOSISI_SIAP_DISTRIBUSI => 'Aktif (Siap Distribusi)',
                Aset::DISPOSISI_DIJUAL          => 'Terjual',
                Aset::DISPOSISI_LIQUIDATED      => 'Liquidated',
                default                         => $disposisiBaru,
            };

            $labelKesiapan = $isSiapBaru ? 'Siap Distribusi (Aktif)' : "Tidak Siap ({$labelTarget})";

            $statusSebelumRekam = ($tiketTerakhir && !empty($tiketTerakhir->status_sebelum))
                ? strtolower(trim((string) $tiketTerakhir->status_sebelum))
                : $statusLama;

            AsetDisposisi::create([
                'aset_id'           => $aset->id,
                'pindah_aset_id'    => $tiketTerakhir?->id,
                'disposisi_sebelum' => $statusSebelumRekam,
                'disposisi_sesudah' => $disposisiBaru,
                'actor_id'          => Auth::id(),
                'actor_nama'        => $this->namaActor(),
                'catatan'           => "Status unit ditandai {$labelTarget} — Kesiapan Distribusi: {$labelKesiapan}.",
                'tanggal_jual'      => ($disposisiBaru === Aset::DISPOSISI_DIJUAL) ? now()->toDateString() : null,
                'jenis_pelepasan'   => ($disposisiBaru === Aset::DISPOSISI_LIQUIDATED) ? 'dibuang_scrap' : null,
            ]);

            if ($tiketTerakhir) {
                $this->catatLog(
                    $tiketTerakhir->id,
                    'tindak_lanjut_' . $disposisiBaru,
                    "Status unit diubah: {$disposisiLama} → {$disposisiBaru} ({$labelTarget}) | Kesiapan: {$labelKesiapan}."
                );
            }

            $this->rekamActivityLog(
                'updated',
                "Tindak lanjut unit #{$aset->no_aset} (SAP: {$aset->no_sap}) diubah menjadi {$labelTarget}",
                $tiketTerakhir?->id ?? $aset->id,
                [
                    'old' => [
                        'status'    => $statusLama,
                        'disposisi' => $disposisiLama,
                    ],
                    'attributes' => [
                        'no_aset'             => $aset->no_aset,
                        'no_sap'              => $aset->no_sap,
                        'status'              => $statusAlurAset,
                        'disposisi'           => $disposisiBaru,
                        'kesiapan_distribusi' => $labelKesiapan,
                        'label'               => $labelTarget,
                    ],
                ],
                $tiketTerakhir ? 'App\\Models\\PindahAset' : 'App\\Models\\Aset'
            );

            $this->kirimNotifikasiTindakLanjutOfficer($aset, $labelTarget, $labelKesiapan);

            return response()->json([
                'success' => true,
                'message' => "Unit berhasil ditandai sebagai: {$labelTarget}.",
            ]);
        });
    }

    public function batalkanDisposisiFinal(Request $request, int $asetId): JsonResponse
    {
        if ($deny = $this->cekHakOperasional()) {
            return $deny;
        }

        $request->validate([
            'alasan_batal'       => 'required|string|max:500',
            'konfirmasi_no_aset' => 'required|string',
        ], [
            'alasan_batal.required'       => 'Alasan pembatalan (rollback) wajib diisi.',
            'konfirmasi_no_aset.required' => 'Nomor aset konfirmasi wajib diketik.',
        ]);

        return DB::transaction(function () use ($request, $asetId) {
            $aset = Aset::where('id', $asetId)->lockForUpdate()->firstOrFail();

            if (!$this->nomorAsetKonfirmasiValid($aset, $request)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Nomor aset yang diketik tidak sesuai. Tindakan dibatalkan.',
                ], 422);
            }

            $statusLama    = strtolower((string) $aset->status);
            $disposisiLama = strtolower((string) $aset->disposisi);

            if (!in_array($statusLama, ['dijual', 'liquidated'], true)
                && !in_array($disposisiLama, [Aset::DISPOSISI_DIJUAL, Aset::DISPOSISI_LIQUIDATED, Aset::DISPOSISI_NONAKTIF], true)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Unit tidak berstatus final (Terjual / Liquidated). Tindakan dibatalkan.',
                ], 422);
            }

            if ($this->punyaKolomApproval()) {
                $sudahPending = DB::table('aset_disposisi')
                    ->where('aset_id', $aset->id)
                    ->where('status_approval', 'pending')
                    ->exists();
                if ($sudahPending) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Unit ini sudah memiliki permohonan rollback yang sedang menunggu persetujuan Supervisor/Admin.',
                    ], 422);
                }
            }

            $targetStatus    = $this->resolveStatusSebelumDisposisi((int) $aset->id);
            $tiket           = PindahAset::where('aset_id', $aset->id)->where('status', 'selesai_acc')->latest('id')->first();
            $labelStatusLama = ($statusLama === 'liquidated' || $disposisiLama === 'liquidated') ? 'Liquidated' : 'Terjual';
            $alasanBatal     = trim((string) $request->alasan_batal);
            $user            = Auth::user();
            $userRole        = $this->roleUser();
            $namaPelaku      = $user->nama ?? $user->name ?? 'System';
            $actorWithRole   = "{$namaPelaku} ({$userRole})";

            if ($userRole === 'officer') {
                $insertData = [
                    'aset_id'           => $aset->id,
                    'pindah_aset_id'    => $tiket?->id,
                    'disposisi_sebelum' => $statusLama,
                    'disposisi_sesudah' => $disposisiLama ?: $statusLama,
                    'actor_id'          => $user->id,
                    'actor_nama'        => $actorWithRole,
                    'alasan'            => $alasanBatal,
                    'catatan'           => "Pengajuan Rollback dari {$labelStatusLama} kembali ke status sebelumnya (" . strtoupper($targetStatus) . ") oleh Officer.",
                    'created_at'        => now(),
                    'updated_at'        => now(),
                ];
                if ($this->punyaKolomApproval()) {
                    $insertData['status_approval'] = 'pending';
                    $insertData['requested_by']    = $user->id;
                    $insertData['target_status']   = $targetStatus;
                }
                DB::table('aset_disposisi')->insert($insertData);

                if ($tiket) {
                    $this->catatLog(
                        $tiket->id,
                        'request_rollback_disposisi',
                        "Officer {$namaPelaku} mengajukan permohonan rollback status {$labelStatusLama} kembali ke " . strtoupper($targetStatus) . ". Alasan: {$alasanBatal}"
                    );
                }

                $this->rekamActivityLog(
                    'created',
                    "Pengajuan permohonan rollback unit #{$aset->no_aset} dari {$labelStatusLama} ke " . strtoupper($targetStatus) . " oleh Officer {$namaPelaku}",
                    $tiket?->id ?? $aset->id,
                    [
                        'attributes' => [
                            'no_aset'         => $aset->no_aset,
                            'status_saat_ini' => strtoupper($statusLama),
                            'target_status'   => strtoupper($targetStatus),
                            'pemohon'         => $namaPelaku,
                            'alasan'          => $alasanBatal,
                            'status_approval' => 'PENDING',
                        ],
                    ],
                    $tiket ? 'App\\Models\\PindahAset' : 'App\\Models\\Aset'
                );

                $supervisors = User::whereIn('role', ['supervisor', 'admin'])->whereNotNull('no_telepon')->get();
                foreach ($supervisors as $sv) {
                    $this->kirimWa(
                        $sv->no_telepon,
                        "⏳ *PERMOHONAN ROLLBACK ASET MASUK* ⏳\n\n" .
                        "Halo *{$sv->nama}*,\n" .
                        "Officer *{$namaPelaku}* mengajukan rollback aset:\n" .
                        "📦 No Accounting: *#{$aset->no_aset}*\n" .
                        "🏷️ No SAP: *{$aset->no_sap}*\n" .
                        "🔒 Status Saat Ini: *{$labelStatusLama}*\n" .
                        "🔄 Status Tujuan: *" . strtoupper($targetStatus) . "*\n" .
                        "💬 Alasan: _{$alasanBatal}_\n\n" .
                        "Mohon review di menu *Pindah Aset / Inventory* untuk menyetujui atau menolak."
                    );
                }

                return response()->json([
                    'success' => true,
                    'pending' => true,
                    'message' => "Pengajuan rollback unit #{$aset->no_aset} ke " . strtoupper($targetStatus) . " berhasil dikirim dan menunggu persetujuan Supervisor/Admin.",
                ]);
            }

            $mapped          = $this->mapDisposisiDariStatus($targetStatus);
            $targetDisposisi = $mapped['disposisi'];
            $isSiap          = $mapped['is_siap'];

            $aset->update([
                'status'             => $targetStatus,
                'disposisi'          => $targetDisposisi,
                'is_siap_distribusi' => $isSiap,
            ]);

            $pemegangDipulihkan = $this->pulihkanPemegangJikaTerdistribusi($aset, $targetStatus);

            if ($tiket && $targetStatus === 'terdistribusi') {
                DB::table('pindah_aset')->where('id', $tiket->id)->update([
                    'catatan_supervisor' => "[DIBATALKAN VIA ROLLBACK] {$alasanBatal}",
                    'updated_at'         => now(),
                ]);
            }

            $insertDirect = [
                'aset_id'           => $aset->id,
                'pindah_aset_id'    => $tiket?->id,
                'disposisi_sebelum' => $statusLama,
                'disposisi_sesudah' => $targetDisposisi,
                'actor_id'          => $user->id,
                'actor_nama'        => $actorWithRole,
                'alasan'            => $alasanBatal,
                'catatan'           => "Rollback langsung kembali ke status sebelumnya ({$targetStatus}) oleh {$actorWithRole}.",
                'created_at'        => now(),
                'updated_at'        => now(),
            ];
            if ($this->punyaKolomApproval()) {
                $insertDirect['status_approval'] = 'approved';
                $insertDirect['requested_by']    = $user->id;
                $insertDirect['target_status']   = $targetStatus;
            }
            DB::table('aset_disposisi')->insert($insertDirect);

            if ($tiket) {
                $this->catatLog(
                    $tiket->id,
                    'rollback_disposisi_direct',
                    "Pembatalan status {$labelStatusLama} (Direct Rollback). Unit dikembalikan persis ke status sebelumnya: " . strtoupper($targetStatus) . ($pemegangDipulihkan !== '—' ? " (Pemegang: {$pemegangDipulihkan})" : '') . " oleh {$actorWithRole}. Alasan: {$alasanBatal}"
                );
            }

            $this->rekamActivityLog(
                'updated',
                "Rollback langsung status unit #{$aset->no_aset} dari {$labelStatusLama} kembali ke " . strtoupper($targetStatus),
                $tiket?->id ?? $aset->id,
                [
                    'old' => [
                        'status'    => strtoupper($statusLama),
                        'disposisi' => strtoupper($disposisiLama ?: '—'),
                    ],
                    'attributes' => [
                        'status'              => strtoupper($targetStatus),
                        'disposisi'           => strtoupper($targetDisposisi),
                        'pemegang_dipulihkan' => $pemegangDipulihkan,
                        'alasan'              => $alasanBatal,
                        'eksekutor'           => $namaPelaku,
                    ],
                ],
                $tiket ? 'App\\Models\\PindahAset' : 'App\\Models\\Aset'
            );

            return response()->json([
                'success' => true,
                'pending' => false,
                'message' => "Status unit #{$aset->no_aset} berhasil di-rollback murni kembali ke " . strtoupper($targetStatus) . ".",
            ]);
        });
    }

    public function approveRollback(Request $request, int $asetId): JsonResponse
    {
        if ($deny = $this->cekHakSupervisorAdmin()) {
            return $deny;
        }

        $request->validate([
            'keputusan' => 'required|in:setuju,tolak',
            'catatan'   => 'nullable|string|max:500',
        ]);

        if (!$this->punyaKolomApproval()) {
            return response()->json([
                'success' => false,
                'message' => 'Fitur persetujuan rollback belum tersedia di database.',
            ], 422);
        }

        return DB::transaction(function () use ($request, $asetId) {
            $aset = Aset::where('id', $asetId)->lockForUpdate()->firstOrFail();

            $pendingRequest = DB::table('aset_disposisi')
                ->where('aset_id', $asetId)
                ->where('status_approval', 'pending')
                ->latest('id')
                ->first();

            if (!$pendingRequest) {
                return response()->json([
                    'success' => false,
                    'message' => 'Tidak ada pengajuan rollback yang berstatus pending untuk unit ini.',
                ], 422);
            }

            $namaAdmin       = Auth::user()->nama ?? Auth::user()->name ?? 'Admin';
            $labelStatusLama = strtoupper((string) $aset->status);
            $pemohon         = User::find($pendingRequest->requested_by);
            $tiket           = PindahAset::where('aset_id', $aset->id)->where('status', 'selesai_acc')->latest('id')->first();
            $catatanLama     = (string) ($pendingRequest->catatan ?? '');

            if ($request->keputusan === 'setuju') {
                $targetStatus    = strtolower(trim((string) (($pendingRequest->target_status ?? null) ?: 'ready')));
                $mapped          = $this->mapDisposisiDariStatus($targetStatus);
                $targetDisposisi = $mapped['disposisi'];
                $isSiap          = $mapped['is_siap'];

                $aset->update([
                    'status'             => $targetStatus,
                    'disposisi'          => $targetDisposisi,
                    'is_siap_distribusi' => $isSiap,
                ]);

                $pemegangDipulihkan = $this->pulihkanPemegangJikaTerdistribusi($aset, $targetStatus);

                if ($tiket && $targetStatus === 'terdistribusi') {
                    DB::table('pindah_aset')->where('id', $tiket->id)->update([
                        'catatan_supervisor' => "[DIBATALKAN VIA ROLLBACK] Disetujui oleh {$namaAdmin}",
                        'updated_at'         => now(),
                    ]);
                }

                DB::table('aset_disposisi')->where('id', $pendingRequest->id)->update([
                    'status_approval'   => 'approved',
                    'disposisi_sesudah' => $targetDisposisi,
                    'catatan'           => trim($catatanLama . " | Disetujui oleh {$namaAdmin}"),
                    'updated_at'        => now(),
                ]);

                if ($tiket) {
                    $this->catatLog(
                        $tiket->id,
                        'rollback_approved',
                        "Supervisor/Admin {$namaAdmin} MENYETUJUI pengajuan rollback unit #{$aset->no_aset} kembali ke " . strtoupper($targetStatus) . ($pemegangDipulihkan !== '—' ? " (Pemegang: {$pemegangDipulihkan})" : '') . "."
                    );
                }

                $this->rekamActivityLog(
                    'updated',
                    "Supervisor/Admin {$namaAdmin} menyetujui rollback unit #{$aset->no_aset} kembali ke " . strtoupper($targetStatus),
                    $tiket?->id ?? $aset->id,
                    [
                        'old'        => ['status' => $labelStatusLama],
                        'attributes' => [
                            'status'              => strtoupper($targetStatus),
                            'pemegang_dipulihkan' => $pemegangDipulihkan,
                            'approved_by'         => $namaAdmin,
                        ],
                    ],
                    $tiket ? 'App\\Models\\PindahAset' : 'App\\Models\\Aset'
                );

                if ($pemohon && $pemohon->no_telepon) {
                    $this->kirimWa(
                        $pemohon->no_telepon,
                        "✅ *PENGAJUAN ROLLBACK DISETUJUI* ✅\n\n" .
                        "Halo *{$pemohon->nama}*,\n" .
                        "Pengajuan rollback aset (#{$aset->no_aset}) telah *DISETUJUI* oleh *{$namaAdmin}*.\n" .
                        "Status unit kini dikembalikan ke: *" . strtoupper($targetStatus) . "*."
                    );
                }

                return response()->json([
                    'success' => true,
                    'message' => 'Pengajuan rollback disetujui. Unit dipulihkan kembali ke ' . strtoupper($targetStatus) . '.',
                ]);
            }

            $catatanTolak = (string) ($request->catatan ?: 'Ditolak');

            DB::table('aset_disposisi')->where('id', $pendingRequest->id)->update([
                'status_approval' => 'rejected',
                'catatan'         => trim($catatanLama . " | Ditolak oleh {$namaAdmin}: {$catatanTolak}"),
                'updated_at'      => now(),
            ]);

            if ($tiket) {
                $this->catatLog(
                    $tiket->id,
                    'rollback_rejected',
                    "Supervisor/Admin {$namaAdmin} MENOLAK pengajuan rollback unit #{$aset->no_aset}. Catatan: {$catatanTolak}"
                );
            }

            $this->rekamActivityLog(
                'updated',
                "Supervisor/Admin {$namaAdmin} MENOLAK pengajuan rollback unit #{$aset->no_aset}",
                $tiket?->id ?? $aset->id,
                [
                    'old'        => ['status' => $labelStatusLama],
                    'attributes' => ['status_approval' => 'REJECTED', 'rejected_by' => $namaAdmin],
                ],
                $tiket ? 'App\\Models\\PindahAset' : 'App\\Models\\Aset'
            );

            if ($pemohon && $pemohon->no_telepon) {
                $this->kirimWa(
                    $pemohon->no_telepon,
                    "❌ *PENGAJUAN ROLLBACK DITOLAK* ❌\n\n" .
                    "Halo *{$pemohon->nama}*,\n" .
                    "Pengajuan rollback aset (#{$aset->no_aset}) *DITOLAK* oleh *{$namaAdmin}*.\n" .
                    "💬 Catatan: \"{$catatanTolak}\"."
                );
            }

            return response()->json([
                'success' => true,
                'message' => 'Pengajuan rollback ditolak.',
            ]);
        });
    }

    public function batalkanTiket(Request $request, int $id): JsonResponse
    {
        if ($deny = $this->cekHakSupervisorAdmin()) {
            return $deny;
        }

        $request->validate([
            'alasan'             => 'nullable|string|max:500',
            'konfirmasi_no_aset' => 'required|string',
        ]);

        return DB::transaction(function () use ($request, $id) {
            $pindah = PindahAset::where('id', $id)->lockForUpdate()->firstOrFail();

            $sudahBatal = DB::table('assignment_revision_logs')
                ->where('assignment_id', $pindah->id)
                ->where('action_type', 'tiket_dibatalkan')
                ->exists();

            if ($sudahBatal) {
                return response()->json(['success' => false, 'message' => 'Tiket ini sudah dibatalkan sebelumnya.'], 422);
            }

            $aset        = Aset::where('id', $pindah->aset_id)->lockForUpdate()->first();
            $alasanBatal = trim((string) $request->alasan) ?: 'Dibatalkan melalui dialog konfirmasi ganda (verifikasi nomor aset).';

            if ($aset && !$this->nomorAsetKonfirmasiValid($aset, $request)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Nomor aset yang diketik tidak sesuai. Tindakan dibatalkan.',
                ], 422);
            }

            $statusLamaTiket    = $pindah->status;
            $statusLamaAset     = $aset?->status;
            $dispLamaAset       = $aset?->disposisi;
            $pemegangDipulihkan = '—';
            $statusKembali      = 'terdistribusi';
            $dispBaruAset       = Aset::DISPOSISI_SIAP_DISTRIBUSI;

            if ($aset) {
                if (in_array($aset->disposisi, [Aset::DISPOSISI_DIJUAL, Aset::DISPOSISI_LIQUIDATED], true)
                    || in_array(strtolower((string) $aset->status), ['dijual', 'liquidated'], true)) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Tiket tidak dapat dibatalkan karena unit sudah berstatus final (Dijual/Liquidated).',
                    ], 422);
                }

                $statusKembali = strtolower(trim((string) ($pindah->status_sebelum ?: 'terdistribusi')));
                $mapped        = $this->mapDisposisiDariStatus($statusKembali);
                $dispBaruAset  = $mapped['disposisi'];

                $aset->update([
                    'status'             => $statusKembali,
                    'disposisi'          => $mapped['disposisi'],
                    'is_siap_distribusi' => $mapped['is_siap'],
                ]);

                $pemegangDipulihkan = $this->pulihkanPemegangJikaTerdistribusi($aset, $statusKembali);

                AsetDisposisi::create([
                    'aset_id'           => $aset->id,
                    'pindah_aset_id'    => $pindah->id,
                    'disposisi_sebelum' => $dispLamaAset,
                    'disposisi_sesudah' => $mapped['disposisi'],
                    'actor_id'          => Auth::id(),
                    'actor_nama'        => $this->namaActor(),
                    'alasan'            => $alasanBatal,
                    'catatan'           => "Penarikan dibatalkan, unit dikembalikan ke status {$statusKembali}.",
                ]);
            }

            DB::table('pindah_aset')->where('id', $pindah->id)->update([
                'catatan_supervisor' => "[DIBATALKAN] {$alasanBatal}",
                'updated_at'         => now(),
            ]);

            $this->catatLog($pindah->id, 'tiket_dibatalkan', "Tiket dibatalkan. Unit kembali ke status: {$statusKembali} beserta data pemegang terakhir. Alasan: {$alasanBatal}");

            $this->rekamActivityLog(
                'updated',
                "Pembatalan tiket {$pindah->no_pindah} unit #" . ($aset?->no_aset ?? $pindah->aset_id) . " — Unit dan data pemegang dikembalikan ke lapangan",
                $pindah->id,
                [
                    'old' => [
                        'status_tiket'   => $statusLamaTiket,
                        'status_aset'    => $statusLamaAset ?? '—',
                        'disposisi_aset' => $dispLamaAset ?? '—',
                    ],
                    'attributes' => [
                        'no_pindah'           => $pindah->no_pindah,
                        'no_aset'             => $aset?->no_aset ?? '—',
                        'status_tiket'        => $statusLamaTiket . ' (dibatalkan)',
                        'status_aset'         => $statusKembali,
                        'disposisi_aset'      => $dispBaruAset,
                        'pemegang_dipulihkan' => $pemegangDipulihkan,
                        'alasan_batal'        => $alasanBatal,
                    ],
                ]
            );

            return response()->json([
                'success' => true,
                'message' => 'Tiket berhasil dibatalkan dan status unit beserta data pemegang dikembalikan ke lapangan.',
            ]);
        });
    }

    public function getTaskHistory(int $id): JsonResponse
    {
        try {
            $pindah = PindahAset::with(['aset', 'aset.attributes', 'supervisor'])->findOrFail($id);

            $identitas  = [];
            $spekTeknis = [];
            if ($pindah->aset) {
                $attrs        = $pindah->aset->attributes?->pluck('attribute_value', 'attribute_name') ?? collect();
                $kondisiFisik = $this->ambilKondisiFisikDinamis($pindah->aset);
                $kesiapan     = $this->resolveStatusKesiapanDistribusi($pindah->aset);
                $holder       = $this->resolveHolderData($pindah->aset);

                $identitas = [
                    'No. Accounting'      => $pindah->aset->no_aset ?? '—',
                    'No. SAP'             => $pindah->aset->no_sap ?? '—',
                    'Nomor IT'            => $pindah->aset->rfid_code ?? '—',
                    'Hostname'            => $pindah->aset->hostname ?? '—',
                    'Unit'                => trim(($attrs->get('brand', '')) . ' ' . ($attrs->get('tipe', ''))) ?: '—',
                    'Jenis Proses'        => strtoupper($this->labelProses($pindah->site ?? null)) . (!empty($pindah->site) ? ' (' . strtoupper($pindah->site) . ')' : ''),
                    'Kondisi Fisik'       => $kondisiFisik['label'],
                    'Status Unit'         => strtoupper($this->daftarDisposisiTampil()[$pindah->aset->disposisi ?? 'ditahan']['label'] ?? str_replace('_', ' ', $pindah->aset->disposisi ?? 'ditahan')),
                    'Kesiapan Distribusi' => $kesiapan['label'] . ' — ' . $kesiapan['keterangan'],
                    'Status Alur Aset'    => strtoupper(str_replace('_', ' ', (string) ($pindah->aset->status ?? '—'))),
                    'Pemegang / Lokasi'   => ($pindah->aset->status === 'terdistribusi')
                        ? "{$holder['pemakai']} ({$holder['divisi']} - {$holder['lokasi']})"
                        : 'Storage TS (Tidak terikat user)',
                ];

                foreach ($pindah->aset->attributes as $att) {
                    $k = strtolower(trim($att->attribute_name));
                    $v = trim((string) ($att->attribute_value ?? ''));
                    if ($v !== '' && $v !== '-' && !in_array($k, ['catatan_supervisor', 'url_foto', 'kondisi'], true)) {
                        $spekTeknis[$this->mapSpekLabel($k)] = $v;
                    }
                }
            }

            $logs = DB::table('assignment_revision_logs')
                ->where('assignment_id', $pindah->id)
                ->orderBy('created_at', 'asc')
                ->get()
                ->map(fn($l) => [
                    'status_activity' => strtoupper(str_replace('_', ' ', (string) $l->action_type)),
                    'formatted_time'  => Carbon::parse($l->created_at)->format('d M Y H:i'),
                    'actor_name'      => $l->actor_nama ?? 'System',
                    'notes'           => $l->catatan ?? '—',
                ])
                ->values();

            $fotoList = DokumentasiAset::where('perpindahan_id', $pindah->id)
                ->where('jenis_dokumentasi', 'perpindahan')
                ->whereNotNull('url_foto')
                ->orderBy('id')
                ->pluck('url_foto')
                ->filter()
                ->map(fn($pth) => asset('storage/' . ltrim(trim((string) $pth, '"\' '), '/')))
                ->values()
                ->all();

            $riwayatDisposisi = AsetDisposisi::where('aset_id', $pindah->aset_id)
                ->latest()
                ->limit(30)
                ->get()
                ->map(fn($d) => [
                    'id'                => (int) $d->id,
                    'disposisi_sebelum' => $d->disposisi_sebelum,
                    'disposisi_sesudah' => $d->disposisi_sesudah,
                    'actor_nama'        => $d->actor_nama ?? 'System',
                    'alasan'            => $d->alasan ?? null,
                    'catatan'           => $d->catatan ?? null,
                    'status_approval'   => $d->status_approval ?? null,
                    'tanggal'           => $d->created_at ? Carbon::parse($d->created_at)->format('d M Y H:i') : null,
                ])
                ->values();

            return response()->json([
                'success'           => true,
                'pindah'            => [
                    'id'                  => (int) $pindah->id,
                    'no_pindah'           => $pindah->no_pindah ?? '—',
                    'alasan_pemindahan'   => $pindah->alasan_pemindahan ?? '—',
                    'keterangan_lapangan' => $pindah->keterangan_lapangan ?? '—',
                    'site'                => $pindah->site ?? null,
                    'jenis_proses'        => $this->labelProses($pindah->site ?? null),
                    'pencatat'            => $pindah->supervisor?->nama ?? 'System',
                    'tanggal'             => Carbon::parse($pindah->created_at)->format('d M Y H:i'),
                    'status'              => $pindah->status,
                ],
                'identitas'         => $identitas,
                'spesifikasi'       => $spekTeknis,
                'photos'            => $fotoList,
                'logs'              => $logs,
                'riwayat_disposisi' => $riwayatDisposisi,
            ]);
        } catch (ModelNotFoundException $e) {
            return response()->json(['success' => false, 'message' => 'Tiket tidak ditemukan.'], 404);
        } catch (\Throwable $e) {
            Log::error('[API PindahAset@getTaskHistory] Error: ' . $e->getMessage());
            return response()->json(['success' => false, 'message' => 'Gagal memuat riwayat: ' . $e->getMessage()], 500);
        }
    }
}