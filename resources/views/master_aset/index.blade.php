@extends('layouts.app')

@section('title', 'Pendaftaran Aset & Alokasi Perdana')

@push('styles')
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.11/css/jquery.dataTables.min.css">
    <link rel="stylesheet" href="https://cdn.datatables.net/buttons/2.4.2/css/buttons.dataTables.min.css">
    <link rel="stylesheet" href="https://cdn.datatables.net/responsive/2.5.0/css/responsive.dataTables.min.css">
    <style>
        .dataTables_wrapper { width: 100% !important; max-width: 100% !important; clear: both !important; }
        #workflow-table th, #workflow-table td {
            vertical-align: middle !important;
            text-align: center !important;
            word-wrap: break-word !important;
            white-space: normal !important;
        }
        #workflow-table td.col-instruksi { text-align: justify !important; }
        
        /* Force left alignment khusus kolom identitas & alokasi pemegang */
        #workflow-table th.col-left,
        #workflow-table td.col-left,
        #workflow-table td.col-pemegang,
        #workflow-table td:nth-child(3),
        #workflow-table td:nth-child(4) {
            text-align: left !important;
        }
        #workflow-table td:nth-child(3) *,
        #workflow-table td:nth-child(4) * {
            text-align: left !important;
        }

        .qr-zoom-modal-nav { display: flex; justify-content: space-between; width: 100%; margin-top: 2px; }
        @media (max-width: 767px) {
            #desktop-table-wrapper { display: none !important; }
            #wrapper-mobile-cards.grid { display: grid !important; }
        }
        @media (min-width: 768px) { #wrapper-mobile-cards { display: none !important; } }
        .mobile-actions-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 6px; }
        .mobile-actions-grid > * { width: 100% !important; }
        #app-sidebar-overlay { position: fixed; inset: 0; background: rgba(0,0,0,.5); z-index: 999; display: none; }
        #app-sidebar-overlay.active { display: block; }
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
        /* Responsif */
        #workflow-table { width: 100% !important; margin: 0 !important; table-layout: auto; }
        #workflow-table th:nth-child(1), #workflow-table td:nth-child(1) { width: 34px; }
        #workflow-table td.col-proses { min-width: 170px; }
        @media (max-width: 1279px) {
            #workflow-table th:nth-child(6), #workflow-table td:nth-child(6),
            #workflow-table th:nth-child(8), #workflow-table td:nth-child(8) { display: none; }
        }
        @media (max-width: 1023px) {
            #workflow-table th:nth-child(7), #workflow-table td:nth-child(7) { display: none; }
        }

        .row-check, #check-all { width: 15px; height: 15px; cursor: pointer; accent-color: #1ab394; }
        #workflow-table tbody tr:has(.row-check:checked) { background-color: #ecfdf5 !important; }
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
                        <i class="fa fa-cubes text-[#1ab394] mr-1"></i> Pendaftaran &amp; Alokasi Perdana Aset
                    </h2>
                    <div class="text-xs text-gray-400">
                        <span class="font-bold">Halo, {{ Auth::user()->nama ?? Auth::user()->name }}!</span>
                        Pendaftaran unit teknis langsung terintegrasi dengan pemegang operasional &amp; penempatan divisi.
                    </div>
                </div>
            </div>
            @if(in_array(Auth::user()->role, ['officer', 'admin', 'supervisor']))
                <button type="button" onclick="openCreateAssetModal()"
                    class="bg-[#1ab394] text-white px-4 py-2 rounded text-xs font-semibold hover:bg-[#18a689] transition shadow-sm border-0 cursor-pointer flex items-center gap-1.5">
                    <i class="fa fa-plus"></i> Input Aset &amp; Alokasi Baru
                </button>
            @endif
        </div>

        {{-- WORKFLOW VIEW --}}
        <div id="front-page-workflow">

            {{-- FILTER PANEL --}}
            <div class="px-4 sm:px-6 pt-6 flex-shrink-0">
                <div class="bg-white border border-[#e7eaec] rounded shadow-sm p-4">
                    <form id="filter-form" onsubmit="event.preventDefault();"
                        class="m-0 grid grid-cols-1 sm:grid-cols-2 md:grid-cols-5 gap-3 items-end">

                        <div>
                            <label class="block text-[10px] font-bold text-gray-500 uppercase mb-1">Cari Identitas / Pemegang</label>
                            <input type="text" id="custom-live-search" name="search"
                                value="{{ request('search') }}"
                                onkeyup="triggerSearch()"
                                placeholder="No Accounting, SAP, PPA, User..."
                                class="w-full border border-gray-300 rounded px-3 py-1.5 text-xs focus:outline-none focus:border-[#1ab394] font-medium">
                        </div>

                        <div>
                            <label class="block text-[10px] font-bold text-gray-500 uppercase mb-1">Kategori Alat</label>
                            <select id="filter-jenis" name="filter_jenis" onchange="triggerSearch()"
                                class="w-full bg-white border border-gray-300 rounded px-2.5 py-1.5 text-xs focus:outline-none text-gray-600 cursor-pointer font-semibold">
                                <option value="">-- Semua Kategori --</option>
                                @foreach($saranJenis as $cat)
                                    <option value="{{ $cat }}" {{ request('filter_jenis') == $cat ? 'selected' : '' }}>{{ $cat }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label class="block text-[10px] font-bold text-gray-500 uppercase mb-1">PT Pemilik</label>
                            <select id="filter-pt" name="filter_pt" onchange="triggerSearch()"
                                class="w-full bg-white border border-gray-300 rounded px-2.5 py-1.5 text-xs focus:outline-none text-gray-600 cursor-pointer font-semibold">
                                <option value="">-- Semua PT Pemilik --</option>
                                @foreach(\App\Models\MasterPtPemilik::where('is_active', true)->orderBy('nama_pt')->get() as $pt)
                                    <option value="{{ $pt->id }}" {{ request('filter_pt') == $pt->id ? 'selected' : '' }}>
                                        {{ $pt->nama_pt }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label class="block text-[10px] font-bold text-gray-500 uppercase mb-1">Status Alur</label>
                            <select id="filter-status" name="filter_status" onchange="triggerSearch()"
                                class="w-full bg-white border border-gray-300 rounded px-2.5 py-1.5 text-xs focus:outline-none text-gray-600 cursor-pointer font-semibold">
                                <option value="">-- Semua Status --</option>
                                <option value="draft">DRAFT</option>
                                <option value="menunggu_approval">MENUNGGU APPROVAL</option>
                                <option value="ditugaskan">DITUGASKAN (TIM)</option>
                                <option value="menunggu_verifikasi">MENUNGGU VERIFIKASI</option>
                                <option value="direvisi">DIREVISI</option>
                                <option value="selesai">TERDISTRIBUSI (SELESAI)</option>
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

            {{-- TABEL DATA --}}
            <div class="p-4 sm:px-6 pb-6 flex-1 w-full">
                <div class="bg-white border border-[#e7eaec] rounded shadow-sm p-4 sm:p-6 mb-12 w-full overflow-hidden">

                    <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-3 mb-4 border-b border-gray-100 pb-3">
                        <h3 class="text-sm font-bold text-gray-700 uppercase tracking-wide flex items-center gap-2 m-0">
                            <i class="fa fa-tasks text-[#1ab394]"></i> Alur Kontrol &amp; Distribusi Perdana
                        </h3>
                        <div class="flex flex-wrap items-center gap-2">
                            <span id="selected-info" class="text-[10px] font-semibold text-gray-500"></span>
                            <div id="dt-buttons-container" class="flex flex-wrap gap-1" style="display:none;"></div>
                        </div>
                    </div>

                    <div class="w-full overflow-x-auto block" id="desktop-table-wrapper">
                        <div id="table-loading-overlay">
                            <div class="flex flex-col items-center gap-2 text-gray-400">
                                <i class="fa fa-spinner fa-spin text-2xl text-[#1ab394]"></i>
                                <span class="text-xs font-semibold">Memuat data...</span>
                            </div>
                        </div>

                        <table id="workflow-table" class="table table-striped table-bordered table-hover w-full text-xs align-middle">
                            <thead>
                                <tr class="bg-[#f5f5f6] border-b border-[#e7eaec] text-[#676a6c] font-bold uppercase tracking-wider text-[10px]">
                                    <th class="text-center align-middle no-export" style="width:35px;"><input type="checkbox" id="check-all" title="Pilih semua"></th>
                                    <th class="text-center align-middle no-export" style="width:105px;">Nomor IT (QR)</th>
                                    <th class="col-left align-middle" style="width:200px;">Identitas &amp; Dokumen</th>
                                    <th class="col-left align-middle" style="width:210px;">Pemegang &amp; Penempatan</th>
                                    <th class="col-left align-middle" style="min-width:210px;">Instruksi &amp; Checkpoint</th>
                                    <th class="text-center align-middle" style="width:110px;">Kategori</th>
                                    <th class="text-center align-middle" style="width:85px;">Progress</th>
                                    <th class="text-center align-middle no-export" style="width:85px;">Foto</th>
                                    <th class="text-center align-middle" style="width:125px;">Status Alur</th>
                                    <th class="col-left align-middle" style="min-width:170px;">Riwayat Proses</th>
                                    <th class="text-center align-middle no-export" style="width:130px;">Aksi</th>
                                    <th style="display:none;">Spesifikasi Lengkap</th>
                                </tr>
                            </thead>
                            <tbody id="wrapper-baris-tabel" class="text-[#676a6c]">
                                @forelse($assignments as $task)
                                    @php
                                        $attrs = $task->aset ? $task->aset->attributes : collect();
                                        $spekTextData = $attrs->filter(fn($a) => !in_array($a->attribute_name, ['catatan_supervisor','jenis']))
                                            ->map(fn($a) => ucwords(str_replace('_',' ',$a->attribute_name)) . ': ' . $a->attribute_value)
                                            ->implode(' | ');
                                        if (empty($spekTextData)) $spekTextData = 'Belum diinput';

                                        $catatanSvp  = $attrs->where('attribute_name','catatan_supervisor')->first()->attribute_value ?? null;
                                        $jenisBarang = $attrs->where('attribute_name','jenis')->first()?->attribute_value ?? 'Perangkat IT';

                                        $pemegang = $attrs->where('attribute_name','nama_pengguna')->first()?->attribute_value ?? '—';
                                        $dept     = $attrs->where('attribute_name','departemen')->first()?->attribute_value ?? '—';
                                        $subDept  = $attrs->where('attribute_name','sub_departemen')->first()?->attribute_value ?? '';
                                        $lokasi   = $attrs->where('attribute_name','lokasi_ruang')->first()?->attribute_value ?? '—';
                                        $ruang    = $attrs->where('attribute_name','ruangan')->first()?->attribute_value ?? '';
                                        $noPpa    = $task->aset?->nomor_dokumen ?? ($attrs->where('attribute_name','nomor_ppa')->first()?->attribute_value ?? '—');
                                        $tglBeliRaw = $attrs->where('attribute_name','tanggal_pembelian')->first()?->attribute_value;
                                        $thnBeliRaw = $attrs->where('attribute_name','tahun_pembelian')->first()?->attribute_value;
                                        $tglBeli = ($tglBeliRaw && strtotime($tglBeliRaw))
                                            ? \Carbon\Carbon::parse($tglBeliRaw)->format('d/m/Y')
                                            : (is_numeric($thnBeliRaw) ? $thnBeliRaw : '—');

                                        // Filter HANYA foto yang benar-benar ada di disk storage
                                        $validFotos = ($task->aset && $task->aset->relationLoaded('dokumentasi')) 
                                            ? $task->aset->dokumentasi->where('jenis_dokumentasi', 'input_aset')
                                                ->filter(fn($f) => !empty($f->url_foto) && \Illuminate\Support\Facades\Storage::disk('public')->exists($f->url_foto))
                                            : collect();

                                        $assignments_checkpoints = $task->checkpoints ?? collect();

                                        $statusLabel = strtolower(trim($task->status));
                                        $themeColor  = '#94a3b8';
                                        $badgeText   = strtoupper(str_replace('_',' ',$statusLabel));

                                        if ($statusLabel === 'selesai') {
                                            $themeColor = '#1ab394'; 
                                            $badgeText = 'TERDISTRIBUSI';
                                        } elseif ($statusLabel === 'menunggu_approval') { 
                                            $themeColor = '#f8ac59'; 
                                            $badgeText = 'MENUNGGU APPROVAL'; 
                                        } elseif ($statusLabel === 'ditugaskan') { 
                                            $themeColor = '#3b82f6'; 
                                            $badgeText = 'DITUGASKAN TIM'; 
                                        } elseif ($statusLabel === 'menunggu_verifikasi') { 
                                            $themeColor = '#ea580c'; 
                                            $badgeText = 'MENUNGGU VERIFIKASI'; 
                                        } elseif ($statusLabel === 'direvisi') { 
                                            $themeColor = '#ed5565'; 
                                            $badgeText = 'DIREVISI'; 
                                        }

                                        $cleanNoAset = ($task->aset?->no_aset && !str_starts_with($task->aset->no_aset,'DRAFT-')) ? $task->aset->no_aset : null;
                                        $namaPtPemilik = $task->aset?->ptPemilik?->nama_pt ?? null;
                                    @endphp
                                    <tr class="gradeA border-b border-[#e7eaec] hover:bg-[#f9f9f9] transition">
                                        {{-- 0. CHECKBOX PILIH --}}
                                        <td class="p-2.5 text-center align-middle">
                                            <input type="checkbox" class="row-check" value="{{ $task->id }}">
                                        </td>

                                        {{-- 1. QR IT --}}
                                        <td class="p-2.5 text-center align-middle">
                                            @if($task->aset?->rfid_code)
                                                @php $qrUrl = 'https://api.qrserver.com/v1/create-qr-code/?size=250x250&data='.urlencode($task->aset->rfid_code); @endphp
                                                <div class="flex flex-col items-center justify-center gap-1 mx-auto">
                                                    <div class="inline-block p-1 bg-white border border-gray-200 rounded shadow-3xs cursor-zoom-in hover:border-blue-400"
                                                         onclick="showPhotoZoomDirect('{{ $qrUrl }}','Nomor IT: {{ $task->aset->rfid_code }}',true)">
                                                        <img src="https://api.qrserver.com/v1/create-qr-code/?size=40x40&data={{ urlencode($task->aset->rfid_code) }}"
                                                             class="w-[40px] h-[40px] block mx-auto select-none" alt="QR">
                                                    </div>
                                                    <span class="bg-emerald-50 text-emerald-700 border border-emerald-200 font-mono text-[9px] font-bold px-1.5 py-0.5 rounded tracking-wide break-all max-w-[105px]">
                                                        {{ $task->aset->rfid_code }}
                                                    </span>
                                                </div>
                                            @else
                                                <div class="flex flex-col items-center justify-center text-gray-400">
                                                    <i class="fa fa-lock text-base"></i>
                                                    <span class="text-[9px] mt-0.5">Belum Terbit</span>
                                                </div>
                                            @endif
                                        </td>

                                        {{-- 2. IDENTITAS & DOKUMEN --}}
                                        <td class="p-2.5 col-left align-middle font-mono text-[10px] text-gray-500" style="text-align: left !important;">
                                            <div class="space-y-1 text-left">
                                                <div>No. Accounting: <span class="font-bold text-gray-700 text-xs">#{{ $cleanNoAset ?? '—' }}</span></div>
                                                <div>Nomor SAP: <span class="font-bold text-gray-700">{{ $task->aset?->no_sap ?? '—' }}</span></div>
                                                <div>Nomor PPA: <b class="text-gray-800">{{ $noPpa }}</b></div>
                                                <div>Tgl. Beli: <b class="text-gray-800">{{ $tglBeli }}</b></div>
                                                <div class="pt-0.5">
                                                    <span class="text-[9px] text-teal-800 bg-teal-50 border border-teal-200 px-1.5 py-0.5 rounded font-sans font-bold inline-block truncate max-w-full">
                                                        <i class="fa fa-building text-teal-600 mr-1"></i>{{ $namaPtPemilik ?: 'PT Wismilak' }}
                                                    </span>
                                                </div>
                                            </div>
                                        </td>

                                        {{-- 3. ALOKASI PENERIMA & PENEMPATAN --}}
                                        <td class="p-2.5 col-left align-middle text-[11px]" style="text-align: left !important;">
                                            <div class="flex flex-col gap-1 text-left" style="text-align: left !important;">
                                                <div class="flex items-center gap-1.5 text-left">
                                                    <i class="fa fa-user text-gray-400 text-[10px] w-3.5 text-left shrink-0"></i>
                                                    <span class="font-bold text-gray-900 text-xs truncate">{{ $pemegang }}</span>
                                                </div>
                                                <div class="flex items-center gap-1.5 text-left">
                                                    <i class="fa fa-briefcase text-gray-400 text-[9px] w-3.5 text-left shrink-0"></i>
                                                    <span class="text-gray-600 font-semibold text-[10.5px] truncate">
                                                        {{ $dept }}{{ $subDept ? ' - ' . $subDept : '' }}
                                                    </span>
                                                </div>
                                                <div class="flex items-center gap-1.5 text-left">
                                                    <i class="fa fa-map-marker text-red-400 text-[10px] w-3.5 text-left shrink-0"></i>
                                                    <span class="text-gray-500 text-[10px] break-words leading-snug">
                                                        {{ $lokasi }}
                                                    </span>
                                                </div>
                                                <div class="flex items-start gap-1.5 text-left">
                                                    <i class="fa fa-building-o text-gray-400 text-[10px] w-3.5 shrink-0 mt-0.5"></i>
                                                    <span class="text-[10px] break-words leading-snug">
                                                        <span class="text-gray-400">Ruangan:</span> <b class="text-gray-800">{{ $ruang ?: '—' }}</b>
                                                    </span>
                                                </div>
                                            </div>
                                        </td>

                                        {{-- 4. INSTRUKSI & CHECKPOINT --}}
                                        <td class="p-2.5 leading-relaxed align-middle col-instruksi col-left" style="text-align: left !important;">
                                            <div class="font-bold text-gray-700 mb-1.5 text-xs text-justify leading-snug">{{ $task->deskripsi }}</div>
                                            @if($assignments_checkpoints->count() > 0)
                                                <div class="flex flex-wrap justify-start gap-1 mt-1">
                                                    @foreach($assignments_checkpoints as $cp)
                                                        @php
                                                            $checkedSvp = $cp->is_checked_svp ?? false;
                                                            $checkedTim = $cp->is_checked_tim ?? false;
                                                        @endphp
                                                        <span class="inline-flex items-center gap-0.5 text-[9px] px-1.5 py-0.5 rounded-full border
                                                             {{ $checkedSvp ? 'bg-green-50 text-green-700 border-green-200 font-bold'
                                                              : ($checkedTim ? 'bg-blue-50 text-blue-600 border-blue-200'
                                                              : 'bg-gray-100 text-gray-500 border-gray-200') }}">
                                                             <i class="fa {{ $checkedSvp ? 'fa-check-circle text-green-500'
                                                                 : ($checkedTim ? 'fa-check text-blue-400'
                                                                 : 'fa-circle-o text-gray-300') }}"></i>
                                                             {{ $cp->nama_poin }}
                                                        </span>
                                                    @endforeach
                                                </div>
                                            @endif
                                            @if($catatanSvp)
                                                <div class="text-[9px] text-red-600 font-bold mt-1.5 bg-red-50 p-1.5 rounded border border-red-200 text-left">
                                                    <i class="fa fa-warning"></i> CATATAN: "{{ $catatanSvp }}"
                                                </div>
                                            @endif
                                        </td>

                                        {{-- 5. KATEGORI --}}
                                        <td class="p-2.5 text-center align-middle">
                                            <span class="inline-block bg-blue-50 text-blue-700 border border-blue-200 text-[10px] px-2 py-0.5 rounded font-bold font-mono break-words max-w-[120px]">
                                                <i class="fa fa-desktop mr-1"></i>{{ $jenisBarang }}
                                            </span>
                                        </td>

                                        {{-- 6. PROGRESS BAR --}}
                                        <td class="p-2.5 text-center align-middle">
                                            <div class="w-16 mx-auto bg-[#f3f3f4] rounded-full h-1.5 mb-1 overflow-hidden">
                                                <div class="h-1.5 rounded-full transition-all duration-300"
                                                     style="width:{{ $task->progress_percent ?? 0 }}%; background-color:{{ $themeColor }};"></div>
                                            </div>
                                            <span class="font-mono font-bold text-[10px]" style="color:{{ $themeColor }}">{{ $task->progress_percent ?? 0 }}%</span>
                                        </td>

                                        {{-- 7. FOTO (BERSIH TANPA PLACEHOLDER KOSONG) --}}
                                        <td class="p-2.5 text-center align-middle">
                                            @if($validFotos->count() > 0)
                                                @php
                                                    $allPhotoUrls = $validFotos->map(fn($f) => asset('storage/'.$f->url_foto))->values()->toArray();
                                                    $captionText  = 'SAP: '.($task->aset?->no_sap ?? '—');
                                                @endphp
                                                <div class="flex flex-col items-center justify-center mx-auto">
                                                    <div class="w-10 h-9 rounded overflow-hidden border border-gray-200 shadow-sm cursor-zoom-in relative group transition hover:border-blue-400"
                                                         data-photos='@json($allPhotoUrls)'
                                                         onclick="event.stopPropagation(); showPhotoZoomElement(this,'{{ addslashes($captionText) }}')">
                                                        <img src="{{ asset('storage/'.$validFotos->first()->url_foto) }}" class="w-full h-full object-cover select-none" alt="Foto">
                                                        @if($validFotos->count() > 1)
                                                            <div class="absolute inset-0 bg-black/40 flex items-center justify-center text-white text-[8px] font-bold">+{{ $validFotos->count()-1 }}</div>
                                                        @else
                                                            <div class="absolute inset-0 bg-black/30 opacity-0 group-hover:opacity-100 transition flex items-center justify-center text-white text-[10px]"><i class="fa fa-search-plus"></i></div>
                                                        @endif
                                                    </div>
                                                </div>
                                            @else
                                                <span class="text-gray-300 font-light select-none italic text-[10px]">—</span>
                                            @endif
                                        </td>

                                        {{-- 8. STATUS BADGE --}}
                                        <td class="p-2.5 text-center align-middle whitespace-nowrap">
                                            <span class="text-white px-2 py-0.5 rounded-sm text-[9px] font-bold uppercase tracking-wide whitespace-nowrap inline-block shadow-3xs"
                                                  style="background-color:{{ $themeColor }};">{{ $badgeText }}</span>
                                        </td>

                                        {{-- 8b. RIWAYAT PROSES --}}
                                        @php
                                            $aLog    = $actorMap[$task->id] ?? [];
                                            $submitBy = $aLog['submit_officer']['nama']    ?? ($task->sender?->nama ?? null);
                                            $submitAt = $aLog['submit_officer']['at']      ?? null;
                                            $accBy    = $aLog['assign_tim']['nama']        ?? null;
                                            $accAt    = $aLog['assign_tim']['at']          ?? null;
                                            $cpBy     = $aLog['submit_checkpoint']['nama'] ?? null;
                                            $cpAt     = $aLog['submit_checkpoint']['at']   ?? null;
                                            $verifBy  = $aLog['verifikasi_acc']['nama']    ?? null;
                                            $verifAt  = $aLog['verifikasi_acc']['at']      ?? null;
                                            $cpFallback = ($task->status === 'ditugaskan' && $task->receiver?->nama) ? 'Belum — ditugaskan ke ' . $task->receiver->nama : '—';
                                        @endphp
                                        <td class="p-2.5 col-left align-middle col-proses" style="text-align:left !important;">
                                            <div class="space-y-1 text-[10px] leading-snug text-left">
                                                <div><span class="text-gray-400">Submit:</span> <b class="text-gray-800">{{ $submitBy ?? '—' }}</b>@if($submitAt) <span class="text-gray-400 font-mono text-[9px]">{{ $submitAt }}</span>@endif</div>
                                                <div><span class="text-gray-400">ACC:</span> <b class="text-gray-800">{{ $accBy ?? '—' }}</b>@if($accAt) <span class="text-gray-400 font-mono text-[9px]">{{ $accAt }}</span>@endif</div>
                                                <div><span class="text-gray-400">Checkpoint:</span> @if($cpBy)<b class="text-gray-800">{{ $cpBy }}</b>@if($cpAt) <span class="text-gray-400 font-mono text-[9px]">{{ $cpAt }}</span>@endif @else<span class="text-gray-400">{{ $cpFallback }}</span>@endif</div>
                                                @if($verifBy)
                                                    <div><span class="text-gray-400">Verifikasi:</span> <b class="text-emerald-700">{{ $verifBy }}</b>@if($verifAt) <span class="text-gray-400 font-mono text-[9px]">{{ $verifAt }}</span>@endif</div>
                                                @endif
                                            </div>
                                        </td>

                                        {{-- 9. AKSI --}}
                                        <td class="p-2.5 text-center align-middle">
                                            <div class="flex flex-col gap-1 items-center justify-center w-full max-w-[125px] mx-auto">
                                                <button type="button" onclick="openHistoriModal({{ $task->id }})"
                                                    class="w-full bg-emerald-50/50 border border-emerald-200 text-emerald-700 px-1.5 py-1 rounded text-[9px] font-bold cursor-pointer hover:bg-emerald-100 transition shadow-3xs">
                                                    <i class="fa fa-history"></i> Activity Log
                                                </button>

                                                @if((int) $task->assigned_by === (int) Auth::id() && in_array($task->status,['draft','direvisi','menunggu_approval']))
                                                    <button type="button" onclick="openEditAssetModal({{ $task->id }})"
                                                        class="w-full text-center bg-[#1ab394] text-white px-1.5 py-1 rounded text-[9px] font-bold shadow-sm hover:bg-[#18a689] transition border-0 cursor-pointer">
                                                        <i class="fa fa-edit"></i> Edit Aset
                                                    </button>
                                                @endif

                                                @if(in_array(Auth::user()->role,['supervisor','admin']))
                                                    @if($task->status === 'menunggu_approval')
                                                        <button type="button" onclick="openModalApproval({{ $task->id }})"
                                                            class="w-full text-center bg-[#ed5565] hover:bg-red-700 text-white px-1.5 py-1 rounded text-[9px] font-bold shadow-sm border-0 cursor-pointer transition">
                                                            <i class="fa fa-gavel"></i> ACC Supervisor
                                                        </button>
                                                    @elseif($task->status === 'approved')
                                                        <button type="button" onclick="openAssignModalForId({{ $task->id }},'{{ addslashes($task->deskripsi) }}')"
                                                            class="w-full bg-indigo-600 text-white px-1.5 py-1 rounded text-[9px] font-bold hover:bg-indigo-700 transition border-0 cursor-pointer shadow-sm">
                                                            <i class="fa fa-user-plus"></i> Assign Tim
                                                        </button>
                                                    @elseif($task->status === 'ditugaskan')
                                                        <button type="button" onclick="openModalApproval({{ $task->id }})"
                                                            class="w-full text-center bg-gray-600 hover:bg-gray-700 text-white px-1.5 py-1 rounded text-[9px] font-bold shadow-sm border-0 cursor-pointer transition">
                                                            <i class="fa fa-user-plus"></i> Edit Tugas Tim
                                                        </button>
                                                    @elseif($task->status === 'menunggu_verifikasi')
                                                        <button type="button" onclick="openModalVerifikasiAkhir({{ $task->id }})"
                                                            class="w-full text-center bg-orange-500 hover:bg-orange-600 text-white px-1.5 py-1 rounded text-[9px] font-bold shadow-sm border-0 cursor-pointer transition">
                                                            <i class="fa fa-check-square"></i> Verifikasi Final
                                                        </button>
                                                    @endif
                                                @endif

                                                @if(in_array(strtolower(Auth::user()->role), ['tim', 'staff', 'technical support']) && (int)$task->assigned_to === (int)Auth::id())
                                                    @if(in_array($task->status, ['ditugaskan', 'menunggu_verifikasi']))
                                                        <button type="button" onclick="openModalCheckpoint({{ $task->id }})"
                                                            class="w-full text-center bg-blue-600 hover:bg-blue-700 text-white px-1.5 py-1 rounded text-[9px] font-bold shadow-sm border-0 cursor-pointer transition">
                                                            <i class="fa fa-check"></i> Checkpoint Tim
                                                        </button>
                                                    @endif
                                                @endif

                                                @if(in_array(Auth::user()->role,['supervisor','admin']) && $task->status !== 'selesai')
                                                    <button type="button" onclick="confirmHapus({{ $task->id }})"
                                                        class="w-full bg-white text-[#ed5565] border border-[#ed5565] p-1 rounded text-[9px] hover:bg-[#ed5565] hover:text-white cursor-pointer font-bold transition shadow-sm">
                                                        Hapus
                                                    </button>
                                                @endif
                                            </div>
                                        </td>

                                        <td style="display:none;">{{ $spekTextData }}</td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td></td><td></td><td></td><td></td><td></td>
                                        <td class="text-center py-8 text-gray-400 italic text-xs">
                                            <i class="fa fa-inbox mr-1 text-base"></i> Belum ada data pendaftaran aset.
                                        </td>
                                        <td></td><td></td><td></td><td></td><td></td>
                                        <td style="display:none;"></td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    {{-- MOBILE CARD VIEW --}}
                    <div id="wrapper-mobile-cards" class="hidden grid grid-cols-1 gap-4"></div>
                    <div id="mobile-empty-state" class="p-6 text-center text-gray-400 bg-gray-50/50 font-light rounded-lg border border-dashed border-gray-200 hidden select-none">
                        <i class="fa fa-search text-2xl block mb-2 opacity-50"></i>
                        Tidak ada aset yang cocok dengan filter.
                    </div>

                    {{-- PAGINATION --}}
                    <div class="mt-5 flex flex-col sm:flex-row items-center justify-between gap-3 px-1 border-t border-gray-100 pt-4" id="pagination-wrapper">
                        <div class="flex items-center gap-3 text-xs text-gray-500">
                            <span id="pagination-info" class="font-medium">
                                Menampilkan {{ $assignments->firstItem() ?? 0 }}–{{ $assignments->lastItem() ?? 0 }} dari {{ $assignments->total() }} data
                            </span>
                            <select id="per-page-select" onchange="onPerPageChange(this.value)"
                                class="border border-gray-300 rounded px-2 py-1 text-xs bg-white font-semibold cursor-pointer focus:outline-none focus:border-[#1ab394]">
                                <option value="10" {{ $assignments->perPage() == 10 ? 'selected' : '' }}>10 / hal</option>
                                <option value="25" {{ $assignments->perPage() == 25 ? 'selected' : '' }}>25 / hal</option>
                                <option value="50" {{ $assignments->perPage() == 50 ? 'selected' : '' }}>50 / hal</option>
                                <option value="100" {{ $assignments->perPage() == 100 ? 'selected' : '' }}>100 / hal</option>
                            </select>
                        </div>
                        <div id="pagination-buttons" class="flex flex-wrap items-center gap-1"></div>
                    </div>

                </div>
            </div>
        </div>

    </div>

    {{-- MODAL OVERLAYS --}}
    <div id="histori-modal" class="fixed inset-0 bg-black/60 z-[90] flex items-center justify-center hidden backdrop-blur-sm p-4 overflow-y-auto">
        <div class="bg-white rounded shadow-2xl w-full max-w-lg overflow-hidden border border-gray-200 animate-fadeIn max-h-[90vh] flex flex-col">
            <div class="bg-[#1ab394] px-4 py-3 text-white flex justify-between items-center flex-shrink-0">
                <h4 class="font-bold text-xs uppercase m-0 tracking-wide flex items-center gap-2"><i class="fa fa-clock-o"></i> Histori &amp; Ringkasan Perangkat</h4>
                <button onclick="bukaTutupModal('histori-modal',false)" class="text-white text-xl font-light bg-transparent border-0 cursor-pointer">&times;</button>
            </div>
            <div class="p-6 space-y-6 bg-[#f8f8f9] overflow-y-auto flex-1">
                <div>
                    <h5 class="text-[11px] font-bold text-[#1ab394] uppercase tracking-wider mb-2 border-b border-gray-200 pb-1.5"><i class="fa fa-cube mr-1"></i> Ringkasan Unit</h5>
                    <div id="histori-spek-content" class="bg-white border border-gray-200 rounded p-4 text-xs text-gray-600 space-y-1.5 shadow-sm"></div>
                </div>
                <div>
                    <h5 class="text-[11px] font-bold text-[#1ab394] uppercase tracking-wider mb-2 border-b border-gray-200 pb-1.5"><i class="fa fa-list-ol mr-1"></i> Activity Log</h5>
                    <div class="max-h-[250px] overflow-y-auto pr-1">
                        <ul id="histori-timeline" class="relative border-l-[3px] border-gray-200 list-none p-0 pl-5 my-2 space-y-4 text-xs text-[#676a6c] ml-2"></ul>
                    </div>
                </div>
            </div>
            <div class="flex justify-end bg-white px-5 py-3 border-t border-gray-100 flex-shrink-0">
                <button type="button" onclick="bukaTutupModal('histori-modal',false)" class="px-5 py-2 text-xs text-gray-600 bg-white border border-gray-300 rounded cursor-pointer font-bold shadow-sm hover:bg-gray-50">Tutup</button>
            </div>
        </div>
    </div>

    <div id="qr-zoom-modal" class="fixed inset-0 bg-black/60 z-[110] flex items-center justify-center hidden backdrop-blur-sm animate-fadeIn p-4" onclick="hidePhotoZoom()">
        <div class="bg-white rounded-xl shadow-2xl w-full max-w-sm p-5 text-center flex flex-col items-center gap-4 border border-gray-100" onclick="event.stopPropagation()">
            <div id="zoom-title-teks" class="text-gray-700 font-bold text-xs uppercase tracking-wider border-b border-gray-100 pb-3 w-full">PRATINJAU MEDIA</div>
            <div class="w-full aspect-square bg-gray-50 border border-gray-100 rounded-lg overflow-hidden flex items-center justify-center p-1 shadow-inner">
                <img id="qr-zoom-img" class="max-w-full max-h-full object-contain select-none" alt="Zoom Photo">
            </div>
            <div id="qr-zoom-text" class="w-full bg-gray-50 border border-gray-100 text-gray-600 font-mono text-[10px] font-bold py-2 px-3 rounded-lg truncate tracking-tight shadow-sm"></div>
            <div class="qr-zoom-modal-nav">
                <button type="button" onclick="changeZoomPhoto(-1)" class="bg-gray-200 hover:bg-gray-300 text-gray-800 font-bold py-1.5 px-3 rounded text-xs border-0 cursor-pointer"><i class="fa fa-chevron-left"></i> Prev</button>
                <button type="button" onclick="changeZoomPhoto(1)" class="bg-gray-200 hover:bg-gray-300 text-gray-800 font-bold py-1.5 px-3 rounded text-xs border-0 cursor-pointer">Next <i class="fa fa-chevron-right"></i></button>
            </div>
            <button type="button" onclick="hidePhotoZoom()" class="w-full bg-gray-100 hover:bg-gray-200 text-gray-700 font-bold py-2.5 rounded-lg text-xs transition border-0 cursor-pointer">Tutup Tampilan</button>
        </div>
    </div>

    <div id="assign-modal" class="fixed inset-0 bg-black/60 z-50 flex items-center justify-center hidden backdrop-blur-xs p-4">
        <div class="bg-white rounded shadow-lg w-full max-w-md overflow-hidden border border-gray-200">
            <div class="bg-[#1ab394] px-4 py-3 text-white flex justify-between items-center">
                <h4 class="font-bold text-xs uppercase m-0" id="modal-title-supervisor"><i class="fa fa-paper-plane mr-2"></i>Penugasan Tim Lapangan</h4>
                <button onclick="bukaTutupModal('assign-modal',false)" class="text-white text-sm font-bold bg-transparent border-0 cursor-pointer">&times;</button>
            </div>
            <form id="supervisor-task-form" action="" method="POST" class="p-5 space-y-4 m-0 bg-white">
                @csrf
                <div>
                    <label class="font-bold text-gray-700 text-xs uppercase block mb-1">Instruksi Kerja Utama</label>
                    <textarea name="deskripsi" id="task-deskripsi" placeholder="Masukkan instruksi penugasan kerja..." required class="w-full min-h-[70px] border border-gray-300 rounded px-3 py-2 text-xs focus:outline-none font-medium" rows="2"></textarea>
                </div>
                <div>
                    <label class="font-bold text-gray-700 text-xs uppercase block mb-1">Anggota Tim Lapangan</label>
                    <select name="assigned_to" id="task-assigned-to" required class="w-full bg-white border border-gray-300 rounded px-3 py-2 text-xs focus:outline-none cursor-pointer font-semibold">
                        @foreach($timUsers as $user)
                            <option value="{{ $user->id }}">{{ $user->nama ?? $user->name }} ({{ $user->role }})</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="font-bold text-gray-700 text-xs uppercase block mb-1">Checkpoint Kerja Wajib</label>
                    <div id="wrapper-input-checkpoints"></div>
                </div>
                <div class="flex justify-end space-x-2 pt-3 border-t border-gray-100">
                    <button type="button" onclick="bukaTutupModal('assign-modal',false)" class="px-3 py-1.5 text-xs text-gray-600 bg-white border border-gray-300 rounded cursor-pointer font-semibold">Batal</button>
                    <button type="button" onclick="triggerKonfirmWA()" class="px-4 py-1.5 text-xs text-white bg-[#1ab394] rounded hover:bg-[#18a689] font-bold shadow-xs cursor-pointer border-0"><i class="fa fa-paper-plane mr-1"></i> Simpan &amp; WA</button>
                </div>
            </form>
        </div>
    </div>

    {{-- MODAL HAPUS DENGAN FORM TARGET --}}
    <div id="modal-hapus" class="fixed inset-0 bg-black/60 z-[100] flex items-center justify-center hidden backdrop-blur-sm p-4">
        <div class="bg-white rounded-lg shadow-2xl w-full max-w-sm overflow-hidden border border-red-200 animate-fadeIn">
            <div class="bg-red-600 px-4 py-3 text-white flex justify-between items-center">
                <h4 class="font-bold text-xs uppercase m-0 flex items-center gap-1.5"><i class="fa fa-exclamation-triangle"></i> Hapus Aset</h4>
                <button type="button" onclick="bukaTutupModal('modal-hapus',false)" class="bg-transparent border-0 text-white text-sm cursor-pointer">&times;</button>
            </div>
            <div class="p-6 text-xs text-gray-600 bg-white text-center">
                <i class="fa fa-trash-o text-4xl text-red-500 mb-2 block animate-pulse"></i>
                <div class="bg-red-50 border border-red-100 rounded p-3 mb-4 text-red-700 text-left leading-relaxed">
                    <strong>TINDAKAN DESTRUKTIF:</strong> Menghapus aset ini akan melenyapkan data spesifikasi, alokasi penerima, foto, dan histori secara permanen!
                </div>
            </div>
            <form id="form-hapus-target" method="POST" action="" class="m-0 inline">
                @csrf
                @method('DELETE')
                <div class="flex justify-end gap-2 px-5 py-3 bg-gray-50 border-t border-gray-200">
                    <button type="button" onclick="bukaTutupModal('modal-hapus',false)" class="px-4 py-1.5 text-xs text-gray-600 bg-white border border-gray-300 rounded cursor-pointer font-semibold shadow-sm hover:bg-gray-100">Batal</button>
                    <button type="submit" class="px-4 py-1.5 text-xs text-white bg-red-600 rounded hover:bg-red-700 font-bold border-0 cursor-pointer shadow-sm"><i class="fa fa-trash mr-1"></i> Hapus Permanen</button>
                </div>
            </form>
        </div>
    </div>

    <div id="modal-konfirm-wa" class="fixed inset-0 bg-black/60 z-[80] flex items-center justify-center hidden backdrop-blur-xs p-4">
        <div class="bg-white rounded-lg shadow-2xl w-full max-w-sm overflow-hidden border border-gray-200 animate-fadeIn">
            <div class="bg-indigo-500 px-4 py-3 text-white flex items-center gap-2 flex-shrink-0">
                <i class="fa fa-whatsapp"></i>
                <h4 class="font-bold text-xs uppercase m-0">Konfirmasi Tugas</h4>
            </div>
            <div class="p-5 text-xs text-gray-600 leading-relaxed bg-white">
                <p class="m-0">Apakah Anda yakin ingin menerbitkan tugas ini dan mengirim notifikasi WhatsApp ke Tim Lapangan?</p>
            </div>
            <div class="flex justify-end gap-2 px-5 py-4 bg-white border-t border-gray-100">
                <button type="button" onclick="closeModalKonfirmWA()" class="px-3 py-1.5 text-xs text-gray-600 bg-white border border-gray-300 rounded cursor-pointer font-semibold hover:bg-gray-100">Batal</button>
                <button type="button" onclick="submitSupervisorForm()" class="px-4 py-1.5 text-xs text-white bg-[#1ab394] rounded hover:bg-[#18a689] font-bold border-0 cursor-pointer">Kirim</button>
            </div>
        </div>
    </div>

    <div id="modal-viewer-foto" class="fixed inset-0 bg-black/60 z-[110] flex items-center justify-center hidden backdrop-blur-sm animate-fadeIn p-4" onclick="closeModalFoto()">
        <div class="bg-white rounded-xl shadow-2xl w-full max-w-sm p-5 text-center flex flex-col items-center gap-4 border border-gray-100" onclick="event.stopPropagation()">
            <div class="text-gray-700 font-bold text-xs uppercase tracking-wider border-b border-gray-100 pb-3 w-full flex items-center justify-between">
                <span>DOKUMENTASI UNIT</span>
                <button type="button" onclick="closeModalFoto()" class="text-gray-400 hover:text-gray-600 bg-transparent border-0 text-base cursor-pointer leading-none">&times;</button>
            </div>
            <div class="w-full aspect-square bg-gray-50 border border-gray-100 rounded-lg overflow-hidden flex items-center justify-center p-1 shadow-inner">
                <img id="viewer-foto-img" class="max-w-full max-h-full object-contain select-none" alt="Dokumentasi Aset">
            </div>
            <div id="viewer-foto-caption" class="w-full bg-gray-50 border border-gray-100 text-gray-600 font-mono text-[10px] font-bold py-2 px-3 rounded-lg truncate tracking-tight shadow-sm text-center"></div>
            <div id="viewer-foto-nav" class="qr-zoom-modal-nav hidden">
                <button type="button" onclick="changeViewerPhoto(-1)" class="bg-gray-200 hover:bg-gray-300 text-gray-800 font-bold py-1.5 px-3 rounded text-xs border-0 cursor-pointer"><i class="fa fa-chevron-left"></i> Prev</button>
                <button type="button" onclick="changeViewerPhoto(1)" class="bg-gray-200 hover:bg-gray-300 text-gray-800 font-bold py-1.5 px-3 rounded text-xs border-0 cursor-pointer">Next <i class="fa fa-chevron-right"></i></button>
            </div>
            <button type="button" onclick="closeModalFoto()" class="w-full bg-gray-100 hover:bg-gray-200 text-gray-700 font-bold py-2.5 rounded-lg text-xs transition border-0 cursor-pointer">Tutup Tampilan</button>
        </div>
    </div>

    @include('master_aset.form_input_officer')
    @include('master_aset.form_approval_supervisor')
    @include('master_aset.form_checkpoint_tim')
    @include('master_aset.form_verifikasi_akhir')

    {{-- SCRIPTS UTAMA --}}
    <script>
    var workflowTable = null;
    let timerDebounce;

    const currentUserId   = parseInt("{{ Auth::id() }}") || 0;
    const currentUserRole = "{{ Auth::user() ? Auth::user()->role : 'guest' }}";
    var saranCheckpointsMaster = @json($saranCheckpoints ?? []);
    var checkpointTags = [];

    var currentPhotos      = [];
    var currentPhotoIndex  = 0;
    var isQrMode           = false;

    var activeViewerPhotos  = [];
    var activeViewerIndex   = 0;
    var activeViewerCaption = '';

    var _pg = {
        page    : {{ $assignments->currentPage() }},
        lastPage: {{ $assignments->lastPage() }},
        perPage : {{ $assignments->perPage() }},
        total   : {{ $assignments->total() }},
        from    : {{ $assignments->firstItem() ?? 0 }},
        to      : {{ $assignments->lastItem()  ?? 0 }},
    };
    var _isLiveMode = false;

    function prosesLine(label, nama, waktu, fallback, warna) {
        var isi = nama
            ? '<b class="' + (warna || 'text-gray-800') + '">' + escapeHtml(nama) + '</b>' + (waktu ? ' <span class="text-gray-400 font-mono text-[9px]">' + escapeHtml(waktu) + '</span>' : '')
            : '<span class="text-gray-400">' + escapeHtml(fallback || '—') + '</span>';
        return '<div><span class="text-gray-400">' + label + ':</span> ' + isi + '</div>';
    }
    function prosesHtml(item, status, petugas) {
        var cpFallback = (status === 'ditugaskan' && petugas && petugas !== '—') ? 'Belum — ditugaskan ke ' + petugas : '—';
        return '<div class="space-y-1 text-[10px] leading-snug text-left">'
            + prosesLine('Submit', item.submit_by, item.submit_at)
            + prosesLine('ACC', item.acc_by, item.acc_at)
            + prosesLine('Checkpoint', item.checkpoint_by, item.checkpoint_at, cpFallback)
            + (item.verifikasi_by ? prosesLine('Verifikasi', item.verifikasi_by, item.verifikasi_at, null, 'text-emerald-700') : '')
            + '</div>';
    }

    function escapeHtml(text) {
        if (!text) return '';
        return String(text).replace(/[&<>"']/g, m => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#039;'}[m]));
    }
    function normalizeKey(str) {
        if (!str) return '';
        return String(str).trim().toLowerCase().replace(/[^a-z0-9]/g, '');
    }
    function _setFieldValue(id, value) {
        const el = document.getElementById(id);
        if (el) el.value = (value !== null && value !== undefined) ? value : '';
    }
    function _setSelectValue(id, value) {
        const el = document.getElementById(id);
        if (!el || value === null || value === undefined) return;
        const strVal = String(value).trim();

        if (el.tagName === 'SELECT') {
            if (Array.from(el.options).some(o => o.value === strVal)) el.value = strVal;
            return;
        }

        if (typeof setComboboxValue === 'function') {
            const list  = document.getElementById('list-options-' + id);
            const match = list ? Array.from(list.querySelectorAll('.combobox-option')).find(
                li => normalizeKey(li.getAttribute('data-value')) === normalizeKey(strVal)
            ) : null;
            const nilai = match ? match.getAttribute('data-value') : strVal;
            const label = match ? (match.querySelector('span')?.textContent.trim() || nilai) : (nilai || null);
            setComboboxValue(id, nilai, label);
        } else {
            el.value = strVal;
        }
    }

    function _setKodeQrEdit(rfid) {
        const list = document.getElementById('list-options-kode_qr');
        if (list && rfid && !Array.from(list.querySelectorAll('.combobox-option')).some(li => li.getAttribute('data-value') === rfid)) {
            const label = rfid + ' (Terpasang pada Unit Ini)';
            const li = document.createElement('li');
            li.className = 'combobox-option px-2.5 py-1.5 rounded hover:bg-emerald-50 hover:text-[#1ab394] cursor-pointer flex justify-between items-center transition select-none';
            li.setAttribute('data-value', rfid);
            li.setAttribute('data-search', label.toLowerCase());
            li.setAttribute('data-current-unit', 'true');
            li.onclick = function () { pilihCombobox('kode_qr', rfid, label); };
            li.innerHTML = '<span class="truncate"></span><i class="fa fa-check text-emerald-600 text-xs hidden check-icon"></i>';
            li.querySelector('span').textContent = label;
            list.insertBefore(li, list.firstChild);
        }
        setComboboxValue('kode_qr', rfid || '', rfid ? rfid + ' (Terpasang pada Unit Ini)' : null);
    }
    function _bersihkanKodeQrSisipan() {
        document.querySelectorAll('#list-options-kode_qr [data-current-unit]').forEach(el => el.remove());
    }
    function bukaTutupModal(id, buka) {
        var m = document.getElementById(id); if (!m) return;
        m.classList[buka ? 'remove' : 'add']('hidden');
        document.body.style.overflow = buka ? 'hidden' : '';
    }
    function showLoadingOverlay(show) {
        var el = document.getElementById('table-loading-overlay');
        if (el) el.classList[show ? 'add' : 'remove']('active');
    }

    function getSidebarEl() { return document.querySelector('#sidebar,.sidebar,.nav-sidebar,#side-menu'); }
    function openMobileSidebar()  { var s=getSidebarEl(); if(!s) return; s.classList.add('sidebar-open'); document.getElementById('app-sidebar-overlay').classList.add('active'); document.body.style.overflow='hidden'; }
    function closeMobileSidebar() { var ov=document.getElementById('app-sidebar-overlay'); if(!ov || !ov.classList.contains('active')) return; var s=getSidebarEl(); if(s) s.classList.remove('sidebar-open'); ov.classList.remove('active'); document.body.style.overflow=''; }
    function toggleMobileSidebar(){ var s=getSidebarEl(); if(!s) return; s.classList.contains('sidebar-open') ? closeMobileSidebar() : openMobileSidebar(); }

    function exportRowsSelector(idx, data, node) {
        var $checked = $('#workflow-table tbody input.row-check:checked');
        if ($checked.length === 0) return true;
        return $(node).find('input.row-check').is(':checked');
    }

    function updateSelectionUI() {
        var total = $('#workflow-table tbody input.row-check').length;
        var n     = $('#workflow-table tbody input.row-check:checked').length;
        var info  = document.getElementById('selected-info');
        if (info) {
            if (!total)      info.textContent = '';
            else if (n > 0)  info.innerHTML = '<i class="fa fa-check-square-o text-[#1ab394]"></i> ' + n + ' dipilih — export hanya data terpilih';
            else             info.textContent = 'Centang kotak paling atas (atau baris tertentu) untuk menampilkan tombol download';
        }
        var btnBox = document.getElementById('dt-buttons-container');
        if (btnBox) btnBox.style.display = n > 0 ? '' : 'none';
        var all = document.getElementById('check-all');
        if (all) {
            all.checked       = total > 0 && n === total;
            all.indeterminate = n > 0 && n < total;
        }
    }

    (function () {
        var w = document.getElementById('main-view-wrapper');
        if (w) w.addEventListener('scroll', closeMobileSidebar, { passive: true });
        window.addEventListener('scroll', closeMobileSidebar, { passive: true });
        window.addEventListener('resize', function () { if (window.innerWidth >= 768) closeMobileSidebar(); });
    })();

    $(document).on('change', '#check-all', function () {
        $('#workflow-table tbody input.row-check').prop('checked', this.checked);
        updateSelectionUI();
    });
    $(document).on('change', '#workflow-table tbody input.row-check', updateSelectionUI);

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
            responsive: false,
            autoWidth : false,
            dom       : '<"html5buttons">lrtip',
            columns: [
                { title:'<input type="checkbox" id="check-all" title="Pilih semua">', className:'no-export dt-center', orderable:false, responsivePriority:1 },
                { title:'Nomor IT (QR)',              className:'no-export dt-center' },
                { title:'Identitas & Dokumen',        className:'col-left' },
                { title:'Pemegang & Penempatan',      className:'col-left' },
                { title:'Instruksi & Checkpoint',     className:'col-instruksi col-left' },
                { title:'Kategori',                   className:'dt-center' },
                { title:'Progress',                   className:'dt-center' },
                { title:'Foto',                       className:'no-export dt-center' },
                { title:'Status Alur',                className:'dt-center' },
                { title:'Riwayat Proses',             className:'col-left' },
                { title:'Aksi',                       className:'no-export dt-center' },
                { title:'Spesifikasi Lengkap',        visible: false }
            ],
            language: {
                emptyTable : '<i class="fa fa-search mr-1"></i> Data tidak ditemukan',
                zeroRecords: '<i class="fa fa-search mr-1"></i> Data tidak ditemukan'
            },
            buttons: [
                { extend:'copy',  text:'<i class="fa fa-copy"></i>', className:'bg-white border border-gray-300 text-gray-700 px-2 rounded hover:bg-gray-50', exportOptions:{columns:[2,3,4,5,6,8,9,11], rows: exportRowsSelector} },
                { extend:'csv',   text:'CSV',   className:'bg-white border border-gray-300 text-gray-700 px-2 rounded hover:bg-gray-50', exportOptions:{columns:[2,3,4,5,6,8,9,11], rows: exportRowsSelector} },
                { extend:'excel', text:'Excel', className:'bg-white border border-gray-300 text-gray-700 px-2 rounded hover:bg-gray-50', exportOptions:{columns:[2,3,4,5,6,8,9,11], rows: exportRowsSelector} },
                { extend:'pdf',   text:'PDF',   className:'bg-white border border-gray-300 text-gray-700 px-2 rounded hover:bg-gray-50', orientation:'landscape', exportOptions:{columns:[2,3,4,5,6,8,9,11], rows: exportRowsSelector} },
                { extend:'print', text:'Print', className:'bg-white border border-gray-300 text-gray-700 px-2 rounded hover:bg-gray-50', exportOptions:{columns:[2,3,4,5,6,8,9,11], rows: exportRowsSelector} }
            ],
            ordering: false,
            destroy : true
        });

        if (workflowTable.buttons().length && $('#dt-buttons-container').length) {
            workflowTable.buttons().container().appendTo('#dt-buttons-container');
        }

        updateSelectionUI();
    }

    $(document).ready(function () {
        initDataTablesNative();
        if (window.innerWidth < 768) lakukanLiveSearch();
    });

    window.goToPage = function (page) {
        if (page < 1 || page > _pg.lastPage) return;
        _pg.page = page;
        lakukanLiveSearch();
        document.getElementById('desktop-table-wrapper')?.scrollIntoView({ behavior:'smooth', block:'start' });
    };

    window.onPerPageChange = function (val) {
        _pg.perPage = parseInt(val) || 25;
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
            info.textContent = 'Tidak ada data';
        } else {
            info.textContent = 'Menampilkan ' + _pg.from + '–' + _pg.to + ' dari ' + _pg.total + ' data';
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
        document.getElementById('filter-jenis').value       = '';
        document.getElementById('filter-pt').value          = '';
        document.getElementById('filter-status').value      = '';
        _pg.page = 1;
        lakukanLiveSearch();
    };

    window.triggerSearch = function () {
        _pg.page = 1;
        lakukanLiveSearch();
    };

    function lakukanLiveSearch() {
        clearTimeout(timerDebounce);

        const keyword      = document.getElementById('custom-live-search').value.trim();
        const filterJenis  = document.getElementById('filter-jenis').value;
        const filterPt     = document.getElementById('filter-pt').value;
        const filterStatus = document.getElementById('filter-status').value;

        const containerTabel  = document.getElementById('wrapper-baris-tabel');
        const containerMobile = document.getElementById('wrapper-mobile-cards');

        showLoadingOverlay(true);

        timerDebounce = setTimeout(function () {
            var params = new URLSearchParams();
            if (keyword)      params.append('keyword',       keyword);
            if (filterJenis)  params.append('filter_jenis',  filterJenis);
            if (filterPt)     params.append('filter_pt',     filterPt);
            if (filterStatus) params.append('filter_status', filterStatus);
            params.append('page',     _pg.page);
            params.append('per_page', _pg.perPage);

            fetch('/master-aset/live-search?' + params.toString())
                .then(function (r) { return r.json(); })
                .then(function (resp) {
                    showLoadingOverlay(false);
                    _isLiveMode = true;

                    var data, meta;
                    if (Array.isArray(resp)) {
                        data = resp;
                        meta = { current_page:1, last_page:1, total:resp.length, from:1, to:resp.length, per_page:resp.length };
                    } else {
                        data = resp.data || [];
                        meta = {
                            current_page : resp.current_page || 1,
                            last_page    : resp.last_page    || 1,
                            total        : resp.total        || data.length,
                            from         : resp.from         || (data.length ? 1 : 0),
                            to           : resp.to           || data.length,
                            per_page     : resp.per_page     || _pg.perPage,
                        };
                    }

                    _pg.page     = meta.current_page;
                    _pg.lastPage = meta.last_page;
                    _pg.total    = meta.total;
                    _pg.from     = meta.from;
                    _pg.to       = meta.to;
                    _pg.perPage  = meta.per_page;

                    if ($.fn.DataTable.isDataTable('#workflow-table')) {
                        $('#workflow-table').DataTable().destroy();
                    }
                    if (containerTabel)  containerTabel.innerHTML  = '';
                    if (containerMobile) containerMobile.innerHTML = '';

                    if (!data || data.length === 0) {
                        if (containerMobile) {
                            containerMobile.innerHTML = `
                                <div class="p-6 text-center text-gray-400 bg-gray-50/50 font-light rounded-lg border border-dashed border-gray-200 col-span-full">
                                    Antrean pendaftaran aset tidak ditemukan.
                                </div>`;
                        }
                        document.getElementById('mobile-empty-state')?.classList.remove('hidden');
                        updatePaginationUI();
                        initDataTablesNative();
                        return;
                    }

                    document.getElementById('mobile-empty-state')?.classList.add('hidden');

                    var desktopHtml = '';
                    var mobileHtml  = '';

                    data.forEach(function (item) {
                        var itemId        = item.id        || 0;
                        var itemDeskripsi = item.deskripsi || '—';
                        var itemPetugas   = item.petugas   || '—';
                        var itemJenis     = item.jenis     || '';
                        var itemProgress  = item.progress  || 0;
                        var itemStatus    = item.status    || 'draft';
                        var itemRfid      = item.rfid_code || null;
                        var itemNoAset    = (item.no_aset && item.no_aset !== '—' && !item.no_aset.startsWith('DRAFT-')) ? item.no_aset : null;
                        var itemNoSap     = (item.no_sap && item.no_sap !== '—') ? item.no_sap : null;
                        var itemNoPpa     = (item.nomor_ppa && item.nomor_ppa !== '—') ? item.nomor_ppa : (item.nomor_dokumen || '—');
                        var itemTglBeli   = item.tanggal_pembelian || '—';
                        var itemPtPemilik = item.pt_pemilik || null;
                        var senderNama    = item.sender_nama || 'Officer';

                        var themeColor = '#94a3b8';
                        var badgeText  = itemStatus.toUpperCase().replace(/_/g,' ');
                        if      (itemStatus === 'selesai')              { themeColor='#1ab394'; badgeText='TERDISTRIBUSI'; }
                        else if (itemStatus === 'menunggu_approval')    { themeColor='#f8ac59'; badgeText='MENUNGGU APPROVAL'; }
                        else if (itemStatus === 'approved')             { themeColor='#0284c7'; badgeText='APPROVED (SIAP TUGAS)'; }
                        else if (itemStatus === 'ditugaskan')           { themeColor='#3b82f6'; badgeText='DITUGASKAN TIM'; }
                        else if (itemStatus === 'menunggu_verifikasi')  { themeColor='#ea580c'; badgeText='MENUNGGU VERIFIKASI'; }
                        else if (itemStatus === 'direvisi')             { themeColor='#ed5565'; badgeText='DIREVISI'; }

                        var checkpointsHtml = '';
                        if (item.checkpoints && item.checkpoints.length > 0) {
                            checkpointsHtml = '<div class="flex flex-wrap justify-start gap-1 mt-1">';
                            item.checkpoints.forEach(function (cp) {
                                var svp  = cp.is_checked_svp == 1 || cp.is_checked_svp === true;
                                var tim  = cp.is_checked_tim == 1 || cp.is_checked_tim === true;
                                var cls  = svp ? 'bg-green-50 text-green-700 border-green-200 font-bold' : (tim ? 'bg-blue-50 text-blue-600 border-blue-200' : 'bg-gray-100 text-gray-500 border-gray-200');
                                var icon = svp ? 'fa-check-circle text-green-500' : (tim ? 'fa-check text-blue-400' : 'fa-circle-o text-gray-300');
                                checkpointsHtml += '<span class="inline-flex items-center gap-0.5 text-[9px] px-1.5 py-0.5 rounded-full border ' + cls + '">'
                                    + '<i class="fa ' + icon + '"></i> ' + escapeHtml(cp.nama_poin) + '</span>';
                            });
                            checkpointsHtml += '</div>';
                        }

                        var qrHtml = '<div class="flex flex-col items-center justify-center text-gray-400"><i class="fa fa-lock text-base"></i><span class="text-[9px] mt-0.5">Belum Terbit</span></div>';
                        if (itemRfid) {
                            var qrUrl = 'https://api.qrserver.com/v1/create-qr-code/?size=300x300&data=' + encodeURIComponent(itemRfid);
                            qrHtml = '<div class="flex flex-col items-center justify-center gap-1 mx-auto">'
                                + '<div class="inline-block p-1 bg-white border border-gray-200 rounded shadow-3xs cursor-zoom-in hover:border-blue-400"'
                                + ' onclick="showPhotoZoomDirect(\'' + qrUrl + '\',\'Nomor IT: ' + escapeHtml(itemRfid) + '\',true)">'
                                + '<img src="https://api.qrserver.com/v1/create-qr-code/?size=40x40&data=' + encodeURIComponent(itemRfid) + '" class="w-[40px] h-[40px] block mx-auto select-none" alt="QR">'
                                + '</div>'
                                + '<span class="bg-emerald-50 text-emerald-700 border border-emerald-200 font-mono text-[9px] font-bold px-1.5 py-0.5 rounded tracking-wide break-all max-w-[105px]">'
                                + escapeHtml(itemRfid) + '</span></div>';
                        }

                        // JIKA TIDAK ADA FOTO: TAMPILKAN STRIP BIASA (—) TANPA PREVIEW KOSONG
                        var photoHtml = '<span class="text-gray-300 font-light select-none italic text-[10px]">—</span>';
                        if (item.photos && Array.isArray(item.photos)) {
                            var validUrls = item.photos.filter(function(url) {
                                return url && url.trim() !== '' && !url.includes('/storage/null');
                            });

                            if (validUrls.length > 0) {
                                var jsonPhotos = JSON.stringify(validUrls).replace(/'/g, '&apos;');
                                photoHtml = '<div class="flex flex-col items-center justify-center mx-auto">'
                                    + '<div class="w-10 h-9 rounded overflow-hidden border border-gray-200 shadow-sm cursor-zoom-in relative group transition hover:border-blue-400"'
                                    + ' data-photos=\'' + jsonPhotos + '\''
                                    + ' onclick="event.stopPropagation(); showPhotoZoomElement(this,\'SAP: ' + escapeHtml(itemNoSap||'—') + '\')">'
                                    + '<img src="' + validUrls[0] + '" class="w-full h-full object-cover select-none" alt="Foto">'
                                    + (validUrls.length > 1
                                        ? '<div class="absolute inset-0 bg-black/40 flex items-center justify-center text-white text-[8px] font-bold">+' + (validUrls.length - 1) + '</div>'
                                        : '<div class="absolute inset-0 bg-black/30 opacity-0 group-hover:opacity-100 transition flex items-center justify-center text-white text-[10px]"><i class="fa fa-search-plus"></i></div>')
                                    + '</div></div>';
                            }
                        }

                        var actHtml = '<div class="flex flex-col gap-1 items-center justify-center w-full max-w-[125px] mx-auto">';
                        actHtml += '<button type="button" onclick="openHistoriModal(' + itemId + ')" class="w-full bg-emerald-50/50 border border-emerald-200 text-emerald-700 px-1.5 py-1 rounded text-[9px] font-bold cursor-pointer hover:bg-emerald-100 transition shadow-3xs"><i class="fa fa-history"></i> Activity Log</button>';

                        if (parseInt(item.assigned_by) === currentUserId && ['draft','direvisi','menunggu_approval'].includes(itemStatus)) {
                            actHtml += '<button type="button" onclick="openEditAssetModal(' + itemId + ')" class="w-full text-center bg-[#1ab394] text-white px-1.5 py-1 rounded text-[9px] font-bold shadow-sm hover:bg-[#18a689] transition border-0 cursor-pointer"><i class="fa fa-edit"></i> Edit Aset</button>';
                        }
                        if (['supervisor','admin'].includes(currentUserRole)) {
                            if (itemStatus === 'menunggu_approval') {
                                actHtml += '<button type="button" onclick="openModalApproval(' + itemId + ')" class="w-full text-center bg-[#ed5565] hover:bg-red-700 text-white px-1.5 py-1 rounded text-[9px] font-bold shadow-sm border-0 cursor-pointer transition"><i class="fa fa-gavel"></i> ACC Supervisor</button>';
                            } else if (itemStatus === 'approved') {
                                actHtml += '<button type="button" onclick="openAssignModalForId(' + itemId + ',\'' + escapeHtml(itemDeskripsi).replace(/'/g,"\\'") + '\')" class="w-full bg-indigo-600 text-white px-1.5 py-1 rounded text-[9px] font-bold hover:bg-indigo-700 transition border-0 cursor-pointer shadow-sm"><i class="fa fa-user-plus"></i> Assign Tim</button>';
                            } else if (itemStatus === 'ditugaskan') {
                                actHtml += '<button type="button" onclick="openModalApproval(' + itemId + ')" class="w-full text-center bg-gray-600 hover:bg-gray-700 text-white px-1.5 py-1 rounded text-[9px] font-bold shadow-sm border-0 cursor-pointer transition"><i class="fa fa-user-plus"></i> Edit Tugas Tim</button>';
                            } else if (itemStatus === 'menunggu_verifikasi') {
                                actHtml += '<button type="button" onclick="openModalVerifikasiAkhir(' + itemId + ')" class="w-full text-center bg-orange-500 hover:bg-orange-600 text-white px-1.5 py-1 rounded text-[9px] font-bold shadow-sm border-0 cursor-pointer transition"><i class="fa fa-check-square"></i> Verifikasi Final</button>';
                            }
                        }
                        var userRoleLower = (currentUserRole || '').toLowerCase();
                        if (['tim', 'staff', 'technical support'].includes(userRoleLower) && parseInt(item.assigned_to) === currentUserId) {
                            if (['ditugaskan', 'menunggu_verifikasi'].includes(itemStatus)) {
                                actHtml += '<button type="button" onclick="openModalCheckpoint(' + itemId + ')" class="w-full text-center bg-blue-600 hover:bg-blue-700 text-white px-1.5 py-1 rounded text-[9px] font-bold shadow-sm border-0 cursor-pointer transition"><i class="fa fa-check"></i> Checkpoint Tim</button>';
                            }
                        }
                        if (['supervisor','admin'].includes(currentUserRole) && itemStatus !== 'selesai') {
                            actHtml += '<button type="button" onclick="confirmHapus(' + itemId + ')" class="w-full bg-white text-[#ed5565] border border-[#ed5565] p-1 rounded text-[9px] hover:bg-[#ed5565] hover:text-white cursor-pointer font-bold transition shadow-sm">Hapus</button>';
                        }
                        actHtml += '</div>';

                        var ptPemilikHtml = itemPtPemilik
                            ? '<div class="pt-0.5"><span class="text-[9px] text-teal-800 bg-teal-50 border border-teal-200 px-1.5 py-0.5 rounded font-sans font-bold inline-block truncate max-w-full"><i class="fa fa-building text-teal-600 mr-1"></i>' + escapeHtml(itemPtPemilik) + '</span></div>'
                            : '';

                        desktopHtml += '<tr class="gradeA border-b border-gray-200 hover:bg-gray-50 transition">'
                            + '<td class="p-2.5 text-center align-middle"><input type="checkbox" class="row-check" value="' + itemId + '"></td>'
                            + '<td class="p-2.5 text-center align-middle">' + qrHtml + '</td>'
                            + '<td class="p-2.5 col-left align-middle font-mono text-[10px] text-gray-500" style="text-align: left !important;"><div class="space-y-1 text-left">'
                            +   '<div>No. Accounting: <span class="font-bold text-gray-700 text-xs">#' + escapeHtml(itemNoAset||'—') + '</span></div>'
                            +   '<div>Nomor SAP: <span class="font-bold text-gray-700">' + escapeHtml(itemNoSap||'—')   + '</span></div>'
                            +   '<div>Nomor PPA: <b class="text-gray-800">' + escapeHtml(itemNoPpa||'—') + '</b></div>'
                            +   '<div>Tgl. Beli: <b class="text-gray-800">' + escapeHtml(itemTglBeli) + '</b></div>'
                            +   ptPemilikHtml
                            + '</div></td>'
                            + '<td class="p-2.5 col-left align-middle text-[11px]" style="text-align: left !important;">'
                            +   '<div class="flex flex-col gap-1 text-left" style="text-align: left !important;">'
                            +     '<div class="flex items-center gap-1.5 text-left"><i class="fa fa-user text-gray-400 text-[10px] w-3.5 text-left shrink-0"></i><span class="font-bold text-gray-900 text-xs truncate">' + escapeHtml(item.pemakai || '—') + '</span></div>'
                            +     '<div class="flex items-center gap-1.5 text-left"><i class="fa fa-briefcase text-gray-400 text-[9px] w-3.5 text-left shrink-0"></i><span class="text-gray-600 font-semibold text-[10.5px] truncate">' + escapeHtml(item.departemen || '—') + '</span></div>'
                            +     '<div class="flex items-center gap-1.5 text-left"><i class="fa fa-map-marker text-red-400 text-[10px] w-3.5 text-left shrink-0"></i><span class="text-gray-500 text-[10px] break-words leading-snug">' + escapeHtml(item.lokasi || '—') + '</span></div>'
                            +     '<div class="flex items-start gap-1.5 text-left"><i class="fa fa-building-o text-gray-400 text-[10px] w-3.5 shrink-0 mt-0.5"></i><span class="text-[10px] break-words leading-snug"><span class="text-gray-400">Ruangan:</span> <b class="text-gray-800">' + escapeHtml(item.ruangan || '—') + '</b></span></div>'
                            +   '</div>'
                            + '</td>'
                            + '<td class="p-2.5 leading-relaxed align-middle col-instruksi col-left" style="text-align: left !important;">'
                            +   '<div class="font-bold text-gray-700 mb-1 text-xs text-justify leading-snug">' + escapeHtml(itemDeskripsi) + '</div>'
                            +   checkpointsHtml + '</td>'
                            + '<td class="p-2.5 text-center align-middle">'
                            +   (itemJenis ? '<span class="inline-block bg-blue-50 text-blue-700 border border-blue-200 text-[10px] px-2 py-0.5 rounded font-bold font-mono">' + escapeHtml(itemJenis) + '</span>' : '—')
                            + '</td>'
                            + '<td class="p-2.5 text-center align-middle">'
                            +   '<div class="w-16 mx-auto bg-[#f3f3f4] rounded-full h-1.5 mb-1 overflow-hidden"><div class="h-1.5 rounded-full" style="width:' + itemProgress + '%;background-color:' + themeColor + ';"></div></div>'
                            +   '<span class="font-mono font-bold text-[10px]" style="color:' + themeColor + '">' + itemProgress + '%</span>'
                            + '</td>'
                            + '<td class="p-2.5 text-center align-middle">' + photoHtml + '</td>'
                            + '<td class="p-2.5 text-center align-middle whitespace-nowrap"><span class="text-white px-2 py-0.5 rounded-sm text-[9px] font-bold uppercase tracking-wide inline-block shadow-3xs" style="background-color:' + themeColor + ';">' + badgeText + '</span></td>'
                            + '<td class="p-2.5 col-left align-middle col-proses" style="text-align:left !important;">' + prosesHtml(item, itemStatus, itemPetugas) + '</td>'
                            + '<td class="p-2.5 text-center align-middle">' + actHtml + '</td>'
                            + '<td style="display:none;">' + escapeHtml(item.spek_lengkap || '') + '</td>'
                            + '</tr>';

                        mobileHtml += '<div class="bg-white border border-[#e7eaec] rounded-lg shadow-sm p-4 space-y-3">'
                            + '<div class="flex justify-between items-start border-b border-gray-100 pb-2">'
                            +   '<div><span class="text-[10px] font-bold text-gray-400 uppercase">Unit &amp; PPA</span>'
                            +   '<div class="font-bold text-gray-800 font-mono text-sm">#' + escapeHtml(itemNoAset||'—') + '</div>'
                            +   '<div class="text-[11px] text-gray-500 font-mono">SAP: ' + escapeHtml(itemNoSap||'—') + '</div>'
                            +   '<div class="text-[10px] text-gray-500 font-mono">PPA: ' + escapeHtml(itemNoPpa||'—') + '</div>'
                            +   (itemPtPemilik ? '<div class="text-[10px] text-teal-800 font-semibold mt-1"><i class="fa fa-building text-teal-600 mr-1"></i>' + escapeHtml(itemPtPemilik) + '</div>' : '')
                            +   '</div>'
                            +   '<span class="text-white px-2 py-0.5 rounded text-[9px] font-bold uppercase tracking-wide shadow-3xs" style="background-color:' + themeColor + ';">' + badgeText + '</span>'
                            + '</div>'
                            + '<div class="text-xs text-gray-600 space-y-1">'
                            +   '<div><span class="text-gray-400">Pemegang:</span> <b>' + escapeHtml(item.pemakai || '—') + '</b> (' + escapeHtml(item.departemen || '—') + ')</div>'
                            +   '<div><span class="text-gray-400">Lokasi:</span> <b>' + escapeHtml(item.lokasi || '—') + '</b></div>'
                            +   '<div><span class="text-gray-400">Ruangan:</span> <b>' + escapeHtml(item.ruangan || '—') + '</b></div>'
                            +   '<div class="font-semibold text-gray-800 mt-1">' + escapeHtml(itemDeskripsi) + '</div>'
                            +   checkpointsHtml
                            + '</div>'
                            + '<div class="grid grid-cols-2 gap-2 text-[10px] pt-1 border-t border-gray-100">'
                            +   '<div><span class="text-gray-400">Kategori:</span> <b>' + escapeHtml(itemJenis||'—') + '</b></div>'
                            +   '<div><span class="text-gray-400">Petugas Adm:</span> <b>' + escapeHtml(senderNama) + '</b></div>'
                            +   '<div class="col-span-2"><span class="text-gray-400">Petugas Teknis:</span> <b>' + escapeHtml(itemPetugas||'Belum di-assign') + '</b></div>'
                            + '</div>'
                            + '<div class="mobile-actions-grid pt-2 border-t border-gray-100">' + actHtml + '</div>'
                            + '</div>';
                    });

                    if (containerTabel)  containerTabel.innerHTML  = desktopHtml;
                    if (containerMobile) containerMobile.innerHTML = mobileHtml;

                    updatePaginationUI();
                    initDataTablesNative();
                })
                .catch(function (err) {
                    showLoadingOverlay(false);
                    console.error('LiveSearch Error:', err);
                    if (containerTabel) containerTabel.innerHTML = '';
                    initDataTablesNative();
                });
        }, 280);
    }

    function showPhotoZoomDirect(url, text, qrMode) {
        isQrMode = !!qrMode;
        document.getElementById('qr-zoom-img').src = url;
        document.getElementById('qr-zoom-text').innerText = text;
        var nav = document.querySelector('.qr-zoom-modal-nav');
        if (nav) nav.style.display = qrMode ? 'none' : 'flex';
        bukaTutupModal('qr-zoom-modal', true);
    }
    function showPhotoZoomElement(elem, titleText) {
        var raw = elem.getAttribute('data-photos');
        if (!raw) return;
        try { openModalFoto(JSON.parse(raw), titleText); } catch(e) { console.error(e); }
    }
    function hidePhotoZoom() {
        bukaTutupModal('qr-zoom-modal', false);
        currentPhotos = []; isQrMode = false;
    }
    function changeZoomPhoto(step) {
        if (isQrMode || !currentPhotos.length) return;
        currentPhotoIndex = (currentPhotoIndex + step + currentPhotos.length) % currentPhotos.length;
        showPhotoZoomDirect(currentPhotos[currentPhotoIndex], document.getElementById('qr-zoom-text').innerText, false);
    }

    function openModalFoto(urls, caption) {
        activeViewerPhotos  = Array.isArray(urls) ? urls : [urls];
        activeViewerIndex   = 0;
        activeViewerCaption = caption || 'Dokumentasi Fisik Unit';
        renderViewerFotoCurrent();
        bukaTutupModal('modal-viewer-foto', true);
    }
    function renderViewerFotoCurrent() {
        var img = document.getElementById('viewer-foto-img');
        var cap = document.getElementById('viewer-foto-caption');
        var nav = document.getElementById('viewer-foto-nav');
        if (img) img.src = activeViewerPhotos[activeViewerIndex] || '';
        if (cap) cap.innerText = activeViewerCaption + (activeViewerPhotos.length > 1 ? ' (' + (activeViewerIndex+1) + '/' + activeViewerPhotos.length + ')' : '');
        if (nav) nav.classList[activeViewerPhotos.length > 1 ? 'remove' : 'add']('hidden');
    }
    function changeViewerPhoto(step) {
        if (activeViewerPhotos.length <= 1) return;
        activeViewerIndex = (activeViewerIndex + step + activeViewerPhotos.length) % activeViewerPhotos.length;
        renderViewerFotoCurrent();
    }
    function closeModalFoto() {
        bukaTutupModal('modal-viewer-foto', false);
        document.getElementById('viewer-foto-img').src = '';
        activeViewerPhotos = []; activeViewerIndex = 0;
    }

    function openAssignModalForId(assignmentId, currentDeskripsi) {
        document.getElementById('supervisor-task-form').action = '/master-aset/' + assignmentId + '/edit-penugasan';
        document.getElementById('task-deskripsi').value = currentDeskripsi || '';
        checkpointTags = [];
        fetch('/api/get-spesifikasi/' + assignmentId)
            .then(r => r.json())
            .then(data => {
                if (data.checkpoints && data.checkpoints.length > 0) {
                    checkpointTags = data.checkpoints.map(cp => cp.nama_poin);
                } else {
                    checkpointTags = [
                        'Verifikasi Kondisi Fisik & Port',
                        'Pemasangan Stiker QR Code Fisik',
                        'Instalasi OS & Software Standar'
                    ];
                }
                renderCheckpointTags();
            })
            .catch(() => renderCheckpointTags());
        bukaTutupModal('assign-modal', true);
    }

    function confirmHapus(assignmentId) {
        var form = document.getElementById('form-hapus-target');
        if (!form) {
            form = document.createElement('form');
            form.id = 'form-hapus-target';
            form.method = 'POST';
            form.className = 'hidden';
            form.innerHTML = '@csrf @method("DELETE")';
            document.body.appendChild(form);
        }
        form.action = "{{ url('master-aset/destroy') }}/" + assignmentId;
        bukaTutupModal('modal-hapus', true);
    }

    function openCreateAssetModal() {
        var form = document.getElementById('form-asset-input');
        if (form) form.reset();
        var ai = document.getElementById('assignment_id_input'); if (ai) ai.value = '';
        _bersihkanKodeQrSisipan();
        var tt = document.getElementById('modal-title-text');    if (tt) tt.innerText = 'Input Formulir Aset Baru & Alokasi Penerima';
        var pc = document.getElementById('preview-container');   if (pc) pc.innerHTML = '';
        var qd = document.getElementById('qr-detail-box');       if (qd) qd.classList.add('hidden');
        var dc = document.getElementById('dynamic-spec-fields');
        if (dc) dc.innerHTML = '<div class="col-span-full text-center py-3 text-gray-400 italic text-xs bg-gray-50 border border-dashed border-gray-200 rounded">Silakan pilih kategori perangkat untuk memuat isian spesifikasi.</div>';
        openModalInputAset();
    }

    function openEditAssetModal(taskId) {
        var form = document.getElementById('form-asset-input');
        if (form) form.reset();
        var pc = document.getElementById('preview-container'); if (pc) pc.innerHTML = '';
        var tt = document.getElementById('modal-title-text');  if (tt) tt.innerText = 'Perbarui Data Aset & Alokasi Penerima';
        var ai = document.getElementById('assignment_id_input'); if (ai) ai.value = taskId;
        _bersihkanKodeQrSisipan();
        _isEditMode = true;
        currentEditAttributes = {};

        var sc = document.getElementById('dynamic-spec-fields');
        if (sc) sc.innerHTML = '<div class="col-span-full flex items-center justify-center gap-2 py-6 text-gray-400 text-xs italic"><i class="fa fa-spinner fa-spin"></i> Memuat data spesifikasi aset...</div>';

        fetch('/api/get-spesifikasi/' + taskId, { headers:{'Accept':'application/json','X-Requested-With':'XMLHttpRequest'} })
            .then(function(r) { if(!r.ok) throw new Error('HTTP '+r.status); return r.json(); })
            .then(function(data) {
                if (data.aset) {
                    var aset = data.aset;
                    _setFieldValue('no_aset', (!aset.no_aset || aset.no_aset.startsWith('DRAFT-')) ? '' : aset.no_aset);
                    _setFieldValue('no_sap', aset.no_sap ?? '');
                    _setFieldValue('hostname', aset.hostname ?? '');
                    _setFieldValue('nomor_ppa', aset.nomor_ppa ?? (aset.nomor_dokumen ?? ''));
                    _setFieldValue('tanggal_pembelian', aset.tanggal_pembelian ?? '');
                    _setSelectValue('pt_pemilik_id', aset.pt_pemilik_id);

                    _setKodeQrEdit(aset.rfid_code ? String(aset.rfid_code).trim() : '');
                }

                currentEditAttributes = Object.assign({}, data.attr_map || {});
                if (Array.isArray(data.attributes)) {
                    data.attributes.forEach(function(attr) {
                        var key = String(attr.attribute_name ?? '').trim();
                        if (key) { 
                            currentEditAttributes[key] = attr.attribute_value ?? ''; 
                            currentEditAttributes[normalizeKey(key)] = attr.attribute_value ?? ''; 
                        }
                    });
                }

                _setFieldValue('penerima_nama', currentEditAttributes['nama_pengguna'] ?? '');
                var divisiVal = currentEditAttributes['departemen'] ?? '';
                var subDeptVal = currentEditAttributes['sub_departemen'] ?? '';
                _setSelectValue('penerima_departemen', divisiVal);
                if (divisiVal && typeof handleDeptChange === 'function') {
                    handleDeptChange(divisiVal, subDeptVal);
                }
                _setSelectValue('penerima_sub_departemen', subDeptVal);
                _setSelectValue('penerima_lokasi', currentEditAttributes['lokasi_ruang'] ?? '');
                _setSelectValue('penerima_ruangan', currentEditAttributes['ruangan'] ?? '');
                _setFieldValue('no_edoc_referensi', currentEditAttributes['nomor_ppa'] ?? (currentEditAttributes['no_edoc_referensi'] ?? ''));

                _setSelectValue('status_kondisi', data.kondisi ?? 'aman');
                _setFieldValue('keterangan_dokumentasi', data.keterangan ?? '');
                if (typeof toggleCatatanKondisi === 'function') toggleCatatanKondisi();

                var brandVal = currentEditAttributes['brand'] || '';
                _setSelectValue('brand', brandVal);

                _setFieldValue('tipe', currentEditAttributes['tipe'] ?? '');

                var katVal = currentEditAttributes['jenis'] || currentEditAttributes['kategori'] || '';
                if (katVal) {
                    _setSelectValue('select-kategori', katVal);
                    var katFinal = document.getElementById('select-kategori')?.value || katVal;
                    onKategoriChanged(katFinal, currentEditAttributes);
                } else {
                    _setSelectValue('select-kategori', '');
                }

                // Render foto tersimpan HANYA jika data.photos benar-benar berisi file
                if (pc) {
                    pc.innerHTML = '';
                    var activePhotos = (data.photos || []).filter(function(p) {
                        return p && p.trim() !== '' && !p.includes('/storage/null');
                    });

                    if (activePhotos.length > 0) {
                        var info = document.createElement('div');
                        info.className = 'w-full text-[10px] text-gray-500 mb-1';
                        info.textContent = 'Foto tersimpan sebelumnya (akan diganti jika Anda memilih foto baru):';
                        pc.appendChild(info);

                        activePhotos.forEach(function (u) {
                            var im = document.createElement('img');
                            im.src = u;
                            im.alt = 'Foto tersimpan';
                            im.className = 'w-20 h-20 object-cover rounded border border-gray-200';
                            pc.appendChild(im);
                        });
                    }
                }

                openModalInputAset(true);
            })
            .catch(function(err) {
                console.error('Gagal memuat spesifikasi:', err);
                if (sc) sc.innerHTML = '<div class="col-span-full text-center py-3 text-red-400 italic text-xs bg-red-50 border border-dashed border-red-200 rounded">⚠️ Gagal memuat data spesifikasi. Coba lagi.</div>';
                openModalInputAset(true);
            });
    }

    function renderSpekBlockHtml(aset, spekTeknis, kondisi, keterangan) {
        var ptPemilikVal = aset.pt_pemilik || (aset.pt_pemilik_rel ? aset.pt_pemilik_rel.nama_pt : '—');
        var h = '<div class="grid grid-cols-2 gap-2 font-medium text-[11px] mb-3">'
            + '<div><span class="text-gray-400">No Accounting:</span> <b>' + escapeHtml(aset.no_aset||'—') + '</b></div>'
            + '<div><span class="text-gray-400">No SAP:</span> <b>'         + escapeHtml(aset.no_sap||'—')  + '</b></div>'
            + '<div><span class="text-gray-400">No. PPA:</span> <b>'        + escapeHtml(aset.nomor_ppa||(aset.nomor_dokumen||'—')) + '</b></div>'
            + '<div><span class="text-gray-400">Tgl. Beli:</span> <b>'      + escapeHtml(aset.tanggal_pembelian_fmt||aset.tanggal_pembelian||'—') + '</b></div>'
            + '<div><span class="text-gray-400">Nomor IT:</span> <b>'       + escapeHtml(aset.rfid_code||'—') + '</b></div>'
            + '<div><span class="text-gray-400">Kategori:</span> <b>'       + escapeHtml(aset.jenis_alat||'—') + '</b></div>'
            + '<div><span class="text-gray-400">PT Pemilik:</span> <b class="text-teal-700">' + escapeHtml(ptPemilikVal) + '</b></div>'
            + '</div>';
        if (spekTeknis && spekTeknis.length) {
            h += '<div class="border-t border-gray-100 pt-2 mt-2"><div class="text-[10px] font-bold text-gray-400 uppercase tracking-wide mb-1.5"><i class="fa fa-microchip mr-1"></i> Spesifikasi Teknis</div><div class="grid grid-cols-2 gap-2 text-[11px]">';
            spekTeknis.forEach(function(s) { h += '<div class="flex flex-col"><span class="text-gray-400">' + escapeHtml(s.label) + '</span><b class="text-gray-700">' + escapeHtml(s.value) + '</b></div>'; });
            h += '</div></div>';
        }
        if (kondisi || keterangan) {
            h += '<div class="border-t border-gray-100 pt-2 mt-2 text-[11px] space-y-1">'
                + (kondisi    ? '<div><span class="text-gray-400">Kondisi:</span> '
                + (kondisi === 'aman'
                    ? '<span class="bg-emerald-50 text-emerald-700 border border-emerald-200 text-[10px] font-bold px-1.5 py-0.5 rounded">Aman</span>'
                    : '<span class="bg-amber-50 text-amber-700 border border-amber-200 text-[10px] font-bold px-1.5 py-0.5 rounded">Dengan Catatan</span>')
                + '</div>' : '')
                + (keterangan ? '<div><span class="text-gray-400">Keterangan:</span> ' + escapeHtml(keterangan) + '</div>' : '')
                + '</div>';
        }
        return h;
    }

    function openHistoriModal(taskId) {
        var spekBox     = document.getElementById('histori-spek-content');
        var timelineBox = document.getElementById('histori-timeline');
        spekBox.innerHTML     = '<div class="text-center py-3 text-gray-400 italic text-xs"><i class="fa fa-spinner fa-spin mr-1"></i> Memuat ringkasan unit...</div>';
        timelineBox.innerHTML = '<div class="text-center py-3 text-gray-400 italic text-xs"><i class="fa fa-spinner fa-spin mr-1"></i> Menarik kronologi alur...</div>';
        bukaTutupModal('histori-modal', true);

        fetch('/api/task-history/' + taskId)
            .then(function(r) { if(!r.ok) throw new Error('HTTP '+r.status); return r.json(); })
            .then(function(data) {
                spekBox.innerHTML = data.aset
                    ? renderSpekBlockHtml(data.aset, data.spek_teknis||[], data.kondisi, data.keterangan)
                    : '<div class="text-gray-400 italic py-2 text-center text-xs">Data spesifikasi aset belum diinput.</div>';
                timelineBox.innerHTML = (data.logs && data.logs.length)
                    ? data.logs.map(function(log) {
                        return '<li class="relative mb-5">'
                            + '<span class="absolute -left-[27px] top-1 bg-[#1ab394] w-2.5 h-2.5 rounded-full"></span>'
                            + '<div class="text-[11px] flex justify-between items-center">'
                            +   '<b class="text-gray-700 uppercase">' + escapeHtml(log.status_activity) + '</b>'
                            +   '<span class="text-gray-400 font-mono text-[10px]">' + escapeHtml(log.formatted_time) + '</span>'
                            + '</div>'
                            + '<p class="m-0 text-gray-600 text-xs mt-0.5">Oleh: <strong>' + escapeHtml(log.actor_name) + '</strong></p>'
                            + (log.notes ? '<div class="m-0 text-gray-500 text-[11px] mt-1 bg-white p-2 border border-gray-200 rounded leading-relaxed">' + escapeHtml(log.notes) + '</div>' : '')
                            + '</li>';
                      }).join('')
                    : '<div class="text-gray-400 italic text-center py-3 text-xs">Belum ada kronologi aktivitas tercatat.</div>';
            })
            .catch(function(err) {
                spekBox.innerHTML     = '<div class="text-red-500 text-xs italic text-center py-2"><i class="fa fa-exclamation-circle"></i> Gagal memuat data spesifikasi.</div>';
                timelineBox.innerHTML = '<div class="text-red-500 text-xs italic text-center py-2"><i class="fa fa-times-circle"></i> Terjadi kendala saat memuat log.</div>';
                console.error(err);
            });
    }

    function triggerKonfirmWA() {
        if (!document.getElementById('task-deskripsi').value.trim()) { alert('Kolom Instruksi wajib diisi.'); return; }
        if (checkpointTags.length === 0) { alert('Tambahkan minimal 1 checkpoint kerja.'); return; }
        document.getElementById('assign-modal').classList.add('hidden');
        document.getElementById('modal-konfirm-wa').classList.remove('hidden');
    }
    function closeModalKonfirmWA() {
        document.getElementById('modal-konfirm-wa').classList.add('hidden');
        document.getElementById('assign-modal').classList.remove('hidden');
    }
    function submitSupervisorForm() {
        bukaTutupModal('modal-konfirm-wa', false);
        bukaTutupModal('assign-modal', false);
        document.getElementById('supervisor-task-form').submit();
    }

    function renderCheckpointTags() {
        var wrapper = document.getElementById('wrapper-input-checkpoints'); if (!wrapper) return;
        wrapper.innerHTML = '<div class="relative mb-2"><div class="flex items-center gap-1.5"><div class="relative flex-1">'
            + '<input type="text" id="cp-search-input" placeholder="Ketik lalu Enter..." autocomplete="off"'
            + ' onkeydown="handleCpKeydown(event)" oninput="showCpSuggestions(this.value)"'
            + ' class="w-full border border-gray-300 rounded px-3 py-1.5 text-xs focus:outline-none focus:border-blue-400 font-medium">'
            + '<div id="cp-suggestions" class="absolute left-0 right-0 top-full mt-1 bg-white border border-gray-200 rounded shadow-lg z-[100] hidden max-h-36 overflow-y-auto"></div>'
            + '</div><button type="button" onclick="addCpFromInput()" class="bg-blue-600 hover:bg-blue-700 text-white px-3 py-1.5 text-xs rounded border-0 cursor-pointer font-bold"><i class="fa fa-plus mr-1"></i>Tambah</button></div></div>'
            + '<div id="cp-tags-container" class="flex flex-wrap gap-1.5 min-h-[38px] p-2 bg-gray-50 border border-gray-200 rounded"></div>';
        var container = document.getElementById('cp-tags-container');
        if (checkpointTags.length === 0) {
            container.innerHTML = '<span class="text-[10px] text-gray-300 italic self-center m-auto">Belum ada checkpoint — ketik dan tekan Enter</span>';
        } else {
            container.innerHTML = '';
            checkpointTags.forEach(function(tag, idx) {
                var pill = document.createElement('span');
                pill.className = 'inline-flex items-center gap-1.5 bg-blue-100 text-blue-800 text-[11px] px-2.5 py-1 rounded-full border border-blue-200 font-medium';
                pill.innerHTML = '<i class="fa fa-check-circle text-blue-400 text-[10px]"></i><span>' + escapeHtml(tag) + '</span>'
                    + '<input type="hidden" name="checkpoints[]" value="' + escapeHtml(tag) + '">'
                    + '<button type="button" onclick="removeCpTag(' + idx + ')" class="text-blue-300 hover:text-red-500 bg-transparent border-0 cursor-pointer p-0 font-bold ml-0.5">&times;</button>';
                container.appendChild(pill);
            });
        }
    }
    function handleCpKeydown(e) { if (e.key === 'Enter') { e.preventDefault(); addCpFromInput(); } }
    function addCpFromInput() {
        var input = document.getElementById('cp-search-input'); if (!input) return;
        var val = input.value.trim();
        if (val && !checkpointTags.includes(val)) { checkpointTags.push(val); renderCheckpointTags(); }
        input.value = ''; hideCpSuggestions();
    }
    function removeCpTag(idx) { checkpointTags.splice(idx, 1); renderCheckpointTags(); }
    function showCpSuggestions(query) {
        var box = document.getElementById('cp-suggestions');
        if (!box || !query) { hideCpSuggestions(); return; }
        var filtered = saranCheckpointsMaster.filter(s => s.toLowerCase().includes(query.toLowerCase()) && !checkpointTags.includes(s));
        if (!filtered.length) { hideCpSuggestions(); return; }
        box.innerHTML = filtered.slice(0,8).map(s =>
            '<div onclick="selectCpSuggestion(\'' + escapeHtml(s).replace(/'/g,"\\'") + '\')" class="px-3 py-2 text-xs text-gray-700 hover:bg-blue-50 cursor-pointer border-b last:border-0 flex items-center gap-2 font-medium"><i class="fa fa-plus text-blue-400 text-[10px]"></i>' + escapeHtml(s) + '</div>'
        ).join('');
        box.classList.remove('hidden');
    }
    function selectCpSuggestion(val) {
        if (!checkpointTags.includes(val)) { checkpointTags.push(val); renderCheckpointTags(); }
        var input = document.getElementById('cp-search-input'); if (input) { input.value = ''; input.focus(); }
        hideCpSuggestions();
    }
    function hideCpSuggestions() { var box = document.getElementById('cp-suggestions'); if (box) box.classList.add('hidden'); }

    document.addEventListener('click', function(e) {
        if (!e.target.closest('#cp-search-input') && !e.target.closest('#cp-suggestions')) hideCpSuggestions();
        ['modal-hapus','modal-konfirm-wa','assign-modal','histori-modal','qr-zoom-modal','modal-viewer-foto'].forEach(function(id) {
            var el = document.getElementById(id); if (el && e.target === el) bukaTutupModal(id, false);
        });
    });
    window.addEventListener('keydown', function(e) {
        if (e.key !== 'Escape') return;
        closeModalFoto();
        ['modal-hapus','modal-konfirm-wa','assign-modal','histori-modal','qr-zoom-modal'].forEach(function(id) {
            bukaTutupModal(id, false);
        });
    });
    </script>
@endsection