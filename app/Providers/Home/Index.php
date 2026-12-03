<?php

namespace App\Providers\Home;

use App\Models\Behandeling;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Log;

class Index
{
    /**
     * Verzamelt de gegevens voor de homepagina.
     * Lukt het ophalen niet, dan krijgt de bezoeker een melding in plaats van
     * een foutpagina en blijft de rest van de homepagina gewoon werken.
     */
    public function index(): array
    {
        try {
            $behandelingen = Behandeling::getActieveBehandelingen();
        } catch (QueryException $exception) {
            Log::error('Homepagina: behandelingen ophalen mislukt.', [
                'fout' => $exception->getMessage(),
            ]);

            return [
                'behandelingen' => [],
                'melding' => 'De behandelingen kunnen op dit moment niet worden geladen. Probeer het later opnieuw.',
            ];
        }

        if (count($behandelingen) === 0) {
            return [
                'behandelingen' => [],
                'melding' => 'Er staan op dit moment geen behandelingen online.',
            ];
        }

        return [
            'behandelingen' => $behandelingen,
            'melding' => null,
        ];
    }
}
