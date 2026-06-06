<?php

namespace App\Models;

use Database\Factories\SyllabusFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Syllabus extends Model
{
    /** @use HasFactory<SyllabusFactory> */
    use HasFactory;

    // "syllabus" pluralizes to "syllabuses"; the table is "syllabi".
    protected $table = 'syllabi';

    protected $fillable = ['batch_subject_id', 'overview'];

    /** @return BelongsTo<BatchSubject, $this> */
    public function batchSubject(): BelongsTo
    {
        return $this->belongsTo(BatchSubject::class);
    }

    /** @return HasMany<SyllabusItem, $this> */
    public function items(): HasMany
    {
        return $this->hasMany(SyllabusItem::class)->orderBy('order');
    }
}
