{{-- File: resources/views/perpindahan/modals.blade.php --}}

{{-- ══ MODAL 1: Log Histori Mutasi / Activity Log ══ --}}
<div id="modal-histori-kirim" class="fixed inset-0 bg-black/60 z-[90] flex items-center justify-center hidden backdrop-blur-xs p-4 overflow-y-auto">
    <div class="bg-white rounded-lg shadow-2xl w-full max-w-2xl overflow-hidden border border-gray-200 animate-fadeIn max-h-[92vh] flex flex-col">
        <div class="bg-white border-b border-[#e7eaec] px-5 py-3.5 flex justify-between items-center flex-shrink-0">
            <div class="flex items-center gap-2.5">
                <div class="w-8 h-8 rounded bg-[#f0fdf4] text-[#1ab394] border border-[#1ab394]/30 flex items-center justify-center">
                    <i class="fa fa-history text-base"></i>
                </div>
                <div>
                    <h4 class="font-bold text-xs uppercase text-gray-800 m-0">Activity Log &amp; Audit Trail Distribusi</h4>
                    <span class="text-[10px] text-gray-400 block mt-0.5">Jejak riwayat transaksi dan alur mutasi aset</span>
                </div>
            </div>
            <button type="button" onclick="tutupModalHistoriKirim()" class="text-gray-400 hover:text-gray-700 bg-transparent border-0 cursor-pointer text-xl font-light outline-none">&times;</button>
        </div>
        <div class="p-5 space-y-4 overflow-y-auto flex-1 bg-[#f3f3f4]">
            <div class="bg-white border border-[#e7eaec] rounded p-4 shadow-xs">
                <h5 class="text-[11px] font-bold text-gray-500 uppercase tracking-wider mb-2 flex items-center gap-1.5">
                    <i class="fa fa-cube text-[#1ab394]"></i> Identitas Administrasi Unit
                </h5>
                <div id="kirim-identitas-content" class="bg-gray-50 border border-gray-200 rounded p-3 text-xs text-gray-600">
                    <div class="text-center text-gray-400 italic"><i class="fa fa-spinner fa-spin mr-1"></i> Memuat...</div>
                </div>
            </div>

            <div id="wrap-kirim-spesifikasi" class="hidden bg-white border border-[#e7eaec] rounded p-4 shadow-xs">
                <h5 class="text-[11px] font-bold text-blue-500 uppercase tracking-wider mb-2 flex items-center gap-1.5">
                    <i class="fa fa-sliders text-blue-400"></i> Spesifikasi Teknis Lengkap
                </h5>
                <div id="kirim-spesifikasi-content" class="bg-blue-50/40 border border-blue-100 rounded p-3 text-xs text-gray-600"></div>
            </div>

            <div class="bg-white border border-[#e7eaec] rounded p-4 shadow-xs">
                <h5 class="text-[11px] font-bold text-gray-500 uppercase tracking-wider mb-2 flex items-center gap-1.5">
                    <i class="fa fa-list-ol text-gray-400"></i> Kronologi Alur Kerja (Audit Trail)
                </h5>
                <div class="max-h-[220px] overflow-y-auto pr-1">
                    <ul id="kirim-timeline" class="relative border-l border-gray-200 list-none p-0 pl-4 my-2 space-y-3.5 text-xs text-gray-600"></ul>
                </div>
            </div>
        </div>
        <div class="flex justify-end bg-white px-5 py-3 border-t border-[#e7eaec] flex-shrink-0">
            <button type="button" onclick="tutupModalHistoriKirim()" class="px-4 py-2 text-xs text-gray-700 bg-white border border-gray-300 rounded font-semibold cursor-pointer shadow-xs hover:bg-gray-50">Tutup Log</button>
        </div>
    </div>
</div>

{{-- ══ MODAL 2: Input Distribusi Unit Baru ══ --}}
<div id="modal-tugas-distribusi" class="fixed inset-0 z-50 hidden overflow-y-auto bg-black/60 backdrop-blur-xs flex items-center justify-center p-3 sm:p-4 animate-fadeIn">
    <div class="bg-[#f3f3f4] w-full max-w-5xl rounded-lg shadow-2xl overflow-hidden flex flex-col max-h-[92vh] transition-all border border-gray-200" onclick="event.stopPropagation()">
        
        <div class="bg-white border-b border-[#e7eaec] px-6 py-4 flex justify-between items-center shrink-0">
            <div class="flex items-center gap-3">
                <div class="w-9 h-9 rounded bg-[#f0fdf4] text-[#1ab394] border border-[#1ab394]/30 flex items-center justify-center">
                    <i class="fa fa-truck text-lg"></i>
                </div>
                <div>
                    <h3 class="text-sm sm:text-base font-bold text-gray-800 m-0">
                        Input Distribusi Unit Baru
                    </h3>
                    <p class="text-[11px] text-gray-500 m-0">
                        Cari unit ready berdasarkan nomor aset/SAP/QR terlebih dahulu, kemudian lengkapi data penerima &amp; lokasi kerja.
                    </p>
                </div>
            </div>
            <button type="button" onclick="tutupModalTugasDistribusi()" class="text-gray-400 hover:text-gray-700 bg-transparent border-0 cursor-pointer text-2xl font-light leading-none p-1 outline-none">
                &times;
            </button>
        </div>

        <div class="p-4 sm:p-6 overflow-y-auto flex-1 space-y-4">
            <form action="{{ route('distribution.assign') }}" method="POST" id="form-tugas-distribusi" enctype="multipart/form-data" class="space-y-4 m-0" novalidate>
                @csrf

                {{-- TAHAP 1: PENCARIAN NOMOR ASET --}}
                <div class="bg-white border border-[#e7eaec] rounded shadow-xs overflow-hidden">
                    <div class="bg-[#fafafb] px-4 py-2.5 border-b border-[#e7eaec] flex items-center justify-between">
                        <span class="text-xs font-bold text-gray-700 uppercase tracking-wide flex items-center gap-1.5">
                            <i class="fa fa-search text-[#1ab394]"></i> 1. Cari Unit Ready Berdasarkan Nomor
                        </span>
                        <span class="text-[10px] text-gray-400">Langkah 1 dari 3</span>
                    </div>

                    <div class="p-4 space-y-3">
                        <div class="relative w-full">
                            <input type="text" id="input-cari-nomor-distribusi" autocomplete="off"
                                onkeyup="filterAsetByNomor(this.value)"
                                placeholder="Ketik No. Accounting, Nomor SAP, Nomor IT (QR), Hostname, atau Serial Number..." 
                                class="w-full bg-white border-2 border-emerald-300 rounded px-3 py-2 pl-9 text-xs focus:outline-none focus:border-[#1ab394] font-mono">
                            <i class="fa fa-barcode absolute left-3 top-3 text-emerald-600 text-xs"></i>
                        </div>

                        <div id="box-hasil-cari-nomor" class="border border-gray-200 rounded max-h-48 overflow-y-auto divide-y divide-gray-100 bg-white">
                            <div class="p-3 text-center text-xs text-gray-400 italic">
                                Masukkan minimal 2 karakter untuk mencari unit ready...
                            </div>
                        </div>

                        <input type="hidden" name="aset_id" id="selected-distribusi-aset-id" required>

                        {{-- Card Preview Unit Terpilih --}}
                        <div id="card-unit-terpilih" class="hidden bg-emerald-50/50 border border-emerald-200 rounded-lg p-3.5 text-xs space-y-3">
                            <div class="flex justify-between items-start border-b border-emerald-200/60 pb-2">
                                <div>
                                    <span class="text-[9px] font-bold text-emerald-800 uppercase tracking-wider block mb-0.5">
                                        <i class="fa fa-check-circle"></i> Unit Terpilih
                                    </span>
                                    <div class="font-bold text-gray-900 font-mono text-sm leading-snug" id="disp-no-aset">—</div>
                                    <div class="text-xs text-emerald-900 font-semibold" id="disp-nama-aset">—</div>
                                </div>
                                <button type="button" onclick="resetPilihanUnit()" class="text-xs text-red-600 hover:text-red-800 font-semibold cursor-pointer border-0 bg-transparent flex items-center gap-1">
                                    <i class="fa fa-times"></i> Ganti Unit
                                </button>
                            </div>

                            <div class="grid grid-cols-2 sm:grid-cols-3 gap-2 font-mono text-[11px] text-gray-600">
                                <div><span class="text-gray-400 block text-[9px] uppercase font-sans">Nomor SAP:</span> <b class="text-gray-800" id="disp-sap">—</b></div>
                                <div><span class="text-gray-400 block text-[9px] uppercase font-sans">Nomor IT (QR):</span> <b class="text-emerald-800" id="disp-qr">—</b></div>
                                <div><span class="text-gray-400 block text-[9px] uppercase font-sans">Nomor Garansi:</span> <b class="text-gray-800" id="disp-garansi">—</b></div>
                            </div>

                            <div class="bg-white border border-emerald-100 rounded-md p-2.5 space-y-1 font-mono text-[11px]">
                                <span class="font-bold text-emerald-800 text-[10px] block uppercase font-sans border-b border-gray-100 pb-1">
                                    <i class="fa fa-sliders text-[#1ab394] mr-1"></i> Spesifikasi Perangkat
                                    <span id="disp-jenis" class="text-gray-500 normal-case ml-1 font-semibold"></span>
                                </span>
                                <div id="disp-specs" class="grid grid-cols-2 gap-x-3 gap-y-1 text-gray-700 pt-0.5"></div>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- TAHAP 2 & 3: INPUT DATA DISTRIBUSI --}}
                <div id="section-input-data-distribusi" class="space-y-4 opacity-50 pointer-events-none transition-all">
                    
                    {{-- Referensi Dokumen / Memo --}}
                    <div class="bg-white border border-[#e7eaec] rounded shadow-xs">
                        <div class="bg-[#fafafb] px-4 py-2.5 border-b border-[#e7eaec] flex items-center justify-between rounded-t">
                            <span class="text-xs font-bold text-gray-700 uppercase tracking-wide flex items-center gap-1.5">
                                <i class="fa fa-file-text-o text-[#1ab394]"></i> 2. Referensi Dokumen / Memo
                            </span>
                            <span class="text-[10px] text-gray-400">Langkah 2 dari 3</span>
                        </div>
                        <div class="p-4 grid grid-cols-1 sm:grid-cols-2 gap-3.5 text-xs">
                            <div>
                                <div class="flex justify-between items-center mb-1">
                                    <label class="block text-xs font-bold text-gray-700 uppercase">Nomor eDoc Referensi</label>
                                    <span class="text-[10px] text-gray-400 italic">Opsional</span>
                                </div>
                                <input type="text" name="no_edoc_referensi" id="no_edoc_referensi" placeholder="Contoh: EDOC-REF-PO-9912..."
                                    class="w-full border border-gray-300 rounded px-3 py-2 text-xs focus:outline-none focus:border-[#1ab394] font-mono">
                            </div>
                            <div>
                                <div class="flex justify-between items-center mb-1">
                                    <label class="block text-xs font-bold text-gray-700 uppercase">Keperluan / Keterangan Tugas</label>
                                    <span class="text-[10px] text-gray-400 italic">Opsional</span>
                                </div>
                                <input type="text" name="deskripsi" id="deskripsi" placeholder="Contoh: Penyerahan unit operasional kerja..."
                                    class="w-full border border-gray-300 rounded px-3 py-2 text-xs focus:outline-none focus:border-[#1ab394]">
                            </div>
                        </div>
                    </div>

                    {{-- Data Penerima & Lokasi Kerja --}}
                    <div class="bg-white border border-[#e7eaec] rounded shadow-xs relative">
                        <div class="bg-[#fafafb] px-4 py-2.5 border-b border-[#e7eaec] flex items-center justify-between rounded-t">
                            <span class="text-xs font-bold text-gray-700 uppercase tracking-wide flex items-center gap-1.5">
                                <i class="fa fa-user text-[#1ab394]"></i> 3. Data Penerima &amp; Lokasi Kerja
                            </span>
                            <span class="text-[10px] text-gray-400">Langkah 3 dari 3</span>
                        </div>
                        <div class="p-4 space-y-3.5 text-xs">
                            <div class="grid grid-cols-1 md:grid-cols-3 gap-3.5">
                                <div>
                                    <label class="block text-xs font-bold text-gray-700 uppercase mb-1">Nama Penerima <span class="text-red-500">*</span></label>
                                    <input type="text" name="direct_nama_penerima" id="direct-nama-penerima" required placeholder="Nama penerima..."
                                        class="w-full border border-gray-300 rounded px-3 py-2 text-xs font-semibold text-gray-800 focus:outline-none focus:border-[#1ab394]">
                                </div>

                                <!-- Divisi -->
                                <div class="relative custom-combobox-wrapper" id="combobox-wrapper-direct-departemen">
                                    <div class="flex justify-between items-center mb-1">
                                        <label class="block text-xs font-bold text-gray-700 uppercase">Divisi <span class="text-red-500">*</span></label>
                                        <button type="button" onclick="toggleDistDivisiManualMode('direct')"
                                            class="text-[10px] text-[#1ab394] font-bold hover:underline cursor-pointer border-0 bg-transparent p-0">
                                            <span id="txt-toggle-direct-departemen">+ Ketik Baru</span>
                                        </button>
                                    </div>

                                    <input type="text" id="input-manual-direct-departemen"
                                        placeholder="Ketik nama divisi baru..." oninput="handleDistDivisiManualTyping('direct', this.value)"
                                        class="hidden w-full border border-gray-300 rounded px-3 py-2 text-xs font-semibold text-gray-800 focus:outline-none focus:border-[#1ab394]">

                                    <div id="select-box-direct-departemen">
                                        <input type="hidden" name="direct_departemen" id="direct-departemen" required value="">
                                        <button type="button" id="btn-select-direct-departemen" onclick="toggleDistCombobox('direct-departemen')"
                                            class="w-full bg-white border border-gray-300 rounded px-3 py-2 text-xs text-left flex justify-between items-center focus:outline-none focus:border-[#1ab394] transition-colors cursor-pointer">
                                            <span id="label-select-direct-departemen" class="font-medium text-gray-700 truncate">-- Pilih Divisi --</span>
                                            <i class="fa fa-chevron-down text-gray-400 text-[10px] ml-2 transition-transform duration-200" id="arrow-direct-departemen"></i>
                                        </button>
                                        <div id="menu-combobox-direct-departemen" class="hidden absolute z-50 left-0 right-0 mt-1 bg-white border border-gray-200 rounded shadow-xl overflow-hidden animate-fadeIn">
                                            <div class="p-2 border-b border-gray-100 bg-gray-50 flex items-center gap-1.5">
                                                <i class="fa fa-search text-gray-400 text-xs ml-1.5"></i>
                                                <input type="text" id="search-input-direct-departemen" oninput="filterDistComboboxOptions('direct-departemen', this.value)"
                                                    placeholder="Cari divisi..." autocomplete="off"
                                                    class="w-full bg-transparent border-0 px-2 py-1 text-xs text-gray-700 focus:outline-none font-medium">
                                            </div>
                                            <ul id="list-options-direct-departemen" class="max-h-48 overflow-y-auto m-0 p-1 list-none space-y-0.5 text-xs text-gray-700">
                                                @foreach($masterDepartemen ?? [] as $dept)
                                                    <li onclick="pilihDistCombobox('direct-departemen', '{{ addslashes($dept->nama_departemen) }}', '{{ addslashes($dept->nama_departemen) }}'); updateSubDepartemenOptions('{{ addslashes($dept->nama_departemen) }}');"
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

                                <!-- Departemen -->
                                <div class="relative custom-combobox-wrapper" id="combobox-wrapper-direct-sub-departemen">
                                    <div class="flex justify-between items-center mb-1">
                                        <label class="block text-xs font-bold text-gray-700 uppercase">
                                            Departemen <span id="star-direct-sub-dept" class="text-red-500 hidden">*</span>
                                        </label>
                                        <button type="button" onclick="toggleDistSubDeptManualWithGuard('direct')"
                                            class="text-[10px] text-[#1ab394] font-bold hover:underline cursor-pointer border-0 bg-transparent p-0">
                                            <span id="txt-toggle-direct-sub-departemen">+ Ketik Baru</span>
                                        </button>
                                    </div>

                                    <input type="text" id="input-manual-direct-sub-departemen"
                                        placeholder="Ketik departemen baru..." oninput="syncDistManualToHidden('direct-sub-departemen', this.value)"
                                        class="hidden w-full border border-gray-300 rounded px-3 py-2 text-xs font-semibold text-gray-800 focus:outline-none focus:border-[#1ab394]">

                                    <div id="select-box-direct-sub-departemen">
                                        <input type="hidden" name="direct_sub_departemen" id="direct-sub-departemen" value="">
                                        <button type="button" id="btn-select-direct-sub-departemen" onclick="toggleDistCombobox('direct-sub-departemen')"
                                            class="w-full bg-white border border-gray-300 rounded px-3 py-2 text-xs text-left flex justify-between items-center focus:outline-none focus:border-[#1ab394] transition-colors cursor-pointer">
                                            <span id="label-select-direct-sub-departemen" class="font-medium text-gray-700 truncate">-- Pilih Departemen --</span>
                                            <i class="fa fa-chevron-down text-gray-400 text-[10px] ml-2 transition-transform duration-200" id="arrow-direct-sub-departemen"></i>
                                        </button>
                                        <div id="menu-combobox-direct-sub-departemen" class="hidden absolute z-50 left-0 right-0 mt-1 bg-white border border-gray-200 rounded shadow-xl overflow-hidden animate-fadeIn">
                                            <div class="p-2 border-b border-gray-100 bg-gray-50 flex items-center gap-1.5">
                                                <i class="fa fa-search text-gray-400 text-xs ml-1.5"></i>
                                                <input type="text" id="search-input-direct-sub-departemen" oninput="filterDistComboboxOptions('direct-sub-departemen', this.value)"
                                                    placeholder="Cari departemen..." autocomplete="off"
                                                    class="w-full bg-transparent border-0 px-2 py-1 text-xs text-gray-700 focus:outline-none font-medium">
                                            </div>
                                            <ul id="list-options-direct-sub-departemen" class="max-h-48 overflow-y-auto m-0 p-1 list-none space-y-0.5 text-xs text-gray-700">
                                                <li class="p-3 text-center text-gray-400 italic text-xs placeholder-item">Pilih Divisi terlebih dahulu</li>
                                            </ul>
                                        </div>
                                    </div>
                                </div>

                                <!-- Lokasi Kantor -->
                                <div class="relative custom-combobox-wrapper" id="combobox-wrapper-direct-lokasi">
                                    <div class="flex justify-between items-center mb-1">
                                        <label class="block text-xs font-bold text-gray-700 uppercase">Lokasi Kantor <span class="text-red-500">*</span></label>
                                        <button type="button" onclick="toggleDistInputManualField('direct-lokasi')"
                                            class="text-[10px] text-[#1ab394] font-bold hover:underline cursor-pointer border-0 bg-transparent p-0">
                                            <span id="txt-toggle-direct-lokasi">+ Ketik Baru</span>
                                        </button>
                                    </div>

                                    <input type="text" id="input-manual-direct-lokasi"
                                        placeholder="Ketik lokasi kantor baru..." oninput="syncDistManualToHidden('direct-lokasi', this.value)"
                                        class="hidden w-full border border-gray-300 rounded px-3 py-2 text-xs font-semibold text-gray-800 focus:outline-none focus:border-[#1ab394]">

                                    <div id="select-box-direct-lokasi">
                                        <input type="hidden" name="direct_lokasi" id="direct-lokasi" required value="">
                                        <button type="button" id="btn-select-direct-lokasi" onclick="toggleDistCombobox('direct-lokasi')"
                                            class="w-full bg-white border border-gray-300 rounded px-3 py-2 text-xs text-left flex justify-between items-center focus:outline-none focus:border-[#1ab394] transition-colors cursor-pointer">
                                            <span id="label-select-direct-lokasi" class="font-medium text-gray-700 truncate">-- Pilih Lokasi --</span>
                                            <i class="fa fa-chevron-down text-gray-400 text-[10px] ml-2 transition-transform duration-200" id="arrow-direct-lokasi"></i>
                                        </button>
                                        <div id="menu-combobox-direct-lokasi" class="hidden absolute z-50 left-0 right-0 mt-1 bg-white border border-gray-200 rounded shadow-xl overflow-hidden animate-fadeIn">
                                            <div class="p-2 border-b border-gray-100 bg-gray-50 flex items-center gap-1.5">
                                                <i class="fa fa-search text-gray-400 text-xs ml-1.5"></i>
                                                <input type="text" id="search-input-direct-lokasi" oninput="filterDistComboboxOptions('direct-lokasi', this.value)"
                                                    placeholder="Cari lokasi..." autocomplete="off"
                                                    class="w-full bg-transparent border-0 px-2 py-1 text-xs text-gray-700 focus:outline-none font-medium">
                                            </div>
                                            <ul id="list-options-direct-lokasi" class="max-h-48 overflow-y-auto m-0 p-1 list-none space-y-0.5 text-xs text-gray-700">
                                                @foreach($masterLokasi ?? [] as $lokasi)
                                                    <li onclick="pilihDistCombobox('direct-lokasi', '{{ addslashes($lokasi->nama_lokasi) }}', '{{ addslashes($lokasi->nama_lokasi) }}')"
                                                        class="combobox-option px-2.5 py-1.5 rounded hover:bg-emerald-50 hover:text-[#1ab394] cursor-pointer flex justify-between items-center transition select-none"
                                                        data-value="{{ $lokasi->nama_lokasi }}"
                                                        data-search="{{ strtolower($lokasi->nama_lokasi) }}">
                                                        <span>{{ $lokasi->nama_lokasi }}</span>
                                                        <i class="fa fa-check text-emerald-600 text-xs hidden check-icon"></i>
                                                    </li>
                                                @endforeach
                                                <li class="empty-search-notice p-3 text-center text-gray-400 italic text-xs hidden">Lokasi tidak ditemukan</li>
                                            </ul>
                                        </div>
                                    </div>
                                </div>

                                <!-- Ruangan Kerja -->
                                <div class="relative custom-combobox-wrapper" id="combobox-wrapper-direct-ruangan">
                                    <div class="flex justify-between items-center mb-1">
                                        <label class="block text-xs font-bold text-gray-700 uppercase">Ruangan Kerja</label>
                                        <button type="button" onclick="toggleDistInputManualField('direct-ruangan')"
                                            class="text-[10px] text-[#1ab394] font-bold hover:underline cursor-pointer border-0 bg-transparent p-0">
                                            <span id="txt-toggle-direct-ruangan">+ Ketik Baru</span>
                                        </button>
                                    </div>

                                    <input type="text" id="input-manual-direct-ruangan"
                                        placeholder="Ketik nama ruangan baru..." oninput="syncDistManualToHidden('direct-ruangan', this.value)"
                                        class="hidden w-full border border-gray-300 rounded px-3 py-2 text-xs font-semibold text-gray-800 focus:outline-none focus:border-[#1ab394]">

                                    <div id="select-box-direct-ruangan">
                                        <input type="hidden" name="direct_ruangan" id="direct-ruangan" value="">
                                        <button type="button" id="btn-select-direct-ruangan" onclick="toggleDistCombobox('direct-ruangan')"
                                            class="w-full bg-white border border-gray-300 rounded px-3 py-2 text-xs text-left flex justify-between items-center focus:outline-none focus:border-[#1ab394] transition-colors cursor-pointer">
                                            <span id="label-select-direct-ruangan" class="font-medium text-gray-700 truncate">-- Pilih Ruangan --</span>
                                            <i class="fa fa-chevron-down text-gray-400 text-[10px] ml-2 transition-transform duration-200" id="arrow-direct-ruangan"></i>
                                        </button>
                                        <div id="menu-combobox-direct-ruangan" class="hidden absolute z-50 left-0 right-0 mt-1 bg-white border border-gray-200 rounded shadow-xl overflow-hidden animate-fadeIn">
                                            <div class="p-2 border-b border-gray-100 bg-gray-50 flex items-center gap-1.5">
                                                <i class="fa fa-search text-gray-400 text-xs ml-1.5"></i>
                                                <input type="text" id="search-input-direct-ruangan" oninput="filterDistComboboxOptions('direct-ruangan', this.value)"
                                                    placeholder="Cari ruangan..." autocomplete="off"
                                                    class="w-full bg-transparent border-0 px-2 py-1 text-xs text-gray-700 focus:outline-none font-medium">
                                            </div>
                                            <ul id="list-options-direct-ruangan" class="max-h-48 overflow-y-auto m-0 p-1 list-none space-y-0.5 text-xs text-gray-700">
                                                @foreach($masterRuangan ?? [] as $rg)
                                                    <li onclick="pilihDistCombobox('direct-ruangan', '{{ addslashes($rg->nama_ruangan) }}', '{{ addslashes($rg->nama_ruangan) }}')"
                                                        class="combobox-option px-2.5 py-1.5 rounded hover:bg-emerald-50 hover:text-[#1ab394] cursor-pointer flex justify-between items-center transition select-none"
                                                        data-value="{{ $rg->nama_ruangan }}"
                                                        data-search="{{ strtolower($rg->nama_ruangan) }}">
                                                        <span>{{ $rg->nama_ruangan }}</span>
                                                        <i class="fa fa-check text-emerald-600 text-xs hidden check-icon"></i>
                                                    </li>
                                                @endforeach
                                                <li class="empty-search-notice p-3 text-center text-gray-400 italic text-xs hidden">Ruangan tidak ditemukan</li>
                                            </ul>
                                        </div>
                                    </div>
                                </div>

                                <div>
                                    <div class="flex justify-between items-center mb-1">
                                        <label class="block text-xs font-bold text-gray-600 uppercase">Foto Serah Terima</label>
                                        <span class="text-[10px] text-gray-400 italic">Opsional</span>
                                    </div>
                                    <input type="file" name="direct_foto_bukti" id="direct-foto-bukti" accept="image/*"
                                        class="w-full border border-gray-300 rounded px-2.5 py-1.5 text-xs text-gray-600 bg-white">
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div id="warn-form-penugasan-normal" class="hidden"></div>
            </form>
        </div>

        {{-- Footer Modal --}}
        <div class="bg-white border-t border-[#e7eaec] px-6 py-3 flex justify-between items-center shrink-0">
            <button type="button" onclick="tutupModalTugasDistribusi()" class="bg-white border border-gray-300 text-gray-700 hover:bg-gray-50 px-4 py-2 rounded text-xs font-semibold cursor-pointer shadow-xs">
                Batal
            </button>
            <div class="flex items-center gap-2">
                <button type="button" onclick="triggerKonfirmasiSubmitDistribusi()" 
                    id="btn-submit-tugas" 
                    class="bg-[#1ab394] hover:bg-[#18a689] text-white px-5 py-2 rounded text-xs font-bold border-0 cursor-pointer shadow-xs flex items-center gap-1.5 transition opacity-50 pointer-events-none">
                    <i class="fa fa-check-circle"></i> 
                    <span>Selesaikan Distribusi Unit (ACC)</span>
                </button>
            </div>
        </div>
    </div>
