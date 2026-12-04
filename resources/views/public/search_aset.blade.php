@php
    $keyCards = [
        ['id' => 'det-rfid',    'label' => 'Nomor IT (QR / RFID)', 'color' => 'text-[#1ab394] font-black'],
        ['id' => 'det-no-aset', 'label' => 'No. Accounting',       'color' => 'text-gray-900 font-bold'],
        ['id' => 'det-no-sap',  'label' => 'Nomor SAP',            'color' => 'text-gray-800 font-bold'],
        ['id' => 'det-hostname','label' => 'Hostname',             'color' => 'text-emerald-700 font-black'],
    ];

    $tabs = [
        [
            'key'     => 'spek',
            'label'   => 'Spesifikasi',
            'icon'    => 'fa-microchip',
            'type'    => 'grid',
        ],
        [
            'key'     => 'distribusi',
            'label'   => 'Distribusi',
            'icon'    => 'fa-truck',
            'type'    => 'table',
            'empty'   => 'Belum ada riwayat distribusi.',
            'columns' => [
                ['label' => 'Tanggal',    'class' => 'font-mono text-[11px] w-28'],
                ['label' => 'Penerima',   'class' => 'font-bold text-gray-800'],
                ['label' => 'Departemen', 'class' => ''],
                ['label' => 'Lokasi',     'class' => ''],
                ['label' => 'Keterangan', 'class' => 'text-gray-500 italic'],
            ],
        ],
        [
            'key'     => 'peminjaman',
            'label'   => 'Peminjaman',
            'icon'    => 'fa-calendar',
            'type'    => 'table',
            'empty'   => 'Belum ada riwayat peminjaman.',
            'columns' => [
                ['label' => 'Periode Pinjam', 'class' => 'font-mono text-[11px] w-36'],
                ['label' => 'Peminjam',       'class' => 'font-bold text-gray-800'],
                ['label' => 'Departemen',     'class' => ''],
                ['label' => 'Lokasi',         'class' => ''],
                ['label' => 'Keperluan',      'class' => 'text-gray-500'],
            ],
        ],
        [
            'key'     => 'servis',
            'label'   => 'Servis',
            'icon'    => 'fa-wrench',
            'type'    => 'table',
            'empty'   => 'Belum ada riwayat servis.',
            'columns' => [
                ['label' => 'Tanggal',          'class' => 'font-mono text-[11px] w-28'],
                ['label' => 'Pelapor & Woli',   'class' => 'w-44'],
                ['label' => 'Keluhan',          'class' => 'text-gray-700'],
                ['label' => 'Tindakan/Solusi',  'class' => 'text-gray-600'],
                ['label' => 'Status',           'class' => 'text-center w-24'],
            ],
        ],
        [
            'key'     => 'preventif',
            'label'   => 'Preventive',
            'icon'    => 'fa-check-square-o',
            'type'    => 'table',
            'empty'   => 'Belum ada riwayat preventive maintenance.',
            'columns' => [
                ['label' => 'Tanggal',                 'class' => 'font-mono text-[11px] w-28'],
                ['label' => 'Teknisi Pelaksana',       'class' => 'font-bold text-gray-800 w-44'],
                ['label' => 'Catatan Pemeriksaan SOP', 'class' => 'text-gray-600'],
            ],
        ],
        [
            'key'     => 'storage',
            'label'   => 'Storage TS',
            'icon'    => 'fa-cubes',
            'type'    => 'table',
            'empty'   => 'Belum pernah masuk ke Storage TS.',
            'columns' => [
                ['label' => 'Tanggal Masuk', 'class' => 'font-mono text-[11px] w-28'],
                ['label' => 'Alasan',        'class' => 'text-gray-700'],
                ['label' => 'Rak Storage',   'class' => 'font-bold text-emerald-800 font-mono w-28'],
                ['label' => 'Kondisi Fisik', 'class' => 'w-28'],
                ['label' => 'Status Tiket',  'class' => 'text-center w-28'],
            ],
        ],
        [
            'key'     => 'audit',
            'label'   => 'Audit Trail',
            'icon'    => 'fa-history',
            'type'    => 'table',
            'empty'   => 'Belum ada catatan aktivitas audit.',
            'columns' => [
                ['label' => 'Waktu',       'class' => 'font-mono text-[11px] text-gray-500 w-32'],
                ['label' => 'Aktivitas',   'class' => 'font-bold text-[#1ab394] text-[10px] w-36'],
                ['label' => 'Eksekutor',   'class' => 'text-gray-800 font-semibold w-36'],
                ['label' => 'Catatan Log', 'class' => 'text-gray-600'],
            ],
        ],
    ];
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pencarian &amp; Tracking Riwayat Aset IT</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/4.7.0/css/font-awesome.min.css">
    <style>
        .custom-scroll::-webkit-scrollbar { width: 5px; height: 5px; }
        .custom-scroll::-webkit-scrollbar-track { background: #f8fafc; }
        .custom-scroll::-webkit-scrollbar-thumb { background-color: #cbd5e1; border-radius: 4px; }
        .custom-scroll::-webkit-scrollbar-thumb:hover { background-color: #94a3b8; }

        .tab-btn.active {
            color: #1ab394;
            border-bottom: 2px solid #1ab394;
            font-weight: 700;
            background: #ffffff;
        }
        .tab-btn:not(.active) {
            color: #64748b;
            border-bottom: 2px solid transparent;
        }
        .tab-pane { display: none; }
        .tab-pane.active { display: block; }
    </style>
</head>
<body class="bg-[#f3f3f4] min-h-screen flex flex-col justify-between font-sans text-gray-700 antialiased p-4 sm:p-6 space-y-6">

    <div class="max-w-6xl w-full mx-auto space-y-6">

        {{-- ── 1. PAGE HEADER ── --}}
        <div class="bg-white border-l-4 border-l-[#1ab394] border border-[#e7eaec] rounded px-6 py-4 flex flex-col sm:flex-row justify-between items-start sm:items-center gap-3 shadow-xs">
            <div>
                <h2 class="text-lg font-bold text-gray-800 m-0 flex items-center gap-2">
                    <span class="w-8 h-8 rounded-lg bg-[#1ab394] text-white flex items-center justify-center text-sm shadow-xs">
                        <i class="fa fa-search"></i>
                    </span>
                    <span>Tracking Riwayat &amp; Status Perangkat</span>
                </h2>
                <div class="text-xs text-gray-500 font-medium mt-1">
                    Pusat kendali database dan monitoring inventaris logistik terpusat Technical Support PT Wismilak.
                </div>
            </div>
            <div class="flex items-center gap-2">
                <a href="{{ route('public.servis.index') }}" class="text-xs font-semibold text-white bg-[#1ab394] hover:bg-[#18a689] px-3.5 py-1.5 rounded transition shadow-xs flex items-center gap-1.5 no-underline">
                    <i class="fa fa-wrench"></i> Ajukan Servis
                </a>
                <a href="{{ route('login') }}" class="text-xs font-semibold text-gray-700 bg-gray-50 hover:bg-emerald-50 hover:text-[#1ab394] border border-gray-200 px-3 py-1.5 rounded transition shadow-3xs flex items-center gap-1.5 no-underline">
                    <i class="fa fa-shield text-[#1ab394]"></i> Mode: <b class="uppercase text-gray-800 font-mono">Publik</b>
                </a>
            </div>
        </div>

        {{-- ── 2. HERO SEARCH BOX (GRADIENT EMERALD) ── --}}
        <div class="bg-gradient-to-r from-[#1ab394] via-[#16987e] to-[#138e75] rounded-xl shadow-md p-6 sm:p-7 text-white relative overflow-visible">
            <div class="max-w-3xl relative z-10 space-y-3">
                <div class="flex items-center gap-2">
                    <span class="bg-white/20 text-white font-mono text-[10px] font-bold px-2 py-0.5 rounded tracking-wider uppercase border border-white/30">
                        Live Tracking Portal
                    </span>
                </div>
                <h3 class="text-xl font-bold tracking-tight text-white m-0 flex items-center gap-2">
                    <i class="fa fa-qrcode"></i> Cari Identitas / Nomor Perangkat
                </h3>
                <p class="text-xs text-emerald-100 max-w-xl leading-relaxed m-0">
                    Ketik Nomor IT (QR / RFID), Nomor Accounting, SAP, atau Hostname untuk memeriksa spesifikasi lengkap, riwayat servis, serta pemegang unit operasional.
                </p>

                <div class="relative pt-2" id="wrap-search-device">
                    <div class="relative">
                        <input type="text" id="input-pencarian-aset" autocomplete="off"
                               placeholder="Ketik Nomor IT, No Accounting, SAP, atau Hostname..."
                               class="w-full border-2 border-white/60 focus:border-white rounded-lg px-4 py-2.5 pl-9 pr-9 text-xs focus:outline-none bg-white text-gray-800 font-mono font-medium shadow-md">
                        <i class="fa fa-search absolute left-3 top-5 text-gray-400 text-xs pointer-events-none"></i>
                        <span id="spinner-search" class="hidden absolute right-3 top-5 text-[#1ab394] text-xs">
                            <i class="fa fa-spinner fa-spin"></i>
                        </span>
                    </div>

                    {{-- HASIL PENCARIAN DROPDOWN --}}
                    <div id="hasil-pencarian-box" class="hidden absolute left-0 right-0 top-full mt-1.5 border border-gray-200 rounded-lg shadow-2xl max-h-72 overflow-y-auto divide-y divide-gray-100 bg-white text-gray-700 custom-scroll z-50"></div>
                </div>
            </div>
            <i class="fa fa-laptop absolute -right-6 -bottom-8 text-9xl text-white/10 select-none pointer-events-none"></i>
        </div>

        {{-- ALERT JIKA REQUEST GAGAL --}}
        <div id="alert-error-request" class="hidden p-3.5 bg-red-600 text-white rounded text-xs font-bold flex justify-between items-center shadow-xs animate-fadeIn">
            <span><i class="fa fa-times-circle mr-1.5"></i> <span id="alert-error-text">Terjadi kendala saat mengambil data perangkat.</span></span>
            <button type="button" id="btn-close-error" class="bg-transparent border-0 text-white font-bold cursor-pointer text-base leading-none">&times;</button>
        </div>

        {{-- EMPTY STATE SEBELUM PERANGKAT DIPILIH --}}
        <div id="empty-state-search" class="bg-white border border-[#e7eaec] rounded shadow-xs p-12 text-center text-gray-400 flex flex-col items-center justify-center">
            <div class="w-16 h-16 rounded-full bg-emerald-50 text-[#1ab394] border border-emerald-200 flex items-center justify-center text-3xl mb-3 shadow-inner">
                <i class="fa fa-barcode"></i>
            </div>
            <h3 class="text-xs font-bold text-gray-700 uppercase tracking-wider m-0">Belum Ada Perangkat yang Dipilih</h3>
            <p class="text-xs text-gray-400 mt-1 max-w-md m-0">
                Gunakan kolom pencarian hijau di atas untuk menemukan perangkat dan memuat seluruh histori data pergerakannya.
            </p>
        </div>

        {{-- ── 3. CONTAINER DETAIL PERANGKAT & RIWAYAT ── --}}
        <div id="detail-perangkat-box" class="hidden space-y-6">

            {{-- KARTU RINGKASAN IDENTITAS BERAKSENSEN HIJAU --}}
            <div class="bg-white border-2 border-[#1ab394]/40 rounded-xl shadow-xs p-5 sm:p-6 overflow-hidden">
                <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-3 border-b border-emerald-100 pb-4">
                    <div class="flex items-center gap-4">
                        <button type="button" id="btn-zoom-unit" class="w-14 h-14 rounded-lg bg-emerald-50/60 border border-emerald-300 p-1 flex items-center justify-center text-2xl text-[#1ab394] overflow-hidden shadow-3xs hover:border-[#1ab394] transition shrink-0 cursor-pointer focus:outline-none" title="Klik untuk zoom foto/QR">
                            <img id="det-foto-unit" src="" class="w-full h-full object-cover hidden" alt="Foto Unit">
                            <i id="det-icon-unit" class="fa fa-desktop"></i>
                        </button>
                        <div>
                            <div class="flex items-center gap-2">
                                <span id="det-kategori" class="inline-flex items-center gap-1 font-bold text-emerald-800 bg-emerald-100 border border-emerald-200 px-2 py-0.5 rounded text-[10px] uppercase font-mono">
                                    <i class="fa fa-desktop text-[#1ab394] text-[9px]"></i>
                                    <span>HARDWARE</span>
                                </span>
                                <span id="det-pt" class="text-[9px] font-sans font-bold text-teal-800 bg-teal-50 border border-teal-200 px-2 py-0.5 rounded inline-block">
                                    PT Wismilak
                                </span>
                                <span id="det-status-badge" class="font-bold text-[9px] px-2 py-0.5 rounded uppercase font-mono bg-[#1ab394] text-white shadow-3xs">
                                    READY STOCK
                                </span>
                            </div>
                            <h3 id="det-nama-barang" class="text-base font-bold text-gray-800 mt-1 m-0">—</h3>
                            <div class="text-[11px] text-gray-500 font-mono mt-0.5">
                                Serial Number: <span id="det-serial" class="text-gray-700 font-semibold">—</span>
                            </div>
                        </div>
                    </div>

                    <button type="button" id="btn-reset-pencarian" class="bg-gray-100 hover:bg-gray-200 text-gray-700 border border-gray-300 px-3 py-1.5 rounded text-xs font-bold transition shadow-3xs flex items-center gap-1.5 cursor-pointer">
                        <i class="fa fa-refresh text-[#1ab394]"></i> Ganti Perangkat
                    </button>
                </div>

                {{-- 4 KOTAK NOMOR KUNCI BERLATAR HIJAU MUDA --}}
                <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 pt-4">
                    @foreach($keyCards as $card)
                        <div class="bg-emerald-50/40 p-3 rounded-lg border border-emerald-200 shadow-3xs font-mono">
                            <span class="text-[9px] text-emerald-700 uppercase font-bold block mb-0.5">{{ $card['label'] }}</span>
                            <span id="{{ $card['id'] }}" class="text-xs {{ $card['color'] }} block truncate">—</span>
                        </div>
                    @endforeach
                </div>
            </div>

            {{-- PANEL STATUS PEMEGANG & ALOKASI TERAKHIR --}}
            <div class="bg-white border border-[#e7eaec] rounded shadow-xs p-5 sm:p-6">
                <div class="flex items-center justify-between border-b border-gray-100 pb-3 mb-4">
                    <h3 class="text-xs font-bold text-gray-700 uppercase tracking-wider m-0 flex items-center gap-2">
                        <i class="fa fa-user-circle text-[#1ab394]"></i> Status Pemegang &amp; Penempatan Fisik Terakhir
                    </h3>
                    <span class="text-[9px] font-mono text-emerald-700 bg-emerald-50 px-2 py-0.5 rounded border border-emerald-200 font-bold">
                        Verified Position
                    </span>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 text-xs">
                    <div class="bg-gray-50/70 p-3 rounded border border-gray-200 space-y-1">
                        <span class="text-[10px] text-gray-400 uppercase font-bold block">Pemegang / PIC Perangkat</span>
                        <div id="det-pemakai" class="font-bold text-gray-900 text-xs leading-tight">—</div>
                        <div class="text-[11px] text-[#1ab394] font-mono flex items-center gap-1 font-bold">
                            <i class="fa fa-phone"></i>
                            <span id="det-kontak-val">—</span>
                        </div>
                    </div>
                    <div class="bg-gray-50/70 p-3 rounded border border-gray-200 space-y-1">
                        <span class="text-[10px] text-gray-400 uppercase font-bold block">Departemen &amp; Divisi</span>
                        <div id="det-departemen" class="font-bold text-gray-900 text-xs leading-tight">—</div>
                    </div>
                    <div class="bg-gray-50/70 p-3 rounded border border-gray-200 space-y-1">
                        <span class="text-[10px] text-gray-400 uppercase font-bold block">Lokasi Gedung / Ruang</span>
                        <div class="font-bold text-gray-900 text-xs flex items-center gap-1.5 leading-tight">
                            <i class="fa fa-map-marker text-[#1ab394]"></i>
                            <span id="det-lokasi-text">—</span>
                        </div>
                    </div>
                </div>
            </div>

            {{-- ── 4. TAB HISTORI & AUDIT TRAIL LENGKAP ── --}}
            <div class="bg-white border border-[#e7eaec] rounded shadow-xs p-5 sm:p-6 overflow-hidden">
                <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-2 mb-4 border-b border-gray-100 pb-3">
                    <h3 class="text-xs font-bold text-gray-700 uppercase tracking-wider m-0 flex items-center gap-2">
                        <i class="fa fa-history text-[#1ab394]"></i> Riwayat &amp; Spesifikasi Lengkap Perangkat
                    </h3>
                </div>

                {{-- TAB BUTTONS --}}
                <div class="flex border-b border-gray-200 gap-1 overflow-x-auto custom-scroll" role="tablist">
                    @foreach($tabs as $idx =>$t)
                        <button type="button" 
                                role="tab"
                                data-tab="{{ $t['key'] }}"
                                id="tab-btn-{{ $t['key'] }}" 
                                class="tab-btn {{ $idx === 0 ? 'active' : '' }} px-3.5 py-2 text-xs flex items-center gap-1.5 transition whitespace-nowrap cursor-pointer">
                            <i class="fa {{ $t['icon'] }}"></i>
                            <span>{{ $t['label'] }}</span>
                            @if($t['type'] === 'table')
                                (<span id="cnt-{{ $t['key'] }}">0</span>)
                            @endif
                        </button>
                    @endforeach
                </div>

                {{-- TAB PANE 1: SPESIFIKASI GRID --}}
                <div id="pane-spek" class="tab-pane active pt-4" role="tabpanel">
                    <div id="box-spek-list" class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-2.5 text-xs font-mono"></div>
                </div>

                {{-- TAB PANE 2 - 7: TABEL RIWAYAT --}}
                @foreach($tabs as $t)
                    @if($t['type'] === 'table')
                        <div id="pane-{{ $t['key'] }}" class="tab-pane pt-4" role="tabpanel">
                            <div class="border border-gray-200 rounded overflow-x-auto custom-scroll">
                                <table class="w-full text-left text-xs border-collapse">
                                    <thead>
                                        <tr class="bg-gray-100/80 border-b border-gray-200 text-gray-600 font-extrabold uppercase text-[10px] tracking-wider">
                                            @foreach($t['columns'] as $col)
                                                <th class="py-2.5 px-3 {{ $col['class'] }}">{{ $col['label'] }}</th>
                                            @endforeach
                                        </tr>
                                    </thead>
                                    <tbody id="tbody-{{ $t['key'] }}" class="divide-y divide-gray-100 bg-white text-[#676a6c]">
                                        <tr>
                                            <td colspan="{{ count($t['columns']) }}" class="p-6 text-center text-gray-400 bg-gray-50/50 italic text-xs">
                                                {{ $t['empty'] }}
                                            </td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    @endif
                @endforeach
            </div>

        </div>

    </div>

    {{-- FOOTER --}}
    <footer class="text-center py-4 text-xs text-gray-400 border-t border-gray-200 bg-white">
        &copy; {{ date('Y') }} Management Asset &amp; Technical Support System PT Wismilak. All rights reserved.
    </footer>

    {{-- MODAL ZOOM FOTO --}}
    <div id="modal-zoom-foto" class="fixed inset-0 bg-black/80 z-[140] flex items-center justify-center hidden backdrop-blur-xs p-4">
        <div class="bg-white rounded-2xl shadow-2xl max-w-sm w-full p-5 text-center" id="modal-zoom-container">
            <h3 class="text-xs font-black text-gray-700 uppercase tracking-widest text-center m-0 mb-3">PRATINJAU DOKUMENTASI</h3>
            <div class="bg-emerald-50/40 border border-emerald-200 rounded-xl p-2 mb-4">
                <img id="img-target-zoom" src="" class="max-h-72 max-w-full object-contain mx-auto rounded-lg" alt="Foto Unit">
            </div>
            <button type="button" id="btn-close-zoom" class="w-full py-2 bg-gray-100 hover:bg-gray-200 text-gray-800 rounded-lg text-xs font-bold border-0 cursor-pointer transition">
                Tutup Tampilan
            </button>
        </div>
    </div>

    {{-- SCRIPT MODULAR --}}
    <script>
    (function () {
        'use strict';

        const CONFIG = {
            searchUrl: @json(route('public.search_aset.query')),
            detailUrl: '{{ url("public/search-aset/detail") }}',
            debounceDelay: 250,
            minQueryLength: 2,
        };

        const RIWAYAT = {
            distribusi: {
                dataKey: 'riwayat_distribusi',
                emptyMsg: 'Belum ada riwayat distribusi.',
                colSpan: 5,
                renderRow: r => `
                    <tr class="hover:bg-emerald-50/40 transition">
                        <td class="p-2.5 font-mono text-[11px] text-emerald-800 font-bold">${esc(r.tanggal)}</td>
                        <td class="p-2.5 font-bold text-gray-800">${esc(r.penerima)}</td>
                        <td class="p-2.5">${esc(r.departemen)}</td>
                        <td class="p-2.5">${esc(r.lokasi)}</td>
                        <td class="p-2.5 text-gray-500 italic">${esc(r.keterangan)}</td>
                    </tr>`
            },
            peminjaman: {
                dataKey: 'riwayat_peminjaman',
                emptyMsg: 'Belum ada riwayat peminjaman.',
                colSpan: 5,
                renderRow: r => `
                    <tr class="hover:bg-emerald-50/40 transition">
                        <td class="p-2.5 font-mono text-[11px] text-emerald-800 font-bold">${esc(r.tanggal_mulai)} – ${esc(r.tanggal_selesai)}</td>
                        <td class="p-2.5 font-bold text-gray-800">${esc(r.peminjam)}</td>
                        <td class="p-2.5">${esc(r.departemen)}</td>
                        <td class="p-2.5">${esc(r.lokasi)}</td>
                        <td class="p-2.5 text-gray-500">${esc(r.keperluan)}</td>
                    </tr>`
            },
            servis: {
                dataKey: 'riwayat_servis',
                emptyMsg: 'Belum ada riwayat servis.',
                colSpan: 5,
                renderRow: r => `
                    <tr class="hover:bg-emerald-50/40 transition">
                        <td class="p-2.5 font-mono text-[11px]">${esc(r.tanggal)}</td>
                        <td class="p-2.5">
                            <div class="font-bold text-gray-800">${esc(r.pelapor)}</div>
                            <div class="text-[10px] text-amber-700 font-mono">Woli: ${esc(r.no_woli)}</div>
                        </td>
                        <td class="p-2.5 text-gray-700">${esc(r.keluhan)}</td>
                        <td class="p-2.5 text-gray-600">${esc(r.tindakan)}</td>
                        <td class="p-2.5 text-center">
                            <span class="bg-amber-100 text-amber-800 border border-amber-200 font-bold px-2 py-0.5 rounded text-[9px] uppercase font-mono">${esc(r.status)}</span>
                        </td>
                    </tr>`
            },
            preventif: {
                dataKey: 'riwayat_preventif',
                emptyMsg: 'Belum ada riwayat preventive maintenance.',
                colSpan: 3,
                renderRow: r => `
                    <tr class="hover:bg-emerald-50/40 transition">
                        <td class="p-2.5 font-mono text-[11px]">${esc(r.tanggal)}</td>
                        <td class="p-2.5 font-bold text-[#1ab394]">${esc(r.teknisi)}</td>
                        <td class="p-2.5 text-gray-600">${esc(r.catatan)}</td>
                    </tr>`
            },
            storage: {
                dataKey: 'riwayat_storage',
                emptyMsg: 'Belum pernah masuk ke Storage TS.',
                colSpan: 5,
                renderRow: r => `
                    <tr class="hover:bg-emerald-50/40 transition">
                        <td class="p-2.5 font-mono text-[11px]">${esc(r.tanggal)}</td>
                        <td class="p-2.5 text-gray-700">${esc(r.alasan)}</td>
                        <td class="p-2.5 font-bold text-emerald-800 font-mono">${esc(r.lokasi_rak)}</td>
                        <td class="p-2.5"><span class="bg-gray-100 text-gray-700 border border-gray-200 font-bold px-2 py-0.5 rounded text-[9px] font-mono">${esc(r.kondisi_akhir)}</span></td>
                        <td class="p-2.5 text-center"><span class="bg-emerald-100 text-emerald-800 border border-emerald-200 font-bold px-2 py-0.5 rounded text-[9px] font-mono">${esc(r.status)}</span></td>
                    </tr>`
            },
            audit: {
                dataKey: 'audit_logs',
                emptyMsg: 'Belum ada catatan aktivitas audit.',
                colSpan: 4,
                renderRow: r => `
                    <tr class="hover:bg-emerald-50/40 transition">
                        <td class="p-2.5 font-mono text-[11px] text-gray-500">${esc(r.waktu)}</td>
                        <td class="p-2.5 font-bold text-[#1ab394] text-[10px] font-mono">${esc(r.aktivitas)}</td>
                        <td class="p-2.5 text-gray-800 font-semibold">${esc(r.aktor)}</td>
                        <td class="p-2.5 text-gray-600">${esc(r.catatan)}</td>
                    </tr>`
            }
        };

        let searchTimer = null;
        let searchAbortController = null;
        let currentPhotoUrl = '';

        const inputSearch    = document.getElementById('input-pencarian-aset');
        const hasilBox       = document.getElementById('hasil-pencarian-box');
        const spinner        = document.getElementById('spinner-search');
        const wrapSearch     = document.getElementById('wrap-search-device');
        const emptyState     = document.getElementById('empty-state-search');
        const detailBox      = document.getElementById('detail-perangkat-box');
        const errorBanner    = document.getElementById('alert-error-request');
        const errorText      = document.getElementById('alert-error-text');
        const btnCloseError  = document.getElementById('btn-close-error');
        const btnResetSearch = document.getElementById('btn-reset-pencarian');
        const btnZoomUnit    = document.getElementById('btn-zoom-unit');
        const modalZoom      = document.getElementById('modal-zoom-foto');
        const modalContainer = document.getElementById('modal-zoom-container');
        const imgTargetZoom  = document.getElementById('img-target-zoom');
        const btnCloseZoom   = document.getElementById('btn-close-zoom');

        function esc(val) {
            if (val === null || val === undefined || val === '') return '—';
            return String(val)
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;')
                .replace(/'/g, '&#039;');
        }

        function showError(msg) {
            errorText.textContent = msg || 'Terjadi kesalahan sistem saat memuat data.';
            errorBanner.classList.remove('hidden');
        }

        function hideError() {
            errorBanner.classList.add('hidden');
        }

        inputSearch.addEventListener('input', function () {
            clearTimeout(searchTimer);
            hideError();

            const query = this.value.trim();

            if (searchAbortController) {
                searchAbortController.abort();
            }

            if (query.length < CONFIG.minQueryLength) {
                hasilBox.classList.add('hidden');
                hasilBox.innerHTML = '';
                spinner.classList.add('hidden');
                return;
            }

            spinner.classList.remove('hidden');

            searchTimer = setTimeout(() => {
                searchAbortController = new AbortController();

                fetch(`${CONFIG.searchUrl}?q=${encodeURIComponent(query)}`, {
                    signal: searchAbortController.signal
                })
                .then(res => {
                    if (!res.ok) throw new Error(`HTTP ${res.status}`);
                    return res.json();
                })
                .then(data => {
                    spinner.classList.add('hidden');
                    if (!data || data.length === 0) {
                        hasilBox.innerHTML = `
                            <div class="p-4 text-xs text-gray-400 italic text-center">
                                <i class="fa fa-info-circle text-base text-gray-300 block mb-1"></i>
                                Perangkat tidak ditemukan di database master aset.
                            </div>`;
                    } else {
                        hasilBox.innerHTML = data.map(item => `
                            <div class="p-3 hover:bg-emerald-50/80 cursor-pointer transition flex items-center justify-between gap-3 search-item-row"
                                 data-id="${item.id}">
                                <div class="flex items-center gap-2.5 min-w-0 pointer-events-none">
                                    <div class="w-9 h-9 rounded bg-emerald-100 border border-emerald-300 flex items-center justify-center text-[#1ab394] shrink-0">
                                        <i class="fa fa-barcode text-sm"></i>
                                    </div>
                                    <div class="min-w-0">
                                        <div class="font-mono font-bold text-xs text-emerald-800 truncate">
                                            IT: <span class="bg-emerald-100 text-emerald-900 px-1.5 py-0.5 rounded">${esc(item.rfid_code)}</span> &bull; 
                                            Acc: <span class="text-gray-900 font-bold">${esc(item.no_aset)}</span> &bull; 
                                            SAP: <span class="text-gray-700">${esc(item.no_sap)}</span>
                                        </div>
                                        <div class="text-[11px] text-gray-800 font-semibold truncate mt-0.5">${esc(item.nama_barang)} (${esc(item.hostname)})</div>
                                        <div class="text-[9px] text-gray-400 font-mono truncate">${esc(item.spek_ringkas)}</div>
                                    </div>
                                </div>
                                <div class="text-right shrink-0 pointer-events-none">
                                    <span class="text-[9px] bg-teal-50 text-teal-800 font-bold px-2 py-0.5 rounded border border-teal-200 block mb-0.5">${esc(item.pt_pemilik)}</span>
                                    <span class="text-[8px] text-[#1ab394] font-mono uppercase font-bold">${esc(item.status_aset)}</span>
                                </div>
                            </div>
                        `).join('');
                    }
                    hasilBox.classList.remove('hidden');
                })
                .catch(err => {
                    if (err.name === 'AbortError') return;
                    spinner.classList.add('hidden');
                    hasilBox.classList.add('hidden');
                    showError('Gagal memuat hasil pencarian dari server.');
                });
            }, CONFIG.debounceDelay);
        });

        hasilBox.addEventListener('click', function (e) {
            const row = e.target.closest('.search-item-row');
            if (!row) return;
            const asetId = row.getAttribute('data-id');
            if (asetId) muatDetailPerangkat(asetId);
        });

        function muatDetailPerangkat(asetId) {
            hasilBox.classList.add('hidden');
            inputSearch.value = '';
            hideError();

            fetch(`${CONFIG.detailUrl}/${asetId}`)
                .then(res => {
                    if (!res.ok) throw new Error(`HTTP ${res.status}`);
                    return res.json();
                })
                .then(d => {
                    emptyState.classList.add('hidden');
                    detailBox.classList.remove('hidden');

                    document.getElementById('det-nama-barang').textContent  = d.nama_barang || '—';
                    document.getElementById('det-kategori').textContent     = d.kategori || 'HARDWARE';
                    document.getElementById('det-pt').textContent           = d.pt_pemilik || 'PT Wismilak';
                    document.getElementById('det-status-badge').textContent = d.status || 'READY';
                    document.getElementById('det-hostname').textContent     = d.hostname || '—';
                    document.getElementById('det-serial').textContent       = d.serial_number || '—';

                    document.getElementById('det-rfid').textContent    = d.rfid_code || '—';
                    document.getElementById('det-no-aset').textContent = d.no_aset || '—';
                    document.getElementById('det-no-sap').textContent  = d.no_sap || '—';

                    const imgFoto  = document.getElementById('det-foto-unit');
                    const iconFoto = document.getElementById('det-icon-unit');
                    currentPhotoUrl = d.foto || '';

                    if (currentPhotoUrl) {
                        imgFoto.src = currentPhotoUrl;
                        imgFoto.classList.remove('hidden');
                        iconFoto.classList.add('hidden');
                    } else {
                        imgFoto.src = '';
                        imgFoto.classList.add('hidden');
                        iconFoto.classList.remove('hidden');
                    }

                    document.getElementById('det-pemakai').textContent     = d.pemakai || 'Belum Ditetapkan';
                    document.getElementById('det-kontak-val').textContent  = d.kontak || '—';
                    document.getElementById('det-departemen').textContent  = d.departemen || 'Operasional';
                    document.getElementById('det-lokasi-text').textContent = d.lokasi || 'Gudang / Storage TS';

                    const spekBox = document.getElementById('box-spek-list');
                    const spekKeys = Object.keys(d.spesifikasi || {});
                    if (!spekKeys.length) {
                        spekBox.innerHTML = '<div class="col-span-3 text-gray-400 italic py-4">Spesifikasi teknis belum dicatat.</div>';
                    } else {
                        spekBox.innerHTML = Object.entries(d.spesifikasi).map(([label, val]) => `
                            <div class="bg-emerald-50/30 border border-emerald-200/80 rounded-lg p-2.5 shadow-3xs">
                                <span class="text-[9px] text-emerald-800 uppercase font-bold block">${esc(label)}</span>
                                <span class="text-xs text-gray-800 font-semibold block break-all mt-0.5">${esc(val)}</span>
                            </div>
                        `).join('');
                    }

                    Object.keys(RIWAYAT).forEach(tabKey => {
                        renderRiwayat(tabKey, d);
                    });

                    switchDetailTab('spek');
                    detailBox.scrollIntoView({ behavior: 'smooth', block: 'start' });
                })
                .catch(() => {
                    showError('Gagal memuat detail lengkap perangkat. Pastikan server aktif.');
                });
        }

        function renderRiwayat(tabKey, assetData) {
            const cfg = RIWAYAT[tabKey];
            if (!cfg) return;

            const rows = assetData[cfg.dataKey] || [];
            const countEl = document.getElementById(`cnt-${tabKey}`);
            const tbody   = document.getElementById(`tbody-${tabKey}`);

            if (countEl) countEl.textContent = rows.length;
            if (!tbody) return;

            if (!rows.length) {
                tbody.innerHTML = `<tr><td colspan="${cfg.colSpan}" class="p-6 text-center text-gray-400 bg-gray-50/50 italic text-xs">${cfg.emptyMsg}</td></tr>`;
            } else {
                tbody.innerHTML = rows.map(cfg.renderRow).join('');
            }
        }

        function switchDetailTab(tabKey) {
            document.querySelectorAll('.tab-btn').forEach(b => b.classList.remove('active'));
            document.querySelectorAll('.tab-pane').forEach(p => p.classList.remove('active'));

            const targetBtn  = document.getElementById(`tab-btn-${tabKey}`);
            const targetPane = document.getElementById(`pane-${tabKey}`);

            if (targetBtn && targetPane) {
                targetBtn.classList.add('active');
                targetPane.classList.add('active');
            }
        }

        document.querySelectorAll('.tab-btn').forEach(btn => {
            btn.addEventListener('click', function () {
                const tabKey = this.getAttribute('data-tab');
                if (tabKey) switchDetailTab(tabKey);
            });
        });

        function openPhotoModal() {
            if (!currentPhotoUrl) return;
            imgTargetZoom.src = currentPhotoUrl;
            modalZoom.classList.remove('hidden');
            document.body.style.overflow = 'hidden';
        }

        function closePhotoModal() {
            modalZoom.classList.add('hidden');
            imgTargetZoom.src = '';
            document.body.style.overflow = '';
        }

        btnZoomUnit.addEventListener('click', openPhotoModal);
        btnCloseZoom.addEventListener('click', closePhotoModal);
        modalZoom.addEventListener('click', closePhotoModal);
        modalContainer.addEventListener('click', e => e.stopPropagation());

        btnResetSearch.addEventListener('click', function () {
            detailBox.classList.add('hidden');
            emptyState.classList.remove('hidden');
            inputSearch.value = '';
            inputSearch.focus();
            hideError();
        });

        btnCloseError.addEventListener('click', hideError);

        document.addEventListener('click', function (e) {
            if (!document.getElementById('wrap-search-device').contains(e.target)) {
                hasilBox.classList.add('hidden');
            }
        });

        window.addEventListener('keydown', function (e) {
            if (e.key === 'Escape') {
                if (!modalZoom.classList.contains('hidden')) {
                    closePhotoModal();
                } else if (!hasilBox.classList.contains('hidden')) {
                    hasilBox.classList.add('hidden');
                }
            }
        });

    })();
    </script>
</body>
</html>