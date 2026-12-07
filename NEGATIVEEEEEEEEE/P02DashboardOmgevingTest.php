<?php

namespace Negatief;

use PHPUnit\Framework\Attributes\TestDox;

#[TestDox('PBI 02 - Dashboard omgeving')]
class P02DashboardOmgevingTest extends NegatiefTestCase
{
    #[TestDox('Unhappy flow 1: Dashboard openen zonder in te loggen → naar de inlogpagina, na inloggen alsnog naar het dashboard')]
    public function test_dashboard_zonder_inloggen(): void
    {
        $this->gebruiker('assistent', 'Lotte Test');

        $this->get(route('dashboard'))->assertRedirect(route('login'));

        $this->post(route('login.store'), ['email' => 'lotte.test@test.nl', 'password' => 'Welkom123'])
            ->assertRedirect(route('dashboard'));
    }
}
