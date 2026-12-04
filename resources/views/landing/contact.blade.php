@extends('layouts.landing')

@php
    $schoolName = !empty($settings['system_name']) ? $settings['system_name'] : 'Apex Model Secondary School';
    $schoolAddress = !empty($settings['address']) ? $settings['address'] : 'Campus Administration Desk';
    $mapQuery = urlencode(!empty($settings['address']) ? $settings['address'] : 'Sunsari, Koshi Province, Nepal');
    $admissionsOpen = ($settings['admissions_open'] ?? '1') === '1';
@endphp

@section('title', 'Contact & Admissions Desk - ' . $schoolName)
@section('meta_description', 'Contact ' . $schoolName . ' admissions office' . (!empty($settings['address']) ? ' in ' . $settings['address'] : '') . '. Enquire about admissions, campus visits, and academic programs.')

@section('extra_css')
<style>
    .contact-grid-layout {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 2.5rem;
    }
    @media (max-width: 900px) {
        .contact-grid-layout { grid-template-columns: 1fr; }
    }
    .contact-card-wrap {
        background-color: var(--surface-white);
        border-radius: var(--radius-lg);
        border: 1px solid var(--border-subtle);
        padding: 2.25rem;
        box-shadow: var(--shadow-sm);
    }
    .form-label {
        font-size: 0.8125rem;
        font-weight: 700;
        color: var(--primary-navy);
        display: block;
        margin-bottom: 0.35rem;
    }
    .form-control {
        width: 100%;
        padding: 0.75rem 0.9rem;
        border-radius: var(--radius-sm);
        border: 1px solid var(--border-subtle);
        font-size: 0.9375rem;
        outline: none;
        background-color: #fafafa;
        transition: border-color var(--transition-fast), background-color var(--transition-fast);
        box-sizing: border-box;
    }
    .form-control:focus {
        border-color: var(--accent-blue);
        background-color: #ffffff;
    }
    .info-item {
        padding-bottom: 1.2rem;
        border-bottom: 1px solid var(--border-subtle);
    }
    .info-item:last-child {
        border-bottom: none;
        padding-bottom: 0;
    }
</style>
@endsection

