<?php

namespace App\Actions\Pedagogie;

use App\Actions\Concerns\EnregistreAvecAudit;
use App\Actions\Concerns\ModifieAnnee;
use App\Enums\StatutClasse;
use App\Models\AnneeScolaire;
use App\Models\Classe;
use App\Models\ClasseAnnuelle;
use App\Models\User;
use App\Support\Autorisation\Autorisation;
use Illuminate\Support\Facades\Validator;

/** Ouvre une classe du catalogue pour une année, avec son niveau et sa série du moment (F-PED-003, MCD H4). */
final class OuvrirClasse
{
    use EnregistreAvecAudit, ModifieAnnee;

    /** @param  array{libelle?: ?string, effectif_maximum?: ?int}  $donnees  libellé : le nom de la classe par défaut */
    public function executer(User $auteur, AnneeScolaire $annee, Classe $classe, array $donnees = []): ClasseAnnuelle
    {
        Autorisation::exigerPartout($auteur, 'configuration.configurer_classes');

        return $this->dansAnnee($annee->id, function (AnneeScolaire $annee) use ($auteur, $classe, $donnees): ClasseAnnuelle {
            $classe = Classe::query()->findOrFail($classe->id);
            $valides = Validator::make($donnees, ModifierClasseAnnuelle::regles(libelleRequis: false))->validate();

            if (! $classe->actif) {
                $this->refuser('classe', 'Cette classe est désactivée dans le catalogue.');
            }

            if ($annee->classesAnnuelles()->where('classe_id', $classe->id)->exists()) {
                $this->refuser('classe', 'Cette classe existe déjà pour cette année.');
            }

            $ouverte = new ClasseAnnuelle([
                'classe_id' => $classe->id,
                'annee_scolaire_id' => $annee->id,
                'niveau_id' => $classe->niveau_id,
                'serie_id' => $classe->serie_id,
                'statut' => StatutClasse::Ouverte,
            ]);

            $this->enregistrer($auteur, $ouverte, [
                'libelle' => blank($valides['libelle'] ?? null) ? $classe->nom : $valides['libelle'],
                'effectif_maximum' => $valides['effectif_maximum'] ?? null,
            ], 'configuration.configurer_classes');

            return $ouverte;
        });
    }
}
