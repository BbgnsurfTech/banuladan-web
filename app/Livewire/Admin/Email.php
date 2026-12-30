<?php

namespace App\Livewire\Admin;

use App\Notifications\FamilyMail;
use App\Support\Settings;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Livewire\Component;
use Throwable;

/** The mailbox that the site sends from. The password is stored encrypted and never shown again. */
class Email extends Component
{
    use ForAdmins;

    public string $host = '';

    public int $port = 465;

    public string $username = '';

    public string $password = '';

    public string $address = '';

    public string $sender = '';

    public string $problem = '';

    public function mount(): void
    {
        $this->show();
    }

    private function show(): void
    {
        $on = config('mail.default') === 'smtp';
        $this->fill([
            'host' => $on ? (string) config('mail.mailers.smtp.host') : '',
            'port' => $on ? (int) config('mail.mailers.smtp.port') : 465,
            'username' => $on ? (string) config('mail.mailers.smtp.username') : '',
            'password' => '',
            'address' => config('mail.from.address') === 'hello@example.com' ? '' : (string) config('mail.from.address'),
            'sender' => config('family.name'),
        ]);
        if ($on && config('mail.from.name')) {
            $this->sender = config('mail.from.name');
        }
    }

    public function save(): void
    {
        $this->host = trim($this->host);
        $this->username = trim($this->username);
        $data = $this->validate([
            'host' => ['required', 'max:255', 'regex:/^[a-z0-9][a-z0-9.\-]*$/i'],
            'port' => 'required|in:465,587',
            'username' => 'required|string|max:255',
            // The saved password must not be sent to a server that someone typed later.
            'password' => $this->sameMailbox() ? 'nullable|string|max:255' : 'required|string|max:255',
            'address' => 'required|email|max:255',
            'sender' => 'required|string|max:60',
        ]);
        $this->keep([
            'mail.default' => 'smtp',
            'mail.mailers.smtp.host' => $data['host'],
            'mail.mailers.smtp.port' => $data['port'],
            'mail.mailers.smtp.scheme' => $data['port'] == 465 ? 'smtps' : 'smtp',
            'mail.mailers.smtp.username' => $data['username'],
            'mail.from.address' => $data['address'],
            'mail.from.name' => $data['sender'],
        ] + ($this->password !== '' ? ['mail.mailers.smtp.password' => $this->password] : []));
        $this->password = '';
        $this->problem = '';
    }

    public function test(): void
    {
        $this->problem = '';
        config(['mail.mailers.smtp.timeout' => 20]);
        Mail::purge();

        try {
            Notification::sendNow(auth()->user(), new FamilyMail(fn () => [
                'subject' => __('The email of the site works'),
                'lines' => [__('This is a test that you asked for on the administration pages.')],
                'button' => __('Administration'),
                'url' => route('admin.overview'),
            ]));
            $this->done = __('A test was sent to :email. Look in the spam folder too.', ['email' => auth()->user()->email]);
        } catch (Throwable $e) {
            $this->problem = mb_substr($e->getMessage(), 0, 400);
        }
    }

    /** Goes back to what .env says. */
    public function forget(): void
    {
        $this->keep(array_fill_keys(['mail.default', 'mail.mailers.smtp.host', 'mail.mailers.smtp.port', 'mail.mailers.smtp.scheme', 'mail.mailers.smtp.username', 'mail.mailers.smtp.password', 'mail.from.address', 'mail.from.name'], null));
        $this->show();
    }

    private function sameMailbox(): bool
    {
        return filled(config('mail.mailers.smtp.password')) && $this->host === config('mail.mailers.smtp.host') && $this->username === config('mail.mailers.smtp.username');
    }

    public function render()
    {
        return view('livewire.admin.email', [
            'sends' => ! in_array(config('mail.default'), ['log', 'array'], true),
            'chosen' => app(Settings::class)->has('mail.default'),
            'known' => $this->sameMailbox(),
        ])->title(__('Email'));
    }
}
