<?php

namespace App\Livewire;

use App\Enums\Occasion;
use App\Livewire\Concerns\InNews;
use App\Livewire\Concerns\KeepsDraft;
use App\Livewire\Concerns\SlowsDown;
use App\Livewire\Concerns\Tells;
use App\Models\Post;
use App\Support\Announcer;
use App\Support\Answerer;
use App\Support\Assistant;
use App\Support\Pictures;
use App\Support\Push;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithFileUploads;
use RuntimeException;

/** A member shares news. It can be written in one language or in several, and the AI can write a first version. */
class EditPost extends Component
{
    use InNews, KeepsDraft, SlowsDown, Tells, WithFileUploads;

    #[Locked]
    public ?Post $post = null;

    public string $kind = '';

    /** @var array<string, array{title: string, text: string}> */
    public array $texts = [];

    /** Empty for the whole family, or else the id of the head of a house. */
    public string $house = '';

    public string $day = '';

    public string $time = '';

    public string $place = '';

    public bool $replies = false;

    public $picture = null;

    /** What the AI makes an announcement from. */
    public string $facts = '';

    public string $missing = '';

    public string $done = '';

    public string $problem = '';

    public function mount(): void
    {
        $this->texts = array_fill_keys(array_keys(config('family.locales')), ['title' => '', 'text' => '']);
        if (! $this->post?->exists) {
            $this->post = null;
            $kind = Occasion::tryFrom((string) request()->query('kind'));
            $this->kind = $kind->value ?? '';
            $house = (string) request()->query('house');
            $this->house = isset(Post::housesFor(auth()->user())[(int) $house]) ? $house : '';
            $this->openDraft();

            return;
        }
        abort_unless($this->post->belongsToViewer(auth()->user()), 404);
        $this->texts = [...$this->texts, ...array_intersect_key($this->post->texts, $this->texts)];
        $this->fill([
            'kind' => $this->post->kind->value, 'house' => $this->post->for_house ? (string) $this->post->house_id : '', 'place' => (string) $this->post->place, 'replies' => $this->post->replies,
            'day' => (string) $this->post->when()?->format('Y-m-d'), 'time' => (string) $this->post->when()?->format('H:i'),
        ]);
    }

    public function updatedKind(): void
    {
        $this->replies = $this->kind === Occasion::Gathering->value;
    }

    protected function draftForm(): ?string
    {
        return $this->post ? null : 'post-new';
    }

    protected function draftData(): ?array
    {
        $written = trim($this->facts.$this->place.implode('', array_map(fn ($text) => is_array($text) ? implode('', array_filter($text, is_string(...))) : '', $this->texts)));

        return $written === '' ? null : $this->only('kind', 'texts', 'house', 'day', 'time', 'place', 'replies', 'facts');
    }

    protected function useDraft(array $data): void
    {
        $this->texts = [...$this->texts, ...array_intersect_key($data['texts'] ?? [], $this->texts)];
        $this->fill(array_intersect_key($data, array_flip(['kind', 'house', 'day', 'time', 'place', 'replies', 'facts'])));
    }

    protected function startOver(): void
    {
        $this->reset('kind', 'texts', 'house', 'day', 'time', 'place', 'replies', 'facts', 'missing', 'picture');
        $this->mount();
    }

    protected function afterDraft()
    {
        $this->sayNext($this->keptWords());

        return $this->redirectRoute('news', navigate: true);
    }

    /** Fills the form. Nothing is shared until the member has read it and presses the button. */
    public function compose(): void
    {
        abort_unless(Answerer::open(), 404);
        $this->facts = trim($this->facts);
        $this->validate(['kind' => ['required', Rule::enum(Occasion::class)], 'facts' => 'required|string|max:2000'],
            ['kind.required' => __('First choose what kind of news it is.'), 'facts.required' => __('Write the facts first.')]);
        if (! Answerer::spend(auth()->user())) {
            $this->addError('facts', __('You have used :helper as often as you can for one day. Please come back tomorrow.', ['helper' => Assistant::name()]));

            return;
        }

        try {
            $draft = Announcer::draft(Occasion::from($this->kind), $this->facts);
        } catch (RuntimeException $e) {
            $this->problem = Answerer::failed(auth()->user(), $e);

            return;
        }
        $this->texts = [...$this->texts, ...array_intersect_key($draft['texts'], $this->texts)];
        $this->missing = $draft['missing'];
        $this->post || $this->storeDraft();
        $this->done = __('The words are in the form. Read them and correct them before you share.');
    }

