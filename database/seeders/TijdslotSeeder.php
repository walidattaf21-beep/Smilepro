<?php

namespace Database\Seeders;

use App\Models\Tijdslot;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

class TijdslotSeeder extends Seeder
{
    // Hoeveel dagen vooruit de seeder beschikbaarheid aanmaakt
    private const AANTAL_DAGEN = 14;

    /**
     * Willekeurige beschikbaarheid voor alle tandartsen, zodat er vrije tijden te zien zijn.
     * Per werkdag (ma-vr) werkt een tandarts een ochtend, een middag of de hele dag, of is hij vrij.
     * Een blok dat al (deels) bestaat wordt overgeslagen, dus de seeder kan vaker draaien.
     */
    public function run(): void
    {
        $duur = config('praktijk.duur_tijdslot');
        $blokken = [
            ['08:00', '12:00'],
            ['09:00', '12:30'],
            ['13:00', '17:00'],
            ['13:30', '18:00'],
        ];

        $tandartsen = User::where('rol', 'tandarts')->get();

        foreach ($tandartsen as $tandarts) {
            for ($dag = 1; $dag <= self::AANTAL_DAGEN; $dag++) {
                $datum = Carbon::today()->addDays($dag);

                // Weekend: de praktijk is dicht. Daarnaast is een tandarts gemiddeld één op de vier dagen vrij.
                if ($datum->isWeekend() || random_int(1, 4) === 1) {
                    continue;
                }

                // Ochtend, middag of allebei
                $keuze = random_int(1, 3);
                $gekozen = [];

                if ($keuze !== 2) {
                    $gekozen[] = $blokken[random_int(0, 1)];
                }

                if ($keuze !== 1) {
                    $gekozen[] = $blokken[random_int(2, 3)];
                }

                foreach ($gekozen as [$begin, $eind]) {
                    if (Tijdslot::heeftOverlap($tandarts->id, $datum->toDateString(), $begin, $eind)) {
                        continue;
                    }

                    $tijdsloten = [];
                    $start = Carbon::parse($datum->toDateString() . ' ' . $begin);
                    $einde = Carbon::parse($datum->toDateString() . ' ' . $eind);

                    while ($start->copy()->addMinutes($duur)->lte($einde)) {
                        $tijdsloten[] = [
                            'tandarts_id' => $tandarts->id,
                            'datum' => $datum->toDateString(),
                            'begintijd' => $start->format('H:i'),
                            'eindtijd' => $start->addMinutes($duur)->format('H:i'),
                        ];
                    }

                    Tijdslot::voegToe($tijdsloten);
                }
            }
        }
    }
}
