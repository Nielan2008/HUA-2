# Debriefing — Ontmoet de Oudegracht

| | |
|---|---|
| **Opdrachtgever** | Het Utrechts Archief (HUA), Ellen Blom, educator |
| **Opdrachtnemer** | Snelle Boot (solo, 3e jaars Webdevelopment) |
| **Datum briefing** | 28 oktober 2026, toelichting 11 november 2026 |
| **Oplevering** | woensdag 9 december 2026, 10:00–12:00, auditorium HUA, Hamburgerstraat 28, Utrecht |

## 1. Aanleiding

In 2027 bestaat de Oudegracht 900 jaar. Het Utrechts Archief opent daarom in maart 2027 de tijdelijke tentoonstelling *Ontmoet de Oudegracht*. De tentoonstelling laat zien hoe de gracht door de eeuwen heen veranderde, hoe mensen er leefden, werkten en elkaar ontmoetten, en wat de waarde van de werven is, toen, nu en in de toekomst.

## 2. De opdracht in eigen woorden

HUA heeft een filmopname uit 1929, gemaakt vanaf een varende boot over de Oudegracht van de Gaardbrug tot de Bezembrug. Wij maken een interactieve webapplicatie waarin deze film centraal staat en verrijkt wordt met informatie en bronnen uit het archief over plekken langs de gracht.

Naast de film staat een kaart die live meeloopt met de positie van de boot. Komt de boot langs een interessant punt, dan krijgt de bezoeker daar informatie over. Tikt de bezoeker een punt op de kaart aan, dan "vaart" de film daarheen (vooruit of terug). De applicatie draait op een groot touch-digibord in de tentoonstelling.

Daarnaast maken we een CMS waarmee medewerkers van HUA zonder technische kennis de punten, teksten en bronnen zelf kunnen beheren.

## 3. Doelgroep

**Families**: bezoekers in verschillende samenstellingen van leeftijd en achtergrond, van kinderen tot (groot)ouders. Gevolgen voor het ontwerp:

- korte, heldere teksten op meerdere niveaus (kort voor iedereen, "lees meer" voor wie verder wil);
- grote aanraakdoelen en eenvoudige bediening, ook voor kinderen en ouderen;
- de applicatie is ook aantrekkelijk om **op afstand** naar te kijken zonder interactie;
- meerdere mensen kijken tegelijk mee op één groot scherm.

**Secundair:** medewerkers van HUA die het CMS gebruiken (niet-technisch).

## 4. Doelstelling

Bezoekers kijken met nieuwe ogen naar de Oudegracht: ze zien hoe het er in 1929 uitzag, begrijpen de geschiedenis en de waarde van de werven, en ontdekken dat de plek blijft veranderen.

## 5. Eisen (must have)

### Webapplicatie

| # | Eis | Bron |
|---|---|---|
| M1 | De filmopname uit 1929 vormt de basis en is in beeld | Briefing |
| M2 | Interactieve kaart naast de video die live meeloopt met de positie van de boot | Briefing |
| M3 | Informatie bij punten (hotspots) op basis van waar je vaart | Briefing |
| M4 | Punten op de kaart aantikken om naar die plek in de film te "varen" (vooruit/achteruit) | Briefing |
| M5 | Geschikt voor groot touch-digibord: schaal, grote aanraakdoelen, geen mouseover | Briefing, Techniek |
| M6 | Responsive voor verschillende schermformaten en -verhoudingen, met digibord als hoofdformaat | Techniek |
| M7 | Intro-uitleg over wat de applicatie is en kan, in een pop-up die weg te klikken is | Q&A |
| M8 | Aantrekkelijk op afstand zonder interactie | Q&A |
| M9 | Logo van HUA zichtbaar in de applicatie | Aanvulling |
| M10 | Knop met colofon-pop-up: info over HUA, de applicatie en de maker | Aanvulling |
| M11 | Huisstijl van HUA: kleuren, lettertype, logo en stijlkenmerken van website en huisstijlmanual | Vormgeving |
| M12 | Toegankelijk volgens WCAG 2.1 AA (overheidsinstelling) | Q&A, Techniek |
| M13 | Alleen webtechniek | Techniek |

### CMS

