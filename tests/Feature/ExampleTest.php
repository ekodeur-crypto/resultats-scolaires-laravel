<?php

namespace Tests\Feature;

use Tests\TestCase;

class ExampleTest extends TestCase
{
    public function test_l_accueil_demande_de_se_connecter(): void
    {
        $this->get('/')->assertRedirect(route('connexion'));
    }
}
