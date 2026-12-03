<?php

/*
|--------------------------------------------------------------------------
| Dashboardmenu per rol
|--------------------------------------------------------------------------
|
| Elke rol ziet in het dashboardmenu en op de dashboardpagina alleen de
| onderdelen die bij die rol horen. Een nieuw onderdeel voeg je hier toe:
|   route  = naam van de route in routes/web.php
|   actief = routes waarbij de menulink blauw wordt (* = alles wat zo begint)
|   titel  = tekst in het menu en op de tegel
|   tekst  = korte uitleg op de tegel
|
| Let op: het menu laat alleen zien wat bij een rol hoort. De echte
| beveiliging is de middleware 'rol:...' op de route zelf.
|
*/

return [
    'menu' => [
        'patient' => [],

        'tandarts' => [
            [
                'route' => 'beschikbaarheid.create',
                'actief' => 'beschikbaarheid.*',
                'titel' => 'Beschikbaarheid',
                'tekst' => 'Geef aan op welke dagen en tijden u afspraken kunt aannemen.',
            ],
        ],

        'assistent' => [],
    ],
];
