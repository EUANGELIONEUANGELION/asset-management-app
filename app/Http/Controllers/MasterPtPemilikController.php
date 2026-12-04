<?php

namespace App\Http\Controllers;

use App\Models\MasterPtPemilik;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class MasterPtPemilikController extends Controller
{
    private const FIELD = ['kode_pt', 'nama_pt', 'keterangan', 'is_active'];

    // ────────────────────────────────────────────────────────
    // HELPER AUDIT TRAIL (Spatie Activitylog)
    // ────────────────────────────────────────────────────────

    private function catat(string $event, string $deskripsi, Model $model, array $properties = []): void
    {
        activity('master_pt_pemilik')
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

    private function namaAktor(): string
    {
        $user = Auth::user();

        return $user->nama ?? $user->name ?? 'Sistem';
    }

    public function index()
    {
        $ptList = MasterPtPemilik::withCount('asets')->orderBy('nama_pt')->get();
        return view('master_pt.index', compact('ptList'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'kode_pt'    => 'required|string|max:20|unique:master_pt_pemilik,kode_pt',
            'nama_pt'    => 'required|string|max:150',
            'keterangan' => 'nullable|string|max:255',
        ]);

        DB::transaction(function () use ($request) {
            $pt = MasterPtPemilik::create([
                'kode_pt'    => strtoupper(trim($request->kode_pt)),
                'nama_pt'    => trim($request->nama_pt),
                'keterangan' => $request->keterangan,
                'is_active'  => 1,
            ]);

            $this->catat(
                'created',
                "PT Pemilik ditambahkan: \"{$pt->kode_pt} - {$pt->nama_pt}\" | Status: Aktif | Oleh: {$this->namaAktor()}.",
                $pt,
                ['attributes' => $pt->only(self::FIELD)]
            );
        });

        return redirect()->route('master_pt.index')->with('toast_success', 'PT Pemilik berhasil ditambahkan.');
    }

    public function update(Request $request, $id)
    {
        $pt = MasterPtPemilik::findOrFail($id);

        $request->validate([
            'kode_pt'    => 'required|string|max:20|unique:master_pt_pemilik,kode_pt,' . $id,
            'nama_pt'    => 'required|string|max:150',
            'keterangan' => 'nullable|string|max:255',
        ]);

        DB::transaction(function () use ($request, $pt) {
            $lama = "{$pt->kode_pt} - {$pt->nama_pt}";

            $pt->fill([
                'kode_pt'    => strtoupper(trim($request->kode_pt)),
                'nama_pt'    => trim($request->nama_pt),
                'keterangan' => $request->keterangan,
            ]);
            $perubahan = $this->perubahan($pt);
            $pt->save();

            if (empty($perubahan['attributes'])) {
                return;
            }

            $this->catat(
                'updated',
                "PT Pemilik diperbarui: \"{$lama}\" → \"{$pt->kode_pt} - {$pt->nama_pt}\" | Oleh: {$this->namaAktor()}.",
                $pt,
                $perubahan
            );
        });

        return redirect()->route('master_pt.index')->with('toast_success', 'PT Pemilik berhasil diperbarui.');
    }

    public function destroy($id)
    {
        $pt = MasterPtPemilik::findOrFail($id);

        if ($pt->asets()->exists()) {
            return redirect()->route('master_pt.index')->with('toast_error', 'Gagal hapus! PT ini masih terikat dengan unit aset.');
        }

        DB::transaction(function () use ($pt) {
            // Catat SEBELUM data dihapus
            $this->catat(
                'deleted',
                "PT Pemilik dihapus: \"{$pt->kode_pt} - {$pt->nama_pt}\" | Oleh: {$this->namaAktor()}.",
                $pt,
                ['old' => $pt->only(self::FIELD)]
            );

            $pt->delete();
        });

        return redirect()->route('master_pt.index')->with('toast_success', 'PT Pemilik berhasil dihapus.');
    }
}