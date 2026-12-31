<?php

namespace App\Models;

use App\Enums\Aid;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

/**
 * One line in the book of the support fund. The site moves no money, it only keeps the record.
 * A line is never changed or deleted. A wrong one is cancelled with a reason and stays readable for those who keep the fund.
 */
class FundEntry extends Model
{
    public const GIVEN = 'given';

    public const HELP = 'help';

    protected $guarded = [];

    protected $attributes = ['purpose' => null, 'person_id' => null, 'name' => null, 'named' => false, 'note' => null, 'cancelled_at' => null, 'cancelled_by_id' => null, 'cancelled_because' => null];

    protected function casts(): array
    {
        return ['amount' => 'integer', 'day' => 'date:Y-m-d', 'purpose' => Aid::class, 'named' => 'boolean', 'cancelled_at' => 'datetime'];
    }

    protected static function booted(): void
    {
        static::updating(function (FundEntry $entry) {
            if ($entry->getOriginal('cancelled_at') || array_diff(array_keys($entry->getDirty()), ['cancelled_at', 'cancelled_by_id', 'cancelled_because', 'updated_at'])) {
                throw new LogicException('A line of the fund can only be cancelled.');
            }
        });
        static::deleting(fn () => throw new LogicException('A line of the fund can only be cancelled.'));
    }

    public function person(): BelongsTo
    {
        return $this->belongsTo(Person::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function cancelledBy(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function scopeCounted(Builder $query): void
    {
        $query->whereNull('cancelled_at');
    }

    public function isHelp(): bool
    {
        return $this->kind === self::HELP;
    }

    /** Elders and administrators keep the fund. They alone read who was helped. */
    public static function keptBy(User $user): bool
    {
        return $user->overseesAll();
    }

    public static function left(): int
    {
        return (int) self::counted()->where('kind', self::GIVEN)->sum('amount') - (int) self::counted()->where('kind', self::HELP)->sum('amount');
    }

    public static function money(int $amount): string
    {
        return ($amount < 0 ? '-' : '').config('family.currency').number_format(abs($amount));
    }

    public function who(): string
    {
        return $this->person?->displayName() ?? $this->name ?? __('Without a name');
    }
}
