<?php

namespace App\Models;

use App\Contracts\HasOwningOffering;
use App\Enums\ClassSessionStatus;
use Database\Factories\ClassSessionFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;

/**
 * One scheduled class meeting (the docs' "Class"). Named ClassSession because
 * `Class` is a reserved word in PHP.
 */
class ClassSession extends Model implements HasOwningOffering
{
    /** @use HasFactory<ClassSessionFactory> */
    use HasFactory;

    protected $fillable = [
        'batch_subject_id', 'topic', 'scheduled_date', 'start_time', 'end_time', 'room', 'status',
    ];

    protected function casts(): array
    {
        return [
            'scheduled_date' => 'date',
            'status' => ClassSessionStatus::class,
        ];
    }

    /** @return BelongsTo<BatchSubject, $this> */
    public function batchSubject(): BelongsTo
    {
        return $this->belongsTo(BatchSubject::class);
    }

    /** Lecture materials for this meeting. @return MorphMany<Attachment, $this> */
    public function attachments(): MorphMany
    {
        return $this->morphMany(Attachment::class, 'attachable');
    }

    public function owningOffering(): ?BatchSubject
    {
        return $this->batchSubject;
    }
}
