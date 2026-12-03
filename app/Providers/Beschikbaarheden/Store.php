<?php

namespace App\Providers\Beschikbaarheden;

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

    private const MELDING_OVERLAP = 'U heeft op deze dag al tijden ingesteld die hiermee overlappen.';

    public function store(Request $request): RedirectResponse
    {
        $beschikbaarheid = $request->validate([
            'datum' => 'required|date_format:Y-m-d|after_or_equal:today',
            'begintijd' => ['required', Rule::in(config('praktijk.tijden'))],
            'eindtijd' => ['required', Rule::in(config('praktijk.tijden')), 'after:begintijd'],
        ], [
            'datum.required' => 'Kies een datum.',
            'datum.date_format' => 'Kies een geldige datum.',
            'datum.after_or_equal' => 'Kies vandaag of een datum in de toekomst.',
            'begintijd.required' => 'Kies een begintijd.',
            'begintijd.in' => 'Kies een begintijd uit de lijst.',
            'eindtijd.required' => 'Kies een eindtijd.',
            'eindtijd.in' => 'Kies een eindtijd uit de lijst.',
            'eindtijd.after' => 'De eindtijd moet later zijn dan de begintijd.',
        ]);

        $begin = Carbon::parse($beschikbaarheid['datum'] . ' ' . $beschikbaarheid['begintijd']);
        $eind = Carbon::parse($beschikbaarheid['datum'] . ' ' . $beschikbaarheid['eindtijd']);
        $tandartsId = $request->user()->id;

        // Vandaag kan alleen voor een tijd die nog moet komen
        if ($begin->isPast()) {
            return back()
                ->withErrors(['begintijd' => 'Deze tijd is vandaag al voorbij. Kies een latere begintijd.'])
                ->withInput();
        }

        try {
            // Controle in de database: staat er op deze dag al een tijdslot dat hiermee overlapt?
            if (Tijdslot::heeftOverlap($tandartsId, $beschikbaarheid['datum'], $begin->format('H:i'), $eind->format('H:i'))) {
                return back()->withErrors(['begintijd' => self::MELDING_OVERLAP])->withInput();
            }

            $tijdsloten = $this->maakTijdsloten($tandartsId, $begin, $eind);
            Tijdslot::voegToe($tijdsloten);
        } catch (QueryException $exception) {
            // Vangnet: de UNIQUE-constraint (tandarts, datum, begintijd) houdt een dubbel tijdslot tegen.
            if ($exception->errorInfo[1] === self::DUBBELE_WAARDE) {
                return back()->withErrors(['begintijd' => self::MELDING_OVERLAP])->withInput();
            }

            Log::error('Beschikbaarheid opslaan mislukt.', ['fout' => $exception->getMessage()]);

            return back()
                ->with('fout', 'Uw beschikbaarheid kon niet worden opgeslagen. Probeer het later opnieuw.')
                ->withInput();
        }

        $aantal = count($tijdsloten) === 1 ? 'Er is 1 tijdslot' : 'Er zijn ' . count($tijdsloten) . ' tijdsloten';
        $dag = $begin->translatedFormat('l j F Y');

        return redirect()
            ->route('beschikbaarheid.create')
            ->with('succes', "{$aantal} toegevoegd op {$dag}, van {$begin->format('H:i')} tot {$eind->format('H:i')}.");
    }

    /**
     * Knipt de tijd tussen begin en eind in blokken van 30 minuten (config/praktijk.php).
     * Bijvoorbeeld 09:00 - 10:30 wordt 09:00-09:30, 09:30-10:00 en 10:00-10:30.
     */
    private function maakTijdsloten(int $tandartsId, Carbon $begin, Carbon $eind): array
    {
        $duur = config('praktijk.duur_tijdslot');
        $tijdsloten = [];
        $start = $begin->copy();

        while ($start->lessThan($eind)) {
            $tijdsloten[] = [
                'tandarts_id' => $tandartsId,
                'datum' => $start->format('Y-m-d'),
                'begintijd' => $start->format('H:i'),
                'eindtijd' => $start->copy()->addMinutes($duur)->format('H:i'),
            ];

            $start->addMinutes($duur);
        }

        return $tijdsloten;
    }
}
