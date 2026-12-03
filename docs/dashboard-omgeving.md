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
| 1 | Naar het dashboard na inloggen (happy) | Log in via "Inloggen" | Een bestaand account | Je komt op `/dashboard` met de melding "U bent ingelogd.", de kop "Welkom, <jouw naam>." en links het menu met "Overzicht" (blauw, want daar ben je). | | | |
| 2 | Naar het dashboard na registreren (happy) | Maak een nieuw account aan via "Registreren" | Een e-mailadres dat nog niet bestaat | Je komt op `/dashboard` met de melding "Uw account is aangemaakt. U bent nu ingelogd." | | | |
| 3 | Link in de header | Klik als ingelogde gebruiker op de homepagina op "Mijn dashboard" | Ingelogd | Je komt op je dashboard. | | | |
| 4 | Dashboard zonder inloggen (unhappy) | Log uit en typ `/dashboard` in de adresbalk. Log daarna in. | Niet ingelogd | Je komt eerst op de inlogpagina. Na het inloggen kom je op het dashboard. | | | |
| 5 | Responsive | Open het dashboard op 375px en op 1280px breed | Ingelogd | Mobiel: het menu staat als knoppen boven de inhoud (zo nodig op twee regels), geen horizontale scrollbalk op de pagina. Desktop: het menu staat als kolom links en blijft staan tijdens het scrollen. De footer staat onderaan het scherm, ook als de pagina kort is. | | | |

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
4. `dashboard/index.blade.php` gebruikt `@extends('layouts.dashboard')`. Die layout zet het menu en de inhoud naast elkaar en gebruikt zelf weer `layouts.app` voor de header en footer.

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

**Wat doet `@stack('styles')` in `layouts/app.blade.php`?**
Daar komt alles terecht wat een onderliggende view met `@push('styles')` aanlevert, hier de link naar `dashboard.css`.

**Hoe is het menu responsive?**
Mobiel: knoppen naast elkaar met `flex-wrap: wrap`, dus past het niet op één regel, dan lopen ze door op de volgende. Vanaf 960px maakt de media query er een kolom van met `grid-template-columns: 13rem minmax(0, 1fr)`. `minmax(0, 1fr)` zorgt dat een brede tabel of lange tekst de kolom niet breder maakt dan het scherm.

**Waarom staat de footer nu altijd onderaan?**
`body` is een flex-kolom met `min-height: 100vh` en `main` heeft `flex: 1`, dus de inhoud vult de ruimte op.

### 4. Oefenwijzigingen (zelf oefenen, geen oplossing)

1. **Verander de welkomstekst op het dashboard.**
   Hint: `resources/views/dashboard/index.blade.php`.
2. **Laat de link "Mijn dashboard" in de header alleen zien als je niet al op het dashboard bent.**
   Hint: `resources/views/layouts/app.blade.php` en `request()->routeIs()`.
