<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Student ID Cards — Print Sheet</title>
    <style>
        @page {
            size: A4 portrait;
            margin: 10mm;
        }
        * {
            box-sizing: border-box;
        }
        body {
            margin: 0;
            padding: 0;
            font-family: 'Inter', 'Roboto', 'DejaVu Sans', sans-serif;
            color: #0F172A;
            background: #FFFFFF;
        }
        .sheet-page {
            width: 190mm;
            page-break-after: always;
        }
        .sheet-page:last-child {
            page-break-after: auto;
        }
        .sheet-title {
            font-size: 7pt;
            color: #64748B;
            margin-bottom: 2.5mm;
            text-transform: uppercase;
            letter-spacing: 0.4px;
        }
        .grid-table {
            width: 100%;
            border-collapse: separate;
            border-spacing: 5mm;
        }
        .grid-cell {
            width: 91.60mm;
            height: 59.98mm;
            padding: 3mm; /* 3mm bleed around 85.60 x 53.98 mm CR80 trim */
            border: 0.25pt dashed #94A3B8;
            vertical-align: top;
            background: #FFFFFF;
        }
        .cr80-card {
            width: 85.60mm;
            height: 53.98mm;
            position: relative;
            overflow: hidden;
            border: 0.3pt solid #CBD5E1;
            border-radius: 2mm;
            background: #FFFFFF;
        }
        .card-accent-bar {
            height: 1.6mm;
            background: #1D4ED8;
            width: 100%;
        }
        .card-header-table {
            width: 100%;
            padding: 1.4mm 2.2mm 0.8mm 2.2mm;
            border-bottom: 0.3pt solid #E2E8F0;
        }
        .logo-cell {
            width: 8.5mm;
            vertical-align: middle;
        }
        .school-logo {
            width: 7.5mm;
            height: 7.5mm;
            object-fit: contain;
        }
        .school-logo-fallback {
            width: 7.5mm;
            height: 7.5mm;
            background: #1D4ED8;
            color: #FFFFFF;
            font-size: 7pt;
            font-weight: bold;
            text-align: center;
            line-height: 7.5mm;
            border-radius: 1.2mm;
        }
        .brand-cell {
            vertical-align: middle;
            padding-left: 1.5mm;
        }
        .school-name {
            font-size: 10.5pt;
            font-weight: bold;
            color: #1D4ED8;
            line-height: 1.05;
        }
        .school-tagline {
            font-size: 6.5pt;
            color: #64748B;
            line-height: 1.1;
        }
        .year-pill-cell {
            text-align: right;
            vertical-align: middle;
            width: 19mm;
        }
        .year-pill {
            display: inline-block;
            background: #EFF6FF;
            color: #1E40AF;
            border: 0.3pt solid #BFDBFE;
            font-size: 6.5pt;
            font-weight: bold;
            padding: 0.6mm 1.4mm;
            border-radius: 1mm;
        }
        .front-body-table {
            width: 100%;
            padding: 1.5mm 2.2mm;
        }
        .front-info-col {
            vertical-align: top;
            padding-right: 1.5mm;
        }
        .front-photo-col {
            width: 24mm;
            vertical-align: top;
            text-align: center;
        }
        .student-name {
            font-size: 11pt;
            font-weight: bold;
            color: #0F172A;
            line-height: 1.15;
            margin-bottom: 0.8mm;
        }
        .student-class {
            font-size: 8.5pt;
            font-weight: 600;
            color: #334155;
            margin-bottom: 0.8mm;
        }
        .adm-no {
            font-family: 'DejaVu Sans Mono', monospace;
            font-size: 8pt;
            color: #0F172A;
            margin-bottom: 1.2mm;
        }
        .meta-row {
            margin-bottom: 1.2mm;
        }
        .blood-badge {
            display: inline-block;
            background: #DC2626;
            color: #FFFFFF;
            font-size: 7.5pt;
            font-weight: bold;
            padding: 0.4mm 1.5mm;
            border-radius: 1mm;
            margin-right: 1.5mm;
        }
        .qr-caption {
            font-size: 5.5pt;
            color: #64748B;
            font-family: 'DejaVu Sans Mono', monospace;
        }
        .barcode-wrap {
            margin-top: 1.2mm;
        }
        .barcode-img {
            width: 48mm;
            height: 6.5mm;
            display: block;
        }
        .photo-frame {
            width: 20mm;
            height: 23mm;
            margin: 0 auto 1.2mm auto;
            border: 1.5px solid #FFFFFF;
            outline: 0.4pt solid #CBD5E1;
            border-radius: 1.5mm;
            overflow: hidden;
            background: #F1F5F9;
        }
        .student-photo {
            width: 20mm;
            height: 23mm;
            object-fit: cover;
        }
        .photo-placeholder {
            line-height: 23mm;
            font-size: 7pt;
            color: #94A3B8;
        }
        .qr-box {
            width: 14mm;
            height: 14mm;
            margin: 0 auto;
        }
        .qr-img {
            width: 14mm;
            height: 14mm;
        }

        /* Back Side */
        .back-top-bar {
            background: #0F172A;
            color: #FFFFFF;
            font-size: 7pt;
            font-weight: bold;
            letter-spacing: 0.5px;
            text-align: center;
            padding: 1.4mm 2mm;
        }
        .back-body {
            padding: 1.8mm 2.4mm 0 2.4mm;
        }
        .back-details-table {
            width: 100%;
            font-size: 7.5pt;
            line-height: 1.25;
        }
        .back-label {
            width: 17mm;
            font-weight: bold;
            color: #475569;
            vertical-align: top;
            padding-bottom: 0.7mm;
        }
        .back-value {
            color: #0F172A;
            vertical-align: top;
            padding-bottom: 0.7mm;
        }
        .validity-text {
            font-weight: bold;
            color: #1D4ED8;
        }
        .school-contact-box {
            margin-top: 1.2mm;
            padding: 1.2mm 1.5mm;
            background: #F8FAFC;
            border: 0.3pt solid #E2E8F0;
            border-radius: 1mm;
            font-size: 6.5pt;
            color: #334155;
            line-height: 1.25;
        }
        .signature-row {
            width: 100%;
            margin-top: 2mm;
        }
        .sig-left {
            vertical-align: bottom;
            font-size: 6.5pt;
            color: #64748B;
        }
        .sig-right {
            width: 30mm;
            text-align: center;
            vertical-align: bottom;
        }
        .sig-line {
            border-top: 0.5pt solid #334155;
            margin-bottom: 0.6mm;
        }
        .sig-caption {
            font-size: 6.5pt;
            color: #334155;
            font-weight: 600;
        }
        .back-footer {
            position: absolute;
            bottom: 0;
            left: 0;
            right: 0;
            background: #F1F5F9;
            border-top: 0.3pt solid #E2E8F0;
            text-align: center;
            font-size: 6.5pt;
            font-weight: 600;
            color: #475569;
            padding: 1mm 2mm;
        }
    </style>
