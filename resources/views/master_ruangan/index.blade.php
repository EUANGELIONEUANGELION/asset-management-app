@extends('layouts.app')

@section('title', 'Master Ruangan & Penempatan')

@section('content')
<div class="w-full min-h-screen bg-[#f3f3f4] p-4 sm:p-6">

    {{-- Header --}}
    <div class="bg-white border border-[#e7eaec] rounded px-6 py-4 flex flex-col sm:flex-row justify-between items-start sm:items-center gap-3 mb-6 shadow-xs">
        <div>
            <h2 class="text-lg font-bold text-gray-700 m-0 flex items-center gap-2">
                <i class="fa fa-map-marker text-[#1ab394]"></i> Master Ruangan &amp; Penempatan
            </h2>
            <p class="text-xs text-gray-400 mt-0.5 m-0">
                Kelola direktori nama ruangan, laboratorium, dan lokasi penempatan unit terdistribusi.
            </p>
        </div>
        <button type="button" onclick="bukaModalTambah(true)"
                class="inline-flex items-center gap-1.5 bg-[#1ab394] hover:bg-[#18a689] text-white px-3.5 py-2 rounded text-xs font-semibold shadow-xs transition border-0 cursor-pointer">
            <i class="fa fa-plus"></i> Tambah Ruangan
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

    {{-- ── LIVE SEARCH & FILTER TOOLBAR ── --}}
    <div class="bg-white border border-[#e7eaec] rounded shadow-xs p-4 mb-6">
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 items-end">
            <div>
                <label class="block text-[10px] font-bold text-gray-500 uppercase mb-1">Status Keaktifan</label>
                <select id="filter-status-live" class="w-full bg-white border border-gray-300 rounded px-2.5 py-1.5 text-xs text-gray-700 font-medium focus:outline-none focus:border-[#1ab394] cursor-pointer">
                    <option value="">-- Semua Status --</option>
                    <option value="1">Aktif Saja</option>
                    <option value="0">Non-Aktif Saja</option>
                </select>
            </div>

            <div class="sm:col-span-2">
                <div class="flex justify-between items-center mb-1">
                    <label class="block text-[10px] font-bold text-gray-500 uppercase m-0">Live Search Ruangan / Lokasi</label>
                    <span id="badge-total-info" class="text-[11px] font-bold text-emerald-700 bg-emerald-50 border border-emerald-200 px-2 py-0.2 rounded">
                        Total: {{ $ruangan->total() }} Ruangan
                    </span>
                </div>
                <div class="relative flex items-center">
                    <input type="text" id="input-live-search" placeholder="Ketik nama ruangan (misal: R&D, QC, Server, Meeting, Lab)..."
                           autocomplete="off"
                           class="w-full border-2 border-emerald-200 rounded px-3.5 py-2 pl-9 pr-9 text-xs text-gray-700 bg-emerald-50/20 focus:bg-white focus:outline-none focus:border-[#1ab394] transition">
                    <i class="fa fa-search absolute left-3 text-emerald-600 text-xs pointer-events-none"></i>
                    
                    <span id="spinner-live-search" class="hidden absolute right-3 text-[#1ab394] text-xs">
                        <i class="fa fa-spinner fa-spin"></i>
                    </span>
                    <button type="button" id="btn-clear-search" onclick="resetLiveSearch()" class="hidden absolute right-3 text-gray-400 hover:text-gray-600 border-0 bg-transparent cursor-pointer text-sm">
                        &times;
                    </button>
                </div>
            </div>
        </div>
    </div>

    {{-- ── GRID CONTAINER CARD RUANGAN ── --}}
    <div id="grid-ruangan-box" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
        @forelse($ruangan as $item)
            @php
                $terikat = $item->terikat_aset ?? false;
                $totalAset = $item->total_aset_terikat ?? 0;
            @endphp
            <div class="bg-white border border-[#e7eaec] rounded shadow-xs p-5 flex flex-col justify-between hover:border-[#1ab394] transition">
                <div>
                    <div class="flex items-start justify-between mb-1.5 gap-2">
                        <h3 class="text-sm font-bold text-gray-800 m-0 flex items-center gap-2">
                            <i class="fa fa-map-marker text-[#1ab394]"></i>
                            <span>{{ $item->nama_ruangan }}</span>
                        </h3>
                        <div class="flex items-center gap-1 shrink-0">
                            @if($terikat)
                                <span class="bg-blue-50 text-blue-700 border border-blue-200 text-[10px] font-bold px-1.5 py-0.5 rounded" title="Dipakai oleh {{ $totalAset }} data aset">
                                    <i class="fa fa-link mr-0.5"></i> Terpakai ({{ $totalAset }})
                                </span>
                            @endif

                            @if(!($item->is_active ?? true))
                                <span class="bg-gray-100 text-gray-500 border border-gray-200 text-[10px] font-bold px-1.5 py-0.5 rounded">Non-aktif</span>
                            @else
                                <span class="bg-emerald-50 text-emerald-700 border border-emerald-200 text-[10px] font-bold px-1.5 py-0.5 rounded">Aktif</span>
                            @endif
                        </div>
                    </div>

                    <div class="space-y-1 mb-4">
                        @if($item->kode_ruangan)
                            <div class="text-[11px] font-mono text-gray-500 font-semibold">
                                Kode: <span class="text-gray-700">{{ $item->kode_ruangan }}</span>
                            </div>
                        @endif
                        <p class="text-xs text-gray-500 m-0 font-medium line-clamp-2">
                            {{ $item->keterangan ?: 'Tidak ada rincian keterangan peruntukan.' }}
                        </p>
                    </div>
                </div>

                {{-- Action Buttons --}}
                <div class="flex items-center gap-1.5 pt-3 border-t border-gray-100">
                    <button type="button"
                            onclick="bukaModalEdit({{ $item->id }}, '{{ addslashes($item->nama_ruangan) }}', '{{ addslashes($item->kode_ruangan ?? '') }}', '{{ addslashes($item->keterangan ?? '') }}', {{ ($item->is_active ?? true) ? 1 : 0 }}, {{ $terikat ? 1 : 0 }})"
                            class="flex-1 bg-white border border-blue-400 text-blue-600 hover:bg-blue-600 hover:text-white px-2.5 py-1.5 rounded text-xs font-semibold text-center transition cursor-pointer">
                        <i class="fa fa-edit mr-1"></i> Edit Ruangan
                    </button>

                    @if($terikat)
                        {{-- HANYA TOMBOL HAPUS YANG DIDISABLE --}}
                        <button type="button"
                                disabled
                                class="bg-gray-100 border border-gray-200 text-gray-400 px-2.5 py-1.5 rounded text-xs font-semibold cursor-not-allowed opacity-60"
                                title="Tidak dapat dihapus karena masih terikat pada {{ $totalAset }} data aset!">
                            <i class="fa fa-lock"></i>
                        </button>
                    @else
                        <button type="button"
                                onclick="bukaModalHapus({{ $item->id }}, '{{ addslashes($item->nama_ruangan) }}')"
                                class="bg-white border border-red-400 text-red-500 hover:bg-red-500 hover:text-white px-2.5 py-1.5 rounded text-xs font-semibold transition cursor-pointer"
                                title="Hapus Ruangan">
                            <i class="fa fa-trash"></i>
                        </button>
                    @endif
                </div>
            </div>
        @empty
            <div class="col-span-full bg-white border border-[#e7eaec] rounded p-8 text-center text-gray-400 italic text-xs shadow-xs">
                <i class="fa fa-folder-open-o text-3xl mb-2 block opacity-40"></i>
                Belum ada data ruangan. Klik <b>"Tambah Ruangan"</b> untuk mendaftarkan ruangan baru.
            </div>
        @endforelse
    </div>

    {{-- Pagination Bawaan --}}
    <div id="pagination-box" class="mt-6">
        @if($ruangan->hasPages())
            {{ $ruangan->links() }}
        @endif
    </div>
