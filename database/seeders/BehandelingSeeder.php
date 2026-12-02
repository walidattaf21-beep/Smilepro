<?php

namespace Database\Seeders;

use App\Models\Behandeling;
use Illuminate\Database\Seeder;

class BehandelingSeeder extends Seeder
{
    /**
     * De vijf behandelingen die SmilePro aanbiedt.
     */
    public function run(): void
    {
        $behandelingen = [
            [
                'naam' => 'Controle',
                'omschrijving' => 'We bekijken uw tanden, kiezen en tandvlees en bespreken of er iets behandeld moet worden.',
            ],
            [
                'naam' => 'Vulling',
                'omschrijving' => 'Een gaatje of beschadigde tand herstellen we met een vulling in de kleur van uw tand.',
            ],
            [
                'naam' => 'Gebitsreiniging',
                'omschrijving' => 'De mondhygiënist verwijdert tandsteen en aanslag en geeft advies over poetsen en flossen.',
            ],
            [
                'naam' => 'Orthodontie',
                'omschrijving' => 'Scheve tanden of een afwijkende beet corrigeren we met een beugel.',
            ],
            [
                'naam' => 'Wortelkanaalbehandeling',
                'omschrijving' => 'Bij een ontstoken zenuw maken we de wortelkanalen schoon en sluiten we ze af, zodat u de tand kunt houden.',
            ],
        ];

        foreach ($behandelingen as $behandeling) {
            Behandeling::create($behandeling);
        }
    }
}
