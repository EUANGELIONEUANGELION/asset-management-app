<!-- Modal Backdrop & Dialog Checkpoint Tim -->
<div id="modal-checkpoint-tim"
    class="fixed inset-0 z-50 hidden overflow-y-auto bg-black/60 backdrop-blur-xs flex items-center justify-center p-3 sm:p-4 animate-fadeIn">
    <div class="bg-[#f3f3f4] w-full max-w-5xl rounded-lg shadow-2xl overflow-hidden flex flex-col max-h-[92vh] transition-all border border-gray-200"
        onclick="event.stopPropagation()">

        <!-- Header Modal -->
        <div class="bg-white border-b border-[#e7eaec] px-6 py-4 flex justify-between items-center shrink-0">
            <div class="flex items-center gap-3">
                <div
                    class="w-9 h-9 rounded bg-blue-50 text-blue-600 border border-blue-200 flex items-center justify-center">
                    <i class="fa fa-check-square-o text-lg"></i>
                </div>
                <div>
                    <h3 class="text-sm sm:text-base font-bold text-gray-800 m-0">
                        Pemeriksaan Fisik &amp; Checklist Tugas Tim
                    </h3>
                    <p class="text-[11px] text-gray-500 m-0">Verifikasi kondisi fisik unit dan selesaikan semua poin
                        tugas lapangan</p>
                </div>
            </div>
            <button type="button" onclick="closeModalCheckpoint()"
                class="text-gray-400 hover:text-gray-700 bg-transparent border-0 cursor-pointer text-2xl font-light leading-none p-1 outline-none">
                &times;
            </button>
        </div>

        <!-- Body Modal (Scrollable Content) -->
        <div class="p-4 sm:p-6 overflow-y-auto flex-1 space-y-4">

            <!-- Banner Terkunci Jika Sudah Disubmit -->
            <div id="cp-already-submitted-banner" class="hidden p-3.5 bg-blue-50 border border-blue-200 text-blue-800 rounded-lg text-xs flex items-start gap-2.5 shadow-xs">
                <i class="fa fa-info-circle text-blue-600 text-base mt-0.5 shrink-0"></i>
                <div>
                    <strong class="block font-bold">CHECKLIST SUDAH DIKIRIM:</strong>
                    Tugas ini telah berhasil Anda selesaikan dan saat ini sedang menunggu verifikasi akhir dari Supervisor. Checkpoint dan pengiriman formulir dinonaktifkan agar tidak tercatat ganda.
                </div>
            </div>

            <form id="form-checkpoint-tim" method="POST" action="" class="space-y-4 m-0">
                @csrf

                <!-- 1. Instruksi & Mandat Supervisor -->
                <div class="bg-white border border-[#e7eaec] rounded shadow-xs overflow-hidden">
                    <div class="bg-[#fafafb] px-4 py-2.5 border-b border-[#e7eaec] flex items-center justify-between">
                        <span class="text-xs font-bold text-gray-700 uppercase tracking-wide flex items-center gap-1.5">
                            <i class="fa fa-bell-o text-[#f8ac59]"></i> 1. Mandat &amp; Instruksi Supervisor
                        </span>
                        <span id="cp-status-badge"
                            class="bg-blue-100 text-blue-800 border border-blue-300 font-mono text-[10px] font-bold px-2 py-0.5 rounded uppercase">
                            DITUGASKAN
                        </span>
                    </div>
                    <div class="p-4 space-y-3">
                        <div
                            class="bg-amber-50 border border-amber-200 rounded p-3 text-xs text-amber-900 leading-relaxed font-medium">
                            <span class="font-bold block uppercase text-[10px] text-amber-800 mb-1">Instruksi
                                Pengerjaan:</span>
                            <span id="cp-instruksi-teks">—</span>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 pt-2 text-xs border-t border-gray-100">
                            <div>
                                <span class="text-gray-400 block text-[10px] uppercase font-bold">Pemberi Tugas</span>
                                <span class="font-bold text-gray-700" id="cp-pemberi-tugas">—</span>
                            </div>
                            <div>
                                <span class="text-gray-400 block text-[10px] uppercase font-bold">Waktu Penugasan</span>
                                <span class="font-semibold text-gray-700" id="cp-waktu-tugas">—</span>
                            </div>
                            <div>
                                <span class="text-gray-400 block text-[10px] uppercase font-bold">Syarat Submit</span>
                                <span class="text-[#1ab394] font-bold">Wajib 100% Selesai Dicentang</span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- 2. Identitas Unit & Alokasi Penempatan -->
                <div class="bg-white border border-[#e7eaec] rounded shadow-xs overflow-hidden">
                    <div class="bg-[#fafafb] px-4 py-2.5 border-b border-[#e7eaec] flex items-center justify-between">
                        <span class="text-xs font-bold text-gray-700 uppercase tracking-wide flex items-center gap-1.5">
                            <i class="fa fa-cube text-[#1ab394]"></i> 2. Identitas Hardware &amp; Alokasi Pemegang
                        </span>
                        <span class="text-[10px] text-gray-400 font-mono" id="cp-aset-id-text">ID Aset: #—</span>
                    </div>

                    <div class="p-4 grid grid-cols-2 sm:grid-cols-6 gap-3 text-xs font-mono border-b border-gray-100">
                        <div>
                            <span class="text-gray-400 block text-[10px] uppercase font-sans font-bold">No. SAP</span>
                            <span class="font-bold text-gray-800" id="cp-no-sap">—</span>
                        </div>
                        <div>
                            <span class="text-gray-400 block text-[10px] uppercase font-sans font-bold">No.
                                Accounting</span>
                            <span class="font-bold text-gray-800" id="cp-no-aset">—</span>
                        </div>
                        <div>
                            <span class="text-gray-400 block text-[10px] uppercase font-sans font-bold">No. Dokumen
                                PPA</span>
                            <span class="font-bold text-gray-800" id="cp-no-ppa">—</span>
                        </div>
                        <div>
                            <span class="text-gray-400 block text-[10px] uppercase font-sans font-bold">Tgl.
                                Pembelian</span>
                            <span class="font-bold text-gray-800" id="cp-tgl-beli">—</span>
                        </div>
                        <div>
                            <span class="text-gray-400 block text-[10px] uppercase font-sans font-bold">Hostname</span>
                            <span class="font-bold text-gray-800 uppercase" id="cp-hostname">—</span>
                        </div>
                        <div>
                            <span class="text-gray-400 block text-[10px] uppercase font-sans font-bold">Nomor IT
                                (QR)</span>
                            <span
                                class="inline-block bg-emerald-50 text-emerald-700 border border-emerald-200 font-bold px-1.5 py-0.5 rounded text-[10px]"
                                id="cp-rfid-code">
                                —
                            </span>
                        </div>
                    </div>

                    <div
                        class="p-4 bg-emerald-50/30 border-b border-gray-100 grid grid-cols-1 sm:grid-cols-3 gap-3 text-xs">
                        <div>
                            <span class="text-gray-400 block text-[10px] uppercase font-bold">Calon Pemegang / User</span>
                            <span class="font-bold text-gray-800 flex items-center gap-1.5 mt-0.5">
                                <i class="fa fa-user text-gray-400 text-xs"></i>
                                <span id="cp-pemegang-nama">—</span>
                            </span>
                        </div>
                        <div>
                            <span class="text-gray-400 block text-[10px] uppercase font-bold">Divisi</span>
                            <span class="font-semibold text-gray-700 flex items-center gap-1.5 mt-0.5">
                                <i class="fa fa-briefcase text-gray-400 text-xs"></i>
                                <span id="cp-pemegang-dept">—</span>
                            </span>
                        </div>
                        <div>
                            <span class="text-gray-400 block text-[10px] uppercase font-bold">Lokasi Gedung &amp; Ruangan</span>
                            <span class="text-gray-700 font-semibold flex items-center gap-1.5 mt-0.5">
                                <i class="fa fa-map-marker text-red-400 text-xs"></i>
                                <span id="cp-pemegang-lokasi">—</span>
                            </span>
                        </div>
                    </div>
                    <div class="p-4 border-b border-gray-100 grid grid-cols-1 sm:grid-cols-3 gap-3 text-xs">
                        <div>
                            <span class="text-gray-400 block text-[10px] uppercase font-bold">Kondisi Fisik Unit</span>
                            <span id="cp-kondisi-badge" class="inline-block mt-0.5">—</span>
                        </div>
                        <div class="sm:col-span-2">
                            <span class="text-gray-400 block text-[10px] uppercase font-bold">Catatan Officer</span>
                            <span id="cp-kondisi-catatan" class="font-medium text-gray-700">—</span>
                        </div>
                    </div>
                    <div class="p-4 bg-[#fafafb]">
                        <span class="text-[10px] font-bold text-gray-400 uppercase tracking-wide block mb-2">Spesifikasi
                            Hardware Unit:</span>
                        <div id="cp-spek-list" class="grid grid-cols-2 sm:grid-cols-3 gap-2 text-xs">
                            <div class="col-span-full text-gray-400 italic text-center py-1">Memuat spesifikasi...</div>
                        </div>
                    </div>
                </div>

                <!-- 3. Checkpoint Pengerjaan Fisik -->
                <div class="bg-white border-2 border-[#1ab394] rounded-lg shadow-sm overflow-hidden">
                    <div class="bg-[#1ab394] px-4 py-2.5 text-white flex items-center justify-between">
                        <span class="text-xs font-bold uppercase tracking-wide flex items-center gap-1.5">
                            <i class="fa fa-tasks"></i> 3. Poin Checkpoint Fisik &amp; Pengujian Unit
                        </span>
                        <span id="cp-counter-check" class="text-xs font-mono font-bold bg-black/20 px-2 py-0.5 rounded">
                            0 / 0 Selesai
                        </span>
                    </div>
                    <div class="p-4 space-y-3.5">
                        <div class="flex items-center justify-between">
                            <p class="text-xs text-gray-500 m-0 leading-relaxed" id="cp-instruksi-hint">
                                Lakukan pengujian fisik unit. Berikan tanda centang pada poin yang telah selesai.
                            </p>
                            <button type="button" id="btn-cp-check-all" onclick="checkAllCheckpoints(true)"
                                class="text-[11px] font-bold text-[#1ab394] hover:underline cursor-pointer border-0 bg-transparent p-0">
                                Centang Semua
                            </button>
                        </div>

                        <!-- Checkpoint List Container -->
                        <div id="cp-checkbox-container" class="space-y-2">
                            <div
                                class="p-5 text-center text-gray-400 italic text-xs bg-gray-50 border border-dashed border-gray-200 rounded">
                                Memuat poin checkpoint...
                            </div>
                        </div>

                        <!-- Progress Bar Visual -->
                        <div class="pt-3 border-t border-gray-100">
                            <div class="flex justify-between items-center text-xs font-semibold text-gray-600 mb-1">
                                <span>Persentase Checklist Tim:</span>
                                <span id="cp-progress-text" class="font-mono text-[#1ab394]">0%</span>
                            </div>
                            <div class="w-full bg-gray-200 rounded-full h-2 overflow-hidden">
                                <div id="cp-progress-bar"
                                    class="h-2 bg-[#1ab394] transition-all duration-300 rounded-full"
                                    style="width: 0%;"></div>
                            </div>
                            <p id="cp-lock-notice"
                                class="text-[11px] text-amber-600 font-medium m-0 mt-1.5 flex items-center gap-1">
                                <i class="fa fa-lock"></i> Tombol kirim terkunci (disabled) sampai seluruh poin
                                checkpoint dicentang 100%.
                            </p>
                        </div>
                    </div>
                </div>

                <!-- 4. Foto Dokumentasi Fisik Acuan -->
                <div class="bg-white border border-[#e7eaec] rounded shadow-xs overflow-hidden">
                    <div class="bg-[#fafafb] px-4 py-2.5 border-b border-[#e7eaec] flex items-center justify-between">
                        <span class="text-xs font-bold text-gray-700 uppercase tracking-wide flex items-center gap-1.5">
                            <i class="fa fa-camera text-gray-500"></i> 4. Referensi Foto Fisik Unit (Saat Diinput)
                        </span>
                        <span class="text-[10px] text-gray-400" id="cp-foto-count">Total Foto</span>
                    </div>
                    <div class="p-4">
                        <div id="cp-fotos-gallery" class="grid grid-cols-2 sm:grid-cols-4 md:grid-cols-5 gap-3"></div>
                        <div id="cp-no-fotos"
                            class="hidden text-center py-4 text-gray-400 italic text-xs bg-gray-50 border border-dashed border-gray-200 rounded">
                            Tidak ada foto dokumentasi fisik acuan.
                        </div>
                    </div>
                </div>

            </form>
        </div>

        <!-- Footer Modal -->
        <div class="bg-white border-t border-[#e7eaec] px-6 py-3 flex justify-between items-center shrink-0">
            <button type="button" onclick="closeModalCheckpoint()"
                class="bg-white border border-gray-300 text-gray-700 hover:bg-gray-50 px-4 py-2 rounded text-xs font-semibold cursor-pointer shadow-xs">
                Tutup
            </button>
            <button type="button" id="btn-submit-checkpoint" onclick="triggerKonfirmasiCheckpoint()" disabled
                class="bg-gray-300 text-gray-500 cursor-not-allowed px-6 py-2 rounded text-xs font-bold border-0 shadow-none flex items-center gap-1.5 transition">
                <i class="fa fa-paper-plane"></i> Kirim Hasil Checkpoint
            </button>
        </div>

    </div>
