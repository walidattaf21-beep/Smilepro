<?php

namespace Negatief;

use PHPUnit\Framework\Attributes\TestDox;

#[TestDox('PBI 08 - Patiënten overzicht')]
class P08PatientenOverzichtTest extends NegatiefTestCase
{
    #[TestDox('Unhappy flow 1: Niets gevonden → "Er is geen patiënt gevonden met "xyz" in de naam of als patiëntnummer."')]
    public function test_niets_gevonden(): void
    {
        $this->patient('Piet Test');

        $this->actingAs($this->gebruiker('assistent', 'Lotte Test'))
            ->get(route('patienten.index', ['zoek' => 'xyz']))
            ->assertSee('Er is geen patiënt gevonden met "xyz" in de naam of als patiëntnummer.')
            ->assertDontSee('Piet Test');
    }

    #[TestDox('Unhappy flow 2: Nog geen patiënten → "Er zijn nog geen patiënten geregistreerd."')]
    public function test_nog_geen_patienten(): void
    {
        $this->actingAs($this->gebruiker('assistent', 'Lotte Test'))
            ->get(route('patienten.index'))
            ->assertSee('Er zijn nog geen patiënten geregistreerd.')
            ->assertDontSee('<table', false);
    }

    #[TestDox('Unhappy flow 3: Ophalen mislukt → "De patiënten kunnen op dit moment niet worden geladen. Probeer het later opnieuw."')]
    public function test_databasefout(): void
    {
        $this->actingAs($this->gebruiker('assistent', 'Lotte Test'));

        $this->zonderTabel('patienten', function () {
            $this->get(route('patienten.index'))
                ->assertSee('De patiënten kunnen op dit moment niet worden geladen. Probeer het later opnieuw.');
        });
    }

    #[TestDox('Unhappy flow 4: Patiënt opent het overzicht → foutcode 403, geen gegevens van andere patiënten')]
    public function test_patient_opent_overzicht(): void
    {
        $this->patient('Anna Test');
        [$piet] = $this->patient('Piet Test');

        $this->actingAs($piet)
            ->get(route('patienten.index'))
            ->assertForbidden()
            ->assertDontSee('Anna Test');
    }
}
