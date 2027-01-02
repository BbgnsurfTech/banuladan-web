<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // The announcement that it is about, because it may be read, changed or deleted while the notification waits.
        Schema::table('phone_notes', fn (Blueprint $table) => $table->foreignId('post_id')->nullable()->constrained()->cascadeOnDelete());
        Schema::table('devices', fn (Blueprint $table) => $table->timestamp('news_at')->nullable()); // when the last one about Family life went out
        Schema::table('posts', fn (Blueprint $table) => $table->timestamp('reminded_at')->nullable()); // when those who come were reminded
    }

    public function down(): void
    {
        Schema::table('posts', fn (Blueprint $table) => $table->dropColumn('reminded_at'));
        Schema::table('devices', fn (Blueprint $table) => $table->dropColumn('news_at'));
        Schema::table('phone_notes', fn (Blueprint $table) => $table->dropConstrainedForeignId('post_id'));
    }
};
