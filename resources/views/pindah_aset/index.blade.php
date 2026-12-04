@extends('layouts.app')

@section('title', 'Manajemen Pemindahan & Pengembalian Aset ke Storage TS')

@push('styles')
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.11/css/jquery.dataTables.min.css">
    <link rel="stylesheet" href="https://cdn.datatables.net/buttons/2.4.2/css/buttons.dataTables.min.css">
    <link rel="stylesheet" href="https://cdn.datatables.net/responsive/2.5.0/css/responsive.dataTables.min.css">
    <style>
        .dataTables_wrapper { width: 100% !important; max-width: 100% !important; clear: both !important; }
        .dataTables_processing { display: none !important; }

        #pindah-aset-table th, #pindah-aset-table td {
            vertical-align: middle !important;
            text-align: center !important;
            word-wrap: break-word !important;
            white-space: normal !important;
        }

        #pindah-aset-table th.col-left,
        #pindah-aset-table td.col-left,
        #pindah-aset-table td:nth-child(3),
        #pindah-aset-table td:nth-child(4) {
            text-align: left !important;
        }
        #pindah-aset-table td:nth-child(3) *,
        #pindah-aset-table td:nth-child(4) *,
        #pindah-aset-table td.col-left * {
            text-align: left !important;
        }
        
        .tab-nav-btn {
            display: flex; align-items: center; gap: 6px; padding: 13px 20px; font-size: 10px; font-weight: 700;
            text-transform: uppercase; letter-spacing: .05em; border: none; border-bottom: 2px solid transparent;
            margin-bottom: -2px; background: none; cursor: pointer; color: #9ca3af; transition: color .15s, border-color .15s;
        }
        .tab-nav-btn.tab-active { color: #1ab394; border-bottom-color: #1ab394; background: #fff; }
        .tab-content-panel { display: none; }
        .tab-content-panel.tab-panel-active { display: block; }

        @media (max-width: 767px) {
            #desktop-table-wrapper { display: none !important; }
            #wrapper-mobile-cards.grid { display: grid !important; }
        }
        @media (min-width: 768px) { #wrapper-mobile-cards { display: none !important; } }
        .mobile-actions-grid { display: grid; grid-template-columns: 1fr; gap: 6px; }
        .mobile-actions-grid > * { width: 100% !important; }
        
        #app-sidebar-overlay { position: fixed; inset: 0; background: rgba(0,0,0,.5); z-index: 999; display: none; }
        #app-sidebar-overlay.active { display: block; }

        .custom-scroll::-webkit-scrollbar { width: 5px; height: 5px; }
        .custom-scroll::-webkit-scrollbar-track { background: #f8fafc; }
        .custom-scroll::-webkit-scrollbar-thumb { background-color: #cbd5e1; border-radius: 4px; }
        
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

        .row-check, #check-all { width: 15px; height: 15px; cursor: pointer; accent-color: #1ab394; }
        #pindah-aset-table tbody tr:has(.row-check:checked) { background-color: #ecfdf5 !important; }

        #pindah-aset-table { width: 100% !important; margin: 0 !important; table-layout: auto; }
        #pindah-aset-table th:nth-child(1), #pindah-aset-table td:nth-child(1) { width: 34px; }
        #pindah-aset-table td.col-proses { min-width: 170px; }
        @media (max-width: 1279px) {
            #pindah-aset-table th:nth-child(5), #pindah-aset-table td:nth-child(5) { display: none; }
        }
        @media (max-width: 1023px) {
            #pindah-aset-table th:nth-child(6), #pindah-aset-table td:nth-child(6) { display: none; }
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
    $roleNow    = strtolower(Auth::user()->role ?? '');
    $isSpvAdmin = in_array($roleNow, ['supervisor', 'admin'], true);
    $isOpsRole  = in_array($roleNow, ['officer', 'supervisor', 'admin'], true);
    $pendingMap = $pendingRollbackMap ?? collect();
    $sebelumMap = $statusSebelumMap ?? [];
@endphp

<div id="app-sidebar-overlay" onclick="closeMobileSidebar()"></div>

<div class="w-full h-screen overflow-y-auto flex flex-col bg-[#f3f3f4] m-0 p-0" id="main-view-wrapper">

    {{-- TOAST ALERTS --}}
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

    {{-- PAGE HEADER --}}
    <div class="bg-white border-b border-[#e7eaec] px-4 sm:px-6 py-5 flex flex-col sm:flex-row justify-between items-start sm:items-center gap-3 flex-shrink-0 shadow-sm">
        <div class="flex items-center gap-3">
            <button onclick="toggleMobileSidebar()" type="button" class="md:hidden inline-flex items-center justify-center w-9 h-9 rounded bg-gray-100 border border-gray-200 text-gray-600 cursor-pointer">
                <i class="fa fa-bars"></i>
            </button>
            <div>
                <h2 class="text-xl font-light text-gray-700 mb-1">
                    <i class="fa fa-exchange text-[#1ab394] mr-1"></i> Manajemen Pemindahan &amp; Pengembalian Aset ke Storage TS
                </h2>
                <div class="text-xs text-gray-400">
                    <span class="font-bold">Halo, {{ Auth::user()->nama ?? Auth::user()->name }}!</span>
                    Pencatatan pengembalian (Factory) / pemindahan (Graha) unit ke Storage TS serta penentuan kesiapan distribusi: Aktif, Liquidated, atau Terjual.
                </div>
            </div>
        </div>
        @if($isSpvAdmin)
            <div>
                <button type="button" onclick="window.bukaModalPilihAset(true)"
                    class="bg-[#1ab394] text-white px-4 py-2 rounded text-xs font-semibold hover:bg-[#18a689] transition shadow-sm border-0 cursor-pointer flex items-center gap-1.5">
                    <i class="fa fa-plus"></i>
                    <span>Catat Pemindahan / Pengembalian</span>
                </button>
            </div>
        @endif
    </div>

    {{-- BANNER PENDING ROLLBACK (SAMA SEPERTI MASTER INVENTORY ASET) --}}
    @if(!empty($totalPendingRollback) && $totalPendingRollback > 0)
        <div class="mx-4 sm:mx-6 mt-4 p-3 bg-amber-50 border border-amber-300 rounded-lg flex flex-col sm:flex-row items-start sm:items-center justify-between gap-2 text-xs">
            <div class="flex items-center gap-2 text-amber-900 font-medium">
                <i class="fa fa-clock-o text-amber-600 text-base"></i>
                <span>Terdapat <strong>{{ $totalPendingRollback }}</strong> permohonan pembatalan disposisi (rollback) aset yang menunggu konfirmasi Admin/Supervisor.</span>
            </div>
            <a href="{{ route('pindah_aset.index', ['filter_storage' => 'pending_rollback']) }}"
               class="bg-amber-600 hover:bg-amber-700 text-white px-3 py-1.5 rounded font-bold transition text-[11px] no-underline flex items-center gap-1 shrink-0">
                <i class="fa fa-eye"></i> Tinjau Permohonan
            </a>
        </div>
    @endif

    {{-- STAT CARDS RINGKASAN STORAGE & KESIAPAN DISTRIBUSI --}}
    <div class="px-4 sm:px-6 pt-5 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3.5 flex-shrink-0">
        <div class="bg-white border border-[#e7eaec] rounded p-3.5 flex items-center gap-3 shadow-xs relative overflow-hidden">
            <div class="absolute inset-y-0 left-0 w-1 bg-[#f8ac59]"></div>
            <div class="w-10 h-10 rounded-full bg-amber-50 text-amber-600 flex items-center justify-center text-sm shrink-0 ml-1">
                <i class="fa fa-archive"></i>
            </div>
            <div class="min-w-0">
                <div class="text-[10px] font-bold text-gray-400 uppercase tracking-wider">Di Storage TS (Ditahan)</div>
                <div class="text-xl font-bold text-amber-600 font-mono leading-tight">{{ number_format($statsStorage['ditahan'] ?? 0) }}</div>
                <div class="text-[10px] text-gray-400 truncate">Menunggu tindak lanjut</div>
            </div>
        </div>

        <div class="bg-white border border-[#e7eaec] rounded p-3.5 flex items-center gap-3 shadow-xs relative overflow-hidden">
            <div class="absolute inset-y-0 left-0 w-1 bg-[#1ab394]"></div>
            <div class="w-10 h-10 rounded-full bg-emerald-50 text-[#1ab394] flex items-center justify-center text-sm shrink-0 ml-1">
                <i class="fa fa-check-circle"></i>
            </div>
            <div class="min-w-0">
                <div class="text-[10px] font-bold text-gray-400 uppercase tracking-wider">Siap Distribusi (Aktif)</div>
                <div class="text-xl font-bold text-[#1ab394] font-mono leading-tight">{{ number_format($statsStorage['siap_distribusi'] ?? 0) }}</div>
                <div class="text-[10px] text-gray-400 truncate">Tersedia di menu Distribusi</div>
            </div>
        </div>

        <div class="bg-white border border-[#e7eaec] rounded p-3.5 flex items-center gap-3 shadow-xs relative overflow-hidden">
            <div class="absolute inset-y-0 left-0 w-1 bg-[#ed5565]"></div>
            <div class="w-10 h-10 rounded-full bg-rose-50 text-[#ed5565] flex items-center justify-center text-sm shrink-0 ml-1">
                <i class="fa fa-shopping-cart"></i>
            </div>
            <div class="min-w-0">
                <div class="text-[10px] font-bold text-gray-400 uppercase tracking-wider">Status Final: Terjual</div>
                <div class="text-xl font-bold text-[#ed5565] font-mono leading-tight">{{ number_format($statsStorage['dijual'] ?? 0) }}</div>
                <div class="text-[10px] text-gray-400 truncate">Tidak dapat didistribusikan</div>
            </div>
        </div>

        <div class="bg-white border border-[#e7eaec] rounded p-3.5 flex items-center gap-3 shadow-xs relative overflow-hidden">
            <div class="absolute inset-y-0 left-0 w-1 bg-slate-500"></div>
            <div class="w-10 h-10 rounded-full bg-slate-100 text-slate-600 flex items-center justify-center text-sm shrink-0 ml-1">
                <i class="fa fa-recycle"></i>
            </div>
            <div class="min-w-0">
                <div class="text-[10px] font-bold text-gray-400 uppercase tracking-wider">Status Final: Liquidated</div>
                <div class="text-xl font-bold text-slate-700 font-mono leading-tight">{{ number_format($statsStorage['liquidated'] ?? 0) }}</div>
                <div class="text-[10px] text-gray-400 truncate">Dilepas dari inventaris aktif</div>
            </div>
        </div>
    </div>

    {{-- FILTER PANEL --}}
    <div class="px-4 sm:px-6 pt-4 flex-shrink-0">
        <div class="bg-white border border-[#e7eaec] rounded shadow-sm p-4">
            <form id="filter-form" onsubmit="event.preventDefault();" class="m-0 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-3 items-end">
                <div class="lg:col-span-2">
                    <label class="block text-[10px] font-bold text-gray-500 uppercase mb-1">Cari Identitas / Alasan</label>
                    <input type="text" id="custom-live-search-pindah" placeholder="Ketik No. Accounting, SAP, QR, Alasan..."
                        class="w-full border border-gray-300 rounded px-3 py-1.5 text-xs focus:outline-none focus:border-[#1ab394] font-medium" autocomplete="off">
                </div>
                <div>
                    <label class="block text-[10px] font-bold text-gray-500 uppercase mb-1">Status Unit</label>
                    <select id="filter-disposisi-pindah" onchange="triggerSearchPindah()"
                        class="w-full bg-white border border-gray-300 rounded px-2.5 py-1.5 text-xs focus:outline-none text-gray-600 font-semibold cursor-pointer">
                        <option value="">-- Semua Status Unit --</option>
                        @foreach($daftarDisposisi as $key => $disp)
                            <option value="{{ $key }}">{{ $disp['label'] }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-[10px] font-bold text-gray-500 uppercase mb-1">Kesiapan Distribusi</label>
                    <select id="filter-kesiapan-pindah" onchange="triggerSearchPindah()"
                        class="w-full bg-white border border-gray-300 rounded px-2.5 py-1.5 text-xs focus:outline-none text-gray-600 font-semibold cursor-pointer">
                        <option value="">-- Semua Kesiapan --</option>
                        <option value="siap">Siap Distribusi (Aktif)</option>
                        <option value="belum_siap">Belum Siap / Non-Distribusi</option>
                    </select>
                </div>
                <div>
                    <label class="block text-[10px] font-bold text-gray-500 uppercase mb-1">Site / Jenis Proses</label>
                    <select id="filter-site-pindah" onchange="triggerSearchPindah()"
                        class="w-full bg-white border border-gray-300 rounded px-2.5 py-1.5 text-xs focus:outline-none text-gray-600 font-semibold cursor-pointer">
                        <option value="">-- Semua Site --</option>
                        <option value="factory">Factory (Pengembalian)</option>
                        <option value="graha">Graha (Pemindahan)</option>
                    </select>
                </div>
                <div class="flex gap-2">
                    <button type="button" onclick="triggerSearchPindah()"
                        class="flex-1 bg-[#1ab394] text-white px-3 py-1.5 rounded text-xs font-semibold hover:bg-[#18a689] border-0 cursor-pointer shadow-sm transition flex items-center justify-center gap-1">
                        <i class="fa fa-filter mr-1"></i> Terapkan
                    </button>
                    <button type="button" onclick="resetFilterPindah()"
                        class="flex-1 bg-gray-500 text-white px-3 py-1.5 rounded text-xs font-semibold hover:bg-gray-600 border-0 cursor-pointer shadow-sm transition flex items-center justify-center gap-1">
                        <i class="fa fa-refresh mr-1"></i> Reset
                    </button>
                </div>
                <input type="hidden" id="filter-status-tiket" value="">
            </form>
        </div>
    </div>

    {{-- TABS NAVIGASI --}}
    <div class="px-4 sm:px-6 pt-5 flex-shrink-0">
        <div class="flex border-b border-gray-200">
            <button type="button" id="btn-tab-pindah" onclick="switchTab('pindah')" class="tab-nav-btn tab-active">
                <i class="fa fa-truck"></i> 1. Pemindahan / Pengembalian
            </button>
            <button type="button" id="btn-tab-tindaklanjut" onclick="switchTab('tindaklanjut')" class="tab-nav-btn">
                <i class="fa fa-cubes"></i> 2. Tindak Lanjut &amp; Rollback Unit
                <span class="px-1.5 py-0.5 rounded-full text-[10px] bg-amber-100 text-amber-800 font-bold ml-1 font-mono">{{ $storageAssets->total() }}</span>
                @if(!empty($totalPendingRollback) && $totalPendingRollback > 0)
                    <span class="px-1.5 py-0.5 rounded-full text-[10px] bg-rose-100 text-rose-700 font-bold ml-0.5 font-mono">
                        {{ $totalPendingRollback }} Pending
                    </span>
                @endif
            </button>
        </div>
    </div>

    {{-- KONTEN UTAMA --}}
    <div class="p-4 sm:px-6 pb-6 flex-1 w-full">
        <div class="bg-white border border-[#e7eaec] rounded shadow-sm p-4 sm:p-6 mb-12 w-full overflow-hidden">

            {{-- TAB 1: LOG RIWAYAT PINDAH ASET --}}
            <div id="panel-pindah" class="tab-content-panel tab-panel-active space-y-4">
                <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-3 mb-4 border-b border-gray-100 pb-3">
                    <h3 class="text-sm font-bold text-gray-700 uppercase tracking-wide flex items-center gap-2 m-0">
                        <i class="fa fa-tasks text-[#1ab394]"></i> Riwayat Pemindahan &amp; Pengembalian ke Storage TS
                    </h3>
                    <div class="flex flex-wrap items-center gap-2">
                        <span id="selected-info" class="text-[10px] font-semibold text-gray-500"></span>
                        <div id="dt-buttons-container-pindah" class="flex flex-wrap gap-1" style="display:none;"></div>
                    </div>
                </div>

                {{-- DESKTOP TABLE VIEW --}}
                <div class="w-full overflow-x-auto block" id="desktop-table-wrapper">
                    <div id="table-loading-overlay">
                        <div class="flex flex-col items-center gap-2 text-gray-400">
                            <span class="text-xs font-semibold">Memuat data...</span>
                        </div>
                    </div>

                    <table id="pindah-aset-table" class="table table-striped table-bordered table-hover w-full text-xs align-middle">
                        <thead>
                            <tr class="bg-[#f5f5f6] border-b border-[#e7eaec] text-[#676a6c] font-bold uppercase tracking-wider text-[10px]">
                                <th class="text-center align-middle no-export" style="width:35px;"><input type="checkbox" id="check-all" title="Pilih semua"></th>
                                <th class="text-center align-middle no-export" style="width:105px;">Nomor IT (QR)</th>
                                <th class="col-left align-middle" style="width:210px;">Identitas &amp; Dokumen</th>
                                <th class="col-left align-middle" style="min-width:180px;">Proses &amp; Alasan</th>
                                <th class="text-center align-middle" style="width:110px;">Kondisi Fisik</th>
                                <th class="text-center align-middle no-export" style="width:85px;">Foto</th>
                                <th class="text-center align-middle" style="width:130px;">Status Unit</th>
                                <th class="text-center align-middle" style="width:145px;">Kesiapan Distribusi</th>
                                <th class="col-left align-middle col-proses" style="min-width:170px;">Riwayat Proses</th>
                                <th class="text-center align-middle no-export" style="width:145px;">Aksi</th>
                            </tr>
                        </thead>
                        <tbody id="wrapper-baris-tabel" class="text-[#676a6c]"></tbody>
                    </table>
                </div>

                <div id="wrapper-mobile-cards" class="hidden grid grid-cols-1 gap-4"></div>
                <div id="mobile-empty-state" class="p-6 text-center text-gray-400 bg-gray-50/50 font-light rounded-lg border border-dashed border-gray-200 hidden select-none">
                    <i class="fa fa-search text-2xl block mb-2 opacity-50"></i>
                    Tidak ada data pemindahan unit yang cocok.
                </div>

                <div class="mt-5 flex flex-col sm:flex-row items-center justify-between gap-3 px-1 border-t border-gray-100 pt-4" id="pagination-wrapper">
                    <div class="flex items-center gap-3 text-xs text-gray-500">
                        <span id="pagination-info" class="font-medium">Memuat total data...</span>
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

            {{-- TAB 2: STATUS, TINDAK LANJUT & ROLLBACK STORAGE TS --}}
            <div id="panel-tindaklanjut" class="tab-content-panel space-y-4">
                <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-3 mb-4 border-b border-gray-100 pb-3">
                    <div class="flex items-center gap-2">
                        <h3 class="text-sm font-bold text-gray-700 uppercase tracking-wide flex items-center gap-2 m-0">
                            <i class="fa fa-cogs text-[#1ab394]"></i> Status Unit, Tindak Lanjut &amp; Rollback Storage TS
                        </h3>
                        @if(request('filter_storage') === 'pending_rollback')
                            <a href="{{ route('pindah_aset.index') }}?storage_page=1" class="text-[10px] bg-gray-200 hover:bg-gray-300 text-gray-700 px-2 py-0.5 rounded font-bold no-underline">
                                &times; Hapus Filter Pending
                            </a>
                        @endif
                    </div>
                    <div class="flex flex-wrap items-center gap-2">
                        <select id="filter-tab2-status" onchange="filterTab2Storage()"
                            class="bg-white border border-gray-300 rounded px-2.5 py-1.5 text-xs text-gray-700 font-semibold focus:outline-none focus:border-[#1ab394] cursor-pointer">
                            <option value="">-- Semua Status Unit --</option>
                            @foreach($daftarDisposisi as $key => $disp)
                                <option value="{{ $key }}">{{ $disp['label'] }}</option>
                            @endforeach
                        </select>
                        <select id="filter-tab2-kesiapan" onchange="filterTab2Storage()"
                            class="bg-white border border-gray-300 rounded px-2.5 py-1.5 text-xs text-gray-700 font-semibold focus:outline-none focus:border-[#1ab394] cursor-pointer">
                            <option value="">-- Semua Kesiapan --</option>
                            <option value="siap">Siap Distribusi</option>
                            <option value="belum_siap">Belum Siap Distribusi</option>
                        </select>
                        <div class="relative w-56 flex-shrink-0">
                            <input type="text" id="search-storage-assets" oninput="filterTab2Storage()" placeholder="Cari No. Accounting / SAP..."
                                class="w-full bg-white border border-gray-300 rounded pl-8 pr-3 py-1.5 text-xs text-gray-700 focus:outline-none focus:border-[#1ab394]">
                            <i class="fa fa-search absolute left-2.5 top-2.5 text-gray-400 text-xs pointer-events-none"></i>
                        </div>
                    </div>
                </div>

                <div class="overflow-x-auto">
                    @if(isset($storageAssets) && $storageAssets->count() > 0)
                        <table id="table-tab2-storage" class="table table-striped table-bordered table-hover w-full text-xs align-middle">
                            <thead>
                                <tr class="bg-[#f5f5f6] border-b border-[#e7eaec] text-[#676a6c] font-bold uppercase tracking-wider text-[10px]">
                                    <th class="p-3 text-left" style="width: 240px;">IDENTITAS UNIT &amp; ADMINISTRASI</th>
                                    <th class="p-3 text-center" style="width: 120px;">KONDISI FISIK</th>
                                    <th class="p-3 text-center" style="width: 135px;">STATUS UNIT</th>
                                    <th class="p-3 text-center" style="width: 150px;">KESIAPAN DISTRIBUSI</th>
                                    <th class="p-3 text-center" style="width: 130px;">PERUBAHAN TERAKHIR</th>
                                    <th class="p-3 text-center" style="width: 175px;">TINDAKAN</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100 text-[#676a6c]">
                                @foreach($storageAssets as $st)
                                @php
                                    $brand = $st->attributes->where('attribute_name', 'brand')->first()?->attribute_value ?? '';
                                    $tipe  = $st->attributes->where('attribute_name', 'tipe')->first()?->attribute_value ?? 'Unit';
                                    $namaUnit = trim($brand . ' ' . $tipe);
                                    $dispKey = $st->disposisi ?? 'ditahan';
                                    $dispMeta = $daftarDisposisi[$dispKey] ?? ['label' => strtoupper($dispKey), 'color' => '#6b7280'];
                                    $isFinal = in_array($dispKey, ['dijual', 'liquidated']) || in_array(strtolower((string)$st->status), ['dijual', 'liquidated']);
                                    $isSiapDist = ($st->status === 'ready' && (bool) $st->is_siap_distribusi);
                                    $pendingInfo = $pendingMap->get($st->id);
                                    $statusAsalRb = $sebelumMap[$st->id] ?? 'READY';

                                    $rawK = $st->attributes->where('attribute_name', 'kondisi')->first()?->attribute_value ?? $st->status;
                                    $normK = in_array(strtolower($rawK), ['baru', 'baik', 'aman']) ? 'aman' : 'dengan_catatan';
                                    $badge = ($normK === 'aman')
                                        ? ['label' => 'Aman', 'class' => 'bg-emerald-50 text-emerald-700 border-emerald-200']
                                        : ['label' => 'Dengan Catatan', 'class' => 'bg-amber-50 text-amber-700 border-amber-200'];
                                @endphp
                                <tr class="hover:bg-gray-50 transition storage-row"
                                    data-search="{{ strtolower($st->no_aset . ' ' . $st->no_sap . ' ' . $namaUnit) }}"
                                    data-status="{{ strtolower($dispKey) }}"
                                    data-kesiapan="{{ $isSiapDist ? 'siap' : 'belum_siap' }}">
                                    <td class="p-2.5 text-left align-middle font-mono text-[10px]">
                                        <div class="space-y-1 text-left">
                                            <div>No. Accounting: <span class="font-bold text-gray-700 text-xs">#{{ $st->no_aset ?? '—' }}</span></div>
                                            <div>Nomor SAP: <span class="font-bold text-gray-700">{{ $st->no_sap ?? '—' }}</span></div>
                                            <div class="text-[#1ab394] font-semibold font-sans text-[11px]">{{ $namaUnit ?: 'Hardware Unit' }}</div>
                                            <div class="text-gray-400">Nomor IT: {{ $st->rfid_code ?? '—' }}</div>
                                        </div>
                                    </td>
                                    <td class="p-2.5 text-center align-middle">
                                        <span class="text-[9px] font-bold px-2 py-0.5 rounded border uppercase {{ $badge['class'] }}">
                                            {{ $badge['label'] }}
                                        </span>
                                    </td>
                                    <td class="p-2.5 text-center align-middle">
                                        <span class="text-white px-2 py-0.5 rounded-sm text-[9px] font-bold uppercase tracking-wide whitespace-nowrap inline-block shadow-3xs" style="background-color: {{ $dispMeta['color'] }}">
                                            {{ $dispMeta['label'] }}
                                        </span>
                                    </td>
                                    <td class="p-2.5 text-center align-middle">
                                        @if($isSiapDist)
                                            <span class="inline-flex items-center gap-1 text-[9px] font-bold px-2 py-0.5 rounded border bg-emerald-50 text-emerald-700 border-emerald-300">
                                                <i class="fa fa-check-circle"></i> Siap Distribusi
                                            </span>
                                        @else
                                            <span class="inline-flex items-center gap-1 text-[9px] font-bold px-2 py-0.5 rounded border bg-amber-50 text-amber-800 border-amber-300">
                                                <i class="fa fa-clock-o"></i> Belum Siap Distribusi
                                            </span>
                                        @endif
                                    </td>
                                    <td class="p-2.5 text-center align-middle text-gray-500 font-mono text-[10px]">
                                        {{ $st->updated_at ? $st->updated_at->format('d M Y H:i') : '—' }}
                                    </td>
                                    <td class="p-2.5 text-center align-middle">
                                        <div class="flex flex-col gap-1.5 justify-center items-center">
                                            @if($isOpsRole)
                                                @if(!$isFinal)
                                                    @if($isSpvAdmin)
                                                        <button type="button" onclick="window.bukaModalTindakLanjut({{ $st->id }}, '{{ $st->no_aset }}', '{{ $dispKey }}')"
                                                            class="w-full text-center bg-[#1ab394] text-white px-2.5 py-1 rounded text-[9px] font-bold shadow-sm hover:bg-[#18a689] transition border-0 cursor-pointer flex items-center justify-center gap-1">
                                                            <i class="fa fa-pencil-square-o"></i> Tindak Lanjut
                                                        </button>
                                                    @else
                                                        <span class="text-gray-400 text-[9px] italic">Menunggu Supervisor</span>
                                                    @endif
                                                @else
                                                    @if($pendingInfo)
                                                        <div class="w-full bg-amber-50 border border-amber-300 p-2 rounded text-left text-[9.5px] text-amber-900 space-y-1">
                                                            <div class="font-bold text-amber-800"><i class="fa fa-clock-o"></i> Pending Rollback</div>
                                                            <div>Oleh: <b>{{ $pendingInfo->nama_pemohon ?? 'Officer' }}</b></div>
                                                            <div>Tujuan: <b class="font-mono text-emerald-800">{{ strtoupper($pendingInfo->target_status ?? 'READY') }}</b></div>
                                                            <div class="italic text-gray-600">"{{ $pendingInfo->alasan }}"</div>
                                                            @if($isSpvAdmin)
                                                                <div class="grid grid-cols-2 gap-1 pt-1">
                                                                    <button type="button" onclick="window.bukaModalApproveRollback({{ $st->id }}, '{{ $st->no_aset }}', 'setuju')"
                                                                        class="bg-emerald-600 hover:bg-emerald-700 text-white font-bold py-1 rounded text-[9px] border-0 cursor-pointer">
                                                                        <i class="fa fa-check"></i> ACC
                                                                    </button>
                                                                    <button type="button" onclick="window.bukaModalApproveRollback({{ $st->id }}, '{{ $st->no_aset }}', 'tolak')"
                                                                        class="bg-red-600 hover:bg-red-700 text-white font-bold py-1 rounded text-[9px] border-0 cursor-pointer">
                                                                        <i class="fa fa-times"></i> Tolak
                                                                    </button>
                                                                </div>
                                                            @endif
                                                        </div>
                                                    @else
                                                        <button type="button" onclick="window.bukaModalBatalFinal({{ $st->id }}, '{{ $st->no_aset }}', '{{ $dispKey }}', '{{ $statusAsalRb }}')"
                                                            class="w-full bg-[#1ab394] text-white border-0 px-2 py-1.5 rounded text-[9px] hover:bg-[#18a689] cursor-pointer font-bold transition shadow-sm flex items-center justify-center gap-1">
                                                            <i class="fa {{ $isSpvAdmin ? 'fa-undo' : 'fa-paper-plane' }}"></i>
                                                            {{ $isSpvAdmin ? 'Rollback ke ' . $statusAsalRb : 'Ajukan Rollback ke ' . $statusAsalRb }}
                                                        </button>
                                                    @endif
                                                @endif
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>

                        @if($storageAssets->hasPages() || $storageAssets->total() > 10)
                        <div class="mt-4 flex flex-col sm:flex-row items-center justify-between gap-3 px-1 border-t border-gray-100 pt-4">
                            <div class="flex items-center gap-3 text-xs text-gray-500 font-medium">
                                <span>Menampilkan {{ $storageAssets->firstItem() ?? 0 }}–{{ $storageAssets->lastItem() ?? 0 }} dari {{ $storageAssets->total() }} unit</span>
                                <select id="storage-per-page-select" onchange="onStoragePerPageChange(this.value)"
                                    class="border border-gray-300 rounded px-2 py-1 text-xs bg-white font-semibold cursor-pointer focus:outline-none focus:border-[#1ab394]">
                                    <option value="10" {{ $storageAssets->perPage() == 10 ? 'selected' : '' }}>10 / hal</option>
                                    <option value="15" {{ $storageAssets->perPage() == 15 ? 'selected' : '' }}>15 / hal</option>
                                    <option value="25" {{ $storageAssets->perPage() == 25 ? 'selected' : '' }}>25 / hal</option>
                                    <option value="50" {{ $storageAssets->perPage() == 50 ? 'selected' : '' }}>50 / hal</option>
                                    <option value="100" {{ $storageAssets->perPage() == 100 ? 'selected' : '' }}>100 / hal</option>
                                </select>
                            </div>
                            <div class="flex flex-wrap items-center gap-1">
                                @php
                                    $cp = $storageAssets->currentPage();
                                    $lp = $storageAssets->lastPage();
                                    $pages = [];
                                    if ($lp <= 7) {
                                        $pages = range(1, $lp);
                                    } else {
                                        $pages[] = 1;
                                        if ($cp > 4) $pages[] = '...';
                                        $start = max(2, $cp - 2);
                                        $end   = min($lp - 1, $cp + 2);
                                        for ($i = $start; $i <= $end; $i++) $pages[] = $i;
                                        if ($cp < $lp - 3) $pages[] = '...';
                                        $pages[] = $lp;
                                    }
                                @endphp
                                <button class="pg-btn {{ $cp === 1 ? 'opacity-40' : '' }}" onclick="location.href='{{ $storageAssets->previousPageUrl() }}'" {{ $cp === 1 ? 'disabled' : '' }}>
                                    <i class="fa fa-chevron-left"></i>
                                </button>
                                @foreach($pages as $p)
                                    @if($p === '...')
                                        <span class="pg-ellipsis">…</span>
                                    @else
                                        <button class="pg-btn {{ $p === $cp ? 'active' : '' }}" onclick="location.href='{{ $storageAssets->url($p) }}'">{{ $p }}</button>
                                    @endif
                                @endforeach
                                <button class="pg-btn {{ $cp === $lp ? 'opacity-40' : '' }}" onclick="location.href='{{ $storageAssets->nextPageUrl() }}'" {{ $cp === $lp ? 'disabled' : '' }}>
                                    <i class="fa fa-chevron-right"></i>
                                </button>
                            </div>
                        </div>
                        @endif
                    @else
                        <div class="flex flex-col items-center justify-center py-16 text-gray-400">
                            <i class="fa fa-inbox text-3xl text-gray-300 mb-2"></i>
                            <div class="text-xs font-semibold text-gray-500">Tidak ada unit di Storage TS yang menunggu tindak lanjut</div>
                        </div>
                    @endif
                </div>
            </div>

        </div>
    </div>
</div>

<meta name="csrf-token" content="{{ csrf_token() }}">

@include('pindah_aset.modals')

<script>
function escHtml(str) {
    if (str === null || str === undefined) return '';
    return String(str).replace(/[&<>"']/g, function(c) {
        return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
    });
}
window.escapeHtml = escHtml;

var pindahTable = null;
var timerDebouncePindah = null;

var _pgPindah = {
    page: 1,
    lastPage: 1,
    perPage: 25,
    total: 0,
    from: 0,
    to: 0
};

function showLoadingOverlay(show) {
    var el = document.getElementById('table-loading-overlay');
    if (el) el.classList[show ? 'add' : 'remove']('active');
}

function getSidebarEl() { return document.querySelector('#sidebar,.sidebar,.nav-sidebar,#side-menu'); }
function openMobileSidebar()  { var s=getSidebarEl(); if(!s) return; s.classList.add('sidebar-open'); document.getElementById('app-sidebar-overlay').classList.add('active'); document.body.style.overflow='hidden'; }
function closeMobileSidebar() { var ov=document.getElementById('app-sidebar-overlay'); if(!ov || !ov.classList.contains('active')) return; var s=getSidebarEl(); if(s) s.classList.remove('sidebar-open'); document.getElementById('app-sidebar-overlay').classList.remove('active'); document.body.style.overflow=''; }
function toggleMobileSidebar(){ var s=getSidebarEl(); if(!s) return; s.classList.contains('sidebar-open') ? closeMobileSidebar() : openMobileSidebar(); }

(function () {
    var w = document.getElementById('main-view-wrapper');
    if (w) w.addEventListener('scroll', closeMobileSidebar, { passive: true });
    window.addEventListener('scroll', closeMobileSidebar, { passive: true });
    window.addEventListener('resize', function () { if (window.innerWidth >= 768) closeMobileSidebar(); });
})();

function exportRowsSelector(idx, data, node) {
    var $checked = $('#pindah-aset-table tbody input.row-check:checked');
    if ($checked.length === 0) return true;
    return $(node).find('input.row-check').is(':checked');
}

function exportBodyFormat(data) {
    if (typeof data !== 'string') return data;
    var s = data.replace(/<br\s*\/?>/gi, ' ').replace(/<\/(div|p|li)>/gi, ' | ').replace(/<[^>]*>/g, ' ');
    s = $('<textarea/>').html(s).text();
    return s.replace(/\s+/g, ' ').replace(/(\s*\|\s*){2,}/g, ' | ').replace(/\s*\|\s*$/, '').trim();
}

function updateSelectionUI() {
    var total = $('#pindah-aset-table tbody input.row-check').length;
    var n     = $('#pindah-aset-table tbody input.row-check:checked').length;
    var info  = document.getElementById('selected-info');
    if (info) {
        if (!total)      info.textContent = '';
        else if (n > 0)  info.innerHTML = '<i class="fa fa-check-square-o text-[#1ab394]"></i> ' + n + ' dipilih — export hanya data terpilih';
        else             info.textContent = 'Centang kotak paling atas (atau baris tertentu) untuk menampilkan tombol download';
    }
    var btnBox = document.getElementById('dt-buttons-container-pindah');
    if (btnBox) btnBox.style.display = n > 0 ? '' : 'none';
    var all = document.getElementById('check-all');
    if (all) {
        all.checked       = total > 0 && n === total;
        all.indeterminate = n > 0 && n < total;
    }
}

$(document).on('change', '#check-all', function () {
    $('#pindah-aset-table tbody input.row-check').prop('checked', this.checked);
    updateSelectionUI();
});
$(document).on('change', '#pindah-aset-table tbody input.row-check', updateSelectionUI);

function switchTab(id) {
    document.querySelectorAll('.tab-nav-btn').forEach(function(b) {
        b.classList.toggle('tab-active', b.id === 'btn-tab-' + id);
    });
    document.querySelectorAll('.tab-content-panel').forEach(function(p) {
        p.classList.toggle('tab-panel-active', p.id === 'panel-' + id);
    });
}
window.switchTab = switchTab;

function onStoragePerPageChange(val) {
    const url = new URL(window.location.href);
    url.searchParams.set('storage_per_page', val);
    url.searchParams.set('storage_page', '1');
    window.location.href = url.toString();
}
window.onStoragePerPageChange = onStoragePerPageChange;

function filterTab2Storage() {
    var q   = ($('#search-storage-assets').val() || '').toLowerCase().trim();
    var st  = ($('#filter-tab2-status').val() || '').toLowerCase().trim();
    var ksp = ($('#filter-tab2-kesiapan').val() || '').toLowerCase().trim();

    $('.storage-row').each(function() {
        var matchSearch   = !q   || String($(this).data('search') || '').indexOf(q) > -1;
        var matchStatus   = !st  || String($(this).data('status') || '') === st;
        var matchKesiapan = !ksp || String($(this).data('kesiapan') || '') === ksp;
        $(this).toggle(matchSearch && matchStatus && matchKesiapan);
    });
}
window.filterTab2Storage = filterTab2Storage;

function initDataTablesPindah() {
    const btnContainer = document.getElementById('dt-buttons-container-pindah');
    if (btnContainer) btnContainer.innerHTML = '';

    if ($.fn.DataTable.isDataTable('#pindah-aset-table')) {
        $('#pindah-aset-table').DataTable().destroy();
    }

    var exportOpts = { columns: [2, 3, 4, 6, 7, 8], rows: exportRowsSelector, format: { body: exportBodyFormat } };

    pindahTable = $('#pindah-aset-table').DataTable({
        paging: false,
        searching: false,
        info: false,
        responsive: false,
        autoWidth: false,
        dom: '<"html5buttons">lrtip',
        columns: [
            { title: '<input type="checkbox" id="check-all" title="Pilih semua">', className: 'no-export dt-center', orderable: false },
            { title: 'Nomor IT (QR)', className: 'no-export dt-center' },
            { title: 'Identitas & Dokumen', className: 'col-left' },
            { title: 'Proses & Alasan', className: 'col-left' },
            { title: 'Kondisi Fisik', className: 'dt-center' },
            { title: 'Foto', className: 'no-export dt-center' },
            { title: 'Status Unit', className: 'dt-center' },
            { title: 'Kesiapan Distribusi', className: 'dt-center' },
            { title: 'Riwayat Proses', className: 'col-left' },
            { title: 'Aksi', className: 'no-export dt-center' }
        ],
        language: {
            emptyTable: '<i class="fa fa-search mr-1"></i> Data pemindahan aset tidak ditemukan',
            zeroRecords: '<i class="fa fa-search mr-1"></i> Data pemindahan aset tidak ditemukan'
        },
        buttons: [
            { extend: 'copy', text: '<i class="fa fa-copy"></i>', className: 'bg-white border border-gray-300 text-gray-700 px-2 rounded hover:bg-gray-50', exportOptions: exportOpts },
            { extend: 'csv', text: 'CSV', className: 'bg-white border border-gray-300 text-gray-700 px-2 rounded hover:bg-gray-50', exportOptions: exportOpts },
            { extend: 'excel', text: 'Excel', className: 'bg-white border border-gray-300 text-gray-700 px-2 rounded hover:bg-gray-50', exportOptions: exportOpts },
            { extend: 'pdf', text: 'PDF', className: 'bg-white border border-gray-300 text-gray-700 px-2 rounded hover:bg-gray-50', orientation: 'landscape', exportOptions: exportOpts },
            { extend: 'print', text: 'Print', className: 'bg-white border border-gray-300 text-gray-700 px-2 rounded hover:bg-gray-50', exportOptions: exportOpts }
        ],
        ordering: false,
        destroy: true
    });

    if (pindahTable.buttons().length && $('#dt-buttons-container-pindah').length) {
        pindahTable.buttons().container().appendTo('#dt-buttons-container-pindah');
    }

    updateSelectionUI();
}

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

function updatePaginationPindahUI() {
    var info = document.getElementById('pagination-info');
    var btns = document.getElementById('pagination-buttons');
    if (!info || !btns) return;

    if (_pgPindah.total === 0) {
        info.textContent = 'Tidak ada data';
    } else {
        info.textContent = 'Menampilkan ' + _pgPindah.from + '–' + _pgPindah.to + ' dari ' + _pgPindah.total + ' data';
    }

    btns.innerHTML = '';
    if (_pgPindah.lastPage <= 1) return;

    var prev = document.createElement('button');
    prev.type = 'button';
    prev.innerHTML = '<i class="fa fa-chevron-left"></i>';
    prev.className = 'pg-btn';
    if (_pgPindah.page === 1) prev.disabled = true;
    prev.onclick = function () { goToPagePindah(_pgPindah.page - 1); };
    btns.appendChild(prev);

    buildPageRange(_pgPindah.page, _pgPindah.lastPage).forEach(function (p) {
        if (p === '...') {
            var el = document.createElement('span');
            el.className = 'pg-ellipsis';
            el.textContent = '…';
            btns.appendChild(el);
        } else {
            var btn = document.createElement('button');
            btn.type = 'button';
            btn.textContent = p;
            btn.className = 'pg-btn' + (p === _pgPindah.page ? ' active' : '');
            btn.onclick = (function (pg) { return function () { goToPagePindah(pg); }; })(p);
            btns.appendChild(btn);
        }
    });

    var next = document.createElement('button');
    next.type = 'button';
    next.innerHTML = '<i class="fa fa-chevron-right"></i>';
    next.className = 'pg-btn';
    if (_pgPindah.page === _pgPindah.lastPage) next.disabled = true;
    next.onclick = function () { goToPagePindah(_pgPindah.page + 1); };
    btns.appendChild(next);
}

window.goToPagePindah = function (page) {
    if (page < 1 || page > _pgPindah.lastPage) return;
    _pgPindah.page = page;
    muatDataPindahAset();
    document.getElementById('desktop-table-wrapper')?.scrollIntoView({ behavior: 'smooth', block: 'start' });
};

window.onPerPageChange = function (val) {
    _pgPindah.perPage = parseInt(val) || 25;
    _pgPindah.page = 1;
    muatDataPindahAset();
};

window.triggerSearchPindah = function () {
    _pgPindah.page = 1;
    muatDataPindahAset();
};

window.resetFilterPindah = function () {
    document.getElementById('custom-live-search-pindah').value = '';
    document.getElementById('filter-disposisi-pindah').value = '';
    document.getElementById('filter-kesiapan-pindah').value = '';
    document.getElementById('filter-status-tiket').value = '';
    document.getElementById('filter-site-pindah').value = '';
    _pgPindah.page = 1;
    muatDataPindahAset();
};

function muatDataPindahAset() {
    clearTimeout(timerDebouncePindah);

    const keyword      = document.getElementById('custom-live-search-pindah').value.trim();
    const disposisi    = document.getElementById('filter-disposisi-pindah').value;
    const kesiapan     = document.getElementById('filter-kesiapan-pindah').value;
    const statusTiket  = document.getElementById('filter-status-tiket').value;
    const siteFilter   = document.getElementById('filter-site-pindah').value;

    const containerTabel  = document.getElementById('wrapper-baris-tabel');
    const containerMobile = document.getElementById('wrapper-mobile-cards');

    showLoadingOverlay(true);

    timerDebouncePindah = setTimeout(function () {
        var params = new URLSearchParams();
        if (keyword)     params.append('search', keyword);
        if (disposisi)   params.append('disposisi', disposisi);
        if (kesiapan)    params.append('kesiapan', kesiapan);
        if (statusTiket) params.append('status_tiket', statusTiket);
        if (siteFilter)  params.append('site', siteFilter);
        
        params.append('page', _pgPindah.page);
        params.append('per_page', _pgPindah.perPage);
        params.append('start', (_pgPindah.page - 1) * _pgPindah.perPage);
        params.append('length', _pgPindah.perPage);

        fetch('{{ route("pindah_aset.datatable") }}?' + params.toString())
            .then(r => {
                if (!r.ok) throw new Error('HTTP error ' + r.status);
                return r.json();
            })
            .then(resp => {
                showLoadingOverlay(false);
                var data = resp.data || [];
                _pgPindah.total    = resp.recordsFiltered !== undefined ? resp.recordsFiltered : (resp.recordsTotal || data.length);
                _pgPindah.lastPage = Math.max(1, Math.ceil(_pgPindah.total / _pgPindah.perPage));
                _pgPindah.from     = _pgPindah.total > 0 ? ((_pgPindah.page - 1) * _pgPindah.perPage) + 1 : 0;
                _pgPindah.to       = Math.min(_pgPindah.page * _pgPindah.perPage, _pgPindah.total);

                if ($.fn.DataTable.isDataTable('#pindah-aset-table')) {
                    $('#pindah-aset-table').DataTable().destroy();
                }
                if (containerTabel)  containerTabel.innerHTML  = '';
                if (containerMobile) containerMobile.innerHTML = '';

                if (!data || data.length === 0) {
                    if (containerMobile) {
                        containerMobile.innerHTML = `
                            <div class="p-6 text-center text-gray-400 bg-gray-50/50 font-light rounded-lg border border-dashed border-gray-200 col-span-full">
                                Tidak ada data pemindahan unit yang cocok.
                            </div>`;
                    }
                    document.getElementById('mobile-empty-state')?.classList.remove('hidden');
                    updatePaginationPindahUI();
                    initDataTablesPindah();
                    return;
                }

                document.getElementById('mobile-empty-state')?.classList.add('hidden');

                var desktopHtml = '';
                var mobileHtml  = '';

                data.forEach(function (row) {
                    var rfid   = row.rfid_code || row.no_aset || '—';
                    var qrUrl  = 'https://api.qrserver.com/v1/create-qr-code/?size=250x250&data=' + encodeURIComponent(rfid);
                    var qrHtml = '<div class="flex flex-col items-center justify-center gap-1 mx-auto">'
                        + '<div class="inline-block p-1 bg-white border border-gray-200 rounded shadow-3xs cursor-zoom-in hover:border-blue-400" onclick="window.showPhotoZoom(\'' + qrUrl + '\', \'QR IT: ' + escapeHtml(rfid) + '\')">'
                        + '<img src="https://api.qrserver.com/v1/create-qr-code/?size=40x40&data=' + encodeURIComponent(rfid) + '" class="w-[40px] h-[40px] block mx-auto select-none" alt="QR">'
                        + '</div>'
                        + '<span class="bg-emerald-50 text-emerald-700 border border-emerald-200 font-mono text-[9px] font-bold px-1.5 py-0.5 rounded tracking-wide break-all max-w-[105px]">' + escapeHtml(rfid) + '</span>'
                        + '</div>';

                    var fotoHtml = '<span class="text-gray-300 font-light select-none italic text-[10px]">—</span>';
                    var fotoList = (row.foto_bukti_list && row.foto_bukti_list.length) ? row.foto_bukti_list : (row.foto_bukti ? [row.foto_bukti] : []);
                    if (fotoList.length) {
                        fotoHtml = '<div class="flex flex-col items-center justify-center mx-auto">'
                            + '<div class="w-10 h-9 rounded overflow-hidden border border-gray-200 shadow-sm cursor-zoom-in relative group transition hover:border-blue-400" onclick="window.showPhotoZoom(\'' + fotoList[0] + '\', \'Bukti Fisik Unit: ' + escapeHtml(row.no_aset) + '\')">'
                            + '<img src="' + fotoList[0] + '" class="w-full h-full object-cover select-none" alt="Foto">'
                            + (fotoList.length > 1 ? '<div class="absolute inset-0 bg-black/40 flex items-center justify-center text-white text-[8px] font-bold">+' + (fotoList.length - 1) + '</div>' : '')
                            + '</div></div>';
                    }

                    var siteKey   = (row.site || '').toLowerCase();
                    var prosesHtml = '<span class="inline-block text-[9px] font-bold px-1.5 py-0.5 rounded border mb-1 '
                        + (siteKey === 'factory' ? 'text-orange-700 bg-orange-50 border-orange-200' : 'text-blue-700 bg-blue-50 border-blue-200') + '">'
                        + escapeHtml((row.jenis_proses || 'Pemindahan').toUpperCase()) + (siteKey ? ' &middot; ' + escapeHtml(siteKey.toUpperCase()) : '')
                        + '</span>';

                    var isDibatalkan        = String(row.status_tiket || '').toLowerCase() === 'dibatalkan';
                    var statusValidStorage  = ['ready', 'rusak_berat', 'rusak_total', 'nonaktif'].includes(row.status_aset) || row.disposisi === 'ditahan';
                    var sudahDitindakLanjut = (row.disposisi && row.disposisi !== 'ditahan') || !statusValidStorage;

                    var isFinal = ['dijual', 'liquidated'].includes(String(row.disposisi || '').toLowerCase())
                               || ['dijual', 'liquidated'].includes(String(row.status_aset || '').toLowerCase());
                    var hasPendingRb = Boolean(row.has_pending_rollback);
                    var statusAsalRb = row.status_sebelum_rb || 'READY';

                    var actHtml = '<div class="flex flex-col gap-1 items-center justify-center w-full max-w-[140px] mx-auto">';
                    actHtml += '<button type="button" onclick="window.bukaModalHistoriPindah(' + row.id + ')" class="w-full bg-emerald-50/50 border border-emerald-200 text-emerald-700 px-1.5 py-1 rounded text-[9px] font-bold cursor-pointer hover:bg-emerald-100 transition shadow-3xs"><i class="fa fa-history"></i> Activity Log</button>';
                    
                    @if($isOpsRole)
                        var isSpvAdmin = {{ $isSpvAdmin ? 'true' : 'false' }};
                        if (!isDibatalkan) {
                            if (!sudahDitindakLanjut) {
                                if (isSpvAdmin) {
                                    actHtml += '<button type="button" onclick="window.bukaModalTindakLanjut(' + row.aset_id + ', \'' + escapeHtml(row.no_aset) + '\', \'' + row.disposisi + '\')" class="w-full text-center bg-[#1ab394] text-white px-1.5 py-1 rounded text-[9px] font-bold shadow-sm hover:bg-[#18a689] transition border-0 cursor-pointer"><i class="fa fa-cogs"></i> Tindak Lanjut</button>';
                                    actHtml += '<button type="button" onclick="window.bukaModalBatalTiket(' + row.id + ', \'' + escapeHtml(row.no_aset) + '\')" class="w-full bg-white text-[#ed5565] border border-[#ed5565] p-1 rounded text-[9px] hover:bg-[#ed5565] hover:text-white cursor-pointer font-bold transition shadow-sm"><i class="fa fa-undo"></i> Batal Tiket</button>';
                                }
                            } else if (isFinal) {
                                if (hasPendingRb) {
                                    if (isSpvAdmin) {
                                        actHtml += '<div class="grid grid-cols-2 gap-1 w-full">'
                                            + '<button type="button" onclick="window.bukaModalApproveRollback(' + row.aset_id + ', \'' + escapeHtml(row.no_aset) + '\', \'setuju\')" class="bg-emerald-600 text-white border-0 py-1 rounded text-[9px] hover:bg-emerald-700 cursor-pointer font-bold"><i class="fa fa-check"></i> ACC</button>'
                                            + '<button type="button" onclick="window.bukaModalApproveRollback(' + row.aset_id + ', \'' + escapeHtml(row.no_aset) + '\', \'tolak\')" class="bg-red-600 text-white border-0 py-1 rounded text-[9px] hover:bg-red-700 cursor-pointer font-bold"><i class="fa fa-times"></i> Tolak</button>'
                                            + '</div>';
                                    } else {
                                        actHtml += '<span class="text-amber-600 font-bold text-[9px] italic py-0.5"><i class="fa fa-clock-o mr-0.5"></i> Menunggu ACC</span>';
                                    }
                                } else {
                                    var labelRb = isSpvAdmin ? ('Rollback ke ' + statusAsalRb) : ('Ajukan Rollback ke ' + statusAsalRb);
                                    var iconRb  = isSpvAdmin ? 'fa-undo' : 'fa-paper-plane';
                                    actHtml += '<button type="button" onclick="window.bukaModalBatalFinal(' + row.aset_id + ', \'' + escapeHtml(row.no_aset) + '\', \'' + row.disposisi + '\', \'' + escapeHtml(statusAsalRb) + '\')" class="w-full bg-[#1ab394] text-white border-0 p-1 rounded text-[9px] hover:bg-[#18a689] cursor-pointer font-bold transition shadow-sm"><i class="fa ' + iconRb + '"></i> ' + escapeHtml(labelRb) + '</button>';
                                }
                            } else {
                                actHtml += '<span class="text-gray-400 font-bold text-[9px] italic py-0.5"><i class="fa fa-check mr-0.5 text-emerald-600"></i> Selesai Diproses</span>';
                            }
                        }
                    @endif
                    actHtml += '</div>';

                    var badgeKondisiClass = (row.kondisi_kode === 'aman') ? 'bg-emerald-50 text-emerald-700 border-emerald-200' : 'bg-amber-50 text-amber-700 border-amber-200';
                    var statusTiketColor  = isDibatalkan ? 'text-red-600' : 'text-emerald-700';

                    var statusUnitHtml = '<span class="text-white px-2 py-0.5 rounded-sm text-[9px] font-bold uppercase tracking-wide inline-block shadow-3xs" style="background-color:' + row.disposisi_color + '">'
                        + escapeHtml(row.disposisi_label)
                        + '</span>';

                    var kesiapanDistribusiHtml = '<span class="inline-flex items-center gap-1 text-[9px] font-bold px-2 py-0.5 rounded border ' + (row.kesiapan_badge_class || 'bg-gray-100 text-gray-600 border-gray-300') + '" title="' + escapeHtml(row.kesiapan_keterangan || '') + '">'
                        + '<i class="fa ' + escapeHtml(row.kesiapan_icon || 'fa-info-circle') + '"></i> ' + escapeHtml(row.kesiapan_label || '—')
                        + '</span>';

                    desktopHtml += '<tr class="gradeA border-b border-[#e7eaec] hover:bg-[#f9f9f9] transition">'
                        + '<td class="p-2.5 text-center align-middle"><input type="checkbox" class="row-check" value="' + row.id + '"></td>'
                        + '<td class="p-2.5 text-center align-middle">' + qrHtml + '</td>'
                        + '<td class="p-2.5 col-left align-middle font-mono text-[10px] text-gray-500" style="text-align: left !important;"><div class="space-y-1 text-left">'
                        +   '<div>No. Accounting: <span class="font-bold text-gray-700 text-xs">#' + escapeHtml(row.no_aset) + '</span></div>'
                        +   '<div>Nomor SAP: <span class="font-bold text-gray-700">' + escapeHtml(row.no_sap) + '</span></div>'
                        +   '<div class="text-[#1ab394] font-semibold font-sans text-[11px]">' + escapeHtml(row.nama_barang) + '</div>'
                        + '</div></td>'
                        + '<td class="p-2.5 col-left align-middle" style="text-align: left !important;">'
                        +   prosesHtml
                        +   '<div class="font-bold text-gray-700 text-xs text-justify leading-snug mt-1">"' + escapeHtml(row.alasan_pemindahan) + '"</div>'
                        + '</td>'
                        + '<td class="p-2.5 text-center align-middle">'
                        +   '<span class="text-[9px] font-bold px-2 py-0.5 rounded border uppercase ' + badgeKondisiClass + '">' + escapeHtml(row.kondisi_akhir) + '</span>'
                        + '</td>'
                        + '<td class="p-2.5 text-center align-middle">' + fotoHtml + '</td>'
                        + '<td class="p-2.5 text-center align-middle">' + statusUnitHtml + '</td>'
                        + '<td class="p-2.5 text-center align-middle">' + kesiapanDistribusiHtml + '</td>'
                        + '<td class="p-2.5 col-left align-middle col-proses" style="text-align:left !important;"><div class="space-y-1 text-[10px] leading-snug text-left">'
                        +   '<div><span class="text-gray-400">Pencatat:</span> <b class="text-gray-800">' + escapeHtml(row.pencatat) + '</b></div>'
                        +   '<div><span class="text-gray-400">Waktu Tarik:</span> <span class="font-mono text-gray-500 text-[9px]">' + escapeHtml(row.tanggal) + '</span></div>'
                        +   '<div><span class="text-gray-400">Status Tiket:</span> <b class="' + statusTiketColor + ' uppercase">' + escapeHtml(row.status_tiket) + '</b></div>'
                        + '</div></td>'
                        + '<td class="p-2.5 text-center align-middle">' + actHtml + '</td>'
                        + '</tr>';

                    mobileHtml += '<div class="bg-white border border-[#e7eaec] rounded-lg shadow-sm p-4 space-y-3">'
                        + '<div class="flex justify-between items-start border-b border-gray-100 pb-2">'
                        +   '<div><span class="text-[10px] font-bold text-gray-400 uppercase">Unit &amp; Kondisi</span>'
                        +   '<div class="font-bold text-gray-800 font-mono text-sm">#' + escapeHtml(row.no_aset) + '</div>'
                        +   '<div class="text-[11px] text-[#1ab394] font-semibold">' + escapeHtml(row.nama_barang) + '</div>'
                        +   '<div class="text-[10px] text-gray-500 font-sans mt-0.5">Kondisi: <b>' + escapeHtml(row.kondisi_akhir) + '</b></div>'
                        +   '</div>'
                        +   '<div class="flex flex-col items-end gap-1">' + statusUnitHtml + kesiapanDistribusiHtml + '</div>'
                        + '</div>'
                        + '<div class="text-xs text-gray-600 space-y-1">'
                        +   '<div><span class="text-gray-400">Proses:</span> ' + prosesHtml + '</div>'
                        +   '<div><span class="text-gray-400">Alasan:</span> <span class="italic">' + escapeHtml(row.alasan_pemindahan) + '</span></div>'
                        +   '<div><span class="text-gray-400">Pencatat:</span> <b>' + escapeHtml(row.pencatat) + '</b> (' + escapeHtml(row.tanggal) + ')</div>'
                        + '</div>'
                        + '<div class="mobile-actions-grid pt-2 border-t border-gray-100">' + actHtml + '</div>'
                        + '</div>';
                });

                if (containerTabel)  containerTabel.innerHTML  = desktopHtml;
                if (containerMobile) containerMobile.innerHTML = mobileHtml;

                updatePaginationPindahUI();
                initDataTablesPindah();
            })
            .catch(err => {
                showLoadingOverlay(false);
                console.error('DataTables Pindah Error:', err);
                initDataTablesPindah();
            });
    }, 150);
}
window.muatDataPindahAset = muatDataPindahAset;

$(document).ready(function () {
    const urlParams = new URLSearchParams(window.location.search);
    if (urlParams.has('storage_page') || urlParams.has('storage_per_page') || urlParams.get('filter_storage') === 'pending_rollback') {
        switchTab('tindaklanjut');
    }

    muatDataPindahAset();

    $('#custom-live-search-pindah').on('input keyup', function () {
        _pgPindah.page = 1;
        muatDataPindahAset();
    });
});
</script>
@endsection