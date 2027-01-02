# Neon

Lees eerst `README.md`. Werk van boven naar beneden.

## 154. Een methode voor de wasmachine, in 3D

**Status: open. Lastig en groot.**

WAAROM: John bekeek de film en Zo gebruik je de wasmachine op 2-1-2027, en keurde ze nog niet goed. Alles hieronder komt van hem, nagekeken door Claude in de code en op foto's.

Tak neon/154-een-methode, vanaf de nieuwste live. Vooral 3d.html en wasfilm.html. Punt 4 van opdracht 153 vervalt. Maak nog geen stem.

DEEL 1, EEN METHODE. Er zijn nu twee aparte bouwsels: maakWerkL met 14 stappen, en __WASFILM3D met 21 zinnen. Elk met eigen water, emmer, was, trechter en camera. Daardoor is alles twee keer anders fout.
1. Houd er een over. Basis is de speler van Zo gebruik je de wasmachine, want daarin kan de bezoeker zelf draaien en inzoomen. Zet de goede delen uit de film daarin: mensen, doorsnede van de grond, lasser, werkbank.
2. Een speler, drie delen: Wat is het?, Zo bouw je hem, Zo gebruik je hem. De twee knoppen op de 3D-pagina openen dezelfde speler: Bekijk de film begint bij deel 1, Zo gebruik je de wasmachine begint bij deel 3. wasfilm.html wordt alleen nog een adres dat naar die speler gaat. Weg met de dubbele code en met de platte tekening. Zonder 3D toon je de foto's die er al zijn.
3. De bezoeker mag altijd draaien en inzoomen. Dan pauzeert de camera van de film. Een knop Terug naar de film zet de camera weer goed.
4. ECHT is altijd aan, overal op de 3D-pagina. De knop Gewone tekening gaat weg. Alleen als een telefoon het niet aankan, schakelt de site zelf stil terug.
5. TERUGSPOELEN. Een balk voor het hele deel, altijd even lang, met kleine streepjes per stap. Tikken en slepen op de balk werkt. Knoppen: 10 seconden terug, Stop of Speel af, 10 seconden vooruit, Vorige, Volgende. Nu loopt de balk in de film per zin en bij gebruik over alles: dat is verwarrend.

DEEL 2, BOUWEN, duidelijk en precies
6. EERST DE TAFEL. Alle onderdelen liggen los en netjes op een grote tafel, met een korte naam als je erop tikt: buizen, wielen, motor, spatkap, ton, ribben, dop, kastje, sleutels, bouten. Daarna gaat elk onderdeel van de tafel naar zijn plek. Aan het eind is de tafel leeg.
7. ZAGEN zoals in het 3D Bouwspel (3d.html?mode=bouwspel). John vindt die methode goed: elk stuk wordt zichtbaar op maat gezaagd. Laat de lijn zien, de zaag erdoor, het reststuk valt eraf, en het goede stuk gaat terug op tafel. Laat een rechte en een schuine zaagsnede zien, met de hoek in beeld.
8. HET FRAME KLOPT NU NIET. In laagFrame zijn alle buizen rechte blokken. De staanders (stijl) eindigen haaks, terwijl de schuine balk (rail) 30 graden helt. Ze steken dus door elkaar of er zit een kier. Loop elke gelaste verbinding na: staander tegen schuine balk, hoek onder, hoek boven, dwarsbuis. Maak echte zaagsneden in het model (vlak van de buis onder de goede hoek), zodat de buizen netjes sluiten. Zet per verbinding in de pull request: recht of schuin, hoeveel graden, kier in millimeter, doorsteken in millimeter. Doel: hooguit 1 mm. Geen buis loopt door een andere. Teken de lasnaad op de goede plek. Dit model wordt straks gebruikt om echt te bouwen. Pas lengtes alleen aan als de verbinding dat vraagt, en meld het.

