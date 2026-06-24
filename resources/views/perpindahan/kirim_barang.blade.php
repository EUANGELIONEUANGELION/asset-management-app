@extends('layouts.app')

@section('title', 'Perpindahan & Distribusi Barang')

@section('content')

{{-- ── WRAPPER SCROLL INDEPENDEN AMAN (FIXED SIDEBAR SAFETY) ── --}}
<div class="w-full h-screen overflow-y-auto flex flex-col bg-gray-50 m-0 p-0" id="main-view-wrapper">

    {{-- ── FLASH TOAST ALERTS KONEKSI JITU ── --}}
    @if(session('toast_success'))
        <div class="mx-6 mt-4 p-3 bg-green-500 text-white rounded shadow-md text-xs font-bold flex items-center justify-between animate-fadeIn" id="alert-sukses-lokal">
            <div class="flex items-center gap-2"><i class="fa fa-check-circle"></i> <span>{{ session('toast_success') }}</span></div>
            <button type="button" onclick="document.getElementById('alert-sukses-lokal').remove()" class="bg-transparent border-0 text-white font-bold cursor-pointer outline-none">&times;</button>
        </div>
    @endif
    @if(session('toast_warning'))
        <div class="mx-6 mt-4 p-3 bg-orange-500 text-white rounded shadow-md text-xs font-bold flex items-center justify-between animate-fadeIn" id="alert-warning-lokal">
            <div class="flex items-center gap-2"><i class="fa fa-exclamation-triangle"></i> <span>{{ session('toast_warning') }}</span></div>
            <button type="button" onclick="document.getElementById('alert-warning-lokal').remove()" class="bg-transparent border-0 text-white font-bold cursor-pointer outline-none">&times;</button>
        </div>
    @endif
    @if(session('toast_error'))
        <div class="mx-6 mt-4 p-3 bg-red-50 text-red-600 border border-red-200 rounded shadow-md text-xs font-bold flex items-center justify-between animate-fadeIn" id="alert-error-lokal">
            <div class="flex items-center gap-2"><i class="fa fa-times-circle"></i> <span>{{ session('toast_error') }}</span></div>
            <button type="button" onclick="document.getElementById('alert-error-lokal').remove()" class="bg-transparent border-0 text-red-600 font-bold cursor-pointer outline-none">&times;</button>
        </div>
    @endif

    {{-- ── PAGE HEADER ── --}}
    <div class="bg-white border-b border-[#e7eaec] px-6 py-5 flex flex-col sm:flex-row justify-between items-start sm:items-center gap-3 flex-shrink-0 shadow-3xs">
        <div>
            <h2 class="text-xl font-light text-gray-700 mb-1"><i class="fa fa-truck text-inspiniaPrimary mr-1"></i> Perpindahan Barang</h2>
            <div class="text-xs text-gray-400">Pencatatan jejak audit rantai pasok mutasi logistik divisi dan ketukan palu pengesahan dokumen BAST.</div>
        </div>
        
        <div class="flex flex-col sm:flex-row gap-2 w-full sm:w-auto">
            @if(in_array(Auth::user()->role, ['supervisor', 'admin']))
                <button type="button" onclick="bukaModalTugasDistribusi()"
                    class="bg-inspiniaPrimary text-white px-3 py-2 rounded text-xs font-semibold hover:bg-inspiniaPrimaryHover transition shadow-3xs cursor-pointer border-0 outline-none flex items-center justify-center gap-1">
                    <i class="fa fa-paper-plane"></i> Terbitkan Surat Kirim Barang
                </button>
            @endif
        </div>
    </div>

    {{-- ── SEARCH & FILTER TAMPILAN TERANG ── --}}
    <div class="px-6 pt-6 flex-shrink-0">
        <div class="bg-white border border-[#e7eaec] rounded shadow-3xs p-4">
            <form action="{{ route('distribution.index') }}" method="GET" class="m-0 grid grid-cols-1 sm:grid-cols-4 gap-3 items-end">
                <div class="sm:col-span-2">
                    <label class="block text-[10px] font-bold text-gray-500 uppercase mb-1">Pencarian Mutasi Global</label>
                    <input type="text" name="search" value="{{ request('search') }}" placeholder="Ketik kata kunci nama petugas, instruksi, dll..."
                        class="w-full border border-gray-300 rounded px-3 py-1.5 text-xs focus:outline-none focus:border-inspiniaPrimary font-medium">
                </div>
                <div>
                    <label class="block text-[10px] font-bold text-gray-500 uppercase mb-1">Saring Status Alur</label>
                    <select name="filter_status" class="w-full bg-white border border-gray-300 rounded px-2.5 py-1.5 text-xs focus:outline-none text-gray-600 font-semibold cursor-pointer">
                        <option value="">-- Semua Status --</option>
                        <option value="belum_dikonfirmasi" {{ request('filter_status') === 'belum_dikonfirmasi' ? 'selected' : '' }}>MENUNGU KURIR</option>
                        <option value="sedang_dikerjakan" {{ request('filter_status') === 'sedang_dikerjakan' ? 'selected' : '' }}>PROSES TIM / KOREKSI</option>
                        <option value="menunggu_validasi" {{ request('filter_status') === 'menunggu_validasi' ? 'selected' : '' }}>REVIEW ATASAN</option>
                        <option value="selesai_acc" {{ request('filter_status') === 'selesai_acc' ? 'selected' : '' }}>SELESAI ACC</option>
                    </select>
                </div>
                <div class="flex gap-2">
                    <button type="submit" class="flex-1 bg-inspiniaPrimary text-white px-3 py-1.5 rounded text-xs font-semibold hover:bg-inspiniaPrimaryHover border-0 cursor-pointer shadow-3xs transition">
                        <i class="fa fa-filter mr-1"></i> Saring Data
                    </button>
                    @if(request()->has('search') || request()->has('filter_status'))
                        <a href="{{ route('distribution.index') }}" class="bg-gray-100 text-gray-600 border border-gray-300 px-3 py-1.5 rounded text-xs font-semibold no-underline flex items-center justify-center hover:bg-gray-200 transition shadow-3xs">
                            <i class="fa fa-refresh"></i>
                        </a>
                    @endif
                </div>
            </form>
        </div>
    </div>

    {{-- ── DATA TABLE TERCERAHKAN STERIL (DESKTOP VIEW) ── --}}
    <div class="p-6 flex-1">
        <div class="bg-white border border-[#e7eaec] rounded shadow-xs p-6 mb-12">
            <h3 class="text-sm font-bold text-gray-700 uppercase tracking-wide mb-4 flex items-center gap-2">
                <i class="fa fa-tasks text-inspiniaPrimary"></i> Alur Pemantauan Logistik &amp; Serah Terima
            </h3>

            <div class="hidden md:block overflow-x-auto">
                <table class="w-full text-left text-xs border-collapse">
                    <thead>
                        <tr class="bg-gray-50 border-b border-gray-200 text-gray-600 font-semibold uppercase tracking-wider">
                            <th class="p-3 text-center" style="width: 90px;">QR Code</th>
                            <th class="p-3" style="width: 160px;">Info Aset</th>
                            <th class="p-3">Instruksi / Penugasan</th>
                            <th class="p-3" style="width: 130px;">Petugas Pelaksana</th>
                            <th class="p-3 text-center" style="width: 90px;">Foto Bukti Serah</th>
                            <th class="p-3 text-center" style="width: 100px;">Berkas BAST</th>
                            <th class="p-3 text-center" style="width: 110px;">Status Alur</th>
                            <th class="p-3 text-center" style="width: 160px;">Aksi Operasional</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 text-gray-600 bg-white font-medium">
                        @forelse($kirimBarang as $task)
                        @php
                            $brand     = $task->aset?->attributes->where('attribute_name', 'brand')->first()?->attribute_value ?? '';
                            $tipe      = $task->aset?->attributes->where('attribute_name', 'tipe')->first()?->attribute_value ?? 'Unit';
                            $namaBarang = trim($brand . ' ' . $tipe);
                        @endphp
                        {{-- FIX: cast (int) di kedua sisi agar perbandingan tidak gagal akibat tipe data string vs integer --}}
                        <tr class="hover:bg-gray-50/80 transition {{ ((int)$task->assigned_to === (int)Auth::id() && $task->status !== 'selesai_acc') ? 'bg-teal-50/30 border-l-4 border-teal-500' : '' }}">

                            {{-- 🖼️ QR / RFID DENGAN ZOOM PRATINJAU INTERAKTIF --}}
                            <td class="p-3 text-center align-middle">
                                @if($task->aset?->rfid_code)
                                    <div class="flex flex-col items-center justify-center gap-1 group">
                                        <div class="inline-block p-1 bg-white border border-gray-200 rounded shadow-2xs cursor-zoom-in transition hover:border-blue-400 hover:scale-105"
                                             onclick="showPhotoZoom('https://api.qrserver.com/v1/create-qr-code/?size=250x250&data={{ urlencode($task->aset->rfid_code) }}', '{{ $task->aset->rfid_code }}')">
                                            <img src="https://api.qrserver.com/v1/create-qr-code/?size=55x55&data={{ urlencode($task->aset->rfid_code) }}" 
                                                 class="w-[45px] h-[45px] block mx-auto select-none">
                                        </div>
                                        <span class="font-mono text-[9px] font-bold text-gray-500 bg-gray-50 border border-gray-200 px-1 py-0.5 rounded tracking-tighter select-all max-w-[100px] truncate">
                                            {{ $task->aset->rfid_code }}
                                        </span>
                                    </div>
                                @else
                                    <span class="text-gray-300 italic text-[10px] select-none">— Belum Ada —</span>
                                @endif
                            </td>

                            {{-- IDENTITAS DETAIL PERANGKAT --}}
                            <td class="p-3 align-middle">
                                <div class="font-bold text-gray-800 text-sm font-mono">{{ $task->aset?->no_aset ?? 'Draf' }}</div>
                                <div class="text-xs text-inspiniaPrimary font-semibold mt-0.5 leading-snug">{{ $namaBarang }}</div>
                                <div class="text-[10px] text-gray-400 font-mono block mt-1">SAP: {{ $task->aset?->no_sap ?? '—' }}</div>
                            </td>

                            {{-- DRAFT LOG HISTORY DI-KLIK POP-UP KRONOLOGIS BJIIR --}}
                            <td class="p-3 leading-relaxed max-w-xs align-middle">
                                <button type="button" onclick="bukaModalHistoriKirim({{ $task->id }})" 
                                    class="text-left bg-transparent border-0 p-0 m-0 cursor-pointer block outline-none group w-full">
                                    <span class="inline-flex items-center gap-0.5 text-[9px] font-bold uppercase px-1.5 py-0.5 rounded mb-1.5 border group-hover:scale-105 transition duration-200
                                        {{ $task->jenis_tugas === 'pembuatan_bast' ? 'bg-purple-50 text-purple-700 border-purple-200' : 'bg-blue-50 text-blue-600 border-blue-200' }}">
                                        <i class="fa {{ $task->jenis_tugas === 'pembuatan_bast' ? 'fa-file-text' : 'fa-truck' }}"></i> {{ str_replace('_', ' ', $task->jenis_tugas) }}
                                    </span>
                                    <p class="m-0 text-gray-700 font-bold group-hover:text-inspiniaPrimary transition text-[12px] leading-snug">{{ $task->deskripsi }}</p>
                                    <span class="text-[10px] text-gray-400 font-normal block mt-1 underline italic group-hover:text-inspiniaPrimary"><i class="fa fa-search-plus"></i> Audit log kronologis...</span>
                                </button>

                                @if($task->catatan_supervisor && $task->status === 'sedang_dikerjakan')
                                    <div class="text-[10px] text-red-600 font-semibold mt-1.5 bg-red-50 p-1.5 rounded border border-red-100 inline-block animate-fadeIn">
                                        <i class="fa fa-exclamation-circle"></i> KOREKSI ATASAN: "{{ $task->catatan_supervisor }}"
                                    </div>
                                @endif

                                @if($task->detail_pindah && $task->jenis_tugas === 'pembuatan_bast')
                                    <div class="mt-1.5 text-[10px] text-gray-500 bg-gray-50 p-1.5 rounded border border-gray-100 leading-normal">
                                        <i class="fa fa-user text-gray-400 mr-0.5"></i> Penerima: 
                                        <span class="text-gray-700 font-bold">{{ $task->detail_pindah->nama_penerima }}</span> 
                                        <span class="block text-[9px] text-gray-400">Dep: {{ $task->detail_pindah->departemen }} &bull; Lokasi: {{ $task->detail_pindah->lokasi_ruang }}</span>
                                    </div>
                                @endif
                            </td>

                            {{-- PETUGAS AKTOR --}}
                            <td class="p-3 align-middle" style="width: 130px;">
                                <div class="font-bold text-gray-700 text-xs">{{ $task->receiver->nama ?? '—' }}</div>
                                <div class="text-[10px] text-gray-400 font-mono mt-0.5">{{ $task->receiver->no_telepon ?? '—' }}</div>
                            </td>

                            {{-- FOTO DOKUMENTASI PENGAMBILAN AWAL --}}
                            <td class="p-3 text-center align-middle">
                                @if($task->detail_pindah && $task->detail_pindah->url_foto_bukti)
                                    <button onclick="showPhotoZoom('{{ asset('storage/' . $task->detail_pindah->url_foto_bukti) }}', 'Bukti Serah Terima Divisi')" 
                                        class="inline-flex flex-col items-center gap-0.5 cursor-pointer bg-transparent border-0 outline-none group transition hover:scale-105">
                                        <div class="w-10 h-10 rounded overflow-hidden border border-gray-200 transition shadow-3xs group-hover:border-inspiniaPrimary">
                                            <img src="{{ asset('storage/' . $task->detail_pindah->url_foto_bukti) }}" class="w-full h-full object-cover">
                                        </div>
                                        <span class="text-[9px] text-inspiniaPrimary font-bold group-hover:underline"><i class="fa fa-eye"></i> Lihat Bukti</span>
                                    </button>
                                @else
                                    <span class="text-gray-300 italic text-[10px] select-none">—<br><small class="text-gray-400 font-normal">(Belum Input)</small></span>
                                @endif
                            </td>

                            {{-- DOKUMEN BAST KANTOR --}}
                            <td class="p-3 text-center align-middle">
                                <div class="flex flex-col gap-1 items-center justify-center">
                                    @if($task->detail_pindah && ($task->detail_pindah->url_foto_bast || $task->detail_pindah->url_dokumen_bast_pdf))
                                        @if($task->detail_pindah->url_dokumen_bast_pdf)
                                            <a href="{{ asset('storage/' . $task->detail_pindah->url_dokumen_bast_pdf) }}" target="_blank" class="bg-red-50 text-red-600 border border-red-200 px-2 py-0.5 rounded text-[10px] font-bold hover:bg-red-100 no-underline transition shadow-3xs block w-full text-center">
                                                <i class="fa fa-file-pdf-o"></i> Unduh PDF
                                            </a>
                                        @endif
                                        @if($task->detail_pindah->url_foto_bast)
                                            <button onclick="showPhotoZoom('{{ asset('storage/' . $task->detail_pindah->url_foto_bast) }}', 'BAST Fisik dan User')" class="bg-purple-50 text-purple-600 border border-purple-200 px-2 py-0.5 rounded text-[10px] font-bold hover:bg-purple-100 no-underline transition shadow-3xs block w-full text-center cursor-pointer">
                                                <i class="fa fa-image"></i> Foto Bersama
                                            </button>
                                        @endif
                                    @else
                                        <span class="text-gray-300 italic text-[10px] select-none">—<br><small class="text-gray-400 font-normal">(Belum Upload)</small></span>
                                    @endif
                                </div>
                            </td>

                            {{-- BADGE STATUS ALUR KONSISTEN --}}
                            <td class="p-3 text-center align-middle whitespace-nowrap">
                                @if($task->status === 'belum_dikonfirmasi')
                                    <span class="inline-block px-2 py-0.5 text-[10px] font-bold uppercase rounded border bg-yellow-50 text-yellow-600 border-yellow-200 select-none">Menunggu Kurir</span>
                                @elseif($task->status === 'sedang_dikerjakan')
                                    @if($task->catatan_supervisor)
                                        <span class="inline-block px-2 py-0.5 text-[10px] font-bold uppercase rounded border bg-red-50 text-red-600 border-red-200 animate-pulse select-none">Koreksi Ulang</span>
                                    @else
                                        <span class="inline-block px-2 py-0.5 text-[10px] font-bold uppercase rounded border bg-blue-50 text-blue-600 border-blue-200 select-none">Proses Tim</span>
                                    @endif
                                @elseif($task->status === 'menunggu_validasi')
                                    <span class="inline-block px-2 py-0.5 text-[10px] font-bold uppercase rounded border bg-orange-50 text-orange-600 border-orange-200 animate-pulse select-none">Review Atasan</span>
                                @elseif($task->status === 'selesai_acc')
                                    <span class="inline-block px-2 py-0.5 text-[10px] font-bold uppercase rounded border bg-green-50 text-green-600 border-green-200 select-none">Selesai ACC</span>
                                @endif
                            </td>

                            {{-- TOMBOL AKSI ALUR KERJA ADAPTIF (3 SISI BJIIR: ADMIN, SUPERVISOR, TIM) --}}
                            <td class="p-3 text-center align-middle" style="width: 160px;">
                                <div class="flex flex-col gap-1.5 justify-center items-center">

                                    {{-- 1. AKSES UNTUK TIM LAPANGAN --}}
                                    {{-- FIX: cast (int) di kedua sisi agar tombol konfirmasi tidak hilang akibat mismatch tipe data string vs integer --}}
                                    @if(Auth::user()->role === 'tim' && (int)$task->assigned_to === (int)Auth::id())
                                        @if($task->status === 'belum_dikonfirmasi')
                                            <form action="{{ route('distribution.confirm', $task->id) }}" method="POST" class="w-full m-0">@csrf
                                                <button type="submit" class="w-full bg-yellow-500 text-white px-2 py-1.5 rounded text-[11px] font-bold hover:bg-yellow-600 cursor-pointer border-0 shadow-xs transition animate-bounce"><i class="fa fa-check mr-1"></i> Confirm Ambil Barang</button>
                                            </form>
                                        @elseif($task->status === 'sedang_dikerjakan' && $task->jenis_tugas === 'distribusi_divisi')
                                            <button type="button" onclick="bukaModalInputPenerima({{ $task->id }}, '{{ $task->aset?->no_aset }}')"
                                                class="w-full px-2 py-1.5 rounded text-[11px] font-bold transition cursor-pointer border shadow-xs 
                                                    {{ $task->catatan_supervisor ? 'bg-red-600 text-white border-red-700 hover:bg-red-700 animate-pulse' : 'bg-blue-50 text-blue-600 border-blue-200 hover:bg-blue-100' }}">
                                                <i class="fa fa-{{ $task->catatan_supervisor ? 'refresh' : 'pencil-square-o' }} mr-1"></i>
                                                {{ $task->catatan_supervisor ? 'Revisi Data Penerima' : 'Input Data Penerima' }}
                                            </button>
                                        @elseif($task->status === 'sedang_dikerjakan' && $task->jenis_tugas === 'pembuatan_bast')
                                            <button type="button" onclick="bukaModalUploadBast({{ $task->id }}, '{{ $task->aset?->no_aset }}')"
                                                class="w-full px-2 py-1.5 rounded text-[11px] font-bold transition cursor-pointer border shadow-xs 
                                                    {{ $task->catatan_supervisor ? 'bg-red-600 text-white border-red-700 hover:bg-red-700 animate-pulse' : 'bg-purple-50 text-purple-600 border-purple-200 hover:bg-purple-100' }}">
                                                <i class="fa fa-{{ $task->catatan_supervisor ? 'refresh' : 'upload' }} mr-1"></i>
                                                {{ $task->catatan_supervisor ? 'Upload Ulang BAST' : 'Upload Dokumen BAST' }}
                                            </button>
                                        @elseif($task->status === 'menunggu_validasi')
                                            <span class="text-[10px] bg-orange-50 text-orange-500 border border-orange-200 rounded px-2 py-1.5 font-bold block w-full text-center select-none"><i class="fa fa-clock-o mr-0.5"></i> Menunggu Atasan</span>
                                        @elseif($task->status === 'selesai_acc')
                                            <span class="text-[10px] text-green-600 font-bold select-none"><i class="fa fa-check-circle"></i> Selesai Resmi</span>
                                        @endif
                                    @endif

                                    {{-- 2. OPERASIONAL KENDALI UNTUK ADMIN & SUPERVISOR --}}
                                    @if(Auth::user()->role === 'admin' || Auth::user()->role === 'supervisor')
                                        @if($task->status === 'menunggu_validasi')
                                            @if($task->jenis_tugas === 'distribusi_divisi')
                                                <button type="button" onclick="bukaModalValidasiSvp({{ $task->id }}, '{{ $task->aset?->no_aset }}', {{ json_encode($task->detail_pindah) }})" 
                                                        class="w-full bg-orange-500 text-white px-2 py-1.5 rounded text-[11px] font-bold hover:bg-orange-600 cursor-pointer border-0 shadow-xs animate-pulse">
                                                    <i class="fa fa-gavel mr-1"></i> Periksa Laporan Tim
                                                </button>
                                            @elseif($task->jenis_tugas === 'pembuatan_bast')
                                                <button type="button" onclick="bukaModalValidasiBast({{ $task->id }}, '{{ $task->aset?->no_aset }}', {{ json_encode($task->detail_pindah) }})" 
                                                        class="w-full bg-purple-600 text-white px-2 py-1.5 rounded text-[11px] font-bold hover:bg-purple-700 cursor-pointer border-0 shadow-xs animate-pulse">
                                                    <i class="fa fa-file-text-o mr-1"></i> Periksa Dokumen BAST
                                                </button>
                                            @endif
                                        @elseif($task->status === 'belum_dikonfirmasi')
                                            <span class="text-[9px] text-yellow-600 bg-yellow-50 border border-yellow-200 rounded px-1.5 py-1 block w-full text-center select-none font-bold tracking-tightest">Menunggu Kurir Ambil</span>
                                        @elseif($task->status === 'sedang_dikerjakan')
                                            <span class="text-[9px] text-blue-500 font-bold select-none block text-center w-full bg-blue-50/50 py-1.5 rounded border border-blue-100 tracking-tightest">
                                                <i class="fa fa-spinner animate-spin"></i> Dikerjakan Tim Lapangan
                                            </span>
                                        @elseif($task->status === 'selesai_acc')
                                            <span class="text-[9px] text-green-600 font-bold select-none block text-center bg-green-50 py-1.5 rounded w-full border border-green-100 tracking-tightest">
                                                <i class="fa fa-check-circle"></i> Terdistribusi Penuh
                                            </span>
                                        @endif
                                        
                                        @if(in_array($task->status, ['belum_dikonfirmasi', 'sedang_dikerjakan']))
                                            <button type="button" onclick="bukaModalEditPenugasan({{ $task->id }}, '{{ $task->aset?->no_aset }}', {{ $task->assigned_to }}, {{ json_encode($task->deskripsi) }})" 
                                                    class="w-full bg-white text-gray-600 border border-gray-300 px-2 py-1 rounded text-[10px] font-bold hover:bg-gray-50 cursor-pointer shadow-3xs transition">
                                                <i class="fa fa-pencil mr-0.5"></i> Edit Penugasan
                                            </button>
                                        @endif
                                        
                                        @if($task->status !== 'selesai_acc')
                                            <button type="button" onclick="konfirmasiHapus({{ $task->id }}, '{{ $task->aset?->no_aset }}')" 
                                                    class="w-full bg-red-50 text-red-500 border border-red-200 px-2 py-1 rounded text-[10px] font-bold hover:bg-red-100 cursor-pointer shadow-3xs transition">
                                                <i class="fa fa-trash mr-0.5"></i> Hapus Tugas
                                            </button>
                                        @endif
                                    @endif

                                </div>
                            </td>
                        </tr>
                        @empty
                        <tr><td colspan="8" class="p-8 text-center text-gray-400 bg-gray-50/50 font-light select-none"><i class="fa fa-inbox text-2xl text-gray-300 block mb-2"></i> Tidak ada sirkulasi pengiriman barang yang terekam.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    {{-- 📱 MODE MOBILE & TABLET: RESPONSIVE CARD GRID VIEW 📱 --}}
    <div class="block md:hidden grid grid-cols-1 sm:grid-cols-2 gap-4 px-6 pb-6">
        @forelse($kirimBarang as $task)
        @php
            $brand     = $task->aset?->attributes->where('attribute_name', 'brand')->first()?->attribute_value ?? '';
            $tipe      = $task->aset?->attributes->where('attribute_name', 'tipe')->first()?->attribute_value ?? 'Unit';
            $namaBarang = trim($brand . ' ' . $tipe);
        @endphp
        <div class="bg-white border {{ $task->status === 'selesai_acc' ? 'border-green-200 bg-green-50/5' : 'border-gray-200' }} rounded-lg p-4 shadow-3xs flex flex-col justify-between transition hover:shadow-xs relative">
            <div class="absolute top-3 right-3 select-none">
                @if($task->status === 'belum_dikonfirmasi') <span class="bg-yellow-500 text-white text-[9px] px-2 py-0.5 rounded font-bold uppercase tracking-wide">MENUNGGU KURIR</span>
                @elseif($task->status === 'sedang_dikerjakan') <span class="bg-blue-500 text-white text-[9px] px-2 py-0.5 rounded font-bold uppercase tracking-wide">BERJALAN TIM</span>
                @elseif($task->status === 'menunggu_validasi') <span class="bg-orange-400 text-white text-[9px] px-2 py-0.5 rounded font-bold uppercase tracking-wide">REVIEW SVP</span>
                @else <span class="bg-green-600 text-white text-[9px] px-2 py-0.5 rounded font-bold uppercase tracking-wide">SELESAI ACC</span>
                @endif
            </div>

            <div class="space-y-3">
                <div class="flex items-center gap-1.5">
                    <span class="text-xs font-mono font-bold text-inspiniaPrimary">#{{ $task->id }}</span>
                    <span class="bg-gray-100 text-gray-700 text-[9px] font-bold px-1.5 py-0.5 rounded border border-gray-200 font-mono">{{ $task->aset?->no_aset ?? 'Draf' }}</span>
                </div>

                <div>
                    <div class="text-xs font-bold text-gray-800 leading-normal">{{ $namaBarang }}</div>
                    <div class="text-[10px] text-inspiniaPrimary font-semibold mt-0.5 line-clamp-2 leading-snug">{{ $task->deskripsi }}</div>
                    <div class="text-[10px] text-gray-400 mt-1 font-medium"><i class="fa fa-user"></i> Petugas Alih: <span class="text-gray-600 font-bold">{{ $task->receiver->nama ?? '-' }}</span></div>
                </div>

                @if($task->catatan_supervisor && $task->status === 'sedang_dikerjakan')
                    <div class="text-[10px] text-red-600 font-semibold bg-red-50 p-2 rounded border border-red-100 block"><i class="fa fa-warning"></i> Koreksi Atasan: "{{ $task->catatan_supervisor }}"</div>
                @endif

                <div class="flex items-center gap-4 bg-gray-50/50 p-2 rounded border border-gray-100 justify-around">
                    <div class="text-center select-none">
                        <div class="text-[9px] text-gray-400 font-bold mb-1 uppercase">QR / RFID</div>
                        @if($task->aset?->rfid_code)
                            <img src="https://api.qrserver.com/v1/create-qr-code/?size=50x50&data={{ urlencode($task->aset->rfid_code) }}" class="w-10 h-10 border border-white rounded shadow-3xs">
                        @else
                            <span class="text-gray-300 italic text-[10px]">Belum Ada</span>
                        @endif
                    </div>
                    <div class="text-center">
                        <div class="text-[9px] text-gray-400 font-bold mb-1 uppercase select-none">Foto Bukti</div>
                        @if($task->detail_pindah && $task->detail_pindah->url_foto_bukti)
                            <button onclick="showPhotoZoom('{{ asset('storage/' . $task->detail_pindah->url_foto_bukti) }}', 'Bukti Serah Terima Divisi')" class="w-10 h-10 rounded overflow-hidden border border-white shadow-3xs block p-0 cursor-pointer">
                                <img src="{{ asset('storage/' . $task->detail_pindah->url_foto_bukti) }}" class="w-full h-full object-cover">
                            </button>
                        @else
                            <span class="text-gray-300 font-light text-[10px] select-none">—</span>
                        @endif
                    </div>
                </div>
            </div>

            <div class="mt-4 pt-3 border-t border-gray-100 space-y-1.5">
                <button type="button" onclick="openHistoriModal({{ $task->id }})" class="w-full bg-blue-50 text-blue-600 py-1.5 rounded text-xs hover:bg-blue-100 border border-blue-200 font-bold cursor-pointer transition shadow-3xs"><i class="fa fa-history"></i> Histori &amp; Audit</button>
                
                {{-- AKSES USER TIM MOBILE --}}
                {{-- FIX: cast (int) di kedua sisi agar tombol konfirmasi tidak hilang akibat mismatch tipe data string vs integer --}}
                @if(Auth::user()->role === 'tim' && (int)$task->assigned_to === (int)Auth::id())
                    @if($task->status === 'belum_dikonfirmasi')
                        <form action="{{ route('distribution.confirm', $task->id) }}" method="POST" class="w-full m-0">@csrf
                            <button type="submit" class="w-full bg-yellow-500 text-white py-1.5 rounded text-xs font-bold hover:bg-yellow-600 cursor-pointer border-0 shadow-xs transition animate-bounce"><i class="fa fa-check mr-1"></i> Ambil Barang</button>
                        </form>
                    @elseif($task->status === 'sedang_dikerjakan' && $task->jenis_tugas === 'distribusi_divisi')
                        <button type="button" onclick="bukaModalInputPenerima({{ $task->id }}, '{{ $task->aset?->no_aset }}')"
                            class="w-full py-1.5 rounded text-xs font-bold transition cursor-pointer border shadow-xs 
                            {{ $task->catatan_supervisor ? 'bg-red-600 text-white border-red-700 hover:bg-red-700 animate-pulse' : 'bg-blue-50 text-blue-600 border-blue-200 hover:bg-blue-100' }}">
                            <i class="fa fa-{{ $task->catatan_supervisor ? 'refresh' : 'pencil' }} mr-1"></i> Input Penerima
                        </button>
                    @elseif($task->status === 'sedang_dikerjakan' && $task->jenis_tugas === 'pembuatan_bast')
                        <button type="button" onclick="bukaModalUploadBast({{ $task->id }}, '{{ $task->aset?->no_aset }}')"
                            class="w-full py-1.5 rounded text-xs font-bold transition cursor-pointer border shadow-xs 
                            {{ $task->catatan_supervisor ? 'bg-red-600 text-white border-red-700 hover:bg-red-700 animate-pulse' : 'bg-purple-50 text-purple-600 border-purple-200 hover:bg-purple-100' }}">
                            <i class="fa fa-{{ $task->catatan_supervisor ? 'refresh' : 'upload' }} mr-1"></i> Upload BAST
                        </button>
                    @endif
                @endif

                {{-- KENDALI ADMIN SUPERVISOR MOBILE --}}
                @if(Auth::user()->role === 'admin' || Auth::user()->role === 'supervisor')
                    @if($task->status === 'menunggu_validasi')
                        @if($task->jenis_tugas === 'distribusi_divisi')
                            <button type="button" onclick="bukaModalValidasiSvp({{ $task->id }}, '{{ $task->aset?->no_aset }}', {{ json_encode($task->detail_pindah) }})" class="w-full bg-orange-500 text-white py-1.5 rounded text-xs font-bold hover:bg-orange-600 border-0 shadow-xs animate-pulse"><i class="fa fa-gavel"></i> Validasi Laporan</button>
                        @elseif($task->jenis_tugas === 'pembuatan_bast')
                            <button type="button" onclick="bukaModalValidasiBast({{ $task->id }}, '{{ $task->aset?->no_aset }}', {{ json_encode($task->detail_pindah) }})" class="w-full bg-purple-600 text-white py-1.5 rounded text-xs font-bold hover:bg-purple-700 border-0 shadow-xs animate-pulse"><i class="fa fa-file-text-o"></i> Validasi BAST</button>
                        @endif
                    @endif
                    @if(in_array($task->status, ['belum_dikonfirmasi', 'sedang_dikerjakan']))
                        <button type="button" onclick="bukaModalEditPenugasan({{ $task->id }}, '{{ $task->aset?->no_aset }}', {{ $task->assigned_to }}, {{ json_encode($task->deskripsi) }})" class="w-full bg-white text-gray-600 border border-gray-300 py-1.5 rounded text-xs font-bold hover:bg-gray-50 shadow-3xs transition"><i class="fa fa-pencil"></i> Edit Penugasan</button>
                    @endif
                    @if($task->status !== 'selesai_acc')
                        <button type="button" onclick="konfirmasiHapus({{ $task->id }}, '{{ $task->aset?->no_aset }}')" class="w-full bg-red-50 text-red-500 border border-red-200 py-1.5 rounded text-xs font-bold hover:bg-red-100 shadow-3xs transition"><i class="fa fa-trash"></i> Hapus Tugas</button>
                    @endif
                @endif
            </div>
        </div>
        @empty
        <div class="p-6 text-center text-gray-400 bg-gray-50/50 font-light rounded-lg border border-dashed border-gray-200 col-span-full select-none">Data sirkulasi perpindahan tidak ditemukan.</div>
        @endforelse
    </div>
