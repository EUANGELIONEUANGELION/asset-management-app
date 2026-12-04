@extends('layouts.app')

@section('title', 'Dashboard')

@push('styles')
<style>
    /* Kunci layar 100vh pas 1 layar TV / Monitor tanpa scrollbar */
    html, body {
        height: 100vh !important;
        max-height: 100vh !important;
        margin: 0 !important;
        padding: 0 !important;
        background-color: #f3f3f4;
        overflow: hidden !important;
    }

    .slide-panel {
        display: none !important;
        width: 100%;
        height: 100%;
    }
    .slide-panel.active {
        display: flex !important;
        flex-direction: column;
        height: 100%;
        width: 100%;
    }
    .slide-tab-btn.active {
        background-color: #1ab394;
        color: #ffffff;
    }
    .slide-tab-btn:not(.active) {
        color: #676a6c;
        background-color: transparent;
    }
    .flotTip {
        background: rgba(30, 30, 30, 0.9) !important;
        color: #fff !important;
        border: none !important;
        border-radius: 4px !important;
        font-size: 10px !important;
        padding: 4px 8px !important;
        font-family: inherit !important;
        z-index: 100;
    }
    .point-badge {
        position: absolute;
        font-weight: 700;
        font-family: monospace;
        font-size: 8px;
        padding: 1px 4px;
        border-radius: 3px;
        transform: translate(-50%, -120%);
        pointer-events: none;
        white-space: nowrap;
        box-shadow: 0 1px 2px rgba(0,0,0,0.15);
        z-index: 10;
    }
    .badge-divisi {
        background: #1ab394;
        color: #ffffff;
    }
    .badge-kategori {
        background: #23c6c8;
        color: #ffffff;
    }
    .badge-live {
        transition: none !important;
    }
</style>
@endpush

