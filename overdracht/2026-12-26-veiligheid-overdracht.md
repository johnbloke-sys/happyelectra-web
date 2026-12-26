# Overdracht veiligheid Alles-Koker, 26-12-2026

Sessie: Claude (veiligheidsregelaar). Deze sessie schrijft niet in de HTML, JS of kennis/.
Deze tak (`overdracht/veiligheid-26-12`) is alleen voor overdracht: niet samenvoegen met `live`.
Google Sheets: "3 (3)" en "Kennis van Ama en Kofi". Deze repo is openbaar: geen sleutels of ids hier.

## Besluiten van John (26-12-2026)
1. 2,5 mm² past in C13/C14 (praktijkervaring John, later bevestigen). Premium: 2,5 mm² naar het eerste paneel, 1,5 mm² naar het tweede, snoer van 0,5 m.
2. Automaat en aardlekschakelaar alleen in de centrale kast, niet per apparaat.
3. Hitteschakelaar en keramische zekering (T 6,3 A H) in het bedieningspaneel.
4. Elk paneel heeft een tijdklok van 0 tot 60 minuten, ook Start. EUR 7 per stuk (AliExpress, opgave John; niet door AI nagekeken). Past in de doos van 1.200 ml (John).
5. Snoer naar binnen zit in de huur. Aarde: donoren schieten voor als de groeipot leeg is.
6. Volle pan olie is volgens Johns praktijkervaring geen probleem; bakken mag.
7. Materialen nooit verwijderen: altijd optie 2 of 3 (reserve). Nooit regels overschrijven of verwijderen.

## Wat er veranderd is
### 3 (3), tabblad 02.03 BOM Kookapparaten
- Nieuwe regels: KE6 hitteschakelaar, KE7 zekering, KP14 snoer paneel 1 naar 2 (nog geen prijs), KP15 en KP16 (2e hitteschakelaar en zekering), KG4 16 A automaat (reserve bij C19/C20), KE8 en KP17 tijdklok.
- KE8 en KP17: prijs eerst EUR 2,50 (schatting), nu EUR 7. Lage en hoge prijs nog onbekend.
- KP9 en KP10 (C20/C19) en KR5: van "Vervalt" naar optie 2 of 3.
- F3 (totaal Start): formule =SUMIF(B5:B60,"Optie 1 (Instap 1 regelaar)",I5:I60). Verloop: 18,09 > 20,84 > 23,34 > **27,84 EUR** (361,92 GH cedi).
- Opmerkingen aangepast bij KP1, KP2, KP11, KP13, KG1, KG2, KG3.

### 3 (3), tabblad 02.01 BOM
- 75 cellen in kolom B: "Vervalt (...)" werd "Optie 2 (reserve...)" of "Optie 3 (reserve...)". Alleen kolom B.

### 3 (3), tabblad 06.22 Veiligheid Opus
- 7 regels toegevoegd bovenaan: besluiten John 26-12.

### Kennis van Ama en Kofi
- Tab Koken: o.a. rijen 6, 7, 8 (ook H8), 52, 78, 100. Tab Elektriciens: rijen 5, 7, 17.

## Nog te doen door de sessie die de site bouwt
- Prijslijst: de timer staat alleen bij Premium (index.html, "Twee rijstkokers tegelijk en een timer"; kennis/nl.txt). Start heeft ook een timer.
- Kosten: timer EUR 7 per paneel. Controleer Rekenhart en de kostenopbouw van Alles-Koker Start en Premium (index.html, regel met nl:"Alles-Koker Start", k:{...}).
- De site noemt bij thuis koken nog een aardlekschakelaar in de eigen Alles-Koker; besluit: alleen centraal.
- kraam/index.html zegt nog dat bakken op eigen vuur blijft (volgens een eerdere controle; opnieuw nakijken).

## Niet nagekeken
- 2,5 mm² in C13/C14 (ervaring John).
- Prijs tijdklok in een winkel.
- Ander tabblad 06.25 (andere AI, Carbon) en 04.27 noemen nog C19; 04.27 ook "aardlek per apparaat volgens regels".
- 02.27 BOM Kookkast (andere sessie): KK06, KK07, KK11 staan ook in 02.03 (KE5, KG1, KG2): niet dubbel tellen.
