# Verbeterd wasmachineframe · ontwerp op papier

1. B Eén zonnepaneel, gemengd staal, eerst aftappen en daarna pas kantelen.
2. A Kies de zware wieg en draagbalken met extra steun. Houd de rest van de hoofdhoeken licht.
3. A Met 200 mm tussen de steunpunten haalt de bovenrail factor 2,52 bij dun en zacht staal.
4. A Alleen verkorten geeft 1,40 en alleen vergroten 0,65 bij hetzelfde doel van 1,50.
5. A De wielbalk haalt slechts 1,10 als één hoek alle last krijgt. Bewijs de lastverdeling.
6. A Plaats de kraan laag. Meet hoeveel water achterblijft met was in de ton.
7. A De oude as kan ook na aftappen een zware terugslag geven. Borg beide kanten en rem.
8. B Voer het water door een dichte buis naar een lagere put op minstens 5 m.
9. A Reken voorlopig op €428 op harde grond of €485 op natte grond, plus open posten.
10. A Geen bouwvrijgave. Eerst meten, de verbindingen laten toetsen en veilig beproeven.

**Getallen lezen** — B = bron, A = aanname of berekend uit aannames. De letter geldt voor alle getallen tot de volgende letter, ook in een tabel of opsomming. Onderdeelnummers, rijnummers en typenamen zijn steeds B. Geen enkel getal is hier ter plaatse gemeten. Bij ontbrekende gegevens geldt **op de plek meten**. In de rekenbijlage zijn uitkomsten en nieuwe maten A, oude gatmaten en broncodes B.

B Bronnen zijn de drie keuzes in de chat, werkboek 3 (3) tab 07.37 r56, en de invoer uit opdracht 66 in [uitleg.md](uitleg.md) en [berekening.py](berekening.py). Vooral 00.06 r797, 02.26 r2–21 en 27–165, 02.04 r45 en 244–376, 02.05 r5–28, 02.12 r127–154, 02.01, 02.23 en 03.24 r6–16. De oude tekening is alleen referentie. Dit voorstel verandert geen bron.

## 1 · Wat wordt sterker?

B De keuze is 50 × 50 × 3 voor de wieg en de draagbalken, 40 × 40 × 3 voor de overige hoofdhoeken. A Ook de kleine hoeksteunen van de wieg zijn in de grotere maat begroot. Koker, platte kruisen en platen houden hun eigen vorm. Controleer ruimte voor rollen, ring, ton en motoren opnieuw.

A Vergelijk bij 35 liter, 15 kg nat wasgoed en beide motoren. Reserveer 5 kg op de oude as voor bewegend beslag en kraan. Het gewicht van de schoren komt erbij. Voor het zwaarste lager rekenen we met 75% van de bewegende massa maal 9,81 en stootfactor 2. Het doel is minstens 1,50 maal de berekende vraag zonder blijvende vervorming.

|A variant bij 2,5 mm en vloeigrens 180 MPa|Vrije lengte rail|Factor rail en draagbalk|Oordeel|
|---|---:|---:|---|
|a · alleen extra steun, hoofdhoek 40|200 mm|1,40|Te weinig, hoogstens 187 mm volgens het model|
|b · alleen grotere maat|802 mm|0,65|Te weinig, hoogstens 347 mm|
|c · combinatie|200 mm|2,52|Haalt het lokale doel onder voorwaarden|

A Maak aan elke zijkant van de bewegende wieg een driehoekig verband met twee extra diagonalen. Verbind de bovenrail links en rechts van het lager met de onderste rail bij de wielsteunen. Geen steun naar de vaste grond, want de wieg moet kunnen draaien. Houd het lager op B 465 mm tussen A 365 en 565 mm. Onderste proefpunten op 200 en 695 mm. Bestaande vaste V-steunen onder de draagbalk moeten daadwerkelijk dragen bij B 419 en 521 mm. A Zonder die steun geeft 800 mm vrije lengte bij de dunne combinatie circa 275 MPa en factor 0,65. Een slappe onderrail kan de winst dus ongedaan maken.

A Berekening met scharnierende uiteinden, middellast en netto doorsnede na boren. Moment = kracht × lengte / 4. Spanning = moment / weerstand van de doorsnede. De tweede berekening zoekt de zwaarste snede met de echte afstand tot de opleggingen. Het verschil is 0 tot 1,49%. Beide methoden veronderstellen dat schoren echt steunen. De lengte van de onderrail tussen dragende punten moet apart bewezen worden. Tussen de onderste schoorpunten ligt 495 mm. De ongunstigste binnenste wielbout ligt op 594 mm. Bij de volle lagerlast precies daar is de momentarm 394 × 101 / 495 = 80,4 mm en de factor 1,63. Dezelfde puntlast middenin geeft 1,06. Laat de motor- en wielreacties samen toetsen. Indien nodig ook daar een extra dragende knoop plaatsen. De rij met 200 mm toont de invloed van verder verkorten.

