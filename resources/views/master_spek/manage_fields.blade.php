@extends('layouts.app')

@section('title', 'Field Kategori: ' . $kategori->kode)

@section('content')
<div class="w-full min-h-screen bg-[#f3f3f4] p-4 sm:p-6">

    {{-- Header & Breadcrumb --}}
    <div class="bg-white border border-[#e7eaec] rounded px-6 py-4 flex flex-col sm:flex-row justify-between items-start sm:items-center gap-3 mb-6 shadow-xs">
        <div class="flex items-center gap-3">
            <a href="{{ route('master_spek.index') }}"
               class="inline-flex items-center gap-1.5 bg-white hover:bg-gray-100 text-gray-600 border border-gray-300 px-3 py-1.5 rounded text-xs font-semibold shadow-xs transition no-underline">
                <i class="fa fa-arrow-left"></i> Kembali
            </a>
            <div>
                <h2 class="text-base font-bold text-gray-700 m-0 flex items-center gap-2">
                    <i class="fa fa-sliders text-[#1ab394]"></i>
                    Field Kategori: <span class="text-[#1ab394] font-mono">{{ $kategori->kode }}</span>
                </h2>
                <span class="text-xs text-gray-400">{{ $kategori->nama_tampil }} — Atur parameter spesifikasi untuk kategori ini.</span>
            </div>
        </div>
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

    {{-- Form Tambah Field Baru --}}
    <div class="bg-white border border-[#e7eaec] rounded shadow-xs mb-6 overflow-hidden">
        <div class="border-b border-gray-100 px-5 py-3 bg-gray-50/50">
            <h3 class="text-xs font-bold text-gray-700 uppercase tracking-wider m-0 flex items-center gap-1.5">
                <i class="fa fa-plus-circle text-[#1ab394]"></i> Tambah Field Baru
            </h3>
        </div>
        <div class="p-5">
            <form method="POST" action="{{ route('master_spek.fields.store', $kategori->id) }}" class="m-0">
                @csrf
                <div class="grid grid-cols-1 sm:grid-cols-12 gap-3 items-end">
                    
                    <!-- Label Tampilan (5 Kolom) -->
                    <div class="sm:col-span-5">
                        <div class="flex justify-between items-center mb-1">
                            <label class="block text-[10px] font-bold text-gray-500 uppercase">
                                Label Tampilan Spesifikasi <span class="text-red-500">*</span>
                            </label>
                            <span class="text-[9px] text-gray-400 italic">Key otomatis di-generate</span>
                        </div>
                        <input type="text" name="label" placeholder="Contoh: Kapasitas RAM, Processor, Tipe Port..." required
                               class="w-full h-8 border border-gray-300 rounded px-3 text-xs focus:outline-none focus:border-[#1ab394] font-medium text-gray-700">
                    </div>

                    <!-- Tipe Input (2 Kolom) -->
                    <div class="sm:col-span-2">
                        <label class="block text-[10px] font-bold text-gray-500 uppercase mb-1">Tipe Input</label>
                        <select name="input_type"
                                class="w-full h-8 bg-white border border-gray-300 rounded px-2.5 text-xs focus:outline-none cursor-pointer font-medium text-gray-700">
                            <option value="select">Select / Dropdown</option>
                            <option value="text">Text Bebas</option>
                        </select>
                    </div>

                    <!-- Placeholder (3 Kolom) -->
                    <div class="sm:col-span-3">
                        <label class="block text-[10px] font-bold text-gray-500 uppercase mb-1">Placeholder</label>
                        <input type="text" name="placeholder" placeholder="Opsional (misal: Masukkan kapasitas...)"
                               class="w-full h-8 border border-gray-300 rounded px-3 text-xs focus:outline-none focus:border-[#1ab394] font-medium text-gray-700">
                    </div>

                    <!-- Checkbox Wajib (1 Kolom) -->
                    <div class="sm:col-span-1 flex items-center justify-center gap-1.5 h-8">
                        <input type="checkbox" name="is_required" value="1" checked id="req" class="accent-[#1ab394] cursor-pointer w-3.5 h-3.5">
                        <label for="req" class="text-xs font-semibold text-gray-600 cursor-pointer select-none">Wajib</label>
                    </div>

                    <!-- Tombol Tambah (1 Kolom) -->
                    <div class="sm:col-span-1">
                        <button type="submit"
                                class="w-full h-8 bg-[#1ab394] hover:bg-[#18a689] text-white rounded text-xs font-bold transition border-0 cursor-pointer shadow-xs flex items-center justify-center gap-1">
                            <i class="fa fa-plus"></i> Tambah
                        </button>
                    </div>

                </div>
            </form>
        </div>
    </div>

    {{-- Daftar Field --}}
    <div class="space-y-4">
        @forelse($kategori->specFields as $field)
            <div class="bg-white border border-[#e7eaec] rounded shadow-xs overflow-hidden">

                {{-- Header Field --}}
                <div class="px-5 py-3 border-b border-gray-100 flex flex-wrap justify-between items-center gap-2 bg-gray-50/50">
                    <div class="flex items-center gap-2 flex-wrap">
                        <span class="font-bold text-gray-800 text-xs">{{ $field->label }}</span>
                        <code class="bg-gray-100 text-gray-600 border border-gray-200 px-1.5 py-0.5 rounded text-[11px] font-mono">{{ $field->field_key }}</code>
                        <span class="text-[10px] font-bold uppercase px-2 py-0.5 rounded border {{ $field->input_type === 'select' ? 'bg-blue-50 text-blue-600 border-blue-200' : 'bg-gray-100 text-gray-600 border-gray-200' }}">
                            {{ $field->input_type }}
                        </span>
                        @if($field->is_required)
                            <span class="bg-red-50 text-red-600 border border-red-200 text-[10px] font-bold uppercase px-2 py-0.5 rounded">Wajib</span>
                        @endif
                    </div>

                    <div class="flex items-center gap-1.5">
                        {{-- Tombol Edit Field --}}
                        <button type="button"
                                onclick="bukaModalEditField({{ $field->id }}, '{{ addslashes($field->field_key) }}', '{{ addslashes($field->label) }}', '{{ $field->input_type }}', '{{ addslashes($field->placeholder ?? '') }}', {{ $field->is_required ? 1 : 0 }}, {{ $field->is_optional ? 1 : 0 }})"
                                class="bg-white border border-blue-400 text-blue-600 hover:bg-blue-600 hover:text-white px-2.5 py-1 rounded text-[11px] font-bold transition cursor-pointer">
                            <i class="fa fa-edit mr-1"></i> Edit Field
                        </button>

                        {{-- Tombol Hapus Field --}}
                        <button type="button"
                                onclick="bukaModalHapusField({{ $field->id }}, '{{ addslashes($field->label) }}', '{{ addslashes($field->field_key) }}')"
                                class="bg-white border border-red-300 text-red-500 hover:bg-red-500 hover:text-white px-2.5 py-1 rounded text-[11px] font-bold transition cursor-pointer">
                            <i class="fa fa-trash mr-1"></i> Hapus
                        </button>
                    </div>
                </div>

                {{-- Konten Opsi / Placeholder --}}
                @if($field->input_type === 'select')
                    <div class="p-5">
                        <span class="text-[11px] font-bold text-gray-400 uppercase tracking-wider block mb-2">Opsi Tersedia:</span>
                        <div class="flex flex-wrap gap-2 mb-4">
                            @forelse($field->options as $opt)
                                <span class="inline-flex items-center gap-2 bg-gray-50 border border-gray-200 text-gray-700 text-xs px-2.5 py-1 rounded-full font-medium">
                                    <span>{{ $opt->value }}</span>
                                    <span class="flex items-center gap-1">
                                        {{-- Tombol Edit Opsi --}}
                                        <button type="button"
                                                onclick="bukaModalEditOpsi({{ $opt->id }}, '{{ addslashes($opt->value) }}')"
                                                class="text-blue-400 hover:text-blue-600 bg-transparent border-0 cursor-pointer p-0 font-bold leading-none text-[11px]"
                                                title="Edit opsi">
                                            <i class="fa fa-pencil"></i>
                                        </button>
                                        {{-- Tombol Hapus Opsi --}}
                                        <button type="button"
                                                onclick="bukaModalHapusOpsi({{ $opt->id }}, '{{ addslashes($opt->value) }}')"
                                                class="text-gray-400 hover:text-red-500 bg-transparent border-0 cursor-pointer p-0 font-bold leading-none"
                                                title="Hapus opsi">&times;</button>
                                    </span>
                                </span>
                            @empty
                                <span class="text-xs text-gray-400 italic">Belum ada opsi terdaftar.</span>
                            @endforelse
                        </div>

                        {{-- Form Tambah Opsi --}}
                        <form method="POST" action="{{ route('master_spek.options.store', $field->id) }}"
                              class="flex items-center gap-2 m-0 max-w-md">
                            @csrf
                            <input type="text" name="value" placeholder="Tambah opsi baru..." required
                                   class="flex-1 border border-gray-300 rounded px-3 py-1.5 text-xs focus:outline-none focus:border-[#1ab394] font-medium text-gray-700">
                            <button type="submit"
                                    class="bg-white border border-[#1ab394] text-[#1ab394] hover:bg-[#1ab394] hover:text-white px-3 py-1.5 rounded text-xs font-bold transition cursor-pointer">
                                <i class="fa fa-plus mr-1"></i> Opsi
                            </button>
                        </form>
                    </div>
                @else
                    <div class="px-5 py-3 text-xs text-gray-500 bg-gray-50/25">
                        Placeholder: <span class="font-medium text-gray-700">{{ $field->placeholder ?? '—' }}</span>
                    </div>
                @endif
            </div>
        @empty
            <div class="bg-white border border-[#e7eaec] rounded p-8 text-center text-gray-400 italic text-xs shadow-xs">
                <i class="fa fa-info-circle text-2xl mb-1.5 block opacity-40"></i>
                Belum ada field spesifikasi untuk kategori <b>{{ $kategori->kode }}</b>.
            </div>
        @endforelse
    </div>
