{{--
    Fil d'Ariane de la barre du haut, déduit du nom de la route.

    Rubrique (non cliquable) › liste (lien) › détail. Le détail vient de la section
    « fil-detail » de la vue si elle existe, sinon du titre de l'onglet (« title » : référence
    d'une demande, nom d'un utilisateur…), sinon d'un libellé selon l'action.
    Pour une nouvelle rubrique, ajouter une ligne au tableau $rubriques.
--}}
@php
    $route = request()->route()?->getName() ?? '';

    // préfixe de route => [rubrique, [libellé de la liste, route de la liste]]
    $rubriques = [
        'demandes.show' => ['Demandes', null],
        'demandes.' => ['Demandes', ['Mes demandes', 'demandes.index']],
        'validations.' => ['Demandes', ['À valider', 'validations.index']],
        'traitement.' => ['Demandes', ['Demandes reçues', 'traitement.index']],
        'notifications.' => [null, ['Notifications', 'notifications.index']],
        'applications.' => ['Référentiels', ['Applications', 'applications.index']],
        'admin.demandes.' => ['Administration', ['Toutes les demandes', 'admin.demandes.index']],
        'admin.utilisateurs.' => ['Administration', ['Utilisateurs', 'admin.utilisateurs.index']],
        'admin.organisation.' => ['Administration', ['Organisation', 'admin.organisation.index']],
        'admin.roles.' => ['Administration', ['Rôles et permissions', 'admin.roles.index']],
        'admin.categories.' => ['Administration', ['Catégories de ressources', 'admin.categories.index']],
        'admin.ressources.' => ['Administration', ['Ressources', 'admin.ressources.index']],
    ];

    $fil = [];
    foreach ($rubriques as $prefixe => [$rubrique, $liste]) {
        if ($route === $prefixe || str_starts_with($route, $prefixe)) {
            if ($rubrique) {
                $fil[] = ['libelle' => $rubrique, 'url' => null];
            }
            if ($liste) {
                $fil[] = ['libelle' => $liste[0], 'url' => $route === $liste[1] ? null : route($liste[1])];
            }
            if (! $liste || $route !== $liste[1]) {
                $action = \Illuminate\Support\Str::afterLast($route, '.');
                // Le titre de l'onglet porte déjà le bon libellé (référence, nom, « Nouveau rôle »…).
                // Les sections sont stockées échappées : on les décode avant l'affichage.
                $section = View::getSection('fil-detail') ?? View::getSection('title') ?? '';
                $detail = trim(html_entity_decode($section, ENT_QUOTES | ENT_HTML5)) ?: match ($action) {
                    'create' => 'Nouveau',
                    'edit' => 'Modification',
                    default => $pageTitle,
                };
                $fil[] = ['libelle' => $detail, 'url' => null];
            }
            break;
        }
    }

    if ($fil === []) {
        $fil[] = ['libelle' => $pageTitle, 'url' => null];
    }
@endphp

<nav class="app-fil" aria-label="Fil d'Ariane">
    <ol class="app-fil__liste">
        @foreach($fil as $i => $etape)
            @php($dernier = $loop->last)
            <li class="app-fil__etape {{ $dernier ? 'app-fil__etape--courante' : '' }}">
                @if($etape['url'] && ! $dernier)
                    <a href="{{ $etape['url'] }}" class="app-fil__lien">{{ $etape['libelle'] }}</a>
                @else
                    <span{!! $dernier ? ' aria-current="page"' : '' !!}>{{ $etape['libelle'] }}</span>
                @endif
            </li>
        @endforeach
    </ol>
</nav>
