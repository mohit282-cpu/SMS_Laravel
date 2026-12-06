<?php

namespace App\Http\Controllers\SupportTeam;

use App\Helpers\NepaliHelper;
use App\Helpers\Qs;
use App\Http\Controllers\Controller;
use App\Models\AcademicYear;
use App\Models\Exam;
use App\Models\ExamRoutine;
use App\Models\MyClass;
use App\Models\PaymentRecord;
use App\Models\SchoolProfile;
use App\Models\Section;
use App\Models\StudentCertificate;
use App\Models\StudentDocument;
use App\Models\StudentRecord;
use App\Services\ErpSupportService;
use App\Services\IdCardCodeGenerator;
use App\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use PDF;

class CertificateDocumentController extends Controller
{
    protected ErpSupportService $erp;

    public function __construct(ErpSupportService $erp)
    {
        $this->middleware('auth');
        $this->erp = $erp;
    }

    public function index(Request $request)
    {
        if (!(Qs::userIsTeamSA() || Qs::userIsStudent() || Qs::userIsParent())) {
            abort(403);
        }

        $user = Auth::user();
        $allowedSrIds = $this->erp->accessibleStudentRecordIds($user);

        $certQuery = StudentCertificate::with(['studentRecord.user', 'studentRecord.my_class'])
            ->orderBy('id', 'desc');
        $docQuery = StudentDocument::with(['studentRecord.user', 'uploader'])
            ->orderBy('id', 'desc');

        if ($allowedSrIds !== null) {
            $certQuery->whereIn('student_record_id', $allowedSrIds ?: [0]);
            $docQuery->whereIn('student_record_id', $allowedSrIds ?: [0]);
        }

        $certificates = $certQuery->paginate(15, ['*'], 'cert_page');
        $documents = $docQuery->paginate(15, ['*'], 'doc_page');

        $students = $allowedSrIds === null
            ? StudentRecord::with(['user', 'my_class'])->where('grad', 0)->orderBy('adm_no')->get()
            : StudentRecord::with(['user', 'my_class'])->whereIn('id', $allowedSrIds)->get();

        $verifiedCertificate = null;
        if ($request->filled('verify_code')) {
            $code = trim((string) $request->query('verify_code'));
            $verifyQuery = StudentCertificate::with(['studentRecord.user', 'studentRecord.my_class'])
                ->where(function ($q) use ($code) {
                    $q->where('verification_code', $code)
                      ->orWhere('certificate_number', $code);
                });
            if ($allowedSrIds !== null) {
                $verifyQuery->whereIn('student_record_id', $allowedSrIds ?: [0]);
            }
            $verifiedCertificate = $verifyQuery->first();
        }

        return view('pages.support_team.certificates.index', compact(
            'certificates', 'documents', 'students', 'verifiedCertificate'
        ));
    }

    public function storeCertificate(Request $request)
    {
        if (!Qs::userIsTeamSA()) {
            abort(403);
        }

        $validated = $request->validate([
            'student_record_id' => 'required|exists:student_records,id',
            'certificate_type' => 'required|in:character,transfer,bonafide,study,leaving',
            'issued_date_ad' => 'nullable|date',
            'issued_date_bs' => 'nullable|string|max:20',
            'remarks' => 'nullable|string|max:1000',
        ]);

        $dates = $this->erp->resolveDualDates($validated['issued_date_ad'] ?? null, $validated['issued_date_bs'] ?? null, true);

        $cert = StudentCertificate::create([
            'student_record_id' => $validated['student_record_id'],
            'certificate_type' => $validated['certificate_type'],
            'certificate_number' => strtoupper(substr($validated['certificate_type'], 0, 3)) . '-' . date('Ymd') . '-' . strtoupper(Str::random(4)),
            'verification_code' => strtoupper(Str::random(12)),
            'issued_date_ad' => $dates['ad'],
            'issued_date_bs' => $dates['bs'],
            'issued_by' => Auth::id(),
            'remarks' => $validated['remarks'] ?? null,
        ]);

        $this->erp->audit('certificate.issue', 'students', "Issued {$cert->certificate_type} certificate {$cert->certificate_number}", $cert);

        return back()->with('flash_success', __('Certificate :num issued cleanly.', ['num' => $cert->certificate_number]));
    }

