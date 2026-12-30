'use strict';
const {plaatsen, datum, motoren} = window.ONTWERPEN;
const letters = Object.keys(plaatsen.Gemiddeld);
const stad = document.querySelector('#stad');
const artikel = document.querySelector('article');
const terug = document.querySelector('#terug');
const verder = document.querySelector('#verder');
const balk = document.querySelector('progress');
const steden = window.HE_STEDEN.lijst;
for (const [id, info] of Object.entries(steden)) stad.add(new Option(info.naam,id));
const ontwerpen = {
 A:['Hoog frame','Het paneel staat op een hoog stalen frame met bouten en betonvoeten. De machine krijgt een waterleiding en een eigen afvoerput.',
    'Er is geen dak nodig voor het paneel. Je vult de ton via een kraan.',
    'Kan de grond het frame dragen en blijft het bij harde wind stabiel?'],
 B:['Laag frame met twee motoren','Het paneel komt op een bestaand dak. Gewichten houden het gelaste frame op zijn plek. Je vult met een emmer en gebruikt een bestaande afvoer.',
    'Er hoeft geen nieuwe put te komen. De motoren delen het werk.',
    'Kan het dak het paneel dragen en houden de gewichten het frame op zijn plek?'],
 C:['Laag frame met één motor','Het paneel komt op een bestaand dak. Bouten verankeren het gelaste frame in de betonvloer. Je vult met een emmer. De stroomkast staat binnen.',
    'De bestaande afvoer kan met een pluiszeef worden gebruikt. Er zijn minder onderdelen voor de aandrijving.',
    'Is de vloer geschikt en kan de motor met natte was starten zonder te heet te worden?']
};
let stap = 0;
let cijfers, plaats;
function geld(v){
 const n = Math.round(v*(plaats?.koers ?? 1));
 return (plaats?.munt ?? '€')+' '+n.toLocaleString('nl-NL');
}
function schets(k){
 const {aantal,wielen}=cijfers[k];
 const hoog=k==='A';
 const panel = hoog?'M110 126V29H234V126':'M12 63L64 32L112 63H12V126H90V63';
 const voet = k==='A'?'M98 116h26v14H98z M220 116h26v14h-26z':
   k==='B'?'M102 102h25v20h-25z M216 102h25v20h-25z':'M109 116v16m-6 -14h12m119 -2v16m-6 -14h12';
 return `<svg viewBox="0 0 310 145" role="img" aria-label="${ontwerpen[k][0]}">
 <g stroke="#223759" stroke-width="3" stroke-linejoin="round" fill="none">
 <path d="M8 126H302" stroke="#859bb0"/>
 <path d="${panel}" fill="${hoog?'none':'#f3d9aa'}"/>
 <g transform="${hoog?'translate(104 14)':'translate(6 44) rotate(-23) scale(.5)'}">
 <rect width="138" height="19" rx="3" fill="#37649c"/>
 <path d="M28 0v19M55 0v19M82 0v19M110 0v19M0 10h138" stroke="#acd3fa" stroke-width="1.5"/></g>
 <path d="M110 125V95H234V125M110 119H234" stroke-width="5"/>
 <path d="${voet}" fill="#9eaebe"/>
 <g transform="rotate(-12 174 68)">
 <rect x="123" y="46" width="100" height="43" rx="11" fill="#357fc4"/>
 <path d="M149 46v43M195 46v43" stroke="#a9d8fa"/>
 <ellipse cx="221" cy="68" rx="10" ry="21" fill="#a9d8fa"/>
 <ellipse cx="222" cy="68" rx="5" ry="14" fill="#254677"/></g>
 ${Array.from({length:wielen},(_,i)=>`<circle cx="${130+i*84/(wielen-1)}" cy="91" r="5" fill="#eef5fc"/>`).join('')}
 ${Array.from({length:aantal},(_,i)=>`<rect x="${142+i*34}" y="101" width="25" height="13" rx="4" fill="#ffc340"/>`).join('')}
 </g></svg>`;
}
function prijzen(k,regels){
 const d=cijfers[k];
 return `<section><h2>${k} · Schatting</h2><small>${d.open} prijzen ontbreken en zijn niet meegeteld.</small>
 ${regels.map(([naam,v])=>`<div class="rij"><span>${naam}</span><b>${geld(v)}</b></div>`).join('')}</section>`;
}
function ontwerp(k){
 const [naam,inhoud,hulp,vraag]=ontwerpen[k], d=cijfers[k];
 return [k+' · '+naam,`<figure>${schets(k)}<figcaption>Dit is geen bouwtekening.</figcaption></figure>
 <p>${inhoud}</p><p>${d.aantal} ${d.aantal===1?'motor':'motoren'} en ${d.wielen} steunwielen.</p>
 ${prijzen(k,[['Gewoon',d.Eerstegewoon],['Laag',d.Eerstelaag],['Hoog',d.Eerstehoog]])}
 <h2>Wat helpt?</h2><p>${hulp}</p><h2>Wat zoeken we nog uit?</h2><p>${vraag}</p>`];
}
const stappen=[
 ()=>['Waarom drie ontwerpen?',`<p>Op de ene binnenplaats is er een stevig dak. Op de andere is er ruimte voor een apart frame. Ook de vloer en de afvoer verschillen.</p>
 <p>Vergelijk wat er nodig is om op jullie plek veilig te wassen. Kies bovenaan een stad om de schattingen in lokaal geld te zien.</p>
 <p>Zonder stad zie je het gemiddelde in euro’s.</p>`],
 ...letters.map(k=>()=>ontwerp(k)),
 ()=>['De ontwerpen naast elkaar',`<p>Bij de eerste machine kopen we gereedschap. Bij de volgende gebruiken we dat opnieuw.</p>
 <div class="naast">${letters.map(k=>prijzen(k,[['Eerste machine',cijfers[k].Eerstegewoon],['Volgende machine',cijfers[k].Volgendegewoon]])).join('')}</div>
 <p>De bedragen zijn de gewone schattingen met nieuwe ruitenwissermotoren.</p>`],
 ()=>['Welke motor en hoeveel?',`<p>Hier zie je de kosten van de hele eerste machine per motorsoort. Een reductiemotor draait langzamer door tandwielen. Een borstelloze motor werkt zonder koolborstels.</p>
 ${letters.map(k=>`<h2>${k} · ${cijfers[k].aantal} ${cijfers[k].aantal===1?'motor':'motoren'}</h2>`+prijzen(k,motoren.map((m,i)=>[m,cijfers[k].motorprijzen[i]]))).join('')}
 <p>We moeten nog testen hoe elke motor start en stopt met een volle ton natte was.</p>`],
 ()=>['Wat weten we nog niet?',`<p>De mensen die prijzen verzamelen vragen nog bedragen op bij winkels en vakmensen. Ook de praktijkproeven staan open.</p>
 <ul><li>Blijven de wielen goed lopen met natte was?</li><li>Hoe warm worden de motoren en hoeveel stroom gebruiken ze?</li>
 <li>Werken de beveiliging en de noodstop volgens de elektricien?</li><li>Zijn dak, frame en bevestiging bestand tegen wind en beweging?</li>
 <li>Loopt het water weg, blijft de kleding heel en is onderhoud haalbaar?</li></ul>`],
 ()=>['Samen beslissen',`<p>Als de gegevens er zijn, vergelijken mama en dochter, de wasvrouwen, de organisatie en haar partners, John en zijn dochter de ontwerpen samen.</p>
 <h2>Waar letten we op?</h2><ul><li>Veiligheid voor iedereen op de binnenplaats.</li><li>Hoe schoon de was wordt en of de kleding heel blijft.</li>
 <li>Het geld voor bouwen, wassen en onderhoud.</li><li>De ruimte, het water en de afvoer op de plek.</li><li>Wie de machine kan repareren en aan onderdelen kan komen.</li></ul>
 <p class="status"><strong>Zonder goede keuring gaat een ontwerp niet door.</strong></p>`]
];
function toon(){
 plaats=steden[stad.value];
 cijfers=plaatsen[plaats?.naam ?? 'Gemiddeld'];
 const [titel,inhoud]=stappen[stap]();
 artikel.innerHTML='<h1 tabindex="-1">'+titel+'</h1>'+inhoud;
 balk.max=stappen.length;
 balk.value=stap+1;
 document.querySelector('#stap').textContent=balk.value+' van '+balk.max;
 terug.hidden=!stap;
 verder.textContent=stap===stappen.length-1?'Naar het begin':'Volgende';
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
document.querySelector('footer').textContent='Schattingen van '+datum.split('-').reverse().join('-');
toon();
