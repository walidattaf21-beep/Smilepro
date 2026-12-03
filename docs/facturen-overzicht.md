# PBI Facturen overzicht – testplan en verdediging

## PBI

**User story**
Als patiënt wil ik mijn facturen kunnen bekijken, zodat ik weet wat ik nog moet betalen en vóór wanneer.

**Acceptatiecriteria**

```gherkin
Scenario: Mijn facturen bekijken (happy)
  Gegeven ik ben ingelogd als patiënt en er zijn facturen op mijn naam
  Wanneer ik "Mijn facturen" open
  Dan zie ik alleen mijn eigen facturen, de nieuwste bovenaan
  En zie ik per factuur het nummer, de factuurdatum, de datum waarvoor ik moet betalen, het aantal behandelingen, het bedrag en de status
  En zie ik bovenaan hoeveel ik in totaal nog moet betalen

Scenario: Status van een factuur (happy)
  Gegeven ik heb een betaalde, een openstaande en een verlopen factuur
  Wanneer ik "Mijn facturen" open
  Dan staat er "Betaald" in het groen, "Open" in het blauw en "Verlopen" in het rood

Scenario: Alles betaald (happy)
  Gegeven al mijn facturen zijn betaald
  Wanneer ik "Mijn facturen" open
  Dan zie ik "Alles is betaald. Dank u wel!"

Scenario: Nog geen facturen (unhappy)
  Gegeven er staat nog geen factuur op mijn naam
  Wanneer ik "Mijn facturen" open
  Dan zie ik "U heeft nog geen facturen."

Scenario: Ophalen mislukt (unhappy)
  Gegeven de database geeft een fout
  Wanneer ik "Mijn facturen" open
  Dan zie ik "Uw facturen kunnen op dit moment niet worden geladen. Probeer het later opnieuw."

Scenario: Medewerker opent de pagina (unhappy)
  Gegeven ik ben ingelogd als tandarts of assistent
  Wanneer ik het adres van "Mijn facturen" open
  Dan krijg ik foutcode 403
```

---

## Database

Geen nieuwe tabel. De query staat in `Factuur::getVanPatient($patientId)`:

```sql
SELECT f.id, f.factuurnummer, f.factuurdatum, f.vervaldatum, f.totaalbedrag, f.status,
       COUNT(ub.id) AS aantal_behandelingen
FROM facturen f
LEFT JOIN uitgevoerde_behandelingen ub ON ub.factuur_id = f.id
WHERE f.patient_id = ?
GROUP BY f.id, f.factuurnummer, f.factuurdatum, f.vervaldatum, f.totaalbedrag, f.status
ORDER BY f.factuurdatum DESC, f.factuurnummer DESC;
```

- **`WHERE f.patient_id = ?`:** het id komt van de ingelogde gebruiker (`$gebruiker->patient->id`), niet uit de URL. Een patiënt kan dus nooit de facturen van een ander zien.
- **`COUNT(ub.id)` met GROUP BY:** het aantal behandelingen op elke factuur.

---

## Testplan en testrapport

Testdata: maak als assistent drie facturen voor patiënt A en één voor patiënt B (zie het testplan van "Factuur aanmaken"). Pas daarna in phpMyAdmin aan:
`UPDATE facturen SET factuurdatum = CURDATE() - INTERVAL 40 DAY, vervaldatum = CURDATE() - INTERVAL 26 DAY, status = 'betaald' WHERE id = 1;`
`UPDATE facturen SET factuurdatum = CURDATE() - INTERVAL 20 DAY, vervaldatum = CURDATE() - INTERVAL 6 DAY WHERE id = 2;`