    public function printCertificate(Request $request, $id)
    {
        $cert = StudentCertificate::with(['studentRecord.user', 'studentRecord.my_class', 'studentRecord.section'])->findOrFail($id);
        if (!$this->erp->canAccessStudentRecord(Auth::user(), (int) $cert->student_record_id)) {
            abort(403);
        }

        $school = SchoolProfile::current();
        $isPdf = $request->boolean('pdf');

        if ($isPdf) {
            $pdf = PDF::loadView('pages.support_team.certificates.print', compact('cert', 'school', 'isPdf'))
                ->setPaper('A4', 'landscape')
                ->setOptions(['defaultFont' => 'DejaVu Serif', 'isHtml5ParserEnabled' => true]);

            return $pdf->stream("certificate-{$cert->certificate_number}.pdf");
        }

        return view('pages.support_team.certificates.print', compact('cert', 'school', 'isPdf'));
    }

    public function storeDocument(Request $request)
    {
        if (!Qs::userIsTeamSA()) {
            abort(403);
        }

        $validated = $request->validate([
            'student_record_id' => 'required|exists:student_records,id',
            'document_type' => 'required|string|max:80',
            'title' => 'required|string|max:191',
            'document_file' => 'required|file|max:10240|mimes:pdf,jpg,jpeg,png,doc,docx',
            'remarks' => 'nullable|string|max:1000',
        ]);

        $stored = $this->erp->storePrivateUpload($request->file('document_file'), 'student_documents');

        $doc = StudentDocument::create([
            'student_record_id' => $validated['student_record_id'],
            'document_type' => $validated['document_type'],
            'title' => $validated['title'],
            'file_path' => $stored['path'],
            'original_name' => $stored['name'],
            'uploaded_by' => Auth::id(),
            'remarks' => $validated['remarks'] ?? null,
        ]);

        return back()->with('flash_success', __('Document ":title" uploaded to student vault.', ['title' => $doc->title]));
    }

    public function downloadDocument($id)
    {
        $doc = StudentDocument::findOrFail($id);
        if (!$this->erp->canAccessStudentRecord(Auth::user(), (int) $doc->student_record_id)) {
            abort(403);
        }
        if (!Storage::disk('local')->exists($doc->file_path)) {
            abort(404);
        }

        return Storage::disk('local')->download($doc->file_path, $doc->original_name ?: basename($doc->file_path));
    }

    public function idCards(Request $request)
    {
        if (!$this->canGenerateIdCards()) {
            abort(403);
        }

        $classes = MyClass::orderBy('name')->get();
        $sections = Section::with('my_class')->orderBy('name')->get();
        $academicYears = AcademicYear::orderBy('is_active', 'desc')->orderBy('id', 'desc')->get();
        $cardMode = $request->query('mode', 'student');

        $studentCards = collect();
        $staffCards = collect();
        $school = SchoolProfile::current();
        $cardSize = $this->resolveCardSize($request->input('card_size'));
        $academicYear = $request->filled('academic_year_id')
            ? AcademicYear::find((int) $request->input('academic_year_id'))
            : AcademicYear::current();

        if ($cardMode === 'staff') {
            if (!Qs::userIsTeamSA()) {
                abort(403);
            }
            $staffCards = User::whereIn('user_type', Qs::getStaff())->orderBy('name')->get();
        } else {
            $students = $this->authorizedIdCardStudentQuery($request)
                ->orderBy('adm_no')
                ->take(60)
                ->get();

            $studentCards = $students->map(function (StudentRecord $sr) use ($school, $academicYear) {
                return $this->buildIdCardPayload($sr, $school, $academicYear, false);
            });
        }

        return view('pages.support_team.documents.id_cards', compact(
            'classes', 'sections', 'academicYears', 'cardMode', 'studentCards', 'staffCards', 'school', 'cardSize'
        ));
    }

