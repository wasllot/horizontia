<?php

namespace Tests\Feature;

use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Mail;
use Livewire\Livewire;
use Modules\Courses\Livewire\Pages\Student\MyGrades\MyGrades;
use Modules\Courses\Livewire\Pages\Student\StudentHome\StudentHome;
use Modules\Courses\Livewire\Pages\Student\StudyCalendar\StudyCalendar;
use Modules\Courses\Livewire\Pages\Tutor\CourseAssignments\CourseAssignments;
use Modules\Courses\Livewire\Pages\Tutor\CourseCreation\Components\ManageCourseContent\CourseBuilder;
use Modules\Courses\Livewire\Pages\Tutor\Gradebook\Gradebook;
use Modules\Courses\Livewire\Pages\Tutor\LiveStreams\ManageLiveStreams;
use Modules\Courses\Livewire\Pages\Tutor\QuestionBank\QuestionBank;
use Modules\Courses\Livewire\Pages\Tutor\TutorHome\TutorHome;
use Modules\Courses\Models\AssignmentSubmission;
use Modules\Courses\Models\Course;
use Modules\Courses\Models\CourseLiveStream;
use Modules\Courses\Models\Curriculum;
use Modules\Courses\Models\Enrollment;
use Modules\Courses\Models\QuestionBankItem;
use Modules\Courses\Models\Section;
use Modules\Courses\Models\StudyDay;
use Modules\Courses\Models\Watchtime;
use Modules\Courses\Services\LiveSessionService;
use Modules\Courses\Services\StudyPlanner;
use Modules\Courses\Services\TeachingDesk;
use Tests\Feature\Support\SeedsPlatformData;
use Tests\TestCase;

/**
 * Study tools: student home, calendar and grades; deadlines and weekly goal; instructor home, gradebook, manual grading
 * and question bank; the timezone of the live sessions and what the classroom page lets out.
 */
class StudyToolsTest extends TestCase
{
    use DatabaseTransactions;
    use SeedsPlatformData;

    private Course $c;
    private Section $section;
    private Enrollment $enrollment;

    protected function setUp(): void
    {
        parent::setUp();
        $this->ensurePlatformFixtures();
        Mail::fake();
        $student = $this->student();
        Enrollment::where('student_id', $student->id)->delete();
        Watchtime::where('user_id', $student->id)->delete();
        StudyDay::where('user_id', $student->id)->delete();
        AssignmentSubmission::where('user_id', $student->id)->delete();
        QuestionBankItem::query()->delete();
        CourseLiveStream::query()->delete();
        $student->forceFill(['study_goal_days' => null])->save();

        $this->c = $this->course();
        Section::where('course_id', $this->c->id)->get()->each(function ($s) { Curriculum::where('section_id', $s->id)->delete(); $s->delete(); });
        $this->section = Section::create(['course_id' => $this->c->id, 'title' => 'Fundamentos', 'description' => 'x', 'sort_order' => 1]);
        $this->c->forceFill(['content_length' => 900])->save();
        $this->enrollment = Enrollment::create(['student_id' => $student->id, 'course_id' => $this->c->id, 'tutor_id' => $this->c->instructor_id, 'status' => 'active']);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        $this->tearDownSeedsPlatformData();
        parent::tearDown();
    }

    private function lesson(string $title, string $type = 'article', array $extra = [], ?Section $section = null): Curriculum
    {
        return Curriculum::create($extra + ['section_id' => ($section ?? $this->section)->id, 'title' => $title, 'type' => $type, 'content_length' => 300,
            'article_content' => $type === 'assignment' ? $this->quiz() : '<p>Texto</p>', 'sort_order' => Curriculum::where('section_id', $this->section->id)->count() + 1]);
    }

    private function quiz(): string
    {
        return json_encode(['pass_score' => 70, 'max_attempts' => 0, 'questions' => [
            ['type' => 'single', 'text' => '¿Qué mide el CTR?', 'options' => ['RESPUESTA-UNO', 'RESPUESTA-DOS'], 'correct' => 1, 'explanation' => 'PISTA-SECRETA'],
        ]], JSON_UNESCAPED_UNICODE);
    }

