'use strict';

(function () {
  const data = window.STAPPEN_DATA;
  const teksten = window.STAPPEN_TALEN;
  const stand = window.STAPPEN_STAND || { klaar: [], persKlaar: false };
  const klaarSet = new Set(Array.isArray(stand.klaar) ? stand.klaar : []);

  let taal = new URLSearchParams(location.search).get('lang');
  if (!taal) {
    try { taal = localStorage.getItem('he_lang'); } catch {}
  }
  if (!['nl', 'en', 'fr', 'es', 'sw', 'tw', 'su'].includes(taal)) taal = 'nl';
  const lang = taal === 'tw' ? 'en' : taal === 'su' ? 'fr' : taal;
  const kolom = ['nl', 'en', 'fr', 'es', 'sw'].indexOf(lang);

  const t = (sleutel, waarde) => {
    const lijst = teksten[sleutel];
    const s = lijst ? lijst[kolom] : '';
    return waarde === undefined ? s : s.replace('@', String(waarde));
  };

  // Zelfde afronding als window.HE_ROND in index.html
  const rond = typeof window.HE_ROND === 'function'
    ? window.HE_ROND
    : function (v) {
        const a = Math.abs(v);
        const x = a >= 100 ? Math.round(a / 10) * 10 : a >= 20 ? Math.round(a / 5) * 5 : Math.round(a);
        return v < 0 ? -x : x;
      };

  const euro = (v, isMensen) => {
    const n = isMensen ? Math.round(v) : rond(v);
    return '\u20ac\u00a0' + n.toLocaleString(lang);
  };

  const el = (tag, cls, txt) => {
    const node = document.createElement(tag);
    if (cls) node.className = cls;
    if (txt !== undefined) node.textContent = txt;
    return node;
  };

  const maakRij = (label, waarde) => {
    const rij = el('div', 'rij');
    rij.appendChild(el('span', '', label));
    rij.appendChild(el('b', '', waarde));
    return rij;
  };

  document.documentElement.lang = lang;
  document.title = t('titel') + ' · Hi Happy Electra';

  const home = document.getElementById('home');
  home.href = '../?lang=' + encodeURIComponent(taal);
  home.textContent = t('home');

  const statusKop = document.getElementById('status-kop');
  const statusUitleg = document.getElementById('status-uitleg');
  const aantalKlaar = data.stappen.filter((s) => klaarSet.has(s.nr)).length;
  if (aantalKlaar === 0) {
    statusKop.textContent = t('statusNogNiet');
  } else if (aantalKlaar >= data.stappen.length) {
    statusKop.textContent = t('statusKlaar');
  } else {
    statusKop.textContent = t('statusBezig', aantalKlaar);
  }
  statusUitleg.textContent = t('statusUitleg');

  const volgende = data.stappen.find((s) => !klaarSet.has(s.nr)) || data.stappen[data.stappen.length - 1];
  const stapTekst = teksten.stappen[volgende.nr];

  document.getElementById('volgende-label').textContent = t('volgendeStap', volgende.nr + 1);
  document.getElementById('volgende-naam').textContent = stapTekst.naam[kolom];
  document.getElementById('volgende-bedrag').textContent = euro(volgende.samen, false);
  document.getElementById('volgende-zin').textContent = stapTekst.zin[kolom];

  const verdeling = document.getElementById('volgende-verdeling');
  verdeling.textContent = '';
  verdeling.appendChild(maakRij(t('mensen'), euro(volgende.mensen, true)));
  verdeling.appendChild(maakRij(t('materiaal'), euro(volgende.materiaal, false)));
  verdeling.appendChild(maakRij(t('vervoer'), euro(volgende.vervoer, false)));

  document.getElementById('schatting-noot').textContent = t('schattingLagos');

  // Totaal & ontbrekende prijzen
  document.getElementById('totaal-kop').textContent = t('totaalKop');
  const totaalLijst = document.getElementById('totaal-rijen');
  totaalLijst.textContent = '';
  totaalLijst.appendChild(maakRij(t('totaalRij'), euro(data.totaal.samen, false)));
  totaalLijst.appendChild(maakRij(t('openRij'), String(data.totaal.open)));

  // Wat gebeurt er bij stoppen
  document.getElementById('stoppen-kop').textContent = t('stoppenKop');
  document.getElementById('stoppen-tekst').textContent = t('stoppenTekst');

  // Alle 7 stappen (uitklapbaar)
  const lijst = document.getElementById('alle-stappen');
  lijst.textContent = '';
  data.stappen.forEach((s) => {
    const isKlaar = klaarSet.has(s.nr);
    const isVolgende = !isKlaar && s.nr === volgende.nr;
    const item = el('li', 'stap-item' + (isKlaar ? ' klaar' : isVolgende ? ' actief' : ''));

    const kopRij = el('div', 'kop-rij');
    const links = el('strong', '', (s.nr + 1) + '. ' + teksten.stappen[s.nr].naam[kolom]);
    const rechts = el('b', '', euro(s.samen, false));
    kopRij.appendChild(links);
    kopRij.appendChild(rechts);
    item.appendChild(kopRij);

    const badgeTekst = isKlaar ? t('badgeKlaar') : isVolgende ? t('badgeVolgende') : t('badgeLater');
    item.appendChild(el('span', 'badge', badgeTekst));

    const details = el(
      'p',
      'details',
      t('mensen') + ': ' + euro(s.mensen, true) + ' · ' +
      t('materiaal') + ': ' + euro(s.materiaal, false) + ' · ' +
      t('vervoer') + ': ' + euro(s.vervoer, false)
    );
    item.appendChild(details);
    lijst.appendChild(item);
  });

  const knopAlle = document.getElementById('knop-alle');
  knopAlle.textContent = t('toonAlle');
  knopAlle.setAttribute('aria-expanded', 'false');
  knopAlle.addEventListener('click', () => {
    const open = lijst.hidden;
    lijst.hidden = !open;
    knopAlle.setAttribute('aria-expanded', String(open));
    knopAlle.textContent = open ? t('verbergAlle') : t('toonAlle');
  });

  // Klein blok voor de pers
  document.getElementById('pers-kop').textContent = t('persKop');
  document.getElementById('pers-bedrag').textContent = euro(data.pers.samen, false);
  document.getElementById('pers-tekst').textContent = t('persTekst');
  document.getElementById('pers-noot').textContent = stand.persKlaar ? t('persKlaarTekst') : t('persGrof');

  // Voettekst
  document.getElementById('voet').textContent = t('voet', data.datum);
})();