    /**
     * Generate print-ready A4 single-sided PDF of student ID cards (CR79, CR80, or CR100).
     */
    public function generateIdCards(Request $request)
    {
        if (!$this->canGenerateIdCards()) {
            abort(403);
        }

        $students = $this->authorizedIdCardStudentQuery($request)
            ->orderBy('adm_no')
            ->get();

        if ($students->isEmpty()) {
            return back()->with('flash_danger', __('No eligible student records matched the selected ID card filters.'));
        }

        $school = SchoolProfile::current();
        $academicYear = $request->filled('academic_year_id')
            ? AcademicYear::find((int) $request->input('academic_year_id'))
            : AcademicYear::current();
        $sizeSpec = $this->resolveCardSize($request->input('card_size'));

        $cards = $students->map(function (StudentRecord $sr) use ($school, $academicYear) {
            return $this->buildIdCardPayload($sr, $school, $academicYear, true);
        });

        @ini_set('memory_limit', '1024M');
        @set_time_limit(120);

        $yearSlug = Str::slug($academicYear->name ?? Qs::getCurrentSession() ?: 'current');
        $pdf = PDF::loadView('id-cards.pdf', compact('cards', 'sizeSpec'))
            ->setPaper('A4', 'portrait')
            ->setOptions([
                'dpi' => 300,
                'defaultFont' => 'Inter',
                'isRemoteEnabled' => false,
                'isHtml5ParserEnabled' => true,
            ]);

        return $pdf->stream("student-id-cards-{$sizeSpec['key']}-{$yearSlug}.pdf");
    }

    /**
     * Single student single-sided ID card reprint preview.
     */
    public function generateSingleIdCard(Request $request, $studentId)
    {
        if (!$this->canGenerateIdCards()) {
            abort(403);
        }

        $request->merge(['student_id' => (int) $studentId]);
        $student = $this->authorizedIdCardStudentQuery($request)->first();
        if (!$student) {
            abort(403, __('You are not authorized to generate an ID card for this student.'));
        }

        $school = SchoolProfile::current();
        $academicYear = $request->filled('academic_year_id')
            ? AcademicYear::find((int) $request->input('academic_year_id'))
            : AcademicYear::current();
        $sizeSpec = $this->resolveCardSize($request->input('card_size'));

        $card = $this->buildIdCardPayload($student, $school, $academicYear, false);

        return view('id-cards.single', compact('card', 'sizeSpec'));
    }

    protected function resolveCardSize(?string $size): array
    {
        $specs = [
            'cr79' => [
                'key' => 'cr79',
                'label' => 'CR79 ID Card',
                'inches' => '2.051" × 3.303"',
                'width_mm' => 52.0,
                'height_mm' => 83.9,
                'cols' => 3,
                'per_page' => 9,
                'scale_class' => 'size-cr79',
            ],
            'cr80' => [
                'key' => 'cr80',
                'label' => 'CR80 ID Card',
                'inches' => '2.125" × 3.375"',
                'width_mm' => 54.0,
                'height_mm' => 85.6,
                'cols' => 3,
                'per_page' => 9,
                'scale_class' => 'size-cr80',
            ],
            'cr100' => [
                'key' => 'cr100',
                'label' => 'CR100 ID Card',
                'inches' => '2.63" × 3.88"',
                'width_mm' => 66.8,
                'height_mm' => 98.6,
                'cols' => 2,
                'per_page' => 4,
                'scale_class' => 'size-cr100',
            ],
        ];

        $key = strtolower(trim((string) $size));
        return $specs[$key] ?? $specs['cr80'];
    }

    protected function canGenerateIdCards(): bool
    {
        return Qs::userIsTeamSA() || Qs::userIsTeacher() || Qs::userIsAccountant();
    }

