/**
 * Choix d'une date et d'une heure — logique du composant Blade x-ui.date-heure.
 *
 * Remplace <input type="datetime-local">, dont le calendrier dépend du navigateur et ne peut
 * pas être stylé. Un bouton affiche la date choisie ; il ouvre un panneau avec :
 *   - un calendrier du mois (semaine commençant le lundi), navigable au clavier ;
 *   - l'heure et les minutes, choisies avec deux x-ui.select.
 *
 * Clavier dans la grille : ← → (jour), ↑ ↓ (semaine), Début Fin (semaine), Page↑ Page↓ (mois),
 * Entrée ou Espace choisit le jour. Échap ferme le panneau et rend le focus au bouton.
 *
 * Valeur : chaîne « AAAA-MM-JJTHH:MM » (le format de datetime-local, que la validation
 * Laravel 'date' accepte), exposée à x-modelable : wire:model fonctionne directement.
 *
 * Avec avecHeure = false (x-ui.date), la valeur est « AAAA-MM-JJ », choisir un jour ferme le panneau et
 * l'année se choisit dans une liste (une date de naissance est à plus de cent mois d'ici).
 *
 * @param {{ valeur: ?string, min: ?string, placeholder: string, avecHeure: boolean }} config  min au format AAAA-MM-JJ
 */
