# PBI Registreren als patiënt – testplan en verdediging

## PBI

**User story**
Als nieuwe patiënt wil ik mij registreren met mijn persoonsgegevens, zodat de praktijk weet wie ik ben en ik online afspraken kan maken.

**Acceptatiecriteria**

```gherkin
Scenario: Registreren als patiënt (happy)
  Gegeven ik heb nog geen account
  Wanneer ik mijn naam, e-mailadres, wachtwoord, geboortedatum, telefoonnummer en adres invul
  Dan worden mijn account en mijn patiëntgegevens opgeslagen
  En heb ik de rol patiënt
  En kom ik ingelogd op mijn dashboard met de melding "Uw account is aangemaakt. U bent nu ingelogd."

Scenario: E-mailadres hoort al bij een account (unhappy)
  Gegeven er bestaat al een account met dit e-mailadres
  Wanneer ik mij registreer met dat e-mailadres
  Dan zie ik bij het e-mailadres "Dit e-mailadres is al in gebruik."
  En wordt er geen account en geen patiënt opgeslagen

Scenario: Geboortedatum in de toekomst (unhappy)
  Gegeven ik ben op de registratiepagina
  Wanneer ik een geboortedatum invul die nog moet komen
  Dan zie ik "Uw geboortedatum moet in het verleden liggen."
  En blijven mijn andere gegevens ingevuld

Scenario: Opslaan mislukt halverwege (unhappy)
  Gegeven het opslaan van de patiëntgegevens mislukt door een databasefout
  Wanneer ik mij registreer
  Dan zie ik "Uw account kon niet worden aangemaakt. Probeer het later opnieuw."
  En staat er ook geen account zonder patiëntgegevens in de database
```

---

## Database

**Nieuwe tabel `patienten`** (migration `2026_12_03_000002_create_patienten_table.php`)

| Kolom | Datatype | Lengte | NULL | Sleutel | Omschrijving |
|-------|----------|--------|------|---------|--------------|
| id | BIGINT UNSIGNED | - | nee | PK | Nummer van de patiënt |
| user_id | BIGINT UNSIGNED | - | nee | FK → users.id, UNIQUE | Account van de patiënt. ON DELETE CASCADE |
| geboortedatum | DATE | - | nee | - | Geboortedatum |
| telefoonnummer | VARCHAR | 15 | nee | - | Telefoonnummer |
| adres | VARCHAR | 255 | nee | - | Straat en huisnummer |
| postcode | VARCHAR | 7 | nee | - | Postcode |
| woonplaats | VARCHAR | 100 | nee | - | Woonplaats |
| created_at, updated_at | TIMESTAMP | - | ja | - | Door Laravel ingevuld |

- **Relatie:** `users` 1 – 0..1 `patienten`. Een medewerker heeft geen patiëntgegevens. De UNIQUE op `user_id` zorgt dat een account nooit twee patiënten heeft.
- **Geen stored procedure:** het zijn twee INSERTs die samen moeten slagen. Dat regelt `DB::transaction()` in `Patient::registreer()`, en die is in PHP makkelijker te volgen.

---

## Testplan en testrapport

| Nr | Scenario | Stappen | Testdata (situatie) | Verwacht resultaat | Werkelijk resultaat | Geslaagd ja/nee | Opmerking |
|----|----------|---------|---------------------|--------------------|---------------------|-----------------|-----------|
| 1 | Registreren als patiënt (happy) | Vul op `/registreren` alle velden in en klik op "Account aanmaken" | Een e-mailadres dat nog niet bestaat, een geboortedatum in het verleden | Je komt op je dashboard met "Uw account is aangemaakt. U bent nu ingelogd." Boven het menu staat "PATIËNT". In `users` staat het account met `rol = patient`, in `patienten` een regel met hetzelfde `user_id`. | | | |
| 2 | Lege velden (unhappy) | Klik op "Account aanmaken" zonder iets in te vullen | Alle velden leeg | Bij elk veld een eigen melding, bijvoorbeeld "Vul uw geboortedatum in." en "Vul uw woonplaats in." Er is niets opgeslagen. | | | |
| 3 | E-mailadres bestaat al (unhappy) | Log uit en registreer opnieuw met het e-mailadres van test 1 (met hoofdletters) | Een e-mailadres dat al bij een account hoort | "Dit e-mailadres is al in gebruik." In `users` en `patienten` komt geen regel bij. | | | |
| 4 | Geboortedatum in de toekomst (unhappy) | Vul een geboortedatum in die nog moet komen | Een datum na vandaag | "Uw geboortedatum moet in het verleden liggen." Naam, e-mail, telefoon en adres blijven ingevuld; de wachtwoordvelden zijn leeg. | | | |
| 5 | Te lang telefoonnummer (unhappy) | Vul een telefoonnummer van meer dan 15 tekens in (haal `maxlength` weg via DevTools) | Langer dan de kolom | "Het telefoonnummer mag maximaal 15 tekens lang zijn." | | | |
| 6 | Opslaan mislukt halverwege (unhappy) | Voer uit: `RENAME TABLE patienten TO patienten_weg;` Registreer een nieuw account. Zet daarna terug met `RENAME TABLE patienten_weg TO patienten;` | De tabel patienten bestaat even niet | "Uw account kon niet worden aangemaakt. Probeer het later opnieuw." Het e-mailadres staat NIET in `users` (de transactie is teruggedraaid). In `storage/logs/laravel.log` staat de fout. | | | |
| 7 | Tweede patiënt bij hetzelfde account (unhappy, database) | Voer een INSERT uit in `patienten` met een `user_id` dat er al in staat | Een account met al een patiënt | MySQL weigert met "Duplicate entry" (UNIQUE op `user_id`). | | | |
| 8 | Responsive | Open `/registreren` op 375px en op 1280px breed | Standaard pagina | Mobiel: alle velden onder elkaar met het label erboven. Vanaf 640px staan postcode en woonplaats naast elkaar. De twee groepen hebben elk een kopje ("Uw account" en "Uw gegevens"). | | | |

