<?php

namespace Negatief;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTruncation;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use Tests\TestCase;

/**
 * Basis voor alle negatieve tests: een lege database per test en hulpjes om testdata te maken.
 */
abstract class NegatiefTestCase extends TestCase
{
    // Na elke test worden de tabellen leeggemaakt (de stored procedures blijven staan).
    // Geen RefreshDatabase: een RENAME TABLE (databasefout nadoen) zou die transactie breken.
    use DatabaseTruncation;

    public function createApplication()
    {
        $app = parent::createApplication();

        // Veiligheid: deze tests maken tabellen leeg. Alleen op de testdatabase draaien.
        $database = $app['config']->get('database.connections.mysql.database');
        if ($app['config']->get('database.default') !== 'mysql' || $database !== 'smilepro_test') {
            throw new RuntimeException("Gestopt: de tests draaien alleen op smilepro_test, niet op {$database}.");
        }

        return $app;
    }

    protected function setUp(): void
    {
        parent::setUp();

        // Vaste tijd: maandag 7 december 2026, 12:00. Zo is "verleden" en "toekomst" altijd hetzelfde.
        $this->travelTo('2026-12-07 12:00:00');
    }

    protected function gebruiker(string $rol, string $naam): User
    {
        $gebruiker = new User([
            'name' => $naam,
            'email' => strtolower(str_replace(' ', '.', $naam)).'@test.nl',
            'password' => 'Welkom123',
        ]);
        $gebruiker->rol = $rol;
        $gebruiker->save();

        return $gebruiker;
    }

    /** Maakt een patiëntaccount met patiëntgegevens en geeft [User, patiëntnummer] terug. */
    protected function patient(string $naam): array
    {
        $gebruiker = $this->gebruiker('patient', $naam);
        $patientId = DB::table('patienten')->insertGetId([
            'user_id' => $gebruiker->id,
            'geboortedatum' => '1990-05-01',
            'telefoonnummer' => '0612345678',
            'adres' => 'Teststraat 1',
            'postcode' => '1234 AB',
            'woonplaats' => 'Utrecht',
        ]);

        return [$gebruiker, $patientId];
    }

    protected function behandeling(string $naam, bool $actief = true, float $prijs = 50): int
    {
        return DB::table('behandelingen')->insertGetId([
            'naam' => $naam,
            'omschrijving' => "Omschrijving van {$naam}",
            'prijs' => $prijs,
            'is_actief' => $actief,
        ]);
    }

    protected function tijdslot(int $tandartsId, string $datum, string $begintijd): int
    {
        $eindtijd = date('H:i', strtotime("{$datum} {$begintijd}") + 30 * 60);

        return DB::table('tijdsloten')->insertGetId([
            'tandarts_id' => $tandartsId,
            'datum' => $datum,
            'begintijd' => $begintijd,
            'eindtijd' => $eindtijd,
        ]);
    }

    protected function afspraak(int $patientId, int $tijdslotId, int $behandelingId): int
    {
        return DB::table('afspraken')->insertGetId([
            'patient_id' => $patientId,
            'tijdslot_id' => $tijdslotId,
            'behandeling_id' => $behandelingId,
        ]);
    }

    protected function uitgevoerd(int $afspraakId, int $behandelingId, float $prijs = 50, ?int $factuurId = null): int
    {
        return DB::table('uitgevoerde_behandelingen')->insertGetId([
            'afspraak_id' => $afspraakId,
            'behandeling_id' => $behandelingId,
            'prijs' => $prijs,
            'factuur_id' => $factuurId,
        ]);
    }

    protected function factuur(string $nummer, int $patientId, string $datum, string $status = 'open', float $bedrag = 50): int
    {
        return DB::table('facturen')->insertGetId([
            'factuurnummer' => $nummer,
            'patient_id' => $patientId,
            'factuurdatum' => $datum,
            'vervaldatum' => date('Y-m-d', strtotime("{$datum} +14 days")),
            'totaalbedrag' => $bedrag,
            'status' => $status,
        ]);
    }

    /**
     * Doet een databasefout na: de tabel heet even anders, dus elke query erop mislukt.
     * Daarna krijgt de tabel altijd zijn naam terug, ook als de test faalt.
     */
    protected function zonderTabel(string $tabel, callable $test): void
    {
        DB::statement("RENAME TABLE {$tabel} TO {$tabel}_weg");

        try {
            $test();
        } finally {
            DB::statement("RENAME TABLE {$tabel}_weg TO {$tabel}");
        }
    }
}
