@extends('layouts.app')

@section('title', 'Master Organisasi & Lokasi')

@section('content')
<div class="w-full h-screen overflow-y-auto flex flex-col bg-[#f3f3f4] m-0 p-0">

    {{-- FLASH TOAST --}}
    @if(session('toast_success'))
        <div class="mx-6 mt-4 p-3 bg-[#1ab394] text-white rounded shadow-sm text-xs font-bold flex items-center justify-between">
            <div class="flex items-center gap-2"><i class="fa fa-check-circle"></i> <span>{{ session('toast_success') }}</span></div>
            <button type="button" onclick="this.parentElement.remove()" class="bg-transparent border-0 text-white font-bold cursor-pointer">&times;</button>
        </div>
    @endif
    @if(session('toast_error'))
        <div class="mx-6 mt-4 p-3 bg-[#ed5565] text-white rounded shadow-sm text-xs font-bold flex items-center justify-between">
            <div class="flex items-center gap-2"><i class="fa fa-times-circle"></i> <span>{{ session('toast_error') }}</span></div>
            <button type="button" onclick="this.parentElement.remove()" class="bg-transparent border-0 text-white font-bold cursor-pointer">&times;</button>
        </div>
    @endif

    {{-- ERROR VALIDASI --}}
    @if($errors->any())
        <div class="mx-6 mt-4 p-3 bg-[#ed5565] text-white rounded shadow-sm text-xs font-bold">
            @foreach($errors->all() as $err)
                <div class="flex items-center gap-2"><i class="fa fa-times-circle"></i> <span>{{ $err }}</span></div>
            @endforeach
        </div>
    @endif

    {{-- PAGE HEADER --}}
    <div class="bg-white border-b border-[#e7eaec] px-4 sm:px-6 py-5 flex flex-col sm:flex-row justify-between items-start sm:items-center gap-3 flex-shrink-0 shadow-sm">
        <div>
            <h2 class="text-xl font-light text-gray-700 mb-1">
                <i class="fa fa-sitemap text-[#1ab394] mr-1"></i> Master Wilayah &amp; Departemen
            </h2>
            <div class="text-xs text-gray-400">Pusat konfigurasi data referensi lokasi kantor, divisi, dan sub-departemen operasional.</div>
        </div>
    </div>

    {{-- TAB NAVIGATION (LOKASI & DEPARTEMEN) --}}
    <div class="px-4 sm:px-6 pt-5">
        <div class="flex border-b border-gray-200 gap-2">
            <a href="{{ route('master-organisasi.index', ['tab' => 'lokasi']) }}" 
               class="px-4 py-2.5 text-xs font-bold rounded-t-md transition border-b-2 flex items-center gap-2 {{ $activeTab === 'lokasi' ? 'border-[#1ab394] text-[#1ab394] bg-white' : 'border-transparent text-gray-500 hover:text-gray-700' }}">
                <i class="fa fa-map-marker"></i> Master Lokasi Kantor ({{ $lokasiList->total() }})
            </a>
            <a href="{{ route('master-organisasi.index', ['tab' => 'departemen']) }}" 
               class="px-4 py-2.5 text-xs font-bold rounded-t-md transition border-b-2 flex items-center gap-2 {{ $activeTab === 'departemen' ? 'border-[#1ab394] text-[#1ab394] bg-white' : 'border-transparent text-gray-500 hover:text-gray-700' }}">
                <i class="fa fa-building"></i> Master Departemen &amp; Sub ({{ $departemenList->total() }})
            </a>
        </div>
    </div>

    {{-- TAB CONTENT --}}
    <div class="p-4 sm:px-6 pb-6 flex-1">
        <div class="bg-white border border-[#e7eaec] rounded shadow-sm p-4 sm:p-5">

            {{-- ═════════════════ TAB 1: MASTER LOKASI ═════════════════ --}}
            @if($activeTab === 'lokasi')
                <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-3 mb-4 pb-3 border-b border-gray-100">
                    <div class="flex flex-col sm:flex-row gap-2 w-full sm:w-auto flex-1 max-w-xl">
                        <div class="relative flex-1">
                            <input type="text" id="live-search-lokasi" onkeyup="filterLiveLokasiArea()" placeholder="Ketik nama lokasi kantor..." 
                                   class="w-full border border-gray-300 rounded pl-8 pr-3 py-1.5 text-xs focus:outline-none focus:border-[#1ab394] transition-colors">
                            <i class="fa fa-search absolute left-2.5 top-2.5 text-gray-400 text-xs"></i>
                        </div>
                        <button type="button" onclick="resetLiveLokasiArea()" class="bg-gray-100 hover:bg-gray-200 text-gray-600 px-3 py-1.5 rounded text-xs font-semibold cursor-pointer border border-gray-300 flex items-center justify-center gap-1">
                            <i class="fa fa-refresh"></i> Reset
                        </button>
                    </div>

                    <button type="button" onclick="bukaModalTambahLokasi()" class="bg-[#1ab394] hover:bg-[#18a689] text-white px-4 py-1.5 rounded text-xs font-bold cursor-pointer flex items-center gap-1.5 shadow-sm shrink-0">
                        <i class="fa fa-plus"></i> Tambah Lokasi
                    </button>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-xs text-left border-collapse" id="tabel-master-lokasi">
                        <thead>
                            <tr class="bg-[#fafbfc] border-b border-[#e7eaec] text-gray-600 font-bold uppercase">
                                <th class="p-2.5 text-center" style="width: 80px;">Status</th>
                                <th class="p-2.5">Nama Lokasi Kantor</th>
                                <th class="p-2.5 text-center" style="width: 100px;">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100" id="tbody-lokasi">
                            @forelse($lokasiList as $lok)
                                <tr class="row-lokasi hover:bg-gray-50/80 transition-colors" 
                                    data-nama="{{ strtolower($lok->nama_lokasi) }}">
                                    <td class="p-2.5 text-center">
                                        <span class="px-2 py-0.5 rounded text-[10px] font-bold {{ $lok->is_active ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-gray-100 text-gray-500' }}">
                                            {{ $lok->is_active ? 'Aktif' : 'Nonaktif' }}
                                        </span>
                                    </td>
                                    <td class="p-2.5 font-bold text-gray-800 text-sm">
                                        <i class="fa fa-map-marker text-[#1ab394] mr-1.5"></i>{{ $lok->nama_lokasi }}
                                    </td>
                                    <td class="p-2.5 text-center">
                                        <button type="button" onclick='bukaModalEditLokasi(@json($lok))' class="bg-white border border-amber-500 text-amber-600 px-2.5 py-1 rounded text-[10px] font-bold hover:bg-amber-500 hover:text-white transition cursor-pointer">
                                            <i class="fa fa-pencil"></i> Edit
                                        </button>
                                    </td>
                                </tr>
                            @empty
                                <tr id="empty-row-lokasi"><td colspan="3" class="text-center py-8 text-gray-400 italic">Belum ada data master lokasi.</td></tr>
                            @endforelse

                            <tr id="no-match-lokasi" class="hidden">
                                <td colspan="3" class="text-center py-8 text-gray-400 bg-gray-50/50 italic">
                                    <i class="fa fa-search text-xl block mb-1 opacity-40"></i>
                                    Tidak ada lokasi yang cocok dengan kata kunci pencarian.
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <div class="mt-4" id="pagination-lokasi-wrapper">
                    {{ $lokasiList->links() }}
                </div>

            {{-- ═════════════════ TAB 2: MASTER DEPARTEMEN & SUB ═════════════════ --}}
            @else
                <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-3 mb-4 pb-3 border-b border-gray-100">
                    <form method="GET" class="flex gap-2 w-full sm:w-80">
                        <input type="hidden" name="tab" value="departemen">
                        <input type="text" name="search_dept" value="{{ request('search_dept') }}" placeholder="Cari nama departemen..." 
                               class="w-full border border-gray-300 rounded px-3 py-1.5 text-xs focus:outline-none focus:border-[#1ab394]">
                        <button type="submit" class="bg-[#1ab394] text-white px-3 py-1.5 rounded text-xs font-bold cursor-pointer">Cari</button>
                    </form>
                    <button type="button" onclick="bukaModalTambahDept()" class="bg-[#1ab394] hover:bg-[#18a689] text-white px-4 py-1.5 rounded text-xs font-bold cursor-pointer flex items-center gap-1.5 shadow-sm">
                        <i class="fa fa-plus"></i> Tambah Departemen
                    </button>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    @forelse($departemenList as $dept)
                        <div class="bg-white border border-gray-200 rounded-lg p-4 shadow-xs space-y-3">
                            <div class="flex justify-between items-start border-b border-gray-100 pb-2">
                                <div>
                                    <h4 class="font-bold text-gray-800 text-sm m-0 flex items-center gap-1.5">
                                        <i class="fa fa-building text-[#1ab394]"></i> {{ $dept->nama_departemen }}
                                    </h4>
                                </div>
                                <div class="flex items-center gap-2">
                                    <span class="px-2 py-0.5 rounded text-[9px] font-bold {{ $dept->is_active ? 'bg-emerald-50 text-emerald-700' : 'bg-gray-100 text-gray-400' }}">
                                        {{ $dept->is_active ? 'Aktif' : 'Nonaktif' }}
                                    </span>
                                    <button type="button" onclick='bukaModalEditDept(@json($dept))' class="text-amber-600 hover:text-amber-800 text-xs cursor-pointer p-1" title="Edit Departemen">
                                        <i class="fa fa-pencil"></i>
                                    </button>
                                </div>
                            </div>

                            <div>
                                <div class="flex justify-between items-center mb-1.5">
                                    <span class="text-[10px] font-bold text-gray-500 uppercase">Sub Departemen ({{ $dept->subDepartemen->count() }})</span>
                                    <button type="button" onclick="bukaModalTambahSub({{ $dept->id }}, '{{ $dept->nama_departemen }}')" class="text-[#1ab394] hover:text-[#18a689] text-[10px] font-bold cursor-pointer">
                                        + Tambah Sub
                                    </button>
                                </div>
                                <div class="flex flex-wrap gap-1.5">
                                    @forelse($dept->subDepartemen as $sub)
                                        <span class="inline-flex items-center gap-1.5 bg-gray-50 border border-gray-200 text-gray-700 pl-2 pr-1.5 py-0.5 rounded text-[11px]">
                                            <span class="{{ !$sub->is_active ? 'line-through text-gray-400' : '' }}">{{ $sub->nama_sub_departemen }}</span>
                                            
                                            <button type="button" onclick='bukaModalEditSub(@json($sub), "{{ $dept->nama_departemen }}")' class="text-amber-500 hover:text-amber-700 cursor-pointer p-0 bg-transparent border-0" title="Edit Sub Departemen">
                                                <i class="fa fa-pencil text-[10px]"></i>
                                            </button>
                                            
                                            <button type="button" onclick="konfirmasiHapusSub({{ $sub->id }}, '{{ $sub->nama_sub_departemen }}')" class="text-red-400 hover:text-red-600 cursor-pointer font-bold border-0 bg-transparent p-0 leading-none" title="Hapus">&times;</button>
                                        </span>
                                    @empty
                                        <span class="text-gray-300 italic text-[11px]">Belum ada sub-departemen.</span>
                                    @endforelse
                                </div>
                            </div>
                        </div>
                    @empty
                        <div class="col-span-full text-center py-8 text-gray-400 italic">Belum ada data master departemen.</div>
                    @endforelse
                </div>

                <div class="mt-4">
                    {{ $departemenList->links() }}
                </div>
            @endif

        </div>
    </div>
