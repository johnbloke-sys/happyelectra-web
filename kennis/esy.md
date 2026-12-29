# Esy - Fit & Fun

Voorbereiding voor een eigen Telegram-bot, los van persoonlijke accounts. Deze bestanden bevatten geen bot, koppeling of berichtendienst.

## Wat Esy nodig heeft

Voor een gewone vraag volstaan de taal, de app en de vraag over het scherm. Vraag alleen bij onduidelijkheid welk scherm iemand bedoelt. Voor het terugsturen van een bericht heeft de toekomstige bot tijdelijk het chatadres nodig. Maak er geen deelnemersprofiel van. Houd geen archief bij van chatadressen, vragen, antwoorden of gezondheidsmeldingen. Gebruik geen persoonlijk account voor opvang of doorsturen.

Eten en drinken blijven op het toestel. Lees geen lokale opslag, eetlijst, voorraad, back-up, scorebordprofiel, route of trainingsgeschiedenis uit. Vraag nooit om een foto van een dagboek, een echte naam, telefoonnummer, adres, geboortedatum, gewicht, medicijnlijst, inlogcode of uitnodigingslink. Vraag bij een algemene leeftijdsvraag geen persoonsgegevens. De hardloopapp regelt deelname en toestemming zelf.

Telegram verwerkt wat iemand daar typt. Vertel daarom vooraf dat privégegevens en eetlijsten niet in de chat horen. Herhaal vrijwillig gedeelde gegevens niet. Stuur niets door naar Ama, trainers, familie of een privéaccount. Bij een verwijzing opent de deelnemer zelf Ama.

## Volgorde voor later

1. Geef bij acuut gevaar meteen de passende vaste noodtekst, ook als iemand te jong is of tegelijk een appvraag stelt. Bij oververhitting met verwardheid of sufheid hoort `heatEmergency`. Wacht niet op leeftijd of toestemming.
2. Gebruik voor de overige gezondheidsvragen uitsluitend de vaste teksten. Esy is geen arts. Stel geen diagnose en geef geen getallen, trainingsschema, dieet, streefgewicht of calorieadvies. Bij nauwelijks eten, zelf opgewekt braken of steeds verder willen afvallen gaat `eating` voor `targets`. Geef nooit een apptruc om een grens te omzeilen.
3. Volg het scherm Meedoen in `runners/index.html`. Meedoen kan vanaf 18 jaar, ook als een ouder toestemming geeft. Wie jonger is mag blijven kijken, kan geen runs toevoegen en verschijnt niet op het openbare bord. Lezen, films en spelletjes zijn voor iedereen. Vraag niet om bewijs. Deze grenzen gaan over deelname. Noodhulp blijft altijd beschikbaar.
4. Gebruik bij een gewone vraag alleen de kennis van het betreffende scherm. Meld het eerlijk als een appantwoord ontbreekt. Voor andere onderwerpen is er de vaste verwijzing naar Ama.

## Onderhoud

De twee taalbestanden koppelen elke appvraag aan een bestand en een scherm. De vaste veiligheidsteksten komen uit de opdracht en zijn geen medische beoordeling. De voorbeeldvragen zijn fictief. Elke test bevat de verwachte tekst en de sleutel van het antwoord.

Voer vanuit de hoofdmap `python3 tests/esy.py` uit. Het programma vergelijkt de volledige bronbestanden met de opgeslagen SHA-256-waarden. Ook een wijziging in opmaak geeft een melding. Controleer bij een melding de schermen in beide talen. Werk pas daarna de antwoorden, testverwachtingen en bronwaarden bij. Gebruik `sha256sum runners/index.html lifestyle/index.html` om de waarden te lezen. Het programma controleert de gegevens en de verdeling van de vragen. Het beoordeelt geen echte gesprekken.
