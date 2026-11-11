# Ontmoet de Oudegracht

Interactieve webapplicatie + CMS voor de tentoonstelling *Ontmoet de Oudegracht* (maart 2027) van Het Utrechts Archief, rond de filmopname uit 1929 van de Oudegracht (Gaardbrug → Bezembrug).

**Team:** _teamnaam volgt_ · solo, 3e jaars Webdevelopment
**Oplevering:** maandag 7 december 2026, 10:00, Het Utrechts Archief

## Structuur

```
docs/          debriefing, technisch ontwerp, plan van aanpak, offerte, testrapport, logboek
src/public/    webapplicatie voor het digibord (HTML/CSS/JS)
src/admin/     CMS voor medewerkers (PHP/MySQL)
```

## Techniek

- HTML, CSS, vanilla JavaScript
- Leaflet + OpenStreetMap voor de meelopende kaart
- PHP 8 + MySQL (XAMPP/Laragon) voor CMS en API
- WCAG 2.1 AA, touch-first (geen hover), geschikt voor digibord

## Lokaal draaien

1. Installeer XAMPP of Laragon en zet Apache + MySQL aan.
2. Wijs de document root naar `src/` (of kopieer/symlink `src` naar `htdocs/oudegracht`).
3. Database-setup en inlog volgen zodra het CMS staat.

## Documenten

- [Debriefing](docs/debriefing.md)
- [Technisch ontwerp](docs/technisch-ontwerp.md)
- [Plan van aanpak](docs/plan-van-aanpak.md)
- [Offerte](docs/offerte.md)
- [Planning](docs/planning.md)
