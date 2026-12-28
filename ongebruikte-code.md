# Mogelijk ongebruikte code in 0.418

Dit is alleen een lijst. Er is niets verwijderd. De regelnummers verwijzen naar live op commit `679f922`, vóór de wijzigingen in deze tak.

De controle omvat 40 HTML-bestanden, 63 JavaScript-bestanden, één los stijlblad en drie kennisbestanden. Ik heb gezocht naar hele namen in de bron, ook in teksten en koppelingen aan knoppen. De bestandslijst komt uit de beschikbare versieverschillen en verwijzingen in de code. Hij is mogelijk onvolledig. Een naam die tijdens het gebruik wordt samengesteld of een rechtstreekse link van buiten kan aan de zoekactie ontsnappen. Er is geen browsermeting gedaan.

Grootte in kB is het aantal UTF-8-bytes gedeeld door 1.000, vóór compressie. De grootte zegt niets over de laadtijd.

## Functies

Bij alle onderstaande functies staat de naam alleen bij de definitie. De meting loopt vanaf `function` tot en met de bijbehorende sluitaccolade. De grootste drie staan bovenaan.

| Plek | Naam | kB | Waarom mogelijk overbodig |
|---|---|---:|---|
| `index.html` regel 2962 | `updatePrices` | 3,627 | Prijzen voor het oude overzicht invullen. Geen aanroep gevonden. |
| `index.html` regel 2984 | `printSheet` | 1,198 | Een Engelstalig prijsblad opmaken. Geen aanroep gevonden. |
| `index.html` regel 3299 | `missionsHTML` | 1,103 | Opdrachten bij het budget tonen. Geen aanroep gevonden. |
| `index.html` regel 3294 | `progHTML` | 0,924 | Tabel met aantallen gezinnen per jaar maken. Geen aanroep gevonden. |
| `index.html` regel 3304 | `decisionsHTML` | 0,795 | Besluiten over de begroting samenvatten. Geen aanroep gevonden. |
| `index.html` regel 3292 | `dotsHTML` | 0,710 | Stippen voor de jaarlijkse groei tekenen. Geen aanroep gevonden. |
| `index.html` regel 3921 | `askContext` | 0,702 | Tekst uit de pagina’s en knoppen verzamelen voor een vraag. Geen aanroep gevonden. |
| `lifestyle/index.html` regel 1489 | `topCard` | 0,566 | Een kaart met de maanfase maken. Geen aanroep gevonden. |
| `lifestyle/index.html` regel 1479 | `weekAdviceBox` | 0,558 | Weekadvies opmaken. Geen aanroep gevonden. |
| `index.html` regel 6650 | `qlRich` | 0,481 | Een lange melding in stukken opmaken. Geen aanroep gevonden. |
| `wat-als/index.html` regel 1500 | `deelWoord` | 0,371 | Een verhouding in woorden beschrijven. Geen aanroep gevonden. |
| `lifestyle/index.html` regel 1025 | `fastBox` | 0,318 | Een blok voor vasten maken. Geen aanroep gevonden. |
| `wat-als/index.html` regel 4346 | `kpiSlot` | 0,304 | Een slotblok met vergoedingen en groeipot opmaken. Geen aanroep gevonden. |
| `index.html` regel 6799 | `adviesJong` | 0,244 | Een advies voor jongeren openen. Geen aanroep gevonden. |
| `wat-als/index.html` regel 3630 | `setDjCloud` | 0,215 | De tekst in de spreekwolk aanpassen. De wolk is ook verborgen in de stijl op regel 589. Geen aanroep gevonden. |
| `film/binnenplaats.html` regel 146 | `rug2` | 0,203 | Een heuvel tekenen. In dezelfde film bestaat ook de gebruikte functie `rug`. Geen aanroep gevonden. |
| `lifestyle/index.html` regel 1255 | `foldRaw` | 0,202 | Een uitklapbaar blok opmaken. Geen aanroep gevonden. |
| `wat-als/index.html` regel 1458 | `isDefaultWeek` | 0,181 | Nagaan of de week nog de beginwaarden heeft. Geen aanroep gevonden. |
| `index.html` regel 3516 | `entEigenVals` | 0,166 | Eigen inleg in stappen verdelen. Geen aanroep gevonden. |
| `wat-als/index.html` regel 4513 | `selfLinkUrl` | 0,135 | Een deeladres voor de eigen pagina maken. Geen aanroep gevonden. |
| `runners/index.html` regel 616 | `telAan` | 0,114 | Gekozen onderdelen tellen. Geen aanroep gevonden. |
| `index.html` regel 4860 | `dcQty` | 0,108 | Een hoeveelheid met eenheid opmaken. Geen aanroep gevonden. |
| `index.html` regel 2751 | `actEur` | 0,102 | Bedrag in euro’s opmaken. Geen aanroep gevonden. |
| `lifestyle/index.html` regel 918 | `weekText` | 0,088 | Een week als tekst weergeven. Geen aanroep gevonden. |
| `film/straat.html` regel 191 | `tijdBij` | 0,079 | Het tijdstip zoeken waarop de camera een positie bereikt. Geen aanroep gevonden. |
| `index.html` regel 4562 | `aanGo` | 0,077 | Het vervolg bij een antwoord kiezen. Geen aanroep gevonden. |
| `index.html` regel 4561 | `stopBij` | 0,071 | Bij een bepaald antwoord stoppen. Geen aanroep gevonden. |
| `index.html` regel 5776 | `dcIsLocalItem` | 0,058 | Wijkartikelen selecteren. Geen aanroep gevonden. |

