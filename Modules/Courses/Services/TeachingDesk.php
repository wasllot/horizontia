<?php

namespace Modules\Courses\Services;

use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Modules\Courses\Models\AssignmentSubmission;
use Modules\Courses\Models\Course;
use Modules\Courses\Models\CourseLiveStream;
use Modules\Courses\Models\Curriculum;
use Modules\Courses\Models\Enrollment;
use Modules\Courses\Models\Watchtime;
use Modules\Courses\Services\Lessons\QuizService;

/** What an instructor needs to follow their students: who is falling behind, what to grade, next classes and the gradebook. */
class TeachingDesk
{
    /** Without activity for this many days, a student who has not finished is "falling behind". */
    public const IDLE_DAYS = 7;

    private ?Collection $courses = null;
    private ?Collection $students = null;
    private Carbon $now;

    public function __construct(private User $tutor, ?Carbon $now = null)
    {
        $this->now = ($now ?? now())->copy();
    }

    /** @return Collection<int, Course> */
    public function courses(): Collection
    {
        return $this->courses ??= Course::where('instructor_id', $this->tutor->id)->with('thumbnail')
            ->withCount(['enrollments' => fn ($q) => $q->where('status', Enrollment::STATUSES['active'])])->orderBy('title')->get()->toBase();
    }

    /**
     * One row per active enrollment of the instructor's courses.
     *
     * @return Collection<int, object{enrollment: Enrollment, course: Course, name: string, image: ?string, progress: int, lastActivity: ?Carbon, idleDays: int, overdue: int, behind: bool}>
     */
    public function students(): Collection
    {
        if ($this->students) {
            return $this->students;
        }
        $courses = $this->courses()->keyBy('id');
        $enrollments = Enrollment::whereIn('course_id', $courses->keys())->where('status', Enrollment::STATUSES['active'])->with('student')->get();
        $watch = Watchtime::whereIn('course_id', $courses->keys())->get(['user_id', 'course_id', 'curriculum_id', 'duration', 'updated_at'])->toBase()
            ->groupBy(fn ($w) => $w->course_id . '-' . $w->user_id);
        $withDue = Curriculum::whereHas('section', fn ($q) => $q->whereIn('course_id', $courses->keys()))
            ->where(fn ($q) => $q->whereNotNull('due_at')->orWhereNotNull('due_days'))->with('section:id,course_id')
            ->get(['id', 'section_id', 'content_length', 'due_at', 'due_days'])->groupBy('section.course_id');

        return $this->students = $enrollments->toBase()->map(function (Enrollment $e) use ($courses, $watch, $withDue) {
            $course = $courses[$e->course_id];
            $mine = $watch->get($e->course_id . '-' . $e->student_id, collect());
            $length = (int) $course->content_length;
            $progress = $length > 0 ? min(100, (int) floor($mine->sum('duration') / $length * 100)) : 0;
            $progress = $progress >= 99 ? 100 : $progress;
            $last = $mine->max('updated_at');
            $idle = (int) abs(($last ?? $e->created_at ?? $this->now)->diffInDays($this->now));
            $overdue = $withDue->get($e->course_id, collect())->filter(fn ($l) => $l->dueFor($e->created_at)?->lt($this->now)
                && (int) ($mine->firstWhere('curriculum_id', $l->id)?->duration ?? 0) < (int) $l->content_length)->count();

            return (object) [
                'enrollment' => $e,
                'course' => $course,
                'name' => $e->student?->full_name ?: 'Alumno',
                'image' => $e->student?->image,
                'progress' => $progress,
                'lastActivity' => $last,
                'idleDays' => $idle,
                'overdue' => $overdue,
                // In-person courses have no online progress to follow.
                'behind' => $course->delivery !== 'in_person' && $progress < 100 && ($overdue > 0 || $idle >= self::IDLE_DAYS),
            ];
        });
    }

    public function behind(int $limit = 6): Collection
    {
        return $this->students()->where('behind', true)->sortByDesc(fn ($s) => $s->overdue * 1000 + $s->idleDays)->take($limit)->values();
    }

    public function toGrade(): int
    {
        return $this->submissions()->where('status', 'submitted')->count();
    }

    public function recentResults(int $limit = 5): Collection
    {
        return $this->submissions()->with(['curriculum.section.course', 'user.profile'])->latest('updated_at')->take($limit)->get();
    }

