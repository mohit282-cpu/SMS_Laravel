@extends('layouts.master')
@section('page_title', 'Manage TimeTable Record')
@section('content')

    <div class="card">
        <div class="card-header header-elements-inline">
            <h2 class="card-title font-weight-bold mb-0" style="font-size: 1.1rem;"><i class="icon-calendar mr-2" style="color: #FF5700;"></i>{{ $ttr->name }} &bull; {{ optional($my_class)->name }} ({{ $ttr->year }})</h2>
            {!! Qs::getPanelOptions() !!}
        </div>

        <div class="card-body">
            <ul class="nav nav-tabs nav-tabs-highlight">
                <li class="nav-item"><a href="#manage-ts" class="nav-link active" data-toggle="tab">1. Time Slots ({{ $time_slots->count() }})</a></li>
                <li class="nav-item"><a href="#add-sub" class="nav-link" data-toggle="tab">2. Add Subjects</a></li>
                <li class="nav-item"><a href="#edit-subs" class="nav-link" data-toggle="tab">3. Edit Subjects ({{ $tts->count() }})</a></li>
                <li class="nav-item"><a target="_blank" href="{{ route('ttr.show', $ttr->id) }}" class="nav-link"><i class="icon-eye mr-1"></i> View TimeTable</a></li>
            </ul>

            <div class="tab-content">
                {{--Add Time Slots--}}
                @include('pages.support_team.timetables.time_slots.index')
                {{--Add Subject--}}
                @include('pages.support_team.timetables.subjects.add')
                {{--Edit Subject--}}
                @include('pages.support_team.timetables.subjects.edit')
            </div>

            {{-- Live Weekly / Exam Routine Preview --}}
            @if($time_slots->isNotEmpty() && $tts->isNotEmpty())
                <div class="mt-4 pt-3 border-top">
                    <h6 class="font-weight-bold text-dark mb-2">
                        <i class="icon-table2 mr-1 text-primary"></i> {{ __('Current Routine Overview') }}
                    </h6>
                    <div class="table-responsive">
                        <table class="table table-bordered table-sm text-center mb-0">
                            <thead class="thead-light">
                                <tr>
                                    <th class="text-left">{{ $ttr->exam_id ? __('Exam Date') : __('Day') }}</th>
                                    @foreach($time_slots as $slot)
                                        <th>{{ $slot->full }}</th>
                                    @endforeach
                                </tr>
                            </thead>
                            <tbody>
                                @php
                                    $gridDays = $ttr->exam_id
                                        ? $tts->unique('exam_date')->pluck('exam_date')->filter()
                                        : collect(Qs::getDaysOfTheWeek())->filter(function($d) use ($tts) { return $tts->where('day', $d)->isNotEmpty(); });
                                    $dayCol = $ttr->exam_id ? 'exam_date' : 'day';
                                @endphp
                                @foreach($gridDays as $gDay)
                                    <tr>
                                        <td class="text-left font-weight-semibold">{{ $gDay }}</td>
                                        @foreach($time_slots as $slot)
                                            @php $cell = $tts->where('ts_id', $slot->id)->where($dayCol, $gDay)->first(); @endphp
                                            <td>{{ optional(optional($cell)->subject)->name ?? '—' }}</td>
                                        @endforeach
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            @endif
        </div>
    </div>

    {{--TimeTable Manage Ends--}}

@endsection

@section('scripts')
<script>
    $(function() {
        $('#tt-select-school-days').on('click', function() {
            var $cbs = $('.tt-day-cb');
            var schoolDays = ['Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday'];
            var allSchoolChecked = true;
            $cbs.each(function() {
                if (schoolDays.indexOf($(this).val()) !== -1 && !$(this).is(':checked')) {
                    allSchoolChecked = false;
                }
            });
            $cbs.each(function() {
                if (schoolDays.indexOf($(this).val()) !== -1) {
                    $(this).prop('checked', !allSchoolChecked);
                }
            });
        });
    });
</script>
@endsection
