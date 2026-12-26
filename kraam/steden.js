/* Modules van de pagina kraam/ (John 25-12-2026: alle steden tellen even zwaar; een stad erbij moet makkelijk zijn).
   EEN STAD ERBIJ = EEN REGEL ERBIJ. Verder hoeft er niets te veranderen.
     k      sleutel, gelijk aan de rest van de site (he_stad)      n  naam            m  munt
     koers  lokale munt per euro                                    rond  [grens, stap eronder, stap erboven]: altijd naar boven
     kwh    prijs van 1 eenheid stroom: [laag, gewoon, hoog]. Gewoon = de dure prijs, zodat het niet tegenvalt (John 25-12-2026)
     prijs  vier keuzeknoppen: prijs van 1 portie                   brand vier keuzeknoppen: brandstof per dag
     huur   (mag weg) eigen huur per week in euro                   af    (mag weg) eigen afspraken [titel, tekst, plaatje], vervangt KRAAM.af
   0.397: naam, munt, koers en de lage stroomprijs komen uit ../steden.js en worden onderaan ingevuld. Daar wijzigen, niet hier. Het zijn aannames.
   Hoge stroomprijs in Kampala, Kigali en Kumasi: duurste schijf met btw, uit tabblad 06.25 (25-12-2026), want samen op een meter kom je daar snel.
   De keuzeknoppen zijn geen gemeten prijzen: ze geven alleen een reeks. De verkoper kiest of vult zelf in. */
window.KRAAM={
 huur:3,        /* euro per week: paneel met twee knoppen en twee stalen pannen, voor wie eten verkoopt (John 25-12-2026: ongeveer 3 euro).
                   Rijstkokers zoekt de huurder zelf; die financieren we niet. Stalen pan: 25 euro per stuk, zit in de huur.
                   Verlengsnoer zit ook in de huur en blijft van ons, alleen voor wie bij de poort kookt (John 25-12-2026). */
 dagen:6, uren:36, panmax:40,
 nodig:[30,85], /* eenmalig in euro: tafeltje, bakken en afdak (tabblad 01.20) */
 /* per portie: stroom in eenheden, deel van de prijs voor inkopen, verpakking in euro (tabblad 01.20, aannames) */
 som:{laag:{kwh:.10,grond:.50,verp:.023},gewoon:{kwh:.15,grond:.55,verp:.023},hoog:{kwh:.20,grond:.60,verp:.038}},
 af:[["Je betaalt per week.","Dat doe je achteraf, met je telefoon. Het begint in de eerste week.","telefoon"],["Werkt het paneel niet?","Dan ruilen we het om. Dagen zonder paneel betaal je niet.","ruilen"],["Stoppen mag altijd.","Er is geen borg. Je geeft het paneel, de pannen en het snoer, als je dat gebruikt, schoon terug.","terug"],["Gaat dat bij jullie anders?","Zeg het gerust. We spreken het samen af.","praten"]],
 steden:[
  {k:"conakry", rond:[10000,100,500],kwh:[0,500,500],   prijs:[10000,15000,20000,30000],brand:[10000,20000,40000,60000]},
  {k:"dakar", rond:[1000,50,100],  kwh:[0,160,160],   prijs:[500,750,1000,1500],      brand:[500,1000,2000,3000]},
  {k:"kampala", rond:[0,500,500],    kwh:[0,920,920],prijs:[3000,5000,7000,10000],   brand:[3000,6000,12000,20000]},
  {k:"kigali", rond:[0,100,100],    kwh:[0,435,435],   prijs:[1000,1500,2000,3000],    brand:[1000,2000,4000,6000]},
  {k:"kitale", rond:[100,1,5],      kwh:[0,30,30],   prijs:[50,100,150,200],         brand:[100,200,400,600]},
  {k:"kumasi", rond:[0,1,1],        kwh:[0,2.8,2.8], prijs:[10,15,20,30],            brand:[10,20,40,60]},
  {k:"lagos", rond:[0,100,100],    kwh:[0,250,250],   prijs:[1000,1500,2000,3000],    brand:[1000,2000,4000,6000]},
  {k:"nairobi", rond:[100,1,5],      kwh:[0,32,32],   prijs:[100,150,200,300],        brand:[100,200,400,600]}
 ]
};
KRAAM.steden.forEach(function(c){var s=HE_STEDEN.lijst[c.k];c.n=s.naam;c.m=s.munt;c.koers=s.koers;c.kwh[0]=s.prijs.stroom});
