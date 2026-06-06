<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('class_sessions', function (Blueprint $table) {
            $table->id();
            // A class meeting is meaningless without its offering — cascade.
            $table->foreignId('batch_subject_id')->constrained()->cascadeOnDelete();
            $table->string('topic')->nullable();
            $table->date('scheduled_date');
            $table->time('start_time');
            $table->time('end_time')->nullable();
            $table->string('room')->nullable();
            $table->string('status')->default('scheduled'); // App\Enums\ClassSessionStatus
            $table->timestamps();

            // Timetable lookups are by offering + date.
            $table->index(['batch_subject_id', 'scheduled_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('class_sessions');
    }
};
