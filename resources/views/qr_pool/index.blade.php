@extends('layouts.app')

@section('title', 'QR Pool — Manajemen Nomor IT Aset')

@section('content')
<div class="w-full h-screen overflow-y-auto flex flex-col bg-[#f3f3f4] m-0 p-0" id="main-view-wrapper">

    {{-- ── PAGE HEADER ── --}}
    <div class="bg-white border-b border-[#e7eaec] px-6 py-4 flex flex-col sm:flex-row justify-between sm:items-center gap-3 flex-shrink-0">
        <div>
            <h2 class="text-xl font-light text-gray-700 mb-0.5">
                <i class="fa fa-qrcode text-[#1ab394] mr-1"></i> QR Pool (Nomor IT)
            </h2>
            <div class="text-xs text-gray-400">Generate, cetak label, &amp; kelola stok Nomor IT sebelum digunakan pada pendaftaran aset baru.</div>
        </div>
        <button type="button" onclick="bukaModalGenerate()"
            class="bg-[#1ab394] text-white px-4 py-2 rounded text-xs font-semibold hover:bg-[#18a689] transition shadow-sm border-0 cursor-pointer flex items-center gap-1.5 self-start sm:self-auto">
            <i class="fa fa-plus"></i> Generate Nomor IT
        </button>
    </div>

    {{-- ── TOAST / FLASH ALERTS ── --}}
    <div class="px-6 pt-4 space-y-2 flex-shrink-0">
        @if(session('toast_success'))
            <div class="p-3 bg-[#1ab394] text-white rounded shadow-xs text-xs font-bold flex items-center justify-between animate-fadeIn">
                <div class="flex items-center gap-2">
                    <i class="fa fa-check-circle text-base"></i>
                    <span>{{ session('toast_success') }}</span>
                </div>
                <button type="button" onclick="this.parentElement.remove()" class="bg-transparent border-0 text-white font-bold cursor-pointer text-base">&times;</button>
            </div>
        @endif

        @if(session('toast_error'))
            <div class="p-3.5 bg-[#ed5565] text-white rounded shadow-xs text-xs font-bold flex items-center justify-between animate-fadeIn">
                <div class="flex items-center gap-2">
                    <i class="fa fa-exclamation-triangle text-base shrink-0"></i>
                    <span>{{ session('toast_error') }}</span>
                </div>
                <button type="button" onclick="this.parentElement.remove()" class="bg-transparent border-0 text-white font-bold cursor-pointer text-base">&times;</button>
            </div>
        @endif

        @if(session('toast_warning'))
            <div class="p-3 bg-[#f8ac59] text-white rounded shadow-xs text-xs font-bold flex items-center justify-between animate-fadeIn">
                <div class="flex items-center gap-2">
                    <i class="fa fa-info-circle text-base"></i>
                    <span>{{ session('toast_warning') }}</span>
                </div>
                <button type="button" onclick="this.parentElement.remove()" class="bg-transparent border-0 text-white font-bold cursor-pointer text-base">&times;</button>
            </div>
        @endif

        {{-- Banner Panduan Singkat Operasional --}}
        <div class="bg-blue-50/80 border border-blue-200 rounded p-3 text-xs text-blue-900 flex items-start gap-2.5">
            <i class="fa fa-info-circle text-blue-600 text-base mt-0.5 shrink-0"></i>
            <div class="leading-relaxed">
                <strong class="font-bold">Panduan Penggunaan QR Pool:</strong>
                <span class="text-blue-800">
                    1) Nomor IT berstatus <span class="font-bold text-amber-700 bg-amber-100 px-1.5 py-0.2 rounded">KOSONG</span> siap dipilih Officer saat mendaftarkan aset baru di menu <em>Aset Masuk</em>.
                    2) Nomor yang sudah menempel pada aset otomatis berubah menjadi <span class="font-bold text-emerald-700 bg-emerald-100 px-1.5 py-0.2 rounded">TERISI</span> dan tidak dapat dihapus agar integritas pelacakan fisik terjaga.
                    3) Centang beberapa baris sekaligus untuk mencetak stiker QR ukuran <strong>5×5 cm (PDF)</strong>.
                </span>
            </div>
        </div>
    </div>

    {{-- ── STAT CARDS ── --}}
    <div class="px-6 pt-4 grid grid-cols-1 sm:grid-cols-3 gap-4 flex-shrink-0">

        <div class="bg-white border border-[#e7eaec] rounded p-4 flex items-center gap-3 shadow-sm relative overflow-hidden hover:shadow-md transition-shadow duration-200">
            <div class="absolute inset-y-0 left-0 w-1 bg-[#1ab394] rounded-l"></div>
            <div class="w-11 h-11 rounded-full bg-[#e8f8f5] text-[#1ab394] flex items-center justify-center text-base flex-shrink-0 ml-2">
                <i class="fa fa-qrcode"></i>
            </div>
            <div class="flex-1 min-w-0">
                <div class="text-[10px] font-bold text-gray-400 uppercase tracking-wider">Total Nomor IT</div>
                <div class="text-2xl font-bold text-gray-700 leading-none font-mono">{{ number_format($stats['total'] ?? 0) }}</div>
                <div class="mt-2 h-1 bg-gray-100 rounded-full overflow-hidden">
                    <div class="h-1 bg-[#1ab394] rounded-full" style="width:100%"></div>
                </div>
            </div>
        </div>

        @php
            $total = $stats['total'] ?? 0;
            $kosong = $stats['kosong'] ?? 0;
            $terisi = $stats['terisi'] ?? 0;
            $kosongPct = $total > 0 ? round($kosong / $total * 100) : 0;
            $terisiPct = $total > 0 ? round($terisi / $total * 100) : 0;
        @endphp

        <div class="bg-white border border-[#e7eaec] rounded p-4 flex items-center gap-3 shadow-sm relative overflow-hidden hover:shadow-md transition-shadow duration-200">
            <div class="absolute inset-y-0 left-0 w-1 bg-[#f8ac59] rounded-l"></div>
            <div class="w-11 h-11 rounded-full bg-[#fef9e7] text-[#f8ac59] flex items-center justify-center text-base flex-shrink-0 ml-2">
                <i class="fa fa-clock-o"></i>
            </div>
            <div class="flex-1 min-w-0">
                <div class="text-[10px] font-bold text-gray-400 uppercase tracking-wider">Belum Terisi (Stok Siap Pakai)</div>
                <div class="text-2xl font-bold text-[#f8ac59] leading-none font-mono">{{ number_format($kosong) }}</div>
                <div class="flex justify-between text-[10px] text-gray-400 mt-1.5 mb-1">
                    <span>Tersedia di Form Input</span><span class="font-mono">{{ $kosongPct }}%</span>
                </div>
                <div class="h-1 bg-gray-100 rounded-full overflow-hidden">
                    <div class="h-1 bg-[#f8ac59] rounded-full transition-all duration-700" style="width:{{ $kosongPct }}%"></div>
                </div>
            </div>
        </div>

        <div class="bg-white border border-[#e7eaec] rounded p-4 flex items-center gap-3 shadow-sm relative overflow-hidden hover:shadow-md transition-shadow duration-200">
            <div class="absolute inset-y-0 left-0 w-1 bg-[#1ab394] rounded-l"></div>
            <div class="w-11 h-11 rounded-full bg-[#eafaf1] text-[#1ab394] flex items-center justify-center text-base flex-shrink-0 ml-2">
                <i class="fa fa-check-circle"></i>
            </div>
            <div class="flex-1 min-w-0">
                <div class="text-[10px] font-bold text-gray-400 uppercase tracking-wider">Sudah Terisi (Terikat Aset)</div>
                <div class="text-2xl font-bold text-[#1ab394] leading-none font-mono">{{ number_format($terisi) }}</div>
                <div class="flex justify-between text-[10px] text-gray-400 mt-1.5 mb-1">
                    <span>Linked Master Aset</span><span class="font-mono">{{ $terisiPct }}%</span>
                </div>
                <div class="h-1 bg-gray-100 rounded-full overflow-hidden">
                    <div class="h-1 bg-[#1ab394] rounded-full transition-all duration-700" style="width:{{ $terisiPct }}%"></div>
                </div>
            </div>
        </div>

    </div>

    {{-- ── FILTER PANEL ── --}}
    <div class="px-6 pt-4 flex-shrink-0">
        <div class="bg-white border border-[#e7eaec] rounded p-4 shadow-sm">
            <div class="grid grid-cols-1 sm:grid-cols-4 gap-3 items-end">
                <div class="sm:col-span-2">
                    <label class="block text-[10px] font-bold text-gray-500 uppercase tracking-wider mb-1">Pencarian Live Global</label>
                    <div class="relative">
                        <input type="text" id="live-search-input"
                            placeholder="Ketik Nomor IT, No. SAP aset, nama pembuat, atau catatan batch..."
                            class="w-full border border-gray-300 rounded px-3 py-1.5 text-xs focus:outline-none focus:border-[#1ab394] font-medium pr-8 transition"
                            autocomplete="off">
                        <i class="fa fa-search absolute right-2.5 top-2.5 text-gray-300 text-[11px] pointer-events-none"></i>
                    </div>
                </div>
                <div>
                    <label class="block text-[10px] font-bold text-gray-500 uppercase tracking-wider mb-1">Saring Status</label>
                    <select id="live-filter-status"
                        class="w-full border border-gray-300 rounded px-3 py-1.5 text-xs focus:outline-none focus:border-[#1ab394] bg-white text-gray-600 font-semibold cursor-pointer transition">
                        <option value="">— Semua Status —</option>
                        <option value="kosong">Belum Terisi (Kosong)</option>
                        <option value="terisi">Sudah Terisi (Linked)</option>
                    </select>
                </div>
                <div>
                    <button type="button" onclick="resetLiveFilter()"
                        class="w-full bg-gray-100 text-gray-600 border border-gray-300 px-3 py-1.5 rounded text-xs font-semibold hover:bg-gray-200 cursor-pointer shadow-sm transition flex items-center justify-center gap-1.5">
                        <i class="fa fa-refresh"></i> Reset Filter
                    </button>
                </div>
            </div>
        </div>
    </div>

    {{-- ── DATA TABLE CONTAINER ── --}}
    <div class="p-6 flex-1">
        <div class="bg-white border border-[#e7eaec] rounded shadow-sm mb-8 overflow-hidden">

            {{-- Table Header --}}
            <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-3 px-5 py-3.5 border-b border-gray-100 bg-white">
                <h3 class="text-xs font-bold text-gray-700 uppercase tracking-wide flex items-center gap-2 m-0">
                    <i class="fa fa-list text-[#1ab394]"></i> Daftar Inventory Nomor IT
                    <span class="bg-gray-100 border border-gray-200 text-gray-500 font-mono px-2 py-0.5 rounded text-[10px]" id="total-visible-count">{{ count($qrList) }}</span>
                </h3>
                <div class="flex items-center gap-1.5 flex-wrap">
                    <select id="dt-page-length" onchange="ubahJumlahBaris(this.value)"
                        title="Atur jumlah baris per halaman"
                        class="bg-white border border-gray-300 text-gray-600 px-2.5 py-1.5 rounded text-xs font-semibold cursor-pointer focus:outline-none focus:border-[#1ab394] transition">
                        <option value="25" selected>25 / hal</option>
                        <option value="50">50 / hal</option>
                        <option value="100">100 / hal</option>
                        <option value="250">250 / hal</option>
                        <option value="-1">Semua</option>
                    </select>
                    <div id="dt-buttons-container-pool" class="flex flex-wrap gap-1"></div>
                    <button type="button" id="btnDownloadBatch" onclick="eksekusiDownloadBatch()"
                        title="Cetak stiker QR ukuran 5x5 cm dalam format PDF"
                        class="bg-[#1ab394] text-white px-3 py-1.5 rounded text-xs font-semibold hover:bg-[#18a689] cursor-pointer shadow-sm border-0 hidden transition flex items-center gap-1">
                        <i class="fa fa-print"></i> Cetak PDF (<span id="jumlahDownload">0</span>)
                    </button>
                    @if(in_array(Auth::user()->role, ['supervisor', 'admin']))
                        <button type="button" id="btnHapusBatch" onclick="bukaModalHapusBatch()"
                            title="Hapus permanen Nomor IT berstatus KOSONG yang dipilih"
                            class="bg-[#ed5565] text-white px-3 py-1.5 rounded text-xs font-semibold hover:bg-[#d9534f] cursor-pointer shadow-sm border-0 hidden transition flex items-center gap-1">
                            <i class="fa fa-trash"></i> Hapus Terpilih (<span id="jumlahTerpilih">0</span>)
                        </button>
                    @endif
                </div>
            </div>

            {{-- Select-all bar --}}
            <div class="flex flex-wrap items-center gap-2 px-5 py-2 bg-gray-50 border-b border-gray-200 text-xs text-gray-600">
                <input type="checkbox" id="checkAll" onchange="toggleSemuaCheck(this)" class="cursor-pointer m-0 w-3.5 h-3.5">
                <label for="checkAll" class="cursor-pointer font-semibold select-none m-0">Pilih semua item di halaman ini</label>
                <span id="batch-delete-hint" class="hidden text-[10px] text-amber-700 bg-amber-50 border border-amber-200 px-2 py-0.5 rounded font-medium">
                    <i class="fa fa-info-circle"></i> Tombol Hapus Batch disembunyikan karena pilihan mengandung Nomor IT berstatus <strong>TERISI</strong>.
                </span>
                <span class="ml-auto text-[10px] text-gray-500 font-semibold" id="selected-hint"></span>
            </div>

            <div class="overflow-x-auto">
                <table id="table-qr-pool" class="w-full text-xs border-collapse" style="width:100%">
                    <thead>
                        <tr class="bg-[#f5f5f6] border-b border-[#e7eaec] text-[#676a6c] font-bold uppercase tracking-wider text-[10px]">
                            <th class="p-2.5 text-center" style="width:40px;"><i class="fa fa-check-square-o text-gray-300"></i></th>
                            <th class="p-2.5 text-center" style="width:64px;">QR</th>
                            <th class="p-2.5 text-center">Nomor IT</th>
                            <th class="p-2.5 text-center">Status &amp; Tautan Aset</th>
                            <th class="p-2.5 text-center">Catatan / Label Batch</th>
                            <th class="p-2.5 text-center">Dibuat Oleh</th>
                            <th class="p-2.5 text-center leading-tight">Tanggal Generate</th>
                            <th class="p-2.5 text-center">Aksi Logistik</th>
                        </tr>
                    </thead>
                    <tbody class="text-[#676a6c]">
                        @foreach($qrList as $qr)
                            @php
                                $statusLabel = strtolower(trim($qr->status));
                                $isTerisi    = $statusLabel === 'terisi';
                                $searchBlob  = implode(' ', array_map('strtolower', array_filter([
                                    $qr->kode_qr, $qr->catatan, $qr->nama_pembuat, $qr->aset_no_sap ?? ''
                                ])));
                                $qrImageUrl  = "https://api.qrserver.com/v1/create-qr-code/?size=50x50&data=" . urlencode($qr->kode_qr);
                                $qrZoomUrl   = "https://api.qrserver.com/v1/create-qr-code/?size=250x250&data=" . urlencode($qr->kode_qr);
                            @endphp
                            <tr class="border-b border-[#e7eaec] hover:bg-[#f9fafb] transition-colors duration-100"
                                data-status="{{ $statusLabel }}"
                                data-search="{{ $searchBlob }}">

                                {{-- Checkbox --}}
                                <td class="p-2.5 text-center">
                                    <input type="checkbox" class="qr-check cursor-pointer w-3.5 h-3.5 m-0 align-middle"
                                        value="{{ $qr->id }}" data-status="{{ $statusLabel }}" onchange="updateBatchBtn()">
                                </td>

                                {{-- QR Thumbnail --}}
                                <td class="p-2 text-center">
                                    <div class="inline-block p-1 bg-white border border-gray-200 rounded shadow-3xs cursor-zoom-in hover:border-[#1ab394] hover:shadow-sm transition"
                                         title="Klik untuk memperbesar QR Code"
                                         onclick="showPhotoZoom('{{ $qrZoomUrl }}', 'Nomor IT: {{ $qr->kode_qr }}')">
                                        <img src="{{ $qrImageUrl }}" class="w-11 h-11 block select-none" alt="QR" loading="lazy">
                                    </div>
                                </td>

                                {{-- Nomor IT --}}
                                <td class="p-2.5 text-center">
                                    <span class="bg-gray-100 border border-gray-200 rounded px-2 py-1 text-[11px] font-mono font-bold text-gray-800 tracking-wide inline-block">{{ $qr->kode_qr }}</span>
                                </td>

                                {{-- Status Badge --}}
                                <td class="p-2.5 text-center">
                                    @if($isTerisi)
                                        <div class="inline-flex flex-col items-center gap-0.5">
                                            <span class="inline-flex items-center gap-1 bg-[#e8f8f5] text-[#1ab394] border border-[#b2dfdb] px-2 py-0.5 rounded text-[10px] font-bold tracking-wider">
                                                <i class="fa fa-check-circle text-[9px]"></i> TERISI
                                            </span>
                                            @if(!empty($qr->aset_no_sap))
                                                <span class="text-[9px] font-mono text-gray-500">SAP: {{ $qr->aset_no_sap }}</span>
                                            @endif
                                        </div>
                                    @else
                                        <span class="inline-flex items-center gap-1 bg-[#fef9e7] text-[#e6a23c] border border-[#ffe0a0] px-2 py-0.5 rounded text-[10px] font-bold tracking-wider">
                                            <i class="fa fa-clock-o text-[9px]"></i> KOSONG
                                        </span>
                                    @endif
                                </td>

                                {{-- Catatan --}}
                                <td class="p-2.5 text-center text-gray-500 text-[11px]">
                                    {{ $qr->catatan ?? '—' }}
                                </td>

                                {{-- Pembuat --}}
                                <td class="p-2.5 text-center font-semibold text-gray-700 text-[11px]">
                                    {{ $qr->nama_pembuat ?? '—' }}
                                </td>

                                {{-- Tanggal --}}
                                <td class="p-2.5 text-center text-[10px] text-gray-400 font-mono">
                                    {{ \Carbon\Carbon::parse($qr->generated_at)->format('d M Y') }}<br>
                                    <span class="text-gray-300">{{ \Carbon\Carbon::parse($qr->generated_at)->format('H:i') }}</span>
                                </td>

                                {{-- Aksi --}}
                                <td class="p-2.5 text-center">
                                    @if($isTerisi)
                                        <button type="button"
                                            onclick="bukaModalSpesifikasi('{{ $qr->aset_id }}', '{{ $qr->kode_qr }}')"
                                            class="inline-flex items-center justify-center gap-1 min-w-[110px] bg-white border border-gray-200 text-gray-700 px-2.5 py-1.5 rounded text-[10px] font-bold cursor-pointer hover:bg-gray-50 hover:border-[#1ab394] hover:text-[#1ab394] shadow-3xs transition">
                                            <i class="fa fa-laptop text-[#1ab394]"></i> Lihat Detail
                                        </button>
                                    @else
                                        @if(in_array(Auth::user()->role, ['supervisor', 'admin']))
                                            <button type="button"
                                                onclick="bukaModalHapusSatuan('{{ $qr->id }}', '{{ $qr->kode_qr }}')"
                                                class="inline-flex items-center justify-center gap-1 min-w-[110px] bg-red-50 border border-red-200 text-[#ed5565] px-2.5 py-1.5 rounded text-[10px] font-bold cursor-pointer hover:bg-red-100 shadow-3xs transition">
                                                <i class="fa fa-trash"></i> Hapus
                                            </button>
                                        @else
                                            <span class="text-gray-400 italic text-[10px]" title="Hanya Admin/Supervisor yang dapat menghapus Nomor IT">Siap Pakai</span>
                                        @endif
                                    @endif
                                </td>

                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            {{-- Table footer info --}}
            <div class="px-5 py-2.5 bg-gray-50 border-t border-gray-100 flex items-center justify-between text-[10px] text-gray-400">
                <span id="table-footer-info">Menampilkan {{ count($qrList) }} entri</span>
                <span class="flex items-center gap-3">
                    <span class="flex items-center gap-1"><span class="w-2 h-2 rounded-sm inline-block bg-[#1ab394]"></span> Terisi (Terkunci)</span>
                    <span class="flex items-center gap-1"><span class="w-2 h-2 rounded-sm inline-block bg-[#f8ac59]"></span> Kosong (Tersedia)</span>
                </span>
            </div>
        </div>
    </div>
