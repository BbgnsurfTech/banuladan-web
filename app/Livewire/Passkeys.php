<?php

namespace App\Livewire;

use App\Livewire\Concerns\SlowsDown;
use App\Livewire\Concerns\Tells;
use Laravel\Passkeys\Actions\DeletePasskey;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * A member's passkeys: signing in with the fingerprint, the face or the code of their phone.
 * The browser makes and uses them with Fortify's own addresses (resources/js/passkeys.js).
 */
class Passkeys extends Component
{
    use SlowsDown, Tells;

    public string $password = '';

    /** The password was right, and the phone comes next. */
    #[Locked]
    public bool $open = false;

    public function start(): void
    {
        $this->slowDown('passkey', 20, 'password');
        $this->validate(['password' => 'required|current_password']);
        $this->reset('password');
        // Fortify takes a new passkey only from someone who just gave their password.
        session()->passwordConfirmed();
        $this->open = true;
    }

    /** The browser says that the new passkey is kept. The next one needs the password again. */
    public function added(): void
    {
        $this->stop();
        $this->say(__('Your passkey is added. Next time, press “Sign in with a passkey”.'));
    }

    public function stop(): void
    {
        session()->forget('auth.password_confirmed_at');
        $this->reset('open', 'password');
    }

    public function remove(int $id): void
    {
        app(DeletePasskey::class)(auth()->user(), auth()->user()->passkeys()->findOrFail($id));
        $this->say(__('The passkey no longer opens your account. You can also delete it from the passwords of that phone or computer.'));
    }

    public function render()
    {
        return view('livewire.passkeys', ['passkeys' => auth()->user()->passkeys()->latest('id')->get()])->title(__('Passkeys'));
    }
}
