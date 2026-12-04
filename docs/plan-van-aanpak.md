# Plan van Aanpak — Ontmoet de Oudegracht

Versie 1.0 · 4 december 2026 (eerste versie 11 november) · Nielan den Haan, Snelle Boot · hoort bij de [debriefing](debriefing.md) en het [technisch ontwerp](technisch-ontwerp.md)

## 1. Inleiding

Het Utrechts Archief (HUA) opent in maart 2027 de tentoonstelling *Ontmoet de Oudegracht* ter ere van 900 jaar Oudegracht. Voor de tentoonstelling wordt een interactieve webapplicatie gemaakt rond de filmopname uit 1929 van een vaartocht van de Gaardbrug tot de Stadhuisbrug, met een meelopende kaart en informatie bij plekken langs de gracht. Medewerkers van HUA beheren de inhoud via een CMS.

## 2. Doelgroep

- **Bezoekers:** families, van kinderen (ongeveer 8 jaar) tot grootouders, met verschillende achtergronden. Ze komen zonder uitleg bij het digibord en kijken vaak met meerdere mensen tegelijk. Daarom: korte teksten op taalniveau B1, grote aanraakdoelen, geen hover, NL en EN, en een app die ook op afstand mooi is om naar te kijken.
- **Beheerders:** medewerkers van HUA zonder technische kennis. Daarom: een CMS waarin je tikt en sleept in plaats van getallen typt, met uitleg bij elk veld.

## 3. Doel, projectdoelen en randvoorwaarden

**Doel:** families laten ontdekken hoe de Oudegracht en de werven er in 1929 uitzagen en hoe de plek veranderd is, op een groot touch-digibord in de tentoonstelling.

**Projectdoelen (SMART):**

| # | Doel | Meetbaar via | Wanneer |
|---|---|---|---|
| D1 | Film en kaart lopen synchroon: de boot staat binnen 1 seconde filmtijd op de juiste plek | Unittest `tests/route.test.mjs` | Feature complete, 27 nov |
| D2 | Alle plekken uit het bronmateriaal staan in de app, met tekst en archieffoto's | 8 plekken, 22 foto's in de database | 4 dec |
| D3 | De webapp voldoet aan WCAG 2.1 AA | Lighthouse toegankelijkheid ≥ 90, toetsenbordtest | 4 dec |
| D4 | Een medewerker past zonder hulp een tekst en een foto aan | Gebruikerstest (taken C2 en C3) | Voor 9 dec |
| D5 | Het CMS is bestand tegen de bekende aanvallen | Alle tests in `tests/security.sh` geslaagd | 4 dec |

**Randvoorwaarden:** alleen webtechniek; PHP en MySQL voor het CMS; responsive met het digibord als hoofdformaat; touch zonder hover; huisstijl van de HUA-website; solo, 5 weken.

**Resultaat op 9 december 2026:**
- een werkende webapplicatie voor het digibord (film + meelopende kaart + hotspots + filmstrook);
- een CMS waarmee medewerkers zonder technische kennis alle content beheren;
- de documentatie, een demonstratievideo en een eindpresentatie bij HUA.

## 4. Eisen, wensen en afbakening

De volledige lijst staat in de [debriefing](debriefing.md): eisen M1–M13 (webapp) en C1–C4 (CMS), wensen W1–W8. Kort:

- **Eisen:** de film als basis, een kaart die meeloopt, informatie bij plekken, varen naar een plek door te tikken, touch en responsive, intro-pop-up, aantrekkelijk op afstand, logo en colofon, huisstijl, WCAG 2.1 AA, een CMS zonder technische kennis.
- **Wensen:** geluiden, NL/EN, mini-map, animaties, een spel, toen en nu, attract-modus.

| Binnen de scope | Buiten de scope |
|---|---|
| Webapplicatie volgens eisen M1–M13 | Inhoudelijk historisch onderzoek (HUA levert het bronmateriaal) |
| CMS volgens eisen C1–C4 | Restauratie of digitalisering van de film |
| Wensen W1–W5, W7, W8 (geluid, NL/EN, filmstrook, animaties, zoekspel, toen-en-nu, attract-modus) | Google Maps 3D (W6, vereist betaalde API-sleutel) |
| Voorbeeldcontent tot het bronmateriaal er is | Vertalingen naast NL en EN |
| Installatie-instructie voor XAMPP/hosting | Hosting, beheer en onderhoud na oplevering |
| | Hardware (digibord, speakers) |