export default ({ valeur = null, min = null, placeholder = '', avecHeure = true }) => ({
    valeur,
    min,
    placeholder,
    avecHeure,
    ouvert: false,
    position: { top: 0, left: 0 },
    date: null,
    heure: '08',
    minute: '00',
    mois: null,
    annee: null,
    jourFocus: null,

    init() {
        this.lireValeur();
        this.$watch('valeur', () => this.lireValeur());
        this.$watch('heure', () => this.ecrireValeur());
        this.$watch('minute', () => this.ecrireValeur());
        this.$watch('mois', () => {
            this.annee = String(this.mois.getFullYear());
            // Le jour atteignable au clavier doit rester dans le mois affiché.
            if (!this.jourFocus.startsWith(iso(this.mois).slice(0, 7))) {
                this.jourFocus = iso(this.mois);
            }
        });
        this.$watch('annee', () => {
            if (this.mois && Number(this.annee) !== this.mois.getFullYear()) {
                this.mois = new Date(Number(this.annee), this.mois.getMonth(), 1);
            }
        });

        this.recaler = () => this.ouvert && this.placer();
        window.addEventListener('scroll', this.recaler, true);
        window.addEventListener('resize', this.recaler);
    },

    destroy() {
        window.removeEventListener('scroll', this.recaler, true);
        window.removeEventListener('resize', this.recaler);
    },

    /** Découpe la valeur reçue (Livewire ou défaut) en date, heure et minutes. */
    lireValeur() {
        if (!this.valeur) {
            this.date = null;
            return;
        }
        const [date, temps = '08:00'] = this.valeur.split('T');
        this.date = date;
        [this.heure, this.minute] = temps.slice(0, 5).split(':');
    },

    ecrireValeur() {
        if (this.date) {
            this.valeur = this.avecHeure ? `${this.date}T${this.heure}:${this.minute}` : this.date;
        }
    },

    /** Texte du bouton, ex. « jeudi 17 décembre 2026 à 08:00 ». */
    get libelle() {
        if (!this.date) {
            return null;
        }
        if (!this.avecHeure) {
            return new Date(`${this.date}T00:00`).toLocaleDateString('fr-FR', { dateStyle: 'medium' });
        }
        return new Date(`${this.date}T${this.heure}:${this.minute}`).toLocaleString('fr-FR', {
            dateStyle: 'full',
            timeStyle: 'short',
        });
    },

    get titreMois() {
        if (!this.mois) {
            return '';
        }
        const texte = this.mois.toLocaleDateString('fr-FR', this.avecHeure ? { month: 'long', year: 'numeric' } : { month: 'long' });
        return texte.charAt(0).toUpperCase() + texte.slice(1);
    },

    /** Les 42 cases (6 semaines) affichées pour le mois courant. */
    get jours() {
        if (!this.mois) {
            return [];
        }
        const premier = new Date(this.mois.getFullYear(), this.mois.getMonth(), 1);
        const decalage = (premier.getDay() + 6) % 7; // lundi = 0
        const aujourdhui = iso(new Date());

        return Array.from({ length: 42 }, (_, i) => {
            const jour = new Date(premier.getFullYear(), premier.getMonth(), 1 - decalage + i);
            const cle = iso(jour);
            return {
                cle,
                numero: jour.getDate(),
                horsMois: jour.getMonth() !== premier.getMonth(),
                aujourdhui: cle === aujourdhui,
                choisi: cle === this.date,
                desactive: this.min !== null && cle < this.min,
                libelle: jour.toLocaleDateString('fr-FR', { dateStyle: 'full' }),
            };
        });
    },

    ouvrir() {
        this.jourFocus = this.date ?? (this.min && this.min > iso(new Date()) ? this.min : iso(new Date()));
        this.mois = debutDuMois(this.jourFocus);
        this.ouvert = true;
        this.placer();
        this.$nextTick(() => this.focaliserJour());
    },

    fermer(rendreLeFocus = true) {
        this.ouvert = false;
        if (rendreLeFocus) {
            this.$refs.bouton.focus();
        }
    },

    choisirJour(jour) {
        if (jour.desactive) {
            return;
        }
        this.date = jour.cle;
        this.jourFocus = jour.cle;
        this.ecrireValeur();
        if (!this.avecHeure) {
            this.fermer();
        }
    },

    changerMois(pas) {
        this.mois = new Date(this.mois.getFullYear(), this.mois.getMonth() + pas, 1);
    },

    /** Déplace le focus de `nbJours` jours, en changeant de mois si besoin. */
    deplacerFocus(nbJours) {
        const [a, m, j] = this.jourFocus.split('-').map(Number);
        const cible = new Date(a, m - 1, j + nbJours);
        this.jourFocus = iso(cible);
        this.mois = debutDuMois(this.jourFocus);
        this.$nextTick(() => this.focaliserJour());
    },

    focaliserJour() {
        this.$refs.grille?.querySelector(`[data-jour="${this.jourFocus}"]`)?.focus();
    },

    toucheGrille(evenement) {
        const [a, m, j] = this.jourFocus.split('-').map(Number);
        const jourSemaine = (new Date(a, m - 1, j).getDay() + 6) % 7;
        const pas = {
            ArrowLeft: -1,
            ArrowRight: 1,
            ArrowUp: -7,
            ArrowDown: 7,
            Home: -jourSemaine,
            End: 6 - jourSemaine,
        }[evenement.key];

        if (pas !== undefined) {
            evenement.preventDefault();
            this.deplacerFocus(pas);
        } else if (evenement.key === 'PageUp' || evenement.key === 'PageDown') {
            evenement.preventDefault();
            const cible = new Date(a, m - 1 + (evenement.key === 'PageUp' ? -1 : 1), 1);
            const dernierJour = new Date(cible.getFullYear(), cible.getMonth() + 1, 0).getDate();
            cible.setDate(Math.min(j, dernierJour));
            this.jourFocus = iso(cible);
            this.mois = debutDuMois(this.jourFocus);
            this.$nextTick(() => this.focaliserJour());
        }
    },

    placer() {
        const bouton = this.$refs.bouton.getBoundingClientRect();
        const hauteur = this.avecHeure ? 430 : 350;
        const largeur = 320;
        const placeDessous = window.innerHeight - bouton.bottom;
        const versLeHaut = placeDessous < hauteur + 8 && bouton.top > placeDessous;

        this.position = {
            top: Math.max(8, versLeHaut ? bouton.top - hauteur - 4 : Math.min(bouton.bottom + 4, window.innerHeight - hauteur - 8)),
            left: Math.max(8, Math.min(bouton.left, window.innerWidth - largeur - 8)),
        };
    },
});

/** Date locale au format AAAA-MM-JJ (sans passer par l'UTC de toISOString). */
function iso(date) {
    const mois = String(date.getMonth() + 1).padStart(2, '0');
    const jour = String(date.getDate()).padStart(2, '0');
    return `${date.getFullYear()}-${mois}-${jour}`;
}

function debutDuMois(cle) {
    const [a, m] = cle.split('-').map(Number);
    return new Date(a, m - 1, 1);
}