</div>

{{-- MODAL TAMBAH RUANGAN --}}
<div id="modal-tambah-ruangan" class="fixed inset-0 bg-black/60 z-[100] flex items-center justify-center hidden backdrop-blur-sm p-4">
    <div class="bg-white rounded-lg shadow-2xl w-full max-w-md overflow-hidden border border-gray-200 animate-fadeIn">
        <div class="bg-[#1ab394] px-4 py-3 text-white flex justify-between items-center">
            <h4 class="font-bold text-xs uppercase m-0 flex items-center gap-2">
                <i class="fa fa-plus-circle"></i> Tambah Ruangan Baru
            </h4>
            <button type="button" onclick="bukaModalTambah(false)" class="text-white text-lg font-bold bg-transparent border-0 cursor-pointer outline-none">&times;</button>
        </div>
        <form method="POST" action="{{ route('master_ruangan.store') }}" class="p-5 space-y-4 m-0 bg-white">
            @csrf
            <div>
                <label class="block text-xs font-bold text-gray-700 uppercase mb-1 tracking-wider">
                    Nama Ruangan / Penempatan <span class="text-red-500">*</span>
                </label>
                <input type="text" name="nama_ruangan" id="input-nama-ruangan"
                       placeholder="Contoh: Utility Boiler Primary / Server IT Factory"
                       required
                       class="w-full border border-gray-300 rounded px-3 py-2 text-xs focus:outline-none focus:border-[#1ab394] font-medium text-gray-700">
            </div>

            <div>
                <label class="block text-xs font-bold text-gray-700 uppercase mb-1 tracking-wider">
                    Kode Ruangan (Opsional)
                </label>
                <input type="text" name="kode_ruangan" id="input-kode-ruangan"
                       placeholder="Contoh: RM-1.21A / B09.G09"
                       class="w-full border border-gray-300 rounded px-3 py-2 text-xs font-mono focus:outline-none focus:border-[#1ab394] font-medium text-gray-700">
            </div>

            <div>
                <label class="block text-xs font-bold text-gray-700 uppercase mb-1 tracking-wider">
                    Keterangan / Fungsi
                </label>
                <textarea name="keterangan" id="input-keterangan" rows="2"
                          placeholder="Catatan fungsi ruangan, gedung, atau lokasi lantai..."
                          class="w-full border border-gray-300 rounded px-3 py-2 text-xs focus:outline-none focus:border-[#1ab394] font-medium text-gray-700"></textarea>
            </div>

            <div class="flex items-center gap-2 pt-1">
                <input type="checkbox" name="is_active" id="tambah-is-active" value="1" checked
                       class="rounded text-[#1ab394] w-4 h-4 cursor-pointer accent-[#1ab394]">
                <label for="tambah-is-active" class="text-xs text-gray-700 font-semibold cursor-pointer select-none">
                    Status Aktif (Tampil di form input distribusi aset)
                </label>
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

