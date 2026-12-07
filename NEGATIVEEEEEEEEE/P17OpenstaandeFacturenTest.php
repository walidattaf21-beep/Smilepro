<?php

namespace Negatief;

use PHPUnit\Framework\Attributes\TestDox;

#[TestDox('PBI 17 - Openstaande facturen bekijken')]
class P17OpenstaandeFacturenTest extends NegatiefTestCase
{
    #[TestDox('Unhappy flow 1: Alles betaald → "Er zijn geen openstaande facturen. Alles is betaald."')]
    public function test_alles_betaald(): void
    {
        [, $pietId] = $this->patient('Piet Test');
        $this->factuur('F2026-0001', $pietId, '2026-11-01', 'betaald');

        $this->actingAs($this->gebruiker('assistent', 'Lotte Test'))
            ->get(route('openstaande-facturen.index'))
            ->assertSee('Er zijn geen openstaande facturen. Alles is betaald.')
            ->assertDontSee('F2026-0001');
    }

    #[TestDox('Unhappy flow 2: Ophalen mislukt → "De facturen kunnen op dit moment niet worden geladen. Probeer het later opnieuw."')]
    public function test_databasefout(): void
    {
        $this->actingAs($this->gebruiker('assistent', 'Lotte Test'));

        $this->zonderTabel('facturen', function () {
            $this->get(route('openstaande-facturen.index'))
                ->assertSee('De facturen kunnen op dit moment niet worden geladen. Probeer het later opnieuw.');
        });
    }

    #[TestDox('Unhappy flow 3: Andere rol (tandarts of patiënt) → foutcode 403')]
    public function test_andere_rol(): void
    {
        [$patient] = $this->patient('Piet Test');

        $this->actingAs($this->gebruiker('tandarts', 'Sanne Test'))->get(route('openstaande-facturen.index'))->assertForbidden();
        $this->actingAs($patient)->get(route('openstaande-facturen.index'))->assertForbidden();
    }
}
