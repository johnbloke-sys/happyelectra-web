import {medialijst} from './medialijst.js?v=0.459';

const css = document.createElement('link');
css.rel = 'stylesheet';
css.href = new URL('./media.css?v=0.459', import.meta.url);
const stijlGeladen = new Promise((ok, fout) => { css.onload = ok; css.onerror = fout; });
document.head.append(css);
await stijlGeladen;

let venster, observer, herstel, wachtOpTaal;
const router = window.__heRouter;
function element(tag, tekst) {
  const el = document.createElement(tag);
  if (tekst) el.textContent = tekst;
  return el;
}
function knop(tekst, actie) {
  const b = element('button', tekst);
  b.type = 'button';
  b.onclick = actie;
  return b;
}
export function sluit() {
  observer?.disconnect();
  venster?.close();
  venster?.remove();
  venster = herstel = null;
}
// Bij een gedeeld adres kan de vertaling later binnenkomen dan het venster.
export function vertaal() {
  if (venster && wachtOpTaal && window.__TRL?.[wachtOpTaal]) {
    sluit();
    open();
  }
}
export function open() {
  if (venster) return herstel();
  const ui = window.curUILang();
  const taal = ui === 'tw' ? 'en' : ui === 'su' ? 'fr' : ui;
  wachtOpTaal = !['nl','en'].includes(taal) && !window.__TRL?.[ui] ? ui : null;
  const t = (nl,en) => taal === 'nl' ? nl : taal === 'en' ? en : window.__TRL?.[ui]?.[en] || en;
  const stad = window.__filmStad();
  const lijst = medialijst(t, taal, stad);
  const zuinig = window.HE_PROFIEL.weinig();
  const formaat = new Intl.NumberFormat(taal, {maximumFractionDigits:3});
  const tabs = {film:t('Films','Films'), plaat:t('Plaatjes','Pictures'), model:'3D'};
  const uitleg = {
    film:t('Getekende films','Animated films'),
    plaat:t('Tekeningen. De bedragen en tijden op de posters zijn schattingen.', 'Drawings. Amounts and times on the posters are estimates.'),
    model:t('Modellen van de machines','Machine models')
  };
  venster = element('dialog');
  venster.id = 'media-venster';
  venster.setAttribute('aria-labelledby','media-kop');
  venster.oncancel = e => { e.preventDefault(); router.back(); };
  const balk = element('div'), kop = element('h2'), keuze = element('div');
  kop.setAttribute('aria-live','polite');
  const info = element('p'), vak = element('div'), groot = element('div');
  kop.id = 'media-kop';
  balk.className = 'media-balk';
  keuze.className = 'media-keuze';
  vak.className = 'media-vak';
  groot.className = 'media-groot';
  balk.append(kop, knop(t('Sluiten','Close'), router.back));
  venster.append(balk, keuze, info, vak, groot);
  let soort, reeks, laatst;
  observer = new IntersectionObserver(items => {
    for (const item of items) {
      if (!item.isIntersecting || !item.target.isConnected) continue;
      item.target.src = item.target.dataset.beeld;
      observer.unobserve(item.target);
    }
  }, {root:vak});

  function kies(k) {
    soort = k;
    reeks = lijst.filter(m => m.soort === k);
    for (const b of keuze.children) b.setAttribute('aria-pressed', String(b.dataset.soort === k));
    info.textContent = uitleg[k];
    observer.disconnect();
    vak.replaceChildren();
    reeks.forEach((m,i) => {
      const b = knop('', () => bekijk(i,true));
      if (!zuinig) {
        const img = element('img');
        img.alt = m.alt;
        img.dataset.beeld = m.beeld;
        b.append(img);
        observer.observe(img);
      }
      const tijd = !zuinig && m.duur ? Math.floor(m.duur/60)+':'+String(m.duur%60).padStart(2,'0')+' · ' : '';
      b.append(element('strong',m.titel),element('small',tijd+formaat.format(m.mb)+(taal==='fr'?' Mo':' MB')));
      vak.append(b);
    });
    vak.scrollTop = 0;
  }
  for (const [k,naam] of Object.entries(tabs)) {
    const b = knop(naam, () => kies(k));
    b.dataset.soort = k;
    keuze.append(b);
  }

  // Eén extra stap voor de kijker. Bladeren vervangt alleen die stap.
  function bekijk(i, nieuw) {
    const m = reeks[i];
    const state = {...history.state, media:{soort,i}};
    if (nieuw) {
      state.heN = (state.heN || 0)+1;
      history.pushState(state,'');
      laatst = vak.children[i];
    } else history.replaceState(state,'');
    keuze.hidden = vak.hidden = true;
    groot.hidden = false;
    groot.replaceChildren();
    kop.textContent = m.titel;
    info.hidden = soort !== 'plaat';
    if (soort === 'plaat') {
      const img = element('img');
      img.alt = m.alt;
      img.dataset.heLdDone = '1';
      img.src = m.adres;
      const nav = element('div');
      nav.className = 'media-keuze';
      const stap = delta => {
        bekijk((i+delta+reeks.length)%reeks.length,false);
        groot.lastChild.children[delta<0?0:1].focus();
      };
      nav.append(knop(t('Vorige','Previous'),()=>stap(-1)),knop(t('Volgende','Next picture'),()=>stap(1)));
      groot.append(img,nav);
    } else {
      window.__heStopAllAudio?.();
      const f = element('iframe'), url = new URL(m.adres,document.baseURI);
      url.searchParams.set('lang',taal);
      if (stad==='nl' && url.pathname.endsWith('/film/index.html')) url.searchParams.set('v','nl');
      else if (stad && stad!=='nl') url.searchParams.set('stad',stad);
      if (m.adres==='film/weg.html' && (!stad || stad==='nl')) url.searchParams.set('zonderstad','1');
      f.title = m.titel;
      f.allow = 'autoplay; fullscreen';
      // De losse filmpagina heeft een eigen terugknop naar de oorspronkelijke rubriek.
      f.onload = () => {
        const terug = f.contentDocument?.getElementById('dicht');
        if (terug) terug.onclick = router.back;
      };
      f.src = url;
      groot.append(f);
    }
    balk.lastChild.focus();
  }
  herstel = () => {
    const detail = history.state?.media;
    if (detail && tabs[detail.soort]) {
      if (soort !== detail.soort) kies(detail.soort);
      if (reeks[detail.i]) return bekijk(detail.i,false);
    }
    groot.replaceChildren();
    groot.hidden = true;
    kop.textContent = window.mediaTitel();
    keuze.hidden = info.hidden = vak.hidden = false;
    laatst?.focus({preventScroll:true});
  };
  document.body.append(venster);
  kies('film');
  herstel();
  venster.showModal();
}
