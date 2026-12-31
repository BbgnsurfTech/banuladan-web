<x-admin :title="__('Analytics')" :intro="__('See how the family is made up, how complete the record is, and how the site is used.')" :$done :$problem>
    <section class="panel" aria-label="{{ __('Filters') }}">
        <div class="grid items-start gap-5 sm:grid-cols-2 xl:grid-cols-3">
            <div class="sm:col-span-2 xl:col-span-3">
                <livewire:person-picker wire:model.live="find" :label="__('Count only the descendants of')" key="find" />
                <nav class="mt-2 flex flex-wrap items-center gap-x-2" aria-label="{{ __('Chosen part of the family') }}">
                    <button type="button" wire:click="go" @class(['min-h-11 cursor-pointer', 'link' => $line, 'font-semibold' => ! $line]) @if (! $line) aria-current="true" @endif>{{ __('The whole family') }}</button>
                    @foreach ($line as $one)
                        <span aria-hidden="true" class="text-soft">/</span>
                        <button type="button" wire:click="go({{ $one->id }})" @class(['min-h-11 cursor-pointer', 'link' => ! $loop->last, 'font-semibold' => $loop->last]) @if ($loop->last) aria-current="true" @endif>{{ $one->displayName() }}</button>
                    @endforeach
                </nav>
            </div>
            <x-select name="sex" :label="__('Male or female')" :options="['' => __('All'), 'm' => __('Male'), 'f' => __('Female'), 'u' => __('Not recorded')]" wire:model.live="sex" />
            <x-select name="living" :label="__('Living and late')" :options="['' => __('All'), 'other' => __('Not recorded as late'), 'late' => __('Late')]" wire:model.live="living" />
            <x-select name="period" :label="__('Use of the site')" :options="['30' => __('Last 30 days'), '365' => __('Last 12 months'), '' => __('From the start')]" wire:model.live="period" />
            <x-select name="from" :label="__('From generation')" :options="[0 => __('The first')] + $generations" wire:model.live.number="from" />
            <x-select name="to" :label="__('To generation')" :options="[0 => __('The last')] + $generations" wire:model.live.number="to" />
            <div class="flex self-end"><button type="button" class="button-plain" wire:click="everything">{{ __('Remove all filters') }}</button></div>
        </div>
        <div class="mt-6 flex flex-wrap items-center gap-3 border-t border-line pt-5">
            <button type="button" class="button" wire:click="pdf">{{ __('Save as PDF') }}</button>
            <button type="button" class="button-plain" wire:click="excel">{{ __('Save as Excel') }}</button>
            <p class="min-w-52 flex-1 text-soft">{{ __('With the same filters and charts as on this page.') }}</p>
        </div>
    </section>

    @foreach ($sections as $section)
        <section class="mt-12">
            <h2>{{ $section['title'] }}</h2>
            @if ($section['note']) <p class="mt-1 max-w-2xl text-soft">{{ $section['note'] }}</p> @endif
            @if ($section['tiles'])
                <dl class="mt-5 grid grid-cols-2 gap-3 sm:gap-4 xl:grid-cols-4">
                    @foreach ($section['tiles'] as [$text, $value])
                        <div class="flex flex-col-reverse justify-end rounded-xl border-t-4 border-clay bg-tint p-4"><dt class="leading-snug">{{ $text }}</dt><dd class="text-3xl font-semibold">{{ $value }}</dd></div>
                    @endforeach
                </dl>
            @endif
            <div class="mt-5 grid items-start gap-5 xl:grid-cols-2">
                @foreach ($section['charts'] as $chart) <x-chart :$chart wire:key="{{ $chart['title'] }}" /> @endforeach
            </div>
        </section>
    @endforeach
</x-admin>
