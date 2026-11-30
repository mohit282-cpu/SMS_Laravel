@extends('layouts.landing')

@section('title', 'Campus Life & Events Gallery - ' . ($settings['system_name'] ?? 'Apex Model Secondary School'))
@section('meta_description', 'Explore vibrant campus events, annual sports championships, STEM science exhibitions, and cultural functions at Apex Model Secondary School.')

@section('extra_css')
<style>
    .search-bar-wrap {
        max-width: 600px;
        margin: 0 auto 3rem auto;
        position: relative;
    }
    .search-bar-input {
        width: 100%;
        padding: 0.85rem 1.25rem 0.85rem 2.85rem;
        border-radius: var(--radius-full);
        border: 1px solid var(--border-subtle);
        box-shadow: var(--shadow-sm);
        font-size: 1rem;
        outline: none;
        transition: border-color var(--transition-fast), box-shadow var(--transition-fast);
    }
    .search-bar-input:focus {
        border-color: #4A7FA7;
        box-shadow: 0 0 0 3px rgba(74, 127, 167, 0.25);
    }
    .modal-gallery-grid {
        display: flex;
        gap: 0.5rem;
        overflow-x: auto;
        padding-bottom: 0.5rem;
        margin-bottom: 0.85rem;
    }
    .modal-gallery-thumb {
        width: 72px;
        height: 52px;
        object-fit: cover;
        border-radius: 6px;
        cursor: pointer;
        opacity: 0.65;
        border: 2px solid transparent;
        transition: opacity 90ms ease-out, border-color 90ms ease-out;
        flex-shrink: 0;
    }
    .modal-gallery-thumb:hover, .modal-gallery-thumb.active {
        opacity: 1;
        border-color: var(--accent-blue);
    }
</style>
@endsection

@section('content')
    <!-- Page Header Hero Banner with Campus Event Background Image (Exact School-Demo) -->
    <section class="hero-section">
        <div class="hero-video-bg" style="background-image: url('{{ asset('landing_assets/images/events/science_fair.jpg') }}'); background-size: cover; background-position: center; opacity: 0.65;"></div>
        <div class="hero-overlay" style="background: linear-gradient(180deg, rgba(11, 30, 56, 0.85) 0%, rgba(11, 30, 56, 0.7) 50%, rgba(11, 30, 56, 0.9) 100%);"></div>
        <div class="container">
            <div class="hero-content">
                <div class="hero-badge-pill">
                    Campus co-curricular &amp; event gallery
                </div>
                <h1 class="hero-h1" style="font-size: 2.85rem;">
                    Campus Life & Events Gallery
                </h1>
                <p class="hero-body-text prose-constrained" style="font-size: 1.15rem; margin-bottom: 0;">
                    A vibrant showcase of student talent, STEM science fairs, athletic championships, and annual cultural celebrations at Apex Model School.
                </p>
            </div>
        </div>
    </section>

    <!-- Events Grid Section (Exact School-Demo) -->
    <main class="section">
        <div class="container">

            <!-- Live Keyword Search Bar -->
            <div class="search-bar-wrap">
                <input type="text" id="eventSearchInput" class="search-bar-input" placeholder="Search event by name, keyword, or category (e.g. Science Fair, Sports)…">
                <span style="position: absolute; left: 1rem; top: 50%; transform: translateY(-50%); color: var(--text-muted); pointer-events: none; display: inline-flex;"><x-icon name="search" size="18" /></span>
            </div>

            <!-- Events Grid -->
            <div class="events-grid">
                @foreach($events as $ev)
                    @php
                        $fallbackImg = 'landing_assets/images/events/annual_function.jpg';
                        $rawImgs = json_decode($ev->image_paths ?? '', true);
                        $imgs = is_array($rawImgs) ? array_values(array_filter($rawImgs)) : (!empty($ev->image_paths) ? [$ev->image_paths] : []);
                        $formattedImgs = [];
                        foreach ($imgs as $im) {
                            $relPath = strpos($im, 'assets/') === 0 ? ('landing_assets/' . substr($im, 7)) : ltrim($im, '/');
                            if (file_exists(public_path($relPath))) {
                                $formattedImgs[] = asset($relPath);
                            }
                        }
                        if (empty($formattedImgs)) {
                            $formattedImgs[] = asset($fallbackImg);
                        }
                        $imgCount = count($formattedImgs);
                        $firstImgUrl = $formattedImgs[0];
                        $categoryLabel = ucwords(str_replace('_', ' ', strtolower($ev->category ?: 'Campus Event')));
                        $eventData = [
                            'id' => $ev->id,
                            'title' => $ev->title,
                            'category' => $categoryLabel,
                            'event_date_bs' => $ev->event_date_bs,
                            'description' => $ev->description,
                            'image_paths' => json_encode($formattedImgs)
                        ];
                    @endphp
                    <div class="event-card event-card-item" data-category="{{ $ev->category }}" onclick='showEventDetails(@json($eventData))'>
                        <div class="event-img-wrap">
                            <span class="category-pill">{{ $categoryLabel }}</span>
                            @if($imgCount > 1)
                                <span class="multi-photo-badge"><x-icon name="camera" size="13" /> {{ $imgCount }} Photos</span>
                            @endif
                            <img src="{{ $firstImgUrl }}" alt="{{ $ev->title }}">
                        </div>
                        <div class="event-body">
                            <div class="event-date"><x-icon name="calendar" size="14" /> {{ $ev->event_date_bs }} B.S.</div>
                            <h3>{{ $ev->title }}</h3>
                            <p>{{ \Illuminate\Support\Str::limit($ev->description, 110, '...') }}</p>
                        </div>
                    </div>
                @endforeach
            </div>

            @if(method_exists($events, 'links') && $events->hasPages())
                <div style="margin-top: 2.5rem; display: flex; justify-content: center;">
                    {{ $events->links() }}
                </div>
            @endif

        </div>
    </main>
