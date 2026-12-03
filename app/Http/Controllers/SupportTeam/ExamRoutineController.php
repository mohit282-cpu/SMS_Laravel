<?php

namespace App\Http\Controllers\SupportTeam;

use App\Helpers\Qs;
use App\Http\Controllers\Controller;
use App\Models\Exam;
use App\Models\ExamRoutine;
use App\Models\MyClass;
use App\Models\Setting;
use App\Models\Subject;
use App\Services\BikramSambatService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ExamRoutineController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
        $this->middleware('teamSA', ['except' => ['print']]);
    }

    /**
     * Manage exam routine for an examination, class by class.
     */
    public function index(Exam $exam, Request $request)
    {
        $classes = MyClass::with('class_type')->orderBy('name')->get();
        $routineCounts = ExamRoutine::where('exam_id', $exam->id)
            ->selectRaw('my_class_id, COUNT(*) as total')
            ->groupBy('my_class_id')
            ->pluck('total', 'my_class_id');

        $requestedClassId = (int) $request->input('class_id');
        $selectedClass = $requestedClassId
            ? $classes->firstWhere('id', $requestedClassId)
            : $classes->first();

        $subjects = collect();
        $routines = collect();

        if ($selectedClass) {
            $subjects = Subject::where('my_class_id', $selectedClass->id)
                ->orderBy('name')
                ->get();

            $routines = ExamRoutine::with('subject')
                ->where('exam_id', $exam->id)
                ->where('my_class_id', $selectedClass->id)
                ->orderByRaw('COALESCE(exam_date, "9999-12-31") ASC')
                ->orderBy('exam_date_bs')
                ->orderBy('start_time')
                ->get();
        }

        return view('pages.support_team.exams.routine.index', [
            'exam' => $exam,
            'classes' => $classes,
            'selectedClass' => $selectedClass,
            'subjects' => $subjects,
            'routines' => $routines,
            'routineCounts' => $routineCounts,
        ]);
    }

    /**
     * Store or update a subject schedule in an exam routine for a class.
     */
    public function store(Request $request, Exam $exam)
    {
        $validated = $request->validate([
            'my_class_id' => 'required|exists:my_classes,id',
            'subject_id' => 'required|exists:subjects,id',
            'exam_date_bs' => 'required|string|max:20',
            'start_time' => 'required|string|max:20',
            'end_time' => 'required|string|max:20',
            'room_no' => 'nullable|string|max:50',
            'instructions' => 'nullable|string|max:255',
        ]);

        $subjectBelongsToClass = Subject::where('id', $validated['subject_id'])
            ->where('my_class_id', $validated['my_class_id'])
            ->exists();

        if (!$subjectBelongsToClass) {
            return back()->withInput()->with('flash_danger', __('Selected subject does not belong to the chosen class.'));
        }

        $adDate = $this->convertBsToAd($validated['exam_date_bs']);
        if ($adDate === false) {
            return back()->withInput()->with('flash_danger', __('Invalid Bikram Sambat date. Please use YYYY-MM-DD format (e.g. 2083-09-10).'));
        }

        ExamRoutine::updateOrCreate(
            [
                'exam_id' => $exam->id,
                'my_class_id' => (int) $validated['my_class_id'],
                'subject_id' => (int) $validated['subject_id'],
            ],
            [
                'exam_date_bs' => trim($validated['exam_date_bs']),
                'exam_date' => $adDate,
                'start_time' => trim($validated['start_time']),
                'end_time' => trim($validated['end_time']),
                'room_no' => $validated['room_no'] ? trim($validated['room_no']) : null,
                'instructions' => $validated['instructions'] ? trim($validated['instructions']) : null,
                'year' => $exam->year ?: Qs::getCurrentSession(),
                'created_by' => Auth::id(),
            ]
        );

        return redirect()
            ->route('exams.routine.index', ['exam' => $exam->id, 'class_id' => $validated['my_class_id']])
            ->with('flash_success', __('Exam routine schedule saved successfully.'));
    }

    /**
     * Update an existing exam routine entry.
     */
    public function update(Request $request, ExamRoutine $routine)
    {
        $validated = $request->validate([
            'exam_date_bs' => 'required|string|max:20',
            'start_time' => 'required|string|max:20',
            'end_time' => 'required|string|max:20',
            'room_no' => 'nullable|string|max:50',
            'instructions' => 'nullable|string|max:255',
        ]);

        $adDate = $this->convertBsToAd($validated['exam_date_bs']);
        if ($adDate === false) {
            return back()->withInput()->with('flash_danger', __('Invalid Bikram Sambat date. Please use YYYY-MM-DD format (e.g. 2083-09-10).'));
        }

        $routine->update([
            'exam_date_bs' => trim($validated['exam_date_bs']),
            'exam_date' => $adDate,
            'start_time' => trim($validated['start_time']),
            'end_time' => trim($validated['end_time']),
            'room_no' => $validated['room_no'] ? trim($validated['room_no']) : null,
            'instructions' => $validated['instructions'] ? trim($validated['instructions']) : null,
        ]);

        return redirect()
            ->route('exams.routine.index', ['exam' => $routine->exam_id, 'class_id' => $routine->my_class_id])
            ->with('flash_success', __('Exam routine entry updated successfully.'));
    }

    /**
     * Remove an exam routine entry.
     */
    public function destroy(ExamRoutine $routine)
    {
        $examId = $routine->exam_id;
        $classId = $routine->my_class_id;
        $routine->delete();

        return redirect()
            ->route('exams.routine.index', ['exam' => $examId, 'class_id' => $classId])
            ->with('flash_success', __('Exam routine entry removed.'));
    }

    /**
     * Print result-style exam routine with school logo and watermark.
     */
    public function print(Exam $exam, $class_id = null)
    {
        $s = Setting::all()->pluck('description', 'type');

        if ($class_id) {
            $classes = collect([MyClass::with('class_type')->findOrFail($class_id)]);
        } else {
            $classIds = ExamRoutine::where('exam_id', $exam->id)
                ->distinct()
                ->pluck('my_class_id');

            $classes = $classIds->isNotEmpty()
                ? MyClass::with('class_type')->whereIn('id', $classIds)->orderBy('name')->get()
                : MyClass::with('class_type')->orderBy('name')->get();
        }

        $routinesByClass = ExamRoutine::with('subject')
            ->where('exam_id', $exam->id)
            ->whereIn('my_class_id', $classes->pluck('id'))
            ->orderByRaw('COALESCE(exam_date, "9999-12-31") ASC')
            ->orderBy('exam_date_bs')
            ->orderBy('start_time')
            ->get()
            ->groupBy('my_class_id');

        return view('pages.support_team.exams.routine.print', [
            'exam' => $exam,
            'classes' => $classes,
            'routinesByClass' => $routinesByClass,
            's' => $s,
            'singleClass' => (bool) $class_id,
        ]);
    }

    protected function convertBsToAd(string $bsDate)
    {
        try {
            $conv = app(BikramSambatService::class)->bsToAd(trim($bsDate));
            return $conv['ad_date'] ?? null;
        } catch (\Throwable $e) {
            return false;
        }
    }
}