</div>

{{-- ══ MODAL: GENERATE NOMOR IT ══ --}}
<div id="modalGenerate" class="fixed inset-0 bg-black/60 z-[80] flex items-center justify-center hidden p-4" style="backdrop-filter:blur(2px)">
    <div class="bg-white rounded shadow-lg w-full max-w-2xl max-h-[92vh] overflow-y-auto flex flex-col animate-fadeIn">
        <div class="flex justify-between items-center px-5 py-3.5 border-b border-gray-200 flex-shrink-0 bg-white sticky top-0 z-10">
            <span class="font-bold text-sm text-gray-700 flex items-center gap-1.5">
                <i class="fa fa-qrcode text-[#1ab394]"></i> Generate Nomor IT Baru
            </span>
            <button type="button" class="text-gray-400 hover:text-gray-600 bg-transparent border-0 text-xl cursor-pointer outline-none leading-none" onclick="tutupModal('modalGenerate')">&times;</button>
        </div>

        <div class="p-5 text-xs text-gray-600 overflow-y-auto flex-1">
            {{-- Info Validasi Lintas Jalur --}}
            <div class="bg-amber-50 border border-amber-200 text-amber-900 p-3 rounded mb-4 text-[11px] flex items-start gap-2">
                <i class="fa fa-shield text-amber-600 text-sm mt-0.5 shrink-0"></i>
                <div>
                    <strong class="font-bold block">Validasi Keunikan Otomatis (Lintas Jalur):</strong>
                    Sistem akan menolak pembuatan Nomor IT apabila nomor tersebut sudah terdaftar di <strong>QR Pool</strong> maupun sudah terpakai sebagai <strong>RFID / Nomor IT di Master Aset</strong>.
                </div>
            </div>

            <form method="POST" action="{{ route('qr_pool.store') }}" id="formGenerate" class="m-0">
                @csrf
                <input type="hidden" name="mode" id="inputMode" value="manual">

                {{-- Mode Tabs --}}
                <div class="flex border-b border-gray-200 mb-5">
                    <button type="button" id="tab-manual" onclick="gantiMode('manual')"
                        class="px-4 py-2 font-bold text-xs uppercase tracking-wide border-0 border-b-2 border-[#1ab394] text-[#1ab394] bg-white outline-none cursor-pointer">
                        <i class="fa fa-pencil mr-1"></i> Manual
                    </button>
                    <button type="button" id="tab-range" onclick="gantiMode('range')"
                        class="px-4 py-2 font-bold text-xs uppercase tracking-wide border-0 border-b-2 border-transparent text-gray-400 bg-transparent outline-none cursor-pointer hover:text-gray-600 transition">
                        <i class="fa fa-bars mr-1"></i> Range Otomatis
                    </button>
                    <button type="button" id="tab-campuran" onclick="gantiMode('campuran')"
                        class="px-4 py-2 font-bold text-xs uppercase tracking-wide border-0 border-b-2 border-transparent text-gray-400 bg-transparent outline-none cursor-pointer hover:text-gray-600 transition">
                        <i class="fa fa-random mr-1"></i> Campuran
                    </button>
                </div>

                {{-- Panel Manual --}}
                <div id="panelManual" class="space-y-3">
                    <div>
                        <label class="block font-bold text-gray-600 mb-1.5">Daftar Nomor IT <span class="text-gray-400 font-normal">— satu baris = satu Nomor IT</span></label>
                        <textarea class="w-full border border-gray-300 p-2.5 rounded focus:outline-none focus:border-[#1ab394] font-mono text-[11px] resize-y uppercase" id="kodeManualTextarea" rows="6" placeholder="IT-001&#10;IT-002&#10;1712284120"></textarea>
                        <small class="text-gray-400 block mt-1"><i class="fa fa-lightbulb-o text-amber-500"></i> Tekan <strong>Enter</strong> untuk memisahkan setiap nomor. Huruf kecil otomatis diubah menjadi huruf kapital.</small>
                    </div>
                </div>

                {{-- Panel Range --}}
                <div id="panelRange" class="hidden space-y-3">
                    <label class="block font-bold text-gray-600 mb-1.5">Konfigurasi Range Nomor IT Otomatis</label>
                    <div class="grid grid-cols-4 gap-1.5 text-[10px] text-gray-400 font-bold uppercase px-0.5 mb-0.5">
                        <span>Dari Nomor</span><span>Sampai Nomor</span><span>Jumlah Digit (Pad)</span><span>Aksi</span>
                    </div>
                    <div id="containerRangeOnly" class="space-y-2">
                        <div class="grid grid-cols-4 gap-2 items-center range-row">
                            <input type="number" class="w-full border border-gray-300 px-2 py-1.5 rounded input-dari text-xs focus:outline-none focus:border-[#1ab394]" placeholder="Mis: 1" min="1">
                            <input type="number" class="w-full border border-gray-300 px-2 py-1.5 rounded input-sampai text-xs focus:outline-none focus:border-[#1ab394]" placeholder="Mis: 100" min="1">
                            <input type="number" class="w-full border border-gray-300 px-2 py-1.5 rounded input-padding text-xs focus:outline-none focus:border-[#1ab394]" placeholder="Pad (3)" min="1" max="10" value="3">
                            <button type="button" class="bg-gray-100 text-gray-400 px-2 py-1.5 rounded border border-gray-200 cursor-not-allowed text-center text-xs" disabled><i class="fa fa-trash"></i></button>
                        </div>
                    </div>
                    <small class="text-gray-400 block">
                        <i class="fa fa-info-circle"></i> <strong>Jumlah Digit (Pad)</strong> menambahkan angka nol di depan. Contoh: Dari <code>1</code> sampai <code>5</code> dengan Pad <code>4</code> menghasilkan <code>0001, 0002, 0003, 0004, 0005</code>. Maksimal 1.000 nomor per baris range.
                    </small>
                    <button type="button" class="bg-white border border-gray-300 text-gray-600 px-3 py-1.5 rounded text-xs font-semibold hover:bg-gray-50 cursor-pointer shadow-3xs transition flex items-center gap-1" onclick="tambahRowRange('containerRangeOnly')">
                        <i class="fa fa-plus"></i> Tambah Baris Range
                    </button>
                    <div class="bg-gray-50 border border-dashed border-gray-200 rounded p-3 font-mono text-[11px] text-gray-500 shadow-inner" id="rangePreview">
                        <i class="fa fa-info-circle text-gray-300"></i> Preview otomatis muncul saat parameter diisi.
                    </div>
                </div>

                {{-- Panel Campuran --}}
                <div id="panelCampuran" class="hidden space-y-4">
                    <div>
                        <label class="block font-bold text-gray-600 mb-1.5">Nomor IT Manual <span class="text-gray-400 font-normal">(opsional — satu nomor per baris)</span></label>
                        <textarea class="w-full border border-gray-300 p-2.5 rounded focus:outline-none focus:border-[#1ab394] font-mono text-[11px] resize-y uppercase" id="kodeManualTextareaCampuran" rows="3" placeholder="IT-KHUSUS-01&#10;IT-KHUSUS-02"></textarea>
                    </div>
                    <div class="relative border-t border-gray-200 pt-4">
                        <span class="absolute -top-2.5 left-1/2 -translate-x-1/2 bg-white px-2 text-[10px] text-gray-400 font-bold uppercase tracking-wider">dan / atau</span>
                    </div>
                    <div>
                        <label class="block font-bold text-gray-600 mb-1.5">Range Nomor Otomatis <span class="text-gray-400 font-normal">(opsional)</span></label>
                        <div class="grid grid-cols-4 gap-1.5 text-[10px] text-gray-400 font-bold uppercase px-0.5 mb-1">
                            <span>Dari</span><span>Sampai</span><span>Digit (Pad)</span><span>Aksi</span>
                        </div>
                        <div id="containerRangeCampuran" class="space-y-2">
                            <div class="grid grid-cols-4 gap-2 items-center range-row">
                                <input type="number" class="w-full border border-gray-300 px-2 py-1.5 rounded input-dari text-xs focus:outline-none focus:border-[#1ab394]" placeholder="1" min="1">
                                <input type="number" class="w-full border border-gray-300 px-2 py-1.5 rounded input-sampai text-xs focus:outline-none focus:border-[#1ab394]" placeholder="50" min="1">
                                <input type="number" class="w-full border border-gray-300 px-2 py-1.5 rounded input-padding text-xs focus:outline-none focus:border-[#1ab394]" placeholder="3" min="1" max="10" value="3">
                                <button type="button" class="bg-gray-100 text-gray-400 px-2 py-1.5 rounded border border-gray-200 cursor-not-allowed text-xs" disabled><i class="fa fa-trash"></i></button>
                            </div>
                        </div>
                        <button type="button" class="bg-white border border-gray-300 text-gray-600 px-3 py-1.5 rounded text-xs font-semibold hover:bg-gray-50 cursor-pointer shadow-3xs transition mt-2 flex items-center gap-1" onclick="tambahRowRange('containerRangeCampuran')">
                            <i class="fa fa-plus"></i> Tambah Baris Range
                        </button>
                        <div class="bg-gray-50 border border-dashed border-gray-200 rounded p-3 font-mono text-[11px] text-gray-500 mt-2 shadow-inner" id="rangePreviewC">
                            <i class="fa fa-info-circle text-gray-300"></i> Preview otomatis muncul saat parameter diisi.
                        </div>
                    </div>
                </div>

                {{-- Catatan Batch --}}
                <div class="border-t border-gray-100 pt-4 mt-4">
                    <label class="block font-bold text-gray-600 mb-1.5"><i class="fa fa-tag mr-1 text-gray-400"></i> Catatan / Label Batch <span class="text-gray-400 font-normal">(opsional — membantu pencarian kelompok stiker)</span></label>
                    <input type="text" name="catatan" value="{{ old('catatan') }}" class="w-full border border-gray-300 p-2.5 rounded focus:outline-none focus:border-[#1ab394] text-xs" placeholder="Mis: Batch Cetak Stiker Nov 2026 — Pengadaan Laptop">
                </div>

                {{-- Client-side validation alert --}}
                <div id="clientGenerateWarning" class="hidden bg-red-50 border border-red-200 p-3 rounded text-red-700 font-semibold mt-3 text-xs flex items-start gap-2">
                    <i class="fa fa-exclamation-circle text-red-600 text-sm mt-0.5 shrink-0"></i>
                    <span id="clientGenerateWarningText"></span>
                </div>

                @if($errors->any())
                    <div class="bg-red-50 border border-red-200 p-3 rounded text-red-700 font-semibold mt-3 space-y-1 text-xs">
                        @foreach($errors->all() as $error)
                            <div class="flex items-start gap-1.5">
                                <i class="fa fa-exclamation-circle text-red-600 mt-0.5 shrink-0"></i>
                                <span>{{ $error }}</span>
                            </div>
                        @endforeach
                    </div>
                @endif
            </form>
        </div>

        <div class="bg-gray-50 px-5 py-3 border-t border-gray-200 flex justify-end gap-2 rounded-b flex-shrink-0 sticky bottom-0">
            <button type="button" class="px-4 py-2 bg-white border border-gray-300 rounded font-bold text-gray-600 cursor-pointer hover:bg-gray-50 text-xs transition" onclick="tutupModal('modalGenerate')">Batal</button>
            <button type="button" class="px-4 py-2 bg-[#1ab394] text-white rounded font-bold border-0 cursor-pointer hover:bg-[#18a689] shadow-sm flex items-center gap-1.5 text-xs transition" onclick="prepareSubmit()">
                <i class="fa fa-qrcode"></i> Generate Nomor IT
            </button>
        </div>
    </div>