@section('content')
<div class="w-full h-screen max-h-screen overflow-hidden flex flex-col bg-gray-50 m-0 p-0 select-none">

    {{-- ── PAGE HEADER (RINGKAS) ── --}}
    <div class="bg-white border-b border-[#e7eaec] px-4 sm:px-6 py-2 flex justify-between items-center shrink-0">
        <div>
            <h2 class="text-base sm:text-lg font-light text-gray-700 m-0 leading-tight">Dashboard</h2>
            <div class="text-[10px] text-gray-400">Monitoring inventaris logistik &amp; distribusi perangkat</div>
        </div>
        <div class="flex items-center gap-3">
            <div class="text-xs text-gray-400 font-mono hidden md:block" id="live-clock"></div>
            <div class="text-xs font-semibold text-gray-500 bg-gray-100 border border-gray-200 px-2.5 py-1 rounded shadow-3xs flex items-center gap-1.5">
                <i class="fa fa-shield text-blue-500"></i> Mode:
                <span class="uppercase text-blue-600 font-bold">
                    {{ strtolower(Auth::user()->role) === 'tim' ? 'staff' : Auth::user()->role }}
                </span>
            </div>
        </div>
    </div>

    {{-- ── CONTENT WRAPPER (FIT-TO-SCREEN) ── --}}
    <div class="p-2 sm:px-4 sm:py-2 flex-1 flex flex-col min-h-0 space-y-2">

        {{-- ── ROW 1: KPI CARDS (4 UTAMA + SUB-BREAKDOWN AKURAT) ── --}}
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-2 shrink-0">

            {{-- 1. Total Unit Aset --}}
            @php $regPct = $totalAset > 0 ? round(($asetRegistrasi ?? 0) / $totalAset * 100) : 0; @endphp
            <div class="bg-white border border-[#e7eaec] rounded p-2 shadow-3xs relative overflow-hidden">
                <div class="absolute inset-y-0 left-0 w-1 bg-blue-500 rounded-l"></div>
                <div class="pl-2">
                    <div class="flex items-center justify-between">
                        <span class="text-[8px] font-bold uppercase tracking-wider text-gray-400">Total Aset Operasional</span>
                        @if(($asetRegistrasi ?? 0) > 0)
                            <span class="text-[8px] font-mono font-bold text-indigo-600 bg-indigo-50 border border-indigo-200 px-1 rounded">
                                +{{ number_format($asetRegistrasi) }} Registrasi
                            </span>
                        @endif
                    </div>
                    <div class="flex items-end justify-between mt-0.5">
                        <h3 class="text-base sm:text-lg font-bold font-mono text-gray-800 m-0 leading-none">{{ number_format($totalAset) }}</h3>
                        <div class="w-6 h-6 rounded-full bg-blue-50 border border-blue-100 flex items-center justify-center text-blue-500 text-xs">
                            <i class="fa fa-cubes"></i>
                        </div>
                    </div>
                    <div class="mt-1">
                        <div class="h-1 bg-gray-100 rounded-full overflow-hidden">
                            <div class="h-1 bg-blue-400 rounded-full" style="width:100%"></div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- 2. Ready Storage & Pool Peminjaman --}}
            @php
                $totalSiapPakai = ($asetReady ?? 0) + ($asetReadyLending ?? 0);
                $readyPct       = $totalAset > 0 ? round($totalSiapPakai / $totalAset * 100) : 0;
            @endphp
            <div class="bg-white border border-[#e7eaec] rounded p-2 shadow-3xs relative overflow-hidden">
                <div class="absolute inset-y-0 left-0 w-1 bg-green-500 rounded-l"></div>
                <div class="pl-2">
                    <div class="flex items-center justify-between">
                        <span class="text-[8px] font-bold uppercase tracking-wider text-gray-400">Ready Storage &amp; Pool</span>
                        <span class="text-[8px] font-mono text-emerald-700 font-semibold">
                            TS: {{ number_format($asetReady) }} | Pool: {{ number_format($asetReadyLending ?? 0) }}
                        </span>
                    </div>
                    <div class="flex items-end justify-between mt-0.5">
                        <h3 class="text-base sm:text-lg font-bold font-mono text-green-600 m-0 leading-none">{{ number_format($totalSiapPakai) }}</h3>
                        <div class="w-6 h-6 rounded-full bg-green-50 border border-green-100 flex items-center justify-center text-green-500 text-xs">
                            <i class="fa fa-archive"></i>
                        </div>
                    </div>
                    <div class="mt-1">
                        <div class="h-1 bg-gray-100 rounded-full overflow-hidden">
                            <div class="h-1 bg-green-400 rounded-full" style="width:{{ $readyPct }}%"></div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- 3. Ada di User (Terdistribusi + Dipinjamkan) --}}
            @php
                $totalUser   = ($asetTersebar ?? 0) + ($asetDipinjam ?? 0);
                $tersebarPct = $totalAset > 0 ? round($totalUser / $totalAset * 100) : 0;
            @endphp
            <div class="bg-white border border-[#e7eaec] rounded p-2 shadow-3xs relative overflow-hidden">
                <div class="absolute inset-y-0 left-0 w-1 bg-teal-500 rounded-l"></div>
                <div class="pl-2">
                    <div class="flex items-center justify-between">
                        <span class="text-[8px] font-bold uppercase tracking-wider text-gray-400">Ada di User</span>
                        <span class="text-[8px] font-mono text-teal-700 font-semibold">
                            Divisi: {{ number_format($asetTersebar) }} | Pinjam: {{ number_format($asetDipinjam) }}
                        </span>
                    </div>
                    <div class="flex items-end justify-between mt-0.5">
                        <h3 class="text-base sm:text-lg font-bold font-mono text-teal-600 m-0 leading-none">{{ number_format($totalUser) }}</h3>
                        <div class="w-6 h-6 rounded-full bg-teal-50 border border-teal-100 flex items-center justify-center text-teal-500 text-xs">
                            <i class="fa fa-desktop"></i>
                        </div>
                    </div>
                    <div class="mt-1">
                        <div class="h-1 bg-gray-100 rounded-full overflow-hidden">
                            <div class="h-1 bg-teal-400 rounded-full" style="width:{{ $tersebarPct }}%"></div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- 4. Maintenance & Ringkasan Servis --}}
            @php
                $maintPct         = $totalAset > 0 ? round(($asetMaintenance ?? 0) / $totalAset * 100) : 0;
                $totalTiketServis = ($ringkasanServis['antrean'] ?? 0) + ($ringkasanServis['dikerjakan'] ?? 0) + ($ringkasanServis['verifikasi'] ?? 0);
            @endphp
            <div class="bg-white border border-[#e7eaec] rounded p-2 shadow-3xs relative overflow-hidden">
                <div class="absolute inset-y-0 left-0 w-1 bg-amber-400 rounded-l"></div>
                <div class="pl-2">
                    <div class="flex items-center justify-between">
                        <span class="text-[8px] font-bold uppercase tracking-wider text-gray-400">Dalam Perbaikan</span>
                        <span class="text-[8px] font-mono text-amber-700 font-semibold">
                            Antre: {{ $ringkasanServis['antrean'] ?? 0 }} | Kerja: {{ $ringkasanServis['dikerjakan'] ?? 0 }} | Verif: {{ $ringkasanServis['verifikasi'] ?? 0 }}
                        </span>
                    </div>
                    <div class="flex items-end justify-between mt-0.5">
                        <h3 class="text-base sm:text-lg font-bold font-mono text-amber-600 m-0 leading-none">{{ number_format($asetMaintenance) }}</h3>
                        <div class="w-6 h-6 rounded-full bg-amber-50 border border-amber-100 flex items-center justify-center text-amber-500 text-xs">
                            <i class="fa fa-medkit"></i>
                        </div>
                    </div>
                    <div class="mt-1">
                        <div class="h-1 bg-gray-100 rounded-full overflow-hidden">
                            <div class="h-1 bg-amber-400 rounded-full" style="width:{{ $maintPct }}%"></div>
                        </div>
                    </div>
                </div>
            </div>

        </div>

        {{-- ── ROW 2: PROGRESS TIMER, STATUS OPERASIONAL RINGKAS & TOMBOL SLIDE ── --}}
        <div class="flex flex-col bg-white border border-[#e7eaec] rounded shrink-0 shadow-3xs overflow-hidden">
            <div class="w-full bg-gray-100 h-0.5">
                <div id="slideProgressBar" class="h-0.5 bg-[#1ab394] transition-none" style="width: 0%"></div>
            </div>
            <div class="flex flex-wrap justify-between items-center px-3 py-1 gap-2">
                <div class="flex items-center gap-1.5">
                    <button type="button" onclick="manualSwitchSlide(0)" id="tab-btn-0" class="slide-tab-btn active px-2.5 py-0.5 rounded text-[11px] font-semibold flex items-center gap-1.5 cursor-pointer">
                        <i class="fa fa-line-chart"></i> 1. Telemetri Grafik &amp; Sebaran Line Charts
                    </button>
                    <button type="button" onclick="manualSwitchSlide(1)" id="tab-btn-1" class="slide-tab-btn px-2.5 py-0.5 rounded text-[11px] font-semibold flex items-center gap-1.5 cursor-pointer">
                        <i class="fa fa-tasks"></i> 2. Antrean Tugas &amp; Peminjaman
                        @if(($totalPendingApproval ?? 0) > 0)
                            <span class="px-1.5 py-0.2 text-[8px] font-mono bg-red-500 text-white rounded-full font-bold ml-0.5">{{ $totalPendingApproval }}</span>
                        @endif
                    </button>
                </div>

                {{-- Mini Telemetri Strip: Preventif & Stok QR Pool --}}
                <div class="hidden xl:flex items-center gap-2 text-[9px] font-mono">
                    <span class="px-2 py-0.5 rounded bg-emerald-50 border border-emerald-200 text-emerald-700 font-semibold">
                        <i class="fa fa-calendar-check-o mr-1"></i>Preventif Bln Ini: <b>{{ $ringkasanPreventif['bulan_ini'] ?? 0 }}</b>
                        @if(($ringkasanPreventif['menunggu_batal'] ?? 0) > 0)
                            <span class="text-pink-600 ml-1">(Batal: {{ $ringkasanPreventif['menunggu_batal'] }})</span>
                        @endif
                    </span>
                    <span class="px-2 py-0.5 rounded bg-gray-50 border border-gray-200 text-gray-600 font-semibold">
                        <i class="fa fa-qrcode mr-1 text-gray-500"></i>QR Pool:
                        <b class="text-emerald-700">{{ $ringkasanQr['kosong'] ?? 0 }}</b> Kosong /
                        <b>{{ $ringkasanQr['total'] ?? 0 }}</b> Total
                    </span>
                </div>

                <div class="flex items-center gap-2">
                    <span class="text-[9px] text-gray-400 hidden sm:flex items-center gap-1">
                        <i class="fa fa-refresh text-[#1ab394]"></i> Slide 30s
                    </span>
                    <div class="flex items-center gap-1">
                        <button type="button" onclick="manualPrevSlide()" class="w-5 h-5 flex items-center justify-center bg-gray-100 hover:bg-gray-200 text-gray-600 rounded text-xs cursor-pointer">
                            <i class="fa fa-chevron-left text-[8px]"></i>
                        </button>
                        <button type="button" onclick="manualNextSlide()" class="w-5 h-5 flex items-center justify-center bg-gray-100 hover:bg-gray-200 text-gray-600 rounded text-xs cursor-pointer">
                            <i class="fa fa-chevron-right text-[8px]"></i>
                        </button>
                    </div>
                </div>
            </div>
        </div>

        {{-- ── ROW 3: STAGE AREA (PROPORSI PERSEN VERTIKAL / 100% NO-SCROLL) ── --}}
        <div class="flex-1 min-h-0 relative w-full overflow-hidden" id="dashboardCarouselWrapper">

            {{-- ═════ SLIDE 1: GRAFIK & TELEMETRI ═════ --}}
            <div class="slide-panel active flex flex-col gap-2 h-full" id="panel-slide-0">

                {{-- Bagian Atas: Pie (4 col) & Moving Kategori (8 col) [Tinggi ~48%] --}}
                <div class="grid grid-cols-12 gap-2 h-[48%] min-h-0">

                    {{-- Proporsi Status (Pie Flot) --}}
                    <div class="col-span-4 bg-white border border-[#e7eaec] rounded shadow-xs p-2 flex flex-col min-h-0">
                        <div class="flex justify-between items-center mb-0.5 shrink-0 border-b border-gray-100 pb-1">
                            <h5 class="text-[10px] font-bold text-gray-700 uppercase tracking-wide m-0 flex items-center gap-1">
                                <i class="fa fa-pie-chart text-[#1ab394]"></i> Proporsi Status Aset
                            </h5>
                            <span class="text-[8px] text-gray-400 font-mono bg-gray-50 border border-gray-200 px-1 py-0.2 rounded">
                                {{ number_format($totalAset) }} Unit
                            </span>
                        </div>
                        <div class="flex-1 w-full relative min-h-0">
                            <div id="flot-pie-chart" class="w-full h-full absolute inset-0"></div>
                        </div>
                    </div>

                    {{-- Moving Line Chart Kategori --}}
                    <div class="col-span-8 bg-white border border-[#e7eaec] rounded shadow-xs p-2 flex flex-col min-h-0">
                        <div class="flex justify-between items-center mb-0.5 shrink-0 border-b border-gray-100 pb-1">
                            <h5 class="text-[10px] font-bold text-gray-700 uppercase tracking-wide m-0 flex items-center gap-1">
                                <i class="fa fa-line-chart text-teal-600"></i> Sebaran Kategori Perangkat
                            </h5>
                            <span id="movingCatStatus" class="text-[8px] text-gray-400 font-mono"></span>
                        </div>
                        <div class="flex-1 w-full relative min-h-0" id="flot-kategori-wrapper">
                            <div id="flot-line-kategori" class="w-full h-full absolute inset-0"></div>
                        </div>
                    </div>

                </div>

                {{-- Bagian Bawah: Sebaran Divisi [Tinggi ~52%] --}}
                <div class="h-[52%] min-h-0 bg-white border border-[#e7eaec] rounded shadow-xs p-2 flex flex-col">
                    <div class="flex justify-between items-center mb-0.5 shrink-0 border-b border-gray-100 pb-1">
                        <h5 class="text-[10px] font-bold text-gray-700 uppercase tracking-wide m-0 flex items-center gap-1">
                            <i class="fa fa-line-chart text-[#1ab394]"></i> Sebaran Unit per Divisi Pengguna
                        </h5>
                        <span class="text-[8px] text-gray-400 font-mono bg-gray-50 border border-gray-200 px-1 py-0.2 rounded">Top 8 Divisi Aktif</span>
                    </div>
                    <div class="flex-1 w-full relative min-h-0" id="flot-divisi-wrapper">
                        <div id="flot-line-divisi" class="w-full h-full absolute inset-0"></div>
                    </div>
                </div>

            </div>

            {{-- ═════ SLIDE 2: ANTREAN & PEMINJAMAN ═════ --}}
            <div class="slide-panel flex-col gap-2 h-full" id="panel-slide-1">
                <div class="grid grid-cols-12 gap-2 h-full min-h-0">

                    {{-- Antrean Approval Lintas Modul --}}
                    <div class="col-span-4 bg-white border border-[#e7eaec] rounded shadow-xs p-2.5 flex flex-col min-h-0">
                        <div class="flex justify-between items-center mb-1.5 shrink-0 border-b border-gray-100 pb-1">
                            <h3 class="text-[11px] font-bold text-gray-700 uppercase tracking-wide m-0 flex items-center gap-1">
                                <i class="fa fa-clock-o text-amber-500"></i> Antrean Approval
                            </h3>
                            <span class="text-[8px] font-semibold px-1.5 py-0.2 rounded-full {{ ($totalPendingApproval ?? 0) > 0 ? 'bg-amber-50 text-amber-600 border border-amber-200' : 'bg-green-50 text-green-600 border border-green-200' }}">
                                {{ $totalPendingApproval ?? 0 }} Tiket
                            </span>
                        </div>

                        <div class="flex-1 min-h-0 overflow-y-auto custom-scroll border border-gray-100 rounded">
                            <table class="w-full text-left text-xs border-collapse">
                                <thead class="bg-gray-50 sticky top-0 border-b border-gray-200 text-gray-500 uppercase font-semibold text-[8px]">
                                    <tr>
                                        <th class="p-1">Hostname</th>
                                        <th class="p-1">Pengaju</th>
                                        <th class="p-1">Modul</th>
                                        <th class="p-1 text-center">Status</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-100 bg-white text-[10px]">
                                    @forelse($antreanApproval as $it)
                                    <tr>
                                        <td class="p-1 whitespace-nowrap">
                                            <span class="font-mono font-bold text-gray-700 bg-gray-100 border border-gray-200 px-1 py-0.2 rounded text-[9px]">{{ $it['hostname'] }}</span>
                                        </td>
                                        <td class="p-1 truncate max-w-[75px]" title="{{ $it['pengaju'] }}">{{ $it['pengaju'] }}</td>
                                        <td class="p-1 font-semibold text-[9px] whitespace-nowrap" style="color: {{ $it['warna'] }}">{{ $it['modul'] }}</td>
                                        <td class="p-1 text-center whitespace-nowrap">
                                            <span class="inline-block border border-amber-200 bg-amber-50 text-amber-700 px-1 py-0.2 rounded text-[8px] font-bold uppercase">{{ $it['status'] }}</span>
                                        </td>
                                    </tr>
                                    @empty
                                    <tr><td colspan="4" class="p-4 text-center text-gray-400 bg-gray-50/50 italic text-[10px]">Tidak ada antrean approval.</td></tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>

                    {{-- Penugasan Aktif Lapangan --}}
                    <div class="col-span-4 bg-white border border-[#e7eaec] rounded shadow-xs p-2.5 flex flex-col min-h-0">
                        <div class="flex justify-between items-center mb-1.5 shrink-0 border-b border-gray-100 pb-1">
                            <h3 class="text-[11px] font-bold text-gray-700 uppercase tracking-wide m-0 flex items-center gap-1">
                                <i class="fa fa-tasks text-blue-500"></i> Penugasan Aktif
                            </h3>
                            <span class="text-[8px] font-semibold px-1.5 py-0.2 rounded-full bg-blue-50 text-blue-600 border border-blue-200">
                                {{ $totalPenugasanAktif }} Task
                            </span>
                        </div>

                        <div class="flex-1 min-h-0 overflow-y-auto custom-scroll border border-gray-100 rounded">
                            <table class="w-full text-left text-xs border-collapse">
                                <thead class="bg-gray-50 sticky top-0 border-b border-gray-200 text-gray-500 uppercase font-semibold text-[8px]">
                                    <tr>
                                        <th class="p-1">Hostname</th>
                                        <th class="p-1">Petugas</th>
                                        <th class="p-1">Jenis Tugas</th>
                                        <th class="p-1 text-center">Status</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-100 bg-white text-[10px]">
                                    @forelse($penugasanAktif as $tugas)
                                    <tr>
                                        <td class="p-1 whitespace-nowrap">
                                            <span class="font-mono font-bold text-gray-700 bg-gray-100 border border-gray-200 px-1 py-0.2 rounded text-[9px]">{{ $tugas->aset?->hostname ?: ($tugas->aset?->no_aset ?? '—') }}</span>
                                        </td>
                                        <td class="p-1 truncate max-w-[75px]">{{ $tugas->receiver?->nama ?? 'Tim' }}</td>
                                        <td class="p-1 uppercase font-semibold text-gray-600 text-[9px]">{{ str_replace('_', ' ', $tugas->jenis_tugas) }}</td>
                                        <td class="p-1 text-center whitespace-nowrap">
                                            <span class="inline-block border border-blue-200 bg-blue-50 text-blue-700 px-1 py-0.2 rounded text-[8px] font-bold uppercase">{{ str_replace('_', ' ', $tugas->status) }}</span>
                                        </td>
                                    </tr>
                                    @empty
                                    <tr><td colspan="4" class="p-4 text-center text-gray-400 bg-gray-50/50 italic text-[10px]">Tidak ada penugasan aktif.</td></tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>

                    {{-- Monitoring Peminjaman & Live Audit --}}
                    <div class="col-span-4 flex flex-col gap-2 min-h-0">

                        {{-- Sirkulasi Unit Peminjaman --}}
                        <div class="bg-white border border-[#e7eaec] rounded shadow-xs p-2 flex-1 flex flex-col min-h-0">
                            <div class="flex justify-between items-center mb-1 shrink-0 border-b border-gray-100 pb-1">
                                <h3 class="text-[10px] font-bold text-gray-700 uppercase tracking-wide m-0 flex items-center gap-1">
                                    <i class="fa fa-laptop text-[#1ab394]"></i> Sirkulasi Peminjaman
                                </h3>
                                <div class="flex items-center gap-1">
                                    @if(($ringkasanPeminjaman['expired'] ?? 0) > 0)
                                        <span class="text-[8px] font-mono font-bold text-white bg-red-500 px-1 rounded">{{ $ringkasanPeminjaman['expired'] }} Telat</span>
                                    @endif
                                    @if(($ringkasanPeminjaman['today'] ?? 0) > 0)
                                        <span class="text-[8px] font-mono font-bold text-white bg-amber-500 px-1 rounded">{{ $ringkasanPeminjaman['today'] }} Hari Ini</span>
                                    @endif
                                    <span class="text-[8px] font-mono text-teal-700 bg-teal-50 px-1 py-0.2 rounded border border-teal-200 font-bold">
                                        {{ $ringkasanPeminjaman['total'] ?? $asetDipinjam }} Unit
                                    </span>
                                </div>
                            </div>
                            <div class="flex-1 min-h-0 overflow-y-auto custom-scroll border border-gray-100 rounded">
                                <table class="w-full text-left text-xs border-collapse">
                                    <thead class="bg-gray-50 sticky top-0 border-b border-gray-200 text-gray-500 uppercase font-semibold text-[8px]">
                                        <tr>
                                            <th class="p-1">Hostname</th>
                                            <th class="p-1">Peminjam</th>
                                            <th class="p-1 text-center">Tempo</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-gray-100 bg-white text-[10px]">
                                        @forelse($daftarPeminjamanAktif as $pinjam)
                                        @php
                                            $pmj  = $pinjam->peminjaman;
                                            $unit = $pmj?->lendingUnit;
                                            $host = $unit?->hostname ?: ($pinjam->aset?->hostname ?: ($pinjam->aset?->no_aset ?? '—'));
                                        @endphp
                                        <tr>
                                            <td class="p-1 font-mono font-bold text-gray-800 truncate max-w-[80px]" title="{{ $host }}">{{ $host }}</td>
                                            <td class="p-1 truncate max-w-[70px]">{{ $pmj?->nama_penerima ?? 'User' }}</td>
                                            <td class="p-1 text-center whitespace-nowrap">
                                                @if($pinjam->status_deadline === 'expired')
                                                    <span class="text-white px-1.5 py-0.5 rounded-sm font-bold text-[8px] uppercase" style="background-color:#ed5565;">Terlambat ({{ abs($pinjam->sisa_hari) }} hr)</span>
                                                @elseif($pinjam->status_deadline === 'today')
                                                    <span class="text-white px-1.5 py-0.5 rounded-sm font-bold text-[8px] uppercase" style="background-color:#f8ac59;">Kembali Hari Ini</span>
                                                @elseif($pinjam->status_deadline === 'h_minus_1')
                                                    <span class="text-white px-1.5 py-0.5 rounded-sm font-bold text-[8px] uppercase" style="background-color:#3b82f6;">H-1 Jatuh Tempo</span>
                                                @else
                                                    <span class="text-white px-1.5 py-0.5 rounded-sm font-bold text-[8px] uppercase" style="background-color:#1ab394;">Sisa {{ $pinjam->sisa_hari ?? 0 }} hari</span>
                                                @endif
                                            </td>
                                        </tr>
                                        @empty
                                        <tr><td colspan="3" class="p-3 text-center text-gray-400 bg-gray-50/50 italic text-[10px]">Tidak ada unit dipinjam.</td></tr>
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>
                        </div>

                        {{-- Activity Log --}}
                        <div class="bg-white border border-[#e7eaec] rounded shadow-xs p-2 flex-1 flex flex-col min-h-0">
                            <div class="flex justify-between items-center mb-1 shrink-0 border-b border-gray-100 pb-1">
                                <h3 class="text-[10px] font-bold text-gray-700 uppercase tracking-wide m-0 flex items-center gap-1">
                                    <i class="fa fa-history text-[#1ab394]"></i> Activity Log
                                </h3>
                                <span class="text-[8px] font-mono text-gray-400">Live</span>
                            </div>
                            <div class="flex-1 min-h-0 overflow-y-auto custom-scroll space-y-1">
                                @forelse($recentActivities as $log)
                                <div class="p-1 bg-gray-50 border border-gray-100 rounded text-[9px]">
                                    <div class="flex justify-between items-center">
                                        <strong class="text-gray-700 truncate max-w-[110px]">{{ $log->causer_name }}</strong>
                                        <span class="text-gray-400 font-mono text-[8px]">{{ $log->created_at->format('H:i') }}</span>
                                    </div>
                                    <div class="text-gray-500 truncate leading-tight mt-0.5">
                                        @if($log->hostname !== '—')<span class="font-mono font-bold text-gray-700">{{ $log->hostname }}</span> &bull; @endif{{ $log->description }}
                                    </div>
                                </div>
                                @empty
                                <div class="text-center py-2 text-gray-400 text-[10px] italic">Belum ada aktivitas.</div>
                                @endforelse
                            </div>
                        </div>

                    </div>

                </div>
            </div>

        </div>

    </div>

