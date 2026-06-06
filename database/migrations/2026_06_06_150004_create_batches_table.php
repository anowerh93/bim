<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('batches', function (Blueprint $table) {
            $table->id();
            // A batch is a running instance of a course at a campus. Don't let a
            // course/campus be deleted out from under live batches.
            $table->foreignId('course_id')->constrained()->restrictOnDelete();
            $table->foreignId('campus_id')->constrained()->restrictOnDelete();
            $table->string('name');                       // "PGDHRM Dhaka Evening Jan-2026"
            $table->string('session');                    // "Jan 2026"
            $table->string('shift');                      // App\Enums\Shift
            $table->date('start_date')->nullable();
            $table->date('end_date')->nullable();
            $table->string('status')->default('upcoming'); // App\Enums\BatchStatus
            $table->timestamps();

            $table->index(['campus_id', 'course_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('batches');
    }
};
