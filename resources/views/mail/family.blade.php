@php($dir = config('family.locales.'.app()->getLocale().'.dir', 'ltr'))
<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" dir="{{ $dir }}">
<body style="margin:0;padding:24px;font-family:sans-serif;font-size:{{ $dir === 'rtl' ? '20px' : '16px' }};line-height:1.6;color:#102b2b;background:#fff">
    <div style="max-width:34rem;margin:0 auto">
        <p style="font-weight:bold;font-size:1.3em;color:#0a6766" lang="en" dir="ltr">{{ config('family.name') }}</p>
        @foreach ($lines as $line) <p>{{ $line }}</p> @endforeach
        @if ($url)
            <p><a href="{{ $url }}" style="display:inline-block;padding:12px 20px;border-radius:8px;background:#c4204b;color:#fff;text-decoration:none;font-weight:bold">{{ $button }}</a></p>
            <p style="font-size:.85em;color:#4b6463;word-break:break-all" dir="ltr">{{ $url }}</p>
        @endif
    </div>
</body>
</html>
