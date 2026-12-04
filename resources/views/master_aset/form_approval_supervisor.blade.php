@php
    // Fallback data master jika belum di-inject dari Controller
    $departemenList = \App\Models\MasterDepartemen::orderBy('nama_departemen')->get();
    $lokasiList = \App\Models\MasterLokasi::orderBy('nama_lokasi')->get();
    $ruanganList = \App\Models\MasterRuangan::orderBy('nama_ruangan')->get();
    if (!isset($ptPemilikList) || empty($ptPemilikList)) {
        $ptPemilikList = \App\Models\MasterPtPemilik::where('is_active', true)->orderBy('nama_pt')->get();
    }
    if (!isset($saranBrand) || empty($saranBrand)) {
        $saranBrand = \App\Models\MasterBrand::where('is_active', true)->orderBy('nama_brand')->pluck('nama_brand')->toArray();
    }
@endphp

<!-- Modal Backdrop & Dialog Approval Supervisor -->
<div id="modal-approval-supervisor"
    class="fixed inset-0 z-50 hidden overflow-y-auto bg-black/60 backdrop-blur-xs flex items-center justify-center p-3 sm:p-4 animate-fadeIn">

    <!-- KONTAINER PUTIH UTAMA (Solid White Container) -->
    <div class="bg-white w-full max-w-5xl rounded-xl shadow-2xl overflow-hidden flex flex-col max-h-[92vh] border border-gray-200 transition-all"
        onclick="event.stopPropagation()">

        <!-- Header Modal -->
        <div class="bg-white border-b border-[#e7eaec] px-6 py-4 flex justify-between items-center shrink-0">
            <div class="flex items-center gap-3">
                <div id="appr-modal-icon-box"
                    class="w-10 h-10 rounded-lg bg-rose-50 text-[#ed5565] border border-rose-200 flex items-center justify-center text-lg">
                    <i class="fa fa-gavel" id="appr-modal-icon"></i>
                </div>
                <div>
                    <h3 class="text-base font-bold text-gray-800 m-0" id="appr-modal-main-title">
                        Evaluasi Data Input &amp; Approval Supervisor
                    </h3>
                    <p class="text-xs text-gray-500 m-0" id="appr-modal-sub-title">Tinjau keabsahan identitas, alokasi penerima, spesifikasi
                        teknis, serta tugaskan checklist tim</p>
                </div>
            </div>
            <button type="button" onclick="closeModalApproval()"
                class="text-gray-400 hover:text-gray-700 bg-transparent border-0 cursor-pointer text-2xl font-light leading-none p-1 outline-none">
                &times;
            </button>
        </div>

        <!-- Body Modal (Scrollable Content) -->
        <div class="p-6 overflow-y-auto flex-1 space-y-5 bg-[#f8fafc]">

            <form id="form-approval-supervisor" method="POST" action="" class="space-y-4 m-0">
                @csrf

                <!-- 1. Ringkasan Penginput & Tag IT -->
                <div class="bg-white border border-gray-200 rounded-lg shadow-xs overflow-hidden">
                    <div class="bg-gray-50 px-4 py-2.5 border-b border-gray-200 flex items-center justify-between">
                        <span class="text-xs font-bold text-gray-700 uppercase tracking-wide flex items-center gap-1.5">
                            <i class="fa fa-user-circle-o text-[#1ab394]"></i> 1. Informasi Penginput &amp; Status
                        </span>
                        <span id="appr-status-badge"
                            class="bg-amber-100 text-amber-800 border border-amber-300 font-mono text-[10px] font-bold px-2 py-0.5 rounded uppercase">
                            MENUNGGU APPROVAL
                        </span>
                    </div>
                    <div class="p-4 grid grid-cols-1 sm:grid-cols-3 gap-3 text-xs">
                        <div>
                            <span class="text-gray-400 block text-[10px] uppercase font-bold">Petugas Officer</span>
                            <span class="font-bold text-gray-800 text-sm block" id="appr-officer-nama">—</span>
                            <span class="text-gray-600 block font-mono text-[11px] font-semibold"
                                id="appr-officer-email">—</span>
                        </div>
                        <div>
                            <span class="text-gray-400 block text-[10px] uppercase font-bold">Waktu Diajukan</span>
                            <span class="font-semibold text-gray-700 block mt-0.5" id="appr-tgl-diajukan">—</span>
                        </div>
                        <div>
                            <span class="text-gray-400 block text-[10px] uppercase font-bold">Nomor IT (QR Pool)</span>
                            <span
                                class="inline-block bg-emerald-50 text-emerald-700 border border-emerald-300 font-mono text-xs font-bold px-2 py-0.5 rounded mt-0.5"
                                id="appr-rfid-code">
                                —
                            </span>
                        </div>
                    </div>
                </div>

                <!-- FIELDSET DATA ASET: KELOMPOK YANG BISA DI-DISABLE SECARA OTOMATIS -->
                <fieldset id="appr-asset-data-fieldset" class="space-y-4 p-0 m-0 border-0">

                    <!-- 2. Identitas Administrasi Aset & Dokumen PPA -->
                    <div class="bg-white border border-gray-200 rounded-lg shadow-xs overflow-visible relative">
                        <div class="bg-gray-50 px-4 py-2.5 border-b border-gray-200 flex items-center justify-between rounded-t-lg">
                            <span class="text-xs font-bold text-gray-700 uppercase tracking-wide flex items-center gap-1.5">
                                <i class="fa fa-id-card-o text-blue-500"></i> 2. Identitas Administrasi Aset &amp; Dokumen PPA
                            </span>
                            <span class="text-[10px] text-gray-400" id="appr-sec2-hint">Dapat dikoreksi langsung oleh Supervisor</span>
                        </div>
                        <div class="p-4 grid grid-cols-1 md:grid-cols-3 gap-3.5">
                            <div>
                                <label class="block text-xs font-bold text-gray-700 uppercase mb-1">
                                    Nomor Accounting (No. Aset) <span class="text-red-500">*</span>
                                </label>
                                <input type="text" name="edit_no_aset" id="appr-edit-no-aset" required
                                    class="w-full border border-gray-300 rounded px-3 py-2 text-xs font-mono font-bold text-gray-800 focus:outline-none focus:border-[#1ab394]">
                            </div>

                            <div>
                                <label class="block text-xs font-bold text-gray-700 uppercase mb-1">
                                    Nomor SAP <span class="text-red-500">*</span>
                                </label>
                                <input type="text" name="edit_no_sap" id="appr-edit-no-sap" required
                                    class="w-full border border-gray-300 rounded px-3 py-2 text-xs font-mono font-bold text-gray-800 focus:outline-none focus:border-[#1ab394]">
                            </div>

                            <div>
                                <div class="flex justify-between items-center mb-1">
                                    <label class="block text-xs font-bold text-gray-700 uppercase">Nomor Dokumen PPA</label>
                                    <span class="text-[10px] text-gray-400 italic">Pengganti Garansi</span>
                                </div>
                                <input type="text" name="edit_nomor_ppa" id="appr-edit-ppa"
                                    placeholder="Nomor referensi PPA pengadaan..."
                                    class="w-full border border-gray-300 rounded px-3 py-2 text-xs font-mono text-gray-800 focus:outline-none focus:border-[#1ab394]">
                            </div>

                            <div>
                                <div class="flex justify-between items-center mb-1">
                                    <label class="block text-xs font-bold text-gray-700 uppercase"
                                        for="appr-edit-tgl-beli">Tanggal Pembelian <span class="text-red-500">*</span></label>
                                    <span class="text-[10px] text-gray-400 italic">Bisa dikoreksi</span>
                                </div>
                                <input type="date" name="attributes[tanggal_pembelian]" id="appr-edit-tgl-beli" required
                                    min="1990-01-01" max="{{ now()->format('Y-m-d') }}"
                                    class="w-full border border-gray-300 rounded px-3 py-2 text-xs font-mono text-gray-800 focus:outline-none focus:border-[#1ab394]">
                            </div>

                            <div>
                                <div class="flex justify-between items-center mb-1">
                                    <label class="block text-xs font-bold text-gray-600 uppercase">Hostname Perangkat</label>
                                    <span class="text-[10px] text-gray-400 italic">Opsional</span>
                                </div>
                                <div class="flex gap-1.5">
                                    <input type="text" name="edit_hostname" id="appr-edit-hostname"
                                        placeholder="Contoh: LAP-001 (Boleh kosong)"
                                        class="w-full border border-gray-300 rounded px-3 py-2 text-xs font-mono uppercase text-gray-800 focus:outline-none focus:border-[#1ab394]">
                                    <button type="button" id="btn-appr-autohost" onclick="generateHostnameAutoAppr()" class="bg-gray-100 hover:bg-gray-200 border border-gray-300 text-gray-700 px-3 py-2 rounded text-xs font-semibold cursor-pointer whitespace-nowrap" title="Generate Otomatis sesuai kategori aset">
                                        <i class="fa fa-magic"></i> Auto
                                    </button>
                                </div>
                            </div>

                            <!-- PT Pemilik (SEARCHABLE COMBOBOX) -->
                            <div class="relative custom-combobox-wrapper" id="combobox-wrapper-appr-edit-pt-pemilik">
                                <label class="block text-xs font-bold text-gray-700 uppercase mb-1">
                                    Perusahaan Pemilik (PT) <span class="text-red-500">*</span>
                                </label>
                                <input type="hidden" name="edit_pt_pemilik_id" id="appr-edit-pt-pemilik" required value="">

                                <button type="button" id="btn-select-appr-edit-pt-pemilik" onclick="toggleApprCombobox('appr-edit-pt-pemilik')"
                                        class="w-full bg-white border border-gray-300 rounded px-3 py-2 text-xs text-left flex justify-between items-center focus:outline-none focus:border-[#1ab394] transition-colors cursor-pointer">
                                    <span id="label-select-appr-edit-pt-pemilik" class="font-medium text-gray-700 truncate">
                                        -- Pilih PT Pemilik --
                                    </span>
                                    <i class="fa fa-chevron-down text-gray-400 text-[10px] ml-2 transition-transform duration-200" id="arrow-appr-edit-pt-pemilik"></i>
                                </button>

                                <div id="menu-combobox-appr-edit-pt-pemilik" class="hidden absolute z-50 left-0 right-0 mt-1 bg-white border border-gray-200 rounded shadow-xl overflow-hidden animate-fadeIn">
                                    <div class="p-2 border-b border-gray-100 bg-gray-50 flex items-center gap-1.5">
                                        <i class="fa fa-search text-gray-400 text-xs ml-1.5"></i>
                                        <input type="text" id="search-input-appr-edit-pt-pemilik" oninput="filterApprComboboxOptions('appr-edit-pt-pemilik', this.value)"
                                               placeholder="Cari PT Pemilik..." autocomplete="off"
                                               class="w-full bg-transparent border-0 px-2 py-1 text-xs text-gray-700 focus:outline-none font-medium">
                                    </div>
                                    <ul id="list-options-appr-edit-pt-pemilik" class="max-h-48 overflow-y-auto m-0 p-1 list-none space-y-0.5 text-xs text-gray-700">
                                        @foreach($ptPemilikList ?? [] as $pt)
                                            @php
                                                $pId = is_object($pt) ? $pt->id : $pt['id'];
                                                $pNama = is_object($pt) ? $pt->nama_pt : $pt['nama_pt'];
                                            @endphp
                                            <li onclick="pilihApprCombobox('appr-edit-pt-pemilik', '{{ $pId }}', '{{ addslashes($pNama) }}')"
                                                class="combobox-option px-2.5 py-1.5 rounded hover:bg-emerald-50 hover:text-[#1ab394] cursor-pointer flex justify-between items-center transition select-none"
                                                data-value="{{ $pId }}"
                                                data-search="{{ strtolower($pNama) }}">
                                                <span>{{ $pNama }}</span>
                                                <i class="fa fa-check text-emerald-600 text-xs hidden check-icon"></i>
                                            </li>
                                        @endforeach
                                        <li class="empty-search-notice p-3 text-center text-gray-400 italic text-xs hidden">PT tidak ditemukan</li>
                                    </ul>
                                </div>
                            </div>

                            <div>
                                <div class="flex justify-between items-center mb-1">
                                    <label class="block text-xs font-bold text-gray-600 uppercase">No. eDoc / Referensi</label>
                                    <span class="text-[10px] text-gray-400 italic">Opsional</span>
                                </div>
                                <input type="text" name="attributes[no_edoc_referensi]" id="appr-attr-edoc"
                                    placeholder="Ref tanda terima / formulir..."
                                    class="w-full border border-gray-300 rounded px-3 py-2 text-xs font-mono text-gray-800 focus:outline-none focus:border-[#1ab394]">
                            </div>
                        </div>
                    </div>

                    <!-- 3. Alokasi Pemegang & Penempatan Unit -->
                    <div class="bg-white border border-gray-200 rounded-lg shadow-xs overflow-visible relative">
                        <div class="bg-gray-50 px-4 py-2.5 border-b border-gray-200 flex items-center justify-between rounded-t-lg">
                            <span class="text-xs font-bold text-gray-700 uppercase tracking-wide flex items-center gap-1.5">
                                <i class="fa fa-users text-[#1ab394]"></i> 3. Alokasi Pemegang &amp; Penempatan Operasional
                            </span>
                            <span class="text-[10px] text-gray-400">Verifikasi calon pengguna akhir unit</span>
                        </div>
                        <div class="p-4 grid grid-cols-1 md:grid-cols-3 gap-3.5 text-xs">
                            <div>
                                <label class="block text-xs font-bold text-gray-700 uppercase mb-1">
                                    Nama User Pemegang <span class="text-red-500">*</span>
                                </label>
                                <input type="text" name="attributes[nama_pengguna]" id="appr-attr-nama-pengguna" required
                                    placeholder="Nama lengkap karyawan..."
                                    class="w-full border border-gray-300 rounded px-3 py-2 text-xs font-semibold text-gray-800 focus:outline-none focus:border-[#1ab394]">
                            </div>

                            <!-- Divisi (Bisa Pilih Master ATAU Ketik Baru) -->
                            <div class="relative custom-combobox-wrapper" id="combobox-wrapper-appr-attr-departemen">
                                <div class="flex justify-between items-center mb-1">
                                    <label class="block text-xs font-bold text-gray-700 uppercase">
                                        Divisi <span class="text-red-500">*</span>
                                    </label>
                                    <button type="button" onclick="toggleApprDivisiManualMode()" class="appr-manual-toggle text-[10px] text-[#1ab394] font-bold hover:underline cursor-pointer border-0 bg-transparent p-0">
                                        <span id="txt-toggle-appr-attr-departemen">+ Ketik Baru</span>
                                    </button>
                                </div>

                                <input type="text" id="input-manual-appr-attr-departemen"
                                       placeholder="Ketik nama divisi baru..." oninput="handleApprDivisiManualTyping(this.value)"
                                       class="hidden w-full border border-gray-300 rounded px-3 py-2 text-xs font-semibold text-gray-800 focus:outline-none focus:border-[#1ab394]">

                                <div id="select-box-appr-attr-departemen">
                                    <input type="hidden" name="attributes[departemen]" id="appr-attr-departemen" required value="">

                                    <button type="button" id="btn-select-appr-attr-departemen" onclick="toggleApprCombobox('appr-attr-departemen')"
                                            class="w-full bg-white border border-gray-300 rounded px-3 py-2 text-xs text-left flex justify-between items-center focus:outline-none focus:border-[#1ab394] transition-colors cursor-pointer">
                                        <span id="label-select-appr-attr-departemen" class="font-medium text-gray-700 truncate">
                                            -- Pilih Divisi --
                                        </span>
                                        <i class="fa fa-chevron-down text-gray-400 text-[10px] ml-2 transition-transform duration-200" id="arrow-appr-attr-departemen"></i>
                                    </button>

                                    <div id="menu-combobox-appr-attr-departemen" class="hidden absolute z-50 left-0 right-0 mt-1 bg-white border border-gray-200 rounded shadow-xl overflow-hidden animate-fadeIn">
                                        <div class="p-2 border-b border-gray-100 bg-gray-50 flex items-center gap-1.5">
                                            <i class="fa fa-search text-gray-400 text-xs ml-1.5"></i>
                                            <input type="text" id="search-input-appr-attr-departemen" oninput="filterApprComboboxOptions('appr-attr-departemen', this.value)"
                                                   placeholder="Cari divisi..." autocomplete="off"
                                                   class="w-full bg-transparent border-0 px-2 py-1 text-xs text-gray-700 focus:outline-none font-medium">
                                        </div>
                                        <ul id="list-options-appr-attr-departemen" class="max-h-48 overflow-y-auto m-0 p-1 list-none space-y-0.5 text-xs text-gray-700">
                                            @foreach($departemenList ?? [] as $dept)
                                                <li onclick="pilihApprCombobox('appr-attr-departemen', '{{ addslashes($dept->nama_departemen) }}', '{{ addslashes($dept->nama_departemen) }}'); handleApprDeptChange('{{ addslashes($dept->nama_departemen) }}');"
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

                            <!-- Departemen (Bisa Pilih Master ATAU Ketik Baru) -->
                            <div class="relative custom-combobox-wrapper" id="combobox-wrapper-appr-attr-sub-departemen">
                                <div class="flex justify-between items-center mb-1">
                                    <label class="block text-xs font-bold text-gray-700 uppercase">
                                        Departemen <span id="star-appr-sub-dept" class="text-red-500 hidden">*</span>
                                    </label>
                                    <button type="button" onclick="toggleApprSubDeptManualWithGuard()" class="appr-manual-toggle text-[10px] text-[#1ab394] font-bold hover:underline cursor-pointer border-0 bg-transparent p-0">
                                        <span id="txt-toggle-appr-attr-sub-departemen">+ Ketik Baru</span>
                                    </button>
                                </div>

                                <input type="text" id="input-manual-appr-attr-sub-departemen"
                                       placeholder="Ketik nama departemen baru..." oninput="syncApprManualToHidden('appr-attr-sub-departemen', this.value)"
                                       class="hidden w-full border border-gray-300 rounded px-3 py-2 text-xs font-semibold text-gray-800 focus:outline-none focus:border-[#1ab394]">

                                <div id="select-box-appr-attr-sub-departemen">
                                    <input type="hidden" name="attributes[sub_departemen]" id="appr-attr-sub-departemen" value="">

                                    <button type="button" id="btn-select-appr-attr-sub-departemen" onclick="toggleApprCombobox('appr-attr-sub-departemen')"
                                            class="w-full bg-white border border-gray-300 rounded px-3 py-2 text-xs text-left flex justify-between items-center focus:outline-none focus:border-[#1ab394] transition-colors cursor-pointer">
                                        <span id="label-select-appr-attr-sub-departemen" class="font-medium text-gray-700 truncate">
                                            -- Pilih Departemen --
                                        </span>
                                        <i class="fa fa-chevron-down text-gray-400 text-[10px] ml-2 transition-transform duration-200" id="arrow-appr-attr-sub-departemen"></i>
                                    </button>

                                    <div id="menu-combobox-appr-attr-sub-departemen" class="hidden absolute z-50 left-0 right-0 mt-1 bg-white border border-gray-200 rounded shadow-xl overflow-hidden animate-fadeIn">
                                        <div class="p-2 border-b border-gray-100 bg-gray-50 flex items-center gap-1.5">
                                            <i class="fa fa-search text-gray-400 text-xs ml-1.5"></i>
                                            <input type="text" id="search-input-appr-attr-sub-departemen" oninput="filterApprComboboxOptions('appr-attr-sub-departemen', this.value)"
                                                   placeholder="Cari departemen..." autocomplete="off"
                                                   class="w-full bg-transparent border-0 px-2 py-1 text-xs text-gray-700 focus:outline-none font-medium">
                                        </div>
                                        <ul id="list-options-appr-attr-sub-departemen" class="max-h-48 overflow-y-auto m-0 p-1 list-none space-y-0.5 text-xs text-gray-700">
                                            <li class="p-3 text-center text-gray-400 italic text-xs placeholder-item">Pilih Divisi terlebih dahulu</li>
                                        </ul>
                                    </div>
                                </div>
                            </div>

                            <!-- Lokasi Gedung (Bisa Pilih Master ATAU Ketik Baru) -->
                            <div class="relative custom-combobox-wrapper" id="combobox-wrapper-appr-attr-lokasi">
                                <div class="flex justify-between items-center mb-1">
                                    <label class="block text-xs font-bold text-gray-700 uppercase">
                                        Lokasi Gedung / Penempatan <span class="text-red-500">*</span>
                                    </label>
                                    <button type="button" onclick="toggleApprInputManualField('appr-attr-lokasi')" class="appr-manual-toggle text-[10px] text-[#1ab394] font-bold hover:underline cursor-pointer border-0 bg-transparent p-0">
                                        <span id="txt-toggle-appr-attr-lokasi">+ Ketik Baru</span>
                                    </button>
                                </div>

                                <input type="text" id="input-manual-appr-attr-lokasi"
                                       placeholder="Ketik lokasi gedung baru..." oninput="syncApprManualToHidden('appr-attr-lokasi', this.value)"
                                       class="hidden w-full border border-gray-300 rounded px-3 py-2 text-xs font-semibold text-gray-800 focus:outline-none focus:border-[#1ab394]">

                                <div id="select-box-appr-attr-lokasi">
                                    <input type="hidden" name="attributes[lokasi_ruang]" id="appr-attr-lokasi" required value="">

                                    <button type="button" id="btn-select-appr-attr-lokasi" onclick="toggleApprCombobox('appr-attr-lokasi')"
                                            class="w-full bg-white border border-gray-300 rounded px-3 py-2 text-xs text-left flex justify-between items-center focus:outline-none focus:border-[#1ab394] transition-colors cursor-pointer">
                                        <span id="label-select-appr-attr-lokasi" class="font-medium text-gray-700 truncate">
                                            -- Pilih Lokasi Gedung --
                                        </span>
                                        <i class="fa fa-chevron-down text-gray-400 text-[10px] ml-2 transition-transform duration-200" id="arrow-appr-attr-lokasi"></i>
                                    </button>

                                    <div id="menu-combobox-appr-attr-lokasi" class="hidden absolute z-50 left-0 right-0 mt-1 bg-white border border-gray-200 rounded shadow-xl overflow-hidden animate-fadeIn">
                                        <div class="p-2 border-b border-gray-100 bg-gray-50 flex items-center gap-1.5">
                                            <i class="fa fa-search text-gray-400 text-xs ml-1.5"></i>
                                            <input type="text" id="search-input-appr-attr-lokasi" oninput="filterApprComboboxOptions('appr-attr-lokasi', this.value)"
                                                   placeholder="Cari lokasi gedung..." autocomplete="off"
                                                   class="w-full bg-transparent border-0 px-2 py-1 text-xs text-gray-700 focus:outline-none font-medium">
                                        </div>
                                        <ul id="list-options-appr-attr-lokasi" class="max-h-48 overflow-y-auto m-0 p-1 list-none space-y-0.5 text-xs text-gray-700">
                                            @foreach($lokasiList ?? [] as $lok)
                                                <li onclick="pilihApprCombobox('appr-attr-lokasi', '{{ addslashes($lok->nama_lokasi) }}', '{{ addslashes($lok->nama_lokasi) }}')"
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

                            <!-- Ruangan Kerja (Bisa Pilih Master ATAU Ketik Baru) -->
                            <div class="relative custom-combobox-wrapper" id="combobox-wrapper-appr-attr-ruangan">
                                <div class="flex justify-between items-center mb-1">
                                    <label class="block text-xs font-bold text-gray-700 uppercase">
                                        Ruangan Kerja <span class="text-red-500">*</span>
                                    </label>
                                    <button type="button" onclick="toggleApprInputManualField('appr-attr-ruangan')" class="appr-manual-toggle text-[10px] text-[#1ab394] font-bold hover:underline cursor-pointer border-0 bg-transparent p-0">
                                        <span id="txt-toggle-appr-attr-ruangan">+ Ketik Baru</span>
                                    </button>
                                </div>

                                <input type="text" id="input-manual-appr-attr-ruangan"
                                       placeholder="Ketik nama ruangan baru..." oninput="syncApprManualToHidden('appr-attr-ruangan', this.value)"
                                       class="hidden w-full border border-gray-300 rounded px-3 py-2 text-xs font-semibold text-gray-800 focus:outline-none focus:border-[#1ab394]">

                                <div id="select-box-appr-attr-ruangan">
                                    <input type="hidden" name="attributes[ruangan]" id="appr-attr-ruangan" required value="">

                                    <button type="button" id="btn-select-appr-attr-ruangan" onclick="toggleApprCombobox('appr-attr-ruangan')"
                                            class="w-full bg-white border border-gray-300 rounded px-3 py-2 text-xs text-left flex justify-between items-center focus:outline-none focus:border-[#1ab394] transition-colors cursor-pointer">
                                        <span id="label-select-appr-attr-ruangan" class="font-medium text-gray-700 truncate">
                                            -- Pilih Ruangan Kerja --
                                        </span>
                                        <i class="fa fa-chevron-down text-gray-400 text-[10px] ml-2 transition-transform duration-200" id="arrow-appr-attr-ruangan"></i>
                                    </button>

                                    <div id="menu-combobox-appr-attr-ruangan" class="hidden absolute z-50 left-0 right-0 mt-1 bg-white border border-gray-200 rounded shadow-xl overflow-hidden animate-fadeIn">
                                        <div class="p-2 border-b border-gray-100 bg-gray-50 flex items-center gap-1.5">
                                            <i class="fa fa-search text-gray-400 text-xs ml-1.5"></i>
                                            <input type="text" id="search-input-appr-attr-ruangan" oninput="filterApprComboboxOptions('appr-attr-ruangan', this.value)"
                                                   placeholder="Cari ruangan..." autocomplete="off"
                                                   class="w-full bg-transparent border-0 px-2 py-1 text-xs text-gray-700 focus:outline-none font-medium">
                                        </div>
                                        <ul id="list-options-appr-attr-ruangan" class="max-h-48 overflow-y-auto m-0 p-1 list-none space-y-0.5 text-xs text-gray-700">
                                            @foreach($ruanganList ?? [] as $ruang)
                                                <li onclick="pilihApprCombobox('appr-attr-ruangan', '{{ addslashes($ruang->nama_ruangan) }}', '{{ addslashes($ruang->nama_ruangan) }}')"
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

                    <!-- 4. Klasifikasi & Atribut Spesifikasi Teknis -->
                    <div class="bg-white border border-gray-200 rounded-lg shadow-xs overflow-visible relative">
                        <div class="bg-gray-50 px-4 py-2.5 border-b border-gray-200 flex items-center justify-between rounded-t-lg">
                            <span class="text-xs font-bold text-gray-700 uppercase tracking-wide flex items-center gap-1.5">
                                <i class="fa fa-sliders text-[#1ab394]"></i> 4. Klasifikasi &amp; Atribut Spesifikasi Teknis
                            </span>
                            <span class="text-[10px] text-gray-400">Kategori: <strong id="appr-kategori-label"
                                    class="text-gray-700 font-mono">—</strong></span>
                        </div>
                        <div class="p-4 space-y-4">
                            <div class="grid grid-cols-1 md:grid-cols-3 gap-3.5">
                                <div>
                                    <label class="block text-xs font-bold text-gray-600 uppercase mb-1">Kategori Perangkat</label>
                                    <input type="text" id="appr-display-jenis" readonly
                                        class="w-full bg-gray-100 border border-gray-300 rounded px-3 py-2 text-xs font-semibold text-gray-600 cursor-not-allowed">
                                    <input type="hidden" name="attributes[jenis]" id="appr-hidden-jenis">
                                </div>

                                <!-- Brand / Merek (Bisa Pilih Master ATAU Ketik Baru) -->
                                <div class="relative custom-combobox-wrapper" id="combobox-wrapper-appr-attr-brand">
                                    <div class="flex justify-between items-center mb-1">
                                        <label class="block text-xs font-bold text-gray-700 uppercase">
                                            Brand / Merek <span class="text-red-500">*</span>
                                        </label>
                                        <button type="button" onclick="toggleApprInputManualField('appr-attr-brand')" class="appr-manual-toggle text-[10px] text-[#1ab394] font-bold hover:underline cursor-pointer border-0 bg-transparent p-0">
                                            <span id="txt-toggle-appr-attr-brand">+ Ketik Baru</span>
                                        </button>
                                    </div>

                                    <input type="text" id="input-manual-appr-attr-brand"
                                           placeholder="Ketik merek/brand baru..." oninput="syncApprManualToHidden('appr-attr-brand', this.value)"
                                           class="hidden w-full border border-gray-300 rounded px-3 py-2 text-xs font-semibold text-gray-800 focus:outline-none focus:border-[#1ab394]">

                                    <div id="select-box-appr-attr-brand">
                                        <input type="hidden" name="attributes[brand]" id="appr-attr-brand" required value="">

                                        <button type="button" id="btn-select-appr-attr-brand" onclick="toggleApprCombobox('appr-attr-brand')"
                                                class="w-full bg-white border border-gray-300 rounded px-3 py-2 text-xs text-left flex justify-between items-center focus:outline-none focus:border-[#1ab394] transition-colors cursor-pointer">
                                            <span id="label-select-appr-attr-brand" class="font-medium text-gray-700 truncate">
                                                -- Pilih Brand Dari Master --
                                            </span>
                                            <i class="fa fa-chevron-down text-gray-400 text-[10px] ml-2 transition-transform duration-200" id="arrow-appr-attr-brand"></i>
                                        </button>

                                        <div id="menu-combobox-appr-attr-brand" class="hidden absolute z-50 left-0 right-0 mt-1 bg-white border border-gray-200 rounded shadow-xl overflow-hidden animate-fadeIn">
                                            <div class="p-2 border-b border-gray-100 bg-gray-50 flex items-center gap-1.5">
                                                <i class="fa fa-search text-gray-400 text-xs ml-1.5"></i>
                                                <input type="text" id="search-input-appr-attr-brand" oninput="filterApprComboboxOptions('appr-attr-brand', this.value)"
                                                       placeholder="Cari merek (Dell, HP, Lenovo)..." autocomplete="off"
                                                       class="w-full bg-transparent border-0 px-2 py-1 text-xs text-gray-700 focus:outline-none font-medium">
                                            </div>
                                            <ul id="list-options-appr-attr-brand" class="max-h-48 overflow-y-auto m-0 p-1 list-none space-y-0.5 text-xs text-gray-700">
                                                @foreach($saranBrand as $b)
                                                    @php
                                                        $namaBrand = is_object($b) ? $b->nama_brand : (is_array($b) ? $b['nama_brand'] : (string)$b);
                                                    @endphp
                                                    <li onclick="pilihApprCombobox('appr-attr-brand', '{{ addslashes($namaBrand) }}', '{{ addslashes($namaBrand) }}')"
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
                                    <label class="block text-xs font-bold text-gray-700 uppercase mb-1">Tipe / Seri Model <span class="text-red-500">*</span></label>
                                    <input type="text" name="attributes[tipe]" id="appr-attr-tipe" required
                                        class="w-full border border-gray-300 rounded px-3 py-2 text-xs focus:outline-none focus:border-[#1ab394]">
                                </div>
                            </div>

                            <!-- Dynamic Spec Attributes Container -->
                            <div class="border-t border-gray-100 pt-3">
                                <span class="text-[11px] font-bold text-gray-500 uppercase tracking-wide mb-2.5 block">
                                    Parameter Spesifikasi Khusus Unit
                                </span>
                                <div id="appr-dynamic-specs-container" class="grid grid-cols-1 md:grid-cols-3 gap-3.5">
                                    <div
                                        class="col-span-full text-center py-3 text-gray-400 italic text-xs bg-gray-50 border border-dashed border-gray-200 rounded">
                                        Memuat parameter spesifikasi...
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- 5. Dokumentasi Fisik Unit -->
                    <div class="bg-white border border-gray-200 rounded-lg shadow-xs overflow-hidden">
                        <div class="bg-gray-50 px-4 py-2.5 border-b border-gray-200 flex items-center justify-between">
                            <span class="text-xs font-bold text-gray-700 uppercase tracking-wide flex items-center gap-1.5">
                                <i class="fa fa-camera text-indigo-500"></i> 5. Dokumentasi Fisik Unit
                            </span>
                            <span class="text-[10px] text-gray-400" id="appr-foto-count">Total Foto</span>
                        </div>
                        <div class="p-4">
                            <div
                                class="mb-3 p-3 bg-gray-50 border border-gray-200 rounded text-xs flex flex-col sm:flex-row sm:items-center gap-3">
                                <div>
                                    <span class="text-gray-400 block text-[10px] uppercase font-bold">Kondisi Fisik
                                        Unit</span>
                                    <span id="appr-kondisi-badge" class="inline-block mt-0.5">—</span>
                                </div>
                                <div class="flex-1">
                                    <span class="text-gray-400 block text-[10px] uppercase font-bold">Catatan Officer</span>
                                    <span id="appr-kondisi-catatan" class="font-medium text-gray-700">—</span>
                                </div>
                            </div>
                            <div id="appr-fotos-gallery" class="grid grid-cols-2 sm:grid-cols-4 md:grid-cols-5 gap-3"></div>
                            <div id="appr-no-fotos"
                                class="hidden text-center py-5 text-gray-400 italic text-xs bg-gray-50 border border-dashed border-gray-200 rounded">
                                <i class="fa fa-picture-o text-2xl block mb-1 text-gray-300"></i>
                                Tidak ada foto dokumentasi fisik yang dilampirkan.
                            </div>
                        </div>
                    </div>

                </fieldset>

                <!-- 6. Form Keputusan & Penugasan Langsung ke Tim (TETAP AKTIF) -->
                <div class="bg-white border-2 border-[#1ab394] rounded-lg shadow-sm overflow-hidden" id="appr-sec6-container">
                    <div class="bg-[#1ab394] px-4 py-2.5 text-white flex items-center justify-between" id="appr-sec6-header">
                        <span class="text-xs font-bold uppercase tracking-wide flex items-center gap-1.5">
                            <i class="fa fa-check-square-o"></i> <span id="appr-sec6-title">6. Keputusan Evaluasi &amp; Penugasan Tim</span>
                        </span>
                        <span class="text-[10px] opacity-90 font-medium" id="appr-sec6-subtitle">Tentukan kelanjutan alur data</span>
                    </div>
                    <div class="p-4 space-y-4">
                        
                        <!-- Pilihan Keputusan Radio (Hanya muncul saat status masih menunggu_approval) -->
                        <div id="appr-decision-box">
                            <label class="block text-xs font-bold text-gray-700 uppercase mb-2">Pilih Keputusan <span
                                    class="text-red-500">*</span></label>
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                <label
                                    class="border-2 border-green-200 hover:border-green-400 bg-green-50/50 p-3.5 rounded-lg flex items-center gap-3 cursor-pointer transition">
                                    <input type="radio" name="keputusan" value="acc" checked
                                        onchange="handleDecisionModalChange(this.value)"
                                        class="w-4 h-4 text-[#1ab394] focus:ring-[#1ab394]">
                                    <div>
                                        <span class="font-bold text-xs text-green-800 block">SETUJUI &amp; ASSIGN KE TIM (ACC)</span>
                                        <span class="text-[11px] text-green-700">Data valid, tentukan teknisi tim dan instruksi tugas teknis.</span>
                                    </div>
                                </label>
                                <label
                                    class="border-2 border-red-200 hover:border-red-400 bg-red-50/50 p-3.5 rounded-lg flex items-center gap-3 cursor-pointer transition">
                                    <input type="radio" name="keputusan" value="revisi"
                                        onchange="handleDecisionModalChange(this.value)"
                                        class="w-4 h-4 text-red-600 focus:ring-red-500">
                                    <div>
                                        <span class="font-bold text-xs text-red-800 block">KEMBALIKAN KE OFFICER (REVISI)</span>
                                        <span class="text-[11px] text-red-700">Data belum sesuai, instruksikan revisi ke Officer.</span>
                                    </div>
                                </label>
                            </div>
                        </div>

                        <!-- Panel Penugasan Tim -->
                        <div id="modal-panel-penugasan-tim"
                            class="space-y-3.5 p-4 bg-emerald-50/40 border border-emerald-200 rounded-lg">
                            <div
                                class="flex items-center gap-2 text-emerald-800 font-bold text-xs uppercase border-b border-emerald-200 pb-2">
                                <i class="fa fa-tasks"></i> Penugasan Checklist Teknis Tim Lapangan
                            </div>

                            <div class="grid grid-cols-1 md:grid-cols-2 gap-3.5">
                                <div>
                                    <label class="block text-xs font-bold text-gray-700 uppercase mb-1">
                                        Tugaskan Kepada Staff <span class="text-red-500">*</span>
                                    </label>
                                    <select name="assigned_to" id="appr-select-assigned-to" required
                                        class="w-full bg-white border border-gray-300 rounded px-3 py-2 text-xs font-semibold text-gray-800 focus:outline-none focus:border-[#1ab394]">
                                        <option value="">-- Pilih Staff --</option>
                                        @foreach($timUsers ?? [] as $tu)
                                            @if(in_array(strtolower($tu->role), ['tim', 'staff', 'technical support']))
                                                <option value="{{ $tu->id }}">
                                                    {{ $tu->nama ?? $tu->name }} ({{ strtoupper($tu->role) }})
                                                </option>
                                            @endif
                                        @endforeach
                                    </select>
                                </div>

                                <div>
                                    <label class="block text-xs font-bold text-gray-700 uppercase mb-1">
                                        Instruksi Tugas Pengerjaan <span class="text-red-500">*</span>
                                    </label>
                                    <input type="text" name="deskripsi" id="appr-input-deskripsi" required
                                        value="Lakukan pengecekan fisik, instalasi OS/software standar, dan verifikasi kelayakan unit."
                                        placeholder="Instruksi pengerjaan untuk teknisi tim..."
                                        class="w-full border border-gray-300 rounded px-3 py-2 text-xs text-gray-800 focus:outline-none focus:border-[#1ab394]">
                                </div>
                            </div>

                            <!-- Checkpoint Picker -->
                            <div>
                                <label class="block text-xs font-bold text-gray-700 uppercase mb-1">
                                    Pilih Checkpoint Pengerjaan Teknis <span class="text-red-500">*</span>
                                </label>

                                <div class="flex gap-2 mb-2">
                                    <select id="modal-select-cp-source"
                                        class="flex-1 bg-white border border-gray-300 rounded px-3 py-1.5 text-xs focus:outline-none focus:border-[#1ab394]">
                                        <option value="">-- Pilih dari Daftar Master Checkpoint --</option>
                                        @php
                                            $listPilihan = !empty($saranCheckpoints) ? $saranCheckpoints : [
                                                'Verifikasi Kondisi Fisik & Port',
                                                'Pemasangan Stiker QR Code Fisik',
                                                'Instalasi OS & Software Standar',
                                                'Pengujian Jaringan & Hostname',
                                                'Pencatatan Serial Number & MAC Address',
                                                'Setting IP Statis / DHCP Pool',
                                                'Testing Printer / Test Print Page',
                                                'Konfigurasi Antivirus & Agent Keamanan'
                                            ];
                                        @endphp
                                        @foreach($listPilihan as $cp)
                                            <option value="{{ $cp }}">{{ $cp }}</option>
                                        @endforeach
                                    </select>
                                    <button type="button" onclick="modalAddSelectedCheckpoint()"
                                        class="bg-[#1ab394] hover:bg-[#18a689] text-white px-3.5 py-1.5 rounded text-xs font-semibold cursor-pointer whitespace-nowrap transition shadow-xs">
                                        <i class="fa fa-plus mr-1"></i> Tambahkan
                                    </button>
                                </div>

                                <div class="flex gap-2 mb-2.5">
                                    <input type="text" id="modal-input-custom-cp"
                                        placeholder="Atau ketik poin teknis kustom..."
                                        class="flex-1 border border-gray-300 rounded px-3 py-1.5 text-xs focus:outline-none focus:border-[#1ab394]">
                                    <button type="button" onclick="modalAddCustomCheckpoint()"
                                        class="bg-gray-100 hover:bg-gray-200 border border-gray-300 text-gray-700 px-3 py-1.5 rounded text-xs font-semibold cursor-pointer whitespace-nowrap">
                                        + Tambah Manual
                                    </button>
                                </div>

                                <!-- List Item Checkpoint Terpilih -->
                                <div class="bg-white border border-gray-200 rounded p-3 min-h-[50px]">
                                    <span
                                        class="text-[10px] text-gray-400 font-bold uppercase tracking-wider block mb-2">Daftar
                                        Checkpoint yang Ditugaskan:</span>
                                    <div id="modal-selected-cp-list" class="flex flex-wrap gap-2"></div>
                                    <p id="modal-empty-cp-msg" class="hidden text-xs text-red-500 italic m-0 mt-1">⚠️
                                        Belum ada checkpoint dipilih. Harap pilih minimal 1 poin.</p>
                                </div>
                            </div>
                        </div>

                        <!-- Catatan Supervisor -->
                        <div id="appr-catatan-wrapper">
                            <label class="block text-xs font-bold text-gray-700 uppercase mb-1">
                                Catatan Supervisor <span id="modal-star-catatan" class="text-red-500 hidden">*</span>
                            </label>
                            <textarea name="catatan" id="appr-catatan-keputusan" rows="2"
                                placeholder="Catatan operasional tambahan (opsional saat ACC, wajib diisi saat Revisi)..."
                                class="w-full border border-gray-300 rounded p-3 text-xs focus:outline-none focus:border-[#1ab394] font-medium"></textarea>
                        </div>
                    </div>
                </div>

            </form>
        </div>

        <!-- Footer Modal -->
        <div class="bg-white border-t border-gray-200 px-6 py-3.5 flex justify-between items-center shrink-0">
            <button type="button" onclick="closeModalApproval()"
                class="bg-white border border-gray-300 text-gray-700 hover:bg-gray-50 px-4 py-2 rounded text-xs font-semibold cursor-pointer shadow-xs transition">
                Batal
            </button>
            <button type="button" onclick="triggerKonfirmasiApproval()" id="appr-btn-submit-text"
                class="bg-[#1ab394] hover:bg-[#18a689] text-white px-6 py-2 rounded text-xs font-bold border-0 cursor-pointer shadow-xs flex items-center gap-1.5 transition">
                <i class="fa fa-send"></i> Proses
            </button>
        </div>

    </div>