    /**
     * Apply role-based scoping and batch filters for student ID card generation:
     * - Super Admin / Admin (Principal/VP): All students
     * - Class Teacher: Own assigned section(s) only
     * - Accountant: Fee-paid students only (zero active unpaid balance)
     */
    protected function authorizedIdCardStudentQuery(Request $request)
    {
        $query = StudentRecord::with([
            'user.blood_group',
            'my_class',
            'section',
            'my_parent',
            'district',
            'localLevel',
        ])->where('grad', 0);

        $user = Auth::user();
        if (Qs::userIsTeacher()) {
            $sectionIds = Section::where('teacher_id', $user->id)->pluck('id');
            if ($sectionIds->isEmpty()) {
                $query->whereRaw('0 = 1');
            } else {
                $query->whereIn('section_id', $sectionIds);
            }
        } elseif (Qs::userIsAccountant() && !Qs::userIsTeamSA()) {
            $query->whereIn('user_id', function ($sub) {
                $sub->select('student_id')
                    ->from('payment_records')
                    ->whereNull('voided_at')
                    ->where('paid', 1);
            })->whereNotIn('user_id', function ($sub) {
                $sub->select('student_id')
                    ->from('payment_records')
                    ->whereNull('voided_at')
                    ->where('balance', '>', 0);
            });
        }

        $classId = $request->input('my_class_id') ?: $request->input('class_id');
        if (!empty($classId)) {
            $query->where('my_class_id', (int) $classId);
        }

        if ($request->filled('section_id')) {
            $query->where('section_id', (int) $request->input('section_id'));
        }

        if ($request->filled('academic_year_id')) {
            $ay = AcademicYear::find((int) $request->input('academic_year_id'));
            if ($ay) {
                $query->where('session', $ay->name);
            }
        }

        if ($request->filled('admitted_from')) {
            $query->whereDate('created_at', '>=', $request->input('admitted_from'));
        }

        if ($request->filled('admitted_to')) {
            $query->whereDate('created_at', '<=', $request->input('admitted_to'));
        }

        if ($request->filled('student_id')) {
            $query->where('id', (int) $request->input('student_id'));
        }

        return $query;
    }

