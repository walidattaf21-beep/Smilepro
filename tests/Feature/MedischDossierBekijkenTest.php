<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class MedischDossierBekijkenTest extends TestCase
{
    private string $origineleVerbinding;

    protected function setUp(): void
    {
        parent::setUp();

        // Bewaar de oorspronkelijke databaseverbinding.
        $this->origineleVerbinding = DB::getDefaultConnection();

        // Maak een tijdelijke testdatabase aan.
        config()->set('database.connections.test_dossiers', [
            'driver' => 'sqlite',
            'database' => ':memory:',
            'prefix' => '',
        ]);

        DB::setDefaultConnection('test_dossiers');

        $this->maakTestTabellen();
        $this->maakTestGegevens();
    }

    protected function tearDown(): void
    {
        // Herstel de oorspronkelijke databaseverbinding.
        DB::setDefaultConnection($this->origineleVerbinding);
        DB::purge('test_dossiers');

        parent::tearDown();
    }

    private function maakTestTabellen(): void
    {
        $schema = Schema::connection('test_dossiers');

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

        $schema->create('medische_dossiers', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('patient_id')->unique();
            $table->text('allergieen')->nullable();
            $table->text('medische_gegevens')->nullable();
            $table->text('medische_opmerkingen')->nullable();
            $table->timestamps();
        });

        $schema->create('behandelingen', function (Blueprint $table) {
            $table->id();
            $table->string('naam');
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

        DB::table('medische_dossiers')->insert([
            'id' => 1,
            'patient_id' => 1,
            'allergieen' => 'Testallergie',
            'medische_gegevens' => 'Medische testinformatie',
            'medische_opmerkingen' => 'Medische testopmerking',
        ]);

        DB::table('behandelingen')->insert([
            'id' => 1,
            'naam' => 'Tandartscontrole',
        ]);

        DB::table('tijdsloten')->insert([
            'id' => 1,
            'tandarts_id' => 1,
            'datum' => '2026-12-01',
            'begintijd' => '10:00:00',
        ]);

        DB::table('afspraken')->insert([
            'id' => 1,
            'patient_id' => 1,
            'tijdslot_id' => 1,
        ]);

        DB::table('uitgevoerde_behandelingen')->insert([
            'id' => 1,
            'afspraak_id' => 1,
            'behandeling_id' => 1,
            'prijs' => 30.00,
            'opmerking' => 'Controle uitgevoerd.',
            'created_at' => now(),
        ]);
    }

    // Happy flow
    public function test_tandarts_kan_medisch_dossier_bekijken(): void
    {
        $tandarts = User::findOrFail(1);

        $this->actingAs($tandarts);

        // Controleer de link in het behandelingenoverzicht.
        $this->get(route('uitgevoerde-behandelingen.index'))
            ->assertOk()
            ->assertSee(
                route('medische-dossiers.show', 1),
                false
            );

        // Open het medisch dossier.
        $this->get(route('medische-dossiers.show', 1))
            ->assertOk()
            ->assertViewIs('medische-dossiers.show')
            ->assertSee('Test Patient')
            ->assertSee('Testallergie')
            ->assertSee('Medische testinformatie')
            ->assertSee('Tandartscontrole')
            ->assertSee('Terug naar behandelingen');
    }

    // Unhappy flow
    public function test_verwijderd_medisch_dossier_toont_foutmelding(): void
    {
        $tandarts = User::findOrFail(1);

        $this->actingAs($tandarts);

        // Verwijder het dossier uit de tijdelijke database.
        DB::table('medische_dossiers')
            ->where('patient_id', 1)
            ->delete();

        $this->assertDatabaseMissing('medische_dossiers', [
            'patient_id' => 1,
        ]);

        // Probeer het verwijderde dossier te openen.
        $this->get(route('medische-dossiers.show', 1))
            ->assertRedirect(
                route('uitgevoerde-behandelingen.index')
            )
            ->assertSessionHas(
                'fout',
                'Dit medisch dossier bestaat niet meer.'
            );

        // Controleer de foutmelding in het overzicht.
        $this->get(route('uitgevoerde-behandelingen.index'))
            ->assertOk()
            ->assertSee('Dit medisch dossier bestaat niet meer.')
            ->assertDontSee('Testallergie');
    }

    // Autorisatietest
    public function test_assistent_heeft_geen_toegang_tot_medisch_dossier(): void
    {
        $assistent = User::findOrFail(2);

        $this->actingAs($assistent)
            ->get(route('medische-dossiers.show', 1))
            ->assertForbidden();
    }

    // Autorisatietest
    public function test_patient_heeft_geen_toegang_tot_medisch_dossier(): void
    {
        $patient = User::findOrFail(3);

        $this->actingAs($patient)
            ->get(route('medische-dossiers.show', 1))
            ->assertForbidden();
    }
}
