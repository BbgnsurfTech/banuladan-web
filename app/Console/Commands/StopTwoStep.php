<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;

/** The way back in for the only administrator, when the phone and the recovery codes are both lost. */
class StopTwoStep extends Command
{
    protected $signature = 'family:two-step-off {email}';

    protected $description = 'Switch off two-step sign-in for one account, when the phone is lost.';

    public function handle(): int
    {
        $user = User::where('email', mb_strtolower($this->argument('email')))->first();
        if (! $user) {
            $this->error('No account has this email.');

            return self::FAILURE;
        }
        $user->stopTwoStep();
        $this->info("{$user->name} can now sign in with the password alone.");

        return self::SUCCESS;
    }
}
