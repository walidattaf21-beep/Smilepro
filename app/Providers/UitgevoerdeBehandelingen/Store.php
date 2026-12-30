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
    private const DUBBELE_WAARDE = 1062;

    private const MELDING_DUBBEL =
        'Deze behandeling is bij deze afspraak al geregistreerd.';

    public function store(Request $request): RedirectResponse
    {
        try {

            // Controleer de ontvangen gegevens.
            $registratie = $request->validate([
                'afspraak_id' => 'required|integer',

                'behandeling_id' => [
                    'required',
                    'integer',
                    Rule::exists('behandelingen', 'id')
                        ->where('is_actief', 1),
                ],

                'opmerking' => 'nullable|string|max:1000',

            ], [
                'afspraak_id.required' =>
                    'Kies eerst een afspraak.',

                'afspraak_id.integer' =>
                    'Kies eerst een afspraak.',

                'behandeling_id.required' =>
                    'Kies de behandeling die u heeft uitgevoerd.',

                'behandeling_id.integer' =>
                    'Kies de behandeling die u heeft uitgevoerd.',

                'behandeling_id.exists' =>
                    'Deze behandeling kunt u niet kiezen. Kies een andere behandeling.',

                'opmerking.max' =>
                    'De opmerking mag maximaal 1000 tekens lang zijn.',
            ]);

            // Controleer of de afspraak bij deze tandarts hoort.
            $afspraak = Afspraak::getAfspraakVanTandarts(
                $registratie['afspraak_id'],
                $request->user()->id
            );

            if ($afspraak === null) {
                abort(404);
            }

            // Controleer of de afspraak is begonnen.
            if (Create::isNogNietBegonnen($afspraak)) {

                return redirect()
                    ->route('agenda.index', [
                        'week' => $afspraak->datum
                    ])
                    ->with(
                        'fout',
                        'U kunt een behandeling pas registreren als de afspraak is begonnen.'
                    );
            }

            // Haal de actieve behandeling en prijs uit de database.
            $behandeling = Behandeling::where('is_actief', 1)
                ->find($registratie['behandeling_id']);

            if ($behandeling === null) {

                return back()
                    ->withErrors([
                        'behandeling_id' =>
                            'Deze behandeling bestaat niet meer of is niet actief.'
                    ])
                    ->withInput();
            }

            // Sla de uitgevoerde behandeling op.
            UitgevoerdeBehandeling::create([
                'afspraak_id' => $afspraak->id,
                'behandeling_id' => $behandeling->id,
                'prijs' => $behandeling->prijs,
                'opmerking' => $registratie['opmerking'] ?? null,
            ]);

        } catch (QueryException $exception) {

            // Voorkom dubbele registraties.
            if (($exception->errorInfo[1] ?? null) === self::DUBBELE_WAARDE) {

                return back()
                    ->withErrors([
                        'behandeling_id' => self::MELDING_DUBBEL
                    ])
                    ->withInput();
            }

            // Unhappy flow: databasefout.
            Log::error('Behandeling registreren mislukt.', [
                'sqlstate' => $exception->errorInfo[0] ?? $exception->getCode(),
            ]);

            return back()
                ->with(
                    'fout',
                    'De behandeling kon niet worden opgeslagen. Probeer het later opnieuw.'
                )
                ->withInput();
        }

        // Happy flow: behandeling succesvol geregistreerd.
        return redirect()
            ->route('uitgevoerde-behandelingen.create', $afspraak->id)
            ->with(
                'succes',
                'Behandeling succesvol geregistreerd.'
            );
    }
}