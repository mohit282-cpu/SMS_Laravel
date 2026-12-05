<?php

namespace App\Http\Controllers\SupportTeam;

use App\Helpers\Qs;
use App\Http\Requests\Subject\SubjectCreate;
use App\Http\Requests\Subject\SubjectUpdate;
use App\Repositories\MyClassRepo;
use App\Repositories\UserRepo;
use App\Http\Controllers\Controller;

class SubjectController extends Controller
{
    protected $my_class, $user;

    public function __construct(MyClassRepo $my_class, UserRepo $user)
    {
        $this->middleware('teamSA', ['except' => ['destroy',] ]);
        $this->middleware('super_admin', ['only' => ['destroy',] ]);

        $this->my_class = $my_class;
        $this->user = $user;
    }

    public function index()
    {
        $d['my_classes'] = $this->my_class->all();
        $d['teachers'] = $this->user->getUserByType('teacher');
        $d['subjects'] = $this->my_class->getAllSubjects();
        $d['total_subjects'] = \App\Models\Subject::count();
        $d['total_classes'] = \App\Models\MyClass::count();
        $d['assigned_teachers'] = \App\Models\Subject::whereNotNull('teacher_id')->distinct('teacher_id')->count('teacher_id');
        $d['practical_subjects'] = \App\Models\Subject::where('has_practical', true)->count();

        return view('pages.support_team.subjects.index', $d);
    }

