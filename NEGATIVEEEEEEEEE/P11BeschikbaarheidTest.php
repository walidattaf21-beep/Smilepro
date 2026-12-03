<?php

namespace Negatief;

use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\TestDox;

#[TestDox('PBI 11 - Beschikbaarheid instellen')]
class P11BeschikbaarheidTest extends NegatiefTestCase
{
    #[TestDox('Unhappy flow 1: Tijden overlappen met eerder ingestelde tijden → "U heeft op deze dag al tijden ingesteld die hiermee overlappen."')]
    public function test_overlap(): void
    {
        $tandarts = $this->gebruiker('tandarts', 'Sanne Test');
        $this->tijdslot($tandarts->id, '2026-12-08', '09:00');

        $this->actingAs($tandarts)
            ->from(route('beschikbaarheid.create'))
            ->post(route('beschikbaarheid.store'), ['datum' => '2026-12-08', 'begintijd' => '08:30', 'eindtijd' => '10:00'])
            ->assertSessionHasErrors(['begintijd' => 'U heeft op deze dag al tijden ingesteld die hiermee overlappen.']);

        $this->assertSame(1, DB::table('tijdsloten')->count());
    }

    #[TestDox('Unhappy flow 2: Datum of tijd is al voorbij → "Kies vandaag of een datum in de toekomst." of "Deze tijd is vandaag al voorbij. Kies een latere begintijd."')]
    public function test_datum_of_tijd_voorbij(): void
    {
        $this->actingAs($this->gebruiker('tandarts', 'Sanne Test'))->from(route('beschikbaarheid.create'));

        $this->post(route('beschikbaarheid.store'), ['datum' => '2026-12-04', 'begintijd' => '09:00', 'eindtijd' => '10:00'])
            ->assertSessionHasErrors(['datum' => 'Kies vandaag of een datum in de toekomst.']);

        // Het is 12:00 in de test: 09:00 vandaag is al voorbij
        $this->post(route('beschikbaarheid.store'), ['datum' => '2026-12-07', 'begintijd' => '09:00', 'eindtijd' => '10:00'])
            ->assertSessionHasErrors(['begintijd' => 'Deze tijd is vandaag al voorbij. Kies een latere begintijd.']);

        $this->assertSame(0, DB::table('tijdsloten')->count());
    }

    #[TestDox('Unhappy flow 3: Pagina openen zonder de rol tandarts → foutcode 403 "U heeft geen toegang tot deze pagina."')]
    public function test_andere_rol(): void
    {
        [$patient] = $this->patient('Piet Test');

        $this->actingAs($patient)->get(route('beschikbaarheid.create'))
            ->assertForbidden()->assertSee('U heeft geen toegang tot deze pagina.');

        $this->actingAs($this->gebruiker('assistent', 'Lotte Test'))->get(route('beschikbaarheid.create'))
            ->assertForbidden()->assertSee('U heeft geen toegang tot deze pagina.');
    }
}
