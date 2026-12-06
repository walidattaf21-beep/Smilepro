<?php

namespace App\Providers\UitgevoerdeBehandelingen;

use App\Models\UitgevoerdeBehandeling;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class Index
{
    public function index(): array
    {
        try {
            // Alleen voor een lokale demonstratie van het Unhappy Scenario.
            if (
                app()->environment('local') &&
                auth()->check() &&
                auth()->user()->heeftRol('tandarts', 'assistent') &&
                request()->boolean('demo_fout')
            ) {
                // Deze tabel bestaat niet: simuleer een databasefout.
                DB::select('SELECT * FROM smilepro_demo_tabel_bestaat_niet');
            }

            $behandelingen = UitgevoerdeBehandeling::getOverzicht();

        } catch (QueryException $exception) {
            Log::error('Behandelingenoverzicht ophalen mislukt.', [
                'fout' => $exception->getMessage()
            ]);

            return [
                'behandelingen' => [],
                'nietGefactureerd' => 0,
                'melding' => 'De behandelingen kunnen op dit moment niet worden geladen. Probeer het later opnieuw.',
            ];
        }

        if (count($behandelingen) === 0) {
            return [
                'behandelingen' => [],
                'nietGefactureerd' => 0,
                'melding' => 'Er zijn nog geen behandelingen geregistreerd.',
            ];
        }

        $nietGefactureerd = count(
            array_filter(
                $behandelingen,
                fn ($behandeling) => $behandeling->factuurnummer === null
            )
        );

        return [
            'behandelingen' => $behandelingen,
            'nietGefactureerd' => $nietGefactureerd,
            'melding' => null,
        ];
    }
}