</div>
@endsection

@push('scripts')
<script src="https://cdnjs.cloudflare.com/ajax/libs/flot/0.8.3/jquery.flot.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/flot/0.8.3/jquery.flot.pie.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/flot/0.8.3/jquery.flot.resize.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/flot.tooltip/0.8.5/jquery.flot.tooltip.min.js"></script>

<script>
const pieStatusData     = {!! json_encode($flotPieStatus) !!};
const lineDivisiTicks   = {!! json_encode($lineDivisiTicks) !!};
const lineDivisiData    = {!! json_encode($lineDivisiData) !!};
const allCategoriesList = {!! json_encode($allCategoriesData ?? []) !!};

let plotDivisi   = null;
let plotKategori = null;

function getAdaptiveDisplayPoints() {
    const w = window.innerWidth;
    if (w < 768) return 3;
    if (w < 1200) return 4;
    return 6;
}

let DISPLAY_POINTS = getAdaptiveDisplayPoints();
const SCROLL_SPEED   = 0.35;
const FRAME_MS       = 33;
const X_PAD          = 0.45;

const catN   = allCategoriesList.length;
const catMax = Math.max(1, ...allCategoriesList.map(c => c.total));
const BADGE_POOL = 12;

let scrollPos = 0;
let lastTs    = null;
let rafId     = null;

