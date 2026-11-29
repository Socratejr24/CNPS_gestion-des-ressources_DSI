/**
 * Surveillance de l'inactivité (déconnexion automatique, côté navigateur).
 *
 * - L'activité (souris, clavier, défilement, toucher) est partagée entre onglets via localStorage.
 * - Elle est signalée au serveur au plus une fois par minute (POST /session/maintenir),
 *   pour que le middleware DeconnecterSiInactif ne déconnecte pas quelqu'un qui saisit un long formulaire.
 * - Avertissement avant l'échéance, puis déconnexion et retour à la page de connexion.
 *
 * Utilisation (layout) : x-data="surveillanceInactivite({ minutes: 30, avertissement: 2, urlMaintien, urlDeconnexion, urlConnexion })"
 */
const CLE = 'cnps.derniereActivite';
const INTERVALLE_SIGNAL_MS = 60 * 1000;
const EVENEMENTS = ['mousemove', 'mousedown', 'keydown', 'scroll', 'touchstart', 'wheel'];

function lire() {
    try {
        return Number(window.localStorage.getItem(CLE)) || 0;
    } catch {
        return 0;
    }
}

function ecrire(horodatage) {
    try {
        window.localStorage.setItem(CLE, String(horodatage));
    } catch {
        // stockage indisponible : la surveillance reste locale à cet onglet
    }
}

export function registerInactivite() {
    window.surveillanceInactivite = function (options) {
        const delaiMs = options.minutes * 60 * 1000;
        const avertissementMs = Math.min(options.avertissement * 60 * 1000, delaiMs);

        return {
            avertir: false,
            restant: '',
            derniereLocale: Date.now(),
            dernierSignal: Date.now(),
            termine: false,

            init() {
                this.marquer();
                const surActivite = () => { if (!this.avertir) this.marquer(); };
                EVENEMENTS.forEach((e) => window.addEventListener(e, surActivite, { passive: true }));
                setInterval(() => this.verifier(), 1000);
            },

            /** Activité de l'utilisateur dans cet onglet. */
            marquer() {
                this.derniereLocale = Date.now();
                ecrire(this.derniereLocale);
                if (Date.now() - this.dernierSignal >= INTERVALLE_SIGNAL_MS) {
                    this.signaler();
                }
            },

            /** Prévient le serveur que l'utilisateur est actif. */
            signaler() {
                this.dernierSignal = Date.now();
                fetch(options.urlMaintien, {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                        'Accept': 'application/json',
                    },
                    credentials: 'same-origin',
                }).then((reponse) => {
                    // Session déjà expirée côté serveur (autre onglet, mise en veille…).
                    if (reponse.status === 401 || reponse.status === 419) this.quitter();
                }).catch(() => { /* réseau indisponible : nouvel essai à la prochaine activité */ });
            },

            /** Appelé chaque seconde. */
            verifier() {
                if (this.termine) return;

                // La dernière activité tous onglets confondus fait foi.
                const derniere = Math.max(this.derniereLocale, lire());
                const ecoule = Date.now() - derniere;
                const reste = delaiMs - ecoule;

                if (reste <= 0) {
                    this.deconnecter();
                    return;
                }

                this.avertir = reste <= avertissementMs;
                if (this.avertir) {
                    const secondes = Math.ceil(reste / 1000);
                    this.restant = `${Math.floor(secondes / 60)}:${String(secondes % 60).padStart(2, '0')}`;
                }
            },

            /** Bouton « Rester connecté ». */
            rester() {
                this.avertir = false;
                this.derniereLocale = Date.now();
                ecrire(this.derniereLocale);
                this.signaler();
            },

            deconnecter() {
                this.termine = true;
                fetch(options.urlDeconnexion, {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                        'Accept': 'application/json',
                    },
                    credentials: 'same-origin',
                }).finally(() => this.quitter());
            },

            quitter() {
                this.termine = true;
                window.location.href = options.urlConnexion;
            },
        };
    };
}
