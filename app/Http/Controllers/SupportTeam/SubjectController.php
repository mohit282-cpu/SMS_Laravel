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

    public function store(SubjectCreate $req)
    {
        $data = $req->only(['name', 'slug', 'teacher_id']);
        if (empty($data['slug'])) {
            $clean = preg_replace('/[^A-Za-z0-9]/', '', $data['name']);
            $data['slug'] = strtoupper(substr($clean, 0, 5) ?: 'SUB');
        }

        $classIds = $req->input('my_class_ids');
        if (!is_array($classIds) || empty($classIds)) {
            $classIds = [$req->input('my_class_id')];
        }

        $created = 0;
        foreach (array_unique(array_filter($classIds)) as $classId) {
            $exists = \App\Models\Subject::where('my_class_id', $classId)
                ->whereRaw('LOWER(name) = ?', [strtolower(trim($data['name']))])
                ->exists();
            if (!$exists) {
                $this->my_class->createSubject(array_merge($data, ['my_class_id' => $classId]));
                $created++;
            }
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
        $data = $req->all();
        $this->my_class->updateSubject($id, $data);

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
