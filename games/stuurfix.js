/* stuurfix.js (0.220) — woordverbeteringen uit de spellen gaan naar John.
   Zelfde weg en vorm als wordfix.js: wachtrij wash_q op de telefoon (offline veilig)
   en /wash/ontvang.php (blok taalcorrectie, rij 960). Besluit John 13-12: tweetaligen helpen ons de woorden te verbeteren. */
(function(){
  "use strict";
  function code(){
    var c = ""; try{ c = JSON.parse(localStorage.getItem("wash_visitor_code") || "null") || ""; }catch(e){}
    c = String(c || "").toUpperCase();
    if(!/^[A-Z0-9]{4,8}$/.test(c)){
      var A = "ABCDEFGHJKLMNPQRSTUVWXYZ23456789"; c = "";
      for(var i = 0; i < 4; i++) c += A.charAt(Math.floor(Math.random() * A.length));
      try{ localStorage.setItem("wash_visitor_code", JSON.stringify(c)); }catch(e){}
    }
    return c;
  }
  function q(){ try{ return JSON.parse(localStorage.getItem("wash_q") || "[]") || []; }catch(e){ return []; } }
  function post(recs){
    try{
      return fetch("/wash/ontvang.php", { method:"POST", headers:{ "Content-Type":"application/json" }, body:JSON.stringify({ sleutel:"", bron:recs[0].onderdeel, items:recs }) })
        .then(function(r){ return r.ok ? r.json() : null; })
        .then(function(j){
          if(!(j && j.ok)) return false;
          var ids = recs.map(function(r){ return r.id; }), l = q();
          l.forEach(function(x){ if(x.rec && ids.indexOf(x.rec.id) >= 0) x.hetzner = true; });
          try{ localStorage.setItem("wash_q", JSON.stringify(l)); }catch(e){}
          return true;
        }).catch(function(){ return false; });
    }catch(e){ return Promise.resolve(false); }
  }
  /* plek: naam van het spel; o: {taal, item, was, beter, en} */
  window.heStuurWoordFix = function(plek, o){
    o = o || {};
    var now = new Date().toISOString(), c = code(), lg = String(o.taal || "-").slice(0, 12);
    var rec = {
      id: "WF-" + c + "-" + lg + "-" + String(Date.now()).slice(-6),
      versie: "wash-v2", blok: "taalcorrectie", rol: "bezoeker",
      onderdeel: String(plek || "spel") + "-woordcorrectie",
      code: c, taal: lg, start: now, einde: now, status: "nieuw",
      antwoorden: [{ rij: 960, nr: 0, tijd: now,
        antwoord: "PLEK:" + plek + " | TAAL:" + lg + " | ITEM:" + (o.item || "-") + " | EN:" + (o.en || "-") + " | WAS:" + (o.was || "-") + " | BETER:" + (o.beter || "-") }]
    };
    var l = q(); l.push({ rec: rec, synced: false });
    try{ localStorage.setItem("wash_q", JSON.stringify(l)); }catch(e){}
    if(navigator.onLine) return post([rec]);
    return Promise.resolve(false);
  };
  /* wat nog op internet wachtte, gaat vanzelf mee zodra er weer verbinding is */
  function flush(){
    if(!navigator.onLine) return;
    var open = q().filter(function(x){ return x && x.rec && x.rec.blok === "taalcorrectie" && !x.hetzner && !x.synced; }).map(function(x){ return x.rec; }).slice(0, 10);
    if(open.length) post(open);
  }
  window.addEventListener("online", flush);
  setTimeout(flush, 2500);
})();