    public function save()
    {
        $this->texts = array_map(fn ($text) => ['title' => trim((string) ($text['title'] ?? '')), 'text' => trim((string) ($text['text'] ?? ''))], array_intersect_key($this->texts, config('family.locales')));
        $this->place = trim($this->place);
        $houses = Post::housesFor(auth()->user());
        // A house that the writer chose before may stay, also when they no longer look after it.
        $houses += $this->post?->house_id ? [$this->post->house_id => ''] : [];

        $rules = [
            'kind' => ['required', Rule::enum(Occasion::class)],
            'house' => ['nullable', Rule::in(array_map(strval(...), array_keys($houses)))],
            'day' => [$this->kind === Occasion::Gathering->value || $this->replies || $this->time !== '' ? 'required' : 'nullable', 'date_format:Y-m-d'],
            'time' => 'nullable|date_format:H:i',
            'place' => 'nullable|string|max:160',
            'picture' => [$this->kind === Occasion::Photograph->value && ! $this->post?->picture ? 'required' : 'nullable', 'image', 'mimes:jpg,png,webp', 'max:4096', 'dimensions:max_width=4096,max_height=4096'],
        ];
        $written = array_filter($this->texts, fn (array $text) => $text['title'].$text['text'] !== '');
        foreach (array_keys($written ?: [app()->getLocale() => 1]) as $code) {
            $rules["texts.$code.title"] = 'required|string|max:120';
            $rules["texts.$code.text"] = 'required|string|max:4000';
        }
        $photo = __('This picture could not be used. Try another one.');
        $this->validate($rules, [
            'kind.required' => __('First choose what kind of news it is.'), 'day.required' => __('Choose the day.'), 'picture.required' => __('Choose the photograph first.'),
            'picture.image' => $photo, 'picture.mimes' => $photo, 'picture.max' => $photo, 'picture.dimensions' => $photo,
        ]);
        $this->post || $this->slowDown('post-'.auth()->id(), 20, 'kind');

        $data = [
            'kind' => $this->kind, 'texts' => $written, 'for_house' => $this->house !== '', 'house_id' => $this->house === '' ? null : (int) $this->house,
            'starts_at' => $this->day === '' ? null : Carbon::createFromFormat('Y-m-d H:i', $this->day.' '.($this->time ?: '00:00'), config('family.timezone'))->utc(),
            'has_time' => $this->day !== '' && $this->time !== '',
            'place' => $this->place ?: null, 'replies' => $this->replies,
        ];
        $old = $this->post?->picture;
        if ($this->picture) {
            try {
                $data['picture'] = Pictures::store($this->picture, 1600);
            } catch (RuntimeException $e) {
                report($e);
                throw ValidationException::withMessages(['picture' => $e->getMessage()]);
            } finally {
                $this->picture->delete();
            }
        }
        $new = ! $this->post;
        $new && $this->forgetDraft();
        $new ? $this->post = Post::create([...$data, 'user_id' => auth()->id()]) : $this->post->update($data);
        if ($this->picture) {
            Pictures::erase($old);
        }
        $post = $this->post;
        $new && defer(fn () => rescue(function () use ($post) {
            Push::news($post);
            Push::send(10);
        }));
        $this->sayNext($new ? __('Your relatives can read it now.') : __('Saved.'));

        return $this->redirectRoute('news.show', $this->post, navigate: true);
    }

    public function removePicture(): void
    {
        abort_unless($this->post && $this->post->kind !== Occasion::Photograph, 403);
        Pictures::erase($this->post->picture);
        $this->post->update(['picture' => null]);
        $this->done = __('The picture is removed.');
    }

    public function render()
    {
        $houses = Post::housesFor(auth()->user());
        if ($this->post?->for_house && $this->post->house && ! isset($houses[$this->post->house_id])) {
            $houses[$this->post->house_id] = $this->post->house->displayName();
        }

        return view('livewire.edit-post', [
            'houses' => $houses,
            'kinds' => Occasion::options(),
            'ai' => Answerer::open(),
            'service' => config('family.ai.providers.'.(Assistant::service()['provider'] ?? '').'.name'),
        ])->title($this->post ? __('Change my announcement') : __('Share news'));
    }
}