{{-- MODAL EDIT RUANGAN --}}
<div id="modal-edit-ruangan" class="fixed inset-0 bg-black/60 z-[100] flex items-center justify-center hidden backdrop-blur-sm p-4">
    <div class="bg-white rounded-lg shadow-2xl w-full max-w-md overflow-hidden border border-gray-200 animate-fadeIn">
        <div class="bg-blue-600 px-4 py-3 text-white flex justify-between items-center">
            <h4 class="font-bold text-xs uppercase m-0 flex items-center gap-2">
                <i class="fa fa-edit"></i> Edit Ruangan
            </h4>
            <button type="button" onclick="bukaModalEdit(false)" class="text-white text-lg font-bold bg-transparent border-0 cursor-pointer outline-none">&times;</button>
        </div>
        <form id="form-edit-ruangan" method="POST" action="" class="p-5 space-y-4 m-0 bg-white">
            @csrf
            @method('PUT')

            <div>
                <label class="block text-xs font-bold text-gray-700 uppercase mb-1 tracking-wider">
                    Nama Ruangan / Penempatan <span class="text-red-500">*</span>
                </label>
                <input type="text" name="nama_ruangan" id="edit-nama-ruangan" required
                       class="w-full border border-gray-300 rounded px-3 py-2 text-xs focus:outline-none focus:border-blue-500 font-medium text-gray-700">
            </div>

            <div>
                <label class="block text-xs font-bold text-gray-700 uppercase mb-1 tracking-wider">
                    Kode Ruangan (Opsional)
                </label>
                <input type="text" name="kode_ruangan" id="edit-kode-ruangan"
                       class="w-full border border-gray-300 rounded px-3 py-2 text-xs font-mono focus:outline-none focus:border-blue-500 font-medium text-gray-700">
            </div>

            <div>
                <label class="block text-xs font-bold text-gray-700 uppercase mb-1 tracking-wider">
                    Keterangan / Fungsi
                </label>
                <textarea name="keterangan" id="edit-keterangan" rows="2"
                          class="w-full border border-gray-300 rounded px-3 py-2 text-xs focus:outline-none focus:border-blue-500 font-medium text-gray-700"></textarea>
            </div>

            {{-- STATUS KEAKTIFAN TETAP DAPAT DIUBAH BEBAS WALAUPUN TERIKAT --}}
            <div class="flex items-center gap-2 pt-1">
                <input type="checkbox" name="is_active" id="edit-is-active" value="1" onchange="toggleWarningNonaktif(this.checked)"
                       class="rounded text-blue-600 w-4 h-4 cursor-pointer accent-blue-600">
                <label for="edit-is-active" class="text-xs text-gray-700 font-semibold cursor-pointer select-none">
                    Status Aktif (Tampil di form input distribusi aset)
                </label>
            </div>

            <div id="warning-nonaktif-box" class="p-2.5 bg-amber-50 border border-amber-200 rounded text-[11px] text-amber-800 hidden leading-relaxed">
                {{-- Diisi secara dinamis oleh JavaScript --}}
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

