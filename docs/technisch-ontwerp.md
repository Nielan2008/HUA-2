# Technisch ontwerp — Ontmoet de Oudegracht

Versie 1.0 · 4 december 2026 (eerste versie 11 november) · Nielan den Haan, Snelle Boot · hoort bij de [debriefing](debriefing.md)

## 1. Samenvatting

Eén webapplicatie voor het digibord (`src/public`) en een CMS voor medewerkers (`src/admin`), allebei gevoed door één MySQL-database via een kleine PHP-API (`src/api`). Geen framework en geen build-stap: HTML, CSS en vanilla JavaScript aan de voorkant, PHP 8 met PDO aan de achterkant. Zo draait alles op een standaard XAMPP- of webhostingomgeving en kan HUA het zonder specialistische kennis laten hosten.

## 2. Systeemeisen

| Onderdeel | Eis |
|---|---|
| Server | Apache (of vergelijkbaar) met PHP 8.1 of hoger en PDO MySQL; MySQL 8 of MariaDB 10.4+. Lokaal: XAMPP. Geen Node.js of andere JavaScript-backend nodig. |
| Apache-modules | `mod_rewrite` niet nodig; `mod_headers`, `mod_deflate` en `mod_filter` voor beveiligingsheaders en compressie |
| Browsers | De laatste versies van Chrome, Edge, Firefox en Safari (ES-modules, CSS container queries, `<dialog>`) |
| Apparaten | Touch-digibord (hoofdformaat, liggend), laptop/desktop met muis, tablet en telefoon, staand en liggend |
| Internet | Nodig voor de kaarttegels van OpenStreetMap; zonder internet een eigen kaartafbeelding via het CMS |
| Video | MP4 (H.264), af te spelen in alle genoemde browsers |

## 3. Architectuur

```
 ┌──────────────────────────┐        ┌───────────────────────────┐
 │  Digibord (browser)      │        │  Medewerker (browser)     │
 │  src/public              │        │  src/admin                │
 │  HTML / CSS / JS         │        │  PHP-pagina's + formulieren│
 │  Leaflet + OSM-tegels    │        │  sessie-login, rollen     │
 └────────────┬─────────────┘        └─────────────┬─────────────┘
              │ GET /api/content.php?lang=nl       │ POST (CSRF-token)
              ▼                                    ▼
 ┌──────────────────────────────────────────────────────────────┐
 │  src/api  +  src/includes (db.php, auth.php, helpers.php)    │
 │  PHP 8, PDO prepared statements, JSON-responses              │
 └────────────────────────────┬─────────────────────────────────┘
                              ▼
                 ┌──────────────────────────┐
                 │  MySQL  (oudegracht)      │
                 └──────────────────────────┘
                 src/uploads/  (afbeeldingen, geluiden, video)
```

**Keuzes en onderbouwing**

| Keuze | Waarom | Afgewogen alternatief |
|---|---|---|
| Vanilla JS, geen framework | Eén scherm met weinig state; geen build-stap; makkelijk over te dragen aan HUA | React: meer setup en uitleg, geen winst bij deze omvang |
| PHP 8 + MySQL | Draait op XAMPP en vrijwel elke hosting; bekend binnen de opleiding | Node/Express: vraagt een aparte server bij HUA |
| Leaflet + OpenStreetMap | Gratis, geen API-sleutel, goed te stylen, ondersteunt touch en toetsenbord | Google Maps 3D: betaalde sleutel met creditcard (wens W6 vervalt) |
| Eén API-call bij het opstarten | Het digibord haalt alle content in één keer op en werkt daarna zonder netwerkverkeer behalve kaarttegels | Losse calls per hotspot: trager en gevoeliger voor netwerkstoringen |

## 4. Mappenstructuur

```
src/
  public/                 webapp voor het digibord
    index.html
    css/  main.css  tokens.css
    js/   app.js  player.js  map.js  strip.js  hotspots.js  i18n.js  idle.js  quiz.js  sound.js
    lang/ nl.json  en.json          vaste interface-teksten
    vendor/leaflet/                 lokaal, geen CDN-afhankelijkheid in de zaal
  api/
    content.php           alle content voor één taal (JSON)
  admin/                  CMS
    index.php  login.php  logout.php
    hotspots.php  hotspot-edit.php  route.php  settings.php  quiz.php  users.php
    css/admin.css  js/admin.js
  includes/               niet direct opvraagbaar (.htaccess: Deny from all)
    config.php  db.php  auth.php  csrf.php  upload.php  helpers.php
  uploads/                geüploade media (uitvoeren van scripts uitgeschakeld)
  database/
    schema.sql  seed.sql  content uit het bronmateriaal van HUA
```

