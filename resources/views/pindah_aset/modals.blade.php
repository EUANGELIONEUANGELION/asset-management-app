@php
    $readyAsets = $asetTerdistribusi ?? collect();
    $daftarDisposisi = $daftarDisposisi ?? \App\Models\Aset::daftarDisposisi();
    $isSpvAdminModal = in_array(strtolower(Auth::user()->role ?? ''), ['supervisor', 'admin'], true);
@endphp

{{-- ── MODAL KONFIRMASI GLOBAL ── --}}
<div id="modal-confirm-aksi" class="fixed inset-0 bg-black/60 z-[140] flex items-center justify-center hidden backdrop-blur-xs p-4 animate-fadeIn">
    <div class="bg-white rounded-xl shadow-2xl w-full max-w-sm overflow-hidden border border-gray-200" onclick="event.stopPropagation()">
        <div id="confirm-aksi-header" class="bg-[#1ab394] px-5 py-3 text-white flex justify-between items-center shrink-0">
            <h4 id="confirm-aksi-title" class="font-bold text-xs uppercase m-0 flex items-center gap-1.5">
                <i class="fa fa-question-circle"></i> Konfirmasi Tindakan
            </h4>
            <button type="button" onclick="window.tutupModalConfirmAksi()" class="bg-transparent border-0 text-white text-base cursor-pointer outline-none leading-none">&times;</button>
        </div>
        <div class="p-5 text-xs text-gray-600 bg-white space-y-3">
            <p id="confirm-aksi-message" class="m-0 leading-relaxed font-medium">Apakah Anda yakin ingin melanjutkan tindakan ini?</p>
            <div class="bg-amber-50 border border-amber-200 p-2.5 rounded text-amber-800 text-[11px] leading-relaxed flex items-start gap-2">
                <i class="fa fa-warning mt-0.5 text-amber-600 shrink-0"></i>
                <span>Tindakan ini akan dicatat ke dalam Activity Audit Trail sistem.</span>
            </div>
        </div>
        <div class="flex justify-end gap-2 px-5 py-3 bg-gray-50 border-t border-gray-100">
            <button type="button" onclick="window.tutupModalConfirmAksi()" class="px-3.5 py-1.5 text-xs text-gray-600 bg-white border border-gray-300 rounded font-semibold hover:bg-gray-100 transition shadow-3xs cursor-pointer">Batal</button>
            <button type="button" id="confirm-aksi-btn-ok" class="px-4 py-1.5 text-xs text-white bg-[#1ab394] rounded font-bold border-0 cursor-pointer hover:bg-[#18a689] shadow-xs transition">Ya, Lanjutkan</button>
        </div>
    </div>
</div>

{{-- ── MODAL 1A: PILIH PERANGKAT TERDISTRIBUSI ── --}}
<div id="modal-cari-aset-prev" class="fixed inset-0 bg-black/60 z-[100] flex items-center justify-center hidden backdrop-blur-xs p-4 animate-fadeIn">
    <div class="bg-white rounded-xl shadow-2xl w-full max-w-lg overflow-hidden border border-gray-200 flex flex-col max-h-[85vh]">
        <div class="bg-[#1ab394] px-5 py-3.5 text-white flex justify-between items-center shrink-0">
            <div class="flex items-center gap-2">
                <i class="fa fa-desktop text-sm"></i>
                <h4 class="font-bold text-xs uppercase m-0">Pilih Perangkat Terdistribusi</h4>
            </div>
            <button type="button" onclick="window.bukaModalPilihAset(false)" class="text-white text-lg font-light bg-transparent border-0 cursor-pointer outline-none leading-none">&times;</button>
        </div>

        <div class="p-5 space-y-3 overflow-hidden flex flex-col flex-1 bg-white">
            <div class="bg-emerald-50 border border-emerald-200 p-2.5 rounded text-emerald-800 text-[11px] leading-relaxed flex items-start gap-2 shrink-0">
                <i class="fa fa-info-circle text-emerald-600 mt-0.5 shrink-0"></i>
                <span>Hanya unit aset yang berstatus <strong>Terdistribusi</strong> di Divisi/Departemen yang dapat ditarik kembali ke Storage TS.</span>
            </div>

            <div class="relative shrink-0">
                <input type="text" id="input-cari-prev" autocomplete="off"
                       placeholder="Ketik No. IT (QR/RFID), No. Accounting, SAP, atau Hostname..."
                       class="w-full border border-gray-300 rounded px-3.5 py-2 pl-8 pr-3 text-xs focus:outline-none focus:border-[#1ab394] font-medium font-mono text-gray-700 bg-white">
                <i class="fa fa-search absolute left-2.5 top-2.5 text-gray-400 text-xs pointer-events-none"></i>
            </div>

            <div id="hasil-cari-prev-box" class="overflow-y-auto divide-y divide-gray-100 border border-gray-200 rounded-lg bg-white custom-scroll flex-1 max-h-64">
                <div class="p-6 text-xs text-gray-400 italic text-center">
                    <i class="fa fa-barcode text-base text-gray-300 block mb-1"></i>
                    Ketik minimal 2 karakter untuk mencari unit aktif terdistribusi...
                </div>
            </div>
        </div>

        <div class="bg-gray-50 border-t border-gray-100 px-5 py-3 flex justify-end shrink-0">
            <button type="button" onclick="window.bukaModalPilihAset(false)" class="px-3.5 py-1.5 text-xs text-gray-600 bg-white border border-gray-300 rounded font-semibold hover:bg-gray-100 transition shadow-3xs cursor-pointer">
                Tutup
            </button>
        </div>
    </div>
</div>