</div>

{{-- MODAL EDIT FIELD --}}
<div id="modal-edit-field" class="fixed inset-0 bg-black/60 z-[100] flex items-center justify-center hidden backdrop-blur-sm p-4">
    <div class="bg-white rounded-lg shadow-2xl w-full max-w-md overflow-hidden border border-gray-200">
        <div class="bg-blue-600 px-4 py-3 text-white flex justify-between items-center">
            <h4 class="font-bold text-xs uppercase m-0"><i class="fa fa-edit mr-1"></i> Edit Field Spesifikasi</h4>
            <button type="button" onclick="bukaModalEditField(false)" class="text-white text-lg font-bold bg-transparent border-0 cursor-pointer">&times;</button>
        </div>
        <form id="form-edit-field" method="POST" action="" class="p-5 space-y-4 m-0 bg-white">
            @csrf
            @method('PUT')

            <div>
                <label class="block text-xs font-bold text-gray-500 uppercase mb-1 tracking-wider">Field Key (Permanen)</label>
                <div id="edit-field-key-display"
                     class="w-full border border-gray-200 bg-gray-100 rounded px-3 py-2 text-xs font-mono font-bold text-gray-600 select-all">
                </div>
                <p class="text-[10px] text-gray-400 mt-1 m-0">
                    Field key otomatis terhubung dengan data spesifikasi aset yang sudah tersimpan.
                </p>
            </div>

            <div>
                <label class="block text-xs font-bold text-gray-700 uppercase mb-1 tracking-wider">
                    Label Tampilan <span class="text-red-500">*</span>
                </label>
                <input type="text" name="label" id="edit-field-label" required
                       class="w-full border border-gray-300 rounded px-3 py-2 text-xs focus:outline-none focus:border-blue-500 font-medium text-gray-700">
            </div>

            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-bold text-gray-700 uppercase mb-1 tracking-wider">Tipe Input</label>
                    <select name="input_type" id="edit-field-input-type" onchange="toggleWarningTipeField(this.value)"
                            class="w-full bg-white border border-gray-300 rounded px-2.5 py-2 text-xs focus:outline-none cursor-pointer font-medium text-gray-700">
                        <option value="select">Select / Dropdown</option>
                        <option value="text">Text Bebas</option>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-bold text-gray-700 uppercase mb-1 tracking-wider">Placeholder</label>
                    <input type="text" name="placeholder" id="edit-field-placeholder"
                           class="w-full border border-gray-300 rounded px-3 py-2 text-xs focus:outline-none focus:border-blue-500 font-medium text-gray-700">
                </div>
            </div>

            {{-- Warning Dinamis jika tipe input diganti ke teks bebas --}}
            <div id="warning-field-type-box" class="p-2.5 bg-amber-50 border border-amber-200 rounded text-[11px] text-amber-800 hidden leading-relaxed">
                <i class="fa fa-exclamation-triangle text-amber-500 mr-1"></i>
                <strong>Perhatian:</strong> Mengubah tipe ke <em>Text Bebas</em> akan menyembunyikan konfigurasi opsi dropdown dari formulir aset baru.
            </div>

            <div class="flex items-center gap-4">
                <label class="flex items-center gap-2 cursor-pointer select-none">
                    <input type="checkbox" name="is_required" id="edit-field-required" value="1" class="accent-blue-600 w-4 h-4">
                    <span class="text-xs font-semibold text-gray-700">Wajib diisi</span>
                </label>
                <label class="flex items-center gap-2 cursor-pointer select-none">
                    <input type="checkbox" name="is_optional" id="edit-field-optional" value="1" class="accent-gray-400 w-4 h-4">
                    <span class="text-xs font-semibold text-gray-700">Opsional</span>
                </label>
            </div>

            <div class="flex justify-end gap-2 pt-3 border-t border-gray-100">
                <button type="button" onclick="bukaModalEditField(false)"
                        class="px-3.5 py-1.5 text-xs text-gray-600 bg-white border border-gray-300 rounded cursor-pointer font-semibold hover:bg-gray-50 transition">
                    Batal
                </button>
                <button type="submit"
                        class="px-4 py-1.5 text-xs text-white bg-blue-600 hover:bg-blue-700 rounded font-bold border-0 cursor-pointer shadow-xs transition flex items-center gap-1.5">
                    <i class="fa fa-save"></i> Simpan Perubahan
                </button>
            </div>
        </form>
    </div>
