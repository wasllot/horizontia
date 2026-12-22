<?php

namespace Modules\Courses\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ScormProgress extends Model
{
    protected $table;

    public function __construct(array $attributes = [])
    {
        parent::__construct($attributes);
        $this->table = (config('courses.db_prefix') ?? 'courses_') . 'scorm_progresses';
    }

    protected $fillable = [
        'user_id',
        'curriculum_id',
        'lesson_status',
        'score_raw',
        'session_time',
        'suspend_data',
        'lesson_location',
    ];

    /** What a package reports when the learner is through with it ("failed" and "incomplete" leave the lesson open). */
    public const DONE = ['passed', 'completed'];

    public static function isDone(int $userId, int $curriculumId): bool
    {
        return static::where('user_id', $userId)->where('curriculum_id', $curriculumId)->whereIn('lesson_status', self::DONE)->exists();
    }

    /**
     * Get the user that owns the progress.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get the curriculum that this progress belongs to.
     */
    public function curriculum(): BelongsTo
    {
        return $this->belongsTo(Curriculum::class);
    }
}
