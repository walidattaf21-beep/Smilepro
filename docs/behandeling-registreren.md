# PBI Behandeling registreren – testplan en verdediging

## PBI

**User story**
Als tandarts wil ik bij een afspraak vastleggen welke behandeling ik heb uitgevoerd, zodat het dossier van de patiënt klopt en de assistent er een factuur van kan maken.

**Acceptatiecriteria**

```gherkin
Scenario: Behandeling registreren (happy)
  Gegeven ik ben ingelogd als tandarts en een afspraak in mijn agenda is begonnen
  Wanneer ik bij die afspraak op "Behandeling registreren" klik, een behandeling kies en opsla
  Dan wordt de behandeling met de huidige prijs uit de database opgeslagen
  En zie ik "<behandeling> is geregistreerd bij de afspraak van <patiënt>."
  En staat de behandeling onder "Al geregistreerd"

Scenario: Dezelfde behandeling nog een keer (unhappy)
  Gegeven een behandeling is al bij deze afspraak geregistreerd
  Wanneer ik dezelfde behandeling nog een keer registreer
  Dan zie ik "Deze behandeling is bij deze afspraak al geregistreerd."
  En wordt er niets dubbel opgeslagen

Scenario: Afspraak is nog niet begonnen (unhappy)
  Gegeven een afspraak ligt in de toekomst
  Wanneer ik voor die afspraak een behandeling probeer te registreren
  Dan zie ik "U kunt een behandeling pas registreren als de afspraak is begonnen."

Scenario: Afspraak van een andere tandarts (unhappy)
  Gegeven een afspraak hoort bij een andere tandarts of bestaat niet
  Wanneer ik het adres van die afspraak open
  Dan zie ik de pagina "Pagina niet gevonden" (404)
```

---

## Database

**Wijziging tabel `behandelingen`** (migration `2026_12_03_000007_...`): nieuwe kolom `prijs` DECIMAL(8,2) NOT NULL, standaard 0. De `BehandelingSeeder` vult de prijzen en gebruikt nu `updateOrCreate`.

**Nieuwe tabel `uitgevoerde_behandelingen`** (migration `2026_12_03_000008_...`)

| Kolom | Datatype | Lengte | NULL | Sleutel | Omschrijving |
|-------|----------|--------|------|---------|--------------|
| id | BIGINT UNSIGNED | - | nee | PK | Nummer van de registratie |
| afspraak_id | BIGINT UNSIGNED | - | nee | FK → afspraken.id, UNIQUE (samen met behandeling_id) | ON DELETE RESTRICT |
| behandeling_id | BIGINT UNSIGNED | - | nee | FK → behandelingen.id, UNIQUE (samen) | ON DELETE RESTRICT |
| prijs | DECIMAL(8,2) | - | nee | - | Prijs op het moment van de behandeling |
| opmerking | VARCHAR | 1000 | ja | - | Notitie voor het dossier |
| created_at, updated_at | TIMESTAMP | - | ja | - | Door Laravel ingevuld |

- **Relaties:** `afspraken` 1 – 0..N `uitgevoerde_behandelingen`, `behandelingen` 1 – 0..N `uitgevoerde_behandelingen`.
- **UNIQUE (afspraak_id, behandeling_id):** bij één afspraak kunnen meerdere behandelingen, maar elke behandeling maar één keer.
- **`Afspraak::getAfspraakVanTandarts()`:** vier INNER JOINs (`tijdsloten`, `patienten`, `users`, `behandelingen`) en `WHERE t.tandarts_id = ?`, zodat een tandarts alleen zijn eigen afspraken kan openen.
- **Geen stored procedure:** één INSERT met een controle vooraf. De UNIQUE-constraint is het vangnet.

---

## Testplan en testrapport

