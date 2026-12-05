@php
    $sch = $scheme ?? ($m->subject ? $m->subject->getEffectiveScheme() : [
        'has_theory' => true,
        'has_practical' => false,
        'use_internal_final' => false,
        'theory_internal_max' => 0, 'theory_internal_pass' => 0,
        'theory_final_max' => 100, 'theory_final_pass' => 40,
        'theory_max' => 100, 'theory_pass' => 40,
        'practical_internal_max' => 0, 'practical_internal_pass' => 0,
        'practical_final_max' => 0, 'practical_final_pass' => 0,
        'practical_max' => 0, 'practical_pass' => 0,
        'total_max' => 100, 'total_pass' => 40,
    ]);
    $hasTheory = (bool) ($sch['has_theory'] ?? true);
    $hasPractical = (bool) ($sch['has_practical'] ?? false);
    $useIF = (bool) ($sch['use_internal_final'] ?? false);

    $showTInt = $hasTheory && $useIF && (float) ($sch['theory_internal_max'] ?? 0) > 0;
    $showTFin = $hasTheory && $useIF && (float) ($sch['theory_final_max'] ?? 0) > 0;
    $showPInt = $hasPractical && $useIF && (float) ($sch['practical_internal_max'] ?? 0) > 0;
    $showPFin = $hasPractical && $useIF && (float) ($sch['practical_final_max'] ?? 0) > 0;

    $tColspan = $hasTheory ? ($useIF ? (($showTInt ? 1 : 0) + ($showTFin ? 1 : 0) + 1) : 1) : 0;
    $pColspan = $hasPractical ? ($useIF ? (($showPInt ? 1 : 0) + ($showPFin ? 1 : 0) + 1) : 1) : 0;
@endphp

<style>
    .marks-entry-wrap .marks-num-input {
        min-height: 44px;
        min-width: 72px;
        font-weight: 600;
        text-align: center;
        border-radius: 8px;
    }
    .marks-entry-wrap .marks-num-input.is-fail-mark {
        background-color: #111827;
        color: #ffffff;
        border-color: #111827;
    }
    .marks-entry-wrap .marks-tap-box {
        min-width: 44px;
        min-height: 44px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        cursor: pointer;
        border-radius: 8px;
        padding: 0 8px;
    }
    .marks-entry-wrap .marks-mobile-label {
        display: none;
        font-size: 0.72rem;
        font-weight: 700;
        text-transform: uppercase;
        color: #64748b;
        margin-bottom: 4px;
    }
    .marks-entry-wrap .marks-table th,
    .marks-entry-wrap .marks-table td {
        vertical-align: middle;
    }
    @media (max-width: 991.98px) {
        .marks-entry-wrap .marks-table thead {
            display: none;
        }
        .marks-entry-wrap .marks-table,
        .marks-entry-wrap .marks-table tbody {
            display: block;
            width: 100%;
            border: none;
        }
        .marks-entry-wrap .marks-table tr.mark-student-row {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 0.65rem;
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 12px;
            padding: 0.9rem;
            margin-bottom: 0.85rem;
            box-shadow: 0 1px 3px rgba(15, 23, 42, 0.05);
        }
        .marks-entry-wrap .marks-table td {
            display: block;
            width: 100%;
            border: none !important;
            padding: 0.2rem 0 !important;
            text-align: left !important;
        }
        .marks-entry-wrap .marks-table td.col-sn {
            display: none;
        }
        .marks-entry-wrap .marks-table td.col-student {
            grid-column: 1 / -1;
            border-bottom: 1px solid #f1f5f9 !important;
            padding-bottom: 0.55rem !important;
            margin-bottom: 0.15rem;
        }
        .marks-entry-wrap .marks-table td.col-theory-total,
        .marks-entry-wrap .marks-table td.col-practical-total {
            grid-column: 1 / -1;
            display: flex;
            align-items: center;
            justify-content: space-between;
            background: #f8fafc;
            border-radius: 8px;
            padding: 0.45rem 0.65rem !important;
        }
        .marks-entry-wrap .marks-table td.col-grand {
            grid-column: 1 / 2;
        }
        .marks-entry-wrap .marks-table td.col-grade {
            grid-column: 2 / 3;
            text-align: right !important;
        }
        .marks-entry-wrap .marks-mobile-label {
            display: block;
        }
        .marks-entry-wrap .marks-table td.col-theory-total .marks-mobile-label,
        .marks-entry-wrap .marks-table td.col-practical-total .marks-mobile-label {
            margin-bottom: 0;
        }
        .marks-entry-wrap .marks-num-input {
            width: 100%;
            max-width: none !important;
        }
        .marks-entry-wrap .marks-tap-box {
            width: 100%;
            border: 1px solid #e2e8f0;
            background: #f8fafc;
            justify-content: flex-start;
            gap: 0.5rem;
        }
        .marks-entry-wrap .marks-submit-bar .btn {
            width: 100%;
            min-height: 46px;
        }
    }
