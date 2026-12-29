/* teller.js (besluit John 17-12-2026): telt alleen hoe vaak een scherm of knop per dag is gebruikt.
   Geen cookies, geen code per bezoeker, niets op de telefoon opslaan, geen antwoorden en geen ingevulde tekst.
   De server telt op in dagtotalen (wash/teller.php). Vraagt de browser om niet gevolgd te worden, dan tellen we niet. */
(function(){
  'use strict';
  var n = navigator, w = window;
  if(w.__teller) return;
  var basis = (document.currentScript && document.currentScript.src || '').replace(/teller\.js.*$/, '');
  var uit = !basis || !/^https?:/.test(location.protocol) || n.webdriver || n.globalPrivacyControl || n.doNotTrack === '1' || w.doNotTrack === '1';
  function uitgesloten(){
    try{ return uit || localStorage.getItem('he_telniet') === '1'; }catch(_){ return true; }
  }
  try{
    var q = new URLSearchParams(location.search).get('telniet');
    if(q === '1'){ localStorage.setItem('he_telniet', '1'); }
    if(q === '0') localStorage.removeItem('he_telniet');
  }catch(_){}
  var rij = [], klok = 0, laatste = '', taal = '', stad = '';
  function zend(){
    clearTimeout(klok); klok = 0;
    if(uitgesloten()){ rij.length = 0; return; }
    if(!rij.length) return;
    var pak = JSON.stringify({ t: rij.splice(0, 40) });
    try{ if(n.sendBeacon && n.sendBeacon(basis + 'wash/teller.php', new Blob([pak], { type: 'text/plain' }))) return; }catch(_){}
    try{ fetch(basis + 'wash/teller.php', { method: 'POST', body: pak, keepalive: true, credentials: 'omit' }).catch(function(){}); }catch(_){}
  }
  function tel(soort, naam){
    if(uitgesloten() || !naam) return;
    rij.push([soort, (soort === 'f' ? naam : String(naam).toLowerCase()).slice(0, 60)]);
    if(rij.length >= 30) zend(); else if(!klok) klok = setTimeout(zend, 10000);
  }
  /* een scherm telt pas als het een halve seconde open blijft; tussenstappen tellen dus niet */
  var wacht = 0;
  function scherm(k){ if(uitgesloten()) return; k = k || 'start'; clearTimeout(wacht); wacht = setTimeout(function(){ if(k === laatste) return; laatste = k; tel('s', k); }, 500); }
  function keuze(){
    var t = String(w.__LANG || document.documentElement.lang || 'nl').slice(0, 2); if(t !== taal){ taal = t; tel('t', t); }
    var s = ''; try{ s = localStorage.getItem('he_stad') || ''; }catch(_){} if(s && s !== stad){ stad = s; tel('p', s); }
  }
  var stappen = new Set();
  function taak(stap, code, plaats){
    if(uitgesloten() || !/^(open|aanmeld|start|af|verstuurd)$/.test(stap) ||
       !/^(aanmeld|DC-T[0-7][a-dm]?|LANG-T[1-8])$/.test(code)) return;
    var sleutel = stap + '/' + code;
    if(stappen.has(sleutel)) return;
    stappen.add(sleutel);
    tel('f', sleutel + '/' + (/^(kumasi|conakry|kitale|dakar|lagos|nairobi|kampala|kigali)$/.test(plaats) ? plaats : 'onbekend'));
  }
  w.__teller = { taak: taak, scherm: scherm, knop: function(k){ tel('k', k); }, duidelijk: function(k){ tel('d', k); } };
  if(uit) return;
  w.addEventListener('storage', function(e){
    if(e.key === 'he_telniet' && e.newValue === '1'){ rij.length = 0; clearTimeout(wacht); }
  });
  document.addEventListener('click', function(e){
    if(!e.isTrusted) return;
    var b = e.target && e.target.closest && e.target.closest('button,a,[role="button"]'); if(!b) return;
    var d = b.dataset || {}, h = b.getAttribute('href') || '', k = b.id;
    if(/^https:\/\/wa\.me\//.test(h)) k = k && k !== 'wa' ? k : 'contact-whatsapp'; else if(/^https:\/\/t\.me\//.test(h)) k = 'contact-telegram'; else if(/^mailto:/.test(h)) k = 'contact-mail';
    if(!k) k = d.c ? 'stad-' + d.c : d.earncity ? 'verdienstad-' + d.earncity : d.r && b.classList.contains('role') ? 'rol-' + d.r : '';
    if(k) tel('k', k);
    setTimeout(keuze, 400);
  }, true);
  document.addEventListener('visibilitychange', function(){ if(document.visibilityState === 'hidden') zend(); });
  w.addEventListener('pagehide', zend);
  var pad = location.pathname, eigen = /3d\.html/.test(pad) ? '3d-pagina' : /teaser/.test(pad) ? 'teaser' : /trailer/.test(pad) ? 'trailer' : /wat-als/.test(pad) ? 'film-startscherm' : /\/bedrijven\//.test(pad) ? 'bedrijven' : /\/kraam\//.test(pad) ? 'kraam' : (pad.match(/games\/([a-z-]+)\.html/) || [])[1];
  if(w.top === w) tel('b', eigen || 'site');
  if(w.top === w) setTimeout(keuze, 1500);
  if(eigen) scherm(eigen); else scherm(location.hash.replace(/^#/, '') || 'start');
})();
