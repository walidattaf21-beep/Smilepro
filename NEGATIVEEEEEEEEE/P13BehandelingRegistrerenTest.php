<?php

namespace Negatief;

use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\TestDox;

#[TestDox('PBI 13 - Behandeling registreren')]
class P13BehandelingRegistrerenTest extends NegatiefTestCase
{
    #[TestDox('Unhappy flow 1: Dezelfde behandeling nog een keer → "Deze behandeling is bij deze afspraak al geregistreerd."')]
    public function test_dezelfde_behandeling_nog_een_keer(): void
    {
        $tandarts = $this->gebruiker('tandarts', 'Sanne Test');
        [, $pietId] = $this->patient('Piet Test');
        $behandeling = $this->behandeling('Controle');
        $afspraak = $this->afspraak($pietId, $this->tijdslot($tandarts->id, '2026-12-07', '09:00'), $behandeling);
        $this->uitgevoerd($afspraak, $behandeling);

        $this->actingAs($tandarts)
            ->from(route('uitgevoerde-behandelingen.create', $afspraak))
            ->post(route('uitgevoerde-behandelingen.store'), ['afspraak_id' => $afspraak, 'behandeling_id' => $behandeling])
            ->assertSessionHasErrors(['behandeling_id' => 'Deze behandeling is bij deze afspraak al geregistreerd.']);

        $this->assertSame(1, DB::table('uitgevoerde_behandelingen')->count());
    }

    #[TestDox('Unhappy flow 2: Afspraak is nog niet begonnen → "U kunt een behandeling pas registreren als de afspraak is begonnen."')]
    public function test_afspraak_nog_niet_begonnen(): void
    {
        $tandarts = $this->gebruiker('tandarts', 'Sanne Test');
        [, $pietId] = $this->patient('Piet Test');
        $behandeling = $this->behandeling('Controle');
        $afspraak = $this->afspraak($pietId, $this->tijdslot($tandarts->id, '2026-12-08', '09:00'), $behandeling);
        $this->actingAs($tandarts);

        $this->get(route('uitgevoerde-behandelingen.create', $afspraak))
            ->assertSessionHas('fout', 'U kunt een behandeling pas registreren als de afspraak is begonnen.');

        $this->post(route('uitgevoerde-behandelingen.store'), ['afspraak_id' => $afspraak, 'behandeling_id' => $behandeling])
            ->assertSessionHas('fout', 'U kunt een behandeling pas registreren als de afspraak is begonnen.');

        $this->assertSame(0, DB::table('uitgevoerde_behandelingen')->count());
    }

    #[TestDox('Unhappy flow 3: Afspraak van een andere tandarts of bestaat niet → "Pagina niet gevonden" (404)')]
    public function test_afspraak_van_andere_tandarts(): void
    {
        $sanne = $this->gebruiker('tandarts', 'Sanne Test');
        $noor = $this->gebruiker('tandarts', 'Noor Test');
        [, $pietId] = $this->patient('Piet Test');
        $afspraakVanNoor = $this->afspraak($pietId, $this->tijdslot($noor->id, '2026-12-07', '09:00'), $this->behandeling('Controle'));
        $this->actingAs($sanne);

        $this->get(route('uitgevoerde-behandelingen.create', $afspraakVanNoor))->assertNotFound();
        $this->get(route('uitgevoerde-behandelingen.create', 999))->assertNotFound();
    }
}
