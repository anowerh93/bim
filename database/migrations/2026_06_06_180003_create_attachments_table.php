<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('attachments', function (Blueprint $table) {
            $table->id();
            // Polymorphic owner: SyllabusItem, BatchSubject, ClassSession, Notice…
            $table->morphs('attachable');
            $table->string('path');               // randomized storage path (private disk)
            $table->string('original_name');      // kept separate from the stored path
            $table->string('mime');
            $table->unsignedBigInteger('size');   // bytes
            $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('attachments');
    }
};
