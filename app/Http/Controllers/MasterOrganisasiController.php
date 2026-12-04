<?php

namespace App\Http\Controllers;

use App\Models\MasterDepartemen;
use App\Models\MasterLokasi;
use App\Models\MasterSubDepartemen;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;

class MasterOrganisasiController extends Controller
{
    private const FIELD_LOKASI = ['nama_lokasi', 'is_active'];
    private const FIELD_DEPT   = ['nama_departemen', 'is_active'];
    private const FIELD_SUB    = ['departemen_id', 'nama_sub_departemen', 'is_active'];

    // ────────────────────────────────────────────────────────
    // HELPER AUDIT TRAIL (Spatie Activitylog)
    // ────────────────────────────────────────────────────────

    private function catat(string $logName, string $event, string $deskripsi, Model $model, array $properties = []): void
    {
        activity($logName)
            ->performedOn($model)
            ->causedBy(Auth::user())
            ->event($event)
            ->withProperties($properties)
            ->log($deskripsi);
    }

    /** Ambil kolom yang berubah. Panggil setelah fill() dan SEBELUM save(). */
    private function perubahan(Model $model): array
    {
        $baru = $model->getDirty();
        unset($baru['updated_at']);

        return ['old' => array_intersect_key($model->getOriginal(), $baru), 'attributes' => $baru];
    }

    private function statusTeks(array $perubahan): string
    {
        if (!array_key_exists('is_active', $perubahan['attributes'])) {
            return '';
        }

        $teks = fn ($v) => (int) $v === 1 ? 'Aktif' : 'Nonaktif';

        return ' | Status: ' . $teks($perubahan['old']['is_active'] ?? 0)
            . ' → ' . $teks($perubahan['attributes']['is_active']);
    }

    private function namaAktor(): string
    {
        $user = Auth::user();

        return $user->nama ?? $user->name ?? 'Petugas';
    }

    private function namaDepartemen($id): string
    {
        return MasterDepartemen::withoutGlobalScope('aktif')->find($id)?->nama_departemen ?? '-';
    }

    /**
     * Halaman index master organisasi (Lokasi & Departemen)
     */
    public function index(Request $request)
    {
        $activeTab = $request->get('tab', 'lokasi');

        $lokasiList = MasterLokasi::withoutGlobalScope('aktif')
            ->when($request->search_lokasi, function ($q, $search) {
                $q->where('nama_lokasi', 'like', "%{$search}%");
            })->latest('id')->paginate(15, ['*'], 'page_lokasi')->withQueryString();

        $departemenList = MasterDepartemen::withoutGlobalScope('aktif')
            ->with(['subDepartemen' => fn ($q) => $q->withoutGlobalScope('aktif')])
            ->when($request->search_dept, function ($q, $search) {
                $q->where('nama_departemen', 'like', "%{$search}%");
            })->latest('id')->paginate(15, ['*'], 'page_dept')->withQueryString();

        return view('master_organisasi.index', compact(
            'lokasiList',
            'departemenList',
            'activeTab'
        ));
    }

    // ────────────────────────────────────────────────────────
    // CRUD MASTER LOKASI
    // ────────────────────────────────────────────────────────

    public function storeLokasi(Request $request)
    {
        $request->validate([
            'nama_lokasi' => 'required|string|max:255|unique:master_lokasi,nama_lokasi',
        ], [
            'nama_lokasi.required' => 'Nama lokasi kantor wajib diisi!',
            'nama_lokasi.unique'   => 'Nama lokasi kantor ini sudah terdaftar!',
        ]);

        $lokasi = DB::transaction(function () use ($request) {
            $lokasi = MasterLokasi::create([
                'nama_lokasi' => trim($request->nama_lokasi),
                'is_active'   => 1,
            ]);

            $this->catat(
                'master_lokasi',
                'created',
                "Lokasi baru ditambahkan: \"{$lokasi->nama_lokasi}\" oleh {$this->namaAktor()}.",
                $lokasi,
                ['attributes' => $lokasi->only(self::FIELD_LOKASI)]
            );

            return $lokasi;
        });

        return redirect()->route('master-organisasi.index', ['tab' => 'lokasi'])
            ->with('toast_success', "Lokasi kantor [{$lokasi->nama_lokasi}] berhasil ditambahkan.");
    }

