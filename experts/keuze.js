'use strict';
const taal = new URLSearchParams(location.search).get('lang');
const i = Math.max(0, talen.indexOf(taal === 'tw' ? 'en' : taal === 'su' ? 'fr' : taal));
const t = woorden[i].split('|');
const lang = ['tw','su'].includes(taal) ? taal : talen[i];
document.documentElement.lang = talen[i];
document.title = t[0] + ' · Hi Happy Electra';
document.querySelector('.status').textContent = t[1];
const home = document.querySelector('#home'), contact = document.querySelector('#contact');
home.textContent = t[27];
home.href = '../?lang=' + lang;
contact.textContent = t[24];
contact.href = '../?lang=' + lang + '#hecontact';
const artikel = document.querySelector('article'), nav = document.querySelector('nav');
const bronnen = ['02.03','00.06','00.06','02.32','ontwerp-3.md','02.32','frame/uitleg.md','frame/uitleg.md','frame/uitleg.md','frame/uitleg.md'];
let nr, stap, antwoord, tekst, id, bezig = false;
function voeg(ouder, soort, inhoud, klasse) {
 const el = document.createElement(soort);
 el.textContent = inhoud;
 if (klasse) el.className = klasse;
 ouder.append(el);
 return el;
}
function knop(ouder, naam, actie) {
 const b = voeg(ouder, 'button', naam);
 b.onclick = actie;
 return b;
}
function lijst() {
 nr = -1;
 stap = 0;
 toon();
}
function openVraag(n) {
 nr = n;
 stap = 1;
 tekst = '';
 antwoord = null;
 id = null;
 toon();
}
function toon() {
 artikel.replaceChildren();
 nav.replaceChildren();
 const q = vragen[nr]?.[i].split('|');
 if (stap) knop(artikel,t[2],lijst).id = 'lijst';
 const kop = voeg(artikel,'h1',stap ? q[0] : t[0]);
 kop.tabIndex = -1;
 kop.focus({preventScroll:true});
 window.scrollTo(0,0);
 if (!stap) {
  const groep = voeg(artikel,'div','','keuzes');
  vragen.forEach((v,n) => {
   const b = knop(groep,'',()=>openVraag(n));
   voeg(b,'b',n+1);
   voeg(b,'span',v[i].split('|')[0]);
  });
  return;
 }
 if (stap === 9) {
  voeg(artikel,'p',t[22],'status');
  return;
 }
 const balk = voeg(artikel,'progress','');
 balk.max = 8;
 balk.value = stap;
 balk.setAttribute('aria-label',stap+' / 8');
 voeg(artikel,'h2',stap+' / 8 · '+t[stap<=6 ? stap+2 : stap===7 ? 12 : 13]);
 if (stap === 1) voeg(artikel,'p',t[0]);
 if (stap === 2) {
  const vak = voeg(artikel,'div','','opties');
  for(const optie of q.slice(1,3)) voeg(vak,'section',optie);
  if (nr === 0) voeg(vak,'section',centraleKast[i]).style.gridColumn = '1 / -1';
 }
 if (stap >= 3 && stap <= 5) {
  voeg(artikel,'p',q[stap]);
  if (stap === 3) voeg(artikel,'small',t[25]+' · '+t[26]+' · '+bronnen[nr]);
 }
 knop(nav,t[20],()=>{stap--; toon()});
 if (stap <= 5 || stap === 7) {
  const verder = knop(nav,t[21],()=>{stap++; toon()});
  verder.id = 'verder';
  if (stap === 7) {
   const veld = voeg(artikel,'textarea','');
   veld.setAttribute('aria-label',t[12]);
   veld.rows = 5;
   veld.maxLength = 600;
   veld.value = tekst;
   veld.oninput = () => {
    tekst = veld.value;
    verder.disabled = !tekst.trim();
   };
   veld.oninput();
  }
 } else if (stap === 6) {
  const opties = [q[1].split('.')[0],q[2].split('.')[0],...t.slice(9,12)];
  const groep = voeg(artikel,'div','','keuzes');
  opties.forEach((naam,n)=>knop(groep,naam,()=>{
   antwoord = n;
   stap++;
   toon();
  }).setAttribute('aria-pressed',String(antwoord===n)));
 } else {
  const groep = voeg(artikel,'div','','keuzes');
  const melding = voeg(artikel,'p','');
  melding.setAttribute('role','status');
  t.slice(14,19).forEach((naam,n)=>knop(groep,naam,()=>{
   groep.querySelectorAll('button').forEach(b=>b.setAttribute('aria-pressed',String(b.textContent===naam)));
   verstuur.disabled = false;
   verstuur.onclick = ()=>zend(n,melding);
  }));
  const verstuur = knop(nav,t[19],null);
  verstuur.id = 'verder';
  verstuur.disabled = true;
 }
}
async function zend(rol,melding) {
 if (bezig) return;
 bezig = true;
 const knoppen = document.querySelectorAll('button');
 knoppen.forEach(b=>b.disabled=true);
 id ||= Array.from(crypto.getRandomValues(new Uint8Array(8)),v=>v.toString(16).padStart(2,'0')).join('');
 try {
  if (!navigator.onLine) throw Error();
  const r = await fetch('../wash/feedback.php',{
   method:'POST', headers:{'Content-Type':'application/json'}, signal:AbortSignal.timeout(15000),
   body:JSON.stringify({id,app:'experts',soort:'expert',scherm:'keuze-'+(nr+1),taal:lang,antwoord,rol,tekst})
  });
  if (!r.ok || !(await r.json()).ok) throw Error();
  tekst = '';
  stap = 9;
  toon();
 } catch {
  melding.textContent = t[23];
  knoppen.forEach(b=>b.disabled=false);
 } finally { bezig=false; }
}
lijst();
