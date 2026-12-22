<?php

namespace Modules\Courses\Livewire\Pages\Student\StudentHome;

use App\Services\StudentOnboardingService;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;
use Modules\Courses\Services\CourseRecommendationService;
use Modules\Courses\Services\StudyPlanner;

/** The student's first screen: continue where they left off, this week's goal, what is due and the next classes. */
class StudentHome extends Component
{
    public function setGoal(int $days): void
    {
        (new StudyPlanner(Auth::user()))->setGoal($days);
    }

    public function dismissOnboarding(): void
    {
        app(StudentOnboardingService::class)->dismiss(Auth::user());
    }

    public function render()
    {
        $user = Auth::user();
        $planner = new StudyPlanner($user);
        $hour = (int) now(config('academy.timezone'))->format('G');

        return view('courses::livewire.student.student-home', [
            'greeting' => $hour < 12 ? 'Buenos días' : ($hour < 19 ? 'Buenas tardes' : 'Buenas noches'),
            'name' => $user->profile?->first_name,
            'today' => now(config('academy.timezone'))->locale('es')->translatedFormat('l j \d\e F'),
            'courses' => $planner->courses(),
            'current' => $planner->current(),
            'week' => $planner->week(),
            'pending' => $planner->pending(),
            'classes' => $planner->upcomingClasses(),
            'onboarding' => app(StudentOnboardingService::class)->forStudent($user),
            'recommended' => app(CourseRecommendationService::class)->forStudent($user, 3),
        ])->layout('layouts.app', ['title' => 'Inicio']);
    }
}
