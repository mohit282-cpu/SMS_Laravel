@extends('layouts.master')
@php
    $isParent = Qs::userIsParent();
    $portalTitle = $isParent ? __('Child Fee Ledger') : __('My Fee Dues & Receipts');
@endphp
@section('page_title', $portalTitle)
@section('content')

    <div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between mb-4 pb-3 border-bottom">
        <div>
            <div class="d-flex flex-wrap align-items-center mb-1" style="gap: 0.45rem;">
                <span class="badge badge-primary">
                    <i class="icon-cash2 mr-1" aria-hidden="true"></i>
                    {{ $isParent ? __('Parent Billing Portal') : __('Student Billing Portal') }}
                </span>
                <span class="badge badge-light border text-muted">
                    {{ optional($sr->my_class)->name ?? '-' }} {{ optional($sr->section)->name ?? '' }}
                </span>
                <span class="badge badge-light border text-muted">
                    {{ __('ADM') }}: <strong>{{ $sr->adm_no ?? '-' }}</strong>
                </span>
                <span class="badge badge-success" id="portal-sync-badge">
                    <i class="icon-sync mr-1" aria-hidden="true"></i> {{ __('Live Synced') }}
                </span>
            </div>
            <h2 class="font-weight-bold text-dark mb-0" style="font-size: 1.35rem;">
                {{ $portalTitle }} &bull; {{ optional($sr->user)->name ?? __('Student') }}
            </h2>
        </div>

        @if($isParent)
            <div class="mt-3 mt-md-0">
                <a href="{{ route('my_children.fees') }}" class="btn btn-sm btn-outline-secondary">
                    <i class="icon-users4 mr-1" aria-hidden="true"></i> {{ __('All Children Fees') }}
                </a>
            </div>
        @endif
    </div>

    {{-- Multi-Child Switcher for Parents --}}
    @if($isParent && isset($parentChildren) && $parentChildren->count() > 1)
        <div class="card shadow-sm border-0 mb-4">
            <div class="card-body py-2 px-3 d-flex flex-wrap align-items-center justify-content-between" style="gap: 0.5rem;">
                <span class="small font-weight-semibold text-muted">
                    <i class="icon-users4 mr-1" aria-hidden="true"></i> {{ __('Switch Child Ledger') }}:
                </span>
                <div class="d-flex flex-wrap" style="gap: 0.4rem;">
                    @foreach($parentChildren as $child)
                        <a href="{{ route('payments.invoice', [Qs::hash($child->user_id), $year ?: Qs::getCurrentSession()]) }}"
                           class="btn btn-sm {{ (int) $child->user_id === (int) $sr->user_id ? 'btn-primary font-weight-bold' : 'btn-light border' }}">
                            {{ optional($child->user)->name }}
                        </a>
                    @endforeach
                </div>
            </div>
        </div>
    @endif

    {{-- Summary KPI Cards --}}
    <div class="row mb-3">
        <div class="col-sm-6 col-xl-3">
            <div class="sms-stat-card">
                <div>
                    <div class="stat-number {{ $summary['remaining_due'] > 0 ? 'text-danger' : 'text-success' }}" id="portal-remaining-due" style="font-size: 1.45rem;">
                        {{ \App\Helpers\NepaliHelper::formatNpr($summary['remaining_due']) }}
                    </div>
                    <div class="stat-label">{{ __('Total Remaining Due') }}</div>
                </div>
                <div class="stat-icon-wrapper {{ $summary['remaining_due'] > 0 ? 'stat-icon-amber' : 'stat-icon-emerald' }}">
                    <i class="icon-wallet" aria-hidden="true"></i>
                </div>
            </div>
        </div>
        <div class="col-sm-6 col-xl-3">
            <div class="sms-stat-card">
                <div>
                    <div class="stat-number" id="portal-total-billed" style="font-size: 1.4rem;">{{ \App\Helpers\NepaliHelper::formatNpr($summary['total_billed']) }}</div>
                    <div class="stat-label">{{ __('Total Billed') }}</div>
                </div>
                <div class="stat-icon-wrapper stat-icon-navy"><i class="icon-calculator2" aria-hidden="true"></i></div>
            </div>
        </div>
        <div class="col-sm-6 col-xl-3">
            <div class="sms-stat-card">
                <div>
                    <div class="stat-number" id="portal-total-discount" style="font-size: 1.4rem;">{{ \App\Helpers\NepaliHelper::formatNpr($summary['total_discount']) }}</div>
                    <div class="stat-label">{{ __('Concession / Discount') }}</div>
                </div>
                <div class="stat-icon-wrapper stat-icon-blue"><i class="icon-percent" aria-hidden="true"></i></div>
            </div>
        </div>
        <div class="col-sm-6 col-xl-3">
            <div class="sms-stat-card">
                <div>
                    <div class="stat-number text-success" id="portal-total-paid" style="font-size: 1.4rem;">{{ \App\Helpers\NepaliHelper::formatNpr($summary['total_paid']) }}</div>
                    <div class="stat-label">{{ __('Total Paid') }}</div>
                </div>
                <div class="stat-icon-wrapper stat-icon-emerald"><i class="icon-cash3" aria-hidden="true"></i></div>
            </div>
        </div>
    </div>

    {{-- What is Currently to be Paid --}}
    <div class="card shadow-sm border-0 mb-4">
        <div class="card-header bg-white border-bottom d-flex align-items-center justify-content-between">
            <h5 class="card-title font-weight-bold mb-0">
                <i class="icon-hour-glass2 mr-2 text-warning" aria-hidden="true"></i>{{ __('Currently Payable Items') }}
            </h5>
            <span class="badge badge-warning" id="portal-payable-count">{{ $payable_items->count() }} {{ __('Pending') }}</span>
        </div>
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead class="thead-light">
                    <tr>
                        <th>{{ __('Ref') }}</th>
                        <th>{{ __('Fee Item') }}</th>
                        <th class="text-right">{{ __('Billed') }}</th>
                        <th class="text-right">{{ __('Discount') }}</th>
                        <th class="text-right">{{ __('Paid So Far') }}</th>
                        <th class="text-right">{{ __('Amount to Pay') }}</th>
                        <th>{{ __('Status') }}</th>
                    </tr>
                </thead>
                <tbody id="portal-payable-body">
                    @forelse($payable_items as $item)
                        <tr>
                            <td><span class="badge badge-light border">{{ $item['ref_no'] }}</span></td>
                            <td>
                                <div class="font-weight-semibold text-dark">{{ $item['title'] }}</div>
                                <div class="text-muted font-size-xs">
                                    {{ $item['year'] }}
                                    @if($item['bs_month_name']) &bull; {{ $item['bs_month_name'] }} {{ $item['bs_year'] }} @endif
                                    @if($item['due_date']) &bull; {{ __('Due') }}: {{ $item['due_date'] }} @endif
                                </div>
                            </td>
                            <td class="text-right">{{ \App\Helpers\NepaliHelper::formatNpr($item['gross_amount']) }}</td>
                            <td class="text-right text-muted">{{ \App\Helpers\NepaliHelper::formatNpr($item['discount_amt']) }}</td>
                            <td class="text-right text-success">{{ \App\Helpers\NepaliHelper::formatNpr($item['amt_paid']) }}</td>
                            <td class="text-right font-weight-bold text-danger">{{ \App\Helpers\NepaliHelper::formatNpr($item['remaining_due']) }}</td>
                            <td>
                                <span class="badge {{ $item['status'] === 'partial' ? 'badge-info' : 'badge-warning' }}">
                                    {{ $item['status'] === 'partial' ? __('Partial') : __('Unpaid') }}
                                </span>
                                <div class="text-muted font-size-xs mt-1">{{ __('Due / Pending at Accounts Desk') }}</div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center text-muted py-4">
                                <i class="icon-checkmark-circle text-success mr-1" aria-hidden="true"></i>
                                {{ __('All dues are cleared! Nothing is currently pending.') }}
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- Payment History & Paid Receipts --}}
    <div class="card shadow-sm border-0">
        <div class="card-header bg-white border-bottom d-flex align-items-center justify-content-between">
            <h5 class="card-title font-weight-bold mb-0">
                <i class="icon-file-check mr-2 text-success" aria-hidden="true"></i>{{ __('Payment History & Paid Receipts') }}
            </h5>
            <span class="badge badge-success" id="portal-receipts-count">{{ $paid_receipts->count() }} {{ __('Receipts') }}</span>
        </div>
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead class="thead-light">
                    <tr>
                        <th>{{ __('Receipt No') }}</th>
                        <th>{{ __('Payment Date') }}</th>
                        <th>{{ __('Fee Item') }}</th>
                        <th>{{ __('Method') }}</th>
                        <th>{{ __('Status') }}</th>
                        <th class="text-right">{{ __('Amount Paid') }}</th>
                        <th class="text-right">{{ __('Paid Receipt') }}</th>
                    </tr>
                </thead>
                <tbody id="portal-receipts-body">
                    @forelse($paid_receipts as $rc)
                        <tr>
                            <td><span class="badge badge-light border font-weight-bold">{{ $rc['receipt_no'] }}</span></td>
                            <td class="text-muted small">{{ $rc['paid_at'] }}</td>
                            <td class="font-weight-semibold text-dark">{{ $rc['fee_title'] }}</td>
                            <td><span class="badge badge-info">{{ $rc['payment_method'] }}</span></td>
                            <td><span class="badge badge-success">{{ $rc['status'] }}</span></td>
                            <td class="text-right font-weight-bold text-success">{{ \App\Helpers\NepaliHelper::formatNpr($rc['amt_paid']) }}</td>
                            <td class="text-right text-nowrap">
                                <a href="{{ $rc['view_url'] }}" target="_blank" class="btn btn-sm btn-outline-primary">
                                    <i class="icon-eye mr-1" aria-hidden="true"></i>{{ __('View Receipt') }}
                                </a>
                                <a href="{{ $rc['pdf_url'] }}" class="btn btn-sm btn-primary">
                                    <i class="icon-download4 mr-1" aria-hidden="true"></i>{{ __('Download PDF') }}
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center text-muted py-4">{{ __('No payment history or paid receipts available yet.') }}</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

