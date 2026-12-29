<?php

namespace App\Models;

use App\Enums\Audience;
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
        return ['birth_date' => 'date', 'audiences' => 'array'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function audience(string $part): Audience
    {
        return Audience::tryFrom($this->audiences[$part] ?? '') ?? Audience::OnlyMe;
    }

    /** @return array<string, string> the parts this viewer may see */
    public function seenBy(User $viewer): array
    {
        $own = $viewer->id === $this->user_id;
        $person = $this->user->person_id;
        $close = $own || ($viewer->person_id && $person && app(Kinship::class)->close($viewer->person_id, $person));

        return collect(self::PARTS)
            ->filter(fn ($part) => filled($this->$part) && match ($this->audience($part)) {
                Audience::OnlyMe => $own,
                Audience::Close => $close,
                Audience::Members => true,
            })
            ->mapWithKeys(fn ($part) => [$part => $part === 'birth_date' ? $this->birth_date->format('d/m/Y') : $this->$part])->all();
    }
}
