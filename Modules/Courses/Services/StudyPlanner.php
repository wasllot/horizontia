<?php

namespace Modules\Courses\Services;

use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Modules\Courses\Models\AssignmentSubmission;
use Modules\Courses\Models\CourseLiveStream;
use Modules\Courses\Models\CourseSession;
use Modules\Courses\Models\Curriculum;
use Modules\Courses\Models\Enrollment;
use Modules\Courses\Models\StudyDay;
use Modules\Courses\Models\Watchtime;
use Modules\Courses\Services\Lessons\QuizService;

/**
 * Everything a student needs to know about their studies, computed from real activity: where to continue, what is due,
 * what is coming up, the week's goal and the grades. One instance = one student; queries run once and are shared.
 */
class StudyPlanner
{
    public const DEFAULT_GOAL = 3;
    /** A deadline this close is highlighted. */
    public const SOON_DAYS = 3;

    private ?Collection $courses = null;
    private ?Collection $watched = null;
    private ?Collection $submissions = null;
    private string $tz;
    private Carbon $now;

    public function __construct(private User $student, ?Carbon $now = null)
    {
        $this->tz = config('academy.timezone');
        $this->now = ($now ?? now())->copy()->setTimezone($this->tz);
    }

    /**
     * The student's active courses, most recently studied first.
     *
     * @return Collection<int, object{course: mixed, enrollment: Enrollment, lessons: Collection, done: int, total: int, progress: int, next: ?Curriculum, onsite: bool, lastActivity: ?Carbon}>
     */
    public function courses(): Collection
    {
        return $this->courses ??= Enrollment::where('student_id', $this->student->id)->where('status', Enrollment::STATUSES['active'])
            ->whereHas('course')
            ->with([
                'session', 'course.thumbnail', 'course.category', 'course.instructor.profile',
                'course.sections' => fn ($q) => $q->orderBy('sort_order')->orderBy('id'),
                // Lesson bodies (articles, quizzes) are heavy and not needed here.
                'course.sections.curriculums' => fn ($q) => $q->withContent()->orderBy('sort_order')
                    ->select(['id', 'section_id', 'title', 'type', 'content_length', 'sort_order', 'due_at', 'due_days']),
            ])
            ->latest('id')->get()->unique('course_id')
            ->map(function (Enrollment $e) {
                $lessons = $e->course->sections->flatMap(fn ($s) => $s->curriculums)->values();
                $length = (int) $e->course->content_length ?: (int) $lessons->sum('content_length');
                $watched = $this->watched()->whereIn('curriculum_id', $lessons->pluck('id'));
                $progress = $length > 0 ? min(100, (int) floor($watched->sum('duration') / $length * 100)) : 0;

                return (object) [
                    'course' => $e->course,
                    'enrollment' => $e,
                    'lessons' => $lessons,
                    'done' => $lessons->filter(fn ($l) => $this->isDone($l))->count(),
                    'total' => $lessons->count(),
                    'progress' => $progress >= 99 ? 100 : $progress,   // same rounding as the classroom and the certificate
                    'next' => $lessons->first(fn ($l) => !$this->isDone($l)),
                    'onsite' => $e->course->delivery === 'in_person',
                    'lastActivity' => $watched->max('updated_at'),
                ];
            })
            ->sortByDesc(fn ($c) => $c->lastActivity?->timestamp ?? 0)->values();
    }

    /** The course to offer first: the last one studied that still has lessons, else the first not started. */
    public function current(): ?object
    {
        return $this->courses()->first(fn ($c) => !$c->onsite && $c->next && $c->progress < 100);
    }

    public function isDone(Curriculum $lesson): bool
    {
        return (int) $lesson->content_length > 0 && (int) ($this->watched()->get($lesson->id)?->duration ?? 0) >= (int) $lesson->content_length;
    }

    /**
     * Every lesson with a deadline, soonest first.
     *
     * @return Collection<int, object{lesson: Curriculum, course: mixed, due: Carbon, state: string, url: string}> state: done | overdue | soon | open
     */
    public function deadlines(): Collection
    {
        return $this->courses()->flatMap(fn ($c) => $c->lessons->map(function (Curriculum $lesson) use ($c) {
            $due = $lesson->dueFor($c->enrollment->created_at);

            return $due ? (object) [
                'lesson' => $lesson,
                'course' => $c->course,
                'due' => $due,
                'state' => match (true) {
                    $this->isDone($lesson) => 'done',
                    $due->lt($this->now) => 'overdue',
                    $due->lte($this->now->copy()->addDays(self::SOON_DAYS)) => 'soon',
                    default => 'open',
                },
                'url' => $this->lessonUrl($c->course, $lesson->id),
            ] : null;
        }))->filter()->sortBy(fn ($d) => $d->due->timestamp)->values();
    }

