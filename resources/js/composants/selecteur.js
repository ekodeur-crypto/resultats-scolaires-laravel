/**
 * Sélecteur (liste déroulante) — logique du composant Blade x-ui.select.
 *
 * Remplace le <select> natif, dont la liste ne peut pas être stylée. Il suit le motif
 * « combobox en lecture seule » des WAI-ARIA Authoring Practices :
 *   - un <button role="combobox"> qui affiche la valeur choisie ;
 *   - une liste role="listbox" d'options role="option" ;
 *   - le focus reste sur le bouton, l'option active est annoncée par aria-activedescendant.
 *
 * Clavier : ↓ ↑ Entrée Espace ouvrent ; ↓ ↑ Début Fin déplacent ; Entrée Espace choisissent ;
 * Échap ferme ; Tab choisit l'option active et passe au champ suivant ; une lettre saute à la
 * première option qui commence par elle (comme le <select> natif, même liste fermée).
 *
 * La liste est en position « fixed », calculée depuis le bouton : elle n'est donc pas coupée
 * par un tableau qui défile horizontalement (overflow-x-auto). Elle s'ouvre vers le haut s'il
 * n'y a pas la place en dessous, et se recale au défilement et au redimensionnement.
 *
 * Valeur : `valeur` est exposée à x-modelable, donc wire:model et x-model fonctionnent
 * directement sur <x-ui.select>.
 *
 * @param {{ options: Array<{valeur: string, libelle: string}>, valeur: ?string, placeholder: string }} config
 */
export default ({ options = [], valeur = null, placeholder = '' }) => ({
    options,
    valeur,
    placeholder,
    ouvert: false,
    actif: -1,
    position: { top: 0, left: 0, width: 0 },
    recherche: '',
    minuterieRecherche: null,

    init() {
        this.recaler = () => this.ouvert && this.placer();
        window.addEventListener('scroll', this.recaler, true);
        window.addEventListener('resize', this.recaler);
    },

    destroy() {
        window.removeEventListener('scroll', this.recaler, true);
        window.removeEventListener('resize', this.recaler);
    },

    /** Libellé de l'option choisie, ou null si aucune. */
    get libelle() {
        return this.options.find((option) => this.estChoisie(option))?.libelle ?? null;
    },

    estChoisie(option) {
        return this.valeur !== null && String(option.valeur) === String(this.valeur);
    },

    ouvrir() {
        if (this.$refs.bouton.disabled) {
            return;
        }
        this.ouvert = true;
        this.actif = Math.max(0, this.options.findIndex((option) => this.estChoisie(option)));
        this.placer();
        this.$nextTick(() => this.montrerActif());
    },

    fermer(rendreLeFocus = true) {
        this.ouvert = false;
        if (rendreLeFocus) {
            this.$refs.bouton.focus();
        }
    },

    basculer() {
        this.ouvert ? this.fermer() : this.ouvrir();
    },

    choisir(index, rendreLeFocus = true) {
        const option = this.options[index];
        if (option) {
            this.valeur = option.valeur;
        }
        this.fermer(rendreLeFocus);
    },

    deplacer(pas) {
        const dernier = this.options.length - 1;
        this.actif = Math.min(dernier, Math.max(0, this.actif + pas));
        this.montrerActif();
    },

    /** Fait défiler la liste pour que l'option active soit visible. */
    montrerActif() {
        this.$refs.liste?.children[this.actif + 1]?.scrollIntoView({ block: 'nearest' });
    },

    /** Saisie au clavier : saute à la première option qui commence par les lettres tapées. */
    chercher(caractere) {
        clearTimeout(this.minuterieRecherche);
        this.recherche += normaliser(caractere);
        this.minuterieRecherche = setTimeout(() => (this.recherche = ''), 500);

        const index = this.options.findIndex((option) => normaliser(option.libelle).startsWith(this.recherche));
        if (index === -1) {
            return;
        }
        if (this.ouvert) {
            this.actif = index;
            this.montrerActif();
        } else {
            this.valeur = this.options[index].valeur;
        }
    },

    touche(evenement) {
        const touche = evenement.key;

        if (!this.ouvert) {
            if (['ArrowDown', 'ArrowUp', 'Enter', ' '].includes(touche)) {
                evenement.preventDefault();
                this.ouvrir();
            } else if (touche.length === 1 && !evenement.ctrlKey && !evenement.metaKey) {
                this.chercher(touche);
            }
            return;
        }

        switch (touche) {
            case 'ArrowDown':
                evenement.preventDefault();
                this.deplacer(1);
                break;
            case 'ArrowUp':
                evenement.preventDefault();
                this.deplacer(-1);
                break;
            case 'Home':
                evenement.preventDefault();
                this.actif = 0;
                this.montrerActif();
                break;
            case 'End':
                evenement.preventDefault();
                this.actif = this.options.length - 1;
                this.montrerActif();
                break;
            case 'Enter':
            case ' ':
                evenement.preventDefault();
                this.choisir(this.actif);
                break;
            case 'Escape':
                evenement.preventDefault();
                evenement.stopPropagation();
                this.fermer();
                break;
            case 'Tab':
                this.choisir(this.actif, false);
                break;
            default:
                if (touche.length === 1 && !evenement.ctrlKey && !evenement.metaKey) {
                    this.chercher(touche);
                }
        }
    },

    /** Place la liste sous le bouton (ou au-dessus, faute de place). */
    placer() {
        const bouton = this.$refs.bouton.getBoundingClientRect();
        const hauteurListe = Math.min(256, this.options.length * 36 + 10);
        const placeDessous = window.innerHeight - bouton.bottom;
        const versLeHaut = placeDessous < hauteurListe + 8 && bouton.top > placeDessous;

        this.position = {
            top: versLeHaut ? bouton.top - hauteurListe - 4 : bouton.bottom + 4,
            left: bouton.left,
            width: bouton.width,
        };
    },
});

/** Minuscules sans accents, pour comparer « É » et « e ». */
function normaliser(texte) {
    return String(texte).normalize('NFD').replace(/[̀-ͯ]/g, '').toLowerCase();
}
