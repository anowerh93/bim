<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('batch_subjects', function (Blueprint $table) {
            $table->id();
            // The "class a teacher runs": a subject offered in a batch, with a teacher.
            $table->foreignId('batch_id')->constrained()->restrictOnDelete();
            $table->foreignId('subject_id')->constrained()->restrictOnDelete();
            // teacher is a user; nullable until assigned, detach (null) if teacher removed.
            $table->foreignId('teacher_id')->nullable()
                ->constrained('users')->nullOnDelete();
            $table->timestamps();

            // A subject is offered once per batch.
            $table->unique(['batch_id', 'subject_id']);
            $table->index('teacher_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('batch_subjects');
    }
};
