/* posts/feed.js — laadt pas wanneer de bezoeker naar de reeks posts scrolt (of een ?post= link opent).
   Tekent alle plaatjes met code (SVG), haalt elk getal uit rekenhart.js, steden.js of kas.js,
   maakt een PNG-plaatje op het moment van delen met de datum van vandaag,
   en houdt hartje + reacties achter een schakelaar die uit staat (Codex bouwt de serverkant). */
(function () {
  'use strict';
  if (window.__HE_POSTS_INIT) return;
  window.__HE_POSTS_INIT = true;

  /* Schakelaars voor hartje en reacties: standaard uit tot Codex de beveiliging heeft nagekeken en Claude ze aanzet. */
  window.HE_POSTS_CFG = window.HE_POSTS_CFG || { likes: false, reacties: false };

  var PAGE_SIZE = 10;
  var SEEN_KEY = 'he_posts_seen_v1';
  var DEV_KEY = 'he_post_dev_v1';
  var LIKED_KEY = 'he_post_likes_v1';
  var POSTS_API = 'wash/posts.php';

  var UI = {
    nl: {
      kop: 'Ontdek meer',
      sub: 'Korte berichten over onze machines, taken en apps.',
      ververs: 'Ververs',
      meer: 'Meer laten zien',
      delen: 'Delen',
      sluit: 'Sluiten',
      wa: 'WhatsApp',
      tg: 'Telegram',
      mail: 'E-mail',
      kopieer: 'Kopieer de link',
      gekopieerd: 'Link gekopieerd',
      plaatje: 'Deel als plaatje',
      plaatjeOk: 'Plaatje klaar',
      startFilm: 'Start de film',
      reacties: 'Reacties',
      keuring: 'Reacties zijn pas zichtbaar na keuring.',
      hartje: 'Vind ik leuk',
      opende: 'Gedeelde post',
      datum: 'Stand',
      naam: 'Voornaam (hoeft niet)',
      schrijf: 'Schrijf een korte reactie (max 300 tekens)',
      stuur: 'Verstuur',
      verzonden: 'Bedankt! Je reactie wordt eerst nagekeken.',
      teLang: 'Maximaal 300 tekens.',
      teSnel: 'Even rustig aan: maximaal 5 reacties per uur.',
      fout: 'Versturen lukte nu niet. Probeer het later nog eens.',
      laden: 'Even laden…',
      geenReacties: 'Nog geen reacties.',
      anoniem: 'Bezoeker'
    },
    en: {
      kop: 'Explore more',
      sub: 'Short posts about our machines, tasks and apps.',
      ververs: 'Refresh',
      meer: 'Show more',
      delen: 'Share',
      sluit: 'Close',
      wa: 'WhatsApp',
      tg: 'Telegram',
      mail: 'E-mail',
      kopieer: 'Copy link',
      gekopieerd: 'Link copied',
      plaatje: 'Share as image',
      plaatjeOk: 'Image ready',
      startFilm: 'Start film',
      reacties: 'Comments',
      keuring: 'Comments only appear after review.',
      hartje: 'Like',
      opende: 'Shared post',
      datum: 'Date',
      naam: 'First name (optional)',
      schrijf: 'Write a short comment (max 300 characters)',
      stuur: 'Send',
      verzonden: 'Thank you! Your comment will be reviewed first.',
      teLang: 'Maximum 300 characters.',
      teSnel: 'Please wait: maximum 5 comments per hour.',
      fout: 'Could not send right now. Please try again later.',
      laden: 'Loading…',
      geenReacties: 'No comments yet.',
      anoniem: 'Visitor'
    },
    fr: {
      kop: 'Découvrir plus',
      sub: 'Courts messages sur nos machines, tâches et applications.',
      ververs: 'Actualiser',
      meer: 'Afficher plus',
      delen: 'Partager',
      sluit: 'Fermer',
      wa: 'WhatsApp',
      tg: 'Telegram',
      mail: 'E-mail',
      kopieer: 'Copier le lien',
      gekopieerd: 'Lien copié',
      plaatje: 'Partager en image',
      plaatjeOk: 'Image prête',
      startFilm: 'Lancer le film',
      reacties: 'Commentaires',
      keuring: 'Les commentaires apparaissent après vérification.',
      hartje: 'J’aime',
      opende: 'Message partagé',
      datum: 'Date',
      naam: 'Prénom (facultatif)',
      schrijf: 'Écrivez un court commentaire (max 300 caractères)',
      stuur: 'Envoyer',
      verzonden: 'Merci ! Votre commentaire sera vérifié avant affichage.',
      teLang: 'Maximum 300 caractères.',
      teSnel: 'Patientez : 5 commentaires maximum par heure.',
      fout: 'Envoi impossible pour le moment. Réessayez plus tard.',
      laden: 'Chargement…',
      geenReacties: 'Pas encore de commentaires.',
      anoniem: 'Visiteur'
    },
    es: {
      kop: 'Descubre más',
      sub: 'Mensajes breves sobre nuestras máquinas, tareas y aplicaciones.',
      ververs: 'Actualizar',
      meer: 'Mostrar más',
      delen: 'Compartir',
      sluit: 'Cerrar',
      wa: 'WhatsApp',
      tg: 'Telegram',
      mail: 'Correo',
      kopieer: 'Copiar el enlace',
      gekopieerd: 'Enlace copiado',
      plaatje: 'Compartir como imagen',
      plaatjeOk: 'Imagen lista',
      startFilm: 'Iniciar película',
      reacties: 'Comentarios',
      keuring: 'Los comentarios aparecen tras revisión.',
      hartje: 'Me gusta',
      opende: 'Publicación compartida',
      datum: 'Fecha',
      naam: 'Nombre (opcional)',
      schrijf: 'Escribe un comentario breve (máx. 300 caracteres)',
      stuur: 'Enviar',
      verzonden: '¡Gracias! Tu comentario se revisará primero.',
      teLang: 'Máximo 300 caracteres.',
      teSnel: 'Espera un poco: máximo 5 comentarios por hora.',
      fout: 'No se pudo enviar ahora. Inténtalo más tarde.',
      laden: 'Cargando…',
      geenReacties: 'Aún no hay comentarios.',
      anoniem: 'Visitante'
    },
    sw: {
      kop: 'Gundua zaidi',
      sub: 'Ujumbe mfupi kuhusu mashine, kazi na programu zetu.',
      ververs: 'Onyesha upya',
      meer: 'Onyesha zaidi',
      delen: 'Shiriki',
      sluit: 'Funga',
      wa: 'WhatsApp',
      tg: 'Telegram',
      mail: 'Barua pepe',
      kopieer: 'Nakili kiungo',
      gekopieerd: 'Kiungo kimenakiliwa',
      plaatje: 'Shiriki kama picha',
      plaatjeOk: 'Picha iko tayari',
      startFilm: 'Anzisha filamu',
      reacties: 'Maoni',
      keuring: 'Maoni huonekana baada ya ukaguzi.',
      hartje: 'Penda',
      opende: 'Chapisho lililoshirikiwa',
      datum: 'Tarehe',
      naam: 'Jina la kwanza (si lazima)',
      schrijf: 'Andika maoni mafupi (herufi 300 au chini)',
      stuur: 'Tuma',
      verzonden: 'Asante! Maoni yako yatakaguliwa kwanza.',
      teLang: 'Herufi 300 pekee.',
      teSnel: 'Subiri kidogo: maoni 5 pekee kwa saa.',
      fout: 'Imeshindwa kutuma sasa. Jaribu tena baadaye.',
      laden: 'Inapakia…',
      geenReacties: 'Hakuna maoni bado.',
      anoniem: 'Mgeni'
    }
  };

  function getLang() {
    var l = (window.curUILang && window.curUILang()) || document.documentElement.lang || 'en';
    l = String(l).slice(0, 2).toLowerCase();
    if (l === 'su') return 'fr';
    if (l === 'tw') return 'en';
    return UI[l] ? l : 'en';
  }

  function postLang(l) {
    return l === 'nl' ? 'nl' : 'en';
  }

  function ui(l) {
    return UI[l] || UI.en;
  }

  function vandaagStr() {
    var now = new Date();
    var dd = String(now.getDate()).padStart(2, '0');
    var mm = String(now.getMonth() + 1).padStart(2, '0');
    var yyyy = now.getFullYear();
    return dd + '-' + mm + '-' + yyyy;
  }

  function rond(v) {
    if (typeof window.HE_ROND === 'function') return window.HE_ROND(v);
    var a = Math.abs(v), x = a >= 100 ? Math.round(a / 10) * 10 : a >= 20 ? Math.round(a / 5) * 5 : Math.round(a);
    return v < 0 ? -x : x;
  }

  function fmtNum(v, l, dec) {
    var loc = (l === 'nl' || l === 'fr' || l === 'es') ? 'nl-NL' : 'en-GB';
    return Number(v).toLocaleString(loc, {
      minimumFractionDigits: dec || 0,
      maximumFractionDigits: dec || 0,
      useGrouping: 'always'
    });
  }

  function fmtEur(v, l, dec) {
    return '€\u00a0' + fmtNum(v, l, dec || 0);
  }

  function gekozenStad() {
    try {
      if (sessionStorage.getItem('he_stad_gekozen') !== '1') return '';
      var b = document.querySelector('#cityseg button[aria-pressed="true"]');
      return b ? (b.dataset.c || '') : '';
    } catch (e) {
      return '';
    }
  }

  function buildData() {
    var H = window.HE_REKENHART || {};
    var K = window.HE_KAS || { ontvangen: 0, uitgegeven: 0, datum: '' };
    var S = window.HE_STEDEN && window.HE_STEDEN.lijst ? window.HE_STEDEN.lijst : {};
    var koers = (typeof window.RKK === 'function' && window.RKK()) || (H.algemeen && H.algemeen.koers && H.algemeen.koers.basis) || H.koers || 13;
    var stadKey = gekozenStad();
    var stadObj = stadKey && S[stadKey] ? S[stadKey] : null;
    var stedenKeys = Object.keys(S);
    var stedenAantal = stedenKeys.length || 8;

    var wasHuurBasis = (H.wassen && H.wassen.huur && typeof H.wassen.huur.basis === 'number') ? H.wassen.huur.basis : 9;
    var wasHuurEur = wasHuurBasis / koers;

    var naai = H.naaien || {};
    var naaiPlekken = naai.plekken || 4;
    var naaiLaag = (naai.bijdrage_week_eur && naai.bijdrage_week_eur.laag) || 3;
    var naaiHoog = (naai.bijdrage_week_eur && naai.bijdrage_week_eur.hoog) || 4;

    var gezinAantal = 5;
    var akBasis = (H.koken && H.koken.bouw_ak_start && H.koken.bouw_ak_start.basis) || 950.04;
    var ak5Eur = rond(((window.heBouwPrijs ? window.heBouwPrijs(akBasis) : akBasis) / koers) * gezinAantal);
    var plaatsEur = rond(((H.bouwen && H.bouwen.eerste_stap && H.bouwen.eerste_stap.basis) || 19369) / koers);
    var machineEur = (typeof window.HE_P === 'function')
      ? window.HE_P('machine')
      : rond(((H.bouwen && H.bouwen.machine && H.bouwen.machine.basis) || 13261) / koers);

    /* Vergoedingen voor mensen worden NIET afgerond met HE_ROND: direct uit steden.js */
    var refStadKey = stadObj ? stadKey : (stedenKeys[0] || 'kumasi');
    var refStad = S[refStadKey] || { munt: 'GH₵', koers: 13 };
    var refTaken = (window.HE_STEDEN && typeof window.HE_STEDEN.taken === 'function')
      ? window.HE_STEDEN.taken(refStadKey)
      : { fee: { 'DC-T0': 6, 'DC-T0b': 6, 'DC-T2': 22 } };
    var F = refTaken.fee, mn = function (n, r) { return (window.HE_STEDEN && window.HE_STEDEN.minuten) ? window.HE_STEDEN.minuten(refStadKey, n) : r; };
    /* een halve dag: 5 erf-tips, 1 erf-bezoek en 3 atelier-tips */
    var bezoekFeeLokaal = 5 * F['DC-T0'] + F['DC-T2'] + 3 * F['DC-T0b'];
    var bezoekFeeEur = bezoekFeeLokaal / (refStad.koers || 13);

    return {
      kas: {
        ontvangen: K.ontvangen || 0,
        uitgegeven: K.uitgegeven || 0,
        over: (K.ontvangen || 0) - (K.uitgegeven || 0),
        datum: K.datum || ''
      },
      stedenAantal: stedenAantal,
      stad: stadObj,
      naaiPlekken: naaiPlekken,
      naaiLaag: naaiLaag,
      naaiHoog: naaiHoog,
      gezinAantal: gezinAantal,
      ak5Eur: ak5Eur,
      plaatsEur: plaatsEur,
      machineEur: machineEur,
      taakKortMin: mn('DC-T0', 20),
      taakBezoekMin: mn('DC-T2', 72),
      halveDagMin: 5 * mn('DC-T0', 20) + mn('DC-T2', 72) + 3 * mn('DC-T0b', 20),
      eur: fmtEur,
      wasHuurTekst: function (l) {
        if (stadObj && stadObj.munt && stadObj.koers) {
          var lok = Math.ceil(wasHuurEur * stadObj.koers);
          return stadObj.munt + ' ' + fmtNum(lok, l, 0);
        }
        return fmtEur(wasHuurEur, l, 2);
      },
      taakVergoedingTekst: function (l) {
        if (stadObj) {
          return stadObj.munt + ' ' + fmtNum(bezoekFeeLokaal, l, 0);
        }
        return fmtEur(bezoekFeeEur, l, 2);
      }
    };
  }

  function esc(s) {
    return String(s == null ? '' : s)
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;');
  }

  function resolveField(field, d, l) {
    if (typeof field === 'function') return field(d, postLang(l));
    if (field && typeof field === 'object') return field[postLang(l)] || field.en || field.nl || '';
    return String(field || '');
  }

  /* Alle plaatjes getekend met code (SVG) in onze eigen huisstijl. */
  function drawSvg(name, d, l, post) {
    var pl = postLang(l);
    var bgWarm = '<rect width="480" height="260" fill="#f3dfb6"/>';
    var bgNavy = '<rect width="480" height="260" fill="#1b2350"/>';
    var bgGroen = '<rect width="480" height="260" fill="#17633e"/>';
    var bgBlauw = '<rect width="480" height="260" fill="#23406b"/>';
    var sunRays = '<circle cx="410" cy="48" r="28" fill="#e0a019"/><g stroke="#e0a019" stroke-width="4" stroke-linecap="round"><line x1="410" y1="8" x2="410" y2="15"/><line x1="410" y1="81" x2="410" y2="88"/><line x1="370" y1="48" x2="377" y2="48"/><line x1="443" y1="48" x2="450" y2="48"/><line x1="382" y1="20" x2="387" y2="25"/><line x1="433" y1="71" x2="438" y2="76"/></g>';

    if (post && post.soort === 'getal' && typeof post.getal === 'function') {
      var g = post.getal(d, pl);
      return '<svg viewBox="0 0 480 220" role="img" aria-label="' + esc(g.waarde + ' ' + g.sub) + '">'
        + '<rect width="480" height="220" fill="#1b2350"/>'
        + '<circle cx="420" cy="42" r="56" fill="#e0a019" opacity="0.16"/>'
        + '<circle cx="64" cy="184" r="72" fill="#2a78d6" opacity="0.22"/>'
        + '<rect x="24" y="24" width="432" height="172" rx="16" fill="none" stroke="#e0a019" stroke-width="3" opacity="0.7"/>'
        + '<text x="240" y="114" text-anchor="middle" fill="#ffd34d" font-family="system-ui,sans-serif" font-weight="800" font-size="56">' + esc(g.waarde) + '</text>'
        + '<text x="240" y="156" text-anchor="middle" fill="#ffffff" font-family="system-ui,sans-serif" font-weight="600" font-size="16">' + esc(g.sub) + '</text>'
        + '</svg>';
    }

    if (post && post.soort === 'vraag') {
      return '<svg viewBox="0 0 480 200" role="img" aria-label="' + esc(resolveField(post.kop, d, l)) + '">'
        + '<rect width="480" height="200" fill="#fff3d2"/>'
        + '<circle cx="110" cy="100" r="54" fill="#1b2350"/>'
        + '<text x="110" y="122" text-anchor="middle" fill="#ffd34d" font-family="system-ui,sans-serif" font-weight="900" font-size="68">?</text>'
        + '<g transform="translate(210 38)">'
        + '<rect x="0" y="0" width="230" height="124" rx="18" fill="#ffffff" stroke="#1b2350" stroke-width="4"/>'
        + '<circle cx="115" cy="64" r="36" fill="#8e99a6" stroke="#1b2350" stroke-width="4"/>'
        + '<circle cx="115" cy="64" r="20" fill="#cfe3f7" stroke="#2a78d6" stroke-width="4"/>'
        + '<path d="M98 68q9-9 17 0t17 0" fill="none" stroke="#2a78d6" stroke-width="4" stroke-linecap="round"/>'
        + '</g></svg>';
    }

    switch (name) {
      case 'koker':
        return '<svg viewBox="0 0 480 260" role="img" aria-label="Electric rice cooker">'
          + bgWarm
          + '<rect x="0" y="198" width="480" height="62" fill="#8a5a3a"/>'
          + '<g transform="translate(240 135)">'
          + '<rect x="-78" y="-34" width="156" height="92" rx="18" fill="#ffffff" stroke="#1b2350" stroke-width="5"/>'
          + '<path d="M-82 -34h164a14 14 0 0 0-14-20H-68a14 14 0 0 0-14 20z" fill="#c0392b" stroke="#1b2350" stroke-width="4"/>'
          + '<rect x="-26" y="-66" width="52" height="14" rx="7" fill="#1b2350"/>'
          + '<circle cx="0" cy="18" r="22" fill="#e0a019" stroke="#1b2350" stroke-width="4"/>'
          + '<line x1="0" y1="18" x2="10" y2="8" stroke="#1b2350" stroke-width="4" stroke-linecap="round"/>'
          + '<path d="M-28 -84q6-14 0-26M0 -88q6-14 0-26M28 -84q6-14 0-26" fill="none" stroke="#ffffff" stroke-width="5" stroke-linecap="round"/>'
          + '</g></svg>';

      case 'taak':
        return '<svg viewBox="0 0 480 260" role="img" aria-label="Paid tasks">'
          + bgBlauw + sunRays
          + '<rect x="130" y="34" width="170" height="196" rx="14" fill="#fffdf7" stroke="#1b2350" stroke-width="5"/>'
          + '<rect x="180" y="22" width="70" height="24" rx="8" fill="#e0a019" stroke="#1b2350" stroke-width="4"/>'
          + '<g stroke="#1b2350" stroke-width="4" stroke-linecap="round">'
          + '<path d="M158 84l8 8 16-16" fill="none" stroke="#1e8a4a"/>'
          + '<line x1="196" y1="84" x2="274" y2="84"/>'
          + '<path d="M158 128l8 8 16-16" fill="none" stroke="#1e8a4a"/>'
          + '<line x1="196" y1="128" x2="262" y2="128"/>'
          + '<circle cx="166" cy="172" r="9" fill="#e0a019"/>'
          + '<line x1="196" y1="172" x2="270" y2="172"/>'
          + '</g>'
          + '<circle cx="352" cy="174" r="48" fill="#e0a019" stroke="#1b2350" stroke-width="5"/>'
          + '<text x="352" y="182" text-anchor="middle" fill="#1b2350" font-family="system-ui,sans-serif" font-weight="900" font-size="38">' + esc(d.stedenAantal) + '</text>'
          + '<text x="352" y="205" text-anchor="middle" fill="#1b2350" font-family="system-ui,sans-serif" font-weight="700" font-size="13">' + esc(pl === 'nl' ? 'steden' : 'cities') + '</text>'
          + '</svg>';

      case 'film':
        return '<svg viewBox="0 0 480 260" role="img" aria-label="1 minute film">'
          + bgNavy
          + '<rect x="0" y="182" width="480" height="78" fill="#8a5a3a"/>'
          + '<circle cx="390" cy="64" r="34" fill="#e0a019"/>'
          + '<rect x="44" y="114" width="110" height="72" rx="4" fill="#d9a86c" stroke="#1d2433" stroke-width="3"/>'
          + '<path d="M36 116l63-34 63 34z" fill="#c0392b" stroke="#1d2433" stroke-width="3"/>'
          + '<rect x="316" y="122" width="118" height="64" rx="4" fill="#f3dfb6" stroke="#1d2433" stroke-width="3"/>'
          + '<path d="M308 124l67-30 67 30z" fill="#2a78d6" stroke="#1d2433" stroke-width="3"/>'
          + '<circle cx="240" cy="126" r="46" fill="#e0a019" stroke="#ffffff" stroke-width="5"/>'
          + '<path d="M228 104l38 22-38 22z" fill="#1b2350"/>'
          + '<rect x="168" y="198" width="144" height="32" rx="16" fill="#1b2350" stroke="#ffd34d" stroke-width="2"/>'
          + '<text x="240" y="219" text-anchor="middle" fill="#ffd34d" font-family="system-ui,sans-serif" font-weight="800" font-size="15">' + esc(pl === 'nl' ? '1 minuut' : '1 minute') + '</text>'
          + '</svg>';

      case 'naaien':
        return '<svg viewBox="0 0 480 260" role="img" aria-label="Solar Sewing Hub">'
          + bgWarm + sunRays
          + '<rect x="148" y="24" width="184" height="58" rx="6" fill="#23406b" stroke="#1b2350" stroke-width="4"/>'
          + '<path d="M194 24v58M240 24v58M286 24v58M148 53h184" stroke="#8fa3d9" stroke-width="2.5"/>'
          + '<path d="M240 82v26M96 108h288M96 108v24M192 108v24M288 108v24M384 108v24" fill="none" stroke="#1b2350" stroke-width="4" stroke-linecap="round"/>'
          + [96, 192, 288, 384].map(function (cx) {
              return '<g transform="translate(' + cx + ' 166)"><rect x="-32" y="16" width="64" height="12" rx="4" fill="#1b2350"/><path d="M22 16v-28h-44v14h10v-4h22v18z" fill="#1b2350"/><circle cx="24" cy="-6" r="10" fill="#e0a019" stroke="#1b2350" stroke-width="3"/></g>';
            }).join('')
          + '<rect x="112" y="210" width="256" height="34" rx="17" fill="#1b2350"/>'
          + '<text x="240" y="232" text-anchor="middle" fill="#ffd34d" font-family="system-ui,sans-serif" font-weight="800" font-size="16">'
          + esc(d.naaiPlekken + ' × ' + d.eur(d.naaiLaag, pl) + '–' + d.eur(d.naaiHoog, pl) + (pl === 'nl' ? ' / week' : ' / week'))
          + '</text></svg>';

      case 'voeding':
        return '<svg viewBox="0 0 480 260" role="img" aria-label="Nutrition app">'
          + '<rect width="480" height="260" fill="#e7f1e4"/>'
          + '<circle cx="176" cy="134" r="74" fill="#ffffff" stroke="#1b2350" stroke-width="5"/>'
          + '<circle cx="176" cy="134" r="54" fill="#fff8e3" stroke="#d9a86c" stroke-width="3"/>'
          + '<circle cx="154" cy="122" r="20" fill="#1e8a4a"/>'
          + '<circle cx="196" cy="120" r="18" fill="#c0392b"/>'
          + '<ellipse cx="178" cy="156" rx="26" ry="14" fill="#e0a019"/>'
          + '<g transform="translate(332 134)">'
          + '<path d="M-32 -52h64l-8 108h-48z" fill="#cfe3f7" stroke="#1b2350" stroke-width="5" stroke-linejoin="round"/>'
          + '<path d="M-28 -8h56l-5 60h-46z" fill="#2a78d6"/>'
          + '<path d="M-24 -8q12-8 24 0t24 0" fill="none" stroke="#ffffff" stroke-width="3"/>'
          + '</g></svg>';

      case 'muur':
        return '<svg viewBox="0 0 480 260" role="img" aria-label="Break the Wall game">'
          + bgNavy
          + [0, 1, 2, 3, 4].map(function (i) {
              return '<rect x="' + (48 + i * 78) + '" y="36" width="70" height="24" rx="6" fill="' + ['#e0a019', '#c0392b', '#2a78d6', '#1e8a4a', '#e0a019'][i] + '"/>'
                + '<rect x="' + (48 + i * 78) + '" y="68" width="70" height="24" rx="6" fill="' + ['#2a78d6', '#e0a019', '#1e8a4a', '#c0392b', '#2a78d6'][i] + '"/>';
            }).join('')
          + '<circle cx="272" cy="154" r="13" fill="#ffd34d"/>'
          + '<path d="M210 198l54-38" stroke="#ffd34d" stroke-width="3" stroke-dasharray="6 6" opacity="0.6"/>'
          + '<rect x="176" y="212" width="128" height="18" rx="9" fill="#ffffff"/>'
          + '</svg>';

      case 'aardlek':
        return '<svg viewBox="0 0 480 260" role="img" aria-label="RCD safety plug">'
          + '<rect width="480" height="260" fill="#eef3fc"/>'
          + '<rect x="150" y="34" width="180" height="192" rx="22" fill="#ffffff" stroke="#1b2350" stroke-width="5"/>'
          + '<circle cx="240" cy="94" r="32" fill="#f6f3ec" stroke="#1b2350" stroke-width="4"/>'
          + '<circle cx="226" cy="94" r="6" fill="#1b2350"/>'
          + '<circle cx="254" cy="94" r="6" fill="#1b2350"/>'
          + '<rect x="180" y="148" width="54" height="36" rx="8" fill="#1e8a4a" stroke="#1b2350" stroke-width="3"/>'
          + '<text x="207" y="171" text-anchor="middle" fill="#ffffff" font-family="system-ui,sans-serif" font-weight="800" font-size="13">RESET</text>'
          + '<rect x="246" y="148" width="54" height="36" rx="8" fill="#e0a019" stroke="#1b2350" stroke-width="3"/>'
          + '<text x="273" y="171" text-anchor="middle" fill="#1b2350" font-family="system-ui,sans-serif" font-weight="800" font-size="13">TEST</text>'
          + '<path d="M366 64l34 14v34c0 28-18 46-34 54-16-8-34-26-34-54V78z" fill="#1e8a4a" stroke="#1b2350" stroke-width="4"/>'
          + '<path d="M352 114l11 11 22-24" fill="none" stroke="#ffffff" stroke-width="6" stroke-linecap="round" stroke-linejoin="round"/>'
          + '</svg>';

      case 'lopen':
        return '<svg viewBox="0 0 480 260" role="img" aria-label="Running app">'
          + bgWarm + sunRays
          + '<path d="M0 198h480v62H0z" fill="#1e8a4a"/>'
          + '<path d="M0 218h480" stroke="#ffffff" stroke-width="5" stroke-dasharray="20 14"/>'
          + '<g transform="translate(216 116)" stroke="#1b2350" stroke-width="10" stroke-linecap="round" stroke-linejoin="round" fill="none">'
          + '<circle cx="14" cy="-42" r="16" fill="#1b2350" stroke="none"/>'
          + '<path d="M8 -22l-8 44 34 22 10 34M0 22l-30 22-18 28M6 -8l34 8 18-14M6 -8l-28 12-16 20"/>'
          + '</g></svg>';

      case 'ama':
        return '<svg viewBox="0 0 480 260" role="img" aria-label="Ask Ama">'
          + bgBlauw
          + '<circle cx="150" cy="134" r="64" fill="#e0a019" stroke="#ffffff" stroke-width="5"/>'
          + '<circle cx="150" cy="122" r="24" fill="#6b3f24"/>'
          + '<path d="M110 182q0-34 40-34t40 34" fill="#1b2350"/>'
          + '<circle cx="142" cy="120" r="3" fill="#ffffff"/><circle cx="158" cy="120" r="3" fill="#ffffff"/>'
          + '<path d="M142 132q8 6 16 0" fill="none" stroke="#ffffff" stroke-width="3" stroke-linecap="round"/>'
          + '<rect x="242" y="64" width="194" height="114" rx="20" fill="#ffffff" stroke="#1b2350" stroke-width="4"/>'
          + '<path d="M242 132l-22 14 22 10z" fill="#ffffff"/>'
          + '<text x="339" y="114" text-anchor="middle" fill="#1b2350" font-family="system-ui,sans-serif" font-weight="800" font-size="22">' + esc(pl === 'nl' ? 'Vraag het Ama' : 'Ask Ama') + '</text>'
          + '<text x="339" y="146" text-anchor="middle" fill="#5a5f6e" font-family="system-ui,sans-serif" font-weight="600" font-size="16">happyelectra.africa</text>'
          + '</svg>';

      case 'plan':
        return '<svg viewBox="0 0 480 260" role="img" aria-label="Three tracks plan">'
          + bgGroen
          + '<g font-family="system-ui,sans-serif" text-anchor="middle">'
          + '<rect x="24" y="42" width="136" height="176" rx="14" fill="#fff6df"/>'
          + '<rect x="24" y="42" width="136" height="44" rx="14" fill="#e0a019"/>'
          + '<text x="92" y="70" fill="#1b2350" font-weight="800" font-size="16">' + esc(pl === 'nl' ? '1. Zoeken' : '1. Search') + '</text>'
          + '<text x="92" y="140" fill="#1b2350" font-weight="900" font-size="26">' + esc(d.eur(250, pl)) + '</text>'
          + '<text x="92" y="170" fill="#5a5f6e" font-weight="600" font-size="13">' + esc(pl === 'nl' ? 'vergoedingen' : 'task fees') + '</text>'

          + '<rect x="172" y="42" width="136" height="176" rx="14" fill="#fff6df"/>'
          + '<rect x="172" y="42" width="136" height="44" rx="14" fill="#ff795d"/>'
          + '<text x="240" y="70" fill="#1b2350" font-weight="800" font-size="16">' + esc(pl === 'nl' ? '2. ' + d.gezinAantal + ' gezinnen' : '2. ' + d.gezinAantal + ' families') + '</text>'
          + '<text x="240" y="140" fill="#1b2350" font-weight="900" font-size="26">' + esc(d.eur(d.ak5Eur, pl)) + '</text>'
          + '<text x="240" y="170" fill="#5a5f6e" font-weight="600" font-size="13">' + esc(pl === 'nl' ? 'schatting' : 'estimate') + '</text>'

          + '<rect x="320" y="42" width="136" height="176" rx="14" fill="#fff6df"/>'
          + '<rect x="320" y="42" width="136" height="44" rx="14" fill="#5cb7e1"/>'
          + '<text x="388" y="70" fill="#1b2350" font-weight="800" font-size="16">' + esc(pl === 'nl' ? '3. Binnenplaats' : '3. Compound') + '</text>'
          + '<text x="388" y="140" fill="#1b2350" font-weight="900" font-size="24">' + esc(d.eur(d.plaatsEur, pl)) + '</text>'
          + '<text x="388" y="170" fill="#5a5f6e" font-weight="600" font-size="13">' + esc(pl === 'nl' ? 'schatting' : 'estimate') + '</text>'
          + '</g></svg>';

      case 'pensioen':
        return '<svg viewBox="0 0 480 260" role="img" aria-label="Postcard for retired participants">'
          + '<rect width="480" height="260" fill="#fdf6e6"/>'
          + '<rect x="66" y="44" width="348" height="172" rx="16" fill="#ffffff" stroke="#1b2350" stroke-width="5"/>'
          + '<line x1="252" y1="68" x2="252" y2="192" stroke="#1b2350" stroke-width="3" stroke-dasharray="6 6"/>'
          + '<rect x="334" y="64" width="56" height="62" rx="6" fill="#e0a019" stroke="#1b2350" stroke-width="3"/>'
          + '<circle cx="362" cy="95" r="14" fill="#ffffff"/>'
          + '<g stroke="#1b2350" stroke-width="4" stroke-linecap="round">'
          + '<line x1="94" y1="96" x2="222" y2="96"/><line x1="94" y1="126" x2="206" y2="126"/><line x1="94" y1="156" x2="188" y2="156"/>'
          + '<line x1="278" y1="156" x2="390" y2="156"/><line x1="278" y1="180" x2="366" y2="180"/>'
          + '</g></svg>';

      case 'school':
        return '<svg viewBox="0 0 480 260" role="img" aria-label="Make light lesson with batteries">'
          + '<rect width="480" height="260" fill="#eef3fc"/>'
          + '<g fill="none" stroke="#1b2350" stroke-width="5" stroke-linecap="round" stroke-linejoin="round">'
          + '<path d="M352 178h56V70H278M202 70H72v108h56"/>'
          + '<circle cx="240" cy="70" r="36" fill="#ffd34d"/>'
          + '<path d="M220 72c8-22 14-22 16 0s10 22 16-4 12-14 12 4"/>'
          + '<rect x="128" y="152" width="104" height="52" rx="8" fill="#ffffff"/>'
          + '<rect x="242" y="152" width="104" height="52" rx="8" fill="#ffffff"/>'
          + '<rect x="232" y="168" width="10" height="20" fill="#1b2350"/>'
          + '<rect x="346" y="168" width="10" height="20" fill="#1b2350"/>'
          + '</g>'
          + '<g font-family="system-ui,sans-serif" font-weight="800" font-size="18" fill="#1b2350" text-anchor="middle">'
          + '<text x="180" y="184">1.5 V</text><text x="294" y="184">1.5 V</text>'
          + '</g></svg>';

      case 'runner':
        return '<svg viewBox="0 0 480 260" role="img" aria-label="Sun-Runner game">'
          + '<rect width="480" height="260" fill="#23406b"/>' + sunRays
          + '<rect x="0" y="196" width="480" height="64" fill="#d9a86c"/>'
          + '<rect x="296" y="154" width="32" height="42" rx="6" fill="#c0392b" stroke="#1b2350" stroke-width="4"/>'
          + '<circle cx="236" cy="96" r="22" fill="#e0a019" stroke="#1b2350" stroke-width="4"/>'
          + '<path d="M134 150q44-76 92-30" fill="none" stroke="#ffd34d" stroke-width="4" stroke-dasharray="8 8"/>'
          + '<circle cx="144" cy="144" r="24" fill="#1e8a4a" stroke="#ffffff" stroke-width="4"/>'
          + '</svg>';

      case 'gezinnen':
        return '<svg viewBox="0 0 480 260" role="img" aria-label="Five families starting one by one">'
          + bgWarm
          + '<rect x="0" y="196" width="480" height="64" fill="#8a5a3a"/>'
          + [0, 1, 2, 3, 4].map(function (i) {
              var x = 44 + i * 86;
              var aan = i === 0;
              return '<g transform="translate(' + x + ' 120)">'
                + '<rect x="0" y="20" width="60" height="58" rx="4" fill="' + (aan ? '#ffd34d' : '#fffdf7') + '" stroke="#1b2350" stroke-width="4"/>'
                + '<path d="M-6 22l36-26 36 26z" fill="' + (aan ? '#1e8a4a' : '#23406b') + '" stroke="#1b2350" stroke-width="4" stroke-linejoin="round"/>'
                + '<text x="30" y="56" text-anchor="middle" fill="#1b2350" font-family="system-ui,sans-serif" font-weight="900" font-size="22">' + (i + 1) + '</text>'
                + '</g>';
            }).join('')
          + '<path d="M88 86h284" stroke="#1b2350" stroke-width="4" stroke-dasharray="8 6"/>'
          + '<path d="M362 76l16 10-16 10" fill="none" stroke="#1b2350" stroke-width="4" stroke-linecap="round" stroke-linejoin="round"/>'
          + '</svg>';

      case 'elektra':
        return '<svg viewBox="0 0 480 260" role="img" aria-label="Electrician checking socket and RCD">'
          + '<rect width="480" height="260" fill="#eef3fc"/>'
          + '<rect x="82" y="42" width="136" height="176" rx="18" fill="#e0a019" stroke="#1b2350" stroke-width="5"/>'
          + '<rect x="104" y="64" width="92" height="52" rx="8" fill="#1b2350"/>'
          + '<text x="150" y="98" text-anchor="middle" fill="#ffd34d" font-family="system-ui,sans-serif" font-weight="800" font-size="24">OK</text>'
          + '<circle cx="150" cy="162" r="28" fill="#ffffff" stroke="#1b2350" stroke-width="4"/>'
          + '<line x1="150" y1="162" x2="164" y2="146" stroke="#1b2350" stroke-width="4" stroke-linecap="round"/>'
          + '<path d="M218 160h74" fill="none" stroke="#c0392b" stroke-width="5" stroke-linecap="round"/>'
          + '<rect x="292" y="66" width="108" height="128" rx="16" fill="#ffffff" stroke="#1b2350" stroke-width="5"/>'
          + '<circle cx="346" cy="114" r="26" fill="#f6f3ec" stroke="#1b2350" stroke-width="4"/>'
          + '<circle cx="336" cy="114" r="5" fill="#1b2350"/><circle cx="356" cy="114" r="5" fill="#1b2350"/>'
          + '<path d="M326 164l12 12 24-24" fill="none" stroke="#1e8a4a" stroke-width="6" stroke-linecap="round" stroke-linejoin="round"/>'
          + '</svg>';

      case 'zon12':
        return '<svg viewBox="0 0 480 260" role="img" aria-label="Strong sun at 12 noon">'
          + bgBlauw
          + '<circle cx="240" cy="76" r="42" fill="#ffd34d" stroke="#ffffff" stroke-width="4"/>'
          + '<text x="240" y="84" text-anchor="middle" fill="#1b2350" font-family="system-ui,sans-serif" font-weight="900" font-size="24">12:00</text>'
          + '<path d="M240 124v34" stroke="#ffd34d" stroke-width="6" stroke-linecap="round"/>'
          + '<path d="M226 146l14 14 14-14" fill="none" stroke="#ffd34d" stroke-width="5" stroke-linecap="round" stroke-linejoin="round"/>'
          + '<rect x="128" y="168" width="224" height="58" rx="8" fill="#1b2350" stroke="#ffffff" stroke-width="4"/>'
          + '<path d="M184 168v58M240 168v58M296 168v58M128 197h224" stroke="#8fa3d9" stroke-width="2.5"/>'
          + '</svg>';

      case 'pers':
        return '<svg viewBox="0 0 480 260" role="img" aria-label="Hand press and clothesline">'
          + bgWarm + sunRays
          + '<path d="M40 76q200 28 400 0" fill="none" stroke="#1b2350" stroke-width="4"/>'
          + '<rect x="92" y="84" width="52" height="56" rx="6" fill="#2a78d6" stroke="#1b2350" stroke-width="3"/>'
          + '<rect x="164" y="88" width="52" height="56" rx="6" fill="#1e8a4a" stroke="#1b2350" stroke-width="3"/>'
          + '<g transform="translate(318 154)">'
          + '<rect x="-46" y="14" width="92" height="62" rx="10" fill="#ffffff" stroke="#1b2350" stroke-width="5"/>'
          + '<line x1="0" y1="-34" x2="0" y2="14" stroke="#1b2350" stroke-width="8" stroke-linecap="round"/>'
          + '<line x1="-38" y1="-34" x2="38" y2="-34" stroke="#c0392b" stroke-width="8" stroke-linecap="round"/>'
          + '<path d="M-24 44q12 10 24 0t24 0" fill="none" stroke="#2a78d6" stroke-width="4"/>'
          + '</g></svg>';

      case 'pan':
        return '<svg viewBox="0 0 480 260" role="img" aria-label="Stainless steel pot without coating">'
          + '<rect width="480" height="260" fill="#eef3fc"/>'
          + '<rect x="0" y="200" width="480" height="60" fill="#d9a86c"/>'
          + '<g transform="translate(240 144)">'
          + '<rect x="-92" y="-36" width="184" height="94" rx="16" fill="#cfd8e3" stroke="#1b2350" stroke-width="5"/>'
          + '<rect x="-118" y="-14" width="26" height="18" rx="6" fill="#1b2350"/>'
          + '<rect x="92" y="-14" width="26" height="18" rx="6" fill="#1b2350"/>'
          + '<rect x="-98" y="-50" width="196" height="16" rx="8" fill="#9fb0c4" stroke="#1b2350" stroke-width="4"/>'
          + '<rect x="-24" y="-68" width="48" height="18" rx="8" fill="#1b2350"/>'
          + '<line x1="-62" y1="-16" x2="-62" y2="38" stroke="#ffffff" stroke-width="8" stroke-linecap="round" opacity="0.7"/>'
          + '</g></svg>';

      case 'maan':
        return '<svg viewBox="0 0 480 260" role="img" aria-label="Running with the new moon">'
          + bgNavy
          + '<circle cx="360" cy="68" r="34" fill="#ffd34d"/>'
          + '<circle cx="376" cy="60" r="30" fill="#1b2350"/>'
          + '<circle cx="110" cy="54" r="4" fill="#ffffff"/><circle cx="176" cy="40" r="3" fill="#ffffff"/><circle cx="268" cy="72" r="3" fill="#ffffff"/>'
          + '<path d="M0 198h480v62H0z" fill="#17633e"/>'
          + '<path d="M0 220h480" stroke="#ffd34d" stroke-width="4" stroke-dasharray="18 12"/>'
          + '<g transform="translate(186 122)" stroke="#ffffff" stroke-width="9" stroke-linecap="round" stroke-linejoin="round" fill="none">'
          + '<circle cx="12" cy="-38" r="14" fill="#ffffff" stroke="none"/>'
          + '<path d="M6 -20l-6 40 30 20 8 30M0 20l-26 20-16 24M6 -8l30 8 16-12M6 -8l-24 10-14 18"/>'
          + '</g></svg>';

      default:
        return '<svg viewBox="0 0 480 200" role="img" aria-label="Hi Happy Electra">'
          + bgWarm + sunRays + '</svg>';
    }
  }

  /* CSS voor de feed: één stijl, licht + donker, minder beweging, >= 44 px knoppen, 0 px overloop */
  function injectStyle() {
    if (document.getElementById('he-posts-css')) return;
    var s = document.createElement('style');
    s.id = 'he-posts-css';
    s.textContent = ''
      + '#heposts{width:100%;max-width:600px;margin:24px auto 12px;box-sizing:border-box;grid-column:1/-1}'
      + 'body.hf #heposts,body.rdon #heposts,body.kfocus #heposts,body.focuson #heposts,body.washon #heposts,body.s7on #heposts,body.touron #heposts{display:none!important}'
      + '.hep-kop{display:flex;align-items:center;justify-content:space-between;gap:10px;flex-wrap:wrap;margin:0 0 14px}'
      + '.hep-kop h2{margin:0;font-size:clamp(20px,5vw,24px);line-height:1.25}'
      + '.hep-kop p{margin:4px 0 0;font-size:15px;color:var(--muted,#5a5f6e);width:100%}'
      + '.hep-ververs{display:inline-flex;align-items:center;justify-content:center;gap:8px;min-height:44px;padding:8px 14px;border:2px solid var(--line,#1b2350);border-radius:12px;background:var(--panel,#fff);color:var(--ink,#1d2433);font:700 15px/1.2 inherit;cursor:pointer;touch-action:manipulation}'
      + '.hep-ververs svg{width:18px;height:18px;flex:none}'
      + '.hep-lijst{display:flex;flex-direction:column;gap:16px}'
      + '.hep-kaart{background:var(--panel,#fff);color:var(--ink,#1d2433);border:2px solid var(--line,#cbd5e1);border-radius:16px;padding:16px;box-sizing:border-box;display:flex;flex-direction:column;gap:12px;overflow-wrap:anywhere}'
      + '.hep-kaart.hep-pin{border-color:#e0a019;box-shadow:0 0 0 2px rgba(224,160,25,.28)}'
      + '.hep-kaart.hep-groot{background:var(--sun-soft,#fff8e3);border-color:#d98e04}'
      + '.hep-kaart.hep-vraag{border-color:#2a78d6}'
      + '.hep-badge{display:inline-block;align-self:flex-start;padding:3px 10px;border-radius:999px;background:#e0a019;color:#1d2433;font-size:13px;font-weight:800}'
      + '.hep-beeld{border-radius:12px;overflow:hidden;border:1px solid rgba(27,35,80,.14);background:#1b2350}'
      + '.hep-beeld svg{display:block;width:100%;height:auto}'
      + '.hep-filmknop{display:block;width:100%;padding:0;border:0;background:none;cursor:pointer;border-radius:12px;overflow:hidden;position:relative}'
      + '.hep-titel{margin:0;font-size:clamp(18px,4.6vw,21px);line-height:1.28;font-weight:800}'
      + '.hep-tekst{margin:0;font-size:16.5px;line-height:1.5}'
      + '.hep-kaart.hep-groot .hep-tekst{font-size:clamp(19px,5vw,23px);line-height:1.38;font-weight:700}'
      + '.hep-acties{display:flex;flex-wrap:wrap;gap:8px;align-items:center;margin-top:2px}'
      + '.hep-cta{line-height:1.3!important;display:inline-flex;align-items:center;justify-content:center;gap:6px;min-height:46px;padding:8px 16px;border:2px solid #6b4700;border-radius:12px;background:#e0a019;color:#1d2433!important;font:800 15.5px/1.2 inherit;text-decoration:none;cursor:pointer;flex:1 1 160px;text-align:center;box-sizing:border-box}'
      + '.hep-deelbtn,.hep-ico-btn{display:inline-flex;align-items:center;justify-content:center;gap:6px;min-height:46px;min-width:46px;padding:8px 14px;border:2px solid var(--line,#1b2350);border-radius:12px;background:var(--panel,#fff);color:var(--ink,#1d2433);font:700 15px/1.2 inherit;cursor:pointer;box-sizing:border-box}'
      + '.hep-deelbtn svg,.hep-ico-btn svg{width:18px;height:18px;flex:none}'
      + '.hep-deelmenu{display:flex;flex-wrap:wrap;gap:8px;padding:12px;border-radius:12px;background:rgba(42,120,214,.09);border:1.5px solid rgba(42,120,214,.4)}'
      + '.hep-deelmenu a,.hep-deelmenu button{display:inline-flex;align-items:center;justify-content:center;gap:6px;min-height:44px;padding:8px 12px;border:1.5px solid var(--line,#1b2350);border-radius:10px;background:var(--panel,#fff);color:var(--ink,#1d2433);font:700 14.5px/1.2 inherit;text-decoration:none;cursor:pointer;flex:1 1 120px;box-sizing:border-box}'
      + '.hep-ico-btn.hep-liked{border-color:#c0392b;color:#c0392b}'
      + '.hep-ico-btn.hep-liked svg path{fill:currentColor}'
      + '.hep-reacties{display:flex;flex-direction:column;gap:10px;padding:12px;border-radius:12px;border:1.5px solid var(--line,#9aa7b8);background:rgba(27,35,80,.03);font-size:15px}'
      + '.hep-rlist{display:flex;flex-direction:column;gap:8px;margin:0;padding:0;list-style:none}'
      + '.hep-ritem{padding:8px 10px;border-radius:10px;background:var(--panel,#fff);border:1px solid rgba(27,35,80,.14)}'
      + '.hep-rmeta{font-size:13px;font-weight:700;color:var(--muted,#5a5f6e);margin:0 0 4px}'
      + '.hep-rtekst{margin:0;white-space:pre-wrap;overflow-wrap:anywhere}'
      + '.hep-rform{display:flex;flex-direction:column;gap:8px}'
      + '.hep-rform input,.hep-rform textarea{width:100%;box-sizing:border-box;min-height:44px;padding:10px 12px;border:1.5px solid var(--line,#9aa7b8);border-radius:10px;background:var(--panel,#fff);color:var(--ink,#1d2433);font:15px/1.4 inherit}'
      + '.hep-rform textarea{min-height:80px;resize:vertical}'
      + '.hep-rfoot{display:flex;align-items:center;justify-content:space-between;gap:8px;flex-wrap:wrap}'
      + '.hep-rcnt{font-size:13px;color:var(--muted,#5a5f6e)}'
      + '.hep-rbtn{min-height:44px;padding:8px 16px;border:2px solid #1b2350;border-radius:10px;background:#1b2350;color:#fff;font:700 15px/1.2 inherit;cursor:pointer}'
      + '.hep-rstatus{margin:0;font-size:14px;font-weight:700}'
      + '.hep-meerbtn{display:flex;align-items:center;justify-content:center;width:100%;min-height:52px;margin:16px 0 0;padding:12px 18px;border:2px solid var(--line,#1b2350);border-radius:14px;background:var(--panel,#fff);color:var(--ink,#1d2433);font:800 17px/1.2 inherit;cursor:pointer;box-sizing:border-box}'
      + '#heposts button:focus-visible,#heposts a:focus-visible,#heposts input:focus-visible,#heposts textarea:focus-visible{outline:3px solid #2a78d6;outline-offset:2px}'
      + ':root[data-theme="dark"] .hep-kaart{background:#1b2238;border-color:#4e5f87;color:#f1efe8}'
      + ':root[data-theme="dark"] .hep-kaart.hep-groot{background:#2d2614;border-color:#e0a019;color:#f1efe8}'
      + ':root[data-theme="dark"] .hep-ververs,:root[data-theme="dark"] .hep-deelbtn,:root[data-theme="dark"] .hep-ico-btn,:root[data-theme="dark"] .hep-meerbtn,:root[data-theme="dark"] .hep-deelmenu a,:root[data-theme="dark"] .hep-deelmenu button{background:#232c47;border-color:#8fa3c7;color:#f1efe8}'
      + ':root[data-theme="dark"] .hep-ico-btn.hep-liked{border-color:#ff795d;color:#ff795d}'
      + ':root[data-theme="dark"] .hep-reacties{background:rgba(255,255,255,.04);border-color:#4e5f87}'
      + ':root[data-theme="dark"] .hep-ritem,:root[data-theme="dark"] .hep-rform input,:root[data-theme="dark"] .hep-rform textarea{background:#232c47;border-color:#64789e;color:#f1efe8}'
      + ':root[data-theme="dark"] .hep-rbtn{background:#e0a019;border-color:#e0a019;color:#1d2433}'
      + ':root[data-theme="dark"] .hep-kop p,:root[data-theme="dark"] .hep-rmeta,:root[data-theme="dark"] .hep-rcnt{color:#c3c8d6}'
      + '@media (prefers-color-scheme:dark){:root:not([data-theme="light"]) .hep-kaart{background:#1b2238;border-color:#4e5f87;color:#f1efe8}:root:not([data-theme="light"]) .hep-kaart.hep-groot{background:#2d2614;border-color:#e0a019;color:#f1efe8}:root:not([data-theme="light"]) .hep-ververs,:root:not([data-theme="light"]) .hep-deelbtn,:root:not([data-theme="light"]) .hep-ico-btn,:root:not([data-theme="light"]) .hep-meerbtn,:root:not([data-theme="light"]) .hep-deelmenu a,:root:not([data-theme="light"]) .hep-deelmenu button{background:#232c47;border-color:#8fa3c7;color:#f1efe8}:root:not([data-theme="light"]) .hep-ico-btn.hep-liked{border-color:#ff795d;color:#ff795d}:root:not([data-theme="light"]) .hep-reacties{background:rgba(255,255,255,.04);border-color:#4e5f87}:root:not([data-theme="light"]) .hep-ritem,:root:not([data-theme="light"]) .hep-rform input,:root:not([data-theme="light"]) .hep-rform textarea{background:#232c47;border-color:#64789e;color:#f1efe8}:root:not([data-theme="light"]) .hep-rbtn{background:#e0a019;border-color:#e0a019;color:#1d2433}:root:not([data-theme="light"]) .hep-kop p,:root:not([data-theme="light"]) .hep-rmeta,:root:not([data-theme="light"]) .hep-rcnt{color:#c3c8d6}}'
      + '@media (prefers-reduced-motion:reduce){#heposts,#heposts *{transition:none!important;animation:none!important}}'
      + '@media (max-width:350px){.hep-kaart{padding:12px}.hep-cta{flex:1 1 0;min-width:0;padding:8px 10px}.hep-deelbtn{flex:none;padding:8px 10px}}';
    document.head.appendChild(s);
  }

  function getDeviceId() {
    try {
      var cur = localStorage.getItem(DEV_KEY);
      if (cur && /^[0-9a-f]{32}$/.test(cur)) return cur;
      var hex = '';
      if (window.crypto && crypto.getRandomValues) {
        var b = new Uint8Array(16);
        crypto.getRandomValues(b);
        for (var i = 0; i < b.length; i++) hex += b[i].toString(16).padStart(2, '0');
      } else {
        for (var j = 0; j < 32; j++) hex += Math.floor(Math.random() * 16).toString(16);
      }
      localStorage.setItem(DEV_KEY, hex);
      return hex;
    } catch (e) {
      return '00000000000000000000000000000000';
    }
  }

  function loadLiked() {
    try {
      var raw = JSON.parse(localStorage.getItem(LIKED_KEY) || '[]');
      return Array.isArray(raw) ? raw : [];
    } catch (e) {
      return [];
    }
  }

  function setLikedLocal(postId, on) {
    var list = loadLiked();
    var idx = list.indexOf(postId);
    if (on && idx < 0) list.push(postId);
    if (!on && idx >= 0) list.splice(idx, 1);
    try { localStorage.setItem(LIKED_KEY, JSON.stringify(list)); } catch (e) {}
  }

  function loadSeen() {
    try {
      var raw = JSON.parse(localStorage.getItem(SEEN_KEY) || '[]');
      return Array.isArray(raw) ? raw : [];
    } catch (e) {
      return [];
    }
  }

  function markSeen(id) {
    if (!id) return;
    var list = loadSeen();
    if (list.indexOf(id) < 0) {
      list.push(id);
      if (list.length > 60) list = list.slice(-60);
      try { localStorage.setItem(SEEN_KEY, JSON.stringify(list)); } catch (e) {}
    }
  }

  function getPinnedPostId() {
    try {
      var q = new URLSearchParams(location.search).get('post');
      if (q) return q.trim();
      var m = (location.hash || '').match(/^#post\/([a-z0-9-]+)$/i);
      if (m) return m[1];
    } catch (e) {}
    return '';
  }

  function postShareUrl(id, l) {
    var path = (location.pathname || '/').replace(/index\.html$/i, '');
    if (path.charAt(path.length - 1) !== '/') path += '/';
    var base = location.origin && location.origin !== 'null'
      ? (location.origin + path)
      : 'https://happyelectra.africa/';
    return base + 'posts/p/' + encodeURIComponent(id) + '.html?lang=' + encodeURIComponent(l);
  }

  function wrapLines(str, maxChars, maxLines) {
    var words = String(str || '').split(/\s+/), lines = [], cur = '';
    for (var i = 0; i < words.length; i++) {
      var w = words[i];
      if (!cur) cur = w;
      else if ((cur + ' ' + w).length <= maxChars) cur += ' ' + w;
      else { lines.push(cur); cur = w; if (lines.length >= maxLines - 1) break; }
    }
    if (cur && lines.length < maxLines) lines.push(cur);
    return lines;
  }

  /* Genereer PNG-plaatje op het moment van delen met de datum van vandaag klein erbij. */
  function sharePostAsImage(post, d, l, btn) {
    var t = ui(l);
    var titel = resolveField(post.kop, d, l);
    var tekst = resolveField(post.tekst, d, l);
    var datum = vandaagStr();
    var innerSvg = drawSvg(post.svg, d, l, post);
    var innerContent = innerSvg.replace(/^<svg[^>]*>/, '').replace(/<\/svg>$/, '');
    var vbMatch = innerSvg.match(/viewBox="([^"]+)"/);
    var vb = vbMatch ? vbMatch[1] : '0 0 480 260';

    var titelLines = wrapLines(titel, 28, 2);
    var tekstLines = wrapLines(tekst, 44, 4);

    var cardSvg = '<svg xmlns="http://www.w3.org/2000/svg" width="1080" height="1080" viewBox="0 0 540 540">'
      + '<rect width="540" height="540" fill="#f6f3ec"/>'
      + '<rect x="0" y="0" width="540" height="54" fill="#1b2350"/>'
      + '<circle cx="34" cy="27" r="10" fill="#e0a019"/>'
      + '<text x="54" y="34" fill="#ffffff" font-family="system-ui,sans-serif" font-weight="800" font-size="19">Hi Happy Electra</text>'
      + '<svg x="30" y="72" width="480" height="240" viewBox="' + vb + '" preserveAspectRatio="xMidYMid slice">'
      + innerContent
      + '</svg>'
      + titelLines.map(function (ln, idx) {
          return '<text x="30" y="' + (350 + idx * 30) + '" fill="#1d2433" font-family="system-ui,sans-serif" font-weight="800" font-size="24">' + esc(ln) + '</text>';
        }).join('')
      + tekstLines.map(function (ln, idx) {
          return '<text x="30" y="' + (356 + titelLines.length * 30 + idx * 24) + '" fill="#2b3442" font-family="system-ui,sans-serif" font-weight="500" font-size="17">' + esc(ln) + '</text>';
        }).join('')
      + '<rect x="0" y="496" width="540" height="44" fill="#ffd34d"/>'
      + '<text x="30" y="523" fill="#1b2350" font-family="system-ui,sans-serif" font-weight="800" font-size="15">happyelectra.africa</text>'
      + '<text x="510" y="523" text-anchor="end" fill="#1b2350" font-family="system-ui,sans-serif" font-weight="700" font-size="13">' + esc(datum) + '</text>'
      + '</svg>';

    var svgBlob = new Blob([cardSvg], { type: 'image/svg+xml;charset=utf-8' });
    var url = URL.createObjectURL(svgBlob);
    var img = new Image();
    img.onload = function () {
      var canvas = document.createElement('canvas');
      canvas.width = 1080;
      canvas.height = 1080;
      var ctx = canvas.getContext('2d');
      ctx.drawImage(img, 0, 0, 1080, 1080);
      URL.revokeObjectURL(url);
      canvas.toBlob(function (pngBlob) {
        if (!pngBlob) return;
        var fname = 'hi-happy-electra-' + post.id + '-' + datum + '.png';
        var done = function () {
          if (btn) {
            var old = btn.textContent;
            btn.textContent = t.plaatjeOk;
            setTimeout(function () { btn.textContent = old; }, 2200);
          }
        };
        try {
          if (navigator.canShare && window.File) {
            var f = new File([pngBlob], fname, { type: 'image/png' });
            if (navigator.canShare({ files: [f] })) {
              navigator.share({ files: [f], title: titel, text: titel + ' — ' + postShareUrl(post.id, l) })
                .then(done).catch(function () {});
              return;
            }
          }
        } catch (e) {}
        var dl = document.createElement('a');
        dl.href = URL.createObjectURL(pngBlob);
        dl.download = fname;
        document.body.appendChild(dl);
        dl.click();
        setTimeout(function () { URL.revokeObjectURL(dl.href); dl.remove(); }, 1500);
        done();
      }, 'image/png');
    };
    img.onerror = function () { URL.revokeObjectURL(url); };
    img.src = url;
  }

  function buildTargetHref(naar, l) {
    if (!naar || naar.charAt(0) === '#') return naar || '#';
    var parts = naar.split('#');
    var path = parts[0];
    var hash = parts[1] ? '#' + parts[1] : '';
    var sep = path.indexOf('?') >= 0 ? '&' : '?';
    return path + sep + 'lang=' + encodeURIComponent(l) + hash;
  }

  function openTarget(naar, e) {
    if (!naar || naar.charAt(0) !== '#') return;
    if (e) e.preventDefault();
    var k = naar.slice(1);
    if (k === 'film') {
      if (window.__openFilm) window.__openFilm(true);
      return;
    }
    if (k === 'ama') {
      var amaBtn = document.querySelector('.vraag-ama');
      if (amaBtn) { amaBtn.click(); return; }
    }
    if (k === 'contact') {
      var cj = document.getElementById('contactjump');
      if (cj) { cj.click(); return; }
    }
    if (window.__heRouter && typeof window.__heRouter.ga === 'function') {
      window.__heRouter.ga(k);
    } else {
      location.hash = '#' + k;
    }
  }

  var state = {
    order: [],
    shown: PAGE_SIZE,
    lang: '',
    seenObs: null,
    likes: {},
    rcounts: {},
    statsLoaded: false
  };

  function updateCountBadges() {
    var root = document.getElementById('heposts');
    if (!root) return;
    root.querySelectorAll('.hep-kaart').forEach(function (card) {
      var id = card.dataset.postId;
      if (!id) return;
      var lcnt = card.querySelector('.hep-lcnt');
      if (lcnt) {
        var n = Number(state.likes[id] || 0);
        lcnt.textContent = n >= 1 ? String(n) : '';
      }
      var rcnt = card.querySelector('.hep-rcnt-badge');
      if (rcnt) {
        var rn = Number(state.rcounts[id] || 0);
        rcnt.textContent = rn >= 1 ? ' (' + rn + ')' : '';
      }
    });
  }

  function loadServerStats() {
    var cfg = window.HE_POSTS_CFG || { likes: false, reacties: false };
    if ((!cfg.likes && !cfg.reacties) || state.statsLoaded) return;
    state.statsLoaded = true;
    fetch(POSTS_API, { cache: 'no-store' })
      .then(function (r) { return r.ok ? r.json() : null; })
      .then(function (j) {
        if (!j || !j.ok) return;
        state.likes = j.likes && typeof j.likes === 'object' ? j.likes : {};
        state.rcounts = j.reacties && typeof j.reacties === 'object' ? j.reacties : {};
        updateCountBadges();
      })
      .catch(function () {});
  }

  function initOrder(shuffle) {
    var posts = Array.isArray(window.HE_POSTS) ? window.HE_POSTS.slice() : [];
    var pin = getPinnedPostId();
    var seen = loadSeen();

    if (shuffle) {
      var unseen = posts.filter(function (p) { return seen.indexOf(p.id) < 0; });
      var already = posts.filter(function (p) { return seen.indexOf(p.id) >= 0; });
      var mix = function (arr) {
        for (var i = arr.length - 1; i > 0; i--) {
          var j = Math.floor(Math.random() * (i + 1));
          var tmp = arr[i]; arr[i] = arr[j]; arr[j] = tmp;
        }
        return arr;
      };
      posts = mix(unseen).concat(mix(already));
    }

    if (pin) {
      var idx = posts.findIndex(function (p) { return p.id === pin; });
      if (idx > 0) {
        var found = posts.splice(idx, 1)[0];
        posts.unshift(found);
      }
    }
    state.order = posts;
  }

  function renderCard(post, d, l, isPinned) {
    var t = ui(l);
    var cfg = window.HE_POSTS_CFG || { likes: false, reacties: false };
    var art = document.createElement('article');
    art.className = 'hep-kaart' + (post.soort === 'groot' ? ' hep-groot' : '') + (post.soort === 'vraag' ? ' hep-vraag' : '') + (isPinned ? ' hep-pin' : '');
    art.dataset.postId = post.id;

    if (isPinned) {
      var badge = document.createElement('span');
      badge.className = 'hep-badge';
      badge.textContent = t.opende;
      art.appendChild(badge);
    }

    var titel = resolveField(post.kop, d, l);
    var tekst = resolveField(post.tekst, d, l);
    var knopTekst = resolveField(post.knop, d, l);

    if (post.soort === 'film') {
      var fbtn = document.createElement('button');
      fbtn.type = 'button';
      fbtn.className = 'hep-filmknop';
      fbtn.setAttribute('aria-label', t.startFilm + ': ' + titel);
      fbtn.innerHTML = drawSvg(post.svg, d, l, post);
      fbtn.onclick = function (e) { openTarget(post.naar, e); };
      art.appendChild(fbtn);
    } else if (post.soort === 'beeld' || post.soort === 'getal' || post.soort === 'vraag') {
      var box = document.createElement('div');
      box.className = 'hep-beeld';
      box.innerHTML = drawSvg(post.svg, d, l, post);
      art.appendChild(box);
    }

    var h3 = document.createElement('h3');
    h3.className = 'hep-titel';
    h3.textContent = titel;
    art.appendChild(h3);

    var p = document.createElement('p');
    p.className = 'hep-tekst';
    p.textContent = tekst;
    art.appendChild(p);

    var acties = document.createElement('div');
    acties.className = 'hep-acties';

    var cta = document.createElement('a');
    cta.className = 'hep-cta';
    cta.textContent = knopTekst;
    cta.href = buildTargetHref(post.naar, l);
    if (post.naar && post.naar.charAt(0) === '#') {
      cta.onclick = function (e) { openTarget(post.naar, e); };
    }
    acties.appendChild(cta);

    /* Plek voor hartje (achter schakelaar, standaard uit). Toon nooit '0 likes'. */
    if (cfg.likes) {
      var likeCount = Number(state.likes[post.id] || 0);
      var isLiked = loadLiked().indexOf(post.id) >= 0;
      var lbtn = document.createElement('button');
      lbtn.type = 'button';
      lbtn.className = 'hep-ico-btn' + (isLiked ? ' hep-liked' : '');
      lbtn.setAttribute('aria-label', t.hartje);
      lbtn.setAttribute('aria-pressed', String(isLiked));
      lbtn.innerHTML = '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 20.5S3.5 15 3.5 9a4.6 4.6 0 0 1 8.5-2.4A4.6 4.6 0 0 1 20.5 9c0 6-8.5 11.5-8.5 11.5z" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linejoin="round"/></svg>';
      var lspan = document.createElement('span');
      lspan.className = 'hep-lcnt';
      if (likeCount >= 1) lspan.textContent = String(likeCount);
      lbtn.appendChild(lspan);
      var likeBusy = false;
      lbtn.onclick = function () {
        if (likeBusy) return;
        likeBusy = true;
        fetch(POSTS_API, {
          method: 'POST',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify({ act: 'like', post: post.id, toestel: getDeviceId() })
        })
          .then(function (r) { return r.json().catch(function () { return null; }); })
          .then(function (j) {
            likeBusy = false;
            if (!j || !j.ok) return;
            var on = Boolean(j.liked);
            var n = Number(j.likes || 0);
            state.likes[post.id] = n;
            setLikedLocal(post.id, on);
            lbtn.classList.toggle('hep-liked', on);
            lbtn.setAttribute('aria-pressed', String(on));
            lspan.textContent = n >= 1 ? String(n) : '';
          })
          .catch(function () { likeBusy = false; });
      };
      acties.appendChild(lbtn);
    }

    /* Plek voor reacties (achter schakelaar, standaard uit). Zichtbaar na keuring. */
    var reactieBox = null;
    if (cfg.reacties) {
      var rCount = Number(state.rcounts[post.id] || 0);
      var rbtn = document.createElement('button');
      rbtn.type = 'button';
      rbtn.className = 'hep-ico-btn';
      rbtn.setAttribute('aria-expanded', 'false');
      var rLabel = document.createElement('span');
      rLabel.textContent = t.reacties;
      var rBadge = document.createElement('span');
      rBadge.className = 'hep-rcnt-badge';
      if (rCount >= 1) rBadge.textContent = ' (' + rCount + ')';
      rbtn.appendChild(rLabel);
      rbtn.appendChild(rBadge);

      reactieBox = document.createElement('div');
      reactieBox.className = 'hep-reacties';
      reactieBox.hidden = true;

      var rListWrap = document.createElement('div');
      var rList = document.createElement('ul');
      rList.className = 'hep-rlist';
      var rEmpty = document.createElement('p');
      rEmpty.style.margin = '0';
      rEmpty.textContent = t.laden;
      rListWrap.appendChild(rEmpty);
      rListWrap.appendChild(rList);
      reactieBox.appendChild(rListWrap);

      var rp = document.createElement('p');
      rp.style.margin = '0';
      rp.className = 'hep-rcnt';
      rp.textContent = t.keuring;
      reactieBox.appendChild(rp);

      var rForm = document.createElement('form');
      rForm.className = 'hep-rform';
      var rNaam = document.createElement('input');
      rNaam.type = 'text';
      rNaam.maxLength = 40;
      rNaam.autocomplete = 'given-name';
      rNaam.placeholder = t.naam;
      rNaam.setAttribute('aria-label', t.naam);

      var rTekst = document.createElement('textarea');
      rTekst.maxLength = 300;
      rTekst.rows = 3;
      rTekst.placeholder = t.schrijf;
      rTekst.setAttribute('aria-label', t.schrijf);

      var rFoot = document.createElement('div');
      rFoot.className = 'hep-rfoot';
      var rCnt = document.createElement('span');
      rCnt.className = 'hep-rcnt';
      rCnt.textContent = '0 / 300';
      rTekst.oninput = function () {
        var len = Array.from(rTekst.value).length;
        rCnt.textContent = len + ' / 300';
      };

      var rSend = document.createElement('button');
      rSend.type = 'submit';
      rSend.className = 'hep-rbtn';
      rSend.textContent = t.stuur;

      rFoot.appendChild(rCnt);
      rFoot.appendChild(rSend);

      var rStatus = document.createElement('p');
      rStatus.className = 'hep-rstatus';
      rStatus.setAttribute('role', 'status');

      rForm.appendChild(rNaam);
      rForm.appendChild(rTekst);
      rForm.appendChild(rFoot);
      rForm.appendChild(rStatus);
      reactieBox.appendChild(rForm);

      var rLoaded = false;
      function loadPostComments() {
        rLoaded = true;
        rEmpty.hidden = false;
        rEmpty.textContent = t.laden;
        rList.textContent = '';
        fetch(POSTS_API + '?post=' + encodeURIComponent(post.id), { cache: 'no-store' })
          .then(function (r) { return r.ok ? r.json() : null; })
          .then(function (j) {
            if (!j || !j.ok || !Array.isArray(j.reacties)) {
              rEmpty.textContent = t.geenReacties;
              return;
            }
            state.rcounts[post.id] = j.reacties.length;
            rBadge.textContent = j.reacties.length >= 1 ? ' (' + j.reacties.length + ')' : '';
            if (!j.reacties.length) {
              rEmpty.hidden = false;
              rEmpty.textContent = t.geenReacties;
              return;
            }
            rEmpty.hidden = true;
            j.reacties.forEach(function (item) {
              var li = document.createElement('li');
              li.className = 'hep-ritem';
              var meta = document.createElement('p');
              meta.className = 'hep-rmeta';
              meta.textContent = (item.n || t.anoniem) + (item.d ? ' · ' + item.d : '');
              var txt = document.createElement('p');
              txt.className = 'hep-rtekst';
              txt.textContent = String(item.x || '');
              li.appendChild(meta);
              li.appendChild(txt);
              rList.appendChild(li);
            });
          })
          .catch(function () { rEmpty.textContent = t.geenReacties; });
      }

      var rBusy = false;
      rForm.onsubmit = function (ev) {
        ev.preventDefault();
        if (rBusy) return;
        var val = rTekst.value.trim();
        var len = Array.from(val).length;
        if (len < 2) return;
        if (len > 300) {
          rStatus.textContent = t.teLang;
          return;
        }
        rBusy = true;
        rSend.disabled = true;
        rStatus.textContent = '';
        fetch(POSTS_API, {
          method: 'POST',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify({
            act: 'reactie',
            post: post.id,
            naam: rNaam.value.trim(),
            tekst: val,
            taal: l
          })
        })
          .then(function (r) {
            return r.json().catch(function () { return null; }).then(function (j) {
              return { status: r.status, data: j };
            });
          })
          .then(function (res) {
            rBusy = false;
            rSend.disabled = false;
            if (res.data && res.data.ok) {
              rTekst.value = '';
              rCnt.textContent = '0 / 300';
              rStatus.textContent = t.verzonden;
            } else if (res.status === 429 || (res.data && res.data.fout === 'druk')) {
              rStatus.textContent = t.teSnel;
            } else if (res.data && res.data.fout === 'lang') {
              rStatus.textContent = t.teLang;
            } else {
              rStatus.textContent = t.fout;
            }
          })
          .catch(function () {
            rBusy = false;
            rSend.disabled = false;
            rStatus.textContent = t.fout;
          });
      };

      rbtn.onclick = function () {
        reactieBox.hidden = !reactieBox.hidden;
        rbtn.setAttribute('aria-expanded', String(!reactieBox.hidden));
        if (!reactieBox.hidden && !rLoaded) loadPostComments();
      };
      acties.appendChild(rbtn);
    }

    var dbtn = document.createElement('button');
    dbtn.type = 'button';
    dbtn.className = 'hep-deelbtn';
    dbtn.setAttribute('aria-expanded', 'false');
    dbtn.innerHTML = '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M18 3a3 3 0 1 1-2.2 5L8.9 11.3a3 3 0 0 1 0 1.4l6.9 3.3a3 3 0 1 1-.8 1.8l-6.9-3.3a3 3 0 1 1 0-5l6.9-3.3A3 3 0 0 1 18 3z" fill="currentColor"/></svg>';
    var dtxt = document.createElement('span');
    dtxt.textContent = t.delen;
    dbtn.appendChild(dtxt);
    acties.appendChild(dbtn);

    art.appendChild(acties);

    var menu = document.createElement('div');
    menu.className = 'hep-deelmenu';
    menu.hidden = true;

    var link = postShareUrl(post.id, l);
    var shareMsg = titel + ' — ' + tekst + ' ' + link;

    var wa = document.createElement('a');
    wa.href = 'https://wa.me/?text=' + encodeURIComponent(shareMsg);
    wa.target = '_blank';
    wa.rel = 'noopener';
    wa.textContent = t.wa;
    menu.appendChild(wa);

    var tg = document.createElement('a');
    tg.href = 'https://t.me/share/url?url=' + encodeURIComponent(link) + '&text=' + encodeURIComponent(titel + ' — ' + tekst);
    tg.target = '_blank';
    tg.rel = 'noopener';
    tg.textContent = t.tg;
    menu.appendChild(tg);

    var ml = document.createElement('a');
    ml.href = 'mailto:?subject=' + encodeURIComponent(titel) + '&body=' + encodeURIComponent(shareMsg);
    ml.textContent = t.mail;
    menu.appendChild(ml);

    var cp = document.createElement('button');
    cp.type = 'button';
    cp.textContent = t.kopieer;
    cp.onclick = function () {
      var ok = function () {
        cp.textContent = t.gekopieerd;
        setTimeout(function () { cp.textContent = t.kopieer; }, 2200);
      };
      var fallback = function () {
        try {
          var ta = document.createElement('textarea');
          ta.value = link;
          ta.style.cssText = 'position:fixed;opacity:0';
          document.body.appendChild(ta);
          ta.select();
          document.execCommand('copy');
          ta.remove();
          ok();
        } catch (e) {}
      };
      if (navigator.clipboard && navigator.clipboard.writeText) {
        navigator.clipboard.writeText(link).then(ok, fallback);
      } else {
        fallback();
      }
    };
    menu.appendChild(cp);

    var imgBtn = document.createElement('button');
    imgBtn.type = 'button';
    imgBtn.textContent = t.plaatje;
    imgBtn.onclick = function () { sharePostAsImage(post, d, l, imgBtn); };
    menu.appendChild(imgBtn);

    dbtn.onclick = function () {
      menu.hidden = !menu.hidden;
      dbtn.setAttribute('aria-expanded', String(!menu.hidden));
    };

    art.appendChild(menu);
    if (reactieBox) art.appendChild(reactieBox);

    return art;
  }

  function render() {
    var root = document.getElementById('heposts');
    if (!root) return;
    injectStyle();

    var l = getLang();
    state.lang = l;
    var t = ui(l);
    var d = buildData();
    var pin = getPinnedPostId();

    if (!state.order.length) initOrder(false);

    root.textContent = '';

    var kop = document.createElement('div');
    kop.className = 'hep-kop';
    var h2 = document.createElement('h2');
    h2.textContent = t.kop;
    kop.appendChild(h2);

    var ververs = document.createElement('button');
    ververs.type = 'button';
    ververs.id = 'hep-ververs';
    ververs.className = 'hep-ververs';
    ververs.innerHTML = '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M20 12a8 8 0 1 1-2.3-5.6M20 4v5h-5" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/></svg>';
    var vspan = document.createElement('span');
    vspan.textContent = t.ververs;
    ververs.appendChild(vspan);
    ververs.onclick = function () {
      initOrder(true);
      state.shown = PAGE_SIZE;
      render();
    };
    kop.appendChild(ververs);

    var sub = document.createElement('p');
    sub.textContent = t.sub;
    kop.appendChild(sub);
    root.appendChild(kop);

    var lijst = document.createElement('div');
    lijst.className = 'hep-lijst';

    var slice = state.order.slice(0, state.shown);
    slice.forEach(function (post, idx) {
      lijst.appendChild(renderCard(post, d, l, Boolean(pin && idx === 0 && post.id === pin)));
    });
    root.appendChild(lijst);

    if (state.shown < state.order.length) {
      var meer = document.createElement('button');
      meer.type = 'button';
      meer.id = 'hep-meer';
      meer.className = 'hep-meerbtn';
      meer.textContent = t.meer;
      meer.onclick = function () {
        state.shown += PAGE_SIZE;
        render();
      };
      root.appendChild(meer);
    }

    if (state.seenObs) state.seenObs.disconnect();
    if ('IntersectionObserver' in window) {
      state.seenObs = new IntersectionObserver(function (entries) {
        entries.forEach(function (en) {
          if (en.isIntersecting && en.target.dataset.postId) {
            markSeen(en.target.dataset.postId);
          }
        });
      }, { threshold: 0.5 });
      lijst.querySelectorAll('.hep-kaart').forEach(function (el) { state.seenObs.observe(el); });
    }
    loadServerStats();
  }

  window.__renderPosts = render;

  /* Herteken wanneer taal of stad wijzigt. */
  document.addEventListener('click', function () {
    setTimeout(function () {
      if (getLang() !== state.lang) render();
    }, 120);
  }, true);

  render();
})();
