// 03.26, interne werkvoorbereiding. Geen bezoekersroute, startknop of betaalopdracht.
// De meetcriteria zijn voorstellen uit het werkblad. Laat een elektricien ze beoordelen
// voor vrijgave. Ook met de schakelaar aan blijven de taken vergrendeld.
window.heElektickets=function(stad){
 if(!window.heMod('elektickets')||!window.HE_STEDEN||
    !Object.prototype.hasOwnProperty.call(HE_STEDEN.lijst,stad)) return [];
 const tarief=HE_STEDEN.uur(stad).vak;
 const taken=[
  {
    "id": "EL-1",
    "minuten": 150,
    "nl": [
      "Meet 5 aardlekstekkers",
      "De 5 stekkers zijn er. Je hebt een aardlektester.",
      "1. Zoek het teken van type A en 30 mA op de stekker.\n2. Druk op de testknop en op reset.\n3. Meet bij 15 mA: hij blijft aan.\n4. Meet bij 30 mA: hij gaat uit binnen 300 milliseconden. Meet ook met pulserende gelijkstroom.\n5. Meet bij 150 mA: uit binnen 40 milliseconden.\n6. Doe stap 4 opnieuw met onze vermogensregelaar aan, op laag, midden en hoog.\n7. Doe stap 4 opnieuw zonder aarde. Past de stekker ook omgedraaid? Meet dan twee keer.\n8. Haal de nul weg. Gaat de uitgang uit?\n9. Haal de stroom weg en zet hem weer aan. Blijft de stekker uit?",
      "Werk op een tafel, niet bij iemand thuis. Eentje die zakt voor een stap wordt niet gebruikt. Heb je geen aardlektester? Zeg het eerst.",
      "Per stekker de meetwaarden en een foto van de letters op de stekker."
    ],
    "en": [
      "Test five RCD plugs",
      "All five plugs and an RCD tester are available.",
      "Record type A and 30 mA markings, test and reset, results at 15 mA (no trip), 30 mA (within 300 ms, also test pulsating DC) and 150 mA (within 40 ms). Include the 30 mA results with the controller at low, medium and high settings, and bench results for loss of earth, plug orientation where reversible, loss of neutral and power restoration.",
      "Bench only, never in a home. Report a missing tester. Exclude any plug that fails a check.",
      "Readings for each plug and a photo of its markings."
    ],
    "fr": [
      "Tester cinq fiches différentielles",
      "Cinq fiches et un testeur sont disponibles.",
      "Relever les marques type A et 30 mA, test et réarmement, résultats à 15 mA (maintien), 30 mA (300 ms maximum, aussi en courant continu pulsé) et 150 mA (40 ms maximum). Inclure les trois positions du régulateur, la perte de terre, les deux sens si possible, la perte du neutre et le retour du courant.",
      "Au banc uniquement. Signaler tout testeur manquant. Écarter chaque fiche en échec.",
      "Mesures et photo des marques de chaque fiche."
    ],
    "es": [
      "Probar cinco enchufes diferenciales",
      "Hay cinco enchufes y un comprobador.",
      "Registrar tipo A y 30 mA, prueba y rearme, resultados a 15 mA (sin corte), 30 mA (máximo 300 ms, también con continua pulsante) y 150 mA (máximo 40 ms). Incluir tres niveles del regulador, pérdida de tierra, orientación si es reversible, pérdida de neutro y retorno de corriente.",
      "Solo en banco. Avisar si falta el comprobador. Apartar cada unidad que falle.",
      "Medidas y foto de las marcas de cada unidad."
    ],
    "sw": [
      "Pima plagi tano za kinga",
      "Plagi tano na kifaa cha kupima kinga vipo.",
      "Andika alama A na 30 mA, jaribio na kurejesha, matokeo ya 15 mA (haikati), 30 mA (ndani ya ms 300, pia mkondo wa moja kwa moja unaodunda) na 150 mA (ndani ya ms 40). Jumuisha viwango vitatu vya kidhibiti, kukosekana kwa ardhi, mielekeo yote ikifaa, kukatika kwa nyutro na kurudi kwa umeme.",
      "Tumia meza ya majaribio tu. Ripoti kifaa kinachokosekana. Tenga kila plagi iliyoshindwa.",
      "Vipimo na picha ya alama za kila plagi."
    ]
  },
  {
    "id": "EL-2",
    "minuten": 75,
    "nl": [
      "Kijk het stopcontact en de kabel na",
      "Een gezin of eetkraam wil meedoen.",
      "1. Kijk welk soort stopcontact er is: zit de stekker strak, zijn er bruine plekken?\n2. Meet de spanning.\n3. Kijk of fase en nul goed zitten.\n4. Kijk welke zekering ervoor zit en hoe dik de kabel is.\n5. Is er aarde? Meet hem.",
      "Reistijd zit in de minuten. Is iets niet goed? Dan nog geen koker plaatsen. Zeg wat er nodig is en wat het kost.",
      "De meetwaarden en 2 foto's: stopcontact en zekering."
    ],
    "en": [
      "Check the socket and cable",
      "A family or food stall wants to take part.",
      "Check socket type, plug fit, discolouration, voltage, polarity, fuse, cable size and earth measurement.",
      "Travel is included. If anything is wrong, postpone installation and report the work and cost needed.",
      "Readings and photos of the socket and fuse."
    ],
    "fr": [
      "Vérifier la prise et le câble",
      "Un ménage ou un stand souhaite participer.",
      "Vérifier prise, tenue, traces brunes, tension, polarité, fusible, section du câble et terre.",
      "Trajet compris. En cas de défaut, reporter la pose et chiffrer les travaux.",
      "Mesures et photos de la prise et du fusible."
    ],
    "es": [
      "Revisar la toma y el cable",
      "Una familia o un puesto quiere participar.",
      "Revisar tipo, ajuste, manchas, tensión, polaridad, fusible, sección del cable y tierra.",
      "Viaje incluido. Si hay fallos, aplazar la instalación y presupuestar los trabajos.",
      "Medidas y fotos de toma y fusible."
    ],
    "sw": [
      "Kagua soketi na kebo",
      "Familia au kibanda kinataka kushiriki.",
      "Kagua aina, mshiko, madoa, volti, mpangilio wa nyaya, fyuzi, ukubwa wa kebo na kinga ya ardhi.",
      "Safari imejumuishwa. Ukiona hitilafu, subiri na eleza gharama ya kurekebisha.",
      "Vipimo na picha za soketi na fyuzi."
    ]
  },
  {
    "id": "EL-3",
    "minuten": 40,
    "nl": [
      "Meet de rijstkoker en het bedieningspaneel",
      "De koker en het paneel zijn klaar voor gebruik.",
      "1. Kijk naar snoer, stekker en binnenkant.\n2. Meet de isolatie: meer dan 2 megaohm.\n3. Meet de lekstroom.\n4. Kook 1 liter water en voel of iets te heet wordt.",
      "Twee draden zonder dubbel vierkantje op het typeplaatje? Schrijf dat op.",
      "De meetwaarden en een foto van het typeplaatje."
    ],
    "en": [
      "Test the rice cooker and control panel",
      "The cooker and panel are ready.",
      "Inspect the cord, plug and interior. Record insulation (over 2 megohms), leakage current and overheating during a one-litre boil test.",
      "Report a two-wire cord without a double square on the rating plate.",
      "Readings and a photo of the rating plate."
    ],
    "fr": [
      "Tester le cuiseur et le panneau",
      "Le matériel est prêt.",
      "Vérifier cordon, fiche et intérieur. Relever isolation (plus de 2 mégohms), fuite et échauffement avec un litre d’eau.",
      "Signaler deux fils sans double carré sur la plaque.",
      "Mesures et photo de la plaque."
    ],
    "es": [
      "Probar la arrocera y el panel",
      "Ambos están listos.",
      "Revisar cable, enchufe e interior. Registrar aislamiento (más de 2 megaohmios), fugas y calentamiento al hervir un litro.",
      "Informar si hay dos hilos sin doble cuadrado en la placa.",
      "Medidas y foto de la placa."
    ],
    "sw": [
      "Pima jiko na paneli",
      "Vyote viko tayari.",
      "Kagua waya, plagi na ndani. Andika kipimo cha insulation (zaidi ya megaohm 2), uvujaji na joto ukichemsha lita moja.",
      "Ripoti nyaya mbili bila alama ya miraba miwili kwenye lebo.",
      "Vipimo na picha ya lebo."
    ]
  },
  {
    "id": "EL-4",
    "minuten": 100,
    "nl": [
      "Plaats de aardlekstekker, kook samen en leg uit",
      "Ticket 1, 2 en 3 zijn goedgekeurd.",
      "1. Steek de aardlekstekker in het stopcontact en het snoer van de koker erin.\n2. Druk op de testknop: de stroom gaat uit.\n3. Kook samen een uur. Voel aan stopcontact, stekker en paneel.\n4. Laat het gezin zelf testen en resetten.\n5. Leg uit wat je doet bij een tikje, een geur of regen.",
      "Eetkraam buiten: alleen een spatwaterdichte aardlekstekker, onder een afdak, op een droge plek. Bij regen eerst de stroom uit.",
      "Een foto van de plek, en: wat vond het gezin moeilijk?"
    ],
    "en": [
      "Fit the RCD plug, cook together and explain",
      "The first three tasks are approved.",
      "Check the RCD plug and cooker connection, test button and disconnection. Cook together for an hour and check the socket, plug and panel for overheating. Show the family how to test and reset. Explain what to do about shocks, unusual smells or rain.",
      "Outdoor stalls require a dry, sheltered spot and a splashproof RCD plug. Disconnect power first if it rains.",
      "A photo of the site and what the family found difficult."
    ],
    "fr": [
      "Installer la fiche et cuisiner ensemble",
      "Les trois premières tâches sont approuvées.",
      "Vérifier le branchement et la coupure au test. Cuisiner une heure, vérifier la température de la prise, de la fiche et du panneau. Montrer le test et le réarmement. Expliquer les précautions en cas de décharge, odeur ou pluie.",
      "Dehors, fiche protégée des projections, au sec sous abri. Couper le courant en cas de pluie.",
      "Photo du lieu et difficultés du ménage."
    ],
    "es": [
      "Instalar el enchufe y cocinar juntos",
      "Se aprobaron las tres primeras tareas.",
      "Comprobar conexión y corte de prueba. Cocinar una hora y revisar temperatura de toma, enchufe y panel. Enseñar prueba y rearme. Explicar qué hacer ante descarga, olor o lluvia.",
      "En exterior, usar protección contra salpicaduras en lugar seco y cubierto. Cortar la corriente si llueve.",
      "Foto del lugar y dificultades de la familia."
    ],
    "sw": [
      "Weka plagi na mpike pamoja",
      "Kazi tatu za kwanza zimeidhinishwa.",
      "Kagua muunganisho na jaribio la kukata umeme. Pika saa moja, kagua joto la soketi, plagi na paneli. Onyesha jaribio na kurejesha. Eleza hatua wakati wa mshtuko, harufu au mvua.",
      "Nje tumia plagi yenye kinga ya maji mahali pakavu penye paa. Zima umeme ikinyesha.",
      "Picha ya eneo na ugumu uliopata familia."
    ]
  },
  {
    "id": "EL-5",
    "minuten": 120,
    "nl": [
      "Leg aarde aan",
      "Er is geld uit de groeipot of een gift. De eigenaar zegt ja.",
      "1. Kies de plek van de aardpen met de eigenaar.\n2. Sla de aardpen en sluit de draad aan.\n3. Meet de aarde en schrijf het getal op.\n4. Test de aardlekstekker nog een keer.",
      "Vraag eerst waar leidingen in de grond liggen. Heeft de koker maar twee draden? Dan helpt aarde pas met een snoer met drie draden.",
      "Het gemeten getal en een foto."
    ],
    "en": [
      "Install earthing",
      "Funding and the owner’s permission are in place.",
      "Agree on the earth rod location with the owner, install and connect it, record the measurement and retest the RCD plug.",
      "Locate underground services first. Check the appliance protection class and cord before assessing earthing.",
      "Reading and photo."
    ],
    "fr": [
      "Installer la terre",
      "Financement et accord du propriétaire acquis.",
      "Choisir ensemble le lieu du piquet, le poser et le raccorder, mesurer la terre et retester la fiche.",
      "Repérer les réseaux enterrés. Vérifier la classe de protection et le cordon.",
      "Mesure et photo."
    ],
    "es": [
      "Instalar la tierra",
      "Hay fondos y permiso del propietario.",
      "Elegir juntos dónde instalar la pica, colocarla y conectarla, medir la tierra y volver a probar el enchufe.",
      "Localizar conducciones enterradas y verificar clase de protección y cable.",
      "Medida y foto."
    ],
    "sw": [
      "Weka kinga ya ardhi",
      "Fedha na ruhusa ya mwenye eneo vipo.",
      "Chagueni mahali pa fimbo, isimike na uiunganishe, pima kinga ya ardhi na ujaribu plagi tena.",
      "Tambua mabomba na nyaya za chini kwanza. Kagua daraja la kinga na waya.",
      "Kipimo na picha."
    ]
  },
  {
    "id": "EL-6",
    "minuten": 45,
    "nl": [
      "Kom elke 3 maanden terug om na te kijken",
      "De koker is 3 maanden in gebruik.",
      "1. Druk op de testknop.\n2. Kijk naar stekker, snoer en stopcontact.\n3. Meet de lekstroom van de koker.\n4. Vraag: voelde iemand ooit een tikje?",
      "Neem bij twijfel de koker mee en laat een andere achter.",
      "De meetwaarden en het antwoord op de vraag."
    ],
    "en": [
      "Return every three months",
      "The cooker has been in use for three months.",
      "Check the test button, plug, cord, socket and leakage current. Ask if anyone felt a shock.",
      "If in doubt, take the cooker away and leave a replacement.",
      "Readings and the answer about shocks."
    ],
    "fr": [
      "Revenir tous les trois mois",
      "Trois mois d’utilisation.",
      "Vérifier test, fiche, cordon, prise et fuite. Demander si quelqu’un a ressenti une décharge.",
      "En cas de doute, remplacer le cuiseur.",
      "Mesures et réponse."
    ],
    "es": [
      "Volver cada tres meses",
      "Tras tres meses de uso.",
      "Revisar prueba, enchufe, cable, toma y fugas. Preguntar si alguien sintió una descarga.",
      "En caso de duda, sustituir la olla.",
      "Medidas y respuesta."
    ],
    "sw": [
      "Rudi kila miezi mitatu",
      "Baada ya miezi mitatu ya matumizi.",
      "Kagua kitufe cha jaribio, plagi, waya, soketi na uvujaji. Uliza kama mtu amewahi kuhisi mshtuko.",
      "Ukiwa na shaka, badilisha jiko.",
      "Vipimo na jibu."
    ]
  }
 ];
 return taken.map(function(taak){
  return Object.assign(taak,{locked:true,stad:stad,munt:HE_STEDEN.lijst[stad].munt,
   uurtarief:tarief,vergoeding:taak.minuten*tarief/60});
 });
};
