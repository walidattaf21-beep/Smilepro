<?php

namespace App\Providers\Registraties;

use App\Models\Patient;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

class Store
{
    // MySQL-foutcode voor een dubbele waarde in een UNIQUE-kolom
    private const DUBBELE_WAARDE = 1062;

    public function store(Request $request): RedirectResponse
    {
        // validate() staat ook in de try: de unique-regel stelt zelf een vraag aan de database.
        // Een fout in de invoer (ValidationException) wordt hier niet afgevangen en gaat gewoon terug naar het formulier.
        try {
            $ingevuld = $request->validate([
                'name' => 'required|string|max:255',
                'email' => 'required|string|email|max:255|unique:users,email',
                'password' => 'required|string|min:8|max:255|confirmed',
                'geboortedatum' => 'required|date|before:today|after:1900-01-01',
                'telefoonnummer' => 'required|string|max:15',
                'adres' => 'required|string|max:255',
                'postcode' => 'required|string|max:7',
                'woonplaats' => 'required|string|max:100',
            ], [
                'name.required' => 'Vul uw naam in.',
                'name.max' => 'Uw naam mag maximaal 255 tekens lang zijn.',
                'email.required' => 'Vul uw e-mailadres in.',
                'email.email' => 'Vul een geldig e-mailadres in.',
                'email.max' => 'Het e-mailadres mag maximaal 255 tekens lang zijn.',
                'email.unique' => 'Dit e-mailadres is al in gebruik.',
                'password.required' => 'Kies een wachtwoord.',
                'password.min' => 'Het wachtwoord moet minimaal 8 tekens lang zijn.',
                'password.max' => 'Het wachtwoord mag maximaal 255 tekens lang zijn.',
                'password.confirmed' => 'De twee wachtwoorden zijn niet hetzelfde.',
                'geboortedatum.required' => 'Vul uw geboortedatum in.',
                'geboortedatum.date' => 'Vul een geldige datum in.',
                'geboortedatum.before' => 'Uw geboortedatum moet in het verleden liggen.',
                'geboortedatum.after' => 'Vul een geldige geboortedatum in.',
                'telefoonnummer.required' => 'Vul uw telefoonnummer in.',
                'telefoonnummer.max' => 'Het telefoonnummer mag maximaal 15 tekens lang zijn.',
                'adres.required' => 'Vul uw straat en huisnummer in.',
                'adres.max' => 'Het adres mag maximaal 255 tekens lang zijn.',
                'postcode.required' => 'Vul uw postcode in.',
                'postcode.max' => 'De postcode mag maximaal 7 tekens lang zijn.',
                'woonplaats.required' => 'Vul uw woonplaats in.',
                'woonplaats.max' => 'De woonplaats mag maximaal 100 tekens lang zijn.',
            ]);

            // Het account en de patiëntgegevens gaan samen in één transactie (zie Patient::registreer).
            // Het model versleutelt het wachtwoord zelf (cast 'hashed' in User.php).
            $gebruiker = Patient::registreer(
                [
                    'name' => $ingevuld['name'],
                    'email' => $ingevuld['email'],
                    'password' => $ingevuld['password'],
                ],
                [
                    'geboortedatum' => $ingevuld['geboortedatum'],
                    'telefoonnummer' => $ingevuld['telefoonnummer'],
                    'adres' => $ingevuld['adres'],
                    'postcode' => $ingevuld['postcode'],
                    'woonplaats' => $ingevuld['woonplaats'],
                ]
            );
        } catch (QueryException $exception) {
            // Vangnet: de UNIQUE-constraint houdt een dubbel e-mailadres tegen dat net tegelijk werd geregistreerd.
            if ($exception->errorInfo[1] === self::DUBBELE_WAARDE) {
                return back()
                    ->withErrors(['email' => 'Dit e-mailadres is al in gebruik.'])
                    ->withInput($request->except('password', 'password_confirmation'));
            }

            Log::error('Registreren mislukt door een databasefout.', ['fout' => $exception->getMessage()]);

            return back()
                ->with('fout', 'Uw account kon niet worden aangemaakt. Probeer het later opnieuw.')
                ->withInput($request->except('password', 'password_confirmation'));
        }

        Auth::login($gebruiker);
        $request->session()->regenerate();

        return redirect()->intended(route('dashboard'))->with('succes', 'Uw account is aangemaakt. U bent nu ingelogd.');
    }
}
