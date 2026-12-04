{{-- ═══════════════════════════════════════════════════════════
     1. MODAL HISTORI & ACTIVITY LOG MENYELURUH (SPEK + LOG)
═══════════════════════════════════════════════════════════ --}}
<div id="histori-modal" class="fixed inset-0 bg-black/60 z-[90] flex items-center justify-center hidden backdrop-blur-sm p-4 overflow-y-auto animate-fadeIn">
    <div class="bg-white rounded shadow-2xl w-full max-w-2xl overflow-hidden border border-gray-200 max-h-[92vh] flex flex-col">
        <div class="bg-[#1ab394] px-4 py-3 text-white flex justify-between items-center shrink-0">
            <h4 class="font-bold text-xs uppercase m-0 tracking-wide flex items-center gap-2">
                <i class="fa fa-clock-o"></i> Histori &amp; Ringkasan Perangkat Servis
            </h4>
            <button onclick="bukaTutupModal('histori-modal',false)" class="text-white text-lg font-light bg-transparent border-0 cursor-pointer outline-none">&times;</button>
        </div>

        <div class="p-6 space-y-5 bg-[#f8f8f9] overflow-y-auto flex-1 custom-scroll">
            {{-- IDENTITAS --}}
            <div class="bg-white border border-gray-200 rounded p-4 shadow-3xs">
                <h5 class="text-[11px] font-bold text-[#1ab394] uppercase tracking-wider mb-2.5 pb-1.5 border-b border-gray-100 flex items-center justify-between">
                    <span><i class="fa fa-cube mr-1"></i> Identitas Unit Perangkat</span>
                    <span id="log-status-aset" class="text-[9px] px-2 py-0.5 rounded bg-gray-100 font-mono text-gray-700 font-bold">—</span>
                </h5>
                <div class="grid grid-cols-2 sm:grid-cols-3 gap-2.5 text-[11px] font-mono" id="log-identitas-box"></div>
            </div>

            {{-- SPESIFIKASI --}}
            <div class="bg-white border border-gray-200 rounded p-4 shadow-3xs">
                <h5 class="text-[11px] font-bold text-[#1ab394] uppercase tracking-wider mb-2.5 pb-1.5 border-b border-gray-100 flex items-center gap-1.5">
                    <i class="fa fa-microchip"></i> Spesifikasi Hardware Perangkat
                </h5>
                <div class="grid grid-cols-2 sm:grid-cols-3 gap-2.5 text-[11px]" id="log-spek-lengkap-box"></div>
            </div>

            {{-- LEMBAR PENGERJAAN & CATATAN --}}
            <div class="bg-white border border-gray-200 rounded p-4 shadow-3xs space-y-3">
                <h5 class="text-[11px] font-bold text-[#1ab394] uppercase tracking-wider pb-1.5 border-b border-gray-100 flex items-center justify-between">
                    <span><i class="fa fa-wrench mr-1"></i> Lembar Tindakan Servis</span>
                    <span id="log-status-servis" class="text-[9px] px-2 py-0.5 rounded font-bold uppercase">—</span>
                </h5>
                
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-[11px]">
                    <div>
                        <span class="text-gray-400 block text-[10px] uppercase font-bold">Pemakai &amp; Departemen:</span>
                        <span id="log-pelapor" class="font-bold text-gray-800">—</span>
                    </div>
                    <div>
                        <span class="text-gray-400 block text-[10px] uppercase font-bold">Tiket Woli:</span>
                        <span id="log-woli" class="font-mono font-bold text-amber-800 bg-amber-50 border border-amber-200 px-1.5 py-0.5 rounded inline-block mt-0.5">—</span>
                    </div>
                    <div>
                        <span class="text-gray-400 block text-[10px] uppercase font-bold">Teknisi / Rekanan:</span>
                        <span id="log-teknisi" class="font-bold text-gray-800">—</span>
                    </div>
                    <div>
                        <span class="text-gray-400 block text-[10px] uppercase font-bold">Tenggat Waktu:</span>
                        <span id="log-tenggat" class="font-mono text-gray-700">—</span>
                    </div>
                </div>

                <div>
                    <span class="text-gray-400 block text-[10px] uppercase font-bold mb-0.5">Keluhan Kerusakan:</span>
                    <div id="log-keluhan" class="p-2.5 bg-gray-50 border border-gray-200 rounded text-xs text-gray-700 leading-relaxed font-medium"></div>
                </div>

                <div>
                    <span class="text-gray-400 block text-[10px] uppercase font-bold mb-0.5">Detail Perbaikan Teknis:</span>
                    <div id="log-tindakan" class="p-2.5 bg-emerald-50/70 border border-emerald-200 rounded text-xs text-emerald-950 leading-relaxed font-medium"></div>
                </div>

                <div id="wrap-log-rusak-sebagian" class="hidden">
                    <span class="text-amber-700 block text-[10px] uppercase font-bold mb-0.5 flex items-center gap-1">
                        <i class="fa fa-exclamation-triangle"></i> Detail Kerusakan / Keterbatasan Fungsi:
                    </span>
                    <div id="log-catatan-rusak-sebagian" class="p-2.5 bg-amber-50 border border-amber-200 rounded text-xs text-amber-900 leading-relaxed font-medium"></div>
                </div>

                <div id="wrap-log-checkpoints"></div>
                <div id="wrap-log-foto"></div>
            </div>

            {{-- TIMELINE LOG --}}
            <div class="bg-white border border-gray-200 rounded p-4 shadow-3xs">
                <h5 class="text-[11px] font-bold text-[#1ab394] uppercase tracking-wider mb-3 pb-1.5 border-b border-gray-100 flex items-center gap-1.5">
                    <i class="fa fa-list-ol"></i> Activity Log
                </h5>
                <div class="max-h-[220px] overflow-y-auto pr-1">
                    <ul id="histori-timeline" class="relative border-l-[3px] border-gray-200 list-none p-0 pl-5 my-2 space-y-5 text-xs text-[#676a6c] ml-2"></ul>
                </div>
            </div>
        </div>

        <div class="flex justify-end bg-white px-5 py-3 border-t border-gray-100 shrink-0">
            <button type="button" onclick="bukaTutupModal('histori-modal',false)" class="px-5 py-2 text-xs text-gray-600 bg-white border border-gray-300 rounded cursor-pointer font-bold shadow-sm hover:bg-gray-50 transition">
                Tutup Log
            </button>
        </div>
    </div>
</div>

{{-- ═══════════════════════════════════════════════════════════
     2. MODAL PENUGASAN & UBAH PENUGASAN (SUPERVISOR / ADMIN)
═══════════════════════════════════════════════════════════ --}}
<div id="modal-assign-servis" class="fixed inset-0 z-50 hidden bg-black/60 backdrop-blur-xs flex items-center justify-center p-4 animate-fadeIn">
    <div class="bg-white rounded shadow-2xl w-full max-w-md overflow-hidden border border-gray-200 max-h-[92vh] flex flex-col">
        <div id="assign-modal-header" class="bg-[#1ab394] px-4 py-3 text-white font-bold text-xs uppercase flex justify-between items-center shrink-0">
            <span id="assign-modal-title"><i class="fa fa-user-plus mr-1"></i> Penugasan Servis Perangkat</span>
            <button type="button" onclick="bukaTutupModal('modal-assign-servis',false)" class="text-white text-lg cursor-pointer bg-transparent border-0 outline-none">&times;</button>
        </div>
        <form id="form-assign-servis" method="POST" action="" onsubmit="return konfirmasiSubmitAssign(event)" class="p-5 space-y-4 m-0 text-xs overflow-y-auto flex-1 custom-scroll">
            @csrf
            
            {{-- WARNING BOX SOP PENUGASAN BARU --}}
            <div id="assign-warning-sop" class="bg-amber-50 border border-amber-200 p-2.5 rounded text-amber-800 text-[11px] leading-relaxed flex items-start gap-2">
                <i class="fa fa-warning mt-0.5 text-amber-600 shrink-0"></i>
                <span><b>Perhatian:</b> Penugasan akan otomatis mengubah status aset menjadi <b>Maintenance</b>.</span>
            </div>

            {{-- WARNING BOX KHUSUS UBAH PENUGASAN (RE-ASSIGN) --}}
            <div id="assign-warning-reassign" class="hidden bg-red-50 border-2 border-red-300 p-3 rounded text-red-800 text-[11px] leading-relaxed flex items-start gap-2">
                <i class="fa fa-exclamation-triangle mt-0.5 text-red-600 text-sm shrink-0"></i>
                <div>
                    <strong class="block uppercase text-[10px] tracking-wide text-red-700 mb-0.5">Peringatan Perubahan Penugasan:</strong>
                    <span>Mengubah petugas atau jalur servis akan <b>mereset progres centang checkpoint</b> ke awal, mencatat log perubahan ke audit trail, serta mengirim notifikasi WhatsApp pengalihan ke pihak terkait.</span>
                </div>
            </div>

            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block font-bold text-gray-700 mb-1 uppercase text-[10px]">Jalur Pengerjaan <span class="text-red-500">*</span></label>
                    <select name="jalur_servis" id="assign-jalur" onchange="toggleFormPenugasan()" class="w-full border border-gray-300 rounded px-2.5 py-1.5 font-semibold text-xs focus:outline-none focus:border-[#1ab394]">
                        <option value="internal">Internal IT</option>
                        <option value="vendor">Pihak Ketiga (Vendor)</option>
                    </select>
                </div>
                <div>
                    <label class="block font-bold text-gray-700 mb-1 uppercase text-[10px]">Tenggat Selesai <span class="text-red-500">*</span></label>
                    <input type="date" name="tanggal_tenggat" id="assign-tenggat" required class="w-full border border-gray-300 rounded px-2.5 py-1.5 font-mono text-xs focus:outline-none focus:border-[#1ab394]">
                </div>
            </div>

            <div id="wrap-vendor-name" class="hidden space-y-2">
                <div>
                    <label class="block font-bold text-gray-700 mb-1 uppercase text-[10px]">Nama Rekanan Vendor <span class="text-red-500">*</span></label>
                    <input type="text" name="nama_vendor" id="assign-nama-vendor" placeholder="Contoh: Asus Service Center / PT Vendor IT" class="w-full border border-gray-300 rounded px-3 py-1.5 text-xs focus:outline-none focus:border-purple-500">
                </div>
                <div class="bg-purple-50 border border-purple-200 p-2.5 rounded text-purple-900 text-[11px] flex items-start gap-2">
                    <i class="fa fa-truck mt-0.5 text-purple-600 shrink-0"></i>
                    <span><b>Alur Ringkas Vendor:</b> Tidak memerlukan penugasan anggota tim maupun checklist internal. Saat unit kembali, cukup input kondisi akhir (Aman / Dengan Catatan) serta detail perbaikan dari vendor.</span>
                </div>
            </div>

            <div id="wrap-teknisi-internal" class="space-y-2">
                @if(in_array(strtolower(Auth::user()->role ?? ''), ['supervisor', 'admin']))
                    <label class="flex items-center gap-2 p-2 bg-emerald-50 border border-emerald-200 rounded cursor-pointer select-none">
                        <input type="checkbox" name="is_self_handled" id="assign-self-handled" value="1" onchange="toggleSelfHandled(this.checked)" class="rounded text-[#1ab394]">
                        <span class="font-bold text-emerald-800 text-[11px]">Tangani Langsung Sendiri (Tanpa Assign ke Tim)</span>
                    </label>
                @endif

                <div id="wrap-select-tim">
                    <label class="block font-bold text-gray-700 mb-1 uppercase text-[10px]">Pilih Anggota Tim Lapangan <span class="text-red-500">*</span></label>
                    <select name="assigned_to" id="assign-user-select" class="w-full border border-gray-300 rounded px-2.5 py-1.5 font-semibold text-xs focus:outline-none focus:border-[#1ab394]">
                        <option value="">-- Pilih Anggota Tim --</option>
                        @foreach($timUsers as $user)
                            <option value="{{ $user->id }}">{{ $user->nama ?? $user->name }} (STAFF)</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div>
                <label class="block font-bold text-gray-700 mb-1 uppercase text-[10px]">Nomor Tiket Woli</label>
                <input type="text" name="no_woli" id="assign-woli" placeholder="Opsional" class="w-full border border-gray-300 rounded px-3 py-1.5 font-mono font-bold text-xs focus:outline-none focus:border-amber-500">
            </div>

            <div id="wrap-assign-checkpoints" class="space-y-2 pt-1">
                <div class="flex justify-between items-center">
                    <label class="block font-bold text-gray-700 uppercase text-[10px]">Checkpoints Pengerjaan Wajib</label>
                    <span class="text-[10px] text-gray-400">Pilih / Tambah Master</span>
                </div>

                <div class="relative">
                    <div class="flex gap-1.5">
                        <div class="relative flex-1">
                            <input type="text" id="input-assign-search-cp" autocomplete="off"
                                placeholder="Cari butir checkpoint dari master..."
                                class="w-full border-2 border-emerald-300 rounded px-3 py-1.5 pl-8 text-xs bg-emerald-50/30 focus:bg-white focus:outline-none focus:border-[#1ab394] font-medium text-gray-700">
                            <i class="fa fa-search absolute left-2.5 top-2.5 text-emerald-600 text-[11px]"></i>
                        </div>
                        <button type="button" onclick="simpanKeMasterAssign()"
                            class="px-3 py-1.5 bg-[#1ab394] hover:bg-[#18a689] text-white text-[11px] font-bold rounded cursor-pointer transition shrink-0 border-0">
                            <i class="fa fa-plus"></i> Master
                        </button>
                    </div>

                    <div id="dropdown-assign-cp-templates" class="hidden absolute z-50 left-0 right-0 top-full mt-1 bg-white border border-gray-200 rounded shadow-xl max-h-48 overflow-y-auto divide-y divide-gray-100 custom-scroll"></div>
                </div>

                <div id="wrapper-assign-cp-inputs" class="space-y-1.5 pt-1">
                    <div class="flex gap-1.5">
                        <input type="text" name="checkpoints[]" value="Diagnosis Komponen &amp; Kerusakan Fisik" required class="w-full border border-gray-300 rounded p-1.5 text-xs focus:outline-none focus:border-[#1ab394]">
                        <button type="button" onclick="hapusCpAssign(this)" class="text-red-400 hover:text-red-600 font-bold px-2 bg-transparent border-0 cursor-pointer text-base leading-none">&times;</button>
                    </div>
                    <div class="flex gap-1.5">
                        <input type="text" name="checkpoints[]" value="Tindakan Servis / Penggantian Part" required class="w-full border border-gray-300 rounded p-1.5 text-xs focus:outline-none focus:border-[#1ab394]">
                        <button type="button" onclick="hapusCpAssign(this)" class="text-red-400 hover:text-red-600 font-bold px-2 bg-transparent border-0 cursor-pointer text-base leading-none">&times;</button>
                    </div>
                    <div class="flex gap-1.5">
                        <input type="text" name="checkpoints[]" value="Running Test &amp; QC Sistem" required class="w-full border border-gray-300 rounded p-1.5 text-xs focus:outline-none focus:border-[#1ab394]">
                        <button type="button" onclick="hapusCpAssign(this)" class="text-red-400 hover:text-red-600 font-bold px-2 bg-transparent border-0 cursor-pointer text-base leading-none">&times;</button>
                    </div>
                </div>

                <button type="button" onclick="tambahBarisKosongAssign()" class="text-[10px] text-blue-600 font-bold hover:underline bg-transparent border-0 cursor-pointer p-0 mt-1">
                    + Tambah Baris Kosong
                </button>
            </div>

            <div class="pt-2 border-t border-gray-100 flex justify-end gap-2 shrink-0">
                <button type="button" onclick="bukaTutupModal('modal-assign-servis',false)" class="px-3.5 py-1.5 bg-white border border-gray-300 rounded font-semibold text-gray-600 cursor-pointer hover:bg-gray-100 transition shadow-3xs">Batal</button>
                <button type="submit" id="btn-submit-assign" class="px-4 py-1.5 bg-[#1ab394] hover:bg-[#18a689] text-white rounded font-bold cursor-pointer transition shadow-xs border-0">Simpan &amp; Proses</button>
            </div>
        </form>
    </div>