</div>

<!-- MODAL POP-UP WARNING KONFIRMASI KEPUTUSAN SUPERVISOR -->
<div id="modal-warning-approval"
    class="fixed inset-0 z-[60] hidden bg-black/60 backdrop-blur-xs flex items-center justify-center p-4 animate-fadeIn">
    <div class="bg-white rounded-lg shadow-2xl w-full max-w-sm overflow-hidden border border-gray-200">
        <div class="bg-[#f8ac59] px-4 py-3 text-white flex items-center gap-2 font-bold text-xs uppercase"
            id="appr-warning-header">
            <i class="fa fa-exclamation-triangle text-base"></i>
            <span id="appr-warning-header-text">Konfirmasi Keputusan Evaluasi</span>
        </div>
        <div class="p-5 text-center">
            <div class="w-12 h-12 rounded-full bg-amber-50 text-amber-500 border border-amber-200 flex items-center justify-center mx-auto mb-3 text-xl"
                id="appr-warning-icon">
                <i class="fa fa-question"></i>
            </div>
            <h4 class="text-sm font-bold text-gray-800 mb-1" id="appr-warning-title">Apakah Anda Yakin?</h4>
            <p class="text-xs text-gray-500 leading-relaxed m-0" id="appr-warning-desc">
                Pemberian persetujuan akan langsung mendelegasikan tugas ke tim dan mengirimkan notifikasi WhatsApp.
            </p>
        </div>
        <div class="bg-gray-50 border-t border-gray-100 px-4 py-3 flex justify-end gap-2">
            <button type="button" onclick="closeModalWarningApproval()"
                class="px-3 py-1.5 bg-white border border-gray-300 rounded text-xs font-semibold text-gray-600 hover:bg-gray-100 cursor-pointer shadow-xs">
                Periksa Kembali
            </button>
            <button type="button" onclick="executeApprovalSubmit()"
                class="px-4 py-1.5 bg-[#1ab394] hover:bg-[#18a689] text-white rounded text-xs font-bold border-0 cursor-pointer shadow-xs flex items-center gap-1">
                <i class="fa fa-check"></i> Lanjutkan Proses
            </button>
        </div>
    </div>
