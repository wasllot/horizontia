<?php

namespace Modules\Courses\Models;

use Illuminate\Database\Eloquent\Model;

/** A reusable quiz question owned by an instructor. Quizzes copy it, so editing the bank never changes a published quiz. */
class QuestionBankItem extends Model
{
    protected $fillable = ['user_id', 'topic', 'type', 'text', 'options', 'correct', 'explanation'];

    protected $casts = ['options' => 'array', 'correct' => 'json'];

    public function __construct(array $attributes = [])
    {
        $this->table = (config('courses.db_prefix') ?? 'courses_') . 'question_bank';
        parent::__construct($attributes);
    }

    /** The shape QuizService and the quiz builder use. */
    public function toQuestion(): array
    {
        return ['type' => $this->type, 'text' => $this->text, 'options' => $this->options, 'correct' => $this->correct, 'explanation' => (string) $this->explanation];
    }
}
