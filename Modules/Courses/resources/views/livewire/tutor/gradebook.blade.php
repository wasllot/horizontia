<div class="st" data-testid="gradebook">
    <header class="hz-dash__head">
        <div><h1>Calificaciones</h1><p>Resultado de cada alumno en los tests del curso</p></div>
        @if ($selected && $book['quizzes']->isNotEmpty())
            <div class="hz-dash__actions"><a class="hz-btn hz-btn--secondary" href="{{ route('courses.tutor.gradebook.csv', $selected->id) }}"><x-panel.icon name="download" /> Descargar CSV</a></div>
        @endif
    </header>

    <section>
        @if ($courses->isNotEmpty())
            <div class="hz-field st-pick">
                <label for="gb-course">Curso</label>
                <select id="gb-course" class="form-select" wire:model.live="course">
                    @foreach ($courses as $c)<option value="{{ $c->id }}">{{ html_entity_decode($c->title) }} ({{ $c->enrollments_count }})</option>@endforeach
                </select>
            </div>
        @endif

        @if (!$selected)
            <div class="hz-empty"><h3>Aún no tienes cursos</h3><p>Las calificaciones aparecen cuando un curso tiene tests y alumnos inscritos.</p></div>
        @elseif ($book['quizzes']->isEmpty())
            <div class="hz-empty"><h3>Este curso no tiene tests</h3><p>Agrega una lección de tipo test en el contenido del curso para evaluar a tus alumnos.</p></div>
        @elseif ($book['rows']->isEmpty())
            <div class="hz-empty"><h3>Sin alumnos inscritos</h3><p>Cuando alguien se inscriba verás aquí sus resultados.</p></div>
        @else
            <div class="st-gb" tabindex="0" role="region" aria-label="Tabla de calificaciones">
                <table wire:loading.class="is-busy">
                    <thead>
                        <tr>
                            <th scope="col">Alumno</th>
                            @foreach ($book['quizzes'] as $q)<th scope="col" title="{{ $q->lesson->title }}"><span>{{ $q->lesson->title }}</span><small>mín. {{ $q->passScore }}</small></th>@endforeach
                            <th scope="col">Promedio</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($book['rows'] as $row)
                            <tr wire:key="gb-{{ $row->student->enrollment->id }}">
                                <th scope="row"><x-panel.user-cell :name="$row->student->name" :email="$row->student->progress . '% de avance'" :image="$row->student->image" /></th>
                                @foreach ($row->cells as $cell)
                                    <td>
                                        @if ($cell->score !== null)<span @class(['st-score', 'is-ok' => $cell->passed, 'is-bad' => !$cell->passed])>{{ $cell->score }}</span>
                                        @elseif ($cell->review)<x-panel.badge tone="info">Por calificar</x-panel.badge>
                                        @elseif ($cell->late)<x-panel.badge tone="warning">Vencido</x-panel.badge>
                                        @else<span class="st-none" aria-label="Sin presentar">–</span>@endif
                                    </td>
                                @endforeach
                                <td><strong>{{ $row->average ?? '–' }}</strong></td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot><tr><th scope="row">Promedio del grupo</th>@foreach ($book['averages'] as $avg)<td>{{ $avg ?? '–' }}</td>@endforeach<td></td></tr></tfoot>
                </table>
            </div>
        @endif
    </section>
</div>