### Afwijkingen en verbeterpunten

Vul hier na het testen in:
- Welke test(s) niet slaagden: het nummer, wat je zag en wat je had verwacht.
- Wat je hebt aangepast om het op te lossen, en in welk bestand.
- Verbeterpunten die je wel zag maar niet in deze PBI hebt opgelost.

---

## Verdediging

### 1. Flow

1. Het formulier stuurt een POST naar `/registreren` en `routes/web.php` stuurt dat naar `RegistratieController@store`.
2. `RegistratieController::store()` maakt `new Store()` aan en geeft het resultaat terug.
3. `app/Providers/Registraties/Store.php` → `store()` controleert alle velden met `validate()`, ook of het e-mailadres al bestaat (`unique:users,email`).
4. `app/Models/Patient.php` → `registreer()` slaat in één transactie eerst het account op (met de rol patiënt) en daarna de patiëntgegevens.
5. De provider logt de nieuwe patiënt in en stuurt hem naar zijn dashboard met een succesmelding.

### 2. Keuzes onderbouwd

- **Een aparte tabel `patienten`:** medewerkers hebben ook een account maar geen geboortedatum of adres. Zo blijft `users` alleen voor inloggen, en staan de persoonsgegevens apart.
- **`DB::transaction()`:** het account en de patiëntgegevens horen bij elkaar. Mislukt het tweede deel, dan draait de database het eerste terug.
- **De rol zet het model zelf (`$gebruiker->rol = 'patient'`):** de rol komt nooit uit het formulier, dus niemand kan zich als tandarts registreren.
- **ON DELETE CASCADE op `user_id`:** wordt een account verwijderd, dan verdwijnen de persoonsgegevens ook. Dat past bij de AVG.
- **`withInput($request->except('password', 'password_confirmation'))`:** na een fout blijft alles ingevuld behalve de wachtwoorden; die stuur je nooit terug naar de browser.

### 3. Vragen die de docent kan stellen

**Wat is een transactie en waarom gebruik je die hier?**
Een reeks databasebewerkingen die samen slagen of samen mislukken. Zonder transactie kan er een account zonder patiëntgegevens ontstaan als de tweede INSERT faalt.

**Waar zit de controle of een e-mailadres al bestaat?**
In de provider met `unique:users,email`, en in de database met de UNIQUE-constraint op `users.email`. Komt er toch een dubbele door (twee mensen tegelijk), dan vangt de catch foutcode 1062 af.

**Wat is de relatie tussen `users` en `patienten`?**
Eén op nul-of-één: een account heeft hooguit één patiënt (UNIQUE op `user_id`), en een medewerker heeft er geen. In het model: `User::patient()` met `hasOne`.

**Waarom controleer je de geboortedatum op de server als het veld al `type="date"` is?**
Het formulier heeft `novalidate`, en iemand kan de HTML aanpassen of zelf een verzoek sturen. De regel `before:today` in de provider kun je niet omzeilen.

**Waarom staan de velden in twee fieldsets?**
Een `<fieldset>` met `<legend>` groepeert velden die bij elkaar horen. Een schermlezer leest het kopje voor, en het lange formulier wordt overzichtelijker.

### 4. Oefenwijzigingen (zelf oefenen, geen oplossing)

1. **Maak het telefoonnummer optioneel.**
   Hint: de migration (nullable), de regel in `app/Providers/Registraties/Store.php` en `required` in `resources/views/auth/registreren.blade.php`.
2. **Voeg een melding toe als de patiënt jonger is dan 16 jaar ("Vraag een ouder om u te registreren.").**
   Hint: de regels en meldingen in `app/Providers/Registraties/Store.php`.