    private function watch(Curriculum $lesson, ?User $user = null): void
    {
        Watchtime::create(['user_id' => ($user ?? $this->student())->id, 'curriculum_id' => $lesson->id, 'course_id' => $this->c->id, 'section_id' => $lesson->section_id, 'duration' => 300]);
    }

    private function planner(): StudyPlanner
    {
        return new StudyPlanner($this->student()->fresh());
    }

    private function foreignCourse(): Course
    {
        $course = $this->c->replicate();
        $course->forceFill(['slug' => 'ajeno-' . uniqid(), 'title' => 'Curso ajeno', 'instructor_id' => $this->demoTutor()->id])->save();

        return $course;
    }

    private function submission(Curriculum $lesson, array $extra = []): AssignmentSubmission
    {
        return AssignmentSubmission::create($extra + ['curriculum_id' => $lesson->id, 'user_id' => $this->student()->id, 'score' => 50, 'status' => 'graded', 'attempts' => 1]);
    }

    private function live(Carbon $localTime, string $title = 'Clase en vivo'): CourseLiveStream
    {
        return CourseLiveStream::create(['course_id' => $this->c->id, 'provider' => 'zoom', 'title' => $title, 'meeting_link' => 'https://zoom.us/j/999', 'description' => 'x',
            'date_time' => $localTime->format('Y-m-d H:i:s'), 'duration_minutes' => 60, 'status' => CourseLiveStream::STATUS_SCHEDULED, 'notify_hours_before' => 0])->fresh();
    }

    // ───────────────────────────── student ─────────────────────────────

    public function test_home_offers_the_next_lesson_and_the_real_progress(): void
    {
        $first = $this->lesson('Lección uno');
        $this->lesson('Lección dos');
        $this->lesson('Lección tres');
        $this->watch($first);

        $current = $this->planner()->current();
        $this->assertSame('Lección dos', $current->next->title);
        $this->assertSame(33, $current->progress);
        $this->assertSame([1, 3], [$current->done, $current->total]);

        Livewire::actingAs($this->student())->test(StudentHome::class)->assertSee('Continúa donde te quedaste')->assertSee('Lección dos')->assertSee('1 de 3 lecciones');
        $this->actingAs($this->student())->get(route('courses.student.home'))->assertOk();
    }

    public function test_home_without_courses_invites_to_the_catalog_instead_of_failing(): void
    {
        $this->enrollment->delete();
        $this->assertNull($this->planner()->current());
        Livewire::actingAs($this->student())->test(StudentHome::class)->assertOk()->assertSee(route('courses.search-courses'), false);
    }

    public function test_deadlines_can_be_a_date_or_days_after_enrolling_and_change_state(): void
    {
        $tz = config('academy.timezone');
        $this->enrollment->forceFill(['created_at' => Carbon::parse('2026-12-01 10:00', $tz)->utc()])->save();
        $overdue = $this->lesson('Vencida', extra: ['due_at' => Carbon::parse('2026-12-05', $tz)->endOfDay()->utc()]);
        $this->lesson('Por días', extra: ['due_days' => 10]);
        $this->lesson('Lejana', extra: ['due_days' => 60]);
        $done = $this->lesson('Entregada', extra: ['due_days' => 1]);
        $this->lesson('Sin fecha');
        $this->watch($done);

        Carbon::setTestNow(Carbon::parse('2026-12-09 09:00', $tz)->utc());
        $states = $this->planner()->deadlines()->mapWithKeys(fn ($d) => [$d->lesson->title => $d->state])->all();
        $this->assertEquals(['Vencida' => 'overdue', 'Por días' => 'soon', 'Lejana' => 'open', 'Entregada' => 'done'], $states);
        $this->assertSame('2026-12-11 23:59', $this->planner()->deadlines()->firstWhere('lesson.title', 'Por días')->due->format('Y-m-d H:i'), 'end of the day, academy time');
        $this->assertNotContains('Entregada', $this->planner()->pending()->pluck('lesson.title'));
        $this->assertSame($overdue->id, $this->planner()->pending()->first()->lesson->id, 'the oldest goes first');
    }

