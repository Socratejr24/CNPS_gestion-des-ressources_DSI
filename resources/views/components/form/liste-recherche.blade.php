{{--
    Liste déroulante avec barre de recherche (remplace un <select> trop long).

    options : liste de ['valeur' => …, 'libelle' => …, 'detail' => … (facultatif), 'recherche' => … (texte en plus, facultatif)].
    La recherche ignore les accents et les majuscules, et porte sur le libellé, le détail et le texte « recherche ».
    Clavier : Entrée / flèche bas pour ouvrir, flèches pour se déplacer, Entrée pour choisir, Échap pour fermer.
    La valeur choisie part dans un champ caché nommé « name », comme un <select>.
--}}
@props([
    'name',
    'label' => null,
    'options' => [],
    'selected' => null,
    'placeholder' => '— Choisir —',
    'recherche' => 'Rechercher…',
    'aucun' => 'Aucun résultat.',
    'hint' => null,
    'error' => null,
    'required' => false,
])

@php
    $id = $attributes->get('id', $name);
    $valeur = old($name, $selected);
    $options = collect($options)->map(fn ($o) => [
        'valeur' => (string) $o['valeur'],
        'libelle' => (string) $o['libelle'],
        'detail' => (string) ($o['detail'] ?? ''),
        'recherche' => (string) ($o['recherche'] ?? ''),
    ])->values();
@endphp

<div class="form-group liste-recherche"
     x-data="{
        options: @js($options),
        valeur: @js($valeur === null ? '' : (string) $valeur),
        ouvert: false,
        terme: '',
        actif: 0,
        normaliser(t) { return (t || '').normalize('NFD').replace(/[̀-ͯ]/g, '').toLowerCase(); },
        get choisie() { return this.options.find(o => o.valeur === this.valeur) || null; },
        get resultats() {
            const mots = this.normaliser(this.terme).split(/\s+/).filter(Boolean);
            if (! mots.length) return this.options;
            return this.options.filter(o => {
                const texte = this.normaliser(o.libelle + ' ' + o.detail + ' ' + o.recherche);
                return mots.every(m => texte.includes(m));
            });
        },
        ouvrir() {
            this.ouvert = true;
            this.terme = '';
            this.actif = Math.max(0, this.resultats.findIndex(o => o.valeur === this.valeur));
            this.$nextTick(() => { this.$refs.recherche.focus(); this.defiler(); });
        },
        fermer(rendreFocus = true) {
            this.ouvert = false;
            if (rendreFocus) this.$nextTick(() => this.$refs.bouton.focus());
        },
        choisir(option) { this.valeur = option.valeur; this.fermer(); },
        deplacer(pas) {
            const n = this.resultats.length;
            if (! n) return;
            this.actif = (this.actif + pas + n) % n;
            this.defiler();
        },
        valider() { const o = this.resultats[this.actif]; if (o) this.choisir(o); },
        defiler() { this.$nextTick(() => this.$refs.liste?.querySelector('[data-actif]')?.scrollIntoView({ block: 'nearest' })); },
     }"
     x-on:keydown.escape.prevent.stop="ouvert && fermer()"
     x-on:click.outside="ouvert && fermer(false)">

    @if($label)
        <label for="{{ $id }}" class="form-label {{ $required ? 'form-label--required' : '' }}">{{ $label }}</label>
    @endif

    <input type="hidden" name="{{ $name }}" x-bind:value="valeur">

    <div class="liste-recherche__zone">
    <button type="button" id="{{ $id }}" x-ref="bouton"
            class="form-control liste-recherche__bouton {{ $error ? 'form-control--error' : '' }}"
            aria-haspopup="listbox" x-bind:aria-expanded="ouvert.toString()"
            x-on:click="ouvert ? fermer() : ouvrir()"
            x-on:keydown.arrow-down.prevent="ouvrir()">
        <span class="liste-recherche__valeur" x-bind:class="! choisie && 'liste-recherche__valeur--vide'">
            <span x-text="choisie ? choisie.libelle : @js($placeholder)">{{ $placeholder }}</span>
            <span class="liste-recherche__detail" x-show="choisie && choisie.detail" x-text="choisie?.detail"></span>
        </span>
        <x-icon name="chevron-down" size="sm" class="liste-recherche__chevron" />
    </button>

    <div class="liste-recherche__panneau" x-show="ouvert" x-cloak x-transition.opacity.duration.100ms>
        <div class="liste-recherche__barre">
            <x-icon name="search" size="sm" />
            <input type="text" x-ref="recherche" x-model="terme" autocomplete="off" spellcheck="false"
                   class="liste-recherche__saisie" placeholder="{{ $recherche }}"
                   role="combobox" aria-autocomplete="list" aria-expanded="true"
                   aria-controls="{{ $id }}-liste" aria-label="{{ $recherche }}"
                   x-bind:aria-activedescendant="resultats.length ? '{{ $id }}-option-' + actif : null"
                   x-on:input="actif = 0"
                   x-on:keydown.arrow-down.prevent="deplacer(1)"
                   x-on:keydown.arrow-up.prevent="deplacer(-1)"
                   x-on:keydown.enter.prevent="valider()"
                   x-on:keydown.tab="fermer(false)">
        </div>

        <ul class="liste-recherche__liste" id="{{ $id }}-liste" role="listbox" x-ref="liste" aria-label="{{ $label }}">
            <template x-for="(option, index) in resultats" :key="option.valeur">
                <li role="option" class="liste-recherche__option"
                    x-bind:id="'{{ $id }}-option-' + index"
                    x-bind:aria-selected="(option.valeur === valeur).toString()"
                    x-bind:data-actif="index === actif ? '' : null"
                    x-bind:class="{ 'liste-recherche__option--actif': index === actif, 'liste-recherche__option--choisie': option.valeur === valeur }"
                    x-on:mouseenter="actif = index"
                    x-on:mousedown.prevent
                    x-on:click="choisir(option)">
                    <span class="liste-recherche__libelle" x-text="option.libelle"></span>
                    <span class="liste-recherche__detail" x-show="option.detail" x-text="option.detail"></span>
                </li>
            </template>
        </ul>
        <p class="liste-recherche__aucun" x-show="! resultats.length">{{ $aucun }}</p>
        <p class="liste-recherche__compte" x-show="terme && resultats.length" aria-live="polite"
           x-text="resultats.length + (resultats.length > 1 ? ' résultats' : ' résultat')"></p>
    </div>
    </div>

    @if($error)
        <p class="form-error">{{ $error }}</p>
    @elseif($hint)
        <p class="form-hint">{{ $hint }}</p>
    @endif
</div>
