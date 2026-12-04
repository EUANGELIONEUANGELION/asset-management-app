@extends('layouts.app')

@section('title', 'Master Inventory Aset')

@push('styles')
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.11/css/jquery.dataTables.min.css">
    <link rel="stylesheet" href="https://cdn.datatables.net/buttons/2.4.2/css/buttons.dataTables.min.css">
    <link rel="stylesheet" href="https://cdn.datatables.net/responsive/2.5.0/css/responsive.dataTables.min.css">
    <style>
        .dataTables_wrapper { width: 100% !important; max-width: 100% !important; clear: both !important; }
        #inventory-table th, #inventory-table td {
            vertical-align: middle !important;
            word-wrap: break-word !important;
            white-space: normal !important;
        }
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
        .tag-status { display: inline-block; padding: 2px 8px; border-radius: 4px; font-size: 10px; font-weight: 700; text-transform: uppercase; border: 1px solid; }
        .custom-scroll::-webkit-scrollbar { width: 5px; height: 5px; }
        .custom-scroll::-webkit-scrollbar-track { background: #f8fafc; }
        .custom-scroll::-webkit-scrollbar-thumb { background-color: #cbd5e1; border-radius: 4px; }
    </style>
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

    {{-- PAGE HEADER & TOMBOL EXPORT --}}
    <div class="bg-white border-b border-[#e7eaec] px-4 sm:px-6 py-5 flex flex-col sm:flex-row justify-between items-start sm:items-center gap-3 flex-shrink-0 shadow-sm">
        <div>
            <h2 class="text-xl font-light text-gray-700 mb-1">
                <i class="fa fa-database text-[#1ab394] mr-1"></i> Database Master Inventory Aset
            </h2>
            <div class="text-xs text-gray-400">
                <span class="font-bold">Halo, {{ Auth::user()->nama ?? Auth::user()->name }}!</span>
                Daftar inventaris fisik unit terintegrasi dengan penempatan, riwayat, dan spesifikasi lengkap.
            </div>
        </div>
        <div class="flex items-center gap-2">
            {{-- TOMBOL EXPORT EXCEL SEMUA DATA DENGAN PARAMETER FILTER AKTIF --}}
           <a href="{{ route('inventory_aset.export_excel', request()->query()) }}" 
   class="bg-emerald-600 hover:bg-emerald-700 text-white px-4 py-2 rounded text-xs font-bold transition shadow-xs flex items-center gap-1.5 no-underline">
    <i class="fa fa-file-excel-o text-sm"></i> Export Excel (.XLSX)
</a>
        </div>
    </div>

    {{-- TAB PENDING ROLLBACK (JIKA ADA PERMOHONAN) --}}
    @if(!empty($totalPendingRollback) && $totalPendingRollback > 0)
        <div class="mx-4 sm:mx-6 mt-4 p-3 bg-amber-50 border border-amber-300 rounded-lg flex items-center justify-between text-xs">
            <div class="flex items-center gap-2 text-amber-900 font-medium">
                <i class="fa fa-clock-o text-amber-600 text-base fa-spin"></i>
                <span>Terdapat <strong>{{ $totalPendingRollback }}</strong> permohonan pembatalan disposisi (rollback) aset yang menunggu konfirmasi Admin/Supervisor.</span>
            </div>
            <a href="{{ route('inventory_aset.index', ['filter_status' => 'pending_rollback']) }}" 
               class="bg-amber-600 hover:bg-amber-700 text-white px-3 py-1.5 rounded font-bold transition text-[11px] no-underline flex items-center gap-1">
                <i class="fa fa-eye"></i> Tinjau Permohonan
            </a>
        </div>
    @endif

    {{-- FILTER PANEL LENGKAP --}}
    <div class="px-4 sm:px-6 pt-5 flex-shrink-0">
        <div class="bg-white border border-[#e7eaec] rounded shadow-sm p-4">
            <form action="{{ route('inventory_aset.index') }}" method="GET" class="m-0 space-y-3">
                <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-5 gap-3 items-end">
                    
                    {{-- Search Keyword --}}
                    <div class="md:col-span-2">
                        <label class="block text-[10px] font-bold text-gray-500 uppercase mb-1">Cari Aset / Identitas</label>
                        <div class="relative">
                            <input type="text" name="search" value="{{ request('search') }}" 
                                   placeholder="No. Accounting, SAP, QR, PPA, User, Hostname..."
                                   class="w-full border border-gray-300 rounded px-3 py-1.5 text-xs focus:outline-none focus:border-[#1ab394] font-medium pr-8">
                            <i class="fa fa-search absolute right-3 top-2 text-gray-400 text-xs pointer-events-none"></i>
                        </div>
                    </div>

                    {{-- Filter PT Pemilik --}}
                    <div>
                        <label class="block text-[10px] font-bold text-gray-500 uppercase mb-1">PT Pemilik</label>
                        <select name="filter_pt" class="w-full bg-white border border-gray-300 rounded px-2.5 py-1.5 text-xs focus:outline-none text-gray-600 font-semibold cursor-pointer">
                            <option value="">-- Semua PT Pemilik --</option>
                            @foreach($ptPemilikList ?? [] as $pt)
                                <option value="{{ $pt->id }}" {{ request('filter_pt') == $pt->id ? 'selected' : '' }}>{{ $pt->nama_pt }}</option>
                            @endforeach
                        </select>
                    </div>

                    {{-- Filter Status --}}
                    <div>
                        <label class="block text-[10px] font-bold text-gray-500 uppercase mb-1">Status Aset</label>
                        <select name="filter_status" class="w-full bg-white border border-gray-300 rounded px-2.5 py-1.5 text-xs focus:outline-none text-gray-600 font-semibold cursor-pointer">
                            <option value="">-- Semua Status --</option>
                            <option value="ready" {{ request('filter_status') == 'ready' ? 'selected' : '' }}>Ready</option>
                            <option value="terdistribusi" {{ request('filter_status') == 'terdistribusi' ? 'selected' : '' }}>Terdistribusi</option>
                            <option value="dipinjamkan" {{ request('filter_status') == 'dipinjamkan' ? 'selected' : '' }}>Dipinjamkan</option>
                            <option value="maintenance" {{ request('filter_status') == 'maintenance' ? 'selected' : '' }}>Maintenance</option>
                            <option value="liquidated" {{ request('filter_status') == 'liquidated' ? 'selected' : '' }}>Liquidated</option>
                            <option value="dijual" {{ request('filter_status') == 'dijual' ? 'selected' : '' }}>Terjual</option>
                            <option value="pending_rollback" {{ request('filter_status') == 'pending_rollback' ? 'selected' : '' }}>Pending Rollback</option>
                        </select>
                    </div>

                    {{-- Filter Kategori --}}
                    <div>
                        <label class="block text-[10px] font-bold text-gray-500 uppercase mb-1">Kategori Perangkat</label>
                        <select name="filter_jenis" class="w-full bg-white border border-gray-300 rounded px-2.5 py-1.5 text-xs focus:outline-none text-gray-600 font-semibold cursor-pointer">
                            <option value="">-- Semua Kategori --</option>
                            @foreach($semuaKategori ?? [] as $kat)
                                <option value="{{ $kat }}" {{ request('filter_jenis') == $kat ? 'selected' : '' }}>{{ $kat }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                {{-- Baris Filter Penempatan & Tombol Saring --}}
                <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-5 gap-3 items-end pt-2 border-t border-gray-100">
                    <div>
                        <label class="block text-[10px] font-bold text-gray-500 uppercase mb-1">Divisi</label>
                        <select name="filter_divisi" id="filter-divisi" onchange="handleDivisiFilterChange(this.value)" class="w-full bg-white border border-gray-300 rounded px-2.5 py-1.5 text-xs focus:outline-none text-gray-600 font-semibold cursor-pointer">
                            <option value="">-- Semua Divisi --</option>
                            @foreach($daftarDivisi ?? [] as $div)
                                <option value="{{ $div }}" {{ request('filter_divisi') == $div ? 'selected' : '' }}>{{ $div }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="block text-[10px] font-bold text-gray-500 uppercase mb-1">Departemen</label>
                        <select name="filter_departemen" id="filter-departemen" class="w-full bg-white border border-gray-300 rounded px-2.5 py-1.5 text-xs focus:outline-none text-gray-600 font-semibold cursor-pointer">
                            <option value="">-- Semua Departemen --</option>
                            @foreach($daftarDepartemenTampil ?? [] as $dept)
                                <option value="{{ $dept }}" {{ request('filter_departemen') == $dept ? 'selected' : '' }}>{{ $dept }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="block text-[10px] font-bold text-gray-500 uppercase mb-1">Lokasi Gedung</label>
                        <select name="filter_lokasi" class="w-full bg-white border border-gray-300 rounded px-2.5 py-1.5 text-xs focus:outline-none text-gray-600 font-semibold cursor-pointer">
                            <option value="">-- Semua Lokasi --</option>
                            @foreach($masterLokasiList ?? [] as $lok)
                                <option value="{{ $lok->nama_lokasi }}" {{ request('filter_lokasi') == $lok->nama_lokasi ? 'selected' : '' }}>{{ $lok->nama_lokasi }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="block text-[10px] font-bold text-gray-500 uppercase mb-1">Filter Usia Aset</label>
                        <select name="filter_usia" class="w-full bg-white border border-gray-300 rounded px-2.5 py-1.5 text-xs focus:outline-none text-gray-600 font-semibold cursor-pointer">
                            <option value="">-- Semua Usia --</option>
                            <option value="lt_1" {{ request('filter_usia') == 'lt_1' ? 'selected' : '' }}>< 1 Tahun</option>
                            <option value="gte_3" {{ request('filter_usia') == 'gte_3' ? 'selected' : '' }}>&ge; 3 Tahun</option>
                            <option value="gte_5" {{ request('filter_usia') == 'gte_5' ? 'selected' : '' }}>&ge; 5 Tahun</option>
                            <option value="gte_10" {{ request('filter_usia') == 'gte_10' ? 'selected' : '' }}>&ge; 10 Tahun</option>
                        </select>
                    </div>

                    <div class="flex gap-2">
                        <button type="submit" 
                                class="flex-1 bg-[#1ab394] hover:bg-[#18a689] text-white px-4 py-1.5 rounded text-xs font-bold transition shadow-xs border-0 cursor-pointer flex items-center justify-center gap-1.5">
                            <i class="fa fa-filter"></i> Saring
                        </button>
                        <a href="{{ route('inventory_aset.index') }}" 
                           class="flex-1 bg-gray-500 hover:bg-gray-600 text-white px-4 py-1.5 rounded text-xs font-bold transition shadow-xs border-0 cursor-pointer flex items-center justify-center gap-1.5 no-underline">
                            <i class="fa fa-refresh"></i> Reset
                        </a>
                    </div>
                </div>
            </form>
        </div>
    </div>

    {{-- TABEL DATA INVENTORY --}}
    <div class="p-4 sm:px-6 pb-6 flex-1 w-full">
        <div class="bg-white border border-[#e7eaec] rounded shadow-sm p-4 sm:p-6 mb-12 w-full overflow-hidden space-y-4">
            
            <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-2 border-b border-gray-100 pb-3">
                <span class="text-xs font-bold text-gray-700 uppercase tracking-wide flex items-center gap-1.5">
                    <i class="fa fa-cubes text-[#1ab394]"></i> Data Inventaris Terdaftar
                </span>
                <div class="flex items-center gap-3">
                    <span class="text-xs text-gray-400 font-medium">
                        Total: <b>{{ $assets->total() }}</b> unit aset
                    </span>
                    <select id="per-page-selector" onchange="window.location.href=this.value" class="border border-gray-300 rounded px-2 py-1 text-xs bg-white font-semibold cursor-pointer focus:outline-none focus:border-[#1ab394]">
                        @foreach($perPageOptions ?? [10, 25, 50, 100] as $opt)
                            <option value="{{ request()->fullUrlWithQuery(['per_page' => $opt]) }}" {{ $perPage == $opt ? 'selected' : '' }}>{{ $opt }} / hal</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div class="w-full overflow-x-auto block">
                <table id="inventory-table" class="w-full text-xs align-middle border-collapse">
                    <thead>
                        <tr class="bg-gray-50 text-gray-600 font-extrabold uppercase tracking-wider text-[10px] border-b border-gray-200">
                            <th class="text-center p-3 w-12">No</th>
                            <th class="text-center p-3 w-28">Nomor IT (QR)</th>
                            <th class="text-left p-3 w-56">Identitas &amp; Dokumen</th>
                            <th class="text-left p-3 w-64">Klasifikasi &amp; Spesifikasi</th>
                            <th class="text-left p-3 w-60">Pemegang &amp; Penempatan</th>
                            <th class="text-center p-3 w-28">Usia Aset</th>
                            <th class="text-center p-3 w-28">Status</th>
                            <th class="text-center p-3 w-28">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 text-gray-600">
                        @forelse($assets as $idx => $asset)
                            @php
                                $attrs = $assetAttributesMap[$asset->id] ?? [];
                                $dist  = $latestDistribusi->get($asset->id);
                                $pmj   = $latestPeminjaman->get($asset->id);

                                $qrCodeVal = $asset->rfid_code ?: $asset->no_aset;
                                $qrUrlModal = "https://api.qrserver.com/v1/create-qr-code/?size=250x250&data=" . urlencode($qrCodeVal);

                                // Pemegang & Lokasi
                                $pemegang = $dist->nama_penerima ?? ($attrs['nama_pengguna'] ?? '—');
                                $divisi   = $dist->nama_dept_terbaru ?? ($attrs['departemen'] ?? '—');
                                $subDept  = $dist->sub_departemen ?? ($attrs['sub_departemen'] ?? '');
                                $lokasi   = $dist->nama_lokasi_terbaru ?? ($attrs['lokasi_ruang'] ?? '—');
                                $ruangan  = $dist->nama_ruangan_terbaru ?? ($attrs['ruangan'] ?? '');

                                // Badge Status
                                $stBadge = match(strtolower($asset->status ?? '')) {
                                    'ready'         => ['bg'=>'bg-emerald-50 text-emerald-700 border-emerald-300', 'label'=>'READY'],
                                    'terdistribusi' => ['bg'=>'bg-teal-50 text-teal-700 border-teal-300', 'label'=>'TERDISTRIBUSI'],
                                    'dipinjamkan'   => ['bg'=>'bg-blue-50 text-blue-700 border-blue-300', 'label'=>'DIPINJAMKAN'],
                                    'maintenance'   => ['bg'=>'bg-amber-50 text-amber-700 border-amber-300', 'label'=>'MAINTENANCE'],
                                    'liquidated'    => ['bg'=>'bg-rose-50 text-rose-700 border-rose-300', 'label'=>'LIQUIDATED'],
                                    'dijual'        => ['bg'=>'bg-purple-50 text-purple-700 border-purple-300', 'label'=>'TERJUAL'],
                                    default         => ['bg'=>'bg-gray-100 text-gray-600 border-gray-300', 'label'=>strtoupper(str_replace('_',' ',$asset->status))],
                                };
                            @endphp
                            <tr class="hover:bg-emerald-50/20 transition">
                                <td class="text-center font-mono font-bold text-gray-400 p-3">
                                    {{ $assets->firstItem() + $idx }}
                                </td>
                                
                                {{-- QR Code --}}
                                <td class="text-center p-3">
                                    <div class="flex flex-col items-center justify-center gap-1">
                                        @if($asset->rfid_code)
                                            <img src="https://api.qrserver.com/v1/create-qr-code/?size=38x38&data={{ urlencode($asset->rfid_code) }}" 
                                                 class="w-9 h-9 border rounded p-0.5 bg-white shadow-3xs cursor-pointer" alt="QR"
                                                 onclick="showPhotoZoomDirect('{{ $qrUrlModal }}', 'Nomor IT: {{ $asset->rfid_code }}')">
                                            <span class="font-mono text-[9px] font-bold text-emerald-800 bg-emerald-50 border border-emerald-200 px-1 rounded break-all max-w-[95px]">
                                                {{ $asset->rfid_code }}
                                            </span>
                                        @else
                                            <span class="text-gray-300 font-mono text-[10px] italic">Belum Terbit</span>
                                        @endif
                                    </div>
                                </td>

                                {{-- Identitas & Dokumen --}}
                                <td class="p-3 text-left font-mono text-[11px] space-y-1">
                                    <div>Acc: <strong class="text-gray-800">{{ $asset->no_aset }}</strong></div>
                                    <div class="text-[10.5px] text-gray-500">SAP: <b>{{ $asset->no_sap ?: '—' }}</b></div>
                                    <div class="text-[10px] text-gray-400">PPA: {{ $asset->nomor_dokumen ?: ($attrs['nomor_ppa'] ?? '—') }}</div>
                                    <div class="pt-0.5">
                                        <span class="font-sans font-bold text-teal-800 bg-teal-50 border border-teal-200 px-1.5 py-0.5 rounded text-[9.5px]">
                                            <i class="fa fa-building text-teal-600 mr-1"></i>{{ $asset->ptPemilik->nama_pt ?? 'PT Wismilak' }}
                                        </span>
                                    </div>
                                </td>

                                {{-- Klasifikasi & Spesifikasi --}}
                                <td class="p-3 text-left text-xs space-y-1">
                                    <div class="font-bold text-gray-800">
                                        {{ $attrs['brand'] ?? '' }} {{ $attrs['tipe'] ?? '' }}
                                    </div>
                                    <div class="text-[10px] font-mono text-gray-500">
                                        Kat: <span class="text-blue-600 font-bold uppercase">{{ $attrs['jenis'] ?? ($attrs['kategori'] ?? '—') }}</span>
                                        @if($asset->hostname) &bull; Host: <b>{{ $asset->hostname }}</b> @endif
                                    </div>
                                    <div class="text-[10.5px] text-gray-500">
                                        {{ $attrs['spec_processor'] ?? ($attrs['processor'] ?? '') }}
                                        @if(!empty($attrs['spec_ram']) || !empty($attrs['ram'])) &bull; {{ $attrs['spec_ram'] ?? $attrs['ram'] }} @endif
                                        @if(!empty($attrs['spec_storage']) || !empty($attrs['storage'])) &bull; {{ $attrs['spec_storage'] ?? $attrs['storage'] }} @endif
                                    </div>
                                </td>

                                {{-- Pemegang & Penempatan --}}
                                <td class="p-3 text-left text-xs space-y-0.5">
                                    <div class="font-bold text-gray-900 flex items-center gap-1.5">
                                        <i class="fa fa-user text-gray-400 text-[10px] w-3 shrink-0"></i>
                                        <span class="truncate">{{ $pemegang }}</span>
                                    </div>
                                    <div class="text-[11px] text-gray-600 flex items-center gap-1.5">
                                        <i class="fa fa-briefcase text-gray-400 text-[10px] w-3 shrink-0"></i>
                                        <span class="truncate">{{ $divisi }}{{ $subDept ? ' - ' . $subDept : '' }}</span>
                                    </div>
                                    <div class="text-[10px] text-gray-400 font-mono flex items-center gap-1.5">
                                        <i class="fa fa-map-marker text-red-400 text-[10px] w-3 shrink-0"></i>
                                        <span class="truncate">{{ $lokasi }}{{ $ruangan ? ' (' . $ruangan . ')' : '' }}</span>
                                    </div>
                                </td>

                                {{-- Usia Aset --}}
                                <td class="p-3 text-center font-mono">
                                    @if($asset->usia && ($asset->usia['valid'] ?? false))
                                        <span class="font-bold text-emerald-700 text-xs block">{{ $asset->usia['label'] }}</span>
                                        <span class="text-[9px] text-gray-400">Beli: {{ $asset->tgl_beli ? $asset->tgl_beli->format('d/m/Y') : '—' }}</span>
                                    @elseif($asset->tahun_perolehan)
                                        <span class="font-bold text-gray-700 text-xs block">Thn {{ $asset->tahun_perolehan }}</span>
                                    @else
                                        <span class="text-gray-300">—</span>
                                    @endif
                                </td>

                                {{-- Status --}}
                                <td class="p-3 text-center">
                                    <span class="tag-status {{ $stBadge['bg'] }}">{{ $stBadge['label'] }}</span>
                                </td>

                                {{-- Aksi --}}
                                <td class="p-3 text-center">
                                    <div class="flex items-center justify-center gap-1.5">
                                        <a href="{{ route('inventory_aset.show', $asset->id) }}" 
                                           class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded bg-white hover:bg-emerald-50 text-emerald-700 border border-emerald-300 text-xs font-bold transition no-underline shadow-3xs" title="Lihat Detail Rincian">
                                            <i class="fa fa-eye"></i> Detail
                                        </a>

                                        @if(in_array(strtolower(Auth::user()->role ?? ''), ['officer', 'admin', 'supervisor']))
                                            <button type="button" onclick="bukaModalEditInventory({{ $asset->id }}, '{{ addslashes($asset->no_aset) }}', '{{ addslashes($asset->no_sap ?? '') }}', '{{ addslashes($asset->hostname ?? '') }}', '{{ addslashes($asset->nomor_garansi ?? '') }}', '{{ addslashes($asset->nomor_dokumen ?? '') }}', '{{ $asset->pt_pemilik_id }}', '{{ addslashes($asset->rfid_code ?? '') }}', '{{ addslashes($attrs['jenis'] ?? '') }}', '{{ addslashes($attrs['brand'] ?? '') }}', '{{ addslashes($attrs['tipe'] ?? '') }}', '{{ $asset->tgl_beli ? $asset->tgl_beli->format('Y-m-d') : ($attrs['tanggal_pembelian'] ?? '') }}', '{{ $attrs['kondisi'] ?? 'aman' }}', '{{ addslashes($attrs['keterangan'] ?? '') }}')"
                                                    class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded bg-white hover:bg-blue-50 text-blue-700 border border-blue-300 text-xs font-bold transition shadow-3xs cursor-pointer" title="Edit Aset & Spesifikasi">
                                                <i class="fa fa-pencil"></i> Edit
                                            </button>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="text-center py-8 text-gray-400 italic text-xs">
                                    <i class="fa fa-inbox text-2xl block mb-2 opacity-50"></i>
                                    Data inventaris aset tidak ditemukan.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{-- PAGINATION --}}
            <div class="mt-4 flex flex-col sm:flex-row items-center justify-between gap-3 px-1 border-t border-gray-100 pt-4">
                <div class="flex items-center gap-3 text-xs text-gray-500 font-medium">
                    <span>Menampilkan {{ $assets->firstItem() ?? 0 }}–{{ $assets->lastItem() ?? 0 }} dari {{ $assets->total() }} data</span>
                </div>
                <div>
                    {{ $assets->links() }}
                </div>
            </div>

        </div>
    </div>
</div>

{{-- MODAL EDIT INVENTORY ASET & SPESIFIKASI LENGKAP --}}
<div id="modal-edit-inventory" class="fixed inset-0 z-50 hidden overflow-y-auto bg-black/60 backdrop-blur-xs flex items-center justify-center p-3 sm:p-4 animate-fadeIn">
    <div class="bg-white w-full max-w-4xl rounded-xl shadow-2xl overflow-hidden flex flex-col max-h-[92vh] border border-gray-200 transition-all" onclick="event.stopPropagation()">
        
        <div class="bg-white border-b border-gray-200 px-6 py-4 flex justify-between items-center shrink-0">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-lg bg-blue-50 text-blue-600 border border-blue-200 flex items-center justify-center text-lg">
                    <i class="fa fa-pencil-square-o"></i>
                </div>
                <div>
                    <h3 class="text-base font-bold text-gray-800 m-0">Edit Identitas &amp; Spesifikasi Inventaris</h3>
                    <p class="text-xs text-gray-500 m-0">Perbarui data administrasi, atribut perangkat, dan nomor-nomor identitas</p>
                </div>
            </div>
            <button type="button" onclick="tutupModalEditInventory()" class="text-gray-400 hover:text-gray-700 bg-transparent border-0 cursor-pointer text-2xl font-light leading-none p-1 outline-none">&times;</button>
        </div>

        <div class="p-6 overflow-y-auto flex-1 space-y-4 bg-[#f8fafc]">
            <form id="form-edit-inventory" method="POST" action="" class="space-y-4 m-0">
                @csrf
                @method('PUT')

                {{-- 1. IDENTITAS ADMINISTRASI --}}
                <div class="bg-white border border-gray-200 rounded-lg shadow-xs overflow-hidden">
                    <div class="bg-gray-50 px-4 py-2.5 border-b border-gray-200 font-bold text-xs text-gray-700 uppercase flex items-center gap-1.5">
                        <i class="fa fa-id-card-o text-blue-500"></i> 1. Identitas Administrasi &amp; Dokumen
                    </div>
                    <div class="p-4 grid grid-cols-1 md:grid-cols-3 gap-3.5">
                        <div>
                            <label class="block text-xs font-bold text-gray-700 uppercase mb-1">No. Accounting (No. Aset) <span class="text-red-500">*</span></label>
                            <input type="text" name="no_aset" id="edit-no-aset" required class="w-full border border-gray-300 rounded px-3 py-2 text-xs font-mono font-bold text-gray-800 focus:outline-none focus:border-[#1ab394]">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-gray-700 uppercase mb-1">No. SAP <span class="text-red-500">*</span></label>
                            <input type="text" name="no_sap" id="edit-no-sap" required class="w-full border border-gray-300 rounded px-3 py-2 text-xs font-mono font-bold text-gray-800 focus:outline-none focus:border-[#1ab394]">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-gray-700 uppercase mb-1">Nomor IT (RFID/QR Pool)</label>
                            <input type="text" name="rfid_code" id="edit-rfid-code" class="w-full border border-gray-300 rounded px-3 py-2 text-xs font-mono text-gray-800 focus:outline-none focus:border-[#1ab394]">
                        </div>
                        <div>
                            <div class="flex justify-between items-center mb-1">
                                <label class="block text-xs font-bold text-gray-700 uppercase">Hostname</label>
                                <span class="text-[10px] text-gray-400 italic">Opsional</span>
                            </div>
                            <input type="text" name="hostname" id="edit-hostname" class="w-full border border-gray-300 rounded px-3 py-2 text-xs font-mono uppercase text-gray-800 focus:outline-none focus:border-[#1ab394]">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-gray-700 uppercase mb-1">No. Dokumen / PPA</label>
                            <input type="text" name="nomor_dokumen" id="edit-nomor-dokumen" class="w-full border border-gray-300 rounded px-3 py-2 text-xs font-mono text-gray-800 focus:outline-none focus:border-[#1ab394]">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-gray-700 uppercase mb-1">No. Garansi</label>
                            <input type="text" name="nomor_garansi" id="edit-nomor-garansi" class="w-full border border-gray-300 rounded px-3 py-2 text-xs font-mono text-gray-800 focus:outline-none focus:border-[#1ab394]">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-gray-700 uppercase mb-1">Tanggal Pembelian</label>
                            <input type="date" name="tanggal_pembelian" id="edit-tanggal-pembelian" class="w-full border border-gray-300 rounded px-3 py-2 text-xs font-mono text-gray-800 focus:outline-none focus:border-[#1ab394]">
                        </div>
                        <div class="md:col-span-2">
                            <label class="block text-xs font-bold text-gray-700 uppercase mb-1">PT Pemilik <span class="text-red-500">*</span></label>
                            <select name="pt_pemilik_id" id="edit-pt-pemilik" required class="w-full bg-white border border-gray-300 rounded px-3 py-2 text-xs focus:outline-none focus:border-[#1ab394]">
                                @foreach($ptPemilikList ?? [] as $pt)
                                    <option value="{{ $pt->id }}">{{ $pt->nama_pt }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                </div>

                {{-- 2. KLASIFIKASI & SPESIFIKASI DINAMIS --}}
                <div class="bg-white border border-gray-200 rounded-lg shadow-xs overflow-hidden">
                    <div class="bg-gray-50 px-4 py-2.5 border-b border-gray-200 font-bold text-xs text-gray-700 uppercase flex items-center gap-1.5">
                        <i class="fa fa-sliders text-[#1ab394]"></i> 2. Klasifikasi &amp; Atribut Spesifikasi Teknis
                    </div>
                    <div class="p-4 space-y-3.5">
                        <div class="grid grid-cols-1 md:grid-cols-3 gap-3.5">
                            <div>
                                <label class="block text-xs font-bold text-gray-700 uppercase mb-1">Kategori Perangkat <span class="text-red-500">*</span></label>
                                <select name="jenis" id="edit-jenis" required onchange="renderDynamicSpecsEdit(this.value)" class="w-full bg-white border border-gray-300 rounded px-3 py-2 text-xs focus:outline-none focus:border-[#1ab394]">
                                    <option value="">-- Pilih Kategori --</option>
                                    @foreach($kategoriEdit ?? [] as $k)
                                        <option value="{{ $k }}">{{ $k }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label class="block text-xs font-bold text-gray-700 uppercase mb-1">Brand / Merek <span class="text-red-500">*</span></label>
                                <select name="brand" id="edit-brand" required class="w-full bg-white border border-gray-300 rounded px-3 py-2 text-xs focus:outline-none focus:border-[#1ab394]">
                                    <option value="">-- Pilih Brand --</option>
                                    @foreach($saranBrand ?? [] as $sb)
                                        <option value="{{ $sb }}">{{ $sb }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label class="block text-xs font-bold text-gray-700 uppercase mb-1">Tipe / Seri Model <span class="text-red-500">*</span></label>
                                <input type="text" name="tipe" id="edit-tipe" required class="w-full border border-gray-300 rounded px-3 py-2 text-xs focus:outline-none focus:border-[#1ab394]">
                            </div>
                        </div>

                        {{-- Container Spesifikasi Teknis Khusus Kategori --}}
                        <div class="border-t border-gray-100 pt-3">
                            <span class="text-[11px] font-bold text-gray-500 uppercase tracking-wide mb-2 block">Parameter Spesifikasi Khusus</span>
                            <div id="dynamic-specs-edit-container" class="grid grid-cols-1 md:grid-cols-3 gap-3.5">
                                <div class="col-span-full text-center py-3 text-gray-400 italic text-xs bg-gray-50 border border-dashed border-gray-200 rounded">
                                    Pilih kategori perangkat di atas untuk memuat isian spesifikasi.
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- 3. KONDISI & CATATAN FISIK --}}
                <div class="bg-white border border-gray-200 rounded-lg shadow-xs overflow-hidden">
                    <div class="bg-gray-50 px-4 py-2.5 border-b border-gray-200 font-bold text-xs text-gray-700 uppercase flex items-center gap-1.5">
                        <i class="fa fa-wrench text-amber-500"></i> 3. Kondisi Fisik &amp; Keterangan Tambahan
                    </div>
                    <div class="p-4 grid grid-cols-1 md:grid-cols-2 gap-3.5">
                        <div>
                            <label class="block text-xs font-bold text-gray-700 uppercase mb-1">Status Kondisi Fisik</label>
                            <select name="status_kondisi" id="edit-status-kondisi" class="w-full bg-white border border-gray-300 rounded px-3 py-2 text-xs font-semibold focus:outline-none focus:border-[#1ab394]">
                                <option value="aman">Aman (Unit Normal Tanpa Kendala)</option>
                                <option value="dengan_catatan">Dengan Catatan (Ada Kendala / Minus)</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-gray-700 uppercase mb-1">Catatan Tambahan Officer</label>
                            <input type="text" name="keterangan_dokumentasi" id="edit-keterangan" placeholder="Minus fisik, kelengkapan adaptor, dsb..." class="w-full border border-gray-300 rounded px-3 py-2 text-xs focus:outline-none focus:border-[#1ab394]">
                        </div>
                    </div>
                </div>

                <div class="pt-3 border-t border-gray-200 flex justify-end gap-2">
                    <button type="button" onclick="tutupModalEditInventory()" class="px-4 py-2 bg-white border border-gray-300 text-gray-700 hover:bg-gray-50 rounded text-xs font-bold cursor-pointer transition">Batal</button>
                    <button type="submit" class="px-5 py-2 bg-[#1ab394] hover:bg-[#18a689] text-white rounded text-xs font-bold border-0 shadow-xs cursor-pointer flex items-center gap-1.5 transition">
                        <i class="fa fa-save"></i> Simpan Perubahan
                    </button>
                </div>
            </form>
        </div>

    </div>
</div>

{{-- MODAL ZOOM QR CODE --}}
<div id="modal-qr-preview" class="fixed inset-0 bg-black/60 z-[110] flex items-center justify-center hidden backdrop-blur-sm animate-fadeIn p-4" onclick="tutupModalQr()">
    <div class="bg-white rounded-xl shadow-2xl w-full max-w-sm p-5 text-center flex flex-col items-center gap-4 border border-gray-100" onclick="event.stopPropagation()">
        <div class="text-gray-700 font-bold text-xs uppercase tracking-wider border-b border-gray-100 pb-3 w-full">PRATINJAU MEDIA (QR CODE)</div>
        <div class="w-full aspect-square bg-gray-50 border border-gray-100 rounded-lg overflow-hidden flex items-center justify-center p-1 shadow-inner">
            <img id="img-qr-target" src="" class="max-w-full max-h-full object-contain select-none" alt="QR">
        </div>
        <div id="qr-modal-nomor-it" class="w-full bg-gray-50 border border-gray-100 text-gray-600 font-mono text-[10px] font-bold py-2 px-3 rounded-lg truncate tracking-tight shadow-sm text-center"></div>
        <button type="button" onclick="tutupModalQr()" class="w-full bg-gray-100 hover:bg-gray-200 text-gray-700 font-bold py-2.5 rounded-lg text-xs transition border-0 cursor-pointer">Tutup Tampilan</button>
    </div>
</div>

<script>
    var masterSpecsInventory = @json($masterSpekPerKategori ?? []);
    var pasanganDivisiDept = @json($pasanganDivisiDept ?? []);
    var currentEditAssetAttrs = {};

    function handleDivisiFilterChange(divisiName) {
        var deptSelect = document.getElementById('filter-departemen');
        if (!deptSelect) return;
        deptSelect.innerHTML = '<option value="">-- Semua Departemen --</option>';

        if (!divisiName || !pasanganDivisiDept[divisiName]) {
            var semuaDept = [];
            Object.values(pasanganDivisiDept).forEach(function(list) {
                list.forEach(function(item) {
                    if (!semuaDept.includes(item)) semuaDept.push(item);
                });
            });
            semuaDept.sort();
            semuaDept.forEach(function(d) {
                deptSelect.innerHTML += '<option value="' + d + '">' + d + '</option>';
            });
            return;
        }

        var listDept = pasanganDivisiDept[divisiName];
        listDept.forEach(function(d) {
            deptSelect.innerHTML += '<option value="' + d + '">' + d + '</option>';
        });
    }

    function bukaModalEditInventory(asetId, noAset, noSap, hostname, nomorGaransi, nomorDokumen, ptPemilikId, rfidCode, jenis, brand, tipe, tglBeli, kondisi, keterangan) {
        var form = document.getElementById('form-edit-inventory');
        form.action = '/inventory-assets/update/' + asetId;

        document.getElementById('edit-no-aset').value = noAset;
        document.getElementById('edit-no-sap').value = noSap;
        document.getElementById('edit-hostname').value = hostname;
        document.getElementById('edit-nomor-garansi').value = nomorGaransi;
        document.getElementById('edit-nomor-dokumen').value = nomorDokumen;
        document.getElementById('edit-rfid-code').value = rfidCode;
        document.getElementById('edit-tipe').value = tipe;
        document.getElementById('edit-tanggal-pembelian').value = tglBeli;
        document.getElementById('edit-keterangan').value = keterangan;

        var ptSel = document.getElementById('edit-pt-pemilik');
        if (ptSel) ptSel.value = ptPemilikId;

        var brandSel = document.getElementById('edit-brand');
        if (brandSel) brandSel.value = brand;

        var condSel = document.getElementById('edit-status-kondisi');
        if (condSel) condSel.value = (kondisi === 'dengan_catatan' ? 'dengan_catatan' : 'aman');

        var jenisSel = document.getElementById('edit-jenis');
        if (jenisSel) {
            jenisSel.value = jenis;
        }

        // Ambil atribut lengkap melalui API spesifikasi
        fetch('/api/get-spesifikasi/' + asetId)
            .then(r => r.json())
            .then(data => {
                currentEditAssetAttrs = Object.assign({}, data.attr_map || {});
                renderDynamicSpecsEdit(jenis, currentEditAssetAttrs);
            })
            .catch(() => {
                renderDynamicSpecsEdit(jenis, {});
            });

        document.getElementById('modal-edit-inventory').classList.remove('hidden');
        document.body.classList.add('overflow-hidden');
    }

    function tutupModalEditInventory() {
        document.getElementById('modal-edit-inventory').classList.add('hidden');
        document.body.classList.remove('overflow-hidden');
    }

    function renderDynamicSpecsEdit(kategoriKode, sourceAttrs = null) {
        var container = document.getElementById('dynamic-specs-edit-container');
        if (!container) return;

        if (!kategoriKode) {
            container.innerHTML = '<div class="col-span-full text-center py-3 text-gray-400 italic text-xs bg-gray-50 border border-dashed border-gray-200 rounded">Pilih kategori perangkat untuk memuat isian spesifikasi.</div>';
            return;
        }

        var fields = masterSpecsInventory[kategoriKode];
        if (!fields) {
            var matchedKey = Object.keys(masterSpecsInventory).find(function(k) {
                return k.trim().toLowerCase() === kategoriKode.trim().toLowerCase();
            });
            if (matchedKey) fields = masterSpecsInventory[matchedKey];
        }

        if (!fields || fields.length === 0) {
            container.innerHTML = '<div class="col-span-full text-center py-3 text-gray-400 italic text-xs bg-gray-50 border border-dashed border-gray-200 rounded">Tidak ada atribut spesifikasi khusus di Master untuk kategori ini.</div>';
            return;
        }

        var attrs = sourceAttrs || currentEditAssetAttrs || {};
        var normMap = {};
        Object.entries(attrs).forEach(function(e) {
            normMap[e[0].trim().toLowerCase()] = e[1];
        });

        var html = '';
        fields.forEach(function(f) {
            var keyRaw = String(f.field_key || '').trim();
            var keyNorm = keyRaw.toLowerCase();
            var val = (attrs[keyRaw] !== undefined && attrs[keyRaw] !== null) ? attrs[keyRaw] : (normMap[keyNorm] || '');
            val = String(val).trim();

            html += '<div>' +
                '<label class="block text-[11px] font-bold text-gray-700 uppercase mb-1">' + f.label + (f.is_required ? ' <span class="text-red-500">*</span>' : '') + '</label>';

            if (f.input_type === 'select' && Array.isArray(f.options) && f.options.length > 0) {
                html += '<select name="' + keyRaw + '" class="w-full bg-white border border-gray-300 rounded px-2.5 py-1.5 text-xs focus:outline-none focus:border-[#1ab394]" ' + (f.is_required ? 'required' : '') + '>' +
                    '<option value="">-- Pilih ' + f.label + ' --</option>';

                f.options.forEach(function(opt) {
                    var optStr = String(opt || '').trim();
                    var isSelected = (val.toLowerCase() === optStr.toLowerCase());
                    html += '<option value="' + optStr + '" ' + (isSelected ? 'selected' : '') + '>' + optStr + '</option>';
                });

                html += '</select>';
            } else {
                html += '<input type="text" name="' + keyRaw + '" value="' + val + '" placeholder="' + (f.placeholder || f.label) + '..." class="w-full border border-gray-300 rounded px-2.5 py-1.5 text-xs focus:outline-none focus:border-[#1ab394]" ' + (f.is_required ? 'required' : '') + '>';
            }

            html += '</div>';
        });

        container.innerHTML = html;
    }

    function showPhotoZoomDirect(url, text) {
        document.getElementById('img-qr-target').src = url;
        document.getElementById('qr-modal-nomor-it').textContent = text || '—';
        document.getElementById('modal-qr-preview').classList.remove('hidden');
        document.body.style.overflow = 'hidden';
    }

    function tutupModalQr() {
        document.getElementById('modal-qr-preview').classList.add('hidden');
        document.body.style.overflow = '';
    }

    window.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') {
            tutupModalQr();
            tutupModalEditInventory();
        }
    });
</script>
@endsection