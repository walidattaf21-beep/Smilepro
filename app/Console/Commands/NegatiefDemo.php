<?php

namespace App\Console\Commands;

use App\Models\Factuur;
use App\Models\User;
use Database\Seeders\BehandelingSeeder;
use Database\Seeders\MedewerkerSeeder;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use PDO;

/**
 * Menu om de unhappy flows van de user stories in de browser te laten zien.
 * Werkt alleen op de database smilepro_demo (start via NEGATIVEEEEEEEEE/DEMO.bat).
 */
class NegatiefDemo extends Command
{
    protected $signature = 'negatief:demo';

    protected $description = 'Zet een unhappy flow klaar in de demo-database en laat zien wat je moet doen';

    private const DATABASE = 'smilepro_demo';

    private const URL = 'http://localhost:8001';

    private const WACHTWOORD = 'Welkom123';

    public function handle(): int
    {
        if (config('database.connections.mysql.database') !== self::DATABASE) {
            $this->error('Start dit menu via NEGATIVEEEEEEEEE/DEMO.bat (dan wordt de demo-database gebruikt).');

            return self::FAILURE;
        }

        $this->maakDatabase();
        $pbis = $this->pbis();

        while (true) {
            $this->newLine();
            $keuzes = array_keys($pbis);
            $keuzes[] = 'Stoppen';
            $pbi = $this->choice('Welke PBI wil je laten zien?', $keuzes);

            if ($pbi === 'Stoppen') {
                return self::SUCCESS;
            }

            $flows = $pbis[$pbi];
            $titels = array_keys($flows);
            $titels[] = 'Terug';
            $flow = $this->choice('Welke unhappy flow?', $titels);

            if ($flow === 'Terug') {
                continue;
            }

            $this->toon($pbi, $flow, $flows[$flow]);
        }
    }