A Eén wielbalk in het paar mag bij het dunne staal hoogstens 120/163,26 ≈ 73,5% van de aangenomen last dragen. Richt op gelijke verdeling met een passende afstandsbus, rechte as en beide hoeken vlak ondersteund. Controleer met twee krachtmeters. Lukt dit niet, voeg een steun onder het wiel toe of verkort de effectieve momentarm van circa 119 tot maximaal 87 mm. Herbereken ook de stijlen, boutgroepen en verdraaiing bij remmen. Er is geen factor voor de complete machine bewezen.

## 2 · Kan de schok optreden?

A Een plots aangebrachte, blijvende last kan bij een ideale elastische constructie zonder demping tweemaal de statische doorbuiging geven. Dat volgt ook uit arbeid F·x = k·x²/2. Een nat pakket dat losvalt of een losse verbinding die ineens aangrijpt kan zo'n piek geven. De hele machine valt daarbij normaal niet mee. De factor 2 op alle draaiende massa is dus een zware proefaanname. Bij vrije val of een harde botsing kan de piek hoger zijn. Meet de lagerkracht met een snelle krachtopnemer tijdens starten, stoppen en eenzijdige was. Geen valproef.

## 3 · Voorkom doorslaan

B De oude kantelas ligt bij (600,700) mm, x horizontaal en y omhoog. A Bij de volle combinatie ligt het bewegende midden rond (652,593), afgetapt rond (657,544). Het draait nu voorbij de as. De statische momenten wisselen van teken. De eerdere circa 370 Nm uit opdracht 66 wordt met zwaardere delen circa 400 Nm in dezelfde verschuivingsproef.

A Onderzoek apart een as op (657,620) mm. Die ligt in de wasstand boven het berekende midden bij beide vullingen. Het zwaartepunt wil eronder hangen. In de nominale proef is de afwijking van de verticale evenwichtslijn vol circa 11° en afgetapt minder dan 1°. De wieg kan nog steeds terugzwaaien. Bij 2 liter rest daalt het berekende piekmoment van 270 naar 195 Nm. Ook die last is te groot om op te vangen. De verplaatste as vereist nieuwe lagerplaten, vrije draaicirkel en herberekening. **Het gatenplan hieronder houdt de oude as. Combineer de twee varianten niet.**

A Voor normaal vergelijken verschuiven water en was maximaal 240 mm. Voor de beveiliging nemen we een ruimere grens. De halve lengte en straal geven samen een afstand van 445 mm. Tel het maximale moment van die verschuiving op bij het gewicht maal de afstand van het bewegende midden tot de as. Neem beide draairichtingen, beide diktes, vol en leeg met was, stootfactor 2 en daarna 1,50 reserve. De uitkomst wordt naar boven afgerond tot 1100 Nm. Dit dekt geen vrije val tegen een stop.

- A Monteer links en rechts een geboute vork met geborgde gladde pen Ø12 door een middenoor van 6 mm en twee buitenoren van elk 6 mm. In de wasstand en leegstand mechanisch vergrendelen. Op 400 mm loodrechte arm moet iedere pen alleen 2750 N kunnen opnemen. Per buitenoor 1375 N, circa 19 MPa gatdruk. Geen schroefdraad in het schuifvlak.
- A Gebruik aan beide kanten vaste geboute aanslagen in beide eindstanden met vervangbaar bufferblok op 350 mm arm. Reken per stop op 3143 N bij langzaam aanleggen. Op 50 × 50 mm contact is dat gemiddeld 1,26 MPa. Laat de buffer, boutgroep en achterplaat toetsen. Geen vrije slag toelaten.
- A Laat een vakman een handaandrijving met automatisch sluitende lastrem in beide richtingen kiezen. Eis minstens 1100 Nm houdmoment op de uitgaande as, ook bij loslaten en stroomuitval. Bij 300 mm reactiearm moet de bevestiging 3667 N dragen. Bij 60 op 1, rendement 50% en kruk 300 mm vraagt dit circa 122 N. Geen beroep op alleen tandwielwrijving. Kies lokale onderdelen uitsluitend met aantoonbare capaciteit.
- A Een losse M12-lagerbout mag dit remkoppel niet overbrengen. Breng het via een aparte geboute sector of flens op beide wiegzijden over. Laat de vakman de verbinding, lagers en krachten op het vaste frame uitwerken. De genoemde armen zijn vereiste proefmaten. Controleer ze in elke stand. De bestaande borggaten bewijzen die armen niet. Leid de remreactie via een eigen versterkte steun naar de voetconstructie. Eén losse bovenrail kan de remreactie niet zomaar erbij dragen. A Bij een extra 3667 N midden tussen de steunen zou alleen die kracht al circa 148 MPa geven in de dunne rail.

**Volgorde** — Motor uit en voeding scheiden. Beide pennen vast tijdens aftappen. Vangsteun plaatsen, aandrijving op spanning en rem controleren. Ontlast de pennen vóór uitnemen. Bedien vanaf de zijkant met vrije gevarenzone. Draai langzaam tot de stop en borg opnieuw. Niemand onder of binnen de zwaai.

## 4 · Eerst aftappen

