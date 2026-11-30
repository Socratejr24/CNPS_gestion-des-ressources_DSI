@extends('errors.layout')

@section('titre', 'Erreur serveur')
@section('code', '500')
@section('intitule', 'Une erreur inattendue s\'est produite')
@section('variante', 'danger')
@section('message', 'L\'opération n\'a pas pu aboutir. L\'incident est enregistré dans le journal de l\'application. Réessayez dans un instant ; si le problème persiste, contactez la DSI.')

@section('icone')
    <path d="M10.3 3.9 1.8 18a2 2 0 0 0 1.7 3h17a2 2 0 0 0 1.7-3L13.7 3.9a2 2 0 0 0-3.4 0z"/><path d="M12 9v4M12 17h.01"/>
@endsection
