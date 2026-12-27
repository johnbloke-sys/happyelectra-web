/* Zet de vergoedingen, het mobiele geld en de stroomprijs per stad in kennis/nl.txt, voor Ama en Kofi (John 27-12-2026).
   Bron: steden.js. Iets veranderd in steden.js? Draai dan: node kennis/maak_steden.js
   Alleen kijken of alles nog gelijk is: node kennis/maak_steden.js --kijk */
var fs=require('fs'),p=require('path'),w=global.window={};require('../steden.js');
var H=w.HE_STEDEN,f=p.join(__dirname,'nl.txt'),oud=fs.readFileSync(f,'utf8'),html=fs.readFileSync(p.join(__dirname,'../index.html'),'utf8'),NAAM=eval('('+html.match(/var DC_NAAM=(\{.*?\});/)[1]+')');
var LT=fs.readFileSync(p.join(__dirname,'../taaltickets.js'),'utf8');
function taal(c){var m=LT.match(new RegExp('"'+c+'","m":\\d+,(?:"x":"[^"]*",)?"k":\\["([^"]+)"'));return m?m[1]:''}
function nl(x){var a=(Math.round(x*1000)/1000).toString().split('.');a[0]=a[0].replace(/\B(?=(\d{3})+$)/g,'.');return a.join(',')}
var t='### Vergoedingen, mobiel geld en stroomprijs per stad\nAlle bedragen zijn schattingen. Telefoondata en, waar nodig, vervoer zitten erin. Op het taakbord van de stad staat welke taken nu open zijn. De vergoeding geldt als John de taak heeft goedgekeurd.\n';
Object.keys(H.lijst).forEach(function(k){var s=H.lijst[k],x=H.taken(k).fee,m=s.munt;
 t+='\nStad: '+s.naam+' ('+s.land.nl+'). Munt: '+m+'. Betalen gaat via '+s.geld.replace(' / ',' of ')+'. Stroomprijs, schatting: '+m+' '+nl(s.prijs.stroom)+' per kWh.\nLink: https://happyelectra.africa/#data-collector/'+k+'\n';
 Object.keys(x).forEach(function(c){var n=NAAM[c]?NAAM[c][0]:c.indexOf('LANG')===0?taal(c):'';if(n)t+='Taak in '+s.naam+': '+n.replace(/\?$/,'')+' | vergoeding '+m+' '+nl(x[c])+'\n'})});
var A='### Vergoedingen, mobiel geld en stroomprijs per stad\n',B='### Vragenlijsten op de site',i=oud.indexOf(A),j=oud.indexOf(B);if(j<0)throw 'nl.txt klopt niet';
var nieuw=oud.slice(0,i<0?j:i)+t+'\n'+oud.slice(j);
if(process.argv[2]==='--kijk'){console.log(nieuw===oud?'gelijk':'NIET gelijk: draai node kennis/maak_steden.js');process.exit(nieuw===oud?0:1)}
fs.writeFileSync(f,nieuw);console.log('klaar');
