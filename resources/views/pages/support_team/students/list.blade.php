@extends('layouts.master')
@section('page_title', $my_class ? ('Student Information - ' . $my_class->name) : __('Student Information'))
@section('content')

@php
    $classList = $my_classes ?? ($shellClasses ?? collect());
    $studentItems = $students ?? collect();
    $sectionItems = $sections ?? collect();
    $boardersCount = $studentItems->whereNotNull('dorm_id')->count();
    $linkedParentCount = $studentItems->whereNotNull('my_parent_id')->count();
@endphp

    {{-- Executive Header --}}
    <div class="card sms-card mb-4">
        <div class="card-body p-3 p-md-4">
            <div class="d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center">
                <div class="d-flex align-items-center">
                    <div class="d-inline-flex align-items-center justify-content-center mr-3" style="width: 50px; height: 50px; border-radius: 14px; background: rgba(255, 87, 0, 0.12);">
                        <i class="icon-users4 icon-2x" style="color: #FF5700;"></i>
                    </div>
                    <div>
                        <div class="d-flex flex-wrap align-items-center mb-1" style="gap: 0.4rem;">
                            <span class="badge badge-primary">{{ __('Student Directory') }}</span>
                            @if($my_class)
                                <span class="badge badge-light border text-dark">{{ $my_class->name }}</span>
                            @endif
                            <span class="badge badge-light border text-muted">{{ __('Session') }}: {{ Qs::getCurrentSession() }}</span>
                        </div>
                        <h2 class="font-weight-bold mb-0 text-dark" style="font-size: 1.35rem;">
                            {{ __('Students List') }}@if($my_class) &bull; {{ $my_class->name }}@endif
                        </h2>
                    </div>
                </div>

                <div class="d-flex flex-wrap align-items-center mt-3 mt-md-0" style="gap: 0.5rem;">
                    @if($classList->isNotEmpty())
                        <div class="dropdown">
                            <button type="button" class="btn btn-light border btn-sm dropdown-toggle font-weight-semibold" data-toggle="dropdown">
                                <i class="icon-windows2 mr-1 text-primary"></i>{{ $my_class ? $my_class->name : __('Switch Class') }}
                            </button>
                            <div class="dropdown-menu dropdown-menu-right">
                                @foreach($classList as $cl)
                                    <a href="{{ route('students.list', $cl->id) }}" class="dropdown-item {{ ($my_class && (int) $my_class->id === (int) $cl->id) ? 'active' : '' }}">
                                        {{ $cl->name }}
                                    </a>
                                @endforeach
                            </div>
                        </div>
                    @endif
                    @if(Qs::userIsTeamSA())
                        <a href="{{ route('documents.id_cards', ['mode' => 'student', 'my_class_id' => optional($my_class)->id]) }}" class="btn btn-outline-primary btn-sm font-weight-semibold">
                            <i class="icon-vcard mr-1"></i>{{ __('ID Cards') }}
                        </a>
                        <a href="{{ route('students.create') }}" class="btn btn-primary btn-sm font-weight-semibold">
                            <i class="icon-user-plus mr-1"></i>{{ __('Admit Student') }}
                        </a>
                    @endif
                </div>
            </div>
        </div>
    </div>

    @if(!$my_class)
        <div class="card sms-card">
            <div class="sms-empty-state">
                <div class="sms-empty-state-icon"><i class="icon-windows2"></i></div>
                <h5 class="font-weight-bold text-dark">{{ __('No Classes Configured Yet') }}</h5>
                <p class="text-muted mb-3">{{ __('Create a class and section first to enroll and view students.') }}</p>
                @if(Qs::userIsTeamSA())
                    <a href="{{ route('classes.index') }}" class="btn btn-primary btn-sm">{{ __('Manage Classes') }}</a>
                @endif
            </div>
        </div>
    @else
        {{-- 4 KPI Stat Cards --}}
        <div class="row mb-4">
            <div class="col-sm-6 col-xl-3 mb-3 mb-xl-0">
                <div class="card sms-stat-card border-0 shadow-sm h-100" style="border-left: 4px solid #FF5700 !important;">
                    <div class="card-body p-3 d-flex align-items-center justify-content-between">
                        <div>
                            <span class="text-muted font-size-xs text-uppercase font-weight-bold">{{ __('Total Students') }}</span>
                            <h3 class="font-weight-bold text-dark mb-0 mt-1">{{ $studentItems->count() }}</h3>
                        </div>
                        <div class="stat-icon-wrapper stat-icon-orange"><i class="icon-users4"></i></div>
                    </div>
                </div>
            </div>
            <div class="col-sm-6 col-xl-3 mb-3 mb-xl-0">
                <div class="card sms-stat-card border-0 shadow-sm h-100" style="border-left: 4px solid #2563eb !important;">
                    <div class="card-body p-3 d-flex align-items-center justify-content-between">
                        <div>
                            <span class="text-muted font-size-xs text-uppercase font-weight-bold">{{ __('Sections') }}</span>
                            <h3 class="font-weight-bold text-primary mb-0 mt-1">{{ $sectionItems->count() }}</h3>
                        </div>
                        <div class="stat-icon-wrapper stat-icon-blue"><i class="icon-grid5"></i></div>
                    </div>
                </div>
            </div>
            <div class="col-sm-6 col-xl-3 mb-3 mb-sm-0">
                <div class="card sms-stat-card border-0 shadow-sm h-100" style="border-left: 4px solid #10b981 !important;">
                    <div class="card-body p-3 d-flex align-items-center justify-content-between">
                        <div>
                            <span class="text-muted font-size-xs text-uppercase font-weight-bold">{{ __('Parents Linked') }}</span>
                            <h3 class="font-weight-bold text-success mb-0 mt-1">{{ $linkedParentCount }}</h3>
                        </div>
                        <div class="stat-icon-wrapper stat-icon-emerald"><i class="icon-user-tie"></i></div>
                    </div>
                </div>
            </div>
            <div class="col-sm-6 col-xl-3">
                <div class="card sms-stat-card border-0 shadow-sm h-100" style="border-left: 4px solid #6366f1 !important;">
                    <div class="card-body p-3 d-flex align-items-center justify-content-between">
                        <div>
                            <span class="text-muted font-size-xs text-uppercase font-weight-bold">{{ __('Dormitory Boarders') }}</span>
                            <h3 class="font-weight-bold text-dark mb-0 mt-1">{{ $boardersCount }}</h3>
                        </div>
                        <div class="stat-icon-wrapper stat-icon-indigo"><i class="icon-home9"></i></div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Main Student Directory Card --}}
        <div class="card sms-card">
            <div class="card-header d-flex flex-wrap align-items-center justify-content-between">
                <h5 class="card-title font-weight-bold mb-0">
                    <i class="icon-users mr-2 text-primary"></i>{{ $my_class->name }} {{ __('Enrolled Students') }}
                </h5>
                {!! Qs::getPanelOptions() !!}
            </div>

            <div class="card-body">
                <ul class="nav nav-tabs nav-tabs-highlight mb-4">
                    <li class="nav-item">
                        <a href="#all-students" class="nav-link active" data-toggle="tab">
                            {{ __('All') }} {{ $my_class->name }} ({{ $studentItems->count() }})
                        </a>
                    </li>
                    @if($sectionItems->count() <= 4)
                        @foreach($sectionItems as $se)
                            <li class="nav-item">
                                <a href="#s{{ $se->id }}" class="nav-link" data-toggle="tab">
                                    {{ __('Section') }} {{ $se->name }} ({{ $studentItems->where('section_id', $se->id)->count() }})
                                </a>
                            </li>
                        @endforeach
                    @else
                        <li class="nav-item dropdown">
                            <a href="#" class="nav-link dropdown-toggle" data-toggle="dropdown" data-default="{{ __('Sections') }}"><span class="selected-text">{{ __('Sections') }}</span></a>
                            <div class="dropdown-menu dropdown-menu-right">
                                @foreach($sectionItems as $s)
                                    <a href="#s{{ $s->id }}" class="dropdown-item" data-toggle="tab">{{ $my_class->name . ' ' . $s->name }} ({{ $studentItems->where('section_id', $s->id)->count() }})</a>
                                @endforeach
                            </div>
                        </li>
                    @endif
                </ul>

                <div class="tab-content">
                    {{-- All Students Tab --}}
                    <div class="tab-pane fade show active" id="all-students">
                        @if($studentItems->isEmpty())
                            <div class="sms-empty-state">
                                <div class="sms-empty-state-icon"><i class="icon-users"></i></div>
                                <h5 class="font-weight-bold text-dark">{{ __('No Students Enrolled in :class', ['class' => $my_class->name]) }}</h5>
                                <p class="text-muted mb-3">{{ __('Enroll a new student into this class to populate the directory.') }}</p>
                                @if(Qs::userIsTeamSA())
                                    <a href="{{ route('students.create') }}" class="btn btn-primary btn-sm"><i class="icon-user-plus mr-1"></i>{{ __('Admit Student') }}</a>
                                @endif
                            </div>
                        @else
                            <div class="table-responsive">
                                <table class="table table-hover datatable-button-html5-columns">
                                    <thead>
                                    <tr>
                                        <th>S/N</th>
                                        <th>{{ __('Photo') }}</th>
                                        <th>{{ __('Name') }}</th>
                                        <th>{{ __('ADM_No') }}</th>
                                        <th>{{ __('Section') }}</th>
                                        <th>{{ __('Email') }}</th>
                                        <th class="text-center">{{ __('Action') }}</th>
                                    </tr>
                                    </thead>
                                    <tbody>
                                    @foreach($studentItems as $s)
                                        @php $sUser = $s->user; @endphp
                                        <tr>
                                            <td>{{ $loop->iteration }}</td>
                                            <td><img class="rounded-circle" style="height: 40px; width: 40px; object-fit: cover;" src="{{ optional($sUser)->photo ?: Qs::getDefaultUserImage() }}" alt="{{ optional($sUser)->name ?: __('Student') }}"></td>
                                            <td>
                                                <a href="{{ route('students.show', Qs::hash($s->id)) }}" class="font-weight-semibold text-dark">{{ optional($sUser)->name ?: '-' }}</a>
                                                @if($s->name_ne)<div class="text-muted font-size-xs">{{ $s->name_ne }}</div>@endif
                                            </td>
                                            <td><code>{{ $s->adm_no }}</code></td>
                                            <td><span class="badge badge-light border">{{ $my_class->name . ' ' . (optional($s->section)->name ?: '-') }}</span></td>
                                            <td>{{ optional($sUser)->email ?: '-' }}</td>
                                            <td class="text-center">
                                                <div class="list-icons">
                                                    <div class="dropdown">
                                                        <a href="#" class="list-icons-item dropdown-toggle" data-toggle="dropdown" data-boundary="window" aria-label="{{ __('Student Actions') }}">
                                                            <i class="icon-menu9"></i>
                                                        </a>

                                                        <div class="dropdown-menu dropdown-menu-right">
                                                            <a href="{{ route('students.show', Qs::hash($s->id)) }}" class="dropdown-item"><i class="icon-eye mr-2"></i>{{ __('View Profile') }}</a>
                                                            @if(Qs::userIsTeamSA())
                                                                <a href="{{ route('students.edit', Qs::hash($s->id)) }}" class="dropdown-item"><i class="icon-pencil mr-2"></i>{{ __('Edit') }}</a>
                                                            @endif
                                                            <a href="{{ route('attendance.student_history', $s->id) }}" class="dropdown-item"><i class="icon-user-check mr-2"></i>{{ __('Attendance History') }}</a>
                                                            @if($sUser)
                                                                @if(Qs::userIsTeamSA())
                                                                    <a href="#" onclick="event.preventDefault(); if(confirm('{{ __('Are you sure you want to reset this student\'s password?') }}')) { document.getElementById('item-st-reset-{{ Qs::hash($sUser->id) }}').submit(); }" class="dropdown-item"><i class="icon-lock mr-2"></i>{{ __('Reset password') }}</a>
                                                                    <form method="post" id="item-st-reset-{{ Qs::hash($sUser->id) }}" action="{{ route('st.reset_pass', Qs::hash($sUser->id)) }}" class="hidden">@csrf</form>
                                                                @endif
                                                                <a target="_blank" href="{{ route('marks.year_selector', Qs::hash($sUser->id)) }}" class="dropdown-item"><i class="icon-check mr-2"></i>{{ __('Marksheet') }}</a>
                                                                @if(Qs::userIsSuperAdmin())
                                                                    <a id="{{ Qs::hash($sUser->id) }}" onclick="confirmDelete(this.id)" href="#" class="dropdown-item text-danger"><i class="icon-trash mr-2"></i>{{ __('Delete') }}</a>
                                                                    <form method="post" id="item-delete-{{ Qs::hash($sUser->id) }}" action="{{ route('students.destroy', Qs::hash($sUser->id)) }}" class="hidden">@csrf @method('delete')</form>
                                                                @endif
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

                    {{-- Per-Section Tabs --}}
                    @foreach($sectionItems as $se)
                        @php $secStudents = $studentItems->where('section_id', $se->id); @endphp
                        <div class="tab-pane fade" id="s{{ $se->id }}">
                            @if($secStudents->isEmpty())
                                <div class="sms-empty-state">
                                    <div class="sms-empty-state-icon"><i class="icon-users"></i></div>
                                    <h5 class="font-weight-bold text-dark">{{ __('No Students in Section :sec', ['sec' => $se->name]) }}</h5>
                                </div>
                            @else
                                <div class="table-responsive">
                                    <table class="table table-hover datatable-button-html5-columns">
                                        <thead>
                                        <tr>
                                            <th>S/N</th>
                                            <th>{{ __('Photo') }}</th>
                                            <th>{{ __('Name') }}</th>
                                            <th>{{ __('ADM_No') }}</th>
                                            <th>{{ __('Email') }}</th>
                                            <th class="text-center">{{ __('Action') }}</th>
                                        </tr>
                                        </thead>
                                        <tbody>
                                        @foreach($secStudents as $sr)
                                            @php $srUser = $sr->user; @endphp
                                            <tr>
                                                <td>{{ $loop->iteration }}</td>
                                                <td><img class="rounded-circle" style="height: 40px; width: 40px; object-fit: cover;" src="{{ optional($srUser)->photo ?: Qs::getDefaultUserImage() }}" alt="{{ optional($srUser)->name ?: __('Student') }}"></td>
                                                <td><a href="{{ route('students.show', Qs::hash($sr->id)) }}" class="font-weight-semibold text-dark">{{ optional($srUser)->name ?: '-' }}</a></td>
                                                <td><code>{{ $sr->adm_no }}</code></td>
                                                <td>{{ optional($srUser)->email ?: '-' }}</td>
                                                <td class="text-center">
                                                    <div class="list-icons">
                                                        <div class="dropdown">
                                                            <a href="#" class="list-icons-item dropdown-toggle" data-toggle="dropdown" data-boundary="window" aria-label="{{ __('Student Actions') }}">
                                                                <i class="icon-menu9"></i>
                                                            </a>

                                                            <div class="dropdown-menu dropdown-menu-right">
                                                                <a href="{{ route('students.show', Qs::hash($sr->id)) }}" class="dropdown-item"><i class="icon-eye mr-2"></i>{{ __('View Profile') }}</a>
                                                                @if(Qs::userIsTeamSA())
                                                                    <a href="{{ route('students.edit', Qs::hash($sr->id)) }}" class="dropdown-item"><i class="icon-pencil mr-2"></i>{{ __('Edit') }}</a>
                                                                @endif
                                                                <a href="{{ route('attendance.student_history', $sr->id) }}" class="dropdown-item"><i class="icon-user-check mr-2"></i>{{ __('Attendance History') }}</a>
                                                                @if($srUser)
                                                                    @if(Qs::userIsTeamSA())
                                                                        <a href="#" onclick="event.preventDefault(); if(confirm('{{ __('Are you sure you want to reset this student\'s password?') }}')) { document.getElementById('item-st-sec-reset-{{ $se->id }}-{{ Qs::hash($srUser->id) }}').submit(); }" class="dropdown-item"><i class="icon-lock mr-2"></i>{{ __('Reset password') }}</a>
                                                                        <form method="post" id="item-st-sec-reset-{{ $se->id }}-{{ Qs::hash($srUser->id) }}" action="{{ route('st.reset_pass', Qs::hash($srUser->id)) }}" class="hidden">@csrf</form>
                                                                    @endif
                                                                    <a target="_blank" href="{{ route('marks.year_selector', Qs::hash($srUser->id)) }}" class="dropdown-item"><i class="icon-check mr-2"></i>{{ __('Marksheet') }}</a>
                                                                    @if(Qs::userIsSuperAdmin())
                                                                        <a id="sec-{{ $se->id }}-{{ Qs::hash($srUser->id) }}" onclick="confirmDelete(this.id)" href="#" class="dropdown-item text-danger"><i class="icon-trash mr-2"></i>{{ __('Delete') }}</a>
                                                                        <form method="post" id="item-delete-sec-{{ $se->id }}-{{ Qs::hash($srUser->id) }}" action="{{ route('students.destroy', Qs::hash($srUser->id)) }}" class="hidden">@csrf @method('delete')</form>
                                                                    @endif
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
    @endif

@endsection
