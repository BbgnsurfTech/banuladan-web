<?php

namespace App\Console\Commands;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;

use function Laravel\Prompts\password;
use function Laravel\Prompts\select;
use function Laravel\Prompts\text;

class CreateUser extends Command
{
    protected $signature = 'family:user';

    protected $description = 'Create a login. Public registration is switched off.';

    public function handle(): int
    {
        $data = [
            'name' => text('Name', required: true),
            'email' => mb_strtolower(text('Email', required: true)),
            'role' => select('Role', array_column(Role::cases(), 'value', 'value'), 'member'),
            'password' => password('Password', required: true),
        ];
        $check = Validator::make($data, ['email' => 'email|unique:users', 'password' => Password::default()]);

        if ($check->fails()) {
            $this->error($check->errors()->first());

            return self::FAILURE;
        }

        $user = new User(Arr::except($data, 'role'));
        $user->role = Role::from($data['role']);
        $user->forceFill(['approved_at' => now(), 'email_verified_at' => now()])->save();
        $this->info("{$user->name} can now sign in.");

        return self::SUCCESS;
    }
}
