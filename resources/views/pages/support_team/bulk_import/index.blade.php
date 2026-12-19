@extends('layouts.master')
@section('page_title', __('Bulk Data Import') . ' - ' . $activeImporter->label())
@section('content')

<div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between mb-4 pb-3 border-bottom">
    <div>
        <h2 class="font-weight-bold text-dark mb-1" style="font-size: 1.35rem;">
            <i class="icon-file-spreadsheet mr-2 text-primary"></i>{{ __('Bulk Data Import') }}
        </h2>
        <p class="text-muted mb-0" style="font-size: 0.9rem;">{{ $activeImporter->description() }}</p>
    </div>
    <div class="d-flex align-items-center flex-wrap mt-3 mt-md-0" style="gap: 0.5rem;">
        <a href="{{ route('bulk_import.template', ['type' => $type, 'format' => 'xlsx']) }}" class="btn btn-sm btn-success font-weight-semibold">
            <i class="icon-download4 mr-1"></i> {{ __('Download Excel Template (.xlsx)') }}
        </a>
        <a href="{{ route('bulk_import.template', ['type' => $type, 'format' => 'csv']) }}" class="btn btn-sm btn-outline-secondary font-weight-semibold">
            <i class="icon-file-text2 mr-1"></i> {{ __('Download CSV Template') }}
        </a>
        @if($type === 'students')
            <a href="{{ route('students.index') }}" class="btn btn-sm btn-outline-primary">
                <i class="icon-users4 mr-1"></i> {{ __('Student Directory') }}
            </a>
        @endif
    </div>
</div>

{{-- Extensible Importer Module Tabs --}}
@if(count($importers) > 1)
    <ul class="nav nav-tabs nav-tabs-highlight mb-4">
        @foreach($importers as $impKey => $imp)
            <li class="nav-item">
                <a href="{{ route('bulk_import.index', ['type' => $impKey]) }}" class="nav-link {{ $impKey === $type ? 'active font-weight-semibold' : '' }}">
                    {{ $imp->label() }}
                </a>
            </li>
        @endforeach
    </ul>
@endif

@if(isset($errors) && $errors->any())
    <div class="alert alert-danger alert-dismissible fade show">
        <button type="button" class="close" data-dismiss="alert"><span>&times;</span></button>
        <ul class="mb-0 pl-3">
            @foreach($errors->all() as $err)
                <li>{{ $err }}</li>
            @endforeach
        </ul>
    </div>
@endif

