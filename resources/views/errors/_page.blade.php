{{-- Self-contained error page: no database, session or built assets, so it also works when those are broken.
     Expects $code, $emoji, $title, $message. --}}
<!DOCTYPE html>
<html lang="bn">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>{{ $title }} — Imayra Bee &amp; Honey Farm</title>
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body { min-height: 100vh; display: grid; place-items: center; padding: 16px; font-family: 'Hind Siliguri', 'Noto Sans Bengali', 'Nirmala UI', system-ui, sans-serif; color: #1b2b22; background: linear-gradient(135deg, #fffaf0, #fdf1d3 55%, #e2eee3); }
        main { width: 100%; max-width: 30rem; padding: 2.5rem 1.5rem; text-align: center; background: #fff; border: 1px solid #e2eee3; border-radius: 2rem; box-shadow: 0 18px 40px -16px rgb(16 48 26 / .28); }
        .brand { font-weight: 700; color: #1d4d28; }
        .emoji { margin-top: 1.25rem; font-size: 4rem; }
        .code { font-size: 3.5rem; font-weight: 700; color: #efb32c; line-height: 1.2; }
        h1 { margin-top: .25rem; font-size: 1.5rem; color: #10301a; }
        p.text { margin-top: .75rem; line-height: 1.7; color: #55635a; }
        a { display: inline-block; margin-top: 1.5rem; padding: .75rem 1.75rem; border-radius: 999px; background: #1d4d28; color: #fff; font-weight: 600; text-decoration: none; }
        a:hover { background: #173f21; }
    </style>
</head>
<body>
    <main>
        <div class="brand">Imayra Bee &amp; Honey Farm</div>
        <div class="emoji" aria-hidden="true">{{ $emoji }}</div>
        <div class="code">{{ $code }}</div>
        <h1>{{ $title }}</h1>
        <p class="text">{{ $message }}</p>
        <a href="{{ url('/') }}">হোম পেজে ফিরে যান</a>
    </main>
</body>
</html>