</div>

{{-- ══ MODAL: HAPUS SATUAN ══ --}}
<div id="modalHapusSatuan" class="fixed inset-0 bg-black/60 z-[90] flex items-center justify-center hidden p-4" style="backdrop-filter:blur(2px)">
    <div class="bg-white rounded shadow-lg w-full max-w-sm overflow-hidden animate-fadeIn">
        <div class="bg-[#ed5565] px-4 py-3 flex justify-between items-center text-white font-bold text-xs tracking-wider uppercase">
            <span><i class="fa fa-exclamation-triangle mr-1"></i> Konfirmasi Penghapusan</span>
            <button type="button" class="text-white bg-transparent border-0 text-xl cursor-pointer outline-none leading-none" onclick="tutupModal('modalHapusSatuan')">&times;</button>
        </div>
        <div class="p-5 text-xs text-gray-600 space-y-2.5">
            <div class="bg-red-50 border border-red-200 text-red-700 p-3 rounded font-medium leading-relaxed">
                <strong>PERINGATAN PERMANEN:</strong> Menghapus Nomor IT
                <span id="labelKodeSatuan" class="font-mono font-bold underline bg-white px-1.5 py-0.5 border border-red-300 rounded mx-0.5 text-red-800"></span>
                akan menghapus kode tersebut secara permanen dari QR Pool.
            </div>
            <p class="text-[11px] text-gray-500 m-0">
                Pastikan stiker fisik dengan nomor ini belum ditempelkan pada perangkat keras apa pun.
            </p>
        </div>
        <form id="formHapusSatuan" method="POST" class="m-0">
            @csrf @method('DELETE')
            <div class="bg-gray-50 px-4 py-3 border-t border-gray-200 flex justify-end gap-2">
                <button type="button" class="px-3 py-1.5 bg-white border border-gray-300 rounded font-bold text-gray-600 cursor-pointer text-xs hover:bg-gray-50 transition" onclick="tutupModal('modalHapusSatuan')">Batal</button>
                <button type="submit" class="px-3 py-1.5 bg-[#ed5565] text-white rounded font-bold border-0 cursor-pointer hover:bg-[#d9534f] text-xs transition flex items-center gap-1">
                    <i class="fa fa-trash"></i> Ya, Hapus Permanen
                </button>
            </div>
        </form>
    </div>
