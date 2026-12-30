<?php

namespace App\Livewire\Admin;

use DateTimeZone;
use Livewire\Component;

class Site extends Component
{
    use ForAdmins;

    public string $name = '';

    public string $locale = 'en';

    public string $timezone = '';

    public bool $joining = true;

    public function mount(): void
    {
        $this->fill(['name' => config('family.name'), 'locale' => config('family.locale'), 'timezone' => config('family.timezone'), 'joining' => (bool) config('family.joining')]);
    }

    public function save(): void
    {
        $this->name = trim($this->name);
        $this->validate([
            'name' => 'required|string|max:60',
            'locale' => 'required|in:'.implode(',', array_keys(config('family.locales'))),
            'timezone' => 'required|timezone:all',
            'joining' => 'boolean',
        ]);
        $this->keep(['family.name' => $this->name, 'app.locale' => $this->locale, 'family.timezone' => $this->timezone, 'family.joining' => $this->joining]);
    }

    public function render()
    {
        return view('livewire.admin.site', ['zones' => DateTimeZone::listIdentifiers()])->title(__('Site settings'));
    }
}
