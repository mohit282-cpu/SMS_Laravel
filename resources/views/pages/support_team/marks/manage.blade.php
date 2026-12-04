@extends('layouts.master')
@section('page_title', 'Manage Marks')
@section('content')

    <div class="card">
        <div class="card-header header-elements-inline">
            <h2 class="card-title font-weight-bold">Manage Marks Selection</h2>
            {!! Qs::getPanelOptions() !!}
        </div>

        <div class="card-body">
            @include('pages.support_team.marks.selector')
        </div>
    </div>

    <div class="card">

        <div class="card-header">
            @php
                $hdrSub = $m->subject;
                $hdrScheme = $scheme ?? $hdrSub->getEffectiveScheme();
                $hdrPayload = array_merge($hdrScheme, ['credit_hour' => (float) ($hdrSub->credit_hour ?? 4.0)]);
            @endphp
            <div class="row align-items-center">
                <div class="col-12 col-md-4 mb-2 mb-md-0">
                    <div class="sms-status-pill d-flex flex-wrap align-items-center justify-content-between" style="gap: 0.4rem;">
                        <div>
                            <strong>{{ __('Subject') }}:</strong> {{ $hdrSub->name }}
                            @if($hdrScheme['has_theory'] && $hdrScheme['has_practical'])
                                <span class="badge badge-info ml-1">{{ __('Theory + Practical') }}</span>
                            @elseif($hdrScheme['has_practical'])
                                <span class="badge badge-warning ml-1">{{ __('Practical Only') }}</span>
                            @else
                                <span class="badge badge-secondary ml-1">{{ __('Theory Only') }}</span>
                            @endif
                            @if($hdrScheme['use_internal_final'])
                                <span class="badge badge-primary ml-1">I + F</span>
                            @endif
                        </div>
                        @if(Qs::userIsTeamSA())
                            <button type="button"
                                    class="btn btn-sm btn-outline-primary py-0 px-2 js-open-scheme-modal"
                                    data-action="{{ route('subjects.update_scheme', $hdrSub->id) }}"
                                    data-title="{{ $hdrSub->name }} ({{ $m->my_class->name ?? '' }})"
                                    data-scheme='@json($hdrPayload)'
                                    title="{{ __('Edit Theory/Practical & Full Marks for this subject') }}">
                                <i class="icon-sliders mr-1"></i>{{ __('Edit Subject Marks') }}
                            </button>
                        @endif
                    </div>
                </div>
                <div class="col-12 col-md-4 mb-2 mb-md-0"><div class="sms-status-pill"><strong>{{ __('Class') }}:</strong> {{ $m->my_class->name.' '.$m->section->name }}</div></div>
                <div class="col-12 col-md-4"><div class="sms-status-pill"><strong>{{ __('Exam') }}:</strong> {{ $m->exam->name.' - '.$m->year }}</div></div>
            </div>
        </div>

        <div class="card-body">
            @include('pages.support_team.marks.edit')
            {{--@include('pages.support_team.marks.random')--}}
        </div>
    </div>

    @if(Qs::userIsTeamSA())
        @include('pages.support_team.subjects.partials._quick_scheme_modal')
    @endif

    {{--Marks Manage End--}}

@endsection
