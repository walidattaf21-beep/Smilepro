<?php

namespace App\Providers\OpenstaandeFacturen;

use App\Models\Factuur;
use Illuminate\Database\QueryException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Log;

class Index
{
    /**
     * Haalt de facturen op die nog niet betaald zijn en bepaalt per factuur of hij verlopen is.
     * Geen openstaande facturen of een databasefout: dan een melding in plaats van een lege tabel.
     */
    public function index(): array
    {
        try {
            $facturen = Factuur::getOpenstaande();
        } catch (QueryException $exception) {
            Log::error('Openstaande facturen ophalen mislukt.', ['fout' => $exception->getMessage()]);

            return $this->metMelding('De facturen kunnen op dit moment niet worden geladen. Probeer het later opnieuw.');
        }

        if (count($facturen) === 0) {
            return $this->metMelding('Er zijn geen openstaande facturen. Alles is betaald.');
        }

        $vandaag = Carbon::today();
        $totaal = 0;
        $aantalVerlopen = 0;

        // Verlopen = de vervaldatum is voorbij en de factuur is nog steeds niet betaald
        foreach ($facturen as $factuur) {
            $factuur->isVerlopen = Carbon::parse($factuur->vervaldatum)->lt($vandaag);
            $totaal += $factuur->totaalbedrag;

            if ($factuur->isVerlopen) {
                $aantalVerlopen++;
            }
        }

        return [
            'facturen' => $facturen,
            'totaal' => $totaal,
            'aantalVerlopen' => $aantalVerlopen,
            'melding' => null,
        ];
    }

    private function metMelding(string $melding): array
    {
        return [
            'facturen' => [],
            'totaal' => 0,
            'aantalVerlopen' => 0,
            'melding' => $melding,
        ];
    }
}
