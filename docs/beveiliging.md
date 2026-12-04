# Beveiliging CMS — Ontmoet de Oudegracht

Versie 1.0 · 27 november 2026 · hoort bij het [technisch ontwerp](technisch-ontwerp.md) §10

B12–B15 kwamen uit een tweede, automatische review van de eerste oplossingen.

Dit document beschrijft de beveiligingsaudit van het CMS, wat er gevonden is, hoe het is opgelost en hoe je het zelf opnieuw test.

## 1. Opnieuw testen

```
bash tests/security.sh        # 55 aanvallen op het CMS; zet daarna de database terug naar seed.sql
php tests/totp.test.php       # 2FA-codes tegen de officiële testwaarden uit RFC 6238
```

Laatste resultaat: **55 geslaagd, 0 mislukt**. Draai het script alleen op een testdatabase.

## 2. Gevonden bij de audit en opgelost

| # | Ernst | Probleem | Oplossing |
|---|---|---|---|
| B1 | Hoog | De map `.git` was via de browser op te vragen (`/HUA-2/.git/config`). Daarmee kan iemand de hele broncode en geschiedenis downloaden. | `.htaccess` in de root geeft 404 op `.git`, `tests`, logbestanden en `.sql`/`.md`. Op een echte server wijst de document root naar `src/`. |
| B2 | Middel | PHP toonde foutmeldingen op het scherm (`display_errors` aan in XAMPP). Die verraden mappen en SQL. | `display_errors` uit, fouten naar het log, en een algemene foutpagina. |
| B3 | Middel | Brute force alleen beperkt per IP-adres. Met wisselende IP's kon iemand eindeloos wachtwoorden proberen. | Ook een limiet per account: max. 10 pogingen per 15 minuten, naast 5 per IP. |
| B4 | Middel | Demo-wachtwoorden staan in de README en hoefden nooit te worden gewijzigd. | Nieuwe en gereset accounts krijgen een tijdelijk wachtwoord; het CMS is pas te gebruiken na het kiezen van een eigen wachtwoord. Bekende wachtwoorden worden geweigerd. |
| B5 | Middel | Na een wachtwoordwijziging bleven andere sessies (bijvoorbeeld een gestolen sessie) geldig. | Elke sessie onthoudt een vingerafdruk van het wachtwoord. Verandert het wachtwoord, dan zijn alle andere sessies direct ongeldig. |
| B6 | Middel | Geen tweestapsverificatie en geen manier om een vergeten wachtwoord te herstellen. | 2FA met een authenticator-app (TOTP) en "Wachtwoord vergeten" met een eenmalige link. Zie §3 en §4. |
| B7 | Laag | De reactietijd verraadde of een e-mailadres bestaat (zonder account werd geen wachtwoord gecontroleerd). | Ook zonder account wordt een bcrypt-hash gecontroleerd; de reactietijd is gelijk. |
| B8 | Laag | Een sessie-ID gekozen door een aanvaller werd geaccepteerd (`session.use_strict_mode` uit). | Strict mode aan; sessie-ID wordt vernieuwd bij inloggen. Cookie geldt alleen voor `/admin/`. |
| B9 | Laag | Geen Content-Security-Policy. | Strenge CSP op CMS, webapp en uploads: alleen eigen scripts, geen inline scripts, geen frames. |
| B10 | Laag | Een beheerder kon zijn eigen wachtwoord via *Gebruikers* wijzigen zonder het huidige wachtwoord. | Eigen account alleen via *Mijn account*, met huidig wachtwoord. |
| B11 | Laag | E-mailadressen langer dan 190 tekens gaven een databasefout. Gemanipuleerde quizvelden werden opgeslagen. | Lengte gecontroleerd; zoekopdrachten slaan altijd antwoord 0 op. |
| B12 | Middel | Na een geslaagde login werden ook de mislukte pogingen van dat IP-adres gewist. Een aanvaller kon zo tussendoor met een eigen account inloggen en de teller voor andere accounts op nul zetten. | Alleen de pogingen op het account dat inlogt worden gewist; tellers per IP verlopen vanzelf. |
| B13 | Middel | Op *Mijn account* werden het huidige wachtwoord en 2FA-codes zonder limiet gecontroleerd. Met een overgenomen sessie kon iemand het wachtwoord raden of 2FA uitzetten. | Zelfde limieten als bij inloggen; bij te veel fouten wordt de sessie uitgelogd. |
| B14 | Laag | Twee gelijktijdige verzoeken met dezelfde 2FA-code konden allebei slagen (race condition). | De gebruikte code wordt atomair vastgelegd (`UPDATE … WHERE totp_last_step < ?`); alleen het eerste verzoek slaagt. |
| B15 | Laag | 2FA aanzetten vroeg niet om het wachtwoord. Wie een open sessie overneemt, kon 2FA aanzetten met een eigen telefoon en de eigenaar buitensluiten. | Aanzetten vraagt nu ook het huidige wachtwoord. |
| B16 | Hoog | Zonder `config.php` viel de app stil terug op `config.example.php`: database als `root` zonder wachtwoord, mail alleen in een logbestand en een localhost-adres in reset-links. Op een server die zo wordt neergezet, merkt niemand dat. | Geen terugval meer: zonder `config.php` stopt de app met een algemene foutmelding. README beschrijft een eigen databasegebruiker met alleen `SELECT, INSERT, UPDATE, DELETE`. |
| B17 | Hoog | De demo-accounts met hun wachtwoorden stonden in `seed.sql` en in de openbare README. Wie op een echte server als eerste inlogt, kiest het "eigen" wachtwoord en heeft het beheerdersaccount. | Demo-accounts in een apart bestand `demo-accounts.sql` (alleen lokaal). Op een server maakt `php tools/maak-beheerder.php` de eerste beheerder met een willekeurig wachtwoord van 120 bits; het script werkt alleen op de commandoregel. |
| B18 | Laag | De headers `Server` en `X-Powered-By` toonden de precieze versies van Apache, OpenSSL en PHP. Een aanvaller zoekt daarmee gericht naar bekende lekken. | `X-Powered-By` verwijderd (in PHP en `.htaccess`). Voor de server: `ServerTokens Prod` en `ServerSignature Off` in `httpd.conf` (README). |
| B19 | Laag | De server accepteerde elke HTTP-methode, ook TRACE, PUT, DELETE en OPTIONS. TRACE kan in oude browsers cookies laten uitlezen (Cross-Site Tracing). | Alleen GET, HEAD en POST toegestaan (`src/.htaccess`). TRACE handelt Apache zelf af: `TraceEnable Off` in `httpd.conf` (README). |

