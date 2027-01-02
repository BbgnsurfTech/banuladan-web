<?php

namespace App\Livewire\Admin;

use Livewire\Component;

/** Who may come in, how they sign in, and what the page about privacy promises. */
class Joining extends Component
{
    use ForAdmins;

    public bool $joining = true;

    public bool $choosing = false;

    public string $two_step = 'none';

    public string $privacy_days = '';

    public string $privacy_contact = '';

    public function mount(): void
    {
        $this->fill(['joining' => (bool) config('family.joining'), 'choosing' => (bool) config('family.choosing'), 'two_step' => (string) config('family.two_step'), 'privacy_days' => (string) config('family.privacy_days'), 'privacy_contact' => (string) config('family.privacy_contact')]);
    }

    public function save(): void
    {
        $this->validate([
            'joining' => 'boolean',
            'choosing' => 'boolean',
            'two_step' => ['required', 'in:none,admins,deciders', fn ($attribute, $value, $fail) => $value === 'none' || auth()->user()->hasEnabledTwoFactorAuthentication() ?: $fail(__('First switch on two-step sign-in for your own account, on My page.'))],
            'privacy_days' => 'required|integer|between:1,90',
            'privacy_contact' => 'nullable|string|max:200',
        ]);
        $this->keep(['family.joining' => $this->joining, 'family.choosing' => $this->choosing, 'family.two_step' => $this->two_step, 'family.privacy_days' => (int) $this->privacy_days, 'family.privacy_contact' => trim($this->privacy_contact)]);
    }

    public function render()
    {
        return view('livewire.admin.joining')->title(__('Joining and privacy'));
    }
}
