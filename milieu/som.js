/* 0.340 (John 23-12): milieu per abonnement. Leidend: Google Sheet, tabblad 01.19. Elke rij: [tegenvaller, gewoon, meevaller]. Bijna alles is een schatting; nog niets is bij gezinnen gemeten.
   HK  kg houtskool per gezin per dag: 1,19 (Ghana Alliance, 434 kg per jaar), ongeveer 1,65 (Quaye en Stosch 2008), 2 (UNDP).
   EF  kg CO2 per kg houtskool. 1,4 = alleen verbranden, 35 van de 100 delen groeien niet terug (UNFCCC, Ghana 35). 3 = eigen som: 4 kg hout x 1,75 x 0,35 = 2,45, plus ongeveer 0,8 voor methaan bij het maken, naar beneden afgerond. 4,4 = Berkouwer en Dean, Kenia.
   NET kg CO2 per kWh in Ghana: 0,38 (Energy Commission), 0,45 midden, 0,55 = 0,469 plus verlies in de kabels (aanname).
   KWH alleen op stroom koken: ongeveer 2 kWh per dag (MECS); 1,5 en 2,5 zijn aannames.
   deel van de houtskool dat elk apparaat vervangt, en app (kg CO2 per jaar voor het maken): AANNAMES van Claude. Paneel 600-1.000 kg per kWp (IEA PVPS), LFP-accu 62 kg per kWh, aluminium 16 en staal 304 8,5 kg per kg (China). */
(function(w){
var J=365, HK=[1.2,1.6,2], EF=[1.4,3,4.4], NET=[.55,.45,.38], KWH=[2.5,2,1.5];
function r(f){return[0,1,2].map(f)}
function koken(deel,app,stroom,ks){var hk=r(function(i){return HK[i]*deel[i]*J}),kw=r(function(i){return stroom?KWH[i]*(ks||deel)[i]*J:0});return{hk:hk,kwh:kw,app:app,co2:r(function(i){return hk[i]*EF[i]-kw[i]*NET[i]-app[i]})}}
/* 0.341 (John 23-12): één pan of twee pannen. Een maaltijd is vaak rijst (of banku) én saus. Met één pan blijft het vuur aan voor de andere pan.
   U = deel van de maaltijden waarbij het gezin de koker gebruikt; E1 = maaltijden met maar één pan; V1 = houtskool die je spaart als één van de twee pannen van het vuur gaat; W2 = maaltijden met meer pannen die helemaal in twee pannen passen; W3 = houtskool gespaard bij de rest. Alles aanname. */
var U=[.4,.7,.9],E1=[.15,.25,.35],V1=[.2,.35,.45],W2=[.6,.85,.95],W3=[.3,.5,.7];
var S1=r(function(i){return U[i]*(E1[i]+(1-E1[i])*V1[i])}),K1=r(function(i){return U[i]*(E1[i]+(1-E1[i])*.5)});
var S2=r(function(i){return U[i]*(E1[i]+(1-E1[i])*(W2[i]+(1-W2[i])*W3[i]))}),K2=r(function(i){return U[i]*(E1[i]+(1-E1[i])*(W2[i]+(1-W2[i])*.7))});
/* naaien, per 4 kleermakers per jaar. [weinig, gewoon, veel]. DAG werkdagen; NK kWh per dag voor 4 motoren met lampen op 230 V; GU uren generator per dag; GL liter benzine per uur (kleine generator 0,5 tot 0,7); BZ kg CO2 per liter, met het maken; UIT deel van de tijd zonder netstroom of zonder genoeg zon. */
var DAG=[176,240,300],NK=[1,2,4],GU=[4,6,8],GL=[.5,.6,.7],BZ=2.7,UIT=[.1,.2,.4],HUB=[35,55,90],NN=[.38,.45,.55];
var net=r(function(i){return DAG[i]*NK[i]*NN[i]}),gen=r(function(i){return DAG[i]*GU[i]*GL[i]*BZ});
var NAAI={trap:[0,0,0],net:net,gen:gen,mix:r(function(i){return (1-UIT[i])*net[i]+UIT[i]*gen[i]}),hub:HUB,hubnet:r(function(i){return HUB[i]+UIT[i]*net[i]}),hubgen:r(function(i){return HUB[i]+UIT[i]*gen[i]})};
var M={
 besch:koken([.05,.15,.25],[5,3,2],true),
 start:koken(S1,[10,5,3],true,K1),
 prem:koken(S2,[16,9,6],true,K2),
 kist:koken([.2,.4,.6],[50,31,22],false),
 tap:(function(){var fl=[5,7,10],kg=[.15,.2,.25],zon=[.6,.8,.9],app=[60,36,25],hk=r(function(i){return fl[i]*kg[i]*zon[i]*J});return{hk:hk,kwh:[0,0,0],app:app,co2:r(function(i){return hk[i]*EF[i]-app[i]})}})(),
 pan:{hk:[0,0,0],kwh:[0,0,0],app:[1.6,1.1,.9],co2:[.34*10/2-1.6,.34*16-1.1,.34*17.5*2-.9]},
 was:{hk:[0,0,0],kwh:[0,0,0],app:[80,45,25],co2:[-80,-45,-25]},
 pers:{hk:[0,0,0],kwh:[0,0,0],app:[5,3,2],co2:[-5,-3,-2]},
 naai:{hk:[0,0,0],kwh:[0,0,0],app:[90,55,35],co2:[-90,-55,-35]}};
/* AI: ontwerpen met een AI-programmeur kost 1,2 tot 5,9 kWh per dag (Hausfather 2026, gemeten bij hemzelf). Wij hebben ons eigen verbruik niet kunnen meten. Vlucht: KLM, Amsterdam - Accra, 349 kg per persoon enkele reis; met de andere effecten van vliegen ongeveer 1,7 tot 1,9 keer zoveel. */
var AI=[5.9*365*.45,3*300*.4,1.2*200*.3], VL=[2*349,2*349*1.7,2*349*1.9];
w.MILIEU={NAAI:NAAI,S1:S1,S2:S2,K1:K1,K2:K2,M:M,AI:AI,VL:VL,HK:HK,EF:EF,NET:NET,KWH:KWH};
})(typeof window==="undefined"?globalThis:window);
