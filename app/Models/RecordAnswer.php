<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** What one member knows about a question. Only they and those who decide on the record read it. */
class RecordAnswer extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return ['choice' => 'integer'];
    }

    public function question(): BelongsTo
    {
        return $this->belongsTo(RecordQuestion::class, 'record_question_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
