@use('App\Support\Report\BookArt')
@use('App\Support\Report\Pdf')
@php($start = $rtl ? 'right' : 'left')
@php($end = $rtl ? 'left' : 'right')
@php($plain = $size)
@php($size = $rtl ? $size * 1.2 : $size)
@php($text = fn (string $words) => Pdf::text($words, $rtl))
@php($comma = $rtl ? '، ' : ', ')
@php($number = fn (string $number, string $more = '') => '<span style="font-family: notosans; font-size: '.round($size * .8, 1).'pt; color: #b9683f; '.$more.'">'.$number.'&#8206;</span>')
{{-- The display face of the site has no hooked Hausa letters, and no Ajami. --}}
@php($display = fn (string $words) => $rtl ? 'familyajami' : (preg_match('/^[\x20-\x7e]*$/', $words) ? 'familykufi' : 'notosans'))
@php($level = fn (int $down) => [1 => __('Children'), 2 => __('Grandchildren'), 3 => __('Great-grandchildren')][$down] ?? __(':count generations down', ['count' => $down]))
@php($at = fn (float $x, float $y, float $width, float $height, string $inside, string $style = '') => '<div style="position: absolute; left: '.$x.'mm; top: '.$y.'mm; width: '.$width.'mm; height: '.$height.'mm; '.$style.'">'.$inside.'</div>')
@php($open = fn (string $title, string $sub = '', int $down = 31) => '<bookmark content="'.e($title).'" level="0" />'
    .$at(0, 0, 210, 39, BookArt::image(BookArt::band(), 210, 39))
    .$at(14, $rtl ? 6 : 8, 182, 24, '<div style="font-family: '.$display($title).'; font-weight: bold; font-size: 23pt; line-height: 1.15">'.$text($title).'</div>'.($sub === '' ? '' : '<div style="font-size: '.($rtl ? 12 : 10).'pt">'.$text($sub).'</div>'), "color: #ffffff; text-align: $start")
    .'<div style="height: '.$down.'mm; line-height: '.$down.'mm; font-size: 1pt">&nbsp;</div>')
