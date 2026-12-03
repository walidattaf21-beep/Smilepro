# PBI Agenda bekijken – testplan en verdediging

## PBI

**User story**
Als tandarts wil ik per week mijn agenda zien met afspraken en vrije tijden, zodat ik weet welke patiënt wanneer komt en waarvoor.

**Acceptatiecriteria**

```gherkin
Scenario: Agenda van deze week bekijken (happy)
  Gegeven ik ben ingelogd als tandarts en heb beschikbaarheid ingesteld
  Wanneer ik de pagina Agenda open
  Dan zie ik de week van maandag tot en met zondag met per dag mijn tijdsloten
  En zie ik bij een tijdslot met een afspraak de naam van de patiënt en de behandeling
  En staat bij een tijdslot zonder afspraak "Vrij"

Scenario: Andere week bekijken (happy)
  Gegeven ik bekijk mijn agenda
  Wanneer ik op "Vorige week" of "Volgende week" klik
  Dan zie ik de tijdsloten van die week

Scenario: Week zonder beschikbaarheid (unhappy)
  Gegeven ik heb in een week geen beschikbaarheid ingesteld
  Wanneer ik die week open
  Dan zie ik "U heeft in deze week geen beschikbaarheid ingesteld." met een link naar Beschikbaarheid instellen

Scenario: Ongeldige week in het adres (unhappy)
  Gegeven ik ben ingelogd als tandarts
  Wanneer ik in het adres een week invul die geen datum is
  Dan zie ik de huidige week met de melding "Deze week bestaat niet. U ziet nu de huidige week."

Scenario: Afspraken van een andere tandarts (unhappy)
  Gegeven een andere tandarts heeft afspraken
  Wanneer ik mijn agenda open
  Dan zie ik alleen mijn eigen tijdsloten en afspraken
```

---

## Database

Geen nieuwe tabel. Nieuwe **stored procedure `sp_get_agenda(p_tandarts_id, p_van, p_tot)`** (migration `2026_12_03_000006_create_sp_get_agenda.php`):

```sql
SELECT t.id AS tijdslot_id, t.datum,
       TIME_FORMAT(t.begintijd, '%H:%i') AS begintijd, TIME_FORMAT(t.eindtijd, '%H:%i') AS eindtijd,
       a.id AS afspraak_id, p.id AS patient_id, pu.name AS patient, b.naam AS behandeling
FROM tijdsloten t
LEFT JOIN afspraken a ON a.tijdslot_id = t.id
LEFT JOIN patienten p ON p.id = a.patient_id
LEFT JOIN users pu ON pu.id = p.user_id
LEFT JOIN behandelingen b ON b.id = a.behandeling_id
WHERE t.tandarts_id = p_tandarts_id
  AND t.datum BETWEEN p_van AND p_tot
ORDER BY t.datum, t.begintijd;
```

- **Vier LEFT JOINs:** een vrij tijdslot moet ook in de agenda staan. Met INNER JOINs zou het wegvallen, omdat er geen afspraak bij is.
- **`users pu`:** de tabel `users` krijgt een alias, omdat de naam van de patiënt via `patienten.user_id` uit `users` komt.
- **`WHERE t.tandarts_id = p_tandarts_id`:** de procedure krijgt het id van de ingelogde tandarts. Een tandarts ziet dus nooit de agenda van een ander.
- **Waarom een stored procedure:** het is een flinke query met vijf tabellen, die op één plek in de database staat.

---

## Testplan en testrapport

Testdata: stel als tandarts A voor morgen 09:00 tot 10:30 in en voor volgende week maandag 14:00 tot 15:00. Laat een patiënt een afspraak maken om 09:30 bij tandarts A. Laat een andere patiënt een afspraak maken bij tandarts B.

