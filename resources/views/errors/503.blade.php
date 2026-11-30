@extends('errors.layout')

@section('titre', 'Maintenance')
@section('code', '503')
@section('intitule', 'Application en maintenance')
@section('variante', 'attention')
@section('message', 'L\'application est momentanément indisponible pour une opération de maintenance. Elle sera de nouveau accessible très bientôt.')

@section('icone')
    <path d="M14.7 6.3a4 4 0 0 0-5.4 5.4L3 18l3 3 6.3-6.3a4 4 0 0 0 5.4-5.4l-2.6 2.6-2.4-.6-.6-2.4z"/>
@endsection

@section('actions')
    <button type="button" class="bouton bouton--principal" onclick="location.reload()">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 12a9 9 0 1 1-3-6.7L21 8"/><path d="M21 3v5h-5"/></svg>
        Réessayer
    </button>
@endsection
