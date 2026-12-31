<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('fund_entries', function (Blueprint $table) {
            $table->id();
            $table->string('kind', 5); // given to the fund, or help from it
            $table->unsignedBigInteger('amount'); // whole naira, or whatever the currency is
            $table->date('day');
            $table->string('purpose', 20)->nullable();
            // Someone in the record, or a name when they are not in it. Neither for a gift without a name.
            $table->foreignId('person_id')->nullable()->constrained('people')->nullOnDelete();
            $table->string('name', 120)->nullable();
            $table->boolean('named')->default(false); // the giver agreed that members read the name
            $table->string('note', 1000)->nullable();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamp('cancelled_at')->nullable();
            $table->foreignId('cancelled_by_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('cancelled_because', 300)->nullable();
            $table->timestamps();
            $table->index(['kind', 'day']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('fund_entries');
    }
};
