<?php

namespace Modules\Courses\Livewire\Pages\Student\StudyCalendar;

use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Url;
use Livewire\Component;
use Modules\Courses\Services\StudyPlanner;

/** Month view with live sessions, in-person dates and deadlines of the student's courses. */
class StudyCalendar extends Component
{
    /** YYYY-MM; anything else falls back to the current month. */
    #[Url(as: 'mes')]
    public string $month = '';

    public function move(int $months): void
    {
        $this->month = $this->start()->addMonthsNoOverflow(max(-1, min(1, $months)))->format('Y-m');
    }

    public function today(): void
    {
        $this->month = '';
    }

    private function start(): Carbon
    {
        $tz = config('academy.timezone');
        if (preg_match('/^(20\d{2})-(0[1-9]|1[0-2])$/', $this->month, $m)) {
            return Carbon::create((int) $m[1], (int) $m[2], 1, 0, 0, 0, $tz);
        }

        return now($tz)->startOfMonth();
    }

    public function render()
    {
        $start = $this->start();
        $from = $start->copy()->startOfWeek(Carbon::MONDAY);
        $to = $start->copy()->endOfMonth()->endOfWeek(Carbon::SUNDAY);
        $events = (new StudyPlanner(Auth::user()))->agenda($from, $to);
        $byDay = $events->groupBy(fn ($e) => $e->at->toDateString());

        $days = [];
        for ($d = $from->copy(); $d->lte($to); $d->addDay()) {
            $days[] = ['date' => $d->copy(), 'inMonth' => $d->month === $start->month, 'today' => $d->isToday(), 'events' => $byDay->get($d->toDateString(), collect())];
        }

        return view('courses::livewire.student.study-calendar', [
            'start' => $start,
            'days' => $days,
            'list' => $events->filter(fn ($e) => $e->at->month === $start->month && $e->at->year === $start->year)->groupBy(fn ($e) => $e->at->toDateString()),
        ])->layout('layouts.app', ['title' => 'Calendario']);
    }
}