</style>

{{-- Scheme Overview Bar --}}
<div class="d-flex flex-wrap align-items-center justify-content-between p-3 mb-3 rounded border bg-light" style="gap: 0.5rem;">
    <div class="font-size-sm">
        <span class="font-weight-bold text-dark mr-2">{{ __('Evaluation Scheme') }}:</span>
        @if($hasTheory)
            <span class="badge badge-primary mr-1">
                @if($useIF)
                    {{ __('Theory') }}:
                    @if($showTInt) I ({{ (float)$sch['theory_internal_max'] }}/{{ (float)$sch['theory_internal_pass'] }}) @endif
                    @if($showTInt && $showTFin) + @endif
                    @if($showTFin) F ({{ (float)$sch['theory_final_max'] }}/{{ (float)$sch['theory_final_pass'] }}) @endif
                    = {{ (float)$sch['theory_max'] }}
                @else
                    {{ __('Theory') }}: {{ (float)$sch['theory_max'] }} ({{ __('Pass') }} {{ (float)$sch['theory_pass'] }})
                @endif
            </span>
        @else
            <span class="badge badge-secondary mr-1">{{ __('Practical Only') }}</span>
        @endif
        @if($hasPractical)
            <span class="badge badge-info mr-1">
                @if($useIF)
                    {{ __('Practical') }}:
                    @if($showPInt) I ({{ (float)$sch['practical_internal_max'] }}/{{ (float)$sch['practical_internal_pass'] }}) @endif
                    @if($showPInt && $showPFin) + @endif
                    @if($showPFin) F ({{ (float)$sch['practical_final_max'] }}/{{ (float)$sch['practical_final_pass'] }}) @endif
                    = {{ (float)$sch['practical_max'] }}
                @else
                    {{ __('Practical') }}: {{ (float)$sch['practical_max'] }} ({{ __('Pass') }} {{ (float)$sch['practical_pass'] }})
                @endif
            </span>
        @elseif($hasTheory)
            <span class="badge badge-secondary">{{ __('Practical Exception — Theory Only') }}</span>
        @endif
    </div>
    <span class="badge badge-dark py-1 px-2">
        {{ __('Grand Full') }}: {{ (float)$sch['total_max'] }} | {{ __('Pass') }}: {{ (float)$sch['total_pass'] }}
    </span>
</div>

