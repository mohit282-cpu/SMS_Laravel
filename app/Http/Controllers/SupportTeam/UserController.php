<?php

namespace App\Http\Controllers\SupportTeam;

use App\Helpers\Qs;
use App\Http\Requests\UserRequest;
use App\Repositories\LocationRepo;
use App\Repositories\MyClassRepo;
use App\Repositories\UserRepo;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;


class UserController extends Controller
{
    protected $user, $loc, $my_class;

    public function __construct(UserRepo $user, LocationRepo $loc, MyClassRepo $my_class)
    {
        $this->middleware('teamSA', ['only' => ['index', 'store', 'edit', 'update'] ]);
        $this->middleware('super_admin', ['only' => ['reset_pass','destroy'] ]);

        $this->user = $user;
        $this->loc = $loc;
        $this->my_class = $my_class;
    }

    public function index()
    {
        $ut = $this->user->getAllTypes();
        $ut2 = $ut->where('level', '>', 2);

        $d['user_types'] = Qs::userIsAdmin() ? $ut2 : $ut;
        $d['states'] = $this->loc->getStates();
        $d['provinces'] = \App\Models\NepalProvince::where('is_active', true)->orderBy('id')->get();
        $d['users'] = $this->user->getPTAUsers();
        $d['nationals'] = $this->loc->getAllNationals();
        $d['blood_groups'] = $this->user->getBloodGroups();
        return view('pages.support_team.users.index', $d);
    }

    public function create()
    {
        return redirect()->route('users.index');
    }

    public function edit($id)
    {
        $id = Qs::decodeHash($id);
        $d['user'] = $this->user->find($id);
        $d['states'] = $this->loc->getStates();
        $d['provinces'] = \App\Models\NepalProvince::where('is_active', true)->orderBy('id')->get();
        $d['users'] = $this->user->getPTAUsers();
        $d['blood_groups'] = $this->user->getBloodGroups();
        $d['nationals'] = $this->loc->getAllNationals();
        return view('pages.support_team.users.edit', $d);
    }

    public function reset_pass(Request $request, $id)
    {
        if (!Qs::userIsSuperAdmin()) {
            abort(403, __('Unauthorized: Only Super Admins can reset staff/user passwords.'));
        }

        $id = Qs::decodeHash($id) ?: (is_numeric($id) ? (int)$id : null);
        if (!$id) {
            return $request->expectsJson()
                ? response()->json(['status' => 'error', 'message' => __('msg.rnf')], 404)
                : back()->with('flash_danger', __('msg.rnf'));
        }

        $targetUser = $this->user->find($id);
        if (!$targetUser) {
            return $request->expectsJson()
                ? response()->json(['status' => 'error', 'message' => __('msg.rnf')], 404)
                : back()->with('flash_danger', __('msg.rnf'));
        }

        // Redirect if Making Changes to Head of Super Admins
        if (Qs::headSA($id)) {
            return $request->expectsJson()
                ? response()->json(['status' => 'error', 'message' => __('msg.denied')], 403)
                : back()->with('flash_danger', __('msg.denied'));
        }

        // Prevent non-head super admin from resetting another super admin
        if ($targetUser->user_type === 'super_admin' && !Qs::headSA(Auth::id()) && Auth::id() != $id) {
            abort(403, __('Unauthorized to reset super admin accounts.'));
        }

        $result = app(\App\Services\PasswordResetService::class)->resetToTemporaryPassword($targetUser, Auth::user());

        if ($request->expectsJson()) {
            return response()->json(['status' => 'success', 'data' => $result]);
        }

        return back()
            ->with('flash_success', $result['message'])
            ->with('password_reset_modal', $result);
    }

    public function store(UserRequest $req)
    {
        $user_type = $this->user->findType($req->user_type)->title;

        $data = $req->except(Qs::getStaffRecord());
        $data['name'] = ucwords($req->name);
        $data['user_type'] = $user_type;
        $data['photo'] = Qs::getDefaultUserImage();
        $data['code'] = strtoupper(Str::random(10));

        $user_is_staff = in_array($user_type, Qs::getStaff());
        $user_is_teamSA = in_array($user_type, Qs::getTeamSA());

        $emp_time = $req->emp_date ? strtotime($req->emp_date) : time();
        $staff_id = Qs::getAppCode().'/STAFF/'.date('Y/m', $emp_time).'/'.mt_rand(1000, 9999);
        $data['username'] = $uname = ($user_is_teamSA) ? $req->username : ($req->username ?: $staff_id);

        $pass = $req->password ?: Str::random(10);
        $data['password'] = Hash::make($pass);
        session()->flash('temp_password', $pass);

        if($req->hasFile('photo')) {
            $photo = $req->file('photo');
            $f = Qs::getFileMetaData($photo);
            $f['name'] = 'photo.' . $f['ext'];
            $f['path'] = $photo->storeAs(Qs::getUploadPath($user_type).$data['code'], $f['name']);
            $data['photo'] = asset('storage/' . $f['path']);
        }

        /* Ensure that both username and Email are not blank*/
        if(!$uname && !$req->email){
            return back()->with('pop_error', __('msg.user_invalid'));
        }

        $user = $this->user->create($data); // Create User

        /* CREATE STAFF RECORD */
        if($user_is_staff){
            $d2 = $req->only(Qs::getStaffRecord());
            $d2['user_id'] = $user->id;
            $d2['code'] = $staff_id;
            $this->user->createStaffRecord($d2);
        }

        app(\App\Services\AuditLogService::class)->log(
            'user.create',
            'administration',
            "Created user account '{$user->name}' ({$user->user_type}, Username: {$user->username})",
            $user,
            [],
            ['name' => $user->name, 'username' => $user->username, 'user_type' => $user->user_type],
            'success'
        );

        return Qs::jsonStoreOk();
    }

