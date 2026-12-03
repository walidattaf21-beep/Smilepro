<?php

namespace App\Providers\Patienten;

use App\Models\Patient;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Log;

class Index
{
    /**
     * Haalt alle patiënten op voor het overzicht.
     * Geen patiënten of een databasefout: dan een melding in plaats van een lege tabel.
     */
    public function index(): array
    {
        try {
            $patienten = Patient::getOverzicht();
        } catch (QueryException $exception) {
            Log::error('Patiëntenoverzicht ophalen mislukt.', ['fout' => $exception->getMessage()]);

            return [
                'patienten' => [],
                'melding' => 'De patiënten kunnen op dit moment niet worden geladen. Probeer het later opnieuw.',
            ];
        }

        if (count($patienten) === 0) {
            return [
                'patienten' => [],
                'melding' => 'Er zijn nog geen patiënten geregistreerd.',
            ];
        }

        return [
            'patienten' => $patienten,
            'melding' => null,
        ];
    }
}