</div>

{{-- ═════════════════════════════════════════════════════════════════ --}}
{{-- MODALS SECTION                                                    --}}
{{-- ═════════════════════════════════════════════════════════════════ --}}

{{-- MODAL TAMBAH/EDIT LOKASI --}}
<div id="modal-lokasi" class="fixed inset-0 bg-black/60 z-50 flex items-center justify-center hidden p-4 backdrop-blur-xs">
    <div class="bg-white rounded-lg shadow-2xl w-full max-w-md overflow-hidden border border-gray-200" onclick="event.stopPropagation()">
        <div class="bg-[#1ab394] px-4 py-3 text-white flex justify-between items-center font-bold text-xs uppercase">
            <span id="label-modal-lokasi">Tambah Lokasi Kantor</span>
            <button type="button" onclick="tutupModalLokasi()" class="bg-transparent border-0 text-white text-lg cursor-pointer leading-none">&times;</button>
        </div>
        <form id="form-lokasi" method="POST" action="{{ route('master-organisasi.lokasi.store') }}" class="p-4 space-y-3 m-0 text-xs">
            @csrf
            <div id="method-put-lokasi"></div>
            <div>
                <label class="block font-bold text-gray-700 uppercase mb-1">Nama Lokasi Kantor <span class="text-red-500">*</span></label>
                <input type="text" name="nama_lokasi" id="input-nama-lokasi" required placeholder="Contoh: Grha Wismilak, Darmo, Factory Bojonegoro" class="w-full border border-gray-300 rounded px-3 py-2 text-xs focus:outline-none focus:border-[#1ab394]">
            </div>
            <div id="wrap-status-lokasi" class="hidden">
                <label class="block font-bold text-gray-700 uppercase mb-1">Status Keaktifan</label>
                <select name="is_active" id="select-status-lokasi" class="w-full border border-gray-300 rounded px-3 py-2 text-xs focus:outline-none focus:border-[#1ab394]">
                    <option value="1">Aktif</option>
                    <option value="0">Nonaktif</option>
                </select>
            </div>
            <div class="flex justify-end gap-2 pt-2 border-t border-gray-100">
                <button type="button" onclick="tutupModalLokasi()" class="px-3 py-1.5 bg-gray-100 text-gray-600 rounded font-semibold cursor-pointer hover:bg-gray-200">Batal</button>
                <button type="button" onclick="validasiDanKonfirmasiLokasi()" class="px-4 py-1.5 bg-[#1ab394] hover:bg-[#18a689] text-white rounded font-bold cursor-pointer">Simpan</button>
            </div>
        </form>
    </div>
