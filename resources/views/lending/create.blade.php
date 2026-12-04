@php
    $readyUnits       = $readyUnits ?? collect();
    $masterDepartemen = $masterDepartemen ?? collect();
    $masterLokasi     = $masterLokasi ?? collect();
@endphp

{{-- ════════════════════════════════════════════════════════
1. MODAL PILIH & DAFTARKAN UNIT DARI POOL MASTER ASET
════════════════════════════════════════════════════════ --}}
<div id="modal-daftarkan-unit" class="fixed inset-0 bg-black/60 z-[100] flex items-center justify-center hidden backdrop-blur-xs p-4 animate-fadeIn">
    <div class="bg-white rounded-xl shadow-2xl w-full max-w-lg overflow-hidden border border-gray-200 flex flex-col max-h-[85vh]">
        <div class="bg-gradient-to-r from-[#1ab394] to-[#138e75] px-5 py-3.5 text-white font-bold text-xs uppercase flex justify-between items-center shrink-0">
            <span class="flex items-center gap-2">
                <i class="fa fa-desktop"></i> Daftarkan &amp; Kunci Unit dari Pool Aset
            </span>
            <button type="button" onclick="window.tutupModal('modal-daftarkan-unit')" class="text-white text-lg font-light bg-transparent border-0 cursor-pointer outline-none leading-none">&times;</button>
        </div>

        <div class="p-5 space-y-3 overflow-hidden flex flex-col flex-1 bg-white">
            <div class="bg-emerald-50 border border-emerald-200 p-2.5 rounded text-emerald-800 text-[11px] leading-relaxed flex items-start gap-2 shrink-0">
                <i class="fa fa-info-circle text-emerald-600 mt-0.5 shrink-0"></i>
                <span>Pilih site penempatan, lalu kunci unit agar siap digunakan di modul peminjaman. Unit wajib memiliki Hostname resmi sebelum dikunci.</span>
            </div>

            <div class="bg-gray-50 border border-gray-200 p-2.5 rounded shrink-0">
                <label class="block text-[10px] font-bold uppercase text-gray-600 mb-1.5">Penempatan Unit (Site) <span class="text-red-500">*</span></label>
                <div class="grid grid-cols-2 gap-2">
                    <label class="flex items-center justify-center gap-1.5 p-2 rounded border cursor-pointer font-bold text-xs transition select-none bg-white border-orange-400 text-orange-700 hover:bg-orange-50" id="label-toggle-factory">
                        <input type="radio" name="temp_site_radio" value="factory" checked class="accent-orange-600" onchange="window.updatePilihanSite(this.value)">
                        <i class="fa fa-industry"></i> FACTORY
                    </label>
                    <label class="flex items-center justify-center gap-1.5 p-2 rounded border cursor-pointer font-bold text-xs transition select-none bg-white border-blue-400 text-blue-700 hover:bg-blue-50" id="label-toggle-graha">
                        <input type="radio" name="temp_site_radio" value="graha" class="accent-blue-600" onchange="window.updatePilihanSite(this.value)">
                        <i class="fa fa-building"></i> GRAHA
                    </label>
                </div>
            </div>

            <div class="relative shrink-0">
                <input type="text" id="input-cari-pool" autocomplete="off"
                       placeholder="Ketik No. IT (QR/RFID), No. Accounting, SAP, atau Hostname..."
                       class="w-full border border-gray-300 rounded px-3.5 py-2 pl-8 pr-8 text-xs focus:outline-none focus:border-[#1ab394] font-medium font-mono text-gray-700 bg-white">
                <i class="fa fa-search absolute left-2.5 top-2.5 text-gray-400 text-xs pointer-events-none"></i>
                <span id="spinner-pool-search" class="hidden absolute right-2.5 top-2.5 text-[#1ab394] text-xs">
                    <i class="fa fa-spinner fa-spin"></i>
                </span>
            </div>

            <div id="hasil-cari-pool-box" class="overflow-y-auto divide-y divide-gray-100 border border-gray-200 rounded-lg bg-white custom-scroll flex-1 max-h-64">
                <div class="p-6 text-xs text-gray-400 italic text-center">
                    <i class="fa fa-barcode text-base text-gray-300 block mb-1"></i>
                    Ketik minimal 2 karakter untuk mencari unit laptop/PC yang siap dipinjamkan...
                </div>
            </div>
        </div>

        <div class="bg-gray-50 border-t border-gray-100 px-5 py-3 flex justify-end shrink-0">
            <button type="button" onclick="window.tutupModal('modal-daftarkan-unit')" class="px-3.5 py-1.5 text-xs text-gray-600 bg-white border border-gray-300 rounded font-semibold hover:bg-gray-100 transition shadow-3xs cursor-pointer">
                Tutup
            </button>
        </div>
    </div>
</div>

<form id="form-submit-kunci-unit" action="{{ route('lending.unit.daftarkan') }}" method="POST" class="hidden">
    @csrf
    <input type="hidden" name="aset_id" id="post-daftar-aset-id">
    <input type="hidden" name="kategori_perangkat" id="post-daftar-kategori">
    <input type="hidden" name="site" id="post-daftar-site" value="factory">
</form>

