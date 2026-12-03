# PBI Dashboard per rol na inloggen – testplan en verdediging

## PBI

**User story**
Als medewerker of patiënt wil ik na het inloggen een dashboard zien dat bij mijn rol past, zodat ik alleen de onderdelen zie die ik nodig heb en niet bij gegevens van andere rollen kan.

**Acceptatiecriteria**

```gherkin
Scenario: Dashboard dat bij de rol past (happy)
  Gegeven ik heb een account met de rol patiënt, tandarts of assistent
  Wanneer ik inlog
  Dan zie ik in de balk bovenaan mijn naam en mijn rol
  En zie ik in het menu en als tegels alleen de onderdelen van mijn rol

Scenario: Pagina van een andere rol openen (unhappy)
  Gegeven ik ben ingelogd met een rol
  Wanneer ik het adres open van een pagina die bij een andere rol hoort
  Dan krijg ik foutcode 403 met de melding "U heeft geen toegang tot deze pagina."
  En zie ik geen gegevens van die pagina

Scenario: Rol nog zonder onderdelen (unhappy)
  Gegeven er staan voor mijn rol nog geen onderdelen klaar
  Wanneer ik mijn dashboard open
  Dan zie ik de melding "Voor uw rol staan nog geen onderdelen klaar."
```

---

## Database

**Wijziging tabel `users`** (migration `2026_12_03_000001_add_rol_to_users_table.php`)

| Kolom | Datatype | Lengte | NULL | Sleutel | Omschrijving |
|-------|----------|--------|------|---------|--------------|
| rol | ENUM('patient', 'tandarts', 'assistent') | - | nee | - | Rol van de gebruiker, standaard 'patient' |

- De ENUM is de controle in de database: een andere rol dan deze drie kan niet worden opgeslagen.
- De standaardwaarde is 'patient', dus wie zich registreert is altijd patiënt.
- Medewerkers registreren zich niet zelf. De `MedewerkerSeeder` maakt twee tandartsen en één assistent aan, allemaal met het wachtwoord `Welkom123`:
  - `sanne@smilepro.test` (tandarts)
  - `noor@smilepro.test` (tandarts)
  - `lotte@smilepro.test` (assistent)

Draai na het binnenhalen van deze branch: `php artisan migrate` en `php artisan db:seed --class=MedewerkerSeeder`.

---

## Testplan en testrapport

| Nr | Scenario | Stappen | Testdata (situatie) | Verwacht resultaat | Werkelijk resultaat | Geslaagd ja/nee | Opmerking |
|----|----------|---------|---------------------|--------------------|---------------------|-----------------|-----------|
| 1 | Dashboard patiënt (happy) | Registreer een nieuw account | Een nieuw account | In het menu links staat "PATIËNT" boven de onderdelen, en in de balk onder je naam "Patiënt". In de tabel `users` staat bij dit account `rol = patient`. | | | |
| 2 | Dashboard tandarts (happy) | Log in als tandarts | Een account met de rol tandarts uit de seeder | Boven het menu staat "TANDARTS". Je ziet alleen de onderdelen voor tandartsen. | | | |
| 3 | Dashboard assistent (happy) | Log in als assistent | Een account met de rol assistent uit de seeder | Boven het menu staat "ASSISTENT". Je ziet alleen de onderdelen voor assistenten. | | | |
| 4 | Pagina van een andere rol (unhappy) | Log in als patiënt en typ het adres van een tandartspagina in, bijvoorbeeld `/agenda` | Ingelogd als patiënt | Foutcode 403, de kop "Geen toegang" en de melding "U heeft geen toegang tot deze pagina. Deze pagina hoort bij een andere rol." Er is geen agenda te zien. De knop "Naar mijn dashboard" werkt. | | | `/agenda` bestaat zodra de PBI Agenda bekijken in dev staat |
| 5 | Pagina van een rol als gast (unhappy) | Log uit en typ `/agenda` in | Niet ingelogd | Je wordt naar de inlogpagina gestuurd (eerst inloggen, daarna pas de rolcontrole). | | | |
| 6 | Rol nog zonder onderdelen (unhappy) | Haal in `config/dashboard.php` alle onderdelen bij één rol weg en log in met die rol | Een rol met een lege lijst | De melding "Voor uw rol staan nog geen onderdelen klaar." Zet de onderdelen daarna terug. | | | |
| 7 | Rol in de database (unhappy, database) | Voer uit: `UPDATE users SET rol = 'directeur' WHERE id = 1;` | Een rol die niet bestaat | MySQL weigert de waarde ("Data truncated for column 'rol'"), de rol blijft ongewijzigd. | | | |
| 8 | Responsive | Open het dashboard als tandarts op 375px en op 1280px breed | Ingelogd | Mobiel: tegels onder elkaar en het menu onder het logo. Vanaf 640px staan de tegels in twee kolommen, vanaf 960px in drie. Desktop: het menu staat links met de rol erboven, je naam en rol rechts in de balk. | | | |

