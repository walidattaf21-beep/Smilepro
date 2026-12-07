# PBI Inloggen – testplan en verdediging

> De code van deze PBI is eerder gebouwd in de branch `feature/inloggen-registreren` (samen met uitloggen en het registratieformulier). Deze branch geeft de PBI een eigen testplan en verdediging.

## PBI

**User story**
Als gebruiker (patiënt, tandarts of assistent) wil ik veilig kunnen inloggen, zodat ik bij de onderdelen van SmilePro kan die bij mijn rol horen.

**Acceptatiecriteria**

```gherkin
Scenario: Inloggen (happy)
  Gegeven ik heb een account
  Wanneer ik inlog met het juiste e-mailadres en wachtwoord
  Dan kom ik op de homepagina met de melding "U bent ingelogd."
  En zie ik mijn naam, "Mijn dashboard" en "Uitloggen" in de header

Scenario: Fout wachtwoord of onbekend e-mailadres (unhappy)
  Gegeven ik vul een fout wachtwoord of een e-mailadres zonder account in
  Wanneer ik op "Inloggen" klik
  Dan zie ik "Het e-mailadres of het wachtwoord klopt niet."
  En blijft mijn e-mailadres ingevuld

Scenario: Lege velden (unhappy)
  Gegeven ik vul niets in
  Wanneer ik op "Inloggen" klik
  Dan zie ik "Vul uw e-mailadres in." en "Vul uw wachtwoord in."

Scenario: Te veel inlogpogingen (unhappy)
  Gegeven ik heb al 5 keer fout ingelogd met hetzelfde e-mailadres
  Wanneer ik het nog een keer probeer
  Dan zie ik "Te veel inlogpogingen. Probeer het over ... seconden opnieuw."

Scenario: Terug naar de gevraagde pagina (happy)
  Gegeven ik ben niet ingelogd en klik op "Afspraak maken"
  Wanneer ik daarna inlog als patiënt
  Dan kom ik op de pagina met de vrije tijden in plaats van op de homepagina

Scenario: Database niet bereikbaar (unhappy)
  Gegeven de databaseserver draait niet
  Wanneer ik probeer in te loggen
  Dan zie ik "Inloggen is op dit moment niet mogelijk. Probeer het later opnieuw."
  En zie ik geen foutpagina met SQL
```

---

## Database

Geen nieuwe tabel. `Auth::attempt()` zoekt in `users` op `email` (UNIQUE, NOT NULL) en vergelijkt het wachtwoord met de bcrypt-hash in `password`. De kolom `rol` (ENUM patient, tandarts, assistent) bepaalt welk dashboard je ziet als je via "Mijn dashboard" naar je dashboard gaat.

- **Geen stored procedure:** `Auth::attempt()` zoekt, vergelijkt de hash en start de sessie in één veilige stap.

---

## Testplan en testrapport

Testaccounts (na `php artisan db:seed`): `sanne@smilepro.test` (tandarts), `lotte@smilepro.test` (assistent), wachtwoord `Welkom123`. Maak via "Registreren" ook een patiënt aan.

