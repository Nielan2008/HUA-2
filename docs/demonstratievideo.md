# Demonstratievideo — Ontmoet de Oudegracht

**Link naar de video:** _nog in te vullen na het uploaden_ (YouTube "niet vermeld", OneDrive of Google Drive)

> Het videobestand staat niet in git: GitHub weigert bestanden boven 100 MB, en een schermopname wordt al snel groter. Daarom staat hier de link.

Lengte: ongeveer 4 minuten. Laat de webapp en het CMS allebei zien, zoals de opdracht vraagt.

## Voorbereiding

1. XAMPP: zet Apache en MySQL aan.
2. Zet de demo-database klaar, zodat je met schone content begint:
   ```
   C:/xampp/mysql/bin/mysql -u root < src/database/schema.sql
   C:/xampp/mysql/bin/mysql -u root < src/database/seed.sql
   C:/xampp/mysql/bin/mysql -u root < src/database/demo-accounts.sql
   ```
3. Log één keer in het CMS in met `redacteur@hua.local` / `Oudegracht-redactie1` en kies een eigen wachtwoord. Dan zie je dat scherm niet in de video.
4. Open twee tabbladen in Chrome: de app (`http://localhost/HUA-2/src/public/`) en het CMS (`http://localhost/HUA-2/src/admin/`).
5. Druk in de app op **F11** (volledig scherm) en zet het geluid van de computer aan.
6. Opnemen: **Win+G** (Xbox Game Bar) of **Clipchamp** (staat op Windows 11). Neem met microfoon op, of spreek de tekst er later overheen.

## Draaiboek

| Tijd | Wat je laat zien | Wat je zegt |
|---|---|---|
| 0:00 | Het intro-venster van de app | "Dit is Ontmoet de Oudegracht, een webapp voor het digibord in de tentoonstelling van Het Utrechts Archief." |
| 0:15 | Tik op **Start de vaartocht**; laat de film een paar seconden lopen | "De film uit 1929 hangt als een schilderij in een vergulde lijst. De kaart vaart mee: de boot staat steeds waar de film is." |
| 0:35 | Tik op **5** in de strook onderin | "Tik op een plek en de boot vaart erheen. Het kaartje toont de tekst van HUA en een foto uit het archief." |
| 0:55 | Tik op **Lees meer** en veeg door de foto's; tik op **Sluiten** | "Bij Lees meer staat de hele tekst en alle archieffoto's, met catalogusnummer en fotograaf." |
| 1:15 | Sleep in de film naar rechts, daarna naar links | "Je kunt spoelen door in de film te slepen, te scrollen of met de schuifbalk." |
| 1:30 | Sleep de gouden lijst naar rechts en maak hem groter met de hoekgreep | "De film kun je verplaatsen en groter maken. Het kaartje schuift dan naar de andere kant." |
| 1:45 | Tik op het punt in de film | "In de film zelf zitten klikbare punten bij elke plek." |
| 1:55 | Tik op **NL \| EN**, daarna terug | "De app is tweetalig." |
| 2:05 | Tik op **Speurtocht**, beantwoord één vraag | "Voor kinderen is er een speurtocht." |
| 2:20 | Laat de muis even los (of vertel erover) | "Als niemand het scherm aanraakt, start na 90 seconden de attract-modus en begint de volgende bezoeker opnieuw." |
| 2:30 | Ga naar het CMS-tabblad, open **Hotspots** → **De Vismarkt** | "Medewerkers beheren alles in het CMS, zonder technische kennis." |
| 2:45 | Verander de korte tekst, tik op **Opslaan** | "Ik pas de korte tekst aan en sla op." |
| 2:55 | Ga naar de app, herlaad (F5), tik op **6** | "In de app staat de nieuwe tekst meteen." |
| 3:10 | CMS: laat de kaart en het filmvoorbeeld bij een plek zien; tik op de kaart | "Een plek kies je door op de kaart te tikken. De filmtijd en het punt in de film stel je in door de film te pauzeren en te tikken." |
| 3:30 | CMS: **Instellingen** → kaartachtergrond | "Je kunt ook een eigen historische kaart als achtergrond gebruiken." |
| 3:45 | CMS: **Mijn account** (2FA) | "Het CMS is beveiligd, met tweestapsverificatie en 58 geteste aanvallen." |
| 3:55 | Terug naar de app | "Dat is Ontmoet de Oudegracht. Bedankt voor het kijken." |

## Na het opnemen

1. Knip het begin en eind bij in Clipchamp en exporteer als MP4 (1080p).
2. Upload naar YouTube als **niet vermeld** (of naar OneDrive/Google Drive met "iedereen met de link").
3. Zet de link bovenaan dit bestand en in de README, en commit.
4. Zet de video ook op je laptop voor de presentatie, voor als de live demo of het internet uitvalt.
5. Zet daarna de tekst van De Vismarkt terug (of importeer `seed.sql` opnieuw).