### Afwijkingen en verbeterpunten

Vul hier na het testen in:
- Welke test(s) niet slaagden: het nummer, wat je zag en wat je had verwacht.
- Wat je hebt aangepast om het op te lossen, en in welk bestand.
- Verbeterpunten die je wel zag maar niet in deze PBI hebt opgelost.

---

## Verdediging

### 1. Flow

1. `routes/web.php` stuurt `/dashboard` naar `DashboardController@index` (alleen met `auth`).
2. `DashboardController::index()` maakt `new Index()` aan en geeft de ingelogde gebruiker mee.
3. `app/Providers/Dashboards/Index.php` → `index()` haalt de rolnaam op met `User::getRolNaam()`, en de tegels voor die rol uit `config/dashboard.php`.
4. `dashboard/index.blade.php` toont de tegels, of een melding als er geen zijn. `layouts/dashboard.blade.php` toont hetzelfde lijstje als menu.
5. Een pagina voor één rol krijgt in `routes/web.php` de middleware `rol:tandarts`. `app/Http/Middleware/ControleerRol.php` → `handle()` controleert met `User::heeftRol()` en doet `abort(403)` als de rol niet klopt. Laravel toont dan `errors/403.blade.php`.

### 2. Keuzes onderbouwd

- **ENUM met een standaardwaarde in de database:** een onbekende rol kan niet in de tabel komen, en een nieuw account is automatisch patiënt.
- **`rol` niet in `#[Fillable]`:** ook als iemand een extra veld `rol=tandarts` meestuurt met het registratieformulier, kan `User::create()` de rol niet vullen.
- **Middleware in plaats van een check in elke controller:** de controle staat op één plek en je ziet in `routes/web.php` meteen welke rol bij welke pagina hoort.
- **Menu per rol in `config/dashboard.php`:** het menu en de tegels komen uit dezelfde lijst, dus een nieuw onderdeel voeg je op één plek toe. Het menu is alleen gemak; de echte beveiliging blijft de middleware.
- **`updateOrCreate` in de `MedewerkerSeeder`:** de seeder kan vaker draaien zonder dubbele accounts.

### 3. Vragen die de docent kan stellen

**Waar wordt gecontroleerd of iemand een pagina mag zien?**
In `ControleerRol::handle()`. De route geeft de toegestane rollen mee, bijvoorbeeld `rol:tandarts,assistent`.

**Wat is het verschil tussen 302 naar inloggen en 403?**
302 krijgt een gast van de `auth`-middleware: eerst inloggen. 403 krijgt iemand die wel is ingelogd maar de verkeerde rol heeft.

**Wat gebeurt er als een patiënt de link naar de agenda zelf intypt?**
Het menu laat de link niet zien, maar de route heeft `rol:tandarts`, dus de middleware geeft 403.

**Waarom staat `rol` niet in Fillable?**
Mass assignment: anders kan iemand bij het registreren een extra veld meesturen en zichzelf tandarts maken.

**Hoe komen medewerkers aan een account?**
Via de `MedewerkerSeeder`. Een PBI om medewerkers te beheren staat niet in de user story mapping.

**Wat doet `string ...$rollen`?**
Dat zijn "variadische" parameters: de functie accepteert één of meer rollen en zet ze in een array.

### 4. Oefenwijzigingen (zelf oefenen, geen oplossing)

1. **Voeg een vierde rol "mondhygienist" toe die hetzelfde menu krijgt als een tandarts.**
   Hint: een nieuwe migration voor de ENUM, `User::ROLNAMEN`, `config/dashboard.php` en de seeder.
2. **Verander de tekst op de 403-pagina.**
   Hint: `resources/views/errors/403.blade.php`.
