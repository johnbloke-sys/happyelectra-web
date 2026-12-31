/* Module 'labels' (John 26-12-2026, tabblad 00.18): kies op de taak, niet op wie je bent.
   Elke taakkaart krijgt drie labels: waar, hoeveel vakkennis en hoe lang. Daarboven één knop: wat kan ik vanaf huis doen?
   De minuten komen uit tabblad 03.24 (met lopen en reizen) en zijn schattingen. Er verandert niets aan bedragen of taken. Uit te zetten in modules.js. */
(function(){
"use strict";
/* [plek: h huis, b buurt, m markt, d deels huis; kennis: 0 iedereen, 1 ervaring helpt, 2 vakwerk, 3 twee talen, 4 één taal goed; minuten, 0 = verschilt] */
var K={"DC-T0":["b",0,20],"DC-T0b":["b",0,20],"DC-T1a":["b",0,275],"DC-T1b":["b",0,280],"DC-T1c":["b",0,110],"DC-T1d":["b",0,290],"DC-T2":["b",0,72],"DC-T2b":["b",0,72],"DC-T3":["b",0,50],"DC-T4":["h",0,50],
 "DC-T5a":["m",1,162],"DC-T5b":["m",1,277],"DC-T5c":["m",0,236],"DC-T5d":["m",1,225],"DC-T6":["h",0,74],"DC-T7":["m",0,30],
 "LANG-T1":["h",0,30],"LANG-T2":["h",0,60],"LANG-T3":["h",0,30],"LANG-T4":["h",0,20],"LANG-T5":["h",0,30],"LANG-T6":["h",3,40],"LANG-T7":["h",3,225],"LANG-T8":["h",3,45],
 aanmeld:["d",0,0],taal_ticket:["h",4,0],jong_gh:["b",1,0],ondernemer:["b",1,0],jong_nl:["h",0,0]};
var T={nl:{h:"Vanaf huis",b:"In je buurt",m:"Op de markt",d:"Deels vanaf huis",k:["Voor iedereen","Ervaring helpt","Vakwerk","Twee talen nodig","Je kent de taal goed"],min:"ongeveer {n} minuten",uur:"ongeveer {n} uur",huis:"Wat kan ik vanaf huis doen?",alles:"Laat alle taken zien",n:"{n} taken vanaf huis",een:"1 taak vanaf huis"},
 en:{h:"From home",b:"In your area",m:"At the market",d:"Partly from home",k:["For everyone","Experience helps","Skilled work","Two languages needed","You know the language well"],min:"about {n} minutes",uur:"about {n} hours",huis:"What can I do from home?",alles:"Show all tasks",n:"{n} tasks from home",een:"1 task from home"},
 /* 0.399: Frans, Spaans en Swahili (vertaling Gemini, nagekeken door Claude; nog geen moedertaalspreker) */
 fr:{h:"Depuis chez vous",b:"Dans votre quartier",m:"Au marché",d:"En partie chez vous",k:["Pour tout le monde","Expérience utile","Travail qualifié","Deux langues requises","Vous parlez bien la langue"],min:"environ {n} minutes",uur:"environ {n} heures",huis:"Que faire depuis chez moi ?",alles:"Voir toutes les tâches",n:"{n} tâches depuis chez vous",een:"1 tâche depuis chez vous"},
 es:{h:"Desde casa",b:"En tu barrio",m:"En el mercado",d:"En parte desde casa",k:["Para todos","La experiencia ayuda","Trabajo de oficio","Dos idiomas necesarios","Conoces bien el idioma"],min:"unos {n} minutos",uur:"unas {n} horas",huis:"¿Qué puedo hacer desde casa?",alles:"Mostrar todas las tareas",n:"{n} tareas desde casa",een:"1 tarea desde casa"},
 sw:{h:"Ukiwa nyumbani",b:"Katika mtaa wako",m:"Sokoni",d:"Kwa sehemu nyumbani",k:["Kwa kila mtu","Uzoefu unasaidia","Kazi ya ufundi","Lugha mbili zahitajika","Unajua lugha vizuri"],min:"kama dakika {n}",uur:"huchukua saa {n} hivi",huis:"Nifanye nini nyumbani?",alles:"Onyesha kazi zote",n:"Kazi {n} ukiwa nyumbani",een:"Kazi 1 ukiwa nyumbani"}};
var alleen=false;
function t(){ var l=(window.curUILang&&window.curUILang())||"en"; return T[l]||null; }
/* 0.423 (John 28-12): exacte minuten uit steden.js, dezelfde als in de vergoeding; niet afronden op tientallen of halve uren */
var UM={nl:["ongeveer {u} uur en {n} minuten","ongeveer {u} uur"],en:["about {u} h {n} min","about {u} h"],fr:["environ {u} h {n} min","environ {u} h"],es:["unas {u} h {n} min","unas {u} h"],sw:["kama saa {u} na dakika {n}","kama saa {u}"]};
function minuten(id,m){ var st=(window.__DCSTADNU&&window.__DCSTADNU())||"kumasi", e=window.HE_STEDEN&&window.HE_STEDEN.minuten(st,id); return (e||m)-(/^DC-T5[a-d]$/.test(id)?60:0); }
function tijd(m,x){ if(!m) return ""; if(m<90) return x.min.replace("{n}",m); m=Math.round(m); var l=Object.keys(T).filter(function(k){return T[k]===x})[0], u=Math.floor(m/60), r=m%60; return UM[l][r?0:1].replace("{u}",u).replace("{n}",r); }
function ververs(bak){
 var ks=[].slice.call(bak.querySelectorAll(".tticket")), n=0; ks.forEach(function(k){ var h=k.dataset.hl==="h"||k.dataset.hl==="d"; if(h) n++; k.hidden=alleen&&!h; });
 /* een kopje zonder zichtbare taak eronder gaat ook weg */
 [].slice.call(bak.children).forEach(function(e){ if(!e.matches("p.note")) return; var z=e.nextElementSibling; if(!z||!z.classList.contains("tticket")) return; var zie=false; while(z&&z.classList.contains("tticket")){ if(!z.hidden) zie=true; z=z.nextElementSibling; } e.hidden=!zie; });
 var b=bak.querySelector(".hl-knop"), x=t(); if(b&&x){ b.setAttribute("aria-pressed",String(alleen)); b.firstChild.textContent=alleen?x.alles:x.huis; b.lastChild.textContent=alleen?(n===1?x.een:x.n.replace("{n}",n)):""; }
}
window.HE_LABEL={kaart:function(kaart,id,bak){
 if(window.heMod&&!window.heMod("labels")) return; var k=K[id], x=t(); if(!k||!x) return;
 kaart.dataset.hl=k[0]; var r=document.createElement("div"); r.className="hl-rij";
 [[x[k[0]],"p"+k[0]],[x.k[k[1]],"k"],[tijd(minuten(id,k[2]),x),"t"]].forEach(function(a){ if(!a[0]) return; var s=document.createElement("span"); s.className="hl hl-"+a[1]; s.textContent=a[0]; r.appendChild(s); });
 var rij=kaart.querySelector(".trow"); if(rij) rij.insertAdjacentElement("afterend",r); else { var ti=kaart.querySelector(".ttitle"); if(ti) ti.insertAdjacentElement("afterend",r); }
 if(!bak.querySelector(".hl-knop")){ var b=document.createElement("button"); b.type="button"; b.className="hl-knop"; b.appendChild(document.createElement("span")); b.appendChild(document.createElement("small")); b.onclick=function(){ alleen=!alleen; ververs(bak); }; bak.appendChild(b); }
 clearTimeout(bak._hl); bak._hl=setTimeout(function(){ ververs(bak); },0);
}};
var s=document.createElement("style"); s.textContent=".hl-rij{display:flex;flex-wrap:wrap;gap:6px;padding:0 10px 10px}.tbody .hl-rij{padding:2px 0 10px}.hl{font-size:13.5px;line-height:1.3;font-weight:600;padding:4px 10px;border-radius:999px;border:1.5px solid #64748b;background:#fff;color:#1e293b}.hl-ph,.hl-pd{background:#dbeafe;border-color:#1d4ed8}.hl-pb{background:#ccfbf1;border-color:#0f766e}.hl-pm{background:#fef3c7;border-color:#b45309}.hl-knop{display:flex;flex-direction:column;align-items:center;justify-content:center;width:100%;min-height:52px;margin:4px 0 10px;padding:8px 14px;border:2px solid #1d4ed8;border-radius:14px;background:#fff;color:#1e293b;font-family:inherit;font-size:16px;font-weight:700;line-height:1.3;cursor:pointer}.hl-knop small{font-weight:500;font-size:14px}.hl-knop small:empty{display:none}.hl-knop[aria-pressed=true]{background:#dbeafe}.tticket[hidden],p.note[hidden]{display:none!important}.tcompact{margin-bottom:0}"; document.head.appendChild(s);
})();
