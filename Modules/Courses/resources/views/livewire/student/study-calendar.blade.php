@php
    use Modules\Courses\Services\StudyPlanner;
    $kinds = ['live' => 'Clase en vivo', 'onsite' => 'Presencial', 'due' => 'Fecha límite'];
    $monthName = ucfirst($start->copy()->locale('es')->translatedFormat('F Y'));
@endphp
<div class="hz-dash st" data-testid="study-calendar">
    <header class="hz-dash__head">
        <div><h1>Calendario</h1><p>Tus clases en vivo, fechas presenciales y fechas límite</p></div>
    </header>

    <section class="hz-card hz-dash__card st-cal" aria-labelledby="st-cal-title">
        <header class="st-cal__head">
            <h2 id="st-cal-title" aria-live="polite">{{ $monthName }}</h2>
            <div class="st-cal__nav">
                <button type="button" class="hz-iconbtn" wire:click="move(-1)" aria-label="Mes anterior"><x-panel.icon name="chevron-left" /></button>
                <button type="button" class="hz-btn hz-btn--secondary hz-btn--sm" wire:click="today">Hoy</button>
                <button type="button" class="hz-iconbtn" wire:click="move(1)" aria-label="Mes siguiente"><x-panel.icon name="chevron-right" /></button>
            </div>
        </header>
        <div class="st-cal__grid" wire:loading.class="is-busy">
            @foreach (['lun', 'mar', 'mié', 'jue', 'vie', 'sáb', 'dom'] as $d)<span class="st-cal__dow" aria-hidden="true">{{ $d }}</span>@endforeach
            @foreach ($days as $day)
                <div @class(['st-cal__day', 'is-out' => !$day['inMonth'], 'is-today' => $day['today'], 'has-events' => $day['events']->isNotEmpty()]) wire:key="d-{{ $day['date']->toDateString() }}">
                    <time datetime="{{ $day['date']->toDateString() }}">{{ $day['date']->day }}</time>
                    @foreach ($day['events']->take(3) as $e)
                        <a class="st-ev st-ev--{{ $e->state === 'overdue' ? 'overdue' : $e->kind }} @if (in_array($e->state, ['done', 'ended'], true)) is-past @endif" href="{{ $e->url }}" title="{{ $kinds[$e->kind] }}: {{ $e->title }} · {{ $e->course }}">@if ($e->kind !== 'due')<b>{{ $e->at->format('H:i') }}</b> @endif{{ $e->title }}</a>
                    @endforeach
                    @if ($day['events']->count() > 3)<small>+{{ $day['events']->count() - 3 }} más</small>@endif
                </div>
            @endforeach
        </div>
        <ul class="st-cal__legend">
            @foreach ($kinds as $k => $label)<li><i class="st-dot st-dot--{{ $k }}"></i>{{ $label }}</li>@endforeach
        </ul>
    </section>

    <section class="hz-card hz-dash__card st-agenda" aria-labelledby="st-agenda-title">
        <header class="hz-dash__cardhead"><div><h2 id="st-agenda-title">Agenda de {{ $start->copy()->locale('es')->translatedFormat('F') }}</h2></div></header>
        @forelse ($list as $events)
            @foreach ($events as $e)
                <div class="st-item" wire:key="a-{{ $loop->parent->index }}-{{ $loop->index }}">
                    @include('courses::partials.date-tile', ['at' => $e->at])
                    <span class="st-item__text">
                        <strong><a href="{{ $e->url }}">{{ $e->title }}</a></strong>
                        <small>{{ $e->kind === 'due' ? 'Fecha límite' : $kinds[$e->kind] . ' · ' . $e->at->format('H:i') . ($e->end ? '–' . $e->end->format('H:i') : '') }} · {{ $e->place ?: $e->course }}</small>
                    </span>
                    @if ($e->state === 'done')<x-panel.badge tone="success">Hecha</x-panel.badge>
                    @elseif ($e->state === 'overdue')<x-panel.badge tone="danger">Vencida</x-panel.badge>
                    @elseif ($e->state === 'live')<x-panel.badge tone="danger">En vivo</x-panel.badge>
                    @elseif ($e->state === 'ended')<x-panel.badge>Terminada</x-panel.badge>
                    @elseif ($e->ics)<a class="hz-link" href="{{ $e->ics }}" aria-label="Agregar {{ $e->title }} a mi calendario"><x-panel.icon name="plus" size="16" /> <span>Mi calendario</span></a>@endif
                </div>
            @endforeach
        @empty
            <div class="hz-empty"><x-panel.icon name="calendar" /><h3>Sin fechas este mes</h3><p>Aquí aparecerán tus clases en vivo y las fechas límite de tus cursos.</p></div>
        @endforelse
    </section>
</div>
