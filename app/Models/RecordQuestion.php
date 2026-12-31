<?php

namespace App\Models;

use App\Support\Removal;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;

/**
 * Something about the record that only the family knows. A number in braces in its text, such as {24}, is a record number:
 * the page shows the name instead, so a hidden name stays hidden.
 */
class RecordQuestion extends Model
{
    public const CHOICES = 6;

    protected $guarded = [];

    protected function casts(): array
    {
        return ['texts' => 'array', 'people' => 'array', 'settled_at' => 'datetime'];
    }

    public function answers(): HasMany
    {
        return $this->hasMany(RecordAnswer::class);
    }

    /** @return array{question: string, detail: string, choices: string[]} in the language of the reader, or else the first there is */
    public function words(): array
    {
        $texts = $this->texts;

        return ($texts[app()->getLocale()] ?? $texts['en'] ?? reset($texts) ?: []) + ['question' => '', 'detail' => '', 'choices' => []];
    }

    /** @return int[] every record number that the question is about or names */
    public function numbers(): array
    {
        preg_match_all('/\{(\d+)\}/', json_encode($this->texts, JSON_UNESCAPED_UNICODE), $named);

        return array_values(array_unique([...$this->people, ...array_map(intval(...), $named[1])]));
    }

    /** @param Collection<int, Person> $people by record number */
    public static function withNames(string $text, Collection $people): string
    {
        return preg_replace_callback('/\{(\d+)\}/', fn ($no) => ($people[(int) $no[1]] ?? null)?->displayName() ?? (Removal::nameOfNumber((int) $no[1]) ?: '…'), $text);
    }

    /** Elders and administrators settle every question, a custodian those about the houses they look after. */
    public function settledBy(User $user): bool
    {
        return $user->overseesAll() || ($user->decides() && Person::whereIn('record_no', $this->people)->whereIn('id', $user->house())->exists());
    }
}
