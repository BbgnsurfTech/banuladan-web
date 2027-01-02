<section class="card">
    <p>{{ auth()->user()->weekly_email ? __('Once a week you get an email with what is new in the family. When nothing is new, no email comes.') : __('You get no weekly email. Switch it on to hear once a week what is new in the family.') }}</p>
    <p class="mt-3"><button type="button" class="button-plain" wire:click="switchWeekly">{{ auth()->user()->weekly_email ? __('Stop the weekly email') : __('Send me the weekly email') }}</button></p>
</section>
