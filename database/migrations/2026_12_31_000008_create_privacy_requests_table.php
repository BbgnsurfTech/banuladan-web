<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('privacy_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('person_id')->nullable()->constrained('people')->nullOnDelete();
            $table->string('wish', 20); // PrivacyRequest::wishes()
            $table->string('about')->nullable(); // the name and parents, written by someone who cannot search the record
            $table->text('note')->nullable();
            $table->string('name');
            $table->string('email');
            $table->string('locale', 10)->nullable();
            $table->string('status', 20)->default('waiting'); // waiting or done
            $table->text('answer')->nullable();
            $table->foreignId('decided_by_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('privacy_requests');
    }
};
