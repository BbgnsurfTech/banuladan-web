<?php

namespace App\Models\Concerns;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Something that a member wrote in the market, and that those who look after the member's house can take down. */
trait LookedAfter
{
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** Not taken down, and written by someone who still has access. */
    public function scopeStanding(Builder $query): void
    {
        $query->whereNull($this->qualifyColumn('stopped_at'))->whereHas('user', fn (Builder $q) => $q->whereNotNull('approved_at'));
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

    protected static function today(): string
    {
        return now(config('family.timezone'))->format('Y-m-d');
    }
}