    public function test_the_weekly_goal_counts_days_with_activity_and_keeps_the_streak(): void
    {
        $tz = config('academy.timezone');
        Carbon::setTestNow(Carbon::parse('2026-12-17 12:00', $tz)->utc());   // Thursday
        foreach (['2026-12-14', '2026-12-15', '2026-12-16', '2026-12-08', '2026-12-09', '2026-12-10'] as $day) {
            StudyDay::create(['user_id' => $this->student()->id, 'day' => $day]);
        }
        $week = $this->planner()->week();
        $this->assertSame([3, 3, true], [$week['studied'], $week['goal'], $week['reached']]);
        $this->assertSame(2, $week['streak'], 'this week and the previous one reached the goal');

        Livewire::actingAs($this->student())->test(StudentHome::class)->call('setGoal', 5);
        $this->assertFalse($this->planner()->week()['reached']);
        Livewire::actingAs($this->student())->test(StudentHome::class)->call('setGoal', 99);
        $this->assertLessThanOrEqual(7, $this->planner()->goal());
    }

    public function test_studying_marks_the_day_only_for_the_person_who_studied(): void
    {
        $lesson = $this->lesson('Lección');
        $this->actingAs($this->student());
        $this->watch($lesson);
        $this->assertSame(1, StudyDay::where('user_id', $this->student()->id)->count());
        $this->watch($this->lesson('Otra'));
        $this->assertSame(1, StudyDay::where('user_id', $this->student()->id)->count(), 'one row per day');

        StudyDay::query()->delete();
        $this->actingAs($this->tutor());                       // an instructor crediting a lesson is not study time of the student
        $this->watch($this->lesson('Tercera'));
        $this->assertSame(0, StudyDay::count());
    }

    public function test_calendar_and_grades_show_only_the_students_own_courses(): void
    {
        $tz = config('academy.timezone');
        Carbon::setTestNow(Carbon::parse('2026-12-10 09:00', $tz)->utc());
        $quiz = $this->lesson('Test final', 'assignment', ['due_at' => Carbon::parse('2026-12-20', $tz)->endOfDay()->utc()]);
        $this->live(Carbon::parse('2026-12-15 18:00'), 'Mentoría grupal');
        $foreign = $this->foreignCourse();
        $s = Section::create(['course_id' => $foreign->id, 'title' => 'S', 'description' => 'x']);
        $this->lesson('Lección ajena', 'article', ['due_at' => Carbon::parse('2026-12-21', $tz)->utc()], $s);
        $this->submission($quiz, ['score' => 90, 'passed_at' => now()]);

        Livewire::actingAs($this->student())->test(StudyCalendar::class)->assertSee('Test final')->assertSee('Mentoría grupal')->assertDontSee('Lección ajena')
            ->call('move', 1)->assertDontSee('Mentoría grupal');
        Livewire::actingAs($this->student())->test(MyGrades::class)->assertSee('Test final')->assertSee('90')->assertDontSee('Curso ajeno');
    }

    // ───────────────────────────── instructor ─────────────────────────────

    public function test_instructor_home_shows_who_falls_behind(): void
    {
        $this->lesson('Con fecha', extra: ['due_at' => now()->subDays(2)]);
        $row = (new TeachingDesk($this->tutor()))->students()->firstWhere('enrollment.id', $this->enrollment->id);
        $this->assertTrue($row->behind);
        $this->assertSame(1, $row->overdue);
        Livewire::actingAs($this->tutor())->test(TutorHome::class)->assertOk()->assertSee('Alumnos con atraso')->assertSee('1 vencida');
    }

