<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Study tools: lesson deadlines, days studied (weekly goal), and the instructor's reusable question bank. */
return new class extends Migration {
    public function up(): void
    {
        $prefix = config('courses.db_prefix') ?? 'courses_';

        if (!Schema::hasColumn($prefix . 'curriculums', 'due_at')) {
            Schema::table($prefix . 'curriculums', function (Blueprint $t) {
                $t->dateTime('due_at')->nullable();                 // same date for everyone (UTC)
                $t->unsignedSmallInteger('due_days')->nullable();   // or N days after each student enrols
            });
        }

        if (!Schema::hasColumn('users', 'study_goal_days')) {
            Schema::table('users', fn (Blueprint $t) => $t->unsignedTinyInteger('study_goal_days')->nullable());
        }

        if (!Schema::hasTable($prefix . 'study_days')) {
            Schema::create($prefix . 'study_days', function (Blueprint $t) {
                $t->id();
                $t->unsignedBigInteger('user_id');
                $t->date('day');   // in the academy's timezone
                $t->unique(['user_id', 'day'], 'study_days_user_day_unique');
            });
            // What we already know: the last day each lesson was watched.
            DB::statement("INSERT IGNORE INTO {$prefix}study_days (user_id, day) SELECT DISTINCT user_id, DATE(updated_at) FROM {$prefix}watchtimes WHERE duration > 0 AND updated_at IS NOT NULL");
        }

        if (!Schema::hasTable($prefix . 'question_bank')) {
            Schema::create($prefix . 'question_bank', function (Blueprint $t) {
                $t->id();
                $t->unsignedBigInteger('user_id')->index();
                $t->string('topic', 80)->nullable();
                $t->string('type', 20);
                $t->string('text', 500);
                $t->json('options');
                $t->json('correct');
                $t->string('explanation', 500)->nullable();
                $t->timestamps();
            });
        }
    }

    public function down(): void
    {
        $prefix = config('courses.db_prefix') ?? 'courses_';
        Schema::dropIfExists($prefix . 'question_bank');
        Schema::dropIfExists($prefix . 'study_days');
        if (Schema::hasColumn('users', 'study_goal_days')) {
            Schema::table('users', fn (Blueprint $t) => $t->dropColumn('study_goal_days'));
        }
        if (Schema::hasColumn($prefix . 'curriculums', 'due_at')) {
            Schema::table($prefix . 'curriculums', fn (Blueprint $t) => $t->dropColumn(['due_at', 'due_days']));
        }
    }
};
