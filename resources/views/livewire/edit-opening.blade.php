<div>
<section class="hero">
    <div class="mx-auto max-w-page px-4 py-8 md:py-12">
        <p class="app:hidden"><a class="inline-flex min-h-11 items-center underline underline-offset-4" href="{{ $opening ? route('opportunities.show', $opening) : route('opportunities') }}">{{ $opening ? __('Back') : __('Back to the opportunities') }}</a></p>
        <h1 class="mt-2 wrap-anywhere">{{ $opening ? __('Change this opportunity') : __('Share an opportunity') }}</h1>
        <p class="mt-3 max-w-2xl text-lg">{{ __('Every member can read it. Share only what you believe is real, and never something that asks for money first.') }}</p>
    </div>
</section>
<x-relief />
<div class="mx-auto max-w-page px-4 py-10">
    <form wire:submit="save" class="panel max-w-2xl space-y-5">
        <x-draft-note :from="$draftFrom" />
        <x-select name="about.kind" :label="__('What is it?')" :options="['' => __('Choose')] + App\Enums\Chance::options()" wire:model="about.kind" required />
        <x-input name="about.title" :label="__('Title')" wire:model="about.title" dir="auto" maxlength="120" required />
        <div class="grid gap-5 sm:grid-cols-2">
            <x-input name="about.host" :label="__('Who offers it? (optional)')" wire:model="about.host" dir="auto" maxlength="120" />
            <x-input name="about.town" :label="__('Where? (optional)')" wire:model="about.town" dir="auto" maxlength="80" />
        </div>
        <x-textarea name="about.about" :label="__('What should relatives know? Who can apply, and how?')" rows="6" wire:model="about.about" required />
        <x-input name="about.link" :label="__('Web address with the details (optional)')" wire:model="about.link" dir="ltr" inputmode="url" autocapitalize="none" maxlength="500" />
        <div class="grid gap-5 sm:grid-cols-2">
            <x-input name="about.closes_on" type="date" :label="__('Last day to apply (optional)')" wire:model="about.closes_on" />
            <x-select name="about.field" :label="__('Field (optional)')" :options="['' => __('Any')] + App\Enums\Field::options()" wire:model="about.field" />
        </div>
        <p class="text-soft">{{ __('It leaves the list by itself after the last day. Without a last day it stays for :days days.', ['days' => App\Models\Opening::DAYS]) }}</p>
        <div class="flex flex-wrap items-center gap-4">
            <button class="button">{{ $opening ? __('Save') : __('Share it') }}</button>
            @if (! $opening) <x-draft :parts="['about']" :kept="$draftFrom" /> @endif
        </div>
    </form>
</div>
</div>
