/* posts/posts.js — bronlijst voor de reeks posts op het startscherm.
   Een nieuwe post is één nieuwe regel (object) in window.HE_POSTS, zonder ander werk.
   Elk bedrag en aantal komt uit rekenhart.js, steden.js of kas.js via het data-object d.
   Geen vaste bedragen, geen namen van mensen behalve John (en Ama als sitehulp),
   geen plaatsnamen voordat iemand een stad koos, en geen beloftes. */
window.HE_POSTS = [
  {
    id: 'koker-werkt',
    soort: 'beeld',
    svg: 'koker',
    cat: 'machines',
    kop: { nl: 'Dit werkt al: elektrisch koken', en: 'This works already: electric cooking' },
    tekst: {
      nl: 'Enkele gezinnen koken al met onze rijstkoker met draaiknop voor hard en zacht. De andere machines moeten we nog bouwen.',
      en: 'A few families already cook with our rice cooker with a knob for high and low heat. We still have to build the other machines.'
    },
    knop: { nl: 'Bekijk wat al werkt', en: 'See what works already' },
    naar: 'ontwerp/'
  },
  {
    id: 'geld-kas',
    soort: 'getal',
    cat: 'geld',
    getal: function(d, l) {
      return {
        waarde: d.eur(d.kas.over, l),
        sub: l === 'nl'
          ? 'nog over op ' + d.kas.datum
          : 'still left on ' + d.kas.datum
      };
    },
    kop: { nl: 'Hoeveel geld is er nu?', en: 'How much money is there now?' },
    tekst: function(d, l) {
      return l === 'nl'
        ? 'Er is ' + d.eur(d.kas.ontvangen, l) + ' binnengekomen en ' + d.eur(d.kas.uitgegeven, l) + ' uitgegeven. Vergoedingen voor mensen staan altijd voor materiaal.'
        : d.eur(d.kas.ontvangen, l) + ' has been received and ' + d.eur(d.kas.uitgegeven, l) + ' has been spent. Fees for people always come before materials.';
    },
    knop: { nl: 'Bekijk het geldplan', en: 'See the money plan' },
    naar: '#donate'
  },
  {
    id: 'taak-wat',
    soort: 'beeld',
    svg: 'taak',
    cat: 'taken',
    kop: { nl: 'Betaalde taken in je eigen buurt', en: 'Paid tasks in your own area' },
    tekst: function(d, l) {
      return l === 'nl'
        ? 'Zoek geschikte plekken of vraag prijzen op, in ' + d.stedenAantal + ' steden. Voor iedereen vanaf 18 jaar, en je ziet de vergoeding vooraf.'
        : 'Look for suitable places or check prices, in ' + d.stedenAantal + ' cities. For anyone aged 18 and over, and you see the fee in advance.';
    },
    knop: { nl: 'Bekijk de taken', en: 'See the tasks' },
    naar: '#earn'
  },
  {
    id: 'john-film',
    soort: 'film',
    svg: 'film',
    cat: 'john',
    kop: { nl: 'Wat doen wij? In 1 minuut', en: 'What do we do? In 1 minute' },
    tekst: function(d, l) {
      return l === 'nl'
        ? 'Ik ben John. Ik wil samen met mensen in ' + d.stedenAantal + ' steden machines op zonnestroom bouwen. Kijk je even mee?'
        : 'I am John. I want to build solar-powered machines together with people in ' + d.stedenAantal + ' cities. Will you have a look?';
    },
    knop: { nl: 'Start de film (~1,2 MB)', en: 'Start the film (~1.2 MB)' },
    naar: '#film'
  },
  {
    id: 'veilig-schok',
    soort: 'groot',
    cat: 'veiligheid',
    kop: { nl: 'Voel je een tikje stroom?', en: 'Do you feel a tingle of electricity?' },
    tekst: {
      nl: 'Laat meteen los en houd anderen weg. Zet de stroom uit bij de zekering en bel een elektricien.',
      en: 'Let go straight away and keep others away. Switch off power at the fuse and call an electrician.'
    },
    knop: { nl: 'Lees de veiligheidsregels', en: 'Read the safety rules' },
    naar: '#rules'
  },
  {
    id: 'wassen-teil',
    soort: 'getal',
    cat: 'machines',
    getal: function(d, l) {
      return {
        waarde: d.wasHuurTekst(l),
        sub: l === 'nl' ? 'schatting per teil was' : 'estimate per tub of laundry'
      };
    },
    kop: { nl: 'Wassen per teil op zonnestroom', en: 'Washing per tub on solar power' },
    tekst: {
      nl: 'De zonne-wasmachine moeten we nog bouwen. We schatten de huur per teil, zonder dat iemand een machine hoeft te kopen.',
      en: 'We still have to build the solar washing machine. We estimate the rent per tub, without anyone having to buy a machine.'
    },
    knop: { nl: 'Bekijk de wasmachine in 3D', en: 'See the washing machine in 3D' },
    naar: '3d.html#was'
  },
  {
    id: 'vraag-was',
    soort: 'vraag',
    cat: 'vraag',
    kop: { nl: 'Vraag aan jou', en: 'Question for you' },
    tekst: {
      nl: 'Wat moet een wasmachine op zonnestroom volgens jou zeker kunnen? We moeten hem nog bouwen, dus jouw idee helpt nu het meest.',
      en: 'What should a solar washing machine definitely be able to do? We still have to build it, so your idea helps most right now.'
    },
    knop: { nl: 'Stuur jouw idee', en: 'Send your idea' },
    naar: '#contact'
  },
  {
    id: 'naaien-zon',
    soort: 'beeld',
    svg: 'naaien',
    cat: 'machines',
    kop: { nl: 'Naaien op één zonnepaneel', en: 'Sewing on one solar panel' },
    tekst: function(d, l) {
      return l === 'nl'
        ? 'Eén paneel en accu voor ' + d.naaiPlekken + ' kleermakers op hun eigen gietijzeren machine, geschat op ' + d.eur(d.naaiLaag, l) + ' tot ' + d.eur(d.naaiHoog, l) + ' per week. Deze hub moeten we nog bouwen.'
        : 'One panel and battery for ' + d.naaiPlekken + ' tailors on their own cast-iron machines, estimated at ' + d.eur(d.naaiLaag, l) + ' to ' + d.eur(d.naaiHoog, l) + ' a week. We still have to build this hub.';
    },
    knop: { nl: 'Bekijk de Solar Naai-Hub', en: 'See the Solar Sewing Hub' },
    naar: '3d.html#naai'
  },
  {
    id: 'voeding-dagboek',
    soort: 'beeld',
    svg: 'voeding',
    cat: 'voeding',
    kop: { nl: 'Houd je eten en water bij', en: 'Track your food and water' },
    tekst: {
      nl: 'In de voedingsapp schrijf je rustig op wat je eet en drinkt. Alles blijft op je eigen telefoon, zonder account.',
      en: 'In the nutrition app you quietly note what you eat and drink. Everything stays on your own phone, with no account.'
    },
    knop: { nl: 'Open de voedingsapp', en: 'Open the nutrition app' },
    naar: 'lifestyle/'
  },
  {
    id: 'spel-muur',
    soort: 'beeld',
    svg: 'muur',
    cat: 'spelen',
    kop: { nl: 'Even ontspannen: Breek de muur', en: 'Take a break: Break the Wall' },
    tekst: {
      nl: 'Speel een kort spelletje tussendoor, direct in je browser. Geen account nodig en geen reclame.',
      en: 'Play a short game in between, straight in your browser. No account needed and no adverts.'
    },
    knop: { nl: 'Speel Breek de muur', en: 'Play Break the Wall' },
    naar: 'games/breekt-de-muur.html'
  },
  {
    id: 'taak-duur',
    soort: 'groot',
    cat: 'taken',
    kop: { nl: 'Hoe lang duurt een taak?', en: 'How long does a task take?' },
    tekst: function(d, l) {
      return l === 'nl'
        ? 'Een korte tip kost ongeveer ' + d.taakKortMin + ' minuten, een bezoek ongeveer ' + d.taakBezoekMin + ' minuten. Je kiest zelf welke taak je doet.'
        : 'A short tip takes about ' + d.taakKortMin + ' minutes, a visit about ' + d.taakBezoekMin + ' minutes. You choose which task you do.';
    },
    knop: { nl: 'Kies een taak', en: 'Choose a task' },
    naar: '#earn'
  },
  {
    id: 'veilig-aardlek',
    soort: 'beeld',
    svg: 'aardlek',
    cat: 'veiligheid',
    kop: { nl: 'Veiligheid eerst: de aardlekstekker', en: 'Safety first: the RCD plug' },
    tekst: {
      nl: 'Elke Alles-Koker krijgt een eigen aardlekstekker die de stroom uitzet bij lekstroom. Een elektricien meet eerst of ze goed werken.',
      en: 'Each All-Cooker gets its own RCD plug that cuts power if current leaks. An electrician tests first whether they work properly.'
    },
    knop: { nl: 'Lees meer over veiligheid', en: 'Read more about safety' },
    naar: '#rules'
  },
  {
    id: 'bewegen-lopen',
    soort: 'beeld',
    svg: 'lopen',
    cat: 'spelen',
    kop: { nl: 'Hardlopen op je eigen tempo', en: 'Running at your own pace' },
    tekst: {
      nl: 'In de hardloop-app houd je je eigen loopjes bij. Anderen zien op het scorebord alleen je bijnaam, je land of stad en je loopjes.',
      en: 'In the running app you keep track of your own runs. On the scoreboard others only see your nickname, your country or city and your runs.'
    },
    knop: { nl: 'Open de hardloop-app', en: 'Open the running app' },
    naar: 'runners/'
  },
  {
    id: 'taak-vergoeding',
    soort: 'getal',
    cat: 'taken',
    getal: function(d, l) {
      return {
        waarde: d.taakVergoedingTekst(l),
        sub: l === 'nl' ? 'voorbeeld: 9 taken, samen ' + d.halveDagMin + ' minuten' : 'example: 9 tasks, ' + d.halveDagMin + ' minutes in total'
      };
    },
    kop: { nl: 'Een halve dag op pad', en: 'Half a day on the road' },
    tekst: {
      nl: 'Meedoen kost je nooit geld en we vragen nooit om je pincode. Je ziet het precieze bedrag voordat je begint.',
      en: 'Taking part never costs you money and we never ask for your PIN. You see the exact amount before you start.'
    },
    knop: { nl: 'Bekijk de vergoedingen', en: 'See the fees' },
    naar: '#earn'
  },
  {
    id: 'ama-helpt',
    soort: 'beeld',
    svg: 'ama',
    cat: 'ama',
    kop: { nl: 'Heb je een vraag? Vraag het Ama', en: 'Have a question? Ask Ama' },
    tekst: {
      nl: 'Ama wijst je snel de weg op deze site en legt uit wat al werkt en wat we nog moeten bouwen. Je vindt Ama bovenaan het startscherm.',
      en: 'Ama quickly shows you around this site and explains what works already and what we still have to build. You find Ama at the top of the home screen.'
    },
    knop: { nl: 'Vraag het Ama', en: 'Ask Ama' },
    naar: '#ama'
  },
  {
    id: 'geld-plan',
    soort: 'beeld',
    svg: 'plan',
    cat: 'geld',
    kop: { nl: 'Drie sporen naast elkaar', en: 'Three tracks side by side' },
    tekst: function(d, l) {
      return l === 'nl'
        ? 'We gebruiken giften voor betaalde taken, ' + d.gezinAantal + ' gezinnen met een Alles-Koker Start (' + d.eur(d.ak5Eur, l) + ', schatting) en de eerste binnenplaats (' + d.eur(d.plaatsEur, l) + ', schatting). Het is een plan, geen belofte.'
        : 'We use gifts for paid tasks, ' + d.gezinAantal + ' families with an All-Cooker Start (' + d.eur(d.ak5Eur, l) + ', estimate) and the first compound (' + d.eur(d.plaatsEur, l) + ', estimate). It is a plan, not a promise.';
    },
    knop: { nl: 'Lees het plan op Doneren', en: 'Read the plan on Donate' },
    naar: '#donate'
  },
  {
    id: 'pensioen-mee',
    soort: 'beeld',
    svg: 'pensioen',
    cat: 'pensioen',
    kop: { nl: 'Met pensioen? Doe rustig mee', en: 'Retired? Join at your own pace' },
    tekst: {
      nl: 'Stuur een kaart naar een school, praat samen aan tafel of kijk de korte film. Deze pagina heeft extra grote letters.',
      en: 'Send a postcard to a school, talk together at the table or watch the short film. This page has extra large letters.'
    },
    knop: { nl: 'Naar Met pensioen? Doe mee', en: 'Go to Retired? Join in' },
    naar: 'meedoen/'
  },
  {
    id: 'school-les',
    soort: 'beeld',
    svg: 'school',
    cat: 'school',
    kop: { nl: 'Gratis les voor scholen en docenten', en: 'Free lesson for schools and teachers' },
    tekst: {
      nl: 'In 60 tot 90 minuten maken leerlingen zelf licht met gewone 1,5 volt batterijen, zonder stopcontact. Dit is een eerste versie, nog niet getest in een klas.',
      en: 'In 60 to 90 minutes learners make light themselves with ordinary 1.5 volt batteries, without a socket. This is a first version, not tested in a classroom yet.'
    },
    knop: { nl: 'Bekijk de docentenles', en: 'See the teacher lesson' },
    naar: 'workshops/docent.html'
  },
  {
    id: 'voeding-gewoon',
    soort: 'groot',
    cat: 'voeding',
    kop: { nl: 'Eén rustig overzicht per dag', en: 'One calm overview per day' },
    tekst: {
      nl: 'Zie in één oogopslag je maaltijden en glazen water van vandaag. De voedingsapp werkt ook zonder internet.',
      en: 'See today’s meals and glasses of water at a glance. The nutrition app also works without internet.'
    },
    knop: { nl: 'Naar de voedingsapp', en: 'Go to the nutrition app' },
    naar: 'lifestyle/'
  },
  {
    id: 'spel-runner',
    soort: 'beeld',
    svg: 'runner',
    cat: 'spelen',
    kop: { nl: 'Nog een spel: Zonne-Runner', en: 'Another game: Sun-Runner' },
    tekst: {
      nl: 'Spring over hindernissen en verzamel zonlicht in dit snelle spel. Werkt gewoon op je telefoon.',
      en: 'Jump over obstacles and collect sunlight in this quick game. Works straight on your phone.'
    },
    knop: { nl: 'Speel Zonne-Runner', en: 'Play Sun-Runner' },
    naar: 'games/zonne-runner.html'
  },
  {
    id: 'gezinnen-start',
    soort: 'beeld',
    svg: 'gezinnen',
    cat: 'geld',
    kop: { nl: 'Vijf gezinnen beginnen één voor één', en: 'Five families start one by one' },
    tekst: function (d, l) {
      return l === 'nl'
        ? 'We starten niet alles tegelijk. Eerst test één gezin de Alles-Koker Start, daarna pas het volgende, tot ' + d.gezinAantal + ' gezinnen samen (' + d.eur(d.ak5Eur, l) + ', schatting incl. aardlekstekker).'
        : 'We do not start everything at once. First one family tests the All-Cooker Start, then the next, up to ' + d.gezinAantal + ' families in total (' + d.eur(d.ak5Eur, l) + ', estimate incl. RCD plug).';
    },
    knop: { nl: 'Bekijk het geldplan', en: 'See the money plan' },
    naar: '#donate'
  },
  {
    id: 'elektra-check',
    soort: 'beeld',
    svg: 'elektra',
    cat: 'veiligheid',
    kop: { nl: 'Wat kijkt een elektricien eerst na?', en: 'What does an electrician check first?' },
    tekst: {
      nl: 'Voordat een gezin kookt, meet een elektricien het stopcontact, de bedrading en de aardlekstekker. Alleen als de meting klopt, mag de koker aan.',
      en: 'Before a family cooks, an electrician measures the socket, the wiring and the RCD plug. Only when the measurement checks out may the cooker be switched on.'
    },
    knop: { nl: 'Lees de veiligheidsregels', en: 'Read the safety rules' },
    naar: '#rules'
  },
  {
    id: 'zon-twaalf',
    soort: 'beeld',
    svg: 'zon12',
    cat: 'machines',
    kop: { nl: 'Waarom wassen rond 12 uur?', en: 'Why wash around 12 noon?' },
    tekst: {
      nl: 'Midden op de dag schijnt de zon het sterkst. De zonne-wasmachine die we nog moeten bouwen gebruikt dan direct stroom van het paneel, zodat de accu kleiner kan blijven.',
      en: 'In the middle of the day the sun is strongest. The solar washing machine we still have to build then uses power straight from the panel, so the battery can stay smaller.'
    },
    knop: { nl: 'Bekijk alle details', en: 'See all details' },
    naar: '#all-details'
  },
  {
    id: 'was-pers',
    soort: 'beeld',
    svg: 'pers',
    cat: 'machines',
    kop: { nl: 'Waslijnen en de handpers', en: 'Clotheslines and the hand press' },
    tekst: {
      nl: 'Een handpers zonder stroom drukt veel water uit natte kleren voordat ze aan de waslijn hangen. Zo droogt de was sneller in de zon. Deze pers moeten we nog bouwen en testen.',
      en: 'A hand press without power squeezes a lot of water out of wet clothes before they hang on the line. That helps laundry dry faster in the sun. We still have to build and test this press.'
    },
    knop: { nl: 'Bekijk in 3D', en: 'See in 3D' },
    naar: '3d.html#was'
  },
  {
    id: 'pan-staal',
    soort: 'beeld',
    svg: 'pan',
    cat: 'machines',
    kop: { nl: 'Een stalen pan zonder laagje', en: 'A steel pot without a coating' },
    tekst: {
      nl: 'Wij kiezen voor een dikke roestvrijstalen pan zonder antiaanbaklaag. Die krast niet stuk, laat geen losse laagjes achter in het eten en gaat jaren mee.',
      en: 'We choose a thick stainless steel pot without a non-stick coating. It does not flake into food, handles scrubbing and lasts for years.'
    },
    knop: { nl: 'Lees over de pan', en: 'Read about the pot' },
    naar: 'pan/'
  },
  {
    id: 'naaien-plek',
    soort: 'groot',
    cat: 'machines',
    kop: { nl: 'Naaien thuis of op de markt', en: 'Sewing at home or at the market' },
    tekst: {
      nl: 'Kleermakers gebruiken hun eigen gietijzeren machine en huren alleen de aansluiting op zonnestroom, thuis of bij een kleine marktplek. De Solar Naai-Hub moeten we nog bouwen.',
      en: 'Tailors use their own cast-iron machine and only rent the solar power connection, at home or at a small market spot. We still have to build the Solar Sewing Hub.'
    },
    knop: { nl: 'Bekijk de Solar Naai-Hub', en: 'See the Solar Sewing Hub' },
    naar: '3d.html#naai'
  },
  {
    id: 'bekijk-3d',
    soort: 'groot',
    cat: 'machines',
    kop: { nl: 'Draai de machines zelf in 3D', en: 'Turn the machines yourself in 3D' },
    tekst: {
      nl: 'Bekijk op je telefoon hoe de koker, de zonne-wasmachine en de naai-hub in elkaar zitten. De meeste onderdelen moeten we nog bouwen; zo zie je alvast het idee.',
      en: 'See on your phone how the cooker, solar washing machine and sewing hub fit together. We still have to build most parts; this shows the idea ahead of time.'
    },
    knop: { nl: 'Open de 3D-weergave', en: 'Open the 3D view' },
    naar: '3d.html'
  },
  {
    id: 'solliciteer-dc',
    soort: 'groot',
    cat: 'taken',
    kop: { nl: 'Meedoen als Data Collector', en: 'Join as a Data Collector' },
    tekst: {
      nl: 'Ben je 18 jaar of ouder en ken je jouw buurt goed? Je kiest zelf losse taken en ziet vooraf de vergoeding. Meedoen kost niets en we vragen nooit om je pincode.',
      en: 'Are you 18 or older and do you know your area well? You pick single tasks yourself and see the fee in advance. Joining costs nothing and we never ask for your PIN.'
    },
    knop: { nl: 'Bekijk hoe je meedoet', en: 'See how to join' },
    naar: '#earn'
  },
  {
    id: 'vergoeding-som',
    soort: 'getal',
    cat: 'taken',
    getal: function (d, l) {
      return {
        waarde: d.taakKortMin + '–' + d.taakBezoekMin + ' min',
        sub: l === 'nl' ? 'minuten × soort werk per stad' : 'minutes × type of work per city'
      };
    },
    kop: { nl: 'Zo rekenen we vergoedingen uit', en: 'How we calculate fees' },
    tekst: {
      nl: 'Elke taak heeft een geschat aantal minuten en een tarief dat past bij het soort werk en de stad. Zo zie je vooraf precies waar het bedrag vandaan komt.',
      en: 'Every task has an estimated number of minutes and a rate that matches the type of work and the city. That way you see upfront where the amount comes from.'
    },
    knop: { nl: 'Bekijk de vergoedingen', en: 'See the fees' },
    naar: '#earn'
  },
  {
    id: 'faq-vragen',
    soort: 'groot',
    cat: 'ama',
    kop: { nl: 'Veelgestelde vragen op een rij', en: 'Frequently asked questions' },
    tekst: {
      nl: 'Hoe werkt huren, wie betaalt wat, en wat werkt al echt? Op onze vragenpagina vind je korte, eerlijke antwoorden zonder kleine lettertjes.',
      en: 'How does renting work, who pays for what, and what already works? On our FAQ page you find short, honest answers with no fine print.'
    },
    knop: { nl: 'Lees de vragen', en: 'Read the questions' },
    naar: '#faq'
  },
  {
    id: 'raadsel-zon',
    soort: 'groot',
    cat: 'spelen',
    kop: { nl: 'Raadsel van de dag', en: 'Riddle of the day' },
    tekst: {
      nl: 'Ik werk het hardst om twaalf uur, ik maak geen lawaai en niemand hoeft mij te kopen. Wat ben ik? Hint: kijk maar eens omhoog.',
      en: 'I work hardest at twelve noon, I make no noise and nobody has to buy me. What am I? Hint: just look up.'
    },
    knop: { nl: 'Meer raadsels en spellen', en: 'More riddles and games' },
    naar: '#relax'
  },
  {
    id: 'spel-muziek',
    soort: 'groot',
    cat: 'spelen',
    kop: { nl: 'Maak een ritme met Solar Beat', en: 'Make a rhythm with Solar Beat' },
    tekst: {
      nl: 'Tik je eigen beat bij elkaar in ons muziekspel, direct op je telefoon. Gratis, zonder account en zonder reclame.',
      en: 'Tap together your own beat in our music game, straight on your phone. Free, with no account and no adverts.'
    },
    knop: { nl: 'Speel Solar Beat', en: 'Play Solar Beat' },
    naar: '#relax/solar-beat'
  },
  {
    id: 'lopen-maan',
    soort: 'beeld',
    svg: 'maan',
    cat: 'spelen',
    kop: { nl: 'Hardlopen in het ritme van de maan', en: 'Running to the rhythm of the moon' },
    tekst: {
      nl: 'In de hardloop-app lopen groepen van nieuwe maan naar nieuwe maan. Op het scorebord op de server staan je bijnaam, stad of land en je loopjes.',
      en: 'In the running app groups run from new moon to new moon. On the scoreboard on the server others see your nickname, city or country and your runs.'
    },
    knop: { nl: 'Open de hardloop-app', en: 'Open the running app' },
    naar: 'runners/'
  },
  {
    id: 'eten-landen',
    soort: 'groot',
    cat: 'voeding',
    kop: { nl: 'Eten uit verschillende landen', en: 'Food from different countries' },
    tekst: {
      nl: 'In de voedingsapp kies je gerechten uit onder meer Ghana, Kenia, Guinee en Nederland, of typ je je eigen maaltijd. Je gegevens blijven op je eigen telefoon.',
      en: 'In the nutrition app you pick dishes from countries including Ghana, Kenya, Guinea and the Netherlands, or type your own meal. Your data stays on your own phone.'
    },
    knop: { nl: 'Open de voedingsapp', en: 'Open the nutrition app' },
    naar: 'lifestyle/'
  },
  {
    id: 'reizen-tip',
    soort: 'groot',
    cat: 'reizen',
    kop: { nl: 'Onderweg? Bekijk de reistips', en: 'Travelling? See the travel tips' },
    tekst: {
      nl: 'Ga je op reis of bezoek je een andere stad? We verzamelden praktische tips voor onderweg op een rustige pagina.',
      en: 'Going on a trip or visiting another city? We collected practical tips for the road on a calm page.'
    },
    knop: { nl: 'Bekijk de reispagina', en: 'See the travel page' },
    naar: 'reizen/'
  },
  {
    id: 'docent-idee',
    soort: 'vraag',
    cat: 'school',
    kop: { nl: 'Idee van een docent?', en: 'Idea from a teacher?' },
    tekst: {
      nl: 'Onze batterijles van 60 tot 90 minuten is een eerste versie en nog niet in een klas getest. Welk onderdeel zou jij als docent anders aanpakken?',
      en: 'Our 60 to 90 minute battery lesson is a first version and not tested in a classroom yet. Which part would you as a teacher approach differently?'
    },
    knop: { nl: 'Bekijk de docentenles', en: 'See the teacher lesson' },
    naar: 'workshops/docent.html'
  },
  {
    id: 'bedrijf-ruilen',
    soort: 'groot',
    cat: 'geld',
    kop: { nl: 'Bedrijven kunnen ook ruilen', en: 'Companies can also barter' },
    tekst: {
      nl: 'Een bedrijf hoeft geen geld te geven om te helpen. Materiaal, werkruimte, meetapparatuur of vakkennis ruilen helpt ons net zo goed vooruit.',
      en: 'A company does not have to give money to help. Trading materials, workspace, measuring tools or technical know-how moves us forward just as much.'
    },
    knop: { nl: 'Bekijk de bedrijvenpagina', en: 'See the companies page' },
    naar: 'bedrijven/'
  },
  {
    id: 'klacht-team',
    soort: 'groot',
    cat: 'veiligheid',
    kop: { nl: 'Iets niet netjes gegaan? Meld het', en: 'Something not handled well? Tell us' },
    tekst: {
      nl: 'Heb je een klacht over een taak, een betaling of hoe er met je is omgegaan? Iemand uit ons team leest je bericht en neemt serieus contact op.',
      en: 'Do you have a complaint about a task, a payment or how you were treated? Someone from our team reads your message and follows up seriously.'
    },
    knop: { nl: 'Neem contact op', en: 'Get in touch' },
    naar: '#contact'
  },
  {
    id: 'foutje-gemeld',
    soort: 'groot',
    cat: 'ama',
    kop: { nl: 'Foutje op de site gevonden?', en: 'Spotted a mistake on the site?' },
    tekst: {
      nl: 'Zie je een kromme zin, een kapotte knop of een vreemd getal? Laat het ons kort weten. Elke melding helpt om de site duidelijker te maken.',
      en: 'Do you see an awkward sentence, a broken button or a strange number? Let us know briefly. Every note helps make the site clearer.'
    },
    knop: { nl: 'Geef een foutje door', en: 'Report a mistake' },
    naar: '#contact'
  },
  {
    id: 'nog-niet-weten',
    soort: 'groot',
    cat: 'john',
    kop: { nl: 'Wat we nog niet weten', en: 'What we do not know yet' },
    tekst: {
      nl: 'We weten nog niet precies hoeveel was per dag op een binnenplaats komt, of welke handpers het fijnst werkt. Daarom bouwen en meten we stap voor stap, zonder mooie beloftes.',
      en: 'We do not know yet how much laundry comes to a compound each day, or which hand press works best. That is why we build and measure step by step, without big promises.'
    },
    knop: { nl: 'Lees alle details', en: 'Read all details' },
    naar: '#all-details'
  }
];
