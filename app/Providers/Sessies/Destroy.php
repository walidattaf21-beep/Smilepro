<?php

namespace App\Providers\Sessies;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class Destroy
{
    public function destroy(Request $request): RedirectResponse
    {
        Auth::logout();

        // Sessie leegmaken en een nieuw CSRF-token maken, zodat niets van de oude sessie bruikbaar blijft.
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home')->with('succes', 'U bent uitgelogd.');
    }
}