B De eerdere methode was kantelen zonder slang. A Geef de draaiende ton een afsluitbare, afgeschermde vlakke kraan bij de lage bodemrand. Zet de stilstaande ton met een merkteken omlaag en blokkeer ook de ton zelf. Laat vrij uitlopen in een vaste opvangtrechter met pluiszeef. Geen slang aan de draaiende ton. Leid vanaf de trechter met een dichte buis naar de lagere put, B minstens 5 m vrij tussen betonrand en putrand. Laat afschot, infiltratie en afstand tot drinkwater toetsen. Nooit richting drinkwaterwinning.

A Bij een gladde cilinder van Ø480 × 750 op 30° en uitstroomrand 40 mm boven het diepste punt blijft circa 0,29 liter vrij water staan. Bij 100 mm al 2,74 liter. Het programma telt de gevulde cirkelsegmenten langs de tonas op. De werkelijke binnenvorm, ribben, nat textiel en pluis zijn onbekend. Een vrije doorlaat van 20 mm geeft theoretisch 11–19 l/min bij 50–150 mm waterdrukhoogte. De straal neemt af. Gebruik geen vaste aftaptijd als bewijs.

A Aftappen vermijdt normaal het kantelen met een volle waterlast. Nadeel is kans op lekken, verstopping, onbalans of raken van de rollen. Test eerst zonder was en daarna met nat textiel. Meet toegevoegd, opgevangen en achtergebleven water door wegen. Voorlopig criterium hoogstens 2 liter vrij water vóór kantelen, beide pennen blijven vast bij twijfel. Bij verstopping van boven leegpompen met stilgezette machine. De bovenrail blijft op de volle waslast berekend.

## 5 · Gatenplan op papier

B Meet x vanaf het gemarkeerde uiteinde en y vanaf de rug of plaatrand. A Alle voorgestelde gaten staan afzonderlijk in de bijlage, ook behouden gaten. Gebruik nieuwe delen, geen tweede gat naast het oude. Bij 270 en 277 is de plaat 200 × 190 in plaats van 180 × 190 mm. Aan elke korte kant komt 10 mm bij. De gaten blijven in de ruimte op dezelfde plaats. Bij de pensteun verschuift het eerste gat van 20 naar 15, bij de borgplaat van 28 naar 18. Bevestig het tegenstuk eerst met een mal.

A Bij 336–339 komen twee diagonale gaten in de overlap van 50 × 50 per kant. De spiegelrichting van 301/319 veronderstelt dat de wielhoeken naar elkaar toe of van elkaar af wijzen volgens het getoonde patroon. Controleer met de echte twee delen tegelijk. Gebruik de oude mal niet. Bij 313/314/331/332 en 311/329 zijn de gaten op 20 van de rug gezet. Pas de tegenstukken mee aan. De drukrolas moet door beide steunen in lijn liggen.

A Voor elke extra schoor een blank van 500 mm. Bepaal de afstand D tussen beide voorgestelde hartpunten in de gemonteerde zijwand. Zaag op D + 40 mm. Boor op het aansluitvlak Ø9 op (20,25) en (D + 20,25) vanaf hetzelfde uiteinde. Doe dit alleen bij passende hoek, D ≤ 460 mm en na controle van botsingen. Het programma toetst de opgegeven vlakpatronen op rand ≥1,2 en steek ≥2,4 maal de gatdiameter. Het controleert niet of twee onderdelen samenvallen of een ring vlak ligt. Nieuwe rem, eindstandborging, stops en funderingsankers krijgen pas na keuze van het beslag een boormal.

## 6 · Minder boorwerk

A Geen van de 366 oude posities is aantoonbaar overbodig. De middelste gaten in de kruisen blijven voor koppeling en tegen klapperen. De oude gewijzigde posities vervallen uitsluitend als vervanging. Geen dragend gat schrappen. Tel 16 extra posities voor de wielverbindingen en 16 voor de diagonalen. Samen 398, vóór nog onbekend veiligheidsbeslag. Dubbele plaatlagen kunnen extra werk vragen.

A Hoogstens 176 paren met hetzelfde vlakpatroon. Bijvoorbeeld de vier lange kruisen in twee stapels en de vier korte net zo. Controleer de spiegelzijde, klem twee vlakke delen in een mal, boor met vaste aanslag en ontbraam elk deel apart. Houd de delen nooit met de hand vast. Probeer eerst op restmateriaal.

A Oud 366 × 6 min = 36,6 uur. Nieuw zonder mal 39,8 uur. Met 120 geschikte paren, 4 min winst per paar en 90 min voor de mal wordt dit 33,3 uur. Dus 6,5 uur winst op het nieuwe ontwerp en 3,3 uur tegenover het oude. Meet eerst de tijden. In het hoge scenario verdwijnt de besparing.

## 7 · Grond en verankering

A Concept hard en droog. Vier gewapende blokken 400 × 400 × 750 mm op ongeroerde draaggrond. Verbind de voeten met een stijf gebout onderframe. Concept nat of opgehoogd. Eén gewapende plaat 1800 × 1800 × 250 mm op een door de bodemdeskundige vrijgegeven, verdichte en gedraineerde laag. Bij diepe slappe grond eerst grondverbetering of een andere fundering laten ontwerpen. Geen plaat op los vulmateriaal.