@endsection

@push('scripts')
<script>
    function showEventDetails(ev) {
        let images = [];
        try {
            images = typeof ev.image_paths === 'string' ? JSON.parse(ev.image_paths) : ev.image_paths;
        } catch (e) {
            images = [ev.image_paths];
        }

        let mainImgSrc = images[0] || '{{ asset("landing_assets/images/events/science_fair.jpg") }}';
        
        let thumbsHtml = '';
        if (images.length > 1) {
            thumbsHtml = '<div class="modal-gallery-grid">';
            images.forEach((img, idx) => {
                thumbsHtml += `
                    <img src="${img}" class="modal-gallery-thumb ${idx === 0 ? 'active' : ''}" onclick="switchModalImage('${img}', this)" alt="Thumbnail ${idx + 1}">
                `;
            });
            thumbsHtml += '</div>';
        }

        const content = `
            <img id="mainModalImage" src="${mainImgSrc}" alt="${ev.title}" style="width: 100%; height: 280px; object-fit: cover; border-radius: 10px; margin-bottom: 0.85rem; box-shadow: var(--shadow-md);">
            ${thumbsHtml}
            <div style="display: flex; gap: 0.75rem; align-items: center; margin-top: 1rem; margin-bottom: 0.75rem;">
                <span class="category-pill" style="position: static; font-size: 0.75rem;">${ev.category}</span>
                <span style="font-size: 0.85rem; font-weight: 700; color: #1A3D63;">Date: ${ev.event_date_bs} B.S.</span>
            </div>
            <p style="font-size: 0.95rem; color: var(--text-body); line-height: 1.65; margin-bottom: 1.5rem;">${ev.description}</p>
            <button onclick="closeModal()" class="btn btn-outline" style="width: 100%;">Close Gallery</button>
        `;
        openModal(ev.title, content);
    }

    function switchModalImage(src, thumbEl) {
        const mainImg = document.getElementById('mainModalImage');
        if (mainImg) {
            mainImg.src = src;
        }
        document.querySelectorAll('.modal-gallery-thumb').forEach(t => t.classList.remove('active'));
        if (thumbEl) {
            thumbEl.classList.add('active');
        }
    }
</script>
@endpush
