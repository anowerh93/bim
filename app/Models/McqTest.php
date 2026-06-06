<?php

namespace App\Models;

use App\Contracts\HasOwningOffering;
use Database\Factories\McqTestFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class McqTest extends Model implements HasOwningOffering
{
    /** @use HasFactory<McqTestFactory> */
    use HasFactory;

    protected $fillable = [
        'batch_subject_id', 'created_by', 'title', 'instructions', 'total_marks',
        'duration_minutes', 'available_from', 'available_to', 'is_published', 'answers_released_at',
    ];

    protected function casts(): array
    {
        return [
            'available_from' => 'datetime',
            'available_to' => 'datetime',
            'is_published' => 'boolean',
            'answers_released_at' => 'datetime',
            'total_marks' => 'integer',
            'duration_minutes' => 'integer',
        ];
    }

    /** @return BelongsTo<BatchSubject, $this> */
    public function batchSubject(): BelongsTo
    {
        return $this->belongsTo(BatchSubject::class);
    }

    /** @return BelongsTo<User, $this> */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /** @return HasMany<McqQuestion, $this> */
    public function questions(): HasMany
    {
        return $this->hasMany(McqQuestion::class)->orderBy('order');
    }

    /** @return HasMany<McqAttempt, $this> */
    public function attempts(): HasMany
    {
        return $this->hasMany(McqAttempt::class);
    }

    public function isAvailableNow(): bool
    {
        $now = now();

        return $this->is_published
            && $now->greaterThanOrEqualTo($this->available_from)
            && $now->lessThanOrEqualTo($this->available_to);
    }

    public function hasClosed(): bool
    {
        return now()->greaterThan($this->available_to);
    }

    /**
     * 'upcoming' (not open yet), 'open' (within window), or 'closed'.
     */
    public function availabilityStatus(): string
    {
        if (now()->lessThan($this->available_from)) {
            return 'upcoming';
        }

        return $this->hasClosed() ? 'closed' : 'open';
    }

    public function answersReleased(): bool
    {
        return $this->answers_released_at !== null && $this->hasClosed();
    }

    public function owningOffering(): ?BatchSubject
    {
        return $this->batchSubject;
    }
}
