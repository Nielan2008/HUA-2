-- Content uit "Bronmateriaal_en_info.pdf" van Het Utrechts Archief. Filmtijden en filmpunten zijn een schatting tot de echte film er is; aan te passen in het CMS.
USE oudegracht;

-- Demo-accounts. Wachtwoorden: admin = Oudegracht-admin1, redacteur = Oudegracht-redactie1.
-- must_change_pw = 1: bij de eerste login moet een eigen wachtwoord worden gekozen.
INSERT INTO users (name, email, password_hash, role, must_change_pw) VALUES
('Beheerder', 'admin@hua.local', '$2y$12$YpIOjjV8F/uJ29VLMsH4cOwrVCTFB.m/ICx7o63bCA27nNHpJCBkq', 'admin', 1),
('Redacteur', 'redacteur@hua.local', '$2y$12$K5mBvGBBD9.EoBaEvwLcKe4KbQoD1OTwZX78Kz7UQWZh2BsVAXmza', 'editor', 1);

INSERT INTO settings (`key`, lang, value) VALUES
('video_file', '', 'film-1929.mp4'),
('idle_timeout', '', '90'),
('intro_title', 'nl', 'Vaar mee over de Oudegracht van 1929'),
('intro_title', 'en', 'Sail along the Oudegracht in 1929'),
('intro_text', 'nl', 'In 1929 filmde iemand vanaf een boot de Oudegracht, van net voor de Gaardbrug tot het stadhuis bij de Stadhuisbrug. De kaart laat zien waar de boot is. Tik op een punt op de kaart of in de strook onderin om erheen te varen.'),
('intro_text', 'en', 'In 1929 someone filmed the Oudegracht from a boat, from just before the Gaardbrug to the city hall at the Stadhuisbrug. The map shows where the boat is. Tap a point on the map or in the strip below to sail there.'),
('colofon_text', 'nl', 'Ontmoet de Oudegracht is gemaakt voor de tentoonstelling van Het Utrechts Archief (maart 2027), ter ere van 900 jaar Oudegracht. Film en foto''s: collectie Het Utrechts Archief. Kaart: © OpenStreetMap-bijdragers. Ontwerp en bouw: Snelle Boot.'),
('colofon_text', 'en', 'Meet the Oudegracht was made for the exhibition at Het Utrechts Archief (March 2027), celebrating 900 years of the Oudegracht. Film and photos: collection Het Utrechts Archief. Map: © OpenStreetMap contributors. Design and development: Snelle Boot.');

-- Route van net voor de Gaardbrug naar de Stadhuisbrug (bruggen als ijkpunten, coördinaten uit OpenStreetMap).
INSERT INTO route_points (video_time, lat, lng) VALUES
(0, 52.088850, 5.121400),
(5, 52.089200, 5.121170),
(100, 52.090400, 5.120380),
(150, 52.091000, 5.120020),
(185, 52.091550, 5.119700),
(200, 52.091620, 5.119620);

-- Nummering zoals in het bronmateriaal: bruggen 1, 2, 3, 5; tussenliggende plekken 1a, 1b, ...
INSERT INTO hotspots (id, slug, lat, lng, video_time, sort_order, sound_file, video_x, video_y) VALUES
(1, 'gaardbrug', 52.089200, 5.121170, 5, 1, NULL, 50, 30),
(2, 'werven', 52.089450, 5.121000, 25, 2, 'water.mp3', 22, 70),
(3, 'postillon', 52.089700, 5.120840, 45, 3, NULL, 75, 40),
(4, 'lijnmarkt', 52.090020, 5.120630, 70, 4, NULL, 25, 45),
(5, 'maartensbrug', 52.090400, 5.120380, 100, 5, NULL, 50, 35),
(6, 'vismarkt', 52.090700, 5.120200, 125, 6, NULL, 70, 50),
(7, 'kalisbrug', 52.091000, 5.120020, 150, 7, NULL, 45, 40),
(8, 'stadhuisbrug', 52.091550, 5.119700, 185, 8, NULL, 55, 30);

