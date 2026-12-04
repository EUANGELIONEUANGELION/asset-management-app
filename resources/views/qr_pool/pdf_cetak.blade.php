<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Cetak Stiker QR Code — Nomor IT</title>
    <style>
        @page {
            margin: 0.8cm;
            size: A4 portrait;
        }
        body {
            margin: 0;
            padding: 0;
            font-family: 'Helvetica', 'Arial', sans-serif;
            background-color: #fff;
        }

        /* Panduan cetak (tidak ikut tercetak di PDF) */
        @media print {
            .no-print { display: none !important; }
        }

        /* Grid wrapper — A4 lebar ~19.4cm setelah margin, isi 3 kolom */
        .grid-wrapper {
            display: flex;
            flex-wrap: wrap;
            gap: 0.3cm;
        }

        /* Setiap label QR berukuran 5x5cm */
        .qr-page {
            width: 5cm;
            height: 5cm;
            box-sizing: border-box;
            text-align: center;
            padding-top: 0.35cm;
            border: 0.5px dashed #ccc;
            flex-shrink: 0;
            page-break-inside: avoid;
        }

        .qr-header {
            font-size: 6px;
            font-weight: bold;
            color: #555;
            letter-spacing: 0.5px;
            margin-bottom: 2px;
            text-transform: uppercase;
        }

        .qr-image {
            width: 3.1cm;
            height: 3.1cm;
            margin: 0 auto;
            display: block;
        }

        .qr-text {
            font-size: 7.5px;
            font-weight: bold;
            color: #000;
            margin-top: 4px;
            text-transform: uppercase;
            font-family: monospace;
            word-break: break-all;
        }

        .sap-text {
            font-size: 6.5px;
            color: #333;
            margin-top: 1px;
        }
    </style>
</head>
<body>
    <div class="grid-wrapper">
        @foreach($qrList as $qr)
            <div class="qr-page">
                <div class="qr-header">INVENTARIS IT</div>
                <img
                    src="https://api.qrserver.com/v1/create-qr-code/?size=150x150&data={{ urlencode($qr->kode_qr) }}"
                    class="qr-image"
                    alt="QR Code"
                >
                <div class="qr-text">{{ $qr->kode_qr }}</div>

                @if(isset($qr->aset_no_sap) && $qr->aset_no_sap)
                    <div class="sap-text">SAP: {{ $qr->aset_no_sap }}</div>
                @elseif(isset($qr->aset) && $qr->aset?->no_sap)
                    <div class="sap-text">SAP: {{ $qr->aset->no_sap }}</div>
                @else
                    <div class="sap-text">SAP: —</div>
                @endif
            </div>
        @endforeach
    </div>
</body>
</html>