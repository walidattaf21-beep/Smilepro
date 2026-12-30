<?php

namespace App\Providers\Patienten;

use App\Models\Patient;
use Illuminate\Database\QueryException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class Update
{
    public function update(
        Request $request,
        int $patientId
    ): RedirectResponse {

        $invoer = $request->only([
            'name',
            'email',
            'geboortedatum',
            'telefoonnummer',
            'adres',
            'postcode',
            'woonplaats',
        ]);

        try {

            // Controleer of de patiënt bestaat.
            $patient = Patient::getGegevens($patientId);

            if ($patient === null) {
                abort(404);
            }

            // Controleer de nieuwe gegevens.
            $gegevens = $request->validate([

                'name' => [
                    'required',
                    'string',
                    'max:255',
                ],

                'email' => [
                    'required',
                    'string',
                    'email',
                    'max:255',

                    Rule::unique('users', 'email')
                        ->ignore($patient->user_id),
                ],

                'geboortedatum' => [
                    'required',
                    'date',
                    'before:today',
                    'after:1900-01-01',
                ],

                'telefoonnummer' => [
                    'required',
                    'string',
                    'max:15',
                ],

                'adres' => [
                    'required',
                    'string',
                    'max:255',
                ],

                'postcode' => [
                    'required',
                    'string',
                    'max:7',
                ],

                'woonplaats' => [
                    'required',
                    'string',
                    'max:100',
                ],

            ], [
                'name.required' =>
                    'Vul de naam van de patiënt in.',

                'name.max' =>
                    'De naam mag maximaal 255 tekens bevatten.',

                'email.required' =>
                    'Vul een e-mailadres in.',

                'email.email' =>
                    'Vul een geldig e-mailadres in.',

                'email.max' =>
                    'Het e-mailadres mag maximaal 255 tekens bevatten.',

                'email.unique' =>
                    'Dit e-mailadres is al in gebruik.',

                'geboortedatum.required' =>
                    'Vul de geboortedatum in.',

                'geboortedatum.date' =>
                    'Vul een geldige geboortedatum in.',

                'geboortedatum.before' =>
                    'De geboortedatum moet in het verleden liggen.',

                'geboortedatum.after' =>
                    'Vul een geldige geboortedatum in.',

                'telefoonnummer.required' =>
                    'Vul een telefoonnummer in.',

                'telefoonnummer.max' =>
                    'Het telefoonnummer mag maximaal 15 tekens bevatten.',

                'adres.required' =>
                    'Vul een adres in.',

                'adres.max' =>
                    'Het adres mag maximaal 255 tekens bevatten.',

                'postcode.required' =>
                    'Vul een postcode in.',

                'postcode.max' =>
                    'De postcode mag maximaal 7 tekens bevatten.',

                'woonplaats.required' =>
                    'Vul een woonplaats in.',

                'woonplaats.max' =>
                    'De woonplaats mag maximaal 100 tekens bevatten.',
            ]);

            // Wijzig users en patienten binnen één transactie.
            Patient::wijzig(
                $patientId,
                [
                    'name' => $gegevens['name'],
                    'email' => $gegevens['email'],
                ],
                [
                    'geboortedatum' => $gegevens['geboortedatum'],
                    'telefoonnummer' => $gegevens['telefoonnummer'],
                    'adres' => $gegevens['adres'],
                    'postcode' => $gegevens['postcode'],
                    'woonplaats' => $gegevens['woonplaats'],
                ]
            );

        } catch (ValidationException $exception) {

            $fouten = $exception->errors();

            return back()
                ->withErrors($fouten)
                ->with('validatiefouten', $fouten)
                ->withInput($invoer);

        } catch (UniqueConstraintViolationException $exception) {

            // Unhappy flow: e-mailadres is al in gebruik.
            $fouten = [
                'email' => ['Dit e-mailadres is al in gebruik.'],
            ];

            return back()
                ->withErrors($fouten)
                ->with('validatiefouten', $fouten)
                ->withInput($invoer);

        } catch (QueryException $exception) {

            Log::error('Patiëntgegevens wijzigen mislukt.');

            return back()
                ->with(
                    'fout',
                    'De patiëntgegevens konden niet worden gewijzigd. Probeer het later opnieuw.'
                )
                ->withInput($invoer);
        }

        // Happy flow.
        return redirect()
            ->route('patienten.index')
            ->with(
                'succes',
                'Patiëntgegevens succesvol gewijzigd.'
            );
    }
}