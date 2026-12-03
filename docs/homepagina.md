# PBI Homepagina – testplan en verdediging

## PBI (aanname – leg naast de PBI in DevOps)

**User story**
Als (toekomstige) patiënt wil ik op de homepagina zien welke behandelingen SmilePro aanbiedt en wie er werken, zodat ik weet of ik bij deze praktijk terecht kan.

**Acceptatiecriteria**
- De homepagina toont alleen actieve behandelingen uit de database, op alfabetische volgorde, met naam en omschrijving.
- Zijn er geen actieve behandelingen, dan ziet de bezoeker een melding in plaats van een lege lijst.
- Lukt het ophalen uit de database niet, dan ziet de bezoeker een nette melding (geen foutpagina) en wordt de fout gelogd.
- De pagina werkt op mobiel en desktop.

**Gherkin**

```gherkin
Scenario: Behandelingen bekijken (happy)
  Given er staan actieve behandelingen in de database
  When ik de homepagina open
  Then zie ik alle actieve behandelingen op alfabetische volgorde met naam en omschrijving

Scenario: Niet-actieve behandeling wordt niet getoond (unhappy)
  Given een behandeling staat op niet-actief
  When ik de homepagina open
  Then zie ik die behandeling niet in de lijst

Scenario: Geen behandelingen beschikbaar (unhappy)
  Given er zijn geen actieve behandelingen
  When ik de homepagina open
  Then zie ik de melding "Er staan op dit moment geen behandelingen online."

Scenario: Database niet bereikbaar (unhappy)
  Given de database geeft een fout
  When ik de homepagina open
  Then zie ik de melding "De behandelingen kunnen op dit moment niet worden geladen. Probeer het later opnieuw."
  And de rest van de homepagina werkt gewoon
  And de technische fout staat in storage/logs/laravel.log
```

---

## Testplan en testrapport

Voor elke test: begin met een schone database via `php artisan migrate:fresh --seed`. SQL-statements voer je uit in phpMyAdmin of in de MySQL-console op database `smilepro`.

| Nr | Scenario | Stappen | Testdata (situatie) | Verwacht resultaat | Werkelijk resultaat | Geslaagd ja/nee | Opmerking |
|----|----------|---------|---------------------|--------------------|---------------------|-----------------|-----------|
| 1 | Behandelingen bekijken (happy) | Open `http://localhost:8000/` | Alle vijf behandelingen uit de seeder zijn actief | Pagina laadt. In het blok Behandelingen staan Controle, Gebitsreiniging, Orthodontie, Vulling en Wortelkanaalbehandeling, in die volgorde, elk met een omschrijving. Er staat geen melding. | | | |
| 2 | Navigeren op de pagina (happy) | Klik in het menu op "Afspraken", "Behandelingen" en "Ons team", daarna in de hero op "Bekijk behandelingen" | Standaard pagina | Elke klik brengt je naar de juiste sectie op dezelfde pagina. (De knop "Afspraak maken" valt onder het testplan van inloggen en registreren.) | | | |
| 3 | Niet-actieve behandeling (unhappy) | Voer uit: `UPDATE behandelingen SET is_actief = 0 WHERE naam = 'Orthodontie';` en vernieuw de pagina | Eén behandeling staat op niet-actief | Orthodontie staat niet in de lijst, de andere vier wel. Geen melding. | | | |
| 4 | Geen behandelingen beschikbaar (unhappy) | Voer uit: `UPDATE behandelingen SET is_actief = 0;` en vernieuw de pagina | Geen enkele behandeling is actief | Melding "Er staan op dit moment geen behandelingen online." De hero en het team blijven zichtbaar. Geen foutpagina. | | | |
| 5 | Databasefout (unhappy) | Voer uit: `DROP PROCEDURE sp_get_actieve_behandelingen;` en vernieuw de pagina. Open daarna `storage/logs/laravel.log`. | De stored procedure bestaat niet meer | Melding "De behandelingen kunnen op dit moment niet worden geladen. Probeer het later opnieuw." Geen 500-pagina en geen SQL-tekst op het scherm. In de log staat "Homepagina: behandelingen ophalen mislukt." | | | Herstel daarna met `php artisan migrate:fresh --seed` |
| 6 | Database helemaal uit (unhappy) | Stop MySQL in WAMP en vernieuw de pagina | De databaseserver draait niet | Na een paar seconden dezelfde melding als test 5. De rest van de pagina werkt, de fout staat in de log. | | | Start MySQL daarna weer |
| 7 | Dubbele behandeling (unhappy, database) | Voer uit: `INSERT INTO behandelingen (naam, omschrijving) VALUES ('Controle', 'test');` | Een behandelnaam die al bestaat | MySQL weigert de regel met "Duplicate entry 'Controle'" (UNIQUE-constraint). Controle staat niet dubbel op de homepagina. | | | |
| 8 | Responsive | Open de pagina in Chrome DevTools op 375px (iPhone) en op 1280px breed. Scroll op desktop naar beneden. | Standaard pagina | Mobiel: menu onder het logo, knoppen onder elkaar en over de volle breedte, alles onder elkaar, geen horizontale scrollbalk. Desktop: tekst links en foto rechts, behandelingen rechts naast een smalle kolom met kop en microscoopfoto, team rechts naast de teamfoto, en de header blijft bovenaan staan tijdens het scrollen. | | | |
| 9 | Favicon en afbeeldingen | Open de pagina en kijk naar het tabblad. Zet daarna in DevTools (tabblad Network) "Disable cache" aan en vernieuw de pagina. | Standaard pagina | In het tabblad staat het tandje van SmilePro. De drie foto's laden (status 200) en geen enkele foto is uitgerekt. | | | |
| 10 | Toetsenbord | Klik in de adresbalk, druk één keer op Tab en daarna op Enter. Druk daarna een paar keer op Tab. | Bediening zonder muis | Bij de eerste Tab verschijnt linksboven "Direct naar de inhoud"; Enter springt voorbij het menu naar de inhoud. Elke link en knop krijgt een duidelijke blauwe focusrand. | | | |

