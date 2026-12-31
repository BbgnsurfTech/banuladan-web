<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // A job, scholarship or training that a member heard of.
        Schema::create('openings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('kind', 20)->index();
            $table->string('title', 120);
            $table->string('host', 120)->nullable(); // who offers it
            $table->string('town', 80)->nullable();
            $table->string('field', 20)->nullable()->index();
            $table->text('about');
            $table->string('link', 500)->nullable();
            $table->date('closes_on')->nullable();
            $table->timestamp('stopped_at')->nullable(); // taken down by a custodian, elder or administrator
            $table->string('stopped_because')->nullable();
            $table->text('search_text')->nullable();
            $table->timestamps();
        });

        // One relative guides another. Only the two of them read it.
        Schema::create('guidances', function (Blueprint $table) {
            $table->id();
            $table->foreignId('guide_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('learner_id')->constrained('users')->cascadeOnDelete();
            $table->string('status', 10)->default('waiting'); // waiting, going, declined or ended
            $table->string('wish', 1000);
            $table->string('answer', 1000)->nullable();
            $table->timestamps();
        });

        Schema::create('guidance_steps', function (Blueprint $table) {
            $table->id();
            $table->foreignId('guidance_id')->constrained()->cascadeOnDelete();
            $table->string('text', 200);
            $table->timestamp('done_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['guidance_steps', 'guidances', 'openings'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
