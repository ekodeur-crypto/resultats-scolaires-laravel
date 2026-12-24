<?php

namespace App\Actions\Publication;

use App\Actions\Concerns\ChoisitPublication;
use App\Actions\Concerns\EnregistreAvecAudit;
use App\Actions\Concerns\ProduitDocuments;
use App\Enums\Declencheur;
use App\Enums\EtatPublication;
use App\Enums\PorteeCalcul;
use App\Enums\TypeDocument;
use App\Enums\TypeOperationPublication;
use App\Models\AnneeScolaire;
use App\Models\ClasseAnnuelle;
use App\Models\Examen;
use App\Models\OperationPublication;
use App\Models\Periode;
use App\Models\Publication;
use App\Models\PublicationClasse;
use App\Models\ResultatPublie;
use App\Models\User;
use App\Support\Autorisation\Autorisation;
use App\Support\Bulletins\ContenuBulletin;
use App\Support\Notifications\Diffusion;
use App\Support\Publication\ContenuPublie;
use App\Support\Publication\ControlePublication;
use App\Support\Resultats\SourceCalcul;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * Publie des résultats validés, ou leur nouvelle version après une correction (F-PUB-002, F-PUB-003, F-PUB-005,
 * RB-PUB-001, RB-PUB-002, RB-PUB-004, RB-PUB-008, AUT-003). Une seule classe bloquée, et rien n'est publié.
 */
final class PublierResultats
{
    use ChoisitPublication, EnregistreAvecAudit, ProduitDocuments;

    /**
     * @param  list<int>  $classes
     * @param  array{avec_rang?: bool, avec_decision?: bool, inscriptions?: ?list<int>}  $options
     */
    public function executer(User $auteur, Examen|Periode|AnneeScolaire $source, array $classes, array $options = []): Publication
    {
        Autorisation::exiger($auteur, 'publications.publier');
        $choix = SourceCalcul::de($source);
        $aPrevenir = [];

        $publication = $this->dansAnnee($choix->anneeId, function () use ($auteur, $source, $classes, $options, $choix, &$aPrevenir): Publication {
            // Même verrou que la génération des documents, pris avant toute lecture : deux versions ne reçoivent pas le même numéro (RB-DOC-005).
            ClasseAnnuelle::query()->whereKey($classes)->orderBy('id')->lockForUpdate()->get();
            $controles = $this->controler($auteur, 'publications.publier', $source, $classes, $options);
            $bloquees = $controles->filter(fn (ControlePublication $c): bool => $c->bloquants !== []);

            if ($bloquees->isNotEmpty()) {
                $this->refuser('classes', $bloquees->map(fn (ControlePublication $c): string => "{$c->classe->libelle} : ".implode(' ', $c->bloquants))->implode(' '));
            }

            $publication = Publication::query()->create([
                ...$choix->cle(), 'avec_rang' => $options['avec_rang'] ?? true, 'avec_decision' => $options['avec_decision'] ?? false,
                'publiee_par_id' => $auteur->id, 'publiee_le' => now(),
            ]);

            foreach ($controles as $controle) {
                foreach ($this->publierClasse($auteur, $publication, $controle, isset($options['inscriptions'])) as $evenement => $resultats) {
                    $aPrevenir[$evenement] = [...($aPrevenir[$evenement] ?? []), ...$resultats];
                }
            }

            return $publication;
        });

        foreach ($aPrevenir as $evenement => $resultats) {
            Diffusion::prevenir($auteur, Declencheur::from($evenement), collect($resultats));
        }

        return $publication;
    }

    /** @return array<string, list<ResultatPublie>> qui prévenir, par événement */
    private function publierClasse(User $auteur, Publication $publication, ControlePublication $controle, bool $groupe): array
    {
        $contenus = new ContenuPublie($publication, $controle);
        $classe = new PublicationClasse;
        $this->enregistrer($auteur, $classe, [
            'publication_id' => $publication->id, 'classe_annuelle_id' => $controle->classe->id, 'calcul_id' => $controle->calcul->id,
            'classement_id' => $contenus->classement()?->id, 'groupe' => $groupe, 'statut' => EtatPublication::Publiee,
        ], 'publications.publier');
        OperationPublication::query()->create(['publication_classe_id' => $classe->id, 'type' => TypeOperationPublication::Publiee, 'auteur_id' => $auteur->id, 'date' => now()]);

        // Un relevé porte sur une période ou une année, pas sur un seul examen (F-DOC-002).
        $releves = $publication->portee === PorteeCalcul::Examen ? collect()
            : $this->produire($auteur, TypeDocument::Releve, $controle->calcul, $controle->resultats)->keyBy('inscription_id');
        // Le bulletin suit le modèle de l'école ; tant qu'elle n'en a pas enregistré, la publication se fait sans lui.
        $bulletins = $publication->portee !== PorteeCalcul::Periode || ContenuBulletin::modele() === null ? collect()
            : $this->produire($auteur, TypeDocument::Bulletin, $controle->calcul, $controle->resultats->loadMissing(ContenuBulletin::relations()))->keyBy('inscription_id');
        $anciens = $this->remplacer($publication, $controle);
        $aPrevenir = [];

        foreach ($controle->resultats as $resultat) {
            $publie = ResultatPublie::query()->create([
                'publication_classe_id' => $classe->id, 'inscription_id' => $resultat->inscription_id, 'resultat_id' => $resultat->id,
                'document_id' => $releves->get($resultat->inscription_id)?->id, 'bulletin_id' => $bulletins->get($resultat->inscription_id)?->id, 'contenu' => $contenus->pour($resultat), 'courant' => true,
            ]);
            $ancien = $anciens->get($resultat->inscription_id);

            if ($evenement = $this->evenement($ancien, $publie)) {
                $aPrevenir[$evenement->value][] = $publie;
            }

            if ($publie->contenu['decision'] !== null && $publie->contenu['decision'] != ($ancien?->contenu['decision'] ?? null)) {
                $aPrevenir[Declencheur::DecisionProgression->value][] = $publie;
            }
        }

        return $aPrevenir;
    }

    /** @return Collection<int, ResultatPublie> ce que ces élèves voyaient jusqu'ici, par inscription */
    private function remplacer(Publication $publication, ControlePublication $controle): Collection
    {
        $anciens = ResultatPublie::query()->where('courant', true)->whereIn('inscription_id', $controle->resultats->pluck('inscription_id'))
            ->whereHas('publicationClasse.publication', fn (Builder $q) => $q->where($publication->only(['portee', 'annee_scolaire_id', 'examen_id', 'periode_id'])))
            ->with('publicationClasse')->get();
        $anciens->each(fn (ResultatPublie $r) => $r->update(['courant' => false]));

        return $anciens->keyBy('inscription_id');
    }

    /** Seules les familles concernées sont prévenues (décision 0015, U5). */
    private function evenement(?ResultatPublie $ancien, ResultatPublie $nouveau): ?Declencheur
    {
        return match (true) {
            $ancien === null => Declencheur::PublicationResultat,
            ContenuPublie::resultatChange($ancien->contenu, $nouveau->contenu) => Declencheur::ResultatModifie,
            // Les mêmes résultats, mais ils étaient cachés.
            $ancien->publicationClasse->statut !== EtatPublication::Publiee => Declencheur::PublicationResultat,
            default => null,
        };
    }
}
