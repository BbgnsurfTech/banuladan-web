<?php

namespace App\Models;

use App\Enums\Audience;
use App\Enums\Role;
use App\Support\Kinship;
use App\Support\Pictures;
use Database\Factories\UserFactory;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Contracts\Translation\HasLocalePreference;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'email', 'password', 'locale'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable implements HasLocalePreference, MustVerifyEmail
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    protected $attributes = ['role' => 'member', 'person_id' => null, 'approved_at' => null];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'approved_at' => 'datetime',
            'news_seen_at' => 'datetime',
            'password' => 'hashed',
            'role' => Role::class,
        ];
    }

    protected static function booted(): void
    {
        static::deleting(function (User $user) {
            Pictures::erase($user->profile?->picture);
            $user->shops()->get()->each->delete();
            $user->posts()->get()->each->delete();
        });
    }

    /** The one record in the family tree that this login belongs to, once a custodian confirms it. */
    public function person(): BelongsTo
    {
        return $this->belongsTo(Person::class);
    }

    public function profile(): HasOne
    {
        return $this->hasOne(Profile::class);
    }

    /** Their adverts in the family market. */
    public function shops(): HasMany
    {
        return $this->hasMany(Shop::class);
    }

    /** What they shared in Family life. */
    public function posts(): HasMany
    {
        return $this->hasMany(Post::class);
    }

    /** The voice recordings they added. */
    public function recordings(): HasMany
    {
        return $this->hasMany(Recording::class);
    }

    /** Their work, education and skills. */
    public function talents(): HasMany
    {
        return $this->hasMany(Talent::class);
    }

    /** What they know about the open questions of the record. */
    public function recordAnswers(): HasMany
    {
        return $this->hasMany(RecordAnswer::class);
    }

    /** Members of their close family who wrote something for close family only. @return int[] */
    public function closeWriters(): array
    {
        return once(function () {
            if (! $this->person_id) {
                return [];
            }
            $writers = self::whereNotNull('person_id')->whereIn('id', Talent::where('audience', Audience::Close)->select('user_id'))->pluck('person_id', 'id');

            return $writers->filter(fn (int $person) => app(Kinship::class)->close($this->person_id, $person))->keys()->all();
        });
    }

    /** What other members read. Needs the person to be loaded. */
    public function shownName(): string
    {
        return $this->person?->displayName() ?? $this->name;
    }

    public function claim(): HasOne
    {
        return $this->hasOne(Claim::class);
    }

    public function custodianOf(): HasMany
    {
        return $this->hasMany(Custodian::class);
    }

    /** Relatives' names are only shown to members. */
    public function isMember(): bool
    {
        return $this->approved_at !== null;
    }

    /** Asked to join, and nobody has decided yet. Needs the claim to be loaded. */
    public function waits(): bool
    {
        return ! $this->isMember() && $this->claim?->status === 'waiting';
    }

    public function scopeWaiting(Builder $query): void
    {
        $query->whereNull('approved_at')->whereHas('claim', fn (Builder $claim) => $claim->where('status', 'waiting'));
    }

    public function overseesAll(): bool
    {
        return $this->isMember() && in_array($this->role, [Role::Elder, Role::Admin], true);
    }

    public function isAdmin(): bool
    {
        return $this->isMember() && $this->role === Role::Admin;
    }

    /** Custodians, elders and administrators decide on requests. */
    public function decides(): bool
    {
        return $this->overseesAll() || ($this->isMember() && $this->role === Role::Custodian);
    }

    /** @return int[] ids of the people in the houses this custodian looks after */
    public function house(): array
    {
        if ($this->role !== Role::Custodian) {
            return [];
        }

        return app(Kinship::class)->house($this->custodianOf()->pluck('head_person_id')->all());
    }

    /** How many requests this person finds on the page Requests: everyone who asks to join, and the corrections they decide. */
    public function requestsWaiting(): int
    {
        if (! $this->decides()) {
            return 0;
        }
        // Working out a house reads the whole tree, so that only happens when there is something to decide.
        $corrections = ChangeRequest::whereIn('status', ['waiting', 'elder'])->exists() ? ChangeRequest::toDecide($this)->count() : 0;

        return Claim::where('status', 'waiting')->count() + $corrections;
    }

    public function caresFor(Person $person): bool
    {
        return $this->overseesAll() || ($this->decides() && in_array($person->id, $this->house(), true));
    }

    public function preferredLocale(): string
    {
        return $this->locale ?? config('family.locale');
    }
}