{{-- ── MODAL 1B: FORM PELAKSANAAN PINDAH ASET KE STORAGE TS ── --}}
<div id="modal-catat-pindah" class="fixed inset-0 bg-black/60 z-[100] flex items-center justify-center hidden backdrop-blur-xs p-4 animate-fadeIn">
    <div class="bg-white rounded-xl shadow-2xl w-full max-w-4xl overflow-hidden border border-gray-200 max-h-[96vh] flex flex-col">
        
        <div class="bg-[#1ab394] px-5 py-3.5 text-white flex justify-between items-center shrink-0">
            <div class="flex items-center gap-2">
                <i class="fa fa-exchange text-sm"></i>
                <h4 id="judul-modal-pindah" class="font-bold text-xs uppercase tracking-wide m-0">Catat Pemindahan / Pengembalian ke Storage TS</h4>
            </div>
            <button type="button" onclick="window.tutupModalCatatPindah()" class="bg-transparent border-0 text-white text-lg cursor-pointer outline-none leading-none">&times;</button>
        </div>

        <form action="{{ route('pindah_aset.assign') }}" method="POST" class="m-0 flex flex-col overflow-hidden flex-1" id="form-catat-pindah" enctype="multipart/form-data">
            @csrf
            <input type="hidden" name="aset_id" id="input-selected-aset-id" required>
            <input type="hidden" name="konfirmasi_no_aset" id="input-konfirmasi-no-aset-pindah" value="">

            <div class="p-5 space-y-4 text-xs text-gray-600 bg-white overflow-y-auto flex-1 custom-scroll">
                
                {{-- 1. IDENTITAS UNIT & PEMEGANG --}}
                <div class="border border-gray-200 rounded-lg p-3.5 bg-gray-50/60 space-y-2">
                    <div class="flex justify-between items-center border-b border-gray-200 pb-2">
                        <span class="text-[10px] font-bold text-gray-500 uppercase tracking-wider flex items-center gap-1.5">
                            <i class="fa fa-desktop text-[#1ab394]"></i> Identitas Perangkat &amp; Pemegang Saat Ini
                        </span>
                        <button type="button" onclick="window.gantiPerangkat()" class="text-[11px] text-[#1ab394] hover:text-[#18a689] font-bold bg-transparent border-0 cursor-pointer flex items-center gap-1">
                            <i class="fa fa-refresh"></i> Ganti Perangkat
                        </button>
                    </div>

                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-2.5 font-mono text-xs">
                        <div class="bg-white p-2 rounded border border-gray-200 shadow-3xs">
                            <span class="text-[9px] text-gray-400 uppercase font-bold block mb-0.5">Type / Model</span>
                            <span class="font-bold text-gray-800 text-xs block truncate" id="detail-nama-barang">—</span>
                        </div>
                        <div class="bg-white p-2 rounded border border-gray-200 shadow-3xs">
                            <span class="text-[9px] text-gray-400 uppercase font-bold block mb-0.5">Kode Asset / IT</span>
                            <span class="font-bold text-emerald-800 text-xs block truncate" id="detail-rfid">—</span>
                        </div>
                        <div class="bg-white p-2 rounded border border-gray-200 shadow-3xs">
                            <span class="text-[9px] text-gray-400 uppercase font-bold block mb-0.5">No. Accounting</span>
                            <span class="font-bold text-gray-800 text-xs block truncate" id="detail-no-aset">—</span>
                        </div>
                        <div class="bg-white p-2 rounded border border-gray-200 shadow-3xs">
                            <span class="text-[9px] text-gray-400 uppercase font-bold block mb-0.5">Nomor SAP</span>
                            <span class="font-bold text-gray-800 text-xs block truncate" id="detail-no-sap">—</span>
                        </div>
                        <div class="bg-white p-2 rounded border border-gray-200 shadow-3xs">
                            <span class="text-[9px] text-gray-400 uppercase font-bold block mb-0.5">User / Pemegang</span>
                            <span class="font-bold text-gray-800 text-xs block truncate" id="detail-pemakai">—</span>
                        </div>
                        <div class="bg-white p-2 rounded border border-gray-200 shadow-3xs">
                            <span class="text-[9px] text-gray-400 uppercase font-bold block mb-0.5">Divisi</span>
                            <span class="font-bold text-gray-800 text-xs block truncate" id="detail-divisi">—</span>
                        </div>
                        <div class="bg-white p-2 rounded border border-gray-200 shadow-3xs">
                            <span class="text-[9px] text-gray-400 uppercase font-bold block mb-0.5">Departemen</span>
                            <span class="font-bold text-gray-800 text-xs block truncate" id="detail-departemen">—</span>
                        </div>
                        <div class="bg-white p-2 rounded border border-gray-200 shadow-3xs">
                            <span class="text-[9px] text-gray-400 uppercase font-bold block mb-0.5">Lokasi Penempatan</span>
                            <span class="font-bold text-emerald-800 text-xs block truncate" id="detail-lokasi">—</span>
                        </div>
                    </div>
                </div>

                {{-- 2. RINCIAN SPESIFIKASI TEKNIS HARDWARE --}}
                <div class="border border-gray-200 rounded-lg p-3.5 bg-white space-y-2">
                    <span class="text-[10px] font-bold text-gray-500 uppercase tracking-wide block pb-1.5 border-b border-gray-100 flex items-center gap-1.5">
                        <i class="fa fa-microchip text-[#1ab394]"></i> Seluruh Spesifikasi Hardware &amp; Atribut Sistem
                    </span>
                    <div id="detail-list-spesifikasi" class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 gap-2 font-mono"></div>
                </div>

                {{-- 2.5 PERBANDINGAN: KONDISI SEBELUMNYA --}}
                <div class="border border-blue-200 rounded-lg p-3.5 bg-blue-50/40 space-y-2">
                    <div class="flex justify-between items-center border-b border-blue-100 pb-2">
                        <span class="text-[10px] font-bold text-blue-900 uppercase tracking-wider flex items-center gap-1.5">
                            <i class="fa fa-history text-blue-600"></i> Kondisi Fisik Saat Registrasi Awal
                        </span>
                        <span id="badge-kondisi-registrasi" class="px-2 py-0.5 rounded text-[10px] font-bold uppercase border">
                            —
                        </span>
                    </div>
                    <div class="text-[11px] text-gray-700 bg-white p-2.5 rounded border border-blue-100 italic" id="catatan-kondisi-registrasi">
                        Memuat data kondisi registrasi...
                    </div>
                </div>

                {{-- 3. FORM PENGISIAN PENARIKAN --}}
                <div class="border border-gray-200 rounded-lg p-4 bg-gray-50/50 space-y-3">
                    <div class="font-bold text-gray-700 uppercase tracking-wider text-[10px] flex items-center gap-1.5 border-b border-gray-200 pb-2">
                        <i class="fa fa-edit text-[#1ab394]"></i> Formulir Kondisi Baru Penarikan ke Storage TS
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block font-bold text-gray-600 text-[10px] uppercase mb-1">Site / Jenis Proses <span class="text-red-500">*</span></label>
                            <select name="site" id="input-site-pindah" required onchange="window.ubahJenisProses(this.value)" class="w-full bg-white border border-gray-300 rounded px-2.5 py-1.5 text-xs text-gray-800 font-semibold cursor-pointer outline-none focus:border-[#1ab394]">
                                <option value="">-- Pilih Site --</option>
                                <option value="factory">Factory — Pengembalian</option>
                                <option value="graha">Graha — Pemindahan</option>
                            </select>
                        </div>
                        <div>
                            <label class="block font-bold text-gray-600 text-[10px] uppercase mb-1">Kondisi Fisik Baru Saat Diterima <span class="text-red-500">*</span></label>
                            <select name="kondisi_akhir" id="input-kondisi-pindah" required onchange="window.cekKondisiAkhir(this.value)" class="w-full bg-white border border-gray-300 rounded px-2.5 py-1.5 text-xs text-gray-800 font-semibold cursor-pointer outline-none focus:border-[#1ab394]">
                                <option value="aman">Aman</option>
                                <option value="dengan_catatan">Dengan Catatan</option>
                            </select>
                        </div>
                    </div>

                    <div>
                        <label class="block font-bold text-gray-600 text-[10px] uppercase mb-1"><span id="label-alasan-proses">Alasan Pemindahan / Pengembalian</span> <span class="text-red-500">*</span></label>
                        <input type="text" name="alasan_pemindahan" id="input-alasan-pindah" required placeholder="User resign / Rusak total / Upgrade unit..." class="w-full bg-white border border-gray-300 rounded px-2.5 py-1.5 text-xs text-gray-800 outline-none focus:border-[#1ab394]">
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block font-bold text-gray-600 text-[10px] uppercase mb-1">
                                Keterangan Fisik / Catatan Kerusakan 
                                <span id="label-ket-wajib" class="text-red-500 hidden">*</span>
                                <span id="label-ket-opsional" class="text-gray-400 font-normal lowercase">(opsional)</span>
                            </label>
                            <textarea name="keterangan_lapangan" id="input-keterangan-lapangan" rows="2" placeholder="Catatan fisik: kabel power, adaptor, tas, bodi lecet, keyboard error..." class="w-full bg-white border border-gray-300 rounded p-2 text-xs text-gray-800 outline-none focus:border-[#1ab394]"></textarea>
                        </div>
                        <div>
                            <label class="block font-bold text-gray-600 text-[10px] uppercase mb-1 flex items-center justify-between">
                                <span><i class="fa fa-camera text-[#1ab394] mr-1"></i> Foto Bukti Serah Terima</span>
                                <span class="text-gray-400 lowercase font-normal text-[9px]">(maks 5 foto, @ 20MB)</span>
                            </label>
                            <input type="file" name="foto_bukti[]" id="input-foto-pindah" accept="image/*" multiple onchange="window.infoFotoPindah(this)" class="w-full bg-white border border-gray-300 rounded p-1.5 text-xs cursor-pointer text-gray-700">
                            <div id="info-foto-pindah" class="mt-1.5 space-y-1"></div>
                        </div>
                    </div>

                    <div class="bg-amber-50 border border-amber-200 p-2.5 rounded text-amber-900 text-[11px] leading-relaxed flex items-start gap-2">
                        <i class="fa fa-exclamation-triangle mt-0.5 text-amber-600 shrink-0"></i>
                        <span><strong>Peringatan:</strong> Menyimpan tiket ini akan melepaskan unit dari pemegang aktif saat ini dan menempatkannya di <strong>Storage TS (Ditahan — Belum Siap Distribusi)</strong> hingga Supervisor melakukan Tindak Lanjut.</span>
                    </div>
                </div>

            </div>

            <div class="bg-gray-50 px-5 py-3 border-t border-gray-200 flex justify-end gap-2 shrink-0">
                <button type="button" onclick="window.tutupModalCatatPindah()" class="px-3.5 py-1.5 text-xs text-gray-600 bg-white border border-gray-300 rounded font-semibold cursor-pointer hover:bg-gray-100 transition shadow-3xs">Batal</button>
                <button type="submit" id="btn-submit-pindah" class="px-4 py-1.5 text-xs text-white bg-[#1ab394] hover:bg-[#18a689] rounded font-bold border-0 cursor-pointer shadow-xs transition flex items-center gap-1.5">
                    <i class="fa fa-check"></i>
                    <span id="teks-btn-proses">Simpan &amp; Masukkan ke Storage TS</span>
                </button>
            </div>
        </form>
    </div>
</div>

{{-- ── MODAL 2: TINDAK LANJUT UNIT ── --}}
<div id="modal-tindak-lanjut" class="fixed inset-0 bg-black/60 z-[120] flex items-center justify-center hidden backdrop-blur-xs p-4 animate-fadeIn">
    <div class="bg-white rounded-xl shadow-2xl w-full max-w-md overflow-hidden border border-gray-200">
        <div class="bg-[#1ab394] px-5 py-3.5 text-white flex justify-between items-center shrink-0">
            <h4 class="font-bold text-xs uppercase tracking-wide m-0 flex items-center gap-2">
                <i class="fa fa-cogs"></i> Tindak Lanjut Unit — <span id="tl-no-aset" class="font-mono"></span>
            </h4>
            <button type="button" onclick="window.tutupModalTindakLanjut()" class="bg-transparent border-0 text-white text-lg cursor-pointer outline-none leading-none">&times;</button>
        </div>

        <form id="form-tindak-lanjut" class="p-5 space-y-4 text-xs text-gray-600 bg-white m-0">
            <div>
                <label class="block font-bold text-gray-700 uppercase tracking-wide text-[10px] mb-1">Tentukan Status Unit <span class="text-red-500">*</span></label>
                <select name="disposisi" id="tl-select-disposisi" onchange="window.updatePreviewPeringatanTindakLanjut(this.value)" class="w-full bg-white border border-gray-300 rounded px-2.5 py-2 text-xs font-semibold cursor-pointer outline-none focus:border-[#1ab394]">
                    <option value="" disabled selected>-- Pilih Status Unit --</option>
                    <option value="siap_distribusi" id="opt-siap-distribusi">Aktif (Siap Distribusi)</option>
                    <option value="liquidated">Liquidated</option>
                    <option value="dijual">Terjual</option>
                </select>

                <div id="warn-rusak-berat" class="bg-red-50 border border-red-200 p-2.5 rounded text-red-700 text-[11px] leading-relaxed mt-2 flex items-start gap-2 hidden">
                    <i class="fa fa-times-circle mt-0.5 text-red-500 shrink-0"></i>
                    <span><strong>Peringatan Validasi:</strong> Unit dengan kondisi <strong>Dengan Catatan (Rusak Berat / Total)</strong> dilarang dialihkan ke status "Aktif (Siap Distribusi)".</span>
                </div>

                <div id="preview-warning-tl" class="hidden mt-2.5 p-2.5 rounded border text-[11px] leading-relaxed flex items-start gap-2">
                    <i id="preview-warning-tl-icon" class="fa fa-exclamation-triangle mt-0.5 shrink-0"></i>
                    <span id="preview-warning-tl-text"></span>
                </div>
            </div>

            <div class="bg-amber-50 border border-amber-200 p-2.5 rounded text-amber-800 text-[11px] leading-relaxed flex items-start gap-2">
                <i class="fa fa-shield mt-0.5 text-amber-600 shrink-0"></i>
                <span>Setelah memilih status, Anda akan diminta <strong>mengonfirmasi dua tahap</strong> dan mengetik nomor aset sebelum perubahan dieksekusi.</span>
            </div>

            <div class="flex justify-end gap-2 border-t border-gray-100 pt-3">
                <button type="button" onclick="window.tutupModalTindakLanjut()" class="px-3.5 py-1.5 text-xs text-gray-600 bg-white border border-gray-300 rounded font-semibold cursor-pointer hover:bg-gray-100 transition shadow-3xs">Batal</button>
                <button type="submit" id="btn-submit-tindak-lanjut" class="px-4 py-1.5 text-xs text-white bg-[#1ab394] rounded hover:bg-[#18a689] font-bold border-0 cursor-pointer shadow-xs transition">
                    Lanjutkan
                </button>
            </div>
        </form>
    </div>
