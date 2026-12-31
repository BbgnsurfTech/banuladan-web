<x-sign-in-box :title="__('Weekly email')">
    @if ($off)
        <p role="status">{{ __('You get no weekly email any more. You can switch it on again on My page.') }}</p>
        <p class="mt-5"><a class="button-plain" href="{{ route('home') }}">{{ __('Open the site') }}</a></p>
    @else
        <p>{{ __('Once a week we write what is new in the family. Do you want to stop getting it?') }}</p>
        <form method="post" action="{{ $address }}" class="mt-5"><button class="button">{{ __('Stop the weekly email') }}</button></form>
    @endif
</x-sign-in-box>
