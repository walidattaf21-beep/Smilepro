<?php

namespace Negatief;

use PHPUnit\Framework\Attributes\TestDox;

#[TestDox('PBI 05 - Dashboard per rol na inloggen')]
class P05DashboardPerRolTest extends NegatiefTestCase
{
    #[TestDox('Unhappy flow 1: Pagina van een andere rol openen → foutcode 403 "U heeft geen toegang tot deze pagina."')]
    public function test_pagina_van_andere_rol(): void
    {
        [$patient] = $this->patient('Piet Test');

        $this->actingAs($patient)
            ->get(route('agenda.index'))
            ->assertForbidden()
            ->assertSee('U heeft geen toegang tot deze pagina.');
    }

    #[TestDox('Unhappy flow 2: Rol nog zonder onderdelen → "Voor uw rol staan nog geen onderdelen klaar."')]
    public function test_rol_zonder_onderdelen(): void
    {
        config(['dashboard.menu.assistent' => []]);

        $this->actingAs($this->gebruiker('assistent', 'Lotte Test'))
            ->get(route('dashboard'))
            ->assertSee('Voor uw rol staan nog geen onderdelen klaar.');
    }
}
