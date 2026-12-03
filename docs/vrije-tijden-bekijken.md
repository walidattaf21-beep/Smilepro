# PBI Vrije tijden bekijken – testplan en verdediging

## PBI

**User story**
Als patiënt wil ik zien op welke momenten een tandarts nog vrij is, zodat ik een moment kan kiezen dat mij uitkomt.

**Acceptatiecriteria**

```gherkin
Scenario: Vrije tijden bekijken (happy)
  Gegeven tandartsen hebben beschikbaarheid ingesteld
  Wanneer ik als patiënt de pagina Vrije tijden open
  Dan zie ik per dag de vrije tijdsloten met de begintijd, eindtijd en de naam van de tandarts
  En staan de dagen en tijden op volgorde

Scenario: Bezette en verlopen tijden (unhappy)
  Gegeven een tijdslot heeft al een afspraak, of het tijdslot is al voorbij
  Wanneer ik de pagina Vrije tijden open
  Dan zie ik dat tijdslot niet in de lijst

Scenario: Geen vrije tijden (unhappy)
  Gegeven er zijn geen vrije tijdsloten in de toekomst
  Wanneer ik de pagina Vrije tijden open
  Dan zie ik "Er zijn op dit moment geen vrije tijden. Probeer het later opnieuw of bel de praktijk."

Scenario: Ophalen mislukt (unhappy)
  Gegeven de database geeft een fout
  Wanneer ik de pagina Vrije tijden open
  Dan zie ik "De vrije tijden kunnen op dit moment niet worden geladen. Probeer het later opnieuw."
  En staat de technische fout in het logbestand
```

---

## Database

**Nieuwe tabel `afspraken`** (migration `2026_12_03_000004_create_afspraken_table.php`). Een tijdslot is vrij als er geen afspraak aan hangt, daarom komt deze tabel in deze PBI. De PBI Afspraak maken vult hem.

| Kolom | Datatype | Lengte | NULL | Sleutel | Omschrijving |
|-------|----------|--------|------|---------|--------------|
| id | BIGINT UNSIGNED | - | nee | PK | Nummer van de afspraak |
| patient_id | BIGINT UNSIGNED | - | nee | FK → patienten.id | ON DELETE RESTRICT |
| tijdslot_id | BIGINT UNSIGNED | - | nee | FK → tijdsloten.id, UNIQUE | ON DELETE RESTRICT. UNIQUE: één afspraak per tijdslot |
| behandeling_id | BIGINT UNSIGNED | - | nee | FK → behandelingen.id | ON DELETE RESTRICT |
| created_at, updated_at | TIMESTAMP | - | ja | - | Door Laravel ingevuld |

**Relaties:** `patienten` 1 – 0..N `afspraken`, `tijdsloten` 1 – 0..1 `afspraken`, `behandelingen` 1 – 0..N `afspraken`.

**Stored procedure `sp_get_vrije_tijdsloten(p_datum, p_tijd)`** (migration `2026_12_03_000005_...`)

```sql
SELECT t.id, t.datum, TIME_FORMAT(t.begintijd, '%H:%i') AS begintijd,
       TIME_FORMAT(t.eindtijd, '%H:%i') AS eindtijd, u.name AS tandarts
FROM tijdsloten t
INNER JOIN users u ON u.id = t.tandarts_id
LEFT JOIN afspraken a ON a.tijdslot_id = t.id
WHERE a.id IS NULL
  AND (t.datum > p_datum OR (t.datum = p_datum AND t.begintijd > p_tijd))
ORDER BY t.datum, t.begintijd, u.name;
```

- **INNER JOIN `users`:** de naam van de tandarts.
- **LEFT JOIN `afspraken` met `a.id IS NULL`:** houdt alleen tijdsloten over waar geen afspraak bij gevonden is.
- **Waarom wel een stored procedure:** de regel "wat telt als vrij" staat op één plek in de database. De PBI Afspraak maken gebruikt dezelfde regel.
- **Waarom PHP "nu" meegeeft:** dan gebruiken PHP en MySQL dezelfde klok, ook als de databaseserver in een andere tijdzone staat.

---

## Testplan en testrapport

**Snel testdata maken:** `php artisan db:seed --class=TijdslotSeeder` geeft alle tandartsen willekeurige beschikbaarheid voor de komende twee weken (werkdagen, een ochtend, middag of hele dag). Blokken die al bestaan worden overgeslagen, dus je kunt de seeder vaker draaien. `php artisan db:seed` draait hem ook mee.

Testdata: log als tandarts in en stel bij "Beschikbaarheid" een paar tijden in voor de komende dagen. Registreer daarna een patiënt.

