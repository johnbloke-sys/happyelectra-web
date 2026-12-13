/* wordfix.js (0.175) — Subtiele woordcorrectie voor Startpagina en Solar Beat (alle 7 talen).
   Deelt dezelfde lokale verbeteringen (he_word_fixes_<taal>) als het Try-out Festival
   en stuurt voorstellen naar John via /wash/ontvang.php (blok: taalcorrectie). */
(function(){
  "use strict";
  if(window.__heWordFixLoaded) return;
  window.__heWordFixLoaded = true;

  var isGroove = /\/groove(\/|$)/i.test(location.pathname || "");
  var PLEK = isGroove ? "solarbeat" : "startpagina";
  var BRON = isGroove ? "solarbeat-woordcorrectie" : "startpagina-woordcorrectie";

  var UI = {
    nl:{ btn:"✎ Woord verbeteren", title:"Help ons de taal kloppend te maken!", close:"Sluiten",
      expl:"Zie je een Engels woord dat fout vertaald is in jouw taal (zoals Susu, Swahili of Twi)? Tik op het woord en typ het betere woord. John bekijkt jouw voorstel en daarna passen we dat woord op de hele website aan!",
      words:"Belangrijke woorden toetsen", free:"Of typ een ander fout woord",
      phOld:"Engels of fout woord dat je zag", phNew:"Jouw betere woord in jouw taal",
      send:"Verstuur naar John", ok:"✓ Goed", fix:"✎ Verbeter",
      sent:"Dank je wel! Jouw voorstel is naar John gestuurd en nu al zichtbaar op dit scherm. Na zijn akkoord passen we dit woord aan op de hele website.",
      saved:"Bewaard op deze telefoon — gaat vanzelf naar John zodra er internet is. Jouw verbetering is nu al zichtbaar hier!" },
    en:{ btn:"✎ Fix a word", title:"Help us get your language right!", close:"Close",
      expl:"Do you see an English word translated wrongly into your language (like Susu, Swahili or Twi)? Tap the word and type the better word. John reviews your suggestion and we apply it across the whole website!",
      words:"Check key words", free:"Or type another wrong word",
      phOld:"English or wrong word you saw", phNew:"Your better word in your language",
      send:"Send to John", ok:"✓ Good", fix:"✎ Fix",
      sent:"Thank you! Your suggestion was sent to John and is already live on this screen. Once approved, we update it across the whole website.",
      saved:"Saved on this phone — it will go to John automatically once online. Your fix is already visible here!" },
    fr:{ btn:"✎ Corriger un mot", title:"Aidez-nous à améliorer la traduction !", close:"Fermer",
      expl:"Vous voyez un mot anglais mal traduit dans votre langue ? Touchez le mot et écrivez le meilleur mot. John examine votre proposition et nous l’appliquons ensuite sur tout le site !",
      words:"Vérifier les mots clés", free:"Ou écrivez un autre mot à corriger",
      phOld:"Mot anglais ou mot incorrect vu", phNew:"Votre meilleur mot dans votre langue",
      send:"Envoyer à John", ok:"✓ Bien", fix:"✎ Corriger",
      sent:"Merci ! Votre proposition a été envoyée à John et est déjà visible ici. Après son accord, nous mettrons ce mot à jour sur tout le site.",
      saved:"Enregistré sur ce téléphone — partira vers John dès le retour d’internet. Votre correction est déjà visible ici !" },
    es:{ btn:"✎ Corregir palabra", title:"¡Ayúdanos a mejorar la traducción!", close:"Cerrar",
      expl:"¿Ves una palabra inglesa mal traducida a tu idioma? Toca la palabra y escribe la palabra mejor. John revisa tu propuesta y luego la aplicamos en toda la web.",
      words:"Revisar palabras clave", free:"O escribe otra palabra incorrecta",
      phOld:"Palabra inglesa o incorrecta que viste", phNew:"Tu palabra mejor en tu idioma",
      send:"Enviar a John", ok:"✓ Bien", fix:"✎ Corregir",
      sent:"¡Gracias! Tu propuesta se envió a John y ya se ve aquí. Tras su visto bueno, actualizaremos esta palabra en toda la web.",
      saved:"Guardado en este teléfono — se enviará a John en cuanto haya internet. ¡Tu corrección ya se ve aquí!" },
    sw:{ btn:"✎ Rekebisha neno", title:"Tusaidie kufanya lugha yako iwe sahihi!", close:"Funga",
      expl:"Je, unaona neno la Kiingereza lililotafsiriwa vibaya kwa Kiswahili? Gusa neno na andika neno bora. John atakagua pendekezo lako kisha tutalibadilisha kwenye tovuti nzima!",
      words:"Kagua maneno muhimu", free:"Au andika neno lingine lisilo sahihi",
      phOld:"Neno la Kiingereza au lisilo sahihi uliloona", phNew:"Neno lako bora kwa Kiswahili",
      send:"Tuma kwa John", ok:"✓ Sawa", fix:"✎ Rekebisha",
      sent:"Asante! Pendekezo lako limetumwa kwa John na tayari linaonekana hapa. Baada ya kibali chake tutalibadilisha kwenye tovuti nzima.",
      saved:"Imehifadhiwa kwenye simu hii — itatumwa kwa John mtandao ukirudi. Marekebisho yako tayari yanaonekana hapa!" },
    tw:{ btn:"✎ Siesie asɛmfua", title:"Boa yɛn ma Twi no nyɛ pɛ!", close:"To mu",
      expl:"Wohunu sɛ wɔakyerɛ Borɔfo asɛmfua bi ase bɔne wɔ Twi mu? Mia asɛmfua no so na kyerɛw deɛ ɛyɛ. John bɛhwɛ wo nsiesie no na yɛbɛsesa no wɔ wɛbsaet no nyinaa so!",
      words:"Hwɛ nsɛmfua a ɛho hia", free:"Anaa kyerɛw asɛmfua foforo a ɛnyɛ pɛ",
      phOld:"Borɔfo anaa asɛmfua bɔne a wohunui", phNew:"W’asɛmfua a ɛyɛ wɔ Twi mu",
      send:"Fa kɔma John", ok:"✓ Ɛyɛ", fix:"✎ Siesie",
      sent:"Medaase! Wɔde wo nsiesie no akɔma John na ɛda adi wɔ ha dada. Sɛ ɔpene so a yɛbɛsesa no wɔ wɛbsaet no nyinaa so.",
      saved:"Wɔasie wɔ telefon yi so — ɛbɛkɔ John hɔ sɛ intanɛt ba a. Wo nsiesie no da adi wɔ ha dada!" },
    su:{ btn:"✎ Xui rasɔɔsɛ", title:"Won mali Susu xui maliga xa tinxin!", close:"Radata",
      expl:"Xa i a toma Angilɛ xui nde maligaxi fɔɔrɔ Susu xui kui, xui makɔrɛ, i xui fanyi sɛbɛ. John i xa rasɔɔsɛfe matoma, xanbi ra won a sama sɛbɛli birin ma!",
      words:"Xui naxee nafan mato", free:"Xa na mu xui gbɛtɛ naxan mu tinxin sɛbɛ",
      phOld:"Angilɛ xui xa na mu xui fɔɔrɔ i toxi", phNew:"I xa xui fanyi Susu xui kui",
      send:"A xɛɛ John ma", ok:"✓ Fanyi", fix:"✎ Rasɔɔsɛ",
      sent:"Barika! I xa rasɔɔsɛfe xɛɛxi John ma, a toma be tɔɔtɛ. A xa tinxin xanbi ra, won yi xui masarama sɛbɛli birin ma.",
      saved:"A ramaraxi yi telefɔni ma — a xɛɛma John ma xa internɛti fa. I xa rasɔɔsɛfe toma be tɔɔtɛ!" }
  };

  var WORDS = [
    { id:"sunspin",  en:"solar washing machine", nl:"zonne-wasmachine", fr:"machine à laver solaire", es:"lavadora solar", sw:"mashine ya kufulia ya jua", tw:"owia ntoma-horo afiri", su:"soge dugi maxa masini" },
    { id:"press",    en:"Wet Clothes Press", nl:"Natte Kleding Pers", fr:"Presse à linge humide", es:"Prensa de ropa mojada", sw:"Kifaa cha Kukamua Nguo", tw:"Ntoma-Mia", su:"Dugi-Mɔtɔ" },
    { id:"compound", en:"compound", nl:"binnenplaats / erf", fr:"concession", es:"patio", sw:"boma", tw:"fie adiwo", su:"tandɛ" },
    { id:"tub",      en:"wash tub", nl:"teil", fr:"bassine", es:"barreño", sw:"beseni", tw:"pɔn", su:"bɔli" },
    { id:"washer",   en:"washerwoman", nl:"wasvrouw", fr:"lavandière", es:"lavandera", sw:"mfua nguo", tw:"ntoma-horoni", su:"dugi maxayi" },
    { id:"rent",     en:"machine rent", nl:"machinehuur", fr:"location de la machine", es:"alquiler de la máquina", sw:"kodi ya mashine", tw:"afiri ho ka", su:"masini sara" },
    { id:"fixedfee", en:"fixed fee", nl:"vaste vergoeding", fr:"indemnité fixe", es:"compensación fija", sw:"posho ya kudumu", tw:"akatua a ɛnsesa", su:"sara tɔɔrɔ" },
    { id:"growth",   en:"growth pot", nl:"groeipot", fr:"cagnotte de croissance", es:"fondo de crecimiento", sw:"mfuko wa kukua", tw:"nkɔsoɔ foto", su:"xɛɛrɛ kɔɔbiri" },
    { id:"maint",    en:"maintenance pot", nl:"onderhoudspot", fr:"cagnotte d’entretien", es:"fondo de mantenimiento", sw:"mfuko wa matengenezo", tw:"nsiesie foto", su:"rasɔɔsɛfe kɔɔbiri" },
    { id:"mama",     en:"Mama and daughter", nl:"Mama en dochter", fr:"Mama et sa fille", es:"Mama y su hija", sw:"Mama na binti", tw:"Mama ne ne babaa", su:"Mama nun a xa di ginɛ" },
    { id:"water",    en:"water", nl:"water", fr:"eau", es:"agua", sw:"maji", tw:"nsuo", su:"ye" },
    { id:"soap",     en:"soap", nl:"zeep", fr:"savon", es:"jabón", sw:"sabuni", tw:"samina", su:"safunɛ" },
    { id:"sun",      en:"sun", nl:"zon", fr:"soleil", es:"sol", sw:"jua", tw:"owia", su:"soge" },
    { id:"rain",     en:"rain", nl:"regen", fr:"pluie", es:"lluvia", sw:"mvua", tw:"osuo", su:"tule" },
    { id:"other",    en:"Other, namely …", nl:"Anders, namelijk …", fr:"Autre, à savoir …", es:"Otro, a saber …", sw:"Nyingine, yaani …", tw:"Foforɔ, ɛne …", su:"Gbɛtɛ, na nan a ra …" },
    { id:"estimate", en:"first estimate", nl:"eerste schatting", fr:"première estimation", es:"primera estimación", sw:"makadirio ya kwanza", tw:"nsusuiɛ a edi kan", su:"fɔlɔ miriyi" }
  ];

  function curLang(){
    try{ if(typeof window.curUILang === "function") return window.curUILang(); }catch(e){}
    try{
      var sel = document.getElementById("lang-select") || document.querySelector("select[id*='lang']");
      if(sel && sel.value && UI[sel.value]) return sel.value;
    }catch(e){}
    try{
      var dl = (document.documentElement.lang || "").slice(0, 2).toLowerCase();
      if(UI[dl]) return dl;
    }catch(e){}
    return "en";
  }
  function esc(s){ return String(s || "").replace(/&/g,"&amp;").replace(/</g,"&lt;").replace(/>/g,"&gt;").replace(/"/g,"&quot;"); }
  function loadFixes(lg){ try{ return JSON.parse(localStorage.getItem("he_word_fixes_" + lg) || "{}") || {}; }catch(e){ return {}; } }
  function saveFixes(lg, o){ try{ localStorage.setItem("he_word_fixes_" + lg, JSON.stringify(o)); }catch(e){} }
  function getCode(){
    var c = ""; try{ c = JSON.parse(localStorage.getItem("wash_visitor_code") || "null") || ""; }catch(e){}
    c = String(c || "").toUpperCase();
    if(!/^[A-Z0-9]{4,8}$/.test(c)){ var A = "ABCDEFGHJKLMNPQRSTUVWXYZ23456789"; c = ""; for(var i = 0; i < 4; i++) c += A.charAt(Math.floor(Math.random() * A.length)); try{ localStorage.setItem("wash_visitor_code", JSON.stringify(c)); }catch(e){} }
    return c;
  }

  function applyFixesToDOM(lg){
    var fixes = loadFixes(lg), keys = Object.keys(fixes);
    if(!keys.length || !document.body) return;
    var w = document.createTreeWalker(document.body, NodeFilter.SHOW_TEXT);
    var n;
    while((n = w.nextNode())){
      var p = n.parentNode;
      if(!p || /^(SCRIPT|STYLE|TEXTAREA|INPUT)$/.test(p.tagName)) continue;
      if(p.closest && p.closest("#he-wf-modal")) continue;
      var v = n.nodeValue, o = v;
      for(var i = 0; i < keys.length; i++){
        var k = keys[i], nv = fixes[k];
        if(!k || !nv || k === nv) continue;
        try{ o = o.replace(new RegExp(k.replace(/[.*+?^${}()|[\]\\]/g, "\\$&"), "gi"), nv); }catch(e){}
      }
      if(o !== v) n.nodeValue = o;
    }
  }

  function sendFix(enWord, oldWord, newWord){
    var lg = curLang(), T = UI[lg] || UI.en;
    var fixes = loadFixes(lg);
    if(oldWord && newWord){ fixes[oldWord] = newWord; saveFixes(lg, fixes); }
    applyFixesToDOM(lg);
    var now = new Date().toISOString(), c = getCode();
    var rec = {
      id: "WF-" + c + "-" + lg + "-" + String(Date.now()).slice(-6),
      versie: "wash-v2",
      blok: "taalcorrectie",
      rol: "bezoeker",
      onderdeel: BRON,
      code: c,
      taal: lg,
      start: now,
      einde: now,
      status: "nieuw",
      antwoorden: [{ rij: 960, antwoord: "PLEK:" + PLEK + " | TAAL:" + lg + " | EN:" + (enWord || "-") + " | WAS:" + (oldWord || "-") + " | BETER:" + newWord, nr: 0, tijd: now }]
    };
    try{
      var q = JSON.parse(localStorage.getItem("wash_q") || "[]") || [];
      q.push({ rec:rec, synced:false });
      localStorage.setItem("wash_q", JSON.stringify(q));
    }catch(e){}
    window.__lastWordFix = rec;
    var st = document.getElementById("he-wf-status");
    if(st){ st.hidden = false; st.textContent = T.saved; }
    if(navigator.onLine){
      try{
        fetch("/wash/ontvang.php", { method:"POST", headers:{ "Content-Type":"application/json" }, body:JSON.stringify({ sleutel:"", bron:BRON, items:[rec] }) })
          .then(function(r){ return r.ok ? r.json() : null; })
          .then(function(j){
            if(j && j.ok){
              try{ var q2 = JSON.parse(localStorage.getItem("wash_q") || "[]") || []; q2.forEach(function(x){ if(x.rec && x.rec.id === rec.id) x.hetzner = true; }); localStorage.setItem("wash_q", JSON.stringify(q2)); }catch(e){}
              if(st){ st.hidden = false; st.textContent = T.sent; }
            }
          }).catch(function(){});
      }catch(e){}
    }
  }

  function injectStyle(){
    if(document.getElementById("he-wf-css")) return;
    var s = document.createElement("style"); s.id = "he-wf-css";
    s.textContent =
      "#he-wf-fab{position:fixed;right:10px;bottom:10px;z-index:9990;min-height:44px;min-width:44px;padding:6px 12px;border-radius:999px;font:500 13.5px/1.2 system-ui,-apple-system,sans-serif;cursor:pointer;display:inline-flex;align-items:center;justify-content:center;gap:5px;max-width:calc(100vw - 20px);transition:opacity .15s,transform .1s;opacity:.84}"
      + (isGroove
        ? "#he-wf-fab{background:rgba(17,21,38,.86);color:#94a3b8;border:1px solid #263052;box-shadow:0 2px 10px rgba(0,0,0,.35)}#he-wf-fab:hover,#he-wf-fab:focus-visible{opacity:1;color:#00f3ff;border-color:#00f3ff}"
        : "#he-wf-fab{background:rgba(255,255,255,.92);color:#4c566a;border:1px solid #d5d0c3;box-shadow:0 2px 10px rgba(29,36,51,.12)}#he-wf-fab:hover,#he-wf-fab:focus-visible{opacity:1;color:#2a3a8f;border-color:#2a3a8f}")
      + "#he-wf-modal{position:fixed;inset:0;z-index:99998;background:rgba(15,23,42,.62);display:flex;align-items:flex-start;justify-content:center;padding:10px;overflow-y:auto;-webkit-overflow-scrolling:touch}"
      + "#he-wf-modal[hidden]{display:none!important}"
      + ".hwf-card{width:100%;max-width:540px;background:#fff;color:#1d2433;border:2px solid #2a3a8f;border-radius:18px;padding:14px;margin:10px 0 24px;font:15px/1.45 system-ui,-apple-system,sans-serif;box-shadow:0 10px 32px rgba(0,0,0,.28)}"
      + ".hwf-head{display:flex;align-items:center;justify-content:space-between;gap:8px;margin-bottom:8px}.hwf-head h2{margin:0;font-size:17px;color:#2a3a8f}"
      + ".hwf-btn{min-height:44px;min-width:44px;padding:6px 12px;border-radius:10px;border:1.5px solid #d5d0c3;background:#fff;color:#1d2433;font:600 14px/1.2 inherit;cursor:pointer}"
      + ".hwf-btn.pri{background:#2a3a8f;border-color:#2a3a8f;color:#fff}.hwf-btn[aria-pressed='true']{background:#1b8f6a;border-color:#1b8f6a;color:#fff}"
      + ".hwf-expl{margin:0 0 10px;padding:10px 12px;background:#eef0fb;border-left:4px solid #2a3a8f;border-radius:10px;font-size:14px}"
      + ".hwf-en{font-size:12.5px;color:#4c566a;display:block}.hwf-tr{font-size:15px;font-weight:700}"
      + ".hwf-list{display:flex;flex-direction:column;gap:8px;max-height:40vh;overflow-y:auto;margin:6px 0 10px}"
      + ".hwf-row{border:1px solid #d5d0c3;border-radius:12px;padding:8px 10px;background:#faf8f3}"
      + ".hwf-top{display:flex;align-items:center;justify-content:space-between;gap:8px;flex-wrap:wrap}.hwf-acts{display:flex;gap:6px}"
      + ".hwf-ed{display:flex;gap:6px;margin-top:8px;flex-wrap:wrap}.hwf-ed input,.hwf-free input{flex:1 1 160px;min-height:44px;padding:8px 10px;border:1.5px solid #c8c2b4;border-radius:10px;font:15px inherit;color:#1d2433;background:#fff}"
      + ".hwf-free{display:flex;flex-direction:column;gap:8px;padding:10px;background:#f5f2ea;border-radius:12px}"
      + "#he-wf-status{margin:10px 0 0;padding:10px 12px;border-radius:10px;background:#e8f6ec;color:#14532d;font-size:14px;font-weight:600}#he-wf-status[hidden]{display:none!important}";
    document.head.appendChild(s);
  }

  var okMap = {};
  /* 0.220: ook bruikbaar vanuit Solar Beat (controle direct na een opgelost woord) */
  window.heWordFixSend = function(enWord, oldWord, newWord){ sendFix(enWord, oldWord, newWord); };

  function renderModal(){
    var lg = curLang(), T = UI[lg] || UI.en, fixes = loadFixes(lg);
    var m = document.getElementById("he-wf-modal"); if(!m) return;
    var showEnBridge = (lg === "su" || lg === "sw" || lg === "tw");
    m.innerHTML = '<div class="hwf-card">'
      + '<div class="hwf-head"><h2>' + esc(T.title) + '</h2><button type="button" class="hwf-btn" id="he-wf-close">' + esc(T.close) + '</button></div>'
      + '<div class="hwf-expl">' + esc(T.expl) + (showEnBridge ? '<div class="hwf-en" style="margin-top:4px">' + esc(UI.en.expl) + '</div>' : '') + '</div>'
      + '<b>' + esc(T.words) + '</b>'
      + '<div class="hwf-list">' + WORDS.map(function(w, i){
          var tr = w[lg] || w.en, shown = fixes[tr] || tr, isOk = !!okMap[lg + ":" + w.id];
          return '<div class="hwf-row"><div class="hwf-top"><div><span class="hwf-en">EN: ' + esc(w.en) + '</span><span class="hwf-tr">' + esc(shown) + '</span></div>'
            + '<div class="hwf-acts"><button type="button" class="hwf-btn hwf-ok" data-id="' + w.id + '" aria-pressed="' + isOk + '">' + esc(T.ok) + '</button>'
            + '<button type="button" class="hwf-btn hwf-fx" data-i="' + i + '">' + esc(T.fix) + '</button></div></div>'
            + '<div class="hwf-ed" id="hwfe-' + i + '" hidden><input type="text" id="hwfi-' + i + '" maxlength="120" value="' + esc(shown) + '" placeholder="' + esc(T.phNew) + '">'
            + '<button type="button" class="hwf-btn pri hwf-sv" data-i="' + i + '">' + esc(T.send) + '</button></div></div>';
        }).join("") + '</div>'
      + '<b>' + esc(T.free) + '</b>'
      + '<div class="hwf-free"><input type="text" id="hwf-old" maxlength="120" placeholder="' + esc(T.phOld) + '">'
      + '<input type="text" id="hwf-new" maxlength="120" placeholder="' + esc(T.phNew) + '">'
      + '<button type="button" class="hwf-btn pri" id="hwf-send">' + esc(T.send) + '</button></div>'
      + '<p id="he-wf-status" hidden role="status"></p></div>';
    document.getElementById("he-wf-close").onclick = function(){ m.hidden = true; };
    m.querySelectorAll(".hwf-ok").forEach(function(b){ b.onclick = function(){ var id = b.getAttribute("data-id"); okMap[lg + ":" + id] = !okMap[lg + ":" + id]; renderModal(); }; });
    m.querySelectorAll(".hwf-fx").forEach(function(b){ b.onclick = function(){ var i = b.getAttribute("data-i"), ed = document.getElementById("hwfe-" + i), inp = document.getElementById("hwfi-" + i); if(ed){ ed.hidden = !ed.hidden; if(!ed.hidden && inp) try{ inp.focus(); inp.select(); }catch(e){} } }; });
    m.querySelectorAll(".hwf-sv").forEach(function(b){ b.onclick = function(){ var i = +b.getAttribute("data-i"), w = WORDS[i], inp = document.getElementById("hwfi-" + i), nv = inp ? inp.value.trim() : ""; if(!nv){ if(inp) inp.focus(); return; } sendFix(w.en, w[lg] || w.en, nv); }; });
    document.getElementById("hwf-send").onclick = function(){ var o = document.getElementById("hwf-old").value.trim(), n = document.getElementById("hwf-new").value.trim(); if(!n){ document.getElementById("hwf-new").focus(); return; } sendFix(o, o, n); document.getElementById("hwf-old").value = ""; document.getElementById("hwf-new").value = ""; };
  }

  function syncFab(){
    var fab = document.getElementById("he-wf-fab"); if(!fab) return;
    var lg = curLang(), T = UI[lg] || UI.en;
    var isTarget = (lg === "su" || lg === "sw" || lg === "tw");
    /* 0.230 (John 13-12): de knop alleen tonen bij Susu, Twi en Swahili; in de andere talen helemaal niet */
    if(isTarget) fab.style.removeProperty("display"); else { fab.style.setProperty("display","none","important"); var m0 = document.getElementById("he-wf-modal"); if(m0) m0.hidden = true; }
    fab.textContent = isTarget ? T.btn : "✎";
    fab.setAttribute("aria-label", T.btn);
    fab.setAttribute("title", T.btn);
  }

  function mount(){
    injectStyle();
    if(!document.getElementById("he-wf-fab")){
      var fab = document.createElement("button");
      fab.id = "he-wf-fab"; fab.type = "button";
      fab.onclick = function(){
        var m = document.getElementById("he-wf-modal");
        renderModal();
        m.hidden = false;
      };
      document.body.appendChild(fab);
    }
    if(!document.getElementById("he-wf-modal")){
      var ov = document.createElement("div");
      ov.id = "he-wf-modal"; ov.hidden = true; ov.setAttribute("role", "dialog"); ov.setAttribute("aria-modal", "true");
      ov.onclick = function(e){ if(e.target === ov) ov.hidden = true; };
      document.body.appendChild(ov);
    }
    syncFab();
    applyFixesToDOM(curLang());
    document.addEventListener("click", function(e){ if(e.target && e.target.closest && e.target.closest(".seg.lang,[id^=lang-]")) setTimeout(function(){ syncFab(); applyFixesToDOM(curLang()); }, 350); }, true);
    setInterval(syncFab, 1500);
    document.addEventListener("change", function(e){ if(e.target && /lang/i.test(e.target.id || "")) setTimeout(function(){ syncFab(); applyFixesToDOM(curLang()); }, 150); }, true);
  }

  if(document.readyState === "loading") document.addEventListener("DOMContentLoaded", mount);
  else mount();
})();