Testdata: een afspraak die al begonnen is. Via de site kan dat niet (afspraken liggen altijd in de toekomst), dus maak hem in phpMyAdmin:
`INSERT INTO tijdsloten (tandarts_id, datum, begintijd, eindtijd) VALUES (<id tandarts>, CURDATE(), '08:00', '08:30');`
`INSERT INTO afspraken (patient_id, tijdslot_id, behandeling_id) VALUES (<id patiënt>, LAST_INSERT_ID(), 2);`
Maak daarnaast via de site een afspraak voor morgen.

| Nr | Scenario | Stappen | Testdata (situatie) | Verwacht resultaat | Werkelijk resultaat | Geslaagd ja/nee | Opmerking |
|----|----------|---------|---------------------|--------------------|---------------------|-----------------|-----------|
| 1 | Link in de agenda | Log in als tandarts en open de agenda | Afspraak van vanochtend en afspraak van morgen | Alleen bij de afspraak van vanochtend staat "Behandeling registreren". | | | Na 08:00 testen |
| 2 | Behandeling registreren (happy) | Klik op "Behandeling registreren", laat de geplande behandeling staan, typ een opmerking en sla op | Begonnen afspraak zonder registraties | "Vulling is geregistreerd bij de afspraak van <patiënt>." Onder "Al geregistreerd" staan Vulling, € 75,00 en de opmerking. In `uitgevoerde_behandelingen` staat de prijs uit `behandelingen`. | | | |
| 3 | Tweede behandeling (happy) | Registreer bij dezelfde afspraak ook Controle | Andere behandeling, zelfde afspraak | Opgeslagen; onder "Al geregistreerd" staan nu twee regels. | | | |
| 4 | Dezelfde behandeling nog een keer (unhappy) | Registreer Vulling nog een keer | Al geregistreerd | "Deze behandeling is bij deze afspraak al geregistreerd." Geen extra regel in de tabel. | | | |
| 5 | Geen behandeling gekozen (unhappy) | Kies "Kies een behandeling" en sla op | Leeg | "Kies de behandeling die u heeft uitgevoerd." | | | |
| 6 | Opmerking te lang (unhappy) | Plak een tekst van meer dan 1000 tekens (haal `maxlength` weg via DevTools) | Te lange opmerking | "De opmerking mag maximaal 1000 tekens lang zijn." | | | |
| 7 | Afspraak nog niet begonnen (unhappy) | Typ `/behandeling-registreren/<id van de afspraak van morgen>` | Afspraak in de toekomst | Je komt in de agenda (week van die afspraak) met "U kunt een behandeling pas registreren als de afspraak is begonnen." | | | |
| 8 | Prijs aanpassen in het formulier (unhappy) | Voeg via DevTools een veld `prijs` met waarde 1 toe en sla op | Gesjoemelde prijs | De opgeslagen prijs is de prijs uit `behandelingen`, niet 1. | | | |
| 9 | Afspraak van een andere tandarts (unhappy) | Log in als de andere tandarts en open het adres uit test 2 | Afspraak hoort niet bij jou | "Pagina niet gevonden" (404). | | | |
| 10 | Afspraak bestaat niet (unhappy) | Typ `/behandeling-registreren/99999` | Onbekend id | "Pagina niet gevonden" (404). | | | |
| 11 | Andere rol (unhappy) | Log in als patiënt en open het adres uit test 2 | Geen tandarts | Foutcode 403 "Geen toegang". | | | |
| 12 | Dubbele registratie (unhappy, database) | Voer een INSERT uit met dezelfde `afspraak_id` en `behandeling_id` als test 2 | Bestaat al | MySQL weigert met "Duplicate entry" (UNIQUE). | | | |
| 13 | Responsive | Open de pagina op 375px en op 1280px breed | Afspraak met registraties | Mobiel: patiënt, afspraak en gepland onder elkaar, knoppen over de hele breedte. Desktop: die drie naast elkaar, prijs rechts naast de behandeling. | | | |

### Afwijkingen en verbeterpunten

