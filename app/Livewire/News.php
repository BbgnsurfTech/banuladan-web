<?php

namespace App\Livewire;

use App\Enums\Occasion;
use App\Livewire\Concerns\InNews;
use App\Models\Post;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/** Family life: what relatives announce, the gatherings to come, and old photographs. */
class News extends Component
{
    use InNews, WithPagination;

    #[Url]
    public string $list = 'all';

    public function mount(): void
    {
        auth()->user()->forceFill(['news_seen_at' => now()])->saveQuietly();
    }

    public function show(string $list): void
    {
        $this->list = $list;
        $this->resetPage();
    }

    public function render()
    {
        $viewer = auth()->user();
        $lists = ['all' => __('All news'), 'coming' => __('Coming up'), 'photographs' => __('Old photographs'), 'houses' => __('For my house'), 'mine' => __('Shared by me')]
            + ($viewer->decides() ? ['stopped' => __('Taken down')] : []);
        $this->list = isset($lists[$this->list]) ? $this->list : 'all';
        $today = now(config('family.timezone'))->startOfDay()->utc();

        $posts = Post::seenByOrCaredFor($viewer)->with(['user.person', 'house'])->withCount('comments');
        match ($this->list) {
            'coming' => $posts->whereNull('stopped_at')->where('starts_at', '>=', $today)->orderBy('starts_at'),
            'photographs' => $posts->whereNull('stopped_at')->where('kind', Occasion::Photograph),
            'houses' => $posts->whereNull('stopped_at')->where('for_house', true),
            'mine' => $posts->where('user_id', $viewer->id),
            'stopped' => $posts->whereNotNull('stopped_at'),
            default => $posts->whereNull('stopped_at'),
        };

        return view('livewire.news', ['posts' => $posts->latest('posts.id')->paginate(12), 'lists' => $lists])->title(__('Family life'));
    }
}
