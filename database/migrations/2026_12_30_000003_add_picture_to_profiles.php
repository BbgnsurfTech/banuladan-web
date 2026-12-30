<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // The name of a file in storage/app/private/pictures. Who may see it is in "audiences", like every other part.
        Schema::table('profiles', fn (Blueprint $table) => $table->string('picture', 60)->nullable()->unique());
    }

    public function down(): void
    {
        Schema::table('profiles', function (Blueprint $table) {
            $table->dropUnique(['picture']);
            $table->dropColumn('picture');
        });
    }
};
