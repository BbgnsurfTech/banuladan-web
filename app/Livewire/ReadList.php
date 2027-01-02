<?php

namespace App\Livewire;

use App\Livewire\Concerns\KeepsDraft;
use App\Livewire\Concerns\SlowsDown;
use App\Livewire\Concerns\Tells;
use App\Livewire\Concerns\TellsCustodians;
use App\Models\ChangeRequest;
use App\Models\Person;
use App\Support\Answerer;
use App\Support\Assistant;
use App\Support\NameList;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithFileUploads;
use RuntimeException;

/** A whole family list at once: the AI copies the names, the member looks them over, and a custodian decides. */
class ReadList extends Component
{
    use KeepsDraft, SlowsDown, Tells, TellsCustodians, WithFileUploads;

    /** Whose household the list is about. Without one, the page first asks. */
    #[Locked]
    public ?Person $person = null;

    public ?int $head = null;

    public string $text = '';

    /** A photograph of the list. It is only passed on to the AI and never kept. */
    public $photo = null;

    /** @var array<string, array> as NameList::row() writes them */
    public array $rows = [];

    public string $note = '';

    public string $done = '';

    public string $problem = '';

    /** The AI can be switched off while someone has the page open. Names that were read before can still be sent. */
    public function mount(): void
    {
        abort_unless(Answerer::open(), 404);
        $this->person = $this->person?->exists ? $this->person : null;
        abort_if((bool) $this->person?->concealed(), 404);
        $this->openDraft();
    }

    public function updatedHead(): void
    {
        if ($this->head && $person = Person::visibleTo(auth()->user())->find($this->head)) {
            $this->redirectRoute('people.list', $person, navigate: true);
        }
    }

    protected function draftForm(): ?string
    {
        return $this->person ? 'list-'.$this->person->id : null;
    }

    protected function draftData(): ?array
    {
        return trim($this->text.$this->note) !== '' || $this->rows ? $this->only('text', 'rows', 'note') : null;
    }

    protected function useDraft(array $data): void
    {
        $this->fill(['text' => (string) ($data['text'] ?? ''), 'note' => (string) ($data['note'] ?? ''), 'rows' => $this->clean($data['rows'] ?? [])]);
    }

    protected function startOver(): void
    {
        $this->reset('text', 'photo', 'rows', 'note');
    }

    protected function afterDraft()
    {
        $this->sayNext($this->keptWords());

        return $this->redirectRoute('people.show', $this->person, navigate: true);
    }

    private function clean(array $rows): array
    {
        $rows = array_map(NameList::row(...), array_slice(array_filter($rows, is_array(...)), 0, NameList::ROWS, true));
        $before = [];
        foreach ($rows as $key => &$row) {
            // A row only belongs to one above it.
            foreach (['under', 'other'] as $as) {
                $row[$as] = isset($before[$row[$as]]) ? $row[$as] : '';
            }
            $before[$key] = true;
        }

        return $rows;
    }

    public function read(): void
    {
        abort_unless($this->person && Answerer::open(), 404);
        $this->text = trim($this->text);
        $wrong = __('This picture could not be used. Try another one.');
        $this->validate(['text' => ($this->photo ? 'nullable' : 'required').'|string|max:12000', 'photo' => 'nullable|image|mimes:jpg|max:8192'],
            ['text.required' => __('Write or paste the list, or choose a photograph of it.'), 'photo.image' => $wrong, 'photo.mimes' => $wrong, 'photo.max' => $wrong]);
        if (! Answerer::spend(auth()->user())) {
            throw ValidationException::withMessages(['text' => __('You have used :helper as often as you can for one day. Please come back tomorrow.', ['helper' => Assistant::name()])]);
        }

        try {
            $rows = NameList::read($this->person->name, $this->text, $this->photo?->get());
        } catch (RuntimeException $e) {
            $this->problem = Answerer::failed(auth()->user(), $e).($this->photo ? ' '.__('If this happens again with a photograph, type the list instead.') : '');
            $this->storeDraft();

            return;
        }
        $this->problem = '';
        if (! $rows) {
            $this->problem = __('No names were found in that. Try a clearer photograph, or type the list.');

            return;
        }
        if (count($this->rows) + count($rows) > NameList::ROWS) {
            $this->problem = __('This list has more than :count names. Give a part of it at a time, for example one household.', ['count' => NameList::ROWS]);

            return;
        }
        $this->rows = [...$this->clean($this->rows), ...$rows];
        $this->photo?->delete();
        $this->reset('text', 'photo');
        $this->storeDraft();
        $this->done = __('Names read from the list: :count. Look them over before you send them.', ['count' => count($rows)]);
    }

    public function send(): void
    {
        abort_unless($this->person && $this->rows, 404);
        $this->rows = $this->clean($this->rows);
        $rules = ['note' => 'nullable|string|max:1000'];
        foreach ($this->rows as $key => $row) {
            if ($row['choice'] === 'add') {
                $rules["rows.$key.name"] = 'required|string|max:255';
            }
        }
        $this->validate($rules, [], array_fill_keys(array_keys($rules), __('name')));
        $found = NameList::check($this->person, $this->rows);
        if ($open = count(array_filter($found, fn (array $one) => $one['open']))) {
            throw ValidationException::withMessages(['rows' => __('Names that still need your choice: :count. They are marked.', ['count' => $open])]);
        }
        $people = NameList::suggestion($this->person, $this->rows, $found);
        if (! $people) {
            throw ValidationException::withMessages(['rows' => __('Everyone here is already in the record or left out, so there is nothing to send.')]);
        }
        $this->slowDown('suggest-'.auth()->id(), 60, 'rows');

        ChangeRequest::create(['person_id' => $this->person->id, 'user_id' => auth()->id(), 'kind' => 'list', 'details' => ['people' => $people], 'note' => trim($this->note) ?: null]);
        $this->tellCustodians($this->person);
        $this->forgetDraft();
        $this->sayNext(__('Thank you. The names were sent to a custodian. Nothing enters the tree before they agree.'));
        $this->redirectRoute('people.show', $this->person, navigate: true);
    }

    public function render()
    {
        $this->rows = $this->clean($this->rows);
        $found = $this->person ? NameList::check($this->person, $this->rows) : [];
        $own = array_filter($this->rows, fn (array $row) => $row['under'] === '' && $row['as'] === 'child');

        return view('livewire.read-list', [
            'found' => $found,
            'open' => count(array_filter($found, fn (array $one) => $one['open'])),
            'sending' => $this->person ? count(NameList::suggestion($this->person, $this->rows, $found)) : 0,
            'numbers' => $this->person ? NameList::numbers($this->rows, $this->person->displayName()) : [],
            'sexes' => array_count_values(array_column($own, 'sex')) + ['m' => 0, 'f' => 0, '' => 0],
            'waiting' => $this->person && ChangeRequest::where('person_id', $this->person->id)->whereIn('kind', ['child', 'spouse', 'list'])->whereIn('status', ['waiting', 'elder'])->exists(),
            'service' => config('family.ai.providers.'.(Assistant::service()['provider'] ?? '').'.name'),
            'reads' => Answerer::open(),
        ])->title(__('Add a family list'));
    }
}
