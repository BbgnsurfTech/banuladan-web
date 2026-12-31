<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Work, education and skills that members write about themselves. They belong to the login and go when it goes.
        Schema::create('talents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('kind', 10)->index(); // work, education or skill
            $table->string('name', 80); // job, course or skill
            $table->string('name_key', 80)->index(); // folded, so that two spellings are counted as one
            $table->string('field', 20)->index();
            $table->string('level', 20)->nullable(); // of the education
            $table->string('place', 80)->nullable(); // employer or school
            $table->string('place_key', 80)->nullable()->index();
            $table->string('town', 80)->nullable();
            $table->unsignedSmallInteger('from_year')->nullable();
            $table->unsignedSmallInteger('to_year')->nullable();
            $table->boolean('current')->default(false);
            $table->string('audience', 10);
            $table->text('search_text')->nullable();
            $table->timestamps();
        });

        Schema::table('profiles', function (Blueprint $table) {
            $table->boolean('advises')->default(false); // relatives may ask them for advice
            $table->string('advice', 200)->nullable(); // about what
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('talents');
        Schema::table('profiles', fn (Blueprint $table) => $table->dropColumn(['advises', 'advice']));
    }
};
