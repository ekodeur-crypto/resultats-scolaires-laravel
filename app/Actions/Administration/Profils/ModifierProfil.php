<?php

namespace App\Actions\Administration\Profils;

use App\Models\ProfilAdministratif;
use App\Models\User;
use App\Support\Audit\Journal;
use App\Support\Autorisation\Transmission;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;

/** Change le nom et la description d'un profil, jamais ses droits (F-ADM-003). */
final class ModifierProfil
{
    public function executer(User $auteur, ProfilAdministratif $profil, string $nom, ?string $description): void
    {
        Gate::forUser($auteur)->authorize('profils.modifier');
        $nom = self::nomValide($nom, $profil);

        DB::transaction(function () use ($auteur, $profil, $nom, $description): void {
            $profil->fill(['nom' => $nom, 'description' => $description]);
            $nouvelles = $profil->getDirty();

            if ($nouvelles === []) {
                return;
            }

            $anciennes = Arr::only($profil->getOriginal(), array_keys($nouvelles));
            $profil->save();
            Journal::operation('profils.modifier', "profil:{$profil->id}", $auteur, $anciennes, $nouvelles);
        });
    }

    /** Deux profils ne peuvent pas être confondus, ni avec un profil de référence, même à un accent près. */
    public static function nomValide(string $nom, ?ProfilAdministratif $profil = null): string
    {
        $nom = trim($nom);
        $cle = Str::slug($nom);
        Transmission::exiger($cle !== '' && mb_strlen($nom) <= 120, 'nom', 'Indiquez un nom de 120 caractères au maximum.');

        $pris = ProfilAdministratif::query()->when($profil, fn ($q) => $q->whereKeyNot($profil->id))->pluck('nom')
            ->concat(['Proviseur', 'Administrateur délégué', 'Enseignant', 'Élève', 'Parent'])
            ->contains(fn (string $autre): bool => Str::slug($autre) === $cle);
        Transmission::exiger(! $pris, 'nom', 'Ce nom est déjà celui d’un profil.');

        return $nom;
    }
}
