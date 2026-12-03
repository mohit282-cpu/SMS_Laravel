<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>{{ __('Exam Routine') }} - {{ $exam->name }} ({{ $exam->year }})</title>
    <link rel="stylesheet" type="text/css" href="{{ asset('assets/css/my_print.css') }}" />
    <style>
        body {
            font-family: 'Segoe UI', Arial, sans-serif;
            color: #0f172a;
            background: #f1f5f9;
            margin: 0;
            padding: 16px;
        }
        .no-print-bar {
            max-width: 900px;
            margin: 0 auto 16px auto;
            display: flex;
            justify-content: flex-end;
            gap: 8px;
        }
        .no-print-btn {
            background: #1A3D63;
            color: #fff;
            border: none;
            padding: 8px 16px;
            border-radius: 6px;
            font-weight: 600;
            cursor: pointer;
            font-size: 13px;
        }
        .no-print-btn.secondary {
            background: #fff;
            color: #1A3D63;
            border: 1px solid #cbd5e1;
        }
        .routine-sheet {
            position: relative;
            max-width: 900px;
            margin: 0 auto 24px auto;
            background: #ffffff;
            border: 2px solid #1A3D63;
            padding: 28px 32px;
            box-shadow: 0 4px 16px rgba(10, 25, 49, 0.08);
            overflow: hidden;
        }
        .routine-watermark {
            position: absolute;
            top: 52%;
            left: 50%;
            transform: translate(-50%, -50%);
            width: 380px;
            max-width: 70%;
            opacity: 0.13;
            pointer-events: none;
            z-index: 0;
        }
        .routine-content {
            position: relative;
            z-index: 1;
        }
        .routine-header-table {
            width: 100%;
            border-bottom: 2px solid #1A3D63;
            padding-bottom: 12px;
            margin-bottom: 16px;
        }
        .routine-title-pill {
            display: inline-block;
            margin-top: 6px;
            padding: 4px 16px;
            background: #1A3D63;
            color: #ffffff;
            font-weight: 700;
            font-size: 13px;
            letter-spacing: 0.06em;
            border-radius: 4px;
            text-transform: uppercase;
        }
        .routine-meta-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 14px;
            font-size: 13px;
        }
        .routine-meta-table td {
            padding: 5px 8px;
            border: 1px solid #cbd5e1;
            background: rgba(248, 250, 252, 0.85);
            text-align: left;
        }
        .routine-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 18px;
            font-size: 13px;
        }
        .routine-table th {
            background: #1A3D63;
            color: #ffffff;
            padding: 9px 8px;
            border: 1px solid #1A3D63;
            text-align: left;
            font-weight: 600;
        }
        .routine-table td {
            padding: 8px;
            border: 1px solid #94a3b8;
            background: rgba(255, 255, 255, 0.88);
            text-align: left;
            vertical-align: middle;
        }
        .routine-instructions {
            border: 1px dashed #64748b;
            padding: 10px 14px;
            font-size: 12px;
            background: rgba(248, 250, 252, 0.9);
            margin-bottom: 28px;
        }
        .routine-signatures {
            width: 100%;
            margin-top: 32px;
            font-size: 13px;
        }
        .routine-signatures td {
            width: 33.33%;
            text-align: center;
            vertical-align: bottom;
            padding-top: 28px;
        }
        .sig-line {
            display: inline-block;
            width: 75%;
            border-top: 1px solid #0f172a;
            padding-top: 4px;
            font-weight: 600;
        }
        @media print {
            body {
                background: #ffffff;
                padding: 0;
            }
            .no-print-bar {
                display: none !important;
            }
            .routine-sheet {
                box-shadow: none;
                margin: 0;
                max-width: 100%;
                page-break-after: always;
            }
            .routine-sheet:last-child {
                page-break-after: auto;
            }
            @page {
                size: A4 portrait;
                margin: 10mm;
            }
        }
    </style>
</head>
<body>
<div class="no-print-bar">
    <button type="button" class="no-print-btn secondary" onclick="window.close()">Close</button>
    <button type="button" class="no-print-btn" onclick="window.print()">Print Routine</button>
</div>

@php
    $schoolName = strtoupper($s['system_name'] ?? Qs::getSetting('system_name') ?: config('app.name', 'SMS Academy'));
    $schoolAddress = ucwords($s['address'] ?? '');
    $schoolPhone = $s['phone'] ?? '';
    $schoolLogo = Qs::getSchoolLogo($s['logo'] ?? null);
@endphp

