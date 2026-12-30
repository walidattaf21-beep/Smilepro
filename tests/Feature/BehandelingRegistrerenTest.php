<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\UitgevoerdeBehandeling;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class BehandelingRegistrerenTest extends TestCase
{
    private string $origineleVerbinding;

    protected function setUp(): void
    {
        parent::setUp();

        // Gebruik een tijdelijke database.
        $this->origineleVerbinding = DB::getDefaultConnection();

        config()->set('database.connections.test_registratie', [
            'driver' => 'sqlite',
            'database' => ':memory:',
            'prefix' => '',
        ]);

        DB::setDefaultConnection('test_registratie');

        // TIME_FORMAT ondersteunen in de SQLite-testdatabase.
        DB::connection('test_registratie')
            ->getPdo()
            ->sqliteCreateFunction(
                'TIME_FORMAT',
                function ($tijd, $formaat) {
                    return $tijd === null
                        ? null
                        : substr((string) $tijd, 0, 5);
                },
                2
            );

        $this->maakTestTabellen();
        $this->maakTestGegevens();
    }

    protected function tearDown(): void
    {
        DB::setDefaultConnection($this->origineleVerbinding);

        DB::purge('test_registratie');

        parent::tearDown();
    }

    private function maakTestTabellen(): void
    {
        $schema = Schema::connection('test_registratie');

        $schema->create('users', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('email')->unique();
            $table->string('password');
            $table->string('rol');
            $table->rememberToken();
            $table->timestamps();
        });

        $schema->create('patienten', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->date('geboortedatum');
            $table->string('telefoonnummer');
            $table->string('adres');
            $table->string('postcode');
            $table->string('woonplaats');
            $table->timestamps();
        });

        $schema->create('behandelingen', function (Blueprint $table) {
            $table->id();
            $table->string('naam');
            $table->text('omschrijving')->nullable();
            $table->decimal('prijs', 10, 2);
            $table->boolean('is_actief')->default(true);
            $table->timestamps();
        });

        $schema->create('tijdsloten', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('tandarts_id');
            $table->date('datum');
            $table->time('begintijd');
            $table->time('eindtijd');
            $table->timestamps();
        });

        $schema->create('afspraken', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('patient_id');
            $table->unsignedBigInteger('tijdslot_id');
            $table->unsignedBigInteger('behandeling_id');
            $table->timestamps();
        });

        $schema->create('facturen', function (Blueprint $table) {
            $table->id();
            $table->string('factuurnummer');
        });

        $schema->create('uitgevoerde_behandelingen', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('afspraak_id');
            $table->unsignedBigInteger('behandeling_id');
            $table->unsignedBigInteger('factuur_id')->nullable();
            $table->decimal('prijs', 10, 2);
            $table->text('opmerking')->nullable();
            $table->timestamps();

            $table->unique([
                'afspraak_id',
                'behandeling_id'
            ]);
        });
    }

    private function maakTestGegevens(): void
    {
        DB::table('users')->insert([
            [
                'id' => 1,
                'name' => 'Test Tandarts',
                'email' => 'tandarts@example.com',
                'password' => bcrypt('password'),
                'rol' => 'tandarts',
            ],
            [
                'id' => 2,
                'name' => 'Test Assistent',
                'email' => 'assistent@example.com',
                'password' => bcrypt('password'),
                'rol' => 'assistent',
            ],
            [
                'id' => 3,
                'name' => 'Test Patient',
                'email' => 'patient@example.com',
                'password' => bcrypt('password'),
                'rol' => 'patient',
            ],
            [
                'id' => 4,
                'name' => 'Andere Tandarts',
                'email' => 'tandarts2@example.com',
                'password' => bcrypt('password'),
                'rol' => 'tandarts',
            ],
        ]);

        DB::table('patienten')->insert([
            'id' => 1,
            'user_id' => 3,
            'geboortedatum' => '2000-05-10',
            'telefoonnummer' => '0612345678',
            'adres' => 'Teststraat 10',
            'postcode' => '1234 AB',
            'woonplaats' => 'Utrecht',
            'created_at' => now(),
        ]);

        DB::table('behandelingen')->insert([
            'id' => 1,
            'naam' => 'Tandartscontrole',
            'omschrijving' => 'Controle van het gebit',
            'prijs' => 30.00,
            'is_actief' => true,
        ]);

        DB::table('tijdsloten')->insert([
            'id' => 1,
            'tandarts_id' => 1,
            'datum' => now()->subDay()->toDateString(),
            'begintijd' => '10:00:00',
            'eindtijd' => '10:30:00',
        ]);

        DB::table('afspraken')->insert([
            'id' => 1,
            'patient_id' => 1,
            'tijdslot_id' => 1,
            'behandeling_id' => 1,
        ]);
    }

    // Happy flow
    public function test_tandarts_kan_behandeling_registreren(): void
    {
        $tandarts = User::findOrFail(1);

        $this->actingAs($tandarts);

        // Controleer de registratieknop in het overzicht.
        $this->get(route('uitgevoerde-behandelingen.index'))
            ->assertOk()
            ->assertSee(
                route('uitgevoerde-behandelingen.create', 1),
                false
            );

        // Registreer een uitgevoerde behandeling.
        $this->post(route('uitgevoerde-behandelingen.store'), [
            'afspraak_id' => 1,
            'behandeling_id' => 1,
            'opmerking' => 'Controle succesvol uitgevoerd.',
        ])
            ->assertRedirect(
                route('uitgevoerde-behandelingen.create', 1)
            )
            ->assertSessionHas(
                'succes',
                'Behandeling succesvol geregistreerd.'
            );

        // Controleer of de behandeling is opgeslagen.
        $this->assertDatabaseHas('uitgevoerde_behandelingen', [
            'afspraak_id' => 1,
            'behandeling_id' => 1,
            'prijs' => 30.00,
            'opmerking' => 'Controle succesvol uitgevoerd.',
        ]);

        // Controleer het behandeldossier van de patiënt.
        $dossier = UitgevoerdeBehandeling::getDossierVanPatient(1);

        $this->assertCount(1, $dossier);

        $this->assertSame(
            'Tandartscontrole',
            $dossier[0]->behandeling
        );

        $this->assertSame(
            'Controle succesvol uitgevoerd.',
            $dossier[0]->opmerking
        );
    }

    // Unhappy flow: databasefout
    public function test_databasefout_bij_registreren_toont_foutmelding(): void
    {
        $tandarts = User::findOrFail(1);

        $this->actingAs($tandarts);

        // Simuleer een echte databasefout tijdens INSERT.
        DB::unprepared("
            CREATE TRIGGER test_registratie_fout
            BEFORE INSERT ON uitgevoerde_behandelingen
            BEGIN
                SELECT RAISE(
                    ABORT,
                    'Gesimuleerde databasefout'
                );
            END;
        ");

        $this->from(
            route('uitgevoerde-behandelingen.create', 1)
        )
            ->post(route('uitgevoerde-behandelingen.store'), [
                'afspraak_id' => '1',
                'behandeling_id' => '1',
                'opmerking' => 'Controle uitgevoerd.',
            ])
            ->assertRedirect(
                route('uitgevoerde-behandelingen.create', 1)
            )
            ->assertSessionHas(
                'fout',
                'De behandeling kon niet worden opgeslagen. Probeer het later opnieuw.'
            )
            ->assertSessionHasInput(
                'behandeling_id',
                '1'
            )
            ->assertSessionHasInput(
                'opmerking',
                'Controle uitgevoerd.'
            );

        // Er mag niets zijn opgeslagen.
        $this->assertDatabaseCount(
            'uitgevoerde_behandelingen',
            0
        );
    }

    // Autorisatietest: assistent
    public function test_assistent_mag_geen_behandeling_registreren(): void
    {
        $assistent = User::findOrFail(2);

        $this->actingAs($assistent)
            ->post(route('uitgevoerde-behandelingen.store'), [
                'afspraak_id' => 1,
                'behandeling_id' => 1,
                'opmerking' => 'Test registratie.',
            ])
            ->assertForbidden();

        $this->assertDatabaseCount(
            'uitgevoerde_behandelingen',
            0
        );
    }

    // Autorisatietest: afspraak van andere tandarts
    public function test_tandarts_mag_geen_andere_afspraak_registreren(): void
    {
        $andereTandarts = User::findOrFail(4);

        $this->actingAs($andereTandarts)
            ->post(route('uitgevoerde-behandelingen.store'), [
                'afspraak_id' => 1,
                'behandeling_id' => 1,
                'opmerking' => 'Test registratie.',
            ])
            ->assertNotFound();

        $this->assertDatabaseCount(
            'uitgevoerde_behandelingen',
            0
        );
    }
}