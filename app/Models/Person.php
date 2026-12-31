<?php

namespace App\Models;

use App\Enums\LivingStatus;
use App\Models\Concerns\KeepsHistory;
use App\Support\Text;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/** Someone in the family record. A person is not a login: see User::person(). */
class Person extends Model
{
    use KeepsHistory;

    protected $guarded = [];

    protected function casts(): array
    {
        return ['living_status' => LivingStatus::class, 'name_hidden' => 'boolean'];
    }

    protected static function booted(): void
    {
        static::saving(function (Person $person) {
            if ($person->isDirty('name') || ! $person->search_text) {
                $person->search_text = $person->searchText();
            }
        });
        // A parent who turns out to be a man is the father and not the mother, or a real mother could not be added later.
        static::updated(function (Person $person) {
            if ($person->wasChanged('sex')) {
                foreach (ParentLink::where('parent_id', $person->id)->get() as $link) {
                    $role = ['m' => 'father', 'f' => 'mother'][$person->sex] ?? null;
                    $taken = $role && ParentLink::where('child_id', $link->child_id)->where('role', $role)->whereKeyNot($link->id)->exists();
                    $link->update(['role' => $taken ? null : $role]);
                }
            }
        });
    }

    public function names(): HasMany
    {
        return $this->hasMany(PersonName::class);
    }

    public function parents(): BelongsToMany
    {
        return $this->belongsToMany(self::class, 'parent_links', 'child_id', 'parent_id')
            ->withPivot('role', 'confidence')->orderBy('parent_links.id');
    }

    public function children(): BelongsToMany
    {
        return $this->belongsToMany(self::class, 'parent_links', 'parent_id', 'child_id')
            ->withPivot('role', 'confidence')->orderBy('people.position');
    }

    /** The login that belongs to this person, if there is one. */
    public function user(): HasOne
    {
        return $this->hasOne(User::class);
    }

    public function citations(): HasMany
    {
        return $this->hasMany(Citation::class);
    }

    public function possibleDuplicateOf(): BelongsTo
    {
        return $this->belongsTo(self::class, 'possible_duplicate_of_id');
    }

    /** @return Collection<int, Person> */
    public function spouses(): Collection
    {
        return self::whereIn('id', Marriage::where('first_person_id', $this->id)->select('second_person_id'))
            ->orWhereIn('id', Marriage::where('second_person_id', $this->id)->select('first_person_id'))
            ->orderBy('position')->get();
    }

    /**
     * The first word must start one of the person's names. Later words may also start a name of a parent or grandparent, to tell
     * namesakes apart. A loose search also finds names that are written a little differently.
     */
    public function scopeSearch(Builder $query, string $text, bool $loose = false): void
    {
        $words = array_values(array_filter(explode(' ', Text::fold($text))));
        $known = $loose && $words ? array_unique(explode(' ', implode('', self::where('name_hidden', false)->pluck('search_text')->all()))) : [];

        foreach ($words as $i => $word) {
            $likes = array_map(fn (string $one) => '% '.addcslashes($one, '%_\\').'%', $loose ? Text::near($word, $known) : [$word]);
            $fits = fn (string $column) => fn (Builder $q) => array_map(fn (string $like) => $q->orWhere($column, 'like', $like), $likes);
            $query->where(fn (Builder $q) => $q->where($fits('people.search_text'))
                ->when($i, fn (Builder $q) => $q
                    ->orWhereHas('parents', fn (Builder $p) => $p->where('name_hidden', false)->where($fits('search_text')))
                    ->orWhereHas('parents.parents', fn (Builder $p) => $p->where('name_hidden', false)->where($fits('search_text')))));
        }
    }

    /** Hidden people are only found by themselves and by those who look after their record. */
    public function scopeVisibleTo(Builder $query, User $user): void
    {
        if (! $user->overseesAll()) {
            $query->where(fn (Builder $q) => $q->where('people.name_hidden', false)
                ->orWhereIn('people.id', array_filter([$user->person_id, ...$user->house()])));
        }
    }

    /** True when the person asked for their name to be hidden and the viewer is not one of those who may see it. */
    public function concealed(): bool
    {
        $viewer = auth()->user();

        return $this->name_hidden && $viewer?->person_id !== $this->id && ! $viewer?->caresFor($this);
    }

    /** The name in Latin letters, shown under the Ajami one. */
    public function latinName(): ?string
    {
        return app()->getLocale() === 'ha-Arab' && ! $this->concealed() ? $this->name : null;
    }

    public function displayName(): string
    {
        if ($this->concealed()) {
            return __('Name hidden');
        }

        return app()->getLocale() === 'ha-Arab' ? NameSpelling::ajami($this->name) : $this->name;
    }

    public function refreshSearchText(): void
    {
        $this->newQuery()->whereKey($this->id)->update(['search_text' => $this->searchText()]);
    }

    private function searchText(): string
    {
        $names = $this->exists ? $this->names()->pluck('name') : collect();

        return ' '.$names->prepend($this->name)->push(NameSpelling::ajami($this->name))
            ->map(fn (string $name) => Text::fold($name))->unique()->implode(' ');
    }
}