## 5. Projectaanpak en werkmethode

Het project wordt solo uitgevoerd in vijf weken: een voorbereidingsweek, drie sprints van een week en de oplevering. Na elke sprint draait er een werkende versie die getest kan worden.

**SCRUM, aangepast voor een solo-project:**

| Onderdeel | Hoe |
|---|---|
| Product backlog | Alle eisen en wensen als taken op het GitHub Projects-bord, met het eisnummer (M/C/W) en een deadline |
| Sprint | 1 week (maandag t/m vrijdag); sprint 1 = week 2, sprint 2 = week 3, sprint 3 = week 4 |
| Sprint planning | Maandag aan het begin van de les: taken van de backlog naar *Deze week*, must-haves eerst |
| Daily stand-up | Elke lesdag 5 minuten voor jezelf: wat deed ik, wat ga ik doen, wat houdt me tegen; blokkades als opmerking op de taak |
| Backlog refinement | Woensdag: taken opsplitsen en nieuwe wensen beoordelen |
| Sprint review | Vrijdag: werkende versie laten zien aan de docent of een medestudent |
| Retrospective | Vrijdag: wat ging goed, wat kan beter; notitie in het logboek |
| Voortgang bewaken | Bordkolommen *Backlog → Deze week → Bezig → Testen → Klaar*; commits met duidelijke beschrijvingen |

**Fasering:**

| Week | Periode | Fase | Activiteiten | Mijlpaal / resultaat |
|---|---|---|---|---|
| 1 | 9 – 13 nov | Voorbereiding | Kick-off, briefing door Ellen Blom (11 nov), debriefing, technisch ontwerp, plan van aanpak, offerte, planningsbord, repository | Debriefing + vragen naar HUA; TO, PvA, offerte in `docs/` |
| 2 | 16 – 20 nov | Sprint 1: kern | Database + seed; API; webapp: film, kaart, synchronisatie, hotspots, infopaneel, filmstrook, intro, colofon, huisstijl | **Werkende kern:** film en kaart lopen synchroon, hotspots werken |
| 3 | 23 – 27 nov | Sprint 2: CMS + extra's, testen | CMS (login, rollen, hotspots, route, media, instellingen); NL/EN; attract-modus; geluid; zoekspel; toen-en-nu; eerste testronde | **Feature complete** op vrijdag 27 nov |
| 4 | 30 nov – 4 dec | Sprint 3: afronden | Echte content invoeren (zodra aangeleverd); tweede testronde en fixes; testrapport; demovideo; presentatie | **Code freeze** donderdag 3 dec; video en presentatie klaar |
| 5 | 9 dec | Opleveren | Eindpresentatie bij HUA, 10:00–12:00 | Oplevering aan HUA |

## 6. Op te leveren producten

| Product | Locatie | Gereed |
|---|---|---|
| Debriefing | `docs/debriefing.md` | week 1 |
| Technisch ontwerp | `docs/technisch-ontwerp.md` | week 1 |
| Plan van aanpak | `docs/plan-van-aanpak.md` | week 1 |
| Offerte | `docs/offerte.md` | week 1 |
| Planning | GitHub Projects (link in `docs/planning.md`) | week 1, daarna actueel |
| Webapplicatie | `src/public`, `src/api` | week 3 (feature complete), week 4 (definitief) |
| CMS | `src/admin` | week 3 |
| Logboek | commitgeschiedenis + `docs/logboek.md` | doorlopend |
| Testrapport | `docs/testrapport.md` | week 4 |
| Gebruikerstest | `docs/gebruikerstest.md` | voor 9 december |
| Demonstratievideo | link in `docs/demonstratievideo.md` en `README.md` | voor 9 december |
| Eindpresentatie | `docs/presentatie/` | 9 december |

## 7. Kwaliteit

- **Definition of done** per taak: werkt op touch en toetsenbord, voldoet aan het contrast, geen fouten in de console, getest in Chrome en Edge, gecommit met een duidelijke beschrijving.
- **Toegankelijkheid:** axe en Lighthouse bij elke iteratie (doel: Accessibility ≥ 90, geen fouten in axe), toetsenbord- en NVDA-test in week 3 en 4.
- **Code:** vaste mappenstructuur, kleine bestanden per onderdeel, prepared statements, server-side validatie.
- **Versiebeheer:** elke werkdag committen en pushen naar `main`, met beschrijvingen in het Nederlands.

## 8. Planning en voortgang

