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
                    <a href="{{ route('documents.id_cards.pdf', request()->only(['my_class_id', 'section_id', 'academic_year_id', 'admitted_from', 'admitted_to', 'card_size'])) }}" class="btn btn-success btn-sm">
                        <i class="icon-file-pdf mr-1"></i>{{ __('Download A4 PDF') }} ({{ strtoupper($cardSize['key'] ?? 'CR80') }})
                    </a>
                @endif
                <button type="button" onclick="window.print()" class="btn btn-primary btn-sm"><i class="icon-printer mr-1"></i>{{ __('Print Cards') }}</button>
            </div>
        </div>
        <div class="card-footer bg-transparent border-top pt-3">
            <form method="GET" action="{{ route('documents.id_cards') }}" class="form-inline flex-wrap" style="gap: 0.75rem;">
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

    <div class="row">
        @if($cardMode === 'staff')
            @foreach($staffCards as $st)
                <div class="col-md-4 col-sm-6 mb-4">
                    <div class="card sms-card border shadow-sm">
                        <div class="card-header bg-dark text-white py-2 text-center font-weight-bold">{{ $school->name ?? Qs::getSystemName() }} — STAFF ID</div>
                        <div class="card-body text-center p-3">
                            <img src="{{ $st->photo }}" width="64" height="64" class="rounded-circle mb-2" style="object-fit: cover;" alt="{{ $st->name }}">
                            <h5 class="font-weight-bold mb-1">{{ $st->name }}</h5>
                            <span class="badge badge-primary mb-2 text-uppercase">{{ str_replace('_', ' ', $st->user_type) }}</span>
                            <div class="font-size-xs text-muted">ID Code: <strong>{{ $st->code }}</strong></div>
                            <div class="font-size-xs text-muted">Phone: {{ $st->phone ?: '-' }}</div>
                        </div>
                    </div>
                </div>
            @endforeach
        @else
            <div class="col-12">
                @include('id-cards._styles', ['sizeSpec' => $cardSize])
                @if($studentCards->isNotEmpty())
                    <div class="print-preview-grid">
                        @foreach($studentCards as $card)
                            <div class="print-card-slot">
                                @include('id-cards.front', ['card' => $card, 'sizeSpec' => $cardSize])
                                <div class="mt-2 no-print">
                                    <a href="{{ route('documents.id_cards.single', ['student' => $card['student_id'], 'card_size' => $cardSize['key']]) }}" class="btn btn-xs btn-outline-primary">
                                        {{ strtoupper($cardSize['key']) }} {{ __('Reprint / PDF') }}
                                    </a>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @else
                    <div class="card sms-card"><div class="card-body text-center text-muted py-4">{{ __('No student records matched this filter.') }}</div></div>
                @endif
            </div>
        @endif
    </div>
@endsection
