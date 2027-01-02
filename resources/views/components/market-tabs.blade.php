{{-- The three parts of the market, under the awning of the stall. --}}
@props(['here'])
@php($tabs = array_filter([
    'market' => [__('Shops and services'), App\Models\Shop::shown()->count()],
    'market.wanted' => config('family.wants') ? [__('Wanted'), App\Models\Want::shown()->count()] : null,
    'market.together' => config('family.joint_buys') ? [__('Buy together'), App\Models\JointBuy::shown()->count()] : null,
]))
<div class="awning" aria-hidden="true"></div>
@if (count($tabs) > 1)
    <nav class="stalls" aria-label="{{ __('Parts of the market') }}">
        @foreach ($tabs as $route => [$text, $count])
            <a href="{{ route($route) }}" @if ($route === $here) aria-current="page" @endif>{{ $text }} <span>{{ number_format($count) }}</span></a>
        @endforeach
    </nav>
@endif
