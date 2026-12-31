<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** The weekly summary by email: whether a member wants it, and up to when they were told. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->boolean('weekly_email')->default(true);
            $table->timestamp('weekly_sent_at')->nullable();
        });
        // So that nobody gets one in the minute of the update, but on the next chosen day.
        DB::table('users')->update(['weekly_sent_at' => now()]);
    }

    public function down(): void
    {
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn(['weekly_email', 'weekly_sent_at']));
    }
};
