<?php

namespace App\Providers\UitgevoerdeBehandelingen;

use App\Models\UitgevoerdeBehandeling;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Log;

class Index
{
    /**
     * Haalt alle uitgevoerde behandelingen op voor het overzicht, met het aantal en het totaalbedrag.
     * Nog niets geregistreerd of een databasefout: dan een melding in plaats van een lege tabel.
     */
    public function index(): array
    {
        try {
            $behandelingen = UitgevoerdeBehandeling::getOverzicht();
        } catch (QueryException $exception) {
            Log::error('Behandelingenoverzicht ophalen mislukt.', ['fout' => $exception->getMessage()]);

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

        // Hoeveel behandelingen nog op een factuur moeten (factuurnummer is dan NULL door de LEFT JOIN)
        $nietGefactureerd = count(array_filter($behandelingen, fn ($behandeling) => $behandeling->factuurnummer === null));

        return [
            'behandelingen' => $behandelingen,
            'nietGefactureerd' => $nietGefactureerd,
            'melding' => null,
        ];
    }
}
