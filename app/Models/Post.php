<?php

namespace App\Models;

use App\Enums\Occasion;
use App\Support\Kinship;
use App\Support\Pictures;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/** An announcement, a gathering or an old photograph, for the whole family or for one house. */
class Post extends Model
{
    protected $guarded = [];

    protected $attributes = ['for_house' => false, 'replies' => false, 'has_time' => false];

    protected function casts(): array
    {
        return ['kind' => Occasion::class, 'texts' => 'array', 'for_house' => 'boolean', 'replies' => 'boolean', 'has_time' => 'boolean', 'starts_at' => 'datetime', 'stopped_at' => 'datetime', 'reminded_at' => 'datetime'];
    }

    protected static function booted(): void
    {
        static::deleting(fn (Post $post) => Pictures::erase($post->picture));
        // On another day, those who come are reminded again.
        static::updating(function (Post $post) {
            if ($post->isDirty('starts_at')) {
                $post->reminded_at = null;
            }
        });
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** The head of the house that it is for. */
    public function house(): BelongsTo
    {
        return $this->belongsTo(Person::class);
    }

    public function people(): BelongsToMany
    {
        return $this->belongsToMany(Person::class, 'post_people')->withPivot('user_id')->withTimestamps()->orderBy('post_people.id');
    }

    public function comments(): HasMany
    {
        return $this->hasMany(PostComment::class)->orderBy('id');
    }

    public function answers(): HasMany
    {
        return $this->hasMany(PostReply::class)->orderBy('id');
    }

    /** @return array{title: string, text: string} in the language of the reader, or else the first there is */
    public function words(): array
    {
        $texts = $this->texts;

        return ($texts[app()->getLocale()] ?? $texts['en'] ?? reset($texts) ?: []) + ['title' => '', 'text' => ''];
    }

    /**
     * What this member reads: everything for the whole family, and what is for a house they belong to or look after.
     * It disappears while the access of its writer is switched off. Their own they always see.
     */
    public function scopeSeenBy(Builder $query, User $viewer): void
    {
        $query->where(fn (Builder $q) => $q->where('posts.user_id', $viewer->id)
            ->orWhere(fn (Builder $q) => $q->whereNull('posts.stopped_at')
                ->whereHas('user', fn (Builder $user) => $user->whereNotNull('approved_at'))
                ->unless($viewer->overseesAll(), fn (Builder $q) => $q->where(fn (Builder $q) => $q->where('posts.for_house', false)->orWhereIn('posts.house_id', self::housesOf($viewer))))));
    }

    /** The heads of those houses with news that this member belongs to or looks after. @return int[] */
    private static function housesOf(User $viewer): array
    {
        return once(function () use ($viewer) {
            $heads = self::whereNotNull('house_id')->distinct()->pluck('house_id')->all();
            $kinship = app(Kinship::class);
            $cares = $heads ? $viewer->house() : [];

            return array_values(array_filter($heads, fn (int $head) => in_array($head, $cares, true) || ($viewer->person_id && in_array($viewer->person_id, $kinship->house([$head]), true))));
        });
    }

    public function seenBy(User $viewer): bool
    {
        return self::seenByOrCaredFor($viewer)->whereKey($this->id)->exists();
    }

    /** Also what was taken down, for those who can put it back. */
    public static function seenByOrCaredFor(User $viewer): Builder
    {
        $stopped = $viewer->decides() ? self::whereNotNull('stopped_at')->with(['user.person', 'house'])->get()->filter(fn (Post $post) => $post->caredForBy($viewer))->pluck('id')->all() : [];

        return self::query()->where(fn (Builder $q) => $q->seenBy($viewer)->orWhereIn('posts.id', $stopped));
    }

    public function belongsToViewer(User $viewer): bool
    {
        return $this->user_id === $viewer->id;
    }

    /** Custodians look after what is written by or for their houses, elders and administrators after everything. Nobody decides on their own. */
    public function caredForBy(User $viewer): bool
    {
        return ! $this->belongsToViewer($viewer) && ($viewer->overseesAll()
            || ($this->user->person && $viewer->caresFor($this->user->person)) || ($this->house && $viewer->caresFor($this->house)));
    }

    /** The day and time as the family's clock shows it. */
    public function when(): ?Carbon
    {
        return $this->starts_at?->timezone(config('family.timezone'));
    }

    /** "Friday, 15 January 2027, 10:00", in the language of the reader. */
    public function whenText(): ?string
    {
        if (! $when = $this->when()) {
            return null;
        }
        $days = [__('Sunday'), __('Monday'), __('Tuesday'), __('Wednesday'), __('Thursday'), __('Friday'), __('Saturday')];

        return $days[$when->dayOfWeek].', '.$when->format('d/m/Y').($this->has_time ? ', '.$when->format('H:i') : '');
    }

    /** A gathering stays "coming" until its day is over. */
    public function isOver(): bool
    {
        return (bool) $this->when()?->endOfDay()->isPast();
    }

    /** How many announcements of others came since this member last opened the page. */
    public static function newFor(User $viewer): int
    {
        if (! config('family.news') || ! $viewer->isMember()) {
            return 0;
        }

        return self::query()->seenBy($viewer)->where('user_id', '!=', $viewer->id)->where('created_at', '>', $viewer->news_seen_at ?? $viewer->approved_at)->count();
    }

    /**
     * The houses a member can write to: their own line from the branch down to their parents, and the houses they look after.
     * Elders and administrators can write to every branch.
     *
     * @return array<int, string> by the id of the head
     */
    public static function housesFor(User $writer): array
    {
        $kinship = app(Kinship::class);
        $founder = $kinship->founder();
        $line = $writer->person_id ? $kinship->line($writer->person_id, $kinship->root()) : [];
        $at = array_search($founder, $line, true);
        $own = $at === false ? $line : array_slice($line, $at + 1);
        $branches = $founder && $writer->overseesAll() ? Person::findOrFail($founder)->children()->pluck('people.id')->all() : [];
        $ids = array_unique([...$own, ...$writer->custodianOf()->pluck('head_person_id')->all(), ...$branches]);

        return Person::whereIn('id', $ids)->has('children')->get()->reject->concealed()
            ->sortBy(fn (Person $person) => array_search($person->id, array_values($ids)))
            ->mapWithKeys(fn (Person $person) => [$person->id => $person->displayName()])->all();
    }
}
