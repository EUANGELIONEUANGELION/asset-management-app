@php
    $vfDepartemenList = \App\Models\MasterDepartemen::orderBy('nama_departemen')->get();
    $vfLokasiList     = \App\Models\MasterLokasi::orderBy('nama_lokasi')->get();
    $vfRuanganList    = \App\Models\MasterRuangan::orderBy('nama_ruangan')->get();
    if (!isset($ptPemilikList) || empty($ptPemilikList)) {
        $ptPemilikList = \App\Models\MasterPtPemilik::where('is_active', true)->orderBy('nama_pt')->get();
    }
    if (!isset($saranBrand) || empty($saranBrand)) {
        $saranBrand = \App\Models\MasterBrand::where('is_active', true)->orderBy('nama_brand')->pluck('nama_brand')->toArray();
    }
    $vfStaffList = ($timUsers ?? \App\Models\User::all())->filter(function ($u) {
        return in_array(strtolower(trim($u->role ?? '')), ['tim', 'staff', 'technical support']);
    });
@endphp

<!-- Modal Backdrop & Dialog Verifikasi Akhir Supervisor -->
<div id="modal-verifikasi-akhir"
    class="fixed inset-0 z-50 hidden overflow-y-auto bg-black/60 backdrop-blur-xs flex items-center justify-center p-3 sm:p-4 animate-fadeIn">

    <!-- KONTAINER PUTIH UTAMA -->
    <div class="bg-white w-full max-w-5xl rounded-xl shadow-2xl overflow-hidden flex flex-col max-h-[92vh] border border-gray-200 transition-all"
        onclick="event.stopPropagation()">

        <!-- Header Modal -->
        <div class="bg-white border-b border-[#e7eaec] px-6 py-4 flex justify-between items-center shrink-0">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-lg bg-orange-50 text-orange-600 border border-orange-200 flex items-center justify-center text-lg">
                    <i class="fa fa-check-square"></i>
                </div>
                <div>
                    <h3 class="text-base font-bold text-gray-800 m-0">
                        Evaluasi Checkpoint &amp; Verifikasi Akhir Supervisor
                    </h3>
                    <p class="text-xs text-gray-500 m-0">Validasi hasil checklist teknisi serta koreksi data final sebelum aset dinyatakan terdistribusi</p>
                </div>
            </div>
            <button type="button" onclick="closeModalVerifikasiAkhir()"
                class="text-gray-400 hover:text-gray-700 bg-transparent border-0 cursor-pointer text-2xl font-light leading-none p-1 outline-none">
                &times;
            </button>
        </div>

        <!-- Body Modal (Scrollable) -->
        <div class="p-6 overflow-y-auto flex-1 space-y-5 bg-[#f8fafc]">

            <form id="form-verifikasi-final" method="POST" action="" class="space-y-4 m-0">
                @csrf

                <!-- 1. Ringkasan Teknisi, Tag IT, & Instruksi -->
                <div class="bg-white border border-gray-200 rounded-lg shadow-xs overflow-hidden">
                    <div class="bg-gray-50 px-4 py-2.5 border-b border-gray-200 flex items-center justify-between">
                        <span class="text-xs font-bold text-gray-700 uppercase tracking-wide flex items-center gap-1.5">
                            <i class="fa fa-user-circle-o text-[#1ab394]"></i> 1. Informasi Pelaksana &amp; Penugasan
                        </span>
                        <span class="bg-orange-100 text-orange-800 border border-orange-300 font-mono text-[10px] font-bold px-2 py-0.5 rounded uppercase">
                            MENUNGGU VERIFIKASI FINAL
                        </span>
                    </div>
                    <div class="p-4 grid grid-cols-1 sm:grid-cols-3 gap-3 text-xs">
                        <div>
                            <span class="text-gray-400 block text-[10px] uppercase font-bold">Petugas Teknisi Tim</span>
                            <span class="font-bold text-gray-800 text-sm block" id="vf-teknisi-nama">—</span>
                            <span class="text-gray-600 block font-mono text-[11px] font-semibold" id="vf-teknisi-email">—</span>
                        </div>
                        <div>
                            <span class="text-gray-400 block text-[10px] uppercase font-bold">Nomor IT (QR Pool)</span>
                            <span class="inline-block bg-emerald-50 text-emerald-700 border border-emerald-300 font-mono text-xs font-bold px-2 py-0.5 rounded mt-0.5" id="vf-rfid-code">—</span>
                            <span class="text-gray-500 block font-mono text-[10px] mt-1" id="vf-pt-pemilik">PT: —</span>
                        </div>
                        <div>
                            <span class="text-gray-400 block text-[10px] uppercase font-bold">Instruksi Penugasan Awal</span>
                            <span class="italic text-gray-700 leading-snug block mt-0.5" id="vf-deskripsi">—</span>
                        </div>
                    </div>
                </div>

                <!-- 2. Identitas Administrasi Aset & Dokumen PPA -->
                <div class="bg-white border border-gray-200 rounded-lg shadow-xs overflow-visible relative">
                    <div class="bg-gray-50 px-4 py-2.5 border-b border-gray-200 flex items-center justify-between rounded-t-lg">
                        <span class="text-xs font-bold text-gray-700 uppercase tracking-wide flex items-center gap-1.5">
                            <i class="fa fa-id-card-o text-blue-500"></i> 2. Identitas Administrasi Aset &amp; Dokumen PPA
                        </span>
                        <span class="text-[10px] text-gray-400">Dapat dikoreksi langsung sebelum pengesahan akhir</span>
                    </div>
                    <div class="p-4 grid grid-cols-1 md:grid-cols-3 gap-3.5 text-xs">
                        <div>
                            <label class="block text-xs font-bold text-gray-700 uppercase mb-1">
                                Nomor Accounting (No. Aset) <span class="text-red-500">*</span>
                            </label>
                            <input type="text" name="edit_no_aset" id="vf-edit-no-aset" required
                                class="w-full border border-gray-300 rounded px-3 py-2 text-xs font-mono font-bold text-gray-800 focus:outline-none focus:border-[#1ab394]">
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-gray-700 uppercase mb-1">
                                Nomor SAP <span class="text-red-500">*</span>
                            </label>
                            <input type="text" name="edit_no_sap" id="vf-edit-no-sap" required
                                class="w-full border border-gray-300 rounded px-3 py-2 text-xs font-mono font-bold text-gray-800 focus:outline-none focus:border-[#1ab394]">
                        </div>

                        <div>
                            <div class="flex justify-between items-center mb-1">
                                <label class="block text-xs font-bold text-gray-700 uppercase">Nomor Dokumen PPA</label>
                                <span class="text-[10px] text-gray-400 italic">Opsional</span>
                            </div>
                            <input type="text" name="edit_nomor_ppa" id="vf-edit-ppa"
                                placeholder="Nomor referensi PPA pengadaan..."
                                class="w-full border border-gray-300 rounded px-3 py-2 text-xs font-mono text-gray-800 focus:outline-none focus:border-[#1ab394]">
                        </div>

                        <div>
                            <div class="flex justify-between items-center mb-1">
                                <label class="block text-xs font-bold text-gray-700 uppercase" for="vf-edit-tgl-beli">
                                    Tanggal Pembelian
                                </label>
                                <span class="text-[10px] text-gray-400 italic">Bisa dikoreksi</span>
                            </div>
                            <input type="date" name="attributes[tanggal_pembelian]" id="vf-edit-tgl-beli"
                                min="1990-01-01" max="{{ now()->format('Y-m-d') }}"
                                class="w-full border border-gray-300 rounded px-3 py-2 text-xs font-mono text-gray-800 focus:outline-none focus:border-[#1ab394]">
                        </div>

                        <div>
                            <div class="flex justify-between items-center mb-1">
                                <label class="block text-xs font-bold text-gray-600 uppercase">Hostname Perangkat</label>
                                <span class="text-[10px] text-gray-400 italic">Opsional</span>
                            </div>
                            <div class="flex gap-1.5">
                                <input type="text" name="edit_hostname" id="vf-edit-hostname"
                                    placeholder="Contoh: LAP-001"
                                    class="w-full border border-gray-300 rounded px-3 py-2 text-xs font-mono uppercase text-gray-800 focus:outline-none focus:border-[#1ab394]">
                                <button type="button" onclick="generateHostnameAutoVf()"
                                    class="bg-gray-100 hover:bg-gray-200 border border-gray-300 text-gray-700 px-3 py-2 rounded text-xs font-semibold cursor-pointer whitespace-nowrap"
                                    title="Generate Otomatis sesuai kategori aset">
                                    <i class="fa fa-magic"></i> Auto
                                </button>
                            </div>
                        </div>

                        <div>
                            <div class="flex justify-between items-center mb-1">
                                <label class="block text-xs font-bold text-gray-600 uppercase">No. eDoc / Referensi</label>
                                <span class="text-[10px] text-gray-400 italic">Opsional</span>
                            </div>
                            <input type="text" name="attributes[no_edoc_referensi]" id="vf-attr-edoc"
                                placeholder="Ref tanda terima / formulir..."
                                class="w-full border border-gray-300 rounded px-3 py-2 text-xs font-mono text-gray-800 focus:outline-none focus:border-[#1ab394]">
                        </div>
                    </div>
                </div>

                <!-- 3. Alokasi Pemegang & Penempatan Operasional (Dengan Searchable Combobox & + Ketik Baru Anti-Double) -->
                <div class="bg-white border border-gray-200 rounded-lg shadow-xs overflow-visible relative">
                    <div class="bg-gray-50 px-4 py-2.5 border-b border-gray-200 flex items-center justify-between rounded-t-lg">
                        <span class="text-xs font-bold text-gray-700 uppercase tracking-wide flex items-center gap-1.5">
                            <i class="fa fa-users text-[#1ab394]"></i> 3. Alokasi Pemegang &amp; Penempatan Operasional
                        </span>
                        <span class="text-[10px] text-gray-400">Verifikasi &amp; koreksi penerima akhir unit</span>
                    </div>
                    <div class="p-4 grid grid-cols-1 md:grid-cols-3 gap-3.5 text-xs">
                        <div>
                            <label class="block text-xs font-bold text-gray-700 uppercase mb-1">
                                Nama User Pemegang <span class="text-red-500">*</span>
                            </label>
                            <input type="text" name="attributes[nama_pengguna]" id="vf-attr-nama-pengguna" required
                                placeholder="Nama lengkap karyawan..."
                                class="w-full border border-gray-300 rounded px-3 py-2 text-xs font-semibold text-gray-800 focus:outline-none focus:border-[#1ab394]">
                        </div>

                        <!-- Divisi (Combobox Master ATAU + Ketik Baru) -->
                        <div class="relative custom-combobox-wrapper" id="combobox-wrapper-vf-attr-departemen">
                            <div class="flex justify-between items-center mb-1">
                                <label class="block text-xs font-bold text-gray-700 uppercase">
                                    Divisi <span class="text-red-500">*</span>
                                </label>
                                <button type="button" onclick="toggleVfDivisiManualMode()"
                                    class="text-[10px] text-[#1ab394] font-bold hover:underline cursor-pointer border-0 bg-transparent p-0">
                                    <span id="txt-toggle-vf-attr-departemen">+ Ketik Baru</span>
                                </button>
                            </div>

                            <input type="text" id="input-manual-vf-attr-departemen"
                                placeholder="Ketik nama divisi baru..." oninput="handleVfDivisiManualTyping(this.value)"
                                class="hidden w-full border border-gray-300 rounded px-3 py-2 text-xs font-semibold text-gray-800 focus:outline-none focus:border-[#1ab394]">

                            <div id="select-box-vf-attr-departemen">
                                <input type="hidden" name="attributes[departemen]" id="vf-attr-departemen" required value="">

                                <button type="button" id="btn-select-vf-attr-departemen" onclick="toggleVfCombobox('vf-attr-departemen')"
                                    class="w-full bg-white border border-gray-300 rounded px-3 py-2 text-xs text-left flex justify-between items-center focus:outline-none focus:border-[#1ab394] transition-colors cursor-pointer">
                                    <span id="label-select-vf-attr-departemen" class="font-medium text-gray-700 truncate">
                                        -- Pilih Divisi --
                                    </span>
                                    <i class="fa fa-chevron-down text-gray-400 text-[10px] ml-2 transition-transform duration-200" id="arrow-vf-attr-departemen"></i>
                                </button>

                                <div id="menu-combobox-vf-attr-departemen" class="hidden absolute z-50 left-0 right-0 mt-1 bg-white border border-gray-200 rounded shadow-xl overflow-hidden animate-fadeIn">
                                    <div class="p-2 border-b border-gray-100 bg-gray-50 flex items-center gap-1.5">
                                        <i class="fa fa-search text-gray-400 text-xs ml-1.5"></i>
                                        <input type="text" id="search-input-vf-attr-departemen" oninput="filterVfComboboxOptions('vf-attr-departemen', this.value)"
                                            placeholder="Cari divisi..." autocomplete="off"
                                            class="w-full bg-transparent border-0 px-2 py-1 text-xs text-gray-700 focus:outline-none font-medium">
                                    </div>
                                    <ul id="list-options-vf-attr-departemen" class="max-h-48 overflow-y-auto m-0 p-1 list-none space-y-0.5 text-xs text-gray-700">
                                        @foreach($vfDepartemenList as $dept)
                                            <li onclick="pilihVfCombobox('vf-attr-departemen', '{{ addslashes($dept->nama_departemen) }}', '{{ addslashes($dept->nama_departemen) }}'); handleVfDeptChange('{{ addslashes($dept->nama_departemen) }}');"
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

                        <!-- Departemen (Combobox Master ATAU + Ketik Baru) -->
                        <div class="relative custom-combobox-wrapper" id="combobox-wrapper-vf-attr-sub-departemen">
                            <div class="flex justify-between items-center mb-1">
                                <label class="block text-xs font-bold text-gray-700 uppercase">
                                    Departemen <span id="star-vf-sub-dept" class="text-red-500 hidden">*</span>
                                </label>
                                <button type="button" onclick="toggleVfSubDeptManualWithGuard()"
                                    class="text-[10px] text-[#1ab394] font-bold hover:underline cursor-pointer border-0 bg-transparent p-0">
                                    <span id="txt-toggle-vf-attr-sub-departemen">+ Ketik Baru</span>
                                </button>
                            </div>

                            <input type="text" id="input-manual-vf-attr-sub-departemen"
                                placeholder="Ketik nama departemen baru..." oninput="syncVfManualToHidden('vf-attr-sub-departemen', this.value)"
                                class="hidden w-full border border-gray-300 rounded px-3 py-2 text-xs font-semibold text-gray-800 focus:outline-none focus:border-[#1ab394]">

                            <div id="select-box-vf-attr-sub-departemen">
                                <input type="hidden" name="attributes[sub_departemen]" id="vf-attr-sub-departemen" value="">

                                <button type="button" id="btn-select-vf-attr-sub-departemen" onclick="toggleVfCombobox('vf-attr-sub-departemen')"
                                    class="w-full bg-white border border-gray-300 rounded px-3 py-2 text-xs text-left flex justify-between items-center focus:outline-none focus:border-[#1ab394] transition-colors cursor-pointer">
                                    <span id="label-select-vf-attr-sub-departemen" class="font-medium text-gray-700 truncate">
                                        -- Pilih Departemen --
                                    </span>
                                    <i class="fa fa-chevron-down text-gray-400 text-[10px] ml-2 transition-transform duration-200" id="arrow-vf-attr-sub-departemen"></i>
                                </button>

                                <div id="menu-combobox-vf-attr-sub-departemen" class="hidden absolute z-50 left-0 right-0 mt-1 bg-white border border-gray-200 rounded shadow-xl overflow-hidden animate-fadeIn">
                                    <div class="p-2 border-b border-gray-100 bg-gray-50 flex items-center gap-1.5">
                                        <i class="fa fa-search text-gray-400 text-xs ml-1.5"></i>
                                        <input type="text" id="search-input-vf-attr-sub-departemen" oninput="filterVfComboboxOptions('vf-attr-sub-departemen', this.value)"
                                            placeholder="Cari departemen..." autocomplete="off"
                                            class="w-full bg-transparent border-0 px-2 py-1 text-xs text-gray-700 focus:outline-none font-medium">
                                    </div>
                                    <ul id="list-options-vf-attr-sub-departemen" class="max-h-48 overflow-y-auto m-0 p-1 list-none space-y-0.5 text-xs text-gray-700">
                                        <li class="p-3 text-center text-gray-400 italic text-xs placeholder-item">Pilih Divisi terlebih dahulu</li>
                                    </ul>
                                </div>
                            </div>
                        </div>

                        <!-- Lokasi Gedung (Combobox Master ATAU + Ketik Baru) -->
                        <div class="relative custom-combobox-wrapper" id="combobox-wrapper-vf-attr-lokasi">
                            <div class="flex justify-between items-center mb-1">
                                <label class="block text-xs font-bold text-gray-700 uppercase">
                                    Lokasi Gedung / Penempatan <span class="text-red-500">*</span>
                                </label>
                                <button type="button" onclick="toggleVfInputManualField('vf-attr-lokasi')"
                                    class="text-[10px] text-[#1ab394] font-bold hover:underline cursor-pointer border-0 bg-transparent p-0">
                                    <span id="txt-toggle-vf-attr-lokasi">+ Ketik Baru</span>
                                </button>
                            </div>

                            <input type="text" id="input-manual-vf-attr-lokasi"
                                placeholder="Ketik lokasi gedung baru..." oninput="syncVfManualToHidden('vf-attr-lokasi', this.value)"
                                class="hidden w-full border border-gray-300 rounded px-3 py-2 text-xs font-semibold text-gray-800 focus:outline-none focus:border-[#1ab394]">

                            <div id="select-box-vf-attr-lokasi">
                                <input type="hidden" name="attributes[lokasi_ruang]" id="vf-attr-lokasi" required value="">

                                <button type="button" id="btn-select-vf-attr-lokasi" onclick="toggleVfCombobox('vf-attr-lokasi')"
                                    class="w-full bg-white border border-gray-300 rounded px-3 py-2 text-xs text-left flex justify-between items-center focus:outline-none focus:border-[#1ab394] transition-colors cursor-pointer">
                                    <span id="label-select-vf-attr-lokasi" class="font-medium text-gray-700 truncate">
                                        -- Pilih Lokasi Gedung --
                                    </span>
                                    <i class="fa fa-chevron-down text-gray-400 text-[10px] ml-2 transition-transform duration-200" id="arrow-vf-attr-lokasi"></i>
                                </button>

                                <div id="menu-combobox-vf-attr-lokasi" class="hidden absolute z-50 left-0 right-0 mt-1 bg-white border border-gray-200 rounded shadow-xl overflow-hidden animate-fadeIn">
                                    <div class="p-2 border-b border-gray-100 bg-gray-50 flex items-center gap-1.5">
                                        <i class="fa fa-search text-gray-400 text-xs ml-1.5"></i>
                                        <input type="text" id="search-input-vf-attr-lokasi" oninput="filterVfComboboxOptions('vf-attr-lokasi', this.value)"
                                            placeholder="Cari lokasi gedung..." autocomplete="off"
                                            class="w-full bg-transparent border-0 px-2 py-1 text-xs text-gray-700 focus:outline-none font-medium">
                                    </div>
                                    <ul id="list-options-vf-attr-lokasi" class="max-h-48 overflow-y-auto m-0 p-1 list-none space-y-0.5 text-xs text-gray-700">
                                        @foreach($vfLokasiList as $lok)
                                            <li onclick="pilihVfCombobox('vf-attr-lokasi', '{{ addslashes($lok->nama_lokasi) }}', '{{ addslashes($lok->nama_lokasi) }}')"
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

                        <!-- Ruangan Kerja (Combobox Master ATAU + Ketik Baru) -->
                        <div class="relative custom-combobox-wrapper" id="combobox-wrapper-vf-attr-ruangan">
                            <div class="flex justify-between items-center mb-1">
                                <label class="block text-xs font-bold text-gray-700 uppercase">
                                    Ruangan Kerja <span class="text-red-500">*</span>
                                </label>
                                <button type="button" onclick="toggleVfInputManualField('vf-attr-ruangan')"
                                    class="text-[10px] text-[#1ab394] font-bold hover:underline cursor-pointer border-0 bg-transparent p-0">
                                    <span id="txt-toggle-vf-attr-ruangan">+ Ketik Baru</span>
                                </button>
                            </div>

                            <input type="text" id="input-manual-vf-attr-ruangan"
                                placeholder="Ketik nama ruangan baru..." oninput="syncVfManualToHidden('vf-attr-ruangan', this.value)"
                                class="hidden w-full border border-gray-300 rounded px-3 py-2 text-xs font-semibold text-gray-800 focus:outline-none focus:border-[#1ab394]">

                            <div id="select-box-vf-attr-ruangan">
                                <input type="hidden" name="attributes[ruangan]" id="vf-attr-ruangan" required value="">

                                <button type="button" id="btn-select-vf-attr-ruangan" onclick="toggleVfCombobox('vf-attr-ruangan')"
                                    class="w-full bg-white border border-gray-300 rounded px-3 py-2 text-xs text-left flex justify-between items-center focus:outline-none focus:border-[#1ab394] transition-colors cursor-pointer">
                                    <span id="label-select-vf-attr-ruangan" class="font-medium text-gray-700 truncate">
                                        -- Pilih Ruangan Kerja --
                                    </span>
                                    <i class="fa fa-chevron-down text-gray-400 text-[10px] ml-2 transition-transform duration-200" id="arrow-vf-attr-ruangan"></i>
                                </button>

                                <div id="menu-combobox-vf-attr-ruangan" class="hidden absolute z-50 left-0 right-0 mt-1 bg-white border border-gray-200 rounded shadow-xl overflow-hidden animate-fadeIn">
                                    <div class="p-2 border-b border-gray-100 bg-gray-50 flex items-center gap-1.5">
                                        <i class="fa fa-search text-gray-400 text-xs ml-1.5"></i>
                                        <input type="text" id="search-input-vf-attr-ruangan" oninput="filterVfComboboxOptions('vf-attr-ruangan', this.value)"
                                            placeholder="Cari ruangan..." autocomplete="off"
                                            class="w-full bg-transparent border-0 px-2 py-1 text-xs text-gray-700 focus:outline-none font-medium">
                                    </div>
                                    <ul id="list-options-vf-attr-ruangan" class="max-h-48 overflow-y-auto m-0 p-1 list-none space-y-0.5 text-xs text-gray-700">
                                        @foreach($vfRuanganList as $ruang)
                                            <li onclick="pilihVfCombobox('vf-attr-ruangan', '{{ addslashes($ruang->nama_ruangan) }}', '{{ addslashes($ruang->nama_ruangan) }}')"
                                                class="combobox-option px-2.5 py-1.5 rounded hover:bg-emerald-50 hover:text-[#1ab394] cursor-pointer flex justify-between items-center transition select-none"
                                                data-value="{{ $ruang->nama_ruangan }}"
                                                data-search="{{ strtolower($ruang->nama_ruangan) }}">
                                                <span>{{ $ruang->nama_ruangan }}</span>
                                                <i class="fa fa-check text-emerald-600 text-xs hidden check-icon"></i>
                                            </li>
                                        @endforeach
                                        <li class="empty-search-notice p-3 text-center text-gray-400 italic text-xs hidden">Ruangan tidak ditemukan</li>
                                    </ul>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- 4. Klasifikasi, Spesifikasi Teknis & Dokumentasi Fisik -->
                <div class="bg-white border border-gray-200 rounded-lg shadow-xs overflow-visible relative">
                    <div class="bg-gray-50 px-4 py-2.5 border-b border-gray-200 flex justify-between items-center rounded-t-lg">
                        <span class="text-xs font-bold text-gray-700 uppercase tracking-wide flex items-center gap-1.5">
                            <i class="fa fa-sliders text-[#1ab394]"></i> 4. Klasifikasi, Spesifikasi Teknis &amp; Dokumentasi
                        </span>
                        <span class="text-[10px] text-gray-500 font-mono font-bold" id="vf-kategori-text">Kategori: —</span>
                    </div>
                    <div class="p-4 space-y-4 text-xs">
                        <div class="grid grid-cols-1 md:grid-cols-3 gap-3.5">
                            <div>
                                <label class="block text-xs font-bold text-gray-600 uppercase mb-1">Kategori Perangkat</label>
                                <input type="text" id="vf-display-jenis" readonly
                                    class="w-full bg-gray-100 border border-gray-300 rounded px-3 py-2 text-xs font-semibold text-gray-600 cursor-not-allowed">
                                <input type="hidden" id="vf-hidden-jenis" value="">
                            </div>

                            <!-- Brand / Merek (Combobox Master ATAU + Ketik Baru) -->
                            <div class="relative custom-combobox-wrapper" id="combobox-wrapper-vf-attr-brand">
                                <div class="flex justify-between items-center mb-1">
                                    <label class="block text-xs font-bold text-gray-700 uppercase">
                                        Brand / Merek <span class="text-red-500">*</span>
                                    </label>
                                    <button type="button" onclick="toggleVfInputManualField('vf-attr-brand')"
                                        class="text-[10px] text-[#1ab394] font-bold hover:underline cursor-pointer border-0 bg-transparent p-0">
                                        <span id="txt-toggle-vf-attr-brand">+ Ketik Baru</span>
                                    </button>
                                </div>

                                <input type="text" id="input-manual-vf-attr-brand"
                                    placeholder="Ketik merek/brand baru..." oninput="syncVfManualToHidden('vf-attr-brand', this.value)"
                                    class="hidden w-full border border-gray-300 rounded px-3 py-2 text-xs font-semibold text-gray-800 focus:outline-none focus:border-[#1ab394]">

                                <div id="select-box-vf-attr-brand">
                                    <input type="hidden" name="attributes[brand]" id="vf-attr-brand" required value="">

                                    <button type="button" id="btn-select-vf-attr-brand" onclick="toggleVfCombobox('vf-attr-brand')"
                                        class="w-full bg-white border border-gray-300 rounded px-3 py-2 text-xs text-left flex justify-between items-center focus:outline-none focus:border-[#1ab394] transition-colors cursor-pointer">
                                        <span id="label-select-vf-attr-brand" class="font-medium text-gray-700 truncate">
                                            -- Pilih Brand Dari Master --
                                        </span>
                                        <i class="fa fa-chevron-down text-gray-400 text-[10px] ml-2 transition-transform duration-200" id="arrow-vf-attr-brand"></i>
                                    </button>

                                    <div id="menu-combobox-vf-attr-brand" class="hidden absolute z-50 left-0 right-0 mt-1 bg-white border border-gray-200 rounded shadow-xl overflow-hidden animate-fadeIn">
                                        <div class="p-2 border-b border-gray-100 bg-gray-50 flex items-center gap-1.5">
                                            <i class="fa fa-search text-gray-400 text-xs ml-1.5"></i>
                                            <input type="text" id="search-input-vf-attr-brand" oninput="filterVfComboboxOptions('vf-attr-brand', this.value)"
                                                placeholder="Cari merek (Dell, HP, Lenovo)..." autocomplete="off"
                                                class="w-full bg-transparent border-0 px-2 py-1 text-xs text-gray-700 focus:outline-none font-medium">
                                        </div>
                                        <ul id="list-options-vf-attr-brand" class="max-h-48 overflow-y-auto m-0 p-1 list-none space-y-0.5 text-xs text-gray-700">
                                            @foreach($saranBrand as $b)
                                                @php
                                                    $namaBrand = is_object($b) ? $b->nama_brand : (is_array($b) ? $b['nama_brand'] : (string) $b);
                                                @endphp
                                                <li onclick="pilihVfCombobox('vf-attr-brand', '{{ addslashes($namaBrand) }}', '{{ addslashes($namaBrand) }}')"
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
                                <label class="block text-xs font-bold text-gray-700 uppercase mb-1">
                                    Tipe / Seri Model <span class="text-red-500">*</span>
                                </label>
                                <input type="text" name="attributes[tipe]" id="vf-attr-tipe" required
                                    class="w-full border border-gray-300 rounded px-3 py-2 text-xs focus:outline-none focus:border-[#1ab394]">
                            </div>
                        </div>

                        <!-- Parameter Spesifikasi Khusus Unit (Combobox + Ketik Baru Anti-Double) -->
                        <div class="border-t border-gray-100 pt-3">
                            <span class="text-[11px] font-bold text-gray-500 uppercase tracking-wide mb-2.5 block">
                                Parameter Spesifikasi Khusus Unit
                            </span>
                            <div id="vf-spek-list" class="grid grid-cols-1 md:grid-cols-3 gap-3.5 text-xs">
                                <div class="col-span-full text-center text-gray-400 italic py-3 bg-gray-50 border border-dashed border-gray-200 rounded">
                                    Memuat parameter spesifikasi...
                                </div>
                            </div>
                        </div>

                        <div class="border-t border-gray-100 pt-3 grid grid-cols-1 sm:grid-cols-3 gap-3 text-xs">
                            <div>
                                <span class="text-[10px] font-bold text-gray-400 uppercase tracking-wide block">Kondisi Fisik Unit</span>
                                <span id="vf-kondisi-badge" class="inline-block mt-0.5">—</span>
                            </div>
                            <div class="sm:col-span-2">
                                <span class="text-[10px] font-bold text-gray-400 uppercase tracking-wide block">Catatan Officer</span>
                                <span id="vf-kondisi-catatan" class="font-medium text-gray-700">—</span>
                            </div>
                        </div>

                        <!-- Referensi Foto Fisik Inputan -->
                        <div class="border-t border-gray-100 pt-3">
                            <span class="text-[10px] font-bold text-gray-400 uppercase tracking-wide block mb-2">Foto Dokumentasi Unit Fisik:</span>
                            <div id="vf-fotos-gallery" class="flex flex-wrap gap-2"></div>
                            <div id="vf-no-fotos" class="hidden text-gray-400 text-xs italic">Tidak ada foto dokumentasi terlampir.</div>
                        </div>
                    </div>
                </div>

                <!-- 5. Checklist Evaluasi Supervisor -->
                <div class="bg-white border border-gray-200 rounded-lg shadow-xs overflow-hidden">
                    <div class="bg-gray-50 px-4 py-2.5 border-b border-gray-200 flex justify-between items-center">
                        <div class="flex items-center gap-2">
                            <span class="text-xs font-bold text-gray-700 uppercase flex items-center gap-1.5">
                                <i class="fa fa-check-square-o text-[#1ab394]"></i> 5. Verifikasi Poin Fisik Supervisor
                            </span>
                            <span id="vf-counter-badge"
                                class="bg-gray-200 text-gray-700 font-mono text-[10px] font-bold px-2 py-0.5 rounded">
                                0 / 0 Terverifikasi
                            </span>
                        </div>
                        <div class="flex items-center gap-3">
                            <button type="button" onclick="vfCheckAll(true)"
                                class="text-[11px] text-[#1ab394] hover:underline font-bold border-0 bg-transparent p-0 cursor-pointer">Centang
                                Semua</button>
                            <span class="text-gray-300">|</span>
                            <button type="button" onclick="vfCheckAll(false)"
                                class="text-[11px] text-gray-500 hover:underline border-0 bg-transparent p-0 cursor-pointer">Batal
                                Semua</button>
                        </div>
                    </div>
                    <div class="px-4 pt-2.5 text-[11px] text-gray-500">
                        <i class="fa fa-info-circle text-blue-500"></i> Centang poin yang sudah sesuai standar. Jika memilih <strong>Tolak &amp; Minta Ulangi</strong>, cukup centang poin yang sudah lulus dan biarkan poin bermasalah <strong>tidak tercentang</strong>.
                    </div>
                    <div id="vf-checkpoint-container" class="p-4 space-y-2">
                        <div class="p-5 text-center text-gray-400 italic text-xs">Memuat poin checkpoint...</div>
                    </div>
                </div>

                <!-- 6. Keputusan Final -->
                <div class="bg-white border-2 border-[#1ab394] rounded-lg shadow-xs overflow-hidden">
                    <div class="bg-[#1ab394] px-4 py-2.5 text-white flex items-center justify-between">
                        <span class="text-xs font-bold uppercase tracking-wide flex items-center gap-1.5">
                            <i class="fa fa-gavel"></i> 6. Keputusan Verifikasi Akhir
                        </span>
                        <span class="text-[10px] opacity-90 font-medium">Pengesahan status unit</span>
                    </div>
                    <div class="p-4 space-y-4">
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <label
                                class="border-2 border-emerald-200 bg-emerald-50/50 p-3.5 rounded-lg flex items-center gap-3 cursor-pointer transition hover:border-emerald-400">
                                <input type="radio" name="keputusan" value="acc" checked
                                    onchange="toggleReassignModal(this.value)"
                                    class="w-4 h-4 text-[#1ab394] focus:ring-[#1ab394]">
                                <div>
                                    <strong class="text-xs text-emerald-800 block">SETUJUI &amp; NYATAKAN READY (ACC)</strong>
                                    <span class="text-[11px] text-emerald-600">Seluruh poin terverifikasi, aset resmi terdistribusi ke pemegang.</span>
                                </div>
                            </label>
                            <label
                                class="border-2 border-red-200 bg-red-50/50 p-3.5 rounded-lg flex items-center gap-3 cursor-pointer transition hover:border-red-400">
                                <input type="radio" name="keputusan" value="tolak"
                                    onchange="toggleReassignModal(this.value)"
                                    class="w-4 h-4 text-red-600 focus:ring-red-500">
                                <div>
                                    <strong class="text-xs text-red-800 block">TOLAK &amp; MINTA ULANGI</strong>
                                    <span class="text-[11px] text-red-600">Kembalikan ke staff lapangan untuk memperbaiki poin yang belum tercentang.</span>
                                </div>
                            </label>
                        </div>

                        <!-- Peringatan Kunci Tombol (Hanya tampil saat keputusan ACC dan poin belum 100%) -->
                        <div id="vf-lock-notice"
                            class="p-2.5 bg-amber-50 border border-amber-300 rounded-lg text-xs text-amber-900 flex items-center gap-2">
                            <i class="fa fa-lock text-amber-600"></i>
                            <span>Untuk <strong>ACC Final</strong>, Supervisor wajib mencentang seluruh poin verifikasi (100%). Pilih <strong>Tolak &amp; Minta Ulangi</strong> jika ada poin yang perlu diperbaiki.</span>
                        </div>

                        <!-- Opsi Reassign jika tolak (KHUSUS STAFF / TIM, TANPA OFFICER) -->
                        <div id="vf-wrapper-reassign"
                            class="hidden space-y-2 p-3.5 bg-red-50/40 border border-red-200 rounded-lg">
                            <label class="block text-xs font-bold text-gray-700 uppercase">Alihkan ke Staff Lain (Opsional)</label>
                            <select name="reassign_to" id="vf-reassign-select"
                                class="w-full bg-white border border-gray-300 rounded px-3 py-2 text-xs font-semibold text-gray-800 focus:outline-none focus:border-red-500">
                                <option value="">-- Tetap Staff yang Sama --</option>
                                @foreach($vfStaffList as $tu)
                                    <option value="{{ $tu->id }}">{{ $tu->nama ?? $tu->name }} ({{ strtoupper($tu->role) }})</option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-gray-700 uppercase mb-1">
                                Catatan Audit Verifikasi <span id="vf-star-catatan" class="text-red-500 hidden">*</span>
                            </label>
                            <textarea name="catatan" id="vf-catatan" rows="2"
                                placeholder="Catatan audit (opsional saat ACC, wajib diisi saat Tolak)..."
                                class="w-full border border-gray-300 rounded p-2.5 text-xs focus:outline-none focus:border-[#1ab394] font-medium"></textarea>
                        </div>
                    </div>
                </div>
            </form>
        </div>

        <!-- Footer Modal -->
        <div class="bg-white border-t border-gray-200 px-6 py-3.5 flex justify-between items-center shrink-0">
            <button type="button" onclick="closeModalVerifikasiAkhir()"
                class="bg-white border border-gray-300 text-gray-700 hover:bg-gray-50 px-4 py-2 rounded text-xs font-semibold cursor-pointer shadow-xs transition">
                Batal
            </button>
            <button type="button" id="btn-submit-verifikasi" onclick="triggerKonfirmasiVerifikasiAkhir()" disabled
                class="bg-gray-300 text-gray-500 cursor-not-allowed px-6 py-2 rounded text-xs font-bold border-0 shadow-none flex items-center gap-1.5 transition">
                <i class="fa fa-save"></i> Simpan &amp; Proses Verifikasi Akhir
            </button>
        </div>

    </div>