</div>

{{-- MODAL TAMBAH/EDIT DEPARTEMEN --}}
<div id="modal-dept" class="fixed inset-0 bg-black/60 z-50 flex items-center justify-center hidden p-4 backdrop-blur-xs">
    <div class="bg-white rounded-lg shadow-2xl w-full max-w-md overflow-hidden border border-gray-200" onclick="event.stopPropagation()">
        <div class="bg-[#1ab394] px-4 py-3 text-white flex justify-between items-center font-bold text-xs uppercase">
            <span id="label-modal-dept">Tambah Departemen</span>
            <button type="button" onclick="tutupModalDept()" class="bg-transparent border-0 text-white text-lg cursor-pointer leading-none">&times;</button>
        </div>
        <form id="form-dept" method="POST" action="{{ route('master-organisasi.departemen.store') }}" class="p-4 space-y-3 m-0 text-xs">
            @csrf
            <div id="method-put-dept"></div>
            <div>
                <label class="block font-bold text-gray-700 uppercase mb-1">Nama Departemen <span class="text-red-500">*</span></label>
                <input type="text" name="nama_departemen" id="input-nama-dept" required placeholder="Contoh: Information Technology" class="w-full border border-gray-300 rounded px-3 py-2 text-xs focus:outline-none focus:border-[#1ab394]">
            </div>
            <div id="wrap-status-dept" class="hidden">
                <label class="block font-bold text-gray-700 uppercase mb-1">Status Keaktifan</label>
                <select name="is_active" id="select-status-dept" class="w-full border border-gray-300 rounded px-3 py-2 text-xs focus:outline-none focus:border-[#1ab394]">
                    <option value="1">Aktif</option>
                    <option value="0">Nonaktif</option>
                </select>
            </div>
            <div class="flex justify-end gap-2 pt-2 border-t border-gray-100">
                <button type="button" onclick="tutupModalDept()" class="px-3 py-1.5 bg-gray-100 text-gray-600 rounded font-semibold cursor-pointer hover:bg-gray-200">Batal</button>
                <button type="button" onclick="validasiDanKonfirmasiDept()" class="px-4 py-1.5 bg-[#1ab394] hover:bg-[#18a689] text-white rounded font-bold cursor-pointer">Simpan</button>
            </div>
        </form>
    </div>
