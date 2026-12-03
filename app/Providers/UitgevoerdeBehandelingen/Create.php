<?php

namespace App\Providers\UitgevoerdeBehandelingen;

use App\Models\Afspraak;
use App\Models\Behandeling;
use App\Models\UitgevoerdeBehandeling;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;

class Create
{
    /**
     * Toont het formulier om bij een afspraak een uitgevoerde behandeling te registreren,
     * met de behandelingen die al bij deze afspraak geregistreerd zijn.
     */
    public function create(int $afspraakId, int $tandartsId): View|RedirectResponse
    {
        try {
            $afspraak = Afspraak::getAfspraakVanTandarts($afspraakId, $tandartsId);

            // Bestaat niet, of hoort bij een andere tandarts: dan doen we alsof hij niet bestaat (404)
            if ($afspraak === null) {
                abort(404);
            }

            if (self::isNogNietBegonnen($afspraak)) {
                return redirect()
                    ->route('agenda.index', ['week' => $afspraak->datum])
                    ->with('fout', 'U kunt een behandeling pas registreren als de afspraak is begonnen.');
            }

            $geregistreerd = UitgevoerdeBehandeling::getVanAfspraak($afspraakId);
            $behandelingen = Behandeling::getActieveBehandelingen();
        } catch (QueryException $exception) {
            Log::error('Formulier behandeling registreren laden mislukt.', ['fout' => $exception->getMessage()]);

            return redirect()
                ->route('agenda.index')
                ->with('fout', 'Het formulier kan op dit moment niet worden geladen. Probeer het later opnieuw.');
        }

        return view('uitgevoerde-behandelingen.create', [
            'afspraak' => $afspraak,
            'geregistreerd' => $geregistreerd,
            'behandelingen' => $behandelingen,
        ]);
    }

    /**
     * Een behandeling registreren kan pas als de afspraak is begonnen. Store gebruikt dezelfde controle.
     */
    public static function isNogNietBegonnen(object $afspraak): bool
    {
        return Carbon::parse($afspraak->datum . ' ' . $afspraak->begintijd)->isFuture();
    }
}