@foreach($classes as $cls)
    @php $items = $routinesByClass->get($cls->id, collect()); @endphp
    <div class="routine-sheet">
        {{-- Centered School Logo Watermark --}}
        <img src="{{ $schoolLogo }}" alt="" class="routine-watermark" />

        <div class="routine-content">
            {{-- School Header (Result-Sheet Style) --}}
            <table class="routine-header-table">
                <tr>
                    <td style="width: 90px; text-align: left; vertical-align: middle;">
                        <img src="{{ $schoolLogo }}" alt="{{ $schoolName }}" style="max-height: 82px; max-width: 82px; object-fit: contain;">
                    </td>
                    <td style="text-align: center; vertical-align: middle;">
                        <div style="color: #1b0c80; font-size: 22px; font-weight: 800; letter-spacing: 0.02em;">{{ $schoolName }}</div>
                        @if($schoolAddress)
                            <div style="font-size: 13px; font-weight: 600; margin-top: 2px;">{{ $schoolAddress }}</div>
                        @endif
                        @if($schoolPhone)
                            <div style="font-size: 12px; color: #334155;">Tel: {{ $schoolPhone }}</div>
                        @endif
                        <div class="routine-title-pill">{{ __('Examination Routine') }}</div>
                    </td>
                    <td style="width: 90px;"></td>
                </tr>
            </table>

            {{-- Examination & Class Metadata --}}
            <table class="routine-meta-table">
                <tr>
                    <td><strong>{{ __('Examination') }}:</strong> {{ $exam->name }}</td>
                    <td><strong>{{ __('Academic Session') }}:</strong> {{ $exam->year }}</td>
                </tr>
                <tr>
                    <td><strong>{{ __('Class') }}:</strong> {{ $cls->name }} @if($cls->class_type) ({{ $cls->class_type->name }}) @endif</td>
                    <td>
                        <strong>{{ __('Term') }}:</strong> {{ __('Term') }} {{ $exam->term }}
                        @if($exam->start_date_bs)
                            &nbsp;|&nbsp; <strong>{{ __('Schedule') }}:</strong> {{ $exam->start_date_bs }}@if($exam->end_date_bs && $exam->end_date_bs !== $exam->start_date_bs) &ndash; {{ $exam->end_date_bs }}@endif BS
                        @endif
                    </td>
                </tr>
            </table>

            {{-- Routine Schedule Table --}}
            <table class="routine-table">
                <thead>
                <tr>
                    <th style="width: 42px; text-align: center;">S.N.</th>
                    <th style="width: 150px;">{{ __('Exam Date (BS / AD)') }}</th>
                    <th style="width: 95px;">{{ __('Day') }}</th>
                    <th>{{ __('Subject') }}</th>
                    <th style="width: 150px;">{{ __('Time') }}</th>
                    <th style="width: 105px;">{{ __('Room / Hall') }}</th>
                    <th>{{ __('Remarks') }}</th>
                </tr>
                </thead>
                <tbody>
                @forelse($items as $r)
                    <tr>
                        <td style="text-align: center; font-weight: 600;">{{ $loop->iteration }}</td>
                        <td>
                            <strong>{{ $r->exam_date_bs }} BS</strong>
                            @if($r->exam_date)
                                <br><span style="font-size: 11px; color: #475569;">{{ $r->exam_date->format('d M Y') }}</span>
                            @endif
                        </td>
                        <td>{{ $r->exam_date ? $r->exam_date->format('l') : '—' }}</td>
                        <td><strong>{{ $r->subject->name ?? '—' }}</strong></td>
                        <td>{{ $r->start_time }} &ndash; {{ $r->end_time }}</td>
                        <td>{{ $r->room_no ?: '—' }}</td>
                        <td>{{ $r->instructions ?: '—' }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" style="text-align: center; padding: 18px; color: #64748b;">
                            {{ __('No subjects scheduled for this class yet.') }}
                        </td>
                    </tr>
                @endforelse
                </tbody>
            </table>

            {{-- General Instructions --}}
            <div class="routine-instructions">
                <strong>{{ __('Important Instructions for Students:') }}</strong>
                <ol style="margin: 4px 0 0 18px; padding: 0;">
                    <li>{{ __('Students must arrive at the examination hall at least 15 minutes before the scheduled start time.') }}</li>
                    <li>{{ __('Admit card and valid school ID are mandatory for entry into the examination hall.') }}</li>
                    <li>{{ __('Electronic gadgets, smartwatches, and unauthorized materials are strictly prohibited.') }}</li>
                </ol>
            </div>

            {{-- Signatures --}}
            <table class="routine-signatures">
                <tr>
                    <td><span class="sig-line">{{ __('Exam Coordinator') }}</span></td>
                    <td><span class="sig-line">{{ __('School Seal') }}</span></td>
                    <td><span class="sig-line">{{ __('Principal') }}</span></td>
                </tr>
            </table>
        </div>
    </div>
@endforeach

<script>
    window.print();
</script>
</body>
</html>
