<?php

namespace App\Livewire\Admin;

use App\Support\Phone;
use DateTimeZone;
use Livewire\Component;

class Site extends Component
{
    use ForAdmins;

    public string $name = '';

    public string $locale = 'en';

    public string $timezone = '';

    public bool $joining = true;

    public bool $choosing = false;

    public bool $market = true;

    public bool $directory = true;

    public string $calling_code = '';

    public function mount(): void
    {
        $this->fill(['name' => config('family.name'), 'locale' => config('family.locale'), 'timezone' => config('family.timezone'), 'joining' => (bool) config('family.joining'), 'choosing' => (bool) config('family.choosing'), 'market' => (bool) config('family.market'), 'directory' => (bool) config('family.directory'), 'calling_code' => (string) config('family.calling_code')]);
    }

    public function save(): void
    {
        $this->name = trim($this->name);
        $this->calling_code = ltrim(trim($this->calling_code), '+0');
        $this->validate([
            'market' => 'boolean',
            'directory' => 'boolean',
            'calling_code' => ['required', 'regex:/^[0-9]{1,4}$/', fn ($attribute, $value, $fail) => Phone::region($value) ?: $fail(__('No country has this code.'))],
            'name' => 'required|string|max:60',
            'locale' => 'required|in:'.implode(',', array_keys(config('family.locales'))),
            'timezone' => 'required|timezone:all',
            'joining' => 'boolean',
            'choosing' => 'boolean',
        ]);
        $this->keep(['family.name' => $this->name, 'app.locale' => $this->locale, 'family.timezone' => $this->timezone, 'family.joining' => $this->joining, 'family.choosing' => $this->choosing, 'family.market' => $this->market, 'family.directory' => $this->directory, 'family.calling_code' => $this->calling_code]);
    }

    public function render()
    {
        return view('livewire.admin.site', ['zones' => DateTimeZone::listIdentifiers()])->title(__('Site settings'));
    }
}
