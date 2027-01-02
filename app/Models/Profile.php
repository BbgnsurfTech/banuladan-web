<?php

namespace App\Models;

use App\Enums\Audience;
use App\Enums\Employment;
use App\Support\Kinship;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** What a member tells about themselves. It is not part of the family record, keeps no history and goes when the login goes. */
class Profile extends Model
{
    public const PARTS = ['phone', 'email', 'town', 'address', 'birth_date', 'about'];

    protected $guarded = [];

    protected function casts(): array
    {
        return ['birth_date' => 'date', 'audiences' => 'array', 'advises' => 'boolean', 'in_book' => 'boolean', 'employment' => Employment::class, 'employment_at' => 'datetime'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function audience(string $part): Audience
    {
        return Audience::tryFrom($this->audiences[$part] ?? '') ?? Audience::OnlyMe;
    }

    public function shows(string $part, User $viewer): bool
    {
        return filled($this->$part) && $this->seen($part, $viewer);
    }

    private function seen(string $part, User $viewer): bool
    {
        $person = $this->user->person_id;

        return $viewer->id === $this->user_id || match ($this->audience($part)) {
            Audience::OnlyMe => false,
            Audience::Close => $viewer->person_id && $person && app(Kinship::class)->close($viewer->person_id, $person),
            Audience::Members => true,
        };
    }

    /** Keeps whether someone has work. Who else may see it only changes when they say so. */
    public static function answerEmployment(User $user, Employment $answer, ?Audience $audience = null): void
    {
        $profile = self::firstOrNew(['user_id' => $user->id]);
        $profile->fill(['employment' => $answer, 'employment_at' => now()]);
        if ($audience) {
            $profile->audiences = [...$profile->audiences ?? [], 'employment' => $audience->value];
        }
        $profile->save();
        $user->unsetRelation('profile');
    }

    /** The answer for this viewer: their own, what was shared with them, or for those who care for the person. */
    public function employmentFor(User $viewer): ?Employment
    {
        if (! config('family.employment') || ! $this->employment || $this->employment === Employment::Unsaid) {
            return null;
        }

        return $this->seen('employment', $viewer) || ($this->user->person && $viewer->caresFor($this->user->person)) ? $this->employment : null;
    }

    /** @return array<string, string> the parts this viewer may see */
    public function seenBy(User $viewer): array
    {
        return collect(self::PARTS)->filter(fn ($part) => $this->shows($part, $viewer))
            ->mapWithKeys(fn ($part) => [$part => $part === 'birth_date' ? $this->birth_date->format('d/m/Y') : $this->$part])->all();
    }
}
