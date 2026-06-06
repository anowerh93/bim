<?php

namespace App\Models;

use Database\Factories\SubjectFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Subject extends Model
{
    /** @use HasFactory<SubjectFactory> */
    use HasFactory;

    protected $fillable = ['course_id', 'code', 'title', 'credit', 'marks', 'part', 'order'];

    protected function casts(): array
    {
        return [
            'credit' => 'decimal:1',
            'marks' => 'integer',
            'order' => 'integer',
        ];
    }

    /** @return BelongsTo<Course, $this> */
    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    /** @return HasMany<BatchSubject, $this> */
    public function batchSubjects(): HasMany
    {
        return $this->hasMany(BatchSubject::class);
    }
}
