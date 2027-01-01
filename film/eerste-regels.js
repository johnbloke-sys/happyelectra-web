/* Draaiboek en tijden voor de nieuwe eerste film (eerste indruk, ~27 sec).
   Gebruikt 7 bestaande opnames uit stem-nieuw-nl.mp3 / stem-nieuw-en.mp3.
   Zin 3 en 4 hebben geen opname in dezelfde stem en tonen daarom alleen tekst. */
window.HE_EERSTE_FILM = {
  duur: 27.0,
  zinnen: [
    {
      nr: 1, sc: 1, start: 0.0, eind: 2.6,
      nl: { t: "Wassen, naaien en koken op de zon.", o: 6.322, d: 2.258 },
      en: { t: "Washing, sewing and cooking with solar power.", o: 6.791, d: 2.478 },
      fr: { t: "Laver, coudre et cuisiner grâce au soleil." },
      es: { t: "Lavar, coser y cocinar con el sol." },
      sw: { t: "Kufua, kushona na kupika kwa jua." }
    },
    {
      nr: 2, sc: 2, start: 3.1, eind: 4.2,
      nl: { t: "Werkt dat al?", o: 8.73, d: 0.898 },
      en: { t: "Does it work yet?", o: 9.419, d: 0.917 },
      fr: { t: "Est-ce que ça marche déjà ?" },
      es: { t: "¿Ya funciona?" },
      sw: { t: "Je, inafanya kazi tayari?" }
    },
    {
      nr: 3, sc: 3, start: 4.8, eind: 8.2,
      nl: { t: "De eerste kokers wel. De rest moeten we nog bouwen." },
      en: { t: "The first cookers do. The rest we still need to build." },
      fr: { t: "Les premiers cuiseurs, oui. Le reste, nous devons encore le construire." },
      es: { t: "Las primeras ollas, sí. Lo demás todavía tenemos que construirlo." },
      sw: { t: "Majiko ya kwanza, ndiyo. Mengine bado tunahitaji kuyajenga." }
    },
    {
      nr: 4, sc: 4, start: 8.8, eind: 10.4,
      nl: { t: "Wat kan ik doen?" },
      en: { t: "What can I do?" },
      fr: { t: "Que puis-je faire ?" },
      es: { t: "¿Qué puedo hacer?" },
      sw: { t: "Naweza kufanya nini?" }
    },
    {
      nr: 5, sc: 5, start: 11.0, eind: 14.0,
      nl: { t: "Een bedrag per taak. Dat zie je vooraf.", o: 14.46, d: 2.783 },
      en: { t: "An amount per task. You see it beforehand.", o: 15.295, d: 2.851 },
      fr: { t: "Un montant par tâche. Vous le voyez à l’avance." },
      es: { t: "Una cantidad por tarea. La ves antes." },
      sw: { t: "Kiasi kwa kila kazi. Unakiona mapema." }
    },
    {
      nr: 6, sc: 6, start: 14.6, eind: 16.5,
      nl: { t: "Wat kan ik doen, vanuit Nederland?", o: 17.393, d: 1.757 },
      en: { t: "What can I do, from the Netherlands?", o: 18.296, d: 1.696 },
      fr: { t: "Que puis-je faire depuis les Pays-Bas ?" },
      es: { t: "¿Qué puedo hacer desde los Países Bajos?" },
      sw: { t: "Naweza kufanya nini nikiwa Uholanzi?" }
    },
    {
      nr: 7, sc: 7, start: 17.0, eind: 19.3,
      nl: { t: "Meedenken, meelopen, of geven.", o: 19.301, d: 1.965 },
      en: { t: "Think along, run along, or give.", o: 20.142, d: 2.103 },
      fr: { t: "Réfléchir avec nous, courir avec nous ou donner." },
      es: { t: "Pensar con nosotros, correr con nosotros o dar." },
      sw: { t: "Kufikiri nasi, kukimbia nasi au kutoa." }
    },
    {
      nr: 8, sc: 8, start: 19.9, eind: 24.0,
      nl: { t: "Er gaat wel eens iets mis. Dan zoeken we samen verder.", o: 36.05, d: 3.869 },
      en: { t: "Sometimes things go wrong. Then we search on, together.", o: 36.261, d: 4.003 },
      fr: { t: "Parfois, quelque chose rate. Alors on cherche ensemble." },
      es: { t: "A veces algo sale mal. Entonces seguimos buscando juntos." },
      sw: { t: "Wakati mwingine mambo huharibika. Basi tunatafuta suluhisho pamoja." }
    },
    {
      nr: 9, sc: 9, start: 24.6, eind: 26.8,
      nl: { t: "Kies maar een knop.", o: 40.991, d: 1.201 },
      en: { t: "Just choose a button.", o: 41.421, d: 1.355 },
      fr: { t: "Choisissez un bouton." },
      es: { t: "Elige un botón." },
      sw: { t: "Chagua kitufe." }
    }
  ],
  ui: {
    nl: {
      titel: "Wassen, naaien en koken op de zon",
      start: "Start film (27 sec, met geluid)",
      pauze: "Stop",
      verder: "Verder",
      overslaan: "Overslaan",
      opnieuw: "Opnieuw bekijken",
      maan: "Bekijk ook de film met de maan",
      geld: "Betaalde taken",
      geef: "Meehelpen of geven",
      rond: "Rondkijken",
    },
    en: {
      titel: "Washing, sewing and cooking with solar power",
      start: "Start film (27 sec, with sound)",
      pauze: "Stop",
      verder: "Resume",
      overslaan: "Skip",
      opnieuw: "Watch again",
      maan: "Also watch the film with the moon",
      geld: "Paid tasks",
      geef: "Help or give",
      rond: "Look around",
    },
    fr: {
      titel: "Laver, coudre et cuisiner grâce au soleil",
      start: "Lancer le film (27 s, avec son)",
      pauze: "Arrêter",
      verder: "Continuer",
      overslaan: "Passer",
      opnieuw: "Revoir",
      maan: "Voir aussi le film avec la lune",
      geld: "Tâches payées",
      geef: "Aider ou donner",
      rond: "Découvrir",
    },
    es: {
      titel: "Lavar, coser y cocinar con el sol",
      start: "Iniciar película (27 s, con sonido)",
      pauze: "Parar",
      verder: "Seguir",
      overslaan: "Saltar",
      opnieuw: "Ver otra vez",
      maan: "Ver también la película con la luna",
      geld: "Tareas pagadas",
      geef: "Ayudar o donar",
      rond: "Explorar",
    },
    sw: {
      titel: "Kufua, kushona na kupika kwa jua",
      start: "Anza filamu (sekunde 27, na sauti)",
      pauze: "Simama",
      verder: "Endelea",
      overslaan: "Ruka",
      opnieuw: "Tazama tena",
      maan: "Tazama pia filamu ya mwezi",
      geld: "Kazi zenye malipo",
      geef: "Saidia au changia",
      rond: "Tazama",
    }
  }
};
