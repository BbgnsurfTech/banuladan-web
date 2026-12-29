<?php

namespace App\Enums;

/** Who may see one part of a member's profile. Everything starts as OnlyMe. */
enum Audience: string
{
    case OnlyMe = 'me';
    case Close = 'close';
    case Members = 'members';

    public function label(): string
    {
        return match ($this) {
            self::OnlyMe => __('Only me'),
            self::Close => __('Close family'),
            self::Members => __('All members'),
        };
    }
}
