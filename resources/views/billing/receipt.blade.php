<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>{{ __('Official Fee Receipt') }} - {{ optional($receipt)->receipt_no ?? optional($pr)->ref_no }}</title>
    <style>
        body {
            font-family: DejaVu Sans, Arial, sans-serif;
            font-size: 12px;
            color: #1f2937;
            margin: 0;
            padding: 24px;
            background: #f8fafc;
        }
        .receipt-sheet {
            max-width: 780px;
            margin: 0 auto;
            background: #ffffff;
            border: 1px solid #cbd5e1;
            border-radius: 8px;
            padding: 28px;
        }
        .header {
            display: flex;
            justify-content: space-between;
            border-bottom: 2px solid #0f2942;
            padding-bottom: 14px;
            margin-bottom: 18px;
        }
        .school-name {
            font-size: 18px;
            font-weight: 700;
            color: #0f2942;
            margin: 0 0 4px 0;
        }
        .muted {
            color: #64748b;
            font-size: 11px;
        }
        .badge-paid {
            display: inline-block;
            background: #dcfce7;
            color: #166534;
            border: 1px solid #86efac;
            padding: 4px 10px;
            border-radius: 999px;
            font-weight: 700;
            font-size: 11px;
            text-transform: uppercase;
        }
        .meta-grid {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 18px;
        }
        .meta-grid td {
            padding: 6px 8px;
            border: 1px solid #e2e8f0;
            vertical-align: top;
        }
        .items-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 18px;
        }
        .items-table th {
            background: #0f2942;
            color: #ffffff;
            text-align: left;
            padding: 8px 10px;
            font-size: 11px;
            text-transform: uppercase;
        }
        .items-table td {
            padding: 9px 10px;
            border-bottom: 1px solid #e2e8f0;
        }
        .text-right {
            text-align: right;
        }
        .totals-box {
            width: 300px;
            margin-left: auto;
            border-collapse: collapse;
        }
        .totals-box td {
            padding: 6px 8px;
            border-bottom: 1px solid #e2e8f0;
        }
        .totals-box tr.highlight td {
            font-weight: 700;
            font-size: 13px;
            background: #f1f5f9;
        }
        .footer-note {
            margin-top: 26px;
            padding-top: 12px;
            border-top: 1px dashed #cbd5e1;
            display: flex;
            justify-content: space-between;
            font-size: 11px;
            color: #475569;
        }
        .no-print {
            max-width: 780px;
            margin: 0 auto 14px auto;
            text-align: right;
        }
        .btn-action {
            display: inline-block;
            padding: 7px 14px;
            border-radius: 6px;
            text-decoration: none;
            font-size: 12px;
            font-weight: 600;
            border: 1px solid #cbd5e1;
            background: #ffffff;
            color: #0f2942;
            cursor: pointer;
        }
        .btn-primary {
            background: #0f2942;
            color: #ffffff;
            border-color: #0f2942;
        }
        @media print {
            body { background: #ffffff; padding: 0; }
            .no-print { display: none; }
            .receipt-sheet { border: none; }
        }
    </style>
</head>
<body>
    @if(!app('dompdf.wrapper') || !request()->routeIs('*.pdf*'))
        <div class="no-print">
            <button type="button" class="btn-action" onclick="window.print()">{{ __('Print Receipt') }}</button>
            @if(isset($receipt) && $receipt)
                <a href="{{ route('billing.receipt.pdf', Qs::hash($receipt->id)) }}" class="btn-action btn-primary">{{ __('Download PDF') }}</a>
            @elseif(isset($pr))
                <a href="{{ route('payments.pdf_receipts', Qs::hash($pr->id)) }}" class="btn-action btn-primary">{{ __('Download PDF') }}</a>
            @endif
        </div>
    @endif

    <div class="receipt-sheet">
        <div class="header">
            <div>
                <h1 class="school-name">{{ $s['system_name'] ?? Qs::getSystemName() }}</h1>
                <div class="muted">{{ $s['address'] ?? '' }}</div>
                <div class="muted">{{ $s['phone'] ?? '' }} {{ !empty($s['system_email']) ? '• ' . $s['system_email'] : '' }}</div>
            </div>
            <div class="text-right">
                <div style="font-size: 15px; font-weight: 700; color: #0f2942;">{{ __('OFFICIAL PAYMENT RECEIPT') }}</div>
                <div class="muted" style="margin: 4px 0;">
                    {{ __('Receipt No') }}: <strong>{{ optional($receipt)->receipt_no ?? $pr->ref_no }}</strong>
                </div>
                <span class="badge-paid">{{ __('PAID RECEIPT') }}</span>
            </div>
        </div>

        <table class="meta-grid">
            <tr>
                <td width="50%">
                    <div class="muted">{{ __('Student Name') }}</div>
                    <strong>{{ optional($sr->user)->name ?? optional($pr->student)->name ?? '-' }}</strong>
                    <div class="muted" style="margin-top: 4px;">
                        {{ __('ADM No') }}: <strong>{{ $sr->adm_no ?? '-' }}</strong> &bull;
                        {{ __('Class') }}: <strong>{{ optional($sr->my_class)->name ?? '-' }} {{ optional($sr->section)->name ?? '' }}</strong>
                    </div>
                </td>
                <td width="50%">
                    <div class="muted">{{ __('Transaction Details') }}</div>
                    <div>{{ __('Session') }}: <strong>{{ $pr->year }}</strong></div>
                    @if($pr->bs_year && $pr->bs_month)
                        <div>{{ __('BS Billing Period') }}: <strong>{{ $pr->bs_month_name }} {{ $pr->bs_year }} BS</strong></div>
                    @endif
                    <div>{{ __('Invoice Ref') }}: <strong>{{ $pr->ref_no }}</strong></div>
                </td>
            </tr>
        </table>

        <table class="items-table">
            <thead>
                <tr>
                    <th>{{ __('Date') }}</th>
                    <th>{{ __('Fee Description') }}</th>
                    <th>{{ __('Method') }}</th>
                    <th>{{ __('Reference') }}</th>
                    <th class="text-right">{{ __('Amount Paid') }}</th>
                    <th class="text-right">{{ __('Remaining Balance') }}</th>
                </tr>
            </thead>
            <tbody>
                @foreach($receipts as $rc)
                    @php
                        $rcDate = $rc->paid_at ?: $rc->created_at;
                    @endphp
                    <tr>
                        <td>{{ optional($rcDate)->format('Y-m-d H:i') }}</td>
                        <td>
                            <strong>{{ optional($payment)->title ?? __('Fee Payment') }}</strong>
                            @if(!empty($rc->remarks))
                                <div class="muted">{{ $rc->remarks }}</div>
                            @endif
                        </td>
                        <td>{{ $rc->payment_method ?: 'Cash' }}</td>
                        <td>{{ $rc->reference_no ?: '-' }}</td>
                        <td class="text-right"><strong>{{ \App\Helpers\NepaliHelper::formatNpr((float) $rc->amt_paid) }}</strong></td>
                        <td class="text-right">{{ \App\Helpers\NepaliHelper::formatNpr((float) $rc->balance) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        <table class="totals-box">
            <tr>
                <td>{{ __('Gross Fee Amount') }}</td>
                <td class="text-right">{{ \App\Helpers\NepaliHelper::formatNpr($pr->gross_amount) }}</td>
            </tr>
            @if((float) ($pr->discount_amt ?? 0) > 0)
                <tr>
                    <td>{{ __('Concession / Discount') }}</td>
                    <td class="text-right">- {{ \App\Helpers\NepaliHelper::formatNpr((float) $pr->discount_amt) }}</td>
                </tr>
            @endif
            <tr>
                <td>{{ __('Total Paid on Invoice') }}</td>
                <td class="text-right">{{ \App\Helpers\NepaliHelper::formatNpr((float) $pr->amt_paid) }}</td>
            </tr>
            <tr class="highlight">
                <td>{{ __('Current Remaining Due') }}</td>
                <td class="text-right">{{ \App\Helpers\NepaliHelper::formatNpr((float) $pr->balance) }}</td>
            </tr>
        </table>

        <div class="footer-note">
            <div>
                {{ __('Received By') }}: <strong>{{ optional(optional($receipt)->receiver)->name ?? __('Accounts Desk') }}</strong>
            </div>
            <div>
                {{ __('Generated on') }}: {{ now()->format('Y-m-d H:i') }}
            </div>
        </div>
    </div>
</body>
</html>
