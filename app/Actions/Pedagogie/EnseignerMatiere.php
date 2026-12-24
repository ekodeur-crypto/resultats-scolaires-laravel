<?php

namespace App\Actions\Pedagogie;

use App\Actions\Concerns\EnregistreAvecAudit;
use App\Actions\Concerns\ModifieAnnee;
use App\Models\AnneeScolaire;
use App\Models\Matiere;
use App\Models\MatiereEnseignee;
use App\Models\User;
use App\Support\Autorisation\Autorisation;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

/**
 * Associe une matière, pour une année, à une classe, une série ou un niveau (F-PED-004, RB-PED-001).
 * Niveau et série ensemble : la série dans ce niveau seulement.
 */
final class EnseignerMatiere
{
    use EnregistreAvecAudit, ModifieAnnee;

    /** @param  array{classe_annuelle_id?: ?int, niveau_id?: ?int, serie_id?: ?int, bareme_id?: ?int, obligatoire?: bool, ordre_affichage?: ?int}  $donnees */
    public function executer(User $auteur, AnneeScolaire $annee, Matiere $matiere, array $donnees): MatiereEnseignee
    {
        Autorisation::exigerPartout($auteur, 'configuration.configurer_matieres');

        return $this->dansAnnee($annee->id, function (AnneeScolaire $annee) use ($auteur, $matiere, $donnees): MatiereEnseignee {
            $serie = Rule::exists('series', 'id')->where('actif', true);

            $valides = Validator::make($donnees, [
                'classe_annuelle_id' => ['nullable', 'integer', 'required_without_all:niveau_id,serie_id', 'prohibits:niveau_id,serie_id',
                    Rule::exists('classes_annuelles', 'id')->where('annee_scolaire_id', $annee->id)],
                'niveau_id' => ['nullable', 'integer', Rule::exists('niveaux', 'id')->where('actif', true)],
                'serie_id' => ['nullable', 'integer', $serie, ...(filled($donnees['niveau_id'] ?? null)
                    ? [Rule::exists('niveaux_series', 'serie_id')->where('niveau_id', (int) $donnees['niveau_id'])] : [])],
                ...self::reglages(),
            ], [
                'classe_annuelle_id.required_without_all' => 'Choisissez une classe, une série ou un niveau.',
                'classe_annuelle_id.prohibits' => 'Choisissez soit une classe, soit un niveau ou une série.',
                'serie_id.exists' => 'Cette série n’est pas proposée ici.',
            ])->validate();

            if (! Matiere::query()->whereKey($matiere->id)->where('actif', true)->exists()) {
                $this->refuser('matiere', 'Cette matière est désactivée dans le catalogue.');
            }

            $contexte = ['matiere_id' => $matiere->id];

            foreach (['classe_annuelle_id', 'niveau_id', 'serie_id'] as $colonne) {
                $contexte[$colonne] = $valides[$colonne] ?? null;
            }

            if ($annee->matieresEnseignees()->where($contexte)->exists()) {
                $this->refuser('matiere', 'Cette matière est déjà associée ici.');
            }

            $enseignee = new MatiereEnseignee(['annee_scolaire_id' => $annee->id, ...$contexte]);
            $this->enregistrer($auteur, $enseignee, [
                'bareme_id' => $valides['bareme_id'] ?? null,
                'obligatoire' => $valides['obligatoire'] ?? true,
                'ordre_affichage' => $valides['ordre_affichage'] ?? null,
            ], 'configuration.configurer_matieres');

            return $enseignee;
        });
    }

    /** @return array<string, list<mixed>> */
    public static function reglages(): array
    {
        return [
            'bareme_id' => ['nullable', 'integer', Rule::exists('baremes', 'id')->where('actif', true)],
            'obligatoire' => ['sometimes', 'boolean'],
            'ordre_affichage' => ['nullable', 'integer', 'between:1,999'],
        ];
    }
}