    /** Maakt de demo-database aan als hij nog niet bestaat. */
    private function maakDatabase(): void
    {
        $instellingen = config('database.connections.mysql');
        $pdo = new PDO(
            "mysql:host={$instellingen['host']};port={$instellingen['port']}",
            $instellingen['username'],
            $instellingen['password']
        );
        $pdo->exec('CREATE DATABASE IF NOT EXISTS '.self::DATABASE.' CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
    }

    /** Begint elke flow met een schone database: tabellen, procedures, behandelingen en medewerkers. */
    private function basis(): void
    {
        $this->line('<fg=gray>Demo-database wordt klaargezet...</>');
        $this->callSilently('migrate:fresh', ['--force' => true]);
        $this->callSilently('db:seed', ['--class' => BehandelingSeeder::class, '--force' => true]);
        $this->callSilently('db:seed', ['--class' => MedewerkerSeeder::class, '--force' => true]);
    }

    private function toon(string $pbi, string $flow, callable $klaarzetten): void
    {
        $this->basis();
        $stap = $klaarzetten();

        $this->newLine();
        $this->line("<options=bold>{$pbi}</>");
        $this->line("<fg=red;options=bold>{$flow}</>");
        $this->newLine();

        if (isset($stap['inloggen'])) {
            $this->line('<options=bold>Inloggen als:</> '.$stap['inloggen'].'  (wachtwoord '.self::WACHTWOORD.')');
        } else {
            $this->line('<options=bold>Inloggen:</> niet nodig (log eerst uit als je nog bent ingelogd)');
        }
        $this->line('<options=bold>Open:</>         '.self::URL.$stap['open']);
        $this->newLine();
        $this->line('<options=bold>Doe dit:</>');
        foreach ($stap['doe'] as $nummer => $regel) {
            $this->line('  '.($nummer + 1).'. '.$regel);
        }

        if (isset($stap['kapot'])) {
            DB::statement("RENAME TABLE {$stap['kapot']} TO {$stap['kapot']}_weg");
            $this->newLine();
            $this->warn("  De tabel {$stap['kapot']} is nu 'kapot' (hernoemd). Zo doen we een databasefout na.");
        }

        if (isset($stap['tussendoor'])) {
            $this->newLine();
            $this->ask($stap['tussendoor']['vraag'].' Druk dan hier op Enter');
            ($stap['tussendoor']['actie'])();
            $this->info('  '.$stap['tussendoor']['klaar']);
        }

        $this->newLine();
        $this->line('<options=bold>Je ziet:</>');
        foreach ((array) $stap['ziet'] as $regel) {
            $this->line("  <fg=green>{$regel}</>");
        }
        $this->newLine();

        $this->ask('Klaar met laten zien? Druk op Enter om terug te gaan naar het menu');

        if (isset($stap['kapot'])) {
            DB::statement("RENAME TABLE {$stap['kapot']}_weg TO {$stap['kapot']}");
            $this->info("  De tabel {$stap['kapot']} is weer hersteld.");
        }

        if (isset($stap['controle'])) {
            $this->info('  Controle in de database: '.($stap['controle'])());
        }
    }

    // ---------------------------------------------------------------
    // Hulpjes om testdata te maken
    // ---------------------------------------------------------------

    private function id(string $email): int
    {
        return User::where('email', $email)->value('id');
    }

    /** Maakt een patiëntaccount met patiëntgegevens; geeft het patiëntnummer terug. */
    private function patient(string $naam, string $email): int
    {
        $gebruiker = new User(['name' => $naam, 'email' => $email, 'password' => self::WACHTWOORD]);
        $gebruiker->rol = 'patient';
        $gebruiker->save();

        return DB::table('patienten')->insertGetId([
            'user_id' => $gebruiker->id,
            'geboortedatum' => '1990-05-01',
            'telefoonnummer' => '0612345678',
            'adres' => 'Demostraat 1',
            'postcode' => '1234 AB',
            'woonplaats' => 'Utrecht',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function tijdslot(string $email, Carbon $datum, string $begintijd): int
    {
        return DB::table('tijdsloten')->insertGetId([
            'tandarts_id' => $this->id($email),
            'datum' => $datum->format('Y-m-d'),
            'begintijd' => $begintijd,
            'eindtijd' => Carbon::parse($begintijd)->addMinutes(30)->format('H:i'),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function afspraak(int $patientId, int $tijdslotId, string $behandeling = 'Controle'): int
    {
        return DB::table('afspraken')->insertGetId([
            'patient_id' => $patientId,
            'tijdslot_id' => $tijdslotId,
            'behandeling_id' => $this->behandeling($behandeling),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function uitgevoerd(int $afspraakId, string $behandeling = 'Controle'): void
    {
        DB::table('uitgevoerde_behandelingen')->insert([
            'afspraak_id' => $afspraakId,
            'behandeling_id' => $this->behandeling($behandeling),
            'prijs' => DB::table('behandelingen')->where('naam', $behandeling)->value('prijs'),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function behandeling(string $naam): int
    {
        return DB::table('behandelingen')->where('naam', $naam)->value('id');
    }

    private function factuur(string $nummer, int $patientId, Carbon $datum, string $status): void
    {
        DB::table('facturen')->insert([
            'factuurnummer' => $nummer,
            'patient_id' => $patientId,
            'factuurdatum' => $datum->format('Y-m-d'),
            'vervaldatum' => $datum->copy()->addDays(14)->format('Y-m-d'),
            'totaalbedrag' => 45,
            'status' => $status,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    /** Piet heeft gisteren een controle gehad bij Sanne die nog gefactureerd moet worden. */
    private function pietMetOpenBehandeling(): int
    {
        $piet = $this->patient('Piet Jansen', 'piet@smilepro.test');
        $afspraak = $this->afspraak($piet, $this->tijdslot('sanne@smilepro.test', Carbon::yesterday(), '09:00'));
        $this->uitgevoerd($afspraak);

        return $piet;
    }

    // ---------------------------------------------------------------
    // Alle unhappy flows, precies zoals in de user stories
    // ---------------------------------------------------------------

    private function pbis(): array
    {
        $morgen = Carbon::tomorrow();
        $gisteren = Carbon::yesterday();
        $piet = 'piet@smilepro.test';
        $sanne = 'sanne@smilepro.test';
        $lotte = 'lotte@smilepro.test';

        return [
            'PBI 01 - Homepagina maken' => [
                'Unhappy flow 1: Niet-actieve behandeling wordt niet getoond' => function () {
                    DB::table('behandelingen')->where('naam', 'Orthodontie')->update(['is_actief' => 0]);

                    return [
                        'open' => '/',
                        'doe' => ['Kijk bij "Onze behandelingen".', 'Orthodontie staat in de database, maar op niet-actief.'],
                        'ziet' => 'Alle behandelingen behalve Orthodontie.',
                    ];
                },
                'Unhappy flow 2: Geen behandelingen beschikbaar' => function () {
                    DB::table('behandelingen')->update(['is_actief' => 0]);

                    return [
                        'open' => '/',
                        'doe' => ['Alle behandelingen staan op niet-actief. Kijk bij "Onze behandelingen".'],
                        'ziet' => '"Er staan op dit moment geen behandelingen online."',
                    ];
                },
                'Unhappy flow 3: Database niet bereikbaar' => fn () => [
                    'open' => '/',
                    'doe' => ['Vernieuw de homepagina.'],
                    'kapot' => 'behandelingen',
                    'ziet' => ['"De behandelingen kunnen op dit moment niet worden geladen. Probeer het later opnieuw."', 'De rest van de homepagina werkt gewoon.'],
                ],
            ],

            'PBI 02 - Dashboard omgeving' => [
                'Unhappy flow 1: Dashboard openen zonder in te loggen' => fn () => [
                    'open' => '/dashboard',
                    'doe' => ['Open het adres zonder ingelogd te zijn.', "Log in als {$lotte} (wachtwoord ".self::WACHTWOORD.').'],
                    'ziet' => ['Eerst de inlogpagina.', 'Na het inloggen kom je alsnog op het dashboard.'],
                ],
            ],

            'PBI 03 - Inloggen' => [
                'Unhappy flow 1: Fout wachtwoord of onbekend e-mailadres' => function () use ($piet) {
                    $this->patient('Piet Jansen', $piet);

                    return [
                        'open' => '/inloggen',
                        'doe' => ["Vul {$piet} in met wachtwoord fout123 en klik op Inloggen.", 'Probeer ook onbekend@smilepro.test.'],
                        'ziet' => ['"Het e-mailadres of het wachtwoord klopt niet."', 'Het e-mailadres blijft ingevuld.'],
                    ];
                },
                'Unhappy flow 2: Te veel inlogpogingen' => function () use ($piet) {
                    $this->patient('Piet Jansen', $piet);

                    return [
                        'open' => '/inloggen',
                        'doe' => ["Log 6 keer in met {$piet} en wachtwoord fout123."],
                        'ziet' => '"Te veel inlogpogingen. Probeer het over ... seconden opnieuw."',
                    ];
                },
                'Unhappy flow 3: Database niet bereikbaar' => function () use ($piet) {
                    $this->patient('Piet Jansen', $piet);

                    return [
                        'open' => '/inloggen',
                        'doe' => ["Log in met {$piet} en wachtwoord ".self::WACHTWOORD.'.'],
                        'kapot' => 'users',
                        'ziet' => ['"Inloggen is op dit moment niet mogelijk. Probeer het later opnieuw."', 'Geen foutpagina met SQL.'],
                    ];
                },
            ],

            'PBI 04 - Uitloggen' => [
                'Unhappy flow 1: Na uitloggen een beveiligde pagina openen' => function () use ($piet) {
                    $this->patient('Piet Jansen', $piet);

                    return [
                        'inloggen' => $piet,
                        'open' => '/dashboard',
                        'doe' => ['Klik rechtsboven op Uitloggen.', 'Klik op de terugknop van de browser, of typ /dashboard in de adresbalk.'],
                        'ziet' => 'Je wordt naar de inlogpagina gestuurd.',
                    ];
                },
                'Unhappy flow 2: Uitloggen via een link van een andere site (zonder CSRF-token)' => function () use ($piet) {
                    $this->patient('Piet Jansen', $piet);

                    return [
                        'inloggen' => $piet,
                        'open' => '/dashboard',
                        'doe' => [
                            'Rechtsklik op de knop Uitloggen > Inspecteren.',
                            'Verwijder in het formulier de regel <input type="hidden" name="_token" ...> (Delete).',
                            'Klik op Uitloggen.',
                            'Open daarna weer '.self::URL.'/dashboard.',
                        ],
                        'ziet' => ['Foutcode 419 (Page Expired): het verzoek wordt geweigerd.', 'Je bent nog steeds ingelogd.'],
                    ];
                },
                'Unhappy flow 3: Uitloggen via de adresbalk (GET)' => function () use ($piet) {
                    $this->patient('Piet Jansen', $piet);

                    return [
                        'inloggen' => $piet,
                        'open' => '/uitloggen',
                        'doe' => ['Typ het adres hierboven in de adresbalk.', 'Ga daarna naar '.self::URL.'/dashboard.'],
                        'ziet' => ['Foutcode 405 (Method Not Allowed): uitloggen kan alleen via de knop.', 'Je bent nog steeds ingelogd.'],
                    ];
                },
            ],

            'PBI 05 - Dashboard per rol na inloggen' => [
                'Unhappy flow 1: Pagina van een andere rol openen' => function () use ($piet) {
                    $this->patient('Piet Jansen', $piet);

                    return [
                        'inloggen' => $piet,
                        'open' => '/agenda',
                        'doe' => ['Een patiënt opent de agenda van de tandarts.'],
                        'ziet' => 'Foutcode 403: "U heeft geen toegang tot deze pagina."',
                    ];
                },
                'Unhappy flow 2: Rol nog zonder onderdelen' => fn () => [
                    'inloggen' => $lotte,
                    'open' => '/dashboard',
                    'doe' => [
                        "Zet in config/dashboard.php bij 'assistent' de lijst tijdelijk leeg.",
                        'Vernieuw het dashboard.',
                        'Zet de lijst daarna terug.',
                    ],
                    'ziet' => '"Voor uw rol staan nog geen onderdelen klaar."',
                ],
            ],

            'PBI 06 - Registreren als patiënt' => [
                'Unhappy flow 1: E-mailadres hoort al bij een account' => function () use ($piet) {
                    $this->patient('Piet Jansen', $piet);

                    return [
                        'open' => '/registreren',
                        'doe' => ["Vul alles in met e-mailadres {$piet} en klik op Account aanmaken."],
                        'ziet' => ['Bij het e-mailadres: "Dit e-mailadres is al in gebruik."', 'Er wordt geen account en geen patiënt opgeslagen.'],
                    ];
                },
                'Unhappy flow 2: Geboortedatum in de toekomst' => fn () => [
                    'open' => '/registreren',
                    'doe' => ['Vul alles in met een geboortedatum in de toekomst en klik op Account aanmaken.'],
                    'ziet' => ['"Uw geboortedatum moet in het verleden liggen."', 'Je andere gegevens blijven ingevuld.'],
                ],
                'Unhappy flow 3: Opslaan mislukt halverwege' => fn () => [
                    'open' => '/registreren',
                    'doe' => ['Vul alles in met e-mailadres nieuw@smilepro.test en klik op Account aanmaken.'],
                    'kapot' => 'patienten',
                    'ziet' => ['"Uw account kon niet worden aangemaakt. Probeer het later opnieuw."', 'Ook het account is niet opgeslagen (de controle hieronder laat 0 zien).'],
                    'controle' => fn () => DB::table('users')->where('email', 'nieuw@smilepro.test')->count().' account(s) met nieuw@smilepro.test',
                ],
            ],

            'PBI 07 - Patiëntgegevens inzien' => [
                'Unhappy flow 1: Patiënt zonder afspraken' => function () use ($sanne) {
                    $kees = $this->patient('Kees de Boer', 'kees@smilepro.test');

                    return [
                        'inloggen' => $sanne,
                        'open' => "/patienten/{$kees}",
                        'doe' => ['Kees heeft nog geen afspraken.'],
                        'ziet' => ['"Er zijn nog geen behandelingen bij deze patiënt geregistreerd."', '"Deze patiënt heeft nog geen afspraken."'],
                    ];
                },
                'Unhappy flow 2: Patiënt bestaat niet' => fn () => [
                    'inloggen' => $sanne,
                    'open' => '/patienten/99999',
                    'doe' => ['Patiënt 99999 bestaat niet.'],
                    'ziet' => 'De pagina "Pagina niet gevonden" (404).',
                ],
                'Unhappy flow 3: Ophalen mislukt' => function () use ($piet, $lotte) {
                    $pietId = $this->patient('Piet Jansen', $piet);

                    return [
                        'inloggen' => $lotte,
                        'open' => "/patienten/{$pietId}",
                        'doe' => ['Open de gegevens van Piet.'],
                        'kapot' => 'afspraken',
                        'ziet' => 'Terug in het patiëntenoverzicht met "De gegevens van deze patiënt kunnen op dit moment niet worden geladen. Probeer het later opnieuw."',
                    ];
                },
                'Unhappy flow 4: Patiënt bekijkt gegevens van een ander' => function () use ($piet) {
                    $this->patient('Piet Jansen', $piet);
                    $anna = $this->patient('Anna de Wit', 'anna@smilepro.test');

                    return [
                        'inloggen' => $piet,
                        'open' => "/patienten/{$anna}",
                        'doe' => ['Piet probeert de gegevens van Anna te openen.'],
                        'ziet' => 'Foutcode 403.',
                    ];
                },
            ],

            'PBI 08 - Patiënten overzicht' => [
                'Unhappy flow 1: Niets gevonden' => function () use ($piet, $lotte) {
                    $this->patient('Piet Jansen', $piet);

                    return [
                        'inloggen' => $lotte,
                        'open' => '/patienten',
                        'doe' => ['Zoek op xyz.'],
                        'ziet' => '"Er is geen patiënt gevonden met "xyz" in de naam of als patiëntnummer."',
                    ];
                },
                'Unhappy flow 2: Nog geen patiënten' => fn () => [
                    'inloggen' => $lotte,
                    'open' => '/patienten',
                    'doe' => ['Er staat nog geen enkele patiënt in de database.'],
                    'ziet' => '"Er zijn nog geen patiënten geregistreerd." en geen tabel.',
                ],
                'Unhappy flow 3: Ophalen mislukt' => function () use ($piet, $lotte) {
                    $this->patient('Piet Jansen', $piet);

                    return [
                        'inloggen' => $lotte,
                        'open' => '/patienten',
                        'doe' => ['Vernieuw het patiëntenoverzicht.'],
                        'kapot' => 'patienten',
                        'ziet' => '"De patiënten kunnen op dit moment niet worden geladen. Probeer het later opnieuw."',
                    ];
                },
                'Unhappy flow 4: Patiënt opent het overzicht' => function () use ($piet) {
                    $this->patient('Piet Jansen', $piet);

                    return [
                        'inloggen' => $piet,
                        'open' => '/patienten',
                        'doe' => ['Een patiënt typt het adres van het patiëntenoverzicht.'],
                        'ziet' => 'Foutcode 403, geen gegevens van andere patiënten.',
                    ];
                },
            ],

            'PBI 09 - Vrije tijden bekijken' => [
                'Unhappy flow 1: Bezette en verlopen tijden' => function () use ($piet, $sanne, $morgen, $gisteren) {
                    $this->patient('Piet Jansen', $piet);
                    $anna = $this->patient('Anna de Wit', 'anna@smilepro.test');
                    $this->tijdslot($sanne, $morgen, '09:00');
                    $this->afspraak($anna, $this->tijdslot($sanne, $morgen, '14:00'));
                    $this->tijdslot($sanne, $gisteren, '11:00');

                    return [
                        'inloggen' => $piet,
                        'open' => '/vrije-tijden',
                        'doe' => ['In de database staan 3 tijdsloten van Sanne: morgen 09:00 (vrij), morgen 14:00 (bezet door Anna) en gisteren 11:00 (voorbij).'],
                        'ziet' => 'Alleen morgen 09:00. Het bezette en het verlopen tijdslot staan er niet.',
                    ];
                },
                'Unhappy flow 2: Geen vrije tijden' => function () use ($piet) {
                    $this->patient('Piet Jansen', $piet);

                    return [
                        'inloggen' => $piet,
                        'open' => '/vrije-tijden',
                        'doe' => ['Er staan geen tijdsloten in de database.'],
                        'ziet' => '"Er zijn op dit moment geen vrije tijden. Probeer het later opnieuw of bel de praktijk."',
                    ];
                },
                'Unhappy flow 3: Ophalen mislukt' => function () use ($piet) {
                    $this->patient('Piet Jansen', $piet);

                    return [
                        'inloggen' => $piet,
                        'open' => '/vrije-tijden',
                        'doe' => ['Vernieuw de pagina Vrije tijden.'],
                        'kapot' => 'tijdsloten',
                        'ziet' => ['"De vrije tijden kunnen op dit moment niet worden geladen. Probeer het later opnieuw."', 'De technische fout staat in storage/logs/laravel.log.'],
                    ];
                },
            ],

            'PBI 10 - Afspraak maken' => [
                'Unhappy flow 1: Tijdslot is intussen bezet' => function () use ($piet, $sanne, $morgen) {
                    $this->patient('Piet Jansen', $piet);
                    $anna = $this->patient('Anna de Wit', 'anna@smilepro.test');
                    $tijdslot = $this->tijdslot($sanne, $morgen, '09:00');

                    return [
                        'inloggen' => $piet,
                        'open' => "/afspraken/maken/{$tijdslot}",
                        'doe' => ['Kies een behandeling, maar klik nog NIET op Afspraak bevestigen.', 'Klik daarna op Afspraak bevestigen.'],
                        'tussendoor' => [
                            'vraag' => 'Staat het formulier open?',
                            'actie' => fn () => $this->afspraak($anna, $tijdslot),
                            'klaar' => 'Anna heeft dit tijdslot nu net gekozen. Klik nu in de browser op Afspraak bevestigen.',
                        ],
                        'ziet' => ['"Dit tijdstip is net door iemand anders gekozen. Kies een ander moment."', 'Er wordt geen tweede afspraak op dit tijdslot opgeslagen.'],
                        'controle' => fn () => DB::table('afspraken')->where('tijdslot_id', $tijdslot)->count().' afspraak op dit tijdslot',
                    ];
                },
                'Unhappy flow 2: Al een afspraak op hetzelfde moment' => function () use ($piet, $sanne, $morgen) {
                    $pietId = $this->patient('Piet Jansen', $piet);
                    $this->afspraak($pietId, $this->tijdslot($sanne, $morgen, '09:00'));
                    $this->tijdslot('noor@smilepro.test', $morgen, '09:00');

                    return [
                        'inloggen' => $piet,
                        'open' => '/vrije-tijden',
                        'doe' => ['Piet heeft morgen om 09:00 al een afspraak bij Sanne.', 'Kies morgen 09:00 bij Noor, kies een behandeling en klik op Afspraak bevestigen.'],
                        'ziet' => '"U heeft op dit moment al een afspraak. Kies een ander moment."',
                    ];
                },
                'Unhappy flow 3: Tijdslot bestaat niet of is voorbij' => function () use ($piet, $sanne, $gisteren) {
                    $this->patient('Piet Jansen', $piet);
                    $voorbij = $this->tijdslot($sanne, $gisteren, '09:00');

                    return [
                        'inloggen' => $piet,
                        'open' => '/afspraken/maken/99999',
                        'doe' => ['Open het adres hierboven (tijdslot bestaat niet).', 'Open daarna '.self::URL."/afspraken/maken/{$voorbij} (tijdslot van gisteren)."],
                        'ziet' => ['"Dit tijdstip bestaat niet (meer). Kies een ander moment."', '"Dit tijdstip is al voorbij. Kies een ander moment."'],
                    ];
                },
                'Unhappy flow 4: Behandeling die niet meer actief is' => function () use ($piet, $sanne, $morgen) {
                    $this->patient('Piet Jansen', $piet);
                    $tijdslot = $this->tijdslot($sanne, $morgen, '09:00');

                    return [
                        'inloggen' => $piet,
                        'open' => "/afspraken/maken/{$tijdslot}",
                        'doe' => ['Kies de behandeling Orthodontie, maar klik nog NIET op Afspraak bevestigen.', 'Klik daarna op Afspraak bevestigen.'],
                        'tussendoor' => [
                            'vraag' => 'Staat Orthodontie gekozen?',
                            'actie' => fn () => DB::table('behandelingen')->where('naam', 'Orthodontie')->update(['is_actief' => 0]),
                            'klaar' => 'De praktijk heeft Orthodontie nu uitgezet. Klik nu in de browser op Afspraak bevestigen.',
                        ],
                        'ziet' => '"Deze behandeling kunt u niet kiezen. Kies een andere behandeling."',
                    ];
                },
            ],

            'PBI 11 - Beschikbaarheid instellen' => [
                'Unhappy flow 1: Tijden overlappen met eerder ingestelde tijden' => function () use ($sanne, $morgen) {
                    foreach (['09:00', '09:30', '10:00', '10:30', '11:00', '11:30'] as $tijd) {
                        $this->tijdslot($sanne, $morgen, $tijd);
                    }

                    return [
                        'inloggen' => $sanne,
                        'open' => '/beschikbaarheid',
                        'doe' => ['Sanne staat morgen al van 09:00 tot 12:00 in de agenda.', 'Kies morgen ('.$morgen->format('d-m-Y').'), van 10:00 tot 13:00, en klik op Opslaan.'],
                        'ziet' => ['"U heeft op deze dag al tijden ingesteld die hiermee overlappen."', 'Er wordt geen enkel tijdslot opgeslagen.'],
                        'controle' => fn () => DB::table('tijdsloten')->count().' tijdsloten (was 6)',
                    ];
                },
                'Unhappy flow 2: Datum of tijd is al voorbij' => fn () => [
                    'inloggen' => $sanne,
                    'open' => '/beschikbaarheid',
                    'doe' => [
                        'Kies vandaag, van 08:00 tot 08:30, en klik op Opslaan (dit werkt als het nu later is dan 08:00).',
                        'Een datum in het verleden: Rechtsklik op het datumveld > Inspecteren, haal min="..." weg, kies gisteren en klik op Opslaan.',
                    ],
                    'ziet' => ['"Deze tijd is vandaag al voorbij. Kies een latere begintijd."', '"Kies vandaag of een datum in de toekomst."'],
                ],
                'Unhappy flow 3: Pagina openen zonder de rol tandarts' => function () use ($piet) {
                    $this->patient('Piet Jansen', $piet);

                    return [
                        'inloggen' => $piet.' (of lotte@smilepro.test)',
                        'open' => '/beschikbaarheid',
                        'doe' => ['Een patiënt of assistent opent de pagina van de tandarts.'],
                        'ziet' => 'Foutcode 403: "U heeft geen toegang tot deze pagina."',
                    ];
                },
            ],

            'PBI 12 - Agenda bekijken' => [
                'Unhappy flow 1: Week zonder beschikbaarheid' => fn () => [
                    'inloggen' => $sanne,
                    'open' => '/agenda',
                    'doe' => ['Sanne heeft geen tijdsloten in deze week.'],
                    'ziet' => '"U heeft in deze week geen beschikbaarheid ingesteld." met een link naar Beschikbaarheid instellen.',
                ],
                'Unhappy flow 2: Ongeldige week in het adres' => fn () => [
                    'inloggen' => $sanne,
                    'open' => '/agenda?week=geen-datum',
                    'doe' => ['Open het adres hierboven.'],
                    'ziet' => 'De huidige week met "Deze week bestaat niet. U ziet nu de huidige week."',
                ],
                'Unhappy flow 3: Afspraken van een andere tandarts' => function () use ($sanne, $morgen) {
                    $anna = $this->patient('Anna de Wit', 'anna@smilepro.test');
                    $this->tijdslot($sanne, $morgen, '09:00');
                    $this->afspraak($anna, $this->tijdslot('noor@smilepro.test', $morgen, '10:00'));

                    return [
                        'inloggen' => $sanne,
                        'open' => '/agenda?week='.$morgen->format('Y-m-d'),
                        'doe' => ['Anna heeft morgen om 10:00 een afspraak bij Noor (een andere tandarts).'],
                        'ziet' => 'Alleen Sanne\'s eigen tijdslot (09:00, Vrij). Anna en 10:00 staan er niet.',
                    ];
                },
            ],

            'PBI 13 - Behandeling registreren' => [
                'Unhappy flow 1: Dezelfde behandeling nog een keer' => function () use ($sanne, $piet, $gisteren) {
                    $pietId = $this->patient('Piet Jansen', $piet);
                    $afspraak = $this->afspraak($pietId, $this->tijdslot($sanne, $gisteren, '09:00'));
                    $this->uitgevoerd($afspraak);

                    return [
                        'inloggen' => $sanne,
                        'open' => "/behandeling-registreren/{$afspraak}",
                        'doe' => ['Controle staat al onder "Al geregistreerd".', 'Kies Controle en klik op Opslaan.'],
                        'ziet' => ['"Deze behandeling is bij deze afspraak al geregistreerd."', 'Er wordt niets dubbel opgeslagen.'],
                    ];
                },
                'Unhappy flow 2: Afspraak is nog niet begonnen' => function () use ($sanne, $piet, $morgen) {
                    $pietId = $this->patient('Piet Jansen', $piet);
                    $afspraak = $this->afspraak($pietId, $this->tijdslot($sanne, $morgen, '09:00'));

                    return [
                        'inloggen' => $sanne,
                        'open' => "/behandeling-registreren/{$afspraak}",
                        'doe' => ['Deze afspraak is pas morgen.'],
                        'ziet' => '"U kunt een behandeling pas registreren als de afspraak is begonnen."',
                    ];
                },
                'Unhappy flow 3: Afspraak van een andere tandarts' => function () use ($sanne, $piet, $gisteren) {
                    $pietId = $this->patient('Piet Jansen', $piet);
                    $afspraak = $this->afspraak($pietId, $this->tijdslot('noor@smilepro.test', $gisteren, '09:00'));

                    return [
                        'inloggen' => $sanne,
                        'open' => "/behandeling-registreren/{$afspraak}",
                        'doe' => ['Dit is een afspraak van Noor, niet van Sanne.'],
                        'ziet' => 'De pagina "Pagina niet gevonden" (404).',
                    ];
                },
            ],

            'PBI 14 - Behandelingen overzicht' => [
                'Unhappy flow 1: Nog niets geregistreerd' => fn () => [
                    'inloggen' => $lotte,
                    'open' => '/behandelingen/overzicht',
                    'doe' => ['Er is nog geen behandeling geregistreerd.'],
                    'ziet' => '"Er zijn nog geen behandelingen geregistreerd."',
                ],
                'Unhappy flow 2: Ophalen mislukt' => function () use ($lotte) {
                    $this->pietMetOpenBehandeling();

                    return [
                        'inloggen' => $lotte,
                        'open' => '/behandelingen/overzicht',
                        'doe' => ['Vernieuw het behandelingenoverzicht.'],
                        'kapot' => 'uitgevoerde_behandelingen',
                        'ziet' => '"De behandelingen kunnen op dit moment niet worden geladen. Probeer het later opnieuw."',
                    ];
                },
                'Unhappy flow 3: Andere rol' => fn () => [
                    'inloggen' => $sanne,
                    'open' => '/behandelingen/overzicht',
                    'doe' => ['Een tandarts opent de pagina van de assistent.'],
                    'ziet' => 'Foutcode 403.',
                ],
            ],

            'PBI 15 - Facturen overzicht' => [
                'Unhappy flow 1: Nog geen facturen' => function () use ($piet) {
                    $this->patient('Piet Jansen', $piet);

                    return [
                        'inloggen' => $piet,
                        'open' => '/mijn-facturen',
                        'doe' => ['Piet heeft nog geen factuur.'],
                        'ziet' => '"U heeft nog geen facturen."',
                    ];
                },
                'Unhappy flow 2: Ophalen mislukt' => function () use ($piet) {
                    $this->patient('Piet Jansen', $piet);

                    return [
                        'inloggen' => $piet,
                        'open' => '/mijn-facturen',
                        'doe' => ['Vernieuw Mijn facturen.'],
                        'kapot' => 'facturen',
                        'ziet' => '"Uw facturen kunnen op dit moment niet worden geladen. Probeer het later opnieuw."',
                    ];
                },
                'Unhappy flow 3: Medewerker opent de pagina' => fn () => [
                    'inloggen' => $lotte,
                    'open' => '/mijn-facturen',
                    'doe' => ['Een assistent opent de facturen-pagina van de patiënt.'],
                    'ziet' => 'Foutcode 403.',
                ],
            ],

            'PBI 16 - Factuur aanmaken' => [
                'Unhappy flow 1: Niets te factureren' => fn () => [
                    'inloggen' => $lotte,
                    'open' => '/facturen/aanmaken',
                    'doe' => ['Er zijn geen behandelingen die nog gefactureerd moeten worden.'],
                    'ziet' => '"Er zijn geen behandelingen die nog gefactureerd moeten worden."',
                ],
                'Unhappy flow 2: Collega heeft de factuur net gemaakt' => function () use ($lotte) {
                    $pietId = $this->pietMetOpenBehandeling();

                    return [
                        'inloggen' => $lotte,
                        'open' => '/facturen/aanmaken',
                        'doe' => ['Je ziet Piet met 1 behandeling. Klik nog NIET op Factuur aanmaken.', 'Klik daarna bij Piet op Factuur aanmaken.'],
                        'tussendoor' => [
                            'vraag' => 'Zie je Piet staan?',
                            'actie' => fn () => Factuur::maakAan($pietId, Carbon::today()),
                            'klaar' => 'Een collega heeft de factuur van Piet nu net gemaakt. Klik nu in de browser op Factuur aanmaken.',
                        ],
                        'ziet' => ['De stored procedure weigert met SQLSTATE 45000:', '"Deze patiënt heeft geen behandelingen die nog gefactureerd moeten worden."'],
                        'controle' => fn () => DB::table('facturen')->count().' factuur in de database (geen tweede)',
                    ];
                },
                'Unhappy flow 3: Factuurnummer bestaat al' => function () use ($lotte) {
                    $this->pietMetOpenBehandeling();
                    $anna = $this->patient('Anna de Wit', 'anna@smilepro.test');
                    $nummer = 'F'.now()->year.'-0001';
                    // Datum vorig jaar: de procedure telt hem niet mee en kiest dus ook dit nummer
                    $this->factuur($nummer, $anna, Carbon::today()->subYear(), 'betaald');

                    return [
                        'inloggen' => $lotte,
                        'open' => '/facturen/aanmaken',
                        'doe' => ["Factuurnummer {$nummer} staat al in de database.", 'Klik bij Piet op Factuur aanmaken.'],
                        'ziet' => ['De UNIQUE-constraint weigert, alles wordt teruggedraaid (ROLLBACK):', '"Er werd tegelijk een andere factuur gemaakt. Probeer het nog een keer."'],
                        'controle' => fn () => DB::table('uitgevoerde_behandelingen')->whereNull('factuur_id')->count().' behandeling staat nog open (niet half gefactureerd)',
                    ];
                },
                'Unhappy flow 4: Andere rol' => fn () => [
                    'inloggen' => $sanne,
                    'open' => '/facturen/aanmaken',
                    'doe' => ['Een tandarts opent de pagina van de assistent.'],
                    'ziet' => 'Foutcode 403.',
                ],
            ],

            'PBI 17 - Openstaande facturen bekijken' => [
                'Unhappy flow 1: Alles betaald' => function () use ($lotte) {
                    $anna = $this->patient('Anna de Wit', 'anna@smilepro.test');
                    $this->factuur('F'.now()->year.'-0001', $anna, Carbon::today()->subDays(20), 'betaald');

                    return [
                        'inloggen' => $lotte,
                        'open' => '/facturen/openstaand',
                        'doe' => ['Er staat alleen een betaalde factuur in de database.'],
                        'ziet' => '"Er zijn geen openstaande facturen. Alles is betaald."',
                    ];
                },
                'Unhappy flow 2: Ophalen mislukt' => fn () => [
                    'inloggen' => $lotte,
                    'open' => '/facturen/openstaand',
                    'doe' => ['Vernieuw Openstaande facturen.'],
                    'kapot' => 'facturen',
                    'ziet' => '"De facturen kunnen op dit moment niet worden geladen. Probeer het later opnieuw."',
                ],
                'Unhappy flow 3: Andere rol' => fn () => [
                    'inloggen' => $sanne,
                    'open' => '/facturen/openstaand',
                    'doe' => ['Een tandarts opent de pagina van de assistent.'],
                    'ziet' => 'Foutcode 403.',
                ],
            ],
        ];
    }
}