</head>
<body>
@foreach($cards->chunk(4) as $pageIndex => $chunk)
    {{-- Front Page (2x2 Grid) --}}
    <div class="sheet-page">
        <div class="sheet-title">Page {{ $pageIndex + 1 }} — Front Side (CR80 85.60 &times; 53.98 mm + 3mm Bleed)</div>
        <table class="grid-table">
            @foreach($chunk->chunk(2) as $row)
                <tr>
                    @foreach($row as $card)
                        <td class="grid-cell">
                            @include('id-cards.front', ['card' => $card])
                        </td>
                    @endforeach
                    @if($row->count() === 1)
                        <td class="grid-cell" style="border-color: transparent;"></td>
                    @endif
                </tr>
            @endforeach
        </table>
    </div>

    {{-- Back Page (Mirrored 2x2 Grid for Duplex Alignment) --}}
    <div class="sheet-page">
        <div class="sheet-title">Page {{ $pageIndex + 1 }} — Back Side (Duplex Mirrored)</div>
        <table class="grid-table">
            @foreach($chunk->chunk(2) as $row)
                @php $mirrored = $row->values()->reverse(); @endphp
                <tr>
                    @if($row->count() === 1)
                        <td class="grid-cell" style="border-color: transparent;"></td>
                    @endif
                    @foreach($mirrored as $card)
                        <td class="grid-cell">
                            @include('id-cards.back', ['card' => $card])
                        </td>
                    @endforeach
                </tr>
            @endforeach
        </table>
    </div>
@endforeach
</body>
</html>
