<?php

namespace App\Http\Controllers\SupportTeam;

use App\Helpers\Qs;
use App\Http\Controllers\Controller;
use App\Models\AdmissionInquiry;
use App\Models\EntranceResult;
use App\Models\Setting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class LandingSettingsController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
        $this->middleware('super_admin');
    }

    /**
     * Super Admin Landing Page & Admissions Dashboard
     */
    public function index()
    {
        $settings = Setting::all()->pluck('description', 'type');

        $hasInquiriesTable = Schema::hasTable('admission_inquiries');
        $hasResultsTable = Schema::hasTable('entrance_results');

        $inquiryCount = $hasInquiriesTable ? AdmissionInquiry::where('status', 'pending')->count() : 0;
        $totalInquiries = $hasInquiriesTable ? AdmissionInquiry::count() : 0;
        $totalEntranceResults = $hasResultsTable ? EntranceResult::count() : 0;
        $batchesCount = $hasResultsTable ? EntranceResult::select('batch_year')->distinct()->count() : 0;

        return view('pages.support_team.landing_settings.index', compact(
            'settings',
            'inquiryCount',
            'totalInquiries',
            'totalEntranceResults',
            'batchesCount'
        ));
    }

    /**
     * Update Landing Page Settings
     */
    public function update(Request $request)
    {
        $rules = [
            'system_name' => 'nullable|string|max:100',
            'system_title' => 'nullable|string|max:50',
            'address' => 'nullable|string|max:255',
            'phone' => 'nullable|string|max:50',
            'system_email' => 'nullable|email|max:100',
            'admissions_open' => 'nullable|in:0,1',
            'entrance_results_visible' => 'nullable|in:0,1',
            'show_metrics_section' => 'nullable|in:0,1',
            'show_programs_section' => 'nullable|in:0,1',
            'show_facilities_section' => 'nullable|in:0,1',
            'show_leadership_section' => 'nullable|in:0,1',
            'show_events_section' => 'nullable|in:0,1',
            'established_year' => 'nullable|string|max:50',
            'landing_location_tag' => 'nullable|string|max:80',
            'hero_badge_text' => 'nullable|string|max:150',
            'hero_title' => 'nullable|string|max:255',
            'hero_subtitle' => 'nullable|string|max:500',
            'hero_cta_primary_text' => 'nullable|string|max:80',
            'hero_cta_secondary_text' => 'nullable|string|max:80',
            'hero_video_url' => 'nullable|string|max:255',
            'hero_poster_url' => 'nullable|string|max:255',
            'hero_video_file' => 'nullable|file|mimetypes:video/mp4,video/webm,video/ogg|max:51200',
            'hero_poster_file' => 'nullable|image|max:5120',
            'stat_students' => 'nullable|string|max:50',
            'stat_students_label' => 'nullable|string|max:80',
            'stat_teachers' => 'nullable|string|max:50',
            'stat_teachers_label' => 'nullable|string|max:80',
            'stat_pass_rate' => 'nullable|string|max:50',
            'stat_pass_rate_label' => 'nullable|string|max:80',
            'stat_experience' => 'nullable|string|max:50',
            'stat_experience_label' => 'nullable|string|max:80',
            'programs_tag' => 'nullable|string|max:80',
            'programs_title' => 'nullable|string|max:150',
            'programs_subtitle' => 'nullable|string|max:400',
            'facilities_tag' => 'nullable|string|max:80',
            'facilities_title' => 'nullable|string|max:150',
            'facilities_subtitle' => 'nullable|string|max:400',
            'leadership_tag' => 'nullable|string|max:80',
            'leadership_title' => 'nullable|string|max:150',
            'leadership_subtitle' => 'nullable|string|max:400',
            'director_name' => 'nullable|string|max:100',
            'director_title' => 'nullable|string|max:150',
            'director_badge' => 'nullable|string|max:80',
            'director_quote' => 'nullable|string|max:600',
            'director_image' => 'nullable|string|max:255',
            'director_image_file' => 'nullable|image|max:5120',
            'principal_name' => 'nullable|string|max:100',
            'principal_title' => 'nullable|string|max:150',
            'principal_badge' => 'nullable|string|max:80',
            'principal_quote' => 'nullable|string|max:600',
            'principal_image' => 'nullable|string|max:255',
            'principal_image_file' => 'nullable|image|max:5120',
            'vice_principal_name' => 'nullable|string|max:100',
            'vice_principal_title' => 'nullable|string|max:150',
            'events_tag' => 'nullable|string|max:80',
            'events_title' => 'nullable|string|max:150',
            'events_cta_text' => 'nullable|string|max:80',
            'landing_whatsapp' => 'nullable|string|max:50',
            'landing_footer_bio' => 'nullable|string|max:500',
            'landing_hours_sun_thu' => 'nullable|string|max:100',
            'landing_hours_fri' => 'nullable|string|max:100',
            'landing_hours_sat' => 'nullable|string|max:100',
            'pamphlet_image' => 'nullable|string|max:255',
            'pamphlet_image_file' => 'nullable|image|max:5120',
            'landing_logo' => 'nullable|string|max:255',
            'landing_logo_file' => 'nullable|image|max:5120',
            'landing_favicon' => 'nullable|string|max:255',
            'landing_favicon_file' => 'nullable|image|max:5120',
        ];

        for ($i = 1; $i <= 4; $i++) {
            $rules["program_{$i}_title"] = 'nullable|string|max:120';
            $rules["program_{$i}_desc"] = 'nullable|string|max:400';
            $rules["program_{$i}_grade"] = 'nullable|string|max:60';
            $rules["program_{$i}_image"] = 'nullable|string|max:255';
            $rules["program_{$i}_image_file"] = 'nullable|image|max:5120';
        }

        for ($i = 1; $i <= 6; $i++) {
            $rules["facility_{$i}_title"] = 'nullable|string|max:120';
            $rules["facility_{$i}_desc"] = 'nullable|string|max:400';
            $rules["facility_{$i}_image"] = 'nullable|string|max:255';
            $rules["facility_{$i}_image_file"] = 'nullable|image|max:5120';
        }

        $validated = $request->validate($rules);

        $uploadMap = [
            'hero_video_file' => 'hero_video_url',
            'hero_poster_file' => 'hero_poster_url',
            'principal_image_file' => 'principal_image',
            'director_image_file' => 'director_image',
            'landing_logo_file' => 'landing_logo',
            'landing_favicon_file' => 'landing_favicon',
            'pamphlet_image_file' => 'pamphlet_image',
        ];
        for ($i = 1; $i <= 4; $i++) {
            $uploadMap["program_{$i}_image_file"] = "program_{$i}_image";
        }
        for ($i = 1; $i <= 6; $i++) {
            $uploadMap["facility_{$i}_image_file"] = "facility_{$i}_image";
        }

        foreach ($uploadMap as $fileKey => $targetSetting) {
            unset($validated[$fileKey]);
            if ($request->hasFile($fileKey) && $request->file($fileKey)->isValid()) {
                $file = $request->file($fileKey);
                $uploadDir = public_path('landing_assets/uploads');
                if (!is_dir($uploadDir)) {
                    mkdir($uploadDir, 0755, true);
                }
                $ext = $file->getClientOriginalExtension() ?: 'bin';
                $filename = $targetSetting . '_' . time() . '.' . preg_replace('/[^a-zA-Z0-9]/', '', $ext);
                $file->move($uploadDir, $filename);
                $validated[$targetSetting] = 'landing_assets/uploads/' . $filename;

                // Delete old file from disk when replacing
                $oldSetting = Setting::where('type', $targetSetting)->first();
                if ($oldSetting && !empty($oldSetting->description)) {
                    $oldPath = public_path($oldSetting->description);
                    if (is_file($oldPath) && str_starts_with($oldSetting->description, 'landing_assets/uploads/')) {
                        @unlink($oldPath);
                    }
                }
            }
        }

        if (array_key_exists('landing_logo', $validated)) {
            $validated['logo'] = $validated['landing_logo'];
        }

        foreach ($validated as $key => $val) {
            Setting::updateOrCreate(
                ['type' => $key],
                ['description' => is_null($val) ? '' : $val]
            );
        }

        // Keep static public/manifest.json in sync with updated PWA icon & school name
        try {
            $manifestPath = public_path('manifest.json');
            if (is_writable($manifestPath)) {
                $manifestData = app(\App\Services\PwaService::class)->getManifest();
                file_put_contents(
                    $manifestPath,
                    json_encode($manifestData, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . PHP_EOL
                );
            }
        } catch (\Throwable $e) {
            // Non-fatal if static manifest cannot be written
        }

        return back()->with('flash_success', 'Landing Page & Admissions settings updated successfully.');
    }

    /**
     * View and Manage Prospective Student Inquiries
     */
    public function inquiries(Request $request)
    {
        $status = $request->input('status');

        if (!Schema::hasTable('admission_inquiries')) {
            $inquiries = new \Illuminate\Pagination\LengthAwarePaginator([], 0, 20);
            return view('pages.support_team.landing_settings.inquiries', compact('inquiries', 'status'));
        }

        $query = AdmissionInquiry::query()->orderBy('id', 'desc');
        if (!empty($status)) {
            $query->where('status', $status);
        }

        $inquiries = $query->paginate(20);

        return view('pages.support_team.landing_settings.inquiries', compact('inquiries', 'status'));
    }

    /**
     * Update Status of an Admission Inquiry
     */
    public function update_inquiry_status(Request $request, $id)
    {
        $validated = $request->validate([
            'status' => 'required|string|in:pending,contacted,reviewed,admitted,closed,archived',
            'admin_notes' => 'nullable|string|max:2000',
        ]);

        $inquiry = AdmissionInquiry::findOrFail($id);
        $inquiry->status = $validated['status'];
        if (array_key_exists('admin_notes', $validated)) {
            $inquiry->admin_notes = $validated['admin_notes'];
        }
        $inquiry->save();

        return back()->with('flash_success', 'Inquiry status updated to ' . strtoupper($validated['status']));
    }

    /**
     * Delete an Admission Inquiry
     */
    public function destroy_inquiry($id)
    {
        $inquiry = AdmissionInquiry::findOrFail($id);
        $inquiry->delete();

        return back()->with('flash_success', 'Inquiry record removed successfully.');
    }

    /**
     * Manage Entrance Examination Results (New Admissions)
     */
    public function manage_entrance_results(Request $request)
    {
        $batch = $request->input('batch_year');
        $class = $request->input('class_name');
        $search = $request->input('search');

        if (!Schema::hasTable('entrance_results')) {
            $results = new \Illuminate\Pagination\LengthAwarePaginator([], 0, 25);
            $batches = collect();
            $classes = collect();
            $total_candidates = 0;
            $passed_count = 0;
            $batches_count = 0;
            $classes_count = 0;
            return view('pages.support_team.landing_settings.entrance_results', compact(
                'results',
                'batches',
                'classes',
                'batch',
                'class',
                'search',
                'total_candidates',
                'passed_count',
                'batches_count',
                'classes_count'
            ));
        }

        $query = EntranceResult::query()->orderBy('id', 'desc');

        if (!empty($batch)) {
            $query->where('batch_year', $batch);
        }
        if (!empty($class)) {
            $query->where('class_name', $class);
        }
        if (!empty($search)) {
            $query->where(function ($q) use ($search) {
                $q->where('symbol_no', $search)
                  ->orWhere('student_name', 'like', '%' . $search . '%');
            });
        }

        $results = $query->paginate(25);

        $batches = EntranceResult::select('batch_year')->distinct()->orderBy('batch_year', 'desc')->pluck('batch_year');
        $classes = EntranceResult::select('class_name')->distinct()->orderBy('class_name', 'asc')->pluck('class_name');
        $total_candidates = EntranceResult::count();
        $passed_count = EntranceResult::where('gpa', '>=', 1.6)->count();
        $batches_count = $batches->count();
        $classes_count = $classes->count();

        return view('pages.support_team.landing_settings.entrance_results', compact(
            'results',
            'batches',
            'classes',
            'batch',
            'class',
            'search',
            'total_candidates',
            'passed_count',
            'batches_count',
            'classes_count'
        ));
    }

    /**
     * Bulk Upload Entrance Examination Results via CSV
     */
    public function upload_entrance_results(Request $request)
    {
        $request->validate([
            'csv_file' => 'required|file|mimes:csv,txt|max:5120',
            'batch_year' => 'required|string|max:100',
            'exam_name' => 'required|string|max:255',
            'class_name' => 'required|string|max:100',
        ]);

        $batch_year = $request->input('batch_year');
        $exam_name = $request->input('exam_name');
        $class_name = $request->input('class_name');

        $file = $request->file('csv_file');
        $handle = fopen($file->getRealPath(), 'r');
        $header = fgetcsv($handle);

        if (!$header || count($header) < 6) {
            if ($handle) fclose($handle);
            return back()->with('flash_danger', 'The uploaded CSV file must contain a valid header row with at least Symbol No, Roll No, Student Name, Section, Attendance, and at least one Subject column.');
        }

        // Expected Columns: Symbol No, Roll No, Student Name, Section, Attendance, Subject:Marks...
        $importedCount = 0;
        $seenSymbols = [];
        $rowNumber = 1;

        DB::beginTransaction();
        try {
            while (($row = fgetcsv($handle)) !== false) {
                $rowNumber++;
                // Skip completely empty rows
                if (empty($row) || (count($row) === 1 && trim($row[0]) === '')) continue;

                $symbol_no = trim($row[0] ?? '');
                if (empty($symbol_no)) {
                    throw new \InvalidArgumentException("Row {$rowNumber}: Symbol number is required.");
                }

                // Check for duplicate symbol numbers within the file
                if (isset($seenSymbols[$symbol_no])) {
                    throw new \InvalidArgumentException("Row {$rowNumber}: Duplicate symbol number '{$symbol_no}' detected in CSV file.");
                }
                $seenSymbols[$symbol_no] = true;

                $roll_no = trim($row[1] ?? '');
                $student_name = trim($row[2] ?? '');
                if (empty($student_name)) {
                    throw new \InvalidArgumentException("Row {$rowNumber}: Student name is required for symbol number '{$symbol_no}'.");
                }

                $section_name = trim($row[3] ?? 'GENERAL');
                $attendance = trim($row[4] ?? 'N/A');

                // Sanitize potential CSV formula injection in string fields
                $sanitizeFormula = function ($val) {
                    if (is_string($val) && strlen($val) > 0 && in_array($val[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
                        return "'" . $val;
                    }
                    return $val;
                };

                $symbol_no = $sanitizeFormula($symbol_no);
                $roll_no = $sanitizeFormula($roll_no);
                $student_name = $sanitizeFormula($student_name);
                $section_name = $sanitizeFormula($section_name);
                $attendance = $sanitizeFormula($attendance);

                // Build subjects marks list from column index 5 onwards
                $marksList = [];
                $totalGp = 0;
                $subjectCount = 0;

                for ($i = 5; $i < count($header); $i++) {
                    $subjectName = trim($header[$i]);
                    if (empty($subjectName)) continue;

                    $rawScore = isset($row[$i]) ? trim($row[$i]) : '';
                    if ($rawScore === '' || !is_numeric($rawScore)) {
                        throw new \InvalidArgumentException("Row {$rowNumber}: Invalid non-numeric mark '{$rawScore}' for subject '{$subjectName}' (Symbol: {$symbol_no}).");
                    }

                    $score = floatval($rawScore);
                    if ($score < 0 || $score > 100) {
                        throw new \InvalidArgumentException("Row {$rowNumber}: Mark ({$score}) for subject '{$subjectName}' out of range 0-100 (Symbol: {$symbol_no}).");
                    }

                    // Calculate letter grade & GP (Nepal CDC 4.0 scale)
                    $gpInfo = $this->calculateGradePoint($score);
                    $totalGp += $gpInfo['gp'];
                    $subjectCount++;

                    $marksList[] = [
                        'sn' => $subjectCount,
                        'subject' => strtoupper($subjectName),
                        'full_marks' => 100,
                        'grade' => $gpInfo['grade'],
                        'gp' => $gpInfo['gp'],
                    ];
                }

                $gpa = $subjectCount > 0 ? round($totalGp / $subjectCount, 2) : 0.00;
                $remarks = $gpa >= 1.6 ? 'ELIGIBLE FOR ADMISSION' : 'NOT QUALIFIED';

                EntranceResult::create([
                    'batch_year' => $batch_year,
                    'exam_name' => $exam_name,
                    'class_name' => $class_name,
                    'section_name' => $section_name,
                    'symbol_no' => $symbol_no,
                    'roll_no' => $roll_no,
                    'student_name' => $student_name,
                    'attendance' => $attendance,
                    'gpa' => $gpa,
                    'remarks' => $remarks,
                    'marks_json' => json_encode($marksList),
                ]);

                $importedCount++;
            }

            DB::commit();
            fclose($handle);
        } catch (\InvalidArgumentException $e) {
            DB::rollBack();
            if ($handle) fclose($handle);
            return back()->with('flash_danger', 'CSV Import Validation Error: ' . $e->getMessage());
        } catch (\Exception $e) {
            DB::rollBack();
            if ($handle) fclose($handle);
            \Log::error('CSV Entrance Result Import Failed: ' . $e->getMessage());
            return back()->with('flash_danger', 'CSV Import Failed due to an unexpected error. Please verify the CSV format and try again.');
        }

        return back()->with('flash_success', "Successfully imported {$importedCount} student entrance exam records.");
    }

    /**
     * Delete an individual Entrance Result record
     */
    public function destroy_entrance_result($id)
    {
        $result = EntranceResult::findOrFail($id);
        $result->delete();

        return back()->with('flash_success', 'Entrance result record deleted successfully.');
    }

    /**
     * Compute Nepal CDC Letter Grade and Grade Point
     */
    protected function calculateGradePoint($percentage)
    {
        if ($percentage >= 90) return ['grade' => 'A+', 'gp' => 4.0];
        if ($percentage >= 80) return ['grade' => 'A', 'gp' => 3.6];
        if ($percentage >= 70) return ['grade' => 'B+', 'gp' => 3.2];
        if ($percentage >= 60) return ['grade' => 'B', 'gp' => 2.8];
        if ($percentage >= 50) return ['grade' => 'C+', 'gp' => 2.4];
        if ($percentage >= 40) return ['grade' => 'C', 'gp' => 2.0];
        if ($percentage >= 35) return ['grade' => 'D', 'gp' => 1.6];
        return ['grade' => 'NG', 'gp' => 0.0];
    }
}