</div>

{{-- ══ MODAL 3: WARNING KONFIRMASI ══ --}}
<div id="modal-warning-distribusi" class="fixed inset-0 z-[100] hidden bg-black/60 backdrop-blur-xs flex items-center justify-center p-4 animate-fadeIn">
    <div class="bg-white rounded-lg shadow-2xl w-full max-w-sm overflow-hidden border border-gray-200">
        <div class="bg-[#f8ac59] px-4 py-3 text-white flex items-center gap-2 font-bold text-xs uppercase">
            <i class="fa fa-exclamation-triangle text-base"></i>
            <span>Peringatan &amp; Konfirmasi Distribusi</span>
        </div>
        <div class="p-5 text-center">
            <div class="w-12 h-12 rounded-full bg-amber-50 text-amber-500 border border-amber-200 flex items-center justify-center mx-auto mb-3 text-xl">
                <i class="fa fa-question"></i>
            </div>
            <h4 class="text-sm font-bold text-gray-800 mb-1">Simpan Distribusi Unit Ini?</h4>
            <p class="text-xs text-gray-500 leading-relaxed m-0 text-justify">
                Distribusi unit akan langsung berstatus <strong>SELESAI ACC</strong> dan status aset berpindah menjadi <strong>Terdistribusi</strong>. Pastikan identitas penerima, divisi, ruangan, dan lokasi kantor sudah sesuai.
            </p>
        </div>
        <div class="bg-gray-50 border-t border-gray-100 px-4 py-3 flex justify-end gap-2">
            <button type="button" onclick="tutupModalWarningDistribusi()" class="px-3 py-1.5 bg-white border border-gray-300 rounded text-xs font-semibold text-gray-600 hover:bg-gray-100 cursor-pointer shadow-xs">
                Periksa Lagi
            </button>
            <button type="button" onclick="eksekusiSubmitDistribusi()" class="px-4 py-1.5 bg-[#1ab394] hover:bg-[#18a689] text-white rounded text-xs font-bold border-0 cursor-pointer shadow-xs flex items-center gap-1">
                <i class="fa fa-check"></i> Ya, Selesaikan
            </button>
        </div>
    </div>
</div>