</div>

{{-- MODAL EDIT OPSI --}}
<div id="modal-edit-opsi" class="fixed inset-0 bg-black/60 z-[110] flex items-center justify-center hidden backdrop-blur-sm p-4">
    <div class="bg-white rounded-lg shadow-2xl w-full max-w-sm overflow-hidden border border-gray-200">
        <div class="bg-indigo-500 px-4 py-3 text-white flex justify-between items-center">
            <h4 class="font-bold text-xs uppercase m-0"><i class="fa fa-tag mr-1"></i> Edit Opsi</h4>
            <button type="button" onclick="bukaModalEditOpsi(false)" class="text-white text-lg font-bold bg-transparent border-0 cursor-pointer">&times;</button>
        </div>
        <form id="form-edit-opsi" method="POST" action="" class="p-5 space-y-4 m-0 bg-white">
            @csrf
            @method('PUT')
            <div>
                <label class="block text-xs font-bold text-gray-700 uppercase mb-1 tracking-wider">
                    Nilai Opsi <span class="text-red-500">*</span>
                </label>
                <input type="text" name="value" id="edit-opsi-value" required
                       class="w-full border border-gray-300 rounded px-3 py-2 text-xs focus:outline-none focus:border-indigo-500 font-medium text-gray-700">
                <div class="mt-2 p-2.5 bg-amber-50 border border-amber-200 rounded text-[11px] text-amber-800 leading-relaxed">
                    <i class="fa fa-info-circle text-amber-600 mr-1"></i>
                    <strong>Pemberitahuan:</strong> Seluruh data aset terdaftar yang menggunakan nilai lama akan otomatis ikut disinkronkan ke nilai baru ini.
                </div>
            </div>
            <div class="flex justify-end gap-2 pt-3 border-t border-gray-100">
                <button type="button" onclick="bukaModalEditOpsi(false)"
                        class="px-3.5 py-1.5 text-xs text-gray-600 bg-white border border-gray-300 rounded cursor-pointer font-semibold hover:bg-gray-50 transition">
                    Batal
                </button>
                <button type="submit"
                        class="px-4 py-1.5 text-xs text-white bg-indigo-500 hover:bg-indigo-600 rounded font-bold border-0 cursor-pointer shadow-xs transition flex items-center gap-1.5">
                    <i class="fa fa-save"></i> Perbarui
                </button>
            </div>
        </form>
    </div>
