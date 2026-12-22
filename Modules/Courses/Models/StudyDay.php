<?php

namespace Modules\Courses\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

/** One row per student and day with study activity. It feeds the weekly goal; lessons only keep their last date. */
class StudyDay extends Model
{
    public $timestamps = false;

    protected $fillable = ['user_id', 'day'];

    public function __construct(array $attributes = [])
    {
        $this->table = (config('courses.db_prefix') ?? 'courses_') . 'study_days';
        parent::__construct($attributes);
    }

    /** Only counts what the student does: an instructor grading or a background job must not mark a day as studied. */
    public static function touchFor(int $userId): void
    {
        if ((int) Auth::id() === $userId) {
            static::query()->insertOrIgnore(['user_id' => $userId, 'day' => now(config('academy.timezone'))->toDateString()]);
        }
    }
}
