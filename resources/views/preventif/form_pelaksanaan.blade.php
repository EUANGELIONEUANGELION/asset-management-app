@extends('layouts.app')

@section('title', 'Preventive Maintenance Checklist')

@section('content')
<div class="w-full min-h-screen bg-[#f3f3f4] p-4 sm:p-6">
    <div class="max-w-5xl mx-auto bg-white border border-[#e7eaec] rounded-lg shadow-sm overflow-hidden">
        
        {{-- Header Dokumen SOP (Seragam dengan Form Input Officer & Distribusi) --}}
        <div class="border-b border-[#e7eaec] px-6 py-4 bg-white flex flex-col sm:flex-row justify-between items-start sm:items-center gap-3">
            <div class="flex items-center gap-3">
                <div class="w-9 h-9 rounded bg-[#f0fdf4] text-[#1ab394] border border-[#1ab394]/30 flex items-center justify-center">
                    <i class="fa fa-clipboard text-lg"></i>
                </div>
                <div>
                    <h2 class="text-sm sm:text-base font-bold text-gray-800 uppercase tracking-tight m-0">
                        Preventive Maintenance Checklist
                    </h2>
                    <span class="text-[11px] text-gray-500 font-medium">Desktop / Laptop Maintenance &bull; Frequency: Yearly</span>
                </div>
            </div>
            <span class="text-[10px] font-mono font-bold text-gray-500 bg-gray-100 border border-gray-200 px-2.5 py-1 rounded">
                REF: 2100208103.C.11.01.005.F04
            </span>
        </div>

        <form id="form-preventif-checklist" action="{{ route('master_aset.preventif.store_checklist') }}" method="POST" class="p-5 sm:p-6 space-y-5 m-0 text-xs">
            @csrf
            <input type="hidden" name="aset_id" value="{{ $aset->id }}">

            {{-- 1. IDENTITAS UNIT & PEMEGANG --}}
            <div class="bg-[#fafafb] border border-[#e7eaec] rounded-lg p-4 space-y-3">
                <div class="flex items-center justify-between border-b border-gray-200 pb-2">
                    <span class="text-[11px] font-bold text-gray-700 uppercase tracking-wide flex items-center gap-1.5">
                        <i class="fa fa-desktop text-[#1ab394]"></i> 1. Identitas Unit &amp; Pemegang
                    </span>
                    <span class="text-[10px] text-gray-400">Langkah 1 dari 3</span>
                </div>

                <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 font-mono">
                    <div class="bg-white p-2.5 rounded border border-gray-200">
                        <span class="text-[9px] text-gray-400 uppercase font-bold block mb-0.5">Type / Model</span>
                        <span class="font-bold text-gray-800 text-xs block truncate">{{ $namaTipeBarang }}</span>
                    </div>
                    <div class="bg-white p-2.5 rounded border border-gray-200">
                        <span class="text-[9px] text-gray-400 uppercase font-bold block mb-0.5">Kode Asset / IT</span>
                        <span class="font-bold text-emerald-800 text-xs block">{{ $aset->no_aset }}</span>
                    </div>
                    <div class="bg-white p-2.5 rounded border border-gray-200">
                        <span class="text-[9px] text-gray-400 uppercase font-bold block mb-0.5">User / Pemegang</span>
                        <input type="text" name="pemakai_nama" value="{{ $pemakai }}" readonly class="bg-transparent font-bold text-gray-800 w-full focus:outline-none cursor-not-allowed select-none">
                    </div>
                    <div class="bg-white p-2.5 rounded border border-gray-200">
                        <span class="text-[9px] text-gray-400 uppercase font-bold block mb-0.5">Departemen</span>
                        <input type="text" name="departemen" value="{{ $dept }}" readonly class="bg-transparent font-bold text-gray-800 w-full focus:outline-none cursor-not-allowed select-none">
                    </div>
                    <div class="bg-white p-2.5 rounded border border-gray-200">
                        <span class="text-[9px] text-gray-400 uppercase font-bold block mb-0.5">Lokasi Unit</span>
                        <input type="text" name="lokasi_ruang" value="{{ $lokasi }}" readonly class="bg-transparent font-bold text-gray-800 w-full focus:outline-none cursor-not-allowed select-none">
                    </div>
                    <div class="bg-white p-2.5 rounded border border-gray-200">
                        <span class="text-[9px] text-gray-400 uppercase font-bold block mb-0.5">Hostname</span>
                        <span class="font-bold text-gray-800 text-xs block">{{ $aset->hostname ?: '—' }}</span>
                    </div>
                    <div class="sm:col-span-2 bg-white p-2.5 rounded border border-emerald-300">
                        <span class="text-[9px] text-emerald-700 uppercase font-bold block mb-0.5">Tanggal Pelaksanaan <span class="text-red-500">*</span></span>
                        <input type="date" name="tanggal_pelaksanaan" value="{{ date('Y-m-d') }}" required 
                               class="border border-gray-300 rounded px-2.5 py-1 font-mono text-xs bg-white text-gray-800 font-bold focus:outline-none focus:border-[#1ab394] w-full">
                    </div>
                </div>
            </div>

            {{-- 2. TABEL CHECKLIST BERDASARKAN MASTER PREVENTIVE --}}
            <div class="border border-[#e7eaec] rounded-lg overflow-hidden shadow-3xs">
                <div class="bg-[#fafafb] px-4 py-2.5 border-b border-[#e7eaec] flex items-center justify-between">
                    <span class="text-[11px] font-bold text-gray-700 uppercase tracking-wide flex items-center gap-1.5">
                        <i class="fa fa-check-square-o text-[#1ab394]"></i> 2. Butir Pemeriksaan SOP
                    </span>
                    <span class="text-[10px] text-gray-400">Langkah 2 dari 3</span>
                </div>
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="bg-gray-100/90 text-gray-700 text-[11px] uppercase tracking-wider font-extrabold border-b border-gray-200">
                            <th class="py-2.5 px-3 w-12 text-center">#</th>
                            <th class="py-2.5 px-3">Task &amp; Deskripsi Checklist</th>
                            <th class="py-2.5 px-2 w-16 text-center text-emerald-700">OK</th>
                            <th class="py-2.5 px-2 w-16 text-center text-amber-700">Repair</th>
                            <th class="py-2.5 px-2 w-16 text-center text-gray-500">N/A</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @php $taskNumber = 1; @endphp
                        @foreach($checklists as $taskName => $items)
                            <tr class="bg-gray-50 font-bold text-gray-800 text-xs">
                                <td class="py-2 px-3 text-center bg-gray-100 font-mono">{{ $taskNumber++ }}</td>
                                <td colspan="4" class="py-2 px-3 text-[#1ab394] uppercase tracking-wide">
                                    <i class="fa fa-folder-open-o mr-1"></i> {{ $taskName }}
                                </td>
                            </tr>
                            @foreach($items as $item)
                                <tr class="hover:bg-emerald-50/30 transition">
                                    <td class="py-2 px-3 text-center text-gray-400 font-mono text-[10px]">&bull;</td>
                                    <td class="py-2 px-3 text-gray-700 font-medium">
                                        {{ $item->deskripsi }}
                                    </td>
                                    <td class="py-2 px-2 text-center">
                                        <input type="radio" name="check[{{ $item->id }}]" value="ok" checked class="accent-emerald-600 h-4 w-4 cursor-pointer">
                                    </td>
                                    <td class="py-2 px-2 text-center">
                                        <input type="radio" name="check[{{ $item->id }}]" value="repair" class="accent-amber-500 h-4 w-4 cursor-pointer">
                                    </td>
                                    <td class="py-2 px-2 text-center">
                                        <input type="radio" name="check[{{ $item->id }}]" value="na" class="accent-gray-500 h-4 w-4 cursor-pointer">
                                    </td>
                                </tr>
                            @endforeach
                        @endforeach
                    </tbody>
                </table>
            </div>

            {{-- 3. CATATAN KONDISI TEKNISI --}}
            <div class="bg-[#fafafb] border border-[#e7eaec] rounded-lg p-4 space-y-2">
                <div class="flex items-center justify-between">
                    <label class="block font-bold text-gray-700 uppercase tracking-wide text-[11px]">
                        <i class="fa fa-sticky-note-o text-[#1ab394] mr-1"></i> 3. Catatan Kondisi Perangkat (Note)
                        <span id="label-catatan-wajib" class="text-red-500 hidden">*</span>
                    </label>
                    <span class="text-[10px] text-gray-400">Langkah 3 dari 3</span>
                </div>
                <textarea name="catatan_kondisi" id="input-catatan-kondisi" rows="3" placeholder="Contoh: kondisi pc sangat lambat (aset th 2015) performa sdh turun..."
                          class="w-full border border-gray-300 rounded-lg p-2.5 text-xs bg-white focus:outline-none focus:border-[#1ab394] leading-relaxed"></textarea>
            </div>

            {{-- FOOTER SUBMIT DENGAN WARNING --}}
            <div class="pt-4 border-t border-gray-200 flex justify-between items-center">
                <span class="text-[11px] text-gray-400">Teknisi Pelaksana: <b>{{ Auth::user()->nama ?? Auth::user()->name }}</b></span>
                <div class="flex gap-2">
                    <button type="button" onclick="konfirmasiBatal()" class="px-4 py-2 bg-white border border-gray-300 hover:bg-gray-50 text-gray-700 rounded font-semibold text-xs cursor-pointer transition shadow-3xs">
                        Batal
                    </button>
                    <button type="button" onclick="konfirmasiSimpan()" class="px-5 py-2 bg-[#1ab394] hover:bg-[#18a689] text-white rounded font-bold text-xs cursor-pointer shadow-sm transition flex items-center gap-1.5 border-0">
                        <i class="fa fa-check"></i> Simpan Hasil Maintenance
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>