## 3. Tweestapsverificatie (2FA)

- Instellen via **Mijn account**: QR-code scannen met bijvoorbeeld Google Authenticator of Microsoft Authenticator, daarna één code invullen om te bevestigen. De QR-code wordt in de browser gemaakt; de sleutel gaat niet naar een externe dienst.
- Bij het inloggen: eerst wachtwoord, daarna een code van 6 cijfers. Zonder code is er geen toegang; de tussenstap verloopt na 5 minuten.
- Een code werkt maar één keer (geen replay) en na 5 foute codes is het account 15 minuten geblokkeerd.
- Uitzetten vraagt wachtwoord én een geldige code. Telefoon kwijt? Een beheerder kan 2FA voor een ander uitzetten (wordt gelogd).
- Getest met de officiële testwaarden uit RFC 6238.

## 4. Wachtwoord vergeten

- Altijd dezelfde melding, of het adres nu bestaat of niet (geen lijst van accounts te achterhalen).
- De link bevat een willekeurige token van 256 bits. In de database staat alleen de sha256-hash, zodat een gelekte database geen bruikbare links bevat.
- De link is 30 minuten geldig en werkt één keer. Na de reset zijn alle sessies van dat account ongeldig.
- Max. 3 aanvragen per account en 5 per IP per 15 minuten.
- De link gebruikt het vaste `base_url` uit de configuratie, niet de Host-header. Zo kan een aanvaller geen link naar zijn eigen site laten mailen.
- 2FA blijft na een reset gewoon nodig.
- Lokaal is er geen mailserver: met `mail_mode = 'log'` komt de mail in `mail.log` (buiten de webmap). Op de server: `mail_mode = 'mail'`.

## 5. Overige maatregelen (al aanwezig, opnieuw getest)

| Onderwerp | Maatregel |
|---|---|
| SQL-injectie | Alleen PDO prepared statements met echte (niet geëmuleerde) parameters. Getest met `' OR '1'='1` en commentaar-trucs. |
| XSS | Alle uitvoer in het CMS via `htmlspecialchars`; de webapp zet tekst met `textContent`. Plus CSP. |
| CSRF | Token op elk formulier, vergeleken met `hash_equals`; cookie `SameSite=Strict`. |
| Rechten | Elke pagina controleert inlog en rol op de server. Verborgen velden aanpassen met "element inspecteren" helpt niet: een redacteur krijgt 403 op beheerpagina's, id's worden gecontroleerd (een foto van een andere hotspot is niet te verwijderen). |
| Uploads | Type gecontroleerd op inhoud (finfo), niet op extensie; nieuwe willekeurige naam; geen PHP, HTML, SVG of JS in `uploads/`; `nosniff` en een sandbox-CSP. |
| Wachtwoorden | bcrypt (`password_hash`), minstens 12 tekens, niet het e-mailadres, automatisch opnieuw gehasht bij een sterkere standaard. |
| Sessies | `HttpOnly`, `SameSite=Strict`, `Secure` op HTTPS, uitloggen na 30 minuten inactiviteit, `Cache-Control: no-store`. |
| Logboek | Inloggen, wijzigingen, resets en 2FA-wijzigingen staan in de audit-log (zichtbaar bij *Gebruikers*). |

## 6. Bewust nog niet gedaan

- **2FA verplicht stellen** voor beheerders: kan, maar HUA moet eerst beslissen wie welke telefoon gebruikt.
- **Herstelcodes** voor 2FA: nu herstelt een beheerder de toegang. Bij één enkele beheerder is het verstandig een tweede beheerdersaccount te maken.
- **De 2FA-sleutel versleutelen** in de database: nu leesbaar voor wie de database heeft (die heeft dan ook al alle content).
- **HTTPS** hangt af van de hosting van HUA. Zodra het CMS via HTTPS draait, zet het CMS zelf `Secure`-cookies en HSTS aan.
