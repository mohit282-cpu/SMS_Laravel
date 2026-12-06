<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Student ID Cards — {{ $sizeSpec['label'] }}</title>
    <style>
        @page {
            size: A4 portrait;
            margin: 8mm;
        }
        * { box-sizing: border-box; }
        body {
            margin: 0;
            padding: 0;
            font-family: 'Inter', 'Roboto', 'DejaVu Sans', sans-serif;
            color: #0F172A;
            background: #FFFFFF;
        }
        .sheet-page { width: 194mm; page-break-after: always; }
        .sheet-page:last-child { page-break-after: auto; }
        .sheet-title {
            font-size: 7pt;
            color: #64748B;
            margin-bottom: 2mm;
            text-transform: uppercase;
            letter-spacing: 0.4px;
        }
        .grid-table { border-collapse: separate; border-spacing: 3mm; }
        .grid-cell {
            padding: 1.5mm;
            border: 0.25pt dashed #94A3B8;
            vertical-align: top;
            background: #FFFFFF;
        }

        .id-card-portrait {
            width: {{ $sizeSpec['width_mm'] }}mm;
            height: {{ $sizeSpec['height_mm'] }}mm;
            position: relative;
            overflow: hidden;
            border: 0.35pt solid #CBD5E1;
            border-radius: 2mm;
            background: #F8FAFC;
            text-align: center;
        }
        .id-top-band {
            background: #A62B2B;
            color: #FFFFFF;
            height: 23mm;
            padding: 1.8mm 2mm 0 2mm;
            position: relative;
            text-align: center;
        }
        .school-name {
            font-size: 8.5pt;
            font-weight: bold;
            color: #FFFFFF;
            line-height: 1.15;
        }
        .logo-wrap {
            position: absolute;
            left: 2.2mm;
            bottom: 2.5mm;
            width: 9.5mm;
            height: 9.5mm;
        }
        .school-logo { width: 9.5mm; height: 9.5mm; object-fit: contain; }
        .school-logo-fallback {
            width: 9.5mm;
            height: 9.5mm;
            border-radius: 50%;
            border: 0.6pt solid #FFFFFF;
            color: #FFFFFF;
            font-size: 7pt;
            font-weight: bold;
            line-height: 9mm;
            text-align: center;
        }
        .photo-overlap-wrap {
            margin-top: -11mm;
            position: relative;
            text-align: center;
        }
        .photo-circle {
            width: 22mm;
            height: 22mm;
            margin: 0 auto;
            border-radius: 11mm;
            border: 1.5pt solid #FFFFFF;
            outline: 0.5pt solid #64748B;
            overflow: hidden;
            background: #E2E8F0;
        }
        .student-photo { width: 22mm; height: 22mm; object-fit: cover; display: block; }
        .photo-placeholder { line-height: 22mm; font-size: 6.5pt; color: #64748B; font-weight: bold; }
        .card-body-center { padding: 1.2mm 2.2mm 0 2.2mm; text-align: center; }
        .student-name { font-size: 9.5pt; font-weight: bold; color: #2B326B; line-height: 1.15; }
        .student-class { font-size: 6.4pt; font-weight: bold; color: #1E293B; margin-top: 0.4mm; line-height: 1.15; }
        .info-lines { margin-top: 1.2mm; font-size: 6pt; color: #1E293B; line-height: 1.38; }
        .bottom-verify-table {
            width: 100%;
            padding: 1.2mm 2.5mm 0 2.5mm;
            position: absolute;
            bottom: 12.2mm;
            left: 0;
            right: 0;
        }
        .barcode-col { width: 62%; vertical-align: bottom; text-align: center; }
        .barcode-box { width: 100%; height: 6.2mm; display: block; }
        .barcode-num { font-size: 5pt; font-family: 'DejaVu Sans Mono', monospace; color: #334155; letter-spacing: 1px; margin-top: 0.2mm; }
        .bc-tbl { width: 100%; height: 100%; border-collapse: collapse; table-layout: fixed; background: #FFFFFF; }
        .bc-tbl td { padding: 0; margin: 0; border: 0; }
        .bc-tbl td.d { background: #0F172A; }
        .bc-tbl td.w { background: #FFFFFF; }
        .sig-col { width: 38%; vertical-align: bottom; text-align: center; padding-left: 2mm; }
        .sig-line { border-top: 0.6pt solid #334155; width: 100%; margin-bottom: 0.4mm; }
        .sig-label { font-size: 6.2pt; font-weight: bold; color: #1E293B; }
        .id-bottom-wrap { position: absolute; bottom: 0; left: 0; right: 0; }
        .school-contact-band { background: #A62B2B; color: #FFFFFF; font-size: 5.2pt; line-height: 1.25; padding: 0.9mm 1.5mm; text-align: center; }
        .card-type-strip { background: #3B0D0C; color: #E2E8F0; font-size: 7pt; font-weight: bold; letter-spacing: 0.7px; padding: 0.9mm 1.5mm; text-align: center; }

        .size-cr100 .id-top-band { height: 27mm; padding-top: 2.2mm; }
        .size-cr100 .school-name { font-size: 10.5pt; }
        .size-cr100 .logo-wrap,
        .size-cr100 .school-logo,
        .size-cr100 .school-logo-fallback { width: 11.5mm; height: 11.5mm; line-height: 11mm; }
        .size-cr100 .photo-overlap-wrap { margin-top: -13mm; }
        .size-cr100 .photo-circle,
        .size-cr100 .student-photo { width: 26mm; height: 26mm; line-height: 26mm; border-radius: 13mm; }
        .size-cr100 .student-name { font-size: 11.5pt; }
        .size-cr100 .student-class { font-size: 7.8pt; }
        .size-cr100 .info-lines { font-size: 7.2pt; margin-top: 1.6mm; }
        .size-cr100 .bottom-verify-table { bottom: 14.5mm; }
        .size-cr100 .barcode-box { height: 7.5mm; }
        .size-cr100 .sig-label { font-size: 7.2pt; }
        .size-cr100 .school-contact-band { font-size: 6pt; padding: 1.1mm 2mm; }
        .size-cr100 .card-type-strip { font-size: 8.2pt; padding: 1.1mm 2mm; }
    </style>
</head>
<body>
@foreach($cards->chunk($sizeSpec['per_page']) as $pageIndex => $chunk)
    <div class="sheet-page">
        <div class="sheet-title">
            Page {{ $pageIndex + 1 }} &mdash; {{ $sizeSpec['label'] }} ({{ $sizeSpec['width_mm'] }} &times; {{ $sizeSpec['height_mm'] }} mm / {{ $sizeSpec['inches'] }}) &mdash; Single-Sided
        </div>
        <table class="grid-table">
            @foreach($chunk->chunk($sizeSpec['cols']) as $row)
                <tr>
                    @foreach($row as $card)
                        <td class="grid-cell">
                            @include('id-cards.front', ['card' => $card, 'sizeSpec' => $sizeSpec])
                        </td>
                    @endforeach
                    @for($empty = $row->count(); $empty < $sizeSpec['cols']; $empty++)
                        <td class="grid-cell" style="border-color: transparent;"></td>
                    @endfor
                </tr>
            @endforeach
        </table>
    </div>
@endforeach
</body>
</html>
