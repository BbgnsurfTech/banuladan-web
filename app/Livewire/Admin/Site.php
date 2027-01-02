<?php

namespace App\Livewire\Admin;

use App\Support\Phone;
use App\Support\Voices;
use DateTimeZone;
use Illuminate\Support\Number;
use Livewire\Component;

class Site extends Component
{
    use ForAdmins;

    public string $name = '';

    public string $locale = 'en';

    public string $timezone = '';

    public bool $joining = true;

    public bool $choosing = false;

    public string $two_step = 'none';

    public string $privacy_days = '';

    public string $privacy_contact = '';

    public bool $market = true;

    public bool $directory = true;

    public bool $employment = true;

    public bool $through = true;

    public bool $opportunities = true;

    public bool $ideas = true;

    public bool $fund = false;

    public string $currency = '';

    public bool $office = true;

    public bool $news = true;

    public bool $voices = true;

    public string $voices_size = '';

    public string $voices_space = '';

    public string $calling_code = '';

    /** @var array<string, string> what the family calls its relatives */
    public array $words = [];

    public function mount(): void
    {
        $this->fill(['name' => config('family.name'), 'locale' => config('family.locale'), 'timezone' => config('family.timezone'), 'joining' => (bool) config('family.joining'), 'choosing' => (bool) config('family.choosing'), 'two_step' => (string) config('family.two_step'), 'privacy_days' => (string) config('family.privacy_days'), 'privacy_contact' => (string) config('family.privacy_contact'), 'market' => (bool) config('family.market'), 'directory' => (bool) config('family.directory'), 'employment' => (bool) config('family.employment'), 'through' => (bool) config('family.through'), 'opportunities' => (bool) config('family.opportunities'), 'ideas' => (bool) config('family.ideas'), 'fund' => (bool) config('family.fund'), 'currency' => (string) config('family.currency'), 'office' => (bool) config('family.office'), 'news' => (bool) config('family.news'), 'voices' => (bool) config('family.voices'), 'voices_size' => (string) config('family.voices_size'), 'voices_space' => (string) config('family.voices_space'), 'calling_code' => (string) config('family.calling_code')]);
        foreach (self::words() as $key => $label) {
            $this->words[$key] = (string) (config('family.words')[$key] ?? '');
        }
    }

    public function save(): void
    {
        $this->name = trim($this->name);
        $this->calling_code = ltrim(trim($this->calling_code), '+0');
        $this->words = array_map(fn ($word) => is_string($word) ? trim($word) : $word, array_intersect_key($this->words, self::words()));
        $this->validate([
            'words.*' => 'nullable|string|max:40',
            'two_step' => ['required', 'in:none,admins,deciders', fn ($attribute, $value, $fail) => $value === 'none' || auth()->user()->hasEnabledTwoFactorAuthentication() ?: $fail(__('First switch on two-step sign-in for your own account, on My page.'))],
            'privacy_days' => 'required|integer|between:1,90',
            'privacy_contact' => 'nullable|string|max:200',
            'market' => 'boolean',
            'directory' => 'boolean',
            'employment' => 'boolean',
            'through' => 'boolean',
            'opportunities' => 'boolean',
            'ideas' => 'boolean',
            'fund' => 'boolean',
            'currency' => 'required|string|max:5',
            'office' => 'boolean',
            'news' => 'boolean',
            'voices' => 'boolean',
            'voices_size' => 'required|integer|between:1,200',
            'voices_space' => 'required|integer|between:10,100000',
            'calling_code' => ['required', 'regex:/^[0-9]{1,4}$/', fn ($attribute, $value, $fail) => Phone::region($value) ?: $fail(__('No country has this code.'))],
            'name' => 'required|string|max:60',
            'locale' => 'required|in:'.implode(',', array_keys(config('family.locales'))),
            'timezone' => 'required|timezone:all',
            'joining' => 'boolean',
            'choosing' => 'boolean',
        ]);
        $this->keep(['family.name' => $this->name, 'app.locale' => $this->locale, 'family.timezone' => $this->timezone, 'family.joining' => $this->joining, 'family.choosing' => $this->choosing, 'family.two_step' => $this->two_step, 'family.privacy_days' => (int) $this->privacy_days, 'family.privacy_contact' => trim($this->privacy_contact), 'family.market' => $this->market, 'family.directory' => $this->directory, 'family.employment' => $this->employment, 'family.through' => $this->through, 'family.opportunities' => $this->opportunities, 'family.ideas' => $this->ideas, 'family.fund' => $this->fund, 'family.currency' => trim($this->currency), 'family.office' => $this->office, 'family.news' => $this->news, 'family.voices' => $this->voices, 'family.voices_size' => (int) $this->voices_size, 'family.voices_space' => (int) $this->voices_space, 'family.calling_code' => $this->calling_code, 'family.words' => array_map('strval', $this->words)]);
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
        return view('livewire.admin.site', ['labels' => self::words(), 'used' => Number::fileSize(Voices::used(), 1), 'zones' => DateTimeZone::listIdentifiers()])->title(__('Site settings'));
    }
}
