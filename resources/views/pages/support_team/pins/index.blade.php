@extends('layouts.master')
@section('page_title', 'Exam Pins')
@section('content')

    <div class="card sms-card mb-4">
        <div class="card-body p-3 p-md-4 d-flex justify-content-between align-items-center flex-wrap">
            <div>
                <h2 class="font-weight-bold mb-1 text-dark" style="font-size: 1.35rem;">{{ __('Exam Pins Management') }}</h2>
                <p class="text-muted mb-0 font-size-sm">{{ __('Monitor unused exam access pins and student pin redemptions') }}</p>
            </div>
            <a href="{{ route('pins.create') }}" class="btn btn-primary btn-sm"><i class="icon-plus2 mr-1"></i>{{ __('Generate Pins') }}</a>
        </div>
    </div>

    <div class="row mb-4">
        <div class="col-md-6 mb-3 mb-md-0"><div class="card sms-stat-card"><div class="card-body p-3"><span class="text-muted font-size-xs text-uppercase font-weight-bold">{{ __('Valid Pins') }}</span><h3 class="font-weight-bold text-success mb-0">{{ $pin_count }}</h3></div></div></div>
        <div class="col-md-6"><div class="card sms-stat-card"><div class="card-body p-3"><span class="text-muted font-size-xs text-uppercase font-weight-bold">{{ __('Used Pins') }}</span><h3 class="font-weight-bold text-primary mb-0">{{ $used_pins->count() }}</h3></div></div></div>
    </div>

    <div class="card sms-card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h5 class="card-title font-weight-bold mb-0">{{ __('Pins Directory') }}</h5>
            {!! Qs::getPanelOptions() !!}
        </div>

        <div class="card-body">
            <ul class="nav nav-tabs nav-tabs-highlight">
                <li class="nav-item"><a href="#valid-pins" class="nav-link active" data-toggle="tab">Valid Pins</a></li>
                <li class="nav-item"><a href="#used-pins" class="nav-link" data-toggle="tab"> Used Pins</a></li>
            </ul>

            <div class="tab-content">

                <div class="tab-pane fade show active" id="valid-pins">
                    <div class="row">
                        <div class="col-md-12">
                            <div class="text-center alert alert-info border-0 alert-dismissible">
                                <button type="button" class="close" data-dismiss="alert"><span>&times;</span></button>

                                <span>There are <strong>{{ $pin_count }}</strong> valid pins that have not been used</span>
                            </div>
                        </div>
                    </div>

                    @foreach($valid_pins->chunk(4) as $chunk)
                        <div class="row">
                            @foreach($chunk as $vp)
                                <div class="col-md-3">{{ $vp->code }}</div>
                            @endforeach
                        </div>
                    @endforeach

                </div>

                {{--Used Pins--}}
                <div class="tab-pane fade" id="used-pins">
                    <div class="row">
                        <div class="col-md-12">
                            <div class="alert alert-info border-0 alert-dismissible">
                                <button type="button" class="close" data-dismiss="alert"><span>&times;</span></button>

                                <div class="text-center">  <span>A total of <strong>{{ $used_pins->count() }}</strong> pin(s) have been used and may no longer be valid </span>

                                    <a id="used-pins" onclick="confirmDelete(this.id)" href="#" class="btn btn-danger btn-sm ml-2"><i class="icon-trash mr-1"></i> Delete ALL Used Pins</a>
                                    <form method="post" id="item-delete-used-pins" action="{{ route('pins.destroy', 'used-pins') }}" class="hidden">@csrf @method('delete')</form>

                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-12">
                            <div class="table-responsive">
                            <table class="table datatable-button-html5-columns">
                                <thead>
                                <tr>
                                    <th>S/N</th>
                                    <th>Pin</th>
                                    <th>Used By</th>
                                    <th>User Type</th>
                                    <th>Used For Student</th>
                                    <th>Date Used</th>
                                </tr>
                                </thead>
                                <tbody>
                                @foreach($used_pins as $up)
                                    @php
                                        $userSr = ($up->user && $up->user->user_type == 'student') ? Qs::getSRByUserID($up->user->id) : null;
                                        $userUrl = $userSr ? route('students.show', Qs::hash($userSr->id)) : ($up->user ? route('users.show', Qs::hash($up->user->id)) : '#');
                                        $studentSr = $up->student ? Qs::getSRByUserID($up->student->id) : null;
                                        $studentUrl = $studentSr ? route('students.show', Qs::hash($studentSr->id)) : ($up->student ? route('users.show', Qs::hash($up->student->id)) : '#');
                                    @endphp
                                    <tr>
                                        <td>{{ $loop->iteration }}</td>
                                        <td>{{ $up->code }}</td>
                                        <td><a href="{{ $userUrl }}">{{ $up->user->name ?? '-' }}</a></td>
                                        <td>{{ $up->user->user_type ?? '-' }}</td>
                                        <td><a href="{{ $studentUrl }}">{{ $up->student->name ?? '-' }}</a></td>
                                        <td>{{ $up->updated_at }}</td>
                                    </tr>
                                @endforeach
                                </tbody>
                            </table>
                            </div>
                        </div>
                    </div>
                </div>

            </div>
        </div>
    </div>

    {{--Pins List Ends--}}

@endsection
