{{--
    Contenu d'un avatar : photo de profil si elle existe, sinon les initiales.
    Le conteneur (rond, taille, couleurs) reste celui de l'appelant :
        <span class="adm-avatar"><x-avatar :photo="$u->photoUrl()" :initiales="$u->initiales()" /></span>
--}}
@props(['photo' => null, 'initiales' => '?'])

@if($photo)
    <img src="{{ $photo }}" alt="" class="avatar-photo" loading="lazy" decoding="async">
@else
    {{ $initiales }}
@endif
