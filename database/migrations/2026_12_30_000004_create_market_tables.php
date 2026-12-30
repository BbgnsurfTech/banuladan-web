<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // An advert belongs to a login, not to a name in the record, and goes when the login goes.
        Schema::create('shops', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('name', 80);
            $table->string('trade', 20)->index();
            $table->text('about');
            $table->string('town', 80)->nullable();
            $table->string('phone', 30)->nullable();
            $table->string('whatsapp', 30)->nullable();
            $table->string('picture', 60)->nullable()->unique();
            $table->boolean('open')->default(true); // the member can hide it for a while
            $table->timestamp('stopped_at')->nullable(); // taken down by a custodian, elder or administrator
            $table->foreignId('stopped_by_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('stopped_because')->nullable();
            $table->text('search_text')->nullable();
            $table->timestamps();
        });

        Schema::create('wares', function (Blueprint $table) {
            $table->id();
            $table->foreignId('shop_id')->constrained()->cascadeOnDelete();
            $table->string('kind', 10); // product or service
            $table->string('name', 80);
            $table->string('about', 600)->nullable();
            $table->string('price', 60)->nullable(); // in words, such as "from 5,000 a yard"
            $table->string('picture', 60)->nullable()->unique();
            $table->timestamps();
        });

        Schema::create('shop_questions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('shop_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('question', 600);
            $table->string('answer', 600)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['shop_questions', 'wares', 'shops'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