{{-- ════════════════════════════════════════════════════════
2. MODAL FORM TRANSAKSI PEMINJAMAN UNIT (KONSISTEN 3 LANGKAH + LIVE SEARCH)
════════════════════════════════════════════════════════ --}}
<div id="modal-request-peminjaman" class="fixed inset-0 bg-black/60 z-[110] flex items-center justify-center hidden backdrop-blur-xs p-3 sm:p-4 overflow-y-auto animate-fadeIn" onclick="window.tutupModal('modal-request-peminjaman')">
    <div class="bg-[#f3f3f4] w-full max-w-5xl rounded-lg shadow-2xl overflow-hidden flex flex-col max-h-[92vh] border border-gray-200 transition-all" onclick="event.stopPropagation()">
        
        <!-- Header Modal -->
        <div class="bg-white border-b border-[#e7eaec] px-6 py-4 flex justify-between items-center shrink-0">
            <div class="flex items-center gap-3">
                <div class="w-9 h-9 rounded bg-[#f0fdf4] text-[#1ab394] border border-[#1ab394]/30 flex items-center justify-center">
                    <i class="fa fa-laptop text-lg"></i>
                </div>
                <div>
                    <h3 class="text-sm sm:text-base font-bold text-gray-800 m-0">
                        Input Peminjaman Perangkat Baru
                    </h3>
                    <p class="text-[11px] text-gray-500 m-0">
                        Cari unit ready berdasarkan Hostname/No. Aset/SAP/QR terlebih dahulu, kemudian lengkapi data peminjam &amp; jadwal.
                    </p>
                </div>
            </div>
            <button type="button" onclick="window.tutupModal('modal-request-peminjaman')" class="text-gray-400 hover:text-gray-700 bg-transparent border-0 cursor-pointer text-2xl font-light leading-none p-1 outline-none">
                &times;
            </button>
        </div>

        <div class="p-4 sm:p-6 overflow-y-auto flex-1 space-y-4">
            <form action="{{ route('lending.store') }}" method="POST" enctype="multipart/form-data" class="m-0 space-y-4" id="form-modal-lending" novalidate>
                @csrf

                {{-- LANGKAH 1: LIVE SEARCH UNIT READY BERDASARKAN NOMOR / HOSTNAME --}}
                <div class="bg-white border border-[#e7eaec] rounded shadow-xs overflow-hidden">
                    <div class="bg-[#fafafb] px-4 py-2.5 border-b border-[#e7eaec] flex items-center justify-between">
                        <span class="text-xs font-bold text-gray-700 uppercase tracking-wide flex items-center gap-1.5">
                            <i class="fa fa-search text-[#1ab394]"></i> 1. Cari Unit Ready Berdasarkan Hostname / Nomor
                        </span>
                        <span class="text-[10px] text-gray-400">Langkah 1 dari 3</span>
                    </div>

                    <div class="p-4 space-y-3">
                        <div class="flex flex-col sm:flex-row gap-2.5 items-stretch sm:items-center">
                            <div class="relative flex-1">
                                <input type="text" id="input-cari-nomor-lending" autocomplete="off"
                                    onkeyup="window.filterLendingUnitByNomor(this.value)" oninput="window.filterLendingUnitByNomor(this.value)"
                                    placeholder="Ketik Hostname, No. Accounting, Nomor SAP, Nomor IT (QR), atau Brand/Tipe..."
                                    class="w-full bg-white border-2 border-emerald-300 rounded px-3 py-2 pl-9 text-xs focus:outline-none focus:border-[#1ab394] font-mono">
                                <i class="fa fa-barcode absolute left-3 top-3 text-emerald-600 text-xs"></i>
                            </div>
                            <div class="flex items-center gap-1.5 text-[10px] shrink-0">
                                <span class="font-bold text-gray-500 uppercase">Site:</span>
                                <button type="button" onclick="window.filterFormSite('semua')" id="btn-fsite-semua" class="px-2.5 py-1.5 rounded font-bold bg-[#1ab394] text-white border-0 cursor-pointer">Semua</button>
                                <button type="button" onclick="window.filterFormSite('factory')" id="btn-fsite-factory" class="px-2.5 py-1.5 rounded font-bold bg-gray-100 text-gray-700 border border-gray-300 cursor-pointer hover:bg-orange-50 hover:text-orange-800">Factory</button>
                                <button type="button" onclick="window.filterFormSite('graha')" id="btn-fsite-graha" class="px-2.5 py-1.5 rounded font-bold bg-gray-100 text-gray-700 border border-gray-300 cursor-pointer hover:bg-blue-50 hover:text-blue-800">Graha</button>
                            </div>
                        </div>

                        {{-- Hasil Live Search Unit Ready --}}
                        <div id="box-hasil-cari-lending" class="border border-gray-200 rounded max-h-52 overflow-y-auto divide-y divide-gray-100 bg-white custom-scroll"></div>

                        {{-- Hidden Input ID Unit Terpilih --}}
                        <input type="hidden" name="lending_unit_id" id="selected-lending-unit-id" required>

                        {{-- Card Preview Unit Terpilih --}}
                        <div id="card-lending-unit-terpilih" class="hidden bg-emerald-50/50 border border-emerald-200 rounded-lg p-3.5 text-xs space-y-3">
                            <div class="flex justify-between items-start border-b border-emerald-200/60 pb-2">
                                <div>
                                    <span class="text-[9px] font-bold text-emerald-800 uppercase tracking-wider flex items-center gap-1.5 mb-0.5">
                                        <i class="fa fa-check-circle"></i> Unit Perangkat Terpilih
                                        <span id="disp-lend-site" class="px-1.5 py-0.2 rounded bg-white border border-emerald-300 text-emerald-800 font-mono text-[9px]">—</span>
                                        <span id="disp-lend-kategori" class="px-1.5 py-0.2 rounded bg-blue-100 text-blue-800 font-mono text-[9px]">—</span>
                                    </span>
                                    <div class="font-bold text-gray-900 font-mono text-sm leading-snug" id="disp-lend-hostname">—</div>
                                    <div class="text-xs text-emerald-900 font-semibold" id="disp-lend-nama">—</div>
                                </div>
                                <button type="button" onclick="window.resetPilihanUnitLending()" class="text-xs text-red-600 hover:text-red-800 font-semibold cursor-pointer border-0 bg-transparent flex items-center gap-1">
                                    <i class="fa fa-times"></i> Ganti Unit
                                </button>
                            </div>

                            <div class="grid grid-cols-2 sm:grid-cols-4 gap-2 font-mono text-[11px] text-gray-600">
                                <div><span class="text-gray-400 block text-[9px] uppercase font-sans">No. Accounting:</span> <b class="text-gray-800" id="disp-lend-no-aset">—</b></div>
                                <div><span class="text-gray-400 block text-[9px] uppercase font-sans">Nomor SAP:</span> <b class="text-gray-800" id="disp-lend-sap">—</b></div>
                                <div><span class="text-gray-400 block text-[9px] uppercase font-sans">Nomor IT (QR):</span> <b class="text-emerald-800" id="disp-lend-qr">—</b></div>
                                <div><span class="text-gray-400 block text-[9px] uppercase font-sans">Nomor Garansi:</span> <b class="text-gray-800" id="disp-lend-garansi">—</b></div>
                            </div>

                            <div class="bg-white border border-emerald-100 rounded-md p-2.5 space-y-1 font-mono text-[11px]">
                                <span class="font-bold text-emerald-800 text-[10px] block uppercase font-sans border-b border-gray-100 pb-1">
                                    <i class="fa fa-sliders text-[#1ab394] mr-1"></i> Spesifikasi Hardware
                                </span>
                                <div class="grid grid-cols-2 sm:grid-cols-4 gap-2 text-gray-700 pt-0.5">
                                    <div>Proc: <b class="text-gray-900 font-sans" id="disp-lend-proc">—</b></div>
                                    <div>RAM: <b class="text-gray-900" id="disp-lend-ram">—</b></div>
                                    <div>Storage: <b class="text-gray-900" id="disp-lend-storage">—</b></div>
                                    <div>OS: <b class="text-gray-900 font-sans" id="disp-lend-os">—</b></div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- LANGKAH 2 & 3: TERBUKA OTOMATIS SETELAH UNIT DIPILIH --}}
                <div id="section-input-data-lending" class="space-y-4 opacity-50 pointer-events-none transition-all">

                    {{-- LANGKAH 2: DATA PEMINJAM & ORGANISASI --}}
                    <div class="bg-white border border-[#e7eaec] rounded shadow-xs relative overflow-visible">
                        <div class="bg-[#fafafb] px-4 py-2.5 border-b border-[#e7eaec] flex items-center justify-between rounded-t">
                            <span class="text-xs font-bold text-gray-700 uppercase tracking-wide flex items-center gap-1.5">
                                <i class="fa fa-user-circle-o text-[#1ab394]"></i> 2. Data Peminjam, Unit Organisasi &amp; Penempatan
                            </span>
                            <span class="text-[10px] text-gray-400">Langkah 2 dari 3</span>
                        </div>
                        <div class="p-4 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3.5 text-xs">
                            <div>
                                <label class="block text-xs font-bold text-gray-700 uppercase mb-1">Nama Peminjam <span class="text-red-500">*</span></label>
                                <input type="text" name="nama_penerima" id="input-lending-nama-penerima" required
                                    class="w-full border border-gray-300 px-3 py-2 rounded bg-white text-xs font-semibold text-gray-800 focus:outline-none focus:border-[#1ab394]"
                                    placeholder="Ketik nama personil...">
                            </div>

                            <!-- DIVISI (Combobox Master ATAU + Ketik Baru) -->
                            <div class="relative custom-combobox-wrapper" id="combobox-wrapper-lending-dept">
                                <div class="flex justify-between items-center mb-1">
                                    <label class="block text-xs font-bold text-gray-700 uppercase">Divisi <span class="text-red-500">*</span></label>
                                    <button type="button" onclick="window.toggleLendingDivisiManualMode()"
                                        class="text-[10px] text-[#1ab394] font-bold hover:underline cursor-pointer border-0 bg-transparent p-0">
                                        <span id="txt-toggle-lending-dept">+ Ketik Baru</span>
                                    </button>
                                </div>

                                <input type="text" id="input-manual-lending-dept"
                                    placeholder="Ketik nama divisi baru..." oninput="window.handleLendingDivisiManualTyping(this.value)"
                                    class="hidden w-full border border-gray-300 rounded px-3 py-2 text-xs font-semibold text-gray-800 bg-white focus:outline-none focus:border-[#1ab394]">

                                <div id="select-box-lending-dept">
                                    <input type="hidden" name="departemen" id="lending-dept" required value="">
                                    <button type="button" id="btn-select-lending-dept" onclick="window.toggleLendingCombobox('lending-dept')"
                                        class="w-full bg-white border border-gray-300 rounded px-3 py-2 text-xs text-left flex justify-between items-center focus:outline-none focus:border-[#1ab394] transition-colors cursor-pointer">
                                        <span id="label-select-lending-dept" class="font-medium text-gray-700 truncate">-- Pilih Divisi --</span>
                                        <i class="fa fa-chevron-down text-gray-400 text-[10px] ml-2 transition-transform duration-200" id="arrow-lending-dept"></i>
                                    </button>
                                    <div id="menu-combobox-lending-dept" class="hidden absolute z-50 left-0 right-0 mt-1 bg-white border border-gray-200 rounded shadow-xl overflow-hidden animate-fadeIn">
                                        <div class="p-2 border-b border-gray-100 bg-gray-50 flex items-center gap-1.5">
                                            <i class="fa fa-search text-gray-400 text-xs ml-1.5"></i>
                                            <input type="text" id="search-input-lending-dept" oninput="window.filterLendingComboboxOptions('lending-dept', this.value)"
                                                placeholder="Cari divisi..." autocomplete="off"
                                                class="w-full bg-transparent border-0 px-2 py-1 text-xs text-gray-700 focus:outline-none font-medium">
                                        </div>
                                        <ul id="list-options-lending-dept" class="max-h-48 overflow-y-auto m-0 p-1 list-none space-y-0.5 text-xs text-gray-700">
                                            @foreach($masterDepartemen as $dept)
                                                <li onclick="window.pilihLendingCombobox('lending-dept', '{{ addslashes($dept->nama_departemen) }}', '{{ addslashes($dept->nama_departemen) }}'); window.updateDivisiOptions('{{ addslashes($dept->nama_departemen) }}');"
                                                    class="combobox-option px-2.5 py-1.5 rounded hover:bg-emerald-50 hover:text-[#1ab394] cursor-pointer flex justify-between items-center transition select-none"
                                                    data-value="{{ $dept->nama_departemen }}"
                                                    data-search="{{ strtolower($dept->nama_departemen) }}">
                                                    <span>{{ $dept->nama_departemen }}</span>
                                                    <i class="fa fa-check text-emerald-600 text-xs hidden check-icon"></i>
                                                </li>
                                            @endforeach
                                            <li class="empty-search-notice p-3 text-center text-gray-400 italic text-xs hidden">Divisi tidak ditemukan</li>
                                        </ul>
                                    </div>
                                </div>
                            </div>

                            <!-- DEPARTEMEN (Combobox Master ATAU + Ketik Baru) -->
                            <div class="relative custom-combobox-wrapper" id="combobox-wrapper-lending-divisi">
                                <div class="flex justify-between items-center mb-1">
                                    <label class="block text-xs font-bold text-gray-700 uppercase">
                                        Departemen <span id="star-lending-sub-dept" class="text-red-500">*</span>
                                    </label>
                                    <button type="button" onclick="window.toggleLendingSubDeptManualWithGuard()"
                                        class="text-[10px] text-[#1ab394] font-bold hover:underline cursor-pointer border-0 bg-transparent p-0">
                                        <span id="txt-toggle-lending-divisi">+ Ketik Baru</span>
                                    </button>
                                </div>

                                <input type="text" id="input-manual-lending-divisi"
                                    placeholder="Ketik departemen baru..." oninput="window.syncLendingManualToHidden('lending-divisi', this.value)"
                                    class="hidden w-full border border-gray-300 rounded px-3 py-2 text-xs font-semibold text-gray-800 bg-white focus:outline-none focus:border-[#1ab394]">

                                <div id="select-box-lending-divisi">
                                    <input type="hidden" name="sub_departemen" id="lending-divisi" required value="">
                                    <button type="button" id="btn-select-lending-divisi" onclick="window.toggleLendingCombobox('lending-divisi')"
                                        class="w-full bg-white border border-gray-300 rounded px-3 py-2 text-xs text-left flex justify-between items-center focus:outline-none focus:border-[#1ab394] transition-colors cursor-pointer">
                                        <span id="label-select-lending-divisi" class="font-medium text-gray-700 truncate">-- Pilih Departemen --</span>
                                        <i class="fa fa-chevron-down text-gray-400 text-[10px] ml-2 transition-transform duration-200" id="arrow-lending-divisi"></i>
                                    </button>
                                    <div id="menu-combobox-lending-divisi" class="hidden absolute z-50 left-0 right-0 mt-1 bg-white border border-gray-200 rounded shadow-xl overflow-hidden animate-fadeIn">
                                        <div class="p-2 border-b border-gray-100 bg-gray-50 flex items-center gap-1.5">
                                            <i class="fa fa-search text-gray-400 text-xs ml-1.5"></i>
                                            <input type="text" id="search-input-lending-divisi" oninput="window.filterLendingComboboxOptions('lending-divisi', this.value)"
                                                placeholder="Cari departemen..." autocomplete="off"
                                                class="w-full bg-transparent border-0 px-2 py-1 text-xs text-gray-700 focus:outline-none font-medium">
                                        </div>
                                        <ul id="list-options-lending-divisi" class="max-h-48 overflow-y-auto m-0 p-1 list-none space-y-0.5 text-xs text-gray-700">
                                            <li class="p-3 text-center text-gray-400 italic text-xs placeholder-item">Pilih Divisi terlebih dahulu</li>
                                        </ul>
                                    </div>
                                </div>
                            </div>

                            <!-- LOKASI GEDUNG / RUANG (Combobox Master ATAU + Ketik Baru) -->
                            <div class="relative custom-combobox-wrapper" id="combobox-wrapper-lending-lokasi">
                                <div class="flex justify-between items-center mb-1">
                                    <label class="block text-xs font-bold text-gray-700 uppercase">Lokasi Gedung / Ruang <span class="text-red-500">*</span></label>
                                    <button type="button" onclick="window.toggleLendingInputManualField('lending-lokasi')"
                                        class="text-[10px] text-[#1ab394] font-bold hover:underline cursor-pointer border-0 bg-transparent p-0">
                                        <span id="txt-toggle-lending-lokasi">+ Ketik Baru</span>
                                    </button>
                                </div>

                                <input type="text" id="input-manual-lending-lokasi"
                                    placeholder="Ketik lokasi gedung/ruang baru..." oninput="window.syncLendingManualToHidden('lending-lokasi', this.value)"
                                    class="hidden w-full border border-gray-300 rounded px-3 py-2 text-xs font-semibold text-gray-800 bg-white focus:outline-none focus:border-[#1ab394]">

                                <div id="select-box-lending-lokasi">
                                    <input type="hidden" name="lokasi_ruang" id="lending-lokasi" required value="">
                                    <button type="button" id="btn-select-lending-lokasi" onclick="window.toggleLendingCombobox('lending-lokasi')"
                                        class="w-full bg-white border border-gray-300 rounded px-3 py-2 text-xs text-left flex justify-between items-center focus:outline-none focus:border-[#1ab394] transition-colors cursor-pointer">
                                        <span id="label-select-lending-lokasi" class="font-medium text-gray-700 truncate">-- Pilih Lokasi Gedung --</span>
                                        <i class="fa fa-chevron-down text-gray-400 text-[10px] ml-2 transition-transform duration-200" id="arrow-lending-lokasi"></i>
                                    </button>
                                    <div id="menu-combobox-lending-lokasi" class="hidden absolute z-50 left-0 right-0 mt-1 bg-white border border-gray-200 rounded shadow-xl overflow-hidden animate-fadeIn">
                                        <div class="p-2 border-b border-gray-100 bg-gray-50 flex items-center gap-1.5">
                                            <i class="fa fa-search text-gray-400 text-xs ml-1.5"></i>
                                            <input type="text" id="search-input-lending-lokasi" oninput="window.filterLendingComboboxOptions('lending-lokasi', this.value)"
                                                placeholder="Cari lokasi gedung..." autocomplete="off"
                                                class="w-full bg-transparent border-0 px-2 py-1 text-xs text-gray-700 focus:outline-none font-medium">
                                        </div>
                                        <ul id="list-options-lending-lokasi" class="max-h-48 overflow-y-auto m-0 p-1 list-none space-y-0.5 text-xs text-gray-700">
                                            @foreach($masterLokasi as $lok)
                                                <li onclick="window.pilihLendingCombobox('lending-lokasi', '{{ addslashes($lok->nama_lokasi) }}', '{{ addslashes($lok->nama_lokasi) }}')"
                                                    class="combobox-option px-2.5 py-1.5 rounded hover:bg-emerald-50 hover:text-[#1ab394] cursor-pointer flex justify-between items-center transition select-none"
                                                    data-value="{{ $lok->nama_lokasi }}"
                                                    data-search="{{ strtolower($lok->nama_lokasi) }}">
                                                    <span>{{ $lok->nama_lokasi }}</span>
                                                    <i class="fa fa-check text-emerald-600 text-xs hidden check-icon"></i>
                                                </li>
                                            @endforeach
                                            <li class="empty-search-notice p-3 text-center text-gray-400 italic text-xs hidden">Lokasi tidak ditemukan</li>
                                        </ul>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- LANGKAH 3: JADWAL, KEPERLUAN & BUKTI SERAH TERIMA --}}
                    <div class="bg-white border border-[#e7eaec] rounded shadow-xs overflow-hidden">
                        <div class="bg-[#fafafb] px-4 py-2.5 border-b border-[#e7eaec] flex items-center justify-between">
                            <span class="text-xs font-bold text-gray-700 uppercase tracking-wide flex items-center gap-1.5">
                                <i class="fa fa-calendar-check-o text-[#1ab394]"></i> 3. Jadwal Peminjaman, Keperluan &amp; Dokumentasi
                            </span>
                            <span class="text-[10px] text-gray-400">Langkah 3 dari 3</span>
                        </div>
                        <div class="p-4 space-y-3.5 text-xs">
                            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3.5">
                                <div>
                                    <label class="block text-xs font-bold text-gray-700 uppercase mb-1">Tanggal Mulai Pinjam <span class="text-red-500">*</span></label>
                                    <input type="date" name="tanggal_mulai" id="lending-tanggal-mulai" value="{{ date('Y-m-d') }}" required
                                           onchange="window.hitungBatasJatuhTempo()"
                                           class="w-full border border-gray-300 px-3 py-2 rounded bg-white text-xs font-mono focus:outline-none focus:border-[#1ab394]">
                                </div>
                                <div>
                                    <div class="flex justify-between items-center mb-1">
                                        <label class="block text-xs font-bold text-gray-700 uppercase">Tanggal Jatuh Tempo <span class="text-red-500">*</span></label>
                                        <span class="text-[10px] text-amber-700 font-semibold italic">Maks. 30 hari</span>
                                    </div>
                                    <input type="date" name="tanggal_selesai" id="lending-tanggal-selesai" value="{{ date('Y-m-d', strtotime('+7 days')) }}" required
                                           onchange="window.validasiMaksimal30Hari()"
                                           class="w-full border border-gray-300 px-3 py-2 rounded bg-white text-xs font-mono focus:outline-none focus:border-[#1ab394]">
                                    <span id="info-durasi-hari" class="text-[10px] text-emerald-700 font-semibold block mt-1">
                                        <i class="fa fa-check-circle"></i> Durasi peminjaman: <b>7 hari</b>
                                    </span>
                                    <span id="warning-durasi-hari" class="text-[10px] text-red-600 font-bold hidden block mt-1">
                                        <i class="fa fa-exclamation-triangle"></i> Durasi peminjaman melebihi batas maksimal 30 hari!
                                    </span>
                                </div>
                                <div>
                                    <div class="flex justify-between items-center mb-1">
                                        <label class="block text-xs font-bold text-gray-700 uppercase">Foto Bukti Serah Terima</label>
                                        <span class="text-[10px] text-gray-400 italic">Opsional (Maks. 20MB)</span>
                                    </div>
                                    <input type="file" name="foto_serah" accept="image/*" class="w-full border border-gray-300 px-2.5 py-1.5 rounded bg-white text-xs cursor-pointer text-gray-700">
                                </div>
                            </div>

                            <div>
                                <label class="block text-xs font-bold text-gray-700 uppercase mb-1">Keperluan Peminjaman <span class="text-red-500">*</span></label>
                                <textarea name="deskripsi" id="input-lending-deskripsi" required rows="2" class="w-full border border-gray-300 rounded p-2.5 text-xs focus:outline-none focus:border-[#1ab394]" placeholder="Jelaskan kebutuhan operasional perangkat..."></textarea>
                            </div>
                        </div>
                    </div>
                </div>
            </form>
        </div>

        <div class="bg-white border-t border-[#e7eaec] px-6 py-3 flex justify-between items-center shrink-0">
            <button type="button" onclick="window.tutupModal('modal-request-peminjaman')" class="bg-white border border-gray-300 text-gray-700 hover:bg-gray-50 px-4 py-2 rounded text-xs font-semibold cursor-pointer shadow-xs">
                Batal
            </button>
            <button type="button" id="btn-submit-peminjaman" onclick="window.konfirmasiSubmitPeminjaman()"
                class="px-5 py-2 bg-[#1ab394] hover:bg-[#18a689] text-white rounded font-bold text-xs cursor-pointer shadow-xs transition border-0 flex items-center gap-1.5 opacity-50 pointer-events-none">
                <i class="fa fa-check-circle"></i> Simpan Peminjaman
            </button>
        </div>
    </div>