### Afwijkingen en verbeterpunten

Vul hier na het testen in:
- Welke test(s) niet slaagden: het nummer, wat je zag en wat je had verwacht.
- Wat je hebt aangepast om het op te lossen, en in welk bestand.
- Verbeterpunten die je wel zag maar niet in deze PBI hebt opgelost (bijvoorbeeld voor een volgende sprint).

---

## Verdediging

### 1. Flow van klik tot database en terug

1. De browser vraagt `/` op. `routes/web.php` stuurt dat naar `HomeController@index` (routenaam `home`).
2. `HomeController::index()` maakt `new Index()` aan en geeft het resultaat van `index()` door aan de view `home.index`.
3. `app/Providers/Home/Index.php` → `index()` vraagt de behandelingen op binnen een try/catch en bepaalt of er een melding nodig is (lege lijst of databasefout).
4. `app/Models/Behandeling.php` → `getActieveBehandelingen()` voert `CALL sp_get_actieve_behandelingen()` uit.
5. De stored procedure selecteert in MySQL alle behandelingen met `is_actief = 1`, gesorteerd op naam.
6. `resources/views/home/index.blade.php` toont de lijst of de melding. `layouts/app.blade.php` levert de header, de favicon en de footer, `public/css/style.css` de opmaak en `public/images/` de foto's.

### 2. Keuzes onderbouwd