    public function test_gradebook_and_its_csv_belong_to_the_instructor(): void
    {
        $quiz = $this->lesson('Examen', 'assignment');
        $this->submission($quiz, ['score' => 85, 'passed_at' => now()]);
        $this->student()->profile->update(['first_name' => '=HYPERLINK("x")', 'last_name' => 'Prueba']);

        Livewire::withQueryParams(['curso' => $this->c->id])->actingAs($this->tutor())->test(Gradebook::class)->assertSee('Examen')->assertSee('85');
        $csv = $this->actingAs($this->tutor())->get(route('courses.tutor.gradebook.csv', $this->c->id))->assertOk()->streamedContent();
        $this->assertStringContainsString('85', $csv);
        $this->assertStringNotContainsString("\n=HYPERLINK", $csv);
        $this->assertStringNotContainsString('"=HYPERLINK', $csv, 'a cell never starts with a formula');

        $this->actingAs($this->tutor())->get(route('courses.tutor.gradebook.csv', $this->foreignCourse()->id))->assertForbidden();
        $this->assertNotSame(200, $this->actingAs($this->student())->get(route('courses.tutor.gradebook.csv', $this->c->id))->getStatusCode());
    }

    public function test_grading_by_hand_keeps_score_pass_mark_and_lesson_together(): void
    {
        $quiz = $this->lesson('Examen', 'assignment');
        $sub = $this->submission($quiz);
        $page = fn () => Livewire::actingAs($this->tutor())->test(CourseAssignments::class)->call('openGradingModal', $sub->id);

        $page()->set('gradeScore', 80)->set('gradeFeedback', '')->call('saveGrade')->assertHasNoErrors();
        $this->assertNotNull($sub->fresh()->passed_at);
        $this->assertTrue(Watchtime::where('user_id', $this->student()->id)->where('curriculum_id', $quiz->id)->where('duration', 300)->exists(), 'passing completes the lesson');

        $page()->set('gradeScore', 40)->set('gradeFeedback', 'Repasa el módulo')->call('saveGrade');
        $this->assertNull($sub->fresh()->passed_at);
        $this->assertSame('Repasa el módulo', $sub->fresh()->tutor_feedback);
        $page()->set('gradeScore', 101)->call('saveGrade')->assertHasErrors('gradeScore');
    }

    public function test_an_instructor_cannot_see_or_grade_submissions_of_another_instructor(): void
    {
        $s = Section::create(['course_id' => $this->foreignCourse()->id, 'title' => 'S', 'description' => 'x']);
        $foreign = $this->submission($this->lesson('Examen ajeno', 'assignment', [], $s));

        Livewire::actingAs($this->tutor())->test(CourseAssignments::class)->assertDontSee('Examen ajeno')->set('search', 'Examen')->assertDontSee('Examen ajeno');
        $this->expectException(\Illuminate\Database\Eloquent\ModelNotFoundException::class);
        Livewire::actingAs($this->tutor())->test(CourseAssignments::class)->call('openGradingModal', $foreign->id);
    }

    public function test_question_bank_crud_validates_and_is_private(): void
    {
        $page = Livewire::actingAs($this->tutor())->test(QuestionBank::class)->call('create')
            ->set('text', '¿Qué es un KPI?')->set('options', ['', 'Un indicador', 'Un correo', ''])->call('save')->assertHasErrors('question');
        $page->call('mark', 1)->call('save')->assertHasNoErrors()->assertSee('¿Qué es un KPI?');
        $q = QuestionBankItem::sole();
        $this->assertSame(['Un indicador', 'Un correo'], $q->options);
        $this->assertSame([0], array_map('intval', (array) $q->correct), 'the mark follows its option when the empty ones are dropped');

        $q->update(['user_id' => $this->demoTutor()->id]);
        Livewire::actingAs($this->tutor())->test(QuestionBank::class)->assertDontSee('¿Qué es un KPI?');
        $this->expectException(\Illuminate\Database\Eloquent\ModelNotFoundException::class);
        Livewire::actingAs($this->tutor())->test(QuestionBank::class)->call('delete', $q->id);
    }

