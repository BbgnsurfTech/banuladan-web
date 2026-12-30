@props(['link', 'people', 'places'])
@php($direct = ! $link['up'] || ! $link['down'])
<div {{ $attributes->class('descent') }}>
    <div class="top">
        @foreach ($link['shared'] as $id) <x-kin :person="$people[$id]" :place="$places[$id] ?? null" :end="$direct" /> @endforeach
    </div>
    @foreach (['first', 'second'] as $side)
        @if ($link[$side])
            <ol @class(['alone' => $direct])>
                @foreach (array_reverse($link[$side]) as $id) <li><x-kin :person="$people[$id]" :place="$places[$id] ?? null" :end="$loop->last" /></li> @endforeach
            </ol>
        @endif
    @endforeach
</div>