</div>

{{-- ── ELEMEN OVERLAY DIALOG MODALS UTUH TERANG ── --}}
<div id="modal-histori-kirim" class="fixed inset-0 bg-black/60 z-[90] flex items-center justify-center hidden backdrop-blur-xs p-4 overflow-y-auto">
    <div class="bg-white rounded shadow-2xl w-full max-w-lg overflow-hidden border border-gray-200 animate-fadeIn max-h-[90vh] flex flex-col">
        <div class="bg-inspiniaSidebar px-4 py-3 text-white flex justify-between items-center flex-shrink-0">
            <h4 class="font-bold text-xs uppercase m-0"><i class="fa fa-clock-o mr-2"></i>Log Respon &amp; Histori Mutasi Rantai Suplai</h4>
            <button type="button" onclick="tutupModalHistoriKirim()" class="text-white text-xl font-light bg-transparent border-0 cursor-pointer outline-none">&times;</button>
        </div>
        <div class="p-5 space-y-4 overflow-y-auto flex-1 bg-white">
            <div>
                <h5 class="text-[11px] font-bold text-gray-400 uppercase tracking-wider mb-2"><i class="fa fa-cube mr-1"></i> Detil Unit Distribusi</h5>
                <div id="kirim-spek-content" class="bg-gray-50 border border-gray-200 rounded p-3 text-xs text-gray-600 space-y-1.5"></div>
            </div>
            <div>
                <h5 class="text-[11px] font-bold text-gray-400 uppercase tracking-wider mb-2"><i class="fa fa-list-ol mr-1"></i> Kronologi Alur Kerja (Audit Trail)</h5>
                <div class="max-h-[220px] overflow-y-auto pr-1">
                    <ul id="kirim-timeline" class="relative border-l border-gray-200 list-none p-0 pl-4 my-2 space-y-4 text-xs text-gray-600"></ul>
                </div>
            </div>
        </div>
        <div class="flex justify-end bg-gray-50 px-5 py-3 border-t border-gray-100 flex-shrink-0">
            <button type="button" onclick="tutupModalHistoriKirim()" class="px-4 py-1.5 text-xs text-gray-600 bg-white border border-gray-300 rounded cursor-pointer font-semibold shadow-3xs">Tutup Log</button>
        </div>
    </div>
