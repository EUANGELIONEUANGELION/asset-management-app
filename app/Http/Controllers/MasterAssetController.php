<?php

namespace App\Http\Controllers;

use App\Models\Aset;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class MasterAssetController extends Controller
{
    /**
     * INDEX — Menampilkan Semua Daftar Aset Komplit (Inventory Asset Global)
     */
    public function index(Request $request)
    {
        // Menggunakan relasi creator bawaan model untuk menghindari N+1 query bjiir
        $query = Aset::with(['creator']);

        // ── ENGINE PENCARIAN GLOBAL BARANG ──
        if ($request->filled('search')) {
            $search = '%' . trim($request->search) . '%';
            $query->where(function ($q) use ($search) {
                $q->where('no_aset', 'like', $search)
                  ->orWhere('no_sap', 'like', $search)
                  ->orWhere('rfid_code', 'like', $search)
                  ->orWhereHas('attributes', function ($sub) use ($search) {
                      $sub->where('attribute_value', 'like', $search);
                  });
            });
        }

        // ── ENGINE SARINGAN KATEGORI (EAV FILTER) ──
        if ($request->filled('filter_jenis')) {
            $query->whereIn('id', function ($sub) use ($request) {
                $sub->select('aset_id')
                    ->from('asset_attributes')
                    ->where('attribute_name', 'jenis')
                    ->where('attribute_value', $request->filter_jenis);
            });
        }

        $assets = $query->latest()->get();

        // Menyusun map atribut dinamis EAV per aset agar Blade tinggal panggil instan
        $assetAttributesMap = [];
        foreach ($assets as $asset) {
            $assetAttributesMap[$asset->id] = DB::table('asset_attributes')
                ->where('aset_id', $asset->id)
                ->pluck('attribute_value', 'attribute_name')
                ->toArray();
        }

        // Alamat view resmi diarahkan ke folder inventory_aset sesuai titah bjiir
        return view('inventory_aset.index', compact('assets', 'assetAttributesMap'));
    }

    /**
     * SHOW — Menampilkan Rincian Detail Sensual Atribut EAV & Galeri Foto Unit
     */
    public function show($id)
    {
        $asset = Aset::with(['creator'])->findOrFail($id);

        // Ambil semua atribut dinamis EAV milik aset ini tanpa sisa
        $attributes = DB::table('asset_attributes')
            ->where('aset_id', $id)
            ->get(['attribute_name', 'attribute_value']);

        // Ambil semua dokumentasi berkas foto bukti fisik unit
        $fotos = DB::table('dokumentasi_aset')
            ->where('aset_id', $id)
            ->get(['url_foto', 'kondisi', 'keterangan', 'created_at']);

        // FIXED: Alamat dialihkan ke folder inventory_aset bjiir
        return view('inventory_aset.show', compact('asset', 'attributes', 'fotos'));
    }

    /**
     * DESTROY — Menghapus Aset Secara Permanen (Cascading Safeguard)
     */
    public function destroy($id)
    {
        // PROTEKSI WORKFLOW ROLE BASED ACCESS CONTROL (RBAC)
        if (Auth::user()->role === 'tim') {
            return redirect()->back()->with('toast_error', '⚠️ Hak akses ditolak! Tim lapangan hanya diizinkan melihat data.');
        }

        DB::transaction(function () use ($id) {
            $asset = Aset::findOrFail($id);

            // 1. Lenyapkan berkas fisik foto dokumentasi dari storage public local
            $fotoList = DB::table('dokumentasi_aset')->where('aset_id', $id)->get(['url_foto']);
            foreach ($fotoList as $f) {
                if ($f->url_foto && Storage::disk('public')->exists($f->url_foto)) {
                    Storage::disk('public')->delete($f->url_foto);
                }
            }

            // 2. Babat habis baris database relasional (EAV, Dokumentasi, dan Checkpoints Tugas)
            DB::table('asset_attributes')->where('aset_id', $id)->delete();
            DB::table('dokumentasi_aset')->where('aset_id', $id)->delete();
            
            // Cari tahu jika aset ini punya kaitan erat dengan assignments lama
            $assignmentIds = DB::table('assignments')->where('aset_id', $id)->pluck('id')->toArray();
            if (count($assignmentIds) > 0) {
                DB::table('assignment_checkpoints')->whereIn('assignment_id', $assignmentIds)->delete();
                DB::table('assignments')->where('aset_id', $id)->delete();
            }

            // 3. Eksekusi final delete pada baris core table aset
            $asset->delete();
        });

        // FIXED: Route redirect disesuaikan dengan rute inventory_aset sejati
        return redirect()->route('inventory_aset.index')
            ->with('toast_success', 'Data induk aset logistik berhasil dihapus permanen dari sistem!');
    }
}