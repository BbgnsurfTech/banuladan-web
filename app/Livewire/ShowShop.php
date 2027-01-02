<?php

namespace App\Livewire;

use App\Enums\Note;
use App\Livewire\Concerns\InMarket;
use App\Livewire\Concerns\SlowsDown;
use App\Livewire\Concerns\Tells;
use App\Models\Shop;
use App\Models\ShopQuestion;
use App\Notifications\FamilyMail;
use App\Support\Kinship;
use Livewire\Attributes\Locked;
use Livewire\Component;

class ShowShop extends Component
{
    use InMarket, SlowsDown, Tells;

    #[Locked]
    public Shop $shop;

    public string $question = '';

    /** @var array<int, string> the answers being written, by the id of the question */
    public array $answer = [];

    public string $reason = '';

    public string $done = '';

    public function hydrate(): void
    {
        $this->look();
    }

    public function mount(): void
    {
        $this->look();
    }

    /** Checked on every action too, because an advert can be taken down while someone reads it. */
    private function look(): void
    {
        $this->shop->load('user.person');
        abort_unless($this->shop->seenBy(auth()->user()), 404);
    }

    public function ask(): void
    {
        $viewer = auth()->user();
        abort_if($this->shop->belongsToViewer($viewer) || ! $this->shop->isShown(), 403);
        $this->question = trim($this->question);
        $this->validate(['question' => 'required|string|max:600']);
        $this->slowDown('ask-'.$viewer->id, 20, 'question');
        $this->shop->questions()->create(['user_id' => $viewer->id, 'question' => $this->question]);
        $this->reset('question');
        $this->done = __('Your question is on the page. The seller can answer it here.');

        if (config('family.notify.market')) {
            $shop = $this->shop;
            FamilyMail::deliver($shop->user, fn () => [
                'subject' => __('A question about :shop', ['shop' => $shop->name]),
                'lines' => [__('A relative asks something under your advert in the family market.')],
                'button' => __('Read and answer'),
                'url' => route('market.show', $shop),
            ], [Note::Mine, fn () => __('A question about your advert')]);
        }
    }

    public function reply(int $id): void
    {
        abort_unless($this->shop->belongsToViewer(auth()->user()), 403);
        $this->answer[$id] = trim($this->answer[$id] ?? '');
        $this->validate(["answer.$id" => 'required|string|max:600']);
        $question = $this->shop->questions()->with('user')->findOrFail($id);
        $question->update(['answer' => $this->answer[$id]]);
        unset($this->answer[$id]);
        $this->done = __('Your answer is on the page.');

        if (config('family.notify.market') && $question->user->isMember()) {
            $shop = $this->shop;
            FamilyMail::deliver($question->user, fn () => [
                'subject' => __('An answer from :shop', ['shop' => $shop->name]),
                'lines' => [__('The seller answered your question in the family market.')],
                'button' => __('Read the answer'),
                'url' => route('market.show', $shop),
            ], [Note::Mine, fn () => __('An answer to your question in the family market')]);
        }
    }

    /** By the one who asked, the seller, or someone who looks after the seller's house. */
    public function removeQuestion(int $id): void
    {
        $question = $this->shop->questions()->findOrFail($id);
        abort_unless($this->mayRemove($question), 403);
        $question->delete();
        $this->done = __('The question is deleted.');
    }

    public function takeDown(): void
    {
        abort_unless($this->shop->caredForBy(auth()->user()), 403);
        $this->reason = trim($this->reason);
        $this->validate(['reason' => 'required|string|max:250'], ['reason.required' => __('Write a short reason. The seller reads it.')]);
        $this->shop->update(['stopped_at' => now(), 'stopped_by_id' => auth()->id(), 'stopped_because' => $this->reason]);
        $this->reset('reason');
        $this->done = __('The advert is taken down. The seller can read your reason.');
        $shop = $this->shop;
        FamilyMail::deliver($shop->user, fn () => [
            'subject' => __('Your advert was taken down'),
            'lines' => [__('Members no longer see :shop in the family market. The reason:', ['shop' => $shop->name])],
            'quote' => $shop->stopped_because,
            'button' => __('Open my advert'),
            'url' => route('market.show', $shop),
        ], [Note::Mine, fn () => __('Your advert was taken down')]);
    }

    public function putBack(): void
    {
        abort_unless($this->shop->caredForBy(auth()->user()), 403);
        $this->shop->update(['stopped_at' => null, 'stopped_by_id' => null, 'stopped_because' => null]);
        $this->done = __('The advert is in the market again.');
    }

    private function mayRemove(ShopQuestion $question): bool
    {
        $viewer = auth()->user();

        return $question->user_id === $viewer->id || $this->shop->belongsToViewer($viewer) || $this->shop->caredForBy($viewer);
    }

    public function render(Kinship $kinship)
    {
        $viewer = auth()->user();
        $seller = $this->shop->user->person;

        return view('livewire.show-shop', [
            'wares' => $this->shop->wares()->get(),
            'questions' => $this->shop->questions()->with('user.person')->get(),
            'own' => $this->shop->belongsToViewer($viewer),
            'cares' => $this->shop->caredForBy($viewer),
            'relation' => $seller && $viewer->person_id && $viewer->person_id !== $seller->id && ! $seller->concealed() ? $kinship->term($viewer->person_id, $seller->id) : null,
            'mayRemove' => $this->mayRemove(...),
        ])->title($this->shop->name);
    }
}
