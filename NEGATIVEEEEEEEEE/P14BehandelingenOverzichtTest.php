<?php

namespace Negatief;

use PHPUnit\Framework\Attributes\TestDox;

#[TestDox('PBI 14 - Behandelingen overzicht')]
class P14BehandelingenOverzichtTest extends NegatiefTestCase
{
    #[TestDox('Unhappy flow 1: Nog niets geregistreerd → "Er zijn nog geen behandelingen geregistreerd."')]
    public function test_nog_niets_geregistreerd(): void
    {
        $this->actingAs($this->gebruiker('assistent', 'Lotte Test'))
            ->get(route('uitgevoerde-behandelingen.index'))
            ->assertSee('Er zijn nog geen behandelingen geregistreerd.');
    }

    #[TestDox('Unhappy flow 2: Ophalen mislukt → "De behandelingen kunnen op dit moment niet worden geladen. Probeer het later opnieuw."')]
    public function test_databasefout(): void
    {
        $this->actingAs($this->gebruiker('assistent', 'Lotte Test'));

        $this->zonderTabel('uitgevoerde_behandelingen', function () {
            $this->get(route('uitgevoerde-behandelingen.index'))
                ->assertSee('De behandelingen kunnen op dit moment niet worden geladen. Probeer het later opnieuw.');
        });
    }

    #[TestDox('Unhappy flow 3: Andere rol (tandarts of patiënt) → foutcode 403')]
    public function test_andere_rol(): void
    {
        [$patient] = $this->patient('Piet Test');

        $this->actingAs($this->gebruiker('tandarts', 'Sanne Test'))->get(route('uitgevoerde-behandelingen.index'))->assertForbidden();
        $this->actingAs($patient)->get(route('uitgevoerde-behandelingen.index'))->assertForbidden();
    }
}
