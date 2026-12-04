@extends('layouts.app')

@section('title', 'Distribusi Barang')

@push('styles')
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.11/css/jquery.dataTables.min.css">
    <link rel="stylesheet" href="https://cdn.datatables.net/buttons/2.4.2/css/buttons.dataTables.min.css">
    <link rel="stylesheet" href="https://cdn.datatables.net/responsive/2.5.0/css/responsive.dataTables.min.css">
    <style>
        .dataTables_wrapper { width: 100% !important; max-width: 100% !important; clear: both !important; }
        .dataTables_processing { display: none !important; }

        #distribution-table th, #distribution-table td {
            vertical-align: middle !important;
            text-align: center !important;
            word-wrap: break-word !important;
            white-space: normal !important;
        }
        #distribution-table td.col-instruksi { text-align: justify !important; }

        /* Force left alignment khusus kolom identitas, penerima, dan riwayat proses */
        #distribution-table th.col-left,
        #distribution-table td.col-left,
        #distribution-table td.col-pemegang,
        #distribution-table td:nth-child(3),
        #distribution-table td:nth-child(4) {
            text-align: left !important;
        }
        #distribution-table td:nth-child(3) *,
        #distribution-table td:nth-child(4) * {
            text-align: left !important;
        }

        .qr-zoom-modal-nav { display: flex; justify-content: space-between; width: 100%; margin-top: 2px; }

        @media (max-width: 767px) {
            #desktop-table-wrapper { display: none !important; }
            #wrapper-mobile-cards-distribusi.grid { display: grid !important; }
        }
        @media (min-width: 768px) { #wrapper-mobile-cards-distribusi { display: none !important; } }

        .mobile-actions-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 6px; }
        .mobile-actions-grid > * { width: 100% !important; }
        .mobile-actions-grid .full-span { grid-column: 1 / -1; }

        #app-sidebar-overlay { position: fixed; inset: 0; background: rgba(0,0,0,.5); z-index: 999; display: none; }
        #app-sidebar-overlay.active { display: block; }

        @media (max-width: 767px) {
            #sidebar, .sidebar, .nav-sidebar, #side-menu {
                position: fixed !important; top: 0; left: 0; bottom: 0;
                z-index: 1000; transform: translateX(-100%); transition: transform .25s ease;
            }
            #sidebar.sidebar-open, .sidebar.sidebar-open,
            .nav-sidebar.sidebar-open, #side-menu.sidebar-open { transform: translateX(0); }
        }

        .mobile-hamburger-btn { display: inline-flex; }
        @media (min-width: 768px) { .mobile-hamburger-btn { display: none; } }

        /* Gaya Pagination seragam dengan index */
        .pg-btn {
            display: inline-flex; align-items: center; justify-content: center;
            min-width: 30px; height: 28px; padding: 0 8px;
            border-radius: 4px; font-size: 11px; font-weight: 600; cursor: pointer;
            border: 1px solid #d1d5db; background: #fff; color: #4b5563;
        }
        .pg-btn:hover:not(:disabled) { background: #f3f4f6; }
        .pg-btn.active { background: #1ab394; border-color: #1ab394; color: #fff; }
        .pg-btn:disabled { opacity: .4; cursor: not-allowed; pointer-events: none; }
        .pg-ellipsis { display: inline-flex; align-items: center; padding: 0 4px; color: #9ca3af; font-size: 12px; }
        #table-loading-overlay {
            position: absolute; inset: 0; background: rgba(255, 255, 255, .75);
            z-index: 10; display: none; align-items: center; justify-content: center;
        }
        #table-loading-overlay.active { display: flex; }
        #desktop-table-wrapper { position: relative; }

        /* Checkbox Seleksi Export */
        .row-check, #check-all { width: 15px; height: 15px; cursor: pointer; accent-color: #1ab394; }
        #distribution-table tbody tr:has(.row-check:checked) { background-color: #ecfdf5 !important; }

        /* Responsif Kolom */
        #distribution-table { width: 100% !important; margin: 0 !important; table-layout: auto; }
        #distribution-table th:nth-child(1), #distribution-table td:nth-child(1) { width: 34px; }
        #distribution-table td.col-proses { min-width: 170px; }
        @media (max-width: 1279px) {
            #distribution-table th:nth-child(6), #distribution-table td:nth-child(6),
            #distribution-table th:nth-child(7), #distribution-table td:nth-child(7) { display: none; }
        }
        @media (max-width: 1023px) {
            #distribution-table th:nth-child(5), #distribution-table td:nth-child(5) { display: none; }
        }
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
@php
    $canManage = in_array(strtolower(Auth::user()?->role ?? ''), ['officer', 'supervisor', 'admin'], true);
@endphp

    {{-- OVERLAY SIDEBAR MOBILE --}}
    <div id="app-sidebar-overlay" onclick="closeMobileSidebar()"></div>

    <div class="w-full h-screen overflow-y-auto flex flex-col bg-[#f3f3f4] m-0 p-0" id="main-view-wrapper">

        {{-- TOAST ALERTS (SERAGAM DENGAN INDEX) --}}
        @if(session('toast_success'))
            <div class="mx-6 mt-4 p-3 bg-[#1ab394] text-white rounded shadow-sm text-xs font-bold flex items-center justify-between animate-fadeIn">
                <div class="flex items-center gap-2"><i class="fa fa-check-circle text-base"></i><span>{{ session('toast_success') }}</span></div>
                <button type="button" onclick="this.parentElement.remove()" class="bg-transparent border-0 text-white font-bold cursor-pointer text-base">&times;</button>
            </div>
        @endif
        @if(session('toast_warning'))
            <div class="mx-6 mt-4 p-3 bg-[#f8ac59] text-white rounded shadow-sm text-xs font-bold flex items-center justify-between animate-fadeIn">
                <div class="flex items-center gap-2"><i class="fa fa-exclamation-triangle text-base"></i><span>{{ session('toast_warning') }}</span></div>
                <button type="button" onclick="this.parentElement.remove()" class="bg-transparent border-0 text-white font-bold cursor-pointer text-base">&times;</button>
            </div>
        @endif
        @if(session('toast_error'))
            <div class="mx-6 mt-4 p-3 bg-[#ed5565] text-white rounded shadow-sm text-xs font-bold flex items-center justify-between animate-fadeIn">
                <div class="flex items-center gap-2"><i class="fa fa-times-circle text-base"></i><span>{{ session('toast_error') }}</span></div>
                <button type="button" onclick="this.parentElement.remove()" class="bg-transparent border-0 text-white font-bold cursor-pointer text-base">&times;</button>
            </div>
        @endif
        {{-- Render $errors->first() jika validasi form gagal tanpa session toast --}}
        @if($errors->any() && !session('toast_error'))
            <div class="mx-6 mt-4 p-3 bg-[#ed5565] text-white rounded shadow-sm text-xs font-bold flex items-center justify-between animate-fadeIn">
                <div class="flex items-center gap-2"><i class="fa fa-exclamation-circle text-base"></i><span>{{ $errors->first() }}</span></div>
                <button type="button" onclick="this.parentElement.remove()" class="bg-transparent border-0 text-white font-bold cursor-pointer text-base">&times;</button>
            </div>
        @endif

        {{-- PAGE HEADER (STRUKTUR SAMA DENGAN INDEX) --}}
        <div class="bg-white border-b border-[#e7eaec] px-4 sm:px-6 py-5 flex flex-col sm:flex-row justify-between items-start sm:items-center gap-3 flex-shrink-0 shadow-sm">
            <div class="flex items-center gap-3">
                <button onclick="toggleMobileSidebar()" type="button" class="md:hidden inline-flex items-center justify-center w-9 h-9 rounded bg-gray-100 border border-gray-200 text-gray-600 cursor-pointer">
                    <i class="fa fa-bars"></i>
                </button>
                <div>
                    <h2 class="text-xl font-light text-gray-700 mb-1">
                        <i class="fa fa-truck text-[#1ab394] mr-1"></i> Distribusi Barang &amp; Serah Terima Divisi
                    </h2>
                    <div class="text-xs text-gray-400">
                        <span class="font-bold">Halo, {{ Auth::user()->nama ?? Auth::user()->name }}!</span>
                        Pencatatan penyerahan barang unit ready ke user operasional dan penempatan departemen kantor.
                    </div>
                </div>
            </div>
            @if($canManage)
                <button type="button" onclick="bukaModalTugasDistribusi()"
                    class="bg-[#1ab394] text-white px-4 py-2 rounded text-xs font-semibold hover:bg-[#18a689] transition shadow-sm border-0 cursor-pointer flex items-center gap-1.5">
                    <i class="fa fa-plus"></i> Input Distribusi Unit Baru
                </button>
            @endif
        </div>

        {{-- WORKFLOW VIEW --}}
        <div id="front-page-workflow">

            {{-- FILTER PANEL (STRUKTUR SAMA DENGAN INDEX) --}}
            <div class="px-4 sm:px-6 pt-6 flex-shrink-0">
                <div class="bg-white border border-[#e7eaec] rounded shadow-sm p-4">
                    <form id="filter-form" onsubmit="event.preventDefault();"
                        class="m-0 grid grid-cols-1 sm:grid-cols-2 md:grid-cols-4 gap-3 items-end">

                        <div>
                            <label class="block text-[10px] font-bold text-gray-500 uppercase mb-1">Cari Identitas / Penerima</label>
                            <input type="text" id="custom-live-search" name="search"
                                onkeyup="triggerSearch()"
                                placeholder="No Accounting, SAP, Garansi, Penerima, eDoc..."
                                class="w-full border border-gray-300 rounded px-3 py-1.5 text-xs focus:outline-none focus:border-[#1ab394] font-medium">
                        </div>

                        <div>
                            <label class="block text-[10px] font-bold text-gray-500 uppercase mb-1">Kategori Alat</label>
                            <select id="filter-jenis" name="filter_jenis" onchange="triggerSearch()"
                                class="w-full bg-white border border-gray-300 rounded px-2.5 py-1.5 text-xs focus:outline-none text-gray-600 cursor-pointer font-semibold">
                                <option value="">-- Semua Kategori --</option>
                                @foreach($saranJenis as $cat)
                                    <option value="{{ $cat }}">{{ $cat }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label class="block text-[10px] font-bold text-gray-500 uppercase mb-1">Status Alur</label>
                            <select id="filter-status" name="filter_status" onchange="triggerSearch()"
                                class="w-full bg-white border border-gray-300 rounded px-2.5 py-1.5 text-xs focus:outline-none text-gray-600 cursor-pointer font-semibold">
                                <option value="">-- Semua Status --</option>
                                <option value="selesai_acc">SELESAI ACC</option>
                            </select>
                        </div>

                        <div class="flex gap-2">
                            <button type="button" onclick="triggerSearch();"
                                class="flex-1 bg-[#1ab394] text-white px-3 py-1.5 rounded text-xs font-semibold hover:bg-[#18a689] border-0 cursor-pointer shadow-sm transition flex items-center justify-center gap-1">
                                <i class="fa fa-filter mr-1"></i> Terapkan
                            </button>
                            <button type="button" onclick="resetFilter();"
                                class="flex-1 bg-gray-500 text-white px-3 py-1.5 rounded text-xs font-semibold hover:bg-gray-600 border-0 cursor-pointer shadow-sm transition flex items-center justify-center gap-1">
                                <i class="fa fa-refresh mr-1"></i> Reset
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            {{-- TABEL DATA CONTAINER --}}
            <div class="p-4 sm:px-6 pb-6 flex-1 w-full">
                <div class="bg-white border border-[#e7eaec] rounded shadow-sm p-4 sm:p-6 mb-12 w-full overflow-hidden">

                    <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-3 mb-4 border-b border-gray-100 pb-3">
                        <h3 class="text-sm font-bold text-gray-700 uppercase tracking-wide flex items-center gap-2 m-0">
                            <i class="fa fa-tasks text-[#1ab394]"></i> Alur Kontrol &amp; Distribusi Barang
                        </h3>
                        <div class="flex flex-wrap items-center gap-2">
                            <span id="selected-info" class="text-[10px] font-semibold text-gray-500"></span>
                            <div id="dt-buttons-container" class="flex flex-wrap gap-1" style="display:none;"></div>
                        </div>
                    </div>

                    {{-- DESKTOP TABLE VIEW --}}
                    <div class="w-full overflow-x-auto block" id="desktop-table-wrapper">
                        <div id="table-loading-overlay">
                            <div class="flex flex-col items-center gap-2 text-gray-400">
                                <i class="fa fa-spinner fa-spin text-2xl text-[#1ab394]"></i>
                                <span class="text-xs font-semibold">Memuat data...</span>
                            </div>
                        </div>

                        <table id="distribution-table"
                            class="table table-striped table-bordered table-hover w-full text-xs align-middle">
                            <thead>
                                <tr class="bg-[#f5f5f6] border-b border-[#e7eaec] text-[#676a6c] font-bold uppercase tracking-wider text-[10px]">
                                    <th class="text-center align-middle no-export" style="width:35px;"><input type="checkbox" id="check-all" title="Pilih semua"></th>
                                    <th class="text-center align-middle no-export" style="width:105px;">Nomor IT (QR)</th>
                                    <th class="col-left align-middle" style="width:200px;">Identitas &amp; Dokumen</th>
                                    <th class="col-left align-middle" style="width:210px;">Penerima &amp; Penempatan</th>
                                    <th class="col-left align-middle col-instruksi" style="min-width:180px;">Instruksi / Memo</th>
                                    <th class="text-center align-middle" style="width:110px;">Kategori</th>
                                    <th class="text-center align-middle no-export" style="width:85px;">Foto</th>
                                    <th class="text-center align-middle" style="width:125px;">Status Alur</th>
                                    <th class="col-left align-middle col-proses" style="min-width:170px;">Riwayat Proses</th>
                                    <th class="text-center align-middle no-export" style="width:130px;">Aksi</th>
                                    <th style="display:none;">Spesifikasi Lengkap</th>
                                </tr>
                            </thead>
                            <tbody class="text-[#676a6c]"></tbody>
                        </table>
                    </div>

                    {{-- MOBILE CARD VIEW --}}
                    <div id="wrapper-mobile-cards-distribusi" class="hidden grid grid-cols-1 gap-4"></div>
                    <div id="mobile-empty-state"
                        class="p-6 text-center text-gray-400 bg-gray-50/50 font-light rounded-lg border border-dashed border-gray-200 hidden select-none">
                        <i class="fa fa-search text-2xl block mb-2 opacity-50"></i>
                        Tidak ada data distribusi yang cocok dengan kata kunci filter.
                    </div>

                    {{-- PAGINATION --}}
                    <div class="mt-5 flex flex-col sm:flex-row items-center justify-between gap-3 px-1 border-t border-gray-100 pt-4" id="pagination-wrapper">
                        <div class="flex items-center gap-3 text-xs text-gray-500">
                            <span id="pagination-info" class="font-medium">Memuat data...</span>
                            <select id="per-page-select" onchange="onPerPageChange(this.value)"
                                class="border border-gray-300 rounded px-2 py-1 text-xs bg-white font-semibold cursor-pointer focus:outline-none focus:border-[#1ab394]">
                                <option value="10">10 / hal</option>
                                <option value="25" selected>25 / hal</option>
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

@include('perpindahan.modals')
@endsection