</div>

{{-- ════════════════════════════════════════════════════════
3. MODAL UBAH SITE UNIT POOL
════════════════════════════════════════════════════════ --}}
<div id="modal-ubah-site" class="fixed inset-0 bg-black/60 z-[120] flex items-center justify-center hidden backdrop-blur-xs p-4 animate-fadeIn">
    <div class="bg-white rounded-xl shadow-2xl w-full max-w-sm overflow-hidden border border-gray-200 flex flex-col">
        <div class="bg-gradient-to-r from-teal-600 to-teal-700 px-5 py-3.5 text-white font-bold text-xs uppercase flex justify-between items-center">
            <span class="flex items-center gap-2">
                <i class="fa fa-map-marker"></i> Ubah Label Site Penempatan
            </span>
            <button type="button" onclick="window.tutupModal('modal-ubah-site')" class="text-white text-lg font-light bg-transparent border-0 cursor-pointer outline-none">&times;</button>
        </div>
        <form id="form-ubah-site" method="POST" action="" class="p-5 space-y-4 m-0 text-xs">
            @csrf
            @method('PUT')
            <div class="bg-gray-50 border border-gray-200 p-2.5 rounded">
                <span class="text-gray-400 block text-[10px] uppercase font-bold">Hostname Unit:</span>
                <span id="ubah-site-hostname" class="text-sm font-mono font-bold text-gray-800">—</span>
                <div class="text-[10px] text-gray-500 mt-1">
                    Site Saat Ini: <span id="ubah-site-current-label" class="font-bold font-mono uppercase text-teal-700">—</span>
                </div>
            </div>

            <div>
                <label class="block text-[10px] font-bold uppercase text-gray-600 mb-1.5">Pilih Site Baru <span class="text-red-500">*</span></label>
                <div class="grid grid-cols-2 gap-2">
                    <label class="flex items-center justify-center gap-1.5 p-2 rounded border cursor-pointer font-bold text-xs transition border-orange-400 text-orange-700 bg-white hover:bg-orange-50 select-none" id="label-site-factory">
                        <input type="radio" name="site" value="factory" id="radio-site-factory" class="accent-orange-600" onchange="window.cekPerubahanSite()">
                        <i class="fa fa-industry"></i> FACTORY
                    </label>
                    <label class="flex items-center justify-center gap-1.5 p-2 rounded border cursor-pointer font-bold text-xs transition border-blue-400 text-blue-700 bg-white hover:bg-blue-50 select-none" id="label-site-graha">
                        <input type="radio" name="site" value="graha" id="radio-site-graha" class="accent-blue-600" onchange="window.cekPerubahanSite()">
                        <i class="fa fa-building"></i> GRAHA
                    </label>
                </div>
            </div>

            <p id="site-change-hint" class="text-[11px] text-gray-400 italic m-0">Pilih site yang berbeda untuk mengaktifkan tombol simpan.</p>

            <div class="flex justify-end gap-2 pt-2 border-t border-gray-100">
                <button type="button" onclick="window.tutupModal('modal-ubah-site')" class="px-3.5 py-1.5 text-xs text-gray-600 bg-white border border-gray-300 rounded font-semibold hover:bg-gray-100 transition shadow-3xs cursor-pointer">
                    Batal
                </button>
                <button type="button" id="btn-submit-ubah-site" onclick="window.konfirmasiSubmitUbahSite()" disabled
                        class="px-4 py-1.5 bg-[#1ab394] text-white rounded font-bold text-xs shadow-xs transition border-0 disabled:opacity-40 disabled:cursor-not-allowed cursor-pointer">
                    Simpan Site
                </button>
            </div>
        </form>
    </div>
</div>

{{-- ════════════════════════════════════════════════════════
4. MODAL PENGEMBALIAN PERANGKAT
════════════════════════════════════════════════════════ --}}
<div id="modal-pengembalian-simple" class="fixed inset-0 bg-black/60 z-[120] flex items-center justify-center hidden backdrop-blur-xs p-4 animate-fadeIn">
    <div class="bg-white rounded-xl shadow-2xl w-full max-w-md overflow-hidden border border-gray-200 flex flex-col max-h-[90vh]">
        <div class="bg-gradient-to-r from-[#1ab394] to-[#138e75] px-5 py-3.5 text-white font-bold text-xs uppercase flex justify-between items-center shrink-0">
            <span class="flex items-center gap-2">
                <i class="fa fa-reply"></i> Pulangkan Perangkat: <span id="ret-no-aset" class="font-mono text-emerald-100"></span>
            </span>
            <button type="button" onclick="window.tutupModal('modal-pengembalian-simple')" class="text-white text-lg font-light bg-transparent border-0 cursor-pointer outline-none leading-none">&times;</button>
        </div>

        <form id="form-action-pengembalian" method="POST" enctype="multipart/form-data" class="p-5 space-y-4 m-0 text-xs bg-white">
            @csrf
            <div>
                <label class="block font-bold text-gray-700 uppercase text-[10px] mb-1">
                    Foto Bukti Pengembalian
                    <span class="text-gray-400 font-normal normal-case">(opsional, maks. 10MB)</span>
                </label>
                <input type="file" name="foto_pengembalian" accept="image/*" class="w-full border border-gray-300 p-1.5 rounded bg-white text-xs cursor-pointer text-gray-700">
            </div>
            <div>
                <label class="block font-bold text-gray-700 uppercase text-[10px] mb-1">Catatan Kondisi Unit Saat Kembali</label>
                <textarea name="keterangan_pengembalian" rows="3" class="w-full border border-gray-300 p-2 rounded bg-white text-xs focus:outline-none focus:border-[#1ab394]" placeholder="Catatan fisik perangkat saat kembali (kelengkapan charger, adaptor, bodi, tas)..."></textarea>
            </div>
        </form>

        <div class="bg-gray-50 border-t border-gray-100 px-5 py-3 flex justify-end gap-2 shrink-0">
            <button type="button" onclick="window.tutupModal('modal-pengembalian-simple')" class="px-3.5 py-1.5 text-xs text-gray-600 bg-white border border-gray-300 rounded font-semibold hover:bg-gray-100 transition shadow-3xs cursor-pointer">
                Batal
            </button>
            <button type="button" onclick="window.konfirmasiSubmitPengembalian()" class="px-4 py-1.5 bg-[#1ab394] hover:bg-[#18a689] text-white rounded font-bold text-xs cursor-pointer shadow-xs transition border-0 flex items-center gap-1">
                <i class="fa fa-check"></i> Simpan &amp; Pulangkan
            </button>
        </div>
    </div>
</div>

