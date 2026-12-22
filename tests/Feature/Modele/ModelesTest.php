<?php

namespace Tests\Feature\Modele;

use App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use ReflectionClass;
use ReflectionMethod;
use ReflectionNamedType;
use Tests\TestCase;

/** Chaque classe du MCD s'enregistre, se relit et a des relations qui correspondent aux tables. */
class ModelesTest extends TestCase
{
    use RefreshDatabase;

    /** @return array<string, array{class-string<Model>}> */
    public static function modeles(): array
    {
        $cas = [];

        foreach (glob(dirname(__DIR__, 3).'/app/Models/*.php') as $fichier) {
            $nom = basename($fichier, '.php');
            $cas[$nom] = ['App\\Models\\'.$nom];
        }

        return $cas;
    }

    /** @param class-string<Model> $classe */
    #[DataProvider('modeles')]
    public function test_un_modele_s_enregistre_et_ses_relations_se_lisent(string $classe): void
    {
        $modele = $classe::factory()->create()->fresh();

        $this->assertNotNull($modele);
        $modele->toArray();

        foreach ((new ReflectionClass($classe))->getMethods(ReflectionMethod::IS_PUBLIC) as $methode) {
            $type = $methode->getReturnType();

            if ($type instanceof ReflectionNamedType && is_subclass_of($type->getName(), Relation::class)
                && $methode->getNumberOfParameters() === 0 && str_starts_with($methode->getFileName(), app_path())) {
                $modele->{$methode->getName()}()->get();
            }
        }
    }

    /** @param class-string<Model> $classe */
    #[DataProvider('modeles')]
    public function test_un_modele_ne_se_supprime_pas(string $classe): void
    {
        $modele = $classe::factory()->create();

        $this->assertThrows(fn () => $modele->delete(), \LogicException::class);
        $this->assertModelExists($modele);
    }

    public function test_le_mot_de_passe_n_est_jamais_expose(): void
    {
        $this->assertArrayNotHasKey('password', Models\User::factory()->create()->toArray());
    }
}
