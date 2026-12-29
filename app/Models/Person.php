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

/** Someone in the family record. A person is not a login: see User::person(). */
class Person extends Model
{
    use KeepsHistory;

    protected $guarded = [];

    protected function casts(): array
    {
        return ['living_status' => LivingStatus::class];
    }

    protected static function booted(): void
    {
        static::saving(function (Person $person) {
            if ($person->isDirty('name') || ! $person->search_text) {
                $person->search_text = $person->searchText();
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

    /** Every word must start a word in one of the person's names. */
    public function scopeSearch(Builder $query, string $text): void
    {
        foreach (array_filter(explode(' ', Text::fold($text))) as $word) {
            $query->where('search_text', 'like', '% '.addcslashes($word, '%_\\').'%');
        }
    }

    public function displayName(): string
    {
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
