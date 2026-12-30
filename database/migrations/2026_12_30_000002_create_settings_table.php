<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // What an administrator chose on the site. Passwords and keys are encrypted.
        Schema::create('settings', function (Blueprint $table) {
            $table->string('key', 60)->primary();
            $table->text('value');
            $table->timestamps();
        });

        // An invitation can also give a task, so that a custodian starts with their house.
        Schema::table('invitations', function (Blueprint $table) {
            $table->string('role', 20)->default('member');
            $table->foreignId('head_person_id')->nullable()->constrained('people')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('invitations', function (Blueprint $table) {
            $table->dropConstrainedForeignId('head_person_id');
            $table->dropColumn('role');
        });
        Schema::dropIfExists('settings');
    }
};
