@extends('layouts.app')

@section('title', 'Master PT Pemilik Aset')

@section('content')
<div class="w-full min-h-screen bg-[#f3f3f4] p-4 sm:p-6 flex flex-col">
    
    {{-- Header Halaman --}}
    <div class="bg-white border border-[#e7eaec] rounded px-6 py-4 flex flex-col sm:flex-row justify-between items-start sm:items-center gap-3 mb-6 shadow-xs">
        <div>
            <h2 class="text-base font-bold text-gray-700 m-0 flex items-center gap-2">
                <i class="fa fa-building text-[#1ab394]"></i> Master PT Pemilik Aset
            </h2>
            <p class="text-xs text-gray-400 mt-0.5 m-0">Entitas legalitas kepemilikan unit inventaris logistik PT Wismilak</p>
        </div>
        <button type="button" onclick="openTambahPtModal()" 
            class="inline-flex items-center gap-1.5 bg-[#1ab394] hover:bg-[#18a689] text-white px-3.5 py-2 rounded text-xs font-semibold shadow-xs transition border-0 cursor-pointer">
            <i class="fa fa-plus"></i> Tambah PT Pemilik
        </button>
    </div>

    {{-- Flash Notifications --}}
    @if(session('toast_success'))
        <div class="mb-4 p-3 bg-[#1ab394] text-white rounded text-xs font-bold flex items-center justify-between shadow-xs">
            <div class="flex items-center gap-2">
                <i class="fa fa-check-circle"></i>
                <span>{{ session('toast_success') }}</span>
            </div>
            <button type="button" onclick="this.parentElement.remove()" class="bg-transparent border-0 text-white font-bold cursor-pointer">&times;</button>
        </div>
    @endif
    @if(session('toast_error'))
        <div class="mb-4 p-3 bg-[#ed5565] text-white rounded text-xs font-bold flex items-center justify-between shadow-xs">
            <div class="flex items-center gap-2">
                <i class="fa fa-times-circle"></i>
                <span>{{ session('toast_error') }}</span>
            </div>
            <button type="button" onclick="this.parentElement.remove()" class="bg-transparent border-0 text-white font-bold cursor-pointer">&times;</button>
        </div>
    @endif

    {{-- Data Table Panel --}}
    <div class="bg-white border border-[#e7eaec] rounded shadow-xs overflow-hidden">
        <div class="px-5 py-3.5 border-b border-gray-100 flex justify-between items-center bg-gray-50/50">
            <h3 class="text-xs font-bold text-gray-700 uppercase tracking-wide m-0">Daftar Entitas PT Pemilik</h3>
            <span class="bg-emerald-50 text-emerald-700 border border-emerald-200 text-[11px] font-bold px-2 py-0.5 rounded">
                {{ count($ptList) }} Perusahaan Terdaftar
            </span>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-xs text-left border-collapse">
                <thead>
                    <tr class="bg-gray-50 border-b border-gray-200 text-gray-600 uppercase font-bold text-[10px] tracking-wider">
                        <th class="p-3 text-center" style="width: 50px;">No</th>
                        <th class="p-3 text-center" style="width: 140px;">Kode Singkat</th>
                        <th class="p-3">Nama Lengkap Perusahaan</th>
                        <th class="p-3">Keterangan / Wilayah</th>
                        <th class="p-3 text-center" style="width: 140px;">Unit Terdaftar</th>
                        <th class="p-3 text-center" style="width: 140px;">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 text-gray-700">
                    @forelse($ptList as $index =>$pt)
                        <tr class="hover:bg-gray-50/80 transition">
                            <td class="p-3 text-center text-gray-400 font-bold">{{ $index + 1 }}</td>
                            <td class="p-3 text-center font-mono font-bold text-[#1ab394]">
                                <span class="bg-emerald-50 border border-emerald-200 px-2 py-0.5 rounded">
                                    {{ $pt->kode_pt }}
                                </span>
                            </td>
                            <td class="p-3 font-bold text-gray-800">{{ $pt->nama_pt }}</td>
                            <td class="p-3 text-gray-500">{{ $pt->keterangan ?? '—' }}</td>
                            <td class="p-3 text-center">
                                <span class="bg-blue-50 text-blue-700 border border-blue-200 text-[10px] px-2 py-0.5 rounded font-semibold">
                                    {{ $pt->asets_count }} Unit
                                </span>
                            </td>
                            <td class="p-3 text-center">
                                <div class="inline-flex gap-1.5">
                                    <button type="button" 
                                        onclick="openEditPtModal({{ $pt->id }}, '{{$pt->kode_pt }}', '{{ addslashes($pt->nama_pt) }}', '{{ addslashes($pt->keterangan ?? '') }}')"
                                        class="bg-amber-500 hover:bg-amber-600 text-white px-2 py-1 rounded text-[10px] font-bold border-0 cursor-pointer shadow-xs transition">
                                        <i class="fa fa-pencil mr-0.5"></i> Edit
                                    </button>
                                    <button type="button" 
                                        onclick="openHapusPtModal({{ $pt->id }}, '{{ addslashes($pt->nama_pt) }}', {{$pt->asets_count }})"
                                        class="bg-red-500 hover:bg-red-600 text-white px-2 py-1 rounded text-[10px] font-bold border-0 cursor-pointer shadow-xs transition">
                                        <i class="fa fa-trash mr-0.5"></i> Hapus
                                    </button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="p-8 text-center text-gray-400 italic">Belum ada data entitas PT Pemilik.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

