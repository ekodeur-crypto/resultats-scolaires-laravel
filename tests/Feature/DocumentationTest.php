<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

/** Le guide du backend (docs/api.md) cite tout ce qui existe, et rien d'autre. */
class DocumentationTest extends TestCase
{
    public function test_le_guide_cite_chaque_operation(): void
    {
        $existantes = collect(File::allFiles(app_path('Actions')))
            ->map(fn ($f): string => str_replace(['/', '.php'], ['\\', ''], $f->getRelativePathname()))
            ->reject(fn (string $n): bool => str_starts_with($n, 'Concerns\\') || $n === 'README.md')->sort()->values()->all();
        preg_match_all('/^#### `([\w\\\\]+)`$/m', File::get(base_path('docs/api.md')), $citees);

        $this->assertSame($existantes, collect($citees[1])->sort()->values()->all());
    }

    public function test_le_guide_cite_chaque_route(): void
    {
        $existantes = collect(Route::getRoutes()->getRoutes())->filter(fn ($r): bool => str_starts_with($r->getActionName(), 'App\\') || in_array($r->getName(), ['acces-refuse', 'connexion.compte-desactive', 'enseignant.saisie.index'], true))
            ->map(fn ($r): string => "{$r->methods()[0]} /".ltrim($r->uri(), '/')." {$r->getName()}")->sort()->values()->all();
        preg_match_all('/^\| (GET|POST) \| `(\S+)` \| `(\S+)` \|/m', File::get(base_path('docs/api.md')), $lignes, PREG_SET_ORDER);

        $this->assertSame($existantes, collect($lignes)->map(fn (array $l): string => "{$l[1]} {$l[2]} {$l[3]}")->sort()->values()->all());
    }
}
