{{-- A member with a small face, and what the reader calls them. Needs the person to be loaded. --}}
@props(['user', 'kin' => true])
@php($relation = $kin ? auth()->user()->kinTo($user) : null)
<span {{ $attributes->class('flex items-center gap-2 text-sm') }}><x-face :name="$user->shownName()" :picture="$user->person ? app(App\Support\Pictures::class)->of($user->person) : null" class="size-9! text-xs" />
    <span class="min-w-0 leading-snug"><bdi class="block font-semibold">{{ $user->shownName() }}</bdi>@if ($relation)<span class="block text-link">{{ __('Your :relative', ['relative' => $relation]) }}</span>@endif</span></span>