INSERT INTO hotspot_translations (hotspot_id, lang, title, summary, body, source_ref) VALUES
(1, 'nl', 'De Gaardbrug', 'Hier begint de vaartocht. De brug is genoemd naar de vroegere tuin van de bisschop: de ''gaard''.', 'De Gaardbrug is een van de bruggen over de Utrechtse Oudegracht en ontleent haar naam aan de vroegere bisschoppelijke tuin, die ook wel de ‘gaard’ werd genoemd. Vanaf de brug is er zicht op de Oudegracht en de Domtoren, dit maakt het een populaire plek om foto’s te maken.', 'Het Utrechts Archief'),
(1, 'en', 'The Gaardbrug', 'The trip starts here. The bridge is named after the bishop''s former garden: the ''gaard''.', 'The Gaardbrug is one of the bridges over the Oudegracht in Utrecht. It takes its name from the former garden of the bishop, which was also called the ‘gaard’. From the bridge you can see the Oudegracht and the Dom Tower, which makes it a popular spot for taking photos.', 'Het Utrechts Archief'),
(2, 'nl', 'De middeleeuwse werven', 'Een hoge straat en een lage werf aan het water, met kelders voor de handel.', 'Langs de gracht zie je de bijzondere combinatie van een hoger gelegen straat en een lager gelegen werf aan het water. Handelaren gebruikten de werfkelders om goederen op te slaan en rechtstreeks vanaf schepen aan te voeren. Zo groeide de Oudegracht uit tot een belangrijke handelsroute door de stad.', 'Het Utrechts Archief'),
(2, 'en', 'The medieval wharves', 'A high street and a low wharf by the water, with cellars for trade.', 'Along the canal you see a special combination: a street at a higher level and a wharf lower down by the water. Traders used the wharf cellars to store goods and to unload them straight from the boats. This is how the Oudegracht grew into an important trade route through the city.', 'Het Utrechts Archief'),
(3, 'nl', 'Café De Postillon', 'Het café op de hoek bij de Gaardbrug.', 'Bij de Gaardbrug, op de hoek van de Lijnmarkt, staat het pand van café De Postillon. In het archief zitten foto''s van de voorgevel.', 'Het Utrechts Archief, beeldbank'),
(3, 'en', 'Café De Postillon', 'The café on the corner by the Gaardbrug.', 'By the Gaardbrug, on the corner of the Lijnmarkt, stands the building of café De Postillon. The archive holds photos of its front.', 'Het Utrechts Archief, image bank'),
(4, 'nl', 'Lijnmarkt en Lichte Gaard', 'Links de Lijnmarkt, rechts de Lichte Gaard. Verderop ligt de Maartensbrug.', 'Aan de ene kant van de gracht liggen de achtergevels van de huizen aan de Lijnmarkt, aan de andere kant de Lichte Gaard. Vanaf hier zie je de Maartensbrug al liggen.', 'Het Utrechts Archief, beeldbank'),
(4, 'en', 'Lijnmarkt and Lichte Gaard', 'The Lijnmarkt on the left, the Lichte Gaard on the right. The Maartensbrug is ahead.', 'On one side of the canal are the backs of the houses on the Lijnmarkt, on the other side the Lichte Gaard. From here you can already see the Maartensbrug.', 'Het Utrechts Archief, image bank'),
(5, 'nl', 'De Maartensbrug', 'De oudste brug over de Oudegracht. De eerste stenen brug is uit 1404.', 'De Maartensbrug is de oudste brug over de Utrechtse Oudegracht. De brug werd oorspronkelijk de Borchbrug genoemd, omdat hij toegang gaf tot de bisschoppelijke burcht op de plek van het huidige Domplein. De eerste stenen brug werd in 1404 gebouwd en in 1906 verbreed om ruimte te maken voor het toenemende verkeer en de paardentram. De huidige naam verwijst naar Sint-Maarten, de beschermheilige van Utrecht.', 'Het Utrechts Archief'),
(5, 'en', 'The Maartensbrug', 'The oldest bridge over the Oudegracht. The first stone bridge dates from 1404.', 'The Maartensbrug is the oldest bridge over the Oudegracht in Utrecht. It was first called the Borchbrug, because it led to the bishop''s castle where the Domplein is today. The first stone bridge was built in 1404 and widened in 1906 to make room for more traffic and the horse-drawn tram. Its current name refers to Saint Martin, the patron saint of Utrecht.', 'Het Utrechts Archief'),
(6, 'nl', 'De Vismarkt', 'De oudste markt van Utrecht. Al eeuwenlang wordt hier vis verhandeld.', 'De Vismarkt is de oudste markt van Utrecht. Al eeuwenlang wordt op het gedeelte van de Oudegracht tussen de Stadhuisbrug en de Maartensbrug vis verhandeld. Dit deel van de gracht ontleent zijn naam dan ook aan de markt.', 'Het Utrechts Archief'),
(6, 'en', 'The Vismarkt', 'The oldest market in Utrecht. Fish has been traded here for centuries.', 'The Vismarkt (fish market) is the oldest market in Utrecht. For centuries, fish has been traded on the part of the Oudegracht between the Stadhuisbrug and the Maartensbrug. That is why this part of the canal is named after the market.', 'Het Utrechts Archief'),
(7, 'nl', 'De Kalisbrug', 'Ook wel Visbrug: hier werd de vis verkocht, vers uit viskaren in de gracht.', 'De Kalisbrug, ook wel Visbrug genoemd, vormde een belangrijk onderdeel van de Vismarkt en diende als visafslag. Wanneer er voldoende vis was aangevoerd, kondigde de stadsomroeper de verkoop aan. De vis werd vers gehouden in viskaren die in de gracht hingen en verkocht vanaf visbanken op de brug. De traditionele vismarkt verdween aan het begin van de 20e eeuw, maar in de winkels aan de Vismarkt bleven nog lange tijd visverkopers actief. De laatste traditionele viswinkel sloot in 1970.', 'Het Utrechts Archief'),
(7, 'en', 'The Kalisbrug', 'Also called the Fish Bridge: fish was sold here, kept fresh in baskets in the canal.', 'The Kalisbrug, also called the Visbrug (fish bridge), was an important part of the fish market and served as the fish auction. When enough fish had arrived, the town crier announced the sale. The fish was kept fresh in fish baskets hanging in the canal and sold from fish stalls on the bridge. The traditional fish market disappeared at the start of the 20th century, but fishmongers kept working in the shops on the Vismarkt for a long time. The last traditional fish shop closed in 1970.', 'Het Utrechts Archief'),
(8, 'nl', 'De Stadhuisbrug en het stadhuis', 'Het einde van de film. Hier zetelt het stadsbestuur al sinds de 14e eeuw.', 'De Stadhuisbrug dankt haar naam aan het Utrechtse stadhuis dat direct aan de brug ligt. Op deze plek zetelde het stadsbestuur al vanaf de 14e eeuw. De brug ontstond in de 16e eeuw, toen twee bestaande bruggen, de Broodbrug en de Huidenbrug, met elkaar werden verbonden en overkluisd. Het plein dat hierdoor ontstond, werd gebruikt voor openbare afkondigingen van besluiten van het stadsbestuur en kreeg later de naam Stadhuisbrug.', 'Het Utrechts Archief'),
(8, 'en', 'The Stadhuisbrug and the city hall', 'The end of the film. The city council has met here since the 14th century.', 'The Stadhuisbrug is named after the Utrecht city hall, which stands right by the bridge. The city council has met at this spot since the 14th century. The bridge was made in the 16th century, when two existing bridges, the Broodbrug and the Huidenbrug, were joined and covered over. The square this created was used to announce the decisions of the city council in public, and was later named the Stadhuisbrug.', 'Het Utrechts Archief');

