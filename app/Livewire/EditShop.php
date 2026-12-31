<?php

namespace App\Livewire;

use App\Enums\Trade;
use App\Livewire\Concerns\AsksPhone;
use App\Livewire\Concerns\InMarket;
use App\Livewire\Concerns\KeepsDraft;
use App\Livewire\Concerns\Tells;
use App\Models\Shop;
use App\Models\Ware;
use App\Support\Pictures;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithFileUploads;
use RuntimeException;

/** A member writes an advert, and adds what they sell or do. */
class EditShop extends Component
{
    use AsksPhone, InMarket, KeepsDraft, Tells, WithFileUploads;

    #[Locked]
    public ?Shop $shop = null;

    /** @var array<string, ?string> */
    public array $about = ['name' => '', 'trade' => '', 'about' => '', 'town' => '', 'phone' => '', 'whatsapp' => ''];

    public $picture = null;

    /** @var array<string, ?string> the product or service in the second form */
    public array $ware = [];

    public $ware_picture = null;

    /** A new product that was being written when another one was opened to change it. */
    #[Locked]
    public array $held = [];

    /** The first form as it is saved, to see whether it was changed. */
    #[Locked]
    public string $start = '';

    /** The one being changed, or nothing for a new one. */
    #[Locked]
    public ?int $changing = null;

    public string $done = '';

    /** Counts what was saved, so that the picture boxes start empty again. */
    #[Locked]
    public int $round = 0;

    public function mount(): void
    {
        $this->clearWare();
        if ($this->shop?->exists) {
            abort_unless($this->shop->belongsToViewer(auth()->user()), 404);
            $this->about = array_map(fn ($value) => $value instanceof Trade ? $value->value : $value, $this->shop->only(array_keys($this->about)));
            $this->done = (string) session('done', '');
        } else {
            $this->shop = null;
            $profile = auth()->user()->profile;
            $this->about = [...$this->about, 'town' => $profile?->town, 'phone' => $profile?->phone, 'whatsapp' => $profile?->phone];
        }
        $this->openPhones();
        $this->start = $this->first();
        $this->openDraft();
    }

    private function first(): string
    {
        return md5(json_encode([array_map(strval(...), $this->about), $this->country]));
    }

    private static function written(array $ware): bool
    {
        return trim(($ware['name'] ?? '').($ware['price'] ?? '').($ware['about'] ?? '')) !== '';
    }

    protected function draftForm(): ?string
    {
        return 'shop-'.($this->shop?->id ?? 'new');
    }

    protected function draftData(): ?array
    {
        $about = $this->first() !== $this->start ? $this->only('about', 'country') : [];
        $ware = $this->shop && (self::written($this->ware) || $this->held) ? $this->only('ware', 'changing', 'held') : [];

        return [...$about, ...$ware] ?: null;
    }

    protected function useDraft(array $data): void
    {
        foreach (['about', 'country', 'ware'] as $part) {
            $this->$part = [...$this->$part, ...array_intersect_key($data[$part] ?? [], $this->$part)];
        }
        $this->held = $data['held'] ?? [];
        $this->changing = $this->shop?->wares()->whereKey($data['changing'] ?? 0)->value('id');
    }

    protected function startOver(): void
    {
        $this->reset('about', 'held', 'picture');
        $this->mount();
        $this->done = '';
    }

    protected function afterDraft()
    {
        $this->sayNext($this->keptWords());

        return $this->shop ? $this->redirectRoute('market.show', $this->shop, navigate: true) : $this->redirectRoute('market', navigate: true);
    }

    public function save()
    {
        $this->about = array_map(fn ($value) => trim((string) $value), $this->about);
        $data = $this->validate([
            'about.name' => 'required|string|max:80',
            'about.trade' => ['required', Rule::enum(Trade::class)],
            'about.about' => 'required|string|max:3000',
            'about.town' => 'nullable|string|max:80',
            'about.phone' => ['nullable', $this->isPhone('phone')],
            'about.whatsapp' => ['nullable', $this->isPhone('whatsapp')],
            'picture' => self::photo(),
        ], $this->words())['about'];
        $data = array_map(fn ($value) => $value === '' ? null : $value, $data);
        foreach (['phone', 'whatsapp'] as $key) {
            $data[$key] = $this->fullPhone($key, $data[$key]);
        }

        if (! $this->shop && Shop::where('user_id', auth()->id())->count() >= Shop::PER_MEMBER) {
            throw ValidationException::withMessages(['about.name' => __('You already have :count adverts. Change or delete one of them first.', ['count' => Shop::PER_MEMBER])]);
        }
        $new = ! $this->shop;
        $new && $this->forgetDraft();
        $old = $this->shop?->picture;
        if ($this->picture) {
            $data['picture'] = $this->store($this->picture, 'picture');
        }
        $this->shop ? $this->shop->update($data) : $this->shop = Shop::create([...$data, 'user_id' => auth()->id()]);
        if ($this->picture) {
            Pictures::erase($old);
            $this->reset('picture');
        }
        $this->round++;

        if ($new) {
            $this->start = $this->first();
            session()->flash('done', __('Your advert is in the market. Now add what you sell or do.'));

            return $this->redirect(route('market.edit', $this->shop).'#wares');
        }
        $this->about = [...$this->about, 'phone' => $data['phone'], 'whatsapp' => $data['whatsapp']];
        $this->openPhones();
        $this->start = $this->first();
        $this->storeDraft();
        $this->done = __('Saved.');

        return null;
    }

