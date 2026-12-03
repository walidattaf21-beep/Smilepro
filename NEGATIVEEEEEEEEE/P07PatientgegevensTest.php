<?php

namespace Negatief;

use PHPUnit\Framework\Attributes\TestDox;

#[TestDox('PBI 07 - Patiëntgegevens inzien')]
class P07PatientgegevensTest extends NegatiefTestCase
{
    #[TestDox('Unhappy flow 1: Patiënt zonder afspraken → "Er zijn nog geen behandelingen bij deze patiënt geregistreerd." en "Deze patiënt heeft nog geen afspraken."')]
    public function test_patient_zonder_afspraken(): void
    {
        [, $patientId] = $this->patient('Piet Test');

        $this->actingAs($this->gebruiker('tandarts', 'Sanne Test'))
            ->get(route('patienten.show', $patientId))
            ->assertOk()
            ->assertSee('Er zijn nog geen behandelingen bij deze patiënt geregistreerd.')
            ->assertSee('Deze patiënt heeft nog geen afspraken.');
    }

    #[TestDox('Unhappy flow 2: Patiënt bestaat niet → "Pagina niet gevonden" (404)')]
    public function test_patient_bestaat_niet(): void
    {
        $this->actingAs($this->gebruiker('tandarts', 'Sanne Test'))
            ->get(route('patienten.show', 999))
            ->assertNotFound();
    }

    #[TestDox('Unhappy flow 3: Ophalen mislukt → terug naar het overzicht met "De gegevens van deze patiënt kunnen op dit moment niet worden geladen. Probeer het later opnieuw."')]
    public function test_databasefout(): void
    {
        [, $patientId] = $this->patient('Piet Test');
        $this->actingAs($this->gebruiker('assistent', 'Lotte Test'));

        $this->zonderTabel('afspraken', function () use ($patientId) {
            $this->get(route('patienten.show', $patientId))
                ->assertRedirect(route('patienten.index'))
                ->assertSessionHas('fout', 'De gegevens van deze patiënt kunnen op dit moment niet worden geladen. Probeer het later opnieuw.');
        });
    }

    #[TestDox('Unhappy flow 4: Patiënt bekijkt gegevens van een ander → foutcode 403')]
    public function test_patient_bekijkt_ander(): void
    {
        [, $andereId] = $this->patient('Anna Test');
        [$piet] = $this->patient('Piet Test');

        $this->actingAs($piet)
            ->get(route('patienten.show', $andereId))
            ->assertForbidden()
            ->assertDontSee('Anna Test');
    }
}