</div>

{{-- ── MODAL REVIEW ROLLBACK OFFICER (SUPERVISOR / ADMIN) ── --}}
<div id="modal-approve-rollback" class="fixed inset-0 bg-black/60 z-[150] flex items-center justify-center hidden backdrop-blur-xs p-4 animate-fadeIn">
    <div class="bg-white rounded-xl shadow-2xl w-full max-w-sm overflow-hidden border border-gray-200" onclick="event.stopPropagation()">
        <div id="arb-modal-header" class="bg-emerald-600 px-5 py-3 text-white flex justify-between items-center">
            <h4 id="arb-modal-title" class="font-bold text-xs uppercase m-0 flex items-center gap-2">
                <i class="fa fa-gavel"></i> Konfirmasi Persetujuan Rollback
            </h4>
            <button type="button" onclick="window.tutupModalApproveRollback()" class="bg-transparent border-0 text-white text-lg cursor-pointer leading-none">&times;</button>
        </div>
        <div class="p-5 space-y-3 text-xs text-gray-700">
            <input type="hidden" id="arb-keputusan" value="setuju">
            <p id="arb-modal-desc" class="m-0 text-gray-700 leading-relaxed font-medium"></p>
            <div>
                <label class="block font-bold text-gray-700 text-[10px] uppercase mb-1">Catatan Admin / Supervisor</label>
                <textarea id="arb-catatan" rows="2" placeholder="Catatan persetujuan / penolakan..." class="w-full border border-gray-300 rounded p-2 text-xs"></textarea>
            </div>
        </div>
        <div class="px-5 py-3 bg-gray-50 border-t border-gray-100 flex justify-end gap-2">
            <button type="button" onclick="window.tutupModalApproveRollback()" class="px-3.5 py-1.5 text-xs text-gray-600 bg-white border border-gray-300 rounded font-semibold cursor-pointer">Batal</button>
            <button type="button" id="arb-btn-submit" onclick="window.submitApproveRollback()" class="px-4 py-1.5 text-xs text-white bg-emerald-600 rounded font-bold border-0 cursor-pointer">Eksekusi</button>
        </div>
    </div>
</div>

{{-- ── MODAL KONFIRMASI GANDA (2 TAHAP) — dipakai untuk SEMUA tindakan ── --}}
<div id="modal-konfirmasi-ganda" class="fixed inset-0 bg-black/60 z-[160] flex items-center justify-center hidden backdrop-blur-xs p-4 animate-fadeIn">
    <div class="bg-white rounded-xl shadow-2xl w-full max-w-md overflow-hidden border border-gray-200" onclick="event.stopPropagation()">
        <div id="kg-header" class="bg-red-600 px-5 py-3.5 text-white flex justify-between items-center shrink-0">
            <h4 class="font-bold text-xs uppercase tracking-wide m-0 flex items-center gap-2">
                <i id="kg-header-icon" class="fa fa-exclamation-triangle"></i>
                <span id="kg-judul-header">Peringatan</span>
            </h4>
            <span id="kg-langkah" class="text-[10px] font-bold bg-white/20 rounded px-2 py-0.5">Tahap 1 / 2</span>
        </div>

        {{-- TAHAP 1: PERINGATAN LENGKAP --}}
        <div id="kg-tahap-1" class="p-5 text-xs text-gray-700 space-y-3">
            <div class="flex items-start gap-3">
                <div id="kg-icon-box" class="w-10 h-10 rounded-full bg-red-100 text-red-600 flex items-center justify-center shrink-0 text-lg">
                    <i id="kg-icon" class="fa fa-warning"></i>
                </div>
                <div class="min-w-0">
                    <h4 id="kg-judul" class="font-bold text-sm text-gray-800 m-0">Apakah Anda yakin?</h4>
                    <p id="kg-pesan" class="text-gray-500 text-xs mt-1 m-0 leading-relaxed"></p>
                </div>
            </div>

            <div class="bg-gray-50 border border-gray-200 rounded px-3 py-2 font-mono text-[11px] text-gray-700">
                Unit: <b id="kg-no-aset-1" class="text-gray-900"></b>
            </div>

            <ul id="kg-daftar" class="m-0 pl-4 space-y-1 text-[11px] leading-relaxed text-gray-600 list-disc"></ul>

            <div id="kg-catatan-box" class="border p-2.5 rounded text-[11px] leading-relaxed flex items-start gap-2 bg-red-50 border-red-200 text-red-800">
                <i class="fa fa-warning mt-0.5 shrink-0"></i>
                <span id="kg-catatan"></span>
            </div>
        </div>

        {{-- TAHAP 2: ALASAN (JIKA ROLLBACK) & KETIK NOMOR ASET --}}
        <div id="kg-tahap-2" class="hidden p-5 text-xs text-gray-700 space-y-3">
            <div id="kg-alasan-wrap" class="hidden space-y-1">
                <label class="block font-bold text-gray-700 text-[10px] uppercase">Alasan Pembatalan / Rollback <span class="text-red-500">*</span></label>
                <textarea id="kg-alasan" rows="2" placeholder="Tuliskan alasan pembatalan status final (misal: salah input, batal lelang)..."
                          class="w-full border border-gray-300 rounded px-3 py-1.5 text-xs outline-none focus:border-red-400"></textarea>
            </div>
            <p class="m-0 leading-relaxed">
                Konfirmasi akhir. Untuk melanjutkan, ketik nomor aset
                <b id="kg-no-aset-2" class="font-mono text-gray-900 select-all"></b>
                pada kolom di bawah ini.
            </p>
            <input type="text" id="kg-input" autocomplete="off" spellcheck="false"
                   placeholder="Ketik nomor aset persis seperti di atas..."
                   class="w-full border-2 border-gray-300 rounded px-3 py-2 text-xs font-mono font-bold outline-none focus:border-red-400">
            <div id="kg-hint" class="text-[10px] text-gray-400 flex items-center gap-1">
                <i class="fa fa-lock"></i> Tombol eksekusi aktif setelah nomor aset cocok persis.
            </div>
        </div>

        <div class="px-5 py-3 bg-gray-50 border-t border-gray-100 flex justify-end gap-2">
            <button type="button" id="kg-btn-batal" onclick="window.tutupKonfirmasiGanda()" class="px-3.5 py-1.5 text-xs text-gray-600 bg-white border border-gray-300 rounded font-semibold cursor-pointer hover:bg-gray-100 transition shadow-3xs">Batal</button>
            <button type="button" id="kg-btn-kembali" onclick="window.kgKeTahap(1)" class="hidden px-3.5 py-1.5 text-xs text-gray-600 bg-white border border-gray-300 rounded font-semibold cursor-pointer hover:bg-gray-100 transition shadow-3xs">Kembali</button>
            <button type="button" id="kg-btn-lanjut" onclick="window.kgKeTahap(2)" class="px-4 py-1.5 text-xs text-white bg-red-600 hover:bg-red-700 rounded font-bold border-0 cursor-pointer shadow-xs transition">Saya Mengerti, Lanjutkan</button>
            <button type="button" id="kg-btn-eksekusi" onclick="window.eksekusiKonfirmasiGanda()" disabled class="hidden px-4 py-1.5 text-xs text-white bg-red-600 hover:bg-red-700 rounded font-bold border-0 cursor-pointer shadow-xs transition disabled:opacity-40 disabled:cursor-not-allowed">Eksekusi Sekarang</button>
        </div>
    </div>
</div>

