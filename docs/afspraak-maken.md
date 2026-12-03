# PBI Afspraak maken – testplan en verdediging

## PBI

**User story**
Als patiënt wil ik online een afspraak maken op een vrij moment, zodat ik niet hoef te bellen en zeker weet dat de tijd voor mij is vastgelegd.

**Acceptatiecriteria**

```gherkin
Scenario: Afspraak maken (happy)
  Gegeven ik ben ingelogd als patiënt en er is een vrij tijdslot
  Wanneer ik dat tijdslot kies, een behandeling kies en op "Afspraak bevestigen" klik
  Dan wordt de afspraak opgeslagen
  En kom ik op mijn dashboard met "Uw afspraak is gemaakt: <dag> om <tijd> bij <tandarts>."
  En staat de afspraak bij "Uw komende afspraken"
  En staat het tijdslot niet meer bij de vrije tijden

Scenario: Tijdslot is intussen bezet (unhappy)
  Gegeven een andere patiënt heeft het tijdslot net gekozen
  Wanneer ik dat tijdslot open of bevestig
  Dan zie ik "Dit tijdstip is net door iemand anders gekozen. Kies een ander moment."
  En wordt er geen tweede afspraak op dat tijdslot opgeslagen

Scenario: Al een afspraak op hetzelfde moment (unhappy)
  Gegeven ik heb al een afspraak op een moment
  Wanneer ik op datzelfde moment een afspraak bij een andere tandarts maak
  Dan zie ik "U heeft op dit moment al een afspraak. Kies een ander moment."

Scenario: Tijdslot bestaat niet of is voorbij (unhappy)
  Gegeven het gekozen tijdslot bestaat niet meer of is al begonnen
  Wanneer ik het open
  Dan zie ik "Dit tijdstip bestaat niet (meer). Kies een ander moment." of "Dit tijdstip is al voorbij. Kies een ander moment."

Scenario: Behandeling die niet meer actief is (unhappy)
  Gegeven een behandeling is door de praktijk uitgezet
  Wanneer ik die behandeling toch verstuur
  Dan zie ik "Deze behandeling kunt u niet kiezen. Kies een andere behandeling."
```

---

## Database

Geen nieuwe tabel: de tabel `afspraken` is gemaakt in de PBI Vrije tijden bekijken (zie `docs/vrije-tijden-bekijken.md`).

- **UNIQUE op `afspraken.tijdslot_id`:** één tijdslot kan maar één afspraak hebben. Dat is het vangnet tegen dubbele boekingen, het probleem waar SmilePro mee begon.
- **`exists` met `where('is_actief', 1)` + FOREIGN KEY:** alleen een bestaande, actieve behandeling kan gekozen worden.
- **Controle "patiënt heeft al een afspraak op dit moment":** `Afspraak::heeftPatientAfspraakOp()` met een JOIN tussen `afspraken` en `tijdsloten`.
- **Komende afspraken op het dashboard:** `Afspraak::getKomendeAfsprakenVanPatient()` met drie JOINs (`tijdsloten`, `users` voor de tandarts, `behandelingen`).
- **Geen stored procedure voor het opslaan:** het is één INSERT. De controles staan in PHP en de UNIQUE-constraint is het vangnet.

---

## Testplan en testrapport

Testdata: stel als tandarts beschikbaarheid in voor morgen. Registreer twee patiënten (A en B).

