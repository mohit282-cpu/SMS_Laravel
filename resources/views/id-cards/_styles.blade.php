<style>
    .id-card-portrait {
        width: {{ $sizeSpec['width_mm'] }}mm;
        height: {{ $sizeSpec['height_mm'] }}mm;
        position: relative;
        overflow: hidden;
        border: 1px solid #cbd5e1;
        border-radius: 5px;
        background: #F8FAFC;
        box-shadow: 0 6px 18px rgba(15, 23, 42, 0.1);
        font-family: 'Inter', 'Roboto', 'DejaVu Sans', sans-serif;
        text-align: center;
        -webkit-print-color-adjust: exact;
        print-color-adjust: exact;
    }

    .id-card-portrait .id-top-band {
        background: #A62B2B;
        color: #FFFFFF;
        height: 23mm;
        padding: 1.8mm 2mm 0 2mm;
        position: relative;
        text-align: center;
    }
    .id-card-portrait .school-name {
        font-size: 8.5pt;
        font-weight: 800;
        color: #FFFFFF;
        line-height: 1.15;
        letter-spacing: 0.2px;
    }
    .id-card-portrait .logo-wrap {
        position: absolute;
        left: 2.2mm;
        bottom: 2.5mm;
        width: 9.5mm;
        height: 9.5mm;
    }
    .id-card-portrait .school-logo {
        width: 9.5mm;
        height: 9.5mm;
        object-fit: contain;
        border-radius: 50%;
        background: rgba(255, 255, 255, 0.15);
    }
    .id-card-portrait .school-logo-fallback {
        width: 9.5mm;
        height: 9.5mm;
        border-radius: 50%;
        border: 1px solid rgba(255, 255, 255, 0.7);
        color: #FFFFFF;
        font-size: 7pt;
        font-weight: 700;
        line-height: 9mm;
        text-align: center;
    }

    .id-card-portrait .photo-overlap-wrap {
        margin-top: -11mm;
        position: relative;
        z-index: 2;
        text-align: center;
    }
    .id-card-portrait .photo-circle {
        width: 22mm;
        height: 22mm;
        margin: 0 auto;
        border-radius: 50%;
        border: 1.5px solid #FFFFFF;
        box-shadow: 0 0 0 0.6pt #64748B;
        overflow: hidden;
        background: #E2E8F0;
    }
    .id-card-portrait .student-photo {
        width: 22mm;
        height: 22mm;
        object-fit: cover;
        display: block;
    }
    .id-card-portrait .photo-placeholder {
        line-height: 22mm;
        font-size: 6.5pt;
        color: #64748B;
        font-weight: 600;
    }

    .id-card-portrait .card-body-center {
        padding: 1.2mm 2.2mm 0 2.2mm;
        text-align: center;
    }
    .id-card-portrait .student-name {
        font-size: 9.5pt;
        font-weight: 800;
        color: #2B326B;
        line-height: 1.15;
    }
    .id-card-portrait .student-class {
        font-size: 6.4pt;
        font-weight: 700;
        color: #1E293B;
        margin-top: 0.4mm;
        line-height: 1.15;
    }
    .id-card-portrait .info-lines {
        margin-top: 1.2mm;
        font-size: 6pt;
        color: #1E293B;
        line-height: 1.38;
    }
    .id-card-portrait .info-line {
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }

    .id-card-portrait .bottom-verify-table {
        width: 100%;
        padding: 1.2mm 2.5mm 0 2.5mm;
        position: absolute;
        bottom: 12.2mm;
        left: 0;
        right: 0;
    }
    .id-card-portrait .barcode-col {
        width: 62%;
        vertical-align: bottom;
        text-align: center;
    }
    .id-card-portrait .barcode-box {
        width: 100%;
        height: 6.2mm;
        display: block;
    }
    .id-card-portrait .barcode-num {
        font-size: 5pt;
        font-family: monospace;
        color: #334155;
        letter-spacing: 1px;
        margin-top: 0.2mm;
    }
    .id-card-portrait .bc-tbl {
        width: 100%;
        height: 100%;
        border-collapse: collapse;
        table-layout: fixed;
        background: #FFFFFF;
    }
    .id-card-portrait .bc-tbl td { padding: 0; margin: 0; border: 0; }
    .id-card-portrait .bc-tbl td.d { background: #0F172A; }
    .id-card-portrait .bc-tbl td.w { background: #FFFFFF; }
    .id-card-portrait .sig-col {
        width: 38%;
        vertical-align: bottom;
        text-align: center;
        padding-left: 2mm;
    }
    .id-card-portrait .sig-line {
        border-top: 0.6pt solid #334155;
        width: 100%;
        margin-bottom: 0.4mm;
    }
    .id-card-portrait .sig-label {
        font-size: 6.2pt;
        font-weight: 600;
        color: #1E293B;
    }

    .id-card-portrait .id-bottom-wrap {
        position: absolute;
        bottom: 0;
        left: 0;
        right: 0;
    }
    .id-card-portrait .school-contact-band {
        background: #A62B2B;
        color: #FFFFFF;
        font-size: 5.2pt;
        line-height: 1.25;
        padding: 0.9mm 1.5mm;
        text-align: center;
    }
    .id-card-portrait .card-type-strip {
        background: #3B0D0C;
        color: #E2E8F0;
        font-size: 7pt;
        font-weight: 800;
        letter-spacing: 0.7px;
        padding: 0.9mm 1.5mm;
        text-align: center;
    }

    /* CR100 (66.8 x 98.6 mm) Larger Proportions */
    .size-cr100.id-card-portrait .id-top-band { height: 27mm; padding-top: 2.2mm; }
    .size-cr100.id-card-portrait .school-name { font-size: 10.5pt; }
    .size-cr100.id-card-portrait .logo-wrap,
    .size-cr100.id-card-portrait .school-logo,
    .size-cr100.id-card-portrait .school-logo-fallback { width: 11.5mm; height: 11.5mm; line-height: 11mm; }
    .size-cr100.id-card-portrait .photo-overlap-wrap { margin-top: -13mm; }
    .size-cr100.id-card-portrait .photo-circle,
    .size-cr100.id-card-portrait .student-photo { width: 26mm; height: 26mm; line-height: 26mm; }
    .size-cr100.id-card-portrait .student-name { font-size: 11.5pt; }
    .size-cr100.id-card-portrait .student-class { font-size: 7.8pt; }
    .size-cr100.id-card-portrait .info-lines { font-size: 7.2pt; margin-top: 1.6mm; }
    .size-cr100.id-card-portrait .bottom-verify-table { bottom: 14.5mm; }
    .size-cr100.id-card-portrait .barcode-box { height: 7.5mm; }
    .size-cr100.id-card-portrait .sig-label { font-size: 7.2pt; }
    .size-cr100.id-card-portrait .school-contact-band { font-size: 6pt; padding: 1.1mm 2mm; }
    .size-cr100.id-card-portrait .card-type-strip { font-size: 8.2pt; padding: 1.1mm 2mm; }

    .print-preview-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax({{ $sizeSpec['width_mm'] + 6 }}mm, 1fr));
        gap: 6mm;
        justify-items: center;
    }
    .print-card-slot {
        padding: 1.5mm;
        border: 1px dashed #94A3B8;
        background: #FFFFFF;
        display: inline-flex;
        flex-direction: column;
        align-items: center;
        break-inside: avoid;
        page-break-inside: avoid;
    }

    @media print {
        @page { size: A4 portrait; margin: 8mm; }
        body, .content, .content-wrapper { background: #FFFFFF !important; margin: 0 !important; padding: 0 !important; }
        .navbar, .sidebar, .page-header, .footer, .no-print, .mobile-dock { display: none !important; }
        .print-preview-grid {
            display: grid !important;
            grid-template-columns: repeat({{ $sizeSpec['cols'] }}, auto) !important;
            gap: 3mm !important;
            justify-content: start !important;
        }
        .print-card-slot {
            border: 0.25pt dashed #94A3B8 !important;
            padding: 1.5mm !important;
        }
        .id-card-portrait {
            box-shadow: none !important;
            border: 0.35pt solid #CBD5E1 !important;
        }
    }
</style>