## 5. Datamodel

```
users ─┬─< audit_log
       └─< password_resets

login_attempts (pogingen per IP en per account, tegen brute force)

settings  (sleutel/waarde, per taal)

hotspots ─┬─< hotspot_translations   (nl, en)
          ├─< hotspot_media          (toen/nu-foto's, bronnen)
          └─< quiz_items ─< quiz_item_translations

route_points   (koppelt videotijd aan een positie op de kaart)
```

| Tabel | Belangrijkste kolommen | Doel |
|---|---|---|
| `hotspots` | `id`, `slug`, `lat`, `lng`, `video_time` (sec), `video_x`/`video_y` (punt in de film, % van het beeld), `window_before`, `window_after`, `sound_file`, `sort_order`, `is_published`, `updated_at` | Een punt langs de gracht, gekoppeld aan een moment in de film |
| `hotspot_translations` | `hotspot_id`, `lang`, `title`, `summary` (max. ~200 tekens), `body`, `source_ref` | Teksten per taal: kort voor iedereen, "lees meer" voor verdieping |
| `hotspot_media` | `hotspot_id`, `type` (`then`/`now`/`source`), `file`, `alt_nl`, `alt_en`, `credit`, `sort_order` | Toen-en-nu-foto's en archiefbronnen, met verplichte alt-tekst |
| `route_points` | `id`, `video_time`, `lat`, `lng` | Sleutelpunten van de vaarroute; daartussen wordt geïnterpoleerd |
| `quiz_items` | `id`, `hotspot_id`, `type` (`find`/`choice`), `correct_answer` | Zoekspel voor kinderen ("Zie jij de kar op de werf?") |
| `quiz_item_translations` | `quiz_item_id`, `lang`, `question`, `options_json`, `feedback` | Vragen per taal |
| `settings` | `key`, `lang`, `value` | Video-bestand, intro-tekst, colofon-tekst, idle-timeout |
| `users` | `id`, `name`, `email`, `password_hash`, `role` (`admin`/`editor`), `must_change_pw`, `totp_secret`, `totp_last_step`, `last_login` | CMS-accounts, met verplicht eigen wachtwoord en 2FA |
| `password_resets` | `user_id`, `token_hash` (sha256), `expires_at` | Eenmalige link voor wachtwoord vergeten, 30 minuten geldig |
| `login_attempts` | `kind` (`login`/`2fa`/`reset`), `ip`, `email`, `created_at` | Teller voor de maximale aantallen pogingen |
| `audit_log` | `user_id`, `action`, `entity`, `entity_id`, `created_at` | Wie wat heeft gewijzigd (robuustheid, terugzoeken) |

**ERD** (GitHub tekent dit diagram):

```mermaid
erDiagram
  users ||--o{ audit_log : "doet"
  users ||--o{ password_resets : "vraagt aan"
  hotspots ||--|{ hotspot_translations : "heeft tekst in"
  hotspots ||--o{ hotspot_media : "heeft foto's"
  hotspots ||--o{ quiz_items : "heeft vragen"
  quiz_items ||--|{ quiz_item_translations : "heeft tekst in"
  hotspots {
    int id PK
    decimal lat
    decimal lng
    decimal video_time
    decimal video_x
    decimal video_y
  }
  hotspot_translations {
    int hotspot_id FK
    char lang
    varchar title
    varchar summary
    text body
  }
  hotspot_media {
    int id PK
    int hotspot_id FK
    enum type
    varchar file
    varchar alt_nl
    varchar alt_en
  }
  users {
    int id PK
    varchar email
    varchar password_hash
    enum role
  }
```

`route_points`, `settings` en `login_attempts` hebben geen relaties met andere tabellen.

**Rollen:** een *editor* beheert hotspots, teksten, media en quizvragen. Een *admin* kan daarnaast de vaarroute, de instellingen en gebruikers beheren.

## 6. Functionaliteiten en logica

### 6.1 Opstarten
1. `index.html` laadt, `app.js` haalt `api/content.php?lang=nl` op (hotspots, route, quiz, instellingen).
2. Het intro-venster opent: wat is dit, hoe werkt het, één grote knop "Start de vaartocht".
3. Lukt het ophalen niet, dan verschijnt een duidelijke melding met een knop "Opnieuw proberen" en wordt het automatisch na 30 seconden opnieuw geprobeerd.