</div>

{{-- ══ MODAL: HAPUS BATCH ══ --}}
<div id="modalHapusBatch" class="fixed inset-0 bg-black/60 z-[90] flex items-center justify-center hidden p-4" style="backdrop-filter:blur(2px)">
    <div class="bg-white rounded shadow-lg w-full max-w-sm overflow-hidden animate-fadeIn">
        <div class="bg-[#ed5565] px-4 py-3 flex justify-between items-center text-white font-bold text-xs tracking-wider uppercase">
            <span><i class="fa fa-exclamation-triangle mr-1"></i> Penghapusan Massal Data</span>
            <button type="button" class="text-white bg-transparent border-0 text-xl cursor-pointer outline-none leading-none" onclick="tutupModal('modalHapusBatch')">&times;</button>
        </div>
        <div class="p-5 text-xs text-gray-600 space-y-2.5">
            <div class="bg-red-50 border border-red-200 text-red-700 p-3 rounded font-medium leading-relaxed">
                <strong>PERINGATAN OPERASIONAL:</strong> Anda akan menghapus secara permanen sejumlah
                <strong id="labelJumlahBatch" class="underline font-mono text-red-800">0</strong> Nomor IT terpilih dari database pool.
            </div>
            <p class="text-[11px] text-gray-500 m-0">
                Tindakan ini tidak dapat dibatalkan dan akan tercatat di log audit sistem.
            </p>
        </div>
        <div class="bg-gray-50 px-4 py-3 border-t border-gray-200 flex justify-end gap-2">
            <button type="button" class="px-3 py-1.5 bg-white border border-gray-300 rounded font-bold text-gray-600 cursor-pointer text-xs hover:bg-gray-50 transition" onclick="tutupModal('modalHapusBatch')">Batal</button>
            <button type="button" class="px-3 py-1.5 bg-[#ed5565] text-white rounded font-bold border-0 cursor-pointer hover:bg-[#d9534f] text-xs transition flex items-center gap-1" onclick="eksekusiHapusBatch()">
                <i class="fa fa-trash"></i> Ya, Hapus Semua
            </button>
        </div>
    </div>
