# PBI Dashboard omgeving – testplan en verdediging

## PBI

**User story**
Als ingelogde gebruiker wil ik na het inloggen in een eigen dashboard-omgeving komen, zodat ik op één vaste plek bij mijn onderdelen kan.

**Acceptatiecriteria**

```gherkin
Scenario: Naar het dashboard na inloggen (happy)
  Gegeven ik heb een account
  Wanneer ik inlog of mij registreer
  Dan kom ik op mijn dashboard
  En zie ik een welkomstekst met mijn naam en een menu

Scenario: Dashboard openen zonder in te loggen (unhappy)
  Gegeven ik ben niet ingelogd
  Wanneer ik het adres van het dashboard open
  Dan word ik naar de inlogpagina gestuurd
  En kom ik na het inloggen alsnog op mijn dashboard
```

---

## Database

Geen wijziging. De naam in de welkomstekst komt uit de tabel `users` via `Auth::user()`.

---

## Testplan en testrapport

| Nr | Scenario | Stappen | Testdata (situatie) | Verwacht resultaat | Werkelijk resultaat | Geslaagd ja/nee | Opmerking |
|----|----------|---------|---------------------|--------------------|---------------------|-----------------|-----------|
| 1 | Naar het dashboard na inloggen (happy) | Log in via "Inloggen" | Een bestaand account | Je komt op `/dashboard` met de melding "U bent ingelogd.", de kop "Welkom, <jouw naam>." en bovenaan de donkere balk met het menu; onder "Overzicht" staat een streep, want daar ben je. | | | |
| 2 | Naar het dashboard na registreren (happy) | Maak een nieuw account aan via "Registreren" | Een e-mailadres dat nog niet bestaat | Je komt op `/dashboard` met de melding "Uw account is aangemaakt. U bent nu ingelogd." | | | |
| 3 | Link in de header | Klik als ingelogde gebruiker op de homepagina op "Mijn dashboard". Klik daarna onderaan het dashboard op "Naar de website van SmilePro". | Ingelogd | Je komt op je dashboard, en met de tweede link weer op de homepagina. | | | |
| 4 | Dashboard zonder inloggen (unhappy) | Log uit en typ `/dashboard` in de adresbalk. Log daarna in. | Niet ingelogd | Je komt eerst op de inlogpagina. Na het inloggen kom je op het dashboard. | | | |
| 5 | Responsive | Open het dashboard op 375px en op 1280px breed | Ingelogd | Mobiel: op de eerste regel van de balk het logo en "Uitloggen", daaronder het menu; past het menu niet, dan scroll je het zijwaarts (rechts vervaagt het). Geen horizontale scrollbalk op de pagina. Desktop: logo, menu, naam met rol en "Uitloggen" op één regel. De balk blijft bovenaan staan tijdens het scrollen. De footer staat onderaan het scherm, ook als de pagina kort is. | | | |

### Afwijkingen en verbeterpunten

Vul hier na het testen in:
- Welke test(s) niet slaagden: het nummer, wat je zag en wat je had verwacht.
- Wat je hebt aangepast om het op te lossen, en in welk bestand.
- Verbeterpunten die je wel zag maar niet in deze PBI hebt opgelost.

---

## Verdediging

### 1. Flow

1. Na het inloggen stuurt `Sessies\Store::store()` de gebruiker met `redirect()->intended(route('dashboard'))` naar `/dashboard`.
2. `routes/web.php` stuurt `/dashboard` naar `DashboardController@index`. De route zit in de `auth`-groep, dus een gast komt hier niet.
3. `DashboardController::index()` geeft de view `dashboard.index` terug.
4. `dashboard/index.blade.php` gebruikt `@extends('layouts.dashboard')`. Die layout is een eigen pagina (los van de website-layout `layouts.app`): een donkere balk met logo, het menu van de rol en "Uitloggen", daaronder de inhoud. Zo ziet de omgeving na het inloggen eruit als een programma en niet als de website, zoals in de wireframe.

### 2. Keuzes onderbouwd

- **Een aparte layout `layouts/dashboard.blade.php`:** elke pagina na het inloggen krijgt hetzelfde menu, zonder dat je het in elke view opnieuw typt.
- **Een eigen stylesheet `public/css/dashboard.css`:** de layout laadt die met `@push('styles')`, dus bezoekers van de homepagina downloaden hem niet.
- **Geen provider voor deze actie:** de pagina haalt niets uit de database op. Volgens de afspraak mag zo'n actie direct een view teruggeven.
- **`aria-current="page"` op de actieve menulink:** een schermlezer zegt dan "huidige pagina", en dezelfde regel geeft de link in de CSS de blauwe kleur.

### 3. Vragen die de docent kan stellen

**Hoe komt de gebruiker na het inloggen op het dashboard?**
`redirect()->intended(route('dashboard'))` in `Sessies\Store` en `Registraties\Store`. Had de gebruiker eerst een andere beveiligde pagina gevraagd, dan gaat hij daarheen.

**Wat gebeurt er als een gast `/dashboard` opent?**
De `auth`-middleware stuurt hem naar de route `login`.

**Waarom een eigen layout voor het dashboard en niet `layouts.app`?**
Na het inloggen heb je het menu van de website (Afspraken, Behandelingen, Ons team) niet nodig, maar wel het menu van je rol. Een eigen layout laadt `style.css` (kleuren, knoppen, formulieren) en `dashboard.css`, en toont alleen wat bij het werk hoort.

**Hoe is het menu responsive?**
De balk is een CSS-grid met `grid-template-areas`. Mobiel: `"logo account" / "menu menu"`, dus het menu staat op een eigen regel en scrollt zijwaarts met `overflow-x: auto`. Vanaf 960px wordt het `"logo menu account"`, alles op één regel. De naam en rol staan er pas vanaf 1200px naast, omdat ze anders niet passen naast vijf menu-items.

**Waarom staat de footer nu altijd onderaan?**
`body` is een flex-kolom met `min-height: 100vh` en `main` heeft `flex: 1`, dus de inhoud vult de ruimte op.

### 4. Oefenwijzigingen (zelf oefenen, geen oplossing)

1. **Verander de welkomstekst op het dashboard.**
   Hint: `resources/views/dashboard/index.blade.php`.
2. **Geef de balk een andere kleur, bijvoorbeeld het blauw van de knoppen.**
   Hint: `.app-balk` in `public/css/dashboard.css` en de kleuren in `:root` van `public/css/style.css`.
