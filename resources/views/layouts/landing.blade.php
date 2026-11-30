<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Apex Model Secondary School - Excellence in Academics, Leadership & Integrity')</title>
    <meta name="description" content="@yield('meta_description', 'Apex Model Secondary School established 2052 B.S. in Koshi Province, Nepal. Premier academic institution offering Early Childhood to Senior Secondary 10+2 programs.')">
    <meta name="theme-color" content="#0A1931">

    <!-- Favicon -->
    <link rel="icon" type="image/png" href="{{ asset('landing_assets/icons/icon-192.png') }}">
    <link rel="apple-touch-icon" href="{{ asset('landing_assets/icons/icon-192.png') }}">

    <!-- Google Fonts & Original School-Demo Stylesheet -->
    <link rel="stylesheet" href="{{ asset('landing_assets/css/style.css') }}">
    @yield('extra_css')
</head>
<body>

    <!-- Floating Pill Navigation Header (Exact School-Demo UI) -->
    <header class="site-header">
        <div class="header-inner">
            <a href="{{ route('landing.home') }}" class="brand-block">
                <img src="{{ asset('landing_assets/images/logo.png') }}" alt="Apex Model Secondary School Crest" class="brand-crest">
                <div class="brand-text-block">
                    <div class="brand-title">{{ $settings['system_name'] ?? 'Apex Model Secondary School' }}</div>
                    <span class="brand-subtitle">Estd. {{ $settings['established_year'] ?? '2052 B.S. (1995 A.D.)' }} • Koshi Province</span>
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
                        <img src="{{ asset('landing_assets/images/logo.png') }}" alt="{{ $settings['system_name'] ?? 'Apex Model School' }} Logo">
                        <h2>{{ $settings['system_name'] ?? 'Apex Model School' }}</h2>
                    </div>
                    <p class="footer-p prose-constrained-sm">{{ $settings['system_name'] ?? 'Apex Model Secondary School' }} (Estd. {{ $settings['established_year'] ?? '2052 B.S.' }}) is committed to academic rigor, leadership formation, and character integrity approved by NEB and Ministry of Education, Nepal.</p>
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
                    <p class="footer-p">{{ $settings['address'] ?? 'Ward No. 3, Main Highway Corridor, Itahari-5, Sunsari, Koshi Province, Nepal' }}</p>
                    <p class="footer-p">Phone: {{ $settings['phone'] ?? '+977-25-560000' }}<br>WhatsApp: +977-9800000000</p>
                    <p class="footer-p">Email: {{ $settings['system_email'] ?? 'info@apexschool.edu.np' }}</p>
                </div>

                <div>
                    <h3>Campus Hours</h3>
                    <p class="footer-p">Sunday – Thursday: 9:00 AM – 4:00 PM</p>
                    <p class="footer-p">Friday: 9:00 AM – 1:30 PM</p>
                    <p class="footer-p" style="color: #ef4444;">Saturday: Closed</p>
                </div>
            </div>

            <div class="footer-bottom">
                <div>© {{ date('Y') }} {{ $settings['system_name'] ?? 'Apex Model Secondary School' }}. All Rights Reserved.</div>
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

    <!-- Optical Lens Filter for Mobile-Only Liquid Glass Dock -->
    <svg width="0" height="0" style="position:absolute;pointer-events:none;opacity:0;" aria-hidden="true">
        <defs>
            <filter id="sms-liquid-glass-lens" x="-5%" y="-5%" width="110%" height="110%" color-interpolation-filters="sRGB">
                <feTurbulence type="fractalNoise" baseFrequency="0.012 0.018" numOctaves="2" seed="7" result="noise" />
                <feGaussianBlur in="noise" stdDeviation="1.2" result="softNoise" />
                <feDisplacementMap in="SourceGraphic" in2="softNoise" scale="3" xChannelSelector="R" yChannelSelector="G" />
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

    <script src="{{ asset('landing_assets/js/main.js') }}"></script>
    @stack('scripts')
</body>
</html>