</div>

{{-- ═══════════════════════════════════════════════════════════
     3. MODAL INPUT HASIL & TINDAKAN KERJA (INTERNAL & VENDOR)
═══════════════════════════════════════════════════════════ --}}
<div id="modal-submit-hasil" class="fixed inset-0 z-50 hidden bg-black/60 backdrop-blur-xs flex items-center justify-center p-4 animate-fadeIn">
    <div class="bg-white rounded shadow-2xl w-full max-w-lg overflow-hidden border border-gray-200 max-h-[92vh] flex flex-col">
        <div id="submit-hasil-header" class="bg-indigo-600 px-4 py-3 text-white font-bold text-xs uppercase flex justify-between items-center shrink-0">
            <span id="submit-hasil-title"><i class="fa fa-wrench mr-1"></i> Laporan Tindakan &amp; Hasil Servis</span>
            <button type="button" onclick="bukaTutupModal('modal-submit-hasil',false)" class="text-white text-lg cursor-pointer bg-transparent border-0 outline-none">&times;</button>
        </div>
        <form id="form-submit-hasil" method="POST" action="" enctype="multipart/form-data" onsubmit="return konfirmasiSubmitHasil(event)" class="p-5 space-y-4 m-0 text-xs bg-white overflow-y-auto flex-1 custom-scroll">
            @csrf

            {{-- BANNER KHUSUS VENDOR --}}
            <div id="banner-info-vendor-hasil" class="hidden bg-purple-50 border border-purple-200 p-2.5 rounded text-purple-900 text-[11px] leading-relaxed flex items-start gap-2">
                <i class="fa fa-truck mt-0.5 text-purple-600 shrink-0"></i>
                <div>
                    <strong class="block uppercase text-[10px] text-purple-800">Unit Kembali dari Vendor: <span id="hasil-nama-vendor">—</span></strong>
                    <span>Tentukan apakah kondisi unit sudah <b>Aman</b> atau masih ada catatan kerusakan, lalu isi detail perbaikan dari vendor.</span>
                </div>
            </div>

            {{-- WARNING BOX TINDAKAN INTERNAL --}}
            <div id="banner-info-internal-hasil" class="bg-indigo-50 border border-indigo-200 p-2.5 rounded text-indigo-900 text-[11px] leading-relaxed flex items-start gap-2">
                <i class="fa fa-info-circle mt-0.5 text-indigo-600 shrink-0"></i>
                <span><b>Perhatian:</b> Pastikan rincian diagnosis dan hasil akhir kondisi perangkat sesuai pengecekan fisik. Laporan dari Tim akan diteruskan ke Supervisor untuk verifikasi final.</span>
            </div>
            
            <div id="wrap-submit-checkpoints">
                <label class="block font-bold text-gray-700 mb-1 uppercase text-[10px]">Checklist Pekerjaan yang Telah Dilakukan</label>
                <div id="box-centang-cp" class="bg-gray-50 border border-gray-200 rounded p-2.5 space-y-1.5 max-h-36 overflow-y-auto"></div>
            </div>

            <div>
                <label class="block font-bold text-gray-700 mb-1 uppercase text-[10px]">Kondisi Akhir Perangkat <span class="text-red-500">*</span></label>
                <select name="status_akhir_barang" id="submit-status-akhir" onchange="toggleCatatanRusakSebagian(this.value)" required class="w-full border border-gray-300 rounded px-2.5 py-1.5 font-bold text-xs">
                    <option value="berhasil_diperbaiki">✅ Aman (Unit Normal &amp; Siap Pakai)</option>
                    <option value="rusak_sebagian">⚠️ Dengan Catatan / Rusak Sebagian (Berfungsi Terbatas)</option>
                    <option value="rusak_total">❌ Rusak Total (Tidak Dapat Diperbaiki / Mati Total)</option>
                </select>
            </div>

            {{-- WARNING KHUSUS RUSAK TOTAL --}}
            <div id="wrap-warning-rusak-total" class="hidden bg-red-50 border-2 border-red-300 p-2.5 rounded text-red-800 text-[11px] leading-relaxed flex items-start gap-2">
                <i class="fa fa-exclamation-triangle mt-0.5 text-red-600 shrink-0"></i>
                <span><b>Peringatan Vonis Rusak Total:</b> Jika disetujui, status aset akan berubah menjadi <b>Rusak Total</b> dan unit perlu ditarik ke Storage TS untuk proses disposisi/liquidated.</span>
            </div>

            <div id="wrap-catatan-rusak-sebagian" class="hidden">
                <div class="bg-amber-50 border border-amber-200 p-2.5 rounded text-amber-800 text-[11px] leading-relaxed mb-2 flex items-start gap-2">
                    <i class="fa fa-warning mt-0.5 text-amber-600 shrink-0"></i>
                    <span>Tuliskan rincian kerusakan atau keterbatasan fungsi yang masih ada pada unit.</span>
                </div>
                <label class="block font-bold text-amber-700 mb-1 uppercase text-[10px]">
                    Detail Kerusakan (jika ada) <span class="text-red-500">*</span>
                </label>
                <textarea name="catatan_rusak_sebagian" id="input-catatan-rusak-sebagian" rows="2"
                    placeholder="Contoh: Port USB kanan mati, baterai drop (wajib colok adaptor), atau alasan tidak bisa diperbaiki..."
                    class="w-full border-2 border-amber-300 bg-amber-50/40 rounded p-2 leading-relaxed focus:bg-white focus:outline-none focus:border-amber-500 text-xs"></textarea>
            </div>

            <div>
                <label id="label-tindakan-perbaikan" class="block font-bold text-gray-700 mb-1 uppercase text-[10px]">Detail Perbaikan <span class="text-red-500">*</span></label>
                <textarea name="tindakan_perbaikan" id="input-tindakan-perbaikan" rows="3" required placeholder="Jelaskan detail perbaikan / penggantian komponen yang dilakukan..." class="w-full border border-gray-300 rounded p-2 leading-relaxed"></textarea>
            </div>
            <div>
                <label class="block font-bold text-gray-700 mb-1 uppercase text-[10px]">Foto Bukti / Nota Servis</label>
                <input type="file" name="foto_bukti[]" multiple accept="image/*" class="w-full border border-gray-300 rounded p-1.5 text-xs bg-white cursor-pointer">
            </div>
            <div class="pt-2 border-t border-gray-100 flex justify-end gap-2 shrink-0">
                <button type="button" onclick="bukaTutupModal('modal-submit-hasil',false)" class="px-3.5 py-1.5 bg-white border border-gray-300 rounded font-semibold text-gray-600 cursor-pointer hover:bg-gray-100 transition shadow-3xs">Batal</button>
                <button type="submit" id="btn-submit-hasil-kerja" class="px-4 py-1.5 bg-indigo-600 hover:bg-indigo-700 text-white rounded font-bold cursor-pointer transition shadow-xs border-0">Kirim Laporan Servis</button>
            </div>
        </form>
    </div>
</div>

{{-- ═══════════════════════════════════════════════════════════
     4. MODAL VERIFIKASI FINAL (SUPERVISOR)
═══════════════════════════════════════════════════════════ --}}
<div id="modal-verifikasi-servis" class="fixed inset-0 z-50 hidden bg-black/60 backdrop-blur-xs flex items-center justify-center p-4 animate-fadeIn">
    <div class="bg-white rounded shadow-2xl w-full max-w-md overflow-hidden border border-gray-200 max-h-[92vh] flex flex-col">
        <div class="bg-amber-500 px-4 py-3 text-white font-bold text-xs uppercase flex justify-between items-center shrink-0">
            <span><i class="fa fa-gavel mr-1"></i> Verifikasi Final Perbaikan Servis</span>
            <button type="button" onclick="bukaTutupModal('modal-verifikasi-servis',false)" class="text-white text-lg cursor-pointer bg-transparent border-0 outline-none">&times;</button>
        </div>
        <form id="form-verifikasi-servis" method="POST" action="" onsubmit="return konfirmasiSubmitVerif(event)" class="p-5 space-y-3.5 m-0 text-xs bg-white overflow-y-auto flex-1 custom-scroll">
            @csrf

            {{-- WARNING BOX VERIFIKASI --}}
            <div class="bg-amber-50 border border-amber-300 p-2.5 rounded text-amber-900 text-[11px] leading-relaxed flex items-start gap-2">
                <i class="fa fa-exclamation-triangle mt-0.5 text-amber-600 shrink-0"></i>
                <span><b>Peringatan Verifikasi:</b> Persetujuan (ACC) akan menutup tiket servis, memperbarui status unit aset, serta mengirim notifikasi WhatsApp otomatis ke pemohon dan teknisi.</span>
            </div>

            <div class="bg-gray-50 p-3 rounded border border-gray-200 space-y-1.5 text-gray-700 font-mono text-[11px]">
                <div>Perangkat: <b id="verif-no-aset" class="text-gray-900 font-sans">—</b></div>
                <div>Penanganan: <b id="verif-teknisi" class="text-gray-900 font-sans">—</b></div>
                <div>Kondisi Akhir: <b id="verif-vonis" class="text-emerald-700 font-sans uppercase font-bold">—</b></div>
                <div id="verif-box-rusak-sebagian" class="hidden text-amber-700 bg-amber-50 p-2 rounded border border-amber-200 text-[11px] font-sans">
                    <span class="font-bold block"><i class="fa fa-exclamation-circle"></i> Detail Kerusakan:</span>
                    <span id="verif-catatan-rusak-sebagian" class="italic font-medium"></span>
                </div>
                <div class="font-sans">Detail Perbaikan: <span id="verif-tindakan" class="italic text-gray-600">—</span></div>
            </div>

            <div id="verif-box-foto" class="flex gap-2 overflow-x-auto py-1"></div>

            <div>
                <label class="block font-bold text-gray-700 mb-1 uppercase text-[10px]">Keputusan Verifikasi <span class="text-red-500">*</span></label>
                <div class="grid grid-cols-2 gap-2">
                    <label class="border border-emerald-300 bg-emerald-50/50 p-2.5 rounded flex items-center gap-2 cursor-pointer font-bold text-emerald-800">
                        <input type="radio" name="keputusan" value="acc" checked onchange="toggleCatatanRevisi(false)"> Setujui (ACC)
                    </label>
                    <label class="border border-red-300 bg-red-50/50 p-2.5 rounded flex items-center gap-2 cursor-pointer font-bold text-red-700">
                        <input type="radio" name="keputusan" value="reject" onchange="toggleCatatanRevisi(true)"> Tolak (Revisi)
                    </label>
                </div>
            </div>

            <div id="wrap-catatan-revisi" class="hidden">
                <label class="block font-bold text-red-600 mb-1 uppercase text-[10px]">Instruksi Revisi Kepada Teknisi <span class="text-red-500">*</span></label>
                <textarea name="catatan" id="input-catatan-revisi" rows="2" placeholder="Tuliskan catatan detail revisi yang perlu diperbaiki ulang..." class="w-full border border-red-300 rounded p-2 text-xs focus:outline-none focus:border-red-500"></textarea>
            </div>

            <div class="pt-2 border-t border-gray-100 flex justify-end gap-2 shrink-0">
                <button type="button" onclick="bukaTutupModal('modal-verifikasi-servis',false)" class="px-3.5 py-1.5 bg-white border border-gray-300 rounded font-semibold text-gray-600 cursor-pointer hover:bg-gray-100 transition shadow-3xs">Batal</button>
                <button type="submit" class="px-4 py-1.5 bg-amber-500 hover:bg-amber-600 text-white rounded font-bold cursor-pointer transition shadow-xs border-0">Kirim Keputusan</button>
            </div>
        </form>
    </div>
</div>

