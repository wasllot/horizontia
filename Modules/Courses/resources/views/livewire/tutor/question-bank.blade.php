@php $types = ['single' => 'Una respuesta', 'multiple' => 'Varias respuestas', 'true_false' => 'Verdadero o falso']; @endphp
<div class="st" data-testid="question-bank">
    <header class="hz-dash__head">
        <div><h1>Banco de preguntas</h1><p>Guarda preguntas una vez y agrégalas a los tests de tus cursos</p></div>
        <div class="hz-dash__actions"><button type="button" class="hz-btn" wire:click="create"><x-panel.icon name="plus" /> Nueva pregunta</button></div>
    </header>

    <section>
        @if ($total > 0)
            <div class="st-filters">
                <input type="search" class="form-control" wire:model.live.debounce.400ms="search" placeholder="Buscar en las preguntas" aria-label="Buscar en las preguntas">
                @if ($topics->isNotEmpty())
                    <select class="form-select" wire:model.live="topicFilter" aria-label="Filtrar por tema">
                        <option value="">Todos los temas</option>
                        @foreach ($topics as $t)<option value="{{ $t }}">{{ $t }}</option>@endforeach
                    </select>
                @endif
            </div>
        @endif

        <div class="st-list">
            @forelse ($questions as $q)
                <article class="st-q" wire:key="q-{{ $q->id }}">
                    <div class="st-q__body">
                        <strong>{{ $q->text }}</strong>
                        <small>{{ $types[$q->type] ?? $q->type }}{{ $q->topic ? ' · ' . $q->topic : '' }}</small>
                        <ul>
                            @foreach ($q->options as $i => $o)<li @class(['is-ok' => in_array($i, (array) $q->correct, false)])>{{ $o }}@if (in_array($i, (array) $q->correct, false))<span class="hz-sr"> (correcta)</span>@endif</li>@endforeach
                        </ul>
                    </div>
                    <div class="hz-acts">
                        <x-panel.action icon="am-icon-pencil-01" label="Editar" wire:click="edit({{ $q->id }})" />
                        <x-panel.action icon="am-icon-trash-01" tone="danger" label="Eliminar" wire:click="delete({{ $q->id }})" wire:confirm="¿Eliminar esta pregunta del banco? Los tests que ya la usan no cambian." />
                    </div>
                </article>
            @empty
                <div class="hz-empty">
                    @if ($total > 0)<h3>Ninguna pregunta coincide</h3><p>Prueba con otra palabra o cambia el tema.</p>
                    @else<h3>Tu banco está vacío</h3><p>Crea una pregunta aquí, o guárdala desde el editor de un test con «Guardar en el banco».</p>@endif
                </div>
            @endforelse
        </div>
        {{ $questions->links() }}
    </section>

    @if ($editing)
        <div class="hz-overlay" wire:key="qb-dialog" wire:keydown.escape.window="cancel">
            <div class="hz-dialog" role="dialog" aria-modal="true" aria-labelledby="qb-title">
                <div class="hz-dialog__head">
                    <h3 id="qb-title">{{ $editingId ? 'Editar pregunta' : 'Nueva pregunta' }}</h3>
                    <button type="button" class="hz-iconbtn" wire:click="cancel" aria-label="Cerrar"><x-panel.icon name="x" /></button>
                </div>
                <form wire:submit="save">
                    <div class="hz-dialog__body">
                        <div class="hz-fgrid">
                            <div class="hz-field is-wide"><label for="qb-text">Pregunta</label><textarea id="qb-text" class="form-control" rows="2" maxlength="500" wire:model="text"></textarea></div>
                            <div class="hz-field"><label for="qb-type">Tipo</label><select id="qb-type" class="form-select" wire:model.live="type">@foreach ($types as $k => $label)<option value="{{ $k }}">{{ $label }}</option>@endforeach</select></div>
                            <div class="hz-field"><label for="qb-topic">Tema (opcional)</label><input id="qb-topic" class="form-control" maxlength="80" list="qb-topics" wire:model="topic"><datalist id="qb-topics">@foreach ($topics as $t)<option value="{{ $t }}">@endforeach</datalist></div>
                            <fieldset class="hz-field is-wide st-opts">
                                <legend>Opciones · marca {{ $type === 'multiple' ? 'las correctas' : 'la correcta' }}</legend>
                                @foreach ($options as $i => $o)
                                    <div class="st-opt" wire:key="opt-{{ $type }}-{{ $i }}">
                                        <input type="{{ $type === 'multiple' ? 'checkbox' : 'radio' }}" name="qb-correct" @checked(in_array((string) $i, array_map('strval', $correct), true)) wire:click="mark({{ $i }})" aria-label="La opción {{ $i + 1 }} es correcta">
                                        <input type="text" class="form-control" maxlength="300" wire:model="options.{{ $i }}" @readonly($type === 'true_false') aria-label="Opción {{ $i + 1 }}" placeholder="Opción {{ $i + 1 }}">
                                    </div>
                                @endforeach
                                @if ($type !== 'true_false' && count($options) < 8)<button type="button" class="hz-link st-linkbtn" wire:click="addOption"><x-panel.icon name="plus" size="16" /> Agregar opción</button>@endif
                            </fieldset>
                            <div class="hz-field is-wide"><label for="qb-exp">Explicación (opcional)</label><textarea id="qb-exp" class="form-control" rows="2" maxlength="500" wire:model="explanation" placeholder="Se muestra al alumno después de responder"></textarea></div>
                        </div>
                        @error('question')<p class="hz-callout hz-callout--warning st-err" role="alert">{{ $message }}</p>@enderror
                        @error('topic')<p class="hz-callout hz-callout--warning st-err" role="alert">{{ $message }}</p>@enderror
                    </div>
                    <div class="hz-dialog__foot">
                        <button type="button" class="hz-btn hz-btn--secondary" wire:click="cancel">Cancelar</button>
                        <button type="submit" class="hz-btn" wire:loading.attr="disabled" wire:target="save">Guardar pregunta</button>
                    </div>
                </form>
            </div>
        </div>
    @endif
</div>
