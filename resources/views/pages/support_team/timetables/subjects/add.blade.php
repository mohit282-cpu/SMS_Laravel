<div class="tab-pane fade" id="add-sub">
    <div class="col-md-8">
        @if($time_slots->isEmpty())
            <div class="alert alert-warning border-0">
                No time slots have been configured for this timetable yet. Please add time slots in the <strong>Manage Time Slots</strong> tab first.
            </div>
        @endif
        <form data-reload="page" class="ajax-store" method="post" action="{{ route('tt.store') }}">
            @csrf <input name="ttr_id" value="{{ $ttr->id }}" type="hidden">

            @if($ttr->exam_id)
                {{--EXAM DATE--}}
                <div class="form-group row">
                    <label class="col-lg-3 col-form-label font-weight-semibold">Exam Date <span
                                class="text-danger">*</span></label>
                    <div class="col-lg-9">
                        <input autocomplete="off" name="exam_date" value="{{ old('exam_date') }}" required type="text" class="form-control date-pick" placeholder="Select Date...">
                    </div>
                </div>

            @else
                {{--DAYS (Multi-day selection for fast routine building)--}}
                <div class="form-group row">
                    <label class="col-lg-3 col-form-label font-weight-semibold">Day(s) <span class="text-danger">*</span></label>

                    <div class="col-lg-9">
                        <div class="d-flex flex-wrap align-items-center justify-content-between mb-2">
                            <small class="text-muted">Check one or multiple days to assign this period at once.</small>
                            <button type="button" id="tt-select-school-days" class="btn btn-sm btn-light border">Select Sun–Fri</button>
                        </div>
                        <div class="border rounded p-2 bg-light d-flex flex-wrap" style="gap: 0.75rem 1.25rem;">
                            @foreach(Qs::getDaysOfTheWeek() as $dw)
                                <div class="custom-control custom-checkbox">
                                    <input type="checkbox" class="custom-control-input tt-day-cb" id="tt-day-{{ $loop->index }}" name="days[]" value="{{ $dw }}" {{ in_array($dw, (array) old('days', [])) ? 'checked' : '' }}>
                                    <label class="custom-control-label font-weight-medium" for="tt-day-{{ $loop->index }}">{{ $dw }}</label>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>

            @endif

            {{--SUBJECT--}}
            <div class="form-group row">
                <label for="subject_id" class="col-lg-3 col-form-label font-weight-semibold">Subject
                    <span class="text-danger">*</span></label>
                <div class="col-lg-9">
                    <select required data-placeholder="Select Subject"
                            class="form-control select-search" name="subject_id" id="subject_id">
                        <option value=""></option>
                        @foreach($subjects as $sub)
                            <option {{ old('subject_id') == $sub->id ? 'selected' : '' }} value="{{ $sub->id }}">{{ $sub->name }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            {{--TIME SLOT--}}
            <div class="form-group row">

                <label for="ts_id" class="col-lg-3 col-form-label font-weight-semibold">Time Slot <span
                            class="text-danger">*</span></label>

                <div class="col-lg-9">
                    <select data-placeholder="Select Time..." required class="select form-control" name="ts_id"
                            id="ts_id">

                        <option value=""></option>
                        @foreach($time_slots as $tms)
                            <option {{ old('ts_id') == $tms->id ? 'selected' : '' }} value="{{ $tms->id }}">{{ $tms->full }}</option>
                        @endforeach
                    </select>
                </div>
            </div>


            <div class="text-right">
                <button type="submit" class="btn btn-primary">Submit form <i class="icon-paperplane ml-2"></i></button>
            </div>
        </form>
    </div>

</div>
