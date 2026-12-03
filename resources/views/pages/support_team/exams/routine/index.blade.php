@extends('layouts.master')
@section('page_title', __('Exam Routine') . ' — ' . $exam->name)
@section('content')

    {{-- Executive Header --}}
    <div class="card sms-card mb-4">
        <div class="card-body p-3 p-md-4">
            <div class="d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center" style="gap: 1rem;">
                <div class="d-flex align-items-center">
                    <a href="{{ route('exams.index') }}" class="btn btn-light btn-icon mr-3 shadow-sm" style="border-radius: 10px;" title="{{ __('Back to Examinations') }}">
                        <i class="icon-arrow-left7"></i>
                    </a>
                    <div>
                        <h3 class="font-weight-bold mb-1 text-dark" style="font-size: 1.3rem; letter-spacing: -0.01em;">
                            {{ __('Exam Routine') }}: {{ $exam->name }}
                        </h3>
                        <p class="text-muted mb-0 font-size-sm">
                            <span class="badge badge-primary mr-1">{{ __('Term') }} {{ $exam->term }}</span>
                            <span class="badge badge-light border mr-1">{{ $exam->year }}</span>
                            @if($exam->start_date_bs)
                                <span class="badge badge-light border text-dark">
                                    <i class="icon-calendar22 mr-1 text-primary"></i>{{ $exam->start_date_bs }}@if($exam->end_date_bs && $exam->end_date_bs !== $exam->start_date_bs) &ndash; {{ $exam->end_date_bs }}@endif BS
                                </span>
                            @endif
                        </p>
                    </div>
                </div>

                <div class="d-flex flex-wrap align-items-center w-100 w-md-auto" style="gap: 0.5rem;">
                    @if($selectedClass)
                        <a href="{{ route('exams.routine.print', ['exam' => $exam->id, 'class_id' => $selectedClass->id]) }}" target="_blank" class="btn btn-outline-primary btn-sm font-weight-semibold shadow-sm flex-fill flex-md-grow-0" style="border-radius: 8px;">
                            <i class="icon-printer mr-1"></i>{{ __('Print') }} {{ $selectedClass->name }}
                        </a>
                    @endif
                    <a href="{{ route('exams.routine.print', ['exam' => $exam->id]) }}" target="_blank" class="btn btn-primary btn-sm font-weight-semibold shadow-sm flex-fill flex-md-grow-0" style="border-radius: 8px;">
                        <i class="icon-printer2 mr-1"></i>{{ __('Print All Classes') }}
                    </a>
                </div>
            </div>
        </div>
    </div>

    {{-- Class Switcher --}}
    <div class="card sms-card border-0 shadow-sm mb-4" style="border-radius: 14px;">
        <div class="card-body p-3">
            <div class="d-flex flex-column flex-sm-row justify-content-between align-items-start align-items-sm-center mb-2" style="gap: 0.5rem;">
                <span class="font-weight-bold text-dark font-size-sm text-uppercase">{{ __('Select Class to Manage Routine') }}</span>
                <span class="text-muted font-size-xs">{{ __('Click any class to add or edit its subject exam dates') }}</span>
            </div>
            <div class="d-flex flex-wrap" style="gap: 0.45rem;">
                @foreach($classes as $cls)
                    @php
                        $count = (int) ($routineCounts[$cls->id] ?? 0);
                        $isActive = $selectedClass && $selectedClass->id === $cls->id;
                    @endphp
                    <a href="{{ route('exams.routine.index', ['exam' => $exam->id, 'class_id' => $cls->id]) }}"
                       class="btn btn-sm {{ $isActive ? 'btn-primary shadow-sm' : 'btn-light border' }} font-weight-semibold"
                       style="border-radius: 8px;">
                        {{ $cls->name }}
                        <span class="badge {{ $isActive ? 'badge-light text-primary' : ($count > 0 ? 'badge-success' : 'badge-secondary') }} badge-pill ml-1">{{ $count }}</span>
                    </a>
                @endforeach
            </div>
        </div>
    </div>

    @if(!$selectedClass)
        <div class="alert alert-warning border-0 shadow-sm" style="border-radius: 12px;">
            {{ __('No classes found. Please create classes first before setting up exam routines.') }}
        </div>
    @else
        <div class="row">
            {{-- Add / Update Subject Schedule Form --}}
            <div class="col-lg-5 mb-4">
                <div class="card sms-card border-0 shadow-sm h-100" style="border-radius: 14px;">
                    <div class="card-header bg-white border-bottom py-3">
                        <h5 class="card-title font-weight-bold mb-0 text-dark">
                            <i class="icon-plus2 mr-2 text-primary"></i>{{ __('Schedule Subject') }} — {{ $selectedClass->name }}
                        </h5>
                    </div>
                    <div class="card-body p-3 p-md-4">
                        @if($subjects->isEmpty())
                            <div class="alert alert-info border-0 mb-0" style="border-radius: 10px;">
                                {{ __('No subjects are assigned to this class yet.') }}
                                <a href="{{ route('subjects.index') }}" class="font-weight-bold">{{ __('Add Subjects') }}</a>
                            </div>
                        @else
                            <form method="post" action="{{ route('exams.routine.store', $exam->id) }}">
                                @csrf
                                <input type="hidden" name="my_class_id" value="{{ $selectedClass->id }}">

                                <div class="form-group mb-3">
                                    <label for="subject_id" class="font-weight-semibold">{{ __('Subject') }}: <span class="text-danger">*</span></label>
                                    <select name="subject_id" id="subject_id" class="form-control select-search" required>
                                        <option value="">{{ __('Select Subject') }}</option>
                                        @foreach($subjects as $sub)
                                            <option value="{{ $sub->id }}" {{ old('subject_id') == $sub->id ? 'selected' : '' }}>
                                                {{ $sub->name }} @if($sub->slug) ({{ $sub->slug }}) @endif
                                            </option>
                                        @endforeach
                                    </select>
                                </div>

                                <div class="form-group mb-3">
                                    <label for="exam_date_bs" class="font-weight-semibold">{{ __('Exam Date (BS)') }}: <span class="text-danger">*</span></label>
                                    <input type="text" name="exam_date_bs" id="exam_date_bs" class="form-control nepali-datepicker" value="{{ old('exam_date_bs', $exam->start_date_bs) }}" required placeholder="YYYY-MM-DD (e.g. 2083-09-10)">
                                    <span class="form-text text-muted font-size-xs">{{ __('English (AD) date and weekday are calculated automatically.') }}</span>
                                </div>

                                <div class="row">
                                    <div class="col-6 form-group mb-3">
                                        <label for="start_time" class="font-weight-semibold">{{ __('Start Time') }}: <span class="text-danger">*</span></label>
                                        <input type="text" name="start_time" id="start_time" class="form-control" value="{{ old('start_time', '10:00 AM') }}" required placeholder="10:00 AM">
                                    </div>
                                    <div class="col-6 form-group mb-3">
                                        <label for="end_time" class="font-weight-semibold">{{ __('End Time') }}: <span class="text-danger">*</span></label>
                                        <input type="text" name="end_time" id="end_time" class="form-control" value="{{ old('end_time', '01:00 PM') }}" required placeholder="01:00 PM">
                                    </div>
                                </div>

                                <div class="form-group mb-3">
                                    <label for="room_no" class="font-weight-semibold">{{ __('Room / Hall (Optional)') }}:</label>
                                    <input type="text" name="room_no" id="room_no" class="form-control" value="{{ old('room_no') }}" placeholder="{{ __('e.g. Hall A / Room 102') }}">
                                </div>

                                <div class="form-group mb-4">
                                    <label for="instructions" class="font-weight-semibold">{{ __('Remarks / Notes (Optional)') }}:</label>
                                    <input type="text" name="instructions" id="instructions" class="form-control" value="{{ old('instructions') }}" placeholder="{{ __('e.g. Bring geometry box / Practical included') }}">
                                </div>

                                <button type="submit" class="btn btn-primary font-weight-semibold w-100 py-2 shadow-sm" style="border-radius: 8px;">
                                    <i class="icon-checkmark4 mr-1"></i>{{ __('Save to Routine') }}
                                </button>
                            </form>
                        @endif
                    </div>
                </div>
            </div>

            {{-- Routine Table / Mobile Cards --}}
            <div class="col-lg-7 mb-4">
                <div class="card sms-card border-0 shadow-sm h-100" style="border-radius: 14px;">
                    <div class="card-header bg-white border-bottom py-3 d-flex justify-content-between align-items-center">
                        <h5 class="card-title font-weight-bold mb-0 text-dark">
                            <i class="icon-calendar2 mr-2 text-primary"></i>{{ $selectedClass->name }} {{ __('Routine') }}
                            <span class="badge badge-primary badge-pill ml-1">{{ $routines->count() }}</span>
                        </h5>
                        @if($routines->isNotEmpty())
                            <a href="{{ route('exams.routine.print', ['exam' => $exam->id, 'class_id' => $selectedClass->id]) }}" target="_blank" class="btn btn-outline-primary btn-sm font-weight-semibold" style="border-radius: 8px;">
                                <i class="icon-printer mr-1"></i>{{ __('Print Routine') }}
                            </a>
                        @endif
                    </div>

                    <div class="card-body p-3">
                        @if($routines->isEmpty())
                            <div class="text-center py-5 text-muted">
                                <i class="icon-calendar2 icon-3x mb-2 d-block" style="opacity: 0.35;"></i>
                                <div class="font-weight-semibold">{{ __('No subjects scheduled for :class yet.', ['class' => $selectedClass->name]) }}</div>
                                <div class="font-size-sm">{{ __('Use the form on the left to add exam dates and times.') }}</div>
                            </div>
                        @else
                            {{-- Desktop Table --}}
                            <div class="table-responsive d-none d-md-block">
                                <table class="table table-hover table-striped mb-0">
                                    <thead class="thead-light">
                                    <tr>
                                        <th>#</th>
                                        <th>{{ __('Date (BS / AD)') }}</th>
                                        <th>{{ __('Subject') }}</th>
                                        <th>{{ __('Time') }}</th>
                                        <th>{{ __('Room') }}</th>
                                        <th class="text-right">{{ __('Action') }}</th>
                                    </tr>
                                    </thead>
                                    <tbody>
                                    @foreach($routines as $r)
                                        <tr>
                                            <td>{{ $loop->iteration }}</td>
                                            <td>
                                                <div class="font-weight-bold text-dark">{{ $r->exam_date_bs }} BS</div>
                                                @if($r->exam_date)
                                                    <div class="font-size-xs text-muted">{{ $r->exam_date->format('D, d M Y') }}</div>
                                                @endif
                                            </td>
                                            <td>
                                                <div class="font-weight-bold text-primary">{{ $r->subject->name ?? '—' }}</div>
                                                @if($r->instructions)
                                                    <div class="font-size-xs text-muted">{{ $r->instructions }}</div>
                                                @endif
                                            </td>
                                            <td class="font-size-sm">{{ $r->start_time }} &ndash; {{ $r->end_time }}</td>
                                            <td>{{ $r->room_no ?: '—' }}</td>
                                            <td class="text-right text-nowrap">
                                                <button type="button" class="btn btn-outline-primary btn-xs mr-1"
                                                        onclick="openEditRoutine({{ $r->id }}, '{{ addslashes($r->subject->name ?? '') }}', '{{ addslashes($r->exam_date_bs) }}', '{{ addslashes($r->start_time) }}', '{{ addslashes($r->end_time) }}', '{{ addslashes($r->room_no ?? '') }}', '{{ addslashes($r->instructions ?? '') }}')">
                                                    <i class="icon-pencil"></i>
                                                </button>
                                                <form method="post" action="{{ route('exams.routine.destroy', $r->id) }}" class="d-inline" onsubmit="return confirm('{{ __('Remove this subject from the routine?') }}');">
                                                    @csrf @method('DELETE')
                                                    <button type="submit" class="btn btn-outline-danger btn-xs"><i class="icon-trash"></i></button>
                                                </form>
                                            </td>
                                        </tr>
                                    @endforeach
                                    </tbody>
                                </table>
                            </div>

                            {{-- Mobile Cards --}}
                            <div class="d-md-none">
                                @foreach($routines as $r)
                                    <div class="card border shadow-none mb-2" style="border-radius: 12px;">
                                        <div class="card-body p-3">
                                            <div class="d-flex justify-content-between align-items-start mb-1">
                                                <div class="font-weight-bold text-primary">{{ $r->subject->name ?? '—' }}</div>
                                                <span class="badge badge-light border">{{ $r->exam_date_bs }} BS</span>
                                            </div>
                                            <div class="font-size-sm text-dark mb-1">
                                                <i class="icon-watch2 mr-1 text-muted"></i>{{ $r->start_time }} &ndash; {{ $r->end_time }}
                                                @if($r->exam_date)
                                                    <span class="text-muted">({{ $r->exam_date->format('D, d M') }})</span>
                                                @endif
                                            </div>
                                            @if($r->room_no || $r->instructions)
                                                <div class="font-size-xs text-muted mb-2">
                                                    @if($r->room_no) {{ __('Room') }}: {{ $r->room_no }} @endif
                                                    @if($r->room_no && $r->instructions) &bull; @endif
                                                    @if($r->instructions) {{ $r->instructions }} @endif
                                                </div>
                                            @endif
                                            <div class="d-flex" style="gap: 0.5rem;">
                                                <button type="button" class="btn btn-outline-primary btn-sm flex-fill"
                                                        onclick="openEditRoutine({{ $r->id }}, '{{ addslashes($r->subject->name ?? '') }}', '{{ addslashes($r->exam_date_bs) }}', '{{ addslashes($r->start_time) }}', '{{ addslashes($r->end_time) }}', '{{ addslashes($r->room_no ?? '') }}', '{{ addslashes($r->instructions ?? '') }}')"
                                                        style="border-radius: 8px;">
                                                    <i class="icon-pencil mr-1"></i>{{ __('Edit') }}
                                                </button>
                                                <form method="post" action="{{ route('exams.routine.destroy', $r->id) }}" class="flex-fill" onsubmit="return confirm('{{ __('Remove this subject from the routine?') }}');">
                                                    @csrf @method('DELETE')
                                                    <button type="submit" class="btn btn-outline-danger btn-sm w-100" style="border-radius: 8px;">
                                                        <i class="icon-trash mr-1"></i>{{ __('Remove') }}
                                                    </button>
                                                </form>
                                            </div>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    @endif

    {{-- Edit Routine Entry Modal --}}
    <div id="editRoutineModal" class="modal fade" tabindex="-1" role="dialog" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered" role="document">
            <div class="modal-content" style="border-radius: 14px; overflow: hidden;">
                <div class="modal-header bg-white border-bottom py-3">
                    <h5 class="modal-title font-weight-bold text-dark" id="editRoutineModalTitle">{{ __('Edit Routine Entry') }}</h5>
                    <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
                </div>
                <form id="editRoutineForm" method="post" action="">
                    @csrf @method('PUT')
                    <div class="modal-body p-3 p-sm-4">
                        <div class="form-group mb-3">
                            <label class="font-weight-semibold">{{ __('Exam Date (BS)') }}: <span class="text-danger">*</span></label>
                            <input type="text" name="exam_date_bs" id="edit_exam_date_bs" class="form-control nepali-datepicker" required>
                        </div>
                        <div class="row">
                            <div class="col-6 form-group mb-3">
                                <label class="font-weight-semibold">{{ __('Start Time') }}: <span class="text-danger">*</span></label>
                                <input type="text" name="start_time" id="edit_start_time" class="form-control" required>
                            </div>
                            <div class="col-6 form-group mb-3">
                                <label class="font-weight-semibold">{{ __('End Time') }}: <span class="text-danger">*</span></label>
                                <input type="text" name="end_time" id="edit_end_time" class="form-control" required>
                            </div>
                        </div>
                        <div class="form-group mb-3">
                            <label class="font-weight-semibold">{{ __('Room / Hall') }}:</label>
                            <input type="text" name="room_no" id="edit_room_no" class="form-control">
                        </div>
                        <div class="form-group mb-0">
                            <label class="font-weight-semibold">{{ __('Remarks / Notes') }}:</label>
                            <input type="text" name="instructions" id="edit_instructions" class="form-control">
                        </div>
                    </div>
                    <div class="modal-footer bg-light border-top py-2 px-3 px-sm-4">
                        <button type="button" class="btn btn-light border" data-dismiss="modal">{{ __('Cancel') }}</button>
                        <button type="submit" class="btn btn-primary font-weight-semibold px-4">{{ __('Update Schedule') }}</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

@endsection

@section('scripts')
<script>
    function openEditRoutine(id, subjectName, dateBs, startTime, endTime, roomNo, instructions) {
        var actionTpl = '{{ route('exams.routine.update', ':id') }}';
        document.getElementById('editRoutineForm').action = actionTpl.replace(':id', id);
        document.getElementById('editRoutineModalTitle').textContent = '{{ __('Edit Schedule') }}: ' + subjectName;
        document.getElementById('edit_exam_date_bs').value = dateBs;
        document.getElementById('edit_start_time').value = startTime;
        document.getElementById('edit_end_time').value = endTime;
        document.getElementById('edit_room_no').value = roomNo;
        document.getElementById('edit_instructions').value = instructions;
        $('#editRoutineModal').modal('show');
    }
</script>
@endsection
