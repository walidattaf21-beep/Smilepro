<?php

namespace Database\Seeders;

use App\Models\Behandeling;
use Illuminate\Database\Seeder;

class BehandelingSeeder extends Seeder
{
    /**
     * De vijf behandelingen die SmilePro aanbiedt, met de prijs.
     * updateOrCreate: de seeder kan vaker draaien zonder dubbele behandelingen.
     */
    public function run(): void
    {
        $behandelingen = [
            [
                'naam' => 'Controle',
                'prijs' => 26.50,
                'omschrijving' => 'We bekijken uw tanden, kiezen en tandvlees en bespreken of er iets behandeld moet worden.',
            ],
            [
                'naam' => 'Vulling',
                'prijs' => 75.00,
                'omschrijving' => 'Een gaatje of beschadigde tand herstellen we met een vulling in de kleur van uw tand.',
            ],
            [
                'naam' => 'Gebitsreiniging',
                'prijs' => 62.00,
                'omschrijving' => 'De mondhygiënist verwijdert tandsteen en aanslag en geeft advies over poetsen en flossen.',
            ],
            [
                'naam' => 'Orthodontie',
                'prijs' => 95.00,
                'omschrijving' => 'Scheve tanden of een afwijkende beet corrigeren we met een beugel.',
            ],
            [
                'naam' => 'Wortelkanaalbehandeling',
                'prijs' => 245.00,
                'omschrijving' => 'Bij een ontstoken zenuw maken we de wortelkanalen schoon en sluiten we ze af, zodat u de tand kunt houden.',
            ],
        ];

        foreach ($behandelingen as $behandeling) {
            Behandeling::updateOrCreate(['naam' => $behandeling['naam']], $behandeling);
        }
    }
}
