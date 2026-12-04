@php
    $isPrintMode = $printMode ?? false;
    $fmtMark = function ($val) {
        if ($val === null || $val === '') {
            return '—';
        }
        $num = (float) $val;
        return fmod($num, 1.0) === 0.0 ? (string) (int) round($num) : rtrim(rtrim(number_format($num, 2, '.', ''), '0'), '.');
    };

    $getSubLayout = function (array $sch): array {
        $hasT = (bool) ($sch['has_theory'] ?? true);
        $hasP = (bool) ($sch['has_practical'] ?? false);
        $useIF = (bool) ($sch['use_internal_final'] ?? false);

        $tInt = $hasT && $useIF && (float) ($sch['theory_internal_max'] ?? 0) > 0;
        $tFin = $hasT && $useIF && (float) ($sch['theory_final_max'] ?? 0) > 0;
        $tCols = $hasT ? ($useIF ? (($tInt ? 1 : 0) + ($tFin ? 1 : 0) + 1) : 1) : 0;

        $pInt = $hasP && $useIF && (float) ($sch['practical_internal_max'] ?? 0) > 0;
        $pFin = $hasP && $useIF && (float) ($sch['practical_final_max'] ?? 0) > 0;
        $pCols = $hasP ? ($useIF ? (($pInt ? 1 : 0) + ($pFin ? 1 : 0) + 1) : 1) : 0;

        return [
            'has_theory' => $hasT,
            'has_practical' => $hasP,
            'use_if' => $useIF,
            't_int' => $tInt,
            't_fin' => $tFin,
            't_cols' => $tCols,
            'p_int' => $pInt,
            'p_fin' => $pFin,
            'p_cols' => $pCols,
            'total_cols' => $tCols + $pCols,
        ];
    };

    $subLayouts = [];
    $totalSubCols = 0;
    foreach ($subjects as $sub) {
        $sch = $subject_schemes[$sub->id] ?? $sub->getEffectiveScheme();
        $lay = $getSubLayout($sch);
        $subLayouts[$sub->id] = ['scheme' => $sch, 'layout' => $lay];
        $totalSubCols += $lay['total_cols'];
    }

    $settingsMap = (isset($s) && (is_array($s) || $s instanceof \Illuminate\Support\Collection)) ? $s : [];
    $schoolName = strtoupper($settingsMap['system_name'] ?? Qs::getSetting('system_name') ?? config('app.name'));
    $schoolAddress = $settingsMap['address'] ?? Qs::getSetting('address') ?? '';
    $logoUrl = Qs::getSchoolLogo($settingsMap['logo'] ?? null);
@endphp