    protected function buildIdCardPayload(StudentRecord $sr, ?SchoolProfile $school, ?AcademicYear $academicYear, bool $forPdf = true): array
    {
        $schoolName = $school?->name ?? (Qs::getSystemName() ?: 'SMS Academy');
        $tagline = Qs::getSetting('school_tagline') ?: __('Excellence in Education');
        $logoPath = Qs::getSetting('logo') ?: 'global_assets/images/logo.png';
        $photoPath = $sr->user?->photo ?: asset('global_assets/images/user.png');

        $logoUri = $forPdf
            ? IdCardCodeGenerator::imageToDataUri($logoPath)
            : (str_starts_with((string) $logoPath, 'http') ? $logoPath : asset(ltrim((string) $logoPath, '/')));
        $photoUri = $forPdf
            ? IdCardCodeGenerator::imageToDataUri($photoPath)
            : (str_starts_with((string) $photoPath, 'http') ? $photoPath : asset(ltrim((string) $photoPath, '/')));

        $ayId = $academicYear?->id ?? 0;
        $ayLabel = $academicYear?->name ?? ($sr->session ?: Qs::getCurrentSession());
        $validUntil = ($academicYear && $academicYear->end_date)
            ? $academicYear->end_date->format('Y-m-d')
            : ($academicYear?->end_date_bs ?? __('End of Session'));

        $admNo = (string) ($sr->adm_no ?: ('STU-' . $sr->id));
        $qrPayload = "SMS:STU:{$admNo}:{$ayId}";

        $fatherPhone = $sr->my_parent?->phone ?? ($sr->user?->phone ?? '-');
        $motherPhone = $sr->user?->phone2 ?? $fatherPhone;
        $addressParts = array_filter([
            $sr->user?->address,
            $sr->tole ? ('Tole ' . $sr->tole) : null,
            $sr->ward_no ? ('Ward ' . $sr->ward_no) : null,
            $sr->municipality ?: $sr->localLevel?->name,
            $sr->district?->name,
        ]);

        $schoolAddressParts = array_filter([
            $school?->tole,
            $school?->ward_no ? ('Ward ' . $school->ward_no) : null,
            $school?->localLevel?->name ?? $school?->local_level_manual,
            $school?->district?->name,
        ]);

        return [
            'student_id' => $sr->id,
            'school_name' => $schoolName,
            'tagline' => $tagline,
            'logo_uri' => $logoUri,
            'photo_uri' => $photoUri,
            'student_name' => $sr->user?->name ?? '-',
            'adm_no' => $admNo,
            'class_section' => trim(($sr->my_class?->name ?? '') . ($sr->section ? ' — Section ' . $sr->section->name : '')),
            'academic_year_label' => $ayLabel,
            'blood_group' => $sr->user?->blood_group?->name ?? '-',
            'dob' => $sr->dob_bs ?: ($sr->user?->dob ?? '-'),
            'qr_payload' => $qrPayload,
            'qr_html' => IdCardCodeGenerator::qrHtml($qrPayload),
            'barcode_html' => IdCardCodeGenerator::barcodeHtml($admNo),
            'father_line' => trim(($sr->father_name ?: '-') . ' — ' . $fatherPhone),
            'mother_line' => trim(($sr->mother_name ?: '-') . ' — ' . $motherPhone),
            'address' => implode(', ', $addressParts) ?: '-',
            'valid_until' => $validUntil,
            'school_address' => implode(', ', $schoolAddressParts) ?: (Qs::getSetting('address') ?: ''),
            'school_phone' => $school?->phone ?? (Qs::getSetting('phone') ?: '-'),
            'school_email' => $school?->email ?? (Qs::getSetting('system_email') ?: ''),
            'school_website' => $school?->website ?? '',
        ];
    }

    public function admitCards(Request $request)
    {
        if (!Qs::userIsTeamSA()) {
            abort(403);
        }

        $exams = Exam::orderBy('id', 'desc')->get();
        $classes = MyClass::orderBy('name')->get();
        $sections = Section::with('my_class')->orderBy('name')->get();
        $selectedExam = $request->filled('exam_id') ? Exam::find((int) $request->input('exam_id')) : $exams->first();
        $selectedClassId = $request->filled('my_class_id') ? (int) $request->input('my_class_id') : null;
        $selectedSectionId = $request->filled('section_id') ? (int) $request->input('section_id') : null;

        $query = StudentRecord::with(['user', 'my_class', 'section'])
            ->where('grad', 0)
            ->orderBy('my_class_id')
            ->orderBy('adm_no');

        if ($selectedClassId) {
            $query->where('my_class_id', $selectedClassId);
        }

        if ($selectedSectionId) {
            $query->where('section_id', $selectedSectionId);
        }

        $students = $query->get();

        $routinesByClass = collect();
        if ($selectedExam) {
            $routineQuery = ExamRoutine::with('subject')
                ->where('exam_id', $selectedExam->id)
                ->orderByRaw("COALESCE(exam_date, '9999-12-31') ASC")
                ->orderBy('exam_date_bs')
                ->orderBy('start_time');

            if ($selectedClassId) {
                $routineQuery->where('my_class_id', $selectedClassId);
            }

            $routinesByClass = $routineQuery->get()->groupBy('my_class_id');
        }

        $school = SchoolProfile::current();
        $schoolAddressParts = array_filter([
            $school?->tole,
            $school?->ward_no ? ('Ward ' . $school->ward_no) : null,
            $school?->localLevel?->name ?? $school?->local_level_manual,
            $school?->district?->name,
        ]);
        $schoolAddress = implode(', ', $schoolAddressParts) ?: (Qs::getSetting('address') ?: '');
        $schoolPhone = $school?->phone ?? (Qs::getSetting('phone') ?: '');
        $schoolLogo = asset(ltrim((string) (Qs::getSetting('logo') ?: 'global_assets/images/logo.png'), '/'));

        return view('pages.support_team.documents.admit_cards', compact(
            'exams', 'classes', 'sections', 'selectedExam', 'selectedClassId', 'selectedSectionId',
            'students', 'routinesByClass', 'school', 'schoolAddress', 'schoolPhone', 'schoolLogo'
        ));
    }

