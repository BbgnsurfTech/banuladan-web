<?php

namespace App\Support;

use App\Models\Change;
use App\Models\JointBuy;
use App\Models\NameSpelling;
use App\Models\Opening;
use App\Models\Person;
use App\Models\Post;
use App\Models\Shop;
use App\Models\User;
use App\Models\Want;
use App\Notifications\FamilyMail;
use Closure;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\URL;

/**
 * Once a week, what is new in the family, by email. Upkeep sends it in small groups, because a shared server may only
 * send so many emails an hour. A member who has nothing new to read gets nothing.
 */
class Weekly
{
    /** In the family's time zone. */
    public const HOUR = 8;

    /** Rows of one kind. The rest is on the site. */
    private const ROWS = 8;

    /** After this many days it is no longer sent, and waits for the next week. */
    private const LATE = 3;

    /** The last time that the chosen day began for the email. */
    public static function moment(): Carbon
    {
        $moment = now(config('family.timezone'))->setTime(self::HOUR, 0);
        $moment->subDays(($moment->dayOfWeek - (int) config('family.weekly_day') + 7) % 7);

        return ($moment->isFuture() ? $moment->subWeek() : $moment)->utc();
    }

    /** Called every quarter of an hour at most. Returns how many emails went out. */
    public static function send(): int
    {
        $moment = self::moment();
        if (! config('family.weekly') || $moment->lt(now()->subDays(self::LATE))) {
            return 0;
        }
        $sent = $failed = 0;
        $most = max(1, intdiv((int) config('family.weekly_hourly'), 4));
        $members = User::whereNotNull('approved_at')->whereNotNull('email_verified_at')->where('weekly_email', true)
            ->whereRaw('coalesce(weekly_sent_at, approved_at) < ?', [$moment->format('Y-m-d H:i:s')])->lazyById(100);

        foreach ($members as $member) {
            if ($sent >= $most || $failed >= 3) {
                break;
            }
            if (Cache::has('weekly.failed.'.$member->id)) {
                continue;
            }
            $before = $member->weekly_sent_at;
            // First, so that nobody gets it twice when this is cut off halfway.
            $member->forceFill(['weekly_sent_at' => now()])->save();
            $news = self::for($member, max($before ?? $member->approved_at, $moment->copy()->subDays(8)));
            if (! $news) {
                continue;
            }
            if (FamilyMail::deliver($member, $news)) {
                $sent++;
            } else {
                $failed++;
                $member->forceFill(['weekly_sent_at' => $before])->save();
                Cache::put('weekly.failed.'.$member->id, true, now()->addHours(6));
            }
        }

        return $sent;
    }

    /** The email with what this member may read and did not write, or null when nothing is new. */
    public static function for(User $member, Carbon $since): ?Closure
    {
        $people = self::people($since);
        $posts = config('family.news') ? Post::query()->seenBy($member)->where('user_id', '!=', $member->id)->where('created_at', '>=', $since)->latest('id')->get() : collect();
        $shops = config('family.market') ? Shop::query()->shown()->where('user_id', '!=', $member->id)->where('created_at', '>=', $since)->latest('id')->get() : collect();
        $openings = config('family.opportunities') ? Opening::query()->shown()->where('user_id', '!=', $member->id)->where('openings.created_at', '>=', $since)->latest('id')->get() : collect();
        $wants = config('family.market') && config('family.wants') ? Want::query()->shown()->where('user_id', '!=', $member->id)->where('wants.created_at', '>=', $since)->latest('id')->get() : collect();
        $buys = config('family.market') && config('family.joint_buys') ? JointBuy::query()->shown()->where('user_id', '!=', $member->id)->where('created_at', '>=', $since)->latest('id')->get() : collect();
        if ($people->isEmpty() && $posts->isEmpty() && $shops->isEmpty() && $wants->isEmpty() && $buys->isEmpty() && $openings->isEmpty()) {
            return null;
        }

        return fn () => [
            'subject' => __('This week in the :family family', ['family' => config('family.name')]),
            'lines' => [__('Here is what is new since the last email.')],
            'sections' => array_values(array_filter([
                self::section(__('Family life'), $posts, route('news'), fn (Post $post) => [$post->words()['title'], implode(', ', array_filter([$post->kind->label(), $post->whenText()])), route('news.show', $post)]),
                self::section(__('New names in the record'), $people, route('people'), fn (Person $person) => [self::name($person), self::childOf($person), route('people.show', $person)]),
                self::section(__('New opportunities'), $openings, route('opportunities'), fn (Opening $opening) => [$opening->title, implode(', ', array_filter([$opening->kind->label(), $opening->closes_on ? __('Last day: :day', ['day' => $opening->closes_on->format('d/m/Y')]) : null])), route('opportunities.show', $opening)]),
                self::section(__('New in the family market'), $shops, route('market'), fn (Shop $shop) => [$shop->name, $shop->trade->label(), route('market.show', $shop)]),
                self::section(__('Relatives are looking for'), $wants, route('market.wanted'), fn (Want $want) => [$want->title, implode(', ', array_filter([$want->trade->label(), $want->town])), route('market.wanted.show', $want)]),
                self::section(__('Buy together'), $buys, route('market.together'), fn (JointBuy $buy) => [$buy->title, __('Last day: :day', ['day' => $buy->ends_on->format('d/m/Y')]), route('market.together.show', $buy)]),
            ])),
            'button' => __('Open the site'), 'url' => route('home'),
            'stop' => URL::signedRoute('weekly.stop', $member),
        ];
    }

    /** People added by hand or by a suggestion. A whole imported list is not news, and hidden names never go into an email. */
    private static function people(Carbon $since): Collection
    {
        $new = Change::where('subject_type', (new Person)->getMorphClass())->where('action', 'created')->where('created_at', '>=', $since)
            ->where(fn ($q) => $q->whereNull('reason')->orWhere('reason', 'not like', 'Import of %'))->select('subject_id');

        return Person::whereIn('id', $new)->where('name_hidden', false)->with('parents')->latest('id')->get();
    }

    private static function name(Person $person): string
    {
        return app()->getLocale() === 'ha-Arab' ? NameSpelling::ajami($person->name) : $person->name;
    }

    private static function childOf(Person $person): string
    {
        $parent = $person->parents->firstWhere('name_hidden', false);

        return $parent ? __(['m' => 'Son of :name', 'f' => 'Daughter of :name'][$person->sex] ?? 'Child of :name', ['name' => self::name($parent)]) : '';
    }

    /** @return ?array{title: string, rows: array<int, array{0: string, 1: string, 2: string}>, more: int, url: string} */
    private static function section(string $title, Collection $all, string $url, callable $row): ?array
    {
        return $all->isEmpty() ? null : ['title' => $title, 'rows' => $all->take(self::ROWS)->map($row)->values()->all(), 'more' => max(0, $all->count() - self::ROWS), 'url' => $url];
    }
}
