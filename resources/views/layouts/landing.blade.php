<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <script>
        (function () {
            var isStandalone = (window.matchMedia && (
                window.matchMedia('(display-mode: standalone)').matches ||
                window.matchMedia('(display-mode: fullscreen)').matches ||
                window.matchMedia('(display-mode: minimal-ui)').matches
            )) || window.navigator.standalone === true;
            if (isStandalone) {
                window.location.replace(@json(auth()->check() ? route('dashboard') : route('login')));
            }
        })();
    </script>
    <title>@yield('title', 'Apex Model Secondary School - Excellence in Academics, Leadership & Integrity')</title>
    <meta name="description" content="@yield('meta_description', 'Apex Model Secondary School established 2052 B.S. in Koshi Province, Nepal. Premier academic institution offering Early Childhood to Senior Secondary 10+2 programs.')">
    <link rel="canonical" href="{{ url()->current() }}">
    <meta property="og:type" content="website">
    <meta property="og:url" content="{{ url()->current() }}">
    <meta property="og:title" content="@yield('title', 'Apex Model Secondary School - Excellence in Academics, Leadership & Integrity')">
    <meta property="og:description" content="@yield('meta_description', 'Apex Model Secondary School established 2052 B.S. in Koshi Province, Nepal. Premier academic institution offering Early Childhood to Senior Secondary 10+2 programs.')">
    <meta property="og:image" content="{{ Qs::getSchoolLogo($settings['landing_logo'] ?? null) }}">
    <meta name="twitter:card" content="summary_large_image">
    <meta name="theme-color" content="#0A1931">

    <!-- Favicon -->
    @php
        $_landingFavicon = Qs::getSiteFavicon($settings['landing_favicon'] ?? null);
        $_landingFaviconMime = Qs::getSiteFaviconMime($settings['landing_favicon'] ?? null);
    @endphp
    <link rel="icon" type="{{ $_landingFaviconMime }}" href="{{ $_landingFavicon }}">
    <link rel="shortcut icon" href="{{ $_landingFavicon }}">
    <link rel="apple-touch-icon" href="{{ $_landingFavicon }}">

    <!-- Official Lucide Icon Pack & Original School-Demo Stylesheet -->
    <link rel="stylesheet" href="{{ asset('assets/vendor/lucide/font/lucide.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/css/lucide-icons.css') }}?v={{ @filemtime(public_path('assets/css/lucide-icons.css')) }}">
    <link rel="stylesheet" href="{{ asset('landing_assets/css/style.css') }}?v={{ @filemtime(public_path('landing_assets/css/style.css')) }}">
    @yield('extra_css')
