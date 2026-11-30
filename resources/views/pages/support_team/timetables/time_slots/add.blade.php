@if(Qs::userIsTeamSA())
<div class="row">
    <div class="col-md-12">
        <div class="alert alert-info text-center">
            <span>You can Add New Time Slots or Choose To Use Existing Time Slots of Another Timetable. <strong>NB:</strong> Using Existing Time Slots Resets The Current Timetable</span>
        </div>
    </div>

    <div class="col-md-6">
        <div class="card">
            <div class="card-header header-elements-inline bg-danger">
                <h6 class="font-weight-bold card-title">Add Time Slots</h6>
                {!! Qs::getPanelOptions() !!}
            </div>

            <div class="card-body">
                <div class="col-md-12">
                    <form data-reload="page" class="ajax-store" method="post" action="{{ route('ts.store') }}">
                        @csrf
                        <input name="ttr_id" value="{{ $ttr->id }}" type="hidden">

                        {{--TIME BEGIN & END (Simple 2-input picker)--}}
                        <div class="row">
                            <div class="col-sm-6 form-group">
                                <label for="time_from_input" class="font-weight-semibold">{{ __('Start Time') }} <span class="text-danger">*</span></label>
                                <input type="time" id="time_from_input" name="time_from_input" value="{{ old('time_from_input', '09:00') }}" required class="form-control">
                            </div>

                            <div class="col-sm-6 form-group">
                                <label for="time_to_input" class="font-weight-semibold">{{ __('End Time') }} <span class="text-danger">*</span></label>
                                <input type="time" id="time_to_input" name="time_to_input" value="{{ old('time_to_input', '09:45') }}" required class="form-control">
                            </div>
                        </div>

                        <div class="text-right">
                            <button type="submit" class="btn btn-primary">{{ __('Add Time Slot') }} <i class="icon-paperplane ml-2"></i></button>
                        </div>
                    </form>
                </div>
            </div>

        </div>
    </div>

    <div class="col-md-6">
        <div class="card">
            <div class="card-header header-elements-inline bg-dark">
                <h6 class="font-weight-bold card-title">Use Existing Time Slots</h6>
                {!! Qs::getPanelOptions() !!}
            </div>

            <div class="card-body">
                <div class="col-md-12">
                    <form method="post" action="{{ route('ts.use', $ttr->id) }}">
                        @csrf

                        {{--TIME BEGIN--}}
                        <div class="form-group row">
                            <label for="ttr_id" class="col-lg-4 col-form-label font-weight-semibold">Select Existing Time Slots <span class="text-danger">*</span></label>

                            <div class="col-lg-8">
                                <select id="ttr_id" data-placeholder="Select..." required class="select-search form-control" name="ttr_id">

                                    <option value=""></option>
                                    @foreach($ts_existing as $ttr_ts)
                                        <option value="{{ $ttr_ts->id }}">{{ $ttr_ts->name }}</option>
                                    @endforeach
                                </select>
                            </div>

                        </div>

                        <div class="text-right">
                            <button type="submit" class="btn btn-success">Submit form <i class="icon-paperplane ml-2"></i></button>
                        </div>
                    </form>
                </div>
            </div>

        </div>
    </div>
</div>
@else
<div class="alert alert-info border-0">
    Time slots are managed by School Administrators. You can view the configured time slots below and schedule subjects in the <strong>Add Subject</strong> / <strong>Edit Subjects</strong> tabs.
</div>
@endif