{{-- ══ MODAL 4: EDIT DATA UNIT & DISTRIBUSI (DESAIN SERAGAM & KONDISI 2 OPSI) ══ --}}
<div id="modal-edit-distribusi" class="fixed inset-0 z-50 hidden overflow-y-auto bg-black/60 backdrop-blur-xs flex items-center justify-center p-3 sm:p-4 animate-fadeIn">
    <div class="bg-[#f3f3f4] w-full max-w-5xl rounded-lg shadow-2xl overflow-hidden flex flex-col max-h-[92vh] transition-all border border-gray-200" onclick="event.stopPropagation()">

        <div class="bg-white border-b border-[#e7eaec] px-6 py-4 flex justify-between items-center shrink-0">
            <div class="flex items-center gap-3">
                <div class="w-9 h-9 rounded bg-[#f0fdf4] text-[#1ab394] border border-[#1ab394]/30 flex items-center justify-center">
                    <i class="fa fa-pencil-square-o text-lg"></i>
                </div>
                <div>
                    <h3 class="text-sm sm:text-base font-bold text-gray-800 m-0">
                        Perbarui Data Unit &amp; Distribusi — <span id="label-edit-no-aset" class="font-mono text-[#1ab394]"></span>
                    </h3>
                    <p class="text-[11px] text-gray-500 m-0">
                        Lengkapi &amp; koreksi identitas administrasi, penerima, spesifikasi teknis, serta kondisi fisik unit
                    </p>
                </div>
            </div>
            <button type="button" onclick="tutupModalEditDistribusi()" class="text-gray-400 hover:text-gray-700 bg-transparent border-0 cursor-pointer text-2xl font-light leading-none p-1 outline-none">
                &times;
            </button>
        </div>

        <div class="p-4 sm:p-6 overflow-y-auto flex-1 space-y-4">
            <form id="form-edit-distribusi" method="POST" enctype="multipart/form-data" class="space-y-4 m-0" novalidate>
                @csrf
                @method('PUT')

                <div id="edit-form-error" class="hidden"></div>

                {{-- 1. IDENTITAS DOKUMEN & ADMINISTRASI UNIT --}}
                <div class="bg-white border border-[#e7eaec] rounded shadow-xs relative">
                    <div id="edit-aset-loading" class="hidden absolute inset-0 bg-white/80 z-10 flex items-center justify-center rounded text-xs font-semibold text-gray-400">
                        <i class="fa fa-spinner fa-spin text-[#1ab394] mr-2"></i> Memuat data unit...
                    </div>
                    <div class="bg-[#fafafb] px-4 py-2.5 border-b border-[#e7eaec] flex flex-wrap items-center justify-between gap-2 rounded-t">
                        <span class="text-xs font-bold text-gray-700 uppercase tracking-wide flex items-center gap-1.5">
                            <i class="fa fa-id-card-o text-[#1ab394]"></i> 1. Identitas Dokumen &amp; Administrasi Unit
                        </span>
                        <div class="flex flex-wrap items-center gap-2 text-[10px]">
                            <span class="inline-flex items-center gap-1 bg-gray-100 border border-gray-200 text-gray-600 font-bold px-2 py-0.5 rounded" title="Nomor IT (QR) terkunci">
                                <i class="fa fa-lock text-gray-400"></i> Nomor IT: <b id="edit-qr-label" class="font-mono text-emerald-700">—</b>
                            </span>
                            <span class="text-gray-400">Langkah 1 dari 4</span>
                        </div>
                    </div>

                    <div class="p-4 grid grid-cols-1 md:grid-cols-3 gap-3.5 text-xs">
                        <div>
                            <label class="block text-xs font-bold text-gray-700 uppercase mb-1">
                                Nomor Accounting (No. Aset) <span class="text-red-500">*</span>
                            </label>
                            <input type="text" name="edit_no_aset" id="edit-no-aset" required
                                class="w-full border border-gray-300 rounded px-3 py-2 text-xs font-mono font-bold text-gray-800 focus:outline-none focus:border-[#1ab394] transition-colors">
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-gray-700 uppercase mb-1">
                                Nomor SAP <span class="text-red-500">*</span>
                            </label>
                            <input type="text" name="edit_no_sap" id="edit-no-sap" required
                                class="w-full border border-gray-300 rounded px-3 py-2 text-xs font-mono font-bold text-gray-800 focus:outline-none focus:border-[#1ab394] transition-colors">
                        </div>

                        <div>
                            <div class="flex justify-between items-center mb-1">
                                <label class="block text-xs font-bold text-gray-700 uppercase">Nomor Dokumen PPA</label>
                                <span class="text-[10px] text-gray-400 italic">Opsional</span>
                            </div>
                            <input type="text" name="edit_nomor_dokumen" id="edit-nomor-dokumen"
                                placeholder="Nomor referensi PPA pengadaan..."
                                class="w-full border border-gray-300 rounded px-3 py-2 text-xs font-mono text-gray-800 focus:outline-none focus:border-[#1ab394] transition-colors">
                        </div>

                        <div>
                            <div class="flex justify-between items-center mb-1">
                                <label class="block text-xs font-bold text-gray-600 uppercase">Hostname Perangkat</label>
                                <span class="text-[10px] text-gray-400 italic">Opsional</span>
                            </div>
                            <div class="flex gap-1.5">
                                <input type="text" name="edit_hostname" id="edit-hostname"
                                    placeholder="Contoh: LAP-001"
                                    class="w-full border border-gray-300 rounded px-3 py-2 text-xs font-mono uppercase text-gray-800 focus:outline-none focus:border-[#1ab394] transition-colors">
                                <button type="button" onclick="generateHostnameAutoEditDist()"
                                    class="bg-gray-100 hover:bg-gray-200 border border-gray-300 text-gray-700 px-3 py-2 rounded text-xs font-semibold cursor-pointer whitespace-nowrap"
                                    title="Generate Hostname Otomatis sesuai kategori">
                                    <i class="fa fa-magic"></i> Auto
                                </button>
                            </div>
                        </div>

                        <div>
                            <div class="flex justify-between items-center mb-1">
                                <label class="block text-xs font-bold text-gray-700 uppercase">Nomor eDoc Referensi</label>
                                <span class="text-[10px] text-gray-400 italic">Opsional</span>
                            </div>
                            <input type="text" name="edit_no_edoc_referensi" id="edit-input-no-edoc"
                                placeholder="Contoh: EDOC-REF-0912..."
                                class="w-full border border-gray-300 rounded px-3 py-2 text-xs font-mono text-gray-800 focus:outline-none focus:border-[#1ab394] transition-colors">
                        </div>

                        <div>
                            <div class="flex justify-between items-center mb-1">
                                <label class="block text-xs font-bold text-gray-700 uppercase">Tahun Pembelian</label>
                                <span class="text-[10px] text-gray-400 italic">Opsional</span>
                            </div>
                            <input type="text" name="edit_tahun_pembelian" id="edit-tahun-pembelian" maxlength="20"
                                placeholder="Contoh: 2026"
                                class="w-full border border-gray-300 rounded px-3 py-2 text-xs font-mono text-gray-800 focus:outline-none focus:border-[#1ab394] transition-colors">
                        </div>
                    </div>
                </div>

                {{-- 2. ALOKASI PENERIMA & PENEMPATAN OPERASIONAL --}}
                <div class="bg-white border border-[#e7eaec] rounded shadow-xs relative">
                    <div class="bg-[#fafafb] px-4 py-2.5 border-b border-[#e7eaec] flex items-center justify-between rounded-t">
                        <span class="text-xs font-bold text-gray-700 uppercase tracking-wide flex items-center gap-1.5">
                            <i class="fa fa-user-circle-o text-[#1ab394]"></i> 2. Alokasi Penerima &amp; Penempatan Unit
                        </span>
                        <span class="text-[10px] text-gray-400">Langkah 2 dari 4</span>
                    </div>
                    <div class="p-4 grid grid-cols-1 md:grid-cols-3 gap-3.5 text-xs">
                        <div>
                            <label class="block text-xs font-bold text-gray-700 uppercase mb-1">
                                Nama User Penerima <span class="text-red-500">*</span>
                            </label>
                            <input type="text" name="edit_nama_penerima" id="edit-input-penerima" required
                                placeholder="Nama karyawan penerima unit..."
                                class="w-full border border-gray-300 rounded px-3 py-2 text-xs font-semibold text-gray-800 focus:outline-none focus:border-[#1ab394] transition-colors">
                        </div>

                        <!-- Divisi Edit -->
                        <div class="relative custom-combobox-wrapper" id="combobox-wrapper-edit-select-departemen">
                            <div class="flex justify-between items-center mb-1">
                                <label class="block text-xs font-bold text-gray-700 uppercase">Divisi <span class="text-red-500">*</span></label>
                                <button type="button" onclick="toggleDistDivisiManualMode('edit')"
                                    class="text-[10px] text-[#1ab394] font-bold hover:underline cursor-pointer border-0 bg-transparent p-0">
                                    <span id="txt-toggle-edit-select-departemen">+ Ketik Baru</span>
                                </button>
                            </div>

                            <input type="text" id="input-manual-edit-select-departemen"
                                placeholder="Ketik nama divisi baru..." oninput="handleDistDivisiManualTyping('edit', this.value)"
                                class="hidden w-full border border-gray-300 rounded px-3 py-2 text-xs font-semibold text-gray-800 focus:outline-none focus:border-[#1ab394]">

                            <div id="select-box-edit-select-departemen">
                                <input type="hidden" name="edit_departemen" id="edit-select-departemen" required value="">
                                <button type="button" id="btn-select-edit-select-departemen" onclick="toggleDistCombobox('edit-select-departemen')"
                                    class="w-full bg-white border border-gray-300 rounded px-3 py-2 text-xs text-left flex justify-between items-center focus:outline-none focus:border-[#1ab394] transition-colors cursor-pointer">
                                    <span id="label-select-edit-select-departemen" class="font-medium text-gray-700 truncate">-- Pilih Divisi --</span>
                                    <i class="fa fa-chevron-down text-gray-400 text-[10px] ml-2 transition-transform duration-200" id="arrow-edit-select-departemen"></i>
                                </button>
                                <div id="menu-combobox-edit-select-departemen" class="hidden absolute z-50 left-0 right-0 mt-1 bg-white border border-gray-200 rounded shadow-xl overflow-hidden animate-fadeIn">
                                    <div class="p-2 border-b border-gray-100 bg-gray-50 flex items-center gap-1.5">
                                        <i class="fa fa-search text-gray-400 text-xs ml-1.5"></i>
                                        <input type="text" id="search-input-edit-select-departemen" oninput="filterDistComboboxOptions('edit-select-departemen', this.value)"
                                            placeholder="Cari divisi..." autocomplete="off"
                                            class="w-full bg-transparent border-0 px-2 py-1 text-xs text-gray-700 focus:outline-none font-medium">
                                    </div>
                                    <ul id="list-options-edit-select-departemen" class="max-h-48 overflow-y-auto m-0 p-1 list-none space-y-0.5 text-xs text-gray-700">
                                        @foreach($masterDepartemen ?? [] as $dept)
                                            <li onclick="pilihDistCombobox('edit-select-departemen', '{{ addslashes($dept->nama_departemen) }}', '{{ addslashes($dept->nama_departemen) }}'); updateSubDepartemenOptionsEdit('{{ addslashes($dept->nama_departemen) }}', null);"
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

                        <!-- Departemen Edit -->
                        <div class="relative custom-combobox-wrapper" id="combobox-wrapper-edit-select-sub-departemen">
                            <div class="flex justify-between items-center mb-1">
                                <label class="block text-xs font-bold text-gray-700 uppercase">
                                    Departemen <span id="star-edit-sub-dept" class="text-red-500 hidden">*</span>
                                </label>
                                <button type="button" onclick="toggleDistSubDeptManualWithGuard('edit')"
                                    class="text-[10px] text-[#1ab394] font-bold hover:underline cursor-pointer border-0 bg-transparent p-0">
                                    <span id="txt-toggle-edit-select-sub-departemen">+ Ketik Baru</span>
                                </button>
                            </div>

                            <input type="text" id="input-manual-edit-select-sub-departemen"
                                placeholder="Ketik departemen baru..." oninput="syncDistManualToHidden('edit-select-sub-departemen', this.value)"
                                class="hidden w-full border border-gray-300 rounded px-3 py-2 text-xs font-semibold text-gray-800 focus:outline-none focus:border-[#1ab394]">

                            <div id="select-box-edit-select-sub-departemen">
                                <input type="hidden" name="edit_sub_departemen" id="edit-select-sub-departemen" value="">
                                <button type="button" id="btn-select-edit-select-sub-departemen" onclick="toggleDistCombobox('edit-select-sub-departemen')"
                                    class="w-full bg-white border border-gray-300 rounded px-3 py-2 text-xs text-left flex justify-between items-center focus:outline-none focus:border-[#1ab394] transition-colors cursor-pointer">
                                    <span id="label-select-edit-select-sub-departemen" class="font-medium text-gray-700 truncate">-- Pilih Departemen --</span>
                                    <i class="fa fa-chevron-down text-gray-400 text-[10px] ml-2 transition-transform duration-200" id="arrow-edit-select-sub-departemen"></i>
                                </button>
                                <div id="menu-combobox-edit-select-sub-departemen" class="hidden absolute z-50 left-0 right-0 mt-1 bg-white border border-gray-200 rounded shadow-xl overflow-hidden animate-fadeIn">
                                    <div class="p-2 border-b border-gray-100 bg-gray-50 flex items-center gap-1.5">
                                        <i class="fa fa-search text-gray-400 text-xs ml-1.5"></i>
                                        <input type="text" id="search-input-edit-select-sub-departemen" oninput="filterDistComboboxOptions('edit-select-sub-departemen', this.value)"
                                            placeholder="Cari departemen..." autocomplete="off"
                                            class="w-full bg-transparent border-0 px-2 py-1 text-xs text-gray-700 focus:outline-none font-medium">
                                    </div>
                                    <ul id="list-options-edit-select-sub-departemen" class="max-h-48 overflow-y-auto m-0 p-1 list-none space-y-0.5 text-xs text-gray-700">
                                        <li class="p-3 text-center text-gray-400 italic text-xs placeholder-item">Pilih Divisi terlebih dahulu</li>
                                    </ul>
                                </div>
                            </div>
                        </div>

                        <!-- Lokasi Kantor Edit -->
                        <div class="relative custom-combobox-wrapper" id="combobox-wrapper-edit-select-lokasi">
                            <div class="flex justify-between items-center mb-1">
                                <label class="block text-xs font-bold text-gray-700 uppercase">Lokasi Gedung / Penempatan <span class="text-red-500">*</span></label>
                                <button type="button" onclick="toggleDistInputManualField('edit-select-lokasi')"
                                    class="text-[10px] text-[#1ab394] font-bold hover:underline cursor-pointer border-0 bg-transparent p-0">
                                    <span id="txt-toggle-edit-select-lokasi">+ Ketik Baru</span>
                                </button>
                            </div>

                            <input type="text" id="input-manual-edit-select-lokasi"
                                placeholder="Ketik lokasi gedung baru..." oninput="syncDistManualToHidden('edit-select-lokasi', this.value)"
                                class="hidden w-full border border-gray-300 rounded px-3 py-2 text-xs font-semibold text-gray-800 focus:outline-none focus:border-[#1ab394]">

                            <div id="select-box-edit-select-lokasi">
                                <input type="hidden" name="edit_lokasi" id="edit-select-lokasi" required value="">
                                <button type="button" id="btn-select-edit-select-lokasi" onclick="toggleDistCombobox('edit-select-lokasi')"
                                    class="w-full bg-white border border-gray-300 rounded px-3 py-2 text-xs text-left flex justify-between items-center focus:outline-none focus:border-[#1ab394] transition-colors cursor-pointer">
                                    <span id="label-select-edit-select-lokasi" class="font-medium text-gray-700 truncate">-- Pilih Lokasi Gedung --</span>
                                    <i class="fa fa-chevron-down text-gray-400 text-[10px] ml-2 transition-transform duration-200" id="arrow-edit-select-lokasi"></i>
                                </button>
                                <div id="menu-combobox-edit-select-lokasi" class="hidden absolute z-50 left-0 right-0 mt-1 bg-white border border-gray-200 rounded shadow-xl overflow-hidden animate-fadeIn">
                                    <div class="p-2 border-b border-gray-100 bg-gray-50 flex items-center gap-1.5">
                                        <i class="fa fa-search text-gray-400 text-xs ml-1.5"></i>
                                        <input type="text" id="search-input-edit-select-lokasi" oninput="filterDistComboboxOptions('edit-select-lokasi', this.value)"
                                            placeholder="Cari lokasi gedung..." autocomplete="off"
                                            class="w-full bg-transparent border-0 px-2 py-1 text-xs text-gray-700 focus:outline-none font-medium">
                                    </div>
                                    <ul id="list-options-edit-select-lokasi" class="max-h-48 overflow-y-auto m-0 p-1 list-none space-y-0.5 text-xs text-gray-700">
                                        @foreach($masterLokasi ?? [] as $lokasi)
                                            <li onclick="pilihDistCombobox('edit-select-lokasi', '{{ addslashes($lokasi->nama_lokasi) }}', '{{ addslashes($lokasi->nama_lokasi) }}')"
                                                class="combobox-option px-2.5 py-1.5 rounded hover:bg-emerald-50 hover:text-[#1ab394] cursor-pointer flex justify-between items-center transition select-none"
                                                data-value="{{ $lokasi->nama_lokasi }}"
                                                data-search="{{ strtolower($lokasi->nama_lokasi) }}">
                                                <span>{{ $lokasi->nama_lokasi }}</span>
                                                <i class="fa fa-check text-emerald-600 text-xs hidden check-icon"></i>
                                            </li>
                                        @endforeach
                                        <li class="empty-search-notice p-3 text-center text-gray-400 italic text-xs hidden">Lokasi tidak ditemukan</li>
                                    </ul>
                                </div>
                            </div>
                        </div>

                        <!-- Ruangan Edit -->
                        <div class="relative custom-combobox-wrapper" id="combobox-wrapper-edit-select-ruangan">
                            <div class="flex justify-between items-center mb-1">
                                <label class="block text-xs font-bold text-gray-700 uppercase">Ruangan Kerja</label>
                                <button type="button" onclick="toggleDistInputManualField('edit-select-ruangan')"
                                    class="text-[10px] text-[#1ab394] font-bold hover:underline cursor-pointer border-0 bg-transparent p-0">
                                    <span id="txt-toggle-edit-select-ruangan">+ Ketik Baru</span>
                                </button>
                            </div>

                            <input type="text" id="input-manual-edit-select-ruangan"
                                placeholder="Ketik nama ruangan baru..." oninput="syncDistManualToHidden('edit-select-ruangan', this.value)"
                                class="hidden w-full border border-gray-300 rounded px-3 py-2 text-xs font-semibold text-gray-800 focus:outline-none focus:border-[#1ab394]">

                            <div id="select-box-edit-select-ruangan">
                                <input type="hidden" name="edit_ruangan" id="edit-select-ruangan" value="">
                                <button type="button" id="btn-select-edit-select-ruangan" onclick="toggleDistCombobox('edit-select-ruangan')"
                                    class="w-full bg-white border border-gray-300 rounded px-3 py-2 text-xs text-left flex justify-between items-center focus:outline-none focus:border-[#1ab394] transition-colors cursor-pointer">
                                    <span id="label-select-edit-select-ruangan" class="font-medium text-gray-700 truncate">-- Pilih Ruangan Kerja --</span>
                                    <i class="fa fa-chevron-down text-gray-400 text-[10px] ml-2 transition-transform duration-200" id="arrow-edit-select-ruangan"></i>
                                </button>
                                <div id="menu-combobox-edit-select-ruangan" class="hidden absolute z-50 left-0 right-0 mt-1 bg-white border border-gray-200 rounded shadow-xl overflow-hidden animate-fadeIn">
                                    <div class="p-2 border-b border-gray-100 bg-gray-50 flex items-center gap-1.5">
                                        <i class="fa fa-search text-gray-400 text-xs ml-1.5"></i>
                                        <input type="text" id="search-input-edit-select-ruangan" oninput="filterDistComboboxOptions('edit-select-ruangan', this.value)"
                                            placeholder="Cari ruangan..." autocomplete="off"
                                            class="w-full bg-transparent border-0 px-2 py-1 text-xs text-gray-700 focus:outline-none font-medium">
                                    </div>
                                    <ul id="list-options-edit-select-ruangan" class="max-h-48 overflow-y-auto m-0 p-1 list-none space-y-0.5 text-xs text-gray-700">
                                        @foreach($masterRuangan ?? [] as $rg)
                                            <li onclick="pilihDistCombobox('edit-select-ruangan', '{{ addslashes($rg->nama_ruangan) }}', '{{ addslashes($rg->nama_ruangan) }}')"
                                                class="combobox-option px-2.5 py-1.5 rounded hover:bg-emerald-50 hover:text-[#1ab394] cursor-pointer flex justify-between items-center transition select-none"
                                                data-value="{{ $rg->nama_ruangan }}"
                                                data-search="{{ strtolower($rg->nama_ruangan) }}">
                                                <span>{{ $rg->nama_ruangan }}</span>
                                                <i class="fa fa-check text-emerald-600 text-xs hidden check-icon"></i>
                                            </li>
                                        @endforeach
                                        <li class="empty-search-notice p-3 text-center text-gray-400 italic text-xs hidden">Ruangan tidak ditemukan</li>
                                    </ul>
                                </div>
                            </div>
                        </div>

                        <div>
                            <div class="flex justify-between items-center mb-1">
                                <label class="block text-xs font-bold text-gray-700 uppercase">Keperluan / Deskripsi Tugas</label>
                                <span class="text-[10px] text-gray-400 italic">Opsional</span>
                            </div>
                            <input type="text" name="edit_deskripsi" id="edit-input-deskripsi"
                                placeholder="Tujuan distribusi..."
                                class="w-full border border-gray-300 rounded px-3 py-2 text-xs text-gray-800 focus:outline-none focus:border-[#1ab394]">
                        </div>
                    </div>
                </div>

                {{-- 3. KLASIFIKASI & SPESIFIKASI TEKNIS --}}
                <div class="bg-white border border-[#e7eaec] rounded shadow-xs relative">
                    <div class="bg-[#fafafb] px-4 py-2.5 border-b border-[#e7eaec] flex items-center justify-between rounded-t">
                        <span class="text-xs font-bold text-gray-700 uppercase tracking-wide flex items-center gap-1.5">
                            <i class="fa fa-microchip text-[#1ab394]"></i> 3. Klasifikasi Perangkat &amp; Spesifikasi Teknis
                        </span>
                        <span class="text-[10px] text-gray-400">Langkah 3 dari 4</span>
                    </div>
                    <div class="p-4 space-y-4 text-xs">
                        <div class="grid grid-cols-1 md:grid-cols-3 gap-3.5">
                            <div>
                                <div class="flex justify-between items-center mb-1">
                                    <label class="block text-xs font-bold text-gray-600 uppercase">Kategori Aset</label>
                                    <span class="text-[10px] text-gray-400 italic"><i class="fa fa-lock"></i> Terkunci</span>
                                </div>
                                <input type="text" id="edit-jenis-label" readonly
                                    class="w-full bg-gray-100 border border-gray-300 rounded px-3 py-2 text-xs font-semibold text-gray-600 cursor-not-allowed">
                                <input type="hidden" id="edit-hidden-jenis" value="">
                            </div>

                            <!-- Brand -->
                            <div class="relative custom-combobox-wrapper" id="combobox-wrapper-edit-brand">
                                <div class="flex justify-between items-center mb-1">
                                    <label class="block text-xs font-bold text-gray-700 uppercase">Merek / Brand</label>
                                    <button type="button" onclick="toggleDistInputManualField('edit-brand')"
                                        class="text-[10px] text-[#1ab394] font-bold hover:underline cursor-pointer border-0 bg-transparent p-0">
                                        <span id="txt-toggle-edit-brand">+ Ketik Baru</span>
                                    </button>
                                </div>

                                <input type="text" id="input-manual-edit-brand"
                                    placeholder="Ketik merek/brand baru..." oninput="syncDistManualToHidden('edit-brand', this.value)"
                                    class="hidden w-full border border-gray-300 rounded px-3 py-2 text-xs font-semibold text-gray-800 focus:outline-none focus:border-[#1ab394]">

                                <div id="select-box-edit-brand">
                                    <input type="hidden" name="edit_brand" id="edit-brand" value="">
                                    <button type="button" id="btn-select-edit-brand" onclick="toggleDistCombobox('edit-brand')"
                                        class="w-full bg-white border border-gray-300 rounded px-3 py-2 text-xs text-left flex justify-between items-center focus:outline-none focus:border-[#1ab394] transition-colors cursor-pointer">
                                        <span id="label-select-edit-brand" class="font-medium text-gray-700 truncate">-- Pilih Brand Dari Master --</span>
                                        <i class="fa fa-chevron-down text-gray-400 text-[10px] ml-2 transition-transform duration-200" id="arrow-edit-brand"></i>
                                    </button>
                                    <div id="menu-combobox-edit-brand" class="hidden absolute z-50 left-0 right-0 mt-1 bg-white border border-gray-200 rounded shadow-xl overflow-hidden animate-fadeIn">
                                        <div class="p-2 border-b border-gray-100 bg-gray-50 flex items-center gap-1.5">
                                            <i class="fa fa-search text-gray-400 text-xs ml-1.5"></i>
                                            <input type="text" id="search-input-edit-brand" oninput="filterDistComboboxOptions('edit-brand', this.value)"
                                                placeholder="Cari merek (Dell, HP, Lenovo)..." autocomplete="off"
                                                class="w-full bg-transparent border-0 px-2 py-1 text-xs text-gray-700 focus:outline-none font-medium">
                                        </div>
                                        <ul id="list-options-edit-brand" class="max-h-48 overflow-y-auto m-0 p-1 list-none space-y-0.5 text-xs text-gray-700">
                                            @foreach($masterBrands ?? [] as $namaBrand)
                                                <li onclick="pilihDistCombobox('edit-brand', '{{ addslashes($namaBrand) }}', '{{ addslashes($namaBrand) }}')"
                                                    class="combobox-option px-2.5 py-1.5 rounded hover:bg-emerald-50 hover:text-[#1ab394] cursor-pointer flex justify-between items-center transition select-none"
                                                    data-value="{{ $namaBrand }}"
                                                    data-search="{{ strtolower($namaBrand) }}">
                                                    <span>{{ $namaBrand }}</span>
                                                    <i class="fa fa-check text-emerald-600 text-xs hidden check-icon"></i>
                                                </li>
                                            @endforeach
                                            <li class="empty-search-notice p-3 text-center text-gray-400 italic text-xs hidden">Brand tidak ditemukan di Master</li>
                                        </ul>
                                    </div>
                                </div>
                            </div>

                            <div>
                                <label class="block text-xs font-bold text-gray-700 uppercase mb-1">Tipe / Seri Model</label>
                                <input type="text" name="edit_tipe" id="edit-tipe"
                                    placeholder="Contoh: Latitude 5420, ThinkPad E14..."
                                    class="w-full border border-gray-300 rounded px-3 py-2 text-xs focus:outline-none focus:border-[#1ab394] font-medium">
                            </div>

                            <div>
                                <label class="block text-xs font-bold text-gray-700 uppercase mb-1">Serial Number Pabrik</label>
                                <input type="text" name="edit_serial_number" id="edit-serial-number"
                                    placeholder="Serial number unit..."
                                    class="w-full border border-gray-300 rounded px-3 py-2 text-xs font-mono focus:outline-none focus:border-[#1ab394]">
                            </div>
                        </div>

                        <div class="border-t border-gray-100 pt-3">
                            <span class="text-[11px] font-bold text-gray-500 uppercase tracking-wide mb-2 block">
                                <i class="fa fa-sliders"></i> Atribut Spesifikasi Kategori
                            </span>
                            <div id="edit-spec-container" class="grid grid-cols-1 md:grid-cols-3 gap-3.5 text-xs"></div>
                            <div id="edit-spec-empty" class="hidden text-center py-3 text-gray-400 italic text-xs bg-gray-50 border border-dashed border-gray-200 rounded">
                                Kategori unit ini belum memiliki field di Master Spesifikasi.
                            </div>
                        </div>
                    </div>
                </div>

                {{-- 4. KONDISI FISIK & DOKUMENTASI (2 PILIHAN BAKU: AMAN / DENGAN CATATAN) --}}
                <div class="bg-white border border-[#e7eaec] rounded shadow-xs relative">
                    <div class="bg-[#fafafb] px-4 py-2.5 border-b border-[#e7eaec] flex items-center justify-between rounded-t">
                        <span class="text-xs font-bold text-gray-700 uppercase tracking-wide flex items-center gap-1.5">
                            <i class="fa fa-camera text-[#1ab394]"></i> 4. Kondisi Fisik &amp; Dokumentasi
                        </span>
                        <span class="text-[10px] text-gray-400">Langkah 4 dari 4</span>
                    </div>
                    <div class="p-4 space-y-3.5 text-xs">
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-3.5">
                            <div>
                                <label class="block text-xs font-bold text-gray-700 uppercase mb-1">
                                    Status Kondisi Fisik Unit
                                </label>
                                <select name="edit_kondisi" id="edit-kondisi"
                                    class="w-full bg-white border border-gray-300 rounded px-3 py-2 text-xs font-semibold text-gray-700 focus:outline-none focus:border-[#1ab394] cursor-pointer transition-colors">
                                    <option value="aman">Aman (Unit Layak, Tanpa Kendala)</option>
                                    <option value="dengan_catatan">Dengan Catatan (Ada Kendala / Minus)</option>
                                </select>
                            </div>
                            <div>
                                <div class="flex justify-between items-center mb-1">
                                    <label class="block text-xs font-bold text-gray-700 uppercase">Catatan / Keterangan Unit</label>
                                    <span class="text-[10px] text-gray-400 italic">Opsional</span>
                                </div>
                                <input type="text" name="edit_keterangan_aset" id="edit-keterangan-aset"
                                    placeholder="Kelengkapan dus, charger, adaptor, kondisi fisik..."
                                    class="w-full border border-gray-300 rounded px-3 py-2 text-xs focus:outline-none focus:border-[#1ab394]">
                            </div>
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-3.5">
                            <div>
                                <div class="flex justify-between items-center mb-1">
                                    <label class="block text-xs font-bold text-gray-700 uppercase">Keterangan Lapangan Serah Terima</label>
                                    <span class="text-[10px] text-gray-400 italic">Opsional</span>
                                </div>
                                <input type="text" name="edit_keterangan" id="edit-input-keterangan"
                                    placeholder="Catatan serah terima di lapangan..."
                                    class="w-full border border-gray-300 rounded px-3 py-2 text-xs focus:outline-none focus:border-[#1ab394]">
                            </div>
                            <div>
                                <div class="flex justify-between items-center mb-1">
                                    <label class="block text-xs font-bold text-gray-700 uppercase">Ganti Foto Bukti Serah Terima</label>
                                    <span class="text-[10px] text-emerald-600 font-semibold italic">Opsional</span>
                                </div>
                                <input type="file" name="edit_foto_bukti" accept="image/*"
                                    class="w-full border border-gray-300 rounded px-2.5 py-1.5 text-xs text-gray-600 bg-white">
                            </div>
                        </div>
                    </div>
                </div>
            </form>
        </div>

        <div class="bg-white border-t border-[#e7eaec] px-6 py-3 flex justify-between items-center shrink-0">
            <button type="button" onclick="tutupModalEditDistribusi()" class="bg-white border border-gray-300 text-gray-700 hover:bg-gray-50 px-4 py-2 rounded text-xs font-semibold cursor-pointer shadow-xs">
                Batal
            </button>
            <button type="button" onclick="triggerKonfirmasiSubmitEdit()" class="bg-[#1ab394] hover:bg-[#18a689] text-white px-5 py-2 rounded text-xs font-bold border-0 cursor-pointer shadow-xs flex items-center gap-1.5 transition">
                <i class="fa fa-save"></i>
                <span>Simpan Perubahan &amp; Rekam Log</span>
            </button>
        </div>
    </div>