{{-- ── MODAL 5: LOG RIWAYAT & AUDIT TRAIL LENGKAP SPEK ── --}}
<div id="modal-histori-pindah" class="fixed inset-0 bg-black/60 z-[90] flex items-center justify-center hidden backdrop-blur-xs p-4 animate-fadeIn overflow-y-auto">
    <div class="bg-white rounded-xl shadow-2xl w-full max-w-2xl overflow-hidden border border-gray-200 max-h-[92vh] flex flex-col">
        <div class="bg-[#1ab394] px-4 py-3 text-white flex justify-between items-center shrink-0">
            <h4 class="font-bold text-xs uppercase m-0 flex items-center gap-2">
                <i class="fa fa-clock-o"></i> Log Riwayat Pindah &amp; Status Unit
            </h4>
            <button type="button" onclick="window.tutupModalHistoriPindah()" class="text-white text-lg font-light bg-transparent border-0 cursor-pointer outline-none leading-none">&times;</button>
        </div>
        <div class="p-5 space-y-4 overflow-y-auto flex-1 bg-white text-xs text-gray-600 custom-scroll">
            <div>
                <h5 class="text-[10px] font-bold text-gray-400 uppercase tracking-wider mb-2 flex items-center gap-1.5">
                    <i class="fa fa-info-circle text-[#1ab394]"></i> Identitas Administrasi
                </h5>
                <div id="pindah-identitas-content" class="bg-gray-50 border border-gray-200 rounded p-3 text-xs font-mono"></div>
            </div>
            
            <div>
                <h5 class="text-[10px] font-bold text-gray-400 uppercase tracking-wider mb-2 flex items-center gap-1.5">
                    <i class="fa fa-microchip text-[#1ab394]"></i> Spesifikasi Teknis Perangkat
                </h5>
                <div id="pindah-spek-content" class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 gap-2 font-mono text-[11px]"></div>
            </div>

            <div>
                <h5 class="text-[10px] font-bold text-gray-400 uppercase tracking-wider mb-2 flex items-center gap-1.5">
                    <i class="fa fa-list text-[#1ab394]"></i> Kronologi Aktivitas Audit
                </h5>
                <div class="max-h-[220px] overflow-y-auto pr-1">
                    <ul id="pindah-timeline" class="relative border-l-2 border-gray-200 list-none p-0 pl-4 my-2 space-y-3 text-xs"></ul>
                </div>
            </div>
        </div>
        <div class="flex justify-end bg-gray-50 px-5 py-3 border-t border-gray-100 shrink-0">
            <button type="button" onclick="window.tutupModalHistoriPindah()" class="px-3.5 py-1.5 text-xs text-gray-600 bg-white border border-gray-300 rounded font-semibold hover:bg-gray-100 transition shadow-3xs cursor-pointer">Tutup</button>
        </div>
    </div>
</div>

{{-- ── MODAL 6: ZOOM FOTO / QR CODE ── --}}
<div id="qr-zoom-modal" class="fixed inset-0 bg-black/60 z-[130] flex items-center justify-center hidden backdrop-blur-xs p-4 animate-fadeIn" onclick="window.hidePhotoZoom()">
    <div class="bg-white rounded-xl shadow-2xl w-full max-w-sm p-5 text-center flex flex-col items-center gap-3 border border-gray-100" onclick="event.stopPropagation()">
        <div class="flex justify-between items-center border-b border-gray-100 pb-2 w-full">
            <h4 id="zoom-title-teks" class="text-gray-700 font-bold text-xs uppercase tracking-wider m-0">PRATINJAU DOKUMENTASI</h4>
            <button type="button" onclick="window.hidePhotoZoom()" class="bg-transparent border-0 text-gray-400 text-lg cursor-pointer outline-none leading-none">&times;</button>
        </div>
        <div class="w-full aspect-square bg-gray-50 border border-gray-100 rounded-lg overflow-hidden flex items-center justify-center p-1 shadow-inner">
            <img id="qr-zoom-img" src="" class="max-w-full max-h-full object-contain select-none">
        </div>
        <div id="qr-zoom-text" class="w-full bg-gray-50 border border-gray-100 text-gray-600 font-mono text-[10px] font-bold py-2 px-3 rounded-lg break-all"></div>
        <button type="button" onclick="window.hidePhotoZoom()" class="w-full bg-gray-100 hover:bg-gray-200 text-gray-700 font-bold py-2 rounded text-xs border-0 cursor-pointer transition shadow-3xs">Tutup Tampilan</button>
    </div>
</div>

<script>
var _isSpvAdminModal       = {{ $isSpvAdminModal ? 'true' : 'false' }};
var _confirmCallback       = null;
var _tlCurrentAsetId       = null;
var _btCurrentTiketId      = null;
var _arbAsetId             = null;
var _pindahConfirmedSubmit = false;
let timerPrevSearch        = null;

const inputSearchPrev = document.getElementById('input-cari-prev');
const boxHasilPrev    = document.getElementById('hasil-cari-prev-box');

function cekKondisiAkhir(val) {
    var wajib = (val === 'dengan_catatan');
    var w = document.getElementById('label-ket-wajib');
    var o = document.getElementById('label-ket-opsional');
    var ta = document.getElementById('input-keterangan-lapangan');
    if (w) w.classList.toggle('hidden', !wajib);
    if (o) o.classList.toggle('hidden', wajib);
    if (ta) ta.required = wajib;
}
window.cekKondisiAkhir = cekKondisiAkhir;

function updatePreviewPeringatanTindakLanjut(val) {
    var box  = document.getElementById('preview-warning-tl');
    var icon = document.getElementById('preview-warning-tl-icon');
    var text = document.getElementById('preview-warning-tl-text');
    if (!box || !text) return;

    if (!val) {
        box.classList.add('hidden');
        return;
    }

    box.classList.remove('hidden');
    if (val === 'siap_distribusi') {
        box.className = 'mt-2.5 p-2.5 rounded border text-[11px] leading-relaxed flex items-start gap-2 bg-emerald-50 border-emerald-200 text-emerald-900';
        if (icon) icon.className = 'fa fa-check-circle mt-0.5 text-emerald-600 shrink-0';
        text.innerHTML = '<strong>Dampak Status Aktif:</strong> Unit akan ditandai <strong>Siap Distribusi</strong> dan langsung muncul di menu <em>Distribusi Barang</em> untuk dialokasikan ke user baru.';
    } else if (val === 'dijual') {
        box.className = 'mt-2.5 p-2.5 rounded border text-[11px] leading-relaxed flex items-start gap-2 bg-red-50 border-red-200 text-red-900';
        if (icon) icon.className = 'fa fa-exclamation-triangle mt-0.5 text-red-600 shrink-0';
        text.innerHTML = '<strong>Peringatan Status Final (Terjual):</strong> Unit dikunci permanen sebagai <strong>Terjual</strong>, tidak dapat didistribusikan maupun dipinjamkan kembali.';
    } else if (val === 'liquidated') {
        box.className = 'mt-2.5 p-2.5 rounded border text-[11px] leading-relaxed flex items-start gap-2 bg-red-50 border-red-200 text-red-900';
        if (icon) icon.className = 'fa fa-exclamation-triangle mt-0.5 text-red-600 shrink-0';
        text.innerHTML = '<strong>Peringatan Status Final (Liquidated):</strong> Unit dilepas permanen dari inventaris aktif dan tidak dapat didistribusikan maupun dipinjamkan kembali.';
    }
}
window.updatePreviewPeringatanTindakLanjut = updatePreviewPeringatanTindakLanjut;

function tampilkanConfirmAksi(title, msg, onConfirm, isDanger) {
    document.getElementById('confirm-aksi-title').textContent = title;
    document.getElementById('confirm-aksi-message').textContent = msg;
    var btn = document.getElementById('confirm-aksi-btn-ok');
    btn.className = 'px-4 py-1.5 text-xs text-white rounded font-bold border-0 cursor-pointer shadow-xs transition ' + (isDanger ? 'bg-red-600 hover:bg-red-700' : 'bg-[#1ab394] hover:bg-[#18a689]');
    _confirmCallback = onConfirm;
    document.getElementById('modal-confirm-aksi').classList.remove('hidden');
    document.body.style.overflow = 'hidden';
}
window.tampilkanConfirmAksi = tampilkanConfirmAksi;

function tutupModalConfirmAksi() {
    document.getElementById('modal-confirm-aksi').classList.add('hidden');
    document.body.style.overflow = '';
    _confirmCallback = null;
}
window.tutupModalConfirmAksi = tutupModalConfirmAksi;

document.getElementById('confirm-aksi-btn-ok')?.addEventListener('click', function () {
    var cb = _confirmCallback;
    tutupModalConfirmAksi();
    if (typeof cb === 'function') cb();
});

function bukaModalPilihAset(buka) {
    const m = document.getElementById('modal-cari-aset-prev');
    if (buka) {
        m.classList.remove('hidden');
        document.body.style.overflow = 'hidden';
        inputSearchPrev.value = '';
        inputSearchPrev.focus();
        boxHasilPrev.innerHTML = `
            <div class="p-6 text-xs text-gray-400 italic text-center">
                <i class="fa fa-barcode text-base text-gray-300 block mb-1"></i>
                Ketik minimal 2 karakter untuk mencari unit aktif terdistribusi...
            </div>`;
    } else {
        m.classList.add('hidden');
        document.body.style.overflow = '';
    }
}
window.bukaModalPilihAset = bukaModalPilihAset;

