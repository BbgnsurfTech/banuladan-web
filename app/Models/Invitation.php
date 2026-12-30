<?php

namespace App\Models;

use App\Enums\Role;
use App\Notifications\FamilyMail;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;

/** A link that lets one relative open an account for their own record. It works once, for 14 days. */
class Invitation extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return ['expires_at' => 'datetime', 'role' => Role::class];
    }

    public function person(): BelongsTo
    {
        return $this->belongsTo(Person::class);
    }

    /** The head of the house that a new custodian looks after. */
    public function head(): BelongsTo
    {
        return $this->belongsTo(Person::class, 'head_person_id');
    }

    /** Any earlier link for this person stops working. Returns the address, which cannot be shown again. */
    public static function issue(Person $person, ?User $by, ?string $email = null, Role $role = Role::Member, ?int $house = null): string
    {
        $token = Str::random(48);
        self::where('person_id', $person->id)->delete();
        self::create([
            'person_id' => $person->id,
            'invited_by_id' => $by?->id,
            'email' => $email,
            'role' => $role,
            'head_person_id' => $house,
            'token' => hash('sha256', $token),
            'expires_at' => now()->addDays(14),
        ]);

        return route('invitation', $token);
    }

    public static function send(string $email, string $link): bool
    {
        return FamilyMail::deliver(Notification::route('mail', $email), fn () => [
            'subject' => __('You are invited to join :family', ['family' => config('family.name')]),
            'lines' => [__('A custodian of the :family family invites you to open your account.', ['family' => config('family.name')]), __('The link works once, for 14 days. Please do not share it.')],
            'button' => __('Open my account'),
            'url' => $link,
        ]);
    }

    public static function open(string $token): ?self
    {
        return self::with('person')->where('token', hash('sha256', $token))->where('expires_at', '>', now())->first();
    }
}