{{-- ═══════════════════════════════════════════════════════════
     5. MODAL INPUT SERVIS MANDIRI (INTERNAL & VENDOR)
═══════════════════════════════════════════════════════════ --}}
<div id="modal-input-mandiri" class="fixed inset-0 z-50 hidden bg-black/60 backdrop-blur-xs flex items-center justify-center p-4 animate-fadeIn">
    <div class="bg-white rounded shadow-2xl w-full max-w-2xl overflow-hidden border border-gray-200 max-h-[92vh] flex flex-col">
        <div class="bg-[#1ab394] px-5 py-3.5 text-white font-bold text-xs uppercase flex justify-between items-center shrink-0">
            <span class="flex items-center gap-2"><i class="fa fa-wrench"></i> Formulir Servis Mandiri (Internal / Vendor)</span>
            <button type="button" onclick="bukaTutupModal('modal-input-mandiri',false)" class="text-white text-lg cursor-pointer bg-transparent border-0 outline-none">&times;</button>
        </div>

        <form id="form-servis-mandiri" action="{{ route('servis.store-mandiri') }}" method="POST" class="p-6 space-y-5 m-0 text-xs overflow-y-auto flex-1 custom-scroll bg-white" novalidate>
            @csrf

            <div id="mandiri-alert-error" class="hidden bg-red-50 border-2 border-red-300 text-red-700 p-3 rounded text-xs font-semibold flex items-center gap-2 animate-fadeIn">
                <i class="fa fa-exclamation-triangle text-base text-red-500 shrink-0"></i>
                <span id="mandiri-alert-msg">Mohon lengkapi semua kolom yang bertanda merah!</span>
            </div>

            {{-- 1. IDENTIFIKASI PERANGKAT --}}
            <div class="space-y-3">
                <div class="flex items-center justify-between border-b border-gray-100 pb-2">
                    <label class="block text-xs font-bold text-gray-800 uppercase tracking-wide flex items-center gap-1.5">
                        <span class="w-5 h-5 rounded-full bg-emerald-100 text-[#1ab394] flex items-center justify-center text-[11px] font-extrabold">1</span>
                        Identifikasi Unit Perangkat <span class="text-red-500">*</span>
                    </label>
                    <span class="text-[10px] text-gray-400 font-medium">Berdasarkan Nomor IT, Accounting, atau SAP</span>
                </div>

                <div class="relative" id="wrap-mandiri-search-device">
                    <div class="relative">
                        <input type="text" id="mandiri-input-search" autocomplete="off"
                            placeholder="Ketik Nomor IT (QR/RFID), No. Accounting, atau Nomor SAP..."
                            class="w-full border-2 border-gray-200 rounded px-4 py-2 text-xs focus:outline-none focus:border-[#1ab394] pl-9 bg-gray-50/50 focus:bg-white transition shadow-2xs font-mono">
                        <i class="fa fa-barcode absolute left-3.5 top-3 text-gray-400 text-xs"></i>
                        <span id="mandiri-spinner-search" class="hidden absolute right-3.5 top-2.5 text-[#1ab394] text-xs"><i class="fa fa-spinner fa-spin"></i></span>
                    </div>
                    <div id="mandiri-hasil-search-box" class="hidden absolute left-0 right-0 top-full mt-1.5 border border-gray-200 rounded shadow-xl max-h-64 overflow-y-auto divide-y divide-gray-100 bg-white custom-scroll z-50"></div>
                </div>

                <input type="hidden" name="aset_id" id="mandiri-selected-aset-id">
                
                {{-- PREVIEW CARD UNIT TERPILIH + SPESIFIKASI --}}
                <div id="mandiri-preview-aset-terpilih" class="hidden bg-emerald-50/30 border-2 border-[#1ab394] rounded p-4 shadow-sm transition animate-fadeIn space-y-3">
                    <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-3 border-b border-emerald-100 pb-3">
                        <div class="flex items-center gap-3">
                            <div class="w-12 h-12 rounded bg-white border border-emerald-200 flex items-center justify-center text-xl text-[#1ab394] overflow-hidden shadow-2xs shrink-0">
                                <img id="mandiri-prev-foto-unit" src="" class="w-full h-full object-cover hidden" alt="Foto Unit">
                                <i id="mandiri-prev-icon-unit" class="fa fa-desktop"></i>
                            </div>
                            <div>
                                <div class="flex items-center gap-2">
                                    <span id="mandiri-prev-kategori" class="bg-emerald-100 text-emerald-800 font-bold font-mono text-[9px] px-2 py-0.5 rounded">LAPTOP / PC</span>
                                    <span id="mandiri-prev-pt" class="bg-gray-100 text-gray-700 font-semibold text-[10px] px-2 py-0.5 rounded border border-gray-200">PT Wismilak</span>
                                </div>
                                <h3 id="mandiri-prev-nama-barang" class="text-sm font-extrabold text-gray-800 mt-0.5 m-0">—</h3>
                            </div>
                        </div>
                        <button type="button" onclick="batalkanPilihanMandiriAset()" class="text-red-500 hover:text-red-700 text-xs font-bold px-3 py-1.5 bg-white border border-red-200 hover:border-red-400 rounded cursor-pointer transition shadow-2xs flex items-center gap-1">
                            <i class="fa fa-refresh"></i> Ganti Perangkat
                        </button>
                    </div>

                    {{-- Baris Nomor Administrasi --}}
                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-2.5">
                        <div class="bg-white p-2.5 rounded border border-gray-200 shadow-3xs">
                            <span class="text-[9px] text-gray-400 uppercase font-bold block mb-0.5">Nomor IT (RFID/QR)</span>
                            <span id="mandiri-prev-rfid" class="text-xs font-mono font-bold text-emerald-700 truncate block">—</span>
                        </div>
                        <div class="bg-white p-2.5 rounded border border-gray-200 shadow-3xs">
                            <span class="text-[9px] text-gray-400 uppercase font-bold block mb-0.5">No. Accounting</span>
                            <span id="mandiri-prev-no-aset" class="text-xs font-mono font-bold text-gray-800 truncate block">—</span>
                        </div>
                        <div class="bg-white p-2.5 rounded border border-gray-200 shadow-3xs">
                            <span class="text-[9px] text-gray-400 uppercase font-bold block mb-0.5">Nomor SAP</span>
                            <span id="mandiri-prev-no-sap" class="text-xs font-mono font-bold text-gray-800 truncate block">—</span>
                        </div>
                        <div class="bg-white p-2.5 rounded border border-gray-200 shadow-3xs">
                            <span class="text-[9px] text-gray-400 uppercase font-bold block mb-0.5">Hostname</span>
                            <span id="mandiri-prev-hostname" class="text-xs font-mono font-black text-gray-800 truncate block">—</span>
                        </div>
                    </div>

                    {{-- Baris Render Spesifikasi Hardware --}}
                    <div class="bg-white border border-emerald-100 rounded p-2.5 space-y-1 font-mono text-[11px]">
                        <span class="font-bold text-emerald-800 text-[10px] block uppercase font-sans border-b border-gray-100 pb-1">
                            <i class="fa fa-sliders text-[#1ab394] mr-1"></i> Spesifikasi Perangkat:
                        </span>
                        <div class="grid grid-cols-2 sm:grid-cols-4 gap-2 text-gray-700 pt-0.5" id="mandiri-prev-spek-box">
                            <div><span class="text-[9px] text-gray-400 uppercase font-sans block">Processor:</span> <b id="mandiri-prev-proc" class="text-gray-900">—</b></div>
                            <div><span class="text-[9px] text-gray-400 uppercase font-sans block">RAM:</span> <b id="mandiri-prev-ram" class="text-gray-900">—</b></div>
                            <div><span class="text-[9px] text-gray-400 uppercase font-sans block">Storage:</span> <b id="mandiri-prev-storage" class="text-gray-900">—</b></div>
                            <div><span class="text-[9px] text-gray-400 uppercase font-sans block">OS:</span> <b id="mandiri-prev-os" class="text-gray-900">—</b></div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- 2. DATA PEMEGANG, SUB DEPARTEMEN & RUANGAN --}}
            <div class="space-y-3">
                <div class="border-b border-gray-100 pb-2 flex justify-between items-center">
                    <label class="block text-xs font-bold text-gray-800 uppercase tracking-wide flex items-center gap-1.5">
                        <span class="w-5 h-5 rounded-full bg-emerald-100 text-[#1ab394] flex items-center justify-center text-[11px] font-extrabold">2</span>
                        Data Pemegang &amp; Lokasi Unit Terdistribusi
                    </label>
                    <span class="text-[10px] text-emerald-700 font-bold bg-emerald-50 border border-emerald-200 px-2 py-0.5 rounded flex items-center gap-1">
                        <i class="fa fa-lock"></i> Terkunci Otomatis dari Aset
                    </span>
                </div>

                <input type="hidden" name="sub_departemen" id="mandiri-f-subdept-hidden">
                <input type="hidden" name="ruangan" id="mandiri-f-ruangan-hidden">

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-bold text-gray-700 mb-1">
                            Nama Pemakai / Penanggung Jawab Unit <span class="text-red-500">*</span>
                        </label>
                        <input type="text" name="nama_pelapor" id="mandiri-f-nama" readonly required
                            placeholder="Otomatis terisi saat unit dipilih..."
                            class="w-full border-2 border-gray-200 rounded px-3 py-1.5 text-xs bg-gray-100 font-bold text-gray-800 cursor-not-allowed select-none shadow-inner focus:outline-none">
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-gray-700 mb-1">
                            No. WhatsApp / Telepon Pelapor <span class="text-gray-400 font-normal">(opsional)</span>
                        </label>
                        <input type="text" name="kontak_pelapor" id="mandiri-f-kontak" placeholder="Contoh: 0812xxxxxxxx"
                            class="w-full border-2 border-gray-200 rounded px-3 py-1.5 text-xs focus:outline-none focus:border-[#1ab394] bg-white font-mono text-gray-800 shadow-2xs">
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-gray-700 mb-1">
                            Departemen &amp; Sub Departemen <span class="text-red-500">*</span>
                        </label>
                        <input type="text" name="departemen_pelapor" id="mandiri-f-dept" readonly required
                            placeholder="Otomatis terisi saat unit dipilih..."
                            class="w-full border-2 border-gray-200 rounded px-3 py-1.5 text-xs bg-gray-100 font-bold text-gray-800 cursor-not-allowed select-none shadow-inner focus:outline-none">
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-gray-700 mb-1">
                            Lokasi &amp; Ruangan Penempatan <span class="text-red-500">*</span>
                        </label>
                        <input type="text" name="lokasi_ruang" id="mandiri-f-lokasi-ruang" readonly required
                            placeholder="Otomatis terisi saat unit dipilih..."
                            class="w-full border-2 border-gray-200 rounded px-3 py-1.5 text-xs bg-gray-100 font-bold text-gray-800 cursor-not-allowed select-none shadow-inner focus:outline-none">
                    </div>

                    <div class="sm:col-span-2">
                        <label class="block text-xs font-bold text-gray-700 mb-1 flex items-center justify-between">
                            <span><i class="fa fa-ticket text-amber-600 mr-1"></i> Nomor Tiket Woli <span class="text-gray-400 font-normal lowercase">(opsional)</span></span>
                            <span class="text-[9px] font-mono text-amber-700 bg-amber-50 border border-amber-200 px-1.5 py-0.5 rounded">Aplikasi Woli</span>
                        </label>
                        <input type="text" name="no_woli" id="mandiri-f-woli" placeholder="Contoh: WOLI-2026-09-0012"
                            class="w-full border-2 border-gray-200 rounded px-3 py-1.5 text-xs focus:outline-none focus:border-amber-500 bg-white font-mono font-bold text-gray-800 shadow-2xs">
                    </div>
                </div>
            </div>

            {{-- 3. KELUHAN & JALUR PENUGASAN --}}
            <div class="space-y-3">
                <div class="border-b border-gray-100 pb-2">
                    <label class="block text-xs font-bold text-gray-800 uppercase tracking-wide flex items-center gap-1.5">
                        <span class="w-5 h-5 rounded-full bg-emerald-100 text-[#1ab394] flex items-center justify-center text-[11px] font-extrabold">3</span>
                        Detail Kerusakan &amp; Jalur Penanganan <span class="text-red-500">*</span>
                    </label>
                </div>

                <div>
                    <label class="block text-xs font-bold text-gray-700 mb-1">Deskripsi Kerusakan / Kendala Unit <span class="text-red-500">*</span></label>
                    <textarea name="keluhan" id="mandiri-f-keluhan" rows="3"
                        placeholder="Contoh: Layar bergaris biru, laptop mendadak mati saat render, fan bunyi kasar..."
                        class="w-full border-2 border-gray-200 rounded p-2 text-xs focus:outline-none focus:border-[#1ab394] leading-relaxed shadow-2xs"></textarea>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block font-bold text-gray-700 mb-1 uppercase text-[10px]">Jalur Pengerjaan <span class="text-red-500">*</span></label>
                        <select name="jalur_servis" id="mandiri-f-jalur" onchange="toggleMandiriJalur(this.value)"
                            class="w-full border-2 border-gray-200 rounded px-2.5 py-1.5 font-semibold text-xs focus:outline-none focus:border-[#1ab394]">
                            <option value="internal">Internal IT</option>
                            <option value="vendor">Pihak Ketiga (Vendor)</option>
                        </select>
                    </div>
                    <div>
                        <label class="block font-bold text-gray-700 mb-1 uppercase text-[10px]">Tenggat Selesai <span class="text-red-500">*</span></label>
                        <input type="date" name="tanggal_tenggat" id="mandiri-f-tenggat" required
                            class="w-full border-2 border-gray-200 rounded px-2.5 py-1.5 font-mono text-xs focus:outline-none focus:border-[#1ab394]">
                    </div>
                </div>

                <div id="mandiri-wrap-vendor" class="hidden space-y-2">
                    <div>
                        <label class="block font-bold text-gray-700 mb-1 uppercase text-[10px]">Nama Rekanan Vendor <span class="text-red-500">*</span></label>
                        <input type="text" name="nama_vendor" id="mandiri-f-vendor" placeholder="Contoh: Asus Service Center / PT Mitra Vendor"
                            class="w-full border-2 border-gray-200 rounded px-3 py-1.5 text-xs focus:outline-none focus:border-purple-500">
                    </div>
                    <div class="bg-purple-50 border border-purple-200 p-2.5 rounded text-purple-900 text-[11px] flex items-start gap-2">
                        <i class="fa fa-truck mt-0.5 text-purple-600 shrink-0"></i>
                        <span><b>Jalur Vendor Sederhana:</b> Tidak menggunakan checklist pengerjaan internal. Setelah unit kembali dari vendor, silakan klik <b>Input Hasil Vendor</b> untuk mencatat kondisi akhir (Aman / Dengan Catatan) dan detail perbaikan.</span>
                    </div>
                </div>

                <div id="mandiri-wrap-teknisi" class="space-y-3 pt-1">
                    @php
                        $userRole = strtolower(Auth::user()->role ?? 'tim');
                        $isSpvOrAdmin = in_array($userRole, ['supervisor', 'admin']);
                    @endphp

                    @if($isSpvOrAdmin)
                        <label class="flex items-center gap-2 p-2.5 bg-emerald-50 border border-emerald-200 rounded cursor-pointer select-none">
                            <input type="checkbox" name="is_self_handled" id="mandiri-self-handled" value="1" onchange="toggleMandiriSelfHandled(this.checked)" class="rounded text-[#1ab394]">
                            <span class="font-bold text-emerald-800 text-xs">Selesaikan Langsung oleh Supervisor (Tanpa Penugasan ke Tim)</span>
                        </label>

                        <div id="mandiri-wrap-select-tim">
                            <label class="block font-bold text-gray-700 mb-1 uppercase text-[10px]">Tugaskan Kepada Teknisi Tim <span class="text-red-500">*</span></label>
                            <select name="assigned_to" id="mandiri-f-assigned"
                                class="w-full border-2 border-gray-200 rounded px-2.5 py-1.5 font-semibold text-xs focus:outline-none focus:border-[#1ab394]">
                                <option value="">-- Pilih Anggota Tim --</option>
                                @foreach($timUsers as $u)
                                    <option value="{{ $u->id }}">{{ $u->nama ?? $u->name }} (STAFF)</option>
                                @endforeach
                            </select>
                        </div>
                    @else
                        <input type="hidden" name="assigned_to" id="mandiri-f-assigned" value="{{ Auth::id() }}">
                        <div class="p-2.5 bg-blue-50/70 border border-blue-200 rounded text-xs text-blue-900 flex items-center gap-2">
                            <i class="fa fa-user-circle text-blue-600 text-sm shrink-0"></i>
                            <div>
                                <span class="text-[10px] text-blue-600 font-bold block uppercase">Teknisi Pelaksana:</span>
                                <b>{{ Auth::user()->nama ?? Auth::user()->name }}</b> (Dikerjakan Mandiri oleh Anda)
                            </div>
                        </div>
                    @endif
                </div>
            </div>

            {{-- 4. CHECKPOINTS --}}
            <div class="space-y-2 pt-1" id="mandiri-wrap-checkpoints">
                <div class="flex justify-between items-center">
                    <label class="block text-xs font-bold text-gray-800 uppercase tracking-wide flex items-center gap-1.5">
                        <span class="w-5 h-5 rounded-full bg-emerald-100 text-[#1ab394] flex items-center justify-center text-[11px] font-extrabold">4</span>
                        Checkpoints Pengerjaan Servis
                    </label>
                    <span class="text-[10px] text-gray-400">Pilih dari master atau simpan butir baru</span>
                </div>

                <div class="relative">
                    <div class="flex gap-1.5">
                        <div class="relative flex-1">
                            <input type="text" id="input-search-cp" autocomplete="off"
                                placeholder="Ketik butir checkpoint untuk mencari atau menambah baru..."
                                class="w-full border-2 border-emerald-300 rounded px-3 py-1.5 pl-8 text-xs bg-emerald-50/30 focus:bg-white focus:outline-none focus:border-[#1ab394] font-medium text-gray-700">
                            <i class="fa fa-search absolute left-2.5 top-2.5 text-emerald-600 text-[11px]"></i>
                        </div>
                        <button type="button" onclick="simpanKeMasterDanPilih()"
                            class="px-3 py-1.5 bg-[#1ab394] hover:bg-[#18a689] text-white text-xs font-bold rounded cursor-pointer transition flex items-center gap-1 shrink-0 border-0">
                            <i class="fa fa-plus"></i> Tambah Master
                        </button>
                    </div>
                    <div id="dropdown-cp-templates" class="hidden absolute z-50 left-0 right-0 top-full mt-1 bg-white border border-gray-200 rounded shadow-xl max-h-52 overflow-y-auto divide-y divide-gray-100 custom-scroll"></div>
                </div>

                <div id="mandiri-wrapper-cp" class="space-y-1.5 pt-1">
                    <div class="flex gap-1.5">
                        <input type="text" name="checkpoints[]" value="Diagnosis Komponen &amp; Kerusakan Fisik"
                            class="w-full border-2 border-gray-200 rounded px-3 py-1.5 text-xs focus:outline-none focus:border-[#1ab394]">
                        <button type="button" onclick="hapusCpDariTiket(this)" class="text-red-400 hover:text-red-600 font-bold px-2 bg-transparent border-0 cursor-pointer text-base leading-none shrink-0">&times;</button>
                    </div>
                    <div class="flex gap-1.5">
                        <input type="text" name="checkpoints[]" value="Tindakan Servis / Penggantian Part"
                            class="w-full border-2 border-gray-200 rounded px-3 py-1.5 text-xs focus:outline-none focus:border-[#1ab394]">
                        <button type="button" onclick="hapusCpDariTiket(this)" class="text-red-400 hover:text-red-600 font-bold px-2 bg-transparent border-0 cursor-pointer text-base leading-none shrink-0">&times;</button>
                    </div>
                    <div class="flex gap-1.5">
                        <input type="text" name="checkpoints[]" value="Running Test &amp; QC Sistem"
                            class="w-full border-2 border-gray-200 rounded px-3 py-1.5 text-xs focus:outline-none focus:border-[#1ab394]">
                        <button type="button" onclick="hapusCpDariTiket(this)" class="text-red-400 hover:text-red-600 font-bold px-2 bg-transparent border-0 cursor-pointer text-base leading-none shrink-0">&times;</button>
                    </div>
                </div>
            </div>

            <div class="pt-3 border-t border-gray-100 flex justify-end gap-2">
                <button type="button" onclick="bukaTutupModal('modal-input-mandiri',false)" class="px-4 py-2 bg-white border border-gray-300 rounded font-semibold text-gray-600 cursor-pointer hover:bg-gray-100 transition shadow-3xs">
                    Batal
                </button>
                <button type="button" onclick="mulaiValidasiMandiriAlur()" class="px-5 py-2 bg-[#1ab394] hover:bg-[#18a689] text-white rounded font-bold cursor-pointer transition shadow-xs flex items-center gap-1.5 border-0">
                    <i class="fa fa-paper-plane"></i> Daftarkan &amp; Mulai Servis
                </button>
            </div>
        </form>
    </div>
