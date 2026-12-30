<?php

namespace App\Providers\MedischeDossiers;

use App\Models\MedischDossier;
use App\Models\Patient;
use App\Models\UitgevoerdeBehandeling;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;

class Show
{
    public function show(int $patientId): View|RedirectResponse
    {
        try {
            $patient = Patient::getGegevens($patientId);

            $medischDossier = MedischDossier::getVanPatient($patientId);

            // Unhappy flow: medisch dossier bestaat niet meer.
            if ($patient === null || $medischDossier === null) {
                return redirect()
                    ->route('uitgevoerde-behandelingen.index')
                    ->with('fout', 'Dit medisch dossier bestaat niet meer.');
            }

            // Haal eerdere behandelingen op.
            $behandelingen = UitgevoerdeBehandeling::getDossierVanPatient(
                $patientId
            );

            // Happy flow: toon het medisch dossier.
            return view('medische-dossiers.show', [
                'patient' => $patient,
                'medischDossier' => $medischDossier,
                'behandelingen' => $behandelingen,
            ]);

        } catch (QueryException $exception) {
            Log::error('Medisch dossier ophalen mislukt.');

            return redirect()
                ->route('uitgevoerde-behandelingen.index')
                ->with(
                    'fout',
                    'Het medisch dossier kan momenteel niet worden geladen.'
                );
        }
    }
}