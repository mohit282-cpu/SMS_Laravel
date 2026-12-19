@extends('layouts.master')
@section('page_title', __('Study Materials & E-Learning'))
@section('content')

    {{-- Executive Header --}}
    <div class="card sms-card mb-4">
        <div class="card-body p-3 p-md-4">
            <div class="d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center gap-3">
                <div class="d-flex align-items-center">
                    <div class="d-inline-flex align-items-center justify-content-center mr-3" style="width: 50px; height: 50px; border-radius: 14px; background: rgba(26, 61, 99, 0.08);">
                        <i class="icon-file-text2 icon-2x" style="color: #1A3D63;"></i>
                    </div>
                    <div>
                        <h3 class="font-weight-bold mb-1 text-dark" style="font-size: 1.35rem; letter-spacing: -0.01em;">
                            {{ __('Study Materials & E-Learning') }}
                        </h3>
                        <p class="text-muted mb-0 font-size-sm">
                            {{ __('Digital lecture notes, assignments, syllabus resources & class-scoped downloads') }}
                        </p>
                    </div>
                </div>

                <div class="d-flex flex-wrap align-items-center gap-2 mt-2 mt-md-0">
                    @if(in_array(Auth::user()->user_type, ['super_admin', 'admin', 'teacher']))
                        <button type="button" class="btn text-white btn-sm font-weight-semibold shadow-sm ml-md-2" onclick="$('#tab-upload-material-link').tab('show');" style="background: #1A3D63; border-color: #1A3D63; border-radius: 8px;">
                            <i class="icon-upload mr-1"></i>{{ __('Upload New Material') }}
                        </button>
                    @endif
                </div>
            </div>
        </div>
    </div>

    {{-- 4 Metric KPI Stat Cards --}}
    <div class="row mb-4">
        <div class="col-sm-6 col-xl-3 mb-3 mb-xl-0">
            <div class="card sms-stat-card border-0 shadow-sm h-100" style="border-radius: 12px;">
                <div class="card-body p-3">
                    <div class="d-flex align-items-center justify-content-between">
                        <div>
                            <span class="text-muted font-size-xs text-uppercase font-weight-bold tracking-wider">{{ __('Total Materials') }}</span>
                            <h3 class="font-weight-bold text-dark mb-0 mt-1">{{ number_format($total_materials ?? $materials->total()) }}</h3>
                            <span class="font-size-xs text-muted">{{ __('Available study resources') }}</span>
                        </div>
                        <div class="d-inline-flex align-items-center justify-content-center" style="width: 48px; height: 48px; border-radius: 12px; background: #EAF0F5;">
                            <i class="icon-file-text2 icon-2x" style="color: #1A3D63;"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-sm-6 col-xl-3 mb-3 mb-xl-0">
            <div class="card sms-stat-card border-0 shadow-sm h-100" style="border-radius: 12px;">
                <div class="card-body p-3">
                    <div class="d-flex align-items-center justify-content-between">
                        <div>
                            <span class="text-muted font-size-xs text-uppercase font-weight-bold tracking-wider">{{ __('Classes Covered') }}</span>
                            <h3 class="font-weight-bold text-success mb-0 mt-1">{{ number_format($total_classes_covered ?? 0) }}</h3>
                            <span class="font-size-xs text-muted">{{ __('Active class repositories') }}</span>
                        </div>
                        <div class="d-inline-flex align-items-center justify-content-center" style="width: 48px; height: 48px; border-radius: 12px; background: rgba(16, 185, 129, 0.1);">
                            <i class="icon-office icon-2x" style="color: #10b981;"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-sm-6 col-xl-3 mb-3 mb-xl-0">
            <div class="card sms-stat-card border-0 shadow-sm h-100" style="border-radius: 12px;">
                <div class="card-body p-3">
                    <div class="d-flex align-items-center justify-content-between">
                        <div>
                            <span class="text-muted font-size-xs text-uppercase font-weight-bold tracking-wider">{{ __('Subjects Covered') }}</span>
                            <h3 class="font-weight-bold text-dark mb-0 mt-1">{{ number_format($total_subjects_covered ?? 0) }}</h3>
                            <span class="font-size-xs text-muted">{{ __('Distinct subject notes') }}</span>
                        </div>
                        <div class="d-inline-flex align-items-center justify-content-center" style="width: 48px; height: 48px; border-radius: 12px; background: #EAF0F5;">
                            <i class="icon-books icon-2x" style="color: #06b6d4;"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-sm-6 col-xl-3 mb-3 mb-xl-0">
            <div class="card sms-stat-card border-0 shadow-sm h-100" style="border-radius: 12px;">
                <div class="card-body p-3">
                    <div class="d-flex align-items-center justify-content-between">
                        <div>
                            <span class="text-muted font-size-xs text-uppercase font-weight-bold tracking-wider">{{ __('Repository Size') }}</span>
                            <h3 class="font-weight-bold text-warning mb-0 mt-1">{{ number_format($total_size_mb ?? 0, 2) }} MB</h3>
                            <span class="font-size-xs text-muted">{{ __('Total stored media') }}</span>
                        </div>
                        <div class="d-inline-flex align-items-center justify-content-center" style="width: 48px; height: 48px; border-radius: 12px; background: rgba(245, 158, 11, 0.1);">
                            <i class="icon-database icon-2x" style="color: #f59e0b;"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Main Study Materials Card --}}
    <div class="card shadow-sm border-0" style="border-radius: 14px;">
        <div class="card-header d-flex align-items-center justify-content-between bg-white border-bottom py-3">
            <h5 class="card-title font-weight-bold mb-0 text-dark" style="font-size: 1.05rem;">
                <i class="icon-file-text2 mr-2" style="color: #1A3D63;"></i>{{ __('Study Materials & Lecture Notes') }}
            </h5>
            {!! Qs::getPanelOptions() !!}
        </div>

        <div class="card-body p-3 p-md-4">
            @if(in_array(Auth::user()->user_type, ['super_admin', 'admin', 'teacher']))
                <ul class="nav nav-tabs nav-tabs-highlight mb-4">
                    <li class="nav-item">
                        <a href="#all-materials" class="nav-link active font-weight-semibold" data-toggle="tab">
                            <i class="icon-list mr-1"></i> {{ __('All Study Materials') }}
                            <span class="badge badge-secondary ml-1 font-size-xs">{{ $materials->total() }}</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="#upload-material" id="tab-upload-material-link" class="nav-link font-weight-semibold" data-toggle="tab">
                            <i class="icon-upload mr-1"></i> {{ __('Upload New Material') }}
                        </a>
                    </li>
                </ul>
            @endif

            <div class="tab-content">
                <div class="tab-pane fade show active" id="all-materials">
                    {{-- Filter bar --}}
                    <form method="get" action="{{ route('study_materials.index') }}" class="mb-4 p-3 bg-light rounded border">
                        <div class="row align-items-end">
                            <div class="col-md-4 mb-2 mb-md-0">
                                <label class="font-weight-semibold font-size-xs text-uppercase text-muted">{{ __('Search Title / Description') }}</label>
                                <input type="text" name="q" value="{{ request('q') }}" class="form-control form-control-sm" placeholder="{{ __('Search materials...') }}">
                            </div>
                            <div class="col-md-3 mb-2 mb-md-0">
                                <label class="font-weight-semibold font-size-xs text-uppercase text-muted">{{ __('Class') }}</label>
                                <select name="class_id" class="form-control form-control-sm select">
                                    <option value="">{{ __('Filter by Class (All)') }}</option>
                                    @foreach($classes as $c)
                                        <option {{ request('class_id') == $c->id ? 'selected' : '' }} value="{{ $c->id }}">{{ $c->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            @if(count($subjects) > 0)
                                <div class="col-md-3 mb-2 mb-md-0">
                                    <label class="font-weight-semibold font-size-xs text-uppercase text-muted">{{ __('Subject') }}</label>
                                    <select name="subject_id" class="form-control form-control-sm select">
                                        <option value="">{{ __('All Subjects') }}</option>
                                        @foreach($subjects as $sub)
                                            <option {{ request('subject_id') == $sub->id ? 'selected' : '' }} value="{{ $sub->id }}">{{ $sub->name }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            @endif
                            <div class="col-md-2 d-flex">
                                <button type="submit" class="btn btn-primary btn-sm btn-block shadow-sm mr-1">
                                    <i class="icon-filter3 mr-1"></i>{{ __('Filter') }}
                                </button>
                                <a href="{{ route('study_materials.index') }}" class="btn btn-light btn-sm" title="{{ __('Reset') }}">
                                    <i class="icon-reset"></i>
                                </a>
                            </div>
                        </div>
                    </form>

                    <div class="table-responsive">
                        <table class="table table-striped table-hover">
                            <thead class="bg-light">
                                <tr>
                                    <th style="width: 50px;">#</th>
                                    <th>{{ __('Title & Attachments') }}</th>
                                    <th>{{ __('Class / Section') }}</th>
                                    <th>{{ __('Subject') }}</th>
                                    <th>{{ __('Uploaded By') }}</th>
                                    <th>{{ __('Format / Size') }}</th>
                                    <th>{{ __('Date') }}</th>
                                    <th class="text-center" style="min-width: 170px;">{{ __('Action') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($materials as $material)
                                    @php
                                        $attachments = $material->attachmentList();
                                        $imageAttachments = $attachments->filter(function ($att) {
                                            return (bool) $att->is_image;
                                        })->values();
                                        $totalBytes = $material->totalSizeBytes();
                                        $formattedSize = $totalBytes >= 1048576
                                            ? round($totalBytes / 1048576, 2) . ' MB'
                                            : round($totalBytes / 1024, 1) . ' KB';
                                        $primaryAttachment = $attachments->first();
                                        $primaryDownloadUrl = ($primaryAttachment && $primaryAttachment->id)
                                            ? route('study_materials.download', [$material->id, $primaryAttachment->id])
                                            : route('study_materials.download', $material->id);
                                        $filesPayload = $attachments->map(function ($att) use ($material) {
                                            $downloadUrl = $att->id
                                                ? route('study_materials.download', [$material->id, $att->id])
                                                : route('study_materials.download', $material->id);
                                            $previewUrl = $att->is_image
                                                ? ($att->id
                                                    ? route('study_materials.preview', [$material->id, $att->id])
                                                    : route('study_materials.preview', $material->id))
                                                : null;
                                            return [
                                                'name' => $att->file_name,
                                                'type' => strtoupper((string) $att->file_type),
                                                'size' => round(((int) $att->file_size) / 1024, 1) . ' KB',
                                                'is_image' => (bool) $att->is_image,
                                                'download_url' => $downloadUrl,
                                                'preview_url' => $previewUrl,
                                            ];
                                        })->values();
                                    @endphp
                                    <tr>
                                        <td>{{ $materials->firstItem() + $loop->index }}</td>
                                        <td>
                                            <div class="font-weight-semibold text-dark">{{ $material->title }}</div>
                                            @if($material->description)
                                                <div class="text-muted font-size-xs">{{ \Illuminate\Support\Str::limit($material->description, 60) }}</div>
                                            @endif

                                            @if($imageAttachments->isNotEmpty())
                                                <div class="d-flex flex-wrap align-items-center mt-2" style="gap: 6px;">
                                                    @foreach($imageAttachments->take(4) as $img)
                                                        @php
                                                            $imgPreviewUrl = $img->id
                                                                ? route('study_materials.preview', [$material->id, $img->id])
                                                                : route('study_materials.preview', $material->id);
                                                            $imgDownloadUrl = $img->id
                                                                ? route('study_materials.download', [$material->id, $img->id])
                                                                : route('study_materials.download', $material->id);
                                                        @endphp
                                                        <button type="button"
                                                                class="btn p-0 border shadow-sm overflow-hidden js-sm-photo-preview"
                                                                style="width: 42px; height: 42px; border-radius: 6px; background: #f8f9fa;"
                                                                data-preview-url="{{ $imgPreviewUrl }}"
                                                                data-download-url="{{ $imgDownloadUrl }}"
                                                                data-file-name="{{ $img->file_name }}"
                                                                title="{{ __('Preview photo: :name', ['name' => $img->file_name]) }}">
                                                            <img src="{{ $imgPreviewUrl }}"
                                                                 alt="{{ $img->file_name }}"
                                                                 loading="lazy"
                                                                 style="width: 100%; height: 100%; object-fit: cover;">
                                                        </button>
                                                    @endforeach
                                                    @if($imageAttachments->count() > 4)
                                                        <button type="button"
                                                                class="btn btn-light btn-sm font-size-xs font-weight-semibold js-sm-open-files"
                                                                style="height: 42px; border-radius: 6px;"
                                                                data-title="{{ $material->title }}"
                                                                data-files="{{ json_encode($filesPayload) }}">
                                                            +{{ $imageAttachments->count() - 4 }} {{ __('photos') }}
                                                        </button>
                                                    @endif
                                                </div>
                                            @endif

                                            @if($attachments->count() > 1)
                                                <div class="d-flex flex-wrap align-items-center mt-2" style="gap: 4px;">
                                                    @foreach($attachments->take(3) as $att)
                                                        @php
                                                            $attDownloadUrl = $att->id
                                                                ? route('study_materials.download', [$material->id, $att->id])
                                                                : route('study_materials.download', $material->id);
                                                        @endphp
                                                        <a href="{{ $attDownloadUrl }}"
                                                           class="badge badge-light border text-dark font-weight-normal text-truncate d-inline-flex align-items-center"
                                                           style="max-width: 170px; padding: 4px 8px; border-radius: 6px;"
                                                           title="{{ __('Download :name', ['name' => $att->file_name]) }}">
                                                            <i class="{{ $att->is_image ? 'icon-image2 text-info' : 'icon-file-text2 text-primary' }} mr-1"></i>
                                                            <span class="text-truncate">{{ $att->file_name }}</span>
                                                        </a>
                                                    @endforeach
                                                    @if($attachments->count() > 3)
                                                        <button type="button"
                                                                class="badge badge-secondary border-0 js-sm-open-files"
                                                                style="padding: 4px 8px; border-radius: 6px; cursor: pointer;"
                                                                data-title="{{ $material->title }}"
                                                                data-files="{{ json_encode($filesPayload) }}">
                                                            +{{ $attachments->count() - 3 }} {{ __('more') }}
                                                        </button>
                                                    @endif
                                                </div>
                                            @endif
                                        </td>
                                        <td>
                                            <span class="badge badge-primary" style="border-radius: 6px; padding: 4px 8px;">{{ $material->my_class->name ?? '-' }}</span>
                                            @if($material->section)
                                                <span class="badge badge-info" style="border-radius: 6px; padding: 4px 8px;">{{ $material->section->name }}</span>
                                            @endif
                                        </td>
                                        <td>{{ $material->subject->name ?? __('General') }}</td>
                                        <td>{{ $material->teacher->name ?? '-' }}</td>
                                        <td>
                                            @php
                                                $uniqueTypes = $attachments->pluck('file_type')->filter()->map(function ($t) {
                                                    return strtoupper($t);
                                                })->unique()->values();
                                            @endphp
                                            <div class="d-flex flex-wrap align-items-center" style="gap: 4px;">
                                                @foreach($uniqueTypes->take(3) as $typeLabel)
                                                    <span class="badge badge-dark text-uppercase">{{ $typeLabel }}</span>
                                                @endforeach
                                                @if($attachments->count() > 1)
                                                    <span class="badge badge-info">{{ $attachments->count() }} {{ __('files') }}</span>
                                                @endif
                                            </div>
                                            <div class="font-size-xs text-muted mt-1">{{ $formattedSize }}</div>
                                        </td>
                                        <td class="text-muted font-size-xs">{{ $material->created_at->format('Y-m-d') }}</td>
                                        <td class="text-center">
                                            <div class="d-inline-flex flex-wrap justify-content-center align-items-center" style="gap: 4px;">
                                                @if($attachments->count() > 1)
                                                    <button type="button"
                                                            class="btn btn-outline-primary btn-sm font-weight-semibold js-sm-open-files"
                                                            style="border-radius: 6px;"
                                                            data-title="{{ $material->title }}"
                                                            data-files="{{ json_encode($filesPayload) }}"
                                                            title="{{ __('View all attachments') }}">
                                                        <i class="icon-files-empty mr-1"></i>{{ __('Files') }} ({{ $attachments->count() }})
                                                    </button>
                                                @elseif($primaryAttachment && $primaryAttachment->is_image)
                                                    @php
                                                        $singlePreviewUrl = $primaryAttachment->id
                                                            ? route('study_materials.preview', [$material->id, $primaryAttachment->id])
                                                            : route('study_materials.preview', $material->id);
                                                    @endphp
                                                    <button type="button"
                                                            class="btn btn-outline-info btn-sm font-weight-semibold js-sm-photo-preview"
                                                            style="border-radius: 6px;"
                                                            data-preview-url="{{ $singlePreviewUrl }}"
                                                            data-download-url="{{ $primaryDownloadUrl }}"
                                                            data-file-name="{{ $primaryAttachment->file_name }}"
                                                            title="{{ __('Preview Photo') }}">
                                                        <i class="icon-eye"></i>
                                                    </button>
                                                @endif
                                                <a href="{{ $primaryDownloadUrl }}" class="btn btn-outline-success btn-sm font-weight-semibold" style="border-radius: 6px;" title="{{ __('Download') }}">
                                                    <i class="icon-download mr-1"></i>{{ __('Download') }}
                                                </a>
                                                @if(Qs::userIsSuperAdmin() || $material->teacher_id === Auth::id())
                                                    <a id="{{ $material->id }}" onclick="confirmDelete(this.id)" href="#" class="btn btn-outline-danger btn-sm" style="border-radius: 6px;" title="{{ __('Delete') }}">
                                                        <i class="icon-trash"></i>
                                                    </a>
                                                    <form method="post" id="item-delete-{{ $material->id }}" action="{{ route('study_materials.destroy', $material->id) }}" class="hidden">
                                                        @csrf
                                                        @method('delete')
                                                    </form>
                                                @endif
                                            </div>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="8" class="text-center text-muted py-5">
                                            <i class="icon-folder-open2 icon-2x mb-2 d-block text-muted"></i>
                                            <span class="font-weight-medium">{{ __('No study materials found.') }}</span>
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    <div class="mt-3 d-flex flex-wrap justify-content-between align-items-center" style="gap: 10px;">
                        <div class="text-muted font-size-sm">
                            {{ __('Showing :from to :to of :total materials', [
                                'from' => $materials->firstItem() ?? 0,
                                'to' => $materials->lastItem() ?? 0,
                                'total' => $materials->total()
                            ]) }}
                        </div>
                        <div>
                            {{ $materials->links() }}
                        </div>
                    </div>
                </div>

                @if(in_array(Auth::user()->user_type, ['super_admin', 'admin', 'teacher']))
                    <div class="tab-pane fade" id="upload-material">
                        <form id="study-material-upload-form" method="post" action="{{ route('study_materials.store') }}" enctype="multipart/form-data" class="p-2">
                            @csrf
                            <div id="study-material-upload-alert" class="alert alert-danger d-none" role="alert"></div>
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="form-group mb-3">
                                        <label class="font-weight-semibold text-dark">{{ __('Material Title') }} <span class="text-danger">*</span></label>
                                        <input type="text" name="title" class="form-control" required value="{{ old('title') }}" placeholder="{{ __('e.g. Chapter 4 Thermodynamics Notes') }}">
                                    </div>

                                    <div class="row">
                                        <div class="col-md-6 mb-3">
                                            <label class="font-weight-semibold text-dark">{{ __('Class') }} <span class="text-danger">*</span></label>
                                            <select name="my_class_id" class="form-control select" required>
                                                <option value="">{{ __('Select Class') }}</option>
                                                @foreach($classes as $c)
                                                    <option {{ old('my_class_id') == $c->id ? 'selected' : '' }} value="{{ $c->id }}">{{ $c->name }}</option>
                                                @endforeach
                                            </select>
                                        </div>

                                        <div class="col-md-6 mb-3">
                                            <label class="font-weight-semibold text-dark">{{ __('Section (Optional)') }}</label>
                                            <select name="section_id" class="form-control select">
                                                <option value="">{{ __('All Sections') }}</option>
                                                @if(isset($sections))
                                                    @foreach($sections as $sec)
                                                        <option {{ old('section_id') == $sec->id ? 'selected' : '' }} value="{{ $sec->id }}">
                                                            {{ $sec->name }} ({{ $sec->my_class->name ?? '' }})
                                                        </option>
                                                    @endforeach
                                                @endif
                                            </select>
                                        </div>
                                    </div>

                                    <div class="form-group mb-3">
                                        <label class="font-weight-semibold text-dark">{{ __('Subject (Optional)') }}</label>
                                        <select name="subject_id" class="form-control select">
                                            <option value="">{{ __('All / General Subject') }}</option>
                                            @foreach($subjects as $sub)
                                                <option {{ old('subject_id') == $sub->id ? 'selected' : '' }} value="{{ $sub->id }}">{{ $sub->name }} ({{ $sub->my_class->name ?? '' }})</option>
                                            @endforeach
                                        </select>
                                    </div>
                                </div>

                                <div class="col-md-6">
                                    <div class="form-group mb-3">
                                        <label class="font-weight-semibold text-dark">{{ __('Files Upload (Multiple Allowed)') }} <span class="text-danger">*</span></label>
                                        <input type="file"
                                               id="study_material_files"
                                               name="material_files[]"
                                               class="form-control p-1 h-auto"
                                               multiple
                                               accept=".pdf,.doc,.docx,.ppt,.pptx,.xls,.xlsx,.txt,.zip,.png,.jpg,.jpeg,.webp,.gif">
                                        <small class="form-text text-muted">{{ __('Select one or multiple documents/files (PDF, DOC, PPT, XLS, ZIP, TXT, Images). Max 10MB each, up to 15 files.') }}</small>
                                        <div id="selected-files-list" class="d-flex flex-wrap mt-2" style="gap: 6px;"></div>
                                    </div>

                                    <div class="form-group mb-3">
                                        <label class="font-weight-semibold text-dark">{{ __('Photos Upload (Multiple Allowed)') }}</label>
                                        <input type="file"
                                               id="study_material_photos"
                                               name="photos[]"
                                               class="form-control p-1 h-auto"
                                               multiple
                                               accept=".jpg,.jpeg,.png,.webp,.gif,image/*">
                                        <small class="form-text text-muted">{{ __('Optional or photo-only upload: whiteboard notes, diagrams, textbook pages (JPG, PNG, WEBP, GIF). Max 10MB each, up to 15 photos.') }}</small>
                                        <div id="selected-photos-preview" class="d-flex flex-wrap mt-2" style="gap: 8px;"></div>
                                    </div>

                                    <div class="form-group mb-3">
                                        <label class="font-weight-semibold text-dark">{{ __('Description / Instructions') }}</label>
                                        <textarea name="description" rows="4" class="form-control" placeholder="{{ __('Optional reading instructions or summary') }}">{{ old('description') }}</textarea>
                                    </div>

                                    <div class="text-right border-top pt-3">
                                        <button type="submit" class="btn text-white px-4 font-weight-semibold shadow-sm" style="background: #1A3D63; border-color: #1A3D63; border-radius: 8px;">
                                            <i class="icon-upload mr-2"></i>{{ __('Upload Material') }}
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </form>
                    </div>
                @endif
            </div>
        </div>
    </div>

    {{-- Photo Preview Lightbox Modal --}}
    <div class="modal fade" id="studyMaterialPhotoModal" tabindex="-1" role="dialog" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered" role="document">
            <div class="modal-content" style="border-radius: 12px; overflow: hidden;">
                <div class="modal-header bg-light">
                    <h5 class="modal-title font-weight-semibold text-dark text-truncate" id="sm-photo-modal-title">{{ __('Photo Preview') }}</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="{{ __('Close') }}">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body text-center bg-dark p-2 p-md-3">
                    <img id="sm-photo-modal-img" src="data:image/gif;base64,R0lGODlhAQABAIAAAAAAAP///yH5BAEAAAAALAAAAAABAAEAAAIBRAA7" alt="" class="img-fluid rounded" style="max-height: 75vh; object-fit: contain;">
                </div>
                <div class="modal-footer justify-content-between">
                    <button type="button" class="btn btn-light btn-sm" data-dismiss="modal">{{ __('Close') }}</button>
                    <a id="sm-photo-modal-download" href="#" class="btn btn-success btn-sm font-weight-semibold">
                        <i class="icon-download mr-1"></i>{{ __('Download Photo') }}
                    </a>
                </div>
            </div>
        </div>
    </div>

    {{-- Multi-Attachment List Modal --}}
    <div class="modal fade" id="studyMaterialFilesModal" tabindex="-1" role="dialog" aria-hidden="true">
        <div class="modal-dialog modal-md modal-dialog-centered" role="document">
            <div class="modal-content" style="border-radius: 12px; overflow: hidden;">
                <div class="modal-header bg-light">
                    <h5 class="modal-title font-weight-semibold text-dark text-truncate" id="sm-files-modal-title">{{ __('Attachments') }}</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="{{ __('Close') }}">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body p-0">
                    <div id="sm-files-modal-body" class="list-group list-group-flush"></div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light btn-sm" data-dismiss="modal">{{ __('Close') }}</button>
                </div>
            </div>
        </div>
    </div>

@endsection

@section('scripts')
<script>
    (function ($) {
        'use strict';

        function formatFileSize(bytes) {
            if (!bytes) return '0 KB';
            return bytes >= 1048576
                ? (bytes / 1048576).toFixed(2) + ' MB'
                : (bytes / 1024).toFixed(1) + ' KB';
        }

        function openPhotoModal(previewUrl, downloadUrl, fileName) {
            $('#sm-photo-modal-title').text(fileName || '{{ __('Photo Preview') }}');
            $('#sm-photo-modal-img').attr('src', previewUrl).attr('alt', fileName || '');
            $('#sm-photo-modal-download').attr('href', downloadUrl || '#');
            $('#studyMaterialPhotoModal').modal('show');
        }

        $('#study_material_files').on('change', function () {
            var $list = $('#selected-files-list').empty();
            var files = this.files || [];
            $.each(files, function (_, file) {
                var $badge = $('<span>', {
                    'class': 'badge badge-light border text-dark font-weight-normal d-inline-flex align-items-center',
                    'style': 'padding: 5px 8px; border-radius: 6px; max-width: 100%;'
                });
                $badge.append($('<i>', { 'class': 'icon-file-text2 text-primary mr-1' }));
                $badge.append($('<span>', { 'class': 'text-truncate', 'style': 'max-width: 180px;' }).text(file.name));
                $badge.append($('<small>', { 'class': 'text-muted ml-1' }).text('(' + formatFileSize(file.size) + ')'));
                $list.append($badge);
            });
            $('#study-material-upload-alert').addClass('d-none').text('');
        });

        $('#study_material_photos').on('change', function () {
            var $preview = $('#selected-photos-preview').empty();
            var files = this.files || [];
            $.each(files, function (_, file) {
                var $card = $('<div>', {
                    'class': 'border rounded p-1 bg-light text-center',
                    'style': 'width: 84px;'
                });
                var $img = $('<img>', {
                    'style': 'width: 74px; height: 60px; object-fit: cover; border-radius: 4px;',
                    'alt': file.name
                });
                var objectUrl = window.URL && window.URL.createObjectURL ? window.URL.createObjectURL(file) : '';
                if (objectUrl) {
                    $img.attr('src', objectUrl).on('load', function () {
                        window.URL.revokeObjectURL(objectUrl);
                    });
                }
                $card.append($img);
                $card.append($('<div>', { 'class': 'font-size-xs text-truncate mt-1 text-dark' }).text(file.name));
                $preview.append($card);
            });
            $('#study-material-upload-alert').addClass('d-none').text('');
        });

        $('#study-material-upload-form').on('submit', function (e) {
            var filesInput = document.getElementById('study_material_files');
            var photosInput = document.getElementById('study_material_photos');
            var totalSelected = (filesInput && filesInput.files ? filesInput.files.length : 0)
                + (photosInput && photosInput.files ? photosInput.files.length : 0);

            if (totalSelected === 0) {
                e.preventDefault();
                $('#study-material-upload-alert')
                    .removeClass('d-none')
                    .text('{{ __('Please select at least one file or photo to upload.') }}');
            }
        });

        $(document).on('click', '.js-sm-photo-preview', function () {
            var $btn = $(this);
            openPhotoModal(
                $btn.data('preview-url'),
                $btn.data('download-url'),
                $btn.data('file-name')
            );
        });

        $(document).on('click', '.js-sm-open-files', function () {
            var $btn = $(this);
            var title = $btn.data('title') || '{{ __('Attachments') }}';
            var files = $btn.data('files') || [];
            var $body = $('#sm-files-modal-body').empty();
            $('#sm-files-modal-title').text(title);

            $.each(files, function (_, file) {
                var $row = $('<div>', { 'class': 'list-group-item d-flex justify-content-between align-items-center flex-wrap', 'style': 'gap: 8px;' });
                var $left = $('<div>', { 'class': 'd-flex align-items-center overflow-hidden', 'style': 'min-width: 0; flex: 1 1 auto;' });
                if (file.is_image && file.preview_url) {
                    $left.append($('<img>', {
                        'src': file.preview_url,
                        'alt': file.name,
                        'class': 'mr-2 rounded border',
                        'style': 'width: 38px; height: 38px; object-fit: cover; flex-shrink: 0;'
                    }));
                } else {
                    $left.append($('<i>', { 'class': 'icon-file-text2 icon-lg text-primary mr-2' }));
                }
                var $meta = $('<div>', { 'class': 'overflow-hidden' });
                $meta.append($('<div>', { 'class': 'font-weight-semibold text-dark text-truncate' }).text(file.name));
                $meta.append($('<small>', { 'class': 'text-muted' }).text((file.type || '') + ' • ' + (file.size || '')));
                $left.append($meta);

                var $actions = $('<div>', { 'class': 'd-flex align-items-center', 'style': 'gap: 6px;' });
                if (file.is_image && file.preview_url) {
                    var $previewBtn = $('<button>', {
                        'type': 'button',
                        'class': 'btn btn-outline-info btn-sm'
                    }).html('<i class="icon-eye mr-1"></i>{{ __('Preview') }}').on('click', function () {
                        $('#studyMaterialFilesModal').modal('hide');
                        openPhotoModal(file.preview_url, file.download_url, file.name);
                    });
                    $actions.append($previewBtn);
                }
                $actions.append($('<a>', {
                    'href': file.download_url,
                    'class': 'btn btn-outline-success btn-sm'
                }).html('<i class="icon-download mr-1"></i>{{ __('Download') }}'));

                $row.append($left).append($actions);
                $body.append($row);
            });

            $('#studyMaterialFilesModal').modal('show');
        });

        $('#studyMaterialPhotoModal, #studyMaterialFilesModal').on('hide.bs.modal', function () {
            if (document.activeElement && this.contains(document.activeElement)) {
                document.activeElement.blur();
            }
        });
    })(jQuery);
</script>
@endsection
