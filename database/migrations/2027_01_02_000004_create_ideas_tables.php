<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // What members would like this site to do, or to do better.
        Schema::create('ideas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('title', 120);
            $table->text('text');
            $table->boolean('named')->default(true); // whether other members see who wrote it
            $table->string('status', 10)->default('new')->index(); // see App\Enums\IdeaStatus
            $table->string('answer', 1000)->nullable();
            $table->timestamps();
        });

        // Who wants it too. The writer counts without standing here.
        Schema::create('idea_user', function (Blueprint $table) {
            $table->foreignId('idea_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->primary(['idea_id', 'user_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('idea_user');
        Schema::dropIfExists('ideas');
    }
};
