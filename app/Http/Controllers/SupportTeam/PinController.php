<?php

namespace App\Http\Controllers\SupportTeam;

use App\Helpers\Qs;
use App\Http\Requests\Pin\PinCreate;
use App\Http\Requests\Pin\PinVerify;
use App\Repositories\PinRepo;
use App\Http\Controllers\Controller;
use App\Repositories\UserRepo;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Str;

class PinController extends Controller
{
    protected  $pin, $examIsLocked, $user;

    public function __construct(PinRepo $pin, UserRepo $user)
    {
        $this->pin = $pin;
        $this->user = $user;
        $this->middleware('examIsLocked');
        $this->middleware('teamSA', ['except' => ['verify', 'enter_pin'] ]);
    }

    public function index()
    {
        $d['pin_count'] = $this->pin->countValid();
        $d['valid_pins'] = $this->pin->getValid();
        $d['used_pins'] = $this->pin->getInValid();
        return view('pages.support_team.pins.index', $d);
    }

    public function create()
    {
        if($this->pin->countValid() > 500){
            return redirect()->route('pins.index')->with('flash_danger', __('msg.pin_max'));
        }

        return view('pages.support_team.pins.create');
    }

    public function enter_pin($student_id)
    {
        if(Qs::userIsTeamSA()) {
            return redirect(route('dashboard'));
        }

        $decodedId = $this->resolveAuthorizedStudentId($student_id);
        if (!$decodedId) {
            abort(403, __('msg.denied'));
        }

        if($this->checkPinVerified($decodedId))
        {
            return Session::has('marks_url') ? redirect(Session::get('marks_url')) : redirect()->route('dashboard');
        }
        $d['student'] = $this->user->find($decodedId);
        if (!$d['student']) {
            return redirect()->route('dashboard')->with('flash_danger', __('msg.rnf'));
        }

        return view('pages.support_team.pins.enter', $d);
    }

    public function verify(PinVerify $req, $student_id)
    {
        $decodedId = $this->resolveAuthorizedStudentId($student_id);
        if (!$decodedId) {
            abort(403, __('msg.denied'));
        }

        $user = Auth::user();
        $code = $this->pin->findValidCode($req->pin_code);
        if($code->count() < 1){
            $code = $this->pin->getUserPin($req->pin_code, $user->id, $decodedId);
        }
        if($code->count() > 0 && $code->first()->times_used < 6 ){
            $code = $code->first();
            $d['times_used'] = (int)$code->times_used + 1;
            $d['user_id'] = $user->id;
            $d['student_id'] = $decodedId;
            $d['user_type'] = $user->user_type;
            $d['used'] = 1;
            $this->pin->update($code->id, $d);

            $verified = (array) Session::get('pin_verified_ids', []);
            if (!in_array((int)$decodedId, $verified, true)) {
                $verified[] = (int)$decodedId;
            }
            Session::put('pin_verified_ids', $verified);
            Session::put('pin_verified', $decodedId);

            return Session::has('marks_url') ? redirect(Session::get('marks_url')) : redirect()->route('dashboard');
        }

        return redirect()->route('pins.enter', Qs::hash($decodedId))->with('flash_danger', __('msg.pin_fail'));
    }

    public function store(PinCreate $req)
    {
        $num = $req->pin_count;
        $data = [];
        for($i = 0; $i < $num; $i++){
            $code = Str::random(5).'-'.Str::random(5).'-'.Str::random(6);
            $data[] = ['code' => strtoupper($code)];
        }

         $this->pin->create($data);
        return redirect()->route('pins.index')->with('flash_success', __('msg.pin_create'));
    }

    public function destroy()
    {
        $this->pin->deleteUsed();
        return back()->with('flash_success', 'Pins Deleted Successfully');
    }

    protected function checkPinVerified($st_id)
    {
        $verified = (array) Session::get('pin_verified_ids', []);
        if (in_array((int)$st_id, $verified, true)) {
            return true;
        }
        return Session::has('pin_verified') && (string) Session::get('pin_verified') === (string) $st_id;
    }

    protected function resolveAuthorizedStudentId($rawStudentId): ?int
    {
        $decoded = Qs::decodeHash((string) $rawStudentId);
        $studentId = $decoded ? (int) $decoded : (is_numeric($rawStudentId) ? (int) $rawStudentId : 0);
        if ($studentId <= 0) {
            return null;
        }

        $user = Auth::user();
        if (!$user) {
            return null;
        }

        if (Qs::userIsTeamSA()) {
            return $studentId;
        }
        if (Qs::userIsStudent() && (int) $user->id === $studentId) {
            return $studentId;
        }
        if (Qs::userIsParent() && Qs::userIsMyChild($studentId, $user->id)) {
            return $studentId;
        }
        if (Qs::userIsTeacher()) {
            $sr = \App\Models\StudentRecord::where('user_id', $studentId)->first();
            if ($sr) {
                $isSectionTeacher = \App\Models\Section::where('id', $sr->section_id)->where('teacher_id', $user->id)->exists();
                $teachesClassSubject = \App\Models\Subject::where('my_class_id', $sr->my_class_id)->where('teacher_id', $user->id)->exists();
                if ($isSectionTeacher || $teachesClassSubject) {
                    return $studentId;
                }
            }
        }

        return null;
    }

}
