<?php

namespace App\Support;

use App\Models\Person;
use App\Models\RecordQuestion;
use Illuminate\Support\Facades\DB;

/**
 * Brings many questions about the record in from a CSV file, with a column "key" and, for each language, "question_en", "detail_en" and "choices_en".
 * "people" holds record numbers, and choices are separated by "|". The same list can come again: the key finds the question, and its answers stay.
 */
class QuestionList
{
    /** @var list<string> */
    public array $errors = [];

    /** @var array<string, array{texts: array, people: int[]}> */
    public array $rows = [];

    public int $new = 0;

    public int $known = 0;

    public int $settled = 0;

    public function __construct(private string $path) {}

    public function check(): bool
    {
        $this->errors = $this->rows = [];
        $first = array_key_first(config('family.locales'));
        $numbers = Person::pluck('record_no')->flip();

        foreach (FamilyCsv::read($this->path, ['key', 'question_'.strtolower($first)]) as $line => $row) {
            if ($row['key'] === '' || mb_strlen($row['key']) > 40 || isset($this->rows[$row['key']])) {
                $this->errors[] = __('Line :line, the key is missing, too long or there twice.', ['line' => $line]);

                continue;
            }
            $texts = [];
            foreach (array_keys(config('family.locales')) as $locale) {
                $of = fn (string $column) => $row[$column.'_'.strtolower($locale)] ?? '';
                if ($of('question') !== '') {
                    $texts[$locale] = ['question' => $of('question'), 'detail' => $of('detail'), 'choices' => array_values(array_filter(array_map(trim(...), explode('|', $of('choices'))), filled(...)))];
                }
            }
            $counts = array_unique(array_map(fn ($text) => count($text['choices']), $texts));
            if (! isset($texts[$first]) || max(array_map(fn ($text) => mb_strlen($text['question']), $texts)) > 500) {
                $this->errors[] = __('Line :line, the question is missing or too long.', ['line' => $line]);
            } elseif (count($counts) > 1 || max($counts) > RecordQuestion::CHOICES) {
                $this->errors[] = __('Line :line, every language needs the same number of answers to choose from, and at most :count.', ['line' => $line, 'count' => RecordQuestion::CHOICES]);
            } else {
                $question = new RecordQuestion(['texts' => $texts, 'people' => array_map(intval(...), preg_split('/\D+/', $row['people'] ?? '', -1, PREG_SPLIT_NO_EMPTY))]);
                if ($missing = array_filter($question->numbers(), fn (int $no) => ! isset($numbers[$no]) && Removal::nameOfNumber($no) === '')) {
                    $this->errors[] = __('Line :line, there is nobody with the record number :numbers.', ['line' => $line, 'numbers' => implode(', ', $missing)]);
                }
                $this->rows[$row['key']] = ['texts' => $texts, 'people' => $question->people];
            }
        }

        $there = RecordQuestion::whereIn('key', array_keys($this->rows))->get(['key', 'settled_at']);
        $this->settled = $there->whereNotNull('settled_at')->count();
        $this->known = $there->count() - $this->settled;
        $this->new = count($this->rows) - $there->count();

        return ! $this->errors;
    }

    /** Settled questions stay as they are. So does one whose choices changed after someone answered, because the answers would then mean something else. */
    public function run(): int
    {
        return DB::transaction(function () {
            $there = RecordQuestion::whereIn('key', array_keys($this->rows))->withCount(['answers' => fn ($answers) => $answers->whereNotNull('choice')])->get()->keyBy('key');
            $count = 0;
            foreach ($this->rows as $key => $row) {
                $question = $there[$key] ?? new RecordQuestion(['key' => $key, 'user_id' => auth()->id()]);
                $choices = fn (array $texts) => array_map(fn ($text) => $text['choices'], array_intersect_key($texts, $question->texts ?? [], $row['texts']));
                if ($question->settled_at || ($question->answers_count && $choices($row['texts']) !== $choices($question->texts))) {
                    continue;
                }
                $question->fill($row)->offsetUnset('answers_count');
                $question->save();
                $count++;
            }

            return $count;
        });
    }
}
