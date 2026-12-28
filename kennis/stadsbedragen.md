# Welke bedragen veranderen mee met de stad?

De laatste 72 regels van [stadsbedragen.csv](stadsbedragen.csv) zijn de negen apparaatregels van de Nederlandse prijslijst per stad. Ze bevatten de getoonde bedragen, inclusief afronding. De regels erboven zijn invoerwaarden, geen extra betalingen. Bij een bronbedrag in cedi blijft de oorspronkelijke waarde staan. De rekenmachine kan bij eigen invoer andere uitkomsten geven.

- **Eigen stadsgegeven** betekent dat de site een stadsrecord gebruikt. Dat kan nog een aanname zijn. De taakkaart rekent met lokale minutenvergoedingen, data, vervoer en afronding. Het bedrag in euro volgt uit de koers. De keuzeknoppen van de kraam zijn suggesties.
- **Omgerekend uit Kumasi** betekent dat een bronbedrag uit Ghana wordt gebruikt. Dit geldt onder meer voor de huur per teil, de pers en de kookpakketten. De voortgang in Mijn werkplek gebruikt een aparte factor per stad op oude basisbedragen. Dat is geen afrekening per afgeronde taak.
- **Algemeen in euro** geldt onder meer voor de weekbijdrage voor de Naai-Hub, de losse binnenpan en de huur van het kraampaneel. De bouwprijs van een naai-hub is een aparte landenraming. Voor Dakar en Conakry gebruikt de prijslijst de band van alle beschikbare landen.

## Waar blijft Kumasi zichtbaar?

In index.html noemt HE_TEILPRIJS bij de vraag over betalen per teil de cedi naast de euro. Vraag 183 doet dat ook. De tekst bij de bouwkosten, het voorbeeld van twee wasvrouwen met de pers en de voorbeelden in kennis/nl.txt onder Bedragen voor Kumasi en Prijzen in Kumasi zijn plaatsgebonden. Bij bouwen en beheer kan wB buiten Kumasi aangeven dat marktmetingen nog moeten volgen.

## Zonder stad

De rekenmachine start met city op kumasi en cityPicked uit. cityCfg, de vragenlijst via stad(), dcS() en munt() en de terugval bij een onbekende stadsnaam in steden.js gebruiken Kumasi. De pagina met betaalde taken vraagt eerst een stad. De prijslijst toont zonder keuze euro’s en voor de Data Collector een bereik. In wat-als/index.html is Kumasi ook het standaardjaar.

## Grenzen

Dit is een momentopname van de centrale bronnen, taakbedragen en prijslijst. Een eigen antwoord, aantal porties, koers of gekozen scenario levert geen vast schermbedrag op. De lijst dekt niet iedere tekst in verhalen, spellen of oude voorbeelden. De HTML-scan van vergelijk.cjs meldt ook getallen in commentaar en vertalingen die handmatige controle vragen.
