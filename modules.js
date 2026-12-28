/* Modules van de site (0.370, idee John 25-12): elk onderdeel is een eigen bouwsteen.
   aan:0 zet alleen die ene module uit; de rest van de site blijft zoals hij is. De versie gaat altijd vooruit, een module kan terug.
   Modules met alleen teksten staan hier ook, met de naam van de wijziging in git (commit 'module <sleutel>'), zodat je precies die ene wijziging kunt terugdraaien. */
window.HE_MOD={
 aardlek:{aan:1,naam:'Eigen aardlekautomaat',soort:'schakelaar'},
 powerteam:{aan:1,naam:'Vraag het Ama en het Power Team',soort:'schakelaar'},
 standen:{aan:1,sinds:'0.393',naam:'Startscherm in drie standen, Meer en één paneel voor de instellingen',soort:'schakelaar'},
 oppad:{aan:1,sinds:'0.393',naam:'Scherm voor op pad en vaste hulp bij de vragen op een binnenplaats',soort:'schakelaar'},
 kraam:{aan:1,sinds:'0.384',naam:'Eten verkopen: de weg naar de rekenpagina voor de eerste eetkraam',soort:'schakelaar'},
 veilig:{aan:1,sinds:'0.370',naam:'Data Collector: veilig op pad, en een taak doen kost je nooit geld',soort:'schakelaar'},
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
