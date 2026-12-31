/* Zet de vergoedingen, het mobiele geld en de stroomprijs per stad in kennis/nl.txt, voor Ama en Kofi (John 27-12-2026).
   Bron: steden.js. Iets veranderd in steden.js? Draai dan: node kennis/maak_steden.js
   Alleen kijken of alles nog gelijk is: node kennis/maak_steden.js --kijk */
var fs=require('fs'),p=require('path'),w=global.window={};require('../steden.js');
var H=w.HE_STEDEN,f=p.join(__dirname,'nl.txt'),oud=fs.readFileSync(f,'utf8'),html=fs.readFileSync(p.join(__dirname,'../index.html'),'utf8'),NAAM=eval('('+html.match(/var DC_NAAM=(\{.*?\});/)[1]+')');
var LT=fs.readFileSync(p.join(__dirname,'../taaltickets.js'),'utf8');
function taal(c){var m=LT.match(new RegExp('"'+c+'","m":\\d+,(?:"x":"[^"]*",)?"k":\\["([^"]+)"'));return m?m[1]:''}
function nl(x){var a=(Math.round(x*1000)/1000).toString().split('.');a[0]=a[0].replace(/\B(?=(\d{3})+$)/g,'.');return a.join(',')}
// Gebruik dezelfde ronde- en reiskosten als het taakbord.
const veldTaken=require('node:vm').runInNewContext('('+html.match(/function veldTaken\(s,k\)\{[\s\S]*?\n\}/)[0]+')',{HE_STEDEN:H});
var t='### Vergoedingen, mobiel geld en stroomprijs per stad\nAlle bedragen zijn schattingen. Telefoondata zit erin. De reis naar de markt telt één keer per persoon, stad en dag. Twee rondes mogen in één bezoek. Op het taakbord van de stad staat welke taken nu open zijn. De vergoeding geldt als John de taak heeft goedgekeurd.\n';
Object.keys(H.lijst).forEach(function(k){var s=H.lijst[k],taken=veldTaken(s,k),x=taken.fee,m=s.munt;
 t+='\nStad: '+s.naam+' ('+s.land.nl+'). Munt: '+m+'. Betalen gaat via '+s.geld.replace(' / ',' of ')+'. Stroomprijs, schatting: '+m+' '+nl(s.prijs.stroom)+' per kWh.\nLink: https://happyelectra.africa/#data-collector/'+k+'\n';
 t+='Reis naar de markt, één keer per dag: '+m+' '+nl(taken.reis)+'\n';
 Object.keys(x).forEach(function(c){var n=NAAM[c]?NAAM[c][0]:c.indexOf('LANG')===0?taal(c):'';if(n)t+='Taak in '+s.naam+': '+n.replace(/\?$/,'')+' | vergoeding '+m+' '+nl(x[c])+'\n'})});
var A='### Vergoedingen, mobiel geld en stroomprijs per stad\n',B='### Vragenlijsten op de site',i=oud.indexOf(A),j=oud.indexOf(B);if(j<0)throw 'nl.txt klopt niet';
var nieuw=oud.slice(0,i<0?j:i)+t+'\n'+oud.slice(j);
// Alle bronnen eerst controleren. Ook --kijk controleert de prijzen in beide talen.
const vul = require('./bedragen.js');
const bestanden = [[f,oud,vul(html,H,'nl',nieuw)]];
for (const [naam,taal] of [['en.txt','en'],['koken.json','koken']]) {
  const pad=p.join(__dirname,naam), voor=fs.readFileSync(pad,'utf8');
  const na=vul(html,H,taal,voor);
  if(taal==='koken') JSON.parse(na);
  bestanden.push([pad,voor,na]);
}
const anders=bestanden.filter(([,voor,na])=>voor!==na);
if(process.argv[2]==='--kijk'){
  console.log(anders.length?'NIET gelijk: draai node kennis/maak_steden.js':'gelijk');
  process.exitCode=anders.length?1:0;
}else{
  for(const [pad,,na] of anders) fs.writeFileSync(pad,na);
  console.log('klaar');
}
