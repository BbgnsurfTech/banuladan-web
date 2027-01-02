<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Who helped with the family book, the record or this site. An administrator writes them, so no name is in the code.
        Schema::create('credits', function (Blueprint $table) {
            $table->id();
            $table->string('part', 10); // see App\Enums\CreditPart
            $table->string('name', 200);
            $table->json('did')->nullable(); // what they did, by language
            $table->unsignedInteger('position')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('credits');
    }
};
