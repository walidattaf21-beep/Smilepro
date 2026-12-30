<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class PatientgegevensWijzigenTest extends TestCase
{
    private string $origineleVerbinding;

    protected function setUp(): void
    {
        parent::setUp();

        // Gebruik een tijdelijke testdatabase.
        $this->origineleVerbinding = DB::getDefaultConnection();

        config()->set('database.connections.test_patienten', [
            'driver' => 'sqlite',
            'database' => ':memory:',
            'prefix' => '',
        ]);

        DB::setDefaultConnection('test_patienten');

        $this->maakTestTabellen();
        $this->maakTestGegevens();
    }

    protected function tearDown(): void
    {
        DB::setDefaultConnection($this->origineleVerbinding);

        DB::purge('test_patienten');

        parent::tearDown();
    }

    private function maakTestTabellen(): void
    {
        $schema = Schema::connection('test_patienten');

        $schema->create('users', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('email')->unique();
            $table->timestamp('email_verified_at')->nullable();
            $table->string('password');
            $table->string('rol');
            $table->rememberToken();
            $table->timestamps();
        });

        $schema->create('patienten', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')
                ->unique()
                ->constrained('users');

            $table->date('geboortedatum');
            $table->string('telefoonnummer', 15);
            $table->string('adres', 255);
            $table->string('postcode', 7);
            $table->string('woonplaats', 100);
            $table->timestamps();
        });
    }

    private function maakTestGegevens(): void
    {
        DB::table('users')->insert([
            [
                'id' => 1,
                'name' => 'Test Assistent',
                'email' => 'assistent@example.com',
                'email_verified_at' => null,
                'password' => bcrypt('password'),
                'rol' => 'assistent',
            ],
            [
                'id' => 2,
                'name' => 'Test Tandarts',
                'email' => 'tandarts@example.com',
                'email_verified_at' => null,
                'password' => bcrypt('password'),
                'rol' => 'tandarts',
            ],
            [
                'id' => 3,
                'name' => 'Jan Jansen',
                'email' => 'jan@example.com',
                'email_verified_at' => '2025-01-01 10:00:00',
                'password' => bcrypt('password'),
                'rol' => 'patient',
            ],
            [
                'id' => 4,
                'name' => 'Lisa Bakker',
                'email' => 'lisa@example.com',
                'email_verified_at' => null,
                'password' => bcrypt('password'),
                'rol' => 'patient',
            ],
        ]);

        DB::table('patienten')->insert([
            [
                'id' => 1,
                'user_id' => 3,
                'geboortedatum' => '2000-05-10',
                'telefoonnummer' => '0612345678',
                'adres' => 'Teststraat 10',
                'postcode' => '1234 AB',
                'woonplaats' => 'Utrecht',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'id' => 2,
                'user_id' => 4,
                'geboortedatum' => '2001-06-15',
                'telefoonnummer' => '0687654321',
                'adres' => 'Teststraat 20',
                'postcode' => '1234 CD',
                'woonplaats' => 'Utrecht',
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);
    }

    private function nieuweGegevens(
        array $wijzigingen = []
    ): array {

        return array_replace([
            'name' => 'Jan Jansen Gewijzigd',
            'email' => 'jan.nieuw@example.com',
            'geboortedatum' => '2000-05-10',
            'telefoonnummer' => '0611111111',
            'adres' => 'Nieuwe Teststraat 50',
            'postcode' => '5678 AB',
            'woonplaats' => 'Zeist',
        ], $wijzigingen);
    }

    // Happy flow
    public function test_assistent_kan_patientgegevens_wijzigen(): void
    {
        $assistent = User::findOrFail(1);

        $this->actingAs($assistent);

        // Controleer de wijzigingsknop.
        $this->get(route('patienten.index'))
            ->assertOk()
            ->assertSee(
                route('patienten.edit', 1),
                false
            );

        // Open het wijzigingsformulier.
        $this->get(route('patienten.edit', 1))
            ->assertOk()
            ->assertViewIs('patienten.edit')
            ->assertSee('Jan Jansen')
            ->assertSee('jan@example.com')
            ->assertSee('0612345678');

        // Wijzig de gegevens.
        $this->put(
            route('patienten.update', 1),
            $this->nieuweGegevens()
        )
            ->assertRedirect(route('patienten.index'))
            ->assertSessionHas(
                'succes',
                'Patiëntgegevens succesvol gewijzigd.'
            );

        // Controleer de users-tabel.
        $this->assertDatabaseHas('users', [
            'id' => 3,
            'name' => 'Jan Jansen Gewijzigd',
            'email' => 'jan.nieuw@example.com',
            'email_verified_at' => null,
            'rol' => 'patient',
        ]);

        // Controleer de patienten-tabel.
        $this->assertDatabaseHas('patienten', [
            'id' => 1,
            'user_id' => 3,
            'telefoonnummer' => '0611111111',
            'adres' => 'Nieuwe Teststraat 50',
            'postcode' => '5678 AB',
            'woonplaats' => 'Zeist',
        ]);

        // Controleer het aangepaste overzicht.
        $this->get(route('patienten.index'))
            ->assertOk()
            ->assertSee('Patiëntgegevens succesvol gewijzigd.')
            ->assertSee('Jan Jansen Gewijzigd')
            ->assertSee('0611111111');
    }

    // Unhappy flow: dubbel e-mailadres
    public function test_emailadres_is_al_in_gebruik(): void
    {
        $assistent = User::findOrFail(1);

        $this->actingAs($assistent);

        // Gebruik het e-mailadres van patiënt Lisa.
        $this->from(route('patienten.edit', 1))
            ->put(
                route('patienten.update', 1),
                $this->nieuweGegevens([
                    'email' => 'lisa@example.com',
                ])
            )
            ->assertRedirect(route('patienten.edit', 1))
            ->assertSessionHasErrors([
                'email' => 'Dit e-mailadres is al in gebruik.',
            ])
            ->assertSessionHasInput(
                'email',
                'lisa@example.com'
            );

        // Het oorspronkelijke account blijft hetzelfde.
        $this->assertDatabaseHas('users', [
            'id' => 3,
            'name' => 'Jan Jansen',
            'email' => 'jan@example.com',
        ]);

        // De oorspronkelijke patiëntgegevens blijven hetzelfde.
        $this->assertDatabaseHas('patienten', [
            'id' => 1,
            'telefoonnummer' => '0612345678',
            'adres' => 'Teststraat 10',
            'postcode' => '1234 AB',
            'woonplaats' => 'Utrecht',
        ]);

        // Geen nieuwe gegevens opgeslagen.
        $this->assertDatabaseMissing('patienten', [
            'id' => 1,
            'adres' => 'Nieuwe Teststraat 50',
        ]);

        // Controleer de foutmelding in het formulier.
        $this->get(route('patienten.edit', 1))
            ->assertOk()
            ->assertSee('Dit e-mailadres is al in gebruik.');
    }

    // Eigen e-mailadres behouden
    public function test_patient_mag_eigen_emailadres_behouden(): void
    {
        $assistent = User::findOrFail(1);

        $this->actingAs($assistent)
            ->put(
                route('patienten.update', 1),
                $this->nieuweGegevens([
                    'email' => 'jan@example.com',
                ])
            )
            ->assertRedirect(route('patienten.index'))
            ->assertSessionHas(
                'succes',
                'Patiëntgegevens succesvol gewijzigd.'
            );

        $this->assertDatabaseHas('users', [
            'id' => 3,
            'email' => 'jan@example.com',
            'email_verified_at' => '2025-01-01 10:00:00',
        ]);

        $this->assertDatabaseHas('patienten', [
            'id' => 1,
            'telefoonnummer' => '0611111111',
        ]);
    }

    // Databasefout: rollback
    public function test_databasefout_draait_alle_wijzigingen_terug(): void
    {
        $assistent = User::findOrFail(1);

        $this->actingAs($assistent);

        // Simuleer een databasefout bij het wijzigen van patienten.
        DB::unprepared("
            CREATE TRIGGER test_patient_update_fout
            BEFORE UPDATE ON patienten
            BEGIN
                SELECT RAISE(
                    ABORT,
                    'Gesimuleerde databasefout'
                );
            END;
        ");

        $this->from(route('patienten.edit', 1))
            ->put(
                route('patienten.update', 1),
                $this->nieuweGegevens()
            )
            ->assertRedirect(route('patienten.edit', 1))
            ->assertSessionHas(
                'fout',
                'De patiëntgegevens konden niet worden gewijzigd. Probeer het later opnieuw.'
            );

        // Ook de wijziging in users moet teruggedraaid zijn.
        $this->assertDatabaseHas('users', [
            'id' => 3,
            'name' => 'Jan Jansen',
            'email' => 'jan@example.com',
            'email_verified_at' => '2025-01-01 10:00:00',
        ]);

        $this->assertDatabaseHas('patienten', [
            'id' => 1,
            'adres' => 'Teststraat 10',
            'telefoonnummer' => '0612345678',
        ]);
    }

    // Autorisatietest: tandarts
    public function test_tandarts_mag_geen_patientgegevens_wijzigen(): void
    {
        $tandarts = User::findOrFail(2);

        $this->actingAs($tandarts)
            ->get(route('patienten.edit', 1))
            ->assertForbidden();

        $this->put(
            route('patienten.update', 1),
            $this->nieuweGegevens()
        )
            ->assertForbidden();

        $this->assertDatabaseHas('users', [
            'id' => 3,
            'email' => 'jan@example.com',
        ]);
    }

    // Autorisatietest: patiënt
    public function test_patient_mag_geen_patientgegevens_wijzigen(): void
    {
        $patient = User::findOrFail(3);

        $this->actingAs($patient)
            ->get(route('patienten.edit', 1))
            ->assertForbidden();

        $this->put(
            route('patienten.update', 1),
            $this->nieuweGegevens()
        )
            ->assertForbidden();

        $this->assertDatabaseHas('users', [
            'id' => 3,
            'email' => 'jan@example.com',
        ]);
    }
}