</div>

{{-- ═══════════════════════════════════════════════════════════
     6. MODAL KONFIRMASI & WARNING UNIVERSAL (CUSTOM TEMA APP)
═══════════════════════════════════════════════════════════ --}}
<div id="modal-servis-dialog-custom" class="fixed inset-0 z-[120] hidden bg-black/70 backdrop-blur-xs flex items-center justify-center p-4 animate-fadeIn">
    <div id="servis-dialog-card" class="bg-white rounded shadow-2xl w-full max-w-md overflow-hidden border border-gray-200">
        <div id="servis-dialog-header" class="bg-[#1ab394] px-5 py-3 text-white font-bold text-xs uppercase tracking-wider flex items-center justify-between">
            <span id="servis-dialog-title" class="flex items-center gap-2"><i class="fa fa-exclamation-triangle"></i> Konfirmasi Tindakan</span>
            <button type="button" onclick="tutupServisDialogCustom()" class="text-white hover:opacity-80 text-lg leading-none cursor-pointer bg-transparent border-0 outline-none">&times;</button>
        </div>
        <div class="p-5 text-xs text-gray-600 space-y-3 bg-white">
            <div class="flex items-start gap-3">
                <div id="servis-dialog-icon-box" class="w-10 h-10 rounded-full bg-amber-50 text-amber-500 border border-amber-300 flex items-center justify-center shrink-0 text-base font-bold shadow-inner">
                    <i id="servis-dialog-icon" class="fa fa-exclamation"></i>
                </div>
                <div class="space-y-1 flex-1 min-w-0">
                    <h4 id="servis-dialog-heading" class="text-sm font-extrabold text-gray-800 m-0">—</h4>
                    <p id="servis-dialog-body" class="text-xs text-gray-500 leading-relaxed m-0">—</p>
                </div>
            </div>
            <div id="servis-dialog-summary" class="hidden bg-gray-50 p-3 rounded border border-gray-200 space-y-1.5 font-mono text-[11px] text-gray-700"></div>
            <div id="servis-dialog-warning-note" class="hidden bg-amber-50 border border-amber-200 p-2.5 rounded text-amber-800 text-[11px] leading-relaxed flex items-start gap-2">
                <i class="fa fa-warning mt-0.5 text-amber-600 shrink-0"></i>
                <span id="servis-dialog-warning-text">—</span>
            </div>
        </div>
        <div class="bg-gray-50 border-t border-gray-100 px-5 py-3 flex justify-end gap-2">
            <button type="button" id="servis-dialog-btn-cancel" onclick="tutupServisDialogCustom()" class="px-3.5 py-1.5 bg-white border border-gray-300 rounded text-xs font-semibold text-gray-700 hover:bg-gray-100 cursor-pointer shadow-3xs">
                Batal
            </button>
            <button type="button" id="servis-dialog-btn-ok" class="px-5 py-1.5 bg-[#1ab394] hover:bg-[#18a689] text-white font-bold text-xs rounded cursor-pointer shadow-3xs flex items-center gap-1.5 border-0">
                <i class="fa fa-check"></i> <span id="servis-dialog-btn-ok-text">Ya, Lanjutkan</span>
            </button>
        </div>
    </div>
</div>

{{-- MODAL PENGINGAT WOLI MANDIRI --}}
<div id="mandiri-modal-reminder-woli" class="fixed inset-0 z-50 hidden bg-black/70 backdrop-blur-xs flex items-center justify-center p-4 animate-fadeIn">
    <div class="bg-white rounded shadow-2xl w-full max-w-sm overflow-hidden border border-amber-400">
        <div class="bg-amber-500 px-5 py-3 text-white font-bold text-xs uppercase flex items-center justify-between">
            <span class="flex items-center gap-2"><i class="fa fa-ticket text-base"></i> Pengingat Tiket Woli</span>
            <button type="button" onclick="tutupMandiriReminderWoli()" class="text-white hover:text-amber-200 text-lg leading-none cursor-pointer bg-transparent border-0 outline-none">&times;</button>
        </div>
        <div class="p-5 text-center space-y-3">
            <div class="w-12 h-12 rounded-full bg-amber-50 text-amber-500 border border-amber-300 flex items-center justify-center mx-auto text-xl font-bold shadow-inner">
                <i class="fa fa-exclamation"></i>
            </div>
            <h3 class="text-sm font-extrabold text-gray-800 m-0">Nomor Woli Belum Diinput!</h3>
            <p class="text-xs text-gray-500 leading-relaxed text-justify m-0">
                Apakah tiket pengerjaan servis ini sudah dibuat di <strong>Aplikasi Woli</strong>? Jangan lupa buat tiket di aplikasi Woli agar pencatatan SLA dan penanganan perbaikan resmi tercatat.
            </p>
        </div>
        <div class="bg-gray-50 border-t border-gray-100 px-4 py-3 flex justify-end gap-2">
            <button type="button" onclick="tutupMandiriReminderWoli()" class="px-3.5 py-1.5 bg-white border border-gray-300 hover:bg-gray-100 text-gray-700 font-bold text-xs rounded cursor-pointer shadow-3xs">
                Input Nomor Woli Dulu
            </button>
            <button type="button" onclick="lanjutKeMandiriKonfirmasiAkhir()" class="px-4 py-1.5 bg-amber-500 hover:bg-amber-600 text-white font-bold text-xs rounded cursor-pointer shadow-3xs border-0">
                Lanjut Tanpa Woli
            </button>
        </div>
    </div>
</div>

{{-- MODAL KONFIRMASI MANDIRI --}}
<div id="mandiri-modal-konfirmasi-data" class="fixed inset-0 z-50 hidden bg-black/70 backdrop-blur-xs flex items-center justify-center p-4 animate-fadeIn">
    <div class="bg-white rounded shadow-2xl w-full max-w-md overflow-hidden border border-gray-200">
        <div class="bg-[#1ab394] px-5 py-3.5 text-white font-bold text-xs uppercase tracking-wider flex items-center gap-2">
            <i class="fa fa-question-circle text-base"></i> Konfirmasi Pendaftaran Servis
        </div>
        <div class="p-5 text-xs text-gray-600 space-y-3 bg-white">
            <p class="font-bold text-gray-800 text-sm m-0">Apakah Anda yakin seluruh data permohonan sudah benar?</p>
            
            <div class="bg-gray-50 p-3 rounded border border-gray-200 space-y-1.5 font-mono text-[11px]">
                <div>Perangkat: <b id="mandiri-cek-perangkat" class="text-gray-900 font-sans">—</b></div>
                <div>Pemakai: <b id="mandiri-cek-pelapor" class="text-gray-900 font-sans">—</b></div>
                <div>Kontak WhatsApp: <b id="mandiri-cek-kontak" class="text-emerald-700">—</b></div>
                <div>Departemen: <b id="mandiri-cek-dept" class="text-gray-900 font-sans">—</b></div>
                <div>Lokasi Penempatan: <b id="mandiri-cek-lokasi" class="text-gray-900 font-sans">—</b></div>
                <div>Penanganan: <b id="mandiri-cek-teknisi" class="text-gray-900 font-sans">—</b></div>
                <div>No. Woli: <b id="mandiri-cek-woli" class="text-amber-700">—</b></div>
            </div>

            <div class="bg-amber-50 border border-amber-200 p-2.5 rounded text-amber-800 text-[11px] leading-relaxed flex items-start gap-2">
                <i class="fa fa-warning mt-0.5 text-amber-600 shrink-0"></i>
                <span>Tiket akan diterbitkan dan status unit aset otomatis diubah menjadi <strong>Maintenance</strong>.</span>
            </div>
        </div>
        <div class="bg-gray-50 border-t border-gray-100 px-5 py-3 flex justify-end gap-2">
            <button type="button" onclick="tutupMandiriKonfirmasiData()" class="px-3.5 py-1.5 bg-white border border-gray-300 rounded text-xs font-semibold text-gray-700 hover:bg-gray-100 cursor-pointer shadow-3xs">
                Periksa Lagi
            </button>
            <button type="button" onclick="eksekusiKirimFormMandiri()" class="px-5 py-1.5 bg-[#1ab394] hover:bg-[#18a689] text-white font-bold text-xs rounded cursor-pointer shadow-3xs flex items-center gap-1.5 border-0">
                <i class="fa fa-check"></i> Ya, Simpan Sekarang
            </button>
        </div>
    </div>