{{-- MODAL WARNING UNIVERSAL --}}
<div id="modal-form-confirm" class="fixed inset-0 bg-black/60 z-[150] flex items-center justify-center hidden backdrop-blur-xs p-4">
    <div class="bg-white rounded-xl shadow-2xl w-full max-w-md overflow-hidden border border-gray-200 animate-fadeIn" onclick="event.stopPropagation()">
        <div id="fconfirm-header" class="bg-[#1ab394] px-5 py-3 text-white font-bold text-xs uppercase flex items-center justify-between">
            <span class="flex items-center gap-2">
                <i id="fconfirm-header-icon" class="fa fa-check-circle"></i>
                <span id="fconfirm-header-title">Konfirmasi Maintenance</span>
            </span>
            <button type="button" onclick="tutupFormConfirm()" class="text-white text-lg font-light bg-transparent border-0 cursor-pointer outline-none">&times;</button>
        </div>

        <div class="p-5 text-xs text-gray-700 space-y-3">
            <div class="flex items-start gap-3">
                <div id="fconfirm-icon-box" class="w-10 h-10 rounded-full bg-emerald-100 text-[#1ab394] flex items-center justify-center flex-shrink-0 text-lg">
                    <i id="fconfirm-body-icon" class="fa fa-check"></i>
                </div>
                <div>
                    <h4 id="fconfirm-title" class="font-bold text-sm text-gray-800 m-0">Simpan Data Checklist?</h4>
                    <p id="fconfirm-message" class="text-gray-500 text-xs mt-1 m-0 leading-relaxed">
                        Hasil pemeriksaan fisik dan sistem ini akan dicatat ke dalam database log aset.
                    </p>
                </div>
            </div>

            <ul id="fconfirm-details" class="hidden m-0 pl-4 space-y-1 text-[11px] leading-relaxed text-gray-600 list-disc bg-gray-50 border border-gray-200 rounded p-2.5"></ul>

            <div id="fconfirm-alert-box" class="bg-emerald-50 border border-emerald-200 p-2.5 rounded text-emerald-800 text-[11px] leading-relaxed flex items-start gap-2">
                <i class="fa fa-info-circle mt-0.5 text-emerald-600"></i>
                <span id="fconfirm-note">Pastikan seluruh butir checklist telah diperiksa bersama pemegang perangkat.</span>
            </div>
        </div>

        <div class="px-5 py-3 bg-gray-50 border-t border-gray-100 flex justify-end gap-2">
            <button type="button" onclick="tutupFormConfirm()" class="px-3.5 py-1.5 text-xs text-gray-600 bg-white border border-gray-300 rounded font-semibold hover:bg-gray-100 transition cursor-pointer">
                Periksa Lagi
            </button>
            <button type="button" id="btn-fconfirm-execute" class="px-4 py-1.5 bg-[#1ab394] hover:bg-[#18a689] text-white rounded font-bold text-xs cursor-pointer shadow-3xs transition border-0">
                Ya, Simpan Sekarang
            </button>
        </div>
    </div>
