@extends('layouts.master')
@section('page_title', __('Student ID Card Reprint'))
@section('content')
<style>
    .single-card-stage {
        display: flex;
        flex-wrap: wrap;
        gap: 24px;
        justify-content: center;
        padding: 16px 0;
    }
    .cr80-card {
        width: 85.60mm;
        height: 53.98mm;
        position: relative;
        overflow: hidden;
        border: 1px solid #cbd5e1;
        border-radius: 8px;
        background: #ffffff;
        box-shadow: 0 6px 18px rgba(15, 23, 42, 0.08);
        font-family: 'Inter', 'Roboto', sans-serif;
    }
    .card-accent-bar { height: 5px; background: #1D4ED8; width: 100%; }
    .card-header-table { width: 100%; padding: 5px 8px 3px 8px; border-bottom: 1px solid #E2E8F0; }
    .logo-cell { width: 30px; vertical-align: middle; }
    .school-logo { width: 26px; height: 26px; object-fit: contain; }
    .school-logo-fallback { width: 26px; height: 26px; background: #1D4ED8; color: #fff; font-size: 10px; font-weight: 700; text-align: center; line-height: 26px; border-radius: 4px; }
    .brand-cell { vertical-align: middle; padding-left: 6px; }
    .school-name { font-size: 13px; font-weight: 700; color: #1D4ED8; line-height: 1.1; }
    .school-tagline { font-size: 8px; color: #64748B; }
    .year-pill-cell { text-align: right; vertical-align: middle; }
    .year-pill { display: inline-block; background: #EFF6FF; color: #1E40AF; border: 1px solid #BFDBFE; font-size: 8px; font-weight: 700; padding: 2px 5px; border-radius: 4px; }
    .front-body-table { width: 100%; padding: 6px 8px; }
    .front-info-col { vertical-align: top; padding-right: 6px; }
    .front-photo-col { width: 84px; vertical-align: top; text-align: center; }
    .student-name { font-size: 14px; font-weight: 700; color: #0F172A; line-height: 1.15; margin-bottom: 3px; }
    .student-class { font-size: 10.5px; font-weight: 600; color: #334155; margin-bottom: 2px; }
    .adm-no { font-family: monospace; font-size: 10px; color: #0F172A; margin-bottom: 4px; }
    .meta-row { margin-bottom: 4px; }
    .blood-badge { display: inline-block; background: #DC2626; color: #fff; font-size: 9px; font-weight: 700; padding: 1px 6px; border-radius: 3px; margin-right: 4px; }
    .qr-caption { font-size: 7px; color: #64748B; font-family: monospace; }
    .barcode-img { width: 165px; height: 22px; display: block; }
    .photo-frame { width: 68px; height: 78px; margin: 0 auto 4px auto; border: 2px solid #fff; box-shadow: 0 0 0 1px #CBD5E1; border-radius: 5px; overflow: hidden; background: #F1F5F9; }
    .student-photo { width: 68px; height: 78px; object-fit: cover; }
    .qr-box { width: 46px; height: 46px; margin: 0 auto; }
    .qr-img { width: 46px; height: 46px; }
    .back-top-bar { background: #0F172A; color: #fff; font-size: 9px; font-weight: 700; letter-spacing: 0.5px; text-align: center; padding: 5px 8px; }
    .back-body { padding: 7px 9px 0 9px; }
    .back-details-table { width: 100%; font-size: 9.5px; line-height: 1.3; }
    .back-label { width: 60px; font-weight: 700; color: #475569; vertical-align: top; padding-bottom: 2px; }
    .back-value { color: #0F172A; vertical-align: top; padding-bottom: 2px; }
    .validity-text { font-weight: 700; color: #1D4ED8; }
    .school-contact-box { margin-top: 4px; padding: 4px 6px; background: #F8FAFC; border: 1px solid #E2E8F0; border-radius: 4px; font-size: 8px; color: #334155; }
    .signature-row { width: 100%; margin-top: 6px; }
    .sig-left { vertical-align: bottom; font-size: 8px; color: #64748B; }
    .sig-right { width: 105px; text-align: center; vertical-align: bottom; }
    .sig-line { border-top: 1px solid #334155; margin-bottom: 2px; }
    .sig-caption { font-size: 8px; color: #334155; font-weight: 600; }
    .back-footer { position: absolute; bottom: 0; left: 0; right: 0; background: #F1F5F9; border-top: 1px solid #E2E8F0; text-align: center; font-size: 8px; font-weight: 600; color: #475569; padding: 3px 6px; }
</style>

<div class="card sms-card mb-3 no-print">
    <div class="card-body d-flex justify-content-between align-items-center flex-wrap">
        <div>
            <h4 class="font-weight-bold mb-1">{{ __('Single Student ID Card') }} — {{ $card['student_name'] }}</h4>
            <p class="text-muted mb-0 font-size-sm">{{ __('CR80 Standard (85.60 × 53.98 mm) • QR & Code128 Verified') }}</p>
        </div>
        <div class="d-flex" style="gap: 0.5rem;">
            <a href="{{ route('documents.id_cards.pdf', ['student_id' => $card['student_id']]) }}" class="btn btn-primary btn-sm">
                <i class="icon-file-pdf mr-1"></i>{{ __('Download Print-Ready PDF') }}
            </a>
            <button type="button" onclick="window.print()" class="btn btn-outline-secondary btn-sm">
                <i class="icon-printer mr-1"></i>{{ __('Print') }}
            </button>
            <a href="{{ route('documents.id_cards') }}" class="btn btn-light btn-sm">{{ __('Back') }}</a>
        </div>
    </div>
</div>

<div class="single-card-stage">
    <div>
        <div class="text-center text-muted font-size-xs mb-2 no-print">{{ __('Front Side') }}</div>
        @include('id-cards.front', ['card' => $card])
    </div>
    <div>
        <div class="text-center text-muted font-size-xs mb-2 no-print">{{ __('Back Side') }}</div>
        @include('id-cards.back', ['card' => $card])
    </div>
</div>
@endsection
