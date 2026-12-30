<?php

namespace App\Livewire\Admin;

use App\Support\Assistant;
use App\Support\Settings;
use Livewire\Component;
use RuntimeException;

/** The family's own key for Claude. It is stored encrypted, and only its last letters are shown. */
class Ai extends Component
{
    use ForAdmins;

    public string $key = '';

    public string $model = '';

    public string $problem = '';

    public function mount(): void
    {
        $this->model = config('family.ai.model');
    }

    /** A key is only kept when the service accepts it. */
    public function save(): void
    {
        $this->problem = '';
        $this->key = trim($this->key);
        $this->validate(['key' => Assistant::ready() ? 'nullable|string|max:300' : 'required|string|max:300', 'model' => 'required|in:'.implode(',', array_keys(config('family.ai.models')))]);

        try {
            Assistant::test($this->key ?: config('family.ai.key'), $this->model);
        } catch (RuntimeException $e) {
            $this->problem = $e->getMessage();

            return;
        }
        $this->keep(['family.ai.model' => $this->model] + ($this->key !== '' ? ['family.ai.key' => $this->key] : []));
        $this->done = __('Saved. The key works.');
        $this->key = '';
    }

    public function forget(): void
    {
        $this->keep(['family.ai.key' => null, 'family.ai.model' => null]);
        $this->model = config('family.ai.model');
    }

    public function render()
    {
        return view('livewire.admin.ai', [
            'end' => Assistant::ready() ? mb_substr(config('family.ai.key'), -4) : null,
            'chosen' => app(Settings::class)->has('family.ai.key'),
            'models' => config('family.ai.models'),
        ])->title(__('AI help'));
    }
}
