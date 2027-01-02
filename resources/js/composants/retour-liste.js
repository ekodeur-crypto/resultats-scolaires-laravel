// Les deux liens de la ligne partagent une référence de session, jamais le texte recherché.
function preparerRetour(event) {
    const lien = event.target.closest('tr[data-retour] a[href]');
    if (!lien || event.defaultPrevented) return;

    const reference = lien.closest('tr').dataset.retour;
    const fiche = new URL(lien.href);
    fiche.searchParams.set('retour', reference);
    lien.href = fiche.href;

    // Ne pas modifier l’historique de la liste si la fiche s’ouvre ailleurs.
    if (event.type !== 'click' || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;

    const liste = new URL(location.href);
    liste.searchParams.set('retour', reference);
    history.replaceState(history.state, '', liste);
}

document.addEventListener('click', preparerRetour);
document.addEventListener('auxclick', preparerRetour);
document.addEventListener('contextmenu', preparerRetour);

window.addEventListener('pageshow', (event) => {
    const reference = new URL(location.href).searchParams.get('retour');
    if (!reference) return;

    // Précédent peut réafficher le document en cache sans repasser par Livewire.
    const cible = event.persisted
        ? document.querySelector(`tr[data-retour="${CSS.escape(reference)}"] th a`)
        : document.getElementById(document.querySelector('[data-focus-retour]')?.dataset.focusRetour);
    if (!cible) return;

    cible.focus({ preventScroll: true });
    cible.scrollIntoView({ block: 'nearest', inline: 'nearest' });
});
