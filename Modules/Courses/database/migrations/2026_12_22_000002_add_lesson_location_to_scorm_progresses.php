<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** The page of the package where the learner left (cmi.core.lesson_location / cmi.location), so it can offer to resume there. */
return new class extends Migration {
    public function up(): void
    {
        $table = (config('courses.db_prefix') ?? 'courses_') . 'scorm_progresses';
        if (!Schema::hasColumn($table, 'lesson_location')) {
            Schema::table($table, fn (Blueprint $t) => $t->string('lesson_location', 1000)->nullable());
        }
    }

    public function down(): void
    {
        $table = (config('courses.db_prefix') ?? 'courses_') . 'scorm_progresses';
        if (Schema::hasColumn($table, 'lesson_location')) {
            Schema::table($table, fn (Blueprint $t) => $t->dropColumn('lesson_location'));
        }
    }
};
