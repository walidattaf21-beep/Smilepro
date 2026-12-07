# PBI Openstaande facturen bekijken – testplan en verdediging

## PBI

**User story**
Als assistent wil ik zien welke facturen nog niet betaald zijn, zodat ik patiënten met een verlopen factuur op tijd een herinnering kan sturen.

**Acceptatiecriteria**

```gherkin
Scenario: Openstaande facturen bekijken (happy)
  Gegeven er zijn facturen met de status "open"
  Wanneer ik als assistent "Openstaande facturen" open
  Dan zie ik alleen de facturen die nog niet betaald zijn, de eerst vervallende bovenaan
  En zie ik per factuur het factuurnummer, de patiënt, de factuurdatum, de vervaldatum, het aantal behandelingen en het bedrag
  En zie ik bovenaan het aantal facturen en het totaalbedrag

Scenario: Verlopen factuur (happy)
  Gegeven de vervaldatum van een openstaande factuur is voorbij
  Wanneer ik "Openstaande facturen" open
  Dan staat bij die factuur "Verlopen" in het rood
  En zie ik bovenaan hoeveel facturen verlopen zijn

Scenario: Alles betaald (unhappy)
  Gegeven er is geen factuur met de status "open"
  Wanneer ik "Openstaande facturen" open
  Dan zie ik "Er zijn geen openstaande facturen. Alles is betaald."

Scenario: Ophalen mislukt (unhappy)
  Gegeven de database geeft een fout
  Wanneer ik "Openstaande facturen" open
  Dan zie ik "De facturen kunnen op dit moment niet worden geladen. Probeer het later opnieuw."

Scenario: Andere rol (unhappy)
  Gegeven ik ben ingelogd als tandarts of patiënt
  Wanneer ik het adres van "Openstaande facturen" open
  Dan krijg ik foutcode 403
```

---

## Database

Geen nieuwe tabel. De query staat in `Factuur::getOpenstaande()`:

```sql
SELECT f.id, f.factuurnummer, f.factuurdatum, f.vervaldatum, f.totaalbedrag,
       p.id AS patient_id, u.name AS patient, COUNT(ub.id) AS aantal_behandelingen
FROM facturen f
INNER JOIN patienten p ON p.id = f.patient_id
INNER JOIN users u ON u.id = p.user_id
LEFT JOIN uitgevoerde_behandelingen ub ON ub.factuur_id = f.id
WHERE f.status = 'open'
GROUP BY f.id, f.factuurnummer, f.factuurdatum, f.vervaldatum, f.totaalbedrag, p.id, u.name
ORDER BY f.vervaldatum, f.factuurnummer;
```

- **`WHERE f.status = 'open'`:** `status` is een ENUM met alleen 'open' en 'betaald', dus er kan geen andere waarde in staan.
- **`COUNT(ub.id)` met GROUP BY:** het aantal behandelingen op de factuur.
- **Verlopen wordt niet opgeslagen:** dat hangt af van de datum van vandaag. De provider vergelijkt de vervaldatum met `Carbon::today()`.

---

## Testplan en testrapport

Testdata: drie facturen gemaakt via "Factuur aanmaken". Maak er in phpMyAdmin één verlopen en één betaald:
`UPDATE facturen SET factuurdatum = CURDATE() - INTERVAL 30 DAY, vervaldatum = CURDATE() - INTERVAL 16 DAY WHERE id = 1;`
`UPDATE facturen SET status = 'betaald' WHERE id = 3;`

