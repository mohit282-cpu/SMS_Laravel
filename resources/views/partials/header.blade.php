<div id="page-header" class="page-header sms-page-header">
    <div class="d-flex flex-wrap align-items-center justify-content-between">
        <div>
            <h1 class="sms-page-title">@yield('page_title')</h1>
            <nav aria-label="{{ __('Breadcrumb') }}">
                <ol class="sms-breadcrumb">
                    <li><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
                    @if(!Route::is('dashboard') && !Route::is('home'))
                        <li aria-hidden="true">/</li>
                        <li aria-current="page" class="font-weight-medium text-dark">@yield('page_title')</li>
                    @endif
                    <li aria-hidden="true" class="d-none d-md-inline">&bull;</li>
                    <li class="d-none d-md-inline">{{ app(\App\Services\BikramSambatService::class)->today()['bs_date'] }} BS ({{ date('M j, Y') }})</li>
                </ol>
            </nav>
        </div>

        <div class="d-none d-sm-flex align-items-center mt-2 mt-sm-0">
            @if(Qs::userIsSuperAdmin())
                <a href="{{ route('academic_years.index') }}" class="sms-session-context">
                    {{ __('Session') }}: <strong class="text-dark">{{ Qs::formatNumber(Qs::getCurrentSession()) }}</strong>
                </a>
            @else
                <span class="sms-session-context">
                    {{ __('Session') }}: <strong class="text-dark">{{ Qs::formatNumber(Qs::getCurrentSession()) }}</strong>
                </span>
            @endif
        </div>

        {{-- Universal Search (Super Admin & Admin only) --}}
        @if(Qs::userIsSuperAdmin() || Qs::userIsAdmin())
        <div class="d-none d-sm-flex ml-3">
            <div class="dropdown position-relative">
                <a href="#" class="sms-universal-search-toggle d-flex align-items-center text-decoration-none" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false" aria-label="{{ __('Universal Search') }}">
                    <i class="icon-search4 text-white-50" style="font-size: 1.1rem;"></i>
                    <span class="sms-search-result-count badge badge-pill badge-light text-dark font-size-xs d-none ml-2">0</span>
                </a>
                <div class="dropdown-menu dropdown-menu-right sms-universal-search-dropdown p-0" style="min-width: 320px; max-width: 420px;" x-placement="bottom-end">
                    <div class="dropdown-header bg-light py-2 px-3 border-bottom">
                        <div class="d-flex align-items-center justify-content-between">
                            <span class="font-weight-semibold text-dark small">{{ __('Universal Search') }}</span>
                            <a href="#" class="text-muted small text-decoration-none" aria-label="{{ __('Clear') }}">{{ __('Clear') }}</a>
                        </div>
                    </div>
                    <div class="p-2">
                        <div class="position-relative">
                            <input type="search" id="sms-universal-search" class="form-control form-control-sm" placeholder="{{ __('Search students, staff, classes, books...') }}" aria-label="{{ __('Universal Search') }}" autocomplete="off">
                            <i class="icon-search4 sms-search-icon position-absolute top-0 mt-2 mr-2 text-muted" aria-hidden="true"></i>
                        </div>
                    </div>
                    <div class="sms-search-results p-0" style="max-height: 340px; overflow-y: auto;">
                        <!-- Results injected via JS -->
                    </div>
                    <div class="sms-search-empty p-3 text-center d-none">
                        <i class="icon-search4 text-muted" style="font-size: 2rem; opacity: 0.5;"></i>
                        <p class="text-muted small mt-2 mb-0">{{ __('No results found') }}</p>
                    </div>
                </div>
            </div>
        </div>
        @endif
    </div>
</div>
