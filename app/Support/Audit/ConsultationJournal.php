<?php

namespace App\Support\Audit;

use App\Enums\EvenementConnexion;
use App\Enums\ResultatOperation;
use App\Models\JournalAudit;
use App\Models\JournalConnexion;
use App\Models\User;
use App\Support\Autorisation\Autorisation;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

/**
 * Lecture des journaux, limitée à ce que le lecteur a le droit de voir (F-AUD-001, F-AUD-003, F-AUD-006, MP-001 § 3.16).
 *
 * Le journal global ne contient ni les changements de permissions ni les traces des notes : chacun a sa propre
 * permission. Ces trois droits demandent tout l'établissement, car une trace n'est rattachée à aucune classe.
 * Un export devra partir des mêmes requêtes (SEC-010).
 */
final class ConsultationJournal
{
    /** Début du nom des opérations soumises à une permission de lecture propre. */
    private const RESERVEES = [
        'audit.consulter_permissions' => ['profils.', 'permissions.'],
        'audit.consulter_notes' => ['notes.'],
    ];

    /** Vrai si ce compte peut lire au moins une partie du journal des opérations. */
    public static function autorise(User $lecteur): bool
    {
        return array_filter(self::droits($lecteur)) !== [];
    }

    /**
     * Opérations visibles, de la plus récente à la plus ancienne. L'appelant pagine.
     *
     * @param  array{auteur?: ?int, module?: ?string, ressource?: ?string, resultat?: ?string, du?: ?string, au?: ?string}  $filtres
     * @return Builder<JournalAudit>
     *
     * @throws AuthorizationException
     */
    public static function operations(User $lecteur, array $filtres = []): Builder
    {
        $droits = self::droits($lecteur);

        if (array_filter($droits) === []) {
            throw new AuthorizationException('Vous n’avez pas accès au journal.');
        }

        $f = self::filtres($filtres, [
            'module' => ['nullable', 'string', 'regex:/^[a-z_]+$/D'],
            'ressource' => ['nullable', 'string', 'max:120'],
            'resultat' => ['nullable', Rule::enum(ResultatOperation::class)],
        ]);

        return self::periode(JournalAudit::query()->with('auteur'), $f)
            ->where(function (Builder $q) use ($lecteur, $droits): void {
                $q->whereRaw('1 = 0');

                if ($droits['audit.consulter_ses_operations']) {
                    $q->orWhere('user_id', $lecteur->id);
                }

                if ($droits['audit.consulter']) {
                    $q->orWhere(function (Builder $global): void {
                        foreach (array_merge(...array_values(self::RESERVEES)) as $debut) {
                            $global->whereNotLike('operation', $debut.'%');
                        }
                    });
                }

                foreach (self::RESERVEES as $permission => $debuts) {
                    foreach ($droits[$permission] ? $debuts : [] as $debut) {
                        $q->orWhereLike('operation', $debut.'%');
                    }
                }
            })
            ->when($f['module'] ?? null, fn (Builder $q, string $module) => $q->whereLike('operation', $module.'.%'))
            ->when($f['ressource'] ?? null, fn (Builder $q, string $ressource) => $q->where('ressource', $ressource))
            ->when($f['resultat'] ?? null, fn (Builder $q, mixed $resultat) => $q->where('resultat', $resultat))
            ->latest('date')->latest('id');
    }

    /**
     * Connexions et événements de sécurité : tous avec le journal global, sinon les siens seulement.
     *
     * @param  array{auteur?: ?int, evenement?: ?string, du?: ?string, au?: ?string}  $filtres
     * @return Builder<JournalConnexion>
     *
     * @throws AuthorizationException
     */
    public static function connexions(User $lecteur, array $filtres = []): Builder
    {
        $droits = self::droits($lecteur);

        if (! $droits['audit.consulter'] && ! $droits['audit.consulter_ses_operations']) {
            throw new AuthorizationException('Vous n’avez pas accès au journal.');
        }

        $f = self::filtres($filtres, ['evenement' => ['nullable', Rule::enum(EvenementConnexion::class)]]);

        return self::periode(JournalConnexion::query()->with('utilisateur'), $f)
            ->when(! $droits['audit.consulter'], fn (Builder $q) => $q->where('user_id', $lecteur->id))
            ->when($f['evenement'] ?? null, fn (Builder $q, mixed $evenement) => $q->where('evenement', $evenement))
            ->latest('date')->latest('id');
    }

    /** @return array<string, bool> */
    private static function droits(User $lecteur): array
    {
        return [
            'audit.consulter_ses_operations' => Autorisation::peut($lecteur, 'audit.consulter_ses_operations'),
            'audit.consulter' => Autorisation::peutPartout($lecteur, 'audit.consulter'),
            'audit.consulter_permissions' => Autorisation::peutPartout($lecteur, 'audit.consulter_permissions'),
            'audit.consulter_notes' => Autorisation::peutPartout($lecteur, 'audit.consulter_notes'),
        ];
    }

    /**
     * @param  array<string, mixed>  $filtres
     * @param  array<string, list<mixed>>  $regles
     * @return array<string, mixed>
     */
    private static function filtres(array $filtres, array $regles): array
    {
        return Validator::make($filtres, [
            'auteur' => ['nullable', 'integer'],
            'du' => ['nullable', 'date_format:Y-m-d'],
            'au' => ['nullable', 'date_format:Y-m-d', ...(filled($filtres['du'] ?? null) ? ['after_or_equal:du'] : [])],
            ...$regles,
        ])->validate();
    }

    /** @param  array<string, mixed>  $f */
    private static function periode(Builder $requete, array $f): Builder
    {
        return $requete
            ->when($f['auteur'] ?? null, fn (Builder $q, mixed $auteur) => $q->where('user_id', $auteur))
            ->when($f['du'] ?? null, fn (Builder $q, string $du) => $q->where('date', '>=', Carbon::parse($du)->startOfDay()))
            ->when($f['au'] ?? null, fn (Builder $q, string $au) => $q->where('date', '<', Carbon::parse($au)->addDay()->startOfDay()));
    }
}
