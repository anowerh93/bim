<?php

namespace App\Models;

use Database\Factories\McqAnswerFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class McqAnswer extends Model
{
    /** @use HasFactory<McqAnswerFactory> */
    use HasFactory;

    protected $fillable = ['mcq_attempt_id', 'mcq_question_id', 'mcq_option_id', 'is_correct'];

    protected function casts(): array
    {
        return ['is_correct' => 'boolean'];
    }

    /** @return BelongsTo<McqAttempt, $this> */
    public function attempt(): BelongsTo
    {
        return $this->belongsTo(McqAttempt::class, 'mcq_attempt_id');
    }

    /** @return BelongsTo<McqQuestion, $this> */
    public function question(): BelongsTo
    {
        return $this->belongsTo(McqQuestion::class, 'mcq_question_id');
    }

    /** @return BelongsTo<McqOption, $this> */
    public function option(): BelongsTo
    {
        return $this->belongsTo(McqOption::class, 'mcq_option_id');
    }
}
