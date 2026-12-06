<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>{{ strtoupper($cert->certificate_type) }} CERTIFICATE - {{ $cert->certificate_number }}</title>
    <style>
        body { font-family: 'DejaVu Serif', Georgia, serif; background: {{ !empty($isPdf) ? '#ffffff' : '#f8fafc' }}; margin: 0; padding: {{ !empty($isPdf) ? '8mm' : '24px' }}; color: #0f172a; }
        .sheet { max-width: 820px; margin: 0 auto; background: #fff; border: 6px double #1e293b; padding: 40px 48px; }
        .header { text-align: center; border-bottom: 2px solid #cbd5e1; padding-bottom: 16px; margin-bottom: 28px; }
        .title { font-size: 24px; letter-spacing: 2px; text-transform: uppercase; margin: 16px 0 4px; color: #c2410c; }
        .body-text { font-size: 17px; line-height: 1.9; margin: 24px 0; }
        .meta-table { width: 100%; border-collapse: collapse; font-size: 13px; color: #475569; margin-bottom: 12px; }
        .sigs-table { width: 100%; border-collapse: collapse; margin-top: 64px; }
        .sig-cell { width: 42%; text-align: center; }
        .sig-line { border-top: 1px solid #334155; padding-top: 6px; font-size: 14px; }
        .btn-pdf { display: inline-block; padding: 8px 16px; background: #0f2942; color: #fff; text-decoration: none; border-radius: 4px; font-family: sans-serif; font-size: 13px; }
    </style>
</head>
<body>
    @if(empty($isPdf))
        <div class="no-print" style="text-align: right; max-width: 820px; margin: 0 auto 12px;">
            <a href="{{ route('certificates.print', ['id' => $cert->id, 'pdf' => 1]) }}" target="_blank" class="btn-pdf">Print / Download PDF</a>
        </div>
    @endif
    <div class="sheet">
        <div class="header">
            <h1 style="margin: 0; font-size: 26px;">{{ $school->name ?? Qs::getSystemName() }}</h1>
            <div>{{ $school->local_level_manual ?? Qs::getSetting('address') }}</div>
            <div class="title">{{ ucfirst($cert->certificate_type) }} Certificate</div>
        </div>
        <table class="meta-table">
            <tr>
                <td style="text-align: left;"><strong>Certificate No:</strong> {{ $cert->certificate_number }}</td>
                <td style="text-align: right;"><strong>Verification Code:</strong> {{ $cert->verification_code }}</td>
            </tr>
        </table>
        <p class="body-text">
            This is to certify that <strong>{{ $cert->studentRecord->user->name ?? '' }}</strong>
            (Admission No: <strong>{{ $cert->studentRecord->adm_no ?? '-' }}</strong>),
            @if($cert->studentRecord->father_name) son/daughter of <strong>{{ $cert->studentRecord->father_name }}</strong> @endif
            has been a bonafide student of <strong>{{ $cert->studentRecord->my_class->name ?? '-' }}</strong>
            {{ $cert->studentRecord->section ? '(' . $cert->studentRecord->section->name . ')' : '' }}
            during academic session <strong>{{ $cert->studentRecord->session ?? Qs::getCurrentSession() }}</strong>.
            To the best of our knowledge, their conduct and character have been commendable.
        </p>
        @if($cert->remarks)<p><strong>Remarks:</strong> {{ $cert->remarks }}</p>@endif
        <table class="sigs-table">
            <tr>
                <td class="sig-cell"><div class="sig-line">Issued Date: {{ $cert->issued_date_bs }} BS ({{ $cert->issued_date_ad ? $cert->issued_date_ad->format('Y-m-d') : '' }})</div></td>
                <td></td>
                <td class="sig-cell"><div class="sig-line">Authorized Signature</div></td>
            </tr>
        </table>
    </div>
</body>
</html>
