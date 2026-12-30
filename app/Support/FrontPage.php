<?php

namespace App\Support;

use App\Enums\LivingStatus;
use App\Models\Person;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;
use InvalidArgumentException;

/**
 * The family's own words for the front page. They name real people, so they are loaded with
 * family:front-page and kept in private storage, never in the code. Without them the page says the same for any family.
 */
class FrontPage
{
    public const FILE = 'front-page.json';

    public const TEXTS = ['title', 'intro', 'caption', 'story_title', 'story_intro', 'choose_intro', 'count_note'];

    private function __construct(private array $content) {}

    public static function load(): self
    {
        return new self(json_decode(Storage::disk('local')->get(self::FILE) ?? '', true) ?: []);
    }

    public function content(): array
    {
        return $this->content;
    }

    /** @throws InvalidArgumentException when the page could not show this */
    public static function save(string $json): void
    {
        $content = json_decode($json, true);
        if (! is_array($content)) {
            throw new InvalidArgumentException('This is not a JSON file.');
        }
        if ($wrong = array_diff(array_keys($content), ['founder', 'show_branch_names', 'story', ...self::TEXTS])) {
            throw new InvalidArgumentException('Unknown entry: '.implode(', ', $wrong));
        }
        foreach (self::TEXTS as $key) {
            self::check($key, $content[$key] ?? ['en' => '']);
        }
        if (! is_array($content['story'] ?? [])) {
            throw new InvalidArgumentException('"story" must be a list.');
        }
        foreach ($content['story'] ?? [] as $step) {
            self::check('story title', $step['title'] ?? null);
            self::check('story text', $step['text'] ?? null);
        }
        if (isset($content['founder']) && Person::where('record_no', $content['founder'])->doesntExist()) {
            throw new InvalidArgumentException('No one in the record has the founder\'s number. Import the family list first.');
        }
        Storage::disk('local')->put(self::FILE, $json);
    }

    private static function check(string $name, mixed $text): void
    {
        if (! is_array($text) || ! is_string($text['en'] ?? null) || array_filter($text, fn ($t) => ! is_string($t))) {
            throw new InvalidArgumentException("\"$name\" needs a text for en, and may have one for each other language.");
        }
    }

    public function text(string $key): ?string
    {
        return $this->pick($this->content[$key] ?? []);
    }

    /** @return array<int, array{title: string, text: string}> */
    public function story(): array
    {
        return array_map(fn ($step) => ['title' => $this->pick($step['title']), 'text' => $this->pick($step['text'])], $this->content['story'] ?? []);
    }

    private function pick(array $text): ?string
    {
        return $text[app()->getLocale()] ?? $text['en'] ?? null;
    }

    /** The founder's children, each the start of one branch. All are treated alike. */
    public function branches(): Collection
    {
        $founder = isset($this->content['founder'])
            ? Person::where('record_no', $this->content['founder'])->value('id')
            : app(Kinship::class)->founder();

        return $founder ? Person::findOrFail($founder)->children()->withCount('children')->get() : collect();
    }

    /** Visitors read a branch's name only when the family chose to show them, and never the name of someone living. */
    public function names(Person $branch): bool
    {
        return auth()->user()?->isMember()
            || (($this->content['show_branch_names'] ?? false) === true && $branch->living_status !== LivingStatus::Living && ! $branch->concealed());
    }
}
