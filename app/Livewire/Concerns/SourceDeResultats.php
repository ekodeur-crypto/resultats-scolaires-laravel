<?php

namespace App\Livewire\Concerns;

use App\Actions\Configuration\ModifierIdentite;
use App\Models\AnneeScolaire;
use App\Models\ClasseAnnuelle;
use App\Models\Etablissement;
use App\Models\Examen;
use App\Models\Periode;
use App\Support\Autorisation\Autorisation;
use Illuminate\Database\Eloquent\Collection;

/** Choix de ce qui est calculé ou publié : un trimestre, un examen ou l'année, et les classes du périmètre. */
trait SourceDeResultats
{
    use AnneeDeTravail;

    public string $source = '';

    public string $nomEtablissement = '';

    /** Les documents portent le nom de l'école : sans lui, rien ne se publie (RB-DOC-003). */
    public function enregistrerIdentite(ModifierIdentite $modifier): void
    {
        $this->authorize('configuration.modifier_identite');
        $this->executerOperation(fn () => $modifier->executer(auth()->user(), ['nom' => $this->nomEtablissement]));
        session()->flash('statut', 'Établissement enregistré.');
    }

    private function sansIdentite(): bool
    {
        return ! Etablissement::query()->exists();
    }

    /** @return array<string, string> « periode:3 » => libellé */
    private function sources(): array
    {
        $annee = $this->anneeDeTravail();

        if ($annee === null) {
            return [];
        }

        $sources = [];

        foreach (Periode::query()->where('annee_scolaire_id', $annee->id)->orderBy('numero')->get() as $periode) {
            $sources["periode:{$periode->id}"] = $periode->libelle;
        }

        foreach (Examen::query()->where('annee_scolaire_id', $annee->id)->where('statut', '!=', 'annule')->orderBy('date_debut')->get() as $examen) {
            $sources["examen:{$examen->id}"] = 'Examen : '.$examen->intitule;
        }

        $sources["annee:{$annee->id}"] = 'Année '.$annee->intitule;

        return $sources;
    }

    /** La valeur vient du navigateur : seules celles proposées sont lues (SEC-003). */
    private function sourceChoisie(): Examen|Periode|AnneeScolaire|null
    {
        $sources = $this->sources();


        if (! isset($sources[$this->source])) {
            $this->source = (string) array_key_first($sources);
        }

        if ($this->source === '') {
            return null;
        }

        [$type, $id] = explode(':', $this->source);
        $modele = match ($type) {
            'periode' => Periode::class,
            'examen' => Examen::class,
            default => AnneeScolaire::class,
        };

        return $modele::query()->find((int) $id);
    }

    /** @return Collection<int, ClasseAnnuelle> */
    private function classesPermises(string $permission): Collection
    {
        return Autorisation::limiter(ClasseAnnuelle::query(), auth()->user(), $permission)
            ->where('annee_scolaire_id', $this->anneeDeTravail()?->id)->orderBy('libelle')->get();
    }

    /** Affichage d'une moyenne, sans jamais passer par un float. */
    private static function moyenne(?string $valeur): string
    {
        if ($valeur === null) {
            return '—';
        }

        [$entier, $decimales] = array_pad(explode('.', $valeur, 2), 2, '');

        return $entier.','.str_pad(rtrim($decimales, '0'), 2, '0');
    }
}
