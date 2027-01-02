# Codex

Lees eerst `README.md`. Werk van boven naar beneden.

## 115. Start-up: bouwen telt mee, en het blijft rustig na de eerste tik

**Status: open. Punt 3 is lastig.**

LEES DIT EERST

Er staat intussen 0.470 live, met wijzigingen in index.html. Voeg live samen in jouw tak 115 voordat je verdergaat, en houd deze drie dingen heel:
1. In applyAll worden de taalknoppen nu als eerste gezet, voor __startTekst. Anders lopen de talen door elkaar. De vaste test taalwissel bewaakt dit.
2. dcPH werkt nu ook zonder stad. Sinds 114 gaf Meebouwen in Nederland een fout (dS van undefined). Kijk na of er meer plekken zijn die een stad verwachten die er niet is.
3. Tien scripts laden later, en dc-prijzen.js pas als het nodig is.

De zes knoppen voor Afrika zijn door John goedgekeurd. Verander daar niets aan, behalve het icoon bij de film.

DE OPDRACHT

114 staat live in 0.469. Precies de rust die John wilde.

Nieuwe tak codex/115-rust, vanaf de nieuwste live (0.469 of nieuwer). Eigen pull request. Zet niets live.

DEEL 1, TWEE BESLUITEN VAN JOHN, 2-1-2027
1. WANNEER IS EEN START-UP GESTART? Als een team van 2 of 3 mensen aan het bouwen is. Bouwen is net zoveel waard als betalende klanten. Zet dat op het scherm Een start-up beginnen, bij stap 3: Vanaf hier is jullie start-up echt gestart. Bouwen telt net zo zwaar als klanten hebben. Maak ook de veelgestelde vraag en startupHtml gelijk. Schrijf nergens dat een start-up pas telt als er klanten zijn. De zin Er draait nog geen start-up wordt: Er is nog geen start-up gestart. Overal dezelfde zin, ook in de omschrijving voor Google: No start-up has started yet: join the first ones. Zelfde zin in JSON-LD, og en twitter.
2. VAN WIE IS DE MACHINE? Altijd van het project. De start-up verhuurt hem. Zeg het op dat scherm in een korte zin, met waarom: zo heeft niemand schuld en zorgen we samen voor onderhoud. Zeg nergens dat de machine later van de start-up wordt.

DEEL 2, OOK NA DE TIK RUSTIG
3. Na Kijk wat we doen en na Meer kom je nu nog op het oude volle scherm met 46 knoppen of meer. De vraag waar je woont en alle 8 steden staan er weer, terwijl je al koos.
- Na de film: een rustig scherm met Wat werkt al?, Bekijk de machines in 3D, en Terug naar jouw keuzes.
- Meer: alleen wat nog niet op het eerste scherm stond, in 3 of 4 groepen die je open tikt (bijvoorbeeld: Geven en helpen, Fit & Fun, Over ons, Mijn werkplek). Geen steden en geen Waar woon je? meer. Wel Andere plek kiezen. Haal niets weg.
4. Op het scherm Tik op je stad staan geen knoppen voor taal en terug. Zet ze erbij, klein. Iemand die de taal niet leest, zit daar nu vast.
5. Zet op het scherm van de stad in Afrika ook de eerste zin over start-ups, kort, zonder dat de zes knoppen uit beeld gaan op 360 x 640.
6. ICONEN. De zon staat drie keer onder elkaar bij Wassen, Naaien, Koken, en twee mensen drie keer bij Zo kun je helpen. Kijk wat we doen heeft in Afrika weer het fototoestel. Gebruik onze eigen iconen die passen: teil, naaimachine, pan, hart, huis, moersleutel, driehoekje van de film.
7. VOORLEZEN. Zet bovenaan in Instellingen een grote knop Lees voor. Nu zit hij drie lagen diep.
8. Noem Zo kun je helpen voortaan Helpen of doneren. Het kruimelpad en de titel op het scherm Geven zeggen nu twee keer hetzelfde: maak het kruimelpad kort.

TEST: als bij 114, en: na elke tik op het eerste scherm zijn er hooguit 12 knoppen zichtbaar, behalve bij spellen. Vijf talen, 320 tot 1280 breed, licht en donker.
9. De werkplaats is bij jou 338 breed op een scherm van 320. Bij Claude niet. Zoek de oorzaak (waarschijnlijk een ander lettertype) en maak hem smal genoeg.
Draai python3 tests/alles.py --snel. Meld in hooguit 10 regels.

---

## 116. De startpagina lichter

**Status: wacht op 115 live. Lastig.**

WAAROM: besluit John 2-1-2027. index.html is 1,7 MB, ongeveer vier vijfde van het eerste bezoek. Dat is zwaar voor een oude telefoon.

Nieuwe tak codex/116-licht, vanaf de nieuwste live nadat 115 live staat. Eigen pull request. Zet niets live.

1. Verplaats het deel voor Data Collectors (taken, vragenlijsten, prijsvragen, werkplek) naar een eigen bestand. Het laadt pas bij Betaalde taken, Ik ben Data Collector, Mijn werkplek of een direct adres daarheen.
2. De bezoeker ziet geen verschil. Duurt laden langer dan een halve seconde, toon dan: Even laden. Lukt het niet, toon dan een knop Probeer opnieuw.
3. Wie al Data Collector is, krijgt het bestand vooraf op de achtergrond, ook voor gebruik zonder internet. Dat moet blijven werken, ook na een nieuwe versie (sw.js: meld Claude welke regel erbij moet, verander hem niet zelf).
4. Alles wat op telefoons bewaard is, blijft heel. Test met een half ingevulde taak van voor deze wijziging.
5. Verplaats alleen, herschrijf niets. Kijk of de bedragen en taken precies gelijk blijven: vergelijk voor alle 8 steden de tekst van voor en na.
6. Meet voor en na op een nagemaakte trage telefoon: kB, tijd tot het eerste beeld, tijd tot een knop werkt.

Draai python3 tests/alles.py --snel. Meld in hooguit 8 regels, ook wat je niet kon testen.
