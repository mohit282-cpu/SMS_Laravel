@extends('layouts.master')
@section('page_title', __('Student Payments & Invoice Management'))
@section('content')

    <div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between mb-4 pb-3 border-bottom">
        <div>
            <span class="badge badge-primary mb-1">
                <i class="icon-cash2 mr-1" aria-hidden="true"></i> {{ __('Accounts Billing Desk') }}
            </span>
            <h2 class="font-weight-bold text-dark mb-0" style="font-size: 1.35rem;">
                {{ __('Student Payments & Invoice Management') }}
            </h2>
            <p class="text-muted small mb-0 mt-1">
                {{ __('Select a class to view student billing ledgers, edit fee items, record payments, and issue official receipts.') }}
            </p>
        </div>

        <div class="d-flex align-items-center flex-wrap mt-3 mt-md-0" style="gap: 0.5rem;">
            <a href="{{ route('payments.monthly_billing') }}" class="btn btn-sm btn-outline-primary">
                <i class="icon-calendar52 mr-1" aria-hidden="true"></i> {{ __('Monthly Billing (BS)') }}
            </a>
            <a href="{{ route('payments.index') }}" class="btn btn-sm btn-outline-secondary">
                <i class="icon-list mr-1" aria-hidden="true"></i> {{ __('Fee Structures') }}
            </a>
        </div>
    </div>

    <div class="card shadow-sm border-0 mb-4">
        <div class="card-header bg-white border-bottom">
            <h5 class="card-title font-weight-bold mb-0">
                <i class="icon-filter3 mr-2 text-primary" aria-hidden="true"></i>{{ __('Select Class for Fee Collection') }}
            </h5>
        </div>
        <div class="card-body">
            <div class="row align-items-end mb-3 pb-3 border-bottom">
                <div class="col-md-9 mb-2 mb-md-0">
                    <label for="quick-student-jump" class="font-weight-semibold small text-muted">{{ __('Quick Student Search (Any Class)') }}</label>
                    <select id="quick-student-jump" class="form-control" data-smart-search="student" data-placeholder="{{ __('Search student by name or ADM no to open ledger directly...') }}">
                        <option value="">{{ __('Type student name or ADM no...') }}</option>
                    </select>
                </div>
                <div class="col-md-3">
                    <button type="button" id="quick-student-go" class="btn btn-success btn-block font-weight-semibold" disabled>
                        <i class="icon-cash3 mr-1" aria-hidden="true"></i> {{ __('Open Ledger') }}
                    </button>
                </div>
            </div>

            <form method="post" action="{{ route('payments.select_class') }}" class="row align-items-end">
                @csrf
                <div class="col-md-6 mb-2 mb-md-0">
                    <label for="my_class_id" class="font-weight-semibold small text-muted">{{ __('Class') }}</label>
                    <select required id="my_class_id" name="my_class_id" class="form-control select">
                        <option value="">{{ __('Select Class') }}</option>
                        @foreach($my_classes as $c)
                            <option {{ ($selected && isset($my_class_id) && (int) $my_class_id === (int) $c->id) ? 'selected' : '' }} value="{{ $c->id }}">
                                {{ $c->name }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3">
                    <button type="submit" class="btn btn-primary btn-block font-weight-semibold">
                        <i class="icon-search4 mr-1" aria-hidden="true"></i> {{ __('Load Class Ledgers') }}
                    </button>
                </div>
            </form>
        </div>
    </div>

    @if($selected)
        <div class="card shadow-sm border-0">
            <div class="card-header bg-white border-bottom d-flex align-items-center justify-content-between">
                <h5 class="card-title font-weight-bold mb-0">
                    <i class="icon-users4 mr-2 text-primary" aria-hidden="true"></i>{{ __('Student Billing Ledgers') }}
                </h5>
                <span class="badge badge-light border">{{ $students->count() }} {{ __('Students') }}</span>
            </div>
            <div class="table-responsive">
                <table class="table table-hover mb-0 datatable-button-html5-columns">
                    <thead class="thead-light">
                        <tr>
                            <th>#</th>
                            <th>{{ __('Student Name') }}</th>
                            <th>{{ __('ADM No') }}</th>
                            <th>{{ __('Section') }}</th>
                            <th class="text-right">{{ __('Total Paid') }}</th>
                            <th class="text-right">{{ __('Remaining Due') }}</th>
                            <th class="text-right">{{ __('Action') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($students as $s)
                            @php
                                $bal = $balances->get($s->user_id);
                                $due = (float) ($bal->remaining_due ?? 0);
                                $paid = (float) ($bal->total_paid ?? 0);
                            @endphp
                            <tr>
                                <td>{{ $loop->iteration }}</td>
                                <td class="font-weight-semibold text-dark">{{ optional($s->user)->name }}</td>
                                <td><span class="badge badge-light border">{{ $s->adm_no }}</span></td>
                                <td>{{ optional($s->section)->name ?? '-' }}</td>
                                <td class="text-right text-success font-weight-semibold">{{ \App\Helpers\NepaliHelper::formatNpr($paid) }}</td>
                                <td class="text-right font-weight-bold {{ $due > 0 ? 'text-danger' : 'text-success' }}">
                                    {{ \App\Helpers\NepaliHelper::formatNpr($due) }}
                                </td>
                                <td class="text-right">
                                    <a href="{{ route('payments.invoice', [Qs::hash($s->user_id)]) }}" class="btn btn-sm btn-primary font-weight-semibold">
                                        <i class="icon-cash3 mr-1" aria-hidden="true"></i> {{ __('Open Billing Ledger') }}
                                    </a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif

@endsection

@section('scripts')
<script>
(function () {
    var ledgerUrlTemplate = @json(route('billing.ledger', '__ID__'));
    $('#quick-student-jump').on('change', function () {
        var val = $(this).val();
        $('#quick-student-go').prop('disabled', !val);
    });
    $('#quick-student-go').on('click', function () {
        var val = $('#quick-student-jump').val();
        if (val) {
            window.location.href = ledgerUrlTemplate.replace('__ID__', val);
        }
    });
})();
</script>
@endsection