</div>

{{-- MODAL TAMBAH SUB DEPARTEMEN --}}
<div id="modal-sub" class="fixed inset-0 bg-black/60 z-50 flex items-center justify-center hidden p-4 backdrop-blur-xs">
    <div class="bg-white rounded-lg shadow-2xl w-full max-w-sm overflow-hidden border border-gray-200" onclick="event.stopPropagation()">
        <div class="bg-[#1ab394] px-4 py-3 text-white flex justify-between items-center font-bold text-xs uppercase">
            <span>Tambah Sub Departemen</span>
            <button type="button" onclick="tutupModalSub()" class="bg-transparent border-0 text-white text-lg cursor-pointer leading-none">&times;</button>
        </div>
        <form id="form-tambah-sub" method="POST" action="{{ route('master-organisasi.sub-departemen.store') }}" class="p-4 space-y-3 m-0 text-xs">
            @csrf
            <input type="hidden" name="departemen_id" id="sub-dept-parent-id">
            <div>
                <label class="block font-bold text-gray-400 uppercase mb-1">Departemen Induk</label>
                <span id="label-parent-dept" class="font-bold text-gray-800 text-sm block">—</span>
            </div>
            <div>
                <label class="block font-bold text-gray-700 uppercase mb-1">Nama Sub Departemen <span class="text-red-500">*</span></label>
                <input type="text" name="nama_sub_departemen" id="input-tambah-sub" required placeholder="Contoh: Technical Support / R&D" class="w-full border border-gray-300 rounded px-3 py-2 text-xs focus:outline-none focus:border-[#1ab394]">
            </div>
            <div class="flex justify-end gap-2 pt-2 border-t border-gray-100">
                <button type="button" onclick="tutupModalSub()" class="px-3 py-1.5 bg-gray-100 text-gray-600 rounded font-semibold cursor-pointer hover:bg-gray-200">Batal</button>
                <button type="button" onclick="validasiDanKonfirmasiTambahSub()" class="px-4 py-1.5 bg-[#1ab394] hover:bg-[#18a689] text-white rounded font-bold cursor-pointer">Simpan</button>
            </div>
        </form>
    </div>