</div>

{{-- MODAL ZOOM FOTO --}}
<div id="modal-viewer-foto" class="fixed inset-0 bg-black/60 z-[110] flex items-center justify-center hidden backdrop-blur-sm animate-fadeIn p-4" onclick="closeModalFoto()">
    <div class="bg-white rounded-xl shadow-2xl w-full max-w-sm p-5 text-center flex flex-col items-center gap-4 border border-gray-100" onclick="event.stopPropagation()">
        <div class="text-gray-700 font-bold text-xs uppercase tracking-wider border-b border-gray-100 pb-3 w-full flex items-center justify-between">
            <span>DOKUMENTASI SERVIS</span>
            <button type="button" onclick="closeModalFoto()" class="text-gray-400 hover:text-gray-600 bg-transparent border-0 text-base cursor-pointer leading-none">&times;</button>
        </div>
        <div class="w-full aspect-square bg-gray-50 border border-gray-100 rounded-lg overflow-hidden flex items-center justify-center p-1 shadow-inner">
            <img id="viewer-foto-img" class="max-w-full max-h-full object-contain select-none" alt="Dokumentasi Servis">
        </div>
        <div id="viewer-foto-caption" class="w-full bg-gray-50 border border-gray-100 text-gray-600 font-mono text-[10px] font-bold py-2 px-3 rounded-lg truncate tracking-tight shadow-sm text-center"></div>
        <button type="button" onclick="closeModalFoto()" class="w-full bg-gray-100 hover:bg-gray-200 text-gray-700 font-bold py-2.5 rounded-lg text-xs transition border-0 cursor-pointer">Tutup Tampilan</button>
    </div>
</div>

{{-- MODAL ZOOM QR --}}
<div id="qr-zoom-modal" class="fixed inset-0 bg-black/60 z-[110] flex items-center justify-center hidden backdrop-blur-sm animate-fadeIn p-4" onclick="hidePhotoZoom()">
    <div class="bg-white rounded-xl shadow-2xl w-full max-w-sm p-5 text-center flex flex-col items-center gap-4 border border-gray-100" onclick="event.stopPropagation()">
        <div class="text-gray-700 font-bold text-xs uppercase tracking-wider border-b border-gray-100 pb-3 w-full">PRATINJAU QR IT</div>
        <div class="w-full aspect-square bg-gray-50 border border-gray-100 rounded-lg overflow-hidden flex items-center justify-center p-1 shadow-inner">
            <img id="qr-zoom-img" class="max-w-full max-h-full object-contain select-none" alt="Zoom QR">
        </div>
        <div id="qr-zoom-text" class="w-full bg-gray-50 border border-gray-100 text-gray-600 font-mono text-[10px] font-bold py-2 px-3 rounded-lg truncate tracking-tight shadow-sm"></div>
        <button type="button" onclick="hidePhotoZoom()" class="w-full bg-gray-100 hover:bg-gray-200 text-gray-700 font-bold py-2.5 rounded-lg text-xs transition border-0 cursor-pointer">Tutup Tampilan</button>
    </div>
</div>

