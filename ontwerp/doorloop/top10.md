# Eerste bezoek op 390 px · 0.434 · ae4fe79

Lokaal in Chromium, telkens zonder opgeslagen keuzes, in het Nederlands, Engels en Frans.
Tikken vanaf Start tot het eerste bruikbare keuzescherm. Scrollen en taalkeuze tellen niet mee.

| Bezoek | Route | Twijfel of obstakel |
|---|---|---|
| Wasvrouw in Kumasi | Afrika → Kumasi, 2 tot de waskeuze | Ik wil vandaag wassen. De knop vertelt nog niet dat de machine er nog niet is. |
| 20 jaar in Kitale | Betaalde taken → Kitale, 2 tot de uitleg | Ik kom bij onderzoek in de wijk. Ik moet verder zoeken naar een taak en bedrag. Nederlands vermeldt euro’s, Frans KSh. |
| Gever in Nederland | Nederland of elders, 1 tot de geefkeuze | Doneren en vrijwilligerswerk delen één knop. Kan ik ook alleen geld geven? |
| Bouwer in Dakar | Afrika → Dakar, 2 tot de beroepskeuze | Elektricien, monteur en bouwer delen een knop. Ik weet nog niet of er al werk is. |

Geen aanmelding of betaling uitgevoerd. De aantallen zijn ondergrenzen voor die einddoelen.

## Bewegend beeld

- Alle acht modelkeuzes reageerden en wisselden de bedieningsknoppen. Uitleg bij alle acht, uit elkaar bij wasmachine, pers en naai-hub.
- 3d.html 12225–12262 opent met 30 graden, vaste steunen en een dop. De tweede keuze toont bewust het eerdere idee.
- Gezocht op kantel, tilt, borgpen, locking pin, bascul, inclin en varianten van inama. De oude as en pen staan nog in de bron (6050, 8789, 8812, 12167). Het filter op 12232–42 verwijdert ze uit het vaste model.
- De vertaalde keuze staat direct op 12262, ook basculante en linaloinama. Alleen tr_es.js en tr_sw.js doorzoeken mist die tekst.
- wat-als/index.html 778–781, 2979–84 en 3130 laat het vat bij afvoer 58 graden kantelen en water uitgieten. Dat wijkt af van de vaste steun. Het hoofd in wat-als/teaser.html draait ook, maar dat is geen vat.
- Filmoverzicht in interface/medialijst.js 21–33. Start getest bij de vier versies van Wat doen wij?, De weg vinden, Door de wijk, De binnenplaats, Bij de kleermaker en beide leefstijlfilms. De twee festivalfilms geopend met geluidsknop en Overslaan.
- Geen extra kantelopdracht in de doorzochte filmteksten gevonden. Geen volledige controle van alle beelden, stemmen, ondertitels, gebaren en afspeelknoppen. Overeenstemming met 3D dus niet bewezen.
- Zonder WebGL geeft 3d.html 11849–52 advies en Opnieuw proberen, alleen Nederlands of Engels. Gebruik de acht bestaande afbeeldingen in img/3d/ (was, pers, naai, besch, start, prem, kist, tap met extensie webp). Controleer eerst of de steun op was.webp actueel is.

## Vindplaatsen voor de volgende ronde

R betekent rekenhart.js regel 3, vooral bouwen.machine en de onderdelen. V betekent vast in het bestand.
Bedragen in de tekst zijn momentopnamen. De stadstarieven in steden.js zijn geen bron voor het aantal gaten of het gewicht.

