@php
    $aset       = $task->aset ?? null;
    $noAset     = $aset->no_aset ?? '—';
    $rfidQr     = $aset->rfid_code ?? $noAset;
    $noSap      = $aset->no_sap ?? '—';
    $noGaransi  = $aset->nomor_garansi ?? '—';
    $qrUrl      = 'https://api.qrserver.com/v1/create-qr-code/?size=150x150&data=' . urlencode($rfidQr);
    $pct        = (int) ($task->progress_percent ?? 0);
    $statusNow  = strtolower($task->status ?? '');
    
    // Penanganan relasi petugas kurir
    $kurirId    = (int) ($task->kurir_id ?? ($task->assigned_to ?? 0));
    $namaKurir  = $task->kurir->nama ?? '—';
    $isMyTask   = ($kurirId === (int) $currentUserId);
    $isSvpAdmin = in_array($userRole, ['supervisor', 'admin']);

    // Pembersihan URL foto dari sisa karakter kutip JSON
    $cleanFotoLetak = !empty($fotoLetak) ? trim($fotoLetak, '"\' ') : null;
    $cleanFotoBast  = !empty($fotoBast) ? trim($fotoBast, '"\' ') : null;

    $urlFotoLetak = $cleanFotoLetak ? (str_starts_with($cleanFotoLetak, 'http') ? $cleanFotoLetak : asset('storage/' . $cleanFotoLetak)) : null;
    $urlFotoBast  = $cleanFotoBast ? (str_starts_with($cleanFotoBast, 'http') ? $cleanFotoBast : asset('storage/' . $cleanFotoBast)) : null;

    // Palet Warna Status Standar Inspinia
    $statusMap = [
        'belum_dikonfirmasi' => ['label' => 'MENUNGGU TIM',    'class' => 'bg-[#1c84c6] text-white'],
        'sedang_dikerjakan'  => ['label' => 'PROSES TIM / REVISI', 'class' => 'bg-[#f8ac59] text-white'],
        'menunggu_validasi'  => ['label' => 'MENUNGGU VALIDASI', 'class' => 'bg-[#9b59b6] text-white'],
        'selesai_acc'        => ['label' => 'SELESAI (ACC)',     'class' => 'bg-[#1ab394] text-white'],
    ];
    $stInfo = $statusMap[$statusNow] ?? ['label' => strtoupper(str_replace('_', ' ', $statusNow)), 'class' => 'bg-gray-500 text-white'];
@endphp

{{-- 1. QR Code (Nomor IT) --}}
<td class="p-2.5 text-center align-middle">
    <div class="flex flex-col items-center gap-1 mx-auto cursor-pointer" onclick="showPhotoZoom('{{ $qrUrl }}', 'Nomor IT: {{ e($rfidQr) }}')">
        <div class="p-1 bg-white border border-gray-200 rounded shadow-3xs hover:border-[#1ab394] transition">
            <img src="{{ $qrUrl }}" class="w-9 h-9 block select-none" loading="lazy">
        </div>
        <span class="font-mono text-[9px] bg-emerald-50 text-emerald-800 border border-emerald-200 px-1 py-0.5 rounded font-bold truncate max-w-[85px] block">
            {{ $rfidQr }}
        </span>
    </div>
</td>

{{-- 2. Identitas Unit & Administrasi (Konsisten 3 Baris Standar) --}}
<td class="p-2.5 text-left align-middle font-mono text-[10px] text-gray-500">
    <div class="space-y-0.5">
        <div>No. Accounting: <span class="font-bold text-gray-800 text-xs">{{ $noAset }}</span></div>
        <div class="text-[#1ab394] font-semibold font-sans text-[11px] leading-snug">{{ $namaBarang ?: 'Hardware Unit' }}</div>
        <div>Nomor SAP: <span class="font-bold text-gray-700">{{ $noSap }}</span></div>
        <div>Nomor Garansi: <span class="font-bold text-gray-700">{{ $noGaransi }}</span></div>
    </div>
</td>

{{-- 3. Storage TS & Alasan --}}
<td class="p-2.5 text-center align-middle">
    @if(!empty($task->lokasi_penyimpanan_ts) && $task->lokasi_penyimpanan_ts !== '—')
        <span class="text-[11px] text-blue-600 font-bold block">{{ $task->lokasi_penyimpanan_ts }}</span>
        @if(!empty($task->alasan_pemindahan))
            <span class="text-[10px] text-gray-500 italic block mt-0.5 break-words max-w-[150px] mx-auto">{{ $task->alasan_pemindahan }}</span>
        @endif
    @else
        <span class="text-gray-400 italic text-[10px]">— Belum Ditarik —</span>
    @endif
</td>

{{-- 4. Instruksi Tugas --}}
<td class="p-2.5 leading-relaxed align-middle col-instruksi">
    <div class="text-[11px] text-gray-700 text-justify">
        {{ $task->instruksi_supervisor ?? ($task->deskripsi ?? '—') }}
    </div>
</td>

