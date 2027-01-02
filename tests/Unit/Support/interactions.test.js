import assert from 'node:assert/strict';
import test from 'node:test';
import onglets from '../../../resources/js/composants/onglets.js';
import panneau from '../../../resources/js/composants/panneau.js';
import selecteur from '../../../resources/js/composants/selecteur.js';
import toasts from '../../../resources/js/composants/toasts.js';

test('Les flèches bouclent sans sélection et Tab ramène à l’onglet actif', () => {
    let focus = 0;
    const boutons = [0, 1, 2].map(i => ({
        focus: () => { focus = i; },
        getAttribute: nom => String(nom === 'aria-selected' && i === 0),
    }));
    const groupe = onglets();
    groupe.$root = { querySelectorAll: () => boutons, contains: cible => boutons.includes(cible) };
    for (const [key, attendu] of [['ArrowLeft', 2], ['ArrowRight', 0], ['End', 2], ['Home', 0], ['ArrowRight', 1]]) {
        groupe.deplacer({ key, target: boutons[focus], preventDefault() {} });
        assert.equal(focus, attendu);
        assert.deepEqual(boutons.filter(b => b.tabIndex === 0), [boutons[attendu]]);
    }
    groupe.quitter({ relatedTarget: null });
    assert.deepEqual(boutons.map(b => b.tabIndex), [0, -1, -1]);
});

test('Échap ne reste pas capturé par un sélecteur déjà fermé', () => {
    const liste = selecteur({});
    let interceptions = 0;
    liste.$refs = { bouton: { focus() {} } };
    liste.ouvert = true;
    const touche = { key: 'Escape', preventDefault() {}, stopPropagation: () => interceptions++ };
    liste.touche(touche);
    liste.touche(touche);
    assert.equal(liste.ouvert, false);
    assert.equal(interceptions, 1);
});

test('La fermeture indirecte protège seulement les valeurs modifiées du panneau', () => {
    const feuille = panneau();
    let ferme = false;
    const annuler = () => { ferme = true; };
    const valeurs = { nom: 'Avant', niveau: '1', recherche: '' };
    const champs = ['nom', 'niveau'].map(nom => ({
        getAttributeNames: () => [nom === 'nom' ? 'wire:model' : 'wire:model.live'],
        getAttribute: () => nom,
    }));
    const champ = { focus() {} };
    feuille.$refs = { contenu: { querySelectorAll: () => champs, contains: cible => cible === champ }, continuer: champ };
    feuille.$wire = { $get: nom => valeurs[nom] };
    feuille.$nextTick = fn => fn();
    globalThis.document = { activeElement: champ };
    feuille.ouvrirEtape();
    valeurs.niveau = '2';
    feuille.fermer(annuler);
    assert.equal(feuille.confirmation, true);
    feuille.fermer(annuler);
    assert.equal(feuille.confirmation, false);
    assert.equal(ferme, false);
    assert.equal(valeurs.niveau, '2');
    valeurs.niveau = '1';
    valeurs.recherche = 'Autre filtre';
    feuille.fermer(annuler);
    assert.equal(ferme, true);
    delete globalThis.document;
});

test('Un refus dans le panneau reste local et ne se répète pas', () => {
    const pile = toasts();
    const locale = toasts();
    locale.$el = new EventTarget();
    locale.$nextTick = fn => fn();
    let focus = false;
    locale.$el.focus = () => { focus = true; };
    locale.$el.addEventListener('message-local', event => locale.ajouter(event));
    globalThis.document = { querySelector: () => locale.$el };
    const refus = { message: 'Date invalide', etat: 'danger' };
    pile.ajouter(refus);
    pile.ajouter(refus);
    assert.equal(pile.items.length, 0);
    assert.equal(locale.items.length, 1);
    assert.equal(locale.items[0].message, refus.message);
    assert.equal(focus, true);
    delete globalThis.document;
});

test('La fiche et le bouton Précédent partagent la référence, sans perturber un nouvel onglet', async t => {
    const handlers = {};
    const ecouter = (nom, fonction) => { handlers[nom] = fonction; };
    const reference = 'abcdefghij0123456789-2';
    const lien = {
        href: 'https://exemple.test/eleves/42',
        closest: () => ({ dataset: { retour: reference } }),
    };
    const clic = { target: { closest: () => lien }, type: 'click' };
    const liste = 'https://exemple.test/eleves?page=2';
    const localisation = { href: liste };
    const historique = { replaceState: (_, __, url) => { localisation.href = url.href; } };
    let focus = false;
    const cible = { focus: () => { focus = true; }, scrollIntoView() {} };
    const doc = {
        addEventListener: ecouter,
        querySelector: () => ({ dataset: { focusRetour: 'eleve-42' } }),
        getElementById: id => id === 'eleve-42' ? cible : null,
    };
    Object.assign(globalThis, { document: doc, window: { addEventListener: ecouter }, history: historique, location: localisation });
    t.after(() => {
        for (const cle of ['document', 'window', 'history', 'location']) delete globalThis[cle];
    });
    await import('../../../resources/js/composants/retour-liste.js');

    handlers.click({ ...clic, ctrlKey: true });
    assert.equal(localisation.href, liste);
    assert.equal(lien.href, `https://exemple.test/eleves/42?retour=${reference}`);
    handlers.click(clic);
    assert.equal(localisation.href, `${liste}&retour=${reference}`);
    handlers.pageshow({ persisted: false });
    assert.equal(focus, true);
});
