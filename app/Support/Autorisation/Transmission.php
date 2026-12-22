<?php

namespace App\Support\Autorisation;

use App\Models\Perimetre;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\Models\Permission;

/**
 * Règles communes pour donner ou retirer un droit (MP-001 § 4.3, RB-ADM-003, AUT-011) :
 * - on ne transmet que ce que l'on détient en propre, dans son périmètre et pas au-delà de sa durée ;
 * - un droit reçu par délégation ne se transmet pas (MCD Q3) ;
 * - personne ne change ses propres droits ;
 * - un droit marqué « N » ou « P » (ses propres données) pour le profil du destinataire ne s'accorde pas (MP-001 § 2.3).
 */
final class Transmission
{
    /**
     * @param  string  $droit  permissions.attribuer ou permissions.deleguer
     * @param  list<string>  $permissions
     * @param  list<Cible>  $cibles
     *
     * @throws AuthorizationException
     */
    public static function autoriser(User $auteur, string $droit, User $destinataire, array $permissions, array $cibles, ?CarbonInterface $fin = null): void
    {
        // Relu en base : l'instance reçue peut garder des droits retirés entre-temps.
        $auteur = User::query()->findOrFail($auteur->getKey());

        if ($auteur->is($destinataire)) {
            throw new AuthorizationException('Vous ne pouvez pas changer vos propres droits.');
        }

        if (! Autorisation::detientEnPropre($auteur, $droit)) {
            throw new AuthorizationException('Vous n’avez pas le droit de gérer les permissions.');
        }

        foreach ($permissions as $permission) {
            foreach ($cibles === [] ? [null] : $cibles as $cible) {
                if (! Autorisation::detientEnPropre($auteur, $permission, $cible, $fin)) {
                    throw new AuthorizationException('Vous ne pouvez donner ou retirer que des droits que vous avez vous-même, dans votre périmètre.');
                }
            }
        }
    }

    /**
     * Contrôle le destinataire, la durée et la présence d'un périmètre (MP-001 § 4.3).
     *
     * @param  list<Cible>  $cibles
     *
     * @throws ValidationException
     */
    public static function valider(User $destinataire, array $cibles, CarbonInterface $debut, ?CarbonInterface $fin): void
    {
        self::exiger($destinataire->fresh()->estActif(), 'compte', 'Ce compte n’est pas actif.');
        self::exiger($cibles !== [], 'perimetre', 'Indiquez au moins un périmètre.');
        self::exiger($debut->gte(today()), 'debut', 'La date de début est déjà passée.');
        self::exiger($fin === null || $fin->gt($debut), 'fin', 'La date de fin doit être après le début.');
    }

    /**
     * @param  list<string>  $permissions
     *
     * @throws ValidationException
     */
    public static function validerPourCompte(User $destinataire, array $permissions): void
    {
        $profils = $destinataire->fresh()->roles->pluck('name')
            ->map(fn (string $role): string => in_array($role, MatricePermissions::PROFILS, true) ? $role : 'administrateur_delegue')
            ->all();

        self::validerPourProfils($profils, $permissions);
    }

    /**
     * @param  list<string>  $profils  profils de référence du destinataire
     * @param  list<string>  $permissions
     *
     * @throws ValidationException
     */
    public static function validerPourProfils(array $profils, array $permissions): void
    {
        self::exiger($permissions !== [], 'permissions', 'Choisissez au moins une permission.');

        foreach ($permissions as $permission) {
            self::exiger(MatricePermissions::existe($permission), 'permissions', 'Une des permissions n’existe pas.');
            self::exiger(
                array_any($profils, fn (string $profil): bool => in_array(MatricePermissions::niveau($permission, $profil), ['A', 'C'], true)),
                'permissions',
                '« '.(MatricePermissions::descriptions()[$permission]).' » ne peut pas être accordée à ce profil.',
            );
        }
    }

    /** @throws ValidationException */
    public static function exiger(bool $condition, string $champ, string $message): void
    {
        if (! $condition) {
            throw ValidationException::withMessages([$champ => $message]);
        }
    }

    /** @param  list<string>  $noms  @return list<int> */
    public static function identifiants(array $noms): array
    {
        return Permission::query()->where('guard_name', 'web')->whereIn('name', $noms)->pluck('id')->all();
    }

    /**
     * Enregistre les périmètres d'un droit, sans répéter ceux qui valent déjà.
     *
     * @param  array{role_id: int}|array{permission_id: int}|array{delegation_id: int}  $porteur
     * @param  list<Cible>  $cibles
     */
    public static function ouvrir(User $destinataire, array $porteur, array $cibles, CarbonInterface $debut, ?CarbonInterface $fin, ?string $motif): void
    {
        foreach ($cibles as $cible) {
            $deja = $destinataire->perimetres()->where([...$porteur, ...$cible->attributs()])->get()->contains(
                fn (Perimetre $p): bool => $p->estActif() && $p->debut->lte($debut)
                    && ($p->fin === null || ($fin !== null && $p->fin->toDateString() >= $fin->toDateString())),
            );

            if (! $deja) {
                $destinataire->perimetres()->create([
                    ...$porteur, ...$cible->attributs(),
                    'debut' => $debut->toDateString(), 'fin' => $fin?->toDateString(), 'motif' => $motif,
                ]);
            }
        }
    }

    /** @param  list<Cible>  $cibles  @return list<string> */
    public static function libelles(array $cibles): array
    {
        return array_map(fn (Cible $cible): string => $cible->libelle(), $cibles);
    }
}
