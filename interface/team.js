/* Alleen de vaste startcode gaat mee naar Telegram. */
(function(){
'use strict';
if(!window.heMod('powerteam')) return;
const bot='KofiCoach_bot', taal=()=>window.curUILang?.()||document.documentElement.lang;
function maak(tag,tekst){
  const el=document.createElement(tag);
  if(tekst) el.textContent=tekst;
  if(tag==='button') el.type='button';
  return el;
}
function knop(plek,code){
  if(!plek) return;
  const l=taal(), oud=plek.querySelector(':scope > .vraag-ama');
  if(oud?.lang===l) return;
  oud?.remove();
  if(l!=='nl'&&l!=='en') return;
  const b=maak('button',l==='nl'?'Vraag het Ama':'Ask Ama');
  b.lang=l; b.className='btn vraag-ama';
  b.setAttribute('aria-haspopup','dialog');
  b.onclick=()=>openTeam(l,typeof code==='function'?code():code||'1-'+l+'-geen-start-0');
  plek.append(b);
}
function taak(plek,id){
  const stap={'DC-T0':'tip-300','DC-T2':'bezoek-267','DC-T1a':'was-0','DC-T3':'prijs-0','DC-T4':'prijs-0'}[id];
  knop(plek,()=>{
    const stad=document.querySelector('#cityseg button[aria-pressed="true"]')?.dataset.c;
    return '1-'+taal()+'-'+(window.HE_STEDEN.lijst[stad]?stad:'geen')+'-'+(stap||'start-0');
  });
}
function openTeam(l,code){
  const nl=l==='nl', d=maak('dialog'), sluit=maak('button',nl?'Sluiten':'Close');
  d.id='powerteam'; d.setAttribute('aria-label','Power Team');
  d.append(sluit,maak('h2','Power Team'));
  sluit.onclick=()=>d.close();
  d.onclose=()=>d.remove();
  const info=maak('section');
  info.setAttribute('aria-live','polite');
  function toon(naam){
    info.replaceChildren();
    if(naam==='Viviana'){
      const naar=maak('button',nl?'Naar John':'Go to John');
      naar.onclick=()=>toon('John');
      info.append(maak('p',nl?'Viviana antwoordt als John er niet is. Je bereikt haar via John.':'Viviana replies when John is away. You can reach her through John.'),naar);
      return;
    }
    if(naam==='John'){
      info.append(maak('p',nl?'Je gaat naar John zelf. Hij ziet je naam. Hij antwoordt als hij tijd heeft.':'You’re going to John directly. He sees your name. He replies when he has time.'));
      document.querySelectorAll('.he-contact-card a.heci').forEach(a=>info.append(a.cloneNode(true)));
      return;
    }
    const eerste=maak('p',naam+(nl?' is een computer, geen mens.':' is a computer, not a person.'));
    const lijst=maak('ul');
    const regels=nl?[
      'Meer mogelijk: typen, inspreken, knoppen en tekeningen.',
      'Gratis: je gebruikt alleen je internet.',
      'Je nummer blijft van jou: '+naam+' ziet je telefoonnummer niet. Je naam bewaren wij niet.',
      'Let op: stuur nooit een wachtwoord, pincode of code.'
    ]:[
      'You can do more: type, speak, use buttons and get drawings.',
      'Free: you only use your internet.',
      'Your number stays yours: '+naam+' can’t see your phone number. We don’t keep your name.',
      'Careful: never send a password, PIN or code.'
    ];
    regels.forEach(regel=>lijst.append(maak('li',regel)));
    info.append(eerste,maak('strong',nl?'Waarom Telegram?':'Why Telegram?'),lijst);
    const link=maak('a','Open '+naam+' in Telegram');
    link.href='https://t.me/'+bot+'?start='+(naam==='Kofi'?'1-'+l+'-geen-kofi-0':code);
    link.target='_blank'; link.rel='noopener'; link.className='btn primary';
    const app=maak('a','telegram.org');
    app.href='https://telegram.org/apps';
    app.target='_blank'; app.rel='noopener noreferrer';
    const hulp=maak('small',nl?'Nog geen Telegram? Haal de app gratis op ':'No Telegram yet? Get the free app at ');
    hulp.append(app,'.');
    info.append(link,hulp);
    if(link.getBoundingClientRect().bottom>d.getBoundingClientRect().bottom-d.clientTop){
      eerste.after(link,hulp);
    }
  }
  const groep=maak('div');
  groep.className='teamleden';
  const rollen=nl?['Geld verdienen, wassen, naaien en koken','Machines en stroom','De oprichter, leest en antwoordt zelf','Antwoordt als John er niet is']:['Earning money, washing, sewing and cooking','Machines and electricity','The founder, reads and replies himself','Replies when John is away'];
  ['Ama','Kofi','John','Viviana'].forEach((naam,i)=>{
    const b=maak('button'), portret=maak('span');
    portret.style.backgroundPosition=(i*100/3)+'% center';
    const rol=i<2?(nl?'Assistent (computer)':'Assistant (computer)'):(nl?'Mens':'Human');
    b.append(portret,maak('b',naam),maak('small',rol),maak('span',rollen[i]));
    b.setAttribute('aria-pressed',String(i===0));
    b.onclick=()=>{
      for(const lid of groep.children) lid.setAttribute('aria-pressed',String(lid===b));
      toon(naam);
      info.scrollIntoView({block:'nearest'});
    };
    groep.append(b);
  });
  d.append(groep,info);
  document.body.append(d); d.showModal(); toon('Ama');
}
window.HE_TEAM={bot,knop,taak,open:()=>openTeam(taal(),'1-'+taal()+'-geen-start-0')};
document.addEventListener('DOMContentLoaded',()=>{
  const stijl=maak('style',`
    .btn.vraag-ama,#powerteam button,#powerteam a{min-height:44px;max-width:100%;font-size:16px;line-height:1.3;cursor:pointer}
    .btn.vraag-ama{display:flex;align-items:center;justify-content:center;gap:10px;margin:6px auto;width:fit-content}
    .vraag-ama:before{content:"";flex:none;width:18px;height:18px;background:currentColor;-webkit-mask:url(img/bot/ama.svg) center/contain no-repeat;mask:url(img/bot/ama.svg) center/contain no-repeat}
    html[data-waar="thuis"] .ama-start>.vraag-ama:before{width:30px;height:30px;background:var(--sun)}
    #powerteam{box-sizing:border-box;width:min(94vw,800px);max-height:92dvh;background:var(--panel,#fff);color:var(--ink,#182439);border:2px solid var(--line,#708090);border-radius:20px;padding:14px}
    #powerteam::backdrop{background:#07162caa}
    #powerteam button{background:inherit;color:inherit;border:1px solid currentColor;border-radius:12px;padding:6px;font:inherit}
    #powerteam>button{float:right}
    #powerteam h2{margin:6px 0 16px}
    .teamleden{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:8px;clear:both}
    #powerteam .teamleden button{display:flex;flex-direction:column;align-items:center;gap:4px;padding:0 0 8px;overflow:hidden;font-size:15px;line-height:1.25}
    #powerteam .teamleden button:nth-child(-n+2){border:4px double currentColor}
    #powerteam .teamleden button[aria-pressed=true]{outline:3px solid #e29b12}
    #powerteam .teamleden button:focus-visible{outline:3px dashed currentColor}
    .teamleden span:first-child{width:100%;aspect-ratio:10/13;background:url(img/bot/team.svg) 0 center/400% auto}
    .teamleden span:last-child{padding:0 4px;overflow-wrap:anywhere}
    .teamleden small{font-weight:bold;font-size:15px}

    #powerteam section{clear:both;line-height:1.45}
    #powerteam section small{display:block}
    #powerteam section small a{font-size:inherit;color:inherit}
    #powerteam ul{padding-left:1.3em;margin:6px 0}
    #powerteam a{display:inline-flex;align-items:center;justify-content:center}
    @media(max-width:620px){
      #powerteam{width:96vw;max-height:96dvh;padding:9px;font-size:15px}
      #powerteam h2{font-size:20px;line-height:44px;margin:0 0 7px}
      .teamleden{grid-template-columns:repeat(2,minmax(0,1fr));gap:7px}
      #powerteam .teamleden button{display:grid;grid-template-columns:44px 1fr;align-content:start;gap:3px;padding:4px;line-height:1.15}
      .teamleden span:first-child{aspect-ratio:1;border-radius:8px}
      .teamleden small,.teamleden span:last-child{grid-column:1/-1;padding:0}
      #powerteam section{line-height:1.25}
      #powerteam section p{font-size:15px;line-height:inherit;margin:9px 0}
    }
  `);
  document.head.append(stijl);
  const bar=document.querySelector('header .tools'), home=maak('div');
  home.className='ama-start'; bar.after(home);
  function refresh(){knop(home);knop(document.querySelector('.he-contact-card'));}
  refresh();
  new MutationObserver(refresh).observe(document.documentElement,{attributes:true,attributeFilter:['lang']});
  const contact=document.getElementById('hecontact');
  if(contact) new MutationObserver(refresh).observe(contact,{childList:true});
});
})();
