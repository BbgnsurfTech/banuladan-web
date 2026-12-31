<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // What someone typed into a form and has not sent yet. Only they see it.
        Schema::create('drafts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('form', 40); // such as suggest-12
            $table->mediumText('data');
            $table->timestamps();
            $table->unique(['user_id', 'form']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('drafts');
    }
};
