# PBI Inloggen en registreren – testplan en verdediging

> Inloggen en uitloggen hebben nu elk een eigen document: `docs/inloggen.md` en `docs/uitloggen.md`. Registreren als patiënt staat in `docs/registreren-als-patient.md`.

## PBI (aanname – leg naast de PBI in DevOps)

**User story**
Als patiënt wil ik een account aanmaken en kunnen inloggen, zodat ik online een afspraak kan maken en mijn afspraken kan bekijken.

**Acceptatiecriteria**
- Op de homepagina staat een blok "Afspraken" met de links "Afspraak maken" en "Mijn afspraken".
- Wie niet is ingelogd en op zo'n link klikt, komt op de inlogpagina. Na het inloggen gaat de bezoeker door naar de pagina die hij wilde openen.
- Registreren kan met naam, e-mailadres en wachtwoord (minimaal 8 tekens, twee keer ingevuld). Een e-mailadres kan maar één keer worden gebruikt.
- Na registreren of inloggen ziet de gebruiker zijn naam en een knop "Uitloggen" in de header.
- Na 5 mislukte inlogpogingen moet de bezoeker even wachten.
- Bij een fout ziet de bezoeker een Nederlandse melding bij het juiste veld. De ingevulde naam en het e-mailadres blijven staan.
- "Afspraak maken" gaat naar de vrije tijden (PBI Vrije tijden bekijken), "Mijn afspraken" naar het dashboard (PBI Afspraak maken). Beide vragen eerst om in te loggen.

**Gherkin**

```gherkin
Scenario: Registreren (happy)
  Given ik heb nog geen account
  When ik mijn naam, een nieuw e-mailadres en twee keer hetzelfde wachtwoord van minstens 8 tekens invul
  Then wordt mijn account aangemaakt
  And ben ik ingelogd en zie ik de melding "Uw account is aangemaakt. U bent nu ingelogd."

Scenario: Registreren met een e-mailadres dat al bestaat (unhappy)
  Given er bestaat al een account met mijn e-mailadres
  When ik mij registreer met dat e-mailadres
  Then zie ik bij het e-mailadres de melding "Dit e-mailadres is al in gebruik."
  And wordt er geen tweede account aangemaakt

Scenario: Registreren met ongeldige invoer (unhappy)
  Given ik ben op de registratiepagina
  When ik velden leeg laat, een ongeldig e-mailadres invul, of een te kort of niet-gelijk wachtwoord kies
  Then zie ik bij elk fout veld een Nederlandse melding
  And blijven mijn naam en e-mailadres ingevuld

Scenario: Inloggen (happy)
  Given ik heb een account
  When ik inlog met het juiste e-mailadres en wachtwoord
  Then ben ik ingelogd en zie ik mijn naam in de header

Scenario: Inloggen met een fout wachtwoord (unhappy)
  Given ik heb een account
  When ik inlog met een fout wachtwoord
  Then zie ik de melding "Het e-mailadres of het wachtwoord klopt niet."

Scenario: Te veel inlogpogingen (unhappy)
  Given ik heb al 5 keer fout ingelogd met hetzelfde e-mailadres
  When ik het nog een keer probeer
  Then zie ik de melding "Te veel inlogpogingen. Probeer het over ... seconden opnieuw."

Scenario: Afspraak maken zonder in te loggen (unhappy)
  Given ik ben niet ingelogd
  When ik op "Afspraak maken" klik
  Then kom ik op de inlogpagina
  And na het inloggen kom ik op de pagina met de vrije tijden
```

---

## Database

- Geen nieuwe tabel: de tabel `users` van Laravel bevat alles wat nodig is.
  - `id`: PRIMARY KEY
  - `email`: UNIQUE en NOT NULL
  - `name` en `password`: NOT NULL
- **Geen stored procedure:** inloggen gebeurt met `Auth::attempt()`. Die zoekt de gebruiker op, vergelijkt het versleutelde wachtwoord en start de sessie in één veilige stap. Registreren is één simpele INSERT in één tabel, en `User::create()` versleutelt het wachtwoord zelf via de cast `'hashed'`. Een stored procedure zou hier alleen dubbel werk zijn.
- **Geen JOIN:** er zijn alleen gegevens uit één tabel nodig.

