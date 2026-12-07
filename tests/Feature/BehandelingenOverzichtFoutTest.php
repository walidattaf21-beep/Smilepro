<?php

namespace Tests\Feature;

use App\Providers\UitgevoerdeBehandelingen\Index;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use PDOException;
use Tests\TestCase;

class BehandelingenOverzichtFoutTest extends TestCase
{
    public function test_databasefout_toont_vriendelijke_melding(): void
    {
        // Bewaar de echte databaseverbinding.
        $origineleVerbinding = DB::getDefaultConnection();

        // Gebruik een tijdelijke testverbinding.
        config()->set('database.connections.test_behandelingen', [
            'driver' => 'sqlite',
            'database' => ':memory:',
            'prefix' => '',
        ]);

        DB::setDefaultConnection('test_behandelingen');

        try {
            // De tabel bestaat niet in de tijdelijke database.
            // Daardoor ontstaat een echte QueryException.
            $index = new Index();
            $resultaat = $index->index();

            $this->assertSame(
                'De behandelingen kunnen op dit moment niet worden geladen. Probeer het later opnieuw.',
                $resultaat['melding']
            );

            $this->assertSame([], $resultaat['behandelingen']);
            $this->assertSame(0, $resultaat['nietGefactureerd']);
        } finally {
            // Herstel de oorspronkelijke verbinding.
            DB::setDefaultConnection($origineleVerbinding);
            DB::purge('test_behandelingen');
        }
    }
}
