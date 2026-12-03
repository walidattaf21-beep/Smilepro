# PBI Beschikbaarheid instellen – testplan en verdediging

## PBI

**User story**
Als tandarts wil ik per dag instellen van hoe laat tot hoe laat ik beschikbaar ben, zodat patiënten alleen op die momenten een afspraak bij mij kunnen maken.

**Acceptatiecriteria**

```gherkin
Scenario: Beschikbaarheid instellen (happy)
  Gegeven ik ben ingelogd als tandarts
  Wanneer ik een datum in de toekomst kies met een begintijd en een latere eindtijd
  Dan worden er tijdsloten van 30 minuten opgeslagen tussen die tijden
  En zie ik "Er zijn <aantal> tijdsloten toegevoegd op <dag>, van <begintijd> tot <eindtijd>."

Scenario: Tijden overlappen met eerder ingestelde tijden (unhappy)
  Gegeven ik heb op een dag al tijden ingesteld
  Wanneer ik op die dag tijden kies die daar (deels) mee overlappen
  Dan zie ik "U heeft op deze dag al tijden ingesteld die hiermee overlappen."
  En wordt er geen enkel tijdslot opgeslagen

Scenario: Datum of tijd is al voorbij (unhappy)
  Gegeven ik ben ingelogd als tandarts
  Wanneer ik een datum in het verleden kies, of vandaag een begintijd die al voorbij is
  Dan zie ik een melding dat ik een moment in de toekomst moet kiezen
  En wordt er niets opgeslagen

Scenario: Pagina openen zonder de rol tandarts (unhappy)
  Gegeven ik ben ingelogd als patiënt of assistent
  Wanneer ik het adres van deze pagina open
  Dan krijg ik foutcode 403 met "U heeft geen toegang tot deze pagina."
```

---

## Database

**Nieuwe tabel `tijdsloten`** (migration `2026_12_03_000003_create_tijdsloten_table.php`)

| Kolom | Datatype | Lengte | NULL | Sleutel | Omschrijving |
|-------|----------|--------|------|---------|--------------|
| id | BIGINT UNSIGNED | - | nee | PK | Nummer van het tijdslot |
| tandarts_id | BIGINT UNSIGNED | - | nee | FK → users.id, UNIQUE (samen met datum en begintijd) | De tandarts. ON DELETE CASCADE |
| datum | DATE | - | nee | UNIQUE (samen) | Dag van het tijdslot |
| begintijd | TIME | - | nee | UNIQUE (samen) | Begin, bijvoorbeeld 09:00 |
| eindtijd | TIME | - | nee | - | Eind, 30 minuten later |
| created_at, updated_at | TIMESTAMP | - | ja | - | Door Laravel ingevuld |

- **Relatie:** `users` (tandarts) 1 – 0..N `tijdsloten`.
- **Controle op overlap:** `Tijdslot::heeftOverlap()` telt de tijdsloten van deze tandarts op die dag die beginnen vóór de nieuwe eindtijd en eindigen ná de nieuwe begintijd.
- **Vangnet:** de UNIQUE (tandarts_id, datum, begintijd) houdt een dubbel tijdslot tegen, ook als twee verzoeken tegelijk binnenkomen.
- **Geen stored procedure:** het zijn een paar INSERTs in één transactie, en de berekening van de blokken van 30 minuten is in PHP (`maakTijdsloten()`) makkelijker uit te leggen.
- **Tijdzone:** in `config/app.php` staat nu `Europe/Amsterdam`, zodat "vandaag" en "al voorbij" kloppen met de Nederlandse tijd.

---

## Testplan en testrapport

| Nr | Scenario | Stappen | Testdata (situatie) | Verwacht resultaat | Werkelijk resultaat | Geslaagd ja/nee | Opmerking |
|----|----------|---------|---------------------|--------------------|---------------------|-----------------|-----------|
| 1 | Beschikbaarheid instellen (happy) | Log in als tandarts, ga naar "Beschikbaarheid", kies morgen van 09:00 tot 10:30 | Een dag zonder ingestelde tijden | "Er zijn 3 tijdsloten toegevoegd op <dag>, van 09:00 tot 10:30." In `tijdsloten` staan 09:00-09:30, 09:30-10:00 en 10:00-10:30 met jouw `tandarts_id`. | | | |
| 2 | Aansluitende tijden (happy) | Kies daarna dezelfde dag van 10:30 tot 11:00 | Sluit precies aan op test 1 | "Er is 1 tijdslot toegevoegd ..." Aansluiten is geen overlap. | | | |
| 3 | Overlap (unhappy) | Kies dezelfde dag van 10:00 tot 11:00 | Valt deels over test 1 | "U heeft op deze dag al tijden ingesteld die hiermee overlappen." Het aantal regels in `tijdsloten` blijft gelijk. | | | |
| 4 | Andere tandarts, zelfde tijd (happy) | Log in als de andere tandarts en kies dezelfde dag van 09:00 tot 10:00 | Een andere tandarts | Opgeslagen: overlap telt alleen binnen de tijden van één tandarts. | | | |
| 5 | Eindtijd vóór begintijd (unhappy) | Kies Van 12:00 en Tot 11:00 | Eindtijd vroeger dan begintijd | "De eindtijd moet later zijn dan de begintijd." | | | |
| 6 | Datum in het verleden (unhappy) | Kies gisteren (haal `min` weg via DevTools) | Een datum vóór vandaag | "Kies vandaag of een datum in de toekomst." | | | |
| 7 | Vandaag, tijd al voorbij (unhappy) | Kies vandaag met een begintijd die al geweest is | Een tijd vóór nu | "Deze tijd is vandaag al voorbij. Kies een latere begintijd." | | | |
| 8 | Tijd die niet in de lijst staat (unhappy) | Verander via DevTools de waarde van een optie in 09:15 en verstuur | Een tijd buiten de lijst | "Kies een begintijd uit de lijst." | | | |
| 9 | Lege velden (unhappy) | Klik op "Tijden toevoegen" zonder iets te kiezen | Alles leeg | "Kies een datum.", "Kies een begintijd." en "Kies een eindtijd." | | | |
| 10 | Andere rol (unhappy) | Log in als assistent of patiënt en open `/beschikbaarheid` | Geen tandarts | Foutcode 403 "Geen toegang". Als gast: doorgestuurd naar de inlogpagina. | | | |
| 11 | Dubbel tijdslot (unhappy, database) | Voer een INSERT uit in `tijdsloten` met dezelfde tandarts, datum en begintijd als een bestaande regel | Bestaat al | MySQL weigert met "Duplicate entry" (UNIQUE). | | | |
| 12 | Responsive | Open de pagina op 375px en op 1280px breed | Ingelogd als tandarts | Mobiel: datum, Van en Tot onder elkaar, de knop over de hele breedte. Vanaf 640px staan Van en Tot naast elkaar. Een foutmelding onder het ene veld rekt het andere niet uit. | | | |

