<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('people', function (Blueprint $table) {
            $table->id();
            // The number used in the family's own record. Answers from relatives refer to it, so it never changes.
            $table->unsignedBigInteger('record_no')->unique();
            $table->string('name');
            $table->char('sex', 1)->nullable();
            $table->string('living_status', 10)->default('unknown');
            $table->unsignedInteger('position')->default(0);
            $table->unsignedSmallInteger('unnamed_children_count')->nullable();
            $table->foreignId('possible_duplicate_of_id')->nullable()->constrained('people')->nullOnDelete();
            $table->text('search_text');
            $table->timestamps();
        });

        Schema::create('person_names', function (Blueprint $table) {
            $table->id();
            $table->foreignId('person_id')->constrained()->cascadeOnDelete();
            $table->string('kind', 20); // as_written, other_spelling, nickname
            $table->string('name');
            $table->timestamps();
            $table->unique(['person_id', 'kind', 'name']);
        });

        Schema::create('parent_links', function (Blueprint $table) {
            $table->id();
            $table->foreignId('child_id')->constrained('people')->cascadeOnDelete();
            $table->foreignId('parent_id')->constrained('people')->cascadeOnDelete();
            $table->string('role', 10)->nullable(); // father, mother, or not known yet
            $table->string('confidence', 10)->default('likely');
            $table->timestamps();
            $table->unique(['child_id', 'parent_id']);
            $table->unique(['child_id', 'role']);
            $table->index('parent_id');
        });

        Schema::create('marriages', function (Blueprint $table) {
            $table->id();
            // Lower id first, so one couple can only be stored once.
            $table->foreignId('first_person_id')->constrained('people')->cascadeOnDelete();
            $table->foreignId('second_person_id')->constrained('people')->cascadeOnDelete();
            $table->unsignedTinyInteger('order')->nullable();
            $table->string('started', 20)->nullable();
            $table->string('ended', 20)->nullable();
            $table->string('confidence', 10)->default('likely');
            $table->timestamps();
            $table->unique(['first_person_id', 'second_person_id']);
            $table->index('second_person_id');
        });

        Schema::create('sources', function (Blueprint $table) {
            $table->id();
            $table->string('title')->unique();
            $table->string('kind', 20)->default('document'); // document, elder, member
            $table->timestamps();
        });

        Schema::create('citations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('source_id')->constrained()->cascadeOnDelete();
            $table->foreignId('person_id')->constrained()->cascadeOnDelete();
            $table->string('about', 20)->default('record'); // record, spouse, children
            $table->text('quote')->nullable();
            $table->timestamps();
            $table->unique(['source_id', 'person_id', 'about']);
        });

        // Every old value stays here. Rows are only ever added.
        Schema::create('change_log', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->morphs('subject');
            $table->string('action', 10);
            $table->string('reason')->nullable();
            $table->json('before')->nullable();
            $table->json('after')->nullable();
            $table->timestamp('created_at')->useCurrent();
        });

        // One Ajami spelling for each word in a name. Family data, so it is imported and never committed.
        Schema::create('name_spellings', function (Blueprint $table) {
            $table->id();
            $table->string('word')->unique();
            $table->string('ajami');
            $table->boolean('checked')->default(false);
            $table->timestamps();
        });

        Schema::create('custodians', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('head_person_id')->constrained('people')->cascadeOnDelete();
            $table->timestamps();
            $table->unique(['user_id', 'head_person_id']);
        });

        Schema::table('users', function (Blueprint $table) {
            $table->foreignId('person_id')->nullable()->unique()->constrained()->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('users', fn (Blueprint $table) => $table->dropConstrainedForeignId('person_id'));

        foreach (['custodians', 'name_spellings', 'change_log', 'citations', 'sources', 'marriages', 'parent_links', 'person_names', 'people'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
