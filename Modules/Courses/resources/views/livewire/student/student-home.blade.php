@php
    use Modules\Courses\Services\StudyPlanner;
    $others = $courses->reject(fn ($c) => $current && $c->course->id === $current->course->id);
    $tones = ['overdue' => ['danger', 'Vencida'], 'soon' => ['warning', 'Por vencer'], 'open' => ['neutral', 'A tiempo']];
    $cover = fn ($course, $w) => !empty($course->thumbnail?->path) ? mediaThumb($course->thumbnail->path, $w) : asset('modules/courses/images/course.png');
@endphp
<div class="hz-dash st" data-testid="student-home">
    <header class="hz-dash__head">
        <div>
            <h1>{{ $greeting }}{{ $name ? ', ' . $name : '' }}</h1>
            <p>{{ ucfirst($today) }}</p>
        </div>
    </header>

    @include('courses::partials.onboarding', ['onboarding' => $onboarding])

    <div class="hz-dash__grid">
        <div class="hz-dash__main">
            @if ($current)
                <section class="st-resume" aria-labelledby="st-resume-title" data-testid="resume">
                    <img src="{{ $cover($current->course, 640) }}" alt="" width="320" height="200">
                    <div class="st-resume__body">
                        <p class="st-resume__kicker">{{ $current->progress > 0 ? 'Continúa donde te quedaste' : 'Listo para empezar' }}</p>
                        <h2 id="st-resume-title">{{ html_entity_decode($current->course->title) }}</h2>
                        <p class="st-resume__next">Sigue: {{ $current->next->title }}</p>
                        <div class="st-bar st-bar--on-dark" role="progressbar" aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ $current->progress }}" aria-label="Avance del curso"><i style="width: {{ $current->progress }}%"></i></div>
                        <div class="st-resume__foot">
                            <span>{{ $current->progress }}% · {{ $current->done }} de {{ $current->total }} lecciones</span>
                            <a class="hz-btn" href="{{ route('courses.course-taking', ['slug' => $current->course->slug, 'leccion' => $current->next->id]) }}"><x-panel.icon name="play" /> {{ $current->progress > 0 ? 'Continuar' : 'Empezar' }}</a>
                        </div>
                    </div>
                </section>
            @elseif ($courses->isEmpty())
                <section class="hz-card hz-dash__card">
                    <div class="hz-empty">
                        <x-panel.icon name="play" />
                        <h3>Aún no tienes cursos</h3>
                        <p>Cuando te inscribas en uno, aquí verás tu avance y tus próximas clases.</p>
                        <a class="hz-btn" href="{{ route('courses.search-courses') }}">Explorar cursos</a>
                    </div>
                </section>
            @endif

            @if ($pending->isNotEmpty())
                <section class="hz-card hz-dash__card" aria-labelledby="st-due-title" data-testid="pending">
                    <header class="hz-dash__cardhead">
                        <div><h2 id="st-due-title">Pendientes</h2><p>Lecciones y tests con fecha límite</p></div>
                        <a class="hz-link" href="{{ route('courses.student.calendar') }}">Ver calendario</a>
                    </header>
                    <div class="st-list">
                        @foreach ($pending->take(5) as $d)
                            <a class="st-item" href="{{ $d->url }}">
                                @include('courses::partials.date-tile', ['at' => $d->due])
                                <span class="st-item__text"><strong>{{ $d->lesson->title }}</strong><small>{{ html_entity_decode($d->course->title) }}</small></span>
                                <x-panel.badge :tone="$tones[$d->state][0]">{{ $d->state === 'overdue' ? 'Vencida' : StudyPlanner::dayLabel($d->due) }}</x-panel.badge>
                            </a>
                        @endforeach
                    </div>
                    @if ($pending->count() > 5)<p class="st-more">Y {{ $pending->count() - 5 }} más en tu calendario.</p>@endif
                </section>
            @endif

            @if ($others->isNotEmpty())
                <section class="hz-card hz-dash__card" aria-labelledby="st-courses-title">
                    <header class="hz-dash__cardhead">
                        <div><h2 id="st-courses-title">{{ $current ? 'Tus otros cursos' : 'Tus cursos' }}</h2></div>
                        <a class="hz-link" href="{{ route('courses.course-list') }}">Ver todos</a>
                    </header>
                    <div class="st-list">
                        @foreach ($others->take(4) as $c)
                            <a class="st-item" href="{{ route('courses.course-taking', ['slug' => $c->course->slug] + ($c->next && !$c->onsite ? ['leccion' => $c->next->id] : [])) }}">
                                <img class="st-item__cover" src="{{ $cover($c->course, 160) }}" alt="" loading="lazy" width="64" height="44">
                                <span class="st-item__text">
                                    <strong>{{ html_entity_decode($c->course->title) }}</strong>
                                    @if ($c->onsite)
                                        <small>{{ $c->enrollment->session ? 'Presencial · ' . $c->enrollment->session->whenLabel() : 'Presencial' }}</small>
                                    @else
                                        <span class="st-bar" role="progressbar" aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ $c->progress }}" aria-label="Avance"><i style="width: {{ $c->progress }}%"></i></span>
                                    @endif
                                </span>
                                @unless ($c->onsite)<span class="st-item__end">{{ $c->progress === 100 ? 'Terminado' : $c->progress . '%' }}</span>@endunless
                            </a>
                        @endforeach
                    </div>
                </section>
            @endif

            @if ($courses->isEmpty())
                @include('courses::partials.recommendations', ['title' => 'Recomendados para ti', 'recs' => $recommended])
            @endif
        </div>

        <aside class="hz-dash__side">
            <section class="hz-card hz-dash__card" aria-labelledby="st-week-title" data-testid="week" x-data="{ edit: false }">
                <header class="hz-dash__cardhead">
                    <div>
                        <h2 id="st-week-title">Tu semana</h2>
                        <p>{{ $week['reached'] ? 'Meta cumplida. ¡Bien hecho!' : $week['studied'] . ' de ' . $week['goal'] . ' ' . ($week['goal'] === 1 ? 'día' : 'días') . ' de estudio' }}</p>
                    </div>
                    <button type="button" class="hz-link st-linkbtn" x-on:click="edit = !edit" x-bind:aria-expanded="edit" aria-controls="st-goal">Cambiar meta</button>
                </header>
                <ol class="st-week">
                    @foreach ($week['days'] as $day)
                        <li @class(['is-on' => $day['studied'], 'is-today' => $day['today'], 'is-future' => $day['future']]) title="{{ $day['date'] }}">
                            <span aria-hidden="true">@if ($day['studied'])<x-panel.icon name="check" />@endif</span>{{ $day['label'] }}<span class="hz-sr"> {{ $day['date'] }}: {{ $day['studied'] ? 'estudiaste' : 'sin estudio' }}</span>
                        </li>
                    @endforeach
                </ol>
                <div class="st-goal" id="st-goal" x-show="edit" x-cloak x-transition.opacity>
                    <p id="st-goal-label">Días por semana que quieres estudiar</p>
                    <div class="st-goal__opts" role="group" aria-labelledby="st-goal-label">
                        @for ($i = 1; $i <= 7; $i++)
                            <button type="button" @class(['is-on' => $i === $week['goal']]) aria-pressed="{{ $i === $week['goal'] ? 'true' : 'false' }}" wire:click="setGoal({{ $i }})" x-on:click="edit = false">{{ $i }}</button>
                        @endfor
                    </div>
                </div>
                @if ($week['streak'] > 0)
                    <p class="st-streak"><x-panel.icon name="flame" /> {{ $week['streak'] === 1 ? '1 semana cumpliendo tu meta' : $week['streak'] . ' semanas seguidas cumpliendo tu meta' }}</p>
                @endif
            </section>

            <section class="hz-card hz-dash__card" aria-labelledby="st-next-title" data-testid="classes">
                <header class="hz-dash__cardhead"><div><h2 id="st-next-title">Próximas clases</h2></div>@if ($classes->isNotEmpty())<a class="hz-link" href="{{ route('courses.student.calendar') }}">Calendario</a>@endif</header>
                @forelse ($classes as $e)
                    <a class="st-item" href="{{ $e->url }}">
                        @include('courses::partials.date-tile', ['at' => $e->at])
                        <span class="st-item__text"><strong>{{ $e->title }}</strong><small>{{ StudyPlanner::dayLabel($e->at) }}, {{ $e->at->format('H:i') }} · {{ $e->kind === 'onsite' ? $e->place : $e->course }}</small></span>
                        @if (in_array($e->state, ['live', 'soon'], true))<x-panel.badge tone="danger">{{ $e->state === 'live' ? 'En vivo' : 'Por empezar' }}</x-panel.badge>@endif
                    </a>
                @empty
                    <p class="hz-dash__none">No tienes clases programadas. Cuando tu instructor agende una, aparecerá aquí.</p>
                @endforelse
            </section>
        </aside>
    </div>
</div>
