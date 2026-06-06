<?php

namespace App\Models;

use App\Contracts\HasOwningOffering;
use Database\Factories\BatchSubjectFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\MorphMany;

class BatchSubject extends Model implements HasOwningOffering
{
    /** @use HasFactory<BatchSubjectFactory> */
    use HasFactory;

    protected $fillable = ['batch_id', 'subject_id', 'teacher_id'];

    /** @return BelongsTo<Batch, $this> */
    public function batch(): BelongsTo
    {
        return $this->belongsTo(Batch::class);
    }

    /** @return BelongsTo<Subject, $this> */
    public function subject(): BelongsTo
    {
        return $this->belongsTo(Subject::class);
    }

    /** The assigned teacher. @return BelongsTo<User, $this> */
    public function teacher(): BelongsTo
    {
        return $this->belongsTo(User::class, 'teacher_id');
    }

    /** @return HasMany<ClassSession, $this> */
    public function classSessions(): HasMany
    {
        return $this->hasMany(ClassSession::class);
    }

    /** @return HasOne<Syllabus, $this> */
    public function syllabus(): HasOne
    {
        return $this->hasOne(Syllabus::class);
    }

    /** Course materials attached directly to the offering. @return MorphMany<Attachment, $this> */
    public function attachments(): MorphMany
    {
        return $this->morphMany(Attachment::class, 'attachable');
    }

    public function owningOffering(): ?BatchSubject
    {
        return $this;
    }
}
