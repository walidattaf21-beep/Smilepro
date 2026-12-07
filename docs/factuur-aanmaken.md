# PBI Factuur aanmaken – testplan en verdediging

## PBI

**User story**
Als assistent wil ik van de uitgevoerde behandelingen van een patiënt een factuur maken, zodat de praktijk betaald krijgt voor het werk dat de tandarts heeft gedaan.

**Acceptatiecriteria**

```gherkin
Scenario: Factuur aanmaken (happy)
  Gegeven ik ben ingelogd als assistent
  En een patiënt heeft behandelingen die nog niet gefactureerd zijn
  Wanneer ik bij die patiënt op "Factuur aanmaken" klik
  Dan wordt één factuur gemaakt met alle open behandelingen van die patiënt
  En krijgt de factuur een uniek nummer, zoals F2026-0001
  En is het totaalbedrag de som van de opgeslagen prijzen
  En is de vervaldatum 14 dagen na de factuurdatum
  En zie ik "Factuur <nummer> is aangemaakt: € <bedrag>, te betalen vóór <datum>."

Scenario: Niets te factureren (unhappy)
  Gegeven er zijn geen behandelingen die nog gefactureerd moeten worden
  Wanneer ik de pagina "Factuur aanmaken" open
  Dan zie ik "Er zijn geen behandelingen die nog gefactureerd moeten worden."

Scenario: Collega heeft de factuur net gemaakt (unhappy)
  Gegeven de behandelingen van een patiënt staan al op een factuur
  Wanneer ik voor die patiënt nog een keer een factuur maak
  Dan weigert de stored procedure met SQLSTATE 45000
  En zie ik "Deze patiënt heeft geen behandelingen die nog gefactureerd moeten worden."
  En wordt er geen factuur gemaakt

Scenario: Factuurnummer bestaat al (unhappy)
  Gegeven het volgende factuurnummer staat al in de database
  Wanneer ik een factuur maak
  Dan weigert de UNIQUE-constraint de factuur en wordt alles teruggedraaid (ROLLBACK)
  En zie ik "Er werd tegelijk een andere factuur gemaakt. Probeer het nog een keer."

Scenario: Andere rol (unhappy)
  Gegeven ik ben ingelogd als tandarts of patiënt
  Wanneer ik het adres van "Factuur aanmaken" open
  Dan krijg ik foutcode 403
```

---

## Database

**Nieuwe tabel `facturen`** (migration `2026_12_03_000009_...`)

| Kolom | Datatype | Lengte | NULL | Sleutel | Omschrijving |
|-------|----------|--------|------|---------|--------------|
| id | BIGINT UNSIGNED | - | nee | PK | Nummer van de factuur in de database |
| factuurnummer | VARCHAR | 12 | nee | UNIQUE | Bijvoorbeeld F2026-0001 |
| patient_id | BIGINT UNSIGNED | - | nee | FK → patienten.id | ON DELETE RESTRICT |
| factuurdatum | DATE | - | nee | - | Dag waarop de factuur is gemaakt |
| vervaldatum | DATE | - | nee | CHECK ≥ factuurdatum | Uiterste betaaldatum |
| totaalbedrag | DECIMAL(8,2) | - | nee | CHECK ≥ 0 | Som van de behandelingen |
| status | ENUM('open','betaald') | - | nee | - | Standaard 'open' |
| created_at, updated_at | TIMESTAMP | - | ja | - | Door Laravel ingevuld |

**Wijziging `uitgevoerde_behandelingen`** (migration `2026_12_03_000010_...`): nieuwe kolom `factuur_id` BIGINT UNSIGNED, NULL toegestaan, FK → `facturen.id`, ON DELETE RESTRICT. NULL betekent: nog niet gefactureerd.

- **Relaties:** `patienten` 1 – 0..N `facturen`, `facturen` 1 – 1..N `uitgevoerde_behandelingen`.

**Stored procedure `sp_factuur_aanmaken(p_patient_id, p_factuurdatum, p_betaaltermijn)`** (migration `2026_12_03_000011_...`)

1. `START TRANSACTION`.
2. Telt de open behandelingen van de patiënt met `SELECT ... FOR UPDATE` (vergrendelt die regels).
3. Zijn het er 0: `SIGNAL SQLSTATE '45000'`.
4. Volgnummer = aantal facturen van dit jaar + 1; factuurnummer = `CONCAT('F', jaar, '-', LPAD(volgnummer, 4, '0'))`.
5. `INSERT` in `facturen`, daarna `UPDATE` van de behandelingen met het nieuwe `factuur_id`.
6. Totaalbedrag = `SUM(prijs)` van de gekoppelde behandelingen.
7. `COMMIT` en geeft de nieuwe factuur terug.
8. Bij elke fout: `EXIT HANDLER` doet `ROLLBACK` en `RESIGNAL`, zodat Laravel de fout krijgt en er niets half is opgeslagen.

