@props(['name' => 'employment', 'label' => null, 'note' => true])
@php($label ??= __('Do you have work at the moment?'))
<div>
    <x-select :$name :$label :options="['' => __('Choose')] + App\Enums\Employment::options()" {{ $attributes }} required />
    @if ($note) <p class="mt-2 text-sm text-soft">{{ __('The family asks so that relatives can help each other. Only the custodians of your house, the elders and the administrators see it, unless you share it on My page.') }}</p> @endif
</div>