</div>

<!-- MODAL POP-UP WARNING KONFIRMASI VERIFIKASI FINAL -->
<div id="modal-warning-verifikasi"
    class="fixed inset-0 z-[60] hidden bg-black/60 backdrop-blur-xs flex items-center justify-center p-4 animate-fadeIn">
    <div class="bg-white rounded-lg shadow-2xl w-full max-w-sm overflow-hidden border border-gray-200">
        <div id="vf-warning-header"
            class="bg-[#1ab394] px-4 py-3 text-white flex items-center gap-2 font-bold text-xs uppercase">
            <i class="fa fa-check-circle text-base"></i>
            <span id="vf-warning-header-text">Konfirmasi Verifikasi Final</span>
        </div>
        <div class="p-5 text-center">
            <div id="vf-warning-icon"
                class="w-12 h-12 rounded-full bg-emerald-50 text-[#1ab394] border border-emerald-200 flex items-center justify-center mx-auto mb-3 text-xl">
                <i class="fa fa-shield"></i>
            </div>
            <h4 class="text-sm font-bold text-gray-800 mb-1" id="vf-warning-title">Nyatakan Aset READY?</h4>
            <p class="text-xs text-gray-500 leading-relaxed m-0" id="vf-warning-desc">
                Semua poin fisik telah diverifikasi oleh Supervisor. Aset akan resmi berstatus <b>READY</b> untuk digunakan operasional.
            </p>
        </div>
        <div class="bg-gray-50 border-t border-gray-100 px-4 py-3 flex justify-end gap-2">
            <button type="button" onclick="closeModalWarningVerifikasi()"
                class="px-3 py-1.5 bg-white border border-gray-300 rounded text-xs font-semibold text-gray-600 hover:bg-gray-100 cursor-pointer shadow-xs">
                Periksa Lagi
            </button>
            <button type="button" onclick="executeVerifikasiFinalSubmit()"
                class="px-4 py-1.5 bg-[#1ab394] hover:bg-[#18a689] text-white rounded text-xs font-bold border-0 cursor-pointer shadow-xs flex items-center gap-1">
                <i class="fa fa-check"></i> Ya, Proses Sekarang
            </button>
        </div>
    </div>
