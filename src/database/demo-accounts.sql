-- ALLEEN LOKAAL / VOOR DE DEMO. Niet importeren op een echte server: deze wachtwoorden staan openbaar in de README
-- en op GitHub; wie als eerste inlogt, kiest het nieuwe wachtwoord. Op een server: php tools/maak-beheerder.php
USE oudegracht;

-- Demo-accounts. Wachtwoorden: admin = Oudegracht-admin1, redacteur = Oudegracht-redactie1.
-- must_change_pw = 1: bij de eerste login moet een eigen wachtwoord worden gekozen.
INSERT INTO users (name, email, password_hash, role, must_change_pw) VALUES
('Beheerder', 'admin@hua.local', '$2y$12$YpIOjjV8F/uJ29VLMsH4cOwrVCTFB.m/ICx7o63bCA27nNHpJCBkq', 'admin', 1),
('Redacteur', 'redacteur@hua.local', '$2y$12$K5mBvGBBD9.EoBaEvwLcKe4KbQoD1OTwZX78Kz7UQWZh2BsVAXmza', 'editor', 1);