| Nr | Scenario | Stappen | Testdata (situatie) | Verwacht resultaat | Werkelijk resultaat | Geslaagd ja/nee | Opmerking |
|----|----------|---------|---------------------|--------------------|---------------------|-----------------|-----------|
| 1 | Afspraak maken (happy) | Patiënt A: klik bij "Vrije tijden" op een tijdslot, kies een behandeling en klik op "Afspraak bevestigen" | Een vrij tijdslot in de toekomst | Dashboard met "Uw afspraak is gemaakt: <dag> om <tijd> bij <tandarts>." Onder "Uw komende afspraken" staat de afspraak met behandeling en tandarts. Bij "Vrije tijden" staat het tijdslot niet meer. In `afspraken` staat één regel. | | | |
| 2 | Geen behandeling gekozen (unhappy) | Open een vrij tijdslot en klik meteen op "Afspraak bevestigen" | Geen behandeling | "Kies een behandeling." Je blijft op het formulier. | | | |
| 3 | Tijdslot intussen bezet (unhappy) | Open als patiënt A en B allebei hetzelfde vrije tijdslot. A bevestigt eerst, daarna B. | Twee patiënten, één tijdslot | B komt op "Vrije tijden" met "Dit tijdstip is net door iemand anders gekozen. Kies een ander moment." In `afspraken` staat maar één regel voor dat tijdslot. | | | |
| 4 | Bezet tijdslot via het adres (unhappy) | Patiënt B typt `/afspraken/maken/<id van het tijdslot van test 1>` | Een tijdslot met een afspraak | Terug naar "Vrije tijden" met dezelfde melding als test 3. | | | |
| 5 | Zelfde moment, andere tandarts (unhappy) | Patiënt A kiest bij een andere tandarts hetzelfde moment als de afspraak van test 1 | Patiënt heeft op dat moment al een afspraak | "U heeft op dit moment al een afspraak. Kies een ander moment." | | | |
| 6 | Tijdslot bestaat niet (unhappy) | Typ `/afspraken/maken/99999` | Een id dat niet bestaat | Terug naar "Vrije tijden" met "Dit tijdstip bestaat niet (meer). Kies een ander moment." | | | |
| 7 | Geen getal in het adres (unhappy) | Typ `/afspraken/maken/abc` | Tekst in plaats van een id | De Nederlandse 404-pagina "Pagina niet gevonden". | | | |
| 8 | Tijdslot al voorbij (unhappy) | Voer uit: `INSERT INTO tijdsloten (tandarts_id, datum, begintijd, eindtijd) VALUES (1, CURDATE(), '08:00', '08:30');` en open `/afspraken/maken/<nieuw id>` | Een tijdslot van vanochtend | "Dit tijdstip is al voorbij. Kies een ander moment." | | | Na 08:00 testen |
| 9 | Behandeling niet actief (unhappy) | Open een vrij tijdslot. Voer daarna uit: `UPDATE behandelingen SET is_actief = 0 WHERE naam = 'Orthodontie';` Kies Orthodontie en bevestig. | Een behandeling die tussendoor is uitgezet | "Deze behandeling kunt u niet kiezen. Kies een andere behandeling." Zet daarna terug op 1. | | | |
| 10 | Andere rol (unhappy) | Log in als tandarts en open `/vrije-tijden` of een afspraakformulier | Geen patiënt | Foutcode 403 "Geen toegang". | | | |
| 11 | Dubbele afspraak (unhappy, database) | Voer een INSERT uit in `afspraken` met een `tijdslot_id` dat al een afspraak heeft | Bezet tijdslot | MySQL weigert met "Duplicate entry" (UNIQUE op `tijdslot_id`). | | | |
| 12 | Behandeling met afspraken verwijderen (unhappy, database) | Voer uit: `DELETE FROM behandelingen WHERE id = <id van de behandeling uit test 1>;` | Behandeling hoort bij een afspraak | MySQL weigert: "Cannot delete or update a parent row" (ON DELETE RESTRICT). | | | |
| 13 | Knoppen op de homepagina | Log in als patiënt en klik op de homepagina op "Afspraak maken" en "Mijn afspraken" | Ingelogd als patiënt | "Afspraak maken" opent "Vrije tijden", "Mijn afspraken" opent je dashboard met de komende afspraken. | | | |
| 14 | Responsive | Open het afspraakformulier en het dashboard op 375px en op 1280px breed | Een patiënt met een afspraak | Mobiel: datum, tijd en tandarts onder elkaar en de knoppen over de hele breedte; de afspraken op het dashboard onder elkaar. Desktop: datum, tijd en tandarts naast elkaar en de knoppen naast elkaar. | | | |

### Afwijkingen en verbeterpunten

Vul hier na het testen in:
- Welke test(s) niet slaagden: het nummer, wat je zag en wat je had verwacht.
- Wat je hebt aangepast om het op te lossen, en in welk bestand.
- Verbeterpunten die je wel zag maar niet in deze PBI hebt opgelost.

---

## Verdediging

### 1. Flow

