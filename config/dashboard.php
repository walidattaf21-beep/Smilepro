
<?php

/*
|--------------------------------------------------------------------------
| Dashboardmenu per rol
|--------------------------------------------------------------------------
|
| Elke rol ziet in het dashboardmenu alleen de onderdelen
| die bij die rol horen.
|
| route  = naam van de route in routes/web.php
| actief = route(s) waarbij de menulink blauw wordt
| titel  = tekst in het menu en op de tegel
| tekst  = korte uitleg op de tegel
|
| De echte beveiliging gebeurt via de middleware 'rol:...'.
|
*/

return [
    'menu' => [

        // PATIËNT
        'patient' => [
            [
                'route' => 'vrije-tijden.index',
                'actief' => ['vrije-tijden.*', 'afspraken.*'],
                'titel' => 'Vrije tijden',
                'tekst' => 'Bekijk wanneer een tandarts nog tijd voor u heeft.',
            ],
            [
                'route' => 'facturen.index',
                'actief' => 'facturen.index',
                'titel' => 'Mijn facturen',
                'tekst' => 'Bekijk uw facturen en of ze al betaald zijn.',
            ],
        ],

        // TANDARTS
        'tandarts' => [
            [
                'route' => 'agenda.index',
                'actief' => 'agenda.*',
                'titel' => 'Agenda',
                'tekst' => 'Bekijk per week uw afspraken en vrije tijden.',
            ],
            [
                'route' => 'beschikbaarheid.create',
                'actief' => 'beschikbaarheid.*',
                'titel' => 'Beschikbaarheid',
                'tekst' => 'Geef aan op welke dagen en tijden u afspraken kunt aannemen.',
            ],
            [
                'route' => 'patienten.index',
                'actief' => 'patienten.*',
                'titel' => 'Patiënten',
                'tekst' => 'Bekijk alle geregistreerde patiënten en hun gegevens.',
            ],
            [
                'route' => 'uitgevoerde-behandelingen.index',
                'actief' => 'uitgevoerde-behandelingen.*',
                'titel' => 'Behandelingen',
                'tekst' => 'Bekijk alle uitgevoerde behandelingen.',
            ],
        ],

        // ASSISTENT
        'assistent' => [
            [
                'route' => 'patienten.index',
                'actief' => 'patienten.*',
                'titel' => 'Patiënten',
                'tekst' => 'Bekijk alle geregistreerde patiënten en hun gegevens.',
            ],
            [
                'route' => 'uitgevoerde-behandelingen.index',
                'actief' => 'uitgevoerde-behandelingen.index',
                'titel' => 'Behandelingen',
                'tekst' => 'Bekijk alle uitgevoerde behandelingen en of ze al gefactureerd zijn.',
            ],
            [
                'route' => 'facturen.create',
                'actief' => ['facturen.create', 'facturen.store'],
                'titel' => 'Factuur aanmaken',
                'tekst' => 'Maak een factuur van de behandelingen die nog niet gefactureerd zijn.',
            ],
            [
                'route' => 'openstaande-facturen.index',
                'actief' => 'openstaande-facturen.*',
                'titel' => 'Openstaande facturen',
                'tekst' => 'Bekijk welke facturen nog betaald moeten worden en welke verlopen zijn.',
            ],
        ],
    ],
];
