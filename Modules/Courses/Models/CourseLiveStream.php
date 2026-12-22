<?php

namespace Modules\Courses\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Arr;

class CourseLiveStream extends Model
{
    use HasFactory;

    protected $table;

    public function __construct(array $attributes = [])
    {
        $this->table = (config('courses.db_prefix') ?? 'courses_') . 'course_live_streams';
        parent::__construct($attributes);
    }

    protected $fillable = [
        'course_id',
        'curriculum_id',
        'provider',
        'recording_url',
        'recording_curriculum_id',
        'title',
        'description',
        'meeting_link',
        'date_time',
        'duration_minutes',
        'status',
        'notify_hours_before',
        'reminded_at',
    ];

    protected $casts = [
        'reminded_at' => 'datetime',
    ];

    public const STATUS_SCHEDULED = 1;
    public const STATUS_COMPLETED = 2;
    public const STATUS_CANCELLED = 3;

    public const STATUSES = [
        'scheduled' => self::STATUS_SCHEDULED,
        'completed' => self::STATUS_COMPLETED,
        'cancelled' => self::STATUS_CANCELLED,
    ];

    /**
     * The column keeps the time as the instructor typed it, i.e. in the academy's timezone (not the server's). Reading it that way makes
     * "live now", reminders, the .ics file and every label agree on the real moment.
     */
    protected function dateTime(): Attribute
    {
        $tz = config('academy.timezone');

        return Attribute::make(
            get: fn ($value) => $value ? Carbon::parse($value, $tz) : null,
            set: fn ($value) => $value ? Carbon::parse($value, $tz)->setTimezone($tz)->format('Y-m-d H:i:s') : null,
        )->withoutObjectCaching();
    }

    /** "Now" for comparing against `date_time` in a query or a validation rule. */
    public static function clock(): Carbon
    {
        return now(config('academy.timezone'));
    }

    /**
     * Get the course that owns the live stream.
     *
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo
     */
    public function curriculum(): BelongsTo
    {
        return $this->belongsTo(Curriculum::class, 'curriculum_id');
    }

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class, 'course_id');
    }
}