inputSearchPrev?.addEventListener('input', function() {
    clearTimeout(timerPrevSearch);
    const q = this.value.trim();

    if (q.length < 2) {
        boxHasilPrev.innerHTML = `
            <div class="p-6 text-xs text-gray-400 italic text-center">
                <i class="fa fa-barcode text-base text-gray-300 block mb-1"></i>
                Ketik minimal 2 karakter untuk mencari unit aktif terdistribusi...
            </div>`;
        return;
    }

    timerPrevSearch = setTimeout(() => {
        fetch(`{{ route('pindah_aset.search_aset') }}?q=${encodeURIComponent(q)}`)
            .then(r => r.json())
            .then(data => {
                if (!data || data.length === 0) {
                    boxHasilPrev.innerHTML = `
                        <div class="p-6 text-xs text-gray-400 italic text-center">
                            <i class="fa fa-info-circle text-base text-gray-300 block mb-1"></i>
                            Tidak ditemukan perangkat aktif terdistribusi yang cocok.
                        </div>`;
                } else {
                    boxHasilPrev.innerHTML = data.map(item => {
                        const deptTeks   = item.departemen ? ` - ${item.departemen}` : '';
                        const isDisabled = !item.boleh_dipindah;
                        const btnTeks    = isDisabled ? 'Terkunci' : 'Pilih &rarr;';
                        const btnClass   = isDisabled 
                            ? 'bg-gray-300 text-gray-500 cursor-not-allowed' 
                            : 'bg-[#1ab394] group-hover:bg-[#18a689] text-white cursor-pointer';

                        return `
                            <div class="p-3 hover:bg-emerald-50/70 transition flex items-center justify-between group">
                                <div class="min-w-0 pr-3">
                                    <div class="font-mono font-bold text-xs text-emerald-800 break-all leading-tight">
                                        IT: ${item.rfid_code} &bull; Acc: ${item.no_aset} &bull; SAP: ${item.no_sap}
                                    </div>
                                    <div class="text-[11px] text-gray-800 font-semibold mt-0.5 truncate">
                                        ${item.nama_barang} (SN: ${item.serial_no})
                                    </div>
                                    <div class="text-[11px] text-gray-600 mt-1 space-y-0.5 font-sans">
                                        <div class="flex items-center gap-1.5 font-bold text-gray-800 break-all leading-tight">
                                            <i class="fa fa-user text-gray-400 text-[10px] w-3 text-center shrink-0"></i>
                                            <span>${item.pemakai}</span>
                                        </div>
                                        <div class="flex items-center gap-1.5 text-gray-700 break-all leading-tight">
                                            <i class="fa fa-building text-gray-400 text-[10px] w-3 text-center shrink-0"></i>
                                            <span>${item.divisi}${deptTeks}</span>
                                        </div>
                                        <div class="flex items-center gap-1.5 text-gray-600 break-all leading-tight">
                                            <i class="fa fa-map-marker text-gray-400 text-[10px] w-3 text-center shrink-0"></i>
                                            <span>${item.lokasi}</span>
                                        </div>
                                        <div class="flex items-center gap-1.5 text-xs text-emerald-700 font-semibold">
                                            <i class="fa fa-heartbeat text-emerald-500 text-[10px] w-3 text-center shrink-0"></i>
                                            <span>Kondisi Fisik: <b>${item.kondisi_fisik}</b></span>
                                        </div>
                                    </div>
                                    ${isDisabled ? `<div class="text-[9px] text-red-500 font-bold mt-1">${item.pesan_validasi}</div>` : ''}
                                </div>
                                <button type="button" 
                                        ${isDisabled ? 'disabled' : `onclick="window.pilihUnitAset(${item.id})"`}
                                        class="${btnClass} text-[10px] font-bold px-3 py-1.5 rounded shadow-3xs shrink-0 flex items-center gap-1 border-0">
                                    ${btnTeks}
                                </button>
                            </div>
                        `;
                    }).join('');
                }
            })
            .catch(() => {});
    }, 200);
});

function pilihUnitAset(asetId) {
    bukaModalPilihAset(false);
    _pindahConfirmedSubmit = false;

    fetch(`{{ url('master-aset/pindah-aset/get-aset-detail') }}/${asetId}`)
        .then(r => r.json())
        .then(d => {
            if (d.error) {
                alert('Peringatan: ' + d.error);
                return;
            }

            document.getElementById('input-selected-aset-id').value = d.id;
            document.getElementById('input-konfirmasi-no-aset-pindah').value = '';

            const setTxt = (id, val) => {
                const el = document.getElementById(id);
                if (el) el.textContent = val || '—';
            };

            setTxt('detail-nama-barang', d.nama_barang);
            setTxt('detail-rfid', d.rfid_code);
            setTxt('detail-no-aset', d.no_aset);
            setTxt('detail-no-sap', d.no_sap);
            setTxt('detail-pemakai', d.pemakai);
            setTxt('detail-divisi', d.divisi);
            setTxt('detail-departemen', d.departemen || '—');
            setTxt('detail-lokasi', d.lokasi);

            const badgeReg = document.getElementById('badge-kondisi-registrasi');
            const catReg   = document.getElementById('catatan-kondisi-registrasi');

            if (badgeReg) {
                badgeReg.textContent = d.kondisi_registrasi || 'Aman';
                if (d.kondisi_registrasi === 'Dengan Catatan') {
                    badgeReg.className = 'px-2 py-0.5 rounded text-[10px] font-bold uppercase border bg-amber-50 text-amber-700 border-amber-200';
                } else {
                    badgeReg.className = 'px-2 py-0.5 rounded text-[10px] font-bold uppercase border bg-emerald-50 text-emerald-700 border-emerald-200';
                }
            }

            if (catReg) {
                catReg.textContent = d.catatan_registrasi || 'Tidak ada catatan kondisi khusus saat registrasi awal.';
            }

            const selKondisi = document.getElementById('input-kondisi-pindah');
            if (selKondisi) {
                selKondisi.value = (d.kondisi_kode === 'dengan_catatan') ? 'dengan_catatan' : 'aman';
                cekKondisiAkhir(selKondisi.value);
            }

            const txtKet = document.getElementById('input-keterangan-lapangan');
            if (txtKet) {
                txtKet.value = (d.catatan_fisik && d.catatan_fisik !== '—') ? d.catatan_fisik : '';
            }

            const spekWrap = document.getElementById('detail-list-spesifikasi');
            if (spekWrap) {
                if (d.spesifikasi && Object.keys(d.spesifikasi).length > 0) {
                    spekWrap.innerHTML = Object.entries(d.spesifikasi).map(([key, val]) => `
                        <div class="bg-gray-50 border border-gray-200 rounded p-2 shadow-3xs flex flex-col justify-between">
                            <span class="text-[8px] text-gray-400 uppercase font-sans font-bold block">${key}</span>
                            <b class="text-gray-800 text-[10px] break-words mt-0.5">${val}</b>
                        </div>
                    `).join('');
                } else {
                    spekWrap.innerHTML = '<div class="text-gray-400 italic text-[10px] col-span-4 py-2 text-center font-sans">Spesifikasi teknis hardware belum tercatat.</div>';
                }
            }

            const selSite = document.getElementById('input-site-pindah');
            if (selSite) selSite.value = '';
            ubahJenisProses('');
            resetFotoPindah();

            const modalForm = document.getElementById('modal-catat-pindah');
            if (modalForm) {
                modalForm.classList.remove('hidden');
                document.body.style.overflow = 'hidden';
            }
        })
        .catch(err => {
            alert('Gagal memuat detail unit: ' + err.message);
        });
}
window.pilihUnitAset = pilihUnitAset;

// ── KONFIRMASI 2 TAHAP SAAT SUBMIT PEMINDAHAN / PENGEMBALIAN KE STORAGE TS ──
document.getElementById('form-catat-pindah')?.addEventListener('submit', function (e) {
    if (_pindahConfirmedSubmit) {
        return;
    }

    e.preventDefault();
    var form = this;
    if (!form.checkValidity()) {
        form.reportValidity();
        return;
    }

    var noAset    = (document.getElementById('detail-no-aset')?.textContent || '').trim();
    var pemakai   = (document.getElementById('detail-pemakai')?.textContent || '—').trim();
    var divisi    = (document.getElementById('detail-divisi')?.textContent || '—').trim();
    var siteVal   = (document.getElementById('input-site-pindah')?.value || '').toLowerCase();
    var kondVal   = (document.getElementById('input-kondisi-pindah')?.value || 'aman');
    var alasanVal = (document.getElementById('input-alasan-pindah')?.value || '').trim();

    var namaProses = siteVal === 'factory' ? 'Pengembalian (Factory)' : 'Pemindahan (Graha)';
    var labelKond  = kondVal === 'dengan_catatan' ? 'Dengan Catatan' : 'Aman';

    var cfg = konfigAksiKritis('catat_penarikan', noAset, {
        isFormSubmit: true
    });
    cfg.judul = 'Konfirmasi ' + namaProses + ' ke Storage TS';
    cfg.pesan = 'Unit akan ditarik dari pemegang aktif dan ditempatkan di Storage TS.';
    cfg.daftar = [
        'Jenis Proses: ' + namaProses + '.',
        'Pemegang dilepas: ' + pemakai + ' (' + divisi + ') tidak lagi terikat dengan unit ini.',
        'Kondisi Fisik Baru: ' + labelKond + ' — Alasan: "' + alasanVal + '".',
        'Kesiapan Distribusi otomatis diset menjadi "Ditahan (Belum Siap Distribusi)" sampai Supervisor melakukan Tindak Lanjut.'
    ];
    cfg.catatan = 'Pastikan unit fisik dan kelengkapannya sudah diterima di Storage TS sebelum mengeksekusi.';
    cfg.teksTombol = 'Ya, Simpan ke Storage TS';

    bukaKonfirmasiGanda(cfg);
});

function tutupModalCatatPindah() {
    document.getElementById('modal-catat-pindah').classList.add('hidden');
    document.body.style.overflow = '';
}
window.tutupModalCatatPindah = tutupModalCatatPindah;

function gantiPerangkat() {
    tutupModalCatatPindah();
    setTimeout(() => {
        bukaModalPilihAset(true);
    }, 50);
}
window.gantiPerangkat = gantiPerangkat;

