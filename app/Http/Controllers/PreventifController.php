<?php

namespace App\Http\Controllers;

use App\Models\Aset;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;

class PreventifController extends Controller
{
    /**
     * Rekam riwayat internal ke tabel assignment_revision_logs
     */
    private function rekamLog(string $action_type, string $catatan, $aset_id = null, $assignment_id = null): void
    {
        if (Schema::hasTable('assignment_revision_logs')) {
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
        }
    }

    /**
     * Rekam aktivitas ke tabel global activity_log (untuk menu Activity Log & modal diff)
     */
    private function rekamActivityLogPreventif(string $event, string $description, ?int $recordId, array $properties = []): void
    {
        if (Schema::hasTable('activity_log')) {
            DB::table('activity_log')->insert([
                'log_name'     => 'preventif',
                'description'  => $description,
                'subject_type' => 'App\\Models\\PreventifRecord',
                'subject_id'   => $recordId,
                'causer_type'  => 'App\\Models\\User',
                'causer_id'    => Auth::id(),
                'properties'   => json_encode($properties, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                'event'        => $event,
                'created_at'   => now(),
                'updated_at'   => now(),
            ]);
        }
    }

    private function resolveLokasiName($val): string
    {
        if (empty($val) || $val === '-' || $val === '—') return '';

        if (is_numeric($val)) {
            if (Schema::hasTable('master_lokasi')) {
                $nama = DB::table('master_lokasi')->where('id', $val)->value('nama_lokasi')
                     ?? DB::table('master_lokasi')->where('id', $val)->value('nama');
                if ($nama) return trim($nama);
            }
            if (Schema::hasTable('master_wilayah')) {
                $nama = DB::table('master_wilayah')->where('id', $val)->value('nama_wilayah');
                if ($nama) return trim($nama);
            }
            if (Schema::hasTable('locations')) {
                $nama = DB::table('locations')->where('id', $val)->value('name')
                     ?? DB::table('locations')->where('id', $val)->value('nama');
                if ($nama) return trim($nama);
            }
        }

        return trim((string) $val);
    }

    private function resolveDepartemenName($val): string
    {
        if (empty($val) || $val === '-' || $val === '—') return '';

        if (is_numeric($val)) {
            if (Schema::hasTable('master_departemen')) {
                $nama = DB::table('master_departemen')->where('id', $val)->value('nama_departemen')
                     ?? DB::table('master_departemen')->where('id', $val)->value('nama');
                if ($nama) return trim($nama);
            }
            if (Schema::hasTable('departments')) {
                $nama = DB::table('departments')->where('id', $val)->value('name');
                if ($nama) return trim($nama);
            }
        }

        return trim((string) $val);
    }

    private function resolveSubDepartemenName($val): string
    {
        if (empty($val) || $val === '-' || $val === '—') return '';

        if (is_numeric($val)) {
            if (Schema::hasTable('master_sub_departemen')) {
                $nama = DB::table('master_sub_departemen')->where('id', $val)->value('nama_sub_departemen')
                     ?? DB::table('master_sub_departemen')->where('id', $val)->value('nama');
                if ($nama) return trim($nama);
            }
        }

        return trim((string) $val);
    }

    private function resolveHolderData($aset): array
    {
        $pemakai = '';
        $dept    = '';
        $subDept = '';
        $lokasi  = '';

        if (Schema::hasTable('distribution_items')) {
            $distItem = DB::table('distribution_items')
                ->where('aset_id', $aset->id)
                ->orderBy('id', 'desc')
                ->first();

            if ($distItem) {
                $lokasi  = $distItem->lokasi_tujuan ?? $distItem->lokasi_ruang ?? $distItem->lokasi ?? $distItem->ruang ?? '';
                $pemakai = $distItem->nama_penerima ?? $distItem->penerima ?? $distItem->user_penerima ?? '';
                $dept    = $distItem->departemen_tujuan ?? $distItem->departemen ?? $distItem->dept ?? '';
                $subDept = $distItem->sub_departemen_tujuan ?? $distItem->sub_departemen ?? $distItem->divisi ?? '';
            }
        }

        if (empty($lokasi) || empty($pemakai)) {
            foreach (['distributions', 'distribution'] as $tblDist) {
                if (Schema::hasTable($tblDist)) {
                    $dist = DB::table($tblDist)
                        ->where('aset_id', $aset->id)
                        ->orderBy('id', 'desc')
                        ->first();

                    if ($dist) {
                        if (empty($pemakai)) {
                            if (!empty($dist->user_id_penerima) || !empty($dist->user_id) || !empty($dist->penerima_id)) {
                                $u = User::find($dist->user_id_penerima ?? $dist->user_id ?? $dist->penerima_id);
                                if ($u) $pemakai = $u->nama ?? $u->name ?? '';
                            }
                            if (empty($pemakai)) {
                                $pemakai = $dist->nama_penerima ?? $dist->penerima ?? $dist->nama_pengguna ?? '';
                            }
                        }

                        if (empty($dept)) {
                            $dept = $dist->departemen_tujuan ?? $dist->departemen ?? $dist->dept ?? '';
                        }

                        if (empty($subDept)) {
                            $subDept = $dist->sub_departemen_tujuan ?? $dist->sub_departemen ?? $dist->divisi ?? '';
                        }

                        if (empty($lokasi)) {
                            $lokasi = $dist->lokasi_tujuan
                                   ?? $dist->lokasi_ruang
                                   ?? $dist->lokasi
                                   ?? $dist->ruang
                                   ?? $dist->lokasi_id
                                   ?? $dist->wilayah ?? '';
                        }

                        if (!empty($pemakai) && !empty($lokasi)) {
                            break;
                        }
                    }
                }
            }
        }

        if ((empty($pemakai) || empty($lokasi)) && Schema::hasTable('perpindahan_aset')) {
            $mutasi = DB::table('perpindahan_aset')
                ->where('aset_id', $aset->id)
                ->orderBy('id', 'desc')
                ->first();

            if ($mutasi) {
                if (empty($pemakai)) {
                    if (!empty($mutasi->user_id_penerima) || !empty($mutasi->user_id)) {
                        $u = User::find($mutasi->user_id_penerima ?? $mutasi->user_id);
                        if ($u) $pemakai = $u->nama ?? $u->name ?? '';
                    }
                    if (empty($pemakai)) {
                        $pemakai = $mutasi->nama_penerima ?? $mutasi->penerima ?? $mutasi->nama_pengguna ?? '';
                    }
                }
                if (empty($dept)) {
                    $dept = $mutasi->departemen_tujuan ?? $mutasi->departemen ?? $mutasi->nama_departemen ?? '';
                }
                if (empty($subDept)) {
                    $subDept = $mutasi->sub_departemen_tujuan ?? $mutasi->sub_departemen ?? $mutasi->divisi ?? '';
                }
                if (empty($lokasi)) {
                    $lokasi = $mutasi->lokasi_tujuan
                           ?? $mutasi->lokasi_ruang
                           ?? $mutasi->lokasi
                           ?? $mutasi->nama_lokasi
                           ?? $mutasi->ruang ?? '';
                }
            }
        }

        if ((empty($pemakai) || empty($lokasi)) && Schema::hasTable('assignments')) {
            $assign = DB::table('assignments')
                ->where('aset_id', $aset->id)
                ->orderBy('id', 'desc')
                ->first();

            if ($assign) {
                if (empty($pemakai)) {
                    if (!empty($assign->user_id) || !empty($assign->pic_id) || !empty($assign->penerima_id)) {
                        $u = User::find($assign->penerima_id ?? $assign->user_id ?? $assign->pic_id);
                        if ($u) $pemakai = $u->nama ?? $u->name ?? '';
                    }
                    if (empty($pemakai)) {
                        $pemakai = $assign->nama_penerima ?? $assign->penerima ?? $assign->nama_pengguna ?? '';
                    }
                }
                if (empty($dept)) {
                    $dept = $assign->departemen ?? $assign->dept ?? '';
                }
                if (empty($subDept)) {
                    $subDept = $assign->sub_departemen ?? $assign->divisi ?? '';
                }
                if (empty($lokasi)) {
                    $lokasi = $assign->lokasi ?? $assign->lokasi_ruang ?? $assign->ruang ?? '';
                }
            }
        }

        if (Schema::hasTable('asset_attributes')) {
            if (empty($lokasi)) {
                $lokasiAttr = DB::table('asset_attributes')
                    ->where('aset_id', $aset->id)
                    ->where(function ($q) {
                        $q->whereRaw('LOWER(attribute_name) LIKE ?', ['%lokasi%'])
                          ->orWhereRaw('LOWER(attribute_name) LIKE ?', ['%ruang%'])
                          ->orWhereRaw('LOWER(attribute_name) LIKE ?', ['%wilayah%']);
                    })
                    ->value('attribute_value');
                if ($lokasiAttr) $lokasi = $lokasiAttr;
            }

            if (empty($subDept)) {
                $subAttr = DB::table('asset_attributes')
                    ->where('aset_id', $aset->id)
                    ->where(function ($q) {
                        $q->whereRaw('LOWER(attribute_name) LIKE ?', ['%sub%dept%'])
                          ->orWhereRaw('LOWER(attribute_name) LIKE ?', ['%divisi%']);
                    })
                    ->value('attribute_value');
                if ($subAttr) $subDept = $subAttr;
            }
        }

        if (empty($pemakai)) $pemakai = $aset->nama_pengguna ?? $aset->current_holder ?? $aset->user ?? $aset->pic ?? '';
        if (empty($dept))    $dept    = $aset->departemen ?? $aset->dept ?? '';
        if (empty($subDept)) $subDept = $aset->sub_departemen ?? $aset->divisi ?? '';
        if (empty($lokasi))  $lokasi  = $aset->lokasi_ruang ?? $aset->ruang ?? $aset->lokasi_aset ?? $aset->wilayah ?? '';

        $resolvedLokasi  = $this->resolveLokasiName($lokasi);
        $resolvedDept    = $this->resolveDepartemenName($dept);
        $resolvedSubDept = $this->resolveSubDepartemenName($subDept);

        return [
            'pemakai'  => !empty(trim($pemakai)) ? trim($pemakai) : 'User Terdaftar',
            'dept'     => !empty($resolvedDept) ? $resolvedDept : 'Operasional',
            'sub_dept' => !empty($resolvedSubDept) ? $resolvedSubDept : '',
            'lokasi'   => !empty($resolvedLokasi) ? $resolvedLokasi : 'Belum Ditentukan',
        ];
    }

    public function index(Request $request)
    {
        $query = DB::table('preventif_records')
            ->join('aset', 'preventif_records.aset_id', '=', 'aset.id')
            ->leftJoin('master_pt_pemilik', 'aset.pt_pemilik_id', '=', 'master_pt_pemilik.id')
            ->select(
                'preventif_records.*',
                'aset.no_aset',
                'aset.no_sap',
                'aset.rfid_code',
                'aset.hostname',
                'aset.nomor_garansi',
                'master_pt_pemilik.nama_pt as pt_pemilik_nama'
            );

        if ($request->filled('filter_status')) {
            $query->where('preventif_records.status', $request->filter_status);
        }

        $riwayat = $query->orderBy('preventif_records.id', 'desc')->paginate(25)->withQueryString();

        $asetIdsTanpaGaransi = collect($riwayat->items())
            ->filter(fn($r) => empty($r->nomor_garansi) || in_array($r->nomor_garansi, ['—', '-']))
            ->pluck('aset_id')
            ->unique()
            ->toArray();

        $garansiMap = [];
        if (!empty($asetIdsTanpaGaransi)) {
            $garansiMap = DB::table('asset_attributes')
                ->whereIn('aset_id', $asetIdsTanpaGaransi)
                ->where(function ($q) {
                    $q->whereRaw('LOWER(TRIM(attribute_name)) = ?', ['nomor_garansi'])
                      ->orWhereRaw('LOWER(TRIM(attribute_name)) = ?', ['garansi'])
                      ->orWhereRaw('LOWER(attribute_name) LIKE ?', ['%garansi%']);
                })
                ->whereNotNull('attribute_value')
                ->where('attribute_value', '!=', '')
                ->where('attribute_value', '!=', '—')
                ->pluck('attribute_value', 'aset_id')
                ->toArray();
        }

        foreach ($riwayat as $row) {
            if (empty($row->nomor_garansi) || in_array($row->nomor_garansi, ['—', '-'])) {
                $row->nomor_garansi = $garansiMap[$row->aset_id] ?? '—';
            }

            $row->lokasi_ruang   = $this->resolveLokasiName($row->lokasi_ruang) ?: '—';
            $row->departemen     = $this->resolveDepartemenName($row->departemen) ?: '—';
            $row->sub_departemen = $row->sub_departemen ?? '';
            $row->status         = $row->status ?? 'selesai';
        }

        return view('preventif.index', compact('riwayat'));
    }

    public function searchAsetTerdistribusi(Request $request)
    {
        $q = trim($request->get('q', ''));
        if (strlen($q) < 2) {
            return response()->json([]);
        }

        $items = Aset::with(['attributes', 'ptPemilik'])
            ->where('status', 'terdistribusi')
            ->whereNotIn(DB::raw('LOWER(status)'), ['dijual', 'liquidated'])
            ->where(function ($sq) {
                $sq->whereNull('disposisi')
                   ->orWhereNotIn(DB::raw('LOWER(disposisi)'), ['dijual', 'liquidated']);
            })
            ->where(function ($query) use ($q) {
                $query->where('rfid_code', 'like', "%{$q}%")
                      ->orWhere('no_aset', 'like', "%{$q}%")
                      ->orWhere('no_sap', 'like', "%{$q}%")
                      ->orWhere('hostname', 'like', "%{$q}%");
            })
            ->limit(10)
            ->get()
            ->map(function ($aset) {
                $attrs = $aset->attributes->mapWithKeys(
                    fn($a) => [strtolower(trim($a->attribute_name)) => $a->attribute_value]
                );

                $brand = $attrs->get('brand', '');
                $tipe  = $attrs->get('tipe', '');
                $namaBarang = trim($brand . ' ' . $tipe) ?: 'Perangkat IT';

                $holder = $this->resolveHolderData($aset);

                return [
                    'id'          => $aset->id,
                    'no_aset'     => $aset->no_aset,
                    'rfid_code'   => $aset->rfid_code ?? '—',
                    'no_sap'      => $aset->no_sap ?? '—',
                    'hostname'    => $aset->hostname ?: '—',
                    'nama_barang' => $namaBarang,
                    'pemakai'     => $holder['pemakai'],
                    'departemen'  => $holder['dept'],
                    'sub_dept'    => $holder['sub_dept'],
                    'lokasi'      => $holder['lokasi'],
                ];
            });

        return response()->json($items);
    }

    public function formChecklist($asetId)
    {
        $aset = Aset::with(['attributes', 'ptPemilik'])->findOrFail($asetId);

        if (in_array(strtolower($aset->status ?? ''), ['dijual', 'liquidated'], true) || in_array(strtolower($aset->disposisi ?? ''), ['dijual', 'liquidated'], true)) {
            abort(403, "Unit [{$aset->no_aset}] sudah berstatus final (Terjual/Liquidated) dan tidak dapat dilakukan preventive maintenance.");
        }

        $attrs = $aset->attributes->mapWithKeys(
            fn($a) => [strtolower(trim($a->attribute_name)) => $a->attribute_value]
        );
        $brand = $attrs->get('brand', '');
        $tipe  = $attrs->get('tipe', '');
        $namaTipeBarang = trim($brand . ' ' . $tipe) ?: 'Desktop / Laptop Maintenance';

        $holder  = $this->resolveHolderData($aset);
        $pemakai = $holder['pemakai'];
        $dept    = $holder['dept'];
        $subDept = $holder['sub_dept'];
        $lokasi  = $holder['lokasi'];

        $checklists = DB::table('master_preventive_table')
            ->where('is_active', true)
            ->orderBy('urutan', 'asc')
            ->get()
            ->groupBy('task');

        return view('preventif.form_pelaksanaan', compact('aset', 'namaTipeBarang', 'pemakai', 'dept', 'subDept', 'lokasi', 'checklists'));
    }

    public function storeChecklist(Request $request)
    {
        $request->validate([
            'aset_id'             => 'required|exists:aset,id',
            'pemakai_nama'        => 'required|string',
            'departemen'          => 'required|string',
            'lokasi_ruang'        => 'required|string',
            'tanggal_pelaksanaan' => 'required|date',
            'check'               => 'required|array',
            'check.*'             => 'required|in:ok,repair,na',
        ]);

        try {
            DB::transaction(function () use ($request) {
                $aset = DB::table('aset')->where('id', $request->aset_id)->lockForUpdate()->first();
                if ($aset && (in_array(strtolower($aset->status ?? ''), ['dijual', 'liquidated'], true) || in_array(strtolower($aset->disposisi ?? ''), ['dijual', 'liquidated'], true))) {
                    throw new \DomainException("⛔ Gagal: Unit [{$aset->no_aset}] sudah berstatus final (Terjual/Liquidated).");
                }

                $insertData = [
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
                ];

                if ($request->filled('sub_departemen') && Schema::hasColumn('preventif_records', 'sub_departemen')) {
                    $insertData['sub_departemen'] = trim($request->sub_departemen);
                }

                $recordId = DB::table('preventif_records')->insertGetId($insertData);

                $masterItems = DB::table('master_preventive_table')
                    ->whereIn('id', array_keys($request->check))
                    ->get()
                    ->keyBy('id');

                foreach ($request->check as $itemId => $statusCek) {
                    if (isset($masterItems[$itemId])) {
                        DB::table('preventif_record_items')->insert([
                            'preventif_record_id' => $recordId,
                            'task'                => $masterItems[$itemId]->task,
                            'deskripsi'           => $masterItems[$itemId]->deskripsi,
                            'status_cek'          => $statusCek,
                            'created_at'          => now(),
                            'updated_at'          => now(),
                        ]);
                    }
                }

                $noAsetTeks     = $aset->no_aset ?? $aset->rfid_code ?? '-';
                $catatanTeknisi = !empty($request->catatan_kondisi) ? $request->catatan_kondisi : 'Pemeriksaan rutin berkala';
                $actorNama      = Auth::user()->nama ?? Auth::user()->name ?? 'Teknisi TS';

                $catatanLog = "Preventive Maintenance #{$recordId} selesai: Aset {$noAsetTeks} (Pemakai: {$request->pemakai_nama}) | Lokasi: {$request->lokasi_ruang} | Catatan: \"{$catatanTeknisi}\" | Oleh: {$actorNama}.";

                $this->rekamLog('submit_preventif_checklist', $catatanLog, $request->aset_id, null);
                $this->rekamActivityLogPreventif(
                    'created',
                    "Pelaksanaan Preventive Maintenance unit {$noAsetTeks} ({$request->pemakai_nama})",
                    $recordId,
                    [
                        'attributes' => [
                            'no_aset'             => $noAsetTeks,
                            'hostname'            => $aset->hostname ?? '—',
                            'pemakai'             => trim($request->pemakai_nama),
                            'departemen'          => trim($request->departemen),
                            'lokasi'              => trim($request->lokasi_ruang),
                            'tanggal_pelaksanaan' => $request->tanggal_pelaksanaan,
                            'status'              => 'SELESAI',
                        ],
                    ]
                );
            });
        } catch (\DomainException $de) {
            return redirect()->route('master_aset.preventif.index')->with('toast_error', $de->getMessage());
        }

        return redirect()->route('master_aset.preventif.index')
            ->with('toast_success', 'Form Preventive Maintenance berhasil disimpan.');
    }

    // ────────────────────────────────────────────────────────
    // WORKFLOW PEMBATALAN PREVENTIVE
    // ────────────────────────────────────────────────────────

    public function ajukanBatal(Request $request, $id)
    {
        $request->validate([
            'alasan_batal' => 'required|string|max:1000',
        ], [
            'alasan_batal.required' => 'Alasan pembatalan preventive wajib diisi!',
        ]);

        return DB::transaction(function () use ($request, $id) {
            $record = DB::table('preventif_records')->where('id', $id)->lockForUpdate()->first();

            if (!$record) {
                return redirect()->back()->with('toast_error', '⛔ Data preventive tidak ditemukan.');
            }

            if ((int) $record->teknisi_id !== (int) Auth::id()) {
                return redirect()->back()->with('toast_error', '🔒 Akses ditolak! Pembatalan hanya dapat diajukan oleh personil yang menginput preventive ini.');
            }

            if (($record->status ?? 'selesai') === 'dibatalkan') {
                return redirect()->back()->with('toast_error', '⛔ Data preventive ini sudah berstatus dibatalkan.');
            }

            if (($record->status ?? '') === 'menunggu_batal') {
                return redirect()->back()->with('toast_warning', '⚠️ Pembatalan untuk record ini sudah diajukan dan sedang menunggu konfirmasi Supervisor.');
            }

            $user      = Auth::user();
            $actorNama = $user->nama ?? $user->name ?? 'Teknisi';
            $aset      = DB::table('aset')->where('id', $record->aset_id)->first();
            $noAset    = $aset->no_aset ?? ('ID #' . $record->aset_id);

            $updateData = [
                'status'     => 'menunggu_batal',
                'updated_at' => now(),
            ];
            if (Schema::hasColumn('preventif_records', 'alasan_batal')) {
                $updateData['alasan_batal'] = trim($request->alasan_batal);
            }
            if (Schema::hasColumn('preventif_records', 'requested_batal_by')) {
                $updateData['requested_batal_by'] = $user->id;
            }
            if (Schema::hasColumn('preventif_records', 'requested_batal_nama')) {
                $updateData['requested_batal_nama'] = $actorNama;
            }
            if (Schema::hasColumn('preventif_records', 'requested_batal_at')) {
                $updateData['requested_batal_at'] = now();
            }

            DB::table('preventif_records')->where('id', $id)->update($updateData);

            $this->rekamLog(
                'request_batal_preventif',
                "Pengajuan pembatalan preventive #{$id} [Aset {$noAset}] diajukan oleh penginput ({$actorNama}). Alasan: \"{$request->alasan_batal}\". Menunggu approval Supervisor/Admin.",
                $record->aset_id
            );

            $this->rekamActivityLogPreventif(
                'updated',
                "Pengajuan pembatalan preventive unit {$noAset} oleh {$actorNama}",
                (int) $id,
                [
                    'old' => [
                        'no_aset' => $noAset,
                        'status'  => 'SELESAI',
                    ],
                    'attributes' => [
                        'no_aset'      => $noAset,
                        'status'       => 'MENUNGGU_BATAL',
                        'alasan_batal' => trim($request->alasan_batal),
                    ],
                ]
            );

            // Notifikasi in-app (HP) ke Supervisor/Admin: ada pengajuan yang menunggu approval.
            app(\App\Services\LocalAlertService::class)->sendToRoles(
                ['supervisor', 'admin'],
                'preventif',
                'Pengajuan Pembatalan Preventive',
                "Unit {$noAset} diajukan batal oleh {$actorNama}. Alasan: " . trim($request->alasan_batal),
                ['id' => (int) $id, 'aset_id' => $record->aset_id],
                null,
                (int) $user->id
            );

            return redirect()->route('master_aset.preventif.index')
                ->with('toast_warning', "⚠️ Pengajuan pembatalan unit [{$noAset}] berhasil dikirim. Menunggu konfirmasi Supervisor / Admin.");
        });
    }

    public function konfirmasiBatal(Request $request, $id)
    {
        $userRole = strtolower(Auth::user()->role ?? '');
        if (!in_array($userRole, ['supervisor', 'admin'])) {
            return redirect()->back()->with('toast_error', '🔒 Akses ditolak! Hanya Supervisor atau Admin yang berhak menyetujui pembatalan.');
        }

        $request->validate([
            'keputusan' => 'required|in:acc,tolak',
            'catatan'   => 'nullable|string|max:1000',
        ]);

        return DB::transaction(function () use ($request, $id) {
            $record = DB::table('preventif_records')->where('id', $id)->lockForUpdate()->first();

            if (!$record) {
                return redirect()->back()->with('toast_error', '⛔ Data preventive tidak ditemukan.');
            }

            if (($record->status ?? '') !== 'menunggu_batal') {
                return redirect()->back()->with('toast_error', '⛔ Record ini tidak sedang dalam antrean pengajuan pembatalan.');
            }

            $approver  = Auth::user();
            $actorNama = $approver->nama ?? $approver->name ?? 'Supervisor';
            $aset      = DB::table('aset')->where('id', $record->aset_id)->first();
            $noAset    = $aset->no_aset ?? ('ID #' . $record->aset_id);

            if ($request->keputusan === 'acc') {
                $updateAcc = [
                    'status'     => 'dibatalkan',
                    'updated_at' => now(),
                ];
                if (Schema::hasColumn('preventif_records', 'approved_batal_by')) {
                    $updateAcc['approved_batal_by'] = $approver->id;
                }
                if (Schema::hasColumn('preventif_records', 'approved_batal_nama')) {
                    $updateAcc['approved_batal_nama'] = $actorNama;
                }
                if (Schema::hasColumn('preventif_records', 'approved_batal_at')) {
                    $updateAcc['approved_batal_at'] = now();
                }
                if (Schema::hasColumn('preventif_records', 'catatan_approval_batal')) {
                    $updateAcc['catatan_approval_batal'] = $request->catatan ?: 'Disetujui oleh Supervisor/Admin';
                }

                DB::table('preventif_records')->where('id', $id)->update($updateAcc);

                $this->rekamLog(
                    'acc_batal_preventif',
                    "Supervisor ({$actorNama}) menyetujui pembatalan preventive #{$id} [Aset {$noAset}]. Catatan: " . ($request->catatan ?: 'ACC Pembatalan.'),
                    $record->aset_id
                );

                $this->rekamActivityLogPreventif(
                    'updated',
                    "Persetujuan pembatalan preventive unit {$noAset} oleh {$actorNama}",
                    (int) $id,
                    [
                        'old' => [
                            'no_aset' => $noAset,
                            'status'  => 'MENUNGGU_BATAL',
                        ],
                        'attributes' => [
                            'no_aset'            => $noAset,
                            'status'             => 'DIBATALKAN',
                            'catatan_supervisor' => $request->catatan ?: 'Disetujui oleh Supervisor/Admin',
                        ],
                    ]
                );

                // Notifikasi in-app (HP) ke teknisi yang mengajukan pembatalan.
                try {
                    $penginput = \App\Models\User::find($record->teknisi_id);
                    if ($penginput && (int) $penginput->id !== (int) $approver->id) {
                        app(\App\Services\LocalAlertService::class)->sendToUser(
                            $penginput,
                            'preventif',
                            'Pembatalan Preventive Disetujui',
                            "Pembatalan preventive unit {$noAset} disetujui oleh {$actorNama}.",
                            ['id' => (int) $id, 'aset_id' => $record->aset_id]
                        );
                    }
                } catch (\Throwable $e) {
                    \Log::error('[LocalAlert] Preventif konfirmasi: ' . $e->getMessage());
                }

                return redirect()->route('master_aset.preventif.index')
                    ->with('toast_success', "✅ Pembatalan preventive unit [{$noAset}] disetujui (Status: Dibatalkan).");
            } else {
                $updateTolak = [
                    'status'     => 'selesai',
                    'updated_at' => now(),
                ];
                if (Schema::hasColumn('preventif_records', 'approved_batal_by')) {
                    $updateTolak['approved_batal_by'] = $approver->id;
                }
                if (Schema::hasColumn('preventif_records', 'approved_batal_nama')) {
                    $updateTolak['approved_batal_nama'] = $actorNama;
                }
                if (Schema::hasColumn('preventif_records', 'approved_batal_at')) {
                    $updateTolak['approved_batal_at'] = now();
                }
                if (Schema::hasColumn('preventif_records', 'catatan_approval_batal')) {
                    $updateTolak['catatan_approval_batal'] = 'Penolakan pembatalan: ' . ($request->catatan ?: 'Data preventive tetap dipertahankan.');
                }

                DB::table('preventif_records')->where('id', $id)->update($updateTolak);

                $this->rekamLog(
                    'tolak_batal_preventif',
                    "Supervisor ({$actorNama}) menolak pengajuan pembatalan preventive #{$id} [Aset {$noAset}]. Data maintenance tetap aktif.",
                    $record->aset_id
                );

                $this->rekamActivityLogPreventif(
                    'updated',
                    "Penolakan pembatalan preventive unit {$noAset} oleh {$actorNama}",
                    (int) $id,
                    [
                        'old' => [
                            'no_aset' => $noAset,
                            'status'  => 'MENUNGGU_BATAL',
                        ],
                        'attributes' => [
                            'no_aset'            => $noAset,
                            'status'             => 'SELESAI',
                            'catatan_supervisor' => $request->catatan ?: 'Pengajuan pembatalan ditolak',
                        ],
                    ]
                );

                // Notifikasi in-app (HP) ke teknisi yang mengajukan pembatalan.
                try {
                    $penginput = \App\Models\User::find($record->teknisi_id);
                    if ($penginput && (int) $penginput->id !== (int) $approver->id) {
                        app(\App\Services\LocalAlertService::class)->sendToUser(
                            $penginput,
                            'preventif',
                            'Pembatalan Preventive Ditolak',
                            "Pengajuan pembatalan preventive unit {$noAset} ditolak oleh {$actorNama}. Data tetap berlaku.",
                            ['id' => (int) $id, 'aset_id' => $record->aset_id]
                        );
                    }
                } catch (\Throwable $e) {
                    \Log::error('[LocalAlert] Preventif konfirmasi: ' . $e->getMessage());
                }

                return redirect()->route('master_aset.preventif.index')
                    ->with('toast_warning', "⚠️ Pengajuan pembatalan unit [{$noAset}] ditolak. Data preventive tetap sah.");
            }
        });
    }

    public function getDetailRincian($id)
    {
        $record = DB::table('preventif_records')
            ->join('aset', 'preventif_records.aset_id', '=', 'aset.id')
            ->leftJoin('master_pt_pemilik', 'aset.pt_pemilik_id', '=', 'master_pt_pemilik.id')
            ->select(
                'preventif_records.*',
                'aset.no_aset',
                'aset.no_sap',
                'aset.rfid_code',
                'aset.hostname',
                'aset.nomor_garansi',
                'master_pt_pemilik.nama_pt as pt_pemilik_nama'
            )
            ->where('preventif_records.id', $id)
            ->first();

        if (!$record) {
            return response()->json(['status' => 'error', 'message' => 'Data tidak ditemukan.'], 404);
        }

        if (empty($record->nomor_garansi) || in_array($record->nomor_garansi, ['—', '-'])) {
            $record->nomor_garansi = DB::table('asset_attributes')
                ->where('aset_id', $record->aset_id)
                ->where(function ($q) {
                    $q->whereRaw('LOWER(TRIM(attribute_name)) = ?', ['nomor_garansi'])
                      ->orWhereRaw('LOWER(TRIM(attribute_name)) = ?', ['garansi'])
                      ->orWhereRaw('LOWER(attribute_name) LIKE ?', ['%garansi%']);
                })
                ->whereNotNull('attribute_value')
                ->where('attribute_value', '!=', '')
                ->where('attribute_value', '!=', '—')
                ->value('attribute_value') ?? '—';
        }

        $record->lokasi_ruang = $this->resolveLokasiName($record->lokasi_ruang) ?: '—';
        $record->departemen   = $this->resolveDepartemenName($record->departemen) ?: '—';
        $record->status       = strtolower($record->status ?? 'selesai');

        $items = DB::table('preventif_record_items')
            ->where('preventif_record_id', $id)
            ->orderBy('id', 'asc')
            ->get()
            ->groupBy('task');

        // ── SUSUN TIMELINE KRONOLOGI ACTIVITY LOG ──
        $logs = [];

        // 1. Tahap Pelaksanaan / Submit Checklist
        $waktuSubmit = !empty($record->created_at)
            ? Carbon::parse($record->created_at)->format('d M Y H:i')
            : (!empty($record->tanggal_pelaksanaan) ? Carbon::parse($record->tanggal_pelaksanaan)->format('d M Y') : '—');

        $tglPelaksanaanFmt = !empty($record->tanggal_pelaksanaan)
            ? Carbon::parse($record->tanggal_pelaksanaan)->format('d M Y')
            : '—';

        $logs[] = [
            'status_activity' => 'PELAKSANAAN PREVENTIVE (CHECKLIST SELESAI)',
            'badge_type'      => 'success',
            'formatted_time'  => $waktuSubmit,
            'actor_name'      => $record->teknisi_nama ?? 'Teknisi TS',
            'notes'           => "Pemeriksaan rutin dilakukan pada tanggal {$tglPelaksanaanFmt} untuk pemegang {$record->pemakai_nama} ({$record->departemen} - {$record->lokasi_ruang})."
                               . (!empty($record->catatan_kondisi) ? " Catatan: \"{$record->catatan_kondisi}\"" : ''),
        ];

        // 2. Tahap Pengajuan Pembatalan (jika pernah diajukan)
        $hasReqBatal = !empty($record->requested_batal_at)
            || !empty($record->requested_batal_nama)
            || in_array($record->status, ['menunggu_batal', 'dibatalkan'], true);

        if ($hasReqBatal) {
            $waktuReqBatal = !empty($record->requested_batal_at)
                ? Carbon::parse($record->requested_batal_at)->format('d M Y H:i')
                : (!empty($record->updated_at) ? Carbon::parse($record->updated_at)->format('d M Y H:i') : '—');

            $logs[] = [
                'status_activity' => 'PENGAJUAN PEMBATALAN PREVENTIVE',
                'badge_type'      => 'warning',
                'formatted_time'  => $waktuReqBatal,
                'actor_name'      => $record->requested_batal_nama ?? $record->teknisi_nama ?? 'Penginput',
                'notes'           => !empty($record->alasan_batal)
                    ? "Mengajukan pembatalan dokumen preventive. Alasan: \"{$record->alasan_batal}\""
                    : 'Mengajukan pembatalan dokumen preventive.',
            ];
        }

        // 3. Tahap Keputusan Supervisor / Admin (ACC Batal atau Tolak Batal)
        $hasApprBatal = !empty($record->approved_batal_at)
            || !empty($record->approved_batal_nama)
            || $record->status === 'dibatalkan';

        if ($hasApprBatal) {
            $waktuAppr = !empty($record->approved_batal_at)
                ? Carbon::parse($record->approved_batal_at)->format('d M Y H:i')
                : (!empty($record->updated_at) ? Carbon::parse($record->updated_at)->format('d M Y H:i') : '—');

            $isAcc = ($record->status === 'dibatalkan');
            $logs[] = [
                'status_activity' => $isAcc ? 'PEMBATALAN DISETUJUI (DIBATALKAN)' : 'PENGAJUAN PEMBATALAN DITOLAK (TETAP SAH)',
                'badge_type'      => $isAcc ? 'danger' : 'info',
                'formatted_time'  => $waktuAppr,
                'actor_name'      => $record->approved_batal_nama ?? 'Supervisor / Admin',
                'notes'           => !empty($record->catatan_approval_batal)
                    ? $record->catatan_approval_batal
                    : ($isAcc ? 'Pembatalan disetujui oleh Supervisor/Admin.' : 'Pengajuan pembatalan ditolak; dokumen preventive tetap berlaku.'),
            ];
        }

        // Fallback dari assignment_revision_logs jika histori pembatalan tersimpan di log tapi tidak di kolom tabel
        if (count($logs) === 1 && Schema::hasTable('assignment_revision_logs')) {
            $revLogs = DB::table('assignment_revision_logs')
                ->where('aset_id', $record->aset_id)
                ->whereIn('action_type', ['request_batal_preventif', 'acc_batal_preventif', 'tolak_batal_preventif'])
                ->where('catatan', 'like', "%#{$id}%")
                ->orderBy('created_at', 'asc')
                ->get();

            foreach ($revLogs as $rl) {
                $mapTitle = [
                    'request_batal_preventif' => 'PENGAJUAN PEMBATALAN PREVENTIVE',
                    'acc_batal_preventif'     => 'PEMBATALAN DISETUJUI (DIBATALKAN)',
                    'tolak_batal_preventif'   => 'PENGAJUAN PEMBATALAN DITOLAK (TETAP SAH)',
                ];
                $mapType = [
                    'request_batal_preventif' => 'warning',
                    'acc_batal_preventif'     => 'danger',
                    'tolak_batal_preventif'   => 'info',
                ];
                $logs[] = [
                    'status_activity' => $mapTitle[$rl->action_type] ?? strtoupper(str_replace('_', ' ', $rl->action_type)),
                    'badge_type'      => $mapType[$rl->action_type] ?? 'info',
                    'formatted_time'  => Carbon::parse($rl->created_at)->format('d M Y H:i'),
                    'actor_name'      => $rl->actor_nama ?? 'Sistem',
                    'notes'           => $rl->catatan ?? '',
                ];
            }
        }

        return response()->json([
            'status' => 'success',
            'record' => $record,
            'items'  => $items,
            'logs'   => $logs,
        ]);
    }

    public function downloadPdf($id)
    {
        $record = DB::table('preventif_records')
            ->join('aset', 'preventif_records.aset_id', '=', 'aset.id')
            ->leftJoin('master_pt_pemilik', 'aset.pt_pemilik_id', '=', 'master_pt_pemilik.id')
            ->select(
                'preventif_records.*',
                'aset.no_aset',
                'aset.no_sap',
                'aset.rfid_code',
                'aset.hostname',
                'master_pt_pemilik.nama_pt as pt_pemilik_nama'
            )
            ->where('preventif_records.id', $id)
            ->first();

        abort_if(!$record, 404, 'Data preventive tidak ditemukan.');

        $aset  = Aset::with('attributes')->find($record->aset_id);
        $attrs = $aset
            ? $aset->attributes->mapWithKeys(fn($a) => [strtolower(trim($a->attribute_name)) => $a->attribute_value])
            : collect();
        $namaTipeBarang = trim($attrs->get('brand', '') . ' ' . $attrs->get('tipe', '')) ?: 'Desktop / Laptop';

        $record->lokasi_ruang = $this->resolveLokasiName($record->lokasi_ruang) ?: '—';
        $record->departemen   = $this->resolveDepartemenName($record->departemen) ?: '—';

        $items = DB::table('preventif_record_items')
            ->where('preventif_record_id', $id)
            ->orderBy('id', 'asc')
            ->get()
            ->groupBy('task');

        $tgl       = strtotime($record->tanggal_pelaksanaan);
        $noDokumen = $record->no_dokumen ?: date('Ymd', $tgl) . str_pad($record->id, 4, '0', STR_PAD_LEFT);

        $pdf = Pdf::loadView('preventif.pdf_checklist', compact('record', 'items', 'namaTipeBarang', 'noDokumen'))
            ->setPaper('a4', 'portrait');

        $namaFile = 'Preventive_' . preg_replace('/[^A-Za-z0-9_-]/', '-', $record->no_aset) . '_' . date('Ymd', $tgl) . '.pdf';

        return $pdf->download($namaFile);
    }

    /**
     * Download Gabungan Beberapa Dokumen PDF Checklist dalam 1 File PDF
     */
    public function downloadBulkPdf(Request $request)
    {
        $rawIds = $request->input('ids', []);
        if (is_string($rawIds)) {
            $rawIds = array_filter(explode(',', $rawIds));
        }

        $ids = collect((array) $rawIds)
            ->map(fn($v) => (int) $v)
            ->filter(fn($v) => $v > 0)
            ->unique()
            ->values()
            ->all();

        if (empty($ids)) {
            return redirect()->back()->with('toast_error', '⚠️ Pilih minimal satu dokumen preventive terlebih dahulu.');
        }

        $records = DB::table('preventif_records')
            ->join('aset', 'preventif_records.aset_id', '=', 'aset.id')
            ->leftJoin('master_pt_pemilik', 'aset.pt_pemilik_id', '=', 'master_pt_pemilik.id')
            ->select(
                'preventif_records.*',
                'aset.no_aset',
                'aset.no_sap',
                'aset.rfid_code',
                'aset.hostname',
                'master_pt_pemilik.nama_pt as pt_pemilik_nama'
            )
            ->whereIn('preventif_records.id', $ids)
            ->where(function ($q) {
                $q->whereNull('preventif_records.status')
                  ->orWhere('preventif_records.status', '!=', 'dibatalkan');
            })
            ->orderBy('preventif_records.id', 'desc')
            ->get();

        if ($records->isEmpty()) {
            return redirect()->back()->with('toast_error', '⚠️ Tidak ada dokumen aktif yang valid untuk diunduh.');
        }

        $asetIds  = $records->pluck('aset_id')->unique()->all();
        $asetsMap = Aset::with('attributes')->whereIn('id', $asetIds)->get()->keyBy('id');

        $itemsBatch = DB::table('preventif_record_items')
            ->whereIn('preventif_record_id', $records->pluck('id')->all())
            ->orderBy('id', 'asc')
            ->get()
            ->groupBy('preventif_record_id');

        $documents = $records->map(function ($record) use ($asetsMap, $itemsBatch) {
            $aset  = $asetsMap->get($record->aset_id);
            $attrs = $aset
                ? $aset->attributes->mapWithKeys(fn($a) => [strtolower(trim($a->attribute_name)) => $a->attribute_value])
                : collect();

            $record->lokasi_ruang = $this->resolveLokasiName($record->lokasi_ruang) ?: '—';
            $record->departemen   = $this->resolveDepartemenName($record->departemen) ?: '—';

            $tgl       = strtotime($record->tanggal_pelaksanaan);
            $noDokumen = $record->no_dokumen ?: date('Ymd', $tgl) . str_pad($record->id, 4, '0', STR_PAD_LEFT);

            return [
                'record'         => $record,
                'items'          => ($itemsBatch->get($record->id) ?? collect())->groupBy('task'),
                'namaTipeBarang' => trim($attrs->get('brand', '') . ' ' . $attrs->get('tipe', '')) ?: 'Desktop / Laptop',
                'noDokumen'      => $noDokumen,
            ];
        })->all();

        $pdf = Pdf::loadView('preventif.pdf_checklist', compact('documents'))
            ->setPaper('a4', 'portrait');

        $namaFile = 'Preventive_Gabungan_' . count($documents) . 'Unit_' . date('Ymd_His') . '.pdf';

        return $pdf->download($namaFile);
    }
}