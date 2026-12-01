@php
    $user = current_user();
@endphp

<template x-if="profileDrawerOpen">
    <div>
        <div class="app-drawer-overlay" @click="closeAllPanels()"></div>

        <aside class="app-drawer" role="dialog" aria-label="Mon profil">

            <header class="app-drawer__header">
                <h2 class="app-drawer__title">Mon profil</h2>
                <button type="button" class="app-drawer__close" @click="closeAllPanels()" aria-label="Fermer">
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                    </svg>
                </button>
            </header>

            <div class="app-drawer__body">

                {{-- Hero --}}
                <div class="profile-hero">
                    <div class="profile-hero__avatar">
                        <x-avatar :photo="$user->photo" :initiales="$user->initiales" />
                    </div>

                    {{-- Photo de profil : envoi dès le choix du fichier, retrait en un clic --}}
                    <div class="profile-photo">
                        <form method="POST" action="{{ route('profil.photo.changer') }}" enctype="multipart/form-data">
                            @csrf
                            <label class="profile-photo__bouton">
                                <x-icon name="upload" size="xs" />
                                {{ $user->photo ? 'Changer la photo' : 'Ajouter une photo' }}
                                <input type="file" name="photo" accept="image/jpeg,image/png,image/webp" class="sr-only"
                                       @change="if ($event.target.files.length) $event.target.form.submit()">
                            </label>
                        </form>
                        @if($user->photo)
                            <form method="POST" action="{{ route('profil.photo.retirer') }}"
                                  onsubmit="return confirm('Retirer votre photo de profil ?')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="profile-photo__retirer">Retirer</button>
                            </form>
                        @endif
                    </div>
                    <p class="profile-photo__aide">JPEG, PNG ou WebP, 2 Mo maximum. La photo est recadrée en carré.</p>
                    <h3 class="profile-hero__name">{{ $user->prenom }} {{ $user->nom }}</h3>
                    <div class="profile-hero__roles">
                        @foreach($user->roles as $role)
                            <span class="profile-hero__role-badge">{{ $role }}</span>
                        @endforeach
                    </div>
                </div>

                {{-- Informations --}}
                <div class="profile-section">
                    <h4 class="profile-section__title">Informations</h4>

                    <div class="profile-info-row">
                        <span class="profile-info-row__label">Matricule</span>
                        <span class="profile-info-row__value">{{ $user->matricule }}</span>
                    </div>

                    <div class="profile-info-row">
                        <span class="profile-info-row__label">Email</span>
                        <span class="profile-info-row__value">{{ $user->email }}</span>
                    </div>

                    <div class="profile-info-row">
                        <span class="profile-info-row__label">Fonction</span>
                        <span class="profile-info-row__value">{{ $user->fonction }}</span>
                    </div>

                    <div class="profile-info-row">
                        <span class="profile-info-row__label">Structure</span>
                        <span class="profile-info-row__value">{{ $user->structure }}</span>
                    </div>


<div class="profile-info-row">
                        <span class="profile-info-row__label">Département</span>
                        <span class="profile-info-row__value">{{ $user->departement }}</span>
                    </div>


                    <div class="profile-info-row">
                        <span class="profile-info-row__label">Service</span>
                        <span class="profile-info-row__value">{{ $user->service }}</span>
                    </div>

                </div>

                {{-- Rôles --}}
                <div class="profile-section">
                    <h4 class="profile-section__title">Rôles</h4>

                    <div class="profile-info-row">
                        <span class="profile-info-row__label">Rôles applicatifs</span>
                        <span class="profile-info-row__value">{{ implode(', ', $user->roles) }}</span>
                    </div>
                </div>

            </div>

        </aside>
    </div>
</template>