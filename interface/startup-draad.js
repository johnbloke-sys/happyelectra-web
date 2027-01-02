/* Rode draad start-ups op alle 10 losse pagina's (opdracht 152 + besluiten John 2-1-2027, rij 162).
 * - Zelfde kern op elke pagina, met eerlijke stand: "Er is nog geen start-up gestart."
 * - Per pagina 1-2 zinnen hoe deze bezoeker een start-up helpt.
 * - Onderaan elke pagina een knop naar de volgende logische stap en een knop Start (min-height 44px).
 * - 5 talen (nl, en, fr, es, sw; tw -> en, su -> fr).
 */
(function(){
"use strict";
var sc=document.currentScript;
if(!sc) return;
var page=sc.getAttribute("data-sd-page")||"";
var root=sc.getAttribute("data-sd-root");
if(root===null) root="../";

var qs=new URLSearchParams(location.search);
if(qs.get("wasfilm")==="1"||qs.get("bouwspel")==="1"||qs.get("shot")) return;

var rawL=(qs.get("lang")||"").toLowerCase();
if(!rawL){
  try{ rawL=(localStorage.getItem("he_lang")||"").toLowerCase(); }catch(_){}
}
if(!rawL) rawL=(document.documentElement.lang||"nl").toLowerCase().slice(0,2);
if(rawL==="tw") rawL="en";
if(rawL==="su") rawL="fr";
var L=/^(nl|en|fr|es|sw)$/.test(rawL)?rawL:"nl";

var KERN={
  nl:"Wij helpen jongvolwassenen in Afrika een eigen start-up te beginnen. Zij verhuren machines voor wassen, naaien en koken in hun eigen wijk. Er is nog geen start-up gestart. Nu kun je beginnen met betaalde taken.",
  en:"We help young adults in Africa start their own start-up. They rent out machines for washing, sewing and cooking in their own neighbourhood. No start-up has started yet. Right now you can start with paid tasks.",
  fr:"Nous aidons de jeunes adultes en Afrique à lancer leur propre start-up. Ils louent des machines pour laver, coudre et cuisiner dans leur quartier. Aucune start-up n’a encore démarré. Maintenant tu peux commencer par des tâches rémunérées.",
  es:"Ayudamos a jóvenes adultos en África a iniciar su propia start-up. Alquilan máquinas para lavar, coser y cocinar en su propio barrio. Aún no ha empezado ninguna start-up. Ahora puedes empezar con tareas remuneradas.",
  sw:"Tunasaidia vijana watu wazima barani Afrika kuanzisha start-up yao wenyewe. Wanakodisha mashine za kufua, kushona na kupika katika mtaa wao. Bado hakuna start-up iliyoanza. Sasa unaweza kuanza na kazi zenye malipo."
};

var START_TXT={nl:"Start",en:"Home",fr:"Accueil",es:"Inicio",sw:"Mwanzo"};
var VOLG_LBL={nl:"Volgende stap",en:"Next step",fr:"Étape suivante",es:"Siguiente paso",sw:"Hatua inayofuata"};

var PAGINAS={
  bedrijven:{
    titel:{
      nl:"Voor bedrijven: help een start-up op zonnestroom — Hi Happy Electra",
      en:"For businesses: support a solar start-up — Hi Happy Electra",
      fr:"Pour les entreprises : soutenir une start-up solaire — Hi Happy Electra",
      es:"Para empresas: apoya una start-up solar — Hi Happy Electra",
      sw:"Kwa biashara: saidia start-up ya nishati ya jua — Hi Happy Electra"
    },
    desc:{
      nl:"Als bedrijf of partner help je jongvolwassenen in Afrika een eigen start-up met huurmachines te beginnen. Ontdek wat het oplevert.",
      en:"As a business or partner, help young adults in Africa build a start-up renting solar machines. See how collaboration works.",
      fr:"En tant qu’entreprise ou partenaire, aidez des jeunes en Afrique à lancer une start-up avec des machines en location.",
      es:"Como empresa o socio, ayuda a jóvenes en África a lanzar una start-up con máquinas en alquiler. Descubre cómo colaborar.",
      sw:"Kama biashara au mshirika, saidia vijana barani Afrika kuanzisha start-up ya kukodisha mashine za jua."
    },
    rol:{
      nl:"Als bedrijf of partner help je met onderdelen, werkruimte of een eerste proef zodat een team van 2 of 3 jongvolwassenen een start-up kan bouwen.",
      en:"As a business or partner, you can help with parts, workspace or a first pilot so a team of 2 or 3 young adults can build a start-up.",
      fr:"En tant qu’entreprise ou partenaire, vous aidez avec des pièces, un local ou un premier essai pour qu’une équipe de 2 ou 3 jeunes lance une start-up.",
      es:"Como empresa o socio, ayudas con piezas, espacio o una primera prueba para que un equipo de 2 o 3 jóvenes construya una start-up.",
      sw:"Kama biashara au mshirika, unasaidia kwa vipuri, nafasi au jaribio la kwanza ili timu ya vijana 2 au 3 ijenge start-up."
    },
    nextHref:"index.html?lang={L}#contact",
    nextTxt:{nl:"Neem contact op",en:"Get in touch",fr:"Prendre contact",es:"Contactar",sw:"Wasiliana nasi"}
  },
  experts:{
    titel:{
      nl:"Voor vakmensen: kijk ontwerpen voor start-ups na — Hi Happy Electra",
      en:"For specialists: review start-up machine designs — Hi Happy Electra",
      fr:"Pour les spécialistes : relire les plans pour start-ups — Hi Happy Electra",
      es:"Para especialistas: revisa diseños para start-ups — Hi Happy Electra",
      sw:"Kwa mafundi: kagua miundo ya mashine za start-up — Hi Happy Electra"
    },
    desc:{
      nl:"Lasser, elektricien of monteur? Kijk onze ontwerpen voor wassen, naaien en koken na zodat een start-up in Afrika veilig kan bouwen.",
      en:"Welder, electrician or technician? Review our washing, sewing and cooking designs so a start-up in Africa can build safely.",
      fr:"Soudeur, électricien ou technicien ? Relisez nos plans pour qu’une start-up en Afrique puisse construire en sécurité.",
      es:"¿Soldador, electricista o técnico? Revisa nuestros diseños para que una start-up en África construya con seguridad.",
      sw:"Mchomeleaji au fundi umeme? Kagua miundo yetu ili start-up barani Afrika iweze kujenga kwa usalama."
    },
    rol:{
      nl:"Als vakman — bijvoorbeeld lasser, elektricien of monteur — kijk je een ontwerp na waar een start-up-team van 2 of 3 mensen veilig mee kan beginnen.",
      en:"As a specialist — welder, electrician or mechanic — you review a design that a start-up team of 2 or 3 people can safely build from.",
      fr:"En tant que spécialiste — soudeur, électricien ou mécanicien — vous relisez un plan avec lequel une équipe start-up de 2 ou 3 personnes peut démarrer en sécurité.",
      es:"Como especialista — soldador, electricista o mecánico — revisas un diseño con el que un equipo start-up de 2 o 3 personas puede empezar seguro.",
      sw:"Kama fundi — mchomeleaji au fundi umeme — unakagua muundo ambao timu ya start-up ya watu 2 au 3 inaweza kuanza nao kwa usalama."
    },
    nextHref:"3d.html?lang={L}",
    nextTxt:{nl:"Bekijk de machines in 3D",en:"View the machines in 3D",fr:"Voir les machines en 3D",es:"Ver las máquinas en 3D",sw:"Tazama mashine katika 3D"}
  },
  ouderen:{
    titel:{
      nl:"Voor ouderen: deel ervaring met een start-up — Hi Happy Electra",
      en:"For older adults: share experience with a start-up — Hi Happy Electra",
      fr:"Pour les aînés : partager votre expérience avec une start-up — Hi Happy Electra",
      es:"Para mayores: comparte experiencia con una start-up — Hi Happy Electra",
      sw:"Kwa wazee: shiriki uzoefu na start-up — Hi Happy Electra"
    },
    desc:{
      nl:"Deel je ervaring als oudere of gepensioneerde met jongvolwassenen in Afrika die een eigen start-up op zonnestroom willen beginnen.",
      en:"Share your life and work experience with young adults in Africa starting their own solar-powered rental start-up.",
      fr:"Partagez votre expérience avec de jeunes adultes en Afrique qui lancent leur start-up sur l’énergie solaire.",
      es:"Comparte tu experiencia con jóvenes adultos en África que inician su propia start-up con energía solar.",
      sw:"Shiriki uzoefu wako na vijana barani Afrika wanaoanzisha start-up yao ya nishati ya jua."
    },
    rol:{
      nl:"Als oudere of gepensioneerde deel je ervaring en vakkennis met een start-up-team dat voor het eerst machines bouwt en verhuurt.",
      en:"As an older or retired adult, you share practical experience with a start-up team building and renting out machines for the first time.",
      fr:"En tant que retraité ou aîné, vous partagez votre expérience avec une équipe start-up qui construit et loue des machines.",
      es:"Como persona mayor o jubilada, compartes experiencia con un equipo start-up que construye y alquila máquinas.",
      sw:"Kama mzee au mstaafu, unashiriki uzoefu na timu ya start-up inayojenga na kukodisha mashine."
    },
    nextHref:"meedoen/?lang={L}",
    nextTxt:{nl:"Bekijk hoe je rustig meedoet",en:"See how to take part",fr:"Voir comment participer",es:"Ver cómo participar",sw:"Ona jinsi ya kushiriki"}
  },
  meedoen:{
    titel:{
      nl:"Meedoen en steunen: help een start-up op weg — Hi Happy Electra",
      en:"Take part and support a start-up — Hi Happy Electra",
      fr:"Participer et soutenir une start-up — Hi Happy Electra",
      es:"Participar y apoyar una start-up — Hi Happy Electra",
      sw:"Shiriki na usaidie start-up — Hi Happy Electra"
    },
    desc:{
      nl:"Doe rustig mee als gever of gepensioneerde: steun de eerste proef voor een start-up in Afrika met een kaart, een gift of de film.",
      en:"Support the first pilot for a start-up in Africa in a calm way: send a card, give towards a test, or watch the film.",
      fr:"Soutenez le premier essai d’une start-up en Afrique simplement : une carte, un don ou le film.",
      es:"Apoya la primera prueba de una start-up en África con calma: envía una tarjeta, aporta a la prueba o mira la película.",
      sw:"Saidia jaribio la kwanza la start-up barani Afrika kwa utulivu: tuma kadi, changia au tazama filamu."
    },
    rol:{
      nl:"Als gever of deelnemer help je de eerste proef betalen en geef je een nieuw start-up-team een eerlijke start zonder schuld.",
      en:"As a supporter or donor, you help fund the first pilot and give a new start-up team a fair start without debt.",
      fr:"En tant que donateur ou participant, vous aidez à financer le premier essai et offrez à une équipe start-up un départ sans dette.",
      es:"Como donante o participante, ayudas a financiar la primera prueba y das a un equipo start-up un inicio sin deudas.",
      sw:"Kama mchangiaji au mshiriki, unasaidia kugharamia jaribio la kwanza na kuipa timu ya start-up mwanzo bila deni."
    },
    nextHref:"geefdoor/?lang={L}",
    nextTxt:{nl:"Geef dit door",en:"Pass this on",fr:"Faire passer le message",es:"Compártelo",sw:"Sambaza ujumbe huu"}
  },
  workshops:{
    titel:{
      nl:"Workshops voor scholen en groepen: oefen met ondernemen — Hi Happy Electra",
      en:"Workshops for schools and groups: practise entrepreneurship — Hi Happy Electra",
      fr:"Ateliers pour écoles et groupes : s’exercer à entreprendre — Hi Happy Electra",
      es:"Talleres para escuelas y grupos: practica emprender — Hi Happy Electra",
      sw:"Warsha kwa shule na vikundi: jifunze ujasiriamali — Hi Happy Electra"
    },
    desc:{
      nl:"Een middag bouwen, koken en oefenen met ondernemen voor scholen en groepen. Ontdek hoe jongvolwassenen in Afrika een start-up beginnen.",
      en:"An afternoon of building, cooking and practising entrepreneurship for schools and groups, linked to African start-ups.",
      fr:"Un après-midi pour construire, cuisiner et s’exercer à entreprendre en lien avec les start-ups en Afrique.",
      es:"Una tarde construyendo, cocinando y practicando emprender para escuelas y grupos, junto a start-ups en África.",
      sw:"Mchana wa kujenga, kupika na kufanya mazoezi ya ujasiriamali kwa shule na vikundi."
    },
    rol:{
      nl:"In een workshop oefenen scholen en groepen met bouwen, koken en ondernemen — precies de stappen waarmee een start-up in de wijk begint.",
      en:"In a workshop, schools and groups practise building, cooking and entrepreneurship — the exact steps behind a neighbourhood start-up.",
      fr:"En atelier, écoles et groupes s’exercent à construire, cuisiner et entreprendre — les étapes clés d’une start-up locale.",
      es:"En un taller, escuelas y grupos practican construir, cocinar y emprender — los pasos clave de una start-up local.",
      sw:"Katika warsha, shule na vikundi hujifunza kujenga, kupika na ujasiriamali — hatua za kuanza start-up mtaani."
    },
    nextHref:"3d.html?lang={L}",
    nextTxt:{nl:"Bekijk de machines in 3D",en:"View the machines in 3D",fr:"Voir les machines en 3D",es:"Ver las máquinas en 3D",sw:"Tazama mashine katika 3D"}
  },
  geefdoor:{
    titel:{
      nl:"Geef dit door: help een start-up aan steun — Hi Happy Electra",
      en:"Pass this on: help a start-up find support — Hi Happy Electra",
      fr:"Faire passer : aidez une start-up à trouver du soutien — Hi Happy Electra",
      es:"Compártelo: ayuda a una start-up a encontrar apoyo — Hi Happy Electra",
      sw:"Sambaza: saidia start-up kupata msaada — Hi Happy Electra"
    },
    desc:{
      nl:"Ken je een vakman, bedrijf of gever? Kies een poster en kort bericht en geef door hoe zij een start-up in Afrika kunnen helpen.",
      en:"Know a specialist, business or donor? Pick a poster and short message to show how they can help a start-up in Africa.",
      fr:"Vous connaissez un spécialiste, une entreprise ou un donateur ? Partagez une affiche pour aider une start-up en Afrique.",
      es:"¿Conoces a un especialista, empresa o donante? Elige un cartel y un mensaje corto para ayudar a una start-up en África.",
      sw:"Unamjua fundi, biashara au mchangiaji? Chagua bango na ujumbe mfupi kusaidia start-up barani Afrika."
    },
    rol:{
      nl:"Door een bericht of poster door te geven aan een vakman, bedrijf of gever help je een start-up-team sneller aan kennis en steun.",
      en:"By sharing a poster or message with a specialist, business or donor, you help a start-up team find expertise and support faster.",
      fr:"En partageant une affiche ou un message avec un spécialiste, une entreprise ou un donateur, vous aidez une équipe start-up plus vite.",
      es:"Al compartir un cartel o mensaje con un especialista, empresa o donante, ayudas a un equipo start-up a encontrar apoyo más rápido.",
      sw:"Kwa kushiriki bango au ujumbe na fundi, biashara au mchangiaji, unasaidia timu ya start-up kupata msaada haraka."
    },
    nextHref:"ontwerp/?lang={L}",
    nextTxt:{nl:"Bekijk de ontwerpen",en:"View the designs",fr:"Voir les plans",es:"Ver los diseños",sw:"Tazama miundo"}
  },
  kraam:{
    titel:{
      nl:"Eetkraam en koken op stroom: reken voor je start-up — Hi Happy Electra",
      en:"Food stall and electric cooking: calculate for your start-up — Hi Happy Electra",
      fr:"Stand repas et cuisson électrique : calculez pour votre start-up — Hi Happy Electra",
      es:"Puesto de comida y cocina eléctrica: calcula para tu start-up — Hi Happy Electra",
      sw:"Kibanda cha chakula na kupika kwa umeme: hesabu ya start-up — Hi Happy Electra"
    },
    desc:{
      nl:"Verkoop je eten of wil je een kleine start-up beginnen? Reken uit wat koken op stroom oplevert voor je eetkraam in de eigen wijk.",
      en:"Selling food or planning a neighbourhood start-up? Estimate what electric cooking brings for your food stall.",
      fr:"Vous vendez des repas ou préparez une start-up locale ? Estimez ce que la cuisson électrique apporte à votre stand.",
      es:"¿Vendes comida o planeas una start-up local? Calcula qué aporta cocinar con electricidad en tu puesto.",
      sw:"Unauza chakula au unapanga start-up mtaani? Kadiria faida ya kupika kwa umeme kwenye kibanda chako."
    },
    rol:{
      nl:"Met deze rekentool reken je eerlijk uit wat koken op stroom kan schelen voor een eetkraam of kleine start-up in de wijk (schatting).",
      en:"Use this calculator to make an honest estimate of what electric cooking means for a food stall or small neighbourhood start-up.",
      fr:"Avec cet outil, estimez honnêtement ce que la cuisson électrique change pour un stand repas ou une petite start-up locale.",
      es:"Con esta calculadora estimas con honestidad qué supone cocinar con electricidad para un puesto o pequeña start-up local.",
      sw:"Kwa kikokotoo hiki unapata makadirio ya ukweli ya kupika kwa umeme kwa kibanda cha chakula au start-up ndogo."
    },
    nextHref:"3d.html?lang={L}#start",
    nextTxt:{nl:"Bekijk de kookmachines in 3D",en:"View the cookers in 3D",fr:"Voir les cuiseurs en 3D",es:"Ver las cocinas en 3D",sw:"Tazama majiko katika 3D"}
  },
  scenarios:{
    titel:{
      nl:"Ontwerpen voor de wasmachine van een start-up — Hi Happy Electra",
      en:"Washing machine designs for a start-up — Hi Happy Electra",
      fr:"Plans de machine à laver pour une start-up — Hi Happy Electra",
      es:"Diseños de lavadora para una start-up — Hi Happy Electra",
      sw:"Miundo ya mashine ya kufulia kwa start-up — Hi Happy Electra"
    },
    desc:{
      nl:"Vergelijk ontwerpen voor een eenvoudige wasmachine op zonnestroom die een start-up in Afrika zelf kan bouwen en verhuren.",
      en:"Compare designs for a simple solar washing machine that a start-up in Africa can build locally and rent out.",
      fr:"Comparez des plans d’une machine à laver solaire simple qu’une start-up en Afrique peut construire et louer.",
      es:"Compara diseños de una lavadora solar sencilla que una start-up en África puede construir y alquilar.",
      sw:"Linganisha miundo ya mashine rahisi ya kufulia ya jua ambayo start-up barani Afrika inaweza kujenga na kukodisha."
    },
    rol:{
      nl:"Hier vergelijk je de ontwerpen voor de wasmachine waar een start-up-team van 2 of 3 mensen zelf mee kan bouwen en verhuren.",
      en:"Here you compare washing machine designs that a start-up team of 2 or 3 people can build locally and rent out.",
      fr:"Ici vous comparez les plans de machine à laver qu’une équipe start-up de 2 ou 3 personnes peut construire et louer.",
      es:"Aquí comparas diseños de lavadora que un equipo start-up de 2 o 3 personas puede construir y alquilar.",
      sw:"Hapa unalinganisha miundo ya mashine ya kufulia ambayo timu ya start-up ya watu 2 au 3 inaweza kujenga na kukodisha."
    },
    nextHref:"3d.html?lang={L}#was",
    nextTxt:{nl:"Bekijk de wasmachine in 3D",en:"View the washing machine in 3D",fr:"Voir la machine à laver en 3D",es:"Ver la lavadora en 3D",sw:"Tazama mashine ya kufulia katika 3D"}
  },
  ontwerp:{
    titel:{
      nl:"Ontwerpen voor start-ups: wat werkt al en wat bouwen we? — Hi Happy Electra",
      en:"Designs for start-ups: what works and what we still build — Hi Happy Electra",
      fr:"Plans pour start-ups : ce qui existe et ce qui reste à bâtir — Hi Happy Electra",
      es:"Diseños para start-ups: qué funciona y qué falta construir — Hi Happy Electra",
      sw:"Miundo ya start-up: kinachofanya kazi na tunachojenga — Hi Happy Electra"
    },
    desc:{
      nl:"Bekijk welke machines al werken en welke ontwerpen we nog bouwen als basis voor jongvolwassenen die een eigen start-up in Afrika beginnen.",
      en:"See which machines already work and which designs we still need to build as the basis for local start-ups in Africa.",
      fr:"Voyez quelles machines fonctionnent déjà et quels plans restent à construire pour les start-ups locales en Afrique.",
      es:"Mira qué máquinas ya funcionan y qué diseños aún debemos construir como base para start-ups locales en África.",
      sw:"Ona mashine zipi tayari zinafanya kazi na miundo ipi bado tunajenga kwa ajili ya start-up barani Afrika."
    },
    rol:{
      nl:"Elk ontwerp op deze pagina is de open basis waar een start-up-team van 2 of 3 mensen een machine mee kan bouwen en verhuren.",
      en:"Every design on this page is the open basis for a start-up team of 2 or 3 people to build and rent out a machine.",
      fr:"Chaque plan sur cette page est la base ouverte permettant à une équipe start-up de 2 ou 3 personnes de construire et louer une machine.",
      es:"Cada diseño de esta página es la base abierta para que un equipo start-up de 2 o 3 personas construya y alquile una máquina.",
      sw:"Kila muundo kwenye ukurasa huu ni msingi wazi kwa timu ya start-up ya watu 2 au 3 kujenga na kukodisha mashine."
    },
    nextHref:"3d.html?lang={L}",
    nextTxt:{nl:"Bekijk alle machines in 3D",en:"View all machines in 3D",fr:"Voir toutes les machines en 3D",es:"Ver todas las máquinas en 3D",sw:"Tazama mashine zote katika 3D"}
  },
  "3d":{
    titel:{
      nl:"Machines in 3D voor lokale start-ups — Hi Happy Electra",
      en:"Machines in 3D for local start-ups — Hi Happy Electra",
      fr:"Machines en 3D pour start-ups locales — Hi Happy Electra",
      es:"Máquinas en 3D para start-ups locales — Hi Happy Electra",
      sw:"Mashine katika 3D kwa start-up za mtaani — Hi Happy Electra"
    },
    desc:{
      nl:"Bekijk onze machines voor wassen, naaien en koken in 3D: ontworpen zodat een lokale start-up in Afrika ze kan bouwen en verhuren.",
      en:"Explore our washing, sewing and cooking machines in 3D: designed so a local start-up in Africa can build and rent them out.",
      fr:"Explorez nos machines à laver, coudre et cuisiner en 3D : conçues pour qu’une start-up locale les construise et les loue.",
      es:"Explora nuestras máquinas para lavar, coser y cocinar en 3D: diseñadas para que una start-up local las construya y alquile.",
      sw:"Chunguza mashine zetu za kufua, kushona na kupika katika 3D: zimeundwa ili start-up ya mtaani izijenge na kuzikodisha."
    },
    rol:{
      nl:"In 3D bekijk je van alle kanten de machines die een start-up-team van 2 of 3 mensen zelf kan bouwen, onderhouden en verhuren.",
      en:"In 3D you can inspect from every angle the machines a start-up team of 2 or 3 people can build, maintain and rent out.",
      fr:"En 3D, observez sous tous les angles les machines qu’une équipe start-up de 2 ou 3 personnes peut construire, entretenir et louer.",
      es:"En 3D puedes ver desde todos los ángulos las máquinas que un equipo start-up de 2 o 3 personas puede construir, mantener y alquilar.",
      sw:"Katika 3D unaona pande zote za mashine ambazo timu ya start-up ya watu 2 au 3 inaweza kujenga, kutunza na kukodisha."
    },
    nextHref:"index.html?lang={L}#earn",
    nextTxt:{nl:"Begin met betaalde taken",en:"Start with paid tasks",fr:"Commencer par des tâches rémunérées",es:"Empezar con tareas remuneradas",sw:"Anza na kazi zenye malipo"}
  }
};

var cfg=PAGINAS[page];
if(!cfg) return;

function syncMeta(){
  if(L!=="nl"){
    if(cfg.titel[L]) document.title=cfg.titel[L];
    var md=document.querySelector('meta[name="description"]');
    if(md&&cfg.desc[L]) md.setAttribute("content",cfg.desc[L]);
  }
}

function voegStijlToe(){
  if(document.getElementById("he-sd-css")) return;
  var st=document.createElement("style");
  st.id="he-sd-css";
  st.textContent=
    ".he-sd-blok{max-width:760px;margin:12px auto;padding:12px 14px;border-radius:12px;border:1px solid rgba(128,128,128,.35);background:rgba(233,185,73,.12);color:inherit;font:inherit;font-size:15px;line-height:1.45;box-sizing:border-box}"+
    ".he-sd-blok p{margin:0}.he-sd-blok p+p{margin-top:6px}"+
    ".he-sd-weg{max-width:760px;margin:20px auto 24px;padding:14px;border-top:1px solid rgba(128,128,128,.35);display:flex;flex-wrap:wrap;gap:10px;align-items:center;justify-content:space-between;box-sizing:border-box}"+
    ".he-sd-lbl{font-size:13px;opacity:.8;margin:0;flex:1 1 100%}"+
    ".he-sd-weg a.he-sd-btn.he-sd-btn{display:inline-flex!important;align-items:center;justify-content:center;min-height:44px;padding:10px 16px;border-radius:10px;font-weight:700;text-decoration:none;box-sizing:border-box;border:1px solid rgba(128,128,128,.45);color:inherit;background:transparent}"+
    ".he-sd-weg a.he-sd-btn.pri{background:#1d8749;border-color:#1d8749;color:#fff}"+
    ".he-sd-btn:focus-visible{outline:3px solid #e9b949;outline-offset:2px}"+
    "body.wasfilm .he-sd-blok,body.wasfilm .he-sd-weg,body.bouwspel .he-sd-blok,body.bouwspel .he-sd-weg{display:none!important}";
  document.head.appendChild(st);
}

function bouw(){
  syncMeta();
  voegStijlToe();
  if(document.querySelector(".he-sd-blok")) return;

  var blok=document.createElement("aside");
  blok.className="he-sd-blok";
  blok.setAttribute("data-sd-kern","1");
  var p1=document.createElement("p");
  p1.textContent=KERN[L];
  var p2=document.createElement("p");
  p2.textContent=cfg.rol[L];
  blok.append(p1,p2);

  var weg=document.createElement("nav");
  weg.className="he-sd-weg";
  weg.setAttribute("aria-label",VOLG_LBL[L]);
  var lbl=document.createElement("p");
  lbl.className="he-sd-lbl";
  lbl.textContent=VOLG_LBL[L];
  var aNext=document.createElement("a");
  aNext.className="he-sd-btn pri";
  aNext.href=root+cfg.nextHref.replace("{L}",L);
  aNext.textContent=cfg.nextTxt[L];
  var aStart=document.createElement("a");
  aStart.className="he-sd-btn";
  aStart.href=root+"index.html?lang="+L;
  aStart.textContent=START_TXT[L];
  weg.append(lbl,aNext,aStart);

  var main=document.querySelector("main")||document.body;
  if(page==="3d"){
    var sub=document.getElementById("d3sub")||document.querySelector("header");
    if(sub&&sub.parentNode) sub.parentNode.insertBefore(blok,sub.nextSibling);
    else main.insertBefore(blok,main.firstChild);
    document.body.appendChild(weg);
  }else{
    main.insertBefore(blok,main.firstChild);
    main.appendChild(weg);
  }
}

if(document.readyState==="loading") document.addEventListener("DOMContentLoaded",bouw);
else bouw();
})();
