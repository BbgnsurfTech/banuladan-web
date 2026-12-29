<?php

namespace Database\Seeders;

use App\Enums\Role;
use App\Models\Person;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Artisan;
use RuntimeException;

/** Invented people and an easy login, for trying the system on your own computer. */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment('local', 'testing')) {
            throw new RuntimeException('The example family is only for a local computer.');
        }

        Artisan::call('family:import-spellings', ['file' => database_path('demo/spellings.csv')]);
        Artisan::call('family:import', ['file' => database_path('demo/family.csv')]);

        $user = User::firstOrNew(['email' => 'admin@example.com'], ['name' => 'Example admin', 'password' => 'password']);
        $user->role = Role::Admin;
        $user->forceFill(['approved_at' => now(), 'email_verified_at' => now(), 'person_id' => Person::where('record_no', 22)->value('id')])->save();
    }
}
