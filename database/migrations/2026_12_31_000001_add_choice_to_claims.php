<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Where someone who asks to join says they belong. A custodian still decides.
        Schema::table('claims', function (Blueprint $table) {
            $table->foreignId('person_id')->nullable()->constrained()->nullOnDelete();
            // Names that are missing between that person and the one who asks, eldest first: [{name, sex}]. Empty when it is the person themselves.
            $table->json('missing')->nullable();
            $table->timestamp('asked_at')->nullable(); // when we wrote to them that they can choose
        });
    }

    public function down(): void
    {
        Schema::table('claims', function (Blueprint $table) {
            $table->dropConstrainedForeignId('person_id');
            $table->dropColumn(['missing', 'asked_at']);
        });
    }
};