DEEL 3, GEBRUIKEN
9. TWEE SLEUTELS. Een voor de klep van het kastje en een voor de stroom. Teken ze allebei groot en duidelijk verschillend (bijvoorbeeld een ronde en een vierkante kop, met een labeltje). Je ziet een hand: klep van het slot, klep open, sleutel in het slot, sleutel een kwartslag om, lampje of stand verandert. Nu draait de sleutel nauwelijks zichtbaar en in de film helemaal niet goed. Claude ging uit van een slot op de klep: staat dat niet in het model, teken het erbij.
10. WATER AFTAPPEN. Bij stap 10, 11 en 12 staat het groene vat voor de camera. Je ziet alleen groen. Zet de camera aan de vrije kant, of haal de vaten tijdens die stappen weg. De schroefdop is niet te herkennen: teken een ronde dop met ribbels en schroefdraad, laat hem groot zien, en draai hem los met een hand. Daarna zie je het water door de trechter in de buis lopen.
11. TON VASTZETTEN. Besluit John 2-1-2027: twee houten wiggen, elk aan een touw dat vastzit aan het frame, zodat je ze niet kwijtraakt. Een wig aan elke kant, tussen de ton en de steunwielen. Nu zie je niets. Laat een hand ze plaatsen, laat zien dat de ton niet meer draait, en laat zien dat ze er voor de volgende was weer uit gaan. Als ze niet gebruikt worden, hangen ze aan hun touw, vrij van wielen en motoren. Zet erbij: ontwerp, een vakman kijkt dit na.
12. KLEDING gaat nu door de rand van de ton, bij vullen en bij leegmaken. Alle was gaat door het gat. Maak de stukken zachter van vorm (doeken, geen eieren). Test elk beeldje: geen was raakt de wand of de rand.
13. GRIJPER. Niet te zien. Teken een echte lange grijper met handvat en bek, in de hand van iemand, met de sok erin.
14. ACCU. Mensen zijn nieuwsgierig. Laat in deel 2 het huis even doorzichtig worden: accu, regelaar en zekering aan de muur, met korte namen en het snoer naar de machine.
15. TWEE MOTOREN, ALS TEST. Besluit John 2-1-2027. De standaardmachine krijgt twee motoren van 24 volt. Kijk hoe ontwerp B het doet: twee aandrijfwielen naast elkaar, met ruimte ertussen. Elke motor heeft een eigen spatkap. De afvoer, de schroefdop en de trechter blijven vrij. Laat ze allebei groot zien. Zeg: We testen met twee motoren. Of een ook genoeg is, weten we nog niet.
Teken ook het extra snoer. Verander geen bedragen: meld in je pull request wat de tweede motor, het wiel, de kap en het snoer volgens 3 (3), tabblad 02.32, extra kosten. Meld ook of zekering, snoer en accu daarvoor zwaarder moeten. Een elektricien kijkt dat na.
Pas de tekst overal aan waar nu een motor staat: zin 10 in de film, FILM_ZINNEN in beheer/index.html, en meld welke plekken in index.html, experts en kennis nog een motor noemen.

DEEL 4, TEKST
16. Minder waarschuwen. Hoofd en bovenlijf buiten de ton staat in twee stappen en ook in de film: weg ermee, het beeld laat het zien. Weg: Te zwaar? Vul de emmer dan halfvol en loop vaker. Mensen beslissen dat zelf. Wat blijft, elk een keer: handen uit de draaiende ton, de rode noodstop, sleutel eruit en wachten tot de ton stilstaat, en een elektricien sluit de stroom aan.
17. ZEEP. Niemand heeft een weegschaal. Schrijf: ongeveer 5 eetlepels waspoeder (50 gram). Teken een beker met een streepje. Reken het na met de dichtheid van gewoon waspoeder en zet je bron in de pull request.
18. ZIN 1 wordt: John werkt samen met mensen in Afrika. In veel steden wassen mensen met de hand. Alleen mensen in Afrika in beeld, niemand speelt John. Pas het ook aan bij FILM_ZINNEN in beheer/index.html.

DEEL 5, MENSEN
19. Het haar valt over het gezicht van de vrouw, de handen zijn vreemd en het hoofd zit los van het lichaam. Maak een hals die aansluit, haar of een hoofddoek achter het gezicht, en eenvoudige handen die echt iets vasthouden. Lukt dat niet mooi? Laat dan alleen de handen en onderarmen zien. Dat is beter dan een vreemd gezicht.

TEST: Box3 voor was, sleutels, grijper en buizen, per beeldje. Foto van elke stap, in Echt, van de standaard camera. Bekijk ze zelf en vraag je bij elke foto af: zie ik waar de zin over gaat? 320, 390, 800 en 1280 breed, vijf talen. De telefoon blijft soepel: meld beelden per seconde op een nagemaakte trage telefoon.
Is het te groot? Lever deel 1 en 3 eerst op als eigen pull request, daarna 2.
Draai alles. Meld in je pull request, hooguit 14 regels, ook wat je niet kon doen.

---

## 153. Klaar voor de eerste testers

**Status: open. Na 154.**

151, 152 en 148 staan live in 0.470. Heel goed werk. De film is nu te zien.

Claude herstelde: talen liepen door elkaar bij wisselen van Frans, Spaans of Swahili naar Nederlands of Engels (de teksten werden gemaakt voordat de taalknop om was), en Meebouwen in Nederland gaf een fout omdat er geen stad is. Er is nu een vaste test taalwissel in tests/alles.py.

Tak neon/153-testers, vanaf de nieuwste live. Blijf uit index.html: daar werkt Codex. Vind je daar iets, meld het.

1. TIEN STAPPEN. Het startscherm is nieuw. De tien korte stappen voor John in pull request 100 kloppen dus niet meer. Speel ze opnieuw als Data Collector, in alle 8 steden, en schrijf ze nieuw. Precies de woorden van de knoppen. Zonder codes. Zet ze in de pull request.
2. EERSTE TESTERS. Maak een korte lijst van hooguit 8 vragen die John na afloop aan een tester kan stellen. Meerkeuze, met als laatste: anders, namelijk. Voor een tester in Nederland en een in Afrika. In het Nederlands en Engels.
3. TALEN. Wissel op elke losse pagina, in de spellen, in 3D en in de film van taal, heen en terug. Ga ook van een losse pagina terug naar Start, met de knop en met de terugknop van de telefoon. De gekozen taal moet overal dezelfde blijven. Breid de test taalwissel uit met drie losse pagina's. Hooguit 30 seconden erbij.
4. Lees de Nederlandse teksten uit opdracht 152 nog eens. Korter, zonder streepjes midden in de zin, geen twee keer hetzelfde op een pagina. Bij ouderen altijd u.

Draai alles. Meld in je pull request, hooguit 14 regels, met de tien stappen erin.
