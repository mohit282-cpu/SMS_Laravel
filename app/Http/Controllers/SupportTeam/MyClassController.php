<?php

namespace App\Http\Controllers\SupportTeam;

use App\Helpers\Qs;
use App\Http\Requests\MyClass\ClassCreate;
use App\Http\Requests\MyClass\ClassUpdate;
use App\Models\ClassType;
use App\Models\Grade;
use App\Models\MyClass;
use App\Repositories\MyClassRepo;
use App\Repositories\UserRepo;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class MyClassController extends Controller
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
        $d['my_classes'] = $this->my_class->all()->loadMissing(['class_type', 'sections'])->loadCount(['sections', 'student_record']);
        $d['class_types'] = ClassType::withCount(['classes', 'grades'])->orderBy('name', 'asc')->get();
        $d['total_classes'] = MyClass::count();
        $d['total_sections'] = \App\Models\Section::count();
        $d['total_students'] = \App\Models\StudentRecord::count();
        $d['total_class_types'] = $d['class_types']->count();

        return view('pages.support_team.classes.index', $d);
    }

    public function store(ClassCreate $req)
    {
        $data = $req->only(['name', 'code', 'class_type_id']);
        $rawCode = isset($data['code']) ? trim((string) $data['code']) : '';
        if ($rawCode !== '') {
            $data['code'] = ctype_digit($rawCode) && strlen($rawCode) < 3
                ? str_pad($rawCode, 3, '0', STR_PAD_LEFT)
                : strtoupper($rawCode);
        } else {
            $data['code'] = MyClass::generateNextCode();
        }
        $mc = $this->my_class->create($data);

        // Create Default Section
        $s =['my_class_id' => $mc->id,
            'name' => 'A',
            'active' => 1,
            'teacher_id' => NULL,
        ];

        $this->my_class->createSection($s);

        return Qs::jsonStoreOk();
    }

    public function edit($id)
    {
        $d['c'] = $c = $this->my_class->find($id);

        return is_null($c) ? Qs::goWithDanger('classes.index') : view('pages.support_team.classes.edit', $d) ;
    }

    public function update(ClassUpdate $req, $id)
    {
        $data = $req->only(['name', 'code']);
        if (array_key_exists('code', $data)) {
            $trimmed = trim((string) $data['code']);
            if ($trimmed !== '') {
                $data['code'] = ctype_digit($trimmed) && strlen($trimmed) < 3
                    ? str_pad($trimmed, 3, '0', STR_PAD_LEFT)
                    : strtoupper($trimmed);
            } else {
                $data['code'] = MyClass::generateNextCode();
            }
        }
        $this->my_class->update($id, $data);

        return Qs::jsonUpdateOk();
    }

    public function destroy($id)
    {
        if (\App\Models\StudentRecord::where('my_class_id', $id)->exists()
            || \App\Models\Payment::where('my_class_id', $id)->exists()
            || \App\Models\Mark::where('my_class_id', $id)->exists()
            || \App\Models\ExamRecord::where('my_class_id', $id)->exists()
            || \App\Models\TimeTableRecord::where('my_class_id', $id)->exists()
        ) {
            return back()->with('flash_danger', __('Cannot delete class with existing students, payments, marks, or timetables.'));
        }

        $this->my_class->delete($id);
        return back()->with('flash_success', __('msg.del_ok'));
    }

    public function storeType(Request $req)
    {
        $validated = $req->validate([
            'name' => 'required|string|max:100|unique:class_types,name',
            'code' => 'nullable|string|max:20|unique:class_types,code',
        ]);

        $code = trim((string) ($validated['code'] ?? ''));
        if ($code === '') {
            $words = preg_split('/\s+/', trim($validated['name'])) ?: [];
            $initials = '';
            foreach ($words as $w) {
                $initials .= Str::upper(Str::substr(preg_replace('/[^A-Za-z0-9]/', '', $w), 0, 1));
            }
            $base = $initials !== '' ? $initials : Str::upper(Str::substr(Str::slug($validated['name'], ''), 0, 4));
            $code = $base ?: 'CT';
            $suffix = 1;
            while (ClassType::where('code', $code)->exists()) {
                $code = $base . $suffix++;
            }
        } else {
            $code = Str::upper($code);
        }

        $ct = ClassType::create([
            'name' => trim($validated['name']),
            'code' => $code,
        ]);

        if ($req->expectsJson()) {
            return response()->json([
                'ok' => true,
                'msg' => __('Class level created successfully.'),
                'class_type' => [
                    'id' => $ct->id,
                    'name' => $ct->name,
                    'code' => $ct->code,
                    'classes_count' => 0,
                    'grades_count' => 0,
                ],
            ]);
        }

        return back()->with('flash_success', __('Class level created successfully.'));
    }

    public function updateType(Request $req, $id)
    {
        $ct = ClassType::findOrFail($id);

        $validated = $req->validate([
            'name' => 'required|string|max:100|unique:class_types,name,' . $ct->id,
            'code' => 'required|string|max:20|unique:class_types,code,' . $ct->id,
        ]);

        $ct->update([
            'name' => trim($validated['name']),
            'code' => Str::upper(trim($validated['code'])),
        ]);

        if ($req->expectsJson()) {
            return response()->json([
                'ok' => true,
                'msg' => __('Class level updated successfully.'),
                'class_type' => [
                    'id' => $ct->id,
                    'name' => $ct->name,
                    'code' => $ct->code,
                ],
            ]);
        }

        return back()->with('flash_success', __('Class level updated successfully.'));
    }

    public function destroyType(Request $req, $id)
    {
        $ct = ClassType::findOrFail($id);

        if (MyClass::where('class_type_id', $ct->id)->exists() || Grade::where('class_type_id', $ct->id)->exists()) {
            $msg = __('Cannot delete this class level because classes or grading scales are assigned to it.');
            if ($req->expectsJson()) {
                return response()->json(['ok' => false, 'msg' => $msg], 422);
            }
            return back()->with('flash_danger', $msg);
        }

        $ct->delete();

        if ($req->expectsJson()) {
            return response()->json([
                'ok' => true,
                'msg' => __('Class level deleted successfully.'),
            ]);
        }

        return back()->with('flash_success', __('Class level deleted successfully.'));
    }

}
