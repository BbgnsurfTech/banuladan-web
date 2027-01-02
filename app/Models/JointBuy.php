<?php

namespace App\Models;

use App\Enums\Trade;
use App\Models\Concerns\LookedAfter;
use App\Support\Phone;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;

/** Relatives who buy something together, because a large amount costs less. The site only counts who takes how much: it moves no money. */
class JointBuy extends Model
{
    use LookedAfter;

    /** So many can be open at the same time. */
    public const PER_MEMBER = 5;

    /** Up to so many parts are drawn one by one, with the face of who takes them. */
    public const DRAWN = 30;

    protected $guarded = [];

    protected $attributes = ['town' => null, 'price_alone' => null, 'reached_at' => null, 'closed_at' => null, 'stopped_at' => null, 'stopped_because' => null];

    protected function casts(): array
    {
        return ['trade' => Trade::class, 'ends_on' => 'date:Y-m-d', 'target' => 'integer', 'price' => 'integer', 'price_alone' => 'integer',
            'reached_at' => 'datetime', 'closed_at' => 'datetime', 'stopped_at' => 'datetime'];
    }

    public function shares(): HasMany
    {
        return $this->hasMany(JointShare::class)->whereHas('user', fn (Builder $q) => $q->whereNotNull('approved_at'))->orderBy('id');
    }

    /** What members can still join. */
    public function scopeShown(Builder $query): void
    {
        $query->standing()->whereNull('closed_at')->whereDate('ends_on', '>=', self::today());
    }

    public function isOver(): bool
    {
        return $this->ends_on->format('Y-m-d') < self::today();
    }

    public function isShown(): bool
    {
        return ! $this->stopped_at && ! $this->closed_at && ! $this->isOver() && $this->user->isMember();
    }

    /** Needs the shares to be loaded. */
    public function taken(): int
    {
        return (int) $this->shares->sum('amount');
    }

    public function missing(): int
    {
        return max(0, $this->target - $this->taken());
    }

    /** Keeps the moment when enough was taken. True when that is now. */
    public function settle(): bool
    {
        return DB::transaction(function () {
            $was = self::lockForUpdate()->findOrFail($this->id);
            $full = $was->taken() >= $was->target;
            $now = $full && ! $was->reached_at;
            $was->update(['reached_at' => $full ? $was->reached_at ?? now() : null]);
            $this->refresh();

            return $now;
        });
    }

    public function percent(): int
    {
        return min(100, intdiv(100 * $this->taken(), max(1, $this->target)));
    }

    /** What one part costs less than when someone buys it alone. */
    public function cheaper(): int
    {
        return max(0, (int) $this->price_alone - $this->price);
    }

    /** Kept together from left to right, also in the middle of a text in Arabic letters. */
    public static function money(int $amount): string
    {
        return "\u{2066}".config('family.currency').number_format($amount)."\u{2069}";
    }

    /** Opens WhatsApp with the first words written. The member sends the message. */
    public function whatsappLink(): string
    {
        return 'https://wa.me/'.Phone::dial($this->whatsapp).'?text='.rawurlencode(__('Hello, I saw :shop on the :family website.', ['shop' => $this->title, 'family' => config('family.name')]));
    }
}
