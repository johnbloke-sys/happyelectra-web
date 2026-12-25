/* Module 'bundel' (0.372, John 25-12): één kleine taak klinkt te laag, een ochtend werk niet. Daarom staan kleine taken bij elkaar, met het bedrag samen.
   De bedragen zijn de som van de gewone vergoedingen per taak (DCSTAD, tabblad 03.07); er komt niets bij en er gaat niets af.
   Ook hier: elke persoon een eigen vergoeding, en hoe we rekenen (minuten maal soort werk). Uit te zetten in modules.js. */
(function(){
"use strict";
/* n keer taak; tik = taak waarmee je begint */
var B=[{k:"zoek",t:[["DC-T0",5],["DC-T0b",3]]},{k:"bezoek",t:[["DC-T2",1],["DC-T2b",1]],later:1},{k:"prijs",t:[["DC-T3",1],["DC-T4",1]],later:2}];
var L={
 nl:{z:["Vul je de vragen in voor 8 plekken, dan krijg je {s}. Dat is ongeveer een ochtend werk, en {p} per plek.", "Je krijgt {p} als je alle vragen over een binnenplaats of naai-atelier invult."],
  h:"Een ochtend werk, dicht bij huis",i:"Eén taak is klein. Doe er een paar achter elkaar, dan is het een ochtend werk.",
  zoek:["Plekken zoeken:","5 binnenplaatsen en 3 naai-ateliers in je eigen buurt. Lopend of met de telefoon."],
  bezoek:["Op bezoek:","1 binnenplaats en 1 naai-atelier die bij je tip pasten."],
  prijs:["Prijzen vragen:","10 in winkels bij jou in de buurt, en 10 via WhatsApp."],
  later:["","Kan zodra een tip past.","Kan zodra er 3 binnenplaatsen gekozen zijn."],
  p:"Elke persoon krijgt een eigen vergoeding.",pu:"Gaan jullie samen? Kies dan allebei een eigen taak. Willen jullie alles op één rekening? Dat kan ook.",
  r:"Zo rekenen we:",ru:"we schatten hoeveel minuten een taak duurt en wat voor soort werk het is. Die minuten betalen we."},
 en:{z:["Fill in the questions for 8 places and you receive {s}. That is about a morning of work, and {p} per place.", "You receive {p} when you fill in all the questions about a compound or sewing workshop."],
  h:"A morning of work, close to home",i:"One task is small. Do a few in a row, and it is a morning of work.",
  zoek:["Finding places:","5 compounds and 3 sewing workshops in your own area. On foot or by phone."],
  bezoek:["Visiting:","1 compound and 1 sewing workshop that fitted your tip."],
  prijs:["Asking prices:","10 in shops near you, and 10 by WhatsApp."],
  later:["","Possible as soon as a tip fits.","Possible as soon as 3 compounds have been chosen."],
  p:"Every person gets their own fee.",pu:"Are you going together? Then each choose your own task. Would you like it all paid into one account? That is fine too.",
  r:"How we calculate:",ru:"we estimate how many minutes a task takes and what kind of work it is. We pay for those minutes."},
 fr:{z:["Répondez aux questions pour 8 lieux et vous recevez {s}. C’est environ une matinée de travail, et {p} par lieu.", "Vous recevez {p} quand vous remplissez toutes les questions sur une concession."],
  h:"Une matinée de travail, près de chez vous",i:"Une seule tâche, c’est peu. Faites-en quelques-unes à la suite, et cela devient une matinée de travail.",
  zoek:["Chercher des lieux :","5 concessions et 3 ateliers de couture dans votre quartier. À pied ou par téléphone."],
  bezoek:["Rendre visite :","1 concession et 1 atelier de couture qui correspondaient à votre conseil."],
  prijs:["Demander des prix :","10 dans des magasins près de chez vous, et 10 par WhatsApp."],
  later:["","Possible dès qu’un conseil convient.","Possible dès que 3 concessions sont choisies."],
  p:"Chaque personne reçoit sa propre indemnité.",pu:"Vous y allez à deux ? Choisissez alors chacun votre tâche. Vous préférez tout recevoir sur un seul compte ? C’est possible aussi.",
  r:"Notre calcul :",ru:"nous estimons combien de minutes dure une tâche et de quel type de travail il s’agit. Nous payons ces minutes."},
 es:{z:["Responde las preguntas sobre 8 lugares y recibes {s}. Es más o menos una mañana de trabajo, y {p} por lugar.", "Recibes {p} cuando respondes todas las preguntas sobre un patio."],
  h:"Una mañana de trabajo, cerca de casa",i:"Una sola tarea es poco. Haz varias seguidas y será una mañana de trabajo.",
  zoek:["Buscar lugares:","5 patios y 3 talleres de costura en tu propio barrio. A pie o por teléfono."],
  bezoek:["Ir de visita:","1 patio y 1 taller de costura que encajaban con tu sugerencia."],
  prijs:["Preguntar precios:","10 en tiendas cerca de ti y 10 por WhatsApp."],
  later:["","Se puede en cuanto una sugerencia encaje.","Se puede en cuanto haya 3 patios elegidos."],
  p:"Cada persona recibe su propio pago.",pu:"¿Van juntos? Entonces cada uno elige su propia tarea. ¿Prefieren recibirlo todo en una sola cuenta? También se puede.",
  r:"Así calculamos:",ru:"estimamos cuántos minutos dura una tarea y qué tipo de trabajo es. Pagamos esos minutos."},
 sw:{z:["Jaza maswali kwa mahali 8 na utapata {s}. Hiyo ni karibu kazi ya asubuhi moja, na {p} kwa kila mahali.", "Unapata {p} ukijaza maswali yote kuhusu boma."],
  h:"Kazi ya asubuhi moja, karibu na nyumbani",i:"Kazi moja ni ndogo. Fanya chache mfululizo, na itakuwa kazi ya asubuhi moja.",
  zoek:["Kutafuta mahali:","maboma 5 na karakana 3 za kushona katika eneo lako. Kwa miguu au kwa simu."],
  bezoek:["Kutembelea:","boma 1 na karakana 1 ya kushona zilizofaa kwenye pendekezo lako."],
  prijs:["Kuuliza bei:","10 kwenye maduka karibu nawe, na 10 kwa WhatsApp."],
  later:["","Inawezekana mara pendekezo litakapofaa.","Inawezekana mara maboma 3 yatakapochaguliwa."],
  p:"Kila mtu anapata malipo yake mwenyewe.",pu:"Mnaenda pamoja? Basi kila mmoja achague kazi yake. Mngependa yote yaingie kwenye akaunti moja? Hiyo pia inawezekana.",
  r:"Tunavyohesabu:",ru:"tunakadiria kazi inachukua dakika ngapi na ni kazi ya aina gani. Tunalipa dakika hizo."}};
function l(){ var x=(window.curUILang&&window.curUILang())||"en"; return L[x]||(x==="su"?L.fr:L.en); }
function aan(){ return !window.heMod||window.heMod("bundel"); }
function som(fee,k){ var b=B.filter(function(x){ return x.k===k; })[0]; return b.t.reduce(function(s,x){ return s+(fee[x[0]]||0)*x[1]; },0); }
window.HE_BUNDEL={som:som,
 /* zin in de eerste vraag bij aanmelden; staat de module uit, dan de oude zin met het bedrag per plek */
 zin:function(fee,geld){ var t=l(); return t.z[aan()?0:1].replace("{s}",geld(som(fee,"zoek"))).replace("{p}",geld(fee["DC-T0"])); },
 /* geld = opmaak van een bedrag in de munt van de stad; dicht(k) = true als dit nu nog niet kan */
 blok:function(fee,geld,dicht){ if(!aan()) return null; var t=l(), d=document.createElement("div"); d.className="rbox notr hebundel"; d.style.cssText="margin:0 0 12px;padding:12px 14px!important;border-radius:14px!important;background:rgba(30,138,74,.10)!important";
  d.innerHTML='<h3>'+t.h+'</h3><p>'+t.i+'</p><ul style="list-style:none;margin:0 0 10px;padding:0">'+B.map(function(b){ var x=t[b.k], nu=!(b.later&&dicht(b.k));
   return '<li style="display:flex;justify-content:space-between;gap:12px;align-items:flex-start;padding:9px 0;border-top:1px solid rgba(110,120,140,.35)"><span><b>'+x[0]+'</b> '+x[1]+(nu?'':'<br><small>'+t.later[b.later]+'</small>')+'</span><b style="white-space:nowrap">'+geld(som(fee,b.k))+'</b></li>'; }).join("")+'</ul><p><b>'+t.p+'</b> '+t.pu+'</p><p style="margin-bottom:0"><b>'+t.r+'</b> '+t.ru+'</p>';
  return d; }};
})();
