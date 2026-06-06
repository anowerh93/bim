<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('subjects', function (Blueprint $table) {
            $table->id();
            // A subject belongs to a course's curriculum; dies with the course.
            $table->foreignId('course_id')->constrained()->cascadeOnDelete();
            $table->string('code');                       // e.g. 101
            $table->string('title');
            $table->decimal('credit', 3, 1)->nullable();
            $table->unsignedSmallInteger('marks')->nullable();
            $table->string('part')->nullable();           // "Part-I" / "Semester 1"
            $table->unsignedInteger('order')->default(0);
            $table->timestamps();

            $table->unique(['course_id', 'code']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('subjects');
    }
};
