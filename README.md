# Ontmoet de Oudegracht

Interactieve webapplicatie + CMS voor de tentoonstelling *Ontmoet de Oudegracht* (maart 2027) van Het Utrechts Archief, rond de filmopname uit 1929 van de Oudegracht (net voor de Gaardbrug → Stadhuisbrug, volgens het bronmateriaal van HUA).

**Team:** Snelle Boot · solo, 3e jaars Webdevelopment
**Oplevering:** woensdag 9 december 2026, 10:00, Het Utrechts Archief

## Structuur

```
docs/            debriefing, technisch ontwerp, plan van aanpak, offerte (md + docx), testrapport, gebruikerstest, logboek, demonstratievideo, presentatie/
src/public/      webapplicatie voor het digibord (HTML/CSS/JS, Leaflet lokaal)
src/api/         content.php: alle content in één JSON-call
src/admin/       CMS voor medewerkers (PHP)
src/includes/    database, login, CSRF, uploads (niet direct opvraagbaar)
src/database/    schema.sql en seed.sql (voorbeeldcontent)
src/uploads/     film, foto's en geluiden (PHP-uitvoer uitgeschakeld)
tests/           test van de koppeling tussen film en kaart
```

## Techniek

- HTML, CSS, vanilla JavaScript (ES-modules, geen build-stap)
- Leaflet 1.9.4 + OpenStreetMap voor de meelopende kaart
- PHP 8 + MySQL/MariaDB met PDO prepared statements
- WCAG 2.1 AA, touch-first (geen hover), geschikt voor digibord

## Lokaal draaien

1. Installeer XAMPP, zet Apache en MySQL aan en zet deze map in `htdocs` (dus `C:/xampp/htdocs/HUA-2`). Zet in `C:/xampp/apache/conf/httpd.conf` de regels voor `mod_deflate` en `mod_filter` aan (het `#` weghalen) voor compressie; op de meeste webhosting staat dat al aan.
2. Maak de database met de content van HUA en (alleen lokaal) de demo-accounts:
   ```
   C:/xampp/mysql/bin/mysql -u root < src/database/schema.sql
   C:/xampp/mysql/bin/mysql -u root < src/database/seed.sql
   C:/xampp/mysql/bin/mysql -u root < src/database/demo-accounts.sql
   ```
3. Kopieer `src/includes/config.example.php` naar `src/includes/config.php` (verplicht; zonder dit bestand werkt de app niet) en pas zo nodig de databasegegevens aan.
4. Open de app op <http://localhost/HUA-2/src/public/> en het CMS op <http://localhost/HUA-2/src/admin/>.

**Demo-accounts** (uit `demo-accounts.sql`, alleen lokaal). Bij de eerste login moet je een eigen wachtwoord kiezen. Zet daarna tweestapsverificatie aan via *Mijn account*.

| Rol | E-mail | Wachtwoord |
|---|---|---|
| Beheerder | admin@hua.local | Oudegracht-admin1 |
| Redacteur | redacteur@hua.local | Oudegracht-redactie1 |

De film in `src/uploads/film-1929.mp4` is een **voorbeeldfilm** tot HUA de echte opname aanlevert. Vervang hem via *Instellingen* en controleer daarna de vaarroute en de filmtijden van de hotspots.

## Op een echte server

1. Laat de document root naar `src/` wijzen (dan staan `docs/`, `tests/`, `tools/` en `.git` niet online) en gebruik HTTPS. Zet in `httpd.conf`: `ServerTokens Prod`, `ServerSignature Off` en `TraceEnable Off`, zodat de server geen versies prijsgeeft en TRACE weigert.
2. Maak een eigen databasegebruiker met alleen de rechten die de app nodig heeft, niet `root`:
   ```sql
   CREATE USER 'oudegracht'@'localhost' IDENTIFIED BY '<lang willekeurig wachtwoord>';
   GRANT SELECT, INSERT, UPDATE, DELETE ON oudegracht.* TO 'oudegracht'@'localhost';
   ```
   Zet die gegevens in `config.php`, met `mail_mode` op `'mail'` en `base_url` op het echte adres.
3. Importeer `schema.sql` en `seed.sql`, maar **niet** `demo-accounts.sql`: die wachtwoorden staan openbaar op GitHub. Maak de eerste beheerder met
   ```
   php tools/maak-beheerder.php naam@hetutrechtsarchief.nl "Naam"
   ```
   Het script toont één keer een willekeurig tijdelijk wachtwoord.

Al een database met content? Gebruik dan `src/database/migratie-beveiliging.sql` in plaats van stap 2; die voegt de nieuwe kolommen toe zonder iets te wissen.

## Testen

```
node tests/route.test.mjs       # koppeling film en kaart
php tests/totp.test.php         # 2FA-codes (RFC 6238)
bash tests/security.sh          # 58 aanvallen op het CMS (alleen op een testdatabase)
bash tests/aanvallen-extra.sh   # 45 extra aanvallen: XSS, uploads, traversal, rechten (alleen op een testdatabase)
```

Het volledige testrapport staat in [docs/testrapport.md](docs/testrapport.md).

## Documenten

- [Debriefing](docs/debriefing.md)
- [Technisch ontwerp](docs/technisch-ontwerp.md)
- [Plan van aanpak](docs/plan-van-aanpak.md)
- [Offerte](docs/offerte.md)
- [Planning](docs/planning.md)
- [Testrapport](docs/testrapport.md)
- [Gebruikerstest](docs/gebruikerstest.md)
- **Demonstratievideo:** <https://youtu.be/E-Oydb4qvAI> ([draaiboek](docs/demonstratievideo.md))
- [Presentatie](docs/presentatie/ontmoet-de-oudegracht.pdf) (ook als [PowerPoint](docs/presentatie/ontmoet-de-oudegracht.pptx))
- [Logboek](docs/logboek.md)
- [Beveiliging](docs/beveiliging.md)