</div>

{{-- 🖼️ MODAL PRATINJAU ZOOMS FOTO & QR CODE (PRISTINE INTERACTIVE) --}}
<div id="qr-zoom-modal" class="fixed inset-0 bg-black/80 z-[100] flex items-center justify-center hidden backdrop-blur-sm animate-fadeIn p-4" onclick="hidePhotoZoom()">
    <div class="bg-white p-4 rounded-lg shadow-2xl max-w-xs text-center border-4 border-white flex flex-col items-center gap-3" onclick="event.stopPropagation()">
        <div class="text-[10px] font-bold text-gray-700 uppercase tracking-wider border-b border-gray-100 pb-2 w-full" id="zoom-title-teks">Pratinjau Media Dokumen</div>
        <img id="qr-zoom-img" class="w-48 h-48 object-contain select-none shadow-sm border border-gray-50">
        <div id="qr-zoom-text" class="font-mono text-[9px] font-extrabold bg-gray-100 text-gray-600 px-2.5 py-1 rounded select-all tracking-tightest w-full truncate border border-gray-200"></div>
        <button onclick="hidePhotoZoom()" class="w-full bg-gray-200 hover:bg-gray-300 text-gray-700 py-1.5 rounded text-xs font-bold cursor-pointer transition border-0">Tutup Tampilan</button>
    </div>
