@extends('layouts.app')

@section('title', 'Applications')
@section('page-title', 'Applications')

@push('styles')
    @vite('resources/css/admin/index.css')
@endpush

@php
    $miennes = (bool) ($filtres['miennes'] ?? false);
    $recherche = filled($filtres['q'] ?? null) || ($estAdmin && filled($filtres['statut'] ?? null));
@endphp

@section('content')
<div class="adm-page">

    <div class="adm-header">
        <div>
            <h1 class="adm-title">Applications</h1>
            <p class="adm-subtitle">
                Catalogue commun des applications concernées par les demandes de ressources (accès, comptes, licences…).
                Chacun peut y ajouter une application : elle devient aussitôt disponible pour tous.
                Vous pouvez modifier celles que vous avez ajoutées.
            </p>
        </div>
        @can('create', \App\Models\Application::class)
            <x-button :href="route('applications.create')" icon="plus">Nouvelle application</x-button>
        @endcan
    </div>

    <div class="adm-tabs" role="tablist">
        <a href="{{ route('applications.index') }}" role="tab" class="adm-tab {{ $miennes ? '' : 'adm-tab--active' }}">
            <x-icon name="monitor" size="sm" /> Toutes <span class="adm-tab__count">{{ $compteurs['total'] }}</span>
        </a>
        <a href="{{ route('applications.index', ['miennes' => 1]) }}" role="tab" class="adm-tab {{ $miennes ? 'adm-tab--active' : '' }}">
            <x-icon name="user" size="sm" /> Mes applications <span class="adm-tab__count">{{ $compteurs['miennes'] }}</span>
        </a>
    </div>

    <form method="GET" action="{{ route('applications.index') }}" class="adm-filters">
        @if($miennes)<input type="hidden" name="miennes" value="1">@endif
        <input type="search" name="q" value="{{ $filtres['q'] ?? '' }}" placeholder="Référence, nom ou description…"
               class="adm-filters__search" aria-label="Rechercher">
        @if($estAdmin)
            <select name="statut" class="adm-filters__select" aria-label="Statut">
                <option value="">Tous statuts</option>
                <option value="actif" @selected(($filtres['statut'] ?? '') === 'actif')>Actives</option>
                <option value="inactif" @selected(($filtres['statut'] ?? '') === 'inactif')>Désactivées</option>
            </select>
        @endif
        <div class="adm-filters__actions">
            @if($recherche)
                <a href="{{ route('applications.index', $miennes ? ['miennes' => 1] : []) }}" class="adm-link">Réinitialiser</a>
            @endif
            <x-button type="submit" variant="outline" size="sm" icon="filter">Filtrer</x-button>
        </div>
    </form>

    <div class="adm-card">
        <x-table :headers="['Application', 'Référence', 'Ajoutée par', 'Statut', '']"
                 :empty="$applications->isEmpty()"
                 :empty-title="$miennes ? 'Vous n\'avez ajouté aucune application' : 'Aucune application'"
                 :empty-text="$recherche ? 'Aucune application ne correspond à ces critères.' : 'Ajoutez une application avec le bouton « Nouvelle application ».'">
            @foreach($applications as $application)
                <tr class="{{ $application->is_active ? '' : 'adm-row-off' }}">
                    <td>
                        @can('update', $application)
                            <a href="{{ route('applications.edit', $application) }}" class="adm-user__name">{{ $application->nom }}</a>
                        @else
                            <span class="adm-cell-main">{{ $application->nom }}</span>
                        @endcan
                        @if($application->description)<span class="adm-cell-sub">{{ \Illuminate\Support\Str::limit($application->description, 110) }}</span>@endif
                    </td>
                    <td><span class="org-code">{{ $application->reference }}</span></td>
                    <td>
                        <span class="adm-cell-main">{{ $application->createur?->nomComplet() ?? 'Administration' }}</span>
                        <span class="adm-cell-sub">le {{ $application->created_at?->format('d/m/Y') }}</span>
                    </td>
                    <td>
                        @if($application->is_active)
                            <x-badge state="validee" size="sm">Active</x-badge>
                        @else
                            <x-badge state="rejetee" size="sm">Désactivée</x-badge>
                        @endif
                    </td>
                    <td class="adm-col-actions">
                        <div class="org-actions">
                            @can('update', $application)
                                <a href="{{ route('applications.edit', $application) }}" class="adm-icon-btn" title="Modifier « {{ $application->nom }} »">
                                    <x-icon name="edit" size="sm" />
                                </a>
                            @endcan
                            @can('changerStatut', $application)
                                @include('admin.organisation.partials.statut', [
                                    'action' => route('applications.statut', $application),
                                    'actif' => $application->is_active, 'nom' => $application->nom,
                                ])
                            @endcan
                        </div>
                    </td>
                </tr>
            @endforeach
        </x-table>
        @include('admin.partials.pagination', ['pages' => $applications])
    </div>
</div>
@endsection
