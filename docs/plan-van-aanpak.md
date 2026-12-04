# Plan van Aanpak — Ontmoet de Oudegracht

Versie 0.1 · 11 november 2026 · hoort bij de [debriefing](debriefing.md) en het [technisch ontwerp](technisch-ontwerp.md)

## 1. Achtergrond

Het Utrechts Archief (HUA) opent in maart 2027 de tentoonstelling *Ontmoet de Oudegracht* ter ere van 900 jaar Oudegracht. Voor de tentoonstelling wordt een interactieve webapplicatie gemaakt rond de filmopname uit 1929 van een vaartocht van de Gaardbrug tot de Bezembrug, met een meelopende kaart en informatie bij plekken langs de gracht. Medewerkers van HUA beheren de inhoud via een CMS.

## 2. Doel en resultaat

**Doel:** families laten ontdekken hoe de Oudegracht en de werven er in 1929 uitzagen en hoe de plek veranderd is, op een groot touch-digibord in de tentoonstelling.

**Resultaat op 9 december 2026:**
- een werkende webapplicatie voor het digibord (film + meelopende kaart + hotspots + filmstrook);
- een CMS waarmee medewerkers zonder technische kennis alle content beheren;
- de documentatie, een demonstratievideo en een eindpresentatie bij HUA.

## 3. Projectafbakening

| Binnen de scope | Buiten de scope |
|---|---|
| Webapplicatie volgens eisen M1–M13 | Inhoudelijk historisch onderzoek (HUA levert het bronmateriaal) |
| CMS volgens eisen C1–C4 | Restauratie of digitalisering van de film |
| Wensen W1–W5, W7, W8 (geluid, NL/EN, filmstrook, animaties, zoekspel, toen-en-nu, attract-modus) | Google Maps 3D (W6, vereist betaalde API-sleutel) |
| Voorbeeldcontent tot het bronmateriaal er is | Vertalingen naast NL en EN |
| Installatie-instructie voor XAMPP/hosting | Hosting, beheer en onderhoud na oplevering |
| | Hardware (digibord, speakers) |

## 4. Aanpak en fasering

Het project wordt solo uitgevoerd in vijf weken, in korte iteraties: na elke iteratie draait er een werkende versie die getest kan worden.

| Week | Periode | Fase | Activiteiten | Mijlpaal / resultaat |
|---|---|---|---|---|
| 1 | 9 – 13 nov | Voorbereiding | Kick-off, briefing door Ellen Blom (11 nov), debriefing, technisch ontwerp, plan van aanpak, offerte, planningsbord, repository | Debriefing + vragen naar HUA; TO, PvA, offerte in `docs/` |
| 2 | 16 – 20 nov | Bouwen I: kern | Database + seed; API; webapp: film, kaart, synchronisatie, hotspots, infopaneel, filmstrook, intro, colofon, huisstijl | **Werkende kern:** film en kaart lopen synchroon, hotspots werken |
| 3 | 23 – 27 nov | Bouwen II: CMS + extra's, testen | CMS (login, rollen, hotspots, route, media, instellingen); NL/EN; attract-modus; geluid; zoekspel; toen-en-nu; eerste testronde | **Feature complete** op vrijdag 27 nov |
| 4 | 30 nov – 4 dec | Afronden | Echte content invoeren (zodra aangeleverd); tweede testronde en fixes; testrapport; demovideo; presentatie | **Code freeze** donderdag 3 dec; video en presentatie klaar |
| 5 | 7 dec | Opleveren | Eindpresentatie bij HUA, 10:00–12:00 | Oplevering aan HUA |

## 5. Op te leveren producten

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
| Demonstratievideo | link in `README.md` | week 4 |
| Eindpresentatie | `docs/presentatie/` | 9 december |

## 6. Kwaliteit

- **Definition of done** per taak: werkt op touch en toetsenbord, voldoet aan het contrast, geen fouten in de console, getest in Chrome en Edge, gecommit met een duidelijke beschrijving.
- **Toegankelijkheid:** axe en Lighthouse bij elke iteratie (doel: Accessibility ≥ 90, geen fouten in axe), toetsenbord- en NVDA-test in week 3 en 4.
- **Code:** vaste mappenstructuur, kleine bestanden per onderdeel, prepared statements, server-side validatie.
- **Versiebeheer:** elke werkdag committen en pushen naar `main`, met beschrijvingen in het Nederlands.

## 7. Planning en voortgang

- Taken staan op een GitHub Projects-bord met de kolommen *Backlog → Deze week → Bezig → Testen → Klaar*, met per taak een deadline en de eis waar hij bij hoort (M/C/W-nummer).
- Voortgang is zichtbaar via de commits en het logboek.

## 8. Communicatie

| Met | Hoe | Wanneer |
|---|---|---|
| Ellen Blom (HUA) | E-mail met de vragen uit de debriefing; tussentijdse demo-link indien gewenst | Vragen in week 1, demo eind week 2 |
| Docenten | Repository, planningsbord, gesprek in de les | Wekelijks |
| Testers (gezin, medestudenten) | Usability-test op het bord of een groot scherm | Week 3 en 4 |

## 9. Risico's

| # | Risico | Kans | Impact | Maatregel |
|---|---|---|---|---|
| R1 | Film komt niet als los bestand (alleen Facebook) | Middel | Hoog | Bouwen met een testvideo; video is vervangbaar via het CMS; vroeg (week 1) navragen |
| R2 | Bronmateriaal komt laat | Hoog | Middel | Voorbeeldcontent; CMS als eerste klaar voor invoer; eigen research uit openbare HUA-bronnen |
| R3 | Synchronisatie film–kaart onnauwkeurig | Middel | Hoog | Route-sleutelpunten instelbaar in het CMS; vroeg prototypen in week 2 |
| R4 | Geen internet bij het digibord | Middel | Middel | Leaflet lokaal; kaarttegels vooraf cachen met een service worker |
| R5 | Prestatie op het digibord valt tegen (oude browser of hardware) | Laag | Hoog | Geen framework, lichte assets, vroeg testen op een groot touchscherm |
| R6 | Solo-project: uitval door ziekte of tijdgebrek | Middel | Hoog | Must-haves eerst; wensen pas na de werkende kern; buffer in week 4 |
| R7 | Scope groeit door extra wensen | Middel | Middel | Wensen alleen na feature complete; nieuwe wensen naar de backlog |
| R8 | Huisstijl-font niet beschikbaar voor web | Hoog | Laag | Arial/Helvetica als officieel alternatief uit de huisstijlmanual |

## 10. Werkomgeving

- XAMPP (Apache, PHP 8, MySQL) lokaal; repository `Nielan2008/HUA-2` op GitHub.
- Editor: VS Code; AI-ondersteuning (Claude) is toegestaan en wordt gebruikt bij code en documentatie.
- Testen: Chrome/Edge DevTools, axe DevTools, Lighthouse, NVDA, een groot touchscherm en een iPad.
