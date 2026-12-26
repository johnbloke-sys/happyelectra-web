# Overdracht: regionale talen (26-12-2026)

Van de sessie "talen". Deze tak is alleen een overdracht. Er staat geen code in.

## Nu live zetten
Niets. Voeg deze tak niet samen met `live`.

## Wat al op de site staat (sinds versie 0.359)
- `taaltickets.js`: 8 taaltickets, alleen zichtbaar bij Dakar en Kigali.
- Regel voor `taaltickets.js` in `index.html`, vergoedingen in `DCSTAD`, Franse zinnen in `tr_fr.js`.

## Wat alleen in de werkmap staat (niet op de site)
- 04.32 Regionale talen: welke talen, met bronnen.
- 04.33 Woordenlijst talen: 40 woorden in Kinyarwanda, Luganda, Pidgin en Wolof. Concept van AI, door niemand nagekeken.
- 03.22 Tickets talen: tickets, berichten om mensen te vinden, uitleg, besluiten van 26-12.
- 00.06 Kennisbank: korte samenvatting van 26-12.

## Later, pas na "start talen" van de opdrachtgever
1. De 20 Franse zinnen voor Wolof (`FR20` in `taaltickets.js`) gelijk maken aan het startscherm van dat moment. Zinnen 3, 4, 8, 9 en 19 kloppen nu zeker niet meer, zin 6 waarschijnlijk ook niet. Daarna ook 03.22 bijwerken.
2. Berichten versturen (dat doet de opdrachtgever zelf).
3. Woorden laten nakijken, daarna pas 150 zinnen.

## Open punt: vergoedingsregel van 26-12
De tickets zijn op 24-12 berekend als minuten x uurtarief (technicus) x stadsfactor uit `DCSTAD` (Dakar 43,33, Kigali 60).
De nieuwe regel staat alleen een factor platteland-stad toe, kijkt naar het minimumloon en wil kleine tickets bundelen tot ongeveer een halve dag.
Dit is nog niet getoetst of aangepast. Eerst voorleggen aan de opdrachtgever.

## Klein, niet nodig
`taaltickets.js` staat niet in `CORE_ASSETS` van `sw.js`. Het wordt wel bewaard zodra het online is geladen.

## Samenhang met een ander voorstel
Tak `voorstel/26-12-teksten-en-vergoeding` (bestand `voorstellen/26-12-voor-de-live-sessie.md`) heeft de nieuwe vergoedingsregel al uitgewerkt, ook voor talen: o.a. de twee grootste Kigali-tickets samenvoegen en een uurtarief per beroepsgroep. Volg bij bedragen dat voorstel en de keuzes van de opdrachtgever, niet de berekening van 24-12.