<div class="row">
    {{-- Upload & Options Card --}}
    <div class="col-lg-5 mb-4">
        <div class="card shadow-sm border-0 h-100">
            <div class="card-header bg-white border-bottom">
                <h6 class="card-title font-weight-bold mb-0">
                    <i class="icon-upload mr-2 text-primary"></i>{{ __('Upload Spreadsheet') }}
                </h6>
            </div>
            <div class="card-body">
                <form method="POST" action="{{ route('bulk_import.store', ['type' => $type]) }}" enctype="multipart/form-data">
                    @csrf

                    <div class="form-group">
                        <label class="font-weight-semibold text-dark">{{ __('Excel or CSV File') }} <span class="text-danger">*</span></label>
                        <input type="file" name="import_file" accept=".xlsx,.csv,.txt" class="form-control-file" required>
                        <small class="form-text text-muted">
                            {{ __('Supported formats: .xlsx (Excel Workbook) or .csv. Maximum size: 10 MB.') }}
                        </small>
                    </div>

                    <div class="form-group">
                        <label class="font-weight-semibold text-dark">{{ __('Duplicate Record Handling') }} <span class="text-danger">*</span></label>
                        @foreach($activeImporter->duplicateStrategies() as $strategyKey => $strategyLabel)
                            <div class="custom-control custom-radio mb-2">
                                <input type="radio"
                                       id="strategy_{{ $strategyKey }}"
                                       name="duplicate_strategy"
                                       value="{{ $strategyKey }}"
                                       class="custom-control-input"
                                       {{ old('duplicate_strategy', 'skip') === $strategyKey ? 'checked' : '' }}>
                                <label class="custom-control-label" for="strategy_{{ $strategyKey }}">{{ $strategyLabel }}</label>
                            </div>
                        @endforeach
                    </div>

                    <div class="d-flex flex-wrap mt-4" style="gap: 0.6rem;">
                        <button type="submit" name="dry_run" value="1" class="btn btn-outline-primary font-weight-semibold">
                            <i class="icon-search4 mr-1"></i> {{ __('Validate Only (Preview)') }}
                        </button>
                        <button type="submit" name="dry_run" value="0" class="btn btn-primary font-weight-semibold">
                            <i class="icon-checkmark4 mr-1"></i> {{ __('Import Valid Rows') }}
                        </button>
                    </div>
                </form>

                @if($type === 'students')
                    <div class="alert alert-info border-0 mt-4 mb-0" style="font-size: 0.85rem;">
                        <strong>{{ __('Default Credentials:') }}</strong>
                        {{ __('Newly imported student accounts receive default password') }} <code>Student@12</code>.
                        {{ __('If Parent Name & Phone/Email are provided, existing parent accounts are reused or new parent accounts are auto-created with') }} <code>Parent@12</code>.
                    </div>
                @endif
            </div>
        </div>
    </div>

    {{-- Column Specification Card --}}
    <div class="col-lg-7 mb-4">
        <div class="card shadow-sm border-0 h-100">
            <div class="card-header bg-white border-bottom d-flex justify-content-between align-items-center">
                <h6 class="card-title font-weight-bold mb-0">
                    <i class="icon-table2 mr-2 text-primary"></i>{{ __('Expected Spreadsheet Columns') }}
                </h6>
                <span class="badge badge-light border">{{ count($activeImporter->columns()) }} {{ __('Columns') }}</span>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive" style="max-height: 410px; overflow-y: auto;">
                    <table class="table table-sm table-hover mb-0">
                        <thead class="thead-light">
                            <tr>
                                <th>{{ __('Column Header') }}</th>
                                <th>{{ __('Required') }}</th>
                                <th>{{ __('Example') }}</th>
                                <th>{{ __('Notes') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($activeImporter->columns() as $col)
                                <tr>
                                    <td class="font-weight-semibold text-nowrap">{{ $col['label'] }}</td>
                                    <td>
                                        @if(!empty($col['required']))
                                            <span class="badge badge-danger">{{ __('Required') }}</span>
                                        @else
                                            <span class="badge badge-secondary">{{ __('Optional') }}</span>
                                        @endif
                                    </td>
                                    <td><code>{{ $col['example'] ?? '' }}</code></td>
                                    <td class="text-muted" style="font-size: 0.82rem;">{{ $col['notes'] ?? '' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

{{-- Import Outcome Summary --}}
@if(!empty($summary))
    <div class="card shadow-sm border-0 mt-2">
        <div class="card-header bg-white border-bottom d-flex flex-wrap justify-content-between align-items-center" style="gap: 0.5rem;">
            <div>
                <h5 class="card-title font-weight-bold mb-0">
                    {{ !empty($summary['dry_run']) ? __('Validation Preview Summary') : __('Import Outcome Summary') }}
                </h5>
                <small class="text-muted">
                    {{ __('Total Rows Processed:') }} <strong>{{ $summary['total_rows'] }}</strong> &bull;
                    {{ __('Duplicate Strategy:') }} <strong>{{ ucfirst($summary['duplicate_strategy']) }}</strong>
                </small>
            </div>
            @if(!empty($summary['failed_rows']))
                <a href="{{ route('bulk_import.failed_rows', ['type' => $type]) }}" class="btn btn-sm btn-outline-danger font-weight-semibold">
                    <i class="icon-download4 mr-1"></i> {{ __('Download Failed Rows (.csv)') }}
                </a>
            @endif
        </div>

        <div class="card-body">
            {{-- KPI Counters --}}
            <div class="row mb-4">
                <div class="col-6 col-md-3 mb-2">
                    <div class="p-3 rounded border bg-light text-center">
                        <div class="h3 font-weight-bold text-success mb-0">{{ $summary['created_count'] }}</div>
                        <div class="small text-muted">{{ !empty($summary['dry_run']) ? __('Ready to Create') : __('Imported (Created)') }}</div>
                    </div>
                </div>
                <div class="col-6 col-md-3 mb-2">
                    <div class="p-3 rounded border bg-light text-center">
                        <div class="h3 font-weight-bold text-info mb-0">{{ $summary['updated_count'] }}</div>
                        <div class="small text-muted">{{ !empty($summary['dry_run']) ? __('Ready to Update') : __('Updated') }}</div>
                    </div>
                </div>
                <div class="col-6 col-md-3 mb-2">
                    <div class="p-3 rounded border bg-light text-center">
                        <div class="h3 font-weight-bold text-warning mb-0">{{ $summary['skipped_count'] }}</div>
                        <div class="small text-muted">{{ __('Skipped (Duplicates)') }}</div>
                    </div>
                </div>
                <div class="col-6 col-md-3 mb-2">
                    <div class="p-3 rounded border bg-light text-center">
                        <div class="h3 font-weight-bold text-danger mb-0">{{ $summary['failed_count'] }}</div>
                        <div class="small text-muted">{{ __('Failed / Needs Fix') }}</div>
                    </div>
                </div>
            </div>

            {{-- Failed Rows Table --}}
            @if(!empty($summary['failed_rows']))
                <h6 class="font-weight-bold text-danger mb-2">
                    <i class="icon-warning2 mr-1"></i> {{ __('Rows Requiring Correction') }} ({{ count($summary['failed_rows']) }})
                </h6>
                <div class="table-responsive mb-4">
                    <table class="table table-sm table-bordered">
                        <thead class="thead-light">
                            <tr>
                                <th style="width: 80px;">{{ __('Row #') }}</th>
                                <th>{{ __('Identifier') }}</th>
                                <th>{{ __('Name') }}</th>
                                <th>{{ __('Validation Errors') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($summary['failed_rows'] as $row)
                                <tr>
                                    <td class="font-weight-bold">{{ $row['row_number'] }}</td>
                                    <td><code>{{ $row['identifier'] }}</code></td>
                                    <td>{{ $row['label'] }}</td>
                                    <td class="text-danger">
                                        <ul class="mb-0 pl-3">
                                            @foreach(($row['errors'] ?? [$row['message']]) as $err)
                                                <li>{{ $err }}</li>
                                            @endforeach
                                        </ul>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif

            {{-- Skipped Rows Table --}}
            @if(!empty($summary['skipped_rows']))
                <h6 class="font-weight-bold text-warning mb-2">
                    <i class="icon-info22 mr-1"></i> {{ __('Skipped Existing Rows') }} ({{ count($summary['skipped_rows']) }})
                </h6>
                <div class="table-responsive mb-4">
                    <table class="table table-sm table-bordered">
                        <thead class="thead-light">
                            <tr>
                                <th style="width: 80px;">{{ __('Row #') }}</th>
                                <th>{{ __('Identifier') }}</th>
                                <th>{{ __('Name') }}</th>
                                <th>{{ __('Reason') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($summary['skipped_rows'] as $row)
                                <tr>
                                    <td>{{ $row['row_number'] }}</td>
                                    <td><code>{{ $row['identifier'] }}</code></td>
                                    <td>{{ $row['label'] }}</td>
                                    <td class="text-muted">{{ $row['message'] }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif

            {{-- Created / Updated Rows Table --}}
            @php
                $successRows = array_merge($summary['created_rows'] ?? [], $summary['updated_rows'] ?? []);
            @endphp
            @if(!empty($successRows))
                <h6 class="font-weight-bold text-success mb-2">
                    <i class="icon-checkmark-circle mr-1"></i> {{ !empty($summary['dry_run']) ? __('Valid Rows Ready for Import') : __('Successfully Processed Rows') }} ({{ count($successRows) }})
                </h6>
                <div class="table-responsive">
                    <table class="table table-sm table-bordered">
                        <thead class="thead-light">
                            <tr>
                                <th style="width: 80px;">{{ __('Row #') }}</th>
                                <th style="width: 110px;">{{ __('Status') }}</th>
                                <th>{{ __('Identifier') }}</th>
                                <th>{{ __('Name') }}</th>
                                <th>{{ __('Details') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($successRows as $row)
                                <tr>
                                    <td>{{ $row['row_number'] }}</td>
                                    <td>
                                        <span class="badge badge-{{ $row['status'] === 'updated' ? 'info' : 'success' }}">
                                            {{ ucfirst($row['status']) }}
                                        </span>
                                    </td>
                                    <td><code>{{ $row['identifier'] }}</code></td>
                                    <td>{{ $row['label'] }}</td>
                                    <td>{{ $row['message'] }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>
@endif

@endsection
