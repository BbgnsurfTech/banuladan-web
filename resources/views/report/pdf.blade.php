@use('App\Support\Report\Pdf')
@php($start = $rtl ? 'right' : 'left')
@php($end = $rtl ? 'left' : 'right')
<style>
    body { color: #102b2b; font-size: {{ $rtl ? 12 : 9.5 }}pt; }
    h1 { font-size: 22pt; margin: 0; color: #fff; }
    h2 { font-size: 15pt; margin: 7mm 0 2mm; color: #084f4f; }
    h3 { font-size: {{ $rtl ? 14 : 11 }}pt; margin: 0 0 1mm; }
    table { border-collapse: collapse; width: 100%; }
    .soft { color: #4b6463; }
    .tile { background: #e3f1ef; border-top: 1mm solid #d98a5f; padding: 3mm; width: 25%; }
    .chart td { padding: 0.9mm 1mm; vertical-align: middle; }
    .name { width: 52mm; text-align: {{ $start }}; }
</style>
<htmlpagefooter name="foot"><table><tr><td class="soft" style="text-align: {{ $start }}">{{ config('family.name') }}. {{ __('For the family only.') }}</td><td class="soft" style="text-align: {{ $end }}">{PAGENO} / {nbpg}</td></tr></table></htmlpagefooter>
<sethtmlpagefooter name="foot" value="on" />

<table style="background: #0a6766"><tr>
    <td style="width: 28mm; padding: 4mm"><img src="{{ public_path('brand/logo-mail.png') }}" style="width: 22mm; height: 22mm"></td>
    <td style="padding: 4mm; color: #fff; text-align: {{ $start }}"><h1>{{ config('family.name') }}: {{ __('Analytics') }}</h1><div>{{ implode('. ', $analytics->filters()) }}</div><div>{{ $date }}</div></td>
</tr></table>

@foreach ($sections as $section)
    @if (! $section['charts']) @include('report.heading') @endif
    @foreach ($section['charts'] as $chart)
        @php($totals = array_map(fn ($row) => array_sum($row['values']), $chart['rows']))
        @php($most = $chart['kind'] === 'share' ? 100 : max(1, ...$totals))
        @php($sum = max(1, array_sum($totals)))
        @php($parts = $chart['kind'] === 'parts')
        {{-- The heading stays on the page of the first chart. --}}
        <div style="page-break-inside: {{ count($chart['rows']) > 25 ? 'auto' : 'avoid' }}">
        @if ($loop->first)
            @include('report.heading')
        @endif
        <div style="border: 0.3mm solid #bfd3d1; padding: 4mm; margin-bottom: 4mm">
            <h3>{{ $chart['title'] }}</h3>
            @if ($chart['note']) <div class="soft">{{ $chart['note'] }}</div> @endif
            @if ($chart['kind'] === 'stack')
                <div style="margin: 1mm 0">@foreach ($chart['series'] as $one) {!! Pdf::bar([1], [$one['colour']], 1, 3, 3, false) !!} {{ $one['label'] }} &nbsp;&nbsp; @endforeach</div>
            @elseif ($chart['kind'] === 'columns') <div class="soft">{{ $chart['axis'] }}</div> @endif
            @if ($parts) <div style="margin: 2mm 0; text-align: {{ $start }}">{!! Pdf::bar($totals, array_column($chart['series'], 'colour'), 1, 170, 8, $rtl) !!}</div> @endif
            <table class="chart">
                @foreach ($chart['rows'] as $at => $row)
                    <tr>
                        <td class="name">{!! Pdf::text($row['label'], $rtl) !!}</td>
                        <td style="text-align: {{ $start }}; border-{{ $start }}: 0.2mm solid #bfd3d1">{!! Pdf::bar($row['values'], $parts ? [$chart['series'][$at]['colour']] : array_column($chart['series'], 'colour'), $totals[$at] / ($parts ? $sum : $most), $chart['kind'] === 'stack' ? 74 : 92, 4, $rtl) !!}</td>
                        <td style="width: {{ $chart['kind'] === 'stack' ? 44 : 26 }}mm; text-align: {{ $end }}"><b>{{ number_format($totals[$at], $chart['kind'] === 'share' ? 1 : 0) }}{{ $chart['kind'] === 'share' ? '%' : '' }}</b>
                            @if ($parts) <span class="soft">{{ number_format(100 * $totals[$at] / $sum, 1) }}%</span> @elseif ($chart['kind'] === 'stack') <span class="soft">({{ implode(' / ', array_map(number_format(...), $row['values'])) }})</span> @endif</td>
                    </tr>
                @endforeach
            </table>
        </div>
        </div>
    @endforeach
@endforeach