</div>

{{-- ══ MODAL 5: KONFIRMASI EDIT ══ --}}
<div id="modal-warning-edit" class="fixed inset-0 z-[100] hidden bg-black/60 backdrop-blur-xs flex items-center justify-center p-4 animate-fadeIn">
    <div class="bg-white rounded-lg shadow-2xl w-full max-w-sm overflow-hidden border border-gray-200">
        <div class="bg-amber-500 px-4 py-3 text-white flex items-center gap-2 font-bold text-xs uppercase">
            <i class="fa fa-exclamation-triangle text-base"></i>
            <span>Konfirmasi Edit Distribusi</span>
        </div>
        <div class="p-5 text-center">
            <h4 class="text-sm font-bold text-gray-800 mb-1">Simpan Revisi Data Ini?</h4>
            <p class="text-xs text-gray-500 leading-relaxed m-0 text-justify">
                Perubahan data unit (identitas, spesifikasi, kondisi) dan data distribusi (penerima, divisi, ruangan, lokasi) akan disimpan, dan akun Anda tercatat dalam <strong>Activity Log</strong> sebagai pelaksana revisi. Kategori aset tidak ikut berubah.
            </p>
        </div>
        <div class="bg-gray-50 border-t border-gray-100 px-4 py-3 flex justify-end gap-2">
            <button type="button" onclick="document.getElementById('modal-warning-edit').classList.add('hidden')" class="px-3 py-1.5 bg-white border border-gray-300 rounded text-xs font-semibold text-gray-600 hover:bg-gray-100 cursor-pointer">
                Periksa Lagi
            </button>
            <button type="button" onclick="eksekusiSubmitEdit()" class="px-4 py-1.5 bg-amber-500 hover:bg-amber-600 text-white rounded text-xs font-bold border-0 cursor-pointer flex items-center gap-1">
                <i class="fa fa-check"></i> Ya, Simpan Revisi
            </button>
        </div>
    </div>
</div>

{{-- ══ MODAL 6: ZOOM FOTO BUKTI / QR ══ --}}
<div id="qr-zoom-modal" class="fixed inset-0 bg-black/60 z-[110] flex items-center justify-center hidden backdrop-blur-sm animate-fadeIn p-4" onclick="hidePhotoZoom()">
    <div class="bg-white rounded-xl shadow-2xl w-full max-w-sm p-5 text-center flex flex-col items-center gap-4 border border-gray-100" onclick="event.stopPropagation()">
        <div id="zoom-title-teks" class="text-gray-700 font-bold text-xs uppercase tracking-wider border-b border-gray-100 pb-3 w-full">PRATINJAU MEDIA</div>
        <div class="w-full aspect-square bg-gray-50 border border-gray-100 rounded-lg overflow-hidden flex items-center justify-center p-1 shadow-inner">
            <img id="qr-zoom-img" class="max-w-full max-h-full object-contain select-none transition duration-200">
        </div>
        <div id="qr-zoom-text" class="w-full bg-gray-50 border border-gray-100 text-gray-600 font-mono text-[10px] font-bold py-2 px-3 rounded-lg break-all tracking-tight shadow-sm"></div>
        <button type="button" onclick="hidePhotoZoom()" class="w-full bg-gray-100 hover:bg-gray-200 text-gray-700 font-bold py-2.5 rounded-lg text-xs transition border-0 outline-none cursor-pointer">Tutup</button>
    </div>
</div>

<script>
var distributionTable   = null;
var searchDebounceTimer = null;
var rowCache            = {};
var editAsetReady       = false;

var filterState = {
    search: '',
    kategori: '',
    status: ''
};

var departemenMaster = @json($masterDepartemen ?? []);