---

## Testplan en testrapport

Voor de tests: maak met "Registreren" eerst één testaccount aan. SQL voer je uit in phpMyAdmin of in de MySQL-console op database `smilepro`.

| Nr | Scenario | Stappen | Testdata (situatie) | Verwacht resultaat | Werkelijk resultaat | Geslaagd ja/nee | Opmerking |
|----|----------|---------|---------------------|--------------------|---------------------|-----------------|-----------|
| 1 | Registreren (happy) | Klik in de header op "Registreren", vul alles in en klik op "Account aanmaken" | Een e-mailadres dat nog niet in `users` staat, wachtwoord van 8+ tekens, twee keer gelijk | Je gaat naar je dashboard met de melding "Uw account is aangemaakt. U bent nu ingelogd." In de header staan je naam en "Uitloggen". In `users` staat één nieuwe regel. | | | |
| 2 | Registreren met lege velden (unhappy) | Klik op "Account aanmaken" zonder iets in te vullen | Alle velden leeg | Je blijft op de registratiepagina. Bij de velden staan "Vul uw naam in.", "Vul uw e-mailadres in." en "Kies een wachtwoord." Er is niets opgeslagen. | | | |
| 3 | Registreren met ongeldige invoer (unhappy) | Vul een e-mailadres zonder @ in en een wachtwoord van 4 tekens | Ongeldig e-mailadres, te kort wachtwoord | De meldingen "Vul een geldig e-mailadres in." en "Het wachtwoord moet minimaal 8 tekens lang zijn." De ingevulde naam en het e-mailadres blijven staan, de wachtwoordvelden zijn leeg. | | | |
| 4 | Wachtwoorden verschillen (unhappy) | Vul bij "Herhaal wachtwoord" iets anders in dan bij "Wachtwoord" | Twee verschillende wachtwoorden | De melding "De twee wachtwoorden zijn niet hetzelfde." Er is niets opgeslagen. | | | |
| 5 | E-mailadres bestaat al (unhappy) | Log uit en registreer opnieuw met het e-mailadres van test 1, maar dan met hoofdletters | Een e-mailadres dat al bij een ander account hoort | De melding "Dit e-mailadres is al in gebruik." In `users` staat dat adres nog steeds maar één keer. | | | |
| 6 | Inloggen (happy) | Klik op "Inloggen" en log in met het account van test 1 | Juist e-mailadres en wachtwoord | Je gaat naar de homepagina met de melding "U bent ingelogd." In de header staan je naam en "Uitloggen". | | | |
| 7 | Fout wachtwoord of onbekend e-mailadres (unhappy) | Log in met een fout wachtwoord, en daarna met een e-mailadres zonder account | Bestaand e-mailadres met fout wachtwoord; onbekend e-mailadres | Beide keren dezelfde melding: "Het e-mailadres of het wachtwoord klopt niet." Het e-mailadres blijft ingevuld. | | | Zelfde melding is bewust, zie verdediging |
| 8 | Inloggen met lege velden (unhappy) | Klik op "Inloggen" zonder iets in te vullen | Beide velden leeg | De meldingen "Vul uw e-mailadres in." en "Vul uw wachtwoord in." | | | |
| 9 | Te veel inlogpogingen (unhappy) | Log 6 keer achter elkaar in met hetzelfde e-mailadres en een fout wachtwoord | Steeds hetzelfde e-mailadres, steeds fout | Bij de 6e poging: "Te veel inlogpogingen. Probeer het over … seconden opnieuw." Na een minuut kun je weer inloggen. | | | |
| 10 | Afspraak maken als gast (unhappy) | Log uit, klik op de homepagina op "Afspraak maken" en log daarna in | Niet ingelogd | Na de klik kom je op de inlogpagina. Na het inloggen als patiënt kom je op de pagina "Vrije tijden", niet op de homepagina. | | | |
| 11 | Inlogpagina terwijl je bent ingelogd | Typ terwijl je bent ingelogd `/inloggen` en `/registreren` in de adresbalk | Ingelogd | Je wordt doorgestuurd naar je dashboard. | | | |
| 12 | Uitloggen | Klik in de header op "Uitloggen" en open daarna `/dashboard` | Ingelogd | Je gaat naar home met de melding "U bent uitgelogd." In de header staan weer "Inloggen" en "Registreren". `/dashboard` stuurt je naar de inlogpagina. | | | |
| 13 | Databasefout (unhappy) | Stop MySQL in WAMP. Probeer dan in te loggen en te registreren. Open daarna `storage/logs/laravel.log`. | De databaseserver draait niet | Na een paar seconden zie je "Inloggen is op dit moment niet mogelijk. Probeer het later opnieuw." of "Uw account kon niet worden aangemaakt. Probeer het later opnieuw." Je ziet geen 500-pagina en geen SQL-tekst. In de log staan de technische fouten. | | | Start MySQL daarna weer |
| 14 | Wachtwoord versleuteld | Open de tabel `users` in phpMyAdmin | Het account van test 1 | De kolom `password` begint met `$2y$` (bcrypt) en bevat niet het echte wachtwoord. | | | |
| 15 | Responsive | Open home, inloggen en registreren in Chrome DevTools op 375px en op 1280px breed | Standaard pagina's | Mobiel: velden onder elkaar met het label erboven, knoppen over de volle breedte, menu en account onder het logo, geen horizontale scrollbalk. Desktop: logo, menu en account op één regel, het formulier in een smalle kolom in het midden, "Afspraak maken" en "Mijn afspraken" naast elkaar. | | | |

