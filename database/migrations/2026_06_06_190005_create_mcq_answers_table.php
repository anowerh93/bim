<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('mcq_answers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('mcq_attempt_id')->constrained()->cascadeOnDelete();
            $table->foreignId('mcq_question_id')->constrained()->cascadeOnDelete();
            $table->foreignId('mcq_option_id')->constrained()->cascadeOnDelete(); // chosen option
            $table->boolean('is_correct'); // computed server-side at grading
            $table->timestamps();

            $table->unique(['mcq_attempt_id', 'mcq_question_id']); // one answer per question
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mcq_answers');
    }
};