    public function pending(): Collection
    {
        return $this->deadlines()->where('state', '!=', 'done')->values();
    }

    /**
     * Live sessions, in-person dates and deadlines between two moments, in order.
     *
     * @return Collection<int, object{kind: string, title: string, course: string, at: Carbon, end: ?Carbon, url: string, ics: ?string, state: string, place: ?string}>
     */
    public function agenda(Carbon $from, Carbon $to): Collection
    {
        $courses = $this->courses()->keyBy(fn ($c) => $c->course->id);
        $utc = [$from->copy()->utc(), $to->copy()->utc()];

        $live = CourseLiveStream::whereIn('course_id', $courses->keys())->where('status', '!=', CourseLiveStream::STATUS_CANCELLED)
            ->whereBetween('date_time', [$from->copy()->setTimezone($this->tz), $to->copy()->setTimezone($this->tz)])->get()
            ->map(fn (CourseLiveStream $s) => (object) [
                'kind' => 'live',
                'title' => $s->title,
                'course' => html_entity_decode((string) $courses[$s->course_id]->course->title),
                'at' => $s->date_time,
                'end' => $s->date_time->addMinutes($s->duration_minutes ?: 60),
                'url' => $this->lessonUrl($courses[$s->course_id]->course, $s->curriculum_id),
                'ics' => route('courses.live.ics', ['stream' => $s->id]),
                'state' => LiveSessionService::phase($s, $this->now),
                'place' => null,
            ]);

        $onsite = $courses->map(fn ($c) => $c->enrollment->session)->filter(fn (?CourseSession $s) => $s && !$s->isCancelled() && $s->starts_at->between(...$utc))
            ->map(fn (CourseSession $s) => (object) [
                'kind' => 'onsite',
                'title' => html_entity_decode((string) $courses[$s->course_id]->course->title),
                'course' => 'Presencial',
                'at' => $s->startsLocal(),
                'end' => $s->endsLocal(),
                'url' => $this->lessonUrl($courses[$s->course_id]->course),
                'ics' => route('courses.onsite.ics', $s->id),
                'state' => 'upcoming',
                'place' => trim($s->venue_name . ' · ' . $s->city, ' ·'),
            ]);

        $due = $this->deadlines()->filter(fn ($d) => $d->due->between($from, $to))->map(fn ($d) => (object) [
            'kind' => 'due',
            'title' => $d->lesson->title,
            'course' => html_entity_decode((string) $d->course->title),
            'at' => $d->due,
            'end' => null,
            'url' => $d->url,
            'ics' => null,
            'state' => $d->state,
            'place' => null,
        ]);

        return $live->toBase()->merge($onsite->values())->merge($due->values())->sortBy(fn ($e) => $e->at->timestamp)->values();
    }

    /** Next classes (deadlines have their own list), including one that is on right now. */
    public function upcomingClasses(int $limit = 4): Collection
    {
        return $this->agenda($this->now->copy()->subHours(12), $this->now->copy()->addDays(60))
            ->filter(fn ($e) => $e->kind !== 'due' && $e->state !== 'ended' && ($e->end ?? $e->at)->gte($this->now))->take($limit)->values();
    }