</div>

<script>
    function _apprEscapeHtml(str) {
        if (str === null || str === undefined) return '';
        return String(str)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    }

    function _apprNormalizeKey(str) {
        return String(str ?? '').replace(/\s+/g, ' ').trim().toLowerCase();
    }

    function _apprCleanSpaces(str) {
        return String(str ?? '').replace(/\s+/g, ' ').trim();
    }

    var supervisorMasterSpecs = @json($masterSpekPerKategori ?? []);
    var _currentModalMode = 'approval'; // 'approval' atau 'edit_penugasan'

    const apprComboboxLabels = {
        'appr-edit-pt-pemilik': 'PT Pemilik',
        'appr-attr-departemen': 'Divisi',
        'appr-attr-sub-departemen': 'Departemen',
        'appr-attr-lokasi': 'Lokasi Gedung',
        'appr-attr-ruangan': 'Ruangan Kerja',
        'appr-attr-brand': 'Brand Dari Master'
    };

    // ─── SILENT ANTI-DUPLIKAT HELPER & TOGGLE KETIK BARU ────────────
    function cariApprOpsiMasterCocok(fieldId, rawText) {
        const targetNorm = _apprNormalizeKey(rawText);
        if (!targetNorm) return null;

        const listWrapper = document.getElementById('list-options-' + fieldId);
        if (!listWrapper) return null;

        let found = null;
        listWrapper.querySelectorAll('.combobox-option').forEach(el => {
            if (found) return;
            const optVal   = el.getAttribute('data-value') || '';
            const optLabel = el.querySelector('span')?.textContent.trim() || optVal;
            if (_apprNormalizeKey(optVal) === targetNorm || _apprNormalizeKey(optLabel) === targetNorm) {
                found = { value: optVal, label: optLabel };
            }
        });
        return found;
    }

    function syncApprManualToHidden(fieldId, val) {
        const hiddenInput   = document.getElementById(fieldId);
        const cleaned       = _apprCleanSpaces(val);
        const matchedMaster = cariApprOpsiMasterCocok(fieldId, cleaned);
        const finalValue    = matchedMaster ? matchedMaster.value : cleaned;

        if (hiddenInput) {
            hiddenInput.value = finalValue;
        }
    }

    function toggleApprInputManualField(fieldId) {
        var fieldset = document.getElementById('appr-asset-data-fieldset');
        if (fieldset && fieldset.disabled) return;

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
                syncApprManualToHidden(fieldId, inputManual.value);
            }
        } else {
            const typedVal = _apprCleanSpaces(inputManual.value);
            if (typedVal !== '') {
                const matchedOpt = cariApprOpsiMasterCocok(fieldId, typedVal);
                if (matchedOpt) {
                    pilihApprCombobox(fieldId, matchedOpt.value, matchedOpt.label);
                    if (fieldId === 'appr-attr-departemen') handleApprDeptChange(matchedOpt.value);
                }
            }
            inputManual.classList.add('hidden');
            selectBox.classList.remove('hidden');
            if (toggleBtnTxt) toggleBtnTxt.innerText = '+ Ketik Baru';
        }
    }

    function toggleApprDivisiManualMode() {
        var fieldset = document.getElementById('appr-asset-data-fieldset');
        if (fieldset && fieldset.disabled) return;

        const inputManual = document.getElementById('input-manual-appr-attr-departemen');
        const isSwitchingToManual = inputManual && inputManual.classList.contains('hidden');

        toggleApprInputManualField('appr-attr-departemen');

        if (isSwitchingToManual) {
            handleApprDivisiManualTyping(inputManual.value);
        } else {
            const subInputManual = document.getElementById('input-manual-appr-attr-sub-departemen');
            const subSelectBox   = document.getElementById('select-box-appr-attr-sub-departemen');
            const toggleTxt      = document.getElementById('txt-toggle-appr-attr-sub-departemen');
            const starSub        = document.getElementById('star-appr-sub-dept');
            const subHidden      = document.getElementById('appr-attr-sub-departemen');

            if (subInputManual && !subInputManual.classList.contains('hidden')) {
                subInputManual.classList.add('hidden');
                subSelectBox.classList.remove('hidden');
                if (toggleTxt) toggleTxt.innerText = '+ Ketik Baru';
            }
            if (starSub) starSub.classList.add('hidden');
            if (subInputManual) subInputManual.required = false;
            if (subHidden) subHidden.required = false;

            const currentMasterDiv = document.getElementById('appr-attr-departemen')?.value || '';
            handleApprDeptChange(currentMasterDiv);
        }
    }

    function handleApprDivisiManualTyping(divisiVal) {
        syncApprManualToHidden('appr-attr-departemen', divisiVal);

        const subInputManual = document.getElementById('input-manual-appr-attr-sub-departemen');
        const subSelectBox   = document.getElementById('select-box-appr-attr-sub-departemen');
        const toggleTxt      = document.getElementById('txt-toggle-appr-attr-sub-departemen');
        const starSub        = document.getElementById('star-appr-sub-dept');
        const subHidden      = document.getElementById('appr-attr-sub-departemen');

        if (_apprCleanSpaces(divisiVal) !== '') {
            if (subInputManual && subInputManual.classList.contains('hidden')) {
                subSelectBox.classList.add('hidden');
                subInputManual.classList.remove('hidden');
                if (toggleTxt) toggleTxt.innerText = '← Pilih Dari Master';
            }
            if (starSub) starSub.classList.remove('hidden');
            if (subInputManual) subInputManual.required = true;
            if (subHidden) {
                subHidden.required = true;
                syncApprManualToHidden('appr-attr-sub-departemen', subInputManual.value);
            }
        } else {
            if (starSub) starSub.classList.add('hidden');
            if (subInputManual) subInputManual.required = false;
            if (subHidden) subHidden.required = false;
        }
    }

    function toggleApprSubDeptManualWithGuard() {
        var fieldset = document.getElementById('appr-asset-data-fieldset');
        if (fieldset && fieldset.disabled) return;

        const currentDivisi = document.getElementById('appr-attr-departemen')?.value || '';
        if (!_apprCleanSpaces(currentDivisi)) {
            alert('⚠️ Harap pilih atau ketik Divisi terlebih dahulu sebelum menambahkan Departemen turunan.');
            return;
        }
        toggleApprInputManualField('appr-attr-sub-departemen');
    }

    function resetAllApprManualFields() {
        document.querySelectorAll('#modal-approval-supervisor [id^="input-manual-"]').forEach(inp => {
            inp.value = '';
            inp.classList.add('hidden');
            inp.required = false;
        });
        document.querySelectorAll('#modal-approval-supervisor [id^="select-box-"]').forEach(box => {
            box.classList.remove('hidden');
        });
        document.querySelectorAll('#modal-approval-supervisor [id^="txt-toggle-"]').forEach(txt => {
            txt.innerText = '+ Ketik Baru';
        });
        const starSub = document.getElementById('star-appr-sub-dept');
        if (starSub) starSub.classList.add('hidden');
    }

    function toggleApprCombobox(fieldId, forceOpen = null) {
        // Jika fieldset terkunci (disabled), jangan izinkan combobox terbuka
        var fieldset = document.getElementById('appr-asset-data-fieldset');
        if (fieldset && fieldset.disabled) return;

        const menu = document.getElementById('menu-combobox-' + fieldId);
        const arrow = document.getElementById('arrow-' + fieldId);
        const searchInput = document.getElementById('search-input-' + fieldId);
        const wrapper = document.getElementById('combobox-wrapper-' + fieldId);
        if (!menu) return;

        const isOpen = forceOpen !== null ? forceOpen : menu.classList.contains('hidden');

        document.querySelectorAll('#modal-approval-supervisor [id^="menu-combobox-"]').forEach(m => {
            if (m.id !== 'menu-combobox-' + fieldId) {
                m.classList.add('hidden');
                const otherId = m.id.replace('menu-combobox-', '');
                const otherArrow = document.getElementById('arrow-' + otherId);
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
                filterApprComboboxOptions(fieldId, '');
                setTimeout(() => searchInput.focus(), 60);
            }
        } else {
            menu.classList.add('hidden');
            if (arrow) arrow.classList.remove('rotate-180');
            if (wrapper) wrapper.classList.remove('z-50');
        }
    }

    function filterApprComboboxOptions(fieldId, query) {
        const q = query.trim().toLowerCase();
        const wrapper = document.getElementById('list-options-' + fieldId);
        if (!wrapper) return;

        const items = wrapper.querySelectorAll('.combobox-option');
        const emptyNotice = wrapper.querySelector('.empty-search-notice');
        let visibleCount = 0;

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

    function pilihApprCombobox(fieldId, value, displayLabel) {
        const inputHidden = document.getElementById(fieldId);
        const labelDisplay = document.getElementById('label-select-' + fieldId);
        const defaultName = apprComboboxLabels[fieldId] || fieldId;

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
                const icon = el.querySelector('.check-icon');
                if (icon) icon.classList[isMatch ? 'remove' : 'add']('hidden');
                el.classList[isMatch ? 'add' : 'remove']('bg-emerald-50', 'text-[#1ab394]', 'font-bold');
            });
        }

        toggleApprCombobox(fieldId, false);
    }

    function setApprComboboxValue(fieldId, value, customLabel = null) {
        const wrapper = document.getElementById('list-options-' + fieldId);
        let label = customLabel;

        if (!label && wrapper && value) {
            const matchedOption = wrapper.querySelector(`.combobox-option[data-value="${CSS.escape(String(value))}"]`);
            if (matchedOption) {
                label = matchedOption.querySelector('span')?.textContent.trim();
            }
        }

        pilihApprCombobox(fieldId, value, label || value);
    }

    function handleApprDeptChange(deptName, targetSubDeptVal = '') {
        const subListWrapper = document.getElementById('list-options-appr-attr-sub-departemen');
        if (!subListWrapper) return;
        subListWrapper.innerHTML = '<li class="p-3 text-center text-gray-400 italic text-xs"><i class="fa fa-spinner fa-spin"></i> Memuat departemen...</li>';

        if (!targetSubDeptVal) {
            pilihApprCombobox('appr-attr-sub-departemen', '', '-- Pilih Departemen --');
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
                    let hasMatched = false;
                    data.forEach(item => {
                        const val = item.nama_sub_departemen || item;
                        const isMatch = (targetSubDeptVal && _apprNormalizeKey(targetSubDeptVal) === _apprNormalizeKey(val));
                        if (isMatch) hasMatched = true;

                        const li = document.createElement('li');
                        li.className = `combobox-option px-2.5 py-1.5 rounded hover:bg-emerald-50 hover:text-[#1ab394] cursor-pointer flex justify-between items-center transition select-none ${isMatch ? 'bg-emerald-50 text-[#1ab394] font-bold' : ''}`;
                        li.setAttribute('data-value', val);
                        li.setAttribute('data-search', String(val).toLowerCase());
                        li.onclick = function() { pilihApprCombobox('appr-attr-sub-departemen', val, val); };
                        li.innerHTML = `<span>${_apprEscapeHtml(val)}</span><i class="fa fa-check text-emerald-600 text-xs ${isMatch ? '' : 'hidden'} check-icon"></i>`;
                        subListWrapper.appendChild(li);
                    });

                    const emptyLi = document.createElement('li');
                    emptyLi.className = 'empty-search-notice p-3 text-center text-gray-400 italic text-xs hidden';
                    emptyLi.textContent = 'Departemen tidak ditemukan';
                    subListWrapper.appendChild(emptyLi);

                    if (targetSubDeptVal) {
                        if (hasMatched) {
                            pilihApprCombobox('appr-attr-sub-departemen', targetSubDeptVal, targetSubDeptVal);
                        } else {
                            // Jika departemen lama belum ada di dropdown master, tampilkan di label combobox
                            pilihApprCombobox('appr-attr-sub-departemen', targetSubDeptVal, targetSubDeptVal);
                        }
                    }
                } else {
                    subListWrapper.innerHTML = '<li class="p-3 text-center text-gray-400 italic text-xs">Tidak ada data departemen untuk divisi ini</li>';
                    if (targetSubDeptVal) {
                        pilihApprCombobox('appr-attr-sub-departemen', targetSubDeptVal, targetSubDeptVal);
                    }
                }
            })
            .catch(() => {
                subListWrapper.innerHTML = '<li class="p-3 text-center text-red-400 italic text-xs">Gagal memuat departemen</li>';
            });
    }

    function generateHostnameAutoAppr() {
        var fieldset = document.getElementById('appr-asset-data-fieldset');
        if (fieldset && fieldset.disabled) return;

        // Kirim nama kategori lengkap agar Controller memetakan prefix standar (Laptop -> LAP, Printer -> PRT, dll.)
        var jenisVal = _apprCleanSpaces(document.getElementById('appr-hidden-jenis')?.value || '');
        fetch(`/api/generate-hostname?prefix=${encodeURIComponent(jenisVal)}`)
            .then(res => res.json())
            .then(data => {
                if (data.success && data.hostname) {
                    var hostInput = document.getElementById('appr-edit-hostname');
                    if (hostInput) hostInput.value = data.hostname;
                }
            })
            .catch(err => console.error('Hostname generation failed:', err));
    }

    function modalClearCheckpoints() {
        var container = document.getElementById('modal-selected-cp-list');
        var emptyMsg  = document.getElementById('modal-empty-cp-msg');
        if (container) {
            container.innerHTML = '';
        }
        if (emptyMsg) {
            emptyMsg.classList.add('hidden');
        }
    }

    function openModalApproval(taskId) {
        var modal = document.getElementById('modal-approval-supervisor');
        if (!modal) return;

        var form = document.getElementById('form-approval-supervisor');
        form.reset();
        resetAllApprManualFields();

        // Reset awal tampilan UI
        var elEmail = document.getElementById('appr-officer-email');
        var elNama = document.getElementById('appr-officer-nama');
        if (elNama) elNama.innerText = 'Memuat...';
        if (elEmail) elEmail.innerText = 'Memuat...';

        document.getElementById('appr-dynamic-specs-container').innerHTML =
            '<div class="col-span-full text-center py-3 text-gray-400 italic text-xs">Memuat spesifikasi...</div>';
        document.getElementById('appr-fotos-gallery').innerHTML = '';
        document.getElementById('appr-no-fotos').classList.add('hidden');
        document.getElementById('appr-tgl-diajukan').innerText = '—';
        var _elTglBeli = document.getElementById('appr-edit-tgl-beli'); if (_elTglBeli) _elTglBeli.value = '';
        document.getElementById('appr-rfid-code').innerText = '—';

        setApprComboboxValue('appr-edit-pt-pemilik', '');
        setApprComboboxValue('appr-attr-departemen', '');
        setApprComboboxValue('appr-attr-sub-departemen', '');
        setApprComboboxValue('appr-attr-lokasi', '');
        setApprComboboxValue('appr-attr-ruangan', '');
        setApprComboboxValue('appr-attr-brand', '');

        modalClearCheckpoints();

        modal.classList.remove('hidden');
        document.body.classList.add('overflow-hidden');

        // Fetch API Detail Penugasan & Aset
        fetch('/api/get-spesifikasi/' + taskId, {
            headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
        })
            .then(function (res) {
                if (!res.ok) throw new Error('HTTP ' + res.status);
                return res.json();
            })
            .then(function (data) {
                var currentStatus = (data.status || 'menunggu_approval').toLowerCase();
                var isAlreadyAssigned = (currentStatus === 'ditugaskan' || currentStatus === 'menunggu_verifikasi');

                // ── ADAPTASI MODE: APPROVAL VS EDIT PENUGASAN ──
                var fieldsetAsset = document.getElementById('appr-asset-data-fieldset');
                var decisionBox   = document.getElementById('appr-decision-box');
                var sec6Title     = document.getElementById('appr-sec6-title');
                var sec6Subtitle  = document.getElementById('appr-sec6-subtitle');
                var mainTitle     = document.getElementById('appr-modal-main-title');
                var subTitle      = document.getElementById('appr-modal-sub-title');
                var iconBox       = document.getElementById('appr-modal-icon-box');
                var iconEl        = document.getElementById('appr-modal-icon');
                var btnSubmitText = document.getElementById('appr-btn-submit-text');
                var catatanWrap   = document.getElementById('appr-catatan-wrapper');
                var autoHostBtn   = document.getElementById('btn-appr-autohost');
                var manualToggles = document.querySelectorAll('#modal-approval-supervisor .appr-manual-toggle');

                if (isAlreadyAssigned) {
                    _currentModalMode = 'edit_penugasan';
                    form.action = '/master-aset/' + taskId + '/edit-penugasan';

                    // Kunci seluruh data aset (disabled) karena penugasan sudah diterbitkan
                    if (fieldsetAsset) {
                        fieldsetAsset.disabled = true;
                        fieldsetAsset.classList.add('opacity-75', 'cursor-not-allowed');
                    }
                    if (autoHostBtn) autoHostBtn.disabled = true;
                    manualToggles.forEach(btn => { btn.disabled = true; btn.classList.add('opacity-50', 'pointer-events-none'); });

                    if (decisionBox) decisionBox.classList.add('hidden');
                    if (catatanWrap) catatanWrap.classList.add('hidden');

                    if (mainTitle) mainTitle.innerText = 'Edit Penugasan Tim & Checkpoint';
                    if (subTitle)  subTitle.innerText  = 'Sesuaikan teknisi pengerjaan dan checklist tugas unit yang sedang berjalan';
                    if (iconBox)   iconBox.className   = 'w-10 h-10 rounded-lg bg-blue-50 text-blue-600 border border-blue-200 flex items-center justify-center text-lg';
                    if (iconEl)    iconEl.className    = 'fa fa-user-plus';
                    if (sec6Title) sec6Title.innerText = 'Pengalihan & Perbaruan Tugas Tim';
                    if (sec6Subtitle) sec6Subtitle.innerText = 'Tentukan staff teknis pengganti & sesuaikan tugas';
                    if (btnSubmitText) btnSubmitText.innerHTML = '<i class="fa fa-save"></i> Perbarui Penugasan';

                    document.getElementById('appr-sec2-hint').innerText = 'Data terkunci (Sudah terbit penugasan)';
                } else {
                    _currentModalMode = 'approval';
                    form.action = '/master-aset/proses-approval/' + taskId;

                    if (fieldsetAsset) {
                        fieldsetAsset.disabled = false;
                        fieldsetAsset.classList.remove('opacity-75', 'cursor-not-allowed');
                    }
                    if (autoHostBtn) autoHostBtn.disabled = false;
                    manualToggles.forEach(btn => { btn.disabled = false; btn.classList.remove('opacity-50', 'pointer-events-none'); });

                    if (decisionBox) decisionBox.classList.remove('hidden');
                    if (catatanWrap) catatanWrap.classList.remove('hidden');

                    if (mainTitle) mainTitle.innerText = 'Evaluasi Data Input & Approval Supervisor';
                    if (subTitle)  subTitle.innerText  = 'Tinjau keabsahan identitas, alokasi penerima, spesifikasi teknis, serta tugaskan checklist tim';
                    if (iconBox)   iconBox.className   = 'w-10 h-10 rounded-lg bg-rose-50 text-[#ed5565] border border-rose-200 flex items-center justify-center text-lg';
                    if (iconEl)    iconEl.className    = 'fa fa-gavel';
                    if (sec6Title) sec6Title.innerText = '6. Keputusan Evaluasi & Penugasan Tim';
                    if (sec6Subtitle) sec6Subtitle.innerText = 'Tentukan kelanjutan alur data';
                    if (btnSubmitText) btnSubmitText.innerHTML = '<i class="fa fa-send"></i> Proses';

                    document.getElementById('appr-sec2-hint').innerText = 'Dapat dikoreksi langsung oleh Supervisor';

                    var accRadio = form.querySelector('input[name="keputusan"][value="acc"]');
                    if (accRadio) {
                        accRadio.checked = true;
                        handleDecisionModalChange('acc');
                    }
                }

                var rawEmail = data.officer_email || data.email || (data.sender ? data.sender.email : null);
                var displayEmail = (rawEmail && String(rawEmail).trim() !== '' && rawEmail !== '—') ? String(rawEmail).trim() : 'Email tidak terdaftar';
                var displayNama = data.officer_nama || (data.sender ? (data.sender.nama || data.sender.name) : 'Officer');

                document.querySelectorAll('#appr-officer-email').forEach(function (el) { el.innerText = displayEmail; });
                document.querySelectorAll('#appr-officer-nama').forEach(function (el) { el.innerText = displayNama; });
                document.getElementById('appr-tgl-diajukan').innerText = data.waktu_penugasan || '—';

                // Status Badge
                var statusBadgeEl = document.getElementById('appr-status-badge');
                if (statusBadgeEl) {
                    statusBadgeEl.innerText = currentStatus.toUpperCase().replace(/_/g, ' ');
                    if (currentStatus === 'ditugaskan') {
                        statusBadgeEl.className = 'bg-blue-100 text-blue-800 border border-blue-300 font-mono text-[10px] font-bold px-2 py-0.5 rounded uppercase';
                    } else {
                        statusBadgeEl.className = 'bg-amber-100 text-amber-800 border border-amber-300 font-mono text-[10px] font-bold px-2 py-0.5 rounded uppercase';
                    }
                }

                // Attribute Map
                var attrMap = Object.assign({}, data.attr_map || {});
                if (Array.isArray(data.attributes)) {
                    data.attributes.forEach(function (a) {
                        var key = String(a.attribute_name || '').trim();
                        if (key) attrMap[key] = a.attribute_value || '';
                    });
                }

                // ── 1. IDENTITAS ADMINISTRASI ASET & PPA ──
                if (data.aset) {
                    var aset = data.aset;
                    document.getElementById('appr-edit-no-aset').value =
                        (aset.no_aset && !aset.no_aset.startsWith('DRAFT-')) ? aset.no_aset : '';
                    document.getElementById('appr-edit-no-sap').value = aset.no_sap || '';
                    document.getElementById('appr-edit-hostname').value = aset.hostname || '';
                    document.getElementById('appr-edit-ppa').value = aset.nomor_ppa || aset.nomor_dokumen || attrMap['nomor_ppa'] || '';
                    document.getElementById('appr-edit-tgl-beli').value = aset.tanggal_pembelian || attrMap['tanggal_pembelian'] || '';
                    document.getElementById('appr-rfid-code').innerText = aset.rfid_code || 'Belum Dipetakan';

                    if (aset.pt_pemilik_id) {
                        setApprComboboxValue('appr-edit-pt-pemilik', String(aset.pt_pemilik_id));
                    }
                }
                document.getElementById('appr-attr-edoc').value = attrMap['no_edoc_referensi'] || attrMap['nomor_ppa'] || '';

                // ── 2. ALOKASI PEMEGANG & PENEMPATAN ──
                document.getElementById('appr-attr-nama-pengguna').value = attrMap['nama_pengguna'] || '';

                var deptVal = attrMap['departemen'] || '';
                if (deptVal) {
                    setApprComboboxValue('appr-attr-departemen', deptVal);
                    handleApprDeptChange(deptVal, attrMap['sub_departemen'] || '');
                }

                var lokVal = attrMap['lokasi_ruang'] || '';
                if (lokVal) {
                    setApprComboboxValue('appr-attr-lokasi', lokVal);
                }

                var ruangVal = attrMap['ruangan'] || '';
                if (ruangVal) {
                    setApprComboboxValue('appr-attr-ruangan', ruangVal);
                }

                // ── 3. SPESIFIKASI & KLASIFIKASI ──
                var jenisVal = attrMap['jenis'] || '';
                document.getElementById('appr-kategori-label').innerText = jenisVal || '—';
                document.getElementById('appr-display-jenis').value = jenisVal;
                document.getElementById('appr-hidden-jenis').value = jenisVal;
                
                var brandVal = attrMap['brand'] || '';
                setApprComboboxValue('appr-attr-brand', brandVal);

                document.getElementById('appr-attr-tipe').value = attrMap['tipe'] || '';

                renderSupervisorSpecs(jenisVal, attrMap, isAlreadyAssigned);
                document.getElementById('appr-kondisi-badge').innerHTML = kondisiBadgeHtml(data.kondisi);
                document.getElementById('appr-kondisi-catatan').innerText = data.keterangan || '—';
                renderDirectPhotos(data.photos);

                // ── 4. RENDER DATA PENUGASAN LAMA (TEKNISI, INSTRUKSI & CHECKPOINT) ──
                var assignedSelect = document.getElementById('appr-select-assigned-to');
                if (assignedSelect) {
                    var teknisiId = data.assigned_to 
                        || (data.assignment && data.assignment.assigned_to) 
                        || data.teknisi_id 
                        || (data.receiver ? data.receiver.id : null);

                    if (teknisiId) {
                        assignedSelect.value = String(teknisiId);
                    } else if (data.teknisi_nama && data.teknisi_nama !== '—') {
                        var targetNama = String(data.teknisi_nama).trim().toLowerCase();
                        Array.from(assignedSelect.options).forEach(function(opt) {
                            if (opt.text.toLowerCase().includes(targetNama)) {
                                opt.selected = true;
                            }
                        });
                    }
                }

                var deskripsiInput = document.getElementById('appr-input-deskripsi');
                if (deskripsiInput && data.deskripsi) {
                    deskripsiInput.value = data.deskripsi;
                }

                modalClearCheckpoints();
                if (Array.isArray(data.checkpoints) && data.checkpoints.length > 0) {
                    data.checkpoints.forEach(function (cp) {
                        var poinText = (typeof cp === 'object' && cp !== null) ? cp.nama_poin : cp;
                        if (poinText) {
                            modalAppendCheckpointItem(poinText);
                        }
                    });
                } else {
                    modalAppendCheckpointItem('Verifikasi Kondisi Fisik & Port');
                    modalAppendCheckpointItem('Pemasangan Stiker QR Code Fisik');
                }
            })
            .catch(function (err) {
                console.error('Fetch Error Approval:', err);
                var elEmail = document.getElementById('appr-officer-email');
                if (elEmail) elEmail.innerText = 'Gagal memuat data aset';
            });
    }

    function closeModalApproval() {
        var modal = document.getElementById('modal-approval-supervisor');
        if (!modal) return;
        document.querySelectorAll('#modal-approval-supervisor [id^="menu-combobox-"]').forEach(m => m.classList.add('hidden'));
        document.querySelectorAll('#modal-approval-supervisor .custom-combobox-wrapper').forEach(w => w.classList.remove('z-50'));
        modal.classList.add('hidden');
        document.body.classList.remove('overflow-hidden');
    }

    function renderSupervisorSpecs(kategoriKode, attrMap, isLocked = false) {
        var container = document.getElementById('appr-dynamic-specs-container');
        if (!container) return;

        if (!kategoriKode) {
            container.innerHTML =
                '<div class="col-span-full text-center py-3 text-gray-400 italic text-xs bg-gray-50 border border-dashed border-gray-200 rounded">Kategori perangkat tidak terdeteksi.</div>';
            return;
        }

        var fields = supervisorMasterSpecs[kategoriKode];
        if (!fields) {
            var matchedKey = Object.keys(supervisorMasterSpecs).find(function (k) {
                return k.trim().toLowerCase() === kategoriKode.trim().toLowerCase();
            });
            if (matchedKey) fields = supervisorMasterSpecs[matchedKey];
        }

        if (!fields || fields.length === 0) {
            container.innerHTML =
                '<div class="col-span-full text-center py-3 text-gray-400 italic text-xs bg-gray-50 border border-dashed border-gray-200 rounded">Tidak ada atribut spesifikasi khusus untuk kategori ini.</div>';
            return;
        }

        var normMap = {};
        Object.entries(attrMap).forEach(function (entry) {
            normMap[entry[0].trim().toLowerCase()] = entry[1];
        });

        var html = '';
        fields.forEach(function (f) {
            var keyRaw = String(f.field_key || '').trim();
            var keyNorm = keyRaw.toLowerCase();

            var val = (attrMap[keyRaw] !== undefined && attrMap[keyRaw] !== null)
                ? attrMap[keyRaw]
                : (normMap[keyNorm] !== undefined ? normMap[keyNorm] : '');
            val = String(val).trim();

            var fieldDomId = 'appr_dyn_spec_' + keyRaw;
            var hasOptions = (f.input_type === 'select' && Array.isArray(f.options) && f.options.length > 0);

            html += '<div>' +
                '<div class="flex justify-between items-center mb-1">' +
                '<label class="block text-[11px] font-bold text-gray-600 uppercase">' +
                _apprEscapeHtml(f.label) +
                '</label>';

            if (hasOptions) {
                html += '<button type="button" onclick="toggleApprInputManualField(\'' + fieldDomId + '\')"' +
                    (isLocked ? ' disabled' : '') +
                    ' class="appr-manual-toggle text-[9px] text-[#1ab394] font-bold hover:underline cursor-pointer border-0 bg-transparent p-0 ' + (isLocked ? 'opacity-50 pointer-events-none' : '') + '">' +
                    '<span id="txt-toggle-' + fieldDomId + '">+ Ketik Baru</span>' +
                    '</button>';
            }

            html += '</div>';

            if (hasOptions) {
                html += '<div class="relative custom-combobox-wrapper" id="combobox-wrapper-' + fieldDomId + '">' +
                    '<input type="text" id="input-manual-' + fieldDomId + '"' +
                    ' placeholder="Ketik ' + _apprEscapeHtml(f.label) + ' baru..." oninput="syncApprManualToHidden(\'' + fieldDomId + '\', this.value)"' +
                    ' class="hidden w-full border border-gray-300 rounded px-2.5 py-1.5 text-xs focus:outline-none focus:border-[#1ab394] font-medium">' +
                    '<div id="select-box-' + fieldDomId + '">' +
                    '<input type="hidden" name="attributes[' + _apprEscapeHtml(keyRaw) + ']" id="' + fieldDomId + '" value="' + _apprEscapeHtml(val) + '">' +
                    '<button type="button" id="btn-select-' + fieldDomId + '" onclick="toggleApprCombobox(\'' + fieldDomId + '\')"' +
                    ' class="w-full bg-white border border-gray-300 rounded px-2.5 py-1.5 text-xs text-left flex justify-between items-center focus:outline-none focus:border-[#1ab394] transition-colors cursor-pointer">' +
                    '<span id="label-select-' + fieldDomId + '" class="font-medium text-gray-700 truncate">' +
                    (_apprEscapeHtml(val) || ('-- Pilih ' + _apprEscapeHtml(f.label) + ' --')) +
                    '</span>' +
                    '<i class="fa fa-chevron-down text-gray-400 text-[10px] ml-2 transition-transform duration-200" id="arrow-' + fieldDomId + '"></i>' +
                    '</button>' +
                    '<div id="menu-combobox-' + fieldDomId + '" class="hidden absolute z-50 left-0 right-0 mt-1 bg-white border border-gray-200 rounded shadow-xl overflow-hidden animate-fadeIn">' +
                    '<div class="p-2 border-b border-gray-100 bg-gray-50 flex items-center gap-1.5">' +
                    '<i class="fa fa-search text-gray-400 text-xs ml-1.5"></i>' +
                    '<input type="text" id="search-input-' + fieldDomId + '" oninput="filterApprComboboxOptions(\'' + fieldDomId + '\', this.value)"' +
                    ' placeholder="Cari ' + _apprEscapeHtml(f.label) + '..." autocomplete="off"' +
                    ' class="w-full bg-transparent border-0 px-2 py-1 text-xs text-gray-700 focus:outline-none font-medium">' +
                    '</div>' +
                    '<ul id="list-options-' + fieldDomId + '" class="max-h-48 overflow-y-auto m-0 p-1 list-none space-y-0.5 text-xs text-gray-700">';

                f.options.forEach(function (opt) {
                    var optStr = String(opt || '').trim();
                    var matched = val.toLowerCase() === optStr.toLowerCase();
                    html += '<li onclick="pilihApprCombobox(\'' + fieldDomId + '\', \'' + _apprEscapeHtml(optStr) + '\', \'' + _apprEscapeHtml(optStr) + '\')"' +
                        ' class="combobox-option px-2.5 py-1.5 rounded hover:bg-emerald-50 hover:text-[#1ab394] cursor-pointer flex justify-between items-center transition select-none ' + (matched ? 'bg-emerald-50 text-[#1ab394] font-bold' : '') + '"' +
                        ' data-value="' + _apprEscapeHtml(optStr) + '"' +
                        ' data-search="' + _apprEscapeHtml(optStr.toLowerCase()) + '">' +
                        '<span>' + _apprEscapeHtml(optStr) + '</span>' +
                        '<i class="fa fa-check text-emerald-600 text-xs ' + (matched ? '' : 'hidden') + ' check-icon"></i>' +
                        '</li>';
                });

                html += '<li class="empty-search-notice p-3 text-center text-gray-400 italic text-xs hidden">Pilihan tidak ditemukan</li>' +
                    '</ul></div></div></div>';
            } else {
                html += '<input type="text"' +
                    ' name="attributes[' + _apprEscapeHtml(keyRaw) + ']"' +
                    ' value="' + _apprEscapeHtml(val) + '"' +
                    ' class="w-full border border-gray-300 rounded px-2.5 py-1.5 text-xs focus:outline-none focus:border-[#1ab394]">';
            }

            html += '</div>';
        });

        container.innerHTML = html;
    }

    function renderDirectPhotos(photos) {
        var gallery = document.getElementById('appr-fotos-gallery');
        var noFoto = document.getElementById('appr-no-fotos');
        var countBadge = document.getElementById('appr-foto-count');

        gallery.innerHTML = '';

        if (Array.isArray(photos) && photos.length > 0) {
            countBadge.innerText = 'Total: ' + photos.length + ' Foto';
            noFoto.classList.add('hidden');

            var photosHtml = '';
            photos.forEach(function (url) {
                photosHtml +=
                    '<div class="border border-gray-200 rounded-lg overflow-hidden group relative bg-gray-50 shadow-xs aspect-square flex items-center justify-center">' +
                    '<img src="' + _apprEscapeHtml(url) + '" class="w-full h-full object-cover select-none" alt="Foto Aset">' +
                    '<a href="' + _apprEscapeHtml(url) + '" target="_blank"' +
                    ' class="absolute inset-0 bg-black/40 opacity-0 group-hover:opacity-100 transition flex items-center justify-center text-white text-[11px] font-bold gap-1 no-underline">' +
                    '<i class="fa fa-search-plus"></i> Perbesar' +
                    '</a>' +
                    '</div>';
            });
            gallery.innerHTML = photosHtml;
        } else {
            countBadge.innerText = '0 Foto';
            noFoto.classList.remove('hidden');
        }
    }

    function kondisiBadgeHtml(k) {
        if (!k) return '—';
        var lower = String(k).toLowerCase();
        if (lower === 'aman') {
            return '<span class="px-2 py-0.5 rounded text-[10px] font-bold uppercase bg-emerald-100 text-emerald-800 border border-emerald-200">Aman</span>';
        }
        return '<span class="px-2 py-0.5 rounded text-[10px] font-bold uppercase bg-amber-100 text-amber-800 border border-amber-200">' + _apprEscapeHtml(k) + '</span>';
    }

    function handleDecisionModalChange(val) {
        var panelTim = document.getElementById('modal-panel-penugasan-tim');
        var assignedTo = document.getElementById('appr-select-assigned-to');
        var deskripsi = document.getElementById('appr-input-deskripsi');
        var catatan = document.getElementById('appr-catatan-keputusan');
        var star = document.getElementById('modal-star-catatan');

        if (val === 'revisi') {
            panelTim.classList.add('hidden');
            if (assignedTo) assignedTo.required = false;
            if (deskripsi) deskripsi.required = false;
            if (catatan) {
                catatan.required = true;
                catatan.placeholder = 'WAJIB: Tuliskan alasan spesifik mengapa data ditolak dan apa yang perlu diperbaiki...';
            }
            if (star) star.classList.remove('hidden');
        } else {
            panelTim.classList.remove('hidden');
            if (assignedTo) assignedTo.required = true;
            if (deskripsi) deskripsi.required = true;
            if (catatan) {
                catatan.required = false;
                catatan.placeholder = 'Catatan operasional tambahan (opsional saat ACC)...';
            }
            if (star) star.classList.add('hidden');
        }
    }

    function modalAddSelectedCheckpoint() {
        var select = document.getElementById('modal-select-cp-source');
        if (!select || !select.value) return;
        modalAppendCheckpointItem(select.value);
        select.value = '';
    }

    function modalAddCustomCheckpoint() {
        var input = document.getElementById('modal-input-custom-cp');
        if (!input || !input.value.trim()) return;
        modalAppendCheckpointItem(input.value.trim());
        input.value = '';
    }

    function modalAppendCheckpointItem(value) {
        var container = document.getElementById('modal-selected-cp-list');
        var emptyMsg = document.getElementById('modal-empty-cp-msg');

        var existing = container.querySelector('[data-value="' + CSS.escape(value) + '"]');
        if (existing) {
            alert('Checkpoint ini sudah ada di daftar!');
            return;
        }

        var tag = document.createElement('div');
        tag.className = 'inline-flex items-center gap-1.5 px-2.5 py-1 rounded bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs font-medium cp-modal-tag';
        tag.setAttribute('data-value', value);
        tag.innerHTML =
            '<span>' + _apprEscapeHtml(value) + '</span>' +
            '<input type="hidden" name="checkpoints[]" value="' + _apprEscapeHtml(value) + '">' +
            '<button type="button" onclick="modalRemoveCheckpoint(this)"' +
            ' class="text-emerald-500 hover:text-emerald-800 border-0 bg-transparent cursor-pointer p-0 leading-none text-sm">&times;</button>';
        container.appendChild(tag);
        if (emptyMsg) emptyMsg.classList.add('hidden');
    }

    function modalRemoveCheckpoint(btn) {
        var tag = btn.closest('.cp-modal-tag');
        if (tag) tag.remove();

        var container = document.getElementById('modal-selected-cp-list');
        var emptyMsg = document.getElementById('modal-empty-cp-msg');
        if (container && emptyMsg) {
            var remainingTags = container.querySelectorAll('.cp-modal-tag');
            if (remainingTags.length === 0) emptyMsg.classList.remove('hidden');
        }
    }

    function triggerKonfirmasiApproval() {
        var form = document.getElementById('form-approval-supervisor');

        // Rapikan spasi berlebih sebelum validasi
        ['appr-edit-no-aset', 'appr-edit-no-sap', 'appr-edit-ppa', 'appr-edit-hostname', 'appr-attr-edoc', 'appr-attr-nama-pengguna', 'appr-attr-tipe'].forEach(function (id) {
            var el = document.getElementById(id);
            if (el && !el.disabled && el.value) {
                el.value = _apprCleanSpaces(el.value);
            }
        });

        if (!form.checkValidity()) {
            form.reportValidity();
            return;
        }

        var titleEl = document.getElementById('appr-warning-title');
        var descEl = document.getElementById('appr-warning-desc');
        var headerEl = document.getElementById('appr-warning-header');
        var iconEl = document.getElementById('appr-warning-icon');

        // Jika dalam mode EDIT PENUGASAN TIM (Unit sudah berstatus ditugaskan)
        if (_currentModalMode === 'edit_penugasan') {
            var tags = document.querySelectorAll('#modal-selected-cp-list .cp-modal-tag');
            if (tags.length === 0) {
                alert('Minimal tentukan 1 checkpoint pengerjaan teknis!');
                return;
            }
            headerEl.className = 'bg-blue-600 px-4 py-3 text-white flex items-center gap-2 font-bold text-xs uppercase';
            iconEl.className = 'w-12 h-12 rounded-full bg-blue-50 text-blue-600 border border-blue-200 flex items-center justify-center mx-auto mb-3 text-xl';
            iconEl.innerHTML = '<i class="fa fa-save"></i>';
            titleEl.innerText = 'Perbarui Penugasan Tim?';
            descEl.innerText = 'Instruksi tugas dan checkpoint akan diperbarui, serta notifikasi WA update penugasan akan dikirimkan ke teknisi terpilih.';
            document.getElementById('modal-warning-approval').classList.remove('hidden');
            return;
        }

        // Mode APPROVAL normal (Unit berstatus menunggu_approval)
        var keputusanEl = form.querySelector('input[name="keputusan"]:checked');
        var keputusan = keputusanEl ? keputusanEl.value : 'acc';

        if (keputusan === 'acc') {
            var tags = document.querySelectorAll('#modal-selected-cp-list .cp-modal-tag');
            if (tags.length === 0) {
                alert('Minimal tentukan 1 checkpoint pengerjaan teknis sebelum ACC!');
                return;
            }
            headerEl.className = 'bg-[#1ab394] px-4 py-3 text-white flex items-center gap-2 font-bold text-xs uppercase';
            iconEl.className = 'w-12 h-12 rounded-full bg-emerald-50 text-emerald-600 border border-emerald-200 flex items-center justify-center mx-auto mb-3 text-xl';
            iconEl.innerHTML = '<i class="fa fa-check"></i>';
            titleEl.innerText = 'Setujui & Tugaskan ke Tim?';
            descEl.innerText = 'Data aset & alokasi penerima akan disetujui (ACC) dan didelegasikan ke teknisi. Notifikasi WA otomatis akan terkirim.';
        } else {
            headerEl.className = 'bg-[#ed5565] px-4 py-3 text-white flex items-center gap-2 font-bold text-xs uppercase';
            iconEl.className = 'w-12 h-12 rounded-full bg-rose-50 text-rose-600 border border-rose-200 flex items-center justify-center mx-auto mb-3 text-xl';
            iconEl.innerHTML = '<i class="fa fa-undo"></i>';
            titleEl.innerText = 'Kembalikan ke Officer (Revisi)?';
            descEl.innerText = 'Data akan dikembalikan ke status "Direvisi" dan catatan penolakan akan dikirimkan ke Officer.';
        }

        document.getElementById('modal-warning-approval').classList.remove('hidden');
    }

    function closeModalWarningApproval() {
        document.getElementById('modal-warning-approval').classList.add('hidden');
    }

    function executeApprovalSubmit() {
        closeModalWarningApproval();
        var confirmBtn = document.querySelector('#modal-warning-approval button[onclick="executeApprovalSubmit()"]');
        if (confirmBtn) {
            confirmBtn.disabled = true;
            confirmBtn.innerHTML = '<i class="fa fa-spinner fa-spin"></i> Memproses...';
        }
        document.getElementById('form-approval-supervisor').submit();
    }

    document.addEventListener('click', function (e) {
        if (!e.target.closest('.custom-combobox-wrapper')) {
            document.querySelectorAll('#modal-approval-supervisor [id^="menu-combobox-"]').forEach(m => m.classList.add('hidden'));
            document.querySelectorAll('#modal-approval-supervisor [id^="arrow-"]').forEach(a => a.classList.remove('rotate-180'));
            document.querySelectorAll('#modal-approval-supervisor .custom-combobox-wrapper').forEach(w => w.classList.remove('z-50'));
        }
        if (e.target.id === 'modal-approval-supervisor') closeModalApproval();
        if (e.target.id === 'modal-warning-approval') closeModalWarningApproval();
    });
</script>