<form class="ajax-update marks-entry-wrap" action="{{ route('marks.update', [$exam_id, $my_class_id, $section_id, $subject_id]) }}" method="post" data-reload="page">
    @csrf @method('put')
    <div class="table-responsive">
        <table class="table table-bordered table-hover text-center marks-table">
            <thead>
                @if($useIF)
                    <tr class="bg-light">
                        <th rowspan="2" style="width: 44px;">#</th>
                        <th rowspan="2" class="text-left" style="min-width: 170px;">{{ __('Student') }}</th>
                        @if($hasTheory)
                            <th colspan="{{ $tColspan }}" class="bg-white text-primary">
                                {{ __('Theory') }} (Max {{ (float)$sch['theory_max'] }})
                            </th>
                        @endif
                        @if($hasPractical)
                            <th colspan="{{ $pColspan }}" class="bg-white text-info">
                                {{ __('Practical') }} (Max {{ (float)$sch['practical_max'] }})
                            </th>
                        @endif
                        <th rowspan="2">{{ __('Total') }}<br><small class="text-muted">({{ (float)$sch['total_max'] }})</small></th>
                        <th rowspan="2">{{ __('Grade / GPA') }}</th>
                        <th rowspan="2" style="width: 68px;">{{ __('Abs') }}</th>
                        <th rowspan="2" style="width: 68px;">{{ __('Exm') }}</th>
                    </tr>
                    <tr class="bg-light font-size-xs">
                        @if($hasTheory)
                            @if($showTInt)
                                <th>I <span class="text-muted">({{ (float)$sch['theory_internal_max'] }}/{{ (float)$sch['theory_internal_pass'] }})</span></th>
                            @endif
                            @if($showTFin)
                                <th>F <span class="text-muted">({{ (float)$sch['theory_final_max'] }}/{{ (float)$sch['theory_final_pass'] }})</span></th>
                            @endif
                            <th>T <span class="text-muted">({{ (float)$sch['theory_max'] }})</span></th>
                        @endif
                        @if($hasPractical)
                            @if($showPInt)
                                <th>I <span class="text-muted">({{ (float)$sch['practical_internal_max'] }}/{{ (float)$sch['practical_internal_pass'] }})</span></th>
                            @endif
                            @if($showPFin)
                                <th>F <span class="text-muted">({{ (float)$sch['practical_final_max'] }}/{{ (float)$sch['practical_final_pass'] }})</span></th>
                            @endif
                            <th>T <span class="text-muted">({{ (float)$sch['practical_max'] }})</span></th>
                        @endif
                    </tr>
                @else
                    <tr class="bg-light">
                        <th style="width: 44px;">#</th>
                        <th class="text-left" style="min-width: 170px;">{{ __('Student') }}</th>
                        @if($hasTheory)
                            <th class="bg-white text-primary">
                                {{ __('Theory') }}<br>
                                <small class="text-muted">({{ (float)$sch['theory_max'] }}/{{ (float)$sch['theory_pass'] }})</small>
                            </th>
                        @endif
                        @if($hasPractical)
                            <th class="bg-white text-info">
                                {{ __('Practical') }}<br>
                                <small class="text-muted">({{ (float)$sch['practical_max'] }}/{{ (float)$sch['practical_pass'] }})</small>
                            </th>
                        @endif
                        <th>{{ __('Total') }}<br><small class="text-muted">({{ (float)$sch['total_max'] }})</small></th>
                        <th>{{ __('Grade / GPA') }}</th>
                        <th style="width: 68px;">{{ __('Abs') }}</th>
                        <th style="width: 68px;">{{ __('Exm') }}</th>
                    </tr>
                @endif
            </thead>
            <tbody>
            @foreach($marks->sortBy('user.name') as $mk)
                @php
                    $tIntVal = $mk->theory_internal_mark;
                    $tFinVal = $mk->theory_final_mark;
                    if ($hasTheory && $useIF && $tIntVal === null && $tFinVal === null && $mk->theory_mark !== null) {
                        if ($showTFin) {
                            $tFinVal = $mk->theory_mark;
                        } else {
                            $tIntVal = $mk->theory_mark;
                        }
                    }
                    $tTotVal = $hasTheory
                        ? (($useIF && ($tIntVal !== null || $tFinVal !== null))
                            ? round((float)($tIntVal ?? 0) + (float)($tFinVal ?? 0), 2)
                            : $mk->theory_mark)
                        : null;

                    $pIntVal = $mk->practical_internal_mark;
                    $pFinVal = $mk->practical_final_mark;
                    if ($hasPractical && $useIF && $pIntVal === null && $pFinVal === null && $mk->practical_mark !== null) {
                        if ($showPInt) {
                            $pIntVal = $mk->practical_mark;
                        } else {
                            $pFinVal = $mk->practical_mark;
                        }
                    }
                    $pTotVal = $hasPractical
                        ? (($useIF && ($pIntVal !== null || $pFinVal !== null))
                            ? round((float)($pIntVal ?? 0) + (float)($pFinVal ?? 0), 2)
                            : $mk->practical_mark)
                        : null;
                @endphp
                <tr class="mark-student-row">
                    <td class="col-sn font-weight-semibold text-muted">{{ $loop->iteration }}</td>
                    <td class="col-student text-left">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <div class="font-weight-bold text-dark">{{ $mk->user->name }}</div>
                                <div class="font-size-xs text-muted">
                                    Adm: {{ $mk->user->student_record->adm_no ?? '—' }}
                                    @if(!empty($mk->user->student_record->roll_no))
                                        · Sym: {{ $mk->user->student_record->roll_no }}
                                    @endif
                                </div>
                            </div>
                            <span class="badge badge-light border d-lg-none">#{{ $loop->iteration }}</span>
                        </div>
                    </td>

                    @if($hasTheory)
                        @if($useIF)
                            @if($showTInt)
                                <td>
                                    <span class="marks-mobile-label">{{ __('Theory I') }} (Max {{ (float)$sch['theory_internal_max'] }})</span>
                                    <input title="{{ __('Theory Internal (I)') }}"
                                           min="0"
                                           max="{{ (float)$sch['theory_internal_max'] }}"
                                           step="0.5"
                                           data-pass="{{ (float)$sch['theory_internal_pass'] }}"
                                           class="form-control marks-num-input js-mark-input js-t-int"
                                           name="theory_internal_{{ $mk->id }}"
                                           value="{{ $tIntVal }}"
                                           type="number"
                                           {{ ($mk->is_absent || $mk->is_exempt) ? 'disabled' : '' }}>
                                </td>
                            @endif
                            @if($showTFin)
                                <td>
                                    <span class="marks-mobile-label">{{ __('Theory F') }} (Max {{ (float)$sch['theory_final_max'] }})</span>
                                    <input title="{{ __('Theory Final (F)') }}"
                                           min="0"
                                           max="{{ (float)$sch['theory_final_max'] }}"
                                           step="0.5"
                                           data-pass="{{ (float)$sch['theory_final_pass'] }}"
                                           class="form-control marks-num-input js-mark-input js-t-fin"
                                           name="theory_final_{{ $mk->id }}"
                                           value="{{ $tFinVal }}"
                                           type="number"
                                           {{ ($mk->is_absent || $mk->is_exempt) ? 'disabled' : '' }}>
                                </td>
                            @endif
                            <td class="col-theory-total">
                                <span class="marks-mobile-label">{{ __('Theory Total (T)') }}</span>
                                <span class="font-weight-bold text-dark js-t-total">{{ $tTotVal !== null ? $tTotVal : '—' }}</span>
                            </td>
                        @else
                            <td>
                                <span class="marks-mobile-label">{{ __('Theory') }} (Max {{ (float)$sch['theory_max'] }})</span>
                                <input title="{{ __('Theory Marks') }}"
                                       min="0"
                                       max="{{ (float)$sch['theory_max'] }}"
                                       step="0.5"
                                       data-pass="{{ (float)$sch['theory_pass'] }}"
                                       class="form-control marks-num-input js-mark-input js-t-direct"
                                       name="theory_{{ $mk->id }}"
                                       value="{{ $tTotVal }}"
                                       type="number"
                                       {{ ($mk->is_absent || $mk->is_exempt) ? 'disabled' : '' }}>
                            </td>
                        @endif
                    @endif

                    @if($hasPractical)
                        @if($useIF)
                            @if($showPInt)
                                <td>
                                    <span class="marks-mobile-label">{{ __('Practical I') }} (Max {{ (float)$sch['practical_internal_max'] }})</span>
                                    <input title="{{ __('Practical Internal (I)') }}"
                                           min="0"
                                           max="{{ (float)$sch['practical_internal_max'] }}"
                                           step="0.5"
                                           data-pass="{{ (float)$sch['practical_internal_pass'] }}"
                                           class="form-control marks-num-input js-mark-input js-p-int"
                                           name="practical_internal_{{ $mk->id }}"
                                           value="{{ $pIntVal }}"
                                           type="number"
                                           {{ ($mk->is_absent || $mk->is_exempt) ? 'disabled' : '' }}>
                                </td>
                            @endif
                            @if($showPFin)
                                <td>
                                    <span class="marks-mobile-label">{{ __('Practical F') }} (Max {{ (float)$sch['practical_final_max'] }})</span>
                                    <input title="{{ __('Practical Final (F)') }}"
                                           min="0"
                                           max="{{ (float)$sch['practical_final_max'] }}"
                                           step="0.5"
                                           data-pass="{{ (float)$sch['practical_final_pass'] }}"
                                           class="form-control marks-num-input js-mark-input js-p-fin"
                                           name="practical_final_{{ $mk->id }}"
                                           value="{{ $pFinVal }}"
                                           type="number"
                                           {{ ($mk->is_absent || $mk->is_exempt) ? 'disabled' : '' }}>
                                </td>
                            @endif
                            <td class="col-practical-total">
                                <span class="marks-mobile-label">{{ __('Practical Total (T)') }}</span>
                                <span class="font-weight-bold text-info js-p-total">{{ $pTotVal !== null ? $pTotVal : '—' }}</span>
                            </td>
                        @else
                            <td>
                                <span class="marks-mobile-label">{{ __('Practical') }} (Max {{ (float)$sch['practical_max'] }})</span>
                                <input title="{{ __('Practical Marks') }}"
                                       min="0"
                                       max="{{ (float)$sch['practical_max'] }}"
                                       step="0.5"
                                       data-pass="{{ (float)$sch['practical_pass'] }}"
                                       class="form-control marks-num-input js-mark-input js-p-direct"
                                       name="practical_{{ $mk->id }}"
                                       value="{{ $pTotVal }}"
                                       type="number"
                                       {{ ($mk->is_absent || $mk->is_exempt) ? 'disabled' : '' }}>
                            </td>
                        @endif
                    @endif

                    {{-- Grand Total --}}
                    <td class="col-grand">
                        <span class="marks-mobile-label">{{ __('Total Marks') }}</span>
                        <span class="font-weight-bold text-primary js-grand-total">
                            {{ $mk->is_absent ? 'ABS' : ($mk->is_exempt ? 'EXM' : ($mk->total_mark ?? '—')) }}
                        </span>
                    </td>

                    {{-- Grade & GPA --}}
                    <td class="col-grade">
                        <span class="marks-mobile-label">{{ __('Grade') }}</span>
                        <span class="badge {{ ($mk->grade_name === 'NG' || $mk->is_absent) ? 'badge-danger' : 'badge-success' }} p-1 px-2 font-weight-bold js-grade-badge">
                            {{ $mk->grade_name ?? ($mk->grade ? $mk->grade->name : '-') }}
                            @if($mk->gpa_point !== null)
                                ({{ number_format($mk->gpa_point, 2) }})
                            @endif
                        </span>
                    </td>

                    {{-- Absent Checkbox --}}
                    <td>
                        <label class="marks-tap-box mb-0">
                            <input type="checkbox" name="absent_{{ $mk->id }}" value="1" {{ $mk->is_absent ? 'checked' : '' }} class="status-absent" style="width: 18px; height: 18px;">
                            <span class="d-lg-none font-size-sm font-weight-semibold">{{ __('Absent') }}</span>
                        </label>
                    </td>

                    {{-- Exempt Checkbox --}}
                    <td>
                        <label class="marks-tap-box mb-0">
                            <input type="checkbox" name="exempt_{{ $mk->id }}" value="1" {{ $mk->is_exempt ? 'checked' : '' }} class="status-exempt" style="width: 18px; height: 18px;">
                            <span class="d-lg-none font-size-sm font-weight-semibold">{{ __('Exempt') }}</span>
                        </label>
                    </td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>

    <div class="text-right mt-3 marks-submit-bar">
        <button type="submit" class="btn btn-primary btn-lg font-weight-semibold shadow-sm" style="min-height: 44px; border-radius: 8px;">
            <i class="icon-floppy-disk mr-2"></i> {{ __('Save & Compute Grades') }}
        </button>
    </div>
