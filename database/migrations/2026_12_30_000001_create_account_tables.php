<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('people', function (Blueprint $table) {
            // A living person can ask for their name to be hidden from other members.
            $table->boolean('name_hidden')->default(false);
        });

        Schema::table('users', function (Blueprint $table) {
            // Empty until a custodian has confirmed who this is. Without it, no relative's name is shown.
            $table->timestamp('approved_at')->nullable();
        });
        DB::table('users')->update(['approved_at' => now()]);

        Schema::create('invitations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('person_id')->constrained()->cascadeOnDelete();
            $table->foreignId('invited_by_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('email')->nullable();
            $table->string('token', 64)->unique(); // hashed, so the table alone opens nothing
            $table->timestamp('expires_at');
            $table->timestamps();
        });

        // What someone without an invitation writes about themselves, so a custodian can recognise them.
        Schema::create('claims', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('full_name');
            $table->string('parents');
            $table->string('grandparents')->nullable();
            $table->string('phone', 30)->nullable();
            $table->text('note')->nullable();
            $table->string('status', 10)->default('waiting'); // waiting, approved, refused
            $table->string('answer')->nullable();
            $table->foreignId('decided_by_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index('status');
        });

        // Deleted together with the login. Who may see each part is in "audiences".
        Schema::create('profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('phone', 30)->nullable();
            $table->string('email')->nullable();
            $table->string('town')->nullable();
            $table->string('address')->nullable();
            $table->date('birth_date')->nullable();
            $table->text('about')->nullable();
            $table->json('audiences')->nullable();
            $table->timestamps();
        });

        Schema::create('change_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('person_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('kind', 20);
            $table->json('details')->nullable();
            $table->text('note')->nullable();
            $table->string('status', 10)->default('waiting'); // waiting, elder, approved, refused
            $table->string('answer')->nullable();
            $table->foreignId('decided_by_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index('status');
        });
    }

    public function down(): void
    {
        foreach (['change_requests', 'profiles', 'claims', 'invitations'] as $table) {
            Schema::dropIfExists($table);
        }
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn('approved_at'));
        Schema::table('people', fn (Blueprint $table) => $table->dropColumn('name_hidden'));
    }
};