### 6.2 Film en kaart synchroon (M2, M3)
- Een `requestAnimationFrame`-lus leest `video.currentTime`.
- De bootpositie wordt **lineair geïnterpoleerd** tussen de twee `route_points` rond de huidige tijd; de bootmarker op de kaart en het vaarspoor schuiven mee.
- Een hotspot is **actief** als `video_time - window_before ≤ t ≤ video_time + window_after`. Het infopaneel schuift in, met de korte tekst, een "Lees meer"-knop en de toen-en-nu-slider. Een `aria-live="polite"`-regio meldt de nieuwe plek aan schermlezers.
- De route-sleutelpunten worden in het CMS vastgelegd door de film te pauzeren en op de kaart te tikken ("hier zijn we nu").

### 6.3 Varen naar een punt (M4)
- Tik op een hotspot op de kaart of in de filmstrook → de film springt naar `video_time` (`video.currentTime = …`). Een korte "vaar"-animatie van de bootmarker over de route geeft richting aan (vooruit of terug). Bij `prefers-reduced-motion` springt de marker direct.

### 6.4 Filmstrook / positie-indicator (W3)
- Een horizontale strook onderin met de hele vaartocht van de Gaardbrug tot de Stadhuisbrug: miniatuurbeelden per hotspot, de namen van de bruggen en een voortgangsindicator.
- Slepen met de vinger over de strook spoelt door de film (Pointer Events, werkt met touch, muis en pen). Knoppen "◀ vorige plek" en "volgende plek ▶" bieden een alternatief voor slepen (WCAG 2.5.7).

### 6.5 Attract-modus (M8, W8)
- Na een instelbare tijd zonder aanraking (standaard 90 s) sluiten alle panelen, wordt de taal teruggezet naar NL en speelt de film in een lus met grote ondertitels van de plekken. Een pulserende "Raak het scherm aan"-oproep nodigt uit. De eerste aanraking opent het intro-venster.

### 6.6 Geluid (W1)
- Korte omgevingsgeluiden per hotspot (water, paard en kar, marktgeroep), met een `Audio`-element zacht in- en uitgefade. Geen muziek. Grote aan/uit-knop, standaard aan in de zaal en uit in de attract-modus. Geluid draagt nooit informatie die nergens anders staat.

### 6.7 Meertaligheid (W2)
- Vaste interfaceteksten in `lang/nl.json` en `lang/en.json`; content uit `hotspot_translations`. Wisselen met een vlagloze tekstknop "NL | EN" (talen zijn geen landen). `<html lang>` wordt meegezet. Ontbreekt een vertaling, dan valt de app terug op Nederlands.

### 6.8 Zoekspel (W5)
- Een knop "Speurtocht" start opdrachten bij hotspots ("Zoek de kar op de werf en tik op Gevonden!"). Score in grote, vriendelijke vorm; geen tijdsdruk (WCAG 2.2.1).

### 6.9 Colofon en logo (M9, M10)
- Logo HUA linksboven, als link naar het colofon. Een knop "Over deze app" opent een venster met info over HUA, de tentoonstelling, de bronnen en de maker.

## 7. Gebruikersinterface en wireframes

**Webapp, liggend scherm (digibord, laptop):** de kaart vult het scherm, de film hangt in een lijst links, het infokaartje staat rechtsonder en de strook onderin.

```
┌────────────────────────────────────────────────────────────────────┐
│ [HUA]  Ontmoet de Oudegracht        › Speurtocht › Geluid NL|EN    │
├────────────────────────────────────────────────────────────────────┤
│ ╔═══════════ (✥) ══════════╗   kaart (sepia)                  [+]│
│ ║ [❚❚]                       ║        ▪8                         [−]│
│ ║                            ║      ▪7                              │
│ ║          FILM 1929         ║ - - ●boot                           │
│ ║      [5 De Maartensbrug]   ║    ▪4          ┌───────────────────┐│
│ ║ ━━━━━━━━━●─────────────── ║    ▪3          │ archieffoto       ││
│ ╚════════════════════════(⤡)╝   ▪2           │ / / /             ││
│                                  ▪1           │ De Maartensbrug   ││
│                                               │ korte tekst       ││
│                                               │ [Lees meer]       ││
│                                               └───────────────────┘│
├────────────────────────────────────────────────────────────────────┤
│ (◀)  ▪1───▪2───▪3────▪4──────●5──────▪6──────▪7─────────▪8   (▶)  │
│      namen van de plekken                                          │
└────────────────────────────────────────────────────────────────────┘
```

