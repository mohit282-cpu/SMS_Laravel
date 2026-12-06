{{-- CR80 Front Side: 85.60mm x 53.98mm (+ optional 3mm bleed in print wrapper) --}}
<div class="cr80-card cr80-front">
    <div class="card-accent-bar"></div>
    <table class="card-header-table" cellpadding="0" cellspacing="0">
        <tr>
            <td class="logo-cell">
                @if(!empty($card['logo_uri']))
                    <img src="{{ $card['logo_uri'] }}" alt="Logo" class="school-logo">
                @else
                    <div class="school-logo-fallback">{{ strtoupper(substr($card['school_name'], 0, 2)) }}</div>
                @endif
            </td>
            <td class="brand-cell">
                <div class="school-name">{{ $card['school_name'] }}</div>
                <div class="school-tagline">{{ $card['tagline'] }}</div>
            </td>
            <td class="year-pill-cell">
                <span class="year-pill">{{ $card['academic_year_label'] }}</span>
            </td>
        </tr>
    </table>

    <table class="front-body-table" cellpadding="0" cellspacing="0">
        <tr>
            <td class="front-info-col">
                <div class="student-name">{{ $card['student_name'] }}</div>
                <div class="student-class">{{ $card['class_section'] }}</div>
                <div class="adm-no">ADM: {{ $card['adm_no'] }}</div>

                <div class="meta-row">
                    @if($card['blood_group'] !== '-')
                        <span class="blood-badge">{{ $card['blood_group'] }}</span>
                    @endif
                    <span class="qr-caption">ID: {{ $card['qr_payload'] }}</span>
                </div>

                <div class="barcode-wrap">
                    <img src="{{ $card['barcode_uri'] }}" alt="Barcode {{ $card['adm_no'] }}" class="barcode-img">
                </div>
            </td>
            <td class="front-photo-col">
                <div class="photo-frame">
                    @if(!empty($card['photo_uri']))
                        <img src="{{ $card['photo_uri'] }}" alt="{{ $card['student_name'] }}" class="student-photo">
                    @else
                        <div class="photo-placeholder">PHOTO</div>
                    @endif
                </div>
                <div class="qr-box">
                    <img src="{{ $card['qr_uri'] }}" alt="QR" class="qr-img">
                </div>
            </td>
        </tr>
    </table>
</div>
