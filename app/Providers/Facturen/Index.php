<?php

namespace App\Providers\Facturen;

use App\Models\Factuur;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Log;

class Index
{
    /**
     * Haalt de facturen van de ingelogde patiënt op, met per factuur de status (betaald, open of verlopen).
     * Een patiënt ziet alleen zijn eigen facturen: het patiënt-id komt uit de sessie, niet uit de URL.
     */
    public function index(User $gebruiker): array
    {
        if ($gebruiker->patient === null) {
            return $this->metMelding('Bij uw account zijn geen patiëntgegevens gevonden. Neem contact op met de praktijk.');
        }

        try {
            $facturen = Factuur::getVanPatient($gebruiker->patient->id);
        } catch (QueryException $exception) {
            Log::error('Facturen van patiënt ophalen mislukt.', ['fout' => $exception->getMessage()]);

            return $this->metMelding('Uw facturen kunnen op dit moment niet worden geladen. Probeer het later opnieuw.');
        }

        if (count($facturen) === 0) {
            return $this->metMelding('U heeft nog geen facturen.');
        }

        $vandaag = Carbon::today();
        $nogTeBetalen = 0;

        foreach ($facturen as $factuur) {
            $factuur->isVerlopen = $factuur->status === 'open' && Carbon::parse($factuur->vervaldatum)->lt($vandaag);

            if ($factuur->status === 'open') {
                $nogTeBetalen += $factuur->totaalbedrag;
            }
        }

        return [
            'facturen' => $facturen,
            'nogTeBetalen' => $nogTeBetalen,
            'melding' => null,
        ];
    }

    private function metMelding(string $melding): array
    {
        return [
            'facturen' => [],
            'nogTeBetalen' => 0,
            'melding' => $melding,
        ];
    }
}
