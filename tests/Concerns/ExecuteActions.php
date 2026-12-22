<?php

namespace Tests\Concerns;

use App\Actions\Administration\Droits\AttribuerPermission;
use App\Models\User;
use App\Support\Autorisation\Cible;
use Closure;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Validation\ValidationException;

/** Appels d'Actions par le proviseur, et refus attendus. */
trait ExecuteActions
{
    private User $proviseur;

    /** @param  class-string  $action */
    private function fait(string $action, mixed ...$donnees): mixed
    {
        return app($action)->executer($this->proviseur, ...$donnees);
    }

    private function erreurSur(string $champ, Closure $operation): void
    {
        try {
            $operation();
        } catch (ValidationException $refus) {
            $this->assertArrayHasKey($champ, $refus->errors());

            return;
        }

        $this->fail("L'opération aurait dû être refusée ({$champ}).");
    }

    /** @param  class-string  $action */
    private function interdit(User $auteur, string $action, mixed ...$donnees): void
    {
        $this->assertThrows(fn () => app($action)->executer($auteur->fresh(), ...$donnees), AuthorizationException::class);
    }

    private function delegue(Cible $cible, string ...$permissions): User
    {
        $compte = User::factory()->create()->assignRole('administrateur_delegue');

        foreach ($permissions as $permission) {
            app(AttribuerPermission::class)->executer($this->proviseur, $compte, $permission, [$cible]);
        }

        return $compte->fresh();
    }
}
