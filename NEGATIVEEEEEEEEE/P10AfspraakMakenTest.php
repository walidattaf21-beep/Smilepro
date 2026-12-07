<?php

namespace Negatief;

use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\TestDox;

#[TestDox('PBI 10 - Afspraak maken')]
class P10AfspraakMakenTest extends NegatiefTestCase
{
    #[TestDox('Unhappy flow 1: Tijdslot is intussen bezet → "Dit tijdstip is net door iemand anders gekozen. Kies een ander moment."')]
    public function test_tijdslot_bezet(): void
    {
        $tandarts = $this->gebruiker('tandarts', 'Sanne Test');
        [, $annaId] = $this->patient('Anna Test');
        [$piet] = $this->patient('Piet Test');
        $behandeling = $this->behandeling('Controle');
        $tijdslot = $this->tijdslot($tandarts->id, '2026-12-08', '09:00');
        $this->afspraak($annaId, $tijdslot, $behandeling);

        $this->actingAs($piet)
            ->post(route('afspraken.store'), ['tijdslot_id' => $tijdslot, 'behandeling_id' => $behandeling])
            ->assertRedirect(route('vrije-tijden.index'))
            ->assertSessionHas('fout', 'Dit tijdstip is net door iemand anders gekozen. Kies een ander moment.');

        $this->assertSame(1, DB::table('afspraken')->where('tijdslot_id', $tijdslot)->count());
    }

    #[TestDox('Unhappy flow 2: Al een afspraak op hetzelfde moment → "U heeft op dit moment al een afspraak. Kies een ander moment."')]
    public function test_al_afspraak_op_zelfde_moment(): void
    {
        $sanne = $this->gebruiker('tandarts', 'Sanne Test');
        $noor = $this->gebruiker('tandarts', 'Noor Test');
        [$piet, $pietId] = $this->patient('Piet Test');
        $behandeling = $this->behandeling('Controle');
        $this->afspraak($pietId, $this->tijdslot($sanne->id, '2026-12-08', '09:00'), $behandeling);
        $bijNoor = $this->tijdslot($noor->id, '2026-12-08', '09:00');

        $this->actingAs($piet)
            ->post(route('afspraken.store'), ['tijdslot_id' => $bijNoor, 'behandeling_id' => $behandeling])
            ->assertSessionHas('fout', 'U heeft op dit moment al een afspraak. Kies een ander moment.');

        $this->assertSame(1, DB::table('afspraken')->count());
    }

    #[TestDox('Unhappy flow 3: Tijdslot bestaat niet of is voorbij → "Dit tijdstip bestaat niet (meer). Kies een ander moment." of "Dit tijdstip is al voorbij. Kies een ander moment."')]
    public function test_tijdslot_bestaat_niet_of_voorbij(): void
    {
        $tandarts = $this->gebruiker('tandarts', 'Sanne Test');
        [$piet] = $this->patient('Piet Test');
        $voorbij = $this->tijdslot($tandarts->id, '2026-12-07', '09:00');
        $this->actingAs($piet);

        $this->get(route('afspraken.create', 999))
            ->assertRedirect(route('vrije-tijden.index'))
            ->assertSessionHas('fout', 'Dit tijdstip bestaat niet (meer). Kies een ander moment.');

        $this->get(route('afspraken.create', $voorbij))
            ->assertRedirect(route('vrije-tijden.index'))
            ->assertSessionHas('fout', 'Dit tijdstip is al voorbij. Kies een ander moment.');
    }

    #[TestDox('Unhappy flow 4: Behandeling die niet meer actief is → "Deze behandeling kunt u niet kiezen. Kies een andere behandeling."')]
    public function test_behandeling_niet_actief(): void
    {
        $tandarts = $this->gebruiker('tandarts', 'Sanne Test');
        [$piet] = $this->patient('Piet Test');
        $uitgezet = $this->behandeling('Bleken', actief: false);
        $tijdslot = $this->tijdslot($tandarts->id, '2026-12-08', '09:00');

        $this->actingAs($piet)
            ->from(route('afspraken.create', $tijdslot))
            ->post(route('afspraken.store'), ['tijdslot_id' => $tijdslot, 'behandeling_id' => $uitgezet])
            ->assertSessionHasErrors(['behandeling_id' => 'Deze behandeling kunt u niet kiezen. Kies een andere behandeling.']);

        $this->assertSame(0, DB::table('afspraken')->count());
    }
}
