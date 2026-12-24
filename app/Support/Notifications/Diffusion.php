<?php

namespace App\Support\Notifications;

use App\Enums\Canal;
use App\Enums\Declencheur;
use App\Enums\Destinataire;
use App\Enums\EtatEnvoi;
use App\Enums\ResultatOperation;
use App\Enums\StatutAssociation;
use App\Models\Eleve;
use App\Models\Notification;
use App\Models\ParametreNotification;
use App\Models\ResultatPublie;
use App\Models\User;
use App\Support\Audit\Journal;
use Illuminate\Database\Eloquent\Collection as Modeles;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * Prévient les personnes liées à un élève, selon les réglages de l'école (F-COM-001, F-COM-004, RB-COM-001 à 003, RB-PUB-009).
 * Seul le canal interne existe ; courriel et SMS viendront avec la version 1.1.
 */
final class Diffusion
{
    /**
     * À appeler après l'opération : un échec ici ne l'annule pas (RB-COM-005).
     *
     * @param  Collection<int, ResultatPublie>  $resultats
     */
    public static function prevenir(User $auteur, Declencheur $evenement, Collection $resultats): void
    {
        if ($resultats->isEmpty()) {
            return;
        }

        try {
            DB::transaction(fn () => self::envoyer($evenement, $resultats));
        } catch (Throwable $erreur) {
            report($erreur);
            Journal::operation('notifications.diffuser', "declencheur:{$evenement->value}", $auteur,
                nouvelle: ['resultats_publies' => $resultats->pluck('id')->all()], resultat: ResultatOperation::Echoue);
        }
    }

    /** @param  Collection<int, ResultatPublie>  $resultats */
    private static function envoyer(Declencheur $evenement, Collection $resultats): void
    {
        $destinataires = ParametreNotification::query()->where(['declencheur' => $evenement, 'canal' => Canal::Interne, 'actif' => true])->get()->pluck('destinataire');

        if ($destinataires->isEmpty()) {
            return;
        }

        Modeles::make($resultats)->loadMissing(['inscription.eleve.utilisateur', 'inscription.eleve.associationsParentales.parent.utilisateur']);

        foreach ($resultats as $resultat) {
            $eleve = $resultat->inscription->eleve;

            foreach (self::comptes($eleve, $destinataires) as $compte) {
                Notification::query()->create([
                    'destinataire_id' => $compte->id, 'declencheur' => $evenement, 'eleve_id' => $eleve->id,
                    'publication_classe_id' => $resultat->publication_classe_id, 'canal' => Canal::Interne,
                    ...self::message($evenement, $eleve, $resultat->contenu['source'] ?? ''),
                    'etat' => EtatEnvoi::Envoyee, 'envoyee_le' => now(),
                ]);
            }
        }
    }

    /**
     * @param  Collection<int, Destinataire>  $destinataires
     * @return Collection<int, User>
     */
    private static function comptes(Eleve $eleve, Collection $destinataires): Collection
    {
        $comptes = collect();

        if ($destinataires->contains(Destinataire::Eleve)) {
            $comptes->push($eleve->utilisateur);
        }

        if ($destinataires->contains(Destinataire::Parent)) {
            $comptes->push(...$eleve->associationsParentales->where('statut', StatutAssociation::Active)->pluck('parent.utilisateur'));
        }

        return $comptes->filter(fn (?User $c): bool => $c?->estActif() === true)->unique('id')->values();
    }

    /** @return array{titre: string, texte: string} jamais de note, de moyenne, de rang ni de décision (RB-COM-003) */
    private static function message(Declencheur $evenement, Eleve $eleve, string $source): array
    {
        [$titre, $suite] = match ($evenement) {
            Declencheur::ResultatModifie => ['Résultats mis à jour', 'une nouvelle version des résultats est disponible.'],
            Declencheur::ResultatSuspendu => ['Résultats retirés de la consultation', 'les résultats ne sont plus visibles pour le moment.'],
            Declencheur::DecisionProgression => ['Décision de fin d’année', 'la décision est disponible.'],
            default => ['Résultats publiés', 'les résultats sont disponibles.'],
        };

        return ['titre' => $titre, 'texte' => mb_strimwidth("{$eleve->prenoms}, {$source} : {$suite}", 0, 255, '…')];
    }
}
