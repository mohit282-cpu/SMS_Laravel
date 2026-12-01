@extends('layouts.master')
@php
    $isCashier = $isCashier ?? Qs::userIsTeamAccount();
    $isSuperAdmin = $isSuperAdmin ?? Qs::userIsSuperAdmin();
    $pageHeading = $isCashier
        ? __('Manage Payment Records')
        : (Qs::userIsParent() ? __('Child Fee Ledger') : __('My Fee Dues & Receipts'));
    $totalBilled = $summary['billed'] ?? 0;
    $totalDiscount = $summary['discount'] ?? 0;
    $totalPaid = $summary['paid'] ?? 0;
    $totalBalance = $summary['balance'] ?? 0;
@endphp
@section('page_title', $pageHeading)
@section('content')

    {{-- Header --}}
    <div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between mb-4 pb-3 border-bottom">
        <div>
            <div class="d-flex flex-wrap align-items-center mb-1" style="gap: 0.45rem;">
                <span class="badge badge-primary">
                    <i class="icon-cash2 mr-1" aria-hidden="true"></i>
                    {{ $isCashier ? __('Accounts Fee Desk') : (Qs::userIsParent() ? __('Parent Fee Portal') : __('Student Fee Portal')) }}
                </span>
                <span class="badge badge-light border text-muted">
                    <i class="icon-graduation2 mr-1" aria-hidden="true"></i>
                    {{ optional($sr->my_class)->name ?? '-' }} {{ optional($sr->section)->name ?? '' }}
                </span>
                <span class="badge badge-light border text-muted">
                    {{ __('ADM') }}: <strong>{{ $sr->adm_no ?? '-' }}</strong>
                </span>
                @if(!empty($year))
                    <span class="badge badge-light border text-muted">{{ __('Session') }}: <strong>{{ $year }}</strong></span>
                @endif
            </div>
            <h2 class="font-weight-bold text-dark mb-0" style="font-size: 1.35rem;">
                {{ $pageHeading }} &bull; {{ optional($sr->user)->name ?? __('Student') }}
            </h2>
        </div>

        <div class="d-flex align-items-center flex-wrap mt-3 mt-md-0" style="gap: 0.5rem;">
            @if($isCashier)
                <a href="{{ route('payments.manage', $sr->my_class_id) }}" class="btn btn-sm btn-outline-secondary">
                    <i class="icon-arrow-left8 mr-1" aria-hidden="true"></i> {{ __('Class Fee Collection') }}
                </a>
                <a href="{{ route('payments.monthly_billing') }}" class="btn btn-sm btn-outline-primary">
                    <i class="icon-calendar52 mr-1" aria-hidden="true"></i> {{ __('Monthly Invoicing') }}
                </a>
            @elseif(Qs::userIsParent())
                <a href="{{ route('my_children.fees') }}" class="btn btn-sm btn-outline-secondary">
                    <i class="icon-users4 mr-1" aria-hidden="true"></i> {{ __('All Children Fees') }}
                </a>
            @endif
        </div>
    </div>

    {{-- Multi-Child Switcher for Parents --}}
    @if(!$isCashier && Qs::userIsParent() && isset($parentChildren) && $parentChildren->count() > 1)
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
    <div class="row mb-2">
        <div class="col-sm-6 col-xl-3">
            <div class="sms-stat-card">
                <div>
                    <div class="stat-number" style="font-size: 1.45rem;">{{ \App\Helpers\NepaliHelper::formatNpr($totalBilled) }}</div>
                    <div class="stat-label">{{ __('Total Billed') }}</div>
                </div>
                <div class="stat-icon-wrapper stat-icon-navy">
                    <i class="icon-calculator2" aria-hidden="true"></i>
                </div>
            </div>
        </div>

        <div class="col-sm-6 col-xl-3">
            <div class="sms-stat-card">
                <div>
                    <div class="stat-number" style="font-size: 1.45rem;">{{ \App\Helpers\NepaliHelper::formatNpr($totalDiscount) }}</div>
                    <div class="stat-label">{{ __('Concession / Discount') }}</div>
                </div>
                <div class="stat-icon-wrapper stat-icon-blue">
                    <i class="icon-percent" aria-hidden="true"></i>
                </div>
            </div>
        </div>

        <div class="col-sm-6 col-xl-3">
            <div class="sms-stat-card">
                <div>
                    <div class="stat-number text-success" style="font-size: 1.45rem;">{{ \App\Helpers\NepaliHelper::formatNpr($totalPaid) }}</div>
                    <div class="stat-label">{{ __('Total Paid') }}</div>
                </div>
                <div class="stat-icon-wrapper stat-icon-emerald">
                    <i class="icon-cash3" aria-hidden="true"></i>
                </div>
            </div>
        </div>

        <div class="col-sm-6 col-xl-3">
            <div class="sms-stat-card">
                <div>
                    <div class="stat-number {{ $totalBalance > 0 ? 'text-danger' : 'text-success' }}" style="font-size: 1.45rem;">
                        {{ \App\Helpers\NepaliHelper::formatNpr($totalBalance) }}
                    </div>
                    <div class="stat-label">{{ __('Outstanding Balance') }}</div>
                </div>
                <div class="stat-icon-wrapper {{ $totalBalance > 0 ? 'stat-icon-rose' : 'stat-icon-emerald' }}">
                    <i class="{{ $totalBalance > 0 ? 'icon-warning' : 'icon-checkmark3' }}" aria-hidden="true"></i>
                </div>
            </div>
        </div>
    </div>

    {{-- Invoice Ledger Card --}}
    <div class="card shadow-sm border-0">
        <div class="card-header bg-white py-3 border-bottom d-flex flex-wrap align-items-center justify-content-between">
            <h5 class="font-weight-bold mb-0 text-dark">
                <i class="icon-file-text2 mr-2 text-primary" aria-hidden="true"></i>
                {{ $isCashier ? __('Student Invoice Ledger') : __('Fee Breakdown & Official Receipts') }}
            </h5>
            @if(!$isCashier)
                <span class="badge badge-light border text-muted">
                    <i class="icon-info22 mr-1" aria-hidden="true"></i> {{ __('Read-Only Statement &bull; Pay at Accounts Desk') }}
                </span>
            @endif
        </div>

        <div class="card-body">
            <ul class="nav nav-tabs nav-tabs-highlight" role="tablist">
                <li class="nav-item">
                    <a href="#all-uc" class="nav-link active font-weight-semibold" data-toggle="tab">
                        {{ __('Due / Incomplete') }}
                        <span class="badge badge-warning ml-1">{{ $uncleared->count() }}</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a href="#all-cl" class="nav-link font-weight-semibold" data-toggle="tab">
                        {{ __('Paid / Cleared') }}
                        <span class="badge badge-success ml-1">{{ $cleared->count() }}</span>
                    </a>
                </li>
            </ul>

            <div class="tab-content pt-3">
                {{-- Due / Incomplete Tab --}}
                <div class="tab-pane fade show active" id="all-uc" role="tabpanel">
                    @if($uncleared->isEmpty())
                        <div class="text-center py-5">
                            <i class="icon-checkmark3 icon-3x text-success mb-2 d-block" aria-hidden="true"></i>
                            <h5 class="font-weight-bold text-dark mb-1">{{ __('All Fee Invoices Settled') }}</h5>
                            <p class="text-muted small mb-0">{{ __('There are no pending fee dues for this student in the selected scope.') }}</p>
                        </div>
                    @else
                        <div class="table-responsive">
                            <table class="table table-hover table-striped datatable-button-html5-columns">
                                <thead class="bg-light">
                                <tr>
                                    <th>#</th>
                                    <th>{{ __('Fee Title') }}</th>
                                    <th>{{ __('Period') }}</th>
                                    <th>{{ __('Ref No') }}</th>
                                    <th>{{ __('Base Amount') }}</th>
                                    <th>{{ __('Discount') }}</th>
                                    <th>{{ __('Paid') }}</th>
                                    <th>{{ __('Due Balance') }}</th>
                                    <th>{{ __('Status') }}</th>
                                    <th>{{ __('Due Date') }}</th>
                                    @if($isCashier)
                                        <th style="min-width: 190px;">{{ __('Collect Payment') }}</th>
                                    @endif
                                    <th class="text-center">{{ $isCashier ? __('Action') : __('Receipt') }}</th>
                                </tr>
                                </thead>
                                <tbody>
                                @foreach($uncleared as $uc)
                                    @php
                                        $amtPaid = (float) ($uc->amt_paid ?? 0);
                                        $balance = (float) ($uc->balance ?? 0);
                                        $discount = (float) ($uc->discount_amt ?? 0);
                                        $baseAmt = (float) optional($uc->payment)->amount;
                                        $isPartial = $amtPaid > 0 && $balance > 0;
                                    @endphp
                                    <tr>
                                        <td>{{ $loop->iteration }}</td>
                                        <td>
                                            <strong class="text-dark">{{ optional($uc->payment)->title ?? __('Fee') }}</strong>
                                        </td>
                                        <td>
                                            @if($uc->bs_month)
                                                <span class="badge badge-light border">{{ $uc->bs_month_name }} {{ $uc->bs_year }} BS</span>
                                            @else
                                                <span class="text-muted small">{{ optional($uc->payment)->year ?? $uc->year }}</span>
                                            @endif
                                        </td>
                                        <td><span class="badge badge-light font-weight-bold">{{ $uc->ref_no }}</span></td>
                                        <td class="font-weight-semibold">{{ \App\Helpers\NepaliHelper::formatNpr($baseAmt) }}</td>
                                        <td class="text-muted">{{ \App\Helpers\NepaliHelper::formatNpr($discount) }}</td>
                                        <td class="text-primary font-weight-semibold" id="amt_paid-{{ Qs::hash($uc->id) }}">
                                            {{ \App\Helpers\NepaliHelper::formatNpr($amtPaid) }}
                                        </td>
                                        <td class="text-danger font-weight-bold" id="bal-{{ Qs::hash($uc->id) }}">
                                            {{ \App\Helpers\NepaliHelper::formatNpr($balance) }}
                                        </td>
                                        <td>
                                            @if($isPartial)
                                                <span class="badge badge-info">{{ __('Partial') }}</span>
                                            @else
                                                <span class="badge badge-warning">{{ __('Unpaid') }}</span>
                                            @endif
                                        </td>
                                        <td class="small text-muted">
                                            {{ $uc->due_date ? \App\Helpers\NepaliHelper::formatDisplayDate($uc->due_date) : ($uc->due_date_bs ? $uc->due_date_bs . ' BS' : '-') }}
                                        </td>

                                        @if($isCashier)
                                            <td>
                                                <form id="{{ Qs::hash($uc->id) }}" method="post" class="ajax-pay" action="{{ route('payments.pay_now', Qs::hash($uc->id)) }}">
                                                    @csrf
                                                    <div class="input-group input-group-sm">
                                                        <input min="1" max="{{ $balance }}" step="0.01" id="val-{{ Qs::hash($uc->id) }}" class="form-control" required placeholder="{{ __('Amount') }}" name="amt_paid" type="number" value="{{ $balance }}">
                                                        <div class="input-group-append">
                                                            <button data-text="{{ __('Pay') }}" class="btn btn-success font-weight-semibold" type="submit">
                                                                {{ __('Pay') }} <i class="icon-paperplane ml-1" aria-hidden="true"></i>
                                                            </button>
                                                        </div>
                                                    </div>
                                                </form>
                                            </td>
                                        @endif

                                        <td class="text-center">
                                            @if($isCashier)
                                                <div class="list-icons">
                                                    <div class="dropdown">
                                                        <a href="#" class="list-icons-item" data-toggle="dropdown" aria-label="{{ __('Options') }}">
                                                            <i class="icon-menu9"></i>
                                                        </a>
                                                        <div class="dropdown-menu dropdown-menu-right">
                                                            @if($amtPaid > 0)
                                                                <a target="_blank" href="{{ route('payments.receipts', Qs::hash($uc->id)) }}" class="dropdown-item">
                                                                    <i class="icon-printer mr-2" aria-hidden="true"></i> {{ __('Print Receipt') }}
                                                                </a>
                                                                <a href="{{ route('payments.pdf_receipts', Qs::hash($uc->id)) }}" class="dropdown-item">
                                                                    <i class="icon-file-pdf mr-2" aria-hidden="true"></i> {{ __('Download PDF') }}
                                                                </a>
                                                            @else
                                                                <span class="dropdown-item-text text-muted small">{{ __('No payment recorded yet') }}</span>
                                                            @endif

                                                            @if($isSuperAdmin)
                                                                <div class="dropdown-divider"></div>
                                                                <a id="{{ Qs::hash($uc->id) }}" onclick="confirmReset(this.id)" href="#" class="dropdown-item text-danger">
                                                                    <i class="icon-reset mr-2" aria-hidden="true"></i> {{ __('Reset Payment') }}
                                                                </a>
                                                                <form method="post" id="item-reset-{{ Qs::hash($uc->id) }}" action="{{ route('payments.reset_record', Qs::hash($uc->id)) }}" class="d-none">
                                                                    @csrf @method('delete')
                                                                </form>
                                                            @endif
                                                        </div>
                                                    </div>
                                                </div>
                                            @else
                                                @if($amtPaid > 0)
                                                    <div class="d-inline-flex align-items-center" style="gap: 0.35rem;">
                                                        <a target="_blank" href="{{ route('payments.receipts', Qs::hash($uc->id)) }}" class="btn btn-sm btn-outline-primary">
                                                            <i class="icon-printer mr-1" aria-hidden="true"></i> {{ __('Receipt') }}
                                                        </a>
                                                        <a href="{{ route('payments.pdf_receipts', Qs::hash($uc->id)) }}" class="btn btn-sm btn-light border" title="{{ __('Download PDF') }}">
                                                            <i class="icon-file-pdf" aria-hidden="true"></i>
                                                        </a>
                                                    </div>
                                                @else
                                                    <span class="badge badge-light border text-muted">{{ __('Due / Pending at Accounts Desk') }}</span>
                                                @endif
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </div>

                {{-- Cleared / Paid Tab --}}
                <div class="tab-pane fade" id="all-cl" role="tabpanel">
                    @if($cleared->isEmpty())
                        <div class="text-center py-5">
                            <i class="icon-file-empty icon-3x text-muted mb-2 d-block" aria-hidden="true"></i>
                            <h5 class="font-weight-bold text-dark mb-1">{{ __('No Cleared Invoices Yet') }}</h5>
                            <p class="text-muted small mb-0">{{ __('Cleared invoices and official receipts will appear here once settled.') }}</p>
                        </div>
                    @else
                        <div class="table-responsive">
                            <table class="table table-hover table-striped datatable-button-html5-columns">
                                <thead class="bg-light">
                                <tr>
                                    <th>#</th>
                                    <th>{{ __('Fee Title') }}</th>
                                    <th>{{ __('Period') }}</th>
                                    <th>{{ __('Ref No') }}</th>
                                    <th>{{ __('Base Amount') }}</th>
                                    <th>{{ __('Discount') }}</th>
                                    <th>{{ __('Paid Amount') }}</th>
                                    <th>{{ __('Status') }}</th>
                                    <th>{{ __('Settled On') }}</th>
                                    <th class="text-center">{{ __('Receipt') }}</th>
                                </tr>
                                </thead>
                                <tbody>
                                @foreach($cleared as $cl)
                                    <tr>
                                        <td>{{ $loop->iteration }}</td>
                                        <td><strong class="text-dark">{{ optional($cl->payment)->title ?? __('Fee') }}</strong></td>
                                        <td>
                                            @if($cl->bs_month)
                                                <span class="badge badge-light border">{{ $cl->bs_month_name }} {{ $cl->bs_year }} BS</span>
                                            @else
                                                <span class="text-muted small">{{ optional($cl->payment)->year ?? $cl->year }}</span>
                                            @endif
                                        </td>
                                        <td><span class="badge badge-light font-weight-bold">{{ $cl->ref_no }}</span></td>
                                        <td class="font-weight-semibold">{{ \App\Helpers\NepaliHelper::formatNpr(optional($cl->payment)->amount ?? 0) }}</td>
                                        <td class="text-muted">{{ \App\Helpers\NepaliHelper::formatNpr($cl->discount_amt ?? 0) }}</td>
                                        <td class="text-success font-weight-bold">{{ \App\Helpers\NepaliHelper::formatNpr($cl->amt_paid ?? 0) }}</td>
                                        <td><span class="badge badge-success">{{ __('Paid') }}</span></td>
                                        <td class="small text-muted">{{ \App\Helpers\NepaliHelper::formatDisplayDate($cl->updated_at) }}</td>
                                        <td class="text-center">
                                            <div class="d-inline-flex align-items-center" style="gap: 0.35rem;">
                                                @if((float) ($cl->amt_paid ?? 0) > 0 || $isCashier)
                                                    <a target="_blank" href="{{ route('payments.receipts', Qs::hash($cl->id)) }}" class="btn btn-sm btn-outline-primary">
                                                        <i class="icon-printer mr-1" aria-hidden="true"></i> {{ __('Receipt') }}
                                                    </a>
                                                    <a href="{{ route('payments.pdf_receipts', Qs::hash($cl->id)) }}" class="btn btn-sm btn-light border" title="{{ __('Download PDF') }}">
                                                        <i class="icon-file-pdf" aria-hidden="true"></i>
                                                    </a>
                                                @else
                                                    <span class="badge badge-light border text-muted">{{ __('Waived / Zero Balance') }}</span>
                                                @endif

                                                @if($isSuperAdmin)
                                                    <a id="{{ Qs::hash($cl->id) }}" onclick="confirmReset(this.id)" href="#" class="btn btn-sm btn-outline-danger" title="{{ __('Reset Payment') }}">
                                                        <i class="icon-reset" aria-hidden="true"></i>
                                                    </a>
                                                    <form method="post" id="item-reset-{{ Qs::hash($cl->id) }}" action="{{ route('payments.reset_record', Qs::hash($cl->id)) }}" class="d-none">
                                                        @csrf @method('delete')
                                                    </form>
                                                @endif
                                            </div>
                                        </td>
                                    </tr>
                                @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>

@endsection
