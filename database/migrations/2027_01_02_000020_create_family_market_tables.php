<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // What a member is looking for, and what others offer.
        Schema::create('wants', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('title', 120);
            $table->text('about')->nullable();
            $table->string('trade', 20);
            $table->string('town', 80)->nullable();
            $table->date('ends_on')->nullable();
            $table->timestamp('found_at')->nullable();
            $table->timestamp('stopped_at')->nullable();
            $table->string('stopped_because', 250)->nullable();
            $table->text('search_text');
            $table->timestamps();
        });
        Schema::create('want_offers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('want_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('shop_id')->nullable()->constrained()->nullOnDelete();
            $table->text('offer');
            $table->text('answer')->nullable();
            $table->timestamp('chosen_at')->nullable();
            $table->timestamps();
            $table->unique(['want_id', 'user_id']);
        });

        // Who bought from a seller and recommends them.
        Schema::create('praises', function (Blueprint $table) {
            $table->id();
            $table->foreignId('shop_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('words', 300);
            $table->timestamps();
            $table->unique(['shop_id', 'user_id']);
        });

        // Relatives who buy something together, and how much each of them takes.
        Schema::create('joint_buys', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('title', 120);
            $table->text('about');
            $table->string('trade', 20);
            $table->string('town', 80)->nullable();
            $table->string('unit', 30);
            $table->unsignedInteger('target');
            $table->unsignedBigInteger('price');
            $table->unsignedBigInteger('price_alone')->nullable();
            $table->date('ends_on');
            $table->string('whatsapp', 30);
            $table->timestamp('reached_at')->nullable();
            $table->timestamp('closed_at')->nullable();
            $table->timestamp('stopped_at')->nullable();
            $table->string('stopped_because', 250)->nullable();
            $table->timestamps();
        });
        Schema::create('joint_shares', function (Blueprint $table) {
            $table->id();
            $table->foreignId('joint_buy_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('amount');
            $table->timestamps();
            $table->unique(['joint_buy_id', 'user_id']);
        });
    }

    public function down(): void
    {
        foreach (['joint_shares', 'joint_buys', 'praises', 'want_offers', 'wants'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
