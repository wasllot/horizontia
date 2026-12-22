<div class="st" data-testid="assignments">
    <header class="hz-dash__head">
        <div><h1>Tareas y evaluaciones</h1><p>Los tests se califican solos. Aquí ajustas una nota o escribes un comentario para el alumno.</p></div>
        <div class="hz-dash__actions"><a class="hz-btn hz-btn--secondary" href="{{ route('courses.tutor.gradebook') }}">Ver calificaciones</a></div>
    </header>

    <section>
        <div class="st-filters">
            <input type="search" class="form-control" wire:model.live.debounce.300ms="search" placeholder="Buscar por alumno o test" aria-label="Buscar por alumno o test">
            <select class="form-select" wire:model.live="filterStatus" aria-label="Filtrar por estado">
                <option value="">Todos</option>
                <option value="submitted">Por calificar</option>
                <option value="graded">Calificados</option>
            </select>
        </div>

        <div class="st-list" wire:loading.class="is-busy" wire:target="search,filterStatus,gotoPage,nextPage,previousPage">
            @forelse ($submissions as $s)
                <div class="st-item" wire:key="sub-{{ $s->id }}">
                    <span @class(['st-score', 'is-ok' => $s->passed_at, 'is-bad' => $s->score !== null && !$s->passed_at])>{{ $s->score ?? '–' }}</span>
                    <span class="st-item__text">
                        <strong>{{ $s->user?->profile?->full_name ?: 'Alumno' }}</strong>
                        <small>{{ $s->curriculum?->title }} · {{ html_entity_decode((string) $s->curriculum?->section?->course?->title) }} · {{ dateEs($s->updated_at, 'j M Y') }}</small>
                        @if ($s->tutor_feedback)<span class="st-feedback">{{ $s->tutor_feedback }}</span>@endif
                    </span>
                    @if ($s->file_path)<a class="hz-link" href="{{ lessonMediaUrl($s->file_path) }}" target="_blank" rel="noopener"><x-panel.icon name="download" size="16" /> Archivo</a>@endif
                    <button type="button" class="hz-btn hz-btn--sm {{ $s->status === 'submitted' ? '' : 'hz-btn--secondary' }}" wire:click="openGradingModal({{ $s->id }})">{{ $s->status === 'submitted' ? 'Calificar' : 'Editar' }}</button>
                </div>
            @empty
                <div class="hz-empty">
                    @if ($search !== '' || $filterStatus !== '')<h3>Ningún resultado</h3><p>Prueba con otro nombre o cambia el estado.</p>
                    @else<h3>Aún no hay entregas</h3><p>Cuando tus alumnos respondan un test, verás aquí su resultado.</p>@endif
                </div>
            @endforelse
        </div>
        {{ $submissions->links() }}
    </section>

    @if ($grading)
        <div class="hz-overlay" wire:key="grade-{{ $grading->id }}" wire:keydown.escape.window="closeGradingModal">
            <div class="hz-dialog" role="dialog" aria-modal="true" aria-labelledby="grade-title">
                <div class="hz-dialog__head">
                    <h3 id="grade-title">{{ $grading->user?->profile?->full_name ?: 'Alumno' }}</h3>
                    <button type="button" class="hz-iconbtn" wire:click="closeGradingModal" aria-label="Cerrar"><x-panel.icon name="x" /></button>
                </div>
                <form wire:submit="saveGrade">
                    <div class="hz-dialog__body">
                        <p class="hz-dash__none">{{ $grading->curriculum?->title }}{{ $grading->attempts ? ' · ' . $grading->attempts . ($grading->attempts === 1 ? ' intento' : ' intentos') : '' }}</p>
                        @if ($grading->student_comment)<p class="st-feedback">{{ $grading->student_comment }}</p>@endif
                        <div class="hz-fgrid">
                            <div class="hz-field"><label for="grade-score">Calificación (0 a 100)</label><input id="grade-score" type="number" min="0" max="100" class="form-control" wire:model="gradeScore">@error('gradeScore')<span class="hz-error">{{ $message }}</span>@enderror</div>
                            <div class="hz-field is-wide"><label for="grade-feedback">Comentario para el alumno (opcional)</label><textarea id="grade-feedback" class="form-control" rows="4" maxlength="1000" wire:model="gradeFeedback"></textarea>@error('gradeFeedback')<span class="hz-error">{{ $message }}</span>@enderror</div>
                        </div>
                    </div>
                    <div class="hz-dialog__foot">
                        <button type="button" class="hz-btn hz-btn--secondary" wire:click="closeGradingModal">Cancelar</button>
                        <button type="submit" class="hz-btn" wire:loading.attr="disabled" wire:target="saveGrade">Guardar</button>
                    </div>
                </form>
            </div>
        </div>
    @endif
</div>