| Nr | Scenario | Stappen | Testdata (situatie) | Verwacht resultaat | Werkelijk resultaat | Geslaagd ja/nee | Opmerking |
|----|----------|---------|---------------------|--------------------|---------------------|-----------------|-----------|
| 1 | Agenda deze week (happy) | Log in als tandarts A en klik op "Agenda" | Tijdsloten en één afspraak deze week | Kop "Week van <maandag> tot en met <zondag>. 1 afspraak in deze week." Morgen staan 09:00 "Vrij", 09:30 met de naam van de patiënt en de behandeling (wit vlak met blauwe streep) en 10:00 "Vrij". | | | Is morgen zondag, kijk dan bij volgende week |
| 2 | Volgende en vorige week (happy) | Klik op "Volgende week" en daarna op "Deze week" en "Vorige week" | Tijdsloten volgende week | Volgende week: maandag 14:00 en 14:30 "Vrij". De knop "Deze week" brengt je terug. Vorige week: de melding van test 3. | | | |
| 3 | Week zonder beschikbaarheid (unhappy) | Typ `/agenda?week=2030-01-07` | Een week zonder tijdsloten | "U heeft in deze week geen beschikbaarheid ingesteld." met een link naar "Beschikbaarheid instellen". | | | |
| 4 | Ongeldige week (unhappy) | Typ `/agenda?week=abc` | Geen datum | Je komt op de huidige week met "Deze week bestaat niet. U ziet nu de huidige week." | | | |
| 5 | Alleen eigen afspraken (unhappy) | Log in als tandarts B en open de agenda | Afspraak bij tandarts B, niet bij A | Je ziet alleen de afspraak bij tandarts B, niet die van tandarts A. | | | |
| 6 | Databasefout (unhappy) | Voer uit: `DROP PROCEDURE sp_get_agenda;` en open de agenda | De procedure bestaat niet | "Uw agenda kan op dit moment niet worden geladen. Probeer het later opnieuw." In de log staat "Agenda ophalen mislukt." | | | Herstel met `php artisan migrate:refresh --path=database/migrations/2026_12_03_000006_create_sp_get_agenda.php` |
| 7 | Andere rol (unhappy) | Log in als patiënt of assistent en open `/agenda` | Geen tandarts | Foutcode 403 "Geen toegang". | | | |
| 8 | Responsive | Open de agenda op 375px en op 1280px breed | Week met tijdsloten | Mobiel: tijd boven de patiënt, geen horizontale scrollbalk, het menu loopt zo nodig door op een tweede regel. Desktop: tijd links in een vaste kolom, patiënt en behandeling ernaast. | | | |

### Afwijkingen en verbeterpunten

Vul hier na het testen in:
- Welke test(s) niet slaagden: het nummer, wat je zag en wat je had verwacht.
- Wat je hebt aangepast om het op te lossen, en in welk bestand.
- Verbeterpunten die je wel zag maar niet in deze PBI hebt opgelost.

---

## Verdediging

### 1. Flow

1. `routes/web.php` stuurt `/agenda` naar `AgendaController@index`, in de groep met `auth` en `rol:tandarts`.
2. `AgendaController::index()` maakt `new Index()` aan en geeft het resultaat terug.
3. `app/Providers/Agendas/Index.php` → `index()` controleert `?week=` met `Validator::make()`, rekent de maandag en zondag van die week uit en haalt de agenda op binnen een try/catch.
4. `app/Models/Tijdslot.php` → `getAgenda()` voert `CALL sp_get_agenda(?, ?, ?)` uit met het id van de ingelogde tandarts.
5. De provider groepeert de tijdsloten per dag en telt de afspraken.
6. `agenda/index.blade.php` toont de week, de navigatie en per dag de tijdsloten.

### 2. Keuzes onderbouwd

- **LEFT JOIN in plaats van INNER JOIN:** de tandarts wil ook zijn vrije tijden zien, en een vrij tijdslot heeft geen afspraak.
- **Het tandarts-id komt van `$request->user()`, niet uit het adres:** zo kan een tandarts de agenda van een ander niet openen door een getal te veranderen.
- **`Validator::make()` in plaats van `$request->validate()`:** bij een fout in het adres wil ik naar de huidige week, niet "terug" naar een vorige pagina.
- **De week in het adres (`?week=`):** je kunt een week als link bewaren, en de knoppen Vorige en Volgende zijn gewone links.

### 3. Vragen die de docent kan stellen

**Waarom LEFT JOIN en niet INNER JOIN?**
Met INNER JOIN `afspraken` blijven alleen tijdsloten met een afspraak over. De agenda moet ook "Vrij" laten zien.

**Hoe weet de view of een tijdslot bezet is?**
`afspraak_id` is NULL bij een vrij tijdslot. De view kiest daarop de class `agenda-bezet` of `agenda-vrij`.

**Hoe bepaal je de maandag van een week?**
`Carbon::parse(...)->startOfWeek(Carbon::MONDAY)`. Elke datum in de week geeft dezelfde maandag.

**Kan tandarts A de agenda van tandarts B zien?**
Nee. De procedure krijgt altijd `$request->user()->id` mee, en er is geen tandarts-id in het adres dat je kunt aanpassen.

**Waarom wordt `users` twee keer gebruikt in je databasemodel?**
In `tijdsloten.tandarts_id` voor de tandarts en via `patienten.user_id` voor de patiënt. In deze query is alleen de patiënt nodig; de alias `pu` maakt duidelijk welke het is.

### 4. Oefenwijzigingen (zelf oefenen, geen oplossing)

1. **Laat lege dagen ook zien met de tekst "Geen tijden ingesteld".**
   Hint: in `app/Providers/Agendas/Index.php` alle zeven dagen van de week maken, en de view aanpassen.
2. **Toon het aantal vrije tijdsloten naast het aantal afspraken in de kop.**
   Hint: tellen in `app/Providers/Agendas/Index.php` (`whereNull`) en de tekst in `resources/views/agenda/index.blade.php`.
