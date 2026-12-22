<?php

namespace Modules\Courses\Livewire\Pages\Tutor\QuestionBank;

use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithPagination;
use Modules\Courses\Models\QuestionBankItem;
use Modules\Courses\Services\Lessons\QuizService;

/** Reusable quiz questions of an instructor. The lesson builder inserts copies of them into any test. */
class QuestionBank extends Component
{
    use WithPagination;

    public string $search = '';
    public string $topicFilter = '';

    public bool $editing = false;
    #[Locked]
    public ?int $editingId = null;

    public string $topic = '';
    public string $type = 'single';
    public string $text = '';
    /** @var array<int, string> */
    public array $options = ['', '', '', ''];
    /** @var array<int, int|string> positions of the correct options */
    public array $correct = [];
    public string $explanation = '';

    public function updated(string $name): void
    {
        if (in_array($name, ['search', 'topicFilter'], true)) {
            $this->resetPage();
        }
        if ($name === 'type') {
            $this->options = $this->type === 'true_false' ? ['Verdadero', 'Falso'] : ['', '', '', ''];
            $this->correct = [];
        }
    }

    private function mine()
    {
        return QuestionBankItem::where('user_id', Auth::id());
    }

    public function create(): void
    {
        $this->resetForm();
        $this->editing = true;
    }

    public function edit(int $id): void
    {
        $q = $this->mine()->findOrFail($id);
        $this->resetForm();
        $this->fill(['editingId' => $q->id, 'topic' => (string) $q->topic, 'type' => $q->type, 'text' => $q->text, 'options' => $q->options, 'explanation' => (string) $q->explanation]);
        $this->correct = array_map('strval', (array) $q->correct);
        $this->editing = true;
    }

    public function cancel(): void
    {
        $this->resetForm();
    }

    public function addOption(): void
    {
        if (count($this->options) < 8 && $this->type !== 'true_false') {
            $this->options[] = '';
        }
    }

    /** `radio` types send one position; the "several answers" type toggles it. */
    public function mark(int $i): void
    {
        $i = (string) $i;
        if ($this->type !== 'multiple') {
            $this->correct = [$i];

            return;
        }
        $this->correct = in_array($i, array_map('strval', $this->correct), true)
            ? array_values(array_filter($this->correct, fn ($c) => (string) $c !== $i))
            : [...$this->correct, $i];
    }

    public function save(): void
    {
        $this->validate(['topic' => 'nullable|string|max:80'], ['topic.max' => 'El tema admite hasta 80 caracteres.']);
        if ($this->correct === []) {
            throw ValidationException::withMessages(['question' => 'Marca la respuesta correcta.']);
        }
        // Empty options are dropped, so the marked positions must follow the options that stay.
        $kept = array_values(array_filter(array_keys($this->options), fn ($i) => trim(strip_tags((string) $this->options[$i])) !== ''));
        $correct = array_values(array_filter(array_map(fn ($c) => array_search((int) $c, $kept, true), $this->correct), fn ($c) => $c !== false));
        if ($correct === []) {
            throw ValidationException::withMessages(['question' => 'La respuesta marcada como correcta está vacía.']);
        }

        try {
            $q = (new QuizService())->normalize(['questions' => [[
                'type' => $this->type, 'text' => $this->text, 'options' => array_map(fn ($i) => $this->options[$i], $kept),
                'correct' => $this->type === 'multiple' ? $correct : $correct[0], 'explanation' => $this->explanation,
            ]]])['questions'][0];
        } catch (ValidationException $e) {
            throw ValidationException::withMessages(['question' => str_replace('La pregunta 1', 'La pregunta', collect($e->errors())->flatten()->first())]);
        }

        $data = ['topic' => trim(strip_tags($this->topic)) ?: null, 'type' => $q['type'], 'text' => $q['text'], 'options' => $q['options'], 'correct' => $q['correct'], 'explanation' => $q['explanation'] ?: null];
        $this->editingId ? $this->mine()->findOrFail($this->editingId)->update($data) : QuestionBankItem::create($data + ['user_id' => Auth::id()]);
        $this->resetForm();
        $this->dispatch('showAlertMessage', type: 'success', title: '', message: 'Pregunta guardada');
    }

    public function delete(int $id): void
    {
        $this->mine()->findOrFail($id)->delete();
        $this->dispatch('showAlertMessage', type: 'success', title: '', message: 'Pregunta eliminada');
    }

    private function resetForm(): void
    {
        $this->reset(['editing', 'editingId', 'topic', 'type', 'text', 'options', 'correct', 'explanation']);
        $this->resetErrorBag();
    }

    public function render()
    {
        return view('courses::livewire.tutor.question-bank', [
            'questions' => $this->mine()
                ->when($this->search !== '', fn ($q) => $q->where('text', 'like', '%' . addcslashes($this->search, '%_\\') . '%'))
                ->when($this->topicFilter !== '', fn ($q) => $q->where('topic', $this->topicFilter))
                ->latest('id')->paginate(15),
            'topics' => $this->mine()->whereNotNull('topic')->distinct()->orderBy('topic')->pluck('topic'),
            'total' => $this->mine()->count(),
        ])->layout('layouts.app', ['title' => 'Banco de preguntas']);
    }
}
