@extends('layouts.app')

@section('title', 'Preventive Maintenance')

@push('styles')
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.11/css/jquery.dataTables.min.css">
    <link rel="stylesheet" href="https://cdn.datatables.net/buttons/2.4.2/css/buttons.dataTables.min.css">
    <link rel="stylesheet" href="https://cdn.datatables.net/responsive/2.5.0/css/responsive.dataTables.min.css">
    <style>
        .dataTables_wrapper { width:100% !important; max-width:100% !important; clear:both !important; }

        #preventif-table {
            table-layout: fixed !important;
            width: 100% !important;
            border-collapse: collapse !important;
            border: none !important;
        }
        #preventif-table th {
            background-color: #f8fafc !important;
            color: #475569 !important;
            font-size: 10px !important;
            font-weight: 800 !important;
            text-transform: uppercase !important;
            letter-spacing: 0.05em !important;
            border-top: none !important;
            border-left: none !important;
            border-right: none !important;
            border-bottom: 2px solid #e2e8f0 !important;
            padding: 12px 10px !important;
            vertical-align: middle !important;
        }
        #preventif-table td {
            border-top: none !important;
            border-left: none !important;
            border-right: none !important;
            border-bottom: 1px solid #f1f5f9 !important;
            padding: 12px 10px !important;
            vertical-align: middle !important;
            font-size: 11px !important;
            word-wrap: break-word !important;
            white-space: normal !important;
        }

        .row-check, #check-all-prev { width: 15px; height: 15px; cursor: pointer; accent-color: #1ab394; }
        #preventif-table tbody tr:has(.row-check:checked) { background-color: #ecfdf5 !important; }

        .custom-scroll::-webkit-scrollbar { width: 5px; height: 5px; }
        .custom-scroll::-webkit-scrollbar-track { background: #f8fafc; }
        .custom-scroll::-webkit-scrollbar-thumb { background-color: #cbd5e1; border-radius: 4px; }

        .aksi-wrap { display:flex; flex-direction:column; gap:6px; width:100%; min-width:140px; padding:0 4px; }
        .btn-aksi {
            width:100%;
            display:flex; align-items:center; justify-content:center; gap:6px;
            padding:6px 12px;
            border-radius:6px;
            font-size:10.5px; font-weight:700;
            cursor:pointer; text-decoration:none !important;
            transition: all .15s;
            box-sizing:border-box;
        }
        .btn-aksi-log {
            background:#ecfdf5; border:1px solid #34d399; color:#047857;
        }
        .btn-aksi-log:hover { background:#d1fae5; }
        .btn-aksi-pdf {
            background:#475569; border:1px solid #475569; color:#fff !important;
        }
        .btn-aksi-pdf:hover { background:#334155; border-color:#334155; }
        .btn-aksi-batal {
            background:#fff; border:1px solid #f87171; color:#dc2626 !important;
        }
        .btn-aksi-batal:hover { background:#fef2f2; }
        .btn-aksi-acc {
            background:#1ab394; border:1px solid #1ab394; color:#fff !important;
        }
        .btn-aksi-acc:hover { background:#18a689; }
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
<div class="w-full h-screen overflow-y-auto flex flex-col bg-[#f3f3f4] m-0 p-0" id="main-view-wrapper">

    {{-- TOAST ALERTS --}}
    @if(session('toast_success'))
        <div class="mx-6 mt-4 p-3 bg-[#1ab394] text-white rounded shadow-sm text-xs font-bold flex items-center justify-between animate-fadeIn">
            <div class="flex items-center gap-2"><i class="fa fa-check-circle text-base"></i><span>{{ session('toast_success') }}</span></div>
            <button type="button" onclick="this.parentElement.remove()" class="bg-transparent border-0 text-white font-bold cursor-pointer text-base leading-none">&times;</button>
        </div>
    @endif
    @if(session('toast_warning'))
        <div class="mx-6 mt-4 p-3 bg-[#f8ac59] text-white rounded shadow-sm text-xs font-bold flex items-center justify-between animate-fadeIn">
            <div class="flex items-center gap-2"><i class="fa fa-exclamation-triangle text-base"></i><span>{{ session('toast_warning') }}</span></div>
            <button type="button" onclick="this.parentElement.remove()" class="bg-transparent border-0 text-white font-bold cursor-pointer text-base leading-none">&times;</button>
        </div>
    @endif
    @if(session('toast_error'))
        <div class="mx-6 mt-4 p-3 bg-[#ed5565] text-white rounded shadow-sm text-xs font-bold flex items-center justify-between animate-fadeIn">
            <div class="flex items-center gap-2"><i class="fa fa-times-circle text-base"></i><span>{{ session('toast_error') }}</span></div>
            <button type="button" onclick="this.parentElement.remove()" class="bg-transparent border-0 text-white font-bold cursor-pointer text-base leading-none">&times;</button>
        </div>
    @endif

    {{-- PAGE HEADER --}}
    <div class="bg-white border-b border-[#e7eaec] px-4 sm:px-6 py-5 flex flex-col sm:flex-row justify-between items-start sm:items-center gap-3 flex-shrink-0 shadow-sm">
        <div class="flex items-center gap-3">
            <div>
                <h2 class="text-xl font-light text-gray-700 mb-1">
                    <i class="fa fa-wrench text-[#1ab394] mr-1"></i> Preventive Maintenance Unit
                </h2>
                <div class="text-xs text-gray-400">
                    <span class="font-bold">Halo, {{ Auth::user()->nama ?? Auth::user()->name }}!</span>
                    Kelola checklist, gabung unduhan PDF terpilih, dan pantau riwayat pemeliharaan berkala perangkat operasional.
                </div>
            </div>
        </div>
        <div>
            <button type="button" onclick="bukaModalPilihAset(true)"
                class="bg-[#1ab394] text-white px-4 py-2 rounded text-xs font-semibold hover:bg-[#18a689] transition shadow-sm border-0 cursor-pointer flex items-center justify-center gap-1.5">
                <i class="fa fa-plus"></i> Mulai Preventive Baru
            </button>
        </div>
    </div>

    {{-- FILTER PANEL (LIVE SEARCH INSTAN) --}}
    <div class="px-4 sm:px-6 pt-6 flex-shrink-0">
        <div class="bg-white border border-[#e7eaec] rounded shadow-sm p-4">
            <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-5 gap-3 items-end">
                <div class="md:col-span-2">
                    <label class="block text-[10px] font-bold text-gray-500 uppercase mb-1">Cari Identitas / Personil</label>
                    <div class="relative">
                        <input type="text" id="custom-live-search" oninput="triggerFilter()"
                            placeholder="No. Accounting, SAP, Pemakai, Lokasi..." autocomplete="off"
                            class="w-full border border-gray-300 rounded px-3 py-1.5 text-xs focus:outline-none focus:border-[#1ab394] font-medium pr-8">
                        <i class="fa fa-search absolute right-3 top-2 text-gray-400 text-xs pointer-events-none"></i>
                    </div>
                </div>

                <div>
                    <label class="block text-[10px] font-bold text-gray-500 uppercase mb-1">PT Pemilik</label>
                    <select id="filter-pt" onchange="triggerFilter()" class="w-full bg-white border border-gray-300 rounded px-2.5 py-1.5 text-xs focus:outline-none text-gray-600 cursor-pointer font-semibold">
                        <option value="">-- Semua PT Pemilik --</option>
                        @foreach(\App\Models\MasterPtPemilik::where('is_active', true)->orderBy('nama_pt')->get() as $pt)
                            <option value="{{ $pt->nama_pt }}">{{ $pt->nama_pt }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-[10px] font-bold text-gray-500 uppercase mb-1">Status Dokumen</label>
                    <select id="filter-status" onchange="triggerFilter()" class="w-full bg-white border border-gray-300 rounded px-2.5 py-1.5 text-xs focus:outline-none text-gray-600 cursor-pointer font-semibold">
                        <option value="">-- Semua Status --</option>
                        <option value="selesai">Selesai (Aktif)</option>
                        <option value="menunggu_batal">Menunggu Batal</option>
                        <option value="dibatalkan">Dibatalkan</option>
                    </select>
                </div>

                <div class="flex gap-2">
                    <button type="button" onclick="triggerFilter()"
                        class="flex-1 bg-[#1ab394] text-white px-3 py-1.5 rounded text-xs font-semibold hover:bg-[#18a689] border-0 cursor-pointer shadow-sm transition flex items-center justify-center gap-1">
                        <i class="fa fa-filter"></i> Saring
                    </button>
                    <button type="button" onclick="resetFilter()"
                        class="flex-1 bg-gray-500 text-white px-3 py-1.5 rounded text-xs font-semibold hover:bg-gray-600 border-0 cursor-pointer shadow-sm transition flex items-center justify-center gap-1">
                        <i class="fa fa-refresh"></i> Reset
                    </button>
                </div>
            </div>
        </div>
    </div>

    {{-- TABEL DATA CONTAINER --}}
    <div class="p-4 sm:px-6 pb-6 flex-1 w-full">
        <div class="bg-white border border-[#e7eaec] rounded shadow-sm p-4 sm:p-6 mb-12 w-full overflow-hidden space-y-4">
            <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-3 mb-2 border-b border-gray-100 pb-3">
                <h3 class="text-sm font-bold text-gray-700 uppercase tracking-wide flex items-center gap-2 m-0">
                    <i class="fa fa-history text-[#1ab394]"></i> Log Riwayat Pelaksanaan Preventive
                </h3>
                <div class="flex flex-wrap items-center gap-2">
                    <span id="selected-info-prev" class="text-[10px] font-semibold text-gray-500">
                        Centang kotak baris untuk menggabungkan &amp; mengunduh PDF dalam 1 file
                    </span>
                    <button type="button" id="btn-bulk-download-pdf" onclick="konfirmasiDownloadBulkPdf()"
                        class="hidden bg-[#1ab394] hover:bg-[#18a689] text-white px-3 py-1.5 rounded text-[11px] font-bold border-0 cursor-pointer shadow-xs transition flex items-center gap-1.5">
                        <i class="fa fa-file-pdf-o"></i>
                        <span>Download PDF Gabungan (<span id="count-bulk-pdf">0</span>)</span>
                    </button>
                    <div id="dt-buttons-container" class="flex flex-wrap gap-1" style="display:none;"></div>
                </div>
            </div>

            <div class="w-full overflow-x-auto block" id="desktop-table-wrapper">
                <table id="preventif-table" class="w-full text-xs align-middle">
                    <thead>
                        <tr>
                            <th class="text-center no-export" style="width: 34px;">
                                <input type="checkbox" id="check-all-prev" title="Pilih semua dokumen aktif">
                            </th>
                            <th class="text-center no-export" style="width: 100px;">NOMOR IT (QR)</th>
                            <th class="text-left" style="width: 210px;">IDENTITAS &amp; ADMINISTRASI ASET</th>
                            <th class="text-left" style="width: 165px;">TANGGAL &amp; PELAKSANA</th>
                            <th class="text-left" style="width: 195px;">PEMEGANG &amp; PENEMPATAN</th>
                            <th class="text-left" style="min-width: 200px;">CATATAN &amp; STATUS</th>
                            <th class="text-center no-export" style="width: 165px;">AKSI</th>
                        </tr>
                    </thead>
                    <tbody class="text-[#676a6c]">
                        @php
                            $userRole   = strtolower(Auth::user()->role ?? '');
                            $isApprover = in_array($userRole, ['supervisor', 'admin']);
                            $userId     = (int) Auth::id();
                        @endphp
                        @forelse($riwayat as $row)
                            @php
                                $kodeQr = $row->rfid_code ?: $row->no_aset;
                                $qrUrlModal = "https://api.qrserver.com/v1/create-qr-code/?size=250x250&data=" . urlencode($kodeQr);
                                $statusRecord = strtolower($row->status ?? 'selesai');
                                $isOwner = ((int) $row->teknisi_id === $userId);
                                $isDibatalkan = ($statusRecord === 'dibatalkan');
                            @endphp
                            <tr class="hover:bg-gray-50/80 transition"
                                data-pt="{{ $row->pt_pemilik_nama ?: 'PT. Wismilak Inti Makmur Tbk' }}"
                                data-status="{{ $statusRecord }}"
                                data-no-aset="{{ $row->no_aset }}">

                                {{-- 0. CHECKBOX SELEKSI GABUNG PDF --}}
                                <td class="text-center">
                                    @if(!$isDibatalkan)
                                        <input type="checkbox" class="row-check" value="{{ $row->id }}" data-no-aset="{{ $row->no_aset }}" title="Pilih untuk gabung PDF">
                                    @else
                                        <span class="text-gray-300 text-[10px]" title="Dokumen dibatalkan tidak dapat digabung">—</span>
                                    @endif
                                </td>

                                {{-- 1. QR --}}
                                <td class="text-center">
                                    <div class="flex flex-col items-center justify-center gap-1 mx-auto cursor-pointer" onclick="bukaModalQr('{{ $qrUrlModal }}', '{{ $kodeQr }}')">
                                        <img src="https://api.qrserver.com/v1/create-qr-code/?size=38x38&data={{ urlencode($kodeQr) }}" class="w-9 h-9 border rounded p-0.5 bg-white shadow-3xs" alt="QR">
                                        <span class="font-mono text-[9px] font-bold text-emerald-800 bg-emerald-50 border border-emerald-200 px-1 rounded break-all max-w-[95px]">
                                            {{ $row->rfid_code ?: '—' }}
                                        </span>
                                    </div>
                                </td>

                                {{-- 2. IDENTITAS --}}
                                <td class="text-left font-mono text-[10px] text-gray-500">
                                    <div class="space-y-0.5">
                                        <div>No. Accounting: <span class="font-bold text-gray-700">{{ $row->no_aset }}</span></div>
                                        <div>Nomor SAP: <span class="font-bold text-gray-700">{{ $row->no_sap ?: '—' }}</span></div>
                                        <div>Nomor Garansi: <span class="font-bold text-gray-700">{{ $row->nomor_garansi ?: '—' }}</span></div>
                                        <div class="pt-0.5">
                                            <span class="inline-block font-sans font-bold text-teal-800 bg-teal-50 border border-teal-200 px-1.5 py-0.5 rounded text-[10px] truncate max-w-full">
                                                <i class="fa fa-building text-teal-600 mr-1"></i>{{ $row->pt_pemilik_nama ?: 'PT. Wismilak Inti Makmur Tbk' }}
                                            </span>
                                        </div>
                                    </div>
                                </td>

                                {{-- 3. TANGGAL & PELAKSANA --}}
                                <td class="text-left font-mono text-[10px]">
                                    <div class="space-y-1">
                                        <div class="font-bold text-gray-800 text-xs flex items-center gap-1.5 leading-tight">
                                            <i class="fa fa-calendar-check-o text-[#1ab394]"></i>
                                            <span>{{ date('d/m/Y', strtotime($row->tanggal_pelaksanaan)) }}</span>
                                        </div>
                                        <div class="text-[11px] text-gray-600 font-medium font-sans flex items-center gap-1.5 leading-tight">
                                            <i class="fa fa-user-circle-o text-gray-400"></i>
                                            <span>{{ $row->teknisi_nama }}</span>
                                        </div>
                                        <div class="text-[10px] text-gray-400 leading-tight">
                                            Host: {{ $row->hostname ?: '—' }}
                                        </div>
                                    </div>
                                </td>

                                {{-- 4. PEMEGANG & PENEMPATAN --}}
                                <td class="text-left text-xs">
                                    <div class="space-y-0.5">
                                        <div class="flex items-center gap-1.5 font-bold text-gray-900 leading-tight">
                                            <i class="fa fa-user text-gray-400 text-[10px] w-3 text-center shrink-0"></i>
                                            <span>{{ $row->pemakai_nama }}</span>
                                        </div>
                                        <div class="flex items-center gap-1.5 text-[11px] text-gray-700 font-medium leading-tight">
                                            <i class="fa fa-building text-gray-400 text-[10px] w-3 text-center shrink-0"></i>
                                            <span>{{ $row->departemen }} @if(!empty($row->sub_departemen)) - {{ $row->sub_departemen }} @endif</span>
                                        </div>
                                        <div class="flex items-center gap-1.5 text-[10px] text-gray-500 leading-tight">
                                            <i class="fa fa-map-marker text-gray-400 text-[10px] w-3 text-center shrink-0"></i>
                                            <span>{{ $row->lokasi_ruang }}</span>
                                        </div>
                                    </div>
                                </td>

                                {{-- 5. CATATAN & STATUS --}}
                                <td class="text-left">
                                    <div class="space-y-1.5">
                                        <div class="text-[10px] text-gray-600 bg-gray-50 border border-gray-200 rounded p-2 leading-relaxed italic">
                                            {{ $row->catatan_kondisi ?: 'Kondisi perangkat normal, tidak ada keluhan khusus.' }}
                                        </div>
                                        <div>
                                            @if($statusRecord === 'dibatalkan')
                                                <span class="inline-flex items-center gap-1 bg-red-100 text-red-700 border border-red-300 text-[9px] font-bold px-2 py-0.5 rounded uppercase">
                                                    <i class="fa fa-times-circle"></i> Dibatalkan
                                                </span>
                                                @if(!empty($row->alasan_batal))
                                                    <span class="block text-[9px] text-red-600 mt-0.5">Alasan: {{ $row->alasan_batal }}</span>
                                                @endif
                                            @elseif($statusRecord === 'menunggu_batal')
                                                <span class="inline-flex items-center gap-1 bg-amber-100 text-amber-800 border border-amber-300 text-[9px] font-bold px-2 py-0.5 rounded uppercase animate-pulse">
                                                    <i class="fa fa-clock-o"></i> Menunggu Batal (Spv)
                                                </span>
                                                @if(!empty($row->alasan_batal))
                                                    <span class="block text-[9px] text-amber-700 mt-0.5">Diajukan: {{ $row->requested_batal_nama ?? 'Teknisi' }} ("{{ $row->alasan_batal }}")</span>
                                                @endif
                                            @else
                                                <span class="inline-flex items-center gap-1 bg-emerald-50 text-emerald-700 border border-emerald-200 text-[9px] font-bold px-2 py-0.5 rounded uppercase">
                                                    <i class="fa fa-check"></i> Selesai
                                                </span>
                                            @endif
                                        </div>
                                    </div>
                                </td>

                                {{-- 6. AKSI --}}
                                <td class="text-center">
                                    <div class="aksi-wrap">
                                        <button type="button" onclick="bukaModalRincian({{ $row->id }})" class="btn-aksi btn-aksi-log">
                                            <i class="fa fa-history"></i> Activity Log
                                        </button>

                                        @if(!$isDibatalkan)
                                            <a href="{{ route('master_aset.preventif.download', $row->id) }}" class="btn-aksi btn-aksi-pdf">
                                                <i class="fa fa-download"></i> Download PDF
                                            </a>
                                        @endif

                                        @if($statusRecord === 'menunggu_batal' && $isApprover)
                                            <button type="button" onclick="bukaModalApprovalBatal({{ $row->id }}, '{{ addslashes($row->no_aset) }}', '{{ addslashes($row->alasan_batal ?? '') }}', '{{ addslashes($row->requested_batal_nama ?? 'Staff') }}')" 
                                                    class="btn-aksi btn-aksi-acc">
                                                <i class="fa fa-gavel"></i> Konfirmasi Batal
                                            </button>
                                        @elseif($statusRecord === 'selesai' && $isOwner)
                                            <button type="button" onclick="bukaModalRequestBatal({{ $row->id }}, '{{ addslashes($row->no_aset) }}')" 
                                                    class="btn-aksi btn-aksi-batal">
                                                <i class="fa fa-times"></i> Batalkan
                                            </button>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td></td>
                                <td></td>
                                <td></td>
                                <td></td>
                                <td class="text-center py-6 text-gray-400 font-light text-xs">
                                    <i class="fa fa-inbox text-base mr-1"></i> Belum ada riwayat preventive maintenance.
                                </td>
                                <td></td>
                                <td></td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{-- PAGINATION --}}
            <div class="mt-4 flex flex-col sm:flex-row items-center justify-between gap-3 px-1 border-t border-gray-100 pt-4" id="pagination-wrapper">
                <div class="flex items-center gap-3 text-xs text-gray-500 font-medium">
                    <span>Menampilkan {{ $riwayat->firstItem() ?? 0 }}–{{ $riwayat->lastItem() ?? 0 }} dari {{ $riwayat->total() }} data</span>
                </div>
                <div class="flex flex-wrap items-center gap-1">
                    @if($riwayat->lastPage() > 1)
                        {{ $riwayat->links() }}
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>

{{-- FORM HIDDEN DOWNLOAD BULK PDF --}}
<form id="form-bulk-download-pdf" action="{{ route('master_aset.preventif.download_bulk') }}" method="POST" class="hidden">
    @csrf
    <input type="hidden" name="ids" id="input-bulk-pdf-ids" value="">
</form>

{{-- MODAL KONFIRMASI & WARNING CUSTOM (PENGGANTI ALERT BAWAAN) --}}
<div id="modal-prev-confirm" class="fixed inset-0 bg-black/60 z-[160] flex items-center justify-center hidden backdrop-blur-xs p-4">
    <div class="bg-white rounded-xl shadow-2xl w-full max-w-md overflow-hidden border border-gray-200 animate-fadeIn" onclick="event.stopPropagation()">
        <div id="pconfirm-header" class="bg-[#1ab394] px-5 py-3 text-white font-bold text-xs uppercase flex items-center justify-between">
            <span class="flex items-center gap-2">
                <i id="pconfirm-header-icon" class="fa fa-question-circle"></i>
                <span id="pconfirm-header-title">Konfirmasi Tindakan</span>
            </span>
            <button type="button" onclick="tutupPrevConfirm()" class="text-white text-lg font-light bg-transparent border-0 cursor-pointer outline-none leading-none">&times;</button>
        </div>

        <div class="p-5 text-xs text-gray-700 space-y-3 bg-white">
            <div class="flex items-start gap-3">
                <div id="pconfirm-icon-box" class="w-10 h-10 rounded-full bg-emerald-100 text-[#1ab394] flex items-center justify-center shrink-0 text-lg">
                    <i id="pconfirm-body-icon" class="fa fa-file-pdf-o"></i>
                </div>
                <div>
                    <h4 id="pconfirm-title" class="font-bold text-sm text-gray-800 m-0">Konfirmasi</h4>
                    <p id="pconfirm-message" class="text-gray-500 text-xs mt-1 m-0 leading-relaxed"></p>
                </div>
            </div>

            <ul id="pconfirm-details" class="hidden m-0 pl-4 space-y-1 text-[11px] leading-relaxed text-gray-600 list-disc bg-gray-50 border border-gray-200 rounded p-2.5"></ul>

            <div id="pconfirm-alert-box" class="bg-amber-50 border border-amber-200 p-2.5 rounded text-amber-800 text-[11px] leading-relaxed flex items-start gap-2">
                <i class="fa fa-warning mt-0.5 text-amber-600 shrink-0"></i>
                <span id="pconfirm-note"></span>
            </div>
        </div>

        <div class="px-5 py-3 bg-gray-50 border-t border-gray-100 flex justify-end gap-2">
            <button type="button" id="btn-pconfirm-cancel" onclick="tutupPrevConfirm()" class="px-3.5 py-1.5 text-xs text-gray-600 bg-white border border-gray-300 rounded font-semibold hover:bg-gray-100 transition cursor-pointer">
                Periksa Lagi
            </button>
            <button type="button" id="btn-pconfirm-execute" class="px-4 py-1.5 bg-[#1ab394] hover:bg-[#18a689] text-white rounded font-bold text-xs cursor-pointer shadow-3xs transition border-0">
                Ya, Lanjutkan
            </button>
        </div>
    </div>
</div>

{{-- MODAL 1: REQUEST PEMBATALAN --}}
<div id="modal-request-batal" class="fixed inset-0 bg-black/60 z-[140] flex items-center justify-center hidden backdrop-blur-xs p-4">
    <div class="bg-white rounded-xl shadow-2xl w-full max-w-md overflow-hidden border border-gray-200 animate-fadeIn" onclick="event.stopPropagation()">
        <div class="bg-red-600 px-5 py-3 text-white font-bold text-xs uppercase flex items-center justify-between">
            <span class="flex items-center gap-2">
                <i class="fa fa-exclamation-triangle"></i> Pembatalan Preventive Maintenance
            </span>
            <button type="button" onclick="tutupModalRequestBatal()" class="text-white text-lg font-light bg-transparent border-0 cursor-pointer outline-none">&times;</button>
        </div>
        <form id="form-request-batal" method="POST" action="" class="p-5 space-y-4 m-0 text-xs" novalidate>
            @csrf
            <div>
                <span class="text-gray-400 uppercase font-bold text-[10px] block mb-1">Aset yang Dibatalkan</span>
                <span id="txt-batal-noaset" class="font-bold text-sm text-gray-800 font-mono block">—</span>
            </div>
            <div>
                <label class="block font-bold text-gray-700 uppercase tracking-wide text-[11px] mb-1">
                    Alasan Pembatalan <span class="text-red-500">*</span>
                </label>
                <textarea name="alasan_batal" id="input-alasan-batal" rows="3" required
                          placeholder="Jelaskan alasan pembatalan (misal: salah input unit aset, data salah, dsb)..."
                          class="w-full border border-gray-300 rounded p-2.5 text-xs focus:outline-none focus:border-red-500 font-medium"></textarea>
            </div>
            <div class="bg-amber-50 border border-amber-200 p-2.5 rounded text-amber-800 text-[11px] leading-relaxed flex items-start gap-2">
                <i class="fa fa-info-circle mt-0.5 text-amber-600"></i>
                <span>Pengajuan pembatalan ini akan diteruskan ke <strong>Supervisor / Admin</strong> untuk diverifikasi sebelum status preventive dibatalkan resmi.</span>
            </div>
            <div class="pt-2 border-t border-gray-100 flex justify-end gap-2">
                <button type="button" onclick="tutupModalRequestBatal()" class="px-3.5 py-1.5 text-xs text-gray-600 bg-white border border-gray-300 rounded font-semibold hover:bg-gray-100 cursor-pointer">
                    Batal
                </button>
                <button type="button" onclick="konfirmasiSubmitRequestBatal()" class="px-4 py-1.5 bg-red-600 hover:bg-red-700 text-white rounded font-bold text-xs cursor-pointer border-0 shadow-sm">
                    Kirim Pengajuan
                </button>
            </div>
        </form>
    </div>
</div>

{{-- MODAL 2: KONFIRMASI APPROVAL BATAL OLEH SUPERVISOR / ADMIN --}}
<div id="modal-approval-batal" class="fixed inset-0 bg-black/60 z-[140] flex items-center justify-center hidden backdrop-blur-xs p-4">
    <div class="bg-white rounded-xl shadow-2xl w-full max-w-md overflow-hidden border border-gray-200 animate-fadeIn" onclick="event.stopPropagation()">
        <div class="bg-[#1ab394] px-5 py-3 text-white font-bold text-xs uppercase flex items-center justify-between">
            <span class="flex items-center gap-2">
                <i class="fa fa-gavel"></i> Konfirmasi Pembatalan Preventive
            </span>
            <button type="button" onclick="tutupModalApprovalBatal()" class="text-white text-lg font-light bg-transparent border-0 cursor-pointer outline-none">&times;</button>
        </div>
        <form id="form-approval-batal" method="POST" action="" class="p-5 space-y-4 m-0 text-xs">
            @csrf
            <div>
                <span class="text-gray-400 uppercase font-bold text-[10px] block mb-0.5">Aset Terkait</span>
                <span id="txt-appr-noaset" class="font-bold text-sm text-gray-800 font-mono block">—</span>
            </div>
            <div class="bg-red-50 border border-red-200 rounded p-3 text-red-900 space-y-1">
                <span class="text-[10px] font-bold text-red-700 uppercase block">Alasan Pengajuan (<span id="txt-appr-pemohon">Penginput</span>):</span>
                <p id="txt-appr-alasan" class="m-0 italic font-medium leading-relaxed">—</p>
            </div>
            <div>
                <label class="block font-bold text-gray-700 uppercase tracking-wide text-[11px] mb-2">Keputusan Supervisor</label>
                <div class="grid grid-cols-2 gap-3">
                    <label class="border-2 border-emerald-300 bg-emerald-50/50 p-2.5 rounded-lg flex items-center gap-2 cursor-pointer">
                        <input type="radio" name="keputusan" value="acc" checked class="accent-[#1ab394]">
                        <span class="font-bold text-xs text-emerald-800">Setujui Batal (ACC)</span>
                    </label>
                    <label class="border-2 border-red-300 bg-red-50/50 p-2.5 rounded-lg flex items-center gap-2 cursor-pointer">
                        <input type="radio" name="keputusan" value="tolak" class="accent-red-600">
                        <span class="font-bold text-xs text-red-800">Tolak Pembatalan</span>
                    </label>
                </div>
            </div>
            <div>
                <label class="block font-bold text-gray-700 uppercase tracking-wide text-[11px] mb-1">Catatan Tambahan (Opsional)</label>
                <textarea name="catatan" rows="2" placeholder="Catatan evaluasi supervisor..."
                          class="w-full border border-gray-300 rounded p-2.5 text-xs focus:outline-none focus:border-[#1ab394] font-medium"></textarea>
            </div>
            <div class="pt-2 border-t border-gray-100 flex justify-end gap-2">
                <button type="button" onclick="tutupModalApprovalBatal()" class="px-3.5 py-1.5 text-xs text-gray-600 bg-white border border-gray-300 rounded font-semibold hover:bg-gray-100 cursor-pointer">
                    Periksa Lagi
                </button>
                <button type="button" onclick="konfirmasiSubmitApprovalBatal()" class="px-4 py-1.5 bg-[#1ab394] hover:bg-[#18a689] text-white rounded font-bold text-xs cursor-pointer border-0 shadow-sm">
                    Simpan Keputusan
                </button>
            </div>
        </form>
    </div>
</div>

{{-- MODAL 3: ACTIVITY LOG / RINCIAN CHECKLIST --}}
<div id="modal-rincian-checklist" class="fixed inset-0 bg-black/60 z-[120] flex items-center justify-center hidden backdrop-blur-sm p-4">
    <div class="bg-white rounded-xl shadow-2xl w-full max-w-2xl overflow-hidden border border-gray-200 animate-fadeIn flex flex-col max-h-[90vh]" onclick="event.stopPropagation()">
        <div class="bg-[#1ab394] px-5 py-3.5 text-white font-bold text-xs uppercase flex justify-between items-center shrink-0">
            <span class="flex items-center gap-2"><i class="fa fa-history"></i> Histori, Progres &amp; Rincian Preventive</span>
            <button type="button" onclick="tutupModalRincian()" class="text-white text-lg font-light bg-transparent border-0 cursor-pointer outline-none">&times;</button>
        </div>
        <div class="p-5 overflow-y-auto space-y-5 bg-[#f8f8f9] custom-scroll flex-1 text-xs">

            {{-- 1. RINGKASAN IDENTITAS & STATUS DOKUMEN --}}
            <div>
                <div class="flex items-center justify-between mb-2 border-b border-gray-200 pb-1.5">
                    <h5 class="text-[11px] font-bold text-[#1ab394] uppercase tracking-wider m-0 flex items-center gap-1.5">
                        <i class="fa fa-cube"></i> Ringkasan Identitas &amp; Pelaksanaan
                    </h5>
                    <span id="mdl-status-badge"></span>
                </div>
                <div class="bg-white p-3.5 rounded-lg border border-gray-200 shadow-xs grid grid-cols-2 sm:grid-cols-4 gap-3 font-mono">
                    <div>
                        <span class="text-[9px] text-gray-400 uppercase font-bold block mb-0.5 font-sans">No. Accounting</span>
                        <span id="mdl-no-aset" class="font-bold text-gray-800 block break-all text-[11px] leading-snug">—</span>
                    </div>
                    <div>
                        <span class="text-[9px] text-gray-400 uppercase font-bold block mb-0.5 font-sans">Nomor SAP</span>
                        <span id="mdl-no-sap" class="font-bold text-gray-800 block break-all text-[11px] leading-snug">—</span>
                    </div>
                    <div>
                        <span class="text-[9px] text-gray-400 uppercase font-bold block mb-0.5 font-sans">Nomor IT (QR)</span>
                        <span id="mdl-rfid" class="font-bold text-emerald-700 block break-all text-[11px] leading-snug">—</span>
                    </div>
                    <div>
                        <span class="text-[9px] text-gray-400 uppercase font-bold block mb-0.5 font-sans">Hostname</span>
                        <span id="mdl-hostname" class="font-bold text-gray-800 block break-all text-[11px] leading-snug">—</span>
                    </div>
                    <div class="col-span-2">
                        <span class="text-[9px] text-gray-400 uppercase font-bold block mb-0.5 font-sans">Pemegang / User</span>
                        <span id="mdl-pemakai" class="font-bold text-gray-800 block break-all text-[11px] leading-snug font-sans">—</span>
                    </div>
                    <div class="col-span-2">
                        <span class="text-[9px] text-gray-400 uppercase font-bold block mb-0.5 font-sans">Departemen &amp; Lokasi</span>
                        <span id="mdl-dept-lokasi" class="font-bold text-gray-800 block break-all text-[11px] leading-snug font-sans">—</span>
                    </div>
                    <div class="col-span-2 pt-1.5 border-t border-gray-100">
                        <span class="text-[9px] text-gray-400 uppercase font-bold block mb-0.5 font-sans">Tanggal Preventive</span>
                        <span id="mdl-tanggal" class="font-bold text-gray-800 block text-[11px] leading-snug">—</span>
                    </div>
                    <div class="col-span-2 pt-1.5 border-t border-gray-100">
                        <span class="text-[9px] text-gray-400 uppercase font-bold block mb-0.5 font-sans">Pelaksana / Teknisi</span>
                        <span id="mdl-teknisi" class="font-bold text-[#1ab394] block text-[11px] leading-snug font-sans">—</span>
                    </div>
                </div>
            </div>

            {{-- 2. KRONOLOGI PROGRES & ACTIVITY LOG (TIMELINE) --}}
            <div>
                <h5 class="text-[11px] font-bold text-[#1ab394] uppercase tracking-wider mb-2 border-b border-gray-200 pb-1.5 flex items-center gap-1.5">
                    <i class="fa fa-list-ol"></i> Kronologi Progres &amp; Activity Log
                </h5>
                <div class="bg-white border border-gray-200 rounded-lg p-4 shadow-xs">
                    <ul id="mdl-prev-timeline" class="relative border-l-[3px] border-gray-200 list-none p-0 pl-5 my-1 space-y-5 text-xs text-[#676a6c] ml-2">
                        <li class="text-gray-400 italic">Memuat kronologi aktivitas...</li>
                    </ul>
                </div>
            </div>

            {{-- 3. HASIL PEMERIKSAAN ITEM CHECKLIST SOP --}}
            <div>
                <h5 class="text-[11px] font-bold text-[#1ab394] uppercase tracking-wider mb-2 border-b border-gray-200 pb-1.5 flex items-center gap-1.5">
                    <i class="fa fa-check-square-o"></i> Hasil Pemeriksaan Checklist SOP
                </h5>
                <div class="bg-white border border-gray-200 rounded-lg overflow-hidden shadow-xs">
                    <table class="w-full text-left text-xs border-collapse">
                        <thead>
                            <tr class="bg-gray-100 text-gray-700 text-[10px] uppercase font-extrabold border-b border-gray-200">
                                <th class="py-2 px-3">Item Checklist SOP</th>
                                <th class="py-2 px-3 w-24 text-center">Status</th>
                            </tr>
                        </thead>
                        <tbody id="mdl-checklist-body" class="divide-y divide-gray-100"></tbody>
                    </table>
                </div>
            </div>

        </div>
        <div class="bg-white border-t border-gray-100 px-5 py-3 flex justify-end gap-2 shrink-0">
            <a id="mdl-download" href="#" class="btn-aksi btn-aksi-pdf" style="width:auto; padding:6px 16px;">
                <i class="fa fa-download"></i> Download PDF
            </a>
            <button type="button" onclick="tutupModalRincian()" class="px-4 py-1.5 text-xs text-gray-600 bg-white border border-gray-300 rounded-md font-bold hover:bg-gray-100 cursor-pointer">
                Tutup
            </button>
        </div>
    </div>
</div>

{{-- MODAL 4: PILIH ASET PREVENTIVE --}}
<div id="modal-cari-aset-prev" class="fixed inset-0 bg-black/60 z-[100] flex items-center justify-center hidden backdrop-blur-sm p-4">
    <div class="bg-white rounded-xl shadow-2xl w-full max-w-lg overflow-hidden border border-gray-200 animate-fadeIn flex flex-col max-h-[85vh]" onclick="event.stopPropagation()">
        <div class="bg-[#1ab394] px-5 py-3.5 text-white font-bold text-xs uppercase flex justify-between items-center shrink-0">
            <span class="flex items-center gap-2"><i class="fa fa-desktop"></i> Pilih Perangkat Terdistribusi</span>
            <button type="button" onclick="bukaModalPilihAset(false)" class="text-white text-lg font-light bg-transparent border-0 cursor-pointer outline-none">&times;</button>
        </div>
        <div class="p-5 space-y-3 overflow-hidden flex flex-col flex-1">
            <div class="relative shrink-0">
                <input type="text" id="input-cari-prev" autocomplete="off"
                       placeholder="Ketik No. IT (QR/RFID), No. Accounting, SAP, atau Hostname..."
                       class="w-full border-2 border-emerald-300 rounded-lg px-3.5 py-2.5 pl-9 text-xs focus:outline-none focus:border-[#1ab394] font-medium text-gray-700 bg-emerald-50/20 focus:bg-white transition">
                <i class="fa fa-search absolute left-3 top-3 text-emerald-600 text-xs"></i>
                <span id="spinner-prev-search" class="hidden absolute right-3 top-3 text-[#1ab394] text-xs"><i class="fa fa-spinner fa-spin"></i></span>
            </div>
            <div id="hasil-cari-prev-box" class="overflow-y-auto divide-y divide-gray-100 border border-gray-200 rounded-lg bg-white custom-scroll flex-1 max-h-64">
                <div class="p-4 text-xs text-gray-400 italic text-center">
                    <i class="fa fa-barcode text-base text-gray-300 block mb-1"></i>
                    Ketik minimal 2 karakter untuk mencari unit aktif terdistribusi...
                </div>
            </div>
        </div>
        <div class="bg-gray-50 border-t border-gray-100 px-5 py-2.5 flex justify-end shrink-0">
            <button type="button" onclick="bukaModalPilihAset(false)" class="px-4 py-1.5 text-xs text-gray-600 bg-white border border-gray-300 rounded font-bold hover:bg-gray-100 cursor-pointer">
                Tutup
            </button>
        </div>
    </div>
</div>

{{-- MODAL 5: PRATINJAU QR --}}
<div id="modal-qr-preview" class="fixed inset-0 bg-black/60 z-[110] flex items-center justify-center hidden backdrop-blur-sm animate-fadeIn p-4" onclick="tutupModalQr()">
    <div class="bg-white rounded-xl shadow-2xl w-full max-w-sm p-5 text-center flex flex-col items-center gap-4 border border-gray-100" onclick="event.stopPropagation()">
        <div class="text-gray-700 font-bold text-xs uppercase tracking-wider border-b border-gray-100 pb-3 w-full">PRATINJAU MEDIA</div>
        <div class="w-full aspect-square bg-gray-50 border border-gray-100 rounded-lg overflow-hidden flex items-center justify-center p-1 shadow-inner">
            <img id="img-qr-target" src="" class="max-w-full max-h-full object-contain select-none" alt="QR">
        </div>
        <div id="qr-modal-nomor-it" class="w-full bg-gray-50 border border-gray-100 text-gray-600 font-mono text-[10px] font-bold py-2 px-3 rounded-lg truncate tracking-tight shadow-sm text-center"></div>
        <button type="button" onclick="tutupModalQr()" class="w-full bg-gray-100 hover:bg-gray-200 text-gray-700 font-bold py-2.5 rounded-lg text-xs transition border-0 cursor-pointer">Tutup Tampilan</button>
    </div>
</div>

<script>
    var tablePreventif = null;
    var callbackPrevConfirm = null;

    var URL_REQ_BATAL_TPL  = @json(route('master_aset.preventif.ajukan_batal', ['id' => '__ID__']));
    var URL_APPR_BATAL_TPL = @json(route('master_aset.preventif.konfirmasi_batal', ['id' => '__ID__']));
    var URL_RINCIAN_TPL    = @json(route('master_aset.preventif.detail-rincian', ['id' => '__ID__']));
    var URL_DOWNLOAD_TPL   = @json(route('master_aset.preventif.download', ['id' => '__ID__']));

    function escHtmlPrev(str) {
        if (str === null || str === undefined) return '';
        return String(str).replace(/[&<>"']/g, function(c) {
            return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
        });
    }

    // ── UPDATE SELECTION & GABUNG PDF ──
    function updatePrevSelectionUI() {
        var total   = $('#preventif-table tbody input.row-check').length;
        var checked = $('#preventif-table tbody input.row-check:checked');
        var n       = checked.length;

        var infoEl  = document.getElementById('selected-info-prev');
        var bulkBtn = document.getElementById('btn-bulk-download-pdf');
        var countEl = document.getElementById('count-bulk-pdf');
        var dtBox   = document.getElementById('dt-buttons-container');

        if (countEl) countEl.textContent = n;
        if (bulkBtn) bulkBtn.classList[n > 0 ? 'remove' : 'add']('hidden');
        if (dtBox)   dtBox.style.display = n > 0 ? '' : 'none';

        if (infoEl) {
            if (!total) infoEl.textContent = '';
            else if (n > 0) infoEl.innerHTML = '<i class="fa fa-check-square-o text-[#1ab394]"></i> ' + n + ' dokumen dipilih';
            else infoEl.textContent = 'Centang kotak baris untuk menggabungkan & mengunduh PDF dalam 1 file';
        }

        var checkAll = document.getElementById('check-all-prev');
        if (checkAll) {
            checkAll.checked       = total > 0 && n === total;
            checkAll.indeterminate = n > 0 && n < total;
        }
    }

    $(document).on('change', '#check-all-prev', function () {
        $('#preventif-table tbody input.row-check').prop('checked', this.checked);
        updatePrevSelectionUI();
    });
    $(document).on('change', '#preventif-table tbody input.row-check', updatePrevSelectionUI);

    function konfirmasiDownloadBulkPdf() {
        var checked = $('#preventif-table tbody input.row-check:checked');
        if (checked.length === 0) {
            bukaPrevConfirm({
                tipe: 'warning',
                modeAlertOnly: true,
                judul: 'Belum Ada Dokumen Dipilih',
                pesan: 'Silakan centang minimal satu baris checklist pada tabel sebelum menggabungkan PDF.',
                catatan: 'Dokumen berstatus Dibatalkan tidak dapat dipilih.',
                teksTombol: 'Mengerti'
            });
            return;
        }

        var ids = [];
        var noAsets = [];
        checked.each(function () {
            ids.push($(this).val());
            var na = $(this).attr('data-no-aset');
            if (na) noAsets.push(na);
        });

        var daftarPreview = noAsets.slice(0, 6);
        if (noAsets.length > 6) {
            daftarPreview.push('... dan ' + (noAsets.length - 6) + ' dokumen lainnya.');
        }

        bukaPrevConfirm({
            tipe: 'primary',
            judul: 'Download PDF Gabungan (' + ids.length + ' Dokumen)',
            pesan: 'Gabungkan seluruh checklist yang dipilih menjadi <b>1 file PDF</b> siap cetak?',
            rincian: daftarPreview.map(function (x) { return 'Dokumen unit: ' + x; }),
            catatan: 'Setiap form checklist akan dipisahkan otomatis per halaman A4.',
            teksTombol: 'Ya, Download PDF Gabungan',
            onConfirm: function () {
                document.getElementById('input-bulk-pdf-ids').value = ids.join(',');
                document.getElementById('form-bulk-download-pdf').submit();
            }
        });
    }

    // ── MODAL KONFIRMASI & WARNING CUSTOM ──
    function bukaPrevConfirm({
        tipe = 'primary',
        modeAlertOnly = false,
        judul = 'Konfirmasi Tindakan',
        pesan = '',
        rincian = [],
        catatan = '',
        teksTombol = 'Ya, Lanjutkan',
        onConfirm = () => {}
    }) {
        const headerEl    = document.getElementById('pconfirm-header');
        const headerTitle = document.getElementById('pconfirm-header-title');
        const headerIcon  = document.getElementById('pconfirm-header-icon');
        const iconBox     = document.getElementById('pconfirm-icon-box');
        const bodyIcon    = document.getElementById('pconfirm-body-icon');
        const titleEl     = document.getElementById('pconfirm-title');
        const msgEl       = document.getElementById('pconfirm-message');
        const detailsEl   = document.getElementById('pconfirm-details');
        const noteEl      = document.getElementById('pconfirm-note');
        const alertBox    = document.getElementById('pconfirm-alert-box');
        const btnCancel   = document.getElementById('btn-pconfirm-cancel');
        const btnExecute  = document.getElementById('btn-pconfirm-execute');

        if (tipe === 'danger') {
            headerEl.className = 'bg-red-600 px-5 py-3 text-white font-bold text-xs uppercase flex items-center justify-between';
            headerIcon.className = 'fa fa-exclamation-triangle';
            iconBox.className = 'w-10 h-10 rounded-full bg-red-100 text-red-600 flex items-center justify-center shrink-0 text-lg';
            bodyIcon.className = 'fa fa-exclamation-circle';
            alertBox.className = 'bg-red-50 border border-red-200 p-2.5 rounded text-red-800 text-[11px] leading-relaxed flex items-start gap-2';
            btnExecute.className = 'px-4 py-1.5 bg-red-600 hover:bg-red-700 text-white rounded font-bold text-xs cursor-pointer shadow-3xs transition border-0';
        } else if (tipe === 'warning') {
            headerEl.className = 'bg-amber-600 px-5 py-3 text-white font-bold text-xs uppercase flex items-center justify-between';
            headerIcon.className = 'fa fa-exclamation-triangle';
            iconBox.className = 'w-10 h-10 rounded-full bg-amber-100 text-amber-600 flex items-center justify-center shrink-0 text-lg';
            bodyIcon.className = 'fa fa-exclamation-triangle';
            alertBox.className = 'bg-amber-50 border border-amber-200 p-2.5 rounded text-amber-800 text-[11px] leading-relaxed flex items-start gap-2';
            btnExecute.className = 'px-4 py-1.5 bg-amber-600 hover:bg-amber-700 text-white rounded font-bold text-xs cursor-pointer shadow-3xs transition border-0';
        } else {
            headerEl.className = 'bg-[#1ab394] px-5 py-3 text-white font-bold text-xs uppercase flex items-center justify-between';
            headerIcon.className = 'fa fa-file-pdf-o';
            iconBox.className = 'w-10 h-10 rounded-full bg-emerald-100 text-[#1ab394] flex items-center justify-center shrink-0 text-lg';
            bodyIcon.className = 'fa fa-download';
            alertBox.className = 'bg-emerald-50 border border-emerald-200 p-2.5 rounded text-emerald-800 text-[11px] leading-relaxed flex items-start gap-2';
            btnExecute.className = 'px-4 py-1.5 bg-[#1ab394] hover:bg-[#18a689] text-white rounded font-bold text-xs cursor-pointer shadow-3xs transition border-0';
        }

        headerTitle.textContent = judul;
        titleEl.textContent     = judul;
        msgEl.innerHTML         = pesan;
        noteEl.textContent      = catatan;
        btnExecute.textContent  = teksTombol;

        if (btnCancel) {
            btnCancel.classList[modeAlertOnly ? 'add' : 'remove']('hidden');
        }

        if (Array.isArray(rincian) && rincian.length > 0) {
            detailsEl.innerHTML = rincian.map(r => `<li>${escHtmlPrev(r)}</li>`).join('');
            detailsEl.classList.remove('hidden');
        } else {
            detailsEl.innerHTML = '';
            detailsEl.classList.add('hidden');
        }

        callbackPrevConfirm = onConfirm;
        document.getElementById('modal-prev-confirm').classList.remove('hidden');
        document.body.style.overflow = 'hidden';
    }

    function tutupPrevConfirm() {
        document.getElementById('modal-prev-confirm').classList.add('hidden');
        callbackPrevConfirm = null;
        var anyOpen = ['modal-request-batal', 'modal-approval-batal', 'modal-rincian-checklist', 'modal-cari-aset-prev']
            .some(id => !document.getElementById(id).classList.contains('hidden'));
        document.body.style.overflow = anyOpen ? 'hidden' : '';
    }

    document.getElementById('btn-pconfirm-execute').addEventListener('click', function () {
        if (typeof callbackPrevConfirm === 'function') {
            var fn = callbackPrevConfirm;
            tutupPrevConfirm();
            fn();
        }
    });

    window.addEventListener('DOMContentLoaded', function () {
        if ($.fn.dataTable && $.fn.dataTable.ext) {
            $.fn.dataTable.ext.search.push(function(settings, data, dataIndex) {
                if (settings.nTable.id !== 'preventif-table') return true;

                var selectedPt     = $('#filter-pt').val();
                var selectedStatus = $('#filter-status').val();

                var trEl = settings.aoData && settings.aoData[dataIndex] ? settings.aoData[dataIndex].nTr : null;
                if (!trEl) return true;

                var rowPt     = $(trEl).attr('data-pt') || '';
                var rowStatus = $(trEl).attr('data-status') || '';

                if (selectedPt && rowPt !== selectedPt) return false;
                if (selectedStatus && rowStatus !== selectedStatus) return false;

                return true;
            });
        }

        function exportRowsSelector(idx, data, node) {
            var $checked = $('#preventif-table tbody input.row-check:checked');
            if ($checked.length === 0) return true;
            return $(node).find('input.row-check').is(':checked');
        }

        if (!$.fn.DataTable.isDataTable('#preventif-table')) {
            var expOpts = { columns: [2,3,4,5], rows: exportRowsSelector };
            tablePreventif = $('#preventif-table').DataTable({
                paging: false,
                info: false,
                searching: true,
                responsive: false,
                ordering: false,
                autoWidth: false,
                dom: '<"html5buttons">lrtip',
                language: {
                    emptyTable: '<div class="text-center py-6 text-gray-400 font-light">Tidak ada data preventive maintenance.</div>',
                    zeroRecords: '<div class="text-center py-6 text-gray-400 font-light">Pencarian tidak ditemukan.</div>'
                },
                buttons: [
                    { extend:'copy',  text:'<i class="fa fa-copy"></i>', className:'bg-white border border-gray-300 text-gray-700 px-2 rounded hover:bg-gray-50', exportOptions: expOpts },
                    { extend:'csv',   text:'CSV',   className:'bg-white border border-gray-300 text-gray-700 px-2 rounded hover:bg-gray-50', exportOptions: expOpts },
                    { extend:'excel', text:'Excel', className:'bg-white border border-gray-300 text-gray-700 px-2 rounded hover:bg-gray-50', exportOptions: expOpts },
                    { extend:'print', text:'Print', className:'bg-white border border-gray-300 text-gray-700 px-2 rounded hover:bg-gray-50', exportOptions: expOpts }
                ]
            });

            if (tablePreventif.buttons().length && $('#dt-buttons-container').length) {
                tablePreventif.buttons().container().appendTo('#dt-buttons-container');
            }
        }
    });

    function triggerFilter() {
        if (tablePreventif) tablePreventif.search($('#custom-live-search').val()).draw();
    }

    function resetFilter() {
        $('#custom-live-search').val('');
        $('#filter-pt').val('');
        $('#filter-status').val('');
        if (tablePreventif) tablePreventif.search('').draw();
    }

    // Modal Rincian / Activity Log Lengkap
    function bukaModalRincian(recordId) {
        document.getElementById('mdl-no-aset').textContent     = 'Memuat...';
        document.getElementById('mdl-no-sap').textContent      = '—';
        document.getElementById('mdl-rfid').textContent        = '—';
        document.getElementById('mdl-hostname').textContent    = '—';
        document.getElementById('mdl-pemakai').textContent     = '—';
        document.getElementById('mdl-dept-lokasi').textContent = '—';
        document.getElementById('mdl-tanggal').textContent     = '—';
        document.getElementById('mdl-teknisi').textContent     = '—';
        document.getElementById('mdl-status-badge').innerHTML  = '';
        document.getElementById('mdl-prev-timeline').innerHTML = '<li class="text-gray-400 italic"><i class="fa fa-spinner fa-spin mr-1"></i> Memuat kronologi progres &amp; timestamp...</li>';
        document.getElementById('mdl-checklist-body').innerHTML = '<tr><td colspan="2" class="py-4 text-center text-gray-400 italic"><i class="fa fa-spinner fa-spin mr-1"></i> Memuat rincian checklist...</td></tr>';

        var dlBtn = document.getElementById('mdl-download');
        dlBtn.href = URL_DOWNLOAD_TPL.replace('__ID__', encodeURIComponent(recordId));
        dlBtn.classList.remove('hidden');

        document.getElementById('modal-rincian-checklist').classList.remove('hidden');
        document.body.style.overflow = 'hidden';

        fetch(URL_RINCIAN_TPL.replace('__ID__', encodeURIComponent(recordId)), {
            headers: { 'Accept': 'application/json' }
        })
        .then(function (r) {
            if (!r.ok) throw new Error('HTTP ' + r.status);
            return r.json();
        })
        .then(function (res) {
            var rec = res.record || {};
            var st  = String(rec.status || 'selesai').toLowerCase();

            document.getElementById('mdl-no-aset').textContent     = rec.no_aset || '—';
            document.getElementById('mdl-no-sap').textContent      = rec.no_sap || '—';
            document.getElementById('mdl-rfid').textContent        = rec.rfid_code || '—';
            document.getElementById('mdl-hostname').textContent    = rec.hostname || '—';
            document.getElementById('mdl-pemakai').textContent     = rec.pemakai_nama || '—';
            document.getElementById('mdl-dept-lokasi').textContent =
                (rec.departemen || '—') + (rec.sub_departemen ? ' - ' + rec.sub_departemen : '') + ' • ' + (rec.lokasi_ruang || '—');
            document.getElementById('mdl-tanggal').textContent     = rec.tanggal_pelaksanaan || '—';
            document.getElementById('mdl-teknisi').textContent     = rec.teknisi_nama || '—';

            // Status Badge di Header Modal
            var statusHtml = '';
            if (st === 'dibatalkan') {
                statusHtml = '<span class="inline-flex items-center gap-1 bg-red-100 text-red-700 border border-red-300 text-[9px] font-bold px-2 py-0.5 rounded uppercase"><i class="fa fa-times-circle"></i> Dibatalkan</span>';
                dlBtn.classList.add('hidden');
            } else if (st === 'menunggu_batal') {
                statusHtml = '<span class="inline-flex items-center gap-1 bg-amber-100 text-amber-800 border border-amber-300 text-[9px] font-bold px-2 py-0.5 rounded uppercase"><i class="fa fa-clock-o"></i> Menunggu Batal (Spv)</span>';
            } else {
                statusHtml = '<span class="inline-flex items-center gap-1 bg-emerald-100 text-emerald-800 border border-emerald-300 text-[9px] font-bold px-2 py-0.5 rounded uppercase"><i class="fa fa-check-circle"></i> Selesai (Aktif)</span>';
            }
            document.getElementById('mdl-status-badge').innerHTML = statusHtml;

            // Render Timeline Kronologi Activity Log
            var timelineEl = document.getElementById('mdl-prev-timeline');
            var logs = res.logs || [];
            if (logs.length > 0) {
                timelineEl.innerHTML = logs.map(function (lg) {
                    var dotColor = 'bg-[#1ab394] ring-emerald-50';
                    var titleColor = 'text-emerald-800';
                    if (lg.badge_type === 'warning') {
                        dotColor = 'bg-amber-500 ring-amber-50';
                        titleColor = 'text-amber-800';
                    } else if (lg.badge_type === 'danger') {
                        dotColor = 'bg-red-600 ring-red-50';
                        titleColor = 'text-red-700';
                    } else if (lg.badge_type === 'info') {
                        dotColor = 'bg-blue-600 ring-blue-50';
                        titleColor = 'text-blue-800';
                    }

                    return '<li class="relative">'
                        + '<span class="absolute -left-[27px] top-1 ' + dotColor + ' w-2.5 h-2.5 rounded-full ring-4"></span>'
                        + '<div class="flex flex-wrap justify-between items-center gap-1">'
                        +   '<b class="' + titleColor + ' uppercase font-mono text-[10px] tracking-wide">' + escHtmlPrev(lg.status_activity) + '</b>'
                        +   '<span class="text-gray-400 font-mono text-[10px]"><i class="fa fa-clock-o mr-0.5"></i>' + escHtmlPrev(lg.formatted_time) + '</span>'
                        + '</div>'
                        + '<p class="m-0 text-gray-600 text-[11px] mt-0.5">Oleh: <strong class="text-gray-800">' + escHtmlPrev(lg.actor_name) + '</strong></p>'
                        + (lg.notes ? '<div class="m-0 text-gray-600 text-[11px] mt-1.5 bg-gray-50 p-2.5 border border-gray-200 rounded leading-relaxed font-sans">' + escHtmlPrev(lg.notes) + '</div>' : '')
                        + '</li>';
                }).join('');
            } else {
                timelineEl.innerHTML = '<li class="text-gray-400 italic">Belum ada kronologi tercatat.</li>';
            }

            // Render Tabel Checklist SOP
            var tbody = document.getElementById('mdl-checklist-body');
            var grouped = res.items || {};
            var html = '';
            Object.entries(grouped).forEach(function ([taskName, rows]) {
                html += '<tr class="bg-gray-50 font-bold text-[#1ab394] text-[10px] uppercase"><td colspan="2" class="py-1.5 px-3">' + escHtmlPrev(taskName) + '</td></tr>';
                rows.forEach(function (it) {
                    var badge = it.status_cek === 'ok'
                        ? '<span class="px-2 py-0.5 rounded bg-emerald-100 text-emerald-800 font-bold text-[10px]">OK</span>'
                        : (it.status_cek === 'repair'
                            ? '<span class="px-2 py-0.5 rounded bg-amber-100 text-amber-800 font-bold text-[10px]">REPAIR</span>'
                            : '<span class="px-2 py-0.5 rounded bg-gray-100 text-gray-600 font-bold text-[10px]">N/A</span>');
                    html += '<tr><td class="py-1.5 px-3 text-gray-700">' + escHtmlPrev(it.deskripsi) + '</td><td class="py-1.5 px-3 text-center">' + badge + '</td></tr>';
                });
            });
            tbody.innerHTML = html || '<tr><td colspan="2" class="py-3 text-center text-gray-400 italic">Tidak ada item checklist.</td></tr>';
        })
        .catch(function (err) {
            document.getElementById('mdl-prev-timeline').innerHTML  = '<li class="text-red-500">Gagal memuat kronologi: ' + escHtmlPrev(err.message) + '</li>';
            document.getElementById('mdl-checklist-body').innerHTML = '<tr><td colspan="2" class="py-3 text-center text-red-500">Gagal memuat rincian: ' + escHtmlPrev(err.message) + '</td></tr>';
        });
    }

    function tutupModalRincian() {
        document.getElementById('modal-rincian-checklist').classList.add('hidden');
        document.body.style.overflow = '';
    }

    // Modal Request Pembatalan + Warning Custom
    function bukaModalRequestBatal(recordId, noAset) {
        document.getElementById('txt-batal-noaset').textContent = noAset;
        var alasanEl = document.getElementById('input-alasan-batal');
        alasanEl.value = '';
        alasanEl.classList.remove('!border-red-500', '!bg-red-50/50');
        document.getElementById('form-request-batal').action = URL_REQ_BATAL_TPL.replace('__ID__', encodeURIComponent(recordId));
        document.getElementById('modal-request-batal').classList.remove('hidden');
        document.body.style.overflow = 'hidden';
    }

    function konfirmasiSubmitRequestBatal() {
        var form     = document.getElementById('form-request-batal');
        var noAset   = document.getElementById('txt-batal-noaset').textContent.trim();
        var alasanEl = document.getElementById('input-alasan-batal');
        var alasan   = (alasanEl.value || '').trim();

        if (!alasan) {
            alasanEl.classList.add('!border-red-500', '!bg-red-50/50');
            bukaPrevConfirm({
                tipe: 'danger',
                modeAlertOnly: true,
                judul: 'Alasan Pembatalan Wajib Diisi',
                pesan: 'Harap isi kolom <b>Alasan Pembatalan</b> terlebih dahulu sebelum mengirim pengajuan.',
                catatan: 'Alasan diperlukan untuk evaluasi persetujuan Supervisor / Admin.',
                teksTombol: 'Mengerti, Isi Alasan',
                onConfirm: function () {
                    setTimeout(function () { alasanEl.focus(); }, 60);
                }
            });
            return;
        }

        alasanEl.classList.remove('!border-red-500', '!bg-red-50/50');

        bukaPrevConfirm({
            tipe: 'danger',
            judul: 'Konfirmasi Pengajuan Pembatalan',
            pesan: 'Ajukan pembatalan dokumen preventive unit <b>' + escHtmlPrev(noAset) + '</b>?',
            rincian: [
                'Status dokumen akan berubah menjadi MENUNGGU BATAL (Spv).',
                'Alasan pembatalan: "' + alasan + '".',
                'Dokumen baru resmi dibatalkan setelah diverifikasi dan disetujui Supervisor / Admin.'
            ],
            catatan: 'Pastikan alasan pembatalan sudah jelas dan sesuai kondisi lapangan.',
            teksTombol: 'Ya, Kirim Pengajuan',
            onConfirm: function () { form.submit(); }
        });
    }

    function tutupModalRequestBatal() {
        document.getElementById('modal-request-batal').classList.add('hidden');
        document.body.style.overflow = '';
    }

    // Modal Approval Pembatalan (Supervisor / Admin) + Warning Custom
    function bukaModalApprovalBatal(recordId, noAset, alasan, pemohon) {
        document.getElementById('txt-appr-noaset').textContent = noAset;
        document.getElementById('txt-appr-alasan').textContent = `"${alasan}"`;
        document.getElementById('txt-appr-pemohon').textContent = pemohon;
        document.getElementById('form-approval-batal').action = URL_APPR_BATAL_TPL.replace('__ID__', encodeURIComponent(recordId));
        document.getElementById('modal-approval-batal').classList.remove('hidden');
        document.body.style.overflow = 'hidden';
    }

    function konfirmasiSubmitApprovalBatal() {
        var form = document.getElementById('form-approval-batal');
        var keputusan = form.querySelector('input[name="keputusan"]:checked')?.value || 'acc';
        var noAset = document.getElementById('txt-appr-noaset').textContent.trim();

        if (keputusan === 'acc') {
            bukaPrevConfirm({
                tipe: 'danger',
                judul: 'Setujui Pembatalan Preventive (ACC)',
                pesan: 'Setujui pembatalan dokumen preventive unit <b>' + escHtmlPrev(noAset) + '</b>?',
                rincian: [
                    'Dokumen preventive akan berstatus DIBATALKAN secara permanen.',
                    'Tombol unduh PDF untuk dokumen ini akan dinonaktifkan.',
                    'Keputusan Anda dicatat ke Activity Log.'
                ],
                catatan: 'Tindakan pembatalan yang sudah di-ACC tidak dapat dikembalikan ke status Selesai.',
                teksTombol: 'Ya, Setujui Pembatalan',
                onConfirm: function () { form.submit(); }
            });
        } else {
            bukaPrevConfirm({
                tipe: 'warning',
                judul: 'Tolak Pengajuan Pembatalan',
                pesan: 'Tolak pengajuan pembatalan untuk unit <b>' + escHtmlPrev(noAset) + '</b>?',
                rincian: [
                    'Dokumen preventive dikembalikan ke status SELESAI (Aktif).',
                    'Data checklist tetap dinyatakan sah dan berlaku.'
                ],
                catatan: 'Pastikan Anda telah memeriksa alasan pengajuan teknisi.',
                teksTombol: 'Ya, Tolak Pembatalan',
                onConfirm: function () { form.submit(); }
            });
        }
    }

    function tutupModalApprovalBatal() {
        document.getElementById('modal-approval-batal').classList.add('hidden');
        document.body.style.overflow = '';
    }

    function bukaModalQr(url, nomorIt) {
        document.getElementById('img-qr-target').src = url;
        document.getElementById('qr-modal-nomor-it').textContent = 'Nomor IT: ' + (nomorIt || '—');
        document.getElementById('modal-qr-preview').classList.remove('hidden');
        document.body.style.overflow = 'hidden';
    }

    function tutupModalQr() {
        document.getElementById('modal-qr-preview').classList.add('hidden');
        document.body.style.overflow = '';
    }

    function bukaModalPilihAset(buka) {
        const m = document.getElementById('modal-cari-aset-prev');
        if (buka) {
            m.classList.remove('hidden');
            document.body.style.overflow = 'hidden';
            const input = document.getElementById('input-cari-prev');
            input.value = '';
            input.focus();
            document.getElementById('hasil-cari-prev-box').innerHTML = `
                <div class="p-4 text-xs text-gray-400 italic text-center">
                    <i class="fa fa-barcode text-base text-gray-300 block mb-1"></i>
                    Ketik minimal 2 karakter untuk mencari unit aktif terdistribusi...
                </div>`;
        } else {
            m.classList.add('hidden');
            document.body.style.overflow = '';
        }
    }

    let timerPrevSearch;
    const inputSearch = document.getElementById('input-cari-prev');
    const boxHasil    = document.getElementById('hasil-cari-prev-box');
    const spinner     = document.getElementById('spinner-prev-search');

    if (inputSearch) {
        inputSearch.addEventListener('input', function() {
            clearTimeout(timerPrevSearch);
            const q = this.value.trim();

            if (q.length < 2) {
                boxHasil.innerHTML = `
                    <div class="p-4 text-xs text-gray-400 italic text-center">
                        <i class="fa fa-barcode text-base text-gray-300 block mb-1"></i>
                        Ketik minimal 2 karakter untuk mencari unit aktif terdistribusi...
                    </div>`;
                return;
            }

            spinner.classList.remove('hidden');

            timerPrevSearch = setTimeout(() => {
                fetch(`{{ route('master_aset.preventif.search-terdistribusi') }}?q=${encodeURIComponent(q)}`)
                    .then(r => r.json())
                    .then(data => {
                        spinner.classList.add('hidden');
                        if (!data || data.length === 0) {
                            boxHasil.innerHTML = `
                                <div class="p-4 text-xs text-gray-400 italic text-center">
                                    <i class="fa fa-info-circle text-base text-gray-300 block mb-1"></i>
                                    Tidak ditemukan perangkat aktif terdistribusi yang cocok.
                                </div>`;
                        } else {
                            boxHasil.innerHTML = data.map(item => {
                                const subDeptTeks = item.sub_dept ? ` - ${item.sub_dept}` : '';
                                return `
                                    <div class="p-3 hover:bg-emerald-50/70 transition flex items-center justify-between group">
                                        <div class="min-w-0 pr-3">
                                            <div class="font-mono font-bold text-xs text-emerald-800 break-all leading-tight">
                                                IT: ${item.rfid_code} &bull; Acc: ${item.no_aset} &bull; SAP: ${item.no_sap}
                                            </div>
                                            <div class="text-[11px] text-gray-800 font-semibold mt-0.5 truncate">
                                                ${item.nama_barang} (${item.hostname})
                                            </div>
                                            <div class="text-[11px] text-gray-600 mt-1 space-y-0.5">
                                                <div class="flex items-center gap-1.5 font-bold text-gray-800 break-all leading-tight">
                                                    <i class="fa fa-user text-gray-400 text-[10px] w-3 text-center shrink-0"></i>
                                                    <span>${item.pemakai}</span>
                                                </div>
                                                <div class="flex items-center gap-1.5 text-gray-700 break-all leading-tight">
                                                    <i class="fa fa-building text-gray-400 text-[10px] w-3 text-center shrink-0"></i>
                                                    <span>${item.departemen}${subDeptTeks}</span>
                                                </div>
                                                <div class="flex items-center gap-1.5 text-gray-600 break-all leading-tight">
                                                    <i class="fa fa-map-marker text-gray-400 text-[10px] w-3 text-center shrink-0"></i>
                                                    <span>${item.lokasi}</span>
                                                </div>
                                            </div>
                                        </div>
                                        <button type="button"
                                                onclick="window.location.href='/preventif/checklist/${item.id}'"
                                                class="bg-[#1ab394] hover:bg-[#18a689] text-white text-[10px] font-bold px-3 py-1.5 rounded shadow-3xs shrink-0 flex items-center gap-1 border-0 cursor-pointer">
                                            Pilih &rarr;
                                        </button>
                                    </div>
                                `;
                            }).join('');
                        }
                    })
                    .catch(() => spinner.classList.add('hidden'));
            }, 250);
        });
    }

    document.addEventListener('click', function(e) {
        if (e.target.id === 'modal-prev-confirm') tutupPrevConfirm();
        if (e.target.id === 'modal-cari-aset-prev') bukaModalPilihAset(false);
        if (e.target.id === 'modal-rincian-checklist') tutupModalRincian();
        if (e.target.id === 'modal-request-batal') tutupModalRequestBatal();
        if (e.target.id === 'modal-approval-batal') tutupModalApprovalBatal();
        if (e.target.id === 'modal-qr-preview') tutupModalQr();
    });

    window.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') {
            tutupPrevConfirm();
            bukaModalPilihAset(false);
            tutupModalRincian();
            tutupModalRequestBatal();
            tutupModalApprovalBatal();
            tutupModalQr();
        }
    });
</script>
@endsection