{{-- MODAL 1: TAMBAH PT PEMILIK --}}
<div id="modal-tambah-pt-overlay" class="fixed inset-0 bg-black/60 z-[90] hidden items-center justify-center backdrop-blur-xs p-4" style="display: none;">
    <div class="bg-white w-full max-w-md rounded-lg shadow-2xl overflow-hidden border border-gray-200 animate-fadeIn">
        <div class="bg-[#1ab394] px-5 py-3.5 text-white flex justify-between items-center">
            <h4 class="font-bold text-xs uppercase m-0 flex items-center gap-2">
                <i class="fa fa-building"></i> Tambah PT Pemilik
            </h4>
            <button type="button" onclick="closeTambahPtModal()" class="text-white text-lg bg-transparent border-0 cursor-pointer font-light outline-none">&times;</button>
        </div>
        <form action="{{ route('master_pt.store') }}" method="POST" class="p-5 space-y-3.5 m-0">
            @csrf
            <div>
                <label class="block text-[10px] font-bold text-gray-600 uppercase mb-1">Kode Singkat PT <span class="text-red-500">*</span></label>
                <input type="text" name="kode_pt" required maxlength="20" placeholder="Contoh: WIM, GMS, WAM" 
                    class="w-full border border-gray-300 rounded px-3 py-2 text-xs focus:outline-none focus:border-[#1ab394] font-mono uppercase">
            </div>
            <div>
                <label class="block text-[10px] font-bold text-gray-600 uppercase mb-1">Nama Lengkap Perusahaan <span class="text-red-500">*</span></label>
                <input type="text" name="nama_pt" required maxlength="150" placeholder="Contoh: PT Wismilak Inti Makmur Tbk" 
                    class="w-full border border-gray-300 rounded px-3 py-2 text-xs focus:outline-none focus:border-[#1ab394]">
            </div>
            <div>
                <label class="block text-[10px] font-bold text-gray-600 uppercase mb-1">Keterangan / Wilayah Kerja</label>
                <textarea name="keterangan" rows="3" placeholder="Holding pusat Surabaya, cabang logistik, dsb..." 
                    class="w-full border border-gray-300 rounded px-3 py-1.5 text-xs focus:outline-none focus:border-[#1ab394] resize-none"></textarea>
            </div>
            <div class="flex justify-end gap-2 pt-2 border-t border-gray-100">
                <button type="button" onclick="closeTambahPtModal()" class="px-3.5 py-1.5 text-xs text-gray-600 bg-white border border-gray-300 rounded cursor-pointer hover:bg-gray-50 transition">Batal</button>
                <button type="submit" class="px-4 py-1.5 text-xs text-white bg-[#1ab394] hover:bg-[#18a689] font-bold rounded border-0 cursor-pointer shadow-xs transition">Simpan</button>
            </div>
        </form>
    </div>
</div>

{{-- MODAL 2: EDIT PT PEMILIK --}}
<div id="modal-edit-pt-overlay" class="fixed inset-0 bg-black/60 z-[90] hidden items-center justify-center backdrop-blur-xs p-4" style="display: none;">
    <div class="bg-white w-full max-w-md rounded-lg shadow-2xl overflow-hidden border border-gray-200 animate-fadeIn">
        <div class="bg-amber-500 px-5 py-3.5 text-white flex justify-between items-center">
            <h4 class="font-bold text-xs uppercase m-0 flex items-center gap-2">
                <i class="fa fa-pencil"></i> Perbarui Data PT
            </h4>
            <button type="button" onclick="closeEditPtModal()" class="text-white text-lg bg-transparent border-0 cursor-pointer font-light outline-none">&times;</button>
        </div>
        <form id="form-edit-pt" method="POST" action="" class="p-5 space-y-3.5 m-0">
            @csrf
            @method('PUT')
            <div>
                <label class="block text-[10px] font-bold text-gray-600 uppercase mb-1">Kode Singkat PT <span class="text-red-500">*</span></label>
                <input type="text" name="kode_pt" id="edit-kode-pt" required maxlength="20" 
                    class="w-full border border-gray-300 rounded px-3 py-2 text-xs focus:outline-none focus:border-[#1ab394] font-mono uppercase">
            </div>
            <div>
                <label class="block text-[10px] font-bold text-gray-600 uppercase mb-1">Nama Lengkap Perusahaan <span class="text-red-500">*</span></label>
                <input type="text" name="nama_pt" id="edit-nama-pt" required maxlength="150" 
                    class="w-full border border-gray-300 rounded px-3 py-2 text-xs focus:outline-none focus:border-[#1ab394]">
            </div>
            <div>
                <label class="block text-[10px] font-bold text-gray-600 uppercase mb-1">Keterangan / Wilayah Kerja</label>
                <textarea name="keterangan" id="edit-keterangan" rows="3" 
                    class="w-full border border-gray-300 rounded px-3 py-1.5 text-xs focus:outline-none focus:border-[#1ab394] resize-none"></textarea>
            </div>
            <div class="flex justify-end gap-2 pt-2 border-t border-gray-100">
                <button type="button" onclick="closeEditPtModal()" class="px-3.5 py-1.5 text-xs text-gray-600 bg-white border border-gray-300 rounded cursor-pointer hover:bg-gray-50 transition">Batal</button>
                <button type="submit" class="px-4 py-1.5 text-xs text-white bg-amber-500 hover:bg-amber-600 font-bold rounded border-0 cursor-pointer shadow-xs transition">Simpan Perubahan</button>
            </div>
        </form>
    </div>
