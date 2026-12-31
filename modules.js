/* Modules van de site (0.370, idee John 25-12): elk onderdeel is een eigen bouwsteen.
   aan:0 zet alleen die ene module uit; de rest van de site blijft zoals hij is. De versie gaat altijd vooruit, een module kan terug.
   Modules met alleen teksten staan hier ook, met de naam van de wijziging in git (commit 'module <sleutel>'), zodat je precies die ene wijziging kunt terugdraaien. */
window.HE_MOD={
 relatief:{aan:1,naam:"Een groot bedrag, in kleine stappen",soort:"schakelaar"},
 elektickets:{aan:0,naam:"Taken voor de elektricien",soort:"schakelaar"},
 opscherm:{aan:1,naam:"Op telefoonscherm",soort:"schakelaar"},
 aardlek:{aan:1,naam:'Eigen aardlekstekker',soort:'schakelaar'},
 powerteam:{aan:1,naam:'Vraag het Ama en het Power Team',soort:'schakelaar'},
 standen:{aan:1,sinds:'0.393',naam:'Startscherm in drie standen, Meer en één paneel voor de instellingen',soort:'schakelaar'},
 veldhulp:{aan:1,naam:'Hulp bij veldvragen',soort:'schakelaar'},
 taakkosten:{aan:1,naam:'Een taak kost je niets',soort:'schakelaar'},
 oppad:{aan:1,sinds:'0.393',naam:'Scherm voor op pad',soort:'schakelaar'},
 kraam:{aan:1,sinds:'0.384',naam:'Eten verkopen: de weg naar de rekenpagina voor de eerste eetkraam',soort:'schakelaar'},
 veilig:{aan:1,sinds:'0.370',naam:'Data Collector: veilig op pad',soort:'schakelaar'},
 leeftijd:{aan:1,sinds:'0.370',naam:'Aanmelden: eerst antwoord op 18 jaar of ouder',soort:'schakelaar'},
 kaarttaal:{aan:1,sinds:'0.370',naam:'Taakkaarten helemaal in Frans, Spaans en Swahili',soort:'schakelaar'},
 bedacht:{aan:1,sinds:'0.370',naam:'Ons verhaal in 8 minuten: eerst zeggen dat het bedacht is',soort:'schakelaar'},
 kookveilig:{aan:1,sinds:'0.370',naam:'Koken: zes dingen die iedereen moet weten',soort:'schakelaar'},
 stad:{aan:1,sinds:'0.371',naam:'Verder waar je was: ook jouw stad en jouw munt blijven staan',soort:'schakelaar'},
 stemmen:{aan:1,sinds:'0.372',naam:'Vier openingen op het startscherm, elk voor een andere lezer',soort:'schakelaar'},
 ontwerp:{aan:1,sinds:'0.372',naam:'Wat werkt al en wat is nog een ontwerp: label bij elke machine (stand.js)',soort:'schakelaar'},
 labels:{aan:1,sinds:'0.394',naam:'Drie labels op elke taak, en de knop: wat kan ik vanaf huis doen?',soort:'schakelaar'},
 meerkeuze:{aan:1,sinds:'0.394',naam:'Kies wat past: meer dan één antwoord',soort:'schakelaar'},
 bundel:{aan:1,sinds:'0.372',naam:'Kleine taken samen als een ochtend werk, en een vergoeding per persoon',soort:'schakelaar'}
};
window.heMod=function(k){ var m=window.HE_MOD[k]; return !m||m.aan!==0; };

