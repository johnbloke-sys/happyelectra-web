/* Module 'veilig' (0.370, akkoord John 25-12): veilig op pad, alleen of samen, en: een taak doen kost je nooit geld.
   Module 'leeftijd': zonder antwoord op '18 jaar of ouder?' geen volgende vraag en geen code.
   Uit te zetten in modules.js. Twi toont voorlopig Engels en Susu Frans, tot iemand die de taal thuis spreekt de zinnen heeft nagekeken. */
(function(){
"use strict";
var L={
 nl:{h:"Zo blijf je veilig",r:[["Alleen of samen:","jij kiest. Neem gerust iemand mee die je vertrouwt."],["Overdag:","ga als het licht is. Kom je bij mensen thuis? Spreek dan eerst af."],["Vertel thuis","waar je bent en hoe laat je terug bent."],["Voelt het niet goed?","Ga weg. Dat is altijd goed."]],
  g:"Een taak doen kost je nooit geld.",gu:"Je betaalt niets om mee te doen, en we vragen nooit om je pincode. Vraagt iemand geld in onze naam? Dan zijn wij het niet.",gj:"Wil je John eerst zien? Dat kan elke dinsdag, in een WhatsApp-gesprek met beeld.",
  l:"Kies eerst een antwoord. Betaalde taken zijn vanaf 18 jaar."},
 en:{h:"How to stay safe",r:[["Alone or together:","you choose. Feel free to take someone you trust."],["By day:","go when it is light. Are you visiting people at home? Then make an appointment first."],["Tell someone at home","where you are and when you will be back."],["Does it not feel right?","Leave. That is always fine."]],
  g:"Doing a task never costs you money.",gu:"You pay nothing to take part, and we never ask for your PIN. Does someone ask for money in our name? Then it is not us.",gj:"Would you like to see John first? You can, every Tuesday, in a WhatsApp video call.",
  l:"Please choose an answer first. Paid tasks are for people aged 18 and over."},
 fr:{h:"Pour rester en sécurité",r:[["Seul ou à deux :","c’est vous qui choisissez. Vous pouvez venir avec une personne de confiance."],["De jour :","allez-y quand il fait clair. Vous allez chez des gens ? Prenez d’abord rendez-vous."],["Dites à vos proches","où vous êtes et à quelle heure vous rentrez."],["Vous ne vous sentez pas à l’aise ?","Partez. C’est toujours permis."]],
  g:"Faire une tâche ne vous coûte jamais d’argent.",gu:"Vous ne payez rien pour participer, et nous ne demandons jamais votre code secret. Quelqu’un demande de l’argent en notre nom ? Alors ce n’est pas nous.",gj:"Vous voulez d’abord voir John ? C’est possible chaque mardi, lors d’un appel vidéo WhatsApp.",
  l:"Choisissez d’abord une réponse. Les tâches payées sont réservées aux personnes de 18 ans ou plus."},
 es:{h:"Así te mantienes seguro",r:[["Solo o en compañía:","tú eliges. Puedes ir con alguien de confianza."],["De día:","ve cuando haya luz. ¿Vas a casa de alguien? Entonces acuerda antes una cita."],["Avisa en casa","dónde estás y a qué hora vuelves."],["¿No te sientes bien allí?","Vete. Siempre está bien hacerlo."]],
  g:"Hacer una tarea nunca te cuesta dinero.",gu:"No pagas nada por participar, y nunca pedimos tu código secreto. ¿Alguien pide dinero en nuestro nombre? Entonces no somos nosotros.",gj:"¿Quieres ver primero a John? Es posible cada martes, en una videollamada de WhatsApp.",
  l:"Elige primero una respuesta. Las tareas pagadas son para personas de 18 años o más."},
 sw:{h:"Jinsi ya kubaki salama",r:[["Peke yako au pamoja:","unachagua mwenyewe. Unaweza kwenda na mtu unayemwamini."],["Mchana:","nenda wakati kuna mwanga. Unawatembelea watu nyumbani? Basi panga miadi kwanza."],["Waambie nyumbani","uko wapi na utarudi saa ngapi."],["Hujisikii vizuri mahali hapo?","Ondoka. Ni sawa kila wakati."]],
  g:"Kufanya kazi yetu hakukugharimu pesa kamwe.",gu:"Hulipi chochote ili kushiriki, na hatuulizi kamwe namba yako ya siri. Mtu anaomba pesa kwa jina letu? Basi si sisi.",gj:"Ungependa kumwona John kwanza? Inawezekana kila Jumanne, kwenye simu ya video ya WhatsApp.",
  l:"Chagua jibu kwanza. Kazi zenye malipo ni kwa watu wa miaka 18 na zaidi."}};
function l(){ var x=(window.curUILang&&window.curUILang())||"en"; return L[x]||(x==="su"?L.fr:L.en); }
function aan(k){ return !window.heMod||window.heMod(k); }
var KADER='margin:10px 0;padding:10px 12px;border:2px solid #d98e04;border-radius:14px;background:rgba(217,142,4,.11)';
/* taken waarvoor je de deur uit gaat; bellen, AliExpress en tekst doe je thuis */
var BUITEN=/^DC-T(0|0b|1a|1b|1c|1d|2|2b|3|5a|5b|5c|5d|7)$/;
window.HE_VEILIG={
 kaart:function(num){ if(!aan("veilig")||!BUITEN.test(num)) return ""; var t=l();
  return '<div class="notr heveilig" style="'+KADER+';font-size:14.5px;line-height:1.45"><p style="margin:0 0 6px"><b>'+t.h+'</b></p><ul style="margin:0;padding-left:18px;font-size:inherit">'+t.r.map(function(x){ return '<li style="font-size:inherit;margin:3px 0"><b>'+x[0]+'</b> '+x[1]+'</li>'; }).join("")+'</ul></div>'; },
 geld:function(){ if(!aan("veilig")) return ""; var t=l();
  return '<div class="notr hegeld" style="'+KADER+'"><p style="margin:0 0 6px"><b>'+t.g+'</b> '+t.gu+'</p><p style="margin:0">'+t.gj+'</p></div>'; },
 /* true = nog geen antwoord, dus blijven staan en het vriendelijk zeggen */
 wacht:function(rij,antwoord,plek){ if(!aan("leeftijd")||(rij!==21&&rij!==140)||antwoord!==undefined) return false;
  if(plek&&!plek.querySelector(".heleeftijd")){ var p=document.createElement("p"); p.className="notr heleeftijd"; p.setAttribute("role","status"); p.style.cssText="margin:12px 0 0;font-weight:700"; p.textContent=l().l; var nav=plek.querySelector(".qnavrow"); if(nav) plek.insertBefore(p,nav); else plek.appendChild(p); } return true; }
};
})();
