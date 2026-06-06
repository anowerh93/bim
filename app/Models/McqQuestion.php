<?php

namespace App\Models;

use Database\Factories\McqQuestionFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class McqQuestion extends Model
{
    /** @use HasFactory<McqQuestionFactory> */
    use HasFactory;

    protected $fillable = ['mcq_test_id', 'question_text', 'marks', 'order'];

    protected function casts(): array
    {
        return ['marks' => 'integer', 'order' => 'integer'];
    }

    /** @return BelongsTo<McqTest, $this> */
    public function test(): BelongsTo
    {
        return $this->belongsTo(McqTest::class, 'mcq_test_id');
    }

    /** @return HasMany<McqOption, $this> */
    public function options(): HasMany
    {
        return $this->hasMany(McqOption::class)->orderBy('order');
    }

    /** @return HasMany<McqOption, $this> */
    public function correctOptions(): HasMany
    {
        return $this->options()->where('is_correct', true);
    }
}
