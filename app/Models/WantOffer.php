<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** What someone offers to a relative who is looking for something. Only the two of them read it. */
class WantOffer extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return ['chosen_at' => 'datetime'];
    }

    public function want(): BelongsTo
    {
        return $this->belongsTo(Want::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function shop(): BelongsTo
    {
        return $this->belongsTo(Shop::class);
    }

    /** An offer disappears while the access of its writer is switched off. */
    public function scopeShown(Builder $query): void
    {
        $query->whereHas('user', fn (Builder $q) => $q->whereNotNull('approved_at'));
    }
}
