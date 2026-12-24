<?php

namespace App\Console\Commands;

use App\Enums\EtatSauvegarde;
use App\Enums\OperationCritique;
use App\Enums\OrigineSauvegarde;
use App\Enums\ResultatOperation;
use App\Models\Restauration;
use App\Models\Sauvegarde;
use App\Support\Audit\Journal;
use App\Support\Sauvegardes\Fabrique;
use App\Support\Sauvegardes\Remplacement;
use App\Support\Sauvegardes\Restaurateur;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Throwable;

/**
 * Restauration par le responsable technique, quand la plateforme ne s'ouvre plus (MP-001 § 9, docs/restauration.md).
 * Un fichier se reconnaît à son contenu, pas à son nom. Celui que le registre ne connaît pas vient d'un autre serveur :
 * il remplace tout, registres compris.
 */
#[Signature('sauvegardes:restaurer {fichier : Nom d’une sauvegarde du registre, ou chemin d’un fichier}')]
#[Description('Restaure une sauvegarde depuis le serveur')]
class RestaurerDepuisServeur extends Command
{
    public function handle(): int
    {
        $fichier = (string) $this->argument('fichier');
        $existe = is_file($fichier);
        $connue = Sauvegarde::query()->whereNotNull('fichier')
            ->where($existe ? ['empreinte' => hash_file('sha256', $fichier)] : ['fichier' => basename($fichier)])->first();

        if ($connue === null && ! $existe) {
            $this->error('Aucune sauvegarde ni aucun fichier à ce nom.');

            return self::FAILURE;
        }

        $this->warn($connue === null
            ? 'Ce fichier n’est pas au registre : TOUTES les données de cette plateforme seront remplacées, journaux compris.'
            : "Tout ce qui a été saisi depuis le {$connue->date->format('d/m/Y à H:i')} sera perdu.");
        $motif = trim((string) $this->ask('Motif de la restauration'));

        if ($motif === '' || ! $this->confirm('Continuer ?')) {
            $this->info('Rien n’a changé.');

            return self::FAILURE;
        }

        $erreur = $connue === null ? $this->remplacerTout($fichier, $motif) : $this->restaurer($connue, $existe ? $fichier : null, $motif);

        if ($erreur !== null) {
            $this->error("La restauration n’a pas eu lieu, les données n’ont pas changé. {$erreur}");

            return self::FAILURE;
        }

        $this->info('Restauration terminée. Tout le monde doit se reconnecter.');

        return self::SUCCESS;
    }

    /**
     * @param  ?string  $copie  même contenu que la sauvegarde ; sert si le fichier d'origine n'est plus utilisable
     * @return ?string raison de l'échec
     */
    private function restaurer(Sauvegarde $connue, ?string $copie, string $motif): ?string
    {
        if ($copie !== null && ! ($connue->utilisable() && Fabrique::controler($connue))) {
            try {
                Fabrique::remettre($connue, $copie);
            } catch (Throwable $erreur) {
                report($erreur);

                return Fabrique::raison($erreur);
            }
        }

        return Restaurateur::executer($connue, null, $motif)->erreur;
    }

    /** @return ?string raison de l'échec */
    private function remplacerTout(string $fichier, string $motif): ?string
    {
        $copie = Fabrique::creer(OrigineSauvegarde::AvantOperation, null, OperationCritique::Restauration);

        if (! $copie->utilisable()) {
            return "La copie de sécurité a échoué : {$copie->erreur}";
        }

        try {
            Remplacement::executer($fichier, toutRemplacer: true);
        } catch (Throwable $erreur) {
            report($erreur);

            return Fabrique::raison($erreur);
        }

        // Le registre vient d'être remplacé : on y remet la copie de sécurité et le fichier utilisé.
        $copie = Sauvegarde::query()->create([...$copie->only($copie->getFillable()), 'auteur_id' => null]);
        $utilisee = Sauvegarde::query()->firstWhere('empreinte', hash_file('sha256', $fichier)) ?? Sauvegarde::query()->create([
            'date' => now(), 'origine' => OrigineSauvegarde::Manuelle, 'taille' => filesize($fichier), 'empreinte' => hash_file('sha256', $fichier),
            'etat' => EtatSauvegarde::Reussie, 'controlee_le' => now(), 'retiree_le' => now(),
        ]);
        Restauration::query()->create(['sauvegarde_id' => $utilisee->id, 'copie_id' => $copie->id, 'date' => now(), 'motif' => $motif, 'resultat' => ResultatOperation::Reussi]);
        Journal::operation('sauvegardes.restaurer', "sauvegarde:{$utilisee->id}", null, nouvelle: ['fichier' => basename($fichier)], motif: $motif);

        return null;
    }
}