| Nr | Scenario | Stappen | Testdata (situatie) | Verwacht resultaat | Werkelijk resultaat | Geslaagd ja/nee | Opmerking |
|----|----------|---------|---------------------|--------------------|---------------------|-----------------|-----------|
| 1 | Inloggen (happy) | Klik op "Inloggen" en log in als tandarts | sanne@smilepro.test / Welkom123 | De homepagina met "U bent ingelogd." In de header je naam, "Mijn dashboard" en "Uitloggen". Klik op "Mijn dashboard": het dashboard van de tandarts. | | | |
| 2 | Andere rollen (happy) | Log in als assistent en als patiënt | Eigen accounts | Na het inloggen de homepagina; via "Mijn dashboard" ziet elke rol zijn eigen dashboard en menu. | | | |
| 3 | Fout wachtwoord (unhappy) | Log in met een bestaand e-mailadres en een fout wachtwoord | Wachtwoord "fout" | "Het e-mailadres of het wachtwoord klopt niet." E-mailadres blijft ingevuld, wachtwoord is leeg. | | | |
| 4 | Onbekend e-mailadres (unhappy) | Log in met een e-mailadres zonder account | niemand@test.nl | Precies dezelfde melding als bij test 3. | | | Bewust, zie verdediging |
| 5 | Lege velden (unhappy) | Klik op "Inloggen" zonder iets in te vullen | Leeg | "Vul uw e-mailadres in." en "Vul uw wachtwoord in." | | | |
| 6 | Te veel pogingen (unhappy) | Log 6 keer achter elkaar in met een fout wachtwoord | Zelfde e-mailadres | Bij de 6e poging: "Te veel inlogpogingen. Probeer het over … seconden opnieuw." | | | |
| 7 | Gevraagde pagina (happy) | Log uit, klik op "Afspraak maken" en log in als patiënt | Gast | Na het inloggen kom je op "Vrije tijden". | | | |
| 8 | Al ingelogd | Typ terwijl je bent ingelogd `/inloggen` in de adresbalk | Ingelogd | Je wordt naar je dashboard gestuurd. | | | |
| 9 | Database niet bereikbaar (unhappy) | Stop MySQL in WAMP en log in. Start MySQL daarna weer. | MySQL uit | "Inloggen is op dit moment niet mogelijk. Probeer het later opnieuw." In de log: "Inloggen mislukt door een databasefout." | | | |
| 10 | Wachtwoord versleuteld | Open `users` in phpMyAdmin | Elk account | `password` begint met `$2y$` en is niet het echte wachtwoord. | | | |
| 11 | Responsive | Open `/inloggen` op 375px en op 1280px breed | - | Mobiel: velden onder elkaar, knop over de hele breedte. Desktop: formulier in een smalle kolom in het midden. | | | |

### Afwijkingen en verbeterpunten

Vul hier na het testen in:
- Welke test(s) niet slaagden: het nummer, wat je zag en wat je had verwacht.
- Wat je hebt aangepast om het op te lossen, en in welk bestand.
- Verbeterpunten die je wel zag maar niet in deze PBI hebt opgelost.

---

## Verdediging

### 1. Flow

1. `/inloggen` (GET) → `SessieController@create` → `auth/inloggen.blade.php`. De route zit in de groep `guest`.
2. Het formulier doet een POST naar `/inloggen` → `SessieController@store` → `app/Providers/Sessies/Store.php`.
3. `store()` controleert de invoer met `validate()` en kijkt met `RateLimiter` of er te veel pogingen zijn.
4. `Auth::attempt()` zoekt de gebruiker en vergelijkt de hash (in een try/catch voor databasefouten).
5. Gelukt: `session()->regenerate()` en `redirect()->intended(route('home'))`. Mislukt: poging tellen en terug met een melding.

### 2. Keuzes onderbouwd

- **Eén melding voor fout wachtwoord en onbekend e-mailadres:** anders kan iemand uitzoeken wie patiënt is bij de praktijk (AVG).
- **Na 5 pogingen wachten (per e-mailadres + IP-adres):** zo kan niemand wachtwoorden blijven raden.
- **Nieuwe sessie-ID na inloggen:** een eerder onderschepte sessie-ID is dan niets meer waard (session fixation).
- **Sessies en cache in bestanden:** de inlogpagina werkt ook als de database uitvalt, zodat de try/catch een nette melding kan geven.

### 3. Vragen die de docent kan stellen

**Hoe wordt het wachtwoord gecontroleerd?**
`Auth::attempt()` haalt de hash uit `users` en vergelijkt die met `Hash::check()`. Het echte wachtwoord wordt nergens opgeslagen.

**Wat doet `redirect()->intended()`?**
De `auth`-middleware onthoudt de pagina die een gast wilde openen. Na het inloggen gaat hij daarheen; anders naar de homepagina.

**Waarom na het inloggen naar de homepagina en niet meteen naar het dashboard?**
Iemand die inlogt, wil niet altijd meteen aan het werk; vanaf de homepagina kan hij kiezen. In de header staat "Mijn dashboard", dus het dashboard is één klik verder. Wilde hij een beveiligde pagina openen, dan brengt `intended()` hem daar direct naartoe.

**Waarom staat de inlogroute in de groep `guest`?**
Een ingelogde gebruiker hoeft niet nog een keer in te loggen en wordt naar zijn dashboard gestuurd.

### 4. Oefenwijzigingen (zelf oefenen, geen oplossing)

1. **Laat bezoekers na 3 in plaats van 5 foute pogingen wachten.**
   Hint: `MAX_POGINGEN` in `app/Providers/Sessies/Store.php`.
2. **Verander de melding na het inloggen in "Welkom terug, <naam>."**
   Hint: de `with('succes', ...)` in `app/Providers/Sessies/Store.php` en `Auth::user()->name`.