A Gebruik per stijl een geboute voetconsole met vier ingestorte ankers met kop, voorlopig M16 op een vierkant van 160 mm, plaat 240 × 240 × 12 mm. Bestaande stijlen zijn inclusief 750 mm instortlengte. Bij opbouw op een console die lengte opnieuw bepalen vanaf het afgewerkte peil. Geen dubbele instorting. Laat randafstand, inbedding, wapening, corrosie, voetplaatbuiging en betonkegel doorrekenen. Geen definitieve ankerlengte zonder betonsterkte en productblad.

A Bij 110 km/h vraagt wind zonder gunstig machinegewicht circa 1362 N trek per stijl en 808 N horizontaal over het geheel, inclusief factor 1,50. Verdeel de trek niet blind over vier ankers. Neem voor de eerste controle één anker met de volle stijlreactie. Controleer daarnaast de lokale momenten, remkracht en horizontale afschuiving. De ballastfactor gebruikt alleen beton en bij de natte plaat volledige opdrijving. De drukindicatie gebruikt 300 kg bovenbouw als rekenproef. Geen bewijs voor bodemdruk, schuiven, zetting of ankersterkte.

A Inclusief 10% verlies is de bestelling 528 of 891 liter beton. Bij 300 kg cement per m³ zijn dat 158 of 267 kg, dus 4 of 6 zakken van 50 kg. De vakman bepaalt het mengsel en de sterkte.

**Proef op de plek** — De Data Collector markeert vaste meetpunten buiten de bouwput, noteert waterstand na regen en meet peilen vóór belasting. De vakman controleert de laagopbouw en doet een plaatproef met gekende last en oppervlak. A Voorbeeld 0,10 m² met 3000 N geeft 30 kPa. Dit is geen voorgeschreven proeflast. Laat hem vooraf de last, wachttijd en toegestane zetting bepalen. Meet tijdens belasting, na ontlasten en na regen opnieuw. Na uitharding controleert de vakman de ankers met een gekalibreerde trekproever volgens leverancier. Stop bij scheuren, water, beweging of ontbrekende grenzen. Geen personen als proefgewicht.

## 8 · Waarom de bedragen verschillen

B De site gebruikt rekenhart.js, bouwpost frame, en interface/lezen.js r14–18 en 305. De reeks 2323/3082/4623 GHS gedeeld door 13 geeft A €179/237/356, afgerond B €180/240/360. Op de site staan paneel, werk, kast en vervoer apart.

A De oude basis van €342,14 bevat ook €79,29 werk, €31,15 vracht en paneelset en kastplaat. Na verwijdering van deze posten resteert €162,82. Het verschil van €74,26 met de ongeronde sitepost is niet sluitend toe te wijzen zonder dezelfde stuklijst per post. Het is geen bewezen besparing.

A De bijlage vergelijkt oud licht staal en nieuw gemengd, steeds met één paneel. Basis hard €428,00 tegenover €342,14. Deelsom nat €484,93. Bronbedragen per materiaal komen uit de oude berekening. Reken per persoon met B 20 GHS/uur voor staal, 17,50 voor montage, 10 voor hulp en 18,75 voor paneelwerk. A Extra staalwerk en grondwerk elk 2/4/8 uur, nat nog 4/8/16 uur erbij. Boortijd laag/basis/hoog 3/6/9 min, 140/120/80 paren met 2/4/5 min winst en 60/90/120 min malwerk.

A Prijs zware hoek naar gewicht, vier lichte en drie zware handelsstaven plus twee platte. Voor vracht is voorlopig tien staven gerekend inclusief één reserveplaats. De eerdere staalraming blijft conservatief door nog met de lange stijlen te rekenen. Zand naar betonvolume, cement per hele zak tegen de oude onzekere regelprijs. De prijs van de oude borgpennen is slechts een stelpost.

**Open per offerte** — kraan en zeef, trechter, buis en put, rem en overbrenging, remflens, borgvorken, buffers, nieuwe doppen, passende as en bussen, voetconsoles, ankers, onderframe, wapening, grind, bekisting, grondverbetering, leveringen, keuring en extra montage. Geen van de deelsommen is een complete offerte.

## 9 · Werkblad voor de metaalbewerker

Druk alleen het volgende blok af, zwart op wit. Noteer gemeten waarden naast de vragen.

---

### Wasmachine · eerst passen en meten

**Geen vrijgave om te boren.** B = bron. A = voorstel. Schrijf de echte maten erbij.

B Eén paneel. Wieg en draagbalken 50 × 50 × 3 mm. Andere hoofdhoeken 40 × 40 × 3 mm. Bouten, geen laswerk. B M8 door 9 mm, M12 door 13 mm. Let op de aparte lagerbus.

A Bovenrail 840 mm. Hart lager op 465. Extra steun op 365 en 565. Onder op 200 en 695. A Wielbalken 660 mm. Twee bouten per kant. Controleer alle tegenstukken op ware grootte.

