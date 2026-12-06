<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Admission Cards — {{ $selectedExam->name ?? 'Examination' }}</title>
    <style>
        @page {
            size: A4 portrait;
            margin: 10mm;
        }
        * { box-sizing: border-box; }
        body {
            margin: 0;
            padding: 0;
            font-family: 'DejaVu Serif', Georgia, 'Times New Roman', serif;
            color: #111827;
            background: #FFFFFF;
        }
        .admit-grid-table {
            width: 100%;
            border-collapse: separate;
            border-spacing: 6mm;
        }
        .admit-grid-cell {
            width: 50%;
            vertical-align: top;
            padding: 0;
        }
        .admit-card-sheet {
            background: #FFFFFF;
            border: 1.5pt solid #111827;
            padding: 4.5mm 5.5mm 4mm 5.5mm;
            color: #111827;
        }
        .admit-top-table {
            width: 100%;
            border-collapse: collapse;
        }
        .admit-logo-cell {
            width: 14mm;
            vertical-align: top;
        }
        .admit-logo {
            width: 12.5mm;
            height: 12.5mm;
            object-fit: contain;
        }
        .admit-header-cell {
            text-align: center;
            vertical-align: top;
            padding-right: 6mm;
        }
        .admit-school-name {
            font-size: 11pt;
            font-weight: bold;
            text-transform: uppercase;
            line-height: 1.15;
            color: #111827;
        }
        .admit-school-meta {
            font-size: 8pt;
            line-height: 1.3;
            color: #1F2937;
            margin-top: 0.6mm;
        }
        .admit-exam-title {
            font-size: 9pt;
            font-weight: bold;
            text-transform: uppercase;
            margin-top: 1.8mm;
            color: #111827;
        }
        .admit-heading {
            display: inline-block;
            font-size: 9pt;
            font-weight: bold;
            text-transform: uppercase;
            border-bottom: 1pt solid #111827;
            margin-top: 1mm;
            padding-bottom: 0.4mm;
        }
        .admit-fields {
            margin-top: 4mm;
            font-size: 9pt;
            line-height: 1.85;
            color: #111827;
        }
        .admit-field-row {
            margin-bottom: 0.8mm;
        }
        .admit-label {
            font-weight: bold;
        }
        .admit-val {
            border-bottom: 0.75pt solid #111827;
            padding: 0 2mm 0.3mm 1.2mm;
            font-weight: bold;
            text-transform: uppercase;
        }
        .admit-sig-table {
            width: 100%;
            margin-top: 4.5mm;
            border-collapse: collapse;
        }
        .admit-sig-box {
            width: 34mm;
            text-align: center;
        }
        .admit-sig-line {
            border-top: 0.9pt solid #111827;
            margin-bottom: 0.8mm;
        }
        .admit-sig-text {
            font-size: 8.5pt;
            font-weight: bold;
            color: #111827;
        }
        .page-break {
            page-break-after: always;
        }
    </style>
</head>
<body>
@foreach($students->chunk(4) as $pageIndex => $pageStudents)
    <table class="admit-grid-table">
        @foreach($pageStudents->chunk(2) as $row)
            <tr>
                @foreach($row as $sr)
                    @php
                        $classRoutines = $routinesByClass->get($sr->my_class_id, collect());
                        $datedRoutines = $classRoutines->filter(function ($r) {
                            return !empty($r->exam_date_bs) || !empty($r->exam_date);
                        })->values();

                        $firstRoutine = $datedRoutines->first();
                        $lastRoutine = $datedRoutines->last();

                        $startDate = $firstRoutine
                            ? ($firstRoutine->exam_date_bs ?: $firstRoutine->exam_date->format('Y-m-d'))
                            : ($selectedExam ? ($selectedExam->start_date_bs ?: ($selectedExam->start_date ? $selectedExam->start_date->format('Y-m-d') : null)) : null);

                        $endDate = $lastRoutine
                            ? ($lastRoutine->exam_date_bs ?: $lastRoutine->exam_date->format('Y-m-d'))
                            : ($selectedExam ? ($selectedExam->end_date_bs ?: ($selectedExam->end_date ? $selectedExam->end_date->format('Y-m-d') : null)) : null);

                        $dateRange = $startDate
                            ? ($endDate && $endDate !== $startDate ? "FROM {$startDate} TO {$endDate}" : $startDate)
                            : '____________________';

                        $timedRoutine = $classRoutines->first(function ($r) {
                            return !empty($r->start_time);
                        }) ?: $routinesByClass->flatten(1)->first(function ($r) {
                            return !empty($r->start_time);
                        });

                        $timeRange = $timedRoutine
                            ? trim($timedRoutine->start_time . ($timedRoutine->end_time ? ' - ' . $timedRoutine->end_time : ''))
                            : '____________________';
                    @endphp
                    <td class="admit-grid-cell">
                        <div class="admit-card-sheet">
                            <table class="admit-top-table">
                                <tr>
                                    @if(!empty($schoolLogoDataUri))
                                        <td class="admit-logo-cell">
                                            <img src="{{ $schoolLogoDataUri }}" alt="Logo" class="admit-logo">
                                        </td>
                                    @endif
                                    <td class="admit-header-cell">
                                        <div class="admit-school-name">{{ $school->name ?? Qs::getSystemName() }}</div>
                                        @if(!empty($schoolAddress))
                                            <div class="admit-school-meta">{{ $schoolAddress }}</div>
                                        @endif
                                        @if(!empty($schoolPhone))
                                            <div class="admit-school-meta">Phone: {{ $schoolPhone }}</div>
                                        @endif
                                        <div class="admit-exam-title">
                                            {{ $selectedExam ? ($selectedExam->name . ($selectedExam->year ? ' - ' . $selectedExam->year : '')) : __('Examination') }}
                                        </div>
                                        <div class="admit-heading">{{ __('ADMISSION CARD') }}</div>
                                    </td>
                                </tr>
                            </table>

                            <div class="admit-fields">
                                <div class="admit-field-row">
                                    <span class="admit-label">Name :</span>
                                    <span class="admit-val">{{ $sr->user->name ?? '-' }}</span>
                                </div>
                                <div class="admit-field-row">
                                    <span class="admit-label">Class :</span>
                                    <span class="admit-val">{{ $sr->my_class->name ?? '-' }}</span>
                                    &nbsp;&nbsp;
                                    <span class="admit-label">Section :</span>
                                    <span class="admit-val">{{ $sr->section->name ?? '-' }}</span>
                                </div>
                                <div class="admit-field-row">
                                    <span class="admit-label">Roll No :</span>
                                    <span class="admit-val">{{ $sr->roll_no ?: ($sr->adm_no ?: $sr->id) }}</span>
                                </div>
                                <div class="admit-field-row">
                                    <span class="admit-label">Time:</span>
                                    <span class="admit-val">{{ $timeRange }}</span>
                                </div>
                                <div class="admit-field-row">
                                    <span class="admit-label">Date:</span>
                                    <span class="admit-val">{{ $dateRange }}</span>
                                </div>
                            </div>

                            <table class="admit-sig-table">
                                <tr>
                                    <td></td>
                                    <td class="admit-sig-box">
                                        <div class="admit-sig-line"></div>
                                        <div class="admit-sig-text">{{ __('Principal') }}</div>
                                    </td>
                                </tr>
                            </table>
                        </div>
                    </td>
                @endforeach
                @if($row->count() === 1)
                    <td class="admit-grid-cell"></td>
                @endif
            </tr>
        @endforeach
    </table>
    @if(!$loop->last)
        <div class="page-break"></div>
    @endif
@endforeach
</body>
</html>
