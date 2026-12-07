<?php

namespace Negatief;

use PHPUnit\Framework\Attributes\TestDox;

#[TestDox('PBI 09 - Vrije tijden bekijken')]
class P09VrijeTijdenTest extends NegatiefTestCase
{
    #[TestDox('Unhappy flow 1: Bezette en verlopen tijden → staan niet in de lijst')]
    public function test_bezette_en_verlopen_tijden(): void
    {
        $tandarts = $this->gebruiker('tandarts', 'Sanne Test');
        [$patient, $patientId] = $this->patient('Piet Test');
        $behandeling = $this->behandeling('Controle');

        $this->tijdslot($tandarts->id, '2026-12-08', '09:00');                 // vrij: wel zien
        $bezet = $this->tijdslot($tandarts->id, '2026-12-08', '14:00');        // bezet: niet zien
        $this->afspraak($patientId, $bezet, $behandeling);
        $this->tijdslot($tandarts->id, '2026-12-07', '10:00');                 // vandaag al voorbij: niet zien

        $this->actingAs($patient)
            ->get(route('vrije-tijden.index'))
            ->assertSee('09:00')
            ->assertDontSee('14:00')
            ->assertDontSee('10:00');
    }

    #[TestDox('Unhappy flow 2: Geen vrije tijden → "Er zijn op dit moment geen vrije tijden. Probeer het later opnieuw of bel de praktijk."')]
    public function test_geen_vrije_tijden(): void
    {
        [$patient] = $this->patient('Piet Test');

        $this->actingAs($patient)
            ->get(route('vrije-tijden.index'))
            ->assertSee('Er zijn op dit moment geen vrije tijden. Probeer het later opnieuw of bel de praktijk.');
    }

    #[TestDox('Unhappy flow 3: Ophalen mislukt → "De vrije tijden kunnen op dit moment niet worden geladen. Probeer het later opnieuw."')]
    public function test_databasefout(): void
    {
        [$patient] = $this->patient('Piet Test');
        $this->actingAs($patient);

        $this->zonderTabel('tijdsloten', function () {
            $this->get(route('vrije-tijden.index'))
                ->assertSee('De vrije tijden kunnen op dit moment niet worden geladen. Probeer het later opnieuw.');
        });
    }
}
