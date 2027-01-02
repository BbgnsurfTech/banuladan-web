<?php

namespace App\Livewire\Admin;

use Livewire\Component;

class Words extends Component
{
    use ForAdmins;

    /** @var array<string, string> what the family calls its relatives */
    public array $words = [];

    public function mount(): void
    {
        foreach (self::words() as $key => $label) {
            $this->words[$key] = (string) (config('family.words')[$key] ?? '');
        }
    }

    public function save(): void
    {
        $this->words = array_map(fn ($word) => is_string($word) ? trim($word) : $word, array_intersect_key($this->words, self::words()));
        $this->validate(['words.*' => 'nullable|string|max:40']);
        $this->keep(['family.words' => array_map('strval', $this->words)]);
    }

    /** @return array<string, string> */
    public static function words(): array
    {
        return [
            'father' => __('Father'), 'mother' => __('Mother'),
            'fathers_brother' => __("Uncle, on the father's side"), 'fathers_sister' => __("Aunt, on the father's side"),
            'mothers_brother' => __("Uncle, on the mother's side"), 'mothers_sister' => __("Aunt, on the mother's side"),
            'grandparent' => __('Two or more generations above'),
            'brother' => __('Brother or male cousin'), 'sister' => __('Sister or female cousin'),
            'son' => __('Son'), 'daughter' => __('Daughter'),
            'brothers_son' => __('Son of a brother or male cousin'), 'brothers_daughter' => __('Daughter of a brother or male cousin'),
            'sisters_son' => __('Son of a sister or female cousin'), 'sisters_daughter' => __('Daughter of a sister or female cousin'),
            'grandchild' => __('Two generations below'), 'great_grandchild' => __('Three generations below'),
            'husband' => __('Husband'), 'wife' => __('Wife'),
        ];
    }

    public function render()
    {
        return view('livewire.admin.words', ['labels' => self::words()])->title(__('Words for relatives'));
    }
}
