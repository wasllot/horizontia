@php
    use Modules\Courses\Services\LiveSessionService;
    use Modules\Courses\Services\StudyPlanner;
    $kpis = [
        ['blue', 'users', 'Alumnos', $summary['students'], route('courses.tutor.courses')],
        ['green', 'trend', 'Avance promedio', $summary['average'] . '%', route('courses.tutor.gradebook')],
        ['gold', 'clock', 'Alumnos con atraso', $summary['behind'], '#t-behind'],
        ['violet', 'pencil', 'Por calificar', $summary['toGrade'], route('courses.tutor.assignments')],
    ];
@endphp
<div class="hz-dash st" data-testid="tutor-home">
    <header class="hz-dash__head">
        <div><h1>{{ $greeting }}{{ $name ? ', ' . $name : '' }}</h1><p>{{ ucfirst($today) }}</p></div>
        <div class="hz-dash__actions">
            <a class="hz-btn hz-btn--secondary" href="{{ route('courses.tutor.schedule-live-stream') }}">Programar clase</a>
            <a class="hz-btn" href="{{ route('courses.tutor.create-course') }}"><x-panel.icon name="plus" /> Crear curso</a>
        </div>
    </header>

    <section class="hz-kpis st-kpis" aria-label="Resumen de tus cursos">
        @foreach ($kpis as [$tone, $icon, $label, $value, $url])
            <a class="hz-kpi hz-kpi--{{ $tone }}" href="{{ $url }}">
                <span class="hz-kpi__icon"><x-panel.icon :name="$icon" /></span>
                <span class="hz-kpi__body"><span class="hz-kpi__label">{{ $label }}</span><strong class="hz-kpi__value">{{ $value }}</strong></span>
            </a>
        @endforeach
    </section>

    <div class="hz-dash__grid">
        <div class="hz-dash__main">
            <section class="hz-card hz-dash__card" aria-labelledby="t-behind" data-testid="behind">
                <header class="hz-dash__cardhead"><div><h2 id="t-behind">Alumnos con atraso</h2><p>Con entregas vencidas o {{ \Modules\Courses\Services\TeachingDesk::IDLE_DAYS }} días o más sin avanzar</p></div></header>
                @forelse ($behind as $s)
                    <div class="st-item">
                        <x-panel.user-cell :name="$s->name" :email="\Illuminate\Support\Str::limit(html_entity_decode($s->course->title), 48)" :image="$s->image" />
                        <span class="st-item__end">{{ $s->progress }}%</span>
                        @if ($s->overdue > 0)<x-panel.badge tone="danger">{{ $s->overdue }} {{ $s->overdue === 1 ? 'vencida' : 'vencidas' }}</x-panel.badge>
                        @else<x-panel.badge tone="warning">{{ $s->lastActivity ? $s->idleDays . ' días sin avanzar' : 'Sin empezar' }}</x-panel.badge>@endif
                    </div>
                @empty
                    <p class="hz-dash__none">Nadie va atrasado. Tus alumnos están al día.</p>
                @endforelse
            </section>

            <section class="hz-card hz-dash__card" aria-labelledby="t-courses">
                <header class="hz-dash__cardhead"><div><h2 id="t-courses">Tus cursos</h2><p>Avance promedio de los inscritos</p></div><a class="hz-link" href="{{ route('courses.tutor.courses') }}">Ver todos</a></header>
                @forelse ($courses as $c)
                    <a class="st-item" href="{{ route('courses.tutor.course-enrollees', $c->id) }}">
                        <img class="st-item__cover" src="{{ !empty($c->thumbnail?->path) ? mediaThumb($c->thumbnail->path, 160) : asset('modules/courses/images/course.png') }}" alt="" loading="lazy" width="64" height="44">
                        <span class="st-item__text"><strong>{{ html_entity_decode($c->title) }}</strong><span class="st-bar"><i style="width: {{ $progress[$c->id] ?? 0 }}%"></i></span></span>
                        <span class="st-item__end">{{ $progress[$c->id] ?? 0 }}%<small>{{ $c->enrollments_count }} {{ $c->enrollments_count === 1 ? 'alumno' : 'alumnos' }}</small></span>
                    </a>
                @empty
                    <div class="hz-empty"><h3>Aún no tienes cursos</h3><p>Crea el primero para empezar a recibir alumnos.</p></div>
                @endforelse
            </section>
        </div>

        <aside class="hz-dash__side">
            <section class="hz-card hz-dash__card" aria-labelledby="t-next">
                <header class="hz-dash__cardhead"><div><h2 id="t-next">Próximas clases</h2></div>@if ($classes->isNotEmpty())<a class="hz-link" href="{{ route('courses.tutor.manage-live-streams') }}">Ver todas</a>@endif</header>
                @forelse ($classes as $s)
                    @php $phase = LiveSessionService::phase($s); @endphp
                    <div class="st-item">
                        @include('courses::partials.date-tile', ['at' => $s->date_time])
                        <span class="st-item__text"><strong>{{ $s->title }}</strong><small>{{ StudyPlanner::dayLabel($s->date_time) }}, {{ $s->date_time->format('H:i') }} · {{ html_entity_decode($s->course?->title) }}</small></span>
                        @if ($s->meeting_link && in_array($phase, ['soon', 'live'], true))<a class="hz-btn hz-btn--sm" href="{{ $s->meeting_link }}" target="_blank" rel="noopener">Entrar</a>@endif
                    </div>
                @empty
                    <p class="hz-dash__none">No tienes clases en vivo programadas.</p>
                @endforelse
            </section>

            <section class="hz-card hz-dash__card" aria-labelledby="t-results">
                <header class="hz-dash__cardhead"><div><h2 id="t-results">Últimos resultados</h2></div><a class="hz-link" href="{{ route('courses.tutor.gradebook') }}">Calificaciones</a></header>
                @forelse ($results as $r)
                    <div class="st-item">
                        <span class="st-score @if ($r->passed_at) is-ok @elseif ($r->score !== null) is-bad @endif">{{ $r->score ?? '–' }}</span>
                        <span class="st-item__text"><strong>{{ $r->user?->profile?->full_name ?: 'Alumno' }}</strong><small>{{ $r->curriculum?->title }}</small></span>
                    </div>
                @empty
                    <p class="hz-dash__none">Aún no hay tests respondidos.</p>
                @endforelse
            </section>
        </aside>
    </div>
</div>
