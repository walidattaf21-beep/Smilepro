<?php

namespace App\Providers\Patienten;

use App\Models\Afspraak;
use App\Models\Patient;
use App\Models\UitgevoerdeBehandeling;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;

class Show
{
    /**
     * Haalt de gegevens, afspraken en het behandeldossier van één patiënt op.
     * Bestaat de patiënt niet, dan een 404-pagina.
     */
    public function show(int $patientId): View|RedirectResponse
    {
        try {
            $patient = Patient::getGegevens($patientId);

            if ($patient === null) {
                abort(404);
            }

            $afspraken = Afspraak::getAlleVanPatient($patientId);
            $dossier = UitgevoerdeBehandeling::getDossierVanPatient($patientId);
        } catch (QueryException $exception) {
            Log::error('Patiëntgegevens ophalen mislukt.', ['fout' => $exception->getMessage()]);

            return redirect()
                ->route('patienten.index')
                ->with('fout', 'De gegevens van deze patiënt kunnen op dit moment niet worden geladen. Probeer het later opnieuw.');
        }

        // Per afspraak bepalen of hij al geweest is, zodat de view alleen hoeft te tonen
        foreach ($afspraken as $afspraak) {
            $afspraak->isGeweest = Carbon::parse($afspraak->datum . ' ' . $afspraak->begintijd)->isPast();
        }

        return view('patienten.show', [
            'patient' => $patient,
            'afspraken' => $afspraken,
            'dossier' => $dossier,
        ]);
    }
}