// Eén bron voor de taakkaarten, vragen en apparaten, ook in de 3D-uitleg.
window.heMelding=function(soort,taal){
 const tekst={
  apparaat:['Schok, rook of schade? Stop. Raak niets aan. Bel een elektricien. Bel bij direct gevaar de hulpdiensten.',
   'Shock, smoke or damage? Stop. Touch nothing. Call an electrician. In immediate danger call emergency services.',
   'Décharge, fumée ou dégâts ? Arrêtez. Ne touchez à rien. Appelez un électricien. En danger immédiat, appelez les secours.',
   '¿Descarga, humo o daños? Para. No toques nada. Llama a un electricista. Ante peligro inmediato llama a emergencias.',
   'Mshtuko, moshi au uharibifu? Simama. Usiguse kitu. Mpigie fundi umeme. Ukiwa hatarini piga huduma za dharura.'],
  taak:['Voelt het onveilig of vraagt iemand om geld? Stop en bel John via Contact. Bij direct gevaar bel je de hulpdiensten.',
   'Feeling unsafe or asked for money? Stop and call John via Contact. In immediate danger call emergency services.',
   'En danger ou on vous demande de l’argent ? Arrêtez et appelez John via Contact. En urgence, appelez les secours.',
   '¿Sientes peligro o te piden dinero? Para y llama a John desde Contacto. En peligro inmediato llama a emergencias.',
   'Hujisikii salama au unaombwa pesa? Simama na umpigie John kupitia Mawasiliano. Ukiwa hatarini piga huduma za dharura.'],
  privacy:['John krijgt je antwoorden na verzending. Wil je ze laten wissen? Vraag het hem via Contact met je code. Op deze telefoon kan een kopie blijven staan.',
   'John receives submitted answers. To request deletion, send him your code via Contact. A copy may remain on this phone.',
   'John reçoit les réponses envoyées. Pour demander leur suppression, donnez-lui votre code via Contact. Une copie peut rester sur ce téléphone.',
   'John recibe tus respuestas al enviarlas. Para pedir que se borren, dale tu código en Contacto. Puede quedar una copia en este teléfono.',
   'John hupokea majibu unayotuma. Kuomba yafutwe, mpe msimbo wako kupitia Mawasiliano. Nakala inaweza kubaki kwenye simu hii.'],
  samen:['Je kunt samen met iemand uit de familie invullen. Zet alleen de teller op de foto.',
   'You can fill this in with a family member. Photograph only the meter.',
   'Vous pouvez répondre en famille. Ne photographiez que le compteur.',
   'Puedes responder con un familiar. Fotografía solo el contador.',
   'Unaweza kujibu pamoja na mtu wa familia. Piga picha ya mita pekee.']
 };
 const l=taal||(window.curUILang&&window.curUILang())||'en';
 return tekst[soort][({nl:0,fr:2,su:2,es:3,sw:4})[l]??1];
};