| Nr | Scenario | Stappen | Testdata (situatie) | Verwacht resultaat | Werkelijk resultaat | Geslaagd ja/nee | Opmerking |
|----|----------|---------|---------------------|--------------------|---------------------|-----------------|-----------|
| 1 | Geen facturen (unhappy) | Begin met `php artisan migrate:fresh --seed`, log in als assistent en klik op "Openstaande facturen" | Geen facturen | "Er zijn geen openstaande facturen. Alles is betaald." | | | |
| 2 | Overzicht (happy) | Maak de testdata en vernieuw de pagina | 1 verlopen, 1 open, 1 betaald | Twee facturen; de verlopen factuur staat bovenaan. Factuur 3 (betaald) staat er niet in. Bovenaan: "2 facturen, samen € <som> · 1 verlopen". | | | |
| 3 | Verlopen (happy) | Bekijk de status van factuur 1 | Vervaldatum voorbij | "Verlopen" in het rood. Factuur 2 heeft "Open". | | | |
| 4 | Vervalt vandaag (happy, grens) | `UPDATE facturen SET vervaldatum = CURDATE() WHERE id = 2;` en vernieuw | Vervaldatum is vandaag | Status "Open" (pas morgen verlopen). | | | |
| 5 | Alles betaald (unhappy) | `UPDATE facturen SET status = 'betaald';` en vernieuw | Geen open facturen | "Er zijn geen openstaande facturen. Alles is betaald." | | | |
| 6 | Link naar patiënt (happy) | Klik op de naam van een patiënt | - | Je komt bij de gegevens van die patiënt. | | | |
| 7 | Andere rol (unhappy) | Log in als tandarts en als patiënt en open `/facturen/openstaand` | Geen assistent | Foutcode 403 "Geen toegang". | | | |
| 8 | Databasefout (unhappy) | Voer uit: `RENAME TABLE facturen TO f_weg;` en vernieuw. Zet terug met `RENAME TABLE f_weg TO facturen;` | Tabel bestaat even niet | "De facturen kunnen op dit moment niet worden geladen. Probeer het later opnieuw." In de log: "Openstaande facturen ophalen mislukt." | | | |
| 9 | Responsive | Open de pagina op 375px en op 1280px breed | Twee facturen | Mobiel: per factuur een kaartje met het statuslabel onderaan. Desktop: een tabel die binnen het vlak past. | | | |

### Afwijkingen en verbeterpunten

Vul hier na het testen in:
- Welke test(s) niet slaagden: het nummer, wat je zag en wat je had verwacht.
- Wat je hebt aangepast om het op te lossen, en in welk bestand.
- Verbeterpunten die je wel zag maar niet in deze PBI hebt opgelost.

---

## Verdediging

### 1. Flow

1. Menu "Openstaande facturen" → `routes/web.php` → `/facturen/openstaand` → `OpenstaandeFactuurController@index` (groep `rol:assistent`).
2. `app/Providers/OpenstaandeFacturen/Index.php` → `index()` haalt de facturen op met `Factuur::getOpenstaande()` in een try/catch, zet per factuur `isVerlopen` en telt het totaal en het aantal verlopen.
3. `openstaande-facturen/index.blade.php` toont de telling en de tabel.

### 2. Keuzes onderbouwd

- **Een aparte controller `OpenstaandeFactuurController`:** de PBI is een eigen pagina met een eigen doel; zo blijft elke controller klein.
- **Eerst vervallend bovenaan:** de assistent moet die het eerst opvolgen.
- **Verlopen berekenen en niet opslaan:** een opgeslagen "verlopen" zou elke nacht bijgewerkt moeten worden. Zo klopt het altijd.
- **Rood label met de tekst "Verlopen":** de kleur valt op, de tekst zorgt dat het ook zonder kleur duidelijk is.

### 3. Vragen die de docent kan stellen

**Waarom `lt($vandaag)` en niet `lte`?**
Een factuur met vervaldatum vandaag mag vandaag nog betaald worden. Pas morgen is hij verlopen.

**Waarom staat er een LEFT JOIN bij `uitgevoerde_behandelingen`?**
Een factuur heeft altijd behandelingen (de stored procedure maakt hem alleen als die er zijn). Met een LEFT JOIN verdwijnt een factuur toch niet uit de lijst als er ooit iets mis is gegaan.

**Waarom kan een tandarts dit niet zien?**
Facturen zijn administratie; dat is in de casus de taak van de assistent.

### 4. Oefenwijzigingen (zelf oefenen, geen oplossing)

1. **Toon bij een verlopen factuur hoeveel dagen hij al verlopen is.**
   Hint: `diffInDays()` in `app/Providers/OpenstaandeFacturen/Index.php` en tonen in de view.
2. **Toon ook het e-mailadres van de patiënt, zodat de assistent een herinnering kan sturen.**
   Hint: `u.email` in de SELECT en de GROUP BY in `Factuur::getOpenstaande()`, en een kolom in de view.
