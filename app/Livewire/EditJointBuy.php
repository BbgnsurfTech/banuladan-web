<?php

namespace App\Livewire;

use App\Enums\Trade;
use App\Livewire\Concerns\AsksPhone;
use App\Livewire\Concerns\InJointBuys;
use App\Livewire\Concerns\KeepsDraft;
use App\Livewire\Concerns\SlowsDown;
use App\Livewire\Concerns\Tells;
use App\Models\JointBuy;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;
use Livewire\Component;

/** A member starts buying something together. Once others have joined, the price and the amount stay as they were. */
class EditJointBuy extends Component
{
    use AsksPhone, InJointBuys, KeepsDraft, SlowsDown, Tells;

    private const FIXED = ['title', 'trade', 'unit', 'target', 'price', 'price_alone'];

    #[Locked]
    public ?JointBuy $buy = null;

    /** @var array<string, ?string> */
    public array $about = ['title' => '', 'trade' => '', 'about' => '', 'town' => '', 'unit' => '', 'target' => '', 'price' => '', 'price_alone' => '', 'ends_on' => '', 'whatsapp' => ''];

    /** How much the one who starts takes. */
    public string $own = '1';

    #[Locked]
    public bool $fixed = false;

    #[Locked]
    public string $start = '';

    public function mount(): void
    {
        if ($this->buy?->exists) {
            abort_unless($this->buy->belongsToViewer(auth()->user()), 404);
            $this->about = [...array_map(strval(...), $this->buy->only('title', 'about', 'town', 'unit', 'target', 'price', 'price_alone', 'whatsapp')), 'trade' => $this->buy->trade->value, 'ends_on' => $this->buy->ends_on->format('Y-m-d')];
            $this->fixed = $this->joined();
        } else {
            $this->buy = null;
            $profile = auth()->user()->profile;
            $this->about = [...$this->about, 'town' => (string) $profile?->town, 'whatsapp' => (string) $profile?->phone];
        }
        $this->about['whatsapp'] = $this->openPhone('whatsapp', $this->about['whatsapp']);
        $this->start = $this->now();
        $this->openDraft();
    }

    private function joined(): bool
    {
        return $this->buy->shares()->where('user_id', '!=', $this->buy->user_id)->exists();
    }

    private function now(): string
    {
        return md5(json_encode([array_map(strval(...), $this->about), $this->country]));
    }

    /** Only a new one is kept as a draft. A change is short. */
    protected function draftForm(): ?string
    {
        return $this->buy ? null : 'together-new';
    }

    protected function draftData(): ?array
    {
        return $this->now() !== $this->start ? $this->only('about', 'country', 'own') : null;
    }

    protected function useDraft(array $data): void
    {
        foreach (['about', 'country'] as $part) {
            $this->$part = [...$this->$part, ...array_intersect_key($data[$part] ?? [], $this->$part)];
        }
        $this->own = (string) ($data['own'] ?? $this->own);
    }

    protected function startOver(): void
    {
        $this->reset('about', 'own');
        $this->mount();
    }

    protected function afterDraft()
    {
        $this->sayNext($this->keptWords());

        return $this->redirectRoute('market.together', navigate: true);
    }

    public function save()
    {
        $viewer = auth()->user();
        $this->about = array_map(fn ($value) => trim((string) $value), $this->about);
        // People write 62,000 and not 62000.
        foreach (['target', 'price', 'price_alone'] as $number) {
            $this->about[$number] = preg_replace('/[\s,.]+/', '', $this->about[$number]);
        }
        $data = $this->validate([
            'about.title' => 'required|string|max:120',
            'about.trade' => ['required', Rule::enum(Trade::class)],
            'about.about' => 'required|string|max:1500',
            'about.town' => 'nullable|string|max:80',
            'about.unit' => 'required|string|max:30',
            'about.target' => 'required|integer|between:2,10000',
            'about.price' => 'required|integer|between:1,1000000000',
            'about.price_alone' => 'nullable|integer|between:1,1000000000|gt:about.price',
            'about.ends_on' => ['required', 'date_format:Y-m-d', ...$this->buy ? [] : ['after_or_equal:'.now(config('family.timezone'))->format('Y-m-d')], 'before:+1 year'],
            'about.whatsapp' => ['required', $this->isPhone('whatsapp')],
            'own' => $this->buy ? 'nullable' : 'required|integer|between:0,10000',
        ], ['about.ends_on.after_or_equal' => __('This day is already over.'), 'about.price_alone.gt' => __('Buying alone has to cost more than buying together.')])['about'];
        $data = array_map(fn ($value) => $value === '' ? null : $value, $data);
        $data['whatsapp'] = $this->fullPhone('whatsapp', $data['whatsapp']);

        if ($this->buy) {
            // Somebody may have joined while this page was open.
            $this->buy->update($this->joined() ? array_diff_key($data, array_flip(self::FIXED)) : $data);
            $this->buy->settle();
            $this->sayNext(__('Saved.'));
        } else {
            if (JointBuy::shown()->where('user_id', $viewer->id)->count() >= JointBuy::PER_MEMBER) {
                throw ValidationException::withMessages(['about.title' => __('You already have :count of these open. Close one of them first.', ['count' => JointBuy::PER_MEMBER])]);
            }
            $this->slowDown('together-'.$viewer->id, 20, 'about.title');
            $this->forgetDraft();
            $this->buy = JointBuy::create([...$data, 'user_id' => $viewer->id]);
            if ((int) $this->own > 0) {
                $this->buy->shares()->create(['user_id' => $viewer->id, 'amount' => (int) $this->own]);
                $this->buy->settle();
            }
            $this->sayNext(__('Relatives can join now. Share it, so that it fills up sooner.'));
        }

        return $this->redirectRoute('market.together.show', $this->buy, navigate: true);
    }

    public function render()
    {
        return view('livewire.edit-joint-buy')->title($this->buy ? __('Change what we buy together') : __('Start buying together'));
    }
}
