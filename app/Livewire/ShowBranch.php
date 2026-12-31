<?php

namespace App\Livewire;

use App\Models\Custodian;
use App\Models\Person;
use App\Models\Post;
use App\Models\Recording;
use App\Models\User;
use App\Support\FrontPage;
use App\Support\Kinship;
use Illuminate\Support\Collection;
use Livewire\Attributes\Locked;
use Livewire\Component;

/** The page of one branch, or of a house inside it: who belongs to it, who looks after it, and what it shares. Every house has the same page. */
class ShowBranch extends Component
{
    #[Locked]
    public Person $person;

    public function mount(): void
    {
        abort_if($this->person->concealed() || ! $this->person->children()->exists(), 404);
    }

    /** Custodians of this house, or of a larger one that it is part of. */
    private function custodians(Kinship $kinship): Collection
    {
        $above = [$this->person->id, ...$kinship->ancestors($this->person->id)];

        return User::with('person')->whereNotNull('approved_at')->where('role', 'custodian')
            ->whereIn('id', Custodian::whereIn('head_person_id', $above)->select('user_id'))->get()
            ->sortBy(fn (User $user) => $user->shownName(), SORT_NATURAL | SORT_FLAG_CASE)->values();
    }

    public function render(Kinship $kinship)
    {
        $viewer = auth()->user();
        $below = $kinship->generations($this->person->id);
        $house = $kinship->house([$this->person->id]);
        $branches = FrontPage::load()->branches()->modelKeys();
        $founder = $kinship->founder();
        // Up to the branch, so that a reader sees where a smaller house belongs. The forefathers above it are shared by all.
        $line = $kinship->line($this->person->id, $kinship->root());
        $at = array_search($founder, $line, true);
        $line = $at === false ? [] : array_slice($line, $at + 1, -1);
        $above = Person::findMany($line)->sortBy(fn (Person $person) => array_search($person->id, $line))->reject->concealed();

        // News for this house or a house inside it, and what its members share with everyone.
        $posts = config('family.news') ? Post::query()->seenBy($viewer)->whereNull('stopped_at')->with(['user.person', 'house'])->withCount('comments')
            ->where(fn ($q) => $q->whereIn('house_id', array_keys($below))->orWhere(fn ($q) => $q->where('for_house', false)->whereHas('user', fn ($user) => $user->whereIn('person_id', $house)->whereHas('person', fn ($person) => $person->where('name_hidden', false))))) : null;
        $today = now(config('family.timezone'))->startOfDay()->utc();

        return view('livewire.show-branch', [
            'isBranch' => in_array($this->person->id, $branches, true),
            'above' => $above,
            'children' => $this->person->children()->withCount('children')->get(),
            'sizes' => fn (Person $child) => count($kinship->descendants($child->id)) + 1,
            'names' => count($below),
            'generations' => max($below) + 1,
            'members' => User::whereNotNull('approved_at')->whereIn('person_id', $house)->count(),
            'custodians' => $this->custodians($kinship),
            'coming' => $posts ? (clone $posts)->where('starts_at', '>=', $today)->orderBy('starts_at')->limit(3)->get() : collect(),
            'posts' => $posts ? $posts->where(fn ($q) => $q->whereNull('starts_at')->orWhere('starts_at', '<', $today))->latest('posts.id')->limit(6)->get() : collect(),
            'voices' => config('family.voices') ? Recording::query()->heardBy($viewer)->whereIn('person_id', $house)->with('person.parents')->latest('id')->limit(6)->get() : collect(),
            'writes' => config('family.news') && isset(Post::housesFor($viewer)[$this->person->id]),
            'belongs' => $viewer->overseesAll() || in_array($this->person->id, $viewer->house(), true) || ($viewer->person_id && in_array($viewer->person_id, $house, true)),
        ])->title(__('The house of :name', ['name' => $this->person->displayName()]));
    }
}
