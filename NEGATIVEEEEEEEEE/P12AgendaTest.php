<?php

namespace Negatief;

use PHPUnit\Framework\Attributes\TestDox;

#[TestDox('PBI 12 - Agenda bekijken')]
class P12AgendaTest extends NegatiefTestCase
{
    #[TestDox('Unhappy flow 1: Week zonder beschikbaarheid → "U heeft in deze week geen beschikbaarheid ingesteld."')]
    public function test_week_zonder_beschikbaarheid(): void
    {
        $this->actingAs($this->gebruiker('tandarts', 'Sanne Test'))
            ->get(route('agenda.index'))
            ->assertSee('U heeft in deze week geen beschikbaarheid ingesteld.');
    }

    #[TestDox('Unhappy flow 2: Ongeldige week in het adres → "Deze week bestaat niet. U ziet nu de huidige week."')]
    public function test_ongeldige_week(): void
    {
        $this->actingAs($this->gebruiker('tandarts', 'Sanne Test'))
            ->get(route('agenda.index', ['week' => 'geen-datum']))
            ->assertRedirect(route('agenda.index'))
            ->assertSessionHas('fout', 'Deze week bestaat niet. U ziet nu de huidige week.');
    }

    #[TestDox('Unhappy flow 3: Afspraken van een andere tandarts → niet zichtbaar in mijn agenda')]
    public function test_afspraken_van_andere_tandarts(): void
    {
        $sanne = $this->gebruiker('tandarts', 'Sanne Test');
        $noor = $this->gebruiker('tandarts', 'Noor Test');
        [, $annaId] = $this->patient('Anna Test');
        $this->tijdslot($sanne->id, '2026-12-08', '09:00');
        $this->afspraak($annaId, $this->tijdslot($noor->id, '2026-12-08', '10:00'), $this->behandeling('Controle'));

        $this->actingAs($sanne)
            ->get(route('agenda.index'))
            ->assertSee('09:00')
            ->assertDontSee('Anna Test')
            ->assertDontSee('10:00');
    }
}