</form>

<script>
    (function() {
        function updateRowMarks(row) {
            var absCb = row.querySelector('.status-absent');
            var exmCb = row.querySelector('.status-exempt');
            var isAbs = absCb && absCb.checked;
            var isExm = exmCb && exmCb.checked;
            var numInputs = row.querySelectorAll('.js-mark-input');

            for (var i = 0; i < numInputs.length; i++) {
                numInputs[i].disabled = (isAbs || isExm);
                var pass = parseFloat(numInputs[i].dataset.pass || '0');
                var raw = numInputs[i].value.trim();
                if (!isAbs && !isExm && raw !== '' && pass > 0 && parseFloat(raw) < pass) {
                    numInputs[i].classList.add('is-fail-mark');
                } else {
                    numInputs[i].classList.remove('is-fail-mark');
                }
            }

            var tDirEl = row.querySelector('.js-t-direct');
            var tIntEl = row.querySelector('.js-t-int');
            var tFinEl = row.querySelector('.js-t-fin');
            var pDirEl = row.querySelector('.js-p-direct');
            var pIntEl = row.querySelector('.js-p-int');
            var pFinEl = row.querySelector('.js-p-fin');

            function parseNum(el) {
                return (el && el.value.trim() !== '') ? parseFloat(el.value) : null;
            }

            var tTot = null;
            if (tDirEl) {
                tTot = parseNum(tDirEl);
            } else {
                var tInt = parseNum(tIntEl);
                var tFin = parseNum(tFinEl);
                if (tInt !== null || tFin !== null) {
                    tTot = +((tInt || 0) + (tFin || 0)).toFixed(2);
                }
            }

            var pTot = null;
            if (pDirEl) {
                pTot = parseNum(pDirEl);
            } else {
                var pInt = parseNum(pIntEl);
                var pFin = parseNum(pFinEl);
                if (pInt !== null || pFin !== null) {
                    pTot = +((pInt || 0) + (pFin || 0)).toFixed(2);
                }
            }

            var tTotSpan = row.querySelector('.js-t-total');
            var pTotSpan = row.querySelector('.js-p-total');
            var grandSpan = row.querySelector('.js-grand-total');

            if (isAbs) {
                if (tTotSpan) tTotSpan.textContent = 'ABS';
                if (pTotSpan) pTotSpan.textContent = 'ABS';
                if (grandSpan) grandSpan.textContent = 'ABS';
                return;
            }
            if (isExm) {
                if (tTotSpan) tTotSpan.textContent = 'EXM';
                if (pTotSpan) pTotSpan.textContent = 'EXM';
                if (grandSpan) grandSpan.textContent = 'EXM';
                return;
            }

            if (tTotSpan) tTotSpan.textContent = tTot !== null ? tTot : '—';
            if (pTotSpan) pTotSpan.textContent = pTot !== null ? pTot : '—';
            if (grandSpan) {
                var grand = (tTot !== null || pTot !== null) ? +((tTot || 0) + (pTot || 0)).toFixed(2) : null;
                grandSpan.textContent = grand !== null ? grand : '—';
            }
        }

        document.addEventListener('input', function(e) {
            if (e.target && e.target.classList.contains('js-mark-input')) {
                var row = e.target.closest('.mark-student-row');
                if (row) updateRowMarks(row);
            }
        });

        document.addEventListener('change', function(e) {
            if (e.target && (e.target.classList.contains('status-absent') || e.target.classList.contains('status-exempt'))) {
                var row = e.target.closest('.mark-student-row');
                if (!row) return;
                if (e.target.classList.contains('status-absent') && e.target.checked) {
                    var exm = row.querySelector('.status-exempt');
                    if (exm) exm.checked = false;
                }
                if (e.target.classList.contains('status-exempt') && e.target.checked) {
                    var abs = row.querySelector('.status-absent');
                    if (abs) abs.checked = false;
                }
                updateRowMarks(row);
            }
        });

        function initRows() {
            var rows = document.querySelectorAll('.mark-student-row');
            for (var i = 0; i < rows.length; i++) {
                updateRowMarks(rows[i]);
            }
        }

        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', initRows);
        } else {
            initRows();
        }
    })();
</script>