</div>

{{-- ══ MODAL: SPESIFIKASI ASET ══ --}}
<div id="modal-spesifikasi-aset" class="fixed inset-0 bg-black/60 z-[100] flex items-center justify-center hidden p-4 animate-fadeIn" style="backdrop-filter:blur(2px)">
    <div class="bg-white rounded shadow-2xl w-full max-w-md overflow-hidden flex flex-col max-h-[88vh]">
        <div class="bg-[#1ab394] px-4 py-3 text-white flex justify-between items-center flex-shrink-0">
            <h4 class="text-xs font-bold m-0 uppercase tracking-wider"><i class="fa fa-laptop mr-1"></i> Rincian Spesifikasi Perangkat</h4>
            <button type="button" onclick="tutupModal('modal-spesifikasi-aset')" class="border-0 bg-transparent text-white text-xl cursor-pointer outline-none leading-none">&times;</button>
        </div>
        <div class="p-5 flex-1 overflow-y-auto bg-white">
            {{-- QR Identity --}}
            <div class="flex items-center gap-3 mb-4 p-3 bg-[#f0faf8] border border-[#c3ece5] rounded">
                <div class="w-10 h-10 bg-white border border-[#c3ece5] rounded flex items-center justify-center flex-shrink-0">
                    <i class="fa fa-qrcode text-[#1ab394] text-xl"></i>
                </div>
                <div>
                    <div class="text-[9px] font-bold text-[#1ab394] uppercase tracking-wider mb-0.5">Identitas Nomor IT Terikat</div>
                    <span id="lbl-spec-qrcode" class="font-mono font-bold text-[#1c84c6] text-xs">-</span>
                </div>
            </div>
            <div id="spec-hardware-grid" class="grid grid-cols-2 gap-x-4 gap-y-3 text-[11px]">
                {{-- Di-inject via AJAX --}}
            </div>
        </div>
        <div class="bg-gray-50 px-4 py-3 border-t border-gray-200 flex justify-end flex-shrink-0">
            <button type="button" onclick="tutupModal('modal-spesifikasi-aset')" class="px-3 py-1.5 bg-white border border-gray-300 rounded text-gray-600 font-bold text-[11px] shadow-3xs cursor-pointer hover:bg-gray-100 transition">
                Tutup Pratinjau
            </button>
        </div>
    </div>
