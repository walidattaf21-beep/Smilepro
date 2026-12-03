<?php

/*
|--------------------------------------------------------------------------
| Instellingen van de praktijk
|--------------------------------------------------------------------------
|
| tijden: de begin- en eindtijden waaruit een tandarts kan kiezen bij
|         "Beschikbaarheid instellen" (de praktijk is open van 08:00 tot 18:00).
| duur_tijdslot: hoe lang één tijdslot (en dus één afspraak) duurt, in minuten.
| betaaltermijn_dagen: binnen hoeveel dagen na de factuurdatum een factuur betaald moet zijn.
|
*/

return [
    'tijden' => [
        '08:00', '08:30', '09:00', '09:30', '10:00', '10:30', '11:00', '11:30',
        '12:00', '12:30', '13:00', '13:30', '14:00', '14:30', '15:00', '15:30',
        '16:00', '16:30', '17:00', '17:30', '18:00',
    ],

    'duur_tijdslot' => 30,

    'betaaltermijn_dagen' => 14,
];