| Bestand en regels | Tekst of functie | Bron |
|---|---|---|
| index.html 288, 1646, 1684, 2031, 2044 | machine, materiaal en kosten per gezin | R met vaste terugval 1020 voor HE_P en 290 voor zt |
| index.html 2216–18 | De ZonTon, kosten 301 plus 75 | V, oudere uitleg |
| index.html 2283–85, 2732 | 60 liter, test met 5 tot 6 kg | V, lading is geen leeggewicht |
| index.html 2670, 3650–56, 3931, 3984 | giftknop, zonne-wasmachine, waar de gift heen gaat | R via HE_P en HE_PT, voorbeeld van 10 euro vast |
| index.html 3081, 3088–92 | taart ZonTon, o.a. arbeid 217,77 en vervoer 18,62 | V, daarna overschreven uit R |
| index.html 3452, 3456–58, 3494, 3540 | sociaal ondernemen, één ZonTon 966, arbeid 237, circa 93 uur voor twee bouwers | V |
| index.html 4592–4811, 6221 | taaktickets, aantallen per materiaal van paneel tot zakken | V per regel, geen telling van 3D-delen |
| interface/lezen.js 20, 278–87, 537–45 | Alle details, Bouwen kost dan, laag tot hoog | R, keuze in Kumasi |
| interface/lezen.js 288, 292 | leeg ongeveer 93 kg, bouwen in ongeveer 7 weken | V |
| interface/lezen.js 289–338 | werk, gereedschap, vervoer, stroom, frame en overige delen | R voor bedragen, aantallen in uitleg vast |
| interface/lezen.js 390–400, 440, 548, 580–82 | eerste wasmachine en pakket per erf | R |
| kennis/nl.txt en en.txt 130, 133, 139, 142, 145–190 | 760 / 1.020 / 1.430 euro, 93 kg, 7 weken, kosten per onderdeel | V kopie, bedragen via kennis/bedragen.js 22, 88–112 uit R |
| dezelfde teksten 352, 358, 437, 481–91, 610, 706–07 | 1.020 machine, 1.180 met pakket, prijslijst met huur, gift | V kopie, R via bedragen.js 124–26, 139, 145–49, 170, 177 |
| posts/feed.js 252–54, 282 | machineEur voor berichten | R via HE_P of basis met vaste terugval 13261 gedeeld door koers |
| geefdoor/index.html 193 en geefdoor/bron/gift.html 19 | giftposter, machine | R, terugval 1020 |
| 3d.html 147–11823, 12231–52 | meetlijst, uitsluitingen, vier steunen en dop | V geometrie, telling hieronder |

Met het filter voor was zonder afvoerput telt de oude lijst 228 rijen en 380 gatposities.
Na het filter voor de vaste ton blijven 219 rijen en 350 posities over.
Geteld met de twee lijsten uit 3d.html en de niet-lege gatvelden gesplitst op puntkomma.
Een rij is geen inkoopstuk. Voor de vier nieuwe steunen ontbreekt het boorpatroon.
Geen afzonderlijk bevestigd totaal in films, festival, lessen of Meebouwen. Dynamische schermen, afbeeldingen en gesproken bedragen kunnen nog vindplaatsen bevatten.

## Top 10

1. Het festival giet water uit door de ton te kantelen. Dat leert de verkeerde handeling aan. Middel.
2. Bij de vaste steunen ontbreekt het boorpatroon. Een bouwer kan de tekening niet als bouwplan gebruiken. Groot.
3. De bron bevat 301 plus 75, 966 en ongeveer 1.020 euro. Controleer welke oude routes die bedragen nog tonen om verwarring bij gevers te voorkomen. Middel.
4. De uitleg noemt 60 liter en de onderdelenlijst 120 liter. Een bouwer kan het verkeerde vat kiezen. Klein.
5. De Engelse uitleg noemt hout waar de Nederlandse staal noemt (index.html 2283–84). Dat verandert de materiaalkeuze. Klein.
6. Zonder 3D verdwijnt de machine helemaal. Toon de bestaande afbeelding met de status van het ontwerp. Middel.
7. De foutmelding voor 3D valt ook in het Frans terug op Engels. Het hersteladvies kan onleesbaar zijn. Klein.
8. Een wasvrouw ziet bij de beroepskeuze nog niet dat de machine eerst gebouwd moet worden. Dat wekt verwachtingen. Klein.
9. Een werkzoekende komt eerst bij een algemene uitleg. Toon de beschikbare taak, tijd en vergoeding samen. Middel.
10. De geefknop noemt ook vrijwilligerswerk. Maak duidelijk dat één gift zonder andere verplichting kan. Klein.