<script>
    var _assignIsReassign     = false;
    var _assignNoAset         = '';
    var _submitIsVendor       = false;
    var _submitVendorName     = '';
    var _servisDialogCallback = null;

    function bukaServisDialogCustom(opts) {
        const modal   = document.getElementById('modal-servis-dialog-custom');
        const header  = document.getElementById('servis-dialog-header');
        const title   = document.getElementById('servis-dialog-title');
        const iconBox = document.getElementById('servis-dialog-icon-box');
        const icon    = document.getElementById('servis-dialog-icon');
        const heading = document.getElementById('servis-dialog-heading');
        const body    = document.getElementById('servis-dialog-body');
        const summary = document.getElementById('servis-dialog-summary');
        const warnBox = document.getElementById('servis-dialog-warning-note');
        const warnTxt = document.getElementById('servis-dialog-warning-text');
        const btnOk   = document.getElementById('servis-dialog-btn-ok');
        const btnOkTx = document.getElementById('servis-dialog-btn-ok-text');
        const btnCnl  = document.getElementById('servis-dialog-btn-cancel');

        const tema = opts.tema || 'primary';
        const warnaHeader = {
            primary: 'bg-[#1ab394]',
            warning: 'bg-amber-500',
            danger : 'bg-red-600',
            indigo : 'bg-indigo-600',
            purple : 'bg-purple-600',
        }[tema] || 'bg-[#1ab394]';

        const warnaBtn = {
            primary: 'bg-[#1ab394] hover:bg-[#18a689]',
            warning: 'bg-amber-500 hover:bg-amber-600',
            danger : 'bg-red-600 hover:bg-red-700',
            indigo : 'bg-indigo-600 hover:bg-indigo-700',
            purple : 'bg-purple-600 hover:bg-purple-700',
        }[tema] || 'bg-[#1ab394] hover:bg-[#18a689]';

        const warnaIcon = {
            primary: 'bg-emerald-50 text-[#1ab394] border-emerald-300',
            warning: 'bg-amber-50 text-amber-500 border-amber-300',
            danger : 'bg-red-50 text-red-600 border-red-300',
            indigo : 'bg-indigo-50 text-indigo-600 border-indigo-300',
            purple : 'bg-purple-50 text-purple-600 border-purple-300',
        }[tema] || 'bg-amber-50 text-amber-500 border-amber-300';

        header.className  = `${warnaHeader} px-5 py-3 text-white font-bold text-xs uppercase tracking-wider flex items-center justify-between`;
        btnOk.className   = `${warnaBtn} px-5 py-1.5 text-white font-bold text-xs rounded cursor-pointer shadow-3xs flex items-center gap-1.5 border-0`;
        iconBox.className = `w-10 h-10 rounded-full ${warnaIcon} border flex items-center justify-center shrink-0 text-base font-bold shadow-inner`;
        icon.className    = `fa ${opts.icon || 'fa-exclamation-triangle'}`;

        title.innerHTML     = `<i class="fa ${opts.titleIcon || 'fa-exclamation-triangle'}"></i> ${escapeHtml(opts.title || 'Konfirmasi Tindakan')}`;
        heading.textContent = opts.heading || 'Konfirmasi Tindakan';
        body.innerHTML      = opts.body || '';

        if (opts.summaryHtml) {
            summary.innerHTML = opts.summaryHtml;
            summary.classList.remove('hidden');
        } else {
            summary.innerHTML = '';
            summary.classList.add('hidden');
        }

        if (opts.warningText) {
            warnTxt.innerHTML = opts.warningText;
            warnBox.classList.remove('hidden');
        } else {
            warnTxt.innerHTML = '';
            warnBox.classList.add('hidden');
        }

        if (opts.alertOnly) {
            btnCnl.classList.add('hidden');
            btnOkTx.textContent = opts.okText || 'Mengerti';
        } else {
            btnCnl.classList.remove('hidden');
            btnOkTx.textContent = opts.okText || 'Ya, Lanjutkan';
        }

        _servisDialogCallback = typeof opts.onConfirm === 'function' ? opts.onConfirm : null;
        btnOk.onclick = function () {
            const cb = _servisDialogCallback;
            tutupServisDialogCustom();
            if (cb) cb();
        };

        modal.classList.remove('hidden');
    }

    function tutupServisDialogCustom() {
        const modal = document.getElementById('modal-servis-dialog-custom');
        if (modal) modal.classList.add('hidden');
        _servisDialogCallback = null;
    }

    function bukaModalKerja(row) {
        _submitIsVendor   = (row.jalur_servis === 'vendor');
        _submitVendorName = row.nama_vendor || 'Vendor Eksternal';

        const form = document.getElementById('form-submit-hasil');
        form.dataset.confirmed = '0';
        form.action = `{{ url('servis/submit-hasil') }}/${row.id}`;

        const headerEl    = document.getElementById('submit-hasil-header');
        const titleEl     = document.getElementById('submit-hasil-title');
        const btnSubmit   = document.getElementById('btn-submit-hasil-kerja');
        const bannerVnd   = document.getElementById('banner-info-vendor-hasil');
        const bannerInt   = document.getElementById('banner-info-internal-hasil');
        const wrapCp      = document.getElementById('wrap-submit-checkpoints');
        const lblTindakan = document.getElementById('label-tindakan-perbaikan');
        const inpTindakan = document.getElementById('input-tindakan-perbaikan');

        if (_submitIsVendor) {
            headerEl.className  = 'bg-purple-600 px-4 py-3 text-white font-bold text-xs uppercase flex justify-between items-center shrink-0';
            titleEl.innerHTML   = '<i class="fa fa-truck mr-1"></i> Input Hasil Servis Vendor';
            btnSubmit.className = 'px-4 py-1.5 bg-purple-600 hover:bg-purple-700 text-white rounded font-bold cursor-pointer transition shadow-xs border-0';
            btnSubmit.textContent = 'Simpan Hasil Vendor';
            bannerVnd.classList.remove('hidden');
            bannerInt.classList.add('hidden');
            wrapCp.classList.add('hidden');
            document.getElementById('hasil-nama-vendor').textContent = _submitVendorName;
            lblTindakan.innerHTML = 'Detail Perbaikan dari Vendor <span class="text-red-500">*</span>';
            inpTindakan.placeholder = 'Contoh: Penggantian mainboard / LCD oleh vendor, unit sudah dites normal...';
        } else {
            headerEl.className  = 'bg-indigo-600 px-4 py-3 text-white font-bold text-xs uppercase flex justify-between items-center shrink-0';
            titleEl.innerHTML   = '<i class="fa fa-wrench mr-1"></i> Laporan Tindakan &amp; Hasil Servis';
            btnSubmit.className = 'px-4 py-1.5 bg-indigo-600 hover:bg-indigo-700 text-white rounded font-bold cursor-pointer transition shadow-xs border-0';
            btnSubmit.textContent = 'Kirim Laporan Servis';
            bannerVnd.classList.add('hidden');
            bannerInt.classList.remove('hidden');
            wrapCp.classList.remove('hidden');
            lblTindakan.innerHTML = 'Rincian Tindakan Servis (Diagnosis &amp; Eksekusi) <span class="text-red-500">*</span>';
            inpTindakan.placeholder = 'Jelaskan penanganan yang dilakukan...';

            const boxCp = document.getElementById('box-centang-cp');
            boxCp.innerHTML = '';
            if (row.checkpoints && Array.isArray(row.checkpoints) && row.checkpoints.length) {
                row.checkpoints.forEach(cp => {
                    boxCp.innerHTML += `
                        <label class="flex items-center gap-2 text-xs text-gray-700 cursor-pointer">
                            <input type="checkbox" name="checkpoint_ids[]" value="${cp.id}" ${cp.is_checked_tim ? 'checked disabled' : ''}>
                            <span class="${cp.is_checked_tim ? 'line-through text-gray-400' : 'font-medium'}">${escapeHtml(cp.nama_poin)}</span>
                        </label>
                    `;
                });
            } else {
                boxCp.innerHTML = '<span class="text-gray-400 italic text-[11px]">Tidak ada checkpoint khusus.</span>';
            }
        }

        inpTindakan.value = '';
        const selStatus = document.getElementById('submit-status-akhir');
        if (selStatus) {
            selStatus.value = 'berhasil_diperbaiki';
            toggleCatatanRusakSebagian('berhasil_diperbaiki');
        }

        bukaTutupModal('modal-submit-hasil', true);
    }

    function toggleCatatanRusakSebagian(val) {
        const wrap           = document.getElementById('wrap-catatan-rusak-sebagian');
        const input          = document.getElementById('input-catatan-rusak-sebagian');
        const warnRusakTotal = document.getElementById('wrap-warning-rusak-total');

        if (warnRusakTotal) {
            warnRusakTotal.classList.toggle('hidden', val !== 'rusak_total');
        }

        // Untuk jalur Vendor maupun Internal: jika tidak aman (rusak_sebagian atau rusak_total pada vendor), tampilkan input detail kerusakan
        const wajibDetailKerusakan = (val === 'rusak_sebagian') || (_submitIsVendor && val === 'rusak_total');

        if (wrap && input) {
            if (wajibDetailKerusakan) {
                wrap.classList.remove('hidden');
                input.setAttribute('required', 'required');
                input.focus();
            } else {
                wrap.classList.add('hidden');
                input.removeAttribute('required');
                input.value = '';
            }
        }
    }

    function bukaModalAssign(row) {
        _assignIsReassign = Boolean(row.status_servis && row.status_servis !== 'menunggu_penugasan');
        _assignNoAset     = row.no_aset || 'Unit';

        const titleEl  = document.getElementById('assign-modal-title');
        const headerEl = document.getElementById('assign-modal-header');
        const btnEl    = document.getElementById('btn-submit-assign');
        const warnSop  = document.getElementById('assign-warning-sop');
        const warnRe   = document.getElementById('assign-warning-reassign');

        if (_assignIsReassign) {
            if (titleEl)  titleEl.innerHTML = '<i class="fa fa-exchange mr-1"></i> Ubah Penugasan Servis Perangkat';
            if (headerEl) { headerEl.classList.remove('bg-[#1ab394]'); headerEl.classList.add('bg-amber-500'); }
            if (btnEl)    { btnEl.classList.remove('bg-[#1ab394]', 'hover:bg-[#18a689]'); btnEl.classList.add('bg-amber-500', 'hover:bg-amber-600'); btnEl.textContent = 'Simpan Perubahan Tugas'; }
            warnSop?.classList.add('hidden');
            warnRe?.classList.remove('hidden');
        } else {
            if (titleEl)  titleEl.innerHTML = '<i class="fa fa-user-plus mr-1"></i> Penugasan Servis Perangkat';
            if (headerEl) { headerEl.classList.remove('bg-amber-500'); headerEl.classList.add('bg-[#1ab394]'); }
            if (btnEl)    { btnEl.classList.remove('bg-amber-500', 'hover:bg-amber-600'); btnEl.classList.add('bg-[#1ab394]', 'hover:bg-[#18a689]'); btnEl.textContent = 'Simpan & Proses'; }
            warnSop?.classList.remove('hidden');
            warnRe?.classList.add('hidden');
        }

        const form = document.getElementById('form-assign-servis');
        form.dataset.confirmed = '0';
        form.action = `{{ url('servis/assign') }}/${row.id}`;
        document.getElementById('assign-woli').value = (row.no_woli && row.no_woli !== '—') ? row.no_woli : '';
        document.getElementById('assign-jalur').value = row.jalur_servis || 'internal';
        document.getElementById('assign-tenggat').value = row.tanggal_tenggat_raw || '';

        const vendorInput = document.getElementById('assign-nama-vendor');
        if (vendorInput) {
            vendorInput.value = (row.nama_vendor && row.nama_vendor !== '—') ? row.nama_vendor : '';
        }

        const selfChk = document.getElementById('assign-self-handled');
        const selectTim = document.getElementById('assign-user-select');
        if (selfChk) {
            selfChk.checked = Boolean(row.is_self_handled);
        }
        if (selectTim) {
            selectTim.value = (!row.is_self_handled && row.petugas_id) ? String(row.petugas_id) : '';
        }
        
        const wrapper = document.getElementById('wrapper-assign-cp-inputs');
        if (row.checkpoints && Array.isArray(row.checkpoints) && row.checkpoints.length > 0) {
            wrapper.innerHTML = row.checkpoints.map(cp => `
                <div class="flex gap-1.5">
                    <input type="text" name="checkpoints[]" value="${escapeHtml(cp.nama_poin)}" required class="w-full border border-gray-300 rounded p-1.5 text-xs focus:outline-none focus:border-[#1ab394]">
                    <button type="button" onclick="hapusCpAssign(this)" class="text-red-400 hover:text-red-600 font-bold px-2 bg-transparent border-0 cursor-pointer text-base leading-none">&times;</button>
                </div>
            `).join('');
        } else {
            wrapper.innerHTML = `
                <div class="flex gap-1.5">
                    <input type="text" name="checkpoints[]" value="Diagnosis Komponen &amp; Kerusakan Fisik" required class="w-full border border-gray-300 rounded p-1.5 text-xs focus:outline-none focus:border-[#1ab394]">
                    <button type="button" onclick="hapusCpAssign(this)" class="text-red-400 hover:text-red-600 font-bold px-2 bg-transparent border-0 cursor-pointer text-base leading-none">&times;</button>
                </div>
                <div class="flex gap-1.5">
                    <input type="text" name="checkpoints[]" value="Tindakan Servis / Penggantian Part" required class="w-full border border-gray-300 rounded p-1.5 text-xs focus:outline-none focus:border-[#1ab394]">
                    <button type="button" onclick="hapusCpAssign(this)" class="text-red-400 hover:text-red-600 font-bold px-2 bg-transparent border-0 cursor-pointer text-base leading-none">&times;</button>
                </div>
                <div class="flex gap-1.5">
                    <input type="text" name="checkpoints[]" value="Running Test &amp; QC Sistem" required class="w-full border border-gray-300 rounded p-1.5 text-xs focus:outline-none focus:border-[#1ab394]">
                    <button type="button" onclick="hapusCpAssign(this)" class="text-red-400 hover:text-red-600 font-bold px-2 bg-transparent border-0 cursor-pointer text-base leading-none">&times;</button>
                </div>
            `;
        }

        toggleFormPenugasan();
        bukaTutupModal('modal-assign-servis', true);
    }

    function konfirmasiSubmitAssign(e) {
        const form = document.getElementById('form-assign-servis');
        if (form.dataset.confirmed === '1') return true;

        e.preventDefault();
        const jalur   = document.getElementById('assign-jalur').value;
        const tenggat = document.getElementById('assign-tenggat').value;
        const woli    = document.getElementById('assign-woli').value.trim() || '—';
        const isSelf  = document.getElementById('assign-self-handled')?.checked || false;
        let pelaksana = '';

        if (jalur === 'vendor') {
            pelaksana = 'Vendor: ' + (document.getElementById('assign-nama-vendor')?.value.trim() || '-');
        } else if (isSelf) {
            pelaksana = 'Ditangani Langsung oleh Supervisor';
        } else {
            const sel = document.getElementById('assign-user-select');
            pelaksana = sel?.options[sel.selectedIndex]?.text || '-';
        }

        const cpCount = document.querySelectorAll('#wrapper-assign-cp-inputs input[name="checkpoints[]"]').length;

        bukaServisDialogCustom({
            tema        : _assignIsReassign ? 'warning' : (jalur === 'vendor' ? 'purple' : 'primary'),
            title       : _assignIsReassign ? 'Konfirmasi Perubahan Penugasan' : 'Konfirmasi Penugasan Servis',
            titleIcon   : _assignIsReassign ? 'fa-exchange' : (jalur === 'vendor' ? 'fa-truck' : 'fa-user-plus'),
            icon        : _assignIsReassign ? 'fa-exchange' : 'fa-question',
            heading     : _assignIsReassign ? 'Simpan perubahan petugas / jalur servis?' : 'Terbitkan penugasan servis sekarang?',
            body        : _assignIsReassign
                ? 'Perubahan penugasan akan dicatat dalam riwayat audit trail dan mengirimkan pemberitahuan WhatsApp kepada pihak terkait.'
                : 'Unit akan masuk status Maintenance dan mulai diproses sesuai jalur yang dipilih.',
            summaryHtml : `
                <div>Unit Aset: <b class="text-gray-900 font-sans">${escapeHtml(_assignNoAset)}</b></div>
                <div>Jalur: <b class="text-gray-900 font-sans uppercase">${escapeHtml(jalur)}</b></div>
                <div>Pelaksana: <b class="text-emerald-700 font-sans">${escapeHtml(pelaksana)}</b></div>
                <div>Tenggat: <b class="text-gray-900">${escapeHtml(tenggat)}</b></div>
                <div>No. Woli: <b class="text-amber-700">${escapeHtml(woli)}</b></div>
                ${(jalur === 'internal' && !isSelf) ? `<div>Checkpoints: <b class="text-gray-900 font-sans">${cpCount} butir pekerjaan</b></div>` : ''}
            `,
            warningText : jalur === 'vendor'
                ? 'Jalur Vendor tidak menggunakan checklist internal. Input hasil dilakukan saat unit kembali dari vendor.'
                : (_assignIsReassign
                    ? 'Progres centang checkpoint sebelumnya akan direset ke awal (0%) untuk teknisi yang baru ditunjuk.'
                    : 'Pastikan batas tenggat waktu sudah sesuai dengan SLA penanganan servis.'),
            okText      : _assignIsReassign ? 'Ya, Ubah Penugasan' : 'Ya, Tugaskan Sekarang',
            onConfirm   : function () {
                form.dataset.confirmed = '1';
                form.submit();
            }
        });
        return false;
    }

    function konfirmasiSubmitHasil(e) {
        const form = document.getElementById('form-submit-hasil');
        if (form.dataset.confirmed === '1') return true;

        e.preventDefault();
        const statusAkhir = document.getElementById('submit-status-akhir')?.value || 'berhasil_diperbaiki';
        const tindakan    = document.getElementById('input-tindakan-perbaikan')?.value.trim() || '—';
        const catRusak    = document.getElementById('input-catatan-rusak-sebagian')?.value.trim() || '';

        const temaMap  = { berhasil_diperbaiki: (_submitIsVendor ? 'purple' : 'indigo'), rusak_sebagian: 'warning', rusak_total: 'danger' };
        const labelMap = {
            berhasil_diperbaiki: 'Aman (Unit Normal & Siap Pakai)',
            rusak_sebagian     : 'Dengan Catatan / Rusak Sebagian (Berfungsi Terbatas)',
            rusak_total        : 'Rusak Total (Mati Total / Komponen Kritis)',
        };

        bukaServisDialogCustom({
            tema        : temaMap[statusAkhir] || 'indigo',
            title       : _submitIsVendor ? 'Konfirmasi Hasil Servis Vendor' : 'Konfirmasi Laporan Hasil Servis',
            titleIcon   : _submitIsVendor ? 'fa-truck' : 'fa-wrench',
            icon        : statusAkhir === 'rusak_total' ? 'fa-times-circle' : 'fa-check-circle',
            heading     : _submitIsVendor ? 'Simpan hasil perbaikan dari vendor?' : 'Kirim laporan hasil pengerjaan servis?',
            body        : 'Pastikan kondisi akhir unit dan detail perbaikan sudah sesuai sebelum dikirim.',
            summaryHtml : `
                ${_submitIsVendor ? `<div>Vendor: <b class="text-purple-700 font-sans">${escapeHtml(_submitVendorName)}</b></div>` : ''}
                <div>Kondisi Akhir: <b class="font-sans ${statusAkhir === 'rusak_total' ? 'text-red-600' : (statusAkhir === 'rusak_sebagian' ? 'text-amber-700' : 'text-emerald-700')}">${escapeHtml(labelMap[statusAkhir])}</b></div>
                <div>Detail Perbaikan: <span class="font-sans italic text-gray-800">${escapeHtml(tindakan)}</span></div>
                ${catRusak ? `<div>Detail Kerusakan: <b class="text-amber-800 font-sans">${escapeHtml(catRusak)}</b></div>` : ''}
            `,
            warningText : statusAkhir === 'rusak_total'
                ? 'Perhatian: Vonis <b>Rusak Total</b> akan menandai unit tidak dapat digunakan kembali.'
                : 'Hasil yang disimpan akan memperbarui kondisi fisik unit dan tercatat pada Activity Log.',
            okText      : _submitIsVendor ? 'Ya, Simpan Hasil Vendor' : 'Ya, Kirim Laporan',
            onConfirm   : function () {
                form.dataset.confirmed = '1';
                form.submit();
            }
        });
        return false;
    }

    function konfirmasiSubmitVerif(e) {
        const form = document.getElementById('form-verifikasi-servis');
        if (form.dataset.confirmed === '1') return true;

        e.preventDefault();
        const keputusan = document.querySelector('input[name="keputusan"]:checked')?.value || 'acc';
        const unit      = document.getElementById('verif-no-aset')?.textContent || '—';
        const vonis     = document.getElementById('verif-vonis')?.textContent || '—';
        const catRevisi = document.getElementById('input-catatan-revisi')?.value.trim() || '—';

        const isAcc = (keputusan === 'acc');

        bukaServisDialogCustom({
            tema        : isAcc ? 'primary' : 'danger',
            title       : isAcc ? 'Konfirmasi Persetujuan (ACC)' : 'Konfirmasi Penolakan (Revisi)',
            titleIcon   : 'fa-gavel',
            icon        : isAcc ? 'fa-check' : 'fa-undo',
            heading     : isAcc ? 'Setujui & tutup tiket servis ini?' : 'Kembalikan laporan ke teknisi untuk direvisi?',
            body        : isAcc
                ? 'Tindakan ini akan menyelesaikan proses servis, memperbarui status aset di inventory, dan mengirim WhatsApp ke pemohon.'
                : 'Tiket akan dikembalikan ke tab Servis Dikerjakan beserta catatan instruksi revisi Anda.',
            summaryHtml : `
                <div>Perangkat: <b class="text-gray-900 font-sans">${escapeHtml(unit)}</b></div>
                <div>Kondisi Akhir: <b class="text-emerald-700 font-sans">${escapeHtml(vonis)}</b></div>
                <div>Keputusan: <b class="font-sans ${isAcc ? 'text-emerald-700' : 'text-red-600'}">${isAcc ? 'SETUJUI (ACC)' : 'TOLAK / REVISI'}</b></div>
                ${!isAcc ? `<div>Instruksi Revisi: <span class="font-sans italic text-red-700">${escapeHtml(catRevisi)}</span></div>` : ''}
            `,
            warningText : isAcc
                ? 'Setelah di-ACC, tiket servis ditutup dan tidak dapat diubah kembali.'
                : 'Teknisi pelaksana akan menerima notifikasi WhatsApp berisi catatan revisi.',
            okText      : isAcc ? 'Ya, Setujui (ACC)' : 'Ya, Kembalikan Revisi',
            onConfirm   : function () {
                form.dataset.confirmed = '1';
                form.submit();
            }
        });
        return false;
    }

    function toggleFormPenugasan() {
        const jalur = document.getElementById('assign-jalur').value;
        const isVendor = (jalur === 'vendor');
        
        document.getElementById('wrap-vendor-name').classList.toggle('hidden', !isVendor);
        document.getElementById('wrap-teknisi-internal').classList.toggle('hidden', isVendor);

        const wrapCp = document.getElementById('wrap-assign-checkpoints');
        if (wrapCp) wrapCp.classList.toggle('hidden', isVendor);

        const selectTim = document.getElementById('assign-user-select');
        const vendorInput = document.getElementById('assign-nama-vendor');

        if (isVendor) {
            selectTim?.removeAttribute('required');
            vendorInput?.setAttribute('required', 'required');
        } else {
            vendorInput?.removeAttribute('required');
            toggleSelfHandled(document.getElementById('assign-self-handled')?.checked || false);
        }
    }

    function toggleSelfHandled(isChecked) {
        const wrapSelect = document.getElementById('wrap-select-tim');
        const selectTim = document.getElementById('assign-user-select');
        const wrapCp = document.getElementById('wrap-assign-checkpoints');

        if (isChecked) {
            wrapSelect?.classList.add('hidden');
            selectTim?.removeAttribute('required');
            selectTim.value = '';
            if (wrapCp) wrapCp.classList.add('hidden');
        } else {
            wrapSelect?.classList.remove('hidden');
            selectTim?.setAttribute('required', 'required');
            if (wrapCp) wrapCp.classList.remove('hidden');
        }
    }

    let timerAssignCpSearch;
    const inputAssignCp = document.getElementById('input-assign-search-cp');
    const dropdownAssignCp = document.getElementById('dropdown-assign-cp-templates');

    if (inputAssignCp) {
        inputAssignCp.addEventListener('input', function() {
            clearTimeout(timerAssignCpSearch);
            const q = this.value.trim();
            timerAssignCpSearch = setTimeout(() => { muatMasterCheckpointAssign(q); }, 200);
        });
        inputAssignCp.addEventListener('focus', function() {
            muatMasterCheckpointAssign(this.value.trim());
        });
    }

    function muatMasterCheckpointAssign(keyword = '') {
        fetch(`{{ route('servis.checkpoint-templates') }}?q=${encodeURIComponent(keyword)}`)
            .then(r => r.json())
            .then(items => {
                if (!items || items.length === 0) {
                    dropdownAssignCp.innerHTML = `
                        <div class="p-2.5 text-xs text-gray-500 flex justify-between items-center">
                            <span>Tidak ditemukan di database</span>
                            <button type="button" onclick="simpanKeMasterAssign()" class="text-emerald-600 font-bold hover:underline bg-transparent border-0 cursor-pointer">
                                + Simpan
                            </button>
                        </div>`;
                } else {
                    dropdownAssignCp.innerHTML = items.map(item => `
                        <div class="px-3 py-2 text-xs hover:bg-emerald-50 flex items-center justify-between transition">
                            <span class="cursor-pointer font-medium text-gray-700 flex-1 hover:text-[#1ab394]" onclick="pilihCpKeAssign('${escapeHtml(item.nama_poin)}')">
                                <i class="fa fa-check-circle-o mr-1.5 text-emerald-500"></i>${escapeHtml(item.nama_poin)}
                            </span>
                            <button type="button" onclick="pilihCpKeAssign('${escapeHtml(item.nama_poin)}')" class="text-emerald-600 text-xs hover:underline font-bold bg-transparent border-0 cursor-pointer">
                                Pilih
                            </button>
                        </div>
                    `).join('');
                }
                dropdownAssignCp.classList.remove('hidden');
            });
    }

    function simpanKeMasterAssign() {
        const teks = inputAssignCp.value.trim();
        if (!teks) {
            bukaServisDialogCustom({
                tema: 'warning',
                title: 'Input Kosong',
                heading: 'Nama checkpoint belum diisi',
                body: 'Silakan ketik nama butir checkpoint terlebih dahulu sebelum menyimpannya ke master.',
                alertOnly: true,
                onConfirm: () => inputAssignCp.focus()
            });
            return;
        }

        fetch(`{{ route('servis.master-checkpoint.store') }}`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': '{{ csrf_token() }}'
            },
            body: JSON.stringify({ nama_poin: teks })
        })
        .then(r => r.json())
        .then(res => {
            if (res.status === 'success') {
                pilihCpKeAssign(res.data.nama_poin);
                inputAssignCp.value = '';
                dropdownAssignCp.classList.add('hidden');
            }
        });
    }

    function pilihCpKeAssign(teks) {
        if (!teks) return;
        const wrapper = document.getElementById('wrapper-assign-cp-inputs');
        
        const listSaatIni = Array.from(wrapper.querySelectorAll('input[name="checkpoints[]"]')).map(i => i.value.trim().toLowerCase());
        if (listSaatIni.includes(teks.toLowerCase())) {
            dropdownAssignCp.classList.add('hidden');
            inputAssignCp.value = '';
            bukaServisDialogCustom({
                tema: 'warning',
                title: 'Duplikasi Checkpoint',
                heading: 'Butir sudah ada di daftar',
                body: 'Checkpoint tersebut sudah ditambahkan ke dalam daftar pengerjaan tiket ini.',
                alertOnly: true
            });
            return;
        }

        const div = document.createElement('div');
        div.className = 'flex gap-1.5 animate-fadeIn';
        div.innerHTML = `
            <input type="text" name="checkpoints[]" value="${teks}" required class="w-full border border-gray-300 rounded p-1.5 text-xs focus:outline-none focus:border-[#1ab394]">
            <button type="button" onclick="hapusCpAssign(this)" class="text-red-400 hover:text-red-600 font-bold px-2 bg-transparent border-0 cursor-pointer text-base leading-none">&times;</button>
        `;
        wrapper.appendChild(div);
        inputAssignCp.value = '';
        dropdownAssignCp.classList.add('hidden');
    }

    function tambahBarisKosongAssign() {
        const wrapper = document.getElementById('wrapper-assign-cp-inputs');
        const div = document.createElement('div');
        div.className = 'flex gap-1.5 animate-fadeIn';
        div.innerHTML = `
            <input type="text" name="checkpoints[]" placeholder="Deskripsi checkpoint..." required class="w-full border border-gray-300 rounded p-1.5 text-xs focus:outline-none focus:border-[#1ab394]">
            <button type="button" onclick="hapusCpAssign(this)" class="text-red-400 hover:text-red-600 font-bold px-2 bg-transparent border-0 cursor-pointer text-base leading-none">&times;</button>
        `;
        wrapper.appendChild(div);
        div.querySelector('input').focus();
    }

    function hapusCpAssign(btn) {
        const wrapper = document.getElementById('wrapper-assign-cp-inputs');
        if (wrapper.children.length <= 1) {
            bukaServisDialogCustom({
                tema: 'warning',
                title: 'Batas Minimal',
                heading: 'Minimal 1 checkpoint wajib ada',
                body: 'Setiap penugasan internal harus memiliki minimal 1 butir checkpoint pengerjaan.',
                alertOnly: true
            });
            return;
        }
        btn.parentElement.remove();
    }

    function toggleMandiriJalur(val) {
        const isVendor = (val === 'vendor');
        document.getElementById('mandiri-wrap-vendor').classList.toggle('hidden', !isVendor);
        document.getElementById('mandiri-wrap-teknisi').classList.toggle('hidden', isVendor);

        const wrapCp = document.getElementById('mandiri-wrap-checkpoints');
        if (wrapCp) {
            wrapCp.classList.toggle('hidden', isVendor);
        }

        const selectTim = document.getElementById('mandiri-f-assigned');
        const inputVendor = document.getElementById('mandiri-f-vendor');

        if (isVendor) {
            selectTim?.removeAttribute('required');
            inputVendor?.setAttribute('required', 'required');
        } else {
            inputVendor?.removeAttribute('required');
            toggleMandiriSelfHandled(document.getElementById('mandiri-self-handled')?.checked || false);
        }
    }

    function toggleMandiriSelfHandled(isChecked) {
        const wrap = document.getElementById('mandiri-wrap-select-tim');
        const select = document.getElementById('mandiri-f-assigned');
        const wrapCp = document.getElementById('mandiri-wrap-checkpoints');

        if (isChecked) {
            wrap?.classList.add('hidden');
            select?.removeAttribute('required');
            select.value = '';
            if (wrapCp) wrapCp.classList.add('hidden');
        } else {
            wrap?.classList.remove('hidden');
            select?.setAttribute('required', 'required');
            if (wrapCp) wrapCp.classList.remove('hidden');
        }
    }

    let timerCpSearch;
    const inputCp = document.getElementById('input-search-cp');
    const dropdownCp = document.getElementById('dropdown-cp-templates');

    if (inputCp) {
        inputCp.addEventListener('input', function() {
            clearTimeout(timerCpSearch);
            const q = this.value.trim();
            timerCpSearch = setTimeout(() => { muatMasterCheckpoint(q); }, 200);
        });
        inputCp.addEventListener('focus', function() {
            muatMasterCheckpoint(this.value.trim());
        });
    }

    function muatMasterCheckpoint(keyword = '') {
        fetch(`{{ route('servis.checkpoint-templates') }}?q=${encodeURIComponent(keyword)}`)
            .then(r => r.json())
            .then(items => {
                if (!items || items.length === 0) {
                    dropdownCp.innerHTML = `
                        <div class="p-3 text-xs text-gray-500 flex justify-between items-center">
                            <span>Tidak ditemukan di database</span>
                            <button type="button" onclick="simpanKeMasterDanPilih()" class="text-emerald-600 font-bold hover:underline bg-transparent border-0 cursor-pointer">
                                + Simpan ke Master
                            </button>
                        </div>`;
                } else {
                    dropdownCp.innerHTML = items.map(item => `
                        <div class="px-3 py-2 text-xs hover:bg-emerald-50 flex items-center justify-between transition group">
                            <span class="cursor-pointer font-medium text-gray-700 flex-1 hover:text-[#1ab394]" onclick="pilihCpKeTiket('${escapeHtml(item.nama_poin)}')">
                                <i class="fa fa-check-circle-o mr-1.5 text-emerald-500"></i>${escapeHtml(item.nama_poin)}
                            </span>
                            <div class="flex items-center gap-2">
                                <button type="button" onclick="pilihCpKeTiket('${escapeHtml(item.nama_poin)}')" class="text-emerald-600 text-xs hover:underline font-bold bg-transparent border-0 cursor-pointer">
                                    Pilih
                                </button>
                                <button type="button" onclick="hapusDariMasterDatabase(${item.id}, event)" class="text-gray-300 hover:text-red-600 p-1 bg-transparent border-0 cursor-pointer">
                                    <i class="fa fa-trash-o"></i>
                                </button>
                            </div>
                        </div>
                    `).join('');
                }
                dropdownCp.classList.remove('hidden');
            });
    }

    function simpanKeMasterDanPilih() {
        const teks = inputCp.value.trim();
        if (!teks) {
            bukaServisDialogCustom({
                tema: 'warning',
                title: 'Input Kosong',
                heading: 'Nama checkpoint belum diisi',
                body: 'Silakan ketik nama butir checkpoint terlebih dahulu.',
                alertOnly: true,
                onConfirm: () => inputCp.focus()
            });
            return;
        }

        fetch(`{{ route('servis.master-checkpoint.store') }}`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': '{{ csrf_token() }}'
            },
            body: JSON.stringify({ nama_poin: teks })
        })
        .then(r => r.json())
        .then(res => {
            if (res.status === 'success') {
                pilihCpKeTiket(res.data.nama_poin);
                inputCp.value = '';
                dropdownCp.classList.add('hidden');
            }
        });
    }

    function pilihCpKeTiket(teks) {
        if (!teks) return;
        const wrapper = document.getElementById('mandiri-wrapper-cp');
        
        const listSaatIni = Array.from(wrapper.querySelectorAll('input[name="checkpoints[]"]')).map(i => i.value.trim().toLowerCase());
        if (listSaatIni.includes(teks.toLowerCase())) {
            dropdownCp.classList.add('hidden');
            inputCp.value = '';
            bukaServisDialogCustom({
                tema: 'warning',
                title: 'Duplikasi Checkpoint',
                heading: 'Butir sudah ada di daftar',
                body: 'Checkpoint ini sudah ada di daftar pengerjaan tiket.',
                alertOnly: true
            });
            return;
        }

        const div = document.createElement('div');
        div.className = 'flex gap-1.5 animate-fadeIn';
        div.innerHTML = `
            <input type="text" name="checkpoints[]" value="${teks}"
                class="w-full border-2 border-gray-200 rounded px-3 py-1.5 text-xs focus:outline-none focus:border-[#1ab394]">
            <button type="button" onclick="hapusCpDariTiket(this)"
                class="text-red-400 hover:text-red-600 font-bold px-2 bg-transparent border-0 cursor-pointer text-base leading-none shrink-0">&times;</button>
        `;
        wrapper.appendChild(div);
        inputCp.value = '';
        dropdownCp.classList.add('hidden');
    }

    function hapusCpDariTiket(btn) {
        const wrapper = document.getElementById('mandiri-wrapper-cp');
        if (wrapper.children.length <= 1) {
            bukaServisDialogCustom({
                tema: 'warning',
                title: 'Batas Minimal',
                heading: 'Minimal 1 checkpoint wajib ada',
                body: 'Minimal harus ada 1 checkpoint pengerjaan pada formulir servis.',
                alertOnly: true
            });
            return;
        }
        btn.parentElement.remove();
    }

    function hapusDariMasterDatabase(id, e) {
        e.stopPropagation();
        bukaServisDialogCustom({
            tema: 'danger',
            title: 'Hapus Master Checkpoint',
            titleIcon: 'fa-trash',
            icon: 'fa-trash',
            heading: 'Hapus butir ini secara permanen?',
            body: 'Butir checkpoint akan dihapus dari database master dan tidak akan muncul lagi di pilihan template.',
            warningText: 'Tindakan penghapusan master akan tercatat ke dalam Activity Log.',
            okText: 'Ya, Hapus Permanen',
            onConfirm: function () {
                fetch(`/servis/master-checkpoint/${id}`, {
                    method: 'DELETE',
                    headers: {
                        'X-CSRF-TOKEN': '{{ csrf_token() }}'
                    }
                })
                .then(r => r.json())
                .then(res => {
                    if (res.status === 'success') {
                        muatMasterCheckpoint(inputCp.value.trim());
                    }
                });
            }
        });
    }

    let mandiriTimer;
    const mandiriInput = document.getElementById('mandiri-input-search');
    const mandiriHasil = document.getElementById('mandiri-hasil-search-box');
    const mandiriSpinner = document.getElementById('mandiri-spinner-search');

    function bukaModalInputMandiri() {
        batalkanPilihanMandiriAset();
        bukaTutupModal('modal-input-mandiri', true);
    }

    mandiriInput.addEventListener('input', function() {
        clearTimeout(mandiriTimer);
        const q = this.value.trim();
        hapusStatusMerah(this);

        if (q.length < 2) {
            mandiriHasil.classList.add('hidden');
            mandiriHasil.innerHTML = '';
            return;
        }

        mandiriSpinner.classList.remove('hidden');

        mandiriTimer = setTimeout(() => {
            fetch(`{{ route('public.servis.search-aset') }}?q=${encodeURIComponent(q)}`)
                .then(r => r.json())
                .then(data => {
                    mandiriSpinner.classList.add('hidden');
                    if (!data || data.length === 0) {
                        mandiriHasil.innerHTML = `
                            <div class="p-4 text-xs text-gray-400 italic text-center">
                                <i class="fa fa-info-circle text-base text-gray-300 block mb-1"></i>
                                Perangkat tidak ditemukan atau belum aktif terdistribusi.
                            </div>`;
                    } else {
                        mandiriHasil.innerHTML = data.map(item => {
                            if (item.sedang_diservis) {
                                return `
                                    <div class="p-3 bg-red-50/60 opacity-70 cursor-not-allowed flex items-center justify-between gap-3 border-l-4 border-red-500">
                                        <div>
                                            <div class="font-extrabold text-xs text-gray-800 font-mono">IT: ${item.rfid_code} | Acc: ${item.no_aset}</div>
                                            <div class="text-[10px] text-gray-500 font-medium">${item.nama_barang} (SAP: ${item.no_sap})</div>
                                        </div>
                                        <span class="text-[9px] bg-red-100 text-red-700 font-bold px-2 py-1 rounded">SEDANG DISERVIS</span>
                                    </div>`;
                            }

                            const subDeptText = (item.sub_dept || item.sub_departemen || item.auto_sub_departemen) ? ` - ${item.sub_dept || item.sub_departemen || item.auto_sub_departemen}` : '';
                            const ruangText    = (item.ruang || item.ruangan || item.auto_ruangan) ? ` [Ruang: ${item.ruang || item.ruangan || item.auto_ruangan}]` : '';

                            return `
                                <div class="p-3 hover:bg-emerald-50/80 cursor-pointer transition flex items-center justify-between gap-3"
                                     onclick='pilihMandiriAset(${JSON.stringify(item)})'>
                                    <div class="flex items-center gap-2.5 min-w-0">
                                        <div class="w-9 h-9 rounded bg-emerald-50 border border-emerald-200 flex items-center justify-center text-emerald-700 shrink-0">
                                            <i class="fa fa-barcode text-sm"></i>
                                        </div>
                                        <div class="min-w-0">
                                            <div class="font-mono font-bold text-xs text-emerald-800 truncate">
                                                IT: <span class="bg-emerald-100 px-1.5 py-0.5 rounded text-gray-900">${item.rfid_code}</span> &bull; 
                                                Acc: <span class="text-gray-900">${item.no_aset}</span> &bull; 
                                                SAP: <span class="text-gray-700">${item.no_sap}</span>
                                            </div>
                                            <div class="text-[11px] text-gray-800 font-semibold truncate mt-0.5">${item.nama_barang}</div>
                                            <div class="text-[9px] text-gray-500 mt-0.5 truncate font-sans">
                                                <i class="fa fa-user text-gray-400 mr-1"></i>${item.pemakai || item.auto_pemakai || '—'} &bull;
                                                <i class="fa fa-building text-gray-400 mr-1"></i>${(item.departemen || item.auto_departemen || '—') + subDeptText}
                                                ${ruangText}
                                            </div>
                                        </div>
                                    </div>
                                    <div class="text-right shrink-0">
                                        <span class="text-[9px] bg-gray-100 text-gray-700 font-bold px-2 py-0.5 rounded border border-gray-200 block mb-0.5">${item.pt_pemilik}</span>
                                        <span class="text-[8px] text-emerald-600 font-mono uppercase font-bold">${item.status_aset}</span>
                                    </div>
                                </div>`;
                        }).join('');
                    }
                    mandiriHasil.classList.remove('hidden');
                })
                .catch(() => mandiriSpinner.classList.add('hidden'));
        }, 250);
    });

    function pilihMandiriAset(item) {
        document.getElementById('mandiri-selected-aset-id').value = item.id;
        document.getElementById('mandiri-prev-nama-barang').textContent = item.nama_barang || '—';
        document.getElementById('mandiri-prev-kategori').textContent = item.kategori || 'DEVICE';
        document.getElementById('mandiri-prev-pt').textContent = item.pt_pemilik || '—';
        document.getElementById('mandiri-prev-hostname').textContent = item.hostname || '—';
        document.getElementById('mandiri-prev-no-aset').textContent = item.no_aset || '—';
        document.getElementById('mandiri-prev-no-sap').textContent = item.no_sap || '—';
        document.getElementById('mandiri-prev-rfid').textContent = item.rfid_code || '—';

        document.getElementById('mandiri-prev-proc').textContent    = item.processor || item.spec_processor || '—';
        document.getElementById('mandiri-prev-ram').textContent     = item.ram || item.spec_ram || '—';
        document.getElementById('mandiri-prev-storage').textContent = item.storage || item.spec_storage || '—';
        document.getElementById('mandiri-prev-os').textContent      = item.os || item.spec_os || '—';

        const imgFoto  = document.getElementById('mandiri-prev-foto-unit');
        const iconFoto = document.getElementById('mandiri-prev-icon-unit');
        if (item.url_foto) {
            imgFoto.src = item.url_foto;
            imgFoto.classList.remove('hidden');
            iconFoto.classList.add('hidden');
        } else {
            imgFoto.src = '';
            imgFoto.classList.add('hidden');
            iconFoto.classList.remove('hidden');
        }

        hapusStatusMerah(mandiriInput);
        mandiriHasil.classList.add('hidden');
        document.getElementById('wrap-mandiri-search-device').classList.add('hidden');
        document.getElementById('mandiri-preview-aset-terpilih').classList.remove('hidden');

        const inputNama   = document.getElementById('mandiri-f-nama');
        const inputDept   = document.getElementById('mandiri-f-dept');
        const inputLokasi = document.getElementById('mandiri-f-lokasi-ruang');
        const inputKontak = document.getElementById('mandiri-f-kontak');
        const hidSubDept  = document.getElementById('mandiri-f-subdept-hidden');
        const hidRuang    = document.getElementById('mandiri-f-ruangan-hidden');

        function formatLokasiRuang(lok, rng) {
            if (!lok && !rng) return 'Lokasi Kerja';
            if (lok && rng) return `${lok} - Ruang ${rng}`;
            return lok || rng;
        }

        function formatDepartemen(dept, sub) {
            if (!dept && !sub) return 'Operasional';
            if (dept && sub) return `${dept} - ${sub}`;
            return dept || sub;
        }

        inputNama.value   = 'Memuat nama pemakai...';
        inputDept.value   = 'Memuat departemen & sub divisi...';
        inputLokasi.value = 'Memuat lokasi & ruangan...';

        fetch(`/servis/aset-info/${item.id}`)
            .then(r => r.json())
            .then(res => {
                const namaVal    = res.pemakai || item.auto_pemakai || item.pemakai || 'User Pemegang Terdaftar';
                const deptVal    = res.departemen || item.auto_departemen || item.departemen || 'Operasional';
                const subDeptVal = res.sub_departemen || item.auto_sub_departemen || item.sub_departemen || item.sub_dept || '';
                const lokasiVal  = res.lokasi || item.auto_lokasi || item.lokasi || 'Lokasi Kerja';
                const ruangVal   = res.ruangan || item.auto_ruangan || item.ruangan || item.ruang || '';

                inputNama.value   = namaVal;
                inputDept.value   = formatDepartemen(deptVal, subDeptVal);
                inputLokasi.value = formatLokasiRuang(lokasiVal, ruangVal);

                if (hidSubDept) hidSubDept.value = subDeptVal;
                if (hidRuang)   hidRuang.value   = ruangVal;

                if (res.kontak || item.auto_kontak || item.kontak) {
                    inputKontak.value = res.kontak || item.auto_kontak || item.kontak;
                }

                if (res.spesifikasi) {
                    document.getElementById('mandiri-prev-proc').textContent    = res.spesifikasi.processor || '—';
                    document.getElementById('mandiri-prev-ram').textContent     = res.spesifikasi.ram || '—';
                    document.getElementById('mandiri-prev-storage').textContent = res.spesifikasi.storage || '—';
                    document.getElementById('mandiri-prev-os').textContent      = res.spesifikasi.os || '—';
                }

                hapusStatusMerah(inputNama);
                hapusStatusMerah(inputDept);
                hapusStatusMerah(inputLokasi);
            })
            .catch(() => {
                inputNama.value   = item.nama_pengguna || item.current_holder || 'User Terdaftar';
                inputDept.value   = item.departemen || 'Operasional';
                inputLokasi.value = item.lokasi || 'Kantor';
            });
    }

    function batalkanPilihanMandiriAset() {
        document.getElementById('mandiri-selected-aset-id').value = '';
        document.getElementById('mandiri-preview-aset-terpilih').classList.add('hidden');
        document.getElementById('wrap-mandiri-search-device').classList.remove('hidden');
        mandiriInput.value = '';
        mandiriInput.focus();

        document.getElementById('mandiri-f-nama').value = '';
        document.getElementById('mandiri-f-kontak').value = '';
        document.getElementById('mandiri-f-dept').value = '';
        document.getElementById('mandiri-f-lokasi-ruang').value = '';
        document.getElementById('mandiri-f-subdept-hidden').value = '';
        document.getElementById('mandiri-f-ruangan-hidden').value = '';
        document.getElementById('mandiri-f-keluhan').value = '';
        document.getElementById('mandiri-f-woli').value = '';
        document.getElementById('mandiri-alert-error').classList.add('hidden');
    }

    function mulaiValidasiMandiriAlur() {
        const asetId      = document.getElementById('mandiri-selected-aset-id').value;
        const elAsetInput = document.getElementById('mandiri-input-search');
        const elNama      = document.getElementById('mandiri-f-nama');
        const elDept      = document.getElementById('mandiri-f-dept');
        const elLokasi    = document.getElementById('mandiri-f-lokasi-ruang');
        const elKeluhan   = document.getElementById('mandiri-f-keluhan');
        const elTenggat   = document.getElementById('mandiri-f-tenggat');
        const jalur       = document.getElementById('mandiri-f-jalur').value;
        const elVendor    = document.getElementById('mandiri-f-vendor');
        const elTim       = document.getElementById('mandiri-f-assigned');
        const isSelf      = document.getElementById('mandiri-self-handled')?.checked || false;
        const noWoli      = document.getElementById('mandiri-f-woli').value.trim();

        const isSupervisorOrAdmin = ['supervisor', 'admin'].includes(String(currentUserRole || '').toLowerCase());

        let adaError = false;
        let elemenPertama = null;

        if (!asetId) {
            beriStatusMerah(elAsetInput);
            adaError = true;
            if (!elemenPertama) elemenPertama = elAsetInput;
        } else {
            hapusStatusMerah(elAsetInput);
        }

        [
            { el: elNama,    name: 'Nama Pemakai' },
            { el: elDept,    name: 'Departemen' },
            { el: elLokasi,  name: 'Lokasi Unit' },
            { el: elKeluhan, name: 'Keluhan Unit' },
            { el: elTenggat, name: 'Tenggat Selesai' }
        ].forEach(item => {
            if (!item.el.value.trim()) {
                beriStatusMerah(item.el);
                adaError = true;
                if (!elemenPertama) elemenPertama = item.el;
            } else {
                hapusStatusMerah(item.el);
            }
        });

        if (jalur === 'vendor' && !elVendor.value.trim()) {
            beriStatusMerah(elVendor);
            adaError = true;
            if (!elemenPertama) elemenPertama = elVendor;
        }

        if (jalur === 'internal' && isSupervisorOrAdmin && !isSelf && (!elTim || !elTim.value)) {
            beriStatusMerah(elTim);
            adaError = true;
            if (!elemenPertama) elemenPertama = elTim;
        }

        if (adaError) {
            const alertBox = document.getElementById('mandiri-alert-error');
            const alertMsg = document.getElementById('mandiri-alert-msg');
            alertMsg.textContent = !asetId 
                ? 'Silakan cari dan pilih unit perangkat terlebih dahulu!' 
                : 'Mohon lengkapi seluruh kolom yang berwarna merah!';
            alertBox.classList.remove('hidden');

            if (elemenPertama) {
                elemenPertama.scrollIntoView({ behavior: 'smooth', block: 'center' });
                elemenPertama.focus();
            }
            return;
        }

        document.getElementById('mandiri-alert-error').classList.add('hidden');

        if (!noWoli) {
            document.getElementById('mandiri-modal-reminder-woli').classList.remove('hidden');
        } else {
            lanjutKeMandiriKonfirmasiAkhir();
        }
    }

    function tutupMandiriReminderWoli() {
        document.getElementById('mandiri-modal-reminder-woli').classList.add('hidden');
        const woliInput = document.getElementById('mandiri-f-woli');
        woliInput.focus();
        woliInput.classList.add('ring-2', 'ring-amber-400');
        setTimeout(() => woliInput.classList.remove('ring-2', 'ring-amber-400'), 2000);
    }

    function lanjutKeMandiriKonfirmasiAkhir() {
        document.getElementById('mandiri-modal-reminder-woli').classList.add('hidden');

        const namaBarang = document.getElementById('mandiri-prev-nama-barang').textContent;
        const noAset     = document.getElementById('mandiri-prev-no-aset').textContent;
        const nama       = document.getElementById('mandiri-f-nama').value.trim();
        const kontak     = document.getElementById('mandiri-f-kontak').value.trim();
        const dept       = document.getElementById('mandiri-f-dept').value.trim();
        const lokasi     = document.getElementById('mandiri-f-lokasi-ruang').value.trim();
        const noWoli     = document.getElementById('mandiri-f-woli').value.trim();
        const jalur      = document.getElementById('mandiri-f-jalur').value;
        const isSelf     = document.getElementById('mandiri-self-handled')?.checked || false;
        const isSupervisorOrAdmin = ['supervisor', 'admin'].includes(String(currentUserRole || '').toLowerCase());

        let pelaksana = '';
        if (jalur === 'vendor') {
            pelaksana = 'Vendor: ' + document.getElementById('mandiri-f-vendor').value.trim();
        } else if (isSelf) {
            pelaksana = 'Langsung oleh Supervisor';
        } else if (!isSupervisorOrAdmin) {
            pelaksana = 'Dikerjakan Mandiri oleh Tim (Anda)';
        } else {
            const timSel = document.getElementById('mandiri-f-assigned');
            pelaksana = timSel.options[timSel.selectedIndex]?.text || '-';
        }

        document.getElementById('mandiri-cek-perangkat').textContent = `${namaBarang} (${noAset})`;
        document.getElementById('mandiri-cek-pelapor').textContent   = nama;
        document.getElementById('mandiri-cek-kontak').textContent    = kontak ? kontak : '—';
        document.getElementById('mandiri-cek-dept').textContent      = dept;
        document.getElementById('mandiri-cek-lokasi').textContent    = lokasi;
        document.getElementById('mandiri-cek-teknisi').textContent   = pelaksana;
        document.getElementById('mandiri-cek-woli').textContent      = noWoli ? noWoli : '— (Tanpa Tiket Woli)';

        document.getElementById('mandiri-modal-konfirmasi-data').classList.remove('hidden');
    }

    function tutupMandiriKonfirmasiData() {
        document.getElementById('mandiri-modal-konfirmasi-data').classList.add('hidden');
    }

    function eksekusiKirimFormMandiri() {
        document.getElementById('mandiri-modal-konfirmasi-data').classList.add('hidden');
        document.getElementById('form-servis-mandiri').submit();
    }

    document.addEventListener('click', function(e) {
        if (!e.target.closest('#wrap-assign-checkpoints')) {
            dropdownAssignCp?.classList.add('hidden');
        }
        if (!e.target.closest('#mandiri-wrap-checkpoints')) {
            dropdownCp?.classList.add('hidden');
        }
        const customDialog = document.getElementById('modal-servis-dialog-custom');
        if (customDialog && e.target === customDialog) {
            tutupServisDialogCustom();
        }
    });
</script>