var URL_UPDATE_TPL  = @json(route('distribution.update', ['id' => '__ID__']));
var URL_HISTORY_TPL = @json(route('distribution.taskHistory', ['id' => '__ID__']));
function urlUpdateDistribusi(id) { return URL_UPDATE_TPL.replace('__ID__', encodeURIComponent(id)); }
function urlHistoriDistribusi(id) { return URL_HISTORY_TPL.replace('__ID__', encodeURIComponent(id)); }

var fallbackSubDept = {
    'factory': ['Primary', 'Secondary', 'PPIC', 'Factory Laboratory', 'QA', 'R&D', 'Safety', 'Engineering', 'DDC IQA'],
    'marketing': ['General Marketing', 'Modern Trade & Cigar', 'SKT Brand Team', 'SKM Brand Team', 'Marketing Controller'],
    'sales field marketing': [
        'General SFM', 'Regional Sales Manager (RSM)', 'Area Sales Manager (ASM)', 'Area Sales', 'Area Modern Trade', 
        'Regional Marketing Manager (RMM)', 'Area Marketing Manager (AMM)', 'Area Marketing Supervisor (AMS)', 
        'Promotor', 'Regional Administration Supervisor (RAS)', 'Area Sales Administrator (ASA)', 
        'Area Marketing Administrator (AMA)', 'Area Finance Administrator (AFA)', 'Area Administration Supervisor (AAS)', 'AWH'
    ],
    'human resource': ['Personal & Welfare', 'C&B & HRIS', 'People & Organizational Development', 'Health', 'Recruitment', 'People Culture & Experience'],
    'information technology': ['General IT', 'SAP', 'Technical Support', 'Application Development', 'Digital Solution'],
    'finance accounting & tax': ['Finance', 'Accounting', 'Tax'],
    'wim filter': [],
    'support': ['Internal Audit', 'Legal & Permit', 'Logistic', 'Marketing Service', 'Procurement']
};

var LABEL_MAP_SPEK = {
    'brand': 'Brand',
    'kategori': 'Kategori Perangkat',
    'jenis': 'Kategori Perangkat',
    'serial_number': 'Serial Number Pabrik',
    'spec_processor': 'Tipe Processor',
    'processor': 'Tipe Processor',
    'spec_power': 'Kapasitas Power Supply (PSU)',
    'spec_psu': 'Kapasitas Power Supply (PSU)',
    'spec_ram': 'Kapasitas RAM',
    'ram': 'Kapasitas RAM',
    'spec_os': 'Sistem Operasi',
    'os': 'Sistem Operasi',
    'spec_storage': 'Kapasitas Penyimpanan / SSD',
    'storage': 'Kapasitas Penyimpanan / SSD',
    'spec_vga': 'Model Kartu Grafis / VGA',
    'vga': 'Model Kartu Grafis / VGA',
    'tipe': 'Tipe / Model'
};

var poolAsetReady = [
    @foreach($readyAssets ?? [] as $as)
        @php
            $attrVal = fn ($n) => $as->attributes->first(fn ($a) => strtolower(trim($a->attribute_name)) === $n)?->attribute_value ?? '';
            $b = $attrVal('brand');
            $t = $attrVal('tipe') ?: 'Unit';
            $nama = trim($b . ' ' . $t);
            $sn = $attrVal('serial_number');
        @endphp
        {
            id: {{ $as->id }},
            no_aset: @json($as->no_aset ?? ''),
            no_sap: @json($as->no_sap ?? ''),
            rfid_code: @json($as->rfid_code ?? ''),
            nomor_garansi: @json($as->nomor_garansi ?? '—'),
            hostname: @json($as->hostname ?? ''),
            serial_number: @json($sn),
            nama: @json($nama),
            jenis: @json($as->resolved_jenis ?? ''),
            specs: @json($as->resolved_specs ?? [])
        },
    @endforeach
];

const distComboboxLabels = {
    'direct-departemen': 'Divisi',
    'direct-sub-departemen': 'Departemen',
    'direct-lokasi': 'Lokasi',
    'direct-ruangan': 'Ruangan',
    'edit-brand': 'Brand',
    'edit-select-departemen': 'Divisi',
    'edit-select-sub-departemen': 'Departemen',
    'edit-select-lokasi': 'Lokasi',
    'edit-select-ruangan': 'Ruangan'
};

function escHtmlJs(str) {
    return String(str || '').replace(/[&<>"']/g, function(c){return{'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c];});
}

function _distNormalizeKey(str) {
    return String(str ?? '').replace(/\s+/g, ' ').trim().toLowerCase();
}

function _distCleanSpaces(str) {
    return String(str ?? '').replace(/\s+/g, ' ').trim();
}

function showLoadingOverlay(show) {
    var el = document.getElementById('table-loading-overlay');
    if (el) el.classList[show ? 'add' : 'remove']('active');
}

// ── SIDEBAR MOBILE ──
(function () {
    if (typeof window.getSidebarEl !== 'function') window.getSidebarEl = function () { return document.querySelector('#sidebar,.sidebar,.nav-sidebar,#side-menu'); };
    if (typeof window.openMobileSidebar !== 'function') window.openMobileSidebar = function () { var s = getSidebarEl(); if (!s) return; s.classList.add('sidebar-open'); document.getElementById('app-sidebar-overlay').classList.add('active'); document.body.style.overflow = 'hidden'; };
    if (typeof window.closeMobileSidebar !== 'function') window.closeMobileSidebar = function () { var ov = document.getElementById('app-sidebar-overlay'); if (!ov || !ov.classList.contains('active')) return; var s = getSidebarEl(); if (s) s.classList.remove('sidebar-open'); ov.classList.remove('active'); document.body.style.overflow = ''; };
    if (typeof window.toggleMobileSidebar !== 'function') window.toggleMobileSidebar = function () { var s = getSidebarEl(); if (!s) return; s.classList.contains('sidebar-open') ? closeMobileSidebar() : openMobileSidebar(); };
})();
(function () {
    function tutup() {
        var ov = document.getElementById('app-sidebar-overlay');
        if (ov && ov.classList.contains('active') && typeof window.closeMobileSidebar === 'function') window.closeMobileSidebar();
    }
    var w = document.getElementById('main-view-wrapper');
    if (w) w.addEventListener('scroll', tutup, { passive: true });
    window.addEventListener('scroll', tutup, { passive: true });
    window.addEventListener('resize', function () { if (window.innerWidth >= 768) tutup(); });
})();

// ── SELEKSI BARIS EXPORT ──
function exportRowsSelector(idx, data, node) {
    var $checked = $('#distribution-table tbody input.row-check:checked');
    if ($checked.length === 0) return true;
    return $(node).find('input.row-check').is(':checked');
}

function exportBodyFormat(data) {
    if (typeof data !== 'string') return data;
    var s = data.replace(/<br\s*\/?>/gi, ' ').replace(/<\/(div|p|li)>/gi, ' | ').replace(/<[^>]*>/g, ' ');
    s = $('<textarea/>').html(s).text();
    return s.replace(/\s+/g, ' ').replace(/(\s*\|\s*){2,}/g, ' | ').replace(/\s*\|\s*$/, '').trim();
}

function updateSelectionUI() {
    var total = $('#distribution-table tbody input.row-check').length;
    var n     = $('#distribution-table tbody input.row-check:checked').length;
    var info  = document.getElementById('selected-info');
    if (info) {
        if (!total)     info.textContent = '';
        else if (n > 0) info.innerHTML = '<i class="fa fa-check-square-o text-[#1ab394]"></i> ' + n + ' dipilih — export hanya data terpilih';
        else            info.textContent = 'Centang kotak paling atas (atau baris tertentu) untuk menampilkan tombol download';
    }
    var btnBox = document.getElementById('dt-buttons-container');
    if (btnBox) btnBox.style.display = n > 0 ? '' : 'none';
    var all = document.getElementById('check-all');
    if (all) {
        all.checked       = total > 0 && n === total;
        all.indeterminate = n > 0 && n < total;
    }
}
$(document).on('change', '#check-all', function () {
    $('#distribution-table tbody input.row-check').prop('checked', this.checked);
    updateSelectionUI();
});
$(document).on('change', '#distribution-table tbody input.row-check', updateSelectionUI);

// ── PAGINATION ──
window.goToPage = function (page) {
    if (!distributionTable) return;
    distributionTable.page(page - 1).draw('page');
    var w = document.getElementById('desktop-table-wrapper');
    if (w) w.scrollIntoView({ behavior: 'smooth', block: 'start' });
};
window.onPerPageChange = function (val) {
    if (!distributionTable) return;
    distributionTable.page.len(parseInt(val) || 25).draw();
};
function buildPageRange(current, last) {
    if (last <= 7) return Array.from({ length: last }, function (_, i) { return i + 1; });
    var p = [1];
    if (current > 4) p.push('...');
    var s = Math.max(2, current - 2), e = Math.min(last - 1, current + 2);
    for (var i = s; i <= e; i++) p.push(i);
    if (current < last - 3) p.push('...');
    p.push(last);
    return p;
}
function updatePaginationUI(api) {
    var infoEl = document.getElementById('pagination-info');
    var btns   = document.getElementById('pagination-buttons');
    if (!infoEl || !btns) return;

    var pi      = api.page.info();
    var total   = pi.recordsDisplay;
    var current = pi.page + 1;
    var last    = Math.max(pi.pages, 1);

    infoEl.textContent = total === 0 ? 'Tidak ada data' : 'Menampilkan ' + (pi.start + 1) + '–' + pi.end + ' dari ' + total + ' data';

    btns.innerHTML = '';
    if (last <= 1) return;

    var prev = document.createElement('button');
    prev.type = 'button'; prev.className = 'pg-btn';
    prev.innerHTML = '<i class="fa fa-chevron-left"></i>';
    if (current === 1) prev.disabled = true;
    prev.onclick = function () { goToPage(current - 1); };
    btns.appendChild(prev);

    buildPageRange(current, last).forEach(function (p) {
        if (p === '...') {
            var el = document.createElement('span');
            el.className = 'pg-ellipsis'; el.textContent = '…';
            btns.appendChild(el);
        } else {
            var b = document.createElement('button');
            b.type = 'button'; b.textContent = p;
            b.className = 'pg-btn' + (p === current ? ' active' : '');
            b.onclick = (function (pg) { return function () { goToPage(pg); }; })(p);
            btns.appendChild(b);
        }
    });

    var next = document.createElement('button');
    next.type = 'button'; next.className = 'pg-btn';
    next.innerHTML = '<i class="fa fa-chevron-right"></i>';
    if (current === last) next.disabled = true;
    next.onclick = function () { goToPage(current + 1); };
    btns.appendChild(next);
}

// ── FILTER & RENDER TABEL ──
window.triggerSearch = function () {
    clearTimeout(searchDebounceTimer);
    searchDebounceTimer = setTimeout(function () {
        filterState.search   = $('#custom-live-search').val().trim();
        filterState.kategori = $('#filter-jenis').val();
        filterState.status   = $('#filter-status').val();
        if (distributionTable) distributionTable.ajax.reload(null, true);
    }, 350);
};

window.resetFilter = function () {
    $('#custom-live-search').val('');
    $('#filter-jenis').val('');
    $('#filter-status').val('');
    filterState.search = ''; filterState.kategori = ''; filterState.status = '';
    if (distributionTable) distributionTable.ajax.reload(null, true);
};

function renderRiwayatProses(row) {
    function baris(label, nama, waktu, warna) {
        if (!nama) return '';
        return '<div><span class="text-gray-400">' + label + ':</span> <b class="' + (warna || 'text-gray-800') + '">' + escHtmlJs(nama) + '</b>'
             + (waktu ? ' <span class="text-gray-400 font-mono text-[9px]">' + escHtmlJs(waktu) + '</span>' : '') + '</div>';
    }
    var html = baris('Submit', row.input_by, row.input_at)
             + baris('ACC', row.acc_by, row.acc_at)
             + baris('Diedit', row.edit_by, row.edit_at, 'text-amber-700');
    return '<div class="space-y-1 text-[10px] leading-snug text-left">' + (html || '<span class="text-gray-400">—</span>') + '</div>';
}

function renderStatusBadge(status) {
    if (status === 'dalam_distribusi') {
        return '<span class="bg-amber-500 text-white px-2 py-0.5 rounded text-[9px] font-bold uppercase tracking-wide">DALAM DISTRIBUSI</span>';
    }
    return '<span class="bg-[#1ab394] text-white px-2 py-0.5 rounded text-[9px] font-bold uppercase tracking-wide">SELESAI ACC</span>';
}

function renderMobileCardsFromAjax(json) {
    var wrapper = document.getElementById('wrapper-mobile-cards-distribusi');
    var emptyEl = document.getElementById('mobile-empty-state');
    if (!wrapper) return;

    if (!json || !json.data || json.data.length === 0) {
        wrapper.innerHTML = '';
        if (emptyEl) emptyEl.classList.remove('hidden');
        return;
    }
    if (emptyEl) emptyEl.classList.add('hidden');

    var html = '';
    json.data.forEach(function (row) {
        var a         = row.aset || {};
        var noAset    = a.no_aset ? escHtmlJs(a.no_aset) : '—';
        var sap       = a.no_sap ? escHtmlJs(a.no_sap) : '—';
        var jenis     = (a.kategori && a.kategori !== '—') ? escHtmlJs(a.kategori) : '—';
        var edocRef   = escHtmlJs(row.no_edoc_referensi);
        var ruanganText = (row.detail_pindah && row.detail_pindah.ruangan) ? (' — Ruang: <b>' + escHtmlJs(row.detail_pindah.ruangan) + '</b>') : '';

        var divisiDepartemenText = '—';
        if (row.detail_pindah) {
            var div = escHtmlJs(row.detail_pindah.departemen || '—');
            var dep = row.detail_pindah.sub_departemen ? (' - ' + escHtmlJs(row.detail_pindah.sub_departemen)) : '';
            divisiDepartemenText = div + dep;
        }

        html += '<div class="bg-white border border-[#e7eaec] rounded-lg p-4 shadow-sm space-y-2.5">'
             + '<div class="flex justify-between items-start border-b border-gray-100 pb-2">'
             + '  <div>'
             + '    <span class="text-gray-400 text-[10px] block font-mono">No Accounting / SAP</span>'
             + '    <div class="font-bold text-gray-800 text-sm font-mono">' + noAset + '</div>'
             + '    <div class="text-[11px] text-gray-500 font-mono">SAP: ' + sap + '</div>'
             + '  </div>'
             + renderStatusBadge(row.status)
             + '</div>'
             + '<div class="text-xs text-gray-600 space-y-1 font-sans">'
             + '  <div>Kategori Perangkat: <b class="text-blue-700 font-mono">' + jenis + '</b></div>'
             + '  <div>eDoc Referensi: <b class="font-mono text-blue-700">' + edocRef + '</b></div>'
             + '  <div>Penerima: <b>' + (row.detail_pindah ? escHtmlJs(row.detail_pindah.nama_penerima) : '—') + '</b> (' + divisiDepartemenText + ')' + ruanganText + '</div>'
             + '</div>'
             + '<div class="pt-2 border-t border-gray-100">' + renderRiwayatProses(row) + '</div>'
             + '<div class="mobile-actions-grid pt-2 border-t border-gray-100">'
             + '  <button type="button" onclick="bukaModalHistoriKirim(' + row.id + ')" class="bg-white border border-[#1c84c6] text-[#1c84c6] py-1.5 rounded text-[10px] font-bold cursor-pointer"><i class="fa fa-history mr-1"></i>Activity Log</button>'
             + '  <button type="button" onclick="bukaModalEditDistribusi(' + row.id + ')" class="bg-white border border-amber-500 text-amber-600 py-1.5 rounded text-[10px] font-bold cursor-pointer"><i class="fa fa-pencil mr-1"></i>Edit Data</button>'
             + '</div>'
             + '</div>';
    });
    wrapper.innerHTML = html;
}

$(document).ready(function () {
    var kolomExport = [2, 3, 4, 5, 7, 8, 10];
    var exportOpts  = { columns: kolomExport, rows: exportRowsSelector, format: { body: exportBodyFormat } };

    $('#distribution-table').on('preXhr.dt', function () { showLoadingOverlay(true); });
    $('#distribution-table').on('xhr.dt',    function () { showLoadingOverlay(false); });

    distributionTable = $('#distribution-table').DataTable({
        processing: false,
        serverSide: true,
        responsive: false,
        autoWidth : false,
        ajax: {
            url: '{{ route("distribution.datatable") }}',
            type: 'GET',
            data: function (d) {
                d.search   = filterState.search;
                d.kategori = filterState.kategori;
                d.status   = filterState.status;
            },
            error: function (xhr) {
                showLoadingOverlay(false);
                console.error('DataTables AJAX Error:', xhr.responseText);
            }
        },
        columns: [
            {
                data: null, orderable: false, className: 'no-export dt-center',
                render: function (d, t, row) { return '<input type="checkbox" class="row-check" value="' + row.id + '">'; }
            },
            {
                data: null, orderable: false, className: 'no-export dt-center p-3 align-middle',
                render: function (data, type, row) {
                    if (row.aset && row.aset.rfid_code) {
                        var qrCode = escHtmlJs(row.aset.rfid_code);
                        return '<div class="flex flex-col items-center justify-center gap-1.5 mx-auto select-none">'
                            + '<div class="js-zoom p-1 bg-white border border-gray-200 rounded-md shadow-xs cursor-zoom-in hover:border-emerald-400 transition" '
                            + 'data-zoom-src="https://api.qrserver.com/v1/create-qr-code/?size=250x250&amp;data=' + encodeURIComponent(row.aset.rfid_code) + '" data-zoom-title="Nomor IT: ' + qrCode + '">'
                            + '<img src="https://api.qrserver.com/v1/create-qr-code/?size=44x44&data=' + encodeURIComponent(row.aset.rfid_code) + '" class="w-11 h-11 block mx-auto">'
                            + '</div>'
                            + '<span class="bg-[#e6f8f3] text-[#1ab394] border border-[#a3e4d7] font-mono text-[10px] font-bold px-2 py-0.5 rounded tracking-wide">' + qrCode + '</span>'
                            + '</div>';
                    }
                    return '<div class="inline-flex flex-col items-center justify-center bg-gray-50 border border-dashed border-gray-300 rounded px-2 py-1 text-gray-400">'
                        + '<span class="text-[9px] font-semibold uppercase tracking-tighter">QR Belum Ada</span></div>';
                }
            },
            {
                data: null, orderable: false, className: 'col-left p-2.5 align-middle',
                render: function (data, type, row) {
                    var a       = row.aset || {};
                    var noAset  = a.no_aset ? escHtmlJs(a.no_aset) : '—';
                    var sap     = a.no_sap ? escHtmlJs(a.no_sap) : '—';
                    var garansi = a.nomor_garansi ? escHtmlJs(a.nomor_garansi) : '—';
                    var ref     = (row.no_edoc_referensi && row.no_edoc_referensi !== '—') ? escHtmlJs(row.no_edoc_referensi) : '—';
                    return '<div class="space-y-0.5 text-[10px] leading-relaxed font-mono text-left">'
                        + '<div class="font-sans font-bold text-gray-800 text-[11px]">' + escHtmlJs(a.nama || 'Unit Aset') + '</div>'
                        + '<div><span class="text-gray-400">No. Accounting:</span> <span class="font-bold text-gray-800">' + noAset + '</span></div>'
                        + '<div><span class="text-gray-400">Nomor SAP:</span> <span class="font-bold text-gray-800">' + sap + '</span></div>'
                        + '<div><span class="text-gray-400">Nomor Garansi:</span> <span class="font-bold text-gray-800">' + garansi + '</span></div>'
                        + '<div><span class="text-gray-400">eDoc Ref:</span> <span class="font-bold text-blue-700">' + ref + '</span></div>'
                        + '</div>';
                }
            },
            {
                data: null, orderable: false, className: 'col-left p-2.5 align-middle',
                render: function (data, type, row) {
                    if (row.detail_pindah) {
                        var p = row.detail_pindah;
                        var subDept = p.sub_departemen ? (' - ' + escHtmlJs(p.sub_departemen)) : '';
                        var ruanganHtml = p.ruangan ? ('<div><i class="fa fa-folder-open text-gray-400 mr-1"></i><span class="text-gray-600 font-medium">Ruang: ' + escHtmlJs(p.ruangan) + '</span></div>') : '';
                        return '<div class="text-[11px] text-gray-700 leading-snug space-y-0.5 text-left">'
                            + '<div><i class="fa fa-user text-gray-400 mr-1"></i><span class="font-bold">' + escHtmlJs(p.nama_penerima) + '</span></div>'
                            + '<div><i class="fa fa-building text-gray-400 mr-1"></i>' + escHtmlJs(p.departemen) + subDept + '</div>'
                            + ruanganHtml
                            + '<div class="text-[10px] text-gray-500"><i class="fa fa-map-marker text-gray-400 mr-1"></i>' + escHtmlJs(p.lokasi_ruang) + '</div>'
                            + '</div>';
                    }
                    return '<span class="text-gray-400 italic text-[10px]">Belum diinput</span>';
                }
            },
            {
                data: 'deskripsi', orderable: false, className: 'col-instruksi p-2.5 align-middle',
                render: function (data) { return '<div class="font-medium text-gray-700 text-xs">' + escHtmlJs(data || '—') + '</div>'; }
            },
            {
                data: null, orderable: false, className: 'dt-center p-2.5 align-middle',
                render: function (data, type, row) {
                    var k = (row.aset && row.aset.kategori && row.aset.kategori !== '—') ? escHtmlJs(row.aset.kategori) : '—';
                    return '<span class="inline-block bg-blue-50 text-blue-700 border border-blue-200 text-[10px] px-2 py-0.5 rounded font-bold font-mono">' + k + '</span>';
                }
            },
            {
                data: null, orderable: false, className: 'no-export dt-center p-2.5 align-middle',
                render: function (data, type, row) {
                    if (row.detail_pindah && row.detail_pindah.url_foto_bukti) {
                        var u = escHtmlJs(row.detail_pindah.url_foto_bukti);
                        return '<button type="button" data-zoom-src="' + u + '" data-zoom-title="Bukti Serah Terima" class="js-zoom w-9 h-9 rounded overflow-hidden border border-gray-200 shadow-xs cursor-zoom-in inline-block hover:border-blue-400 transition">'
                             + '<img src="' + u + '" class="w-full h-full object-cover"></button>';
                    }
                    return '<span class="text-gray-300 italic text-[10px]">—</span>';
                }
            },
            {
                data: null, orderable: false, className: 'dt-center p-2.5 align-middle whitespace-nowrap',
                render: function (data, type, row) { return renderStatusBadge(row.status); }
            },
            {
                data: null, orderable: false, className: 'col-left col-proses p-2.5 align-middle',
                render: function (data, type, row) { return renderRiwayatProses(row); }
            },
            {
                data: null, orderable: false, className: 'no-export dt-center p-2.5 align-middle',
                render: function (data, type, row) {
                    return '<div class="flex flex-col gap-1 items-center justify-center w-full max-w-[120px] mx-auto">'
                        + '<button type="button" onclick="bukaModalHistoriKirim(' + row.id + ')" class="w-full bg-[#f8fbfa] border border-[#1c84c6] text-[#1c84c6] hover:bg-[#1c84c6] hover:text-white px-1.5 py-1 rounded text-[9px] font-bold cursor-pointer transition shadow-3xs outline-none"><i class="fa fa-history mr-1"></i>Activity Log</button>'
                        + '<button type="button" onclick="bukaModalEditDistribusi(' + row.id + ')" class="w-full bg-white text-amber-600 border border-amber-500 py-1 rounded text-[9px] font-bold hover:bg-amber-500 hover:text-white transition shadow-3xs cursor-pointer"><i class="fa fa-pencil mr-1"></i>Edit Data</button>'
                        + '</div>';
                }
            },
            {
                data: 'spek_text', orderable: false, visible: false, defaultContent: ''
            }
        ],
        dom: 'Brt',
        buttons: [
            { extend: 'copy',  text: '<i class="fa fa-files-o mr-1"></i>', exportOptions: exportOpts },
            { extend: 'csv',   text: 'CSV',   filename: 'distribusi-barang', exportOptions: exportOpts },
            { extend: 'excel', text: 'Excel', filename: 'distribusi-barang', exportOptions: exportOpts },
            { extend: 'pdf',   text: 'PDF',   filename: 'distribusi-barang', orientation: 'landscape', pageSize: 'A4', exportOptions: exportOpts },
            { extend: 'print', text: 'Print', exportOptions: exportOpts }
        ],
        pageLength: 25,
        ordering: false,
        language: {
            processing: '',
            emptyTable: '<div class="text-center py-8 text-gray-400"><i class="fa fa-inbox text-2xl text-gray-300 block mb-2 opacity-50"></i>Belum ada data distribusi yang sesuai filter.</div>'
        },
        drawCallback: function (settings) {
            var api  = new $.fn.dataTable.Api(settings);
            var json = settings.json || {};
            rowCache = {};
            (json.data || []).forEach(function (r) { rowCache[r.id] = r; });
            renderMobileCardsFromAjax(json);
            updatePaginationUI(api);
            updateSelectionUI();
        }
    });

    distributionTable.buttons().container().appendTo('#dt-buttons-container');
});

// ─── SILENT ANTI-DUPLIKAT & + KETIK BARU ───────────────────────
function cariDistOpsiMasterCocok(fieldId, rawText) {
    const targetNorm = _distNormalizeKey(rawText);
    if (!targetNorm) return null;

    const listWrapper = document.getElementById('list-options-' + fieldId);
    if (!listWrapper) return null;

    let found = null;
    listWrapper.querySelectorAll('.combobox-option').forEach(el => {
        if (found) return;
        const optVal   = el.getAttribute('data-value') || '';
        const optLabel = el.querySelector('span')?.textContent.trim() || optVal;
        if (_distNormalizeKey(optVal) === targetNorm || _distNormalizeKey(optLabel) === targetNorm) {
            found = { value: optVal, label: optLabel };
        }
    });
    return found;
}

function syncDistManualToHidden(fieldId, val) {
    const hiddenInput   = document.getElementById(fieldId);
    const cleaned       = _distCleanSpaces(val);
    const matchedMaster = cariDistOpsiMasterCocok(fieldId, cleaned);
    const finalValue    = matchedMaster ? matchedMaster.value : cleaned;

    if (hiddenInput) {
        hiddenInput.value = finalValue;
    }
}

function toggleDistInputManualField(fieldId) {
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
            syncDistManualToHidden(fieldId, inputManual.value);
        }
    } else {
        const typedVal = _distCleanSpaces(inputManual.value);
        if (typedVal !== '') {
            const matchedOpt = cariDistOpsiMasterCocok(fieldId, typedVal);
            if (matchedOpt) {
                pilihDistCombobox(fieldId, matchedOpt.value, matchedOpt.label);
                if (fieldId === 'direct-departemen') updateSubDepartemenOptions(matchedOpt.value);
                if (fieldId === 'edit-select-departemen') updateSubDepartemenOptionsEdit(matchedOpt.value, null);
            }
        }
        inputManual.classList.add('hidden');
        selectBox.classList.remove('hidden');
        if (toggleBtnTxt) toggleBtnTxt.innerText = '+ Ketik Baru';
    }
}

