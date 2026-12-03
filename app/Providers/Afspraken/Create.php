<?php

namespace App\Providers\Afspraken;

use App\Models\Behandeling;
use App\Models\Tijdslot;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;

class Create
{
    /**
     * Toont het formulier voor het gekozen tijdslot, maar alleen als dat tijdslot
     * nog bestaat, nog vrij is en nog niet voorbij is. Anders terug naar de vrije tijden.
     */
    public function create(int $tijdslotId): View|RedirectResponse
    {
        try {
            $tijdslot = Tijdslot::getTijdslotMetAfspraak($tijdslotId);
            $behandelingen = Behandeling::getActieveBehandelingen();
        } catch (QueryException $exception) {
            Log::error('Afspraakformulier laden mislukt.', ['fout' => $exception->getMessage()]);

            return redirect()
                ->route('vrije-tijden.index')
                ->with('fout', 'Het formulier kan op dit moment niet worden geladen. Probeer het later opnieuw.');
        }

        $reden = $this->waaromNietKiesbaar($tijdslot);

        if ($reden !== null) {
            return redirect()->route('vrije-tijden.index')->with('fout', $reden);
        }

        return view('afspraken.create', [
            'tijdslot' => $tijdslot,
            'behandelingen' => $behandelingen,
        ]);
    }

    /**
     * Geeft de melding terug als dit tijdslot niet gekozen kan worden, of null als het wel kan.
     * Store gebruikt dezelfde controle vlak voor het opslaan.
     */
    public static function waaromNietKiesbaar(?object $tijdslot): ?string
    {
        if ($tijdslot === null) {
            return 'Dit tijdstip bestaat niet (meer). Kies een ander moment.';
        }

        if ($tijdslot->afspraak_id !== null) {
            return 'Dit tijdstip is net door iemand anders gekozen. Kies een ander moment.';
        }

        if (Carbon::parse($tijdslot->datum . ' ' . $tijdslot->begintijd)->isPast()) {
            return 'Dit tijdstip is al voorbij. Kies een ander moment.';
        }

        return null;
    }
}
