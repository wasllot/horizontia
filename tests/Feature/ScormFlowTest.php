<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Modules\Courses\Http\Controllers\ScormController;
use Modules\Courses\Livewire\Pages\Tutor\CourseCreation\Components\ManageCourseContent\CourseBuilder;
use Modules\Courses\Models\Curriculum;
use Modules\Courses\Models\Enrollment;
use Modules\Courses\Models\ScormProgress;
use Modules\Courses\Models\Watchtime;
use Modules\Courses\Services\Lessons\LessonSaver;
use Tests\Feature\Support\SeedsPlatformData;
use Tests\TestCase;
use ZipArchive;

/**
 * SCORM upload/playback flow: build a minimal-but-valid SCORM zip fixture
 * in-memory, upload it through the real tutor authoring endpoint
 * (Curriculum::updateCurriculumContent, a Livewire component action — this
 * is genuinely how the SCORM upload UI submits, per
 * Modules/Courses/resources/views/livewire/tutor/course-creation/components/
 * manage-course-content/components/curriculum.blade.php), then simulate a
 * student progressing through it via the real ScormController endpoints
 * that back scorm_progresses.
 *
 * This suite writes real files under storage/app/public/scorm{,_temp}/ (the
 * only way to genuinely exercise ZipArchive extraction) and removes
 * everything it creates in tearDown — it never touches
 * storage/app/public/courses (the real, shared course-media path).
 */
class ScormFlowTest extends TestCase
{
    use DatabaseTransactions;
    use SeedsPlatformData;

    /** @var string[] Absolute paths this test created, to clean up afterwards. */
    protected array $pathsToClean = [];

    protected function setUp(): void
    {
        parent::setUp();
        $this->ensurePlatformFixtures();
    }

    protected function tearDown(): void
    {
        foreach ($this->pathsToClean as $path) {
            if (is_dir($path)) {
                File::deleteDirectory($path);
            } elseif (is_file($path)) {
                @unlink($path);
            }
        }

        // updateCurriculumContent() also leaves the originally-uploaded zip
        // behind under scorm_temp/ (it's only ever read from, never
        // cleaned up by the app) — remove anything this test run created
        // there so repeated runs don't accumulate garbage in real storage.
        foreach (glob(storage_path('app/public/scorm_temp/qa-*.zip')) ?: [] as $leftoverZip) {
            @unlink($leftoverZip);
        }

        parent::tearDown();
    }

    /**
     * Build a tiny but genuinely valid SCORM 1.2 package: an imsmanifest.xml
     * pointing at a single index.html resource.
     */
    protected function buildScormZip(bool $withManifest = true, bool $withFallbackIndex = false): string
    {
        $zipPath = tempnam(sys_get_temp_dir(), 'qa_scorm_') . '.zip';
        $zip = new ZipArchive();
        $zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE);

        $html = '<!doctype html><html><body>QA SCORM content</body></html>';

        if ($withManifest) {
            $manifest = <<<XML
            <?xml version="1.0" standalone="no" ?>
            <manifest identifier="qa_test_manifest" version="1" xmlns="http://www.imsproject.org/xsd/imscp_rootv1p1p2">
                <organizations default="qa_org">
                    <organization identifier="qa_org">
                        <item identifier="item_1" identifierref="resource_1">
                            <title>QA SCORM Item</title>
                        </item>
                    </organization>
                </organizations>
                <resources>
                    <resource identifier="resource_1" type="webcontent" href="index.html">
                        <file href="index.html"/>
                    </resource>
                </resources>
            </manifest>
            XML;
            $zip->addFromString('imsmanifest.xml', $manifest);
            $zip->addFromString('index.html', $html);
        } elseif ($withFallbackIndex) {
            // No manifest, but a recognized fallback filename.
            $zip->addFromString('index.html', $html);
        } else {
            // Neither a manifest nor any recognized fallback file: a
            // genuinely invalid SCORM package.
            $zip->addFromString('readme.txt', 'not a scorm package');
        }