1. Hoe dik is het dunste staal en welke kwaliteit staat op het bewijs? ______
2. Liggen de ringen overal vlak, ook naast de ronde binnenhoek? ______
3. Passen ton, rollen, kraan en motoren tijdens de hele draai? ______
4. Wat is de afstand tussen de echte steunpunten boven en onder? ______
5. Hoeveel kracht draagt elke helft van het wielpaar? ______
6. Waar ligt het evenwicht met volle en afgetapte ton? ______
7. Hoe groot zijn de hefarmen van beide pennen en aanslagen? ______
8. Houdt de rem in beide richtingen bij loslaten en stroomuitval? ______
9. Hoeveel water blijft achter met nat wasgoed en pluis? ______
10. Wat meten we aan voetbeweging, ankertrek en blijvende buiging? ______

A Rem minstens 1100 Nm in deze proefberekening. Laat de verbindingen apart toetsen. Eerst stroom uit, beide pennen vast, ton blokkeren, dan aftappen. Gebruik een vangsteun. Houd iedereen uit de draaicirkel. Stop bij beweging, aanlopen of twijfel.

Datum __________  Meetmiddel __________  Nog te herstellen __________________

---

Voer `python3 ontwerp-2.py` uit naast `berekening.py` voor de onderstaande bijlage.

## Rekenbijlage · A voor alle uitkomsten en proefmaten, B voor broncodes en oude gatmaten

### A · Staven met zaagverlies in mm

|maat|aantal|benutting|
|---|---|---|
|40|4|[5912, 5941, 5844, 3762]|
|50|3|[5964, 5990, 4576]|

### A · Sterkte bij volle hoge schok, vereiste factor 1,50

|variant|t|kg draaiend|lager N|rail MPa|balk MPa|factor 235|factor 180|max. rail mm bij 180|verschil moment %|
|---|---|---|---|---|---|---|---|---|---|
|a|3|117.89|1734.77|113.33|50.54|2.07|1.59|211.78|0.00|
|a|2.50|112.90|1661.28|128.65|57.31|1.83|1.40|186.56|0.00|
|b|3|121.93|1794.16|245.23|30.06|0.96|0.73|392.45|-1.49|
|b|2.50|116.24|1710.49|277.26|33.95|0.85|0.65|347.11|-1.49|
|c|3|126.50|1861.39|63.45|31.18|3.70|2.84|378.27|0.00|
|c|2.50|120.07|1766.80|71.42|35.07|3.29|2.52|336.04|0.00|

### A · Lokale belasting, dun staal, variant c

|onderdeel|vraag N|spanning MPa|factor 180|
|---|---|---|---|
|wielbalk halve last|883.40|81.63|2.21|
|wielbalk alle last|1766.80|163.26|1.10|
|onderrail tussen steunpunten, 200 mm|1766.80|68.76|2.62|
|onderrail last op 594|1766.80|110.56|1.63|
|onderrail last in midden|1766.80|170.19|1.06|
|druk per schoor bij 45°|1249.31|5.65|31.88|

A Ideale kniklast schoor van 500 mm 200704 N. Eén M8 in stuik bij deze kracht 62.5 MPa.

### A · Zwaartepunt van bewegende delen en kantelmoment

|water l|kg|x mm|y mm|statisch 0 / 30 / 60° Nm|piek oude as Nm|piek proefas Nm|piek proefas ruime grens Nm|
|---|---|---|---|---|---|---|---|
|35|126.50|652.04|593.37|64.6 / -10.2 / -82.3|400.05|298.83|500.16|
|30|121.50|652.57|588.06|62.7 / -12.4 / -84.2|380.33|283.12|464.31|
|20|111.50|653.79|576.00|58.8 / -16.9 / -88.0|340.89|251.68|392.61|
|15|106.50|654.48|569.12|56.9 / -19.1 / -90.0|321.17|235.96|356.75|
|2|93.50|656.64|547.80|51.9 / -24.8 / -94.9|269.90|195.09|263.54|
|0|91.50|657.02|543.98|51.2 / -25.7 / -95.7|262.01|188.80|249.20|

A Bovengrens 731.2 Nm, met reserve naar boven afgerond 1100 Nm.

|onderdeel|arm m|N bij gelijke verdeling|N alleen|
|---|---|---|---|
|borgpen|0.40|1375.00|2750.00|
|eindstop|0.35|1571.43|3142.86|
|remreactie op steun|0.30|1833.33|3666.67|

A Krukkracht 122.2 N. Penafschuiving 12.2 MPa, stuik middenoor 38.2 MPa.

### A · Water onder de onderrand van de open kraan

|hoogte boven diepste punt mm|rest liter|verschil met half zoveel sneden in ml|
|---|---|---|
|20.00|0.05|0.0020|
|40.00|0.29|0.0030|
|60.00|0.78|0.0033|
|80.00|1.59|0.0037|
|100.00|2.74|0.0043|

A Proef zonder verstopping, vrije doorlaat 20 mm, uitstroomfactor 0,6.

|waterhoogte boven kraan mm|liter per minuut|
|---|---|
|50.00|11.20|
|150.00|19.40|

### B oude gaten en A voorstel · alle maten in mm