**Query voor de lijst** in `UitgevoerdeBehandeling::getTeFactureren()`: vier INNER JOINs (`afspraken`, `tijdsloten`, `patienten`, `users`), `WHERE ub.factuur_id IS NULL`, `COUNT`, `SUM`, `MIN`/`MAX` van de datum en `GROUP BY` per patiënt.

---

## Testplan en testrapport

Testdata: twee patiënten met uitgevoerde behandelingen in het verleden (zie het testplan van "Behandeling registreren"). Patiënt A heeft er twee (Controle € 26,50 en Vulling € 75,00), patiënt B één (Gebitsreiniging € 62,00).

| Nr | Scenario | Stappen | Testdata (situatie) | Verwacht resultaat | Werkelijk resultaat | Geslaagd ja/nee | Opmerking |
|----|----------|---------|---------------------|--------------------|---------------------|-----------------|-----------|
| 1 | Niets te factureren (unhappy) | Begin met `php artisan migrate:fresh --seed`, log in als assistent en klik op "Factuur aanmaken" | Geen behandelingen | "Er zijn geen behandelingen die nog gefactureerd moeten worden." | | | |
| 2 | Lijst (happy) | Maak de testdata en vernieuw de pagina | A met 2, B met 1 behandeling | A: 2 behandelingen, € 101,50, met de periode van eerste tot laatste datum. B: 1 behandeling, € 62,00. | | | |
| 3 | Factuur aanmaken (happy) | Klik bij patiënt A op "Factuur aanmaken" | Patiënt A | "Factuur F2026-0001 is aangemaakt: € 101,50, te betalen vóór <vandaag + 14 dagen>." A staat niet meer in de lijst. In `facturen` staat status 'open'; beide behandelingen hebben `factuur_id` 1. | | | |
| 4 | Tweede factuur (happy) | Klik bij patiënt B op "Factuur aanmaken" | Patiënt B | Factuurnummer F2026-0002, € 62,00. | | | |
| 5 | Al gefactureerd (unhappy) | Open de pagina in twee tabbladen, maak in tab 1 een factuur voor een patiënt en klik daarna in tab 2 bij dezelfde patiënt | Collega was je voor | "Deze patiënt heeft geen behandelingen die nog gefactureerd moeten worden." Geen extra factuur. | | | |
| 6 | Patiënt bestaat niet (unhappy) | Verander via DevTools het verborgen veld `patient_id` in 99999 en klik | Onbekend id | "Deze patiënt bestaat niet (meer)." | | | |
| 7 | Patiënt leeg (unhappy) | Maak het verborgen veld `patient_id` leeg en klik | Leeg | "Kies de patiënt voor wie u een factuur wilt maken." | | | |
| 8 | Factuurnummer bestaat al (unhappy, database) | Voer uit: `INSERT INTO facturen (factuurnummer, patient_id, factuurdatum, vervaldatum, totaalbedrag) VALUES ('F2026-0003', 1, '2025-12-01', '2025-12-15', 1);` en maak daarna een factuur | Volgend nummer bestaat al | "Er werd tegelijk een andere factuur gemaakt. Probeer het nog een keer." Geen nieuwe factuur en de behandelingen hebben nog steeds `factuur_id` NULL (ROLLBACK). Verwijder de test-factuur daarna. | | | |
| 9 | CHECK-constraints (unhappy, database) | Voer een INSERT uit met een vervaldatum vóór de factuurdatum, en een met totaalbedrag -5 | Ongeldige waarden | MySQL weigert met "Check constraint 'chk_facturen_vervaldatum' is violated." en "... 'chk_facturen_totaalbedrag' ...". | | | |
| 10 | Patiënt verwijderen (unhappy, database) | Voer uit: `DELETE FROM patienten WHERE id = 1;` | Patiënt met factuur | MySQL weigert (foreign key, RESTRICT). | | | |
| 11 | Databasefout (unhappy) | Voer uit: `DROP PROCEDURE sp_factuur_aanmaken;` en maak een factuur. Zet terug met `php artisan migrate:refresh --path=database/migrations/2026_12_03_000011_create_sp_factuur_aanmaken.php` | Procedure bestaat niet | "De factuur kon niet worden aangemaakt. Probeer het later opnieuw." In de log: "Factuur aanmaken mislukt." | | | |
| 12 | Andere rol (unhappy) | Log in als tandarts en als patiënt en open `/facturen/aanmaken` | Geen assistent | Foutcode 403 "Geen toegang". | | | |
| 13 | Responsive | Open de pagina op 375px en op 1280px breed | Twee patiënten | Mobiel: per patiënt een kaartje met de knop over de hele breedte onderaan. Desktop: een tabel met de knop rechts in de rij. | | | |

