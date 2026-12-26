# Map interface (sessie schermen, 25-12-2026)

Tak `interface`. **Nog niet live en nog niet gekoppeld.** Deze tak voegt alleen nieuwe bestanden toe. Er is geen bestaand bestand veranderd.
Samenvoegen met `live` kan dus zonder botsing. Daarna verandert er op de site nog niets, tot iemand het koppelprogramma draait.

## Wat zit erin
- `profiel.js`: één profiel voor de hele site (hoeveel op één scherm, letters, licht). Ook de laptopindeling en donker op alle pagina's.
- `scherm.js`: drie standen (Rustig, Gewoon, Vol), de knop Meer en het paneel met instellingen.
- `oppad.js`: groot scherm voor de vragen op een binnenplaats of bij een naai-atelier.
- `hulp.js`: vaste hulp per vraag. Werkt zonder internet.
- `../wash/ak_start.php`: startcode voor Ama en Kofi. Staat nog uit (de naam van de bot is leeg in `oppad.js`).
- `koppel.py`: zet alles vast aan de site. Eerst controleren, dan pas doen.

## Koppelen (één sessie, als alle andere sessies klaar zijn)
1. Pak de nieuwste `live` en voeg deze tak toe.
2. `python3 interface/koppel.py` (alleen kijken). Staat er GESTOPT? Dan is er iets veranderd op de plek waar het programma zoekt. Eerst uitzoeken, niet met de hand forceren.
3. Doet tak `verhuur` ook mee? Draai dan eerst `python3 kraam/koppel.py --doe`. Daarna `python3 interface/koppel.py --doe`. Samen getest met versie 0.372. Twee keer draaien mag.
4. `python3 interface/test.py` (zie de uitleg bovenin dat bestand). Alles moet GOED zijn.
5. Versienummer en stempel Bijgewerkt aanpassen, zoals altijd.
6. Weer los: `python3 interface/koppel.py --los`.

Losse onderdelen uitzetten kan in `modules.js`: `standen` en `oppad`.

## Afspraken
- Nieuwe teksten zijn er in het Nederlands, Engels en Frans (akkoord John, 25-12-2026). In andere talen blijft het scherm zoals het was. Een taal erbij: teksten in `scherm.js`, `oppad.js` en `hulp.js`, en de taal in `TALEN` in `profiel.js`.
- Vragen, antwoorden, volgorde en bedragen blijven gelijk.
- Besluiten John 25-12-2026: de eerste keer 11 knoppen (stand Gewoon). Licht en Donker staan bij Rustig en Gewoon alleen bij Instellingen.
- Er gaat niets extra naar de server. De keuzes staan op het toestel: `he_profiel_v1`, `he_later_v1`, `he_zon_v1`.
