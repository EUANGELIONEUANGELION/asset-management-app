@extends('layouts.app')

@section('title', 'Layanan Servis Device')

@push('styles')
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.11/css/jquery.dataTables.min.css">
    <link rel="stylesheet" href="https://cdn.datatables.net/buttons/2.4.2/css/buttons.dataTables.min.css">
    <link rel="stylesheet" href="https://cdn.datatables.net/responsive/2.5.0/css/responsive.dataTables.min.css">
    <style>
        .dataTables_wrapper { width:100% !important; max-width:100% !important; clear:both !important; }
        #workflow-table th, #workflow-table td {
            vertical-align: middle !important;
            text-align: center !important;
            word-wrap: break-word !important;
            white-space: normal !important;
        }
        #workflow-table td.col-instruksi { text-align: justify !important; }
        .qr-zoom-modal-nav { display:flex; justify-content:space-between; width:100%; margin-top:2px; }
        @media (max-width: 767px) {
            #desktop-table-wrapper { display:none !important; }
            #wrapper-mobile-cards.grid { display:grid !important; }
        }
        @media (min-width: 768px) { #wrapper-mobile-cards { display:none !important; } }
        .mobile-actions-grid { display:grid; grid-template-columns:1fr 1fr; gap:6px; }
        .mobile-actions-grid > * { width:100% !important; }
        #app-sidebar-overlay { position:fixed; inset:0; background:rgba(0,0,0,.5); z-index:999; display:none; }
        #app-sidebar-overlay.active { display:block; }
        .pg-btn {
            display:inline-flex; align-items:center; justify-content:center;
            min-width:30px; height:28px; padding:0 8px;
            border-radius:4px; font-size:11px; font-weight:600; cursor:pointer;
            border:1px solid #d1d5db; background:#fff; color:#4b5563;
        }
        .pg-btn:hover:not(:disabled) { background:#f3f4f6; }
        .pg-btn.active { background:#1ab394; border-color:#1ab394; color:#fff; }
        .pg-btn:disabled { opacity:.4; cursor:not-allowed; pointer-events:none; }
        .pg-ellipsis { display:inline-flex; align-items:center; padding:0 4px; color:#9ca3af; font-size:12px; }
        #desktop-table-wrapper { position:relative; }

        .tab-servis-btn {
            padding: 10px 14px;
            font-size: 12px;
            font-weight: 600;
            color: #676a6c;
            border-bottom: 2px solid transparent;
            cursor: pointer;
            transition: all 0.2s ease;
            white-space: nowrap;
            background: transparent !important;
        }
        .tab-servis-btn:hover { color: #1ab394; }
        .tab-servis-btn.active {
            border-bottom: 2px solid #1ab394 !important;
            color: #1ab394 !important;
            font-weight: 700;
        }

        .field-error {
            border-color: #ed5565 !important;
            background-color: #fef2f2 !important;
            box-shadow: 0 0 0 2px rgba(237, 85, 101, 0.2) !important;
        }
        .custom-scroll::-webkit-scrollbar { width: 5px; }
        .custom-scroll::-webkit-scrollbar-track { background: #f8fafc; }
        .custom-scroll::-webkit-scrollbar-thumb { background-color: #cbd5e1; border-radius: 4px; }
    </style>
@endpush

@push('scripts')
    <script src="https://cdn.datatables.net/1.13.11/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/buttons/2.4.2/js/dataTables.buttons.min.js"></script>
    <script src="https://cdn.datatables.net/buttons/2.4.2/js/buttons.html5.min.js"></script>
    <script src="https://cdn.datatables.net/buttons/2.4.2/js/buttons.print.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jszip/3.10.1/jszip.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/pdfmake/0.2.7/pdfmake.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/pdfmake/0.2.7/vfs_fonts.js"></script>
    <script src="https://cdn.datatables.net/responsive/2.5.0/js/dataTables.responsive.min.js"></script>
@endpush

@section('content')
    <div id="app-sidebar-overlay" onclick="closeMobileSidebar()"></div>

    <div class="w-full h-screen overflow-y-auto flex flex-col bg-[#f3f3f4] m-0 p-0" id="main-view-wrapper">

        {{-- FLASH TOAST & VALIDATION ERRORS --}}
        @if(session('toast_success'))
            <div class="mx-6 mt-4 p-3 bg-[#1ab394] text-white rounded shadow-sm text-xs font-bold flex items-center justify-between">
                <div class="flex items-center gap-2"><i class="fa fa-check-circle text-base"></i><span>{{ session('toast_success') }}</span></div>
                <button type="button" onclick="this.parentElement.remove()" class="bg-transparent border-0 text-white font-bold cursor-pointer text-base">&times;</button>
            </div>
        @endif
        @if(session('toast_error'))
            <div class="mx-6 mt-4 p-3 bg-[#ed5565] text-white rounded shadow-sm text-xs font-bold flex items-center justify-between">
                <div class="flex items-center gap-2"><i class="fa fa-times-circle text-base"></i><span>{{ session('toast_error') }}</span></div>
                <button type="button" onclick="this.parentElement.remove()" class="bg-transparent border-0 text-white font-bold cursor-pointer text-base">&times;</button>
            </div>
        @endif
        @if($errors->any())
            <div class="mx-6 mt-4 p-3 bg-[#ed5565] text-white rounded shadow-sm text-xs font-bold flex items-center justify-between">
                <div class="flex items-center gap-2"><i class="fa fa-exclamation-triangle text-base"></i><span>{{ $errors->first() }}</span></div>
                <button type="button" onclick="this.parentElement.remove()" class="bg-transparent border-0 text-white font-bold cursor-pointer text-base">&times;</button>
            </div>
        @endif

        {{-- PAGE HEADER --}}
        <div class="bg-white border-b border-[#e7eaec] px-4 sm:px-6 py-5 flex flex-col sm:flex-row justify-between items-start sm:items-center gap-3 flex-shrink-0 shadow-sm">
            <div class="flex items-center gap-3">
                <button onclick="toggleMobileSidebar()" type="button" class="md:hidden inline-flex items-center justify-center w-9 h-9 rounded bg-gray-100 border border-gray-200 text-gray-600 cursor-pointer">
                    <i class="fa fa-bars"></i>
                </button>
                <div>
                    <h2 class="text-xl font-light text-gray-700 mb-1">
                        <i class="fa fa-wrench text-[#1ab394] mr-1"></i> Layanan Servis Device
                    </h2>
                    <div class="text-xs text-gray-400">
                        <span class="font-bold">Halo, {{ Auth::user()->nama ?? Auth::user()->name }}!</span>
                        Kelola permohonan, penugasan teknisi, serta riwayat tindakan servis perangkat.
                    </div>
                </div>
            </div>
            <div class="flex flex-wrap gap-2 w-full sm:w-auto justify-start sm:justify-end">
                <button type="button" onclick="bukaModalInputMandiri()"
                    class="bg-[#1ab394] text-white px-4 py-2 rounded text-xs font-semibold hover:bg-[#18a689] transition shadow-sm border-0 cursor-pointer flex items-center justify-center gap-1.5">
                    <i class="fa fa-plus"></i> Input Servis Baru
                </button>
                <a href="{{ route('public.servis.index') }}" target="_blank"
                    class="bg-white border border-gray-300 text-gray-700 hover:bg-gray-50 px-3 py-2 rounded text-xs font-semibold transition shadow-3xs flex items-center gap-1.5 no-underline">
                    <i class="fa fa-external-link text-[#1ab394]"></i> Portal Pengajuan Publik
                </a>
            </div>
        </div>

        {{-- WORKFLOW VIEW --}}
        <div id="front-page-workflow">

            {{-- 4 TAB KONTROL SERVIS --}}
            <div class="px-4 sm:px-6 pt-5 flex-shrink-0">
                <div class="bg-white border border-[#e7eaec] rounded shadow-sm px-3 pt-2">
                    <div class="flex gap-2 border-b border-gray-100 overflow-x-auto">
                        <button type="button" onclick="gantiTabServis('antrean')" id="tab-btn-antrean" class="tab-servis-btn active flex items-center gap-2">
                            <i class="fa fa-inbox text-inherit"></i> Antrean Permohonan
                        </button>
                        <button type="button" onclick="gantiTabServis('aktif')" id="tab-btn-aktif" class="tab-servis-btn flex items-center gap-2">
                            <i class="fa fa-cog text-inherit"></i> Servis Dikerjakan
                        </button>
                        <button type="button" onclick="gantiTabServis('verifikasi')" id="tab-btn-verifikasi" class="tab-servis-btn flex items-center gap-2">
                            <i class="fa fa-check-square-o text-inherit"></i> Menunggu Verifikasi
                        </button>
                        <button type="button" onclick="gantiTabServis('riwayat')" id="tab-btn-riwayat" class="tab-servis-btn flex items-center gap-2">
                            <i class="fa fa-history text-inherit"></i> Riwayat Selesai
                        </button>
                    </div>

                    {{-- FILTER PANEL REALTIME --}}
                    <div class="py-3">
                        <form id="filter-form" onsubmit="event.preventDefault();"
                            class="m-0 grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-3 items-end">

                            <div>
                                <label class="block text-[10px] font-bold text-gray-500 uppercase mb-1">Cari Identitas / Pelapor / Vendor</label>
                                <input type="text" id="custom-live-search" name="search"
                                    oninput="triggerSearch()"
                                    placeholder="No Accounting, SAP, IT, Pelapor, Vendor, Woli..."
                                    class="w-full border border-gray-300 rounded px-3 py-1.5 text-xs focus:outline-none focus:border-[#1ab394] font-medium">
                            </div>

                            <div>
                                <label class="block text-[10px] font-bold text-gray-500 uppercase mb-1">Saring PT Pemilik</label>
                                <select id="filter-pt" name="filter_pt" onchange="triggerSearch()"
                                    class="w-full bg-white border border-gray-300 rounded px-2.5 py-1.5 text-xs focus:outline-none text-gray-600 cursor-pointer font-semibold">
                                    <option value="">-- Semua PT Pemilik --</option>
                                    @foreach(\App\Models\MasterPtPemilik::where('is_active', true)->orderBy('nama_pt')->get() as $pt)
                                        <option value="{{ $pt->nama_pt }}">{{ $pt->nama_pt }}</option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="flex gap-2">
                                <button type="button" onclick="triggerSearch();"
                                    class="flex-1 bg-[#1ab394] text-white px-3 py-1.5 rounded text-xs font-semibold hover:bg-[#18a689] border-0 cursor-pointer shadow-sm transition">
                                    <i class="fa fa-filter mr-1"></i> Terapkan
                                </button>
                                <button type="button" onclick="resetFilter();"
                                    class="flex-1 bg-gray-500 text-white px-3 py-1.5 rounded text-xs font-semibold hover:bg-gray-600 border-0 cursor-pointer shadow-sm transition">
                                    <i class="fa fa-refresh mr-1"></i> Reset
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>

            {{-- TABEL DATA --}}
            <div class="p-4 sm:px-6 pb-6 flex-1 w-full">
                <div class="bg-white border border-[#e7eaec] rounded shadow-sm p-4 sm:p-6 mb-12 w-full overflow-hidden">

                    <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-3 mb-4 border-b border-gray-100 pb-3">
                        <h3 class="text-sm font-bold text-gray-700 uppercase tracking-wide flex items-center gap-2 m-0" id="label-status-aktif-tabel">
                            <i class="fa fa-tasks text-[#1ab394]"></i> Antrean Permohonan Masuk
                        </h3>
                        <div id="dt-buttons-container" class="flex flex-wrap gap-1"></div>
                    </div>

                    <div class="w-full overflow-x-auto block" id="desktop-table-wrapper">
                        <table id="workflow-table" class="table table-striped table-bordered table-hover w-full text-xs align-middle" style="width:100%">
                            <thead>
                                <tr class="bg-[#f5f5f6] border-b border-[#e7eaec] text-[#676a6c] font-bold uppercase tracking-wider">
                                    <th class="text-center align-middle no-export" style="width:110px;">Nomor IT (QR)</th>
                                    <th class="text-center align-middle" style="width:200px;">Identitas &amp; PT Pemilik</th>
                                    <th class="text-center align-middle" style="min-width:240px;">Keluhan &amp; Tindakan Servis</th>
                                    <th class="text-center align-middle" style="width:140px;">Pelapor &amp; Tiket Woli</th>
                                    <th class="text-center align-middle" style="width:140px;">Penanganan &amp; Petugas</th>
                                    <th class="text-center align-middle no-export" style="width:90px;">Dokumentasi</th>
                                    <th class="text-center align-middle" style="width:140px;">Hasil &amp; Catatan</th>
                                    <th class="text-center align-middle no-export" style="width:140px;">Aksi</th>
                                </tr>
                            </thead>
                            <tbody id="wrapper-baris-tabel" class="text-[#676a6c]"></tbody>
                        </table>
                    </div>

                    {{-- MOBILE CARD VIEW --}}
                    <div id="wrapper-mobile-cards" class="hidden grid grid-cols-1 gap-4"></div>
                    
                    {{-- EMPTY STATE MOBILE --}}
                    <div id="mobile-empty-state" class="hidden md:hidden p-6 text-center text-gray-400 bg-gray-50/50 font-light rounded-lg border border-dashed border-gray-200 select-none">
                        <i class="fa fa-search text-2xl block mb-2 opacity-50"></i>
                        Tidak ada permohonan servis pada kategori ini.
                    </div>

                    {{-- PAGINATION --}}
                    <div class="mt-5 flex flex-col sm:flex-row items-center justify-between gap-3 px-1 border-t border-gray-100 pt-4" id="pagination-wrapper">
                        <div class="flex items-center gap-3 text-xs text-gray-500">
                            <span id="pagination-info" class="font-medium">Menampilkan 0 data</span>
                            <select id="per-page-select" onchange="onPerPageChange(this.value)"
                                class="border border-gray-300 rounded px-2 py-1 text-xs bg-white font-semibold cursor-pointer focus:outline-none focus:border-[#1ab394]">
                                <option value="10">10 / hal</option>
                                <option value="20" selected>20 / hal</option>
                                <option value="50">50 / hal</option>
                                <option value="100">100 / hal</option>
                            </select>
                        </div>
                        <div id="pagination-buttons" class="flex flex-wrap items-center gap-1"></div>
                    </div>

                </div>
            </div>
        </div>
    </div>

    {{-- MODAL OVERLAYS --}}
    @include('servis.modals')

    <script>
    var workflowTable = null;
    let timerDebounce;

    var activeTabServis = 'antrean';

    const currentUserId   = parseInt("{{ Auth::id() }}") || 0;
    const currentUserRole = "{{ Auth::user() ? Auth::user()->role : 'guest' }}";

    var _pg = {
        page    : 1,
        lastPage: 1,
        perPage : 20,
        total   : 0,
        from    : 0,
        to      : 0,
    };

    // ===== SIDEBAR MOBILE =====
    function getSidebarEl() { return document.querySelector('#sidebar,.sidebar,.nav-sidebar,#side-menu'); }
    function openMobileSidebar()  { var s=getSidebarEl(); if(!s) return; s.classList.add('sidebar-open'); document.getElementById('app-sidebar-overlay')?.classList.add('active'); document.body.style.overflow='hidden'; }
    function closeMobileSidebar() { var ov=document.getElementById('app-sidebar-overlay'); if(!ov || !ov.classList.contains('active')) return; var s=getSidebarEl(); if(s) s.classList.remove('sidebar-open'); ov.classList.remove('active'); document.body.style.overflow=''; }
    function toggleMobileSidebar(){ var s=getSidebarEl(); if(!s) return; s.classList.contains('sidebar-open') ? closeMobileSidebar() : openMobileSidebar(); }
    (function () {
        var w = document.getElementById('main-view-wrapper');
        if (w) w.addEventListener('scroll', closeMobileSidebar, { passive: true });
        window.addEventListener('scroll', closeMobileSidebar, { passive: true });
        window.addEventListener('resize', function () { if (window.innerWidth >= 768) closeMobileSidebar(); });
    })();

    function escapeHtml(text) {
        if (!text) return '';
        return String(text).replace(/[&<>"']/g, m => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#039;'}[m]));
    }
    function bukaTutupModal(id, buka) {
        var m = document.getElementById(id); if (!m) return;
        m.classList[buka ? 'remove' : 'add']('hidden');
        document.body.style.overflow = buka ? 'hidden' : '';
    }

    function beriStatusMerah(el) {
        if (!el) return;
        el.classList.add('field-error');
    }
    function hapusStatusMerah(el) {
        if (!el) return;
        el.classList.remove('field-error');
    }

    function gantiTabServis(tabKey) {
        activeTabServis = tabKey;
        document.querySelectorAll('.tab-servis-btn').forEach(btn => btn.classList.remove('active'));
        document.getElementById(`tab-btn-${tabKey}`).classList.add('active');

        const labels = {
            'antrean': '<i class="fa fa-tasks text-[#1ab394]"></i> Antrean Permohonan Masuk',
            'aktif': '<i class="fa fa-cog text-gray-600"></i> Servis Sedang Dikerjakan Teknisi / Vendor',
            'verifikasi': '<i class="fa fa-check-square-o text-gray-600"></i> Servis Menunggu Verifikasi Final',
            'riwayat': '<i class="fa fa-history text-gray-600"></i> Riwayat Servis Selesai &amp; Rusak Total'
        };
        document.getElementById('label-status-aktif-tabel').innerHTML = labels[tabKey] || '<i class="fa fa-tasks text-[#1ab394]"></i> Data Servis';

        _pg.page = 1;
        lakukanLiveSearch();
    }

    function initDataTablesNative() {
        const btnContainer = document.getElementById('dt-buttons-container');
        if (btnContainer) btnContainer.innerHTML = '';

        if ($.fn.DataTable.isDataTable('#workflow-table')) {
            $('#workflow-table').DataTable().destroy();
        }

        workflowTable = $('#workflow-table').DataTable({
            pageLength: _pg.perPage,
            paging    : false,
            searching : false,
            info      : false,
            responsive: true,
            dom       : '<"html5buttons">lrtip',
            columns: [
                { title:'Nomor IT (QR)',            className:'no-export dt-center' },
                { title:'Identitas & PT Pemilik',   className:'dt-center' },
                { title:'Keluhan & Tindakan',       className:'col-instruksi' },
                { title:'Pelapor & Woli',           className:'dt-center' },
                { title:'Penanganan & Petugas',     className:'dt-center' },
                { title:'Dokumentasi',              className:'no-export dt-center' },
                { title:'Hasil & Catatan',          className:'dt-center' },
                { title:'Aksi',                     className:'no-export dt-center' }
            ],
            language: {
                emptyTable : '<i class="fa fa-search mr-1"></i> Data servis tidak ditemukan',
                zeroRecords: '<i class="fa fa-search mr-1"></i> Data servis tidak ditemukan'
            },
            buttons: [
                { extend:'copy',  text:'<i class="fa fa-copy"></i>', className:'bg-white border border-gray-300 text-gray-700 px-2 rounded hover:bg-gray-50', exportOptions:{columns:[0,1,2,3,4,6]} },
                { extend:'csv',   text:'CSV',   className:'bg-white border border-gray-300 text-gray-700 px-2 rounded hover:bg-gray-50', exportOptions:{columns:[0,1,2,3,4,6]} },
                { extend:'excel', text:'Excel', className:'bg-white border border-gray-300 text-gray-700 px-2 rounded hover:bg-gray-50', exportOptions:{columns:[0,1,2,3,4,6]} },
                { extend:'pdf',   text:'PDF',   className:'bg-white border border-gray-300 text-gray-700 px-2 rounded hover:bg-gray-50', orientation:'landscape', exportOptions:{columns:[0,1,2,3,4,6]} },
                { extend:'print', text:'Print', className:'bg-white border border-gray-300 text-gray-700 px-2 rounded hover:bg-gray-50', exportOptions:{columns:[0,1,2,3,4,6]} }
            ],
            ordering: false,
            destroy : true
        });

        if (workflowTable.buttons().length && $('#dt-buttons-container').length) {
            workflowTable.buttons().container().appendTo('#dt-buttons-container');
        }
    }

    window.goToPage = function (page) {
        if (page < 1 || page > _pg.lastPage) return;
        _pg.page = page;
        lakukanLiveSearch();
        document.getElementById('desktop-table-wrapper')?.scrollIntoView({ behavior:'smooth', block:'start' });
    };

    window.onPerPageChange = function (val) {
        _pg.perPage = parseInt(val) || 20;
        _pg.page    = 1;
        lakukanLiveSearch();
    };

    function buildPageRange(current, last) {
        if (last <= 7) return Array.from({ length: last }, (_, i) => i + 1);
        var p = [1];
        if (current > 4) p.push('...');
        var s = Math.max(2, current - 2), e = Math.min(last - 1, current + 2);
        for (var i = s; i <= e; i++) p.push(i);
        if (current < last - 3) p.push('...');
        p.push(last);
        return p;
    }

    function updatePaginationUI() {
        var info = document.getElementById('pagination-info');
        var btns = document.getElementById('pagination-buttons');
        if (!info || !btns) return;

        if (_pg.total === 0) {
            info.textContent = 'Tidak ada data permohonan';
        } else {
            info.textContent = 'Menampilkan ' + _pg.from + '–' + _pg.to + ' dari ' + _pg.total + ' data servis';
        }

        btns.innerHTML = '';
        if (_pg.lastPage <= 1) return;

        var prev = document.createElement('button');
        prev.type = 'button';
        prev.innerHTML = '<i class="fa fa-chevron-left"></i>';
        prev.className = 'pg-btn';
        if (_pg.page === 1) prev.disabled = true;
        prev.onclick = function () { goToPage(_pg.page - 1); };
        btns.appendChild(prev);

        buildPageRange(_pg.page, _pg.lastPage).forEach(function (p) {
            if (p === '...') {
                var el = document.createElement('span');
                el.className = 'pg-ellipsis';
                el.textContent = '…';
                btns.appendChild(el);
            } else {
                var btn = document.createElement('button');
                btn.type = 'button';
                btn.textContent = p;
                btn.className = 'pg-btn' + (p === _pg.page ? ' active' : '');
                btn.onclick = (function (pg) { return function () { goToPage(pg); }; })(p);
                btns.appendChild(btn);
            }
        });

        var next = document.createElement('button');
        next.type = 'button';
        next.innerHTML = '<i class="fa fa-chevron-right"></i>';
        next.className = 'pg-btn';
        if (_pg.page === _pg.lastPage) next.disabled = true;
        next.onclick = function () { goToPage(_pg.page + 1); };
        btns.appendChild(next);
    }

    window.resetFilter = function () {
        document.getElementById('custom-live-search').value = '';
        document.getElementById('filter-pt').value          = '';
        _pg.page = 1;
        lakukanLiveSearch();
    };

    window.triggerSearch = function () {
        _pg.page = 1;
        lakukanLiveSearch();
    };

    function lakukanLiveSearch() {
        clearTimeout(timerDebounce);

        const keyword  = document.getElementById('custom-live-search').value.trim();
        const filterPt = document.getElementById('filter-pt').value;

        const containerTabel  = document.getElementById('wrapper-baris-tabel');
        const containerMobile = document.getElementById('wrapper-mobile-cards');

        timerDebounce = setTimeout(function () {
            var params = new URLSearchParams();
            params.append('tab', activeTabServis);
            if (keyword)  params.append('keyword',   keyword);
            if (filterPt) params.append('filter_pt', filterPt);
            params.append('page',     _pg.page);
            params.append('per_page', _pg.perPage);

            fetch('{{ route("servis.datatable") }}?' + params.toString())
                .then(r => r.json())
                .then(resp => {
                    const data = resp.data || [];

                    _pg.page     = resp.current_page || 1;
                    _pg.lastPage = resp.last_page    || 1;
                    _pg.total    = resp.total        || 0;
                    _pg.from     = data.length ? ((_pg.page - 1) * _pg.perPage) + 1 : 0;
                    _pg.to       = data.length ? _pg.from + data.length - 1 : 0;

                    if ($.fn.DataTable.isDataTable('#workflow-table')) {
                        $('#workflow-table').DataTable().destroy();
                    }
                    if (containerTabel)  containerTabel.innerHTML  = '';
                    if (containerMobile) containerMobile.innerHTML = '';

                    if (!data || data.length === 0) {
                        if (containerMobile) {
                            containerMobile.innerHTML = `<div class="p-6 text-center text-gray-400 bg-gray-50/50 font-light rounded-lg border border-dashed border-gray-200 col-span-full">Tidak ada permohonan servis pada kategori ini.</div>`;
                        }
                        document.getElementById('mobile-empty-state')?.classList.add('hidden');
                        updatePaginationUI();
                        initDataTablesNative();
                        return;
                    }

                    document.getElementById('mobile-empty-state')?.classList.add('hidden');

                    var desktopHtml = '';
                    var mobileHtml  = '';

                    data.forEach(function (row) {
                        try {
                            var isVendor   = (row.jalur_servis === 'vendor');
                            var themeColor = '#94a3b8';
                            var badgeText  = row.status_servis.toUpperCase().replace(/_/g, ' ');

                            if (row.status_servis === 'selesai')            { themeColor = '#1ab394'; badgeText = 'SELESAI / READY'; }
                            else if (row.status_servis === 'rusak_total')   { themeColor = '#ed5565'; badgeText = 'RUSAK TOTAL'; }
                            else if (row.status_servis === 'dikerjakan')    { themeColor = isVendor ? '#7c3aed' : '#3b82f6'; badgeText = isVendor ? 'PROSES VENDOR' : 'DIKERJAKAN'; }
                            else if (row.status_servis === 'menunggu_verifikasi') { themeColor = '#ea580c'; badgeText = 'MENUNGGU VERIFIKASI'; }
                            else if (row.status_servis === 'menunggu_penugasan')  { themeColor = '#f8ac59'; badgeText = 'MENUNGGU TUGAS'; }

                            var badgeH1 = '';
                            if (row.status_h1 === 'kritis') {
                                badgeH1 = '<span class="bg-red-100 text-red-700 border border-red-300 text-[9px] font-bold px-2 py-0.5 rounded-full block mt-1"><i class="fa fa-clock-o mr-1"></i>TENGGAT H-' + row.sisa_hari + '</span>';
                            } else if (row.status_h1 === 'terlambat') {
                                badgeH1 = '<span class="bg-red-600 text-white text-[9px] font-bold px-2 py-0.5 rounded-full block mt-1"><i class="fa fa-exclamation mr-1"></i>TERLAMBAT ' + Math.abs(row.sisa_hari) + ' HARI</span>';
                            }

                            var cpPills = '';
                            if (!isVendor && row.checkpoints && Array.isArray(row.checkpoints) && row.checkpoints.length > 0) {
                                cpPills = '<div class="flex flex-wrap justify-start gap-1 mt-1.5">';
                                row.checkpoints.forEach(function(cp) {
                                    var tim = Boolean(cp.is_checked_tim);
                                    var svp = Boolean(cp.is_checked_svp);
                                    var cls = svp ? 'bg-green-50 text-green-700 border-green-200 font-bold' : (tim ? 'bg-blue-50 text-blue-600 border-blue-200' : 'bg-gray-100 text-gray-500 border-gray-200');
                                    var ico = svp ? 'fa-check-circle text-green-500' : (tim ? 'fa-check text-blue-400' : 'fa-circle-o text-gray-300');
                                    cpPills += '<span class="inline-flex items-center gap-0.5 text-[9px] px-1.5 py-0.5 rounded-full border ' + cls + '"><i class="fa ' + ico + '"></i> ' + escapeHtml(cp.nama_poin) + '</span>';
                                });
                                cpPills += '</div>';
                            }

                            var qrHtml = '<div class="flex flex-col items-center justify-center text-gray-400"><i class="fa fa-lock text-base"></i><span class="text-[9px] mt-0.5">Belum Ada</span></div>';
                            if (row.rfid_code && row.rfid_code !== '—') {
                                var qrUrl = 'https://api.qrserver.com/v1/create-qr-code/?size=250x250&data=' + encodeURIComponent(row.rfid_code);
                                qrHtml = '<div class="flex flex-col items-center justify-center gap-1 mx-auto">'
                                    + '<div class="inline-block p-1 bg-white border border-gray-200 rounded shadow-3xs cursor-zoom-in hover:border-blue-400" onclick="showPhotoZoomDirect(\'' + qrUrl + '\',\'Nomor IT: ' + escapeHtml(row.rfid_code) + '\')">'
                                    + '<img src="https://api.qrserver.com/v1/create-qr-code/?size=40x40&data=' + encodeURIComponent(row.rfid_code) + '" class="w-[40px] h-[40px] block mx-auto select-none" alt="QR">'
                                    + '</div>'
                                    + '<span class="bg-emerald-50 text-emerald-700 border border-emerald-200 font-mono text-[9px] font-bold px-1.5 py-0.5 rounded tracking-wide break-all max-w-[120px]">' + escapeHtml(row.rfid_code) + '</span>'
                                    + '</div>';
                            }

                            var fotoArr = Array.isArray(row.foto_pengerjaan)
                                ? row.foto_pengerjaan
                                : (typeof row.foto_pengerjaan === 'string' ? JSON.parse(row.foto_pengerjaan || '[]') : []);

                            var fotoHtml = '<span class="text-gray-300 font-light select-none italic text-[10px]">—</span>';
                            if (fotoArr.length > 0) {
                                var allUrls = fotoArr.map(f => '/storage/' + f);
                                var jsonPhotos = JSON.stringify(allUrls).replace(/'/g, '&apos;');
                                fotoHtml = '<div class="flex flex-col items-center justify-center mx-auto">'
                                    + '<div class="w-10 h-9 rounded overflow-hidden border border-gray-200 shadow-sm cursor-zoom-in relative group transition hover:border-blue-400" data-photos=\'' + jsonPhotos + '\' onclick="event.stopPropagation(); showPhotoZoomElement(this,\'Servis: ' + escapeHtml(row.no_aset) + '\')">'
                                    + '<img src="/storage/' + fotoArr[0] + '" class="w-full h-full object-cover select-none" alt="Foto">'
                                    + (fotoArr.length > 1 ? '<div class="absolute inset-0 bg-black/40 flex items-center justify-center text-white text-[8px] font-bold">+' + (fotoArr.length - 1) + '</div>' : '')
                                    + '</div></div>';
                            }

                            var hasilAkhirHtml = '<span class="text-white px-2 py-0.5 rounded-sm text-[9px] font-bold uppercase tracking-wide inline-block" style="background-color:' + themeColor + ';">' + badgeText + '</span>';
                            if (row.status_akhir_barang === 'berhasil_diperbaiki') {
                                hasilAkhirHtml = '<span class="inline-flex items-center gap-1 px-2 py-0.5 rounded text-[10px] font-bold bg-emerald-100 text-emerald-800 border border-emerald-200"><i class="fa fa-check-circle"></i> Aman (Siap Pakai)</span>';
                            } else if (row.status_akhir_barang === 'rusak_sebagian') {
                                var catatan = row.catatan_rusak_sebagian ? escapeHtml(row.catatan_rusak_sebagian) : 'Fungsi terbatas';
                                hasilAkhirHtml = '<div class="flex flex-col items-center gap-1 mx-auto max-w-[190px]">'
                                    + '<span class="inline-flex items-center gap-1 px-2 py-0.5 rounded text-[10px] font-bold bg-amber-100 text-amber-800 border border-amber-300"><i class="fa fa-exclamation-triangle text-amber-600"></i> Dengan Catatan</span>'
                                    + '<div class="text-[10px] text-amber-900 bg-amber-50/90 border border-amber-200 rounded px-2 py-0.5 leading-tight text-center w-full font-medium truncate" title="' + catatan + '"><i class="fa fa-info-circle mr-0.5 text-amber-600"></i>' + catatan + '</div>'
                                    + '</div>';
                            } else if (row.status_akhir_barang === 'rusak_total') {
                                hasilAkhirHtml = '<span class="inline-flex items-center gap-1 px-2 py-0.5 rounded text-[10px] font-bold bg-red-100 text-red-800 border border-red-200"><i class="fa fa-times-circle"></i> Rusak Total</span>';
                            }

                            var isSupervisor = ['supervisor', 'admin'].includes(String(currentUserRole || '').toLowerCase());
                            var isPetugasAssigned = (parseInt(row.petugas_id || 0) === currentUserId && currentUserId > 0);

                            var actHtml = '<div class="flex flex-col gap-1 items-center justify-center w-full max-w-[130px] mx-auto">';
                            actHtml += '<button type="button" onclick=\'openHistoriServisModal(' + JSON.stringify(row) + ')\' class="w-full bg-emerald-50/50 border border-emerald-200 text-emerald-700 px-1.5 py-1 rounded text-[9px] font-bold cursor-pointer hover:bg-emerald-100 transition shadow-3xs"><i class="fa fa-history"></i> Log Tindakan</button>';

                            if (row.status_servis === 'menunggu_penugasan') {
                                if (isSupervisor) {
                                    actHtml += '<button type="button" onclick=\'bukaModalAssign(' + JSON.stringify(row) + ')\' class="w-full text-center bg-[#1ab394] text-white px-1.5 py-1 rounded text-[9px] font-bold shadow-sm hover:bg-[#18a689] transition border-0 cursor-pointer"><i class="fa fa-user-plus"></i> Tugaskan</button>';
                                } else {
                                    actHtml += '<span class="text-gray-400 italic text-[9px] select-none py-1">Menunggu SPV</span>';
                                }
                            } else if (row.status_servis === 'dikerjakan') {
                                if (isVendor) {
                                    actHtml += '<button type="button" onclick=\'bukaModalKerja(' + JSON.stringify(row) + ')\' class="w-full text-center bg-purple-600 hover:bg-purple-700 text-white px-1.5 py-1 rounded text-[9px] font-bold shadow-sm border-0 cursor-pointer transition"><i class="fa fa-truck"></i> Input Hasil Vendor</button>';
                                } else if (isPetugasAssigned || isSupervisor) {
                                    actHtml += '<button type="button" onclick=\'bukaModalKerja(' + JSON.stringify(row) + ')\' class="w-full text-center bg-indigo-600 hover:bg-indigo-700 text-white px-1.5 py-1 rounded text-[9px] font-bold shadow-sm border-0 cursor-pointer transition"><i class="fa fa-wrench"></i> Input Tindakan</button>';
                                } else {
                                    actHtml += '<span class="text-gray-400 italic text-[9px] select-none py-1 bg-gray-50 border border-gray-100 rounded w-full text-center"><i class="fa fa-lock mr-0.5"></i> ' + escapeHtml(row.petugas) + '</span>';
                                }
                                if (isSupervisor) {
                                    actHtml += '<button type="button" onclick=\'bukaModalAssign(' + JSON.stringify(row) + ')\' class="w-full text-center bg-amber-500 hover:bg-amber-600 text-white px-1.5 py-1 rounded text-[9px] font-bold shadow-sm border-0 cursor-pointer transition"><i class="fa fa-exchange"></i> Ubah Tugas</button>';
                                }
                            } else if (row.status_servis === 'menunggu_verifikasi') {
                                if (isSupervisor) {
                                    actHtml += '<button type="button" onclick=\'bukaModalVerif(' + JSON.stringify(row) + ')\' class="w-full text-center bg-orange-500 hover:bg-orange-600 text-white px-1.5 py-1 rounded text-[9px] font-bold shadow-sm border-0 cursor-pointer transition"><i class="fa fa-check-square"></i> Verifikasi Final</button>';
                                    actHtml += '<button type="button" onclick=\'bukaModalAssign(' + JSON.stringify(row) + ')\' class="w-full text-center bg-gray-600 hover:bg-gray-700 text-white px-1.5 py-1 rounded text-[9px] font-bold shadow-sm border-0 cursor-pointer transition"><i class="fa fa-exchange"></i> Ubah Tugas</button>';
                                } else {
                                    actHtml += '<span class="text-orange-600 font-bold text-[9px] select-none py-1">Menunggu ACC</span>';
                                }
                            } else {
                                actHtml += '<span class="text-emerald-700 font-mono text-[9px] font-bold"><i class="fa fa-check"></i> Selesai</span>';
                            }

                            actHtml += '</div>';

                            var jalurBadge = isVendor
                                ? '<span class="inline-block bg-purple-100 text-purple-800 border border-purple-200 px-1.5 py-0.5 rounded text-[9px] font-bold uppercase tracking-wide mt-0.5"><i class="fa fa-truck mr-1"></i>VENDOR</span>'
                                : '<span class="text-gray-400 capitalize block">Jalur: Internal</span>';

                            desktopHtml += '<tr class="gradeA border-b border-gray-200 hover:bg-gray-50 transition">'
                                + '<td class="p-2.5 text-center align-middle">' + qrHtml + '</td>'
                                + '<td class="p-2.5 text-left align-middle font-mono text-[10px] text-gray-500"><div class="space-y-1">'
                                +   '<div>No. Accounting: <span class="font-bold text-gray-700">' + escapeHtml(row.no_aset) + '</span></div>'
                                +   '<div>Nomor SAP: <span class="font-bold text-gray-700">' + escapeHtml(row.no_sap) + '</span></div>'
                                +   '<div>Hostname: <span class="font-bold text-emerald-700">' + escapeHtml(row.hostname) + '</span></div>'
                                +   '<div class="pt-0.5"><span class="text-[9px] text-gray-400 font-sans block uppercase">PT Pemilik:</span>'
                                +   '<span class="inline-block font-sans font-bold text-teal-800 bg-teal-50 border border-teal-200 px-1.5 py-0.5 rounded text-[10px] truncate max-w-full"><i class="fa fa-building text-teal-600 mr-1"></i>' + escapeHtml(row.pt_pemilik) + '</span></div>'
                                + '</div></td>'
                                + '<td class="p-2.5 leading-relaxed align-middle col-instruksi">'
                                +   '<div class="font-bold text-gray-800 mb-1 text-xs">' + escapeHtml(row.nama_unit) + '</div>'
                                +   '<div class="text-gray-600 text-xs mb-1"><b>Keluhan:</b> ' + escapeHtml(row.keluhan) + '</div>'
                                +   (row.tindakan_perbaikan && row.tindakan_perbaikan !== '—' ? '<div class="text-[11px] text-emerald-800 bg-emerald-50 p-1.5 rounded border border-emerald-200 mt-1"><b>' + (isVendor ? 'Perbaikan Vendor:' : 'Tindakan:') + '</b> ' + escapeHtml(row.tindakan_perbaikan) + '</div>' : '')
                                +   cpPills + '</td>'
                                + '<td class="p-2.5 text-center align-middle text-[10px]">'
                                +   '<strong class="text-gray-800 text-xs block">' + escapeHtml(row.nama_pelapor) + '</strong>'
                                +   '<span class="text-gray-500 block">' + escapeHtml(row.departemen_pelapor) + '</span>'
                                +   '<span class="text-emerald-700 font-mono block"><i class="fa fa-phone mr-1"></i>' + escapeHtml(row.kontak_pelapor) + '</span>'
                                +   '<span class="inline-block mt-1 font-mono text-[9px] bg-amber-50 text-amber-800 border border-amber-200 px-1.5 py-0.5 rounded">Woli: <b>' + escapeHtml(row.no_woli) + '</b></span>'
                                + '</td>'
                                + '<td class="p-2.5 text-center align-middle text-[10px]">'
                                +   '<span class="font-bold text-gray-800 block text-xs">' + escapeHtml(row.petugas) + '</span>'
                                +   jalurBadge
                                +   '<span class="text-gray-500 font-mono block mt-0.5">Tenggat: ' + escapeHtml(row.tanggal_tenggat) + '</span>'
                                +   badgeH1
                                + '</td>'
                                + '<td class="p-2.5 text-center align-middle">' + fotoHtml + '</td>'
                                + '<td class="p-2.5 text-center align-middle">' + hasilAkhirHtml + '</td>'
                                + '<td class="p-2.5 text-center align-middle">' + actHtml + '</td>'
                                + '</tr>';

                            mobileHtml += '<div class="bg-white border border-[#e7eaec] rounded-lg shadow-sm p-4 space-y-3">'
                                + '<div class="flex justify-between items-start border-b border-gray-100 pb-2">'
                                +   '<div><span class="text-[10px] font-bold text-gray-400 uppercase">Unit &amp; Pelapor</span>'
                                +   '<div class="font-bold text-gray-800 font-mono text-sm">' + escapeHtml(row.no_aset) + '</div>'
                                +   '<div class="text-[11px] text-emerald-700 font-mono">Host: ' + escapeHtml(row.hostname) + '</div>'
                                +   '<div class="text-[10px] text-teal-800 font-semibold mt-0.5"><i class="fa fa-building text-teal-600 mr-1"></i>' + escapeHtml(row.pt_pemilik) + '</div>'
                                +   '</div>'
                                +   '<div class="text-right">' + hasilAkhirHtml + '</div>'
                                + '</div>'
                                + '<div class="text-xs text-gray-600">'
                                +   '<div class="font-bold text-gray-800">' + escapeHtml(row.nama_unit) + '</div>'
                                +   '<div><b>Keluhan:</b> ' + escapeHtml(row.keluhan) + '</div>'
                                +   cpPills
                                + '</div>'
                                + '<div class="grid grid-cols-2 gap-2 text-[10px] pt-1 border-t border-gray-100">'
                                +   '<div><span class="text-gray-400">Pelapor:</span> <b>' + escapeHtml(row.nama_pelapor) + '</b></div>'
                                +   '<div><span class="text-gray-400">' + (isVendor ? 'Vendor:' : 'Teknisi:') + '</span> <b>' + escapeHtml(row.petugas) + '</b></div>'
                                +   '<div><span class="text-gray-400">Woli:</span> <b>' + escapeHtml(row.no_woli) + '</b></div>'
                                +   '<div><span class="text-gray-400">Tenggat:</span> <b>' + escapeHtml(row.tanggal_tenggat) + '</b></div>'
                                + '</div>'
                                + '<div class="mobile-actions-grid pt-2 border-t border-gray-100">' + actHtml + '</div>'
                                + '</div>';
                        } catch (renderError) {
                            console.error('Gagal render baris ID=' + row.id, renderError);
                        }
                    });

                    if (containerTabel)  containerTabel.innerHTML  = desktopHtml;
                    if (containerMobile) containerMobile.innerHTML = mobileHtml;

                    updatePaginationUI();
                    initDataTablesNative();
                })
                .catch(err => {
                    console.error(err);
                });
        }, 150);
    }

    function openHistoriServisModal(row) {
        const identitasBox = document.getElementById('log-identitas-box');
        const spekBox      = document.getElementById('log-spek-lengkap-box');
        const timelineBox  = document.getElementById('histori-timeline');
        const cpBox        = document.getElementById('wrap-log-checkpoints');
        const fotoBox      = document.getElementById('wrap-log-foto');
        const wrapRusak    = document.getElementById('wrap-log-rusak-sebagian');
        const textRusak    = document.getElementById('log-catatan-rusak-sebagian');

        identitasBox.innerHTML = '<div class="col-span-full text-center py-2 text-gray-400 italic text-xs">Memuat identitas unit...</div>';
        spekBox.innerHTML      = '<div class="col-span-full text-center py-2 text-gray-400 italic text-xs">Mengambil spesifikasi hardware...</div>';
        timelineBox.innerHTML  = '<div class="text-center py-3 text-gray-400 italic text-xs">Menarik kronologi alur log...</div>';
        cpBox.innerHTML        = '';
        fotoBox.innerHTML      = '';
        if (wrapRusak) wrapRusak.classList.add('hidden');

        bukaTutupModal('histori-modal', true);

        fetch(`/servis/detail-log/${row.id}`)
            .then(res => res.json())
            .then(data => {
                const s = data.servis;
                const a = data.aset;

                document.getElementById('log-status-aset').textContent = a.status_aset;
                identitasBox.innerHTML = `
                    <div><span class="text-gray-400 block text-[10px] uppercase font-sans font-bold">No. Accounting:</span> <b class="text-gray-800">${escapeHtml(a.no_aset)}</b></div>
                    <div><span class="text-gray-400 block text-[10px] uppercase font-sans font-bold">Nomor SAP:</span> <b class="text-gray-800">${escapeHtml(a.no_sap)}</b></div>
                    <div><span class="text-gray-400 block text-[10px] uppercase font-sans font-bold">Hostname:</span> <b class="text-emerald-700">${escapeHtml(a.hostname)}</b></div>
                    <div><span class="text-gray-400 block text-[10px] uppercase font-sans font-bold">Nomor IT (RFID/QR):</span> <b class="text-gray-800">${escapeHtml(a.rfid_code)}</b></div>
                    <div><span class="text-gray-400 block text-[10px] uppercase font-sans font-bold">No. Garansi:</span> <b class="text-gray-800">${escapeHtml(a.nomor_garansi)}</b></div>
                    <div><span class="text-gray-400 block text-[10px] uppercase font-sans font-bold">PT Pemilik:</span> <b class="text-teal-700 font-sans">${escapeHtml(a.pt_pemilik)}</b></div>
                `;

                if (data.spesifikasi && data.spesifikasi.length > 0) {
                    spekBox.innerHTML = data.spesifikasi.map(sp => `
                        <div class="bg-gray-50/80 p-2 rounded border border-gray-100 font-mono">
                            <span class="text-gray-400 block text-[9px] uppercase font-sans font-bold">${escapeHtml(sp.label)}</span>
                            <span class="text-gray-800 font-semibold truncate block">${escapeHtml(sp.value)}</span>
                        </div>
                    `).join('');
                } else {
                    spekBox.innerHTML = '<div class="col-span-full text-center py-2 text-gray-400 italic text-xs">Belum ada atribut spesifikasi khusus pada unit ini.</div>';
                }

                document.getElementById('log-status-servis').textContent = s.status_servis;
                document.getElementById('log-pelapor').textContent       = `${s.nama_pelapor} (${s.departemen_pelapor}) - Kontak:${s.kontak_pelapor}`;
                document.getElementById('log-woli').textContent          = s.no_woli;
                document.getElementById('log-teknisi').textContent       = `${s.teknisi} [Jalur:${s.jalur_servis}]`;
                document.getElementById('log-tenggat').textContent       = s.tanggal_tenggat;
                document.getElementById('log-keluhan').textContent       = s.keluhan;
                document.getElementById('log-tindakan').textContent      = s.tindakan_perbaikan;

                if (s.catatan_rusak_sebagian && wrapRusak) {
                    textRusak.textContent = s.catatan_rusak_sebagian;
                    wrapRusak.classList.remove('hidden');
                }

                if (s.checkpoints && s.checkpoints.length > 0) {
                    cpBox.innerHTML = `
                        <span class="text-gray-400 block text-[10px] uppercase font-bold mb-1">Checkpoints Pengerjaan:</span>
                        <div class="flex flex-wrap gap-1.5">
                            ${s.checkpoints.map(cp => {
                                const checked = cp.is_checked_svp ? 'bg-green-50 text-green-700 border-green-200' : (cp.is_checked_tim ? 'bg-blue-50 text-blue-600 border-blue-200' : 'bg-gray-100 text-gray-400 border-gray-200');
                                const icon    = cp.is_checked_svp ? 'fa-check-circle text-green-500' : (cp.is_checked_tim ? 'fa-check text-blue-500' : 'fa-circle-o text-gray-300');
                                return `<span class="inline-flex items-center gap-1 text-[10px] px-2 py-0.5 rounded-full border ${checked}"><i class="fa ${icon}"></i>${escapeHtml(cp.nama_poin)}</span>`;
                            }).join('')}
                        </div>
                    `;
                }

                if (s.foto_pengerjaan && s.foto_pengerjaan.length > 0) {
                    fotoBox.innerHTML = `
                        <span class="text-gray-400 block text-[10px] uppercase font-bold mb-1">Foto Bukti Pengerjaan:</span>
                        <div class="flex gap-2 overflow-x-auto py-1">
                            ${s.foto_pengerjaan.map(url => `
                                <a href="/storage/${url}" target="_blank" class="block shrink-0">
                                    <img src="/storage/${url}" class="w-16 h-16 object-cover rounded border border-gray-200 hover:opacity-80 transition shadow-3xs" alt="Foto Servis">
                                </a>
                            `).join('')}
                        </div>
                    `;
                }

                if (data.logs && data.logs.length > 0) {
                    timelineBox.innerHTML = data.logs.map(log => `
                        <li class="relative mb-4">
                            <span class="absolute -left-[27px] top-1 bg-[#1ab394] w-2.5 h-2.5 rounded-full ring-4 ring-emerald-50"></span>
                            <div class="text-[11px] flex justify-between items-center">
                                <b class="text-gray-700 uppercase">${escapeHtml(log.action_type)} (${log.progress}%)</b>
                                <span class="text-gray-400 font-mono text-[10px]">${escapeHtml(log.formatted_time)}</span>
                            </div>
                            <p class="m-0 text-gray-600 text-xs mt-0.5">Oleh: <strong>${escapeHtml(log.actor_name)}</strong></p>${log.notes ? `<div class="m-0 text-gray-600 text-[11px] mt-1 bg-gray-50 p-2 border border-gray-200 rounded leading-relaxed">${escapeHtml(log.notes)}</div>` : ''}
                        </li>
                    `).join('');
                } else {
                    timelineBox.innerHTML = '<div class="text-gray-400 italic text-center py-3 text-xs">Belum ada catatan aktivitas log tercatat.</div>';
                }
            })
            .catch(err => {
                console.error(err);
                identitasBox.innerHTML = '<div class="col-span-full text-center py-2 text-red-400 text-xs italic">Gagal mengambil data identitas unit.</div>';
                spekBox.innerHTML      = '<div class="col-span-full text-center py-2 text-red-400 text-xs italic">Gagal mengambil spesifikasi.</div>';
                timelineBox.innerHTML  = '<div class="text-center py-3 text-red-400 italic text-xs">Gagal mengambil catatan log tindakan.</div>';
            });
    }

    function bukaModalVerif(row) {
        const form = document.getElementById('form-verifikasi-servis');
        form.dataset.confirmed = '0';
        form.action = `/servis/verifikasi/${row.id}`;
        document.getElementById('verif-no-aset').textContent = `${row.no_aset} (${row.hostname})`;
        document.getElementById('verif-teknisi').textContent = row.petugas;
        document.getElementById('verif-vonis').textContent   = (row.status_akhir_barang || 'berhasil_diperbaiki').toUpperCase().replace(/_/g, ' ');
        document.getElementById('verif-tindakan').textContent = row.tindakan_perbaikan;

        const boxRusakSebagian = document.getElementById('verif-box-rusak-sebagian');
        const textRusakSebagian = document.getElementById('verif-catatan-rusak-sebagian');
        if (boxRusakSebagian && textRusakSebagian) {
            if (row.status_akhir_barang === 'rusak_sebagian' && row.catatan_rusak_sebagian) {
                textRusakSebagian.textContent = row.catatan_rusak_sebagian;
                boxRusakSebagian.classList.remove('hidden');
            } else {
                boxRusakSebagian.classList.add('hidden');
            }
        }

        const boxFoto = document.getElementById('verif-box-foto');
        boxFoto.innerHTML = '';
        var fotoArr = Array.isArray(row.foto_pengerjaan) ? row.foto_pengerjaan : [];
        if (fotoArr.length) {
            fotoArr.forEach(url => {
                boxFoto.innerHTML += `<a href="/storage/${url}" target="_blank"><img src="/storage/${url}" class="w-16 h-16 object-cover rounded border border-gray-200 hover:opacity-80 transition"></a>`;
            });
        }
        bukaTutupModal('modal-verifikasi-servis', true);
    }

    function toggleCatatanRevisi(show) {
        const wrap = document.getElementById('wrap-catatan-revisi');
        const inp  = document.getElementById('input-catatan-revisi');
        if (wrap) wrap.classList.toggle('hidden', !show);
        if (!show && inp) {
            inp.value = '';
            hapusStatusMerah(inp);
        }
    }

    function showPhotoZoomDirect(url, text) {
        document.getElementById('qr-zoom-img').src = url;
        document.getElementById('qr-zoom-text').innerText = text;
        bukaTutupModal('qr-zoom-modal', true);
    }
    function hidePhotoZoom() { bukaTutupModal('qr-zoom-modal', false); }

    function showPhotoZoomElement(elem, caption) {
        var raw = elem.getAttribute('data-photos');
        if (!raw) return;
        try {
            var photos = JSON.parse(raw);
            document.getElementById('viewer-foto-img').src = photos[0] || '';
            document.getElementById('viewer-foto-caption').innerText = caption;
            bukaTutupModal('modal-viewer-foto', true);
        } catch(e) { console.error(e); }
    }
    function closeModalFoto() { bukaTutupModal('modal-viewer-foto', false); }

    document.addEventListener('click', function(e) {
        ['modal-assign-servis','modal-submit-hasil','modal-verifikasi-servis','modal-input-mandiri','histori-modal','qr-zoom-modal','modal-viewer-foto','mandiri-modal-reminder-woli','mandiri-modal-konfirmasi-data'].forEach(function(id) {
            var el = document.getElementById(id); if (el && e.target === el) bukaTutupModal(id, false);
        });
    });
    window.addEventListener('keydown', function(e) {
        if (e.key !== 'Escape') return;
        if (typeof tutupServisDialogCustom === 'function') tutupServisDialogCustom();
        ['modal-assign-servis','modal-submit-hasil','modal-verifikasi-servis','modal-input-mandiri','histori-modal','qr-zoom-modal','modal-viewer-foto','mandiri-modal-reminder-woli','mandiri-modal-konfirmasi-data'].forEach(function(id) {
            bukaTutupModal(id, false);
        });
    });

    window.addEventListener('DOMContentLoaded', function () {
        lakukanLiveSearch();
    });
    </script>
@endsection