</div>

<script>
    let callbackFormConfirm = null;

    function bukaFormConfirm({
        tipe = 'primary',
        judul = 'Konfirmasi Tindakan',
        pesan = '',
        rincian = [],
        catatan = '',
        teksTombol = 'Lanjutkan',
        onConfirm = () => {}
    }) {
        const headerEl    = document.getElementById('fconfirm-header');
        const headerTitle = document.getElementById('fconfirm-header-title');
        const headerIcon  = document.getElementById('fconfirm-header-icon');
        const iconBox     = document.getElementById('fconfirm-icon-box');
        const bodyIcon    = document.getElementById('fconfirm-body-icon');
        const titleEl     = document.getElementById('fconfirm-title');
        const msgEl       = document.getElementById('fconfirm-message');
        const detailsEl   = document.getElementById('fconfirm-details');
        const noteEl      = document.getElementById('fconfirm-note');
        const alertBox    = document.getElementById('fconfirm-alert-box');
        const btnExecute  = document.getElementById('btn-fconfirm-execute');
        const modal       = document.getElementById('modal-form-confirm');

        if (tipe === 'warning') {
            headerEl.className = 'bg-amber-600 px-5 py-3 text-white font-bold text-xs uppercase flex items-center justify-between';
            headerIcon.className = 'fa fa-exclamation-triangle';
            iconBox.className = 'w-10 h-10 rounded-full bg-amber-100 text-amber-600 flex items-center justify-center flex-shrink-0 text-lg';
            bodyIcon.className = 'fa fa-exclamation-triangle';
            alertBox.className = 'bg-amber-50 border border-amber-200 p-2.5 rounded text-amber-800 text-[11px] leading-relaxed flex items-start gap-2';
            btnExecute.className = 'px-4 py-1.5 bg-amber-600 hover:bg-amber-700 text-white rounded font-bold text-xs cursor-pointer shadow-3xs transition border-0';
        } else {
            headerEl.className = 'bg-[#1ab394] px-5 py-3 text-white font-bold text-xs uppercase flex items-center justify-between';
            headerIcon.className = 'fa fa-check-circle';
            iconBox.className = 'w-10 h-10 rounded-full bg-emerald-100 text-[#1ab394] flex items-center justify-center flex-shrink-0 text-lg';
            bodyIcon.className = 'fa fa-check';
            alertBox.className = 'bg-emerald-50 border border-emerald-200 p-2.5 rounded text-emerald-800 text-[11px] leading-relaxed flex items-start gap-2';
            btnExecute.className = 'px-4 py-1.5 bg-[#1ab394] hover:bg-[#18a689] text-white rounded font-bold text-xs cursor-pointer shadow-3xs transition border-0';
        }

        headerTitle.textContent = judul;
        titleEl.textContent     = judul;
        msgEl.innerHTML         = pesan;
        noteEl.textContent      = catatan;
        btnExecute.textContent  = teksTombol;

        if (Array.isArray(rincian) && rincian.length > 0) {
            detailsEl.innerHTML = rincian.map(r => `<li>${String(r).replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]))}</li>`).join('');
            detailsEl.classList.remove('hidden');
        } else {
            detailsEl.innerHTML = '';
            detailsEl.classList.add('hidden');
        }

        callbackFormConfirm = onConfirm;

        modal.classList.remove('hidden');
        document.body.style.overflow = 'hidden';
    }

    function tutupFormConfirm() {
        const modal = document.getElementById('modal-form-confirm');
        if (modal) modal.classList.add('hidden');
        document.body.style.overflow = '';
        callbackFormConfirm = null;
    }

    document.getElementById('btn-fconfirm-execute').addEventListener('click', function() {
        if (typeof callbackFormConfirm === 'function') {
            const fn = callbackFormConfirm;
            tutupFormConfirm();
            fn();
        }
    });

    function konfirmasiSimpan() {
        const okCount     = document.querySelectorAll('#form-preventif-checklist input[type="radio"][value="ok"]:checked').length;
        const repairCount = document.querySelectorAll('#form-preventif-checklist input[type="radio"][value="repair"]:checked').length;
        const naCount     = document.querySelectorAll('#form-preventif-checklist input[type="radio"][value="na"]:checked').length;
        const catatanText = (document.getElementById('input-catatan-kondisi')?.value || '').trim();

        if (repairCount > 0 && !catatanText) {
            alert('⚠️ Terdapat ' + repairCount + ' item berstatus REPAIR. Harap isi Catatan Kondisi Perangkat terlebih dahulu.');
            document.getElementById('input-catatan-kondisi').focus();
            return;
        }

        bukaFormConfirm({
            tipe: repairCount > 0 ? 'warning' : 'primary',
            judul: 'Simpan Checklist Preventive',
            pesan: 'Apakah Anda yakin seluruh hasil checklist pemeriksaan unit <b>{{ $aset->no_aset }}</b> sudah lengkap dan valid?',
            rincian: [
                'Ringkasan Checklist: ' + okCount + ' OK, ' + repairCount + ' Repair, ' + naCount + ' N/A.',
                'Pemegang Unit: {{ $pemakai }} ({{ $dept }}).',
                'Dokumen PDF checklist akan langsung tersedia untuk diunduh.'
            ],
            catatan: repairCount > 0
                ? 'PERHATIAN: Terdapat item berstatus REPAIR. Pastikan tindak lanjut perbaikan telah dicatat.'
                : 'Hasil maintenance ini akan terekam permanen pada riwayat aset.',
            teksTombol: 'Ya, Simpan Sekarang',
            onConfirm: () => {
                document.getElementById('form-preventif-checklist').submit();
            }
        });
    }

    function konfirmasiBatal() {
        bukaFormConfirm({
            tipe: 'warning',
            judul: 'Batalkan Pengisian',
            pesan: 'Seluruh isian checklist yang belum disimpan akan hilang. Apakah Anda yakin ingin membatalkan?',
            catatan: 'Perangkat tidak akan dicatat selesai maintenance.',
            teksTombol: 'Ya, Keluar Tanpa Menyimpan',
            onConfirm: () => {
                window.location.href = "{{ route('master_aset.preventif.index') }}";
            }
        });
    }
</script>
@endsection