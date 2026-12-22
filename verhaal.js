/* Samen een verhaal bouwen (John 22-12-2026): vijf keer kiezen hoe het verdergaat, of zelf een zin schrijven. Teksten in het Nederlands en Engels; andere talen volgen in de vertaalronde.
   Bewaard op deze telefoon: he_vh_v1. Naar de server (wash/verhaal.php): alleen de keuzes, en een eigen zin als iemand daar zelf voor kiest. */
(function(){
 var KEY='he_vh_v1', U='wash/verhaal.php', box=null, st=null, stand=null, mel='', bezig=false;
 function l(){ return (window.curUILang&&window.curUILang())||'en'; }
 function T(a){ return l()==='nl'?a[0]:a[1]; }
 var X={
  gek:['Wij zijn gek op verhalen. Een getal vergeet je, een verhaal vertel je door.','We love stories. You forget a number, but you pass on a story.'],
  bouw:['Daarom bouwen we er samen één. Jij kiest vijf keer hoe het verdergaat, of je schrijft zelf een zin.','So we build one together. Five times you choose what happens next, or you write a line yourself.'],
  begin:['Begin met het verhaal','Start the story'], verder:['Ga verder waar je was','Continue where you were'], eigen:['Vertel je eigen verhaal','Tell your own story'],
  fig:['Wie zijn de vier figuren?','Who are the four characters?'], stap:['Keuze {a} van 5','Choice {a} of 5'], anders:['Anders, namelijk …','Something else, namely …'], van:['Zinnen van anderen','Lines from others'],
  zelf:['Schrijf één zin','Write one line'], zin:['Hoe gaat het volgens jou verder?','What happens next, in your view?'],
  let:['John leest je zin eerst. Past hij, dan kunnen anderen hem ook kiezen. Je naam staat er niet bij. Zet er geen echte namen of telefoonnummers in.','John reads your line first. If it fits, others can choose it too. Your name is not shown. Please leave out real names and phone numbers.'],
  mij:['Alleen in mijn verhaal','Only in my story'], john:['Ook naar John sturen','Also send to John'], terug:['◀ Vorige keuze','◀ Previous choice'], stop:['◀ Terug','◀ Back'],
  klaar:['Jouw verhaal','Your story'], app:['Stuur het door via WhatsApp','Pass it on via WhatsApp'], appt:['Dit verhaal heb ik mee gebouwd. Hoe zou het bij jou verdergaan?','I helped build this story. How would yours go on?'],
  samen:['Het verhaal van ons allemaal','The story from all of us'], samenu:['Per keuze staat hier de zin die het vaakst gekozen is.','For each choice, this is the line people picked most.'], weinig:['Er zijn nog te weinig bouwers. Vanaf tien verhalen staat hier wat de meeste mensen kozen.','There are not enough builders yet. From ten stories on, you see here what most people chose.'],
  nog:['Bouw er nog een','Build another one'], mijn:['Terug naar jouw verhaal','Back to your story'],
  waar:['Waar gaat jouw verhaal over?','What is your story about?'], vert:['Vertel het zoals je het aan een vriend vertelt','Tell it the way you would tell a friend'],
  leesj:['Alleen John leest dit. Wil hij het gebruiken, dan kan dat alleen zonder namen. Zet er geen echte namen of telefoonnummers in.','Only John reads this. If he wants to use it, he can only do so without names. Please leave out real names and phone numbers.'],
  stuur:['Stuur naar John','Send to John'], dank:['Je verhaal is bij John. Dank je wel.','Your story has reached John. Thank you.'], zinok:['Je zin is bij John.','Your line has reached John.'],
  leeg:['Schrijf eerst iets op.','Write something first.'], contact:['Er staat een link, adres of telefoonnummer in. Haal dat eerst weg.','It contains a link, address or phone number. Please remove that first.'], druk:['Het is nu te druk. Probeer het over een uur opnieuw. Je tekst staat nog op je telefoon.','It is too busy now. Try again in an hour. Your text is still on your phone.'], net:['Het versturen lukte niet. Je tekst staat nog op je telefoon.','Sending did not work. Your text is still on your phone.'], opn:['Probeer het opnieuw','Try again']
 };
 var OP=['Vrijdagochtend, kwart over zes. Op de binnenplaats staan zes teilen was klaar.','Friday morning, a quarter past six. Six tubs of laundry are waiting in the compound.'];
 var EI=['En zaterdag, kwart over zes, staan er weer zes teilen klaar.','And on Saturday, at a quarter past six, six tubs are waiting again.'];
 var S=[
 {q:['Wie komt er als eerste binnen?','Who comes in first?'],o:[
  [['Een wasvrouw met nog een teil','A washerwoman with one more tub'],['Een wasvrouw komt binnen met nog een teil. ‘De laatste,’ zegt ze. Dat zei ze gisteren ook.','A washerwoman comes in with one more tub. ‘The last one,’ she says. She said that yesterday too.']],
  [['Een jongen met een zonnepaneel','A young man with a solar panel'],['Een jongen met een zonnepaneel op zijn hoofd vraagt of hij hier goed is.','A young man with a solar panel on his head asks if this is the right place.']],
  [['De Mama, zij was er al','The Mama, she was already there'],['De Mama zit er al. Ze heeft de teilen geteld. Twee keer.','The Mama is already there. She has counted the tubs. Twice.']],
  [['De kip','The chicken'],['Eerst komt de kip. De kip komt altijd eerst.','First comes the chicken. The chicken always comes first.']]]},
 {q:['Dan gaat er iets mis. Wat?','Then something goes wrong. What?'],o:[
  [['De stroom valt uit','The power goes out'],['Om zeven uur valt de stroom uit. De hele straat wordt stil, op één radio met batterijen na.','At seven the power goes out. The whole street falls silent, except for one radio on batteries.']],
  [['Het begint te regenen','It starts to rain'],['Dan begint het te regenen. Niet een beetje.','Then it starts to rain. Not just a little.']],
  [['Er is een laken zoek','A sheet is missing'],['Er is een wit laken zoek. Het goede laken, van de buurvrouw.','A white sheet is missing. The good one, from the neighbour.']],
  [['De sleutel is weg','The key is gone'],['De sleutel van de gereedschapskast is weg. Iedereen weet zeker dat iemand anders hem had.','The key to the tool cupboard is gone. Everyone is certain that somebody else had it.']]]},
 {q:['Wie bedenkt iets?','Who comes up with an idea?'],o:[
  [['De dochter van de Mama','The Mama’s daughter'],['De dochter van de Mama pakt haar telefoon en maakt een lijstje. Drie dingen. Meer niet.','The Mama’s daughter takes her phone and makes a list. Three things. No more.']],
  [['Een oude kleermaker','An old tailor'],['Een oude kleermaker kijkt even en zegt: ‘Dat hadden we in 1987 ook.’ Hij weet nog precies wat toen hielp.','An old tailor takes one look and says: ‘We had that in 1987 too.’ He remembers exactly what helped back then.']],
  [['Twee buren met ruzie','Two neighbours who fell out'],['Twee buren die al een maand niet praten, lossen het samen op. Ze praten nog steeds niet.','Two neighbours who have not spoken for a month solve it together. They still do not speak.']],
  [['Niemand, dus gaan ze eten','Nobody, so they eat first'],['Niemand bedenkt iets. Dus gaan ze eerst eten. Dat helpt vaker.','Nobody has an idea. So they eat first. That often helps.']]]},
 {q:['En de zon, wat doet die?','And the sun, what does it do?'],o:[
  [['Die breekt door','It breaks through'],['Om tien uur breekt de zon door. Het paneel op het dak begint te werken.','At ten the sun breaks through. The panel on the roof starts working.']],
  [['Die laat op zich wachten','It keeps everyone waiting'],['De zon laat op zich wachten. De accu is nog halfvol. Genoeg voor één was, als niemand zijn telefoon oplaadt.','The sun keeps everyone waiting. The battery is still half full. Enough for one wash, if nobody charges a phone.']],
  [['Die blijft weg','It stays away'],['De zon blijft weg. Dus wassen ze met de hand, met vier mensen aan één laken.','The sun stays away. So they wash by hand, four people to one sheet.']],
  [['Die scheen allang','It was shining all along'],['De zon scheen allang. Alleen hing er een laken voor het paneel.','The sun was shining all along. There was just a sheet hanging in front of the panel.']]]},
 {q:['Wie vertelt het ’s avonds verder?','Who passes it on that evening?'],o:[
  [['De Mama','The Mama'],['’s Avonds vertelt de Mama het aan de buren. In haar verhaal duurde het drie dagen.','That evening the Mama tells the neighbours. In her version it took three days.']],
  [['Een broer, met een spraakbericht','A brother, in a voice message'],['’s Avonds stuurt een broer een spraakbericht aan zijn zus in een andere stad. Zeven minuten. Ze luistert het twee keer.','That evening a brother sends a voice message to his sister in another city. Seven minutes. She listens to it twice.']],
  [['Niemand','Nobody'],['’s Avonds vertelt niemand het. De volgende ochtend weet de hele straat het.','That evening nobody tells it. By the next morning the whole street knows.']],
  [['Een kind met krijt','A child with chalk'],['’s Avonds tekent een kind het op de muur, met krijt. De kip is het grootst.','That evening a child draws it on the wall in chalk. The chicken is the biggest.']]]}];
 var OND=[['Een wasdag die ik niet vergeet','A laundry day I will not forget'],['Toen de stroom uitviel','When the power went out'],['Wat ik van mijn oma leerde','What I learned from my grandmother'],['Een feest op de binnenplaats','A celebration in the compound'],['Anders, namelijk …','Something else, namely …']];
 function hex(n){ var a=new Uint8Array(n),s=''; try{ crypto.getRandomValues(a); }catch(e){ for(var i=0;i<n;i++)a[i]=Math.random()*256; } for(var j=0;j<n;j++)s+=('0'+a[j].toString(16)).slice(-2); return s; }
 function laad(){ try{ st=JSON.parse(localStorage.getItem(KEY)||'null'); }catch(e){} if(!st||!Array.isArray(st.k)||st.k.length>5) st={d:hex(16),k:[],e:{},s:'start',ov:'',on:-1}; if(!/^[0-9a-f]{32}$/.test(st.d||'')) st.d=hex(16); if(!st.e||typeof st.e!=='object')st.e={}; if(['start','stap','eigenzin','klaar','samen','onder','eigen','dank'].indexOf(st.s)<0)st.s='start'; if((st.s==='stap'||st.s==='eigenzin')&&st.k.length>4)st.s='klaar'; if(st.s==='klaar'&&st.k.length<5)st.s=st.k.length?'stap':'start'; if(st.s!=='stap'&&st.s!=='eigenzin'&&st.s!=='eigen'&&st.s!=='klaar')st.s='start'; }
 function bew(){ try{ localStorage.setItem(KEY,JSON.stringify(st)); }catch(e){} }
 function el(t,c,x){ var e=document.createElement(t); if(c)e.className=c; if(x!=null)e.textContent=x; return e; }
 function knop(x,f,c){ var b=el('button','vh-k '+(c||''),x); b.type='button'; b.onclick=function(e){ e.stopPropagation(); f(); }; return b; }
 function naar(s){ st.s=s; mel=''; bew(); teken(true); }
 function zin(i){ var k=st.k[i]; return typeof k==='string'?k:T(S[i].o[k][1]); }
 function tekst(n){ var a=[T(OP)]; for(var i=0;i<n;i++)a.push(zin(i)); if(n===5)a.push(T(EI)); return a; }
 function verhaal(r,nieuw){ var d=el('div','vh-blad'); r.forEach(function(z,i){ d.appendChild(el('p',i===nieuw?'vh-nw':'',z)); }); return d; }
 function post(b,cb){ b.toestel=st.d; b.taal=l(); var x=new XMLHttpRequest(),af=false,k=function(r){ if(af)return; af=true; if(r&&r.ok&&r.stand)stand=r.stand; cb&&cb(r); }; x.open('POST',U); x.timeout=15000; x.setRequestHeader('Content-Type','application/json'); x.onload=function(){ var r=null; try{ r=JSON.parse(x.responseText); }catch(e){} k(r); }; x.onerror=x.ontimeout=function(){ k(null); }; x.send(JSON.stringify(b)); }
 function haal(cb){ var x=new XMLHttpRequest(); x.open('GET',U); x.timeout=12000; x.onload=function(){ try{ var r=JSON.parse(x.responseText); if(r.ok)stand=r.stand; }catch(e){} cb&&cb(); }; x.onerror=x.ontimeout=function(){ cb&&cb(); }; x.send(); }
 function fout(r){ return T(r&&r.fout&&X[r.fout]?X[r.fout]:X.net); }
 function kies(k){ var i=st.k.length; st.k.push(k); st.s=st.k.length===5?'klaar':'stap'; st.ov=''; mel=''; bew(); if(st.k.length===5) post({c:st.k.map(function(x){ return typeof x==='string'?-1:x; })}); teken(true); }
 function luister(d,f){ if(window.__ttsMake) d.appendChild(window.__ttsMake(f,{small:true})); }
 function veld(max,lab,uitleg,knoppen,d){ var f='vh-t', la=el('label','vh-l',lab), t=el('textarea'); la.htmlFor=f; t.id=f; t.maxLength=max; t.rows=max>300?7:3; t.value=st.ov||''; t.oninput=function(){ st.ov=t.value; if(mel){ mel=''; m.textContent=''; } bew(); }; d.appendChild(la); d.appendChild(t); d.appendChild(el('p','vh-u',uitleg)); var m=el('p','vh-m',mel); m.setAttribute('role','status'); d.appendChild(m); var r=el('div','vh-r'); knoppen.forEach(function(b){ r.appendChild(b); }); d.appendChild(r); }
 function sturen(stap,klaar){ var t=(st.ov||'').trim(); if(t.replace(/[^A-Za-zÀ-ɏɛɔƐƆ]/g,'').length<3){ mel=T(X.leeg); teken(); return; } if(bezig)return; bezig=true; if(!st.id)st.id=hex(8); bew(); post({tekst:t,stap:stap,id:st.id},function(r){ bezig=false; if(r&&r.ok){ st.id=''; klaar(t); }else{ if(r&&r.fout==='contact')st.id=''; mel=fout(r); teken(); } }); }
 function teken(top){ if(!box||!box.isConnected){ box=document.getElementById('vhbouw'); if(!box)return; } if(!st)laad(); box.textContent=''; var d=el('div','vh-s vh-'+st.s), n=st.k.length; box.appendChild(d); var fl=document.getElementById('vhfig'); if(fl)fl.hidden=st.s!=='start';
  if(st.s==='start'){ d.appendChild(el('p','vh-groot',T(X.gek))); d.appendChild(el('p','',T(X.bouw))); luister(d,function(){ return T(X.gek)+' '+T(X.bouw); });
   d.appendChild(knop(T(n?X.verder:X.begin),function(){ naar(n===5?'klaar':'stap'); },'vh-hoofd')); d.appendChild(knop(T(X.eigen),function(){ st.ov=''; naar('onder'); })); }
  else if(st.s==='stap'){ var s=S[n], r=tekst(n); d.appendChild(verhaal(r,n?n:-1)); d.appendChild(el('p','vh-st',T(X.stap).replace('{a}',n+1))); d.appendChild(el('h3','',T(s.q)));
   luister(d,function(){ return r.join(' ')+' '+T(s.q)+' '+s.o.map(function(o){ return T(o[0])+'.'; }).join(' '); });
   s.o.forEach(function(o,i){ d.appendChild(knop(T(o[0]),function(){ kies(i); },'vh-o vh-o'+i)); }); d.appendChild(knop(T(X.anders),function(){ st.ov=''; naar('eigenzin'); },'vh-o vh-an'));
   d.appendChild(knop(T(n?X.terug:X.stop),function(){ if(n)st.k.pop(); naar(n?'stap':'start'); },'vh-stil')); }
  else if(st.s==='eigenzin'){ d.appendChild(verhaal(tekst(n),-1)); d.appendChild(el('h3','',T(X.zin))); var z=(stand&&stand.z&&stand.z[n]||[]).filter(function(q){ return q.l===l(); }).slice(-4);
   if(z.length){ d.appendChild(el('p','vh-l',T(X.van))); z.forEach(function(q){ d.appendChild(knop(q.x,function(){ kies(q.x); },'vh-o')); }); }
   veld(200,T(X.zelf),T(X.let),[knop(T(X.john),function(){ sturen(n,function(t){ kies(t.replace(/\s+/g,' ')); }); },'vh-hoofd'),knop(T(X.mij),function(){ var t=(st.ov||'').replace(/\s+/g,' ').trim(); if(!t){ mel=T(X.leeg); teken(); return; } kies(t); }),knop(T(X.stop),function(){ naar('stap'); },'vh-stil')],d); }
  else if(st.s==='klaar'){ var v=tekst(5); d.appendChild(el('h3','',T(X.klaar))); luister(d,function(){ return v.join(' '); }); d.appendChild(verhaal(v,-1));
   d.appendChild(knop(T(X.app),function(){ var u='https://happyelectra.africa/'+(l()==='nl'?'nl/samen-verhaal/':'en/storytellers/'); window.open('https://wa.me/?text='+encodeURIComponent(v.join('\n\n')+'\n\n'+T(X.appt)+'\n'+u),'_blank','noopener'); },'vh-hoofd'));
   d.appendChild(knop(T(X.samen),function(){ naar('samen'); haal(function(){ if(st.s==='samen')teken(); }); })); d.appendChild(knop(T(X.eigen),function(){ st.ov=''; naar('onder'); })); d.appendChild(knop(T(X.nog),function(){ st.k=[]; naar('stap'); },'vh-stil')); }
  else if(st.s==='samen'){ d.appendChild(el('h3','',T(X.samen))); if(stand&&stand.k){ d.appendChild(el('p','',T(X.samenu))); var w=[T(OP)]; stand.k.forEach(function(q,i){ w.push(T(S[i].o[q.indexOf(Math.max.apply(null,q))][1])); }); w.push(T(EI)); luister(d,function(){ return w.join(' '); }); d.appendChild(verhaal(w,-1)); } else d.appendChild(el('p','',T(X.weinig))); d.appendChild(knop(T(X.mijn),function(){ naar('klaar'); },'vh-hoofd')); }
  else if(st.s==='onder'){ d.appendChild(el('h3','',T(X.waar))); OND.forEach(function(o,i){ d.appendChild(knop(T(o),function(){ st.on=i; naar('eigen'); },'vh-o'+(i<4?' vh-o'+i:' vh-an'))); }); d.appendChild(knop(T(X.stop),function(){ naar(n===5?'klaar':'start'); },'vh-stil')); }
  else if(st.s==='eigen'){ if(st.on>=0&&st.on<4) d.appendChild(el('h3','',T(OND[st.on]))); veld(1400,T(X.vert),T(X.leesj),[knop(T(X.stuur),function(){ var o=st.on>=0&&st.on<4?T(OND[st.on])+'\n':'',h=st.ov; if((h||'').trim())st.ov=o+h; sturen(9,function(){ st.ov=''; naar('dank'); }); if(st.s==='eigen')st.ov=h; bew(); },'vh-hoofd'),knop(T(X.stop),function(){ naar('onder'); },'vh-stil')],d); }
  else if(st.s==='dank'){ d.appendChild(el('p','vh-groot',T(X.dank))); d.appendChild(knop(T(n===5?X.mijn:n?X.verder:X.begin),function(){ naar(n===5?'klaar':'stap'); },'vh-hoofd')); }
  if(top){ var y=box.getBoundingClientRect().top; if(y<0||y>300) window.scrollTo(0,Math.max(0,window.scrollY+y-90)); var fo=d.querySelector('h3,.vh-groot'); if(fo){ fo.tabIndex=-1; try{ fo.focus({preventScroll:true}); }catch(e){} } }
 }
 window.HEVH={teken:function(){ teken(); if(!stand) haal(); }};
 if(document.getElementById('vhbouw')) window.HEVH.teken();
})();