function toggleDistDivisiManualMode(prefix) {
    const divId    = prefix === 'direct' ? 'direct-departemen' : 'edit-select-departemen';
    const subId    = prefix === 'direct' ? 'direct-sub-departemen' : 'edit-select-sub-departemen';
    const starId   = prefix === 'direct' ? 'star-direct-sub-dept' : 'star-edit-sub-dept';
    const inputMan = document.getElementById('input-manual-' + divId);
    const isSwitchingToManual = inputMan && inputMan.classList.contains('hidden');

    toggleDistInputManualField(divId);

    if (isSwitchingToManual) {
        handleDistDivisiManualTyping(prefix, inputMan.value);
    } else {
        const subInputManual = document.getElementById('input-manual-' + subId);
        const subSelectBox   = document.getElementById('select-box-' + subId);
        const toggleTxt      = document.getElementById('txt-toggle-' + subId);
        const starSub        = document.getElementById(starId);
        const subHidden      = document.getElementById(subId);

        if (subInputManual && !subInputManual.classList.contains('hidden')) {
            subInputManual.classList.add('hidden');
            subSelectBox.classList.remove('hidden');
            if (toggleTxt) toggleTxt.innerText = '+ Ketik Baru';
        }
        if (starSub) starSub.classList.add('hidden');
        if (subInputManual) subInputManual.required = false;
        if (subHidden) subHidden.required = false;

        const currentMasterDiv = document.getElementById(divId)?.value || '';
        if (prefix === 'direct') updateSubDepartemenOptions(currentMasterDiv);
        else updateSubDepartemenOptionsEdit(currentMasterDiv, null);
    }
}

function handleDistDivisiManualTyping(prefix, divisiVal) {
    const divId  = prefix === 'direct' ? 'direct-departemen' : 'edit-select-departemen';
    const subId  = prefix === 'direct' ? 'direct-sub-departemen' : 'edit-select-sub-departemen';
    const starId = prefix === 'direct' ? 'star-direct-sub-dept' : 'star-edit-sub-dept';

    syncDistManualToHidden(divId, divisiVal);

    const subInputManual = document.getElementById('input-manual-' + subId);
    const subSelectBox   = document.getElementById('select-box-' + subId);
    const toggleTxt      = document.getElementById('txt-toggle-' + subId);
    const starSub        = document.getElementById(starId);
    const subHidden      = document.getElementById(subId);

    if (_distCleanSpaces(divisiVal) !== '') {
        if (subInputManual && subInputManual.classList.contains('hidden')) {
            subSelectBox.classList.add('hidden');
            subInputManual.classList.remove('hidden');
            if (toggleTxt) toggleTxt.innerText = '← Pilih Dari Master';
        }
        if (starSub) starSub.classList.remove('hidden');
        if (subInputManual) subInputManual.required = true;
        if (subHidden) {
            subHidden.required = true;
            syncDistManualToHidden(subId, subInputManual.value);
        }
    } else {
        if (starSub) starSub.classList.add('hidden');
        if (subInputManual) subInputManual.required = false;
        if (subHidden) subHidden.required = false;
    }
}

function toggleDistSubDeptManualWithGuard(prefix) {
    const divId         = prefix === 'direct' ? 'direct-departemen' : 'edit-select-departemen';
    const subId         = prefix === 'direct' ? 'direct-sub-departemen' : 'edit-select-sub-departemen';
    const currentDivisi = document.getElementById(divId)?.value || '';

    if (!_distCleanSpaces(currentDivisi)) {
        alert('⚠️ Harap pilih atau ketik Divisi terlebih dahulu sebelum menambahkan Departemen turunan.');
        return;
    }
    toggleDistInputManualField(subId);
}

function resetAllDistManualFields(containerSelector) {
    document.querySelectorAll(containerSelector + ' [id^="input-manual-"]').forEach(inp => {
        inp.value = '';
        inp.classList.add('hidden');
        inp.required = false;
    });
    document.querySelectorAll(containerSelector + ' [id^="select-box-"]').forEach(box => {
        box.classList.remove('hidden');
    });
    document.querySelectorAll(containerSelector + ' [id^="txt-toggle-"]').forEach(txt => {
        txt.innerText = '+ Ketik Baru';
    });
    document.querySelectorAll(containerSelector + ' [id^="star-"]').forEach(st => {
        st.classList.add('hidden');
    });
}

// ─── ENGINE GLOBAL SEARCHABLE COMBOBOX ─────────────────────────
function toggleDistCombobox(fieldId, forceOpen = null) {
    const menu        = document.getElementById('menu-combobox-' + fieldId);
    const arrow       = document.getElementById('arrow-' + fieldId);
    const searchInput = document.getElementById('search-input-' + fieldId);
    const wrapper     = document.getElementById('combobox-wrapper-' + fieldId);
    if (!menu) return;

    const isOpen = forceOpen !== null ? forceOpen : menu.classList.contains('hidden');

    document.querySelectorAll('[id^="menu-combobox-"]').forEach(m => {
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
            filterDistComboboxOptions(fieldId, '');
            setTimeout(() => searchInput.focus(), 60);
        }
    } else {
        menu.classList.add('hidden');
        if (arrow) arrow.classList.remove('rotate-180');
        if (wrapper) wrapper.classList.remove('z-50');
    }
}

function filterDistComboboxOptions(fieldId, query) {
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
}

function pilihDistCombobox(fieldId, value, displayLabel) {
    const inputHidden  = document.getElementById(fieldId);
    const labelDisplay = document.getElementById('label-select-' + fieldId);
    const btnSelect    = document.getElementById('btn-select-' + fieldId);
    const defaultName  = distComboboxLabels[fieldId] || fieldId;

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

    toggleDistCombobox(fieldId, false);
}

