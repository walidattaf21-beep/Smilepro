<?php

namespace Negatief;

use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\TestDox;

#[TestDox('PBI 16 - Factuur aanmaken')]
class P16FactuurAanmakenTest extends NegatiefTestCase
{
    #[TestDox('Unhappy flow 1: Niets te factureren → "Er zijn geen behandelingen die nog gefactureerd moeten worden."')]
    public function test_niets_te_factureren(): void
    {
        $this->actingAs($this->gebruiker('assistent', 'Lotte Test'))
            ->get(route('facturen.create'))
            ->assertSee('Er zijn geen behandelingen die nog gefactureerd moeten worden.');
    }

    #[TestDox('Unhappy flow 2: Collega heeft de factuur net gemaakt → SQLSTATE 45000 → "Deze patiënt heeft geen behandelingen die nog gefactureerd moeten worden."')]
    public function test_collega_was_eerder(): void
    {
        $tandarts = $this->gebruiker('tandarts', 'Sanne Test');
        [, $pietId] = $this->patient('Piet Test');
        $behandeling = $this->behandeling('Controle');
        $afspraak = $this->afspraak($pietId, $this->tijdslot($tandarts->id, '2026-12-07', '09:00'), $behandeling);
        $this->uitgevoerd($afspraak, $behandeling);
        $this->actingAs($this->gebruiker('assistent', 'Lotte Test'));

        // Eerste keer (de collega): lukt
        $this->post(route('facturen.store'), ['patient_id' => $pietId])->assertSessionHas('succes');

        // Tweede keer: de stored procedure weigert
        $this->post(route('facturen.store'), ['patient_id' => $pietId])
            ->assertRedirect(route('facturen.create'))
            ->assertSessionHas('fout', 'Deze patiënt heeft geen behandelingen die nog gefactureerd moeten worden.');

        $this->assertSame(1, DB::table('facturen')->count());
    }

    #[TestDox('Unhappy flow 3: Factuurnummer bestaat al → UNIQUE + ROLLBACK → "Er werd tegelijk een andere factuur gemaakt. Probeer het nog een keer."')]
    public function test_factuurnummer_bestaat_al(): void
    {
        $tandarts = $this->gebruiker('tandarts', 'Sanne Test');
        [, $pietId] = $this->patient('Piet Test');
        $behandeling = $this->behandeling('Controle');
        $afspraak = $this->afspraak($pietId, $this->tijdslot($tandarts->id, '2026-12-07', '09:00'), $behandeling);
        $this->uitgevoerd($afspraak, $behandeling);

        // Een factuur met het nummer dat de procedure als volgende kiest (F2026-0001),
        // maar met een datum in 2025, zodat de procedure hem niet meetelt.
        $this->factuur('F2026-0001', $pietId, '2025-12-01');
        $this->actingAs($this->gebruiker('assistent', 'Lotte Test'));

        $this->post(route('facturen.store'), ['patient_id' => $pietId])
            ->assertSessionHas('fout', 'Er werd tegelijk een andere factuur gemaakt. Probeer het nog een keer.');

        // ROLLBACK: geen nieuwe factuur en de behandeling staat nog open
        $this->assertSame(1, DB::table('facturen')->count());
        $this->assertNull(DB::table('uitgevoerde_behandelingen')->value('factuur_id'));
    }

    #[TestDox('Unhappy flow 4: Andere rol (tandarts of patiënt) → foutcode 403')]
    public function test_andere_rol(): void
    {
        [$patient] = $this->patient('Piet Test');

        $this->actingAs($this->gebruiker('tandarts', 'Sanne Test'))->get(route('facturen.create'))->assertForbidden();
        $this->actingAs($patient)->get(route('facturen.create'))->assertForbidden();
    }
}
