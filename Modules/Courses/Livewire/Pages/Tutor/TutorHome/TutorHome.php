<?php

namespace Modules\Courses\Livewire\Pages\Tutor\TutorHome;

use Illuminate\Support\Facades\Auth;
use Livewire\Component;
use Modules\Courses\Services\TeachingDesk;

/** The instructor's first screen: what needs attention today. */
class TutorHome extends Component
{
    public function render()
    {
        $desk = new TeachingDesk(Auth::user());
        $hour = (int) now(config('academy.timezone'))->format('G');

        return view('courses::livewire.tutor.tutor-home', [
            'greeting' => $hour < 12 ? 'Buenos días' : ($hour < 19 ? 'Buenas tardes' : 'Buenas noches'),
            'name' => Auth::user()->profile?->first_name,
            'today' => now(config('academy.timezone'))->locale('es')->translatedFormat('l j \d\e F'),
            'summary' => $desk->summary(),
            'behind' => $desk->behind(),
            'classes' => $desk->nextClasses(),
            'results' => $desk->recentResults(),
            'courses' => $desk->courses()->sortByDesc('enrollments_count')->take(5)->values(),
            'progress' => $desk->students()->groupBy('course.id')->map(fn ($rows) => (int) round($rows->avg('progress'))),
        ])->layout('layouts.app', ['title' => 'Inicio']);
    }
}
