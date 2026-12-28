/* STADSBESTAND (0.397, John 26-12-2026): alles per stad op één plek. Bron: 3 (3), tabblad 01.23 en 03.24.
   Een koers, prijs of vergoeding wijzigen? Doe het HIER, nergens anders. De hoofdpagina, workshops, eten verkopen en Wat als lezen dit bestand.
   Bedragen in eigen geld. Dit bestand is openbaar: geen namen van mensen, adressen of sleutels.
     naam, land, munt, koers (eigen geld per euro), geld (mobiel geld), kort (kort op een taakkaart), tz (tijdzone), uitval (woord voor stroomuitval)
     uur     minimum = wettelijk minimum per uur (0 = bestaat niet) · helper = bouwhulp · vraag = enquêteur en Host. Vakwerk = 2 x helper. motor = monteur (mag weg, dan telt vakwerk). Niemand krijgt minder dan het minimum
     data    telefoondata [kleine taak, grote taak] · vervoer = markt heen en terug · rond = vergoeding naar boven afronden op
     prijs   zak = zak houtskool · gas = 1 kilo · stroom = 1 kWh, gewone schijf (aannames)
     vak     dagbedrag van een vakman bij Meebouwen · ws = [omrekening, afronden] bij workshops · fac, doos, stuk, txt = kleine rekenwaarden bij de taken
     erven   aantal gekozen binnenplaatsen. Bij 3 gaan de andere taken in die stad open */
