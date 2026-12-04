@extends('layouts.master')
@section('page_title', __('My Account'))
@section('content')

    <div class="card">
        <div class="card-header header-elements-inline">
            <h2 class="card-title font-weight-bold mb-0" style="font-size: 1.1rem;">{{ __('My Account Settings') }}</h2>
            {!! Qs::getPanelOptions() !!}
        </div>

        <div class="card-body">
            <ul class="nav nav-tabs nav-tabs-highlight">
                <li class="nav-item"><a href="#change-pass" class="nav-link active" data-toggle="tab">{{ __('Password') }} {{ __('Update') }}</a></li>
                @if(Qs::userIsPTA())
                    <li class="nav-item"><a href="#edit-profile" class="nav-link" data-toggle="tab"><i class="icon-plus2"></i> {{ __('My Profile') }}</a></li>
                @endif
                <li class="nav-item"><a href="#pwa-notifications" class="nav-link" data-toggle="tab"><i class="icon-bell2 mr-1"></i> {{ __('Notifications') }}</a></li>
            </ul>

            <div class="tab-content">
                <div class="tab-pane fade show active" id="change-pass">
                    <div class="row">
                        <div class="col-md-8">
                            <form method="post" action="{{ route('my_account.change_pass') }}">
                                @csrf @method('put')

                                <div class="form-group row">
                                    <label for="current_password" class="col-lg-3 col-form-label font-weight-semibold">{{ __('Current Password') }} <span class="text-danger">*</span></label>
                                    <div class="col-lg-9 position-relative">
                                        <input id="current_password" name="current_password" required type="password" class="form-control" data-toggle-password>
                                        <button type="button" class="sms-password-toggle" aria-label="{{ __('Show password') }}" title="{{ __('Show password') }}">
                                            <i class="icon-eye" aria-hidden="true"></i>
                                        </button>
                                    </div>
                                </div>

                                <div class="form-group row">
                                    <label for="password" class="col-lg-3 col-form-label font-weight-semibold">{{ __('New Password') }} <span class="text-danger">*</span></label>
                                    <div class="col-lg-9 position-relative">
                                        <input id="password" name="password" required type="password" class="form-control" data-toggle-password>
                                        <button type="button" class="sms-password-toggle" aria-label="{{ __('Show password') }}" title="{{ __('Show password') }}">
                                            <i class="icon-eye" aria-hidden="true"></i>
                                        </button>
                                    </div>
                                </div>

                                <div class="form-group row">
                                    <label for="password_confirmation" class="col-lg-3 col-form-label font-weight-semibold">{{ __('Confirm Password') }} <span class="text-danger">*</span></label>
                                    <div class="col-lg-9 position-relative">
                                        <input id="password_confirmation" name="password_confirmation" required type="password" class="form-control" data-toggle-password>
                                        <button type="button" class="sms-password-toggle" aria-label="{{ __('Show password') }}" title="{{ __('Show password') }}">
                                            <i class="icon-eye" aria-hidden="true"></i>
                                        </button>
                                    </div>
                                </div>

                                <div class="text-right">
                                    <button type="submit" class="btn btn-danger">{{ __('Submit') }} <i class="icon-paperplane ml-2"></i></button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
                @if(Qs::userIsPTA())
                    <div class="tab-pane fade" id="edit-profile">
                        <div class="row">
                            <div class="col-md-6">
                                <form enctype="multipart/form-data" method="post" action="{{ route('my_account.update') }}">
                                    @csrf @method('put')

                                    <div class="form-group row">
                                        <label for="name" class="col-lg-3 col-form-label font-weight-semibold">{{ __('Name') }}</label>
                                        <div class="col-lg-9">
                                            <input disabled="disabled" id="name" class="form-control" type="text" value="{{ $my->name }}">
                                        </div>
                                    </div>

                                    @if($my->username)
                                        <div class="form-group row">
                                            <label for="username" class="col-lg-3 col-form-label font-weight-semibold">{{ __('Username') }}</label>
                                            <div class="col-lg-9">
                                                <input disabled="disabled" id="username" class="form-control" type="text" value="{{ $my->username }}">
                                            </div>
                                        </div>

                                    @else

                                        <div class="form-group row">
                                            <label for="username" class="col-lg-3 col-form-label font-weight-semibold">{{ __('Username') }} </label>
                                            <div class="col-lg-9">
                                                <input id="username" name="username" type="text" class="form-control" >
                                            </div>
                                        </div>
                                    @endif

                                    <div class="form-group row">
                                        <label for="email" class="col-lg-3 col-form-label font-weight-semibold">{{ __('Email') }} </label>
                                        <div class="col-lg-9">
                                            <input id="email" value="{{ $my->email }}" name="email" type="email" class="form-control" >
                                        </div>
                                    </div>

                                    <div class="form-group row">
                                        <label for="phone" class="col-lg-3 col-form-label font-weight-semibold">{{ __('Phone') }} </label>
                                        <div class="col-lg-9">
                                            <input id="phone" value="{{ $my->phone }}" name="phone" type="text" class="form-control" >
                                        </div>
                                    </div>

                                    <div class="form-group row">
                                        <label for="phone2" class="col-lg-3 col-form-label font-weight-semibold">{{ __('Telephone') }} </label>
                                        <div class="col-lg-9">
                                            <input id="phone2" value="{{ $my->phone2 }}" name="phone2" type="text" class="form-control" >
                                        </div>
                                    </div>

                                    <div class="form-group row">
                                        <label for="address" class="col-lg-3 col-form-label font-weight-semibold">{{ __('Address') }} </label>
                                        <div class="col-lg-9">
                                            <input id="address" value="{{ $my->address }}" name="address" type="text" class="form-control" >
                                        </div>
                                    </div>

                                    <div class="form-group row">
                                        <label for="locale" class="col-lg-3 col-form-label font-weight-semibold">{{ __('Language') }} </label>
                                        <div class="col-lg-9">
                                            <select id="locale" name="locale" class="form-control select">
                                                <option value="ne" {{ (old('locale', $my->locale ?? app()->getLocale()) == 'ne') ? 'selected' : '' }}>{{ __('Nepali') }}</option>
                                                <option value="en" {{ (old('locale', $my->locale ?? app()->getLocale()) == 'en') ? 'selected' : '' }}>{{ __('English') }}</option>
                                            </select>
                                        </div>
                                    </div>

                                    <div class="form-group row">
                                        <label for="calendar_display" class="col-lg-3 col-form-label font-weight-semibold">{{ __('Calendar Display') }} </label>
                                        <div class="col-lg-9">
                                            <select id="calendar_display" name="calendar_display" class="form-control select">
                                                <option value="default" {{ (old('calendar_display', $my->calendar_display ?? 'default') == 'default') ? 'selected' : '' }}>{{ __('System Default') }}</option>
                                                <option value="both" {{ (old('calendar_display', $my->calendar_display) == 'both') ? 'selected' : '' }}>{{ __('Both (BS & AD Dual Display)') }}</option>
                                                <option value="bs" {{ (old('calendar_display', $my->calendar_display) == 'bs') ? 'selected' : '' }}>{{ __('Bikram Sambat (BS Only)') }}</option>
                                                <option value="ad" {{ (old('calendar_display', $my->calendar_display) == 'ad') ? 'selected' : '' }}>{{ __('Gregorian (AD Only)') }}</option>
                                            </select>
                                        </div>
                                    </div>

                                    <div class="form-group row">
                                        <label class="col-lg-3 col-form-label font-weight-semibold">{{ __('Photo') }} </label>
                                        <div class="col-lg-9">
                                            <input accept="image/*" type="file" name="photo" class="form-input-styled" data-fouc>
                                        </div>
                                    </div>

                                    <div class="text-right">
                                        <button type="submit" class="btn btn-danger">{{ __('Submit') }} <i class="icon-paperplane ml-2"></i></button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                @endif

                <div class="tab-pane fade" id="pwa-notifications">
                    <div class="row">
                        <div class="col-lg-8 col-md-10">
                            <div class="card pwa-push-card shadow-sm" id="pwa-push-card">
                                <div class="card-header pwa-push-header d-flex flex-wrap align-items-center justify-content-between gap-2">
                                    <div class="d-flex align-items-center">
                                        <img src="{{ asset('assets/images/icons/icon-192x192.png') }}" alt="{{ Qs::getSystemName() }}" class="pwa-push-icon mr-3">
                                        <div>
                                            <h3 class="card-title font-weight-bold mb-0 pwa-push-title">{{ __('Push Notifications') }}</h3>
                                            <span class="pwa-push-subtitle">{{ __('Real-time school notices, events & alerts on this device') }}</span>
                                        </div>
                                    </div>
                                    <div class="pwa-push-badges d-flex flex-wrap align-items-center">
                                        <span class="badge badge-secondary mr-1" id="pwa-push-permission-badge">{{ __('Checking...') }}</span>
                                        <span class="badge badge-secondary" id="pwa-push-status-badge">{{ __('Checking...') }}</span>
                                    </div>
                                </div>

                                <div class="card-body">
                                    <p id="pwa-push-msg" class="pwa-push-helper mb-3">
                                        {{ __('Enable browser notifications to receive timely school notices, calendar announcements, and library updates.') }}
                                    </p>

                                    <div id="pwa-push-feedback" class="alert border-0 pwa-push-feedback mb-3" style="display: none;" role="status"></div>

                                    <div id="pwa-push-blocked-guide" class="pwa-push-guide mb-3" style="display: none;">
                                        <div class="d-flex align-items-start">
                                            <i class="icon-blocked mr-2 mt-1 text-danger"></i>
                                            <div>
                                                <div class="font-weight-semibold text-dark">{{ __('Notifications are blocked in your browser') }}</div>
                                                <div class="font-size-sm text-muted">{{ __('Enable in browser site settings (click the lock/tune icon in the address bar, set Notifications to Allow, then reload this page).') }}</div>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="pwa-push-device-note mb-3">
                                        <i class="icon-info22 mr-2"></i>
                                        <span>{{ __('Subscriptions are device-specific. Enabling alerts here registers only this browser.') }}</span>
                                    </div>

                                    <div class="pwa-push-actions d-flex flex-wrap align-items-center">
                                        <button type="button" class="btn btn-primary pwa-push-btn" id="pwa-btn-enable-push">
                                            <i class="icon-bell mr-1"></i> {{ __('Enable Notifications') }}
                                        </button>
                                        <button type="button" class="btn btn-outline-primary pwa-push-btn mr-2" id="pwa-btn-test-push" style="display: none;">
                                            <i class="icon-paperplane mr-1"></i> {{ __('Send Test') }}
                                        </button>
                                        <button type="button" class="btn btn-outline-danger pwa-push-btn" id="pwa-btn-disable-push" style="display: none;">
                                            <i class="icon-bell-cross mr-1"></i> {{ __('Disable') }}
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

@endsection
