<?php

namespace App\Enums;

enum Confidence: string
{
    case Confirmed = 'confirmed';
    case Likely = 'likely';
    case Disputed = 'disputed';
}