    public function admitCardsPdf(Request $request)
    {
        if (!Qs::userIsTeamSA()) {
            abort(403);
        }

        $exams = Exam::orderBy('id', 'desc')->get();
        $selectedExam = $request->filled('exam_id') ? Exam::find((int) $request->input('exam_id')) : $exams->first();
        $selectedClassId = $request->filled('my_class_id') ? (int) $request->input('my_class_id') : null;
        $selectedSectionId = $request->filled('section_id') ? (int) $request->input('section_id') : null;

        $query = StudentRecord::with(['user', 'my_class', 'section'])
            ->where('grad', 0)
            ->orderBy('my_class_id')
            ->orderBy('adm_no');

        if ($selectedClassId) {
            $query->where('my_class_id', $selectedClassId);
        }
        if ($selectedSectionId) {
            $query->where('section_id', $selectedSectionId);
        }

        $students = $query->get();
        if ($students->isEmpty()) {
            return back()->with('flash_danger', __('No students matched the selected admit card filters.'));
        }

        $routinesByClass = collect();
        if ($selectedExam) {
            $routineQuery = ExamRoutine::with('subject')
                ->where('exam_id', $selectedExam->id)
                ->orderByRaw("COALESCE(exam_date, '9999-12-31') ASC")
                ->orderBy('exam_date_bs')
                ->orderBy('start_time');

            if ($selectedClassId) {
                $routineQuery->where('my_class_id', $selectedClassId);
            }
            $routinesByClass = $routineQuery->get()->groupBy('my_class_id');
        }

        $school = SchoolProfile::current();
        $schoolAddressParts = array_filter([
            $school?->tole,
            $school?->ward_no ? ('Ward ' . $school->ward_no) : null,
            $school?->localLevel?->name ?? $school?->local_level_manual,
            $school?->district?->name,
        ]);
        $schoolAddress = implode(', ', $schoolAddressParts) ?: (Qs::getSetting('address') ?: '');
        $schoolPhone = $school?->phone ?? (Qs::getSetting('phone') ?: '');
        $schoolLogoDataUri = IdCardCodeGenerator::imageToDataUri(Qs::getSetting('logo') ?: 'global_assets/images/logo.png');

        @ini_set('memory_limit', '1024M');
        @set_time_limit(120);

        $pdf = PDF::loadView('pages.support_team.documents.admit_cards_pdf', compact(
            'selectedExam', 'students', 'routinesByClass', 'school', 'schoolAddress', 'schoolPhone', 'schoolLogoDataUri'
        ))
            ->setPaper('A4', 'portrait')
            ->setOptions([
                'dpi' => 300,
                'defaultFont' => 'DejaVu Serif',
                'isRemoteEnabled' => false,
                'isHtml5ParserEnabled' => true,
            ]);

        return $pdf->stream('admit-cards.pdf');
    }

    /* ------------------------------------------------------------------ */
    /* Progressive (no-refresh) smart filter endpoints                    */
    /* ------------------------------------------------------------------ */

