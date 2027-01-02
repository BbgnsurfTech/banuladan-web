{{-- A line drawing for each kind of business. It is decoration: the words stand beside it. --}}
@props(['trade'])
<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" {{ $attributes->class('size-6 flex-none') }}>{!! [
    'food' => '<path d="M3.500 11h17a8.500 8.500 0 0 1-5 7.700V20.500h-7v-1.800a8.500 8.500 0 0 1-5-7.700z"/><path d="M8.500 7.500c-1-1.300 1-2.200 0-3.800M12 7.500c-1-1.300 1-2.200 0-3.800M15.500 7.500c-1-1.300 1-2.200 0-3.800"/>',
    'clothes' => '<path d="M9 3.500 3 7l1.800 4.500L7 10.500V20.500h10V10.500l2.200 1L21 7l-6-3.500a3 3 0 0 1-6 0z"/><path d="M12 6.500v6M10.800 9.500h2.400"/>',
    'farming' => '<path d="M12 21V9.500"/><path d="M12 9.500C12 6 9.500 4 6 4c0 3.500 2.500 5.500 6 5.500zM12 13c0-3.500 2.500-5.500 6-5.500 0 3.500-2.500 5.500-6 5.500z"/><path d="M4 21h16"/>',
    'building' => '<path d="m13.500 7.500-9 9a2 2 0 0 0 2.900 2.900l9-9"/><path d="m11.500 5.500 3-2.500 6.500 6.500-2.500 3z"/>',
    'home' => '<path d="M5 11V8a2.500 2.500 0 0 1 2.500-2.500h9A2.500 2.500 0 0 1 19 8v3"/><path d="M3 12.500a2 2 0 0 1 4 0V14h10v-1.500a2 2 0 0 1 4 0V18H3zM5.500 18v2M18.500 18v2"/>',
    'phones' => '<rect x="7" y="2.500" width="10" height="19" rx="2.500"/><path d="M10.500 18.500h3"/>',
    'transport' => '<path d="M4 16.500v-4l2-5.500A1.500 1.500 0 0 1 7.400 6h9.200A1.500 1.500 0 0 1 18 7l2 5.500v4zM4 12.500h16"/><path d="M6 16.500V19M18 16.500V19M7.500 14.500h.01M16.500 14.500h.01"/>',
    'teaching' => '<path d="M12 6.500C10 5 7 4.500 3.500 4.500v14c3.500 0 6.500.5 8.500 2 2-1.500 5-2 8.500-2v-14C17 4.500 14 5 12 6.500zM12 6.500v14"/>',
    'health' => '<rect x="3.500" y="3.500" width="17" height="17" rx="4"/><path d="M12 8v8M8 12h8"/>',
    'beauty' => '<path d="M8 10h8a2.500 2.500 0 0 1 2.500 2.500v6a2.500 2.500 0 0 1-2.500 2.500H8a2.500 2.500 0 0 1-2.500-2.500v-6A2.500 2.500 0 0 1 8 10zM10 10V6.500h4V10M10 3.500h4"/><path d="M5.500 15h13"/>',
    'office' => '<rect x="3.500" y="6" width="17" height="12" rx="2"/><circle cx="12" cy="12" r="2.500"/><path d="M6.500 12h.01M17.500 12h.01"/>',
    'events' => '<path d="M12 3v2M3.500 20.500 12 5l8.500 15.500z"/><path d="M9 20.500c0-4 1.500-7 3-9 1.500 2 3 5 3 9"/>',
    'other' => '<path d="M12 3.500 20 8v8l-8 4.500L4 16V8zM4 8l8 4.500L20 8M12 12.500v8"/>',
][$trade instanceof App\Enums\Trade ? $trade->value : $trade] !!}</svg>