</div>

{{-- MODAL HAPUS FIELD (WARNING DESTRUKTIF) --}}
<div id="modal-hapus-field" class="fixed inset-0 bg-black/60 z-[120] flex items-center justify-center hidden backdrop-blur-sm p-4">
    <div class="bg-white rounded-lg shadow-2xl w-full max-w-sm overflow-hidden border border-red-200 animate-fadeIn">
        <div class="bg-red-600 px-4 py-3 text-white flex justify-between items-center">
            <h4 class="font-bold text-xs uppercase m-0 flex items-center gap-1.5">
                <i class="fa fa-exclamation-triangle"></i> Hapus Field Spesifikasi
            </h4>
            <button type="button" onclick="bukaModalHapusField(false)" class="bg-transparent border-0 text-white text-sm cursor-pointer outline-none">&times;</button>
        </div>
        <div class="p-5 text-xs text-gray-600 bg-white text-center">
            <i class="fa fa-trash-o text-4xl text-red-500 mb-2 block animate-pulse"></i>
            <h5 class="text-sm font-bold text-gray-800 m-0 mb-1">Konfirmasi Penghapusan</h5>
            <p class="text-gray-500 text-xs m-0 mb-3">
                Hapus parameter <b id="hapus-field-label-display" class="text-gray-800"></b> (<code id="hapus-field-key-display" class="font-mono text-red-600 text-[11px]"></code>)?
            </p>
            <div class="bg-red-50 border border-red-100 rounded p-3 text-red-700 text-left text-[11px] leading-relaxed">
                <strong>PERINGATAN DESTRUKTIF:</strong>
                <ul class="list-disc pl-4 m-0 mt-1 space-y-0.5">
                    <li>Opsi pilihan pada field ini akan dimusnahkan.</li>
                    <li>Semua isian nilai aset yang tersimpan pada key ini akan otomatis dibersihkan dari basis data.</li>
                </ul>
            </div>
        </div>
        <form id="form-hapus-field" method="POST" action="" class="m-0 inline">
            @csrf
            @method('DELETE')
            <div class="flex justify-end gap-2 px-5 py-3 bg-gray-50 border-t border-gray-200">
                <button type="button" onclick="bukaModalHapusField(false)" class="px-3.5 py-1.5 text-xs text-gray-600 bg-white border border-gray-300 rounded cursor-pointer font-semibold hover:bg-gray-100 transition">Batal</button>
                <button type="submit" class="px-4 py-1.5 text-xs text-white bg-red-600 rounded hover:bg-red-700 font-bold border-0 cursor-pointer shadow-sm transition">
                    <i class="fa fa-trash mr-1"></i> Hapus Field
                </button>
            </div>
        </form>
    </div>
