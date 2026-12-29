<?php

namespace App\Enums;

/** Unknown is the default. Nobody is treated as living or late without a source. */
enum LivingStatus: string
{
    case Unknown = 'unknown';
    case Living = 'living';
    case Late = 'late';
}
