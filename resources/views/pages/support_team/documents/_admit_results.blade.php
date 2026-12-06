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