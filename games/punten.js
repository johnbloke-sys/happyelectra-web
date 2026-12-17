/* punten.js (0.254, verzoek John 17-12-2026): elk spel telt even zwaar op het scorebord.
   REF = de spelscore die een gewone speler in ongeveer 5 minuten spelen haalt (gemeten met nagespeelde rondes, 17-12-2026).
   Die score is 500 punten waard. Beter spelen geeft meer, maar nooit meer dan 1000 per spel.
   Zelfde som staat in wash/scores.php: pas altijd allebei aan. */
(function(){
  var REF = { bouw:500, groove:450, bdm:1200, runner:1300, flipper:25000 };
  function naar(spel, score){ var r = REF[spel], s = Math.max(0, Number(score) || 0); return r ? Math.round(1000 * s / (s + r)) : 0; }
  function tekst(spel, score, l){
    l = (l || new URLSearchParams(location.search).get("lang") || "nl").toLowerCase();
    return l === "nl" ? "Scorebord: " + naar(spel, score) + " pt." : "Scoreboard: " + naar(spel, score) + " pts.";
  }
  window.hePunten = { naar:naar, tekst:tekst };
})();
