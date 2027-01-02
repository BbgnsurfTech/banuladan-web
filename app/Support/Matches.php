<?php

namespace App\Support;

use App\Enums\Trade;
use App\Models\Shop;
use App\Models\Talent;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/** Finds the relatives who may have what a member is looking for, by the words alone. No AI is asked, so it costs nothing. */
class Matches
{
    /** Words of a request that say nothing about what is wanted. */
    private const EMPTY_WORDS = ['need', 'want', 'looking', 'some', 'someone', 'with', 'that', 'this', 'from', 'have', 'good', 'please', 'neman', 'nema', 'wani', 'wanda', 'mutum', 'domin', 'kuma', 'daga'];

    /** The beginnings of the words, so that "tailors" also finds "tailoring". @return string[] */
    public static function words(string $text): array
    {
        $words = array_filter(array_diff(explode(' ', Text::fold($text)), self::EMPTY_WORDS), fn ($word) => mb_strlen($word) >= 4);

        return array_slice(array_values(array_unique(array_map(fn ($word) => mb_substr($word, 0, max(4, mb_strlen($word) - 2)), $words))), 0, 8);
    }

    /** Adverts that fit, the best first, and then the newest. @return Collection<int, Shop> */
    public static function shops(string $text, ?Trade $trade, User $viewer, int $most = 4): Collection
    {
        $words = self::words($text);
        if (! $words && ! $trade) {
            return collect();
        }
        $points = fn (Shop $shop) => ($trade && $shop->trade === $trade ? 1 : 0) + 2 * count(array_filter($words, fn ($word) => str_contains($shop->search_text, ' '.$word)));

        return Shop::shown()->where('user_id', '!=', $viewer->id)
            ->where(fn (Builder $q) => self::anyOf($q, $words)->when($trade, fn ($q) => $q->orWhere('trade', $trade)))
            ->with(['user.person', 'wares'])->latest('id')->limit(100)->get()
            ->sortByDesc(fn (Shop $shop) => [$points($shop), $shop->id])->take($most)->values();
    }

    /** Members who wrote in the directory of skills that they can do it, each once. @return Collection<int, Talent> */
    public static function talents(string $text, User $viewer, int $most = 4): Collection
    {
        $words = self::words($text);
        if (! $words || ! config('family.directory')) {
            return collect();
        }

        return Talent::seenBy($viewer)->where('talents.user_id', '!=', $viewer->id)->whereIn('kind', ['skill', 'work'])
            ->where(fn (Builder $q) => self::anyOf($q, $words))
            ->with('user.person')->latest('id')->limit(50)->get()->unique('user_id')->take($most)->values();
    }

    private static function anyOf(Builder $query, array $words): Builder
    {
        foreach ($words as $word) {
            $query->orWhere('search_text', 'like', '% '.addcslashes($word, '%_\\').'%');
        }

        return $query;
    }
}
