@props(['messages', 'emailed' => false])
{{-- The sender can change the words first. Nothing is sent from here: WhatsApp opens with the message, and the sender chooses the chat. --}}
<div {{ $attributes->class('note space-y-4') }} wire:key="{{ md5(implode($messages)) }}" x-data="invitation(@js($messages), @js(app()->getLocale()))">
    <p role="status">{{ $emailed ? __('The invitation was emailed. You can also send this message yourself.') : __('Send this message to them. The link in it is not shown again.') }}</p>
    <div wire:ignore>
        <label for="invitation-language" class="mb-1 block font-semibold">{{ __('Language of the message') }}</label>
        <select id="invitation-language" class="field" x-model="language" @change="write()">
            @foreach (config('family.locales') as $code => $locale) <option value="{{ $code }}" lang="{{ $code }}">{{ $locale['label'] }}</option> @endforeach
        </select>
        <label for="invitation-message" class="mt-4 mb-1 block font-semibold">{{ __('Message') }}</label>
        <textarea id="invitation-message" class="field wrap-anywhere" rows="12" x-ref="message" x-model="message" :lang="language" :dir="language === 'ha-Arab' ? 'rtl' : 'ltr'">{{ $messages[app()->getLocale()] }}</textarea>
    </div>
    <div class="flex flex-wrap items-center gap-3">
        <a class="button" target="_blank" rel="noopener noreferrer" :href="'https://wa.me/?text=' + encodeURIComponent(message)">{{ __('Open WhatsApp') }}</a>
        <button type="button" class="button-plain" @click="copy()">{{ __('Copy the message') }}</button>
        <span role="status" class="empty:hidden" x-text="copied ? @js(__('Copied.')) : ''"></span>
    </div>
    <p class="text-soft">{{ __('In WhatsApp, choose the person and press send. The link works once, for 14 days.') }}</p>
</div>
