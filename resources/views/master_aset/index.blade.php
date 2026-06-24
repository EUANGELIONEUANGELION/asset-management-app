@extends('layouts.app')

@section('title', 'Asset Data Management')

@section('content')

{{-- ── WRAPPER INDEPENDEN SCROLL (FIXED SIDEBAR SAFETY) ── --}}
<div class="w-full h-screen overflow-y-auto flex flex-col bg-[#f3f3f4] m-0 p-0" id="main-view-wrapper">

    {{-- ── FLASH TOAST ALERTS KONEKSI JITU ── --}}
    @if(session('toast_success'))
        <div class="mx-6 mt-4 p-3 bg-[#1ab394] text-white rounded shadow-sm text-xs font-bold flex items-center justify-between animate-fadeIn">
            <div class="flex items-center gap-2"><i class="fa fa-check-circle"></i> <span>{{ session('toast_success') }}</span></div>
            <button type="button" onclick="this.parentElement.remove()" class="bg-transparent border-0 text-white font-bold cursor-pointer outline-none hover:opacity-75">&times;</button>
        </div>
    @endif
    @if(session('toast_warning'))
        <div class="mx-6 mt-4 p-3 bg-[#f8ac59] text-white rounded shadow-sm text-xs font-bold flex items-center justify-between animate-fadeIn">
            <div class="flex items-center gap-2"><i class="fa fa-exclamation-triangle"></i> <span>{{ session('toast_warning') }}</span></div>
            <button type="button" onclick="this.parentElement.remove()" class="bg-transparent border-0 text-white font-bold cursor-pointer outline-none hover:opacity-75">&times;</button>
        </div>
    @endif
    @if(session('toast_error'))
        <div class="mx-6 mt-4 p-3 bg-[#ed5565] text-white rounded shadow-sm text-xs font-bold flex items-center justify-between animate-fadeIn">
            <div class="flex items-center gap-2"><i class="fa fa-times-circle"></i> <span>{{ session('toast_error') }}</span></div>
            <button type="button" onclick="this.parentElement.remove()" class="bg-transparent border-0 text-white font-bold cursor-pointer outline-none hover:opacity-75">&times;</button>
        </div>
    @endif

    {{-- ── PAGE HEADER ── --}}
    <div class="bg-white border-b border-[#e7eaec] px-4 sm:px-6 py-5 flex flex-col sm:flex-row justify-between items-start sm:items-center gap-3 flex-shrink-0 shadow-sm">
        <div>
            <h2 class="text-xl font-light text-gray-700 mb-1"><i class="fa fa-cubes text-[#1ab394] mr-1"></i> Asset Data Workflow</h2>
            <div class="text-xs text-gray-400">Pendaftaran spesifikasi logistik inventaris terintegrasi sistem matriks KPI &amp; pengingat otomatis Wismilak Gateway.</div>
        </div>
        
        <div class="flex flex-col sm:flex-row gap-2 w-full sm:w-auto">
            @if(Auth::user()->role === 'admin')
                <button onclick="togglePageSwitch()" id="btn-switch-page" class="bg-blue-600 text-white px-4 py-2 rounded text-xs font-semibold hover:bg-blue-700 transition shadow-sm cursor-pointer border-0 outline-none flex items-center justify-center gap-1">
                    <i class="fa fa-dashboard" id="icon-switch"></i> <span id="text-switch">Lihat Log Kinerja KPI Super</span>
                </button>
            @endif

            @if(Auth::user()->role === 'supervisor' || Auth::user()->role === 'admin')
                <button onclick="openAssignModal()" class="bg-[#1ab394] text-white px-4 py-2 rounded text-xs font-semibold hover:bg-[#18a689] transition shadow-sm border-0 cursor-pointer flex items-center justify-center gap-1">
                    <i class="fa fa-plus"></i> Tambah &amp; Tugaskan Tim
                </button>
            @endif
        </div>
    </div>

    {{-- ── DEFAULT VIEW TABEL UTAMA WORKFLOW ── --}}
    <div id="front-page-workflow" class="transition-all duration-300">
        {{-- PANEL FILTRASI --}}
        <div class="px-4 sm:px-6 pt-6 flex-shrink-0">
            <div class="bg-white border border-[#e7eaec] rounded shadow-sm p-4">
                <form action="{{ route('master_aset.index') }}" method="GET" class="m-0 grid grid-cols-1 sm:grid-cols-2 md:grid-cols-4 gap-3 items-end">
                    <div>
                        <label class="block text-[10px] font-bold text-gray-500 uppercase mb-1">Cari Spesifikasi / Petugas</label>
                        <input type="text" name="search" value="{{ request('search') }}" placeholder="Ketik No SAP, Nama Tim..." class="w-full border border-gray-300 rounded px-3 py-1.5 text-xs focus:outline-none focus:border-[#1ab394] font-medium">
                    </div>
                    <div>
                        <label class="block text-[10px] font-bold text-gray-500 uppercase mb-1">Saring Kategori Alat</label>
                        <select name="filter_jenis" class="w-full bg-white border border-gray-300 rounded px-2.5 py-1.5 text-xs focus:outline-none text-gray-600 cursor-pointer font-semibold">
                            <option value="">-- Semua Kategori --</option>
                            @foreach(['Notebook','Komputer','Mikrotik','Monitor','Printer','Switch Hub'] as $cat)
                                <option value="{{ $cat }}" {{ request('filter_jenis') === $cat ? 'selected' : '' }}>{{ $cat }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-[10px] font-bold text-gray-500 uppercase mb-1">Saring Status Alur</label>
                        <select name="filter_status" class="w-full bg-white border border-gray-300 rounded px-2.5 py-1.5 text-xs focus:outline-none text-gray-600 cursor-pointer font-semibold">
                            <option value="">-- Semua Status --</option>
                            <option value="pending" {{ request('filter_status') === 'pending' ? 'selected' : '' }}>PROSES INPUT / REVISI</option>
                            <option value="menunggu_validasi" {{ request('filter_status') === 'menunggu_validasi' ? 'selected' : '' }}>PENDING ACC SUPERVISOR</option>
                            <option value="ready" {{ request('filter_status') === 'ready' ? 'selected' : '' }}>READY (ACC VALID)</option>
                        </select>
                    </div>
                    <div class="flex gap-2">
                        <button type="submit" class="flex-1 bg-[#1ab394] text-white px-3 py-1.5 rounded text-xs font-semibold hover:bg-[#18a689] border-0 cursor-pointer shadow-sm transition">
                            <i class="fa fa-filter mr-1"></i> Filter
                        </button>
                        @if(request()->has('search') || request()->has('filter_jenis') || request()->has('filter_status'))
                            <a href="{{ route('master_aset.index') }}" class="bg-gray-100 text-gray-600 border border-gray-300 px-3 py-1.5 rounded text-xs font-semibold no-underline flex items-center justify-center hover:bg-gray-200 transition shadow-sm">
                                <i class="fa fa-refresh"></i>
                            </a>
                        @endif
                    </div>
                </form>
            </div>
        </div>

        {{-- MAIN DATA PANEL --}}
        <div class="p-4 sm:px-6 pb-6 flex-1">
            <div class="bg-white border border-[#e7eaec] rounded shadow-sm p-4 sm:p-6 mb-12">
                <h3 class="text-sm font-bold text-gray-700 uppercase tracking-wide mb-4 flex items-center gap-2">
                    <i class="fa fa-tasks text-[#1ab394]"></i> Alur Kontrol Tugas Lapangan
                </h3>

                {{-- 🖥️ MODE DESKTOP VIEW ── --}}
                <div class="hidden md:block overflow-x-auto">
                    <table class="w-full text-left text-xs border-collapse">
                        <thead>
                            <tr class="bg-[#f5f5f6] border-b border-[#e7eaec] text-[#676a6c] font-bold uppercase tracking-wider">
                                <th class="p-3 text-center" style="width: 50px;">ID</th>
                                <th class="p-3">Instruksi &amp; Checkpoint Hasil Kerja Tim</th>
                                <th class="p-3">Tim Lapangan</th>
                                <th class="p-3 text-center" style="width:120px;">Progress Live</th>
                                <th class="p-3 text-center" style="width:140px;">QR / RFID CODE PREVIEW</th>
                                <th class="p-3 text-center" style="width:110px;">DOKUMENTASI FOTO</th>
                                <th class="p-3 text-center" style="width:110px;">Status</th>
                                <th class="p-3 text-center" style="width:160px;">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="text-[#676a6c]">
                            @forelse($assignments as $task)
                            @php
                                $catatanSvp = DB::table('asset_attributes')->where('aset_id', $task->aset_id)->where('attribute_name', 'catatan_supervisor')->value('attribute_value');
                                $jenisBarang = DB::table('asset_attributes')->where('aset_id', $task->aset_id)->where('attribute_name', 'jenis')->value('attribute_value');
                                $fotos = \App\Models\DokumentasiAset::where('aset_id', $task->aset_id)->where('jenis_dokumentasi', 'input_aset')->get();
                                $assignments_checkpoints = DB::table('assignment_checkpoints')->where('assignment_id', $task->id)->get();
                                
                                // DEKLARASI WARNA INDIKATOR DINAMIS SINKRON
                                $statusLabel = strtolower(trim($task->status));
                                $themeColor = '#c2c2c2'; 
                                $badgeText = 'PROSES INPUT';
                                
                                if($statusLabel === 'completed') { $themeColor = '#1ab394'; $badgeText = 'READY (ACC)'; }
                                elseif($statusLabel === 'menunggu_validasi') { $themeColor = '#f8ac59'; $badgeText = 'PENDING ACC'; }
                                elseif($statusLabel === 'process' && $catatanSvp && $catatanSvp !== 'Disetujui') { $themeColor = '#ed5565'; $badgeText = 'SUBMIT REVISI'; }
                                else { $themeColor = '#1c84c6'; }
                            @endphp
                            <tr class="border-b border-[#e7eaec] hover:bg-[#f9f9f9] transition {{ ($task->assigned_to === Auth::id() && $task->status !== 'completed') ? 'border-l-4' : '' }}" style="border-left-color: {{ ($task->assigned_to === Auth::id() && $task->status !== 'completed') ? $themeColor : 'transparent' }}">
                                <td class="p-3 font-mono text-gray-400 text-center align-middle font-bold">#{{ $task->id }}</td>
                                <td class="p-3 leading-relaxed align-middle">
                                    <div class="font-bold text-gray-700 mb-1.5 text-sm">{{ $task->deskripsi }}</div>
                                    @if($assignments_checkpoints->count() > 0)
                                        <div class="flex flex-wrap gap-1 max-w-sm">
                                            @foreach($assignments_checkpoints as $cp)
                                                @php
                                                    $checkedSvp = $cp->is_checked_svp ?? false;
                                                    $checkedTim = $cp->is_checked_tim ?? false;
                                                @endphp
                                                <span class="inline-flex items-center gap-0.5 text-[10px] px-2 py-0.5 rounded-full border 
                                                    {{ $checkedSvp ? 'bg-green-50 text-green-700 border-green-200 font-bold' : ($checkedTim ? 'bg-blue-50 text-blue-600 border-blue-200' : 'bg-gray-100 text-gray-500 border-gray-200') }}">
                                                    <i class="fa {{ $checkedSvp ? 'fa-check-circle text-green-500' : ($checkedTim ? 'fa-check text-blue-400' : 'fa-circle-o text-gray-300') }}"></i> {{ $cp->nama_poin }}
                                                    @if($checkedTim && !$checkedSvp) <span class="text-[8px] text-blue-400 ml-0.5">(Done)</span> @endif
                                                </span>
                                            @endforeach
                                        </div>
                                    @endif
                                    @if($task->status === 'process' && $catatanSvp && $catatanSvp !== 'Disetujui')
                                        <div class="text-[10px] text-red-600 font-bold mt-1.5 bg-red-50 p-2 rounded border border-red-200 inline-block animate-fadeIn"><i class="fa fa-warning"></i> REVISI SV: "{{ $catatanSvp }}"</div>
                                    @endif
                                </td>
                                <td class="p-3 font-bold text-gray-700 align-middle">
                                    <div>{{ $task->receiver->nama ?? '-' }}</div>
                                    @if($jenisBarang)
                                        <span class="inline-block bg-gray-100 text-gray-600 text-[9px] px-1.5 py-0.5 rounded font-mono mt-0.5"><i class="fa fa-desktop text-gray-400"></i> {{ $jenisBarang }}</span>
                                    @endif
                                </td>
                                
                                <td class="p-3 text-center align-middle">
                                    <div class="w-full bg-[#f3f3f4] rounded-full h-1.5 mb-1 overflow-hidden">
                                        <div class="h-1.5 rounded-full transition-all duration-300" style="width: {{ $task->progress_percent ?? 0 }}%; background-color: {{ $themeColor }};"></div>
                                    </div>
                                    <span class="font-mono font-bold text-[10px]" style="color: {{ $themeColor }}">{{ $task->progress_percent ?? 0 }}%</span>
                                </td>

                                {{-- 🖼️ QR / RFID PREVIEW ZOOM UNIFIED ── --}}
                                <td class="p-3 text-center align-middle">
                                    @if($task->status === 'completed' && $task->aset?->rfid_code)
                                        <div class="flex flex-col items-center justify-center gap-1 group">
                                            <div class="inline-block p-1 bg-white border border-gray-200 rounded shadow-3xs cursor-zoom-in transition hover:border-blue-400 hover:scale-105" 
                                                 onclick="showPhotoZoom('https://api.qrserver.com/v1/create-qr-code/?size=250x250&data={{ urlencode($task->aset->rfid_code) }}', 'QR/RFID CODE: {{ $task->aset->rfid_code }}')">
                                                <img src="https://api.qrserver.com/v1/create-qr-code/?size=55x55&data={{ urlencode($task->aset->rfid_code) }}" class="w-[45px] h-[45px] block mx-auto select-none">
                                            </div>
                                            <span class="font-mono text-[9px] font-bold text-gray-500 bg-gray-50 border border-gray-200 px-1 py-0.5 rounded tracking-tighter select-all max-w-[120px] truncate">
                                                {{ $task->aset->rfid_code }}
                                            </span>
                                        </div>
                                    @elseif($task->status === 'menunggu_validasi' || ($task->aset && $task->aset->status === 'pending_approval'))
                                        <span class="text-orange-500 font-bold text-[10px] flex flex-col items-center justify-center gap-0.5 select-none"><i class="fa fa-lock text-xs animate-pulse"></i> Draf Terkunci</span>
                                    @else
                                        <span class="text-gray-300 italic text-[10px] select-none">— Belum Diterbitkan —</span>
                                    @endif
                                </td>

                                {{-- 🖼️ FOTO DOKUMENTASI UNIT LAPANGAN TERANG DAN SEJAJAR ── --}}
                                <td class="p-3 text-center align-middle">
                                    @if($fotos->count() > 0)
                                        @php
                                            $allPhotoUrls = $fotos->map(fn($f) => asset('storage/' . $f->url_foto))->toArray();
                                        @endphp
                                        <div class="flex flex-col items-center justify-center gap-1">
                                            <div class="w-12 h-10 rounded overflow-hidden border border-gray-200 shadow-sm cursor-zoom-in hover:opacity-80 transition relative"
                                                 data-photos='@json($allPhotoUrls)'
                                                 onclick="showPhotoZoom(this, 'FOTO UNIT: {{ $task->aset->no_aset ?? 'Device' }}')">
                                                <img src="{{ asset('storage/' . $fotos->first()->url_foto) }}" class="w-full h-full object-cover select-none">
                                                @if($fotos->count() > 1)
                                                    <div class="absolute inset-0 bg-black/40 flex items-center justify-center text-white text-[9px] font-bold">
                                                        +{{ $fotos->count() - 1 }}
                                                    </div>
                                                @endif
                                            </div>
                                            <button type="button" 
                                                data-photos='@json($allPhotoUrls)'
                                                onclick="showPhotoZoom(this, 'FOTO UNIT: {{ $task->aset->no_aset ?? 'Device' }}')" 
                                                class="bg-transparent border-0 text-[10px] text-[#f8ac59] font-bold mt-0.5 cursor-pointer hover:underline outline-none p-0 flex items-center gap-0.5 justify-center">
                                                <i class="fa fa-eye"></i> Lihat Foto ({{ $fotos->count() }})
                                            </button>
                                        </div>
                                    @else
                                        <span class="text-gray-300 font-light select-none italic text-[10px]">— Tidak Ada Foto —</span>
                                    @endif
                                </td>

                                {{-- BADGE STATUS KONTROL KONSISTEN (whitespace-nowrap) ── --}}
                                <td class="p-3 text-center align-middle whitespace-nowrap" style="width: 120px;">
                                    <span class="text-white px-2.5 py-1 rounded-sm text-[9px] font-bold uppercase tracking-wide whitespace-nowrap inline-block {{ in_array($statusLabel, ['menunggu_validasi']) || ($task->status === 'process' && $catatanSvp && $catatanSvp !== 'Disetujui') ? 'animate-pulse' : '' }}" style="background-color: {{ $themeColor }};">
                                        {{ $badgeText }}
                                    </span>
                                </td>
                                <td class="p-3 align-middle">
                                    <div class="flex flex-col gap-1 items-center justify-center">
                                        <button type="button" onclick="openHistoriModal({{ $task->id }})" class="w-full bg-[#f8fbfa] border border-[#1c84c6] text-[#1c84c6] hover:bg-[#1c84c6] hover:text-white px-2 py-1.5 rounded text-[10px] font-bold cursor-pointer transition shadow-sm outline-none"><i class="fa fa-history"></i> Histori &amp; Spek</button>
                                        
                                        @if(Auth::user()->role === 'tim' || Auth::user()->role === 'officer' || Auth::user()->role === 'staff')
                                            @if($task->assigned_to === Auth::id())
                                                @if($task->status === 'pending')
                                                    <form action="/aset/confirm/{{ $task->id }}" method="POST" class="w-full m-0">@csrf
                                                        <button type="submit" class="w-full bg-yellow-500 text-white px-2 py-1.5 rounded text-[10px] font-bold cursor-pointer border-0 shadow-sm transition"><i class="fa fa-check"></i> Confirm Tugas</button>
                                                    </form>
                                                @elseif($task->status === 'process')
                                                    <a href="{{ route('master_aset.formInput', $task->id) }}" class="w-full text-center bg-[#1ab394] text-white px-2 py-1.5 rounded text-[10px] font-bold shadow-sm no-underline block hover:bg-[#18a689] transition"><i class="fa fa-edit"></i> Isi Spesifikasi</a>
                                                @endif
                                            @endif
                                        @endif

                                        @if(Auth::user()->role === 'supervisor' || Auth::user()->role === 'admin')
                                            @if($task->status === 'menunggu_validasi' || ($task->aset && $task->aset->status === 'pending_approval'))
                                                <a href="{{ route('master_aset.formApproval', $task->id) }}" class="w-full text-center bg-[#ed5565] text-white px-2 py-1.5 rounded text-[10px] font-bold shadow-sm no-underline block hover:bg-[#d54c5a] transition animate-pulse"><i class="fa fa-gavel"></i> Periksa &amp; ACC</a>
                                            @elseif($task->status === 'completed' && $task->aset?->rfid_code)
                                                <button type="button" onclick="printQrLabel('{{ $task->aset->rfid_code }}','{{ $task->aset->no_sap ?? '-' }}','{{ $task->aset->no_aset ?? '-' }}')" class="w-full bg-gray-700 text-white px-2 py-1.5 rounded text-[10px] hover:bg-gray-800 font-bold cursor-pointer border-0 transition shadow-sm"><i class="fa fa-print"></i> Print Label</button>
                                            @endif
                                            @if($task->status !== 'completed')
                                                <div class="flex gap-1 w-full mt-1">
                                                    @if($task->status === 'pending' && !$jenisBarang)
                                                        <button onclick="openEditModal({{ $task->id }}, '{{ addslashes($task->deskripsi) }}', '{{ $task->assigned_to }}')" class="flex-1 bg-white text-gray-600 border border-gray-300 p-1 rounded text-[10px] hover:bg-gray-50 cursor-pointer font-bold transition shadow-sm">Edit</button>
                                                    @endif
                                                    <button type="button" onclick="confirmHapus({{ $task->id }})" class="flex-1 bg-white text-[#ed5565] border border-[#ed5565] p-1 rounded text-[10px] hover:bg-[#ed5565] hover:text-white cursor-pointer font-bold transition shadow-sm">Hapus</button>
                                                </div>
                                            @endif
                                        @endif
                                    </div>
                                </td>
                            </tr>
                            @empty
                            <tr><td colspan="8" class="p-6 text-center text-gray-400 bg-gray-50/50 font-light select-none">Data penugasan logistik tidak ditemukan / kosong.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                {{-- 📱 MODE MOBILE & TABLET RESPONSIVE CARD VIEW ── --}}
                <div class="block md:hidden grid grid-cols-1 sm:grid-cols-2 gap-4">
                    @forelse($assignments as $task)
                    @php
                        $catatanSvp = DB::table('asset_attributes')->where('aset_id', $task->aset_id)->where('attribute_name', 'catatan_supervisor')->value('attribute_value');
                        $jenisBarang = DB::table('asset_attributes')->where('aset_id', $task->aset_id)->where('attribute_name', 'jenis')->value('attribute_value');
                        $fotos = \App\Models\DokumentasiAset::where('aset_id', $task->aset_id)->where('jenis_dokumentasi', 'input_aset')->get();
                        
                        $statusLabel = strtolower(trim($task->status));
                        $themeColor = '#c2c2c2'; 
                        $badgeText = 'INPUT';
                        if($statusLabel === 'completed') { $themeColor = '#1ab394'; $badgeText = 'READY'; }
                        elseif($statusLabel === 'menunggu_validasi') { $themeColor = '#f8ac59'; $badgeText = 'PENDING ACC'; }
                        elseif($statusLabel === 'process' && $catatanSvp && $catatanSvp !== 'Disetujui') { $themeColor = '#ed5565'; $badgeText = 'REVISI'; }
                    @endphp
                    <div class="bg-white border rounded-lg p-4 shadow-sm flex flex-col justify-between transition hover:shadow-xs relative" style="border-color: {{ $task->status === 'completed' ? '#1ab394' : '#e7eaec' }}">
                        <div class="absolute top-3 right-3 select-none whitespace-nowrap">
                            <span class="text-white text-[8px] px-2 py-0.5 rounded-sm font-bold uppercase whitespace-nowrap inline-block {{ in_array($statusLabel, ['menunggu_validasi']) || ($task->status === 'process' && $catatanSvp && $catatanSvp !== 'Disetujui') ? 'animate-pulse' : '' }}" style="background-color: {{ $themeColor }};">
                                {{ $badgeText }}
                            </span>
                        </div>

                        <div class="space-y-3">
                            <div class="flex items-center gap-1.5">
                                <span class="text-xs font-mono font-bold" style="color: {{ $themeColor }}">#{{ $task->id }}</span>
                                @if($jenisBarang)
                                    <span class="bg-gray-100 text-gray-700 text-[9px] font-bold px-1.5 py-0.5 rounded border border-gray-200 font-mono"><i class="fa fa-desktop text-gray-400"></i> {{ $jenisBarang }}</span>
                                @endif
                            </div>

                            <div>
                                <div class="text-xs font-bold text-gray-800 leading-normal line-clamp-2">{{ $task->deskripsi }}</div>
                                <div class="text-[10px] text-gray-400 mt-1 font-medium"><i class="fa fa-user"></i> Petugas: <span class="text-gray-600 font-bold">{{ $task->receiver->nama ?? '-' }}</span></div>
                            </div>

                            @if($task->status === 'process' && $catatanSvp && $catatanSvp !== 'Disetujui')
                                <div class="text-[10px] text-red-600 font-semibold bg-red-50 p-2 rounded border border-red-100 block"><i class="fa fa-warning"></i> Koreksi Atasan: "{{ $catatanSvp }}"</div>
                            @endif

                            {{-- 📱 PANEL INTERAKTIF MEDIA MOBILE SEJAJAR DAN SINKRON KEMBAR --}}
                            <div class="flex items-center gap-4 bg-gray-50/50 p-2 rounded border border-gray-100 justify-around">
                                {{-- SISI QR CODE MOBILE --}}
                                <div class="text-center select-none">
                                    <div class="text-[9px] text-gray-400 font-bold mb-1 uppercase">QR Code</div>
                                    @if($task->status === 'completed' && $task->aset?->rfid_code)
                                        <div class="w-10 h-10 border border-white rounded shadow-3xs overflow-hidden mx-auto cursor-zoom-in hover:opacity-80 transition"
                                             onclick="showPhotoZoom('https://api.qrserver.com/v1/create-qr-code/?size=250x250&data={{ urlencode($task->aset->rfid_code) }}', 'QR/RFID TAG: {{ $task->aset->rfid_code }}')">
                                            <img src="https://api.qrserver.com/v1/create-qr-code/?size=50x50&data={{ urlencode($task->aset->rfid_code) }}" class="w-full h-full object-cover">
                                        </div>
                                    @else
                                        <span class="text-gray-300 italic text-[10px] block mt-2">Belum Ada</span>
                                    @endif
                                </div>

                                {{-- SISI FOTO BUKTI MOBILE ── --}}
                                <div class="text-center select-none">
                                    <div class="text-[9px] text-gray-400 font-bold mb-1 uppercase">Foto Unit</div>
                                    @if($fotos->count() > 0)
                                        @php
                                            $allPhotoUrls = $fotos->map(fn($f) => asset('storage/' . $f->url_foto))->toArray();
                                        @endphp
                                        <div class="w-10 h-10 border border-white rounded shadow-3xs overflow-hidden mx-auto cursor-zoom-in hover:opacity-80 transition relative"
                                             data-photos='@json($allPhotoUrls)'
                                             onclick="showPhotoZoom(this, 'FOTO UNIT: {{ $task->aset->no_aset ?? 'Device' }}')">
                                            <img src="{{ asset('storage/' . $fotos->first()->url_foto) }}" class="w-full h-full object-cover">
                                            @if($fotos->count() > 1)
                                                <div class="absolute inset-0 bg-black/40 flex items-center justify-center text-white text-[8px] font-bold">
                                                    +{{ $fotos->count() - 1 }}
                                                </div>
                                            @endif
                                        </div>
                                    @else
                                        <span class="text-gray-300 italic text-[10px] block mt-2">Belum Ada</span>
                                    @endif
                                </div>
                            </div>
                        </div>

                        <div class="mt-4 pt-3 border-t border-gray-100 space-y-1.5">
                            <button type="button" onclick="openHistoriModal({{ $task->id }})" class="w-full bg-blue-50 text-blue-600 py-1.5 rounded text-xs hover:bg-blue-100 border border-blue-200 font-bold cursor-pointer transition shadow-3xs"><i class="fa fa-history"></i> Histori &amp; Spek</button>
                            
                            @if((Auth::user()->role === 'tim' || Auth::user()->role === 'officer' || Auth::user()->role === 'staff') && $task->assigned_to === Auth::id())
                                @if($task->status === 'pending')
                                    <form action="/aset/confirm/{{ $task->id }}" method="POST" class="w-full m-0">@csrf
                                        <button type="submit" class="w-full bg-[#f8ac59] text-white py-1.5 rounded text-xs font-bold hover:opacity-90 cursor-pointer border-0 shadow-xs transition animate-bounce"><i class="fa fa-check mr-1"></i> Confirm Tugas</button>
                                    </form>
                                @elseif($task->status === 'process')
                                    <a href="{{ route('master_aset.formInput', $task->id) }}" class="w-full text-center bg-[#1ab394] text-white py-1.5 rounded text-xs font-bold shadow-2xs no-underline block hover:bg-[#18a689] transition"><i class="fa fa-edit"></i> Isi Spesifikasi</a>
                                @endif
                            @endif

                            @if(Auth::user()->role === 'supervisor' || Auth::user()->role === 'admin')
                                @if($task->status === 'menunggu_validasi' || ($task->aset && $task->aset->status === 'pending_approval'))
                                    <a href="{{ route('master_aset.formApproval', $task->id) }}" class="w-full text-center bg-[#ed5565] text-white px-2 py-1.5 rounded text-xs font-bold shadow-2xs no-underline block hover:bg-[#d54c5a] transition animate-pulse"><i class="fa fa-gavel"></i> Periksa &amp; ACC</a>
                                @elseif($task->status === 'completed' && $task->aset?->rfid_code)
                                    <button type="button" onclick="printQrLabel('{{ $task->aset->rfid_code }}','{{ $task->aset->no_sap ?? '-' }}','{{ $task->aset->no_aset ?? '-' }}')" class="w-full bg-gray-700 text-white py-1.5 rounded text-xs hover:bg-gray-800 font-bold cursor-pointer border-0 transition shadow-sm"><i class="fa fa-print"></i> Print Label</button>
                                @endif
                                @if($task->status !== 'completed')
                                    <div class="grid {{ ($task->status === 'pending' && !$jenisBarang) ? 'grid-cols-2' : 'grid-cols-1' }} gap-2 w-full">
                                        @if($task->status === 'pending' && !$jenisBarang)
                                            <button onclick="openEditModal({{ $task->id }}, '{{ addslashes($task->deskripsi) }}', '{{ $task->assigned_to }}')" class="bg-white text-gray-600 border border-gray-300 py-1.5 rounded text-xs font-bold hover:bg-gray-50 shadow-3xs transition"><i class="fa fa-pencil"></i> Edit</button>
                                        @endif
                                        <button type="button" onclick="confirmHapus({{ $task->id }})" class="w-full bg-red-50 text-red-500 py-1.5 rounded text-xs font-bold hover:bg-red-100 shadow-3xs transition"><i class="fa fa-trash"></i> Hapus</button>
                                    </div>
                                @endif
                            @endif
                        </div>
                    </div>
                    @empty
                    <div class="p-6 text-center text-gray-400 bg-gray-50/50 font-light rounded-lg border border-dashed border-gray-200 col-span-full select-none">Data penugasan logistik tidak ditemukan / kosong.</div>
                    @endforelse
                </div>
            </div>
        </div>
    </div>

    {{-- 📊 BACK PAGE: DETIL PENINJAUAN MATRIKS KINERJA KPI (EXCLUSIVELY FOR ADMIN) --}}
    @if(Auth::user()->role === 'admin')
    <div id="back-page-kpi" class="hidden px-4 sm:px-6 pb-6 flex-1 animate-fadeIn">
        <div class="bg-white border border-[#e7eaec] rounded shadow-sm p-4 sm:p-6 mt-6">
            <h3 class="text-sm font-bold text-blue-600 uppercase tracking-wide mb-4 flex items-center gap-2 select-none">
                <i class="fa fa-bar-chart"></i> Ruang Kendali Manajemen &amp; Audit Log KPI Petugas
            </h3>
            
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs border-collapse">
                    <thead>
                        <tr class="bg-gray-50 border-b border-gray-200 text-gray-600 font-semibold uppercase tracking-wider">
                            <th class="p-3 text-center" style="width: 70px;">Task ID</th>
                            <th class="p-3">Nama Anggota Tim</th>
                            <th class="p-3">Instruksi Pokok</th>
                            <th class="p-3 text-center" style="width: 200px;">Progress Completeness Matrix</th>
                            <th class="p-3 text-center" style="width: 150px;">Lama Respon Konfirmasi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 text-gray-600 bg-white">
                        @foreach($assignments as $task)
                        <tr class="hover:bg-gray-50 transition">
                            <td class="p-3 font-mono text-center text-gray-500">#{{ $task->id }}</td>
                            <td class="p-3 font-bold text-gray-800">{{ $task->receiver->nama ?? '—' }}</td>
                            <td class="p-3 truncate max-w-xs text-gray-500">{{ $task->deskripsi }}</td>
                            <td class="p-3">
                                <div class="w-full bg-gray-200 rounded-full h-2 mb-1 overflow-hidden">
                                    <div class="h-2 rounded-full transition-all duration-300" style="width: {{ $task->progress_percent ?? 0 }}%; background-color: #1ab394;"></div>
                                </div>
                                <div class="text-[10px] font-bold text-gray-600 font-mono text-right">{{ $task->progress_percent ?? 0 }}% Selesai</div>
                            </td>
                            <td class="p-3 text-center font-mono font-bold">
                                @if(($task->response_time_logs ?? null) !== null)
                                    <span class="bg-blue-50 text-blue-700 px-2 py-1 rounded border border-blue-200"><i class="fa fa-clock-o"></i> {{ $task->response_time_logs }} Menit</span>
                                @else
                                    <span class="text-yellow-600 italic bg-yellow-50 px-2 py-1 rounded border border-yellow-200 animate-pulse">Belum Merespon</span>
                                @endif
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    @endif
</div>

{{-- ── ELEMENT OVERLAY DIALOG MODALS LOG KRONOLOGI TIMELINE ── --}}
<div id="histori-modal" class="fixed inset-0 bg-black/60 z-[90] flex items-center justify-center hidden backdrop-blur-sm p-4 overflow-y-auto">
    <div class="bg-white rounded shadow-2xl w-full max-w-lg overflow-hidden border border-gray-200 animate-fadeIn max-h-[90vh] flex flex-col">
        <div class="bg-[#1ab394] px-4 py-3 text-white flex justify-between items-center flex-shrink-0">
            <h4 class="font-bold text-xs uppercase m-0 tracking-wide flex items-center gap-2"><i class="fa fa-clock-o"></i> Histori &amp; Ringkasan Spesifikasi Perangkat</h4>
            <button onclick="closeHistoriModal()" class="text-white text-xl font-light bg-transparent border-0 cursor-pointer outline-none transition">&times;</button>
        </div>
        <div class="p-6 space-y-6 bg-[#f8f8f9] overflow-y-auto flex-1">
            <div>
                <h5 class="text-[11px] font-bold text-[#1ab394] uppercase tracking-wider mb-2 border-b border-gray-200 pb-1.5"><i class="fa fa-cube mr-1"></i> Ringkasan Spesifikasi</h5>
                <div id="histori-spek-content" class="bg-white border border-gray-200 rounded p-4 text-xs text-gray-600 space-y-1.5 shadow-sm"></div>
            </div>
            <div>
                <h5 class="text-[11px] font-bold text-[#1ab394] uppercase tracking-wider mb-2 border-b border-gray-200 pb-1.5"><i class="fa fa-list-ol mr-1"></i> Log Perjalanan Tugas (Audit Trail)</h5>
                <div class="max-h-[250px] overflow-y-auto pr-1">
                    <ul id="histori-timeline" class="relative border-l-[3px] border-gray-200 list-none p-0 pl-5 my-2 space-y-6 text-xs text-[#676a6c] ml-2"></ul>
                </div>
            </div>
        </div>
        <div class="flex justify-end bg-white px-5 py-3 border-t border-gray-100 flex-shrink-0">
            <button type="button" onclick="closeHistoriModal()" class="px-5 py-2 text-xs text-gray-600 bg-white border border-gray-300 rounded cursor-pointer font-bold shadow-sm hover:bg-gray-50 transition">Tutup Log</button>
        </div>
    </div>
</div>

{{-- ═══════════════════════════════════════════════════════════
     🖼️ MODAL PRATINJAU ZOOMS UTUH TERPADU PUTIH BERSIH MURNI (1:1 IMAGE_C52C50)
     ═══════════════════════════════════════════════════════════ --}}
<div id="qr-zoom-modal" class="fixed inset-0 bg-black/60 z-[110] flex items-center justify-center hidden backdrop-blur-sm animate-fadeIn p-4" onclick="hidePhotoZoom()">
    <div class="bg-white rounded-xl shadow-2xl w-full max-w-sm p-5 text-center flex flex-col items-center gap-4 border border-gray-100" onclick="event.stopPropagation()">
        <div id="zoom-title-teks" class="text-gray-700 font-bold text-xs uppercase tracking-wider border-b border-gray-100 pb-3 w-full">PRATINJAU MEDIA DOKUMEN</div>
        
        {{-- Frame Media Box Kotak Sempurna --}}
        <div class="w-full aspect-square bg-gray-50 border border-gray-100 rounded-lg overflow-hidden flex items-center justify-center p-1 shadow-inner">
            <img id="qr-zoom-img" class="max-w-full max-h-full object-contain select-none transition duration-200">
        </div>
        
        {{-- Lencana Status File di Bawah Gambar --}}
        <div id="qr-zoom-text" class="w-full bg-gray-50 border border-gray-100 text-gray-600 font-mono text-[10px] font-bold py-2 px-3 rounded-lg truncate tracking-tight shadow-sm"></div>
        
        {{-- Tombol Penutup Plat Abu Kustom --}}
        <button type="button" onclick="hidePhotoZoom()" class="w-full bg-gray-100 hover:bg-gray-200 text-gray-700 font-bold py-2.5 rounded-lg text-xs transition border-0 outline-none shadow-3xs cursor-pointer">Tutup Tampilan</button>
    </div>
</div>

{{-- FORM INPUT ASSIGN MODAL --}}
<div id="assign-modal" class="fixed inset-0 bg-black/60 z-50 flex items-center justify-center hidden backdrop-blur-xs p-4">
    <div class="bg-white rounded shadow-lg w-full max-w-md overflow-hidden border border-gray-200">
        <div class="bg-[#1ab394] px-4 py-3 text-white flex justify-between items-center">
            <h4 class="font-bold text-xs uppercase m-0" id="modal-title-supervisor"><i class="fa fa-paper-plane mr-2"></i>Buat Penugasan Logistik</h4>
            <button onclick="closeAssignModal()" class="text-white text-sm font-bold bg-transparent border-0 cursor-pointer">&times;</button>
        </div>
        <form id="supervisor-task-form" action="/aset/store" method="POST" class="p-5 space-y-4 m-0 bg-white">
            @csrf
            <div id="method-field-placeholder"></div>
            <div>
                <label class="font-bold text-gray-700 text-xs uppercase block mb-1">Instruksi Kerja Utama</label>
                <textarea name="deskripsi" id="task-deskripsi" placeholder="Masukkan instruksi penugasan kerja..." required class="w-full min-h-[70px] border border-gray-300 rounded px-3 py-2 text-xs focus:outline-none font-medium" rows="2"></textarea>
            </div>
            <div>
                <label class="font-bold text-gray-700 text-xs uppercase block mb-1">Pilih Anggota Tim Lapangan</label>
                <select name="assigned_to" id="task-assigned-to" required class="w-full bg-white border border-gray-300 rounded px-3 py-2 text-xs focus:outline-none cursor-pointer font-semibold">
                    @foreach($timUsers as $user) <option value="{{ $user->id }}">{{ $user->nama }}</option> @endforeach
                </select>
            </div>
            <div>
                <label class="font-bold text-gray-700 text-xs uppercase block mb-1">Checkpoint Kerja Wajib</label>
                <div id="wrapper-input-checkpoints"></div>
            </div>
            <div class="flex justify-end space-x-2 pt-3 border-t border-gray-100">
                <button type="button" onclick="closeAssignModal()" class="px-3 py-1.5 text-xs text-gray-600 bg-white border border-gray-300 rounded cursor-pointer font-semibold">Batal</button>
                <button type="button" onclick="triggerKonfirmWA()" class="px-4 py-1.5 text-xs text-white bg-[#1ab394] rounded hover:bg-[#18a689] font-bold shadow-xs cursor-pointer border-0"><i class="fa fa-paper-plane mr-1"></i> Simpan &amp; Kirim WA</button>
            </div>
        </form>
    </div>
</div>

{{-- ═══════════════════════════════════════════════════════════
     MODAL CUSTOM DELETE (MENGGANTI ALERT NATIVE DI IMAGE_64B018)
     ═══════════════════════════════════════════════════════════ --}}
<div id="modal-hapus" class="fixed inset-0 bg-black/60 z-[100] flex items-center justify-center hidden backdrop-blur-sm p-4">
    <div class="bg-white rounded-lg shadow-2xl w-full max-w-sm overflow-hidden border border-red-200 animate-fadeIn">
        <div class="bg-red-600 px-4 py-3 text-white flex justify-between items-center">
            <h4 class="font-bold text-xs uppercase m-0 flex items-center gap-1.5"><i class="fa fa-exclamation-triangle"></i> Konfirmasi Hapus Penugasan</h4>
            <button type="button" onclick="closeModalHapus()" class="bg-transparent border-0 text-white text-sm cursor-pointer outline-none">&times;</button>
        </div>
        <div class="p-6 text-xs text-gray-600 bg-white text-center">
            <i class="fa fa-trash-o text-4xl text-red-500 mb-2 block animate-pulse"></i>
            <div class="bg-red-50 border border-red-100 rounded p-3 mb-4 text-red-700 text-left leading-relaxed">
                <strong>TINDAKAN DESTRUKTIF:</strong> Menghapus request penugasan ini akan ikut melenyapkan seluruh data spesifikasi perangkat, checkpoints hasil kerja tim, dokumentasi foto, dan berkas log audit trail yang melekat secara permanen!
            </div>
            <p class="text-gray-500 mb-0 font-medium">Status master unit terkait akan otomatis dikembalikan ke posisi semula.</p>
        </div>
        <form id="form-hapus-target" method="POST" class="m-0 inline">@csrf @method('DELETE')
            <div class="flex justify-end gap-2 px-5 py-3 bg-gray-50 border-t border-gray-200">
                <button type="button" onclick="closeModalHapus()" class="px-4 py-1.5 text-xs text-gray-600 bg-white border border-gray-300 rounded cursor-pointer font-semibold shadow-sm hover:bg-gray-100 transition">Batal</button>
                <button type="submit" class="px-4 py-1.5 text-xs text-white bg-red-600 rounded hover:bg-red-700 font-bold border-0 cursor-pointer shadow-sm transition"><i class="fa fa-trash mr-1"></i> Ya, Hapus Mutlak</button>
            </div>
        </form>
    </div>
</div>

{{-- MODAL KONFIRMASI WHATSAPP --}}
<div id="modal-konfirm-wa" class="fixed inset-0 bg-black/60 z-[80] flex items-center justify-center hidden backdrop-blur-xs p-4">
    <div class="bg-white rounded-lg shadow-2xl w-full max-w-sm overflow-hidden border border-gray-200 animate-fadeIn">
        <div class="bg-indigo-500 px-4 py-3 text-white flex items-center gap-2 flex-shrink-0"><i class="fa fa-whatsapp"></i><h4 class="font-bold text-xs uppercase m-0">Konfirmasi Tugas</h4></div>
        <div class="p-5 text-xs text-gray-600 leading-relaxed bg-white"><p class="m-0">Apakah Anda setuju menerbitkan tugas ini dan mengirim notifikasi WhatsApp ke Tim Lapangan?</p></div>
        <div class="flex justify-end gap-2 px-5 py-4 bg-white border-t border-gray-100">
            <button type="button" onclick="closeModalKonfirmWA()" class="px-3 py-1.5 text-xs text-gray-600 bg-white border border-gray-300 rounded cursor-pointer font-semibold hover:bg-gray-100 transition shadow-sm">Batal</button>
            <button type="button" onclick="submitSupervisorForm()" class="px-4 py-1.5 text-xs text-white bg-[#1ab394] rounded hover:bg-[#18a689] font-bold border-0 cursor-pointer transition shadow-sm">Ya, Kirim</button>
        </div>
    </div>
</div>

{{-- DATA DATA JS BINDING UTAMA --}}
<script>
    var fotoDataPerTask = {!! json_encode($fotoDataPerTask ?? []) !!};
    var saranCheckpointsMaster = {!! json_encode($saranCheckpoints ?? []) !!}; 
    var checkpointTags = [];
</script>

<script>
    let isKpiPageView = false;
    
    function togglePageSwitch() {
        const frontPage = document.getElementById('front-page-workflow');
        const backPage = document.getElementById('back-page-kpi');
        const btnText = document.getElementById('text-switch');
        const btnIcon = document.getElementById('icon-switch');

        if (!backPage) return; 

        if (!isKpiPageView) {
            frontPage.classList.add('hidden');
            backPage.classList.remove('hidden');
            btnText.innerText = "Kembali ke Alur Utama";
            btnIcon.className = "fa fa-arrow-left";
            document.getElementById('btn-switch-page').classList.replace('bg-blue-600', 'bg-gray-700');
            isKpiPageView = true;
        } else {
            backPage.classList.add('hidden');
            frontPage.classList.remove('hidden');
            btnText.innerText = "Lihat Log Kinerja KPI Super";
            btnIcon.className = "fa fa-dashboard";
            document.getElementById('btn-switch-page').classList.replace('bg-gray-700', 'bg-blue-600');
            isKpiPageView = false;
        }
    }

    function renderCheckpointTags() {
        var wrapper = document.getElementById('wrapper-input-checkpoints');
        if (!wrapper) return;
        wrapper.innerHTML = `
            <div class="relative mb-2">
                <div class="flex items-center gap-1.5">
                    <div class="relative flex-1">
                        <input type="text" id="cp-search-input" placeholder="Ketik lalu Enter..." autocomplete="off" onkeydown="handleCpKeydown(event)" oninput="showCpSuggestions(this.value)" class="w-full border border-gray-300 rounded px-3 py-1.5 text-xs focus:outline-none focus:border-blue-400 font-medium">
                        <div id="cp-suggestions" class="absolute left-0 right-0 top-full mt-1 bg-white border border-gray-200 rounded shadow-lg z-[100] hidden max-h-36 overflow-y-auto"></div>
                    </div>
                    <button type="button" onclick="addCpFromInput()" class="flex-shrink-0 bg-blue-600 hover:bg-blue-700 text-white px-3 py-1.5 text-xs rounded border-0 cursor-pointer transition whitespace-nowrap font-bold"><i class="fa fa-plus mr-1"></i>Tambah</button>
                </div>
            </div>
            <div id="cp-tags-container" class="flex flex-wrap gap-1.5 min-h-[38px] p-2 bg-gray-50 border border-gray-200 rounded"></div>`;
        
        var container = document.getElementById('cp-tags-container');
        if (checkpointTags.length === 0) {
            container.innerHTML = '<span class="text-[10px] text-gray-300 italic self-center m-auto font-normal">Belum ada checkpoint — ketik dan tekan Enter</span>';
        } else {
            container.innerHTML = '';
            checkpointTags.forEach(function(tag, idx) {
                var pill = document.createElement('span');
                pill.className = 'inline-flex items-center gap-1.5 bg-blue-100 text-blue-800 text-[11px] px-2.5 py-1 rounded-full border border-blue-200 font-medium animate-fadeIn';
                pill.innerHTML = `<i class="fa fa-check-circle text-blue-400 text-[10px]"></i><span>${escapeHtml(tag)}</span><input type="hidden" name="checkpoints[]" value="${escapeHtml(tag)}"><button type="button" onclick="removeCpTag(${idx})" class="text-blue-300 hover:text-red-500 bg-transparent border-0 cursor-pointer p-0 leading-none text-base font-bold ml-0.5 transition">&times;</button>`;
                container.appendChild(pill);
            });
        }
    }

    function escapeHtml(str) { return str.replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;').replace(/'/g,'&#39;'); }
    
    function addCpFromInput() {
        var input = document.getElementById('cp-search-input');
        if (!input) return;
        var val = input.value.trim();
        if (!val) return;
        if (!checkpointTags.includes(val)) { checkpointTags.push(val); renderCheckpointTags(); }
        input.value = ''; hideCpSuggestions();
        setTimeout(function() { var inp = document.getElementById('cp-search-input'); if (inp) inp.focus(); }, 50);
    }
    
    function handleCpKeydown(e) { if (e.key === 'Enter') { e.preventDefault(); addCpFromInput(); } }
    function removeCpTag(idx) { checkpointTags.splice(idx, 1); renderCheckpointTags(); }
    
    function showCpSuggestions(query) {
        var box = document.getElementById('cp-suggestions');
        if (!box || !query || query.length < 1) { hideCpSuggestions(); return; }
        var filtered = saranCheckpointsMaster.filter(function(s) { return s.toLowerCase().includes(query.toLowerCase()) && !checkpointTags.includes(s); });
        if (filtered.length === 0) { hideCpSuggestions(); return; }
        box.innerHTML = filtered.slice(0, 8).map(function(s) {
            return `<div onclick="selectCpSuggestion('${escapeHtml(s).replace(/'/g, "\\'")}')" class="px-3 py-2 text-xs text-gray-700 hover:bg-blue-50 cursor-pointer border-b border-gray-50 last:border-0 flex items-center gap-2 font-medium"><i class="fa fa-plus text-blue-400 text-[10px]"></i>${escapeHtml(s)}</div>`;
        }).join('');
        box.classList.remove('hidden');
    }
    
    function selectCpSuggestion(val) { if (!checkpointTags.includes(val)) { checkpointTags.push(val); renderCheckpointTags(); } var input = document.getElementById('cp-search-input'); if (input) { input.value = ''; input.focus(); } hideCpSuggestions(); }
    function hideCpSuggestions() { var box = document.getElementById('cp-suggestions'); if (box) box.classList.add('hidden'); }
    document.addEventListener('click', function(e) { if (!e.target.closest('#cp-search-input') && !e.target.closest('#cp-suggestions')) { hideCpSuggestions(); } });

    // ── ENGINE CORE LIVE AJAX MONITORING HISTORI MODAL ──
    function openHistoriModal(taskId) {
        var spekBox = document.getElementById('histori-spek-content');
        var timelineBox = document.getElementById('histori-timeline');
        spekBox.innerHTML = '<div class="text-center py-2 text-gray-400 italic"><i class="fa fa-spinner fa-spin mr-1"></i> Memuat detil log...</div>';
        timelineBox.innerHTML = '<div class="text-center py-2 text-gray-400 italic"><i class="fa fa-spinner fa-spin mr-1"></i> Menarik kronologi...</div>';
        document.body.style.overflow = 'hidden';
        document.getElementById('histori-modal').classList.remove('hidden');
        
        fetch('/api/task-history/' + taskId)
            .then(fn => fn.json())
            .then(data => {
                if (data.aset) {
                    spekBox.innerHTML = `<div class="grid grid-cols-2 gap-2 font-medium text-[11px]"><div><span class="text-gray-400">Kategori Alat:</span> ${data.aset.jenis_alat || '—'}</div><div><span class="text-gray-400">No SAP:</span> ${data.aset.no_sap || '—'}</div><div><span class="text-gray-400">No Aset:</span> ${data.aset.no_aset || '—'}</div><div><span class="text-gray-400">Kode RFID/QR:</span> <span class="font-mono text-[10px] bg-white border border-gray-200 px-1 rounded">${data.aset.rfid_code || '—'}</span></div></div>`;
                } else { 
                    spekBox.innerHTML = '<div class="text-gray-400 italic py-1 text-center">Barang belum di-input oleh petugas harian.</div>'; 
                }
                if (data.logs && data.logs.length > 0) {
                    timelineBox.innerHTML = data.logs.map(log => {
                        let activityText = log.status_activity;
                        if (activityText === 'TUGAS REVISI (DITOLAK)') activityText = 'REVISI';
                        return `<li class="relative mb-5"><span class="absolute -left-[27px] top-1 bg-[#1ab394] w-2.5 h-2.5 rounded-full ring-4 ring-[#f3f3f4]"></span><div class="flex justify-between items-center text-[11px]"><span class="font-bold text-[#1ab394] uppercase tracking-tight mb-0.5">${activityText}</span><span class="text-gray-400 font-mono text-[10px]">${log.formatted_time}</span></div><p class="m-0 text-gray-500 mt-1.5 text-xs font-medium leading-snug">Oleh: ${log.actor_name} ${log.notes ? ' — "' + log.notes + '"' : ''}</p></li>`;
                    }).join('');
                } else { 
                    timelineBox.innerHTML = '<div class="text-gray-400 italic text-center py-2">Belum ada rekaman log perjalanan tugas.</div>'; 
                }
            })
            .catch(() => { 
                spekBox.innerHTML = '<span class="text-red-500">Gagal memuat spesifikasi logistik</span>'; 
                timelineBox.innerHTML = '<span class="text-red-500">Gagal memuat log audit</span>'; 
            });
    }
    
    function closeHistoriModal() { document.getElementById('histori-modal').classList.add('hidden'); document.body.style.overflow = ''; }

    // ── 🖼️ FUNGSI UNIFIED ZOOM MEDIA MULTI-FOTO PLAT PUTIH BERSIH (1:1 CORRESPONDENCE WITH IMAGE_C52C50) ──
    function showPhotoZoom(target, titleText) {
        const zoomImg = document.getElementById('qr-zoom-img');
        const titleTeks = document.getElementById('zoom-title-teks');
        const zoomText = document.getElementById('qr-zoom-text');
        const zoomModal = document.getElementById('qr-zoom-modal');
        
        if (!zoomImg || !zoomModal) return;

        titleTeks.innerText = titleText.toUpperCase();
        zoomModal.classList.remove('hidden');
        document.body.style.overflow = 'hidden';

        let oldThumbs = document.getElementById('modal-thumb-container');
        if (oldThumbs) oldThumbs.remove();

        let images = [];
        
        if (typeof target === 'string') {
            images = [target];
        } else if (target && target.getAttribute('data-photos')) {
            images = JSON.parse(target.getAttribute('data-photos'));
        }

        if (images.length > 0) {
            zoomImg.src = images[0];
            zoomText.innerText = images.length > 1 ? `File 1 dari ${images.length}` : titleText;

            if (images.length > 1) {
                const thumbContainer = document.createElement('div');
                thumbContainer.id = 'modal-thumb-container';
                thumbContainer.className = 'flex justify-center gap-1.5 mt-1 w-full overflow-x-auto py-1';
                
                images.forEach((imgUrl, index) => {
                    const thumb = document.createElement('img');
                    thumb.src = imgUrl;
                    thumb.className = `w-8 h-8 object-cover rounded border cursor-pointer transition ${index === 0 ? 'border-[#1ab394] ring-1 ring-[#1ab394]' : 'border-gray-200 opacity-50 hover:opacity-100'}`;
                    
                    thumb.onclick = (e) => {
                        e.stopPropagation();
                        zoomImg.src = imgUrl;
                        zoomText.innerText = `File ${index + 1} dari ${images.length}`;
                        
                        Array.from(thumbContainer.children).forEach((t, i) => {
                            t.className = (i === index) 
                                ? 'w-8 h-8 object-cover rounded border cursor-pointer transition border-[#1ab394] ring-1 ring-[#1ab394]' 
                                : 'w-8 h-8 object-cover rounded border cursor-pointer transition border-gray-200 opacity-50 hover:opacity-100';
                        });
                    };
                    thumbContainer.appendChild(thumb);
                });
                zoomText.parentNode.insertBefore(thumbContainer, zoomText);
            }
        }
    }

    function hidePhotoZoom() {
        const zoomModal = document.getElementById('qr-zoom-modal');
        if (zoomModal) {
            zoomModal.classList.add('hidden');
            document.body.style.overflow = '';
            document.getElementById('qr-zoom-img').src = '';
            
            let oldThumbs = document.getElementById('modal-thumb-container');
            if (oldThumbs) oldThumbs.remove();
        }
    }
    
    function triggerKonfirmWA() {
        if (!document.getElementById('task-deskripsi').value.trim()) { alert('Kolom Instruksi wajib diisi.'); return; }
        if (checkpointTags.length === 0) { alert('Tambahkan minimal 1 checkpoint kerja.'); return; }
        document.getElementById('assign-modal').classList.add('hidden');
        document.getElementById('modal-konfirm-wa').classList.remove('hidden');
    }
    
    function closeModalKonfirmWA() { document.getElementById('modal-konfirm-wa').classList.add('hidden'); document.getElementById('assign-modal').classList.remove('hidden'); }
    function submitSupervisorForm() { document.getElementById('modal-konfirm-wa').classList.add('hidden'); document.getElementById('assign-modal').classList.add('hidden'); document.body.style.overflow = ''; document.getElementById('supervisor-task-form').submit(); }
    
    function openAssignModal() { 
        document.getElementById('supervisor-task-form').action = "/aset/store"; 
        document.getElementById('method-field-placeholder').innerHTML = ''; 
        document.getElementById('modal-title-supervisor').innerHTML = '<i class="fa fa-paper-plane mr-2"></i>Buat Penugasan Logistik'; 
        document.getElementById('task-deskripsi').value = ''; 
        document.getElementById('task-assigned-to').selectedIndex = 0; 
        checkpointTags = []; 
        renderCheckpointTags(); 
        document.body.style.overflow = 'hidden'; 
        document.getElementById('assign-modal').classList.remove('hidden'); 
        setTimeout(() => { document.getElementById('task-deskripsi').focus(); }, 100); 
    }
    
    function openEditModal(taskId, deskripsi, assignedTo) {
        document.getElementById('supervisor-task-form').action = '/aset/update/' + taskId;
        document.getElementById('method-field-placeholder').innerHTML = '<input type="hidden" name="_method" value="PUT">';
        document.getElementById('modal-title-supervisor').innerHTML = '<i class="fa fa-pencil mr-2"></i>Edit Instruksi &amp; Checkpoint';
        document.getElementById('task-deskripsi').value = deskripsi;
        document.getElementById('task-assigned-to').value = assignedTo;
        checkpointTags = []; renderCheckpointTags(); document.body.style.overflow = 'hidden'; document.getElementById('assign-modal').classList.remove('hidden');
        var container = document.getElementById('cp-tags-container'); if (container) container.innerHTML = '<span>Memuat...</span>';
        fetch('/api/get-checkpoints/' + taskId).then(r => r.json()).then(data => { checkpointTags = data.map(cp => cp.nama_poin); renderCheckpointTags(); }).catch(() => renderCheckpointTags());
    }
    
    function closeAssignModal() { document.getElementById('assign-modal').classList.add('hidden'); checkpointTags = []; document.body.style.overflow = ''; }
    
    function confirmHapus(taskId) { 
        document.getElementById('form-hapus-target').action = '/aset/delete/' + taskId; 
        document.body.style.overflow = 'hidden'; 
        document.getElementById('modal-hapus').classList.remove('hidden'); 
    }
    function closeModalHapus() { document.getElementById('modal-hapus').classList.add('hidden'); document.body.style.overflow = ''; }

    ['modal-hapus','modal-konfirm-wa','assign-modal','histori-modal','qr-zoom-modal'].forEach(id => {
        var el = document.getElementById(id); if (el) { el.addEventListener('click', function(e) { if (e.target === this) { this.classList.add('hidden'); document.body.style.overflow = ''; } }); }
    });
</script>

@endsection