function setDistComboboxValue(fieldId, value, customLabel = null) {
    const wrapper = document.getElementById('list-options-' + fieldId);
    let label = customLabel;

    if (!label && wrapper && value) {
        const matchedOption = wrapper.querySelector(`.combobox-option[data-value="${CSS.escape(String(value))}"]`);
        if (matchedOption) {
            label = matchedOption.querySelector('span')?.textContent.trim();
        }
    }

    pilihDistCombobox(fieldId, value, label || value);
}

document.addEventListener('click', function(e) {
    if (!e.target.closest('.custom-combobox-wrapper')) {
        document.querySelectorAll('[id^="menu-combobox-"]').forEach(m => m.classList.add('hidden'));
        document.querySelectorAll('[id^="arrow-"]').forEach(a => a.classList.remove('rotate-180'));
        document.querySelectorAll('.custom-combobox-wrapper').forEach(w => w.classList.remove('z-50'));
    }
});

// ── TAHAP 1: FILTER BY NOMOR ──
function filterAsetByNomor(keyword) {
    var box = document.getElementById('box-hasil-cari-nomor');
    var q = keyword.trim().toLowerCase();

    if (q.length < 2) {
        box.innerHTML = '<div class="p-3 text-center text-xs text-gray-400 italic">Masukkan minimal 2 karakter untuk mencari unit ready...</div>';
        return;
    }

    var filtered = poolAsetReady.filter(function(item) {
        return (item.no_aset && item.no_aset.toLowerCase().includes(q)) ||
               (item.no_sap && item.no_sap.toLowerCase().includes(q)) ||
               (item.rfid_code && item.rfid_code.toLowerCase().includes(q)) ||
               (item.hostname && item.hostname.toLowerCase().includes(q)) ||
               (item.serial_number && item.serial_number.toLowerCase().includes(q));
    });

    if (filtered.length === 0) {
        box.innerHTML = '<div class="p-3 text-center text-xs text-gray-400 italic">Tidak ditemukan nomor unit yang cocok dalam status ready.</div>';
        return;
    }

    box.innerHTML = filtered.map(function(item) {
        return '<div class="p-2.5 hover:bg-emerald-50 cursor-pointer transition flex items-center justify-between" onclick="pilihUnitAset(' + item.id + ')">'
             + '  <div class="font-mono text-xs">'
             + '    <b class="text-emerald-700">' + escHtmlJs(item.no_aset || '—') + '</b>'
             + '    <span class="text-gray-700 font-sans font-semibold ml-2">' + escHtmlJs(item.nama) + '</span>'
             + '    <div class="text-[10px] text-gray-400">SAP: ' + escHtmlJs(item.no_sap || '—') + ' | QR: ' + escHtmlJs(item.rfid_code || '—') + (item.hostname ? ' | Host: ' + escHtmlJs(item.hostname) : '') + '</div>'
             + '  </div>'
             + '  <span class="px-2 py-1 bg-[#1ab394] text-white rounded text-[10px] font-bold">Pilih &rarr;</span>'
             + '</div>';
    }).join('');
}

function pilihUnitAset(id) {
    var aset = poolAsetReady.find(function(a) { return a.id === id; });
    if (!aset) return;

    document.getElementById('selected-distribusi-aset-id').value = aset.id;
    document.getElementById('disp-no-aset').textContent = aset.no_aset || '—';
    document.getElementById('disp-nama-aset').textContent = aset.nama;
    document.getElementById('disp-sap').textContent = aset.no_sap || '—';
    document.getElementById('disp-qr').textContent = aset.rfid_code || '—';
    document.getElementById('disp-garansi').textContent = aset.nomor_garansi || '—';

    document.getElementById('disp-jenis').textContent = aset.jenis ? '(' + aset.jenis + ')' : '';
    var specBox = document.getElementById('disp-specs');
    if (aset.specs && aset.specs.length) {
        specBox.innerHTML = aset.specs.map(function(s) {
            return '<div>' + escHtmlJs(s.label) + ': <b class="text-gray-900">' + escHtmlJs(String(s.value)) + '</b></div>';
        }).join('');
    } else {
        specBox.innerHTML = '<div class="col-span-2 text-gray-400 italic">Belum ada spesifikasi tercatat pada unit ini.</div>';
    }

    document.getElementById('input-cari-nomor-distribusi').value = '';
    document.getElementById('box-hasil-cari-nomor').classList.add('hidden');
    document.getElementById('card-unit-terpilih').classList.remove('hidden');

    var section2 = document.getElementById('section-input-data-distribusi');
    section2.classList.remove('opacity-50', 'pointer-events-none');

    var btnSubmit = document.getElementById('btn-submit-tugas');
    btnSubmit.classList.remove('opacity-50', 'pointer-events-none');
}

function resetPilihanUnit() {
    document.getElementById('selected-distribusi-aset-id').value = '';
    document.getElementById('card-unit-terpilih').classList.add('hidden');
    document.getElementById('box-hasil-cari-nomor').classList.remove('hidden');
    document.getElementById('box-hasil-cari-nomor').innerHTML = '<div class="p-3 text-center text-xs text-gray-400 italic">Masukkan minimal 2 karakter untuk mencari unit ready...</div>';
    document.getElementById('disp-specs').innerHTML = '';
    document.getElementById('disp-jenis').textContent = '';

    var section2 = document.getElementById('section-input-data-distribusi');
    section2.classList.add('opacity-50', 'pointer-events-none');

    var btnSubmit = document.getElementById('btn-submit-tugas');
    btnSubmit.classList.add('opacity-50', 'pointer-events-none');
}

function populateSubDeptList(listWrapperId, fieldId, deptName, targetSubDeptVal) {
    const subListWrapper = document.getElementById(listWrapperId);
    if (!subListWrapper) return;

    subListWrapper.innerHTML = '';
    if (!deptName) {
        subListWrapper.innerHTML = '<li class="p-3 text-center text-gray-400 italic text-xs placeholder-item">Pilih Divisi terlebih dahulu</li>';
        if (!targetSubDeptVal) setDistComboboxValue(fieldId, '');
        return;
    }

    const normVal = deptName.trim().toLowerCase();
    let optionsList = [];

    const matched = Array.isArray(departemenMaster) ? departemenMaster.find(function(d) {
        return d.nama_departemen && d.nama_departemen.toLowerCase() === normVal;
    }) : null;

    if (matched && matched.sub_departemen && matched.sub_departemen.length > 0) {
        optionsList = matched.sub_departemen.map(s => s.nama_sub_departemen);
    } else if (fallbackSubDept[normVal]) {
        optionsList = fallbackSubDept[normVal];
    }

    if (optionsList.length > 0) {
        optionsList.forEach(val => {
            const isMatch = targetSubDeptVal && _distNormalizeKey(targetSubDeptVal) === _distNormalizeKey(val);
            const li = document.createElement('li');
            li.className = `combobox-option px-2.5 py-1.5 rounded hover:bg-emerald-50 hover:text-[#1ab394] cursor-pointer flex justify-between items-center transition select-none ${isMatch ? 'bg-emerald-50 text-[#1ab394] font-bold' : ''}`;
            li.setAttribute('data-value', val);
            li.setAttribute('data-search', String(val).toLowerCase());
            li.onclick = function() { pilihDistCombobox(fieldId, val, val); };
            li.innerHTML = `<span>${escHtmlJs(val)}</span><i class="fa fa-check text-emerald-600 text-xs ${isMatch ? '' : 'hidden'} check-icon"></i>`;
            subListWrapper.appendChild(li);
        });

        const emptyLi = document.createElement('li');
        emptyLi.className = 'empty-search-notice p-3 text-center text-gray-400 italic text-xs hidden';
        emptyLi.textContent = 'Departemen tidak ditemukan';
        subListWrapper.appendChild(emptyLi);
    } else {
        subListWrapper.innerHTML = '<li class="p-3 text-center text-gray-400 italic text-xs">Tidak ada data departemen di master untuk divisi ini</li>';
    }

    if (targetSubDeptVal && targetSubDeptVal !== '—') {
        setDistComboboxValue(fieldId, targetSubDeptVal, targetSubDeptVal);
    } else {
        setDistComboboxValue(fieldId, '');
    }
}

function updateSubDepartemenOptions(val) {
    populateSubDeptList('list-options-direct-sub-departemen', 'direct-sub-departemen', val, '');
}

function updateSubDepartemenOptionsEdit(deptVal, selectedSub) {
    populateSubDeptList('list-options-edit-select-sub-departemen', 'edit-select-sub-departemen', deptVal, selectedSub || '');
}

function generateHostnameAutoEditDist() {
    var jenisVal = _distCleanSpaces(document.getElementById('edit-hidden-jenis')?.value || '');
    fetch('/api/generate-hostname?prefix=' + encodeURIComponent(jenisVal))
        .then(function (res) { return res.json(); })
        .then(function (data) {
            if (data.success && data.hostname) {
                var hostInput = document.getElementById('edit-hostname');
                if (hostInput) hostInput.value = data.hostname;
            }
        })
        .catch(function (err) { console.error('Hostname generation failed:', err); });
}

function triggerKonfirmasiSubmitDistribusi() {
    var toastEl = document.getElementById('warn-form-penugasan-normal');
    var errors  = [];
    var firstInvalidEl = null;

    ['no_edoc_referensi', 'deskripsi', 'direct-nama-penerima'].forEach(function (id) {
        var el = document.getElementById(id);
        if (el && el.value) el.value = _distCleanSpaces(el.value);
    });

    var asetId = document.getElementById('selected-distribusi-aset-id').value;
    if (!asetId) {
        errors.push('Silakan pilih salah satu nomor unit aset ready.');
    }

    var namaPenerima = document.getElementById('direct-nama-penerima');
    if (!namaPenerima || !namaPenerima.value.trim()) {
        namaPenerima.classList.add('!border-red-500', '!bg-red-50/50');
        errors.push('Nama Penerima wajib diisi.');
        if (!firstInvalidEl) firstInvalidEl = namaPenerima;
    } else {
        namaPenerima.classList.remove('!border-red-500', '!bg-red-50/50');
    }

    var deptVal = document.getElementById('direct-departemen')?.value || '';
    if (!deptVal.trim()) {
        var btnDept = document.getElementById('btn-select-direct-departemen');
        if (btnDept) btnDept.classList.add('!border-red-500', '!bg-red-50/50');
        errors.push('Divisi tujuan wajib dipilih atau diisi.');
    }

    var lokVal = document.getElementById('direct-lokasi')?.value || '';
    if (!lokVal.trim()) {
        var btnLok = document.getElementById('btn-select-direct-lokasi');
        if (btnLok) btnLok.classList.add('!border-red-500', '!bg-red-50/50');
        errors.push('Lokasi Kantor tujuan wajib dipilih atau diisi.');
    }

    if (errors.length > 0) {
        toastEl.innerHTML = '<div class="p-3 bg-red-50 border border-red-200 text-red-700 rounded text-xs font-bold flex items-center gap-2"><i class="fa fa-exclamation-triangle"></i><span>' + escHtmlJs(errors[0]) + '</span></div>';
        toastEl.classList.remove('hidden');
        if (firstInvalidEl) firstInvalidEl.focus();
        return;
    }

    toastEl.classList.add('hidden');
    document.getElementById('modal-warning-distribusi').classList.remove('hidden');
}

function tutupModalWarningDistribusi() {
    document.getElementById('modal-warning-distribusi').classList.add('hidden');
}

function kirimFormAjax(form) {
    return fetch(form.action, {
        method: 'POST',
        body: new FormData(form),
        headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
        credentials: 'same-origin'
    }).then(function (res) {
        return res.json().catch(function () { return {}; }).then(function (json) {
            if (!res.ok || json.ok === false) {
                var msg = json.message
                    || (json.errors ? (Object.values(json.errors)[0] || [])[0] : null)
                    || (res.status === 419 ? 'Sesi habis. Muat ulang halaman lalu coba lagi.'
                    : res.status === 413 ? 'Ukuran file terlalu besar untuk server. Perkecil foto lalu coba lagi.'
                    : 'Terjadi kesalahan (HTTP ' + res.status + ').');
                throw new Error(msg);
            }
            return json;
        });
    });
}

function tampilPesanForm(box, pesan) {
    box.innerHTML = '<div class="p-3 bg-red-50 border border-red-200 text-red-700 rounded text-xs font-bold flex items-center gap-2">'
                  + '<i class="fa fa-exclamation-triangle"></i><span>' + escHtmlJs(pesan) + '</span></div>';
    box.classList.remove('hidden');
    if (box.scrollIntoView) box.scrollIntoView({ block: 'nearest', behavior: 'smooth' });
}

function eksekusiSubmitDistribusi() {
    tutupModalWarningDistribusi();
    var form = document.getElementById('form-tugas-distribusi');
    var box  = document.getElementById('warn-form-penugasan-normal');
    var btn  = document.getElementById('btn-submit-tugas');
    box.classList.add('hidden');
    btn.classList.add('opacity-50', 'pointer-events-none');

    kirimFormAjax(form)
        .then(function () { window.location.reload(); })
        .catch(function (err) {
            tampilPesanForm(box, err.message);
            btn.classList.remove('opacity-50', 'pointer-events-none');
        });
}

function eksekusiSubmitEdit() {
    document.getElementById('modal-warning-edit').classList.add('hidden');
    var box = document.getElementById('edit-form-error');
    var btn = document.querySelector('#modal-edit-distribusi button[onclick="triggerKonfirmasiSubmitEdit()"]');
    box.classList.add('hidden');
    if (btn) btn.classList.add('opacity-50', 'pointer-events-none');

    kirimFormAjax(document.getElementById('form-edit-distribusi'))
        .then(function () { window.location.reload(); })
        .catch(function (err) {
            tampilPesanForm(box, err.message);
            if (btn) btn.classList.remove('opacity-50', 'pointer-events-none');
        });
}

function bukaModalTugasDistribusi() {
    document.body.style.overflow = 'hidden';
    document.getElementById('modal-tugas-distribusi').classList.remove('hidden');

    document.getElementById('form-tugas-distribusi').reset();
    document.getElementById('input-cari-nomor-distribusi').value = '';
    resetAllDistManualFields('#modal-tugas-distribusi');

    var warnBox = document.getElementById('warn-form-penugasan-normal');
    warnBox.innerHTML = ''; warnBox.classList.add('hidden');
    resetPilihanUnit();

    setDistComboboxValue('direct-departemen', '');
    setDistComboboxValue('direct-sub-departemen', '');
    setDistComboboxValue('direct-lokasi', '');
    setDistComboboxValue('direct-ruangan', '');
    updateSubDepartemenOptions('');
}

function tutupModalTugasDistribusi() {
    document.getElementById('modal-tugas-distribusi').classList.add('hidden');
    document.body.style.overflow = '';
}

