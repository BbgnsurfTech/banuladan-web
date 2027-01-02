<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('book_orders', function (Blueprint $table) {
            $table->id();
            $table->string('reference', 40)->unique(); // also the number on the receipt
            // A payment stays in the list when the account or the name is taken away.
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('person_id')->nullable()->constrained('people')->nullOnDelete(); // the head of the house in the book
            $table->string('level', 10);
            $table->unsignedInteger('amount'); // in whole naira
            $table->string('currency', 3);
            $table->timestamp('paid_at')->nullable();
            $table->timestamp('until')->nullable(); // the book can be downloaded up to here
            $table->string('by', 10)->nullable(); // paystack, or written down by hand
            $table->boolean('test')->default(false);
            $table->foreignId('given_by_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('note', 300)->nullable();
            $table->timestamps();
            $table->index(['user_id', 'person_id', 'until']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('book_orders');
    }
};
