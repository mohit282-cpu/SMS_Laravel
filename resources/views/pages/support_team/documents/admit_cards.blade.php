@extends('layouts.master')
@section('page_title', __('Exam Admit Cards Generator'))
@section('content')
<style>
    .admit-card-sheet {
        background: #FFFFFF;
        border: 1.5px solid #111827;
        padding: 14px 18px 12px 18px;
        color: #111827;
        font-family: Georgia, 'Times New Roman', serif;
        break-inside: avoid;
        page-break-inside: avoid;
        -webkit-print-color-adjust: exact;
        print-color-adjust: exact;
    }
    .admit-top-row {
        display: flex;
        align-items: flex-start;
        gap: 10px;
    }
    .admit-logo {
        width: 48px;
        height: 48px;
        object-fit: contain;
        flex-shrink: 0;
    }
    .admit-header-text {
        flex: 1;
        text-align: center;
        padding-right: 24px;
    }
    .admit-school-name {
        font-size: 16px;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.4px;
        line-height: 1.15;
        color: #111827;
    }
    .admit-school-meta {
        font-size: 11.5px;
        line-height: 1.3;
        color: #1F2937;
        margin-top: 2px;
    }
    .admit-exam-title {
        font-size: 13px;
        font-weight: 700;
        text-transform: uppercase;
        margin-top: 6px;
        letter-spacing: 0.3px;
        color: #111827;
    }
    .admit-heading {
        display: inline-block;
        font-size: 13px;
        font-weight: 700;
        text-transform: uppercase;
        border-bottom: 1.5px solid #111827;
        margin-top: 3px;
        padding-bottom: 1px;
        letter-spacing: 0.5px;
    }
    .admit-fields {
        margin-top: 14px;
        font-size: 13px;
        line-height: 1.95;
        color: #111827;
    }
    .admit-field-line {
        display: flex;
        flex-wrap: wrap;
        gap: 18px;
    }
    .admit-label {
        font-weight: 700;
    }
    .admit-val {
        border-bottom: 1px solid #111827;
        padding: 0 6px 1px 4px;
        font-weight: 600;
        text-transform: uppercase;
        min-width: 60px;
        display: inline-block;
    }
    .admit-bottom-sig {
        margin-top: 14px;
        display: flex;
        justify-content: flex-end;
    }
    .admit-sig-box {
        width: 130px;
        text-align: center;
    }
    .admit-sig-line {
        border-top: 1.2px solid #111827;
        margin-bottom: 2px;
    }
    .admit-sig-text {
        font-size: 12.5px;
        font-weight: 700;
        color: #111827;
    }

    @media print {
        @page { size: A4 portrait; margin: 10mm; }
        body, .content, .content-wrapper { background: #FFFFFF !important; margin: 0 !important; padding: 0 !important; }
        .navbar, .sidebar, .page-header, .footer, .no-print, .mobile-dock { display: none !important; }
        .admit-cards-row {
            display: flex !important;
            flex-wrap: wrap !important;
            margin: 0 !important;
        }
        .admit-card-col {
            width: 50% !important;
            max-width: 50% !important;
            flex: 0 0 50% !important;
            padding: 4mm !important;
            margin-bottom: 0 !important;
        }
        .admit-card-sheet {
            border: 1.5px solid #111827 !important;
        }
    }
</style>

    <div class="card sms-card mb-4 no-print">
        <div class="card-body p-3 p-md-4 d-flex justify-content-between align-items-center flex-wrap" style="gap: 0.75rem;">
            <div>
                <h3 class="font-weight-bold mb-1 text-dark">{{ __('Exam Entrance / Admit Cards') }}</h3>
                <p class="text-muted mb-0 font-size-sm">{{ __('Generate printable admission cards across one or all classes at once') }}</p>
            </div>
            <a href="{{ route('documents.admit_cards.pdf', request()->only(['exam_id', 'my_class_id', 'section_id'])) }}" target="_blank" class="btn btn-primary btn-sm">
                <i class="icon-file-pdf mr-1"></i>{{ __('Print / Download PDF') }}
            </a>
        </div>
        <div class="card-footer bg-transparent border-top pt-3">
            <form method="GET" action="{{ route('documents.admit_cards') }}" class="form-inline flex-wrap" style="gap: 0.75rem;">
                <select name="exam_id" class="form-control form-control-sm">
                    @foreach($exams as $ex)
                        <option value="{{ $ex->id }}" {{ $selectedExam && $selectedExam->id === $ex->id ? 'selected' : '' }}>
                            {{ $ex->name }} ({{ $ex->year }})
                        </option>
                    @endforeach
                </select>
                <select name="my_class_id" class="form-control form-control-sm">
                    <option value="">{{ __('All Classes') }}</option>
                    @foreach($classes as $c)
                        <option value="{{ $c->id }}" {{ (string) $selectedClassId === (string) $c->id ? 'selected' : '' }}>
                            {{ $c->name }}
                        </option>
                    @endforeach
                </select>
                <select name="section_id" class="form-control form-control-sm">
                    <option value="">{{ __('All Sections') }}</option>
                    @foreach($sections as $sec)
                        <option value="{{ $sec->id }}" {{ (string) $selectedSectionId === (string) $sec->id ? 'selected' : '' }}>
                            {{ ($sec->my_class->name ?? '') . ' - ' . $sec->name }}
                        </option>
                    @endforeach
                </select>
                <button type="submit" class="btn btn-sm btn-primary">{{ __('Load Admit Cards') }}</button>
            </form>
        </div>
    </div>

    <div class="row admit-cards-row">
        @forelse($students as $sr)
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
            <div class="col-lg-6 mb-4 admit-card-col">
                <div class="admit-card-sheet">
                    <div class="admit-top-row">
                        <img src="{{ $schoolLogo }}" alt="Logo" class="admit-logo">
                        <div class="admit-header-text">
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
                        </div>
                    </div>

                    <div class="admit-fields">
                        <div class="admit-field-line">
                            <span><span class="admit-label">Name :</span> <span class="admit-val">{{ $sr->user->name ?? '-' }}</span></span>
                        </div>
                        <div class="admit-field-line">
                            <span><span class="admit-label">Class :</span> <span class="admit-val">{{ $sr->my_class->name ?? '-' }}</span></span>
                            <span><span class="admit-label">Section :</span> <span class="admit-val">{{ $sr->section->name ?? '-' }}</span></span>
                        </div>
                        <div class="admit-field-line">
                            <span><span class="admit-label">Roll No :</span> <span class="admit-val">{{ $sr->roll_no ?: ($sr->adm_no ?: $sr->id) }}</span></span>
                        </div>
                        <div class="admit-field-line">
                            <span><span class="admit-label">Time:</span> <span class="admit-val">{{ $timeRange }}</span></span>
                        </div>
                        <div class="admit-field-line">
                            <span><span class="admit-label">Date:</span> <span class="admit-val">{{ $dateRange }}</span></span>
                        </div>
                    </div>

                    <div class="admit-bottom-sig">
                        <div class="admit-sig-box">
                            <div class="admit-sig-line"></div>
                            <div class="admit-sig-text">{{ __('Principal') }}</div>
                        </div>
                    </div>
                </div>
            </div>
        @empty
            <div class="col-12">
                <div class="card sms-card">
                    <div class="card-body text-center text-muted py-4">{{ __('Select an exam and class with enrolled students.') }}</div>
                </div>
            </div>
        @endforelse
    </div>
@endsection
