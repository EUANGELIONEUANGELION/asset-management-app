@extends('layouts.app')
@section('title', 'Peminjaman Laptop / Device')
@section('content')

{{-- ── WRAPPER SCROLL INDEPENDEN AMAN (FIXED SIDEBAR SAFETY) ── --}}
<div class="w-full h-screen overflow-y-auto flex flex-col bg-[#f3f3f4] m-0 p-0" id="main-view-wrapper">

    {{-- FLASH MESSAGES & CUSTOM WARNINGS --}}
    @if(session('toast_success'))
        <div class="mx-6 mt-4 p-3 bg-[#1ab394] text-white rounded shadow-sm text-xs font-bold flex items-center justify-between animate-fadeIn">
            <div class="flex items-center gap-2"><i class="fa fa-check-circle"></i> <span>{{ session('toast_success') }}</span></div>
            <button onclick="this.parentElement.remove()" class="bg-transparent border-0 text-white cursor-pointer hover:opacity-75">&times;</button>
        </div>
    @endif
    
    @if(session('toast_warning'))
        <div class="mx-6 mt-4 p-4 bg-[#f8ac59] text-white rounded shadow-sm text-xs font-semibold flex items-center justify-between border border-[#e89033] animate-fadeIn">
            <div class="flex items-center gap-2.5">
                <i class="fa fa-exclamation-triangle text-lg"></i>
                <span>{{ session('toast_warning') }}</span>
            </div>
            <button type="button" onclick="this.parentElement.remove()" class="bg-transparent border-0 text-white font-extrabold text-base cursor-pointer outline-none hover:opacity-75 transition">
                &times;
            </button>
        </div>
    @endif

    @if(session('toast_error'))
        <div class="mx-6 mt-4 p-3 bg-[#ed5565] text-white rounded shadow-sm text-xs font-bold flex items-center justify-between animate-fadeIn">
            <div class="flex items-center gap-2"><i class="fa fa-times-circle"></i> <span>{{ session('toast_error') }}</span></div>
            <button onclick="this.parentElement.remove()" class="bg-transparent border-0 text-white cursor-pointer hover:opacity-75">&times;</button>
        </div>
    @endif

    {{-- PAGE HEADER --}}
    <div class="bg-white border-b border-[#e7eaec] px-6 py-5 flex flex-col sm:flex-row justify-between sm:items-center gap-3 shadow-sm flex-shrink-0">
        <div>
            <h2 class="text-xl font-light text-gray-700 mb-1"><i class="fa fa-laptop text-[#1ab394] mr-1"></i> Peminjaman Device / Laptop</h2>
            <div class="text-xs text-gray-400">Pendaftaran spesifikasi logistik inventaris terintegrasi sistem matriks KPI &amp; pelacakan rantai pasok.</div>
        </div>
        <button onclick="bukaModal('modal-tambah')" class="bg-[#1ab394] text-white px-4 py-2 rounded text-xs font-semibold hover:bg-[#18a689] transition shadow-sm border-0 cursor-pointer flex items-center gap-1">
            <i class="fa fa-plus"></i> Input Request Peminjaman
        </button>
    </div>

    {{-- FILTER FORM --}}
    <div class="px-6 pt-6 flex-shrink-0">
        <div class="bg-white border border-[#e7eaec] rounded p-4 shadow-sm">
            <form action="{{ route('lending.index') }}" method="GET" class="grid grid-cols-1 sm:grid-cols-4 gap-3 items-end m-0">
                <div class="sm:col-span-2">
                    <label class="block text-[10px] font-bold text-gray-500 uppercase mb-1">Cari Spesifikasi / Petugas / Kode Unit</label>
                    <input type="text" name="search" value="{{ request('search') }}" placeholder="Ketik No Aset, RFID Code, SAP, Nama Tim..." class="w-full border border-gray-300 rounded px-3 py-1.5 text-xs focus:outline-none focus:border-[#1ab394] font-medium">
                </div>
                <div>
                    <label class="block text-[10px] font-bold text-gray-500 uppercase mb-1">Saring Status Alur</label>
                    <select name="filter_status" class="w-full border border-gray-300 rounded px-3 py-1.5 text-xs focus:outline-none focus:border-[#1ab394] bg-white text-gray-600 font-semibold cursor-pointer">
                        <option value="">-- Semua Status --</option>
                        <option value="menunggu_approval_atasan">MENUNGGU APPROVAL AWAL</option>
                        <option value="menunggu_input_serah_terima">UPLOAD FOTO &amp; BAST</option>
                        <option value="menunggu_verifikasi_final">VERIFIKASI FINAL BAST</option>
                        <option value="dipinjamkan">DIPINJAMKAN (100%)</option>
                        <option value="menunggu_approval_pengembalian">MENUNGGU ACC PENGEMBALIAN</option>
                        <option value="dikembalikan">SELESAI / DIKEMBALIKAN</option>
                    </select>
                </div>
                <div class="flex gap-2">
                    <button type="submit" class="flex-1 bg-[#1ab394] text-white px-3 py-1.5 rounded text-xs font-semibold hover:bg-[#18a689] border-0 cursor-pointer shadow-sm transition"><i class="fa fa-filter"></i> Saring Data</button>
                    @if(request()->has('search') || request()->has('filter_status'))
                        <a href="{{ route('lending.index') }}" class="bg-gray-100 text-gray-600 border border-gray-300 px-3 py-1.5 rounded text-xs font-semibold no-underline flex items-center justify-center hover:bg-gray-200 transition shadow-sm"><i class="fa fa-refresh"></i></a>
                    @endif
                </div>
            </form>
        </div>
    </div>

    {{-- ── NAVIGASI TABS WORKFLOW SEPARASI KEDUA ALUR ── --}}
    <div class="px-6 pt-6 flex-shrink-0">
        <div class="flex border-b border-gray-200">
            <button onclick="pindahTabLending('lending')" id="tab-btn-lending" class="px-5 py-2.5 font-bold text-xs uppercase tracking-wider border-b-2 border-[#1ab394] text-[#1ab394] bg-white rounded-t cursor-pointer border-x-0 border-t-0 outline-none transition flex items-center gap-2">
                <i class="fa fa-sign-out"></i> 1. Alur Penyerahan &amp; Peminjaman Aktif
            </button>
            <button onclick="pindahTabLending('return')" id="tab-btn-return" class="px-5 py-2.5 font-bold text-xs uppercase tracking-wider border-b-2 border-transparent text-gray-400 bg-transparent rounded-t cursor-pointer border-x-0 border-t-0 outline-none transition flex items-center gap-2 hover:text-gray-600">
                <i class="fa fa-sign-in"></i> 2. Alur Logistik &amp; Validasi Pengembalian
            </button>
        </div>
    </div>

    {{-- KONTEN UTAMA LAJUR TAB DATA LENDING --}}
    <div class="p-6 flex-1">
        <div class="bg-white border border-[#e7eaec] rounded p-6 shadow-sm mb-12">
            
            {{-- ═══════════════════════════════════════════════════════════
                 TAB PANEL A: SIRKULASI PEMINJAMAN BARANG (DRAFT -> LENT)
                 ═══════════════════════════════════════════════════════════ --}}
            <div id="pane-tab-lending" class="space-y-4">
                <h3 class="text-sm font-bold text-gray-700 uppercase tracking-wide flex items-center gap-2 select-none mb-4">
                    <i class="fa fa-tasks text-[#1ab394]"></i> Monitoring Penyerahan Unit Inventaris Kantor
                </h3>
                
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs border-collapse">
                        <thead>
                            <tr class="bg-[#f5f5f6] border-b border-[#e7eaec] text-[#676a6c] font-bold uppercase tracking-wider">
                                <th class="p-3 text-center" style="width: 50px;">ID</th>
                                <th class="p-3">Instruksi &amp; Checkpoint Hasil Kerja Tim</th>
                                <th class="p-3">Tim Lapangan</th>
                                <th class="p-3 text-center" style="width: 100px;">Progress Live</th>
                                <th class="p-3 text-center" style="width: 130px;">QR / RFID Preview</th>
                                <th class="p-3 text-center" style="width: 110px;">Dokumentasi Foto</th>
                                <th class="p-3 text-center" style="width: 120px;">Status</th>
                                <th class="p-3 text-center" style="width: 160px;">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="text-[#676a6c]">
                            @php $hasLendingRows = false; @endphp
                            @foreach($lendingItems as $task)
                            @php $statusLabel = strtolower(trim($task->status)); @endphp
                            @if(!in_array($statusLabel, ['menunggu_approval_pengembalian', 'dikembalikan']))
                            @php
                                $hasLendingRows = true;
                                $themeColor = '#c2c2c2'; 
                                $badgeText = strtoupper(str_replace('_', ' ', $statusLabel));

                                if ($statusLabel === 'dipinjamkan' || $statusLabel === 'peminjaman_selesai_sah') {
                                    $themeColor = '#1ab394'; $badgeText = 'DIPINJAMKAN (ACC)';
                                } elseif (in_array($statusLabel, ['menunggu_approval_atasan', 'menunggu_verifikasi_final', 'menunggu_verifikasi_barcode'])) {
                                    $themeColor = '#f8ac59'; 
                                    if ($statusLabel == 'menunggu_approval_atasan') $badgeText = 'MENUNGGU SVP (ACC 1)';
                                    if ($statusLabel == 'menunggu_verifikasi_final') $badgeText = 'VALIDASI FINAL SVP';
                                    if ($statusLabel == 'menunggu_verifikasi_barcode') $badgeText = 'BARCODE CEK';
                                } elseif (in_array($statusLabel, ['menunggu_input_serah_terima', 'pembuatan_bast_tahap', 'menunggu_input_bast'])) {
                                    $themeColor = '#1c84c6'; $badgeText = 'UPLOAD DOK & BAST';
                                } elseif (str_contains($statusLabel, 'tolak') || str_contains($statusLabel, 'reject') || $statusLabel == 'ditolak_tahap_1') {
                                    $themeColor = '#ed5565'; $badgeText = 'DITOLAK / REVISI';
                                }
                            @endphp
                            <tr class="border-b border-[#e7eaec] hover:bg-[#f9f9f9] transition">
                                <td class="p-3 text-center align-middle font-mono font-bold text-gray-400">#{{ $task->id }}</td>
                                <td class="p-3 align-middle">
                                    <div class="text-[10px] text-gray-500 font-mono mb-0.5"><i class="fa fa-desktop" style="color: {{ $themeColor }}"></i> {{ $task->aset->no_aset ?? 'Device Unknown' }}</div>
                                    <div class="font-bold text-sm text-[#676a6c]">{{ $task->deskripsi }}</div>
                                    <div class="mt-1 flex items-center gap-1.5 flex-wrap">
                                        <span class="inline-block bg-green-50 text-[#1ab394] border border-[#1ab394] rounded-full px-2 py-0.5 text-[9px] font-bold"><i class="fa fa-check-circle"></i> Peminjam: {{ optional($task->peminjaman)->nama_penerima ?? '—' }} ({{ optional($task->peminjaman)->departemen ?? '—' }})</span>
                                    </div>
                                </td>
                                <td class="p-3 font-bold text-gray-700 align-middle"><div>{{ $task->receiver->nama ?? '—' }}</div></td>
                                <td class="p-3 text-center align-middle">
                                    <div class="w-full bg-[#f3f3f4] rounded-full h-1.5 mb-1">
                                        <div class="h-1.5 rounded-full transition-all duration-300" style="width: {{ $task->progress_percent }}%; background-color: {{ $themeColor }};"></div>
                                    </div>
                                    <span class="text-[9px] font-bold" style="color: {{ $themeColor }};">{{ $task->progress_percent }}%</span>
                                </td>
                                <td class="p-3 text-center align-middle">
                                    @if($task->aset?->rfid_code)
                                        <div class="flex flex-col items-center justify-center gap-1 group">
                                            <div class="inline-block p-1 bg-white border border-gray-200 rounded shadow-3xs cursor-zoom-in transition hover:border-blue-400" onclick="showPhotoZoom('https://api.qrserver.com/v1/create-qr-code/?size=250x250&data={{ urlencode($task->aset->rfid_code) }}', 'QR/RFID CODE: {{ $task->aset->rfid_code }}')">
                                                <img src="https://api.qrserver.com/v1/create-qr-code/?size=55x55&data={{ urlencode($task->aset->rfid_code) }}" class="w-[42px] h-[42px] block mx-auto select-none">
                                            </div>
                                        </div>
                                    @else <span class="text-gray-300 italic">—</span> @endif
                                </td>
                                <td class="p-3 text-center align-middle">
                                    @if(optional($task->peminjaman)->url_foto_serah)
                                        <div class="flex flex-col items-center justify-center gap-1">
                                            <img src="{{ asset('storage/' . $task->peminjaman->url_foto_serah) }}" class="w-12 h-10 object-cover rounded shadow-sm border cursor-pointer" onclick="showPhotoZoom('{{ asset('storage/' . $task->peminjaman->url_foto_serah) }}', 'BUKTI SERAH TERIMA LAPTOP')">
                                            <button type="button" onclick="showPhotoZoom('{{ asset('storage/' . $task->peminjaman->url_foto_serah) }}', 'BUKTI SERAH TERIMA LAPTOP')" class="bg-transparent border-0 text-[9px] text-[#f8ac59] font-bold p-0 cursor-pointer"><i class="fa fa-eye"></i> Lihat</button>
                                        </div>
                                    @else <span class="text-gray-300 italic text-[10px]">(Kosong)</span> @endif
                                </td>
                                <td class="p-3 text-center align-middle whitespace-nowrap">
                                    <span class="text-white px-2.5 py-1 rounded-sm text-[9px] font-bold uppercase tracking-wide whitespace-nowrap inline-block" style="background-color: {{ $themeColor }};">{{ $badgeText }}</span>
                                </td>
                                <td class="p-3 text-center align-middle space-y-1">
                                    <button type="button" onclick="bukaModalHistoriKirim({{ $task->id }})" class="w-full bg-white border border-[#1c84c6] text-[#1c84c6] px-2 py-1 rounded text-[10px] font-bold cursor-pointer"><i class="fa fa-history"></i> Histori</button>
                                    @if(in_array($statusLabel, ['menunggu_input_serah_terima', 'pembuatan_bast_tahap', 'menunggu_input_bast']))
                                        <button type="button" onclick="bukaModalSerahTerima({{ $task->id }}, '{{ $task->aset->no_aset ?? 'DEVICE' }}')" class="w-full text-white px-2 py-1 rounded text-[10px] font-bold border-0 cursor-pointer" style="background-color: {{ $themeColor }}"><i class="fa fa-upload"></i> Upload BAST</button>
                                    @endif
                                    @if(Auth::user()->role === 'supervisor' || Auth::user()->role === 'admin')
                                        @if(in_array($statusLabel, ['menunggu_approval_atasan', 'menunggu_verifikasi_final']))
                                            <button type="button" onclick="bukaModalValidasiBesar(this)" data-id="{{ $task->id }}" data-status="{{ $task->status }}" data-deskripsi="{{ $task->deskripsi }}" data-no-aset="{{ $task->aset->no_aset ?? '—' }}" data-user="{{ optional($task->peminjaman)->nama_penerima ?? '—' }}" data-dept="{{ optional($task->peminjaman)->departemen ?? '—' }}" data-lokasi="{{ optional($task->peminjaman)->lokasi_ruang ?? '—' }}" data-aset-id="{{ $task->aset_id ?? '' }}" data-foto="{{ optional($task->peminjaman)->url_foto_serah ? asset('storage/' . $task->peminjaman->url_foto_serah) : '' }}" data-pdf="{{ optional($task->peminjaman)->url_pdf_bast ? asset('storage/' . $task->peminjaman->url_pdf_bast) : '' }}" class="w-full bg-[#ed5565] text-white px-2 py-1 rounded text-[10px] font-bold border-0 animate-pulse cursor-pointer"><i class="fa fa-gavel"></i> Validasi</button>
                                        @endif
                                    @endif
                                </td>
                            </tr>
                            @endif
                            @endforeach
                            @if(!$hasLendingRows)
                                <tr><td colspan="8" class="p-8 text-center text-gray-400 bg-gray-50/50 italic font-light"><i class="fa fa-laptop text-2xl block mb-2 opacity-50"></i> Tidak ada antrean sirkulasi peminjaman aktif saat ini.</td></tr>
                            @endif
                        </tbody>
                    </table>
                </div>
            </div>

            {{-- ═══════════════════════════════════════════════════════════
                 TAB PANEL B: MANAGEMENT LOGISTIK PENGEMBALIAN BARANG
                 ═══════════════════════════════════════════════════════════ --}}
            <div id="pane-tab-return" class="space-y-4 hidden">
                <h3 class="text-sm font-bold text-purple-700 uppercase tracking-wide flex items-center gap-2 select-none mb-4">
                    <i class="fa fa-exchange text-[#9b59b6]"></i> Ruang Manajemen &amp; Audit Validasi Pengembalian Inventaris
                </h3>
                
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs border-collapse">
                        <thead>
                            <tr class="bg-[#f5f5f6] border-b border-[#e7eaec] text-[#676a6c] font-bold uppercase tracking-wider">
                                <th class="p-3 text-center" style="width: 50px;">ID</th>
                                <th class="p-3">Info Aset &amp; Catatan Fisik Pengembalian</th>
                                <th class="p-3">Penanggung Jawab</th>
                                <th class="p-3 text-center" style="width: 120px;">Progress Kembali</th>
                                <th class="p-3 text-center" style="width: 110px;">Foto Fisik Pulang</th>
                                <th class="p-3 text-center" style="width: 110px;">Berkas BA</th>
                                <th class="p-3 text-center" style="width: 140px;">Status Audit</th>
                                <th class="p-3 text-center" style="width: 150px;">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="text-[#676a6c]">
                            @php $hasReturnRows = false; @endphp
                            @foreach($lendingItems as $task)
                            @php $statusLabel = strtolower(trim($task->status)); @endphp
                            @if(in_array($statusLabel, ['menunggu_approval_pengembalian', 'dikembalikan', 'dipinjamkan']))
                            @php
                                $hasReturnRows = true;
                                $returnProgress = $statusLabel === 'dikembalikan' ? 100 : 0;
                                $returnColor = $statusLabel === 'dikembalikan' ? '#717171' : '#9b59b6';
                                $returnBadgeText = $statusLabel === 'dikembalikan' ? 'SELESAI KEMBALI' : 'MENUNGGU ACC VALIDASI';
                                if($statusLabel === 'dipinjamkan') {
                                    $returnProgress = 0; $returnColor = '#1ab394'; $returnBadgeText = 'BARANG DI USER';
                                }
                            @endphp
                            <tr class="border-b border-[#e7eaec] hover:bg-[#f9f9f9] transition">
                                <td class="p-3 text-center align-middle font-mono font-bold text-gray-400">#{{ $task->id }}</td>
                                <td class="p-3 align-middle">
                                    <div class="font-bold text-sm text-[#1c84c6] font-mono"><i class="fa fa-cube"></i> {{ $task->aset->no_aset ?? 'Device Unknown' }}</div>
                                    <div class="text-xs text-gray-600 font-medium mt-1">Keterangan Awal: <span class="italic">"{{ $task->deskripsi }}"</span></div>
                                    @if($task->peminjaman && $task->peminjaman->keterangan_pengembalian)
                                        <div class="text-[10px] text-purple-700 bg-purple-50 border border-purple-100 p-1.5 rounded mt-1 font-sans">
                                            <i class="fa fa-pencil"></i> Note Tim: "{{ $task->peminjaman->keterangan_pengembalian }}"
                                        </div>
                                    @endif
                                </td>
                                <td class="p-3 font-bold text-gray-700 align-middle">
                                    <div>{{ optional($task->peminjaman)->nama_penerima ?? '—' }}</div>
                                    <div class="text-[9px] text-gray-400 font-normal block mt-0.5">{{ optional($task->peminjaman)->departemen ?? '—' }}</div>
                                </td>
                                <td class="p-3 text-center align-middle">
                                    <div class="w-full bg-gray-200 rounded-full h-1.5 mb-1 overflow-hidden">
                                        <div class="h-full rounded-full transition-all duration-300" style="width: {{ $returnProgress }}%; background-color: {{ $returnColor }};"></div>
                                    </div>
                                    <span class="text-[9px] font-bold font-mono" style="color: {{ $returnColor }}">{{ $returnProgress }}% Valid</span>
                                </td>
                                <td class="p-3 text-center align-middle">
                                    @if($task->peminjaman && $task->peminjaman->url_foto_pengembalian)
                                        <img src="{{ asset('storage/' . $task->peminjaman->url_foto_pengembalian) }}" class="w-12 h-10 object-cover rounded shadow-sm border cursor-pointer mx-auto" onclick="showPhotoZoom('{{ asset('storage/' . $task->peminjaman->url_foto_pengembalian) }}', 'FOTO KONDISI BARANG PULANG')">
                                    @else
                                        <span class="text-gray-300 italic text-[10px]">—</span> 
                                    @endif
                                </td>
                                <td class="p-3 text-center align-middle">
                                    @if($task->peminjaman && $task->peminjaman->url_pdf_pengembalian)
                                        <a href="{{ asset('storage/' . $task->peminjaman->url_pdf_pengembalian) }}" target="_blank" class="inline-block bg-red-50 text-red-600 border border-red-100 px-2 py-0.5 rounded text-[10px] font-bold no-underline"><i class="fa fa-file-pdf-o"></i> BA PDF</a>
                                    @else 
                                        <span class="text-gray-300 italic text-[10px]">—</span> 
                                    @endif
                                </td>
                                <td class="p-3 text-center align-middle whitespace-nowrap">
                                    <span class="text-white px-2.5 py-1 rounded-sm text-[9px] font-bold uppercase whitespace-nowrap inline-block {{ $statusLabel == 'menunggu_approval_pengembalian' ? 'animate-pulse' : '' }}" style="background-color: {{ $returnColor }};">{{ $returnBadgeText }}</span>
                                </td>
                                <td class="p-3 text-center align-middle">
                                    @if($statusLabel == 'dipinjamkan')
                                        <button type="button" onclick="bukaModalPengembalian({{ $task->id }}, '{{ $task->aset->no_aset ?? 'Device' }}')" class="w-full bg-[#9b59b6] text-white px-2 py-1.5 rounded text-[10px] font-bold border-0 hover:bg-[#8e44ad] transition cursor-pointer flex items-center justify-center gap-1 shadow-sm"><i class="fa fa-undo"></i> Pulangkan Aset</button>
                                    @endif
                                   @if(Auth::user()->role === 'supervisor' || Auth::user()->role === 'admin')
    @if($statusLabel == 'menunggu_approval_pengembalian')
        {{-- Tambahkan style position dan z-index agar tombol bisa ditekan dan tidak tertimpa container --}}
        <button type="button" style="position: relative; z-index: 10;" onclick="bukaModalValidasiBesar(this)" data-id="{{ $task->id }}" data-status="{{ $task->status }}" data-deskripsi="{{ $task->deskripsi }}" data-no-aset="{{ $task->aset->no_aset ?? '—' }}" data-user="{{ optional($task->peminjaman)->nama_penerima ?? '—' }}" data-dept="{{ optional($task->peminjaman)->departemen ?? '—' }}" data-lokasi="{{ optional($task->peminjaman)->lokasi_ruang ?? '—' }}" data-aset-id="{{ $task->aset_id ?? '' }}" data-foto="{{ ($task->peminjaman && $task->peminjaman->url_foto_pengembalian) ? asset('storage/' . $task->peminjaman->url_foto_pengembalian) : '' }}" data-pdf="{{ ($task->peminjaman && $task->peminjaman->url_pdf_pengembalian) ? asset('storage/' . $task->peminjaman->url_pdf_pengembalian) : '' }}" class="w-full bg-[#9b59b6] text-white px-2 py-1 rounded text-[10px] font-bold border-0 animate-pulse cursor-pointer"><i class="fa fa-gavel"></i> Validasi BA</button>
    @endif