- **Aparte provider-class `Home\Index` (SRP):** de controller regelt alleen het doorgeven en de provider alleen de logica, dus elke class heeft één taak.
- **Stored procedure in plaats van een query in PHP:** de regel "alleen actieve behandelingen, op naam" staat zo op één plek in de database, en elke pagina die later behandelingen toont kan dezelfde procedure aanroepen.
- **`is_actief` in plaats van verwijderen:** later verwijzen afspraken en facturen met een FOREIGN KEY naar een behandeling. Die mag je dan niet meer verwijderen, maar wel uitzetten.
- **UNIQUE op `naam`:** de database voorkomt zelf dat dezelfde behandeling twee keer in de lijst komt, ook als iemand buiten de applicatie om iets toevoegt.
- **try/catch rond de database-aanroep in de provider, en sessies in bestanden (`SESSION_DRIVER=file`):** bij een databasefout ziet de bezoeker een melding en blijft de pagina werken. Met sessies in de database zou Laravel al crashen voordat de try/catch aan bod komt.
- **Lettertypes via Bunny Fonts:** Google Fonts geeft het IP-adres van elke bezoeker door aan Google. Dat past niet bij de AVG-eis uit de opdracht.
- **Foto's als WebP met `loading="lazy"`:** de drie foto's zijn van 1,9 MB naar 119 KB gegaan. Foto's onder de vouw laden pas als je ernaartoe scrolt, dus de pagina is sneller op mobiel.

### 3. Vragen die de docent kan stellen

**Waar zit je validatie?**
De homepagina heeft geen formulier, dus er is geen `$request->validate()`. De controles zitten in de database (alleen `is_actief = 1`, UNIQUE op naam) en in de provider (lege lijst, databasefout).

**Wat gebeurt er als de database uitvalt?**
`Behandeling::getActieveBehandelingen()` gooit een `QueryException`. De provider vangt die af, schrijft de technische fout met `Log::error()` naar `storage/logs/laravel.log` en geeft een Nederlandse melding door aan de view.

**Wat is SRP en waar zie je dat?**
Single Responsibility: één class, één taak. `HomeController` geeft alleen door, `Home\Index` bevat de logica en foutafhandeling, `Behandeling` doet alleen database-werk en de view laat alleen zien.

**Waarom staat de query in het model en niet in de controller?**
Het model is de laag die met de database praat. Zo kan een andere provider dezelfde functie hergebruiken, en blijft de controller schoon.

**Waarom geen JOIN?**
Voor deze pagina is alleen de tabel `behandelingen` nodig. Een JOIN komt pas als je gegevens uit meerdere tabellen combineert, bijvoorbeeld bij afspraken (patiënt + tandarts + behandeling).

**Waarom staat er `#[Table('behandelingen')]` boven het model?**
Laravel maakt van "Behandeling" automatisch "behandelings". Met dit attribuut geef je de echte tabelnaam op.

**Hoe is de pagina responsive?**
Mobile-first: de basis-CSS is voor kleine schermen. In `@media (min-width: 640px)` en `@media (min-width: 768px)` gaan de knoppen, de hero, de behandelingen en het team naast elkaar staan.

**Waarom hebben de foto's een `alt`-tekst, en waarom staan `width` en `height` op de `<img>`?**
De `alt`-tekst wordt voorgelezen door een schermlezer en verschijnt als een foto niet laadt. Met `width` en `height` weet de browser vooraf hoeveel ruimte de foto inneemt, zodat de pagina niet verspringt tijdens het laden. In de CSS zorgt `height: auto` ervoor dat `aspect-ratio` de echte hoogte bepaalt.

**Waarom staan kleuren en maten in CSS-variabelen zoals `--text-muted` en `--space-l`?**
Elke waarde staat op één plek bovenaan `style.css`. De naam zegt waarvoor de waarde dient en niet hoe hij eruitziet, dus als je `--text-muted` aanpast, verandert alle gedempte tekst tegelijk. Alle marges komen uit dezelfde reeks, waardoor de ruimte op de hele pagina gelijk oogt.

**Waar is de skiplink "Direct naar de inhoud" voor?**
Wie met het toetsenbord werkt, hoeft niet eerst langs alle menulinks te tabben. De link is onzichtbaar tot hij focus krijgt en springt naar `<main id="inhoud">`.

### 4. Oefenwijzigingen (zelf oefenen, geen oplossing)

1. **Toon per behandeling hoe lang die ongeveer duurt (bijvoorbeeld "30 minuten").**
   Hint: nieuwe migration voor de kolom, de stored procedure (SELECT uitbreiden), de seeder en `home/index.blade.php`.
2. **Verander de melding die je ziet als er geen actieve behandelingen zijn.**
   Hint: `app/Providers/Home/Index.php`.