</div>

{{-- MODAL EDIT SUB DEPARTEMEN --}}
<div id="modal-edit-sub" class="fixed inset-0 bg-black/60 z-50 flex items-center justify-center hidden p-4 backdrop-blur-xs">
    <div class="bg-white rounded-lg shadow-2xl w-full max-w-sm overflow-hidden border border-gray-200" onclick="event.stopPropagation()">
        <div class="bg-amber-500 px-4 py-3 text-white flex justify-between items-center font-bold text-xs uppercase">
            <span>Edit Sub Departemen</span>
            <button type="button" onclick="tutupModalEditSub()" class="bg-transparent border-0 text-white text-lg cursor-pointer leading-none">&times;</button>
        </div>
        <form id="form-edit-sub" method="POST" class="p-4 space-y-3 m-0 text-xs">
            @csrf
            @method('PUT')
            <div>
                <label class="block font-bold text-gray-400 uppercase mb-1">Departemen Induk</label>
                <span id="label-parent-dept-edit" class="font-bold text-gray-800 text-sm block">—</span>
            </div>
            <div>
                <label class="block font-bold text-gray-700 uppercase mb-1">Nama Sub Departemen <span class="text-red-500">*</span></label>
                <input type="text" name="nama_sub_departemen" id="input-edit-nama-sub" required class="w-full border border-gray-300 rounded px-3 py-2 text-xs focus:outline-none focus:border-amber-500">
            </div>
            <div>
                <label class="block font-bold text-gray-700 uppercase mb-1">Status Keaktifan</label>
                <select name="is_active" id="select-status-sub" class="w-full border border-gray-300 rounded px-3 py-2 text-xs focus:outline-none focus:border-amber-500">
                    <option value="1">Aktif</option>
                    <option value="0">Nonaktif</option>
                </select>
            </div>
            <div class="flex justify-end gap-2 pt-2 border-t border-gray-100">
                <button type="button" onclick="tutupModalEditSub()" class="px-3 py-1.5 bg-gray-100 text-gray-600 rounded font-semibold cursor-pointer hover:bg-gray-200">Batal</button>
                <button type="button" onclick="validasiDanKonfirmasiEditSub()" class="px-4 py-1.5 bg-amber-500 hover:bg-amber-600 text-white rounded font-bold cursor-pointer">Simpan Perubahan</button>
            </div>
        </form>
    </div>
</div>