### Afwijkingen en verbeterpunten

Vul hier na het testen in:
- Welke test(s) niet slaagden: het nummer, wat je zag en wat je had verwacht.
- Wat je hebt aangepast om het op te lossen, en in welk bestand.
- Verbeterpunten die je wel zag maar niet in deze PBI hebt opgelost.

---

## Verdediging

### 1. Flow

1. Het formulier stuurt een POST naar `/beschikbaarheid`. De route zit in een groep met `auth` en `rol:tandarts` en gaat naar `BeschikbaarheidController@store`.
2. `BeschikbaarheidController::store()` maakt `new Store()` aan en geeft het resultaat terug.
3. `app/Providers/Beschikbaarheden/Store.php` → `store()` controleert de datum, de tijden (alleen uit de lijst in `config/praktijk.php`) en of de eindtijd na de begintijd ligt.
4. Daarna kijkt `Tijdslot::heeftOverlap()` in de database of deze tandarts op die dag al tijden heeft die overlappen.
5. `maakTijdsloten()` knipt de tijd in blokken van 30 minuten, en `Tijdslot::voegToe()` slaat ze in één transactie op.
6. Een redirect terug naar het formulier, met een succesmelding met het aantal tijdsloten.

### 2. Keuzes onderbouwd

- **Tijdsloten van 30 minuten in de database:** een afspraak kan later naar precies één tijdslot verwijzen. Zo kan de database met een UNIQUE voorkomen dat één tijdslot twee afspraken krijgt (dubbele boekingen waren het probleem van SmilePro).
- **Kiezen uit een lijst en `Rule::in()` op de server:** alleen hele en halve uren binnen de openingstijden, dus de blokken van 30 minuten sluiten altijd op elkaar aan.
- **Controle op overlap vóór het opslaan, UNIQUE als vangnet:** de query geeft een duidelijke melding, de constraint houdt ook gelijktijdige verzoeken tegen.
- **Transactie in `Tijdslot::voegToe()`:** van één beschikbaarheid wordt alles of niets opgeslagen.
- **Tijden in `config/praktijk.php`:** wil de praktijk eerder open, dan pas je dat op één plek aan.

### 3. Vragen die de docent kan stellen

**Hoe werkt de controle op overlap?**
Twee blokken overlappen als het bestaande blok begint vóór de nieuwe eindtijd én eindigt ná de nieuwe begintijd. Dat staat als `begintijd < ? AND eindtijd > ?` in de query.

**Waarom is aansluiten (10:30 tot 11:00 na 10:00 tot 10:30) geen overlap?**
Omdat de vergelijking `<` en `>` gebruikt, niet `<=` en `>=`. Een blok dat eindigt om 10:30 en een blok dat begint om 10:30 raken elkaar alleen.

**Wat gebeurt er als iemand via DevTools 09:15 kiest?**
`Rule::in(config('praktijk.tijden'))` keurt die tijd af met "Kies een begintijd uit de lijst." De keuzelijst is alleen gemak.

**Waarom staat de tijdzone nu op Europe/Amsterdam?**
Standaard rekent Laravel in UTC, een uur achter op Nederland. Dan zou een tijd van 09:30 om 10:00 's ochtends nog "in de toekomst" zijn.

**Wat doet de UNIQUE over drie kolommen?**
De combinatie van tandarts, datum en begintijd mag maar één keer voorkomen. Een andere tandarts mag wel hetzelfde tijdslot hebben.

**Waarom staat `maakTijdsloten()` in de provider en niet in het model?**
Het is rekenwerk en geen database-actie. Het model doet alleen de queries (`heeftOverlap()` en `voegToe()`).

### 4. Oefenwijzigingen (zelf oefenen, geen oplossing)

1. **Laat de praktijk om 07:30 opengaan in plaats van 08:00.**
   Hint: `config/praktijk.php`.
2. **Sta alleen beschikbaarheid toe tot maximaal 3 maanden vooruit.**
   Hint: de regel voor `datum` en een nieuwe melding in `app/Providers/Beschikbaarheden/Store.php`.
