@php
    $states = ['passed' => ['success', 'Aprobado'], 'failed' => ['danger', 'No aprobado'], 'review' => ['info', 'En revisión'], 'todo' => ['neutral', 'Sin presentar'], 'overdue' => ['warning', 'Vencido']];
@endphp
<div class="hz-dash st" data-testid="my-grades">
    <header class="hz-dash__head">
        <div><h1>Mis calificaciones</h1><p>El resultado de todos tus tests, por curso</p></div>
    </header>

    <div class="hz-dash__main">
        @forelse ($grades as $g)
            <section class="hz-card hz-dash__card" aria-labelledby="g-{{ $g->course->id }}">
                <header class="hz-dash__cardhead">
                    <div>
                        <h2 id="g-{{ $g->course->id }}">{{ html_entity_decode($g->course->title) }}</h2>
                        <p>{{ $g->passed }} de {{ $g->rows->count() }} {{ $g->rows->count() === 1 ? 'test aprobado' : 'tests aprobados' }}</p>
                    </div>
                    @if ($g->average !== null)<span class="st-avg"><strong>{{ $g->average }}</strong><small>promedio</small></span>@endif
                </header>
                <div class="st-list">
                    @foreach ($g->rows as $r)
                        <div class="st-grade">
                            <span @class(['st-score', 'is-ok' => $r->state === 'passed', 'is-bad' => $r->state === 'failed'])>{{ $r->score ?? '–' }}</span>
                            <span class="st-item__text">
                                <strong><a href="{{ $r->url }}">{{ $r->lesson->title }}</a></strong>
                                <small>
                                    Mínimo {{ $r->passScore }}
                                    @if ($r->attempts > 0) · {{ $r->attempts }}{{ $r->maxAttempts > 0 ? ' de ' . $r->maxAttempts : '' }} {{ $r->attempts === 1 && !$r->maxAttempts ? 'intento' : 'intentos' }}@endif
                                    @if ($r->date) · {{ dateEs($r->date, 'j M Y') }}@elseif ($r->due) · límite {{ dateEs($r->due, 'j M Y') }}@endif
                                </small>
                                @if ($r->feedback)<span class="st-feedback">{{ $r->feedback }}</span>@endif
                            </span>
                            <x-panel.badge :tone="$states[$r->state][0]">{{ $states[$r->state][1] }}</x-panel.badge>
                        </div>
                    @endforeach
                </div>
            </section>
        @empty
            <section class="hz-card hz-dash__card">
                <div class="hz-empty"><x-panel.icon name="check" /><h3>Todavía no hay calificaciones</h3><p>Cuando tus cursos incluyan tests, verás aquí tus resultados.</p></div>
            </section>
        @endforelse
    </div>
</div>