</div>

<script>
    var vfMasterSpecs = @json($masterSpekPerKategori ?? []);

    const vfComboboxLabels = {
        'vf-attr-departemen': 'Divisi',
        'vf-attr-sub-departemen': 'Departemen',
        'vf-attr-lokasi': 'Lokasi Gedung',
        'vf-attr-ruangan': 'Ruangan Kerja',
        'vf-attr-brand': 'Brand Dari Master'
    };

    function escapeHtmlSafe(str) {
        if (str === null || str === undefined) return '';
        return String(str)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    }

    function _vfNormalizeKey(str) {
        return String(str ?? '').replace(/\s+/g, ' ').trim().toLowerCase();
    }

    function _vfCleanSpaces(str) {
        return String(str ?? '').replace(/\s+/g, ' ').trim();
    }

    // ─── SILENT ANTI-DUPLIKAT & + KETIK BARU ───────────────────────
    function cariVfOpsiMasterCocok(fieldId, rawText) {
        const targetNorm = _vfNormalizeKey(rawText);
        if (!targetNorm) return null;

        const listWrapper = document.getElementById('list-options-' + fieldId);
        if (!listWrapper) return null;

        let found = null;
        listWrapper.querySelectorAll('.combobox-option').forEach(el => {
            if (found) return;
            const optVal   = el.getAttribute('data-value') || '';
            const optLabel = el.querySelector('span')?.textContent.trim() || optVal;
            if (_vfNormalizeKey(optVal) === targetNorm || _vfNormalizeKey(optLabel) === targetNorm) {
                found = { value: optVal, label: optLabel };
            }
        });
        return found;
    }

    function syncVfManualToHidden(fieldId, val) {
        const hiddenInput   = document.getElementById(fieldId);
        const cleaned       = _vfCleanSpaces(val);
        const matchedMaster = cariVfOpsiMasterCocok(fieldId, cleaned);
        const finalValue    = matchedMaster ? matchedMaster.value : cleaned;

        if (hiddenInput) {
            hiddenInput.value = finalValue;
        }
    }

    function toggleVfInputManualField(fieldId) {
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
                syncVfManualToHidden(fieldId, inputManual.value);
            }
        } else {
            const typedVal = _vfCleanSpaces(inputManual.value);
            if (typedVal !== '') {
                const matchedOpt = cariVfOpsiMasterCocok(fieldId, typedVal);
                if (matchedOpt) {
                    pilihVfCombobox(fieldId, matchedOpt.value, matchedOpt.label);
                    if (fieldId === 'vf-attr-departemen') handleVfDeptChange(matchedOpt.value);
                }
            }
            inputManual.classList.add('hidden');
            selectBox.classList.remove('hidden');
            if (toggleBtnTxt) toggleBtnTxt.innerText = '+ Ketik Baru';
        }
    }

    function toggleVfDivisiManualMode() {
        const inputManual = document.getElementById('input-manual-vf-attr-departemen');
        const isSwitchingToManual = inputManual && inputManual.classList.contains('hidden');

        toggleVfInputManualField('vf-attr-departemen');

        if (isSwitchingToManual) {
            handleVfDivisiManualTyping(inputManual.value);
        } else {
            const subInputManual = document.getElementById('input-manual-vf-attr-sub-departemen');
            const subSelectBox   = document.getElementById('select-box-vf-attr-sub-departemen');
            const toggleTxt      = document.getElementById('txt-toggle-vf-attr-sub-departemen');
            const starSub        = document.getElementById('star-vf-sub-dept');
            const subHidden      = document.getElementById('vf-attr-sub-departemen');

            if (subInputManual && !subInputManual.classList.contains('hidden')) {
                subInputManual.classList.add('hidden');
                subSelectBox.classList.remove('hidden');
                if (toggleTxt) toggleTxt.innerText = '+ Ketik Baru';
            }
            if (starSub) starSub.classList.add('hidden');
            if (subInputManual) subInputManual.required = false;
            if (subHidden) subHidden.required = false;

            const currentMasterDiv = document.getElementById('vf-attr-departemen')?.value || '';
            handleVfDeptChange(currentMasterDiv);
        }
    }

    function handleVfDivisiManualTyping(divisiVal) {
        syncVfManualToHidden('vf-attr-departemen', divisiVal);

        const subInputManual = document.getElementById('input-manual-vf-attr-sub-departemen');
        const subSelectBox   = document.getElementById('select-box-vf-attr-sub-departemen');
        const toggleTxt      = document.getElementById('txt-toggle-vf-attr-sub-departemen');
        const starSub        = document.getElementById('star-vf-sub-dept');
        const subHidden      = document.getElementById('vf-attr-sub-departemen');

        if (_vfCleanSpaces(divisiVal) !== '') {
            if (subInputManual && subInputManual.classList.contains('hidden')) {
                subSelectBox.classList.add('hidden');
                subInputManual.classList.remove('hidden');
                if (toggleTxt) toggleTxt.innerText = '← Pilih Dari Master';
            }
            if (starSub) starSub.classList.remove('hidden');
            if (subInputManual) subInputManual.required = true;
            if (subHidden) {
                subHidden.required = true;
                syncVfManualToHidden('vf-attr-sub-departemen', subInputManual.value);
            }
        } else {
            if (starSub) starSub.classList.add('hidden');
            if (subInputManual) subInputManual.required = false;
            if (subHidden) subHidden.required = false;
        }
    }

    function toggleVfSubDeptManualWithGuard() {
        const currentDivisi = document.getElementById('vf-attr-departemen')?.value || '';
        if (!_vfCleanSpaces(currentDivisi)) {
            alert('⚠️ Harap pilih atau ketik Divisi terlebih dahulu sebelum menambahkan Departemen turunan.');
            return;
        }
        toggleVfInputManualField('vf-attr-sub-departemen');
    }

    function resetAllVfManualFields() {
        document.querySelectorAll('#modal-verifikasi-akhir [id^="input-manual-"]').forEach(inp => {
            inp.value = '';
            inp.classList.add('hidden');
            inp.required = false;
        });
        document.querySelectorAll('#modal-verifikasi-akhir [id^="select-box-"]').forEach(box => {
            box.classList.remove('hidden');
        });
        document.querySelectorAll('#modal-verifikasi-akhir [id^="txt-toggle-"]').forEach(txt => {
            txt.innerText = '+ Ketik Baru';
        });
        const starSub = document.getElementById('star-vf-sub-dept');
        if (starSub) starSub.classList.add('hidden');
    }

    // ─── SEARCHABLE COMBOBOX ENGINE ────────────────────────────────
    function toggleVfCombobox(fieldId, forceOpen = null) {
        const menu        = document.getElementById('menu-combobox-' + fieldId);
        const arrow       = document.getElementById('arrow-' + fieldId);
        const searchInput = document.getElementById('search-input-' + fieldId);
        const wrapper     = document.getElementById('combobox-wrapper-' + fieldId);
        if (!menu) return;

        const isOpen = forceOpen !== null ? forceOpen : menu.classList.contains('hidden');

        document.querySelectorAll('#modal-verifikasi-akhir [id^="menu-combobox-"]').forEach(m => {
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
                filterVfComboboxOptions(fieldId, '');
                setTimeout(() => searchInput.focus(), 60);
            }
        } else {
            menu.classList.add('hidden');
            if (arrow) arrow.classList.remove('rotate-180');
            if (wrapper) wrapper.classList.remove('z-50');
        }
    }

    function filterVfComboboxOptions(fieldId, query) {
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

    function pilihVfCombobox(fieldId, value, displayLabel) {
        const inputHidden  = document.getElementById(fieldId);
        const labelDisplay = document.getElementById('label-select-' + fieldId);
        const defaultName  = vfComboboxLabels[fieldId] || fieldId;

        if (inputHidden) {
            inputHidden.value = value;
            inputHidden.dispatchEvent(new Event('change'));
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

        toggleVfCombobox(fieldId, false);
    }

    function setVfComboboxValue(fieldId, value, customLabel = null) {
        const wrapper = document.getElementById('list-options-' + fieldId);
        let label = customLabel;

        if (!label && wrapper && value) {
            const matchedOption = wrapper.querySelector(`.combobox-option[data-value="${CSS.escape(String(value))}"]`);
            if (matchedOption) {
                label = matchedOption.querySelector('span')?.textContent.trim();
            }
        }

        pilihVfCombobox(fieldId, value, label || value);
    }

    function handleVfDeptChange(deptName, targetSubDeptVal = '') {
        const subListWrapper = document.getElementById('list-options-vf-attr-sub-departemen');
        if (!subListWrapper) return;
        subListWrapper.innerHTML = '<li class="p-3 text-center text-gray-400 italic text-xs"><i class="fa fa-spinner fa-spin"></i> Memuat departemen...</li>';

        if (!targetSubDeptVal) {
            pilihVfCombobox('vf-attr-sub-departemen', '', '-- Pilih Departemen --');
        }

        if (!deptName) {
            subListWrapper.innerHTML = '<li class="p-3 text-center text-gray-400 italic text-xs">Pilih Divisi terlebih dahulu</li>';
            return;
        }

        fetch('/api/sub-departemen?departemen=' + encodeURIComponent(deptName))
            .then(r => r.json())
            .then(data => {
                subListWrapper.innerHTML = '';
                if (Array.isArray(data) && data.length > 0) {
                    data.forEach(item => {
                        const val     = item.nama_sub_departemen || item;
                        const isMatch = (targetSubDeptVal && _vfNormalizeKey(targetSubDeptVal) === _vfNormalizeKey(val));

                        const li = document.createElement('li');
                        li.className = `combobox-option px-2.5 py-1.5 rounded hover:bg-emerald-50 hover:text-[#1ab394] cursor-pointer flex justify-between items-center transition select-none ${isMatch ? 'bg-emerald-50 text-[#1ab394] font-bold' : ''}`;
                        li.setAttribute('data-value', val);
                        li.setAttribute('data-search', String(val).toLowerCase());
                        li.onclick = function() { pilihVfCombobox('vf-attr-sub-departemen', val, val); };
                        li.innerHTML = `<span>${escapeHtmlSafe(val)}</span><i class="fa fa-check text-emerald-600 text-xs ${isMatch ? '' : 'hidden'} check-icon"></i>`;
                        subListWrapper.appendChild(li);
                    });

                    const emptyLi = document.createElement('li');
                    emptyLi.className = 'empty-search-notice p-3 text-center text-gray-400 italic text-xs hidden';
                    emptyLi.textContent = 'Departemen tidak ditemukan';
                    subListWrapper.appendChild(emptyLi);

                    if (targetSubDeptVal) {
                        pilihVfCombobox('vf-attr-sub-departemen', targetSubDeptVal, targetSubDeptVal);
                    }
                } else {
                    subListWrapper.innerHTML = '<li class="p-3 text-center text-gray-400 italic text-xs">Tidak ada data departemen untuk divisi ini</li>';
                    if (targetSubDeptVal) {
                        pilihVfCombobox('vf-attr-sub-departemen', targetSubDeptVal, targetSubDeptVal);
                    }
                }
            })
            .catch(() => {
                subListWrapper.innerHTML = '<li class="p-3 text-center text-red-400 italic text-xs">Gagal memuat departemen</li>';
            });
    }

    function generateHostnameAutoVf() {
        var jenisVal = _vfCleanSpaces(document.getElementById('vf-hidden-jenis')?.value || '');
        fetch('/api/generate-hostname?prefix=' + encodeURIComponent(jenisVal))
            .then(function (res) { return res.json(); })
            .then(function (data) {
                if (data.success && data.hostname) {
                    var hostInput = document.getElementById('vf-edit-hostname');
                    if (hostInput) hostInput.value = data.hostname;
                }
            })
            .catch(function (err) { console.error('Hostname generation failed:', err); });
    }

    function renderVfDynamicSpecs(kategoriKode, attrMap) {
        var container = document.getElementById('vf-spek-list');
        if (!container) return;

        if (!kategoriKode) {
            container.innerHTML = '<div class="col-span-full text-center py-3 text-gray-400 italic text-xs bg-gray-50 border border-dashed border-gray-200 rounded">Kategori perangkat tidak terdeteksi.</div>';
            return;
        }

        var fields = vfMasterSpecs[kategoriKode];
        if (!fields) {
            var matchedKey = Object.keys(vfMasterSpecs).find(function (k) {
                return _vfNormalizeKey(k) === _vfNormalizeKey(kategoriKode);
            });
            if (matchedKey) fields = vfMasterSpecs[matchedKey];
        }

        if (!fields || fields.length === 0) {
            container.innerHTML = '<div class="col-span-full text-center py-3 text-gray-400 italic text-xs bg-gray-50 border border-dashed border-gray-200 rounded">Tidak ada atribut spesifikasi khusus untuk kategori ini.</div>';
            return;
        }

        var normMap = {};
        Object.entries(attrMap).forEach(function (entry) {
            normMap[_vfNormalizeKey(entry[0])] = entry[1];
        });

        var html = '';
        fields.forEach(function (f) {
            var keyRaw  = String(f.field_key || '').trim();
            var keyNorm = _vfNormalizeKey(keyRaw);

            var val = (attrMap[keyRaw] !== undefined && attrMap[keyRaw] !== null)
                ? attrMap[keyRaw]
                : (normMap[keyNorm] !== undefined ? normMap[keyNorm] : '');
            val = String(val).trim();

            var fieldDomId = 'vf_dyn_spec_' + keyRaw;
            var hasOptions = (f.input_type === 'select' && Array.isArray(f.options) && f.options.length > 0);

            html += '<div>' +
                '<div class="flex justify-between items-center mb-1">' +
                '<label class="block text-[11px] font-bold text-gray-600 uppercase">' +
                escapeHtmlSafe(f.label) +
                '</label>';

            if (hasOptions) {
                html += '<button type="button" onclick="toggleVfInputManualField(\'' + fieldDomId + '\')"' +
                    ' class="text-[9px] text-[#1ab394] font-bold hover:underline cursor-pointer border-0 bg-transparent p-0">' +
                    '<span id="txt-toggle-' + fieldDomId + '">+ Ketik Baru</span>' +
                    '</button>';
            }

            html += '</div>';

            if (hasOptions) {
                html += '<div class="relative custom-combobox-wrapper" id="combobox-wrapper-' + fieldDomId + '">' +
                    '<input type="text" id="input-manual-' + fieldDomId + '"' +
                    ' placeholder="Ketik ' + escapeHtmlSafe(f.label) + ' baru..." oninput="syncVfManualToHidden(\'' + fieldDomId + '\', this.value)"' +
                    ' class="hidden w-full border border-gray-300 rounded px-2.5 py-1.5 text-xs focus:outline-none focus:border-[#1ab394] font-medium">' +
                    '<div id="select-box-' + fieldDomId + '">' +
                    '<input type="hidden" name="attributes[' + escapeHtmlSafe(keyRaw) + ']" id="' + fieldDomId + '" value="' + escapeHtmlSafe(val) + '">' +
                    '<button type="button" id="btn-select-' + fieldDomId + '" onclick="toggleVfCombobox(\'' + fieldDomId + '\')"' +
                    ' class="w-full bg-white border border-gray-300 rounded px-2.5 py-1.5 text-xs text-left flex justify-between items-center focus:outline-none focus:border-[#1ab394] transition-colors cursor-pointer">' +
                    '<span id="label-select-' + fieldDomId + '" class="font-medium text-gray-700 truncate">' +
                    (escapeHtmlSafe(val) || ('-- Pilih ' + escapeHtmlSafe(f.label) + ' --')) +
                    '</span>' +
                    '<i class="fa fa-chevron-down text-gray-400 text-[10px] ml-2 transition-transform duration-200" id="arrow-' + fieldDomId + '"></i>' +
                    '</button>' +
                    '<div id="menu-combobox-' + fieldDomId + '" class="hidden absolute z-50 left-0 right-0 mt-1 bg-white border border-gray-200 rounded shadow-xl overflow-hidden animate-fadeIn">' +
                    '<div class="p-2 border-b border-gray-100 bg-gray-50 flex items-center gap-1.5">' +
                    '<i class="fa fa-search text-gray-400 text-xs ml-1.5"></i>' +
                    '<input type="text" id="search-input-' + fieldDomId + '" oninput="filterVfComboboxOptions(\'' + fieldDomId + '\', this.value)"' +
                    ' placeholder="Cari ' + escapeHtmlSafe(f.label) + '..." autocomplete="off"' +
                    ' class="w-full bg-transparent border-0 px-2 py-1 text-xs text-gray-700 focus:outline-none font-medium">' +
                    '</div>' +
                    '<ul id="list-options-' + fieldDomId + '" class="max-h-48 overflow-y-auto m-0 p-1 list-none space-y-0.5 text-xs text-gray-700">';

                f.options.forEach(function (opt) {
                    var optStr = String(opt || '').trim();
                    var matched = _vfNormalizeKey(val) === _vfNormalizeKey(optStr);
                    html += '<li onclick="pilihVfCombobox(\'' + fieldDomId + '\', \'' + escapeHtmlSafe(optStr) + '\', \'' + escapeHtmlSafe(optStr) + '\')"' +
                        ' class="combobox-option px-2.5 py-1.5 rounded hover:bg-emerald-50 hover:text-[#1ab394] cursor-pointer flex justify-between items-center transition select-none ' + (matched ? 'bg-emerald-50 text-[#1ab394] font-bold' : '') + '"' +
                        ' data-value="' + escapeHtmlSafe(optStr) + '"' +
                        ' data-search="' + escapeHtmlSafe(optStr.toLowerCase()) + '">' +
                        '<span>' + escapeHtmlSafe(optStr) + '</span>' +
                        '<i class="fa fa-check text-emerald-600 text-xs ' + (matched ? '' : 'hidden') + ' check-icon"></i>' +
                        '</li>';
                });

                html += '<li class="empty-search-notice p-3 text-center text-gray-400 italic text-xs hidden">Pilihan tidak ditemukan</li>' +
                    '</ul></div></div></div>';
            } else {
                html += '<input type="text"' +
                    ' name="attributes[' + escapeHtmlSafe(keyRaw) + ']"' +
                    ' value="' + escapeHtmlSafe(val) + '"' +
                    ' class="w-full border border-gray-300 rounded px-2.5 py-1.5 text-xs focus:outline-none focus:border-[#1ab394]">';
            }

            html += '</div>';
        });

        container.innerHTML = html;
    }

    function openModalVerifikasiAkhir(taskId) {
        var modal = document.getElementById('modal-verifikasi-akhir');
        if (!modal) return;

        var form = document.getElementById('form-verifikasi-final');
        form.action = '/master-aset/' + taskId + '/verifikasi-final';
        form.reset();
        resetAllVfManualFields();

        document.getElementById('vf-checkpoint-container').innerHTML = '<div class="p-5 text-center text-gray-400 italic text-xs">Memuat poin checkpoint...</div>';
        document.getElementById('vf-spek-list').innerHTML = '<div class="col-span-full text-center text-gray-400 italic py-2">Memuat parameter spesifikasi...</div>';
        document.getElementById('vf-fotos-gallery').innerHTML = '';
        document.getElementById('vf-no-fotos').classList.add('hidden');
        document.getElementById('vf-kondisi-badge').innerHTML = '—';
        document.getElementById('vf-kondisi-catatan').innerText = '—';

        setVfComboboxValue('vf-attr-departemen', '');
        setVfComboboxValue('vf-attr-sub-departemen', '');
        setVfComboboxValue('vf-attr-lokasi', '');
        setVfComboboxValue('vf-attr-ruangan', '');
        setVfComboboxValue('vf-attr-brand', '');

        lockVerifikasiSubmitButton(true);

        var accRadio = document.querySelector('#modal-verifikasi-akhir input[name="keputusan"][value="acc"]');
        if (accRadio) {
            accRadio.checked = true;
            toggleReassignModal('acc');
        }

        modal.classList.remove('hidden');
        document.body.classList.add('overflow-hidden');

        fetch('/api/get-spesifikasi/' + taskId)
            .then(function (res) {
                if (!res.ok) throw new Error('HTTP ' + res.status);
                return res.json();
            })
            .then(function (data) {
                var attrMap = Object.assign({}, data.attr_map || {});
                if (Array.isArray(data.attributes)) {
                    data.attributes.forEach(function (a) {
                        var k = String(a.attribute_name || '').trim();
                        if (k) attrMap[k] = a.attribute_value || '';
                    });
                }

                // 1. Identitas Administrasi (Editable)
                if (data.aset) {
                    var noAset = (data.aset.no_aset && !data.aset.no_aset.startsWith('DRAFT-')) ? data.aset.no_aset : '';
                    document.getElementById('vf-edit-no-aset').value  = noAset;
                    document.getElementById('vf-edit-no-sap').value   = data.aset.no_sap || '';
                    document.getElementById('vf-edit-ppa').value      = data.aset.nomor_ppa || data.aset.nomor_dokumen || attrMap['nomor_ppa'] || '';
                    document.getElementById('vf-edit-tgl-beli').value = data.aset.tanggal_pembelian || attrMap['tanggal_pembelian'] || '';
                    document.getElementById('vf-edit-hostname').value = data.aset.hostname || '';
                    document.getElementById('vf-rfid-code').innerText = data.aset.rfid_code || '—';
                    document.getElementById('vf-pt-pemilik').innerText = 'PT: ' + (data.aset.pt_pemilik || 'PT Wismilak');
                }

                // 2. Alokasi Pemegang (Combobox Master / Manual)
                document.getElementById('vf-attr-nama-pengguna').value = attrMap['nama_pengguna'] || '';
                document.getElementById('vf-attr-edoc').value          = attrMap['no_edoc_referensi'] || attrMap['nomor_ppa'] || '';

                var deptVal = attrMap['departemen'] || '';
                if (deptVal) {
                    setVfComboboxValue('vf-attr-departemen', deptVal);
                    handleVfDeptChange(deptVal, attrMap['sub_departemen'] || '');
                }

                var lokVal = attrMap['lokasi_ruang'] || '';
                if (lokVal) {
                    setVfComboboxValue('vf-attr-lokasi', lokVal);
                }

                var ruangVal = attrMap['ruangan'] || '';
                if (ruangVal) {
                    setVfComboboxValue('vf-attr-ruangan', ruangVal);
                }

                document.getElementById('vf-kondisi-badge').innerHTML = kondisiBadgeHtml(data.kondisi);
                document.getElementById('vf-kondisi-catatan').innerText = data.keterangan || '—';
                document.getElementById('vf-deskripsi').innerText = '"' + (data.deskripsi || '—') + '"';
                document.getElementById('vf-teknisi-nama').innerText = data.teknisi_nama || '—';
                document.getElementById('vf-teknisi-email').innerText = data.teknisi_email || '—';

                // 3. Brand, Tipe, & Spesifikasi Hardware
                var jenisVal = attrMap['jenis'] || '';
                document.querySelectorAll('#vf-kategori-text').forEach(el => { el.innerText = 'Kategori: ' + (jenisVal || '—'); });
                document.getElementById('vf-display-jenis').value = jenisVal;
                document.getElementById('vf-hidden-jenis').value  = jenisVal;

                var brandVal = attrMap['brand'] || '';
                setVfComboboxValue('vf-attr-brand', brandVal);
                document.getElementById('vf-attr-tipe').value = attrMap['tipe'] || '';

                renderVfDynamicSpecs(jenisVal, attrMap);

                // 4. Galeri Foto Dokumentasi Fisik
                var gallery = document.getElementById('vf-fotos-gallery');
                var noFoto = document.getElementById('vf-no-fotos');
                gallery.innerHTML = '';
                if (data.photos && data.photos.length > 0) {
                    noFoto.classList.add('hidden');
                    var fotosHtml = '';
                    data.photos.forEach(function (url) {
                        fotosHtml += '<div class="w-16 h-16 rounded border border-gray-200 overflow-hidden relative group aspect-square bg-gray-50">' +
                            '<img src="' + url + '" class="w-full h-full object-cover">' +
                            '<a href="' + url + '" target="_blank" class="absolute inset-0 bg-black/40 opacity-0 group-hover:opacity-100 transition flex items-center justify-center text-white text-[10px] font-bold no-underline">' +
                            '<i class="fa fa-search-plus"></i>' +
                            '</a>' +
                            '</div>';
                    });
                    gallery.innerHTML = fotosHtml;
                } else {
                    noFoto.classList.remove('hidden');
                }

                // 5. Checkpoint Verifikasi
                var cpHtml = '';
                var cpContainer = document.getElementById('vf-checkpoint-container');
                cpContainer.innerHTML = '';

                if (data.checkpoints && data.checkpoints.length > 0) {
                    data.checkpoints.forEach(function (cp) {
                        var isCheckedTim = (cp.is_checked_tim == 1 || cp.is_checked_tim === true);
                        var isCheckedSvp = (cp.is_checked_svp == 1 || cp.is_checked_svp === true);
                        var checkedState = isCheckedSvp ? 'checked' : '';
                        var bgClass = isCheckedTim ? 'bg-emerald-50/40 border-emerald-200' : 'bg-gray-50 border-gray-200';
                        var timStatusText = isCheckedTim ? '✓ Sudah dicentang oleh Teknisi Tim' : '✗ Belum dicentang Tim';
                        var timStatusClass = isCheckedTim ? 'text-emerald-700 font-bold' : 'text-gray-400';

                        cpHtml += '<label class="flex items-start gap-3 p-3 rounded-lg border ' + bgClass + ' hover:border-[#1ab394] cursor-pointer transition select-none">' +
                            '<input type="checkbox" name="svp_checkpoints[]" value="' + cp.id + '" ' + checkedState + ' ' +
                            'class="vf-chk-point mt-0.5 rounded text-[#1ab394] focus:ring-[#1ab394] w-4 h-4 cursor-pointer" ' +
                            'onchange="calculateVerifikasiProgress()">' +
                            '<div class="flex-1 text-xs">' +
                            '<span class="font-semibold text-gray-800 block">' + escapeHtmlSafe(cp.nama_poin) + '</span>' +
                            '<span class="text-[10px] ' + timStatusClass + '">' + timStatusText + '</span>' +
                            '</div>' +
                            '</label>';
                    });
                    cpContainer.innerHTML = cpHtml;
                    calculateVerifikasiProgress();
                } else {
                    cpContainer.innerHTML = '<div class="p-5 text-center text-gray-400 italic text-xs">Tidak ada poin checkpoint pada tugas ini.</div>';
                    calculateVerifikasiProgress();
                }
            })
            .catch(function (err) {
                console.error('Gagal memuat data modal verifikasi:', err);
                document.getElementById('vf-checkpoint-container').innerHTML = '<div class="p-5 text-center text-red-500 text-xs">Gagal memuat data dari server: ' + err.message + '</div>';
            });
    }

    function closeModalVerifikasiAkhir() {
        var modal = document.getElementById('modal-verifikasi-akhir');
        if (!modal) return;
        document.querySelectorAll('#modal-verifikasi-akhir [id^="menu-combobox-"]').forEach(m => m.classList.add('hidden'));
        document.querySelectorAll('#modal-verifikasi-akhir .custom-combobox-wrapper').forEach(w => w.classList.remove('z-50'));
        modal.classList.add('hidden');
        document.body.classList.remove('overflow-hidden');
    }

    function calculateVerifikasiProgress() {
        var keputusanRadio = document.querySelector('#modal-verifikasi-akhir input[name="keputusan"]:checked');
        var keputusan = keputusanRadio ? keputusanRadio.value : 'acc';
        var checkboxes = document.querySelectorAll('.vf-chk-point');
        var checked = document.querySelectorAll('.vf-chk-point:checked');
        var total = checkboxes.length;
        var totalChecked = checked.length;

        var counterBadge = document.getElementById('vf-counter-badge');
        if (counterBadge) {
            counterBadge.innerText = totalChecked + ' / ' + total + ' Terverifikasi';
        }

        // Jika keputusan Tolak: Bebaskan tombol meski tidak semua checkpoint dicentang
        if (keputusan === 'tolak') {
            lockVerifikasiSubmitButton(false);
            return;
        }

        // Jika keputusan ACC: Wajib centang semua (100%)
        if (total > 0 && totalChecked === total) {
            lockVerifikasiSubmitButton(false);
        } else {
            lockVerifikasiSubmitButton(true);
        }
    }

    function lockVerifikasiSubmitButton(isLocked) {
        var btn = document.getElementById('btn-submit-verifikasi');
        var notice = document.getElementById('vf-lock-notice');
        if (!btn) return;

        if (isLocked) {
            btn.disabled = true;
            btn.className = 'bg-gray-300 text-gray-500 cursor-not-allowed px-6 py-2 rounded text-xs font-bold border-0 shadow-none flex items-center gap-1.5 transition';
            if (notice) notice.classList.remove('hidden');
        } else {
            btn.disabled = false;
            btn.className = 'bg-[#1ab394] hover:bg-[#18a689] text-white cursor-pointer px-6 py-2 rounded text-xs font-bold border-0 shadow-xs flex items-center gap-1.5 transition';
            if (notice) notice.classList.add('hidden');
        }
    }

    function toggleReassignModal(val) {
        var wrap = document.getElementById('vf-wrapper-reassign');
        var catatan = document.getElementById('vf-catatan');
        var star = document.getElementById('vf-star-catatan');

        if (val === 'tolak') {
            if (wrap) wrap.classList.remove('hidden');
            if (catatan) {
                catatan.required = true;
                catatan.placeholder = "WAJIB: Tuliskan alasan penolakan dan bagian teknis yang belum memenuhi standar...";
            }
            if (star) star.classList.remove('hidden');
        } else {
            if (wrap) wrap.classList.add('hidden');
            if (catatan) {
                catatan.required = false;
                catatan.placeholder = "Catatan audit (opsional saat ACC)...";
            }
            if (star) star.classList.add('hidden');
        }

        calculateVerifikasiProgress();
    }

    function vfCheckAll(status) {
        document.querySelectorAll('.vf-chk-point').forEach(function (c) {
            c.checked = status;
        });
        calculateVerifikasiProgress();
    }

    function triggerKonfirmasiVerifikasiAkhir() {
        var form = document.getElementById('form-verifikasi-final');

        // Rapikan spasi ganda sebelum validasi & submit
        ['vf-edit-no-aset', 'vf-edit-no-sap', 'vf-edit-ppa', 'vf-edit-hostname', 'vf-attr-edoc', 'vf-attr-nama-pengguna', 'vf-attr-tipe'].forEach(function (id) {
            var el = document.getElementById(id);
            if (el && el.value) {
                el.value = _vfCleanSpaces(el.value);
            }
        });

        if (!form.checkValidity()) {
            form.reportValidity();
            return;
        }

        var keputusanRadio = document.querySelector('#modal-verifikasi-akhir input[name="keputusan"]:checked');
        var keputusan = keputusanRadio ? keputusanRadio.value : 'acc';
        var titleEl = document.getElementById('vf-warning-title');
        var descEl = document.getElementById('vf-warning-desc');
        var headerEl = document.getElementById('vf-warning-header');
        var iconEl = document.getElementById('vf-warning-icon');

        if (keputusan === 'acc') {
            var allCheckboxes = document.querySelectorAll('.vf-chk-point');
            var checkedCheckboxes = document.querySelectorAll('.vf-chk-point:checked');

            if (allCheckboxes.length > 0 && checkedCheckboxes.length < allCheckboxes.length) {
                alert('⛔ Anda WAJIB memverifikasi (mencentang) seluruh poin checkpoint sebelum melakukan ACC Final!');
                return;
            }

            headerEl.className = 'bg-[#1ab394] px-4 py-3 text-white flex items-center gap-2 font-bold text-xs uppercase';
            iconEl.className = 'w-12 h-12 rounded-full bg-emerald-50 text-[#1ab394] border border-emerald-200 flex items-center justify-center mx-auto mb-3 text-xl';
            iconEl.innerHTML = '<i class="fa fa-shield"></i>';
            titleEl.innerText = 'Sahkan Aset Jadi TERDISTRIBUSI?';
            descEl.innerHTML = 'Semua poin fisik telah diverifikasi oleh Supervisor. Perubahan data (jika ada) akan disimpan dan aset resmi berstatus <b>TERDISTRIBUSI</b>.';
        } else {
            headerEl.className = 'bg-[#ed5565] px-4 py-3 text-white flex items-center gap-2 font-bold text-xs uppercase';
            iconEl.className = 'w-12 h-12 rounded-full bg-rose-50 text-[#ed5565] border border-rose-200 flex items-center justify-center mx-auto mb-3 text-xl';
            iconEl.innerHTML = '<i class="fa fa-undo"></i>';
            titleEl.innerText = 'Tolak & Kembalikan ke Staff?';
            descEl.innerText = 'Poin yang tidak tercentang akan di-reset dan instruksi revisi akan dikirimkan kembali ke staff lapangan.';
        }

        document.getElementById('modal-warning-verifikasi').classList.remove('hidden');
    }

    function closeModalWarningVerifikasi() {
        document.getElementById('modal-warning-verifikasi').classList.add('hidden');
    }

    function executeVerifikasiFinalSubmit() {
        closeModalWarningVerifikasi();
        var btn = document.querySelector('#modal-warning-verifikasi button[onclick="executeVerifikasiFinalSubmit()"]');
        if (btn) {
            btn.disabled = true;
            btn.innerHTML = '<i class="fa fa-spinner fa-spin"></i> Memproses...';
        }
        document.getElementById('form-verifikasi-final').submit();
    }

    document.addEventListener('click', function (e) {
        if (!e.target.closest('.custom-combobox-wrapper')) {
            document.querySelectorAll('#modal-verifikasi-akhir [id^="menu-combobox-"]').forEach(m => m.classList.add('hidden'));
            document.querySelectorAll('#modal-verifikasi-akhir [id^="arrow-"]').forEach(a => a.classList.remove('rotate-180'));
            document.querySelectorAll('#modal-verifikasi-akhir .custom-combobox-wrapper').forEach(w => w.classList.remove('z-50'));
        }
        if (e.target.id === 'modal-verifikasi-akhir') closeModalVerifikasiAkhir();
        if (e.target.id === 'modal-warning-verifikasi') closeModalWarningVerifikasi();
    });
</script>