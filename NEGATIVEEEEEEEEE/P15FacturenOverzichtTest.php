<?php

namespace Negatief;

use PHPUnit\Framework\Attributes\TestDox;

#[TestDox('PBI 15 - Facturen overzicht')]
class P15FacturenOverzichtTest extends NegatiefTestCase
{
    #[TestDox('Unhappy flow 1: Nog geen facturen → "U heeft nog geen facturen."')]
    public function test_nog_geen_facturen(): void
    {
        [$piet] = $this->patient('Piet Test');

        $this->actingAs($piet)
            ->get(route('facturen.index'))
            ->assertSee('U heeft nog geen facturen.');
    }

    #[TestDox('Unhappy flow 2: Ophalen mislukt → "Uw facturen kunnen op dit moment niet worden geladen. Probeer het later opnieuw."')]
    public function test_databasefout(): void
    {
        [$piet] = $this->patient('Piet Test');
        $this->actingAs($piet);

        $this->zonderTabel('facturen', function () {
            $this->get(route('facturen.index'))
                ->assertSee('Uw facturen kunnen op dit moment niet worden geladen. Probeer het later opnieuw.');
        });
    }

    #[TestDox('Unhappy flow 3: Medewerker opent de pagina (tandarts of assistent) → foutcode 403')]
    public function test_medewerker(): void
    {
        $this->actingAs($this->gebruiker('tandarts', 'Sanne Test'))->get(route('facturen.index'))->assertForbidden();
        $this->actingAs($this->gebruiker('assistent', 'Lotte Test'))->get(route('facturen.index'))->assertForbidden();
    }
}
