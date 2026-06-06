<?php

namespace App\Models;

use App\Enums\BatchStatus;
use App\Enums\Shift;
use Database\Factories\BatchFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Batch extends Model
{
    /** @use HasFactory<BatchFactory> */
    use HasFactory;

    protected $fillable = [
        'course_id', 'campus_id', 'name', 'session', 'shift', 'start_date', 'end_date', 'status',
    ];

    protected function casts(): array
    {
        return [
            'shift' => Shift::class,
            'status' => BatchStatus::class,
            'start_date' => 'date',
            'end_date' => 'date',
        ];
    }

    /** @return BelongsTo<Course, $this> */
    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    /** @return BelongsTo<Campus, $this> */
    public function campus(): BelongsTo
    {
        return $this->belongsTo(Campus::class);
    }

    /** @return HasMany<Enrollment, $this> */
    public function enrollments(): HasMany
    {
        return $this->hasMany(Enrollment::class);
    }

    /** @return HasMany<BatchSubject, $this> */
    public function batchSubjects(): HasMany
    {
        return $this->hasMany(BatchSubject::class);
    }
}
