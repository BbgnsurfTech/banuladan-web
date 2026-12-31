<?php

namespace App\Enums;

/** What kind of opportunity a member shares. */
enum Chance: string
{
    case Job = 'job';
    case Scholarship = 'scholarship';
    case Training = 'training';
    case Other = 'other';

    public function label(?string $locale = null): string
    {
        return match ($this) {
            self::Job => __('Job', [], $locale),
            self::Scholarship => __('Scholarship', [], $locale),
            self::Training => __('Training or course', [], $locale),
            self::Other => __('Grant, competition or something else', [], $locale),
        };
    }

    /** @return array<string, string> */
    public static function options(): array
    {
        return collect(self::cases())->mapWithKeys(fn (self $one) => [$one->value => $one->label()])->all();
    }
}
