/* wassom.js (0.180, besluit John 12-12): de ENIGE rekensom voor één week wassen op één binnenplaats met één wasmachine.
   Het festival (wat-als/index.html) en Alle details! (index.html) rekenen allebei hiermee.
   De getallen komen uit rekenhart.js (tabblad 'Rekenhart (leidend)'); de getallen hieronder zijn alleen de reserve als dat bestand niet laadt.
   Niet met de hand getallen veranderen: verander ze in de sheet en bouw rekenhart.js opnieuw (tabblad 'Rekenhart bouwen (voor elke AI)'). */
(function(){
  var H = window.HE_REKENHART || {}, W = H.wassen || {}, A = H.algemeen || {};
  function b(o, k, d){ var x = o[k]; return (x && typeof x.basis === "number" && isFinite(x.basis)) ? x.basis : d; }
  var C = {};
  C.K = (window.HE_STEDEN && window.HE_STEDEN.lijst.kumasi.koers > 0) ? window.HE_STEDEN.lijst.kumasi.koers : b(A, "koers", (H.koers > 0 ? H.koers : 13));          /* GH₵ per euro (A1) */
  C.SAMEN_T = b(W, "samen_t", 0.80);                          /* regel 3 */
  C.POT_T = b(W, "pot_t", 0.45);                              /* regel 4 */
  C.ERF = b(W, "erf", C.SAMEN_T + C.POT_T);                   /* regel 5 */
  C.DATA = b(W, "data", 8);                                   /* regel 12 */
  C.ONDERH = b(W, "onderh", 241); C.VERV = b(W, "verv", 1144); C.KEUR = b(W, "keur", 150); C.VERVOER = b(W, "vervoer", 120); C.VERZ = b(W, "verz", 300);
  C.ZEEP_STD = b(W, "zeep", 2.80); C.WATER_STD = b(W, "water", 1.70);
  C.WD = b(A, "werkdagen", 3);                                /* A3 */
  C.HV_TEIL = b(A, "huisvrouwen_teilen", 6.4);                /* A4 */
  C.CAP_MIN = b(A, "zon_min", 330);                           /* A5 */
  C.WATER_GIRO = b(A, "water_giro", 2 / 3);                   /* A6 */
  C.RESERVE_WK = (C.ONDERH + C.VERV + C.KEUR + C.VERVOER + C.VERZ) / 52;
  function clamp(v, lo, hi){ return Math.max(lo, Math.min(hi, v)); }

  /* i: klant, bet (klanten van de 10 die betalen), teil, vrouw, dagen, hand, huur, huurR, vast, water, zeep, mins;
     optioneel: hv (teilen van de huisvrouwen op de zevende dag), reserve (per week), inleg (per week, op pauze = 0) */
  function week(i, stil){
    var ERF = C.ERF, WD = C.WD, K = C.K;
    var RESERVE_WK = (i.reserve != null && isFinite(i.reserve)) ? i.reserve : C.RESERVE_WK;
    var INLEG_WK = (i.inleg != null && isFinite(i.inleg)) ? i.inleg : 0;
    var HV = (i.hv != null && isFinite(i.hv)) ? i.hv : C.HV_TEIL;
    var klant = i.klant, bet = clamp(i.bet, 0, 10), teil = Math.max(0, i.teil);
    var n = Math.max(1, Math.round(i.vrouw)), dagen = clamp(Math.round(i.dagen == null ? 7 : i.dagen), 1, 7);
    var hand = Math.max(0, i.hand), huur = i.huur, huurR = i.huurR, vast = Math.max(0, i.vast);
    var water = Math.max(0, i.water), zeep = Math.max(0, i.zeep), mins = clamp(i.mins == null ? 40 : i.mins, 10, 120);
    var klantZeep = zeep <= 1e-9;                     /* zeep 0 = de klant brengt zelf zeep; dan zakt de klantprijs */
    var kEff = klant - (klantZeep ? C.ZEEP_STD : 0);
    var waterM = water * C.WATER_GIRO;
    var capDay = C.CAP_MIN / mins;
    var tM = Math.min(teil, capDay), capHit = teil > capDay + 1e-9;
    var dW = Math.min(dagen, 6), sunday = dagen >= 7 ? 1 : 0;
    var mdPer = Math.min(WD, dW / n), hdPer = WD - mdPer;
    var idle = Math.max(0, dW - n * WD);
    var regen = dagen <= 4;
    var huurRE = Math.min(huurR, huur);              /* regenhuur nooit hoger dan de gewone huur */
    var huurE = Math.max(ERF, regen ? huurRE : huur);/* nooit minder dan het deel dat op de binnenplaats blijft */
    var pay = bet / 10;
    var R = { isYear:false, stil:!!stil, klant:klant, kEff:kEff, klantZeep:klantZeep, bet:bet, pay:pay, teil:teil, tM:tM, capDay:capDay, capHit:capHit,
      vrouwen:n, dagen:dagen, dW:dW, sunday:sunday, mdPer:mdPer, hdPer:hdPer, idle:idle, hand:hand, huur:huur, huurR:huurR, huurE:huurE,
      regenClip: huurR > huur + 1e-9, huurLaag: huur < ERF - 1e-9, regen:regen, vast:vast, water:water, waterM:waterM, zeep:zeep, mins:mins,
      data:C.DATA, reserve:RESERVE_WK, inleg:INLEG_WK, weeks:1 };
    if(stil){
      R.T = 0; R.Tw = 0; R.Ts = 0; R.P = 0; R.machDay = 0; R.handDay = 0; R.vrouwHand = 0; R.vrouwMach = 0; R.ex = 0;
      R.zwaarMinder = 0; R.machTeilen = 0; R.samenT = 0; R.potT = 0; R.afdr = 0;
      R.samen = vast; R.afst = vast; R.gp = -vast - C.DATA - vast - RESERVE_WK;
    } else {
      R.machDay = tM * (pay * (kEff - huurE) - zeep - waterM);
      R.handDay = hand * (pay * kEff - zeep - water);
      R.vrouwHand = WD * R.handDay;
      R.vrouwMach = mdPer * R.machDay + hdPer * R.handDay;
      R.ex = R.vrouwMach - R.vrouwHand;
      R.zwaarMinder = mdPer * hand;                    /* teilen per week die ze niet meer met de hand schrobt */
      R.machTeilen = mdPer * tM;
      R.Tw = n * mdPer * tM; R.Ts = sunday * Math.min(HV, capDay); R.T = R.Tw + R.Ts; R.P = R.T * pay;
      R.samenT = C.SAMEN_T * R.P; R.potT = C.POT_T * R.P; R.afdr = (huurE - ERF) * R.P;
      R.samen = vast + R.samenT; R.afst = R.samen;    /* werk op afstand = altijd gelijk aan Mama en dochter samen (regel 7 is berekend) */
      R.gp = R.afdr - vast - C.DATA - R.afst - RESERVE_WK;
    }
    R.marginMach = kEff - huurE - zeep - waterM;
    R.over = R.gp - INLEG_WK;
    R.pot = R.potT + RESERVE_WK;
    R.teilWk = R.T;
    R.vrouwExEur = R.ex / K; R.erfEur = R.samen / K; R.afstEur = R.afst / K; R.gpEur = R.gp / K;
    R.capInfo = capHit ? { m:Math.round(mins), c:Math.floor(capDay * 10) / 10 } : null;
    return R;
  }
  window.HE_WASSOM = { C:C, week:week };
})();
