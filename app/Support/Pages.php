<?php

namespace App\Support;

use App\Models\User;

/** The pages for members that are switched on, for the menu of the site and for the bars and screens on a phone. */
class Pages
{
    /** @return array<string, string> the words on the link, by the name of the route */
    public static function open(): array
    {
        $on = fn (string $switch, string $page, string $text) => config("family.$switch") ? [$page => $text] : [];

        return ['tree' => __('Family tree'), 'people' => __('Names'), 'related' => __('Relationships')]
            + (Answerer::open() ? ['ask' => __('Ask :helper', ['helper' => Assistant::name()])] : [])
            + ['branches' => __('Branches')]
            + $on('news', 'news', __('Family life')) + $on('voices', 'voices', __('Voices')) + $on('market', 'market', __('Market'))
            + $on('directory', 'skills', __('Skills')) + $on('opportunities', 'opportunities', __('Opportunities'))
            + $on('fund', 'fund', __('Support fund')) + $on('office', 'records', __('Records office'))
            + $on('ideas', 'ideas', __('Suggestions'));
    }

    /** What those who care for a house find besides. @return array<string, string> */
    public static function forDeciders(User $user): array
    {
        return $user->decides() && config('family.employment') ? ['employment' => __('Who has work')] : [];
    }

    /** What someone has to do for the family, for those who have a task. @return array<string, string> */
    public static function work(User $user): array
    {
        return ($user->decides() ? ['requests' => __('Requests')] : []) + self::forDeciders($user) + ($user->isAdmin() ? ['admin.overview' => __('Administration')] : []);
    }

    /**
     * The pages that are not in the first row of a menu, under a title each.
     *
     * @return array<string, array<string, string>>
     */
    public static function groups(): array
    {
        $some = fn (string ...$pages) => array_intersect_key(self::open(), array_flip($pages));

        return [
            __('The family') => $some('related', 'ask', 'branches', 'records'),
            __('Together') => $some('news', 'voices', 'market', 'skills', 'opportunities', 'fund', 'ideas'),
        ];
    }

    /** The reader is on this page, or on one that belongs to it. */
    public static function here(string $page): bool
    {
        return request()->routeIs(['admin.overview' => 'admin.*', 'tree' => 'tree*', 'market' => 'market*', 'news' => 'news*', 'voices' => 'voices*', 'branches' => 'branches*', 'opportunities' => ['opportunities*', 'guides']][$page] ?? $page);
    }

    /**
     * The bar at the bottom on a phone.
     *
     * @return array<string, array{string, bool}> the words and whether the reader is there, by the name of the route
     */
    public static function tabs(): array
    {
        $fourth = config('family.news') ? 'news' : 'related';
        $tabs = ['start' => [__('Home'), request()->routeIs('start')], 'tree' => [self::open()['tree'], self::here('tree')],
            'people' => [self::open()['people'], request()->routeIs('people', 'people.*')], $fourth => [self::open()[$fourth], self::here($fourth)]];

        return $tabs + ['more' => [__('More'), ! in_array(true, array_column($tabs, 1), true)]];
    }

    /** Where the arrow at the top on a phone goes when there is no page to go back to. */
    public static function up(): string
    {
        $name = (string) request()->route()?->getName();
        $up = ['people' => 'people', 'tree' => 'tree', 'news' => 'news', 'voices' => 'voices', 'market' => 'market', 'branches' => 'branches', 'opportunities' => 'opportunities', 'guides' => 'opportunities', 'fathers' => 'requests', 'admin' => 'admin.overview'][strtok($name, '.')] ?? 'more';

        if (in_array($name, ['passkeys', 'two-step'], true) || ($name === 'me' && request()->route('part'))) {
            $up = 'me';
            $name = '';
        }

        return route(auth()->user()?->isMember() ? ($up === $name ? 'more' : $up) : 'login');
    }
}
