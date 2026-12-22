<?php

namespace Tests\Feature\Interface;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Validation des notes d'une classe (maquette 24, F-NOT-007). */
class ValidationNotesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->connecter('proviseur');
    }

    public function test_confirmation_dialog_shares_the_alpine_scope_of_its_button(): void
    {
        $page = new \DOMDocument;
        @$page->loadHTML('<?xml encoding="utf-8">'.$this->get(route('administration.notes.show', '5e-a'))->assertOk()->getContent());
        $xpath = new \DOMXPath($page);
        $portee = "//*[contains(@x-data, 'valider')]";

        $this->assertSame(1, $xpath->query($portee."//button[contains(., 'Valider les notes')]")->length);
        $this->assertSame(1, $xpath->query($portee."//template[@x-if='valider']")->length);
    }

    public function test_validating_shows_only_the_success_message(): void
    {
        $reponse = $this->followingRedirects()->post(route('administration.notes.valider', '5e-a'));

        $reponse->assertOk()->assertSee('Notes validées');
        $this->assertDoesNotMatchRegularExpression('/^\s*\+\s|\s\+\s*$/m', strip_tags($reponse->getContent()));
    }
}
