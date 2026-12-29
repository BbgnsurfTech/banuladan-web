<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

/** A link that lets one relative open an account for their own record. It works once, for 14 days. */
class Invitation extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return ['expires_at' => 'datetime'];
    }

    public function person(): BelongsTo
    {
        return $this->belongsTo(Person::class);
    }

    /** Any earlier link for this person stops working. Returns the address, which cannot be shown again. */
    public static function issue(Person $person, ?User $by, ?string $email = null): string
    {
        $token = Str::random(48);
        self::where('person_id', $person->id)->delete();
        self::create([
            'person_id' => $person->id,
            'invited_by_id' => $by?->id,
            'email' => $email,
            'token' => hash('sha256', $token),
            'expires_at' => now()->addDays(14),
        ]);

        return route('invitation', $token);
    }

    public static function open(string $token): ?self
    {
        return self::with('person')->where('token', hash('sha256', $token))->where('expires_at', '>', now())->first();
    }
}
