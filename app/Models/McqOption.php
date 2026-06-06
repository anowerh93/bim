<?php

namespace App\Models;

use Database\Factories\McqOptionFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class McqOption extends Model
{
    /** @use HasFactory<McqOptionFactory> */
    use HasFactory;

    protected $fillable = ['mcq_question_id', 'option_text', 'is_correct', 'order'];

    protected function casts(): array
    {
        return ['is_correct' => 'boolean', 'order' => 'integer'];
    }

    /** @return BelongsTo<McqQuestion, $this> */
    public function question(): BelongsTo
    {
        return $this->belongsTo(McqQuestion::class, 'mcq_question_id');
    }
}