</div>

{{-- MODALS DISTRIBUSI ALUR BPMS --}}
<div id="modal-tugas-distribusi" class="fixed inset-0 bg-black/60 z-[80] flex items-center justify-center hidden backdrop-blur-xs p-4">
    <div class="bg-white rounded shadow-2xl w-full max-w-2xl overflow-hidden border border-gray-200 animate-fadeIn">
        <div class="bg-inspiniaSidebar px-5 py-4 text-white flex justify-between items-center border-b border-gray-700/30">
            <div class="flex items-center gap-2.5">
                <div class="w-7 h-7 bg-inspiniaPrimary rounded flex items-center justify-center text-xs"><i class="fa fa-paper-plane"></i></div>
                <div>
                    <h4 class="font-bold text-sm uppercase tracking-wider m-0">Form Penugasan Kirim Barang</h4>
                    <span class="text-[10px] text-gray-400 block mt-0.5">Sistem akan kirim notifikasi WhatsApp ke Tim secara otomatis</span>
                </div>
            </div>
            <button type="button" onclick="tutupModalTugasDistribusi()" class="bg-transparent border-0 text-gray-400 hover:text-white text-lg cursor-pointer outline-none">&times;</button>
        </div>
        <form action="{{ route('distribution.assign') }}" method="POST" class="m-0">@csrf
            <div class="p-6 space-y-4 text-xs text-gray-600 bg-white">
                <div class="bg-gray-50 border border-gray-200 rounded p-4 space-y-3">
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 border-b border-gray-200 pb-2">
                        <label class="font-bold text-gray-700 uppercase tracking-wide"><i class="fa fa-cubes text-inspiniaPrimary mr-1"></i> Pilih Unit Aset (Ready Stock)</label>
                        <div class="relative w-full sm:w-64">
                            <input type="text" id="cari-aset-modal" onkeyup="filterAsetModal()" placeholder="Ketik No Aset / Brand / SAP..." class="w-full bg-white border border-gray-300 rounded pl-7 pr-3 py-1 text-[11px] focus:outline-none focus:border-inspiniaPrimary">
                            <i class="fa fa-search absolute left-2.5 top-2 text-gray-400 text-[10px]"></i>
                        </div>
                    </div>
                    <div class="max-h-52 overflow-y-auto border border-gray-300 rounded bg-white divide-y divide-gray-100 shadow-inner" id="wrapper-list-aset">
                        @forelse($readyAssets as $index => $as)
                            @php
                                $b = $as->attributes->where('attribute_name', 'brand')->first()?->attribute_value ?? '';
                                $t = $as->attributes->where('attribute_name', 'tipe')->first()?->attribute_value ?? 'Unit';
                                $namaAsetReady = trim($b . ' ' . $t);
                            @endphp
                            <label class="item-aset-modal flex items-center gap-4 p-3 hover:bg-gray-50/80 cursor-pointer transition m-0 select-none border-b border-gray-50 last:border-0">
                                <input type="radio" name="aset_id" value="{{ $as->id }}" required class="accent-inspiniaPrimary flex-shrink-0" {{ $index === 0 ? 'checked' : '' }}>
                                <div class="w-11 h-11 bg-white border border-gray-200 rounded p-0.5 flex-shrink-0 flex items-center justify-center">
                                    <img src="https://api.qrserver.com/v1/create-qr-code/?size=50x50&data={{ urlencode($as->rfid_code ?? $as->no_aset) }}" class="w-10 h-10 block">
                                </div>
                                <div class="flex-1 grid grid-cols-1 sm:grid-cols-3 gap-1 items-center">
                                    <div>
                                        <span class="block text-gray-800 font-bold font-mono text-[11px] data-no-aset">{{ $as->no_aset }}</span>
                                        <span class="block text-inspiniaPrimary text-[11px] font-semibold data-nama-aset">{{ $namaAsetReady }}</span>
                                    </div>
                                    <div class="text-[10px] text-gray-500 font-mono"><i class="fa fa-key text-gray-400"></i> Code: <span class="data-qr-aset text-gray-700 font-bold">{{ $as->rfid_code ?? '—' }}</span></div>
                                    <div class="text-[10px] text-gray-400 font-mono sm:text-right">SAP: <span class="data-sap-aset font-medium text-gray-600">{{ $as->no_sap ?? '—' }}</span></div>
                                </div>
                            </label>
                        @empty
                            <div class="p-4 text-center text-gray-400 italic text-[11px]"><i class="fa fa-box-open text-gray-300 text-lg block mb-1"></i> Tidak ada unit berstatus READY di gudang.</div>
                        @endforelse
                    </div>
                </div>
                <div>
                    <label class="block font-bold text-gray-700 text-xs uppercase tracking-wide mb-1">Tugaskan User Tim Kurir</label>
                    <select name="assigned_to" required class="w-full bg-white border border-gray-300 rounded px-3 py-2 text-gray-700 font-semibold cursor-pointer text-xs focus:outline-none">
                        @foreach($timUsers as $tu) <option value="{{ $tu->id }}">{{ $tu->nama }} ({{ strtoupper($tu->role) }})</option> @endforeach
                    </select>
                </div>
                <div>
                    <label class="block font-bold text-gray-700 text-xs uppercase tracking-wide mb-1">Instruksi Penyerahan</label>
                    <textarea name="deskripsi" required placeholder="Contoh: Kirim unit komputer/notebook ke Gedung Factory Lt.2..." rows="3" class="w-full border border-gray-300 rounded px-3 py-2 focus:outline-none text-gray-700 font-medium text-xs"></textarea>
                </div>
                <div class="bg-blue-50 border border-blue-200 rounded p-3 text-[11px] text-blue-700"><i class="fa fa-whatsapp mr-1 text-green-500 text-sm"></i> Sistem akan secara otomatis mengirim tautan alarm WhatsApp ke pelaksana tugas saat mandat diterbitkan.</div>
            </div>
            <div class="bg-gray-50 px-6 py-4 border-t border-gray-200 flex justify-end gap-2">
                <button type="button" onclick="tutupModalTugasDistribusi()" class="px-4 py-2 text-xs text-gray-600 bg-white border border-gray-300 rounded font-semibold cursor-pointer shadow-3xs">Batal</button>
                <button type="submit" class="px-5 py-2 text-xs text-white bg-inspiniaPrimary rounded hover:bg-inspiniaPrimaryHover font-bold border-0 cursor-pointer shadow-xs transition"><i class="fa fa-paper-plane mr-1"></i> Terbitkan &amp; Kirim WA</button>
            </div>
        </form>
    </div>
