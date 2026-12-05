@extends('layouts.master')
@section('page_title', 'Manage Classes')
@section('content')

    {{-- Executive Header --}}
    <div class="card sms-card mb-4">
        <div class="card-body p-3 p-md-4">
            <div class="d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center gap-3">
                <div class="d-flex align-items-center">
                    <div class="d-inline-flex align-items-center justify-content-center mr-3" style="width: 50px; height: 50px; border-radius: 14px; background: rgba(26, 61, 99, 0.08);">
                        <i class="icon-windows2 icon-2x" style="color: #1A3D63;"></i>
                    </div>
                    <div>
                        <h3 class="font-weight-bold mb-1 text-dark" style="font-size: 1.35rem; letter-spacing: -0.01em;">
                            {{ __('Manage Classes') }}
                        </h3>
                        <p class="text-muted mb-0 font-size-sm">
                            {{ __('Academic grade levels, section allocations & student distribution') }}
                        </p>
                    </div>
                </div>

                <div class="d-flex flex-wrap align-items-center gap-2 mt-2 mt-md-0">
                    <a href="{{ route('sections.index') }}" class="btn btn-outline-primary btn-sm font-weight-semibold shadow-sm ml-md-2" style="border-radius: 8px;">
                        <i class="icon-grid6 mr-1"></i>{{ __('Manage Sections') }}
                    </a>
                    <button type="button" class="btn btn-primary btn-sm font-weight-semibold shadow-sm ml-1" onclick="$('#tab-new-class-link').tab('show');" style="border-radius: 8px;">
                        <i class="icon-plus2 mr-1"></i>{{ __('Create New Class') }}
                    </button>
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
                            <span class="text-muted font-size-xs text-uppercase font-weight-bold tracking-wider">{{ __('Total Classes') }}</span>
                            <h3 class="font-weight-bold text-dark mb-0 mt-1">{{ number_format($total_classes ?? $my_classes->count()) }}</h3>
                            <span class="font-size-xs text-muted">{{ __('Configured grades') }}</span>
                        </div>
                        <div class="d-inline-flex align-items-center justify-content-center" style="width: 48px; height: 48px; border-radius: 12px; background: #EAF0F5;">
                            <i class="icon-windows2 icon-2x" style="color: #1A3D63;"></i>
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
                            <span class="text-muted font-size-xs text-uppercase font-weight-bold tracking-wider">{{ __('Total Sections') }}</span>
                            <h3 class="font-weight-bold text-success mb-0 mt-1">{{ number_format($total_sections ?? 0) }}</h3>
                            <span class="font-size-xs text-muted">{{ __('Classroom cohorts') }}</span>
                        </div>
                        <div class="d-inline-flex align-items-center justify-content-center" style="width: 48px; height: 48px; border-radius: 12px; background: rgba(16, 185, 129, 0.1);">
                            <i class="icon-grid6 icon-2x text-success"></i>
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
                            <span class="text-muted font-size-xs text-uppercase font-weight-bold tracking-wider">{{ __('Enrolled Students') }}</span>
                            <h3 class="font-weight-bold text-dark mb-0 mt-1">{{ number_format($total_students ?? 0) }}</h3>
                            <span class="font-size-xs text-muted">{{ __('Across all grades') }}</span>
                        </div>
                        <div class="d-inline-flex align-items-center justify-content-center" style="width: 48px; height: 48px; border-radius: 12px; background: #EAF0F5;">
                            <i class="icon-users4 icon-2x" style="color: #06b6d4;"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-sm-6 col-xl-3">
            <div class="card sms-stat-card border-0 shadow-sm h-100" style="border-radius: 12px; cursor: pointer;" onclick="$('#tab-class-types-link').tab('show');">
                <div class="card-body p-3">
                    <div class="d-flex align-items-center justify-content-between">
                        <div>
                            <span class="text-muted font-size-xs text-uppercase font-weight-bold tracking-wider">{{ __('Class Levels') }}</span>
                            <h3 id="kpi-class-types-count" class="font-weight-bold text-warning mb-0 mt-1">{{ number_format($total_class_types ?? count($class_types)) }}</h3>
                            <span class="font-size-xs text-muted">{{ __('Education tiers') }}</span>
                        </div>
                        <div class="d-inline-flex align-items-center justify-content-center" style="width: 48px; height: 48px; border-radius: 12px; background: rgba(245, 158, 11, 0.1);">
                            <i class="icon-tree7 icon-2x text-warning"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Main Tabbed Container --}}
    <div class="card sms-card border-0 shadow-sm" style="border-radius: 16px;">
        <div class="card-header bg-white border-bottom p-0" style="border-top-left-radius: 16px; border-top-right-radius: 16px;">
            <ul class="nav nav-tabs nav-tabs-bottom mb-0 border-0 px-3 pt-2 flex-nowrap" style="overflow-x: auto; overflow-y: hidden; -webkit-overflow-scrolling: touch;">
                <li class="nav-item flex-shrink-0">
                    <a href="#all-classes" id="tab-all-classes-link" class="nav-link active font-weight-semibold" data-toggle="tab">
                        <i class="icon-windows2 mr-1"></i> {{ __('Manage Classes') }}
                        <span class="badge badge-primary badge-pill ml-1">{{ $my_classes->count() }}</span>
                    </a>
                </li>
                <li class="nav-item flex-shrink-0">
                    <a href="#new-class" id="tab-new-class-link" class="nav-link font-weight-semibold" data-toggle="tab">
                        <i class="icon-plus2 mr-1"></i> {{ __('Create New Class') }}
                    </a>
                </li>
                <li class="nav-item flex-shrink-0">
                    <a href="#class-types" id="tab-class-types-link" class="nav-link font-weight-semibold" data-toggle="tab">
                        <i class="icon-tree7 mr-1"></i> {{ __('Class Levels / Types') }}
                        <span id="tab-class-types-count" class="badge badge-warning badge-pill ml-1">{{ $class_types->count() }}</span>
                    </a>
                </li>
            </ul>
        </div>

        <div class="card-body p-3 p-md-4">
            <div class="tab-content">
                {{-- TAB 1: Class Directory Table --}}
                <div class="tab-pane fade show active" id="all-classes">
                    <div class="table-responsive">
                        <table class="table table-hover table-striped datatable-button-html5-columns">
                            <thead class="thead-light">
                            <tr>
                                <th style="width: 50px;">#</th>
                                <th>{{ __('Class Name') }}</th>
                                <th style="width: 120px;">{{ __('Class Code') }}</th>
                                <th>{{ __('Class Level') }}</th>
                                <th>{{ __('Sections') }}</th>
                                <th>{{ __('Enrolled Students') }}</th>
                                <th class="text-center" style="width: 120px;">{{ __('Action') }}</th>
                            </tr>
                            </thead>
                            <tbody>
                            @forelse($my_classes as $c)
                                <tr>
                                    <td>{{ $loop->iteration }}</td>
                                    <td>
                                        <div class="d-flex align-items-center">
                                            <div class="d-inline-flex align-items-center justify-content-center mr-2 text-primary bg-light rounded" style="width: 32px; height: 32px;">
                                                <i class="icon-windows2"></i>
                                            </div>
                                            <span class="font-weight-bold text-dark font-size-sm">{{ $c->name }}</span>
                                        </div>
                                    </td>
                                    <td>
                                        <span class="badge badge-light border text-primary font-weight-bold py-1 px-2" style="border-radius: 6px; font-family: monospace;">
                                            {{ $c->code ?: '—' }}
                                        </span>
                                    </td>
                                    <td>
                                        <span class="badge badge-light border text-dark font-weight-semibold py-1 px-2" style="border-radius: 6px;">
                                            {{ $c->class_type->name ?? '—' }}
                                        </span>
                                    </td>
                                    <td>
                                        @if(isset($c->sections) && $c->sections->isNotEmpty())
                                            <div class="d-flex flex-wrap gap-1">
                                                @foreach($c->sections as $sec)
                                                    <span class="badge badge-primary py-1 px-2 mr-1 mb-1 font-weight-semibold" style="border-radius: 4px;" title="{{ __('Section :name', ['name' => $sec->name]) }}">
                                                        {{ $sec->name }}
                                                    </span>
                                                @endforeach
                                            </div>
                                        @else
                                            <span class="text-muted font-italic font-size-xs">{{ __('No sections') }}</span>
                                        @endif
                                    </td>
                                    <td>
                                        <a href="{{ route('students.list', $c->id) }}" class="badge badge-light border py-1 px-2 font-weight-semibold text-dark" title="{{ __('View Enrolled Students') }}">
                                            <i class="icon-user mr-1 text-primary"></i>
                                            {{ number_format($c->student_record_count ?? ($c->student_record ? $c->student_record->count() : 0)) }} {{ __('Students') }}
                                        </a>
                                    </td>
                                    <td class="text-center">
                                        <div class="list-icons">
                                            <div class="dropdown">
                                                <a href="#" class="list-icons-item" data-toggle="dropdown" aria-expanded="false">
                                                    <i class="icon-menu9"></i>
                                                </a>

                                                <div class="dropdown-menu dropdown-menu-right shadow-sm">
                                                    @if(Qs::userIsTeamSA())
                                                        <a href="{{ route('classes.edit', $c->id) }}" class="dropdown-item">
                                                            <i class="icon-pencil text-primary"></i> {{ __('Edit Class') }}
                                                        </a>
                                                    @endif

                                                    <a href="{{ route('students.list', $c->id) }}" class="dropdown-item">
                                                        <i class="icon-users text-info"></i> {{ __('View Students') }}
                                                    </a>

                                                    <a href="{{ route('sections.index') }}" class="dropdown-item">
                                                        <i class="icon-grid6 text-success"></i> {{ __('Manage Sections') }}
                                                    </a>

                                                    @if(Qs::userIsSuperAdmin())
                                                        <div class="dropdown-divider"></div>
                                                        <a id="{{ $c->id }}" onclick="confirmDelete(this.id)" href="#" class="dropdown-item text-danger">
                                                            <i class="icon-trash"></i> {{ __('Delete Class') }}
                                                        </a>
                                                        <form method="post" id="item-delete-{{ $c->id }}" action="{{ route('classes.destroy', $c->id) }}" class="hidden">
                                                            @csrf
                                                            @method('delete')
                                                        </form>
                                                    @endif
                                                </div>
                                            </div>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="text-center py-5 text-muted">
                                        <div class="d-flex flex-column align-items-center">
                                            <i class="icon-windows2 icon-3x text-muted mb-2"></i>
                                            <h6 class="font-weight-bold text-dark">{{ __('No Classes Found') }}</h6>
                                            <p class="font-size-sm mb-3 text-muted">{{ __('Create your first academic class to get started.') }}</p>
                                            <button type="button" class="btn btn-primary btn-sm" onclick="$('#tab-new-class-link').tab('show');">
                                                <i class="icon-plus2 mr-1"></i>{{ __('Create New Class') }}
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>

                {{-- TAB 2: Create New Class Form --}}
                <div class="tab-pane fade" id="new-class">
                    <div class="row justify-content-center">
                        <div class="col-lg-8">
                            <div class="alert alert-info border-0 shadow-sm mb-4" style="border-radius: 12px;">
                                <div class="d-flex align-items-center">
                                    <i class="icon-info22 icon-2x text-info mr-3"></i>
                                    <div>
                                        <h6 class="font-weight-bold mb-1 text-dark">{{ __('Automatic Section Provisioning') }}</h6>
                                        <p class="mb-0 font-size-sm text-dark">
                                            {{ __('When a class is created, default Section "A" will be provisioned automatically. You can add more sections or assign class teachers at') }}
                                            <a href="{{ route('sections.index') }}" class="font-weight-bold text-primary">{{ __('Manage Sections') }}</a>.
                                        </p>
                                    </div>
                                </div>
                            </div>

                            <div class="card border shadow-none" style="border-radius: 14px;">
                                <div class="card-header bg-light py-3" style="border-top-left-radius: 14px; border-top-right-radius: 14px;">
                                    <h5 class="font-weight-bold mb-0 text-dark">
                                        <i class="icon-plus2 mr-2" style="color: #1A3D63;"></i>{{ __('Register New Academic Class') }}
                                    </h5>
                                    <span class="text-muted font-size-xs">{{ __('Provide class grade title and assign appropriate educational level.') }}</span>
                                </div>

                                <div class="card-body p-4">
                                    <form class="ajax-store" method="post" action="{{ route('classes.store') }}">
                                        @csrf
                                        <div class="form-group mb-3">
                                            <label class="font-weight-semibold">{{ __('Class Name') }}: <span class="text-danger">*</span></label>
                                            <input name="name" value="{{ old('name') }}" required type="text" class="form-control" placeholder="{{ __('e.g. Class 1, Grade 10, Nursery') }}">
                                            <span class="form-text text-muted font-size-xs">{{ __('The official academic label displayed across marksheets, report cards, and fee receipts.') }}</span>
                                        </div>

                                        <div class="form-group mb-3">
                                            <label class="font-weight-semibold">{{ __('Class / Department Code') }}:</label>
                                            <input name="code" value="{{ old('code') }}" maxlength="20" type="text" class="form-control" placeholder="{{ __('e.g. 700 (auto-assigned if left blank)') }}">
                                            <span class="form-text text-muted font-size-xs">{{ __('Used in auto-generated Student IDs (e.g. 8170028 = Year 81 + Code 700 + Roll 28).') }}</span>
                                        </div>

                                        <div class="form-group mb-4">
                                            <div class="d-flex flex-column flex-sm-row justify-content-between align-items-start align-items-sm-center mb-2" style="gap: 0.5rem;">
                                                <label for="class_type_id" class="font-weight-semibold mb-0">{{ __('Class Level / Type') }}: <span class="text-danger">*</span></label>
                                                <div class="d-flex flex-wrap align-items-center" style="gap: 0.4rem;">
                                                    <button type="button" class="btn btn-outline-primary btn-sm font-weight-semibold" onclick="ClassTypeManager.openCreate()" style="border-radius: 8px;">
                                                        <i class="icon-plus2 mr-1"></i>{{ __('Add Level') }}
                                                    </button>
                                                    <button type="button" class="btn btn-outline-secondary btn-sm font-weight-semibold" onclick="ClassTypeManager.editSelected()" style="border-radius: 8px;">
                                                        <i class="icon-pencil mr-1"></i>{{ __('Edit Selected') }}
                                                    </button>
                                                    <button type="button" class="btn btn-light border btn-sm font-weight-semibold" onclick="$('#tab-class-types-link').tab('show');" style="border-radius: 8px;">
                                                        <i class="icon-cog3 mr-1"></i>{{ __('Manage All') }}
                                                    </button>
                                                </div>
                                            </div>
                                            <select required data-placeholder="{{ __('Select Class Type') }}" class="form-control select" name="class_type_id" id="class_type_id">
                                                @foreach($class_types as $ct)
                                                    <option {{ old('class_type_id') == $ct->id ? 'selected' : '' }} value="{{ $ct->id }}" data-code="{{ $ct->code }}">{{ $ct->name }}</option>
                                                @endforeach
                                            </select>
                                            <span class="form-text text-muted font-size-xs">{{ __('Associates the class with an education tier (e.g. Primary, Secondary). Add, edit, or remove levels anytime.') }}</span>
                                        </div>

                                        <div class="text-right">
                                            <button id="ajax-btn" type="submit" class="btn btn-primary font-weight-semibold px-4 py-2 shadow-sm w-100 w-sm-auto" style="border-radius: 8px;">
                                                <i class="icon-paperplane mr-1"></i>{{ __('Create Class') }}
                                            </button>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- TAB 3: Manage Class Levels / Types --}}
                <div class="tab-pane fade" id="class-types">
                    <div class="d-flex flex-column flex-sm-row justify-content-between align-items-start align-items-sm-center mb-3" style="gap: 0.75rem;">
                        <div>
                            <h5 class="font-weight-bold mb-1 text-dark">{{ __('Manage Class Levels / Types') }}</h5>
                            <p class="text-muted font-size-sm mb-0">{{ __('Add, rename, or remove education tiers used across classes and grading scales.') }}</p>
                        </div>
                        <button type="button" class="btn btn-primary btn-sm font-weight-semibold shadow-sm w-100 w-sm-auto" onclick="ClassTypeManager.openCreate()" style="border-radius: 8px;">
                            <i class="icon-plus2 mr-1"></i>{{ __('Add New Level') }}
                        </button>
                    </div>

                    <div id="class-types-alert" class="alert border-0 mb-3" style="display: none; border-radius: 10px;"></div>

                    {{-- Desktop Table --}}
                    <div class="table-responsive d-none d-md-block">
                        <table class="table table-hover table-striped mb-0">
                            <thead class="thead-light">
                            <tr>
                                <th style="width: 55px;">#</th>
                                <th>{{ __('Level Name') }}</th>
                                <th>{{ __('Code') }}</th>
                                <th>{{ __('Assigned Classes') }}</th>
                                <th>{{ __('Grading Scales') }}</th>
                                <th class="text-right" style="width: 170px;">{{ __('Actions') }}</th>
                            </tr>
                            </thead>
                            <tbody id="class-types-table-body">
                            @foreach($class_types as $ct)
                                <tr data-ct-id="{{ $ct->id }}">
                                    <td>{{ $loop->iteration }}</td>
                                    <td class="font-weight-bold text-dark ct-name">{{ $ct->name }}</td>
                                    <td><span class="badge badge-light border ct-code">{{ $ct->code }}</span></td>
                                    <td><span class="badge badge-primary badge-pill">{{ $ct->classes_count ?? 0 }}</span></td>
                                    <td><span class="badge badge-info badge-pill">{{ $ct->grades_count ?? 0 }}</span></td>
                                    <td class="text-right">
                                        <button type="button" class="btn btn-outline-primary btn-xs mr-1" onclick="ClassTypeManager.openEdit({{ $ct->id }})">
                                            <i class="icon-pencil"></i> {{ __('Edit') }}
                                        </button>
                                        <button type="button" class="btn btn-outline-danger btn-xs" onclick="ClassTypeManager.remove({{ $ct->id }})">
                                            <i class="icon-trash"></i> {{ __('Remove') }}
                                        </button>
                                    </td>
                                </tr>
                            @endforeach
                            </tbody>
                        </table>
                    </div>

                    {{-- Mobile Card List --}}
                    <div id="class-types-mobile-list" class="d-md-none">
                        @foreach($class_types as $ct)
                            <div class="card border shadow-none mb-2" data-ct-id="{{ $ct->id }}" style="border-radius: 12px;">
                                <div class="card-body p-3">
                                    <div class="d-flex justify-content-between align-items-start mb-2">
                                        <div>
                                            <div class="font-weight-bold text-dark ct-name" style="font-size: 1rem;">{{ $ct->name }}</div>
                                            <div class="mt-1">
                                                <span class="badge badge-light border ct-code mr-1">{{ $ct->code }}</span>
                                                <span class="badge badge-primary badge-pill mr-1">{{ $ct->classes_count ?? 0 }} {{ __('Classes') }}</span>
                                                <span class="badge badge-info badge-pill">{{ $ct->grades_count ?? 0 }} {{ __('Grades') }}</span>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="d-flex" style="gap: 0.5rem;">
                                        <button type="button" class="btn btn-outline-primary btn-sm flex-fill font-weight-semibold" onclick="ClassTypeManager.openEdit({{ $ct->id }})" style="border-radius: 8px;">
                                            <i class="icon-pencil mr-1"></i>{{ __('Edit') }}
                                        </button>
                                        <button type="button" class="btn btn-outline-danger btn-sm flex-fill font-weight-semibold" onclick="ClassTypeManager.remove({{ $ct->id }})" style="border-radius: 8px;">
                                            <i class="icon-trash mr-1"></i>{{ __('Remove') }}
                                        </button>
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Add / Edit Class Level Modal --}}
    <div id="classTypeModal" class="modal fade" tabindex="-1" role="dialog" aria-labelledby="classTypeModalTitle" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered" role="document">
            <div class="modal-content" style="border-radius: 14px; overflow: hidden;">
                <div class="modal-header bg-white border-bottom py-3">
                    <h5 class="modal-title font-weight-bold text-dark" id="classTypeModalTitle">{{ __('Add Class Level / Type') }}</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="{{ __('Close') }}">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <form id="classTypeForm">
                    <div class="modal-body p-3 p-sm-4">
                        <div id="class-type-modal-error" class="alert alert-danger border-0 mb-3" style="display: none; border-radius: 8px;"></div>
                        <input type="hidden" id="ct_edit_id" value="">

                        <div class="form-group mb-3">
                            <label for="ct_name" class="font-weight-semibold">{{ __('Level / Type Name') }}: <span class="text-danger">*</span></label>
                            <input type="text" id="ct_name" name="name" class="form-control" required maxlength="100" placeholder="{{ __('e.g. Higher Secondary, Montessori, Diploma') }}">
                        </div>

                        <div class="form-group mb-0">
                            <label for="ct_code" class="font-weight-semibold">{{ __('Short Code') }}:</label>
                            <input type="text" id="ct_code" name="code" class="form-control text-uppercase" maxlength="20" placeholder="{{ __('e.g. HS (auto-generated if left blank)') }}">
                            <span class="form-text text-muted font-size-xs">{{ __('Used as a short identifier in grading & reports.') }}</span>
                        </div>
                    </div>
                    <div class="modal-footer bg-light border-top py-2 px-3 px-sm-4 d-flex flex-column-reverse flex-sm-row justify-content-end" style="gap: 0.5rem;">
                        <button type="button" class="btn btn-light border font-weight-semibold w-100 w-sm-auto m-0" data-dismiss="modal" style="border-radius: 8px;">{{ __('Cancel') }}</button>
                        <button type="submit" id="ct_save_btn" class="btn btn-primary font-weight-semibold px-4 w-100 w-sm-auto m-0" style="border-radius: 8px;">
                            <i class="icon-checkmark4 mr-1"></i>{{ __('Save Level') }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

@endsection

@section('scripts')
<script>
    window.ClassTypeManager = (function () {
        var csrfToken = '{{ csrf_token() }}';
        var storeUrl = '{{ route('class_types.store') }}';
        var updateUrlTemplate = '{{ route('class_types.update', ':id') }}';
        var destroyUrlTemplate = '{{ route('class_types.destroy', ':id') }}';

        @php
            $classTypePayload = $class_types->map(function ($ct) {
                return [
                    'id' => $ct->id,
                    'name' => $ct->name,
                    'code' => $ct->code,
                    'classes_count' => $ct->classes_count ?? 0,
                    'grades_count' => $ct->grades_count ?? 0,
                ];
            })->values()->all();
        @endphp
        var items = @json($classTypePayload);

        function esc(str) {
            return String(str || '').replace(/[&<>"']/g, function (m) {
                return ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[m];
            });
        }

        function notify(type, msg) {
            if (typeof PNotify !== 'undefined') {
                new PNotify({ text: msg, type: type, hide: type !== 'danger' });
            }
            var box = document.getElementById('class-types-alert');
            if (box) {
                box.className = 'alert border-0 mb-3 alert-' + (type === 'danger' ? 'danger' : 'success');
                box.textContent = msg;
                box.style.display = 'block';
            }
        }

        function findById(id) {
            for (var i = 0; i < items.length; i++) {
                if (Number(items[i].id) === Number(id)) return items[i];
            }
            return null;
        }

        function syncSelectAndLists(selectId) {
            var $sel = $('#class_type_id');
            var currentVal = selectId || $sel.val();

            items.sort(function (a, b) {
                return a.name.localeCompare(b.name);
            });

            $sel.empty();
            items.forEach(function (ct) {
                var opt = new Option(ct.name, ct.id, false, String(ct.id) === String(currentVal));
                opt.setAttribute('data-code', ct.code);
                $sel.append(opt);
            });
            $sel.trigger('change');

            var kpi = document.getElementById('kpi-class-types-count');
            if (kpi) kpi.textContent = items.length;
            var tabBadge = document.getElementById('tab-class-types-count');
            if (tabBadge) tabBadge.textContent = items.length;

            var tbody = document.getElementById('class-types-table-body');
            if (tbody) {
                tbody.innerHTML = items.map(function (ct, idx) {
                    return '<tr data-ct-id="' + ct.id + '">' +
                        '<td>' + (idx + 1) + '</td>' +
                        '<td class="font-weight-bold text-dark ct-name">' + esc(ct.name) + '</td>' +
                        '<td><span class="badge badge-light border ct-code">' + esc(ct.code) + '</span></td>' +
                        '<td><span class="badge badge-primary badge-pill">' + (ct.classes_count || 0) + '</span></td>' +
                        '<td><span class="badge badge-info badge-pill">' + (ct.grades_count || 0) + '</span></td>' +
                        '<td class="text-right">' +
                            '<button type="button" class="btn btn-outline-primary btn-xs mr-1" onclick="ClassTypeManager.openEdit(' + ct.id + ')"><i class="icon-pencil"></i> {{ __('Edit') }}</button>' +
                            '<button type="button" class="btn btn-outline-danger btn-xs" onclick="ClassTypeManager.remove(' + ct.id + ')"><i class="icon-trash"></i> {{ __('Remove') }}</button>' +
                        '</td>' +
                    '</tr>';
                }).join('');
            }

            var mobileList = document.getElementById('class-types-mobile-list');
            if (mobileList) {
                mobileList.innerHTML = items.map(function (ct) {
                    return '<div class="card border shadow-none mb-2" data-ct-id="' + ct.id + '" style="border-radius: 12px;">' +
                        '<div class="card-body p-3">' +
                            '<div class="font-weight-bold text-dark ct-name" style="font-size: 1rem;">' + esc(ct.name) + '</div>' +
                            '<div class="mt-1 mb-2">' +
                                '<span class="badge badge-light border ct-code mr-1">' + esc(ct.code) + '</span>' +
                                '<span class="badge badge-primary badge-pill mr-1">' + (ct.classes_count || 0) + ' {{ __('Classes') }}</span>' +
                                '<span class="badge badge-info badge-pill">' + (ct.grades_count || 0) + ' {{ __('Grades') }}</span>' +
                            '</div>' +
                            '<div class="d-flex" style="gap: 0.5rem;">' +
                                '<button type="button" class="btn btn-outline-primary btn-sm flex-fill font-weight-semibold" onclick="ClassTypeManager.openEdit(' + ct.id + ')" style="border-radius: 8px;"><i class="icon-pencil mr-1"></i>{{ __('Edit') }}</button>' +
                                '<button type="button" class="btn btn-outline-danger btn-sm flex-fill font-weight-semibold" onclick="ClassTypeManager.remove(' + ct.id + ')" style="border-radius: 8px;"><i class="icon-trash mr-1"></i>{{ __('Remove') }}</button>' +
                            '</div>' +
                        '</div>' +
                    '</div>';
                }).join('');
            }
        }

        function openCreate() {
            document.getElementById('ct_edit_id').value = '';
            document.getElementById('ct_name').value = '';
            document.getElementById('ct_code').value = '';
            document.getElementById('classTypeModalTitle').textContent = '{{ __('Add Class Level / Type') }}';
            document.getElementById('class-type-modal-error').style.display = 'none';
            $('#classTypeModal').modal('show');
            setTimeout(function () { document.getElementById('ct_name').focus(); }, 250);
        }

        function openEdit(id) {
            var ct = findById(id);
            if (!ct) return;
            document.getElementById('ct_edit_id').value = ct.id;
            document.getElementById('ct_name').value = ct.name;
            document.getElementById('ct_code').value = ct.code;
            document.getElementById('classTypeModalTitle').textContent = '{{ __('Edit Class Level / Type') }}';
            document.getElementById('class-type-modal-error').style.display = 'none';
            $('#classTypeModal').modal('show');
        }

        function editSelected() {
            var val = $('#class_type_id').val();
            if (!val) {
                openCreate();
                return;
            }
            openEdit(val);
        }

        function remove(id) {
            var ct = findById(id);
            if (!ct) return;
            if (!confirm('{{ __('Are you sure you want to remove class level') }} "' + ct.name + '"?')) {
                return;
            }

            fetch(destroyUrlTemplate.replace(':id', id), {
                method: 'DELETE',
                headers: {
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrfToken
                }
            }).then(function (res) {
                return res.json().then(function (data) { return { ok: res.ok, data: data }; });
            }).then(function (result) {
                if (!result.ok || !result.data.ok) {
                    notify('danger', (result.data && result.data.msg) || '{{ __('Unable to remove class level.') }}');
                    return;
                }
                items = items.filter(function (item) { return Number(item.id) !== Number(id); });
                syncSelectAndLists();
                notify('success', result.data.msg);
            }).catch(function () {
                notify('danger', '{{ __('Network error while removing class level.') }}');
            });
        }

        document.getElementById('classTypeForm').addEventListener('submit', function (e) {
            e.preventDefault();
            var id = document.getElementById('ct_edit_id').value;
            var name = document.getElementById('ct_name').value.trim();
            var code = document.getElementById('ct_code').value.trim().toUpperCase();
            var errBox = document.getElementById('class-type-modal-error');
            var btn = document.getElementById('ct_save_btn');

            if (id && !code) {
                errBox.textContent = '{{ __('Short Code is required when editing.') }}';
                errBox.style.display = 'block';
                return;
            }

            btn.disabled = true;
            errBox.style.display = 'none';

            fetch(id ? updateUrlTemplate.replace(':id', id) : storeUrl, {
                method: id ? 'PUT' : 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrfToken
                },
                body: JSON.stringify({ name: name, code: code })
            }).then(function (res) {
                return res.json().then(function (data) { return { ok: res.ok, data: data }; });
            }).then(function (result) {
                btn.disabled = false;
                if (!result.ok || !result.data.ok) {
                    var msg = (result.data && result.data.message) || (result.data && result.data.msg) || '{{ __('Validation failed.') }}';
                    if (result.data && result.data.errors) {
                        var k = Object.keys(result.data.errors)[0];
                        if (k && result.data.errors[k][0]) msg = result.data.errors[k][0];
                    }
                    errBox.textContent = msg;
                    errBox.style.display = 'block';
                    return;
                }

                var saved = result.data.class_type;
                if (id) {
                    var existing = findById(id);
                    if (existing) {
                        existing.name = saved.name;
                        existing.code = saved.code;
                    }
                } else {
                    items.push(saved);
                }

                syncSelectAndLists(saved.id);
                $('#classTypeModal').modal('hide');
                notify('success', result.data.msg);
            }).catch(function () {
                btn.disabled = false;
                errBox.textContent = '{{ __('Network error while saving class level.') }}';
                errBox.style.display = 'block';
            });
        });

        return {
            openCreate: openCreate,
            openEdit: openEdit,
            editSelected: editSelected,
            remove: remove
        };
    })();
</script>
@endsection
