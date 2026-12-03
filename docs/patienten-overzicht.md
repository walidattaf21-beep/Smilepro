# PBI Patiënten overzicht – testplan en verdediging

## PBI

**User story**
Als assistent wil ik een overzicht van alle geregistreerde patiënten, zodat ik een patiënt snel kan opzoeken op naam of patiëntnummer en zijn gegevens kan bekijken.

**Acceptatiecriteria**

```gherkin
Scenario: Patiëntenoverzicht bekijken (happy)
  Gegeven er zijn patiënten geregistreerd
  Wanneer ik als assistent of tandarts "Patiënten" open
  Dan zie ik alle patiënten op alfabetische volgorde
  En zie ik per patiënt het patiëntnummer, de naam, de geboortedatum en het telefoonnummer
  En kan ik met "Bekijken" de gegevens van die patiënt openen

Scenario: Zoeken (happy)
  Gegeven er zijn patiënten geregistreerd
  Wanneer ik een deel van een naam of een patiëntnummer zoek
  Dan zie ik alleen de patiënten die daarbij passen

Scenario: Niets gevonden (unhappy)
  Gegeven geen enkele patiënt past bij mijn zoekterm
  Wanneer ik zoek
  Dan zie ik "Er is geen patiënt gevonden met "<zoekterm>" in de naam of als patiëntnummer."

Scenario: Nog geen patiënten (unhappy)
  Gegeven er heeft zich nog geen patiënt geregistreerd
  Wanneer ik het patiëntenoverzicht open
  Dan zie ik "Er zijn nog geen patiënten geregistreerd." en wordt de tabel niet getoond

Scenario: Ophalen mislukt (unhappy)
  Gegeven de database geeft een fout
  Wanneer ik het patiëntenoverzicht open
  Dan zie ik "De patiënten kunnen op dit moment niet worden geladen. Probeer het later opnieuw."

Scenario: Patiënt opent het overzicht (unhappy)
  Gegeven ik ben ingelogd als patiënt
  Wanneer ik het adres van het patiëntenoverzicht open
  Dan krijg ik foutcode 403 en zie ik geen gegevens van andere patiënten
```

---

## Database

Geen nieuwe tabel. De query staat in `Patient::getOverzicht($zoekterm)`:

```sql
SELECT p.id, u.name AS naam, p.geboortedatum, p.telefoonnummer
FROM patienten p
INNER JOIN users u ON u.id = p.user_id
WHERE ? IS NULL OR u.name LIKE ? OR p.id = ?
ORDER BY u.name;
```

- **INNER JOIN `users`:** de naam staat in `users`, de rest in `patienten`.
- **Patiëntnummer:** het `id` uit `patienten`, getoond met voorloopnullen (00001).
- **Zoeken met parameters (`?`):** de zoekterm komt nooit in de SQL-tekst, dus geen SQL-injectie. `%` en `_` worden ge-escaped, zodat ze gewone tekens zijn in de LIKE.
- **`? IS NULL`:** zonder zoekterm geldt de WHERE voor iedereen.

---

## Testplan en testrapport

| Nr | Scenario | Stappen | Testdata (situatie) | Verwacht resultaat | Werkelijk resultaat | Geslaagd ja/nee | Opmerking |
|----|----------|---------|---------------------|--------------------|---------------------|-----------------|-----------|
| 1 | Nog geen patiënten (unhappy) | Begin met `php artisan migrate:fresh --seed`, log in als assistent en klik op "Patiënten" | Geen patiënten | "Er zijn nog geen patiënten geregistreerd." Geen tabel. | | | |
| 2 | Overzicht bekijken (happy) | Registreer twee patiënten en open het overzicht | Twee patiënten | "2 patiënten", op alfabetische volgorde, met patiëntnummer, naam, geboortedatum en telefoon. | | | |
| 3 | Bekijken (happy) | Klik bij een patiënt op "Bekijken" | - | Je komt bij de gegevens van die patiënt. | | | |
| 4 | Zoeken op naam (happy) | Zoek op een deel van een naam, bijvoorbeeld "piet" | Bestaande naam | Alleen die patiënt, met "1 patiënt gevonden met "piet"" en een link "Toon alle patiënten". | | | |
| 5 | Zoeken op patiëntnummer (happy) | Zoek op "2" en op "00002" | Bestaand nummer | Beide keren de patiënt met nummer 00002. | | | |
| 6 | Niets gevonden (unhappy) | Zoek op "xyz" | Geen match | "Er is geen patiënt gevonden met "xyz" in de naam of als patiëntnummer." | | | |
| 7 | Speciale tekens (unhappy) | Zoek op `%` en op `' OR 1=1 --` | SQL-tekens | Niets gevonden (de tekens worden als gewone tekst gezocht); geen foutpagina. | | | |
| 8 | Te lange zoekterm (unhappy) | Haal `maxlength` weg via DevTools en zoek op meer dan 100 tekens | Te lang | "De zoekterm mag maximaal 100 tekens lang zijn." | | | |
| 9 | Patiënt (unhappy) | Log in als patiënt en typ `/patienten` | Rol patiënt | Foutcode 403 "Geen toegang". | | | |
| 10 | Databasefout (unhappy) | Voer uit: `RENAME TABLE patienten TO patienten_weg;` en vernieuw. Zet terug met `RENAME TABLE patienten_weg TO patienten;` | Tabel bestaat even niet | "De patiënten kunnen op dit moment niet worden geladen. Probeer het later opnieuw." In de log: "Patiëntenoverzicht ophalen mislukt." | | | |
| 11 | Responsive | Open het overzicht op 375px en op 1280px breed | Twee patiënten | Mobiel: zoekveld over de hele breedte, elke patiënt een kaartje met de knop "Bekijken" onderaan. Desktop: zoekveld rechts naast de titel, tabel met grijze kop en "Bekijken" rechts in de rij (zoals de wireframe). | | | |

