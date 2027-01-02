/**
 * Toasts : messages d'opération, avec un bouton d'action quand il y a une suite.
 * Les erreurs restent jusqu'à fermeture ; les réussites s'effacent toutes seules.
 */
export default () => ({
    items: [],
    prochainId: 0,

    ajouter(evenement) {
        const brut = evenement.detail ?? evenement;
        const detail = Array.isArray(brut) ? brut[0] : brut;

        if (! detail?.message) {
            return;
        }

        const panneau = document.querySelector('[data-toasts-panneau]');
        if (panneau && panneau !== this.$el) {
            panneau.dispatchEvent(new CustomEvent('message-local', { detail }));
            return;
        }

        const toast = {
            id: ++this.prochainId,
            etat: detail.etat === 'succes' ? 'succes' : 'danger',
            message: detail.message,
            action: detail.action ?? null,
        };

        if (panneau) {
            // Dans la feuille, le dernier refus remplace le précédent, dans le flux.
            this.items = [toast];
            if (toast.etat === 'danger') {
                this.$nextTick(() => this.$el.focus());
            }
        } else {
            this.items = this.items.filter((item) => item.message !== toast.message || item.etat !== toast.etat);
            this.items.push(toast);
        }

        if (toast.etat === 'succes') {
            setTimeout(() => this.retirer(toast.id), 6000);
        }
    },

    retirer(id) {
        this.items = this.items.filter((toast) => toast.id !== id);
    },
});
