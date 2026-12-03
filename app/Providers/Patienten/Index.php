<?php

namespace App\Providers\Patienten;

use App\Models\Patient;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;

class Index
{
    /**
     * Haalt de patiënten op voor het overzicht, eventueel gefilterd op naam of patiëntnummer (?zoek=...).
     * Geen patiënten, niets gevonden of een databasefout: dan een melding in plaats van een lege tabel.
     */
    public function index(Request $request): array
    {
        $zoekterm = trim((string) $request->query('zoek', ''));

        $validator = Validator::make(['zoek' => $zoekterm], [
            'zoek' => 'max:100',
        ], [
            'zoek.max' => 'De zoekterm mag maximaal 100 tekens lang zijn.',
        ]);

        if ($validator->fails()) {
            return $this->metMelding($zoekterm, $validator->errors()->first('zoek'));
        }

        try {
            $patienten = Patient::getOverzicht($zoekterm === '' ? null : $zoekterm);
        } catch (QueryException $exception) {
            Log::error('Patiëntenoverzicht ophalen mislukt.', ['fout' => $exception->getMessage()]);

            return $this->metMelding($zoekterm, 'De patiënten kunnen op dit moment niet worden geladen. Probeer het later opnieuw.');
        }

        if (count($patienten) === 0 && $zoekterm !== '') {
            return $this->metMelding($zoekterm, "Er is geen patiënt gevonden met \"{$zoekterm}\" in de naam of als patiëntnummer.");
        }

        if (count($patienten) === 0) {
            return $this->metMelding($zoekterm, 'Er zijn nog geen patiënten geregistreerd.');
        }

        return [
            'patienten' => $patienten,
            'zoekterm' => $zoekterm,
            'melding' => null,
        ];
    }

    private function metMelding(string $zoekterm, string $melding): array
    {
        return [
            'patienten' => [],
            'zoekterm' => $zoekterm,
            'melding' => $melding,
        ];
    }
}
