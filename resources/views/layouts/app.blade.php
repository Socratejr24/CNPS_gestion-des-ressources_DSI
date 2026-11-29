<!DOCTYPE html>
<html lang="fr">
<head>


<script>
        // Initialisation du thème AVANT le rendu (évite le flash)
        if (localStorage.getItem('theme') === 'dark' || (!('theme' in localStorage) && window.matchMedia('(prefers-color-scheme: dark)').matches)) {
            document.documentElement.classList.add('dark');
        } else {
            document.documentElement.classList.remove('dark');
        }
    </script>

    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    {{-- Favicon CNPS --}}
    <link rel="icon" type="image/jpeg" href="{{ asset('images/logo-cnps.jpeg') }}?v=3">
    <link rel="apple-touch-icon" href="{{ asset('images/logo-cnps.jpeg') }}?v=3">

    <title>@yield('title', 'Tableau de bord') — Gestion des ressources DSI · CNPS</title>

    @vite([
        'resources/css/app.css',
        'resources/css/layouts/app.css',
        'resources/css/layouts/sidebar.css',
        'resources/js/app.js',
    ])

    @stack('styles')
</head>
<body class="min-h-screen">

    {{-- Bandeau quadricolore --}}
    <div class="h-1.5 flex">
        <span class="flex-1 bg-cnps-blue"></span>
        <span class="flex-1 bg-cnps-orange"></span>
        <span class="flex-1 bg-cnps-green"></span>
        <span class="flex-1 bg-cnps-yellow"></span>
    </div>

    <div class="app-shell" x-data="appLayout()" x-init="notifCount = {{ (int) (auth()->user()?->unreadNotifications()->count() ?? 0) }}">

        {{-- Loader global --}}
        @include('layouts.partials.loader')

        {{-- Overlay mobile (sidebar) --}}
        <div class="app-overlay"
             :class="sidebarOpen && window.innerWidth < 1024 ? 'app-overlay--visible' : ''"
             @click="closeSidebarOnMobile()"
             x-show="sidebarOpen"
             x-cloak></div>

        {{-- Sidebar --}}
        @include('layouts.partials.sidebar')

        {{-- Zone principale --}}
        <div class="app-main">

            {{-- Topbar --}}
            @include('layouts.partials.topbar', ['pageTitle' => View::getSection('page-title') ?: 'Tableau de bord'])

            {{-- Contenu --}}
            <main class="app-content">
                @yield('content')
            </main>

            {{-- Footer --}}
            @include('layouts.partials.footer')

        </div>

        {{-- Drawers --}}
        @include('layouts.partials.notifications-drawer')
        @include('layouts.partials.profile-drawer')
        @include('layouts.partials.settings-drawer')

        {{-- Modal déconnexion --}}
        @include('layouts.partials.logout-modal')

        {{-- Messages flash Laravel → toasts (lus par toastManager au démarrage) --}}
        @if(session('success'))
            <div hidden data-flash-toast="{{ json_encode(['type' => 'success', 'title' => session('success')]) }}"></div>
        @endif
        @if(session('warning'))
            <div hidden data-flash-toast="{{ json_encode(['type' => 'warning', 'title' => session('warning')]) }}"></div>
        @endif

        {{-- Container des toasts (global) --}}
        <x-toast-container />
    </div>

    {{-- Déconnexion automatique après inactivité (config session.inactivite) --}}
    @auth
        <div x-data="surveillanceInactivite({
                minutes: {{ (int) config('session.inactivite', 30) }},
                avertissement: {{ (int) config('session.inactivite_avertissement', 2) }},
                urlMaintien: @js(route('session.maintenir')),
                urlDeconnexion: @js(route('logout')),
                urlConnexion: @js(route('login', ['inactivite' => 1])),
             })">
            <div class="inactivite-overlay" x-show="avertir" x-cloak x-transition.opacity role="alertdialog"
                 aria-labelledby="inactivite-titre" aria-describedby="inactivite-texte">
                <div class="inactivite-modal">
                    <div class="inactivite-modal__icone"><x-icon name="clock" size="lg" /></div>
                    <h2 id="inactivite-titre" class="inactivite-modal__titre">Êtes-vous toujours là ?</h2>
                    <p id="inactivite-texte" class="inactivite-modal__texte">
                        Sans activité, vous serez déconnecté dans
                        <strong class="inactivite-modal__compteur" x-text="restant"></strong>
                        pour protéger vos données.
                    </p>
                    <div class="inactivite-modal__actions">
                        <button type="button" class="inactivite-modal__btn inactivite-modal__btn--ghost" @click="deconnecter()">Se déconnecter</button>
                        <button type="button" class="inactivite-modal__btn" @click="rester()">Rester connecté</button>
                    </div>
                </div>
            </div>
        </div>
    @endauth

    @stack('scripts')

</body>
</html>