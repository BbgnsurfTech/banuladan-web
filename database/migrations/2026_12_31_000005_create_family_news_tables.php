<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // An announcement belongs to a login and goes when the login goes.
        Schema::create('posts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('kind', 20)->index();
            $table->json('texts'); // a title and words for each language it was written in
            $table->boolean('for_house')->default(false); // or else for the whole family
            $table->foreignId('house_id')->nullable()->constrained('people')->nullOnDelete(); // the head of that house
            $table->dateTime('starts_at')->nullable()->index();
            $table->boolean('has_time')->default(false); // or only the day is known
            $table->string('place', 160)->nullable();
            $table->boolean('replies')->default(false); // whether the hosts want to know who comes
            $table->string('picture', 60)->nullable()->unique();
            $table->timestamp('stopped_at')->nullable(); // taken down by a custodian, elder or administrator
            $table->foreignId('stopped_by_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('stopped_because')->nullable();
            $table->timestamps();
        });

        // Who it is about, or who is in the photograph.
        Schema::create('post_people', function (Blueprint $table) {
            $table->id();
            $table->foreignId('post_id')->constrained()->cascadeOnDelete();
            $table->foreignId('person_id')->constrained('people')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete(); // who said so
            $table->timestamps();
            $table->unique(['post_id', 'person_id']);
        });

        Schema::create('post_comments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('post_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('text', 1000);
            $table->timestamps();
        });

        Schema::create('post_replies', function (Blueprint $table) {
            $table->id();
            $table->foreignId('post_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('coming', 10); // yes, maybe or no
            $table->unsignedSmallInteger('guests')->default(0); // relatives they bring along
            $table->timestamps();
            $table->unique(['post_id', 'user_id']);
        });

        Schema::table('users', fn (Blueprint $table) => $table->timestamp('news_seen_at')->nullable());
    }

    public function down(): void
    {
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn('news_seen_at'));
        foreach (['post_replies', 'post_comments', 'post_people', 'posts'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