{{-- MODAL HAPUS RUANGAN --}}
<div id="modal-hapus-ruangan" class="fixed inset-0 bg-black/60 z-[110] flex items-center justify-center hidden backdrop-blur-sm p-4">
    <div class="bg-white rounded-lg shadow-2xl w-full max-w-sm overflow-hidden border border-red-200 animate-fadeIn">
        <div class="bg-red-600 px-4 py-3 text-white flex justify-between items-center">
            <h4 class="font-bold text-xs uppercase m-0 flex items-center gap-1.5">
                <i class="fa fa-exclamation-triangle"></i> Hapus Ruangan
            </h4>
            <button type="button" onclick="bukaModalHapus(false)" class="bg-transparent border-0 text-white text-sm cursor-pointer outline-none">&times;</button>
        </div>
        <div class="p-5 text-xs text-gray-600 bg-white text-center">
            <i class="fa fa-trash-o text-4xl text-red-500 mb-2 block animate-pulse"></i>
            <h5 class="text-sm font-bold text-gray-800 m-0 mb-2">Konfirmasi Penghapusan</h5>
            <p class="text-gray-500 text-xs m-0 mb-3">
                Apakah Anda yakin ingin menghapus data ruangan <b id="hapus-nama-display" class="font-bold text-red-600"></b>?
            </p>
            <div class="bg-red-50 border border-red-100 rounded p-3 text-red-700 text-left text-[11px] leading-relaxed">
                <strong>PERINGATAN:</strong>
                <ul class="list-disc pl-4 m-0 mt-1 space-y-0.5">
                    <li>Ruangan yang dihapus tidak akan dapat dipilih kembali di masa mendatang.</li>
                    <li>Sistem hanya mengizinkan penghapusan jika ruangan tidak terikat pada aset mana pun.</li>
                </ul>
            </div>
        </div>
        <form id="form-hapus-ruangan" method="POST" action="" class="m-0 inline">
            @csrf
            @method('DELETE')
            <div class="flex justify-end gap-2 px-5 py-3 bg-gray-50 border-t border-gray-200">
                <button type="button" onclick="bukaModalHapus(false)" class="px-3.5 py-1.5 text-xs text-gray-600 bg-white border border-gray-300 rounded cursor-pointer font-semibold hover:bg-gray-100 transition">Batal</button>
                <button type="submit" class="px-4 py-1.5 text-xs text-white bg-red-600 rounded hover:bg-red-700 font-bold border-0 cursor-pointer shadow-sm transition">
                    <i class="fa fa-trash mr-1"></i> Hapus Ruangan
                </button>
            </div>
        </form>
    </div>
</div>

