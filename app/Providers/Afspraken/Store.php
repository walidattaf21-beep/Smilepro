<?php

namespace App\Providers\Afspraken;

use App\Models\Afspraak;
use App\Models\Tijdslot;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;

class Store
{
    // MySQL-foutcode voor een dubbele waarde in een UNIQUE-kolom
    private const DUBBELE_WAARDE = 1062;

    public function store(Request $request): RedirectResponse
    {
        $patient = $request->user()->patient;

        if ($patient === null) {
            return redirect()
                ->route('dashboard')
                ->with('fout', 'Bij uw account zijn geen patiëntgegevens gevonden. Neem contact op met de praktijk.');
        }

        try {
            // exists met where: alleen een behandeling die bestaat én actief is
            $afspraak = $request->validate([
                'tijdslot_id' => 'required|integer',
                'behandeling_id' => [
                    'required',
                    'integer',
                    Rule::exists('behandelingen', 'id')->where('is_actief', 1),
                ],
            ], [
                'tijdslot_id.required' => 'Kies eerst een tijdstip.',
                'tijdslot_id.integer' => 'Kies eerst een tijdstip.',
                'behandeling_id.required' => 'Kies een behandeling.',
                'behandeling_id.integer' => 'Kies een behandeling.',
                'behandeling_id.exists' => 'Deze behandeling kunt u niet kiezen. Kies een andere behandeling.',
            ]);

            // Vlak voor het opslaan opnieuw kijken: bestaat het tijdslot nog, is het vrij en nog niet voorbij?
            $tijdslot = Tijdslot::getTijdslotMetAfspraak($afspraak['tijdslot_id']);
            $reden = Create::waaromNietKiesbaar($tijdslot);

            if ($reden !== null) {
                return redirect()->route('vrije-tijden.index')->with('fout', $reden);
            }

            // Een patiënt kan niet op hetzelfde moment bij twee tandartsen zitten
            if (Afspraak::heeftPatientAfspraakOp($patient->id, $tijdslot->datum, $tijdslot->begintijd)) {
                return redirect()
                    ->route('vrije-tijden.index')
                    ->with('fout', 'U heeft op dit moment al een afspraak. Kies een ander moment.');
            }

            Afspraak::create([
                'patient_id' => $patient->id,
                'tijdslot_id' => $tijdslot->id,
                'behandeling_id' => $afspraak['behandeling_id'],
            ]);
        } catch (QueryException $exception) {
            // Vangnet: de UNIQUE op tijdslot_id houdt een tweede afspraak op hetzelfde tijdslot tegen,
            // ook als twee patiënten precies tegelijk op "Afspraak maken" klikken.
            if ($exception->errorInfo[1] === self::DUBBELE_WAARDE) {
                return redirect()
                    ->route('vrije-tijden.index')
                    ->with('fout', 'Dit tijdstip is net door iemand anders gekozen. Kies een ander moment.');
            }

            Log::error('Afspraak maken mislukt.', ['fout' => $exception->getMessage()]);

            return back()
                ->with('fout', 'Uw afspraak kon niet worden opgeslagen. Probeer het later opnieuw.')
                ->withInput();
        }

        $moment = Carbon::parse($tijdslot->datum)->translatedFormat('l j F');

        return redirect()
            ->route('dashboard')
            ->with('succes', "Uw afspraak is gemaakt: {$moment} om {$tijdslot->begintijd} bij {$tijdslot->tandarts}.");
    }
}