{{-- MODAL WARNING / KONFIRMASI UNIVERSAL --}}
<div id="modal-warning-universal" class="fixed inset-0 z-[100] hidden bg-black/60 backdrop-blur-xs flex items-center justify-center p-4 animate-fadeIn">
    <div class="bg-white rounded-lg shadow-2xl w-full max-w-sm overflow-hidden border border-gray-200" onclick="event.stopPropagation()">
        <div id="warn-header-bar" class="bg-[#f8ac59] px-4 py-3 text-white flex items-center gap-2 font-bold text-xs uppercase">
            <i id="warn-header-icon" class="fa fa-exclamation-triangle text-base"></i>
            <span id="warn-header-title">Konfirmasi Aksi</span>
        </div>
        <div class="p-5 text-center">
            <div id="warn-icon-box" class="w-12 h-12 rounded-full bg-amber-50 text-amber-500 border border-amber-200 flex items-center justify-center mx-auto mb-3 text-xl">
                <i id="warn-body-icon" class="fa fa-question"></i>
            </div>
            <h4 id="warn-main-text" class="text-sm font-bold text-gray-800 mb-1.5">Apakah Anda Yakin?</h4>
            <p id="warn-desc-text" class="text-xs text-gray-500 leading-relaxed m-0 text-justify">
                Tindakan ini akan mempengaruhi data master sistem.
            </p>
        </div>
        <div class="bg-gray-50 border-t border-gray-100 px-4 py-3 flex justify-end gap-2">
            <button type="button" onclick="tutupModalWarningUniversal()" class="px-3 py-1.5 bg-white border border-gray-300 rounded text-xs font-semibold text-gray-600 hover:bg-gray-100 cursor-pointer shadow-xs">
                Periksa Lagi
            </button>
            <button type="button" id="warn-btn-confirm" class="px-4 py-1.5 bg-[#1ab394] hover:bg-[#18a689] text-white rounded text-xs font-bold border-0 cursor-pointer shadow-xs flex items-center gap-1">
                <i class="fa fa-check"></i> Ya, Lanjutkan
            </button>
        </div>
    </div>
</div>

{{-- FORM DELETE HIDDEN --}}
<form id="form-delete-sub-hidden" method="POST" class="hidden">
    @csrf
    @method('DELETE')
</form>

<script>
var aksiKonfirmasiCallback = null;

function tampilkanWarning(judul, pesan, iconClass, headerColor, confirmBtnColor, onConfirm) {
    document.getElementById('warn-header-title').textContent = judul;
    document.getElementById('warn-desc-text').innerHTML = pesan;

    var headerBar = document.getElementById('warn-header-bar');
    headerBar.className = 'px-4 py-3 text-white flex items-center gap-2 font-bold text-xs uppercase ' + headerColor;

    var confirmBtn = document.getElementById('warn-btn-confirm');
    confirmBtn.className = 'px-4 py-1.5 text-white rounded text-xs font-bold border-0 cursor-pointer shadow-xs flex items-center gap-1 ' + confirmBtnColor;

    aksiKonfirmasiCallback = onConfirm;
    document.getElementById('modal-warning-universal').classList.remove('hidden');
    document.body.style.overflow = 'hidden';
}

function tutupModalWarningUniversal() {
    document.getElementById('modal-warning-universal').classList.add('hidden');
    document.body.style.overflow = '';
    aksiKonfirmasiCallback = null;
}

document.getElementById('warn-btn-confirm').addEventListener('click', function() {
    if (typeof aksiKonfirmasiCallback === 'function') {
        aksiKonfirmasiCallback();
    }
    tutupModalWarningUniversal();
});

// ── LIVE SEARCH INSTAN NAMA LOKASI ──
function filterLiveLokasiArea() {
    var input = document.getElementById('live-search-lokasi').value.toLowerCase().trim();
    var rows = document.querySelectorAll('#tbody-lokasi .row-lokasi');
    var noMatchRow = document.getElementById('no-match-lokasi');
    var pagination = document.getElementById('pagination-lokasi-wrapper');
    var matchedCount = 0;

    rows.forEach(function(row) {
        var nama = row.getAttribute('data-nama') || '';

        if (nama.includes(input)) {
            row.style.display = '';
            matchedCount++;
        } else {
            row.style.display = 'none';
        }
    });

    if (noMatchRow) {
        if (matchedCount === 0 && rows.length > 0) {
            noMatchRow.classList.remove('hidden');
        } else {
            noMatchRow.classList.add('hidden');
        }
    }

    if (pagination) {
        pagination.style.display = input.length > 0 ? 'none' : '';
    }
}

function resetLiveLokasiArea() {
    var searchInput = document.getElementById('live-search-lokasi');
    if (searchInput) {
        searchInput.value = '';
        filterLiveLokasiArea();
    }
}