{{-- ════════════════════════════════════════════════════════
5. MODAL LOG RIWAYAT & AUDIT TRAIL
════════════════════════════════════════════════════════ --}}
<div id="modal-histori" class="fixed inset-0 bg-black/60 z-[120] flex items-center justify-center hidden backdrop-blur-sm p-4 overflow-y-auto animate-fadeIn">
    <div class="bg-white rounded shadow-2xl w-full max-w-lg overflow-hidden border border-gray-200 animate-fadeIn max-h-[90vh] flex flex-col">
        <div class="bg-[#1ab394] px-4 py-3 text-white flex justify-between items-center shrink-0">
            <h4 class="font-bold text-xs uppercase m-0 tracking-wide flex items-center gap-2">
                <i class="fa fa-clock-o"></i> Histori &amp; Ringkasan Perangkat
            </h4>
            <button type="button" onclick="window.tutupModal('modal-histori')" class="text-white text-xl font-light bg-transparent border-0 cursor-pointer outline-none">&times;</button>
        </div>
        <div class="p-6 space-y-6 bg-[#f8f8f9] overflow-y-auto flex-1 custom-scroll">
            <div>
                <h5 class="text-[11px] font-bold text-[#1ab394] uppercase tracking-wider mb-2 border-b border-gray-200 pb-1.5 flex items-center gap-1.5">
                    <i class="fa fa-cube"></i> Ringkasan Identitas &amp; Spesifikasi
                </h5>
                <div id="histori-spek-content" class="bg-white border border-gray-200 rounded p-4 text-xs text-gray-600 space-y-1.5 shadow-sm">
                    <div class="text-center py-3 text-gray-400 italic text-xs">
                        <i class="fa fa-spinner fa-spin mr-1"></i> Memuat ringkasan unit...
                    </div>
                </div>
            </div>
            <div>
                <h5 class="text-[11px] font-bold text-[#1ab394] uppercase tracking-wider mb-2 border-b border-gray-200 pb-1.5 flex items-center gap-1.5">
                    <i class="fa fa-list-ol"></i> Activity Log
                </h5>
                <div class="max-h-[250px] overflow-y-auto pr-1">
                    <ul id="histori-timeline" class="relative border-l-[3px] border-gray-200 list-none p-0 pl-5 my-2 space-y-6 text-xs text-[#676a6c] ml-2">
                        <li class="text-gray-400 italic">Memuat kronologi aktivitas...</li>
                    </ul>
                </div>
            </div>
        </div>
        <div class="flex justify-end bg-white px-5 py-3 border-t border-gray-100 shrink-0">
            <button type="button" onclick="window.tutupModal('modal-histori')" class="px-5 py-2 text-xs text-gray-600 bg-white border border-gray-300 rounded cursor-pointer font-bold shadow-sm hover:bg-gray-50 transition">
                Tutup Log
            </button>
        </div>
    </div>
</div>

{{-- ════════════════════════════════════════════════════════
6. MODAL ZOOM FOTO & MODAL QR
════════════════════════════════════════════════════════ --}}
<div id="qr-zoom-modal" class="fixed inset-0 bg-black/80 z-[140] flex items-center justify-center hidden backdrop-blur-xs p-4" onclick="window.tutupModal('qr-zoom-modal')">
    <div class="bg-white rounded-2xl shadow-2xl max-w-sm w-full p-5 text-center" onclick="event.stopPropagation()">
        <h3 class="text-xs font-black text-gray-700 uppercase tracking-widest text-center m-0 mb-4">DOKUMENTASI FOTO</h3>
        <div class="bg-[#f8fafc] border border-gray-100 rounded-xl p-2 mb-4">
            <img id="qr-zoom-img" src="" class="max-h-72 max-w-full object-contain mx-auto rounded-lg">
        </div>
        <button type="button" onclick="window.tutupModal('qr-zoom-modal')" class="w-full py-2 bg-gray-100 hover:bg-gray-200 text-gray-800 rounded-lg text-xs font-bold border-0 cursor-pointer transition shadow-3xs">Tutup Tampilan</button>
    </div>
</div>

<div id="modal-qr-preview" class="fixed inset-0 bg-black/60 z-[130] flex items-center justify-center hidden backdrop-blur-xs p-4" onclick="window.tutupModalQr()">
    <div class="bg-white rounded-2xl shadow-2xl w-full max-w-[340px] overflow-hidden border border-gray-100 p-6 flex flex-col items-center animate-fadeIn" onclick="event.stopPropagation()">
        <h3 class="text-xs font-black text-gray-700 uppercase tracking-widest text-center m-0 mb-4">PRATINJAU MEDIA</h3>
        <div class="w-full bg-[#f8fafc] border border-gray-100 rounded-2xl p-4 flex items-center justify-center mb-4 shadow-inner">
            <img id="img-qr-target" src="" alt="QR Code" class="w-[200px] h-[200px] object-contain block">
        </div>
        <div class="w-full bg-[#f8fafc] border border-gray-100 rounded-lg py-2 px-3 text-center mb-3">
            <span class="text-[11px] font-mono font-bold text-gray-700 break-all leading-tight" id="qr-modal-nomor-it">Nomor IT: —</span>
        </div>
        <button type="button" onclick="window.tutupModalQr()" class="w-full py-2 bg-gray-100 hover:bg-gray-200 text-gray-800 rounded-lg text-xs font-bold transition border-0 cursor-pointer text-center shadow-3xs">Tutup Tampilan</button>
    </div>
</div>

{{-- ════════════════════════════════════════════════════════
7. MODAL KONFIRMASI TINDAKAN LENGKAP
════════════════════════════════════════════════════════ --}}
<div id="modal-lending-confirm" class="fixed inset-0 bg-black/60 z-[150] flex items-center justify-center hidden backdrop-blur-xs p-4 animate-fadeIn">
    <div class="bg-white rounded-xl shadow-2xl w-full max-w-md overflow-hidden border border-gray-200" onclick="event.stopPropagation()">
        <div id="lconfirm-header" class="bg-red-600 px-5 py-3 text-white font-bold text-xs uppercase flex items-center justify-between transition-colors">
            <span class="flex items-center gap-2">
                <i id="lconfirm-header-icon" class="fa fa-exclamation-triangle"></i>
                <span id="lconfirm-header-title">Konfirmasi Tindakan</span>
            </span>
            <button type="button" onclick="window.tutupLendingConfirm()" class="text-white text-lg font-light bg-transparent border-0 cursor-pointer outline-none leading-none">&times;</button>
        </div>

        <div class="p-5 text-xs text-gray-700 space-y-3 bg-white">
            <div class="flex items-start gap-3">
                <div id="lconfirm-icon-box" class="w-10 h-10 rounded-full bg-red-100 text-red-600 flex items-center justify-center shrink-0 text-lg transition-colors">
                    <i id="lconfirm-body-icon" class="fa fa-trash"></i>
                </div>
                <div>
                    <h4 id="lconfirm-title" class="font-bold text-sm text-gray-800 m-0">Apakah Anda Yakin?</h4>
                    <p id="lconfirm-message" class="text-gray-500 text-xs mt-1 m-0 leading-relaxed">
                        Tindakan ini akan diproses ke dalam database sistem.
                    </p>
                </div>
            </div>

            <ul id="lconfirm-details" class="hidden m-0 pl-4 space-y-1 text-[11px] leading-relaxed text-gray-600 list-disc bg-gray-50 border border-gray-200 rounded p-2.5"></ul>

            <div id="lconfirm-alert-box" class="bg-amber-50 border border-amber-200 p-2.5 rounded text-amber-800 text-[11px] leading-relaxed flex items-start gap-2">
                <i class="fa fa-warning mt-0.5 text-amber-600 shrink-0"></i>
                <span id="lconfirm-note">Tindakan ini akan dicatat ke Activity Audit Trail sistem.</span>
            </div>
        </div>

        <div class="px-5 py-3 bg-gray-50 border-t border-gray-100 flex justify-end gap-2">
            <button type="button" onclick="window.tutupLendingConfirm()" class="px-3.5 py-1.5 text-xs text-gray-600 bg-white border border-gray-300 rounded font-semibold hover:bg-gray-100 transition shadow-3xs cursor-pointer">
                Batal
            </button>
            <button type="button" id="btn-lconfirm-execute" class="px-4 py-1.5 bg-red-600 hover:bg-red-700 text-white rounded font-bold text-xs cursor-pointer shadow-3xs transition border-0">
                Lanjutkan
            </button>
        </div>
    </div>
</div>

<script>
const masterDeptData = @json($masterDepartemen);

// Pool Unit Ready Lending untuk Live Search Cepat
var poolLendingReady = [
    @foreach($readyUnits as $u)
    {
        id: {{ $u->id }},
        site: @json(strtolower(trim((string) ($u->site ?? 'unlabeled')))),
        kategori_perangkat: @json(strtolower(trim((string) ($u->kategori_perangkat ?? 'laptop')))),
        hostname: @json($u->hostname ?? '—'),
        nama: @json(trim(($u->brand ?? '') . ' ' . ($u->tipe ?? 'Unit'))),
        no_aset: @json($u->no_aset ?? '—'),
        no_sap: @json($u->no_sap ?? '—'),
        rfid_code: @json($u->rfid_code ?: ($u->no_aset ?: '—')),
        nomor_garansi: @json($u->nomor_garansi ?? '—'),
        processor: @json($u->processor ?? '—'),
        ram: @json($u->ram ?? '—'),
        storage: @json($u->storage ?? '—'),
        os: @json($u->os ?? '—')
    },
    @endforeach
];

let activeFormSiteFilter = 'semua';

window.filterFormSite = function(site) {
    activeFormSiteFilter = site;
    ['semua', 'factory', 'graha'].forEach(s => {
        const btn = document.getElementById('btn-fsite-' + s);
        if (!btn) return;
        if (s === site) {
            btn.className = 'px-2.5 py-1.5 rounded font-bold bg-[#1ab394] text-white border-0 cursor-pointer';
        } else {
            btn.className = 'px-2.5 py-1.5 rounded font-bold bg-gray-100 text-gray-700 border border-gray-300 cursor-pointer hover:bg-gray-200';
        }
    });
    const kw = document.getElementById('input-cari-nomor-lending')?.value || '';
    window.filterLendingUnitByNomor(kw);
};

window.filterLendingUnitByNomor = function(keyword) {
    const box = document.getElementById('box-hasil-cari-lending');
    if (!box) return;

    const q = String(keyword || '').trim().toLowerCase();

    const filtered = poolLendingReady.filter(function(item) {
        const siteMatch = (activeFormSiteFilter === 'semua' || item.site === activeFormSiteFilter);
        if (!siteMatch) return false;
        if (!q) return true;
        return (item.hostname && item.hostname.toLowerCase().includes(q)) ||
               (item.no_aset && item.no_aset.toLowerCase().includes(q)) ||
               (item.no_sap && item.no_sap.toLowerCase().includes(q)) ||
               (item.rfid_code && item.rfid_code.toLowerCase().includes(q)) ||
               (item.nama && item.nama.toLowerCase().includes(q));
    });

    if (filtered.length === 0) {
        box.innerHTML = '<div class="p-3 text-center text-xs text-gray-400 italic">Tidak ditemukan unit ready di pool lending yang cocok dengan pencarian / filter site.</div>';
        return;
    }

    box.innerHTML = filtered.map(function(item) {
        const siteLabel = item.site === 'unlabeled' ? 'NO SITE' : item.site.toUpperCase();
        const siteCls   = item.site === 'factory'
            ? 'bg-orange-100 text-orange-800 border-orange-200'
            : (item.site === 'graha' ? 'bg-blue-100 text-blue-800 border-blue-200' : 'bg-gray-100 text-gray-600 border-gray-200');
        const katCls    = item.kategori_perangkat === 'laptop'
            ? 'bg-blue-100 text-blue-700'
            : 'bg-emerald-100 text-emerald-700';

        return '<div class="p-2.5 hover:bg-emerald-50 cursor-pointer transition flex items-center justify-between gap-2" onclick="window.pilihUnitLending(' + item.id + ')">'
             + '  <div class="font-mono text-xs min-w-0">'
             + '    <div class="flex items-center gap-1.5 flex-wrap">'
             + '      <b class="text-emerald-700">' + escapeHtmlLending(item.hostname) + '</b>'
             + '      <span class="text-[9px] px-1.5 py-0.2 rounded font-bold border ' + siteCls + '">' + escapeHtmlLending(siteLabel) + '</span>'
             + '      <span class="text-[9px] uppercase px-1.5 py-0.2 rounded font-bold ' + katCls + '">' + escapeHtmlLending(item.kategori_perangkat) + '</span>'
             + '      <span class="text-gray-700 font-sans font-semibold">' + escapeHtmlLending(item.nama) + '</span>'
             + '    </div>'
             + '    <div class="text-[10px] text-gray-400 mt-0.5">Acc: ' + escapeHtmlLending(item.no_aset) + ' | SAP: ' + escapeHtmlLending(item.no_sap) + ' | QR: ' + escapeHtmlLending(item.rfid_code) + '</div>'
             + '  </div>'
             + '  <span class="px-2.5 py-1 bg-[#1ab394] text-white rounded text-[10px] font-bold shrink-0">Pilih &rarr;</span>'
             + '</div>';
    }).join('');
};

