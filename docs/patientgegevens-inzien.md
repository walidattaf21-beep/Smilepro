# PBI Patiëntgegevens inzien – testplan en verdediging

## PBI

**User story**
Als tandarts wil ik de gegevens, afspraken en het behandeldossier van een patiënt kunnen inzien, zodat ik weet wie er in de stoel zit en wat er eerder bij hem is gedaan.

**Acceptatiecriteria**

```gherkin
Scenario: Gegevens van een patiënt bekijken (happy)
  Gegeven ik ben ingelogd als tandarts of assistent
  Wanneer ik in het patiëntenoverzicht of in de agenda op de naam van een patiënt klik
  Dan zie ik zijn geboortedatum, e-mailadres, telefoonnummer en adres
  En zie ik zijn behandeldossier met datum, behandeling, tandarts en opmerking
  En zie ik al zijn afspraken, nieuwste eerst, met "Geweest" of "Gepland"

Scenario: Patiënt zonder afspraken (unhappy)
  Gegeven een patiënt heeft nog geen afspraken
  Wanneer ik zijn gegevens open
  Dan zie ik "Er zijn nog geen behandelingen bij deze patiënt geregistreerd."
  En zie ik "Deze patiënt heeft nog geen afspraken."

Scenario: Patiënt bestaat niet (unhappy)
  Gegeven er is geen patiënt met dit nummer in de database
  Wanneer ik het adres van die patiënt open
  Dan zie ik de pagina "Pagina niet gevonden" (404)

Scenario: Ophalen mislukt (unhappy)
  Gegeven de database geeft een fout
  Wanneer ik de gegevens van een patiënt open
  Dan kom ik terug in het patiëntenoverzicht met "De gegevens van deze patiënt kunnen op dit moment niet worden geladen. Probeer het later opnieuw."

Scenario: Patiënt bekijkt gegevens van een ander (unhappy)
  Gegeven ik ben ingelogd als patiënt
  Wanneer ik het adres van de gegevens van een patiënt open
  Dan krijg ik foutcode 403
```

---

## Database

Geen nieuwe tabel. Drie leesquery's, elk in het model waar de hoofdtabel bij hoort:

| Methode | Tabellen (JOIN) | Wat |
|---------|-----------------|-----|
| `Patient::getGegevens($id)` | `patienten` INNER JOIN `users` | Persoonsgegevens, of `null` als de patiënt niet bestaat |
| `UitgevoerdeBehandeling::getDossierVanPatient($id)` | `uitgevoerde_behandelingen` → `afspraken` → `tijdsloten` → `users` (tandarts), + `behandelingen` | Het behandeldossier |
| `Afspraak::getAlleVanPatient($id)` | `afspraken` → `tijdsloten` → `users` (tandarts), + `behandelingen` | Alle afspraken, nieuwste eerst |

- **INNER JOIN overal:** elke afspraak heeft een tijdslot, een tandarts en een behandeling (de foreign keys staan op NOT NULL), dus er valt niets weg.
- **De tandarts zit niet in `uitgevoerde_behandelingen`:** hij wordt via afspraak → tijdslot → `tandarts_id` gevonden. Zo staat die informatie maar op één plek.
- **`WHERE ... = ?`:** het id gaat als parameter mee, nooit in de SQL-tekst zelf (geen SQL-injectie).

---

## Testplan en testrapport

Testdata: registreer twee patiënten (A en B). Geef patiënt A via phpMyAdmin een afspraak van vanochtend met een geregistreerde behandeling en opmerking (zie het testplan van "Behandeling registreren"), en via de site een afspraak in de toekomst.

