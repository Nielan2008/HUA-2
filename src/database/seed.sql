-- Voorbeeldcontent tot het bronmateriaal van HUA er is. Teksten en coördinaten zijn indicatief.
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
('intro_text', 'nl', 'In 1929 filmde iemand vanaf een boot de Oudegracht, van de Gaardbrug tot de Bezembrug. De kaart laat zien waar de boot is. Tik op een punt op de kaart of in de strook onderin om erheen te varen.'),
('intro_text', 'en', 'In 1929 someone filmed the Oudegracht from a boat, from the Gaardbrug to the Bezembrug. The map shows where the boat is. Tap a point on the map or in the strip below to sail there.'),
('colofon_text', 'nl', 'Ontmoet de Oudegracht is gemaakt voor de tentoonstelling van Het Utrechts Archief (maart 2027), ter ere van 900 jaar Oudegracht. Film: collectie Het Utrechts Archief, 1929. Kaart: © OpenStreetMap-bijdragers. Ontwerp en bouw: Snelle Boot.'),
('colofon_text', 'en', 'Meet the Oudegracht was made for the exhibition at Het Utrechts Archief (March 2027), celebrating 900 years of the Oudegracht. Film: collection Het Utrechts Archief, 1929. Map: © OpenStreetMap contributors. Design and development: Snelle Boot.');

INSERT INTO route_points (video_time, lat, lng) VALUES
(0, 52.096120, 5.115420),
(30, 52.095010, 5.116380),
(60, 52.093760, 5.117450),
(90, 52.092540, 5.118560),
(115, 52.091520, 5.119310),
(140, 52.090380, 5.120240),
(170, 52.087400, 5.122480),
(200, 52.084100, 5.124900);

INSERT INTO hotspots (id, slug, lat, lng, video_time, sort_order, sound_file, video_x, video_y) VALUES
(1, 'gaardbrug', 52.096120, 5.115420, 5, 1, NULL, 30, 40),
(2, 'werven', 52.094380, 5.116910, 45, 2, 'water.mp3', 22, 70),
(3, 'bakkerbrug', 52.092540, 5.118560, 90, 3, NULL, 68, 55),
(4, 'stadhuisbrug', 52.091520, 5.119310, 115, 4, NULL, 55, 35),
(5, 'domtoren', 52.089600, 5.120900, 150, 5, NULL, 62, 18),
(6, 'bezembrug', 52.084100, 5.124900, 195, 6, NULL, 40, 60);

INSERT INTO hotspot_translations (hotspot_id, lang, title, summary, body, source_ref) VALUES
(1, 'nl', 'Gaardbrug', 'Hier begint de vaartocht. De boot vaart vanaf de noordkant de stad in.', 'De Gaardbrug ligt aan het noordelijke begin van de Oudegracht. Vanaf hier voeren schippers met hun lading de stad in, op weg naar de werven en de markten.', 'Voorbeeldtekst, bron volgt'),
(1, 'en', 'Gaardbrug', 'The trip starts here. The boat enters the city from the north.', 'The Gaardbrug lies at the northern start of the Oudegracht. From here boatmen brought their cargo into the city, heading for the wharves and markets.', 'Sample text, source to follow'),
(2, 'nl', 'De werven', 'Lage kades langs het water, met kelders onder de straat.', 'Utrecht heeft iets bijzonders: werven. Dat zijn lage kades vlak boven het water. Onder de straat liggen werfkelders. Daar sloegen handelaren hun goederen op, die ze zo uit de boot konden tillen.', 'Voorbeeldtekst, bron volgt'),
(2, 'en', 'The wharves', 'Low quays by the water, with cellars under the street.', 'Utrecht has something special: wharves. These are low quays just above the water. Under the street are wharf cellars. Traders stored their goods there, lifted straight out of the boat.', 'Sample text, source to follow'),
(3, 'nl', 'Bakkerbrug en Vismarkt', 'Al eeuwenlang wordt hier vis verkocht.', 'Naast de Bakkerbrug ligt de Vismarkt. Vissers en handelaren verkochten hier hun vis, die per boot werd aangevoerd. In 1929 was het hier druk met kramen en kopers.', 'Voorbeeldtekst, bron volgt'),
(3, 'en', 'Bakkerbrug and Fish Market', 'Fish has been sold here for centuries.', 'Next to the Bakkerbrug is the Vismarkt. Fishermen and traders sold fish here that arrived by boat. In 1929 it was busy with stalls and buyers.', 'Sample text, source to follow'),
(4, 'nl', 'Stadhuisbrug', 'De breedste brug, bij het stadhuis. Hier kwamen mensen samen.', 'De Stadhuisbrug is zo breed dat het bijna een plein is. Naast de brug staat het stadhuis. Hier werd markt gehouden en kwamen mensen elkaar tegen.', 'Voorbeeldtekst, bron volgt'),
(4, 'en', 'Stadhuisbrug', 'The widest bridge, by the city hall. People met here.', 'The Stadhuisbrug is so wide it is almost a square. Next to it stands the city hall. Markets were held here and people met each other.', 'Sample text, source to follow'),
(5, 'nl', 'Zicht op de Dom', 'Tussen de huizen zie je de Domtoren, de hoogste kerktoren van Nederland.', 'Vanaf het water zie je de Domtoren boven de daken uitsteken. Hij is ruim 112 meter hoog. Schippers gebruikten hem vroeger als herkenningspunt.', 'Voorbeeldtekst, bron volgt'),
(5, 'en', 'View of the Dom', 'Between the houses you can see the Dom Tower, the tallest church tower in the Netherlands.', 'From the water you can see the Dom Tower rising above the roofs. It is over 112 metres tall. Boatmen used it as a landmark.', 'Sample text, source to follow'),
(6, 'nl', 'Bezembrug', 'Het einde van de tocht aan de zuidkant van de gracht.', 'Bij de Bezembrug eindigt de filmopname. Verderop gaat de Oudegracht over in de Vaartsche Rijn, de vaarweg naar het zuiden.', 'Voorbeeldtekst, bron volgt'),
(6, 'en', 'Bezembrug', 'The end of the trip at the south side of the canal.', 'The film ends at the Bezembrug. Further on, the Oudegracht flows into the Vaartsche Rijn, the waterway to the south.', 'Sample text, source to follow');

INSERT INTO quiz_items (id, hotspot_id, type, correct_answer) VALUES
(1, 2, 'choice', 0),
(2, 3, 'find', 0),
(3, 5, 'choice', 1);

INSERT INTO quiz_item_translations (quiz_item_id, lang, question, options_json, feedback) VALUES
(1, 'nl', 'Waarvoor gebruikten mensen de werfkelders?', '["Om spullen op te slaan","Om in te zwemmen","Als stal voor paarden"]', 'Goed! In de kelders lagen de goederen uit de boten.'),
(1, 'en', 'What were the wharf cellars used for?', '["Storing goods","Swimming","Stabling horses"]', 'Right! The goods from the boats were kept in the cellars.'),
(2, 'nl', 'Zie jij een boot vol lading? Tik op Gevonden!', '[]', 'Knap gezien!'),
(2, 'en', 'Can you spot a boat full of cargo? Tap Found it!', '[]', 'Well spotted!'),
(3, 'nl', 'Hoe hoog is de Domtoren ongeveer?', '["50 meter","112 meter","300 meter"]', 'Ja, ruim 112 meter!'),
(3, 'en', 'About how tall is the Dom Tower?', '["50 metres","112 metres","300 metres"]', 'Yes, over 112 metres!');
