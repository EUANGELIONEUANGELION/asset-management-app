@extends('layouts.app')

@section('title', 'Global Inventory Asset')

@section('content')

{{-- ── WRAPPER INDEPENDEN SCROLL (SIDEBAR TETAP FIXED) ── --}}
<div class="w-full h-screen overflow-y-auto flex flex-col bg-gray-50 m-0 p-0">

    {{-- ── PAGE HEADER ── --}}
    <div class="bg-white border-b border-[#e7eaec] px-6 py-5 flex justify-between items-center flex-shrink-0">
        <div>
            <h2 class="text-xl font-light text-gray-700 mb-1">Global Inventory Asset</h2>
            <div class="text-xs text-gray-400">Pusat kendali database dan monitoring inventaris logistik terpusat Technical Support.</div>
        </div>
        <div class="text-xs font-semibold text-gray-500 bg-gray-100 border border-gray-200 px-3 py-2 rounded shadow-3xs flex items-center gap-1.5">
            <i class="fa fa-shield text-blue-500"></i> Mode Akses: 
            <span class="uppercase text-blue-600 font-bold">{{ Auth::user()->role }}</span>
        </div>
    </div>

    {{-- ── PANEL FILTRASI KUSTOM INVENTARIS ASET ── --}}
    <div class="px-6 pt-6 flex-shrink-0">
        <div class="bg-white border border-[#e7eaec] rounded shadow-3xs p-4">
            <form action="{{ route('inventory_aset.index') }}" method="GET" class="m-0 grid grid-cols-1 sm:grid-cols-3 gap-3 items-end">
                <div>
                    <label class="block text-[10px] font-bold text-gray-500 uppercase mb-1">Cari Spesifikasi Global</label>
                    <div class="relative">
                        <input type="text" name="search" value="{{ request('search') }}" placeholder="Ketik No SAP, No Aset, RFID, Spek..." class="w-full border border-gray-300 rounded px-3 py-1.5 text-xs focus:outline-none focus:border-inspiniaPrimary font-medium">
                    </div>
                </div>
                <div>
                    <label class="block text-[10px] font-bold text-gray-500 uppercase mb-1">Saring Kategori Alat</label>
                    <select name="filter_jenis" class="w-full bg-white border border-gray-300 rounded px-2.5 py-1.5 text-xs focus:outline-none text-gray-600 font-semibold cursor-pointer">
                        <option value="">-- Semua Kategori --</option>
                        @foreach(['Notebook','Komputer','Mikrotik','Monitor','Printer','Switch Hub'] as $cat)
                            <option value="{{ $cat }}" {{ request('filter_jenis') === $cat ? 'selected' : '' }}>{{ $cat }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="flex gap-2">
                    <button type="submit" class="flex-1 bg-inspiniaPrimary text-white px-3 py-1.5 rounded text-xs font-semibold hover:bg-inspiniaPrimaryHover border-0 cursor-pointer shadow-3xs transition">
                        <i class="fa fa-search mr-1"></i> Cari Data
                    </button>
                    @if(request()->has('search') || request()->has('filter_jenis'))
                        <a href="{{ route('inventory_aset.index') }}" class="bg-gray-100 text-gray-600 border border-gray-300 px-3 py-1.5 rounded text-xs font-semibold no-underline flex items-center justify-center hover:bg-gray-200 transition">
                            <i class="fa fa-refresh"></i>
                        </a>
                    @endif
                </div>
            </form>
        </div>
    </div>

    {{-- ── TABEL UTAMA GLOBAL INVENTORY ASSET ── --}}
    <div class="p-6 flex-1">
        <div class="bg-white border border-[#e7eaec] rounded shadow-xs p-6 mb-12">
            <h3 class="text-sm font-bold text-gray-700 uppercase tracking-wide mb-4">
                <i class="fa fa-cube mr-2 text-inspiniaPrimary"></i>Daftar Koleksi Inventaris Logistik
            </h3>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs border-collapse">
                    <thead>
                        <tr class="bg-gray-50 border-b border-gray-200 text-gray-600 font-semibold uppercase tracking-wider">
                            <th class="p-3">ID SYSTEM</th>
                            <th class="p-3">NO SAP</th>
                            <th class="p-3">KATEGORI JENIS ASET</th>
                            <th class="p-3">BRAND &amp; TIPE MODEL</th>
                            <th class="p-3">PENGGUNA / SEKTOR DEPARTEMEN</th>
                            <th class="p-3 text-center">QR CODE</th>
                            <th class="p-3 text-center">AKSI KONTROL</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 text-gray-600 bg-white">
                        @forelse($assets as $asset)
                        @php
                            $attrs = $assetAttributesMap[$asset->id] ?? [];
                        @endphp
                        <tr class="hover:bg-gray-50/80 transition">
                            <td class="p-3 font-mono text-gray-400 font-bold">#{{ $asset->no_aset }}</td>
                            <td class="p-3 font-mono text-gray-700 font-semibold">{{ $asset->no_sap ?? '—' }}</td>
                            
                            {{-- Kategori Jenis Aset (Inline Flex Anti-Pecah) --}}
                            <td class="p-3">
                                <span class="inline-flex items-center gap-1.5 font-bold text-gray-700 bg-gray-100 px-2.5 py-1 rounded border border-gray-200 whitespace-nowrap">
                                    <i class="fa fa-desktop text-gray-400 text-[10px] leading-none"></i>
                                    <span class="leading-none mt-0.5">{{ $attrs['jenis'] ?? '—' }}</span>
                                </span>
                            </td>

                            <td class="p-3">
                                <div class="font-bold text-gray-700">{{ $attrs['brand'] ?? '—' }}</div>
                                <div class="text-[11px] text-gray-400 mt-0.5">{{ $attrs['tipe'] ?? '—' }}</div>
                            </td>

                            <td class="p-3">
                                <div class="font-medium text-gray-700"><i class="fa fa-user mr-1 text-gray-300"></i>{{ $attrs['nama_pengguna'] ?? '—' }}</div>
                                <div class="text-[10px] text-gray-400 font-mono mt-0.5">{{ $attrs['departemen'] ?? '—' }}</div>
                            </td>

                            {{-- QR Code Visualizer --}}
                            <td class="p-3 text-center">
                                @if($asset->rfid_code)
                                    <div class="inline-block p-1 bg-white border border-gray-200 rounded shadow-3xs">
                                        <img src="https://api.qrserver.com/v1/create-qr-code/?size=50x60&data={{ urlencode($asset->rfid_code) }}" class="w-[35px] h-[35px] block mx-auto">
                                    </div>
                                    <div class="text-[8px] font-mono text-gray-400 mt-1 font-bold">{{ $asset->rfid_code }}</div>
                                @else
                                    <span class="text-gray-300 italic">Belum Diterbitkan</span>
                                @endif
                            </td>

                            {{-- Kolom Aksi Dinamis Pengunci Hak Akses Tim Lapangan --}}
                            <td class="p-3 text-center" style="width: 150px;">
                                <div class="flex flex-col sm:flex-row gap-1 justify-center items-center">
                                    
                                    {{-- Semua role tanpa terkecuali bisa melihat Detail Lengkap --}}
                                    <a href="{{ route('inventory_aset.show', $asset->id) }}" class="w-full text-center bg-blue-50 text-blue-600 border border-blue-200 px-2 py-1.5 rounded text-[11px] font-bold no-underline hover:bg-blue-100 transition shadow-3xs">
                                        <i class="fa fa-search mr-0.5"></i> Detail
                                    </a>

                                    {{-- PROTEKSI ROLE BASED ACCESS CONTROL (RBAC) BJIIR --}}
                                    @if(Auth::user()->role === 'admin' || Auth::user()->role === 'supervisor')
                                        <button type="button" onclick="pemicuHapusAset({{ $asset->id }}, '{{ $asset->no_aset }}')" class="w-full bg-red-50 text-red-500 border border-red-200 px-2 py-1.5 rounded text-[11px] font-bold hover:bg-red-100 transition shadow-3xs cursor-pointer">
                                            <i class="fa fa-trash"></i> Hapus
                                        </button>
                                    @endif

                                </div>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="7" class="p-6 text-center text-gray-400 bg-gray-50/50 font-light">Data aset logistik yang Anda cari tidak ditemukan.</td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

</div> {{-- ── END WRAPPER INDEPENDEN SCROLL ── --}}

{{-- ── MODAL POP-UP CONFIRMATION HAPUS INDUK ASET (FIXED SOLID CONTAINER) ── --}}
<div id="modal-global-hapus" class="fixed inset-0 bg-black/60 z-[80] flex items-center justify-center hidden backdrop-blur-xs p-4">
    <div class="bg-white rounded shadow-2xl w-full max-w-sm overflow-hidden border border-gray-200 animate-fadeIn">
        
        <div class="bg-red-500 px-4 py-3 text-white flex items-center gap-2 flex-shrink-0">
            <i class="fa fa-exclamation-triangle"></i>
            <h4 class="font-bold text-xs uppercase m-0">Musnahkan Data Inventory Aset</h4>
        </div>
        
        <div class="p-5 text-xs text-gray-600 leading-relaxed bg-white space-y-2">
            <p class="m-0">⚠️ <strong>TINDAKAN SANGAT BERBAHAYA:</strong> Menghapus aset <strong id="target-no-aset" class="text-gray-800 font-mono"></strong> akan ikut melenyapkan data penugasan, foto dokumentasi, dan seluruh riwayat alur kerja EAV yang melekat secara permanen!</p>
        </div>
        
        <div class="flex justify-end gap-2 px-5 pb-4 bg-white">
            <button type="button" onclick="tutupModalHapusGlobal()" class="px-3 py-1.5 text-xs text-gray-600 bg-white border border-gray-300 rounded cursor-pointer font-semibold hover:bg-gray-100 transition shadow-3xs">
                Batal
            </button>
            <form id="form-hapus-global-target" method="POST" class="m-0 inline">
                @csrf 
                @method('DELETE')
                <button type="submit" class="px-4 py-1.5 text-xs text-white bg-red-500 rounded hover:bg-red-600 font-bold border-0 cursor-pointer transition shadow-xs">
                    Ya, Hapus Mutlak
                </button>
            </form>
        </div>

    </div>
</div>

{{-- ── JAVASCRIPT ACTION GATE CONTROLLER ── --}}
<script>
    function pemicuHapusAset(assetId, noAset) {
        document.getElementById('form-hapus-global-target').action = '/inventory-assets/delete/' + assetId;
        document.getElementById('target-no-aset').textContent = noAset;
        
        document.body.style.overflow = 'hidden';
        document.getElementById('modal-global-hapus').classList.remove('hidden');
    }

    function tutupModalHapusGlobal() {
        document.getElementById('modal-global-hapus').classList.add('hidden');
        document.body.style.overflow = '';
    }

    var modalHapusEl = document.getElementById('modal-global-hapus');
    if (modalHapusEl) {
        modalHapusEl.addEventListener('click', function(e) {
            if (e.target === this) tutupModalHapusGlobal();
        });
    }
</script>

@endsection