function bukaModalTindakLanjut(asetId, noAset, disposisiSekarang) {
    _tlCurrentAsetId = asetId;
    document.getElementById('tl-no-aset').textContent = noAset;

    var sel = document.getElementById('tl-select-disposisi');
    var pilihan = ['siap_distribusi', 'liquidated', 'dijual'];
    sel.value = pilihan.indexOf(disposisiSekarang) > -1 ? disposisiSekarang : '';
    updatePreviewPeringatanTindakLanjut(sel.value);

    fetch(`{{ url('master-aset/pindah-aset/get-aset-detail') }}/${asetId}`)
        .then(r => r.json())
        .then(d => {
            var cat = (d.catatan_fisik || '').toLowerCase();
            var isRusakBerat = (d.status === 'rusak berat' || d.status === 'rusak total' || cat.indexOf('rusak berat') > -1 || cat.indexOf('rusak total') > -1);
            var optSiap = document.getElementById('opt-siap-distribusi');
            var warnRb  = document.getElementById('warn-rusak-berat');
            if (isRusakBerat) {
                optSiap.disabled = true;
                optSiap.title = 'Kondisi fisik rusak berat tidak dapat diaktifkan kembali';
                warnRb.classList.remove('hidden');
            } else {
                optSiap.disabled = false;
                warnRb.classList.add('hidden');
            }
        });

    document.getElementById('modal-tindak-lanjut').classList.remove('hidden');
    document.body.style.overflow = 'hidden';
}
window.bukaModalTindakLanjut = bukaModalTindakLanjut;

function tutupModalTindakLanjut() {
    document.getElementById('modal-tindak-lanjut').classList.add('hidden');
    document.body.style.overflow = '';
}
window.tutupModalTindakLanjut = tutupModalTindakLanjut;

// ── Tindak lanjut: pilih status → dialog konfirmasi 2 tahap ──
document.getElementById('form-tindak-lanjut')?.addEventListener('submit', function (e) {
    e.preventDefault();

    var dispVal = document.getElementById('tl-select-disposisi').value;
    var noAset  = document.getElementById('tl-no-aset').textContent.trim();

    if (!dispVal) {
        alert('Pilih status unit terlebih dahulu (Aktif, Liquidated, atau Terjual).');
        return;
    }

    bukaKonfirmasiGanda(konfigAksiKritis(dispVal, noAset, {
        url: `{{ url('master-aset/pindah-aset/tindak-lanjut') }}/${_tlCurrentAsetId}`,
        payload: { disposisi: dispVal }
    }));
});

// ════════════════════════════════════════════════════════════
// REVIEW ROLLBACK OFFICER (SUPERVISOR / ADMIN)
// ════════════════════════════════════════════════════════════
function bukaModalApproveRollback(asetId, noAset, keputusan) {
    _arbAsetId = asetId;
    var kep = keputusan || 'setuju';
    document.getElementById('arb-keputusan').value = kep;
    document.getElementById('arb-catatan').value = '';

    var header = document.getElementById('arb-modal-header');
    var title  = document.getElementById('arb-modal-title');
    var desc   = document.getElementById('arb-modal-desc');
    var btn    = document.getElementById('arb-btn-submit');

    if (kep === 'setuju') {
        header.className = 'bg-emerald-600 px-5 py-3 text-white flex justify-between items-center';
        title.innerHTML = '<i class="fa fa-check-circle"></i> Setujui Rollback #' + escapeHtmlPindah(noAset);
        desc.innerHTML = 'Anda akan <b>menyetujui</b> permohonan rollback unit <b>#' + escapeHtmlPindah(noAset) + '</b>. Status unit akan dipulihkan murni ke status operasional sebelum disposisi.';
        btn.className = 'px-4 py-1.5 text-xs text-white bg-emerald-600 hover:bg-emerald-700 rounded font-bold border-0 cursor-pointer';
        btn.textContent = 'Setujui Permohonan';
    } else {
        header.className = 'bg-red-600 px-5 py-3 text-white flex justify-between items-center';
        title.innerHTML = '<i class="fa fa-times-circle"></i> Tolak Rollback #' + escapeHtmlPindah(noAset);
        desc.innerHTML = 'Anda akan <b>menolak</b> permohonan rollback unit <b>#' + escapeHtmlPindah(noAset) + '</b>. Status unit akan tetap dipertahankan pada status disposisi saat ini.';
        btn.className = 'px-4 py-1.5 text-xs text-white bg-red-600 hover:bg-red-700 rounded font-bold border-0 cursor-pointer';
        btn.textContent = 'Tolak Permohonan';
    }

    document.getElementById('modal-approve-rollback').classList.remove('hidden');
    document.body.style.overflow = 'hidden';
}
window.bukaModalApproveRollback = bukaModalApproveRollback;

function tutupModalApproveRollback() {
    document.getElementById('modal-approve-rollback').classList.add('hidden');
    document.body.style.overflow = '';
    _arbAsetId = null;
}
window.tutupModalApproveRollback = tutupModalApproveRollback;

function submitApproveRollback() {
    if (!_arbAsetId) return;
    var btn = document.getElementById('arb-btn-submit');
    btn.disabled = true;
    btn.textContent = 'Memproses...';

    fetch(`{{ url('master-aset/pindah-aset/approve-rollback') }}/${_arbAsetId}`, {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
            'Accept': 'application/json'
        },
        body: JSON.stringify({
            keputusan: document.getElementById('arb-keputusan').value,
            catatan: document.getElementById('arb-catatan').value.trim()
        })
    })
    .then(r => r.json())
    .then(res => {
        if (res.success) {
            tutupModalApproveRollback();
            location.reload();
        } else {
            btn.disabled = false;
            btn.textContent = 'Eksekusi';
            alert(res.message || 'Gagal memproses keputusan.');
        }
    })
    .catch(err => {
        btn.disabled = false;
        btn.textContent = 'Eksekusi';
        alert('Error: ' + err.message);
    });
}
window.submitApproveRollback = submitApproveRollback;

// ════════════════════════════════════════════════════════════
// DIALOG KONFIRMASI GANDA (2 TAHAP) UNTUK SEMUA AKSI KRITIS
// ════════════════════════════════════════════════════════════
var _kg = null;

var KG_TEMA = {
    danger:  { head: 'bg-red-600',   box: 'bg-red-100 text-red-600',     note: 'bg-red-50 border-red-200 text-red-800',       btn: 'bg-red-600 hover:bg-red-700' },
    warning: { head: 'bg-amber-600', box: 'bg-amber-100 text-amber-600', note: 'bg-amber-50 border-amber-200 text-amber-800', btn: 'bg-amber-600 hover:bg-amber-700' }
};

function konfigAksiKritis(jenis, noAset, ekstra) {
    var dasar = {
        jenis: jenis,
        noAset: noAset,
        url: ekstra.url || '',
        payload: ekstra.payload || {},
        isFormSubmit: Boolean(ekstra.isFormSubmit),
        tema: 'danger',
        ikon: 'fa-warning',
        judul: '',
        pesan: '',
        daftar: [],
        catatan: '',
        teksTombol: 'Eksekusi Sekarang'
    };

    var peta = {
        catat_penarikan: {
            tema: 'warning',
            ikon: 'fa-exchange',
            judul: 'Simpan Pemindahan / Pengembalian ke Storage TS',
            pesan: 'Unit akan ditarik ke Storage TS dan dilepas dari pemegang aktif.',
            daftar: [],
            catatan: 'Pastikan fisik unit sudah diterima di Storage TS.',
            teksTombol: 'Ya, Simpan ke Storage TS'
        },
        dijual: {
            ikon: 'fa-shopping-cart',
            judul: 'Tandai Unit Menjadi Terjual (Status Final)',
            pesan: 'Unit akan dikunci sebagai TERJUAL. Tindakan ini bersifat final.',
            daftar: [
                'Unit tidak dapat dipindah, ditarik, atau didistribusikan kembali.',
                'Unit otomatis dikeluarkan dari daftar tindak lanjut Storage TS dan Lending Pool.',
                'Pembatalan dapat dilakukan melalui Rollback oleh Supervisor / Admin (atau pengajuan Officer).',
                'Seluruh perubahan dicatat permanen ke Activity Log atas nama Anda.'
            ],
            catatan: 'PERINGATAN FINAL: Pastikan unit benar-benar telah terjual dan dokumen penjualan valid sebelum melanjutkan.',
            teksTombol: 'Ya, Tandai Terjual'
        },
        liquidated: {
            ikon: 'fa-recycle',
            judul: 'Tandai Unit Menjadi Liquidated (Status Final)',
            pesan: 'Unit akan dilepas dari inventaris aktif sebagai LIQUIDATED. Tindakan ini bersifat final.',
            daftar: [
                'Unit tidak dapat dipindah, ditarik, atau didistribusikan kembali.',
                'Unit otomatis dikeluarkan dari daftar tindak lanjut Storage TS dan Lending Pool.',
                'Pembatalan dapat dilakukan melalui Rollback oleh Supervisor / Admin (atau pengajuan Officer).',
                'Seluruh perubahan dicatat permanen ke Activity Log atas nama Anda.'
            ],
            catatan: 'PERINGATAN FINAL: Pastikan unit memang sudah layak di-liquidated dari daftar aset aktif.',
            teksTombol: 'Ya, Tandai Liquidated'
        },
        siap_distribusi: {
            tema: 'warning',
            ikon: 'fa-check-circle',
            judul: 'Aktifkan Unit Menjadi Siap Distribusi',
            pesan: 'Status unit akan diubah menjadi AKTIF (Siap Distribusi).',
            daftar: [
                'Unit masuk kembali ke daftar unit tersedia pada menu Distribusi Barang.',
                'Unit keluar dari antrean tunggu tindak lanjut Storage TS.',
                'Unit dengan kondisi fisik rusak berat tidak dapat diaktifkan.',
                'Tindakan dicatat ke Activity Log atas nama Anda.'
            ],
            catatan: 'Pastikan kondisi fisik, kelengkapan aksesoris, dan kesiapan perangkat sudah layak pakai.',
            teksTombol: 'Ya, Aktifkan Unit'
        },
        batal_tiket: {
            ikon: 'fa-times-circle',
            judul: 'Batalkan Tiket Pemindahan / Pengembalian',
            pesan: 'Tiket penarikan akan dibatalkan dan unit dikembalikan ke lapangan.',
            daftar: [
                'Status fisik unit dikembalikan ke status sebelum ditarik (Terdistribusi / Ready).',
                'Data pemegang & lokasi penempatan terakhir dipulihkan secara otomatis.',
                'Tiket tercatat sebagai DIBATALKAN dan tidak dapat diaktifkan ulang.',
                'Tindakan dicatat ke Activity Log atas nama Anda.'
            ],
            catatan: 'Gunakan hanya apabila tiket salah input atau salah memilih unit.',
            teksTombol: 'Ya, Batalkan Tiket'
        },
        batal_final: {
            tema: _isSpvAdminModal ? 'danger' : 'warning',
            ikon: 'fa-undo',
            judul: _isSpvAdminModal ? 'Eksekusi Rollback Status Final' : 'Ajukan Rollback ke Admin / Supervisor',
            pesan: _isSpvAdminModal
                ? 'Status final unit akan dibatalkan dan unit dipulihkan murni ke status operasional sebelumnya.'
                : 'Permohonan rollback akan dikirim ke Supervisor / Admin untuk disetujui (disertai notifikasi WhatsApp).',
            daftar: [
                'Sistem mengunci pemulihan hanya ke status persis sebelum aset ditandai Terjual / Liquidated.',
                'Riwayat status penjualan / liquidated sebelumnya tetap tercatat di Audit Trail.',
                'Alasan pembatalan (rollback) wajib diisi pada tahap berikutnya.'
            ],
            catatan: _isSpvAdminModal
                ? 'Pastikan pembatalan status final ini telah disetujui pihak berwenang.'
                : 'Status unit baru akan berubah setelah disetujui oleh Supervisor atau Admin.',
            teksTombol: _isSpvAdminModal ? 'Ya, Proses Rollback' : 'Kirim Pengajuan Rollback'
        }
    };

    var cfg = peta[jenis] || {};
    return Object.assign(dasar, cfg);
}

