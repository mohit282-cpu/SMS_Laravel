@extends('layouts.master')
@section('page_title', __('Smart ID Cards Generator'))
@section('content')

    <div class="card sms-card mb-4 no-print">
        <div class="card-body p-3 p-md-4 d-flex justify-content-between align-items-center flex-wrap">
            <div>
                <h3 class="font-weight-bold mb-1 text-dark">{{ __('Batch Smart ID Card Generator') }}</h3>
                <p class="text-muted mb-0 font-size-sm">{{ __('Generate printable section-wise student & staff identity cards with gate verification codes') }}</p>
            </div>
            <div class="d-flex flex-wrap" style="gap: 0.5rem;">
                @if($cardMode !== 'staff')
                    <a href="{{ route('documents.id_cards.pdf', request()->only(['my_class_id', 'section_id', 'academic_year_id', 'admitted_from', 'admitted_to', 'card_size'])) }}" target="_blank" class="btn btn-success btn-sm">
                        <i class="icon-file-pdf mr-1"></i>{{ __('Print / Download A4 PDF') }} ({{ strtoupper($cardSize['key'] ?? 'CR80') }})
                    </a>
                @endif
            </div>
        </div>
        <div class="card-footer bg-transparent border-top pt-3">
            <form id="id-cards-filter-form" method="GET" action="{{ route('documents.id_cards') }}" class="form-inline flex-wrap" style="gap: 0.75rem;">
                @if(Qs::userIsTeamSA())
                <select name="mode" class="form-control form-control-sm">
                    <option value="student" {{ $cardMode === 'student' ? 'selected' : '' }}>{{ __('Students') }}</option>
                    <option value="staff" {{ $cardMode === 'staff' ? 'selected' : '' }}>{{ __('Teachers & Staff') }}</option>
                </select>
                @endif
                <select name="card_size" class="form-control form-control-sm">
                    <option value="cr79" {{ ($cardSize['key'] ?? 'cr80') === 'cr79' ? 'selected' : '' }}>CR79 (52 &times; 83.9 mm)</option>
                    <option value="cr80" {{ ($cardSize['key'] ?? 'cr80') === 'cr80' ? 'selected' : '' }}>CR80 (54 &times; 85.6 mm)</option>
                    <option value="cr100" {{ ($cardSize['key'] ?? 'cr80') === 'cr100' ? 'selected' : '' }}>CR100 (66.8 &times; 98.6 mm)</option>
                </select>
                <select name="academic_year_id" class="form-control form-control-sm">
                    <option value="">{{ __('All Academic Years') }}</option>
                    @foreach($academicYears as $ay)
                        <option value="{{ $ay->id }}" {{ (string) request('academic_year_id') === (string) $ay->id ? 'selected' : '' }}>{{ $ay->name }}</option>
                    @endforeach
                </select>
                <select name="my_class_id" class="form-control form-control-sm">
                    <option value="">{{ __('All Classes') }}</option>
                    @foreach($classes as $c)<option value="{{ $c->id }}" {{ (string) request('my_class_id') === (string) $c->id ? 'selected' : '' }}>{{ $c->name }}</option>@endforeach
                </select>
                <select name="section_id" class="form-control form-control-sm">
                    <option value="">{{ __('All Sections') }}</option>
                    @foreach($sections as $sec)
                        <option value="{{ $sec->id }}" {{ (string) request('section_id') === (string) $sec->id ? 'selected' : '' }}>
                            {{ ($sec->my_class->name ?? '') . ' - ' . $sec->name }}
                        </option>
                    @endforeach
                </select>
                <input type="date" name="admitted_from" value="{{ request('admitted_from') }}" class="form-control form-control-sm" title="{{ __('Admitted From') }}">
                <input type="date" name="admitted_to" value="{{ request('admitted_to') }}" class="form-control form-control-sm" title="{{ __('Admitted To') }}">
                <button type="submit" class="btn btn-sm btn-primary">{{ __('Filter Cards') }}</button>
            </form>
        </div>
    </div>

    <div id="id-cards-results" class="sms-filter-region">
        @include('id-cards._results', compact('cardMode', 'staffCards', 'studentCards', 'cardSize', 'school'))
    </div>

    <style>
        .sms-filter-region.sms-filter-loading { opacity: 0.55; pointer-events: none; position: relative; }
        .sms-filter-region.sms-filter-loading::after {
            content: "";
            position: absolute; inset: 0; border-radius: 6px;
            border: 2px solid #e2e8f0; border-top-color: #1a3d63;
            animation: smsFilterSpin 0.7s linear infinite; z-index: 2;
            background: rgba(255,255,255,0.55);
        }
        @keyframes smsFilterSpin { to { transform: rotate(360deg); } }
    </style>

    @section('scripts')
    <script>
        window.smsAutoFilter('#id-cards-filter-form', '#id-cards-results', '{{ route('documents.id_cards.filter') }}');
    </script>
    @endsection
@endsection