    public function test_the_lesson_editor_saves_deadlines_and_reuses_the_bank(): void
    {
        $lesson = $this->lesson('Con entrega');
        $editor = Livewire::actingAs($this->tutor())->test(CourseBuilder::class, ['id' => $this->c->id])->call('selectLesson', $lesson->id);

        $editor->set('dueMode', 'date')->set('dueDate', '')->call('saveLesson')->assertHasErrors('dueDate');
        $editor->set('dueDate', '2027-01-15')->call('saveLesson')->assertHasNoErrors();
        $this->assertSame('2027-01-15 23:59', $lesson->fresh()->dueFor(null)->format('Y-m-d H:i'));
        $editor->call('selectLesson', $lesson->id)->set('dueMode', 'days')->set('dueDays', 7)->call('saveLesson')->assertHasNoErrors();
        $this->assertSame([null, 7], [$lesson->fresh()->due_at, $lesson->fresh()->due_days]);

        $question = ['type' => 'single', 'text' => '¿Dos más dos?', 'options' => ['3', '4'], 'correct' => 1, 'explanation' => ''];
        $editor->call('saveToBank', $question);
        $editor->call('saveToBank', $question);
        $this->assertSame(1, QuestionBankItem::where('user_id', $this->tutor()->id)->count(), 'the same question is not stored twice');
    }

    // ───────────────────────────── live sessions and classroom ─────────────────────────────

    public function test_live_sessions_happen_at_the_academy_time_that_was_typed(): void
    {
        $tz = config('academy.timezone');
        $s = $this->live(Carbon::parse('2026-12-10 18:00'));
        $this->assertSame('18:00', $s->date_time->format('H:i'));
        $this->assertSame(Carbon::parse('2026-12-10 18:00', $tz)->timestamp, $s->date_time->timestamp);
        foreach (['17:00' => 'upcoming', '17:50' => 'soon', '18:10' => 'live', '19:05' => 'ended'] as $time => $phase) {
            $this->assertSame($phase, LiveSessionService::phase($s, Carbon::parse("2026-12-10 {$time}", $tz)), $time);
        }
    }

    public function test_the_live_list_labels_past_sessions_as_finished(): void
    {
        $tz = config('academy.timezone');
        Carbon::setTestNow(Carbon::parse('2026-12-10 12:00', $tz)->utc());
        $this->live(Carbon::parse('2026-12-01 18:00'), 'Sesión pasada');
        Livewire::actingAs($this->tutor())->test(ManageLiveStreams::class)->assertSee('Terminada')->assertDontSee('Programada')->assertDontSee('zoom.us/j/999', false);
        $this->live(Carbon::parse('2026-12-11 18:00'), 'Sesión futura');
        Livewire::actingAs($this->tutor())->test(ManageLiveStreams::class)->assertSee('Programada')->assertSee('zoom.us/j/999', false);
    }

    public function test_the_classroom_page_never_carries_answers_or_private_links(): void
    {
        $tz = config('academy.timezone');
        Carbon::setTestNow(Carbon::parse('2026-12-10 12:00', $tz)->utc());
        $this->lesson('Lectura inicial');
        $this->lesson('Test con respuestas', 'assignment');
        $this->lesson('Video privado', 'yt_link', ['media_path' => 'https://www.youtube.com/embed/SECRETO1234', 'article_content' => null]);

        $html = $this->actingAs($this->student())->get(route('courses.course-taking', ['slug' => $this->c->slug]))->assertOk()->getContent();
        $this->assertStringContainsString('Test con respuestas', $html);
        foreach (['PISTA-SECRETA', 'RESPUESTA-DOS', 'SECRETO1234'] as $private) {
            $this->assertStringNotContainsString($private, $html, "«{$private}» no debe viajar con el índice del curso");
        }
    }

