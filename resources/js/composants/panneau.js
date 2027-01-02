/** Un seul piège de focus, y compris pendant la confirmation d'abandon. */
export default () => ({
    confirmation: false,
    initial: null,
    dernierChamp: null,

    ouvrirEtape() {
        this.$nextTick(() => {
            if (!this.$refs.contenu) return;
            if (this.initial !== null) {
                this.$refs.contenu.querySelector('input:not([type="hidden"]), button:not([disabled])')?.focus();
            }
            this.initial = this.saisie();
        });
    },

    // Inclut aussi les sélecteurs et calendriers x-modelable, sans copier les
    // autres données de la liste. Comparer au brouillon ouvert, pas au dernier POST.
    saisie() {
        const champs = new Set();
        for (const element of this.$refs.contenu.querySelectorAll('*')) {
            const modele = element.getAttributeNames().find(nom => nom === 'wire:model' || nom.startsWith('wire:model.'));
            if (modele) champs.add(element.getAttribute(modele));
        }

        return JSON.stringify([...champs].sort().map(nom => [nom, this.$wire.$get(nom)]));
    },

    fermer(annuler) {
        if (this.confirmation) {
            this.continuer();
        } else if (this.initial !== null && this.saisie() !== this.initial) {
            this.dernierChamp = document.activeElement;
            this.confirmation = true;
            this.$nextTick(() => this.$refs.continuer.focus());
        } else {
            annuler();
        }
    },

    continuer() {
        this.confirmation = false;
        this.$nextTick(() => {
            const cible = this.$refs.contenu.contains(this.dernierChamp) ? this.dernierChamp : this.$refs.fermer;
            cible?.focus();
        });
    },

    ciblerErreur() {
        const champ = this.$refs.contenu.querySelector('[aria-invalid="true"]');
        if (champ) {
            this.$refs.contenu.querySelector('[data-toasts-panneau]').dispatchEvent(new Event('effacer-message'));
            champ.focus();
        }
    },
});