function catAt(i) {
    return allCategoriesList[((i % catN) + catN) % catN];
}
function shortLabel(l) {
    return l.length > 9 ? l.substring(0, 7) + '..' : l;
}

function buildCatSeries() {
    const from = Math.floor(scrollPos) - 1;
    const to   = Math.ceil(scrollPos + DISPLAY_POINTS - 1) + 1;
    const data = [];
    for (let i = from; i <= to; i++) data.push([i, catAt(i).total]);

    return [{
        label: "Unit Kategori",
        data: data,
        color: "#23c6c8",
        lines: {
            show: true,
            lineWidth: 2,
            fill: true,
            fillColor: { colors: [{ opacity: 0.15 }, { opacity: 0.45 }] }
        },
        points: { show: true, radius: 3.5, fillColor: "#23c6c8" }
    }];
}

function initPermanentKategoriBadges() {
    $('#flot-kategori-wrapper .point-badge').remove();
    for (let i = 0; i < BADGE_POOL; i++) {
        $('<div class="point-badge badge-kategori badge-live" id="cat-badge-' + i + '" style="display:none"></div>')
            .appendTo('#flot-kategori-wrapper');
    }
}

function initKategoriChartOnce() {
    if (!$('#flot-line-kategori').length || !catN) return;

    DISPLAY_POINTS = getAdaptiveDisplayPoints();
    initPermanentKategoriBadges();

    plotKategori = $.plot($("#flot-line-kategori"), buildCatSeries(), {
        xaxis: {
            min: scrollPos - X_PAD,
            max: scrollPos + DISPLAY_POINTS - 1 + X_PAD,
            ticks: function (axis) {
                const res = [];
                for (let i = Math.ceil(axis.min); i <= Math.floor(axis.max); i++) {
                    res.push([i, shortLabel(catAt(i).label)]);
                }
                return res;
            },
            font: { size: 8, family: "Open Sans, sans-serif", color: "#676a6c" }
        },
        yaxis: {
            min: 0,
            max: Math.ceil(catMax * 1.35),
            minTickSize: 1,
            tickDecimals: 0,
            font: { size: 8, color: "#888" }
        },
        grid: { hoverable: true, borderWidth: 0, tickColor: "#f0f0f0" },
        legend: { show: false },
        tooltip: true,
        tooltipOpts: {
            content: function (label, xval, yval) {
                const item = catAt(Math.round(xval));
                return `<strong>${item.label}</strong>: <b>${yval}</b> Unit (${item.pct}%)`;
            },
            defaultTheme: false,
            cssClass: "flotTip"
        }
    });

    drawKategoriFrame();
}

