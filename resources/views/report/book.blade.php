@use('App\Support\Report\Pdf')
@php($start = $rtl ? 'right' : 'left')
@php($end = $rtl ? 'left' : 'right')
@php($plain = $size)
@php($size = $rtl ? $size * 1.2 : $size)
@php($text = fn (string $words) => Pdf::text($words, $rtl))
@php($number = fn (string $number) => '<span style="font-family: notosans; font-size: '.round($size * .85, 1).'pt; color: #4b6463">'.$number.'&#8206;</span>')
<style>
    body { color: #102b2b; font-size: {{ $size }}pt; line-height: 1.35; }
    h1 { font-size: 26pt; margin: 8mm 0 2mm; color: #084f4f; line-height: 1.2; }
    h2 { font-size: {{ round($size * 1.6, 1) }}pt; margin: 0 0 3mm; color: #084f4f; }
    h3 { font-size: {{ round($size * 1.2, 1) }}pt; margin: 0; color: #084f4f; page-break-after: avoid; }
    .soft { color: #4b6463; }
    .family { margin: 0 0 5mm; page-break-inside: avoid; }
    .long { page-break-inside: auto; }
    .child { margin: 0; padding: 0.7mm 0; padding-{{ $start }}: 6mm; border-bottom: 0.15mm solid #d5e2e1; }
    .line { border-bottom: 0.25mm solid #9db5b3; height: 11mm; }
    table { border-collapse: collapse; width: 100%; }
</style>
<htmlpagefooter name="foot"><table style="font-size: 9pt"><tr><td class="soft" style="text-align: {{ $start }}">{{ config('family.name') }}. {{ __('For the family only.') }}</td><td class="soft" style="text-align: {{ $end }}">{PAGENO} / {nbpg}</td></tr></table></htmlpagefooter>
<sethtmlpagefooter name="foot" value="on" />

<div style="text-align: center; padding-top: 34mm">
    <img src="{{ public_path('brand/logo-mail.png') }}" style="width: 52mm; height: 52mm">
    <h1>{!! $text($title) !!}</h1>
    <div style="font-size: 14pt">{!! $text(__('Family book of :family', ['family' => config('family.name')])) !!}</div>
    @if ($intro['line']) <div style="margin-top: 8mm">{!! $text(__('From the oldest forefather down to this house:')) !!}<br><b>{!! implode($rtl ? '، ' : ', ', array_map($text, $intro['line'])) !!}</b></div> @endif
    <div style="margin-top: 8mm">{{ __('Names recorded: :count', ['count' => number_format($intro['names'])]) }}. {{ __('Generations: :count', ['count' => $intro['generations']]) }}.</div>
    <div class="soft">{{ now()->timezone(config('family.timezone'))->format('d/m/Y') }}</div>
    <div style="margin: 22mm 12mm 0; padding: 4mm; background: #e3f1ef">{{ __('This book is for the family only. It names living people, so please do not post it in public.') }}</div>
</div>
@foreach ($history as $page)
    @php($words = fn (string $words) => Pdf::text($words, $page['rtl']))
    @php($letters = $page['rtl'] ? $plain * 1.2 : $plain)
    <!-- part --><pagebreak />
    <div dir="{{ $page['rtl'] ? 'rtl' : 'ltr' }}" style="font-family: {{ $page['rtl'] ? 'familyajami' : 'notosans' }}; font-size: {{ $letters }}pt; text-align: {{ $page['rtl'] ? 'right' : 'left' }}; line-height: 1.5">
        @if ($page['title']) <div style="font-size: {{ round($letters * 1.7, 1) }}pt; color: #084f4f; font-weight: bold; line-height: 1.25">{!! $words($page['title']) !!}</div> @endif
        @if ($page['note']) <div class="soft" style="margin: 1mm 0 5mm">{!! $words($page['note']) !!}</div> @endif
        @foreach ($page['blocks'] as [$kind, $lines])
            <div style="{{ ['heading' => 'margin: 6mm 0 2mm; font-size: '.round($letters * 1.2, 1).'pt; font-weight: bold; color: #084f4f; page-break-after: avoid', 'middle' => 'margin: 3mm 0; text-align: center; page-break-inside: avoid', 'text' => 'margin: 0 0 3mm'][$kind] }}">{!! implode('<br>', array_map($words, $lines)) !!}</div>
        @endforeach
    </div>
@endforeach
<!-- part --><pagebreak />
<h2>{{ __('How to read this book') }}</h2>
<p>{{ __('Everyone has a number. The third child of the second child has the number 2.3. A name in bold has children, and you find them further on under the same number.') }}</p>
<h2 style="margin-top: 8mm">{{ __('The families') }}</h2>
@php($depth = null)
@foreach ($families as $family)
    @if ($loop->index % 40 === 39)<!-- part -->@endif
    @if ($family['depth'] !== $depth)
        @php($depth = $family['depth'])
        @if ($depth) <div style="margin: 7mm 0 4mm; padding: 1.5mm 3mm; background: #0a6766; color: #fff; page-break-after: avoid"><b>{{ __('Generation :number', ['number' => $depth + 1]) }}</b></div> @endif
    @endif
    <div class="family @if (count($family['children']) > 20) long @endif">
        <h3>@if ($family['number']) {!! $number($family['number']) !!} @endif {!! $text($family['name']) !!}@if ($family['late']) <span class="soft" style="font-weight: normal">({{ __('Late') }})</span>@endif</h3>
        @if ($family['parent']) <div class="soft">{!! $text($family['parent']) !!}</div> @endif
        @if ($family['spouses']) <div>{{ __('Married to') }} {!! implode($rtl ? '، ' : ', ', array_map($text, $family['spouses'])) !!}</div> @endif
        @foreach ($family['children'] as $child)
            <div class="child">{!! $number($child['number']) !!} @if ($child['more'])<b>{!! $text($child['name']) !!}</b>@else{!! $text($child['name']) !!}@endif @if ($child['late']) <span class="soft">({{ __('Late') }})</span>@endif @if ($child['spouses']) <span class="soft">{{ __('Married to') }} {!! implode($rtl ? '، ' : ', ', array_map($text, $child['spouses'])) !!}</span>@endif @if ($child['other']) <span class="soft">[{!! $text($child['other']) !!}]</span>@endif</div>
        @endforeach
    </div>
@endforeach
<!-- part --><pagebreak />
<h2>{{ __('All names, with their numbers') }}</h2>
<columns column-count="{{ $size > 13 ? 2 : 3 }}" vAlign="J" column-gap="6" />
@foreach ($index as [$name, $at])
    @if ($loop->index % 400 === 399)<!-- part -->@endif
    <div>{!! $text($name) !!} {!! $number($at) !!}</div>
@endforeach
<columns column-count="1" />
<!-- part --><pagebreak />
<h2>{{ __('What is missing or wrong?') }}</h2>
<p>{{ __('Write it here with the number of the person, and give the page to a custodian of the family.') }}</p>
@for ($i = 0; $i < 17; $i++) <div class="line"></div> @endfor