| Nr | Scenario | Stappen | Testdata (situatie) | Verwacht resultaat | Werkelijk resultaat | Geslaagd ja/nee | Opmerking |
|----|----------|---------|---------------------|--------------------|---------------------|-----------------|-----------|
| 1 | Vrije tijden bekijken (happy) | Log in als patiënt en klik in het menu op "Vrije tijden" | Twee tandartsen met beschikbaarheid in de komende dagen | Per dag een kop ("Vrijdag 4 december") met daaronder de tijden en de naam van de tandarts. Dagen en tijden op volgorde. | | | |
| 2 | Bezet tijdslot (unhappy) | Voer uit: `INSERT INTO afspraken (patient_id, tijdslot_id, behandeling_id) VALUES (1, <id van een vrij tijdslot>, 1);` en vernieuw de pagina | Een tijdslot met een afspraak | Dat tijdslot staat niet meer in de lijst. De andere wel. | | | |
| 3 | Verlopen tijdslot (unhappy) | Voer uit: `INSERT INTO tijdsloten (tandarts_id, datum, begintijd, eindtijd) VALUES (1, CURDATE(), '08:00', '08:30');` (als het al na 08:00 is) en vernieuw | Een tijdslot van vandaag dat al voorbij is | Het tijdslot van 08:00 staat er niet in. | | | |
| 4 | Geen vrije tijden (unhappy) | Voer uit: `DELETE FROM afspraken; DELETE FROM tijdsloten;` en vernieuw | Geen tijdsloten | "Er zijn op dit moment geen vrije tijden. Probeer het later opnieuw of bel de praktijk." | | | |
| 5 | Databasefout (unhappy) | Voer uit: `DROP PROCEDURE sp_get_vrije_tijdsloten;` en vernieuw. Open daarna `storage/logs/laravel.log`. | De procedure bestaat niet | "De vrije tijden kunnen op dit moment niet worden geladen. Probeer het later opnieuw." Geen 500-pagina. In de log: "Vrije tijden ophalen mislukt." | | | Herstel met `php artisan migrate:refresh --path=database/migrations/2026_12_03_000005_create_sp_get_vrije_tijdsloten.php` |
| 6 | Andere rol (unhappy) | Log in als tandarts en open `/vrije-tijden` | Geen patiënt | Foutcode 403 "Geen toegang". | | | |
| 7 | Responsive | Open de pagina op 375px en op 1280px breed | Een paar dagen met tijden | Mobiel: tijdsloten onder elkaar, tijd links en tandarts rechts. Vanaf 640px staan de tijdsloten als kaartjes naast elkaar, met de tandarts onder de tijd. | | | |

### Afwijkingen en verbeterpunten

Vul hier na het testen in:
- Welke test(s) niet slaagden: het nummer, wat je zag en wat je had verwacht.
- Wat je hebt aangepast om het op te lossen, en in welk bestand.
- Verbeterpunten die je wel zag maar niet in deze PBI hebt opgelost.

---

## Verdediging

### 1. Flow

1. `routes/web.php` stuurt `/vrije-tijden` naar `VrijeTijdController@index`. De groep heeft `auth` en `rol:patient`.
2. `VrijeTijdController::index()` maakt `new Index()` aan en geeft het resultaat aan de view.
3. `app/Providers/VrijeTijden/Index.php` → `index()` roept het model aan binnen een try/catch, en zet de tijden per dag bij elkaar met `groupBy('datum')`.
4. `app/Models/Tijdslot.php` → `getVrijeTijdsloten()` voert `CALL sp_get_vrije_tijdsloten(?, ?)` uit met de datum en tijd van nu.
5. De procedure doet de JOINs en geeft alleen vrije tijdsloten in de toekomst terug.
6. `vrije-tijden/index.blade.php` toont per dag een kop met de tijdsloten, of de melding.

### 2. Keuzes onderbouwd

- **De tabel `afspraken` in deze PBI:** zonder afspraken kun je niet bepalen wat vrij is. De UNIQUE op `tijdslot_id` voorkomt later dubbele boekingen.
- **LEFT JOIN in plaats van `NOT IN (SELECT ...)`:** de LEFT JOIN zoekt bij elk tijdslot de afspraak. Waar er geen is, is `a.id` NULL en dat is precies "vrij".
- **Groeperen per dag in de provider:** de view hoeft dan alleen nog te tonen en bevat geen logica.
- **ON DELETE RESTRICT op `afspraken`:** een behandeling of patiënt met afspraken verwijderen kan niet, zodat afspraken nooit naar iets verwijzen dat niet meer bestaat.

### 3. Vragen die de docent kan stellen

**Wat is het verschil tussen de INNER JOIN en de LEFT JOIN in je procedure?**
INNER JOIN `users` geeft alleen regels waar een tandarts bij hoort. LEFT JOIN `afspraken` houdt álle tijdsloten, ook zonder afspraak; de kolommen van de afspraak zijn dan NULL.

**Hoe weet je dat een tijdslot vrij is?**
`WHERE a.id IS NULL`: de LEFT JOIN vond geen afspraak bij dat tijdslot.

**Waarom wel een stored procedure?**
De regel "vrij en in de toekomst" staat dan op één plek, en meerdere pagina's kunnen dezelfde procedure aanroepen.

**Waarom staat de JOIN niet in de controller?**
De controller geeft alleen door. Queries staan in het model (`Tijdslot::getVrijeTijdsloten()`), dat de procedure aanroept.

**Wat ziet de patiënt als de database uitvalt?**
De provider vangt de `QueryException` af, schrijft de fout met `Log::error()` naar het logbestand en geeft een Nederlandse melding door aan de view.

**Hoe komt "Vrijdag" met een hoofdletter?**
Carbon geeft de Nederlandse dagnaam (`translatedFormat('l j F')`), en in de CSS maakt `::first-letter` met `text-transform: uppercase` de eerste letter groot.

### 4. Oefenwijzigingen (zelf oefenen, geen oplossing)

1. **Toon alleen vrije tijden in de komende 4 weken.**
   Hint: een extra parameter en WHERE-regel in de stored procedure (nieuwe migration), en `Tijdslot::getVrijeTijdsloten()`.
2. **Verander de melding als er geen vrije tijden zijn.**
   Hint: `app/Providers/VrijeTijden/Index.php`.