function drawKategoriFrame() {
    if (!plotKategori) return;

    plotKategori.setData(buildCatSeries());
    const xo = plotKategori.getAxes().xaxis.options;
    xo.min = scrollPos - X_PAD;
    xo.max = scrollPos + DISPLAY_POINTS - 1 + X_PAD;
    plotKategori.setupGrid();
    plotKategori.draw();

    updateBadgeCoordinatesOnly();

    const activeStart = (Math.floor(scrollPos) % catN) + 1;
    const activeEnd   = ((activeStart + DISPLAY_POINTS - 2) % catN) + 1;
    $('#movingCatStatus').text(`Kat #${activeStart}–#${activeEnd} dr ${catN}`);
}

function updateBadgeCoordinatesOnly() {
    if (!plotKategori) return;

    // Jika Slide 1 tidak aktif, sembunyikan semua badge kategori
    if (activeSlideIndex !== 0) {
        for (let k = 0; k < BADGE_POOL; k++) {
            const el = document.getElementById('cat-badge-' + k);
            if (el) el.style.display = 'none';
        }
        return;
    }

    const offset = plotKategori.getPlotOffset();
    const axes   = plotKategori.getAxes();
    const xmin   = axes.xaxis.min;
    const xmax   = axes.xaxis.max;
    const from   = Math.floor(scrollPos) - 1;

    for (let k = 0; k < BADGE_POOL; k++) {
        const el = document.getElementById('cat-badge-' + k);
        if (!el) continue;

        const i = from + k;
        if (i < xmin || i > xmax) {
            el.style.display = 'none';
            continue;
        }

        const item = catAt(i);
        el.textContent   = item.total + ' Unit';
        el.style.left    = (offset.left + axes.xaxis.p2c(i)) + 'px';
        el.style.top     = (offset.top  + axes.yaxis.p2c(item.total)) + 'px';
        el.style.display = 'block';
    }
}

