# 0017 — Bulletin configurable et calcul de l'école (lot 8)

> **Statut** : acceptée le 24 décembre 2026. Le proviseur doit encore confirmer les points du § 6.

Références : F-DOC-001, F-CFG-005, F-CAL-001 à 005, RB-DOC-001 à 007, REC-019, AUT-003 à 006.
Source : deux bulletins de l'école, 2019-2020 (semestres) et 2020-2021 (trimestres). Le second sert de modèle de départ.

## 1. Principe

Rien du bulletin n'est écrit dans le code : l'école règle sa mise en page dans un éditeur, et un moteur produit les
bulletins à partir de cette mise en page. Un bulletin produit garde la sienne, même si le modèle change (RB-CFG-002).

| Réglable par l'école | Fixé par la plateforme |
|---|---|
| Blocs affichés, ordre, largeur, titres et textes libres | La liste des blocs possibles (`TypeBloc`) |
| Colonnes du tableau, ordre et titres | La liste des colonnes possibles (`ColonneBulletin`) |
| Groupes de matières, mentions et leurs seuils | Le calcul des valeurs |
| Rubriques (retards, absences…) et cases à cocher | |
| Couleur, taille du texte, logo en fond, signataire | Le format A4 |

## 2. Calcul de l'école

1. Moyenne des notes de classe, puis moyenne avec la composition. Les deux poids se règlent (1 et 1 au départ) ; sans poids,
   tous les examens comptent selon leur coefficient, comme avant.
2. Un type d'examen est une « note de classe » ou une « composition » (`NatureExamen`), recopié dans chaque examen.
3. Une matière sans note de classe, ou sans composition, prend la partie qui existe.
4. Deux décimales au départ. Les totaux partent des moyennes exactes : 17,375 × 2 = 34,75 (RB-CAL-008).
5. Coefficient 0 permis : la matière s'affiche avec sa moyenne, sans compter. **RB-PED-003 l'interdisait** ; le bulletin de
   l'école l'utilise (Ewé). Elle ne compte pas non plus dans les « matières sous un seuil » du passage.

Le test `CasDeReferenceTest` refait le bulletin 2020-2021 complet et retrouve ses moyennes, dont 17,53.

## 3. Périodes

Une année se découpe en trois trimestres ou en deux semestres. Le choix ne change plus une fois les périodes créées.

## 4. Données

`suivis_scolaires` (retards, absences, cases cochées, par élève et par période), `modeles_documents.mise_en_page`,
`resultats_matieres.moyenne_classe` et `moyenne_composition`, `resultats_publies.bulletin_id`, `nature` des examens.

## 5. Précisions apportées par le code

- **Publication** : publier une période produit aussi les bulletins si un modèle est enregistré. La famille ne voit ni rang, ni
  décision, ni autre période, ni moyenne annuelle que l'école n'a pas publiés.
- **Rangs** : calculés dans la classe avec les règles des classements. Aucun rang si l'école a réglé un départage, que la
  plateforme ne sait pas appliquer.
- **Matière sans groupe** : affichée en dernier, sans titre. Rien ne disparaît.
- **Mémoire** : 30 bulletins par PDF au maximum, environ 230 Mo. La plateforme demande 256 Mo le temps du PDF.
- **Aperçu** : la même vue que le PDF, avec un élève inventé.

## 6. À confirmer par le proviseur

| # | Point |
|---|---|
| W1 | La méthode de calcul du § 2 et le poids égal des notes de classe et de la composition |
| W2 | Trimestres ou semestres pour l'année en cours |
| W3 | Les seuils des mentions : aucun n'est prérempli |
| W4 | Le modèle 2020-2021 est-il toujours celui de l'école ? |
| W5 | Qui saisit retards, absences et félicitations : pour l'instant le titulaire de la classe ou le proviseur |
