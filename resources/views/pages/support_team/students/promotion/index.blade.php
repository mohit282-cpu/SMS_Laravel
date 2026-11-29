@extends('layouts.master')
@section('page_title', __('Student Promotion'))
@section('content')

    <div class="card sms-card mb-4">
        <div class="card-body p-3 p-md-4 d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center">
            <div>
                <h2 class="font-weight-bold mb-1 text-dark" style="font-size: 1.35rem;"><i class="icon-stairs-up mr-2" style="color: #FF5700;"></i>{{ __('Student Promotion') }}</h2>
                <p class="text-muted mb-0 font-size-sm">{{ __('From') }} <strong class="text-danger">{{ $old_year }}</strong> {{ __('to') }} <strong class="text-success">{{ $new_year }}</strong> {{ __('Session') }}</p>
            </div>
            <a href="{{ route('students.promotion_manage') }}" class="btn btn-outline-primary btn-sm mt-2 mt-md-0">{{ __('Manage Promotions') }}</a>
        </div>
    </div>

    <div class="card sms-card mb-4">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h5 class="card-title font-weight-bold mb-0">{{ __('Select Source & Target Classes') }}</h5>
            {!! Qs::getPanelOptions() !!}
        </div>

        <div class="card-body">
            @include('pages.support_team.students.promotion.selector')
        </div>
    </div>

    @if($selected)
    <div class="card sms-card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h5 class="card-title font-weight-bold mb-0">{{ __('Promote Students From') }} <span class="text-teal">{{ $my_classes->where('id', $fc)->first()->name.' '.$sections->where('id', $fs)->first()->name }}</span> {{ __('TO') }} <span class="text-purple">{{ $my_classes->where('id', $tc)->first()->name.' '.$sections->where('id', $ts)->first()->name }}</span> </h5>
            {!! Qs::getPanelOptions() !!}
        </div>

        <div class="card-body">
            @include('pages.support_team.students.promotion.promote')
        </div>
    </div>
    @endif

@endsection
