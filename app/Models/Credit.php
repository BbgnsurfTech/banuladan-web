<?php

namespace App\Models;

use App\Enums\CreditPart;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use InvalidArgumentException;

/** Someone who helped with the family book, the record or this site, as the page Credits thanks them. */
class Credit extends Model
{
    public const NAME = 200;

    public const DID = 300;

    protected $guarded = [];

    protected function casts(): array
    {
        return ['part' => CreditPart::class, 'did' => 'array'];
    }

    protected static function booted(): void
    {
        // Someone new, or moved to another part, stands at the end of it.
        static::saving(function (self $credit) {
            if ($credit->isDirty('part')) {
                $credit->position = (int) self::where('part', $credit->part)->max('position') + 1;
            }
        });
    }

    /** Whether this reader finds a link to the page: there is a name on it, and they may read it. */
    public static function linkedFor(?User $reader): bool
    {
        return (config('family.credits_open') || $reader?->isMember()) && self::exists();
    }

    /** @return Collection<string, Collection<int, self>> by part, only the parts that have someone */
    public static function byPart(): Collection
    {
        $all = self::orderBy('position')->orderBy('id')->get()->groupBy(fn (self $credit) => $credit->part->value);

        return collect(CreditPart::cases())->mapWithKeys(fn (CreditPart $part) => [$part->value => $all->get($part->value, collect())])->filter->isNotEmpty();
    }

    /** What they did, in the language of the reader, or in the first language that has it. @return array{string, string}|null the language and the text */
    public function work(): ?array
    {
        $texts = array_filter($this->did ?? [], 'filled');
        foreach ([app()->getLocale(), ...array_keys(config('family.locales'))] as $code) {
            if (isset($texts[$code])) {
                return [$code, $texts[$code]];
            }
        }

        return null;
    }

    /** Changes places with the one above or below in the same part. */
    public function move(bool $up): void
    {
        DB::transaction(function () use ($up) {
            $row = self::where('part', $this->part)->orderBy('position')->orderBy('id')->lockForUpdate()->get();
            $at = $row->search(fn (self $one) => $one->is($this));
            $to = $at + ($up ? -1 : 1);
            if ($row->has($to)) {
                [$row[$at], $row[$to]] = [$row[$to], $row[$at]];
                $row->each(fn (self $one, int $place) => $one->update(['position' => $place + 1]));
            }
        });
    }

    /**
     * Adds the people of a file, a list of {"part", "name", "did": {"en", "ha", "ha-Arab"}}. Who is there already gets the new words.
     *
     * @return int how many people the file holds
     *
     * @throws InvalidArgumentException when this is not such a file. Nothing is saved then.
     */
    public static function bringIn(string $json): int
    {
        $list = json_decode($json, true);
        $codes = implode(',', array_keys(config('family.locales')));
        $wrong = ! is_array($list) || ! array_is_list($list) || Validator::make(['list' => $list], [
            'list' => 'required|array|max:500',
            'list.*' => 'required|array:part,name,did',
            'list.*.part' => ['required', 'string', 'in:'.implode(',', array_column(CreditPart::cases(), 'value'))],
            'list.*.name' => 'required|string|max:'.self::NAME,
            'list.*.did' => "nullable|array:$codes",
            'list.*.did.*' => 'nullable|string|max:'.self::DID,
        ])->fails();
        if ($wrong) {
            throw new InvalidArgumentException(__('This is not a file with credits.'));
        }

        DB::transaction(function () use ($list) {
            foreach ($list as $one) {
                self::updateOrCreate(['part' => $one['part'], 'name' => trim($one['name'])], ['did' => self::tidy($one['did'] ?? [])]);
            }
        });

        return count($list);
    }

    /** @param array<string, ?string> $did @return array<string, string>|null only the languages that have a text */
    public static function tidy(array $did): ?array
    {
        return array_filter(array_map(fn ($text) => trim((string) $text), array_intersect_key($did, config('family.locales'))), 'filled') ?: null;
    }
}