{{-- 5. Progress --}}
<td class="p-2.5 text-center align-middle">
    <div class="w-full bg-gray-200 rounded-full h-1.5 mb-1 overflow-hidden">
        <div class="bg-[#1ab394] h-full rounded-full transition-all duration-300" style="width: {{ $pct }}%"></div>
    </div>
    <span class="text-[9px] font-mono font-bold text-[#1ab394]">{{ $pct }}%</span>
</td>

{{-- 6. Petugas Pelaksana --}}
<td class="p-2.5 text-center align-middle">
    <span class="text-[11px] font-semibold text-gray-700 block">{{ $namaKurir }}</span>
</td>

{{-- 7. Foto Storage --}}
<td class="p-2.5 text-center align-middle">
    @if($urlFotoLetak)
        <button type="button" onclick="showPhotoZoom('{{ $urlFotoLetak }}', 'Foto Rak TS: {{ e($noAset) }}')" class="text-[10px] text-blue-600 font-bold border border-blue-200 bg-blue-50 hover:bg-blue-100 px-2 py-1 rounded cursor-pointer transition shadow-3xs">
            <i class="fa fa-image mr-1"></i>Foto
        </button>
    @else
        <span class="text-gray-300 select-none">—</span>
    @endif
</td>

{{-- 8. Berkas BAST --}}
<td class="p-2.5 text-center align-middle">
    @if($urlFotoBast)
        <button type="button" onclick="showPhotoZoom('{{ $urlFotoBast }}', 'BAST Retur Fisik: {{ e($noAset) }}')" class="text-[10px] text-purple-600 font-bold border border-purple-200 bg-purple-50 hover:bg-purple-100 px-2 py-1 rounded cursor-pointer transition shadow-3xs">
            <i class="fa fa-file-image-o mr-1"></i>BAST
        </button>
    @else
        <span class="text-gray-300 select-none">—</span>
    @endif
</td>

{{-- 9. STATUS ALUR (BADGE TUNGGAL KONSISTEN) --}}
<td class="p-2.5 text-center align-middle whitespace-nowrap">
    <span class="px-2.5 py-1 rounded text-[9px] font-bold uppercase tracking-wider shadow-3xs inline-block {{ $stInfo['class'] }}">
        {{ $stInfo['label'] }}
    </span>
</td>

{{-- 10. AKSI OPERASIONAL --}}
<td class="p-2.5 text-center align-middle">
    <div class="action-btn-group space-y-1">
        {{-- Tombol Log Histori Audit --}}
        <button type="button" onclick="bukaModalHistoriPindah({{ $task->id }})" class="w-full bg-white border border-gray-300 text-gray-700 px-2 py-1 rounded text-[10px] font-bold hover:bg-gray-50 flex items-center justify-center gap-1 shadow-3xs transition">
            <i class="fa fa-history text-[#1ab394]"></i> Log
        </button>

        {{-- Tombol Lapor Selesai (Khusus Petugas Terpilih) --}}
        @if(in_array($statusNow, ['belum_dikonfirmasi', 'sedang_dikerjakan']) && ($isMyTask || $isSvpAdmin))
            <button type="button" onclick="bukaModalLaporanTim({{ $task->id }}, '{{ e($noAset) }}', '{{ e($task->instruksi_supervisor ?? $task->deskripsi ?? '') }}', {{ (int) $task->aset_id }})" class="w-full bg-[#1ab394] hover:bg-[#18a689] text-white px-2 py-1 rounded text-[10px] font-bold border-0 cursor-pointer shadow-3xs transition flex items-center justify-center gap-1">
                <i class="fa fa-truck"></i> Lapor Selesai
            </button>
        @endif

        {{-- Tombol Validasi (Khusus Atasan / Supervisor) --}}
        @if($statusNow === 'menunggu_validasi' && $isSvpAdmin)
            <button type="button" onclick="bukaModalValidasiSvp({{ $task->id }}, '{{ e($noAset) }}', '{{ $pindahDetailB64 }}')" class="w-full bg-[#f8ac59] hover:bg-orange-600 text-white px-2 py-1 rounded text-[10px] font-bold border-0 cursor-pointer shadow-3xs animate-pulse flex items-center justify-center gap-1 transition">
                <i class="fa fa-gavel"></i> Validasi
            </button>
        @endif

        {{-- Tombol Edit & Hapus (Khusus Atasan sebelum dikerjakan) --}}
        @if($statusNow === 'belum_dikonfirmasi' && $isSvpAdmin)
            <div class="flex gap-1 pt-0.5">
                <button type="button" onclick="bukaModalEditPenugasan({{ $task->id }}, '{{ e($noAset) }}', {{ $kurirId }}, '{{ e($task->instruksi_supervisor ?? $task->deskripsi ?? '') }}')" class="flex-1 bg-white border border-gray-300 text-gray-600 px-1.5 py-0.5 rounded text-[9px] font-semibold hover:bg-gray-50 transition">
                    Edit
                </button>
                <button type="button" onclick="konfirmasiHapus({{ $task->id }}, '{{ e($noAset) }}')" class="flex-1 bg-white border border-red-200 text-red-600 px-1.5 py-0.5 rounded text-[9px] font-semibold hover:bg-red-50 transition">
                    Hapus
                </button>
            </div>
        @endif
    </div>
</td>