</div>

{{-- MODAL HAPUS OPSI (WARNING) --}}
<div id="modal-hapus-opsi" class="fixed inset-0 bg-black/60 z-[120] flex items-center justify-center hidden backdrop-blur-sm p-4">
    <div class="bg-white rounded-lg shadow-2xl w-full max-w-sm overflow-hidden border border-red-200 animate-fadeIn">
        <div class="bg-red-600 px-4 py-3 text-white flex justify-between items-center">
            <h4 class="font-bold text-xs uppercase m-0 flex items-center gap-1.5">
                <i class="fa fa-exclamation-triangle"></i> Hapus Pilihan Opsi
            </h4>
            <button type="button" onclick="bukaModalHapusOpsi(false)" class="bg-transparent border-0 text-white text-sm cursor-pointer outline-none">&times;</button>
        </div>
        <div class="p-5 text-xs text-gray-600 bg-white text-center">
            <i class="fa fa-trash-o text-3xl text-red-500 mb-2 block animate-pulse"></i>
            <p class="text-gray-600 text-xs m-0 mb-3">
                Apakah Anda yakin ingin menghapus opsi <b id="hapus-opsi-val-display" class="text-red-600"></b> dari daftar pilihan?
            </p>
            <div class="bg-amber-50 border border-amber-200 rounded p-2.5 text-amber-800 text-left text-[11px] leading-relaxed">
                <strong>Catatan:</strong> Pilihan ini tidak akan muncul lagi di dropdown aset baru, namun data aset lama yang sudah memilih nilai ini tidak akan hilang.
            </div>
        </div>
        <form id="form-hapus-opsi" method="POST" action="" class="m-0 inline">
            @csrf
            @method('DELETE')
            <div class="flex justify-end gap-2 px-5 py-3 bg-gray-50 border-t border-gray-200">
                <button type="button" onclick="bukaModalHapusOpsi(false)" class="px-3.5 py-1.5 text-xs text-gray-600 bg-white border border-gray-300 rounded cursor-pointer font-semibold hover:bg-gray-100 transition">Batal</button>
                <button type="submit" class="px-4 py-1.5 text-xs text-white bg-red-600 rounded hover:bg-red-700 font-bold border-0 cursor-pointer shadow-sm transition">
                    <i class="fa fa-trash mr-1"></i> Hapus Opsi
                </button>
            </div>
        </form>
    </div>
