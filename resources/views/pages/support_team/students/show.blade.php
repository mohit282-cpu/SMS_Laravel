@extends('layouts.master')
@section('page_title', 'Student Profile - ' . (optional($sr->user)->name ?: $sr->adm_no))
@section('content')

    <div class="card sms-card mb-4">
        <div class="card-body p-3 p-md-4 d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center">
            <div class="d-flex align-items-center">
                <img src="{{ optional($sr->user)->photo ?: Qs::getDefaultUserImage() }}" width="64" height="64" class="rounded-circle mr-3 shadow-sm" style="object-fit: cover;" alt="{{ optional($sr->user)->name }}">
                <div>
                    <div class="d-flex flex-wrap align-items-center mb-1" style="gap: 0.4rem;">
                        <span class="badge badge-primary">{{ $sr->adm_no }}</span>
                        <span class="badge badge-light border text-dark">{{ optional($sr->my_class)->name }} {{ optional($sr->section)->name ? '(' . optional($sr->section)->name . ')' : '' }}</span>
                        <span class="badge badge-success text-capitalize">{{ $sr->enrollment_status ?? 'active' }}</span>
                    </div>
                    <h2 class="font-weight-bold mb-0 text-dark" style="font-size: 1.35rem;">{{ optional($sr->user)->name ?: '-' }}</h2>
                    @if($sr->name_ne)<div class="text-muted font-size-sm">{{ $sr->name_ne }}</div>@endif
                </div>
            </div>

            <div class="d-flex flex-wrap mt-3 mt-md-0" style="gap: 0.5rem;">
                @if(Qs::userIsTeamSA())
                    <a href="{{ route('students.edit', Qs::hash($sr->id)) }}" class="btn btn-primary btn-sm"><i class="icon-pencil mr-1"></i>{{ __('Edit Profile') }}</a>
                @endif
                <a href="{{ route('attendance.student_history', $sr->id) }}" class="btn btn-outline-info btn-sm"><i class="icon-user-check mr-1"></i>{{ __('Attendance') }}</a>
                @if($sr->user)
                    <a target="_blank" href="{{ route('marks.year_selector', Qs::hash($sr->user->id)) }}" class="btn btn-outline-success btn-sm"><i class="icon-check mr-1"></i>{{ __('Marksheet') }}</a>
                @endif
                @if($sr->my_class_id)
                    <a href="{{ route('students.list', $sr->my_class_id) }}" class="btn btn-light border btn-sm">{{ __('Back to List') }}</a>
                @endif
            </div>
        </div>
    </div>

    <div class="card sms-card">
        <div class="card-body p-3 p-md-4">
            <ul class="nav nav-tabs nav-tabs-highlight mb-4">
                <li class="nav-item"><a href="#basic-info" class="nav-link active" data-toggle="tab">{{ __('Personal & Academic Details') }}</a></li>
            </ul>

            <div class="tab-content">
                <div class="tab-pane fade show active" id="basic-info">
                    <div class="table-responsive">
                        <table class="table table-bordered">
                            <tbody>
                            <tr><td class="font-weight-bold" style="width: 28%;">{{ __('Full Name') }}</td><td>{{ optional($sr->user)->name ?: '-' }} @if($sr->name_ne) ({{ $sr->name_ne }}) @endif</td></tr>
                            <tr><td class="font-weight-bold">{{ __('ADM_NO') }}</td><td><code>{{ $sr->adm_no }}</code></td></tr>
                            <tr><td class="font-weight-bold">{{ __('Class & Section') }}</td><td>{{ optional($sr->my_class)->name . ' ' . optional($sr->section)->name }}</td></tr>
                            @if($sr->my_parent_id && $sr->my_parent)
                                <tr><td class="font-weight-bold">{{ __('Linked Parent Account') }}</td><td><a href="{{ route('users.show', Qs::hash($sr->my_parent_id)) }}">{{ $sr->my_parent->name }}</a></td></tr>
                            @endif
                            @if($sr->father_name || $sr->mother_name)
                                <tr><td class="font-weight-bold">{{ __('Father / Mother') }}</td><td>{{ $sr->father_name ?: '-' }} / {{ $sr->mother_name ?: '-' }}</td></tr>
                            @endif
                            <tr><td class="font-weight-bold">{{ __('Session / Year Admitted') }}</td><td>{{ $sr->session }} / {{ $sr->year_admitted }}</td></tr>
                            <tr><td class="font-weight-bold">{{ __('Gender') }}</td><td>{{ optional($sr->user)->gender ?: '-' }}</td></tr>
                            <tr><td class="font-weight-bold">{{ __('Address') }}</td><td>{{ optional($sr->user)->address ?: '-' }}</td></tr>
                            @if(optional($sr->user)->email)<tr><td class="font-weight-bold">{{ __('Email') }}</td><td>{{ $sr->user->email }}</td></tr>@endif
                            @if(optional($sr->user)->phone)<tr><td class="font-weight-bold">{{ __('Phone') }}</td><td>{{ $sr->user->phone . ' ' . $sr->user->phone2 }}</td></tr>@endif
                            <tr><td class="font-weight-bold">{{ __('Date of Birth') }}</td><td>{{ \App\Helpers\NepaliHelper::formatDualDate(optional($sr->user)->dob) ?: ($sr->dob_bs ?: '-') }}</td></tr>
                            @if(optional($sr->user)->bg_id && $sr->user->blood_group)<tr><td class="font-weight-bold">{{ __('Blood Group') }}</td><td>{{ $sr->user->blood_group->name }}</td></tr>@endif
                            @if(optional($sr->user)->nal_id && $sr->user->nationality)<tr><td class="font-weight-bold">{{ __('Nationality') }}</td><td>{{ $sr->user->nationality->name }}</td></tr>@endif
                            @if($sr->province)<tr><td class="font-weight-bold">{{ __('Province (प्रदेश)') }}</td><td>{{ $sr->province->name }} / {{ $sr->province->name_ne }}</td></tr>@elseif(optional($sr->user)->state)<tr><td class="font-weight-bold">{{ __('State') }}</td><td>{{ $sr->user->state->name }}</td></tr>@endif
                            @if($sr->district)<tr><td class="font-weight-bold">{{ __('District (जिल्ला)') }}</td><td>{{ $sr->district->name }} / {{ $sr->district->name_ne }}</td></tr>@elseif(optional($sr->user)->lga)<tr><td class="font-weight-bold">{{ __('LGA') }}</td><td>{{ $sr->user->lga->name }}</td></tr>@endif
                            @if($sr->localLevel)<tr><td class="font-weight-bold">{{ __('Local Government (स्थानीय तह)') }}</td><td>{{ $sr->localLevel->name }} / {{ $sr->localLevel->name_ne }}@if($sr->ward_no), {{ __('Ward') }} {{ $sr->ward_no }}@endif</td></tr>@endif
                            @if($sr->tole || $sr->street)<tr><td class="font-weight-bold">{{ __('Tole / Street') }}</td><td>{{ implode(', ', array_filter([$sr->tole, $sr->street])) }}</td></tr>@endif
                            @if($sr->scholarship_category)<tr><td class="font-weight-bold">{{ __('Scholarship Category') }}</td><td>{{ $sr->scholarship_category }}</td></tr>@endif
                            @if($sr->dorm_id && $sr->dorm)<tr><td class="font-weight-bold">{{ __('Dormitory') }}</td><td>{{ $sr->dorm->name . ' ' . $sr->dorm_room_no }}</td></tr>@endif
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

@endsection