// Alleen de hoofdsite biedt installatie aan. Bewaar de uitnodiging tot de tik.
(function(){
 if(!heMod('opscherm') || !document.querySelector('link[href="manifest.json"]')) return;
 const standalone=matchMedia('(display-mode: standalone)');
 let promptEvent, installed=navigator.standalone || standalone.matches;
 const copy={
 nl:['Zet op mijn telefoonscherm','Dit is geen app uit de winkel. Je opent de site met één tik. Een deel werkt ook zonder internet (ongeveer 2,2 MB).','Tik op de drie puntjes.','Kies Toevoegen aan startscherm of App installeren.','Bevestig.','Tik op het menu met drie streepjes.','Kies Pagina toevoegen aan en dan Startscherm.','Tik op Voeg toe.','Tik in Safari op Deel.','Kies Zet op beginscherm.','Op de iPhone gaan je antwoorden mogelijk niet mee. Verstuur ze eerst vanuit je browser.','Open het menu.','Kies Openen in browser.','Tik daar weer op deze knop.','Tik op Toevoegen.'],
 en:['Add to my home screen','This is not an app from a store. Open the site with one tap. Part works offline too (about 2.2 MB).','Tap the three dots.','Choose Add to Home screen or Install app.','Confirm.','Tap the three-line menu.','Choose Add page to, then Home screen.','Tap Add.','Tap Share in Safari.','Choose Add to Home Screen.','On iPhone your answers may stay in the browser. Send them from your browser first.','Open the menu.','Choose Open in browser.','Tap this button there again.','Tap Add.'],
 fr:['Ajouter à mon écran d’accueil','Cette application ne vient pas d’une boutique. Ouvrez le site en un geste. Une partie fonctionne hors ligne (environ 2,2 Mo).','Touchez les trois points.','Choisissez Ajouter à l’écran d’accueil ou Installer l’application.','Confirmez.','Touchez le menu à trois lignes.','Choisissez Ajouter la page à puis Écran d’accueil.','Touchez Ajouter.','Dans Safari, touchez Partager.','Choisissez Sur l’écran d’accueil.','Sur iPhone, vos réponses peuvent rester dans le navigateur. Envoyez-les d’abord depuis le navigateur.','Ouvrez le menu.','Choisissez Ouvrir dans le navigateur.','Touchez à nouveau ce bouton.','Touchez Ajouter.'],
 es:['Añadir a mi pantalla de inicio','No es una aplicación de una tienda. Abre el sitio con un toque. Una parte funciona sin internet (unos 2,2 MB).','Toca los tres puntos.','Elige Añadir a pantalla de inicio o Instalar aplicación.','Confirma.','Toca el menú de tres líneas.','Elige Añadir página a y luego Pantalla de inicio.','Toca Añadir.','En Safari, toca Compartir.','Elige Añadir a pantalla de inicio.','En iPhone tus respuestas pueden quedar en el navegador. Envíalas primero desde allí.','Abre el menú.','Elige Abrir en el navegador.','Vuelve a tocar este botón allí.','Toca Añadir.'],
 sw:['Ongeza kwenye skrini yangu ya mwanzo','Hii si programu ya dukani. Fungua tovuti kwa mguso mmoja. Sehemu yake hufanya kazi bila intaneti (takriban MB 2.2).','Gusa nukta tatu.','Chagua Ongeza kwenye skrini ya mwanzo au Sakinisha programu.','Thibitisha.','Gusa menyu ya mistari mitatu.','Chagua Ongeza ukurasa kwenye, kisha Skrini ya mwanzo.','Gusa Ongeza.','Katika Safari, gusa Shiriki.','Chagua Ongeza kwenye skrini ya mwanzo.','Kwenye iPhone majibu yanaweza kubaki kwenye kivinjari. Yatume kwanza kutoka hapo.','Fungua menyu.','Chagua Fungua kwenye kivinjari.','Gusa tena kitufe hiki huko.','Gusa Ongeza.']
 };
 function hide(){installed=true;document.querySelectorAll('.opscherm').forEach(x=>x.remove());}
 addEventListener('appinstalled',hide);
 standalone.addListener(e=>{if(e.matches)hide()});
 addEventListener('beforeinstallprompt',e=>{if(!installed){e.preventDefault();promptEvent=e}});
 const ua=navigator.userAgent, ios=/iPhone|iPad|iPod/.test(ua)||navigator.platform==='MacIntel'&&navigator.maxTouchPoints>1;
 const steps=/WhatsApp|FBAN|FBAV|Instagram|; wv\)/i.test(ua)?[11,12,13]:ios?[8,9,7]:/SamsungBrowser/.test(ua)?[5,6,14]:[2,3,4];
 window.heOpScherm=function(parent,lang){
  if(installed||!parent)return;
  const t=copy[lang==='su'?'fr':lang]||copy.en;
  const box=document.createElement('div');
  box.className='opscherm';box.style.cssText='grid-column:1/-1;min-width:0;margin:14px auto;max-width:560px';
  function add(tag,msg,to=box){const n=document.createElement(tag);n.textContent=msg;to.appendChild(n);return n}
  const b=add('button',t[0]); b.type='button'; b.className='btn'; b.style.cssText='display:flex;align-items:center;justify-content:center;gap:10px;margin-inline:auto;min-height:44px;white-space:normal;text-align:center;max-width:100%';
  b.insertAdjacentHTML('afterbegin','<svg aria-hidden="true" width="22" height="22" viewBox="0 0 24 24" style="flex:none" fill="none" stroke="var(--sun,#e69b00)" stroke-width="2.4" stroke-linecap="round"><rect x="5" y="2" width="14" height="20" rx="3"/><path d="M9 10h6m-3-3v6m-1 5h2"/></svg>');
  const info=add('div','');info.hidden=true; info.setAttribute('aria-live','polite');
  add('p',t[1],info);if(ios)add('strong',t[10],info);
  const list=add('ol','',info);
  steps.forEach(i=>add('li',t[i],list));
  const drawing=steps[0]===8?'M5 10v11h14V10M12 15V3m-5 5 5-5 5 5':steps[0]===5?'M4 5h16M4 12h16M4 19h16':'M12 5v.1M12 12v.1M12 19v.1';
  list.firstChild.insertAdjacentHTML('afterbegin','<svg aria-hidden="true" width="20" height="20" viewBox="0 0 24 24" style="vertical-align:middle;margin-right:10px"><path fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" d="'+drawing+'"/></svg>');
  b.onclick=async function(){
   info.hidden=!info.hidden;b.setAttribute('aria-expanded',String(!info.hidden));
   if(info.hidden)return;
   list.hidden=false;
   if(promptEvent&&!ios){
    const ev=promptEvent;promptEvent=null;list.hidden=true;
    try{await ev.prompt();if((await ev.userChoice).outcome==='accepted')hide();else list.hidden=false}
    catch(e){list.hidden=false}
   }
  };
  parent.appendChild(box);
 };
})();

// Standaard niet laden. Ook bij vrijgave blijft dit een interne lijst zonder startknoppen.
if(window.heMod('elektickets') && document.querySelector('link[href="manifest.json"]')){
 const script=document.createElement('script');
 script.src='interface/elektickets.js';
 document.head.appendChild(script);
}

