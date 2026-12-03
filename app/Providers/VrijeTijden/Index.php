<?php

namespace App\Providers\VrijeTijden;

use App\Models\Tijdslot;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Log;

class Index
{
    /**
     * Haalt de vrije tijdsloten op en zet ze per dag bij elkaar.
     * Lukt het ophalen niet, of zijn er geen vrije tijden, dan krijgt de patiënt een melding.
     */
    public function index(): array
    {
        try {
            $vrijeTijdsloten = Tijdslot::getVrijeTijdsloten(now());
        } catch (QueryException $exception) {
            Log::error('Vrije tijden ophalen mislukt.', ['fout' => $exception->getMessage()]);

            return [
                'dagen' => [],
                'melding' => 'De vrije tijden kunnen op dit moment niet worden geladen. Probeer het later opnieuw.',
            ];
        }

        if (count($vrijeTijdsloten) === 0) {
            return [
                'dagen' => [],
                'melding' => 'Er zijn op dit moment geen vrije tijden. Probeer het later opnieuw of bel de praktijk.',
            ];
        }

        // Per datum groeperen, zodat de view elke dag als een eigen blok kan tonen
        return [
            'dagen' => collect($vrijeTijdsloten)->groupBy('datum'),
            'melding' => null,
        ];
    }
}