Vul hier na het testen in:
- Welke test(s) niet slaagden: het nummer, wat je zag en wat je had verwacht.
- Wat je hebt aangepast om het op te lossen, en in welk bestand.
- Verbeterpunten die je wel zag maar niet in deze PBI hebt opgelost.

---

## Verdediging

### 1. Flow

1. In de agenda zet `Agendas\Index` bij elke afspraak `isBegonnen`. Alleen dan toont de view de link naar `/behandeling-registreren/{afspraak}`.
2. De route (groep `rol:tandarts`) gaat naar `UitgevoerdeBehandelingController@create`, en die geeft het afspraak-id en het id van de ingelogde tandarts aan `UitgevoerdeBehandelingen\Create`.
3. `Create::create()` haalt de afspraak op met `Afspraak::getAfspraakVanTandarts()` (404 als die er niet is of van een ander is), controleert of hij begonnen is en haalt de al geregistreerde behandelingen op.
4. Het formulier stuurt een POST naar `UitgevoerdeBehandelingController@store`, en die roept `UitgevoerdeBehandelingen\Store` aan.
5. `Store::store()` controleert de invoer, doet dezelfde controles op de afspraak, haalt de prijs op met `Behandeling::find()` en slaat op met `UitgevoerdeBehandeling::create()`.
6. Terug naar hetzelfde formulier met een succesmelding, zodat de tandarts nog een behandeling kan toevoegen.

### 2. Keuzes onderbouwd

- **Prijs opslaan bij de registratie:** verandert de praktijk later de prijs, dan klopt een oude factuur nog steeds.
- **Prijs uit de database, niet uit het formulier:** niemand kan de prijs aanpassen via DevTools.
- **404 bij een afspraak van een andere tandarts:** zo verraad je niet eens dat die afspraak bestaat.
- **DECIMAL voor geld:** FLOAT kan afrondingsfouten geven (0,1 + 0,2 is dan niet precies 0,3).
- **Een aparte tabel in plaats van een kolom bij `afspraken`:** bij één afspraak kunnen meerdere behandelingen horen.

### 3. Vragen die de docent kan stellen

**Waarom is een UNIQUE over twee kolommen hier handig?**
Meerdere behandelingen per afspraak mag, maar dezelfde behandeling twee keer bij één afspraak niet. Alleen de combinatie moet uniek zijn.

**Hoe voorkom je dat tandarts B iets registreert bij een afspraak van tandarts A?**
`getAfspraakVanTandarts()` filtert op `t.tandarts_id = ?` met het id van de ingelogde gebruiker. Vindt hij niets, dan volgt een 404, ook als B het id in het formulier aanpast.

**Waarom registreren pas als de afspraak begonnen is?**
Je kunt niet vastleggen wat er gedaan is bij een afspraak die nog moet komen. De controle staat zowel in Create als in Store.

**Waarom staat de geplande behandeling al geselecteerd?**
`old('behandeling_id', $afspraak->behandeling_id)` gebruikt eerst wat er na een fout was ingevuld, en anders de geplande behandeling. Meestal klopt die, dus de tandarts hoeft minder te doen.

**Waarom `updateOrCreate` in de seeder?**
Zo kun je de seeder opnieuw draaien om de prijzen toe te voegen, zonder dat de UNIQUE op `naam` een fout geeft.

### 4. Oefenwijzigingen (zelf oefenen, geen oplossing)

1. **Toon onder "Al geregistreerd" ook het totaalbedrag van de afspraak.**
   Hint: optellen in `app/Providers/UitgevoerdeBehandelingen/Create.php` en tonen in `resources/views/uitgevoerde-behandelingen/create.blade.php`.
2. **Maak de opmerking verplicht als de behandeling een wortelkanaalbehandeling is.**
   Hint: de regel `required_if` in `app/Providers/UitgevoerdeBehandelingen/Store.php`.
