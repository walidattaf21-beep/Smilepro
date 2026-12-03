# PBI Behandelingen overzicht – testplan en verdediging

## PBI

**User story**
Als assistent wil ik een overzicht van alle uitgevoerde behandelingen, zodat ik zie wat er is gedaan en wat nog gefactureerd moet worden.

**Acceptatiecriteria**

```gherkin
Scenario: Behandelingenoverzicht bekijken (happy)
  Gegeven er zijn behandelingen geregistreerd door de tandartsen
  Wanneer ik als assistent het behandelingenoverzicht open
  Dan zie ik alle uitgevoerde behandelingen, de nieuwste bovenaan
  En zie ik per behandeling de datum, de patiënt, de behandeling, de tandarts, de prijs en het factuurnummer
  En staat bij een behandeling zonder factuur "Nog open"
  En zie ik bovenaan hoeveel behandelingen nog niet gefactureerd zijn

Scenario: Nog niets geregistreerd (unhappy)
  Gegeven er is nog geen behandeling geregistreerd
  Wanneer ik het behandelingenoverzicht open
  Dan zie ik "Er zijn nog geen behandelingen geregistreerd."

Scenario: Ophalen mislukt (unhappy)
  Gegeven de database geeft een fout
  Wanneer ik het behandelingenoverzicht open
  Dan zie ik "De behandelingen kunnen op dit moment niet worden geladen. Probeer het later opnieuw."

Scenario: Andere rol (unhappy)
  Gegeven ik ben ingelogd als tandarts of patiënt
  Wanneer ik het adres van het behandelingenoverzicht open
  Dan krijg ik foutcode 403
```

---

## Database

Geen nieuwe tabel. De query staat in `UitgevoerdeBehandeling::getOverzicht()`:

```sql
SELECT ub.id, t.datum, p.id AS patient_id, pu.name AS patient, tu.name AS tandarts,
       b.naam AS behandeling, ub.prijs, f.factuurnummer
FROM uitgevoerde_behandelingen ub
INNER JOIN afspraken a ON a.id = ub.afspraak_id
INNER JOIN tijdsloten t ON t.id = a.tijdslot_id
INNER JOIN patienten p ON p.id = a.patient_id
INNER JOIN users pu ON pu.id = p.user_id
INNER JOIN users tu ON tu.id = t.tandarts_id
INNER JOIN behandelingen b ON b.id = ub.behandeling_id
LEFT JOIN facturen f ON f.id = ub.factuur_id
ORDER BY t.datum DESC, t.begintijd DESC, b.naam;
```

- **Twee keer `users` (alias `pu` en `tu`):** de patiënt en de tandarts staan allebei in `users`. Met twee aliassen kun je dezelfde tabel twee keer koppelen.
- **LEFT JOIN `facturen`:** een behandeling zonder factuur moet ook in de lijst; `factuurnummer` is dan NULL.
- **Geen stored procedure:** één leesquery die alleen hier gebruikt wordt.

---

## Testplan en testrapport

Testdata: uitgevoerde behandelingen bij twee tandartsen en twee patiënten (zie het testplan van "Behandeling registreren"), waarvan er één al gefactureerd is via "Factuur aanmaken".

