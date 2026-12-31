<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Whether someone comes to a gathering, and how many they bring. */
class PostReply extends Model
{
    public const COMING = ['yes', 'maybe', 'no'];

    protected $guarded = [];

    protected function casts(): array
    {
        return ['guests' => 'integer'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
