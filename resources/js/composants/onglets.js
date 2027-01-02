/** Activation manuelle : parcourir les onglets ne lance aucune requête. */
export default () => ({
    deplacer(event) {
        const choix = [...this.$root.querySelectorAll('[role="tab"]')];
        const index = choix.indexOf(event.target);
        const cible = {
            ArrowRight: (index + 1) % choix.length,
            ArrowLeft: (index - 1 + choix.length) % choix.length,
            Home: 0,
            End: choix.length - 1,
        }[event.key];
        if (cible === undefined) return;

        event.preventDefault();
        choix.forEach((onglet, i) => {
            onglet.tabIndex = i === cible ? 0 : -1;
        });
        choix[cible].focus();
    },

    quitter(event) {
        if (this.$root.contains(event.relatedTarget)) return;

        this.$root.querySelectorAll('[role="tab"]').forEach(onglet => {
            onglet.tabIndex = onglet.getAttribute('aria-selected') === 'true' ? 0 : -1;
        });
    },
});
