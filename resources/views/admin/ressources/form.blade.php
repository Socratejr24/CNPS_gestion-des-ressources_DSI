@extends('layouts.app')

@php($creation = $ressource === null)

@section('title', $creation ? 'Nouvelle ressource' : $ressource->designation)
@section('page-title', 'Ressources')

@push('styles')
    @vite('resources/css/admin/index.css')
@endpush

@section('content')
<div class="adm-page adm-page--narrow">

    <a href="{{ route('admin.ressources.index') }}" class="adm-back">
        <x-icon name="arrow-left" size="sm" /> Retour aux ressources
    </a>

    <div class="adm-header">
        <div>
            <h1 class="adm-title">
                {{ $creation ? 'Nouvelle ressource' : 'Modifier la ressource' }}
                @if(! $creation && ! $ressource->is_active)<x-badge state="rejetee" size="sm">Désactivée</x-badge>@endif
            </h1>
            <p class="adm-subtitle">Les ressources actives sont proposées aux demandeurs lors de la création d'une demande.</p>
        </div>
    </div>

    <form method="POST" class="adm-card adm-form"
          action="{{ $creation ? route('admin.ressources.store') : route('admin.ressources.update', $ressource) }}">
        @csrf
        @unless($creation) @method('PUT') @endunless

        <x-form.input name="designation" label="Désignation" :value="$ressource?->designation" :error="$errors->first('designation')" required
                      placeholder="Ex. Ordinateur portable" />
        <div class="adm-form__grid">
            <x-form.select name="categorie_id" label="Catégorie" required placeholder="— Choisir une catégorie —"
                           :options="$categories->mapWithKeys(fn ($c) => [$c->id => $c->libelle.($c->is_active ? '' : ' (désactivée)')])->all()"
                           :selected="$ressource?->categorie_id" :error="$errors->first('categorie_id')"
                           hint="Catégorie absente ? Créez-la dans « Catégories de ressources »." />
            <x-form.input name="reference" label="Référence" :value="$ressource?->reference" :error="$errors->first('reference')" required
                          maxlength="50" placeholder="Ex. MAT-PC-PORT" hint="Identifiant court et unique, mis en majuscules." />
        </div>
        @if($categories->isEmpty())
            <p class="adm-note adm-note--warning">
                <x-icon name="alert-triangle" size="sm" />
                Aucune catégorie active : <a href="{{ route('admin.categories.create') }}">créez d'abord une catégorie</a>.
            </p>
        @endif
        <x-form.textarea name="description" label="Description" :value="$ressource?->description" :error="$errors->first('description')" rows="3" />
        <x-form.textarea name="informations_complementaires" label="Informations complémentaires" :value="$ressource?->informations_complementaires"
                         :error="$errors->first('informations_complementaires')" rows="3"
                         hint="Caractéristiques, conditions d'attribution, délai indicatif…" />

        <div class="adm-form__footer">
            <x-button :href="route('admin.ressources.index')" variant="ghost">Annuler</x-button>
            <x-button type="submit" icon="check">{{ $creation ? 'Créer la ressource' : 'Enregistrer' }}</x-button>
        </div>
    </form>
</div>
@endsection