function kategoriFrame(ts) {
    rafId = requestAnimationFrame(kategoriFrame);

    if (lastTs === null) lastTs = ts;
    const elapsed = ts - lastTs;
    if (elapsed < FRAME_MS) return;
    lastTs = ts;

    if (activeSlideIndex !== 0 || isPaused || !plotKategori) return;

    scrollPos += SCROLL_SPEED * Math.min(elapsed / 1000, 0.25);
    drawKategoriFrame();
}

function startContinuousKategoriStream() {
    if (rafId) cancelAnimationFrame(rafId);
    lastTs = null;
    rafId = requestAnimationFrame(kategoriFrame);
}

function renderDivisiLineChart() {
    if (!$('#flot-line-divisi').length) return;

    const maxDivisiVal = Math.max(1, ...lineDivisiData.map(d => d[1] || 0));

    plotDivisi = $.plot($("#flot-line-divisi"), [{
        label: "Unit Terdistribusi",
        data: lineDivisiData,
        color: "#1ab394",
        lines: {
            show: true,
            lineWidth: 2,
            fill: true,
            fillColor: { colors: [{ opacity: 0.15 }, { opacity: 0.4 }] }
        },
        points: {
            show: true,
            radius: 3.5,
            fillColor: "#1ab394"
        }
    }], {
        xaxis: {
            ticks: lineDivisiTicks,
            font: { size: 8, family: "Open Sans, sans-serif", color: "#676a6c" }
        },
        yaxis: {
            min: 0,
            max: Math.ceil(maxDivisiVal * 1.35),
            minTickSize: 1,
            tickDecimals: 0,
            font: { size: 8, color: "#888" }
        },
        grid: {
            hoverable: true,
            borderWidth: 0,
            tickColor: "#f0f0f0"
        },
        legend: { show: false },
        tooltip: true,
        tooltipOpts: {
            content: "<strong>%x</strong>: <b>%y</b> Unit",
            defaultTheme: false,
            cssClass: "flotTip"
        }
    });

    renderDivisiBadges();
}

