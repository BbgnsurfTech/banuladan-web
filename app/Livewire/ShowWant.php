<?php

namespace App\Livewire;

use App\Enums\Note;
use App\Livewire\Concerns\InWants;
use App\Livewire\Concerns\SlowsDown;
use App\Livewire\Concerns\TakesDown;
use App\Livewire\Concerns\Tells;
use App\Models\User;
use App\Models\Want;
use App\Notifications\FamilyMail;
use App\Support\Matches;
use Closure;
use Livewire\Attributes\Locked;
use Livewire\Component;

/** One thing that a member is looking for. An offer is read only by the one who wrote it and the one who asked. */
class ShowWant extends Component
{
    use InWants, SlowsDown, TakesDown, Tells;

    #[Locked]
    public Want $want;

    public string $offer = '';

    /** The advert that goes with the offer. */
    public string $shop = '';

    /** @var array<int, string> the answers being written, by the id of the offer */
    public array $answer = [];

    public string $done = '';

    public function hydrate(): void
    {
        $this->look();
    }

    public function mount(): void
    {
        $this->look();
        $mine = $this->want->offers()->where('user_id', auth()->id())->first();
        $this->offer = (string) $mine?->offer;
        $this->shop = (string) ($mine ? $mine->shop_id : auth()->user()->shops()->shown()->where('trade', $this->want->trade)->value('id'));
    }

    /** Checked on every action too, because it can be taken down while someone reads it. */
    private function look(): void
    {
        $this->want->load('user.person');
        abort_unless($this->want->seenBy(auth()->user()), 404);
    }

    protected function shown(): array
    {
        return [$this->want, route('market.wanted.show', $this->want)];
    }

    /** Makes an offer, or changes the one that this member made. */
    public function help(): void
    {
        $viewer = auth()->user();
        abort_if($this->want->belongsToViewer($viewer) || ! $this->want->isShown(), 403);
        $this->offer = trim($this->offer);
        $this->validate(['offer' => 'required|string|max:1000']);
        $shop = $this->shop === '' ? null : $viewer->shops()->shown()->findOrFail($this->shop)->id;
        $this->slowDown('offer-'.$viewer->id, 30, 'offer');
        $offer = $this->want->offers()->updateOrCreate(['user_id' => $viewer->id], ['offer' => $this->offer, 'shop_id' => $shop]);
        $this->done = __('Your offer is with the one who asked. Nobody else reads it.');

        if ($offer->wasRecentlyCreated) {
            $this->tell($this->want->user, fn () => __('An offer for :title', ['title' => $this->want->title]), fn () => __('A relative can help with what you are looking for.'), fn () => __('Read the offer'));
        }
    }

    public function withdraw(): void
    {
        $this->want->offers()->where('user_id', auth()->id())->delete();
        $this->reset('offer');
        $this->done = __('Your offer is taken back.');
    }

    public function reply(int $id): void
    {
        $this->ownOnly();
        $this->answer[$id] = trim($this->answer[$id] ?? '');
        $this->validate(["answer.$id" => 'required|string|max:1000']);
        $offer = $this->want->offers()->with('user')->findOrFail($id);
        $offer->update(['answer' => $this->answer[$id]]);
        unset($this->answer[$id]);
        $this->done = __('Your answer is with the one who made the offer.');
        $this->tell($offer->user, fn () => __('An answer to your offer for :title', ['title' => $this->want->title]), fn () => __('The relative you offered to help has answered you.'), fn () => __('Read the answer'));
    }

    /** The search is over, and the one who made this offer hears that it was theirs. */
    public function choose(int $id): void
    {
        $this->ownOnly();
        $offer = $this->want->offers()->with('user')->findOrFail($id);
        $this->want->offers()->whereNotNull('chosen_at')->update(['chosen_at' => null]);
        $offer->update(['chosen_at' => now()]);
        $this->want->update(['found_at' => now()]);
        $this->done = __('You found it in the family. Now agree with each other on the price and the day.');
        $this->tell($offer->user, fn () => __('Your offer for :title was chosen', ['title' => $this->want->title]), fn () => __('A relative chose your offer. Agree with each other on the price and the day.'), fn () => __('Open it'));
    }

    public function found(): void
    {
        $this->ownOnly();
        $this->want->update(['found_at' => now()]);
        $this->done = __('It is no longer in the list.');
    }

    public function searchAgain(): void
    {
        $this->ownOnly();
        $this->want->offers()->update(['chosen_at' => null]);
        // It starts anew, or one without a last day could be over at once.
        $over = $this->want->isOver();
        $this->want->forceFill(['found_at' => null, 'ends_on' => $over ? null : $this->want->ends_on, 'created_at' => $over ? now() : $this->want->created_at])->save();
        $this->done = __('It is in the list again.');
    }

    public function delete()
    {
        $this->ownOnly();
        $this->want->delete();
        $this->sayNext(__('Deleted.'));

        return $this->redirectRoute('market.wanted', navigate: true);
    }

    private function ownOnly(): void
    {
        abort_unless($this->want->belongsToViewer(auth()->user()), 403);
    }

    /** The phone says the line without the name of what is wanted, because others may see the phone. */
    private function tell(User $to, Closure $subject, Closure $line, Closure $button): void
    {
        if (config('family.notify.market') && $to->isMember()) {
            FamilyMail::deliver($to, fn () => ['subject' => $subject(), 'lines' => [$line()], 'button' => $button(), 'url' => route('market.wanted.show', $this->want)], [Note::Mine, $line]);
        }
    }

    public function render()
    {
        $viewer = auth()->user();
        $own = $this->want->belongsToViewer($viewer);

        return view('livewire.show-want', [
            'own' => $own,
            'cares' => $this->want->caredForBy($viewer),
            'count' => $this->want->offers()->shown()->count(),
            'offers' => $own ? $this->want->offers()->shown()->with(['user.person', 'shop' => fn ($q) => $q->shown()->with(['user.person', 'wares', 'praises' => fn ($q) => $q->shown()->with('user.person')])])->get()->sortByDesc(fn ($offer) => (bool) $offer->chosen_at) : collect(),
            'mine' => $own ? null : $this->want->offers()->where('user_id', $viewer->id)->first(),
            'adverts' => $own ? [] : $viewer->shops()->shown()->pluck('name', 'id')->all(),
            'fits' => $own && $this->want->isShown() ? Matches::shops($this->want->title, $this->want->trade, $viewer) : collect(),
            'share' => 'https://wa.me/?text='.rawurlencode(__('A relative is looking for: :title', ['title' => $this->want->title])."\n".route('market.wanted.show', $this->want)),
        ])->title($this->want->title);
    }
}
