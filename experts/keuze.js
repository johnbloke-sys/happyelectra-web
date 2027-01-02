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
function illustratie(ouder,n){
 const vormen={
  3:'<rect x="26" y="14" width="68" height="37" rx="10"/><ellipse cx="93" cy="32" rx="8" ry="18" fill="#a2dcff"/><path d="M45 14v37M72 14v37"/>',
  4:'<path d="M12 56H110M12 56L95 8M50 56Q50 45 45 37" fill="none"/><rect x="30" y="27" width="65" height="24" rx="6" transform="rotate(-30 30 51)"/>',
  6:'<path d="M23 12H44V47H103V58H23Z"/><circle cx="34" cy="32" r="7" fill="#ffc340"/>',
  7:'<path d="M10 44H110V59H10Z" fill="#bbc6d0"/><path d="M51 6H69V34H92V44H28V34H51Z"/><path d="M37 27V54M83 27V54"/>',
  8:'<path d="M10 57L60 23L110 57" fill="#edc598"/><path d="M10 50L60 16L52 5L2 39Z"/><path d="M19 28L27 39M36 16L44 27"/>',
  9:'<path d="M13 21H52V32H13ZM52 26H84V45H74V36H52Z"/><path d="M63 45V60H96V45" fill="#54bfb2"/>'
 };
 if(!vormen[n])return;
 const img=voeg(ouder,'img','');
 img.alt='';
 img.width=96;
 img.height=52;
 img.style.maxWidth='100%';
 img.src='data:image/svg+xml,'+encodeURIComponent('<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 120 65"><g stroke="#223759" stroke-width="3" fill="#498bd0" stroke-linejoin="round">'+vormen[n]+'</g></svg>');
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
  const link = voeg(artikel,'a',['Vergelijk de twee wastonnen','Compare the two washing drums','Comparer les deux tambours','Compara los dos tambores','Linganisha mapipa mawili ya kufulia'][i],'model');
  link.href = 'ton.html?lang='+lang;
  const groep = voeg(artikel,'div','','keuzes');
  vragen.forEach((v,n) => {
   const b = knop(groep,'',()=>openVraag(n));
   voeg(b,'b',n+1);
   illustratie(b,n);
   voeg(b,'span',v[i].split('|')[0]);
  });
  return;
 }
 if (stap === 9) {
  voeg(artikel,'p',t[22],'status');
  return;
 }
 if(stap<=2)illustratie(artikel,nr);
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
  await stuurAdvies(id,{scherm:'keuze-'+(nr+1),antwoord,rol,tekst});
  tekst = '';
  stap = 9;
  toon();
 } catch {
  melding.textContent = t[23];
  knoppen.forEach(b=>b.disabled=false);
 } finally { bezig=false; }
}
async function stuurAdvies(id,gegevens) {
  if (!navigator.onLine) throw Error();
  const r = await fetch('../wash/feedback.php',{
   method:'POST', headers:{'Content-Type':'application/json'}, signal:AbortSignal.timeout(15000),
   body:JSON.stringify({id,app:'experts',soort:'expert',taal:lang,...gegevens})
  });
  if (!r.ok || !(await r.json()).ok) throw Error();
}
if (!document.querySelector('#ton')) lijst();

// De 3D-pagina leest ook de oude adressen met ontwerp en frame.
const modellen = document.getElementById('ontwerpen');
modellen.querySelector('summary').textContent = ['Ontwerpen in 3D','3D designs','Modèles 3D','Diseños en 3D','Miundo ya 3D'][i];
modellen.open = location.hash === '#ontwerpen';
const lassen = ['Gelast','Welded','Soudé','Soldado','Iliyochomelewa'][i];
const bouten = ['Met bouten','Bolted','Boulonné','Atornillado','Yenye bolti'][i];
for (const [ontwerp, namen] of [
 ['C',['Laag frame met één motor','Low frame with one motor','Cadre bas à un moteur','Bastidor bajo con un motor','Fremu fupi yenye mota moja']],
 ['B',['Laag frame met twee motoren','Low frame with two motors','Cadre bas à deux moteurs','Bastidor bajo con dos motores','Fremu fupi yenye mota mbili']],
 ['A',['Hoog frame','High frame','Cadre haut','Bastidor alto','Fremu ndefu']],
 ['D',['Kantelbare ton','Tilting drum','Tambour basculant','Tambor basculante','Pipa linaloinama']]
]) {
 const rij = voeg(modellen,'p','');
 const laag = ontwerp === 'C' || ontwerp === 'B';
 if (laag) voeg(rij,'strong',namen[i]+' · ');
 for (const frame of laag ? ['gelast','bouten'] : ['']) {
  const adres = new URLSearchParams({lang,ontwerp});
  if (frame) adres.set('frame',frame);
  voeg(rij,'a',laag ? (frame==='bouten' ? bouten : lassen) : namen[i]).href = '../3d.html?'+adres+'#was';
 }
}