@endif
                                </td>
                            </tr>
                            @endif
                            @endforeach
                            @if(!$hasReturnRows)
                                <tr><td colspan="8" class="p-8 text-center text-gray-400 bg-gray-50/50 italic font-light"><i class="fa fa-exchange text-2xl block mb-2 opacity-50"></i> Belum ada aktivitas pemulangan / draf pengembalian barang yang masuk.</td></tr>
                            @endif
                        </tbody>
                    </table>
                </div>
            </div>

        </div>
    </div>
</div>

{{-- MODAL 1: REQUEST INPUT PEMINJAMAN AWAL --}}
<div id="modal-tambah" class="fixed inset-0 bg-black/60 z-[80] flex items-center justify-center hidden backdrop-blur-xs p-4">
    <div class="bg-white rounded shadow-lg w-full max-w-xl p-6 max-h-[92vh] overflow-y-auto">
        <div class="flex justify-between border-b pb-3 mb-4">
            <h4 class="font-bold text-sm text-[#676a6c] m-0"><i class="fa fa-plus-square text-[#1ab394] mr-1"></i> Input Request Peminjaman</h4>
            <button type="button" onclick="tutupModal('modal-tambah')" class="text-gray-400 hover:text-gray-600 bg-transparent border-0 cursor-pointer text-base font-bold">&times;</button>
        </div>
        <form action="{{ route('lending.store') }}" method="POST">@csrf
            <div class="space-y-4 text-xs text-[#676a6c]">
                <div>
                    <label class="block font-bold mb-1">Pilih Unit Notebook / Laptop</label>
                    <select name="aset_id" class="w-full border border-gray-300 p-2 rounded focus:border-[#1ab394] outline-none bg-white text-gray-700 font-semibold cursor-pointer" required onchange="loadAsetDetail(this.value)">
                        <option value="">-- Pilih Notebook --</option>
                        @foreach($readyLaptops as $lap)
                            @php
                                $brand = $lap->attributes->where('attribute_name', 'brand')->first()?->attribute_value ?? '';
                                $tipe  = $lap->attributes->where('attribute_name', 'tipe')->first()?->attribute_value ?? '';
                                $namaLaptop = trim($brand . ' ' . $tipe);
                            @endphp
                            <option value="{{ $lap->id }}">{{ $lap->no_aset }} {!! $namaLaptop ? '➔ ' . $namaLaptop : '' !!}</option>
                        @endforeach
                    </select>
                </div>

                <div id="panel-aset-loading" class="hidden text-center py-4 text-[#1ab394] text-[10px]">
                    <i class="fa fa-spinner fa-spin text-2xl mb-1"></i><br>Menarik detail perangkat...
                </div>

                <div id="panel-aset-detail" class="hidden animate-fadeIn space-y-3 bg-[#f8fbfa] border border-[#1ab394] p-4 rounded shadow-sm">
                    <div class="flex justify-between items-center border-b border-gray-200 pb-2">
                        <span class="font-bold text-[11px] uppercase text-[#1ab394]"><i class="fa fa-info-circle"></i> Info Perangkat Terpilih</span>
                        <span id="aset-status-badge" class="text-[9px] uppercase px-2 py-0.5 border rounded bg-white text-[#1ab394] border-[#1ab394] font-bold"></span>
                    </div>
                    <div class="grid grid-cols-2 gap-3 text-[10px]">
                        <div>
                            <span class="block text-gray-400 font-bold mb-0.5">No. Aset</span>
                            <span id="aset-no-aset" class="font-mono font-bold text-[#1c84c6]">—</span>
                        </div>
                        <div>
                            <span class="block text-gray-400 font-bold mb-0.5">No. SAP</span>
                            <span id="aset-no-sap" class="font-mono text-[#676a6c] font-bold">—</span>
                        </div>
                    </div>
                    <div>
                        <span class="block text-gray-400 font-bold mb-1 text-[10px]">Spesifikasi Internal Perangkat:</span>
                        <div id="aset-spesifikasi" class="grid grid-cols-2 gap-x-4 gap-y-1 text-[10px] text-[#676a6c]"></div>
                    </div>

                    <div class="flex gap-4 items-start mt-2 border-t border-gray-100 pt-2.5">
                        <div id="aset-foto-wrap" class="hidden flex-shrink-0 text-center">
                            <span class="block text-gray-400 font-bold text-[9px] uppercase mb-1">Foto Fisik</span>
                            <div class="w-16 h-14 rounded overflow-hidden border border-gray-200 shadow-3xs cursor-zoom-in hover:opacity-90 transition">
                                <img id="aset-foto" src="" class="w-full h-full object-cover select-none">
                            </div>
                        </div>

                        <div id="aset-qr-wrap" class="hidden flex-shrink-0 text-center">
                            <span class="block text-gray-400 font-bold text-[9px] uppercase mb-1">QR / Barcode</span>
                            <div id="aset-qr-trigger" class="w-14 h-14 p-1 bg-white border border-gray-200 rounded shadow-105 transition flex items-center justify-center">
                                <img id="aset-qr-img" src="" class="w-full h-full object-contain select-none">
                            </div>
                        </div>

                        <div class="text-[10px] space-y-1 flex-1">
                            <div>
                                <span class="font-bold text-gray-400">Kondisi Alat:</span>
                                <span id="aset-kondisi" class="capitalize font-bold text-[#1ab394] ml-1">—</span>
                            </div>
                            <div>
                                <span class="font-bold text-gray-400 block">Keterangan Terakhir:</span>
                                <span id="aset-keterangan" class="text-[#676a6c] leading-normal block bg-white border border-gray-100 p-1.5 rounded mt-0.5 shadow-3xs">—</span>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="bg-[#f8f8f9] border border-[#e7eaec] p-4 rounded space-y-3">
                    <h5 class="font-bold border-b pb-1 mb-2 text-[#1ab394]"><i class="fa fa-id-card-o"></i> Data Peminjam (Diinput 1x)</h5>
                    <div>
                        <label class="block font-bold mb-1">Nama Peminjam / Penerima</label>
                        <input type="text" name="nama_penerima" class="w-full border border-gray-300 p-2 rounded focus:border-[#1ab394] outline-none" required>
                    </div>
                    <div class="grid grid-cols-2 gap-2">
                        <div>
                            <label class="block font-bold mb-1">Departemen</label>
                            <select name="departemen" class="w-full border border-gray-300 p-2 rounded focus:border-[#1ab394] outline-none bg-white font-semibold cursor-pointer text-gray-700" required>
                                <option value="Factory">Factory</option>
                                <option value="Marketing">Marketing</option>
                                <option value="Information Technology">Information Technology</option>
                                <option value="Filter Rods">Filter Rods</option>
                                <option value="Sales Field">Sales Field</option>
                                <option value="Human Resource">Human Resource</option>
                                <option value="Finance, Accounting &amp; Tax">Finance, Accounting &amp; Tax</option>
                                <option value="Support">Support</option>
                            </select>
                        </div>
                        <div>
                            <label class="block font-bold mb-1">Sub / Divisi</label>
                            <input type="text" name="sub_departemen" class="w-full border border-gray-300 p-2 rounded focus:border-[#1ab394] outline-none" required>
                        </div>
                    </div>
                    <div>
                        <label class="block font-bold mb-1">Lokasi Penempatan</label>
                        <input type="text" name="lokasi_ruang" class="w-full border border-gray-300 p-2 rounded focus:border-[#1ab394] outline-none" required>
                    </div>
                </div>

                <div>
                    <label class="block font-bold mb-1">Keterangan / Keperluan</label>
                    <textarea name="deskripsi" rows="3" class="w-full border border-gray-300 p-2 rounded focus:border-[#1ab394] outline-none" placeholder="Masukkan detail keperluan peminjaman laptop..." required></textarea>
                </div>
            </div>
            <div class="flex justify-end gap-2 border-t pt-4 mt-4">
                <button type="button" onclick="tutupModal('modal-tambah')" class="px-4 py-2 bg-white border border-gray-300 rounded text-gray-600 cursor-pointer font-bold hover:bg-gray-50">Batal</button>
                <button type="submit" class="px-4 py-2 bg-[#1ab394] text-white rounded border-0 cursor-pointer font-bold hover:bg-[#18a689]">Simpan Request</button>
            </div>
        </form>
    </div>
