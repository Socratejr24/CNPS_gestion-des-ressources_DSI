@extends('errors.layout')

@section('titre', 'Page introuvable')
@section('code', '404')
@section('intitule', 'Page introuvable')
@section('message', 'La page que vous cherchez n\'existe pas ou a été déplacée. Vérifiez l\'adresse, ou repartez du tableau de bord.')

@section('icone')
    <circle cx="11" cy="11" r="7"/><path d="m21 21-4.3-4.3"/><path d="M8.5 8.5l5 5M13.5 8.5l-5 5"/>
@endsection