    public function updateLokasi(Request $request, $id)
    {
        $lokasi   = MasterLokasi::withoutGlobalScope('aktif')->findOrFail($id);
        $namaLama = $lokasi->nama_lokasi;
        $namaBaru = trim($request->nama_lokasi);

        $request->validate([
            'nama_lokasi' => [
                'required',
                'string',
                'max:255',
                Rule::unique('master_lokasi', 'nama_lokasi')->ignore($id),
            ],
            'is_active' => 'required|boolean',
        ], [
            'nama_lokasi.required' => 'Nama lokasi kantor wajib diisi!',
            'nama_lokasi.unique'   => 'Nama lokasi kantor ini sudah digunakan oleh entri lain!',
        ]);

        DB::transaction(function () use ($lokasi, $request, $id, $namaLama, $namaBaru) {
            $lokasi->fill([
                'nama_lokasi' => $namaBaru,
                'is_active'   => (int) $request->boolean('is_active'),
            ]);
            $perubahan = $this->perubahan($lokasi);
            $lokasi->save();

            // Selaraskan riwayat di tabel perpindahan_aset
            $terdampak = 0;
            if (Schema::hasTable('perpindahan_aset')) {
                $terdampak = DB::table('perpindahan_aset')
                    ->where('master_lokasi_id', $id)
                    ->orWhere('lokasi_ruang', $namaLama)
                    ->update([
                        'master_lokasi_id' => $id,
                        'lokasi_ruang'     => $namaBaru,
                    ]);
            }

            if (empty($perubahan['attributes'])) {
                return;
            }

            $deskripsi = $namaLama !== $namaBaru
                ? "Lokasi diperbarui: \"{$namaLama}\" → \"{$namaBaru}\""
                : "Lokasi diperbarui: \"{$namaLama}\"";
            $deskripsi .= $this->statusTeks($perubahan);
            if ($namaLama !== $namaBaru) {
                $deskripsi .= " | Riwayat perpindahan aset diselaraskan: {$terdampak} baris";
            }

            $this->catat('master_lokasi', 'updated', "{$deskripsi} | Oleh: {$this->namaAktor()}.", $lokasi, $perubahan);
        });

        return redirect()->route('master-organisasi.index', ['tab' => 'lokasi'])
            ->with('toast_success', "Data lokasi kantor [{$namaBaru}] berhasil diperbarui.");
    }

    // ────────────────────────────────────────────────────────
    // CRUD MASTER DEPARTEMEN
    // ────────────────────────────────────────────────────────

    public function storeDepartemen(Request $request)
    {
        $request->validate([
            'nama_departemen' => 'required|string|max:255|unique:master_departemen,nama_departemen',
        ], [
            'nama_departemen.required' => 'Nama departemen wajib diisi!',
            'nama_departemen.unique'   => 'Nama departemen ini sudah terdaftar!',
        ]);

        $dept = DB::transaction(function () use ($request) {
            $dept = MasterDepartemen::create([
                'nama_departemen' => trim($request->nama_departemen),
                'is_active'       => 1,
            ]);

            $this->catat(
                'master_departemen',
                'created',
                "Departemen baru ditambahkan: \"{$dept->nama_departemen}\" oleh {$this->namaAktor()}.",
                $dept,
                ['attributes' => $dept->only(self::FIELD_DEPT)]
            );

            return $dept;
        });

        return redirect()->route('master-organisasi.index', ['tab' => 'departemen'])
            ->with('toast_success', "Departemen [{$dept->nama_departemen}] berhasil ditambahkan.");
    }

