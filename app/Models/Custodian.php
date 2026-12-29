<?php

namespace App\Models;

use App\Models\Concerns\KeepsHistory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Says which house a custodian looks after. The house is the head and everyone below, with those married to them. */
class Custodian extends Model
{
    use KeepsHistory;

    protected $guarded = [];

    public function head(): BelongsTo
    {
        return $this->belongsTo(Person::class, 'head_person_id');
    }
}
