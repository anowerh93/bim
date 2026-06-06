<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('mcq_attempts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('mcq_test_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->restrictOnDelete(); // student
            $table->dateTime('started_at');
            $table->dateTime('submitted_at')->nullable();
            $table->unsignedInteger('score')->nullable(); // null until graded
            $table->timestamps();
            $table->softDeletes();

            // One attempt per student per test — single-attempt rule at the DB level.
            $table->unique(['mcq_test_id', 'user_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mcq_attempts');
    }
};
