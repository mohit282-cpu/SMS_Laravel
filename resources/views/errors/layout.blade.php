<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <title>@yield('code') — @yield('title') | {{ config('app.name', 'SMS Academy') }}</title>
    @php
        $_siteFavicon = Qs::getSiteFavicon();
        $_siteFaviconMime = Qs::getSiteFaviconMime();
    @endphp
    <link rel="icon" type="{{ $_siteFaviconMime }}" href="{{ $_siteFavicon }}">
    <link rel="shortcut icon" href="{{ $_siteFavicon }}">
    <link href="https://fonts.googleapis.com/css2?family=Noto+Sans+Devanagari:wght@400;500;600;700&family=Roboto:wght@400;500;700&display=swap" rel="stylesheet">
    <link href="{{ asset('assets/css/bootstrap.min.css') }}" rel="stylesheet">
    <link href="{{ asset('assets/css/sms-design-system.css') }}" rel="stylesheet">
</head>
<body>
@php
    $isLoggedIn = false;
    try {
        $isLoggedIn = auth()->check();
    } catch (\Throwable $e) {
        $isLoggedIn = false;
    }
@endphp
<main class="sms-error-page">
    <div class="sms-error-card">
        <img src="{{ Qs::getSchoolLogo() }}" alt="{{ Qs::getSystemName() ?: config('app.name', 'SMS Academy') }}" class="sms-error-logo">
        <div>
            <span class="sms-error-code">{{ __('Error') }} @yield('code')</span>
        </div>
        <h1 class="h4 font-weight-bold text-dark mb-2">@yield('title')</h1>
        <p class="text-muted mb-3" style="font-size: 0.94rem; line-height: 1.55;">@yield('message')</p>

        @hasSection('reason')
            <div class="sms-error-reason" role="status">
                <div class="sms-error-reason-label">{{ __('Why this happened') }}</div>
                <p class="sms-error-reason-text">@yield('reason')</p>
            </div>
        @endif

        @hasSection('help')
            <div class="sms-error-help">
                <strong class="d-block text-dark mb-1">{{ __('What you can do:') }}</strong>
                @yield('help')
            </div>
        @endif

        <div class="d-flex flex-wrap justify-content-center" style="gap: 0.65rem;">
            <button type="button" onclick="window.location.reload()" class="btn btn-outline-primary">{{ __('Try Again') }}</button>
            <button type="button" onclick="if (window.history.length > 1) { window.history.back(); } else { window.location.href='{{ url('/') }}'; }" class="btn btn-light">{{ __('Go Back') }}</button>
            @if($isLoggedIn)
                <a href="{{ url('/dashboard') }}" class="btn btn-primary">{{ __('Return to Dashboard') }}</a>
            @else
                <a href="{{ url('/') }}" class="btn btn-primary">{{ __('Return to Homepage') }}</a>
                <a href="{{ url('/login') }}" class="btn btn-outline-secondary">{{ __('Sign In') }}</a>
            @endif
        </div>
        <div class="mt-4 pt-3 border-top text-muted" style="font-size: 0.76rem;">
            {{ __(config('app.name', 'SMS Academy')) }} &bull; {{ __('School Management Portal') }} &bull; {{ __('Powered by') }} <a href="https://www.sovryxtech.com.np/" target="_blank" rel="noopener noreferrer" style="color: inherit;">Sovryx Tech Pvt. Ltd.</a>
        </div>
    </div>
</main>
</body>
</html>
