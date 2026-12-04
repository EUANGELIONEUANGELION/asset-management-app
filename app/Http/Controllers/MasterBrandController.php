<?php

namespace App\Http\Controllers;

use App\Models\MasterBrand;
use Illuminate\Http\Request;

class MasterBrandController extends Controller
{
    /**
     * Menampilkan daftar brand (Mendukung HTML & AJAX Live Search).
     */
    public function index(Request $request)
    {
        $query = MasterBrand::query();

        if ($request->filled('search')) {
            $search = trim($request->search);
            $query->where(function ($q) use ($search) {
                $q->where('nama_brand', 'like', "%{$search}%")
                  ->orWhere('kode_brand', 'like', "%{$search}%")
                  ->orWhere('keterangan', 'like', "%{$search}%");
            });
        }

        if ($request->filled('status')) {
            $query->where('is_active', $request->status === '1');
        }

        // Response untuk AJAX Live Search
        if ($request->ajax()) {
            $brands = $query->orderBy('nama_brand', 'asc')->get();
            return response()->json([
                'status' => 'success',
                'data'   => $brands,
                'total'  => $brands->count(),
            ]);
        }

        $brands = $query->orderBy('nama_brand', 'asc')
            ->paginate(18)
            ->withQueryString();

        return view('master_brand.index', compact('brands'));
    }

    /**
     * Simpan data brand baru.
     */
    public function store(Request $request)
    {
        $request->validate([
            'nama_brand' => 'required|string|max:100|unique:master_brand,nama_brand',
            'kode_brand' => 'nullable|string|max:50',
            'keterangan' => 'nullable|string|max:500',
            'is_active'  => 'nullable|boolean',
        ]);

        MasterBrand::create([
            'nama_brand' => trim($request->nama_brand),
            'kode_brand' => $request->kode_brand ? strtoupper(trim($request->kode_brand)) : null,
            'keterangan' => $request->keterangan ? trim($request->keterangan) : null,
            'is_active'  => $request->has('is_active'),
        ]);

        return redirect()->route('master_brand.index')
            ->with('toast_success', 'Brand baru berhasil ditambahkan.');
    }

    /**
     * Perbarui data brand yang sudah ada.
     */
    public function update(Request $request, $id)
    {
        $brand = MasterBrand::findOrFail($id);

        $request->validate([
            'nama_brand' => 'required|string|max:100|unique:master_brand,nama_brand,' . $id,
            'kode_brand' => 'nullable|string|max:50',
            'keterangan' => 'nullable|string|max:500',
            'is_active'  => 'nullable|boolean',
        ]);

        $brand->update([
            'nama_brand' => trim($request->nama_brand),
            'kode_brand' => $request->kode_brand ? strtoupper(trim($request->kode_brand)) : null,
            'keterangan' => $request->keterangan ? trim($request->keterangan) : null,
            'is_active'  => $request->has('is_active'),
        ]);

        return redirect()->route('master_brand.index')
            ->with('toast_success', 'Data brand berhasil diperbarui.');
    }

    /**
     * Hapus data brand.
     */
    public function destroy($id)
    {
        $brand = MasterBrand::findOrFail($id);
        $nama  = $brand->nama_brand;
        $brand->delete();

        return redirect()->route('master_brand.index')
            ->with('toast_success', "Brand '{$nama}' berhasil dihapus.");
    }
}