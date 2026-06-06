<?php

namespace App\Models;

use App\Contracts\HasOwningOffering;
use Database\Factories\SyllabusItemFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;

class SyllabusItem extends Model implements HasOwningOffering
{
    /** @use HasFactory<SyllabusItemFactory> */
    use HasFactory;

    protected $fillable = ['syllabus_id', 'title', 'description', 'order'];

    protected function casts(): array
    {
        return ['order' => 'integer'];
    }

    /** @return BelongsTo<Syllabus, $this> */
    public function syllabus(): BelongsTo
    {
        return $this->belongsTo(Syllabus::class);
    }

    /** @return MorphMany<Attachment, $this> */
    public function attachments(): MorphMany
    {
        return $this->morphMany(Attachment::class, 'attachable');
    }

    public function owningOffering(): ?BatchSubject
    {
        return $this->syllabus?->batchSubject;
    }
}
