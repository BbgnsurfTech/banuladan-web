<?php

namespace App\Livewire;

use App\Enums\Employment;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/** Who has work and who is looking for it, for those who care for a house. A custodian sees the houses they look after. */
class WhoWorks extends Component
{
    use WithPagination;

    /** "working", "not", "none" for no answer yet, or one Employment. Empty for everyone. */
    #[Url]
    public string $show = '';

    #[Url(as: 'q')]
    public string $search = '';

    public function boot(): void
    {
        abort_unless(config('family.employment') && auth()->user()?->decides(), 403);
    }

    public function updated(): void
    {
        $this->resetPage();
    }

    /** The members this person cares for. */
    private function members(): Builder
    {
        $user = auth()->user();

        return User::query()->whereNotNull('approved_at')->whereHas('person', fn (Builder $q) => $user->overseesAll() ?: $q->whereIntegerInRaw('people.id', $user->house()));
    }

    private function narrowed(): Builder
    {
        $is = fn (array $wanted) => $this->members()->whereHas('profile', fn (Builder $q) => $q->whereIn('employment', $wanted));

        return match (true) {
            $this->show === 'working' => $is(Employment::working()),
            $this->show === 'not' => $is(Employment::notWorking()),
            $this->show === 'none' => $this->members()->whereDoesntHave('profile', fn (Builder $q) => $q->whereNotNull('employment')),
            Employment::tryFrom($this->show) !== null => $is([Employment::from($this->show)]),
            default => $this->members(),
        };
    }

    public function render()
    {
        $counts = $this->members()->leftJoin('profiles', 'profiles.user_id', '=', 'users.id')->selectRaw('profiles.employment as answer, count(*) as many')->groupBy('profiles.employment')->toBase()->pluck('many', 'answer');
        $sum = fn (array $these) => (int) $counts->only(array_column($these, 'value'))->sum();

        $members = $this->narrowed()->with(['person.parents.parents', 'profile'])
            ->when(trim($this->search) !== '', fn (Builder $q) => $q->whereHas('person', fn (Builder $p) => $p->search($this->search)))
            ->join('people', 'people.id', '=', 'users.person_id')->select('users.*')->orderBy('people.name')->orderBy('people.record_no')->paginate(24);

        return view('livewire.who-works', ['members' => $members, 'counts' => $counts, 'total' => (int) $counts->sum(), 'tiles' => [
            'working' => [__('Have work'), $sum(Employment::working())],
            'not' => [__('Have no work'), $sum(Employment::notWorking())],
            'looking' => [__('Looking for work'), $sum([Employment::Looking])],
            'none' => [__('No answer yet'), (int) ($counts->sum() - $counts->only(array_column(Employment::cases(), 'value'))->sum())],
        ]])->title(__('Who has work'));
    }
}