</div>

{{-- MODAL UPLOAD BAST PENYERAHAN --}}
<div id="modal-serah-terima" class="fixed inset-0 bg-black/60 z-[80] flex items-center justify-center hidden backdrop-blur-xs p-4">
    <div class="bg-white rounded shadow-lg w-full max-w-md p-6">
        <div class="flex justify-between border-b pb-3 mb-4">
            <h4 class="font-bold text-sm text-[#676a6c] m-0"><i class="fa fa-upload text-[#1c84c6] mr-1"></i> Upload Foto &amp; BAST</h4>
            <button type="button" onclick="tutupModal('modal-serah-terima')" class="text-gray-400 hover:text-gray-600 bg-transparent border-0 cursor-pointer">&times;</button>
        </div>
        <form id="form-lending-serah" method="POST" enctype="multipart/form-data">@csrf
            <div class="space-y-4 text-xs text-[#676a6c]">
                <div class="bg-blue-50 text-[#1c84c6] p-3 rounded border border-blue-200 mb-2 font-medium">
                    <i class="fa fa-info-circle"></i> Unggah foto bukti serah terima lapangan sekaligus file PDF Berita Acara (BAST).
                </div>
                <div>
                    <label class="block font-bold mb-1">Foto Bukti Penyerahan (Wajib)</label>
                    <input type="file" name="foto_serah" accept="image/*" class="w-full border border-gray-300 p-1.5 rounded focus:border-[#1ab394] outline-none bg-white" required>
                </div>
                <div>
                    <label class="block font-bold mb-1">Dokumen BAST Bertanda Tangan (PDF - Wajib)</label>
                    <input type="file" name="dokumen_pdf" accept="application/pdf" class="w-full border border-gray-300 p-1.5 rounded focus:border-[#1ab394] outline-none bg-white" required>
                </div>
                <div>
                    <label class="block font-bold mb-1">Catatan Serah Terima (Opsional)</label>
                    <textarea name="keterangan" rows="2" class="w-full border border-gray-300 p-2 rounded focus:border-[#1ab394] outline-none" placeholder="Kondisi kelengkapan charger, tas, dll..."></textarea>
                </div>
            </div>
            <div class="flex justify-end gap-2 border-t pt-4 mt-4">
                <button type="button" onclick="tutupModal('modal-serah-terima')" class="px-4 py-2 bg-white border border-gray-300 rounded text-gray-600 cursor-pointer font-bold hover:bg-gray-50">Batal</button>
                <button type="submit" class="px-4 py-2 bg-[#1c84c6] text-white rounded border-0 cursor-pointer font-bold hover:bg-[#1a7bb9]">Upload Semua</button>
            </div>
        </form>
    </div>
