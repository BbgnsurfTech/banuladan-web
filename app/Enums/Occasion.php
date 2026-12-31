<?php

namespace App\Enums;

/** What an announcement in Family life is about. */
enum Occasion: string
{
    case Naming = 'naming';
    case Wedding = 'wedding';
    case Condolence = 'condolence';
    case Gathering = 'gathering';
    case Achievement = 'achievement';
    case Photograph = 'photograph';
    case Other = 'other';

    public function label(): string
    {
        return match ($this) {
            self::Naming => __('Naming ceremony'),
            self::Wedding => __('Wedding'),
            self::Condolence => __('Condolence and prayers'),
            self::Gathering => __('Family gathering'),
            self::Achievement => __('Achievement'),
            self::Photograph => __('Who is in this photograph?'),
            self::Other => __('Other news'),
        };
    }

    /** @return array<string, string> */
    public static function options(): array
    {
        return array_combine(array_column(self::cases(), 'value'), array_map(fn (self $one) => $one->label(), self::cases()));
    }
}
