# NEGATIVEEEEEEEEE – alle unhappy flows laten zien

In deze map staat per PBI een test die de unhappy flows van de user story nadoet.
De tests draaien op de database `smilepro_test`, nooit op `smilepro`. Je echte testdata blijft dus staan.

## Laten zien aan de docent (in de browser)

1. Dubbelklik op `DEMO.bat` in deze map.
2. Er opent een tweede zwart venster: dat is de demo-website. Laat het open.
3. Kies in het eerste venster een PBI (nummer + Enter) en daarna een unhappy flow.
4. Het menu zet de situatie klaar en zegt precies:
   - met welk account je inlogt (wachtwoord altijd `Welkom123`),
   - welk adres je opent (altijd `http://localhost:8001/...`),
   - wat je doet en welke melding de docent dan ziet.
5. Druk op Enter als je klaar bent. Is er een tabel "kapot" gemaakt, dan wordt die dan hersteld.

De demo gebruikt de database `smilepro_demo` (wordt vanzelf gemaakt). Elke flow begint met een schone database.
Je eigen website op `127.0.0.1:8000` en de database `smilepro` blijven onaangeraakt.

## Snel alles testen (in de terminal)

Typ in de terminal (in de map `p2`):

```
composer negatief
```

Of dubbelklik op `START.bat` in deze map.

## Eén PBI

Vervang `P06` door het nummer van de PBI:

```
composer negatief -- --filter P06
```

| Nr | PBI | Nr | PBI |
|----|-----|----|-----|
| P01 | Homepagina maken | P10 | Afspraak maken |
| P02 | Dashboard omgeving | P11 | Beschikbaarheid instellen |
| P03 | Inloggen | P12 | Agenda bekijken |
| P04 | Uitloggen | P13 | Behandeling registreren |
| P05 | Dashboard per rol na inloggen | P14 | Behandelingen overzicht |
| P06 | Registreren als patiënt | P15 | Facturen overzicht |
| P07 | Patiëntgegevens inzien | P16 | Factuur aanmaken |
| P08 | Patiënten overzicht | P17 | Openstaande facturen bekijken |
| P09 | Vrije tijden bekijken | | |

## Wat je ziet

Per PBI de unhappy flows met dezelfde naam en melding als in DevOps, bijvoorbeeld:

```
PBI 06 - Registreren als patiënt
 ✔ Unhappy flow 1: E-mailadres hoort al bij een account → "Dit e-mailadres is al in gebruik."
 ✔ Unhappy flow 2: Geboortedatum in de toekomst → "Uw geboortedatum moet in het verleden liggen."
 ✔ Unhappy flow 3: Opslaan mislukt halverwege → "Uw account kon niet worden aangemaakt. ..."
```

Een groen vinkje betekent: de app doet precies wat de unhappy flow zegt (de juiste melding, foutcode, of er wordt niets opgeslagen).

## Hoe werkt het (voor de verdediging)

- `NegatiefTestCase.php` maakt voor elke test een lege database en zet de tijd vast op maandag 7 december 2026, 12:00.
- Een databasefout wordt nagedaan door een tabel even een andere naam te geven (`RENAME TABLE`). Na de test krijgt hij zijn naam altijd terug.
- De tests gebruiken de echte stored procedures, UNIQUE- en CHECK-constraints van MySQL. Daarom draaien ze op MySQL en niet op SQLite.
- Bestaat `smilepro_test` niet, maak hem dan eerst aan in phpMyAdmin (leeg is goed: de tests maken zelf de tabellen).