<style>
    .ctevt-ledger-root {
        background: #ffffff;
        color: #111827;
        font-family: "Inter", "Segoe UI", Arial, sans-serif;
    }
    .ctevt-toolbar {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 0.75rem;
        margin-bottom: 1rem;
    }
    .ctevt-print-btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        min-height: 44px;
        min-width: 110px;
        padding: 0.5rem 1.25rem;
        background: #4e89b8;
        color: #ffffff !important;
        border: 1px solid #3d75a3;
        border-radius: 6px;
        font-weight: 600;
        font-size: 0.92rem;
        text-decoration: none !important;
        box-shadow: 0 1px 2px rgba(15, 23, 42, 0.08);
    }
    .ctevt-print-btn:hover {
        background: #3d75a3;
        color: #ffffff !important;
    }
    .ctevt-view-toggle {
        display: inline-flex;
        border: 1px solid #cbd5e1;
        border-radius: 8px;
        overflow: hidden;
        background: #f8fafc;
    }
    .ctevt-view-toggle button {
        min-height: 44px;
        padding: 0.45rem 0.9rem;
        border: none;
        background: transparent;
        color: #334155;
        font-size: 0.84rem;
        font-weight: 600;
        cursor: pointer;
    }
    .ctevt-view-toggle button.active {
        background: #1A3D63;
        color: #ffffff;
    }
    .ctevt-header-banner {
        display: flex;
        align-items: center;
        justify-content: center;
        position: relative;
        text-align: center;
        padding: 0.25rem 0 0.75rem;
        gap: 1rem;
    }
    .ctevt-header-logo {
        width: 58px;
        height: 58px;
        object-fit: contain;
        flex-shrink: 0;
    }
    .ctevt-header-text .inst-title {
        font-size: 0.85rem;
        font-weight: 600;
        letter-spacing: 0.03em;
        color: #1f2937;
    }
    .ctevt-header-text .exam-office {
        font-size: 1.05rem;
        font-weight: 800;
        color: #0f172a;
        letter-spacing: 0.01em;
    }
    .ctevt-header-text .inst-addr {
        font-size: 0.78rem;
        color: #374151;
    }
    .ctevt-header-text .doc-title {
        font-size: 1rem;
        font-weight: 800;
        margin-top: 0.2rem;
        color: #111827;
    }
    .ctevt-year-line {
        font-size: 0.88rem;
        font-weight: 700;
        color: #111827;
        margin-bottom: 0.5rem;
        display: flex;
        flex-wrap: wrap;
        justify-content: space-between;
        align-items: center;
        gap: 0.5rem;
    }
    .ctevt-swipe-hint {
        display: none;
        font-size: 0.75rem;
        font-weight: 600;
        color: #475569;
        background: #f1f5f9;
        border: 1px solid #e2e8f0;
        border-radius: 6px;
        padding: 0.35rem 0.65rem;
        margin-bottom: 0.5rem;
    }
    .ledger-scroll-wrap {
        width: 100%;
        max-width: 100%;
        overflow-x: auto;
        -webkit-overflow-scrolling: touch;
        border: 1px solid #475569;
        background: #ffffff;
    }
    table.ctevt-ledger-table {
        width: 100%;
        border-collapse: collapse;
        font-size: 0.76rem;
        line-height: 1.25;
        color: #111827;
        background: #ffffff;
    }
    table.ctevt-ledger-table th,
    table.ctevt-ledger-table td {
        border: 1px solid #475569;
        padding: 5px 6px;
        text-align: center;
        vertical-align: middle;
        white-space: nowrap;
    }
    table.ctevt-ledger-table thead th {
        background: #e5e7eb;
        color: #111827;
        font-weight: 700;
    }
    table.ctevt-ledger-table thead tr.ledger-meta-row th.ledger-meta-box {
        background: #f1f5f9;
        text-align: left;
        font-weight: 600;
        font-size: 0.76rem;
        white-space: normal;
        min-width: 240px;
        line-height: 1.38;
        padding: 7px 9px;
    }
    table.ctevt-ledger-table thead th.subject-group-th {
        white-space: normal;
        min-width: 108px;
        font-size: 0.74rem;
        line-height: 1.2;
        padding: 6px 5px;
    }
    table.ctevt-ledger-table thead tr.ledger-bounds-row th {
        background: #f3f4f6;
        font-weight: 600;
        font-size: 0.73rem;
    }
    table.ctevt-ledger-table thead tr.ledger-cols-row th {
        background: #e2e8f0;
        font-weight: 700;
        font-size: 0.75rem;
    }
    table.ctevt-ledger-table tbody td.td-student-name {
        text-align: left;
        font-weight: 600;
        min-width: 165px;
    }
    table.ctevt-ledger-table tbody tr:nth-child(even) td {
        background-color: #f8fafc;
    }
    /* CTEVT signature solid black fail cell highlight */
    table.ctevt-ledger-table tbody td.ledger-fail-cell {
        background-color: #111827 !important;
        color: #ffffff !important;
        font-weight: 800;
    }
    table.ctevt-ledger-table tbody td.ledger-total-cell {
        font-weight: 700;
        color: #0f172a;
    }
    table.ctevt-ledger-table tbody td.ledger-status-pass {
        font-weight: 700;
        color: #111827;
        background-color: #f8fafc;
    }
    table.ctevt-ledger-table tbody td.ledger-status-fail {
        background-color: #111827 !important;
        color: #ffffff !important;
        font-weight: 800;
    }

    /* Mobile cards fallback view */
    .ctevt-mobile-cards {
        display: none;
    }
    .ctevt-student-card {
        border: 1px solid #cbd5e1;
        border-radius: 12px;
        background: #ffffff;
        padding: 0.9rem;
        margin-bottom: 0.85rem;
        box-shadow: 0 1px 2px rgba(15, 23, 42, 0.05);
    }
    .ctevt-card-sub {
        border: 1px solid #e2e8f0;
        border-radius: 8px;
        padding: 0.55rem 0.7rem;
        margin-top: 0.55rem;
        background: #f8fafc;
    }
    .ctevt-chip {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        min-width: 44px;
        padding: 0.25rem 0.5rem;
        border-radius: 6px;
        border: 1px solid #cbd5e1;
        background: #ffffff;
        font-size: 0.78rem;
        font-weight: 700;
        color: #0f172a;
    }
    .ctevt-chip.is-fail {
        background: #111827;
        border-color: #111827;
        color: #ffffff;
    }

    @media (max-width: 991.98px) {
        .ctevt-swipe-hint {
            display: flex;
            align-items: center;
            justify-content: space-between;
        }
        table.ctevt-ledger-table th.sticky-student-col,
        table.ctevt-ledger-table td.sticky-student-col {
            position: sticky;
            left: 0;
            z-index: 2;
            max-width: 130px;
            min-width: 112px;
            overflow: hidden;
            text-overflow: ellipsis;
            background: #ffffff;
            box-shadow: 2px 0 4px rgba(15, 23, 42, 0.08);
        }
        table.ctevt-ledger-table thead th.sticky-student-col {
            background: #e2e8f0;
            z-index: 3;
        }
        table.ctevt-ledger-table tbody tr:nth-child(even) td.sticky-student-col {
            background: #f8fafc;
        }
    }

    @media (max-width: 575.98px) {
        .ctevt-header-banner {
            flex-direction: column;
            gap: 0.35rem;
        }
        .ctevt-header-logo {
            width: 46px;
            height: 46px;
        }
    }

    .ctevt-ledger-root[data-mode="cards"] .ctevt-ledger-table-mode {
        display: none;
    }
    .ctevt-ledger-root[data-mode="cards"] .ctevt-mobile-cards {
        display: block;
    }

    @media print {
        @page {
            size: A4 landscape;
            margin: 8mm;
        }
        .no-print,
        .ctevt-toolbar,
        .ctevt-swipe-hint,
        .ctevt-mobile-cards {
            display: none !important;
        }
        .ctevt-ledger-root[data-mode="cards"] .ctevt-ledger-table-mode {
            display: block !important;
        }
        .ledger-scroll-wrap {
            overflow: visible !important;
            border: none !important;
        }
        table.ctevt-ledger-table {
            font-size: 9px !important;
        }
        table.ctevt-ledger-table th,
        table.ctevt-ledger-table td {
            padding: 3px 4px !important;
            -webkit-print-color-adjust: exact !important;
            print-color-adjust: exact !important;
        }
    }
