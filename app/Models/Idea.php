<?php

namespace App\Models;

use App\Enums\IdeaStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/** What a member would like this site to do, or to do better. */
class Idea extends Model
{
    protected $guarded = [];

    protected $attributes = ['named' => true, 'status' => 'new', 'answer' => null];

    protected function casts(): array
    {
        return ['status' => IdeaStatus::class, 'named' => 'boolean'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** Other members who want it too. */
    public function supporters(): BelongsToMany
    {
        return $this->belongsToMany(User::class);
    }

    /** It leaves the list when the access of its writer is switched off. */
    public function scopeShown(Builder $query): void
    {
        $query->whereHas('user', fn (Builder $q) => $q->whereNotNull('approved_at'));
    }

    /** Only the writer and administrators know who wrote an idea without a name. */
    public function writerFor(User $viewer): ?string
    {
        return $this->named || $viewer->isAdmin() || $this->user_id === $viewer->id ? $this->user->shownName() : null;
    }
}