</div>

{{-- MODAL CUSTOM FORM PENGEMBALIAN --}}
<div id="modal-pengembalian" class="fixed inset-0 bg-black/70 z-[100] flex items-center justify-center hidden backdrop-blur-sm p-4">
    <div class="bg-white rounded-lg shadow-2xl w-full max-w-sm overflow-hidden animate-fadeIn">
        <div class="bg-[#9b59b6] text-white px-5 py-4 font-bold text-sm tracking-wide uppercase flex items-center gap-2">
            <i class="fa fa-undo"></i> Ajukan Pengembalian Device <span id="lbl-pengembalian-aset" class="font-mono underline"></span>
        </div>
        <form id="form-action-pengembalian" method="POST" enctype="multipart/form-data" class="m-0">@csrf
            <div class="p-5 space-y-4 text-xs text-[#676a6c]">
                <div class="bg-purple-50 border border-purple-200 text-[#9b59b6] p-3 rounded text-[10px] font-medium leading-relaxed">
                    <i class="fa fa-camera mr-0.5"></i> Masukkan foto kondisi akhir laptop saat dikembalikan, sirkulasi progres lajur akan dihitung baru (0% ➔ 100% Sah).
                </div>
                <div>
                    <label class="block font-bold mb-1"><i class="fa fa-camera text-[#9b59b6]"></i> Foto Bukti Fisik Pengembalian <span class="text-red-500">*</span></label>
                    <input type="file" name="foto_pengembalian" id="input-foto-pengembalian" accept="image/*" class="w-full border border-gray-300 p-1.5 rounded outline-none bg-white text-[10px]" required onchange="previewFotoPengembalian(this)">
                    <div id="preview-foto-pengembalian" class="hidden mt-2 flex items-center gap-2 bg-gray-50 border rounded p-1.5 animate-fadeIn">
                        <img id="img-preview-pengembalian" src="" class="w-12 h-10 object-cover rounded border shadow-sm flex-shrink-0">
                        <span id="nama-foto-pengembalian" class="text-[9px] text-gray-500 truncate max-w-[180px]"></span>
                    </div>
                </div>
                <div>
                    <label class="block font-bold mb-1"><i class="fa fa-file-pdf-o text-[#ed5565]"></i> Berita Acara Balik (PDF - Opsional)</label>
                    <input type="file" name="dokumen_pengembalian" id="input-pdf-pengembalian" accept="application/pdf" class="w-full border border-gray-300 p-1.5 rounded outline-none bg-white text-[10px]" onchange="labelPdfPengembalian(this)">
                    <div id="label-pdf-pengembalian" class="hidden mt-1.5 flex items-center gap-1.5 bg-red-50 border border-red-100 rounded p-1.5 animate-fadeIn">
                        <span id="nama-pdf-pengembalian" class="text-[9px] text-gray-500 truncate max-w-[200px]"></span>
                    </div>
                </div>
                <div>
                    <label class="block font-bold mb-1">Catatan Kondisi Akhir Barang</label>
                    <textarea name="keterangan_pengembalian" rows="2" class="w-full border border-gray-300 p-2 rounded focus:border-[#9b59b6] outline-none placeholder-gray-300" placeholder="Contoh: Notebook kembali utuh, kelengkapan charger &amp; tas lengkap..."></textarea>
                </div>
            </div>
            <div class="bg-gray-50 px-5 py-3 border-t border-gray-200 flex justify-end gap-2">
                <button type="button" onclick="tutupModal('modal-pengembalian')" class="px-4 py-1.5 bg-white border border-gray-300 rounded text-gray-600 font-bold text-xs cursor-pointer">Batal</button>
                <button type="submit" class="px-4 py-1.5 bg-[#9b59b6] text-white rounded font-bold border-0 cursor-pointer hover:bg-[#8e44ad] shadow-sm text-xs"><i class="fa fa-paper-plane mr-1"></i> Ajukan Pulang</button>
            </div>
        </form>
    </div>