## Stijlen van het vroegere bord Wat als

In `index.html` staat bij regel 10676 dat het oude bord apart is bewaard. De eigen pagina `wat-als/index.html` heeft een eigen stijlblad in de pagina. Onderstaande namen vond ik op de hoofdpagina alleen in het oude stijlblok. De regels zijn per eerste herkenbare naam gegroepeerd en één keer geteld. De omringende mediaregels tellen niet mee. De regels voor onder meer `#hesite` en `#regio2step` zijn buiten de lijst gehouden.

| Plek | Naam | kB | Waarom mogelijk overbodig |
|---|---|---:|---|
| `index.html` 10534, 10674 | `#watals` | 0,189 | Alleen bij het oude bord gevonden. |
| `index.html` 10535, 10541 | `.watb` | 0,072 | Alleen bij het oude bord gevonden. |
| `index.html` 10536 | `.watout` | 0,059 | Alleen bij het oude bord gevonden. |
| `index.html` 10537, 10538, 10539, 10540 | `.watm` | 0,324 | Alleen bij het oude bord gevonden. |
| `index.html` 10542, 10555 | `.watzet` | 0,101 | Alleen bij het oude bord gevonden. |
| `index.html` 10543, 10544, 10656, 10658, 10659, 10660, 10661, 10662, 10663, 10664, 10665, 10666 | `.watuit` | 0,926 | Alleen bij het oude bord gevonden. |
| `index.html` 10545 | `.watrows` | 0,070 | Alleen bij het oude bord gevonden. |
| `index.html` 10546, 10548, 10578 | `.watrow` | 0,308 | Alleen bij het oude bord gevonden. |
| `index.html` 10547, 10596, 10621 | `.watdr` | 0,202 | Alleen bij het oude bord gevonden. |
| `index.html` 10549 | `.watsw` | 0,106 | Alleen bij het oude bord gevonden. |
| `index.html` 10550 | `#wattts` | 0,037 | Alleen bij het oude bord gevonden. |
| `index.html` 10551 | `.watx` | 0,051 | Alleen bij het oude bord gevonden. |
| `index.html` 10552 | `.watbar` | 0,080 | Alleen bij het oude bord gevonden. |
| `index.html` 10553, 10554 | `.watlg` | 0,214 | Alleen bij het oude bord gevonden. |
| `index.html` 10556 | `.watmsg` | 0,106 | Alleen bij het oude bord gevonden. |
| `index.html` 10557, 10558 | `.watbtns` | 0,136 | Alleen bij het oude bord gevonden. |
| `index.html` 10559, 10617, 10618, 10619 | `.watgrid` | 0,304 | Alleen bij het oude bord gevonden. |
| `index.html` 10560, 10561, 10562, 10626, 10627, 10640 | `.watv` | 0,814 | Alleen bij het oude bord gevonden. |
| `index.html` 10566, 10567, 10568, 10569 | `.watdots` | 0,272 | Alleen bij het oude bord gevonden. |
| `index.html` 10570 | `.watleg` | 0,073 | Alleen bij het oude bord gevonden. |
| `index.html` 10571 | `.watwhy` | 0,110 | Alleen bij het oude bord gevonden. |
| `index.html` 10572, 10573, 10574, 10591 | `.watbtn` | 0,423 | Alleen bij het oude bord gevonden. |
| `index.html` 10575, 10576, 10592 | `.watgp` | 0,288 | Alleen bij het oude bord gevonden. |
| `index.html` 10577 | `.watper` | 0,065 | Alleen bij het oude bord gevonden. |
| `index.html` 10579, 10580 | `.watdet` | 0,187 | Alleen bij het oude bord gevonden. |
| `index.html` 10581, 10597, 10604, 10605 | `.watkleur` | 0,265 | Alleen bij het oude bord gevonden. |
| `index.html` 10582, 10583, 10584 | `.watedit` | 0,328 | Alleen bij het oude bord gevonden. |
| `index.html` 10586 | `.hico-wolk` | 1,399 | Alleen bij het oude bord gevonden. |
| `index.html` 10587 | `.hico-zonwolk` | 1,954 | Alleen bij het oude bord gevonden. |
| `index.html` 10588, 10589, 10590, 10602, 10653, 10654 | `.watweek` | 0,401 | Alleen bij het oude bord gevonden. |
| `index.html` 10593 | `.watcap` | 0,058 | Alleen bij het oude bord gevonden. |
| `index.html` 10594, 10595, 10607, 10673 | `.watfocus` | 0,237 | Alleen bij het oude bord gevonden. |
| `index.html` 10598 | `.watsub2` | 0,069 | Alleen bij het oude bord gevonden. |
| `index.html` 10599 | `.watmid` | 0,031 | Alleen bij het oude bord gevonden. |
| `index.html` 10600 | `.watbarh` | 0,058 | Alleen bij het oude bord gevonden. |
| `index.html` 10601 | `.watdelta` | 0,041 | Alleen bij het oude bord gevonden. |
| `index.html` 10603 | `.watwaar` | 0,059 | Alleen bij het oude bord gevonden. |
| `index.html` 10608, 10609 | `.watkop` | 0,185 | Alleen bij het oude bord gevonden. |
| `index.html` 10610 | `.watklant` | 0,024 | Alleen bij het oude bord gevonden. |
| `index.html` 10611, 10612, 10613, 10641, 10650, 10651, 10652, 10670 | `.watbreed` | 0,531 | Alleen bij het oude bord gevonden. |
| `index.html` 10614 | `.watkl` | 0,055 | Alleen bij het oude bord gevonden. |
| `index.html` 10615 | `.watwarn` | 0,039 | Alleen bij het oude bord gevonden. |
| `index.html` 10616 | `.watsub` | 0,104 | Alleen bij het oude bord gevonden. |
| `index.html` 10620 | `.hzon` | 0,114 | Alleen bij het oude bord gevonden. |
| `index.html` 10622 | `.watklrow` | 0,081 | Alleen bij het oude bord gevonden. |
| `index.html` 10623, 10624 | `.watres` | 0,208 | Alleen bij het oude bord gevonden. |
| `index.html` 10625 | `.watpc` | 0,056 | Alleen bij het oude bord gevonden. |
| `index.html` 10628 | `.watlon` | 0,058 | Alleen bij het oude bord gevonden. |
| `index.html` 10629 | `.watuitk` | 0,153 | Alleen bij het oude bord gevonden. |
| `index.html` 10630 | `.watlead` | 0,073 | Alleen bij het oude bord gevonden. |
| `index.html` 10631 | `.watcard` | 0,052 | Alleen bij het oude bord gevonden. |
| `index.html` 10632, 10633 | `.watc4` | 0,107 | Alleen bij het oude bord gevonden. |
| `index.html` 10634, 10635, 10636, 10637 | `.watc` | 0,478 | Alleen bij het oude bord gevonden. |
| `index.html` 10638, 10639 | `.watmach` | 0,190 | Alleen bij het oude bord gevonden. |
| `index.html` 10642, 10643, 10644, 10645, 10646 | `.watdot` | 0,525 | Alleen bij het oude bord gevonden. |
| `index.html` 10647 | `.watleeg` | 0,021 | Alleen bij het oude bord gevonden. |
| `index.html` 10648, 10649 | `.watinp` | 0,198 | Alleen bij het oude bord gevonden. |
| `index.html` 10655 | `.watmidt` | 0,043 | Alleen bij het oude bord gevonden. |
| `index.html` 10657 | `.watuith` | 0,073 | Alleen bij het oude bord gevonden. |
| `index.html` 10667, 10668 | `.watmenu` | 0,113 | Alleen bij het oude bord gevonden. |
| `index.html` 10669 | `.watlees` | 0,043 | Alleen bij het oude bord gevonden. |