<style>
    body { color: #102b2b; font-size: {{ $size }}pt; line-height: 1.4; }
    h2 { font-size: {{ round($size * 1.4, 1) }}pt; margin: 6mm 0 2mm; color: #084f4f; page-break-after: avoid; }
    .soft { color: #4b6463; }
    .tile { background: #e3f1ef; padding: 2.5mm 3mm; text-align: {{ $start }}; vertical-align: top; }
    .big { font-family: {{ $rtl ? 'notosans' : 'familykufi' }}; font-size: 21pt; font-weight: bold; color: #084f4f; line-height: 1.1; }
    .family { margin: 0 0 4.5mm; padding-{{ $start }}: 4mm; border-{{ $start }}: 1mm solid #d98a5f; page-break-inside: avoid; }
    .long { page-break-inside: auto; }
    .head { font-size: {{ round($size * 1.2, 1) }}pt; color: #084f4f; font-weight: bold; page-break-after: avoid; }
    .child { padding: 0.8mm 0; border-bottom: 0.15mm solid #d5e2e1; text-align: {{ $start }}; vertical-align: middle; }
    .line { border-bottom: 0.25mm solid #9db5b3; height: 11mm; }
    table { border-collapse: collapse; width: 100%; }
    td { padding: 0; }
</style>
<htmlpagefooter name="foot"><table style="font-size: 9pt"><tr><td class="soft" style="text-align: {{ $start }}">{{ config('family.name') }}. {{ __('For the family only.') }}</td><td class="soft" style="text-align: {{ $end }}">{PAGENO} / {nbpg}</td></tr></table></htmlpagefooter>

{{-- The cover --}}
{!! $at(0, 0, 210, 297, BookArt::image(BookArt::cover(), 210, 297)) !!}
{!! $at(79, 92, 52, 52, '<img src="'.public_path('brand/logo-mail.png').'" style="width: 52mm; height: 52mm">', 'text-align: center') !!}
{!! $at(38, 153, 134, 62, '<div style="font-family: '.$display($title).'; font-weight: bold; font-size: '.(mb_strlen($title) > 34 ? 24 : 31).'pt; line-height: 1.15">'.$text($title).'</div><div style="font-size: 14pt; margin-top: 3mm; color: #f2c9ae">'.$text(__('Family book of :family', ['family' => config('family.name')])).'</div>', 'text-align: center; color: #ffffff') !!}
{!! $at(44, 219, 122, 30, '<table style="color: #ffffff"><tr><td style="text-align: center; width: 50%; border-'.$end.': 0.3mm solid #d98a5f"><div style="font-family: notosans; font-weight: bold; font-size: 23pt">'.number_format($intro['names']).'</div><div style="font-size: 11pt">'.__('Names').'</div></td><td style="text-align: center"><div style="font-family: notosans; font-weight: bold; font-size: 23pt">'.$intro['generations'].'</div><div style="font-size: 11pt">'.__('Generations').'</div></td></tr></table>') !!}
{!! $at(44, 251, 122, 8, now()->timezone(config('family.timezone'))->format('d/m/Y'), 'text-align: center; color: #f2c9ae; font-size: 10pt; font-family: notosans') !!}

{{-- What is in it. Book::contentsPage() writes the list here at the end. --}}
<!-- part --><pagebreak /><sethtmlpagefooter name="foot" value="on" />
{!! $at(0, 0, 210, 39, BookArt::image(BookArt::band(), 210, 39)) !!}
{!! $at(14, $rtl ? 6 : 8, 182, 20, $text(__('In this book')), "font-family: {$display(__('In this book'))}; font-weight: bold; font-size: 23pt; color: #ffffff; text-align: $start") !!}
{!! $at(24, 267, 162, 12, $text(__('This book is for the family only. It names living people, so please do not post it in public.')), 'background-color: #e3f1ef; padding: 2mm; text-align: center; font-size: '.($rtl ? 11 : 9).'pt') !!}

{{-- The history --}}
@foreach ($history as $page)
    @php($words = fn (string $words) => Pdf::text($words, $page['rtl']))
    @php($letters = $page['rtl'] ? $plain * 1.2 : $plain)
    @php($side = $page['rtl'] ? 'right' : 'left')
    @php($name = $page['title'] ?: __('History'))
    @php($face = $page['rtl'] ? 'familyajami' : ($display($name) === 'familyajami' ? 'notosans' : $display($name)))
    <!-- part --><pagebreak /><bookmark content="{{ $name }}" level="0" />
    {!! $at(0, 0, 210, 39, BookArt::image(BookArt::band(), 210, 39)) !!}
    {!! $at(14, 8, 182, 24, '<div dir="'.($page['rtl'] ? 'rtl' : 'ltr').'" style="font-family: '.$face.'; font-weight: bold; font-size: 23pt; line-height: 1.15; text-align: '.$side.'">'.$words($name).'</div>', 'color: #ffffff') !!}
    <div style="height: 31mm; line-height: 31mm; font-size: 1pt">&nbsp;</div>
    <div dir="{{ $page['rtl'] ? 'rtl' : 'ltr' }}" style="font-family: {{ $page['rtl'] ? 'familyajami' : 'notosans' }}; font-size: {{ $letters }}pt; text-align: {{ $side }}; line-height: 1.5">
        @if ($page['note']) <div class="soft" style="margin: 0 0 4mm">{!! $words($page['note']) !!}</div> @endif
        @foreach ($page['blocks'] as [$kind, $lines])
            <div style="{{ ['heading' => 'margin: 6mm 0 2mm; font-size: '.round($letters * 1.2, 1).'pt; font-weight: bold; color: #084f4f; page-break-after: avoid', 'middle' => 'margin: 3mm 25mm; padding: 3mm; text-align: center; page-break-inside: avoid; background-color: #e3f1ef; border-top: 0.6mm solid #d98a5f; border-bottom: 0.6mm solid #d98a5f', 'text' => 'margin: 0 0 3mm'][$kind] }}">{!! implode('<br>', array_map($words, $lines)) !!}</div>
        @endforeach
    </div>
@endforeach

{{-- The house in numbers --}}
<!-- part --><pagebreak />
{!! $open(__('The house in numbers'), $title) !!}
@if ($intro['line']) <p style="margin: 0 0 4mm"><span class="soft">{!! $text(__('From the oldest forefather down to this house:')) !!}</span> <b>{!! implode($comma, array_map($text, $intro['line'])) !!}</b></p> @endif
<table style="border-collapse: separate; border-spacing: 1.5mm">
    @foreach (array_chunk($summary['tiles'], 4) as $row)
        <tr>@foreach ($row as [$label, $value]) <td class="tile" style="width: 25%"><div class="big">{{ is_int($value) ? number_format($value) : $value }}</div><div style="font-size: {{ $rtl ? 11 : 8.5 }}pt">{!! $text($label) !!}</div></td> @endforeach @for ($i = count($row); $i < 4; $i++) <td></td> @endfor</tr>
    @endforeach
</table>
@php($colours = ['one', 'two', 'none'])
@php($hex = App\Support\Analytics::COLOURS)
@php($kinds = [__('Male'), __('Female'), __('Not recorded')])
@php($most = max(array_map(array_sum(...), $summary['generations'])))
@php($key = implode(' &nbsp; ', array_map(fn ($colour, $kind) => Pdf::bar([1], [$colour], 1, 3, 3, false).' '.$text($kind), $colours, $kinds)))
<table style="margin-top: 5mm"><tr>
    <td style="width: 116mm; vertical-align: top; text-align: {{ $start }}">
        <h2 style="margin-top: 0">{{ __('People in each generation') }}</h2>
        <div style="font-size: {{ $rtl ? 11 : 8.5 }}pt; margin-bottom: 2mm">{!! $key !!}</div>
        <table>@foreach ($summary['generations'] as $n => $split)
            <tr><td style="width: 24mm; padding: 0.9mm 0; text-align: {{ $start }}; font-size: {{ $rtl ? 11 : 9 }}pt">{{ __('Generation :number', ['number' => $n + 1]) }}</td>
                <td style="text-align: {{ $start }}; width: 74mm">{!! Pdf::bar($split, $colours, array_sum($split) / $most, 72, 4.6, $rtl) !!}</td>
                <td style="text-align: {{ $start }}; font-family: notosans; font-size: 9pt; font-weight: bold">{{ number_format(array_sum($split)) }}</td></tr>
        @endforeach</table>
    </td>
    <td style="vertical-align: top; text-align: center">
        <h2 style="margin-top: 0">{{ __('Male and female') }}</h2>
        {!! BookArt::ring(array_map(fn ($count, $colour) => [$count, $hex[$colour]], $summary['sexes'], $colours), 40) !!}
        <div style="font-size: {{ $rtl ? 11 : 8.5 }}pt; margin-top: 2mm">@foreach ($summary['sexes'] as $n => $count) @if ($count) <div>{!! Pdf::bar([1], [$colours[$n]], 1, 3, 3, false) !!} {!! $text($kinds[$n]) !!} <b>{{ number_format($count) }}</b> ({{ round(100 * $count / $intro['names']) }}%)</div> @endif @endforeach</div>
    </td>
</tr></table>
<table style="margin-top: 5mm"><tr>
    <td style="width: 88mm; vertical-align: top; text-align: {{ $start }}">
        @if ($summary['sizes'])
            <h2 style="margin-top: 0">{{ __('How many children people have') }}</h2>
            @php($sizes = $rtl ? array_reverse($summary['sizes'], true) : $summary['sizes'])
            <table style="width: 80mm" dir="ltr"><tr>@foreach ($sizes as $people) <td style="text-align: center; font-family: notosans; font-size: 7.5pt; color: #4b6463; width: {{ round(80 / count($sizes), 2) }}mm">{{ $people ?: '' }}</td> @endforeach</tr>
                <tr><td colspan="{{ count($sizes) }}">{!! BookArt::columns($summary['sizes'], 80, 24, $rtl) !!}</td></tr>
                <tr>@foreach ($sizes as $n => $people) <td style="text-align: center; font-family: notosans; font-size: 8pt; font-weight: bold">{{ $n === 11 ? '12+' : $n + 1 }}</td> @endforeach</tr></table>
            <div class="soft" style="font-size: {{ $rtl ? 11 : 8.5 }}pt">{{ __('Below is the number of children, and above how many people have that many.') }}</div>
        @endif
    </td>
    @foreach ([['men', __('Most common names of men'), 'one'], ['women', __('Most common names of women'), 'two']] as [$who, $heading, $colour])
        <td style="vertical-align: top; text-align: {{ $start }}; padding-{{ $start }}: 4mm">
            @if ($summary[$who])
                <h2 style="margin-top: 0; font-size: {{ round($size * 1.15, 1) }}pt">{{ $heading }}</h2>
                <table>@foreach ($summary[$who] as [$name, $count]) <tr><td style="padding: 0.5mm 0; text-align: {{ $start }}; font-size: {{ $rtl ? 11 : 9 }}pt">{!! $text($name) !!}<br>{!! Pdf::bar([1], [$colour], $count / $summary[$who][0][1], 30, 2, $rtl) !!}</td><td style="width: 8mm; font-family: notosans; font-size: 9pt; font-weight: bold; text-align: {{ $end }}; vertical-align: top">{{ $count }}</td></tr> @endforeach</table>
            @endif
        </td>
    @endforeach
</tr></table>

@if (count($limbs) > 1)
    <h2>{{ __('People in each house') }}</h2>
    @php($widest = max(array_column($limbs, 'count')))
    <table>@foreach (array_chunk($limbs, 2) as $row)
        <tr>@foreach ($row as $limb)
            <td style="width: 32mm; padding: 0.8mm 0; text-align: {{ $start }}; font-size: {{ $rtl ? 11 : 9 }}pt">{!! $text($limb['name']) !!} {!! $number($limb['number'], 'font-size: 7pt') !!}</td>
            <td style="width: 48mm; text-align: {{ $start }}">{!! Pdf::bar([1], ['one'], $limb['count'] / $widest, 45, 3.6, $rtl) !!}</td>
            <td style="width: 11mm; text-align: {{ $start }}; font-family: notosans; font-size: 9pt; font-weight: bold">{{ number_format($limb['count']) }}</td>
        @endforeach @if (count($row) < 2) <td colspan="3"></td> @endif</tr>
    @endforeach</table>
@endif
@if ($summary['checks'])
<!-- part --><pagebreak />
{!! $open(__('Please look twice'), __('What in the record may be missing or wrong')) !!}
<p style="margin: 0 0 4mm">{{ __('Nothing here is a verdict. Each line only shows where the family can help. Write what you know on the last page, or tell a custodian.') }}</p>
@foreach ($summary['checks'] as $check)
    <div style="page-break-inside: avoid; margin: 0 0 3.2mm; padding: 2.5mm 4mm; background-color: #f8ede5; border-{{ $start }}: 1.2mm solid #d98a5f">
        <div><span style="font-family: notosans; font-weight: bold; font-size: 15pt; color: #b9683f">{{ number_format($check['count']) }}</span> &nbsp; <b style="color: #084f4f; font-size: {{ round($size * 1.1, 1) }}pt">{!! $text($check['title']) !!}</b></div>
        <div class="soft">{!! $text($check['text']) !!}</div>
        @if ($check['people']) <div>@foreach ($check['people'] as [$name, $no]){!! $text($name) !!}@if ($no) {!! $number($no) !!}@endif{{ $loop->last ? '' : $comma }}@endforeach @if ($check['count'] > count($check['people'])) <span class="soft">{{ __('and :count more', ['count' => number_format($check['count'] - count($check['people']))]) }}</span> @endif</div> @endif
    </div>
@endforeach
@endif

{{-- The tree --}}
@if ($limbs)
@php($tree = BookArt::tree(array_column($limbs, 'levels'), $rtl))
<!-- part --><pagebreak />
{!! $at(0, 0, 210, 297, BookArt::image($tree['shapes'], 210, 297)) !!}
{!! $open(__('The tree of the house'), __('Each leaf is one person, and each limb is one child.')) !!}
@php($small = $rtl ? 9.5 : (count($limbs) > 18 ? 6.5 : (count($limbs) > 8 ? 7.5 : 10)))
@foreach ($limbs as $n => $limb)
    @php($spot = $tree['places'][$n])
    @if ($limb['face']) {!! $at(round($spot['x'] - 8, 1), round($spot['bottom'] - 3, 1), 16, 16, '<img src="'.$limb['face'].'" style="width: 16mm; height: 16mm">') !!} @endif
    @php($room = min(36, 5 + $small * .22 * (mb_strlen($limb['name']) + strlen($limb['number']) * .7)))
    {!! $at(round($spot['x'] - $room / 2, 1), round($spot['top'] - ($small > 8 ? 5.5 : 4.5), 1), round($room, 1), round($small * .42, 1), '<b>'.$text($limb['name']).'</b> '.$number($limb['number'], 'font-size: 6.5pt'), "background-color: #ffffff; text-align: center; font-size: {$small}pt; line-height: 1.05") !!}
@endforeach
{!! $at(55, 254, 100, 14, '<b>'.$text($intro['line'] || ! $top ? str_replace(':', '', $top ?? $title) : $top).'</b>', "text-align: center; font-size: 15pt; color: #084f4f; font-family: {$display($top ?? $title)}") !!}
@php($levels = [])
@foreach ($limbs as $limb) @foreach ($limb['levels'] as $down => $count) @php($levels[$down] = ($levels[$down] ?? 0) + $count) @endforeach @endforeach
@php(ksort($levels))
{!! $at(14, 265, 182, 14, implode(' &nbsp;&nbsp; ', array_map(fn ($down, $count) => '<span style="white-space: nowrap">'.BookArt::leaf($down).' '.$text($level($down)).' <b>'.number_format($count).'</b></span>', array_keys($levels), $levels)), 'text-align: center; font-size: '.($rtl ? 11 : 9).'pt') !!}

<!-- part --><pagebreak />
{!! $open(__('The children and their children'), $top ?? $title) !!}
@foreach (array_chunk($limbs, 3) as $row)
    <table style="border-collapse: separate; border-spacing: 2mm; page-break-inside: avoid"><tr>
        @foreach ($row as $limb)
            <td style="width: 58mm; vertical-align: top; text-align: {{ $start }}; background-color: #f4f9f8; border-top: 1.2mm solid {{ BookArt::colour(1) }}; padding: 2.5mm 3mm">
                @if ($limb['face']) <div style="text-align: center"><img src="{{ $limb['face'] }}" style="width: 24mm; height: 24mm"></div> @endif
                <div class="head">{!! $number($limb['number']) !!} {!! $text($limb['name']) !!}</div>
                <div class="soft" style="font-size: {{ $rtl ? 11 : 8.5 }}pt">{{ __('Names in this house: :count', ['count' => number_format($limb['count'])]) }}</div>
                @foreach ($limb['children'] as [$no, $name]) <div style="font-size: {{ $rtl ? 11 : 9 }}pt; border-top: 0.15mm solid #d5e2e1; padding: 0.4mm 0">{!! $number($no, 'font-size: 7pt') !!} {!! $text($name) !!}</div> @endforeach
            </td>
        @endforeach
        @for ($i = count($row); $i < 3; $i++) <td style="width: 58mm"></td> @endfor
    </tr></table>
@endforeach
@endif

{{-- Faces --}}
@if ($portraits)
<!-- part --><pagebreak />
{!! $open(__('Faces of the house'), __('Members who chose to be in this book.')) !!}
@foreach (array_chunk($portraits, 3) as $row)
    <table style="border-collapse: separate; border-spacing: 2mm; page-break-inside: avoid"><tr>
        @foreach ($row as $one)
            <td style="width: 58mm; vertical-align: top; text-align: center; border: 0.2mm solid #bfd3d1; padding: 4mm 3mm">
                @if ($one['face']) <img src="{{ $one['face'] }}" style="width: 38mm; height: 38mm">
                @else <div style="font-family: {{ $display($one['name']) }}; font-weight: bold; font-size: 50pt; color: #d98a5f; line-height: 38mm">{!! $text(mb_substr($one['name'], 0, 1)) !!}</div> @endif
                <div class="head" style="margin-top: 2mm">{!! $text($one['name']) !!}</div>
                <div class="soft" style="font-size: {{ $rtl ? 11 : 8.5 }}pt">{!! $number($one['number']) !!} {!! $one['parent'] ? $text($one['parent']) : '' !!}</div>
                @if ($one['brief']) <div style="margin-top: 1.5mm; font-size: {{ $rtl ? 12 : 9.5 }}pt" dir="{{ preg_match('/\p{Arabic}/u', $one['brief']) ? 'rtl' : 'ltr' }}">{!! $text($one['brief']) !!}</div> @endif
            </td>
        @endforeach
        @for ($i = count($row); $i < 3; $i++) <td style="width: 58mm"></td> @endfor
    </tr></table>
@endforeach
@endif

{{-- The names --}}
<!-- part --><pagebreak />
{!! $open(__('The families')) !!}
<p style="margin: 0 0 5mm">{{ __('Everyone has a number. The third child of the second child has the number 2.3. A name in bold has children, and you find them further on under the same number.') }}</p>
@php($printed = 0)
@php($wide = $plain < 13) {{-- two names beside each other, except in large letters --}}
@foreach ($chapters as $chapter)
    @php($limb = $chapter['limb'])
    @if ($limb && $limb['count'] >= 30 && ! $loop->first) <pagebreak /> @endif
    @foreach ($chapter['families'] as $family)
        @php($long = count($family['children']) > ($wide ? 36 : 18))
        @if (++$printed % 40 === 0)<!-- part -->@endif
        @if ($limb && $loop->first)
            <bookmark content="{{ $limb['name'] }} ({{ $limb['number'] }})" level="1" />
            {{-- In one piece with its first family, so that it never stands alone at the foot of a page. --}}
            <div @if (! $long) style="page-break-inside: avoid" @endif>
            <div style="margin: 5mm 0 4mm; padding: 3mm 4mm; background-color: #084f4f; color: #ffffff; border-bottom: 1.2mm solid #d98a5f">
                <span style="font-size: 17pt; font-weight: bold; font-family: {{ $display($limb['name']) }}">{!! $text($limb['name']) !!}</span> {!! $number($limb['number'], 'color: #f2c9ae; font-size: 12pt') !!}<br>
                <span style="color: #cfe5e2">{{ __('Names in this house: :count', ['count' => number_format($limb['count'])]) }}. {{ __('Generations: :count', ['count' => count($limb['levels'])]) }}.</span>
            </div>
        @endif
        <div class="family @if ($long) long @endif">
            <div class="head">@if ($family['face']) <img src="{{ $family['face'] }}" style="width: 13mm; height: 13mm; vertical-align: middle"> @endif @if ($family['number']) {!! $number($family['number']) !!} @endif {!! $text($family['name']) !!}@if ($family['late']) <span class="soft" style="font-weight: normal">({{ __('Late') }})</span>@endif</div>
            @if ($family['parent'] || $family['spouses']) <div class="soft" style="margin-bottom: 1mm">@if ($family['parent']){!! $text($family['parent']) !!}. @endif @if ($family['spouses']){{ __('Married to') }} {!! implode($comma, array_map($text, $family['spouses'])) !!}@endif</div> @endif
            <table>@foreach (array_chunk($family['children'], $wide ? 2 : 1) as $row)
                <tr>@foreach ($row as $child)
                    <td class="child" style="width: {{ $wide ? 50 : 100 }}%">@if ($child['face'])<img src="{{ $child['face'] }}" style="width: 9mm; height: 9mm; vertical-align: middle"> @endif{!! $number($child['number']) !!} @if ($child['more'])<b>{!! $text($child['name']) !!}</b>@else{!! $text($child['name']) !!}@endif @if ($child['late']) <span class="soft">({{ __('Late') }})</span>@endif @if ($child['spouses']) <span class="soft">{{ __('Married to') }} {!! implode($comma, array_map($text, $child['spouses'])) !!}</span>@endif @if ($child['other']) <span class="soft">[{!! $text($child['other']) !!}]</span>@endif</td>
                @endforeach @if (count($row) < 2 && $wide) <td></td> @endif</tr>
            @endforeach</table>
        </div>
        @if ($limb && $loop->first) </div> @endif
    @endforeach
@endforeach
<!-- part --><pagebreak />
{!! $open(__('All names, with their numbers'), down: 21) !!}
<columns column-count="{{ $size > 13 ? 2 : 3 }}" column-gap="6" />
@php($letter = '')
@foreach ($index as [$name, $no, $first])
    @if ($loop->index % 400 === 399)<!-- part -->@endif
    @if ($first !== $letter) @php($letter = $first) <div style="font-family: familykufi; font-weight: bold; font-size: 15pt; color: #b9683f; margin-top: 2mm; page-break-after: avoid">{{ $letter }}</div> @endif
    <div>{!! $text($name) !!} {!! $number($no) !!}</div>
@endforeach
<columns column-count="1" />
<!-- part --><pagebreak />
{!! $open(__('What is missing or wrong?')) !!}
<p style="margin: 0">{{ __('Write it here with the number of the person, and give the page to a custodian of the family.') }}</p>
@for ($i = 0; $i < 13; $i++) <div class="line"></div> @endfor
<div style="margin-top: 7mm; padding: 3mm 4mm; background-color: #e3f1ef">{!! $text(__('Your face is missing here? Open My page on the site, add a picture, and allow it under "In the family book".')) !!}</div>
<!-- part --><pagebreak /><sethtmlpagefooter value="off" />
{!! $at(0, 0, 210, 297, BookArt::image(BookArt::back(), 210, 297)) !!}
{!! $at(70, 112, 70, 72, '<div style="padding-top: 6mm"><img src="'.public_path('brand/logo-mail.png').'" style="width: 44mm; height: 44mm"></div><div style="font-family: familykufi; font-weight: bold; font-size: 15pt; color: #084f4f; margin-top: 2mm">'.e(config('family.name')).'</div>', 'background-color: #ffffff; text-align: center') !!}