</div>

{{-- ══ MODAL: ZOOM QR CODE ══ --}}
<div id="qr-zoom-modal" class="fixed inset-0 bg-black/70 z-[110] flex items-center justify-center hidden p-4" onclick="hidePhotoZoom()" style="backdrop-filter:blur(4px)">
    <div class="bg-white rounded-xl shadow-2xl w-full max-w-xs p-5 text-center flex flex-col items-center gap-4 border border-gray-100 animate-fadeIn" onclick="event.stopPropagation()">
        <div id="zoom-title-teks" class="text-gray-700 font-bold text-xs uppercase tracking-wider w-full text-center pb-3 border-b border-gray-100">PRATINJAU QR CODE</div>
        <div class="w-full aspect-square bg-gray-50 border border-gray-100 rounded-lg overflow-hidden flex items-center justify-center p-4 shadow-inner">
            <img id="qr-zoom-img" class="max-w-full max-h-full object-contain select-none" alt="QR Zoom">
        </div>
        <p class="text-[10px] text-gray-400 m-0">Gunakan kamera HP atau barcode scanner untuk menguji keterbacaan QR.</p>
        <button type="button" onclick="hidePhotoZoom()" class="w-full bg-gray-100 hover:bg-gray-200 text-gray-700 font-bold py-2.5 rounded-lg text-xs transition border-0 outline-none cursor-pointer">
            Tutup Tampilan
        </button>
    </div>
</div>

{{-- Hidden forms --}}
<form method="POST" action="{{ route('qr_pool.destroyBatch') }}" id="formHapusBatch">
    @csrf @method('DELETE')
    <div id="hiddenBatchIds"></div>
</form>
<form method="POST" action="{{ route('qr_pool.downloadPdf') }}" id="formDownloadBatch" target="_blank">
    @csrf
    <div id="hiddenDownloadIds"></div>
</form>

{{-- Dependencies --}}
<link rel="stylesheet" href="https://cdn.datatables.net/1.13.11/css/jquery.dataTables.min.css">
<link rel="stylesheet" href="https://cdn.datatables.net/buttons/2.4.2/css/buttons.dataTables.min.css">
<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdn.datatables.net/1.13.11/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/buttons/2.4.2/js/dataTables.buttons.min.js"></script>
<script src="https://cdn.datatables.net/buttons/2.4.2/js/buttons.html5.min.js"></script>

<script>
// ── Helpers ──
function bukaModal(id) {
    document.getElementById(id).classList.remove('hidden');
    document.body.style.overflow = 'hidden';
}
function tutupModal(id) {
    document.getElementById(id).classList.add('hidden');
    document.body.style.overflow = '';
}
function showPhotoZoom(imgUrl, textTitle) {
    document.getElementById('qr-zoom-img').src = imgUrl;
    document.getElementById('zoom-title-teks').innerText = textTitle;
    bukaModal('qr-zoom-modal');
}
function hidePhotoZoom() { tutupModal('qr-zoom-modal'); }

// Close modal on ESC
document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') {
        ['modalGenerate','modalHapusSatuan','modalHapusBatch','modal-spesifikasi-aset','qr-zoom-modal'].forEach(function(id) {
            tutupModal(id);
        });
    }
});

var tableQrPool = null;

$(document).ready(function () {

    // DataTables live filter plugin
    $.fn.dataTable.ext.search.push(function (settings, searchData, dataIndex) {
        var row = settings.aoData[dataIndex].nTr;
        if (!row) return true;
        var keyword   = ($('#live-search-input').val() || '').toLowerCase().trim();
        var statusVal = $('#live-filter-status').val() || '';
        var rowSearch = (row.getAttribute('data-search') || '').toLowerCase();
        var rowStatus = row.getAttribute('data-status') || '';
        return (!keyword || rowSearch.indexOf(keyword) !== -1) && (!statusVal || rowStatus === statusVal);
    });

    tableQrPool = $('#table-qr-pool').DataTable({
        dom: 'Brtip',
        ordering: false,
        pageLength: 25,
        lengthChange: false,
        stateSave: false,
        columns: [
            { orderable: false, className: 'dt-center' },
            { orderable: false, className: 'dt-center' },
            { className: 'dt-center' },
            { className: 'dt-center' },
            { className: 'dt-center' },
            { className: 'dt-center' },
            { className: 'dt-center' },
            { orderable: false, className: 'dt-center' }
        ],
        buttons: [
            {
                extend: 'copy',
                text: '<i class="fa fa-copy"></i> Copy',
                className: 'bg-white border border-gray-300 text-gray-600 px-2.5 py-1.5 rounded text-xs font-semibold hover:bg-gray-50 transition'
            },
            {
                extend: 'excel',
                text: '<i class="fa fa-file-excel-o"></i> Excel',
                className: 'bg-white border border-gray-300 text-gray-600 px-2.5 py-1.5 rounded text-xs font-semibold hover:bg-gray-50 transition',
                title: 'Data_Nomor_IT_Pool'
            }
        ],
        language: {
            emptyTable: '<div class="text-center py-10 text-gray-400"><i class="fa fa-qrcode text-3xl block mb-2 opacity-30"></i>Belum ada Nomor IT yang dibuat. Klik tombol <strong>Generate Nomor IT</strong> di pojok kanan atas untuk memulai.</div>',
            zeroRecords: '<div class="text-center py-10 text-gray-400"><i class="fa fa-search text-2xl block mb-2 opacity-30"></i>Data tidak ditemukan untuk kata kunci atau filter status ini.</div>',
            paginate: { previous: '&laquo;', next: '&raquo;' },
            info: 'Menampilkan _START_–_END_ dari _TOTAL_ entri',
            infoEmpty: 'Tidak ada data',
            infoFiltered: '(difilter dari _MAX_ total)'
        },
        initComplete: function () {
            this.api().buttons().container().appendTo('#dt-buttons-container-pool');
        },
        drawCallback: function() {
            var info  = this.api().page.info();
            var start = info.recordsDisplay === 0 ? 0 : info.start + 1;
            $('#table-footer-info').text('Menampilkan ' + start + '–' + info.end + ' dari ' + info.recordsDisplay + ' entri');
            $('#total-visible-count').text(info.recordsDisplay);
            $('#checkAll').prop('checked', false);
        }
    });

    $('#live-search-input').on('input keyup', function () { tableQrPool.draw(); });
    $('#live-filter-status').on('change', function () { tableQrPool.draw(); });

    $(document).on('input', '.range-row input', function() { updatePreviewDinamic(); });
});

function ubahJumlahBaris(len) {
    if (!tableQrPool) return;
    tableQrPool.page.len(parseInt(len, 10)).draw();
}

function resetLiveFilter() {
    $('#live-search-input').val('');
    $('#live-filter-status').val('');
    tableQrPool.draw();
}

function bukaModalGenerate() {
    var warnBox = document.getElementById('clientGenerateWarning');
    if (warnBox) warnBox.classList.add('hidden');
    bukaModal('modalGenerate');
}