|nr B|vlak B|Ø|oud x,y|nieuw x,y|
|---|---|---|---|---|
|270|vlak|9.00|12, 43|22, 43|
|270|vlak|9.00|39, 120|49, 120|
|270|vlak|9.00|141, 120|151, 120|
|270|vlak|9.00|44, 75|54, 75|
|270|vlak|9.00|135, 75|145, 75|
|270|vlak|20.50|90, 120|100, 120|
|270|vlak|9.00|167, 34|177, 34|
|277|vlak|9.00|12, 43|22, 43|
|277|vlak|9.00|39, 120|49, 120|
|277|vlak|9.00|141, 120|151, 120|
|277|vlak|9.00|44, 75|54, 75|
|277|vlak|9.00|135, 75|145, 75|
|277|vlak|20.50|90, 120|100, 120|
|277|vlak|9.00|167, 34|177, 34|
|300|A|9.00|15, 20|15, 20|
|300|A|9.00|65, 20|65, 20|
|300|A|9.00|767, 20|767, 20|
|300|A|9.00|817, 20|817, 20|
|300|A|13.00|465, 23.5|465, 23.5|
|300|A|9|extra|365, 25|
|300|A|9|extra|565, 25|
|301|A|9.00|extra|180, 38|
|301|A|9.00|162, 20|160, 18|
|301|A|9.00|extra|226, 38|
|301|A|9.00|244, 20|246, 18|
|301|A|9.00|extra|614, 38|
|301|A|9.00|596, 20|594, 18|
|301|A|9.00|extra|660, 38|
|301|A|9.00|678, 20|680, 18|
|301|B|9.00|15, 20|15, 20|
|301|B|9.00|65, 20|65, 20|
|301|B|9.00|424, 20|424, 20|
|301|B|9.00|494, 20|494, 20|
|301|B|9.00|767, 20|767, 20|
|301|B|9.00|817, 20|817, 20|
|301|B|13.00|655, 20|655, 20|
|301|B|9|extra|200, 25|
|301|B|9|extra|695, 25|
|311|B|9.00|220, 14|220, 20|
|329|B|9.00|220, 14|220, 20|
|313|A|9.00|72, 15|72, 20|
|313|B|9.00|20, 14|20, 20|
|313|B|9.00|445, 14|445, 20|
|332|A|9.00|72, 15|72, 20|
|332|B|9.00|20, 14|20, 20|
|332|B|9.00|445, 14|445, 20|
|314|A|9.00|20, 14|20, 20|
|314|A|9.00|445, 14|445, 20|
|314|B|9.00|72, 15|72, 20|
|331|A|9.00|20, 14|20, 20|
|331|A|9.00|445, 14|445, 20|
|331|B|9.00|72, 15|72, 20|
|318|B|9.00|15, 20|15, 20|
|318|B|9.00|65, 20|65, 20|
|318|B|9.00|767, 20|767, 20|
|318|B|9.00|817, 20|817, 20|
|318|B|13.00|465, 23.5|465, 23.5|
|318|B|9|extra|365, 25|
|318|B|9|extra|565, 25|
|319|A|9.00|15, 20|15, 20|
|319|A|9.00|65, 20|65, 20|
|319|A|9.00|424, 20|424, 20|
|319|A|9.00|494, 20|494, 20|
|319|A|9.00|767, 20|767, 20|
|319|A|9.00|817, 20|817, 20|
|319|A|13.00|655, 20|655, 20|
|319|B|9.00|extra|180, 38|
|319|B|9.00|162, 20|160, 18|
|319|B|9.00|extra|226, 38|
|319|B|9.00|244, 20|246, 18|
|319|B|9.00|extra|614, 38|
|319|B|9.00|596, 20|594, 18|
|319|B|9.00|extra|660, 38|
|319|B|9.00|678, 20|680, 18|
|319|A|9|extra|200, 25|
|319|A|9|extra|695, 25|
|336|A|13.00|180, 20|180, 20|
|336|A|13.00|480, 20|480, 20|
|336|B|9.00|extra|38, 38|
|336|B|9.00|20, 20|18, 18|
|336|B|9.00|extra|622, 38|
|336|B|9.00|640, 20|642, 18|
|338|A|13.00|180, 20|180, 20|
|338|A|13.00|480, 20|480, 20|
|338|B|9.00|extra|38, 38|
|338|B|9.00|20, 20|18, 18|
|338|B|9.00|extra|622, 38|
|338|B|9.00|640, 20|642, 18|
|337|A|9.00|extra|38, 38|
|337|A|9.00|20, 20|18, 18|
|337|A|9.00|extra|622, 38|
|337|A|9.00|640, 20|642, 18|
|337|B|13.00|180, 20|180, 20|
|337|B|13.00|480, 20|480, 20|
|339|A|9.00|extra|38, 38|
|339|A|9.00|20, 20|18, 18|
|339|A|9.00|extra|622, 38|
|339|A|9.00|640, 20|642, 18|
|339|B|13.00|180, 20|180, 20|
|339|B|13.00|480, 20|480, 20|
|363|A|9.00|90, 20|90, 20|
|363|B|9.00|20, 20|15, 20|
|363|B|9.00|85, 20|85, 20|
|363|B|13.00|50, 20|50, 20|
|365|A|9.00|20, 20|15, 20|
|365|A|9.00|85, 20|85, 20|
|365|A|13.00|50, 20|50, 20|
|365|B|9.00|90, 20|90, 20|
|492|vlak|9.00|28, 76|18, 76|
|492|vlak|13.00|43, 50|43, 50|
|492|vlak|9.00|60, 20|60, 20|
|492|vlak|9.00|110, 20|110, 20|
|501|vlak|9.00|28, 76|18, 76|
|501|vlak|13.00|43, 50|43, 50|
|501|vlak|9.00|60, 20|60, 20|
|501|vlak|9.00|110, 20|110, 20|

