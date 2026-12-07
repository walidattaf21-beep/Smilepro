<?php

namespace App\Providers\Sessies;

use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

class Store
{
    private const MAX_POGINGEN = 5;

    public function store(Request $request): RedirectResponse
    {
        $inloggegevens = $request->validate([
            'email' => 'required|string|email|max:255',
            'password' => 'required|string',
        ], [
            'email.required' => 'Vul uw e-mailadres in.',
            'email.email' => 'Vul een geldig e-mailadres in.',
            'email.max' => 'Het e-mailadres mag maximaal 255 tekens lang zijn.',
            'password.required' => 'Vul uw wachtwoord in.',
        ]);

        // Na 5 mislukte pogingen per e-mailadres en IP-adres eerst wachten, zodat niemand wachtwoorden kan blijven raden.
        $pogingSleutel = Str::lower($inloggegevens['email']) . '|' . $request->ip();

        if (RateLimiter::tooManyAttempts($pogingSleutel, self::MAX_POGINGEN)) {
            $seconden = RateLimiter::availableIn($pogingSleutel);

            return back()
                ->withErrors(['email' => "Te veel inlogpogingen. Probeer het over {$seconden} seconden opnieuw."])
                ->onlyInput('email');
        }

        try {
            $isIngelogd = Auth::attempt($inloggegevens);
        } catch (QueryException $exception) {
            Log::error('Inloggen mislukt door een databasefout.', ['fout' => $exception->getMessage()]);

            return back()
                ->with('fout', 'Inloggen is op dit moment niet mogelijk. Probeer het later opnieuw.')
                ->onlyInput('email');
        }

        if ($isIngelogd === false) {
            RateLimiter::hit($pogingSleutel);

            // Bewust niet zeggen wát er fout is, zodat niemand kan uitzoeken welke e-mailadressen een account hebben.
            return back()
                ->withErrors(['email' => 'Het e-mailadres of het wachtwoord klopt niet.'])
                ->onlyInput('email');
        }

        RateLimiter::clear($pogingSleutel);

        // Nieuwe sessie-ID na het inloggen, zodat een eerder onderschepte sessie-ID niets meer waard is.
        $request->session()->regenerate();

        // intended(): terug naar de pagina die de bezoeker wilde openen (bijv. Afspraak maken).
        // Anders naar de homepagina; via "Mijn dashboard" in de header ga je zelf naar het dashboard.
        return redirect()->intended(route('home'))->with('succes', 'U bent ingelogd.');
    }
}
