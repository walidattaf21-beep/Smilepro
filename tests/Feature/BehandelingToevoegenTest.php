<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class BehandelingToevoegenTest extends TestCase
{
    private string $origineleVerbinding;

    protected function setUp(): void
    {
        parent::setUp();

        // Gebruik een tijdelijke SQLite-database.
        $this->origineleVerbinding = DB::getDefaultConnection();

        config()->set('database.connections.test_toevoegen', [
            'driver' => 'sqlite',
            'database' => ':memory:',
            'prefix' => '',
        ]);

        DB::setDefaultConnection('test_toevoegen');

        $this->maakTestTabellen();
        $this->maakTestGegevens();
    }

    protected function tearDown(): void
    {
        DB::setDefaultConnection($this->origineleVerbinding);

        DB::purge('test_toevoegen');

        parent::tearDown();
    }

    private function maakTestTabellen(): void
    {
        $schema = Schema::connection('test_toevoegen');

        $schema->create('users', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('email')->unique();
            $table->string('password');
            $table->string('rol');
            $table->rememberToken();
            $table->timestamps();
        });

        $schema->create('behandelingen', function (Blueprint $table) {
            $table->id();
            $table->string('naam', 100)->unique();
            $table->string('omschrijving', 255);
            $table->decimal('prijs', 8, 2)->default(0);
            $table->boolean('is_actief')->default(true);
            $table->timestamps();
        });

        // Tabellen die nodig zijn voor het bestaande overzicht.
        $schema->create('patienten', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id');
        });

        $schema->create('tijdsloten', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('tandarts_id');
            $table->date('datum');
            $table->time('begintijd');
        });

        $schema->create('afspraken', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('patient_id');
            $table->unsignedBigInteger('tijdslot_id');
            $table->unsignedBigInteger('behandeling_id');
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
            $table->decimal('prijs', 8, 2);
            $table->text('opmerking')->nullable();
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
                'password' => bcrypt('password'),
                'rol' => 'assistent',
            ],
            [
                'id' => 2,
                'name' => 'Test Tandarts',
                'email' => 'tandarts@example.com',
                'password' => bcrypt('password'),
                'rol' => 'tandarts',
            ],
            [
                'id' => 3,
                'name' => 'Test Patient',
                'email' => 'patient@example.com',
                'password' => bcrypt('password'),
                'rol' => 'patient',
            ],
        ]);

        // Bestaande behandeling voor het unhappy scenario.
        DB::table('behandelingen')->insert([
            'id' => 1,
            'naam' => 'Tandartscontrole',
            'omschrijving' => 'Reguliere controle van het gebit.',
            'prijs' => 30.00,
            'is_actief' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    // Happy flow
    public function test_assistent_kan_behandeling_toevoegen(): void
    {
        $assistent = User::findOrFail(1);

        $this->actingAs($assistent);

        // Controleer de knop in het behandelingenoverzicht.
        $this->get(route('uitgevoerde-behandelingen.index'))
            ->assertOk()
            ->assertSee(
                route('behandelingen.create'),
                false
            );

        // Open het toevoegformulier.
        $this->get(route('behandelingen.create'))
            ->assertOk()
            ->assertViewIs('behandelingen.create')
            ->assertSee('Behandeling toevoegen')
            ->assertSee('Opslaan');

        // Voeg een nieuwe behandeling toe.
        $this->post(route('behandelingen.store'), [
            'naam' => 'Uitgebreide controle',
            'omschrijving' => 'Uitgebreide controle van het gebit.',
            'prijs' => '45.50',
        ])
            ->assertRedirect(
                route('uitgevoerde-behandelingen.index')
            )
            ->assertSessionHas(
                'succes',
                'Behandeling succesvol toegevoegd.'
            );

        // Controleer de database.
        $this->assertDatabaseHas('behandelingen', [
            'naam' => 'Uitgebreide controle',
            'omschrijving' => 'Uitgebreide controle van het gebit.',
            'prijs' => 45.50,
            'is_actief' => true,
        ]);

        $this->assertDatabaseCount('behandelingen', 2);

        // Controleer of de nieuwe behandeling zichtbaar is.
        $this->get(route('uitgevoerde-behandelingen.index'))
            ->assertOk()
            ->assertSee('Behandeling succesvol toegevoegd.')
            ->assertSee('Uitgebreide controle')
            ->assertSee('45,50');
    }

    // Unhappy flow
    public function test_bestaande_behandeling_wordt_niet_opnieuw_toegevoegd(): void
    {
        $assistent = User::findOrFail(1);

        $this->actingAs($assistent);

        // Probeer een bestaande behandeling toe te voegen.
        $this->from(route('behandelingen.create'))
            ->post(route('behandelingen.store'), [
                'naam' => 'Tandartscontrole',
                'omschrijving' => 'Dubbele behandeling.',
                'prijs' => '50.00',
            ])
            ->assertRedirect(route('behandelingen.create'))
            ->assertSessionHasErrors([
                'naam' => 'Deze behandeling bestaat al.',
            ])
            ->assertSessionHasInput(
                'naam',
                'Tandartscontrole'
            )
            ->assertSessionHasInput(
                'omschrijving',
                'Dubbele behandeling.'
            );

        // Er mag geen dubbele behandeling bestaan.
        $this->assertDatabaseCount('behandelingen', 1);

        // Controleer of de bestaande behandeling niet is gewijzigd.
        $this->assertDatabaseHas('behandelingen', [
            'naam' => 'Tandartscontrole',
            'omschrijving' => 'Reguliere controle van het gebit.',
            'prijs' => 30.00,
        ]);

        $this->assertDatabaseMissing('behandelingen', [
            'omschrijving' => 'Dubbele behandeling.',
        ]);

        // Controleer de foutmelding in het formulier.
        $this->get(route('behandelingen.create'))
            ->assertOk()
            ->assertSee('Deze behandeling bestaat al.');
    }

    // Autorisatietest: tandarts
    public function test_tandarts_mag_geen_behandeling_toevoegen(): void
    {
        $tandarts = User::findOrFail(2);

        $this->actingAs($tandarts)
            ->get(route('behandelingen.create'))
            ->assertForbidden();

        $this->post(route('behandelingen.store'), [
            'naam' => 'Nieuwe behandeling',
            'omschrijving' => 'Test behandeling.',
            'prijs' => '40.00',
        ])
            ->assertForbidden();

        $this->assertDatabaseCount('behandelingen', 1);
    }

    // Autorisatietest: patiënt
    public function test_patient_mag_geen_behandeling_toevoegen(): void
    {
        $patient = User::findOrFail(3);

        $this->actingAs($patient)
            ->get(route('behandelingen.create'))
            ->assertForbidden();

        $this->post(route('behandelingen.store'), [
            'naam' => 'Nieuwe behandeling',
            'omschrijving' => 'Test behandeling.',
            'prijs' => '40.00',
        ])
            ->assertForbidden();

        $this->assertDatabaseCount('behandelingen', 1);
    }
}