### Afwijkingen en verbeterpunten

Vul hier na het testen in:
- Welke test(s) niet slaagden: het nummer, wat je zag en wat je had verwacht.
- Wat je hebt aangepast om het op te lossen, en in welk bestand.
- Verbeterpunten die je wel zag maar niet in deze PBI hebt opgelost.

---

## Verdediging

### 1. Flow

1. Menu "Factuur aanmaken" → `routes/web.php` → `/facturen/aanmaken` → `FactuurController@create` (groep `rol:assistent`).
2. `app/Providers/Facturen/Create.php` → `create()` haalt met `UitgevoerdeBehandeling::getTeFactureren()` de patiënten met open behandelingen op.
3. Per patiënt is er een klein formulier met een verborgen `patient_id`. De knop doet een POST naar `/facturen` → `FactuurController@store`.
4. `app/Providers/Facturen/Store.php` → `store()` controleert `patient_id` en roept `Factuur::maakAan()` aan.
5. `app/Models/Factuur.php` → `maakAan()` roept `CALL sp_factuur_aanmaken(...)` aan met de datum van vandaag en de betaaltermijn uit `config/praktijk.php`.
6. Terug naar de lijst met een succes- of foutmelding.

### 2. Keuzes onderbouwd

- **Stored procedure met transactie:** een factuur maken is meerdere stappen (INSERT, UPDATE, totaal berekenen). Mislukt er één, dan moet alles worden teruggedraaid. Dat regelt de database zelf met `ROLLBACK`.
- **`FOR UPDATE`:** klikken twee assistenten tegelijk, dan wacht de tweede tot de eerste klaar is en vindt hij daarna niets meer. Zo kan een behandeling niet op twee facturen komen.
- **UNIQUE op factuurnummer als vangnet:** het volgnummer wordt berekend met COUNT + 1; mocht dat ooit dubbel uitkomen, dan weigert de database.
- **Prijs van de behandeling, niet de huidige prijs:** het totaal komt uit `uitgevoerde_behandelingen.prijs`, de prijs op het moment van behandelen.
- **Betaaltermijn in `config/praktijk.php`:** verandert de praktijk de termijn, dan hoef je de code niet aan te passen.
- **CHECK-constraints:** de database bewaakt zelf dat een factuur niet vervalt vóór de factuurdatum en geen negatief bedrag heeft.
- **Alleen assistent:** in de casus doet de assistent de administratie.

### 3. Vragen die de docent kan stellen

**Wat doet `DECLARE EXIT HANDLER FOR SQLEXCEPTION`?**
Gaat er in de procedure iets mis, dan springt MySQL naar dit blok. Daar doen we `ROLLBACK` (niets opslaan) en `RESIGNAL` (de fout doorgeven), zodat Laravel een `QueryException` krijgt.

**Hoe weet Laravel dat er niets te factureren was?**
De procedure doet `SIGNAL SQLSTATE '45000'`. In de catch kijkt `Store` naar `$exception->errorInfo[0]`; is dat `45000`, dan tonen we een duidelijke melding in plaats van een algemene fout.

**Waarom `factuur_id` in `uitgevoerde_behandelingen` en geen koppeltabel?**
Een behandeling staat op precies één factuur (of nog op geen). Dat is een één-op-veel-relatie, dus een foreign key is genoeg. NULL betekent: nog niet gefactureerd.

**Waarom een verborgen veld en niet de patiënt in de URL?**
Het is een POST die iets in de database verandert; met `@csrf` erbij is hij beschermd tegen CSRF. De invoer wordt toch gecontroleerd met `exists:patienten,id`.

### 4. Oefenwijzigingen (zelf oefenen, geen oplossing)

1. **Verander de betaaltermijn naar 30 dagen.**
   Hint: `config/praktijk.php`.
2. **Laat het factuurnummer beginnen met "SP" in plaats van "F".**
   Hint: de `CONCAT` in de migration van `sp_factuur_aanmaken`; draai daarna die migration opnieuw.