@endsection

@section('scripts')
<script>
(function () {
    var snapshotUrl = @json(route('billing.ledger.snapshot', [Qs::hash($sr->user_id), $year]));
    var currentSyncVersion = @json($summary['sync_version']);

    function formatNpr(val) {
        var num = Number(val || 0);
        return 'Rs. ' + num.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    }

    function escapeHtml(str) {
        return String(str || '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    }

    function applySnapshot(data) {
        if (!data || !data.summary || data.sync_version === currentSyncVersion) {
            return;
        }
        currentSyncVersion = data.sync_version;
        var s = data.summary;

        $('#portal-remaining-due').text(formatNpr(s.remaining_due))
            .toggleClass('text-danger', s.remaining_due > 0)
            .toggleClass('text-success', s.remaining_due <= 0);
        $('#portal-total-billed').text(formatNpr(s.total_billed));
        $('#portal-total-discount').text(formatNpr(s.total_discount));
        $('#portal-total-paid').text(formatNpr(s.total_paid));
        $('#portal-payable-count').text(s.payable_count + ' {{ __("Pending") }}');
        $('#portal-receipts-count').text(s.receipts_count + ' {{ __("Receipts") }}');

        var payableHtml = '';
        if (data.payable_items && data.payable_items.length > 0) {
            data.payable_items.forEach(function (item) {
                var badgeClass = item.status === 'partial' ? 'badge-info' : 'badge-warning';
                var statusLabel = item.status === 'partial' ? '{{ __("Partial") }}' : '{{ __("Unpaid") }}';
                payableHtml += '<tr>'
                    + '<td><span class="badge badge-light border">' + escapeHtml(item.ref_no) + '</span></td>'
                    + '<td><div class="font-weight-semibold text-dark">' + escapeHtml(item.title) + '</div>'
                    + '<div class="text-muted font-size-xs">' + escapeHtml(item.year) + '</div></td>'
                    + '<td class="text-right">' + formatNpr(item.gross_amount) + '</td>'
                    + '<td class="text-right text-muted">' + formatNpr(item.discount_amt) + '</td>'
                    + '<td class="text-right text-success">' + formatNpr(item.amt_paid) + '</td>'
                    + '<td class="text-right font-weight-bold text-danger">' + formatNpr(item.remaining_due) + '</td>'
                    + '<td><span class="badge ' + badgeClass + '">' + statusLabel + '</span></td>'
                    + '</tr>';
            });
        } else {
            payableHtml = '<tr><td colspan="7" class="text-center text-muted py-4">{{ __("All dues are cleared! Nothing is currently pending.") }}</td></tr>';
        }
        $('#portal-payable-body').html(payableHtml);

        var receiptsHtml = '';
        if (data.paid_receipts && data.paid_receipts.length > 0) {
            data.paid_receipts.forEach(function (rc) {
                receiptsHtml += '<tr>'
                    + '<td><span class="badge badge-light border font-weight-bold">' + escapeHtml(rc.receipt_no) + '</span></td>'
                    + '<td class="text-muted small">' + escapeHtml(rc.paid_at) + '</td>'
                    + '<td class="font-weight-semibold text-dark">' + escapeHtml(rc.fee_title) + '</td>'
                    + '<td><span class="badge badge-info">' + escapeHtml(rc.payment_method) + '</span></td>'
                    + '<td><span class="badge badge-success">' + escapeHtml(rc.status) + '</span></td>'
                    + '<td class="text-right font-weight-bold text-success">' + formatNpr(rc.amt_paid) + '</td>'
                    + '<td class="text-right text-nowrap">'
                    + '<a href="' + escapeHtml(rc.view_url) + '" target="_blank" class="btn btn-sm btn-outline-primary mr-1"><i class="icon-eye mr-1"></i>{{ __("View Receipt") }}</a>'
                    + '<a href="' + escapeHtml(rc.pdf_url) + '" class="btn btn-sm btn-primary"><i class="icon-download4 mr-1"></i>{{ __("Download PDF") }}</a>'
                    + '</td></tr>';
            });
        } else {
            receiptsHtml = '<tr><td colspan="7" class="text-center text-muted py-4">{{ __("No payment history or paid receipts available yet.") }}</td></tr>';
        }
        $('#portal-receipts-body').html(receiptsHtml);
    }

    function pollSnapshot() {
        if (document.hidden) {
            return;
        }
        fetch(snapshotUrl, { headers: { 'Accept': 'application/json' }, credentials: 'same-origin' })
            .then(function (r) { return r.ok ? r.json() : null; })
            .then(applySnapshot)
            .catch(function () {});
    }

    setInterval(pollSnapshot, 5000);
    document.addEventListener('visibilitychange', function () {
        if (!document.hidden) {
            pollSnapshot();
        }
    });
})();
</script>
@endsection