| Nr | Scenario | Stappen | Testdata (situatie) | Verwacht resultaat | Werkelijk resultaat | Geslaagd ja/nee | Opmerking |
|----|----------|---------|---------------------|--------------------|---------------------|-----------------|-----------|
| 1 | Nog niets geregistreerd (unhappy) | Begin met `php artisan migrate:fresh --seed`, log in als assistent en klik op "Behandelingen" | Geen behandelingen | "Er zijn nog geen behandelingen geregistreerd." | | | |
| 2 | Overzicht bekijken (happy) | Maak de testdata en vernieuw de pagina | 4 behandelingen, 1 gefactureerd | "4 behandelingen, waarvan 3 nog niet gefactureerd". De nieuwste staat bovenaan. Bij de gefactureerde staat het factuurnummer, bij de rest "Nog open". De juiste tandarts staat bij elke behandeling. | | | |
| 3 | Link naar factuur aanmaken (happy) | Klik op "Factuur aanmaken" in de regel bovenaan | Er staan behandelingen open | Je komt op de pagina "Factuur aanmaken". | | | |
| 4 | Link naar patiënt (happy) | Klik op de naam van een patiënt | - | Je komt bij de gegevens van die patiënt. | | | |
| 5 | Alles gefactureerd (happy) | Maak voor alle patiënten een factuur en open het overzicht | Niets meer open | "..., waarvan 0 nog niet gefactureerd" zonder link. | | | |
| 6 | Andere rol (unhappy) | Log in als tandarts en als patiënt en open `/behandelingen/overzicht` | Geen assistent | Foutcode 403 "Geen toegang". | | | |
| 7 | Databasefout (unhappy) | Voer uit: `RENAME TABLE facturen TO f_weg;` en vernieuw. Zet terug met `RENAME TABLE f_weg TO facturen;` | Tabel bestaat even niet | "De behandelingen kunnen op dit moment niet worden geladen. Probeer het later opnieuw." In de log: "Behandelingenoverzicht ophalen mislukt." | | | |
| 8 | Responsive | Open het overzicht op 375px en op 1280px breed | 4 behandelingen | Mobiel: per behandeling een kaartje. Desktop: een tabel die binnen het vlak past. | | | |

### Afwijkingen en verbeterpunten

Vul hier na het testen in:
- Welke test(s) niet slaagden: het nummer, wat je zag en wat je had verwacht.
- Wat je hebt aangepast om het op te lossen, en in welk bestand.
- Verbeterpunten die je wel zag maar niet in deze PBI hebt opgelost.

---

## Verdediging

### 1. Flow

1. Menu "Behandelingen" → `routes/web.php` → `/behandelingen/overzicht` → `UitgevoerdeBehandelingController@index` (groep `rol:assistent`).
2. `app/Providers/UitgevoerdeBehandelingen/Index.php` → `index()` roept `UitgevoerdeBehandeling::getOverzicht()` aan in een try/catch, telt de behandelingen zonder factuur en geeft een melding als de lijst leeg is.
3. `uitgevoerde-behandelingen/index.blade.php` toont de telling en de tabel.

### 2. Keuzes onderbouwd

- **Telling van wat nog open staat, met een link naar "Factuur aanmaken":** daarvoor kijkt de assistent naar dit overzicht.
- **De telling in de provider en niet in de view:** de view toont alleen; rekenen gebeurt op één plek.
- **"Nog open" als label met een kleur:** in één oogopslag zie je welke regels nog gefactureerd moeten worden; de tekst zegt het ook, dus het werkt zonder kleur.
- **Dezelfde tabel-CSS als de andere overzichten:** kaartjes op mobiel, tabel op desktop.

### 3. Vragen die de docent kan stellen

**Waarom twee aliassen voor `users`?**
De patiënt en de tandarts zijn allebei een gebruiker. Zonder aliassen weet MySQL niet welke `name` je bedoelt.

**Wat gebeurt er als je de LEFT JOIN een INNER JOIN maakt?**
Dan verdwijnen alle behandelingen die nog niet gefactureerd zijn, en dat zijn juist de belangrijkste.

**Waarom ziet de tandarts dit overzicht niet?**
In de user story is dit een taak van de assistent (administratie). De tandarts ziet zijn behandelingen in de agenda en in het dossier van de patiënt.

### 4. Oefenwijzigingen (zelf oefenen, geen oplossing)

1. **Toon onderaan het totaalbedrag van alle behandelingen die nog open staan.**
   Hint: optellen in `app/Providers/UitgevoerdeBehandelingen/Index.php` en tonen in de view.
2. **Geef de tandarts ook toegang tot dit overzicht.**
   Hint: de route in `routes/web.php` naar de groep `rol:tandarts,assistent` en een menu-item in `config/dashboard.php`.