</div>

<!-- MODAL POPUP WARNING KONFIRMASI CHECKPOINT -->
<div id="modal-warning-checkpoint"
    class="fixed inset-0 z-[60] hidden bg-black/60 backdrop-blur-xs flex items-center justify-center p-4 animate-fadeIn">
    <div class="bg-white rounded-lg shadow-2xl w-full max-w-sm overflow-hidden border border-gray-200">
        <div class="bg-[#1ab394] px-4 py-3 text-white flex items-center gap-2 font-bold text-xs uppercase">
            <i class="fa fa-check-circle text-base"></i>
            <span>Konfirmasi Hasil Checkpoint</span>
        </div>
        <div class="p-5 text-center">
            <div
                class="w-12 h-12 rounded-full bg-emerald-50 text-[#1ab394] border border-emerald-200 flex items-center justify-center mx-auto mb-3 text-xl">
                <i class="fa fa-shield"></i>
            </div>
            <h4 class="text-sm font-bold text-gray-800 mb-1">Kirimkan Hasil Pengujian?</h4>
            <p class="text-xs text-gray-500 leading-relaxed m-0">
                Semua poin checkpoint telah tercentang 100%. Tugas akan langsung dialihkan ke status <b>Menunggu
                    Verifikasi Akhir</b> Supervisor.
            </p>
        </div>
        <div class="bg-gray-50 border-t border-gray-100 px-4 py-3 flex justify-end gap-2">
            <button type="button" onclick="closeModalWarningCheckpoint()"
                class="px-3 py-1.5 bg-white border border-gray-300 rounded text-xs font-semibold text-gray-600 hover:bg-gray-100 cursor-pointer shadow-xs">
                Periksa Lagi
            </button>
            <button type="button" onclick="executeCheckpointSubmit()"
                class="px-4 py-1.5 bg-[#1ab394] hover:bg-[#18a689] text-white rounded text-xs font-bold border-0 cursor-pointer shadow-xs flex items-center gap-1">
                <i class="fa fa-paper-plane"></i> Ya, Kirim Sekarang
            </button>
        </div>
    </div>
