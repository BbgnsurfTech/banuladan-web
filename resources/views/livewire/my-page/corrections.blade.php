<section class="card">
    <ul class="space-y-3">
        @foreach ($suggestions as $change)
            <li class="rounded-2xl bg-tint p-4" wire:key="{{ $change->id }}">
                <a class="link" href="{{ route('people.show', $change->person) }}">{{ $change->person->displayName() }}</a>
                <p>{{ $change->summary() }}</p>
                @if ($left = $change->leftOut()) <p>{{ __('Not added: :names', ['names' => $left]) }}</p> @endif
                <p class="text-soft">{{ ['approved' => __('Approved'), 'refused' => __('Not changed'), 'elder' => __('With an elder')][$change->status] ?? __('Waiting') }}@if ($change->answer): <bdi>{{ $change->answer }}</bdi>@endif</p>
            </li>
        @endforeach
    </ul>
</section>
