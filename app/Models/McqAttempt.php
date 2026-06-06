<?php

namespace App\Models;

use Database\Factories\McqAttemptFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class McqAttempt extends Model
{
    /** @use HasFactory<McqAttemptFactory> */
    use HasFactory, SoftDeletes;

    protected $fillable = ['mcq_test_id', 'user_id', 'started_at', 'submitted_at', 'score'];

    protected function casts(): array
    {
        return [
            'started_at' => 'datetime',
            'submitted_at' => 'datetime',
            'score' => 'integer',
        ];
    }

    /** @return BelongsTo<McqTest, $this> */
    public function test(): BelongsTo
    {
        return $this->belongsTo(McqTest::class, 'mcq_test_id');
    }

    /** @return BelongsTo<User, $this> */
    public function student(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /** @return HasMany<McqAnswer, $this> */
    public function answers(): HasMany
    {
        return $this->hasMany(McqAnswer::class);
    }
}