-- Archieffoto's uit het bronmateriaal (links naar hetutrechtsarchief.nl/beeld/...), verkleind tot max. 1280 px.
INSERT INTO hotspot_media (hotspot_id, type, file, alt_nl, alt_en, credit, sort_order) VALUES
(1, 'source', 'archief-gaardbrug-e154e77c.jpg', 'Gezicht op de Oudegracht te Utrecht, vanaf de Gaardbrug, met links de achtergevels van de panden aan de Lijnmarkt en rechts de Donkere Gaard.', 'View of the Oudegracht from the Gaardbrug, with the backs of the houses on the Lijnmarkt on the left.', 'Het Utrechts Archief, cat.nr. 903109', 0),
(1, 'source', 'archief-gaardbrug-0b35692a.jpg', 'Afbeelding van een doorkijk onder de boog van de Gaardbrug over de Oudegracht te Utrecht met op de achtergrond de Maartensbrug en rechts de Donkere Gaard.', 'View under the arch of the Gaardbrug, with the Maartensbrug in the distance.', 'Het Utrechts Archief, cat.nr. 22122 · Stevens, C.', 1),
(2, 'source', 'archief-werven-17304feb.jpg', 'Gezicht op de werfkelder ter hoogte van het pand Oudegracht 190 te Utrecht, met links een gedeelte van de Gaardbrug.', 'The wharf cellar at Oudegracht 190, with part of the Gaardbrug on the left.', 'Het Utrechts Archief, cat.nr. 67316 · Gemeentearchief Utrecht', 0),
(3, 'source', 'archief-postillon-ff48325f.jpg', 'Gezicht op de voorgevel van het pand Lijnmarkt 50 (Café de Postillon) bij de Gaardbrug te Utrecht.', 'The front of Lijnmarkt 50 (Café De Postillon) near the Gaardbrug.', 'Het Utrechts Archief, cat.nr. 906087 · Goosen, D.C.', 0),
(4, 'source', 'archief-lijnmarkt-b92a1873.jpg', 'Gezicht op de Oudegracht te Utrecht, vanaf de Gaardbrug, met links de achterzijdes van de huizen aan de Lijnmarkt, rechts de Donkere Gaard en op de achtergrond de Maartensbrug.', 'View of the Oudegracht from the Gaardbrug, with the Maartensbrug in the distance.', 'Het Utrechts Archief, cat.nr. 852287 · Euro Color Cards', 0),
(4, 'source', 'archief-lijnmarkt-74208d55.jpg', 'Gezicht op de Oudegracht te Utrecht met op de achtergrond de Maartensbrug; links de achtergevels van enkele huizen aan de Lijnmarkt; rechts de achtergevels van de huizen Donkere Gaard 1-13.', 'The Oudegracht with the Maartensbrug in the distance and houses on the Lijnmarkt.', 'Het Utrechts Archief, cat.nr. 1587', 1),
(4, 'source', 'archief-lijnmarkt-fcc5d27d.jpg', 'Afbeelding van grote ijspegels aan de afvoeren naar de Oudegracht, onder de Lichte Gaard te Utrecht, vanaf de Maartensbrug.', 'Large icicles on the drains under the Lichte Gaard, seen from the Maartensbrug.', 'Het Utrechts Archief, cat.nr. 905747 · Goosen, D.C.', 2),
(4, 'source', 'archief-lijnmarkt-91458518.jpg', 'Gezicht over de Oudegracht te Utrecht met rechts de Lichte Gaard, in het midden de Maartensbrug en links de achtergevels van enkele huizen aan de Lijnmarkt.', 'The Oudegracht with the Lichte Gaard on the right and the Maartensbrug in the middle.', 'Het Utrechts Archief, cat.nr. 835793 · Fotodienst GAU', 3),
(4, 'source', 'archief-lijnmarkt-e7b5ae82.jpg', 'Gezicht op de voorgevels van de panden Lichte Gaard 8-lager te Utrecht met op de achtergrond de Maartensbrug over de Oudegracht en de Vismarkt.', 'Houses on the Lichte Gaard with the Maartensbrug and the Vismarkt behind them.', 'Het Utrechts Archief, cat.nr. 22275 · Kruythof, H.', 4),
(5, 'source', 'archief-maartensbrug-c744769e.jpg', 'Gezicht op de Maartensbrug over de Oudegracht te Utrecht vanaf de Gaardbrug; op de achtergrond het Stadhuis.', 'The Maartensbrug seen from the Gaardbrug, with the city hall in the distance.', 'Het Utrechts Archief, cat.nr. 822378 · Fotodienst GAU', 0),
(5, 'source', 'archief-maartensbrug-62665b8e.jpg', 'Gezicht op de Maartensbrug over de Oudegracht te Utrecht, vanaf de werf onder de Lichte Gaard; op de achtergrond de achtergevels van enkele panden aan de Choorstraat.', 'The Maartensbrug seen from the wharf under the Lichte Gaard.', 'Het Utrechts Archief, cat.nr. 822375 · Fotodienst GAU', 1),
(5, 'source', 'archief-maartensbrug-b2bd88e3.jpg', 'Afbeelding van een schuit met kratten in de Oudegracht te Utrecht, ter hoogte van de Maartensbrug.', 'A barge loaded with crates in the Oudegracht near the Maartensbrug.', 'Het Utrechts Archief, cat.nr. 406922 · Budde, S.', 2),
(5, 'source', 'archief-maartensbrug-9196b3e9.jpg', 'Gezicht op de Vismarkt te Utrecht aan het begin van de avond, vanaf de Maartensbrug.', 'The Vismarkt in the early evening, seen from the Maartensbrug.', 'Het Utrechts Archief, cat.nr. 843972 · Fotodienst HUA', 3),
(5, 'source', 'archief-maartensbrug-40b5cb65.jpg', 'Afbeelding van een rondvaartboot in de Oudegracht te Utrecht, gezien vanaf de Maartensbrug, met links de Zoutmarkt, in het midden de Kalisbrug en rechts de Vismarkt.', 'A canal tour boat seen from the Maartensbrug, with the Kalisbrug in the middle.', 'Het Utrechts Archief, cat.nr. 914725', 4),
(6, 'source', 'archief-vismarkt-72dd2dcb.jpg', 'Afbeelding van de restauratie van de kelder aan de Zoutmarkt achter het pand Choorstraat 42 te Utrecht. Links een gedeelte van de Maartensbrug over de Oudegracht.', 'Restoration of the cellar on the Zoutmarkt behind Choorstraat 42.', 'Het Utrechts Archief, cat.nr. 816418 · Werf, F.F. van der', 0),
(7, 'source', 'archief-kalisbrug-452c4ef2.jpg', 'Gezicht op de Oudegracht en de Vismarkt te Utrecht uit het zuiden, met de Kalisbrug met het visafslaghuisje en op de achtergrond de zijgevel van het stadhuis.', 'The Oudegracht and the Vismarkt with the Kalisbrug and its fish auction house.', 'Het Utrechts Archief, cat.nr. 603347 · Dijk, W.C. van (1826-1881)', 0),
(7, 'source', 'archief-kalisbrug-b92f162a.jpg', 'Afbeelding van het terras op de Kalisbrug te Utrecht, met op de achtergrond de panden aan de Vismarkt.', 'The terrace on the Kalisbrug with the houses on the Vismarkt behind it.', 'Het Utrechts Archief, cat.nr. 852310 · Euro Color Cards', 1),
(7, 'source', 'archief-kalisbrug-b92c390a.jpg', 'Gezicht op de Kalisbrug te Utrecht, met op de voorgrond een terras op de werf langs de Oudegracht, geheel links de huizen aan de Zoutmarkt en rechts de Vismarkt. Op de achtergrond het Stadhuis.', 'The Kalisbrug with a terrace on the wharf in front and the city hall behind it.', 'Het Utrechts Archief, cat.nr. 852298 · Euro Color Cards', 2),
(8, 'source', 'archief-stadhuisbrug-aa8056d4.jpg', 'Gezicht op de westzijde van de Stadhuisbrug over de Oudegracht te Utrecht, uit het zuidwesten.', 'The west side of the Stadhuisbrug over the Oudegracht.', 'Het Utrechts Archief, cat.nr. 83650 · Fotodienst GAU', 0),
(8, 'source', 'archief-stadhuisbrug-e368ffac.jpg', 'Gezicht op de werf langs de Oudegracht te Utrecht, tussen de Bezembrug (achtergrond) en Stadhuisbrug.', 'The wharf between the Bezembrug and the Stadhuisbrug.', 'Het Utrechts Archief, cat.nr. 119657 · Bakx, W.M.P.A. en M.L.', 1),
(8, 'source', 'archief-stadhuisbrug-db73d181.jpg', 'Gezicht op het terras aan de Oudegracht te Utrecht ter hoogte van de Stadhuisbrug.', 'The terrace by the Oudegracht at the Stadhuisbrug.', 'Het Utrechts Archief, cat.nr. 856849 · Vermeulen, J.M.', 2),
(8, 'source', 'archief-stadhuisbrug-b92bb223.jpg', 'Gezicht op de Oudegracht te Utrecht, vanaf de Stadhuisbrug, met het gebouw van de bank Vlaer en Kol (Oudegracht 158) en links de bioscopen Camera en Studio.', 'The Oudegracht seen from the Stadhuisbrug, with the Vlaer en Kol bank building.', 'Het Utrechts Archief, cat.nr. 852288 · Euro Color Cards', 3);