<script>
    let timerLiveSearch;
    const inputSearch   = document.getElementById('input-live-search');
    const selectStatus  = document.getElementById('filter-status-live');
    const spinner       = document.getElementById('spinner-live-search');
    const btnClear      = document.getElementById('btn-clear-search');
    const gridBox       = document.getElementById('grid-ruangan-box');
    const badgeTotal    = document.getElementById('badge-total-info');
    const paginationBox = document.getElementById('pagination-box');
    let currentTerikatState = 0;

    function escapeHtml(text) {
        if (!text) return '';
        return String(text).replace(/[&<>"']/g, m => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#039;'}[m]));
    }

    function jalankanLiveSearch() {
        clearTimeout(timerLiveSearch);
        const q      = inputSearch.value.trim();
        const status = selectStatus.value;

        if (q.length > 0) {
            btnClear.classList.remove('hidden');
        } else {
            btnClear.classList.add('hidden');
        }

        spinner.classList.remove('hidden');

        timerLiveSearch = setTimeout(() => {
            const params = new URLSearchParams();
            if (q) params.append('search', q);
            if (status !== '') params.append('status', status);

            fetch(`{{ route('master_ruangan.index') }}?` + params.toString(), {
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json'
                }
            })
            .then(res => res.json())
            .then(res => {
                spinner.classList.add('hidden');
                if (res.status === 'success') {
                    badgeTotal.textContent = `Ditemukan: ${res.total} Ruangan`;
                    
                    if (q || status !== '') {
                        paginationBox.classList.add('hidden');
                    } else {
                        paginationBox.classList.remove('hidden');
                    }

                    if (!res.data || res.data.length === 0) {
                        gridBox.innerHTML = `
                            <div class="col-span-full bg-white border border-[#e7eaec] rounded p-8 text-center text-gray-400 italic text-xs shadow-xs">
                                <i class="fa fa-search text-3xl mb-2 block opacity-40"></i>
                                Tidak ditemukan ruangan yang sesuai dengan kata kunci "${escapeHtml(q)}".
                            </div>`;
                        return;
                    }

                    gridBox.innerHTML = res.data.map(item => {
                        const statusBadge = item.is_active
                            ? `<span class="bg-emerald-50 text-emerald-700 border border-emerald-200 text-[10px] font-bold px-1.5 py-0.5 rounded">Aktif</span>`
                            : `<span class="bg-gray-100 text-gray-500 border border-gray-200 text-[10px] font-bold px-1.5 py-0.5 rounded">Non-aktif</span>`;

                        const terikatBadge = item.terikat_aset
                            ? `<span class="bg-blue-50 text-blue-700 border border-blue-200 text-[10px] font-bold px-1.5 py-0.5 rounded" title="Dipakai oleh ${item.total_aset_terikat} data aset"><i class="fa fa-link mr-0.5"></i> Terpakai (${item.total_aset_terikat})</span>`
                            : '';

                        const kodeTeks = item.kode_ruangan
                            ? `<div class="text-[11px] font-mono text-gray-500 font-semibold">Kode: <span class="text-gray-700">${escapeHtml(item.kode_ruangan)}</span></div>`
                            : '';

                        const btnHapus = item.terikat_aset
                            ? `<button type="button" disabled class="bg-gray-100 border border-gray-200 text-gray-400 px-2.5 py-1.5 rounded text-xs font-semibold cursor-not-allowed opacity-60" title="Tidak dapat dihapus karena masih terikat pada ${item.total_aset_terikat} data aset!"><i class="fa fa-lock"></i></button>`
                            : `<button type="button" onclick="bukaModalHapus(${item.id}, '${escapeHtml(item.nama_ruangan).replace(/'/g, "\\'")}')" class="bg-white border border-red-400 text-red-500 hover:bg-red-500 hover:text-white px-2.5 py-1.5 rounded text-xs font-semibold transition cursor-pointer" title="Hapus Ruangan"><i class="fa fa-trash"></i></button>`;

                        const itemJson = JSON.stringify({
                            id: item.id,
                            nama: item.nama_ruangan,
                            kode: item.kode_ruangan || '',
                            ket: item.keterangan || '',
                            is_active: item.is_active ? 1 : 0,
                            terikat: item.terikat_aset ? 1 : 0
                        }).replace(/"/g, '&quot;');

                        return `
                            <div class="bg-white border border-[#e7eaec] rounded shadow-xs p-5 flex flex-col justify-between hover:border-[#1ab394] transition animate-fadeIn">
                                <div>
                                    <div class="flex items-start justify-between mb-1.5 gap-2">
                                        <h3 class="text-sm font-bold text-gray-800 m-0 flex items-center gap-2">
                                            <i class="fa fa-map-marker text-[#1ab394]"></i>
                                            <span>${escapeHtml(item.nama_ruangan)}</span>
                                        </h3>
                                        <div class="flex items-center gap-1 shrink-0">
                                            ${terikatBadge}
                                            ${statusBadge}
                                        </div>
                                    </div>

                                    <div class="space-y-1 mb-4">
                                        ${kodeTeks}
                                        <p class="text-xs text-gray-500 m-0 font-medium line-clamp-2">
                                            ${escapeHtml(item.keterangan || 'Tidak ada rincian keterangan peruntukan.')}
                                        </p>
                                    </div>
                                </div>

                                <div class="flex items-center gap-1.5 pt-3 border-t border-gray-100">
                                    <button type="button"
                                            onclick='bukaModalEditViaJson(${itemJson})'
                                            class="flex-1 bg-white border border-blue-400 text-blue-600 hover:bg-blue-600 hover:text-white px-2.5 py-1.5 rounded text-xs font-semibold text-center transition cursor-pointer">
                                        <i class="fa fa-edit mr-1"></i> Edit Ruangan
                                    </button>
                                    ${btnHapus}
                                </div>
                            </div>
                        `;
                    }).join('');
                }
            })
            .catch(() => spinner.classList.add('hidden'));
        }, 250);
    }

    inputSearch.addEventListener('input', jalankanLiveSearch);
    selectStatus.addEventListener('change', jalankanLiveSearch);

    function resetLiveSearch() {
        inputSearch.value = '';
        selectStatus.value = '';
        btnClear.classList.add('hidden');
        jalankanLiveSearch();
    }

    function bukaModalEditViaJson(item) {
        bukaModalEdit(item.id, item.nama, item.kode, item.ket, item.is_active, item.terikat);
    }

    function bukaModalTambah(buka) {
        var m = document.getElementById('modal-tambah-ruangan');
        if (buka) {
            document.getElementById('input-nama-ruangan').value = '';
            document.getElementById('input-kode-ruangan').value = '';
            document.getElementById('input-keterangan').value   = '';
            document.getElementById('tambah-is-active').checked  = true;
            m.classList.remove('hidden');
            document.body.style.overflow = 'hidden';
            setTimeout(() => document.getElementById('input-nama-ruangan').focus(), 50);
        } else {
            m.classList.add('hidden');
            document.body.style.overflow = '';
        }
    }

    function bukaModalEdit(idOrFalse, nama, kode, keterangan, isActive, isTerikat = 0) {
        var m = document.getElementById('modal-edit-ruangan');
        if (idOrFalse === false) {
            m.classList.add('hidden');
            document.body.style.overflow = '';
            return;
        }
        currentTerikatState = isTerikat;
        document.getElementById('form-edit-ruangan').action = '/master-ruangan/' + idOrFalse;
        document.getElementById('edit-nama-ruangan').value  = nama;
        document.getElementById('edit-kode-ruangan').value  = kode;
        document.getElementById('edit-keterangan').value    = keterangan;

        var isChecked = (isActive === 1 || isActive === true);
        var cbActive = document.getElementById('edit-is-active');
        cbActive.checked = isChecked;
        cbActive.disabled = false; // Tetap bisa diubah kapan saja

        toggleWarningNonaktif(isChecked);

        m.classList.remove('hidden');
        document.body.style.overflow = 'hidden';
    }

    function toggleWarningNonaktif(isChecked) {
        var box = document.getElementById('warning-nonaktif-box');
        if (!isChecked) {
            box.classList.remove('hidden');
            if (currentTerikatState === 1) {
                box.innerHTML = `
                    <div class="font-bold flex items-center gap-1.5 mb-0.5 text-amber-700">
                        <i class="fa fa-info-circle"></i> Info Status Nonaktif:
                    </div>
                    Ruangan ini sedang terikat pada aset. Menonaktifkannya <strong>tidak akan menghapus riwayat aset</strong> yang sudah ada, melainkan hanya menyembunyikannya dari opsi pilihan formulir baru.
                `;
            } else {
                box.innerHTML = `
                    <div class="font-bold flex items-center gap-1.5 mb-0.5 text-amber-700">
                        <i class="fa fa-info-circle"></i> Info Status Nonaktif:
                    </div>
                    Ruangan ini tidak akan muncul lagi di opsi pilihan formulir distribusi aset baru.
                `;
            }
        } else {
            box.classList.add('hidden');
        }
    }

    function bukaModalHapus(idOrFalse, nama) {
        var m = document.getElementById('modal-hapus-ruangan');
        if (idOrFalse === false) {
            m.classList.add('hidden');
            document.body.style.overflow = '';
            return;
        }
        document.getElementById('form-hapus-ruangan').action = '/master-ruangan/' + idOrFalse;
        document.getElementById('hapus-nama-display').textContent = nama;
        m.classList.remove('hidden');
        document.body.style.overflow = 'hidden';
    }

    document.addEventListener('click', function(e) {
        var mt = document.getElementById('modal-tambah-ruangan');
        var me = document.getElementById('modal-edit-ruangan');
        var mh = document.getElementById('modal-hapus-ruangan');
        if (mt && e.target === mt) bukaModalTambah(false);
        if (me && e.target === me) bukaModalEdit(false);
        if (mh && e.target === mh) bukaModalHapus(false);
    });

    window.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') {
            bukaModalTambah(false);
            bukaModalEdit(false);
            bukaModalHapus(false);
        }
    });
</script>
@endsection