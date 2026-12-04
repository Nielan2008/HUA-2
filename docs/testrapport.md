# Testrapport — Ontmoet de Oudegracht

Versie 1.0 · 27 november 2026 · hoort bij het [technisch ontwerp](technisch-ontwerp.md) §12

## 1. Testomgeving

| Onderdeel | Versie |
|---|---|
| Server | XAMPP: Apache, PHP 8.5, MariaDB 10.11, Windows 11 |
| Browser | Chrome (via DevTools), schermen: 1920×1080 met touch (digibord), 1280×720 en 1366×768 (laptop), 1440×900 (CMS), 820×1180 staand met touch (iPad), 390×844 (telefoon) |
| Content | Voorbeeldcontent uit `src/database/seed.sql`, voorbeeldfilm van 200 seconden |
| Hulpmiddelen | Chrome DevTools, Lighthouse, curl (CMS-scenario's), Node (`tests/route.test.mjs`) |

## 2. Unittest: koppeling film ↔ kaart

`node tests/route.test.mjs` test de pure functies in `src/public/js/route.js`.

| Test | Resultaat |
|---|---|
| Positie vóór de start en na het einde van de route | Geslaagd |
| Lineaire interpolatie halverwege twee routepunten | Geslaagd |
| Lege route geeft geen fout | Geslaagd |
| Gevaren spoor bevat gepasseerde punten + huidige positie | Geslaagd |
| Actieve hotspot binnen/buiten het tijdvenster, bij overlap de dichtstbijzijnde | Geslaagd |
| Vorige/volgende plek | Geslaagd |
| Zichtbaar beeldvlak (zwarte balken) voor punten in de film | Geslaagd |

## 3. Functionele tests webapplicatie

| # | Eis | Test | Verwacht | Resultaat |
|---|---|---|---|---|
| T1 | M1 | App openen | Film staat groot in beeld en speelt na "Start de vaartocht" | Geslaagd |
| T2 | M7 | App openen | Intro-venster met uitleg, sluitbaar met de knop | Geslaagd |
| T3 | M2 | Film laten lopen | Bootmarker en gevaren spoor schuiven mee over de kaart | Geslaagd |
| T4 | M3 | Film bij 45 s | Infopaneel "De werven" schuift in, ondertitel in beeld, schermlezer meldt "De boot is nu bij De werven" | Geslaagd |
| T5 | M4 | Tik op hotspot 4 op de kaart | Film springt naar 115 s, paneel "Stadhuisbrug", boot vaart er geanimeerd heen | Geslaagd (film op 116,1 s na 1,2 s) |
| T6 | W3 | Tik op een plek in de filmstrook / sleep over de strook | Film springt naar die plek / spoelt mee | Tikken geslaagd; slepen nog met de hand testen op touch |
| T7 | W3, WCAG 2.5.7 | Knoppen ◀ en ▶ | Naar vorige/volgende plek zonder te slepen | Geslaagd |
| T8 | W7 | "Lees meer" | Venster met lange tekst en bron; film pauzeert en loopt verder na sluiten | Geslaagd |
| T9 | W2 | Knop "NL \| EN" | Interface, hotspots, intro en speurtocht in het Engels; `<html lang="en">` | Geslaagd |
| T10 | W5 | Speurtocht: fout antwoord, dan goed | "Bijna! Probeer het nog eens.", daarna feedback en score "3 van 3" | Geslaagd |
| T11 | M8, W8 | Geen aanraking (test met 15 s) | Na 5 s waarschuwing "Ben je er nog?", daarna attract-modus: vensters dicht, taal terug naar NL, film speelt, "Raak het scherm aan" | Geslaagd |
| T12 | W1 | Geluid bij "De werven", knop Geluid uit | Watergeluid fade in; knop zet het uit (`aria-pressed=false`) | Knop geslaagd; geluid zelf nog niet beluisterd op speakers |
| T13 | M9, M10 | Tik op het logo of "Over deze app" | Colofon-venster | Geslaagd |
| T14 | Robuust | API onbereikbaar | Melding "Opnieuw proberen", automatisch opnieuw na 30 s | Geslaagd (netwerk offline gezet in DevTools); na fix kiest "Opnieuw proberen" de gevraagde taal |
| T15 | M6 | Staand 820×1180 | Video volledig, kaart eronder, geen horizontale scroll | Geslaagd na fix (zie §7) |
| T16 | M6 | Laptop 1280×720 en 1366×768 | Alles past zonder scrollen, tekst 16px, kaart volledig zichtbaar | Geslaagd na fix (zie §7) |
| T17 | M6 | Expert-walkthrough van alle 16 opdrachten uit de gebruikerstest (10 bezoeker, 6 beheerder) | 16/16 gelukt; bevindingen in [gebruikerstest](gebruikerstest.md) §3b. Test met echte gebruikers volgt |
| Telefoon 390×844 | Gestapeld, geen horizontale scroll, knoppen ≥ 48px | Geslaagd |
| T18 | M5 | Touch: dubbeltik of knijpen op de pagina | Pagina zoomt niet; kaart zoomt wel met knijpen; lang drukken opent geen menu | Geslaagd (`touch-action: pan-x pan-y`, contextmenu uit) |
| T19 | M3, M4 | Klikbaar punt in de film (bij 92 s en 150 s) | Punt verschijnt op de plek in het beeld; tikken opent "Lees meer"; label klapt naar links aan de rechterkant van het beeld | Geslaagd |
| T20 | C1 | CMS: tik in de film om het punt te plaatsen; één veld leeg of > 100 | Waarden ingevuld en marker getoond; foutmelding; leeg = geen punt | Geslaagd |
| T21 | M6 | Laptop 1536×720 (Windows 125%), muis | Compacte weergave: tekst 14px, knoppen 40px, alles past zonder scrollen | Geslaagd |
| T22 | M5 | Digibord 1920×1080, touch | Grote weergave blijft: tekst 20px, knoppen 64px | Geslaagd |
| T23 | C1 | CMS: eigen afbeelding als kaart kiezen zonder afbeelding / met plaats buiten Utrecht / met PHP-bestand als .png / met geldige afbeelding | Melding / melding / "niet toegestaan" / opgeslagen, standaard over de vaarroute gelegd | Geslaagd |
| T24 | M2 | App met eigen afbeelding | Afbeelding als kaart, geen OSM-tegels, bron rechtsonder als tekst (HTML ge-escaped) | Geslaagd |

## 4. Functionele tests CMS

Uitgevoerd met curl en in de browser.

| # | Eis | Test | Verwacht | Resultaat |
|---|---|---|---|---|
| C-1 | C3 | CMS openen zonder login | Doorgestuurd naar `login.php` | Geslaagd |
| C-2 | C3 | Fout wachtwoord | "E-mailadres of wachtwoord klopt niet." | Geslaagd |
| C-3 | C3 | 5 foute pogingen | Blokkade van 15 minuten per IP | Alleen code-review, nog niet uitgevoerd |
| C-4 | C3 | Formulier zonder CSRF-token | Geweigerd met uitleg | Geslaagd |
| C-5 | C3 | Redacteur opent `users.php` | 403, menu toont alleen Hotspots en Speurtocht | Geslaagd |
| C-6 | C1, C2 | Hotspot met lege velden en coördinaat buiten Utrecht opslaan | Foutoverzicht + melding per veld, ingevulde gegevens blijven staan | Geslaagd |
| C-7 | C1 | Geldige hotspot met geluid aanmaken | Opgeslagen, zichtbaar in de API | Geslaagd |
| C-8 | Beveiliging | PHP-bestand als .jpg uploaden | "Dit bestandstype is niet toegestaan" | Geslaagd |
| C-9 | Beveiliging | Titel `<script>alert(1)</script>` | Ge-escaped in het CMS, als tekst in de app (`textContent`) | Geslaagd |
| C-10 | C1 | Hotspot verwijderen | Hotspot, foto's, vragen en geüploade bestanden weg; regel in audit-log | Geslaagd |
| C-11 | Beveiliging | PHP-bestand direct in `uploads/` opvragen | 403 | Geslaagd |
| C-12 | C1 | Routepunt toevoegen / buiten Utrecht | Opgeslagen / foutmelding | Geslaagd |
| C-13 | C1 | Instellingen opslaan | Waarden bewaard | Geslaagd |
| C-14 | C3 | Gebruiker met wachtwoord < 12 tekens; eigen account verwijderen | Beide geweigerd met melding | Geslaagd |
| C-15 | C1 | Meerkeuzevraag aanmaken | Verschijnt in de API met de antwoorden | Geslaagd |
| C-16 | C3 | Uitloggen | Daarna terug naar login | Geslaagd |

## 4b. Beveiliging

Uitgevoerd met `bash tests/security.sh` (58 aanvallen, alle geslaagd op 4 december 2026) en `php tests/totp.test.php`. Onderdelen: afgeschermde bestanden, SQL-injectie, brute force per IP en per account, geen informatie over bestaande accounts (melding en reactietijd), CSRF, sessie-overname, beveiligingsheaders, rechten omzeilen met "element inspecteren", wachtwoord vergeten (eenmalig, gehashte token, Host-header), 2FA (replay, raden, verplicht na wachtwoord) en het beëindigen van sessies na een wachtwoordwijziging. Details en gevonden problemen: [beveiliging.md](beveiliging.md).

**Hertest 4 december 2026** (na het bronmateriaal, de schilderijlijst, het spoelen en het verplaatsen van de film):

| Test | Resultaat |
|---|---|
| Unittest route, TOTP-vectoren, PHP-lint van alle bestanden, JS-syntax, taalbestanden | Geslaagd |
| 58 aanvallen (`tests/security.sh`) | 58/58 geslaagd |
| 45 extra aanvallen (`tests/aanvallen-extra.sh`): XSS via URL en CMS, PHP/SVG/HTML-uploads, JPEG met PHP erin, path traversal, rechten van de redacteur, sessies, wachtwoord vergeten, rommel-invoer, serverheaders | 45/45 geslaagd (na het verwijderen van `X-Powered-By` en het weigeren van onnodige HTTP-methodes, zie beveiliging B18–B19) |
| Stored XSS: `<img onerror>`, `<script>` en `<svg onload>` in titel, korte tekst, alt-tekst, bronvermelding en introtitel | Alles als tekst getoond, niets uitgevoerd (app gebruikt alleen `textContent`, CMS `e()`) |
| API met rare invoer (`lang=xx`, SQL in `lang`, `lang[]=`, `<script>`) | Altijd 200 met NL-content; geen fouten of details |
| Gevoelige bestanden (`config.php`, `.sql`, `.git`, `tests/`, `tools/`, `mail.log`, mappen) | 403/404 |
| PHP-bestand in `uploads/` | 403, wordt niet uitgevoerd |
| Archieffoto's | `nosniff`, sandbox-CSP, juiste `Content-Type` |
| App zonder `config.php` | Algemene foutmelding (500), geen details |
| Lighthouse app (desktop) | Toegankelijkheid, Best practices en SEO 100 |
| Lighthouse CMS-login | Toegankelijkheid en Best practices 100; SEO 54 is bewust (`noindex`) |
| Film verplaatsen, groter maken, spoelen, punt in de film, taal, speurtocht | Werkt; geen consolefouten |
| Telefoon 390×844 | Geen horizontaal scrollen; grepen verborgen (film is al schermbreed) |
| Afbeeldingen: alt-tekst | 37 afbeeldingen, alle met `alt`; leeg alleen bij kaarttegels (decoratief) en het logo in een knop met naam; archieffoto's met beschrijving in NL en EN |
| Knoppen en velden met een naam (schermlezer) | Alle zichtbare knoppen, links en velden hebben een naam |
| Toetsenbord: 27 keer Tab vanaf de start | Volgorde: overslaan-link, kopbalk, film (afspelen, verplaatsen, groter, spoelen), kaart, plekken, strook; overal een zichtbare focusrand, niets buiten beeld |
| Intro met het toetsenbord | Focus staat op "Start de vaartocht", Enter sluit de intro |
| Doven: geen informatie alleen via geluid | Geluid is alleen sfeer (water); alles wat je hoort of ziet staat ook als tekst |

## 4c. Snelheid (Lighthouse / Chrome Performance)

| Meting | Voor | Na |
|---|---|---|
| LCP (grootste inhoud in beeld) | 321 ms | 238 ms |
| Verschuivingen tijdens laden (CLS) | 0,00 | 0,00 |
| Te besparen met cache | 765 kB | 249 kB (vooral kaarttegels van OSM) |
| Leaflet over het netwerk | 147 kB | 43 kB (gzip) |
| Kaart bijwerken | elk beeldje (60×/s) | 10×/s, vloeiend tijdens het varen |

Maatregelen: compressie (mod_deflate), een jaar cache voor bibliotheken en uploads, korte cache met ETag voor eigen CSS/JS (geen build-stap, dus geen versienummers), Leaflet met `defer` en modules vooraf geladen, geen geforceerde herberekening van de layout in het infopaneel.

Niet op te lossen in deze app: de kaarttegels van OpenStreetMap (PNG, cache bepaald door OSM). Bewust niet gedaan: CSS/JS verkleinen (minify) vraagt een build-stap; gzip levert al meer op.

## 5. Toegankelijkheid

| Test | Resultaat |
|---|---|
| Lighthouse Accessibility, webapp | 100 |
| Lighthouse Accessibility, CMS (hotspot bewerken) | 100 |
| Toetsenbord: alle knoppen, kaartmarkers (Enter) en strook bereikbaar, zichtbare focusrand | Geslaagd |
| Schermlezerstructuur (a11y-tree): koppen, landmarks, knoplabels "Vaar naar …", live-regio | Geslaagd |
| Contrast (kleuren van de website): wit op rood `#d72f19` 4,9:1; wit op groen `#247065` 5,9:1; `#333` op wit 12,6:1 | Geslaagd |
| Aanraakdoelen ≥ 64×64 px in de app | Geslaagd |
| `prefers-reduced-motion`: geen animaties, boot springt direct | Geslaagd (code) |
| Formulieren CMS: labels, `aria-invalid`, `aria-describedby` op fouten | Geslaagd |

## 6. Nog te testen

- Usability-test met een gezin of medestudenten op een groot touchscherm.
- NVDA met de hand doorlopen (nu alleen via de toegankelijkheidsboom getest).
- Edge en het echte digibord van HUA (merk, browser en internet zijn nog onbekend, vragen 7–8).
- Met de echte film: nauwkeurigheid van de vaarroute.

## 7. Gevonden en opgeloste fouten

| Fout | Oorzaak | Oplossing |
|---|---|---|
| Kaart zoomde te ver uit, markers lagen op elkaar | `fitBounds` draaide voordat de layout klaar was | Passen na `requestAnimationFrame` + `invalidateSize`, met ruimte onderin voor het infopaneel |
| Kaart schoof weg achter het infopaneel | Automatisch meeschuiven met de boot | Meeschuiven verwijderd; de hele route past in beeld |
| Film liep door tijdens "Lees meer", paneel verdween onder de lezer | Film bleef spelen | Film pauzeert bij openen en loopt verder bij sluiten |
| "Raak het scherm aan" overlapte de ondertitel | Tekst onderin | Tekst bovenin; infopaneel verborgen tijdens attract-modus |
| Video afgekapt op staand scherm | Vaste paginahoogte | Pagina groeit mee in staande stand |
| Na "Opnieuw proberen" bleef de taal NL terwijl EN gekozen was | Retry gebruikte de laatst gelukte taal | Gevraagde taal wordt onthouden |
| Op een laptop oogde de app "ingezoomd" en het infopaneel bedekte de kaart | Lettergrootte en knoppen schaalden alleen met de breedte; paneel lag over de kaart | Schaal op breedte én hoogte (`vmin`), knoppen 48–80px, paneel onder de kaart |
| Pagina zoomde per ongeluk bij dubbeltik/knijpen op touch | Standaard browsergedrag | `touch-action: pan-x pan-y`; kaart houdt eigen zoom |
| Voorgelezen knopnaam bevatte niet de zichtbare tekst (WCAG 2.5.3, spraakbediening) | `aria-label` week af van de zichtbare tekst | Zichtbare tekst + verborgen actie ("…, vaar erheen"); axe/Lighthouse zonder fouten |
| Op een laptop met muis oogde de app nog steeds ingezoomd | Alle maten waren afgestemd op vingers op een digibord | Met muis/touchpad (`pointer: fine`) compactere maten; met touch blijven de grote aanraakdoelen |
| Een plek of foto verwijderen in het CMS wiste ook archieffoto's en `water.mp3` uit de repository; daarna verwees `seed.sql` naar bestanden die weg waren | `delete_upload` kende alleen een uitzondering voor de voorbeeldfilm, en die stond alleen in de instellingen | Eén regel in `delete_upload`: bestanden die met de repository meekomen worden nooit gewist |
| Na "Lees meer" ging een gepauzeerde film toch weer spelen | Bij sluiten werd altijd `play()` aangeroepen | Alleen hervatten als de film speelde toen het venster openging |
| Na het draaien van een tablet bleef een verplaatste film op zijn oude plek en klopte de staande indeling niet | De zelf gekozen plek bleef staan | Bij een wissel tussen liggende en staande indeling gaat de film terug naar de standaardplek |
| Schuifbalk kon tijdens slepen met een vinger terugspringen | `:active` werkt niet betrouwbaar met touch | Eigen vlag op pointerdown/pointerup |
| Snel wisselen van plek kon het geluid van de verkeerde plek laten aanzwellen | De belofte van `play()` gebruikte de variabele van het nieuwste geluid | Elk geluid fadet alleen zichzelf in |
| Speurtocht zonder vragen toonde meteen "0 van 0 goed" | Geen controle op het aantal vragen | Knop Speurtocht verborgen als er geen vragen zijn |
| Kaart kreeg focus zonder naam; schermlezer las "12345678+−…" voor | Leaflet maakt de kaart focusbaar (pijltjes = schuiven) zonder label | `role="group"` + naam "Kaart van de vaartocht. Verschuif de kaart met de pijltjestoetsen." (NL/EN) |
| Met Tab kwam je eerst langs de kaart, pas daarna bij de film | Kaart stond eerder in de HTML dan de film | Film eerst in de HTML; layout is absoluut gepositioneerd, dus niets verschuift |
| Stomme film zonder tekstalternatief (WCAG 1.2.1) | Alleen de plaatsnaam was gekoppeld | Verborgen beschrijving gekoppeld met `aria-describedby`: stomme film uit 1929, het kaartje beschrijft wat je ziet |
| Op een telefoon stak de greep voor het formaat buiten beeld | Grepen ook op smalle schermen | Grepen en verplaatsen uit op schermen tot 600px |
| Kaarttegels toonden "Access blocked" van OpenStreetMap | De nieuwe header `Referrer-Policy: same-origin` stuurde geen Referer mee; OSM eist die | Alleen de kaarttegels sturen het domein mee (`strict-origin-when-cross-origin`); de rest blijft `same-origin` |
