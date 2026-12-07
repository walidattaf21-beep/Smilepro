<?php

namespace App\Providers\UitgevoerdeBehandelingen;

use App\Models\Afspraak;
use App\Models\Behandeling;
use App\Models\UitgevoerdeBehandeling;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;

class Store
{
    // MySQL-foutcode voor een dubbele waarde in een UNIQUE-kolom
    private const DUBBELE_WAARDE = 1062;

    private const MELDING_DUBBEL = 'Deze behandeling is bij deze afspraak al geregistreerd.';

    public function store(Request $request): RedirectResponse
    {
        try {
            $registratie = $request->validate([
                'afspraak_id' => 'required|integer',
                'behandeling_id' => [
                    'required',
                    'integer',
                    Rule::exists('behandelingen', 'id')->where('is_actief', 1),
                ],
                'opmerking' => 'nullable|string|max:1000',
            ], [
                'afspraak_id.required' => 'Kies eerst een afspraak in uw agenda.',
                'afspraak_id.integer' => 'Kies eerst een afspraak in uw agenda.',
                'behandeling_id.required' => 'Kies de behandeling die u heeft uitgevoerd.',
                'behandeling_id.integer' => 'Kies de behandeling die u heeft uitgevoerd.',
                'behandeling_id.exists' => 'Deze behandeling kunt u niet kiezen. Kies een andere behandeling.',
                'opmerking.max' => 'De opmerking mag maximaal 1000 tekens lang zijn.',
            ]);

            // Hoort de afspraak bij deze tandarts? Een andere tandarts mag hier niets registreren.
            $afspraak = Afspraak::getAfspraakVanTandarts($registratie['afspraak_id'], $request->user()->id);

            if ($afspraak === null) {
                abort(404);
            }

            if (Create::isNogNietBegonnen($afspraak)) {
                return redirect()
                    ->route('agenda.index', ['week' => $afspraak->datum])
                    ->with('fout', 'U kunt een behandeling pas registreren als de afspraak is begonnen.');
            }

            // De prijs komt uit de database, niet uit het formulier, zodat niemand hem kan aanpassen.
            $behandeling = Behandeling::find($registratie['behandeling_id']);

            UitgevoerdeBehandeling::create([
                'afspraak_id' => $afspraak->id,
                'behandeling_id' => $behandeling->id,
                'prijs' => $behandeling->prijs,
                'opmerking' => $registratie['opmerking'] ?? null,
            ]);
        } catch (QueryException $exception) {
            // UNIQUE (afspraak_id, behandeling_id): dezelfde behandeling niet twee keer bij één afspraak
            if ($exception->errorInfo[1] === self::DUBBELE_WAARDE) {
                return back()->withErrors(['behandeling_id' => self::MELDING_DUBBEL])->withInput();
            }

            Log::error('Behandeling registreren mislukt.', ['fout' => $exception->getMessage()]);

            return back()
                ->with('fout', 'De behandeling kon niet worden geregistreerd. Probeer het later opnieuw.')
                ->withInput();
        }

        return redirect()
            ->route('uitgevoerde-behandelingen.create', $afspraak->id)
            ->with('succes', "{$behandeling->naam} is geregistreerd bij de afspraak van {$afspraak->patient}.");
    }
}
