# PBI Patiënten overzicht – testplan en verdediging

## PBI

**User story**
Als assistent wil ik een overzicht van alle geregistreerde patiënten, zodat ik snel hun contactgegevens en het aantal afspraken kan opzoeken.

**Acceptatiecriteria**

```gherkin
Scenario: Patiëntenoverzicht bekijken (happy)
  Gegeven er zijn patiënten geregistreerd
  Wanneer ik als assistent of tandarts het patiëntenoverzicht open
  Dan zie ik alle patiënten op alfabetische volgorde
  En zie ik per patiënt de geboortedatum, het e-mailadres, het telefoonnummer, de woonplaats en het aantal afspraken

Scenario: Nog geen patiënten (unhappy)
  Gegeven er heeft zich nog geen patiënt geregistreerd
  Wanneer ik het patiëntenoverzicht open
  Dan zie ik "Er zijn nog geen patiënten geregistreerd."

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

Geen nieuwe tabel. De query staat in `Patient::getOverzicht()`:

```sql
SELECT p.id, u.name AS naam, u.email, p.geboortedatum, p.telefoonnummer, p.woonplaats,
       COUNT(a.id) AS aantal_afspraken
FROM patienten p
INNER JOIN users u ON u.id = p.user_id
LEFT JOIN afspraken a ON a.patient_id = p.id
GROUP BY p.id, u.name, u.email, p.geboortedatum, p.telefoonnummer, p.woonplaats
ORDER BY u.name;
```

- **INNER JOIN `users`:** naam en e-mailadres staan in `users`, de rest in `patienten`.
- **LEFT JOIN `afspraken` + COUNT + GROUP BY:** telt de afspraken per patiënt. Een patiënt zonder afspraken staat er ook in, met 0 (`COUNT(a.id)` telt geen NULL).
- **Geen stored procedure:** één leesquery die alleen hier gebruikt wordt; in het model is hij makkelijk terug te vinden.

---

## Testplan en testrapport

| Nr | Scenario | Stappen | Testdata (situatie) | Verwacht resultaat | Werkelijk resultaat | Geslaagd ja/nee | Opmerking |
|----|----------|---------|---------------------|--------------------|---------------------|-----------------|-----------|
| 1 | Nog geen patiënten (unhappy) | Begin met `php artisan migrate:fresh --seed`, log in als assistent en klik op "Patiënten" | Geen patiënten | "Er zijn nog geen patiënten geregistreerd." | | | |
| 2 | Overzicht bekijken (happy) | Registreer twee patiënten; laat er één een afspraak maken. Open daarna als assistent het overzicht. | Twee patiënten, één met een afspraak | "2 patiënten" en beide patiënten op alfabetische volgorde, met de juiste gegevens. Bij "Afspraken" staat 1 en 0. | | | |
| 3 | Tandarts (happy) | Log in als tandarts en klik op "Patiënten" | Rol tandarts | Hetzelfde overzicht. | | | |
| 4 | Patiënt (unhappy) | Log in als patiënt en typ `/patienten` | Rol patiënt | Foutcode 403 "Geen toegang". | | | |
| 5 | Databasefout (unhappy) | Voer uit: `RENAME TABLE patienten TO patienten_weg;` en vernieuw. Zet daarna terug met `RENAME TABLE patienten_weg TO patienten;` | Tabel bestaat even niet | "De patiënten kunnen op dit moment niet worden geladen. Probeer het later opnieuw." In de log: "Patiëntenoverzicht ophalen mislukt." | | | |
| 6 | Responsive | Open het overzicht op 375px en op 1280px breed, met een patiënt met een heel lang e-mailadres | Lang e-mailadres | Mobiel: elke patiënt is een kaartje met links de kolomnaam en rechts de waarde; het e-mailadres breekt af in plaats van het kaartje op te rekken. Desktop: een tabel met kolomkoppen; alleen het e-mailadres loopt door op een tweede regel. | | | |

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
3. `app/Providers/Patienten/Index.php` → `index()` roept `Patient::getOverzicht()` aan binnen een try/catch, en geeft een melding als de lijst leeg is.
4. `app/Models/Patient.php` → `getOverzicht()` voert de JOIN-query uit.
5. `patienten/index.blade.php` toont de tabel of de melding.

### 2. Keuzes onderbouwd

- **Toegang voor tandarts en assistent:** de casus zegt "Tandartsen en assistenten moeten toegang hebben tot deze informatie". In de route staat dat als `rol:tandarts,assistent`.
- **Op mobiel kaartjes in plaats van een tabel:** een tabel met zes kolommen past niet op een telefoon. Met `data-label` en `::before` krijgt elke waarde zijn kolomnaam ernaast.
- **De kolomkoppen op mobiel verborgen, maar niet met `display: none`:** zo leest een schermlezer ze nog voor.
- **`th scope="row"` voor de naam:** de naam is de kop van de rij, dat helpt een schermlezer.

### 3. Vragen die de docent kan stellen

**Waarom LEFT JOIN bij afspraken en INNER JOIN bij users?**
Elke patiënt heeft een account (INNER is veilig). Niet elke patiënt heeft afspraken: met INNER JOIN zou een patiënt zonder afspraken uit de lijst vallen.

**Waarom staan al die kolommen in GROUP BY?**
MySQL eist in de standaardinstelling (`ONLY_FULL_GROUP_BY`) dat elke kolom in de SELECT die geen COUNT is, ook in GROUP BY staat.

**Hoe wordt de tabel op mobiel een kaartje?**
De CSS zet `tr` op `display: block` (kaartje) en `td` op `display: flex`. `content: attr(data-label)` zet de kolomnaam voor de waarde. Vanaf 768px wordt het weer een gewone tabel.

**Waarom ziet een patiënt deze pagina niet?**
De middleware `rol:tandarts,assistent` geeft een patiënt foutcode 403. Een patiënt mag geen gegevens van andere patiënten zien (AVG).

### 4. Oefenwijzigingen (zelf oefenen, geen oplossing)

1. **Sorteer de patiënten op woonplaats en daarna op naam.**
   Hint: de ORDER BY in `app/Models/Patient.php`.
2. **Voeg een kolom "Patiënt sinds" toe met de datum van registratie.**
   Hint: `p.created_at` in de query (ook in GROUP BY) en een extra kolom in `resources/views/patienten/index.blade.php`.
