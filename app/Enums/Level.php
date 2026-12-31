<?php

namespace App\Enums;

/** How far an education went. */
enum Level: string
{
    case Quran = 'quran';
    case Primary = 'primary';
    case Secondary = 'secondary';
    case Trade = 'trade';
    case Diploma = 'diploma';
    case Degree = 'degree';
    case Postgraduate = 'postgraduate';
    case Masters = 'masters';
    case Doctorate = 'doctorate';
    case Professional = 'professional';
    case Other = 'other';

    public function label(?string $locale = null): string
    {
        return match ($this) {
            self::Quran => __('Qur\'anic or Islamic school', [], $locale),
            self::Primary => __('Primary school', [], $locale),
            self::Secondary => __('Secondary school', [], $locale),
            self::Trade => __('Trade or vocational certificate', [], $locale),
            self::Diploma => __('Diploma (ND, HND or NCE)', [], $locale),
            self::Degree => __('First degree', [], $locale),
            self::Postgraduate => __('Postgraduate diploma', [], $locale),
            self::Masters => __('Master\'s degree', [], $locale),
            self::Doctorate => __('Doctorate (PhD)', [], $locale),
            self::Professional => __('Professional qualification', [], $locale),
            self::Other => __('Something else', [], $locale),
        };
    }

    /** @return array<string, string> */
    public static function options(): array
    {
        return collect(self::cases())->mapWithKeys(fn (self $level) => [$level->value => $level->label()])->all();
    }
}