function renderDivisiBadges() {
    $('#flot-divisi-wrapper .point-badge').remove();
    if (!plotDivisi || activeSlideIndex !== 0) return;

    const offset = plotDivisi.getPlotOffset();
    const axes   = plotDivisi.getAxes();

    lineDivisiData.forEach(function (pt) {
        const x = pt[0];
        const y = pt[1];
        if (y === null || y === undefined) return;

        const posX = offset.left + axes.xaxis.p2c(x);
        const posY = offset.top  + axes.yaxis.p2c(y);

        $('<div class="point-badge badge-divisi">' + y + ' Unit</div>').css({
            left: posX + 'px',
            top: posY + 'px'
        }).appendTo('#flot-divisi-wrapper');
    });
}

function renderPieStatusChart() {
    if (!$('#flot-pie-chart').length) return;

    const activeSlices = (pieStatusData || []).filter(s => Number(s.data) > 0);
    const seriesToPlot = activeSlices.length > 0 ? activeSlices : pieStatusData;

    $.plot($("#flot-pie-chart"), seriesToPlot, {
        series: {
            pie: {
                show: true,
                innerRadius: 0.4,
                stroke: { color: "#fff", width: 2 },
                label: { show: false }
            }
        },
        grid: { hoverable: true },
        legend: {
            show: true,
            position: "ne",
            backgroundOpacity: 0,
            labelFormatter: function(label, series) {
                const count = series && series.data && series.data[0] ? series.data[0][1] : 0;
                return `<span style="font-size:8px;color:#676a6c;margin-left:2px">${label} (<b>${count}</b>)</span>`;
            }
        },
        tooltip: true,
        tooltipOpts: {
            content: function (label, xval, yval, flotItem) {
                const pct = flotItem && flotItem.series && flotItem.series.percent ? flotItem.series.percent.toFixed(1) : '0.0';
                return `<b>${label}</b>: <b>${yval}</b> Unit (${pct}%)`;
            },
            defaultTheme: false,
            cssClass: "flotTip"
        }
    });
}

