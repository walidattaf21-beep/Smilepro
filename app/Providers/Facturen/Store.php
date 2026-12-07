<?php

namespace App\Providers\Facturen;

use App\Models\Factuur;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Log;

class Store
{
    // SQLSTATE van de SIGNAL in sp_factuur_aanmaken: er is niets te factureren
    private const NIETS_TE_FACTUREREN = '45000';

    // MySQL-foutcode voor een dubbele waarde in een UNIQUE-kolom (hier: factuurnummer)
    private const DUBBELE_WAARDE = 1062;

    public function store(Request $request): RedirectResponse
    {
        $invoer = $request->validate([
            'patient_id' => 'required|integer|exists:patienten,id',
        ], [
            'patient_id.required' => 'Kies de patiënt voor wie u een factuur wilt maken.',
            'patient_id.integer' => 'Kies de patiënt voor wie u een factuur wilt maken.',
            'patient_id.exists' => 'Deze patiënt bestaat niet (meer).',
        ]);

        try {
            $factuur = Factuur::maakAan($invoer['patient_id'], Carbon::today());
        } catch (QueryException $exception) {
            // De stored procedure geeft SQLSTATE 45000 als er voor deze patiënt niets meer open staat,
            // bijvoorbeeld omdat een collega de factuur net heeft gemaakt.
            if ($exception->errorInfo[0] === self::NIETS_TE_FACTUREREN) {
                return redirect()
                    ->route('facturen.create')
                    ->with('fout', 'Deze patiënt heeft geen behandelingen die nog gefactureerd moeten worden.');
            }

            // Twee facturen tegelijk kregen hetzelfde nummer: de UNIQUE weigert de tweede.
            if ($exception->errorInfo[1] === self::DUBBELE_WAARDE) {
                return redirect()
                    ->route('facturen.create')
                    ->with('fout', 'Er werd tegelijk een andere factuur gemaakt. Probeer het nog een keer.');
            }

            Log::error('Factuur aanmaken mislukt.', ['fout' => $exception->getMessage()]);

            return redirect()
                ->route('facturen.create')
                ->with('fout', 'De factuur kon niet worden aangemaakt. Probeer het later opnieuw.');
        }

        $bedrag = number_format($factuur->totaalbedrag, 2, ',', '.');
        $vervaldatum = Carbon::parse($factuur->vervaldatum)->format('d-m-Y');

        return redirect()
            ->route('facturen.create')
            ->with('succes', "Factuur {$factuur->factuurnummer} is aangemaakt: € {$bedrag}, te betalen vóór {$vervaldatum}.");
    }
}