### Afwijkingen en verbeterpunten

Vul hier na het testen in:
- Welke test(s) niet slaagden: het nummer, wat je zag en wat je had verwacht.
- Wat je hebt aangepast om het op te lossen, en in welk bestand.
- Verbeterpunten die je wel zag maar niet in deze PBI hebt opgelost.

---

## Verdediging

### 1. Flow

1. `routes/web.php` stuurt `/patienten` naar `PatientController@index`, in de groep met `rol:tandarts,assistent`.
2. `PatientController::index()` maakt `new Index()` aan en geeft het resultaat aan de view.
3. `app/Providers/Patienten/Index.php` → `index()` leest `?zoek=` uit de URL, controleert de lengte, roept `Patient::getOverzicht()` aan binnen een try/catch en geeft een melding als er niets is.
4. `app/Models/Patient.php` → `getOverzicht()` voert de JOIN-query uit.
5. `patienten/index.blade.php` toont de tabel of de melding.

### 2. Keuzes onderbouwd

- **Toegang voor tandarts en assistent:** de casus zegt "Tandartsen en assistenten moeten toegang hebben tot deze informatie". In de route staat dat als `rol:tandarts,assistent`.
- **Op mobiel kaartjes in plaats van een tabel:** een tabel met zes kolommen past niet op een telefoon. Met `data-label` en `::before` krijgt elke waarde zijn kolomnaam ernaast.
- **De kolomkoppen op mobiel verborgen, maar niet met `display: none`:** zo leest een schermlezer ze nog voor.
- **`th scope="row"` voor de naam:** de naam is de kop van de rij, dat helpt een schermlezer.

### 3. Vragen die de docent kan stellen

**Waarom INNER JOIN bij users?**
Elke patiënt heeft een account (de foreign key `user_id` is NOT NULL), dus er valt niemand weg. De naam staat in `users`.

**Waarom is het zoekformulier een GET en geen POST?**
Zoeken verandert niets in de database. Met GET staat de zoekterm in de URL, dus je kunt vernieuwen of de link delen. Er is dan ook geen `@csrf` nodig.

**Hoe voorkom je SQL-injectie bij het zoeken?**
De zoekterm gaat als parameter (`?`) naar `DB::select()`. MySQL ziet hem als waarde, nooit als SQL. Zoek je op `' OR 1=1 --`, dan wordt er gezocht naar een naam met precies die tekens.

**Hoe wordt de tabel op mobiel een kaartje?**
De CSS zet `tr` op `display: block` (kaartje) en `td` op `display: flex`. `content: attr(data-label)` zet de kolomnaam voor de waarde. Vanaf 768px wordt het weer een gewone tabel.

**Waarom ziet een patiënt deze pagina niet?**
De middleware `rol:tandarts,assistent` geeft een patiënt foutcode 403. Een patiënt mag geen gegevens van andere patiënten zien (AVG).

### 4. Oefenwijzigingen (zelf oefenen, geen oplossing)

1. **Sorteer de patiënten op woonplaats en daarna op naam.**
   Hint: de ORDER BY in `app/Models/Patient.php`.
2. **Voeg een kolom "Patiënt sinds" toe met de datum van registratie.**
   Hint: `p.created_at` in de query en een extra kolom in `resources/views/patienten/index.blade.php`.
