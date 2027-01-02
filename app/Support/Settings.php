<?php

namespace App\Support;

use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use InvalidArgumentException;
use Throwable;

/**
 * What an administrator changed on the site. Each setting takes the place of one value in the config files,
 * so the rest of the code only ever reads config(). Without a setting, .env and the config files decide.
 */
class Settings
{
    private const KEYS = [
        'family.name', 'family.timezone', 'family.joining', 'family.two_step', 'family.privacy_days', 'family.privacy_contact', 'family.choosing', 'family.market', 'family.wants', 'family.joint_buys', 'family.directory', 'family.employment', 'family.opportunities', 'family.ideas', 'family.credits_open', 'family.fund', 'family.book.whole', 'family.book.branch', 'family.book.house', 'family.book.days', 'family.paystack.key', 'family.through', 'family.tree_export', 'family.currency', 'family.office', 'family.news', 'family.voices', 'family.voices_size', 'family.voices_space', 'family.calling_code', 'family.words', 'app.locale',
        'family.notify.join', 'family.notify.join_roles', 'family.notify.suggestion', 'family.notify.decision', 'family.notify.market', 'family.notify.guidance', 'family.notify.backup_failed', 'family.notify.update', 'family.weekly', 'family.weekly_day', 'family.weekly_hourly', 'family.push', 'family.push_quiet_from', 'family.push_quiet_to', 'family.push_keys',
        'family.backups.every', 'family.backups.keep',
        'family.ai.service', 'family.ai.key', 'family.ai.model', 'family.ask', 'family.ask_button', 'family.ask_limit', 'family.ask_limit_all', 'family.ask_keep', 'family.helper', 'family.helper_ajami',
        'mail.default', 'mail.from.address', 'mail.from.name',
        'mail.mailers.smtp.host', 'mail.mailers.smtp.port', 'mail.mailers.smtp.scheme', 'mail.mailers.smtp.username', 'mail.mailers.smtp.password',
    ];

    private const SECRETS = ['family.ai.service', 'family.ai.key', 'family.paystack.key', 'family.push_keys', 'mail.mailers.smtp.password'];

    /** @var array<string, mixed> the values from the config files, to go back to */
    private array $before = [];

    /** Runs at the start of every request. A site without its tables yet still has to start. */
    public function apply(): void
    {
        // These commands write the config to a file. Passwords must not end up there.
        if (app()->runningInConsole() && in_array($_SERVER['argv'][1] ?? '', ['config:cache', 'optimize'], true)) {
            return;
        }

        try {
            $rows = DB::table('settings')->pluck('value', 'key');
        } catch (Throwable) {
            return;
        }
        foreach ($rows as $key => $value) {
            if (in_array($key, self::KEYS, true)) {
                $this->use($key, $value);
            }
        }
    }

    /** @param array<string, mixed> $values null goes back to the value in the config files */
    public function put(array $values): void
    {
        if ($wrong = array_diff(array_keys($values), self::KEYS)) {
            throw new InvalidArgumentException('Unknown setting: '.implode(', ', $wrong));
        }

        DB::transaction(function () use ($values) {
            foreach ($values as $key => $value) {
                if ($value === null) {
                    DB::table('settings')->where('key', $key)->delete();
                } else {
                    $text = json_encode($value, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);
                    DB::table('settings')->updateOrInsert(['key' => $key], ['value' => in_array($key, self::SECRETS, true) ? Crypt::encryptString($text) : $text, 'updated_at' => now()]);
                }
            }
        });
        foreach ($values as $key => $value) {
            if (! array_key_exists($key, $this->before)) {
                $this->before[$key] = config($key);
            }
            config([$key => $value ?? $this->before[$key]]);
        }
        Mail::purge('smtp');
    }

    /** Whether this was chosen on the site and not in the files. */
    public function has(string $key): bool
    {
        return DB::table('settings')->where('key', $key)->exists();
    }

    private function use(string $key, string $value): void
    {
        try {
            $text = in_array($key, self::SECRETS, true) ? Crypt::decryptString($value) : $value;
        } catch (DecryptException) {
            return; // saved with another APP_KEY, for example on another server: it has to be typed again
        }
        if (! array_key_exists($key, $this->before)) {
            $this->before[$key] = config($key);
        }
        config([$key => json_decode($text, true)]);
    }
}
