<?php

namespace App\Models;

use App\Enums\Chance;
use App\Enums\Field;
use App\Support\Text;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A job, scholarship or training that a member tells the family about. */
class Opening extends Model
{
    /** Without a last day it is shown for this many days. */
    public const DAYS = 60;

    protected $guarded = [];

    protected $attributes = ['host' => null, 'town' => null, 'field' => null, 'link' => null, 'closes_on' => null, 'stopped_at' => null, 'stopped_because' => null];

    protected function casts(): array
    {
        return ['kind' => Chance::class, 'field' => Field::class, 'closes_on' => 'date:Y-m-d', 'stopped_at' => 'datetime'];
    }

    protected static function booted(): void
    {
        static::saving(function (Opening $opening) {
            $words = [$opening->title, $opening->host, $opening->town, $opening->about];
            foreach (array_keys(config('family.locales')) as $locale) {
                array_push($words, $opening->kind->label($locale), $opening->field?->label($locale));
            }
            $opening->search_text = ' '.Text::fold(implode(' ', array_filter($words)));
        });
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** What every member sees. It leaves the list by itself when it is too late, or when the access of its writer is switched off. */
    public function scopeShown(Builder $query): void
    {
        $query->whereNull('openings.stopped_at')->whereHas('user', fn (Builder $q) => $q->whereNotNull('approved_at'))
            ->where(fn (Builder $q) => $q->whereDate('closes_on', '>=', self::today())
                ->orWhere(fn (Builder $q) => $q->whereNull('closes_on')->where('openings.created_at', '>', now()->subDays(self::DAYS))));
    }

    private static function today(): string
    {
        return now(config('family.timezone'))->format('Y-m-d');
    }

    public function isOver(): bool
    {
        return $this->closes_on ? $this->closes_on->format('Y-m-d') < self::today() : $this->created_at->lt(now()->subDays(self::DAYS));
    }

    public function belongsToViewer(User $viewer): bool
    {
        return $this->user_id === $viewer->id;
    }

    /** Custodians look after what is written from their houses, elders and administrators after everything. Nobody decides on their own. */
    public function caredForBy(User $viewer): bool
    {
        return ! $this->belongsToViewer($viewer) && ($this->user->person ? $viewer->caresFor($this->user->person) : $viewer->overseesAll());
    }

    /** Also when it is over, because a link to it may still be going round. */
    public function seenBy(User $viewer): bool
    {
        return (! $this->stopped_at && $this->user->isMember()) || $this->belongsToViewer($viewer) || $this->caredForBy($viewer);
    }
}
