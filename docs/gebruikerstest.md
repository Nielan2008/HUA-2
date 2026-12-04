# Gebruikerstest — Ontmoet de Oudegracht

Waar gaat het over: we testen of bezoekers (gezinnen) en medewerkers van HUA de webapplicatie en het CMS zonder uitleg kunnen gebruiken. Opgesteld volgens het *Format Gebruikerstest* van het GLU.

| | |
|---|---|
| **Door** | Snelle Boot |
| **Datum** | ____ december 2026 |
| **Versie** | 1.0 |

## 1. Inleiding

De webapplicatie hangt straks op een touch-digibord in de tentoonstelling. Gezinnen gebruiken hem zonder begeleiding. Daarom testen we met echte mensen, en niet alleen met de functionele tests uit het [testrapport](testrapport.md). We testen twee groepen:

- **Bezoekers:** minimaal 1 volwassene en 1 kind (8–12 jaar), op een groot touchscreen of tablet.
- **Beheerder:** 1 persoon zonder technische kennis, in het CMS op een laptop.

De testleider geeft alleen de opdracht, helpt niet en noteert wat er gebeurt. De proefpersoon denkt hardop.

## 2. Testomgeving installeren

| Teststap | Resultaat |
|---|---|
| XAMPP starten, Apache en MySQL aanzetten | Beide groen in het XAMPP Control Panel |
| Database aanmaken: `schema.sql` en daarna `seed.sql` importeren | Database `oudegracht` met 8 plekken en 22 foto's |
| `src/includes/config.example.php` kopiëren naar `config.php` | Bestand staat er |
| App openen: http://localhost/HUA-2/src/public/ | Intro-venster met "Start de vaartocht" |
| CMS openen: http://localhost/HUA-2/src/admin/ en inloggen als redacteur | Gevraagd om een eigen wachtwoord, daarna het dashboard |
| App op het testapparaat volledig scherm zetten (F11) | Geen browserbalk zichtbaar |

## 3. Teststappen, verwachtingen en resultaat

Vul de laatste kolom in tijdens de test: wat deed de proefpersoon echt, hoe lang duurde het en twijfelde hij of zij?

### Bezoeker (webapplicatie)

| # | Teststap (opdracht aan de proefpersoon) | Verwachte resultaat | Getest resultaat |
|---|---|---|---|
| G1 | "Kijk naar het scherm. Wat kun je hier doen?" | Proefpersoon leest de intro en tikt op "Start de vaartocht" | |
| G2 | "Vaar naar de Maartensbrug." | Tikt op 5 in de strook, op de kaart of in de film. De boot vaart erheen | |
| G3 | "Lees meer over deze brug en bekijk de oude foto's." | Tikt op "Lees meer" en veegt door de archieffoto's | |
| G4 | "Ga terug naar de film." | Tikt op "Sluiten". De film loopt verder | |
| G5 | "Waar is de boot nu?" | Wijst de boot aan op de kaart of in de strook | |
| G6 | "Schuif de kaart opzij en zorg dat je de boot weer volgt." | Sleept de kaart en tikt op "Volg de boot" | |
| G7 | "Zet de app in het Engels." | Tikt op NL \| EN | |
| G8 | (kind) "Doe de speurtocht." | Beantwoordt de vragen en ziet de score | |
| G9 | "Zet het geluid uit." | Tikt op "Geluid" | |
| G10 | Laat het scherm 2 minuten met rust | Attract-modus start. Na een tik is de app terug | |

### Beheerder (CMS)

| # | Teststap (opdracht aan de proefpersoon) | Verwachte resultaat | Getest resultaat |
|---|---|---|---|
| C1 | "Log in en kies een eigen wachtwoord." | Komt op het dashboard | |
| C2 | "Pas de korte tekst van De Vismarkt aan." | Opslaan lukt. De nieuwe tekst staat in de app na herladen | |
| C3 | "Voeg een foto toe aan De Kalisbrug, met een beschrijving." | De foto staat in de lijst en in de galerij van de app | |
| C4 | "Zet het punt in de film op een andere plek." | Tikt in het filmvoorbeeld. Het punt verschuift in de app | |
| C5 | "Verberg Café De Postillon in de app." | Vinkt "Zichtbaar in de app" uit. De plek is weg uit de strook | |
| C6 | "Voeg een quizvraag toe." | De vraag verschijnt in de speurtocht | |

## 4. Na de test

Vraag na afloop:

1. Wat vond je het leukst?
2. Wat was lastig of onduidelijk?
3. Een cijfer van 1 tot 10?

| Proefpersoon | Leeftijd | Leukst | Lastig | Cijfer |
|---|---|---|---|---|
| | | | | |
| | | | | |
| | | | | |

## 5. Conclusie en verbeteringen

*In te vullen na de test: wat ging goed, wat passen we aan, en wat is er na de aanpassing opnieuw getest.*
