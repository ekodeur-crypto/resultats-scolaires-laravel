/*
 * Point d'entrée JavaScript (chargé par @vite dans layouts/app).
 *
 * Alpine est fourni par Livewire (@livewireScripts) : on n'importe pas Alpine ici, on
 * enregistre seulement nos composants au moment où Livewire le démarre (événement alpine:init).
 * Chaque composant Alpine correspond à un composant Blade de resources/views/components/ui.
 */
import selecteur from './composants/selecteur';
import dateHeure from './composants/date-heure';
import toasts from './composants/toasts';
import panneau from './composants/panneau';
import onglets from './composants/onglets';
import './composants/retour-liste';

document.addEventListener('alpine:init', () => {
    window.Alpine.data('selecteur', selecteur); // x-ui.select
    window.Alpine.data('dateHeure', dateHeure); // x-ui.date-heure
    window.Alpine.data('toasts', toasts); // x-ui.toasts
    window.Alpine.data('panneau', panneau);
    window.Alpine.data('onglets', onglets);
});
