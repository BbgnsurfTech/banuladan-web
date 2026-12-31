<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // What the record itself cannot answer. Members who know the history answer, a custodian or administrator settles it.
        Schema::create('record_questions', function (Blueprint $table) {
            $table->id();
            $table->string('key', 40)->nullable()->unique(); // from an imported list, so that the list can be sent again
            $table->json('texts'); // for each language: question, detail and choices
            $table->json('people'); // record numbers
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete(); // who asked
            $table->text('outcome')->nullable();
            $table->timestamp('settled_at')->nullable()->index();
            $table->foreignId('settled_by_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('record_answers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('record_question_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('choice')->nullable(); // the place of the choice in the list, the same in every language
            $table->text('note')->nullable();
            $table->string('heard_from', 120)->nullable();
            $table->timestamps();
            $table->unique(['record_question_id', 'user_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('record_answers');
        Schema::dropIfExists('record_questions');
    }
};
