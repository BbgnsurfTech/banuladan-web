{{-- Mail programs ignore style sheets and modern layout, so this is built from tables with the colours written in place. --}}
@php($rtl = config('family.locales.'.app()->getLocale().'.dir') === 'rtl')
@php($start = $rtl ? 'right' : 'left')
@php($font = $rtl ? "'Harmattan','Noto Naskh Arabic','Geeza Pro',Tahoma,sans-serif" : "'Noto Sans','Segoe UI',Helvetica,Arial,sans-serif")
@php($size = $rtl ? 20 : 16)
<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" dir="{{ $rtl ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="color-scheme" content="light">
    <meta name="supported-color-schemes" content="light">
    <title>{{ $subject }}</title>
</head>
<body style="margin:0;padding:0;background:#e3f1ef">
<div style="display:none;max-height:0;overflow:hidden;font-size:1px;line-height:1px;color:#e3f1ef">{{ $lines[0] }}</div>
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" bgcolor="#e3f1ef" dir="{{ $rtl ? 'rtl' : 'ltr' }}" style="background:#e3f1ef">
<tr><td align="center" style="padding:28px 12px">
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="max-width:600px;border-collapse:separate">
        <tr><td align="center" bgcolor="#084f4f" style="padding:26px 24px 20px;background:#084f4f;border-radius:14px 14px 0 0">
            <a href="{{ route('home') }}" style="color:#ffffff;text-decoration:none">
                <img src="{{ $message->embed(public_path('brand/logo-mail.png')) }}" width="88" height="88" alt="" style="display:block;margin:0 auto 10px;border:0">
                <span lang="en" dir="ltr" style="font-family:'Noto Sans','Segoe UI',Helvetica,Arial,sans-serif;font-size:24px;line-height:1.3;font-weight:bold;color:#ffffff">{{ config('family.name') }}</span>
            </a>
        </td></tr>
        <tr><td height="8" bgcolor="#d98a5f" style="height:8px;font-size:0;line-height:0;background:#d98a5f">&nbsp;</td></tr>
        <tr><td align="{{ $start }}" bgcolor="#ffffff" style="padding:32px 28px;background:#ffffff;border-radius:0 0 14px 14px;font-family:{{ $font }};font-size:{{ $size }}px;line-height:1.65;color:#102b2b;text-align:{{ $start }}">
            <h1 style="margin:0 0 18px;font-size:{{ $size + 8 }}px;line-height:1.35;font-weight:bold;color:#0a6766">{{ $subject }}</h1>
            <p style="margin:0 0 14px">@if ($name) {{ __('Hello :name,', ['name' => $name]) }} @else {{ __('Hello,') }} @endif</p>
            @foreach ($lines as $line) <p style="margin:0 0 14px">{{ $line }}</p> @endforeach
            @if ($quote)
                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="margin:4px 0 18px"><tr><td align="{{ $start }}" bgcolor="#e3f1ef" style="padding:14px 18px;background:#e3f1ef;border-{{ $start }}:4px solid #d98a5f;font-family:{{ $font }};font-size:{{ $size }}px;line-height:1.65;color:#102b2b"><bdi>{!! nl2br(e($quote)) !!}</bdi></td></tr></table>
            @endif
            @foreach ($sections as $section)
                <h2 style="margin:24px 0 6px;font-size:{{ $size + 2 }}px;line-height:1.4;font-weight:bold;color:#0a6766">{{ $section['title'] }}</h2>
                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
                    @foreach ($section['rows'] as [$what, $about, $link])
                        <tr><td align="{{ $start }}" style="padding:10px 0;border-bottom:1px solid #bfd3d1;font-family:{{ $font }};font-size:{{ $size }}px;line-height:1.5;color:#102b2b">
                            <a href="{{ $link }}" style="font-weight:bold;color:#0a6766"><bdi>{{ $what }}</bdi></a>@if ($about)<br><span style="font-size:{{ $size - 2 }}px;color:#4b6463"><bdi>{{ $about }}</bdi></span>@endif
                        </td></tr>
                    @endforeach
                </table>
                @if ($section['more']) <p style="margin:10px 0 0"><a href="{{ $section['url'] }}" style="color:#0a6766">{{ __('And :count more', ['count' => $section['more']]) }}</a></p> @endif
            @endforeach
            @if ($url)
                <table role="presentation" cellpadding="0" cellspacing="0" border="0" style="margin:24px 0"><tr><td align="center" bgcolor="#c4204b" style="background:#c4204b;border-radius:9px">
                    <a href="{{ $url }}" style="display:inline-block;padding:13px 26px;font-family:{{ $font }};font-size:{{ $size }}px;line-height:1.4;font-weight:bold;color:#ffffff;text-decoration:none">{{ $button }}</a>
                </td></tr></table>
                <p style="margin:0;padding-top:16px;border-top:1px solid #bfd3d1;font-size:{{ $size - 3 }}px;line-height:1.6;color:#4b6463">{{ __('If the button does not work, copy this link into your browser:') }}<br>
                    <a href="{{ $url }}" dir="ltr" style="font-family:Helvetica,Arial,sans-serif;font-size:13px;color:#0a6766;word-break:break-all">{{ $url }}</a></p>
            @endif
        </td></tr>
        <tr><td align="center" style="padding:20px 24px 0;font-family:{{ $font }};font-size:{{ $size - 3 }}px;line-height:1.6;color:#4b6463">{{ __('This email comes from the website of the :family family.', ['family' => config('family.name')]) }}<br>
            <a href="{{ route('home') }}" dir="ltr" style="font-family:Helvetica,Arial,sans-serif;font-size:13px;color:#0a6766">{{ parse_url(route('home'), PHP_URL_HOST) }}</a>
            @if ($stop) <br>{{ __('You get this once a week.') }} <a href="{{ $stop }}" style="color:#0a6766">{{ __('Stop the weekly email') }}</a> @endif</td></tr>
    </table>
</td></tr>
</table>
</body>
</html>
