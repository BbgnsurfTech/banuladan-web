@use('App\Support\Report\Pdf')
@php($start = $rtl ? 'right' : 'left')
@php($end = $rtl ? 'left' : 'right')
<table style="width: 100%; border-collapse: collapse; font-size: {{ $rtl ? 13 : 11 }}pt; color: #102b2b">
    @foreach ($marks as $mark)
        <tr><td style="text-align: {{ $start }}; padding: {{ $mark['l'] ? '0.7mm 8mm' : '2mm 0 0.7mm' }}; border-bottom: 0.15mm solid #d5e2e1; {{ $mark['l'] ? '' : 'font-weight: bold; color: #084f4f' }}">{!! Pdf::text($mark['t'], $rtl) !!}</td>
            <td style="text-align: {{ $end }}; width: 14mm; border-bottom: 0.15mm solid #d5e2e1; color: #b9683f; font-family: notosans; font-size: 10pt; font-weight: bold; vertical-align: bottom">{{ $mark['p'] }}</td></tr>
    @endforeach
</table>