</div>

{{-- MODAL 3: HAPUS PT PEMILIK --}}
<div id="modal-hapus-pt-overlay" class="fixed inset-0 bg-black/60 z-[100] hidden items-center justify-center backdrop-blur-xs p-4" style="display: none;">
    <div class="bg-white w-full max-w-sm rounded-lg shadow-2xl overflow-hidden border border-red-200 animate-fadeIn">
        <div class="bg-red-600 px-4 py-3 text-white flex justify-between items-center">
            <h4 class="font-bold text-xs uppercase m-0 flex items-center gap-1.5">
                <i class="fa fa-trash"></i> Hapus PT Pemilik
            </h4>
            <button type="button" onclick="closeHapusPtModal()" class="text-white text-lg bg-transparent border-0 cursor-pointer font-light outline-none">&times;</button>
        </div>
        <div class="p-5 text-center text-xs text-gray-600 bg-white">
            <i class="fa fa-exclamation-triangle text-red-500 text-3xl mb-2 block"></i>
            <p id="hapus-pt-pesan" class="m-0 leading-relaxed"></p>
        </div>
        <form id="form-hapus-pt" method="POST" action="" class="m-0">
            @csrf
            @method('DELETE')
            <div class="flex justify-end gap-2 px-4 py-3 bg-gray-50 border-t border-gray-100">
                <button type="button" onclick="closeHapusPtModal()" class="px-3 py-1.5 text-xs text-gray-600 bg-white border border-gray-300 rounded cursor-pointer hover:bg-gray-100 font-semibold transition">Batal</button>
                <button type="submit" id="btn-submit-hapus-pt" class="px-4 py-1.5 text-xs text-white bg-red-600 hover:bg-red-700 font-bold rounded border-0 cursor-pointer shadow-xs transition">Hapus Mutlak</button>
            </div>
        </form>
    </div>
</div>

@push('scripts')
<script>
    function openTambahPtModal() {
        const modal = document.getElementById('modal-tambah-pt-overlay');
        modal.style.display = 'flex';
        document.body.style.overflow = 'hidden';
    }
    function closeTambahPtModal() {
        const modal = document.getElementById('modal-tambah-pt-overlay');
        modal.style.display = 'none';
        document.body.style.overflow = '';
    }

    function openEditPtModal(id, kode, nama, ket) {
        document.getElementById('form-edit-pt').action = '/master-pt/' + id;
        document.getElementById('edit-kode-pt').value = kode;
        document.getElementById('edit-nama-pt').value = nama;
        document.getElementById('edit-keterangan').value = ket;

        const modal = document.getElementById('modal-edit-pt-overlay');
        modal.style.display = 'flex';
        document.body.style.overflow = 'hidden';
    }
    function closeEditPtModal() {
        const modal = document.getElementById('modal-edit-pt-overlay');
        modal.style.display = 'none';
        document.body.style.overflow = '';
    }

    function openHapusPtModal(id, nama, totalAset) {
        document.getElementById('form-hapus-pt').action = '/master-pt/' + id;
        const btnSubmit = document.getElementById('btn-submit-hapus-pt');
        const pesan = document.getElementById('hapus-pt-pesan');

        if (totalAset > 0) {
            pesan.innerHTML = `Entitas <strong>${nama}</strong> memiliki <strong>${totalAset} unit aset aktif</strong>.<br><span class="text-red-500 font-bold">Hapus atau alihkan aset terkait terlebih dahulu sebelum menghapus PT ini.</span>`;
            btnSubmit.disabled = true;
            btnSubmit.classList.add('opacity-50', 'cursor-not-allowed');
        } else {
            pesan.innerHTML = `Yakin ingin menghapus permanen entitas PT <strong>${nama}</strong>?`;
            btnSubmit.disabled = false;
            btnSubmit.classList.remove('opacity-50', 'cursor-not-allowed');
        }

        const modal = document.getElementById('modal-hapus-pt-overlay');
        modal.style.display = 'flex';
        document.body.style.overflow = 'hidden';
    }
    function closeHapusPtModal() {
        const modal = document.getElementById('modal-hapus-pt-overlay');
        modal.style.display = 'none';
        document.body.style.overflow = '';
    }
</script>
@endpush
@endsection