    /** Submissions of this instructor's courses only. */
    public function submissions()
    {
        return AssignmentSubmission::whereHas('curriculum.section', fn ($q) => $q->whereIn('course_id', $this->courses()->pluck('id')));
    }

    /** Grade by hand. Reaching the pass mark completes the lesson, exactly like passing the test does. */
    public function grade(AssignmentSubmission $submission, int $score, ?string $feedback): void
    {
        $lesson = $submission->curriculum;
        $passed = $score >= (new QuizService())->load($lesson?->article_content)['pass_score'];
        $submission->update([
            'score' => $score,
            'tutor_feedback' => $feedback,
            'status' => 'graded',
            'passed_at' => $passed ? ($submission->passed_at ?? now()) : null,
        ]);
        if ($passed && $lesson) {
            Watchtime::updateOrCreate(
                ['user_id' => $submission->user_id, 'curriculum_id' => $lesson->id, 'section_id' => $lesson->section_id],
                ['course_id' => $lesson->section->course_id, 'duration' => (int) $lesson->content_length],
            );
        }
    }

    public function nextClasses(int $limit = 4): Collection
    {
        return CourseLiveStream::with('course')->whereIn('course_id', $this->courses()->pluck('id'))->where('status', CourseLiveStream::STATUS_SCHEDULED)
            ->where('date_time', '>=', CourseLiveStream::clock()->subHours(12))->orderBy('date_time')->get()
            ->filter(fn ($s) => LiveSessionService::phase($s, $this->now) !== 'ended')->take($limit)->values();
    }

    /** @return array{students: int, average: int, behind: int, toGrade: int} */
    public function summary(): array
    {
        $online = $this->students()->filter(fn ($s) => $s->course->delivery !== 'in_person');

        return [
            'students' => $this->students()->pluck('enrollment.student_id')->unique()->count(),
            'average' => $online->isEmpty() ? 0 : (int) round($online->avg('progress')),
            'behind' => $this->students()->where('behind', true)->pluck('enrollment.student_id')->unique()->count(),
            'toGrade' => $this->toGrade(),
        ];
    }

    /**
     * Students × tests of one of the instructor's courses.
     *
     * @return array{quizzes: Collection, rows: Collection, averages: array<int, ?int>}
     */
    public function gradebook(Course $course): array
    {
        $service = new QuizService();
        $quizzes = Curriculum::where('type', 'assignment')->withContent()->whereHas('section', fn ($q) => $q->where('course_id', $course->id))
            ->with('section:id,sort_order')->get()->sortBy(fn ($l) => [$l->section->sort_order, $l->section_id, $l->sort_order])
            ->map(fn (Curriculum $l) => (object) ['lesson' => $l, 'passScore' => $service->load($l->article_content)['pass_score']])->values();
        $marks = AssignmentSubmission::whereIn('curriculum_id', $quizzes->pluck('lesson.id'))->get()->toBase()->groupBy('user_id');

        $rows = $this->students()->filter(fn ($s) => $s->course->id === $course->id)->map(function ($s) use ($quizzes, $marks) {
            $mine = $marks->get($s->enrollment->student_id, collect())->keyBy('curriculum_id');
            $cells = $quizzes->map(function ($q) use ($mine, $s) {
                $m = $mine->get($q->lesson->id);

                return (object) [
                    'score' => $m?->score !== null ? (int) $m->score : null,
                    'passed' => $m && ($m->passed_at !== null || ($m->score !== null && $m->score >= $q->passScore)),
                    'review' => $m && $m->score === null,
                    'late' => !$m && (bool) $q->lesson->dueFor($s->enrollment->created_at)?->lt($this->now),
                ];
            });
            $scored = $cells->whereNotNull('score');

            return (object) ['student' => $s, 'cells' => $cells, 'average' => $scored->isEmpty() ? null : (int) round($scored->avg('score'))];
        })->sortBy(fn ($r) => mb_strtolower($r->student->name))->values();

        $averages = $quizzes->keys()->map(function ($i) use ($rows) {
            $scores = $rows->map(fn ($r) => $r->cells[$i]->score)->filter(fn ($v) => $v !== null);

            return $scores->isEmpty() ? null : (int) round($scores->avg());
        })->all();

        return ['quizzes' => $quizzes, 'rows' => $rows, 'averages' => $averages];
    }
}
