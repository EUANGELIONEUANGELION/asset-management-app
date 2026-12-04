@extends('layouts.app')

@section('title', 'Pencatatan Peminjaman Device (PC & Laptop)')

@push('styles')
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.11/css/jquery.dataTables.min.css">
    <link rel="stylesheet" href="https://cdn.datatables.net/buttons/2.4.2/css/buttons.dataTables.min.css">
    <link rel="stylesheet" href="https://cdn.datatables.net/responsive/2.5.0/css/responsive.dataTables.min.css">
    <style>
        .dataTables_wrapper { width: 100% !important; max-width: 100% !important; clear: both !important; }
        #table-lending-combined th, #table-lending-combined td,
        #table-master-unit th, #table-master-unit td {
            vertical-align: middle !important;
            text-align: center !important;
            word-wrap: break-word !important;
            white-space: normal !important;
        }

        /* Paksa rata kiri baik untuk render Blade awal maupun baris baru dari DataTables row.add() */
        #table-lending-combined th.col-left, #table-lending-combined td.col-left,
        #table-lending-combined td:nth-child(3), #table-lending-combined td:nth-child(4), #table-lending-combined td:nth-child(6),
        #table-master-unit th.col-left, #table-master-unit td.col-left,
        #table-master-unit td:nth-child(3), #table-master-unit td:nth-child(4), #table-master-unit td:nth-child(5) {
            text-align: left !important;
        }
        #table-lending-combined td:nth-child(3) *, #table-lending-combined td:nth-child(4) *,
        #table-master-unit td:nth-child(3) *, #table-master-unit td:nth-child(4) *, #table-master-unit td:nth-child(5) * {
            text-align: left !important;
        }
        #table-lending-combined td:nth-child(5), #table-lending-combined td:nth-child(5) * {
            text-align: center !important;
            justify-content: center !important;
        }

        .dataTables_empty {
            text-align: center !important;
            padding: 2.5rem 1rem !important;
            background-color: transparent !important;
        }
        .custom-scroll::-webkit-scrollbar { width: 5px; height: 5px; }
        .custom-scroll::-webkit-scrollbar-track { background: #f8fafc; }
        .custom-scroll::-webkit-scrollbar-thumb { background-color: #cbd5e1; border-radius: 4px; }

        @media (max-width: 767px) {
            .desktop-table-wrapper { display: none !important; }
            .wrapper-mobile-cards.grid { display: grid !important; }
        }
        @media (min-width: 768px) { .wrapper-mobile-cards { display: none !important; } }
        .mobile-actions-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 6px; }
        .mobile-actions-grid > * { width: 100% !important; }

        #app-sidebar-overlay { position: fixed; inset: 0; background: rgba(0,0,0,.5); z-index: 999; display: none; }
        #app-sidebar-overlay.active { display: block; }

        .pg-btn {
            display: inline-flex; align-items: center; justify-content: center;
            min-width: 30px; height: 28px; padding: 0 8px;
            border-radius: 4px; font-size: 11px; font-weight: 600; cursor: pointer;
            border: 1px solid #d1d5db; background: #fff; color: #4b5563; text-decoration: none;
        }
        .pg-btn:hover:not(.disabled) { background: #f3f4f6; }
        .pg-btn.active { background: #1ab394; border-color: #1ab394; color: #fff; }
        .pg-btn.disabled { opacity: .4; cursor: not-allowed; pointer-events: none; }
        .pg-ellipsis { display: inline-flex; align-items: center; padding: 0 4px; color: #9ca3af; font-size: 12px; }

        #table-lending-combined, #table-master-unit { width: 100% !important; margin: 0 !important; table-layout: auto; }
        #table-lending-combined th:nth-child(1), #table-lending-combined td:nth-child(1),
        #table-master-unit th:nth-child(1), #table-master-unit td:nth-child(1) { width: 34px; }
        @media (max-width: 1279px) {
            #table-lending-combined th:nth-child(7), #table-lending-combined td:nth-child(7),
            #table-master-unit th:nth-child(5), #table-master-unit td:nth-child(5) { display: none; }
        }
        @media (max-width: 1023px) {
            #table-lending-combined th:nth-child(6), #table-lending-combined td:nth-child(6) { display: none; }
        }

        .row-check, .check-all { width: 15px; height: 15px; cursor: pointer; accent-color: #1ab394; }
        #table-lending-combined tbody tr:has(.row-check:checked),
        #table-master-unit tbody tr:has(.row-check:checked) { background-color: #ecfdf5 !important; }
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

{{-- CONTAINER FLOATING TOAST DINAMIS (AJAX & VALIDASI CLIENT-SIDE) --}}
<div id="dynamic-toast-container" class="fixed top-5 right-5 z-[9999] flex flex-col gap-2 max-w-md w-full pointer-events-none px-4 sm:px-0"></div>

<div class="w-full h-screen overflow-y-auto flex flex-col bg-[#f3f3f4] m-0 p-0" id="main-view-wrapper">

    {{-- TOAST ALERTS (SERVER SESSION) --}}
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

    {{-- VALIDATION ERRORS LARAVEL ($errors) --}}
    @if($errors->any())
        <div class="mx-6 mt-4 p-3 bg-[#ed5565] text-white rounded shadow-sm text-xs font-bold flex items-start justify-between animate-fadeIn">
            <div class="flex items-start gap-2">
                <i class="fa fa-exclamation-circle text-base mt-0.5"></i>
                <div>
                    <div class="uppercase tracking-wide mb-1">Validasi Form Gagal:</div>
                    <ul class="m-0 pl-4 list-disc font-normal space-y-0.5">
                        @foreach($errors->all() as $err)
                            <li>{{ $err }}</li>
                        @endforeach
                    </ul>
                </div>
            </div>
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
                    <i class="fa fa-laptop text-[#1ab394] mr-1"></i> Peminjaman Device (PC &amp; Laptop)
                </h2>
                <div class="text-xs text-gray-400">
                    <span class="font-bold">Halo, {{ Auth::user()->nama ?? Auth::user()->name }}!</span>
                    Manajemen peminjaman unit operasional terpusat antara Factory dan Graha.
                </div>
            </div>
        </div>
        <div class="flex items-center gap-2 flex-wrap">
            <button type="button" onclick="window.bukaModalDaftarkanUnit()"
                    class="bg-white hover:bg-gray-50 text-gray-700 border border-gray-300 px-4 py-2 rounded text-xs font-semibold shadow-sm transition cursor-pointer flex items-center gap-1.5">
                <i class="fa fa-lock text-[#1ab394]"></i> Daftarkan Unit dari Pool
            </button>
            <button type="button" onclick="window.bukaModalRequestPeminjaman()"
                    class="bg-[#1ab394] text-white px-4 py-2 rounded text-xs font-semibold hover:bg-[#18a689] transition shadow-sm border-0 cursor-pointer flex items-center gap-1.5">
                <i class="fa fa-plus"></i> Input Peminjaman Baru
            </button>
        </div>
    </div>

    {{-- TABS NAVIGASI --}}
    <div class="px-4 sm:px-6 pt-6 flex-shrink-0">
        <div class="flex border-b border-gray-200">
            <button onclick="pindahTabLending('combined')" id="tab-btn-combined" class="px-5 py-2.5 font-bold text-xs uppercase tracking-wider border-b-2 border-[#1ab394] text-[#1ab394] bg-white rounded-t cursor-pointer border-x-0 border-t-0 outline-none transition flex items-center gap-2">
                <i class="fa fa-history"></i> Log &amp; Riwayat Peminjaman Unit
            </button>
            <button onclick="pindahTabLending('master')" id="tab-btn-master" class="px-5 py-2.5 font-bold text-xs uppercase tracking-wider border-b-2 border-transparent text-gray-400 bg-transparent rounded-t cursor-pointer border-x-0 border-t-0 outline-none transition flex items-center gap-2 hover:text-gray-600">
                <i class="fa fa-server"></i> Unit Terkunci Khusus Lending
            </button>
        </div>
    </div>

    {{-- ══════════ TAB 1: LOG & RIWAYAT PEMINJAMAN (LIVE SEARCH) ══════════ --}}
    <div id="pane-tab-combined">

        {{-- FILTER PANEL (LIVE SEARCH INSTAN) --}}
        <div class="px-4 sm:px-6 pt-5 flex-shrink-0">
            <div class="bg-white border border-[#e7eaec] rounded shadow-sm p-4">
                <form id="form-filter-lending-live" onsubmit="event.preventDefault();"
                      class="m-0 grid grid-cols-1 sm:grid-cols-2 md:grid-cols-4 lg:grid-cols-8 gap-3 items-end">
                    
                    <div>
                        <label class="block text-[10px] font-bold text-gray-500 uppercase mb-1">Unit Perangkat</label>
                        <select id="dropdown-filter-unit-lending"
                                class="js-live-filter-combined w-full bg-white border border-gray-300 rounded px-2 py-1.5 text-xs focus:outline-none text-gray-700 cursor-pointer font-mono font-semibold">
                            <option value="">-- Semua Unit --</option>
                            @foreach($lendingUnitsDropdown as $lu)
                                <option value="{{ strtoupper($lu->hostname) }}">
                                    {{ $lu->hostname }} ({{ strtoupper($lu->site ?? 'NO-SITE') }})
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="block text-[10px] font-bold text-gray-500 uppercase mb-1">Cari Peminjam / Unit</label>
                        <input type="text" id="live-search-lending-combined"
                               oninput="window.triggerLiveSearchLending()"
                               placeholder="Ketik kata kunci..." autocomplete="off"
                               class="w-full border border-gray-300 rounded px-3 py-1.5 text-xs focus:outline-none focus:border-[#1ab394] font-medium">
                    </div>

                    <div>
                        <label class="block text-[10px] font-bold text-gray-500 uppercase mb-1">Status Transaksi</label>
                        <select id="filter-status-lending-combined"
                                class="js-live-filter-combined w-full bg-white border border-gray-300 rounded px-2.5 py-1.5 text-xs focus:outline-none text-gray-600 cursor-pointer font-semibold">
                            <option value="">-- Semua Status --</option>
                            <option value="DIPINJAMKAN">Dipinjamkan (Aktif)</option>
                            <option value="TERLAMBAT">Terlambat</option>
                            <option value="DIKEMBALIKAN">Dikembalikan</option>
                            <option value="DIBATALKAN">Dibatalkan</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-[10px] font-bold text-gray-500 uppercase mb-1">Site Penempatan</label>
                        <select id="filter-site-lending-combined"
                                class="js-live-filter-combined w-full bg-white border border-gray-300 rounded px-2.5 py-1.5 text-xs focus:outline-none text-gray-600 cursor-pointer font-semibold">
                            <option value="">-- Semua Site --</option>
                            <option value="FACTORY">Factory</option>
                            <option value="GRAHA">Graha</option>
                            <option value="BELUM DILABELI">Belum dilabeli</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-[10px] font-bold text-gray-500 uppercase mb-1">Kategori</label>
                        <select id="filter-kategori-lending-combined"
                                class="js-live-filter-combined w-full bg-white border border-gray-300 rounded px-2.5 py-1.5 text-xs focus:outline-none text-gray-600 cursor-pointer font-semibold">
                            <option value="">-- Semua Kategori --</option>
                            <option value="LAPTOP">Laptop</option>
                            <option value="PC">PC Desktop</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-[10px] font-bold text-gray-500 uppercase mb-1">Dari Tanggal</label>
                        <input type="date" id="filter-start-date-combined"
                               class="js-live-filter-combined w-full border border-gray-300 rounded px-2.5 py-1.5 text-xs focus:outline-none focus:border-[#1ab394] font-medium">
                    </div>

                    <div>
                        <label class="block text-[10px] font-bold text-gray-500 uppercase mb-1">Sampai Tanggal</label>
                        <input type="date" id="filter-end-date-combined"
                               class="js-live-filter-combined w-full border border-gray-300 rounded px-2.5 py-1.5 text-xs focus:outline-none focus:border-[#1ab394] font-medium">
                    </div>

                    <div class="flex gap-2">
                        <button type="button" onclick="window.triggerLiveSearchLending()"
                                class="flex-1 bg-[#1ab394] text-white px-3 py-1.5 rounded text-xs font-semibold hover:bg-[#18a689] border-0 cursor-pointer shadow-sm transition">
                            <i class="fa fa-filter mr-1"></i> Terapkan
                        </button>
                        <button type="button" onclick="window.resetCombinedFilters()"
                                class="flex-1 text-center bg-gray-500 text-white px-3 py-1.5 rounded text-xs font-semibold hover:bg-gray-600 border-0 cursor-pointer shadow-sm transition">
                            <i class="fa fa-refresh mr-1"></i> Reset
                        </button>
                    </div>
                </form>
            </div>
        </div>

        {{-- TABEL DATA TAB 1 --}}
        <div class="p-4 sm:px-6 pb-6 flex-1 w-full">
            <div class="bg-white border border-[#e7eaec] rounded shadow-sm p-4 sm:p-6 mb-12 w-full overflow-hidden">

                <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-3 mb-4 border-b border-gray-100 pb-3">
                    <h3 class="text-sm font-bold text-gray-700 uppercase tracking-wide flex items-center gap-2 m-0">
                        <i class="fa fa-exchange text-[#1ab394]"></i> Data Log Transaksi
                    </h3>
                    <div class="flex flex-wrap items-center gap-2">
                        <span id="selected-info-combined" class="text-[10px] font-semibold text-gray-500"></span>
                        <div id="combined-buttons-container" class="flex flex-wrap gap-1" style="display:none;"></div>
                    </div>
                </div>

                <div class="w-full overflow-x-auto block desktop-table-wrapper">
                    <table id="table-lending-combined" class="table table-striped table-bordered table-hover w-full text-xs align-middle">
                        <thead>
                            <tr class="bg-[#f5f5f6] border-b border-[#e7eaec] text-[#676a6c] font-bold uppercase tracking-wider text-[10px]">
                                <th class="text-center align-middle no-export" style="width:35px;"><input type="checkbox" class="check-all" id="check-all-combined" title="Pilih semua"></th>
                                <th class="text-center align-middle no-export" style="width:105px;">Nomor IT (QR)</th>
                                <th class="col-left align-middle" style="width:210px;">Identitas &amp; Administrasi</th>
                                <th class="col-left align-middle" style="width:210px;">Peminjam, Divisi, Dept &amp; Lokasi</th>
                                <th class="text-center align-middle" style="width:150px;">Jadwal &amp; Status</th>
                                <th class="col-left align-middle" style="min-width:170px;">Catatan / Keperluan</th>
                                <th class="text-center align-middle no-export" style="width:85px;">Dokumentasi</th>
                                <th class="text-center align-middle no-export" style="width:130px;">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="text-[#676a6c]">
                            @foreach($historyAssignments as $task)
                                @php
                                    $p = $task->peminjaman;
                                    $unitObj  = $p?->lendingUnit;
                                    $qrVal    = trim($unitObj?->rfid_code ?: ($task->aset?->rfid_code ?: ($unitObj?->no_aset ?: '—')));
                                    $hostname = $unitObj?->hostname ?: ($task->aset?->hostname ?: '—');
                                    $kat      = $unitObj?->kategori_perangkat ?? 'laptop';
                                    $siteVal  = $p?->site ?: ($unitObj?->site ?: null);
                                    $siteAttr = $siteVal ? strtoupper($siteVal) : 'BELUM DILABELI';
                                    $qrUrlModal = "https://api.qrserver.com/v1/create-qr-code/?size=250x250&data=" . urlencode($qrVal);
                                    $isAktif  = ($task->status === 'dipinjamkan');
                                    $fotoAktif = $p?->url_foto_pengembalian ?: $p?->url_foto_serah;
                                    $statusFilterAttr = strtoupper($task->status);
                                    if ($isAktif && ($task->status_deadline ?? '') === 'expired') {
                                        $statusFilterAttr .= ' TERLAMBAT';
                                    }
                                    $tglMulaiYmd = $p?->tanggal_mulai ? \Carbon\Carbon::parse($p->tanggal_mulai)->format('Y-m-d') : '';
                                @endphp
                                <tr class="gradeA border-b border-[#e7eaec] hover:bg-[#f9f9f9] transition"
                                    data-hostname="{{ strtoupper($hostname) }}"
                                    data-site="{{ $siteAttr }}"
                                    data-kategori="{{ strtoupper($kat) }}"
                                    data-status="{{ $statusFilterAttr }}"
                                    data-tgl-mulai="{{ $tglMulaiYmd }}">
                                    <td class="p-2.5 text-center align-middle">
                                        <input type="checkbox" class="row-check" value="{{ $task->id }}">
                                    </td>

                                    <td class="p-2.5 text-center align-middle">
                                        <div class="flex flex-col items-center justify-center gap-1 mx-auto">
                                            <div onclick='window.bukaModalQr(@json($qrUrlModal), @json($qrVal))'
                                                 class="inline-block p-1 bg-white border border-gray-200 rounded shadow-3xs cursor-zoom-in hover:border-blue-400"
                                                 title="Klik untuk melihat pratinjau QR">
                                                <img src="https://api.qrserver.com/v1/create-qr-code/?size=40x40&data={{ urlencode($qrVal) }}"
                                                     alt="QR" class="w-[40px] h-[40px] block mx-auto select-none">
                                            </div>
                                            <span onclick='window.bukaModalQr(@json($qrUrlModal), @json($qrVal))'
                                                  class="bg-emerald-50 text-emerald-700 border border-emerald-200 font-mono text-[9px] font-bold px-1.5 py-0.5 rounded tracking-wide break-all max-w-[105px] cursor-pointer"
                                                  title="{{ $qrVal }}">{{ $qrVal }}</span>
                                        </div>
                                    </td>

                                    <td class="p-2.5 col-left align-middle font-mono text-[10px] text-gray-500" style="text-align:left !important;">
                                        <div class="space-y-1 text-left">
                                            <div class="flex items-center gap-1.5 flex-wrap">
                                                <b class="text-gray-900 text-xs">{{ $hostname }}</b>
                                                @if($siteVal === 'factory')
                                                    <span class="bg-orange-100 text-orange-800 border border-orange-200 font-bold px-1.5 py-0.5 rounded text-[9px] uppercase font-sans">FACTORY</span>
                                                @elseif($siteVal === 'graha')
                                                    <span class="bg-blue-100 text-blue-800 border border-blue-200 font-bold px-1.5 py-0.5 rounded text-[9px] uppercase font-sans">GRAHA</span>
                                                @else
                                                    <span class="bg-gray-100 text-gray-500 border border-gray-200 font-bold px-1.5 py-0.5 rounded text-[9px] uppercase font-sans">BELUM DILABELI</span>
                                                @endif
                                            </div>
                                            <div class="break-all">No. Accounting: <span class="font-bold text-gray-700 text-xs">{{ $unitObj?->no_aset ?: ($task->aset->no_aset ?? '—') }}</span></div>
                                            <div class="break-all">Nomor SAP: <span class="font-bold text-gray-700">{{ $unitObj?->no_sap ?: ($task->aset->no_sap ?? '—') }}</span></div>
                                            <div class="pt-0.5">
                                                <span class="text-[9px] text-teal-800 bg-teal-50 border border-teal-200 px-1.5 py-0.5 rounded font-sans font-bold inline-block truncate max-w-full">
                                                    <i class="fa fa-{{ $kat === 'pc' ? 'desktop' : 'laptop' }} text-teal-600 mr-1"></i>{{ $unitObj?->brand }} {{ $unitObj?->tipe }}
                                                </span>
                                            </div>
                                        </div>
                                    </td>

                                    <td class="p-2.5 col-left align-middle text-[11px]" style="text-align:left !important;">
                                        <div class="flex flex-col gap-1 text-left" style="text-align:left !important;">
                                            <div class="flex items-center gap-1.5 text-left">
                                                <i class="fa fa-user text-gray-400 text-[10px] w-3.5 text-left shrink-0"></i>
                                                <span class="font-bold text-gray-900 text-xs truncate">{{ $p?->nama_penerima ?? '—' }}</span>
                                            </div>
                                            <div class="flex items-center gap-1.5 text-left">
                                                <i class="fa fa-briefcase text-gray-400 text-[9px] w-3.5 text-left shrink-0"></i>
                                                <span class="text-[10.5px] truncate"><span class="text-gray-400">Divisi:</span> <b class="text-gray-700">{{ $p?->departemen ?: '—' }}</b></span>
                                            </div>
                                            <div class="flex items-center gap-1.5 text-left">
                                                <i class="fa fa-sitemap text-gray-400 text-[9px] w-3.5 text-left shrink-0"></i>
                                                <span class="text-[10.5px] truncate"><span class="text-gray-400">Dept:</span> <b class="text-gray-700">{{ $p?->sub_departemen ?: '—' }}</b></span>
                                            </div>
                                            <div class="flex items-start gap-1.5 text-left">
                                                <i class="fa fa-map-marker text-red-400 text-[10px] w-3.5 text-left shrink-0 mt-0.5"></i>
                                                <span class="text-gray-500 text-[10px] break-words leading-snug">{{ $p?->lokasi_ruang ?? '—' }}</span>
                                            </div>
                                        </div>
                                    </td>

                                    <td class="p-2.5 text-center align-middle">
                                        <div class="flex flex-col items-center justify-center gap-1.5 mx-auto">
                                            <div class="font-bold text-gray-800 font-mono text-[11px] inline-flex items-center justify-center gap-1.5 leading-tight">
                                                <i class="fa fa-calendar-check-o text-[#1ab394] text-xs"></i>
                                                <span>{{ $p?->tanggal_selesai ? date('d/m/Y', strtotime($p->tanggal_selesai)) : '—' }}</span>
                                            </div>

                                            @if($isAktif)
                                                @if(($task->status_deadline ?? '') === 'expired')
                                                    <span class="text-white px-2 py-0.5 rounded-sm text-[9px] font-bold uppercase tracking-wide whitespace-nowrap inline-block shadow-3xs" style="background-color:#ed5565;">
                                                        <i class="fa fa-exclamation-circle"></i> Terlambat ({{ abs($task->sisa_hari) }} hr)
                                                    </span>
                                                @elseif(($task->status_deadline ?? '') === 'today')
                                                    <span class="text-white px-2 py-0.5 rounded-sm text-[9px] font-bold uppercase tracking-wide whitespace-nowrap inline-block shadow-3xs" style="background-color:#f8ac59;">
                                                        <i class="fa fa-clock-o"></i> Kembali Hari Ini
                                                    </span>
                                                @elseif(($task->status_deadline ?? '') === 'h_minus_1')
                                                    <span class="text-white px-2 py-0.5 rounded-sm text-[9px] font-bold uppercase tracking-wide whitespace-nowrap inline-block shadow-3xs" style="background-color:#3b82f6;">
                                                        <i class="fa fa-hourglass-half"></i> H-1 Jatuh Tempo
                                                    </span>
                                                @else
                                                    <span class="text-white px-2 py-0.5 rounded-sm text-[9px] font-bold uppercase tracking-wide whitespace-nowrap inline-block shadow-3xs" style="background-color:#1ab394;">
                                                        <i class="fa fa-clock-o"></i> Sisa {{ $task->sisa_hari ?? 0 }} hari
                                                    </span>
                                                @endif
                                            @elseif($task->status === 'dikembalikan')
                                                <span class="text-white px-2 py-0.5 rounded-sm text-[9px] font-bold uppercase tracking-wide whitespace-nowrap inline-block shadow-3xs" style="background-color:#94a3b8;">
                                                    <i class="fa fa-check-circle"></i> Dikembalikan
                                                </span>
                                            @elseif($task->status === 'dibatalkan')
                                                <span class="text-white px-2 py-0.5 rounded-sm text-[9px] font-bold uppercase tracking-wide whitespace-nowrap inline-block shadow-3xs" style="background-color:#ed5565;">
                                                    <i class="fa fa-ban"></i> Dibatalkan
                                                </span>
                                            @else
                                                <span class="text-white px-2 py-0.5 rounded-sm text-[9px] font-bold uppercase tracking-wide whitespace-nowrap inline-block shadow-3xs" style="background-color:#94a3b8;">
                                                    {{ strtoupper(str_replace('_', ' ', $task->status)) }}
                                                </span>
                                            @endif
                                        </div>
                                    </td>

                                    <td class="p-2.5 col-left align-middle" style="text-align:left !important;">
                                        <div class="font-bold text-gray-700 text-xs leading-snug text-left line-clamp-3">
                                            {{ $task->deskripsi ?: ($p?->keterangan_pengembalian ?: 'Keperluan operasional perangkat.') }}
                                        </div>
                                    </td>

                                    <td class="p-2.5 text-center align-middle">
                                        @if($fotoAktif)
                                            <div class="flex flex-col items-center justify-center mx-auto">
                                                <div class="w-10 h-9 rounded overflow-hidden border border-gray-200 shadow-sm cursor-zoom-in relative group transition hover:border-blue-400"
                                                     onclick='window.showPhotoZoom(@json(asset("storage/" . $fotoAktif)))'
                                                     title="Klik untuk memperbesar foto">
                                                    <img src="{{ asset('storage/' . $fotoAktif) }}" class="w-full h-full object-cover select-none" alt="Foto">
                                                    <div class="absolute inset-0 bg-black/30 opacity-0 group-hover:opacity-100 transition flex items-center justify-center text-white text-[10px]"><i class="fa fa-search-plus"></i></div>
                                                </div>
                                            </div>
                                        @else
                                            <span class="text-gray-300 font-light select-none italic text-[10px]">—</span>
                                        @endif
                                    </td>

                                    <td class="p-2.5 text-center align-middle">
                                        <div class="flex flex-col gap-1 items-center justify-center w-full max-w-[125px] mx-auto">
                                            <button type="button" onclick='window.bukaModalHistori(@json($task->id))'
                                                    class="w-full bg-emerald-50/50 border border-emerald-200 text-emerald-700 px-1.5 py-1 rounded text-[9px] font-bold cursor-pointer hover:bg-emerald-100 transition shadow-3xs">
                                                <i class="fa fa-history"></i> Activity Log
                                            </button>
                                            @if($isAktif)
                                                <button type="button" onclick='window.bukaModalPengembalian(@json($task->id), @json($hostname))'
                                                        class="w-full text-center bg-[#1ab394] text-white px-1.5 py-1 rounded text-[9px] font-bold shadow-sm hover:bg-[#18a689] transition border-0 cursor-pointer">
                                                    <i class="fa fa-reply"></i> Pulangkan
                                                </button>
                                                <button type="button" onclick='window.konfirmasiBatalPeminjaman(@json($task->id), @json($hostname))'
                                                        class="w-full bg-white text-[#ed5565] border border-[#ed5565] p-1 rounded text-[9px] hover:bg-[#ed5565] hover:text-white cursor-pointer font-bold transition shadow-sm">
                                                    <i class="fa fa-times"></i> Batal
                                                </button>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

            </div>
        </div>
    </div>

    {{-- ══════════ TAB 2: UNIT TERKUNCI KHUSUS LENDING ══════════ --}}
    <div id="pane-tab-master" class="hidden">

        {{-- FILTER PANEL (LIVE SEARCH INSTAN) --}}
        <div class="px-4 sm:px-6 pt-5 flex-shrink-0">
            <div class="bg-white border border-[#e7eaec] rounded shadow-sm p-4">
                <div class="m-0 grid grid-cols-1 sm:grid-cols-2 md:grid-cols-6 gap-3 items-end">
                    
                    <div>
                        <label class="block text-[10px] font-bold text-gray-500 uppercase mb-1">Cari Unit / Spek</label>
                        <input type="text" id="live-search-master-unit"
                               oninput="window.triggerLiveSearchMaster()"
                               placeholder="Ketik Hostname, No Aset, SAP, Brand..." autocomplete="off"
                               class="w-full border border-gray-300 rounded px-3 py-1.5 text-xs focus:outline-none focus:border-[#1ab394] font-medium">
                    </div>

                    <div>
                        <label class="block text-[10px] font-bold text-gray-500 uppercase mb-1">Filter Site</label>
                        <select id="dt-filter-site" class="js-live-filter-master w-full bg-white border border-gray-300 rounded px-2.5 py-1.5 text-xs focus:outline-none text-gray-600 cursor-pointer font-semibold">
                            <option value="">-- Semua Site --</option>
                            <option value="FACTORY">Factory</option>
                            <option value="GRAHA">Graha</option>
                            <option value="BELUM DILABELI">Belum Dilabeli</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-[10px] font-bold text-gray-500 uppercase mb-1">Filter Status</label>
                        <select id="dt-filter-status" class="js-live-filter-master w-full bg-white border border-gray-300 rounded px-2.5 py-1.5 text-xs focus:outline-none text-gray-600 cursor-pointer font-semibold">
                            <option value="">-- Semua Status --</option>
                            <option value="READY">Ready</option>
                            <option value="DIPINJAM">Dipinjam</option>
                            <option value="H_MINUS_1">H-1 Jatuh Tempo</option>
                            <option value="HARI_INI">Jatuh Tempo Hari Ini</option>
                            <option value="TERLAMBAT">Terlambat</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-[10px] font-bold text-gray-500 uppercase mb-1">Filter Kategori</label>
                        <select id="dt-filter-kategori" class="js-live-filter-master w-full bg-white border border-gray-300 rounded px-2.5 py-1.5 text-xs focus:outline-none text-gray-600 cursor-pointer font-semibold">
                            <option value="">-- Semua Kategori --</option>
                            <option value="LAPTOP">Laptop</option>
                            <option value="PC">PC Desktop</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-[10px] font-bold text-gray-500 uppercase mb-1">Frekuensi Pinjam</label>
                        <select id="dt-filter-frekuensi" class="js-live-filter-master w-full bg-white border border-gray-300 rounded px-2.5 py-1.5 text-xs focus:outline-none text-gray-600 cursor-pointer font-semibold">
                            <option value="">-- Semua Frekuensi --</option>
                            <option value="0">Belum pernah dipinjam (0×)</option>
                            <option value="1-3">1 - 3 kali</option>
                            <option value="4+">4 kali atau lebih</option>
                        </select>
                    </div>
                    <div class="flex gap-2">
                        <button type="button" onclick="window.resetMasterUnitFilters()"
                                class="flex-1 bg-gray-500 text-white px-3 py-1.5 rounded text-xs font-semibold hover:bg-gray-600 border-0 cursor-pointer shadow-sm transition">
                            <i class="fa fa-refresh mr-1"></i> Reset
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <div class="p-4 sm:px-6 pb-6 flex-1 w-full">
            <div class="bg-white border border-[#e7eaec] rounded shadow-sm p-4 sm:p-6 mb-12 w-full overflow-hidden">

                <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-3 mb-4 border-b border-gray-100 pb-3">
                    <div>
                        <h3 class="text-sm font-bold text-gray-700 uppercase tracking-wide flex items-center gap-2 m-0">
                            <i class="fa fa-server text-[#1ab394]"></i> Unit Terkunci Khusus Peminjaman (PC &amp; Laptop)
                        </h3>
                        <span class="text-[11px] text-gray-400">Unit yang ditarik dan dikunci khusus untuk peminjaman.</span>
                    </div>
                    <div class="flex flex-wrap items-center gap-2">
                        <span id="selected-info-master" class="text-[10px] font-semibold text-gray-500"></span>
                        <div id="master-buttons-container" class="flex flex-wrap gap-1" style="display:none;"></div>
                    </div>
                </div>

                <div class="w-full overflow-x-auto block desktop-table-wrapper">
                    <table id="table-master-unit" class="table table-striped table-bordered table-hover w-full text-xs align-middle">
                        <thead>
                            <tr class="bg-[#f5f5f6] border-b border-[#e7eaec] text-[#676a6c] font-bold uppercase tracking-wider text-[10px]">
                                <th class="text-center align-middle no-export" style="width:35px;"><input type="checkbox" class="check-all" id="check-all-master" title="Pilih semua"></th>
                                <th class="text-center align-middle" style="width:100px;">Site &amp; Tipe</th>
                                <th class="col-left align-middle" style="min-width:180px;">Hostname &amp; Perangkat</th>
                                <th class="col-left align-middle" style="min-width:150px;">No. Aset / SAP</th>
                                <th class="col-left align-middle" style="min-width:210px;">Spesifikasi Hardware</th>
                                <th class="text-center align-middle" style="width:85px;">Total Pinjam</th>
                                <th class="text-center align-middle" style="min-width:170px;">Status Unit</th>
                                <th class="text-center align-middle no-export" style="width:130px;">Tindakan</th>
                            </tr>
                        </thead>
                        <tbody class="text-[#676a6c]">
                            @foreach($allUnits as $u)
                                @php
                                    $siteBadgeClass = match($u->site) {
                                        'factory' => 'bg-orange-100 text-orange-800 border-orange-200',
                                        'graha'   => 'bg-blue-100 text-blue-800 border-blue-200',
                                        default   => 'bg-gray-100 text-gray-600 border-gray-200'
                                    };
                                    $siteText = $u->site ? strtoupper($u->site) : 'BELUM DILABELI';
                                @endphp
                                <tr class="gradeA border-b border-[#e7eaec] hover:bg-[#f9f9f9] transition"
                                    data-site="{{ $siteText }}"
                                    data-hostname="{{ strtoupper($u->hostname) }}"
                                    data-status="{{ strtoupper($u->status_dinamis) }}"
                                    data-kategori="{{ strtoupper($u->kategori_perangkat) }}"
                                    data-frekuensi="{{ $u->total_dipinjam ?? 0 }}">

                                    <td class="p-2.5 text-center align-middle">
                                        <input type="checkbox" class="row-check" value="{{ $u->id }}">
                                    </td>

                                    <td class="p-2.5 text-center align-middle space-y-1">
                                        <div><span class="px-2 py-0.5 rounded text-[9px] font-bold border block {{ $siteBadgeClass }}">{{ $siteText }}</span></div>
                                        <div>
                                            <span class="px-2 py-0.5 rounded text-[9px] font-bold uppercase inline-block {{ $u->kategori_perangkat === 'laptop' ? 'bg-blue-100 text-blue-800' : 'bg-emerald-100 text-emerald-800' }}">{{ $u->kategori_perangkat }}</span>
                                        </div>
                                    </td>

                                    <td class="p-2.5 col-left align-middle" style="text-align:left !important;">
                                        <b class="block text-xs text-[#1ab394] font-mono">{{ $u->hostname }}</b>
                                        <span class="text-[11px] text-gray-700 font-semibold">{{ $u->brand }} {{ $u->tipe }}</span>
                                    </td>

                                    <td class="p-2.5 col-left align-middle font-mono text-[10px] text-gray-500 space-y-0.5" style="text-align:left !important;">
                                        <div>No: <b class="text-gray-700">{{ $u->no_aset ?: '—' }}</b></div>
                                        <div>SAP: <b class="text-gray-700">{{ $u->no_sap ?: '—' }}</b></div>
                                        <div>Garansi: <b class="text-gray-700">{{ $u->nomor_garansi ?: '—' }}</b></div>
                                    </td>

                                    <td class="p-2.5 col-left align-middle text-[10px] font-mono text-gray-500 space-y-0.5" style="text-align:left !important;">
                                        <div><b class="text-gray-700">Proc:</b> {{ $u->processor ?: '—' }} | <b class="text-gray-700">RAM:</b> {{ $u->ram ?: '—' }}</div>
                                        <div><b class="text-gray-700">Storage:</b> {{ $u->storage ?: '—' }} | <b class="text-gray-700">OS:</b> {{ $u->os ?: '—' }}</div>
                                    </td>

                                    <td class="p-2.5 text-center align-middle">
                                        <span class="inline-block bg-teal-50 border border-teal-200 text-teal-800 font-bold px-2 py-0.5 rounded text-xs font-mono">{{ $u->total_dipinjam ?? 0 }}&times;</span>
                                    </td>

                                    <td class="p-2.5 text-center align-middle">
                                        @if($u->status_dinamis === 'ready')
                                            <span class="text-white px-2 py-0.5 rounded-sm text-[9px] font-bold uppercase tracking-wide inline-block shadow-3xs" style="background-color:#1ab394;">READY</span>
                                        @elseif($u->status_dinamis === 'terlambat')
                                            <div class="space-y-0.5">
                                                <span class="text-white px-2 py-0.5 rounded-sm text-[9px] font-bold uppercase tracking-wide inline-block shadow-3xs" style="background-color:#ed5565;">TERLAMBAT ({{ abs($u->sisa_hari) }} hr)</span>
                                                <div class="text-[10px] text-gray-600">Peminjam: <b>{{ $u->peminjam_nama }}</b></div>
                                                <div class="text-[9px] text-gray-400 font-mono">Jatuh Tempo: {{ $u->tanggal_selesai }}</div>
                                            </div>
                                        @elseif($u->status_dinamis === 'hari_ini')
                                            <div class="space-y-0.5">
                                                <span class="text-white px-2 py-0.5 rounded-sm text-[9px] font-bold uppercase tracking-wide inline-block shadow-3xs" style="background-color:#f8ac59;">JATUH TEMPO HARI INI</span>
                                                <div class="text-[10px] text-gray-600">Peminjam: <b>{{ $u->peminjam_nama }}</b></div>
                                            </div>
                                        @elseif($u->status_dinamis === 'h_minus_1')
                                            <div class="space-y-0.5">
                                                <span class="text-white px-2 py-0.5 rounded-sm text-[9px] font-bold uppercase tracking-wide inline-block shadow-3xs" style="background-color:#3b82f6;">H-1 JATUH TEMPO</span>
                                                <div class="text-[10px] text-gray-600">Peminjam: <b>{{ $u->peminjam_nama }}</b></div>
                                                <div class="text-[9px] text-gray-400 font-mono">Jatuh Tempo: {{ $u->tanggal_selesai }}</div>
                                            </div>
                                        @else
                                            <div class="space-y-0.5">
                                                <span class="text-white px-2 py-0.5 rounded-sm text-[9px] font-bold uppercase tracking-wide inline-block shadow-3xs" style="background-color:#94a3b8;">DIPINJAM (Sisa {{ $u->sisa_hari ?? 0 }} hr)</span>
                                                <div class="text-[10px] text-gray-600">Peminjam: <b>{{ $u->peminjam_nama }}</b></div>
                                                <div class="text-[9px] text-gray-400 font-mono">Jatuh Tempo: {{ $u->tanggal_selesai }}</div>
                                            </div>
                                        @endif
                                    </td>

                                    <td class="p-2.5 text-center align-middle">
                                        <div class="flex flex-col gap-1 items-center justify-center w-full max-w-[125px] mx-auto">
                                            <button type="button"
                                                    onclick='window.bukaModalUbahSite(@json($u->id), @json($u->hostname), @json($u->site))'
                                                    class="w-full bg-white border border-gray-300 text-gray-700 hover:bg-gray-50 px-1.5 py-1 rounded text-[9px] font-bold cursor-pointer shadow-3xs transition">
                                                <i class="fa fa-map-marker text-teal-600"></i> Ubah Site
                                            </button>
                                            @if($u->status === 'ready')
                                                <button type="button"
                                                        onclick='window.konfirmasiLepasUnit(@json($u->id), @json($u->hostname))'
                                                        class="w-full bg-white text-[#ed5565] border border-[#ed5565] p-1 rounded text-[9px] hover:bg-[#ed5565] hover:text-white cursor-pointer font-bold transition shadow-sm">
                                                    <i class="fa fa-unlock"></i> Lepas
                                                </button>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

{{-- MODAL CONTAINER --}}
@include('lending.create')

{{-- FORM HIDDEN UNTUK TINDAKAN --}}
<form id="form-lepas-unit-pool" action="" method="POST" class="hidden">
    @csrf
    @method('DELETE')
</form>

<form id="form-batal-peminjaman" action="" method="POST" class="hidden">
    @csrf
</form>

<script>
var tableLendingCombined = null, tableMasterUnit = null;

// ===== FLOATING TOAST NOTIFIKASI DINAMIS (AJAX & VALIDASI CLIENT-SIDE) =====
window.showLendingToast = function(type, message) {
    const container = document.getElementById('dynamic-toast-container');
    if (!container) return;

    const config = {
        success: { bg: 'bg-[#1ab394]', icon: 'fa-check-circle' },
        warning: { bg: 'bg-[#f8ac59]', icon: 'fa-exclamation-triangle' },
        error:   { bg: 'bg-[#ed5565]', icon: 'fa-times-circle' },
        info:    { bg: 'bg-[#23c6c8]', icon: 'fa-info-circle' }
    };
    const style = config[type] || config.info;

    const safeMsg = String(message || '').replace(/[&<>"']/g, m => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#039;'}[m]));

    const toast = document.createElement('div');
    toast.className = `${style.bg} text-white p-3.5 rounded-lg shadow-xl text-xs font-bold flex items-start justify-between gap-3 pointer-events-auto animate-fadeIn border border-white/20`;
    toast.innerHTML = `
        <div class="flex items-start gap-2.5">
            <i class="fa ${style.icon} text-base mt-0.5 shrink-0"></i>
            <span class="leading-relaxed">${safeMsg}</span>
        </div>
        <button type="button" onclick="this.parentElement.remove()" class="bg-transparent border-0 text-white/80 hover:text-white font-bold cursor-pointer text-base leading-none shrink-0">&times;</button>
    `;

    container.appendChild(toast);
    setTimeout(() => {
        toast.style.opacity = '0';
        toast.style.transition = 'opacity 0.3s ease';
        setTimeout(() => toast.remove(), 300);
    }, 4500);
};

// ===== AUTO-REFRESH SILENT SYNC (MEMPERTAHANKAN TAB AKTIF) =====
window.autoRefreshLendingData = function(delayMs = 800) {
    setTimeout(function() {
        window.location.reload();
    }, delayMs);
};

// ===== SIDEBAR MOBILE =====
function getSidebarEl() { return document.querySelector('#sidebar,.sidebar,.nav-sidebar,#side-menu'); }
function openMobileSidebar()  { var s=getSidebarEl(); if(!s) return; s.classList.add('sidebar-open'); document.getElementById('app-sidebar-overlay').classList.add('active'); document.body.style.overflow='hidden'; }
function closeMobileSidebar() { var ov=document.getElementById('app-sidebar-overlay'); if(!ov || !ov.classList.contains('active')) return; var s=getSidebarEl(); if(s) s.classList.remove('sidebar-open'); ov.classList.remove('active'); document.body.style.overflow=''; }
function toggleMobileSidebar(){ var s=getSidebarEl(); if(!s) return; s.classList.contains('sidebar-open') ? closeMobileSidebar() : openMobileSidebar(); }
(function () {
    var w = document.getElementById('main-view-wrapper');
    if (w) w.addEventListener('scroll', closeMobileSidebar, { passive: true });
    window.addEventListener('scroll', closeMobileSidebar, { passive: true });
    window.addEventListener('resize', function () { if (window.innerWidth >= 768) closeMobileSidebar(); });
})();

// ===== SELEKSI BARIS UNTUK EXPORT =====
function makeRowSelector(tableId) {
    return function (idx, data, node) {
        var $checked = $(tableId + ' tbody input.row-check:checked');
        if ($checked.length === 0) return true;
        return $(node).find('input.row-check').is(':checked');
    };
}
function updateSelectionUI(tableId, checkAllId, infoId, btnBoxId) {
    var total = $(tableId + ' tbody input.row-check').length;
    var n     = $(tableId + ' tbody input.row-check:checked').length;
    var info  = document.getElementById(infoId);
    if (info) {
        if (!total)     info.textContent = '';
        else if (n > 0) info.innerHTML = '<i class="fa fa-check-square-o text-[#1ab394]"></i> ' + n + ' dipilih — export hanya data terpilih';
        else            info.textContent = 'Centang kotak paling atas (atau baris tertentu) untuk menampilkan tombol download';
    }
    var btnBox = document.getElementById(btnBoxId);
    if (btnBox) btnBox.style.display = n > 0 ? '' : 'none';
    var all = document.getElementById(checkAllId);
    if (all) {
        all.checked       = total > 0 && n === total;
        all.indeterminate = n > 0 && n < total;
    }
}
function bindSelection(tableId, checkAllId, infoId, btnBoxId) {
    var refresh = function () { updateSelectionUI(tableId, checkAllId, infoId, btnBoxId); };
    $(document).on('change', '#' + checkAllId, function () {
        $(tableId + ' tbody input.row-check').prop('checked', this.checked);
        refresh();
    });
    $(document).on('change', tableId + ' tbody input.row-check', refresh);
    refresh();
}

var btnCls = 'bg-white border border-gray-300 text-gray-700 px-2 rounded hover:bg-gray-50';

window.addEventListener('DOMContentLoaded', function() {
    // 1. DataTables Log & Riwayat (Tab 1)
    if ($.fn.DataTable.isDataTable('#table-lending-combined')) {
        $('#table-lending-combined').DataTable().destroy();
    }
    var selCombined = makeRowSelector('#table-lending-combined');
    var expCombined = { columns: [2,3,4,5], rows: selCombined };
    tableLendingCombined = $('#table-lending-combined').DataTable({
        paging: true,
        pageLength: 25,
        info: true,
        searching: true,
        responsive: false,
        ordering: false,
        autoWidth: false,
        language: {
            emptyTable : '<i class="fa fa-inbox mr-1"></i> Tidak ada catatan transaksi yang cocok dengan filter.',
            zeroRecords: '<i class="fa fa-search mr-1"></i> Tidak ada catatan transaksi yang cocok dengan filter.',
            info       : 'Menampilkan _START_–_END_ dari _TOTAL_ transaksi',
            infoEmpty  : 'Tidak ada transaksi',
            paginate   : { previous: '&lsaquo;', next: '&rsaquo;' }
        },
        dom: '<"html5buttons">lrtip',
        buttons: [
            { extend:'copy',  text:'<i class="fa fa-copy"></i>', className: btnCls, exportOptions: expCombined },
            { extend:'csv',   text:'CSV',   className: btnCls, exportOptions: expCombined },
            { extend:'excel', text:'Excel', className: btnCls, exportOptions: expCombined },
            { extend:'pdf',   text:'PDF',   className: btnCls, orientation:'landscape', exportOptions: expCombined },
            { extend:'print', text:'Print', className: btnCls, exportOptions: expCombined }
        ]
    });
    if (tableLendingCombined.buttons().length && $('#combined-buttons-container').length) {
        tableLendingCombined.buttons().container().appendTo('#combined-buttons-container');
    }
    bindSelection('#table-lending-combined', 'check-all-combined', 'selected-info-combined', 'combined-buttons-container');
    tableLendingCombined.on('draw', function () {
        updateSelectionUI('#table-lending-combined', 'check-all-combined', 'selected-info-combined', 'combined-buttons-container');
    });

    // 2. DataTables Master Unit (Tab 2)
    if ($.fn.DataTable.isDataTable('#table-master-unit')) {
        $('#table-master-unit').DataTable().destroy();
    }
    var selMaster = makeRowSelector('#table-master-unit');
    var expMaster = { columns: [1,2,3,4,5,6], rows: selMaster };
    tableMasterUnit = $('#table-master-unit').DataTable({
        paging: true,
        pageLength: 25,
        info: true,
        searching: true,
        responsive: false,
        ordering: true,
        order: [[2, 'asc']],
        columnDefs: [
            { targets: [0, 7], orderable: false },
            { targets: [2, 3, 4], className: 'col-left p-2.5 align-middle' }
        ],
        autoWidth: false,
        language: {
            emptyTable : '<i class="fa fa-search mr-1"></i> Belum ada unit yang terdaftar di pool lending.',
            zeroRecords: '<i class="fa fa-search mr-1"></i> Tidak ditemukan data unit yang cocok dengan filter.',
            info       : 'Menampilkan _START_–_END_ dari _TOTAL_ data',
            infoEmpty  : 'Tidak ada data',
            paginate   : { previous: '&lsaquo;', next: '&rsaquo;' }
        },
        dom: '<"html5buttons">lrtip',
        buttons: [
            { extend:'copy',  text:'<i class="fa fa-copy"></i>', className: btnCls, exportOptions: expMaster },
            { extend:'excel', text:'Excel', className: btnCls, exportOptions: expMaster },
            { extend:'pdf',   text:'PDF',   className: btnCls, orientation:'landscape', exportOptions: expMaster }
        ]
    });
    if (tableMasterUnit.buttons().length && $('#master-buttons-container').length) {
        tableMasterUnit.buttons().container().appendTo('#master-buttons-container');
    }
    bindSelection('#table-master-unit', 'check-all-master', 'selected-info-master', 'master-buttons-container');
    tableMasterUnit.on('draw', function () {
        updateSelectionUI('#table-master-unit', 'check-all-master', 'selected-info-master', 'master-buttons-container');
    });

    // 3. Filter kustom Live Search untuk Tab 1 & Tab 2
    $.fn.dataTable.ext.search.push(function(settings, data, dataIndex) {
        var trEl = settings.aoData && settings.aoData[dataIndex] ? settings.aoData[dataIndex].nTr : null;
        if (!trEl) return true;
        var row = $(trEl);

        if (settings.nTable.id === 'table-lending-combined') {
            var hostVal   = row.attr('data-hostname') || '';
            var siteVal   = row.attr('data-site') || '';
            var katVal    = row.attr('data-kategori') || '';
            var statusVal = row.attr('data-status') || '';
            var tglMulai  = row.attr('data-tgl-mulai') || '';

            var fUnit   = $('#dropdown-filter-unit-lending').val();
            var fStatus = $('#filter-status-lending-combined').val();
            var fSite   = $('#filter-site-lending-combined').val();
            var fKat    = $('#filter-kategori-lending-combined').val();
            var fStart  = $('#filter-start-date-combined').val();
            var fEnd    = $('#filter-end-date-combined').val();

            if (fUnit && hostVal !== fUnit) return false;
            if (fSite && siteVal !== fSite) return false;
            if (fKat && katVal !== fKat) return false;
            if (fStatus && !statusVal.includes(fStatus)) return false;
            if (fStart && tglMulai && tglMulai < fStart) return false;
            if (fEnd && tglMulai && tglMulai > fEnd) return false;

            return true;
        }

        if (settings.nTable.id === 'table-master-unit') {
            var siteM      = row.attr('data-site') || '';
            var statusM    = row.attr('data-status') || '';
            var kategoriM  = row.attr('data-kategori') || '';
            var frekuensiM = parseInt(row.attr('data-frekuensi') || '0', 10);

            var filterSite      = $('#dt-filter-site').val();
            var filterStatus    = $('#dt-filter-status').val();
            var filterKategori  = $('#dt-filter-kategori').val();
            var filterFrekuensi = $('#dt-filter-frekuensi').val();

            if (filterSite && siteM !== filterSite) return false;
            if (filterStatus && !statusM.includes(filterStatus)) return false;
            if (filterKategori && kategoriM !== filterKategori) return false;

            if (filterFrekuensi) {
                if (filterFrekuensi === '0' && frekuensiM !== 0) return false;
                if (filterFrekuensi === '1-3' && (frekuensiM < 1 || frekuensiM > 3)) return false;
                if (filterFrekuensi === '4+' && frekuensiM < 4) return false;
            }
            return true;
        }

        return true;
    });

    $('.js-live-filter-combined').on('change input', function () {
        window.triggerLiveSearchLending();
    });
    $('#live-search-lending-combined').on('input', function () {
        window.triggerLiveSearchLending();
    });

    $('.js-live-filter-master').on('change input', function () {
        window.triggerLiveSearchMaster();
    });
    $('#live-search-master-unit').on('input', function () {
        window.triggerLiveSearchMaster();
    });

    // Pulihkan tab aktif terakhir setelah auto-refresh
    var savedTab = sessionStorage.getItem('lending_active_tab');
    if (savedTab && (savedTab === 'combined' || savedTab === 'master')) {
        pindahTabLending(savedTab);
    }
});

window.triggerLiveSearchLending = function() {
    if (!tableLendingCombined) return;
    var kw = $('#live-search-lending-combined').val() || '';
    tableLendingCombined.search(kw).draw();
};

window.resetCombinedFilters = function() {
    $('#dropdown-filter-unit-lending, #live-search-lending-combined, #filter-status-lending-combined, #filter-site-lending-combined, #filter-kategori-lending-combined, #filter-start-date-combined, #filter-end-date-combined').val('');
    if (tableLendingCombined) tableLendingCombined.search('').draw();
};

window.triggerLiveSearchMaster = function() {
    if (!tableMasterUnit) return;
    var kw = $('#live-search-master-unit').val() || '';
    tableMasterUnit.search(kw).draw();
};

window.resetMasterUnitFilters = function() {
    $('#live-search-master-unit, #dt-filter-site, #dt-filter-status, #dt-filter-kategori, #dt-filter-frekuensi').val('');
    if (tableMasterUnit) tableMasterUnit.search('').draw();
};

function pindahTabLending(tab) {
    sessionStorage.setItem('lending_active_tab', tab);
    ['combined', 'master'].forEach(function (t) {
        document.getElementById('pane-tab-' + t).classList.toggle('hidden', t !== tab);
        var btn = document.getElementById('tab-btn-' + t);
        if (t === tab) {
            btn.className = 'px-5 py-2.5 font-bold text-xs uppercase tracking-wider border-b-2 border-[#1ab394] text-[#1ab394] bg-white rounded-t cursor-pointer border-x-0 border-t-0 outline-none transition flex items-center gap-2';
        } else {
            btn.className = 'px-5 py-2.5 font-bold text-xs uppercase tracking-wider border-b-2 border-transparent text-gray-400 bg-transparent rounded-t cursor-pointer border-x-0 border-t-0 outline-none transition flex items-center gap-2 hover:text-gray-600';
        }
    });

    if (tab === 'combined' && tableLendingCombined) tableLendingCombined.columns.adjust().draw(false);
    if (tab === 'master' && tableMasterUnit)       tableMasterUnit.columns.adjust().draw(false);
}

window.konfirmasiLepasUnit = function(id, hostname) {
    const safeHost = $('<div>').text(hostname).html();
    window.bukaKonfirmasiLending({
        tipe: 'warning',
        judul: 'Lepas Unit dari Pool Lending',
        pesan: `Apakah Anda yakin ingin melepas perangkat <b>${safeHost}</b> dari Pool Lending?`,
        rincian: [
            `Unit ${hostname} akan dihapus dari daftar Unit Terkunci Khusus Lending.`,
            'Status unit di Master Aset kembali menjadi READY (Siap Distribusi) untuk divisi umum.',
            'Riwayat transaksi peminjaman sebelumnya tetap tersimpan di log audit dan akan otomatis muncul kembali jika unit ditarik lagi ke Lending Pool.',
            'Tindakan dicatat ke Activity Log atas nama Anda.'
        ],
        catatan: 'Gunakan hanya bila unit tidak lagi dialokasikan khusus sebagai perangkat pinjaman.',
        teksTombol: 'Ya, Lepaskan Unit',
        onConfirm: () => {
            fetch('{{ url("lending/unit-master/lepas") }}/' + encodeURIComponent(id), {
                method: 'DELETE',
                headers: {
                    'X-CSRF-TOKEN': '{{ csrf_token() }}',
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json'
                }
            })
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    if (tableMasterUnit) {
                        const tr = $(`#table-master-unit tbody tr`).filter(function() {
                            return $(this).find(`input.row-check[value="${id}"]`).length > 0;
                        });
                        tableMasterUnit.row(tr).remove().draw(false);
                    }

                    $(`#dropdown-filter-unit-lending option[value="${hostname.toUpperCase()}"]`).remove();

                    if (typeof window.hapusUnitDariPoolModal === 'function') {
                        window.hapusUnitDariPoolModal(id);
                    }
                    window.showLendingToast('success', data.message || `Unit [${hostname}] berhasil dilepas ke Master Aset.`);
                    window.autoRefreshLendingData(900);
                } else {
                    window.showLendingToast('error', data.message || 'Gagal melepas unit.');
                }
            })
            .catch(err => {
                console.error(err);
                window.showLendingToast('error', 'Terjadi kendala jaringan saat melepas unit.');
            });
        }
    });
};

window.tambahkanUnitKeTableMaster = function(u) {
    const dropdownTab1 = document.getElementById('dropdown-filter-unit-lending');
    if (dropdownTab1) {
        const optText = `${u.hostname} (${(u.site || 'NO-SITE').toUpperCase()})`;
        const newOpt1 = new Option(optText, u.hostname.toUpperCase());
        dropdownTab1.appendChild(newOpt1);
    }

    if (!tableMasterUnit) return;

    const totalPinjam = parseInt(u.total_dipinjam ?? 0, 10) || 0;
    const siteText = (u.site || 'BELUM DILABELI').toUpperCase();
    const siteBadgeClass = u.site === 'factory' ? 'bg-orange-100 text-orange-800 border-orange-200' : (u.site === 'graha' ? 'bg-blue-100 text-blue-800 border-blue-200' : 'bg-gray-100 text-gray-600 border-gray-200');

    const rowNode = tableMasterUnit.row.add([
        `<input type="checkbox" class="row-check" value="${u.id}">`,
        `<div class="space-y-1">
            <div><span class="px-2 py-0.5 rounded text-[9px] font-bold border block ${siteBadgeClass}">${siteText}</span></div>
            <div><span class="px-2 py-0.5 rounded text-[9px] font-bold uppercase inline-block ${u.kategori_perangkat === 'laptop' ? 'bg-blue-100 text-blue-800' : 'bg-emerald-100 text-emerald-800'}">${u.kategori_perangkat}</span></div>
        </div>`,
        `<div class="text-left"><b class="block text-xs text-[#1ab394] font-mono">${u.hostname}</b><span class="text-[11px] text-gray-700 font-semibold">${u.brand || ''} ${u.tipe || ''}</span></div>`,
        `<div class="space-y-0.5 font-mono text-[10px] text-gray-500 text-left"><div>No: <b class="text-gray-700">${u.no_aset || '—'}</b></div><div>SAP: <b class="text-gray-700">${u.no_sap || '—'}</b></div><div>Garansi: <b class="text-gray-700">${u.nomor_garansi || '—'}</b></div></div>`,
        `<div class="space-y-0.5 font-mono text-[10px] text-gray-500 text-left"><div><b class="text-gray-700">Proc:</b> ${u.processor || '—'} | <b class="text-gray-700">RAM:</b> ${u.ram || '—'}</div><div><b class="text-gray-700">Storage:</b> ${u.storage || '—'} | <b class="text-gray-700">OS:</b> ${u.os || '—'}</div></div>`,
        `<span class="inline-block bg-teal-50 border border-teal-200 text-teal-800 font-bold px-2 py-0.5 rounded text-xs font-mono">${totalPinjam}&times;</span>`,
        `<span class="text-white px-2 py-0.5 rounded-sm text-[9px] font-bold uppercase tracking-wide inline-block shadow-3xs" style="background-color:#1ab394;">READY</span>`,
        `<div class="flex flex-col gap-1 items-center justify-center w-full max-w-[125px] mx-auto">
            <button type="button" onclick="window.bukaModalUbahSite(${u.id}, '${u.hostname}', '${u.site}')" class="w-full bg-white border border-gray-300 text-gray-700 hover:bg-gray-50 px-1.5 py-1 rounded text-[9px] font-bold cursor-pointer shadow-3xs transition">
                <i class="fa fa-map-marker text-teal-600"></i> Ubah Site
            </button>
            <button type="button" onclick="window.konfirmasiLepasUnit(${u.id}, '${u.hostname}')" class="w-full bg-white text-[#ed5565] border border-[#ed5565] p-1 rounded text-[9px] hover:bg-[#ed5565] hover:text-white cursor-pointer font-bold transition shadow-sm">
                <i class="fa fa-unlock"></i> Lepas
            </button>
        </div>`
    ]).draw(false).node();

    $(rowNode).attr('data-site', siteText)
             .attr('data-hostname', u.hostname.toUpperCase())
             .attr('data-status', 'READY')
             .attr('data-kategori', (u.kategori_perangkat || '').toUpperCase())
             .attr('data-frekuensi', totalPinjam);

    // Paksa rata kiri pada kolom 3, 4, 5 untuk sel yang baru di-render
    $(rowNode).find('td:nth-child(3), td:nth-child(4), td:nth-child(5)').addClass('col-left').css('text-align', 'left');
};

window.konfirmasiBatalPeminjaman = function(id, hostname) {
    const safeHost = $('<div>').text(hostname).html();
    window.bukaKonfirmasiLending({
        tipe: 'danger',
        judul: 'Batalkan Transaksi Peminjaman',
        pesan: `Batalkan transaksi peminjaman aktif untuk unit <b>${safeHost}</b>?`,
        rincian: [
            `Transaksi peminjaman unit ${hostname} akan ditandai sebagai DIBATALKAN.`,
            'Unit langsung dikembalikan ke status READY di Lending Pool dan dapat dipinjamkan ulang.',
            'Tindakan pembatalan tidak dapat diurungkan dan akan tercatat di Activity Log.'
        ],
        catatan: 'Gunakan hanya apabila transaksi salah input atau peminjaman batal dilaksanakan.',
        teksTombol: 'Ya, Batalkan Peminjaman',
        onConfirm: () => {
            const form = document.getElementById('form-batal-peminjaman');
            form.action = '{{ url("lending/batal") }}/' + encodeURIComponent(id);
            form.submit();
        }
    });
};
</script>
@endsection