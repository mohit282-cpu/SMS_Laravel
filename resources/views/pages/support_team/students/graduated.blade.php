@extends('layouts.master')
@section('page_title', __('Graduated Students'))
@section('content')

    <div class="card sms-card mb-4">
        <div class="card-body p-3 p-md-4 d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center">
            <div class="d-flex align-items-center">
                <div class="d-inline-flex align-items-center justify-content-center mr-3" style="width: 50px; height: 50px; border-radius: 14px; background: rgba(26, 61, 99, 0.08);">
                    <i class="icon-graduation2 icon-2x" style="color: #1A3D63;"></i>
                </div>
                <div>
                    <h2 class="font-weight-bold mb-1 text-dark" style="font-size: 1.35rem;">{{ __('Graduated Students Archive') }}</h2>
                    <p class="text-muted mb-0 font-size-sm">{{ __('Alumni roster, marksheet access & status restoration') }}</p>
                </div>
            </div>
            <a href="{{ route('students.index') }}" class="btn btn-outline-primary btn-sm mt-2 mt-md-0 font-weight-semibold">
                <i class="icon-users4 mr-1"></i>{{ __('Active Students') }}
            </a>
        </div>
    </div>

    <div class="row mb-4">
        <div class="col-md-4 mb-3 mb-md-0"><div class="card sms-stat-card"><div class="card-body p-3"><span class="text-muted font-size-xs text-uppercase font-weight-bold">{{ __('Graduated Students') }}</span><h3 class="font-weight-bold mb-0">{{ $students->count() }}</h3></div></div></div>
        <div class="col-md-4 mb-3 mb-md-0"><div class="card sms-stat-card"><div class="card-body p-3"><span class="text-muted font-size-xs text-uppercase font-weight-bold">{{ __('Classes') }}</span><h3 class="font-weight-bold text-primary mb-0">{{ $my_classes->count() }}</h3></div></div></div>
        <div class="col-md-4"><div class="card sms-stat-card"><div class="card-body p-3"><span class="text-muted font-size-xs text-uppercase font-weight-bold">{{ __('Current Session') }}</span><h3 class="font-weight-bold text-success mb-0" style="font-size: 1.3rem;">{{ Qs::getCurrentSession() }}</h3></div></div></div>
    </div>

    <div class="card sms-card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h5 class="card-title font-weight-bold mb-0">{{ __('Graduated Directory') }}</h5>
            {!! Qs::getPanelOptions() !!}
        </div>

        <div class="card-body">
            <ul class="nav nav-tabs nav-tabs-highlight mb-4">
                <li class="nav-item"><a href="#all-students" class="nav-link active" data-toggle="tab">{{ __('All Graduated Students') }} ({{ $students->count() }})</a></li>
                <li class="nav-item dropdown">
                    <a href="#" class="nav-link dropdown-toggle" data-toggle="dropdown">{{ __('Filter by Class') }}</a>
                    <div class="dropdown-menu dropdown-menu-right">
                        @foreach($my_classes as $c)
                            <a href="#c{{ $c->id }}" class="dropdown-item" data-toggle="tab">{{ $c->name }} ({{ $students->where('my_class_id', $c->id)->count() }})</a>
                        @endforeach
                    </div>
                </li>
            </ul>

            <div class="tab-content">
                <div class="tab-pane fade show active" id="all-students">
                    @if($students->isEmpty())
                        <div class="sms-empty-state">
                            <div class="sms-empty-state-icon"><i class="icon-graduation2"></i></div>
                            <h5 class="font-weight-bold text-dark">{{ __('No Graduated Students Yet') }}</h5>
                        </div>
                    @else
                        <div class="table-responsive">
                            <table class="table table-hover datatable-button-html5-columns">
                                <thead><tr><th>S/N</th><th>{{ __('Photo') }}</th><th>{{ __('Name') }}</th><th>{{ __('ADM_No') }}</th><th>{{ __('Class / Section') }}</th><th>{{ __('Grad Year') }}</th><th class="text-center">{{ __('Action') }}</th></tr></thead>
                                <tbody>
                                @foreach($students as $s)
                                    @php $sUser = $s->user; @endphp
                                    <tr>
                                        <td>{{ $loop->iteration }}</td>
                                        <td><img class="rounded-circle" style="height: 40px; width: 40px; object-fit: cover;" src="{{ optional($sUser)->photo ?: Qs::getDefaultUserImage() }}" alt="photo"></td>
                                        <td class="font-weight-semibold">{{ optional($sUser)->name ?: '-' }}</td>
                                        <td><code>{{ $s->adm_no }}</code></td>
                                        <td>{{ optional($s->my_class)->name }} {{ optional($s->section)->name }}</td>
                                        <td>{{ $s->grad_date ?: '-' }}</td>
                                        <td class="text-center">
                                            <div class="list-icons">
                                                <div class="dropdown">
                                                    <a href="#" class="list-icons-item dropdown-toggle" data-toggle="dropdown" data-boundary="window"><i class="icon-menu9"></i></a>
                                                    <div class="dropdown-menu dropdown-menu-right">
                                                        <a href="{{ route('students.show', Qs::hash($s->id)) }}" class="dropdown-item"><i class="icon-eye mr-2"></i>{{ __('View Profile') }}</a>
                                                        @if(Qs::userIsTeamSA() && $sUser)
                                                            <form method="post" action="{{ route('st.reset_pass', Qs::hash($sUser->id)) }}" onsubmit="return confirm({{ json_encode(__('Reset this student password?')) }});" class="m-0">
                                                                @csrf
                                                                <button type="submit" class="dropdown-item"><i class="icon-lock mr-2"></i>{{ __('Reset password') }}</button>
                                                            </form>
                                                            <a id="{{ Qs::hash($s->id) }}" href="#" onclick="event.preventDefault(); $('form#ng-'+this.id).submit();" class="dropdown-item"><i class="icon-stairs-down mr-2"></i>{{ __('Not Graduated') }}</a>
                                                            <form method="post" id="ng-{{ Qs::hash($s->id) }}" action="{{ route('st.not_graduated', Qs::hash($s->id)) }}" class="hidden">@csrf @method('put')</form>
                                                        @endif
                                                        @if($sUser)
                                                            <a target="_blank" href="{{ route('marks.year_selector', Qs::hash($sUser->id)) }}" class="dropdown-item"><i class="icon-check mr-2"></i>{{ __('Marksheet') }}</a>
                                                        @endif
                                                        @if(Qs::userIsSuperAdmin() && $sUser)
                                                            <a id="{{ Qs::hash($sUser->id) }}" onclick="confirmDelete(this.id)" href="#" class="dropdown-item text-danger"><i class="icon-trash mr-2"></i>{{ __('Delete') }}</a>
                                                            <form method="post" id="item-delete-{{ Qs::hash($sUser->id) }}" action="{{ route('students.destroy', Qs::hash($sUser->id)) }}" class="hidden">@csrf @method('delete')</form>
                                                        @endif
                                                    </div>
                                                </div>
                                            </div>
                                        </td>
                                    </tr>
                                @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </div>

                @foreach($my_classes as $mc)
                    @php $classGrads = $students->where('my_class_id', $mc->id); @endphp
                    <div class="tab-pane fade" id="c{{$mc->id}}">
                        @if($classGrads->isEmpty())
                            <div class="sms-empty-state"><p class="text-muted mb-0">{{ __('No graduated students in :class.', ['class' => $mc->name]) }}</p></div>
                        @else
                            <div class="table-responsive">
                                <table class="table table-hover datatable-button-html5-columns">
                                    <thead><tr><th>S/N</th><th>{{ __('Photo') }}</th><th>{{ __('Name') }}</th><th>{{ __('ADM_No') }}</th><th>{{ __('Section') }}</th><th>{{ __('Grad Year') }}</th><th class="text-center">{{ __('Action') }}</th></tr></thead>
                                    <tbody>
                                    @foreach($classGrads as $s)
                                        @php $sUser = $s->user; @endphp
                                        <tr>
                                            <td>{{ $loop->iteration }}</td>
                                            <td><img class="rounded-circle" style="height: 40px; width: 40px; object-fit: cover;" src="{{ optional($sUser)->photo ?: Qs::getDefaultUserImage() }}" alt="photo"></td>
                                            <td class="font-weight-semibold">{{ optional($sUser)->name ?: '-' }}</td>
                                            <td><code>{{ $s->adm_no }}</code></td>
                                            <td>{{ optional($s->my_class)->name }} {{ optional($s->section)->name }}</td>
                                            <td>{{ $s->grad_date ?: '-' }}</td>
                                            <td class="text-center">
                                                <div class="list-icons">
                                                    <div class="dropdown">
                                                        <a href="#" class="list-icons-item dropdown-toggle" data-toggle="dropdown" data-boundary="window"><i class="icon-menu9"></i></a>
                                                        <div class="dropdown-menu dropdown-menu-right">
                                                            <a href="{{ route('students.show', Qs::hash($s->id)) }}" class="dropdown-item"><i class="icon-eye mr-2"></i>{{ __('View Profile') }}</a>
                                                            @if($sUser)
                                                                <a target="_blank" href="{{ route('marks.year_selector', Qs::hash($sUser->id)) }}" class="dropdown-item"><i class="icon-check mr-2"></i>{{ __('Marksheet') }}</a>
                                                            @endif
                                                        </div>
                                                    </div>
                                                </div>
                                            </td>
                                        </tr>
                                    @endforeach
                                    </tbody>
                                </table>
                            </div>
                        @endif
                    </div>
                @endforeach
            </div>
        </div>
    </div>

@endsection
