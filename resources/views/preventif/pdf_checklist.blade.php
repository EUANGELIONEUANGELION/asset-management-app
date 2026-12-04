<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<title>Preventive Maintenance Checklist</title>
<style>
    @page { 
        size: A4 portrait;
        margin: 18px 25px 15px 25px; 
    }

    body {
        font-family: DejaVu Sans, sans-serif;
        font-size: 8.5px;
        color: #000;
        line-height: 1.25;
        margin: 0;
        padding: 0;
    }

    .page-doc {
        page-break-after: always;
    }
    .page-doc:last-child {
        page-break-after: auto;
    }

    table { 
        width: 100%; 
        border-collapse: collapse; 
    }

    .hdr td { 
        border: 1px solid #000; 
        padding: 5px 8px; 
        vertical-align: middle; 
    }
    .hdr .judul { 
        font-size: 13px; 
        font-weight: bold; 
        text-align: center;
        letter-spacing: 0.5px;
    }

    .info td { 
        padding: 2px 3px; 
        font-size: 8.5px; 
        vertical-align: top; 
    }
    .info .lbl { 
        width: 78px; 
        font-weight: bold; 
    }
    .info .sep { 
        width: 6px; 
        text-align: center;
    }

    .grid {
        margin-top: 6px;
    }
    .grid th, .grid td { 
        border: 1px solid #000; 
        padding: 2.5px 4px; 
    }
    .grid th { 
        background: #efefef; 
        text-align: center; 
        font-size: 8px;
        font-weight: bold;
    }
    .grid .task td { 
        background: #f4f4f4; 
        font-weight: bold;
        font-size: 8.5px;
        padding: 3px 4px;
    }
    .grid .desc { 
        padding-left: 10px; 
        font-size: 8px;
    }
    .c { 
        text-align: center; 
    }
    .tick { 
        font-size: 9.5px; 
        font-weight: bold; 
        font-family: DejaVu Sans, monospace;
        line-height: 1;
    }

    .note {
        border: 1px solid #000;
        padding: 4px 6px;
        margin-top: 6px;
        font-size: 8px;
        min-height: 20px;
    }

    .ttd { 
        margin-top: 8px; 
    }
    .ttd td { 
        width: 50%; 
        text-align: center; 
        vertical-align: top; 
        font-size: 8.5px;
    }
    .ttd .space { 
        height: 42px; 
    }

    .foot { 
        margin-top: 8px; 
        font-size: 7.5px; 
        color: #222; 
        border-top: 1px dotted #999;
        padding-top: 4px;
    }
    .foot td { 
        vertical-align: top; 
        padding: 1px 3px 1px 0; 
        width: 50%; 
    }
    .foot .lbl { 
        font-weight: bold; 
    }
    .muted { 
        color: #777; 
    }
</style>
</head>
<body>

@php
    // Mendukung panggilan single ($record) maupun bulk ($documents)
    $docList = $documents ?? [[
        'record'         => $record,
        'items'          => $items,
        'namaTipeBarang' => $namaTipeBarang,
        'noDokumen'      => $noDokumen ?? '',
    ]];
@endphp

