@extends('layouts.app')

@section('title', 'Tambah Kategori Baru')

@section('content')
<div class="w-full min-h-screen bg-[#f3f3f4] p-4 sm:p-6 flex flex-col items-center justify-start">
    <div class="w-full max-w-md">

        {{-- Navigasi Kembali & Header --}}
        <div class="flex items-center gap-3 mb-5">
            <a href="{{ route('master_spek.index') }}"
               class="inline-flex items-center gap-1.5 bg-white hover:bg-gray-100 text-gray-600 border border-gray-300 px-3 py-1.5 rounded text-xs font-semibold shadow-xs transition no-underline">
                <i class="fa fa-arrow-left"></i> Kembali
            </a>
            <h2 class="text-base font-bold text-gray-700 m-0 flex items-center gap-2">
                <i class="fa fa-plus-circle text-[#1ab394]"></i> Tambah Kategori Baru
            </h2>
        </div>

        {{-- Form Box --}}
        <div class="bg-white border border-[#e7eaec] rounded shadow-xs overflow-hidden">
            <div class="border-b border-gray-100 px-5 py-3.5 bg-gray-50/50">
                <h3 class="text-xs font-bold text-gray-700 uppercase tracking-wider m-0">
                    Form Pendaftaran Kategori
                </h3>
            </div>

            <div class="p-5 sm:p-6">
                <form method="POST" action="{{ route('master_spek.kategori.store') }}" class="m-0 space-y-4">
                    @csrf

                    {{-- Nama Tampil --}}
                    <div>
                        <label class="block text-xs font-bold text-gray-700 uppercase mb-1 tracking-wider">
                            Nama Tampil <span class="text-red-500">*</span>
                        </label>
                        <input type="text"
                               name="nama_tampil"
                               value="{{ old('nama_tampil') }}"
                               placeholder="Contoh: Laptop / Notebook"
                               oninput="previewKode(this.value)"
                               required
                               class="w-full border @error('nama_tampil') border-red-500 @else border-gray-300 @enderror rounded px-3 py-2 text-xs focus:outline-none focus:border-[#1ab394] font-medium text-gray-700 shadow-3xs">
                        @error('nama_tampil')
                            <p class="text-red-500 text-[11px] font-semibold mt-1 mb-0">{{ $message }}</p>
                        @enderror
                    </div>

                    {{-- Preview Kode Otomatis --}}
                    <div id="kode-preview-box" class="{{ old('nama_tampil') ? '' : 'hidden' }}">
                        <label class="block text-xs font-bold text-gray-500 uppercase mb-1 tracking-wider">
                            Kode (Otomatis)
                        </label>
                        <div id="kode-preview"
                             class="w-full border border-gray-200 bg-gray-50 rounded px-3 py-2 text-xs font-mono font-bold text-[#1ab394] tracking-widest select-all">
                            {{-- Isi ulang jika ada old value (misal setelah validasi gagal) --}}
                            @if(old('nama_tampil'))
                                {{ strtoupper(preg_replace('/[^A-Z0-9]+/', '_', strtoupper(trim(old('nama_tampil'))))) }}
                            @endif
                        </div>
                        <p class="text-[10px] text-gray-400 mt-1 m-0">
                            Kode di-generate otomatis dari nama tampil dan tidak bisa diubah setelah disimpan.
                        </p>
                    </div>

                    {{-- Tombol Submit --}}
                    <div class="pt-2">
                        <button type="submit"
                                class="w-full bg-[#1ab394] hover:bg-[#18a689] text-white px-4 py-2.5 rounded text-xs font-bold transition shadow-xs border-0 cursor-pointer flex items-center justify-center gap-1.5">
                            <i class="fa fa-save"></i> Simpan Kategori
                        </button>
                    </div>
                </form>
            </div>
        </div>

    </div>
</div>

<script>
    function previewKode(nilai) {
        var box  = document.getElementById('kode-preview-box');
        var prev = document.getElementById('kode-preview');
        if (!nilai.trim()) {
            box.classList.add('hidden');
            prev.textContent = '';
            return;
        }
        var kode = nilai.toUpperCase().replace(/[^A-Z0-9]+/g, '_').replace(/^_+|_+$/g, '');
        prev.textContent = kode;
        box.classList.remove('hidden');
    }
</script>
@endsection