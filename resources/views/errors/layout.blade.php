{{--
    Gabarit des pages d'erreur (403, 404, 419, 500, 503).

    Autonome : styles intégrés et police servie depuis public/fonts, sans Vite ni Internet,
    pour s'afficher même si les assets compilés sont absents (erreur 500, maintenance).

    Sections : titre (onglet), code, intitule, message, icone (contenu SVG), actions (facultatif),
    variante : neutre | danger | attention.
--}}
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>@yield('titre') — Gestion des ressources DSI · CNPS</title>
    <link rel="icon" type="image/jpeg" href="{{ asset('images/logo-cnps.jpeg') }}">
    <style>
        @font-face {
            font-family: 'Plus Jakarta Sans';
            font-style: normal;
            font-display: swap;
            font-weight: 200 800;
            src: url('{{ asset('fonts/plus-jakarta-sans.woff2') }}') format('woff2');
            unicode-range: U+0000-00FF, U+0131, U+0152-0153, U+02BB-02BC, U+02C6, U+02DA, U+02DC, U+2000-206F, U+20AC, U+2122, U+2191, U+2193, U+2212, U+2215, U+FEFF, U+FFFD;
        }
        @font-face {
            font-family: 'Plus Jakarta Sans';
            font-style: normal;
            font-display: swap;
            font-weight: 200 800;
            src: url('{{ asset('fonts/plus-jakarta-sans-ext.woff2') }}') format('woff2');
            unicode-range: U+0100-02AF, U+0304, U+0308, U+0329, U+1E00-1E9F, U+1EF2-1EFF, U+2020, U+20A0-20AB, U+20AD-20C0, U+2113, U+2C60-2C7F, U+A720-A7FF;
        }

        :root {
            --bleu: #27357e;
            --bleu-fonce: #1d2865;
            --texte: #1b2140;
            --gris: #6b7190;
            --bordure: #e2e5f0;
            --fond: #f5f6fa;
            --accent: var(--bleu);
            --accent-fond: #e9ecf8;
        }
        .variante-danger { --accent: #c8102e; --accent-fond: #fdecef; }
        .variante-attention { --accent: #c26c0b; --accent-fond: #fdf1e2; }

        * { margin: 0; padding: 0; box-sizing: border-box; }

        body {
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            background:
                radial-gradient(1200px 500px at 50% -10%, rgba(39, 53, 126, 0.08), transparent 70%),
                var(--fond);
            font-family: 'Plus Jakarta Sans', system-ui, -apple-system, 'Segoe UI', sans-serif;
            color: var(--texte);
            -webkit-font-smoothing: antialiased;
            word-spacing: 0.06em;
        }

        /* Bandeau quadricolore CNPS */
        .bandeau { display: flex; height: 5px; }
        .bandeau span { flex: 1; }
        .bandeau span:nth-child(1) { background: #27357e; }
        .bandeau span:nth-child(2) { background: #de7c0f; }
        .bandeau span:nth-child(3) { background: #088e39; }
        .bandeau span:nth-child(4) { background: #f6d01d; }

        .entete {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            padding: 1.25rem 2rem;
        }
        .entete img { width: 44px; height: 44px; object-fit: contain; border-radius: 10px; background: #fff; padding: 4px; box-shadow: 0 1px 3px rgba(27, 33, 64, 0.08); }
        .entete strong { display: block; font-size: 0.95rem; font-weight: 700; letter-spacing: -0.01em; }
        .entete small { display: block; font-size: 0.75rem; color: var(--gris); }

        main {
            flex: 1;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 1.5rem;
        }

        .carte {
            width: 100%;
            max-width: 520px;
            padding: 2.75rem 2.5rem 2.25rem;
            text-align: center;
            background: #fff;
            border: 1px solid var(--bordure);
            border-radius: 20px;
            box-shadow: 0 1px 2px rgba(27, 33, 64, 0.04), 0 12px 32px -12px rgba(27, 33, 64, 0.12);
        }

        .icone {
            width: 72px;
            height: 72px;
            margin: 0 auto 1.5rem;
            display: grid;
            place-items: center;
            border-radius: 20px;
            background: var(--accent-fond);
            color: var(--accent);
        }
        .icone svg { width: 34px; height: 34px; }

        .code {
            font-size: 0.8rem;
            font-weight: 700;
            letter-spacing: 0.14em;
            text-transform: uppercase;
            color: var(--accent);
        }

        h1 {
            margin: 0.5rem 0 0.75rem;
            font-size: 1.6rem;
            font-weight: 700;
            line-height: 1.25;
            letter-spacing: -0.02em;
        }

        .message {
            font-size: 0.95rem;
            line-height: 1.65;
            color: var(--gris);
        }

        .actions {
            display: flex;
            flex-wrap: wrap;
            justify-content: center;
            gap: 0.75rem;
            margin-top: 2rem;
        }

        .bouton {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.7rem 1.2rem;
            border: 1px solid transparent;
            border-radius: 12px;
            font: inherit;
            font-size: 0.9rem;
            font-weight: 600;
            text-decoration: none;
            cursor: pointer;
            transition: background 0.15s ease, border-color 0.15s ease, box-shadow 0.15s ease;
        }
        .bouton svg { width: 17px; height: 17px; }
        .bouton--principal { background: var(--bleu); color: #fff; }
        .bouton--principal:hover { background: var(--bleu-fonce); box-shadow: 0 6px 16px -6px rgba(39, 53, 126, 0.5); }
        .bouton--secondaire { background: #fff; color: var(--bleu); border-color: var(--bordure); }
        .bouton--secondaire:hover { border-color: var(--bleu); background: var(--fond); }
        .bouton:focus-visible { outline: 3px solid rgba(39, 53, 126, 0.3); outline-offset: 2px; }

        footer {
            padding: 1.5rem;
            text-align: center;
            font-size: 0.75rem;
            color: #9ca1bd;
        }

        @media (max-width: 560px) {
            .entete { padding: 1rem 1.25rem; }
            .carte { padding: 2.25rem 1.5rem 1.75rem; border-radius: 16px; }
            h1 { font-size: 1.35rem; }
            .actions { flex-direction: column; }
            .bouton { justify-content: center; }
        }
    </style>
</head>
<body class="variante-@yield('variante', 'neutre')">
    <div class="bandeau" aria-hidden="true"><span></span><span></span><span></span><span></span></div>

    <header class="entete">
        <img src="{{ asset('images/logo-cnps.jpeg') }}" alt="CNPS">
        <div>
            <strong>Gestion des ressources DSI</strong>
            <small>Caisse Nationale de Prévoyance Sociale</small>
        </div>
    </header>

    <main>
        <div class="carte">
            <div class="icone" aria-hidden="true">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                    @yield('icone')
                </svg>
            </div>

            <p class="code">Erreur @yield('code')</p>
            <h1>@yield('intitule')</h1>
            <p class="message">@yield('message')</p>

            <div class="actions">
                @section('actions')
                    <a href="{{ url('/dashboard') }}" class="bouton bouton--principal">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 10.5 12 3l9 7.5V20a1 1 0 0 1-1 1h-5v-6H9v6H4a1 1 0 0 1-1-1z"/></svg>
                        Tableau de bord
                    </a>
                    <button type="button" class="bouton bouton--secondaire" onclick="history.back()">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M19 12H5M12 19l-7-7 7-7"/></svg>
                        Page précédente
                    </button>
                @show
            </div>
        </div>
    </main>

    <footer>© {{ date('Y') }} CNPS — Direction du Système d'Information</footer>
</body>
</html>