| Nr | Scenario | Stappen | Testdata (situatie) | Verwacht resultaat | Werkelijk resultaat | Geslaagd ja/nee | Opmerking |
|----|----------|---------|---------------------|--------------------|---------------------|-----------------|-----------|
| 1 | Nog geen facturen (unhappy) | Registreer een nieuwe patiënt en klik op "Mijn facturen" | Geen facturen | "U heeft nog geen facturen." | | | |
| 2 | Mijn facturen (happy) | Log in als patiënt A en klik op "Mijn facturen" | 3 facturen | Drie facturen, de nieuwste bovenaan. Bovenaan: "Nog te betalen: € <som van de twee niet betaalde>". | | | |
| 3 | Status (happy) | Bekijk de kolom Status | Betaald, verlopen, open | Factuur 1 "Betaald" (groen), factuur 2 "Verlopen" (rood), factuur 3 "Open" (blauw). | | | |
| 4 | Alleen eigen facturen (unhappy) | Log in als patiënt B | 1 factuur | Alleen de factuur van B; geen facturen van A. | | | |
| 5 | Alles betaald (happy) | `UPDATE facturen SET status = 'betaald' WHERE patient_id = <id van B>;` en vernieuw als B | Alles betaald | "Alles is betaald. Dank u wel!" | | | |
| 6 | Medewerker (unhappy) | Log in als assistent en als tandarts en open `/mijn-facturen` | Geen patiënt | Foutcode 403 "Geen toegang". | | | |
| 7 | Niet ingelogd (unhappy) | Log uit en open `/mijn-facturen` | Gast | Je komt op de inlogpagina. | | | |
| 8 | Databasefout (unhappy) | Voer uit: `RENAME TABLE uitgevoerde_behandelingen TO ub_weg;` en vernieuw. Zet terug met `RENAME TABLE ub_weg TO uitgevoerde_behandelingen;` | Tabel bestaat even niet | "Uw facturen kunnen op dit moment niet worden geladen. Probeer het later opnieuw." In de log: "Facturen van patiënt ophalen mislukt." | | | |
| 9 | Responsive | Open de pagina op 375px en op 1280px breed | 3 facturen | Mobiel: per factuur een kaartje met het statuslabel onderaan. Desktop: een tabel. | | | |

### Afwijkingen en verbeterpunten

Vul hier na het testen in:
- Welke test(s) niet slaagden: het nummer, wat je zag en wat je had verwacht.
- Wat je hebt aangepast om het op te lossen, en in welk bestand.
- Verbeterpunten die je wel zag maar niet in deze PBI hebt opgelost.

---

## Verdediging

### 1. Flow

1. Menu "Mijn facturen" → `routes/web.php` → `/mijn-facturen` → `FactuurController@index` (groep `rol:patient`).
2. `FactuurController::index()` geeft de ingelogde gebruiker aan `app/Providers/Facturen/Index.php`.
3. `Index::index()` pakt het patiënt-id van de gebruiker, haalt de facturen op met `Factuur::getVanPatient()` in een try/catch, bepaalt per factuur of hij verlopen is en telt wat nog betaald moet worden.
4. `facturen/index.blade.php` toont het bedrag en de tabel.

### 2. Keuzes onderbouwd

- **Patiënt-id uit de sessie, niet uit de URL:** met `/facturen/5` zou een patiënt een ander nummer kunnen proberen. Nu bestaat dat lek niet.
- **Verlopen alleen bij een open factuur:** een betaalde factuur is nooit verlopen, ook al is de vervaldatum voorbij.
- **Kolom "Betalen vóór" in plaats van "Vervaldatum":** dat woord kent een patiënt beter.
- **Drie kleuren met tekst:** de patiënt ziet in één oogopslag wat er nog moet; de tekst maakt het ook zonder kleur duidelijk.
- **Zelfde controller als factuur aanmaken (`FactuurController`):** index en create horen bij dezelfde resource, alleen voor een andere rol (andere route-groep).

### 3. Vragen die de docent kan stellen

**Hoe zorg je dat een patiënt alleen zijn eigen facturen ziet?**
Het id in de WHERE komt van `$gebruiker->patient->id`, de ingelogde gebruiker. Er staat geen id in de URL dat je kunt aanpassen.

**Waarom staat de check `$gebruiker->patient === null` erin?**
Bij registratie worden het account en de patiëntgegevens in één transactie opgeslagen, dus normaal kan dit niet. Mocht het toch gebeuren, dan krijgt de patiënt een melding in plaats van een foutpagina.

**Wat is het verschil met "Openstaande facturen"?**
Die pagina is voor de assistent en toont de open facturen van alle patiënten. Deze pagina toont alle facturen (ook betaalde) van één patiënt.

### 4. Oefenwijzigingen (zelf oefenen, geen oplossing)

1. **Toon bij een verlopen factuur de tekst "Betaal zo snel mogelijk".**
   Hint: in `resources/views/facturen/index.blade.php` bij `$factuur->isVerlopen`.
2. **Zet "Mijn facturen" ook als tegel met het bedrag dat nog betaald moet worden op het dashboard van de patiënt.**
   Hint: `app/Providers/Dashboards/Index.php` en `resources/views/dashboard/index.blade.php`.