</head>
<body>

    <!-- Floating Pill Navigation Header (Exact School-Demo UI) -->
    <header class="site-header">
        <div class="header-inner">
            <a href="{{ route('landing.home') }}" class="brand-block">
                <img src="{{ Qs::getSchoolLogo($settings['landing_logo'] ?? null) }}" alt="{{ $settings['system_name'] ?? 'Apex Model Secondary School' }} Crest" class="brand-crest">
                <div class="brand-text-block">
                    <div class="brand-title">{{ $settings['system_name'] ?? 'Apex Model Secondary School' }}</div>
                    <span class="brand-subtitle">Estd. {{ !empty($settings['established_year']) ? $settings['established_year'] : '2052 B.S. (1995 A.D.)' }} • {{ !empty($settings['landing_location_tag']) ? $settings['landing_location_tag'] : 'Koshi Province' }}</span>
                </div>
            </a>

            <nav>
                <ul class="main-nav-list">
                    <li>
                        <a href="{{ route('landing.home') }}" class="main-nav-link {{ request()->routeIs('landing.home') ? 'active' : '' }}">
                            <x-icon name="home" size="16" />
                            <span>Home</span>
                        </a>
                    </li>
                    <li>
                        <a href="{{ route('landing.about') }}" class="main-nav-link {{ request()->routeIs('landing.about') ? 'active' : '' }}">
                            <x-icon name="info" size="16" />
                            <span>About Us</span>
                        </a>
                    </li>
                    <li>
                        <a href="{{ route('landing.events') }}" class="main-nav-link {{ request()->routeIs('landing.events') ? 'active' : '' }}">
                            <x-icon name="calendar" size="16" />
                            <span>Events & Life</span>
                        </a>
                    </li>
                    @if(($settings['entrance_results_visible'] ?? '0') === '1')
                    <li>
                        <a href="{{ route('admissions.results') }}" class="main-nav-link {{ request()->routeIs('admissions.results*') ? 'active' : '' }}">
                            <x-icon name="clipboard-check" size="16" />
                            <span>Entrance Results</span>
                        </a>
                    </li>
                    @endif
                    <li>
                        <a href="{{ route('landing.contact') }}" class="main-nav-link {{ request()->routeIs('landing.contact') ? 'active' : '' }}">
                            <x-icon name="mail" size="16" />
                            <span>Contact</span>
                        </a>
                    </li>
                </ul>
            </nav>
        </div>
    </header>

    <!-- Main Dynamic Page Content -->
    @yield('content')

    <!-- Footer (Exact School-Demo UI) -->
    <footer class="footer">
        <div class="container">
            <div class="footer-grid">
                <div>
                    <div class="footer-brand">
                        <img src="{{ Qs::getSchoolLogo($settings['landing_logo'] ?? null) }}" alt="{{ $settings['system_name'] ?? 'Apex Model School' }} Logo">
                        <h2>{{ $settings['system_name'] ?? 'Apex Model School' }}</h2>
                    </div>
                    <p class="footer-p prose-constrained-sm">{{ !empty($settings['landing_footer_bio']) ? $settings['landing_footer_bio'] : (($settings['system_name'] ?? 'Apex Model Secondary School') . ' (Estd. ' . (!empty($settings['established_year']) ? $settings['established_year'] : '2052 B.S.') . ') is committed to academic rigor, leadership formation, and character integrity approved by NEB and Ministry of Education, Nepal.') }}</p>
                </div>

                <div>
                    <h3>Quick Links</h3>
                    <ul class="footer-links">
                        <li><a href="{{ route('landing.home') }}">Home Page</a></li>
                        <li><a href="{{ route('landing.about') }}">About Institution</a></li>
                        <li><a href="{{ route('landing.events') }}">Events & Gallery</a></li>
                        @if(($settings['entrance_results_visible'] ?? '0') === '1')
                            <li><a href="{{ route('admissions.results') }}">Entrance Exam Results</a></li>
                        @endif
                        <li><a href="{{ route('landing.contact') }}">Admissions Contact</a></li>
                        @guest
                            <li><a href="{{ route('login') }}">Staff & Student Portal</a></li>
                        @else
                            <li><a href="{{ route('dashboard') }}">Control Dashboard</a></li>
                        @endguest
                    </ul>
                </div>

                <div>
                    <h3>Contact Information</h3>
                    <p class="footer-p">{{ !empty($settings['address']) ? $settings['address'] : 'Ward No. 3, Main Highway Corridor, Itahari-5, Sunsari, Koshi Province, Nepal' }}</p>
                    <p class="footer-p">Phone: {{ !empty($settings['phone']) ? $settings['phone'] : '+977-25-560000' }}<br>WhatsApp: {{ !empty($settings['landing_whatsapp']) ? $settings['landing_whatsapp'] : '+977-9800000000' }}</p>
                    <p class="footer-p">Email: {{ !empty($settings['system_email']) ? $settings['system_email'] : 'info@apexschool.edu.np' }}</p>
                </div>

                <div>
                    <h3>Campus Hours</h3>
                    <p class="footer-p">{{ !empty($settings['landing_hours_sun_thu']) ? $settings['landing_hours_sun_thu'] : 'Sunday – Thursday: 9:00 AM – 4:00 PM' }}</p>
                    <p class="footer-p">{{ !empty($settings['landing_hours_fri']) ? $settings['landing_hours_fri'] : 'Friday: 9:00 AM – 1:30 PM' }}</p>
                    <p class="footer-p" style="color: #ef4444;">{{ !empty($settings['landing_hours_sat']) ? $settings['landing_hours_sat'] : 'Saturday: Closed' }}</p>
                </div>
            </div>

            <div class="footer-bottom">
                <div>
                    &copy; {{ date('Y') }} {{ $settings['system_name'] ?? 'Apex Model Secondary School' }}. All Rights Reserved.
                    <a href="https://www.sovryxtech.com.np/" target="_blank" rel="noopener noreferrer" title="Sovryx Tech" style="display: inline-flex; align-items: center; gap: 6px; margin-left: 10px; opacity: 0.9; color: inherit; text-decoration: none;">
                        <span>&bull; Powered by</span>
                        <img src="{{ asset('assets/images/brand/sovryx-icon.png') }}" alt="Sovryx Tech" style="height: 18px; width: auto; background: #ffffff; border-radius: 4px; padding: 1px 2px;">
                        <strong>Sovryx Tech</strong>
                    </a>
                </div>
                <div>
                    @auth
                        <a href="{{ route('dashboard') }}" class="footer-portal-btn footer-portal-btn-auth">
                            <x-icon name="layout-dashboard" size="15" />
                            <span>Open Control Dashboard</span>
                        </a>
                    @else
                        <a href="{{ route('login') }}" class="footer-portal-btn">
                            <x-icon name="lock" size="15" />
                            <span>Staff & Student ERP Portal</span>
                        </a>
                    @endauth
                </div>
            </div>
        </div>
    </footer>

    <!-- Optical Toroidal Lens Filters for Mobile-Only Liquid Glass Dock -->
    <svg width="0" height="0" style="position:absolute;pointer-events:none;opacity:0;" aria-hidden="true">
        <defs>
            <filter id="sms-liquid-glass-lens" x="-5%" y="-5%" width="110%" height="110%" color-interpolation-filters="sRGB">
                <feImage id="sms-glass-refraction-map" x="0" y="0" width="100%" height="100%" preserveAspectRatio="none" result="lensMap" />
                <feGaussianBlur in="SourceGraphic" stdDeviation="0.4" result="blurred" />
                <feDisplacementMap in="blurred" in2="lensMap" scale="24" xChannelSelector="R" yChannelSelector="G" result="refracted" />
            </filter>
            <filter id="sms-liquid-glass-pill-lens" x="-8%" y="-8%" width="116%" height="116%" color-interpolation-filters="sRGB">
                <feImage id="sms-glass-pill-refraction-map" x="0" y="0" width="100%" height="100%" preserveAspectRatio="none" result="pillMap" />
                <feGaussianBlur in="SourceGraphic" stdDeviation="0.25" result="pillBlur" />
                <feDisplacementMap in="pillBlur" in2="pillMap" scale="32" xChannelSelector="R" yChannelSelector="G" result="pillRefracted" />
            </filter>
        </defs>
    </svg>

    <!-- Mobile-Only Liquid Glass Bottom Navigation Dock -->
    <nav class="mobile-bottom-dock" aria-label="Mobile navigation">
        <ul class="dock-items">
            <li class="dock-item"><a href="{{ route('landing.home') }}" class="{{ request()->routeIs('landing.home') ? 'active' : '' }}">
                <x-icon name="home" size="20" />
                <span>Home</span>
            </a></li>
            <li class="dock-item"><a href="{{ route('landing.about') }}" class="{{ request()->routeIs('landing.about') ? 'active' : '' }}">
                <x-icon name="info" size="20" />
                <span>About</span>
            </a></li>
            <li class="dock-item"><a href="{{ route('landing.events') }}" class="{{ request()->routeIs('landing.events') ? 'active' : '' }}">
                <x-icon name="calendar" size="20" />
                <span>Events</span>
            </a></li>
            @if(($settings['entrance_results_visible'] ?? '0') === '1')
            <li class="dock-item"><a href="{{ route('admissions.results') }}" class="{{ request()->routeIs('admissions.results*') ? 'active' : '' }}">
                <x-icon name="clipboard-check" size="20" />
                <span>Results</span>
            </a></li>
            @endif
            <li class="dock-item"><a href="{{ route('landing.contact') }}" class="{{ request()->routeIs('landing.contact') ? 'active' : '' }}">
                <x-icon name="mail" size="20" />
                <span>Contact</span>
            </a></li>
        </ul>
    </nav>

    <!-- Global Modal Handlers -->
    <div id="modalBackdrop" class="modal-backdrop" onclick="closeModal()"></div>
    <div id="modalWindow" class="modal-window">
        <div id="modalBody" class="modal-body"></div>
    </div>

    <script src="{{ asset('assets/js/liquid_glass.js') }}?v={{ @filemtime(public_path('assets/js/liquid_glass.js')) }}"></script>
    <script src="{{ asset('landing_assets/js/main.js') }}"></script>
    @stack('scripts')
</body>
</html>
