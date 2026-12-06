{{-- Single-Sided Portrait ID Card (CR79 / CR80 / CR100) --}}
<div class="id-card-portrait {{ $sizeSpec['scale_class'] ?? 'size-cr80' }}">
    {{-- Top Crimson Header --}}
    <div class="id-top-band">
        <div class="school-name">{{ strtoupper($card['school_name']) }}</div>
        <div class="logo-wrap">
            @if(!empty($card['logo_uri']))
                <img src="{{ $card['logo_uri'] }}" alt="Logo" class="school-logo">
            @else
                <div class="school-logo-fallback">{{ strtoupper(substr($card['school_name'], 0, 2)) }}</div>
            @endif
        </div>
    </div>

    {{-- Circular Photo Overlapping Header Seam --}}
    <div class="photo-overlap-wrap">
        <div class="photo-circle">
            @if(!empty($card['photo_uri']))
                <img src="{{ $card['photo_uri'] }}" alt="{{ $card['student_name'] }}" class="student-photo">
            @else
                <div class="photo-placeholder">PHOTO</div>
            @endif
        </div>
    </div>

    {{-- Centered Student Identity & Details --}}
    <div class="card-body-center">
        <div class="student-name">{{ strtoupper($card['student_name']) }}</div>
        <div class="student-class">{{ strtoupper($card['class_section']) }}</div>

        <div class="info-lines">
            <div class="info-line">Student ID No.: {{ $card['adm_no'] }}</div>
            <div class="info-line">Date of Birth:- {{ $card['dob'] }}</div>
            <div class="info-line">Address:- {{ \Illuminate\Support\Str::limit($card['address'], 42) }}</div>
            <div class="info-line">Valid up to: {{ $card['valid_until'] }}</div>
        </div>
    </div>

    {{-- Barcode Left + Principal Signature Right --}}
    <table class="bottom-verify-table" cellpadding="0" cellspacing="0">
        <tr>
            <td class="barcode-col">
                <div class="barcode-box">{!! $card['barcode_html'] !!}</div>
                <div class="barcode-num">{{ $card['adm_no'] }}</div>
            </td>
            <td class="sig-col">
                <div class="sig-line"></div>
                <div class="sig-label">Principal</div>
            </td>
        </tr>
    </table>

    {{-- Bottom Two-Tone Footer --}}
    <div class="id-bottom-wrap">
        <div class="school-contact-band">
            @if(!empty($card['school_address']))
                <div>{{ $card['school_address'] }}</div>
            @endif
            <div>
                Ph: {{ $card['school_phone'] }}@if(!empty($card['school_email'])) | Email: {{ $card['school_email'] }}@endif
            </div>
        </div>
        <div class="card-type-strip">STUDENT IDENTITY CARD</div>
    </div>
</div>
