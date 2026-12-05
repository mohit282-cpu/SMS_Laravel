<?php

namespace App\Http\Controllers\SupportTeam;

use App\Helpers\Qs;
use App\Http\Requests\Section\SectionCreate;
use App\Http\Requests\Section\SectionUpdate;
use App\Repositories\MyClassRepo;
use App\Http\Controllers\Controller;
use App\Repositories\UserRepo;

class SectionController extends Controller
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
        $sections = $this->my_class->getAllSections();
        $sections->loadCount('student_record');

        $d['sections'] = $sections;
        $d['teachers'] = $this->user->getUserByType('teacher');
        $d['total_sections'] = \App\Models\Section::count();
        $d['total_classes'] = \App\Models\MyClass::count();
        $d['assigned_teachers'] = \App\Models\Section::whereNotNull('teacher_id')->count();
        $d['total_students'] = \App\Models\StudentRecord::count();

        return view('pages.support_team.sections.index', $d);
    }

    public function store(SectionCreate $req)
    {
        $data = $req->validated();
        $data['teacher_id'] = !empty($data['teacher_id']) ? (int) $data['teacher_id'] : null;
        $this->my_class->createSection($data);

        return Qs::jsonStoreOk();
    }

    public function edit($id)
    {
        $d['s'] = $s = $this->my_class->findSection($id);
        $d['teachers'] = $this->user->getUserByType('teacher');

        return is_null($s) ? Qs::goWithDanger('sections.index') :view('pages.support_team.sections.edit', $d);
    }

    public function update(SectionUpdate $req, $id)
    {
        $data = [
            'name' => $req->validated()['name'],
            'teacher_id' => !empty($req->validated()['teacher_id']) ? (int) $req->validated()['teacher_id'] : null,
        ];
        $this->my_class->updateSection($id, $data);

        return Qs::jsonUpdateOk();
    }

    public function destroy($id)
    {
        if($this->my_class->isActiveSection($id)){
            return back()->with('pop_warning', 'Every class must have a default section, You Cannot Delete It');
        }

        if (\App\Models\StudentRecord::where('section_id', $id)->exists()
            || \App\Models\Mark::where('section_id', $id)->exists()
            || \App\Models\ExamRecord::where('section_id', $id)->exists()
        ) {
            return back()->with('flash_danger', __('Cannot delete section with existing students or examination records.'));
        }

        $this->my_class->deleteSection($id);
        return back()->with('flash_success', __('msg.del_ok'));
    }

}