function renderSlide1Charts() {
    if (activeSlideIndex !== 0) return;

    renderPieStatusChart();
    renderDivisiLineChart();

    DISPLAY_POINTS = getAdaptiveDisplayPoints();
    if (!plotKategori) {
        initKategoriChartOnce();
    } else {
        drawKategoriFrame();
    }
}

// ── KONTROL SLIDER TV & CLEANUP SAAT PINDAH SLIDE ──
let activeSlideIndex = 0;
const totalSlides = 2;
const SLIDE_DURATION = 30000;
let isPaused = false;
let progressVal = 0;
let progressInterval = null;
let timerInterval = null;

function setSlide(index) {
    activeSlideIndex = index;

    // Bersihkan semua badge mengambang agar tidak tembus ke Slide 2
    if (index !== 0) {
        $('#flot-divisi-wrapper .point-badge').remove();
        $('#flot-kategori-wrapper .point-badge').css('display', 'none');
    }

    $('.slide-panel').removeClass('active');
    $('#panel-slide-' + index).addClass('active');

    $('.slide-tab-btn').removeClass('active');
    $('#tab-btn-' + index).addClass('active');

    if (index === 0) {
        setTimeout(renderSlide1Charts, 80);
    }
}

function manualSwitchSlide(index) {
    setSlide(index);
    restartTimer();
}

function manualNextSlide() {
    activeSlideIndex = (activeSlideIndex + 1) % totalSlides;
    setSlide(activeSlideIndex);
    restartTimer();
}

function manualPrevSlide() {
    activeSlideIndex = (activeSlideIndex - 1 + totalSlides) % totalSlides;
    setSlide(activeSlideIndex);
    restartTimer();
}

function startTimer() {
    stopTimer();
    progressVal = 0;

    progressInterval = setInterval(() => {
        if (!isPaused) {
            progressVal += (50 / SLIDE_DURATION) * 100;
            $('#slideProgressBar').css('width', Math.min(progressVal, 100) + '%');
        }
    }, 50);

    timerInterval = setInterval(() => {
        if (!isPaused) {
            progressVal = 0;
            activeSlideIndex = (activeSlideIndex + 1) % totalSlides;
            setSlide(activeSlideIndex);
        }
    }, SLIDE_DURATION);
}

function stopTimer() {
    if (timerInterval) clearInterval(timerInterval);
    if (progressInterval) clearInterval(progressInterval);
    $('#slideProgressBar').css('width', '0%');
}

function restartTimer() {
    startTimer();
}

$(document).ready(function () {
    setSlide(0);
    startTimer();
    startContinuousKategoriStream();

    const carouselWrapper = document.getElementById('dashboardCarouselWrapper');
    if (carouselWrapper) {
        carouselWrapper.addEventListener('mouseenter', () => { isPaused = true; });
        carouselWrapper.addEventListener('mouseleave', () => { isPaused = false; });
    }

    document.addEventListener('keydown', e => {
        if (e.key === 'ArrowRight') manualNextSlide();
        if (e.key === 'ArrowLeft')  manualPrevSlide();
    });

    let resizeTimer = null;
    $(window).on('resize', function () {
        clearTimeout(resizeTimer);
        resizeTimer = setTimeout(function () {
            if (activeSlideIndex === 0) {
                renderSlide1Charts();
            }
        }, 120);
    });

    function updateClock() {
        var now = new Date();
        var h = String(now.getHours()).padStart(2,'0');
        var m = String(now.getMinutes()).padStart(2,'0');
        var s = String(now.getSeconds()).padStart(2,'0');
        var days = ['Minggu','Senin','Selasa','Rabu','Kamis','Jumat','Sabtu'];
        var months = ['Jan','Feb','Mar','Apr','Mei','Jun','Jul','Agu','Sep','Okt','Nov','Des'];
        $('#live-clock').text(days[now.getDay()] + ', ' + now.getDate() + ' ' + months[now.getMonth()] + ' ' + now.getFullYear() + ' | ' + h + ':' + m + ':' + s + ' WIB');
    }
    updateClock();
    setInterval(updateClock, 1000);

    setTimeout(() => location.reload(), 300000);
});
</script>
@endpush