function bukaKonfirmasiGanda(cfg) {
    _kg = cfg;
    var t = KG_TEMA[cfg.tema] || KG_TEMA.danger;

    document.getElementById('kg-header').className = t.head + ' px-5 py-3.5 text-white flex justify-between items-center shrink-0';
    document.getElementById('kg-header-icon').className = 'fa ' + cfg.ikon;
    document.getElementById('kg-judul-header').textContent = 'Peringatan — ' + cfg.judul;
    document.getElementById('kg-icon-box').className = 'w-10 h-10 rounded-full flex items-center justify-center shrink-0 text-lg ' + t.box;
    document.getElementById('kg-icon').className = 'fa ' + cfg.ikon;
    document.getElementById('kg-judul').textContent = cfg.judul;
    document.getElementById('kg-pesan').textContent = cfg.pesan;
    document.getElementById('kg-no-aset-1').textContent = cfg.noAset;
    document.getElementById('kg-no-aset-2').textContent = cfg.noAset;
    document.getElementById('kg-daftar').innerHTML = (cfg.daftar || []).map(function (x) {
        return '<li>' + escapeHtmlPindah(x) + '</li>';
    }).join('');
    document.getElementById('kg-catatan-box').className = 'border p-2.5 rounded text-[11px] leading-relaxed flex items-start gap-2 ' + t.note;
    document.getElementById('kg-catatan').textContent = cfg.catatan;

    document.getElementById('kg-btn-lanjut').className = 'px-4 py-1.5 text-xs text-white rounded font-bold border-0 cursor-pointer shadow-xs transition ' + t.btn;
    var btnEks = document.getElementById('kg-btn-eksekusi');
    btnEks.className = 'hidden px-4 py-1.5 text-xs text-white rounded font-bold border-0 cursor-pointer shadow-xs transition disabled:opacity-40 disabled:cursor-not-allowed ' + t.btn;
    btnEks.textContent = cfg.teksTombol;
    btnEks.disabled = true;

    document.getElementById('kg-input').value = '';
    kgKeTahap(1);

    document.getElementById('modal-konfirmasi-ganda').classList.remove('hidden');
    document.body.style.overflow = 'hidden';
}
window.bukaKonfirmasiGanda = bukaKonfirmasiGanda;

function kgKeTahap(n) {
    var tahap2 = (n === 2);
    var butuhAlasan = (_kg && _kg.jenis === 'batal_final');

    document.getElementById('kg-tahap-1').classList.toggle('hidden', tahap2);
    document.getElementById('kg-tahap-2').classList.toggle('hidden', !tahap2);
    document.getElementById('kg-langkah').textContent = 'Tahap ' + n + ' / 2';

    var alasanWrap = document.getElementById('kg-alasan-wrap');
    if (alasanWrap) alasanWrap.classList.toggle('hidden', !(tahap2 && butuhAlasan));

    document.getElementById('kg-btn-batal').classList.toggle('hidden', tahap2);
    document.getElementById('kg-btn-kembali').classList.toggle('hidden', !tahap2);
    document.getElementById('kg-btn-lanjut').classList.toggle('hidden', tahap2);
    document.getElementById('kg-btn-eksekusi').classList.toggle('hidden', !tahap2);

    if (tahap2) {
        var inp = document.getElementById('kg-input');
        var al  = document.getElementById('kg-alasan');
        inp.value = '';
        if (al) al.value = '';
        kgCekInput();
        setTimeout(function () { (butuhAlasan && al ? al : inp).focus(); }, 80);
    }
}
window.kgKeTahap = kgKeTahap;

function kgCekInput() {
    if (!_kg) return;
    var typed       = document.getElementById('kg-input').value.trim();
    var cocokNo     = (typed === String(_kg.noAset).trim());
    var butuhAlasan = (_kg.jenis === 'batal_final');
    var alasanVal   = (document.getElementById('kg-alasan')?.value || '').trim();
    var cocok       = cocokNo && (!butuhAlasan || alasanVal.length > 0);

    var inp  = document.getElementById('kg-input');
    var hint = document.getElementById('kg-hint');

    document.getElementById('kg-btn-eksekusi').disabled = !cocok;
    inp.classList.toggle('border-emerald-500', cocokNo);
    inp.classList.toggle('border-gray-300', !cocokNo);

    if (cocok) {
        hint.className = 'text-[10px] text-emerald-600 font-bold flex items-center gap-1';
        hint.innerHTML = '<i class="fa fa-check-circle"></i> Konfirmasi lengkap. Tombol eksekusi aktif.';
    } else {
        hint.className = 'text-[10px] text-gray-400 flex items-center gap-1';
        hint.innerHTML = '<i class="fa fa-lock"></i> ' + (butuhAlasan ? 'Isi alasan & ketik nomor aset persis seperti di atas.' : 'Tombol eksekusi aktif setelah nomor aset cocok persis.');
    }
}

document.getElementById('kg-input')?.addEventListener('input', kgCekInput);
document.getElementById('kg-alasan')?.addEventListener('input', kgCekInput);
document.getElementById('kg-input')?.addEventListener('keydown', function (e) {
    if (e.key === 'Enter') {
        e.preventDefault();
        if (!document.getElementById('kg-btn-eksekusi').disabled) eksekusiKonfirmasiGanda();
    }
});

function tutupKonfirmasiGanda() {
    document.getElementById('modal-konfirmasi-ganda').classList.add('hidden');
    _kg = null;
    var tlMasihBuka = !document.getElementById('modal-tindak-lanjut').classList.contains('hidden');
    var cpMasihBuka = !document.getElementById('modal-catat-pindah').classList.contains('hidden');
    document.body.style.overflow = (tlMasihBuka || cpMasihBuka) ? 'hidden' : '';
}
window.tutupKonfirmasiGanda = tutupKonfirmasiGanda;

function eksekusiKonfirmasiGanda() {
    if (!_kg) return;

    var typed = document.getElementById('kg-input').value.trim();
    if (typed !== String(_kg.noAset).trim()) return;

    var alasanBatal = (document.getElementById('kg-alasan')?.value || '').trim();
    if (_kg.jenis === 'batal_final' && !alasanBatal) {
        alert('Alasan pembatalan (rollback) wajib diisi.');
        return;
    }

    var btn = document.getElementById('kg-btn-eksekusi');
    var teksAwal = btn.textContent;
    btn.disabled = true;
    btn.textContent = 'Memproses...';

    if (_kg.isFormSubmit) {
        document.getElementById('input-konfirmasi-no-aset-pindah').value = typed;
        _pindahConfirmedSubmit = true;
        var submitBtn = document.getElementById('btn-submit-pindah');
        if (submitBtn) {
            submitBtn.disabled = true;
            submitBtn.textContent = 'Menyimpan...';
        }
        tutupKonfirmasiGanda();
        document.getElementById('form-catat-pindah').submit();
        return;
    }

    var body = Object.assign({}, _kg.payload || {}, {
        konfirmasi_no_aset: typed,
        alasan_batal: alasanBatal
    });

    fetch(_kg.url, {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
            'Accept': 'application/json'
        },
        body: JSON.stringify(body)
    })
    .then(r => r.json().then(data => ({ status: r.status, body: data })))
    .then(res => {
        if (res.body.success) {
            tutupKonfirmasiGanda();
            location.reload();
        } else {
            btn.disabled = false;
            btn.textContent = teksAwal;
            alert('Gagal: ' + (res.body.message || 'Terjadi kesalahan validasi.'));
        }
    })
    .catch(err => {
        btn.disabled = false;
        btn.textContent = teksAwal;
        alert('Terjadi kesalahan jaringan: ' + err.message);
    });
}
window.eksekusiKonfirmasiGanda = eksekusiKonfirmasiGanda;

