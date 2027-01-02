{{-- How full it is when relatives buy together: one round place for each part, with the face of who takes it, or a bar when there are many. --}}
@props(['buy'])
@php($taken = $buy->taken())
<span {{ $attributes->class('block') }}>
    @if ($buy->target <= App\Models\JointBuy::DRAWN)
        <span class="slots" aria-hidden="true">
            @foreach ($buy->shares->flatMap(fn ($share) => array_fill(0, min($share->amount, $buy->target), $share->user))->take($buy->target) as $user)
                <x-face :name="$user->shownName()" :picture="$user->person ? app(App\Support\Pictures::class)->of($user->person) : null" class="size-9! text-xs" />
            @endforeach
            @for ($i = $taken; $i < $buy->target; $i++) <i></i> @endfor
        </span>
    @else
        <span class="fill" aria-hidden="true"><i style="width: {{ $buy->percent() }}%"></i></span>
    @endif
    <span class="mt-2 block font-semibold"><bdi>{{ __(':taken of :target taken', ['taken' => number_format($taken), 'target' => number_format($buy->target)]) }} ({{ $buy->unit }})</bdi></span>
</span>
