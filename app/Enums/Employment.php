<?php

namespace App\Enums;

/** Whether a member has work at the moment. Asked when they join, so that the family knows who could use help. */
enum Employment: string
{
    case Employed = 'employed';
    case Own = 'own';
    case Looking = 'looking';
    case Student = 'student';
    case Home = 'home';
    case Retired = 'retired';
    case Unsaid = 'unsaid';

    public function label(): string
    {
        return match ($this) {
            self::Employed => __('Employed'),
            self::Own => __('Own business, trade or farm'),
            self::Looking => __('Without work, and looking for it'),
            self::Student => __('Student or apprentice'),
            self::Home => __('At home, not looking for work'),
            self::Retired => __('Retired'),
            self::Unsaid => __('I would rather not say'),
        };
    }

    /** @return array<string, string> */
    public static function options(): array
    {
        return collect(self::cases())->mapWithKeys(fn (self $one) => [$one->value => $one->label()])->all();
    }

    /** @return list<self> */
    public static function working(): array
    {
        return [self::Employed, self::Own];
    }

    /** @return list<self> */
    public static function notWorking(): array
    {
        return [self::Looking, self::Student, self::Home, self::Retired];
    }
}