// ── LOKASI: Logic & Warning ──
var isEditLokasi = false;

function bukaModalTambahLokasi() {
    isEditLokasi = false;
    document.getElementById('label-modal-lokasi').textContent = 'Tambah Lokasi Kantor';
    document.getElementById('form-lokasi').action = "{{ route('master-organisasi.lokasi.store') }}";
    document.getElementById('method-put-lokasi').innerHTML = '';
    document.getElementById('form-lokasi').reset();
    document.getElementById('wrap-status-lokasi').classList.add('hidden');
    document.getElementById('modal-lokasi').classList.remove('hidden');
    document.body.style.overflow = 'hidden';
}

function bukaModalEditLokasi(lok) {
    isEditLokasi = true;
    document.getElementById('label-modal-lokasi').textContent = 'Edit Lokasi Kantor';
    document.getElementById('form-lokasi').action = '{{ url("master-organisasi/lokasi") }}/' + lok.id;
    document.getElementById('method-put-lokasi').innerHTML = '<input type="hidden" name="_method" value="PUT">';
    document.getElementById('input-nama-lokasi').value = lok.nama_lokasi || '';
    document.getElementById('select-status-lokasi').value = lok.is_active ? '1' : '0';
    document.getElementById('wrap-status-lokasi').classList.remove('hidden');
    document.getElementById('modal-lokasi').classList.remove('hidden');
    document.body.style.overflow = 'hidden';
}

function tutupModalLokasi() {
    document.getElementById('modal-lokasi').classList.add('hidden');
    document.body.style.overflow = '';
}

function validasiDanKonfirmasiLokasi() {
    var nama = document.getElementById('input-nama-lokasi').value.trim();
    if (!nama) {
        alert('Nama Lokasi Kantor wajib diisi!');
        document.getElementById('input-nama-lokasi').focus();
        return;
    }

    if (isEditLokasi) {
        tampilkanWarning(
            'Konfirmasi Edit Lokasi',
            'Mengubah nama lokasi kantor <strong>"' + nama + '"</strong> akan otomatis memperbarui seluruh transaksi distribusi aset yang tersimpan pada lokasi ini.',
            'fa-pencil',
            'bg-amber-500',
            'bg-amber-500 hover:bg-amber-600',
            function() { document.getElementById('form-lokasi').submit(); }
        );
    } else {
        tampilkanWarning(
            'Konfirmasi Tambah Lokasi',
            'Apakah Anda yakin ingin mendaftarkan lokasi kantor baru <strong>"' + nama + '"</strong> ke dalam database master?',
            'fa-check',
            'bg-[#1ab394]',
            'bg-[#1ab394] hover:bg-[#18a689]',
            function() { document.getElementById('form-lokasi').submit(); }
        );
    }
}

// ── DEPARTEMEN: Logic & Warning ──
var isEditDept = false;

function bukaModalTambahDept() {
    isEditDept = false;
    document.getElementById('label-modal-dept').textContent = 'Tambah Departemen';
    document.getElementById('form-dept').action = "{{ route('master-organisasi.departemen.store') }}";
    document.getElementById('method-put-dept').innerHTML = '';
    document.getElementById('form-dept').reset();
    document.getElementById('wrap-status-dept').classList.add('hidden');
    document.getElementById('modal-dept').classList.remove('hidden');
    document.body.style.overflow = 'hidden';
}

function bukaModalEditDept(dept) {
    isEditDept = true;
    document.getElementById('label-modal-dept').textContent = 'Edit Departemen';
    document.getElementById('form-dept').action = '{{ url("master-organisasi/departemen") }}/' + dept.id;
    document.getElementById('method-put-dept').innerHTML = '<input type="hidden" name="_method" value="PUT">';
    document.getElementById('input-nama-dept').value = dept.nama_departemen || '';
    document.getElementById('select-status-dept').value = dept.is_active ? '1' : '0';
    document.getElementById('wrap-status-dept').classList.remove('hidden');
    document.getElementById('modal-dept').classList.remove('hidden');
    document.body.style.overflow = 'hidden';
}

function tutupModalDept() {
    document.getElementById('modal-dept').classList.add('hidden');
    document.body.style.overflow = '';
}