@foreach($docList as $doc)
    @php
        $rec            = $doc['record'];
        $docItems       = $doc['items'];
        $tipeBarang     = $doc['namaTipeBarang'];

        $tglPelaksanaan  = date('d/m/Y', strtotime($rec->tanggal_pelaksanaan));
        $timestampDibuat = date('d/m/Y H:i', strtotime($rec->created_at)) . ' WIB';
        
        $deptTeks = $rec->departemen;
        if (!empty($rec->sub_departemen)) {
            $deptTeks .= ' - ' . $rec->sub_departemen;
        }

        $spvNama  = $rec->signed_spv_nama ?? null;
        $spvJabat = $rec->signed_spv_jabatan ?? 'Factory Secretariat Spv';
        $spvTgl   = $rec->signed_spv_at ?? null;
        $mgrNama  = $rec->signed_mgr_nama ?? null;
        $mgrJabat = $rec->signed_mgr_jabatan ?? null;
        $mgrTgl   = $rec->signed_mgr_at ?? null;
    @endphp

    <div class="page-doc">
        <table class="hdr">
            <tr>
                <td class="judul">PREVENTIVE MAINTENANCE CHECKLIST</td>
            </tr>
        </table>

        <table class="info" style="margin-top: 6px;">
            <tr>
                <td class="lbl">Tanggal Cek</td><td class="sep">:</td><td>{{ $tglPelaksanaan }}</td>
                <td class="lbl">Waktu Submit</td><td class="sep">:</td><td>{{ $timestampDibuat }}</td>
            </tr>
            <tr>
                <td class="lbl">Kode Asset</td><td class="sep">:</td><td>{{ $rec->no_aset }}</td>
                <td class="lbl">Kode IT (QR)</td><td class="sep">:</td><td>{{ $rec->rfid_code ?: '—' }}</td>
            </tr>
            <tr>
                <td class="lbl">Nomor SAP</td><td class="sep">:</td><td>{{ $rec->no_sap ?: '—' }}</td>
                <td class="lbl">Hostname</td><td class="sep">:</td><td>{{ $rec->hostname ?: '—' }}</td>
            </tr>
            <tr>
                <td class="lbl">Type / Model</td><td class="sep">:</td><td>{{ $tipeBarang }}</td>
                <td class="lbl">Lokasi Unit</td><td class="sep">:</td><td>{{ $rec->lokasi_ruang }}</td>
            </tr>
            <tr>
                <td class="lbl">User / Pemegang</td><td class="sep">:</td><td>{{ $rec->pemakai_nama }}</td>
                <td class="lbl">Divisi / Dept</td><td class="sep">:</td><td>{{ $deptTeks }}</td>
            </tr>
        </table>

        <table class="grid">
            <thead>
                <tr>
                    <th style="width: 28px;">No</th>
                    <th>Task / Deskripsi Pemeriksaan</th>
                    <th style="width: 32px;">OK</th>
                    <th style="width: 38px;">Repair</th>
                    <th style="width: 32px;">N/A</th>
                </tr>
            </thead>
            <tbody>
                @php $no = 1; @endphp
                @forelse($docItems as $taskName => $rows)
                    <tr class="task">
                        <td class="c">{{ $no++ }}</td>
                        <td colspan="4">{{ $taskName }}</td>
                    </tr>
                    @foreach($rows as $it)
                        <tr>
                            <td></td>
                            <td class="desc">{{ $it->deskripsi }}</td>
                            <td class="c tick">{!! $it->status_cek === 'ok' ? '&#10003;' : '' !!}</td>
                            <td class="c tick">{!! $it->status_cek === 'repair' ? '&#10003;' : '' !!}</td>
                            <td class="c tick">{!! $it->status_cek === 'na' ? '&#10003;' : '' !!}</td>
                        </tr>
                    @endforeach
                @empty
                    <tr>
                        <td colspan="5" class="c muted" style="padding: 6px;">Tidak ada item checklist tersimpan.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>

        <div class="note">
            <b>Catatan Kondisi :</b> {{ $rec->catatan_kondisi ?: 'Kondisi perangkat normal, tidak ada keluhan khusus.' }}
        </div>

        <table class="ttd">
            <tr>
                <td>User / Pemegang Perangkat,</td>
                <td>Teknisi IT (TS),</td>
            </tr>
            <tr>
                <td class="space"></td>
                <td class="space"></td>
            </tr>
            <tr>
                <td>( <b>{{ $rec->pemakai_nama }}</b> )</td>
                <td>( <b>{{ $rec->teknisi_nama }}</b> )</td>
            </tr>
        </table>

        @if($spvNama || $mgrNama)
        <table class="foot">
            <tr>
                <td>
                    @if($spvNama)
                        <span class="lbl">Digitally Signed By :</span><br>
                        {{ $spvJabat }}<br>
                        {{ $spvNama }}<br>
                        @if($spvTgl) Tgl: {{ date('d-m-Y H:i', strtotime($spvTgl)) }} @endif
                    @endif
                </td>

                <td style="text-align: right;">
                    @if($mgrNama)
                        <span class="lbl">Digitally Signed By :</span><br>
                        @if($mgrJabat) {{ $mgrJabat }}<br> @endif
                        {{ $mgrNama }}<br>
                        @if($mgrTgl) Tgl: {{ date('d-m-Y H:i', strtotime($mgrTgl)) }} @endif
                    @endif
                </td>
            </tr>
        </table>
        @endif
    </div>
@endforeach

</body>
</html>