    /**
     * AJAX filter for Smart ID Cards. Returns the rendered card-grid HTML
     * so the page can update without a full reload.
     */
    public function idCardsFilter(Request $request)
    {
        if (!$this->canGenerateIdCards()) {
            return response()->json(['error' => __('You are not authorized to generate ID cards.')], 403);
        }

        $school = SchoolProfile::current();
        $cardSize = $this->resolveCardSize($request->input('card_size'));
        $cardMode = $request->query('mode', 'student');

        $academicYear = $request->filled('academic_year_id')
            ? AcademicYear::find((int) $request->input('academic_year_id'))
            : AcademicYear::current();

        $staffCards = collect();
        $studentCards = collect();

        if ($cardMode === 'staff') {
            if (!Qs::userIsTeamSA()) {
                return response()->json(['error' => __('You are not authorized to view staff ID cards.')], 403);
            }
            $staffCards = User::whereIn('user_type', Qs::getStaff())->orderBy('name')->get();
        } else {
            $students = $this->authorizedIdCardStudentQuery($request)
                ->orderBy('adm_no')
                ->take(60)
                ->get();

            $studentCards = $students->map(function (StudentRecord $sr) use ($school, $academicYear) {
                return $this->buildIdCardPayload($sr, $school, $academicYear, false);
            });
        }

        $html = view('id-cards._results', compact(
            'cardMode', 'staffCards', 'studentCards', 'cardSize', 'school'
        ))->render();

        return response()->json([
            'html' => $html,
            'count' => $studentCards->count(),
        ]);
    }

    /**
     * AJAX filter for Exam Admit Cards. Returns the rendered cards HTML
     * so the page can update without a full reload.
     */
    public function admitCardsFilter(Request $request)
    {
        if (!Qs::userIsTeamSA()) {
            return response()->json(['error' => __('You are not authorized to generate admit cards.')], 403);
        }

        $exams = Exam::orderBy('id', 'desc')->get();
        $classes = MyClass::orderBy('name')->get();
        $sections = Section::with('my_class')->orderBy('name')->get();
        $selectedExam = $request->filled('exam_id') ? Exam::find((int) $request->input('exam_id')) : $exams->first();
        $selectedClassId = $request->filled('my_class_id') ? (int) $request->input('my_class_id') : null;
        $selectedSectionId = $request->filled('section_id') ? (int) $request->input('section_id') : null;

        $query = StudentRecord::with(['user', 'my_class', 'section'])
            ->where('grad', 0)
            ->orderBy('my_class_id')
            ->orderBy('adm_no');

        if ($selectedClassId) {
            $query->where('my_class_id', $selectedClassId);
        }
        if ($selectedSectionId) {
            $query->where('section_id', $selectedSectionId);
        }

        $students = $query->get();

        $routinesByClass = collect();
        if ($selectedExam) {
            $routineQuery = ExamRoutine::with('subject')
                ->where('exam_id', $selectedExam->id)
                ->orderByRaw("COALESCE(exam_date, '9999-12-31') ASC")
                ->orderBy('exam_date_bs')
                ->orderBy('start_time');

            if ($selectedClassId) {
                $routineQuery->where('my_class_id', $selectedClassId);
            }

            $routinesByClass = $routineQuery->get()->groupBy('my_class_id');
        }

        $school = SchoolProfile::current();
        $schoolLogo = asset(ltrim((string) (Qs::getSetting('logo') ?: 'global_assets/images/logo.png'), '/'));

        $schoolAddressParts = array_filter([
            $school?->tole,
            $school?->ward_no ? ('Ward ' . $school->ward_no) : null,
            $school?->localLevel?->name ?? $school?->local_level_manual,
            $school?->district?->name,
        ]);
        $schoolAddress = implode(', ', $schoolAddressParts) ?: (Qs::getSetting('address') ?: '');
        $schoolPhone = $school?->phone ?? (Qs::getSetting('phone') ?: '');

        $html = view('pages.support_team.documents._admit_results', compact(
            'students', 'routinesByClass', 'selectedExam', 'selectedClassId', 'selectedSectionId',
            'school', 'schoolLogo', 'schoolAddress', 'schoolPhone', 'exams', 'classes', 'sections'
        ))->render();

        return response()->json([
            'html' => $html,
            'count' => $students->count(),
        ]);
    }
}
