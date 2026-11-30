@extends('errors.layout')

@section('titre', 'Page expirée')
@section('code', '419')
@section('intitule', 'La page a expiré')
@section('message', 'Le formulaire est resté ouvert trop longtemps et n\'a pas pu être envoyé. Rechargez la page, puis recommencez votre saisie.')

@section('icone')
    <circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>
@endsection

@section('actions')
    <a href="{{ url()->previous() }}" class="bouton bouton--principal">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 12a9 9 0 1 1-3-6.7L21 8"/><path d="M21 3v5h-5"/></svg>
        Recharger la page
    </a>
    <a href="{{ route('login') }}" class="bouton bouton--secondaire">Se reconnecter</a>
@endsection
