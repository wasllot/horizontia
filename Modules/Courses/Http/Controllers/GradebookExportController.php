<?php

namespace Modules\Courses\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Modules\Courses\Models\Course;
use Modules\Courses\Services\TeachingDesk;

class GradebookExportController extends Controller
{
    /** CSV of a course's grades, for its instructor. */
    public function csv(Request $request, Course $course)
    {
        abort_unless((int) $course->instructor_id === (int) $request->user()->id, 403);
        $book = (new TeachingDesk($request->user()))->gradebook($course);

        // Spreadsheet formulas typed by a student in their name must not run when the file is opened.
        $safe = fn ($v) => preg_match('/^[=+\-@\t\r]/', (string) $v) ? "'" . $v : (string) $v;

        return response()->streamDownload(function () use ($book, $safe) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");   // BOM so Excel reads the accents
            fputcsv($out, array_map($safe, ['Alumno', 'Avance (%)', ...$book['quizzes']->pluck('lesson.title')->all(), 'Promedio']));
            foreach ($book['rows'] as $row) {
                fputcsv($out, array_map($safe, [$row->student->name, $row->student->progress, ...$row->cells->pluck('score')->all(), $row->average]));
            }
            fclose($out);
        }, 'calificaciones-' . $course->slug . '.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
