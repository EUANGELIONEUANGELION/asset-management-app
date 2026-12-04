<?php

namespace App\Http\Controllers;

use App\Models\MasterRuangan;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class MasterRuanganController extends Controller
{
    private const FIELD = ['nama_ruangan', 'kode_ruangan', 'keterangan', 'is_active'];

    // ────────────────────────────────────────────────────────
    // HELPER AUDIT TRAIL (Spatie Activitylog)
    // ────────────────────────────────────────────────────────

    private function catat(string $event, string $deskripsi, Model $model, array $properties = []): void
    {
        if (function_exists('activity')) {
            activity('master_ruangan')
                ->performedOn($model)
                ->causedBy(Auth::user())
                ->event($event)
                ->withProperties($properties)
                ->log($deskripsi);
        }
    }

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

        return $user->nama ?? $user->name ?? 'Sistem';
    }

    /**
     * Helper: Menghitung jumlah aset yang sedang terikat ke ruangan ini.
     */
    private function hitungAsetTerikat(string $namaRuangan, int $ruanganId): int
    {
        $total = 0;

        // 1. Cek di tabel perpindahan_aset
        if (Schema::hasTable('perpindahan_aset')) {
            $total += DB::table('perpindahan_aset')
                ->where(function ($q) use ($namaRuangan, $ruanganId) {
                    if (Schema::hasColumn('perpindahan_aset', 'ruangan')) {
                        $q->orWhere('ruangan', $namaRuangan);
                    }
                    if (Schema::hasColumn('perpindahan_aset', 'master_ruangan_id')) {
                        $q->orWhere('master_ruangan_id', $ruanganId);
                    }
                })
                ->count();
        }

        // 2. Cek di tabel asset_attributes
        if (Schema::hasTable('asset_attributes')) {
            $total += DB::table('asset_attributes')
                ->whereIn('attribute_name', ['ruangan', 'ruang', 'master_ruangan'])
                ->where('attribute_value', $namaRuangan)
                ->count();
        }

        return $total;
    }

    /**
     * Menampilkan daftar ruangan (Mendukung HTML Biasa & AJAX Live Search).
     */
    public function index(Request $request)
    {
        $query = MasterRuangan::query();

        if ($request->filled('search')) {
            $search = trim($request->search);
            $query->where(function ($q) use ($search) {
                $q->where('nama_ruangan', 'like', "%{$search}%")
                  ->orWhere('kode_ruangan', 'like', "%{$search}%")
                  ->orWhere('keterangan', 'like', "%{$search}%");
            });
        }

        if ($request->filled('status')) {
            $query->where('is_active', $request->status === '1');
        }

        // Jika dipanggil via AJAX Live Search
        if ($request->ajax()) {
            $ruangan = $query->orderBy('nama_ruangan', 'asc')->get();

            $ruangan->transform(function ($item) {
                $count = $this->hitungAsetTerikat($item->nama_ruangan, $item->id);
                $item->total_aset_terikat = $count;
                $item->terikat_aset = ($count > 0);
                return $item;
            });

            return response()->json([
                'status' => 'success',
                'data'   => $ruangan,
                'total'  => $ruangan->count(),
            ]);
        }

        $ruangan = $query->orderBy('nama_ruangan', 'asc')
            ->paginate(18)
            ->withQueryString();

        $ruangan->getCollection()->transform(function ($item) {
            $count = $this->hitungAsetTerikat($item->nama_ruangan, $item->id);
            $item->total_aset_terikat = $count;
            $item->terikat_aset = ($count > 0);
            return $item;
        });

        return view('master_ruangan.index', compact('ruangan'));
    }

    /**
     * Simpan data ruangan baru.
     */
    public function store(Request $request)
    {
        $request->validate([
            'nama_ruangan' => 'required|string|max:255|unique:master_ruangan,nama_ruangan',
            'kode_ruangan' => 'nullable|string|max:50',
            'keterangan'   => 'nullable|string|max:500',
            'is_active'    => 'nullable|boolean',
        ]);

        DB::transaction(function () use ($request) {
            $ruangan = MasterRuangan::create([
                'nama_ruangan' => trim($request->nama_ruangan),
                'kode_ruangan' => $request->kode_ruangan ? trim($request->kode_ruangan) : null,
                'keterangan'   => $request->keterangan ? trim($request->keterangan) : null,
                'is_active'    => (int) $request->has('is_active'),
            ]);

            $this->catat(
                'created',
                "Ruangan ditambahkan: \"{$ruangan->nama_ruangan}\" | Oleh: {$this->namaAktor()}.",
                $ruangan,
                ['attributes' => $ruangan->only(self::FIELD)]
            );
        });

        return redirect()->route('master_ruangan.index')
            ->with('toast_success', 'Data ruangan berhasil ditambahkan.');
    }

    /**
     * Perbarui data ruangan yang sudah ada & sinkronisasi data relasi teks.
     */
    public function update(Request $request, $id)
    {
        $ruangan = MasterRuangan::findOrFail($id);

        $request->validate([
            'nama_ruangan' => 'required|string|max:255|unique:master_ruangan,nama_ruangan,' . $id,
            'kode_ruangan' => 'nullable|string|max:50',
            'keterangan'   => 'nullable|string|max:500',
            'is_active'    => 'nullable|boolean',
        ]);

        DB::transaction(function () use ($request, $ruangan, $id) {
            $namaLama = $ruangan->nama_ruangan;
            $namaBaru = trim($request->nama_ruangan);

            $ruangan->fill([
                'nama_ruangan' => $namaBaru,
                'kode_ruangan' => $request->kode_ruangan ? trim($request->kode_ruangan) : null,
                'keterangan'   => $request->keterangan ? trim($request->keterangan) : null,
                'is_active'    => (int) $request->has('is_active'),
            ]);
            $perubahan = $this->perubahan($ruangan);
            $ruangan->save();

            // Jika nama ruangan berganti, sinkronkan ke tabel riwayat perpindahan aset
            if ($namaLama !== $namaBaru) {
                if (Schema::hasTable('perpindahan_aset') && Schema::hasColumn('perpindahan_aset', 'ruangan')) {
                    DB::table('perpindahan_aset')
                        ->where('ruangan', $namaLama)
                        ->update(['ruangan' => $namaBaru]);
                }

                if (Schema::hasTable('asset_attributes')) {
                    DB::table('asset_attributes')
                        ->whereIn('attribute_name', ['ruangan', 'ruang', 'master_ruangan'])
                        ->where('attribute_value', $namaLama)
                        ->update(['attribute_value' => $namaBaru]);
                }
            }

            if (empty($perubahan['attributes'])) {
                return;
            }

            $deskripsi = $namaLama !== $ruangan->nama_ruangan
                ? "Ruangan diperbarui: \"{$namaLama}\" → \"{$ruangan->nama_ruangan}\""
                : "Ruangan diperbarui: \"{$namaLama}\"";
            $deskripsi .= $this->statusTeks($perubahan);

            $this->catat('updated', "{$deskripsi} | Oleh: {$this->namaAktor()}.", $ruangan, $perubahan);
        });

        return redirect()->route('master_ruangan.index')
            ->with('toast_success', 'Data ruangan berhasil diperbarui.');
    }

    /**
     * Hapus data ruangan (Hanya jika tidak terikat ke aset mana pun).
     */
    public function destroy($id)
    {
        $ruangan = MasterRuangan::findOrFail($id);
        $nama    = $ruangan->nama_ruangan;

        // GUARD: Cek keterikatan aset
        $terikat = $this->hitungAsetTerikat($nama, $ruangan->id);
        if ($terikat > 0) {
            return redirect()->route('master_ruangan.index')
                ->with('toast_error', "⛔ Gagal menghapus! Ruangan \"{$nama}\" masih terikat pada {$terikat} data aset / riwayat distribusi. Silakan ubah statusnya menjadi Nonaktif jika tidak ingin digunakan lagi.");
        }

        DB::transaction(function () use ($ruangan, $nama) {
            $this->catat(
                'deleted',
                "Ruangan dihapus: \"{$nama}\" | Oleh: {$this->namaAktor()}.",
                $ruangan,
                ['old' => $ruangan->only(self::FIELD)]
            );

            $ruangan->delete();
        });

        return redirect()->route('master_ruangan.index')
            ->with('toast_success', "Ruangan '{$nama}' berhasil dihapus.");
    }
}