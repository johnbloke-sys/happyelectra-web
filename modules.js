/* Modules van de site (0.370, idee John 25-12): elk onderdeel is een eigen bouwsteen.
   aan:0 zet alleen die ene module uit; de rest van de site blijft zoals hij is. De versie gaat altijd vooruit, een module kan terug.
   Modules met alleen teksten staan hier ook, met de naam van de wijziging in git (commit 'module <sleutel>'), zodat je precies die ene wijziging kunt terugdraaien. */
window.HE_MOD={
 aardlek:{aan:1,naam:'Eigen aardlekautomaat',soort:'schakelaar'},
 powerteam:{aan:1,naam:'Vraag het Ama en het Power Team',soort:'schakelaar'},
 standen:{aan:1,sinds:'0.393',naam:'Startscherm in drie standen, Meer en één paneel voor de instellingen',soort:'schakelaar'},
 veldhulp:{aan:1,naam:'Hulp bij veldvragen',soort:'schakelaar'},
 taakkosten:{aan:1,naam:'Een taak kost je niets',soort:'schakelaar'},
 oppad:{aan:1,sinds:'0.393',naam:'Scherm voor op pad',soort:'schakelaar'},
 kraam:{aan:1,sinds:'0.384',naam:'Eten verkopen: de weg naar de rekenpagina voor de eerste eetkraam',soort:'schakelaar'},
 veilig:{aan:1,sinds:'0.370',naam:'Data Collector: veilig op pad',soort:'schakelaar'},
 leeftijd:{aan:1,sinds:'0.370',naam:'Aanmelden: eerst antwoord op 18 jaar of ouder',soort:'schakelaar'},
 kaarttaal:{aan:1,sinds:'0.370',naam:'Taakkaarten helemaal in Frans, Spaans en Swahili',soort:'schakelaar'},
 bedacht:{aan:1,sinds:'0.370',naam:'Ons verhaal in 8 minuten: eerst zeggen dat het bedacht is',soort:'schakelaar'},
 kookveilig:{aan:1,sinds:'0.370',naam:'Koken: zes dingen die iedereen moet weten',soort:'schakelaar'},
 stad:{aan:1,sinds:'0.371',naam:'Verder waar je was: ook jouw stad en jouw munt blijven staan',soort:'schakelaar'},
 stemmen:{aan:1,sinds:'0.372',naam:'Vier openingen op het startscherm, elk voor een andere lezer',soort:'schakelaar'},
 ontwerp:{aan:1,sinds:'0.372',naam:'Wat werkt al en wat is nog een ontwerp: label bij elke machine (stand.js)',soort:'schakelaar'},
 labels:{aan:1,sinds:'0.394',naam:'Drie labels op elke taak, en de knop: wat kan ik vanaf huis doen?',soort:'schakelaar'},
 meerkeuze:{aan:1,sinds:'0.394',naam:'Kies wat past: meer dan één antwoord',soort:'schakelaar'},
 bundel:{aan:1,sinds:'0.372',naam:'Kleine taken samen als een ochtend werk, en een vergoeding per persoon',soort:'schakelaar'}
};
window.heMod=function(k){ var m=window.HE_MOD[k]; return !m||m.aan!==0; };

// Eén bron voor de taakkaarten, vragen en apparaten, ook in de 3D-uitleg.
window.heMelding=function(soort,taal){
 const tekst={
  apparaat:['Schok, rook of schade? Stop. Raak niets aan. Bel een elektricien. Bel bij direct gevaar de hulpdiensten.',
   'Shock, smoke or damage? Stop. Touch nothing. Call an electrician. In immediate danger call emergency services.',
   'Décharge, fumée ou dégâts ? Arrêtez. Ne touchez à rien. Appelez un électricien. En danger immédiat, appelez les secours.',
   '¿Descarga, humo o daños? Para. No toques nada. Llama a un electricista. Ante peligro inmediato llama a emergencias.',
   'Mshtuko, moshi au uharibifu? Simama. Usiguse kitu. Mpigie fundi umeme. Ukiwa hatarini piga huduma za dharura.'],
  taak:['Voelt het onveilig of vraagt iemand om geld? Stop en bel John via Contact. Bij direct gevaar bel je de hulpdiensten.',
   'Feeling unsafe or asked for money? Stop and call John via Contact. In immediate danger call emergency services.',
   'En danger ou on vous demande de l’argent ? Arrêtez et appelez John via Contact. En urgence, appelez les secours.',
   '¿Sientes peligro o te piden dinero? Para y llama a John desde Contacto. En peligro inmediato llama a emergencias.',
   'Hujisikii salama au unaombwa pesa? Simama na umpigie John kupitia Mawasiliano. Ukiwa hatarini piga huduma za dharura.'],
  privacy:['John krijgt je antwoorden na verzending. Wil je ze laten wissen? Vraag het hem via Contact met je code. Op deze telefoon kan een kopie blijven staan.',
   'John receives submitted answers. To request deletion, send him your code via Contact. A copy may remain on this phone.',
   'John reçoit les réponses envoyées. Pour demander leur suppression, donnez-lui votre code via Contact. Une copie peut rester sur ce téléphone.',
   'John recibe tus respuestas al enviarlas. Para pedir que se borren, dale tu código en Contacto. Puede quedar una copia en este teléfono.',
   'John hupokea majibu unayotuma. Kuomba yafutwe, mpe msimbo wako kupitia Mawasiliano. Nakala inaweza kubaki kwenye simu hii.'],
  samen:['Je kunt samen met iemand uit de familie invullen. Zet alleen de teller op de foto.',
   'You can fill this in with a family member. Photograph only the meter.',
   'Vous pouvez répondre en famille. Ne photographiez que le compteur.',
   'Puedes responder con un familiar. Fotografía solo el contador.',
   'Unaweza kujibu pamoja na mtu wa familia. Piga picha ya mita pekee.']
 };
 const l=taal||(window.curUILang&&window.curUILang())||'en';
 return tekst[soort][({nl:0,fr:2,su:2,es:3,sw:4})[l]??1];
};
