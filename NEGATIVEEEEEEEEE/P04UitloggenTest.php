<?php

namespace Negatief;

use PHPUnit\Framework\Attributes\TestDox;

#[TestDox('PBI 04 - Uitloggen')]
class P04UitloggenTest extends NegatiefTestCase
{
    #[TestDox('Unhappy flow 1: Na uitloggen een beveiligde pagina openen → naar de inlogpagina')]
    public function test_na_uitloggen_dashboard(): void
    {
        $this->actingAs($this->gebruiker('patient', 'Piet Test'));

        $this->post(route('logout'))->assertRedirect(route('home'));
        $this->get(route('dashboard'))->assertRedirect(route('login'));
    }

    #[TestDox('Unhappy flow 2: Uitloggen via een link van een andere site (geen CSRF-token) → foutcode 419, blijft ingelogd')]
    public function test_zonder_csrf_token(): void
    {
        $this->actingAs($this->gebruiker('patient', 'Piet Test'));

        // In tests staat de CSRF-controle normaal uit; hier zetten we hem aan.
        $this->app['env'] = 'local';

        $this->post(route('logout'))->assertStatus(419);
        $this->assertAuthenticated();
    }

    #[TestDox('Unhappy flow 3: Uitloggen via de adresbalk (GET) → foutcode 405, blijft ingelogd')]
    public function test_uitloggen_met_get(): void
    {
        $this->actingAs($this->gebruiker('patient', 'Piet Test'));

        $this->get('/uitloggen')->assertStatus(405);
        $this->assertAuthenticated();
    }
}
