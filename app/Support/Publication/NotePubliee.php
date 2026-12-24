<?php

namespace App\Support\Publication;

use App\Enums\EtatPublication;
use App\Models\ParticipationEpreuve;
use App\Models\ResultatPublie;
use Illuminate\Database\Eloquent\Builder;

/** Une note déjà montrée aux familles suit la procédure de correction (RB-PUB-007). */
final class NotePubliee
{
    /** Une publication suspendue compte encore : la famille a pu lire la note. */
    public static function existe(ParticipationEpreuve $presence): bool
    {
        $epreuve = fn (Builder $q) => $q->where('epreuve_id', $presence->epreuveClasse->epreuve_id);

        return ResultatPublie::query()->where(['courant' => true, 'inscription_id' => $presence->participation->inscription_id])
            ->whereRelation('publicationClasse', 'statut', '!=', EtatPublication::Retiree)
            ->whereHas('resultat', fn (Builder $q) => $q->where(fn (Builder $r) => $r
                ->whereHas('matieres.notes', $epreuve)
                // Une année publiée montre aussi les moyennes de ses périodes.
                ->orWhereHas('sources.source.matieres.notes', $epreuve)))
            ->exists();
    }
}