</style>

<div class="ctevt-ledger-root" data-mode="ledger" id="ctevtLedgerRoot">
    @if(!$isPrintMode)
        <div class="ctevt-toolbar no-print">
            <a target="_blank" href="{{ route('marks.print_tabulation', [$exam_id, $my_class_id, $section_id]) }}" class="ctevt-print-btn">
                <i class="icon-printer mr-2"></i>{{ __('Print') }}
            </a>

            <div class="d-flex flex-wrap align-items-center" style="gap: 0.5rem;">
                <div class="ctevt-view-toggle" role="group" aria-label="{{ __('Ledger display mode') }}">
                    <button type="button" class="active js-ledger-mode-btn" data-mode="ledger">
                        <i class="icon-table2 mr-1"></i>{{ __('Ledger Table') }}
                    </button>
                    <button type="button" class="js-ledger-mode-btn" data-mode="cards">
                        <i class="icon-grid52 mr-1"></i>{{ __('Mobile Cards') }}
                    </button>
                </div>
            </div>
        </div>
    @else
        <div class="ctevt-toolbar no-print">
            <button type="button" onclick="window.print();" class="ctevt-print-btn">
                <i class="icon-printer mr-2"></i>{{ __('Print') }}
            </button>
        </div>
    @endif

    {{-- Institution & Ledger Heading --}}
    <div class="ctevt-header-banner">
        @if(!empty($logoUrl))
            <img src="{{ $logoUrl }}" alt="{{ $schoolName }}" class="ctevt-header-logo">
        @endif
        <div class="ctevt-header-text">
            <div class="inst-title">{{ $schoolName }}</div>
            <div class="exam-office">{{ __('OFFICE OF THE CONTROLLER OF EXAMINATIONS') }}</div>
            @if($schoolAddress)
                <div class="inst-addr">{{ strtoupper($schoolAddress) }}</div>
            @endif
            <div class="doc-title">{{ __('Marks Ledger Statement') }}</div>
        </div>
    </div>

    <div class="ctevt-year-line">
        <span>{{ __('Exam Held in Year') }}: {{ $year }}</span>
        <span class="font-weight-normal text-muted" style="font-size: 0.78rem;">
            {{ $my_class->name ?? '' }} · {{ __('Section') }} {{ $section->name ?? '' }} · {{ $ex->name ?? '' }}
        </span>
    </div>

    {{-- Desktop & Scrollable CTEVT Ledger Table --}}
    <div class="ctevt-ledger-table-mode">
        @if(!$isPrintMode)
            <div class="ctevt-swipe-hint">
                <span><i class="icon-arrow-left13 mr-1"></i>{{ __('Swipe horizontally to view all subjects (Student Name stays pinned)') }}</span>
                <span class="badge badge-dark">{{ __('Dark Cell = Below Pass / Abs / NQ') }}</span>
            </div>
        @endif

        <div class="ledger-scroll-wrap">
            <table class="ctevt-ledger-table">
                <thead>
                    {{-- Row 1: Institute Metadata + Subject Groups + Right Summary Titles --}}
                    <tr class="ledger-meta-row">
                        <th colspan="3" rowspan="2" class="ledger-meta-box">
                            <div><strong>{{ __('Name of Institute & Address') }}:</strong> {{ $schoolName }}@if($schoolAddress), {{ $schoolAddress }}@endif</div>
                            <div class="mt-1"><strong>{{ __('Class / Program') }}:</strong> {{ $my_class->name ?? '—' }} &nbsp;|&nbsp; <strong>{{ __('Section') }}:</strong> {{ $section->name ?? '—' }}</div>
                            <div><strong>{{ __('Examination') }}:</strong> {{ $ex->name ?? '—' }} ({{ $year }})</div>
                        </th>
                        <th rowspan="2" style="min-width: 92px;">{{ __('Subjects') }}</th>

                        @foreach($subjects as $sub)
                            @php
                                $sch = $subLayouts[$sub->id]['scheme'];
                                $lay = $subLayouts[$sub->id]['layout'];
                            @endphp
                            @if($lay['has_theory'] && $lay['has_practical'])
                                @if($lay['use_if'])
                                    <th colspan="{{ $lay['t_cols'] }}" class="subject-group-th">{{ $sub->name }}<br>{{ __('Theory') }}</th>
                                    <th colspan="{{ $lay['p_cols'] }}" class="subject-group-th">{{ $sub->name }}<br>{{ __('Practical') }}</th>
                                @else
                                    <th colspan="{{ $lay['total_cols'] }}" class="subject-group-th">{{ $sub->name }}</th>
                                @endif
                            @elseif($lay['has_practical'])
                                <th colspan="{{ $lay['p_cols'] }}" class="subject-group-th">{{ $sub->name }}<br>{{ __('Practical') }}</th>
                            @else
                                <th colspan="{{ $lay['t_cols'] }}" class="subject-group-th">{{ $sub->name }}</th>
                            @endif
                        @endforeach

                        <th rowspan="2" style="min-width: 68px;">{{ __('Grand Total') }}</th>
                        <th rowspan="4" style="min-width: 72px;">{{ __('Percentage') }}</th>
                        <th rowspan="4" style="min-width: 58px;">{{ __('Status') }}</th>
                    </tr>

                    {{-- Row 2: Component Sub-headers --}}
                    <tr>
                        @foreach($subjects as $sub)
                            @php $lay = $subLayouts[$sub->id]['layout']; @endphp
                            @if($lay['has_theory'])
                                @if($lay['use_if'])
                                    @if($lay['t_int'])<th>I</th>@endif
                                    @if($lay['t_fin'])<th>F</th>@endif
                                    <th>T</th>
                                @else
                                    <th>{{ __('TH') }}</th>
                                @endif
                            @endif
                            @if($lay['has_practical'])
                                @if($lay['use_if'])
                                    @if($lay['p_int'])<th>I</th>@endif
                                    @if($lay['p_fin'])<th>F</th>@endif
                                    <th>T</th>
                                @else
                                    <th>{{ __('PR') }}</th>
                                @endif
                            @endif
                        @endforeach
                    </tr>

                    {{-- Row 3: Full Marks --}}
                    <tr class="ledger-bounds-row">
                        <th colspan="3" class="text-left">{{ __('Total Subjects') }}: {{ $subjects->count() }}</th>
                        <th>{{ __('Full Marks') }}</th>
                        @foreach($subjects as $sub)
                            @php
                                $sch = $subLayouts[$sub->id]['scheme'];
                                $lay = $subLayouts[$sub->id]['layout'];
                            @endphp
                            @if($lay['has_theory'])
                                @if($lay['use_if'])
                                    @if($lay['t_int'])<th>{{ number_format($sch['theory_internal_max'], 2) }}</th>@endif
                                    @if($lay['t_fin'])<th>{{ number_format($sch['theory_final_max'], 2) }}</th>@endif
                                    <th>{{ $fmtMark($sch['theory_max']) }}</th>
                                @else
                                    <th>{{ $fmtMark($sch['theory_max']) }}</th>
                                @endif
                            @endif
                            @if($lay['has_practical'])
                                @if($lay['use_if'])
                                    @if($lay['p_int'])<th>{{ number_format($sch['practical_internal_max'], 2) }}</th>@endif
                                    @if($lay['p_fin'])<th>{{ number_format($sch['practical_final_max'], 2) }}</th>@endif
                                    <th>{{ $fmtMark($sch['practical_max']) }}</th>
                                @else
                                    <th>{{ $fmtMark($sch['practical_max']) }}</th>
                                @endif
                            @endif
                        @endforeach
                        <th rowspan="2">{{ $fmtMark($grand_full_marks) }}</th>
                    </tr>

                    {{-- Row 4: Pass Marks --}}
                    <tr class="ledger-bounds-row">
                        <th colspan="3" class="text-left">{{ __('Qualifying Marks') }}</th>
                        <th>{{ __('Pass Marks') }}</th>
                        @foreach($subjects as $sub)
                            @php
                                $sch = $subLayouts[$sub->id]['scheme'];
                                $lay = $subLayouts[$sub->id]['layout'];
                            @endphp
                            @if($lay['has_theory'])
                                @if($lay['use_if'])
                                    @if($lay['t_int'])<th>{{ number_format($sch['theory_internal_pass'], 2) }}</th>@endif
                                    @if($lay['t_fin'])<th>{{ number_format($sch['theory_final_pass'], 2) }}</th>@endif
                                    <th>{{ $fmtMark($sch['theory_pass']) }}</th>
                                @else
                                    <th>{{ $fmtMark($sch['theory_pass']) }}</th>
                                @endif
                            @endif
                            @if($lay['has_practical'])
                                @if($lay['use_if'])
                                    @if($lay['p_int'])<th>{{ number_format($sch['practical_internal_pass'], 2) }}</th>@endif
                                    @if($lay['p_fin'])<th>{{ number_format($sch['practical_final_pass'], 2) }}</th>@endif
                                    <th>{{ $fmtMark($sch['practical_pass']) }}</th>
                                @else
                                    <th>{{ $fmtMark($sch['practical_pass']) }}</th>
                                @endif
                            @endif
                        @endforeach
                    </tr>

                    {{-- Row 5: Student Identity Columns --}}
                    <tr class="ledger-cols-row">
                        <th style="width: 38px;">{{ __('S.N.') }}</th>
                        <th style="min-width: 96px;">{{ __('Regd./Adm. No.') }}</th>
                        <th style="min-width: 82px;">{{ __('Symbol No.') }}</th>
                        <th class="sticky-student-col text-left">{{ __("Student's Name") }}</th>
                        <th colspan="{{ $totalSubCols + 3 }}" class="text-left text-muted" style="font-size: 0.7rem; background: #f8fafc;">
                            {{ __('TH = Theory · PR = Practical · I = Internal · F = Final · T = Component Total') }}
                        </th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($ledger_rows as $idx => $row)
                        <tr>
                            <td>{{ $idx + 1 }}</td>
                            <td>{{ $row['adm_no'] }}</td>
                            <td>{{ $row['symbol_no'] }}</td>
                            <td class="td-student-name sticky-student-col" title="{{ $row['name'] }}">
                                {{ strtoupper($row['name']) }}
                            </td>

                            @foreach($subjects as $sub)
                                @php
                                    $lay = $subLayouts[$sub->id]['layout'];
                                    $c = $row['cells'][$sub->id] ?? null;
                                @endphp

                                @if(!$c || $c['missing'])
                                    @for($k = 0; $k < $lay['total_cols']; $k++)
                                        <td>—</td>
                                    @endfor
                                @elseif($c['is_exempt'])
                                    @for($k = 0; $k < $lay['total_cols']; $k++)
                                        <td class="text-muted">Exm</td>
                                    @endfor
                                @else
                                    @if($lay['has_theory'])
                                        @if($lay['use_if'])
                                            @if($lay['t_int'])
                                                <td class="{{ $c['t_int_fail'] ? 'ledger-fail-cell' : '' }}">
                                                    {{ $c['is_absent'] ? ($c['t_int'] !== null ? $fmtMark($c['t_int']) : '—') : $fmtMark($c['t_int']) }}
                                                </td>
                                            @endif
                                            @if($lay['t_fin'])
                                                <td class="{{ $c['t_fin_fail'] ? 'ledger-fail-cell' : '' }}">
                                                    @if($c['is_absent'])
                                                        Abs
                                                    @elseif($c['t_nq'])
                                                        NQ
                                                    @else
                                                        {{ $fmtMark($c['t_fin']) }}
                                                    @endif
                                                </td>
                                            @endif
                                            <td class="{{ ($c['t_int'] === null && $c['t_fin'] === null && $c['t_tot_fail']) ? 'ledger-fail-cell' : '' }}">
                                                {{ $c['is_absent'] ? '0' : $fmtMark($c['t_tot']) }}
                                            </td>
                                        @else
                                            <td class="{{ ($c['t_tot_fail'] || $c['t_nq']) ? 'ledger-fail-cell' : '' }}">
                                                @if($c['is_absent'])
                                                    Abs
                                                @elseif($c['t_nq'])
                                                    NQ
                                                @else
                                                    {{ $fmtMark($c['t_tot']) }}
                                                @endif
                                            </td>
                                        @endif
                                    @endif

                                    @if($lay['has_practical'])
                                        @if($lay['use_if'])
                                            @if($lay['p_int'])
                                                <td class="{{ $c['p_int_fail'] ? 'ledger-fail-cell' : '' }}">
                                                    {{ $c['is_absent'] ? ($c['p_int'] !== null ? $fmtMark($c['p_int']) : '—') : $fmtMark($c['p_int']) }}
                                                </td>
                                            @endif
                                            @if($lay['p_fin'])
                                                <td class="{{ $c['p_fin_fail'] ? 'ledger-fail-cell' : '' }}">
                                                    @if($c['is_absent'])
                                                        Abs
                                                    @elseif($c['p_nq'])
                                                        NQ
                                                    @else
                                                        {{ $fmtMark($c['p_fin']) }}
                                                    @endif
                                                </td>
                                            @endif
                                            <td class="{{ ($c['p_int'] === null && $c['p_fin'] === null && $c['p_tot_fail']) ? 'ledger-fail-cell' : '' }}">
                                                {{ $c['is_absent'] ? '0' : $fmtMark($c['p_tot']) }}
                                            </td>
                                        @else
                                            <td class="{{ ($c['p_tot_fail'] || $c['p_nq']) ? 'ledger-fail-cell' : '' }}">
                                                @if($c['is_absent'])
                                                    Abs
                                                @elseif($c['p_nq'])
                                                    NQ
                                                @else
                                                    {{ $fmtMark($c['p_tot']) }}
                                                @endif
                                            </td>
                                        @endif
                                    @endif
                                @endif
                            @endforeach

                            <td class="ledger-total-cell">{{ $fmtMark($row['grand_total']) }}</td>
                            <td class="ledger-total-cell">{{ number_format($row['percentage'], 2) }}%</td>
                            <td class="{{ $row['status'] === 'Pass' ? 'ledger-status-pass' : ($row['status'] === 'Fail' ? 'ledger-status-fail' : '') }}">
                                {{ $row['status'] }}
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    {{-- Mobile-Friendly Student Cards View --}}
    @if(!$isPrintMode)
        <div class="ctevt-mobile-cards">
            @foreach($ledger_rows as $idx => $row)
                <div class="ctevt-student-card">
                    <div class="d-flex justify-content-between align-items-start" style="gap: 0.5rem;">
                        <div>
                            <div class="font-weight-bold text-dark" style="font-size: 0.96rem;">
                                {{ $idx + 1 }}. {{ strtoupper($row['name']) }}
                            </div>
                            <div class="text-muted font-size-xs">
                                {{ __('Adm/Regd') }}: {{ $row['adm_no'] }} · {{ __('Sym') }}: {{ $row['symbol_no'] }}
                            </div>
                        </div>
                        <span class="badge py-2 px-3 font-weight-bold {{ $row['status'] === 'Pass' ? 'badge-success' : ($row['status'] === 'Fail' ? 'badge-dark' : 'badge-secondary') }}"
                              style="{{ $row['status'] === 'Fail' ? 'background:#111827;color:#fff;' : '' }}">
                            {{ $row['status'] }}
                        </span>
                    </div>

                    <div class="d-flex justify-content-between align-items-center bg-light rounded p-2 mt-2 border font-size-sm">
                        <div><strong>{{ __('Grand Total') }}:</strong> {{ $fmtMark($row['grand_total']) }} / {{ $fmtMark($grand_full_marks) }}</div>
                        <div><strong>{{ __('Percent') }}:</strong> {{ number_format($row['percentage'], 2) }}%</div>
                    </div>

                    @foreach($subjects as $sub)
                        @php
                            $lay = $subLayouts[$sub->id]['layout'];
                            $c = $row['cells'][$sub->id] ?? null;
                            $modeLabel = ($lay['has_theory'] && $lay['has_practical'])
                                ? __('Theory + Practical')
                                : ($lay['has_practical'] ? __('Practical Only') : __('Theory Only'));
                        @endphp
                        <div class="ctevt-card-sub">
                            <div class="d-flex justify-content-between align-items-center mb-1">
                                <span class="font-weight-bold text-dark font-size-xs">{{ $sub->name }}</span>
                                <span class="font-size-xs text-muted">{{ $modeLabel }}</span>
                            </div>

                            @if(!$c || $c['missing'])
                                <div class="font-size-xs text-muted">{{ __('No marks recorded') }}</div>
                            @elseif($c['is_exempt'])
                                <div class="font-size-xs text-muted">{{ __('Exempt') }}</div>
                            @else
                                @if($lay['has_theory'])
                                    <div class="d-flex flex-wrap align-items-center mt-1" style="gap: 0.35rem;">
                                        <span class="font-size-xs font-weight-semibold text-muted mr-1">{{ __('TH') }}:</span>
                                        @if($lay['use_if'])
                                            @if($lay['t_int'])
                                                <span class="ctevt-chip {{ $c['t_int_fail'] ? 'is-fail' : '' }}">I: {{ $fmtMark($c['t_int']) }}</span>
                                            @endif
                                            @if($lay['t_fin'])
                                                <span class="ctevt-chip {{ $c['t_fin_fail'] ? 'is-fail' : '' }}">
                                                    F: {{ $c['is_absent'] ? 'Abs' : ($c['t_nq'] ? 'NQ' : $fmtMark($c['t_fin'])) }}
                                                </span>
                                            @endif
                                            <span class="ctevt-chip {{ ($c['t_int'] === null && $c['t_fin'] === null && $c['t_tot_fail']) ? 'is-fail' : '' }}">T: {{ $c['is_absent'] ? '0' : $fmtMark($c['t_tot']) }}</span>
                                        @else
                                            <span class="ctevt-chip {{ ($c['t_tot_fail'] || $c['t_nq']) ? 'is-fail' : '' }}">
                                                {{ $c['is_absent'] ? 'Abs' : ($c['t_nq'] ? 'NQ' : $fmtMark($c['t_tot'])) }}
                                            </span>
                                        @endif
                                    </div>
                                @endif

                                @if($lay['has_practical'])
                                    <div class="d-flex flex-wrap align-items-center mt-2" style="gap: 0.35rem;">
                                        <span class="font-size-xs font-weight-semibold text-muted mr-1">{{ __('PR') }}:</span>
                                        @if($lay['use_if'])
                                            @if($lay['p_int'])
                                                <span class="ctevt-chip {{ $c['p_int_fail'] ? 'is-fail' : '' }}">I: {{ $fmtMark($c['p_int']) }}</span>
                                            @endif
                                            @if($lay['p_fin'])
                                                <span class="ctevt-chip {{ $c['p_fin_fail'] ? 'is-fail' : '' }}">
                                                    F: {{ $c['is_absent'] ? 'Abs' : ($c['p_nq'] ? 'NQ' : $fmtMark($c['p_fin'])) }}
                                                </span>
                                            @endif
                                            <span class="ctevt-chip {{ ($c['p_int'] === null && $c['p_fin'] === null && $c['p_tot_fail']) ? 'is-fail' : '' }}">T: {{ $c['is_absent'] ? '0' : $fmtMark($c['p_tot']) }}</span>
                                        @else
                                            <span class="ctevt-chip {{ ($c['p_tot_fail'] || $c['p_nq']) ? 'is-fail' : '' }}">
                                                {{ $c['is_absent'] ? 'Abs' : ($c['p_nq'] ? 'NQ' : $fmtMark($c['p_tot'])) }}
                                            </span>
                                        @endif
                                    </div>
                                @endif
                            @endif
                        </div>
                    @endforeach
                </div>
            @endforeach
        </div>
    @endif
</div>

@if(!$isPrintMode)
<script>
    (function() {
        var root = document.getElementById('ctevtLedgerRoot');
        if (!root) return;
        var btns = root.querySelectorAll('.js-ledger-mode-btn');
        for (var i = 0; i < btns.length; i++) {
            btns[i].addEventListener('click', function() {
                var mode = this.getAttribute('data-mode');
                root.setAttribute('data-mode', mode);
                for (var j = 0; j < btns.length; j++) {
                    btns[j].classList.toggle('active', btns[j] === this);
                }
            });
        }
    })();
</script>
@endif
