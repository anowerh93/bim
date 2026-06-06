<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('enrollments', function (Blueprint $table) {
            $table->id();
            // Never silently cascade-delete a student's enrollment record.
            $table->foreignId('batch_id')->constrained()->restrictOnDelete();
            $table->foreignId('user_id')->constrained()->restrictOnDelete(); // student
            $table->string('roll_no')->nullable();
            $table->string('status')->default('active'); // App\Enums\EnrollmentStatus
            $table->timestamps();
            $table->softDeletes();

            // One enrollment per student per batch (DB-level guarantee).
            $table->unique(['batch_id', 'user_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('enrollments');
    }
};