</div>

<div id="modal-edit-penugasan" class="fixed inset-0 bg-black/60 z-[80] flex items-center justify-center hidden backdrop-blur-xs p-4">
    <div class="bg-white rounded shadow-2xl w-full max-w-md overflow-hidden border border-gray-200 animate-fadeIn">
        <div class="bg-gray-700 px-4 py-3 text-white flex justify-between items-center">
            <div>
                <h4 class="font-bold text-xs uppercase m-0"><i class="fa fa-pencil mr-1"></i> Edit Penugasan — Unit <span id="label-edit-no-aset" class="font-mono text-yellow-300"></span></h4>
                <span class="text-[10px] text-gray-400 block mt-0.5">Perubahan akan mengirim ulang notifikasi WhatsApp to Tim</span>
            </div>
            <button type="button" onclick="tutupModalEditPenugasan()" class="bg-transparent border-0 text-gray-400 hover:text-white text-sm cursor-pointer outline-none">&times;</button>
        </div>
        <form id="form-edit-penugasan" method="POST" class="m-0">@csrf @method('PUT')
            <div class="p-5 space-y-4 text-xs text-gray-600 bg-white">
                <div>
                    <label class="block font-bold text-gray-700 uppercase tracking-wide mb-1">Ganti User Tim</label>
                    <select name="assigned_to" id="edit-assigned-to" required class="w-full bg-white border border-gray-300 rounded px-3 py-2 text-gray-700 font-semibold cursor-pointer text-xs focus:outline-none">
                        @foreach($timUsers as $tu) <option value="{{ $tu->id }}">{{ $tu->nama }} ({{ strtoupper($tu->role) }})</option> @endforeach
                    </select>
                </div>
                <div>
                    <label class="block font-bold text-gray-700 uppercase tracking-wide mb-1">Instruksi Baru</label>
                    <textarea name="deskripsi" id="edit-deskripsi" required rows="3" class="w-full border border-gray-300 rounded px-3 py-2 focus:outline-none text-gray-700 font-medium text-xs" placeholder="Masukkan instruksi yang diperbarui..."></textarea>
                </div>
            </div>
            <div class="flex justify-end gap-2 px-5 pb-4 bg-white">
                <button type="button" onclick="tutupModalEditPenugasan()" class="px-3 py-1.5 text-xs text-gray-600 bg-white border border-gray-300 rounded cursor-pointer font-semibold shadow-3xs">Batal</button>
                <button type="submit" class="px-4 py-1.5 text-xs text-white bg-gray-700 rounded hover:bg-gray-800 font-bold border-0 cursor-pointer shadow-xs transition"><i class="fa fa-save mr-1"></i> Simpan Perubahan</button>
            </div>
        </form>
    </div>
</div>

<div id="modal-hapus-penugasan" class="fixed inset-0 bg-black/60 z-[80] flex items-center justify-center hidden backdrop-blur-xs p-4">
    <div class="bg-white rounded shadow-2xl w-full max-w-sm overflow-hidden border border-red-200 animate-fadeIn">
        <div class="bg-red-600 px-4 py-3 text-white flex justify-between items-center">
            <h4 class="font-bold text-xs uppercase m-0"><i class="fa fa-trash mr-1"></i> Konfirmasi Hapus Penugasan</h4>
            <button type="button" onclick="tutupModalHapus()" class="bg-transparent border-0 text-white text-sm cursor-pointer outline-none">&times;</button>
        </div>
        <div class="p-5 text-xs text-gray-600 bg-white">
            <div class="bg-red-50 border border-red-200 rounded p-3 mb-4 text-red-700"><i class="fa fa-exclamation-triangle mr-1 text-red-500"></i> Anda akan menghapus penugasan unit <strong id="label-hapus-no-aset" class="font-mono"></strong>. Status aset akan dikembalikan dan data riwayat yang terkait akan dihapus.</div>
            <p class="text-gray-500 mb-0">Tindakan ini <strong>tidak dapat dibatalkan</strong>. Lanjutkan?</p>
        </div>
        <form id="form-hapus-penugasan" method="POST" class="m-0">@csrf @method('DELETE')
            <div class="flex justify-end gap-2 px-5 pb-4 bg-white">
                <button type="button" onclick="tutupModalHapus()" class="px-4 py-1.5 text-xs text-gray-600 bg-white border border-gray-300 rounded cursor-pointer font-semibold shadow-3xs">Batal</button>
                <button type="submit" class="px-4 py-1.5 text-xs text-white bg-red-600 rounded hover:bg-red-700 font-bold border-0 cursor-pointer shadow-xs transition"><i class="fa fa-trash mr-1"></i> Ya, Hapus Penugasan</button>
            </div>
        </form>
    </div>
</div>

