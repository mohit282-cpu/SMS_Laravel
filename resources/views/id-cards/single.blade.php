@extends('layouts.master')
@section('page_title', __('Student ID Card Reprint'))
@section('content')
@include('id-cards._styles', ['sizeSpec' => $sizeSpec])
<style>
    .single-card-stage {
        display: flex;
        justify-content: center;
        padding: 20px 0;
    }
</style>

<div class="card sms-card mb-3 no-print">
    <div class="card-body d-flex justify-content-between align-items-center flex-wrap" style="gap: 0.75rem;">
        <div>
            <h4 class="font-weight-bold mb-1">{{ __('Single-Sided Student ID Card') }} &mdash; {{ $card['student_name'] }}</h4>
            <p class="text-muted mb-0 font-size-sm">
                {{ $sizeSpec['label'] }} ({{ $sizeSpec['width_mm'] }} &times; {{ $sizeSpec['height_mm'] }} mm / {{ $sizeSpec['inches'] }})
            </p>
        </div>
        <div class="d-flex flex-wrap align-items-center" style="gap: 0.5rem;">
            <div class="btn-group btn-group-sm" role="group" aria-label="Card Size">
                <a href="{{ route('documents.id_cards.single', ['student' => $card['student_id'], 'card_size' => 'cr79']) }}" class="btn {{ $sizeSpec['key'] === 'cr79' ? 'btn-dark' : 'btn-outline-secondary' }}">CR79 (52&times;83.9mm)</a>
                <a href="{{ route('documents.id_cards.single', ['student' => $card['student_id'], 'card_size' => 'cr80']) }}" class="btn {{ $sizeSpec['key'] === 'cr80' ? 'btn-dark' : 'btn-outline-secondary' }}">CR80 (54&times;85.6mm)</a>
                <a href="{{ route('documents.id_cards.single', ['student' => $card['student_id'], 'card_size' => 'cr100']) }}" class="btn {{ $sizeSpec['key'] === 'cr100' ? 'btn-dark' : 'btn-outline-secondary' }}">CR100 (66.8&times;98.6mm)</a>
            </div>
            <a href="{{ route('documents.id_cards.pdf', ['student_id' => $card['student_id'], 'card_size' => $sizeSpec['key']]) }}" class="btn btn-primary btn-sm">
                <i class="icon-file-pdf mr-1"></i>{{ __('Download PDF') }}
            </a>
            <button type="button" onclick="window.print()" class="btn btn-outline-secondary btn-sm">
                <i class="icon-printer mr-1"></i>{{ __('Print') }}
            </button>
            <a href="{{ route('documents.id_cards', ['card_size' => $sizeSpec['key']]) }}" class="btn btn-light btn-sm">{{ __('Back') }}</a>
        </div>
    </div>
</div>

<div class="single-card-stage">
    <div class="print-card-slot">
        @include('id-cards.front', ['card' => $card, 'sizeSpec' => $sizeSpec])
    </div>
</div>
@endsection
