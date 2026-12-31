<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // What an elder told, in their own voice. It belongs to the family, so it stays when the login of whoever added it goes.
        Schema::create('recordings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('person_id')->constrained('people')->restrictOnDelete(); // who speaks
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete(); // who added it
            $table->string('title', 120);
            $table->string('language', 10);
            $table->date('recorded_on')->nullable();
            $table->string('about', 1000)->nullable();
            $table->mediumText('words')->nullable(); // what is said, written down
            $table->string('audience', 10); // family, house or keepers
            $table->foreignId('house_id')->nullable()->constrained('people')->nullOnDelete(); // the head of that house
            $table->string('consent', 10); // self, or family when someone else agreed for them
            $table->string('consent_name', 120)->nullable(); // who agreed for them
            $table->date('consent_on');
            $table->string('file', 60)->unique();
            $table->string('type', 30);
            $table->unsignedBigInteger('size');
            $table->unsignedInteger('seconds')->nullable();
            $table->timestamps();
            $table->index('audience');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('recordings');
    }
};