A Inclusief nieuwe schoren 398 posities. Maximaal 176 dubbele boorgangen bij identieke vlakpatronen.

### A · Eén paneel, windproef bij 110 km/h

A Windtrek zonder eigen gewicht per stijl 1362 N. Horizontaal totaal 808 N.

|grond|liter netto|liter bestellen|cement kg 250/300/350|zakken|factor ballast|drukindicatie kPa|
|---|---|---|---|---|---|---|
|hard|480.00|528.00|132.0 / 158.4 / 184.8|[3, 4, 4]|3.11|29.50|
|nat of ophoging|810.00|891.00|222.8 / 267.3 / 311.9|[5, 6, 7]|3.06|8.23|

### A · Werk, materialen en vervoer, GHS / EUR per cel

|post|oud laag|nieuw laag|oud basis|nieuw basis|oud hoog|nieuw hoog|
|---|---|---|---|---|---|---|
|Boren met mal|366.00 / 28.15|324.67 / 24.97|732.00 / 56.31|666.00 / 51.23|1098.00 / 84.46|1100.67 / 84.67|
|Zagen|40.00 / 3.08|40.00 / 3.08|80.00 / 6.15|80.00 / 6.15|120.00 / 9.23|120.00 / 9.23|
|Hulp|30.00 / 2.31|30.00 / 2.31|60.00 / 4.62|60.00 / 4.62|90.00 / 6.92|90.00 / 6.92|
|Voeten|70.00 / 5.38|70.00 / 5.38|140.00 / 10.77|140.00 / 10.77|210.00 / 16.15|210.00 / 16.15|
|Paneel plaatsen|9.38 / 0.72|9.38 / 0.72|18.75 / 1.44|18.75 / 1.44|28.12 / 2.16|28.12 / 2.16|
|Extra staalwerk en passing|0.00 / 0.00|40.00 / 3.08|0.00 / 0.00|80.00 / 6.15|0.00 / 0.00|160.00 / 12.31|
|Extra grondwerk hard|0.00 / 0.00|35.00 / 2.69|0.00 / 0.00|70.00 / 5.38|0.00 / 0.00|140.00 / 10.77|
|Werk samen|515.38 / 39.64|549.05 / 42.23|1030.75 / 79.29|1114.75 / 85.75|1546.12 / 118.93|1848.79 / 142.21|
|Hoek 40, vier staven|582.00 / 44.77|388.00 / 29.85|708.00 / 54.46|472.00 / 36.31|834.00 / 64.15|556.00 / 42.77|
|Hoek 50, drie staven|0.00 / 0.00|366.58 / 28.20|0.00 / 0.00|445.95 / 34.30|0.00 / 0.00|525.31 / 40.41|
|Oude kleine hoek|61.00 / 4.69|0.00 / 0.00|74.00 / 5.69|0.00 / 0.00|88.00 / 6.77|0.00 / 0.00|
|Plat B27|102.00 / 7.85|102.00 / 7.85|126.00 / 9.69|126.00 / 9.69|152.00 / 11.69|152.00 / 11.69|
|Koker B32|10.00 / 0.77|10.00 / 0.77|12.00 / 0.92|12.00 / 0.92|14.00 / 1.08|14.00 / 1.08|
|Grondverf B34|72.00 / 5.54|72.00 / 5.54|100.00 / 7.69|100.00 / 7.69|145.00 / 11.15|145.00 / 11.15|
|Lak B35|72.00 / 5.54|72.00 / 5.54|100.00 / 7.69|100.00 / 7.69|145.00 / 11.15|145.00 / 11.15|
|Wielas B38|21.00 / 1.62|21.00 / 1.62|26.00 / 2.00|26.00 / 2.00|36.00 / 2.77|36.00 / 2.77|
|Wielbus B39|8.00 / 0.62|8.00 / 0.62|10.00 / 0.77|10.00 / 0.77|14.00 / 1.08|14.00 / 1.08|
|Asring B40|3.00 / 0.23|3.00 / 0.23|4.00 / 0.31|4.00 / 0.31|5.00 / 0.38|5.00 / 0.38|
|Asmoer B41|3.00 / 0.23|3.00 / 0.23|4.00 / 0.31|4.00 / 0.31|5.00 / 0.38|5.00 / 0.38|
|Lagers B42|80.00 / 6.15|80.00 / 6.15|120.00 / 9.23|120.00 / 9.23|200.00 / 15.38|200.00 / 15.38|
|Veerbout B48|2.80 / 0.22|2.80 / 0.22|4.00 / 0.31|4.00 / 0.31|6.80 / 0.52|6.80 / 0.52|
|Veermoer B49|0.80 / 0.06|0.80 / 0.06|1.20 / 0.09|1.20 / 0.09|2.00 / 0.15|2.00 / 0.15|
|Veerring B50|0.40 / 0.03|0.40 / 0.03|0.80 / 0.06|0.80 / 0.06|1.20 / 0.09|1.20 / 0.09|
|Drukveer B51|5.00 / 0.38|5.00 / 0.38|8.00 / 0.62|8.00 / 0.62|14.00 / 1.08|14.00 / 1.08|
|Borgpen B53|3.00 / 0.23|3.00 / 0.23|4.50 / 0.35|4.50 / 0.35|7.50 / 0.58|7.50 / 0.58|
|Vleugelmoer B54|1.00 / 0.08|1.00 / 0.08|1.50 / 0.12|1.50 / 0.12|2.50 / 0.19|2.50 / 0.19|
|Dop klein B59|15.00 / 1.15|0.00 / 0.00|24.00 / 1.85|0.00 / 0.00|36.00 / 2.77|0.00 / 0.00|
|Kokerdop B62|5.00 / 0.38|5.00 / 0.38|8.00 / 0.62|8.00 / 0.62|12.00 / 0.92|12.00 / 0.92|
|Framebout B66|146.00 / 11.23|162.00 / 12.46|219.00 / 16.85|243.00 / 18.69|321.20 / 24.71|356.40 / 27.42|
|Framemoer B67|58.40 / 4.49|64.80 / 4.98|87.60 / 6.74|97.20 / 7.48|128.48 / 9.88|142.56 / 10.97|
|Framering B68|38.93 / 2.99|43.20 / 3.32|58.40 / 4.49|64.80 / 4.98|85.65 / 6.59|95.04 / 7.31|
|Zand B15|40.00 / 3.08|203.72 / 15.67|60.00 / 4.62|305.58 / 23.51|90.00 / 6.92|458.37 / 35.26|
|Paneel B88|550.00 / 42.31|550.00 / 42.31|750.00 / 57.69|750.00 / 57.69|900.00 / 69.23|900.00 / 69.23|
|Klem B90|48.00 / 3.69|48.00 / 3.69|72.00 / 5.54|72.00 / 5.54|108.00 / 8.31|108.00 / 8.31|
|Klembout B91|16.00 / 1.23|16.00 / 1.23|6.00 / 0.46|6.00 / 0.46|36.00 / 2.77|36.00 / 2.77|
|Klemmoer B92|8.00 / 0.62|8.00 / 0.62|2.40 / 0.18|2.40 / 0.18|18.00 / 1.38|18.00 / 1.38|
|Klemrubber B93|8.00 / 0.62|8.00 / 0.62|12.00 / 0.92|12.00 / 0.92|18.00 / 1.38|18.00 / 1.38|
|Platen op gewicht|123.54 / 9.50|127.12 / 9.78|160.61 / 12.35|165.26 / 12.71|222.38 / 17.11|228.82 / 17.60|
|Kastplaat|40.82 / 3.14|40.82 / 3.14|53.07 / 4.08|53.07 / 4.08|73.48 / 5.65|73.48 / 5.65|
|Cement hard|145.00 / 11.15|435.00 / 33.46|195.00 / 15.00|780.00 / 60.00|265.00 / 20.38|1060.00 / 81.54|
|Werk en bekende materialen|2785.07 / 214.24|3399.29 / 261.48|4042.82 / 310.99|5114.01 / 393.39|5532.31 / 425.56|7186.76 / 552.83|
|Deelvracht|270.00 / 20.77|300.00 / 23.08|405.00 / 31.15|450.00 / 34.62|540.00 / 41.54|600.00 / 46.15|
|Deelsom hard|3055.07 / 235.01|3699.29 / 284.56|4447.82 / 342.14|5564.01 / 428.00|6072.31 / 467.10|7786.76 / 598.98|
|Verschil hard|0.00 / 0.00|644.22 / 49.56|0.00 / 0.00|1116.19 / 85.86|0.00 / 0.00|1714.45 / 131.88|
|Deelsom nat incl. extra werk, zand en cement|3055.07 / 235.01|4199.34 / 323.03|4447.82 / 342.14|6304.09 / 484.93|6072.31 / 467.10|9176.89 / 705.91|
|B site alleen frame|2323.00 / 178.69|2323.00 / 178.69|3082.00 / 237.08|3082.00 / 237.08|4623.00 / 355.62|4623.00 / 355.62|

A Vergelijking na weglaten van werk, vracht, paneelset en kastplaat

|scenario|oud geschoond GHS|site GHS|onverklaard verschil GHS|verschil EUR|
|---|---|---|---|---|
|laag|1598.87|2323|-724.13|-55.70|
|basis|2116.60|3082|-965.40|-74.26|
|hoog|2832.71|4623|-1790.29|-137.71|
