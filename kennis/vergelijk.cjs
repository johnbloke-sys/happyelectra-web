// node kennis/vergelijk.cjs rekenhart.csv stadsbestand.csv vergoedingen.csv
// Google Sheets → Downloaden → CSV, met de bestaande Engelstalige getalnotatie.
const fs = require('node:fs'), path = require('node:path');
const root = path.resolve(__dirname, '..');
function csv(file) {
  const data = fs.readFileSync(file, 'utf8').replace(/^\uFEFF/, '');
  const rows = [[]];
  let field = '', quote = false;
  for (let i=0; i<data.length; i++) {
    const ch=data[i];
    if (ch==='"') {
      if (quote && data[i+1]==='"') { field+='"'; i++; }
      else quote=!quote;
    } else if (!quote && (ch===',' || ch==='\n')) {
      rows.at(-1).push(field);
      field='';
      if (ch==='\n') rows.push([]);
    } else if(ch!=='\r') field+=ch;
  }
  if(quote) throw Error('Onvolledig CSV-bestand '+file);
  rows.at(-1).push(field);
  return rows;
}
const [r,s,t]=process.argv.slice(2).map(csv);
if(r?.[2]?.[0]!=='Nr'||s?.[3]?.[0]!=='Gegeven'||t?.[44]?.[0]!=='Opdracht')
  throw Error('Controleer volgorde en kopregels van de drie exports (versie 0.420).');
global.window={};
require('../rekenhart.js');
require('../steden.js');
const {HE_REKENHART:h, HE_STEDEN:c}=window;
function check(name, value, cell) {
  const raw=String(cell??'').trim().replace(/,/g,'');
  if(!raw && value===null) return;
  const num=raw.endsWith('%')?parseFloat(raw)/100:Number(raw);
  if(!raw || !Number.isFinite(num) || !Number.isFinite(value) || Math.abs(value-num)>1e-7)
    console.log(name+' | site '+value+' | csv '+(cell||'leeg'));
}
const rows=new Map(r.map(row=>[row[0],row]));
function band(block,key,id) {
  const val=h[block][key], row=rows.get(id);
  for (const [j,k] of ['laag','basis','hoog'].entries())
    check(id+' '+block+'.'+key+'.'+k,val[k],row?.[j+2]);
}
for(const [block,prefix,skip] of [['wassen','',0],['pers','P',6],['koken','K',0],['heet','H',0],['bouwen','B',19],['algemeen','A',0]]){
  Object.keys(h[block]).forEach((key,i)=>band(block,key,prefix+(i+1+(skip && i+1>=skip?1:0))));
}
check('koers',h.koers,rows.get('A1')[3]);
for(const [key,id] of Object.entries({bezet:'N2',bijdrage_week_eur:'N3',weken:'N4',onderhoud_jaar_eur:'N6',vervanging_jaar_eur:'N7 (0.301)',extra_onderdelen_eur:'N1b (0.303)'})) band('naaien',key,id);
check('N5',h.naaien.beheerder_deel,rows.get('N5')[3]);
const hubs=rows.get('N1')[3].split('/');
['Ghana','Nigeria','Kenia','Oeganda','Rwanda'].forEach((k,i)=>check('N1 '+k,h.naaien.hub_eur[k],hubs[i]));
for (const [city,year] of Object.entries(h.jaar))
  ['regen','gewoon','top','stil'].forEach((k,i)=>check(city+' '+k,year[k],r[27+i][r[26].indexOf(city)]));
const tasks='0 0b 0m 1a 1b 1d 1c 2 2b 3 4 5a 5b 5c 5d 6 7'.split(' ');
for (const [k,v] of Object.entries(c.lijst)){
  const col=s[3].indexOf(v.naam), cityCol=t[44].findIndex(x=>x.startsWith(v.naam));
  const data={7:v.koers,9:v.rond,10:v.uur.minimum,12:c.uur(k).helper,13:c.uur(k).vraag,14:c.uur(k).vak,23:v.data[0],24:v.data[1],25:v.vervoer,26:v.prijs.zak,27:v.prijs.gas,28:v.prijs.stroom};
  for(const [i,n] of Object.entries(data)) if(n!==undefined) check('01.23 '+k+' '+s[i][0],n,s[i][col]);
  const a=c.taken(k);
  tasks.forEach((id,j)=>check('03.24 '+k+' DC-T'+id,a.fee['DC-T'+id],t[45+j][cityCol]));
  check('03.24 '+k+' totaal',a.tot,t[62][cityCol]);
}
// Een letterlijk bedrag is een aanwijzing. Controleer de context handmatig.
function scan(dir){
  for(const f of fs.readdirSync(dir,{withFileTypes:true})){
    const file=path.join(dir,f.name);
    if(f.isDirectory()&&!f.name.startsWith('.')) scan(file);
    if(!f.name.endsWith('.html')) continue;
    fs.readFileSync(file,'utf8').split('\n').forEach((line,i)=>{
      for(const m of line.matchAll(/(?:w[BGL]|wGhs|dcN)\(\s*\d[\d.,]*\s*\)|(?:GH₵|GHS|KSh|GNF|FCFA|₦|RWF|USh|€)\s*\d[\d.,]*|\d[\d.,]*\s*(?:cedi|euro|GH₵|GHS|KSh|GNF|FCFA|₦|RWF|USh|€)/gi))
        console.log('Controleer '+path.relative(root,file)+':'+(i+1)+' '+m[0]);
    });
  }
}
scan(root);
