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
     * Normalize subject practical flag and Internal/Final marking scheme values.
     */
    protected function buildMarkingSchemePayload($req): array
    {
        $hasPractical = (bool) $req->input('has_practical', false);

        if ($req->filled('theory_internal_max') || $req->filled('theory_final_max')) {
            $theoryInternalMax = round((float) $req->input('theory_internal_max', 20), 2);
            $theoryInternalPass = round((float) $req->input('theory_internal_pass', round($theoryInternalMax * 0.4, 2)), 2);
            $theoryFinalMax = round((float) $req->input('theory_final_max', 80), 2);
            $theoryFinalPass = round((float) $req->input('theory_final_pass', round($theoryFinalMax * 0.4, 2)), 2);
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

        if ($hasPractical) {
            if ($req->filled('practical_internal_max') || $req->filled('practical_final_max')) {
                $practicalInternalMax = round((float) $req->input('practical_internal_max', 30), 2);
                $practicalInternalPass = round((float) $req->input('practical_internal_pass', round($practicalInternalMax * 0.5, 2)), 2);
                $practicalFinalMax = round((float) $req->input('practical_final_max', 20), 2);
                $practicalFinalPass = round((float) $req->input('practical_final_pass', round($practicalFinalMax * 0.5, 2)), 2);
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
        } else {
            $practicalInternalMax = 0.00;
            $practicalInternalPass = 0.00;
            $practicalFinalMax = 0.00;
            $practicalFinalPass = 0.00;
        }

        $practicalMax = round($practicalInternalMax + $practicalFinalMax, 2);
        $practicalPass = round($practicalInternalPass + $practicalFinalPass, 2);

        return [
            'has_practical' => $hasPractical,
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
