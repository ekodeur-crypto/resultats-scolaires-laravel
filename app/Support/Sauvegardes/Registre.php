<?php

namespace App\Support\Sauvegardes;

use App\Models\Restauration;
use App\Models\Sauvegarde;
use App\Models\User;
use App\Support\Autorisation\Autorisation;
use Illuminate\Database\Eloquent\Builder;

/** Consultation des sauvegardes et des restaurations (MP-001 § 3.17). */
final class Registre
{
    /** @return Builder<Sauvegarde> la plus récente d'abord */
    public static function sauvegardes(User $lecteur): Builder
    {
        Autorisation::exigerPartout($lecteur, 'sauvegardes.consulter');

        return Sauvegarde::query()->with('auteur')->orderByDesc('id');
    }

    /** @return Builder<Restauration> la plus récente d'abord */
    public static function restaurations(User $lecteur): Builder
    {
        Autorisation::exigerPartout($lecteur, 'sauvegardes.consulter_restaurations');

        return Restauration::query()->with(['auteur', 'sauvegarde', 'copie'])->orderByDesc('id');
    }

    /** Faux tant que le serveur ne confirme pas un emplacement distinct (F-SAU-006, RB-SAU-003). */
    public static function emplacementSepare(): bool
    {
        return (bool) config('sauvegardes.emplacement_separe');
    }
}