    /**
     * @return array{days: array<int, array{label: string, date: string, studied: bool, today: bool, future: bool}>, studied: int, goal: int, reached: bool, streak: int}
     *         streak = consecutive weeks reaching the goal (this week only adds to it, it never breaks it)
     */
    public function week(): array
    {
        $goal = $this->goal();
        $monday = $this->now->copy()->startOfWeek(Carbon::MONDAY);
        $days = StudyDay::where('user_id', $this->student->id)->where('day', '>=', $monday->copy()->subWeeks(52)->toDateString())->pluck('day')
            ->map(fn ($d) => Carbon::parse($d)->toDateString());
        $perWeek = $days->countBy(fn ($d) => Carbon::parse($d)->startOfWeek(Carbon::MONDAY)->toDateString());

        $week = [];
        foreach (['L', 'M', 'X', 'J', 'V', 'S', 'D'] as $i => $label) {
            $date = $monday->copy()->addDays($i);
            $week[] = [
                'label' => $label,
                'date' => $date->locale('es')->translatedFormat('l j \d\e F'),
                'studied' => $days->contains($date->toDateString()),
                'today' => $date->isSameDay($this->now),
                'future' => $date->gt($this->now),
            ];
        }
        $studied = (int) ($perWeek[$monday->toDateString()] ?? 0);
        $streak = $studied >= $goal ? 1 : 0;
        for ($w = $monday->copy()->subWeek(); ($perWeek[$w->toDateString()] ?? 0) >= $goal; $w->subWeek()) {
            $streak++;
        }

        return ['days' => $week, 'studied' => $studied, 'goal' => $goal, 'reached' => $studied >= $goal, 'streak' => $streak];
    }

    /** "Hoy", "Mañana" or "lun 28 dic". */
    public static function dayLabel(Carbon $at): string
    {
        return match (true) {
            $at->isToday() => 'Hoy',
            $at->isTomorrow() => 'Mañana',
            $at->isYesterday() => 'Ayer',
            default => str_replace('.', '', $at->copy()->locale('es')->translatedFormat('D j M')),
        };
    }

    public function goal(): int
    {
        return max(1, min(7, (int) ($this->student->study_goal_days ?: self::DEFAULT_GOAL)));
    }

    public function setGoal(int $days): void
    {
        $this->student->forceFill(['study_goal_days' => max(1, min(7, $days))])->save();
    }

    /**
     * Tests of each course with the student's result.
     *
     * @return Collection<int, object{course: mixed, rows: Collection, average: ?int, passed: int}>
     */
    public function grades(): Collection
    {
        $quizLessons = $this->courses()->flatMap(fn ($c) => $c->lessons->where('type', 'assignment')->pluck('id'));
        $settings = Curriculum::whereIn('id', $quizLessons)->pluck('article_content', 'id')->map(fn ($json) => (new QuizService())->load($json));

        return $this->courses()->map(function ($c) use ($settings) {
            $rows = $c->lessons->where('type', 'assignment')->map(function (Curriculum $lesson) use ($c, $settings) {
                $s = $this->submissions()->get($lesson->id);
                $quiz = $settings[$lesson->id];
                $due = $lesson->dueFor($c->enrollment->created_at);

                return (object) [
                    'lesson' => $lesson,
                    'score' => $s?->score !== null ? (int) $s->score : null,
                    'passScore' => $quiz['pass_score'],
                    'attempts' => (int) ($s?->attempts ?? 0),
                    'maxAttempts' => $quiz['max_attempts'],
                    'feedback' => $s?->tutor_feedback,
                    'date' => $s?->updated_at?->copy()->setTimezone($this->tz),
                    'due' => $due,
                    'state' => match (true) {
                        $s === null => $due?->lt($this->now) ? 'overdue' : 'todo',
                        $s->score === null => 'review',
                        $s->passed_at !== null || $s->score >= $quiz['pass_score'] => 'passed',
                        default => 'failed',
                    },
                    'url' => $this->lessonUrl($c->course, $lesson->id),
                ];
            })->values();
            $scored = $rows->whereNotNull('score');

            return (object) ['course' => $c->course, 'rows' => $rows, 'average' => $scored->isEmpty() ? null : (int) round($scored->avg('score')), 'passed' => $rows->where('state', 'passed')->count()];
        })->filter(fn ($g) => $g->rows->isNotEmpty())->values();
    }

    private function watched(): Collection
    {
        return $this->watched ??= Watchtime::where('user_id', $this->student->id)->get(['curriculum_id', 'course_id', 'duration', 'updated_at'])->toBase()->keyBy('curriculum_id');
    }

    private function submissions(): Collection
    {
        return $this->submissions ??= AssignmentSubmission::where('user_id', $this->student->id)->get()->toBase()->keyBy('curriculum_id');
    }

    private function lessonUrl($course, ?int $lessonId = null): string
    {
        return route('courses.course-taking', ['slug' => $course->slug] + ($lessonId ? ['leccion' => $lessonId] : []));
    }
}