function validasiDanKonfirmasiDept() {
    var nama = document.getElementById('input-nama-dept').value.trim();
    if (!nama) {
        alert('Nama Departemen wajib diisi!');
        document.getElementById('input-nama-dept').focus();
        return;
    }

    if (isEditDept) {
        tampilkanWarning(
            'Konfirmasi Edit Departemen',
            'Mengubah nama departemen <strong>"' + nama + '"</strong> akan otomatis memperbarui seluruh riwayat transaksi mutasi & penugasan pada divisi ini.',
            'fa-pencil',
            'bg-amber-500',
            'bg-amber-500 hover:bg-amber-600',
            function() { document.getElementById('form-dept').submit(); }
        );
    } else {
        tampilkanWarning(
            'Konfirmasi Tambah Departemen',
            'Apakah Anda yakin ingin mendaftarkan departemen <strong>"' + nama + '"</strong> ke dalam sistem?',
            'fa-check',
            'bg-[#1ab394]',
            'bg-[#1ab394] hover:bg-[#18a689]',
            function() { document.getElementById('form-dept').submit(); }
        );
    }
}

// ── SUB DEPARTEMEN: Logic & Warning ──
function bukaModalTambahSub(deptId, deptName) {
    document.getElementById('sub-dept-parent-id').value = deptId;
    document.getElementById('label-parent-dept').textContent = deptName;
    document.getElementById('input-tambah-sub').value = '';
    document.getElementById('modal-sub').classList.remove('hidden');
    document.body.style.overflow = 'hidden';
}

function tutupModalSub() {
    document.getElementById('modal-sub').classList.add('hidden');
    document.body.style.overflow = '';
}

function validasiDanKonfirmasiTambahSub() {
    var nama = document.getElementById('input-tambah-sub').value.trim();
    if (!nama) {
        alert('Nama Sub Departemen wajib diisi!');
        document.getElementById('input-tambah-sub').focus();
        return;
    }
    tampilkanWarning(
        'Tambah Sub Departemen',
        'Simpan sub departemen <strong>"' + nama + '"</strong> pada departemen induk ini?',
        'fa-plus',
        'bg-[#1ab394]',
        'bg-[#1ab394] hover:bg-[#18a689]',
        function() { document.getElementById('form-tambah-sub').submit(); }
    );
}

function bukaModalEditSub(sub, deptName) {
    document.getElementById('label-parent-dept-edit').textContent = deptName;
    document.getElementById('input-edit-nama-sub').value = sub.nama_sub_departemen;
    document.getElementById('select-status-sub').value = sub.is_active ? '1' : '0';
    document.getElementById('form-edit-sub').action = '{{ url("master-organisasi/sub-departemen") }}/' + sub.id;
    document.getElementById('modal-edit-sub').classList.remove('hidden');
    document.body.style.overflow = 'hidden';
}

function tutupModalEditSub() {
    document.getElementById('modal-edit-sub').classList.add('hidden');
    document.body.style.overflow = '';
}

function validasiDanKonfirmasiEditSub() {
    var nama = document.getElementById('input-edit-nama-sub').value.trim();
    if (!nama) {
        alert('Nama Sub Departemen wajib diisi!');
        document.getElementById('input-edit-nama-sub').focus();
        return;
    }
    tampilkanWarning(
        'Konfirmasi Edit Sub Departemen',
        'Mengubah nama sub departemen menjadi <strong>"' + nama + '"</strong> akan otomatis menyelaraskan data transaksi distribusi yang terkait.',
        'fa-pencil',
        'bg-amber-500',
        'bg-amber-500 hover:bg-amber-600',
        function() { document.getElementById('form-edit-sub').submit(); }
    );
}

function konfirmasiHapusSub(id, nama) {
    tampilkanWarning(
        'HAPUS SUB DEPARTEMEN',
        'Apakah Anda yakin ingin menghapus sub departemen <strong>"' + nama + '"</strong>?<br><span class="text-red-500 font-bold">Data yang dihapus tidak dapat dipulihkan kembali!</span>',
        'fa-trash',
        'bg-red-500',
        'bg-red-500 hover:bg-red-600',
        function() {
            var f = document.getElementById('form-delete-sub-hidden');
            f.action = '{{ url("master-organisasi/sub-departemen") }}/' + id;
            f.submit();
        }
    );
}

window.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') {
        tutupModalLokasi();
        tutupModalDept();
        tutupModalSub();
        tutupModalEditSub();
        tutupModalWarningUniversal();
    }
});
</script>
@endsection