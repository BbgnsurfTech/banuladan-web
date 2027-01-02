@props(['chart'])
{{-- One chart from App\Support\Analytics. Lengths are plain boxes, so it also works from right to left. Every number is in the table below it. --}}
@php
    ['kind' => $kind, 'series' => $series, 'rows' => $rows] = $chart;
    $totals = array_map(fn ($row) => array_sum($row['values']), $rows);
    $most = $kind === 'share' ? 100 : max(1, ...$totals);
    $sum = max(1, array_sum($totals));
    $percent = fn ($value) => number_format(100 * $value / $sum, 1).'%';
    // Lines at round numbers for columns.
    $step = 1;
    foreach ([1, 2, 5, 10, 20, 50, 100, 200, 500, 1000, 2000, 5000] as $try) { $step = $try; if ($most / $try <= 4) break; }
    $top = $step * ceil($most / $step);
    $every = max(1, (int) ceil(count($rows) / 12));
@endphp
<figure {{ $attributes->class(['card chart min-w-0', 'xl:col-span-2' => $chart['wide'] ?? false]) }}>
    <figcaption><h3 class="text-lg font-semibold">{{ $chart['title'] }}</h3>
        @if ($chart['note']) <p class="text-sm text-soft">{{ $chart['note'] }}</p> @endif</figcaption>
    @if ($kind === 'stack')
        <ul class="mt-3 flex flex-wrap gap-x-5 gap-y-1">@foreach ($series as $one) <li class="flex items-center gap-2"><i class="swatch" data-colour="{{ $one['colour'] }}"></i>{{ $one['label'] }}</li> @endforeach</ul>
    @endif

    @if (in_array($kind, ['stack', 'bars', 'share'], true))
        <div class="bars mt-4">
            @foreach ($rows as $at => $row)
                <div class="bar-row">
                    <div class="bar-name">@if (($chart['go'] ?? false) && ($row['id'] ?? null)) <button type="button" class="link cursor-pointer py-1 text-start max-nav:py-2.5" wire:click="go({{ $row['id'] }})">{{ $row['label'] }}</button> @else <bdi>{{ $row['label'] }}</bdi> @endif</div>
                    <div class="bar-track">
                        <div class="bar" style="width: calc((100% - 4rem) * {{ round($totals[$at] / $most, 4) }})">
                            @foreach ($row['values'] as $n => $value) @if ($value) <i data-colour="{{ $series[$n]['colour'] }}" style="flex: {{ $value }} 1 0"></i> @endif @endforeach
                        </div>
                        <span class="ms-2">{{ number_format($totals[$at], $kind === 'share' && fmod($totals[$at], 1.0) ? 1 : 0) }}{{ $kind === 'share' ? '%' : '' }}</span>
                        @if ($kind === 'stack') <span class="tip" role="presentation"><b>{{ $row['label'] }}</b>@foreach ($row['values'] as $n => $value) <span><i class="swatch" data-colour="{{ $series[$n]['colour'] }}"></i>{{ $series[$n]['label'] }}: {{ number_format($value) }}</span> @endforeach</span>
                        @elseif ($kind === 'share') <span class="tip"><b>{{ $row['label'] }}</b><span>{{ __('Names: :count', ['count' => number_format($row['count'])]) }}</span></span> @endif
                    </div>
                </div>
            @endforeach
        </div>
    @elseif ($kind === 'parts')
        <div class="parts mt-4" aria-hidden="true">
            @foreach ($rows as $at => $row) @if ($totals[$at]) <i data-colour="{{ $series[$at]['colour'] }}" style="flex: {{ $totals[$at] }} 1 0"></i> @endif @endforeach
        </div>
        <ul class="mt-4 grid grid-cols-1 gap-2 sm:grid-cols-3">
            @foreach ($rows as $at => $row)
                <li><span class="flex items-center gap-2 text-soft"><i class="swatch" data-colour="{{ $series[$at]['colour'] }}"></i>{{ $row['label'] }}</span>
                    <span class="text-2xl font-semibold">{{ $percent($totals[$at]) }}</span> <span class="text-soft">({{ number_format($totals[$at]) }})</span></li>
            @endforeach
        </ul>
    @else
        <div class="columns-chart mt-6">
            @for ($line = 0; $line <= $top; $line += $step) <span class="grid-line" style="bottom: {{ 100 * $line / $top }}%"><span>{{ number_format($line) }}</span></span> @endfor
            <div class="columns-row">
                @foreach ($rows as $at => $row)
                    <div class="column" tabindex="0" aria-label="{{ $row['label'] }}: {{ number_format($totals[$at]) }}">
                        <i data-colour="{{ $series[0]['colour'] }}" style="height: {{ round(100 * $totals[$at] / $top, 2) }}%"></i>
                        <span class="tip"><b>{{ $chart['axis'] }}: <bdi>{{ $row['label'] }}</bdi></b><span>{{ $series[0]['label'] }}: {{ number_format($totals[$at]) }}</span></span>
                    </div>
                @endforeach
            </div>
        </div>
        <div class="columns-names" aria-hidden="true">@foreach ($rows as $at => $row) <span>{{ $at % $every === 0 ? $row['label'] : '' }}</span> @endforeach</div>
        <p class="mt-1 text-center text-sm text-soft">{{ $chart['axis'] }}</p>
    @endif

    <details class="mt-4">
        <summary class="link min-h-11 cursor-pointer py-2 text-sm">{{ __('Show the numbers') }}</summary>
        <div class="overflow-x-auto"><table class="numbers">
            <thead><tr><th scope="col">{{ $chart['axis'] ?? '' }}</th>@if ($kind === 'parts') <th scope="col">{{ __('Names') }}</th><th scope="col">{{ __('Percent') }}</th> @else @foreach ($series as $one) <th scope="col">{{ $one['label'] }}</th> @endforeach @if ($kind === 'stack') <th scope="col">{{ __('Total') }}</th> @elseif ($kind === 'share') <th scope="col">{{ __('Names') }}</th> @endif @endif</tr></thead>
            <tbody>@foreach ($rows as $at => $row) <tr><th scope="row"><bdi>{{ $row['label'] }}</bdi></th>@foreach ($row['values'] as $value) <td>{{ $kind === 'share' ? $value.'%' : number_format($value) }}</td> @endforeach @if ($kind === 'stack') <td>{{ number_format($totals[$at]) }}</td> @elseif ($kind === 'share') <td>{{ number_format($row['count']) }}</td> @elseif ($kind === 'parts') <td>{{ $percent($totals[$at]) }}</td> @endif</tr> @endforeach</tbody>
        </table></div>
    </details>
</figure>
