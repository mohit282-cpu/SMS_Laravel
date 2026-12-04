@extends('layouts.master')
@section('page_title', __('Edit Student'))
@section('content')

        <div class="card sms-card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h2 id="ajax-title" class="card-title font-weight-bold mb-0" style="font-size: 1.1rem;">{{ __('Edit Student Record') }} &bull; {{ optional($sr->user)->name }}</h2>

                {!! Qs::getPanelOptions() !!}
            </div>

            <form method="post" enctype="multipart/form-data" class="wizard-form steps-validation ajax-update" data-reload="#ajax-title" action="{{ route('students.update', Qs::hash($sr->id)) }}" data-fouc>
                @csrf @method('PUT')
                <h6>{{ __('Personal data') }}</h6>
                <fieldset>
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>{{ __('Full Name') }}: <span class="text-danger">*</span></label>
                                <input value="{{ $sr->user->name }}" required type="text" name="name" placeholder="{{ __('Full Name') }}" class="form-control">
                            </div>
                        </div>

                        <div class="col-md-6">
                            <div class="form-group">
                                <label>{{ __('Address') }}: <span class="text-danger">*</span></label>
                                <input value="{{ $sr->user->address }}" class="form-control" placeholder="{{ __('Address') }}" name="address" type="text" required>
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-3">
                            <div class="form-group">
                                <label>{{ __('Email address') }}:</label>
                                <input value="{{ $sr->user->email  }}" type="email" name="email" class="form-control" placeholder="your@email.com">
                            </div>
                        </div>

                        <div class="col-md-3">
                            <div class="form-group">
                                <label for="gender">{{ __('Gender') }}: <span class="text-danger">*</span></label>
                                <select class="select form-control" id="gender" name="gender" required data-fouc data-placeholder="{{ __('Choose..') }}">
                                    <option value=""></option>
                                    <option {{ ($sr->user->gender  == 'Male' ? 'selected' : '') }} value="Male">{{ __('Male') }}</option>
                                    <option {{ ($sr->user->gender  == 'Female' ? 'selected' : '') }} value="Female">{{ __('Female') }}</option>
                                </select>
                            </div>
                        </div>

                        <div class="col-md-3">
                            <div class="form-group">
                                <label>{{ __('Phone') }}:</label>
                                <input value="{{ $sr->user->phone  }}" type="text" name="phone" class="form-control" placeholder="" >
                            </div>
                        </div>

                        <div class="col-md-3">
                            <div class="form-group">
                                <label>{{ __('Telephone') }}:</label>
                                <input value="{{ $sr->user->phone2  }}" type="text" name="phone2" class="form-control" placeholder="" >
                            </div>
                        </div>

                    </div>

                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>{{ __('Date of Birth (BS)') }}:</label>
                                <input name="dob" value="{{ App\Helpers\NepaliHelper::adToBs($sr->user->dob) ?: $sr->user->dob }}" type="text" class="form-control nepali-date" placeholder="{{ __('YYYY-MM-DD (BS)') }}">
                                @if($sr->user->dob)
                                    <span class="form-text text-muted">{{ App\Helpers\NepaliHelper::formatDualDate($sr->user->dob) }}</span>
                                @endif
                            </div>
                        </div>

                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="nal_id">{{ __('Nationality') }}: <span class="text-danger">*</span></label>
                                <select data-placeholder="{{ __('Choose...') }}" required name="nal_id" id="nal_id" class="select-search form-control">
                                    <option value=""></option>
                                    @foreach($nationals as $na)
                                        <option {{  ($sr->user->nal_id  == $na->id ? 'selected' : '') }} value="{{ $na->id }}">{{ $na->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>

                    </div>

                    <x-nepal-address-selector
                        :provinces="$provinces ?? null"
                        :provinceId="$sr->province_id ?? $sr->user->province_id"
                        :districtId="$sr->district_id ?? $sr->user->district_id"
                        :localLevelId="$sr->local_level_id ?? $sr->user->local_level_id"
                        :wardNo="$sr->ward_no ?? $sr->user->ward_no"
                        :tole="$sr->tole ?? $sr->user->tole"
                        :street="$sr->street ?? $sr->user->street"
                        :required="true"
                    />
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="bg_id">{{ __('Blood Group') }}: </label>
                                <select class="select form-control" id="bg_id" name="bg_id" data-fouc data-placeholder="{{ __('Choose..') }}">
                                    <option value=""></option>
                                    @foreach(App\Models\BloodGroup::all() as $bg)
                                        <option {{ ($sr->user->bg_id  == $bg->id ? 'selected' : '') }} value="{{ $bg->id }}">{{ $bg->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>

                        <div class="col-md-6">
                            <div class="form-group">
                                <label class="d-block">{{ __('Upload Passport Photo') }}:</label>
                                <input value="{{ old('photo') }}" accept="image/*" type="file" name="photo" class="form-input-styled" data-fouc>
                                <span class="form-text text-muted">{{ __('Accepted Images: jpeg, png. Max file size 2Mb') }}</span>
                            </div>
                        </div>
                    </div>

                </fieldset>

                <h6>{{ __('Student Data') }}</h6>
                <fieldset>
                    <div class="row">
                        <div class="col-md-4">
                            <div class="form-group">
                                <label for="adm_no_display">{{ __('Student ID / ADM_No') }}:</label>
                                <input id="adm_no_display" type="text" class="form-control bg-light font-weight-semibold" value="{{ $sr->adm_no }}" readonly>
                            </div>
                        </div>

                        <div class="col-md-4">
                            <div class="form-group">
                                <label for="roll_no">{{ __('Roll No') }}:</label>
                                <input id="roll_no" type="number" min="1" name="roll_no" class="form-control" value="{{ old('roll_no', $sr->roll_no) }}" placeholder="{{ __('Progressive Roll No') }}">
                            </div>
                        </div>

                        <div class="col-md-4">
                            <div class="form-group">
                                <label for="session_display">{{ __('Active Session (BS)') }}:</label>
                                <input id="session_display" type="text" class="form-control bg-light" value="{{ $sr->session }}" readonly>
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-4">
                            <div class="form-group">
                                <label for="my_class_id">{{ __('Class') }}: <span class="text-danger">*</span></label>
                                <select onchange="getClassSections(this.value)" name="my_class_id" required id="my_class_id" class="form-control select-search" data-placeholder="Select Class">
                                    <option value=""></option>
                                    @foreach($my_classes as $c)
                                        <option {{ $sr->my_class_id == $c->id ? 'selected' : '' }} value="{{ $c->id }}">{{ $c->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>

                        <div class="col-md-4">
                            <div class="form-group">
                                <label for="section_id">{{ __('Section') }}: <span class="text-danger">*</span></label>
                                <select name="section_id" required id="section_id" class="form-control select" data-placeholder="Select Section">
                                    @if(isset($sections) && $sections->isNotEmpty())
                                        @foreach($sections as $sec)
                                            <option {{ (string) $sr->section_id === (string) $sec->id ? 'selected' : '' }} value="{{ $sec->id }}">{{ $sec->name }}</option>
                                        @endforeach
                                    @elseif($sr->section_id)
                                        <option selected value="{{ $sr->section_id }}">{{ optional($sr->section)->name }}</option>
                                    @endif
                                </select>
                            </div>
                        </div>

                        <div class="col-md-4">
                            <div class="form-group">
                                <label for="year_admitted">{{ __('Batch / Session Year (BS)') }}:</label>
                                @php
                                    $activeAy = \App\Models\AcademicYear::current();
                                    $defaultBsYear = $activeAy ? (int) $activeAy->year_bs : 2083;
                                    if (preg_match('/^(\d{4})/', (string) Qs::getCurrentSession(), $m)) {
                                        $defaultBsYear = (int) $m[1];
                                    }
                                    $configuredBsYears = \App\Models\AcademicYear::orderBy('year_bs', 'desc')
                                        ->pluck('year_bs')
                                        ->map(fn ($yr) => (int) $yr)
                                        ->toArray();
                                    $batchYears = array_unique(array_merge(
                                        $configuredBsYears,
                                        range($defaultBsYear + 1, $defaultBsYear - 10),
                                        $sr->year_admitted ? [(string) $sr->year_admitted] : []
                                    ));
                                    rsort($batchYears);
                                @endphp
                                <select name="year_admitted" data-placeholder="Choose..." id="year_admitted" class="select-search form-control">
                                    <option value=""></option>
                                    @foreach($batchYears as $y)
                                        <option {{ ((string) $sr->year_admitted === (string) $y) ? 'selected' : '' }} value="{{ $y }}">{{ $y }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-4">
                            <div class="form-group">
                                <label for="my_parent_id">{{ __('Parent') }}:</label>
                                <select data-placeholder="{{ __('Search Parent...') }}" name="my_parent_id" id="my_parent_id" class="form-control" data-smart-search="parent">
                                    <option value=""></option>
                                    @foreach($parents as $p)
                                        <option {{ ($sr->my_parent_id && Qs::hash($sr->my_parent_id) == Qs::hash($p->id)) ? 'selected' : '' }} value="{{ Qs::hash($p->id) }}">{{ $p->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>

                        <div class="col-md-4">
                            <div class="form-group">
                                <label for="dorm_id">{{ __('Dormitory') }}:</label>
                                <select data-placeholder="Choose..." name="dorm_id" id="dorm_id" class="select-search form-control">
                                    <option value=""></option>
                                    @foreach($dorms as $d)
                                        <option {{ ($sr->dorm_id == $d->id) ? 'selected' : '' }} value="{{ $d->id }}">{{ $d->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>

                        <div class="col-md-4">
                            <div class="form-group">
                                <label for="dorm_room_no">{{ __('Dormitory Room No') }}:</label>
                                <input id="dorm_room_no" type="text" name="dorm_room_no" placeholder="Dormitory Room No" class="form-control" value="{{ $sr->dorm_room_no }}">
                            </div>
                        </div>
                    </div>
                </fieldset>

            </form>
        </div>
@endsection