</div>

<script>
    function _cpEscapeHtml(str) {
        if (str === null || str === undefined) return '';
        return String(str)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    }

    var _cpIsReadOnly = false;

    window.openModalCheckpoint = function(taskId) {
        var modal = document.getElementById('modal-checkpoint-tim');
        if (!modal) {
            console.error('Elemen modal-checkpoint-tim tidak ditemukan di DOM!');
            return;
        }

        document.getElementById('form-checkpoint-tim').action = '/master-aset/submit-checkpoint/' + taskId;
        document.getElementById('form-checkpoint-tim').reset();
        document.getElementById('cp-checkbox-container').innerHTML = '<div class="p-5 text-center text-gray-400 italic text-xs">Memuat poin checkpoint...</div>';
        document.getElementById('cp-spek-list').innerHTML = '<div class="col-span-full text-gray-400 italic text-center py-1">Memuat spesifikasi...</div>';
        document.getElementById('cp-fotos-gallery').innerHTML = '';
        document.getElementById('cp-no-fotos').classList.add('hidden');
        document.getElementById('cp-kondisi-badge').innerHTML = '—';
        document.getElementById('cp-kondisi-catatan').innerText = '—';
        document.getElementById('cp-already-submitted-banner').classList.add('hidden');

        _cpIsReadOnly = false;
        lockCheckpointSubmitButton(true);

        modal.classList.remove('hidden');
        document.body.classList.add('overflow-hidden');

        fetch('/api/get-spesifikasi/' + taskId, {
            headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
        })
            .then(res => {
                if (!res.ok) throw new Error('HTTP ' + res.status);
                return res.json();
            })
            .then(data => {
                const currentStatus = String(data.status || 'ditugaskan').toLowerCase();

                if (currentStatus !== 'ditugaskan') {
                    _cpIsReadOnly = true;
                    document.getElementById('cp-already-submitted-banner').classList.remove('hidden');
                    document.getElementById('btn-cp-check-all').classList.add('hidden');
                    document.getElementById('cp-instruksi-hint').innerText = 'Hasil pengujian telah dikirimkan. Mode hanya-lihat (Read-Only).';
                } else {
                    _cpIsReadOnly = false;
                    document.getElementById('cp-already-submitted-banner').classList.add('hidden');
                    document.getElementById('btn-cp-check-all').classList.remove('hidden');
                    document.getElementById('cp-instruksi-hint').innerText = 'Lakukan pengujian fisik unit. Berikan tanda centang pada poin yang telah selesai.';
                }

                const attrMap = Object.assign({}, data.attr_map || {});
                if (Array.isArray(data.attributes)) {
                    data.attributes.forEach(a => {
                        const key = String(a.attribute_name || '').trim();
                        if (key) attrMap[key] = a.attribute_value || '';
                    });
                }

                // 1. Identitas Aset
                if (data.aset) {
                    document.getElementById('cp-aset-id-text').innerText = 'ID Aset: #' + (data.aset.id || taskId);
                    document.getElementById('cp-no-sap').innerText = data.aset.no_sap || '—';
                    document.getElementById('cp-no-aset').innerText = (data.aset.no_aset && !data.aset.no_aset.startsWith('DRAFT-')) ? data.aset.no_aset : 'Menunggu Final ACC';
                    document.getElementById('cp-no-ppa').innerText = data.aset.nomor_ppa || data.aset.nomor_dokumen || attrMap['nomor_ppa'] || '—';
                    document.getElementById('cp-tgl-beli').innerText = data.aset.tanggal_pembelian_fmt || '—';
                    document.getElementById('cp-hostname').innerText = data.aset.hostname || '—';
                    document.getElementById('cp-rfid-code').innerText = data.aset.rfid_code || '—';
                }

                // 2. Alokasi Pemegang
                const pemegangNama = attrMap['nama_pengguna'] || '—';
                const pemegangDept = (attrMap['departemen'] || '—') + (attrMap['sub_departemen'] ? ' - ' + attrMap['sub_departemen'] : '');
                const pemegangLokasi = (attrMap['lokasi_ruang'] || '—') + (attrMap['ruangan'] ? ' (' + attrMap['ruangan'] + ')' : '');

                document.getElementById('cp-pemegang-nama').innerText = pemegangNama;
                document.getElementById('cp-pemegang-dept').innerText = pemegangDept;
                document.getElementById('cp-pemegang-lokasi').innerText = pemegangLokasi;

                document.getElementById('cp-kondisi-badge').innerHTML = kondisiBadgeHtml(data.kondisi);
                document.getElementById('cp-kondisi-catatan').innerText = data.keterangan || '—';

                // 3. Instruksi
                document.getElementById('cp-instruksi-teks').innerText = data.deskripsi || '—';
                document.getElementById('cp-pemberi-tugas').innerText = data.pemberi_tugas || 'Supervisor';
                document.getElementById('cp-waktu-tugas').innerText = data.waktu_penugasan || '—';
                
                var statusBadgeEl = document.getElementById('cp-status-badge');
                if (statusBadgeEl) {
                    statusBadgeEl.innerText = currentStatus.toUpperCase().replace(/_/g, ' ');
                    if (currentStatus === 'menunggu_verifikasi') {
                        statusBadgeEl.className = 'bg-orange-100 text-orange-800 border border-orange-300 font-mono text-[10px] font-bold px-2 py-0.5 rounded uppercase';
                    } else if (currentStatus === 'selesai') {
                        statusBadgeEl.className = 'bg-emerald-100 text-emerald-800 border border-emerald-300 font-mono text-[10px] font-bold px-2 py-0.5 rounded uppercase';
                    } else {
                        statusBadgeEl.className = 'bg-blue-100 text-blue-800 border border-blue-300 font-mono text-[10px] font-bold px-2 py-0.5 rounded uppercase';
                    }
                }

                // 4. Spesifikasi Hardware
                const spekContainer = document.getElementById('cp-spek-list');
                spekContainer.innerHTML = '';
                if (data.attributes && data.attributes.length > 0) {
                    data.attributes.forEach(attr => {
                        spekContainer.innerHTML += `
                            <div>
                                <span class="text-gray-400 text-[10px] block uppercase">${_cpEscapeHtml(attr.attribute_label || attr.attribute_name)}:</span>
                                <span class="font-semibold text-gray-700">${_cpEscapeHtml(attr.attribute_value || '—')}</span>
                            </div>
                        `;
                    });
                } else {
                    spekContainer.innerHTML = '<div class="col-span-full text-gray-400 italic text-xs">Tidak ada data spesifikasi terdaftar.</div>';
                }

                // 5. Foto Dokumentasi
                const gallery = document.getElementById('cp-fotos-gallery');
                const noFoto = document.getElementById('cp-no-fotos');
                const countBadge = document.getElementById('cp-foto-count');
                gallery.innerHTML = '';
                if (data.photos && data.photos.length > 0) {
                    countBadge.innerText = 'Total: ' + data.photos.length + ' Foto';
                    noFoto.classList.add('hidden');
                    data.photos.forEach(url => {
                        gallery.innerHTML += `
                            <div class="border border-gray-200 rounded-lg overflow-hidden group relative bg-gray-50 shadow-xs aspect-square flex items-center justify-center">
                                <img src="${_cpEscapeHtml(url)}" class="w-full h-full object-cover select-none">
                                <a href="${_cpEscapeHtml(url)}" target="_blank" class="absolute inset-0 bg-black/40 opacity-0 group-hover:opacity-100 transition flex items-center justify-center text-white text-[11px] font-bold gap-1 no-underline">
                                    <i class="fa fa-search-plus"></i> Lihat
                                </a>
                            </div>
                        `;
                    });
                } else {
                    countBadge.innerText = '0 Foto';
                    noFoto.classList.remove('hidden');
                }

                // 6. Checkpoint
                const cpContainer = document.getElementById('cp-checkbox-container');
                cpContainer.innerHTML = '';

                if (data.checkpoints && data.checkpoints.length > 0) {
                    data.checkpoints.forEach(cp => {
                        const isDone = (cp.is_checked_tim == 1 || cp.is_checked_tim === true);
                        const isSvp = (cp.is_checked_svp == 1 || cp.is_checked_svp === true);

                        const disabledAttr = _cpIsReadOnly ? 'disabled' : '';
                        const cursorClass = _cpIsReadOnly ? 'cursor-not-allowed opacity-75' : 'cursor-pointer hover:bg-emerald-50/50 hover:border-[#1ab394]';

                        cpContainer.innerHTML += `
                            <label class="flex items-center gap-3 p-3 border border-gray-200 rounded-lg select-none transition bg-white ${cursorClass}">
                                <input type="checkbox" name="checked_points[]" value="${cp.id}"
                                    class="chk-point-modal w-4 h-4 text-[#1ab394] rounded border-gray-300 focus:ring-[#1ab394]"
                                    ${isDone ? 'checked' : ''}
                                    ${disabledAttr}
                                    onchange="calculateCheckpointModalProgress()">
                                <div class="flex-1 text-xs">
                                    <span class="font-bold text-gray-700 block">${_cpEscapeHtml(cp.nama_poin)}</span>
                                    ${isSvp ? '<span class="text-[10px] text-green-600 font-semibold inline-flex items-center gap-1 mt-0.5"><i class="fa fa-check-circle"></i> Sudah di-ACC Supervisor</span>' : ''}
                                </div>
                            </label>
                        `;
                    });
                    calculateCheckpointModalProgress();
                } else {
                    cpContainer.innerHTML = '<div class="p-5 text-center text-gray-400 italic text-xs bg-gray-50 border border-dashed border-gray-200 rounded">Belum ada poin checkpoint yang ditentukan oleh Supervisor.</div>';
                }
            })
            .catch(err => {
                console.error('Gagal mengambil data modal checkpoint:', err);
                document.getElementById('cp-checkbox-container').innerHTML = '<div class="p-5 text-center text-red-500 text-xs">Gagal memuat data dari server.</div>';
            });
    };

    window.closeModalCheckpoint = function() {
        var modal = document.getElementById('modal-checkpoint-tim');
        if (!modal) return;
        modal.classList.add('hidden');
        document.body.classList.remove('overflow-hidden');
    };

    function calculateCheckpointModalProgress() {
        const checkboxes = document.querySelectorAll('.chk-point-modal');
        const total = checkboxes.length;
        if (total === 0) {
            lockCheckpointSubmitButton(true);
            return;
        }

        let checkedCount = 0;
        checkboxes.forEach(c => {
            if (c.checked) checkedCount++;
        });

        const percent = Math.round((checkedCount / total) * 100);
        document.getElementById('cp-counter-check').innerText = `${checkedCount} / ${total} Selesai`;
        document.getElementById('cp-progress-text').innerText = `${percent}%`;
        document.getElementById('cp-progress-bar').style.width = `${percent}%`;

        if (_cpIsReadOnly) {
            lockCheckpointSubmitButton(true, 'Tugas sudah dikirimkan sebelumnya.');
            return;
        }

        if (checkedCount === total && total > 0) {
            lockCheckpointSubmitButton(false);
        } else {
            lockCheckpointSubmitButton(true);
        }
    }

    function lockCheckpointSubmitButton(isLocked, customNotice = null) {
        const btn = document.getElementById('btn-submit-checkpoint');
        const notice = document.getElementById('cp-lock-notice');
        if (!btn) return;

        if (isLocked) {
            btn.disabled = true;
            btn.className = 'bg-gray-300 text-gray-500 cursor-not-allowed px-6 py-2 rounded text-xs font-bold border-0 shadow-none flex items-center gap-1.5 transition';
            if (notice) {
                notice.classList.remove('hidden');
                if (customNotice) {
                    notice.innerHTML = '<i class="fa fa-lock"></i> ' + customNotice;
                } else {
                    notice.innerHTML = '<i class="fa fa-lock"></i> Tombol kirim terkunci (disabled) sampai seluruh poin checkpoint dicentang 100%.';
                }
            }
        } else {
            btn.disabled = false;
            btn.className = 'bg-[#1ab394] hover:bg-[#18a689] text-white cursor-pointer px-6 py-2 rounded text-xs font-bold border-0 shadow-xs flex items-center gap-1.5 transition';
            if (notice) notice.classList.add('hidden');
        }
    }

    function checkAllCheckpoints(status) {
        if (_cpIsReadOnly) return;
        const checkboxes = document.querySelectorAll('.chk-point-modal');
        checkboxes.forEach(c => c.checked = status);
        calculateCheckpointModalProgress();
    }

    function triggerKonfirmasiCheckpoint() {
        if (_cpIsReadOnly) return;

        const checkboxes = document.querySelectorAll('.chk-point-modal');
        const checked = document.querySelectorAll('.chk-point-modal:checked');

        if (checkboxes.length === 0 || checked.length < checkboxes.length) {
            alert('Semua checkpoint wajib dicentang (100%) sebelum mengirim hasil!');
            return;
        }

        document.getElementById('modal-warning-checkpoint').classList.remove('hidden');
    }

    function closeModalWarningCheckpoint() {
        document.getElementById('modal-warning-checkpoint').classList.add('hidden');
    }

    function executeCheckpointSubmit() {
        closeModalWarningCheckpoint();
        document.getElementById('form-checkpoint-tim').submit();
    }

    document.addEventListener('click', function (e) {
        if (e.target.id === 'modal-checkpoint-tim') closeModalCheckpoint();
        if (e.target.id === 'modal-warning-checkpoint') closeModalWarningCheckpoint();
    });
</script>