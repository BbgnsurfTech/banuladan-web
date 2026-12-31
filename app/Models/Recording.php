<?php

namespace App\Models;

use App\Support\Kinship;
use App\Support\Voices;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A story, a name or a prayer in the voice of an elder, with who agreed to it and who may hear it. */
class Recording extends Model
{
    public const LANGUAGES = ['ha', 'en', 'ar', 'ff', 'other'];

    public const AUDIENCES = ['family', 'house', 'keepers'];

    protected $guarded = [];

    protected function casts(): array
    {
        return ['recorded_on' => 'date', 'consent_on' => 'date', 'size' => 'integer', 'seconds' => 'integer'];
    }

    protected static function booted(): void
    {
        static::deleted(fn (Recording $recording) => Voices::erase($recording->file));
    }

    /** Who speaks. */
    public function person(): BelongsTo
    {
        return $this->belongsTo(Person::class);
    }

    /** Who added it. */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** The head of the house that may hear it. */
    public function house(): BelongsTo
    {
        return $this->belongsTo(Person::class);
    }

    /** The keepers hear everything: who added it, who speaks, their custodian, elders and administrators. Others hear what is for them, and nothing of someone whose name is hidden. */
    public function scopeHeardBy(Builder $query, User $viewer): void
    {
        if ($viewer->overseesAll()) {
            return;
        }
        $query->where(fn (Builder $q) => $q->where('recordings.user_id', $viewer->id)
            ->orWhereIn('recordings.person_id', array_filter([$viewer->person_id, ...$viewer->house()]))
            ->orWhere(fn (Builder $q) => $q->whereHas('person', fn (Builder $person) => $person->where('name_hidden', false))
                ->where(fn (Builder $q) => $q->where('recordings.audience', 'family')
                    ->orWhere(fn (Builder $q) => $q->where('recordings.audience', 'house')->whereIn('recordings.house_id', self::housesOf($viewer))))));
    }

    /** The heads of those houses with recordings that this member belongs to or looks after. @return int[] */
    private static function housesOf(User $viewer): array
    {
        return once(function () use ($viewer) {
            $heads = self::where('audience', 'house')->whereNotNull('house_id')->distinct()->pluck('house_id')->all();
            $cares = $heads ? $viewer->house() : [];

            return array_values(array_filter($heads, fn (int $head) => in_array($head, $cares, true) || ($viewer->person_id && in_array($viewer->person_id, app(Kinship::class)->house([$head]), true))));
        });
    }

    public function heardByViewer(User $viewer): bool
    {
        return self::query()->heardBy($viewer)->whereKey($this->id)->exists();
    }

    /** Who may change it, keep a copy or take it away. Whoever speaks can always do so. */
    public function keptBy(User $viewer): bool
    {
        return $this->user_id === $viewer->id || ($viewer->person_id && $viewer->person_id === $this->person_id) || $viewer->caresFor($this->person);
    }

    /** @return array<string, string> */
    public static function languages(): array
    {
        return ['ha' => __('Hausa'), 'en' => __('English'), 'ar' => __('Arabic'), 'ff' => __('Fulfulde'), 'other' => __('Another language')];
    }

    /** "4:05" or "1:02:10". */
    public function length(): ?string
    {
        return $this->seconds ? preg_replace('/^0(?=\d)/', '', gmdate($this->seconds >= 3600 ? 'G:i:s' : 'i:s', $this->seconds)) : null;
    }

    public function audienceText(): string
    {
        return match ($this->audience) {
            'family' => __('Every member of the family'),
            'house' => $this->house ? __('Only the house of :name', ['name' => $this->house->displayName()]) : __('Only one house'),
            default => __('Only those who look after it'),
        };
    }
}
