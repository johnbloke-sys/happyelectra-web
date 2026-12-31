'use strict';
const {plaatsen, datum, motoren} = window.ONTWERPEN;
const letters = ['C','B','A','D']; // van goedkoop en simpel naar duur en ingewikkeld
const nr = k => letters.indexOf(k)+1;
// Zonder stad: van de laagste schatting (goedkoopste stad) tot de hoogste (duurste stad). Geen gemiddelde.
const perStad = Object.entries(plaatsen).filter(([s])=>s!=='Gemiddeld');
function uiterste(k,veld,hoog){
 return perStad.map(([s,d])=>[d[k][veld],s]).sort((a,b)=>hoog?b[0]-a[0]:a[0]-b[0])[0];
}
const stad = document.querySelector('#stad');
const artikel = document.querySelector('article');
const terug = document.querySelector('#terug');
const verder = document.querySelector('#verder');
const balk = document.querySelector('progress');
const steden = window.HE_STEDEN.lijst;
for (const [id, info] of Object.entries(steden)) stad.add(new Option(info.naam,id));
let taal=new URLSearchParams(location.search).get('lang');
if(!taal) try { taal=localStorage.getItem('he_lang'); } catch {}
if(!['nl','en','fr','es','sw','tw','su'].includes(taal)) taal='nl';
const lang=taal==='tw'?'en':taal==='su'?'fr':taal;
const kolom=['nl','en','fr','es','sw'].indexOf(lang);
const t=(id,getal)=>teksten[id][kolom].replace('@',getal);
document.documentElement.lang=lang;
document.title=t('titel')+' · Hi Happy Electra';
const home=document.querySelector('#home');
home.href='../?lang='+taal;
home.textContent=t('home');
const expert=document.querySelector('#expert');
expert.href='../experts/?lang='+taal;
expert.textContent=["Help ons kiezen (voor vakmensen)", "Help us choose (for specialists)", "Aidez-nous à choisir (professionnels)", "Ayúdanos a elegir (profesionales)", "Tusaidie kuchagua (kwa wataalamu)"][kolom];
document.querySelector('.status strong').textContent=t('status');
document.querySelector('.status').lastChild.textContent=' '+t('bouw');
stad.parentNode.firstChild.textContent=t('stad')+' ';
stad.options[0].textContent=t('gem');
balk.setAttribute('aria-label',t('stap'));
terug.textContent=t('terug');
const params=new URLSearchParams(location.search);
if([...stad.options].some(o=>o.value===params.get('stad'))) stad.value=params.get('stad');
let stap=letters.indexOf(params.get('ontwerp'))+1, cijfers, plaats;
function geld(v){
 const eenheid=plaats?.rond ?? 1;
 const n=plaats?Math.ceil(v*plaats.koers/eenheid)*eenheid:Math.round(v);
 return (plaats?.munt ?? '€')+'\u00a0'+n.toLocaleString(lang);
}
function marge(k,soort){
 if(plaats) return geld(cijfers[k][soort+'laag'])+' – '+geld(cijfers[k][soort+'hoog']);
 return geld(uiterste(k,soort+'laag')[0])+' – '+geld(uiterste(k,soort+'hoog',true)[0]);
}
function uitersten(k){
 const [laag,s1]=plaats?[cijfers[k].Eerstelaag]:uiterste(k,'Eerstelaag');
 const [hoog,s2]=plaats?[cijfers[k].Eerstehoog]:uiterste(k,'Eerstehoog',true);
 return [[t('richt')+(s1?' ('+s1+')':''),laag],[t('hoogste')+(s2?' ('+s2+')':''),hoog]];
}
function schets(k){
 const {aantal,wielen}=cijfers[k];
 const hoog=k==='A'||k==='D';
 const panel = hoog?'M110 126V29H234V126':'';
 const voet = hoog?'M98 116h26v14H98z M220 116h26v14h-26z':
   k==='B'?'M102 102h25v20h-25z M216 102h25v20h-25z':'M109 116v16m-6 -14h12m119 -2v16m-6 -14h12';
 return `<svg viewBox="0 0 310 145" role="img" aria-label="${t(k)}">
 <g stroke="#223759" stroke-width="3" stroke-linejoin="round" fill="none">
 <path d="M8 126H302" stroke="#859bb0"/>
 <g stroke-width="2">
 <path fill="#f3d9aa" d="M12 126V63L65 32L113 63V126Z"/>
 <path fill="#b47445" d="M23 126V79H48V126Z"/>
 <path fill="#97dbe0" d="M59 76H94V103H59Z"/><path d="M76 76V103M59 89H94M6 66L65 31L118 66"/>
 <path fill="#344153" d="M257 126V70Q275 58 293 70V126Z"/>
 <path d="M257 80H293M257 91H293M257 102H293M268 65V59H282V65"/>
 <rect x="273" y="95" width="25" height="31" rx="4" fill="#3972af"/>
 <path fill="#ffd347" d="M252 126V105H270V126Z"/><path d="M255 105V100H263V105M272 99H299"/>
 <path fill="#50b6ad" d="M236 111H251L249 126H238Z"/>
 </g>
 <path d="${panel}" fill="${hoog?'none':'#f3d9aa'}"/>
 <g transform="${hoog?'translate(104 14)':'translate(7 55) rotate(-30.8) scale(.48)'}">
 <rect width="138" height="19" rx="3" fill="#37649c"/>
 <path d="M28 0v19M55 0v19M82 0v19M110 0v19M0 10h138" stroke="#acd3fa" stroke-width="1.5"/></g>
 <path d="M110 125V95H234V125M110 119H234" stroke-width="5"/>
 <path d="${voet}" fill="#9eaebe"/>
 ${k==='D'?'<path d="M113 70V96H236V70" stroke-width="5"/><circle cx="175" cy="96" r="6" fill="#ffc340"/>':''}
 <g transform="rotate(-12 174 68)">
 <rect x="123" y="46" width="100" height="43" rx="11" fill="#357fc4"/>
 <path d="M149 46v43M195 46v43" stroke="#a9d8fa"/>
 <ellipse cx="221" cy="68" rx="10" ry="21" fill="#a9d8fa"/>
 <ellipse cx="222" cy="68" rx="5" ry="14" fill="#254677"/>
 <path d="M124 99H222" stroke-width="4"/>
 ${Array.from({length:wielen},(_,i)=>`<circle cx="${132+i*82/(wielen-1)}" cy="94" r="5" fill="#eef5fc"/>`).join('')}</g>
 ${Array.from({length:aantal},(_,i)=>`<rect x="${142+i*34}" y="101" width="25" height="13" rx="4" fill="#ffc340"/>`).join('')}
 </g></svg>`;
}
function prijzen(k,regels){
 return `<section><h2>${nr(k)} · ${t('schatting')}</h2><small>${t('open',cijfers[k].open)}</small>
 ${regels.map(([naam,v])=>`<div class="rij"><span>${teksten[naam]?t(naam):naam}</span><b>${typeof v==='string'?v:geld(v)}</b></div>`).join('')}</section>`;
}
function aantal(d){
 return d.aantal+' '+t(d.aantal===1?'motor':'motoren');
}
function ontwerp(k){
 const d=cijfers[k];
 return [nr(k)+' · '+t(k),`<figure>${schets(k)}<figcaption>${t('tekening')}</figcaption></figure>
 <p>${t('rang'+k)}</p><p>${t('info'+k)}</p><p>${aantal(d)} ${t('wielen',d.wielen)}.</p>
 ${prijzen(k,uitersten(k))}
 ${k==='C'?`<p>${t('later',geld(d.tweede))}</p>`:''}
 <h2>${t('helpt')}</h2><p>${t('hulp'+k)}</p>
 <h2>${t('check')}</h2><p>${t('vraag'+k)}</p>
 ${k==='A'||k==='D'?'':`<p class="status">${t('dak')}</p>`}`];
}
const stappen=[
 ()=>[t('waarom'),`<p>${t('volgorde')}</p>
 <ol>${letters.map(k=>`<li><strong>${t(k)}</strong><br>${uitersten(k).map(([n,v],i)=>i?n+': '+geld(v):'<b>'+n+': '+geld(v)+'</b>').join('<br>')}<br>${t('rang'+k)} ${t('open',cijfers[k].open)}</li>`).join('')}</ol>
 <p>${t('doel')}</p><p>${t('intro')}</p><p>${t('kies')}</p>`],
 ...letters.map(k=>()=>ontwerp(k)),
 ()=>[t('vergelijk'),`<p>${t('gereedschap')}</p>
 <div class="naast">${letters.map(k=>prijzen(k,[['eerste',marge(k,'Eerste')],['volgende',marge(k,'Volgende')]])).join('')}</div>`],
 ()=>[t('soorten'),`<p>${t('uitleg')}</p>
 ${letters.map(k=>`<h2>${nr(k)} · ${aantal(cijfers[k])}</h2>`+prijzen(k,motoren.map((m,i)=>['m'+i,plaats?cijfers[k].motorprijzen[i]:(p=>geld(Math.min(...p))+' – '+geld(Math.max(...p)))(perStad.map(([,d])=>d[k].motorprijzen[i]))]))).join('')}
 <p>${t('proef')}</p>`],
 ()=>[t('onbekend'),`<p>${t('winkel')}</p><ul>${['wieltest','stroom','stop','wind','afvoer'].map(id=>'<li>'+t(id)+'</li>').join('')}</ul>`],
 ()=>[t('samen'),`<p>${t('besluit')}</p><p>${t('criteria')}</p><p class="status"><strong>${t('keuring')}</strong></p>`]
];
function toon(){
 plaats=steden[stad.value];
 cijfers=plaatsen[plaats?.naam ?? 'Gemiddeld'];
 const [titel,inhoud]=stappen[stap]();
 artikel.innerHTML='<h1 tabindex="-1">'+titel+'</h1>'+inhoud;
 if(stap>=1 && stap<=letters.length){
  const link=document.createElement('a');
  link.href='../3d.html?'+new URLSearchParams({lang:taal,ontwerp:letters[stap-1],stad:stad.value})+'#was';
  link.className='model';
  link.textContent=t('model');
  artikel.append(link);
 }
 balk.max=stappen.length;
 balk.value=stap+1;
 document.querySelector('#stap').textContent=balk.value+' '+t('van')+' '+balk.max;
 terug.hidden=!stap;
 verder.textContent=stap===stappen.length-1?t('begin'):t('verder');
}
function ga(n){
 stap=n;
 toon();
 artikel.querySelector('h1').focus({preventScroll:true});
 window.scrollTo(0,0);
}
stad.onchange=toon;
terug.onclick=()=>ga(stap-1);
verder.onclick=()=>ga((stap+1)%stappen.length);
document.querySelector('footer').textContent=t('datum')+' '+datum.split('-').reverse().join('-');
toon();