### Afwijkingen en verbeterpunten

Vul hier na het testen in:
- Welke test(s) niet slaagden: het nummer, wat je zag en wat je had verwacht.
- Wat je hebt aangepast om het op te lossen, en in welk bestand.
- Verbeterpunten die je wel zag maar niet in deze PBI hebt opgelost (bijvoorbeeld voor een volgende sprint).

---

## Verdediging

### 1. Flow van klik tot database en terug

**Registreren**
1. Het formulier stuurt een POST naar `/registreren`. `routes/web.php` stuurt dat naar `RegistratieController@store`. De `guest`-middleware laat alleen bezoekers door die niet zijn ingelogd.
2. `RegistratieController::store()` maakt `new Store()` aan en geeft het resultaat van `store($request)` terug.
3. `app/Providers/Registraties/Store.php` → `store()` controleert de invoer met `validate()`. De `unique:users,email`-regel kijkt in de database of het e-mailadres al bestaat.
4. `User::create()` voert de INSERT uit. Het wachtwoord wordt daarbij versleuteld door de cast `'hashed'` in `app/Models/User.php`.
5. `Auth::login()` logt de nieuwe gebruiker in, `session()->regenerate()` maakt een nieuwe sessie-ID en `redirect()->intended()` stuurt hem door met een succesmelding.

**Inloggen**
1. Het formulier stuurt een POST naar `/inloggen`, dat gaat naar `SessieController@store`.
2. `app/Providers/Sessies/Store.php` → `store()` controleert de invoer en kijkt met `RateLimiter` of er te veel pogingen zijn.
3. `Auth::attempt()` zoekt de gebruiker in `users` en vergelijkt het wachtwoord met de opgeslagen hash.
4. Gelukt: nieuwe sessie-ID en een redirect naar de pagina die de bezoeker wilde openen. Mislukt: de poging wordt geteld en de bezoeker gaat terug naar het formulier met een melding.

**Afspraak maken als gast**
De route `/vrije-tijden` (achter de knop "Afspraak maken") zit in een groep met `auth`. Laravel onthoudt de gevraagde pagina en stuurt de gast naar de route `login`. Na het inloggen haalt `redirect()->intended()` die pagina weer op.

### 2. Keuzes onderbouwd