| # | Eis | Bron |
|---|---|---|
| C1 | Medewerkers kunnen content en hotspots aanmaken, wijzigen en verwijderen | Aanvulling, leerdoelen |
| C2 | Gebruiksvriendelijk zonder technische kennis | Aanvulling |
| C3 | Foutafhandeling en basisrechten (inloggen, rollen) | Leerdoelen |
| C4 | Robuust en zelf ook toegankelijk | Rubric |

## 6. Wensen (nice to have)

| # | Wens | Status in ons plan |
|---|---|---|
| W1 | Geluiden (geen muziek), bijv. water, kar over de brug, stemmen | Opnemen: met aan/uit-knop |
| W2 | Meertaligheid (NL/EN) | Opnemen |
| W3 | Mini-map / positie-indicator onderin beeld | Opnemen als scrollbare filmstrook |
| W4 | Ondersteunende, functionele animaties | Opnemen, met respect voor `prefers-reduced-motion` |
| W5 | Quiz of spel | Opnemen: zoekspel voor kinderen |
| W6 | Google Maps 3D | Niet: vereist betaalde API-sleutel. Alternatief: Leaflet + OpenStreetMap |
| W7 | Toen-en-nu vergelijking bij hotspots | Opnemen (eigen toevoeging, past bij doel "veranderen") |
| W8 | Attract-modus: speelt automatisch af als niemand het scherm aanraakt | Opnemen (uitwerking van M8) |

## 7. Randvoorwaarden

- **Planning:** 5 weken; week 1 voorbereiding, week 2–3 bouwen en testen, week 4 afronden, week 5 presentatie (9 december).
- **Werkwijze:** solo; dagelijks committen en pushen; Trello of GitHub Projects voor planning.
- **AI** mag gebruikt worden.
- **Bronmateriaal** ("Bronmateriaal en info") is op 4 december ingevoerd: 8 plekken (bruggen 1, 2, 3, 5 en tussenplekken 1a–1c, 2a) met de teksten van HUA en 22 archieffoto's. Het filmfragment loopt van net voor de Gaardbrug tot het stadhuis onder de Stadhuisbrug.

## 8. Op te leveren

Debriefing, technisch ontwerp, plan van aanpak, planning, offerte, webapplicatie, CMS, logboek (commits), testrapport en demonstratievideo, plus de eindpresentatie bij HUA.

## 9. Vragen aan de opdrachtgever

### Bronmateriaal en content
1. Wanneer komt het bestand *Bronmateriaal en info*, en in welke vorm (teksten, scans, foto's met rechten-info)?
2. Kunnen we de film als los videobestand krijgen (bijv. MP4, zo hoog mogelijke resolutie)? Nu staat hij alleen op Facebook.
3. Zijn er al punten langs de gracht gekozen die zeker in de applicatie moeten, of mogen wij een voorstel doen?
4. Mogen we huidige foto's (zelf gemaakt of rechtenvrij) gebruiken voor een toen-en-nu-vergelijking?
5. Zijn er historische kaarten van de Oudegracht die we als kaartlaag mogen gebruiken?
6. Hoe moeten bronnen vermeld worden (bijv. catalogusnummer, link naar de collectie)?

### Gebruik in de tentoonstelling
7. Wat zijn de afmetingen, resolutie en het merk/model van het digibord? Staand of liggend?
8. Draait het bord een browser (welke?) en is er internet in de zaal? Dit bepaalt of de kaart offline moet werken.
9. Hangt of staat het bord op een vaste hoogte? Kinderen moeten de bediening ook kunnen bereiken.
10. Zijn er speakers of een koptelefoon? Hoe hard mag geluid in de zaal zijn?
11. Moet de applicatie na een tijd zonder aanraking automatisch terug naar het begin (reset/attract-modus)?

### Huisstijl
12. De huisstijlmanual is uit 2008 en de website gebruikt een nieuwere stijl. Welke is leidend?
13. Mogen we het lettertype Akzidenz Grotesk gebruiken (licentie voor web), of een vervanger?

### CMS en beheer
14. Wie beheert de applicatie straks, en hebben verschillende medewerkers verschillende rechten nodig?
15. Waar moet het CMS draaien (eigen server van HUA, hosting)? Zijn er eisen voor PHP/MySQL?
16. Moet de applicatie na de tentoonstelling online blijven, bijvoorbeeld op de website van HUA?

### Overig
17. Welke talen naast Nederlands zijn gewenst? Is Engels genoeg?
18. Hoe beoordeelt de jury de winnaar: welke criteria wegen het zwaarst?