## Andere stijlen

Hier is per naam de losse CSS-regel gemeten. Bij elke regel ontbreekt een tweede vindplaats van de klassenaam in de onderzochte bestanden.

| Plek | Naam | kB | Waarom mogelijk overbodig |
|---|---|---:|---|
| `games/breekt-de-muur.html` regel 312 | `.bdm-visitor-id` | 0,224 | De stijl voor de bezoekerscode staat er nog. De bijbehorende klasse ontbreekt in het spel. |
| `games/zonne-runner.html` regel 295 | `.sdr-visitor-id` | 0,222 | De stijl voor de bezoekerscode staat er nog. De bijbehorende klasse ontbreekt in het spel. |
| `groove/index.html` regel 610 | `.milestone-icon` | 0,135 | Geen element of script gevonden dat deze klasse gebruikt. |
| `index.html` regel 176 | `.testband` | 0,172 | Geen element of script gevonden dat deze klasse gebruikt. |
| `index.html` regel 218 | `.dcgrid3` | 0,076 | Geen element of script gevonden dat deze klasse gebruikt. |
| `lifestyle/index.html` regel 325 | `.mring` | 0,062 | Geen element of script gevonden dat deze klasse gebruikt. |
| `lifestyle/index.html` regel 338 | `.wtime` | 0,077 | Geen element of script gevonden dat deze klasse gebruikt. |
| `lifestyle/index.html` regel 344 | `.burng` | 0,043 | Geen element of script gevonden dat deze klasse gebruikt. |
| `lifestyle/index.html` regel 361 | `.moodrow` | 0,081 | Geen element of script gevonden dat deze klasse gebruikt. |
| `wat-als/index.html` regel 49 | `.start-brand` | 0,109 | Geen element of script gevonden dat deze klasse gebruikt. |
| `wat-als/index.html` regel 54 | `.type-l1` | 0,086 | Geen element of script gevonden dat deze klasse gebruikt. |
| `wat-als/index.html` regel 234 | `.eq-note` | 0,023 | Geen element of script gevonden dat deze klasse gebruikt. |
| `wat-als/index.html` regel 302 | `.f-wacht` | 0,088 | Geen element of script gevonden dat deze klasse gebruikt. |
| `wat-als/index.html` regel 331 | `.h-sub` | 0,058 | Geen element of script gevonden dat deze klasse gebruikt. |
| `wat-als/index.html` regel 352 | `.pbar` | 0,072 | De voortgangsbalk en de vulling komen alleen in de CSS voor. De gebruikte klasse `tipbar` heeft een andere naam. |
| `wat-als/index.html` regel 353 | `.pbar-fill` | 0,081 | De voortgangsbalk en de vulling komen alleen in de CSS voor. De gebruikte klasse `tipbar` heeft een andere naam. |
| `wat-als/index.html` regel 371 | `.q-txt` | 0,064 | Geen element of script gevonden dat deze klasse gebruikt. |
| `wat-als/index.html` regel 386 | `.srow-acts` | 0,042 | Geen element of script gevonden dat deze klasse gebruikt. |
| `wat-als/index.html` regel 392 | `.steps-leg` | 0,098 | Geen element of script gevonden dat deze klasse gebruikt. |
| `wat-als/index.html` regel 408 | `.webcam-times` | 0,050 | Geen element of script gevonden dat deze klasse gebruikt. |
| `wat-als/index.html` regel 409 | `.wtime-pill` | 0,148 | Geen element of script gevonden dat deze klasse gebruikt. |
| `wat-als/index.html` regel 428 | `.srow-ttl` | 0,026 | Geen element of script gevonden dat deze klasse gebruikt. |
| `wat-als/index.html` regel 792 | `.start-benefit` | 0,099 | Geen element of script gevonden dat deze klasse gebruikt. |

