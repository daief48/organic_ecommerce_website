{{-- Self-contained error page: no database, session or built assets, so it also works when those are broken.
     Only logo_url() (a file check) is used. Expects $code, $emoji, $title, $message. --}}
<!DOCTYPE html>
<html lang="bn">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>{{ $title }} — Imayra Bee &amp; Honey Farm</title>
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body { position: relative; min-height: 100vh; display: grid; grid-template-columns: minmax(0, 1fr); place-items: center; overflow-x: hidden; padding: 24px 16px; font-family: 'Hind Siliguri', 'Noto Sans Bengali', 'Nirmala UI', system-ui, sans-serif; color: #1b2b22; background: radial-gradient(45rem 30rem at 82% 30%, #3c7f4999, transparent 65%), radial-gradient(30rem 20rem at 8% 0, #2b663799, transparent 70%), linear-gradient(135deg, #0b2412, #143a1e 55%, #1d4d28); }
        body::before { content: ''; position: fixed; inset: 0; background-image: radial-gradient(#ffffff1f 1px, transparent 1.5px); background-size: 26px 26px; }
        main { position: relative; width: 100%; max-width: 30rem; overflow: hidden; text-align: center; background: #fff; border-radius: 2rem; box-shadow: 0 30px 60px -20px #000a; }
        main::before { content: ''; display: block; height: .4rem; background: linear-gradient(90deg, #efb32c, #3c7f49); }
        .inner { padding: 2rem 1.5rem 2.5rem; }
        .brand { font-family: 'Times New Roman', Georgia, serif; font-size: 1.25rem; font-weight: 700; font-style: italic; color: #1d4d28; }
        .logo { display: block; height: 5rem; max-width: 100%; margin: 0 auto; object-fit: contain; }
        .hex { display: grid; place-items: center; width: 6.5rem; height: 7.25rem; margin: 1.5rem auto 0; font-size: 3rem; background: linear-gradient(160deg, #fdf1d3, #f8cf63); clip-path: polygon(50% 0, 100% 25%, 100% 75%, 50% 100%, 0 75%, 0 25%); }
        .hex span { display: inline-block; animation: bob 3s ease-in-out infinite; }
        .code { margin-top: .75rem; font-size: 3.5rem; font-weight: 700; color: #a86f08; line-height: 1.3; }
        h1 { font-family: 'Noto Serif Bengali', 'Nirmala UI', serif; font-size: 1.5rem; line-height: 1.5; color: #10301a; }
        p.text { margin-top: .75rem; line-height: 1.7; color: #55635a; }
        a { display: inline-block; margin-top: 1.5rem; padding: .85rem 2rem; border-radius: 999px; background: #1d4d28; color: #fff; font-weight: 600; text-decoration: none; transition: background .2s ease, translate .2s ease; }
        a:hover { background: #173f21; translate: 0 -2px; }
        a:focus-visible { outline: 3px solid #efb32c; outline-offset: 3px; }
        .leaf { position: fixed; width: 3rem; height: 3rem; color: #c7d1c6; opacity: .3; animation: sway 6s ease-in-out infinite; }
        @keyframes bob { 50% { translate: 0 -8px; rotate: 6deg; } }
        @keyframes sway { 50% { rotate: 14deg; translate: 0 10px; } }
        @media (prefers-reduced-motion: reduce) { * { animation: none !important; transition: none !important; } }
    </style>
</head>
<body>
    @foreach (['left: 6%; top: 10%', 'right: 8%; top: 18%; animation-delay: -2s', 'left: 12%; bottom: 8%; animation-delay: -4s', 'right: 14%; bottom: 12%; animation-delay: -1s'] as $spot)
        <svg class="leaf" style="{{ $spot }}" viewBox="0 0 40 40" aria-hidden="true"><path fill="currentColor" d="M4 36C2 18 14 4 36 4 36 26 22 38 4 36Z"/></svg>
    @endforeach
    <main>
        <div class="inner">
            @if ($logo = logo_url())
                <img class="logo" src="{{ $logo }}" alt="Imayra Bee &amp; Honey Farm">
            @else
                <div class="brand">Imayra Bee &amp; Honey Farm</div>
            @endif
            <div class="hex" aria-hidden="true"><span>{{ $emoji }}</span></div>
            <div class="code">{{ $code }}</div>
            <h1>{{ $title }}</h1>
            <p class="text">{{ $message }}</p>
            <a href="{{ url('/') }}">হোম পেজে ফিরে যান</a>
        </div>
    </main>
</body>
</html>