<div id="modal-input-penerima" class="fixed inset-0 bg-black/60 z-[80] flex items-center justify-center hidden backdrop-blur-xs p-4">
    <div class="bg-white rounded shadow-2xl w-full max-w-md overflow-hidden border border-gray-200 animate-fadeIn">
        <div class="bg-inspiniaPrimary px-4 py-3 text-white flex justify-between items-center">
            <div>
                <h4 class="font-bold text-xs uppercase m-0"><i class="fa fa-truck mr-1"></i> Input Data Penerima — Unit <span id="label-no-aset-tim" class="font-mono"></span></h4>
                <span class="text-[10px] text-blue-200 block mt-0.5">Setelah submit, laporan akan dikirim ke Supervisor untuk divalidasi</span>
            </div>
            <button type="button" onclick="tutupModalInputPenerima()" class="bg-transparent border-0 text-white text-sm cursor-pointer outline-none">&times;</button>
        </div>
        <form id="form-submit-penerima" method="POST" enctype="multipart/form-data" class="m-0">@csrf
            <div class="p-5 space-y-3 text-xs text-gray-600 bg-white">
                <div>
                    <label class="block font-bold text-gray-500 uppercase mb-1">Nama Penerima Lapangan <span class="text-red-400">*</span></label>
                    <input type="text" name="nama_penerima" required placeholder="Nama staff penerima..." class="w-full border border-gray-300 rounded px-3 py-1.5 text-xs focus:outline-none text-gray-700">
                </div>
                <div class="grid grid-cols-2 gap-2">
                    <div>
                        <label class="block font-bold text-gray-500 uppercase mb-1">Departemen <span class="text-red-400">*</span></label>
                        <select name="departemen" required class="w-full bg-white border border-gray-300 rounded px-2 py-1.5 text-xs focus:outline-none text-gray-700 font-semibold cursor-pointer">
                            <option value="Factory">Factory</option><option value="Filter Rods">Filter Rods</option><option value="Marketing">Marketing</option><option value="Sales Field">Sales Field</option><option value="Human Resource">Human Resource</option><option value="Information Technology">Information Technology</option><option value="Finance, Accounting & Tax">Finance, Accounting & Tax</option><option value="Support">Support</option>
                        </select>
                    </div>
                    <div>
                        <label class="block font-bold text-gray-500 uppercase mb-1">Sub Departemen <span class="text-red-400">*</span></label>
                        <input type="text" name="sub_departemen" required placeholder="Contoh: Line B" class="w-full border border-gray-300 rounded px-3 py-1.5 text-xs focus:outline-none text-gray-700">
                    </div>
                </div>
                <div>
                    <label class="block font-bold text-gray-500 uppercase mb-1">Gedung / Lokasi Ruang <span class="text-red-400">*</span></label>
                    <input type="text" name="lokasi" required placeholder="Contoh: Gedung Timur Lt.2 Ruang 201" class="w-full border border-gray-300 rounded px-3 py-1.5 text-xs focus:outline-none text-gray-700">
                </div>
                <div>
                    <label class="block font-bold text-gray-500 uppercase mb-1">Keterangan Lapangan</label>
                    <textarea name="keterangan" placeholder="Catatan kondisi barang, keadaan lokasi, dll..." rows="2" class="w-full border border-gray-300 rounded px-3 py-1.5 text-xs focus:outline-none text-gray-700"></textarea>
                </div>
                <div>
                    <label class="block font-bold text-gray-500 uppercase mb-1">Foto Dokumentasi Serah Terima <span class="text-red-400">*</span></label>
                    <div class="text-[10px] text-gray-400 mb-1">Foto kondisi barang &amp; lokasi penyerahan (JPG/PNG, maks 20MB)</div>
                    <input type="file" name="foto_bukti" required accept="image/jpg,image/jpeg,image/png" class="w-full border border-gray-300 rounded px-2 py-1 text-xs cursor-pointer text-gray-400">
                </div>
            </div>
            <div class="flex justify-end gap-2 px-5 pb-4 bg-white">
                <button type="button" onclick="tutupModalInputPenerima()" class="px-3 py-1.5 text-xs text-gray-600 bg-white border border-gray-300 rounded cursor-pointer font-semibold shadow-3xs">Batal</button>
                <button type="submit" class="px-4 py-1.5 text-xs text-white bg-inspiniaPrimary rounded hover:bg-inspiniaPrimaryHover font-bold border-0 cursor-pointer shadow-xs transition"><i class="fa fa-paper-plane mr-1"></i> Kirim ke Supervisor</button>
            </div>
        </form>
    </div>
</div>

<div id="modal-upload-bast" class="fixed inset-0 bg-black/60 z-[80] flex items-center justify-center hidden backdrop-blur-xs p-4">
    <div class="bg-white rounded shadow-2xl w-full max-w-md overflow-hidden border border-gray-200 animate-fadeIn">
        <div class="bg-purple-600 px-4 py-3 text-white flex justify-between items-center">
            <div>
                <h4 class="font-bold text-xs uppercase m-0"><i class="fa fa-file-text-o mr-1"></i> Upload Dokumen BAST — Unit <span id="label-no-aset-bast" class="font-mono"></span></h4>
                <span class="text-[10px] text-purple-200 block mt-0.5">After upload, BAST akan diperiksa Supervisor</span>
            </div>
            <button type="button" onclick="tutupModalUploadBast()" class="bg-transparent border-0 text-white text-sm cursor-pointer outline-none">&times;</button>
        </div>
        <form id="form-upload-bast" method="POST" enctype="multipart/form-data" class="m-0">@csrf
            <div class="p-5 space-y-3 text-xs text-gray-600 bg-white">
                <div class="bg-purple-50 border border-purple-200 rounded p-3 text-[11px] text-purple-700">
                    <i class="fa fa-list-ol mr-1"></i><strong>Langkah Resmi BAST:</strong>
                    <ol class="mt-1 ml-4 list-decimal space-y-0.5"><li>Temui kembali penerima barang di lokasi</li><li>Minta tanda tangan di dokumen BAST fisik</li><li>Foto bersama penerima &amp; dokumen BAST</li><li>Upload foto + PDF BAST di form ini</li></ol>
                </div>
                <div>
                    <label class="block font-bold text-gray-500 uppercase mb-1">Foto Dokumentasi Bersama Penerima <span class="text-red-400">*</span></label>
                    <div class="text-[10px] text-gray-400 mb-1">Foto bersama user penerima (JPG/PNG, maks 20MB)</div>
                    <input type="file" name="foto_bast" required accept="image/jpg,image/jpeg,image/png" class="w-full border border-gray-300 rounded px-2 py-1 text-xs cursor-pointer text-gray-400">
                </div>
                <div>
                    <label class="block font-bold text-gray-500 uppercase mb-1">Dokumen BAST PDF (Sudah Ditandatangani)</label>
                    <div class="text-[10px] text-gray-400 mb-1">Scan / foto dokumen BAST bertandatangan kedua pihak (PDF, maks 5MB)</div>
                    <input type="file" name="dokumen_bast" accept="application/pdf" class="w-full border border-gray-300 rounded px-2 py-1 text-xs cursor-pointer text-gray-400">
                </div>
                <div>
                    <label class="block font-bold text-gray-500 uppercase mb-1">Keterangan Tambahan</label>
                    <textarea name="keterangan" placeholder="Catatan proses BAST..." rows="2" class="w-full border border-gray-300 rounded px-3 py-1.5 text-xs focus:outline-none text-gray-700"></textarea>
                </div>
            </div>
            <div class="flex justify-end gap-2 px-5 pb-4 bg-white">
                <button type="button" onclick="tutupModalUploadBast()" class="px-3 py-1.5 text-xs text-gray-600 bg-white border border-gray-300 rounded cursor-pointer font-semibold shadow-3xs">Batal</button>
                <button type="submit" class="px-4 py-1.5 text-xs text-white bg-purple-600 rounded hover:bg-purple-700 font-bold border-0 cursor-pointer shadow-xs transition"><i class="fa fa-upload mr-1"></i> Submit BAST ke Supervisor</button>
            </div>
        </form>
    </div>
</div>

<div id="modal-validasi-svp" class="fixed inset-0 bg-black/60 z-[80] flex items-center justify-center hidden backdrop-blur-xs p-4">
    <div class="bg-white rounded shadow-2xl w-full max-w-md overflow-hidden border border-gray-200 animate-fadeIn">
        <div class="bg-orange-500 px-4 py-3 text-white flex justify-between items-center">
            <div>
                <h4 class="font-bold text-xs uppercase m-0"><i class="fa fa-gavel mr-1"></i> Validasi Laporan Distribusi — <span id="label-no-aset-svp" class="font-mono"></span></h4>
                <span class="text-[10px] text-orange-100 block mt-0.5">ACC = Terbitkan BAST otomatis | Tolak = Re-assign + WA koreksi</span>
            </div>
            <button type="button" onclick="tutupModalValidasiSvp()" class="bg-transparent border-0 text-white text-sm cursor-pointer outline-none">&times;</button>
        </div>
        <form id="form-validasi-supervisor" method="POST" class="m-0">@csrf
            <div class="p-4 bg-gray-50 border-b border-gray-200 text-[11px] text-gray-600 space-y-1.5">
                <div class="font-bold text-xs text-gray-700 uppercase mb-2 tracking-wide"><i class="fa fa-folder-open text-orange-400 mr-1"></i> Laporan dari Tim:</div>
                <div class="grid grid-cols-2 gap-1">
                    <div><span class="text-gray-400">Penerima:</span></div><div><span id="view-penerima" class="text-gray-800 font-bold"></span></div>
                    <div><span class="text-gray-400">Divisi:</span></div><div><span id="view-divisi" class="text-gray-800 font-semibold"></span></div>
                    <div><span class="text-gray-400">Lokasi:</span></div><div><span id="view-lokasi" class="text-gray-700"></span></div>
                    <div><span class="text-gray-400">Catatan Tim:</span></div><div><span id="view-keterangan" class="italic text-gray-600"></span></div>
                </div>
                <div id="wrap-foto-laporan" class="hidden pt-1"><span class="text-gray-400">Foto Bukti:</span><a id="link-foto-laporan" href="#" target="_blank" class="text-orange-600 underline font-semibold ml-1">Lihat Foto</a></div>
            </div>
            <div class="p-5 space-y-3 text-xs text-gray-600 bg-white">
                <div>
                    <label class="block font-bold text-gray-500 uppercase mb-1">Keputusan Validasi</label>
                    <select name="keputusan" id="select-keputusan" onchange="pemicuFormCatatan(this.value)" required class="w-full bg-white border border-gray-300 rounded px-2.5 py-1.5 text-xs text-gray-700 font-bold cursor-pointer focus:outline-none">
                        <option value="acc">✅ ACC — Data Valid, Terbitkan Perintah BAST ke Tim</option>
                        <option value="reject">❌ TOLAK — Kembalikan ke Tim + Kirim Catatan via WA</option>
                    </select>
                </div>
                <div id="box-catatan-revisi" class="hidden">
                    <label class="block font-bold text-red-500 uppercase mb-1">Catatan Koreksi <span class="text-red-400">*</span></label>
                    <textarea name="catatan" id="input-catatan" placeholder="Jelaskan apa yang perlu diperbaiki Tim (wajib diisi)..." rows="3" class="w-full border border-red-300 rounded px-3 py-1.5 text-xs text-gray-700 font-medium focus:outline-none"></textarea>
                </div>
            </div>
            <div class="flex justify-end gap-2 px-5 pb-4 bg-white">
                <button type="button" onclick="tutupModalValidasiSvp()" class="px-3 py-1.5 text-xs text-gray-600 bg-white border border-gray-300 rounded cursor-pointer font-semibold shadow-3xs">Batal</button>
                <button type="submit" class="px-4 py-1.5 text-xs text-white bg-orange-500 rounded hover:bg-orange-600 font-bold border-0 cursor-pointer shadow-xs transition"><i class="fa fa-gavel mr-1"></i> Eksekusi Keputusan</button>
            </div>
        </form>
    </div>