function bukaModalHapusSatuan(id, kode) {
    document.getElementById('labelKodeSatuan').textContent = kode;
    document.getElementById('formHapusSatuan').action = '/qr-pool/' + id;
    bukaModal('modalHapusSatuan');
}

function bukaModalHapusBatch() {
    var checked = tableQrPool
        ? tableQrPool.$('.qr-check:checked')
        : $(document.querySelectorAll('.qr-check:checked'));
    if (checked.length === 0) return;
    document.getElementById('labelJumlahBatch').textContent = checked.length;
    bukaModal('modalHapusBatch');
}

function eksekusiHapusBatch() {
    var checked = tableQrPool
        ? tableQrPool.$('.qr-check:checked')
        : $(document.querySelectorAll('.qr-check:checked'));
    var container = document.getElementById('hiddenBatchIds');
    container.innerHTML = '';
    checked.each(function() {
        var inp = document.createElement('input');
        inp.type = 'hidden'; inp.name = 'ids[]'; inp.value = this.value;
        container.appendChild(inp);
    });
    tutupModal('modalHapusBatch');
    document.getElementById('formHapusBatch').submit();
}

function eksekusiDownloadBatch() {
    var checked = tableQrPool
        ? tableQrPool.$('.qr-check:checked')
        : $(document.querySelectorAll('.qr-check:checked'));
    var container = document.getElementById('hiddenDownloadIds');
    container.innerHTML = '';
    checked.each(function() {
        var inp = document.createElement('input');
        inp.type = 'hidden'; inp.name = 'ids[]'; inp.value = this.value;
        container.appendChild(inp);
    });
    document.getElementById('formDownloadBatch').submit();
}

function toggleSemuaCheck(cb) {
    if (tableQrPool) {
        tableQrPool.rows({ page: 'current' }).nodes().to$().find('.qr-check').prop('checked', cb.checked);
    } else {
        document.querySelectorAll('.qr-check').forEach(function(c) { c.checked = cb.checked; });
    }
    updateBatchBtn();
}

function updateBatchBtn() {
    var checked = tableQrPool
        ? tableQrPool.$('.qr-check:checked')
        : $(document.querySelectorAll('.qr-check:checked'));
    var count = checked.length;
    document.getElementById('jumlahTerpilih').textContent = count;
    document.getElementById('jumlahDownload').textContent = count;
    document.getElementById('btnDownloadBatch').classList.toggle('hidden', count === 0);
    document.getElementById('selected-hint').textContent = count > 0 ? count + ' item dipilih' : '';

    var hasTerisi = false;
    checked.each(function() {
        if (this.getAttribute('data-status') !== 'kosong') hasTerisi = true;
    });

    var btnHapusBatch   = document.getElementById('btnHapusBatch');
    var batchDeleteHint = document.getElementById('batch-delete-hint');

    if (btnHapusBatch) {
        btnHapusBatch.classList.toggle('hidden', count === 0 || hasTerisi);
    }
    if (batchDeleteHint) {
        batchDeleteHint.classList.toggle('hidden', !(count > 0 && hasTerisi));
    }
}

function gantiMode(mode) {
    document.getElementById('inputMode').value = mode;
    var warnBox = document.getElementById('clientGenerateWarning');
    if (warnBox) warnBox.classList.add('hidden');

    ['manual', 'range', 'campuran'].forEach(function(m) {
        var tab   = document.getElementById('tab-' + m);
        var panel = document.getElementById('panel' + m.charAt(0).toUpperCase() + m.slice(1));
        if (m === mode) {
            tab.className = tab.className.replace('border-transparent text-gray-400 bg-transparent', 'border-[#1ab394] text-[#1ab394] bg-white');
            panel.classList.remove('hidden');
        } else {
            tab.className = tab.className.replace('border-[#1ab394] text-[#1ab394] bg-white', 'border-transparent text-gray-400 bg-transparent');
            panel.classList.add('hidden');
        }
    });
    updatePreviewDinamic();
}

function tambahRowRange(containerId) {
    var container = document.getElementById(containerId);
    var row = document.createElement('div');
    row.className = 'grid grid-cols-4 gap-2 items-center range-row mt-2';
    row.innerHTML = `
        <input type="number" class="w-full border border-gray-300 px-2 py-1.5 rounded input-dari text-xs focus:outline-none focus:border-[#1ab394]" placeholder="Dari" min="1">
        <input type="number" class="w-full border border-gray-300 px-2 py-1.5 rounded input-sampai text-xs focus:outline-none focus:border-[#1ab394]" placeholder="Sampai" min="1">
        <input type="number" class="w-full border border-gray-300 px-2 py-1.5 rounded input-padding text-xs focus:outline-none focus:border-[#1ab394]" placeholder="Pad" min="1" max="10" value="3">
        <button type="button" class="bg-red-50 text-[#ed5565] border border-red-200 px-2 py-1.5 rounded text-xs hover:bg-red-100 cursor-pointer transition" onclick="this.closest('.range-row').remove(); updatePreviewDinamic();">
            <i class="fa fa-trash"></i>
        </button>`;
    container.appendChild(row);
}

function updatePreviewDinamic() {
    var mode = document.getElementById('inputMode').value;
    if (mode === 'manual') return;
    var containerId = mode === 'range' ? 'containerRangeOnly' : 'containerRangeCampuran';
    var previewId   = mode === 'range' ? 'rangePreview' : 'rangePreviewC';
    var container   = document.getElementById(containerId);
    var previewBox  = document.getElementById(previewId);
    if (!container || !previewBox) return;

    var rows = container.querySelectorAll('.range-row');
    var html = '', total = 0, errors = [];

    rows.forEach(function(row, idx) {
        var dari    = parseInt(row.querySelector('.input-dari')?.value) || 0;
        var sampai  = parseInt(row.querySelector('.input-sampai')?.value) || 0;
        var padding = parseInt(row.querySelector('.input-padding')?.value) || 3;
        if (!dari && !sampai) return;

        if (!dari || !sampai) {
            errors.push('[Baris ' + (idx+1) + '] Angka awal dan angka akhir harus diisi keduanya.');
            return;
        }
        if (dari > sampai) {
            errors.push('[Baris ' + (idx+1) + '] Angka awal (' + dari + ') tidak boleh lebih besar dari angka akhir (' + sampai + ').');
            return;
        }
        var count = sampai - dari + 1;
        if (count > 1000) {
            errors.push('[Baris ' + (idx+1) + '] Rentang maksimal 1.000 nomor per baris (saat ini ' + count + ').');
            return;
        }

        total += count;
        var contoh = [];
        for (var i = dari; i <= Math.min(dari + 2, sampai); i++) {
            contoh.push(String(i).padStart(padding, '0'));
        }
        if (count > 3) contoh.push('... ' + String(sampai).padStart(padding, '0'));
        html += '<div class="mb-1"><i class="fa fa-check-circle text-[#1ab394] mr-1"></i><strong>[Range ' + (idx+1) + ']</strong> ' + count + ' Nomor IT: <span class="text-[#1ab394] font-bold font-mono">' + contoh.join(', ') + '</span></div>';
    });

    if (errors.length > 0) {
        previewBox.innerHTML = '<div class="text-red-600 font-semibold space-y-1">' + errors.map(e => '<div><i class="fa fa-exclamation-triangle mr-1"></i>' + e + '</div>').join('') + '</div>';
        return;
    }

    previewBox.innerHTML = total > 0
        ? html + '<div class="mt-2 pt-2 border-t border-gray-200 font-bold text-gray-700">Total Siap Generate: ' + total + ' Nomor IT</div>'
        : '<i class="fa fa-info-circle text-gray-300"></i> Preview otomatis muncul saat parameter diisi.';
}

