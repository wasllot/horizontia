// Borra SOLO el curso de ejemplo de los videos («Astronomía para principiantes» de la instructora de demostración) para poder grabarlo otra vez.
$p = 'courses_'; $ids = DB::table($p.'courses')->where('title', 'Astronomía para principiantes')->where('instructor_id', App\Models\User::where('email', 'instructora@horizontia.test')->value('id'))->pluck('id');
foreach ($ids as $id) { $sec = DB::table($p.'sections')->where('course_id', $id)->pluck('id'); $les = Modules\Courses\Models\Curriculum::whereIn('section_id', $sec)->get();
  foreach ($les as $l) { (new Modules\Courses\Services\Lessons\LessonSaver())->discard($l); }
  DB::table($p.'scorm_progresses')->whereIn('curriculum_id', $les->pluck('id'))->delete(); DB::table($p.'watchtimes')->where('course_id', $id)->delete(); DB::table($p.'enrollments')->where('course_id', $id)->delete();
  DB::table($p.'curriculums')->whereIn('section_id', $sec)->delete(); DB::table($p.'sections')->where('course_id', $id)->delete();
  foreach (DB::select("select TABLE_NAME t, COLUMN_NAME c from information_schema.KEY_COLUMN_USAGE where TABLE_SCHEMA = database() and REFERENCED_TABLE_NAME = 'courses_courses'") as $k) { DB::table($k->t)->where($k->c, $id)->delete(); }
  DB::table($p.'courses')->where('id', $id)->delete(); echo "borrado $id\n"; }