1. Bij "Vrije tijden" is elk tijdslot een link naar `/afspraken/maken/{tijdslot}`. De route gaat naar `AfspraakController@create` (alleen `rol:patient`, en alleen een getal door `whereNumber`).
2. `app/Providers/Afspraken/Create.php` → `create()` haalt het tijdslot op met `Tijdslot::getTijdslotMetAfspraak()` en de actieve behandelingen met `Behandeling::getActieveBehandelingen()`. `waaromNietKiesbaar()` stuurt terug als het tijdslot niet bestaat, bezet is of voorbij is.
3. Het formulier stuurt een POST naar `/afspraken`, naar `AfspraakController@store`.
4. `app/Providers/Afspraken/Store.php` → `store()` controleert de behandeling (`exists` en actief). Vlak voor het opslaan doet hij de tijdslotcontrole opnieuw, en kijkt `Afspraak::heeftPatientAfspraakOp()` of de patiënt op dat moment al een afspraak heeft.
5. `Afspraak::create()` slaat de afspraak op. Faalt dat op de UNIQUE (1062), dan krijgt de patiënt de melding "net door iemand anders gekozen".
6. De patiënt gaat naar zijn dashboard. `Dashboards\Index` haalt daar de komende afspraken op met `Afspraak::getKomendeAfsprakenVanPatient()`.

### 2. Keuzes onderbouwd

- **Het tijdslot twee keer controleren (bij openen en bij opslaan):** tussen het openen van het formulier en het klikken op "Bevestigen" kan een ander hetzelfde tijdslot kiezen.
- **UNIQUE op `tijdslot_id` als laatste vangnet:** klikken twee patiënten in dezelfde seconde, dan komen ze allebei door de PHP-controle. De database laat er dan maar één door.
- **`waaromNietKiesbaar()` op één plek:** Create en Store geven dezelfde meldingen, omdat ze dezelfde functie gebruiken.
- **Het `tijdslot_id` als verborgen veld en niet de tijd zelf:** de server haalt datum, tijd en tandarts zelf op uit de database. Een aangepaste tijd in de HTML heeft dus geen effect.
- **`whereNumber('tijdslot')` op de route:** tekst in het adres geeft meteen een nette 404 in plaats van een fout.

### 3. Vragen die de docent kan stellen

**Hoe voorkom je dubbele boekingen?**
In drie stappen: Create controleert of het tijdslot vrij is, Store controleert dat opnieuw, en de UNIQUE op `afspraken.tijdslot_id` houdt een tweede afspraak tegen. Die laatste fout (1062) wordt netjes afgevangen.

**Wat gebeurt er als iemand het verborgen `tijdslot_id` aanpast?**
Store haalt dat tijdslot op uit de database en controleert het opnieuw. Bestaat het niet, is het bezet of voorbij, dan volgt een melding.

**Waarom staat de behandeling-controle in `validate()` en de tijdslotcontrole niet?**
Een foute behandeling hoort bij het veld op het formulier (melding onder het veld). Een tijdslot dat niet meer kan, betekent dat de patiënt een ander moment moet kiezen, dus gaat hij terug naar de vrije tijden.

**Wat doen de JOINs in `getKomendeAfsprakenVanPatient()`?**
`afspraken` bevat alleen id's. De JOINs halen erbij wanneer (`tijdsloten`), bij wie (`users`) en wat (`behandelingen`).

**Wat betekent `View|RedirectResponse` bij `create()`?**
De functie geeft óf het formulier terug, óf een redirect naar de vrije tijden. Dat zijn twee mogelijke return-types.

**Waarom niet `NOW()` in de query maar `now()` uit PHP?**
Zo rekenen PHP en MySQL met dezelfde tijd (Europe/Amsterdam), ook als de databaseserver anders is ingesteld.

### 4. Oefenwijzigingen (zelf oefenen, geen oplossing)

1. **Laat de patiënt een opmerking meesturen bij de afspraak (bijvoorbeeld "ik heb pijn linksboven").**
   Hint: een migration voor een nullable kolom, `#[Fillable]` in `app/Models/Afspraak.php`, de regel in `app/Providers/Afspraken/Store.php` en een textarea in `resources/views/afspraken/create.blade.php`.
2. **Sta maximaal 3 komende afspraken per patiënt toe.**
   Hint: een COUNT-query in `app/Models/Afspraak.php` en een extra controle met melding in `app/Providers/Afspraken/Store.php`.
