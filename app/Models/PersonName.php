<?php

namespace App\Models;

use App\Models\Concerns\KeepsHistory;
use Illuminate\Database\Eloquent\Model;

class PersonName extends Model
{
    use KeepsHistory;

    protected $guarded = [];
}