</div>

{{-- MODAL VALIDASI ATASAN BIJAK --}}
<div id="modal-validasi-besar" class="fixed inset-0 bg-black/60 z-[90] flex items-center justify-center hidden backdrop-blur-xs p-4">
    <div class="bg-white rounded shadow-lg w-full max-w-2xl overflow-hidden max-h-[95vh] overflow-y-auto">
        <div id="val-header-bar" class="bg-[#ed5565] px-6 py-4 flex justify-between items-center text-white">
            <h3 id="val-header-title" class="font-bold text-sm uppercase m-0 tracking-wide"><i class="fa fa-gavel"></i> Validasi Atasan</h3>
            <button type="button" onclick="tutupModal('modal-validasi-besar')" class="text-white text-lg bg-transparent border-0 cursor-pointer">&times;</button>
        </div>
        <form id="form-lending-validasi" method="POST" class="m-0 p-6">@csrf
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4 text-xs text-[#676a6c] mb-5">
                <div class="bg-[#f8f8f9] border border-[#e7eaec] p-4 rounded shadow-xs">
                    <h5 class="font-bold text-[#1ab394] mb-3 border-b border-[#e7eaec] pb-1 uppercase text-[10px]"><i class="fa fa-info-circle"></i> Info Penugasan &amp; Pemakai</h5>
                    <div class="space-y-3">
                        <div>
                            <span class="block font-bold text-gray-400 text-[9px] uppercase">ID Task / Request</span>
                            <span id="lbl-val-id-aset" class="font-mono font-bold text-[#1c84c6]">-</span>
                        </div>
                        <div>
                            <span class="block font-bold text-gray-400 text-[9px] uppercase">Deskripsi / Keperluan</span>
                            <span id="lbl-val-deskripsi" class="font-semibold text-gray-700 leading-snug">-</span>
                        </div>
                        <div class="bg-white p-2 rounded border border-[#e7eaec]">
                            <span class="block font-bold text-gray-400 text-[9px] uppercase mb-0.5">Identitas Peminjam</span>
                            <div id="lbl-val-user" class="text-gray-700 leading-relaxed">-</div>
                        </div>
                    </div>
                </div>

                <div class="bg-[#f8f8f9] border border-[#e7eaec] p-4 rounded shadow-xs">
                    <h5 class="font-bold text-[#1ab394] mb-3 border-b border-[#e7eaec] pb-1 uppercase text-[10px]"><i class="fa fa-laptop"></i> Spesifikasi Perangkat</h5>
                    <div class="space-y-3">
                        <div>
                            <span class="block font-bold text-gray-400 text-[9px] uppercase">No Aset Device</span>
                            <span id="lbl-val-no-aset" class="font-bold font-mono text-[#1c84c6]">-</span>
                        </div>
                        <div class="bg-white p-2 rounded border border-[#e7eaec]">
                            <span class="block font-bold text-gray-400 text-[9px] uppercase mb-1">Rincian Hardware</span>
                            <div id="val-aset-spesifikasi" class="grid grid-cols-2 gap-2 text-[10px]"></div>
                        </div>
                    </div>
                </div>
            </div>

            <div id="val-dokumen-box" class="hidden bg-blue-50 border border-blue-200 p-4 rounded mb-5 shadow-sm">
                <h5 id="val-dokumen-title" class="font-bold text-[#1c84c6] mb-3 border-b border-blue-200 pb-1 uppercase text-[10px]"><i class="fa fa-folder-open"></i> Dokumen Verifikasi</h5>
                <div class="flex flex-col sm:flex-row gap-3">
                    <a id="val-link-foto" href="#" target="_blank" class="flex-1 bg-white border border-blue-200 p-3 rounded text-center text-[#1c84c6] hover:bg-blue-100 font-bold no-underline transition">
                        <i class="fa fa-image text-2xl block mb-1"></i> Buka Foto Bukti
                    </a>
                    <a id="val-link-pdf" href="#" target="_blank" class="flex-1 bg-white border border-blue-200 p-3 rounded text-center text-[#ed5565] hover:bg-red-50 font-bold no-underline transition">
                        <i class="fa fa-file-pdf-o text-2xl block mb-1"></i> Buka File PDF
                    </a>
                </div>
            </div>

            <div class="border-t border-[#e7eaec] pt-4 grid grid-cols-1 gap-4 text-xs text-[#676a6c]">
                <div class="flex flex-col sm:flex-row gap-4">
                    <label class="flex-1 flex items-center gap-2 bg-green-50 border border-green-200 p-3 rounded font-bold text-[#1ab394] cursor-pointer hover:bg-green-100 transition shadow-xs">
                        <input type="radio" name="keputusan" value="acc" required> SETUJUI / ACC STATUS
                    </label>
                    <label class="flex-1 flex items-center gap-2 bg-red-50 border border-red-200 p-3 rounded font-bold text-[#ed5565] cursor-pointer hover:bg-red-100 transition shadow-xs">
                        <input type="radio" name="keputusan" value="reject" required> TOLAK / KOREKSI KEMBALI
                    </label>
                </div>
                <div>
                    <label class="block font-bold mb-1">Catatan Evaluasi / Alasan Penolakan</label>
                    <textarea name="catatan" rows="3" class="w-full border border-gray-300 p-2 rounded focus:border-[#1ab394] outline-none placeholder-gray-300" placeholder="Tulis instruksi koreksi atau catatan pelengkap..."></textarea>
                </div>
            </div>

            <div class="flex justify-end gap-2 mt-5">
                <button type="button" onclick="tutupModal('modal-validasi-besar')" class="px-4 py-2 bg-white border border-gray-300 rounded font-bold cursor-pointer text-gray-600 hover:bg-gray-50">Batal</button>
                <button type="submit" id="btn-kirim-keputusan" class="px-5 py-2 text-white rounded font-bold border-0 cursor-pointer shadow-sm"><i class="fa fa-paper-plane"></i> Kirim Keputusan</button>
            </div>
        </form>
    </div>
</div>

{{-- MODAL HISTORI KRONOLOGIS --}}
<div id="modal-histori" class="fixed inset-0 bg-black/50 z-[100] flex items-center justify-center hidden p-4">
    <div class="bg-white rounded w-full max-w-md p-5 max-h-[80vh] overflow-y-auto shadow-lg">
        <div class="flex justify-between border-b pb-2 mb-3">
            <h4 class="text-sm font-bold m-0 text-[#676a6c]"><i class="fa fa-history text-[#1ab394]"></i> Log Kronologi Sirkulasi Lengkap</h4>
            <button type="button" onclick="tutupModal('modal-histori')" class="border-0 bg-transparent text-gray-400 hover:text-gray-600 cursor-pointer">&times;</button>
        </div>
        <div id="histori-content" class="text-xs text-gray-600 space-y-2"></div>
    </div>
</div>

{{-- MODAL ZOOM UNIFIED DOKUMEN --}}
<div id="qr-zoom-modal" class="fixed inset-0 bg-black/60 z-[110] flex items-center justify-center hidden backdrop-blur-sm animate-fadeIn p-4" onclick="hidePhotoZoom()">
    <div class="bg-white rounded-xl shadow-2xl w-full max-w-sm p-5 text-center flex flex-col items-center gap-4 border border-gray-100" onclick="event.stopPropagation()">
        <div id="zoom-title-teks" class="text-gray-700 font-bold text-xs uppercase tracking-wider border-b border-gray-100 pb-3 w-full">PRATINJAU MEDIA DOKUMEN</div>
        <div class="w-full aspect-square bg-gray-50 border border-gray-100 rounded-lg overflow-hidden flex items-center justify-center p-1 shadow-inner">
            <img id="qr-zoom-img" class="max-w-full max-h-full object-contain select-none transition duration-200">
        </div>
        <div id="qr-zoom-text" class="w-full bg-gray-50 border border-gray-100 text-gray-600 font-mono text-[10px] font-bold py-2 px-3 rounded-lg truncate tracking-tight shadow-sm"></div>
        <button type="button" onclick="hidePhotoZoom()" class="w-full bg-gray-100 hover:bg-gray-200 text-gray-700 font-bold py-2.5 rounded-lg text-xs transition border-0 outline-none shadow-3xs cursor-pointer">Tutup Tampilan</button>
    </div>
</div>

<script>
    function bukaModal(id) { document.getElementById(id).classList.remove('hidden'); document.body.style.overflow = 'hidden'; }
    function tutupModal(id) { document.getElementById(id).classList.add('hidden'); document.body.style.overflow = ''; }

    function pindahTabLending(mode) {
        const btnLending = document.getElementById('tab-btn-lending');
        const btnReturn  = document.getElementById('tab-btn-return');
        const paneLending = document.getElementById('pane-tab-lending');
        const paneReturn  = document.getElementById('pane-tab-return');

        if (mode === 'lending') {
            paneLending.classList.remove('hidden'); paneReturn.classList.add('hidden');
            btnLending.className = btnLending.className.replace('border-transparent text-gray-400 bg-transparent', 'border-[#1ab394] text-[#1ab394] bg-white');
            btnReturn.className = btnReturn.className.replace('border-[#1ab394] text-[#1ab394] bg-white', 'border-transparent text-gray-400 bg-transparent');
        } else {
            paneReturn.classList.remove('hidden'); paneLending.classList.add('hidden');
            btnReturn.className = btnReturn.className.replace('border-transparent text-gray-400 bg-transparent', 'border-[#9b59b6] text-[#9b59b6] bg-white');
            btnLending.className = btnLending.className.replace('border-[#1ab394] text-[#1ab394] bg-white', 'border-transparent text-gray-400 bg-transparent');
        }
    }

    function parseSpesifikasi(res) {
        const SKIP_KEYS = new Set(['id', 'no_aset', 'no_sap', 'rfid_code', 'url_foto', 'kondisi', 'keterangan', 'status', 'created_at', 'updated_at']);
        let specs = {};
        if (res.spesifikasi && typeof res.spesifikasi === 'object' && !Array.isArray(res.spesifikasi)) specs = { ...res.spesifikasi };
        if (Array.isArray(res.attributes)) {
            res.attributes.forEach(attr => {
                const k = attr.attribute_name || attr.name; const v = attr.attribute_value || attr.value;
                if (k && v && !specs[k]) specs[k] = v;
            });
        }
        
        const rootKeys = ['ram', 'processor', 'storage', 'os', 'vga', 'brand', 'tipe'];
        rootKeys.forEach(key => { if (res[key]) specs[key] = res[key]; });

        const result = {};
        Object.entries(specs).forEach(([k, v]) => {
            const keyClean = k.toLowerCase().replace(/[^a-z0-9]/g, '');
            if (SKIP_KEYS.has(keyClean) || SKIP_KEYS.has(k.toLowerCase()) || !v || v === '-') return;
            result[k] = v;
        });
        return result;
    }

    function renderSpesifikasi(containerEl, specs) {
        const entries = Object.entries(specs);
        if (entries.length === 0) { containerEl.innerHTML = '<div class="col-span-2 text-gray-400 italic text-[10px] py-1">Spesifikasi tidak tersedia.</div>'; return; }
        containerEl.innerHTML = entries.map(([label, val]) => `
            <div class="py-0.5">
                <div class="font-bold text-gray-400 text-[9px] uppercase">${label.replace('_', ' ')}</div>
                <div class="font-semibold text-[#676a6c]">${val}</div>
            </div>
        `).join('');
    }

    function loadAsetDetail(asetId) {
        const panelLoading = document.getElementById('panel-aset-loading'); const panelDetail = document.getElementById('panel-aset-detail');
        if (!asetId) { panelDetail.classList.add('hidden'); return; }
        panelLoading.classList.remove('hidden'); panelDetail.classList.add('hidden');
        
        fetch('/lending/aset-detail/' + asetId)
            .then(res => res.json())
            .then(res => {
                panelLoading.classList.add('hidden'); panelDetail.classList.remove('hidden');
                document.getElementById('aset-no-aset').textContent = res.no_aset || '—';
                document.getElementById('aset-no-sap').textContent = res.no_sap || '—';
                document.getElementById('aset-kondisi').textContent = res.kondisi || '—';
                document.getElementById('aset-keterangan').textContent = res.keterangan || 'Tidak ada catatan.';
                renderSpesifikasi(document.getElementById('aset-spesifikasi'), parseSpesifikasi(res));
                
                const imgWrap = document.getElementById('aset-foto-wrap');
                if (res.url_foto) {
                    const src = res.url_foto.startsWith('http') ? res.url_foto : '/storage/' + res.url_foto;
                    document.getElementById('aset-foto').src = src; imgWrap.classList.remove('hidden');
                    document.getElementById('aset-foto').parentElement.onclick = () => showPhotoZoom(src, 'FOTO UNIT LAPTOP AWAL');
                } else { imgWrap.classList.add('hidden'); }
                
                const qrWrap = document.getElementById('aset-qr-wrap'); const qrCode = res.rfid_code || res.no_aset;
                if (qrCode) {
                    const qrUrl = 'https://api.qrserver.com/v1/create-qr-code/?size=150x150&data=' + encodeURIComponent(qrCode);
                    document.getElementById('aset-qr-img').src = qrUrl; qrWrap.classList.remove('hidden');
                    document.getElementById('aset-qr-trigger').onclick = () => showPhotoZoom(qrUrl, 'QR/RFID TAG: ' + qrCode);
                } else { qrWrap.classList.add('hidden'); }
            });
    }

    function bukaModalSerahTerima(idAssignment) {
        document.getElementById('form-lending-serah').action = '/lending/submit-serah-terima/' + idAssignment;
        bukaModal('modal-serah-terima');
    }

    function bukaModalPengembalian(idAssignment, noAset) {
        document.getElementById('lbl-pengembalian-aset').textContent = noAset;
        document.getElementById('form-action-pengembalian').action = '/lending/ajukan-pengembalian/' + idAssignment;
        document.getElementById('input-foto-pengembalian').value = ''; 
        document.getElementById('input-pdf-pengembalian').value = '';
        document.getElementById('preview-foto-pengembalian').classList.add('hidden'); 
        document.getElementById('label-pdf-pengembalian').classList.add('hidden');
        bukaModal('modal-pengembalian');
    }

    function previewFotoPengembalian(input) {
        const previewWrap = document.getElementById('preview-foto-pengembalian');
        const img = document.getElementById('img-preview-pengembalian');
        const namaEl = document.getElementById('nama-foto-pengembalian');
        if (input.files && input.files[0]) {
            const reader = new FileReader();
            reader.onload = e => { img.src = e.target.result; namaEl.textContent = input.files[0].name; previewWrap.classList.remove('hidden'); };
            reader.readAsDataURL(input.files[0]);
        } else { previewWrap.classList.add('hidden'); }
    }

    function labelPdfPengembalian(input) {
        const labelWrap = document.getElementById('label-pdf-pengembalian'); const namaEl = document.getElementById('nama-pdf-pengembalian');
        if (input.files && input.files[0]) { namaEl.textContent = input.files[0].name; labelWrap.classList.remove('hidden'); } 
        else { labelWrap.classList.add('hidden'); }
    }
function bukaModalValidasiBesar(btnElement) {
        const id = btnElement.getAttribute('data-id'); 
        const status = btnElement.getAttribute('data-status');
        const deskripsi = btnElement.getAttribute('data-deskripsi'); 
        const noAset = btnElement.getAttribute('data-no-aset');
        const user = btnElement.getAttribute('data-user'); 
        const dept = btnElement.getAttribute('data-user-dept'); // Pastikan konsisten
        const lokasi = btnElement.getAttribute('data-lokasi'); 
        const asetId = btnElement.getAttribute('data-aset-id'); // Titik rawan error jika kosong
        const fotoUrl = btnElement.getAttribute('data-foto'); 
        const pdfUrl = btnElement.getAttribute('data-pdf');

        // PENGAMAN TAMBAHAN: Hentikan eksekusi jika asetId tidak valid agar tidak merusak fungsi renderSpesifikasi
        if (!asetId) {
            console.warn("Peringatan: Aset ID tidak ditemukan pada task #" + id);
        }

        let urlAction, headerTitle, headerColorClass;
        if (status === 'menunggu_approval_atasan') {
            urlAction = '/lending/validate-lending/' + id; 
            headerTitle = '<i class="fa fa-gavel"></i> Validasi Persetujuan Atasan'; 
            headerColorClass = '#ed5565';
        } else if (status === 'menunggu_approval_pengembalian') {
            urlAction = '/lending/validate-pengembalian/' + id; 
            headerTitle = '<i class="fa fa-undo"></i> Validasi Pengajuan Pengembalian'; 
            headerColorClass = '#9b59b6';
        } else {
            urlAction = '/lending/validate-bast-final/' + id; 
            headerTitle = '<i class="fa fa-gavel"></i> Verifikasi Final BAST'; 
            headerColorClass = '#ed5565';
        }

        document.getElementById('form-lending-validasi').action = urlAction;
        document.getElementById('val-header-title').innerHTML = headerTitle;
        document.getElementById('val-header-bar').style.backgroundColor = headerColorClass;
        document.getElementById('btn-kirim-keputusan').style.backgroundColor = headerColorClass;
        document.getElementById('lbl-val-id-aset').textContent = 'Task #' + id;
        document.getElementById('lbl-val-deskripsi').textContent = deskripsi;
        document.getElementById('lbl-val-user').innerHTML = `<span class="font-bold">${user}</span><br><span class="text-[9px] text-gray-400 block mt-0.5"><i class="fa fa-building-o"></i> ${dept} &bull; <i class="fa fa-map-marker"></i> ${lokasi}</span>`;
        document.getElementById('lbl-val-no-aset').textContent = noAset || '—';

        const docBox = document.getElementById('val-dokumen-box'); 
        const docTitle = document.getElementById('val-dokumen-title');
        
        if (status === 'menunggu_verifikasi_final') {
            docBox.classList.remove('hidden'); 
            docTitle.innerHTML = '<i class="fa fa-folder-open"></i> Dokumen Verifikasi Final BAST';
            document.getElementById('val-link-foto').href = fotoUrl || '#'; 
            document.getElementById('val-link-pdf').href = pdfUrl || '#';
        } else if (status === 'menunggu_approval_pengembalian' && (fotoUrl || pdfUrl)) {
            docBox.classList.remove('hidden'); 
            docTitle.innerHTML = '<i class="fa fa-folder-open"></i> Dokumen Bukti Pengembalian';
            document.getElementById('val-link-foto').href = fotoUrl || '#'; 
            document.getElementById('val-link-pdf').href = pdfUrl || '#';
        } else { 
            docBox.classList.add('hidden'); 
        }

        const specDiv = document.getElementById('val-aset-spesifikasi');
        specDiv.innerHTML = '<div class="col-span-2 text-gray-400 py-2"><i class="fa fa-spinner fa-spin"></i> Menarik spesifikasi...</div>';
        
        // Eksekusi penarikan data spesifikasi perangkat lunak via endpoint
        if (asetId) {
            fetch('/lending/aset-detail/' + asetId)
                .then(res => res.json())
                .then(res => renderSpesifikasi(specDiv, parseSpesifikasi(res)))
                .catch(err => {
                    specDiv.innerHTML = '<div class="col-span-2 text-red-400 text-[10px] py-2">Gagal memuat spesifikasi alat.</div>';
                });
        } else {
            specDiv.innerHTML = '<div class="col-span-2 text-gray-400 italic text-[10px] py-2">ID Perangkat tidak terdeteksi.</div>';
        }
        
        bukaModal('modal-validasi-besar');
    }
    function bukaModalHistoriKirim(id) {
        bukaModal('modal-histori'); 
        document.getElementById('histori-content').innerHTML = '<div class="text-center py-4"><i class="fa fa-spinner fa-spin text-xl text-[#1ab394]"></i></div>';
        fetch('/lending/task-history/' + id)
            .then(r => r.json())
            .then(data => {
                document.getElementById('histori-content').innerHTML = data.logs.map(log => `
                    <div class="border-l-2 border-[#1ab394] pl-2 py-1 mb-2 animate-fadeIn">
                        <div class="font-bold text-[10px] text-[#1ab394] uppercase tracking-wide">${log.status_activity}</div>
                        <div class="text-[9px] text-gray-400 font-mono">${log.formatted_time}</div>
                        <div class="text-xs mt-0.5 text-gray-700 font-medium">${log.notes || 'Status diperbarui.'}</div>
                        <div class="text-[10px] text-gray-400 italic mt-0.5">Oleh: ${log.actor_name}</div>
                    </div>
                `).join('');
            })
            .catch(err => {
                document.getElementById('histori-content').innerHTML = '<div class="text-red-500 text-xs py-2"><i class="fa fa-warning"></i> Gagal memuat log kronologis sirkulasi.</div>';
            });
    }

    function showPhotoZoom(imageUrl, titleText) {
        document.getElementById('qr-zoom-img').src = imageUrl;
        document.getElementById('zoom-title-teks').innerText = titleText.toUpperCase();
        document.getElementById('qr-zoom-text').innerText = titleText;
        document.getElementById('qr-zoom-modal').classList.remove('hidden');
        document.body.style.overflow = 'hidden';
    }

    function hidePhotoZoom() {
        document.getElementById('qr-zoom-modal').classList.add('hidden'); document.body.style.overflow = '';
        document.getElementById('qr-zoom-img').src = '';
    }

    ['modal-tambah','modal-validasi-besar','modal-histori','qr-zoom-modal','modal-serah-terima','modal-pengembalian'].forEach(id => {
        const el = document.getElementById(id);
        if (el) el.addEventListener('click', function(e) { if (e.target === el) { el.classList.add('hidden'); document.body.style.overflow = ''; } });
    });
</script>
@endsection     