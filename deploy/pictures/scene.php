<?php

/** Accounts, a request and a correction from the invented family, for the pictures of the How to page. Started by take.sh. */

use App\Enums\Role;
use App\Models\ChangeRequest;
use App\Models\Claim;
use App\Models\Person;
use App\Models\User;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\Cache;

require __DIR__.'/../../vendor/autoload.php';
(require __DIR__.'/../../bootstrap/app.php')->make(Kernel::class)->bootstrap();

$person = fn (int $record) => Person::where('record_no', $record)->sole();
$account = function (string $name, ?int $record, Role $role) use ($person) {
    $user = new User(['name' => $name, 'email' => strtolower($name).'@example.com', 'password' => 'password']);
    $user->role = $role;
    $user->forceFill(['email_verified_at' => now(), 'approved_at' => $record ? now() : null, 'person_id' => $record ? $person($record)->id : null])->save();

    return $user;
};

$account('Murtala', 9, Role::Custodian)->custodianOf()->create(['head_person_id' => $person(2)->id]);
$member = $account('Zainab', 8, Role::Member);
$account('Hamza', 58, Role::Member);
$account('Asmau', null, Role::Member)->forceFill(['approved_at' => now()])->save();

Claim::create(['user_id' => $account('Khalifa', null, Role::Member)->id, 'full_name' => 'Aliyu Khalifa', 'parents' => 'Idris, Talatu', 'grandparents' => 'Ishaq, Nasir']);
ChangeRequest::create(['person_id' => $person(7)->id, 'user_id' => $member->id, 'kind' => 'child', 'details' => ['name' => 'Bashir', 'sex' => 'm']]);

Cache::forever('updates.latest', ['version' => 'v2027.01.15.42', 'build' => 42, 'sha256' => str_repeat('0', 64), 'date' => '2027-01-15', 'php' => '8.3.0', 'changes' => [], 'checked_at' => now()->toIso8601String()]);
