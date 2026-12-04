# Logboek — Ontmoet de Oudegracht

De volledige geschiedenis staat in de commits (`git log`). Hier de hoofdlijnen per dag.

| Datum | Wat | Resultaat |
|---|---|---|
| 28 okt 2026 | Briefing door HUA | Opdracht en rubric ontvangen |
| 11 nov 2026 | Toelichting Ellen Blom; interview over keuzes | Debriefing, technisch ontwerp, plan van aanpak, offerte, planningsbord, vragen aan HUA (pdf) |
| 27 nov 2026 | Database en API | `schema.sql`, `seed.sql` met zes voorbeeldhotspots, NL/EN, vaarroute en speurtocht; `api/content.php` levert alles in één call, valt terug op NL |
| 27 nov 2026 | Webapplicatie | Film + meelopende kaart (Leaflet), hotspots met infopaneel, "varen" naar een plek, filmstrook met vorige/volgende, intro, colofon, NL/EN, geluid, speurtocht, toen-en-nu-slider, attract-modus, foutmelding met automatisch opnieuw proberen |
| 27 nov 2026 | CMS | Login met rollen (redacteur/beheerder), CSRF, max. inlogpogingen, sessietime-out; beheer van hotspots, foto's, geluid, speurtocht, vaarroute (film pauzeren + tikken op de kaart), instellingen en gebruikers; audit-log |
| 27 nov 2026 | Testen en verbeteren | Unittest film-kaart, functionele tests app en CMS, Lighthouse 100 toegankelijkheid; vijf fouten gevonden en opgelost (zie [testrapport](testrapport.md) §7) |
| 27 nov 2026 | Feedback: responsive, touch, punten in de film | Schaal op schermgrootte, paneel onder de kaart, geen per-ongeluk-zoom op touch; klikbare punten in de film, in te stellen in het CMS door in de film te tikken |
| 27 nov 2026 | Beveiligingsaudit CMS | 11 problemen gevonden en opgelost (o.a. `.git` openbaar, foutmeldingen zichtbaar, brute force per account); 2FA, wachtwoord vergeten, verplicht eigen wachtwoord; 51 geautomatiseerde aanvalstests |
| 27 nov 2026 | Eigen concept "patrijspoort" | Kaart over het hele scherm in sepia, film in een rond scheepsraampje, kaart vaart mee met de boot, vaarlijn als voortgang; onderscheidend ten opzichte van de standaardindeling film \| kaart |
| 2 dec 2026 | Strook onderin | Knoppen en voortgangsbal op de vaarlijn uitgelijnd |
| 4 dec 2026 | Bronmateriaal HUA ingevoerd | 8 echte plekken met teksten van HUA (NL + vertaling EN), 22 archieffoto's uit de beeldbank (verkleind, met catalogusnummer en fotograaf), vaarroute langs de echte bruggen (OpenStreetMap). Archieffoto in het infokaartje en een veegbare galerij bij "Lees meer". Speurtocht aangepast aan de nieuwe teksten |
| 4 dec 2026 | Documenten | Offerte volgens GLU-format (fictief, € 60/uur, donatie aan goed doel, ook als Word); gebruikerstest-protocol; presentatiedatum gecorrigeerd naar 9 december |
| 4 dec 2026 | Demonstratievideo | Opgenomen en online: https://youtu.be/E-Oydb4qvAI |
| 4 dec 2026 | Presentatie en video | Presentatie van 12 dia's met sprekersnotities (`docs/presentatie/`, PowerPoint + PDF); draaiboek voor de demonstratievideo (`docs/demonstratievideo.md`) |
| 4 dec 2026 | Toegankelijkheid hertest | Alt-teksten en namen gecontroleerd, Tab-volgorde getest; film eerst in de tabvolgorde, kaart met naam, tekstalternatief voor de stomme film |
| 4 dec 2026 | Huisstijl volgens de website | CSS van hetutrechtsarchief.nl geanalyseerd: rood `#d72f19`, groen `#247065`, `#333`, `#f6f6f6`, rechte hoeken, Akzidenz-Grotesk Next, logo op een rood blok. App en CMS omgezet (eerst de kleuren uit de manual: paars en groenbeige) |
| 4 dec 2026 | Film verplaatsen en groter maken | Slepen aan de lijst, grepen voor verplaatsen en formaat (ook met pijltjestoetsen); infokaartje en boot wijken uit; reset in de attract-modus |
| 4 dec 2026 | Schilderijlijst en spoelen | Film in een vergulde schilderijlijst; terugspoelen door te slepen of te scrollen in de film, of met een schuifbalk |
| 27 nov 2026 | Film groter, achtergrond naar keuze | Film in een groot 4:3-raam; in het CMS kiezen tussen OpenStreetMap en een eigen afbeelding (historische kaart), geplaatst met twee versleepbare hoeken |

## Gebruik van AI

AI (Claude) is gebruikt bij het schrijven van code en documentatie, zoals toegestaan in de briefing. Alle onderdelen zijn getest volgens het testrapport.

## Open punten

- Echte film invoeren zodra die binnen is; daarna filmtijden en punten in de film per plek bijstellen in het CMS.
- Usability-test met een gezin, NVDA-test, test op het digibord.
- Presentatie oefenen (9 december).
