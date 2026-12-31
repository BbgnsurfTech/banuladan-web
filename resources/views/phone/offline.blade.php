{{-- The phone keeps this page and shows it when there is no internet, so everything it needs is inside it. --}}
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <meta name="theme-color" content="#084f4f">
    <title>No internet | {{ config('family.name') }}</title>
    <style>
        body { margin: 0; min-height: 100vh; box-sizing: border-box; padding: 2rem 1.25rem; display: flex; flex-direction: column; align-items: center; justify-content: center; gap: 1.25rem; text-align: center; background: linear-gradient(#0a6766, #0f6462); color: #fff; font: 1.125rem/1.6 system-ui, sans-serif; }
        h1 { margin: 0; font-size: 1.8rem; line-height: 1.2; } p { margin: 0; max-width: 26rem; } img { width: 7rem; height: 7rem; }
        .second { font-size: 1.35rem; font-weight: 600; }
        button { min-height: 3rem; padding: 0 1.5rem; border: 0; border-radius: .5rem; background: #c4204b; color: #fff; font: inherit; font-weight: 600; cursor: pointer; }
        button:focus-visible { outline: 3px solid #d98a5f; outline-offset: 3px; }
    </style>
</head>
<body>
    <img src="data:image/webp;base64,{{ base64_encode((string) @file_get_contents(public_path('brand/logo-small.webp'))) }}" alt="">
    <h1>There is no internet</h1>
    <p>Check your connection, then try again.</p>
    <p lang="ha" class="second">Babu intanet</p>
    <p lang="ha">Ku duba intanet ɗinku, sannan ku sake gwadawa.</p>
    <button type="button" onclick="location.reload()">Try again · Sake gwadawa</button>
    <script>addEventListener('online', () => location.reload());</script>
</body>
</html>