</div>

<div id="modal-validasi-bast" class="fixed inset-0 bg-black/60 z-[80] flex items-center justify-center hidden backdrop-blur-xs p-4">
    <div class="bg-white rounded shadow-2xl w-full max-w-md overflow-hidden border border-gray-200 animate-fadeIn">
        <div class="bg-purple-600 px-4 py-3 text-white flex justify-between items-center">
            <div>
                <h4 class="font-bold text-xs uppercase m-0"><i class="fa fa-file-text-o mr-1"></i> Periksa Dokumen BAST — <span id="label-no-aset-bast-svp" class="font-mono"></span></h4>
                <span class="text-[10px] text-purple-200 block mt-0.5">ACC = Distribusi Selesai Penuh | Tolak = Tim Upload Ulang BAST</span>
            </div>
            <button type="button" onclick="tutupModalValidasiBast()" class="bg-transparent border-0 text-white text-sm cursor-pointer outline-none">&times;</button>
        </div>
        <form id="form-validasi-bast" method="POST" class="m-0">@csrf
            <div class="p-5 space-y-3 text-xs text-gray-600 bg-white">
                <div class="font-bold text-xs text-gray-700 uppercase mb-2 tracking-wide"><i class="fa fa-file-text text-purple-400 mr-1"></i> Info BAST dari Tim:</div>
                <div class="grid grid-cols-2 gap-1">
                    <div><span class="text-gray-400">Penerima:</span></div><div><span id="view-penerima-bast" class="text-gray-800 font-bold"></span></div>
                    <div><span class="text-gray-400">Divisi:</span></div><div><span id="view-divisi-bast" class="text-gray-800 font-semibold"></span></div>
                </div>
                <div class="flex gap-3 mt-2">
                    <div id="link-foto-bast-wrap" class="hidden"><a id="link-foto-bast" href="#" target="_blank" class="inline-flex items-center gap-1 px-2 py-1 bg-purple-100 text-purple-700 rounded text-[10px] font-bold hover:bg-purple-200 transition shadow-3xs no-underline"><i class="fa fa-image"></i> Lihat Foto BAST</a></div>
                    <div id="link-dok-bast-wrap" class="hidden"><a id="link-dok-bast" href="#" target="_blank" class="inline-flex items-center gap-1 px-2 py-1 bg-red-100 text-red-700 rounded text-[10px] font-bold hover:bg-red-200 transition shadow-3xs no-underline"><i class="fa fa-file-pdf-o"></i> Unduh PDF BAST</a></div>
                    <div id="no-bast-files" class="text-[10px] text-gray-400 italic">Belum ada file BAST diupload.</div>
                </div>
            </div>
            <div class="p-5 space-y-3 text-xs text-gray-600 bg-white">
                <div>
                    <label class="block font-bold text-gray-500 uppercase mb-1">Keputusan BAST</label>
                    <select name="keputusan" id="select-keputusan-bast" onchange="pemicuFormCatatanBast(this.value)" required class="w-full bg-white border border-gray-300 rounded px-2.5 py-1.5 text-xs text-gray-700 font-bold cursor-pointer focus:outline-none">
                        <option value="acc">✅ ACC — BAST Valid, Distribusi Resmi Selesai (End)</option>
                        <option value="reject">❌ TOLAK — Tim Harus Upload Ulang BAST yang Benar</option>
                    </select>
                </div>
                <div id="box-catatan-bast" class="hidden">
                    <label class="block font-bold text-red-500 uppercase mb-1">Catatan Koreksi BAST <span class="text-red-400">*</span></label>
                    <textarea name="catatan" id="input-catatan-bast" placeholder="Jelaskan alasan penolakan BAST (wajib diisi)..." rows="3" class="w-full border border-red-300 rounded px-3 py-1.5 text-xs text-gray-700 font-medium focus:outline-none"></textarea>
                </div>
            </div>
            <div class="flex justify-end gap-2 px-5 pb-4 bg-white">
                <button type="button" onclick="tutupModalValidasiBast()" class="px-3 py-1.5 text-xs text-gray-600 bg-white border border-gray-300 rounded cursor-pointer font-semibold shadow-3xs">Batal</button>
                <button type="submit" class="px-4 py-1.5 text-xs text-white bg-purple-600 rounded hover:bg-purple-700 font-bold border-0 cursor-pointer shadow-xs transition"><i class="fa fa-check mr-1"></i> Eksekusi Keputusan BAST</button>
            </div>
        </form>
    </div>
</div>

{{-- 🖼️ MODAL ZOOM PRATINJAU FOTO BUKTI (PRISTINE INTERACTIVE) --}}
<div id="qr-zoom-modal" class="fixed inset-0 bg-black/80 z-[100] flex items-center justify-center hidden backdrop-blur-sm animate-fadeIn p-4" onclick="hidePhotoZoom()">
    <div class="bg-white p-4 rounded-lg shadow-2xl max-w-xs text-center border-4 border-white flex flex-col items-center gap-3" onclick="event.stopPropagation()">
        <div class="text-[10px] font-bold text-gray-700 uppercase tracking-wider border-b border-gray-100 pb-2 w-full" id="zoom-title-teks">Pratinjau Media Dokumen</div>
        <img id="qr-zoom-img" class="w-48 h-48 object-contain select-none shadow-sm border border-gray-50">
        <div id="qr-zoom-text" class="font-mono text-[9px] font-extrabold bg-gray-100 text-gray-600 px-2.5 py-1 rounded select-all tracking-tightest w-full truncate border border-gray-200"></div>
        <button onclick="hidePhotoZoom()" class="w-full bg-gray-200 hover:bg-gray-300 text-gray-700 py-1.5 rounded text-xs font-bold cursor-pointer transition border-0">Tutup Tampilan</button>
    </div>
</div>

