<div>
<section class="hero">
    <div class="mx-auto max-w-page px-4 py-8 md:py-12">
        <p class="app:hidden"><a class="inline-flex min-h-11 items-center underline underline-offset-4" href="{{ $shop ? route('market.show', $shop) : route('market') }}">{{ $shop ? __('See my advert') : __('Back to the market') }}</a></p>
        <h1 class="mt-2 wrap-anywhere">{{ $shop ? $shop->name : __('Place an advert') }}</h1>
        <p class="mt-3 max-w-2xl text-lg">{{ $shop ? __('Every change is in the market as soon as you save it.') : __('First tell your relatives about your business. After that you add your products and services, one by one.') }}</p>
    </div>
</section>
<x-relief />
<div class="mx-auto grid max-w-page items-start gap-10 px-4 py-10 lg:grid-cols-[minmax(0,1fr)_23rem]">
<div class="min-w-0 space-y-8">
    <p class="note empty:hidden">{{ $done }}</p>
    <x-draft-note :from="$draftFrom" />
    @if ($shop?->stopped_at)
        <div class="rounded-xl border-[1.5px] border-clay p-5">
            <p class="font-semibold">{{ __('This advert was taken down. Members do not see it.') }}</p>
            <p class="mt-1">{{ __('The reason:') }} <bdi>{{ $shop->stopped_because }}</bdi></p>
            <p class="mt-1">{{ __('Change what is wrong, then ask a custodian or administrator to put it back.') }}</p>
        </div>
    @endif
    <form id="business" wire:submit="save" class="panel space-y-5" x-data="{ sending: 0 }" @photo-start="sending++" @photo-end="sending--">
        <h2>{{ __('About the business') }}</h2>
        <x-input name="about.name" :label="__('Name of the business, or what you do')" wire:model="about.name" dir="auto" maxlength="80" required />
        <x-select name="about.trade" :label="__('Kind of business')" :options="['' => __('Choose')] + App\Enums\Trade::options()" wire:model="about.trade" required />
        <x-textarea name="about.about" :label="__('What should relatives know?')" rows="5" wire:model="about.about" required />
        <x-input name="about.town" :label="__('Town')" wire:model="about.town" dir="auto" maxlength="80" />
        <div class="grid gap-5 sm:grid-cols-2">
            <x-phone name="about.whatsapp" key="whatsapp" :label="__('WhatsApp number')" />
            <x-phone name="about.phone" key="phone" :label="__('Phone number for calls')" />
        </div>
        <p class="text-soft">{{ __('Every member sees what you write here, also a number that you hide on My page. Leave a number empty if you do not want to be reached that way.') }}</p>
        <div wire:key="picture-{{ $round }}">
            <x-photo name="picture" :label="__('Picture of the business')" :current="$shop?->picture ? route('picture', [$shop->picture, App\Support\Pictures::CARD]) : null">
                @if ($shop?->picture) <button type="button" class="link mt-2 min-h-11 cursor-pointer" wire:click="removePicture" wire:confirm="{{ __('Remove this picture?') }}">{{ __('Remove this picture') }}</button> @endif
            </x-photo>
        </div>
        <button class="button disabled:opacity-60" :disabled="sending > 0">{{ $shop ? __('Save') : __('Put it in the market') }}</button>
        <x-draft :parts="$shop ? ['about', 'country', 'ware'] : ['about', 'country']" :kept="$draftFrom" />
        <p class="text-soft">{{ __('A draft keeps your words, but not a picture that you have not saved yet.') }}</p>
    </form>

    @if ($shop)
        <section id="wares">
            <h2>{{ __('Products and services') }}</h2>
            @if ($wares->isEmpty()) <p class="mt-2 text-soft">{{ __('Nothing yet. Add the first one below.') }}</p> @endif
            <ul class="mt-4 space-y-3">
                @foreach ($wares as $item)
                    <li class="flex items-center gap-4 rounded-xl border-[1.5px] border-line p-3 wrap-anywhere" wire:key="ware-{{ $item->id }}">
                        <span class="w-20 flex-none"><x-shop-picture :name="$item->name" :picture="$item->picture" :size="App\Support\Pictures::LARGE" class="aspect-square rounded-lg text-3xl!" /></span>
                        <span class="min-w-0 flex-1"><span class="block font-semibold"><bdi>{{ $item->name }}</bdi></span>
                            <span class="block text-sm text-soft">{{ $item->kind === 'service' ? __('Service') : __('Product') }}@if ($item->price), <bdi>{{ $item->price }}</bdi>@endif</span>
                            <button class="link me-4 min-h-11 cursor-pointer" wire:click="change({{ $item->id }})" @click="document.getElementById('ware').scrollIntoView()">{{ __('Change') }}</button>
                            <button class="link min-h-11 cursor-pointer" wire:click="removeWare({{ $item->id }})" wire:confirm="{{ __('Delete this from your advert?') }}">{{ __('Delete') }}</button></span>
                    </li>
                @endforeach
            </ul>
            <form id="ware" wire:submit="saveWare" class="card mt-5 space-y-5" x-data="{ sending: 0 }" @photo-start="sending++" @photo-end="sending--">
                <h3 class="text-xl font-semibold">{{ $changing ? __('Change this product or service') : __('Add a product or service') }}</h3>
                <x-select name="ware.kind" :label="__('What is it?')" :options="['product' => __('Product'), 'service' => __('Service')]" wire:model="ware.kind" />
                <x-input name="ware.name" :label="__('Name')" wire:model="ware.name" dir="auto" maxlength="80" required />
                <x-input name="ware.price" :label="__('Price, in your own words')" wire:model="ware.price" dir="auto" maxlength="60" :placeholder="__('For example 5,000 a yard')" />
                <x-textarea name="ware.about" :label="__('More about it')" wire:model="ware.about" maxlength="600" />
                @php($now = $wares->firstWhere('id', $changing)?->picture)
                <div wire:key="ware-picture-{{ $round }}"><x-photo name="ware_picture" :label="__('Picture')" :current="$now ? route('picture', [$now, App\Support\Pictures::CARD]) : null" /></div>
                <div class="flex flex-wrap items-center gap-4">
                    <button class="button disabled:opacity-60" :disabled="sending > 0">{{ $changing ? __('Save') : __('Add it') }}</button>
                    @if ($changing) <button type="button" class="link min-h-11 cursor-pointer" wire:click="clearWare">{{ __('Cancel') }}</button> @endif
                </div>
            </form>
        </section>
    @endif
</div>
<div class="space-y-6">
    <section class="note">
        <h2>{{ __('Good to know') }}</h2>
        <ul class="mt-3 list-disc space-y-2 ps-5">
            <li>{{ __('Only members see your advert.') }}</li>
            <li>{{ __('Buyers reach you directly. Nothing is ordered or paid on this site.') }}</li>
            <li>{{ __('Only advertise your own business, and only what is lawful. A custodian or administrator can take an advert down.') }}</li>
        </ul>
    </section>
    @if ($shop)
        <section class="card">
            <h2>{{ __('Hide or delete') }}</h2>
            <p class="mt-2">{{ __('Hide the advert when you are away or sold out. You can show it again at any time.') }}</p>
            <button class="button-plain mt-4" wire:click="setOpen({{ $shop->open ? 'false' : 'true' }})">{{ $shop->open ? __('Hide my advert') : __('Show my advert again') }}</button>
            <button class="link mt-4 block min-h-11 cursor-pointer text-alert" wire:click="delete" wire:confirm="{{ __('Delete this advert, with its pictures and questions? This cannot be undone.') }}">{{ __('Delete my advert') }}</button>
        </section>
    @endif
</div>
</div>
</div>
