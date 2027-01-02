<?php

namespace App\Support;

use Illuminate\Support\Facades\Storage;
use InvalidArgumentException;

/**
 * The family's own history, which opens every family book, in each language. It names real people,
 * so an administrator brings it in and it is kept in private storage, never in the code.
 *
 * In a text, an empty line starts a new paragraph, a line with "## " in front is a heading, and lines with "> " stand in the middle.
 */
class History
{
    public const FILE = 'history.json';

    public const PARTS = ['title' => 200, 'note' => 500, 'text' => 60000];

    /** @return array<string, array{title: string, note: string, text: string}> by language, every language of the site */
    public static function load(): array
    {
        $saved = json_decode(Storage::disk('local')->get(self::FILE) ?? '', true) ?: [];

        return array_map(fn ($code) => array_map(fn ($part) => (string) ($saved[$code][$part] ?? ''), array_combine($parts = array_keys(self::PARTS), $parts)), array_combine($codes = array_keys(config('family.locales')), $codes));
    }

    public static function exists(): bool
    {
        return array_filter(array_column(self::load(), 'text'), 'filled') !== [];
    }

    /** @throws InvalidArgumentException when this is not a history */
    public static function read(string $json): array
    {
        $content = json_decode($json, true);
        if (! is_array($content) || ! $content || array_diff_key($content, config('family.locales'))) {
            throw new InvalidArgumentException(__('This is not a file with the history of a family.'));
        }
        foreach ($content as $texts) {
            if (! is_array($texts) || array_diff_key($texts, self::PARTS) || array_filter($texts, fn ($text, $part) => ! is_string($text) || mb_strlen($text) > self::PARTS[$part], ARRAY_FILTER_USE_BOTH)) {
                throw new InvalidArgumentException(__('This is not a file with the history of a family.'));
            }
        }

        return $content;
    }

    public static function save(array $content): void
    {
        Storage::disk('local')->put(self::FILE, json_encode($content, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR));
    }

    /** @return list<array{rtl: bool, title: string, note: string, blocks: list<array{string, list<string>}>}> what a book prints, in every language that has a text */
    public static function pages(): array
    {
        $pages = [];
        foreach (self::load() as $code => $one) {
            if (filled($one['text'])) {
                $pages[] = ['rtl' => config("family.locales.$code.dir") === 'rtl', 'title' => $one['title'], 'note' => $one['note'], 'blocks' => self::blocks($one['text'])];
            }
        }

        return $pages;
    }

    /** @return list<array{string, list<string>}> heading, middle or text, and its lines */
    public static function blocks(string $text): array
    {
        $blocks = [];
        foreach (preg_split('/\n\s*\n/', str_replace("\r", '', trim($text))) as $block) {
            $lines = array_map('trim', explode("\n", trim($block)));
            if (str_starts_with($lines[0], '## ')) {
                $blocks[] = ['heading', [substr(array_shift($lines), 3)]];
            }
            if ($lines) {
                $middle = ! array_filter($lines, fn ($line) => ! str_starts_with($line, '>'));
                $blocks[] = $middle ? ['middle', array_map(fn ($line) => ltrim($line, '> '), $lines)] : ['text', $lines];
            }
        }

        return $blocks;
    }
}
