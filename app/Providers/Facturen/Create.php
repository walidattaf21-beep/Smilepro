<?php

namespace App\Providers\Facturen;

use App\Models\UitgevoerdeBehandeling;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Log;

class Create
{
    /**
     * Haalt de patiënten op met behandelingen die nog gefactureerd moeten worden.
     * Niets te factureren of een databasefout: dan een melding in plaats van een lege lijst.
     */
    public function create(): array
    {
        try {
            $teFactureren = UitgevoerdeBehandeling::getTeFactureren();
        } catch (QueryException $exception) {
            Log::error('Te factureren behandelingen ophalen mislukt.', ['fout' => $exception->getMessage()]);

            return [
                'teFactureren' => [],
                'melding' => 'De behandelingen kunnen op dit moment niet worden geladen. Probeer het later opnieuw.',
            ];
        }

        if (count($teFactureren) === 0) {
            return [
                'teFactureren' => [],
                'melding' => 'Er zijn geen behandelingen die nog gefactureerd moeten worden.',
            ];
        }

        return [
            'teFactureren' => $teFactureren,
            'melding' => null,
        ];
    }
}
