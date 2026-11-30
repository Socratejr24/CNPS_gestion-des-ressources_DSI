@extends('errors.layout')

@section('titre', 'Accès refusé')
@section('code', '403')
@section('intitule', 'Accès refusé')
@section('variante', 'attention')
@section('message', 'Vous n\'avez pas les droits nécessaires pour ouvrir cette page ou effectuer cette action. Si vous pensez que c\'est une erreur, contactez l\'administrateur de l\'application.')

@section('icone')
    <rect x="4" y="11" width="16" height="10" rx="2"/><path d="M8 11V7a4 4 0 0 1 8 0v4"/>
@endsection