## Hele bestanden

Geen volledig bestand kon ik met voldoende zekerheid als overbodig aanwijzen. Dit zijn de belangrijkste twijfelgevallen.

| Plek | Naam | kB | Waarom mogelijk overbodig |
|---|---|---:|---|
| `film/` | `vergelijk.html` | 2,532 | Geen inkomende link gevonden. De toelichting op regel 6 vraagt de opnamen ter vergelijking te bewaren. Mogelijk een rechtstreekse link voor intern gebruik. |

Ook de posterbronnen, controlescripts en vertaalbestanden blijven buiten de opruimlijst. De posters worden los geopend om afbeeldingen te maken. Het controlescript voor de leefstijlgegevens is bedoeld voor Node. De site stelt de namen van vertaalbestanden in onder meer de hoofdsite, Workshops en Runners tijdens het gebruik samen.

## Overgeslagen vragen in ronde 1 van 0.422

Deze lijst hoort bij opdracht 48.4. De nummers zijn de vaste vraagnummers in `index.html`. Ook de bijbehorende Engelse teksten en antwoordkeuzes staan er nog. De normale route door `walk()` toont deze vragen niet. Oude antwoorden kunnen nog naar deze nummers verwijzen.

| Vraag | Tekst die in de bron staat | Waarom overgeslagen |
|---|---|---|
| 248 | Wat is jouw Data Collector-code? Uitleg over de aanmelding, invoerveld en ‘Ik heb nog geen code’. | De route springt naar 24. |
| 249 | Wat is de code van de vrouw? (geen naam) | De voorwaarde geeft altijd onwaar terug. |
| 250 | Wat is de erfcode? (geen naam) | De voorwaarde geeft altijd onwaar terug. |
| 252 | Op welk deel van de dag vult ze de vragenlijst in? | De route gaat direct naar de volgende vraag. |
| 258 | Op welk toestel vulde ze in? | De route gaat direct naar de volgende vraag. |
| 262.8 | Dezelfde vraag over de Data Collector-code als bij 248, nu bij de prijslijst. | De route springt naar de sectiekeuze bij 262.9. |
| 307.7 | Verkoopt iemand eten bij de poort van deze binnenplaats? Ook de uitleg over binnen koken, buiten verkopen en niets toezeggen. | De route gaat direct naar de volgende vraag. |