window.pilihUnitLending = function(id) {
    const unit = poolLendingReady.find(function(u) { return Number(u.id) === Number(id); });
    if (!unit) return;

    document.getElementById('selected-lending-unit-id').value = unit.id;
    document.getElementById('disp-lend-hostname').textContent = unit.hostname || '—';
    document.getElementById('disp-lend-nama').textContent     = unit.nama || '—';
    document.getElementById('disp-lend-site').textContent     = unit.site === 'unlabeled' ? 'NO SITE' : unit.site.toUpperCase();
    document.getElementById('disp-lend-kategori').textContent = unit.kategori_perangkat.toUpperCase();
    document.getElementById('disp-lend-no-aset').textContent  = unit.no_aset || '—';
    document.getElementById('disp-lend-sap').textContent      = unit.no_sap || '—';
    document.getElementById('disp-lend-qr').textContent       = unit.rfid_code || '—';
    document.getElementById('disp-lend-garansi').textContent  = unit.nomor_garansi || '—';
    document.getElementById('disp-lend-proc').textContent     = unit.processor || '—';
    document.getElementById('disp-lend-ram').textContent      = unit.ram || '—';
    document.getElementById('disp-lend-storage').textContent  = unit.storage || '—';
    document.getElementById('disp-lend-os').textContent       = unit.os || '—';

    document.getElementById('input-cari-nomor-lending').value = '';
    document.getElementById('box-hasil-cari-lending').classList.add('hidden');
    document.getElementById('card-lending-unit-terpilih').classList.remove('hidden');

    const section2 = document.getElementById('section-input-data-lending');
    if (section2) section2.classList.remove('opacity-50', 'pointer-events-none');

    const btnSubmit = document.getElementById('btn-submit-peminjaman');
    if (btnSubmit) btnSubmit.classList.remove('opacity-50', 'pointer-events-none');
};

window.resetPilihanUnitLending = function() {
    document.getElementById('selected-lending-unit-id').value = '';
    document.getElementById('card-lending-unit-terpilih').classList.add('hidden');
    const box = document.getElementById('box-hasil-cari-lending');
    if (box) {
        box.classList.remove('hidden');
        window.filterLendingUnitByNomor('');
    }

    const section2 = document.getElementById('section-input-data-lending');
    if (section2) section2.classList.add('opacity-50', 'pointer-events-none');

    const btnSubmit = document.getElementById('btn-submit-peminjaman');
    if (btnSubmit) btnSubmit.classList.add('opacity-50', 'pointer-events-none');
};

window.tambahkanUnitKeListModal = function(u) {
    poolLendingReady.unshift({
        id: u.id,
        site: String(u.site || 'unlabeled').toLowerCase(),
        kategori_perangkat: String(u.kategori_perangkat || 'laptop').toLowerCase(),
        hostname: u.hostname || '—',
        nama: ((u.brand || '') + ' ' + (u.tipe || 'Unit')).trim(),
        no_aset: u.no_aset || '—',
        no_sap: u.no_sap || '—',
        rfid_code: u.rfid_code || u.no_aset || '—',
        nomor_garansi: u.nomor_garansi || '—',
        processor: u.processor || '—',
        ram: u.ram || '—',
        storage: u.storage || '—',
        os: u.os || '—'
    });
    window.filterLendingUnitByNomor('');
};

window.hapusUnitDariPoolModal = function(id) {
    poolLendingReady = poolLendingReady.filter(u => Number(u.id) !== Number(id));
    if (Number(document.getElementById('selected-lending-unit-id')?.value) === Number(id)) {
        window.resetPilihanUnitLending();
    } else {
        window.filterLendingUnitByNomor('');
    }
};

const lendingComboboxLabels = {
    'lending-dept': 'Divisi',
    'lending-divisi': 'Departemen',
    'lending-lokasi': 'Lokasi Gedung'
};

function _lendNormalizeKey(str) {
    return String(str ?? '').replace(/\s+/g, ' ').trim().toLowerCase();
}

function _lendCleanSpaces(str) {
    return String(str ?? '').replace(/\s+/g, ' ').trim();
}

// ─── SILENT ANTI-DUPLIKAT & + KETIK BARU ───────────────────────
function cariLendingOpsiMasterCocok(fieldId, rawText) {
    const targetNorm = _lendNormalizeKey(rawText);
    if (!targetNorm) return null;

    const listWrapper = document.getElementById('list-options-' + fieldId);
    if (!listWrapper) return null;

    let found = null;
    listWrapper.querySelectorAll('.combobox-option').forEach(el => {
        if (found) return;
        const optVal   = el.getAttribute('data-value') || '';
        const optLabel = el.querySelector('span')?.textContent.trim() || optVal;
        if (_lendNormalizeKey(optVal) === targetNorm || _lendNormalizeKey(optLabel) === targetNorm) {
            found = { value: optVal, label: optLabel };
        }
    });
    return found;
}

window.syncLendingManualToHidden = function(fieldId, val) {
    const hiddenInput   = document.getElementById(fieldId);
    const cleaned       = _lendCleanSpaces(val);
    const matchedMaster = cariLendingOpsiMasterCocok(fieldId, cleaned);
    const finalValue    = matchedMaster ? matchedMaster.value : cleaned;

    if (hiddenInput) {
        hiddenInput.value = finalValue;
    }
};

window.toggleLendingInputManualField = function(fieldId) {
    const selectBox    = document.getElementById('select-box-' + fieldId);
    const inputManual  = document.getElementById('input-manual-' + fieldId);
    const toggleBtnTxt = document.getElementById('txt-toggle-' + fieldId);
    const hiddenInput  = document.getElementById(fieldId);

    if (!selectBox || !inputManual) return;

    const isManualCurrentlyHidden = inputManual.classList.contains('hidden');

    if (isManualCurrentlyHidden) {
        selectBox.classList.add('hidden');
        inputManual.classList.remove('hidden');
        inputManual.focus();
        if (toggleBtnTxt) toggleBtnTxt.innerText = '← Pilih Dari Master';

        if (hiddenInput) {
            window.syncLendingManualToHidden(fieldId, inputManual.value);
        }
    } else {
        const typedVal = _lendCleanSpaces(inputManual.value);
        if (typedVal !== '') {
            const matchedOpt = cariLendingOpsiMasterCocok(fieldId, typedVal);
            if (matchedOpt) {
                window.pilihLendingCombobox(fieldId, matchedOpt.value, matchedOpt.label);
                if (fieldId === 'lending-dept') window.updateDivisiOptions(matchedOpt.value);
            }
        }
        inputManual.classList.add('hidden');
        selectBox.classList.remove('hidden');
        if (toggleBtnTxt) toggleBtnTxt.innerText = '+ Ketik Baru';
    }
};

window.toggleLendingDivisiManualMode = function() {
    const inputMan = document.getElementById('input-manual-lending-dept');
    const isSwitchingToManual = inputMan && inputMan.classList.contains('hidden');

    window.toggleLendingInputManualField('lending-dept');

    if (isSwitchingToManual) {
        window.handleLendingDivisiManualTyping(inputMan.value);
    } else {
        const subInputManual = document.getElementById('input-manual-lending-divisi');
        const subSelectBox   = document.getElementById('select-box-lending-divisi');
        const toggleTxt      = document.getElementById('txt-toggle-lending-divisi');
        const starSub        = document.getElementById('star-lending-sub-dept');
        const subHidden      = document.getElementById('lending-divisi');

        if (subInputManual && !subInputManual.classList.contains('hidden')) {
            subInputManual.classList.add('hidden');
            subSelectBox.classList.remove('hidden');
            if (toggleTxt) toggleTxt.innerText = '+ Ketik Baru';
        }
        if (starSub) starSub.classList.remove('hidden');
        if (subInputManual) subInputManual.required = false;
        if (subHidden) subHidden.required = true;

        const currentMasterDiv = document.getElementById('lending-dept')?.value || '';
        window.updateDivisiOptions(currentMasterDiv);
    }
};

window.handleLendingDivisiManualTyping = function(divisiVal) {
    window.syncLendingManualToHidden('lending-dept', divisiVal);

    const subInputManual = document.getElementById('input-manual-lending-divisi');
    const subSelectBox   = document.getElementById('select-box-lending-divisi');
    const toggleTxt      = document.getElementById('txt-toggle-lending-divisi');
    const starSub        = document.getElementById('star-lending-sub-dept');
    const subHidden      = document.getElementById('lending-divisi');

    if (_lendCleanSpaces(divisiVal) !== '') {
        if (subInputManual && subInputManual.classList.contains('hidden')) {
            subSelectBox.classList.add('hidden');
            subInputManual.classList.remove('hidden');
            if (toggleTxt) toggleTxt.innerText = '← Pilih Dari Master';
        }
        if (starSub) starSub.classList.remove('hidden');
        if (subInputManual) subInputManual.required = true;
        if (subHidden) {
            subHidden.required = true;
            window.syncLendingManualToHidden('lending-divisi', subInputManual.value);
        }
    }
};

window.toggleLendingSubDeptManualWithGuard = function() {
    const currentDivisi = document.getElementById('lending-dept')?.value || '';
    if (!_lendCleanSpaces(currentDivisi)) {
        window.showLendingToast('warning', 'Harap pilih atau ketik Divisi terlebih dahulu sebelum menambahkan Departemen turunan.');
        return;
    }
    window.toggleLendingInputManualField('lending-divisi');
};

function resetAllLendingManualFields() {
    document.querySelectorAll('#modal-request-peminjaman [id^="input-manual-"]').forEach(inp => {
        inp.value = '';
        inp.classList.add('hidden');
        inp.required = false;
    });
    document.querySelectorAll('#modal-request-peminjaman [id^="select-box-"]').forEach(box => {
        box.classList.remove('hidden');
    });
    document.querySelectorAll('#modal-request-peminjaman [id^="txt-toggle-"]').forEach(txt => {
        txt.innerText = '+ Ketik Baru';
    });
}

// ─── ENGINE SEARCHABLE COMBOBOX ────────────────────────────────
window.toggleLendingCombobox = function(fieldId, forceOpen = null) {
    const menu        = document.getElementById('menu-combobox-' + fieldId);
    const arrow       = document.getElementById('arrow-' + fieldId);
    const searchInput = document.getElementById('search-input-' + fieldId);
    const wrapper     = document.getElementById('combobox-wrapper-' + fieldId);
    if (!menu) return;

    const isOpen = forceOpen !== null ? forceOpen : menu.classList.contains('hidden');

    document.querySelectorAll('#modal-request-peminjaman [id^="menu-combobox-"]').forEach(m => {
        if (m.id !== 'menu-combobox-' + fieldId) {
            m.classList.add('hidden');
            const otherId      = m.id.replace('menu-combobox-', '');
            const otherArrow   = document.getElementById('arrow-' + otherId);
            const otherWrapper = document.getElementById('combobox-wrapper-' + otherId);
            if (otherArrow) otherArrow.classList.remove('rotate-180');
            if (otherWrapper) otherWrapper.classList.remove('z-50');
        }
    });

    if (isOpen) {
        menu.classList.remove('hidden');
        if (arrow) arrow.classList.add('rotate-180');
        if (wrapper) wrapper.classList.add('z-50');
        if (searchInput) {
            searchInput.value = '';
            window.filterLendingComboboxOptions(fieldId, '');
            setTimeout(() => searchInput.focus(), 60);
        }
    } else {
        menu.classList.add('hidden');
        if (arrow) arrow.classList.remove('rotate-180');
        if (wrapper) wrapper.classList.remove('z-50');
    }
};

