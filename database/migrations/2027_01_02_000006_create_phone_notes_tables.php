<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // The phones and browsers on which a member wants notifications. See App\Support\Push.
        Schema::create('devices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->char('mark', 64)->unique(); // of the address, because the address itself is encrypted
            $table->text('address');
            $table->text('keys');
            $table->timestamps();
        });

        // What still has to be sent, one line for each phone. A line goes as soon as it is sent.
        Schema::create('phone_notes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('device_id')->constrained()->cascadeOnDelete();
            $table->string('text');
            $table->string('path');
            $table->unsignedTinyInteger('tries')->default(0);
            $table->timestamp('due_at')->index();
            $table->timestamp('created_at')->nullable();
        });

        Schema::table('users', function (Blueprint $table) {
            $table->json('notes_off')->nullable(); // the kinds of notifications this member does not want
        });
    }

    public function down(): void
    {
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn('notes_off'));
        Schema::dropIfExists('phone_notes');
        Schema::dropIfExists('devices');
    }
};