INSERT INTO quiz_items (id, hotspot_id, type, correct_answer) VALUES
(1, 2, 'choice', 0),
(2, 5, 'choice', 1),
(3, 7, 'find', 0),
(4, 8, 'choice', 2);

INSERT INTO quiz_item_translations (quiz_item_id, lang, question, options_json, feedback) VALUES
(1, 'nl', 'Waarvoor gebruikten handelaren de werfkelders?', '["Om goederen op te slaan","Om in te zwemmen","Als stal voor paarden"]', 'Goed! De goederen gingen zo van het schip de kelder in.'),
(1, 'en', 'What did traders use the wharf cellars for?', '["Storing goods","Swimming","Stabling horses"]', 'Right! The goods went straight from the boat into the cellar.'),
(2, 'nl', 'Welke brug is de oudste brug over de Oudegracht?', '["De Gaardbrug","De Maartensbrug","De Stadhuisbrug"]', 'Ja! De eerste stenen Maartensbrug is uit 1404.'),
(2, 'en', 'Which bridge is the oldest over the Oudegracht?', '["The Gaardbrug","The Maartensbrug","The Stadhuisbrug"]', 'Yes! The first stone Maartensbrug dates from 1404.'),
(3, 'nl', 'Zie jij de brug waar vroeger vis werd verkocht? Tik op Gevonden!', '[]', 'Knap gezien! Dat is de Kalisbrug, ook wel Visbrug.'),
(3, 'en', 'Can you spot the bridge where fish used to be sold? Tap Found it!', '[]', 'Well spotted! That is the Kalisbrug, also called the Fish Bridge.'),
(4, 'nl', 'Sinds wanneer zit het stadsbestuur bij de Stadhuisbrug?', '["Sinds 1929","Sinds de 19e eeuw","Sinds de 14e eeuw"]', 'Klopt, al sinds de 14e eeuw!'),
(4, 'en', 'Since when has the city council been at the Stadhuisbrug?', '["Since 1929","Since the 19th century","Since the 14th century"]', 'Correct, since the 14th century!');
