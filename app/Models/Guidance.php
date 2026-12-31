<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** One relative guides another for a while. Only the two of them read it, not even an administrator. */
class Guidance extends Model
{
    /** How many relatives one member guides at the same time, and how many requests one member can have waiting. */
    public const MOST = 5;

    public const ASKED = 3;

    public const STEPS = 30;

    /** What is over is deleted after this many months. */
    public const MONTHS = 12;

    // Laravel takes "guidance" for a word without a plural.
    protected $table = 'guidances';

    protected $guarded = [];

    protected $attributes = ['status' => 'waiting', 'answer' => null];

    public function guide(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function learner(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function steps(): HasMany
    {
        return $this->hasMany(GuidanceStep::class)->orderBy('id');
    }

    public function scopeOf(Builder $query, User $user): void
    {
        $query->where(fn (Builder $q) => $q->where('guide_id', $user->id)->orWhere('learner_id', $user->id));
    }

    public function scopeOpen(Builder $query): void
    {
        $query->whereIn('status', ['waiting', 'going']);
    }

    /** The members who offer to guide others, and can be found: their access is on and their name is not hidden. */
    public static function guides(User $viewer): Builder
    {
        return User::query()->whereKeyNot($viewer->id)->whereNotNull('approved_at')->whereHas('profile', fn ($q) => $q->where('advises', true))
            ->whereHas('person', fn ($q) => $q->where('name_hidden', false));
    }
}
