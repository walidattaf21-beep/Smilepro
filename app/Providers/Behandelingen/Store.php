<?php

namespace App\Providers\Behandelingen;

use App\Models\Behandeling;
use Illuminate\Database\QueryException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class Store
{
    public function store(Request $request): RedirectResponse
    {
        try {

            $gegevens = $request->validate([

                'naam' => [
                    'required',
                    'string',
                    'max:100',
                    Rule::unique('behandelingen', 'naam'),
                ],

                'omschrijving' => [
                    'required',
                    'string',
                    'max:255',
                ],

                'prijs' => [
                    'required',
                    'numeric',
                    'min:0',
                    'max:999999.99',
                    'decimal:0,2',
                ],

            ], [
                'naam.required' =>
                    'Vul de naam van de behandeling in.',

                'naam.max' =>
                    'De naam mag maximaal 100 tekens bevatten.',

                'naam.unique' =>
                    'Deze behandeling bestaat al.',

                'omschrijving.required' =>
                    'Vul een omschrijving in.',

                'omschrijving.max' =>
                    'De omschrijving mag maximaal 255 tekens bevatten.',

                'prijs.required' =>
                    'Vul een prijs in.',

                'prijs.numeric' =>
                    'Vul een geldige prijs in.',

                'prijs.min' =>
                    'De prijs mag niet negatief zijn.',

                'prijs.max' =>
                    'De prijs mag maximaal €999.999,99 zijn.',

                'prijs.decimal' =>
                    'De prijs mag maximaal twee decimalen hebben.',
            ]);

            // Nieuwe behandeling opslaan.
            Behandeling::create([
                'naam' => $gegevens['naam'],
                'omschrijving' => $gegevens['omschrijving'],
                'prijs' => $gegevens['prijs'],
                'is_actief' => true,
            ]);

        } catch (ValidationException $exception) {

            // Validatiefouten bewaren voor het formulier.
            $fouten = $exception->errors();

            return back()
                ->withErrors($fouten)
                ->with('validatiefouten', $fouten)
                ->withInput();

        } catch (UniqueConstraintViolationException $exception) {

            // Unhappy flow: behandeling bestaat al.
            $fouten = [
                'naam' => ['Deze behandeling bestaat al.'],
            ];

            return back()
                ->withErrors($fouten)
                ->with('validatiefouten', $fouten)
                ->withInput();

        } catch (QueryException $exception) {

            Log::error('Behandeling toevoegen mislukt.');

            return back()
                ->with(
                    'fout',
                    'De behandeling kon niet worden toegevoegd. Probeer het later opnieuw.'
                )
                ->withInput();
        }

        // Happy flow.
        return redirect()
            ->route('uitgevoerde-behandelingen.index')
            ->with(
                'succes',
                'Behandeling succesvol toegevoegd.'
            );
    }
}