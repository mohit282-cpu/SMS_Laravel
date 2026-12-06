@php
    $cardSize = $cardSize ?? ['key' => 'cr80'];
    $school   = $school ?? null;
    $cardMode = $cardMode ?? 'student';
    $staffCards = $staffCards ?? collect();
    $studentCards = $studentCards ?? collect();
@endphp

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