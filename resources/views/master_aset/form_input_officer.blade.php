@php
    // Fallback otomatis jika variabel belum dikirim dari Controller
    if (!isset($saranBrand) || empty($saranBrand)) {
        $saranBrand = \App\Models\MasterBrand::where('is_active', true)->orderBy('nama_brand')->pluck('nama_brand')->toArray();
    }
    if (!isset($kategoriList) || empty($kategoriList)) {
        $kategoriList = \App\Models\MasterAssetCategory::where('is_active', true)->orderBy('kode')->get();
    }
    if (!isset($ptPemilikList) || empty($ptPemilikList)) {
        $ptPemilikList = \App\Models\MasterPtPemilik::where('is_active', true)->orderBy('nama_pt')->get();
    }
@endphp

<!-- Modal Backdrop & Dialog -->
<div id="modal-input-aset" class="fixed inset-0 z-50 hidden overflow-y-auto bg-black/60 backdrop-blur-xs flex items-center justify-center p-3 sm:p-4 animate-fadeIn">
    <div class="bg-[#f3f3f4] w-full max-w-5xl rounded-lg shadow-2xl overflow-hidden flex flex-col max-h-[92vh] transition-all border border-gray-200" onclick="event.stopPropagation()">
        
        <!-- Header Modal -->
        <div class="bg-white border-b border-[#e7eaec] px-6 py-4 flex justify-between items-center shrink-0">
            <div class="flex items-center gap-3">
                <div class="w-9 h-9 rounded bg-[#f0fdf4] text-[#1ab394] border border-[#1ab394]/30 flex items-center justify-center">
                    <i class="fa fa-pencil-square-o text-lg"></i>
                </div>
                <div>
                    <h3 class="text-sm sm:text-base font-bold text-gray-800 m-0" id="modal-title-text">
                        {{ (isset($assignment) && $assignment) ? 'Perbarui Data Aset & Alokasi Penerima' : 'Input Formulir Aset Baru & Alokasi Penerima' }}
                    </h3>
                    <p class="text-[11px] text-gray-500 m-0">Lengkapi data identitas administrasi, alokasi penerima, spesifikasi teknis, dan dokumentasi fisik</p>
                </div>
            </div>
            <button type="button" onclick="closeModalInputAset()" class="text-gray-400 hover:text-gray-700 bg-transparent border-0 cursor-pointer text-2xl font-light leading-none p-1 outline-none">
                &times;
            </button>
        </div>

        <!-- Body Modal (Scrollable) -->
        <div class="p-4 sm:p-6 overflow-y-auto flex-1 space-y-4">
            
            <!-- Banner Warning Jika Menunggu Approval -->
            @if(isset($assignment) && $assignment && $assignment->status === 'menunggu_approval')
                <div class="p-3.5 bg-amber-50 border border-amber-300 rounded text-xs text-amber-900 flex items-start gap-2.5 shadow-xs">
                    <i class="fa fa-exclamation-triangle text-amber-600 text-base mt-0.5 shrink-0"></i>
                    <div>
                        <strong class="block font-bold">PERINGATAN EDIT ASET DALAM PROSES APPROVAL:</strong>
                        Aset ini sedang menunggu approval Supervisor. Perubahan yang Anda simpan akan langsung memperbarui data yang sedang dievaluasi.
                    </div>
                </div>
            @endif

            @if(session('toast_error'))
                <div class="p-3 bg-[#ed5565] text-white rounded shadow-sm text-xs font-bold flex items-center justify-between">
                    <div class="flex items-center gap-2">
                        <i class="fa fa-times-circle text-base"></i>
                        <span>{{ session('toast_error') }}</span>
                    </div>
                    <button type="button" onclick="this.parentElement.remove()" class="bg-transparent border-0 text-white font-bold cursor-pointer text-base">&times;</button>
                </div>
            @endif

            @if($errors->any())
                <div class="p-3.5 bg-red-50 border border-red-200 text-red-700 rounded text-xs shadow-sm">
                    <div class="font-bold flex items-center gap-1.5 mb-1 text-red-800">
                        <i class="fa fa-exclamation-triangle"></i> Periksa kembali isian wajib berikut:
                    </div>
                    <ul class="list-disc pl-5 space-y-0.5 m-0 font-medium">
                        @foreach($errors->all() as $err)
                            <li>{{ $err }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form id="form-asset-input" action="{{ route('master_aset.storeInput') }}" method="POST" enctype="multipart/form-data" class="space-y-4 m-0" novalidate>
                @csrf
                <input type="hidden" name="assignment_id" id="assignment_id_input" value="{{ $assignment->id ?? '' }}">

                <!-- Section 1: Identitas Administrasi & Dokumen -->
                <div class="bg-white border border-[#e7eaec] rounded shadow-xs relative">
                    <div class="bg-[#fafafb] px-4 py-2.5 border-b border-[#e7eaec] flex items-center justify-between rounded-t">
                        <span class="text-xs font-bold text-gray-700 uppercase tracking-wide flex items-center gap-1.5">
                            <i class="fa fa-id-card-o text-[#1ab394]"></i> 1. Identitas Dokumen &amp; Administrasi Aset
                        </span>
                        <span class="text-[10px] text-gray-400">Langkah 1 dari 4</span>
                    </div>
                    <div class="p-4 grid grid-cols-1 md:grid-cols-3 gap-3.5">
                        
                        <!-- Nomor Accounting -->
                        <div>
                            <label class="block text-xs font-bold text-gray-700 uppercase mb-1">
                                Nomor Accounting (No. Aset) <span class="text-red-500">*</span>
                            </label>
                            <input type="text" name="no_aset" id="no_aset" required
                                value="{{ old('no_aset', (isset($oldAttributes['no_aset']) && !str_starts_with($oldAttributes['no_aset'], 'DRAFT-')) ? $oldAttributes['no_aset'] : '') }}"
                                placeholder="Contoh: 100029381"
                                class="w-full border border-gray-300 rounded px-3 py-2 text-xs focus:outline-none focus:border-[#1ab394] font-mono font-bold text-gray-800 transition-colors">
                        </div>

                        <!-- Nomor SAP -->
                        <div>
                            <label class="block text-xs font-bold text-gray-700 uppercase mb-1">
                                Nomor SAP <span class="text-red-500">*</span>
                            </label>
                            <input type="text" name="no_sap" id="no_sap" required
                                value="{{ old('no_sap', $oldAttributes['no_sap'] ?? '') }}"
                                placeholder="Contoh: 110029381"
                                class="w-full border border-gray-300 rounded px-3 py-2 text-xs focus:outline-none focus:border-[#1ab394] font-mono font-bold text-gray-800 transition-colors">
                        </div>

                        <!-- Dropdown QR Pool -->
                        <div class="relative custom-combobox-wrapper" id="combobox-wrapper-kode_qr">
                            <label class="block text-xs font-bold text-gray-700 uppercase mb-1">
                                Nomor IT / Kode QR Pool <span class="text-red-500">*</span>
                            </label>
                            @php
                                $selectedQr = (string) old('kode_qr', $oldAttributes['rfid_code'] ?? '');
                            @endphp
                            
                            <input type="hidden" name="kode_qr" id="kode_qr" required value="{{ $selectedQr }}">

                            <button type="button" id="btn-select-kode_qr" onclick="toggleCombobox('kode_qr')"
                                    class="w-full bg-white border border-gray-300 rounded px-3 py-2 text-xs text-left flex justify-between items-center focus:outline-none focus:border-[#1ab394] transition-colors cursor-pointer">
                                <span id="label-select-kode_qr" class="font-mono font-bold text-gray-800 truncate">
                                    {{ $selectedQr ?: '-- Pilih Kode QR Tersedia --' }}
                                </span>
                                <i class="fa fa-chevron-down text-gray-400 text-[10px] ml-2 transition-transform duration-200" id="arrow-kode_qr"></i>
                            </button>

                            <div id="menu-combobox-kode_qr" class="hidden absolute z-50 left-0 right-0 mt-1 bg-white border border-gray-200 rounded shadow-xl overflow-hidden animate-fadeIn">
                                <div class="p-2 border-b border-gray-100 bg-gray-50 flex items-center gap-1.5">
                                    <i class="fa fa-search text-gray-400 text-xs ml-1.5"></i>
                                    <input type="text" id="search-input-kode_qr" oninput="filterComboboxOptions('kode_qr', this.value)"
                                           placeholder="Cari Kode QR / Tanggal / Catatan..." autocomplete="off"
                                           class="w-full bg-transparent border-0 px-2 py-1 text-xs text-gray-700 focus:outline-none font-medium">
                                </div>
                                <ul id="list-options-kode_qr" class="max-h-48 overflow-y-auto m-0 p-1 list-none space-y-0.5 text-xs text-gray-700 font-mono">
                                    @forelse($qrPoolList ?? [] as $qr)
                                        @php
                                            $kode    = is_object($qr) ? $qr->kode_qr : (is_array($qr) ? $qr['kode_qr'] : (string)$qr);
                                            $tgl     = is_object($qr) && !empty($qr->created_at) ? \Carbon\Carbon::parse($qr->created_at)->format('d/m/Y') : null;
                                            $catatan = is_object($qr) ? ($qr->catatan ?? null) : (is_array($qr) ? ($qr['catatan'] ?? null) : null);
                                            $fullLabel = $kode . ($tgl ? ' — (' . $tgl . ')' : '') . ($catatan ? ' [' . $catatan . ']' : '');
                                            $isSelected = ($selectedQr === (string)$kode);
                                        @endphp
                                        <li onclick="pilihCombobox('kode_qr', '{{ addslashes($kode) }}', '{{ addslashes($fullLabel) }}')"
                                            class="combobox-option px-2.5 py-1.5 rounded hover:bg-emerald-50 hover:text-[#1ab394] cursor-pointer flex justify-between items-center transition select-none {{ $isSelected ? 'bg-emerald-50 text-[#1ab394] font-bold' : '' }}"
                                            data-value="{{ $kode }}"
                                            data-search="{{ strtolower($fullLabel) }}">
                                            <span class="truncate">{{ $fullLabel }}</span>
                                            <i class="fa fa-check text-emerald-600 text-xs {{ $isSelected ? '' : 'hidden' }} check-icon"></i>
                                        </li>
                                    @empty
                                        <li class="p-3 text-center text-gray-400 italic text-xs">⚠️ Tidak ada stiker QR kosong di pool!</li>
                                    @endforelse
                                    <li class="empty-search-notice p-3 text-center text-gray-400 italic text-xs hidden">Kode QR tidak ditemukan</li>
                                </ul>
                            </div>

                            <div id="qr-detail-box" class="{{ $selectedQr ? '' : 'hidden' }} mt-2 p-2.5 bg-slate-50 border border-slate-200 rounded text-xs space-y-1">
                                <div class="flex items-center justify-between">
                                    <div class="flex items-center gap-2">
                                        <i class="fa fa-qrcode text-base text-[#1ab394]"></i>
                                        <div>
                                            <div class="font-mono font-bold text-gray-800 text-[11px]" id="detail-qr-text">{{ $selectedQr ?: '—' }}</div>
                                            <div class="text-[9px] text-gray-400">Status: <span class="text-emerald-600 font-semibold uppercase">Pool Terpilih</span></div>
                                        </div>
                                    </div>
                                    <span class="inline-flex items-center px-1.5 py-0.5 rounded text-[9px] font-medium bg-emerald-100 text-emerald-800">
                                        Valid
                                    </span>
                                </div>
                            </div>
                        </div>

                        <!-- PT Pemilik -->
                        <div class="relative custom-combobox-wrapper" id="combobox-wrapper-pt_pemilik_id">
                            <label class="block text-xs font-bold text-gray-700 uppercase mb-1">
                                Perusahaan Pemilik (PT) <span class="text-red-500">*</span>
                            </label>
                            @php
                                $selectedPt = (string) old('pt_pemilik_id', $oldAttributes['pt_pemilik_id'] ?? '');
                                $selectedPtName = '';
                                foreach($ptPemilikList ?? [] as $pt) {
                                    $pId   = is_object($pt) ? $pt->id : $pt['id'];
                                    $pNama = is_object($pt) ? $pt->nama_pt : $pt['nama_pt'];
                                    if ($selectedPt === (string)$pId) { $selectedPtName = $pNama; break; }
                                }
                            @endphp
                            
                            <input type="hidden" name="pt_pemilik_id" id="pt_pemilik_id" required value="{{ $selectedPt }}">

                            <button type="button" id="btn-select-pt_pemilik_id" onclick="toggleCombobox('pt_pemilik_id')"
                                    class="w-full bg-white border border-gray-300 rounded px-3 py-2 text-xs text-left flex justify-between items-center focus:outline-none focus:border-[#1ab394] transition-colors cursor-pointer">
                                <span id="label-select-pt_pemilik_id" class="font-medium text-gray-700 truncate">
                                    {{ $selectedPtName ?: '-- Pilih PT Pemilik --' }}
                                </span>
                                <i class="fa fa-chevron-down text-gray-400 text-[10px] ml-2 transition-transform duration-200" id="arrow-pt_pemilik_id"></i>
                            </button>

                            <div id="menu-combobox-pt_pemilik_id" class="hidden absolute z-50 left-0 right-0 mt-1 bg-white border border-gray-200 rounded shadow-xl overflow-hidden animate-fadeIn">
                                <div class="p-2 border-b border-gray-100 bg-gray-50 flex items-center gap-1.5">
                                    <i class="fa fa-search text-gray-400 text-xs ml-1.5"></i>
                                    <input type="text" id="search-input-pt_pemilik_id" oninput="filterComboboxOptions('pt_pemilik_id', this.value)"
                                           placeholder="Cari PT Pemilik..." autocomplete="off"
                                           class="w-full bg-transparent border-0 px-2 py-1 text-xs text-gray-700 focus:outline-none font-medium">
                                </div>
                                <ul id="list-options-pt_pemilik_id" class="max-h-48 overflow-y-auto m-0 p-1 list-none space-y-0.5 text-xs text-gray-700">
                                    @foreach($ptPemilikList ?? [] as $pt)
                                        @php
                                            $ptId   = is_object($pt) ? $pt->id : $pt['id'];
                                            $ptNama = is_object($pt) ? $pt->nama_pt : $pt['nama_pt'];
                                            $isSelected = ($selectedPt === (string)$ptId);
                                        @endphp
                                        <li onclick="pilihCombobox('pt_pemilik_id', '{{ $ptId }}', '{{ addslashes($ptNama) }}')"
                                            class="combobox-option px-2.5 py-1.5 rounded hover:bg-emerald-50 hover:text-[#1ab394] cursor-pointer flex justify-between items-center transition select-none {{ $isSelected ? 'bg-emerald-50 text-[#1ab394] font-bold' : '' }}"
                                            data-value="{{ $ptId }}"
                                            data-search="{{ strtolower($ptNama) }}">
                                            <span>{{ $ptNama }}</span>
                                            <i class="fa fa-check text-emerald-600 text-xs {{ $isSelected ? '' : 'hidden' }} check-icon"></i>
                                        </li>
                                    @endforeach
                                    <li class="empty-search-notice p-3 text-center text-gray-400 italic text-xs hidden">PT tidak ditemukan</li>
                                </ul>
                            </div>
                        </div>

                        <!-- Hostname Perangkat -->
                        <div>
                            <div class="flex justify-between items-center mb-1">
                                <label class="block text-xs font-bold text-gray-600 uppercase">
                                    Hostname Perangkat
                                </label>
                                <span class="text-[10px] text-gray-400 italic">Opsional</span>
                            </div>
                            <div class="flex gap-1.5">
                                <input type="text" name="hostname" id="hostname"
                                    value="{{ old('hostname', $oldAttributes['hostname'] ?? '') }}"
                                    placeholder="Contoh: WIM-NB-023 (Boleh kosong)"
                                    class="w-full border border-gray-300 rounded px-3 py-2 text-xs focus:outline-none focus:border-[#1ab394] font-mono transition-colors uppercase">
                                <button type="button" onclick="generateHostnameAuto()" class="bg-gray-100 hover:bg-gray-200 border border-gray-300 text-gray-700 px-3 py-2 rounded text-xs font-semibold cursor-pointer whitespace-nowrap" title="Generate Otomatis">
                                    <i class="fa fa-magic"></i> Auto
                                </button>
                            </div>
                        </div>

                        <!-- Nomor Dokumen PPA -->
                        <div>
                            <div class="flex justify-between items-center mb-1">
                                <label class="block text-xs font-bold text-gray-700 uppercase">
                                    Nomor Dokumen PPA
                                </label>
                                <span class="text-[10px] text-gray-400 italic">Opsional</span>
                            </div>
                            <input type="text" name="nomor_ppa" id="nomor_ppa"
                                value="{{ old('nomor_ppa', $oldAttributes['nomor_ppa'] ?? ($oldAttributes['nomor_dokumen'] ?? '')) }}"
                                placeholder="Nomor referensi PPA pengadaan..."
                                class="w-full border border-gray-300 rounded px-3 py-2 text-xs font-mono focus:outline-none focus:border-[#1ab394] transition-colors">
                        </div>

                        <!-- Tanggal Pembelian Aset -->
                        <div>
                            <div class="flex justify-between items-center mb-1">
                                <label class="block text-xs font-bold text-gray-700 uppercase" for="tanggal_pembelian">
                                    Tanggal Pembelian <span class="text-red-500">*</span>
                                </label>
                            </div>
                            <input type="date" name="tanggal_pembelian" id="tanggal_pembelian"
                                min="1990-01-01" max="{{ now()->format('Y-m-d') }}"
                                value="{{ old('tanggal_pembelian', $oldAttributes['tanggal_pembelian'] ?? '') }}"
                                class="w-full border border-gray-300 rounded px-3 py-2 text-xs font-mono focus:outline-none focus:border-[#1ab394] transition-colors">
                        </div>

                    </div>
                </div>

                <!-- Section 2: Alokasi Penerima & Penempatan Kerja (Berlapis: Divisi Parent -> Departemen Child) -->
                <div class="bg-white border border-[#e7eaec] rounded shadow-xs relative">
                    <div class="bg-[#fafafb] px-4 py-2.5 border-b border-[#e7eaec] flex items-center justify-between rounded-t">
                        <span class="text-xs font-bold text-gray-700 uppercase tracking-wide flex items-center gap-1.5">
                            <i class="fa fa-user-circle-o text-[#1ab394]"></i> 2. Alokasi Pemegang &amp; Penempatan Unit
                        </span>
                        <span class="text-[10px] text-gray-400">Langkah 2 dari 4 (Distribusi Langsung)</span>
                    </div>
                    <div class="p-4 grid grid-cols-1 md:grid-cols-3 gap-3.5 text-xs">
                        
                        <!-- Nama Pengguna / Pemegang -->
                        <div>
                            <label class="block font-bold text-gray-700 uppercase mb-1">
                                Nama User Pemegang <span class="text-red-500">*</span>
                            </label>
                            <input type="text" name="penerima_nama" id="penerima_nama" required
                                value="{{ old('penerima_nama', $oldAttributes['nama_pengguna'] ?? '') }}"
                                placeholder="Nama karyawan pemegang unit..."
                                class="w-full border border-gray-300 rounded px-3 py-2 text-xs font-semibold text-gray-800 focus:outline-none focus:border-[#1ab394] transition-colors">
                        </div>

                        <!-- Divisi (PARENT: Bisa Pilih Master ATAU Ketik Manual) -->
                        <div class="relative custom-combobox-wrapper" id="combobox-wrapper-penerima_departemen">
                            <div class="flex justify-between items-center mb-1">
                                <label class="font-bold text-gray-700 uppercase">
                                    Divisi <span class="text-red-500">*</span>
                                </label>
                                <button type="button" onclick="toggleDivisiManualMode()" class="text-[10px] text-[#1ab394] font-bold hover:underline cursor-pointer border-0 bg-transparent p-0">
                                    <span id="txt-toggle-penerima_departemen">+ Ketik Baru</span>
                                </button>
                            </div>
                            @php
                                $selectedDept = old('penerima_departemen', $oldAttributes['departemen'] ?? '');
                            @endphp

                            <!-- Input Teks Manual Divisi -->
                            <input type="text" name="penerima_departemen_manual" id="input-manual-penerima_departemen" 
                                   placeholder="Ketik nama divisi baru..." oninput="handleDivisiManualTyping(this.value)"
                                   class="hidden w-full border border-gray-300 rounded px-3 py-2 text-xs font-semibold text-gray-800 focus:outline-none focus:border-[#1ab394] transition-colors">

                            <!-- Combobox Select Divisi -->
                            <div id="select-box-penerima_departemen">
                                <input type="hidden" name="penerima_departemen" id="penerima_departemen" required value="{{ $selectedDept }}">

                                <button type="button" id="btn-select-penerima_departemen" onclick="toggleCombobox('penerima_departemen')"
                                        class="w-full bg-white border border-gray-300 rounded px-3 py-2 text-xs text-left flex justify-between items-center focus:outline-none focus:border-[#1ab394] transition-colors cursor-pointer">
                                    <span id="label-select-penerima_departemen" class="font-medium text-gray-700 truncate">
                                        {{ $selectedDept ?: '-- Pilih Divisi --' }}
                                    </span>
                                    <i class="fa fa-chevron-down text-gray-400 text-[10px] ml-2 transition-transform duration-200" id="arrow-penerima_departemen"></i>
                                </button>

                                <div id="menu-combobox-penerima_departemen" class="hidden absolute z-50 left-0 right-0 mt-1 bg-white border border-gray-200 rounded shadow-xl overflow-hidden animate-fadeIn">
                                    <div class="p-2 border-b border-gray-100 bg-gray-50 flex items-center gap-1.5">
                                        <i class="fa fa-search text-gray-400 text-xs ml-1.5"></i>
                                        <input type="text" id="search-input-penerima_departemen" oninput="filterComboboxOptions('penerima_departemen', this.value)"
                                               placeholder="Cari divisi..." autocomplete="off"
                                               class="w-full bg-transparent border-0 px-2 py-1 text-xs text-gray-700 focus:outline-none font-medium">
                                    </div>
                                    <ul id="list-options-penerima_departemen" class="max-h-48 overflow-y-auto m-0 p-1 list-none space-y-0.5 text-xs text-gray-700">
                                        @foreach(\App\Models\MasterDepartemen::orderBy('nama_departemen')->get() as $dept)
                                            @php $isSelected = ($selectedDept === $dept->nama_departemen); @endphp
                                            <li onclick="pilihCombobox('penerima_departemen', '{{ addslashes($dept->nama_departemen) }}', '{{ addslashes($dept->nama_departemen) }}'); handleDeptChange('{{ addslashes($dept->nama_departemen) }}');"
                                                class="combobox-option px-2.5 py-1.5 rounded hover:bg-emerald-50 hover:text-[#1ab394] cursor-pointer flex justify-between items-center transition select-none {{ $isSelected ? 'bg-emerald-50 text-[#1ab394] font-bold' : '' }}"
                                                data-value="{{ $dept->nama_departemen }}"
                                                data-search="{{ strtolower($dept->nama_departemen) }}">
                                                <span>{{ $dept->nama_departemen }}</span>
                                                <i class="fa fa-check text-emerald-600 text-xs {{ $isSelected ? '' : 'hidden' }} check-icon"></i>
                                            </li>
                                        @endforeach
                                        <li class="empty-search-notice p-3 text-center text-gray-400 italic text-xs hidden">Divisi tidak ditemukan</li>
                                    </ul>
                                </div>
                            </div>
                        </div>

                        <!-- Departemen (CHILD: Mengikuti Divisi & Wajib terisi jika Divisi Custom atau Sub-Dept Custom) -->
                        <div class="relative custom-combobox-wrapper" id="combobox-wrapper-penerima_sub_departemen">
                            <div class="flex justify-between items-center mb-1">
                                <label class="font-bold text-gray-700 uppercase">
                                    Departemen <span id="star-sub-dept" class="text-red-500 hidden">*</span>
                                </label>
                                <button type="button" id="btn-toggle-sub-dept" onclick="toggleSubDeptManualWithGuard()" class="text-[10px] text-[#1ab394] font-bold hover:underline cursor-pointer border-0 bg-transparent p-0">
                                    <span id="txt-toggle-penerima_sub_departemen">+ Ketik Baru</span>
                                </button>
                            </div>
                            @php
                                $selectedSubDept = old('penerima_sub_departemen', $oldAttributes['sub_departemen'] ?? '');
                            @endphp

                            <!-- Input Teks Manual Sub-Departemen -->
                            <input type="text" name="penerima_sub_departemen_manual" id="input-manual-penerima_sub_departemen" 
                                   placeholder="Ketik departemen di bawah divisi ini..." oninput="syncManualToHidden('penerima_sub_departemen', this.value)"
                                   class="hidden w-full border border-gray-300 rounded px-3 py-2 text-xs font-semibold text-gray-800 focus:outline-none focus:border-[#1ab394] transition-colors">

                            <!-- Combobox Select Sub-Departemen -->
                            <div id="select-box-penerima_sub_departemen">
                                <input type="hidden" name="penerima_sub_departemen" id="penerima_sub_departemen" value="{{ $selectedSubDept }}">

                                <button type="button" id="btn-select-penerima_sub_departemen" onclick="toggleCombobox('penerima_sub_departemen')"
                                        class="w-full bg-white border border-gray-300 rounded px-3 py-2 text-xs text-left flex justify-between items-center focus:outline-none focus:border-[#1ab394] transition-colors cursor-pointer">
                                    <span id="label-select-penerima_sub_departemen" class="font-medium text-gray-700 truncate">
                                        {{ $selectedSubDept ?: '-- Pilih Departemen --' }}
                                    </span>
                                    <i class="fa fa-chevron-down text-gray-400 text-[10px] ml-2 transition-transform duration-200" id="arrow-penerima_sub_departemen"></i>
                                </button>

                                <div id="menu-combobox-penerima_sub_departemen" class="hidden absolute z-50 left-0 right-0 mt-1 bg-white border border-gray-200 rounded shadow-xl overflow-hidden animate-fadeIn">
                                    <div class="p-2 border-b border-gray-100 bg-gray-50 flex items-center gap-1.5">
                                        <i class="fa fa-search text-gray-400 text-xs ml-1.5"></i>
                                        <input type="text" id="search-input-penerima_sub_departemen" oninput="filterComboboxOptions('penerima_sub_departemen', this.value)"
                                               placeholder="Cari departemen..." autocomplete="off"
                                               class="w-full bg-transparent border-0 px-2 py-1 text-xs text-gray-700 focus:outline-none font-medium">
                                    </div>
                                    <ul id="list-options-penerima_sub_departemen" class="max-h-48 overflow-y-auto m-0 p-1 list-none space-y-0.5 text-xs text-gray-700">
                                        <li class="p-3 text-center text-gray-400 italic text-xs placeholder-item">Pilih atau isi Divisi terlebih dahulu</li>
                                    </ul>
                                </div>
                            </div>
                        </div>

                        <!-- Lokasi Gedung (Bisa Ketik Manual) -->
                        <div class="relative custom-combobox-wrapper" id="combobox-wrapper-penerima_lokasi">
                            <div class="flex justify-between items-center mb-1">
                                <label class="font-bold text-gray-700 uppercase">
                                    Lokasi Gedung / Penempatan <span class="text-red-500">*</span>
                                </label>
                                <button type="button" onclick="toggleInputManualField('penerima_lokasi')" class="text-[10px] text-[#1ab394] font-bold hover:underline cursor-pointer border-0 bg-transparent p-0">
                                    <span id="txt-toggle-penerima_lokasi">+ Ketik Baru</span>
                                </button>
                            </div>
                            @php
                                $selectedLokasi = old('penerima_lokasi', $oldAttributes['lokasi_ruang'] ?? '');
                            @endphp

                            <input type="text" name="penerima_lokasi_manual" id="input-manual-penerima_lokasi" 
                                   placeholder="Ketik lokasi gedung baru..." oninput="syncManualToHidden('penerima_lokasi', this.value)"
                                   class="hidden w-full border border-gray-300 rounded px-3 py-2 text-xs font-semibold text-gray-800 focus:outline-none focus:border-[#1ab394] transition-colors">

                            <div id="select-box-penerima_lokasi">
                                <input type="hidden" name="penerima_lokasi" id="penerima_lokasi" required value="{{ $selectedLokasi }}">

                                <button type="button" id="btn-select-penerima_lokasi" onclick="toggleCombobox('penerima_lokasi')"
                                        class="w-full bg-white border border-gray-300 rounded px-3 py-2 text-xs text-left flex justify-between items-center focus:outline-none focus:border-[#1ab394] transition-colors cursor-pointer">
                                    <span id="label-select-penerima_lokasi" class="font-medium text-gray-700 truncate">
                                        {{ $selectedLokasi ?: '-- Pilih Lokasi Gedung --' }}
                                    </span>
                                    <i class="fa fa-chevron-down text-gray-400 text-[10px] ml-2 transition-transform duration-200" id="arrow-penerima_lokasi"></i>
                                </button>

                                <div id="menu-combobox-penerima_lokasi" class="hidden absolute z-50 left-0 right-0 mt-1 bg-white border border-gray-200 rounded shadow-xl overflow-hidden animate-fadeIn">
                                    <div class="p-2 border-b border-gray-100 bg-gray-50 flex items-center gap-1.5">
                                        <i class="fa fa-search text-gray-400 text-xs ml-1.5"></i>
                                        <input type="text" id="search-input-penerima_lokasi" oninput="filterComboboxOptions('penerima_lokasi', this.value)"
                                               placeholder="Cari lokasi gedung..." autocomplete="off"
                                               class="w-full bg-transparent border-0 px-2 py-1 text-xs text-gray-700 focus:outline-none font-medium">
                                    </div>
                                    <ul id="list-options-penerima_lokasi" class="max-h-48 overflow-y-auto m-0 p-1 list-none space-y-0.5 text-xs text-gray-700">
                                        @foreach(\App\Models\MasterLokasi::orderBy('nama_lokasi')->get() as $lok)
                                            @php $isSelected = ($selectedLokasi === $lok->nama_lokasi); @endphp
                                            <li onclick="pilihCombobox('penerima_lokasi', '{{ addslashes($lok->nama_lokasi) }}', '{{ addslashes($lok->nama_lokasi) }}')"
                                                class="combobox-option px-2.5 py-1.5 rounded hover:bg-emerald-50 hover:text-[#1ab394] cursor-pointer flex justify-between items-center transition select-none {{ $isSelected ? 'bg-emerald-50 text-[#1ab394] font-bold' : '' }}"
                                                data-value="{{ $lok->nama_lokasi }}"
                                                data-search="{{ strtolower($lok->nama_lokasi) }}">
                                                <span>{{ $lok->nama_lokasi }}</span>
                                                <i class="fa fa-check text-emerald-600 text-xs {{ $isSelected ? '' : 'hidden' }} check-icon"></i>
                                            </li>
                                        @endforeach
                                        <li class="empty-search-notice p-3 text-center text-gray-400 italic text-xs hidden">Lokasi tidak ditemukan</li>
                                    </ul>
                                </div>
                            </div>
                        </div>

                        <!-- Ruangan Kerja (Bisa Ketik Manual) -->
                        <div class="relative custom-combobox-wrapper" id="combobox-wrapper-penerima_ruangan">
                            <div class="flex justify-between items-center mb-1">
                                <label class="font-bold text-gray-700 uppercase">Ruangan Kerja <span class="text-red-500">*</span></label>
                                <button type="button" onclick="toggleInputManualField('penerima_ruangan')" class="text-[10px] text-[#1ab394] font-bold hover:underline cursor-pointer border-0 bg-transparent p-0">
                                    <span id="txt-toggle-penerima_ruangan">+ Ketik Baru</span>
                                </button>
                            </div>
                            @php
                                $selectedRuang = old('penerima_ruangan', $oldAttributes['ruangan'] ?? '');
                            @endphp

                            <input type="text" name="penerima_ruangan_manual" id="input-manual-penerima_ruangan" 
                                   placeholder="Ketik nama ruangan baru..." oninput="syncManualToHidden('penerima_ruangan', this.value)"
                                   class="hidden w-full border border-gray-300 rounded px-3 py-2 text-xs font-semibold text-gray-800 focus:outline-none focus:border-[#1ab394] transition-colors">

                            <div id="select-box-penerima_ruangan">
                                <input type="hidden" name="penerima_ruangan" id="penerima_ruangan" required value="{{ $selectedRuang }}">

                                <button type="button" id="btn-select-penerima_ruangan" onclick="toggleCombobox('penerima_ruangan')"
                                        class="w-full bg-white border border-gray-300 rounded px-3 py-2 text-xs text-left flex justify-between items-center focus:outline-none focus:border-[#1ab394] transition-colors cursor-pointer">
                                    <span id="label-select-penerima_ruangan" class="font-medium text-gray-700 truncate">
                                        {{ $selectedRuang ?: '-- Pilih Ruangan Kerja --' }}
                                    </span>
                                    <i class="fa fa-chevron-down text-gray-400 text-[10px] ml-2 transition-transform duration-200" id="arrow-penerima_ruangan"></i>
                                </button>

                                <div id="menu-combobox-penerima_ruangan" class="hidden absolute z-50 left-0 right-0 mt-1 bg-white border border-gray-200 rounded shadow-xl overflow-hidden animate-fadeIn">
                                    <div class="p-2 border-b border-gray-100 bg-gray-50 flex items-center gap-1.5">
                                        <i class="fa fa-search text-gray-400 text-xs ml-1.5"></i>
                                        <input type="text" id="search-input-penerima_ruangan" oninput="filterComboboxOptions('penerima_ruangan', this.value)"
                                               placeholder="Cari ruangan..." autocomplete="off"
                                               class="w-full bg-transparent border-0 px-2 py-1 text-xs text-gray-700 focus:outline-none font-medium">
                                    </div>
                                    <ul id="list-options-penerima_ruangan" class="max-h-48 overflow-y-auto m-0 p-1 list-none space-y-0.5 text-xs text-gray-700">
                                        @foreach(\App\Models\MasterRuangan::orderBy('nama_ruangan')->get() as $ruang)
                                            @php $isSelected = ($selectedRuang === $ruang->nama_ruangan); @endphp
                                            <li onclick="pilihCombobox('penerima_ruangan', '{{ addslashes($ruang->nama_ruangan) }}', '{{ addslashes($ruang->nama_ruangan) }}')"
                                                class="combobox-option px-2.5 py-1.5 rounded hover:bg-emerald-50 hover:text-[#1ab394] cursor-pointer flex justify-between items-center transition select-none {{ $isSelected ? 'bg-emerald-50 text-[#1ab394] font-bold' : '' }}"
                                                data-value="{{ $ruang->nama_ruangan }}"
                                                data-search="{{ strtolower($ruang->nama_ruangan) }}">
                                                <span>{{ $ruang->nama_ruangan }}</span>
                                                <i class="fa fa-check text-emerald-600 text-xs {{ $isSelected ? '' : 'hidden' }} check-icon"></i>
                                            </li>
                                        @endforeach
                                        <li class="empty-search-notice p-3 text-center text-gray-400 italic text-xs hidden">Ruangan tidak ditemukan</li>
                                    </ul>
                                </div>
                            </div>
                        </div>

                        <!-- Dokumen eDoc / Referensi Serah Terima -->
                        <div>
                            <div class="flex justify-between items-center mb-1">
                                <label class="block font-bold text-gray-700 uppercase">No. eDoc / Form Referensi</label>
                                <span class="text-[10px] text-gray-400 italic">Opsional</span>
                            </div>
                            <input type="text" name="no_edoc_referensi" id="no_edoc_referensi"
                                value="{{ old('no_edoc_referensi', $oldAttributes['no_edoc_referensi'] ?? ($oldAttributes['nomor_ppa'] ?? '')) }}"
                                placeholder="Ref tanda terima / formulir..."
                                class="w-full border border-gray-300 rounded px-3 py-2 text-xs font-mono text-gray-800 focus:outline-none focus:border-[#1ab394] transition-colors">
                        </div>

                    </div>
                </div>

                <!-- Section 3: Klasifikasi & Spesifikasi Teknis (Bisa Ketik Manual / Auto-Push) -->
                <div class="bg-white border border-[#e7eaec] rounded shadow-xs relative">
                    <div class="bg-[#fafafb] px-4 py-2.5 border-b border-[#e7eaec] flex items-center justify-between rounded-t">
                        <span class="text-xs font-bold text-gray-700 uppercase tracking-wide flex items-center gap-1.5">
                            <i class="fa fa-microchip text-[#1ab394]"></i> 3. Klasifikasi Perangkat &amp; Spesifikasi Teknis
                        </span>
                        <span class="text-[10px] text-gray-400">Langkah 3 dari 4</span>
                    </div>
                    <div class="p-4 space-y-4">
                        <div class="grid grid-cols-1 md:grid-cols-3 gap-3.5">
                            
                            <!-- Kategori Aset (Bisa Ketik Manual) -->
                            <div class="relative custom-combobox-wrapper" id="combobox-wrapper-select-kategori">
                                <div class="flex justify-between items-center mb-1">
                                    <label class="text-xs font-bold text-gray-700 uppercase">
                                        Kategori Aset <span class="text-red-500">*</span>
                                    </label>
                                    <button type="button" onclick="toggleInputManualField('select-kategori')" class="text-[10px] text-[#1ab394] font-bold hover:underline cursor-pointer border-0 bg-transparent p-0">
                                        <span id="txt-toggle-select-kategori">+ Ketik Baru</span>
                                    </button>
                                </div>
                                @php
                                    $selectedJenis = (string) old('jenis', $oldAttributes['jenis'] ?? '');
                                    $selectedJenisName = '';
                                    foreach($kategoriList ?? [] as $kat) {
                                        $kKode = is_object($kat) ? $kat->kode : $kat['kode'];
                                        $kNama = is_object($kat) ? ($kat->nama_tampil ?? $kat->nama ?? $kat->kode) : ($kat['nama_tampil'] ?? $kat['nama'] ?? $kat['kode']);
                                        if ($selectedJenis === (string)$kKode) { $selectedJenisName = $kNama . ' (' . $kKode . ')'; break; }
                                    }
                                @endphp

                                <input type="text" name="jenis_manual" id="input-manual-select-kategori" 
                                       placeholder="Ketik kategori perangkat baru..." oninput="syncManualToHidden('select-kategori', this.value); onKategoriChanged(this.value);"
                                       class="hidden w-full border border-gray-300 rounded px-3 py-2 text-xs font-semibold text-gray-800 focus:outline-none focus:border-[#1ab394] transition-colors">

                                <div id="select-box-select-kategori">
                                    <input type="hidden" name="jenis" id="select-kategori" required value="{{ $selectedJenis }}">

                                    <button type="button" id="btn-select-select-kategori" onclick="toggleCombobox('select-kategori')"
                                            class="w-full bg-white border border-gray-300 rounded px-3 py-2 text-xs text-left flex justify-between items-center focus:outline-none focus:border-[#1ab394] transition-colors cursor-pointer">
                                        <span id="label-select-select-kategori" class="font-medium text-gray-700 truncate">
                                            {{ $selectedJenisName ?: '-- Pilih Kategori Dari Master --' }}
                                        </span>
                                        <i class="fa fa-chevron-down text-gray-400 text-[10px] ml-2 transition-transform duration-200" id="arrow-select-kategori"></i>
                                    </button>

                                    <div id="menu-combobox-select-kategori" class="hidden absolute z-50 left-0 right-0 mt-1 bg-white border border-gray-200 rounded shadow-xl overflow-hidden animate-fadeIn">
                                        <div class="p-2 border-b border-gray-100 bg-gray-50 flex items-center gap-1.5">
                                            <i class="fa fa-search text-gray-400 text-xs ml-1.5"></i>
                                            <input type="text" id="search-input-select-kategori" oninput="filterComboboxOptions('select-kategori', this.value)"
                                                   placeholder="Cari kategori..." autocomplete="off"
                                                   class="w-full bg-transparent border-0 px-2 py-1 text-xs text-gray-700 focus:outline-none font-medium">
                                        </div>
                                        <ul id="list-options-select-kategori" class="max-h-48 overflow-y-auto m-0 p-1 list-none space-y-0.5 text-xs text-gray-700">
                                            @foreach($kategoriList ?? [] as $kat)
                                                @php
                                                    $katKode = is_object($kat) ? $kat->kode : $kat['kode'];
                                                    $katNama = is_object($kat) ? ($kat->nama_tampil ?? $kat->nama ?? $kat->kode) : ($kat['nama_tampil'] ?? $kat['nama'] ?? $kat['kode']);
                                                    $dispLabel = $katNama . ' (' . $katKode . ')';
                                                    $isSelected = ($selectedJenis === (string)$katKode);
                                                @endphp
                                                <li onclick="pilihCombobox('select-kategori', '{{ addslashes($katKode) }}', '{{ addslashes($dispLabel) }}'); onKategoriChanged('{{ addslashes($katKode) }}');"
                                                    class="combobox-option px-2.5 py-1.5 rounded hover:bg-emerald-50 hover:text-[#1ab394] cursor-pointer flex justify-between items-center transition select-none {{ $isSelected ? 'bg-emerald-50 text-[#1ab394] font-bold' : '' }}"
                                                    data-value="{{ $katKode }}"
                                                    data-search="{{ strtolower($dispLabel) }}">
                                                    <span>{{ $dispLabel }}</span>
                                                    <i class="fa fa-check text-emerald-600 text-xs {{ $isSelected ? '' : 'hidden' }} check-icon"></i>
                                                </li>
                                            @endforeach
                                            <li class="empty-search-notice p-3 text-center text-gray-400 italic text-xs hidden">Kategori tidak ditemukan</li>
                                        </ul>
                                    </div>
                                </div>
                            </div>

                            <!-- Merek / Brand (Bisa Ketik Manual) -->
                            <div class="relative custom-combobox-wrapper" id="combobox-wrapper-brand">
                                <div class="flex justify-between items-center mb-1">
                                    <label class="text-xs font-bold text-gray-700 uppercase">
                                        Merek / Brand <span class="text-red-500">*</span>
                                    </label>
                                    <button type="button" onclick="toggleInputManualField('brand')" class="text-[10px] text-[#1ab394] font-bold hover:underline cursor-pointer border-0 bg-transparent p-0">
                                        <span id="txt-toggle-brand">+ Ketik Baru</span>
                                    </button>
                                </div>
                                @php
                                    $selectedBrand = old('brand', $oldAttributes['brand'] ?? '');
                                @endphp

                                <input type="text" name="brand_manual" id="input-manual-brand" 
                                       placeholder="Ketik merek/brand baru..." oninput="syncManualToHidden('brand', this.value)"
                                       class="hidden w-full border border-gray-300 rounded px-3 py-2 text-xs font-semibold text-gray-800 focus:outline-none focus:border-[#1ab394] transition-colors">

                                <div id="select-box-brand">
                                    <input type="hidden" name="brand" id="brand" required value="{{ $selectedBrand }}">

                                    <button type="button" id="btn-select-brand" onclick="toggleCombobox('brand')"
                                            class="w-full bg-white border border-gray-300 rounded px-3 py-2 text-xs text-left flex justify-between items-center focus:outline-none focus:border-[#1ab394] transition-colors cursor-pointer">
                                        <span id="label-select-brand" class="font-medium text-gray-700 truncate">
                                            {{ $selectedBrand ?: '-- Pilih Brand Dari Master --' }}
                                        </span>
                                        <i class="fa fa-chevron-down text-gray-400 text-[10px] ml-2 transition-transform duration-200" id="arrow-brand"></i>
                                    </button>

                                    <div id="menu-combobox-brand" class="hidden absolute z-50 left-0 right-0 mt-1 bg-white border border-gray-200 rounded shadow-xl overflow-hidden animate-fadeIn">
                                        <div class="p-2 border-b border-gray-100 bg-gray-50 flex items-center gap-1.5">
                                            <i class="fa fa-search text-gray-400 text-xs ml-1.5"></i>
                                            <input type="text" id="search-input-brand" oninput="filterComboboxOptions('brand', this.value)"
                                                   placeholder="Cari merek (Dell, HP, Lenovo)..." autocomplete="off"
                                                   class="w-full bg-transparent border-0 px-2 py-1 text-xs text-gray-700 focus:outline-none font-medium">
                                        </div>
                                        <ul id="list-options-brand" class="max-h-48 overflow-y-auto m-0 p-1 list-none space-y-0.5 text-xs text-gray-700">
                                            @foreach($saranBrand as $b)
                                                @php
                                                    $namaBrand = is_object($b) ? $b->nama_brand : (is_array($b) ? $b['nama_brand'] : (string)$b);
                                                    $isSelected = ($selectedBrand === $namaBrand);
                                                @endphp
                                                <li onclick="pilihCombobox('brand', '{{ addslashes($namaBrand) }}', '{{ addslashes($namaBrand) }}')"
                                                    class="combobox-option px-2.5 py-1.5 rounded hover:bg-emerald-50 hover:text-[#1ab394] cursor-pointer flex justify-between items-center transition select-none {{ $isSelected ? 'bg-emerald-50 text-[#1ab394] font-bold' : '' }}"
                                                    data-value="{{ $namaBrand }}"
                                                    data-search="{{ strtolower($namaBrand) }}">
                                                    <span>{{ $namaBrand }}</span>
                                                    <i class="fa fa-check text-emerald-600 text-xs {{ $isSelected ? '' : 'hidden' }} check-icon"></i>
                                                </li>
                                            @endforeach
                                            <li class="empty-search-notice p-3 text-center text-gray-400 italic text-xs hidden">Brand tidak ditemukan di Master</li>
                                        </ul>
                                    </div>
                                </div>
                            </div>

                            <!-- Tipe / Seri Model -->
                            <div>
                                <label class="block text-xs font-bold text-gray-700 uppercase mb-1">
                                    Tipe / Seri Model <span class="text-red-500">*</span>
                                </label>
                                <input type="text" name="tipe" id="tipe" required
                                    value="{{ old('tipe', $oldAttributes['tipe'] ?? '') }}"
                                    placeholder="Contoh: Latitude 5420, ThinkPad E14..."
                                    class="w-full border border-gray-300 rounded px-3 py-2 text-xs focus:outline-none focus:border-[#1ab394] transition-colors font-medium">
                            </div>
                        </div>

                        <!-- Parameter Spesifikasi Dinamis -->
                        <div class="border-t border-gray-100 pt-3">
                            <span class="text-[11px] font-bold text-gray-500 uppercase tracking-wide mb-2 block">
                                <i class="fa fa-sliders"></i> Atribut Spesifikasi Kategori
                            </span>
                            <div id="dynamic-spec-fields" class="grid grid-cols-1 md:grid-cols-3 gap-3.5">
                                <div class="col-span-full text-center py-3 text-gray-400 italic text-xs bg-gray-50 border border-dashed border-gray-200 rounded">
                                    Silakan pilih kategori perangkat di atas untuk memuat isian spesifikasi.
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Section 4: Kondisi & Dokumentasi (FOTO SEPENUHNYA TIDAK WAJIB) -->
                <div class="bg-white border border-[#e7eaec] rounded shadow-xs relative">
                    <div class="bg-[#fafafb] px-4 py-2.5 border-b border-[#e7eaec] flex items-center justify-between rounded-t">
                        <span class="text-xs font-bold text-gray-700 uppercase tracking-wide flex items-center gap-1.5">
                            <i class="fa fa-camera text-[#1ab394]"></i> 4. Kondisi Fisik &amp; Dokumentasi
                        </span>
                        <span class="text-[10px] text-gray-400">Langkah 4 dari 4</span>
                    </div>
                    <div class="p-4 space-y-4">
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-3.5">
                            <div>
                                <label class="block text-xs font-bold text-gray-700 uppercase mb-1">
                                    Status Kondisi Fisik Unit <span class="text-red-500">*</span>
                                </label>
                                @php
                                    $kondisiLama     = old('status_kondisi', $oldAttributes['status_kondisi'] ?? 'aman');
                                    $selectedKondisi = in_array($kondisiLama, ['rusak_ringan', 'rusak_berat', 'dengan_catatan'])
                                        ? 'dengan_catatan'
                                        : 'aman';
                                @endphp
                                <select name="status_kondisi" id="status_kondisi" required
                                        onchange="toggleCatatanKondisi()"
                                        class="w-full bg-white border border-gray-300 rounded px-3 py-2 text-xs font-semibold focus:outline-none focus:border-[#1ab394] transition-colors">
                                    <option value="aman" {{ $selectedKondisi === 'aman' ? 'selected' : '' }}>Aman (Unit Layak, Tanpa Kendala)</option>
                                    <option value="dengan_catatan" {{ $selectedKondisi === 'dengan_catatan' ? 'selected' : '' }}>Dengan Catatan (Ada Kendala / Minus)</option>
                                </select>
                            </div>
                            <div>
                                <div class="flex justify-between items-center mb-1">
                                    <label class="block text-xs font-bold text-gray-700 uppercase">
                                        Catatan Tambahan Officer
                                        <span id="catatan-required-star" class="text-red-500 hidden">*</span>
                                    </label>
                                    <span id="catatan-hint" class="text-[10px] text-gray-400 italic">Opsional</span>
                                </div>
                                <input type="text" name="keterangan_dokumentasi" id="keterangan_dokumentasi"
                                    value="{{ old('keterangan_dokumentasi', $oldAttributes['keterangan'] ?? '') }}"
                                    placeholder="Kelengkapan dus, charger, adaptor, kondisi fisik..."
                                    class="w-full border border-gray-300 rounded px-3 py-2 text-xs focus:outline-none focus:border-[#1ab394] transition-colors">
                            </div>
                        </div>

                        <div>
                            <div class="flex justify-between items-center mb-1">
                                <label class="block text-xs font-bold text-gray-700 uppercase">
                                    Foto Dokumentasi Unit Fisik
                                </label>
                                <span class="text-[10px] text-emerald-600 font-semibold italic">Opsional (Boleh Dikosongkan)</span>
                            </div>
                            <div class="border-2 border-dashed border-gray-300 hover:border-[#1ab394] hover:bg-[#f0fdf4] rounded-lg p-4 text-center cursor-pointer transition" onclick="document.getElementById('file-input').click()">
                                <i class="fa fa-cloud-upload text-2xl text-gray-400 mb-1 block"></i>
                                <span class="text-xs text-gray-600 font-semibold">Klik untuk memilih foto fisik (Jika ada)</span>
                                <span class="block text-[10px] text-gray-400 mt-0.5">Maksimal 5 foto (JPG, PNG, WEBP maks 5MB per file)</span>
                                <input type="file" id="file-input" name="foto_dokumentasi[]" multiple accept="image/*" class="hidden" onchange="previewImages(this)">
                            </div>
                            @if(!empty($fotoLama))
                                <div class="mt-3">
                                    <p class="text-[10px] text-gray-500 mb-1 m-0">Foto tersimpan sebelumnya:</p>
                                    <div class="flex flex-wrap gap-2">
                                        @foreach($fotoLama as $urlFoto)
                                            <img src="{{ $urlFoto }}" alt="Foto tersimpan" class="w-20 h-20 object-cover rounded border border-gray-200">
                                        @endforeach
                                    </div>
                                </div>
                            @endif
                            <div id="preview-container" class="flex flex-wrap gap-2 mt-3"></div>
                        </div>
                    </div>
                </div>

                <!-- Hidden Input Action Button -->
                <input type="hidden" name="aksi" id="form-action-type" value="submit">
            </form>
        </div>

        <!-- Footer Modal -->
        <div class="bg-white border-t border-[#e7eaec] px-6 py-3 flex justify-between items-center shrink-0">
            <button type="button" onclick="closeModalInputAset()" class="bg-white border border-gray-300 text-gray-700 hover:bg-gray-50 px-4 py-2 rounded text-xs font-semibold cursor-pointer shadow-xs">
                Batal
            </button>
            <div class="flex items-center gap-2">
                <button type="button" onclick="triggerKonfirmasiSubmit('submit')" class="bg-[#1ab394] hover:bg-[#18a689] text-white px-5 py-2 rounded text-xs font-bold border-0 cursor-pointer shadow-xs flex items-center gap-1.5 transition">
                    <i class="fa fa-paper-plane"></i> Kirim ke Supervisor
                </button>
            </div>
        </div>

    </div>
</div>

<!-- MODAL POPUP WARNING KONFIRMASI -->
<div id="modal-warning-konfirmasi" class="fixed inset-0 z-[60] hidden bg-black/60 backdrop-blur-xs flex items-center justify-center p-4 animate-fadeIn">
    <div class="bg-white rounded-lg shadow-2xl w-full max-w-sm overflow-hidden border border-gray-200">
        <div class="bg-[#f8ac59] px-4 py-3 text-white flex items-center gap-2 font-bold text-xs uppercase">
            <i class="fa fa-exclamation-triangle text-base"></i>
            <span>Konfirmasi Pengiriman Data</span>
        </div>
        <div class="p-5 text-center">
            <div class="w-12 h-12 rounded-full bg-amber-50 text-amber-500 border border-amber-200 flex items-center justify-center mx-auto mb-3 text-xl">
                <i class="fa fa-question"></i>
            </div>
            <h4 class="text-sm font-bold text-gray-800 mb-1" id="konfirmasi-title">Apakah Anda Yakin?</h4>
            <p class="text-xs text-gray-500 leading-relaxed m-0" id="konfirmasi-desc">
                Pastikan Nomor Accounting, Nomor SAP, PPA, alokasi penerima, dan spesifikasi sudah sesuai dengan fisik unit.
            </p>
        </div>
        <div class="bg-gray-50 border-t border-gray-100 px-4 py-3 flex justify-end gap-2">
            <button type="button" onclick="tutupModalKonfirmasi()" class="px-3 py-1.5 bg-white border border-gray-300 rounded text-xs font-semibold text-gray-600 hover:bg-gray-100 cursor-pointer shadow-xs">
                Periksa Lagi
            </button>
            <button type="button" onclick="eksekusiSubmitForm()" class="px-4 py-1.5 bg-[#1ab394] hover:bg-[#18a689] text-white rounded text-xs font-bold border-0 cursor-pointer shadow-xs flex items-center gap-1">
                <i class="fa fa-check"></i> Ya, Lanjutkan
            </button>
        </div>
    </div>
</div>
<script>
    var masterSpecs     = @json($masterSpekPerKategori ?? []);
    var initialOldAttrs = @json($oldAttributes ?? []);
    var currentEditAttributes = {};
    var _isEditMode           = false;

    const comboboxLabels = {
        'kode_qr': 'Kode QR Tersedia',
        'pt_pemilik_id': 'PT Pemilik',
        'penerima_departemen': 'Divisi',
        'penerima_sub_departemen': 'Departemen',
        'penerima_lokasi': 'Lokasi Gedung',
        'penerima_ruangan': 'Ruangan Kerja',
        'select-kategori': 'Kategori Dari Master',
        'brand': 'Brand Dari Master'
    };

    function normalizeKey(str) {
        return String(str ?? '').replace(/\s+/g, ' ').trim().toLowerCase();
    }

    function cleanSpaces(str) {
        return String(str ?? '').replace(/\s+/g, ' ').trim();
    }

    function escapeHtml(str) {
        if (str === null || str === undefined) return '';
        return String(str)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    }

    // ─── TOGGLE ANTARA COMBOBOX MASTER ATAU KETIK BEBAS MANUAL ───
    function toggleInputManualField(fieldId) {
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
                hiddenInput.value = cleanSpaces(inputManual.value);
            }
        } else {
            // Saat kembali ke mode dropdown, cek apakah teks manual cocok dengan opsi master yang sudah ada
            const typedVal = cleanSpaces(inputManual.value);
            if (typedVal !== '') {
                const matchedOpt = cariOpsiMasterCocok(fieldId, typedVal);
                if (matchedOpt) {
                    pilihCombobox(fieldId, matchedOpt.value, matchedOpt.label);
                    if (fieldId === 'select-kategori') onKategoriChanged(matchedOpt.value);
                    if (fieldId === 'penerima_departemen') handleDeptChange(matchedOpt.value);
                }
            }
            inputManual.classList.add('hidden');
            selectBox.classList.remove('hidden');
            if (toggleBtnTxt) toggleBtnTxt.innerText = '+ Ketik Baru';
        }
    }

    // Cek apakah teks yang diketik manual sudah ada di list master combobox tersebut
    function cariOpsiMasterCocok(fieldId, rawText) {
        const targetNorm = normalizeKey(rawText);
        if (!targetNorm) return null;

        const listWrapper = document.getElementById('list-options-' + fieldId);
        if (!listWrapper) return null;

        let found = null;
        listWrapper.querySelectorAll('.combobox-option').forEach(el => {
            if (found) return;
            const optVal   = el.getAttribute('data-value') || '';
            const optLabel = el.querySelector('span')?.textContent.trim() || optVal;
            if (normalizeKey(optVal) === targetNorm || normalizeKey(optLabel) === targetNorm) {
                found = { value: optVal, label: optLabel };
            }
        });
        return found;
    }

    // ─── LOGIKA BERLAPIS: DIVISI (PARENT) -> DEPARTEMEN (CHILD) ───
    function toggleDivisiManualMode() {
        const inputManual = document.getElementById('input-manual-penerima_departemen');
        const isSwitchingToManual = inputManual && inputManual.classList.contains('hidden');
        
        toggleInputManualField('penerima_departemen');

        if (isSwitchingToManual) {
            handleDivisiManualTyping(inputManual.value);
        } else {
            const subInputManual = document.getElementById('input-manual-penerima_sub_departemen');
            const subSelectBox   = document.getElementById('select-box-penerima_sub_departemen');
            const toggleTxt      = document.getElementById('txt-toggle-penerima_sub_departemen');
            const starSub        = document.getElementById('star-sub-dept');
            const subHidden      = document.getElementById('penerima_sub_departemen');

            if (subInputManual && !subInputManual.classList.contains('hidden')) {
                subInputManual.classList.add('hidden');
                subSelectBox.classList.remove('hidden');
                if (toggleTxt) toggleTxt.innerText = '+ Ketik Baru';
            }
            if (starSub) starSub.classList.add('hidden');
            if (subInputManual) subInputManual.required = false;
            if (subHidden) subHidden.required = false;

            const currentMasterDiv = document.getElementById('penerima_departemen')?.value || '';
            handleDeptChange(currentMasterDiv);
        }
    }

    function handleDivisiManualTyping(divisiVal) {
        syncManualToHidden('penerima_departemen', divisiVal);
        
        const subInputManual = document.getElementById('input-manual-penerima_sub_departemen');
        const subSelectBox   = document.getElementById('select-box-penerima_sub_departemen');
        const toggleTxt      = document.getElementById('txt-toggle-penerima_sub_departemen');
        const starSub        = document.getElementById('star-sub-dept');
        const subHidden      = document.getElementById('penerima_sub_departemen');

        if (cleanSpaces(divisiVal) !== '') {
            if (subInputManual && subInputManual.classList.contains('hidden')) {
                subSelectBox.classList.add('hidden');
                subInputManual.classList.remove('hidden');
                if (toggleTxt) toggleTxt.innerText = '← Pilih Dari Master';
            }
            if (starSub) starSub.classList.remove('hidden');
            if (subInputManual) subInputManual.required = true;
            if (subHidden) subHidden.required = true;
            if (subHidden) subHidden.value = cleanSpaces(subInputManual.value);
        } else {
            if (starSub) starSub.classList.add('hidden');
            if (subInputManual) subInputManual.required = false;
            if (subHidden) subHidden.required = false;
        }
    }

    function toggleSubDeptManualWithGuard() {
        const currentDivisi = document.getElementById('penerima_departemen')?.value || '';
        
        if (!cleanSpaces(currentDivisi)) {
            alert('⚠️ Harap pilih atau ketik Divisi terlebih dahulu sebelum menambahkan Departemen turunan.');
            const divInput = document.getElementById('input-manual-penerima_departemen');
            const divBtn   = document.getElementById('btn-select-penerima_departemen');
            if (divInput && !divInput.classList.contains('hidden')) {
                divInput.focus();
            } else if (divBtn) {
                divBtn.focus();
            }
            return;
        }

        toggleInputManualField('penerima_sub_departemen');
    }

    function syncManualToHidden(fieldId, val) {
        const hiddenInput = document.getElementById(fieldId);
        const cleaned     = cleanSpaces(val);

        // Jika teks manual persis sama dengan data master yang sudah ada, pakai nilai baku master agar tidak double
        const matchedMaster = cariOpsiMasterCocok(fieldId, cleaned);
        const finalValue    = matchedMaster ? matchedMaster.value : cleaned;

        if (hiddenInput) {
            hiddenInput.value = finalValue;
            hiddenInput.classList.remove('!border-red-500', '!bg-red-50/50');
        }
    }

    // ─── ENGINE GLOBAL SEARCHABLE COMBOBOX ─────────────────────────
    function toggleCombobox(fieldId, forceOpen = null) {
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
                filterComboboxOptions(fieldId, '');
                setTimeout(() => searchInput.focus(), 60);
            }
        } else {
            menu.classList.add('hidden');
            if (arrow) arrow.classList.remove('rotate-180');
            if (wrapper) wrapper.classList.remove('z-50');
        }
    }

    function filterComboboxOptions(fieldId, query) {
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

    function pilihCombobox(fieldId, value, displayLabel) {
        const inputHidden  = document.getElementById(fieldId);
        const labelDisplay = document.getElementById('label-select-' + fieldId);
        const btnSelect    = document.getElementById('btn-select-' + fieldId);
        const defaultName  = comboboxLabels[fieldId] || fieldId;

        if (inputHidden) {
            inputHidden.value = value;
            inputHidden.classList.remove('!border-red-500', '!bg-red-50/50');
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

        if (fieldId === 'kode_qr') {
            const detailBox = document.getElementById('qr-detail-box');
            const qrText    = document.getElementById('detail-qr-text');
            if (detailBox && qrText) {
                if (value) {
                    qrText.innerText = value;
                    detailBox.classList.remove('hidden');
                } else {
                    detailBox.classList.add('hidden');
                }
            }
        }

        toggleCombobox(fieldId, false);
    }

    function setComboboxValue(fieldId, value, customLabel = null) {
        const wrapper = document.getElementById('list-options-' + fieldId);
        let label = customLabel;

        if (!label && wrapper && value) {
            const matchedOption = wrapper.querySelector(`.combobox-option[data-value="${CSS.escape(String(value))}"]`);
            if (matchedOption) {
                label = matchedOption.querySelector('span')?.textContent.trim();
            }
        }

        pilihCombobox(fieldId, value, label || value);
    }

    document.addEventListener('click', function(e) {
        if (!e.target.closest('.custom-combobox-wrapper')) {
            document.querySelectorAll('[id^="menu-combobox-"]').forEach(m => m.classList.add('hidden'));
            document.querySelectorAll('[id^="arrow-"]').forEach(a => a.classList.remove('rotate-180'));
            document.querySelectorAll('.custom-combobox-wrapper').forEach(w => w.classList.remove('z-50'));
        }
    });

    // ─── ENGINE VALIDASI HIGHLIGHT FORM ──────────────────
    function validasiHighlightRequired(form) {
        let isSemuaValid         = true;
        let elemenPertamaInvalid = null;

        const requiredElements = form.querySelectorAll('input[required], select[required], textarea[required]');

        requiredElements.forEach(el => {
            const isComboboxHidden = (el.type === 'hidden' && document.getElementById('btn-select-' + el.id));
            if (!isComboboxHidden && el.offsetParent === null) return;

            const val     = el.value ? el.value.trim() : '';
            const isEmpty = (val === '');

            if (isEmpty || (!isComboboxHidden && !el.checkValidity())) {
                isSemuaValid = false;

                const comboboxBtn = document.getElementById('btn-select-' + el.id);
                if (comboboxBtn && comboboxBtn.offsetParent !== null) {
                    comboboxBtn.classList.add('!border-red-500', '!bg-red-50/50');
                    if (!elemenPertamaInvalid) elemenPertamaInvalid = comboboxBtn;
                } else {
                    const manualInput = document.getElementById('input-manual-' + el.id);
                    const targetEl    = (manualInput && manualInput.offsetParent !== null) ? manualInput : el;
                    targetEl.classList.add('!border-red-500', '!bg-red-50/50', 'focus:!border-red-500');
                    if (!elemenPertamaInvalid) elemenPertamaInvalid = targetEl;
                }
            } else {
                const comboboxBtn = document.getElementById('btn-select-' + el.id);
                if (comboboxBtn) {
                    comboboxBtn.classList.remove('!border-red-500', '!bg-red-50/50');
                }
                const manualInput = document.getElementById('input-manual-' + el.id);
                if (manualInput) {
                    manualInput.classList.remove('!border-red-500', '!bg-red-50/50', 'focus:!border-red-500');
                }
                el.classList.remove('!border-red-500', '!bg-red-50/50', 'focus:!border-red-500');
            }

            if (!el.dataset.hasValidationListener) {
                el.dataset.hasValidationListener = 'true';
                ['input', 'change'].forEach(evt => {
                    el.addEventListener(evt, function () {
                        if (this.value && this.value.trim() !== '') {
                            this.classList.remove('!border-red-500', '!bg-red-50/50', 'focus:!border-red-500');
                            const btn = document.getElementById('btn-select-' + this.id);
                            if (btn) btn.classList.remove('!border-red-500', '!bg-red-50/50');
                        }
                    });
                });
            }
        });

        return { isValid: isSemuaValid, firstInvalid: elemenPertamaInvalid };
    }

    function resetValidationStyles() {
        const form = document.getElementById('form-asset-input');
        if (!form) return;
        form.querySelectorAll('.\\!border-red-500').forEach(el => {
            el.classList.remove('!border-red-500', '!bg-red-50/50', 'focus:!border-red-500');
        });
        document.querySelectorAll('[id^="btn-select-"]').forEach(btn => {
            btn.classList.remove('!border-red-500', '!bg-red-50/50');
        });
    }

    // ─── RENDER SPESIFIKASI KATEGORI (MENDUKUNG PILIH ATAU KETIK BARU) ───
    function onKategoriChanged(kategoriKode, prefilled) {
        const container = document.getElementById('dynamic-spec-fields');
        if (!container) return;

        if (!kategoriKode) {
            container.innerHTML = `
                <div class="col-span-full text-center py-3 text-gray-400 italic text-xs bg-gray-50 border border-dashed border-gray-200 rounded">
                    Silakan pilih kategori perangkat di atas untuk memuat isian spesifikasi.
                </div>`;
            return;
        }

        let fields = masterSpecs[kategoriKode];
        if (!fields) {
            const matchedKey = Object.keys(masterSpecs).find(
                k => normalizeKey(k) === normalizeKey(kategoriKode)
            );
            if (matchedKey) fields = masterSpecs[matchedKey];
        }

        if (!fields || fields.length === 0) {
            container.innerHTML = `
                <div class="col-span-full text-gray-400 italic text-xs bg-gray-50 border border-dashed border-gray-200 p-3 rounded text-center">
                    Kategori baru / belum ada master spesifikasi baku. Parameter spesifikasi otomatis tersimpan secara dinamis.
                </div>`;
            return;
        }

        let sourceAttrs;
        if (prefilled !== undefined && prefilled !== null) {
            sourceAttrs = prefilled;
        } else if (Object.keys(currentEditAttributes).length > 0) {
            sourceAttrs = currentEditAttributes;
        } else if (initialOldAttrs && Object.keys(initialOldAttrs).length > 0) {
            sourceAttrs = initialOldAttrs;
        } else {
            sourceAttrs = {};
        }

        const normMap = {};
        Object.entries(sourceAttrs).forEach(([k, v]) => {
            normMap[normalizeKey(k)] = v;
        });

        let html = '';
        fields.forEach(field => {
            const keyRaw  = String(field.field_key ?? '').trim();
            const keyNorm = normalizeKey(keyRaw);

            let val = (sourceAttrs[keyRaw] !== undefined && sourceAttrs[keyRaw] !== null)
                ? sourceAttrs[keyRaw]
                : (normMap[keyNorm] !== undefined ? normMap[keyNorm] : '');
            val = String(val).trim();

            const reqStar    = field.is_required ? '<span class="text-red-500 ml-0.5">*</span>' : '';
            const isReq      = field.is_required ? 'required' : '';
            const fieldDomId = 'dyn_spec_' + keyRaw;

            html += `<div>
                <div class="flex justify-between items-center mb-1">
                    <label class="block text-[11px] font-bold text-gray-700 uppercase tracking-wide">
                        ${escapeHtml(field.label)}${reqStar}
                    </label>`;

            if (field.input_type === 'select' && Array.isArray(field.options) && field.options.length > 0) {
                html += `<button type="button" onclick="toggleInputManualField('${fieldDomId}')" class="text-[9px] text-[#1ab394] font-bold hover:underline cursor-pointer border-0 bg-transparent p-0">
                            <span id="txt-toggle-${fieldDomId}">+ Ketik Baru</span>
                         </button>`;
            }

            html += `</div>`;

            if (field.input_type === 'select' && Array.isArray(field.options) && field.options.length > 0) {
                html += `
                <div class="relative custom-combobox-wrapper" id="combobox-wrapper-${fieldDomId}">
                    <input type="text" name="${escapeHtml(keyRaw)}_manual" id="input-manual-${fieldDomId}"
                           placeholder="Ketik ${escapeHtml(field.label)} baru..." oninput="syncManualToHidden('${fieldDomId}', this.value)"
                           class="hidden w-full border border-gray-300 rounded px-2.5 py-1.5 text-xs focus:outline-none focus:border-[#1ab394] font-medium">

                    <div id="select-box-${fieldDomId}">
                        <input type="hidden" name="${escapeHtml(keyRaw)}" id="${fieldDomId}" ${isReq} value="${escapeHtml(val)}">

                        <button type="button" id="btn-select-${fieldDomId}" onclick="toggleCombobox('${fieldDomId}')"
                                class="w-full bg-white border border-gray-300 rounded px-2.5 py-1.5 text-xs text-left flex justify-between items-center focus:outline-none focus:border-[#1ab394] transition-colors cursor-pointer">
                            <span id="label-select-${fieldDomId}" class="font-medium text-gray-700 truncate">
                                ${escapeHtml(val) || ('-- Pilih ' + escapeHtml(field.label) + ' --')}
                            </span>
                            <i class="fa fa-chevron-down text-gray-400 text-[10px] ml-2 transition-transform duration-200" id="arrow-${fieldDomId}"></i>
                        </button>

                        <div id="menu-combobox-${fieldDomId}" class="hidden absolute z-50 left-0 right-0 mt-1 bg-white border border-gray-200 rounded shadow-xl overflow-hidden animate-fadeIn">
                            <div class="p-2 border-b border-gray-100 bg-gray-50 flex items-center gap-1.5">
                                <i class="fa fa-search text-gray-400 text-xs ml-1.5"></i>
                                <input type="text" id="search-input-${fieldDomId}" oninput="filterComboboxOptions('${fieldDomId}', this.value)"
                                       placeholder="Cari ${escapeHtml(field.label)}..." autocomplete="off"
                                       class="w-full bg-transparent border-0 px-2 py-1 text-xs text-gray-700 focus:outline-none font-medium">
                            </div>
                            <ul id="list-options-${fieldDomId}" class="max-h-48 overflow-y-auto m-0 p-1 list-none space-y-0.5 text-xs text-gray-700">`;

                field.options.forEach(opt => {
                    const optStr  = String(opt ?? '').trim();
                    const matched = normalizeKey(val) === normalizeKey(optStr);
                    html += `
                        <li onclick="pilihCombobox('${fieldDomId}', '${escapeHtml(optStr)}', '${escapeHtml(optStr)}')"
                            class="combobox-option px-2.5 py-1.5 rounded hover:bg-emerald-50 hover:text-[#1ab394] cursor-pointer flex justify-between items-center transition select-none ${matched ? 'bg-emerald-50 text-[#1ab394] font-bold' : ''}"
                            data-value="${escapeHtml(optStr)}"
                            data-search="${escapeHtml(optStr.toLowerCase())}">
                            <span>${escapeHtml(optStr)}</span>
                            <i class="fa fa-check text-emerald-600 text-xs ${matched ? '' : 'hidden'} check-icon"></i>
                        </li>`;
                });

                html += `
                                <li class="empty-search-notice p-3 text-center text-gray-400 italic text-xs hidden">Pilihan tidak ditemukan</li>
                            </ul>
                        </div>
                    </div>
                </div>`;
            } else {
                html += `<input type="text"
                            name="${escapeHtml(keyRaw)}"
                            value="${escapeHtml(val)}"
                            ${isReq}
                            placeholder="${escapeHtml(field.placeholder || 'Isi ' + field.label)}..."
                            class="w-full border border-gray-300 rounded px-2.5 py-1.5 text-xs focus:outline-none focus:border-[#1ab394] transition-colors font-medium">`;
            }
            html += `</div>`;
        });

        container.innerHTML = html;
    }

    // ─── HANDLER DEPARTEMEN DINAMIS DENGAN LIVE SEARCH ─────────────
    function handleDeptChange(deptName, targetSubDeptVal = '') {
        const subListWrapper = document.getElementById('list-options-penerima_sub_departemen');
        if (!subListWrapper) return;
        subListWrapper.innerHTML = '<li class="p-3 text-center text-gray-400 italic text-xs"><i class="fa fa-spinner fa-spin"></i> Memuat departemen...</li>';

        if (!targetSubDeptVal) {
            pilihCombobox('penerima_sub_departemen', '', '-- Pilih Departemen --');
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
                        const val     = item.nama_sub_departemen || item;
                        const isMatch = (targetSubDeptVal && normalizeKey(targetSubDeptVal) === normalizeKey(val));
                        if (isMatch) hasMatched = true;

                        const li = document.createElement('li');
                        li.className = `combobox-option px-2.5 py-1.5 rounded hover:bg-emerald-50 hover:text-[#1ab394] cursor-pointer flex justify-between items-center transition select-none ${isMatch ? 'bg-emerald-50 text-[#1ab394] font-bold' : ''}`;
                        li.setAttribute('data-value', val);
                        li.setAttribute('data-search', String(val).toLowerCase());
                        li.onclick = function() { pilihCombobox('penerima_sub_departemen', val, val); };
                        li.innerHTML = `<span>${escapeHtml(val)}</span><i class="fa fa-check text-emerald-600 text-xs ${isMatch ? '' : 'hidden'} check-icon"></i>`;
                        subListWrapper.appendChild(li);
                    });

                    const emptyLi = document.createElement('li');
                    emptyLi.className = 'empty-search-notice p-3 text-center text-gray-400 italic text-xs hidden';
                    emptyLi.textContent = 'Departemen tidak ditemukan';
                    subListWrapper.appendChild(emptyLi);

                    if (targetSubDeptVal && hasMatched) {
                        pilihCombobox('penerima_sub_departemen', targetSubDeptVal, targetSubDeptVal);
                    }
                } else {
                    subListWrapper.innerHTML = '<li class="p-3 text-center text-gray-400 italic text-xs">Tidak ada data departemen untuk divisi ini</li>';
                }
            })
            .catch(() => {
                subListWrapper.innerHTML = '<li class="p-3 text-center text-red-400 italic text-xs">Gagal memuat departemen</li>';
            });
    }

    function toggleCatatanKondisi() {
        const kondisi = document.getElementById('status_kondisi');
        const catatan = document.getElementById('keterangan_dokumentasi');
        const star    = document.getElementById('catatan-required-star');
        const hint    = document.getElementById('catatan-hint');
        if (!kondisi || !catatan) return;

        const wajib = kondisi.value === 'dengan_catatan';

        catatan.required = wajib;
        if (star) star.classList.toggle('hidden', !wajib);
        if (hint) {
            hint.textContent = wajib ? 'Wajib diisi' : 'Opsional';
            hint.classList.toggle('text-red-500', wajib);
            hint.classList.toggle('font-semibold', wajib);
            hint.classList.toggle('text-gray-400', !wajib);
            hint.classList.toggle('italic', !wajib);
        }

        if (!wajib) {
            catatan.classList.remove('!border-red-500', '!bg-red-50/50', 'focus:!border-red-500');
        }
    }

    document.addEventListener('DOMContentLoaded', toggleCatatanKondisi);

    function openModalInputAset(isEdit = false, preserveOldOnValidationError = false) {
        const modal = document.getElementById('modal-input-aset');
        if (!modal) return;

        resetValidationStyles();
        modal.classList.remove('hidden');
        document.body.classList.add('overflow-hidden');

        if (!isEdit) {
            _isEditMode = false;

            if (!preserveOldOnValidationError) {
                const kondisiEl = document.getElementById('status_kondisi');
                if (kondisiEl) kondisiEl.value = 'aman';

                setComboboxValue('brand', '');
                setComboboxValue('kode_qr', '');
                setComboboxValue('pt_pemilik_id', '');
                setComboboxValue('penerima_departemen', '');
                setComboboxValue('penerima_sub_departemen', '');
                setComboboxValue('penerima_lokasi', '');
                setComboboxValue('penerima_ruangan', '');
                setComboboxValue('select-kategori', '');
            } else {
                // Pulihkan pilihan lama saat terjadi error validasi dari server
                const oldDiv = document.getElementById('penerima_departemen')?.value || '';
                const oldSub = document.getElementById('penerima_sub_departemen')?.value || '';
                if (oldDiv) handleDeptChange(oldDiv, oldSub);
            }

            toggleCatatanKondisi();

            const selected = document.getElementById('select-kategori')?.value;
            if (selected) {
                onKategoriChanged(selected, initialOldAttrs || {});
            } else {
                const container = document.getElementById('dynamic-spec-fields');
                if (container) {
                    container.innerHTML = `
                        <div class="col-span-full text-center py-3 text-gray-400 italic text-xs bg-gray-50 border border-dashed border-gray-200 rounded">
                            Silakan pilih kategori perangkat untuk memuat isian spesifikasi.
                        </div>`;
                }
            }
        }
    }

    function closeModalInputAset() {
        const modal = document.getElementById('modal-input-aset');
        if (!modal) return;
        resetValidationStyles();
        document.querySelectorAll('[id^="menu-combobox-"]').forEach(m => m.classList.add('hidden'));
        document.querySelectorAll('.custom-combobox-wrapper').forEach(w => w.classList.remove('z-50'));
        modal.classList.add('hidden');
        document.body.classList.remove('overflow-hidden');
    }

    function generateHostnameAuto() {
        const jenisInput = document.getElementById('select-kategori');
        const kategoriVal = jenisInput ? cleanSpaces(jenisInput.value) : '';

        fetch(`/api/generate-hostname?prefix=${encodeURIComponent(kategoriVal)}`)
            .then(res => res.json())
            .then(data => {
                if (data.success && data.hostname) {
                    const hostInput = document.getElementById('hostname');
                    hostInput.value = data.hostname;
                    hostInput.classList.remove('!border-red-500', '!bg-red-50/50');
                }
            })
            .catch(err => console.error('Hostname generation failed:', err));
    }

    function previewImages(input) {
        const previewContainer = document.getElementById('preview-container');
        previewContainer.innerHTML = '';
        if (!input.files || input.files.length === 0) return;

        Array.from(input.files).forEach((file, index) => {
            if (index >= 5) return;
            const reader = new FileReader();
            reader.onload = function(e) {
                const div = document.createElement('div');
                div.className = 'relative w-20 h-20 border border-gray-200 rounded overflow-hidden shadow-xs';
                div.innerHTML = `
                    <img src="${e.target.result}" class="w-full h-full object-cover">
                    <span class="absolute bottom-0 inset-x-0 bg-black/60 text-white text-[9px] text-center font-mono py-0.5 truncate px-1">
                        Foto #${index + 1}
                    </span>`;
                previewContainer.appendChild(div);
            };
            reader.readAsDataURL(file);
        });
    }

    function triggerKonfirmasiSubmit(tipeAksi) {
        const form = document.getElementById('form-asset-input');

        // Rapikan spasi ganda sebelum validasi & submit
        ['no_aset', 'no_sap', 'hostname', 'nomor_ppa', 'penerima_nama', 'tipe', 'no_edoc_referensi'].forEach(id => {
            const el = document.getElementById(id);
            if (el && el.value) {
                el.value = cleanSpaces(el.value);
            }
        });

        const validasi = validasiHighlightRequired(form);

        if (!validasi.isValid) {
            if (validasi.firstInvalid) {
                validasi.firstInvalid.scrollIntoView({ behavior: 'smooth', block: 'center' });
                validasi.firstInvalid.focus();
            }
            return;
        }

        document.getElementById('form-action-type').value = tipeAksi;

        const titleEl      = document.getElementById('konfirmasi-title');
        const descEl       = document.getElementById('konfirmasi-desc');
        const assignmentId = document.getElementById('assignment_id_input').value;

        titleEl.innerText = assignmentId ? 'Perbarui Data Aset & Alokasi?' : 'Submit Data Aset ke Supervisor?';
        descEl.innerText  = 'Pastikan Nomor Accounting, Nomor SAP, PPA, alokasi penerima, dan spesifikasi sudah sesuai dengan fisik unit.';
        
        document.getElementById('modal-warning-konfirmasi').classList.remove('hidden');
    }

    function tutupModalKonfirmasi() {
        document.getElementById('modal-warning-konfirmasi').classList.add('hidden');
    }

    function eksekusiSubmitForm() {
        tutupModalKonfirmasi();
        // Kunci tombol submit agar tidak terjadi double-submit
        const confirmBtn = document.querySelector('#modal-warning-konfirmasi button[onclick="eksekusiSubmitForm()"]');
        if (confirmBtn) {
            confirmBtn.disabled = true;
            confirmBtn.innerHTML = '<i class="fa fa-spinner fa-spin"></i> Menyimpan...';
        }
        document.getElementById('form-asset-input').submit();
    }

    @if($errors->any())
        document.addEventListener('DOMContentLoaded', () => { openModalInputAset(false, true); });
    @endif

    @if(isset($assignment) && $assignment)
        document.addEventListener('DOMContentLoaded', () => {
            _isEditMode = true;
            currentEditAttributes = initialOldAttrs || {};

            openModalInputAset(true);

            const jenisTersimpan = (initialOldAttrs && initialOldAttrs.jenis) ? initialOldAttrs.jenis : '';
            if (jenisTersimpan) {
                onKategoriChanged(jenisTersimpan, initialOldAttrs);
            }

            const divisiTersimpan = (initialOldAttrs && initialOldAttrs.departemen) ? initialOldAttrs.departemen : '';
            const subTersimpan    = (initialOldAttrs && initialOldAttrs.sub_departemen) ? initialOldAttrs.sub_departemen : '';
            if (divisiTersimpan) {
                handleDeptChange(divisiTersimpan, subTersimpan);
            }
        });
    @endif

    window.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') {
            tutupModalKonfirmasi();
            closeModalInputAset();
        }
    });

    document.addEventListener('click', (e) => {
        if (e.target.id === 'modal-input-aset')          closeModalInputAset();
        if (e.target.id === 'modal-warning-konfirmasi')  tutupModalKonfirmasi();
    });
</script>