// Lo que haría la administración: aprueba el curso de ejemplo e inscribe al alumno de demostración, sin avance.
$c = Modules\Courses\Models\Course::withoutGlobalScopes()->where('title', 'Astronomía para principiantes')->latest('id')->first(); $a = App\Models\User::where('email', 'alumno.pagado@horizontia.test')->value('id');
DB::table('courses_courses')->where('id', $c->id)->update(['status' => Modules\Courses\Models\Course::STATUSES['active']]);
Modules\Courses\Models\Enrollment::firstOrCreate(['student_id' => $a, 'course_id' => $c->id], ['tutor_id' => $c->instructor_id, 'course_price' => 499, 'course_discount' => 0, 'status' => 'active']);
$l = DB::table('courses_curriculums as x')->join('courses_sections as s', 's.id', '=', 'x.section_id')->where('s.course_id', $c->id)->pluck('x.id');
DB::table('courses_scorm_progresses')->where('user_id', $a)->whereIn('curriculum_id', $l)->delete(); DB::table('courses_watchtimes')->where('user_id', $a)->where('course_id', $c->id)->delete(); echo "listo {$c->id} {$c->slug}\n";