(function(w){
var S={
 kumasi:{naam:'Kumasi',land:{nl:'Ghana',en:'Ghana',fr:'Ghana',es:'Ghana',tw:'Ghana'},munt:'GH₵',koers:13,geld:'MTN MoMo',kort:'MoMo',tz:'Africa/Accra',uitval:{nl:'dumsor (stroomuitval)',en:'dumsor (power cuts)'},
  uur:{minimum:2.72,helper:10,vraag:14,motor:18.75},data:[5,10],vervoer:16,rond:1,prijs:{stroom:2.142},vak:130,ws:[1,1],fac:1,doos:250,stuk:3,txt:12,markt:'Suame/Adum',markt1:'Suame',vv:'trotro',erven:0},
 kitale:{naam:'Kitale',land:{nl:'Kenia',en:'Kenya',fr:'Kenya',es:'Kenia',tw:'Kenya'},munt:'KSh',koers:139.3,geld:'M-Pesa',tz:'Africa/Nairobi',uitval:{nl:'stroomuitval (blackouts)',en:'power cuts (blackouts)'},
  uur:{minimum:147.45,helper:80,vraag:112},data:[50,100],vervoer:200,rond:10,prijs:{zak:1200,gas:1570/6,stroom:27.65},vak:1200,ws:[14.745,10],fac:8,doos:2800,stuk:28,txt:150,markt:'Kitale Municipal Market',vv:'boda boda/matatu',erven:0},
 conakry:{naam:'Conakry',land:{nl:'Guinee',en:'Guinea',fr:'Guinée',es:'Guinea',tw:'Guinea'},munt:'GNF',koers:9738,geld:'Orange Money',tz:'Africa/Conakry',uitval:{nl:'délestage (stroomuitval)',en:'délestage (power cuts)'},
  uur:{minimum:3173,helper:9375,vraag:10220},data:[5000,10000],vervoer:20000,rond:1000,prijs:{zak:77500,gas:125000/12.5,stroom:255},vak:4*23833.33,ws:[937.5,1000],fac:730,doos:190000,stuk:1900,txt:11000,markt:'Marché Madina',vv:'taxi',erven:0},
 dakar:{naam:'Dakar',land:{nl:'Senegal',en:'Senegal',fr:'Sénégal',es:'Senegal',tw:'Senegal'},munt:'FCFA',koers:656,geld:'Wave / Orange Money',tz:'Africa/Dakar',uitval:{nl:'stroomuitval (coupures)',en:'power cuts (coupures)'},
  uur:{minimum:371,helper:433.3,vraag:900},data:[300,600],vervoer:1000,rond:100,prijs:{zak:4000,gas:4285/6,stroom:115},vak:6500,ws:[43.33,100],fac:43.33,doos:12500,stuk:150,txt:700,markt:'Marché Sandaga / Pikine',markt1:'Marché Sandaga',vv:'car rapide / taxi',erven:0},
 lagos:{naam:'Lagos',land:{nl:'Nigeria',en:'Nigeria',fr:'Nigéria',es:'Nigeria',tw:'Nigeria'},munt:'₦',koers:1483,geld:'OPay / MTN MoMo',tz:'Africa/Lagos',uitval:{nl:'stroomuitval (NEPA/grid)',en:'power cuts (NEPA/grid)'},
  uur:{minimum:404,helper:1072,vraag:1500.8},data:[350,600],vervoer:1500,rond:100,prijs:{zak:12000,gas:1640,stroom:217},vak:4*3500,ws:[107.2,100],fac:107.2,doos:28000,stuk:350,txt:1300,markt:'Alaba Int. Market / Mushin',markt1:'Alaba Int. Market',vv:'danfo / bus',erven:0},
 nairobi:{naam:'Nairobi',land:{nl:'Kenia',en:'Kenya',fr:'Kenya',es:'Kenia',tw:'Kenya'},munt:'KSh',koers:139.3,geld:'M-Pesa',tz:'Africa/Nairobi',uitval:{nl:'stroomuitval (blackouts)',en:'power cuts (blackouts)'},
  uur:{minimum:161.34,helper:100,vraag:140},data:[50,100],vervoer:200,rond:10,prijs:{zak:2500,gas:225,stroom:26.24},vak:1500,ws:[16.134,10],fac:10,doos:2800,stuk:28,txt:150,markt:'Luthuli Ave / Industrial Area',markt1:'Luthuli Avenue',vv:'matatu',erven:0},
 kampala:{naam:'Kampala',land:{nl:'Oeganda',en:'Uganda',fr:'Ouganda',es:'Uganda',tw:'Oeganda'},munt:'USh',koers:4635,geld:'MTN MoMo / Airtel Money',tz:'Africa/Kampala',uitval:{nl:'stroomuitval (load shedding)',en:'power cuts (load shedding)'},
  uur:{minimum:0,helper:2250,vraag:5000},data:[2000,4000],vervoer:6000,rond:500,prijs:{zak:110000,gas:9667,stroom:920},vak:30000,ws:[200,1000],fac:200,doos:89000,stuk:1100,txt:3500,markt:'Nakasero / Katwe / Ndeeba',markt1:'Nakasero / Katwe',vv:'matatu / boda boda',erven:0},
 kigali:{naam:'Kigali',land:{nl:'Rwanda',en:'Rwanda',fr:'Rwanda',es:'Rwanda',tw:'Rwanda'},munt:'RWF',koers:1583,geld:'MTN MoMo / Airtel Money',tz:'Africa/Kigali',uitval:{nl:'stroomuitval (outages)',en:'power cuts (outages)'},
  uur:{minimum:0,helper:625,vraag:1220},data:[500,1000],vervoer:1000,rond:100,prijs:{zak:20000,gas:2083,stroom:366},vak:9000,ws:[60,100],fac:60,doos:30500,stuk:380,txt:1000,markt:'Nyabugogo / Gakinjiro',vv:'bus / moto',erven:0}
};
/* Minuten per taak, gelijk aan 03.24: [vakwerk, gewoon werk met lopen en reizen, data (0, .1, 1 = klein, 2 = groot), 1 = ook vervoer, 1 = uurbedrag van een monteur] */
var T={'DC-T0':[0,20,.1],'DC-T0b':[0,20,.1],'DC-T0m':[0,15,0],'DC-T1a':[0,275,1],'DC-T1b':[0,280,1],'DC-T1c':[0,110,1],'DC-T1d':[0,290,1],'DC-T2b':[0,72,1],'DC-T5d':[165,60,1,1,1],'DC-T2':[0,72,1],'DC-T3':[0,50,1],'DC-T4':[0,50,2],
 'DC-T5a':[62.5,99,1,1],'DC-T5b':[217,60,1,1,1],'DC-T5c':[0,236,1,1],'DC-T6':[0,74,1],'DC-T7':[0,30,1]},
/* Taaltaken: minuten gewoon werk, plus kleine data */
 L={dakar:{'LANG-T1':30,'LANG-T2':60,'LANG-T3':30,'LANG-T4':20},kigali:{'LANG-T5':30,'LANG-T6':40,'LANG-T7':225,'LANG-T8':45}},
 LOS={'DC-T0':1,'DC-T0b':1,'DC-T0m':1};/* tellen niet mee in het totaal */
function uur(k){var u=S[k].uur,h=Math.max(u.helper,u.minimum),v=Math.max(u.vraag,u.minimum),a=Math.max(2*h,v);return {helper:h,vraag:v,vak:a,motor:u.motor||a}}
/* 0.423 (John 28-12): minuten nooit afronden, en elke stad kan eigen minuten krijgen: zet in de stad min:{'DC-T2':[0,80,1]}. Nu nog overal gelijk, want per stad is nog niets gemeten */
 function taak(k,n){return (S[k]&&S[k].min&&S[k].min[n])||T[n]||(L[k]&&L[k][n]?[0,L[k][n],1]:null)}
 function minuten(k,n){var t=taak(k,n);return t?t[0]+t[1]:0}
 function taken(k){var s=S[k],u=uur(k),fee={},tot=0;
 function bedrag(t){var d=t[2]===2?s.data[1]:s.data[0]*t[2];return Math.ceil(((t[0]*(t[4]?u.motor:u.vak)+t[1]*u.vraag)/60+d+(t[3]?s.vervoer:0))/s.rond-1e-9)*s.rond}
 Object.keys(T).forEach(function(n){fee[n]=bedrag(taak(k,n));if(!LOS[n])tot+=fee[n]});
 fee['DC-T5']=fee['DC-T5a']+fee['DC-T5b']+fee['DC-T5c'];
 Object.keys(L[k]||{}).forEach(function(n){fee[n]=bedrag([0,L[k][n],1])});
 return {fee:fee,tot:tot}}
w.HE_STEDEN={lijst:S,uur:uur,taken:taken,minuten:minuten,naam:function(k){return (S[k]||S.kumasi).naam},
 map:function(f){var o={};Object.keys(S).forEach(function(k){var x=f(S[k],k);if(x!==undefined)o[k]=x});return o}};
})(window);
