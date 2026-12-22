@push('styles')
<link rel="stylesheet" href="{{ asset('css/events.css') }}?v={{ @filemtime(public_path('css/events.css')) }}">
@if(!empty($eventSchema['@graph']))<script type="application/ld+json">{!! json_encode($eventSchema, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) !!}</script>@endif
<style>
    /* Premium / corporate / educational redesign.
       !important is required throughout: modules/courses/css/main.css defines
       its own (plainer) rules for these same classes and loads AFTER this
       pushed block, so same-specificity selectors would otherwise win by
       source order alone and silently cancel this styling out. */
    .cr-course-details-page { background: #f8f9fc !important; }
    .cr-course-details-banner {
        background: linear-gradient(135deg, #14213d, #1a2b52, #0f3460) !important;
        border-radius: 0 0 40px 40px !important;
        padding: 50px 0 !important;
        margin-bottom: 40px !important;
        box-shadow: 0 20px 40px rgba(0,0,0,0.12) !important;
        position: relative !important;
        overflow: hidden !important;
    }
    .cr-course-details-banner::before {
        content: '';
        position: absolute;
        top: 0; left: 0; right: 0; bottom: 0;
        background: url('{{ asset("modules/courses/images/bg-shap.svg") }}') no-repeat center right;
        opacity: 0.08;
        pointer-events: none;
    }
    .cr-course-details-area {
        max-width: 1200px !important;
        margin: 0 auto !important;
        padding: 0 20px !important;
        position: relative !important;
        z-index: 2 !important;
    }
    .cr-course-details-banner * { color: #fff !important; }
    .cr-course-details-banner .am-breadcrumb li a { color: #aab3c5 !important; }
    .cr-course-details-banner .am-breadcrumb li.active span { color: #fed304 !important; }
    .cr-course-details-banner .cr-title-box h1, .cr-course-details-banner .cr-title-box h2 { font-size: 2.8rem !important; font-weight: 800 !important; margin-bottom: 10px !important; line-height: 1.2 !important; }
    .cr-course-details-banner .cr-title-box p { font-size: 1.2rem !important; color: #c3cadb !important; }

    .cr-course-stats {
        display: flex !important; gap: 30px !important; margin-top: 30px !important;
        background: rgba(255,255,255,0.06) !important;
        padding: 20px 30px !important;
        border-radius: 16px !important;
        backdrop-filter: blur(10px);
        border: 1px solid rgba(255,255,255,0.12) !important;
        flex-wrap: wrap !important;
    }
    .cr-stat-item { display: flex !important; align-items: center !important; gap: 15px !important; }
    .cr-stat-icon-wrapper {
        width: 45px !important; height: 45px !important;
        border-radius: 10px !important;
        background: rgba(254,211,4,0.15) !important;
        border: 1px solid rgba(254,211,4,0.35) !important;
        display: flex !important; align-items: center !important; justify-content: center !important;
        font-size: 1.2rem !important;
    }
    .cr-stat-icon-wrapper i,
    .cr-stat-icon-wrapper i::before { color: #fed304 !important; }
    .cr-stat-content { display: flex !important; flex-direction: column !important; }
    .cr-stat-label { font-size: 0.8rem !important; text-transform: uppercase !important; letter-spacing: 0.05em !important; color: #aab3c5 !important; margin-bottom: 3px !important; }
    .cr-stat-value { font-weight: 700 !important; font-size: 1.1rem !important; }

    /* Tags */
    .tags-list .tag {
        background: #eef1f8 !important;
        color: #14213d !important;
        font-weight: 600 !important;
        border-radius: 8px !important;
        padding: 6px 14px !important;
        font-size: 0.85rem !important;
        border: 1px solid #dde3f0 !important;
    }

    /* ── Banner: limit text to left column so card can float on right ── */
    .cr-course-details-banner .cr-course-details-info {
        max-width: 62% !important;
    }
    @media (max-width: 991px) {
        .cr-course-details-banner .cr-course-details-info { max-width: 100% !important; }
    }

    /* ── Sidebar: sticky, overlaps bottom of banner, right-anchored ─── */
    .cr-course-sidebar {
        position: sticky !important;
        top: 20px !important;
        margin-top: -340px !important;   /* pulls card up into banner right area */
        align-self: flex-start !important;
        z-index: 30 !important;
        width: 370px !important;
        min-width: 320px !important;
        max-width: 413px !important;
        flex-shrink: 0 !important;
        top: 20px !important;
    }
    @media (max-width: 1199px) {
        .cr-course-sidebar { width: 330px !important; min-width: 300px !important; }
    }
    @media (max-width: 991px) {
        .cr-course-sidebar {
            position: relative !important;
            top: auto !important;
            margin-top: 0 !important;
            width: 100% !important;
            min-width: 0 !important;
            max-width: 100% !important;
            z-index: auto !important;
            align-self: stretch !important;
        }
    }

    /* ── Purchase card ──────────────────────────────────────────────── */
    .cr-course-sidebar .cr-course-card {
        background: #ffffff !important;
        border-radius: 18px !important;
        box-shadow: 0 20px 60px rgba(12,26,55,.20), 0 4px 14px rgba(12,26,55,.08) !important;
        border: none !important;
        overflow: hidden !important;
        padding: 0 !important;
        gap: 0 !important;
        display: flex !important;
        flex-direction: column !important;
        /* gold accent top bar */
        border-top: 3px solid #fed304 !important;
    }

    /* Thumbnail */
    .cr-course-sidebar .cr-course-card figure {
        width: 100% !important;
        height: 210px !important;
        margin: 0 !important;
        border-radius: 0 !important;
        position: relative !important;
        overflow: hidden !important;
        background: #0d1b36 !important;
    }
    .cr-course-sidebar .cr-course-card figure img {
        width: 100% !important;
        height: 100% !important;
        object-fit: cover !important;
        border-radius: 0 !important;
        display: block !important;
    }
    /* Subtle scrim — only bottom-third, preserves image clarity */
    .cr-course-sidebar .cr-course-card figure::after {
        content: '';
        position: absolute;
        bottom: 0; left: 0; right: 0;
        height: 55%;
        background: linear-gradient(to top, rgba(10,20,45,.52) 0%, transparent 100%);
        pointer-events: none;
    }
    .cr-course-sidebar .cr-course-card figure img.cr-background-image--placeholder {
        object-fit: contain !important;
        height: 64px !important;
        width: 64px !important;
        position: absolute !important;
        inset: 0 !important; margin: auto !important;
        opacity: .45;
    }
    /* Play button — centered, gold, with pulse ring */
    .cr-course-sidebar .cr-course-card figure figcaption {
        position: absolute !important;
        inset: 0 !important;
        background: rgba(10,20,45,.18) !important;
        display: flex !important; align-items: center !important; justify-content: center !important;
        border-radius: 0 !important;
        z-index: 2 !important;
    }
    .cr-course-sidebar .cr-course-card figure figcaption > button {
        width: 58px !important; height: 58px !important;
        border-radius: 50% !important;
        background: #fed304 !important;
        border: none !important; cursor: pointer !important;
        display: flex !important; align-items: center !important; justify-content: center !important;
        box-shadow: 0 6px 24px rgba(0,0,0,.28), 0 0 0 0 rgba(254,211,4,.5) !important;
        animation: pulse-ring 2.2s ease-out infinite !important;
        transition: transform .22s !important;
        position: relative !important; z-index: 3 !important;
    }
    .cr-course-sidebar .cr-course-card figure figcaption > button:hover {
        transform: scale(1.1) !important;
        animation: none !important;
        box-shadow: 0 10px 32px rgba(0,0,0,.32), 0 0 0 12px rgba(254,211,4,.22) !important;
    }
    @keyframes pulse-ring {
        0%   { box-shadow: 0 6px 24px rgba(0,0,0,.28), 0 0 0 0   rgba(254,211,4,.55); }
        70%  { box-shadow: 0 6px 24px rgba(0,0,0,.28), 0 0 0 18px rgba(254,211,4,.0); }
        100% { box-shadow: 0 6px 24px rgba(0,0,0,.28), 0 0 0 0   rgba(254,211,4,.0); }
    }

    /* Price body */
    .cr-course-sidebar .cr-course-details { padding: 20px 22px 4px !important; }
    .cr-course-sidebar .cr-price-section { margin-bottom: 4px !important; }
    .cr-course-sidebar .cr-price-wrapper {
        display: flex !important; align-items: center !important;
        gap: 12px !important; flex-wrap: wrap !important; margin-bottom: 2px !important;
    }
    .cr-course-sidebar .cr-price {
        display: flex !important; align-items: baseline !important; gap: 1px !important;
    }
    .cr-course-sidebar .cr-price .cr-currency {
        font-size: 1.1rem !important; font-weight: 700 !important;
        color: #14213d !important; align-self: flex-start !important; margin-top: 6px !important;
    }
    .cr-course-sidebar .cr-price .cr-amount {
        font-size: 2.4rem !important; font-weight: 900 !important;
        color: #14213d !important; line-height: 1 !important; letter-spacing: -1.5px !important;
    }
    /* Free: "Gratis" in large dark (no second "GRATIS" tag: it said the same twice) */
    .cr-course-sidebar .cr-price-wrapper > .cr-amount {
        font-size: 2.2rem !important; font-weight: 900 !important;
        color: #14213d !important; line-height: 1 !important;
        display: flex !important; align-items: center !important; gap: 10px !important;
    }
    .cr-course-sidebar .cr-discount {
        font-size: 1rem !important; color: #667086 !important;
        text-decoration: line-through !important;
    }
    .cr-course-sidebar .cr-discount-label {
        display: inline-flex !important; align-items: center !important;
        background: #fef3c7 !important; color: #92400e !important;
        font-size: 0.7rem !important; font-weight: 800 !important;
        padding: 3px 9px !important; border-radius: 20px !important;
        letter-spacing: .06em !important;
    }

    /* Course includes */
    .cr-course-sidebar .cr-course-includes {
        padding: 14px 22px !important;
        border-top: 1px solid #f1f5f9 !important;
        margin-top: 6px !important;
    }
    .cr-course-sidebar .cr-includes-title {
        font-size: 0.65rem !important; text-transform: uppercase !important;
        letter-spacing: .14em !important; color: #667086 !important;
        font-weight: 700 !important; margin: 0 0 10px !important;
    }
    .cr-course-sidebar .cr-includes-list {
        list-style: none !important; padding: 0 !important; margin: 0 !important;
        display: flex !important; flex-direction: column !important; gap: 8px !important;
    }
    .cr-course-sidebar .cr-includes-item {
        display: flex !important; align-items: center !important; gap: 10px !important;
    }
    .cr-course-sidebar .cr-includes-item i {
        width: 28px !important; height: 28px !important; border-radius: 7px !important;
        background: #f0f4ff !important; color: #3d52a4 !important;
        display: flex !important; align-items: center !important; justify-content: center !important;
        font-size: 12px !important; flex-shrink: 0 !important;
    }
    .cr-course-sidebar .cr-includes-text {
        display: flex !important; gap: 4px !important; align-items: baseline !important;
    }
    .cr-course-sidebar .cr-includes-value {
        font-weight: 700 !important; color: #14213d !important; font-size: .875rem !important;
    }
    .cr-course-sidebar .cr-includes-label {
        color: #64748b !important; font-size: .85rem !important;
    }

    /* CTA button */
    .cr-course-sidebar .cr-action-buttons {
        padding: 4px 22px 22px !important;
    }
    .cr-course-sidebar .cr-action-buttons .am-btn {
        background: linear-gradient(135deg, #fed304 0%, #f5c000 100%) !important;
        color: #14213d !important; border: none !important;
        padding: 16px !important; border-radius: 12px !important;
        font-weight: 800 !important; font-size: .95rem !important;
        width: 100% !important; display: block !important; text-align: center !important;
        box-shadow: 0 6px 22px rgba(254,203,0,.38) !important;
        transition: transform .22s, box-shadow .22s !important;
        letter-spacing: .02em !important; text-decoration: none !important;
        cursor: pointer !important; line-height: 1 !important;
    }
    .cr-course-sidebar .cr-action-buttons .am-btn:hover {
        transform: translateY(-2px) !important;
        box-shadow: 0 12px 30px rgba(254,203,0,.5) !important;
        color: #14213d !important;
    }

    /* Instructor card */
    .cr-course-sidebar .am-similar-user {
        margin-top: 12px !important;
        background: #fff !important; border-radius: 16px !important;
        box-shadow: 0 6px 24px rgba(12,26,55,.08) !important;
        overflow: hidden !important;
        border: 1px solid #f1f5f9 !important;
    }
    .cr-course-sidebar .am-tutordetail_user {
        display: flex !important; align-items: center !important; gap: 12px !important;
        padding: 14px 16px !important; cursor: pointer !important;
        transition: background .18s !important;
        border-bottom: 1px solid #f1f5f9 !important;
    }
    .cr-course-sidebar .am-tutordetail_user:hover { background: #f8faff !important; }
    .cr-course-sidebar .am-tutorvone_img {
        width: 46px !important; height: 46px !important; border-radius: 50% !important;
        overflow: hidden !important; flex-shrink: 0 !important;
        border: 2px solid #e9edf5 !important;
        box-shadow: 0 2px 8px rgba(0,0,0,.08) !important;
    }
    .cr-course-sidebar .am-tutorvone_img img {
        width: 100% !important; height: 100% !important; object-fit: cover !important;
    }
    .cr-course-sidebar .am-tutordetail_user_name h3 {
        font-size: .88rem !important; font-weight: 700 !important; color: #14213d !important;
        display: flex !important; align-items: center !important; gap: 5px !important;
        margin: 0 0 2px !important; flex-wrap: wrap !important;
    }
    .cr-course-sidebar .am-tutordetail_user_name h3 a {
        color: #14213d !important; text-decoration: none !important;
    }
    .cr-course-sidebar .am-tutordetail_user_name > span {
        font-size: .75rem !important; color: #64748b !important;
    }
    .cr-course-sidebar .am-tutorreviews-list { padding: 10px 16px !important; }
    .cr-course-sidebar .am-tutorreview-item {
        display: flex !important; align-items: center !important; gap: 5px !important;
    }
    .cr-course-sidebar .am-tutorreview-item_icon i { color: #fed304 !important; font-size: 12px !important; }
    .cr-course-sidebar .am-uniqespace {
        font-size: .78rem !important; color: #374151 !important; font-weight: 600 !important;
    }
    .cr-course-sidebar .am-uniqespace em {
        color: #667086 !important; font-style: normal !important; font-weight: 400 !important;
    }

</style>
@endpush
<div class="cr-course-details-page" x-data="{ barOn: false }" x-init="
        const target = document.querySelector('.cr-action-buttons');
        if (target && 'IntersectionObserver' in window) {
            new IntersectionObserver(([e]) => { barOn = !e.isIntersecting; }, { threshold: 0 }).observe(target);
        }">
    <div class="cr-course-content">
        <div class="cr-course-details-wrapper">
            <section class="cr-course-details-banner">
                <div class="cr-course-details-area">
                    <div class="cr-course-details-info">
                        <ol class="am-breadcrumb">
                            <li><a href="javascript:void(0);" navigate="true">{{ __('courses::courses.home') }}</a></li>
                            <li><em>/</em></li>
                            <li><a href="javascript:void(0);" navigate="true">{{ $course?->category?->name }}</a></li>
                            <li><em>/</em></li>
                            <li class="active"><span>{{ $course?->subcategory?->name }}</span></li>
                        </ol>
                        @if (!empty($course?->title) || !empty($course?->subtitle))
                        <div class="am-searchhead_title">
                            <div class="cr-title-box">
                                @if (!empty($course?->title))
                                    <h1>{{ $course?->title }}</h1>
                                @endif
                                @if (!empty($course?->subtitle))
                                    <p>{{ $course?->subtitle }}</p>
                                @endif
                            </div>
                        </div>
                        @endif
                        <div class="cr-course-meta">
                            <div class="cr-rating-container">
                                <span @class([
                                    'cr-stars',
                                    'cr-' . floor($course->ratings_avg_rating) . 'star' => !empty($course->ratings_count)
                                ])>
                                    @for ($i = 1; $i <= 5; $i++)
                                        <i class="am-icon-star-01"></i>
                                    @endfor
                                </span>
                                @if(!empty($course->ratings_count))
                                    <span class="cr-rating-score">{{ number_format($course->ratings_avg_rating, 1) }}</span>
                                    <span class="cr-review-count">({{ $course->ratings_count }} {{ $course->ratings_count == 1 ? 'reseña' : __('courses::courses.reviews') }})</span>
                                @else
                                    <span class="ht-new-course" data-testid="new-course">Curso nuevo</span>
                                @endif
                            </div>
                            @if (!empty($course->updated_at))
                                <div class="cr-last-updated">
                                    <span>
                                        <i class="am-icon-time"></i>
                                    </span>
                                    <span class="cr-update-date">{{ __('courses::courses.last_updated') }}: {{ dateEs($course->updated_at) }}</span>
                                </div>
                            @endif
                        </div>
                        <div class="cr-course-stats">
                            
                            <div class="cr-stat-item">
                                <div class="cr-stat-icon-wrapper">
                                    <i class="am-icon-bar-chart-04"></i>
                                </div>
                                <div class="cr-stat-content">
                                    <span class="cr-stat-label">{{ __('courses::courses.level') }}</span>
                                    <span class="cr-stat-value">{{ __('courses::courses.'. $course?->level) }}</span>
                                </div>
                            </div>
                            <div class="cr-stat-item">
                                <div class="cr-stat-icon-wrapper">
                                    <i class="am-icon-globe"></i>
                                </div>
                                <div class="cr-stat-content">
                                    <span class="cr-stat-label">{{ __('courses::courses.language') }}</span>
                                    <span class="cr-stat-value">{{ languageLabel($course->language?->name) }}</span>
                                </div>
                            </div>
                            <div class="cr-stat-item">
                                <div class="cr-stat-icon-wrapper">
                                    <i class="am-icon-user-group"></i>
                                </div>
                                <div class="cr-stat-content">
                                    <span class="cr-stat-label">{{ __('courses::courses.enrolments') }}</span>
                                    @if(!empty($course?->enrollments_count))
                                        <span class="cr-stat-value">{{ number_format($course?->enrollments_count ?? 0) }} {{$course?->enrollments_count == 1 ? __('courses::courses.student') : __('courses::courses.students') }}</span>
                                    @else
                                        <span class="cr-stat-value">{{ __('courses::courses.no_enrolled_students') }}</span>
                                    @endif
                                </div>
                            </div>
                            <div class="cr-stat-item">
                                <div class="cr-stat-icon-wrapper">
                                    <i class="am-icon-eye-open-01"></i>
                                </div>
                                <div class="cr-stat-content">
                                    <span class="cr-stat-label">{{ __('courses::courses.views') }}</span>
                                    <span class="cr-stat-value">{{ number_format($course?->views_count ?? 0) }}</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </section>
            @if(!empty($courseBundle))
                <div class="ht-bundle-hint" data-testid="course-bundle-hint">
                    <span><strong>Ahorra {{ $courseBundle->percent }}%</strong> llevando este curso en el paquete «{{ $courseBundle->title }}» ({{ $courseBundle->courses->count() }} cursos por {!! formatAmount($courseBundle->price, true) !!}).</span>
                    <a href="{{ route('courses.bundles.show', ['slug' => $courseBundle->slug]) }}">Ver paquete →</a>
                </div>
            @endif
            <section class="cr-course-details-sections">
                <div class="am-aboutuser_section cr-detail-tabs">
                    <div class="cr-course-details-area">
                        <ul class="am-aboutuser_tab " x-data="{tab: 'overview'}">
                            <li x-bind:class="tab == 'overview' ? 'active' : ''">
                                <a href="#overview" @click="tab='overview'" class="am-tabitem">{{ __('courses::courses.overview') }}</a>
                            </li>
                            <li x-bind:class="tab == 'objectives' ? 'active' : ''">
                                <a href="#objectives" @click="tab='objectives'" class="am-tabitem">{{ __('courses::courses.objectives') }}</a>
                            </li>
                            @if($course->sections_count > 0)
                            <li x-bind:class="tab == 'course-curriculum' ? 'active' : ''">
                                <a @click="tab='course-curriculum'" href="#course-curriculum" class="am-tabitem">{{ __('courses::courses.course_curriculum') }}</a>
                            </li>
                            @endif
                            <li x-bind:class="tab == 'prerequisites-&-faq' ? 'active' : ''">
                                <a @click="tab='prerequisites-&-faq'" href="#prerequisites-&-faq" class="am-tabitem">{{ __('courses::courses.prerequisites_and_faqs') }}</a>
                            </li>
                            <li x-bind:class="tab == 'reviews' ? 'active' : ''">
                                <a @click="tab='reviews'" href="#reviews" class="am-tabitem">{{ __('courses::courses.reviews') }}</a>
                            </li>
                            @if(isset($course->liveStreams) && $course->liveStreams->count() > 0)
                            <li x-bind:class="tab == 'live-streams' ? 'active' : ''">
                                <a @click="tab='live-streams'" href="#live-streams" class="am-tabitem">Próximos En Vivo</a>
                            </li>
                            @endif
                            @foreach ($course->infoPages()->with('page:id,slug,status')->get()->filter(fn ($l) => $l->page?->status === 'published') as $info)
                                <li><a class="am-tabitem" href="{{ route('courses.info-page', [$course->slug, $info->page->slug]) }}">{{ $info->label }}</a></li>
                            @endforeach
                        </ul>
                    </div>
                </div>
                <div class="cr-course-details-area">
                    <div class="cr-overview am-tutor-detail">
                        @if($course->isOnsite())
                            <div class="cr-overview-course ev ev-pick" id="dates">
                                <h3>Fechas y sede</h3>
                                @if($this->dates->isEmpty())
                                    <p class="ev-pick__none">Este curso aún no tiene fechas disponibles. Escríbenos desde <a href="{{ route('contacto') }}">contacto</a> y te avisamos cuando haya una nueva edición.</p>
                                @else
                                    <p class="ev-pick__lead">{{ $this->dates->count() > 1 ? 'Elige la fecha a la que quieres asistir.' : 'Esta es la fecha del curso.' }}</p>
                                    <div class="ev-pick__list" role="radiogroup" aria-label="Fechas disponibles">
                                        @foreach($this->dates as $d)
                                            @php
                                                $dStart = $d->startsLocal();
                                                $dLeft = $d->seatsLeft();
                                                $dReason = $d->unavailableReason();
                                                $on = $selectedSession?->id === $d->id;
                                            @endphp
                                            <button type="button" role="radio" aria-checked="{{ $on ? 'true' : 'false' }}" wire:key="date-{{ $d->id }}"
                                                    class="ev-pick__item {{ $on ? 'is-on' : '' }} {{ $dReason ? 'is-off' : '' }}"
                                                    wire:click="selectSession({{ $d->id }})" @disabled((bool) $dReason)>
                                                <time class="ht-date__badge" datetime="{{ $d->starts_at->toIso8601String() }}"><strong>{{ $dStart->format('j') }}</strong><span>{{ mb_strtoupper($dStart->locale('es')->translatedFormat('M')) }}</span></time>
                                                <span class="ev-pick__main">
                                                    <strong>{{ ucfirst($d->whenLabel()) }}</strong>
                                                    <span>{{ $d->venue_name }} · {{ $d->city }}</span>
                                                    @if($d->schedule_note)<small>{{ $d->schedule_note }}</small>@endif
                                                </span>
                                                <span class="ev-pick__seats">
                                                    @if($dReason === 'sold_out')<span class="ev-seats ev-seats--out">Agotada</span>
                                                    @elseif($dReason === 'closed')<span class="ev-seats ev-seats--out">Ventas cerradas</span>
                                                    @elseif($dLeft === null)<span>Cupo disponible</span>
                                                    @elseif($dLeft <= 5)<span class="ev-seats ev-seats--low">Quedan {{ $dLeft }} {{ $dLeft === 1 ? 'lugar' : 'lugares' }}</span>
                                                    @else<span>{{ $dLeft }} lugares</span>@endif
                                                </span>
                                                <span class="ev-pick__radio" aria-hidden="true"></span>
                                            </button>
                                        @endforeach
                                    </div>
                                    @if($selectedSession)
                                        <div class="ev-pick__venue">
                                            <strong>{{ $selectedSession->venue_name }}</strong>
                                            <span>{{ $selectedSession->address }} · {{ $selectedSession->city }}{{ $selectedSession->state ? ', ' . $selectedSession->state : '' }}</span>
                                            @if($selectedSession->venue_notes)<p>{{ $selectedSession->venue_notes }}</p>@endif
                                            <a href="{{ $selectedSession->mapUrl() }}" target="_blank" rel="noopener noreferrer">Ver en el mapa ↗</a>
                                        </div>
                                    @endif
                                    <p class="ev-pick__tz">Las horas son de la sede (hora de {{ trim(str_replace('_', ' ', \Illuminate\Support\Str::afterLast((string) config('academy.timezone'), '/'))) }}).</p>
                                @endif
                            </div>
                        @endif
                        @if(isset($course->liveStreams) && $course->liveStreams->count() > 0)
                            <div class="cr-overview-course" id="live-streams" x-show="tab == 'live-streams' || tab == 'overview'">
                                <h3>Sesiones "En Vivo" Programadas</h3>
                                <div class="bg-blue-50 dark:bg-blue-900/20 border border-blue-200 dark:border-blue-800 rounded-lg p-4 my-4">
                                    <ul class="space-y-3">
                                        @foreach($course->liveStreams as $liveStream)
                                            <li class="flex items-start justify-between">
                                                <div>
                                                    <h4 class="font-semibold text-lg text-gray-800 dark:text-gray-200">{{ $liveStream->title }}</h4>
                                                    <p class="text-sm text-gray-600 dark:text-gray-400">
                                                        <i class="am-icon-time mr-1"></i> {{ $liveStream->date_time->format('d M, Y h:i A') }}
                                                        @if($liveStream->duration_minutes)
                                                            <span class="ml-2">({{ $liveStream->duration_minutes }} min)</span>
                                                        @endif
                                                    </p>
                                                    @if($liveStream->description)
                                                        <p class="mt-1 text-gray-700 dark:text-gray-300">{{ $liveStream->description }}</p>
                                                    @endif
                                                </div>
                                                @if($viewCourse)
                                                    @if(in_array(\Modules\Courses\Services\LiveSessionService::phase($liveStream), ['soon', 'live'], true) && $liveStream->meeting_link)
                                                        <a href="{{ $liveStream->meeting_link }}" target="_blank" rel="noopener noreferrer" class="am-btn am-btn-sm bg-blue-600 !text-white hover:bg-blue-700 rounded px-4 py-2 text-sm transition-colors">
                                                            Unirse
                                                        </a>
                                                    @else
                                                        <span class="text-xs text-gray-500 bg-gray-100 dark:bg-gray-800 px-2 py-1 rounded">{{ __('El enlace se habilita 15 minutos antes') }}</span>
                                                    @endif
                                                @else
                                                    <span class="text-xs text-gray-500 bg-gray-100 dark:bg-gray-800 px-2 py-1 rounded">Solo inscritos</span>
                                                @endif
                                            </li>
                                        @endforeach
                                    </ul>
                                </div>
                            </div>
                        @endif
                        @if (!empty($course->description))
                            <div class="cr-overview-course" id="overview">
                                <h3>{{ __('courses::courses.about_this_course') }}</h3>
                                <p>
                                    @if ($fullDescription)
                                        {!! cleanLessonHtml($course->description) !!}
                                    @else
                                        {!! Str::limit(strip_tags($course->description), 400, '...', preserveWords: true) !!}
                                    @endif
                                </p>
                                @if(strlen(strip_tags($course->description)) > 400)
                                    <a href="javascript:void(0);" class="cr-show" wire:click.prevent="toggleDescription">
                                        {{ $fullDescription ? __('courses::courses.show_less') : __('courses::courses.show_more') }}
                                    </a>
                                @endif
                            </div>
                        @endif
                        @if (!empty($course->learning_objectives))
                        <div class="cr-overview-course" id="objectives">
                            <h3>{{ __('courses::courses.what_you_will_learn') }}</h3>
                            <ul class="cr-learn-content">
                                @foreach ($course->learning_objectives as $objective)
                                <li>
                                    <div class="cr-checked-contnet">
                                        <span>
                                            <i class="am-icon-check-circle03"></i>
                                        </span>
                                        <em>
                                            {!! $objective !!}
                                        </em>
                                    </div>
                                </li>
                                @endforeach
                            </ul>
                        </div>
                        @endif
                        @if($course->sections_count > 0)
                        <div class="cr-overview-course cr-overview-curriculm" id="course-curriculum">
                            <h3>{{ __('courses::courses.course_curriculum') }}</h3>
                            <div class="cr-curriculum-header">
                                <div class="cr-topics">
                                    <div class="cr-curriculum-stats">
                                        <em>{{ $course->sections_count }}</em>
                                        <span>{{ $course->sections_count == 1 ? __('courses::courses.topic') : __('courses::courses.topics') }}</span>
                                    </div>
                                    <span>
                                        <svg width="4" height="4" viewBox="0 0 4 4" fill="none">
                                        <circle cx="2" cy="2" r="2" fill="#585858"/>
                                        </svg>
                                    </span>
                                    <div class="cr-curriculum-stats">
                                        <em>{{ $course->curriculums_count }}</em>
                                        <span>{{ $course->curriculums_count == 1 ? __('courses::courses.lesson') : __('courses::courses.lessons') }}</span>
                                    </div>
                                    <span>
                                        <svg width="4" height="4" viewBox="0 0 4 4" fill="none">
                                            <circle cx="2" cy="2" r="2" fill="#585858"/>
                                        </svg>
                                    </span>
                                    <div class="cr-curriculum-stats">
                                        <em>{{ getCourseDuration($course->content_length)  }}</em>
                                        <span>{{__('courses::courses.total_length') }} </span>
                                    </div>
                                </div>
                            </div>
                            <div class="cr-curriculum-list">
                                <div class="cr-faq-accordion">
                                    @if (!empty($course->sections))
                                        <div class="cr-formarea accordion">
                                            @foreach ($course->sections as $index => $section)
                                                <div class="accordion-item">
                                                    <input type="radio" @if($index == 0) checked @endif name="curriculum-accordion" id="section-{{ $section->id }}" class="accordion-checkbox">
                                                    <label for="section-{{ $section->id }}" class="cr-course-item accordion-header">
                                                        <span class="accordion-icon">
                                                            <svg  width="18" height="18" viewBox="0 0 18 18" fill="none">
                                                                <path d="M4.5 6.75L9 11.25L13.5 6.75" stroke="#585858" stroke-linecap="round" stroke-linejoin="round"/>
                                                            </svg>
                                                        </span>
                                                        <div class="cr-contentbox">
                                                            <span> {{ $section->title }} </span>
                                                        </div>
                                                        <ul class="cr-courses-info">
                                                            <li>
                                                                <span>
                                                                    <strong>{{ number_format( count($section->curriculums)) }}</strong>
                                                                    {{ count($section->curriculums) == 1 ? __('courses::courses.lecture') : __('courses::courses.lectures') }}
                                                                </span>
                                                            </li>
                                                            <li>
                                                                <span>
                                                                    <strong>{{ getCourseDuration($section->curriculums->sum('content_length')) }}</strong>
                                                                </span>
                                                            </li>
                                                        </ul>
                                                    </label>
                                                    <div class="accordion-content">
                                                        <p>{!! strip_tags($section->description) !!}</p>
                                                        @if ($section->curriculums->isNotEmpty())
                                                            <ul>
                                                                @foreach ($section->curriculums as $curriculum)
                                                                <li>
                                                                    <div class="cr-question">
                                                                        <div class="cr-frame">
                                                                            <div class="cr-div">
                                                                                @if( in_array($curriculum->type, ['video', 'yt_link', 'vm_link', 'genially_link']))
                                                                                    <svg width="15" height="16" viewBox="0 0 15 16" fill="none">
                                                                                        <g opacity="0.8">
                                                                                        <path d="M1.875 11.0711V4.92885C1.875 3.68539 1.875 3.06366 2.13554 2.71064C2.36269 2.40287 2.71108 2.20748 3.09214 2.17415C3.52922 2.13591 4.05974 2.46012 5.12076 3.10852L10.1463 6.17967C11.1311 6.78153 11.6236 7.08246 11.7914 7.46987C11.938 7.80809 11.938 8.19191 11.7914 8.53013C11.6236 8.91754 11.1311 9.21847 10.1463 9.82034L5.12076 12.8915C4.05974 13.5399 3.52922 13.8641 3.09214 13.8259C2.71108 13.7925 2.36269 13.5971 2.13554 13.2894C1.875 12.9363 1.875 12.3146 1.875 11.0711Z" stroke="#585858" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
                                                                                        </g>
                                                                                    </svg> 
                                                                                @elseif($curriculum->type == 'article')
                                                                                    <i class="am-icon-file-06"></i>
                                                                                @elseif(in_array($curriculum->type, ['scorm', 'live', 'assignment']))
                                                                                    <x-courses::icon :name="['scorm' => 'package', 'live' => 'live', 'assignment' => 'check'][$curriculum->type]" :size="16" />
                                                                                @endif
                                                                                <div class="cr-frame-2">
                                                                                    <p class="cr-label">{{ $curriculum->title }}</p>
                                                                                    @if(empty($curriculum->is_preview))
                                                                                        <svg width="15" height="16" viewBox="0 0 15 16" fill="none">
                                                                                            <g opacity="0.8">
                                                                                            <path d="M4.375 5.5V4.875C4.375 3.82559 4.375 3.30088 4.56702 2.89489C4.76486 2.4766 5.1016 2.13986 5.51989 1.94202C5.92588 1.75 6.45059 1.75 7.5 1.75V1.75C8.54941 1.75 9.07412 1.75 9.48011 1.94202C9.8984 2.13986 10.2351 2.4766 10.433 2.89489C10.625 3.30088 10.625 3.82559 10.625 4.875V5.5M7.5 9.25V10.5M6.14167 14.25H8.85833C10.3518 14.25 11.0985 14.25 11.669 13.9594C12.1707 13.7037 12.5787 13.2957 12.8344 12.794C13.125 12.2235 13.125 11.4768 13.125 9.98333V9.76667C13.125 8.27319 13.125 7.52646 12.8344 6.95603C12.5787 6.45426 12.1707 6.04631 11.669 5.79065C11.0985 5.5 10.3518 5.5 8.85833 5.5H6.14167C4.64819 5.5 3.90146 5.5 3.33103 5.79065C2.82926 6.04631 2.42131 6.45426 2.16565 6.95603C1.875 7.52646 1.875 8.27319 1.875 9.76667V9.98333C1.875 11.4768 1.875 12.2235 2.16565 12.794C2.42131 13.2957 2.82926 13.7037 3.33103 13.9594C3.90146 14.25 4.64819 14.25 6.14167 14.25Z" stroke="#585858" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
                                                                                            </g>
                                                                                        </svg>
                                                                                    @endif
                                                                                </div>
                                                                                <div class="cr-frame-wrapper">
                                                                                    <span>
                                                                                        <strong>
                                                                                            {{ getCourseDuration($curriculum->content_length) }}
                                                                                            @if($curriculum->type == 'video')
                                                                                                {{ __('courses::courses.watch') }}
                                                                                            @elseif($curriculum->type == 'article')
                                                                                                {{ __('courses::courses.read') }}
                                                                                            @endif
                                                                                        </strong>

                                                                                        @if(!empty($curriculum->is_preview))
                                                                                            <span class="cr-label-preview" 
                                                                                            x-data="{
                                                                                                type: '{{ $curriculum->type }}',
                                                                                                articleTitle: @js($curriculum->title),
                                                                                                articleContent: @js($curriculum->type === 'article' ? $curriculum->article_content : null),
                                                                                                videoUrl: @js($curriculum->type === 'scorm' ? scormEntryUrl($curriculum->id, $curriculum->media_path, $curriculum->updated_at?->timestamp) : ($curriculum->type === 'genially_link' ? (new \Modules\Courses\Services\Lessons\GeniallyHandler())->normalize((string) $curriculum->media_path) : getVideoUrl($curriculum))), 
                                                                                                viewContent() {
                                                                                                    if (this.type === 'article') {
                                                                                                        document.getElementById('articleModalLabel').innerHTML = this.articleTitle;
                                                                                                        document.querySelector('.cr-article-content').innerHTML = this.articleContent;
                                                                                                        new bootstrap.Modal(document.getElementById('articleModal')).show();
                                                                                                    } else {
                                                                                                        openVideoModal(this.videoUrl, this.type);
                                                                                                        document.getElementById('videoModalLabel').innerHTML = this.articleTitle;
                                                                                                    } 
                                                                                                }
                                                                                            }" 
                                                                                            @click="viewContent()">{{ __('courses::courses.preview') }}</span>
                                                                                        @endif
                                                                                    </span>
                                                                                </div>
                                                                            </div>
                                                                            <div class="cr-div-wrapper">
                                                                            <p class="cr-p">{{ strip_tags($curriculum->description) }}</p>
                                                                        </div>
                                                                    </div>
                                                                </li>
                                                                @endforeach
                                                            </ul>
                                                        @endif
                                                    </div>
                                                </div>
                                            @endforeach
                                        </div> 
                                    @endif
                                </div>
                            </div>
                        </div>
                        @endif
                        @if (!empty($course->faqs) && $course->faqs->isNotEmpty())
                            <div class="cr-overview-course" id="prerequisites-&-faq">
                                <h3>{{ __('courses::courses.faqs_title') }}</h3>
                                <div class="cr-faq-accordion cr-detail-faq-accordion">
                                    <div class="accordion">
                                        @foreach ($course->faqs as $index => $faq)
                                            <div class="accordion-item">
                                                <input type="radio" @if($index == 0) checked @endif name="accordion" id="faq-{{ $faq->id }}" class="accordion-checkbox">
                                                <label for="faq-{{ $faq->id }}" class="cr-course-item accordion-header">
                                                    <div class="cr-contentbox">
                                                        <span>{{ $faq->question }}</span>
                                                    </div>
                                                    <span class="accordion-icon">
                                                        <svg  width="18" height="18" viewBox="0 0 18 18" fill="none">
                                                            <path d="M4.5 6.75L9 11.25L13.5 6.75" stroke="#585858" stroke-linecap="round" stroke-linejoin="round"/>
                                                        </svg>
                                                    </span>
                                                </label>
                                                <div class="accordion-content">
                                                    <p>{!! cleanLessonHtml($faq->answer) !!}</p>
                                                </div>
                                            </div>
                                        @endforeach
                                    </div>   
                                </div>
                            </div>
                        @endif
                        @if (!empty($course->prerequisites))
                            <div class="cr-overview-course" id="prerequisites-&-faq">
                                <h3>{{ __('courses::courses.prerequisites_title') }}</h3>
                                <div class="cr-prerequisites-frame">
                                {!! cleanLessonHtml($course->prerequisites) !!}
                                </div>
                            </div>
                        @endif
                        @if (!empty($course->ratings) && $course?->ratings?->count() > 0)
                            <div x-data="{
                                showMore : false,
                                totalRatings : {{ $course->ratings?->count() }},
                                showMoreRatings(){
                                    this.showMore = !this.showMore;
                                }
                            }" class="cr-overview-course cr-overview-rating" id="reviews">
                                <h3>{{ __('courses::courses.reviews') }}</h3>
                                @foreach ($course->ratings as $index =>$rating)
                                
                                    <div class="cr-review" @if($index >= 4) x-show="showMore" @endif>
                                        @if (!empty($rating->student?->profile?->image) && mediaExists($rating->student?->profile?->image))
                                            <img src="{{ mediaUrl($rating->student?->profile?->image) }}" alt="{{ $rating->student?->profile?->full_name }}">
                                        @else
                                        <img src="{{ resizedImage('placeholder.png',42,42) }}" alt="{{ $rating->student?->profile?->full_name }}" />
                                        @endif
                                        <div class="cr-review-content">
                                            <div class="cr-review-rating-main">
                                                <div class="cr-review-star">
                                                    <div class="cr-review-name">
                                                        @if (!empty($rating->student?->profile?->full_name))
                                                            <h4>{{ $rating->student?->profile?->full_name }}</h4>
                                                        @endif
                                                        @if(!empty($rating?->student?->address?->country?->short_code))
                                                        <div class="am-custom-tooltip">
                                                            <span class="am-tooltip-text">
                                                                <span>{{ ucfirst($rating?->student?->address?->country?->name) }}</span>
                                                            </span>
                                                            <span class="flag flag-{{ strtolower($rating?->student?->address?->country?->short_code) }}"></span>
                                                        </div>
                                                        @endif
                                                    </div>
                                                    @if (!empty($rating->created_at))
                                                        <span>{{ dateEs($rating->created_at) }}</span>
                                                    @endif
                                                </div>
                                                <div class="cr-reviews-content">
                                                    <span class="cr-stars cr-{{ floor($rating->rating) }}star">
                                                        @for ($i = 1; $i <= 5; $i++)
                                                        <i class="am-icon-star-01"></i>
                                                        @endfor
                                                    </span>
                                                    <div class="cr-review-rating">
                                                        <span>{{ $rating->rating }} <em>/5.0</em></span>
                                                    </div>
                                                </div>
                                            </div>
                                            <p>{!! $rating->comment !!}</p>
                                        </div>
                                    </div>
                                @endforeach
                                @if($course->ratings?->count() > 4)
                                    <a href="javascript:void(0);" @click="showMoreRatings()" class="cr-review-button" x-text="showMore ? '{{ __('courses::courses.show_less') }}' : '{{ __('courses::courses.show_more') }}'"></a>
                                @endif
                            </div>
                        @endif
                    </div>
                    <!-- === Sidebar Start === -->
                    <div class="cr-course-sidebar">
                        <div class="cr-course-card" x-data="{ showVideo: false }" x-init="setTimeout(() => showVideo = true, 500)">
                            <figure 
                                class="cr-image-wrapper" 
                                x-data="{ 
                                    isOpen: false, 
                                    videoUrl: '{{ url(mediaUrl($course?->promotionalVideo?->path)) }}',
                                    embedUrl: @js(\Modules\Courses\Services\PromoVideo::embedUrl($course->promo_video_url)),
                                    courseId: '{{ $course->id }}',
                                    playVideo() {
                                        this.isOpen = true;
                                        this.$nextTick(() => {
                                            let video = document.getElementById(`course-${this.courseId}`);
                                            if (video) {
                                                video.load();
                                            }
                                        });
                                    }
                                }">
                                <template x-if="isOpen && embedUrl">
                                    <div class="cr-video-modal">
                                        <iframe :src="embedUrl" title="Video del curso" style="width: 100%; height: 100%; border: 0;" allow="autoplay; fullscreen; picture-in-picture; encrypted-media" allowfullscreen referrerpolicy="strict-origin-when-cross-origin"></iframe>
                                    </div>
                                </template>
                                <template x-if="isOpen && !embedUrl">
                                    <div class="cr-video-modal">
                                        <video :id="'course-'+courseId" onloadeddata="let player = videojs(this); player.removeClass('d-none'); setTimeout(() => player.play(), 100);" class="d-none video-js vjs-default-skin d-none-playBtn" width="100%" height="100%" controls>
                                            <source :src="videoUrl" type="video/mp4" x-ref="video" >
                                        </video>
                                    </div>
                                </template>
                                <template x-if="!isOpen">
                                    <img loading="lazy" decoding="async" height="200" width="360" src="{{ !empty($course?->thumbnail?->path) ? mediaThumb($course?->thumbnail?->path, 640) : asset('modules/courses/images/course.png') }}" alt="{{ $course?->title }}" class="cr-background-image {{ empty($course?->thumbnail?->path) ? 'cr-background-image--placeholder' : '' }}" />
                                </template>
                                @if(\Modules\Courses\Services\PromoVideo::embedUrl($course->promo_video_url) || (!empty($course?->promotionalVideo?->path) && mediaExists($course?->promotionalVideo?->path)))
                                    <template x-if="!isOpen">
                                        <figcaption>
                                            <button type="button" @click="playVideo()" aria-label="Reproducir video">
                                                <svg width="14" height="18" viewBox="0 0 14 18" fill="none">
                                                    <path d="M0.109375 12.9487V5.0514C0.109375 3.16703 0.109375 2.22484 0.503774 1.69381C0.847558 1.23093 1.37438 0.93894 1.94911 0.892737C2.60845 0.839731 3.40742 1.33909 5.00537 2.33781L11.3232 6.28644C12.7629 7.18627 13.4828 7.63619 13.7296 8.21222C13.9452 8.7153 13.9452 9.28476 13.7296 9.78785C13.4828 10.3639 12.7629 10.8138 11.3232 11.7136L5.00537 15.6623C3.40742 16.661 2.60845 17.1603 1.94911 17.1073C1.37438 17.0611 0.847558 16.7691 0.503774 16.3063C0.109375 15.7752 0.109375 14.833 0.109375 12.9487Z" fill="white"/>
                                                </svg>
                                            </button>
                                        </figcaption>
                                    </template>
                                @endif
                            </figure>
                            <div class="cr-course-details">
                                @if (isPaidSystem() && !empty($course->pricing?->price) && !empty($course->pricing?->final_price) && $course->pricing?->price != 0.00 )
                                    <div class="cr-price-section">
                                        <div class="cr-price-wrapper">
                                            <div class="cr-price">
                                                <span class="cr-currency">{{ getCurrencySymbol() }}</span>
                                                <span class="cr-amount">{{ number_format($course->pricing?->final_price, 2) }}  </span>
                                            </div>
                                            @if(!empty($course->pricing?->price) && !empty($course->pricing?->discount))
                                                <del class="cr-discount">{{ number_format($course->pricing?->price, 2) }}</del>
                                            @endif
                                        </div>
                                        @if(!empty($course->pricing?->discount))
                                            <div class="cr-discount-label">{{ $course->pricing?->discount }}% {{ __('courses::courses.off') }}</div>
                                        @endif
                                    </div>
                                @else
                                    <div class="cr-price-wrapper">
                                        <span class="cr-amount">{{ __('courses::courses.free') }}</span>
                                    </div>
                                @endif
                                @php $hasIncludes = $course->isOnsite() || !empty($course->sections_count) || !empty($totalArticles) || !empty($totalVideos); @endphp
                                @if($hasIncludes)
                                <div class="cr-course-includes">
                                    <h2 class="cr-includes-title">{{ __('courses::courses.course_includes') }}:</h2>
                                    <ul class="cr-includes-list">
                                        @if($course->isOnsite() && $this->dates->isNotEmpty())
                                            <li class="cr-includes-item">
                                                <i class="am-icon-list-02"></i>
                                                <div class="cr-includes-text">
                                                    <span class="cr-includes-value">{{ $this->dates->count() }}</span>
                                                    <span class="cr-includes-label">{{ $this->dates->count() === 1 ? 'fecha disponible' : 'fechas disponibles' }}</span>
                                                </div>
                                            </li>
                                            <li class="cr-includes-item">
                                                <i class="am-icon-location"></i>
                                                <div class="cr-includes-text">
                                                    <span class="cr-includes-label">{{ $this->dates->pluck('city')->unique()->implode(', ') }}</span>
                                                </div>
                                            </li>
                                        @endif
                                        @if(!empty($course->sections_count))
                                            <li class="cr-includes-item">
                                                <i class="am-icon-list-02"></i>
                                                <div class="cr-includes-text">
                                                    <span class="cr-includes-value">{{ $course->sections_count }}</span>
                                                    <span class="cr-includes-label">{{ $course->sections_count > 1 ? __('courses::courses.topics') : __('courses::courses.topic') }}</span>
                                                </div>
                                            </li>
                                        @endif
                                        @if(!empty($course->curriculums_count))
                                            <li class="cr-includes-item">
                                                <i class="am-icon-book-1"></i>
                                                <div class="cr-includes-text">
                                                    <span class="cr-includes-value">{{ $course->curriculums_count }}</span>
                                                    <span class="cr-includes-label">{{ $course->curriculums_count > 1 ? __('courses::courses.lessons') : __('courses::courses.lesson') }}</span>
                                                </div>
                                            </li>
                                        @endif
                                        @if(!empty($totalArticles))
                                            <li class="cr-includes-item">
                                                <i class="am-icon-book"></i>
                                                <div class="cr-includes-text">
                                                    <span class="cr-includes-value">{{ number_format($totalArticles) }}</span>
                                                    <span class="cr-includes-label">{{ $totalArticles == 1 ? __('courses::courses.article') : __('courses::courses.articles') }}</span>
                                                </div>
                                            </li>
                                        @endif
                                        @if(!empty($totalVideos))
                                            <li class="cr-includes-item">
                                                <i class="am-icon-play"></i>
                                                <div class="cr-includes-text">
                                                    @php 
                                                        $total_duration = $course->curriculums->where('type', 'video')->sum('content_length');
                                                    @endphp
                                                    <span class="cr-includes-value">{{ number_format($totalVideos) }}</span>
                                                    <span class="cr-includes-label">{{ $totalVideos == 1 ? __('courses::courses.video') : __('courses::courses.videos') }} · {{ getCourseDuration($total_duration) }}</span>
                                                </div>
                                            </li>
                                        @endif
                                    </ul>
                                </div>
                                @endif
                            </div>
                            @if($course->isOnsite() && !$viewCourse && $isBuyable)
                                <div class="ev-pick__summary" data-testid="chosen-date">
                                    @if($selectedSession)
                                        <span>Tu fecha</span>
                                        <strong>{{ ucfirst($selectedSession->whenLabel()) }}</strong>
                                        <small>{{ $selectedSession->venue_name }} · {{ $selectedSession->city }}</small>
                                        @if($this->dates->count() > 1)<a href="#dates">Cambiar fecha</a>@endif
                                    @else
                                        <span>{{ $this->dates->isEmpty() ? 'Sin fechas disponibles por ahora' : 'Elige una fecha para continuar' }}</span>
                                        @unless($this->dates->isEmpty())<a href="#dates">Ver fechas ↓</a>@endunless
                                    @endif
                                </div>
                            @endif
                            <div class="cr-action-buttons">
                                @if($viewCourse && $course->isOnsite() && empty($course->sections_count) && (auth()->user()->hasRole('admin') || $course->instructor_id === auth()->id()))
                                    <a href="{{ $course->enrolleesUrl() }}" class="am-btn" data-testid="see-enrollees">Ver inscritos</a>
                                @elseif($viewCourse && $course->isOnsite() && empty($course->sections_count))
                                    <a href="{{ route('courses.course-taking', ['slug' => $course->slug, 'redirect' => 'course-detail']) }}" class="am-btn">Ver mi fecha</a>
                                @elseif($viewCourse)
                                    <a href="{{ route('courses.course-taking', ['slug' => $course->slug, 'redirect' => 'course-detail']) }}" class="am-btn">
                                        {{ __('courses::courses.view_course') }}
                                    </a>
                                @elseif($isBuyable && $course->isOnsite() && !$selectedSession)
                                    <a href="#dates" class="am-btn {{ $this->dates->isEmpty() ? 'am-btn_disable' : '' }}">{{ $this->dates->isEmpty() ? 'Sin fechas disponibles' : 'Elegir fecha' }}</a>
                                @elseif($isBuyable)
                                    @if($courseInCart)
                                        <a href="{{ route('checkout') }}" class="am-btn">
                                            {{ __('general.proceed_order') }}
                                        </a>
                                    @else
                                        @if(isPaidSystem())
                                            @if(isPrivateAcademy())
                                                @php $isFree = (float) ($course?->pricing?->final_price ?? 0) <= 0; @endphp
                                                <button class="am-btn" wire:click="buyNow" wire:loading.attr="disabled" wire:loading.class="am-btn_disable" wire:target="buyNow">
                                                    {{ $isFree ? 'Inscribirme gratis' : 'Comprar ahora' }}
                                                </button>
                                                @unless($isFree)
                                                <button class="ht-btn-ghost ht-addcart" wire:click="addToCart" wire:loading.attr="disabled" wire:target="addToCart">
                                                    {{ __('courses::courses.add_to_cart') }}
                                                </button>
                                                @endunless
                                            @else
                                                <button class="am-btn" wire:click="addToCart" wire:loading.attr="disabled" wire:loading.class="am-btn_disable" wire:target="addToCart">
                                                    {{ __('courses::courses.add_to_cart') }}
                                                </button>
                                            @endif
                                        @else
                                            <button class="am-btn" wire:click="enrollCourse" wire:loading.attr="disabled" wire:loading.class="am-btn_disable" wire:target="addToCart">
                                                {{ __('courses::courses.enroll_now') }}
                                            </button>
                                        @endif
                                    @endif
                                @endif
                            </div>
                            @if($isBuyable && !$viewCourse && isPaidSystem() && (float) ($course?->pricing?->final_price ?? 0) > 0)
                                <ul class="ht-paynote" data-testid="pay-note">
                                    @php $methods = paymentMethodLabels(); @endphp
                                    @if($methods)<li><strong>Paga con</strong> {{ implode(' · ', $methods) }}</li>@endif
                                    <li>Garantía de reembolso de {{ config('academy.refund_days') }} días</li>
                                    <li>Acceso inmediato tras el pago</li>
                                </ul>
                            @endif
                        </div>
                        @if (!empty($course->instructor))
                            <div class="am-similar-user">
                                <div class="am-tutordetail_user" @unless(isPrivateAcademy()) onclick="window.open(`{{ route('tutor-detail',['slug' => $course->instructor?->profile?->slug]) }}`, '_blank')" @endunless>
                                    @if(!empty($course->instructor->profile?->image))
                                        <figure class="am-tutorvone_img">
                                            <img loading="lazy" decoding="async" src="{{ url(mediaUrl($course->instructor->profile?->image)) }}" alt="{{ $course->instructor->profile?->short_name }}">
                                        </figure>
                                    @else
                                        <figure class="am-tutorvone_img"><span class="ht-avatar" aria-hidden="true">{{ \Illuminate\Support\Str::of($course->instructor->profile?->full_name ?? '?')->explode(' ')->take(2)->map(fn ($w) => \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr($w, 0, 1)))->implode('') }}</span></figure>
                                    @endif
                                    <div class="am-tutordetail_user_name">
                                        <h3>
                                            @if(!empty($course->instructor->profile?->full_name))  
                                                <a href="javascript:void(0);">{{ $course->instructor->profile?->full_name }}</a>
                                            @endif
                                            <div class="am-custom-tooltip">
                                                @if (!empty($course->instructor?->profile?->verified_at))
                                                <span class="am-tooltip-text">
                                                    <span>{{ __('courses::courses.verified') }}</span>
                                                </span>
                                                <i class="am-icon-user-check"></i>
                                                @endif
                                            </div>
                                            @if(!empty($course->instructor?->address?->country?->short_code))
                                                <div class="am-custom-tooltip">
                                                    <span class="am-tooltip-text">
                                                        <span>{{ ucfirst($course->instructor?->address?->country?->name) }}</span>
                                                    </span>
                                                    <span class="flag flag-{{ strtolower($course->instructor?->address?->country?->short_code) }}"></span>
                                                </div>
                                            @endif
                                        </h3>
                                        <span>{{ $course->instructor?->profile?->tagline }}</span>
                                    </div>
                                </div>
                                <ul class="am-tutorreviews-list">
                                    @if (!empty($instructorAvgReviews) && !empty($instructorReviewsCount))
                                        <li>
                                            <div class="am-tutorreview-item">
                                                <div class="am-tutorreview-item_icon">
                                                    <i class="am-icon-star-filled"></i>
                                                </div>
                                                    <span class="am-uniqespace">{{ number_format($instructorAvgReviews, 1) }} <em>/5.0 ({{ $instructorReviewsCount. ' '. ($instructorReviewsCount > 1 ? __('courses::courses.reviews') : __('courses::courses.review')) }} )</em></span>
                                                </div>
                                            </li>
                                        @endif
                                    <li>
                                        <div class="am-tutorreview-item">
                                            <div class="am-tutorreview-item_icon">
                                                <i class="am-icon-user-group"></i>
                                            </div>
                                            <span>{{ number_format($course->active_students_count) }}
                                                <em>
                                                    {{ $course->active_students_count == 1 ? __('courses::courses.active_student') : __('courses::courses.active_students') }}
                                                </em>
                                            </span>
                                        </div>
                                    </li>
                                    <li>
                                        <div class="am-tutorreview-item">
                                            <div class="am-tutorreview-item_icon">
                                                <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 18 18" fill="none"><g opacity="0.7"><path d="M9 16.5C13.1421 16.5 16.5 13.1421 16.5 9C16.5 4.85786 13.1421 1.5 9 1.5C4.85786 1.5 1.5 4.85786 1.5 9C1.5 13.1421 4.85786 16.5 9 16.5Z" stroke="#585858" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"></path><path d="M7.18201 7.23984C7.18201 6.4545 8.04578 5.97564 8.71184 6.39173L11.5295 8.15195C12.1564 8.54359 12.1564 9.45654 11.5295 9.84817L8.71184 11.6084C8.04578 12.0245 7.18201 11.5456 7.18201 10.7603V7.23984Z" stroke="#585858" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"></path></g></svg>
                                            </div>
                                            <span> {{ number_format( $this->instructorCoursesCount ) }} <em>{{ $this->instructorCoursesCount == 1 ? __('courses::courses.course') : __('courses::courses.courses') }}</em></span>
                                        </div>
                                    </li>
                                    @unless(isPrivateAcademy())
                                    <li>
                                        <div class="am-tutorreview-item">
                                            <div class="am-tutorreview-item_icon">
                                                <i class="am-icon-megaphone-01"></i>
                                            </div>
                                            <span><em>{{ __('courses::courses.i_can_speak') }}</em></span>
                                        </div>
                                    </li>
                                    <li>
                                        @if(!empty($course->instructor->languages))
                                        <div class="am-tutorreview-item">
                                            <div class="wa-tags-list">
                                                <ul>
                                                    @if(!empty($course->instructor->profile?->native_language))
                                                        <li>
                                                            <span>
                                                                {{ ucfirst($course->instructor->profile->native_language) }}
                                                                <em>{{ __('courses::courses.native') }}</em>
                                                            </span>
                                                        </li>
                                                    @endif
                                                    @foreach ($course->instructor->languages->take(2) as $language)
                                                        <li><span>{{ languageLabel($language->name) }}</span></li>
                                                    @endforeach
                                                    @if($course->instructor->languages->count() > 2)
                                                        <li><span>+{{ $course->instructor->languages->count() - 2 }} {{ __('courses::courses.more') }}</span></li>
                                                    @endif
                                                </ul>
                                            </div>
                                        </div>
                                        @endif
                                    </li>
                                    @endunless
                                </ul>
                                @if( !empty($course->instructor?->profile?->description))
                                    <p class="cr-instructor-bio">   
                                        {{ Str::words(strip_tags($course->instructor?->profile?->description), 50) }}
                                    </p>
                                @endif
                               
                                <div class="cr-profile-footer">
                                    @if(!empty($course->instructor?->socialProfiles) && $course->instructor?->socialProfiles->isNotEmpty())
                                        <ul class="cr-social-icons">
                                            @php
                                                $validProfiles = $course->instructor?->socialProfiles->filter(function($profile) {
                                                    return !empty($profile->url);
                                                })->take(4);
                                            @endphp
                                            @foreach ($validProfiles as $socialProfile)
                                                <li>
                                                    <a href="{{ $socialProfile->url }}" target="_blank">
                                                        <span class="am-tooltip-text">
                                                            <span>{{ $socialProfile->type }}</span>
                                                        </span>
                                                        @if($socialProfile->type == 'Pinterest')
                                                            <x-courses::icons.pinterest />
                                                        @else
                                                            <i class="{{ $socialIcons[$socialProfile->type] }}"></i>
                                                        @endif
                                                    </a>
                                                </li>
                                            @endforeach
                                        </ul>
                                    @endif
                                    @unless(isPrivateAcademy())
                                    <a href="{{ route('tutor-detail', ['slug' => $course->instructor?->profile->slug]) }}">
                                        <button class="cr-view-profile-btn">{{ __('courses::courses.view_profile') }}</button>
                                    </a>
                                    @endunless
                                </div>
                            </div>
                        @endif
                        <div class="share-course-container">
                            <h2 class="share-text">{{ __('courses::courses.share_this_course') }}</h2>
                            <div class="share-icons-container" x-data="{copied: false, textToCopy: '{{ route('courses.course-detail', ['slug' => $course->slug]) }}'}">
                                <button class="share-icon cr-facebook" aria-label="Share on Facebook" onclick="window.open('https://www.facebook.com/sharer/sharer.php?u={{ urlencode(route('courses.course-detail', ['slug' => $course->slug])) }}', '_blank', 'width=600,height=400')">
                                    <i class="am-icon-facebook-1"></i>
                                    <span class="am-tooltip-text">
                                        <span>{{ __('courses::courses.facebook') }}</span>
                                    </span>
                                </button>
                                <button class="share-icon cr-twitter" aria-label="Share on Twitter" onclick="window.open('https://twitter.com/intent/tweet?url={{ urlencode(route('courses.course-detail', ['slug' => $course->slug])) }}&text={{ urlencode($course->title) }}', '_blank', 'width=600,height=400')">
                                    <i class="am-icon-twitter-02"></i>
                                    <span class="am-tooltip-text">
                                        <span>{{ __('courses::courses.twitter') }}</span>
                                    </span>
                                </button>
                                <button class="share-icon cr-linkedin" aria-label="Share on LinkedIn" onclick="window.open('https://www.linkedin.com/shareArticle?mini=true&url={{ urlencode(route('courses.course-detail', ['slug' => $course->slug])) }}&title={{ urlencode($course->title) }}', '_blank', 'width=600,height=400')">
                                    <i class="am-icon-linkedin-02"></i>
                                    <span class="am-tooltip-text">
                                        <span>{{ __('courses::courses.linkedin') }}</span>
                                    </span>
                                </button>
                                <button class="share-icon cr-instagram" aria-label="Share via Instragram" onclick="window.open('https://www.instagram.com/sharer?url={{ urlencode(route('courses.course-detail', ['slug' => $course->slug])) }}', '_blank', 'width=600,height=400')">
                                    <i class="am-icon-instagram"></i>
                                    <span class="am-tooltip-text">
                                        <span>{{ __('courses::courses.instagram') }}</span>
                                    </span>
                                </button>
                                <button 
                                    class="more-options" 
                                    aria-label="Copy Link" 
                                    @click="navigator.clipboard.writeText(textToCopy).then(() => { copied = true; setTimeout(() => copied = false, 2000) }).catch(() => {})"
                                >
                                <template x-if="copied">
                                    <span class="fw-bookmark fw-invite" x-show="copied" x-transition>{{ __('general.copied') }}</span>
                                </template>
                                    <i class="am-icon-copy-01"></i>
                                </button>
                            </div>
                        </div>
                        @if(!empty($course->tags))
                            <div class="tags-container">
                                <h2 class="tags-title">{{ __('courses::courses.tags') }}</h2>
                                <div class="tags-list" role="list">
                                    @foreach ($course->tags as $tag)
                                    <span class="tag" role="listitem" tabindex="0">{!! ucfirst($tag) !!}</span>
                                    @endforeach
                                </div>
                            </div>
                        @endif
                    </div>
                </div>
            </section>
            @include('courses::partials.recommendations', ['title' => 'Otros alumnos también tomaron', 'recs' => app(\Modules\Courses\Services\CourseRecommendationService::class)->related($course, auth()->user(), 4)])
        </div>
    </div>
    <!-- Video.js Player Modal -->
    <div wire:ignore.self class="modal fade cr-promotional-video " id="videoModal" tabindex="-1" aria-labelledby="videoModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg">
            <div class="modal-content">
                <div class="am-modal-header">
                    <h2 id="videoModalLabel">{{ __('courses::courses.promotional_video') }}</h2>
                    <span class="cr-close" data-bs-dismiss="modal">
                        <i class="am-icon-multiply-01"></i>
                    </span>
                </div>
                <div class="am-modal-body">
                    <div class="cr-offering-videojs"></div>
                </div>
            </div>
        </div>
    </div>
    <!-- Article Modal -->
    <div wire:ignore.self class="modal fade cr-article-modal" id="articleModal" tabindex="-1" aria-labelledby="articleModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg">
            <div class="modal-content">
                <div class="am-modal-header">
                    <h2 id="articleModalLabel"></h2>
                    <span class="am-closepopup" data-bs-dismiss="modal">
                        <i class="am-icon-multiply-01"></i>
                    </span>
                </div>
                <div class="am-modal-body">
                    <div class="cr-article-content"></div>
                </div>
            </div>
        </div>
    </div>
    {{-- Barra de compra fija en móvil: aparece cuando el botón principal sale de la pantalla --}}
    @if($isBuyable || $viewCourse)
        <div class="ht-buybar" x-show="barOn" x-cloak x-transition.opacity style="display:none" data-testid="buy-bar">
            @if($viewCourse)
                <a class="am-btn ht-buybar__cta" href="{{ route('courses.course-taking', ['slug' => $course->slug, 'redirect' => 'course-detail']) }}">{{ $course->isOnsite() && empty($course->sections_count) ? 'Ver mi fecha' : __('courses::courses.view_course') }}</a>
            @else
                <div class="ht-buybar__price">
                    @if(!empty($course?->pricing?->final_price))
                        <strong>{!! formatAmount($course->pricing->final_price, true) !!}</strong>
                        @if(!empty($course->pricing->discount) && $course->pricing->price > $course->pricing->final_price)<s>{!! formatAmount($course->pricing->price, true) !!}</s>@endif
                    @else
                        <strong>{{ __('courses::courses.free') }}</strong>
                    @endif
                </div>
                @if($course->isOnsite() && !$selectedSession)
                    <a href="#dates" class="am-btn ht-buybar__cta {{ $this->dates->isEmpty() ? 'am-btn_disable' : '' }}">{{ $this->dates->isEmpty() ? 'Sin fechas' : 'Elegir fecha' }}</a>
                @elseif($courseInCart)
                    <a href="{{ route('checkout') }}" class="am-btn ht-buybar__cta">{{ __('general.proceed_order') }}</a>
                @elseif(isPaidSystem() && isPrivateAcademy())
                    <button class="am-btn ht-buybar__cta" wire:click="buyNow" wire:loading.attr="disabled" wire:target="buyNow">{{ (float) ($course?->pricing?->final_price ?? 0) <= 0 ? 'Inscribirme gratis' : 'Comprar ahora' }}</button>
                @elseif(isPaidSystem())
                    <button class="am-btn ht-buybar__cta" wire:click="addToCart" wire:loading.attr="disabled" wire:target="addToCart">{{ __('courses::courses.add_to_cart') }}</button>
                @else
                    <button class="am-btn ht-buybar__cta" wire:click="enrollCourse" wire:loading.attr="disabled">{{ __('courses::courses.enroll_now') }}</button>
                @endif
            @endif
        </div>
    @endif
</div>
@push('styles')
<link rel="stylesheet" href="{{ asset('modules/courses/css/main.css') }}">
<style>.cr-preview-scorm{height:min(66vh,640px);border:0;display:block}</style>
@vite([
    'public/css/videojs.css',
    'public/css/flags.css',
])
@endpush

@push('scripts')
<script src="{{ asset('js/video.min.js') }}"></script>
<script src="{{ asset('js/scorm-api-wrapper.js') }}?v={{ @filemtime(public_path('js/scorm-api-wrapper.js')) }}"></script>

<script type="text/javascript" data-navigate-once>

     function openVideoModal(videoPath, type) {
        var videoModal = new bootstrap.Modal(document.getElementById('videoModal'));
        let player = null;
        let id = 'ar-video_' + Math.random().toString(36).substring(2, 15);
      
        const container = document.querySelector('.cr-offering-videojs');

        const embedded = ['yt_link', 'vm_link', 'genially_link', 'scorm'].includes(type);
        document.querySelector('#videoModal .modal-dialog').classList.toggle('modal-xl', type === 'scorm');
        if (type === 'scorm') HorizontiaScorm.open({ preview: true });   // before the package loads: it looks for the API as soon as it starts
        container.innerHTML = embedded
        ? `<iframe id="${id}" class="cr-promotional-video${type === 'scorm' ? ' cr-preview-scorm' : ''}" width="100%" height="400" src="${videoPath}" frameborder="0" allow="autoplay; fullscreen" allowfullscreen></iframe>`
        : `<video id="${id}" class="video-js vjs-default-skin d-none cr-promotional-video" width="100%" height="400" controls></video>`;
        // An embedded lesson or video would keep sounding behind the page
        if (embedded) document.getElementById('videoModal').addEventListener('hidden.bs.modal', () => { container.innerHTML = ''; }, { once: true });

        if (!embedded) {
            setTimeout(() => {
                player = videojs(id);
                player.src({ type: 'video/mp4', src: videoPath });
                player.ready(function () {
                    player.play();
                    player.removeClass('d-none');
                });
            }, 100);
        }
        videoModal.show();
    };
    function initializeVideoPlayer(videoElement, courseId) {
        alert(videoElement);
        if (!videoElement.player) {
            let player = videojs(videoElement);
            videoElement.player = player;
            
            player.on('loadstart', function() {
                player.addClass('vjs-waiting');
                $(`#cr-card-skeleton-${courseId}`).remove();
                player.removeClass('d-none');
            });
            
            player.on('loadeddata', function() {
                player.removeClass('vjs-waiting');
                player.removeClass('d-none');
                $(`#cr-card-skeleton-${courseId}`)?.remove();
            });
            
            player.on('playing', function() {
                let players = document.querySelectorAll('.video-js');
                let current = document.getElementById(this.id());
                players.forEach((element) => {
                    if(current != element){
                        let otherPlayer = videojs(element);
                        if (!otherPlayer.paused()) {
                            otherPlayer.pause();
                        }
                    }
                });
            });
        }
    }
</script>
@endpush