window.filterLendingComboboxOptions = function(fieldId, query) {
    const q       = query.trim().toLowerCase();
    const wrapper = document.getElementById('list-options-' + fieldId);
    if (!wrapper) return;

    const items       = wrapper.querySelectorAll('.combobox-option');
    const emptyNotice = wrapper.querySelector('.empty-search-notice');
    let visibleCount  = 0;

    items.forEach(el => {
        const dataVal = el.getAttribute('data-search') || '';
        if (dataVal.includes(q)) {
            el.classList.remove('hidden');
            visibleCount++;
        } else {
            el.classList.add('hidden');
        }
    });

    if (emptyNotice) {
        emptyNotice.classList[visibleCount === 0 ? 'remove' : 'add']('hidden');
    }
};

window.pilihLendingCombobox = function(fieldId, value, displayLabel) {
    const inputHidden  = document.getElementById(fieldId);
    const labelDisplay = document.getElementById('label-select-' + fieldId);
    const btnSelect    = document.getElementById('btn-select-' + fieldId);
    const defaultName  = lendingComboboxLabels[fieldId] || fieldId;

    if (inputHidden) {
        inputHidden.value = value;
        inputHidden.dispatchEvent(new Event('change'));
    }
    if (btnSelect) {
        btnSelect.classList.remove('!border-red-500', '!bg-red-50/50');
    }
    if (labelDisplay) {
        labelDisplay.textContent = displayLabel || ('-- Pilih ' + defaultName + ' --');
        if (value) {
            labelDisplay.classList.add('font-semibold', 'text-gray-900');
        } else {
            labelDisplay.classList.remove('font-semibold', 'text-gray-900');
        }
    }

    const wrapper = document.getElementById('list-options-' + fieldId);
    if (wrapper) {
        wrapper.querySelectorAll('.combobox-option').forEach(el => {
            const isMatch = el.getAttribute('data-value') === String(value);
            const icon    = el.querySelector('.check-icon');
            if (icon) icon.classList[isMatch ? 'remove' : 'add']('hidden');
            el.classList[isMatch ? 'add' : 'remove']('bg-emerald-50', 'text-[#1ab394]', 'font-bold');
        });
    }

    window.toggleLendingCombobox(fieldId, false);
};

document.addEventListener('click', function(e) {
    if (!e.target.closest('.custom-combobox-wrapper')) {
        document.querySelectorAll('#modal-request-peminjaman [id^="menu-combobox-"]').forEach(m => m.classList.add('hidden'));
        document.querySelectorAll('#modal-request-peminjaman [id^="arrow-"]').forEach(a => a.classList.remove('rotate-180'));
        document.querySelectorAll('#modal-request-peminjaman .custom-combobox-wrapper').forEach(w => w.classList.remove('z-50'));
    }
});

window.updateDivisiOptions = function(inputDeptName) {
    const subListWrapper = document.getElementById('list-options-lending-divisi');
    const hiddenSub      = document.getElementById('lending-divisi');
    const starSub        = document.getElementById('star-lending-sub-dept');
    if (!subListWrapper) return;

    window.pilihLendingCombobox('lending-divisi', '', '-- Pilih Departemen --');
    subListWrapper.innerHTML = '';

    if (!inputDeptName) {
        subListWrapper.innerHTML = '<li class="p-3 text-center text-gray-400 italic text-xs placeholder-item">Pilih Divisi terlebih dahulu</li>';
        if (hiddenSub) hiddenSub.required = true;
        if (starSub) starSub.classList.remove('hidden');
        return;
    }

    const matched = masterDeptData.find(d => d.nama_departemen.toLowerCase() === inputDeptName.trim().toLowerCase());
    if (matched && matched.sub_departemen && matched.sub_departemen.length > 0) {
        if (hiddenSub) hiddenSub.required = true;
        if (starSub) starSub.classList.remove('hidden');

        matched.sub_departemen.forEach(sub => {
            const val = sub.nama_sub_departemen;
            const li = document.createElement('li');
            li.className = 'combobox-option px-2.5 py-1.5 rounded hover:bg-emerald-50 hover:text-[#1ab394] cursor-pointer flex justify-between items-center transition select-none';
            li.setAttribute('data-value', val);
            li.setAttribute('data-search', String(val).toLowerCase());
            li.onclick = function() { window.pilihLendingCombobox('lending-divisi', val, val); };
            li.innerHTML = `<span>${escapeHtmlLending(val)}</span><i class="fa fa-check text-emerald-600 text-xs hidden check-icon"></i>`;
            subListWrapper.appendChild(li);
        });

        const emptyLi = document.createElement('li');
        emptyLi.className = 'empty-search-notice p-3 text-center text-gray-400 italic text-xs hidden';
        emptyLi.textContent = 'Departemen tidak ditemukan';
        subListWrapper.appendChild(emptyLi);
    } else {
        if (hiddenSub) hiddenSub.required = false;
        if (starSub) starSub.classList.add('hidden');
        subListWrapper.innerHTML = '<li class="p-3 text-center text-gray-400 italic text-xs">Tidak ada departemen terdaftar (boleh diketik manual via + Ketik Baru)</li>';
    }
};

window.updatePilihanSite = function(siteVal) {
    document.getElementById('post-daftar-site').value = siteVal;
};

let currentUnitSite = '';

window.bukaModalUbahSite = function(id, hostname, currentSite) {
    document.getElementById('form-ubah-site').action = '{{ url("lending/unit-master/ubah-site") }}/' + id;
    document.getElementById('ubah-site-hostname').textContent = hostname;
    
    currentUnitSite = (currentSite || '').toLowerCase().trim();
    document.getElementById('ubah-site-current-label').textContent = currentUnitSite ? currentUnitSite.toUpperCase() : 'BELUM DILABELI';

    const radioGraha   = document.getElementById('radio-site-graha');
    const radioFactory = document.getElementById('radio-site-factory');

    if (currentUnitSite === 'graha') {
        radioGraha.checked = true;
    } else if (currentUnitSite === 'factory') {
        radioFactory.checked = true;
    } else {
        radioGraha.checked = false;
        radioFactory.checked = false;
    }

    window.cekPerubahanSite();
    window.bukaModal('modal-ubah-site');
};

window.cekPerubahanSite = function() {
    const selectedRadio = document.querySelector('input[name="site"]:checked');
    const btnSubmit = document.getElementById('btn-submit-ubah-site');
    const hintText  = document.getElementById('site-change-hint');

    if (!selectedRadio) {
        btnSubmit.disabled = true;
        btnSubmit.classList.add('disabled:opacity-40', 'disabled:cursor-not-allowed');
        hintText.innerHTML = '<span class="text-amber-600">Pilih salah satu site tujuan.</span>';
        return;
    }

    const newSiteVal = selectedRadio.value.toLowerCase().trim();

    if (newSiteVal === currentUnitSite) {
        btnSubmit.disabled = true;
        btnSubmit.classList.add('disabled:opacity-40', 'disabled:cursor-not-allowed');
        hintText.innerHTML = '<span class="text-gray-400">Unit sudah berada di site ini. Pilih site lain untuk mengubah.</span>';
    } else {
        btnSubmit.disabled = false;
        btnSubmit.classList.remove('disabled:opacity-40', 'disabled:cursor-not-allowed');
        const labelAsal = currentUnitSite ? currentUnitSite.toUpperCase() : 'BELUM DILABELI';
        hintText.innerHTML = `<span class="text-emerald-700 font-semibold font-mono"><i class="fa fa-arrow-right"></i> Ubah ${labelAsal} &rarr; ${newSiteVal.toUpperCase()}</span>`;
    }
};

window.konfirmasiSubmitUbahSite = function() {
    const selectedRadio = document.querySelector('input[name="site"]:checked');
    if (!selectedRadio) return;

    const hostname  = document.getElementById('ubah-site-hostname').textContent.trim();
    const labelAsal = currentUnitSite ? currentUnitSite.toUpperCase() : 'BELUM DILABELI';
    const labelBaru = selectedRadio.value.toUpperCase();

    window.bukaKonfirmasiLending({
        tipe: 'warning',
        judul: 'Konfirmasi Ubah Site Unit',
        pesan: `Pindahkan label penempatan unit <b>${escapeHtmlLending(hostname)}</b> dari <b>${labelAsal}</b> ke <b>${labelBaru}</b>?`,
        rincian: [
            `Site lama: ${labelAsal} → Site baru: ${labelBaru}.`,
            'Unit hanya akan muncul pada filter site yang baru saat proses peminjaman.',
            'Perubahan label site dicatat ke Activity Log atas nama Anda.'
        ],
        catatan: 'Pastikan fisik unit memang ditempatkan di lokasi site yang dipilih.',
        teksTombol: 'Ya, Simpan Perubahan Site',
        onConfirm: () => document.getElementById('form-ubah-site').submit()
    });
};

window.hitungBatasJatuhTempo = function() {
    const tglMulaiEl   = document.getElementById('lending-tanggal-mulai');
    const tglSelesaiEl = document.getElementById('lending-tanggal-selesai');

    if (!tglMulaiEl.value) return;

    const tglMulai = new Date(tglMulaiEl.value);
    const maxTgl = new Date(tglMulai);
    maxTgl.setDate(maxTgl.getDate() + 30);

    const minDateStr = tglMulai.toISOString().split('T')[0];
    const maxDateStr = maxTgl.toISOString().split('T')[0];

    tglSelesaiEl.setAttribute('min', minDateStr);
    tglSelesaiEl.setAttribute('max', maxDateStr);

    window.validasiMaksimal30Hari();
};

window.validasiMaksimal30Hari = function() {
    const tglMulaiEl   = document.getElementById('lending-tanggal-mulai');
    const tglSelesaiEl = document.getElementById('lending-tanggal-selesai');
    const warningEl    = document.getElementById('warning-durasi-hari');
    const infoEl       = document.getElementById('info-durasi-hari');

    if (!tglMulaiEl.value || !tglSelesaiEl.value) return true;

    const mulai   = new Date(tglMulaiEl.value);
    const selesai = new Date(tglSelesaiEl.value);
    const diffTime = selesai - mulai;
    const diffDays = Math.ceil(diffTime / (1000 * 60 * 60 * 24));

    if (diffDays < 0 || diffDays > 30) {
        warningEl.innerHTML = diffDays < 0
            ? '<i class="fa fa-exclamation-triangle"></i> Tanggal jatuh tempo tidak boleh sebelum tanggal mulai!'
            : `<i class="fa fa-exclamation-triangle"></i> Durasi (${diffDays} hari) melebihi batas maksimal 30 hari!`;
        warningEl.classList.remove('hidden');
        if (infoEl) infoEl.classList.add('hidden');
        tglSelesaiEl.classList.add('border-red-500', 'bg-red-50');
        return false;
    } else {
        warningEl.classList.add('hidden');
        if (infoEl) {
            infoEl.classList.remove('hidden');
            infoEl.innerHTML = diffDays === 0
                ? '<i class="fa fa-clock-o text-amber-600"></i> <span class="text-amber-700">Peminjaman harian (kembali di hari yang sama / 0 hari)</span>'
                : `<i class="fa fa-check-circle"></i> Durasi peminjaman: <b>${diffDays} hari</b>`;
        }
        tglSelesaiEl.classList.remove('border-red-500', 'bg-red-50');
        return true;
    }
};

document.addEventListener('DOMContentLoaded', function() {
    window.hitungBatasJatuhTempo();
});

window.bukaModal = function(id) {
    var el = document.getElementById(id);
    if (el) {
        el.classList.remove('hidden');
        document.body.style.overflow = 'hidden';
    }
};

window.tutupModal = function(id) {
    var el = document.getElementById(id);
    if (el) {
        el.classList.add('hidden');
        document.body.style.overflow = '';
    }
};

