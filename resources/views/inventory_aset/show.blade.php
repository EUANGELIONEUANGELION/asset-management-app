@extends('layouts.app')

@section('title', 'Detail Inventory Asset')

@section('content')

{{-- ── WRAPPER INDEPENDEN SCROLL (SIDEBAR TETAP FIXED) ── --}}
<div class="w-full h-screen overflow-y-auto flex flex-col bg-gray-50 m-0 p-0">

    {{-- ── FIXED STICKY HEADER ── --}}
    <div class="bg-white border-b border-[#e7eaec] px-6 py-4 flex justify-between items-center flex-shrink-0 shadow-2xs z-10">
        <div>
            <div class="flex items-center gap-2 mb-0.5">
                <a href="{{ route('inventory_aset.index') }}" class="text-gray-400 hover:text-gray-600 transition text-base no-underline"><i class="fa fa-arrow-left"></i></a>
                <h2 class="text-xl font-light text-gray-700">Rincian Lengkap Inventaris Aset</h2>
            </div>
            <div class="text-xs text-gray-400">ID System: <span class="font-mono font-bold text-gray-600">#{{ $asset->no_aset }}</span> &mdash; Rekaman spesifikasi logistik valid terintegrasi database PT Wismilak.</div>
        </div>
        <a href="{{ route('inventory_aset.index') }}" class="bg-white border border-gray-300 text-gray-600 px-3 py-2 rounded text-xs font-semibold no-underline hover:bg-gray-50 transition shadow-3xs flex items-center gap-1">
            <i class="fa fa-list"></i> Kembali ke Tabel Inventory
        </a>
    </div>

    {{-- ── SCROLLABLE AREA CONTENT ── --}}
    <div class="flex-1 p-6">
        <div class="max-w-5xl mx-auto space-y-6">
            
            {{-- GRID UTAMA: RINCIAN IDENTITAS CORE & KARTU METADATA --}}
            <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                
                {{-- KARTU KIRI: IDENTITAS CORE DAN QR CODE --}}
                <div class="bg-white border border-gray-200 rounded p-6 shadow-xs flex flex-col items-center justify-between">
                    <div class="w-full text-center">
                        <h4 class="text-[10px] font-bold text-gray-400 uppercase tracking-wider mb-4 text-left"><i class="fa fa-qrcode text-inspiniaPrimary"></i> Label Pengenal Unit</h4>
                        
                        @if($asset->rfid_code)
                            <div class="inline-block p-2.5 bg-white border-2 border-dashed border-gray-200 rounded-lg shadow-2xs mb-3 animate-fadeIn">
                                <img src="https://api.qrserver.com/v1/create-qr-code/?size=150x150&data={{ urlencode($asset->rfid_code) }}" class="w-[120px] h-[120px] block mx-auto">
                            </div>
                            <div class="font-mono text-xs text-gray-700 font-bold bg-gray-50 border border-gray-200 px-2 py-1 rounded inline-block select-all">{{ $asset->rfid_code }}</div>
                        @else
                            <div class="py-12 text-gray-300 italic flex flex-col items-center justify-center gap-2">
                                <i class="fa fa-lock text-3xl text-gray-200"></i>
                                <span class="text-xs">QR Code Belum Diterbitkan</span>
                            </div>
                        @endif
                    </div>

                    {{-- METADATA PENDAFTAR --}}
                    <div class="w-full border-t border-gray-100 mt-6 pt-4 text-xs text-gray-500 space-y-1.5">
                        <div><span class="text-gray-400 font-medium">Status Alur:</span> 
                            <span class="font-bold uppercase text-[10px] px-2 py-0.5 rounded text-white {{ $asset->status === 'ready' ? 'bg-green-600' : ($asset->status === 'pending_approval' ? 'bg-orange-400' : 'bg-gray-400') }}">
                                {{ $asset->status }}
                            </span>
                        </div>
                        <div><span class="text-gray-400 font-medium">No SAP:</span> <span class="font-mono text-gray-700 font-bold">{{ $asset->no_sap ?? '—' }}</span></div>
                        <div><span class="text-gray-400 font-medium">Didaftar Oleh:</span> <span class="text-gray-700 font-semibold">{{ $asset->creator->nama ?? 'System / Supervisor IT' }}</span></div>
                        <div><span class="text-gray-400 font-medium">Waktu Masuk:</span> <span class="font-mono text-gray-600">{{ $asset->created_at->format('d M Y H:i') }}</span></div>
                    </div>
                </div>

                {{-- KARTU KANAN: PAPARAN ATRIBUT SPESIFIKASI DINAMIS EAV COMPLIT --}}
                <div class="bg-white border border-gray-200 rounded p-6 shadow-xs md:col-span-2 flex flex-col">
                    <h4 class="text-[10px] font-bold text-gray-400 uppercase tracking-wider mb-4 flex-shrink-0"><i class="fa fa-database text-blue-500"></i> Rincian Spesifikasi Teknis (Database EAV)</h4>
                    
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-x-6 gap-y-4 flex-1">
                        @forelse($attributes as $attr)
                            @php
                                // Rapikan penulisan label atribut agar enak dibaca sensual bjiir
                                $formattedLabel = ucwords(str_replace(['spec_', '_'], [' ', ' '], $attr->attribute_name));
                            @endphp
                            <div class="border-b border-gray-50 pb-2 flex flex-col justify-center">
                                <span class="text-[11px] text-gray-400 font-bold uppercase tracking-wide">{{ $formattedLabel }}</span>
                                <span class="text-xs text-gray-800 font-semibold mt-0.5 bg-gray-50/60 px-2 py-1 rounded border border-gray-100 inline-block">
                                    {{ $attr->attribute_value }}
                                </span>
                            </div>
                        @empty
                            <div class="sm:col-span-2 text-center py-12 text-gray-400 italic font-light">Tidak ada rekaman atribut spesifikasi dinamis untuk unit ini.</div>
                        @endforelse
                    </div>
                </div>

            </div> {{-- END GRID UTAMA --}}

            {{-- SEKSI SEJARAH GALERI MULTI-FOTO DOKUMENTASI FISIK BARANG MURNI --}}
            <div class="bg-white border border-gray-200 rounded p-6 shadow-xs">
                <h4 class="text-[10px] font-bold text-gray-400 uppercase tracking-wider mb-4"><i class="fa fa-camera text-amber-500"></i> Berkas Lampiran Dokumentasi &amp; Foto Fisik Lapangan</h4>
                
                @if($fotos->count() > 0)
                    <div class="space-y-4">
                        {{-- Log Keterangan Fisik Terakhir --}}
                        <div class="p-3 bg-amber-50/50 border border-amber-100 rounded text-xs text-gray-600 leading-relaxed grid grid-cols-1 sm:grid-cols-3 gap-3">
                            <div>
                                <span class="text-gray-400 font-medium block">Kondisi Unit Masuk:</span>
                                <span class="font-bold uppercase text-amber-600"><i class="fa fa-heartbeat mr-1"></i>{{ str_replace('_', ' ', $fotos->first()->kondisi) }}</span>
                            </div>
                            <div class="sm:col-span-2">
                                <span class="text-gray-400 font-medium block">Catatan Tambahan Lapangan:</span>
                                <span class="italic font-medium text-gray-700">"{{ $fotos->first()->keterangan ? $fotos->first()->keterangan : 'Tidak ada catatan tambahan fisik.' }}"</span>
                            </div>
                        </div>

                        {{-- Grid Tampilan Foto Real --}}
                        <div class="grid grid-cols-2 sm:grid-cols-4 md:grid-cols-5 gap-3">
                            @foreach($fotos as $f)
                                <div class="relative group rounded overflow-hidden border border-gray-200 shadow-2xs hover:border-amber-400 transition bg-gray-50">
                                    <a href="{{ asset('storage/' . $f->url_foto) }}" target="_blank" title="Klik untuk memperbesar gambar">
                                        <img src="{{ asset('storage/' . $f->url_foto) }}" class="w-full h-32 object-cover block cursor-zoom-in group-hover:scale-105 transition duration-300">
                                    </a>
                                    <div class="absolute bottom-0 left-0 right-0 bg-black/60 text-[9px] text-gray-300 px-1.5 py-0.5 font-mono text-center opacity-0 group-hover:opacity-100 transition duration-150">
                                        {{ date('d/m/Y H:i', strtotime($f->created_at)) }}
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @else
                    <div class="text-center py-12 text-gray-400 italic bg-gray-50 rounded border border-gray-200 border-dashed font-light">
                        <i class="fa fa-picture-o text-2xl text-gray-300 block mb-1"></i>
                        Belum ada lampiran berkas foto bukti fisik yang diunggah untuk unit ini.
                    </div>
                @endif
            </div>

        </div>
    </div> {{-- END AREA CONTENT --}}
</div>

@endsection