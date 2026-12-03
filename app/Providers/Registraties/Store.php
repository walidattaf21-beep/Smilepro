<?php

namespace App\Providers\Registraties;

use App\Models\User;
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
            $nieuweGebruiker = $request->validate([
                'name' => 'required|string|max:255',
                'email' => 'required|string|email|max:255|unique:users,email',
                'password' => 'required|string|min:8|max:255|confirmed',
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
            ]);

            // Het model versleutelt het wachtwoord zelf (cast 'hashed' in User.php).
            $gebruiker = User::create($nieuweGebruiker);
        } catch (QueryException $exception) {
            // Vangnet: de UNIQUE-constraint houdt een dubbel e-mailadres tegen dat net tegelijk werd geregistreerd.
            if ($exception->errorInfo[1] === self::DUBBELE_WAARDE) {
                return back()
                    ->withErrors(['email' => 'Dit e-mailadres is al in gebruik.'])
                    ->withInput($request->only('name', 'email'));
            }

            Log::error('Registreren mislukt door een databasefout.', ['fout' => $exception->getMessage()]);

            return back()
                ->with('fout', 'Uw account kon niet worden aangemaakt. Probeer het later opnieuw.')
                ->withInput($request->only('name', 'email'));
        }

        Auth::login($gebruiker);
        $request->session()->regenerate();

        return redirect()->intended(route('dashboard'))->with('succes', 'Uw account is aangemaakt. U bent nu ingelogd.');
    }
}
