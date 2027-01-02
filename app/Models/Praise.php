<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A member who bought from a seller and recommends them, with their name. There are no stars and no bad marks on purpose:
 * a complaint about a relative goes to the seller or a custodian, and not on a page that the whole family reads.
 */
class Praise extends Model
{
    protected $guarded = [];

    public function shop(): BelongsTo
    {
        return $this->belongsTo(Shop::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function scopeShown(Builder $query): void
    {
        $query->whereHas('user', fn (Builder $q) => $q->whereNotNull('approved_at'));
    }
}
