<div class="cr-coursesdetails">
    <aside class="au-side" id="au-outline" aria-label="Contenido del curso">
        <a class="au-side__brand" href="{{ url('/') }}"><img src="{{ $logo }}" alt="Horizontia"></a>
        @if (!empty($backRoute))
            <a class="au-side__back" href="{{ $backRoute }}"><x-panel.icon name="chevron-left" /> {{ __('courses::courses.back_to_course') }}</a>
        @endif
        <h1 class="au-side__title">{{ $course->title }}</h1>
        <div class="au-side__scroll" id="cr-sidebar_accordion">
            @foreach ($course->sections as $key => $section)
                @php $open = ($activeCurriculum['section_id'] ?? null) == $section->id; @endphp
                <section class="au-sec">
                    <button type="button" @class(['au-sec__head', 'collapsed' => !$open]) data-bs-toggle="collapse" data-bs-target="#cr-collapse{{ $key }}" aria-expanded="{{ $open ? 'true' : 'false' }}" aria-controls="cr-collapse{{ $key }}">
                        <span><strong>{{ $key + 1 }}. {{ $section->title }}</strong>
                            <small>{{ $role == 'student' ? $section->curriculums->whereIn('id', $doneLessons)->count() . ' de ' . $section->curriculums->count() : trans_choice('{1}1 lección|[2,*]:count lecciones', $section->curriculums->count()) }}@if ($length = getCourseDuration($section->curriculums->sum('content_length'))) · {{ $length }}@endif</small></span>
                        <x-panel.icon name="chevron-down" />
                    </button>
                    <div @class(['collapse', 'show' => $open]) id="cr-collapse{{ $key }}" data-bs-parent="#cr-sidebar_accordion">
                        <ul class="au-lessons">
                            @foreach ($section->curriculums as $curriculum)
                                @php $isActive = ($activeCurriculum['id'] ?? null) == $curriculum->id; $isDone = in_array($curriculum->id, $doneLessons); @endphp
                                <li class="cr-sidebar_accordion_content_item">
                                    {{-- Only the id travels: the lesson body (test answers, private links) is loaded and filtered on the server. --}}
                                    <a href="{{ route('courses.course-taking', ['slug' => $course->slug, 'leccion' => $curriculum->id]) }}" @class(['cr-active' => $isActive, 'is-done' => $isDone]) @if ($isActive) aria-current="true" @endif wire:click.prevent="setActiveCurriculum({{ $curriculum->id }})">
                                        <i class="au-lessons__mark" aria-hidden="true"><x-panel.icon :name="$isDone ? 'check' : ($lessonIcons[$curriculum->type] ?? 'play')" /></i>
                                        <span>{{ $curriculum->title }}@if ($isDone)<span class="visually-hidden"> (completada)</span>@endif
                                            @if ($length = getCourseDuration($curriculum->content_length))<small>{{ $length }}</small>@endif</span>
                                    </a>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                </section>
            @endforeach
        </div>
    </aside>
    <div class="au-scrim" data-aula-scrim></div>
    <div class="cr-coursedetails_content">
        <header wire:ignore class="hz-topbar au-top">
            <button type="button" class="hz-iconbtn" data-aula-outline aria-controls="au-outline" aria-expanded="true" aria-label="Mostrar u ocultar el contenido del curso"><x-panel.icon name="menu" /></button>
            @role('student')
                <div class="au-progress" x-data="{ progress: @js((int) floor($progress)), certUrl: @js($certificateUrl) }" x-on:certificate-ready.window="certUrl = $event.detail.url"
                    x-on:updated-progress.window="
                        progress = Math.floor($event.detail.progress);
                        if ($event.detail.resultAssigned) { new bootstrap.Modal(document.getElementById('course_completed_popup')).show(); }
                    ">
                    <span class="au-progress__label">{{ __('courses::courses.course_progress') }}</span>
                    <span class="st-bar" role="progressbar" aria-label="{{ __('courses::courses.course_progress') }}" aria-valuemin="0" aria-valuemax="100" :aria-valuenow="progress"><i :style="'width: ' + progress + '%'"></i></span>
                    <strong x-text="progress + '%'"></strong>
                    <a x-show="certUrl" x-cloak :href="certUrl" target="_blank" rel="noopener" class="hz-btn hz-btn--sm" data-testid="cert-link"><x-panel.icon name="award" /> <span>Ver mi certificado</span></a>
                </div>
            @endrole
            <div class="hz-topbar__actions">
                <button type="button" class="hz-btn hz-btn--secondary hz-btn--sm au-share" data-bs-toggle="modal" data-bs-target="#cr-sharemodal"><x-panel.icon name="external" /> <span>{{ __('courses::courses.share') }}</span></button>
                <x-panel.topbar-actions :compact="true" />
            </div>
        </header>
        <div class="cr-coursedetails_body">
            @if($myDate)
                <link rel="stylesheet" href="{{ asset('css/onsite.css') }}">
                <section class="ht-aula-date" data-testid="aula-date">
                    <h3>Tu fecha presencial @if($myDate->isCancelled())<small>(cancelada)</small>@endif</h3>
                    <dl>
                        <dt>Cuándo</dt><dd>{{ $myDate->whenLabel() }}@if($myDate->schedule_note) · {{ $myDate->schedule_note }}@endif</dd>
                        <dt>Dónde</dt><dd>{{ $myDate->fullAddress() }}</dd>
                        @if($myDate->venue_notes)<dt>Indicaciones</dt><dd>{{ $myDate->venue_notes }}</dd>@endif
                    </dl>
                    @unless($myDate->isCancelled())
                        <a href="{{ $myDate->mapUrl() }}" target="_blank" rel="noopener">Cómo llegar</a> ·
                        <a href="{{ route('courses.onsite.ics', $myDate->id) }}">Añadir al calendario</a>
                    @else
                        <p>Escríbenos para elegir otra fecha o tramitar tu reembolso.</p>
                    @endunless
                </section>
            @endif
            @if ($lesson)
                <header class="au-lesson" data-testid="lesson-head">
                    <p>{{ $lesson->section }} · Lección {{ $lesson->number }} de {{ $lesson->total }}</p>
                    @unless (in_array($activeCurriculum['type'], ['assignment', 'live'], true))<h2>{{ $activeCurriculum['title'] }}</h2>@endunless
                    @if ($lesson->done)
                        <x-panel.badge tone="success">Completada</x-panel.badge>
                    @elseif ($lesson->due)
                        <x-panel.badge :tone="$lesson->due->isPast() ? 'danger' : 'info'">{{ $lesson->due->isPast() ? 'Venció' : 'Entrega' }}: {{ \Modules\Courses\Services\StudyPlanner::dayLabel($lesson->due) }}</x-panel.badge>
                    @endif
                </header>
            @endif
            <div class="cr-coursedetails_body_video">
                @if(!empty($activeCurriculum))
                    @php 
                        $nextItem = $nextCurriculumItem[$activeCurriculum['id']];
                    @endphp
                    @if(!empty($nextItem))
                        <div class="cr-next-curriculum d-none" >
                            <div class="cr-next-curriculum_content">
                                <span>{{ __('courses::courses.subtitle') }}</span>
                                <h2 class="cr-next-curriculum-title">{{ $nextItem['title'] }}</h2>
                                <p class="cr-next-curriculum-description">{{ $nextItem['description'] }}</p>
                                <button class="cr-next-curriculum_btn" wire:click.prevent="nextCurriculum({{ $nextItem['id'] }})">
                                    @if( in_array($nextItem['type'], ['video','yt_link','vm_link']) )
                                        <i class="am-icon-play-filled"></i>{{ __('courses::courses.play_next') }}
                                    @else
                                        <i class="am-icon-book-1"></i> {{ __('courses::courses.next') }}
                                    @endif
                                    <span class="ht-next-count" aria-live="polite"></span>
                                </button>
                                <a href="#" class="ht-next-cancel">Quedarme en esta lección</a>
                            </div>
                        </div>
                    @endif

                    @if($activeCurriculum['type'] == 'video')
                        <div class="cr-card-skeleton" id="cr-card-skeleton-{{ $activeCurriculum['id'] }}">
                            <div class="cr-image-wrapper-skeleton">
                            </div>
                        </div>
                        <div class="cr-coursetasking-video"
                            x-data="{}"
                            x-init="$nextTick(() => {
                                const vid = document.getElementById('video-{{ $activeCurriculum['id'] }}');
                                if (!vid) return;
                                const player = videojs(vid, { controls: true, autoplay: false, playbackRates: [0.5, 1, 1.5, 2] });
                                player.ready(() => {
                                    player.load();
                                    const sk = document.getElementById('cr-card-skeleton-{{ $activeCurriculum['id'] }}');
                                    if (sk) sk.style.display = 'none';
                                });
                                @role('student')
                                if (window.crLessonVideo) crLessonVideo.track(player, {{ (int) $activeCurriculum['id'] }}, '{{ route('courses.lesson-position') }}', '{{ csrf_token() }}', {{ (int) app(\App\Services\LessonProgressService::class)->resumeAt(auth()->user(), (int) $activeCurriculum['id']) }});
                                @endrole
                            })"
                        >
                            <video
                                id="video-{{ $activeCurriculum['id'] }}"
                                preload="auto"
                                class="video-js vjs-default-skin"
                                onplay="updateWatchtime({{ $activeCurriculum['id'] }})"
                                width="100%"
                                controls
                            >
                                <source src="{{ $activeCurriculum['media_path'] }}" type="video/mp4">
                            </video>
                            @if(!empty(setting('_general.watermark_logo')))
                                <strong class="am-logo"><img src="{{ url(mediaUrl(setting('_general.watermark_logo')[0]['path'])) }}" alt=""></strong>
                            @endif
                            <div class="cr-video-info">
                                <figure>
                                    @if (!empty($course?->instructor?->profile?->image) && mediaExists($course?->instructor?->profile?->image))
                                        <img src="{{ resizedImage($course?->instructor?->profile?->image,50,50) }}" alt="{{ $course?->instructor?->profile?->image }}" />
                                    @else
                                        <img src="{{ setting('_general.default_avatar_for_user') ? url(mediaUrl(setting('_general.default_avatar_for_user')[0]['path'])) : resizedImage('placeholder.png', 50, 50) }}" alt="{{ $course?->instructor?->profile?->image }}" />
                                    @endif
                                </figure>
                                @if(!empty($course?->instructor?->profile?->full_name) || !empty($course?->instructor?->profile?->tagline))
                                <h6>
                                    @if(!empty($course?->instructor?->profile?->full_name))
                                        {{$course?->instructor?->profile?->full_name}}
                                    @endif
                                    @if(!empty($course?->instructor?->profile?->tagline))
                                        <span>{{$course?->instructor?->profile?->tagline}}</span>
                                    @endif
                                </h6>
                                @endif
                            </div>
                        </div>                    
                    @elseif($activeCurriculum['type'] == 'yt_link')
                        @php
                            // media_path is stored as a normalized embed URL; extract the video ID from it
                            preg_match('/youtube\.com\/embed\/([a-zA-Z0-9_-]{11})/', $activeCurriculum['media_path'], $ytMatches);
                            $yt_id = $ytMatches[1] ?? '';
                        @endphp
                        <div x-data="{
                            onYouTubeIframeAPIReady(videoId){
                                console.log('videoId: ' + videoId);
                                const ytPlayer = new YT.Player(`yt-video-${videoId}`, {
                                    events: {
                                        onReady: function (event) {
                                            const ytVideoDuration = event.target.getDuration();
                                            console.log('evt', ytVideoDuration, event);
                                            event.target.playVideo();
                                            console.log('Video started playing');
                                        },
                                        onStateChange: function (event) {
                                            console.log('onStateChange', event);
                                            if (event.data === YT.PlayerState.ENDED) {
                                                @role('student')
                                                @this.call('updateWatchtime', true);
                                                @endrole
                                                showNextItemContent();
                                            }
                                        }
                                    },
                                });
                                console.log('ytPlayer', ytPlayer);
                                ytPlayer.options.events.onStateChange = function() {
                                    console.log('onStateChange');
                                };
                            },
                        }">
                            <iframe
                                id="yt-video-{{ $activeCurriculum['id'] }}"
                                src="https://www.youtube-nocookie.com/embed/{{ $yt_id }}?enablejsapi=1&rel=0"
                                frameborder="0"
                                allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share"
                                x-on:load="onYouTubeIframeAPIReady('{{ $activeCurriculum['id'] }}')"
                                allowfullscreen
                            ></iframe>
                        </div>
                    @elseif($activeCurriculum['type'] == 'vm_link')
                        @php
                            $videoId = '';
                                if (preg_match('/vimeo\.com\/(\d+)/', $activeCurriculum['media_path'], $matches)) {
                                    $videoId = $matches[1];
                                }
                        @endphp
                            <div x-data="{
                                        onVimeoIframeAPIReady(videoId){
                                            console.log('videoId: ' + videoId);
                                            if(jQuery(`#vm-video-${videoId}`)?.length){
                                                const vimeoPlayer = new Vimeo.Player(`vm-video-${videoId}`);
                                                vimeoPlayer.on('ended', function() {
                                                    @role('student')
                                                    @this.call('updateWatchtime', true);
                                                    @endrole
                                                    showNextItemContent();
                                                });
                                            }
                                        },
                                    }">
                                <iframe
                                id="vm-video-{{ $activeCurriculum['id'] }}"
                                class="am-iframe-video"
                                src="https://player.vimeo.com/video/{{ $videoId }}?api=1&player_id=vm-video-{{ $activeCurriculum['id'] }}"
                                frameborder="0"
                                x-on:load="onVimeoIframeAPIReady('{{ $activeCurriculum['id'] }}')"
                                allowfullscreen
                                wire:key="profile-video-src-{{ $activeCurriculum['id'] . time() }}"></iframe>
                            </div>

                    @elseif($activeCurriculum['type'] == 'scorm')
                        {{-- wire:key: al pasar de un paquete a otro el reproductor se crea de nuevo (y con él, su sesión SCORM) --}}
                        <div class="cr-scorm-player" wire:key="scorm-{{ $activeCurriculum['id'] }}" x-data="{ loading: true, fullscreen: false }"
                            x-init="HorizontiaScorm.open(@js(['id' => (int) $activeCurriculum['id'], 'csrf' => csrf_token(), 'base' => url('/'), 'user' => (string) auth()->id(), 'name' => (string) auth()->user()?->profile?->full_name])); $nextTick(() => { $refs.paquete.src = @js(scormEntryUrl($activeCurriculum['id'], $activeCurriculum['media_path'], strtotime($activeCurriculum['updated_at'] ?? '') ?: null)); })"
                            x-on:scorm-finished.window="if ($event.detail.id === {{ (int) $activeCurriculum['id'] }}) { @role('student') $wire.scormCompleted($event.detail.id); @endrole showNextItemContent(); }"
                            x-on:fullscreenchange.window="fullscreen = !!document.fullscreenElement">
                            {{-- Header bar --}}
                            <div class="cr-scorm-header">
                                <div class="cr-scorm-header-left">
                                    <span class="cr-scorm-badge">
                                        <i class="am-icon-dataflow-04"></i>
                                        SCORM
                                    </span>
                                    <span class="cr-scorm-title">{{ $activeCurriculum['title'] ?? 'Contenido interactivo' }}</span>
                                </div>
                                <div class="cr-scorm-header-right">
                                    <button class="cr-scorm-action-btn"
                                        title="Pantalla completa"
                                        @click="
                                            let el = $el.closest('.cr-scorm-player');
                                            if (!document.fullscreenElement) { el.requestFullscreen(); }
                                            else { document.exitFullscreen(); }
                                        ">
                                        <template x-if="!fullscreen">
                                            <svg width="16" height="16" viewBox="0 0 16 16" fill="none">
                                                <path d="M2 5.5V2.5H5M11 2.5H14V5.5M14 10.5V13.5H11M5 13.5H2V10.5" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/>
                                            </svg>
                                        </template>
                                        <template x-if="fullscreen">
                                            <svg width="16" height="16" viewBox="0 0 16 16" fill="none">
                                                <path d="M5.5 2V5H2.5M10.5 2V5H13.5M13.5 11H10.5V14M2.5 11H5.5V14" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/>
                                            </svg>
                                        </template>
                                    </button>
                                </div>
                            </div>

                            {{-- iframe container --}}
                            <div class="cr-scorm-frame-wrap" wire:ignore :class="{ 'cr-scorm-loading': loading }">
                                <div class="cr-scorm-spinner" x-show="loading">
                                    <div class="cr-scorm-spinner-ring"></div>
                                    <span>Cargando contenido...</span>
                                </div>
                                <iframe
                                    id="scorm-iframe-{{ $activeCurriculum['id'] }}"
                                    x-ref="paquete"
                                    frameborder="0"
                                    allowfullscreen="true"
                                    allow="autoplay; fullscreen"
                                    x-on:load="if ($el.src) loading = false"
                                    :style="loading ? 'opacity:0;pointer-events:none' : 'opacity:1'"
                                    style="width:100%;height:100%;border:none;transition:opacity .3s;">
                                </iframe>
                            </div>

                            {{-- Footer --}}
                            @role('student')
                            <div class="cr-scorm-footer">
                                <span class="cr-scorm-hint">
                                    <i class="am-icon-info-circle"></i>
                                    Tu progreso se guarda automáticamente
                                </span>
                                @if(!empty($curriculumOrder[$activeCurriculum['id']]))
                                    <a href="javascript:void(0);"
                                        class="cr-scorm-next-btn"
                                        wire:click.prevent="nextCurriculum({{ $curriculumOrder[$activeCurriculum['id']] }})">
                                        Siguiente lección
                                        <svg width="16" height="16" viewBox="0 0 16 16" fill="none">
                                            <path d="M3 8H13M9 4L13 8L9 12" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/>
                                        </svg>
                                    </a>
                                @endif
                            </div>
                            @endrole
                        </div>
                    @elseif($activeCurriculum['type'] == 'genially_link')
                        <div class="" style="width: 100%; display: flex; flex-direction: column;">
                            <div style="width: 100%; height: 75vh; min-height: 600px; border-radius: 8px; overflow: hidden; background: #fff;">
                                <iframe 
                                    src="{{ (new \Modules\Courses\Services\Lessons\GeniallyHandler())->normalize((string) ($activeCurriculum['media_path'] ?? '')) ?? 'about:blank' }}" 
                                    frameborder="0" 
                                    allowfullscreen="true" 
                                    allow="autoplay; fullscreen" 
                                    style="width: 100%; height: 100%; border: none;">
                                </iframe>
                            </div>
                            @role('student')     
                                <div class="cr-coursedetails_article_actions" style="margin-top: 1.5rem; justify-content: flex-end; display: flex; padding-right: 1rem;">                                 
                                    @if( 
                                        isset($activeCurriculum['watchtime']['duration']) && isset($activeCurriculum['content_length'])
                                        && ($activeCurriculum['watchtime']['duration'] == $activeCurriculum['content_length'])
                                        )
                                        @if(!empty($curriculumOrder[$activeCurriculum['id']]))
                                            <a href="javascript:void(0);" class="am-btn" wire:click.prevent="nextCurriculum({{ $curriculumOrder[$activeCurriculum['id']] }})">{{ __('courses::courses.next_item') }}</a>
                                        @endif
                                        <button type="button" class="am-btnnext"><svg xmlns="http://www.w3.org/2000/svg" width="17" height="16" viewBox="0 0 17 16" fill="none"><path d="M3.16699 8.66667L6.50033 12L13.8337 4" stroke="#34A853" stroke-width="2.25" stroke-linecap="round" stroke-linejoin="round"/></svg> {{ __('courses::courses.completed') }}</button>
                                    @else
                                        <button type="button" class="am-btn" wire:click.prevent="markAsCompleted()">{{ __('courses::courses.mark_as_complete') }}</button>
                                    @endif
                                </div>
                        @endrole
                    @elseif($activeCurriculum['type'] == 'assignment')
                        @role('student')
                            @include('courses::livewire.student.course-taking.partials.quiz')
                        @endrole
                    @elseif($activeCurriculum['type'] == 'live')
                        @include('courses::livewire.student.course-taking.partials.live')
                    @elseif($activeCurriculum['type'] == 'article')
                        @role('student')     
                            <div 
                                id="article-{{ $activeCurriculum['id'] }}"
                                class="cr-coursedetails_article" 
                            >
                                <div class="cr-coursedetails_article_wrap">{!! cleanLessonHtml($activeCurriculum['article_content']) !!}</div>
                                <div class="cr-coursedetails_article_actions">                                 
                                    @if( 
                                        isset($activeCurriculum['watchtime']['duration']) && isset($activeCurriculum['content_length'])
                                        && ($activeCurriculum['watchtime']['duration'] == $activeCurriculum['content_length'])
                                        )
                                        @if(!empty($curriculumOrder[$activeCurriculum['id']]))
                                            <a href="javascript:void(0);" class="am-btn" wire:click.prevent="nextCurriculum({{ $curriculumOrder[$activeCurriculum['id']] }})">{{ __('courses::courses.next_item') }}</a>
                                        @endif
                                        <button type="button" class="am-btnnext"><svg xmlns="http://www.w3.org/2000/svg" width="17" height="16" viewBox="0 0 17 16" fill="none"><path d="M3.16699 8.66667L6.50033 12L13.8337 4" stroke="#34A853" stroke-width="2.25" stroke-linecap="round" stroke-linejoin="round"/></svg> {{ __('courses::courses.completed') }}</button>
                                    @else
                                        <button type="button" class="am-btn" wire:click.prevent="markAsCompleted()">{{ __('courses::courses.mark_as_complete') }}</button>
                                    @endif
                                </div>

                            </div>
                        @else
                            <div id="article-{{ $activeCurriculum['id'] }}" class="cr-coursedetails_article" >
                                <div class="cr-coursedetails_article_wrap">{!! cleanLessonHtml($activeCurriculum['article_content']) !!}</div>
                            </div>
                        @endrole
                    @endif
                @else
                    <div wire:ignore class="cr-image-wrapper" x-data="{
                        isPlaying: false,
                        url : '{{ asset(mediaUrl($course?->promotionalVideo?->path)) }}',
                        playVideo() {
                            this.isPlaying = true;
                            this.$nextTick(() => {
                                const player = videojs('promotional-video');
                                player.play();
                            });
                        }
                    }">
                        <template x-if="isPlaying">
                            <video class="video-js" data-setup='{"autoplay": true}' onloadeddata="videojs(this)" preload="auto" id="promotional-video" width="320" height="240" controls>
                                <source :src="url" type="video/mp4">
                            </video>
                        </template>
                        <template x-if="!isPlaying">
                            <figure class="cr-image-wrapper">
                                @if(!empty($course->thumbnail?->path) && mediaExists($course->thumbnail?->path))
                                    <img loading="lazy" decoding="async" src="{{ mediaThumb($course->thumbnail->path, 640) }}" alt="{{ $course->title }}" class="cr-background-image" />
                                @else
                                    <img src="{{ asset('modules/courses/images/course.png') }}" alt="{{ $course->title }}" class="cr-background-image--placeholder" />
                                @endif
                            
                                @if(!empty($course?->promotionalVideo?->path) && mediaExists($course?->promotionalVideo?->path))
                                    <figcaption @click="playVideo">
                                        <button >
                                            <i class="am-icon-play-filled"></i>
                                        </button>
                                    </figcaption>
                                @endif
                            </figure>
                        </template>
                    </div>
                    
                @endif
            </div>
            <div class="cr-coursecontent">
                <div class="cr-coursecontent_body" x-data="{ activeTab: 'cr-overview' }">
                    <ul wire:ignore class="cr-coursecontent_tabs nav nav-tabs" id="cr-coursecontenttab" role="tablist">
                        <li class="nav-item cr-coursecontent_tab" :class="{ 'active': activeTab === 'cr-overview' }" role="cr-coursecontent_tab">
                            <button class="nav-link" @click="activeTab = 'cr-overview'" id="cr-overview-tab" data-bs-toggle="tab" data-bs-target="#cr-overview" type="button" role="tab" aria-controls="cr-overview" aria-selected="true">{{ __('courses::courses.overview') }}</button>
                        </li>
                        <li class="nav-item cr-coursecontent_tab" :class="{ 'active': activeTab === 'cr-faq' }" role="cr-coursecontent_tab">
                            <button class="nav-link" @click="activeTab = 'cr-faq'" id="cr-faq-tab" data-bs-toggle="tab" data-bs-target="#cr-faq" type="button" role="tab" aria-controls="cr-faq" aria-selected="false">Preguntas frecuentes</button>
                        </li>
                        @if(\Nwidart\Modules\Facades\Module::has('forumwise') && \Nwidart\Modules\Facades\Module::isEnabled('forumwise') && !empty($course->discussion_forum))
                            <li class="nav-item cr-coursecontent_tab" :class="{ 'active': activeTab === 'cr-discussion' }" role="cr-coursecontent_tab">
                                <button class="nav-link" @click="activeTab = 'cr-discussion'" id="cr-discussion-tab" data-bs-toggle="tab" data-bs-target="#cr-discussion" type="button" role="tab" aria-controls="cr-discussion" aria-selected="false">{{ __('courses::courses.discussion_forum') }}</button>
                            </li>
                        @endif
                        <li class="nav-item cr-coursecontent_tab" :class="{ 'active': activeTab === 'cr-noticeboard' }" role="cr-coursecontent_tab">
                            <button class="nav-link" @click="activeTab = 'cr-noticeboard'" id="cr-noticeboard-tab" data-bs-toggle="tab" data-bs-target="#cr-noticeboard" type="button" role="tab" aria-controls="cr-noticeboard" aria-selected="false">Avisos</button>
                        </li>
                        @if (\App\Services\CommunityService::enabled())
                        <li class="nav-item cr-coursecontent_tab" :class="{ 'active': activeTab === 'cr-community' }" role="cr-coursecontent_tab">
                            <button class="nav-link" @click="activeTab = 'cr-community'" id="cr-community-tab" data-bs-toggle="tab" data-bs-target="#cr-community" type="button" role="tab" aria-controls="cr-community" aria-selected="false" data-testid="community-tab">Comunidad</button>
                        </li>
                        @endif
                        @role('student')
                        <li class="nav-item cr-coursecontent_tab" :class="{ 'active': activeTab === 'cr-notes' }" role="cr-coursecontent_tab">
                            <button class="nav-link" @click="activeTab = 'cr-notes'" id="cr-notes-tab" data-bs-toggle="tab" data-bs-target="#cr-notes" type="button" role="tab" aria-controls="cr-notes" aria-selected="false" data-testid="notes-tab">Mis notas</button>
                        </li>
                        @endrole
                        @if(isset($course->liveStreams) && $course->liveStreams->count() > 0)
                        <li class="nav-item cr-coursecontent_tab" :class="{ 'active': activeTab === 'cr-livestreams' }" role="cr-coursecontent_tab">
                            <button class="nav-link" @click="activeTab = 'cr-livestreams'" id="cr-livestreams-tab" data-bs-toggle="tab" data-bs-target="#cr-livestreams" type="button" role="tab" aria-controls="cr-livestreams" aria-selected="false">En vivo</button>
                        </li>
                        @endif
                    </ul>
                    <div class="cr-coursecontent_tabs_content tab-content" id="cr-tab-content" wire:ignore.self>
                        <div wire:ignore.self class="tab-pane fade active" x-bind:class="{ 'show active': activeTab === 'cr-overview' }" id="cr-overview" role="tabpanel" aria-labelledby="cr-overview-tab">
                            @if (!empty($course->description))
                                <div class="cr-overview-course cr-desc-section" 
                                    x-bind:class="{ 'cr-desc-section-show': showMore }" 
                                    id="overview" 
                                    x-data="{ 
                                        showMore: false,
                                        get textValue() {
                                            return this.showMore ? '{{ __('courses::courses.show_less') }}' : '{{ __('courses::courses.show_more') }}'
                                        }
                                    }"
                                >
                                <div class="cr-desc-content">
                                    <h3>{{ __('courses::courses.description') }}</h3>
                                    <p>{!! preg_replace('/<[^\/>]*>(\s|&nbsp;)*<\/[^>]*>/', '', $course->description) !!}</p>
                                </div>
                                    @if(strlen(strip_tags($course->description)) > 220)
                                        <a href="javascript:void(0);" 
                                           class="cr-show" 
                                           @click="showMore = !showMore"
                                           x-text="textValue">
                                        </a>
                                    @endif
                                </div>
                            @endif
                        </div>
                        <div wire:ignore.self class="tab-pane fade" x-bind:class="{ 'show active': activeTab === 'cr-faq' }" id="cr-faq" role="tabpanel" aria-labelledby="cr-faq-tab">
                            @if((!empty($course->faqs) && $course?->faqs?->count() > 0) || !empty($course->prerequisites))
                                @if (!empty($course->faqs) && $course->faqs->count() > 0)
                                    <div class="cr-overview-course" id="prerequisites-&-faq">
                                        <h3>{{ __('courses::courses.faqs_title') }}</h3>
                                        <div class="cr-faq-accordion cr-detail-faq-accordion">
                                            <div class="accordion">
                                                @foreach ($course->faqs as $key => $faq)
                                                    <div class="accordion-item">
                                                        <input type="radio" name="accordion" {{ $key == 0 ? 'checked' : '' }} id="faq-{{ $faq->id }}" class="accordion-checkbox">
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
                                    <div class="cr-overview-course" id="prerequisites">
                                        <h3>{{ __('courses::courses.prerequisites_title') }}</h3>
                                        <div class="cr-prerequisites-frame">
                                        {!! cleanLessonHtml($course->prerequisites) !!}
                                        </div>
                                    </div>
                                @endif
                            @else
                                <div class="hz-empty"><p>{{ __('courses::courses.no_faqs_available') }}</p></div>
                            @endif
                        </div>
                        @if(\Nwidart\Modules\Facades\Module::has('forumwise') && \Nwidart\Modules\Facades\Module::isEnabled('forumwise') && !empty($course->discussion_forum))
                            <div wire:ignore.self class="tab-pane fade" x-bind:class="{ 'show active': activeTab === 'cr-discussion' }" id="cr-discussion" role="tabpanel" aria-labelledby="cr-discussion-tab">
                                <div class="cr-overview-course cr-discussion-course">
                                    <h3>{{ __('courses::courses.discussion_forum') }}</h3>
                                    <livewire:courses::discussion-forum :topicId="$course->id" />
                                </div>
                            </div>
                        @endif
                        @if (\App\Services\CommunityService::enabled())
                            <div wire:ignore.self class="tab-pane fade" x-bind:class="{ 'show active': activeTab === 'cr-community' }" id="cr-community" role="tabpanel" aria-labelledby="cr-community-tab">
                                <div class="cr-overview-course">
                                    <h3>Comunidad del curso</h3>
                                    @livewire('frontend.course-community', ['courseId' => $course->id], key('community-' . $course->id))
                                </div>
                            </div>
                        @endif
                        @role('student')
                        @if (!empty($activeCurriculum['id']))
                            <div wire:ignore.self class="tab-pane fade" x-bind:class="{ 'show active': activeTab === 'cr-notes' }" id="cr-notes" role="tabpanel" aria-labelledby="cr-notes-tab">
                                <div class="cr-overview-course">
                                    <h3>Mis notas</h3>
                                    @livewire('frontend.lesson-notes', ['courseId' => $course->id, 'curriculumId' => (int) $activeCurriculum['id']], key('notes-' . $activeCurriculum['id']))
                                </div>
                            </div>
                        @endif
                        @endrole
                        <div wire:ignore.self class="tab-pane fade cr-noticeboard-tab" x-bind:class="{ 'show active': activeTab === 'cr-noticeboard' }" id="cr-noticeboard" role="tabpanel" aria-labelledby="cr-noticeboard-tab">
                            <div class="cr-forum-item-wrapper">
                                @if($course->noticeboards->count() > 0)
                                    <h3>{{ __('courses::courses.noticeboard') }}</h3>
                                    @foreach ($course->noticeboards as $noticeboard)
                                        <div class="cr-noticeboard-item">
                                            <span class="cr-noticeboard_date">{{ dateEs($noticeboard?->created_at) }}</span>
                                            <p>{!! cleanLessonHtml($noticeboard->content) !!}</p>
                                        </div>
                                    @endforeach
                                @else
                                    <div class="hz-empty"><p>{{ __('courses::courses.no_notices_posted') }}</p></div>
                                @endif
                            </div>
                        </div>
                        @if(isset($course->liveStreams) && $course->liveStreams->count() > 0)
                            <div wire:ignore.self class="tab-pane fade" x-bind:class="{ 'show active': activeTab === 'cr-livestreams' }" id="cr-livestreams" role="tabpanel" aria-labelledby="cr-livestreams-tab">
                                <div class="cr-overview-course">
                                    <h3>Próximas sesiones en vivo</h3>
                                    <div class="st-list">
                                        @foreach ($course->liveStreams as $liveStream)
                                            <div class="st-item">
                                                @include('courses::partials.date-tile', ['at' => $liveStream->date_time])
                                                <span class="st-item__text"><strong>{{ $liveStream->title }}</strong><small>{{ \Modules\Courses\Services\StudyPlanner::dayLabel($liveStream->date_time) }}, {{ $liveStream->date_time->format('H:i') }}@if ($liveStream->duration_minutes) · {{ $liveStream->duration_minutes }} min @endif</small>
                                                    @if ($liveStream->description)<small>{{ $liveStream->description }}</small>@endif</span>
                                                @if (in_array(\Modules\Courses\Services\LiveSessionService::phase($liveStream), ['soon', 'live'], true) && $liveStream->meeting_link)
                                                    <a href="{{ $liveStream->meeting_link }}" target="_blank" rel="noopener noreferrer" class="hz-btn hz-btn--sm">Unirme</a>
                                                @else
                                                    <small class="au-muted">El enlace se habilita 15 minutos antes</small>
                                                @endif
                                            </div>
                                        @endforeach
                                    </div>
                                </div>
                            </div>
                        @endif
                    </div>
                </div>
                <div class="cr-coursecontent_sidebar">
                    <div class="cr-course-sidebar" style="top: 0px;">
                        <div class="cr-course-card">
                            <div class="cr-course-details">
                                <div class="cr-course-includes">
                                    <h2 class="cr-includes-title">{{ __('courses::courses.course_includes') }}:</h2>
                                    <ul class="cr-includes-list">
                                        <li class="cr-includes-item">
                                            <i class="am-icon-list-02"></i>
                                            <div class="cr-includes-text">
                                                <span class="cr-includes-value">{{ $course->sections_count }}</span>
                                                <span class="cr-includes-label">{{ $course->sections_count > 1 ? __('courses::courses.topics') : __('courses::courses.topic') }}</span>
                                            </div>
                                        </li>
                                        <li class="cr-includes-item">
                                            <i class="am-icon-book-1"></i>
                                            <div class="cr-includes-text">
                                                <span class="cr-includes-value">{{ $course->curriculums_count }}</span>
                                                <span class="cr-includes-label">{{ $course->curriculums_count > 1 ? __('courses::courses.lessons') : __('courses::courses.lesson') }}</span>
                                            </div>
                                        </li>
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
                            </div>
                        </div>
                        @if( auth()->user()->role == 'student')
                            <div class="cr-course-card">
                                <div class="cr-course-details">
                                    @if(empty($studentRating))
                                    <div class="cr-course-includes cr-course-rating-wrap">
                                        <div>
                                            <div class="cr-course-rating">
                                                <h2>{{ __('courses::courses.leave_rating') }}</h2>
                                                <div class="cr-rating-container">
                                                    <span x-data="{ rating: @entangle('rating') }" 
                                                        x-bind:class="'cr-stars' + (rating ? ' cr-' + rating + 'star' : '')"
                                                        class="cr-stars">
                                                        @for ($i = 1; $i <= 5; $i++)
                                                            <i class="am-icon-star-01" 
                                                            id="rating-{{ $i }}" 
                                                            x-on:click="rating = {{ $i }}"
                                                            x-bind:class="{ 'active': rating >= {{ $i }} }"></i>
                                                        @endfor
                                                    </span>
                                                </div>
                                            </div>
                                            @error('rating')
                                                <span class="am-error-msg">{{ $message }}</span>
                                            @enderror
                                        </div>
                                        <div class="cr-rating-form" x-data="{ show: false, description: @entangle('description') }">
                                            <textarea class="form-control" aria-label="Tu comentario sobre el curso" placeholder="{{ __('courses::courses.write_description') }}" x-model="description"></textarea>
                                            <template x-if=" description?.length > 0">
                                                <div class="cr-character-count-wrapper">
                                                    <span class="cr-character-count" x-text="1000 - description.length"></span> 
                                                    {{ __('courses::courses.characters_left') }}
                                                </div>
                                            </template>
                                            @error('description')
                                                <span class="am-error-msg">{{ $message }}</span>
                                            @enderror
                                        </div>
                                        <div class="cr-rating-btn-wrapper">
                                            <button class="am-btn cr-rating-btn" wire:click.prevent="submitRating" wire:loading.attr="disabled" wire:loading.class="am-btn_disabled">{{ __('courses::courses.submit') }}</button>
                                        </div>
                                    </div>
                                    @else
                                        <div class="cr-course-includes cr-course-rating-wrap">
                                            <div>
                                                <h2>Tu opinión del curso</h2>
                                            </div>
                                            <div x-data="{ rating: {{ $studentRating->rating }} }" class="cr-rating-container">
                                                <span x-bind:class="'cr-stars' + (rating ? ' cr-' + rating + 'star' : '')"
                                                        class="cr-stars">
                                                        @for ($i = 1; $i <= 5; $i++)
                                                            <i class="am-icon-star-01" 
                                                            id="rating-{{ $i }}" 
                                                            x-on:click="rating = {{ $i }}"
                                                            x-bind:class="{ 'active': rating >= {{ $i }} }"></i>
                                                        @endfor
                                                    </span>
                                            </div>
                                            <div class="cr-rating-description">
                                                <p>{!! $studentRating->comment !!}</p>
                                            </div>
                                        </div>
                                    @endif
                                </div>
                            </div>
                        @endif
                        @if (!empty($course->instructor))
                            <div class="am-similar-user">
                                <div class="am-tutordetail_user" onclick="window.open(`{{ route('tutor-detail',['slug' => $course->instructor?->profile?->slug]) }}`, '_blank')">
                                    @if(!empty($course->instructor->profile?->image))
                                        <figure class="am-tutorvone_img">
                                            <img src="{{ url(mediaUrl($course->instructor->profile?->image)) }}" alt="{{ $course->instructor->profile?->short_name }}">
                                        </figure>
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
                                                <span class="flag flag-{{ strtolower($course->instructor?->address?->country?->short_code) }}"></span>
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
                                                <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 18 18" fill="none"><g opacity="0.7"><path d="M9 16.5C13.1421 16.5 16.5 13.1421 16.5 9C16.5 4.85786 13.1421 1.5 9 1.5C4.85786 1.5 1.5 4.85786 1.5 9C1.5 13.1421 4.85786 16.5 9 16.5ZM7.18201 7.23984C7.18201 6.4545 8.04578 5.97564 8.71184 6.39173L11.5295 8.15195C12.1564 8.54359 12.1564 9.45654 11.5295 9.84817L8.71184 11.6084C8.04578 12.0245 7.18201 11.5456 7.18201 10.7603V7.23984Z" stroke="#585858" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/></g></svg>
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
                                            <span> <em>{{ __('courses::courses.i_can_speak') }}</em></span>
                                        </div>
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
                                                        @if($socialProfile->type == 'Pinterest')
                                                            <x-courses::icons.pinterest />
                                                        @else
                                                            <i class="{{ $socialIcons[$socialProfile->type] }}"></i>
                                                        @endif
                                                        <span class="am-tooltip-text">
                                                            <span>{{ $socialProfile->type }}</span>
                                                        </span>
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
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="cr-sharemodal modal fade" id="cr-sharemodal" tabindex="-1" aria-labelledby="shareModalLabel" data-bs-backdrop="static" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="am-modal-header">
                    <h2 id="shareModalLabel">{{ __('courses::courses.share_this_course') }}</h2>
                    <span class="am-closepopup" data-bs-dismiss="modal"><i class="am-icon-multiply-01"></i></span>
                </div>
                <div class="am-modal-body">
                    <div class="am-share-link" x-data="{copied: false, textToCopy: '{{ route('courses.course-detail', ['slug' => $course->slug]) }}'}">
                        <label>{{ __('courses::courses.url') }}</label>
                        <div class="cr-copy-link">
                            <input type="text" disabled class="form-control" aria-label="Enlace del curso" readonly value="{{ route('courses.course-detail', ['slug' => $course->slug]) }}">
                            <button @click="navigator.clipboard.writeText(textToCopy).then(() => { copied = true; setTimeout(() => copied = false, 1000) }).catch(() => {})" class="cr-btncopy">
                                <i class="am-icon-copy-01"></i>
                                <template x-if="copied">
                                    <span class="am-tooltip-text" x-bind:class="{ 'am-tooltip-text-enable': copied }" x-show="copied" x-transition>{{ __('general.copied') }}</span>
                                </template>
                            </button>
                        </div>
                    </div>
                    <div class="cr-share-icons">
                        <a href="https://www.facebook.com/sharer/sharer.php?u={{ urlencode(route('courses.course-detail', ['slug' => $course->slug])) }}" 
                        target="_blank" 
                        class="cr-facebook">
                            <img src="{{ asset('modules/courses/images/icons-images/fb.png') }}" alt="Facebook">
                            <span>{{ __('courses::courses.facebook') }}</span>
                        </a>

                        <a href="https://twitter.com/intent/tweet?url={{ urlencode(route('courses.course-detail', ['slug' => $course->slug])) }}&text={{ urlencode($course->title) }}" 
                        target="_blank"
                        class="cr-twitter">
                            <img src="{{ asset('modules/courses/images/icons-images/twitter.png') }}" alt="twitter">
                            <span>{{ __('courses::courses.twitter') }}</span>
                        </a>

                        <a href="https://www.linkedin.com/shareArticle?mini=true&url={{ urlencode(route('courses.course-detail', ['slug' => $course->slug])) }}&title={{ urlencode($course->title) }}" 
                        target="_blank"
                        class="cr-linkedin">
                            <img src="{{ asset('modules/courses/images/icons-images/linkedin.png') }}" alt="LinkedIn">
                            <span>{{ __('courses::courses.linkedin') }}</span>
                        </a>

                        <a href="https://wa.me/?text={{ urlencode($course->title . ' ' . route('courses.course-detail', ['slug' => $course->slug])) }}"
                        target="_blank" 
                        class="cr-instagaram">
                            <img src="{{ asset('modules/courses/images/icons-images/insta.png') }}" alt="instagaram">
                            <span>{{ __('courses::courses.instagaram') }}</span>
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
    @if(isActiveModule('quiz'))
        <div class="modal fade am-complete-popup am-successfully-popup" id="course_completed_popup" data-bs-backdrop="static">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content">
                    <div class="am-modal-body">
                        <span data-bs-dismiss="modal" class="am-closepopup">
                            <i class="am-icon-multiply-01"></i>
                        </span>
                        <div class="am-deletepopup_icon confirm-icon">
                            <span>
                                <i class="am-icon-check-circle06"></i>
                            </span>
                        </div>
                        <div class="am-successfully_title">
                            <h3>{{__('courses::courses.course_completed_heading')}}</h3>
                            <p>{{__('courses::courses.course_completed_para')}}</p>
                            <a href="{{ route('quiz.student.quizzes') }}" class="am-btn">{{__('courses::courses.view_quizzes')}}</a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    @endif
    @if (!empty($activeCurriculum['id']))
        @livewire('frontend.ai-tutor', ['courseId' => $course->id, 'curriculumId' => $activeCurriculum['id']], key('ai-tutor-' . $activeCurriculum['id']))
    @endif
