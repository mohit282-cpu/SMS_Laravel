<?php

namespace App\Http\Controllers\SupportTeam;

use App\Helpers\Qs;
use App\Http\Controllers\Controller;
use App\Models\MyClass;
use App\Models\Section;
use App\Models\StudyMaterial;
use App\Models\StudyMaterialFile;
use App\Models\Subject;
use App\Repositories\MyClassRepo;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class StudyMaterialController extends Controller
{
    protected $my_class;

    public function __construct(MyClassRepo $my_class)
    {
        $this->middleware('auth');
        $this->my_class = $my_class;
    }

    public function index(Request $request)
    {
        if (!Qs::userIsAcademic()) {
            abort(403);
        }

        $user = Auth::user();
        $query = StudyMaterial::visibleTo($user)
            ->with(['teacher', 'my_class', 'section', 'subject', 'files'])
            ->orderBy('created_at', 'desc');

        if ($request->filled('q')) {
            $q = trim((string) $request->query('q'));
            $query->where(function ($sub) use ($q) {
                $sub->where('title', 'like', "%{$q}%")
                    ->orWhere('description', 'like', "%{$q}%");
            });
        }

        if ($request->filled('class_id')) {
            $query->where('my_class_id', $request->class_id);
        }

        if ($request->filled('subject_id')) {
            $query->where('subject_id', $request->subject_id);
        }

        $materials = $query->paginate(15)->appends($request->query());
        $classes = $this->my_class->all();

        $subjects = collect();
        $sections = collect();
        if ($user->user_type === 'teacher') {
            $subjects = Subject::with('my_class')->where('teacher_id', $user->id)->get();
            $sections = Section::with('my_class')->where('teacher_id', $user->id)->get();
        } elseif (in_array($user->user_type, ['super_admin', 'admin'])) {
            $subjects = Subject::with('my_class')->get();
            $sections = Section::with('my_class')->orderBy('name')->get();
        }

        $baseVisible = StudyMaterial::visibleTo($user);
        $total_materials = (clone $baseVisible)->count();
        $total_classes_covered = (clone $baseVisible)->distinct('my_class_id')->count('my_class_id');
        $total_subjects_covered = (clone $baseVisible)->whereNotNull('subject_id')->distinct('subject_id')->count('subject_id');

        $visibleIds = (clone $baseVisible)->pluck('id');
        $idsWithChildFiles = $visibleIds->isNotEmpty()
            ? StudyMaterialFile::whereIn('study_material_id', $visibleIds)->distinct()->pluck('study_material_id')
            : collect();
        $childFilesBytes = $visibleIds->isNotEmpty()
            ? (int) StudyMaterialFile::whereIn('study_material_id', $visibleIds)->sum('file_size')
            : 0;
        $legacyBytes = (int) StudyMaterial::visibleTo($user)
            ->when($idsWithChildFiles->isNotEmpty(), function ($q) use ($idsWithChildFiles) {
                return $q->whereNotIn('id', $idsWithChildFiles);
            })
            ->sum('file_size');
        $total_size_mb = round(($childFilesBytes + $legacyBytes) / 1048576, 2);

        return view('pages.support_team.study_materials.index', compact(
            'materials',
            'classes',
            'subjects',
            'sections',
            'total_materials',
            'total_classes_covered',
            'total_subjects_covered',
            'total_size_mb'
        ));
    }

    public function store(Request $request)
    {
        $user = Auth::user();
        if (!in_array($user->user_type, ['super_admin', 'admin', 'teacher'])) {
            abort(403, 'Unauthorized action.');
        }

        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'description' => 'nullable|string',
            'my_class_id' => 'required|exists:my_classes,id',
            'section_id' => 'nullable|exists:sections,id',
            'subject_id' => 'nullable|exists:subjects,id',
            'material_file' => 'required_without_all:material_files,photos|nullable|file|max:10240|mimes:pdf,doc,docx,ppt,pptx,xls,xlsx,txt,zip,jpg,jpeg,png,webp,gif',
            'material_files' => 'required_without_all:material_file,photos|nullable|array|max:15',
            'material_files.*' => 'file|max:10240|mimes:pdf,doc,docx,ppt,pptx,xls,xlsx,txt,zip,jpg,jpeg,png,webp,gif',
            'photos' => 'required_without_all:material_file,material_files|nullable|array|max:15',
            'photos.*' => 'image|max:10240|mimes:jpg,jpeg,png,webp,gif',
        ], [
            'material_file.required_without_all' => 'Please upload at least one study material file or photo.',
            'material_files.required_without_all' => 'Please upload at least one study material file or photo.',
            'photos.required_without_all' => 'Please upload at least one study material file or photo.',
            'material_file.mimes' => 'The file must be a document, presentation, spreadsheet, archive, or image (pdf, doc, docx, ppt, pptx, xls, xlsx, txt, zip, jpg, png, webp, gif).',
            'material_file.max' => 'The file size must not exceed 10MB.',
            'material_files.max' => 'You can upload up to 15 material files at once.',
            'material_files.*.mimes' => 'Each file must be a document, presentation, spreadsheet, archive, or image (pdf, doc, docx, ppt, pptx, xls, xlsx, txt, zip, jpg, png, webp, gif).',
            'material_files.*.max' => 'Each file size must not exceed 10MB.',
            'photos.max' => 'You can upload up to 15 photos at once.',
            'photos.*.image' => 'Each uploaded photo must be a valid image file.',
            'photos.*.mimes' => 'Each photo must be in JPG, JPEG, PNG, WEBP, or GIF format.',
            'photos.*.max' => 'Each photo must not exceed 10MB.',
        ]);

        // Validate academic relationships
        if ($request->filled('section_id')) {
            $section = Section::where('id', $request->section_id)->where('my_class_id', $request->my_class_id)->first();
            if (!$section) {
                if ($request->expectsJson()) {
                    return response()->json(['msg' => __('The selected section does not belong to the selected class.')], 422);
                }
                return back()->withInput()->with('flash_danger', __('The selected section does not belong to the selected class.'));
            }
        }

        if ($request->filled('subject_id')) {
            $subject = Subject::where('id', $request->subject_id)->where('my_class_id', $request->my_class_id)->first();
            if (!$subject) {
                if ($request->expectsJson()) {
                    return response()->json(['msg' => __('The selected subject does not belong to the selected class.')], 422);
                }
                return back()->withInput()->with('flash_danger', __('The selected subject does not belong to the selected class.'));
            }
        }

        // If teacher, strictly verify assignment to exact selected subject and/or class/section
        if ($user->user_type === 'teacher') {
            if ($request->filled('subject_id')) {
                // When subject is selected, teacher must be assigned to that exact subject in that class
                $teachesSubject = Subject::where('id', $request->subject_id)
                    ->where('my_class_id', $request->my_class_id)
                    ->where('teacher_id', $user->id)
                    ->exists();

                if (!$teachesSubject) {
                    if ($request->expectsJson()) {
                        return response()->json(['msg' => __('You are not assigned to teach the selected subject in this class.')], 422);
                    }
                    return back()->withInput()->with('flash_danger', __('You are not assigned to teach the selected subject in this class.'));
                }
            } else {
                // When no subject is selected, teacher must teach a subject or section in this class
                $teachesClass = Section::where('my_class_id', $request->my_class_id)->where('teacher_id', $user->id)->exists()
                    || Subject::where('my_class_id', $request->my_class_id)->where('teacher_id', $user->id)->exists();

                if (!$teachesClass) {
                    if ($request->expectsJson()) {
                        return response()->json(['msg' => __('You are not assigned to this class.')], 422);
                    }
                    return back()->withInput()->with('flash_danger', __('You are not assigned to this class.'));
                }
            }

            if ($request->filled('section_id')) {
                $isSectionTeacher = Section::where('id', $request->section_id)->where('teacher_id', $user->id)->exists();
                $teachesSubjectInClass = $request->filled('subject_id')
                    ? Subject::where('id', $request->subject_id)->where('teacher_id', $user->id)->exists()
                    : Subject::where('my_class_id', $request->my_class_id)->where('teacher_id', $user->id)->exists();

                if (!$isSectionTeacher && !$teachesSubjectInClass) {
                    if ($request->expectsJson()) {
                        return response()->json(['msg' => __('You are not assigned to this section.')], 422);
                    }
                    return back()->withInput()->with('flash_danger', __('You are not assigned to this section.'));
                }
            }
        }

        $incomingFiles = [];
        if ($request->hasFile('material_file')) {
            $incomingFiles[] = $request->file('material_file');
        }
        if ($request->hasFile('material_files')) {
            foreach ((array) $request->file('material_files') as $item) {
                if ($item) {
                    $incomingFiles[] = $item;
                }
            }
        }
        if ($request->hasFile('photos')) {
            foreach ((array) $request->file('photos') as $photo) {
                if ($photo) {
                    $incomingFiles[] = $photo;
                }
            }
        }

        if (empty($incomingFiles)) {
            if ($request->expectsJson()) {
                return response()->json(['msg' => __('Please upload at least one study material file or photo.')], 422);
            }
            return back()->withInput()->with('flash_danger', __('Please upload at least one study material file or photo.'));
        }

        $dangerousExtensions = ['php', 'phtml', 'phar', 'exe', 'sh', 'bat', 'cmd', 'js', 'vbs', 'ps1', 'cgi', 'pl', 'py', 'htm', 'html', 'svg'];
        $preparedFiles = [];
        $storedPaths = [];

        foreach ($incomingFiles as $index => $file) {
            $extension = strtolower((string) $file->getClientOriginalExtension());
            if (in_array($extension, $dangerousExtensions, true)) {
                $this->cleanupStoredPaths($storedPaths);
                if ($request->expectsJson()) {
                    return response()->json(['msg' => __('Executable and script files are strictly prohibited.')], 422);
                }
                return back()->withInput()->with('flash_danger', __('Executable and script files are strictly prohibited.'));
            }

            $originalName = basename($file->getClientOriginalName());
            $safeOriginalName = preg_replace('/[^a-zA-Z0-9_\-\.]/', '_', $originalName);
            if (empty($safeOriginalName) || $safeOriginalName === '.' || $safeOriginalName === '..') {
                $safeOriginalName = 'study_material_' . time() . '_' . ($index + 1) . '.' . $extension;
            }

            $storedPath = $file->store('study_materials', 'local');
            $storedPaths[] = $storedPath;

            $preparedFiles[] = [
                'file_path' => $storedPath,
                'file_name' => $safeOriginalName,
                'file_size' => (int) $file->getSize(),
                'file_type' => $extension,
                'mime_type' => $file->getClientMimeType(),
                'is_image' => StudyMaterialFile::isImageExtension($extension),
                'sort_order' => $index,
            ];
        }

        $primaryFile = $preparedFiles[0];

        try {
            $material = DB::transaction(function () use ($validated, $user, $primaryFile, $preparedFiles) {
                $material = StudyMaterial::create([
                    'title' => $validated['title'],
                    'description' => $validated['description'] ?? null,
                    'file_path' => $primaryFile['file_path'],
                    'file_name' => $primaryFile['file_name'],
                    'file_size' => $primaryFile['file_size'],
                    'file_type' => $primaryFile['file_type'],
                    'my_class_id' => $validated['my_class_id'],
                    'section_id' => $validated['section_id'] ?? null,
                    'subject_id' => $validated['subject_id'] ?? null,
                    'teacher_id' => $user->id,
                ]);

                foreach ($preparedFiles as $fileRow) {
                    $material->files()->create($fileRow);
                }

                return $material;
            });
        } catch (\Throwable $e) {
            $this->cleanupStoredPaths($storedPaths);
            if ($request->expectsJson()) {
                return response()->json(['msg' => __('An error occurred while saving the study material. Please try again.')], 500);
            }
            return back()->withInput()->with('flash_danger', __('An error occurred while saving the study material. Please try again.'));
        }

        $successMessage = count($preparedFiles) > 1
            ? __('Study material uploaded successfully with :count attachments.', ['count' => count($preparedFiles)])
            : __('Study material uploaded successfully.');

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'msg' => $successMessage,
                'id' => $material->id,
                'attachments_count' => count($preparedFiles),
            ]);
        }

        return redirect()->route('study_materials.index')->with('flash_success', $successMessage);
    }

    public function download($id, $file_id = null)
    {
        $user = Auth::user();
        if (!$user) {
            abort(403);
        }

        $material = StudyMaterial::visibleTo($user)->with('files')->find($id);
        if (!$material) {
            abort(403, __('You are not authorized to download this study material.'));
        }

        [$filePath, $fileName] = $this->resolveTargetAttachment($material, $file_id);

        $disk = Storage::disk('local');
        if ($disk->exists($filePath)) {
            return $disk->download($filePath, $fileName);
        }

        // Fallback for legacy files
        if (Storage::exists($filePath)) {
            return Storage::download($filePath, $fileName);
        }

        return back()->with('flash_danger', __('File not found on storage server.'));
    }

    public function preview($id, $file_id = null)
    {
        $user = Auth::user();
        if (!$user) {
            abort(403);
        }

        $material = StudyMaterial::visibleTo($user)->with('files')->find($id);
        if (!$material) {
            abort(403, __('You are not authorized to view this study material.'));
        }

        [$filePath, $fileName, $fileType, $mimeType] = $this->resolveTargetAttachment($material, $file_id);
        if (!StudyMaterialFile::isImageExtension($fileType)) {
            abort(404);
        }

        $safeMimeMap = [
            'jpg' => 'image/jpeg',
            'jpeg' => 'image/jpeg',
            'png' => 'image/png',
            'gif' => 'image/gif',
            'webp' => 'image/webp',
        ];
        $resolvedMime = $safeMimeMap[strtolower((string) $fileType)] ?? ($mimeType ?: 'application/octet-stream');

        $disk = Storage::disk('local');
        if ($disk->exists($filePath)) {
            return $disk->response($filePath, $fileName, [
                'Content-Type' => $resolvedMime,
                'X-Content-Type-Options' => 'nosniff',
            ]);
        }

        if (Storage::exists($filePath)) {
            return Storage::response($filePath, $fileName, [
                'Content-Type' => $resolvedMime,
                'X-Content-Type-Options' => 'nosniff',
            ]);
        }

        abort(404);
    }

    public function destroy($id)
    {
        $user = Auth::user();
        if (!$user) {
            abort(403);
        }

        $material = StudyMaterial::with('files')->findOrFail($id);

        // Allowed only for Super Admin, Admin, or the uploading teacher
        if (!Qs::userIsTeamSA() && $material->teacher_id !== $user->id) {
            abort(403, 'Unauthorized action.');
        }

        $pathsToDelete = $material->files->pluck('file_path')->filter()->all();
        if (!empty($material->file_path)) {
            $pathsToDelete[] = $material->file_path;
        }
        $pathsToDelete = array_values(array_unique($pathsToDelete));

        DB::transaction(function () use ($material, $pathsToDelete) {
            $this->cleanupStoredPaths($pathsToDelete);
            $material->delete();
        });

        if (request()->expectsJson()) {
            return response()->json(['ok' => true, 'msg' => __('Study material deleted successfully.')]);
        }

        return redirect()->route('study_materials.index')->with('flash_success', __('Study material deleted successfully.'));
    }

    private function resolveTargetAttachment(StudyMaterial $material, $fileId = null): array
    {
        if ($fileId !== null) {
            $attachment = $material->files->firstWhere('id', (int) $fileId)
                ?? $material->files()->where('id', (int) $fileId)->firstOrFail();

            return [
                $attachment->file_path,
                $attachment->file_name,
                $attachment->file_type,
                $attachment->mime_type,
            ];
        }

        $first = $material->files->first();
        if ($first) {
            return [
                $first->file_path,
                $first->file_name,
                $first->file_type,
                $first->mime_type,
            ];
        }

        return [
            $material->file_path,
            $material->file_name,
            $material->file_type,
            null,
        ];
    }

    private function cleanupStoredPaths(array $paths): void
    {
        $disk = Storage::disk('local');
        foreach ($paths as $path) {
            if (empty($path)) {
                continue;
            }
            if ($disk->exists($path)) {
                $disk->delete($path);
            } elseif (Storage::exists($path)) {
                Storage::delete($path);
            }
        }
    }
}