**Webapp, staand scherm en telefoon:** film bovenaan over de hele breedte, kaart in het midden, infokaartje onderaan, strook met alleen nummers.

```
┌──────────────────────┐
│ [HUA] Ontmoet de O.  │
│ › Speurtocht › Geluid│
├──────────────────────┤
│╔════════════════════╗│
│║     FILM 1929      ║│
│╚════════════════════╝│
│   kaart  ●boot       │
│┌────────────────────┐│
││ foto · titel · tekst││
│└────────────────────┘│
│(◀) ▪1▪2▪3▪4●5▪6▪7▪8(▶)│
└──────────────────────┘
```

**CMS, plek bewerken:** groene kopbalk met menu; per plek drie stappen: (1) waar en wanneer, met de film links (tik in het beeld = punt in de film) en de kaart rechts (tik = plek); (2) teksten NL en EN; (3) geluid en zichtbaarheid; daaronder de foto's.

```
┌────────────────────────────────────────────────────────────┐
│ [HUA] CMS   Hotspots Speurtocht Vaarroute Instellingen ... │
├────────────────────────────────────────────────────────────┤
│ Hotspot bewerken: De Maartensbrug                          │
│ 1. Waar en wanneer                                         │
│ ┌──────────────┐  ┌──────────────┐                         │
│ │ film ● punt  │  │ kaart  📍    │                         │
│ └──────────────┘  └──────────────┘                         │
│ [Gebruik de huidige filmtijd] [Geen punt in de film]       │
│ 2a. Teksten NL  titel · korte tekst · lange tekst · bron   │
│ 2b. Teksten EN (optioneel)                                 │
│ 3. Geluid en zichtbaarheid          [Opslaan]              │
│ Foto's: archiefbron · toen · nu   [Foto toevoegen]         │
└────────────────────────────────────────────────────────────┘
```

Navigatie in het CMS: Hotspots (lijst en bewerken), Speurtocht, Vaarroute, Instellingen, Gebruikers (beheerder), Mijn account, Bekijk de app.

## 8. Vormgeving en huisstijl

### 8.0 Concept: "patrijspoort" (versie 1.1, 27 november 2026)

De briefing beschrijft een film met een kaart ernaast. Om op te vallen tussen de andere inzendingen draaien we dat om: **je kijkt vanuit de boot.**

