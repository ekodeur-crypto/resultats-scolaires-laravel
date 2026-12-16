# 0007 — Contrôles de formulaire maison (Alpine), pas de sélecteurs natifs

- **Date** : 2026-12-16
- **Statut** : acceptée

## Contexte

Les maquettes du canevas dessinent des listes déroulantes, cases à cocher, boutons radio et choix de date aux couleurs de l'établissement. Les contrôles natifs du navigateur (`<select>`, `<input type="datetime-local">`) ne se stylent pas : leur liste et leur calendrier dépendent du navigateur et du système, et diffèrent d'un poste à l'autre. Le porteur du projet ne veut pas de sélecteurs HTML de base.

## Options envisagées

1. **Contrôles natifs stylés au mieux** : accessibles d'office, mais la liste ouverte et le calendrier gardent l'apparence du système.
2. **Bibliothèque JS (Tom Select, Flatpickr…)** : complète, mais une dépendance de plus, son propre CSS à recaler sur nos tokens, et une intégration Livewire à maintenir.
3. **Composants maison** : Blade + Alpine (déjà fourni par Livewire), tokens de DESIGN.md, motifs WAI-ARIA.

## Décision

Option 3. Composants dans `resources/views/components/ui`, logique dans `resources/js/composants/` :
- `x-ui.select` : motif « combobox en lecture seule » (bouton `role="combobox"`, liste `role="listbox"`, `aria-activedescendant`), clavier complet, liste en position fixe pour ne pas être coupée par un tableau qui défile ;
- `x-ui.date-heure` : calendrier (grille au clavier, tabindex mobile) + heure et minutes avec `x-ui.select` ; valeur `AAAA-MM-JJTHH:MM` ;
- `x-ui.checkbox`, `x-ui.radio` : on garde le vrai `<input>` (clavier, lecteurs d'écran, formulaires), seule l'apparence est redessinée (`appearance-none`).

Les deux composants Alpine exposent leur valeur par `x-modelable` : `wire:model` et `x-model` fonctionnent directement dessus. `@livewireScripts` est écrit dans `layouts/app` pour qu'Alpine soit chargé aussi sur les pages Blade sans composant Livewire.

## Conséquences

- Plus de `<select>` ni de `datetime-local` dans les vues : on utilise ces composants (règle de revue).
- L'accessibilité de ces composants est à notre charge : tout changement se vérifie au clavier et au lecteur d'écran.
- Un `<textarea>` reste natif (stylé) : ce n'est pas un sélecteur.
