<?php

namespace App\Support\Autorisation;

use App\Enums\TypePerimetre;
use App\Models\Perimetre;
use App\Models\ProfilAdministratif;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

/**
 * Point d'entrée unique des droits (MP-001 § 2.1, décision 0004) : compte actif, permission reçue par un
 * rôle, à titre individuel ou par délégation en cours, et ressource dans le périmètre.
 *
 * `can()`, `@can`, `$this->authorize()` et le middleware `can:` y arrivent tous pour les permissions
 * « module.action » (AppServiceProvider). Tout ce qui n'est pas prévu est refusé (SEC-001).
 */
final class Autorisation
{
    public static function peut(User $compte, string $permission, ?Model $ressource = null): bool
    {
        if ($ressource === null) {
            return self::portees($compte, $permission) !== [];
        }

        return $ressource->exists
            && self::limiter($ressource->newQuery()->whereKey($ressource->getKey()), $compte, $permission)->exists();
    }

    /**
     * Restreint une liste aux lignes que ce compte peut atteindre avec cette permission, dans la requête (SEC-003).
     *
     * @template TModel of Model
     *
     * @param  Builder<TModel>  $requete
     * @return Builder<TModel>
     */
    public static function limiter(Builder $requete, User $compte, string $permission): Builder
    {
        $portees = self::portees($compte, $permission);

        foreach ($portees as $portee) {
            if ($portee->totale()) {
                return $requete;
            }
        }

        return $requete->where(function (Builder $q) use ($portees): void {
            $q->whereRaw('1 = 0');

            foreach ($portees as $portee) {
                $q->orWhere(fn (Builder $sous) => $portee->appliquer($sous));
            }
        });
    }

    /** @return list<Portee> une portée par source de la permission ; vide si le compte ne l'a pas */
    private static function portees(User $compte, string $permission): array
    {
        if (! $compte->estActif()) {
            return [];
        }

        $compte->loadMissing(['roles.permissions', 'permissions', 'delegationsRecues.permissions', 'perimetres']);
        $perimetres = $compte->perimetres->filter(fn (Perimetre $p): bool => $p->estActif());
        $portees = [];

        foreach (self::rolesEnVigueur($compte) as $role) {
            if ($role->permissions->contains('name', $permission)) {
                $portees[] = match ($role->name) {
                    'proviseur' => Portee::etablissement(),
                    'enseignant' => Portee::affectations($compte),
                    'eleve' => Portee::personnelle($compte),
                    'parent' => Portee::enfants($compte),
                    default => self::selonPerimetres($perimetres->where('role_id', $role->id)),
                };
            }
        }

        foreach ($compte->permissions->where('name', $permission) as $directe) {
            $portees[] = self::selonPerimetres($perimetres->where('permission_id', $directe->id));
        }

        foreach ($compte->delegationsRecues as $delegation) {
            // La fin se vérifie au moment du contrôle : aucune tâche planifiée n'est nécessaire (SEC-008).
            if ($delegation->estActive() && $delegation->permissions->contains('name', $permission)) {
                $portees[] = self::selonPerimetres($perimetres->where('delegation_id', $delegation->id));
            }
        }

        return $portees;
    }

    /** Un profil administratif désactivé ne donne plus aucun droit (MP-001 § 4.1). */
    private static function rolesEnVigueur(User $compte): Collection
    {
        $profils = $compte->roles->whereNotIn('name', MatricePermissions::PROFILS);

        if ($profils->isEmpty()) {
            return $compte->roles;
        }

        $coupes = ProfilAdministratif::query()->where('actif', false)->whereIn('role_id', $profils->pluck('id'))->pluck('role_id');

        return $compte->roles->whereNotIn('id', $coupes);
    }

    /** @param  Collection<int, Perimetre>  $perimetres */
    private static function selonPerimetres(Collection $perimetres): Portee
    {
        return $perimetres->contains('type', TypePerimetre::Etablissement)
            ? Portee::etablissement()
            : Portee::perimetres($perimetres);
    }
}
