@extends('layouts.app')

@php($creation = $categorie === null)

@section('title', $creation ? 'Nouvelle catégorie' : $categorie->libelle)
@section('page-title', 'Catégories de ressources')

@push('styles')
    @vite('resources/css/admin/index.css')
@endpush

@section('content')
<div class="adm-page adm-page--narrow">

    <a href="{{ route('admin.categories.index') }}" class="adm-back">
        <x-icon name="arrow-left" size="sm" /> Retour aux catégories
    </a>

    <div class="adm-header">
        <div>
            <h1 class="adm-title">
                {{ $creation ? 'Nouvelle catégorie de ressources' : 'Modifier la catégorie' }}
                @if(! $creation && ! $categorie->is_active)<x-badge state="rejetee" size="sm">Désactivée</x-badge>@endif
            </h1>
            <p class="adm-subtitle">
                @if($creation)
                    Exemples : Matériel, Logiciel, Accès, Téléphonie, Réseau…
                @else
                    {{ $categorie->ressources_count }} ressource(s) dans cette catégorie.
                @endif
            </p>
        </div>
    </div>

    @error('regle_metier')
        <x-alert type="error" title="Action impossible" closable>{{ $message }}</x-alert>
    @enderror

    <form method="POST" class="adm-card adm-form"
          action="{{ $creation ? route('admin.categories.store') : route('admin.categories.update', $categorie) }}">
        @csrf
        @unless($creation) @method('PUT') @endunless

        <x-form.input name="libelle" label="Libellé" :value="$categorie?->libelle" :error="$errors->first('libelle')" required
                      maxlength="100" placeholder="Ex. Matériel" hint="Unique ; la première lettre est mise en majuscule." />
        <x-form.textarea name="description" label="Description" :value="$categorie?->description" :error="$errors->first('description')" rows="3" />

        <div class="adm-form__footer">
            <x-button :href="route('admin.categories.index')" variant="ghost">Annuler</x-button>
            <x-button type="submit" icon="check">{{ $creation ? 'Créer la catégorie' : 'Enregistrer' }}</x-button>
        </div>
    </form>
</div>
@endsection
