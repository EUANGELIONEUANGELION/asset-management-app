@extends('layouts.app')

@section('title', 'Detail Inventory Asset - ' . $asset->no_aset)

@push('styles')
<style>
    .custom-scroll::-webkit-scrollbar { width: 5px; height: 5px; }
    .custom-scroll::-webkit-scrollbar-track { background: #f8fafc; }
    .custom-scroll::-webkit-scrollbar-thumb { background-color: #cbd5e1; border-radius: 4px; }
    .tab-btn.active { background-color: #1ab394 !important; color: #fff !important; border-color: #1ab394 !important; }

    .lbl { font-size: 10px; font-weight: 700; color: #9ca3af; text-transform: uppercase; letter-spacing: .05em; }
    .row-info { display: flex; justify-content: space-between; align-items: center; gap: 10px; padding: 8px 0; border-bottom: 1px solid #f1f3f4; font-size: 12px; }
    .row-info:last-child { border-bottom: 0; }
    .row-info > span:first-child { color: #9ca3af; }
    .row-info > b { color: #1f2937; text-align: right; }
    .dt { width: 100%; border-collapse: collapse; font-size: 12px; text-align: left; }
    .dt th { padding: 10px 12px; background: #fafafa; color: #6b7280; font-size: 10px; font-weight: 800; text-transform: uppercase; letter-spacing: .04em; border-bottom: 1px solid #e7eaec; white-space: nowrap; }
    .dt td { padding: 12px; border-bottom: 1px solid #f1f3f4; vertical-align: top; color: #4b5563; }
    .dt tbody tr:hover td { background: #f8fdfb; }
    .dt .c { text-align: center; }
    .empty { padding: 36px 12px; text-align: center; color: #9ca3af; font-style: italic; font-size: 12px; }
    .tag { display: inline-block; padding: 1px 8px; border-radius: 3px; font-size: 10px; font-weight: 700; text-transform: uppercase; border: 1px solid; }
    .thumb { width: 40px; height: 40px; border-radius: 4px; overflow: hidden; border: 1px solid #d1d5db; cursor: pointer; margin: 0 auto; background: #fff; }
    .thumb img { width: 100%; height: 100%; object-fit: cover; display: block; }
</style>
@endpush

@section('content')
@php
    $qrCodeVal = $asset->rfid_code ?: $asset->no_aset;
    $qrUrl = "https://api.qrserver.com/v1/create-qr-code/?size=250x250&data=" . urlencode($qrCodeVal);
    $isFinal = in_array(strtolower($asset->status ?? ''), ['liquidated', 'dijual'], true);
    $userRole = strtolower(Auth::user()->role ?? '');
    $canAction = in_array($userRole, ['officer', 'supervisor', 'admin'], true);

    $dokInput    = optional($asset->dokumentasi)->where('jenis_dokumentasi', 'input_aset')->first();
    $attrKondisi = optional(collect($attributes)->firstWhere('attribute_name', 'kondisi'))->attribute_value;
    $attrKet     = optional(collect($attributes)->firstWhere('attribute_name', 'keterangan'))->attribute_value;
    $kondisiRaw  = strtolower((string) ($dokInput->kondisi ?? $attrKondisi ?? ''));
    $kondisiNorm = $kondisiRaw === '' ? null : (in_array($kondisiRaw, ['aman', 'baru', 'baik'], true) ? 'aman' : 'dengan_catatan');
    $kondisiCatatan = $dokInput->keterangan ?? $attrKet;

    $isLegacy  = fn($a) => stripos(($a->attribute_name ?? '') . ' ' . ($a->attribute_label ?? ''), 'legacy') !== false;
    $legacyAttr = collect($attributes)->first($isLegacy);
    $nomorIt    = $asset->rfid_code ?: optional($legacyAttr)->attribute_value;

    $badgeStatus = match($asset->status) {
        'ready'         => ['bg'=>'bg-emerald-100 text-emerald-800 border-emerald-200', 'label'=>'Ready'],
        'dipinjamkan'   => ['bg'=>'bg-blue-100 text-blue-800 border-blue-200', 'label'=>'Dipinjamkan'],
        'terdistribusi' => ['bg'=>'bg-teal-100 text-teal-800 border-teal-200', 'label'=>'Terdistribusi'],
        'maintenance'   => ['bg'=>'bg-amber-100 text-amber-800 border-amber-200', 'label'=>'Maintenance'],
        'liquidated'    => ['bg'=>'bg-rose-100 text-rose-800 border-rose-200', 'label'=>'Liquidated'],
        'dijual'        => ['bg'=>'bg-purple-100 text-purple-800 border-purple-200', 'label'=>'Terjual'],
        'rusak_total'   => ['bg'=>'bg-red-100 text-red-800 border-red-200', 'label'=>'Rusak Total'],
        default         => ['bg'=>'bg-gray-100 text-gray-700 border-gray-200', 'label'=>str_replace('_',' ',$asset->status)],
    };
@endphp

<div class="w-full min-h-screen bg-[#f3f3f4] p-4 sm:p-6 space-y-5">

    {{-- TOAST ALERTS --}}
    @if(session('toast_success'))
        <div class="p-3 bg-[#1ab394] text-white rounded text-xs font-bold flex justify-between items-center animate-fadeIn">
            <span><i class="fa fa-check-circle mr-1.5"></i> {{ session('toast_success') }}</span>
            <button type="button" onclick="this.parentElement.remove()" class="bg-transparent border-0 text-white font-bold cursor-pointer text-base leading-none">&times;</button>
        </div>
    @endif
    @if(session('toast_warning'))
        <div class="p-3 bg-amber-500 text-white rounded text-xs font-bold flex justify-between items-center animate-fadeIn">
            <span><i class="fa fa-exclamation-triangle mr-1.5"></i> {{ session('toast_warning') }}</span>
            <button type="button" onclick="this.parentElement.remove()" class="bg-transparent border-0 text-white font-bold cursor-pointer text-base leading-none">&times;</button>
        </div>
    @endif
    @if(session('toast_error'))
        <div class="p-3 bg-red-600 text-white rounded text-xs font-bold flex justify-between items-center animate-fadeIn">
            <span><i class="fa fa-times-circle mr-1.5"></i> {{ session('toast_error') }}</span>
            <button type="button" onclick="this.parentElement.remove()" class="bg-transparent border-0 text-white font-bold cursor-pointer text-base leading-none">&times;</button>
        </div>
    @endif

    {{-- TOPBAR --}}
    <div class="bg-white border border-[#e7eaec] rounded px-6 py-4 flex flex-col sm:flex-row justify-between items-start sm:items-center gap-3">
        <div class="min-w-0">
            <div class="flex items-center gap-2.5 flex-wrap">
                <a href="{{ route('inventory_aset.index') }}" class="text-gray-400 hover:text-gray-700 text-sm no-underline"><i class="fa fa-arrow-left"></i></a>
                <h2 class="text-lg font-bold text-gray-800 m-0 flex items-center gap-2">
                    <i class="fa fa-desktop text-[#1ab394]"></i> Rincian Lengkap Inventaris Aset
                </h2>
                <span class="tag {{ $badgeStatus['bg'] }}">{{ $badgeStatus['label'] }}</span>
            </div>
        </div>
        <a href="{{ route('inventory_aset.index') }}"
           class="bg-white border border-gray-300 text-gray-700 hover:bg-gray-50 px-3.5 py-2 rounded text-xs font-bold transition flex items-center gap-1.5 no-underline">
            <i class="fa fa-list"></i> Kembali ke Tabel Inventory
        </a>
    </div>

    {{-- GRID ATAS --}}
    <div class="grid grid-cols-1 lg:grid-cols-4 gap-5 items-start">

        {{-- KIRI --}}
        <div class="space-y-5">
            <div class="bg-white border border-[#e7eaec] rounded p-5">
                <p class="lbl mb-3 flex items-center gap-1.5"><i class="fa fa-qrcode text-[#1ab394]"></i> Identitas IT (QR Code)</p>

                <div class="border border-dashed border-gray-300 rounded p-4 text-center bg-[#f8fafc] mb-4">
                    @if($asset->rfid_code)
                        <div class="cursor-pointer" onclick="showPhotoZoom('{{ $qrUrl }}', 'QR IT: {{ $asset->rfid_code }}')">
                            <img src="https://api.qrserver.com/v1/create-qr-code/?size=130x130&data={{ urlencode($asset->rfid_code) }}" class="w-28 h-28 mx-auto block" alt="QR Code">
                        </div>
                        <span class="inline-block mt-2 font-mono text-[10px] font-bold text-emerald-800 break-all">{{ $asset->rfid_code }}</span>
                    @else
                        <div class="py-5 text-gray-400">
                            <i class="fa fa-lock text-3xl block mb-1"></i>
                            <span class="text-xs italic">Nomor IT belum terbit</span>
                        </div>
                    @endif
                </div>

                {{-- TINDAKAN SIKLUS ASET --}}
                @if($canAction)
                    <div class="border-t border-gray-100 pt-3.5 mt-3 space-y-2">
                        <div class="flex items-center justify-between">
                            <span class="lbl"><i class="fa fa-cogs text-[#1ab394] mr-1"></i> Tindakan siklus aset</span>
                            @if($isFinal)<span class="tag bg-purple-50 text-purple-700 border-purple-200">Disposisi</span>@endif
                        </div>

                        @if(!$isFinal)
                            <div class="grid grid-cols-2 gap-2">
                                <button type="button" onclick="bukaDialogPeringatan1({{ $asset->id }}, '{{ $asset->no_aset }}', 'liquidated')"
                                        class="bg-white hover:bg-rose-600 text-rose-700 hover:text-white border border-rose-300 py-1.5 rounded text-[11px] font-bold transition cursor-pointer flex items-center justify-center gap-1">
                                    <i class="fa fa-archive"></i> Liquidated
                                </button>
                                <button type="button" onclick="bukaDialogPeringatan1({{ $asset->id }}, '{{ $asset->no_aset }}', 'dijual')"
                                        class="bg-white hover:bg-purple-600 text-purple-700 hover:text-white border border-purple-300 py-1.5 rounded text-[11px] font-bold transition cursor-pointer flex items-center justify-center gap-1">
                                    <i class="fa fa-money"></i> Terjual
                                </button>
                            </div>
                        @else
                            {{-- STATUS FINAL: TERJUAL ATAU LIQUIDATED --}}
                            @if(!empty($pendingRollback))
                                {{-- JIKA ADA PERMOHONAN PENDING DARI OFFICER --}}
                                <div class="bg-amber-50 border border-amber-300 p-3 rounded text-amber-900 text-xs space-y-2">
                                    <div class="font-bold flex items-center gap-1.5 text-amber-800">
                                        <i class="fa fa-clock-o fa-spin"></i> Menunggu Konfirmasi Rollback
                                    </div>
                                    <p class="m-0 text-[11px] leading-relaxed">
                                        Diajukan oleh: <b>{{ $pendingRollback->nama_pemohon ?? 'Officer' }}</b><br>
                                        Status Pemulihan: <b class="uppercase font-mono text-emerald-800">{{ $pendingRollback->target_status }}</b> (Status Asal)<br>
                                        Alasan: <em>"{{ $pendingRollback->alasan }}"</em>
                                    </p>

                                    @if(in_array($userRole, ['admin', 'supervisor']))
                                        {{-- ADMIN / SUPERVISOR DAPAT LANGSUNG ACC ATAU TOLAK --}}
                                        <div class="grid grid-cols-2 gap-2 pt-1">
                                            <button type="button" onclick="bukaModalApproveRollback({{ $asset->id }}, 'setuju')"
                                                    class="bg-emerald-600 hover:bg-emerald-700 text-white font-bold py-1.5 rounded text-[11px] border-0 cursor-pointer shadow-3xs flex items-center justify-center gap-1">
                                                <i class="fa fa-check"></i> Setujui (ACC)
                                            </button>
                                            <button type="button" onclick="bukaModalApproveRollback({{ $asset->id }}, 'tolak')"
                                                    class="bg-red-600 hover:bg-red-700 text-white font-bold py-1.5 rounded text-[11px] border-0 cursor-pointer shadow-3xs flex items-center justify-center gap-1">
                                                <i class="fa fa-times"></i> Tolak
                                            </button>
                                        </div>
                                    @else
                                        <span class="block text-[10px] text-gray-500 italic mt-1">
                                            <i class="fa fa-lock"></i> Menunggu persetujuan dari Admin / Supervisor.
                                        </span>
                                    @endif
                                </div>
                            @else
                                {{-- BELUM ADA PENGAJUAN: TAMPILKAN TOMBOL SESUAI ROLE --}}
                                <div class="space-y-2">
                                    <div class="bg-gray-50 border border-gray-200 p-2.5 rounded text-gray-700 text-[11px] leading-relaxed flex items-start gap-2">
                                        <i class="fa fa-info-circle text-purple-600 mt-0.5 shrink-0"></i>
                                        <span>Unit berstatus <strong>{{ strtoupper($asset->status) }}</strong>.</span>
                                    </div>

                                    @if(in_array($userRole, ['admin', 'supervisor']))
                                        <button type="button" onclick="bukaModalRollback({{ $asset->id }}, '{{ $asset->no_aset }}', '{{ strtoupper($asset->status) }}', '{{ strtoupper($statusSebelumDisposisi ?? 'READY') }}', 'direct')"
                                                class="w-full bg-[#1ab394] hover:bg-[#18a689] text-white py-2 rounded text-xs font-bold transition shadow-xs cursor-pointer flex items-center justify-center gap-1.5 border-0">
                                            <i class="fa fa-undo"></i> Rollback ke {{ strtoupper($statusSebelumDisposisi ?? 'READY') }} (Admin)
                                        </button>
                                    @else
                                        <button type="button" onclick="bukaModalRollback({{ $asset->id }}, '{{ $asset->no_aset }}', '{{ strtoupper($asset->status) }}', '{{ strtoupper($statusSebelumDisposisi ?? 'READY') }}', 'request')"
                                                class="w-full bg-[#1ab394] hover:bg-[#18a689] text-white py-2 rounded text-xs font-bold transition shadow-xs cursor-pointer flex items-center justify-center gap-1.5 border-0">
                                            <i class="fa fa-paper-plane"></i> Ajukan Rollback ke {{ strtoupper($statusSebelumDisposisi ?? 'READY') }}
                                        </button>
                                    @endif
                                </div>
                            @endif
                        @endif
                    </div>
                @endif

                <div class="border-t border-gray-100 pt-3 mt-4 text-[11px] text-gray-500 space-y-0.5">
                    <div>Didaftar oleh: <b class="text-gray-700">{{ $asset->creator->nama ?? 'Supervisor / Admin' }}</b></div>
                    <div class="font-mono">Waktu: {{ $asset->created_at ? $asset->created_at->format('d/m/Y H:i') : '—' }}</div>
                </div>
            </div>

            {{-- DETAIL OPERASIONAL --}}
            <div class="bg-white border border-[#e7eaec] rounded p-5">
                <p class="lbl mb-2 flex items-center gap-1.5"><i class="fa fa-info-circle text-[#1ab394]"></i> Detail operasional</p>
                <div>
                    <div class="row-info">
                        <span>Kesiapan distribusi</span>
                        @if($asset->is_siap_distribusi)
                            <b class="text-emerald-700"><i class="fa fa-check-circle"></i> Siap</b>
                        @else
                            <b class="text-red-600"><i class="fa fa-lock"></i> Nonaktif</b>
                        @endif
                    </div>
                    <div class="row-info">
                        <span>Kondisi fisik</span>
                        @if($kondisiNorm === 'aman')
                            <b class="text-emerald-700"><i class="fa fa-check-circle"></i> Aman</b>
                        @elseif($kondisiNorm === 'dengan_catatan')
                            <b class="text-amber-700"><i class="fa fa-exclamation-triangle"></i> Dengan catatan</b>
                        @else
                            <b class="text-gray-400">—</b>
                        @endif
                    </div>
                    <div class="row-info font-mono"><span class="font-sans">Hostname</span><b>{{ $asset->hostname ?: '—' }}</b></div>
                    @if($tglBeli)
                        <div class="row-info font-mono"><span class="font-sans">Tanggal pembelian</span><b>{{ $tglBeli->format('d/m/Y') }}</b></div>
                        <div class="row-info font-mono"><span class="font-sans">Usia aset</span>
                            @if($usia && ($usia['valid'] ?? false))<b class="text-emerald-700">{{ $usia['label'] }}</b>
                            @elseif($usia)<b class="text-red-600">{{ $usia['label'] }}</b>
                            @else<b class="text-gray-400">—</b>@endif
                        </div>
                    @else
                        <div class="row-info font-mono"><span class="font-sans">Tahun perolehan</span><b>{{ $tahunPerolehan ?: '—' }}</b></div>
                    @endif
                </div>
                @if($kondisiCatatan)
                    <div class="text-[11px] text-gray-600 border-l-2 border-amber-300 bg-amber-50/50 pl-2.5 pr-2 py-1.5 mt-2 leading-snug">
                        <span class="lbl block">Catatan fisik</span>{{ $kondisiCatatan }}
                    </div>
                @endif
            </div>
        </div>

        {{-- KANAN: SPESIFIKASI & RIWAYAT TABEL --}}
        <div class="lg:col-span-3 space-y-5 min-w-0">
            <div class="bg-white border border-[#e7eaec] rounded p-5">
                <p class="lbl mb-4 flex items-center justify-between border-b border-gray-100 pb-2.5">
                    <span class="flex items-center gap-1.5"><i class="fa fa-sliders text-[#1ab394]"></i> Rincian spesifikasi teknis perangkat</span>
                    <span class="font-normal normal-case font-mono text-[11px]">Database spesifikasi EAV</span>
                </p>

                <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-x-6 gap-y-4">
                    <div class="border-l-2 border-[#1ab394] pl-3">
                        <span class="lbl block">No. Accounting</span>
                        <span class="text-xs font-bold text-gray-800 block break-all font-mono mt-0.5">{{ $asset->no_aset }}</span>
                    </div>
                    <div class="border-l-2 border-[#1ab394] pl-3">
                        <span class="lbl block">Nomor IT</span>
                        <span class="text-xs font-bold text-gray-800 block break-all font-mono mt-0.5">{{ $nomorIt ?: '—' }}</span>
                    </div>
                    <div class="border-l-2 border-[#1ab394] pl-3">
                        <span class="lbl block">No. SAP</span>
                        <span class="text-xs font-bold text-gray-800 block break-all font-mono mt-0.5">{{ $asset->no_sap ?: '—' }}</span>
                    </div>
                    <div class="border-l-2 border-[#1ab394] pl-3">
                        <span class="lbl block">No. Garansi</span>
                        <span class="text-xs font-bold text-gray-800 block break-all font-mono mt-0.5">{{ $asset->nomor_garansi ?: '—' }}</span>
                    </div>
                    <div class="border-l-2 border-[#1ab394] pl-3">
                        <span class="lbl block">PT Pemilik</span>
                        <span class="text-xs font-bold text-gray-800 block break-all mt-0.5">{{ $asset->ptPemilik?->nama_pt ?: 'PT Wismilak' }}</span>
                    </div>
                    @forelse($attributes as $attr)
                        @continue($isLegacy($attr))
                        <div class="border-l-2 border-[#1ab394]/40 pl-3">
                            <span class="lbl block">{{ $attr->attribute_label }}</span>
                            <span class="text-xs font-bold text-gray-800 block break-all font-mono mt-0.5">{{ $attr->attribute_value }}</span>
                        </div>
                    @empty
                        <div class="col-span-full empty">Tidak ada rekaman atribut spesifikasi untuk unit ini.</div>
                    @endforelse
                </div>

                @if($fotos->count() > 0)
                    <div class="border-t border-gray-100 pt-4 mt-5">
                        <span class="lbl block mb-2"><i class="fa fa-camera text-[#1ab394] mr-1"></i> Dokumentasi fisik unit</span>
                        <div class="flex gap-2 overflow-x-auto custom-scroll pb-1">
                            @foreach($fotos as $f)
                                <div class="thumb shrink-0 !mx-0" onclick="showPhotoZoom('{{ asset('storage/' . $f->url_foto) }}', 'Foto Fisik Unit ({{ $f->kondisi_label ?? 'Aman' }})')">
                                    <img src="{{ asset('storage/' . $f->url_foto) }}" alt="Dokumentasi">
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif
            </div>

            {{-- RIWAYAT TABEL TRANSAKSI --}}
            <div class="bg-white border border-[#e7eaec] rounded overflow-hidden">
                @php
                    $tabMenus = [
                        ['key'=>'preventif',  'icon'=>'fa-history', 'label'=>'Preventive Maintenance', 'count'=>$riwayatPreventif->count()],
                        ['key'=>'peminjaman', 'icon'=>'fa-laptop',  'label'=>'Peminjaman Unit',        'count'=>$riwayatPeminjaman->count()],
                        ['key'=>'distribusi', 'icon'=>'fa-truck',   'label'=>'Distribusi ke Divisi',    'count'=>$riwayatDistribusi->count()],
                        ['key'=>'servis',     'icon'=>'fa-wrench',  'label'=>'Layanan Servis',         'count'=>$riwayatServis->count()],
                        ['key'=>'penarikan',  'icon'=>'fa-undo',    'label'=>'Pindah Aset (Storage TS)', 'count'=>$riwayatPenarikan->count()],
                        ['key'=>'audit',      'icon'=>'fa-list-ol', 'label'=>'Audit Trail Log',        'count'=>$auditLogs->count()],
                    ];
                @endphp
                <div class="bg-gray-50/70 border-b border-[#e7eaec] p-2.5 flex gap-1.5 overflow-x-auto custom-scroll">
                    @foreach($tabMenus as $idx => $t)
                        <button type="button" id="tab-btn-{{ $t['key'] }}" onclick="switchTabRiwayat('{{ $t['key'] }}')"
                                class="tab-btn px-3 py-1.5 rounded text-xs font-bold border transition cursor-pointer flex items-center gap-1.5 shrink-0 {{ $idx === 0 ? 'active' : 'bg-white border-gray-300 text-gray-600 hover:bg-gray-100' }}">
                            <i class="fa {{ $t['icon'] }}"></i>
                            <span>{{ $t['label'] }}</span>
                            <span class="px-1.5 rounded-full text-[10px] {{ $idx === 0 ? 'bg-white/20 text-white' : 'bg-gray-200 text-gray-700' }}">{{ $t['count'] }}</span>
                        </button>
                    @endforeach
                </div>

                {{-- PANE TABEL PREVENTIF --}}
                <div id="pane-preventif" class="overflow-x-auto">
                    <table class="dt">
                        <thead><tr>
                            <th class="c w-28">Tanggal</th>
                            <th>Pemegang &amp; Penempatan</th>
                            <th class="c">Pelaksana</th>
                            <th>Catatan Kondisi</th>
                            <th class="c w-28">Status</th>
                            <th class="c w-24">Aksi</th>
                        </tr></thead>
                        <tbody>
                        @forelse($riwayatPreventif as $pr)
                            @php
                                $stPr = strtolower($pr->status ?? 'selesai');
                            @endphp
                            <tr class="{{ $stPr === 'dibatalkan' ? 'bg-red-50/30' : ($stPr === 'menunggu_batal' ? 'bg-amber-50/30' : '') }}">
                                <td class="c font-mono font-bold text-gray-900">{{ date('d/m/Y', strtotime($pr->tanggal_pelaksanaan)) }}</td>
                                <td>
                                    <div class="font-bold text-gray-900">{{ $pr->pemakai_nama }}</div>
                                    <div class="text-[11px]"><span class="text-gray-400">Divisi:</span> <b class="text-gray-700">{{ $pr->departemen }}</b></div>
                                    <div class="text-[10px] text-gray-400 font-mono"><i class="fa fa-map-marker mr-1"></i>{{ $pr->lokasi_ruang }}</div>
                                </td>
                                <td class="c font-semibold text-gray-800">{{ $pr->teknisi_nama }}</td>
                                <td class="text-[11px] italic text-gray-600">
                                    {{ $pr->catatan_kondisi ?: 'Kondisi perangkat normal, tidak ada keluhan.' }}
                                    @if($stPr === 'dibatalkan' && !empty($pr->alasan_batal))
                                        <div class="text-[10px] text-red-600 font-sans not-italic mt-1 font-semibold">
                                            Alasan Batal: "{{ $pr->alasan_batal }}" (Disetujui: {{ $pr->approved_batal_nama ?? 'Supervisor' }})
                                        </div>
                                    @endif
                                </td>
                                <td class="c">
                                    @if($stPr === 'dibatalkan')
                                        <span class="tag bg-red-100 text-red-700 border-red-300">Dibatalkan</span>
                                    @elseif($stPr === 'menunggu_batal')
                                        <span class="tag bg-amber-100 text-amber-800 border-amber-300">Menunggu Batal</span>
                                    @else
                                        <span class="tag bg-emerald-100 text-emerald-800 border-emerald-200">Selesai</span>
                                    @endif
                                </td>
                                <td class="c">
                                    <button type="button" onclick='bukaModalDetailPreventif(@json($pr))'
                                            class="px-2.5 py-1 text-xs text-[#1ab394] hover:text-white bg-white hover:bg-[#1ab394] border border-[#1ab394] rounded font-bold transition cursor-pointer">
                                        <i class="fa fa-eye"></i> Rincian
                                    </button>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="empty">Belum ada rekaman preventive maintenance untuk unit ini.</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>

                <div id="pane-peminjaman" class="overflow-x-auto hidden">
                    <table class="dt">
                        <thead><tr>
                            <th>Peminjam, Divisi &amp; Dept</th><th>Lokasi Gedung</th><th class="c w-36">Jadwal Pinjam</th><th class="c w-28">Status</th><th>Keperluan / Keterangan</th><th class="c w-20">Foto</th>
                        </tr></thead>
                        <tbody>
                        @forelse($riwayatPeminjaman as $p)
                            @php $fotoPmj = $p->url_foto_pengembalian ?: $p->url_foto_serah; @endphp
                            <tr>
                                <td>
                                    <div class="font-bold text-gray-900">{{ $p->nama_penerima }}</div>
                                    <div class="text-[11px]">
                                        <span class="text-gray-400">Divisi:</span> <b class="text-gray-700">{{ $p->departemen }}</b>
                                        @if(!empty($p->sub_departemen)) &bull; <span class="text-gray-400">Dept:</span> <b class="text-gray-700">{{ $p->sub_departemen }}</b> @endif
                                    </div>
                                </td>
                                <td class="font-mono text-[11px]">{{ $p->lokasi_ruang }}</td>
                                <td class="c font-mono text-[10px]">
                                    <div>{{ $p->tanggal_mulai ? date('d/m/Y', strtotime($p->tanggal_mulai)) : '—' }}</div>
                                    <div class="text-gray-400">s/d {{ $p->tanggal_selesai ? date('d/m/Y', strtotime($p->tanggal_selesai)) : '—' }}</div>
                                </td>
                                <td class="c">
                                    @if($p->status_assignment === 'dipinjamkan')
                                        <span class="tag bg-blue-100 text-blue-800 border-blue-200">Dipinjam</span>
                                    @elseif($p->status_assignment === 'dikembalikan')
                                        <span class="tag bg-emerald-100 text-emerald-800 border-emerald-200">Selesai</span>
                                    @else
                                        <span class="tag bg-gray-100 text-gray-700 border-gray-200">{{ $p->status_assignment }}</span>
                                    @endif
                                </td>
                                <td class="text-[11px] italic">{{ $p->keterangan_pengembalian ?: ($p->keterangan ?: ($p->deskripsi_tugas ?: 'Peminjaman operasional.')) }}</td>
                                <td class="c">
                                    @if($fotoPmj)
                                        <div class="thumb" onclick="showPhotoZoom('{{ asset('storage/' . $fotoPmj) }}', 'Bukti Peminjaman')"><img src="{{ asset('storage/' . $fotoPmj) }}" alt="Foto"></div>
                                    @else <span class="text-gray-300">—</span> @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="empty">Belum ada riwayat peminjaman untuk unit ini.</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>

                <div id="pane-distribusi" class="overflow-x-auto hidden">
                    <table class="dt">
                        <thead><tr>
                            <th>Penerima, Divisi &amp; Dept</th><th>Lokasi &amp; Ruangan</th><th>eDoc Referensi</th><th class="c w-32">Waktu Serah</th><th class="c w-24">Status</th><th class="c w-20">Foto</th>
                        </tr></thead>
                        <tbody>
                        @forelse($riwayatDistribusi as $d)
                            <tr>
                                <td>
                                    <div class="font-bold text-gray-900">{{ $d->nama_penerima }}</div>
                                    <div class="text-[11px]">
                                        <span class="text-gray-400">Divisi:</span> <b class="text-gray-700">{{ $d->nama_dept_terbaru }}</b>
                                        @if(!empty($d->sub_departemen)) &bull; <span class="text-gray-400">Dept:</span> <b class="text-gray-700">{{ $d->sub_departemen }}</b> @endif
                                    </div>
                                </td>
                                <td>
                                    <div class="font-mono text-[11px] text-gray-800">{{ $d->nama_lokasi_terbaru }}</div>
                                    @if($d->nama_ruangan_terbaru)<div class="text-[10px] text-emerald-700 font-mono">Ruang: {{ $d->nama_ruangan_terbaru }}</div>@endif
                                </td>
                                <td class="font-mono text-[11px] font-bold text-blue-700">{{ $d->no_edoc_referensi ?: '—' }}</td>
                                <td class="c font-mono text-[11px]">{{ date('d/m/Y H:i', strtotime($d->created_at)) }}</td>
                                <td class="c"><span class="tag bg-emerald-100 text-emerald-800 border-emerald-200">{{ $d->status_tugas === 'selesai_acc' ? 'SELESAI ACC' : strtoupper($d->status_tugas) }}</span></td>
                                <td class="c">
                                    @if($d->url_foto_bukti)
                                        <div class="thumb" onclick="showPhotoZoom('{{ asset('storage/' . $d->url_foto_bukti) }}', 'Bukti Distribusi')"><img src="{{ asset('storage/' . $d->url_foto_bukti) }}" alt="Foto"></div>
                                    @else <span class="text-gray-300">—</span> @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="empty">Belum ada riwayat distribusi untuk unit ini.</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>

                <div id="pane-servis" class="overflow-x-auto hidden">
                    <table class="dt">
                        <thead><tr>
                            <th>Pelapor &amp; Unit Kerja</th><th>Keluhan Kerusakan</th><th>Tindakan Perbaikan</th><th class="c w-28">Tiket Woli</th><th class="c">Teknisi / Jalur</th><th class="c w-28">Status Akhir</th>
                        </tr></thead>
                        <tbody>
                        @forelse($riwayatServis as $s)
                            <tr>
                                <td>
                                    <div class="font-bold text-gray-900">{{ $s->nama_pelapor }}</div>
                                    <div class="text-[11px]"><span class="text-gray-400">Divisi:</span> <b class="text-gray-700">{{ $s->departemen_pelapor }}</b></div>
                                    <div class="text-[10px] text-gray-400 font-mono"><i class="fa fa-map-marker mr-1"></i>{{ $s->lokasi_ruang }}</div>
                                </td>
                                <td class="text-gray-800">{{ $s->keluhan }}</td>
                                <td class="text-[11px] text-emerald-900">{{ $s->tindakan_perbaikan ?: 'Dalam penanganan teknisi.' }}</td>
                                <td class="c font-mono font-bold text-amber-800">{{ $s->no_woli ?: '—' }}</td>
                                <td class="c">
                                    <div class="font-semibold text-gray-800">{{ $s->nama_teknisi ?: ($s->nama_vendor ?: '—') }}</div>
                                    <div class="text-[10px] text-gray-400 uppercase font-mono">{{ $s->jalur_servis }}</div>
                                </td>
                                <td class="c">
                                    <span class="tag {{ $s->status_akhir_barang === 'berhasil_diperbaiki' ? 'bg-emerald-100 text-emerald-800 border-emerald-200' : ($s->status_akhir_barang === 'rusak_total' ? 'bg-red-100 text-red-800 border-red-200' : 'bg-amber-100 text-amber-800 border-amber-200') }}">
                                        {{ str_replace('_', ' ', $s->status_akhir_barang ?: $s->status_servis) }}
                                    </span>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="empty">Belum ada rekaman layanan servis untuk unit ini.</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>

                <div id="pane-penarikan" class="overflow-x-auto hidden">
                    <table class="dt">
                        <thead><tr>
                            <th class="w-32">No. Penarikan</th><th>Site / Proses</th><th>Alasan Penarikan</th><th class="c w-32">Waktu Tarik</th><th class="c w-28">Kondisi Fisik</th>
                        </tr></thead>
                        <tbody>
                        @forelse($riwayatPenarikan as $ret)
                            @php
                                $siteLabel = strtolower($ret->site ?? '') === 'factory' ? 'Factory (Pengembalian)' : 'Graha (Pemindahan)';
                                $tagClass = ($ret->kondisi_label ?? 'Aman') === 'Aman' ? 'bg-emerald-100 text-emerald-800 border-emerald-200' : 'bg-amber-100 text-amber-800 border-amber-200';
                            @endphp
                            <tr>
                                <td class="font-mono font-bold text-gray-900">{{ $ret->no_pindah }}</td>
                                <td><span class="tag bg-gray-100 text-gray-700 border-gray-200">{{ $siteLabel }}</span></td>
                                <td>
                                    <div class="italic text-gray-700">{{ $ret->alasan_pemindahan ?: '—' }}</div>
                                    @if(!empty($ret->catatan_kondisi))
                                        <div class="text-[10px] text-gray-400 mt-0.5">Catatan: {{ $ret->catatan_kondisi }}</div>
                                    @endif
                                </td>
                                <td class="c font-mono text-[11px]">{{ date('d/m/Y H:i', strtotime($ret->created_at)) }}</td>
                                <td class="c"><span class="tag {{ $tagClass }}">{{ $ret->kondisi_label ?? 'Aman' }}</span></td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="empty">Belum ada riwayat penarikan ke Storage TS.</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>

                <div id="pane-audit" class="hidden">
                    <div class="max-h-[420px] overflow-y-auto custom-scroll">
                        @forelse($auditLogs as $log)
                            <div class="px-5 py-3 border-b border-gray-100 flex justify-between items-start gap-4 hover:bg-[#f8fdfb] transition">
                                <div class="min-w-0">
                                    <div class="flex items-center gap-2 flex-wrap">
                                        <span class="tag bg-emerald-100 text-emerald-800 border-emerald-200">{{ str_replace('_', ' ', $log->action_type) }}</span>
                                        <b class="text-xs text-gray-800">{{ $log->nama_aktor ?: 'Sistem' }}</b>
                                    </div>
                                    <p class="text-xs text-gray-600 font-mono m-0 mt-1 leading-relaxed">{{ $log->catatan ?: 'Aktivitas tercatat otomatis.' }}</p>
                                </div>
                                <div class="text-right shrink-0 font-mono text-[10px] text-gray-400">
                                    {{ date('d M Y H:i', strtotime($log->created_at)) }}
                                    <div class="text-emerald-700 font-bold mt-0.5">{{ $log->progress_percent }}% Progress</div>
                                </div>
                            </div>
                        @empty
                            <div class="empty">Belum ada catatan audit trail log untuk unit ini.</div>
                        @endforelse
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

{{-- ── DIALOG DISPOSISI TAHAP 1 ── --}}
<div id="modal-disposisi-tahap-1" class="fixed inset-0 bg-black/60 z-[140] flex items-center justify-center hidden backdrop-blur-xs p-4">
    <div class="bg-white rounded-xl shadow-2xl w-full max-w-md overflow-hidden border border-gray-200" onclick="event.stopPropagation()">
        <div class="bg-amber-600 px-4 py-3 text-white flex items-center justify-between font-bold text-xs uppercase">
            <span class="flex items-center gap-2"><i class="fa fa-exclamation-triangle"></i> Peringatan Tindakan Disposisi (1/2)</span>
            <button type="button" onclick="tutupDialogDisposisi()" class="text-white text-base leading-none bg-transparent border-0 cursor-pointer">&times;</button>
        </div>
        <div class="p-5 text-xs text-gray-700 space-y-3">
            <p class="m-0 leading-relaxed">Anda akan menandai unit <strong id="t1-no-aset" class="font-mono text-gray-900 bg-gray-100 px-1 py-0.5 rounded"></strong> sebagai <strong id="t1-pilihan" class="uppercase text-amber-700"></strong>.</p>
            <div class="bg-red-50 border-l-4 border-red-500 p-3 rounded text-red-800 text-[11px] leading-relaxed">
                <strong>PERHATIAN:</strong> Status ini akan mengeluarkan aset dari kesiapan operasional normal.
            </div>
            <div class="bg-gray-50 border border-gray-200 p-3 rounded text-gray-600 space-y-1 text-[11px]">
                <span class="font-bold text-gray-700 block mb-1">Akibat Tindakan Ini:</span>
                <div>&bull; Unit otomatis dikeluarkan dari daftar siap distribusi.</div>
                <div>&bull; Catatan pemegang/distribusi aktif pada unit akan ditutup.</div>
                <div>&bull; QR Label dan penugasan unit tidak dapat diproses lagi kecuali di-rollback.</div>
            </div>
        </div>
        <div class="flex justify-end gap-2 px-5 pb-4 bg-gray-50 border-t border-gray-100 pt-3">
            <button type="button" onclick="tutupDialogDisposisi()" class="px-3.5 py-1.5 text-xs text-gray-600 bg-white border border-gray-300 rounded font-semibold hover:bg-gray-100 cursor-pointer">Batalkan</button>
            <button type="button" onclick="lanjutKeDialog2()" class="px-4 py-1.5 text-xs text-white bg-amber-600 hover:bg-amber-700 rounded font-bold border-0 cursor-pointer flex items-center gap-1">Lanjutkan Konfirmasi <i class="fa fa-arrow-right"></i></button>
        </div>
    </div>
</div>

{{-- ── DIALOG DISPOSISI TAHAP 2 ── --}}
<div id="modal-disposisi-tahap-2" class="fixed inset-0 bg-black/60 z-[150] flex items-center justify-center hidden backdrop-blur-xs p-4">
    <div class="bg-white rounded-xl shadow-2xl w-full max-w-md overflow-hidden border border-gray-200" onclick="event.stopPropagation()">
        <div class="bg-red-600 px-4 py-3 text-white flex items-center justify-between font-bold text-xs uppercase">
            <span class="flex items-center gap-2"><i class="fa fa-lock"></i> Konfirmasi Akhir (2/2)</span>
            <button type="button" onclick="tutupDialogDisposisi()" class="text-white text-base leading-none bg-transparent border-0 cursor-pointer">&times;</button>
        </div>
        <form id="form-disposisi-langsung" method="POST" action="" class="m-0">
            @csrf
            <div class="p-5 text-xs text-gray-700 space-y-3">
                <p class="m-0 leading-relaxed text-gray-600">Untuk memastikan tidak ada salah klik, ketik nomor aset <strong id="t2-no-aset" class="font-mono text-red-600 select-all"></strong> atau kata <strong id="t2-keyword" class="font-mono text-gray-800 select-all"></strong> di bawah ini untuk mengaktifkan tombol proses:</p>
                <input type="text" id="input-konfirmasi-disposisi" autocomplete="off" placeholder="Ketik persis di sini..."
                       oninput="validasiKetikKonfirmasi()"
                       class="w-full bg-white border-2 border-gray-300 rounded px-3 py-2 text-xs font-mono font-bold text-gray-800 focus:outline-none focus:border-red-600 transition">
            </div>
            <div class="flex justify-end gap-2 px-5 pb-4 bg-gray-50 border-t border-gray-100 pt-3">
                <button type="button" onclick="tutupDialogDisposisi()" class="px-3.5 py-1.5 text-xs text-gray-600 bg-white border border-gray-300 rounded font-semibold hover:bg-gray-100 cursor-pointer">Batal</button>
                <button type="submit" id="btn-eksekusi-disposisi" disabled class="px-4 py-1.5 text-xs text-white bg-red-600 rounded font-bold border-0 cursor-not-allowed opacity-50 transition flex items-center gap-1.5">
                    <i class="fa fa-check-circle"></i> Proses Sekarang
                </button>
            </div>
        </form>
    </div>
</div>

{{-- ── 1. MODAL FORM PENGAJUAN / EKSEKUSI ROLLBACK (MURNI KE STATUS SEBELUMNYA) ── --}}
<div id="modal-rollback-disposisi" class="fixed inset-0 bg-black/60 z-[150] flex items-center justify-center hidden backdrop-blur-xs p-4 animate-fadeIn">
    <div class="bg-white rounded-xl shadow-2xl w-full max-w-md overflow-hidden border border-emerald-200 flex flex-col" onclick="event.stopPropagation()">
        <div class="bg-gradient-to-r from-[#1ab394] to-[#138e75] px-5 py-3.5 text-white font-bold text-xs uppercase flex justify-between items-center shrink-0">
            <span id="modal-rollback-header-title" class="flex items-center gap-2"><i class="fa fa-undo"></i> Rollback Status Disposisi</span>
            <button type="button" onclick="tutupModalRollback()" class="text-white text-lg font-light bg-transparent border-0 cursor-pointer">&times;</button>
        </div>

        <form id="form-rollback-target" method="POST" action="" class="p-5 space-y-4 m-0 text-xs bg-white">
            @csrf
            
            <div class="bg-emerald-50 border border-emerald-200 p-3 rounded text-emerald-900 leading-relaxed space-y-1.5">
                <div class="font-bold text-xs flex items-center gap-1.5 text-emerald-800" id="modal-rollback-keterangan-title">
                    <i class="fa fa-info-circle"></i> Pemulihan ke Status Sebelumnya
                </div>
                <p class="m-0 text-[11px] text-gray-600">
                    Unit <b id="rb-no-aset" class="font-mono text-gray-800"></b> saat ini berstatus <span id="rb-status-asal" class="font-bold text-rose-700 font-mono"></span>.
                </p>
                
                <div class="p-2.5 bg-white rounded border border-emerald-300 font-mono text-[11px] flex items-center justify-between">
                    <span class="text-gray-500 font-sans font-semibold">Status Pemulihan Asal:</span>
                    <span id="rb-target-status-label" class="font-bold text-emerald-700 uppercase bg-emerald-50 px-2 py-0.5 rounded border border-emerald-200"></span>
                </div>
                <p class="m-0 text-[10px] text-gray-400 italic">
                    *Sistem mengunci pemulihan hanya ke status persis sebelum aset ditandai Terjual/Liquidated.
                </p>
            </div>

            <div>
                <label class="block font-bold text-gray-700 uppercase text-[10px] mb-1">Alasan Pembatalan / Rollback <span class="text-red-500">*</span></label>
                <textarea name="alasan_rollback" rows="3" required placeholder="Jelaskan alasan pembatalan status (misal: salah input, pembatalan lelang, unit masih digunakan)..."
                          class="w-full border border-gray-300 rounded p-2 text-xs text-gray-800 focus:border-[#1ab394] focus:outline-none"></textarea>
            </div>

            <div class="flex justify-end gap-2 pt-2 border-t border-gray-100">
                <button type="button" onclick="tutupModalRollback()" class="px-3.5 py-1.5 text-xs text-gray-600 bg-white border border-gray-300 rounded font-semibold hover:bg-gray-100 cursor-pointer">
                    Batal
                </button>
                <button type="submit" id="btn-submit-rollback-text" class="px-4 py-1.5 text-xs text-white bg-[#1ab394] hover:bg-[#18a689] rounded font-bold border-0 cursor-pointer shadow-xs transition flex items-center gap-1.5">
                    <i class="fa fa-check"></i> Proses Rollback
                </button>
            </div>
        </form>
    </div>
</div>

{{-- ── 2. MODAL APPROVAL ROLLBACK (ADMIN / SUPERVISOR) ── --}}
<div id="modal-approve-rollback" class="fixed inset-0 bg-black/60 z-[160] flex items-center justify-center hidden backdrop-blur-xs p-4 animate-fadeIn">
    <div class="bg-white rounded-xl shadow-2xl w-full max-w-sm overflow-hidden border border-gray-200 flex flex-col" onclick="event.stopPropagation()">
        <div id="approve-modal-header" class="px-5 py-3 text-white font-bold text-xs uppercase flex justify-between items-center bg-emerald-600">
            <span id="approve-modal-title" class="flex items-center gap-2"><i class="fa fa-gavel"></i> Konfirmasi Persetujuan Rollback</span>
            <button type="button" onclick="tutupModalApproveRollback()" class="text-white text-lg font-light bg-transparent border-0 cursor-pointer">&times;</button>
        </div>

        <form id="form-approve-rollback-target" method="POST" action="" class="p-5 space-y-3.5 m-0 text-xs bg-white">
            @csrf
            <input type="hidden" name="keputusan" id="input-approve-keputusan" value="setuju">

            <p id="approve-modal-desc" class="m-0 text-gray-700 leading-relaxed font-medium"></p>

            <div>
                <label class="block font-bold text-gray-700 uppercase text-[10px] mb-1">Catatan Admin / Supervisor</label>
                <textarea name="catatan" rows="2" placeholder="Catatan persetujuan / penolakan..."
                          class="w-full border border-gray-300 rounded p-2 text-xs text-gray-800 focus:outline-none"></textarea>
            </div>

            <div class="flex justify-end gap-2 pt-2 border-t border-gray-100">
                <button type="button" onclick="tutupModalApproveRollback()" class="px-3.5 py-1.5 text-xs text-gray-600 bg-white border border-gray-300 rounded font-semibold hover:bg-gray-100 cursor-pointer">
                    Batal
                </button>
                <button type="submit" id="btn-approve-submit" class="px-4 py-1.5 text-xs text-white rounded font-bold border-0 cursor-pointer shadow-xs transition">
                    Eksekusi
                </button>
            </div>
        </form>
    </div>
</div>

{{-- ── MODAL CHECKLIST PREVENTIF ── --}}
<div id="modal-rincian-preventif" class="fixed inset-0 bg-black/60 z-[120] flex items-center justify-center hidden backdrop-blur-sm p-4" onclick="tutupModalPreventif()">
    <div class="bg-white rounded-xl shadow-2xl w-full max-w-xl overflow-hidden border border-gray-200 flex flex-col max-h-[90vh]" onclick="event.stopPropagation()">
        <div class="bg-gradient-to-r from-gray-800 to-gray-900 px-5 py-3.5 text-white font-bold text-xs uppercase flex justify-between items-center shrink-0">
            <span class="flex items-center gap-2"><i class="fa fa-clipboard text-[#1ab394]"></i> Hasil Checklist SOP Preventive</span>
            <button type="button" onclick="tutupModalPreventif()" class="text-white text-lg font-light bg-transparent border-0 cursor-pointer">&times;</button>
        </div>
        <div class="p-5 overflow-y-auto space-y-4 custom-scroll flex-1 text-xs">
            <div class="bg-emerald-50/50 p-3 rounded-lg border border-emerald-200 font-mono text-[11px] grid grid-cols-2 gap-2">
                <div>Tanggal: <b id="prev-modal-tgl" class="text-gray-900">—</b></div>
                <div>Pelaksana: <b id="prev-modal-teknisi" class="text-emerald-800">—</b></div>
                <div>Pemegang: <b id="prev-modal-user" class="text-gray-800">—</b></div>
                <div>Penempatan: <b id="prev-modal-lokasi" class="text-gray-800">—</b></div>
                <div class="col-span-2">Status: <b id="prev-modal-status" class="uppercase">—</b></div>
            </div>

            <div id="prev-modal-batal-info" class="hidden bg-red-50 border border-red-200 rounded p-2.5 text-red-900 text-[11px] space-y-0.5">
                <span class="font-bold text-red-700 block text-[10px] uppercase">Informasi Pembatalan:</span>
                <div id="prev-modal-alasan-batal" class="italic"></div>
                <div id="prev-modal-approver-batal" class="text-[10px] text-red-600 mt-1"></div>
            </div>

            <div class="border border-gray-200 rounded-lg overflow-hidden">
                <table class="w-full text-left text-xs border-collapse">
                    <thead><tr class="bg-gray-100 text-gray-700 text-[10px] uppercase font-extrabold border-b border-gray-200">
                        <th class="py-2 px-3">Item Checklist SOP</th><th class="py-2 px-3 w-20 text-center">Status</th>
                    </tr></thead>
                    <tbody id="prev-modal-checklist-body" class="divide-y divide-gray-100"></tbody>
                </table>
            </div>
            <div>
                <span class="lbl block mb-1">Catatan Kondisi Teknisi:</span>
                <div id="prev-modal-catatan" class="p-2.5 bg-gray-50 border border-gray-200 rounded text-gray-700 italic text-[11px]"></div>
            </div>
        </div>
        <div class="bg-gray-50 border-t border-gray-100 px-5 py-2.5 flex justify-between items-center shrink-0">
            <div>
                <a id="prev-modal-download-btn" href="#" class="btn-aksi btn-aksi-pdf" style="width:auto; padding:6px 14px;">
                    <i class="fa fa-download"></i> Download PDF
                </a>
            </div>
            <button type="button" onclick="tutupModalPreventif()" class="px-4 py-1.5 text-xs text-gray-600 bg-white border border-gray-300 rounded font-bold hover:bg-gray-100 cursor-pointer">Tutup</button>
        </div>
    </div>
</div>

{{-- ── MODAL ZOOM ── --}}
<div id="modal-zoom-foto" class="fixed inset-0 bg-black/80 z-[140] flex items-center justify-center hidden backdrop-blur-xs p-4" onclick="hidePhotoZoom()">
    <div class="bg-white rounded-2xl shadow-2xl max-w-sm w-full p-5 text-center" onclick="event.stopPropagation()">
        <h3 id="zoom-title-teks" class="text-xs font-black text-gray-700 uppercase tracking-widest m-0 mb-4">PRATINJAU DOKUMENTASI</h3>
        <div class="bg-[#f8fafc] border border-gray-100 rounded-xl p-2 mb-4">
            <img id="zoom-target-img" src="" class="max-h-72 max-w-full object-contain mx-auto rounded-lg" alt="Zoom Foto">
        </div>
        <button type="button" onclick="hidePhotoZoom()" class="w-full py-2 bg-gray-100 hover:bg-gray-200 text-gray-800 rounded-lg text-xs font-bold border-0 cursor-pointer">Tutup Tampilan</button>
    </div>
</div>

<script>
function switchTabRiwayat(key) {
    ['preventif','peminjaman','distribusi','servis','penarikan','audit'].forEach(function(p) {
        const paneEl = document.getElementById('pane-' + p);
        const btnEl  = document.getElementById('tab-btn-' + p);
        const cnt    = btnEl.querySelector('span:last-child');
        if (p === key) {
            paneEl.classList.remove('hidden');
            btnEl.classList.add('active');
            btnEl.classList.remove('bg-white', 'text-gray-600');
            cnt.className = 'px-1.5 rounded-full text-[10px] bg-white/20 text-white';
        } else {
            paneEl.classList.add('hidden');
            btnEl.classList.remove('active');
            btnEl.classList.add('bg-white', 'text-gray-600');
            cnt.className = 'px-1.5 rounded-full text-[10px] bg-gray-200 text-gray-700';
        }
    });
}

function bukaModalDetailPreventif(data) {
    document.getElementById('prev-modal-tgl').textContent     = data.tanggal_pelaksanaan || '—';
    document.getElementById('prev-modal-teknisi').textContent = data.teknisi_nama || '—';
    document.getElementById('prev-modal-user').textContent    = data.pemakai_nama || '—';
    document.getElementById('prev-modal-lokasi').textContent  = `Divisi: ${data.departemen || '—'} - ${data.lokasi_ruang || '—'}`;
    document.getElementById('prev-modal-catatan').textContent = data.catatan_kondisi || 'Tidak ada catatan kondisi khusus.';

    const st = (data.status || 'selesai').toLowerCase();
    const stEl = document.getElementById('prev-modal-status');
    const batalInfoBox = document.getElementById('prev-modal-batal-info');
    const downloadBtn = document.getElementById('prev-modal-download-btn');

    if (st === 'dibatalkan') {
        stEl.className = 'text-red-600 font-bold uppercase';
        stEl.textContent = 'DIBATALKAN';
        batalInfoBox.classList.remove('hidden');
        document.getElementById('prev-modal-alasan-batal').textContent = `Alasan: "${data.alasan_batal || '—'}"`;
        document.getElementById('prev-modal-approver-batal').textContent = `Disetujui oleh: ${data.approved_batal_nama || 'Supervisor/Admin'}`;
        downloadBtn.classList.add('hidden');
    } else if (st === 'menunggu_batal') {
        stEl.className = 'text-amber-600 font-bold uppercase';
        stEl.textContent = 'MENUNGGU KONFIRMASI BATAL';
        batalInfoBox.classList.remove('hidden');
        document.getElementById('prev-modal-alasan-batal').textContent = `Pengajuan: "${data.alasan_batal || '—'}" oleh ${data.requested_batal_nama || 'Staff'}`;
        document.getElementById('prev-modal-approver-batal').textContent = 'Status: Menunggu persetujuan Supervisor/Admin';
        downloadBtn.classList.remove('hidden');
        downloadBtn.href = `/preventif/download/${data.id}`;
    } else {
        stEl.className = 'text-emerald-700 font-bold uppercase';
        stEl.textContent = 'SELESAI';
        batalInfoBox.classList.add('hidden');
        downloadBtn.classList.remove('hidden');
        downloadBtn.href = `/preventif/download/${data.id}`;
    }

    let html = '';
    if (data.items && Object.keys(data.items).length > 0) {
        for (const [taskName, subItems] of Object.entries(data.items)) {
            html += `<tr class="bg-gray-50 font-bold text-gray-800"><td colspan="2" class="py-1.5 px-3 uppercase text-[10px] text-[#1ab394]"><i class="fa fa-folder-open-o mr-1"></i> ${taskName}</td></tr>`;
            subItems.forEach(it => {
                let badge = '<span class="bg-gray-100 text-gray-600 font-bold px-2 py-0.5 rounded text-[9px]">N/A</span>';
                if (it.status_cek === 'ok') badge = '<span class="bg-emerald-100 text-emerald-800 font-bold px-2 py-0.5 rounded text-[9px]">OK</span>';
                if (it.status_cek === 'repair') badge = '<span class="bg-amber-100 text-amber-800 font-bold px-2 py-0.5 rounded text-[9px]">REPAIR</span>';
                html += `<tr class="hover:bg-gray-50/50"><td class="py-2 px-3 text-gray-700 font-medium pl-6">&bull; ${it.deskripsi}</td><td class="py-2 px-3 text-center">${badge}</td></tr>`;
            });
        }
    } else {
        html = '<tr><td colspan="2" class="p-4 text-center text-gray-400 italic">Rincian checklist tidak ditemukan.</td></tr>';
    }
    document.getElementById('prev-modal-checklist-body').innerHTML = html;
    document.getElementById('modal-rincian-preventif').classList.remove('hidden');
    document.body.style.overflow = 'hidden';
}

function tutupModalPreventif() {
    document.getElementById('modal-rincian-preventif').classList.add('hidden');
    document.body.style.overflow = '';
}

function showPhotoZoom(src, title) {
    if (!src) return;
    document.getElementById('zoom-target-img').src = src;
    document.getElementById('zoom-title-teks').textContent = title || 'PRATINJAU DOKUMENTASI';
    document.getElementById('modal-zoom-foto').classList.remove('hidden');
    document.body.style.overflow = 'hidden';
}

function hidePhotoZoom() {
    document.getElementById('modal-zoom-foto').classList.add('hidden');
    document.body.style.overflow = '';
}

let currentDisposisiState = { asetId: null, noAset: '', pilihan: '', keyword: '' };

function bukaDialogPeringatan1(asetId, noAset, pilihan) {
    currentDisposisiState.asetId  = asetId;
    currentDisposisiState.noAset  = noAset;
    currentDisposisiState.pilihan = pilihan;
    currentDisposisiState.keyword = (pilihan === 'liquidated') ? 'LIQUIDATED' : 'TERJUAL';
    document.getElementById('t1-no-aset').textContent = '#' + noAset;
    document.getElementById('t1-pilihan').textContent = (pilihan === 'liquidated') ? 'Liquidated' : 'Terjual';
    document.getElementById('modal-disposisi-tahap-1').classList.remove('hidden');
    document.body.style.overflow = 'hidden';
}

function lanjutKeDialog2() {
    document.getElementById('modal-disposisi-tahap-1').classList.add('hidden');
    document.getElementById('t2-no-aset').textContent = currentDisposisiState.noAset;
    document.getElementById('t2-keyword').textContent = currentDisposisiState.keyword;
    const inputConfirm = document.getElementById('input-konfirmasi-disposisi');
    inputConfirm.value = '';
    const btnEksekusi = document.getElementById('btn-eksekusi-disposisi');
    btnEksekusi.disabled = true;
    btnEksekusi.classList.add('opacity-50', 'cursor-not-allowed');

    const actionRoute = currentDisposisiState.pilihan === 'liquidated'
        ? '{{ url("inventory-assets") }}/' + currentDisposisiState.asetId + '/tandai-liquidated'
        : '{{ url("inventory-assets") }}/' + currentDisposisiState.asetId + '/tandai-terjual';
    document.getElementById('form-disposisi-langsung').action = actionRoute;

    document.getElementById('modal-disposisi-tahap-2').classList.remove('hidden');
    setTimeout(() => inputConfirm.focus(), 150);
}

function validasiKetikKonfirmasi() {
    const val = document.getElementById('input-konfirmasi-disposisi').value.trim().toUpperCase();
    const btn = document.getElementById('btn-eksekusi-disposisi');
    const ok = val === currentDisposisiState.noAset.trim().toUpperCase() || val === currentDisposisiState.keyword.trim();
    btn.disabled = !ok;
    btn.classList.toggle('opacity-50', !ok);
    btn.classList.toggle('cursor-not-allowed', !ok);
    btn.classList.toggle('hover:bg-red-700', ok);
}

function tutupDialogDisposisi() {
    document.getElementById('modal-disposisi-tahap-1').classList.add('hidden');
    document.getElementById('modal-disposisi-tahap-2').classList.add('hidden');
    document.body.style.overflow = '';
}

// ── LOGIKA ROLLBACK MURNI KE STATUS SEBELUMNYA ──
function bukaModalRollback(id, noAset, statusAsal, statusSebelumnya, mode) {
    document.getElementById('form-rollback-target').action = '{{ url("inventory-assets") }}/' + id + '/proses-rollback';
    document.getElementById('rb-no-aset').textContent = '#' + noAset;
    document.getElementById('rb-status-asal').textContent = statusAsal;
    document.getElementById('rb-target-status-label').textContent = statusSebelumnya;

    const btnSubmit = document.getElementById('btn-submit-rollback-text');
    const titleHeader = document.getElementById('modal-rollback-header-title');

    if (mode === 'direct') {
        titleHeader.innerHTML = '<i class="fa fa-undo"></i> Eksekusi Rollback Langsung (Admin)';
        btnSubmit.innerHTML = `<i class="fa fa-check"></i> Rollback ke ${statusSebelumnya}`;
    } else {
        titleHeader.innerHTML = '<i class="fa fa-paper-plane"></i> Ajukan Rollback ke Admin';
        btnSubmit.innerHTML = `<i class="fa fa-paper-plane"></i> Ajukan Pemulihan ke ${statusSebelumnya}`;
    }

    document.getElementById('modal-rollback-disposisi').classList.remove('hidden');
    document.body.style.overflow = 'hidden';
}

function tutupModalRollback() {
    document.getElementById('modal-rollback-disposisi').classList.add('hidden');
    document.body.style.overflow = '';
}

// ── LOGIKA APPROVAL ROLLBACK (ADMIN / SUPERVISOR) ──
function bukaModalApproveRollback(assetId, keputusan) {
    document.getElementById('form-approve-rollback-target').action = '{{ url("inventory-assets") }}/' + assetId + '/approve-rollback';
    document.getElementById('input-approve-keputusan').value = keputusan;

    const header = document.getElementById('approve-modal-header');
    const title = document.getElementById('approve-modal-title');
    const desc = document.getElementById('approve-modal-desc');
    const btn = document.getElementById('btn-approve-submit');

    if (keputusan === 'setuju') {
        header.className = 'px-5 py-3 text-white font-bold text-xs uppercase flex justify-between items-center bg-emerald-600';
        title.innerHTML = '<i class="fa fa-check-circle"></i> Setujui Pengajuan Rollback';
        desc.innerHTML = 'Anda akan <b>menyetujui</b> permohonan rollback ini. Status unit akan langsung dipulihkan murni ke status operasional sebelum disposisi.';
        btn.className = 'px-4 py-1.5 text-xs text-white bg-emerald-600 hover:bg-emerald-700 rounded font-bold border-0 cursor-pointer';
        btn.textContent = 'Setujui Permohonan';
    } else {
        header.className = 'px-5 py-3 text-white font-bold text-xs uppercase flex justify-between items-center bg-red-600';
        title.innerHTML = '<i class="fa fa-times-circle"></i> Tolak Pengajuan Rollback';
        desc.innerHTML = 'Anda akan <b>menolak</b> permohonan rollback ini. Status unit akan tetap dipertahankan pada status disposisi saat ini.';
        btn.className = 'px-4 py-1.5 text-xs text-white bg-red-600 hover:bg-red-700 rounded font-bold border-0 cursor-pointer';
        btn.textContent = 'Tolak Permohonan';
    }

    document.getElementById('modal-approve-rollback').classList.remove('hidden');
    document.body.style.overflow = 'hidden';
}

function tutupModalApproveRollback() {
    document.getElementById('modal-approve-rollback').classList.add('hidden');
    document.body.style.overflow = '';
}

window.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') { 
        tutupModalPreventif(); 
        hidePhotoZoom(); 
        tutupDialogDisposisi(); 
        tutupModalRollback();
        tutupModalApproveRollback();
    }
});
</script>
@endsection