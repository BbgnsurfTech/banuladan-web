{{-- The title of one part of the PDF report with its numbers. --}}
<h2>{{ $section['title'] }}</h2>
@if ($section['note']) <p class="soft" style="margin: 0 0 2mm">{{ $section['note'] }}</p> @endif
@if ($section['tiles'])
    <table style="border-collapse: separate; border-spacing: 1.5mm; margin-bottom: 3mm">
        @foreach (array_chunk($section['tiles'], 4) as $four)
            <tr>@foreach ($four as [$text, $value]) <td class="tile" style="text-align: {{ $start }}; vertical-align: top"><span style="font-size: 17pt; font-weight: bold">{{ $value }}</span><br>{{ $text }}</td> @endforeach @for ($i = count($four); $i < 4; $i++) <td></td> @endfor</tr>
        @endforeach
    </table>
@endif