@section('content')
    <!-- Page Header Banner (Exact School-Demo) -->
    <section class="section section-alt" style="padding: 6.5rem 0 2rem 0;">
        <div class="container">
            <div style="text-align: center;">
                <span class="section-tag">Admissions Office</span>
                <h1 class="section-h2" style="margin-top: 0.25rem;">Contact & Admissions Desk</h1>
                <p class="section-desc prose-constrained">Reach out to our administration desk for inquiries regarding admissions, campus visits, or academic programs.</p>
            </div>
        </div>
    </section>

    <!-- Main Content (Exact School-Demo) -->
    <main class="section">
        <div class="container">
            <div class="contact-grid-layout">
                
                <!-- Inquiry Form (Left Column) -->
                <div class="contact-card-wrap scroll-anim" data-anim="left">
                    <h2 style="font-size: 1.3rem; font-weight: 800; color: var(--primary-navy); margin-bottom: 0.4rem;">Send an Inquiry</h2>
                    <p style="font-size: 0.875rem; color: var(--text-body); margin-bottom: 1.5rem;">Submit your details below and our admissions desk will get back to you.</p>

                    @if(!$admissionsOpen)
                        <div style="background-color: #fffbeb; border: 1px solid #fcd34d; color: #92400e; padding: 0.9rem 1rem; border-radius: var(--radius-sm); margin-bottom: 1.25rem; font-size: 0.875rem;">
                            <strong>Admissions Notice:</strong> Online admissions are currently closed for this cycle. You may still submit a general inquiry below and our administration desk will respond.
                        </div>
                    @endif

                    @if(session('success_msg'))
                        <div role="status" style="background-color: #f0fdf4; border: 1px solid #86efac; color: #166534; padding: 1rem; border-radius: var(--radius-sm); margin-bottom: 1.25rem; font-size: 0.9rem;">
                            {{ session('success_msg') }}
                        </div>
                    @endif

                    @if(isset($errors) && $errors->any())
                        <div role="alert" style="background-color: #fef2f2; border: 1px solid #fca5a5; color: #991b1b; padding: 1rem; border-radius: var(--radius-sm); margin-bottom: 1.25rem; font-size: 0.9rem;">
                            <ul style="margin: 0; padding-left: 1.2rem;">
                                @foreach($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    <form action="{{ route('landing.submit_inquiry') }}" method="POST" style="display: flex; flex-direction: column; gap: 1.1rem;">
                        @csrf

                        <div>
                            <label class="form-label" for="full_name">Full Name *</label>
                            <input type="text" name="full_name" id="full_name" class="form-control" maxlength="255" placeholder="e.g. Ramesh Kumar Adhikari" value="{{ old('full_name') }}" aria-invalid="{{ isset($errors) && $errors->has('full_name') ? 'true' : 'false' }}" required>
                        </div>

                        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem;" class="admin-grid-2col">
                            <div>
                                <label class="form-label" for="phone">Phone / Mobile *</label>
                                <input type="tel" name="phone" id="phone" class="form-control" maxlength="100" placeholder="+977-9800000000" value="{{ old('phone') }}" aria-invalid="{{ isset($errors) && $errors->has('phone') ? 'true' : 'false' }}" required>
                            </div>
                            <div>
                                <label class="form-label" for="email">Email Address</label>
                                <input type="email" name="email" id="email" class="form-control" maxlength="255" placeholder="name@example.com" value="{{ old('email') }}" aria-invalid="{{ isset($errors) && $errors->has('email') ? 'true' : 'false' }}">
                            </div>
                        </div>

                        <div>
                            <label class="form-label" for="academic_level">Seeking Admission Level</label>
                            <select name="academic_level" id="academic_level" class="form-control" aria-invalid="{{ isset($errors) && $errors->has('academic_level') ? 'true' : 'false' }}">
                                <option value="Pre-Primary & Primary (PG - Grade 5)" @selected(old('academic_level') === 'Pre-Primary & Primary (PG - Grade 5)')>Pre-Primary & Primary (PG - Grade 5)</option>
                                <option value="Lower Secondary (Grades 6 - 8)" @selected(old('academic_level') === 'Lower Secondary (Grades 6 - 8)')>Lower Secondary (Grades 6 - 8)</option>
                                <option value="Secondary SEE (Grades 9 & 10)" @selected(old('academic_level') === 'Secondary SEE (Grades 9 & 10)')>Secondary SEE (Grades 9 & 10)</option>
                                <option value="Senior Secondary 10+2 Science" @selected(old('academic_level') === 'Senior Secondary 10+2 Science')>Senior Secondary 10+2 Science</option>
                                <option value="Senior Secondary 10+2 Management" @selected(old('academic_level') === 'Senior Secondary 10+2 Management')>Senior Secondary 10+2 Management</option>
                                <option value="Senior Secondary 10+2 Humanities" @selected(old('academic_level') === 'Senior Secondary 10+2 Humanities')>Senior Secondary 10+2 Humanities</option>
                            </select>
                        </div>

                        <div>
                            <label class="form-label" for="message">Inquiry Message *</label>
                            <textarea name="message" id="message" rows="4" maxlength="2000" class="form-control" placeholder="Write your inquiry or question here..." aria-invalid="{{ isset($errors) && $errors->has('message') ? 'true' : 'false' }}" required>{{ old('message') }}</textarea>
                        </div>

                        <button type="submit" class="btn btn-primary" style="width: 100%; height: 44px; margin-top: 0.25rem;">
                            Submit inquiry
                        </button>
                    </form>
                </div>

                <!-- Campus Details & Map (Right Column) -->
                <div class="contact-card-wrap scroll-anim" data-anim="right" style="display: flex; flex-direction: column; justify-content: space-between;">
                    <div>
                        <h2 style="font-size: 1.3rem; font-weight: 800; color: var(--primary-navy); margin-bottom: 1.25rem;">Campus Information</h2>

                        <div style="display: flex; flex-direction: column; gap: 1.25rem;">
                            <div class="info-item">
                                <span style="font-size: 0.75rem; font-weight: 700; color: var(--text-muted); text-transform: uppercase; letter-spacing: 0.05em;">Address & Location</span>
                                <div style="font-size: 0.95rem; font-weight: 700; color: var(--primary-navy); margin-top: 0.2rem;">{{ $schoolName }}</div>
                                <div style="font-size: 0.875rem; color: var(--text-body);">{{ $schoolAddress }}</div>
                            </div>

                            <div class="info-item">
                                <span style="font-size: 0.75rem; font-weight: 700; color: var(--text-muted); text-transform: uppercase; letter-spacing: 0.05em;">Telephone & Email</span>
                                <div style="font-size: 0.875rem; color: var(--text-body); margin-top: 0.2rem;">
                                    Phone:
                                    @if(!empty($settings['phone']))
                                        <a href="tel:{{ preg_replace('/[^0-9+]/', '', $settings['phone']) }}" style="font-weight: 700; color: var(--primary-navy); text-decoration: none;">{{ $settings['phone'] }}</a>
                                    @else
                                        <strong>Not Configured</strong>
                                    @endif
                                </div>
                                <div style="font-size: 0.875rem; color: var(--text-body); overflow-wrap: anywhere;">
                                    Email:
                                    @if(!empty($settings['system_email']))
                                        <a href="mailto:{{ $settings['system_email'] }}" style="font-weight: 700; color: var(--primary-navy); text-decoration: none;">{{ $settings['system_email'] }}</a>
                                    @else
                                        <strong>Not Configured</strong>
                                    @endif
                                </div>
                            </div>

                            <div class="info-item">
                                <span style="font-size: 0.75rem; font-weight: 700; color: var(--text-muted); text-transform: uppercase; letter-spacing: 0.05em;">Office Operating Hours</span>
                                <div style="font-size: 0.875rem; color: var(--text-body); margin-top: 0.2rem;">Sunday – Thursday: <strong>{{ !empty($settings['landing_hours_sun_thu']) ? $settings['landing_hours_sun_thu'] : '9:00 AM – 4:00 PM (NPT)' }}</strong></div>
                                <div style="font-size: 0.875rem; color: var(--text-body);">Friday: <strong>{{ !empty($settings['landing_hours_fri']) ? $settings['landing_hours_fri'] : '9:00 AM – 1:30 PM (NPT)' }}</strong></div>
                                <div style="font-size: 0.8rem; color: var(--text-muted); margin-top: 0.15rem;">{{ !empty($settings['landing_hours_sat']) ? $settings['landing_hours_sat'] : 'Saturday: Closed and official Nepalese public holidays.' }}</div>
                            </div>
                        </div>
                    </div>

                    <div style="margin-top: 1.5rem; height: 220px; border-radius: var(--radius-md); overflow: hidden; border: 1px solid var(--border-subtle);">
                        <iframe title="Campus Location Map - {{ $schoolName }}" src="https://maps.google.com/maps?q={{ $mapQuery }}&t=&z=13&ie=UTF8&iwloc=&output=embed" width="100%" height="100%" style="border:0;" allowfullscreen="" loading="lazy"></iframe>
                    </div>
                </div>

            </div>
        </div>
    </main>
@endsection
