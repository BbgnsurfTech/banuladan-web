<?php

namespace App\Http\Controllers;

use App\Models\Post;
use App\Models\User;
use App\Support\Pages;
use App\Support\Pictures;
use Illuminate\Contracts\View\View;

/** The two screens that only the installed app links to: its home, and everything that has no place in the bar at the bottom. */
class StartController extends Controller
{
    public function start(): View
    {
        $user = auth()->user();
        $open = Pages::open();
        $posts = fn () => Post::query()->seenBy($user)->whereNull('stopped_at')->with(['user.person', 'house'])->withCount('comments');
        $actions = array_filter([
            $user->person ? ['place', route('tree', ['show' => $user->person->record_no]), __('Where I am')] : null,
            ['related', route('related'), $open['related']],
            isset($open['ask']) ? ['ask', route('ask'), $open['ask']] : null,
            isset($open['news']) ? ['share', route('news.new'), __('Share news')] : null,
            ...array_map(fn (string $page) => isset($open[$page]) ? [$page, route($page), $open[$page]] : null, ['branches', 'voices', 'market', 'skills', 'opportunities', 'records']),
        ]);

        return view('app.start', [...$this->reader($user), 'actions' => array_slice($actions, 0, 8), 'waiting' => $user->requestsWaiting(),
            'coming' => isset($open['news']) ? $posts()->where('starts_at', '>=', now(config('family.timezone'))->startOfDay()->utc())->orderBy('starts_at')->limit(5)->get() : collect(),
            'news' => isset($open['news']) ? $posts()->latest('id')->limit(3)->get() : collect()]);
    }

    public function more(): View
    {
        $user = auth()->user();
        $open = Pages::open();
        $some = fn (array $pages) => array_intersect_key($open, array_flip($pages));

        return view('app.more', [...$this->reader($user), 'waiting' => $user->requestsWaiting(), 'fresh' => Post::newFor($user), 'groups' => [
            __('The family') => $some(['related', 'ask', 'branches', 'records']),
            __('Together') => $some(['news', 'voices', 'market', 'skills', 'opportunities', 'fund', 'ideas']),
            __('Your work') => ($user->decides() ? ['requests' => __('Requests')] : []) + Pages::forDeciders($user) + ($user->isAdmin() ? ['admin.overview' => __('Administration')] : []),
        ]]);
    }

    /** @return array<string, mixed> */
    private function reader(User $user): array
    {
        return ['user' => $user, 'person' => $user->person, 'face' => $user->person ? app(Pictures::class)->of($user->person) : null];
    }
}
