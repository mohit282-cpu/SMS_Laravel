@extends('layouts.master')
@section('page_title', __('User Profile').' - '.$user->name)
@section('content')
    <div class="row">
        <div class="col-md-3 text-center">
            <div class="card">
                <div class="card-body">
                    <img style="width: 90%; height:90%" src="{{ $user->photo }}" alt="photo" class="rounded-circle">
                    <br>
                    <h3 class="mt-3">{{ $user->name }}</h3>
                </div>
            </div>
        </div>
        <div class="col-md-9">
            <div class="card">
                <div class="card-body">
                    <ul class="nav nav-tabs nav-tabs-highlight">
                        <li class="nav-item">
                            <a href="#" class="nav-link active" >{{ $user->name }}</a>
                        </li>
                    </ul>

                    <div class="tab-content">
                        {{--Basic Info--}}
                        <div class="tab-pane fade show active" id="basic-info">
                            <div class="table-responsive">
                            <table class="table table-bordered">
                                <tbody>
                                <tr>
                                    <td class="font-weight-bold">{{ __('Name') }}</td>
                                    <td>{{ $user->name }}</td>
                                </tr>
                                <tr>
                                    <td class="font-weight-bold">{{ __('Gender') }}</td>
                                    <td>{{ $user->gender ? __($user->gender) : '' }}</td>
                                </tr>
                                <tr>
                                    <td class="font-weight-bold">{{ __('Address') }}</td>
                                    <td>{{ $user->address }}</td>
                                </tr>
                                @if($user->email)
                                    <tr>
                                        <td class="font-weight-bold">{{ __('Email') }}</td>
                                        <td>{{$user->email }}</td>
                                    </tr>
                                @endif
                                @if($user->username)
                                    <tr>
                                        <td class="font-weight-bold">{{ __('Username') }}</td>
                                        <td>{{$user->username }}</td>
                                    </tr>
                                @endif
                                @if($user->phone)
                                    <tr>
                                        <td class="font-weight-bold">{{ __('Phone') }}</td>
                                        <td>{{$user->phone.' '.$user->phone2 }}</td>
                                    </tr>
                                @endif
                                <tr>
                                    <td class="font-weight-bold">{{ __('Birthday') }}</td>
                                    <td>{{$user->dob }}</td>
                                </tr>
                                @if($user->bg_id)
                                    <tr>
                                        <td class="font-weight-bold">{{ __('Blood Group') }}</td>
                                        <td>{{$user->blood_group->name }}</td>
                                    </tr>
                                @endif
                                @if($user->nal_id)
                                    <tr>
                                        <td class="font-weight-bold">{{ __('Nationality') }}</td>
                                        <td>{{$user->nationality->name }}</td>
                                    </tr>
                                @endif
                                @if($user->province)
                                    <tr>
                                        <td class="font-weight-bold">{{ __('Province (प्रदेश)') }}</td>
                                        <td>{{ $user->province->name }} / {{ $user->province->name_ne }}</td>
                                    </tr>
                                @elseif($user->state_id)
                                    <tr>
                                        <td class="font-weight-bold">State</td>
                                        <td>{{$user->state->name }}</td>
                                    </tr>
                                @endif
                                @if($user->district)
                                    <tr>
                                        <td class="font-weight-bold">{{ __('District (जिल्ला)') }}</td>
                                        <td>{{ $user->district->name }} / {{ $user->district->name_ne }}</td>
                                    </tr>
                                @elseif($user->lga_id)
                                    <tr>
                                        <td class="font-weight-bold">LGA</td>
                                        <td>{{$user->lga->name }}</td>
                                    </tr>
                                @endif
                                @if($user->localLevel)
                                    <tr>
                                        <td class="font-weight-bold">{{ __('Local Government (स्थानीय तह)') }}</td>
                                        <td>{{ $user->localLevel->name }} / {{ $user->localLevel->name_ne }}@if($user->ward_no), {{ __('Ward') }} {{ $user->ward_no }}@endif</td>
                                    </tr>
                                @endif
                                @if($user->tole || $user->street)
                                    <tr>
                                        <td class="font-weight-bold">{{ __('Tole / Street') }}</td>
                                        <td>{{ implode(', ', array_filter([$user->tole, $user->street])) }}</td>
                                    </tr>
                                @endif
                                @if($user->user_type == 'parent')
                                    <tr>
                                        <td class="font-weight-bold">{{ __('Children/Ward') }}</td>
                                        <td>
                                        @foreach(Qs::findMyChildren($user->id) as $sr)
                                            <span> - <a href="{{ route('students.show', Qs::hash($sr->id)) }}">{{ $sr->user->name.' - '.$sr->my_class->name. ' '.$sr->section->name }}</a></span><br>

                                            @endforeach
                                        </td>
                                    </tr>
                                @endif

                                @if($user->user_type == 'teacher')
                                    <tr>
                                        <td class="font-weight-bold">{{ __('My Subjects') }}</td>
                                        <td>
                                            @foreach(Qs::findTeacherSubjects($user->id) as $sub)
                                                <span> - {{ $sub->name.' ('.$sub->my_class->name.')' }}</span><br>
                                            @endforeach
                                        </td>
                                    </tr>
                                @endif

                                </tbody>
                            </table>
                            </div>
                        </div>

                    </div>
                </div>
            </div>
        </div>
    </div>


    {{--User Profile Ends--}}

@endsection
