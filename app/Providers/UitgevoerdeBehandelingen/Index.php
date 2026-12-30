<?php

namespace App\Providers\UitgevoerdeBehandelingen;

use App\Models\Afspraak;
use App\Models\UitgevoerdeBehandeling;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class Index
{
    public function index(): array
    {
        $registreerbareAfspraken = [];
        $registratieMelding = null;

        try {

            // Bestaand unhappy scenario.
            if (
                app()->environment('local') &&
                auth()->check() &&
                auth()->user()->heeftRol('tandarts', 'assistent') &&
                request()->boolean('demo_fout')
            ) {
                DB::select(
                    'SELECT * FROM smilepro_demo_tabel_bestaat_niet'
                );
            }

            // Haal alle uitgevoerde behandelingen op.
            $behandelingen = UitgevoerdeBehandeling::getOverzicht();

        } catch (QueryException $exception) {

            Log::error('Behandelingenoverzicht ophalen mislukt.', [
                'fout' => $exception->getMessage()
            ]);

            return [
                'behandelingen' => [],
                'nietGefactureerd' => 0,
                'registreerbareAfspraken' => null,
                'registratieMelding' => null,
                'melding' => 'De behandelingen kunnen op dit moment niet worden geladen. Probeer het later opnieuw.',
            ];
        }

        // Alleen tandartsen kunnen behandelingen registreren.
        if (
            auth()->check() &&
            auth()->user()->heeftRol('tandarts')
        ) {
            try {

                $registreerbareAfspraken =
                    Afspraak::getRegistreerbareAfsprakenVanTandarts(
                        auth()->user()->id
                    );

            } catch (QueryException $exception) {

                Log::error('Registreerbare afspraken ophalen mislukt.');

                $registratieMelding =
                    'De afspraken kunnen momenteel niet worden geladen.';
            }
        }

        // Tel de behandelingen zonder factuur.
        $nietGefactureerd = count(
            array_filter(
                $behandelingen,
                fn ($behandeling) =>
                    $behandeling->factuurnummer === null
            )
        );

        return [
            'behandelingen' => $behandelingen,

            'nietGefactureerd' => $nietGefactureerd,

            'registreerbareAfspraken' => $registreerbareAfspraken,

            'registratieMelding' => $registratieMelding,

            'melding' => count($behandelingen) === 0
                ? 'Er zijn nog geen behandelingen geregistreerd.'
                : null,
        ];
    }
}