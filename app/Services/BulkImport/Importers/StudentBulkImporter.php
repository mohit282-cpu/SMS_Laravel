<?php

namespace App\Services\BulkImport\Importers;

use App\Helpers\NepaliHelper;
use App\Helpers\Qs;
use App\Models\BloodGroup;
use App\Models\Dorm;
use App\Models\MyClass;
use App\Models\Nationality;
use App\Models\NepalDistrict;
use App\Models\NepalLocalLevel;
use App\Models\NepalProvince;
use App\Models\Section;
use App\Models\StudentRecord;
use App\Services\BulkImport\BulkImporterInterface;
use App\Services\BulkImport\ImportRowResult;
use App\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class StudentBulkImporter implements BulkImporterInterface
{
    public function key(): string
    {
        return 'students';
    }

    public function label(): string
    {
        return __('Students');
    }

    public function description(): string
    {
        return __('Import existing or newly admitted student records, class/section placements, and guardian links from an Excel (.xlsx) or CSV spreadsheet.');
    }

    public function duplicateStrategies(): array
    {
        return [
            'skip' => __('Skip existing students (keep current record untouched)'),
            'update' => __('Update existing students (overwrite matched fields)'),
            'error' => __('Flag existing students as errors (strict no-duplicate mode)'),
        ];
    }

    public function columns(): array
    {
        return [
            [
                'key' => 'adm_no',
                'label' => 'Admission No',
                'required' => false,
                'aliases' => ['adm_no', 'admission_no', 'admission_number', 'student_id', 'reg_no'],
                'example' => '2083-G1-001',
                'notes' => 'Unique student ID / admission number. Leave blank to auto-generate. Used to detect existing records.',
            ],
            [
                'key' => 'name',
                'label' => 'Student Name',
                'required' => true,
                'aliases' => ['name', 'student_name', 'full_name'],
                'example' => 'Aarav Sharma',
                'notes' => 'Required. Full name of the student (min 3 characters).',
            ],
            [
                'key' => 'class',
                'label' => 'Class',
                'required' => true,
                'aliases' => ['class', 'class_name', 'my_class', 'grade'],
                'example' => 'Grade 1',
                'notes' => 'Required. Exact class name (e.g. Grade 1) or class ID.',
            ],
            [
                'key' => 'section',
                'label' => 'Section',
                'required' => true,
                'aliases' => ['section', 'section_name'],
                'example' => 'A',
                'notes' => 'Required. Section name (e.g. A) or ID belonging to the specified Class.',
            ],
            [
                'key' => 'gender',
                'label' => 'Gender',
                'required' => true,
                'aliases' => ['gender', 'sex'],
                'example' => 'Male',
                'notes' => 'Required. Male, Female, or Other (M/F also accepted).',
            ],
            [
                'key' => 'dob',
                'label' => 'Date of Birth',
                'required' => false,
                'aliases' => ['dob', 'date_of_birth', 'birth_date'],
                'example' => '2072-05-14',
                'notes' => 'Optional. YYYY-MM-DD (BS >= 2000 auto-converts to AD, or standard AD/Excel date).',
            ],
            [
                'key' => 'year_admitted',
                'label' => 'Year Admitted',
                'required' => false,
                'aliases' => ['year_admitted', 'admission_year', 'batch', 'session'],
                'example' => '2083',
                'notes' => 'Optional. Defaults to current active academic session.',
            ],
            [
                'key' => 'address',
                'label' => 'Address',
                'required' => true,
                'aliases' => ['address', 'home_address', 'permanent_address'],
                'example' => 'Biratnagar-4, Morang',
                'notes' => 'Required. Residential address (min 3 characters).',
            ],
            [
                'key' => 'phone',
                'label' => 'Student Phone',
                'required' => false,
                'aliases' => ['phone', 'student_phone', 'mobile'],
                'example' => '9841000001',
                'notes' => 'Optional.',
            ],
            [
                'key' => 'email',
                'label' => 'Student Email',
                'required' => false,
                'aliases' => ['email', 'student_email'],
                'example' => 'aarav.sharma@example.com',
                'notes' => 'Optional. Must be a valid unique email if provided.',
            ],
            [
                'key' => 'nationality',
                'label' => 'Nationality',
                'required' => false,
                'aliases' => ['nationality', 'country'],
                'example' => 'Nepalese',
                'notes' => 'Optional. Nationality name or ID (defaults to Nepalese / first available).',
            ],
            [
                'key' => 'province',
                'label' => 'Province',
                'required' => false,
                'aliases' => ['province', 'province_name'],
                'example' => 'Koshi Province',
                'notes' => 'Optional. Nepal Province name or ID.',
            ],
            [
                'key' => 'district',
                'label' => 'District',
                'required' => false,
                'aliases' => ['district', 'district_name'],
                'example' => 'Morang',
                'notes' => 'Optional. Nepal District name or ID.',
            ],
            [
                'key' => 'local_level',
                'label' => 'Local Level',
                'required' => false,
                'aliases' => ['local_level', 'municipality', 'palika'],
                'example' => 'Biratnagar Metropolitan City',
                'notes' => 'Optional. Local government / Palika name or ID.',
            ],
            [
                'key' => 'ward_no',
                'label' => 'Ward No',
                'required' => false,
                'aliases' => ['ward_no', 'ward'],
                'example' => '4',
                'notes' => 'Optional. Integer 1–35.',
            ],
            [
                'key' => 'parent_name',
                'label' => 'Parent / Guardian Name',
                'required' => false,
                'aliases' => ['parent_name', 'guardian_name', 'father_name'],
                'example' => 'Ramesh Sharma',
                'notes' => 'Optional. Links existing parent by phone/email or auto-creates a parent account.',
            ],
            [
                'key' => 'parent_phone',
                'label' => 'Parent Phone',
                'required' => false,
                'aliases' => ['parent_phone', 'guardian_phone'],
                'example' => '9852000001',
                'notes' => 'Optional. Used to match existing parent or create new parent username.',
            ],
            [
                'key' => 'parent_email',
                'label' => 'Parent Email',
                'required' => false,
                'aliases' => ['parent_email', 'guardian_email'],
                'example' => 'ramesh.sharma@example.com',
                'notes' => 'Optional.',
            ],
            [
                'key' => 'parent_relationship',
                'label' => 'Parent Relationship',
                'required' => false,
                'aliases' => ['parent_relationship', 'relationship'],
                'example' => 'Father',
                'notes' => 'Optional. Father, Mother, Guardian, or Other.',
            ],
            [
                'key' => 'blood_group',
                'label' => 'Blood Group',
                'required' => false,
                'aliases' => ['blood_group', 'bg'],
                'example' => 'O+',
                'notes' => 'Optional. e.g. A+, B+, O+, AB+.',
            ],
            [
                'key' => 'dorm',
                'label' => 'Dormitory',
                'required' => false,
                'aliases' => ['dorm', 'dormitory', 'hostel'],
                'example' => '',
                'notes' => 'Optional. Dormitory name or ID.',
            ],
        ];
    }

    public function importRow(
        array $row,
        int $rowNumber,
        string $duplicateStrategy,
        bool $dryRun = false,
        array &$context = []
    ): ImportRowResult {
        $errors = [];

        $name = trim((string) ($row['name'] ?? ''));
        $admNo = !empty($row['adm_no']) ? strtoupper(trim((string) $row['adm_no'])) : null;
        $identifier = $admNo ?: ($name !== '' ? $name : "Row {$rowNumber}");

        // 1. Basic required field validation
        if (mb_strlen($name) < 3) {
            $errors[] = 'Student Name is required and must be at least 3 characters.';
        }

        $gender = $this->normalizeGender($row['gender'] ?? '');
        if ($gender === null) {
            $errors[] = 'Gender is required (Male, Female, or Other).';
        }

        $address = trim((string) ($row['address'] ?? ''));
        if (mb_strlen($address) < 3) {
            $errors[] = 'Address is required and must be at least 3 characters.';
        }

        // 2. Class & Section resolution
        $classVal = trim((string) ($row['class'] ?? ''));
        $sectionVal = trim((string) ($row['section'] ?? ''));
        $myClass = $this->resolveClass($classVal);
        if (!$myClass) {
            $errors[] = $classVal === ''
                ? 'Class is required.'
                : "Class '{$classVal}' was not found.";
        }

        $section = null;
        if ($myClass) {
            $section = $this->resolveSection($sectionVal, (int) $myClass->id);
            if (!$section) {
                $errors[] = $sectionVal === ''
                    ? 'Section is required.'
                    : "Section '{$sectionVal}' was not found in class '{$myClass->name}'.";
            }
        } elseif ($sectionVal === '') {
            $errors[] = 'Section is required.';
        }

        // 3. Optional fields validation
        if ($admNo !== null && !preg_match('/^[A-Za-z0-9\-\/]+$/', $admNo)) {
            $errors[] = "Admission No '{$admNo}' may only contain letters, numbers, hyphens, and slashes.";
        }

        $email = !empty($row['email']) ? strtolower(trim((string) $row['email'])) : null;
        if ($email !== null && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = "Student Email '{$email}' is not a valid email address.";
        }

        $parentEmail = !empty($row['parent_email']) ? strtolower(trim((string) $row['parent_email'])) : null;
        if ($parentEmail !== null && !filter_var($parentEmail, FILTER_VALIDATE_EMAIL)) {
            $errors[] = "Parent Email '{$parentEmail}' is not a valid email address.";
        }

        $dob = $this->resolveDob($row['dob'] ?? '', $errors);
        $wardNo = null;
        if (!empty($row['ward_no'])) {
            if (!ctype_digit((string) $row['ward_no']) || (int) $row['ward_no'] < 1 || (int) $row['ward_no'] > 35) {
                $errors[] = "Ward No '{$row['ward_no']}' must be a number between 1 and 35.";
            } else {
                $wardNo = (int) $row['ward_no'];
            }
        }

        // 4. In-file duplicate check
        if ($admNo !== null) {
            if (isset($context['seen_keys']['adm_no'][$admNo])) {
                $errors[] = "Duplicate Admission No '{$admNo}' within this spreadsheet (already seen at row {$context['seen_keys']['adm_no'][$admNo]}).";
            } else {
                $context['seen_keys']['adm_no'][$admNo] = $rowNumber;
            }
        }
        if ($email !== null) {
            if (isset($context['seen_keys']['email'][$email])) {
                $errors[] = "Duplicate Student Email '{$email}' within this spreadsheet (already seen at row {$context['seen_keys']['email'][$email]}).";
            } else {
                $context['seen_keys']['email'][$email] = $rowNumber;
            }
        }

        // 5. Optional lookup resolutions
        $nalId = $this->resolveNationality($row['nationality'] ?? '');
        if (!$nalId) {
            $errors[] = 'No matching Nationality found in system.';
        }

        $provinceId = $this->resolveProvince($row['province'] ?? '');
        $districtId = $this->resolveDistrict($row['district'] ?? '', $provinceId);
        $localLevelId = $this->resolveLocalLevel($row['local_level'] ?? '', $districtId);
        $bgId = $this->resolveBloodGroup($row['blood_group'] ?? '');
        $dormId = $this->resolveDorm($row['dorm'] ?? '');

        $parentRel = null;
        if (!empty($row['parent_relationship'])) {
            $relNorm = ucwords(strtolower(trim((string) $row['parent_relationship'])));
            if (!in_array($relNorm, ['Father', 'Mother', 'Guardian', 'Other'], true)) {
                $errors[] = "Parent Relationship '{$row['parent_relationship']}' must be Father, Mother, Guardian, or Other.";
            } else {
                $parentRel = $relNorm;
            }
        }

        if (!empty($errors)) {
            return new ImportRowResult(
                $rowNumber,
                ImportRowResult::STATUS_FAILED,
                $identifier,
                $name ?: $identifier,
                implode(' ', $errors),
                $errors,
                $row
            );
        }

        // 6. Existing record / duplicate check in database
        $existingStudent = $this->findExistingStudent($admNo, $email);
        if ($existingStudent) {
            if ($duplicateStrategy === 'error') {
                $msg = "Duplicate student record found (Adm No: {$existingStudent->adm_no}).";
                return new ImportRowResult(
                    $rowNumber,
                    ImportRowResult::STATUS_FAILED,
                    $existingStudent->adm_no,
                    $name,
                    $msg,
                    [$msg],
                    $row
                );
            }

            if ($duplicateStrategy === 'skip') {
                return new ImportRowResult(
                    $rowNumber,
                    ImportRowResult::STATUS_SKIPPED,
                    $existingStudent->adm_no,
                    $name,
                    "Skipped: student '{$existingStudent->adm_no}' already exists.",
                    [],
                    $row
                );
            }

            // Strategy = 'update'
            if ($dryRun) {
                return new ImportRowResult(
                    $rowNumber,
                    ImportRowResult::STATUS_UPDATED,
                    $existingStudent->adm_no,
                    $name,
                    "Validated (Dry Run): would update existing student '{$existingStudent->adm_no}'.",
                    [],
                    $row
                );
            }

            return $this->updateExistingStudent(
                $existingStudent,
                $row,
                $rowNumber,
                $name,
                $gender,
                $address,
                $dob,
                $email,
                $myClass,
                $section,
                $nalId,
                $provinceId,
                $districtId,
                $localLevelId,
                $wardNo,
                $bgId,
                $dormId,
                $parentEmail,
                $parentRel
            );
        }

        // Ensure email isn't used by a non-student user
        if ($email !== null && User::where('email', $email)->exists()) {
            $msg = "Email '{$email}' is already registered to another user.";
            return new ImportRowResult(
                $rowNumber,
                ImportRowResult::STATUS_FAILED,
                $identifier,
                $name,
                $msg,
                [$msg],
                $row
            );
        }

        if ($dryRun) {
            return new ImportRowResult(
                $rowNumber,
                ImportRowResult::STATUS_CREATED,
                $admNo ?: '(auto-generated)',
                $name,
                'Validated (Dry Run): ready to import.',
                [],
                $row
            );
        }

        // 7. Create new student + optional parent inside DB transaction
        return $this->createNewStudent(
            $row,
            $rowNumber,
            $name,
            $admNo,
            $gender,
            $address,
            $dob,
            $email,
            $myClass,
            $section,
            $nalId,
            $provinceId,
            $districtId,
            $localLevelId,
            $wardNo,
            $bgId,
            $dormId,
            $parentEmail,
            $parentRel
        );
    }

    protected function createNewStudent(
        array $row,
        int $rowNumber,
        string $name,
        ?string $admNo,
        string $gender,
        string $address,
        ?string $dob,
        ?string $email,
        MyClass $myClass,
        Section $section,
        int $nalId,
        ?int $provinceId,
        ?int $districtId,
        ?int $localLevelId,
        ?int $wardNo,
        ?int $bgId,
        ?int $dormId,
        ?string $parentEmail,
        ?string $parentRel
    ): ImportRowResult {
        try {
            return DB::transaction(function () use (
                $row, $rowNumber, $name, $admNo, $gender, $address, $dob, $email,
                $myClass, $section, $nalId, $provinceId, $districtId, $localLevelId,
                $wardNo, $bgId, $dormId, $parentEmail, $parentRel
            ) {
                $yearAdmitted = trim((string) ($row['year_admitted'] ?? '')) ?: (Qs::getCurrentSession() ?: date('Y'));
                $parentId = $this->resolveOrCreateParent($row, $address, $nalId, $provinceId, $districtId, $localLevelId, $wardNo, $parentEmail);

                $generated = $this->generateNextRollAndStudentId((int) $myClass->id, $yearAdmitted, $admNo);
                $studentUsername = $generated['student_id'];

                $code = strtoupper(Str::random(10));
                while (User::where('code', $code)->exists()) {
                    $code = strtoupper(Str::random(10));
                }

                $user = User::create([
                    'name' => ucwords($name),
                    'email' => $email,
                    'phone' => !empty($row['phone']) ? trim((string) $row['phone']) : null,
                    'gender' => $gender,
                    'dob' => $dob,
                    'address' => $address,
                    'nal_id' => $nalId,
                    'bg_id' => $bgId,
                    'province_id' => $provinceId,
                    'district_id' => $districtId,
                    'local_level_id' => $localLevelId,
                    'ward_no' => $wardNo,
                    'user_type' => 'student',
                    'username' => $studentUsername,
                    'password' => Hash::make('Student@12'),
                    'code' => $code,
                    'photo' => Qs::getDefaultUserImage(),
                ]);

                $srData = [
                    'user_id' => $user->id,
                    'my_class_id' => $myClass->id,
                    'section_id' => $section->id,
                    'my_parent_id' => $parentId,
                    'parent_relationship' => $parentRel,
                    'dorm_id' => $dormId,
                    'adm_no' => $studentUsername,
                    'year_admitted' => $yearAdmitted,
                    'session' => trim((string) (Qs::getCurrentSession() ?: $yearAdmitted)),
                    'province_id' => $provinceId,
                    'district_id' => $districtId,
                    'local_level_id' => $localLevelId,
                    'ward_no' => $wardNo,
                ];

                if (Schema::hasColumn('student_records', 'roll_no')) {
                    $srData['roll_no'] = $generated['roll_no'];
                }

                StudentRecord::create($srData);

                return new ImportRowResult(
                    $rowNumber,
                    ImportRowResult::STATUS_CREATED,
                    $studentUsername,
                    $user->name,
                    "Imported into {$myClass->name} ({$section->name}).",
                    [],
                    $row
                );
            });
        } catch (\Throwable $e) {
            return new ImportRowResult(
                $rowNumber,
                ImportRowResult::STATUS_FAILED,
                $admNo ?: $name,
                $name,
                'Database error: ' . $e->getMessage(),
                [$e->getMessage()],
                $row
            );
        }
    }

    protected function updateExistingStudent(
        StudentRecord $sr,
        array $row,
        int $rowNumber,
        string $name,
        string $gender,
        string $address,
        ?string $dob,
        ?string $email,
        MyClass $myClass,
        Section $section,
        int $nalId,
        ?int $provinceId,
        ?int $districtId,
        ?int $localLevelId,
        ?int $wardNo,
        ?int $bgId,
        ?int $dormId,
        ?string $parentEmail,
        ?string $parentRel
    ): ImportRowResult {
        try {
            return DB::transaction(function () use (
                $sr, $row, $rowNumber, $name, $gender, $address, $dob, $email,
                $myClass, $section, $nalId, $provinceId, $districtId, $localLevelId,
                $wardNo, $bgId, $dormId, $parentEmail, $parentRel
            ) {
                $user = $sr->user;
                if ($user) {
                    $userUpdates = [
                        'name' => ucwords($name),
                        'gender' => $gender,
                        'address' => $address,
                        'nal_id' => $nalId,
                    ];
                    if ($email !== null && !User::where('email', $email)->where('id', '!=', $user->id)->exists()) {
                        $userUpdates['email'] = $email;
                    }
                    if (!empty($row['phone'])) {
                        $userUpdates['phone'] = trim((string) $row['phone']);
                    }
                    if ($dob !== null) {
                        $userUpdates['dob'] = $dob;
                    }
                    if ($bgId !== null) {
                        $userUpdates['bg_id'] = $bgId;
                    }
                    if ($provinceId !== null) {
                        $userUpdates['province_id'] = $provinceId;
                    }
                    if ($districtId !== null) {
                        $userUpdates['district_id'] = $districtId;
                    }
                    if ($localLevelId !== null) {
                        $userUpdates['local_level_id'] = $localLevelId;
                    }
                    if ($wardNo !== null) {
                        $userUpdates['ward_no'] = $wardNo;
                    }
                    $user->update($userUpdates);
                }

                $srUpdates = [
                    'my_class_id' => $myClass->id,
                    'section_id' => $section->id,
                ];
                if ($dormId !== null) {
                    $srUpdates['dorm_id'] = $dormId;
                }
                if ($parentRel !== null) {
                    $srUpdates['parent_relationship'] = $parentRel;
                }
                $parentId = $this->resolveOrCreateParent($row, $address, $nalId, $provinceId, $districtId, $localLevelId, $wardNo, $parentEmail);
                if ($parentId !== null) {
                    $srUpdates['my_parent_id'] = $parentId;
                }
                $sr->update($srUpdates);

                return new ImportRowResult(
                    $rowNumber,
                    ImportRowResult::STATUS_UPDATED,
                    $sr->adm_no,
                    ucwords($name),
                    "Updated existing student '{$sr->adm_no}' in {$myClass->name} ({$section->name}).",
                    [],
                    $row
                );
            });
        } catch (\Throwable $e) {
            return new ImportRowResult(
                $rowNumber,
                ImportRowResult::STATUS_FAILED,
                $sr->adm_no,
                $name,
                'Update failed: ' . $e->getMessage(),
                [$e->getMessage()],
                $row
            );
        }
    }

    protected function resolveOrCreateParent(
        array $row,
        string $address,
        int $nalId,
        ?int $provinceId,
        ?int $districtId,
        ?int $localLevelId,
        ?int $wardNo,
        ?string $parentEmail
    ): ?int {
        $normPhone = Qs::normalizePhone($row['parent_phone'] ?? null);
        $parentName = !empty($row['parent_name']) ? ucwords(trim((string) $row['parent_name'])) : null;

        if (!$normPhone && !$parentEmail && !$parentName) {
            return null;
        }

        $matched = null;
        if ($normPhone) {
            $matched = User::where('user_type', 'parent')
                ->where(function ($q) use ($normPhone) {
                    $q->where('phone', $normPhone)->orWhere('phone2', $normPhone);
                })->first();
        }
        if (!$matched && $parentEmail) {
            $matched = User::where('user_type', 'parent')->where('email', $parentEmail)->first();
        }
        if ($matched) {
            return (int) $matched->id;
        }

        if (!$parentName) {
            return null;
        }

        if ($parentEmail && User::where('email', $parentEmail)->exists()) {
            return null;
        }

        if (empty($parentEmail)) {
            $firstWord = strtolower((string) Str::before($parentName, ' '));
            $clean = preg_replace('/[^a-z0-9]/', '', $firstWord) ?: 'parent';
            do {
                $candidate = $clean . random_int(10, 99) . '@parent.local';
            } while (User::where('email', $candidate)->exists());
            $parentEmail = $candidate;
        }

        $code = strtoupper(Str::random(10));
        while (User::where('code', $code)->exists()) {
            $code = strtoupper(Str::random(10));
        }

        $slugParent = Str::slug($parentName, '_') ?: 'parent';
        $baseUsername = Str::limit($normPhone ? 'p_' . $normPhone : 'p_' . $slugParent, 85, '');
        $username = $baseUsername;
        $counter = 1;
        while (User::where('username', $username)->exists()) {
            $username = Str::limit($baseUsername, 80, '') . '_' . $counter++;
        }

        $parent = User::create([
            'name' => $parentName,
            'email' => $parentEmail,
            'phone' => $normPhone,
            'user_type' => 'parent',
            'username' => $username,
            'password' => Hash::make('Parent@12'),
            'code' => $code,
            'photo' => Qs::getDefaultUserImage(),
            'address' => $address,
            'nal_id' => $nalId,
            'province_id' => $provinceId,
            'district_id' => $districtId,
            'local_level_id' => $localLevelId,
            'ward_no' => $wardNo,
            'is_active' => true,
        ]);

        return (int) $parent->id;
    }

    protected function findExistingStudent(?string $admNo, ?string $email): ?StudentRecord
    {
        if ($admNo !== null) {
            $byAdm = StudentRecord::where('adm_no', $admNo)->first();
            if ($byAdm) {
                return $byAdm;
            }
            $userByUsername = User::where('username', $admNo)->where('user_type', 'student')->first();
            if ($userByUsername) {
                return StudentRecord::where('user_id', $userByUsername->id)->first();
            }
        }

        if ($email !== null) {
            $userByEmail = User::where('email', $email)->where('user_type', 'student')->first();
            if ($userByEmail) {
                return StudentRecord::where('user_id', $userByEmail->id)->first();
            }
        }

        return null;
    }

    protected function generateNextRollAndStudentId(int $classId, string $yearAdmitted, ?string $customAdmNo = null): array
    {
        $hasRollColumn = Schema::hasColumn('student_records', 'roll_no');
        $maxRoll = $hasRollColumn
            ? (int) StudentRecord::where('my_class_id', $classId)->where('year_admitted', $yearAdmitted)->max('roll_no')
            : 0;
        $existingCount = (int) StudentRecord::where('my_class_id', $classId)->where('year_admitted', $yearAdmitted)->count();
        $rollNo = max($maxRoll, $existingCount) + 1;

        if ($customAdmNo) {
            return ['roll_no' => $rollNo, 'student_id' => $customAdmNo];
        }

        $batchDigits = preg_replace('/\D/', '', $yearAdmitted);
        $batchYy = strlen($batchDigits) >= 4
            ? substr($batchDigits, 2, 2)
            : str_pad(substr($batchDigits ?: date('y'), -2), 2, '0', STR_PAD_LEFT);

        $myClass = MyClass::find($classId);
        $rawClassCode = $myClass && Schema::hasColumn('my_classes', 'code') && !blank($myClass->code)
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

        return ['roll_no' => $rollNo, 'student_id' => $candidateId];
    }

    protected function normalizeGender(string $val): ?string
    {
        $v = strtolower(trim($val));
        return match ($v) {
            'male', 'm' => 'Male',
            'female', 'f' => 'Female',
            'other', 'o' => 'Other',
            default => null,
        };
    }

    protected function resolveClass(string $val): ?MyClass
    {
        if ($val === '') {
            return null;
        }
        if (ctype_digit($val)) {
            $byId = MyClass::find((int) $val);
            if ($byId) {
                return $byId;
            }
        }
        return MyClass::whereRaw('LOWER(name) = ?', [strtolower($val)])->first();
    }

    protected function resolveSection(string $val, int $classId): ?Section
    {
        if ($val === '') {
            return null;
        }
        if (ctype_digit($val)) {
            $byId = Section::where('id', (int) $val)->where('my_class_id', $classId)->first();
            if ($byId) {
                return $byId;
            }
        }
        return Section::where('my_class_id', $classId)
            ->whereRaw('LOWER(name) = ?', [strtolower($val)])
            ->first();
    }

    protected function resolveDob(string $val, array &$errors): ?string
    {
        $val = trim($val);
        if ($val === '') {
            return null;
        }

        $ts = strtotime($val);
        if ($ts === false) {
            $errors[] = "Date of Birth '{$val}' is not a valid date (use YYYY-MM-DD).";
            return null;
        }

        $formatted = date('Y-m-d', $ts);
        $year = (int) substr($formatted, 0, 4);
        if ($year >= 2000 && class_exists(NepaliHelper::class)) {
            $converted = NepaliHelper::bsToAd($formatted);
            if ($converted) {
                return $converted;
            }
        }

        return $formatted;
    }

    protected function resolveNationality(string $val): ?int
    {
        if ($val !== '') {
            if (ctype_digit($val)) {
                $found = Nationality::find((int) $val);
                if ($found) {
                    return (int) $found->id;
                }
            }
            $byName = Nationality::whereRaw('LOWER(name) = ?', [strtolower($val)])->first();
            if ($byName) {
                return (int) $byName->id;
            }
        }
        $default = Nationality::whereRaw('LOWER(name) LIKE ?', ['%nepal%'])->first() ?: Nationality::first();
        return $default ? (int) $default->id : null;
    }

    protected function resolveProvince(string $val): ?int
    {
        if ($val === '') {
            return null;
        }
        if (ctype_digit($val)) {
            return NepalProvince::where('id', (int) $val)->value('id');
        }
        return NepalProvince::whereRaw('LOWER(name) LIKE ?', ['%' . strtolower($val) . '%'])->value('id');
    }

    protected function resolveDistrict(string $val, ?int $provinceId): ?int
    {
        if ($val === '') {
            return null;
        }
        $q = NepalDistrict::query();
        if ($provinceId) {
            $q->where('province_id', $provinceId);
        }
        if (ctype_digit($val)) {
            return $q->where('id', (int) $val)->value('id');
        }
        return $q->whereRaw('LOWER(name) LIKE ?', ['%' . strtolower($val) . '%'])->value('id');
    }

    protected function resolveLocalLevel(string $val, ?int $districtId): ?int
    {
        if ($val === '') {
            return null;
        }
        $q = NepalLocalLevel::query();
        if ($districtId) {
            $q->where('district_id', $districtId);
        }
        if (ctype_digit($val)) {
            return $q->where('id', (int) $val)->value('id');
        }
        return $q->whereRaw('LOWER(name) LIKE ?', ['%' . strtolower($val) . '%'])->value('id');
    }

    protected function resolveBloodGroup(string $val): ?int
    {
        if ($val === '') {
            return null;
        }
        return BloodGroup::whereRaw('LOWER(name) = ?', [strtolower($val)])->value('id');
    }

    protected function resolveDorm(string $val): ?int
    {
        if ($val === '') {
            return null;
        }
        if (ctype_digit($val)) {
            return Dorm::where('id', (int) $val)->value('id');
        }
        return Dorm::whereRaw('LOWER(name) = ?', [strtolower($val)])->value('id');
    }
}
