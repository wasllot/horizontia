<?php

namespace Modules\Courses\Livewire\Pages\Student\MyGrades;

use Illuminate\Support\Facades\Auth;
use Livewire\Component;
use Modules\Courses\Services\StudyPlanner;

/** All the student's test results in one place, by course. */
class MyGrades extends Component
{
    public function render()
    {
        return view('courses::livewire.student.my-grades', ['grades' => (new StudyPlanner(Auth::user()))->grades()])
            ->layout('layouts.app', ['title' => 'Mis calificaciones']);
    }
}
