<?php

namespace App\Models;

use App\Enums\Trade;
use App\Models\Concerns\LookedAfter;
use App\Support\Text;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** What a member is looking for. Relatives who have it or can do it make an offer, which only the two of them read. */
class Want extends Model
{
    use LookedAfter;

    /** Without a last day it is shown for this many days. */
    public const DAYS = 30;

    /** So many can be open at the same time. */
    public const PER_MEMBER = 10;

    protected $guarded = [];

    protected $attributes = ['about' => null, 'town' => null, 'ends_on' => null, 'found_at' => null, 'stopped_at' => null, 'stopped_because' => null];

    protected function casts(): array
    {
        return ['trade' => Trade::class, 'ends_on' => 'date:Y-m-d', 'found_at' => 'datetime', 'stopped_at' => 'datetime'];
    }

    protected static function booted(): void
    {
        static::saving(function (Want $want) {
            $words = [$want->title, $want->about, $want->town, ...array_map(fn ($locale) => $want->trade->label($locale), array_keys(config('family.locales')))];
            $want->search_text = ' '.Text::fold(implode(' ', array_filter($words)));
        });
    }

    public function offers(): HasMany
    {
        return $this->hasMany(WantOffer::class)->orderBy('id');
    }

    /** What members can still help with. */
    public function scopeShown(Builder $query): void
    {
        $query->standing()->whereNull('found_at')
            ->where(fn (Builder $q) => $q->whereDate('ends_on', '>=', self::today())
                ->orWhere(fn (Builder $q) => $q->whereNull('ends_on')->where('wants.created_at', '>', now()->subDays(self::DAYS))));
    }

    public function scopeSearch(Builder $query, string $text): void
    {
        foreach (array_filter(explode(' ', Text::fold($text))) as $word) {
            $query->where('search_text', 'like', '% '.addcslashes($word, '%_\\').'%');
        }
    }

    public function isOver(): bool
    {
        return $this->ends_on ? $this->ends_on->format('Y-m-d') < self::today() : $this->created_at->lt(now()->subDays(self::DAYS));
    }

    public function isShown(): bool
    {
        return ! $this->stopped_at && ! $this->found_at && ! $this->isOver() && $this->user->isMember();
    }
}
