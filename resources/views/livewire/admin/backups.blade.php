<x-admin :title="__('Backups')" :intro="__('A backup holds every name, account and setting. Keep a copy outside the site, and never share it.')" :$done :problem="$chosen ? '' : $problem">
    <section class="panel">
        <button class="button" wire:click="make" wire:loading.attr="disabled" wire:target="make"><span wire:loading.remove wire:target="make">{{ __('Make a backup now') }}</span><span wire:loading wire:target="make">{{ __('Working on it') }}</span></button>
 @if ($recordings)
            <x-tick :label="__('With the voice recordings').' ('.$recordings.')'" :help="__('Automatic backups leave the recordings out, because they are large. Make a backup with them from time to time, download it, and delete it here to free the space.')" wire:model="voices" class="mt-1" />
        @endif
        <form wire:submit="save" class="mt-6 grid items-end gap-5 border-t border-line pt-6 sm:grid-cols-[1fr_1fr_auto]">
            <x-select name="every" :label="__('Automatic backup')" :options="['day' => __('Every day'), 'week' => __('Every week'), 'never' => __('Never')]" wire:model="every" />
            <x-input name="keep" type="number" min="2" max="60" :label="__('How many to keep')" wire:model="keep" />
            <button class="button-plain">{{ __('Save') }}</button>
        </form>
        <p class="mt-3 text-soft">{{ __('Backups that you make by hand stay until you delete them.') }}</p>
        @unless ($cron)
            <details class="mt-3"><summary class="link min-h-11 cursor-pointer">{{ __('Automatic backups run when an administrator visits. To make them run without a visit:') }}</summary>
                <p class="mt-2">{{ __('In cPanel, open Cron Jobs, choose every five minutes, and paste this command:') }}</p>
                <p class="note mt-2 break-all select-all" dir="ltr"><code>cd {{ base_path() }} && php artisan schedule:run >/dev/null 2>&1</code></p>
            </details>
        @endunless
    </section>
    <h2 class="mt-12">{{ __('Backups on the site') }}</h2>
    @if (! $backups) <p class="note mt-3">{{ __('There are none yet.') }}</p> @endif
    <ul class="mt-4 space-y-4">
        @foreach ($backups as $backup)
            <li class="card" wire:key="{{ $backup['name'] }}">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <p><span class="font-semibold"><bdi>{{ $backup['made_at']->timezone(config('family.timezone'))->format('d/m/Y H:i') }}</bdi></span>
                        <span class="block text-sm text-soft">{{ $reasons[$backup['why']] }}, <bdi>{{ Number::fileSize($backup['size'], 1) }}</bdi></span></p>
                    @if ($chosen !== $backup['name']) <button class="button-plain" wire:click="choose('{{ $backup['name'] }}')">{{ __('Open') }}</button> @endif
                </div>
                @if ($chosen === $backup['name'])
                    <div class="mt-5 grid items-start gap-8 border-t border-line pt-5 md:grid-cols-2">
                        <form data-quiet method="post" action="{{ route('admin.backups.download', $backup['name']) }}" class="space-y-3">
                            @csrf
                            <h3 class="font-semibold">{{ __('Download') }}</h3>
                            <x-input name="password" id="download-password" type="password" :label="__('Your password')" autocomplete="current-password" required />
                            <button class="button">{{ __('Download') }}</button>
                        </form>
                        <form wire:submit="restore" class="space-y-3">
                            <h3 class="font-semibold">{{ __('Put this backup back') }}</h3>
                            <p class="text-soft">{{ __('The record, accounts and settings become what they were then. What is there now is copied first. Everyone has to sign in again.') }}</p>
                            <label class="mb-1 block font-semibold" for="restore-password">{{ __('Your password') }}</label>
                            <input id="restore-password" type="password" class="field" wire:model="password" autocomplete="current-password" required>
                            @if ($problem) <p class="error" role="alert">{{ $problem }}</p> @endif
                            <button class="button-plain text-hot!" wire:loading.attr="disabled" wire:target="restore">{{ __('Put it back') }}</button>
                        </form>
                    </div>
                    <p class="mt-4 flex gap-6"><button class="link min-h-11 cursor-pointer" wire:click="choose(null)">{{ __('Close') }}</button>
                        <button class="link min-h-11 cursor-pointer" wire:click="remove('{{ $backup['name'] }}')" wire:confirm="{{ __('Delete this backup? This cannot be undone.') }}">{{ __('Delete') }}</button></p>
                @endif
            </li>
        @endforeach
    </ul>
</x-admin>
