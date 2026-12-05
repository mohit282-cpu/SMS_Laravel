@extends('layouts.master')
@section('page_title', __('Children Fee Dues & Receipts'))
@section('content')

    <div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between mb-4 pb-3 border-bottom">
        <div>
            <span class="badge badge-primary mb-1">
                <i class="icon-cash2 mr-1" aria-hidden="true"></i> {{ __('Family Fee Summary') }}
            </span>
            <h2 class="font-weight-bold text-dark mb-0" style="font-size: 1.35rem;">{{ __('Children Fee Dues & Receipts') }}</h2>
            <p class="text-muted small mb-0 mt-1">{{ __('Session') }}: <strong>{{ $session }}</strong> &mdash; {{ __('Select a child below to review itemized dues, concessions, and official payment receipts.') }}</p>
        </div>
        <div class="mt-3 mt-md-0">
            <a href="{{ route('my_children') }}" class="btn btn-sm btn-outline-secondary">
                <i class="icon-users4 mr-1" aria-hidden="true"></i> {{ __('My Children') }}
            </a>
        </div>
    </div>

    @if($students->isEmpty())
        <div class="card sms-card">
            <div class="card-body">
                <x-empty-state
                    :title="__('No Children Currently Linked')"
                    :message="__('No students are currently linked to your parent account. Please contact the school administration to link your child records.')"
                    icon="icon-user-cancel"
                    :actionUrl="route('dashboard')"
                    :actionLabel="__('Back to Dashboard')"
                />
            </div>
        </div>
    @else
        <div class="row">
            @foreach($students as $s)
                @php
                    $stSummary = $summaries[$s->user_id] ?? ['billed' => 0, 'discount' => 0, 'paid' => 0, 'balance' => 0, 'unpaid_count' => 0];
                @endphp
                <div class="col-md-6 mb-4">
                    <div class="card shadow-sm border-0 h-100">
                        <div class="card-body d-flex flex-column">
                            <div class="d-flex align-items-center mb-3">
                                <img class="rounded-circle mr-3" style="height: 52px; width: 52px; object-fit: cover; border: 2px solid #B3CFE5;" src="{{ $s->user->photo ?? Qs::getDefaultUserImage() }}" alt="{{ $s->user->name }}">
                                <div class="flex-grow-1">
                                    <h5 class="font-weight-bold text-dark mb-0">{{ $s->user->name }}</h5>
                                    <div class="text-muted small">
                                        {{ $s->my_class->name ?? '-' }} {{ $s->section->name ?? '' }} &bull; {{ __('ADM') }}: <strong>{{ $s->adm_no }}</strong>
                                    </div>
                                </div>
                                @if($stSummary['balance'] > 0)
                                    <span class="badge badge-warning">{{ $stSummary['unpaid_count'] }} {{ __('Due') }}</span>
                                @else
                                    <span class="badge badge-success">{{ __('Cleared') }}</span>
                                @endif
                            </div>

                            <div class="row text-center border-top border-bottom py-2 mb-3">
                                <div class="col-4 border-right">
                                    <div class="text-muted font-size-xs">{{ __('Billed') }}</div>
                                    <div class="font-weight-bold text-dark">{{ \App\Helpers\NepaliHelper::formatNpr($stSummary['billed']) }}</div>
                                </div>
                                <div class="col-4 border-right">
                                    <div class="text-muted font-size-xs">{{ __('Paid') }}</div>
                                    <div class="font-weight-bold text-success">{{ \App\Helpers\NepaliHelper::formatNpr($stSummary['paid']) }}</div>
                                </div>
                                <div class="col-4">
                                    <div class="text-muted font-size-xs">{{ __('Due Balance') }}</div>
                                    <div class="font-weight-bold {{ $stSummary['balance'] > 0 ? 'text-danger' : 'text-success' }}">{{ \App\Helpers\NepaliHelper::formatNpr($stSummary['balance']) }}</div>
                                </div>
                            </div>

                            <div class="mt-auto d-flex flex-wrap" style="gap: 0.5rem;">
                                <a href="{{ route('payments.invoice', [Qs::hash($s->user_id), $session]) }}" class="btn btn-primary btn-sm flex-grow-1 font-weight-semibold">
                                    <i class="icon-file-text2 mr-1" aria-hidden="true"></i> {{ __('View Fee Ledger & Receipts') }}
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    @endif

@endsection
