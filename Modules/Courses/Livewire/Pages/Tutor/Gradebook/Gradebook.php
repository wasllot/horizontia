<?php

namespace Modules\Courses\Livewire\Pages\Tutor\Gradebook;

use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Url;
use Livewire\Component;
use Modules\Courses\Services\TeachingDesk;

/** Grades of a course: one row per student, one column per test. */
class Gradebook extends Component
{
    #[Url(as: 'curso')]
    public string $course = '';

    public function render()
    {
        $desk = new TeachingDesk(Auth::user());
        $courses = $desk->courses();
        // The id comes from the browser: only a course of this instructor is ever opened.
        $selected = $courses->firstWhere('id', (int) $this->course) ?? $courses->sortByDesc('enrollments_count')->first();
        $this->course = (string) ($selected?->id ?? '');

        return view('courses::livewire.tutor.gradebook', [
            'courses' => $courses,
            'selected' => $selected,
            'book' => $selected ? $desk->gradebook($selected) : null,
        ])->layout('layouts.app', ['title' => 'Calificaciones']);
    }
}
