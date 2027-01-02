<?php

namespace App\Enums;

enum IdeaStatus: string
{
    case New = 'new';
    case Planned = 'planned';
    case Done = 'done';
    case Later = 'later';

    public function label(): string
    {
        return match ($this) {
            self::New => __('New'),
            self::Planned => __('Planned'),
            self::Done => __('Done'),
            self::Later => __('Not now'),
        };
    }
}
