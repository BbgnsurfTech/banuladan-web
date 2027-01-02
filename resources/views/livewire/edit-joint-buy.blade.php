<div>
<x-hero :title="$buy ? __('Change what we buy together') : __('Start buying together')" :back="$buy ? [route('market.together.show', $buy), __('Back')] : [route('market.together'), __('Back')]"
    :intro="__('You ask the seller for the price of a large amount, relatives say how much they take, and you buy it for all of them.')" />
<div class="mx-auto max-w-page px-4 py-10">
    <form wire:submit="save" class="panel max-w-2xl space-y-5">
        <x-draft-note :from="$draftFrom" />
        @if ($fixed) <p class="note">{{ __('Relatives have joined already, so what it is, the amount and the price stay as they are.') }}</p> @endif
        <fieldset @disabled($fixed) class="space-y-5 disabled:opacity-60">
            <x-input name="about.title" :label="__('What do you buy together?')" wire:model="about.title" dir="auto" maxlength="120" :placeholder="__('For example rice from the mill')" required />
            <x-select name="about.trade" :label="__('What kind is it?')" :options="['' => __('Choose')] + App\Enums\Trade::options()" wire:model="about.trade" required />
            <div class="grid gap-5 sm:grid-cols-2">
                <x-input name="about.unit" :label="__('What is one part?')" wire:model="about.unit" dir="auto" maxlength="30" :placeholder="__('For example a bag of 50 kg')" required />
                <x-input name="about.target" :label="__('How many parts are needed?')" wire:model="about.target" inputmode="numeric" maxlength="7" required />
                <x-input name="about.price" :label="__('Price of one part, in :currency', ['currency' => config('family.currency')])" wire:model="about.price" inputmode="numeric" maxlength="15" required />
                <x-input name="about.price_alone" :label="__('What one costs alone, in :currency (optional)', ['currency' => config('family.currency')])" wire:model="about.price_alone" inputmode="numeric" maxlength="15" />
            </div>
        </fieldset>
        <x-textarea name="about.about" :label="__('Where do you buy it, how do relatives get their part, and when do they pay?')" rows="5" wire:model="about.about" required />
        <div class="grid gap-5 sm:grid-cols-2">
            <x-input name="about.ends_on" type="date" :label="__('Last day to join')" wire:model="about.ends_on" required />
            <x-input name="about.town" :label="__('Town')" wire:model="about.town" dir="auto" maxlength="80" />
            @if (! $buy) <x-input name="own" type="number" min="0" :label="__('How many do you take yourself?')" wire:model="own" /> @endif
        </div>
        <x-phone name="about.whatsapp" key="whatsapp" :label="__('WhatsApp number')" />
        <p class="text-soft">{{ __('Every member sees this number, also when you hide it on My page.') }}</p>
        <div class="flex flex-wrap items-center gap-4">
            <button class="button">{{ $buy ? __('Save') : __('Start it') }}</button>
            @if (! $buy) <x-draft :parts="['about', 'country', 'own']" :kept="$draftFrom" /> @endif
        </div>
    </form>
</div>
</div>
