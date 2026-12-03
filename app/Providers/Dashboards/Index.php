<?php

namespace App\Providers\Dashboards;

use App\Models\Afspraak;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Log;

class Index
{
    /**
     * Bepaalt wat de ingelogde gebruiker op zijn dashboard ziet:
     * de naam van zijn rol, de tegels die bij die rol horen (config/dashboard.php)
     * en voor een patiënt ook zijn komende afspraken.
     */
    public function index(User $gebruiker): array
    {
        $dashboard = [
            'rolNaam' => $gebruiker->getRolNaam(),
            'tegels' => config('dashboard.menu.' . $gebruiker->rol, []),
            'afspraken' => null,
            'afsprakenMelding' => null,
        ];

        if ($gebruiker->heeftRol('patient') && $gebruiker->patient !== null) {
            try {
                $dashboard['afspraken'] = Afspraak::getKomendeAfsprakenVanPatient($gebruiker->patient->id, now());
            } catch (QueryException $exception) {
                Log::error('Dashboard: afspraken ophalen mislukt.', ['fout' => $exception->getMessage()]);

                $dashboard['afspraken'] = [];
                $dashboard['afsprakenMelding'] = 'Uw afspraken kunnen op dit moment niet worden geladen. Probeer het later opnieuw.';
            }
        }

        return $dashboard;
    }
}