</div>

<script>
    // ── Modal Edit Field ──
    var originalFieldType = 'select';
    function bukaModalEditField(idOrFalse, fieldKey, label, inputType, placeholder, isRequired, isOptional) {
        var m = document.getElementById('modal-edit-field');
        if (idOrFalse === false) {
            m.classList.add('hidden');
            document.body.style.overflow = '';
            return;
        }
        document.getElementById('form-edit-field').action = '/master-spesifikasi/fields/' + idOrFalse;
        document.getElementById('edit-field-key-display').textContent = fieldKey;
        document.getElementById('edit-field-label').value = label;
        document.getElementById('edit-field-placeholder').value = placeholder || '';
        document.getElementById('edit-field-required').checked = (isRequired === 1);
        document.getElementById('edit-field-optional').checked = (isOptional === 1);

        var sel = document.getElementById('edit-field-input-type');
        sel.value = inputType;
        originalFieldType = inputType;
        toggleWarningTipeField(inputType);

        m.classList.remove('hidden');
        document.body.style.overflow = 'hidden';
    }

    function toggleWarningTipeField(selectedType) {
        var box = document.getElementById('warning-field-type-box');
        if (originalFieldType === 'select' && selectedType === 'text') {
            box.classList.remove('hidden');
        } else {
            box.classList.add('hidden');
        }
    }

    // ── Modal Edit Opsi ──
    function bukaModalEditOpsi(idOrFalse, nilaiLama) {
        var m = document.getElementById('modal-edit-opsi');
        if (idOrFalse === false) {
            m.classList.add('hidden');
            document.body.style.overflow = '';
            return;
        }
        document.getElementById('form-edit-opsi').action = '/master-spesifikasi/options/' + idOrFalse;
        document.getElementById('edit-opsi-value').value = nilaiLama || '';
        m.classList.remove('hidden');
        document.body.style.overflow = 'hidden';
    }

    // ── Modal Hapus Field (Custom Warning Dialog) ──
    function bukaModalHapusField(idOrFalse, label, key) {
        var m = document.getElementById('modal-hapus-field');
        if (idOrFalse === false) {
            m.classList.add('hidden');
            document.body.style.overflow = '';
            return;
        }
        document.getElementById('form-hapus-field').action = '/master-spesifikasi/fields/' + idOrFalse;
        document.getElementById('hapus-field-label-display').textContent = label;
        document.getElementById('hapus-field-key-display').textContent = key;
        m.classList.remove('hidden');
        document.body.style.overflow = 'hidden';
    }

    // ── Modal Hapus Opsi (Custom Warning Dialog) ──
    function bukaModalHapusOpsi(idOrFalse, val) {
        var m = document.getElementById('modal-hapus-opsi');
        if (idOrFalse === false) {
            m.classList.add('hidden');
            document.body.style.overflow = '';
            return;
        }
        document.getElementById('form-hapus-opsi').action = '/master-spesifikasi/options/' + idOrFalse;
        document.getElementById('hapus-opsi-val-display').textContent = '"' + val + '"';
        m.classList.remove('hidden');
        document.body.style.overflow = 'hidden';
    }

    // Tutup modal klik backdrop
    document.addEventListener('click', function(e) {
        var mf = document.getElementById('modal-edit-field');
        var mo = document.getElementById('modal-edit-opsi');
        var mhf = document.getElementById('modal-hapus-field');
        var mho = document.getElementById('modal-hapus-opsi');
        if (mf && e.target === mf) bukaModalEditField(false);
        if (mo && e.target === mo) bukaModalEditOpsi(false);
        if (mhf && e.target === mhf) bukaModalHapusField(false);
        if (mho && e.target === mho) bukaModalHapusOpsi(false);
    });

    // Tutup dengan Escape
    window.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') {
            bukaModalEditField(false);
            bukaModalEditOpsi(false);
            bukaModalHapusField(false);
            bukaModalHapusOpsi(false);
        }
    });
</script>
@endsection