    public function test_the_classroom_shows_where_you_are_what_is_done_and_the_deadline(): void
    {
        $tz = config('academy.timezone');
        Carbon::setTestNow(Carbon::parse('2026-12-10 12:00', $tz)->utc());
        $one = $this->lesson('Primera');
        $two = $this->lesson('Segunda', extra: ['due_at' => Carbon::parse('2026-12-11', $tz)->endOfDay()->utc()]);
        Watchtime::create(['user_id' => $this->student()->id, 'curriculum_id' => $two->id, 'course_id' => $this->c->id, 'section_id' => $two->section_id, 'duration' => 60]);   // only started
        $this->watch($one);

        $open = fn (array $q = []) => $this->actingAs($this->student())->get(route('courses.course-taking', ['slug' => $this->c->slug] + $q))->assertOk();
        $open()->assertSee('Lección 2 de 2')->assertSee('Entrega: Mañana')->assertSeeText('1 de 2');   // a lesson only started does not count as done
        $open(['leccion' => $one->id])->assertSee('Lección 1 de 2')->assertSee('Completada');
        Watchtime::where('curriculum_id', $two->id)->update(['duration' => 300]);
        $open()->assertSeeText('2 de 2');
    }

    // ───────────────────────────── access and style ─────────────────────────────

    public function test_each_role_only_reaches_its_own_screens(): void
    {
        foreach (['courses.student.home', 'courses.student.calendar', 'courses.student.grades'] as $r) {
            $this->get(route($r))->assertRedirect();
            $this->actingAs($this->student())->get(route($r))->assertOk();
            $this->assertNotSame(200, $this->actingAs($this->tutor())->get(route($r))->getStatusCode(), $r);
            auth()->logout();
        }
        foreach (['courses.tutor.home', 'courses.tutor.gradebook', 'courses.tutor.question-bank'] as $r) {
            $this->get(route($r))->assertRedirect();
            $this->actingAs($this->tutor())->get(route($r))->assertOk();
            $this->assertNotSame(200, $this->actingAs($this->student())->get(route($r))->getStatusCode(), $r);
            auth()->logout();
        }
    }

    public function test_the_new_stylesheets_only_use_design_tokens(): void
    {
        $tokens = file_get_contents(public_path('css/panel.css')) . file_get_contents(public_path('css/typography.css'));
        foreach (['study.css', 'player.css'] as $file) {
            $css = preg_replace('~/\*.*?\*/~s', '', file_get_contents(public_path("css/{$file}")));
            $this->assertSame(substr_count($css, '{'), substr_count($css, '}'), $file);
            $this->assertDoesNotMatchRegularExpression('/#[0-9a-f]{3,8}\b/i', $css, "{$file}: colores solo por token");
            preg_match_all('/var\((--[a-z0-9-]+)/i', $css, $m);
            foreach (array_unique($m[1]) as $var) {
                $this->assertStringContainsString("{$var}:", $tokens . $css, "{$file} usa {$var} sin definir");
            }
        }
        $view = file_get_contents(base_path('Modules/Courses/resources/views/livewire/student/course-taking/course-taking.blade.php'));
        $this->assertStringNotContainsString('<style', $view, 'los estilos del aula viven en player.css');
    }

    /** An unregistered full-page component renders fine, but every click on it fails with a 500 in the browser (Livewire::test does not notice). */
    public function test_every_screen_can_be_found_again_after_a_click(): void
    {
        $registry = app(\Livewire\Mechanisms\ComponentRegistry::class);
        $screens = collect(\Illuminate\Support\Facades\Route::getRoutes())->map(fn ($r) => explode('@', (string) $r->getActionName())[0])
            ->filter(fn ($class) => is_subclass_of($class, \Livewire\Component::class))->unique();
        $this->assertGreaterThan(30, $screens->count());

        $lost = $screens->reject(function ($class) use ($registry) {
            try {
                return ltrim($registry->getClass($registry->getName($class)), '\\') === $class;
            } catch (\Livewire\Exceptions\ComponentNotFoundException) {
                return false;
            }
        });
        $this->assertSame([], $lost->values()->all(), 'Register these in their service provider.');
    }
}