let callbackLendingConfirm = null;

window.bukaKonfirmasiLending = function({
    tipe = 'primary',
    judul = 'Konfirmasi Tindakan',
    pesan = '',
    rincian = [],
    catatan = 'Pastikan data yang Anda proses sudah sesuai SOP.',
    teksTombol = 'Lanjutkan',
    onConfirm = () => {}
}) {
    const headerEl    = document.getElementById('lconfirm-header');
    const headerTitle = document.getElementById('lconfirm-header-title');
    const headerIcon  = document.getElementById('lconfirm-header-icon');
    const iconBox     = document.getElementById('lconfirm-icon-box');
    const bodyIcon    = document.getElementById('lconfirm-body-icon');
    const titleEl     = document.getElementById('lconfirm-title');
    const msgEl       = document.getElementById('lconfirm-message');
    const detailsEl   = document.getElementById('lconfirm-details');
    const noteEl      = document.getElementById('lconfirm-note');
    const alertBox    = document.getElementById('lconfirm-alert-box');
    const btnExecute  = document.getElementById('btn-lconfirm-execute');
    const modal       = document.getElementById('modal-lending-confirm');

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
        headerIcon.className = 'fa fa-check-circle';
        iconBox.className = 'w-10 h-10 rounded-full bg-emerald-100 text-[#1ab394] flex items-center justify-center shrink-0 text-lg';
        bodyIcon.className = 'fa fa-check';
        alertBox.className = 'bg-emerald-50 border border-emerald-200 p-2.5 rounded text-emerald-800 text-[11px] leading-relaxed flex items-start gap-2';
        btnExecute.className = 'px-4 py-1.5 bg-[#1ab394] hover:bg-[#18a689] text-white rounded font-bold text-xs cursor-pointer shadow-3xs transition border-0';
    }

    headerTitle.textContent = judul;
    titleEl.textContent     = judul;
    msgEl.innerHTML         = pesan;
    noteEl.textContent      = catatan;
    btnExecute.textContent  = teksTombol;

    if (detailsEl) {
        if (Array.isArray(rincian) && rincian.length > 0) {
            detailsEl.innerHTML = rincian.map(r => `<li>${escapeHtmlLending(r)}</li>`).join('');
            detailsEl.classList.remove('hidden');
        } else {
            detailsEl.innerHTML = '';
            detailsEl.classList.add('hidden');
        }
    }

    callbackLendingConfirm = onConfirm;

    modal.classList.remove('hidden');
    document.body.style.overflow = 'hidden';
};

window.tutupLendingConfirm = function() {
    const modal = document.getElementById('modal-lending-confirm');
    if (modal) modal.classList.add('hidden');
    const anyParentOpen = ['modal-request-peminjaman', 'modal-daftarkan-unit', 'modal-ubah-site', 'modal-pengembalian-simple']
        .some(id => {
            const el = document.getElementById(id);
            return el && !el.classList.contains('hidden');
        });
    document.body.style.overflow = anyParentOpen ? 'hidden' : '';
    callbackLendingConfirm = null;
};

document.getElementById('btn-lconfirm-execute').addEventListener('click', function() {
    if (typeof callbackLendingConfirm === 'function') {
        const fn = callbackLendingConfirm;
        window.tutupLendingConfirm();
        fn();
    }
});

window.bukaModalQr = function(url, nomorIt) {
    document.getElementById('img-qr-target').src = url;
    document.getElementById('qr-modal-nomor-it').textContent = 'Nomor IT: ' + (nomorIt || '—');
    document.getElementById('modal-qr-preview').classList.remove('hidden');
    document.body.style.overflow = 'hidden';
};

window.tutupModalQr = function() {
    document.getElementById('modal-qr-preview').classList.add('hidden');
    document.body.style.overflow = '';
};

window.bukaModalDaftarkanUnit = function() {
    const input = document.getElementById('input-cari-pool');
    input.value = '';
    window.bukaModal('modal-daftarkan-unit');
    window.muatLiveSearchPool('');
    setTimeout(() => { input.focus(); }, 150);
};

let timerPoolSearch = null;
const inputSearchPool = document.getElementById('input-cari-pool');
const boxHasilPool    = document.getElementById('hasil-cari-pool-box');
const spinnerPool     = document.getElementById('spinner-pool-search');

inputSearchPool.addEventListener('input', function() {
    clearTimeout(timerPoolSearch);
    const q = this.value.trim();

    if (q.length < 2 && q.length > 0) {
        boxHasilPool.innerHTML = `
            <div class="p-6 text-xs text-gray-400 italic text-center">
                <i class="fa fa-barcode text-base text-gray-300 block mb-1"></i>
                Ketik minimal 2 karakter untuk mencari unit laptop/PC yang siap dipinjamkan...
            </div>`;
        return;
    }

    spinnerPool.classList.remove('hidden');
    timerPoolSearch = setTimeout(() => {
        window.muatLiveSearchPool(q);
    }, 250);
});

window.muatLiveSearchPool = function(q) {
    fetch(`{{ route('lending.unit.cari_pool') }}?q=${encodeURIComponent(q)}`)
        .then(r => r.json())
        .then(data => {
            spinnerPool.classList.add('hidden');
            if (!data || data.length === 0) {
                boxHasilPool.innerHTML = `
                    <div class="p-6 text-xs text-gray-400 italic text-center">
                        <i class="fa fa-info-circle text-base text-gray-300 block mb-1"></i>
                        Tidak ditemukan unit Laptop/PC berstatus ready yang cocok di master aset.
                    </div>`;
            } else {
                boxHasilPool.innerHTML = data.map(item => {
                    const perluHostname = item.perlu_hostname || !item.hostname;

                    const hostHtml = perluHostname
                        ? `<span class="bg-red-100 text-red-700 border border-red-200 px-1.5 py-0.5 rounded text-[9px] font-bold uppercase tracking-wider flex items-center gap-1">
                               <i class="fa fa-exclamation-triangle"></i> Belum ada hostname
                           </span>`
                        : `<span class="font-bold text-xs text-emerald-800 break-all leading-tight">${item.hostname}</span>`;

                    const btnActionHtml = perluHostname
                        ? `<div class="text-right shrink-0">
                               <button type="button" disabled
                                       class="bg-gray-100 border border-gray-300 text-gray-400 text-[10px] font-bold px-3 py-1.5 rounded cursor-not-allowed opacity-60 flex items-center gap-1 shadow-none">
                                   <i class="fa fa-lock"></i> Kunci &rarr;
                               </button>
                               <span class="block text-[9px] text-red-500 font-sans font-semibold mt-1">Minta Tim membuat hostname dulu</span>
                           </div>`
                        : `<button type="button"
                                   onclick="window.konfirmasiDaftarkanUnitDirect('${item.id}', '${item.hostname}', '${item.kategori_perangkat}', '${item.brand} ${item.tipe}')"
                                   class="bg-[#1ab394] group-hover:bg-[#18a689] text-white text-[10px] font-bold px-3 py-1.5 rounded shadow-3xs shrink-0 flex items-center gap-1 border-0 cursor-pointer transition">
                               <i class="fa fa-lock"></i> Kunci &rarr;
                           </button>`;

                    return `
                        <div class="p-3 hover:bg-emerald-50/70 transition flex items-center justify-between group ${perluHostname ? 'bg-red-50/20' : ''}">
                            <div class="min-w-0 pr-3 font-mono">
                                <div class="flex items-center gap-1.5 flex-wrap">
                                    ${hostHtml}
                                    <span class="text-[9px] uppercase px-1.5 py-0.2 rounded font-bold ${item.kategori_perangkat === 'laptop' ? 'bg-blue-100 text-blue-700' : 'bg-emerald-100 text-emerald-700'}">${item.kategori_perangkat}</span>
                                </div>
                                <div class="text-[11px] text-gray-800 font-semibold mt-0.5 font-sans truncate">
                                    ${item.brand} ${item.tipe}
                                </div>
                                <div class="text-[10px] text-gray-500 mt-1 space-y-0.5">
                                    <div>Acc: <b>${item.no_aset}</b> &bull; SAP: <b>${item.no_sap}</b></div>
                                    <div class="text-blue-600">${item.processor} &bull; RAM: ${item.ram} &bull; ${item.storage}</div>
                                </div>
                            </div>
                            ${btnActionHtml}
                        </div>
                    `;
                }).join('');
            }
        })
        .catch(() => {
            spinnerPool.classList.add('hidden');
            window.showLendingToast('error', 'Gagal memuat daftar unit dari pool master aset.');
        });
};

window.konfirmasiDaftarkanUnitDirect = function(asetId, hostname, kategori, namaUnit) {
    const currentSite = document.getElementById('post-daftar-site').value;
    
    window.bukaKonfirmasiLending({
        tipe: 'warning',
        judul: 'Daftarkan & Kunci Unit ke Pool Lending',
        pesan: `Tarik dan kunci unit <b>${escapeHtmlLending(hostname)}</b> (${escapeHtmlLending(namaUnit)}) ke site <b>${currentSite.toUpperCase()}</b>?`,
        rincian: [
            `Site Penempatan: ${currentSite.toUpperCase()}.`,
            'Unit akan dikunci khusus untuk modul Peminjaman (Lending Pool) dan disembunyikan dari menu Distribusi Barang permanen.',
            'Untuk mengembalikan unit ke distribusi reguler, gunakan tombol "Lepas" pada tab Unit Terkunci.',
            'Tindakan dicatat ke Activity Log atas nama Anda.'
        ],
        catatan: 'Pastikan fisik unit dan hostname sudah sesuai sebelum dikunci.',
        teksTombol: 'Ya, Kunci Unit Sekarang',
        onConfirm: () => {
            const formData = new FormData();
            formData.append('_token', '{{ csrf_token() }}');
            formData.append('aset_id', asetId);
            formData.append('kategori_perangkat', kategori);
            formData.append('site', currentSite);

            fetch('{{ route("lending.unit.daftarkan") }}', {
                method: 'POST',
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json'
                },
                body: formData
            })
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    window.tambahkanUnitKeListModal(data.unit);
                    if (typeof window.tambahkanUnitKeTableMaster === 'function') {
                        window.tambahkanUnitKeTableMaster(data.unit);
                    }
                    const inputSearch = document.getElementById('input-cari-pool');
                    if (inputSearch) {
                        window.muatLiveSearchPool(inputSearch.value.trim());
                    }
                    window.tutupModal('modal-daftarkan-unit');
                    window.showLendingToast('success', data.message || `Unit [${hostname}] berhasil dikunci di Lending Pool.`);
                } else {
                    window.showLendingToast('error', data.message || 'Gagal mendaftarkan unit.');
                }
            })
            .catch(err => {
                console.error(err);
                window.showLendingToast('error', 'Terjadi kesalahan jaringan saat mengunci unit.');
            });
        }
    });
};

window.bukaModalRequestPeminjaman = function() {
    document.getElementById('form-modal-lending').reset();
    resetAllLendingManualFields();
    window.pilihLendingCombobox('lending-dept', '', '-- Pilih Divisi --');
    window.pilihLendingCombobox('lending-divisi', '', '-- Pilih Departemen --');
    window.pilihLendingCombobox('lending-lokasi', '', '-- Pilih Lokasi Gedung --');

    const cariInput = document.getElementById('input-cari-nomor-lending');
    if (cariInput) cariInput.value = '';
    activeFormSiteFilter = 'semua';
    ['semua', 'factory', 'graha'].forEach(s => {
        const btn = document.getElementById('btn-fsite-' + s);
        if (!btn) return;
        btn.className = (s === 'semua')
            ? 'px-2.5 py-1.5 rounded font-bold bg-[#1ab394] text-white border-0 cursor-pointer'
            : 'px-2.5 py-1.5 rounded font-bold bg-gray-100 text-gray-700 border border-gray-300 cursor-pointer hover:bg-gray-200';
    });

    window.resetPilihanUnitLending();
    window.hitungBatasJatuhTempo();
    window.bukaModal('modal-request-peminjaman');
    setTimeout(() => { if (cariInput) cariInput.focus(); }, 120);
};