// Eén uitleg per plek. De huur is een voorbeeld voor Kumasi, geen lokale offerte.
window.heRelatief=function(plek){
 const taal=window.curUILang?.()||'en';
 const groepen={
  prijs:[1,2,5],was0:[1,2],naai0:[1,2],hh_charcoal:[1,2],
  details:[3,4,5],part:[3,4,5],ondernemer:[3,4,5],
  giver:[3,4,7],giver_gh:[3,4,7],werk:[4,6],jong_gh:[4,6],jong_nl:[4,6]
 };
 const ids=groepen[plek];
 const stapTekst={nl:'Bekijk de volgende stap',fr:'Voir la prochaine étape',su:'Voir la prochaine étape',es:'Ver el próximo paso',sw:'Ona hatua inayofuata'}[taal]||'See the next step';
 const stapKnop=plek==='giver'||plek==='giver_gh'?'<p><a class="actieknop" style="display:inline-flex;align-items:center;min-height:44px;padding:6px 18px;border-radius:999px;background:#ffca55;color:#1c2350;font-weight:700;text-decoration:none" href="stappen/?lang='+encodeURIComponent(taal)+'">'+stapTekst+'</a></p>':'';
 if(!heMod('relatief')||!ids||!['nl','en','tw'].includes(taal)) return stapKnop;
 const nl=taal==='nl', t=(n,e)=>nl?n:e;
 const tekst=[
  t('Een groot bedrag, in kleine stappen','A large amount, in small steps'),
  t('Jij betaalt dit niet in één keer. Je huurt, zonder borg. Wat je per week of per teil betaalt, staat erbij.',
    'You don’t pay this all at once. You rent without a deposit. You can see what you pay per week or per tub.'),
  t('We beginnen klein. Een Alles-Koker heeft geen zonnepaneel nodig, en ook geen wasmachine.',
    'We start small. An All-Cooker needs neither a solar panel nor a washing machine.'),
  t('We bouwen één binnenplaats tegelijk. Pas als die werkt, komt de volgende.',
    'We set up one compound at a time. We start the next one only when the first one works.'),
  t('Een deel van het geld gaat naar mensen in de stad: bouwers, elektriciens en Data Collectors.',
    'Some of the money goes to people in the city, including builders, electricians and Data Collectors.'),
  t('We willen dat een machine jaren meegaat en door meer mensen wordt gebruikt. Hoe lang precies, moeten we nog meten.',
    'We want each machine to last for years and to be used by several people. We still need to measure exactly how long it lasts.'),
  t('Veel soorten werk? Je kiest één taak. Niemand hoeft alles te kunnen.',
    'Many kinds of work? You choose one task. Nobody needs to know how to do everything.')
 ];
 const euro=v=>'€ '+v.toLocaleString(nl?'nl-NL':'en-GB',{minimumFractionDigits:Number.isInteger(v)?0:2,maximumFractionDigits:2});
 const huur=[];
 const tarief=(naam,v)=>{ if(Number.isFinite(v)) huur.push(naam+' · '+euro(v)); };
 if(plek==='prijs'||plek==='was0') tarief(t('Wassen per teil','Washing per tub'),RKB('wassen','huur')/RKK());
 if(plek==='prijs'||plek==='naai0') tarief(t('Naaien per week','Sewing per week'),RKB('naaien','bijdrage_week_eur'));
 if(plek==='prijs'||plek==='hh_charcoal') tarief(t('Alles-Koker Start per week','All-Cooker Start per week'),RKB('koken','huur_alleskoker')/RKK()*12/52);
 const schat=t('Schatting','Estimate');
 const deel=RKB('bouwen','begrenzer');
 if(deel>0) tekst[7]=t('Ook een klein bedrag betaalt een heel onderdeel.','Even a small gift can pay for a whole part.')+
  '<br>'+t('Laadstroombegrenzer','Charge current limiter')+' · '+euro(HE_ROND(deel/RKK()))+' ('+schat.toLowerCase()+')';
 const regels=ids.map(i=>tekst[i]).filter(Boolean);
 const tonen=ids[0]===3?2:1;
 const alinea=s=>'<p>'+s+'</p>';
 const bedragen=huur.length?
  '<p><b>Kumasi · '+schat.toLowerCase()+'</b><br>'+huur.join('<br>')+'</p>':'';
 return '<section class="rbox kblauw he-relatief"><h3>'+tekst[0]+'</h3>'+bedragen+
  regels.slice(0,tonen).map(alinea).join('')+
  (regels.length>tonen?'<details><summary style="min-height:44px;padding-inline:12px;cursor:pointer">'+t('Lees meer','Read more')+'</summary>'+
    regels.slice(tonen).map(alinea).join('')+'</details>':'')+
  stapKnop+
  (plek==='details'?'<div id="he-teilkosten"></div>':'')+'</section>';
};
