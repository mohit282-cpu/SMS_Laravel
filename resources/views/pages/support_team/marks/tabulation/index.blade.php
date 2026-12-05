@extends('layouts.master')
@section('page_title', 'Marks Ledger Statement')
@section('content')
    <div class="card">
        <div class="card-header header-elements-inline">
            <h2 class="card-title font-weight-bold mb-0" style="font-size: 1.1rem;">
                <i class="icon-books mr-2" style="color: #1A3D63;"></i> {{ __('Marks Ledger Statement') }}
            </h2>
            {!! Qs::getPanelOptions() !!}
        </div>

        <div class="card-body">
            <form method="post" action="{{ route('marks.tabulation_select') }}">
                @csrf
                <div class="row align-items-end">
                    <div class="col-12 col-md-4 form-group mb-3 mb-md-0">
                        <label for="exam_id" class="font-weight-bold">{{ __('Exam') }}:</label>
                        <select required id="exam_id" name="exam_id" class="form-control select" data-placeholder="{{ __('Select Exam') }}" style="min-height: 44px;">
                            @foreach($exams as $exm)
                                <option {{ ($selected && $exam_id == $exm->id) ? 'selected' : '' }} value="{{ $exm->id }}">{{ $exm->name }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-12 col-md-3 form-group mb-3 mb-md-0">
                        <label for="my_class_id" class="font-weight-bold">{{ __('Class') }}:</label>
                        <select onchange="getClassSections(this.value)" required id="my_class_id" name="my_class_id" class="form-control select" data-placeholder="{{ __('Select Class') }}" style="min-height: 44px;">
                            <option value=""></option>
                            @foreach($my_classes as $c)
                                <option {{ ($selected && $my_class_id == $c->id) ? 'selected' : '' }} value="{{ $c->id }}">{{ $c->name }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-12 col-md-3 form-group mb-3 mb-md-0">
                        <label for="section_id" class="font-weight-bold">{{ __('Section') }}:</label>
                        <select required id="section_id" name="section_id" data-placeholder="{{ __('Select Class First') }}" class="form-control select" style="min-height: 44px;">
                            @if($selected)
                                @foreach($sections->where('my_class_id', $my_class_id) as $secOpt)
                                    <option {{ $section_id == $secOpt->id ? 'selected' : '' }} value="{{ $secOpt->id }}">{{ $secOpt->name }}</option>
                                @endforeach
                            @endif
                        </select>
                    </div>

                    <div class="col-12 col-md-2">
                        <button type="submit" class="btn btn-primary w-100 font-weight-semibold" style="min-height: 44px; border-radius: 8px;">
                            {{ __('View Ledger') }} <i class="icon-paperplane ml-1"></i>
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    @if($selected)
        <div class="card">
            <div class="card-header d-flex flex-column flex-sm-row justify-content-between align-items-start align-items-sm-center" style="gap: 0.5rem;">
                <h2 class="card-title font-weight-bold mb-0" style="font-size: 1rem;">
                    {{ __('Marks Ledger Statement') }} — {{ $my_class->name.' '.$section->name.' - '.$ex->name.' ('.$year.')' }}
                </h2>
                <span class="badge badge-light border text-dark">
                    {{ __('Students') }}: {{ count($ledger_rows) }} · {{ __('Full Marks') }}: {{ $grand_full_marks }}
                </span>
            </div>
            <div class="card-body p-2 p-md-4">
                @include('pages.support_team.marks.tabulation.partials._ledger_sheet', ['printMode' => false])
            </div>
        </div>
    @endif
@endsection
