@extends('layouts.app')

@section('title', 'Catégories de ressources')
@section('page-title', 'Catégories de ressources')

@push('styles')
    @vite('resources/css/admin/index.css')
@endpush

@php($filtresActifs = collect($filtres)->filter(fn ($v) => filled($v))->isNotEmpty())

@section('content')
<div class="adm-page">

    <div class="adm-header">
        <div>
            <h1 class="adm-title">Catégories de ressources</h1>
            <p class="adm-subtitle">
                Familles qui regroupent les ressources (Matériel, Logiciel, Accès…). Elles organisent le catalogue
                et la liste de choix du formulaire de demande. Une catégorie ne peut être désactivée que si elle n'a plus de ressource active.
            </p>
        </div>
        <x-button :href="route('admin.categories.create')" icon="plus">Nouvelle catégorie</x-button>
    </div>

    <div class="adm-kpis">
        <div class="adm-kpi adm-kpi--static">
            <span class="adm-kpi__value">{{ $compteurs['total'] }}</span>
            <span class="adm-kpi__label">Catégories</span>
        </div>
        <div class="adm-kpi adm-kpi--static">
            <span class="adm-kpi__value">{{ $compteurs['actives'] }}</span>
            <span class="adm-kpi__label">Actives</span>
        </div>
    </div>

    <form method="GET" action="{{ route('admin.categories.index') }}" class="adm-filters">
        <input type="search" name="q" value="{{ $filtres['q'] ?? '' }}" placeholder="Libellé ou description…"
               class="adm-filters__search" aria-label="Rechercher">
        <select name="statut" class="adm-filters__select" aria-label="Statut">
            <option value="">Tous statuts</option>
            <option value="actif" @selected(($filtres['statut'] ?? '') === 'actif')>Actives</option>
            <option value="inactif" @selected(($filtres['statut'] ?? '') === 'inactif')>Désactivées</option>
        </select>
        <div class="adm-filters__actions">
            @if($filtresActifs)
                <a href="{{ route('admin.categories.index') }}" class="adm-link">Réinitialiser</a>
            @endif
            <x-button type="submit" variant="outline" size="sm" icon="filter">Filtrer</x-button>
        </div>
    </form>

    <div class="adm-card">
        <x-table :headers="['Catégorie', 'Ressources', 'Statut', '']"
                 :empty="$categories->isEmpty()"
                 empty-title="Aucune catégorie"
                 :empty-text="$filtresActifs ? 'Aucune catégorie ne correspond à ces filtres.' : 'Créez les catégories qui regrouperont les ressources.'">
            @foreach($categories as $categorie)
                <tr class="{{ $categorie->is_active ? '' : 'adm-row-off' }}">
                    <td>
                        <a href="{{ route('admin.categories.edit', $categorie) }}" class="adm-user__name">{{ $categorie->libelle }}</a>
                        @if($categorie->description)<span class="adm-cell-sub">{{ \Illuminate\Support\Str::limit($categorie->description, 110) }}</span>@endif
                    </td>
                    <td>
                        <a href="{{ route('admin.ressources.index', ['categorie_id' => $categorie->id]) }}" class="org-count" title="Voir les ressources de cette catégorie">
                            <x-icon name="box" size="xs" /> {{ $categorie->ressources_actives_count }} active(s) / {{ $categorie->ressources_count }}
                        </a>
                    </td>
                    <td>
                        @if($categorie->is_active)
                            <x-badge state="validee" size="sm">Active</x-badge>
                        @else
                            <x-badge state="rejetee" size="sm">Désactivée</x-badge>
                        @endif
                    </td>
                    <td class="adm-col-actions">
                        <div class="org-actions">
                            <a href="{{ route('admin.categories.edit', $categorie) }}" class="adm-icon-btn" title="Modifier « {{ $categorie->libelle }} »">
                                <x-icon name="edit" size="sm" />
                            </a>
                            @include('admin.organisation.partials.statut', [
                                'action' => route('admin.categories.statut', $categorie),
                                'actif' => $categorie->is_active, 'nom' => $categorie->libelle,
                            ])
                        </div>
                    </td>
                </tr>
            @endforeach
        </x-table>
        @include('admin.partials.pagination', ['pages' => $categories])
    </div>
</div>
@endsection
