# PBI Uitloggen – testplan en verdediging

> De code van deze PBI is eerder gebouwd in de branch `feature/inloggen-registreren` (samen met inloggen en het registratieformulier). Deze branch geeft de PBI een eigen testplan en verdediging.

## PBI

**User story**
Als ingelogde gebruiker wil ik kunnen uitloggen, zodat niemand anders op dezelfde computer bij mijn gegevens kan.

**Acceptatiecriteria**

```gherkin
Scenario: Uitloggen (happy)
  Gegeven ik ben ingelogd
  Wanneer ik in de header op "Uitloggen" klik
  Dan kom ik op de homepagina met de melding "U bent uitgelogd."
  En zie ik in de header weer "Inloggen" en "Registreren"

Scenario: Na uitloggen een beveiligde pagina openen (unhappy)
  Gegeven ik ben net uitgelogd
  Wanneer ik met de terugknop of de adresbalk naar mijn dashboard ga
  Dan word ik naar de inlogpagina gestuurd

Scenario: Uitloggen via een link van een andere site (unhappy)
  Gegeven een andere site probeert mij uit te loggen zonder geldig CSRF-token
  Wanneer dat verzoek bij SmilePro aankomt
  Dan weigert SmilePro het verzoek (foutcode 419) en blijf ik ingelogd

Scenario: Uitloggen via de adresbalk (unhappy)
  Gegeven ik typ /uitloggen in de adresbalk (GET)
  Wanneer de pagina laadt
  Dan wordt er niet uitgelogd (foutcode 405), want uitloggen kan alleen via de knop (POST)
```

---

## Database

Geen tabel nodig. Sessies staan in bestanden (`SESSION_DRIVER=file`). Uitloggen werkt daardoor ook als de database niet bereikbaar is.

---

## Testplan en testrapport

| Nr | Scenario | Stappen | Testdata (situatie) | Verwacht resultaat | Werkelijk resultaat | Geslaagd ja/nee | Opmerking |
|----|----------|---------|---------------------|--------------------|---------------------|-----------------|-----------|
| 1 | Uitloggen (happy) | Log in en klik in de header op "Uitloggen" | Elke rol | Homepagina met "U bent uitgelogd." In de header staan "Inloggen" en "Registreren". | | | |
| 2 | Terug naar dashboard (unhappy) | Open na test 1 `/dashboard` | Uitgelogd | Je wordt naar de inlogpagina gestuurd. | | | |
| 3 | Terugknop (unhappy) | Klik na test 1 op de terugknop van de browser en vernieuw | Uitgelogd | Na vernieuwen kom je op de inlogpagina. | | | |
| 4 | Zonder CSRF-token (unhappy) | Log in, haal via DevTools het verborgen veld `_token` uit het uitlogformulier en klik op "Uitloggen" | Geen token | Foutcode 419 "Pagina verlopen". Open daarna `/dashboard`: je bent nog steeds ingelogd. | | | |
| 5 | Via de adresbalk (unhappy) | Typ `/uitloggen` in de adresbalk | GET in plaats van POST | Foutcode 405; je bent niet uitgelogd. | | | |
| 6 | Database niet bereikbaar | Stop MySQL in WAMP en klik op "Uitloggen". Start MySQL daarna weer. | MySQL uit | Je bent uitgelogd en ziet "U bent uitgelogd." | | | |
| 7 | Responsive | Bekijk de knop "Uitloggen" op 375px en op 1280px breed | Ingelogd | Mobiel: de knop staat onder het logo, naast je naam. Desktop: rechts in de header. | | | |

### Afwijkingen en verbeterpunten

Vul hier na het testen in:
- Welke test(s) niet slaagden: het nummer, wat je zag en wat je had verwacht.
- Wat je hebt aangepast om het op te lossen, en in welk bestand.
- Verbeterpunten die je wel zag maar niet in deze PBI hebt opgelost.

---

## Verdediging

### 1. Flow

1. In `layouts/app.blade.php` staat een formulier met `method="POST"`, `@csrf` en de knop "Uitloggen".
2. `routes/web.php` stuurt POST `/uitloggen` naar `SessieController@destroy` (groep `auth`).
3. `app/Providers/Sessies/Destroy.php` → `destroy()` doet `Auth::logout()`, `session()->invalidate()` en `session()->regenerateToken()`.
4. Redirect naar `home` met de melding "U bent uitgelogd."

### 2. Keuzes onderbouwd

- **POST met `@csrf` in plaats van een link:** een andere site kan je dan niet ongemerkt uitloggen, bijvoorbeeld met een plaatje dat naar `/uitloggen` verwijst.
- **Sessie leegmaken en nieuw token:** niets van de oude sessie blijft bruikbaar, ook niet op een gedeelde computer.
- **Eigen provider `Sessies\Destroy`:** inloggen (Store) en uitloggen (Destroy) zijn twee acties, dus twee classes (SRP).

### 3. Vragen die de docent kan stellen

**Wat is het verschil tussen `Auth::logout()` en `session()->invalidate()`?**
`Auth::logout()` haalt de gebruiker uit de sessie. `invalidate()` gooit de hele sessie weg en maakt een nieuwe sessie-ID, zodat ook andere gegevens in de sessie weg zijn.

**Waarom krijg je 419 zonder token?**
Laravel controleert bij elke POST het CSRF-token. Klopt het niet, dan wordt het verzoek geweigerd voordat de controller iets doet.

**Waarom geeft GET `/uitloggen` foutcode 405?**
De route bestaat alleen voor POST. Een GET op dat adres is een methode die niet is toegestaan.

### 4. Oefenwijzigingen (zelf oefenen, geen oplossing)

1. **Stuur de gebruiker na het uitloggen naar de inlogpagina in plaats van naar home.**
   Hint: de `redirect()` in `app/Providers/Sessies/Destroy.php`.
2. **Schrijf in de log wie er is uitgelogd.**
   Hint: `Log::info()` met het id van `$request->user()` vóór `Auth::logout()` in `app/Providers/Sessies/Destroy.php`.
