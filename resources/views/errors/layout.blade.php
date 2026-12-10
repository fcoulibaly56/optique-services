{{--
    Gabarit autonome des pages d'erreur : pas de @vite, pas de base de données, pas de session.
    Il doit s'afficher même quand l'application est en panne (erreur 500, maintenance 503).
--}}
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>@yield('title') — Optique Services</title>
    <link rel="icon" href="/favicon.ico">
    <style>
        *{box-sizing:border-box;margin:0}
        body{min-height:100vh;display:grid;place-items:center;padding:24px;background:#F9F8F6;color:#2b2523;
             font-family:Inter,ui-sans-serif,system-ui,-apple-system,"Segoe UI",Roboto,sans-serif}
        main{max-width:520px;text-align:center}
        img{height:56px;width:auto;margin-bottom:32px}
        .code{font-size:12px;font-weight:700;letter-spacing:.2em;text-transform:uppercase;color:#A33B36}
        h1{margin-top:12px;font-family:"DM Serif Display",Georgia,serif;font-weight:400;font-size:clamp(2rem,6vw,2.75rem);line-height:1.1}
        p{margin-top:16px;color:#6b6461;line-height:1.7}
        .actions{margin-top:32px;display:flex;flex-wrap:wrap;gap:12px;justify-content:center}
        a{display:inline-flex;align-items:center;min-height:48px;padding:0 24px;border-radius:999px;font-size:14px;font-weight:600;text-decoration:none}
        .primary{background:#A33B36;color:#fff}.primary:hover{background:#8C312C}
        .secondary{border:1px solid #E5E5E5;background:#fff;color:#2b2523}.secondary:hover{border-color:#A33B36;color:#A33B36}
    </style>
</head>
<body>
<main>
    <img src="/images/logo.png" alt="Optique Services" onerror="this.remove()">
    <p class="code">Erreur @yield('code')</p>
    <h1>@yield('heading')</h1>
    <p>@yield('message')</p>
    <div class="actions">
        <a class="primary" href="/">Retour à l’accueil</a>
        @hasSection('secondary')
            @yield('secondary')
        @else
            <a class="secondary" href="tel:{{ config('shop.phones.0.tel') }}">Appeler le magasin</a>
        @endif
    </div>
</main>
</body>
</html>
