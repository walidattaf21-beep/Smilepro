<?php

namespace App\Providers\Dashboards;

use App\Models\User;

class Index
{
    /**
     * Bepaalt wat de ingelogde gebruiker op zijn dashboard ziet:
     * de naam van zijn rol en de tegels die bij die rol horen (config/dashboard.php).
     */
    public function index(User $gebruiker): array
    {
        return [
            'rolNaam' => $gebruiker->getRolNaam(),
            'tegels' => config('dashboard.menu.' . $gebruiker->rol, []),
        ];
    }
}
