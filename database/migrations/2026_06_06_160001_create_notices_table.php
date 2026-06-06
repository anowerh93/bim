<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('notices', function (Blueprint $table) {
            $table->id();
            // Keep the author on record; never silently cascade-delete notices.
            $table->foreignId('author_id')->constrained('users')->restrictOnDelete();
            $table->string('title');
            $table->text('body');
            $table->string('scope');                 // App\Enums\NoticeScope
            $table->unsignedBigInteger('scope_id')->nullable(); // null when institute-wide
            $table->timestamp('published_at')->nullable();      // null until published
            $table->timestamps();
            $table->softDeletes();

            // Recipient resolution queries by (scope, scope_id).
            $table->index(['scope', 'scope_id']);
            $table->index('published_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notices');
    }
};
