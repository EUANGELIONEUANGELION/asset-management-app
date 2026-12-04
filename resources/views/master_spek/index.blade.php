@extends('layouts.app')

@section('title', 'Master Spesifikasi Aset')

@section('content')
<div class="w-full min-h-screen bg-[#f3f3f4] p-4 sm:p-6">

    {{-- Header --}}
    <div class="bg-white border border-[#e7eaec] rounded px-6 py-4 flex flex-col sm:flex-row justify-between items-start sm:items-center gap-3 mb-6 shadow-xs">
        <div>
            <h2 class="text-lg font-bold text-gray-700 m-0 flex items-center gap-2">
                <i class="fa fa-cogs text-[#1ab394]"></i> Master Spesifikasi Aset
            </h2>
            <p class="text-xs text-gray-400 mt-0.5 m-0">
                Kelola kategori dan atribut dinamis untuk masing-masing tipe perangkat.
            </p>
        </div>
        <button type="button" onclick="bukaModalTambah(true)"
                class="inline-flex items-center gap-1.5 bg-[#1ab394] hover:bg-[#18a689] text-white px-3.5 py-2 rounded text-xs font-semibold shadow-xs transition border-0 cursor-pointer">
            <i class="fa fa-plus"></i> Tambah Kategori
        </button>
    </div>

    {{-- Flash Toast Alerts --}}
    @if(session('toast_success'))
        <div class="mb-4 p-3 bg-[#1ab394] text-white rounded text-xs font-bold flex justify-between items-center shadow-xs animate-fadeIn">
            <span><i class="fa fa-check-circle mr-1.5"></i> {{ session('toast_success') }}</span>
            <button type="button" onclick="this.parentElement.remove()" class="bg-transparent border-0 text-white font-bold cursor-pointer text-base leading-none">&times;</button>
        </div>
    @endif

    @if(session('toast_warning'))
        <div class="mb-4 p-3 bg-[#f8ac59] text-white rounded text-xs font-bold flex justify-between items-center shadow-xs animate-fadeIn">
            <span><i class="fa fa-exclamation-triangle mr-1.5"></i> {{ session('toast_warning') }}</span>
            <button type="button" onclick="this.parentElement.remove()" class="bg-transparent border-0 text-white font-bold cursor-pointer text-base leading-none">&times;</button>
        </div>
    @endif

    @if(session('toast_error'))
        <div class="mb-4 p-3 bg-[#ed5565] text-white rounded text-xs font-bold flex justify-between items-center shadow-xs animate-fadeIn">
            <span><i class="fa fa-times-circle mr-1.5"></i> {{ session('toast_error') }}</span>
            <button type="button" onclick="this.parentElement.remove()" class="bg-transparent border-0 text-white font-bold cursor-pointer text-base leading-none">&times;</button>
        </div>
    @endif

    @if($errors->any())
        <div class="mb-4 p-3.5 bg-red-50 border border-red-200 text-red-700 rounded text-xs shadow-xs">
            <div class="font-bold flex items-center gap-1 mb-1"><i class="fa fa-exclamation-triangle"></i> Terjadi kesalahan validasi:</div>
            <ul class="list-disc pl-5 m-0 space-y-0.5">
                @foreach($errors->all() as $err)<li>{{ $err }}</li>@endforeach
            </ul>
        </div>
    @endif

    {{-- Grid Kategori --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
        @forelse($kategori as $kat)
            <div class="bg-white border border-[#e7eaec] rounded shadow-xs p-5 flex flex-col justify-between hover:border-[#1ab394] transition">
                <div>
                    <div class="flex items-center justify-between mb-1">
                        <h3 class="text-sm font-bold text-gray-800 m-0 flex items-center gap-2">
                            <i class="fa fa-cube text-[#1ab394]"></i>
                            <span class="font-mono">{{ $kat->kode }}</span>
                        </h3>
                        <div class="flex items-center gap-1.5">
                            @if(!($kat->is_active ?? true))
                                <span class="bg-gray-100 text-gray-500 border border-gray-200 text-[10px] font-bold px-1.5 py-0.5 rounded">Non-aktif</span>
                            @endif
                            <span class="bg-emerald-50 text-emerald-700 border border-emerald-200 text-[10px] font-bold px-2 py-0.5 rounded">
                                {{ $kat->spec_fields_count }} field
                            </span>
                        </div>
                    </div>
                    <p class="text-xs text-gray-500 m-0 mb-4 font-medium">{{ $kat->nama_tampil ?? '—' }}</p>
                </div>

                <div class="flex items-center gap-1.5 pt-3 border-t border-gray-100">
                    <a href="{{ route('master_spek.fields.manage', $kat->id) }}"
                       class="flex-1 bg-white border border-[#1ab394] text-[#1ab394] hover:bg-[#1ab394] hover:text-white px-2.5 py-1.5 rounded text-xs font-semibold text-center transition no-underline">
                        <i class="fa fa-list-ul mr-1"></i> Kelola Field
                    </a>

                    <button type="button"
                            onclick="bukaModalEdit({{ $kat->id }}, '{{ addslashes($kat->kode) }}', '{{ addslashes($kat->nama_tampil) }}', {{ ($kat->is_active ?? true) ? 1 : 0 }})"
                            class="bg-white border border-blue-400 text-blue-600 hover:bg-blue-600 hover:text-white px-2.5 py-1.5 rounded text-xs font-semibold transition cursor-pointer"
                            title="Edit Nama Tampil">
                        <i class="fa fa-edit"></i>
                    </button>

                    {{-- Proteksi Tombol Hapus: Jika sudah dipakai di aset, kunci tombolnya --}}
                    @if(($kat->total_aset_terpakai ?? 0) > 0)
                        <button type="button"
                                disabled
                                class="bg-gray-100 border border-gray-200 text-gray-400 px-2.5 py-1.5 rounded text-xs font-semibold cursor-not-allowed opacity-60"
                                title="Kategori terkunci karena sudah digunakan oleh {{ $kat->total_aset_terpakai }} aset. Nonaktifkan saja jika tidak ingin dipakai lagi.">
                            <i class="fa fa-lock"></i>
                        </button>
                    @else
                        <button type="button"
                                onclick="bukaModalHapus({{ $kat->id }}, '{{ addslashes($kat->kode) }}', {{ $kat->spec_fields_count }})"
                                class="bg-white border border-red-400 text-red-500 hover:bg-red-500 hover:text-white px-2.5 py-1.5 rounded text-xs font-semibold transition cursor-pointer"
                                title="Hapus Kategori">
                            <i class="fa fa-trash"></i>
                        </button>
                    @endif
                </div>
            </div>
        @empty
            <div class="col-span-full bg-white border border-[#e7eaec] rounded p-8 text-center text-gray-400 italic text-xs shadow-xs">
                <i class="fa fa-folder-open-o text-3xl mb-2 block opacity-40"></i>
                Belum ada kategori. Klik <b>"Tambah Kategori"</b> untuk membuat baru.
            </div>
        @endforelse
    </div>
</div>

{{-- MODAL TAMBAH KATEGORI --}}
<div id="modal-tambah-kategori" class="fixed inset-0 bg-black/60 z-[100] flex items-center justify-center hidden backdrop-blur-sm p-4">
    <div class="bg-white rounded-lg shadow-2xl w-full max-w-md overflow-hidden border border-gray-200">
        <div class="bg-[#1ab394] px-4 py-3 text-white flex justify-between items-center">
            <h4 class="font-bold text-xs uppercase m-0 flex items-center gap-2">
                <i class="fa fa-plus-circle"></i> Tambah Kategori Baru
            </h4>
            <button type="button" onclick="bukaModalTambah(false)" class="text-white text-lg font-bold bg-transparent border-0 cursor-pointer outline-none">&times;</button>
        </div>
        <form method="POST" action="{{ route('master_spek.kategori.store') }}" class="p-5 space-y-4 m-0 bg-white">
            @csrf
            <div>
                <label class="block text-xs font-bold text-gray-700 uppercase mb-1 tracking-wider">
                    Nama Tampil <span class="text-red-500">*</span>
                </label>
                <input type="text" name="nama_tampil" id="input-nama-tampil"
                       placeholder="Contoh: Laptop / Notebook"
                       oninput="previewKode(this.value)"
                       required
                       class="w-full border border-gray-300 rounded px-3 py-2 text-xs focus:outline-none focus:border-[#1ab394] font-medium text-gray-700">
            </div>

            {{-- Preview kode yang akan di-generate --}}
            <div id="kode-preview-box" class="hidden">
                <label class="block text-xs font-bold text-gray-500 uppercase mb-1 tracking-wider">Kode Kategori (Otomatis)</label>
                <div id="kode-preview"
                     class="w-full border border-gray-200 bg-gray-50 rounded px-3 py-2 text-xs font-mono font-bold text-[#1ab394] tracking-widest">
                </div>
                <div class="mt-2 p-2 bg-amber-50 border border-amber-200 rounded text-[11px] text-amber-800 flex items-start gap-1.5 leading-relaxed">
                    <i class="fa fa-exclamation-triangle text-amber-500 mt-0.5 flex-shrink-0"></i>
                    <span><strong>Perhatian:</strong> Kode kategori ini bersifat permanen sebagai referensi relasi basis data dan tidak dapat diganti setelah disimpan.</span>
                </div>
            </div>

            <div class="flex justify-end gap-2 pt-3 border-t border-gray-100">
                <button type="button" onclick="bukaModalTambah(false)"
                        class="px-3.5 py-1.5 text-xs text-gray-600 bg-white border border-gray-300 rounded cursor-pointer font-semibold hover:bg-gray-50 transition">
                    Batal
                </button>
                <button type="submit"
                        class="px-4 py-1.5 text-xs text-white bg-[#1ab394] hover:bg-[#18a689] rounded font-bold border-0 cursor-pointer shadow-xs transition flex items-center gap-1.5">
                    <i class="fa fa-save"></i> Simpan
                </button>
            </div>
        </form>
    </div>
</div>

{{-- MODAL EDIT KATEGORI --}}
<div id="modal-edit-kategori" class="fixed inset-0 bg-black/60 z-[100] flex items-center justify-center hidden backdrop-blur-sm p-4">
    <div class="bg-white rounded-lg shadow-2xl w-full max-w-md overflow-hidden border border-gray-200">
        <div class="bg-blue-600 px-4 py-3 text-white flex justify-between items-center">
            <h4 class="font-bold text-xs uppercase m-0 flex items-center gap-2">
                <i class="fa fa-edit"></i> Edit Kategori
            </h4>
            <button type="button" onclick="bukaModalEdit(false)" class="text-white text-lg font-bold bg-transparent border-0 cursor-pointer outline-none">&times;</button>
        </div>
        <form id="form-edit-kategori" method="POST" action="" class="p-5 space-y-4 m-0 bg-white">
            @csrf
            @method('PUT')

            {{-- Kode: readonly, tidak bisa diubah --}}
            <div>
                <label class="block text-xs font-bold text-gray-500 uppercase mb-1 tracking-wider">
                    Kode (Permanen)
                </label>
                <div id="edit-kode-display"
                     class="w-full border border-gray-200 bg-gray-100 rounded px-3 py-2 text-xs font-mono font-bold text-gray-500 tracking-widest select-all">
                </div>
            </div>

            {{-- Nama Tampil: bisa diubah --}}
            <div>
                <label class="block text-xs font-bold text-gray-700 uppercase mb-1 tracking-wider">
                    Nama Tampil <span class="text-red-500">*</span>
                </label>
                <input type="text" name="nama_tampil" id="edit-nama-tampil" required
                       class="w-full border border-gray-300 rounded px-3 py-2 text-xs focus:outline-none focus:border-blue-500 font-medium text-gray-700">
            </div>

            <div class="flex items-center gap-2 pt-1">
                <input type="checkbox" name="is_active" id="edit-is-active" value="1" onchange="toggleWarningNonaktif(this.checked)"
                       class="rounded text-blue-600 w-4 h-4 cursor-pointer accent-blue-600">
                <label for="edit-is-active" class="text-xs text-gray-700 font-semibold cursor-pointer select-none">
                    Status Aktif (Tampil di form aset)
                </label>
            </div>

            {{-- Box Warning Dinamis jika kategori dinonaktifkan --}}
            <div id="warning-nonaktif-box" class="p-2.5 bg-amber-50 border border-amber-200 rounded text-[11px] text-amber-800 hidden leading-relaxed">
                <div class="font-bold flex items-center gap-1.5 mb-0.5 text-amber-700">
                    <i class="fa fa-exclamation-triangle"></i> Peringatan Status Nonaktif:
                </div>
                Kategori ini tidak akan muncul lagi di opsi pilihan form pendaftaran aset baru. Aset yang sudah memakai kategori ini akan tetap tersimpan.
            </div>

            <div class="flex justify-end gap-2 pt-3 border-t border-gray-100">
                <button type="button" onclick="bukaModalEdit(false)"
                        class="px-3.5 py-1.5 text-xs text-gray-600 bg-white border border-gray-300 rounded cursor-pointer font-semibold hover:bg-gray-50 transition">
                    Batal
                </button>
                <button type="submit"
                        class="px-4 py-1.5 text-xs text-white bg-blue-600 hover:bg-blue-700 rounded font-bold border-0 cursor-pointer shadow-xs transition flex items-center gap-1.5">
                    <i class="fa fa-save"></i> Perbarui
                </button>
            </div>
        </form>
    </div>
</div>

{{-- MODAL HAPUS KATEGORI (WARNING DESTRUKTIF) --}}
<div id="modal-hapus-kategori" class="fixed inset-0 bg-black/60 z-[110] flex items-center justify-center hidden backdrop-blur-sm p-4">
    <div class="bg-white rounded-lg shadow-2xl w-full max-w-sm overflow-hidden border border-red-200 animate-fadeIn">
        <div class="bg-red-600 px-4 py-3 text-white flex justify-between items-center">
            <h4 class="font-bold text-xs uppercase m-0 flex items-center gap-1.5">
                <i class="fa fa-exclamation-triangle"></i> Hapus Kategori
            </h4>
            <button type="button" onclick="bukaModalHapus(false)" class="bg-transparent border-0 text-white text-sm cursor-pointer outline-none">&times;</button>
        </div>
        <div class="p-5 text-xs text-gray-600 bg-white text-center">
            <i class="fa fa-trash-o text-4xl text-red-500 mb-2 block animate-pulse"></i>
            <h5 class="text-sm font-bold text-gray-800 m-0 mb-2">Konfirmasi Penghapusan</h5>
            <p class="text-gray-500 text-xs m-0 mb-3">
                Apakah Anda yakin ingin menghapus kategori <b id="hapus-kode-display" class="font-mono text-red-600"></b>?
            </p>
            <div class="bg-red-50 border border-red-100 rounded p-3 text-red-700 text-left text-[11px] leading-relaxed">
                <strong>PERINGATAN:</strong>
                <ul class="list-disc pl-4 m-0 mt-1 space-y-0.5">
                    <li>Semua field spesifikasi (<span id="hapus-field-count" class="font-bold">0</span> field) di dalam kategori ini akan ikut terhapus.</li>
                    <li>Tindakan ini ditolak server jika masih ada data aset terdaftar yang menggunakan kategori ini.</li>
                </ul>
            </div>
        </div>
        <form id="form-hapus-kategori" method="POST" action="" class="m-0 inline">
            @csrf
            @method('DELETE')
            <div class="flex justify-end gap-2 px-5 py-3 bg-gray-50 border-t border-gray-200">
                <button type="button" onclick="bukaModalHapus(false)" class="px-3.5 py-1.5 text-xs text-gray-600 bg-white border border-gray-300 rounded cursor-pointer font-semibold hover:bg-gray-100 transition">Batal</button>
                <button type="submit" class="px-4 py-1.5 text-xs text-white bg-red-600 rounded hover:bg-red-700 font-bold border-0 cursor-pointer shadow-sm transition">
                    <i class="fa fa-trash mr-1"></i> Hapus Kategori
                </button>
            </div>
        </form>
    </div>
</div>

<script>
    // ── Modal Tambah Kategori ──
    function bukaModalTambah(buka) {
        var m = document.getElementById('modal-tambah-kategori');
        if (buka) {
            document.getElementById('input-nama-tampil').value = '';
            document.getElementById('kode-preview').textContent = '';
            document.getElementById('kode-preview-box').classList.add('hidden');
            m.classList.remove('hidden');
            document.body.style.overflow = 'hidden';
        } else {
            m.classList.add('hidden');
            document.body.style.overflow = '';
        }
    }

    // ── Modal Edit Kategori ──
    function bukaModalEdit(idOrFalse, kode, nama, isActive) {
        var m = document.getElementById('modal-edit-kategori');
        if (idOrFalse === false) {
            m.classList.add('hidden');
            document.body.style.overflow = '';
            return;
        }
        document.getElementById('form-edit-kategori').action = '/master-spesifikasi/kategori/' + idOrFalse;
        document.getElementById('edit-kode-display').textContent = kode;
        document.getElementById('edit-nama-tampil').value = nama;
        
        var isChecked = (isActive === 1 || isActive === true);
        var cbActive = document.getElementById('edit-is-active');
        cbActive.checked = isChecked;
        toggleWarningNonaktif(isChecked);

        m.classList.remove('hidden');
        document.body.style.overflow = 'hidden';
    }

    function toggleWarningNonaktif(isChecked) {
        var box = document.getElementById('warning-nonaktif-box');
        if (!isChecked) {
            box.classList.remove('hidden');
        } else {
            box.classList.add('hidden');
        }
    }

    // ── Modal Hapus Kategori ──
    function bukaModalHapus(idOrFalse, kode, fieldCount) {
        var m = document.getElementById('modal-hapus-kategori');
        if (idOrFalse === false) {
            m.classList.add('hidden');
            document.body.style.overflow = '';
            return;
        }
        document.getElementById('form-hapus-kategori').action = '/master-spesifikasi/kategori/' + idOrFalse;
        document.getElementById('hapus-kode-display').textContent = kode;
        document.getElementById('hapus-field-count').textContent = fieldCount || 0;
        m.classList.remove('hidden');
        document.body.style.overflow = 'hidden';
    }

    // Preview kode yang akan di-generate
    function previewKode(nilai) {
        var box = document.getElementById('kode-preview-box');
        var prev = document.getElementById('kode-preview');
        if (!nilai.trim()) {
            box.classList.add('hidden');
            return;
        }
        var kode = nilai.toUpperCase().replace(/[^A-Z0-9]+/g, '_').replace(/^_+|_+$/g, '');
        prev.textContent = kode;
        box.classList.remove('hidden');
    }

    // Tutup modal klik backdrop
    document.addEventListener('click', function(e) {
        var mt = document.getElementById('modal-tambah-kategori');
        var me = document.getElementById('modal-edit-kategori');
        var mh = document.getElementById('modal-hapus-kategori');
        if (mt && e.target === mt) bukaModalTambah(false);
        if (me && e.target === me) bukaModalEdit(false);
        if (mh && e.target === mh) bukaModalHapus(false);
    });

    // Tutup dengan Escape
    window.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') {
            bukaModalTambah(false);
            bukaModalEdit(false);
            bukaModalHapus(false);
        }
    });
</script>
@endsection