<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('mcq_tests', function (Blueprint $table) {
            $table->id();
            // Protect test (and its attempts) from accidental loss with the offering.
            $table->foreignId('batch_subject_id')->constrained()->restrictOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('title');
            $table->text('instructions')->nullable();
            $table->unsignedInteger('total_marks')->default(0); // computed from questions
            $table->unsignedInteger('duration_minutes')->nullable(); // null/0 = untimed (MVP)
            $table->dateTime('available_from');
            $table->dateTime('available_to');
            $table->boolean('is_published')->default(false);
            // Answer key is released to students only by an explicit teacher action.
            $table->timestamp('answers_released_at')->nullable();
            $table->timestamps();

            $table->index(['batch_subject_id', 'available_from', 'available_to']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mcq_tests');
    }
};