- **Eén provider-class per actie (SRP):** `Sessies\Store` logt in, `Sessies\Destroy` logt uit en `Registraties\Store` registreert. De controllers geven alleen door.
- **Validatie op de server én in de database:** `validate()` met `unique` geeft een duidelijke melding. De UNIQUE-constraint op `email` is het vangnet als twee mensen precies tegelijk registreren. Die fout (MySQL-code 1062) wordt afgevangen en geeft dezelfde melding.
- **`novalidate` op de formulieren:** de browser controleert niets zelf, zodat elke melding van de server komt, in het Nederlands en op dezelfde plek. Zo zie je ook dat de echte controle op de server zit. `required` blijft staan, zodat een schermlezer weet dat een veld verplicht is.
- **Beveiliging (AVG en "veilige inlogomgeving" uit de opdracht):**
  - wachtwoorden versleuteld met bcrypt
  - na 5 pogingen wachten
  - een nieuwe sessie-ID na het inloggen
  - uitloggen via POST met `@csrf`
  - dezelfde foutmelding voor een onbekend e-mailadres en een fout wachtwoord
- **Sessies en cache in bestanden (`SESSION_DRIVER=file`, `CACHE_STORE=file`):** zo blijft de inlogpagina werken als de database uitvalt, en kan de try/catch een nette melding geven in plaats van een 500-pagina.

### 3. Vragen die de docent kan stellen

**Waar zit je validatie?**
In `Registraties\Store` en `Sessies\Store`, met `$request->validate()` en Nederlandse meldingen. Daarnaast in de database: de UNIQUE-constraint op `users.email`. In de HTML staat `novalidate`, dus zonder server is er geen controle.

**Hoe wordt het wachtwoord opgeslagen?**
Versleuteld met bcrypt. In `User.php` staat de cast `'password' => 'hashed'`, dus `User::create()` versleutelt het automatisch. `Auth::attempt()` vergelijkt bij het inloggen de hash, nooit het wachtwoord zelf.

**Waarom krijg je bij een onbekend e-mailadres dezelfde melding als bij een fout wachtwoord?**
Anders kan iemand uitzoeken welke e-mailadressen een account hebben bij de praktijk. Dat is privacygevoelige informatie (AVG).

**Wat doen de middleware `auth` en `guest`?**
`auth` laat alleen ingelogde gebruikers door en stuurt gasten naar de route `login`. `guest` doet het omgekeerde: een ingelogde gebruiker wordt naar zijn dashboard gestuurd in plaats van nog een keer de inlog- of registratiepagina te krijgen.

**Wat doet `@csrf`, en waarom is uitloggen een formulier met POST?**
`@csrf` zet een geheime code in het formulier, zodat alleen formulieren van onze eigen site iets kunnen versturen. Was uitloggen een gewone link (GET), dan zou een andere site je ongemerkt kunnen uitloggen met bijvoorbeeld een plaatje.

**Wat is `redirect()->intended()`?**
Als een gast op "Afspraak maken" klikt, onthoudt Laravel die pagina. Na het inloggen stuurt `intended()` hem daarnaartoe. Is er niets onthouden, dan gaat hij na het inloggen naar de homepagina (en na registreren naar zijn dashboard).

**Waarom staat `validate()` bij registreren binnen de try?**
De `unique`-regel stelt zelf een vraag aan de database. Valt die uit, dan komt er een `QueryException` en die moet ook netjes worden afgevangen. Een gewone invoerfout (`ValidationException`) wordt niet afgevangen en gaat gewoon terug naar het formulier.

**Waarom geen stored procedure?**
`Auth::attempt()` en `User::create()` doen het veilig in één stap, inclusief het versleutelen en vergelijken van het wachtwoord. Een stored procedure zou dat dubbel doen. Er is ook geen JOIN nodig, want alles staat in één tabel.

### 4. Oefenwijzigingen (zelf oefenen, geen oplossing)

1. **Voeg bij registreren een verplicht telefoonnummer toe.**
   Hint: nieuwe migration voor de kolom in `users`, `#[Fillable]` in `app/Models/User.php`, de regels en meldingen in `app/Providers/Registraties/Store.php`, en een extra veld in `resources/views/auth/registreren.blade.php`.
2. **Laat bezoekers na 3 in plaats van 5 foute pogingen wachten, en pas de melding aan.**
   Hint: `app/Providers/Sessies/Store.php`.