function tampilkanWarningGenerate(pesan) {
    var warnBox  = document.getElementById('clientGenerateWarning');
    var warnText = document.getElementById('clientGenerateWarningText');
    if (warnBox && warnText) {
        warnText.textContent = pesan;
        warnBox.classList.remove('hidden');
    }
}

function prepareSubmit() {
    var mode = document.getElementById('inputMode').value;
    var form = document.getElementById('formGenerate');
    var warnBox = document.getElementById('clientGenerateWarning');
    if (warnBox) warnBox.classList.add('hidden');

    form.querySelectorAll('.js-inject').forEach(function(el) { el.remove(); });

    function addHidden(name, value) {
        var inp = document.createElement('input');
        inp.type = 'hidden'; inp.name = name; inp.value = value;
        inp.classList.add('js-inject');
        form.appendChild(inp);
    }

    var adaManual = false;
    var adaRange  = false;

    var rawText = '';
    if (mode === 'manual') rawText = document.getElementById('kodeManualTextarea').value;
    else if (mode === 'campuran') rawText = document.getElementById('kodeManualTextareaCampuran').value;

    if (rawText.trim()) {
        rawText.split('\n').forEach(function(line) {
            var v = line.trim();
            if (v) {
                addHidden('kode_manual[]', v);
                adaManual = true;
            }
        });
    }

    if (mode === 'range' || mode === 'campuran') {
        var containerId = mode === 'range' ? 'containerRangeOnly' : 'containerRangeCampuran';
        var container = document.getElementById(containerId);
        if (container) {
            var rows = container.querySelectorAll('.range-row');
            for (var r = 0; r < rows.length; r++) {
                var row     = rows[r];
                var dariStr = row.querySelector('.input-dari')?.value.trim() || '';
                var sampStr = row.querySelector('.input-sampai')?.value.trim() || '';
                var padding = row.querySelector('.input-padding')?.value.trim() || '3';

                if (dariStr !== '' || sampStr !== '') {
                    var dNum = parseInt(dariStr, 10);
                    var sNum = parseInt(sampStr, 10);
                    if (!dNum || !sNum) {
                        tampilkanWarningGenerate('Angka awal dan angka akhir pada baris range harus diisi keduanya.');
                        return;
                    }
                    if (dNum > sNum) {
                        tampilkanWarningGenerate('Angka awal (' + dNum + ') tidak boleh lebih besar dari angka akhir (' + sNum + ').');
                        return;
                    }
                    if ((sNum - dNum + 1) > 1000) {
                        tampilkanWarningGenerate('Maksimal 1.000 nomor per baris range.');
                        return;
                    }
                    addHidden('range_dari[]', dariStr);
                    addHidden('range_sampai[]', sampStr);
                    addHidden('range_padding[]', padding || '3');
                    adaRange = true;
                }
            }
        }
    }

    if (mode === 'manual' && !adaManual) {
        tampilkanWarningGenerate('Harap masukkan minimal satu Nomor IT pada kolom teks sebelum menekan Generate.');
        return;
    }
    if (mode === 'range' && !adaRange) {
        tampilkanWarningGenerate('Harap isi parameter Dari Nomor dan Sampai Nomor sebelum menekan Generate.');
        return;
    }
    if (mode === 'campuran' && !adaManual && !adaRange) {
        tampilkanWarningGenerate('Mode campuran memerlukan minimal satu isian Nomor IT manual atau konfigurasi range otomatis.');
        return;
    }

    form.submit();
}

function bukaModalSpesifikasi(asetId, kodeQr) {
    bukaModal('modal-spesifikasi-aset');
    document.getElementById('lbl-spec-qrcode').textContent = kodeQr;
    var grid = document.getElementById('spec-hardware-grid');
    grid.innerHTML = '<div class="col-span-2 text-gray-400 py-6 text-center"><i class="fa fa-spinner fa-spin mr-1"></i> Memuat spesifikasi perangkat...</div>';

    fetch('/qr-pool/aset-spec/' + asetId)
        .then(function(res) {
            if (!res.ok) throw new Error('not found');
            return res.json();
        })
        .then(function(res) {
            var html = '<div><span class="text-gray-400 block text-[9px] uppercase font-bold mb-0.5">Nomor Accounting</span><span class="font-bold font-mono text-gray-700">' + (res.no_aset || '—') + '</span></div>'
                     + '<div><span class="text-gray-400 block text-[9px] uppercase font-bold mb-0.5">Nomor SAP</span><span class="font-bold font-mono text-gray-700">' + (res.no_sap || '—') + '</span></div>'
                     + '<div><span class="text-gray-400 block text-[9px] uppercase font-bold mb-0.5">Status Unit</span><span class="font-bold uppercase text-[#1ab394]">' + (res.status || 'Terdaftar') + '</span></div>'
                     + '<div><span class="text-gray-400 block text-[9px] uppercase font-bold mb-0.5">Kondisi Fisik</span><span class="font-semibold text-gray-700">' + (res.kondisi || 'Ready') + '</span></div>'
                     + '<div class="col-span-2 border-t border-gray-200 my-1"></div>';
            if (res.spesifikasi && Object.keys(res.spesifikasi).length > 0) {
                Object.entries(res.spesifikasi).forEach(function([label, value]) {
                    if (value && value !== '-') {
                        html += '<div><span class="text-gray-400 block text-[9px] uppercase font-bold mb-0.5">' + label + '</span><span class="font-semibold text-gray-800 text-[11px]">' + value + '</span></div>';
                    }
                });
            } else {
                html += '<div class="col-span-2 text-gray-400 italic text-center py-2">Tidak ada spesifikasi teknis tambahan yang tercatat.</div>';
            }
            grid.innerHTML = html;
        })
        .catch(function() {
            grid.innerHTML = '<div class="col-span-2 text-red-500 text-center py-4"><i class="fa fa-exclamation-triangle mr-1"></i>Gagal memuat data spesifikasi perangkat.</div>';
        });
}

@if($errors->any())
    document.addEventListener('DOMContentLoaded', function() { bukaModal('modalGenerate'); });
@endif
</script>

<style>
    /* Hide default DataTables search/length controls */
    #table-qr-pool_filter,
    #table-qr-pool_length { display: none !important; }

    /* DataTables pagination & info styling */
    #table-qr-pool_wrapper .dataTables_paginate {
        padding: 0.75rem 1.25rem;
        border-top: 1px solid #f0f0f0;
        background: #fafafa;
        font-size: 11px;
    }
    #table-qr-pool_wrapper .dataTables_info {
        padding: 0.75rem 1.25rem;
        font-size: 11px;
        color: #9ca3af;
    }
    #table-qr-pool_wrapper .paginate_button {
        padding: 2px 8px !important;
        border: 1px solid #e7eaec !important;
        border-radius: 4px !important;
        margin: 0 1px !important;
        font-size: 11px !important;
        background: white !important;
        color: #676a6c !important;
    }
    #table-qr-pool_wrapper .paginate_button.current {
        background: #1ab394 !important;
        color: white !important;
        border-color: #1ab394 !important;
    }
    #table-qr-pool_wrapper .paginate_button:hover:not(.disabled) {
        background: #f0faf8 !important;
        color: #1ab394 !important;
        border-color: #1ab394 !important;
    }

    /* Fade-in animation */
    .animate-fadeIn { animation: fadeIn 0.18s ease-out forwards; }
    @keyframes fadeIn {
        from { opacity: 0; transform: scale(0.98) translateY(4px); }
        to   { opacity: 1; transform: scale(1)    translateY(0);    }
    }

    /* Force center alignment — override DataTables defaults */
    #table-qr-pool th,
    #table-qr-pool td,
    #table-qr-pool th.dt-center,
    #table-qr-pool td.dt-center,
    #table-qr-pool td.dt-center * {
        vertical-align: middle !important;
        text-align: center !important;
    }
</style>
@endsection