<script>
    // ── Modal 1: Terbitkan Distribusi ──
    function bukaModalTugasDistribusi() { document.body.style.overflow = 'hidden'; document.getElementById('modal-tugas-distribusi').classList.remove('hidden'); }
    function tutupModalTugasDistribusi() { document.getElementById('modal-tugas-distribusi').classList.add('hidden'); document.body.style.overflow = ''; }

    // ── Modal 2: Edit Penugasan ──
    function bukaModalEditPenugasan(taskId, noAset, assignedTo, deskripsi) {
        document.getElementById('form-edit-penugasan').action = '/distribution/edit/' + taskId;
        document.getElementById('label-edit-no-aset').textContent = noAset;
        document.getElementById('edit-assigned-to').value = assignedTo;
        document.getElementById('edit-deskripsi').value = deskripsi;
        document.body.style.overflow = 'hidden';
        document.getElementById('modal-edit-penugasan').classList.remove('hidden');
    }
    function tutupModalEditPenugasan() { document.getElementById('modal-edit-penugasan').classList.add('hidden'); document.body.style.overflow = ''; }

    // ── Modal 3: Konfirmasi Hapus ──
    function konfirmasiHapus(taskId, noAset) {
        document.getElementById('form-hapus-penugasan').action = '/distribution/hapus/' + taskId;
        document.getElementById('label-hapus-no-aset').textContent = noAset || '(tanpa nomor)';
        document.body.style.overflow = 'hidden';
        document.getElementById('modal-hapus-penugasan').classList.remove('hidden');
    }
    function tutupModalHapus() { document.getElementById('modal-hapus-penugasan').classList.add('hidden'); document.body.style.overflow = ''; }

    // ── Modal 4: Input Penerima (Tim) ──
    function bukaModalInputPenerima(taskId, noAset) {
        document.getElementById('form-submit-penerima').action = '/distribution/submit-penerima/' + taskId;
        document.getElementById('label-no-aset-tim').textContent = noAset;
        document.body.style.overflow = 'hidden';
        document.getElementById('modal-input-penerima').classList.remove('hidden');
    }
    function tutupModalInputPenerima() { document.getElementById('modal-input-penerima').classList.add('hidden'); document.body.style.overflow = ''; }

    // ── Modal 5: Upload BAST (Tim) ──
    function bukaModalUploadBast(taskId, noAset) {
        document.getElementById('form-upload-bast').action = '/distribution/submit-bast/' + taskId;
        document.getElementById('label-no-aset-bast').textContent = noAset;
        document.body.style.overflow = 'hidden';
        document.getElementById('modal-upload-bast').classList.remove('hidden');
    }
    function tutupModalUploadBast() { document.getElementById('modal-upload-bast').classList.add('hidden'); document.body.style.overflow = ''; }

    // ── Modal 6: Validasi Laporan Distribusi (Supervisor) ──
    function bukaModalValidasiSvp(taskId, noAset, tableDetail) {
        document.getElementById('form-validasi-supervisor').action = '/distribution/validate/' + taskId;
        document.getElementById('label-no-aset-svp').textContent   = noAset;
        document.getElementById('view-penerima').textContent   = tableDetail?.nama_penerima ?? '—';
        document.getElementById('view-divisi').textContent     = (tableDetail?.departemen ?? '—') + (tableDetail?.sub_departemen ? ' / ' + tableDetail.sub_departemen : '');
        document.getElementById('view-lokasi').textContent     = tableDetail?.lokasi_ruang ?? '—';
        document.getElementById('view-keterangan').textContent = tableDetail?.keterangan_lapangan ? '"' + tableDetail.keterangan_lapangan + '"' : 'Tidak ada catatan.';
        const fotoWrap = document.getElementById('wrap-foto-laporan');
        if (tableDetail?.url_foto_bukti) { document.getElementById('link-foto-laporan').href = '/storage/' + tableDetail.url_foto_bukti; fotoWrap.classList.remove('hidden'); } 
        else { fotoWrap.classList.add('hidden'); }
        document.getElementById('select-keputusan').value = 'acc';
        document.getElementById('box-catatan-revisi').classList.add('hidden');
        document.getElementById('input-catatan').required = false;
        document.body.style.overflow = 'hidden';
        document.getElementById('modal-validasi-svp').classList.remove('hidden');
    }
    function tutupModalValidasiSvp() { document.getElementById('modal-validasi-svp').classList.add('hidden'); document.body.style.overflow = ''; }
    function pemicuFormCatatan(nilai) {
        const box   = document.getElementById('box-catatan-revisi');
        const input = document.getElementById('input-catatan');
        if (nilai === 'reject') { box.classList.remove('hidden'); input.required = true; } else { box.classList.add('hidden'); input.required = false; }
    }

    // ── Modal 7: Validasi BAST (Supervisor) ──
    function bukaModalValidasiBast(taskId, noAset, tableDetail) {
        document.getElementById('form-validasi-bast').action = '/distribution/validate-bast/' + taskId;
        document.getElementById('label-no-aset-bast-svp').textContent   = noAset;
        document.getElementById('view-penerima-bast').textContent        = tableDetail?.nama_penerima ?? '—';
        document.getElementById('view-divisi-bast').textContent          = (tableDetail?.departemen ?? '—') + (tableDetail?.sub_departemen ? ' / ' + tableDetail.sub_departemen : '');
        const fotoWrap = document.getElementById('link-foto-bast-wrap');
        const dokWrap  = document.getElementById('link-dok-bast-wrap');
        const noFiles  = document.getElementById('no-bast-files');
        const hasFoto = !!tableDetail?.url_foto_bast;
        const hasDok  = !!tableDetail?.url_dokumen_bast_pdf;
        if (hasFoto) { document.getElementById('link-foto-bast').href = '/storage/' + tableDetail.url_foto_bast; fotoWrap.classList.remove('hidden'); } else { fotoWrap.classList.add('hidden'); }
        if (hasDok) { document.getElementById('link-dok-bast').href = '/storage/' + tableDetail.url_dokumen_bast_pdf; dokWrap.classList.remove('hidden'); } else { dokWrap.classList.add('hidden'); }
        noFiles.style.display = (!hasFoto && !hasDok) ? 'block' : 'none';
        document.getElementById('select-keputusan-bast').value = 'acc';
        document.getElementById('box-catatan-bast').classList.add('hidden');
        document.getElementById('input-catatan-bast').required = false;
        document.body.style.overflow = 'hidden';
        document.getElementById('modal-validasi-bast').classList.remove('hidden');
    }
    function tutupModalValidasiBast() { document.getElementById('modal-validasi-bast').classList.add('hidden'); document.body.style.overflow = ''; }
    function pemicuFormCatatanBast(nilai) {
        const box   = document.getElementById('box-catatan-bast');
        const input = document.getElementById('input-catatan-bast');
        if (nilai === 'reject') { box.classList.remove('hidden'); input.required = true; } else { box.classList.add('hidden'); input.required = false; }
    }

    // 🖼️ FUNGSI PRATINJAU ZOOMS FOTO / BUKTI SERAH TERIMA
    function showPhotoZoom(imageUrl, titleText) {
        const zoomImg = document.getElementById('qr-zoom-img');
        const titleTeks = document.getElementById('zoom-title-teks');
        const zoomText = document.getElementById('qr-zoom-text');
        const zoomModal = document.getElementById('qr-zoom-modal');
        
        if (zoomImg && zoomModal) {
            zoomImg.src = imageUrl;
            titleTeks.innerText = titleText;
            zoomText.innerText = titleText;
            zoomModal.classList.remove('hidden');
            document.body.style.overflow = 'hidden';
        }
    }

    function hidePhotoZoom() {
        const zoomModal = document.getElementById('qr-zoom-modal');
        if (zoomModal) {
            zoomModal.classList.add('hidden');
            document.body.style.overflow = '';
        }
    }

    // ── AJAX POP-UP HISTORI LOG MUTASI BARANG KRONOLOGIS ──
    function bukaModalHistoriKirim(taskId) {
        var spekBox = document.getElementById('kirim-spek-content');
        var timelineBox = document.getElementById('kirim-timeline');
        
        spekBox.innerHTML = '<div class="text-center py-2 text-gray-400 italic"><i class="fa fa-spinner fa-spin mr-1"></i> Memuat detil mutasi...</div>';
        timelineBox.innerHTML = '<div class="text-center py-2 text-gray-400 italic"><i class="fa fa-spinner fa-spin mr-1"></i> Menarik kronologi respon...</div>';
        
        document.body.style.overflow = 'hidden';
        document.getElementById('modal-histori-kirim').classList.remove('hidden');

     fetch('/distribution/task-history/' + taskId)
            .then(res => res.json())
            .then(data => {
                if (data.aset) {
                    spekBox.innerHTML = `
                        <div class="grid grid-cols-2 gap-2 font-medium text-[11px]">
                            <div><span class="text-gray-400">Kategori Perangkat:</span> ${data.aset.jenis_alat || '—'}</div>
                            <div><span class="text-gray-400">No SAP Unit:</span> ${data.aset.no_sap || '—'}</div>
                            <div><span class="text-gray-400">No Seri Aset:</span> ${data.aset.no_aset || '—'}</div>
                            <div><span class="text-gray-400">QR Code Resmi:</span> <span class="font-mono text-[10px] bg-white border border-gray-200 px-1 rounded">${data.aset.rfid_code || 'Belum Terbit'}</span></div>
                        </div>
                    `;
                } else { spekBox.innerHTML = '<div class="text-gray-400 italic py-1 text-center">Data draf unit tidak terbaca.</div>'; }

                if (data.logs && data.logs.length > 0) {
                    timelineBox.innerHTML = data.logs.map(log => {
                        let statusText = log.status_activity;
                        if (statusText === 'TUGAS DITERBITKAN') statusText = 'MANDAT KIRIM DISERAHKAN';
                        if (statusText === 'CONFIRM TUGAS') statusText = 'BARANG DIAMBIL KURIR TIM';
                        if (statusText === 'SUBMIT SPESIFIKASI') statusText = 'LAPORAN PENERIMA DI-INPUT';
                        if (statusText === 'UPLOAD BERKAS BAST') statusText = 'UPLOAD DOKUMEN BAST';
                        if (statusText === 'DISETUJUI (ACC VALID)') statusText = 'VALIDASI DISYAHKAN ATASAN';
                        if (statusText === 'REVISI / KOREKSI') statusText = 'REVISI / KOREKSI LAPANGAN';

                        return `
                            <li class="relative">
                                <span class="absolute -left-[21px] top-1 bg-inspiniaPrimary w-2 h-2 rounded-full ring-4 ring-white"></span>
                                <div class="flex justify-between items-center text-[11px]">
                                    <span class="font-bold text-gray-700 uppercase tracking-tight">${statusText}</span>
                                    <span class="text-gray-400 font-mono text-[10px]">${log.formatted_time}</span>
                                </div>
                                <p class="m-0 text-gray-500 mt-0.5 text-[11px] italic">Pelaksana: ${log.actor_name} ${log.notes ? ' — "' + log.notes + '"' : ''}</p>
                            </li>
                        `;
                    }).join('');
                } else { timelineBox.innerHTML = '<div class="text-gray-400 italic text-center py-2">Belum ada jejak respon terekam di lajur sistem.</div>'; }
            })
            .catch(() => {
                spekBox.innerHTML = '<div class="text-red-500 text-center py-1">Gagal memuat detil.</div>';
                timelineBox.innerHTML = '<div class="text-red-500 text-center py-1">Gagal menarik kronologi.</div>';
            });
    }

    function tutupModalHistoriKirim() { document.getElementById('modal-histori-kirim').classList.add('hidden'); document.body.style.overflow = ''; }

    function filterAsetModal() {
        const input   = document.getElementById('cari-aset-modal').value.toLowerCase();
        const wrapper = document.getElementById('wrapper-list-aset');
        const items   = wrapper.getElementsByClassName('item-aset-modal');
        for (let i = 0; i < items.length; i++) {
            const noAset   = items[i].querySelector('.data-no-aset')?.textContent.toLowerCase()    ?? '';
            const namaAset = items[i].querySelector('.data-nama-aset')?.textContent.toLowerCase() ?? '';
            const qrAset   = items[i].querySelector('.data-qr-aset')?.textContent.toLowerCase()     ?? '';
            const sapAset  = items[i].querySelector('.data-sap-aset')?.textContent.toLowerCase()    ?? '';
            items[i].style.display = (noAset.includes(input) || namaAset.includes(input) || qrAset.includes(input) || sapAset.includes(input)) ? 'flex' : 'none';
        }
    }

    ['modal-tugas-distribusi','modal-edit-penugasan','modal-hapus-penugasan',
     'modal-input-penerima','modal-upload-bast','modal-validasi-svp','modal-validasi-bast','modal-histori-kirim','qr-zoom-modal']
    .forEach(function(id) {
        const el = document.getElementById(id); if (!el) return;
        el.addEventListener('click', function(e) { if (e.target === el) { el.classList.add('hidden'); document.body.style.overflow = ''; } });
    });
</script>

@endsection