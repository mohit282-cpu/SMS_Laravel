{{-- CR80 Back Side: 85.60mm x 53.98mm --}}
<div class="cr80-card cr80-back">
    <div class="back-top-bar">EMERGENCY &amp; SCHOOL INFORMATION</div>

    <div class="back-body">
        <table class="back-details-table" cellpadding="0" cellspacing="0">
            <tr>
                <td class="back-label">Father:</td>
                <td class="back-value">{{ $card['father_line'] }}</td>
            </tr>
            <tr>
                <td class="back-label">Mother:</td>
                <td class="back-value">{{ $card['mother_line'] }}</td>
            </tr>
            <tr>
                <td class="back-label">Address:</td>
                <td class="back-value address-wrap">{{ $card['address'] }}</td>
            </tr>
            <tr>
                <td class="back-label">Valid until:</td>
                <td class="back-value validity-text">{{ $card['valid_until'] }}</td>
            </tr>
        </table>

        <div class="school-contact-box">
            <strong>{{ $card['school_name'] }}</strong>
            @if(!empty($card['school_address']))
                <span> &bull; {{ $card['school_address'] }}</span>
            @endif
            <br>
            <span>Tel: {{ $card['school_phone'] }}</span>
            @if(!empty($card['school_email']))
                <span> &bull; {{ $card['school_email'] }}</span>
            @endif
            @if(!empty($card['school_website']))
                <span> &bull; {{ $card['school_website'] }}</span>
            @endif
        </div>

        <table class="signature-row" cellpadding="0" cellspacing="0">
            <tr>
                <td class="sig-left">
                    <span class="dob-note">DOB: {{ $card['dob'] }}</span>
                </td>
                <td class="sig-right">
                    <div class="sig-line"></div>
                    <div class="sig-caption">Principal Signature</div>
                </td>
            </tr>
        </table>
    </div>

    <div class="back-footer">
        Non-transferable. Must be carried daily.
    </div>
</div>
