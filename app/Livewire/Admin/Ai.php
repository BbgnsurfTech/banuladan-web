<?php

namespace App\Livewire\Admin;

use App\Support\Answerer;
use App\Support\Assistant;
use App\Support\Settings;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;
use Livewire\Component;
use RuntimeException;

/** The family's own key for an AI service. It is stored encrypted, and only its last letters are shown. */
class Ai extends Component
{
    use ForAdmins;

    public string $provider = '';

    public string $url = '';

    public string $key = '';

    public string $model = '';

    /** @var list<string> what the service offers, once someone asked for it */
    #[Locked]
    public array $models = [];

    public string $problem = '';

    /** Whether members may ask about the family, and how often each of them on one day. */
    public bool $ask = true;

    /** Whether the round button of the helper stands on every page. */
    public bool $ask_button = true;

    public string $ask_limit = '';

    public string $ask_limit_all = '';

    public string $ask_keep = '';

    public string $helper = '';

    public string $helper_ajami = '';

    public function mount(): void
    {
        $this->fillIn();
        $this->fill(['ask' => (bool) config('family.ask'), 'ask_button' => (bool) config('family.ask_button'), 'ask_limit' => (string) config('family.ask_limit'), 'ask_limit_all' => (string) config('family.ask_limit_all'), 'ask_keep' => (string) config('family.ask_keep'), 'helper' => (string) config('family.helper'), 'helper_ajami' => (string) config('family.helper_ajami')]);
    }

    public function updatedProvider(): void
    {
        $saved = Assistant::service();
        $same = $saved && $saved['provider'] === $this->provider;
        $this->url = $same && $this->provider === 'other' ? $saved['url'] : '';
        $this->model = $same ? $saved['model'] : (string) config("family.ai.providers.{$this->provider}.model");
        $this->reset('key', 'models', 'problem');
        $this->resetErrorBag();
    }

    /** A key is only kept when the service accepts it. */
    public function save(): void
    {
        $this->problem = '';
        $this->model = trim($this->model);
        $this->validate(['model' => 'required|string|max:200']);
        $service = $this->service();

        try {
            Assistant::test($service);
        } catch (RuntimeException $e) {
            $this->problem = $e->getMessage();

            return;
        }
        // The two older settings only knew Anthropic. A version that reads them must not find another service's key there.
        $this->keep(['family.ai.service' => $service, 'family.ai.key' => null, 'family.ai.model' => null]);
        $this->done = __('Saved. The key works.');
        $this->key = '';
    }

    public function saveAsking(): void
    {
        [$this->ask_limit, $this->ask_limit_all, $this->ask_keep] = [trim($this->ask_limit), trim($this->ask_limit_all), trim($this->ask_keep)];
        [$this->helper, $this->helper_ajami] = [trim($this->helper), trim($this->helper_ajami)];
        $this->validate(['ask' => 'boolean', 'ask_button' => 'boolean', 'ask_limit' => 'required|integer|min:1|max:500', 'ask_limit_all' => 'required|integer|min:0|max:100000', 'ask_keep' => 'required|integer|min:0|max:3650', 'helper' => 'required|string|max:30', 'helper_ajami' => 'nullable|string|max:30']);
        $this->keep(['family.helper' => $this->helper, 'family.helper_ajami' => $this->helper_ajami, 'family.ask' => $this->ask, 'family.ask_button' => $this->ask_button, 'family.ask_limit' => (int) $this->ask_limit, 'family.ask_limit_all' => (int) $this->ask_limit_all, 'family.ask_keep' => (int) $this->ask_keep]);
    }

    public function findModels(): void
    {
        $this->problem = '';

        try {
            $this->models = Assistant::models($this->service());
            $this->done = $this->models ? __('Click in the box for the model and write part of a name to see what fits.') : __('This service gave no list. Write the name of the model yourself.');
        } catch (RuntimeException $e) {
            $this->problem = $e->getMessage();
        }
    }

    public function forget(): void
    {
        $this->keep(['family.ai.service' => null, 'family.ai.key' => null, 'family.ai.model' => null]);
        $this->reset('key', 'models', 'problem');
        $this->fillIn();
    }

    private function fillIn(): void
    {
        $saved = Assistant::service();
        $this->provider = $saved['provider'] ?? array_key_first(config('family.ai.providers'));
        $this->url = $this->provider === 'other' ? $saved['url'] : '';
        $this->model = $saved['model'] ?? config("family.ai.providers.{$this->provider}.model");
    }

    /**
     * What the form says now. The saved key only goes to the service and the address it was saved for.
     *
     * @return array{provider: string, url: string, key: string, model: string}
     */
    private function service(): array
    {
        $this->key = trim($this->key);
        $this->url = rtrim(trim($this->url), '/');
        $this->validate([
            'provider' => 'required|in:'.implode(',', array_keys(config('family.ai.providers'))),
            'url' => $this->provider === 'other' ? ['required', 'string', 'max:300', 'url:https', 'regex:~^https://[^@?#\s]+$~'] : 'nullable',
            'key' => ['nullable', 'string', 'max:500', 'regex:/^[\x21-\x7e]+$/'],
        ]);
        $url = $this->provider === 'other' ? $this->url : config("family.ai.providers.{$this->provider}.url");
        $saved = Assistant::service();
        $key = $this->key;
        if ($key === '' && $saved && $saved['provider'] === $this->provider && $saved['url'] === $url) {
            $key = $saved['key'];
        }
        if ($key === '') {
            throw ValidationException::withMessages(['key' => __('Write the key of this service.')]);
        }

        return ['provider' => $this->provider, 'url' => $url, 'key' => $key, 'model' => $this->model];
    }

    public function render()
    {
        $saved = Assistant::service();
        $names = array_map(fn ($provider) => $provider['name'] ?? __('Another service'), config('family.ai.providers'));
        $settings = app(Settings::class);

        return view('livewire.admin.ai', [
            'saved' => $saved ? ['name' => $names[$saved['provider']] ?? $saved['provider'], 'model' => $saved['model'], 'end' => mb_substr($saved['key'], -4)] : null,
            'same' => $saved && $saved['provider'] === $this->provider,
            'chosen' => $settings->has('family.ai.service') || $settings->has('family.ai.key'),
            'used' => Answerer::used(),
            'names' => $names,
            'keys' => config("family.ai.providers.{$this->provider}.keys"),
        ])->title(__('AI help'));
    }
}
