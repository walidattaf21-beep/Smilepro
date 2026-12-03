# PBI Dashboard omgeving – testplan en verdediging

## PBI

**User story**
Als ingelogde gebruiker wil ik een eigen dashboard-omgeving, zodat ik op één vaste plek bij mijn onderdelen kan.

**Acceptatiecriteria**

```gherkin
Scenario: Naar het dashboard (happy)
  Gegeven ik ben ingelogd
  Wanneer ik in de header op "Mijn dashboard" klik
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
| 1 | Naar het dashboard (happy) | Log in via "Inloggen" en klik in de header op "Mijn dashboard" | Een bestaand account | Na het inloggen kom je op de homepagina. Na de klik kom je op `/dashboard` met de kop "Welkom, <jouw naam>." en links het menu met "Overzicht" lichtblauw (daar ben je). | | | |
| 2 | Naar het dashboard na registreren (happy) | Maak een nieuw account aan via "Registreren" | Een e-mailadres dat nog niet bestaat | Je komt op `/dashboard` met de melding "Uw account is aangemaakt. U bent nu ingelogd." | | | |
| 3 | Link in de header | Klik als ingelogde gebruiker op de homepagina op "Mijn dashboard". Klik daarna in de balk bovenaan op "Home" (of op het logo). | Ingelogd | Je komt op je dashboard, en met "Home" weer op de homepagina. | | | |
| 4 | Dashboard zonder inloggen (unhappy) | Log uit en typ `/dashboard` in de adresbalk. Log daarna in. | Niet ingelogd | Je komt eerst op de inlogpagina. Na het inloggen kom je op het dashboard. | | | |
| 5 | Responsive | Open het dashboard op 375px en op 1280px breed | Ingelogd | Mobiel: de balk met logo, "Home" en "Uitloggen", daaronder het menu als rij; past het niet, dan scroll je het zijwaarts (rechts vervaagt het). Geen horizontale scrollbalk op de pagina. Desktop: het menu staat als kolom links met de rol erboven en blijft staan tijdens het scrollen; de balk blijft bovenaan. | | | |

### Afwijkingen en verbeterpunten

Vul hier na het testen in:
- Welke test(s) niet slaagden: het nummer, wat je zag en wat je had verwacht.
- Wat je hebt aangepast om het op te lossen, en in welk bestand.
- Verbeterpunten die je wel zag maar niet in deze PBI hebt opgelost.

---

## Verdediging

### 1. Flow

1. Na het inloggen stuurt `Sessies\Store::store()` de gebruiker met `redirect()->intended(route('home'))` naar de homepagina (of naar de pagina die hij wilde openen). In de header staat de link "Mijn dashboard" naar `/dashboard`.
2. `routes/web.php` stuurt `/dashboard` naar `DashboardController@index`. De route zit in de `auth`-groep, dus een gast komt hier niet.
3. `DashboardController::index()` geeft de view `dashboard.index` terug.
4. `dashboard/index.blade.php` gebruikt `@extends('layouts.dashboard')`. Die layout is een eigen pagina (los van de website-layout `layouts.app`): een donkere balk met logo, "Home" en "Uitloggen", daaronder links het menu van de rol en rechts de inhoud. Zo ziet de omgeving na het inloggen eruit als een programma en niet als de website.

### 2. Keuzes onderbouwd

- **Een aparte layout `layouts/dashboard.blade.php`:** elke pagina na het inloggen krijgt hetzelfde menu, zonder dat je het in elke view opnieuw typt.
- **Een eigen stylesheet `public/css/dashboard.css`:** de layout laadt die met `@push('styles')`, dus bezoekers van de homepagina downloaden hem niet.
- **Geen provider voor deze actie:** de pagina haalt niets uit de database op. Volgens de afspraak mag zo'n actie direct een view teruggeven.
- **`aria-current="page"` op de actieve menulink:** een schermlezer zegt dan "huidige pagina", en dezelfde regel geeft de link in de CSS de blauwe kleur.

### 3. Vragen die de docent kan stellen

**Hoe komt de gebruiker op het dashboard?**
Via "Mijn dashboard" in de header. Na het inloggen gaat hij met `redirect()->intended(route('home'))` naar de homepagina, tenzij hij eerst een beveiligde pagina vroeg (zoals `/dashboard`): dan gaat hij daarheen. Na registreren gaat hij wel direct naar het dashboard (`Registraties\Store`).

**Wat gebeurt er als een gast `/dashboard` opent?**
De `auth`-middleware stuurt hem naar de route `login`.

**Waarom een eigen layout voor het dashboard en niet `layouts.app`?**
Na het inloggen heb je het menu van de website (Afspraken, Behandelingen, Ons team) niet nodig, maar wel het menu van je rol. Een eigen layout laadt `style.css` (kleuren, knoppen, formulieren) en `dashboard.css`, en toont alleen wat bij het werk hoort.

**Hoe is het menu responsive?**
Mobiel staat het menu als rij onder de balk en scrollt het zijwaarts met `overflow-x: auto`. Vanaf 960px wordt `.app-omgeving` een grid met `grid-template-columns: 15rem minmax(0, 1fr)`: het menu links, de inhoud rechts. `minmax(0, 1fr)` zorgt dat een brede tabel de kolom niet breder maakt dan het scherm. Met `position: sticky` blijft het menu in beeld tijdens het scrollen.

**Waarom staat de footer nu altijd onderaan?**
`body` is een flex-kolom met `min-height: 100vh` en `main` heeft `flex: 1`, dus de inhoud vult de ruimte op.

### 4. Oefenwijzigingen (zelf oefenen, geen oplossing)

1. **Verander de welkomstekst op het dashboard.**
   Hint: `resources/views/dashboard/index.blade.php`.
2. **Geef de balk een andere kleur, bijvoorbeeld het blauw van de knoppen.**
   Hint: `.app-balk` in `public/css/dashboard.css` en de kleuren in `:root` van `public/css/style.css`.