window.konfirmasiSubmitPeminjaman = function() {
    const form = document.getElementById('form-modal-lending');
    const selectedUnitId = document.getElementById('selected-lending-unit-id')?.value || '';

    ['input-lending-nama-penerima', 'input-lending-deskripsi'].forEach(id => {
        const el = document.getElementById(id);
        if (el && el.value) el.value = _lendCleanSpaces(el.value);
    });

    if (!selectedUnitId) {
        window.showLendingToast('warning', 'Silakan pilih salah satu unit perangkat ready terlebih dahulu.');
        return;
    }

    const divisiVal = document.getElementById('lending-dept')?.value || '';
    const subDeptEl = document.getElementById('lending-divisi');
    const lokasiVal = document.getElementById('lending-lokasi')?.value || '';

    if (!divisiVal.trim()) {
        const btnDept = document.getElementById('btn-select-lending-dept');
        if (btnDept) btnDept.classList.add('!border-red-500', '!bg-red-50/50');
        window.showLendingToast('warning', 'Divisi peminjam wajib dipilih atau diketik.');
        return;
    }

    if (subDeptEl && subDeptEl.required && !subDeptEl.value.trim()) {
        const btnSub = document.getElementById('btn-select-lending-divisi');
        if (btnSub) btnSub.classList.add('!border-red-500', '!bg-red-50/50');
        window.showLendingToast('warning', 'Departemen peminjam wajib dipilih atau diketik.');
        return;
    }

    if (!lokasiVal.trim()) {
        const btnLok = document.getElementById('btn-select-lending-lokasi');
        if (btnLok) btnLok.classList.add('!border-red-500', '!bg-red-50/50');
        window.showLendingToast('warning', 'Lokasi Gedung / Ruang wajib dipilih atau diketik.');
        return;
    }

    if (!form.checkValidity()) {
        form.reportValidity();
        window.showLendingToast('warning', 'Mohon lengkapi semua kolom wajib yang ditandai bintang merah (*).');
        return;
    }

    if (!window.validasiMaksimal30Hari()) {
        window.showLendingToast('error', 'Durasi peminjaman unit dibatasi maksimal 30 hari kalender.');
        return;
    }

    const hostname = (document.getElementById('disp-lend-hostname')?.textContent || '—').trim();
    const peminjam = (document.getElementById('input-lending-nama-penerima')?.value || '—').trim();
    const subDeptV = subDeptEl?.value || '';
    const orgText  = subDeptV ? `${divisiVal} - ${subDeptV}` : divisiVal;
    const tglSls   = document.getElementById('lending-tanggal-selesai')?.value || '—';

    window.bukaKonfirmasiLending({
        tipe: 'primary',
        judul: 'Konfirmasi Penyerahan & Peminjaman Unit',
        pesan: `Serahkan unit <b>${escapeHtmlLending(hostname)}</b> kepada <b>${escapeHtmlLending(peminjam)}</b>?`,
        rincian: [
            `Unit: ${hostname} — Peminjam: ${peminjam} (${orgText}).`,
            `Lokasi Penempatan: ${lokasiVal} — Jatuh Tempo: ${tglSls} (Maks. 30 hari).`,
            'Status unit akan berubah menjadi DIPINJAM dan dikunci dari peminjaman lain.',
            'Data organisasi/lokasi baru (jika diketik manual) otomatis tersinkron ke Master Data dan Activity Log.'
        ],
        catatan: 'Pastikan kondisi fisik unit dan kelengkapannya telah diperiksa bersama peminjam.',
        teksTombol: 'Ya, Serahkan Unit',
        onConfirm: () => form.submit()
    });
};

window.bukaModalPengembalian = function(id, host) {
    document.getElementById('form-action-pengembalian').action = '{{ url("lending/pengembalian") }}/' + id;
    document.getElementById('ret-no-aset').textContent = host;
    window.bukaModal('modal-pengembalian-simple');
};

window.konfirmasiSubmitPengembalian = function() {
    const form = document.getElementById('form-action-pengembalian');
    if (!form.checkValidity()) {
        form.reportValidity();
        window.showLendingToast('warning', 'Periksa kembali input form pengembalian.');
        return;
    }
    const hostname = (document.getElementById('ret-no-aset')?.textContent || '—').trim();

    window.bukaKonfirmasiLending({
        tipe: 'primary',
        judul: 'Konfirmasi Pengembalian Perangkat',
        pesan: `Selesaikan peminjaman dan pulangkan unit <b>${escapeHtmlLending(hostname)}</b> ke Lending Pool?`,
        rincian: [
            `Unit ${hostname} akan berstatus DIKEMBALIKAN dan kembali READY di Lending Pool.`,
            'Unit siap digunakan kembali untuk peminjaman berikutnya.',
            'Riwayat pengembalian dicatat ke Activity Log atas nama Anda.'
        ],
        catatan: 'Pastikan kondisi fisik perangkat, charger, adaptor, dan tas telah diperiksa.',
        teksTombol: 'Ya, Selesaikan & Pulangkan',
        onConfirm: () => form.submit()
    });
};

function escapeHtmlLending(text) {
    if (!text) return '';
    return String(text).replace(/[&<>"']/g, m => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#039;'}[m]));
}

window.bukaModalHistori = function(id) {
    window.bukaModal('modal-histori');
    var spekBox     = document.getElementById('histori-spek-content');
    var timelineBox = document.getElementById('histori-timeline');

    spekBox.innerHTML     = '<div class="text-center py-4 text-gray-400 italic text-xs"><i class="fa fa-spinner fa-spin mr-1"></i> Memuat ringkasan unit...</div>';
    timelineBox.innerHTML = '<div class="text-center py-4 text-gray-400 italic text-xs"><i class="fa fa-spinner fa-spin mr-1"></i> Menarik kronologi alur...</div>';

    fetch('{{ url("lending/task-history") }}/' + id)
        .then(function(r) {
            if (!r.ok) throw new Error('HTTP ' + r.status);
            return r.json();
        })
        .then(function(data) {
            var aset = data.aset || {};
            var spek = data.spek_teknis || [];

            var siteBadge = aset.site === 'FACTORY'
                ? '<span class="bg-orange-100 text-orange-800 px-1.5 py-0.2 rounded font-bold text-[9px] border border-orange-200">FACTORY</span>'
                : (aset.site === 'GRAHA' ? '<span class="bg-blue-100 text-blue-800 px-1.5 py-0.2 rounded font-bold text-[9px] border border-blue-200">GRAHA</span>' : '<span class="bg-gray-100 text-gray-600 px-1.5 py-0.2 rounded font-bold text-[9px]">BELUM DILABELI</span>');

            var h = '<div class="grid grid-cols-2 gap-2 font-medium text-[11px] mb-3 font-mono">'
                + '<div><span class="text-gray-400 font-sans">No Accounting:</span> <b>' + escapeHtmlLending(aset.no_aset) + '</b></div>'
                + '<div><span class="text-gray-400 font-sans">No SAP:</span> <b>'         + escapeHtmlLending(aset.no_sap)  + '</b></div>'
                + '<div><span class="text-gray-400 font-sans">Nomor Garansi:</span> <b>' + escapeHtmlLending(aset.nomor_garansi) + '</b></div>'
                + '<div><span class="text-gray-400 font-sans">Nomor IT (QR):</span> <b class="text-emerald-700">' + escapeHtmlLending(aset.rfid_code) + '</b></div>'
                + '<div><span class="text-gray-400 font-sans">Kategori:</span> <b>'      + escapeHtmlLending(aset.jenis_alat) + '</b></div>'
                + '<div><span class="text-gray-400 font-sans">Site Penempatan:</span> ' + siteBadge + '</div>'
                + '<div><span class="text-gray-400 font-sans">PT Pemilik:</span> <b class="text-teal-700 font-sans">' + escapeHtmlLending(aset.pt_pemilik) + '</b></div>'
                + '</div>';

            h += '<div class="border-t border-gray-100 pt-2 mt-2 bg-emerald-50/50 p-2.5 rounded border border-emerald-200 text-[11px] space-y-1">'
                + '<div class="flex justify-between items-center"><span class="text-gray-500">Peminjam:</span> <strong class="text-gray-900 font-bold">' + escapeHtmlLending(aset.peminjam) + '</strong></div>'
                + '<div class="flex justify-between items-center"><span class="text-gray-500">Divisi (Dept) / Lokasi:</span> <span class="text-gray-800 font-medium">' + escapeHtmlLending(aset.departemen) + ' &bull; ' + escapeHtmlLending(aset.lokasi) + '</span></div>'
                + '<div class="flex justify-between items-center border-t border-emerald-200/60 pt-1 mt-1"><span class="text-emerald-700 font-bold"><i class="fa fa-user-circle mr-1"></i>Petugas Meminjamkan:</span> <strong class="text-emerald-900 font-bold uppercase font-mono">' + escapeHtmlLending(aset.admin_petugas) + '</strong></div>'
                + '</div>';

            if (spek && spek.length) {
                h += '<div class="border-t border-gray-100 pt-2 mt-2">'
                    + '<div class="text-[10px] font-bold text-gray-400 uppercase tracking-wide mb-1.5"><i class="fa fa-microchip mr-1"></i> Spesifikasi Teknis Hardware</div>'
                    + '<div class="grid grid-cols-2 gap-2 text-[11px] font-mono">';
                spek.forEach(function(s) {
                    h += '<div class="flex flex-col"><span class="text-gray-400 font-sans text-[10px]">' + escapeHtmlLending(s.label) + '</span><b class="text-gray-700 truncate">' + escapeHtmlLending(s.value) + '</b></div>';
                });
                h += '</div></div>';
            }

            spekBox.innerHTML = h;

            if (data.logs && data.logs.length) {
                timelineBox.innerHTML = data.logs.map(function(log) {
                    return '<li class="relative mb-5">'
                        + '<span class="absolute -left-[27px] top-1 bg-[#1ab394] w-2.5 h-2.5 rounded-full ring-4 ring-emerald-50"></span>'
                        + '<div class="text-[11px] flex justify-between items-center">'
                        +   '<b class="text-gray-700 uppercase font-mono text-[10px] tracking-wide">' + escapeHtmlLending(log.status_activity) + '</b>'
                        +   '<span class="text-gray-400 font-mono text-[10px]">' + escapeHtmlLending(log.formatted_time) + '</span>'
                        + '</div>'
                        + '<p class="m-0 text-gray-600 text-xs mt-0.5">Oleh: <strong class="text-gray-800">' + escapeHtmlLending(log.actor_name) + '</strong></p>'
                        + (log.notes ? '<div class="m-0 text-gray-600 text-[11px] mt-1 bg-white p-2.5 border border-gray-200 rounded leading-relaxed shadow-3xs font-sans">"' + escapeHtmlLending(log.notes) + '"</div>' : '')
                        + '</li>';
                }).join('');
            } else {
                timelineBox.innerHTML = '<li class="text-gray-400 italic text-center py-3 text-xs">Belum ada kronologi aktivitas tercatat.</li>';
            }
        })
        .catch(function(err) {
            spekBox.innerHTML     = '<div class="text-red-500 text-xs italic text-center py-2"><i class="fa fa-exclamation-circle"></i> Gagal memuat data spesifikasi.</div>';
            timelineBox.innerHTML = '<div class="text-red-500 text-xs italic text-center py-2"><i class="fa fa-times-circle"></i> Terjadi kendala saat memuat log aktivitas.</div>';
            window.showLendingToast('error', 'Gagal memuat detail riwayat transaksi.');
            console.error(err);
        });
};

window.showPhotoZoom = function(src) {
    document.getElementById('qr-zoom-img').src = src;
    window.bukaModal('qr-zoom-modal');
};

window.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') {
        window.tutupModal('modal-request-peminjaman');
        window.tutupModal('modal-daftarkan-unit');
        window.tutupModal('modal-ubah-site');
        window.tutupModal('modal-pengembalian-simple');
        window.tutupModal('modal-histori');
        window.tutupModal('qr-zoom-modal');
        window.tutupModalQr();
        window.tutupLendingConfirm();
    }
});
</script>