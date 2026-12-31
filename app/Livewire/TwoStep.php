<?php

namespace App\Livewire;

use App\Livewire\Concerns\SlowsDown;
use App\Livewire\Concerns\Tells;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Laravel\Fortify\Actions\ConfirmTwoFactorAuthentication;
use Laravel\Fortify\Actions\EnableTwoFactorAuthentication;
use Laravel\Fortify\Actions\GenerateNewRecoveryCodes;
use Laravel\Fortify\Contracts\TwoFactorAuthenticationProvider;
use Laravel\Fortify\Fortify;
use Livewire\Attributes\Locked;
use Livewire\Component;

/** A member switches two-step sign-in on or off: the password, and then a code from their phone. */
class TwoStep extends Component
{
    use SlowsDown, Tells;

    public string $password = '';

    public string $code = '';

    /** The password was right, and the phone comes next. */
    #[Locked]
    public bool $open = false;

    /** Shown once, right after they were made. @var string[] */
    #[Locked]
    public array $codes = [];

    public function mount()
    {
        return auth()->user()->isMember() ? null : $this->redirectRoute('waiting');
    }

    public function start(): void
    {
        abort_if(auth()->user()->hasEnabledTwoFactorAuthentication(), 409);
        $this->checkPassword();
        app(EnableTwoFactorAuthentication::class)(auth()->user(), true);
        $this->open = true;
    }

    public function confirm(): void
    {
        $user = auth()->user();
        abort_unless($this->open && ! $user->hasEnabledTwoFactorAuthentication(), 409);
        $this->slowDown('two-step-code', 30, 'code');
        $this->code = preg_replace('/\D+/', '', $this->code);
        try {
            app(ConfirmTwoFactorAuthentication::class)($user, $this->code);
        } catch (ValidationException) {
            throw ValidationException::withMessages(['code' => __('This code is not right. Wait for the next one, and check that the clock of your phone is right.')]);
        }
        // Whoever is signed in elsewhere needs the code from now on, too.
        $user->setRememberToken(null);
        $user->save();
        DB::table('sessions')->where('user_id', $user->id)->where('id', '!=', session()->getId())->delete();
        $this->codes = $user->recoveryCodes();
        $this->reset('open', 'code');
        $this->say(__('Two-step sign-in is on. Now keep your recovery codes.'));
    }

    public function newCodes(): void
    {
        abort_unless(auth()->user()->hasEnabledTwoFactorAuthentication(), 409);
        $this->checkPassword();
        app(GenerateNewRecoveryCodes::class)(auth()->user());
        $this->codes = auth()->user()->recoveryCodes();
        $this->say(__('These are your new codes. The old ones no longer work.'));
    }

    public function stop(): void
    {
        $this->checkPassword();
        auth()->user()->stopTwoStep();
        $this->reset('open', 'codes');
        $this->say(__('Two-step sign-in is off.'));
    }

    private function checkPassword(): void
    {
        $this->slowDown('two-step', 20, 'password');
        $this->validate(['password' => 'required|current_password']);
        $this->reset('password');
    }

    /** What the app on the phone reads. */
    private function address(string $key): string
    {
        return app(TwoFactorAuthenticationProvider::class)->qrCodeUrl(config('family.name'), auth()->user()->email, $key);
    }

    private function picture(string $address): ?string
    {
        // Without this part of PHP there is no picture, but the key can still be typed.
        return extension_loaded('xmlwriter') ? 'data:image/svg+xml;base64,'.base64_encode((new Writer(new ImageRenderer(new RendererStyle(240, 2), new SvgImageBackEnd)))->writeString($address)) : null;
    }

    public function render()
    {
        $user = auth()->user();
        $on = $user->hasEnabledTwoFactorAuthentication();
        $key = $this->open && ! $on ? Fortify::currentEncrypter()->decrypt($user->two_factor_secret) : null;

        return view('livewire.two-step', [
            'on' => $on,
            'key' => $key,
            'address' => $key ? $this->address($key) : null,
            'picture' => $key ? $this->picture($this->address($key)) : null,
            'needed' => $user->needsTwoStep(),
            'demanded' => $user->demandsTwoStep(),
            'left' => $on ? count($user->recoveryCodes()) : 0,
        ])->title(__('Two-step sign-in'));
    }
}