    public function updateDepartemen(Request $request, $id)
    {
        $dept     = MasterDepartemen::withoutGlobalScope('aktif')->findOrFail($id);
        $namaLama = $dept->nama_departemen;
        $namaBaru = trim($request->nama_departemen);

        $request->validate([
            'nama_departemen' => [
                'required',
                'string',
                'max:255',
                Rule::unique('master_departemen', 'nama_departemen')->ignore($id),
            ],
            'is_active' => 'required|boolean',
        ], [
            'nama_departemen.required' => 'Nama departemen wajib diisi!',
            'nama_departemen.unique'   => 'Nama departemen ini sudah digunakan oleh entri lain!',
        ]);

        DB::transaction(function () use ($dept, $request, $id, $namaLama, $namaBaru) {
            $dept->fill([
                'nama_departemen' => $namaBaru,
                'is_active'       => (int) $request->boolean('is_active'),
            ]);
            $perubahan = $this->perubahan($dept);
            $dept->save();

            $terdampak = 0;
            if (Schema::hasTable('perpindahan_aset')) {
                $terdampak = DB::table('perpindahan_aset')
                    ->where('master_departemen_id', $id)
                    ->orWhere('departemen', $namaLama)
                    ->update([
                        'master_departemen_id' => $id,
                        'departemen'           => $namaBaru,
                    ]);
            }

            if (empty($perubahan['attributes'])) {
                return;
            }

            $deskripsi = $namaLama !== $namaBaru
                ? "Departemen diperbarui: \"{$namaLama}\" → \"{$namaBaru}\""
                : "Departemen diperbarui: \"{$namaLama}\"";
            $deskripsi .= $this->statusTeks($perubahan);
            if ($namaLama !== $namaBaru) {
                $deskripsi .= " | Riwayat perpindahan aset diselaraskan: {$terdampak} baris";
            }

            $this->catat('master_departemen', 'updated', "{$deskripsi} | Oleh: {$this->namaAktor()}.", $dept, $perubahan);
        });

        return redirect()->route('master-organisasi.index', ['tab' => 'departemen'])
            ->with('toast_success', "Data departemen [{$namaBaru}] berhasil diperbarui.");
    }

    // ────────────────────────────────────────────────────────
    // CRUD SUB DEPARTEMEN
    // ────────────────────────────────────────────────────────

    public function storeSubDepartemen(Request $request)
    {
        $deptId = $request->input('departemen_id') ?? $request->input('master_departemen_id');
        $request->merge(['departemen_id' => $deptId]);

        $request->validate([
            'departemen_id'       => ['required', Rule::exists('master_departemen', 'id')->where('is_active', 1)],
            'nama_sub_departemen' => 'required|string|max:255',
        ], [
            'departemen_id.required'       => 'Departemen induk wajib dipilih!',
            'departemen_id.exists'         => 'Departemen induk tidak ditemukan atau sudah nonaktif!',
            'nama_sub_departemen.required' => 'Nama sub departemen wajib diisi!',
        ]);

        $sub = DB::transaction(function () use ($request, $deptId) {
            $sub = MasterSubDepartemen::create([
                'departemen_id'       => $deptId,
                'nama_sub_departemen' => trim($request->nama_sub_departemen),
                'is_active'           => 1,
            ]);

            $this->catat(
                'master_sub_departemen',
                'created',
                "Sub Departemen baru ditambahkan: \"{$sub->nama_sub_departemen}\" di bawah Departemen: \""
                    . $this->namaDepartemen($deptId) . "\" oleh {$this->namaAktor()}.",
                $sub,
                ['attributes' => $sub->only(self::FIELD_SUB)]
            );

            return $sub;
        });

        return redirect()->route('master-organisasi.index', ['tab' => 'departemen'])
            ->with('toast_success', "Sub Departemen [{$sub->nama_sub_departemen}] berhasil ditambahkan.");
    }

