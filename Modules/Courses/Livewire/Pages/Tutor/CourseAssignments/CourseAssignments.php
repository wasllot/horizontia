<?php

namespace Modules\Courses\Livewire\Pages\Tutor\CourseAssignments;

use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithPagination;
use Modules\Courses\Services\TeachingDesk;

/** Submissions of the instructor's own courses. Tests grade themselves; here the instructor adjusts a score or writes feedback. */
class CourseAssignments extends Component
{
    use WithPagination;

    public $filterStatus = '';
    public $search = '';
    #[Locked]
    public $gradingSubmissionId = null;
    public $gradeScore = '';
    public $gradeFeedback = '';

    public function updatingSearch()
    {
        $this->resetPage();
    }

    public function updatingFilterStatus()
    {
        $this->resetPage();
    }

    /** Every read and write goes through here: an instructor never reaches a submission of someone else's course. */
    private function mine()
    {
        return (new TeachingDesk(Auth::user()))->submissions();
    }

    public function openGradingModal($submissionId)
    {
        $submission = $this->mine()->findOrFail((int) $submissionId);
        $this->resetErrorBag();
        $this->gradingSubmissionId = $submission->id;
        $this->gradeScore = $submission->score ?? '';
        $this->gradeFeedback = $submission->tutor_feedback ?? '';
    }

    public function closeGradingModal()
    {
        $this->reset(['gradingSubmissionId', 'gradeScore', 'gradeFeedback']);
        $this->resetErrorBag();
    }

    public function saveGrade()
    {
        $this->validate([
            'gradeScore' => 'required|integer|min:0|max:100',
            'gradeFeedback' => 'nullable|string|max:1000',
        ], ['gradeScore.*' => 'Escribe una calificación de 0 a 100.', 'gradeFeedback.max' => 'El comentario admite hasta 1000 caracteres.']);

        $submission = $this->mine()->findOrFail((int) $this->gradingSubmissionId);
        (new TeachingDesk(Auth::user()))->grade($submission, (int) $this->gradeScore, trim((string) $this->gradeFeedback) ?: null);
        $this->dispatch('showAlertMessage', type: 'success', title: '', message: 'Calificación guardada');
        $this->closeGradingModal();
    }

    public function render()
    {
        $term = '%' . addcslashes(trim((string) $this->search), '%_\\') . '%';
        $submissions = $this->mine()->with(['curriculum.section.course', 'user.profile'])
            ->when($this->filterStatus !== '', fn ($q) => $q->where('status', $this->filterStatus))
            ->when(trim((string) $this->search) !== '', fn ($q) => $q->where(fn ($w) => $w
                ->whereHas('user.profile', fn ($p) => $p->where('first_name', 'like', $term)->orWhere('last_name', 'like', $term))
                ->orWhereHas('curriculum', fn ($c) => $c->where('title', 'like', $term))))
            ->latest('updated_at')->paginate(10);

        return view('courses::livewire.tutor.course-assignments.course-assignments', [
            'submissions' => $submissions,
            'grading' => $this->gradingSubmissionId ? $this->mine()->with(['curriculum', 'user.profile'])->find($this->gradingSubmissionId) : null,
        ])->layout('layouts.app', ['title' => 'Tareas y evaluaciones']);
    }
}