    private function openPhones(): void
    {
        foreach (['phone', 'whatsapp'] as $key) {
            $this->about[$key] = $this->openPhone($key, $this->about[$key]);
        }
    }

    public function removePicture(): void
    {
        Pictures::erase($this->shop->picture);
        $this->shop->update(['picture' => null]);
        $this->done = __('The picture is removed.');
        $this->round++;
    }

    public function saveWare(): void
    {
        abort_unless((bool) $this->shop, 404);
        $this->ware = array_map(fn ($value) => trim((string) $value), $this->ware);
        $data = $this->validate([
            'ware.kind' => 'required|in:product,service',
            'ware.name' => 'required|string|max:80',
            'ware.price' => 'nullable|string|max:60',
            'ware.about' => 'nullable|string|max:600',
            'ware_picture' => self::photo(),
        ], $this->words())['ware'];
        $data = array_map(fn ($value) => $value === '' ? null : $value, $data);
        $ware = $this->changing ? $this->find($this->changing) : null;
        if (! $ware && $this->shop->wares()->count() >= Shop::WARES) {
            throw ValidationException::withMessages(['ware.name' => __('An advert can show :count products and services. Delete one first.', ['count' => Shop::WARES])]);
        }
        $old = $ware?->picture;
        if ($this->ware_picture) {
            $data['picture'] = $this->store($this->ware_picture, 'ware_picture');
        }
        $ware ? $ware->update($data) : Ware::create([...$data, 'shop_id' => $this->shop->id]);
        if ($this->ware_picture) {
            Pictures::erase($old);
        }
        $this->clearWare();
        $this->storeDraft();
        $this->done = __('Saved.');
    }

    public function change(int $id): void
    {
        $ware = $this->find($id);
        $this->held = $this->changing ? $this->held : (self::written($this->ware) ? $this->ware : []);
        $held = $this->held;
        $this->clearWare();
        $this->held = $held;
        $this->changing = $id;
        $this->ware = $ware->only(['kind', 'name', 'price', 'about']);
    }

    public function removeWare(int $id): void
    {
        $this->find($id)->delete();
        if ($this->changing === $id) {
            $this->clearWare();
            $this->storeDraft();
        }
        $this->done = __('Deleted.');
    }

    public function clearWare(): void
    {
        $this->reset('ware_picture', 'changing');
        $this->ware = [...['kind' => 'product', 'name' => '', 'price' => '', 'about' => ''], ...$this->held];
        $this->held = [];
        $this->resetErrorBag();
        $this->round++;
    }

    public function setOpen(bool $open): void
    {
        $this->shop->update(['open' => $open]);
        $this->done = $open ? __('The advert is in the market again.') : __('The advert is hidden. Only you see it.');
    }

    public function delete()
    {
        $this->forgetDraft();
        $this->shop->delete();
        $this->sayNext(__('Your advert is deleted.'));

        return $this->redirectRoute('market', navigate: true);
    }

    private function find(int $id): Ware
    {
        return $this->shop->wares()->with('shop')->findOrFail($id);
    }

    private function store(UploadedFile $file, string $field): string
    {
        try {
            return Pictures::store($file, 1200);
        } catch (RuntimeException $e) {
            report($e);
            throw ValidationException::withMessages([$field => $e->getMessage()]);
        } finally {
            $file->delete();
        }
    }

    private static function photo(): array
    {
        return ['nullable', 'image', 'mimes:jpg,png,webp', 'max:4096', 'dimensions:max_width=4096,max_height=4096'];
    }

    private function words(): array
    {
        $photo = __('This picture could not be used. Try another one.');

        return [
            ...collect(['picture', 'ware_picture'])->crossJoin(['image', 'mimes', 'max', 'dimensions'])->mapWithKeys(fn ($pair) => [implode('.', $pair) => $photo])->all(),
        ];
    }

    public function render()
    {
        return view('livewire.edit-shop', [
            'wares' => $this->shop?->wares()->get() ?? collect(),
        ])->title($this->shop ? __('Change my advert') : __('Place an advert'));
    }
}