function ubahJenisProses(site) {
    var nama = (site === 'factory') ? 'Pengembalian' : (site === 'graha' ? 'Pemindahan' : 'Pemindahan / Pengembalian');
    var j = document.getElementById('judul-modal-pindah');
    var l = document.getElementById('label-alasan-proses');
    var b = document.getElementById('teks-btn-proses');
    if (j) j.textContent = 'Catat ' + nama + ' ke Storage TS';
    if (l) l.textContent = 'Alasan ' + nama;
    if (b) b.textContent = (site ? 'Simpan ' + nama + ' & ' : 'Simpan & ') + 'Masukkan ke Storage TS';
}
window.ubahJenisProses = ubahJenisProses;

var _fotoPindahBuffer = [];
var MAKS_FOTO_PINDAH  = 5;
var MAKS_UKURAN_FOTO  = 20 * 1024 * 1024;

function infoFotoPindah(input) {
    var baru = Array.prototype.slice.call(input.files || []);

    baru.forEach(function (f) {
        var kembar = _fotoPindahBuffer.some(function (x) {
            return x.name === f.name && x.size === f.size && x.lastModified === f.lastModified;
        });
        if (kembar) return;
        if (f.size > MAKS_UKURAN_FOTO) { alert('Foto "' + f.name + '" melebihi 20MB dan dilewati.'); return; }
        if (_fotoPindahBuffer.length >= MAKS_FOTO_PINDAH) { alert('Maksimal ' + MAKS_FOTO_PINDAH + ' foto bukti.'); return; }
        _fotoPindahBuffer.push(f);
    });

    sinkronFotoPindah();
}
window.infoFotoPindah = infoFotoPindah;

function hapusFotoPindah(idx) {
    _fotoPindahBuffer.splice(idx, 1);
    sinkronFotoPindah();
}
window.hapusFotoPindah = hapusFotoPindah;

function resetFotoPindah() {
    _fotoPindahBuffer = [];
    sinkronFotoPindah();
}
window.resetFotoPindah = resetFotoPindah;

function sinkronFotoPindah() {
    var input = document.getElementById('input-foto-pindah');
    var info  = document.getElementById('info-foto-pindah');
    if (!input || !info) return;

    var dt = new DataTransfer();
    _fotoPindahBuffer.forEach(function (f) { dt.items.add(f); });
    input.files = dt.files;

    info.innerHTML = _fotoPindahBuffer.map(function (f, i) {
        return '<div class="flex items-center justify-between gap-2 bg-gray-50 border border-gray-200 rounded px-2 py-1 text-[10px] text-gray-700">'
             +   '<span class="truncate"><i class="fa fa-image text-[#1ab394] mr-1"></i>' + escapeHtmlPindah(f.name) + ' (' + Math.round(f.size / 1024) + ' KB)</span>'
             +   '<button type="button" onclick="window.hapusFotoPindah(' + i + ')" class="bg-transparent border-0 text-red-500 cursor-pointer text-xs leading-none" title="Hapus foto ini">&times;</button>'
             + '</div>';
    }).join('') + (_fotoPindahBuffer.length
        ? '<div class="text-[9px] text-gray-400">' + _fotoPindahBuffer.length + ' / ' + MAKS_FOTO_PINDAH + ' foto. Pilih lagi untuk menambah.</div>'
        : '');
}

function escapeHtmlPindah(str) {
    return String(str).replace(/[&<>"']/g, function (c) {
        return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
    });
}

function bukaModalBatalFinal(asetId, noAset, statusLama, statusAsalRb) {
    var label      = ({ dijual: 'Terjual', liquidated: 'Liquidated', nonaktif: 'Nonaktif' })[String(statusLama).toLowerCase()] || statusLama;
    var targetAsal = statusAsalRb || 'READY';
    var cfg = konfigAksiKritis('batal_final', noAset, {
        url: `{{ url('master-aset/pindah-aset/batalkan-final') }}/${asetId}`,
        payload: {}
    });
    cfg.judul = _isSpvAdminModal
        ? ('Eksekusi Rollback ke ' + targetAsal + ' (Admin)')
        : ('Ajukan Rollback ke ' + targetAsal);
    cfg.pesan = 'Unit #' + noAset + ' saat ini berstatus ' + String(label).toUpperCase() + '. Status pemulihan asal: ' + targetAsal + '. '
        + (_isSpvAdminModal
            ? 'Status final akan di-rollback langsung ke ' + targetAsal + '.'
            : 'Permohonan rollback akan dikirim ke Admin / Supervisor disertai notifikasi WhatsApp.');
    cfg.teksTombol = _isSpvAdminModal
        ? ('Rollback ke ' + targetAsal)
        : ('Ajukan Pemulihan ke ' + targetAsal);
    bukaKonfirmasiGanda(cfg);
}
window.bukaModalBatalFinal = bukaModalBatalFinal;

function tutupModalBatalFinal() { tutupKonfirmasiGanda(); }
window.tutupModalBatalFinal = tutupModalBatalFinal;

function bukaModalBatalTiket(tiketId, noAset) {
    _btCurrentTiketId = tiketId;
    bukaKonfirmasiGanda(konfigAksiKritis('batal_tiket', noAset, {
        url: `{{ url('master-aset/pindah-aset/batalkan-tiket') }}/${tiketId}`,
        payload: {}
    }));
}
window.bukaModalBatalTiket = bukaModalBatalTiket;

function tutupModalBatalTiket() {
    tutupKonfirmasiGanda();
    _btCurrentTiketId = null;
}
window.tutupModalBatalTiket = tutupModalBatalTiket;

function bukaModalHistoriPindah(id) {
    document.getElementById('modal-histori-pindah').classList.remove('hidden');
    document.body.style.overflow = 'hidden';

    fetch(`{{ url('master-aset/pindah-aset/history') }}/${id}`)
        .then(r => r.json())
        .then(d => {
            var idHtml = '<div class="grid grid-cols-2 gap-2">';
            Object.entries(d.aset.identitas).forEach(([k, v]) => {
                var labelKey = k === 'Disposisi' ? 'Status Unit' : k;
                idHtml += '<div class="bg-white p-2 rounded border border-gray-200"><span class="text-gray-400 block text-[9px] uppercase">' + labelKey + '</span><b class="text-gray-800 text-[11px]">' + escHtml(v) + '</b></div>';
            });
            idHtml += '</div>';
            document.getElementById('pindah-identitas-content').innerHTML = idHtml;

            var spekContainer = document.getElementById('pindah-spek-content');
            if (d.aset.spesifikasi && Object.keys(d.aset.spesifikasi).length > 0) {
                spekContainer.innerHTML = Object.entries(d.aset.spesifikasi).map(([lbl, val]) => `
                    <div class="bg-gray-50 border border-gray-200 rounded p-2 shadow-3xs flex flex-col justify-between">
                        <span class="text-[8px] text-gray-400 uppercase font-sans font-bold block">${escHtml(lbl)}</span>
                        <b class="text-gray-800 text-[10px] break-words mt-0.5">${escHtml(val)}</b>
                    </div>
                `).join('');
            } else {
                spekContainer.innerHTML = '<div class="col-span-full text-gray-400 italic text-[10px] py-1 text-center font-sans">Spesifikasi hardware belum tercatat.</div>';
            }

            if (d.logs && d.logs.length) {
                document.getElementById('pindah-timeline').innerHTML = d.logs.map(l => {
                    return '<li class="relative pl-3 border-l-2 border-[#1ab394]">'
                         + '<div class="font-bold text-[#1ab394] text-xs">' + escHtml(l.status_activity) + '</div>'
                         + '<div class="text-[9px] text-gray-400 font-mono">' + escHtml(l.formatted_time) + ' — ' + escHtml(l.actor_name) + '</div>'
                         + '<div class="text-gray-700 mt-1 bg-gray-50 border border-gray-200 p-2 rounded leading-relaxed">"' + escHtml(l.notes) + '"</div>'
                         + '</li>';
                }).join('');
            } else {
                document.getElementById('pindah-timeline').innerHTML = '<li class="text-gray-400 italic">Belum ada rekam catatan aktivitas.</li>';
            }
        });
}
window.bukaModalHistoriPindah = bukaModalHistoriPindah;

function tutupModalHistoriPindah() {
    document.getElementById('modal-histori-pindah').classList.add('hidden');
    document.body.style.overflow = '';
}
window.tutupModalHistoriPindah = tutupModalHistoriPindah;

function showPhotoZoom(src, title) {
    document.getElementById('zoom-title-teks').textContent = title || 'PRATINJAU DOKUMENTASI';
    document.getElementById('qr-zoom-text').textContent = title || '';
    document.getElementById('qr-zoom-img').src = src;
    document.getElementById('qr-zoom-modal').classList.remove('hidden');
    document.body.style.overflow = 'hidden';
}
window.showPhotoZoom = showPhotoZoom;

function hidePhotoZoom() {
    document.getElementById('qr-zoom-modal').classList.add('hidden');
    document.body.style.overflow = '';
}
window.hidePhotoZoom = hidePhotoZoom;

window.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') {
        tutupKonfirmasiGanda();
        tutupModalApproveRollback();
        bukaModalPilihAset(false);
        tutupModalCatatPindah();
        tutupModalTindakLanjut();
        tutupModalBatalFinal();
        tutupModalBatalTiket();
        tutupModalHistoriPindah();
        hidePhotoZoom();
    }
});
</script>