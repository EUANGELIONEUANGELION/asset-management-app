<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Permohonan Servis Perangkat IT</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/4.7.0/css/font-awesome.min.css">
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <style>
        .custom-scroll::-webkit-scrollbar { width: 5px; }
        .custom-scroll::-webkit-scrollbar-track { background: #f8fafc; }
        .custom-scroll::-webkit-scrollbar-thumb { background-color: #cbd5e1; border-radius: 4px; }
        .custom-scroll::-webkit-scrollbar-thumb:hover { background-color: #94a3b8; }

        /* ── EFEK ERROR MERAH & GETAR ── */
        .field-error {
            border-color: #ed5565 !important;
            background-color: #fef2f2 !important;
            box-shadow: 0 0 0 2px rgba(237, 85, 101, 0.2) !important;
        }
        @keyframes fieldShake {
            0%, 100% { transform: translateX(0); }
            20%, 60% { transform: translateX(-5px); }
            40%, 80% { transform: translateX(5px); }
        }
        .field-error-shake {
            animation: fieldShake 0.35s ease-in-out;
        }
    </style>
</head>
<body class="bg-[#f3f3f4] min-h-screen flex flex-col justify-between font-sans text-gray-700 antialiased">

    {{-- HEADER BAR --}}
    <header class="bg-white border-b border-gray-200 px-4 py-3 shadow-xs sticky top-0 z-40">
        <div class="max-w-4xl mx-auto flex items-center justify-between">
            <div class="flex items-center gap-3">
                <div class="w-9 h-9 rounded-lg bg-[#1ab394] text-white flex items-center justify-center font-bold shadow-xs text-sm">
                    <i class="fa fa-wrench"></i>
                </div>
                <div>
                    <h1 class="text-sm font-bold text-gray-800 uppercase tracking-wider leading-tight">Helpdesk IT &amp; Servis</h1>
                    <span class="text-[11px] text-gray-400 block">Portal Pengajuan Perbaikan Perangkat Operasional</span>
                </div>
            </div>
            <a href="{{ route('login') }}" class="text-xs text-[#1ab394] hover:text-[#18a689] font-bold py-1.5 px-3 rounded-md hover:bg-emerald-50 transition border border-[#1ab394]/30 flex items-center gap-1.5">
                <i class="fa fa-sign-in"></i> Login Petugas
            </a>
        </div>
    </header>

    {{-- FLASH MESSAGE ERROR SERVER --}}
    @if(session('toast_error'))
        <div class="max-w-4xl w-full mx-auto px-4 sm:px-6 pt-4">
            <div class="p-3.5 bg-red-500 text-white rounded-lg shadow-sm text-xs font-bold flex items-center justify-between">
                <div class="flex items-center gap-2">
                    <i class="fa fa-times-circle text-base"></i>
                    <span>{{ session('toast_error') }}</span>
                </div>
                <button type="button" onclick="this.parentElement.remove()" class="text-white font-bold cursor-pointer text-base bg-transparent border-0">&times;</button>
            </div>
        </div>
    @endif

    {{-- FORM UTAMA --}}
    <main class="max-w-4xl w-full mx-auto p-4 sm:p-6 flex-1 my-2">
        <div class="bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden">
            
            <div class="bg-gradient-to-r from-[#1ab394] to-[#138e75] p-6 text-white relative overflow-hidden">
                <div class="relative z-10">
                    <h2 class="text-lg font-bold flex items-center gap-2">
                        <i class="fa fa-file-text-o"></i> Formulir Pengajuan Servis Perangkat
                    </h2>
                    <p class="text-xs text-emerald-50 mt-1 max-w-xl leading-relaxed">
                        Cari unit yang bermasalah berdasarkan Nomor IT, Nomor Accounting, atau Nomor SAP. Seluruh data pemegang, departemen, divisi, dan penempatan unit akan terisi otomatis dan terkunci resmi.
                    </p>
                </div>
                <i class="fa fa-laptop absolute -right-4 -bottom-6 text-7xl text-white/10 select-none pointer-events-none"></i>
            </div>

            <form action="{{ route('public.servis.store') }}" method="POST" id="form-servis-publik" class="p-5 sm:p-7 space-y-6 m-0" novalidate>
                @csrf

                {{-- ALERT KESALAHAN INPUT --}}
                <div id="alert-form-error" class="hidden bg-red-50 border-2 border-red-300 text-red-700 p-3.5 rounded-lg text-xs font-semibold flex items-center gap-2.5 animate-fadeIn">
                    <i class="fa fa-exclamation-triangle text-base text-red-500 shrink-0"></i>
                    <span id="alert-error-message">Mohon lengkapi semua kolom wajib yang bertanda merah!</span>
                </div>

                {{-- ═════════════════ SEKSI 1: IDENTIFIKASI PERANGKAT ═════════════════ --}}
                <div class="space-y-3">
                    <div class="flex items-center justify-between border-b border-gray-100 pb-2">
                        <label class="block text-xs font-bold text-gray-800 uppercase tracking-wide flex items-center gap-1.5">
                            <span class="w-5 h-5 rounded-full bg-emerald-100 text-[#1ab394] flex items-center justify-center text-[11px] font-extrabold">1</span>
                            Identifikasi Unit Perangkat <span class="text-red-500">*</span>
                        </label>
                        <span class="text-[10px] text-gray-400 font-medium">Berdasarkan Nomor IT, Accounting, atau SAP</span>
                    </div>

                    <div class="relative" id="wrap-search-device">
                        <div class="relative">
                            <input type="text" id="input-pencarian-aset" autocomplete="off"
                                placeholder="Ketik Nomor IT (QR/RFID), No. Accounting, atau Nomor SAP..."
                                class="w-full border-2 border-gray-200 rounded-lg px-4 py-2.5 text-xs focus:outline-none focus:border-[#1ab394] pl-9 bg-gray-50/50 focus:bg-white transition-all shadow-2xs font-mono">
                            <i class="fa fa-barcode absolute left-3.5 top-3.5 text-gray-400 text-xs"></i>
                            <span id="spinner-search" class="hidden absolute right-3.5 top-3 text-[#1ab394] text-sm"><i class="fa fa-spinner fa-spin"></i></span>
                        </div>
                        <div id="hasil-pencarian-box" class="hidden absolute left-0 right-0 top-full mt-1.5 border border-gray-200 rounded-xl shadow-xl max-h-72 overflow-y-auto divide-y divide-gray-100 bg-white custom-scroll z-50"></div>
                    </div>

                    {{-- DETAIL PERANGKAT TERPILIH --}}
                    <input type="hidden" name="aset_id" id="selected-aset-id">
                    <div id="preview-aset-terpilih" class="hidden bg-gradient-to-br from-emerald-50/70 via-white to-gray-50 border-2 border-[#1ab394] rounded-xl p-4 shadow-sm transition-all animate-fadeIn">
                        <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-3 border-b border-emerald-100 pb-3">
                            <div class="flex items-center gap-3">
                                <div class="w-12 h-12 rounded-lg bg-white border border-emerald-200 flex items-center justify-center text-xl text-[#1ab394] overflow-hidden shadow-2xs shrink-0">
                                    <img id="prev-foto-unit" src="" class="w-full h-full object-cover hidden" alt="Foto Unit">
                                    <i id="prev-icon-unit" class="fa fa-desktop"></i>
                                </div>
                                <div>
                                    <div class="flex items-center gap-2">
                                        <span id="prev-kategori" class="bg-emerald-100 text-emerald-800 font-bold font-mono text-[9px] px-2 py-0.5 rounded">LAPTOP / PC</span>
                                        <span id="prev-pt" class="bg-gray-100 text-gray-700 font-semibold text-[10px] px-2 py-0.5 rounded border border-gray-200">PT Wismilak</span>
                                    </div>
                                    <h3 id="prev-nama-barang" class="text-sm font-extrabold text-gray-800 mt-0.5">—</h3>
                                </div>
                            </div>
                            <button type="button" onclick="batalkanPilihanAset()" class="text-red-500 hover:text-red-700 text-xs font-bold px-3 py-1.5 bg-white border border-red-200 hover:border-red-400 rounded-lg cursor-pointer transition shadow-2xs flex items-center gap-1">
                                <i class="fa fa-refresh"></i> Ganti Perangkat
                            </button>
                        </div>

                        <div class="grid grid-cols-2 sm:grid-cols-4 gap-2.5 pt-3">
                            <div class="bg-white p-2.5 rounded-lg border border-gray-100 shadow-3xs">
                                <span class="text-[9px] text-gray-400 uppercase font-bold block mb-0.5">Nomor IT (RFID/QR)</span>
                                <span id="prev-rfid" class="text-xs font-mono font-bold text-emerald-700 truncate block">—</span>
                            </div>
                            <div class="bg-white p-2.5 rounded-lg border border-gray-100 shadow-3xs">
                                <span class="text-[9px] text-gray-400 uppercase font-bold block mb-0.5">No. Accounting</span>
                                <span id="prev-no-aset" class="text-xs font-mono font-bold text-gray-800 truncate block">—</span>
                            </div>
                            <div class="bg-white p-2.5 rounded-lg border border-gray-100 shadow-3xs">
                                <span class="text-[9px] text-gray-400 uppercase font-bold block mb-0.5">Nomor SAP</span>
                                <span id="prev-no-sap" class="text-xs font-mono font-bold text-gray-800 truncate block">—</span>
                            </div>
                            <div class="bg-white p-2.5 rounded-lg border border-gray-100 shadow-3xs">
                                <span class="text-[9px] text-gray-400 uppercase font-bold block mb-0.5">Hostname</span>
                                <span id="prev-hostname" class="text-xs font-mono font-black text-gray-800 truncate block">—</span>
                            </div>
                            <div class="col-span-2 sm:col-span-4 bg-white p-2.5 rounded-lg border border-gray-100 shadow-3xs flex items-center gap-2">
                                <i class="fa fa-microchip text-emerald-600 text-sm"></i>
                                <div class="truncate text-xs text-gray-600">
                                    <span class="text-gray-400 font-bold uppercase text-[9px] mr-1">Spesifikasi:</span>
                                    <span id="prev-spek-ringkas" class="font-medium font-mono text-gray-700">—</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- ═════════════════ SEKSI 2: DATA PEMEGANG, DEPT, DIVISI & LOKASI (AUTO-FILL & KUNCI TOTAL / READONLY) ═════════════════ --}}
                <div class="space-y-3">
                    <div class="border-b border-gray-100 pb-2 flex justify-between items-center">
                        <label class="block text-xs font-bold text-gray-800 uppercase tracking-wide flex items-center gap-1.5">
                            <span class="w-5 h-5 rounded-full bg-emerald-100 text-[#1ab394] flex items-center justify-center text-[11px] font-extrabold">2</span>
                            Informasi Pemegang &amp; Lokasi Unit Terdistribusi
                        </label>
                        <span class="text-[10px] text-emerald-700 font-bold bg-emerald-50 border border-emerald-200 px-2 py-0.5 rounded flex items-center gap-1">
                            <i class="fa fa-lock"></i> Terkunci Otomatis dari Aset
                        </span>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        {{-- NAMA PEMAKAI (TERKUNCI MATI) --}}
                        <div>
                            <label class="block text-xs font-bold text-gray-700 mb-1">
                                Nama Pemakai / Penanggung Jawab Unit <span class="text-red-500">*</span>
                            </label>
                            <input type="text" name="nama_pelapor" id="f-nama" readonly required
                                placeholder="Otomatis terisi saat unit dipilih..."
                                class="w-full border-2 border-gray-200 rounded-lg px-3 py-2 text-xs bg-gray-100 font-bold text-gray-800 cursor-not-allowed select-none shadow-inner focus:outline-none">
                        </div>

                        {{-- NO. TELEPON / WHATSAPP (BISA DIISI/DIUBAH) --}}
                        <div>
                            <label class="block text-xs font-bold text-gray-700 mb-1">
                                No. WhatsApp / Telepon Pelapor <span class="text-red-500">*</span>
                            </label>
                            <input type="text" name="kontak_pelapor" id="f-kontak" placeholder="0812xxxxxxxx" required
                                class="w-full border-2 border-gray-200 rounded-lg px-3 py-2 text-xs focus:outline-none focus:border-[#1ab394] bg-white transition shadow-2xs font-mono">
                        </div>

                        {{-- DEPARTEMEN PELAPOR (TERKUNCI MATI) --}}
                        <div>
                            <label class="block text-xs font-bold text-gray-700 mb-1">
                                Departemen Unit <span class="text-red-500">*</span>
                            </label>
                            <input type="text" name="departemen_pelapor" id="f-dept" readonly required
                                placeholder="Otomatis terisi saat unit dipilih..."
                                class="w-full border-2 border-gray-200 rounded-lg px-3 py-2 text-xs bg-gray-100 font-bold text-gray-800 cursor-not-allowed select-none shadow-inner focus:outline-none">
                        </div>

                        {{-- SUB DEPARTEMEN / DIVISI (TERKUNCI MATI) --}}
                        <div>
                            <label class="block text-xs font-bold text-gray-700 mb-1">
                                Sub Departemen / Divisi <span class="text-gray-400 font-normal">(opsional)</span>
                            </label>
                            <input type="text" name="sub_departemen" id="f-sub" readonly
                                placeholder="Otomatis terisi saat unit dipilih..."
                                class="w-full border-2 border-gray-200 rounded-lg px-3 py-2 text-xs bg-gray-100 font-bold text-gray-800 cursor-not-allowed select-none shadow-inner focus:outline-none">
                        </div>

                        {{-- LOKASI GEDUNG / PENEMPATAN (TERKUNCI MATI) --}}
                        <div class="sm:col-span-2">
                            <label class="block text-xs font-bold text-gray-700 mb-1">
                                Lokasi Gedung / Penempatan Unit <span class="text-red-500">*</span>
                            </label>
                            <input type="text" name="lokasi_ruang" id="f-lokasi-ruang" readonly required
                                placeholder="Otomatis terisi saat unit dipilih..."
                                class="w-full border-2 border-gray-200 rounded-lg px-3 py-2 text-xs bg-gray-100 font-bold text-gray-800 cursor-not-allowed select-none shadow-inner focus:outline-none">
                        </div>
                    </div>
                </div>

                {{-- ═════════════════ SEKSI 3: KELUHAN & NOMOR WOLI ═════════════════ --}}
                <div class="space-y-3">
                    <div class="border-b border-gray-100 pb-2">
                        <label class="block text-xs font-bold text-gray-800 uppercase tracking-wide flex items-center gap-1.5">
                            <span class="w-5 h-5 rounded-full bg-emerald-100 text-[#1ab394] flex items-center justify-center text-[11px] font-extrabold">3</span>
                            Detail Kerusakan &amp; Tiket Sistem <span class="text-red-500">*</span>
                        </label>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-gray-700 mb-1">Deskripsi Kerusakan / Kendala Perangkat <span class="text-red-500">*</span></label>
                        <textarea name="keluhan" id="f-keluhan" rows="3"
                            placeholder="Contoh: Laptop mati total setelah update, layar berkedip garis merah, kipas bunyi keras..."
                            class="w-full border-2 border-gray-200 rounded-lg px-3.5 py-2.5 text-xs focus:outline-none focus:border-[#1ab394] leading-relaxed shadow-2xs"></textarea>
                    </div>

                    {{-- NOMOR TIKET WOLI --}}
                    <div>
                        <label class="block text-xs font-bold text-gray-700 mb-1 flex items-center justify-between">
                            <span><i class="fa fa-ticket text-amber-600 mr-1"></i> Nomor Tiket Woli <span class="text-gray-400 font-normal lowercase text-[11px]">(opsional)</span></span>
                            <span class="text-[9px] font-mono text-amber-700 bg-amber-50 border border-amber-200 px-1.5 py-0.5 rounded">Aplikasi Woli</span>
                        </label>
                        <input type="text" name="no_woli" id="f-no-woli" placeholder="Contoh: WOLI-2026-09-0012"
                            class="w-full border-2 border-gray-200 rounded-lg px-3 py-2 text-xs focus:outline-none focus:border-amber-500 bg-white font-mono font-bold text-gray-800 shadow-2xs">
                    </div>
                </div>

                {{-- TOMBOL SUBMIT --}}
                <div class="pt-2">
                    <button type="button" onclick="mulaiValidasiAlur()"
                        class="w-full bg-[#1ab394] hover:bg-[#18a689] text-white py-3 rounded-lg font-bold text-xs uppercase tracking-wider transition shadow-sm flex items-center justify-center gap-2 cursor-pointer">
                        <i class="fa fa-paper-plane"></i> Ajukan Permohonan Servis
                    </button>
                </div>
            </form>
        </div>
    </main>

    {{-- FOOTER --}}
    <footer class="text-center py-4 text-xs text-gray-400 border-t border-gray-200 bg-white">
        &copy; 2026 Management Asset &amp; Technical Support System. All rights reserved.
    </footer>

    {{-- ═════════════════ MODAL 1: REMINDER NOMOR WOLI ═════════════════ --}}
    <div id="modal-reminder-woli" class="fixed inset-0 z-50 hidden bg-black/70 backdrop-blur-xs flex items-center justify-center p-4">
        <div class="bg-white rounded-2xl shadow-2xl w-full max-w-sm overflow-hidden border-2 border-amber-400 animate-fadeIn">
            <div class="bg-gradient-to-r from-amber-500 to-amber-600 px-5 py-3 text-white font-bold text-xs uppercase flex items-center justify-between">
                <span class="flex items-center gap-2"><i class="fa fa-ticket text-base"></i> Pengingat Tiket Woli</span>
                <button type="button" onclick="tutupReminderWoli()" class="text-white hover:text-amber-200 text-lg leading-none cursor-pointer bg-transparent border-0">&times;</button>
            </div>
            <div class="p-5 text-center space-y-3">
                <div class="w-14 h-14 rounded-full bg-amber-50 text-amber-500 border-2 border-amber-300 flex items-center justify-center mx-auto text-2xl font-bold shadow-inner">
                    <i class="fa fa-exclamation"></i>
                </div>
                <h3 class="text-sm font-extrabold text-gray-800">Nomor Woli Belum Diinput!</h3>
                <p class="text-xs text-gray-500 leading-relaxed text-justify">
                    Apakah tiket pengerjaan servis ini sudah dibuat di <strong>Aplikasi Woli</strong>? Jangan lupa buat tiket di aplikasi Woli agar pencatatan SLA dan penanganan perbaikan resmi tercatat.
                </p>
            </div>
            <div class="bg-gray-50 border-t border-gray-100 px-4 py-3 flex justify-end gap-2">
                <button type="button" onclick="tutupReminderWoli()" class="px-3.5 py-1.5 bg-white border border-gray-300 hover:bg-gray-100 text-gray-700 font-bold text-xs rounded-lg cursor-pointer shadow-3xs">
                    Input Nomor Woli Dulu
                </button>
                <button type="button" onclick="lanjutKeKonfirmasiAkhir()" class="px-4 py-1.5 bg-amber-500 hover:bg-amber-600 text-white font-bold text-xs rounded-lg cursor-pointer shadow-3xs">
                    Lanjut Tanpa Woli
                </button>
            </div>
        </div>
    </div>

    {{-- ═════════════════ MODAL 2: WARNING KONFIRMASI KEBENARAN DATA ═════════════════ --}}
    <div id="modal-konfirmasi-data" class="fixed inset-0 z-50 hidden bg-black/70 backdrop-blur-xs flex items-center justify-center p-4">
        <div class="bg-white rounded-2xl shadow-2xl w-full max-w-md overflow-hidden border border-gray-200 animate-fadeIn">
            <div class="bg-gradient-to-r from-[#1ab394] to-[#138e75] px-5 py-3.5 text-white font-bold text-xs uppercase tracking-wider flex items-center gap-2">
                <i class="fa fa-question-circle text-base"></i> Konfirmasi Pengajuan Servis
            </div>
            <div class="p-5 text-xs text-gray-600 space-y-3">
                <p class="font-bold text-gray-800 text-sm m-0">Apakah Anda yakin seluruh data permohonan sudah benar?</p>
                
                <div class="bg-gray-50 p-3 rounded-lg border border-gray-200 space-y-1.5 font-mono text-[11px]">
                    <div>Perangkat: <b id="cek-perangkat" class="text-gray-900 font-sans">—</b></div>
                    <div>Pelapor: <b id="cek-pelapor" class="text-gray-900 font-sans">—</b></div>
                    <div>Kontak: <b id="cek-kontak" class="text-emerald-700 font-sans">—</b></div>
                    <div>Departemen: <b id="cek-lokasi" class="text-gray-900 font-sans">—</b></div>
                    <div>No. Woli: <b id="cek-woli" class="text-amber-700">—</b></div>
                </div>

                <p class="text-[11px] text-gray-500 m-0">
                    Setelah dikirim, permohonan akan langsung masuk ke antrean Tim IT dan perangkat ini akan terkunci dari pengajuan ganda.
                </p>
            </div>
            <div class="bg-gray-50 border-t border-gray-100 px-5 py-3 flex justify-end gap-2">
                <button type="button" onclick="tutupKonfirmasiData()" class="px-3.5 py-1.5 bg-white border border-gray-300 rounded-lg text-xs font-semibold text-gray-700 hover:bg-gray-100 cursor-pointer shadow-3xs">
                    Periksa Lagi
                </button>
                <button type="button" onclick="eksekusiKirimForm()" class="px-5 py-1.5 bg-[#1ab394] hover:bg-[#18a689] text-white font-bold text-xs rounded-lg cursor-pointer shadow-3xs flex items-center gap-1.5">
                    <i class="fa fa-check"></i> Ya, Kirim Sekarang
                </button>
            </div>
        </div>
    </div>

    {{-- SCRIPT LOGIKA AUTO-FILL & AUTO-LOCK LENGKAP --}}
    <script>
        let searchTimer;
        const inputSearch = document.getElementById('input-pencarian-aset');
        const hasilBox    = document.getElementById('hasil-pencarian-box');
        const spinner     = document.getElementById('spinner-search');

        // Pencarian spesifik: Nomor IT (RFID/QR), Accounting, dan SAP
        inputSearch.addEventListener('input', function() {
            clearTimeout(searchTimer);
            const query = this.value.trim();

            hapusStatusMerah(this);

            if (query.length < 2) {
                hasilBox.classList.add('hidden');
                hasilBox.innerHTML = '';
                return;
            }

            spinner.classList.remove('hidden');

            searchTimer = setTimeout(() => {
                fetch(`{{ route('public.servis.search-aset') }}?q=${encodeURIComponent(query)}`)
                    .then(res => res.json())
                    .then(data => {
                        spinner.classList.add('hidden');
                        if (data.length === 0) {
                            hasilBox.innerHTML = `
                                <div class="p-4 text-xs text-gray-400 italic text-center">
                                    <i class="fa fa-info-circle text-base text-gray-300 block mb-1"></i>
                                    Perangkat tidak ditemukan atau statusnya belum <strong>Terdistribusi</strong>.
                                </div>`;
                        } else {
                            hasilBox.innerHTML = data.map(item => {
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

                                return `
                                    <div class="p-3 hover:bg-emerald-50/80 cursor-pointer transition flex items-center justify-between gap-3"
                                         onclick='pilihAset(${JSON.stringify(item)})'>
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
                                                <div class="text-[9px] text-gray-400 font-mono truncate">${item.spek_ringkas}</div>
                                            </div>
                                        </div>
                                        <div class="text-right shrink-0">
                                            <span class="text-[9px] bg-gray-100 text-gray-700 font-bold px-2 py-0.5 rounded border border-gray-200 block mb-0.5">${item.pt_pemilik}</span>
                                            <span class="text-[8px] text-emerald-600 font-mono uppercase font-bold">${item.status_aset}</span>
                                        </div>
                                    </div>`;
                            }).join('');
                        }
                        hasilBox.classList.remove('hidden');
                    })
                    .catch(() => spinner.classList.add('hidden'));
            }, 250);
        });

        // 🟢 AUTO-FILL & KUNCI TOTAL (READONLY) SEMUA INFORMASI PEMEGANG, DEPARTEMEN, DIVISI & LOKASI
        function pilihAset(item) {
            document.getElementById('selected-aset-id').value = item.id;
            document.getElementById('prev-nama-barang').textContent = item.nama_barang;
            document.getElementById('prev-kategori').textContent = item.kategori;
            document.getElementById('prev-pt').textContent = item.pt_pemilik;
            document.getElementById('prev-hostname').textContent = item.hostname;
            document.getElementById('prev-no-aset').textContent = item.no_aset;
            document.getElementById('prev-no-sap').textContent = item.no_sap;
            document.getElementById('prev-rfid').textContent = item.rfid_code;
            document.getElementById('prev-spek-ringkas').textContent = item.spek_ringkas;

            const imgFoto  = document.getElementById('prev-foto-unit');
            const iconFoto = document.getElementById('prev-icon-unit');
            if (item.url_foto) {
                imgFoto.src = item.url_foto;
                imgFoto.classList.remove('hidden');
                iconFoto.classList.add('hidden');
            } else {
                imgFoto.src = '';
                imgFoto.classList.add('hidden');
                iconFoto.classList.remove('hidden');
            }

            // AUTO-FILL DATA ASLI & KUNCI MATI (READONLY)
            const inputNama   = document.getElementById('f-nama');
            const inputDept   = document.getElementById('f-dept');
            const inputSub    = document.getElementById('f-sub');
            const inputLokasi = document.getElementById('f-lokasi-ruang');
            const inputKontak = document.getElementById('f-kontak');

            inputNama.value   = item.auto_pemakai || 'User Pemegang Terdaftar';
            inputDept.value   = item.auto_departemen || 'Operasional';
            inputSub.value    = item.auto_sub_departemen || '';
            inputLokasi.value = item.auto_lokasi || 'Kantor';

            if (item.auto_kontak) {
                inputKontak.value = item.auto_kontak;
            }

            hapusStatusMerah(inputNama);
            hapusStatusMerah(inputDept);
            hapusStatusMerah(inputLokasi);
            if (inputKontak.value.trim() !== '') hapusStatusMerah(inputKontak);

            hapusStatusMerah(inputSearch);
            hasilBox.classList.add('hidden');
            document.getElementById('wrap-search-device').classList.add('hidden');
            document.getElementById('preview-aset-terpilih').classList.remove('hidden');
        }

        function batalkanPilihanAset() {
            document.getElementById('selected-aset-id').value = '';
            document.getElementById('preview-aset-terpilih').classList.add('hidden');
            document.getElementById('wrap-search-device').classList.remove('hidden');
            inputSearch.value = '';
            inputSearch.focus();

            // Bersihkan data saat ganti perangkat
            document.getElementById('f-nama').value = '';
            document.getElementById('f-dept').value = '';
            document.getElementById('f-sub').value = '';
            document.getElementById('f-lokasi-ruang').value = '';
            document.getElementById('f-kontak').value = '';
            document.getElementById('f-keluhan').value = '';
            document.getElementById('f-no-woli').value = '';
            document.getElementById('alert-form-error').classList.add('hidden');
        }

        // ── KELOLA STATUS MERAH & PERBAIKAN FORM ──
        function beriStatusMerah(el) {
            if (!el) return;
            el.classList.add('field-error', 'field-error-shake');
            setTimeout(() => el.classList.remove('field-error-shake'), 400);
        }

        function hapusStatusMerah(el) {
            if (!el) return;
            el.classList.remove('field-error', 'field-error-shake');
        }

        ['f-kontak', 'f-keluhan', 'f-no-woli'].forEach(id => {
            const el = document.getElementById(id);
            if (el) {
                el.addEventListener('input', () => {
                    if (el.value.trim() !== '') hapusStatusMerah(el);
                });
            }
        });

        // ═════════════════ ALUR VALIDASI & SUBMIT ═════════════════

        function mulaiValidasiAlur() {
            const asetId    = document.getElementById('selected-aset-id').value;
            const inputAset = document.getElementById('input-pencarian-aset');
            const elNama    = document.getElementById('f-nama');
            const elDept    = document.getElementById('f-dept');
            const elLokasi  = document.getElementById('f-lokasi-ruang');
            const elKontak  = document.getElementById('f-kontak');
            const elKeluhan = document.getElementById('f-keluhan');
            const noWoli    = document.getElementById('f-no-woli').value.trim();

            let adaError = false;
            let elemenPertamaError = null;

            // 1. Validasi Perangkat
            if (!asetId) {
                beriStatusMerah(inputAset);
                adaError = true;
                if (!elemenPertamaError) elemenPertamaError = inputAset;
            } else {
                hapusStatusMerah(inputAset);
            }

            // 2. Validasi Kolom Isian Wajib
            [
                { el: elNama,    label: 'Nama Pelapor' },
                { el: elKontak,  label: 'No. WhatsApp' },
                { el: elDept,    label: 'Departemen' },
                { el: elLokasi,  label: 'Lokasi Gedung' },
                { el: elKeluhan, label: 'Deskripsi Kerusakan' }
            ].forEach(item => {
                if (!item.el.value.trim()) {
                    beriStatusMerah(item.el);
                    adaError = true;
                    if (!elemenPertamaError) elemenPertamaError = item.el;
                } else {
                    hapusStatusMerah(item.el);
                }
            });

            if (adaError) {
                const alertBox = document.getElementById('alert-form-error');
                const alertMsg = document.getElementById('alert-error-message');
                alertMsg.textContent = !asetId 
                    ? 'Silakan cari dan pilih unit perangkat yang bermasalah terlebih dahulu!' 
                    : 'Mohon lengkapi seluruh kolom yang berwarna merah!';
                alertBox.classList.remove('hidden');

                if (elemenPertamaError) {
                    elemenPertamaError.scrollIntoView({ behavior: 'smooth', block: 'center' });
                    elemenPertamaError.focus();
                }
                return;
            }

            document.getElementById('alert-form-error').classList.add('hidden');

            // Cek Nomor Woli (Tahap 1)
            if (!noWoli) {
                document.getElementById('modal-reminder-woli').classList.remove('hidden');
                document.body.style.overflow = 'hidden';
            } else {
                lanjutKeKonfirmasiAkhir();
            }
        }

        function tutupReminderWoli() {
            document.getElementById('modal-reminder-woli').classList.add('hidden');
            document.body.style.overflow = '';
            const woliInput = document.getElementById('f-no-woli');
            woliInput.focus();
            woliInput.classList.add('ring-2', 'ring-amber-400');
            setTimeout(() => woliInput.classList.remove('ring-2', 'ring-amber-400'), 2000);
        }

        function lanjutKeKonfirmasiAkhir() {
            document.getElementById('modal-reminder-woli').classList.add('hidden');

            const namaPerangkat = document.getElementById('prev-nama-barang').textContent;
            const noAset        = document.getElementById('prev-no-aset').textContent;
            const nama          = document.getElementById('f-nama').value.trim();
            const kontak        = document.getElementById('f-kontak').value.trim();
            const dept          = document.getElementById('f-dept').value.trim();
            const sub           = document.getElementById('f-sub').value.trim();
            const lokasi        = document.getElementById('f-lokasi-ruang').value.trim();
            const noWoli        = document.getElementById('f-no-woli').value.trim();

            const deptInfo = sub ? `${dept} (${sub})` : dept;

            document.getElementById('cek-perangkat').textContent = `${namaPerangkat} (${noAset})`;
            document.getElementById('cek-pelapor').textContent   = nama;
            document.getElementById('cek-kontak').textContent    = kontak;
            document.getElementById('cek-lokasi').textContent    = `${deptInfo} / ${lokasi}`;
            document.getElementById('cek-woli').textContent      = noWoli ? noWoli : '— (Tanpa Tiket Woli)';

            document.getElementById('modal-konfirmasi-data').classList.remove('hidden');
            document.body.style.overflow = 'hidden';
        }

        function tutupKonfirmasiData() {
            document.getElementById('modal-konfirmasi-data').classList.add('hidden');
            document.body.style.overflow = '';
        }

        function eksekusiKirimForm() {
            document.getElementById('modal-konfirmasi-data').classList.add('hidden');
            document.body.style.overflow = '';
            document.getElementById('form-servis-publik').submit();
        }

        // Tutup hasil dropdown pencarian jika klik di luar
        document.addEventListener('click', function(e) {
            if (!e.target.closest('#wrap-search-device')) {
                hasilBox.classList.add('hidden');
            }
        });
    </script>
</body>
</html>