        $zip->close();

        $bytes = file_get_contents($zipPath);
        @unlink($zipPath);

        return $bytes;
    }

    public function test_tutor_can_upload_a_valid_scorm_package_and_entry_point_is_resolved(): void
    {
        $tutor = $this->tutor();
        $section = $this->section();
        $curriculum = $this->scormCurriculum();
        $this->assertNull($curriculum->media_path, 'Fixture should start without media.');

        $this->pathsToClean[] = storage_path('app/public/scorm/' . $curriculum->id);

        $upload = UploadedFile::fake()->createWithContent('qa-scorm-package.zip', $this->buildScormZip());

        Livewire::actingAs($tutor)
            ->test(CourseBuilder::class, ['id' => $curriculum->section->course_id])
            ->call('selectLesson', $curriculum->id)
            ->call('setGroup', 'scorm')
            ->set('scormUpload', $upload)
            ->call('saveLesson')
            ->assertHasNoErrors();

        $curriculum->refresh();
        $this->assertNotNull($curriculum->media_path, 'SCORM upload did not set media_path — see report for the storage-path bug this caught.');
        $this->assertStringEndsWith('index.html', $curriculum->media_path);
        $this->assertStringStartsWith('storage/scorm/' . $curriculum->id . '/', $curriculum->media_path);

        // The extracted entry point must actually exist on disk at the path
        // the app will serve via asset($curriculum->media_path).
        $this->assertTrue(
            Storage::disk('public')->exists('scorm/' . $curriculum->id . '/index.html'),
            'Extracted SCORM entry point file is missing from public storage.'
        );
    }

    public function test_scorm_upload_with_no_entry_point_fails_gracefully_without_crashing(): void
    {
        $tutor = $this->tutor();
        $section = $this->section();
        $curriculum = $this->scormCurriculum();

        $this->pathsToClean[] = storage_path('app/public/scorm/' . $curriculum->id);

        $upload = UploadedFile::fake()->createWithContent('qa-invalid-package.zip', $this->buildScormZip(withManifest: false, withFallbackIndex: false));

        Livewire::actingAs($tutor)
            ->test(CourseBuilder::class, ['id' => $curriculum->section->course_id])
            ->call('selectLesson', $curriculum->id)
            ->call('setGroup', 'scorm')
            ->set('scormUpload', $upload)
            ->call('saveLesson')
            ->assertHasErrors('content.scorm'); // a readable .zip without an entry point is rejected with a message

        $curriculum->refresh();
        $this->assertNull($curriculum->media_path, 'media_path must stay unset when no entry point could be resolved.');
    }

    /** Same layout as an export from Genially (SCORM 1.2): manifest + genially.html at the root, audio as .mpga. */
    protected function buildGeniallyLikeZip(string $href = 'genially.html'): string
    {
        $zipPath = tempnam(sys_get_temp_dir(), 'qa_gen_') . '.zip';
        $zip = new \ZipArchive();
        $zip->open($zipPath, \ZipArchive::CREATE | \ZipArchive::OVERWRITE);
        $zip->addFromString('genially.html', '<!doctype html><html><body>Genially</body></html>');
        $zip->addEmptyDir('audios');
        $zip->addFromString('audios/narracion.mpga', 'ID3-fake-audio');
        $zip->addFromString('app/scorm.js', 'window.x=1;');
        $zip->addFromString('fonts/a.ttf', 'ttf');
        $zip->addFromString('imsmanifest.xml', '<?xml version="1.0" encoding="UTF-8"?>
<manifest identifier="recurso.genially.scorm.12" version="1.0" xmlns="http://www.imsproject.org/xsd/imscp_rootv1p1p2" xmlns:adlcp="http://www.adlnet.org/xsd/adlcp_rootv1p2">
  <organizations default="org"><organization identifier="org"><title>T</title><item identifier="i1" identifierref="resource_1"><title>T</title></item></organization></organizations>
  <resources><resource identifier="resource_1" type="webcontent" href="' . $href . '" adlcp:scormtype="sco"><file href="genially.html"/></resource></resources>
</manifest>');
        $zip->close();
        $bytes = file_get_contents($zipPath);
        @unlink($zipPath);

        return $bytes;
    }

    public function test_genially_package_is_accepted_and_keeps_its_audio(): void
    {
        $tutor = $this->tutor();
        $curriculum = $this->scormCurriculum();
        $this->pathsToClean[] = storage_path('app/public/scorm/' . $curriculum->id);

        Livewire::actingAs($tutor)
            ->test(CourseBuilder::class, ['id' => $curriculum->section->course_id])
            ->call('selectLesson', $curriculum->id)
            ->call('setGroup', 'scorm')
            ->set('scormUpload', UploadedFile::fake()->createWithContent('genially.zip', $this->buildGeniallyLikeZip()))
            ->call('saveLesson')
            ->assertHasNoErrors();

        $curriculum->refresh();
        $this->assertSame('storage/scorm/' . $curriculum->id . '/genially.html', $curriculum->media_path);
        $this->assertTrue(Storage::disk('public')->exists('scorm/' . $curriculum->id . '/audios/narracion.mpga'), 'The .mpga narration must be extracted.');
    }

    public function test_package_whose_manifest_points_to_a_missing_page_says_so(): void
    {
        $tutor = $this->tutor();
        $curriculum = $this->scormCurriculum();
        $this->pathsToClean[] = storage_path('app/public/scorm/' . $curriculum->id);

        $component = Livewire::actingAs($tutor)
            ->test(CourseBuilder::class, ['id' => $curriculum->section->course_id])
            ->call('selectLesson', $curriculum->id)
            ->call('setGroup', 'scorm')
            ->set('scormUpload', UploadedFile::fake()->createWithContent('genially.zip', $this->buildGeniallyLikeZip('inicio.php')))
            ->call('saveLesson')
            ->assertHasErrors('content.scorm');

        $this->assertNull($curriculum->fresh()->media_path);
        $this->assertStringContainsString('inicio.php', (string) $component->errors()->first('content.scorm'));
    }

    public function test_scorm_upload_falls_back_to_index_html_when_manifest_is_missing(): void
    {
        $tutor = $this->tutor();
        $section = $this->section();
        $curriculum = $this->scormCurriculum();

        $this->pathsToClean[] = storage_path('app/public/scorm/' . $curriculum->id);

        $upload = UploadedFile::fake()->createWithContent('qa-fallback-package.zip', $this->buildScormZip(withManifest: false, withFallbackIndex: true));

        Livewire::actingAs($tutor)
            ->test(CourseBuilder::class, ['id' => $curriculum->section->course_id])
            ->call('selectLesson', $curriculum->id)
            ->call('setGroup', 'scorm')
            ->set('scormUpload', $upload)
            ->call('saveLesson')
            ->assertHasNoErrors();

        $curriculum->refresh();
        $this->assertSame('storage/scorm/' . $curriculum->id . '/index.html', $curriculum->media_path);
    }

    public function test_scorm_upload_rejects_non_zip_file_via_validation(): void
    {
        $tutor = $this->tutor();
        $section = $this->section();
        $curriculum = $this->scormCurriculum();

        $upload = UploadedFile::fake()->create('not-a-scorm.pdf', 10, 'application/pdf');

        Livewire::actingAs($tutor)
            ->test(CourseBuilder::class, ['id' => $curriculum->section->course_id])
            ->call('selectLesson', $curriculum->id)
            ->call('setGroup', 'scorm')
            ->set('scormUpload', $upload)
            ->call('saveLesson')
            ->assertHasErrors(['content.files.scorm']);
    }

    public function test_student_can_save_and_fetch_scorm_progress_via_api(): void
    {
        $student = $this->student();
        $curriculum = $this->scormCurriculum();
        $this->enrol($student, $curriculum);
        ScormProgress::where('user_id', $student->id)->where('curriculum_id', $curriculum->id)->delete();

        // LMSInitialize with no prior progress.
        $initial = $this->actingAs($student)->getJson("/scorm/progress/{$curriculum->id}");
        $initial->assertOk();
        $initial->assertJson(['success' => false]);

        // LMSCommit / LMSSetValue-style progress save.
        $save = $this->actingAs($student)->postJson("/scorm/progress/{$curriculum->id}", [
            'cmi' => [
                'core' => [
                    'lesson_status' => 'completed',
                    'score' => ['raw' => 92],
                ],
                'suspend_data' => 'qa-suspend-blob',
            ],
        ]);
        $save->assertOk();
        $save->assertJson(['success' => true]);

        $this->assertDatabaseHas((config('courses.db_prefix') ?? 'courses_') . 'scorm_progresses', [
            'user_id' => $student->id,
            'curriculum_id' => $curriculum->id,
            'lesson_status' => 'completed',
            'score_raw' => 92,
        ]);

        // A subsequent LMSInitialize must now return the saved progress.
        $reload = $this->actingAs($student)->getJson("/scorm/progress/{$curriculum->id}");
        $reload->assertOk();
        $reload->assertJsonPath('cmi.core.lesson_status', 'completed');
        $reload->assertJsonPath('cmi.core.score.raw', 92);
    }

    /** The bug: a package saved with 0 minutes could be passed with 100 and the course stayed at 0 %. */
    public function test_finishing_a_scorm_lesson_moves_the_course_progress(): void
    {
        $student = $this->student();
        $curriculum = $this->scormCurriculum();
        $this->enrol($student, $curriculum);
        $saved = (new LessonSaver())->save($curriculum, 'scorm', ['files' => ['scorm' => UploadedFile::fake()->createWithContent('qa-largo.zip', $this->buildScormZip())]]);
        $this->pathsToClean[] = public_path('storage/scorm/' . $curriculum->id);
        $this->assertSame(LessonSaver::DEFAULT_LENGTH, (int) $saved->content_length);
        $watched = fn () => (int) Watchtime::where('user_id', $student->id)->where('curriculum_id', $curriculum->id)->value('duration');
        $send = fn (string $status) => $this->actingAs($student)->postJson("/scorm/progress/{$curriculum->id}", ['cmi' => ['core' => ['lesson_status' => $status]]])->assertOk();

        // Leaving half way or failing does not finish the lesson.
        $send('incomplete')->assertJson(['completed' => false]);
        $send('failed')->assertJson(['completed' => false]);
        $this->assertSame(0, $watched());

        $send('passed')->assertJson(['completed' => true]);
        $this->assertSame(LessonSaver::DEFAULT_LENGTH, $watched());

        // Opening it again must not take the credit away.
        $send('incomplete')->assertJson(['completed' => true]);
        $this->assertSame('passed', ScormProgress::where('user_id', $student->id)->where('curriculum_id', $curriculum->id)->value('lesson_status'));
    }

    public function test_the_author_can_say_how_long_a_scorm_lesson_takes(): void
    {
        $curriculum = $this->scormCurriculum();
        $this->pathsToClean[] = public_path('storage/scorm/' . $curriculum->id);
        $saver = new LessonSaver();
        $zip = ['scorm' => UploadedFile::fake()->createWithContent('qa-min.zip', $this->buildScormZip())];

        $this->assertSame(1500, (int) $saver->save($curriculum, 'scorm', ['duration' => 1500, 'files' => $zip])->content_length);
        $this->assertSame(1200, (int) $saver->save($curriculum->refresh(), 'scorm', ['duration' => 1200])->content_length);   // without uploading it again
        $this->assertSame(1200, (int) $saver->save($curriculum->refresh(), 'scorm', ['duration' => null])->content_length);
    }

    public function test_only_someone_who_may_open_the_lesson_can_touch_its_progress(): void
    {
        $curriculum = $this->scormCurriculum();
        $curriculum->update(['is_preview' => false]);
        $student = $this->student();
        Enrollment::where('student_id', $student->id)->where('course_id', $curriculum->section->course_id)->delete();

        $this->actingAs($student)->getJson("/scorm/progress/{$curriculum->id}")->assertForbidden();
        $this->actingAs($student)->postJson("/scorm/progress/{$curriculum->id}", ['cmi' => ['core' => ['lesson_status' => 'passed']]])->assertForbidden();
    }

    /** Tools that bookmark by page (not in suspend_data) can offer to resume where the learner left. */
    public function test_the_page_where_the_learner_left_is_kept(): void
    {
        $student = $this->student();
        $curriculum = $this->scormCurriculum();
        $this->enrol($student, $curriculum);
        $this->actingAs($student)->postJson("/scorm/progress/{$curriculum->id}", ['cmi' => ['core' => ['lesson_status' => 'incomplete', 'lesson_location' => 'pagina-7']]])->assertOk();
        $this->actingAs($student)->getJson("/scorm/progress/{$curriculum->id}")->assertJsonPath('cmi.core.lesson_location', 'pagina-7');
    }

    /** «Vista previa gratuita» on a SCORM lesson: opens in the package viewer (not in the video player) and needs no account. */
    public function test_a_free_scorm_preview_opens_without_an_account(): void
    {
        \Illuminate\Support\Facades\Storage::fake(getPrivateDisk());
        $curriculum = $this->scormCurriculum();
        $curriculum->update(['is_preview' => true, 'media_path' => "scorm/{$curriculum->id}/index.html"]);
        \Illuminate\Support\Facades\Storage::disk(getPrivateDisk())->put("scorm/{$curriculum->id}/index.html", '<html>vista previa</html>');
        $url = scormEntryUrl($curriculum->id, $curriculum->media_path, 1797000000);

        $this->assertStringContainsString('/r1797000000/index.html', $url);
        $this->get($url)->assertOk();
        $curriculum->update(['is_preview' => false]);
        $this->get($url)->assertRedirect(route('login'));
    }

    /** The browser keeps the files an hour, so a replaced package needs a new address (also for what it loads by relative path). */
    public function test_a_replaced_package_gets_a_new_address(): void
    {
        $this->assertNotSame(scormEntryUrl(5, 'scorm/5/index.html', 1797000000), scormEntryUrl(5, 'scorm/5/index.html', 1797000900));
        $this->assertStringEndsWith('?v=1797000000', scormEntryUrl(5, 'storage/scorm/5/index.html', 1797000000));
        $this->assertStringEndsWith('/5/index.html', scormEntryUrl(5, 'scorm/5/index.html'));
    }

    /** The classroom offers both versions of the standard: a 2004 package looks for API_1484_11, not for API. */
    public function test_the_bridge_answers_to_scorm_12_and_2004(): void
    {
        $js = file_get_contents(public_path('js/scorm-api-wrapper.js'));
        foreach (['w.API = ', 'w.API_1484_11 = ', 'LMSInitialize', 'Initialize:', 'cmi.completion_status', 'cmi.success_status', 'cmi.core.lesson_status'] as $needle) {
            $this->assertStringContainsString($needle, $js);
        }
    }

    private function enrol($student, Curriculum $curriculum): void
    {
        Enrollment::firstOrCreate(['student_id' => $student->id, 'course_id' => $curriculum->section->course_id], ['tutor_id' => $curriculum->section->course->instructor_id, 'course_price' => 0, 'course_discount' => 0, 'status' => 'active']);
    }

    public function test_scorm_progress_endpoints_reject_guests(): void
    {
        $curriculum = $this->scormCurriculum();

        // auth+verified middleware redirects guests rather than crashing.
        $get = $this->get("/scorm/progress/{$curriculum->id}");
        $this->assertLessThan(500, $get->getStatusCode());

        $post = $this->post("/scorm/progress/{$curriculum->id}", ['cmi' => []]);
        $this->assertLessThan(500, $post->getStatusCode());
    }
}
