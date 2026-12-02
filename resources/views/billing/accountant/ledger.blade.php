@extends('layouts.master')
@section('page_title', __('Accountant Billing Ledger') . ' - ' . (optional($sr->user)->name ?? __('Student')))
@section('content')

    <div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between mb-4 pb-3 border-bottom">
        <div>
            <div class="d-flex flex-wrap align-items-center mb-1" style="gap: 0.45rem;">
                <span class="badge badge-primary">
                    <i class="icon-cash2 mr-1" aria-hidden="true"></i> {{ __('Accounts Billing Workbench') }}
                </span>
                <span class="badge badge-light border text-muted">
                    {{ optional($sr->my_class)->name ?? '-' }} {{ optional($sr->section)->name ?? '' }}
                </span>
                <span class="badge badge-light border text-muted">
                    {{ __('ADM') }}: <strong>{{ $sr->adm_no ?? '-' }}</strong>
                </span>
                <span class="badge badge-success" id="sync-status-badge" title="{{ __('Automatically syncs with Student & Parent portals') }}">
                    <i class="icon-sync mr-1" aria-hidden="true"></i> {{ __('Live Synced') }}
                </span>
            </div>
            <h2 class="font-weight-bold text-dark mb-0" style="font-size: 1.35rem;">
                {{ optional($sr->user)->name ?? __('Student') }} &bull; {{ __('Billing Ledger') }}
            </h2>
        </div>

        <div class="d-flex align-items-center flex-wrap mt-3 mt-md-0" style="gap: 0.5rem;">
            <button type="button" class="btn btn-sm btn-primary font-weight-semibold" data-toggle="modal" data-target="#assignFeeModal">
                <i class="icon-plus3 mr-1" aria-hidden="true"></i> {{ __('Add Fee Item') }}
            </button>
            <a href="{{ route('payments.manage', $sr->my_class_id) }}" class="btn btn-sm btn-outline-secondary">
                <i class="icon-arrow-left8 mr-1" aria-hidden="true"></i> {{ __('Class Ledgers') }}
            </a>
        </div>
    </div>

    {{-- Summary KPI Cards --}}
    <div class="row mb-3">
        <div class="col-sm-6 col-xl-3">
            <div class="sms-stat-card">
                <div>
                    <div class="stat-number" id="kpi-total-billed" style="font-size: 1.4rem;">{{ \App\Helpers\NepaliHelper::formatNpr($summary['total_billed']) }}</div>
                    <div class="stat-label">{{ __('Total Billed') }}</div>
                </div>
                <div class="stat-icon-wrapper stat-icon-navy"><i class="icon-calculator2" aria-hidden="true"></i></div>
            </div>
        </div>
        <div class="col-sm-6 col-xl-3">
            <div class="sms-stat-card">
                <div>
                    <div class="stat-number" id="kpi-total-discount" style="font-size: 1.4rem;">{{ \App\Helpers\NepaliHelper::formatNpr($summary['total_discount']) }}</div>
                    <div class="stat-label">{{ __('Concession / Discount') }}</div>
                </div>
                <div class="stat-icon-wrapper stat-icon-blue"><i class="icon-percent" aria-hidden="true"></i></div>
            </div>
        </div>
        <div class="col-sm-6 col-xl-3">
            <div class="sms-stat-card">
                <div>
                    <div class="stat-number text-success" id="kpi-total-paid" style="font-size: 1.4rem;">{{ \App\Helpers\NepaliHelper::formatNpr($summary['total_paid']) }}</div>
                    <div class="stat-label">{{ __('Total Paid') }}</div>
                </div>
                <div class="stat-icon-wrapper stat-icon-emerald"><i class="icon-cash3" aria-hidden="true"></i></div>
            </div>
        </div>
        <div class="col-sm-6 col-xl-3">
            <div class="sms-stat-card">
                <div>
                    <div class="stat-number {{ $summary['remaining_due'] > 0 ? 'text-danger' : 'text-success' }}" id="kpi-remaining-due" style="font-size: 1.4rem;">
                        {{ \App\Helpers\NepaliHelper::formatNpr($summary['remaining_due']) }}
                    </div>
                    <div class="stat-label">{{ __('Remaining Due') }}</div>
                </div>
                <div class="stat-icon-wrapper {{ $summary['remaining_due'] > 0 ? 'stat-icon-amber' : 'stat-icon-emerald' }}">
                    <i class="icon-wallet" aria-hidden="true"></i>
                </div>
            </div>
        </div>
    </div>

    {{-- Payable Items (Pending & Partial) --}}
    <div class="card shadow-sm border-0 mb-4">
        <div class="card-header bg-white border-bottom d-flex align-items-center justify-content-between">
            <h5 class="card-title font-weight-bold mb-0">
                <i class="icon-hour-glass2 mr-2 text-warning" aria-hidden="true"></i>{{ __('Items Payable (Pending & Partial)') }}
            </h5>
            <span class="badge badge-warning" id="badge-payable-count">{{ $payable_items->count() }} {{ __('Open') }}</span>
        </div>
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead class="thead-light">
                    <tr>
                        <th>{{ __('Ref') }}</th>
                        <th>{{ __('Fee Item') }}</th>
                        <th class="text-right">{{ __('Billed') }}</th>
                        <th class="text-right">{{ __('Discount') }}</th>
                        <th class="text-right">{{ __('Paid') }}</th>
                        <th class="text-right">{{ __('Remaining Due') }}</th>
                        <th>{{ __('Status') }}</th>
                        <th class="text-right">{{ __('Actions') }}</th>
                    </tr>
                </thead>
                <tbody id="payable-items-body">
                    @forelse($payable_items as $item)
                        <tr>
                            <td><span class="badge badge-light border">{{ $item['ref_no'] }}</span></td>
                            <td>
                                <div class="font-weight-semibold text-dark">{{ $item['title'] }}</div>
                                <div class="text-muted font-size-xs">
                                    {{ $item['year'] }}
                                    @if($item['bs_month_name']) &bull; {{ $item['bs_month_name'] }} {{ $item['bs_year'] }} @endif
                                    @if($item['remarks']) &bull; {{ $item['remarks'] }} @endif
                                </div>
                            </td>
                            <td class="text-right">{{ \App\Helpers\NepaliHelper::formatNpr($item['gross_amount']) }}</td>
                            <td class="text-right text-muted">{{ \App\Helpers\NepaliHelper::formatNpr($item['discount_amt']) }}</td>
                            <td class="text-right text-success">{{ \App\Helpers\NepaliHelper::formatNpr($item['amt_paid']) }}</td>
                            <td class="text-right font-weight-bold text-danger">{{ \App\Helpers\NepaliHelper::formatNpr($item['remaining_due']) }}</td>
                            <td>
                                <span class="badge {{ $item['status'] === 'partial' ? 'badge-info' : 'badge-warning' }}">
                                    {{ ucfirst($item['status']) }}
                                </span>
                            </td>
                            <td class="text-right text-nowrap">
                                <button type="button"
                                    class="btn btn-sm btn-success font-weight-semibold js-open-pay-modal"
                                    data-record-id="{{ $item['hash'] }}"
                                    data-title="{{ $item['title'] }}"
                                    data-remaining="{{ $item['remaining_due'] }}">
                                    <i class="icon-cash3 mr-1" aria-hidden="true"></i>{{ __('Record Payment') }}
                                </button>
                                <button type="button"
                                    class="btn btn-sm btn-outline-primary js-open-edit-modal"
                                    data-record-id="{{ $item['hash'] }}"
                                    data-title="{{ $item['title'] }}"
                                    data-gross="{{ $item['gross_amount'] }}"
                                    data-override="{{ $item['amount_override'] }}"
                                    data-discount="{{ $item['discount_amt'] }}"
                                    data-waiver="{{ $item['waiver_reason'] }}"
                                    data-due-date="{{ $item['due_date'] }}"
                                    data-remarks="{{ $item['remarks'] }}">
                                    <i class="icon-pencil7" aria-hidden="true"></i> {{ __('Edit') }}
                                </button>
                                @if($isSuperAdmin)
                                    <form method="post" action="{{ route('payments.reset_record', $item['hash']) }}" class="d-inline" onsubmit="return confirm('{{ __('Reverse all payments on this entry?') }}')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-outline-danger font-weight-semibold" title="{{ __('Reverse / Reset Payment') }}">
                                            <i class="icon-undo mr-1" aria-hidden="true"></i>{{ __('Reverse') }}
                                        </button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="text-center text-muted py-4">
                                <i class="icon-checkmark-circle text-success mr-1" aria-hidden="true"></i>
                                {{ __('No pending dues. All assigned fee items are settled.') }}
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- Paid Receipts & Payment History --}}
    <div class="card shadow-sm border-0 mb-4">
        <div class="card-header bg-white border-bottom d-flex align-items-center justify-content-between">
            <h5 class="card-title font-weight-bold mb-0">
                <i class="icon-file-check mr-2 text-success" aria-hidden="true"></i>{{ __('Payment History & Issued Paid Receipts') }}
            </h5>
            <span class="badge badge-success" id="badge-receipts-count">{{ $paid_receipts->count() }} {{ __('Receipts') }}</span>
        </div>
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead class="thead-light">
                    <tr>
                        <th>{{ __('Receipt No') }}</th>
                        <th>{{ __('Date') }}</th>
                        <th>{{ __('Fee Item') }}</th>
                        <th>{{ __('Method') }}</th>
                        <th>{{ __('Reference') }}</th>
                        <th class="text-right">{{ __('Amount Paid') }}</th>
                        <th class="text-right">{{ __('Balance After') }}</th>
                        <th class="text-right">{{ __('Receipt') }}</th>
                    </tr>
                </thead>
                <tbody id="paid-receipts-body">
                    @forelse($paid_receipts as $rc)
                        <tr>
                            <td><span class="badge badge-light border font-weight-bold">{{ $rc['receipt_no'] }}</span></td>
                            <td class="text-muted small">{{ $rc['paid_at'] }}</td>
                            <td class="font-weight-semibold text-dark">{{ $rc['fee_title'] }}</td>
                            <td><span class="badge badge-info">{{ $rc['payment_method'] }}</span></td>
                            <td class="text-muted small">{{ $rc['reference_no'] ?: '-' }}</td>
                            <td class="text-right font-weight-bold text-success">{{ \App\Helpers\NepaliHelper::formatNpr($rc['amt_paid']) }}</td>
                            <td class="text-right">{{ \App\Helpers\NepaliHelper::formatNpr($rc['balance_after']) }}</td>
                            <td class="text-right text-nowrap">
                                <a href="{{ $rc['view_url'] }}" target="_blank" class="btn btn-sm btn-outline-primary">
                                    <i class="icon-eye mr-1" aria-hidden="true"></i>{{ __('View') }}
                                </a>
                                <a href="{{ $rc['pdf_url'] }}" class="btn btn-sm btn-primary">
                                    <i class="icon-download4 mr-1" aria-hidden="true"></i>{{ __('PDF') }}
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="text-center text-muted py-4">{{ __('No payments or receipts recorded yet.') }}</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- Cleared Items --}}
    <div class="card shadow-sm border-0">
        <div class="card-header bg-white border-bottom d-flex align-items-center justify-content-between">
            <h5 class="card-title font-weight-bold mb-0">
                <i class="icon-checkmark4 mr-2 text-success" aria-hidden="true"></i>{{ __('Settled / Cleared Fee Items') }}
            </h5>
            <span class="badge badge-light border" id="badge-cleared-count">{{ $cleared_items->count() }} {{ __('Cleared') }}</span>
        </div>
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead class="thead-light">
                    <tr>
                        <th>{{ __('Ref') }}</th>
                        <th>{{ __('Fee Item') }}</th>
                        <th class="text-right">{{ __('Net Payable') }}</th>
                        <th class="text-right">{{ __('Total Paid') }}</th>
                        <th>{{ __('Status') }}</th>
                        <th class="text-right">{{ __('Actions') }}</th>
                    </tr>
                </thead>
                <tbody id="cleared-items-body">
                    @forelse($cleared_items as $item)
                        <tr>
                            <td><span class="badge badge-light border">{{ $item['ref_no'] }}</span></td>
                            <td class="font-weight-semibold">{{ $item['title'] }}</td>
                            <td class="text-right">{{ \App\Helpers\NepaliHelper::formatNpr($item['net_amount']) }}</td>
                            <td class="text-right text-success font-weight-semibold">{{ \App\Helpers\NepaliHelper::formatNpr($item['amt_paid']) }}</td>
                            <td><span class="badge badge-success">{{ __('Paid') }}</span></td>
                            <td class="text-right">
                                <a href="{{ route('payments.receipts', $item['hash']) }}" target="_blank" class="btn btn-sm btn-outline-success">
                                    <i class="icon-printer mr-1" aria-hidden="true"></i>{{ __('Receipts') }}
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center text-muted py-3">{{ __('No cleared fee items yet.') }}</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- Assign Fee Modal --}}
    <div class="modal fade" id="assignFeeModal" tabindex="-1" role="dialog" aria-hidden="true">
        <div class="modal-dialog" role="document">
            <form method="post" action="{{ route('billing.accountant.assign_fee', Qs::hash($sr->user_id)) }}" class="modal-content">
                @csrf
                <div class="modal-header">
                    <h5 class="modal-title font-weight-bold">{{ __('Add Fee Item to Student Ledger') }}</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="{{ __('Close') }}"><span>&times;</span></button>
                </div>
                <div class="modal-body">
                    <div class="form-group">
                        <label class="font-weight-semibold">{{ __('Fee Structure') }}</label>
                        <select name="payment_id" class="form-control" required>
                            <option value="">{{ __('Select Fee Item') }}</option>
                            @foreach($available_fee_structures as $fee)
                                <option value="{{ $fee->id }}">{{ $fee->title }} ({{ \App\Helpers\NepaliHelper::formatNpr((float) $fee->amount) }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="row">
                        <div class="col-md-6 form-group">
                            <label class="font-weight-semibold">{{ __('Custom Amount Override (Optional)') }}</label>
                            <input type="number" step="0.01" min="0" name="amount_override" class="form-control" placeholder="{{ __('Leave blank for default') }}">
                        </div>
                        <div class="col-md-6 form-group">
                            <label class="font-weight-semibold">{{ __('Discount / Concession') }}</label>
                            <input type="number" step="0.01" min="0" name="discount_amt" class="form-control" value="0">
                        </div>
                    </div>
                    <div class="form-group">
                        <label class="font-weight-semibold">{{ __('Waiver / Adjustment Reason') }}</label>
                        <input type="text" name="waiver_reason" class="form-control" maxlength="255">
                    </div>
                    <div class="form-group mb-0">
                        <label class="font-weight-semibold">{{ __('Remarks') }}</label>
                        <textarea name="remarks" class="form-control" rows="2" maxlength="500"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-dismiss="modal">{{ __('Cancel') }}</button>
                    <button type="submit" class="btn btn-primary font-weight-semibold">{{ __('Add to Ledger') }}</button>
                </div>
            </form>
        </div>
    </div>

    {{-- Edit Billing Entry Modal --}}
    <div class="modal fade" id="editEntryModal" tabindex="-1" role="dialog" aria-hidden="true">
        <div class="modal-dialog" role="document">
            <form method="post" id="edit-entry-form" action="#" class="modal-content">
                @csrf
                @method('PATCH')
                <div class="modal-header">
                    <h5 class="modal-title font-weight-bold">{{ __('Edit Billing Entry') }}: <span id="edit-entry-title"></span></h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="{{ __('Close') }}"><span>&times;</span></button>
                </div>
                <div class="modal-body">
                    <div class="row">
                        <div class="col-md-6 form-group">
                            <label class="font-weight-semibold">{{ __('Billed Amount Override') }}</label>
                            <input type="number" step="0.01" min="0" name="amount_override" id="edit-amount-override" class="form-control">
                        </div>
                        <div class="col-md-6 form-group">
                            <label class="font-weight-semibold">{{ __('Discount / Concession') }}</label>
                            <input type="number" step="0.01" min="0" name="discount_amt" id="edit-discount-amt" class="form-control" required>
                        </div>
                    </div>
                    <div class="form-group">
                        <label class="font-weight-semibold">{{ __('Waiver / Adjustment Reason') }}</label>
                        <input type="text" name="waiver_reason" id="edit-waiver-reason" class="form-control" maxlength="255">
                    </div>
                    <div class="form-group">
                        <label class="font-weight-semibold">{{ __('Due Date') }}</label>
                        <input type="date" name="due_date" id="edit-due-date" class="form-control">
                    </div>
                    <div class="form-group mb-0">
                        <label class="font-weight-semibold">{{ __('Remarks') }}</label>
                        <textarea name="remarks" id="edit-remarks" class="form-control" rows="2" maxlength="500"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-dismiss="modal">{{ __('Cancel') }}</button>
                    <button type="submit" class="btn btn-primary font-weight-semibold">{{ __('Save & Recalculate Due') }}</button>
                </div>
            </form>
        </div>
    </div>

    {{-- Record Payment Modal --}}
    <div class="modal fade" id="recordPaymentModal" tabindex="-1" role="dialog" aria-hidden="true">
        <div class="modal-dialog" role="document">
            <form method="post" id="record-payment-form" action="#" class="modal-content">
                @csrf
                <input type="hidden" name="idempotency_key" id="pay-idempotency-key">
                <div class="modal-header">
                    <h5 class="modal-title font-weight-bold">{{ __('Record Payment') }}: <span id="pay-entry-title"></span></h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="{{ __('Close') }}"><span>&times;</span></button>
                </div>
                <div class="modal-body">
                    <div class="alert alert-danger d-none" id="pay-modal-error"></div>
                    <div class="row">
                        <div class="col-md-6 form-group">
                            <label class="font-weight-semibold">{{ __('Amount Paid (NPR)') }} <span class="text-danger">*</span></label>
                            <input type="number" step="0.01" min="0.01" name="amt_paid" id="pay-amt-input" class="form-control" required>
                            <small class="text-muted">{{ __('Max remaining') }}: <strong id="pay-max-remaining">0.00</strong></small>
                        </div>
                        <div class="col-md-6 form-group">
                            <label class="font-weight-semibold">{{ __('Payment Method') }}</label>
                            <select name="payment_method" id="pay-method-select" class="form-control">
                                @foreach($paymentMethods as $method)
                                    <option value="{{ $method }}">{{ $method }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6 form-group">
                            <label class="font-weight-semibold">{{ __('Reference / Transaction No') }}</label>
                            <input type="text" name="reference_no" id="pay-reference-no" class="form-control" maxlength="100">
                        </div>
                        <div class="col-md-6 form-group">
                            <label class="font-weight-semibold">{{ __('Payment Date') }}</label>
                            <input type="date" name="payment_date" id="pay-date-input" class="form-control" value="{{ date('Y-m-d') }}">
                        </div>
                    </div>
                    <div class="form-group mb-0">
                        <label class="font-weight-semibold">{{ __('Receipt Remarks') }}</label>
                        <textarea name="remarks" id="pay-remarks" class="form-control" rows="2" maxlength="500"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-dismiss="modal">{{ __('Cancel') }}</button>
                    <button type="submit" class="btn btn-success font-weight-semibold" id="pay-submit-btn">
                        <i class="icon-checkmark3 mr-1" aria-hidden="true"></i>{{ __('Confirm Payment & Issue Receipt') }}
                    </button>
                </div>
            </form>
        </div>
    </div>

@endsection

@section('scripts')
<script>
(function () {
    var editUrlTemplate = @json(route('billing.accountant.update_entry', '__ID__'));
    var payUrlTemplate = @json(route('billing.accountant.record_payment', '__ID__'));
    var snapshotUrl = @json(route('billing.ledger.snapshot', [Qs::hash($sr->user_id), $year]));
    var currentSyncVersion = @json($summary['sync_version']);

    $(document).on('click', '.js-open-edit-modal', function () {
        var btn = $(this);
        $('#edit-entry-title').text(btn.data('title'));
        $('#edit-entry-form').attr('action', editUrlTemplate.replace('__ID__', btn.data('record-id')));
        $('#edit-amount-override').val(btn.data('override') !== '' && btn.data('override') !== null ? btn.data('override') : btn.data('gross'));
        $('#edit-discount-amt').val(btn.data('discount'));
        $('#edit-waiver-reason').val(btn.data('waiver') || '');
        $('#edit-due-date').val(btn.data('due-date') || '');
        $('#edit-remarks').val(btn.data('remarks') || '');
        $('#editEntryModal').modal('show');
    });

    $(document).on('click', '.js-open-pay-modal', function () {
        var btn = $(this);
        var remaining = parseFloat(btn.data('remaining') || 0).toFixed(2);
        $('#pay-modal-error').addClass('d-none').text('');
        $('#pay-entry-title').text(btn.data('title'));
        $('#record-payment-form').attr('action', payUrlTemplate.replace('__ID__', btn.data('record-id')));
        $('#pay-amt-input').val(remaining).attr('max', remaining);
        $('#pay-max-remaining').text('Rs. ' + remaining);
        $('#pay-idempotency-key').val('pay_' + Date.now() + '_' + Math.random().toString(36).slice(2, 10));
        $('#recordPaymentModal').modal('show');
    });

    $('#record-payment-form').on('submit', function (e) {
        e.preventDefault();
        var form = $(this);
        var submitBtn = $('#pay-submit-btn');
        submitBtn.prop('disabled', true);
        $('#pay-modal-error').addClass('d-none').text('');

        $.ajax({
            url: form.attr('action'),
            method: 'POST',
            data: form.serialize(),
            headers: { 'Accept': 'application/json' },
            success: function () {
                window.location.reload();
            },
            error: function (xhr) {
                var msg = (xhr.responseJSON && xhr.responseJSON.msg) ? xhr.responseJSON.msg : '{{ __("Unable to record payment.") }}';
                $('#pay-modal-error').removeClass('d-none').text(msg);
                submitBtn.prop('disabled', false);
            }
        });
    });

    setInterval(function () {
        if (document.hidden || $('.modal.show').length > 0) {
            return;
        }
        fetch(snapshotUrl, { headers: { 'Accept': 'application/json' }, credentials: 'same-origin' })
            .then(function (r) { return r.ok ? r.json() : null; })
            .then(function (data) {
                if (data && data.sync_version && data.sync_version !== currentSyncVersion) {
                    window.location.reload();
                }
            })
            .catch(function () {});
    }, 6000);
})();
</script>
@endsection