- De kaart vult het hele scherm, in warme 1929-tinten (sepia).
- De film speelt in een groot rechthoekig scheepsraam in de verhouding van de film (4:3), in een vergulde schilderijlijst met kralenrand: de film hangt als een museumstuk aan de muur. De film is het belangrijkste onderdeel, dus het raam neemt ruim de helft van het scherm in en er valt niets van het beeld weg. (Een eerste versie had een rond raampje; dat was te klein en sneed de film af.)
- Spoelen door de film: slepen in de film (naar rechts = terug, zoals bij foto's vegen), scrollen met de muis of de schuifbalk onderin de lijst. Een korte tik blijft een tik, zodat de punten in de film klikbaar blijven.
- De bezoeker kan de film verplaatsen (slepen aan de lijst of de greep bovenin) en groter of kleiner maken (greep rechtsonder); beide ook met de pijltjestoetsen. Staat de film rechts, dan schuiven het infokaartje en de boot naar de andere kant. In de attract-modus gaat de film terug naar de standaardplek, zodat de volgende bezoeker opnieuw begint.
- De kaart schuift onder het raampje door, zodat de boot steeds op dezelfde plek naast het raampje vaart, verbonden met een stippellijn. Zo voel je het meevaren in plaats van het op een kaartje te volgen.
- Klikbare punten in de film blijven binnen het raam.
- Een bezoeker die zelf over de kaart schuift, kan vrij rondkijken; de knop "Volg de boot" (of een tik op een plek) zet het meevaren weer aan. De attract-modus begint altijd weer met meevaren.
- De strook onderin is een vaarlijn: water met boeien per plek en het bootje als voortgang.
- Staand scherm en telefoon: raam bovenaan, infokaart onderaan, kaart ertussen.

**Achtergrond naar keuze (CMS → Instellingen).** De beheerder kiest tussen OpenStreetMap en een eigen afbeelding, bijvoorbeeld een historische kaart uit het archief of een luchtfoto. De afbeelding wordt op de kaart gelegd door twee hoeken te verslepen, met een schuifje voor doorzichtigheid, tot de straten overeenkomen. Omdat de afbeelding zo aan echte coördinaten hangt, blijven de hotspots en de vaarroute op hun plek. In de app worden dan geen kaarttegels van OpenStreetMap meer geladen.

Alle eisen uit de briefing blijven gelden: de kaart loopt live mee (M2), punten aantikken laat de film varen (M4), en alles is met touch te bedienen (M5).

**Huisstijl volgens de website.** De briefing vraagt: "neem kleuren, lettertype, logo en stijlkenmerken over van hetutrechtsarchief.nl en bestudeer de css". Op 4 december 2026 is de CSS van de site (`app-1504c7bd.css`) geanalyseerd. De site gebruikt andere kleuren dan de huisstijlmanual (paars `#010044` en groenbeige `#B2910A`). De opdracht noemt de website als uitgangspunt, dus app en CMS volgen nu de site.

| Token | Waarde | Op de site | Gebruik in de app |
|---|---|---|---|
| `--hua-rood` | `#d72f19` | logo, knop "Zoeken", rode blokken (93× in de CSS) | primaire knoppen, logoblok, markers, schuine streepjes, gevaren route |
| `--hua-groen` | `#247065` | groene titelbalken en nieuwskaarten (69×) | infokaartje, label van het punt in de film, actieve plek, boot, CMS-kopbalk |
| `--hua-groen-2` | `#288074` | tweede groentint (38×) | strepen in de voortgangsbalk |
| `--hua-blauw` | `#455cc7` | accentblauw (55×) | focusrand voor het toetsenbord |
| `--tekst` | `#333` | lopende tekst (56×) | tekst |
| `--licht` | `#f6f6f6` | lichtgrijze achtergrond | achtergrond |
| `--rand` | `#e1e1e1` | randen | onderrand kopbalk |

**Contrast (WCAG 2.1 AA):** wit op rood 4,9:1, wit op groen 5,9:1, `#333` op wit 12,6:1. Alles minimaal 4,5:1. Lighthouse toegankelijkheid: 100.

**Typografie:** de site laadt `akzidenz-grotesk-next` via Adobe Fonts. Die licentie hoort bij het domein van HUA, dus de app vraagt hetzelfde lettertype op en valt terug op Arial/Helvetica: `font-family: "akzidenz-grotesk-next", "Akzidenz-Grotesk", Arial, Helvetica, sans-serif`. Op de computers van HUA, waar het lettertype al staat, verschijnt Akzidenz.

**Stijlkenmerken overgenomen van de site:** rechte hoeken (de site gebruikt `border-radius: 0`); een witte kopbalk met navigatie met `›`; "English" cursief; het logo als witte woordmerk op een rood blok (`logo-default.svg` van de site); groene blokken met witte tekst over een foto, zoals de nieuwskaarten; rode knoppen. De schuine streepjes `/ / /` uit het logo komen terug als decoratie. Alleen de vergulde lijst om de film wijkt bewust af: de film hangt als een museumstuk aan de muur.

**Schaal voor het digibord:** basis-lettergrootte met `clamp()` (ongeveer 24–28 px op het bord), aanraakdoelen minimaal 64 × 64 px (ruim boven de WCAG-eis van 24 px), belangrijke bediening in de onderste twee derde van het scherm zodat kinderen erbij kunnen.

## 9. Toegankelijkheid (WCAG 2.1 AA)

| Principe | Maatregel |
|---|---|
| Waarneembaar | Alt-tekst verplicht bij elke afbeelding in het CMS; ondertitels/beschrijving bij de (stille) film; contrast getoetst; informatie nooit alleen via kleur of geluid |
| Bedienbaar | Alles werkt met touch, muis én toetsenbord; zichtbare focusstijl; geen hover-afhankelijke functies; alternatief voor slepen via knoppen; geen tijdslimieten behalve de idle-reset, die eerst aankondigt |
| Begrijpelijk | Korte zinnen (taalniveau B1), vaste plek van bediening, duidelijke foutmeldingen in het CMS |
| Robuust | Semantische HTML (`header`, `main`, `nav`, `dialog`), ARIA alleen waar nodig, getest met axe, Lighthouse en NVDA |
| Beweging | `prefers-reduced-motion` respecteren; geen flitsen |
| Kaart | Hotspots ook als lijst bereikbaar (de filmstrook), zodat de kaart geen verplichte route is voor schermlezers |

Het CMS volgt dezelfde eisen: labels bij elk veld, foutmeldingen gekoppeld met `aria-describedby`, volledig met het toetsenbord te bedienen.

## 10. Beveiliging en privacy

- **Database:** uitsluitend PDO prepared statements.
- **Wachtwoorden:** `password_hash()` / `password_verify()`; sessie-ID vernieuwen na inloggen; sessiecookie `HttpOnly`, `SameSite=Strict`; uitloggen na 30 minuten inactiviteit; maximum aantal inlogpogingen per tijdseenheid.
- **Formulieren:** CSRF-token op elke POST; server-side validatie van elk veld (verplicht, lengte, type, coördinaten binnen Utrecht).
- **Uitvoer:** `htmlspecialchars()` op alle content in het CMS; de webapp zet tekst met `textContent`, nooit `innerHTML`.
- **Uploads:** alleen JPG/PNG/WebP, MP3/OGG en MP4; controle op MIME-type en grootte; nieuwe willekeurige bestandsnaam; geen PHP-uitvoer in `uploads/` (`.htaccess`).
- **Rechten:** elke CMS-pagina controleert inlog én rol aan de serverkant.
- **Privacy:** de webapp verzamelt geen persoonsgegevens en gebruikt geen cookies of tracking; het CMS bewaart alleen naam, e-mail en wachtwoord-hash van medewerkers.

## 11. Performance en foutafhandeling

- Video als H.264 MP4 met `preload="auto"`. Foto's in de galerij laden pas als ze nodig zijn (`loading="lazy"`); de archieffoto's zijn vooraf verkleind tot maximaal 1280 px. Uploads in het CMS worden niet automatisch verkleind (max. 200 MB per bestand).
- Leaflet lokaal meegeleverd; kaarttegels via OSM. Zonder internet in de zaal (vraag 8) kiest de beheerder een eigen kaartafbeelding als achtergrond.
- Compressie (gzip) en cache-headers via `.htaccess`: eigen bestanden worden steeds gecontroleerd, bibliotheken en uploads een jaar bewaard.
- Doel: Lighthouse Performance en Accessibility ≥ 90, soepele 60 fps tijdens scrollen in de strook.
- Foutafhandeling: de API geeft altijd JSON met een `error`-veld en een passende HTTP-status; de webapp toont een vriendelijke melding en probeert opnieuw; het CMS toont veldspecifieke fouten en verliest ingevulde gegevens niet bij een fout.

## 12. Testplan

Uitgewerkt met resultaten in het [testrapport](testrapport.md); de gebruikerstest staat in [gebruikerstest.md](gebruikerstest.md).

| Soort test | Wat | Hoe |
|---|---|---|
| Functioneel | Elke eis M1–M13 en C1–C4 | Handmatig per eis, plus unittest film–kaart (`tests/route.test.mjs`) |
| Responsiviteit | Digibord, laptop, tablet, telefoon; staand en liggend | Chrome DevTools-schermformaten en echte apparaten |
| Browsers | Chrome, Edge, Firefox, Safari | Handmatig |
| Beveiliging | SQL-injectie, XSS, CSRF, brute force, rechten, uploads, 2FA | Geautomatiseerd: `tests/security.sh` (58 aanvallen) en `tests/totp.test.php` |
| Toegankelijkheid | Contrast, alt-teksten, toetsenbord, schermlezer | Lighthouse, Tab-toets, NVDA |
| Gebruikers | Een gezin en een niet-technische beheerder | Gebruikerstest met taken |

**Belangrijkste testgevallen:** tik op een plek → boot en film gaan erheen; plek opslaan in het CMS → nieuwe tekst in de app; inloggen met een fout wachtwoord na 5 keer → geblokkeerd; aanvalscode in een titel → als tekst getoond; 90 s niets doen → attract-modus.

## 13. Open punten

- De echte film als MP4 (vraag 2). Het bronmateriaal is op 4 december ontvangen en ingevoerd.
- Afmetingen, browser en internet bij het digibord (vragen 7–8).
- Webfont-licentie (vraag 13). De huisstijl volgt de website, zoals de opdracht vraagt.
- Hosting na de tentoonstelling (vragen 15–16).