</div>

@push('styles')
    <link rel="stylesheet" href="{{ asset('modules/courses/css/main.css') }}">
    <link rel="stylesheet" href="{{ asset('css/lesson-player.css') }}?v={{ @filemtime(public_path('css/lesson-player.css')) }}">
    @vite([
        'public/css/videojs.css',
        'public/css/flags.css',
    ])
@endpush
@push('styles-last')
    <x-panel-styles />
    <link rel="stylesheet" href="{{ asset('css/player.css') }}?v={{ @filemtime(public_path('css/player.css')) }}">
@endpush

@push('scripts')
    <script src="{{ asset('js/scorm-api-wrapper.js') }}?v={{ @filemtime(public_path('js/scorm-api-wrapper.js')) }}"></script>
    <script src="{{ asset('js/lesson-player.js') }}?v={{ @filemtime(public_path('js/lesson-player.js')) }}"></script>
    <script defer src="{{ asset('modules/courses/js/nouislider.min.js')}}"></script>
    <script src="{{ asset('js/video.min.js') }}"></script>
    <script src="https://www.youtube.com/iframe_api"></script>
    <script src="https://player.vimeo.com/api/player.js"></script>

    <script>
        document.addEventListener('contextmenu', event => event.preventDefault()); 
        document.addEventListener('keydown', function(event) { 
            if (event.key === "F12" || 
                (event.ctrlKey && event.shiftKey && (event.key === "I" || event.key === "J" || event.key === "C")) || 
                (event.ctrlKey && event.key === "U")) {
                event.preventDefault();
            }
            if ((event.metaKey && event.altKey && (event.key === "I" || event.key === "J" || event.key === "C")) ||
                (event.metaKey && event.key === "U")) {
                event.preventDefault();
            }
        });
        setInterval(() => {
            (function() {
                console.log = console.warn = console.error = () => { return false; };
            })();
        }, 1000);
        
        // When a lesson ends the "next" card appears and moves on by itself after 8 s (the student can stay).
        function showNextItemContent (){
            const box = $('.cr-next-curriculum').removeClass('d-none');
            const btn = box.find('.cr-next-curriculum_btn')[0];
            if (!btn || window.__htNextTimer) return;
            const label = btn.querySelector('.ht-next-count');
            let n = 8;
            const stop = () => { clearInterval(window.__htNextTimer); window.__htNextTimer = null; if (label) label.textContent = ''; };
            const tick = () => { if (label) label.textContent = ' · en ' + n + ' s'; if (n-- <= 0) { stop(); btn.click(); } };
            tick();
            window.__htNextTimer = setInterval(tick, 1000);
            box.find('.ht-next-cancel').off('click').on('click', (e) => { e.preventDefault(); stop(); });
        }

        // document.addEventListener('livewire:initialized', () => {
        //     Livewire.on('openModal', (modalId) => {
        //         let modal = new bootstrap.Modal();
        //         modal.show();
        //     });
        // });
        function initializeVideoPlayer(videoElement, courseId) {
            
            if (!videoElement.player) {
                let player = videojs(videoElement, {
                    controls: true,
                    autoplay: false,
                    playbackRates: [0.5, 1, 1.5, 2]
                });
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

        function updateWatchtime(curriculumId) {
            let video = document.getElementById("video-"+curriculumId+"_html5_api");
            let interval;
            if (video.duration <= 60) {
                video.addEventListener('ended', function() {
                    @role('student') 
                    @this.call('updateWatchtime', true);
                    @endrole
                    showNextItemContent()
                });
            } else {
                interval = setInterval(function() {
                    if (!video.paused) {
                        @role('student') 
                        @this.call('updateWatchtime');
                        @endrole
                    }
                }, 60000);
                video.addEventListener('ended', function() {
                    @role('student') 
                    @this.call('updateWatchtime', true);
                    @endrole
                    showNextItemContent();
                    clearInterval(interval);
                });
            }
            video.addEventListener('unload', function() {
                if (interval) {
                    clearInterval(interval);
                }
            });
        }

        // Course outline: a column on desktop, a drawer on small screens. The state lives on <html> so Livewire updates keep it.
        (function () {
            const root = document.documentElement, small = window.matchMedia('(max-width: 1199px)');
            const sync = () => document.querySelector('[data-aula-outline]')?.setAttribute('aria-expanded', String(small.matches ? root.classList.contains('au-open') : !root.classList.contains('au-wide')));
            document.addEventListener('click', (e) => {
                if (e.target.closest('[data-aula-outline]')) { root.classList.toggle(small.matches ? 'au-open' : 'au-wide'); }
                else if (e.target.closest('[data-aula-scrim]') || (small.matches && e.target.closest('.cr-sidebar_accordion_content_item a'))) { root.classList.remove('au-open'); }
                sync();
            });
            document.addEventListener('keydown', (e) => { if (e.key === 'Escape') { root.classList.remove('au-open'); sync(); } });
            small.addEventListener('change', sync);
            document.addEventListener('DOMContentLoaded', sync);
        })();
    </script>
@endpush

