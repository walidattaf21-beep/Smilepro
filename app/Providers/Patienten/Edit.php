<?php

namespace App\Providers\Patienten;

use App\Models\Patient;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\MessageBag;
use Illuminate\Support\ViewErrorBag;
use Illuminate\View\View;

class Edit
{
    public function edit(int $patientId): View|RedirectResponse
    {
        try {

            // Haal de bestaande patiëntgegevens op.
            $patient = Patient::getGegevens($patientId);

            if ($patient === null) {
                abort(404);
            }

        } catch (QueryException $exception) {

            Log::error('Patiëntgegevens ophalen mislukt.');

            return redirect()
                ->route('patienten.index')
                ->with(
                    'fout',
                    'De patiëntgegevens kunnen momenteel niet worden geladen.'
                );
        }

        // Haal eventuele validatiefouten op.
        $errors = session('errors', new ViewErrorBag());

        if (!$errors->any() && session()->has('validatiefouten')) {

            $errors->put(
                'default',
                new MessageBag(
                    session('validatiefouten')
                )
            );
        }

        return view('patienten.edit', [
            'patient' => $patient,
            'errors' => $errors,
        ]);
    }
}