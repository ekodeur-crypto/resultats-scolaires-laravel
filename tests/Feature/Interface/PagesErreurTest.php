<?php

namespace Tests\Feature\Interface;

use Illuminate\Support\Facades\Route;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/** Pages d'erreur : en français, avec une sortie, sans détail technique (règles § 6). */
class PagesErreurTest extends TestCase
{
    #[DataProvider('erreurs')]
    public function test_error_page_is_in_french_and_leads_back_home(int $code, string $titre): void
    {
        Route::get('/essai-erreur', fn () => abort($code, 'Detail technique'));

        $this->get('/essai-erreur')
            ->assertStatus($code)
            ->assertSee($titre)
            ->assertSee(route('espaces'))
            ->assertDontSee('Detail technique');
    }

    /** @return iterable<string, array{int, string}> */
    public static function erreurs(): iterable
    {
        yield '403' => [403, 'Accès non autorisé'];
        yield '404' => [404, 'Page introuvable'];
        yield '419' => [419, 'Session expirée'];
        yield '500' => [500, 'Un problème est survenu'];
    }

    public function test_unknown_address_shows_the_french_page(): void
    {
        $this->get('/adresse-inconnue')->assertNotFound()->assertSee('Page introuvable');
    }

    public function test_exception_shows_no_technical_detail_outside_debug(): void
    {
        config(['app.debug' => false]);
        Route::get('/essai-exception', fn () => throw new \RuntimeException('SQLSTATE secret'));

        $this->get('/essai-exception')->assertServerError()->assertSee('Un problème est survenu')->assertDontSee('SQLSTATE');
    }
}
