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
  const n={'DC-T0':300,'DC-T2':267,'DC-T3':274}[id];
  knop(plek,()=>n&&window.HE_OPPAD?HE_OPPAD.code(n):'1-'+taal()+'-geen-start-0');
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
    info.append(maak('p',naam+(nl?' is een computer, geen mens. Typen of inspreken mag. Het is gratis, je gebruikt alleen je internet. Je naam bewaren wij niet. Je hebt Telegram nodig.':' is a computer, not a person. Type or record your question. It’s free apart from internet use. We don’t keep your name. You need Telegram.')));
    const link=maak('a',nl?'Open '+naam+' in Telegram':'Open '+naam+' in Telegram');
    link.href='https://t.me/'+bot+'?start='+code;
    link.target='_blank'; link.rel='noopener'; link.className='btn primary';
    info.append(link);
  }
  d.append(info); toon('Ama');
  document.body.append(d); d.showModal();
}
window.HE_TEAM={bot,knop,taak};
document.addEventListener('DOMContentLoaded',()=>{
  const stijl=maak('style',`
    .btn.vraag-ama,#powerteam button,#powerteam a{min-height:44px;max-width:100%;font:600 16px/1.3 inherit;cursor:pointer}
    .btn.vraag-ama{display:flex;align-items:center;justify-content:center;gap:8px;margin:6px auto;width:fit-content}
    .vraag-ama:before{content:"";width:24px;height:24px;background:currentColor;mask:url(img/bot/ama.svg) center/contain no-repeat}
    #powerteam{box-sizing:border-box;width:min(94vw,800px);max-height:92dvh;background:var(--panel,#fff);color:var(--ink,#182439);border:2px solid var(--line,#708090);border-radius:20px;padding:14px}
    #powerteam::backdrop{background:#07162caa}
    #powerteam button{background:inherit;color:inherit;border:1px solid currentColor;border-radius:12px;padding:6px;font:inherit}
    #powerteam>button{float:right}
    #powerteam h2{margin:6px 0 16px}
    #powerteam section{clear:both;line-height:1.45}
    #powerteam a{display:inline-flex;align-items:center;justify-content:center}
  `);
  document.head.append(stijl);
  const bar=document.querySelector('header .tools'), home=maak('div');
  bar.after(home);
  function refresh(){knop(home);knop(document.querySelector('.he-contact-card'));}
  refresh();
  new MutationObserver(refresh).observe(document.documentElement,{attributes:true,attributeFilter:['lang']});
  const contact=document.getElementById('hecontact');
  if(contact) new MutationObserver(refresh).observe(contact,{childList:true});
});
})();