    public function updateSubDepartemen(Request $request, $id)
    {
        $sub      = MasterSubDepartemen::withoutGlobalScope('aktif')->findOrFail($id);
        $namaLama = $sub->nama_sub_departemen;
        $namaBaru = trim($request->nama_sub_departemen);

        $request->validate([
            'nama_sub_departemen' => 'required|string|max:255',
            'is_active'           => 'required|boolean',
        ], [
            'nama_sub_departemen.required' => 'Nama sub departemen wajib diisi!',
        ]);

        DB::transaction(function () use ($sub, $request, $namaLama, $namaBaru) {
            $sub->fill([
                'nama_sub_departemen' => $namaBaru,
                'is_active'           => (int) $request->boolean('is_active'),
            ]);
            $perubahan = $this->perubahan($sub);
            $sub->save();

            $terdampak = 0;
            if (Schema::hasTable('perpindahan_aset')) {
                $terdampak = DB::table('perpindahan_aset')
                    ->where('sub_departemen', $namaLama)
                    ->update(['sub_departemen' => $namaBaru]);
            }

            if (empty($perubahan['attributes'])) {
                return;
            }

            $induk     = $this->namaDepartemen($sub->departemen_id);
            $deskripsi = $namaLama !== $namaBaru
                ? "Sub Departemen diperbarui (Departemen: {$induk}): \"{$namaLama}\" → \"{$namaBaru}\""
                : "Sub Departemen diperbarui (Departemen: {$induk}): \"{$namaLama}\"";
            $deskripsi .= $this->statusTeks($perubahan);
            if ($namaLama !== $namaBaru) {
                $deskripsi .= " | Riwayat perpindahan aset diselaraskan: {$terdampak} baris";
            }

            $this->catat('master_sub_departemen', 'updated', "{$deskripsi} | Oleh: {$this->namaAktor()}.", $sub, $perubahan);
        });

        return redirect()->route('master-organisasi.index', ['tab' => 'departemen'])
            ->with('toast_success', "Sub Departemen [{$namaBaru}] berhasil diperbarui.");
    }

    public function deleteSubDepartemen($id)
    {
        $sub = MasterSubDepartemen::withoutGlobalScope('aktif')->findOrFail($id);

        $terpakai = false;
        if (Schema::hasTable('perpindahan_aset')) {
            $terpakai = DB::table('perpindahan_aset')
                ->where('sub_departemen', $sub->nama_sub_departemen)
                ->exists();
        }

        if ($terpakai) {
            return redirect()->route('master-organisasi.index', ['tab' => 'departemen'])
                ->with('toast_error', "⛔ Gagal menghapus! Sub Departemen \"{$sub->nama_sub_departemen}\" masih terikat pada riwayat distribusi aset.");
        }

        DB::transaction(function () use ($sub) {
            // Catat SEBELUM data dihapus
            $this->catat(
                'master_sub_departemen',
                'deleted',
                "Sub Departemen \"{$sub->nama_sub_departemen}\" (Departemen: "
                    . $this->namaDepartemen($sub->departemen_id) . ") dihapus oleh {$this->namaAktor()}.",
                $sub,
                ['old' => $sub->only(self::FIELD_SUB)]
            );

            $sub->delete();
        });

        return redirect()->route('master-organisasi.index', ['tab' => 'departemen'])
            ->with('toast_success', 'Sub Departemen berhasil dihapus.');
    }

    // ────────────────────────────────────────────────────────
    // API AJAX
    // ────────────────────────────────────────────────────────

    public function getSubDepartemenByDept(Request $request)
    {
        $deptName = $request->get('departemen');
        $dept = MasterDepartemen::where('nama_departemen', $deptName)->first();

        if (!$dept) {
            return response()->json([]);
        }

        $subs = MasterSubDepartemen::where('departemen_id', $dept->id)
            ->where('is_active', true)
            ->orderBy('nama_sub_departemen')
            ->pluck('nama_sub_departemen');

        return response()->json($subs);
    }
}