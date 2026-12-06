<?php

namespace App\Http\Controllers\SupportTeam;

use App\Helpers\Qs;
use App\Helpers\Mk;
use App\Http\Requests\Student\StudentRecordCreate;
use App\Http\Requests\Student\StudentRecordUpdate;
use App\Repositories\LocationRepo;
use App\Repositories\MyClassRepo;
use App\Repositories\StudentRepo;
use App\Repositories\UserRepo;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Models\StudentRecord;
use App\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class StudentRecordController extends Controller
{
    protected $loc, $my_class, $user, $student;

   public function __construct(LocationRepo $loc, MyClassRepo $my_class, UserRepo $user, StudentRepo $student)
   {
       $this->middleware('teamSA', ['only' => ['edit','update', 'reset_pass', 'create', 'store', 'graduated', 'not_graduated'] ]);
       $this->middleware('super_admin', ['only' => ['destroy',] ]);

        $this->loc = $loc;
        $this->my_class = $my_class;
        $this->user = $user;
        $this->student = $student;
   }

    public function index()
    {
        $my_classes = $this->my_class->all();
        if ($my_classes->isNotEmpty()) {
            return redirect()->route('students.list', $my_classes->first()->id);
        }
        $d['my_classes'] = $my_classes;
        $d['my_class'] = null;
        $d['students'] = collect();
        $d['sections'] = collect();
        return view('pages.support_team.students.list', $d);
    }

    public function reset_pass(Request $request, $st_id)
    {
        if (!Qs::userIsTeamSA()) {
            abort(403, __('Unauthorized: You do not have permission to reset student passwords.'));
        }

        $st_id = Qs::decodeHash($st_id) ?: (is_numeric($st_id) ? (int)$st_id : null);
        if (!$st_id) {
            return $request->expectsJson()
                ? response()->json(['status' => 'error', 'message' => __('msg.rnf')], 404)
                : back()->with('flash_danger', __('msg.rnf'));
        }

        $targetUser = $this->user->find($st_id);
        if (!$targetUser) {
            return $request->expectsJson()
                ? response()->json(['status' => 'error', 'message' => __('msg.rnf')], 404)
                : back()->with('flash_danger', __('msg.rnf'));
        }

        if ($targetUser->user_type !== 'student') {
            abort(403, __('Only student accounts can be reset here.'));
        }

        $result = app(\App\Services\PasswordResetService::class)->resetToTemporaryPassword($targetUser, Auth::user());

        if ($request->expectsJson()) {
            return response()->json(['status' => 'success', 'data' => $result]);
        }

        return back()
            ->with('flash_success', $result['message'])
            ->with('password_reset_modal', $result);
    }

    public function create()
    {
        $data['my_classes'] = $this->my_class->all();
        $data['parents'] = $this->user->getUserByType('parent');
        $data['dorms'] = $this->student->getAllDorms();
        $data['states'] = $this->loc->getStates();
        $data['provinces'] = \App\Models\NepalProvince::where('is_active', true)->orderBy('id')->get();
        $data['nationals'] = $this->loc->getAllNationals();
        $data['blood_groups'] = \App\Models\BloodGroup::all();
        return view('pages.support_team.students.add', $data);
    }

    public function store(StudentRecordCreate $req)
    {
        $data = $req->only(Qs::getUserRecord());
        $sr = $req->only(Qs::getStudentData());

        if (!empty($data['lga_id']) && !\Illuminate\Support\Facades\DB::table('lgas')->where('id', $data['lga_id'])->exists()) {
            $data['lga_id'] = null;
        }
        if (!empty($data['state_id']) && !\Illuminate\Support\Facades\DB::table('states')->where('id', $data['state_id'])->exists()) {
            $data['state_id'] = null;
        }

        if ($req->section_id && $req->my_class_id) {
            $validSection = \App\Models\Section::where('id', $req->section_id)->where('my_class_id', $req->my_class_id)->exists();
            if (!$validSection) {
                return response()->json(['msg' => __('Selected section does not belong to the selected class.')], 422);
            }
        }

        $data['user_type'] = 'student';
        $data['name'] = ucwords($req->name);
        $data['email'] = !empty($data['email']) ? strtolower(trim((string) $data['email'])) : null;
        if (empty($data['bg_id'])) {
            $data['bg_id'] = null;
        }
        if (empty($sr['dorm_id'])) {
            $sr['dorm_id'] = null;
        }
        $data['code'] = strtoupper(Str::random(10));
        while (User::where('code', $data['code'])->exists()) {
            $data['code'] = strtoupper(Str::random(10));
        }
        $defaultStudentPassword = 'Student@12';
        $data['password'] = Hash::make($defaultStudentPassword);
        $data['photo'] = Qs::getDefaultUserImage();
        $adm_no = $req->filled('adm_no') ? strtoupper(trim((string) $req->adm_no)) : null;

        if ($adm_no) {
            $myClassType = $this->my_class->findTypeByClass($req->my_class_id);
            $ct = $myClassType ? $myClassType->code : '';
            $legacyCandidate = strtoupper(Qs::getAppCode() . '/' . $ct . '/' . $sr['year_admitted'] . '/' . $adm_no);
            if (
                User::where('username', $adm_no)->exists()
                || User::where('username', $legacyCandidate)->exists()
                || StudentRecord::where('adm_no', $adm_no)->exists()
                || StudentRecord::where('adm_no', $legacyCandidate)->exists()
            ) {
                return response()->json(['msg' => __('The specified admission number or generated student ID is already in use.')], 422);
            }
        }

        if ($req->hasFile('photo')) {
            try {
                $photo = $req->file('photo');
                $f = Qs::getFileMetaData($photo);
                $f['name'] = 'photo.' . $f['ext'];
                $f['path'] = $photo->storeAs(Qs::getUploadPath('student') . $data['code'], $f['name']);
                if ($f['path']) {
                    $data['photo'] = asset('storage/' . $f['path']);
                }
            } catch (\Throwable $e) {
                \Illuminate\Support\Facades\Log::warning('Student photo upload skipped due to storage error: ' . $e->getMessage());
            }
        }

        if(!empty($data['dob'])) {
            // If entered as BS date YYYY-MM-DD (year >= 2000), convert to AD date
            $dobBsConv = \App\Helpers\NepaliHelper::bsToAd($data['dob']);
            if($dobBsConv) {
                $data['dob'] = $dobBsConv;
            }
        }

        try {
        return DB::transaction(function () use ($data, $sr, $req, $adm_no, $defaultStudentPassword) {
            // 1. Resolve or automatically create Parent account
            $parentId = null;
            $parentAccountAction = 'none';
            $parentUser = null;
            $activationToken = null;
            $defaultParentPassword = 'Parent@12';

            // Priority A: Explicitly chosen existing parent from dropdown
            if (!empty($req->my_parent_id)) {
                $selectedParent = User::where('id', $req->my_parent_id)->where('user_type', 'parent')->first();
                if ($selectedParent) {
                    $parentId = $selectedParent->id;
                    $parentUser = $selectedParent;
                    $parentAccountAction = 'associated_existing';
                }
            }

            // Priority B: Parent information fields entered
            $normPhone = Qs::normalizePhone($req->parent_phone);
            $parentEmail = $req->filled('parent_email') ? strtolower(trim($req->parent_email)) : null;
            $parentName = $req->filled('parent_name') ? ucwords(trim($req->parent_name)) : null;

            if (!$parentId && ($normPhone || $parentEmail || $parentName)) {
                // Duplicate prevention: check if a verified parent account with matching phone or email already exists
                $matchedParent = null;
                if ($normPhone) {
                    $matchedParent = User::where('user_type', 'parent')
                        ->where(function ($q) use ($normPhone) {
                            $q->where('phone', $normPhone)
                              ->orWhere('phone2', $normPhone);
                        })->first();
                }

                if (!$matchedParent && $parentEmail) {
                    $matchedParent = User::where('user_type', 'parent')
                        ->where('email', $parentEmail)
                        ->first();
                }

                if ($matchedParent) {
                    // Reuse existing parent account - prevent duplicate parent identities
                    $parentId = $matchedParent->id;
                    $parentUser = $matchedParent;
                    $parentAccountAction = 'associated_existing';
                } elseif ($parentEmail && User::where('email', $parentEmail)->exists()) {
                    return response()->json([
                        'msg' => __('The parent email address is already registered to another non-parent account.')
                    ], 422);
                } elseif ($parentName) {
                    // Automatically create new Parent account with default credentials & auto-email if omitted
                    if (empty($parentEmail)) {
                        $parentEmail = $this->generateParentDefaultEmail($parentName);
                    }

                    $parentCode = strtoupper(Str::random(10));
                    while (User::where('code', $parentCode)->exists()) {
                        $parentCode = strtoupper(Str::random(10));
                    }
                    $activationToken = Str::random(64);
                    $activationTokenHash = hash('sha256', $activationToken);
                    $tokenExpiresAt = now()->addDays(7);

                    $slugParent = Str::slug($parentName, '_') ?: 'parent';
                    $baseUsername = Str::limit($normPhone ? 'p_' . $normPhone : 'p_' . $slugParent, 85, '');
                    $pUsername = $baseUsername;
                    $counter = 1;
                    while (User::where('username', $pUsername)->exists()) {
                        $pUsername = Str::limit($baseUsername, 80, '') . '_' . $counter++;
                    }

                    $newParent = User::create([
                        'name' => $parentName,
                        'email' => $parentEmail,
                        'phone' => $normPhone,
                        'phone2' => null,
                        'user_type' => 'parent',
                        'username' => $pUsername,
                        'password' => Hash::make($defaultParentPassword),
                        'code' => $parentCode,
                        'photo' => Qs::getDefaultUserImage(),
                        'address' => $req->parent_address ?: ($data['address'] ?? null),
                        'state_id' => $data['state_id'] ?? null,
                        'lga_id' => $data['lga_id'] ?? null,
                        'province_id' => $data['province_id'] ?? null,
                        'district_id' => $data['district_id'] ?? null,
                        'local_level_id' => $data['local_level_id'] ?? null,
                        'ward_no' => $data['ward_no'] ?? null,
                        'tole' => $data['tole'] ?? null,
                        'street' => $data['street'] ?? null,
                        'nal_id' => $data['nal_id'] ?? null,
                        'activation_token' => $activationTokenHash,
                        'activation_token_expires_at' => $tokenExpiresAt,
                        'is_active' => true,
                    ]);

                    $parentId = $newParent->id;
                    $parentUser = $newParent;
                    $parentAccountAction = 'created_new';

                    app(\App\Services\AuditLogService::class)->log(
                        'parent.auto_create',
                        'users',
                        "Automatically created parent account '{$newParent->name}' (Username: {$newParent->username}, Phone: {$newParent->phone})",
                        $newParent,
                        [],
                        ['parent_id' => $newParent->id, 'phone' => $newParent->phone, 'username' => $newParent->username],
                        'success'
                    );
                }
            }

            // 2. Generate progressive roll no & structured Student ID ({BatchYY}{ClassCode}{RollNo})
            $resolvedBatchYear = trim((string) ($sr['year_admitted'] ?: Qs::getCurrentSession() ?: '2083'));
            $generated = $this->generateNextRollAndStudentId(
                (int) $sr['my_class_id'],
                $resolvedBatchYear,
                $adm_no
            );
            $data['username'] = $generated['student_id'];

            // 3. Create student user
            $user = $this->user->create($data);

            // 4. Create student record
            $sr['adm_no'] = $data['username'];
            if (\Illuminate\Support\Facades\Schema::hasColumn('student_records', 'roll_no')) {
                $sr['roll_no'] = $generated['roll_no'];
            } else {
                unset($sr['roll_no']);
            }
            $sr['user_id'] = $user->id;
            $sr['session'] = trim((string) (Qs::getCurrentSession() ?: optional(\App\Models\AcademicYear::current())->name ?: $resolvedBatchYear));
            $sr['my_parent_id'] = $parentId;
            if ($req->filled('parent_relationship')) {
                $sr['parent_relationship'] = ucwords(strtolower(trim($req->parent_relationship)));
            }

            $this->student->createRecord($sr);

            app(\App\Services\AuditLogService::class)->log(
                'student.admit',
                'students',
                "Student admitted: '{$user->name}' (Adm No: {$sr['adm_no']})",
                $user,
                [],
                ['name' => $user->name, 'adm_no' => $sr['adm_no'], 'roll_no' => $generated['roll_no'], 'my_class_id' => $sr['my_class_id'], 'session' => $sr['session'], 'parent_id' => $parentId],
                'success'
            );

            // Flash generated student & parent credentials to session
            session()->flash('temp_password', $defaultStudentPassword);
            session()->flash('student_username', $sr['adm_no']);
            session()->flash('student_name', $user->name);
            session()->flash('student_roll_no', $generated['roll_no']);

            if ($parentAccountAction === 'created_new' && $parentUser) {
                $activationUrl = route('parent.activate', $activationToken);
                session()->flash('parent_created_msg', __('Parent account automatically created for :name.', ['name' => $parentUser->name]));
                session()->flash('parent_activation_url', $activationUrl);
                session()->flash('parent_username', $parentUser->username);
                session()->flash('parent_email', $parentUser->email);
                session()->flash('parent_password', $defaultParentPassword);
            } elseif ($parentAccountAction === 'associated_existing' && $parentUser) {
                session()->flash('parent_linked_msg', __('Student successfully linked to existing parent account (:name).', ['name' => $parentUser->name]));
            }

            return response()->json([
                'ok' => true,
                'msg' => __('msg.store_ok'),
                'student_id' => $sr['adm_no'],
                'roll_no' => $generated['roll_no'],
                'student_password' => $defaultStudentPassword,
                'parent_username' => ($parentAccountAction === 'created_new' && $parentUser) ? $parentUser->username : null,
                'parent_email' => ($parentAccountAction === 'created_new' && $parentUser) ? $parentUser->email : null,
                'parent_password' => ($parentAccountAction === 'created_new' && $parentUser) ? $defaultParentPassword : null,
            ]);
        });
        } catch (\Illuminate\Database\QueryException $e) {
            \Illuminate\Support\Facades\Log::error('Student admission DB error prevented 500: ' . $e->getMessage());
            $sqlState = (string) $e->getCode();
            if ($sqlState === '42S22') {
                return response()->json([
                    'ok' => false,
                    'msg' => __('Database schema is missing required columns. Please run database migrations on the server.')
                ], 422);
            }
            if ($sqlState === '23000' || str_contains($e->getMessage(), 'Duplicate entry')) {
                return response()->json([
                    'ok' => false,
                    'msg' => __('A duplicate Student ID, email, or invalid reference was encountered. Please verify inputs and try again.')
                ], 422);
            }
            throw $e;
        }
    }

    public function listByClass($class_id)
    {
        $data['my_class'] = $mc = $this->my_class->getMC(['id' => $class_id])->first();
        if (is_null($mc)) {
            return Qs::goWithDanger();
        }

        // Restrict teachers to classes/sections they teach
        if (Qs::userIsTeacher()) {
            $user = Auth::user();
            $teachesClass = \App\Models\Subject::where('my_class_id', $class_id)
                ->where('teacher_id', $user->id)
                ->exists()
                || \App\Models\Section::where('my_class_id', $class_id)
                ->where('teacher_id', $user->id)
                ->exists();

            if (!$teachesClass) {
                abort(403, __('msg.denied'));
            }
        }

        $data['students'] = $this->student->findStudentsByClass($class_id);
        $data['sections'] = $this->my_class->getClassSections($class_id);
        $data['my_classes'] = $this->my_class->all();

        return view('pages.support_team.students.list', $data);
    }

    public function graduated()
    {
        if (!Qs::userIsTeamSA()) {
            abort(403);
        }

        $data['my_classes'] = $this->my_class->all();
        $data['students'] = $this->student->allGradStudents();

        return view('pages.support_team.students.graduated', $data);
    }

    public function not_graduated($sr_id)
    {
        if (!Qs::userIsTeamSA()) {
            abort(403);
        }

        $decoded_id = Qs::decodeHash($sr_id) ?: (is_numeric($sr_id) ? (int)$sr_id : null);
        if (!$decoded_id) {
            return back()->with('flash_danger', __('msg.rnf'));
        }

        $sr = StudentRecord::find($decoded_id);
        if (!$sr) {
            return back()->with('flash_danger', __('msg.rnf'));
        }

        $d['grad'] = 0;
        $d['grad_date'] = NULL;
        $d['session'] = Qs::getSetting('current_session');
        $this->student->updateRecord($sr->id, $d);

        \Illuminate\Support\Facades\Log::info("Student record {$sr->id} marked as not graduated by user " . \Illuminate\Support\Facades\Auth::id());

        return back()->with('flash_success', __('msg.update_ok'));
    }

    public function show($sr_id)
    {
        $sr_id = Qs::decodeHash($sr_id);
        if(!$sr_id){return Qs::goWithDanger();}

        $data['sr'] = $this->student->getRecord(['id' => $sr_id])->first();
        if(!$data['sr']){return Qs::goWithDanger();}

        /* Authorization: Self, Linked Parent, TeamSA (admin/super_admin), or Authorized Teacher */
        $user = Auth::user();
        $isSelf = (int)$user->id === (int)$data['sr']->user_id;
        $isParentOfChild = Qs::userIsParent() && Qs::userIsMyChild($data['sr']->user_id, $user->id);
        $isTeamSA = Qs::userIsTeamSA();

        $isAuthorizedTeacher = false;
        if (Qs::userIsTeacher()) {
            $isAuthorizedTeacher = \App\Models\Subject::where('my_class_id', $data['sr']->my_class_id)
                ->where('teacher_id', $user->id)
                ->exists()
                || \App\Models\Section::where('id', $data['sr']->section_id)
                ->where('teacher_id', $user->id)
                ->exists();
        }

        if (!$isSelf && !$isParentOfChild && !$isTeamSA && !$isAuthorizedTeacher) {
            if (Qs::userIsParent() || Qs::userIsTeacher() || request()->expectsJson()) {
                abort(403, __('msg.denied'));
            }
            return redirect(route('dashboard'))->with('pop_error', __('msg.denied'));
        }

        return view('pages.support_team.students.show', $data);
    }

    public function edit($sr_id)
    {
        $sr_id = Qs::decodeHash($sr_id);
        if(!$sr_id){return Qs::goWithDanger();}

        $data['sr'] = $this->student->getRecord(['id' => $sr_id])->first();
        if(!$data['sr']){return Qs::goWithDanger();}
        $data['my_classes'] = $this->my_class->all();
        $data['sections'] = $this->my_class->getClassSections($data['sr']->my_class_id);
        $data['parents'] = $this->user->getUserByType('parent');
        $data['dorms'] = $this->student->getAllDorms();
        $data['states'] = $this->loc->getStates();
        $data['provinces'] = \App\Models\NepalProvince::where('is_active', true)->orderBy('id')->get();
        $data['nationals'] = $this->loc->getAllNationals();
        return view('pages.support_team.students.edit', $data);
    }

    public function update(StudentRecordUpdate $req, $sr_id)
    {
        $sr_id = Qs::decodeHash($sr_id);
        if(!$sr_id){return Qs::goWithDanger();}

        $sr = $this->student->getRecord(['id' => $sr_id])->first();
        $d =  $req->only(Qs::getUserRecord());
        $d['name'] = ucwords($req->name);

        if($req->hasFile('photo')) {
            $photo = $req->file('photo');
            $f = Qs::getFileMetaData($photo);
            $f['name'] = 'photo.' . $f['ext'];
            $f['path'] = $photo->storeAs(Qs::getUploadPath('student').$sr->user->code, $f['name']);
            $d['photo'] = asset('storage/' . $f['path']);
        }

        if(!empty($d['dob'])) {
            $dobBsConv = \App\Helpers\NepaliHelper::bsToAd($d['dob']);
            if($dobBsConv) {
                $d['dob'] = $dobBsConv;
            }
        }

        $srec = $req->only(Qs::getStudentData());

        if (!empty($srec['section_id']) && !empty($srec['my_class_id'])) {
            $validSection = \App\Models\Section::where('id', $srec['section_id'])->where('my_class_id', $srec['my_class_id'])->exists();
            if (!$validSection) {
                return response()->json(['msg' => __('Selected section does not belong to the selected class.')], 422);
            }
        }

        DB::transaction(function () use ($sr, $sr_id, $d, $srec) {
            $this->user->update($sr->user->id, $d); // Update User Details
            $this->student->updateRecord($sr_id, $srec); // Update St Rec

            app(\App\Services\AuditLogService::class)->log(
                'student.update',
                'students',
                "Updated student profile and record for '{$sr->user->name}' (ID: {$sr->user->id})",
                $sr->user,
                [],
                array_merge($d, $srec),
                'success'
            );
        });

        return Qs::jsonUpdateOk();
    }

    public function destroy($st_id)
    {
        $st_id = Qs::decodeHash($st_id) ?: (is_numeric($st_id) ? (int)$st_id : null);
        if (!$st_id) {
            return back()->with('flash_danger', __('msg.rnf'));
        }

        $sr = $this->student->getRecord(['user_id' => $st_id])->first();
        $studentUser = $this->user->find($st_id);

        if (!$sr && !$studentUser) {
            return back()->with('flash_danger', __('msg.rnf'));
        }

        // Data Retention Policy: Prevent deletion if student has financial, academic, or attendance records
        if (\App\Models\PaymentRecord::where('student_id', $st_id)->exists()) {
            return back()->with('flash_danger', __('Cannot delete student with existing payment or financial records. Please graduate or archive the record.'));
        }

        if (\App\Models\Mark::where('student_id', $st_id)->exists() || \App\Models\ExamRecord::where('student_id', $st_id)->exists()) {
            return back()->with('flash_danger', __('Cannot delete student with existing examination marks or academic history. Please graduate or archive the record.'));
        }

        if (class_exists(\App\Models\StudentAttendance::class) && \App\Models\StudentAttendance::where('user_id', $st_id)->exists()) {
            return back()->with('flash_danger', __('Cannot delete student with existing attendance history. Please graduate or archive the record.'));
        }

        if ($sr && (
            \App\Models\Promotion::where('student_id', $st_id)->exists()
            || \App\Models\BookRequest::where('user_id', $st_id)->exists()
            || \App\Models\StudentCertificate::where('student_record_id', $sr->id)->exists()
            || \App\Models\StudentDocument::where('student_record_id', $sr->id)->exists()
            || \App\Models\HomeworkSubmission::where('student_record_id', $sr->id)->exists()
            || \App\Models\QuizAttempt::where('student_record_id', $sr->id)->exists()
            || \App\Models\FeeConcession::where('student_record_id', $sr->id)->exists()
            || \App\Models\LeaveRequest::where('student_record_id', $sr->id)->exists()
            || \App\Models\StudentWellnessLog::where('student_record_id', $sr->id)->exists()
            || \App\Models\StudentTransport::where('student_record_id', $sr->id)->exists()
            || \App\Models\HostelAllocation::where('student_record_id', $sr->id)->exists()
            || \App\Models\SeeCandidate::where('student_record_id', $sr->id)->exists()
        )) {
            return back()->with('flash_danger', __('Cannot delete student with existing institutional, library, LMS, or wellness records. Please graduate or archive the record.'));
        }

        $studentName = $studentUser ? $studentUser->name : ($sr && $sr->user ? $sr->user->name : "Student #{$st_id}");
        $studentCode = $studentUser ? $studentUser->code : ($sr && $sr->user ? $sr->user->code : null);
        $parentId = $sr ? $sr->my_parent_id : null;

        // Transactional Database Mutation
        DB::transaction(function () use ($sr, $studentUser, $st_id, $studentName, $studentCode, $parentId) {
            if ($sr) {
                $sr->delete();
            }

            if ($studentUser) {
                $this->user->delete($studentUser->id);
            }

            $deletedOrphanParent = null;
            if ($parentId) {
                $hasRemainingLinkedStudent = StudentRecord::where('my_parent_id', $parentId)->exists();
                if (!$hasRemainingLinkedStudent) {
                    $orphanParent = User::where('id', $parentId)->where('user_type', 'parent')->first();
                    if ($orphanParent) {
                        $deletedOrphanParent = [
                            'parent_id' => $orphanParent->id,
                            'parent_name' => $orphanParent->name,
                            'parent_email' => $orphanParent->email,
                        ];
                        if (class_exists(\App\Models\PushSubscription::class)) {
                            \App\Models\PushSubscription::where('user_id', $orphanParent->id)->delete();
                        }
                        $this->user->delete($orphanParent->id);
                    }
                }
            }

            app(\App\Services\AuditLogService::class)->log(
                'student.delete',
                'students',
                "Deleted student '{$studentName}' (User ID: {$st_id})" . ($deletedOrphanParent ? " and orphan parent '{$deletedOrphanParent['parent_name']}' (ID: {$deletedOrphanParent['parent_id']})" : ''),
                null,
                array_merge(['user_id' => $st_id, 'name' => $studentName, 'code' => $studentCode], $deletedOrphanParent ?? []),
                [],
                'success'
            );
        });

        // Safe Post-Commit File Cleanup: only performed after database changes are safely committed
        if ($studentCode) {
            try {
                $path = Qs::getUploadPath('student') . $studentCode;
                if (Storage::exists($path)) {
                    Storage::deleteDirectory($path);
                }
            } catch (\Throwable $e) {
                \Illuminate\Support\Facades\Log::warning("Post-commit file cleanup warning for student {$st_id}: " . $e->getMessage());
            }
        }

        return back()->with('flash_success', __('msg.del_ok'));
    }

    /**
     * Compute the next progressive roll number per class & batch and build {BatchYY}{ClassCode}{RollNo}.
     *
     * @return array{roll_no: int, student_id: string}
     */
    protected function generateNextRollAndStudentId(int $classId, string $yearAdmitted, ?string $customAdmNo = null): array
    {
        $hasRollColumn = \Illuminate\Support\Facades\Schema::hasColumn('student_records', 'roll_no');
        $maxRoll = $hasRollColumn
            ? (int) StudentRecord::where('my_class_id', $classId)
                ->where('year_admitted', $yearAdmitted)
                ->lockForUpdate()
                ->max('roll_no')
            : 0;

        $existingCount = (int) StudentRecord::where('my_class_id', $classId)
            ->where('year_admitted', $yearAdmitted)
            ->count();

        $rollNo = max($maxRoll, $existingCount) + 1;

        if ($customAdmNo) {
            return [
                'roll_no' => $rollNo,
                'student_id' => $customAdmNo,
            ];
        }

        $batchDigits = preg_replace('/\D/', '', $yearAdmitted);
        $batchYy = strlen($batchDigits) >= 4
            ? substr($batchDigits, 2, 2)
            : str_pad(substr($batchDigits ?: date('y'), -2), 2, '0', STR_PAD_LEFT);

        $myClass = \App\Models\MyClass::find($classId);
        $hasClassCodeColumn = \Illuminate\Support\Facades\Schema::hasColumn('my_classes', 'code');
        $rawClassCode = $myClass && $hasClassCodeColumn && !blank($myClass->code)
            ? trim((string) $myClass->code)
            : (string) $classId;
        $classCode = ctype_digit($rawClassCode) && strlen($rawClassCode) < 3
            ? str_pad($rawClassCode, 3, '0', STR_PAD_LEFT)
            : $rawClassCode;

        do {
            $rollPadded = str_pad((string) $rollNo, 2, '0', STR_PAD_LEFT);
            $candidateId = $batchYy . $classCode . $rollPadded;
            $exists = User::where('username', $candidateId)->exists()
                || StudentRecord::where('adm_no', $candidateId)->exists();
            if ($exists) {
                $rollNo++;
            }
        } while ($exists);

        return [
            'roll_no' => $rollNo,
            'student_id' => $candidateId,
        ];
    }

    /**
     * Generate a unique default parent email from their first name + 2 random digits.
     */
    protected function generateParentDefaultEmail(string $parentName): string
    {
        $firstWord = strtolower((string) Str::before(trim($parentName), ' '));
        $firstNameClean = preg_replace('/[^a-z0-9]/', '', $firstWord) ?: 'parent';

        $domain = 'smsacademy.edu';
        $systemEmail = (string) Qs::getSetting('system_email');
        if (str_contains($systemEmail, '@')) {
            $parsedDomain = strtolower(trim((string) Str::after($systemEmail, '@')));
            if ($parsedDomain !== '' && filter_var('test@' . $parsedDomain, FILTER_VALIDATE_EMAIL)) {
                $domain = $parsedDomain;
            }
        }

        for ($attempt = 0; $attempt < 150; $attempt++) {
            $randomTwoDigits = str_pad((string) random_int(0, 99), 2, '0', STR_PAD_LEFT);
            $candidate = $firstNameClean . $randomTwoDigits . '@' . $domain;
            if (!User::where('email', $candidate)->exists()) {
                return $candidate;
            }
        }

        for ($i = 0; $i < 100; $i++) {
            $candidate = $firstNameClean . str_pad((string) $i, 2, '0', STR_PAD_LEFT) . '@' . $domain;
            if (!User::where('email', $candidate)->exists()) {
                return $candidate;
            }
        }

        do {
            $candidate = $firstNameClean . random_int(100, 999) . '@' . $domain;
        } while (User::where('email', $candidate)->exists());

        return $candidate;
    }

}
