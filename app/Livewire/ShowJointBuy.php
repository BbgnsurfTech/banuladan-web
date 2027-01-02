<?php

namespace App\Livewire;

use App\Enums\Note;
use App\Livewire\Concerns\InJointBuys;
use App\Livewire\Concerns\SlowsDown;
use App\Livewire\Concerns\TakesDown;
use App\Livewire\Concerns\Tells;
use App\Models\JointBuy;
use App\Notifications\FamilyMail;
use App\Support\Push;
use Closure;
use Livewire\Attributes\Locked;
use Livewire\Component;

class ShowJointBuy extends Component
{
    use InJointBuys, SlowsDown, TakesDown, Tells;

    #[Locked]
    public JointBuy $buy;

    public string $amount = '1';

    public string $done = '';

    public function hydrate(): void
    {
        $this->look();
    }

    public function mount(): void
    {
        $this->look();
        $this->amount = (string) ($this->mine()?->amount ?? 1);
    }

    /** Checked on every action too, because it can be taken down while someone reads it. */
    private function look(): void
    {
        $this->buy->load(['user.person', 'shares.user.person']);
        abort_unless($this->buy->seenBy(auth()->user()), 404);
    }

    private function mine()
    {
        return $this->buy->shares->firstWhere('user_id', auth()->id());
    }

    protected function shown(): array
    {
        return [$this->buy, route('market.together.show', $this->buy)];
    }

    /** Takes a part, or changes how much. */
    public function join(): void
    {
        abort_unless($this->buy->isShown(), 403);
        $this->validate(['amount' => 'required|integer|between:1,10000']);
        $this->slowDown('join-'.auth()->id(), 60, 'amount');
        $new = ! $this->mine();
        $this->buy->shares()->updateOrCreate(['user_id' => auth()->id()], ['amount' => (int) $this->amount]);
        $this->done = $new ? __('You are in. You pay nothing on this site.') : __('Saved.');
        $this->count($new);
    }

    public function leave(): void
    {
        abort_if($this->buy->closed_at, 403);
        $this->buy->shares()->where('user_id', auth()->id())->delete();
        $this->amount = '1';
        $this->done = __('You are no longer in it.');
        $this->count(false);
    }

    /** The one who started it takes somebody out, for example when they changed their mind. */
    public function remove(int $id): void
    {
        $this->ownOnly();
        $this->buy->shares()->findOrFail($id)->delete();
        $this->done = __('Taken out.');
        $this->count(false);
    }

    private function count(bool $joined): void
    {
        $first = $this->buy->settle();
        $this->look();
        if ($first) {
            $this->tellOthers(fn () => __('Enough relatives have joined. You can buy together now.'));
            $this->done = __('Enough relatives have joined. You can buy together now.');
        }
        // The one who started it hears of it once: that it is full, or that somebody joined.
        if (($first || $joined) && ! $this->buy->belongsToViewer(auth()->user()) && config('family.notify.market') && $this->buy->user->isMember()) {
            $line = fn () => $first ? __('Enough relatives have joined. You can buy together now.') : __('A relative joined what you buy together.');
            FamilyMail::deliver($this->buy->user, fn () => [
                'subject' => __('News about :title', ['title' => $this->buy->title]), 'lines' => [$line()],
                'button' => __('Open it'), 'url' => route('market.together.show', $this->buy),
            ], [Note::Mine, $line]);
        }
    }

    /** On their phones only, because many can have joined and a shared server sends few emails an hour. */
    private function tellOthers(Closure $text): void
    {
        $others = $this->buy->shares->pluck('user')->whereNotIn('id', [auth()->id(), $this->buy->user_id]);
        if (config('family.notify.market') && $others->isNotEmpty()) {
            rescue(fn () => Push::tell($others, Note::Mine, $text, route('market.together.show', $this->buy)));
        }
    }

    public function close(): void
    {
        $this->ownOnly();
        $this->buy->update(['closed_at' => now()]);
        $this->done = __('It is closed. Nobody can join any more.');
        $this->tellOthers(fn () => __('Something that you buy together was closed'));
    }

    public function open(): void
    {
        $this->ownOnly();
        $this->buy->update(['closed_at' => null]);
        $this->done = __('Relatives can join again.');
    }

    public function delete()
    {
        $this->ownOnly();
        $this->tellOthers(fn () => __('Something that you buy together was closed'));
        $this->buy->delete();
        $this->sayNext(__('Deleted.'));

        return $this->redirectRoute('market.together', navigate: true);
    }

    private function ownOnly(): void
    {
        abort_unless($this->buy->belongsToViewer(auth()->user()), 403);
    }

    public function render()
    {
        $viewer = auth()->user();

        return view('livewire.show-joint-buy', [
            'own' => $this->buy->belongsToViewer($viewer),
            'cares' => $this->buy->caredForBy($viewer),
            'mine' => $this->mine(),
            'share' => 'https://wa.me/?text='.rawurlencode(__('Let us buy together: :title', ['title' => $this->buy->title])."\n".route('market.together.show', $this->buy)),
        ])->title($this->buy->title);
    }
}