    public function update(UserRequest $req, $id)
    {
        $id = Qs::decodeHash($id);

        // Redirect if Making Changes to Head of Super Admins
        if(Qs::headSA($id)){
            return Qs::json(__('msg.denied'), FALSE);
        }

        $user = $this->user->find($id);
        if (!$user) {
            return Qs::json(__('msg.rnf'), FALSE);
        }

        $user_type = $user->user_type;
        $user_is_staff = in_array($user_type, Qs::getStaff());

        $data = $req->except(Qs::getStaffRecord());
        $data['name'] = ucwords($req->name);
        $data['user_type'] = $user_type;
        $data['username'] = $user->username;

        if($req->hasFile('photo')) {
            $photo = $req->file('photo');
            $f = Qs::getFileMetaData($photo);
            $f['name'] = 'photo.' . $f['ext'];
            $f['path'] = $photo->storeAs(Qs::getUploadPath($user_type).$user->code, $f['name']);
            $data['photo'] = asset('storage/' . $f['path']);
        }

        $this->user->update($id, $data);   /* UPDATE USER RECORD */

        /* UPDATE STAFF RECORD */
        if($user_is_staff){
            $d2 = $req->only(Qs::getStaffRecord());
            $d2['code'] = $data['username'];
            $this->user->updateStaffRecord(['user_id' => $id], $d2);
        }

        app(\App\Services\AuditLogService::class)->log(
            'user.update',
            'administration',
            "Updated user account '{$user->name}' ({$user->user_type}, ID: {$id})",
            $user,
            [],
            $data,
            'success'
        );

        return Qs::jsonUpdateOk();
    }

    public function show($user_id)
    {
        $user_id = Qs::decodeHash($user_id);
        if(!$user_id){return back();}

        $data['user'] = $user = $this->user->find($user_id);
        if (!$user) {
            return back()->with('pop_error', __('msg.rnf'));
        }

        /* Prevent unauthorized profile access (including teachers viewing Admin/Super Admin profiles) */
        if (Auth::user()->id != $user_id) {
            if (in_array($user->user_type, Qs::getTeamSA(), true) && !Qs::userIsTeamSA()) {
                return redirect(route('dashboard'))->with('pop_error', __('msg.denied'));
            }
            if (!Qs::userIsTeamSAT() && !Qs::userIsMyChild($user_id, Auth::user()->id)) {
                return redirect(route('dashboard'))->with('pop_error', __('msg.denied'));
            }
        }

        return view('pages.support_team.users.show', $data);
    }

    public function destroy($id)
    {
        $id = Qs::decodeHash($id);

        // Redirect if Making Changes to Head of Super Admins
        if(Qs::headSA($id)){
            return back()->with('pop_error', __('msg.denied'));
        }

        $user = $this->user->find($id);
        if (!$user) {
            return back()->with('pop_error', __('msg.rnf'));
        }
        $deletedName = $user->name;
        $deletedRole = $user->user_type;

        if($user->user_type == 'teacher' && ($this->userTeachesSubject($user) || \App\Models\Section::where('teacher_id', $user->id)->exists())) {
            return back()->with('pop_error', __('msg.del_teacher'));
        }

        if ($user->user_type === 'parent' && \App\Models\StudentRecord::where('my_parent_id', $user->id)->exists()) {
            return back()->with('pop_error', __('Cannot delete parent account with linked student records.'));
        }

        if ($user->user_type === 'student' && (
            \App\Models\StudentRecord::where('user_id', $user->id)->exists()
            || \App\Models\PaymentRecord::where('student_id', $user->id)->exists()
            || \App\Models\Mark::where('student_id', $user->id)->exists()
            || \App\Models\ExamRecord::where('student_id', $user->id)->exists()
            || \App\Models\StudentAttendance::where('user_id', $user->id)->exists()
        )) {
            return back()->with('pop_error', __('Cannot delete student user with existing academic, financial, or attendance records.'));
        }

        $path = Qs::getUploadPath($user->user_type).$user->code;
        Storage::exists($path) ? Storage::deleteDirectory($path) : true;
        $this->user->delete($user->id);

        app(\App\Services\AuditLogService::class)->log(
            'user.delete',
            'administration',
            "Deleted user account '{$deletedName}' ({$deletedRole}, ID: {$id})",
            null,
            ['user_id' => $id, 'name' => $deletedName, 'user_type' => $deletedRole],
            [],
            'success'
        );

        return back()->with('flash_success', __('msg.del_ok'));
    }

    protected function userTeachesSubject($user)
    {
        $subjects = $this->my_class->findSubjectByTeacher($user->id);
        return ($subjects->count() > 0) ? true : false;
    }

}
