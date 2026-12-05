{{-- Favicon and PWA Meta --}}
<link rel="icon" type="image/png" sizes="512x512" href="{{ asset('assets/images/icons/icon-maskable-512x512.png') }}">
<link rel="icon" type="image/png" sizes="192x192" href="{{ asset('assets/images/icons/icon-192x192.png') }}">
<link rel="icon" type="image/png" sizes="32x32" href="{{ asset('global_assets/images/favicon.png') }}">
<link rel="shortcut icon" href="{{ asset('assets/images/icons/icon-maskable-512x512.png') }}">

{{-- PWA Meta and Manifest --}}
<link rel="manifest" href="{{ route('pwa.manifest') }}">
<meta name="mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
<meta name="apple-mobile-web-app-title" content="{{ Qs::getSystemTitle() ?: config('app.name', 'SMS Academy') }}">
<link rel="apple-touch-icon" href="{{ asset('assets/images/icons/apple-touch-icon.png') }}">

{{-- Global stylesheets --}}
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Mono:wght@400;500;600&family=IBM+Plex+Sans:wght@400;500;600;700&family=Noto+Sans+Devanagari:wght@400;500;600;700&display=swap" rel="stylesheet" type="text/css">
<link href="{{ asset('assets/css/bootstrap.min.css') }}" rel="stylesheet" type="text/css">
<link href="{{ asset('assets/css/bootstrap_limitless.min.css') }}" rel="stylesheet" type="text/css">
<link href="{{ asset('assets/css/layout.min.css') }}" rel="stylesheet" type="text/css">
<link href="{{ asset('assets/css/components.min.css') }}" rel="stylesheet" type="text/css">
<link href="{{ asset('assets/css/colors.min.css') }}" rel="stylesheet" type="text/css">
<link href="{{ asset('assets/vendor/lucide/font/lucide.css') }}" rel="stylesheet" type="text/css">
<link href="{{ asset('assets/css/lucide-icons.css') }}?v={{ @filemtime(public_path('assets/css/lucide-icons.css')) }}" rel="stylesheet" type="text/css">

{{-- DatePickers --}}
<link rel="stylesheet" href="{{ asset('assets/css/bootstrap-datepicker.min.css') }}" type="text/css">

{{-- Custom App & Unified Design System CSS --}}
<link href="{{ asset('assets/css/qs.css') }}" rel="stylesheet" type="text/css">
<link href="{{ asset('assets/css/nepali_datepicker.css') }}" rel="stylesheet" type="text/css">
<link href="{{ asset('assets/css/nepali_bs_calendar.css') }}" rel="stylesheet" type="text/css">
<link href="{{ asset('assets/css/pwa.css') }}?v={{ @filemtime(public_path('assets/css/pwa.css')) }}" rel="stylesheet" type="text/css">
<link href="{{ asset('assets/css/sms-design-system.css') }}?v={{ @filemtime(public_path('assets/css/sms-design-system.css')) }}" rel="stylesheet" type="text/css">

{{-- Core JS files --}}
<script src="{{ asset('global_assets/js/main/jquery.min.js') }}"></script>
<script src="{{ asset('global_assets/js/main/bootstrap.bundle.min.js') }}"></script>
<script src="{{ asset('global_assets/js/plugins/loaders/blockui.min.js') }}"></script>
