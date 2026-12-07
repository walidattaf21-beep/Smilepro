<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class MedewerkerSeeder extends Seeder
{
    /**
     * Accounts voor medewerkers. Medewerkers registreren zich niet zelf,
     * daarom maakt de seeder ze aan. Wachtwoord voor alle accounts: Welkom123
     * updateOrCreate: de seeder kan vaker draaien zonder dubbele accounts.
     */
    public function run(): void
    {
        $medewerkers = [
            ['name' => 'Sanne de Vries', 'email' => 'sanne@smilepro.test', 'rol' => 'tandarts'],
            ['name' => 'Noor Bakker', 'email' => 'noor@smilepro.test', 'rol' => 'tandarts'],
            ['name' => 'Lotte Jansen', 'email' => 'lotte@smilepro.test', 'rol' => 'assistent'],
        ];

        foreach ($medewerkers as $medewerker) {
            User::updateOrCreate(
                ['email' => $medewerker['email']],
                ['name' => $medewerker['name'], 'rol' => $medewerker['rol'], 'password' => 'Welkom123']
            );
        }
    }
}