- Taken staan op een GitHub Projects-bord met de kolommen *Backlog → Deze week → Bezig → Testen → Klaar*, met per taak een deadline en de eis waar hij bij hoort (M/C/W-nummer).
- Voortgang is zichtbaar via de commits en het logboek.

## 9. Taken en rollen

| Rol | Wie | Verantwoordelijk voor |
|---|---|---|
| Product owner | Ellen Blom (HUA) | Wensen en prioriteiten, bronmateriaal en film aanleveren, feedback |
| Scrum master | Nielan den Haan | Bord bijhouden, sprints plannen, blokkades oplossen |
| Developer | Nielan den Haan | Frontend (webapp), backend (CMS, API, database), vormgeving, content invoeren |
| Tester | Nielan den Haan, plus testers (gezin, medestudenten) | Functionele tests, gebruikerstest, toegankelijkheid |
| Begeleiding | Docenten | Feedback in de les, beoordeling |

## 10. Communicatie

| Met | Hoe | Wanneer |
|---|---|---|
| Ellen Blom (HUA) | E-mail met de vragen uit de debriefing; tussentijdse demo-link indien gewenst | Vragen in week 1, demo eind week 2 |
| Docenten | Repository, planningsbord, gesprek in de les | Wekelijks |
| Testers (gezin, medestudenten) | Usability-test op het bord of een groot scherm | Week 3 en 4 |

## 11. Risicoanalyse

| # | Risico | Kans | Impact | Maatregel |
|---|---|---|---|---|
| R1 | Film komt niet als los bestand (alleen Facebook) | Middel | Hoog | Bouwen met een testvideo; video is vervangbaar via het CMS; vroeg (week 1) navragen |
| R2 | Bronmateriaal komt laat | Hoog | Middel | Voorbeeldcontent; CMS als eerste klaar voor invoer; eigen research uit openbare HUA-bronnen |
| R3 | Synchronisatie film–kaart onnauwkeurig | Middel | Hoog | Route-sleutelpunten instelbaar in het CMS; vroeg prototypen in week 2 |
| R4 | Geen internet bij het digibord | Middel | Middel | Leaflet en alle app-bestanden lokaal; als er geen internet is, een eigen kaartafbeelding als achtergrond via het CMS |
| R5 | Prestatie op het digibord valt tegen (oude browser of hardware) | Laag | Hoog | Geen framework, lichte assets, vroeg testen op een groot touchscherm |
| R6 | Solo-project: uitval door ziekte of tijdgebrek | Middel | Hoog | Must-haves eerst; wensen pas na de werkende kern; buffer in week 4 |
| R7 | Scope groeit door extra wensen | Middel | Middel | Wensen alleen na feature complete; nieuwe wensen naar de backlog |
| R8 | Huisstijl-font niet beschikbaar voor web | Hoog | Laag | Arial/Helvetica als officieel alternatief uit de huisstijlmanual |

## 12. Test- en opleverplan

| Test | Wat | Wanneer |
|---|---|---|
| Unittest | Koppeling film en kaart (`tests/route.test.mjs`), 2FA-codes (`tests/totp.test.php`) | Bij elke wijziging |
| Functioneel | Alle functies van webapp en CMS volgens het [testrapport](testrapport.md) | Einde sprint 2 en 3 |
| Beveiliging | 58 aanvallen op het CMS (`tests/security.sh`) | Einde sprint 2 en 3 |
| Toegankelijkheid | Lighthouse, toetsenbord (Tab), alt-teksten, contrast, NVDA | Elke sprint |
| Apparaten en browsers | Chrome, Edge, Firefox; laptop, tablet, telefoon, groot touchscherm; staand en liggend | Sprint 3 |
| Gebruikerstest | Een gezin (volwassene + kind) en een niet-technische beheerder, volgens [gebruikerstest](gebruikerstest.md) | Voor 9 december |

**Oplevering:** op 9 december een presentatie met live demo bij HUA, met de demonstratievideo als reserve. Na de oplevering: de code staat op GitHub, de installatie-instructie staat in de README, en bij keuze voor dit ontwerp geven we een korte uitleg van het CMS aan de medewerkers.

## 13. Werkomgeving

- XAMPP (Apache, PHP 8, MySQL) lokaal; repository `Nielan2008/HUA-2` op GitHub.
- Editor: VS Code; AI-ondersteuning (Claude) is toegestaan en wordt gebruikt bij code en documentatie.
- Testen: Chrome/Edge DevTools, axe DevTools, Lighthouse, NVDA, een groot touchscherm en een iPad.
