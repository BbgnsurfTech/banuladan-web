<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // What a member asked the AI helper, and the answers. Only that member reads it.
        Schema::create('talks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('title', 120);
            $table->timestamps();
            $table->index(['user_id', 'updated_at']);
        });
        Schema::create('talk_turns', function (Blueprint $table) {
            $table->id();
            $table->foreignId('talk_id')->constrained()->cascadeOnDelete();
            $table->text('question');
            $table->char('same', 40)->index(); // alike for questions with the same words
            $table->string('locale', 10);
            $table->boolean('alone'); // understood without an earlier question
            $table->text('answer');
            $table->json('people'); // shown under the answer
            $table->json('pairs');
            $table->json('named'); // everyone whose name the helper read for it
            $table->timestamp('created_at')->useCurrent();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('talk_turns');
        Schema::dropIfExists('talks');
    }
};
