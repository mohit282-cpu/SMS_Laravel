@extends('layouts.landing')

@section('title', ($settings['system_name'] ?? 'Apex Model Secondary School') . ' - Official Campus Portal')
@section('meta_description', 'Official portal of Apex Model Secondary School. Excellence in Early Childhood, Primary, Lower Secondary, Secondary, and 10+2 Education in Koshi Province, Nepal.')

@section('content')
    <!-- Dynamic Hero Section with Real Campus Drone Video (Exact School-Demo) -->
    @php
        $heroVideoPath = !empty($settings['hero_video_url']) ? $settings['hero_video_url'] : 'landing_assets/videos/hero-drone.mp4';
        $heroPosterPath = !empty($settings['hero_poster_url']) ? $settings['hero_poster_url'] : 'landing_assets/images/facilities/robotics_lab.jpg';
        $heroVideoSrc = str_starts_with($heroVideoPath, 'http') ? $heroVideoPath : asset($heroVideoPath);
        $heroPosterSrc = str_starts_with($heroPosterPath, 'http') ? $heroPosterPath : asset($heroPosterPath);
        $heroBadgeText = !empty($settings['hero_badge_text']) ? $settings['hero_badge_text'] : 'Admissions open for academic session 2083/84 B.S.';
        $heroCtaPrimary = !empty($settings['hero_cta_primary_text']) ? $settings['hero_cta_primary_text'] : 'Explore campus life & events';
        $heroCtaSecondary = !empty($settings['hero_cta_secondary_text']) ? $settings['hero_cta_secondary_text'] : 'Admissions inquiry';
    @endphp
    <section class="hero-section">
        <video class="hero-video-bg" autoplay loop muted playsinline poster="{{ $heroPosterSrc }}">
            <source src="{{ $heroVideoSrc }}" type="video/mp4">
        </video>
        <div class="hero-overlay"></div>
        <div class="container">
            <div class="hero-content">
                @if(($settings['admissions_open'] ?? '1') == '1')
                    <div class="hero-badge-pill">
                        {{ $heroBadgeText }}
                    </div>
                @endif

                @php
                    $heroTitle = !empty($settings['hero_title']) ? $settings['hero_title'] : 'Inspiring Academic Excellence, Leadership & Character.';
                    $heroSubtitle = !empty($settings['hero_subtitle']) ? $settings['hero_subtitle'] : 'Nurturing young minds from Early Childhood through Grade 12 with forward-thinking STEM laboratories, comprehensive humanities, and dedicated character discipline in Koshi Province.';
                @endphp

                <h1 class="hero-h1">
                    @if(str_contains($heroTitle, ','))
                        @php [$heroLead, $heroTail] = explode(',', $heroTitle, 2); @endphp
                        {{ trim($heroLead) }},<br><span>{{ trim($heroTail) }}</span>
                    @else
                        {{ $heroTitle }}
                    @endif
                </h1>

                <p class="hero-body-text prose-constrained">
                    {{ $heroSubtitle }}
                </p>

                <div class="hero-cta-group">
                    <a href="{{ route('landing.events') }}" class="btn btn-primary">
                        {{ $heroCtaPrimary }}
                    </a>
                    <a href="{{ route('landing.contact') }}" class="btn btn-gold">
                        {{ $heroCtaSecondary }}
                    </a>
                </div>
            </div>
        </div>
    </section>

    <!-- Rolling Metrics Counter Strip (Exact School-Demo) -->
    @if(($settings['show_metrics_section'] ?? '1') === '1')
    @php
        $parseMetric = function (?string $raw, string $fallbackNum, string $fallbackSuffix) {
            if (empty($raw)) {
                return [$fallbackNum, $fallbackSuffix];
            }
            $clean = str_replace(',', '', trim($raw));
            if (preg_match('/^(\d+(?:\.\d+)?)\s*(.*)$/', $clean, $m)) {
                return [$m[1], $m[2] !== '' ? $m[2] : $fallbackSuffix];
            }
            return [$fallbackNum, $fallbackSuffix];
        };
        [$heritageNum, $heritageSuffix] = $parseMetric($settings['stat_experience'] ?? null, (string) ($settings['stats_heritage_years'] ?? 30), '+');
        [$studentsNum, $studentsSuffix] = $parseMetric($settings['stat_students'] ?? null, (string) ($settings['stats_enrolled_scholars'] ?? 1400), '+');
        [$passNum, $passSuffix] = $parseMetric($settings['stat_pass_rate'] ?? null, (string) ($settings['stats_pass_rate'] ?? 100), '%');
        [$teachersNum, $teachersSuffix] = $parseMetric($settings['stat_teachers'] ?? null, (string) ($settings['stats_faculty_count'] ?? 65), '+');

        $heritageLabel = !empty($settings['stat_experience_label']) ? $settings['stat_experience_label'] : 'Years of Academic Heritage';
        $studentsLabel = !empty($settings['stat_students_label']) ? $settings['stat_students_label'] : 'Active Enrolled Scholars';
        $passLabel = !empty($settings['stat_pass_rate_label']) ? $settings['stat_pass_rate_label'] : 'Board Examination Success';
        $teachersLabel = !empty($settings['stat_teachers_label']) ? $settings['stat_teachers_label'] : 'Dedicated Qualified Faculty';
    @endphp
    <div class="container">
        <div class="metrics-strip scroll-anim" data-anim="up">
            <div class="metrics-grid">
                <div class="metric-item">
                    <div class="metric-number"><span class="counter-val" data-target="{{ $heritageNum }}">{{ $heritageNum }}</span><span>{{ $heritageSuffix }}</span></div>
                    <div class="metric-label">{{ $heritageLabel }}</div>
                </div>
                <div class="metric-item">
                    <div class="metric-number"><span class="counter-val" data-target="{{ $studentsNum }}">{{ $studentsNum }}</span><span>{{ $studentsSuffix }}</span></div>
                    <div class="metric-label">{{ $studentsLabel }}</div>
                </div>
                <div class="metric-item">
                    <div class="metric-number"><span class="counter-val" data-target="{{ $passNum }}">{{ $passNum }}</span><span>{{ $passSuffix }}</span></div>
                    <div class="metric-label">{{ $passLabel }}</div>
                </div>
                <div class="metric-item">
                    <div class="metric-number"><span class="counter-val" data-target="{{ $teachersNum }}">{{ $teachersNum }}</span><span>{{ $teachersSuffix }}</span></div>
                    <div class="metric-label">{{ $teachersLabel }}</div>
                </div>
            </div>
        </div>
    </div>
    @endif

    <!-- Academic Streams & Levels Section with Real Image Cards (Exact School-Demo) -->
    @if(($settings['show_programs_section'] ?? '1') === '1')
    @php
        $programDefaults = [
            1 => ['title' => 'Pre-Primary & Primary', 'desc' => 'Playgroup to Grade 5 focusing on foundational literacy, numeracy, creative arts, and joyful inquiry-based learning environments.', 'grade' => 'Grades PG – 5', 'image' => 'landing_assets/images/events/assembly.jpg', 'anim' => 'left'],
            2 => ['title' => 'Lower Secondary (BLE)', 'desc' => 'Grades 6 to 8 building strong analytical skills in mathematics, environmental science, digital literacy, and languages.', 'grade' => 'Grades 6 – 8', 'image' => 'landing_assets/images/facilities/computer_lab.jpg', 'anim' => 'up'],
            3 => ['title' => 'Secondary (SEE Prep)', 'desc' => 'Grades 9 & 10 preparing scholars for Secondary Education Examination (SEE) with intensive laboratory experiments and tutorials.', 'grade' => 'Grades 9 – 10', 'image' => 'landing_assets/images/facilities/robotics_lab.jpg', 'anim' => 'up'],
            4 => ['title' => 'Senior Secondary 10+2', 'desc' => 'NEB affiliated streams in Science, Management, and Humanities equipping students for university admissions and career leadership.', 'grade' => 'Grades 11 – 12', 'image' => 'landing_assets/images/facilities/library.jpg', 'anim' => 'right'],
        ];
    @endphp
    <section class="section">
        <div class="container">
            <div class="section-header">
                <span class="section-tag">{{ !empty($settings['programs_tag']) ? $settings['programs_tag'] : 'Academic Pathways' }}</span>
                <h2 class="section-h2">{{ !empty($settings['programs_title']) ? $settings['programs_title'] : 'Comprehensive Academic Programs' }}</h2>
                <p class="section-desc prose-constrained">{{ !empty($settings['programs_subtitle']) ? $settings['programs_subtitle'] : 'Structured curriculum approved by the Ministry of Education & National Examination Board (NEB) fostering intellectual curiosity at every age.' }}</p>
            </div>

            <div class="streams-grid">
                @foreach($programDefaults as $idx => $def)
                    @php
                        $pTitle = !empty($settings["program_{$idx}_title"]) ? $settings["program_{$idx}_title"] : $def['title'];
                        $pDesc = !empty($settings["program_{$idx}_desc"]) ? $settings["program_{$idx}_desc"] : $def['desc'];
                        $pGrade = !empty($settings["program_{$idx}_grade"]) ? $settings["program_{$idx}_grade"] : $def['grade'];
                        $pImgPath = !empty($settings["program_{$idx}_image"]) ? $settings["program_{$idx}_image"] : $def['image'];
                        $pImgSrc = str_starts_with($pImgPath, 'http') ? $pImgPath : asset($pImgPath);
                    @endphp
                    <div class="stream-card scroll-anim" data-anim="{{ $def['anim'] }}">
                        <img src="{{ $pImgSrc }}" alt="{{ $pTitle }}" class="stream-card-img">
                        <div class="stream-card-body">
                            <h3>{{ $pTitle }}</h3>
                            <p>{{ $pDesc }}</p>
                            <span style="font-size: 0.8rem; font-weight: 700; color: var(--navy-800, #1A3D63);">{{ $pGrade }}</span>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </section>
    @endif

    <!-- Facilities Showcase Section (Exact School-Demo) -->
    @if(($settings['show_facilities_section'] ?? '1') === '1')
    @php
        $facilityDefaults = [
            1 => ['title' => 'Advanced STEM & Robotics Lab', 'desc' => 'Equipped with 3D printers, microcontroller kits, and robotic assembly stations empowering practical engineering mindset.', 'image' => 'landing_assets/images/facilities/robotics_lab.jpg', 'anim' => 'left'],
            2 => ['title' => 'High-Speed Computer Lab', 'desc' => 'Fully networked workstations with high-speed fiber connectivity, programming IDEs, and multimedia software.', 'image' => 'landing_assets/images/facilities/computer_lab.jpg', 'anim' => 'up'],
            3 => ['title' => 'Knowledge Resource Center', 'desc' => 'Comprehensive physical and digital library featuring over 10,000 academic titles, periodicals, and quiet study zones.', 'image' => 'landing_assets/images/facilities/library.jpg', 'anim' => 'right'],
            4 => ['title' => 'Sports Complex & Futsal Ground', 'desc' => 'Dedicated basketball courts, badminton courts, track grounds, and futsal arena supporting house championships.', 'image' => 'landing_assets/images/facilities/sports_ground.jpg', 'anim' => 'left'],
            5 => ['title' => 'Safe Student Transport Fleets', 'desc' => 'Modern bus fleet covering major transportation corridors across Koshi Province with trained safety attendants.', 'image' => 'landing_assets/images/facilities/school_bus.jpg', 'anim' => 'up'],
            6 => ['title' => 'Integrated Science Laboratories', 'desc' => 'Individual Physics, Chemistry, and Biology laboratories enabling real-world scientific experimentation.', 'image' => 'landing_assets/images/events/science_fair.jpg', 'anim' => 'right'],
        ];
    @endphp
    <section class="section section-alt">
        <div class="container">
            <div class="section-header">
                <span class="section-tag">{{ !empty($settings['facilities_tag']) ? $settings['facilities_tag'] : 'Campus Infrastructure' }}</span>
                <h2 class="section-h2">{{ !empty($settings['facilities_title']) ? $settings['facilities_title'] : 'World-Class Learning Facilities' }}</h2>
                <p class="section-desc prose-constrained">{{ !empty($settings['facilities_subtitle']) ? $settings['facilities_subtitle'] : 'State-of-the-art infrastructure designed to foster hands-on exploration, physical health, and technological mastery.' }}</p>
            </div>

            <div class="facilities-grid">
                @foreach($facilityDefaults as $idx => $def)
                    @php
                        $fTitle = !empty($settings["facility_{$idx}_title"]) ? $settings["facility_{$idx}_title"] : $def['title'];
                        $fDesc = !empty($settings["facility_{$idx}_desc"]) ? $settings["facility_{$idx}_desc"] : $def['desc'];
                        $fImgPath = !empty($settings["facility_{$idx}_image"]) ? $settings["facility_{$idx}_image"] : $def['image'];
                        $fImgSrc = str_starts_with($fImgPath, 'http') ? $fImgPath : asset($fImgPath);
                    @endphp
                    <div class="facility-card scroll-anim" data-anim="{{ $def['anim'] }}">
                        <div class="facility-img-wrap">
                            <img src="{{ $fImgSrc }}" alt="{{ $fTitle }}">
                        </div>
                        <div class="facility-body">
                            <h3>{{ $fTitle }}</h3>
                            <p>{{ $fDesc }}</p>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </section>
    @endif

    <!-- School Leadership Vision Section (Exact School-Demo) -->
    @if(($settings['show_leadership_section'] ?? '1') === '1')
    @php
        $principalImgPath = !empty($settings['principal_image']) ? $settings['principal_image'] : 'landing_assets/images/principal.jpg';
        $principalImgSrc = str_starts_with($principalImgPath, 'http') ? $principalImgPath : asset($principalImgPath);
        $directorImgPath = !empty($settings['director_image']) ? $settings['director_image'] : 'landing_assets/images/director.jpg';
        $directorImgSrc = str_starts_with($directorImgPath, 'http') ? $directorImgPath : asset($directorImgPath);
    @endphp
    <section class="section">
        <div class="container">
            <div class="section-header">
                <span class="section-tag">{{ !empty($settings['leadership_tag']) ? $settings['leadership_tag'] : 'Leadership Vision' }}</span>
                <h2 class="section-h2">{{ !empty($settings['leadership_title']) ? $settings['leadership_title'] : 'Guided by Educational Pioneers' }}</h2>
                <p class="section-desc prose-constrained">{{ !empty($settings['leadership_subtitle']) ? $settings['leadership_subtitle'] : ('Meet the dedicated leaders steering ' . ($settings['system_name'] ?? 'our institution') . ' towards academic distinction.') }}</p>
            </div>

            <div class="leadership-grid">
                <div class="leader-card scroll-anim" data-anim="left">
                    <div class="leader-header-block">
                        <img src="{{ $principalImgSrc }}" alt="{{ !empty($settings['principal_name']) ? $settings['principal_name'] : 'Principal' }}" class="leader-avatar-lg">
                        <div>
                            <h3 style="font-size: 1.2rem; font-weight: 800; color: var(--primary-navy);">{{ !empty($settings['principal_name']) ? $settings['principal_name'] : 'Principal' }}</h3>
                            <p style="font-size: 0.85rem; color: var(--accent-gold); font-weight: 700; margin-top: 0.2rem;">{{ !empty($settings['principal_title']) ? $settings['principal_title'] : 'Principal & Academic Head' }}</p>
                            <span style="font-size: 0.75rem; background-color: #dbeafe; color: #1e40af; font-weight: 700; padding: 0.15rem 0.5rem; border-radius: 4px; display: inline-block; margin-top: 0.4rem;">{{ !empty($settings['principal_badge']) ? $settings['principal_badge'] : 'Academic Administration' }}</span>
                        </div>
                    </div>
                    <div class="leader-quote">
                        "{{ !empty($settings['principal_quote']) ? $settings['principal_quote'] : 'Our institution stands as a beacon of academic excellence and holistic student formation. Our mission is to inspire critical thinking, foster ethical leadership, and equip scholars with 21st-century competencies.' }}"
                    </div>
                </div>

                <div class="leader-card scroll-anim" data-anim="right">
                    <div class="leader-header-block">
                        <img src="{{ $directorImgSrc }}" alt="{{ !empty($settings['director_name']) ? $settings['director_name'] : 'Academic Director' }}" class="leader-avatar-lg">
                        <div>
                            <h3 style="font-size: 1.2rem; font-weight: 800; color: var(--primary-navy);">{{ !empty($settings['director_name']) ? $settings['director_name'] : 'Academic Director' }}</h3>
                            <p style="font-size: 0.85rem; color: var(--accent-gold); font-weight: 700; margin-top: 0.2rem;">{{ !empty($settings['director_title']) ? $settings['director_title'] : 'Director of Academics & Curriculum' }}</p>
                            <span style="font-size: 0.75rem; background-color: #dcfce7; color: #166534; font-weight: 700; padding: 0.15rem 0.5rem; border-radius: 4px; display: inline-block; margin-top: 0.4rem;">{{ !empty($settings['director_badge']) ? $settings['director_badge'] : 'Curriculum Directorate' }}</span>
                        </div>
                    </div>
                    <div class="leader-quote">
                        "{{ !empty($settings['director_quote']) ? $settings['director_quote'] : 'Our forward-thinking curriculum integrates rigorous STEM inquiry, modern robotics laboratories, and rich co-curricular engagement, ensuring every student discovers their potential and leads with integrity.' }}"
                    </div>
                </div>
            </div>
        </div>
    </section>
    @endif

    <!-- Recent School Life & Events Strip (Exact School-Demo) -->
    @if(($settings['show_events_section'] ?? '1') === '1')
    <section class="section section-alt">
        <div class="container">
            <div style="display: flex; justify-content: space-between; align-items: flex-end; margin-bottom: 2.5rem; flex-wrap: wrap; gap: 1rem;">
                <div>
                    <span class="section-tag">{{ !empty($settings['events_tag']) ? $settings['events_tag'] : 'Campus Life' }}</span>
                    <h2 class="section-h2" style="margin-bottom: 0;">{{ !empty($settings['events_title']) ? $settings['events_title'] : 'Recent Happenings & Events' }}</h2>
                </div>
                <a href="{{ route('landing.events') }}" class="btn btn-outline btn-sm">{{ !empty($settings['events_cta_text']) ? $settings['events_cta_text'] : 'View all gallery events' }}</a>
            </div>

            <div class="events-grid">
                @foreach(($recentEvents ?? $recent_events ?? []) as $event)
                    @php
                        $fallbackImg = 'landing_assets/images/events/annual_function.jpg';
                        $rawImgs = json_decode($event->image_paths ?? '', true);
                        $imgs = is_array($rawImgs) ? array_values(array_filter($rawImgs)) : (!empty($event->image_paths) ? [$event->image_paths] : []);
                        $formattedImgs = [];
                        foreach ($imgs as $im) {
                            $relPath = strpos($im, 'assets/') === 0 ? ('landing_assets/' . substr($im, 7)) : ltrim($im, '/');
                            if (file_exists(public_path($relPath))) {
                                $formattedImgs[] = $relPath;
                            }
                        }
                        $imgCount = max(1, count($formattedImgs));
                        $firstImg = $formattedImgs[0] ?? $fallbackImg;
                        $categoryLabel = ucwords(str_replace('_', ' ', strtolower($event->category ?: 'Campus Event')));
                    @endphp
                    <div class="event-card" onclick="location.href='{{ route('landing.events') }}'">
                        <div class="event-img-wrap">
                            <span class="category-pill">{{ $categoryLabel }}</span>
                            @if($imgCount > 1)
                                <span class="multi-photo-badge"><x-icon name="camera" size="13" /> {{ $imgCount }} Photos</span>
                            @endif
                            <img src="{{ asset($firstImg) }}" alt="{{ $event->title }}">
                        </div>
                        <div class="event-body">
                            <div class="event-date"><x-icon name="calendar" size="14" /> {{ $event->event_date_bs }} B.S.</div>
                            <h3>{{ $event->title }}</h3>
                            <p>{{ \Illuminate\Support\Str::limit($event->description, 110, '...') }}</p>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </section>
    @endif
@endsection
