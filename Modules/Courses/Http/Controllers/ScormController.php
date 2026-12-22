<?php

namespace Modules\Courses\Http\Controllers;

use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
use Modules\Courses\Models\Curriculum;
use Modules\Courses\Models\ScormProgress;
use Modules\Courses\Services\CourseAccessService;
use Modules\Courses\Services\CurriculumService;

/** Where a SCORM package (1.2 or 2004, see public/js/scorm-api-wrapper.js) reads and leaves the learner's progress. */
class ScormController extends Controller
{
    private const STATUSES = ['passed', 'completed', 'failed', 'incomplete', 'browsed', 'not attempted'];

    /** LMSCommit / Commit: stores the state and, when the package says the lesson is over, credits it to the course progress. */
    public function saveProgress(Request $request, $curriculumId): JsonResponse
    {
        /** @var User $user */
        $user = Auth::user();
        $lesson = $this->lesson($user, (int) $curriculumId);
        $cmi = (array) $request->input('cmi', []);

        $progress = ScormProgress::firstOrNew(['user_id' => $user->id, 'curriculum_id' => $lesson->id]);
        $wasDone = in_array($progress->lesson_status, ScormProgress::DONE, true);

        $status = $cmi['core']['lesson_status'] ?? null;
        // Opening a finished lesson again (packages start by reporting "incomplete") does not take the credit away.
        if (in_array($status, self::STATUSES, true) && !($wasDone && !in_array($status, ScormProgress::DONE, true))) {
            $progress->lesson_status = $status;
        }
        if (is_numeric($cmi['core']['score']['raw'] ?? null)) {
            $progress->score_raw = (int) round((float) $cmi['core']['score']['raw']);
        }
        if (is_string($cmi['core']['session_time'] ?? null)) {
            $progress->session_time = mb_substr($cmi['core']['session_time'], 0, 255);
        }
        if (is_string($cmi['suspend_data'] ?? null)) {
            $progress->suspend_data = $cmi['suspend_data'];
        }
        // The column arrives with migration 2026_12_22_000002: until it is imported, the rest of the progress is saved all the same.
        if (is_string($cmi['core']['lesson_location'] ?? null) && Schema::hasColumn($progress->getTable(), 'lesson_location')) {
            $progress->lesson_location = mb_substr($cmi['core']['lesson_location'], 0, 1000);
        }
        $progress->save();

        $done = in_array($progress->lesson_status, ScormProgress::DONE, true);
        if ($done && $user->role === 'student' && app(CourseAccessService::class)->canAccessCourse($user, $lesson->section->course)) {
            (new CurriculumService())->completeLesson($user, $lesson);
        }

        return response()->json(['success' => true, 'completed' => $done]);
    }

    /** LMSInitialize / Initialize: what the learner had when they left. */
    public function getProgress($curriculumId): JsonResponse
    {
        /** @var User $user */
        $user = Auth::user();
        $lesson = $this->lesson($user, (int) $curriculumId);
        $progress = ScormProgress::where('user_id', $user->id)->where('curriculum_id', $lesson->id)->first();
        if (!$progress) {
            return response()->json(['success' => false, 'message' => 'No progress found']);
        }

        return response()->json(['success' => true, 'cmi' => [
            'core' => ['lesson_status' => $progress->lesson_status, 'score' => ['raw' => $progress->score_raw], 'lesson_location' => $progress->lesson_location],
            'suspend_data' => $progress->suspend_data,
        ]]);
    }

    /** Only someone who may open the lesson can read or write its progress. */
    private function lesson(User $user, int $id): Curriculum
    {
        $lesson = Curriculum::with('section.course')->where('type', 'scorm')->findOrFail($id);
        abort_unless(app(CourseAccessService::class)->canViewCurriculum($user, $lesson), 403);

        return $lesson;
    }
}