    /**
     * Normalize subject Theory / Practical toggles, Direct vs Internal/Final split, and full & pass marks.
     */
    protected function buildMarkingSchemePayload($req): array
    {
        $hasPractical = filter_var($req->input('has_practical', false), FILTER_VALIDATE_BOOLEAN);
        $hasTheory = $req->has('has_theory')
            ? filter_var($req->input('has_theory'), FILTER_VALIDATE_BOOLEAN)
            : true;

        if (! $hasTheory && ! $hasPractical) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'has_theory' => [__('Please enable at least Theory or Practical marks for this subject.')],
            ]);
        }

        $hasSplitInputs = $req->filled('theory_internal_max')
            || $req->filled('theory_final_max')
            || $req->filled('practical_internal_max')
            || $req->filled('practical_final_max');

        $useInternalFinal = $req->has('use_internal_final')
            ? filter_var($req->input('use_internal_final'), FILTER_VALIDATE_BOOLEAN)
            : $hasSplitInputs;

        $theoryInternalMax = 0.00;
        $theoryInternalPass = 0.00;
        $theoryFinalMax = 0.00;
        $theoryFinalPass = 0.00;
        $theoryMax = 0.00;
        $theoryPass = 0.00;

        if ($hasTheory) {
            if ($useInternalFinal) {
                if ($req->filled('theory_internal_max') || $req->filled('theory_final_max')) {
                    $theoryInternalMax = round((float) $req->input('theory_internal_max', 0), 2);
                    $theoryInternalPass = $req->filled('theory_internal_pass')
                        ? round((float) $req->input('theory_internal_pass'), 2)
                        : ($theoryInternalMax > 0 ? round($theoryInternalMax * 0.4, 2) : 0.00);
                    $theoryFinalMax = round((float) $req->input('theory_final_max', 0), 2);
                    $theoryFinalPass = $req->filled('theory_final_pass')
                        ? round((float) $req->input('theory_final_pass'), 2)
                        : ($theoryFinalMax > 0 ? round($theoryFinalMax * 0.4, 2) : 0.00);
                } elseif ($req->filled('theory_max')) {
                    $theoryMaxInput = round((float) $req->input('theory_max'), 2);
                    $theoryPassInput = round((float) $req->input('theory_pass', round($theoryMaxInput * 0.4, 2)), 2);
                    $theoryInternalMax = round($theoryMaxInput * 0.20, 2);
                    $theoryFinalMax = round($theoryMaxInput - $theoryInternalMax, 2);
                    $theoryInternalPass = round($theoryPassInput * 0.20, 2);
                    $theoryFinalPass = round($theoryPassInput - $theoryInternalPass, 2);
                } else {
                    $theoryInternalMax = 20.00;
                    $theoryInternalPass = 8.00;
                    $theoryFinalMax = 80.00;
                    $theoryFinalPass = 32.00;
                }

                $theoryMax = round($theoryInternalMax + $theoryFinalMax, 2);
                $theoryPass = round($theoryInternalPass + $theoryFinalPass, 2);
            } else {
                $theoryMax = $req->filled('theory_max')
                    ? round((float) $req->input('theory_max'), 2)
                    : ($hasPractical ? 75.00 : 100.00);
                $theoryPass = $req->filled('theory_pass')
                    ? round((float) $req->input('theory_pass'), 2)
                    : round($theoryMax * 0.40, 2);
            }
        }

        $practicalInternalMax = 0.00;
        $practicalInternalPass = 0.00;
        $practicalFinalMax = 0.00;
        $practicalFinalPass = 0.00;
        $practicalMax = 0.00;
        $practicalPass = 0.00;

        if ($hasPractical) {
            if ($useInternalFinal) {
                if ($req->filled('practical_internal_max') || $req->filled('practical_final_max')) {
                    $practicalInternalMax = round((float) $req->input('practical_internal_max', 0), 2);
                    $practicalInternalPass = $req->filled('practical_internal_pass')
                        ? round((float) $req->input('practical_internal_pass'), 2)
                        : ($practicalInternalMax > 0 ? round($practicalInternalMax * 0.5, 2) : 0.00);
                    $practicalFinalMax = round((float) $req->input('practical_final_max', 0), 2);
                    $practicalFinalPass = $req->filled('practical_final_pass')
                        ? round((float) $req->input('practical_final_pass'), 2)
                        : ($practicalFinalMax > 0 ? round($practicalFinalMax * 0.5, 2) : 0.00);
                } elseif ($req->filled('practical_max')) {
                    $practicalMaxInput = round((float) $req->input('practical_max'), 2);
                    $practicalPassInput = round((float) $req->input('practical_pass', round($practicalMaxInput * 0.5, 2)), 2);
                    $practicalInternalMax = round($practicalMaxInput * 0.60, 2);
                    $practicalFinalMax = round($practicalMaxInput - $practicalInternalMax, 2);
                    $practicalInternalPass = round($practicalPassInput * 0.60, 2);
                    $practicalFinalPass = round($practicalPassInput - $practicalInternalPass, 2);
                } else {
                    $practicalInternalMax = 30.00;
                    $practicalInternalPass = 15.00;
                    $practicalFinalMax = 20.00;
                    $practicalFinalPass = 10.00;
                }

                $practicalMax = round($practicalInternalMax + $practicalFinalMax, 2);
                $practicalPass = round($practicalInternalPass + $practicalFinalPass, 2);
            } else {
                $practicalMax = $req->filled('practical_max')
                    ? round((float) $req->input('practical_max'), 2)
                    : ($hasTheory ? 25.00 : 50.00);
                $practicalPass = $req->filled('practical_pass')
                    ? round((float) $req->input('practical_pass'), 2)
                    : round($practicalMax * 0.40, 2);
            }
        }

        if ($theoryPass > $theoryMax || $practicalPass > $practicalMax
            || $theoryInternalPass > $theoryInternalMax || $theoryFinalPass > $theoryFinalMax
            || $practicalInternalPass > $practicalInternalMax || $practicalFinalPass > $practicalFinalMax
        ) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'theory_pass' => [__('Pass marks cannot exceed full marks.')],
            ]);
        }

        return [
            'has_theory' => $hasTheory,
            'has_practical' => $hasPractical,
            'use_internal_final' => $useInternalFinal,
            'credit_hour' => $req->filled('credit_hour') ? round((float) $req->input('credit_hour'), 2) : 4.00,
            'theory_internal_max' => $theoryInternalMax,
            'theory_internal_pass' => $theoryInternalPass,
            'theory_final_max' => $theoryFinalMax,
            'theory_final_pass' => $theoryFinalPass,
            'theory_max' => $theoryMax,
            'theory_pass' => $theoryPass,
            'practical_internal_max' => $practicalInternalMax,
            'practical_internal_pass' => $practicalInternalPass,
            'practical_final_max' => $practicalFinalMax,
            'practical_final_pass' => $practicalFinalPass,
            'practical_max' => $practicalMax,
            'practical_pass' => $practicalPass,
            'total_max' => round($theoryMax + $practicalMax, 2),
            'total_pass' => round($theoryPass + $practicalPass, 2),
        ];
    }

    public function store(SubjectCreate $req)
    {
        $data = array_merge(
            $req->only(['name', 'slug', 'teacher_id']),
            $this->buildMarkingSchemePayload($req)
        );
        $data['name'] = trim((string) $data['name']);
        $data['slug'] = trim((string) ($data['slug'] ?? ''));
        if ($data['slug'] === '') {
            $clean = preg_replace('/[^A-Za-z0-9]/', '', $data['name']);
            $data['slug'] = strtoupper(substr($clean, 0, 5) ?: 'SUB');
        }
        if (empty($data['teacher_id'])) {
            $data['teacher_id'] = null;
        }

        $classIds = $req->input('my_class_ids');
        if (!is_array($classIds) || empty($classIds)) {
            $classIds = [$req->input('my_class_id')];
        }

        $created = 0;
        try {
            foreach (array_unique(array_filter($classIds)) as $classId) {
                $exists = \App\Models\Subject::where('my_class_id', $classId)
                    ->whereRaw('LOWER(name) = ?', [strtolower($data['name'])])
                    ->exists();
                if (!$exists) {
                    $this->my_class->createSubject(array_merge($data, ['my_class_id' => $classId]));
                    $created++;
                }
            }
        } catch (\Illuminate\Database\QueryException $e) {
            \Illuminate\Support\Facades\Log::warning('Subject store query failure prevented 500: ' . $e->getMessage());
            if ((string) $e->getCode() === '23000' && str_contains($e->getMessage(), 'teacher_id')) {
                return response()->json([
                    'ok' => false,
                    'msg' => __('Please select a Subject Teacher or run database migrations on the server so optional teacher assignment is supported.')
                ], 422);
            }
            if ((string) $e->getCode() === '23000' || str_contains($e->getMessage(), 'Duplicate entry')) {
                return response()->json(['ok' => false, 'msg' => __('Subject already exists for the selected class(es).')], 422);
            }
            throw $e;
        }

        if ($created === 0) {
            return response()->json(['ok' => false, 'msg' => __('Subject already exists for the selected class(es).')], 422);
        }

        return Qs::jsonStoreOk();
    }

    public function edit($id)
    {
        $d['s'] = $sub = $this->my_class->findSubject($id);
        $d['my_classes'] = $this->my_class->all();
        $d['teachers'] = $this->user->getUserByType('teacher');

        return is_null($sub) ? Qs::goWithDanger('subjects.index') : view('pages.support_team.subjects.edit', $d);
    }

    public function update(SubjectUpdate $req, $id)
    {
        $data = array_merge(
            $req->only(['name', 'slug', 'my_class_id', 'teacher_id']),
            $this->buildMarkingSchemePayload($req)
        );
        $data['name'] = trim((string) $data['name']);
        $data['slug'] = trim((string) ($data['slug'] ?? ''));
        if ($data['slug'] === '') {
            $clean = preg_replace('/[^A-Za-z0-9]/', '', $data['name']);
            $data['slug'] = strtoupper(substr($clean, 0, 5) ?: 'SUB');
        }
        if (empty($data['teacher_id'])) {
            $data['teacher_id'] = null;
        }

        try {
            $this->my_class->updateSubject($id, $data);
        } catch (\Illuminate\Database\QueryException $e) {
            if ((string) $e->getCode() === '23000' || str_contains($e->getMessage(), 'Duplicate entry')) {
                return response()->json(['ok' => false, 'msg' => __('Subject with this name already exists in the selected class.')], 422);
            }
            throw $e;
        }

        return Qs::jsonUpdateOk();
    }

    /**
     * Update only the marking scheme (Theory/Practical toggles, I/F breakdown toggle, full & pass marks)
     * for an individual subject cleanly via AJAX or form post.
     */
    public function updateScheme(\Illuminate\Http\Request $req, $id)
    {
        $req->validate([
            'has_theory' => 'sometimes|boolean',
            'has_practical' => 'sometimes|boolean',
            'use_internal_final' => 'sometimes|boolean',
            'credit_hour' => 'nullable|numeric|min:0.5|max:20',
            'theory_max' => 'nullable|numeric|min:0|max:1000',
            'theory_pass' => 'nullable|numeric|min:0|max:1000',
            'practical_max' => 'nullable|numeric|min:0|max:1000',
            'practical_pass' => 'nullable|numeric|min:0|max:1000',
            'theory_internal_max' => 'nullable|numeric|min:0|max:500',
            'theory_internal_pass' => 'nullable|numeric|min:0|max:500',
            'theory_final_max' => 'nullable|numeric|min:0|max:500',
            'theory_final_pass' => 'nullable|numeric|min:0|max:500',
            'practical_internal_max' => 'nullable|numeric|min:0|max:500',
            'practical_internal_pass' => 'nullable|numeric|min:0|max:500',
            'practical_final_max' => 'nullable|numeric|min:0|max:500',
            'practical_final_pass' => 'nullable|numeric|min:0|max:500',
        ]);

        $subject = \App\Models\Subject::findOrFail($id);
        $data = $this->buildMarkingSchemePayload($req);
        $this->my_class->updateSubject($subject->id, $data);
        $subject->refresh();

        if ($req->expectsJson() || $req->ajax()) {
            return response()->json([
                'ok' => true,
                'msg' => __('Subject marking scheme updated.'),
                'scheme' => $subject->getEffectiveScheme(),
            ]);
        }

        return back()->with('flash_success', __('Subject marking scheme updated.'));
    }

    public function destroy($id)
    {
        if (\App\Models\Mark::where('subject_id', $id)->exists()
            || \App\Models\TimeTable::where('subject_id', $id)->exists()
        ) {
            return back()->with('flash_danger', __('Cannot delete subject with existing examination marks or timetable entries.'));
        }

        $this->my_class->deleteSubject($id);
        return back()->with('flash_success', __('msg.del_ok'));
    }
}