| Nr | Scenario | Stappen | Testdata (situatie) | Verwacht resultaat | Werkelijk resultaat | Geslaagd ja/nee | Opmerking |
|----|----------|---------|---------------------|--------------------|---------------------|-----------------|-----------|
| 1 | Gegevens bekijken (happy) | Log in als assistent, open "Patiënten" en klik op de naam van patiënt A | Patiënt A met twee afspraken | Gegevens kloppen met de registratie. Dossier: één regel met de opmerking. Afspraken: de toekomstige bovenaan met "Gepland", die van vanochtend met "Geweest". | | | |
| 2 | Vanuit de agenda (happy) | Log in als tandarts, open de agenda en klik op de naam bij een afspraak | Afspraak van patiënt A | Dezelfde pagina als in test 1. | | | |
| 3 | Geen afspraken (unhappy) | Klik op de naam van patiënt B | Patiënt zonder afspraken | "Er zijn nog geen behandelingen bij deze patiënt geregistreerd." en "Deze patiënt heeft nog geen afspraken." | | | |
| 4 | Patiënt bestaat niet (unhappy) | Typ `/patienten/99999` | Onbekend id | "Pagina niet gevonden" (404). | | | |
| 5 | Geen nummer (unhappy) | Typ `/patienten/abc` | Tekst in plaats van een nummer | "Pagina niet gevonden" (404). | | | |
| 6 | Patiënt (unhappy) | Log in als patiënt A en typ het adres uit test 1 | Rol patiënt | Foutcode 403 "Geen toegang". | | | |
| 7 | Niet ingelogd (unhappy) | Log uit en open het adres uit test 1 | Gast | Je komt op de inlogpagina. | | | |
| 8 | Databasefout (unhappy) | Voer uit: `RENAME TABLE uitgevoerde_behandelingen TO ub_weg;` en open de pagina. Zet daarna terug met `RENAME TABLE ub_weg TO uitgevoerde_behandelingen;` | Tabel bestaat even niet | Terug in het patiëntenoverzicht met "De gegevens van deze patiënt kunnen op dit moment niet worden geladen. Probeer het later opnieuw." In de log: "Patiëntgegevens ophalen mislukt." | | | |
| 9 | Responsive | Open de pagina op 375px en op 1280px breed | Patiënt A | Mobiel: gegevens onder elkaar, dossier en afspraken als kaartjes. Desktop: gegevens in twee kolommen, dossier en afspraken als tabel; de opmerking loopt door op een volgende regel. | | | |

### Afwijkingen en verbeterpunten

Vul hier na het testen in:
- Welke test(s) niet slaagden: het nummer, wat je zag en wat je had verwacht.
- Wat je hebt aangepast om het op te lossen, en in welk bestand.
- Verbeterpunten die je wel zag maar niet in deze PBI hebt opgelost.

---

## Verdediging

### 1. Flow

1. In `patienten/index.blade.php` en `agenda/index.blade.php` is de naam een link naar `route('patienten.show', id)`.
2. `routes/web.php` stuurt `/patienten/{patient}` naar `PatientController@show`, in de groep `rol:tandarts,assistent`. `whereNumber('patient')` laat alleen cijfers door.
3. `PatientController::show()` maakt `new Show()` aan en geeft het id door.
4. `app/Providers/Patienten/Show.php` → `show()` haalt in een try/catch de gegevens op (404 als `null`), daarna de afspraken en het dossier, en zet per afspraak `isGeweest`.
5. `patienten/show.blade.php` toont de drie blokken.

### 2. Keuzes onderbouwd

- **Alleen tandarts en assistent:** dit zijn medische gegevens (AVG). Een patiënt krijgt 403.
- **404 bij een onbekende patiënt:** de pagina bestaat dan gewoon niet; geen lege pagina en geen foutmelding met SQL.
- **"Geweest" of "Gepland" in de provider:** de view hoeft dan alleen te tonen, de logica staat op één plek.
- **Dossier boven de afspraken:** voor een tandarts is wat er eerder is gedaan het belangrijkst.
- **Dezelfde tabel-CSS als het patiëntenoverzicht:** op mobiel kaartjes, op desktop een tabel, zonder nieuwe CSS.

### 3. Vragen die de docent kan stellen

**Hoe weet je welke tandarts een behandeling heeft gedaan?**
Via de JOINs: `uitgevoerde_behandelingen.afspraak_id` → `afspraken.tijdslot_id` → `tijdsloten.tandarts_id` → `users.name`.

**Wat gebeurt er als iemand `/patienten/abc` intypt?**
`whereNumber` laat de route niet matchen, dus Laravel geeft 404 nog vóór de controller.

**Waarom `int $patient` in de controller en geen route model binding?**
De gegevens komen met een JOIN uit twee tabellen; `getGegevens()` doet dat in één query en geeft `null` als hij niet bestaat.

**Waarom drie losse query's en niet één grote?**
Een patiënt heeft veel afspraken en veel behandelingen. Eén JOIN over alles zou de persoonsgegevens op elke regel herhalen.

### 4. Oefenwijzigingen (zelf oefenen, geen oplossing)

1. **Toon bij de gegevens ook de leeftijd van de patiënt.**
   Hint: `Carbon::parse(...)->age` in `resources/views/patienten/show.blade.php`, of `TIMESTAMPDIFF(YEAR, ...)` in `Patient::getGegevens()`.
2. **Toon in het behandeldossier ook de prijs van elke behandeling.**
   Hint: `ub.prijs` in `UitgevoerdeBehandeling::getDossierVanPatient()` en een extra kolom in de view.