function bangunInputSpesifikasi(f) {
    var keyRaw   = String(f.key || '').trim();
    var nama     = 'edit_spec[' + escHtmlJs(keyRaw) + ']';
    var cls      = 'w-full border border-gray-300 rounded px-2.5 py-1.5 text-xs focus:outline-none focus:border-[#1ab394] font-medium';
    var val      = (f.value === null || f.value === undefined) ? '' : String(f.value).trim();
    var opts     = f.options || [];
    var tipe     = (f.input_type || 'text').toLowerCase();
    var wajib    = f.is_required ? ' <span class="text-red-500">*</span>' : '';
    var ph       = f.placeholder ? ' placeholder="' + escHtmlJs(f.placeholder) + '"' : '';
    var domId    = 'edit_dyn_spec_' + keyRaw;
    var hasOpts  = (opts.length > 0 || tipe === 'select' || tipe === 'dropdown');

    var headerHtml = '<div class="flex justify-between items-center mb-1">'
        + '<label class="block text-[11px] font-bold text-gray-700 uppercase">' + escHtmlJs(f.label) + wajib + '</label>';

    if (hasOpts) {
        headerHtml += '<button type="button" onclick="toggleDistInputManualField(\'' + domId + '\')"'
            + ' class="text-[9px] text-[#1ab394] font-bold hover:underline cursor-pointer border-0 bg-transparent p-0">'
            + '<span id="txt-toggle-' + domId + '">+ Ketik Baru</span>'
            + '</button>';
    }
    headerHtml += '</div>';

    var bodyHtml = '';
    if (hasOpts) {
        var daftar = opts.slice();
        if (val !== '' && !daftar.some(o => _distNormalizeKey(o) === _distNormalizeKey(val))) {
            daftar.push(val);
        }

        bodyHtml = '<div class="relative custom-combobox-wrapper" id="combobox-wrapper-' + domId + '">'
            + '<input type="text" id="input-manual-' + domId + '"'
            + ' placeholder="Ketik ' + escHtmlJs(f.label) + ' baru..." oninput="syncDistManualToHidden(\'' + domId + '\', this.value)"'
            + ' class="hidden ' + cls + '">'
            + '<div id="select-box-' + domId + '">'
            + '<input type="hidden" name="' + nama + '" id="' + domId + '" value="' + escHtmlJs(val) + '">'
            + '<button type="button" id="btn-select-' + domId + '" onclick="toggleDistCombobox(\'' + domId + '\')"'
            + ' class="w-full bg-white border border-gray-300 rounded px-2.5 py-1.5 text-xs text-left flex justify-between items-center focus:outline-none focus:border-[#1ab394] transition-colors cursor-pointer">'
            + '<span id="label-select-' + domId + '" class="font-medium text-gray-700 truncate">' + (escHtmlJs(val) || '-- Pilih --') + '</span>'
            + '<i class="fa fa-chevron-down text-gray-400 text-[10px] ml-2 transition-transform duration-200" id="arrow-' + domId + '"></i>'
            + '</button>'
            + '<div id="menu-combobox-' + domId + '" class="hidden absolute z-50 left-0 right-0 mt-1 bg-white border border-gray-200 rounded shadow-xl overflow-hidden animate-fadeIn">'
            + '<div class="p-2 border-b border-gray-100 bg-gray-50 flex items-center gap-1.5">'
            + '<i class="fa fa-search text-gray-400 text-xs ml-1.5"></i>'
            + '<input type="text" id="search-input-' + domId + '" oninput="filterDistComboboxOptions(\'' + domId + '\', this.value)"'
            + ' placeholder="Cari ' + escHtmlJs(f.label) + '..." autocomplete="off"'
            + ' class="w-full bg-transparent border-0 px-2 py-1 text-xs text-gray-700 focus:outline-none font-medium">'
            + '</div>'
            + '<ul id="list-options-' + domId + '" class="max-h-48 overflow-y-auto m-0 p-1 list-none space-y-0.5 text-xs text-gray-700">'
            + daftar.map(function (o) {
                var matched = _distNormalizeKey(o) === _distNormalizeKey(val);
                return '<li onclick="pilihDistCombobox(\'' + domId + '\', \'' + escHtmlJs(o) + '\', \'' + escHtmlJs(o) + '\')"'
                    + ' class="combobox-option px-2.5 py-1.5 rounded hover:bg-emerald-50 hover:text-[#1ab394] cursor-pointer flex justify-between items-center transition select-none ' + (matched ? 'bg-emerald-50 text-[#1ab394] font-bold' : '') + '"'
                    + ' data-value="' + escHtmlJs(o) + '"'
                    + ' data-search="' + escHtmlJs(String(o).toLowerCase()) + '">'
                    + '<span>' + escHtmlJs(o) + '</span>'
                    + '<i class="fa fa-check text-emerald-600 text-xs ' + (matched ? '' : 'hidden') + ' check-icon"></i>'
                    + '</li>';
            }).join('')
            + '<li class="empty-search-notice p-3 text-center text-gray-400 italic text-xs hidden">Pilihan tidak ditemukan</li>'
            + '</ul></div></div></div>';
    } else if (tipe === 'textarea') {
        bodyHtml = '<textarea name="' + nama + '" rows="2" class="' + cls + '"' + ph + '>' + escHtmlJs(val) + '</textarea>';
    } else {
        var t = 'text';
        if (tipe === 'number' && (val === '' || !isNaN(Number(val)))) t = 'number';
        if (tipe === 'date' && (val === '' || /^\d{4}-\d{2}-\d{2}$/.test(val))) t = 'date';
        bodyHtml = '<input type="' + t + '" name="' + nama + '" value="' + escHtmlJs(val) + '"' + ph + ' class="' + cls + '">';
    }

    return '<div>' + headerHtml + bodyHtml + '</div>';
}

function isiFormEditAset(aset) {
    var e = (aset && aset.edit) ? aset.edit : {};
    function set(id, v) { var el = document.getElementById(id); if (el) el.value = (v === null || v === undefined) ? '' : v; }

    set('edit-no-aset', e.no_aset);
    set('edit-no-sap', e.no_sap);
    set('edit-hostname', e.hostname);
    set('edit-nomor-dokumen', e.nomor_dokumen);
    set('edit-serial-number', e.serial_number);

    var bv = _distCleanSpaces(e.brand || '');
    setDistComboboxValue('edit-brand', bv, bv);

    set('edit-tipe', e.tipe);
    set('edit-tahun-pembelian', e.tahun_pembelian);

    var kondisiNorm = (e.kondisi === 'dengan_catatan' || e.kondisi === 'rusak_ringan' || e.kondisi === 'rusak_berat')
        ? 'dengan_catatan'
        : 'aman';
    set('edit-kondisi', kondisiNorm);
    set('edit-keterangan-aset', e.keterangan);

    var katKode = (aset && aset.jenis) ? aset.jenis : '';
    var katNama = e.kategori_nama ? e.kategori_nama : '';
    var katText = katNama
        ? (katKode && katNama !== katKode ? katNama + ' (' + katKode + ')' : katNama)
        : (katKode || '—');

    document.getElementById('edit-hidden-jenis').value      = katKode;
    document.getElementById('edit-jenis-label').value       = katText;
    document.getElementById('edit-qr-label').textContent    = e.rfid_code ? e.rfid_code : 'Belum Terbit';
    document.getElementById('label-edit-no-aset').textContent = e.no_aset || '';

    var specs = e.spec_fields || [];
    document.getElementById('edit-spec-container').innerHTML = specs.map(bangunInputSpesifikasi).join('');
    document.getElementById('edit-spec-empty').classList[specs.length ? 'add' : 'remove']('hidden');
}

function bukaModalEditDistribusi(id) {
    var row = rowCache[id];
    if (!row) { alert('Data baris tidak ditemukan. Muat ulang halaman lalu coba lagi.'); return; }
    var p = row.detail_pindah || {};

    var form = document.getElementById('form-edit-distribusi');
    form.reset();
    resetAllDistManualFields('#modal-edit-distribusi');
    form.action = urlUpdateDistribusi(id);

    document.getElementById('edit-spec-container').innerHTML = '';
    document.getElementById('edit-spec-empty').classList.add('hidden');
    document.getElementById('label-edit-no-aset').textContent = (row.aset && row.aset.no_aset) ? row.aset.no_aset : '';
    document.getElementById('edit-jenis-label').value       = (row.aset && row.aset.kategori) ? row.aset.kategori : '—';
    document.getElementById('edit-hidden-jenis').value      = (row.aset && row.aset.kategori && row.aset.kategori !== '—') ? row.aset.kategori : '';
    document.getElementById('edit-qr-label').textContent    = (row.aset && row.aset.rfid_code) ? row.aset.rfid_code : 'Belum Terbit';

    document.getElementById('edit-input-deskripsi').value  = row.deskripsi || '';
    document.getElementById('edit-input-no-edoc').value    = p.no_edoc_referensi || '';
    document.getElementById('edit-input-penerima').value   = p.nama_penerima || '';
    document.getElementById('edit-input-keterangan').value = p.keterangan_lapangan || '';

    document.getElementById('edit-form-error').classList.add('hidden');

    var deptVal = (p.departemen && p.departemen !== '—') ? p.departemen : '';
    var subVal  = (p.sub_departemen && p.sub_departemen !== '—') ? p.sub_departemen : '';
    var lokVal  = (p.lokasi_ruang && p.lokasi_ruang !== '—') ? p.lokasi_ruang : '';
    var rngVal  = (p.ruangan && p.ruangan !== '—') ? p.ruangan : '';

    setDistComboboxValue('edit-select-departemen', deptVal, deptVal);
    updateSubDepartemenOptionsEdit(deptVal, subVal);
    setDistComboboxValue('edit-select-ruangan', rngVal, rngVal);
    setDistComboboxValue('edit-select-lokasi', lokVal, lokVal);

    document.body.style.overflow = 'hidden';
    $('#modal-edit-distribusi').removeClass('hidden');

    editAsetReady = false;
    var loading = document.getElementById('edit-aset-loading');
    loading.classList.remove('hidden');

    fetch(urlHistoriDistribusi(id), { headers: { 'Accept': 'application/json' } })
        .then(function (res) { if (!res.ok) throw new Error('HTTP ' + res.status); return res.json(); })
        .then(function (data) {
            if (!data.aset) throw new Error('Data unit tidak ditemukan');
            isiFormEditAset(data.aset);
            editAsetReady = true;
        })
        .catch(function (err) {
            console.error('Gagal memuat data unit:', err);
            alert('Gagal memuat data unit untuk diedit (' + err.message + '). Tutup dan coba lagi.');
        })
        .finally(function () { loading.classList.add('hidden'); });
}

function tutupModalEditDistribusi() {
    $('#modal-edit-distribusi').addClass('hidden');
    document.body.style.overflow = '';
}

function triggerKonfirmasiSubmitEdit() {
    if (!editAsetReady) {
        alert('Data unit belum selesai dimuat. Tunggu sebentar lalu coba lagi.');
        return;
    }

    ['edit-no-aset', 'edit-no-sap', 'edit-hostname', 'edit-nomor-dokumen', 'edit-serial-number', 'edit-tipe', 'edit-input-penerima', 'edit-input-no-edoc'].forEach(function (id) {
        var el = document.getElementById(id);
        if (el && el.value) el.value = _distCleanSpaces(el.value);
    });

    var wajib = [
        ['edit-no-aset', 'No. Accounting'],
        ['edit-no-sap', 'Nomor SAP'],
        ['edit-input-penerima', 'Nama Penerima']
    ];
    for (var i = 0; i < wajib.length; i++) {
        if (!document.getElementById(wajib[i][0]).value.trim()) {
            alert(wajib[i][1] + ' wajib diisi.');
            document.getElementById(wajib[i][0]).focus();
            return;
        }
    }
    if (!document.getElementById('edit-select-departemen').value.trim()) { alert('Divisi wajib dipilih atau diisi.'); return; }
    if (!document.getElementById('edit-select-lokasi').value.trim())     { alert('Lokasi Kantor wajib dipilih atau diisi.'); return; }
    document.getElementById('modal-warning-edit').classList.remove('hidden');
}

function bukaModalHistoriKirim(taskId) {
    var identitasBox = document.getElementById('kirim-identitas-content');
    var spekWrap     = document.getElementById('wrap-kirim-spesifikasi');
    var spekBox      = document.getElementById('kirim-spesifikasi-content');
    var timelineBox  = document.getElementById('kirim-timeline');

    identitasBox.innerHTML = '<div class="text-center text-gray-400 italic py-1"><i class="fa fa-spinner fa-spin mr-1"></i> Memuat detail unit...</div>';
    timelineBox.innerHTML  = '<div class="text-center text-gray-400 italic py-1"><i class="fa fa-spinner fa-spin mr-1"></i> Mengambil jejak aktivitas...</div>';
    spekWrap.classList.add('hidden');

    document.body.style.overflow = 'hidden';
    document.getElementById('modal-histori-kirim').classList.remove('hidden');

    fetch(urlHistoriDistribusi(taskId))
        .then(function (res) {
            if (!res.ok) throw new Error('HTTP ' + res.status);
            return res.json();
        })
        .then(function (data) {
            if (data.aset && data.aset.identitas) {
                var ids = data.aset.identitas;
                var idHtml = '<div class="grid grid-cols-[auto_1fr] gap-x-5 gap-y-2 text-[11px]">';
                Object.entries(ids).forEach(function ([label, val]) {
                    if (!val || val === '—') return;
                    idHtml += '<span class="text-gray-400 font-medium whitespace-nowrap self-center">' + escHtmlJs(label) + '</span><span class="font-semibold text-gray-700 break-all self-center font-mono">' + escHtmlJs(String(val)) + '</span>';
                });
                idHtml += '</div>';
                identitasBox.innerHTML = idHtml;
            } else {
                identitasBox.innerHTML = '<div class="text-gray-400 italic text-center py-1">Data unit tidak tersedia.</div>';
            }

            if (data.aset && data.aset.spesifikasi && Object.keys(data.aset.spesifikasi).length > 0) {
                var specs = data.aset.spesifikasi;
                var spekHtml = '<div class="grid grid-cols-[auto_1fr] gap-x-5 gap-y-2 text-[11px]">';
                Object.entries(specs).forEach(function ([k, v]) {
                    if (!v || v === '—') return;
                    var label = LABEL_MAP_SPEK[k] || k.replace(/^spec_/,'').replace(/_/g,' ').replace(/\b\w/g, function (c) { return c.toUpperCase(); });
                    spekHtml += '<span class="text-gray-400 font-medium whitespace-nowrap self-center">' + escHtmlJs(label) + '</span><span class="font-semibold text-gray-700 break-all self-center">' + escHtmlJs(String(v)) + '</span>';
                });
                spekHtml += '</div>';
                spekBox.innerHTML = spekHtml;
                spekWrap.classList.remove('hidden');
            } else {
                spekWrap.classList.add('hidden');
            }

            if (data.logs && data.logs.length > 0) {
                timelineBox.innerHTML = data.logs.map(function (log) {
                    var dotColor = log.color || '#1ab394';
                    return '<li class="relative pb-3 last:pb-0">'
                        + '<span class="absolute -left-[21px] top-1 w-2.5 h-2.5 rounded-full ring-4 ring-white" style="background-color:' + dotColor + ';"></span>'
                        + '<div class="flex justify-between items-center text-[11px]">'
                        + '  <span class="font-bold text-gray-700 uppercase tracking-tight">' + escHtmlJs(log.status_activity) + '</span>'
                        + '  <span class="text-gray-400 font-mono text-[10px] whitespace-nowrap ml-2">' + escHtmlJs(log.formatted_time) + '</span>'
                        + '</div>'
                        + '<p class="m-0 text-gray-500 mt-1 text-[11px] leading-relaxed">'
                        + '  <span class="text-gray-400 font-medium">Pelaksana:</span> <b>' + escHtmlJs(log.actor_name) + '</b><br>'
                        + '  <span class="italic text-gray-600">"' + escHtmlJs(log.notes) + '"</span>'
                        + '</p>'
                        + '</li>';
                }).join('');
            } else {
                timelineBox.innerHTML = '<div class="text-gray-400 italic text-center py-2">Belum ada jejak distribusi terekam.</div>';
            }
        })
        .catch(function (err) {
            console.error('Fetch Task History Error:', err);
            identitasBox.innerHTML = '<div class="text-red-500 text-center py-1"><i class="fa fa-exclamation-circle mr-1"></i> Gagal memuat detail unit.</div>';
            timelineBox.innerHTML  = '<div class="text-red-500 text-center py-1"><i class="fa fa-exclamation-circle mr-1"></i> Gagal menarik kronologi log.</div>';
        });
}

function tutupModalHistoriKirim() {
    document.getElementById('modal-histori-kirim').classList.add('hidden');
    document.body.style.overflow = '';
}

$(document).on('click', '.js-zoom', function () {
    showPhotoZoom(this.getAttribute('data-zoom-src'), this.getAttribute('data-zoom-title') || 'Pratinjau');
});

function showPhotoZoom(imageUrl, titleText) {
    if (!imageUrl || imageUrl.trim() === '') return;
    document.getElementById('qr-zoom-img').src = imageUrl;
    document.getElementById('zoom-title-teks').innerText = titleText.toUpperCase();
    document.getElementById('qr-zoom-text').innerText = titleText;
    document.getElementById('qr-zoom-modal').classList.remove('hidden');
    document.body.style.overflow = 'hidden';
}

function hidePhotoZoom() {
    document.getElementById('qr-zoom-modal').classList.add('hidden');
    document.body.style.overflow = '';
    document.getElementById('qr-zoom-img').src = '';
}

window.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') {
        tutupModalTugasDistribusi();
        tutupModalEditDistribusi();
        tutupModalHistoriKirim();
        tutupModalWarningDistribusi();
        document.getElementById('modal-warning-edit').classList.add('hidden');
        hidePhotoZoom();
    }
});
</script>