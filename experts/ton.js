'use strict';
const tr=line=>line.split('|')[i];
const add=(tag,line,parent=artikel)=>voeg(parent,tag,tr(line));
const back=document.querySelector('#back');
back.href='./?lang='+lang;
back.textContent=t[0];
document.title=add('h1','Welke ton werkt beter?|Which drum works better?|Quel tambour convient le mieux ?|¿Qué tambor funciona mejor?|Ni pipa gani linafaa zaidi?').textContent+' · Hi Happy Electra';
const vergelijking=voeg(artikel,'ul','');
add('li','Reiken — Bij de korte ton reik je 53 cm in plaats van 75 cm.|Reach — You reach 53 cm into the short drum instead of 75 cm.|Portée — Il faut tendre le bras sur 53 cm au lieu de 75 cm avec le tambour court.|Alcance — Con el tambor corto hay que alcanzar 53 cm en vez de 75 cm.|Kufikia — Kwa pipa fupi unanyoosha mkono cm 53 badala ya cm 75.',vergelijking);
add('li','Water — Bij 20° past er zonder was 36,5 liter in de korte ton en 56,5 liter in de andere.|Water — At 20° without laundry, the short drum holds 36.5 litres and the other 56.5.|Eau — À 20° sans linge, le tambour court contient 36,5 litres et l’autre 56,5.|Agua — A 20° sin ropa caben 36,5 litros en el tambor corto y 56,5 en el otro.|Maji — Kwa 20° bila nguo, pipa fupi linachukua lita 36,5 na lingine lita 56,5.',vergelijking);
add('li','Kosten — Geschat subtotaal zonder vervoer, € 40,06 voor de korte ton en € 32,54 voor de ton van 120 liter.|Cost — Estimated subtotal before transport is €40.06 for the short drum and €32.54 for the 120 litre drum.|Coût — Sous-total estimé hors transport de 40,06 € pour le tambour court et 32,54 € pour celui de 120 litres.|Coste — Subtotal estimado sin transporte de 40,06 € para el tambor corto y 32,54 € para el de 120 litros.|Gharama — Bila usafiri, makadirio ya gharama za sehemu hizi ni €40,06 kwa pipa fupi na €32,54 kwa pipa la lita 120.',vergelijking);
add('li','Grip — Als de was scheef ligt, kan het wiel slippen.|Grip — If the laundry is unevenly spread, the wheel can slip.|Adhérence — Si le linge est mal réparti, la roue peut patiner.|Agarre — Si la ropa está mal repartida, la rueda puede patinar.|Mshiko — Nguo zikikaa upande mmoja, gurudumu linaweza kuteleza.',vergelijking);
add('li','Kantelen — Zet beide frames vast aan de vloer, ook voor de handproef.|Tipping — Anchor both frames to the floor even for a hand trial.|Basculement — Fixez les deux cadres au sol, même pour un essai à la main.|Vuelco — Fija ambos bastidores al suelo incluso para la prueba manual.|Kupinduka — Funga fremu zote mbili sakafuni hata kwa jaribio la mkono.',vergelijking);
const names=['120 L','200 L · 52 cm'];
const views=voeg(artikel,'div','','views');
const zoom=tr('Vergroot|Enlarge|Agrandir|Ampliar|Kuza');
const modal=voeg(document.body,'dialog','');
knop(modal,t[20],()=>modal.close());
const pane=voeg(modal,'div','');
for(const [n,group] of drums.entries()){
  const fig=voeg(views,'figure','');
  voeg(fig,'h2',names[n]);
  const d=group[1], angle=Math.PI/9;
  const height=(offset)=>Math.round(595+offset*d.L*Math.sin(angle)/2-(offset>0?d.A:d.B)*Math.cos(angle)/2);
  voeg(fig,'small',tr('Geschat vanaf vloer · onderrand opening / laagste punt|Estimated above floor · opening lip / lowest point|Hauteur estimée depuis le sol · bord inférieur / point bas|Altura estimada desde el suelo · borde inferior / punto bajo|Makadirio kutoka sakafuni · ukingo wa chini wa tundu / sehemu ya chini')+' · '+height(1)+' / '+height(-1)+' mm');
  for(const front of [false,true]){
    const label=tr(front?'Voorkant|Front|Face|Frente|Mbele':'Zijkant|Side|Profil|Lado|Upande');
    const svg=drawing(group[1],front,names[n]+' · '+label);
    fig.append(svg);
    knop(fig,zoom+' · '+label,()=>{
      const clone=svg.cloneNode(true);
      const clip=clone.querySelector('clipPath');
      clip.id+='zoom';
      clone.querySelector('[clip-path]').setAttribute('clip-path','url(#'+clip.id+')');
      pane.replaceChildren(clone);
      modal.showModal();
      pane.scrollLeft=(pane.scrollWidth-pane.clientWidth)/2;
    });
  }
}
add('p','1 Steunrollen · 2 Aandrijfwiel · 3 Motor · 4 Ring · 5 Frame|1 Support rollers · 2 Drive wheel · 3 Motor · 4 Ring · 5 Frame|1 Galets · 2 Roue motrice · 3 Moteur · 4 Anneau · 5 Cadre|1 Rodillos · 2 Rueda motriz · 3 Motor · 4 Aro · 5 Bastidor|1 Magurudumu ya kutegemeza · 2 Gurudumu la kuendesha · 3 Mota · 4 Pete · 5 Fremu');
add('p','6 Drukrol tegen de bodem · 7 Aftapdop · 8 Afscherming|6 Thrust roller against base · 7 Drain plug · 8 Guard|6 Galet de butée au fond · 7 Bouchon de vidange · 8 Carter|6 Rodillo axial en la base · 7 Tapón de desagüe · 8 Protector|6 Gurudumu la kuzuia pipa kuteleza · 7 Kizibo cha maji · 8 Kinga');
add('small','Maten in mm op dezelfde schaal. De stippellijn in het water toont de grens bij stilstand, vooraan zie je het water achterin. De plaats van de motor en de steunen is een schets.|Dimensions in mm at the same scale. The dashed waterline marks overflow at rest. The front view shows water at the back. Motor and support positions are illustrative.|Cotes en mm à la même échelle. Les pointillés indiquent le débordement au repos. De face, on voit l’eau au fond. Positions du moteur et des supports indicatives.|Medidas en mm a la misma escala. La línea discontinua indica el límite en reposo. De frente se ve el agua del fondo. La posición del motor y los soportes es orientativa.|Vipimo kwa mm kwa uwiano sawa. Mstari wa vipande unaonyesha kikomo cha maji pipa likitulia. Kutoka mbele unaona maji ya nyuma. Nafasi za mota na viegemeo ni makadirio.');
add('h2','Wat kan er misgaan?|What could go wrong?|Quels sont les risques ?|¿Qué puede salir mal?|Ni hatari gani zipo?');
add('p','Kantelgevaar zonder vloerankers, ook met de hand. Een zijwaartse duw op 90 cm hoogte bij gewone belading kan al genoeg zijn bij 13,2 kilo voor 120 L en 9,5 kilo voor de korte ton. Borg beide kanten vóór de proef.|Without floor anchors even a hand trial risks tipping. At normal load a horizontal push at 90 cm can tip the 120 L at 13.2 kilo and the short drum at 9.5 kilo. Secure both ends before testing.|Sans ancrage au sol, même un essai manuel risque de faire basculer la machine. À charge normale, une poussée horizontale à 90 cm peut suffire dès 13,2 kilo pour le 120 L et 9,5 kilo pour le court. Bloquer les deux extrémités avant tout essai.|Sin anclajes al suelo puede volcar incluso en la prueba manual. Con carga normal y empuje horizontal a 90 cm bastan unos 13,2 kilo para 120 L y 9,5 kilo para el corto. Asegura ambos extremos antes de probar.|Bila kufungwa sakafuni mashine inaweza kupinduka hata kwa mkono. Kwa mzigo wa kawaida ukisukuma kwa usawa kwenye urefu wa cm 90, kilo 13,2 kwa lita 120 au kilo 9,5 kwa pipa fupi zinaweza kutosha. Zuia ncha zote kabla ya kujaribu.').className='warning';
add('p','Geschatte kans en ernst vóór bescherming. Eerst met de hand, zonder stroom. Vul en leeg op de geborgde steun. Til nooit een volle ton.|Estimated likelihood and severity before safeguards. Test by hand with power disconnected. Fill and drain on the secured stand. Never lift a full drum.|Probabilité et gravité estimées avant protection. Essai manuel hors tension. Remplis et vide sur le support bloqué. Ne soulève jamais un fût plein.|Probabilidad y gravedad estimadas antes de proteger. Prueba a mano sin corriente. Llena y vacía en el soporte fijo. Nunca levantes el bidón lleno.|Makadirio ya uwezekano na madhara kabla ya kinga. Jaribu kwa mkono bila umeme. Jaza na kumwaga kwenye tegemeo lililofungwa. Usiinue pipa lililojaa.');
const levels=['Laag|Low|Faible|Bajo|Ndogo','Middel|Medium|Moyen|Medio|Wastani','Hoog|High|Élevé|Alto|Kubwa','Onbekend|Unknown|Inconnu|Desconocido|Haijulikani'];
const risks=voeg(artikel,'div','','pair');
for(const [chance,harm,line] of [
 [3,2,'Gif. Kies alleen een vat met bewijs van voedselgebruik. Weiger een sterke geur.|Poison. Require proof of food use. Reject strong odours.|Poison. Exige une preuve d’usage alimentaire. Refuse toute odeur forte.|Veneno. Exige prueba de uso alimentario. Rechaza olores fuertes.|Sumu. Dai uthibitisho wa matumizi ya chakula. Kataa harufu kali.'],
 [1,2,'Zagen. Nooit na brandbare inhoud. Laat een vakmens het schone, open en droge vat vastzetten en de randen glad maken.|Cutting. Never cut after flammable contents. Have a specialist secure the clean, open, dry drum and smooth the edges.|Découpe. Jamais après un produit inflammable. Fais fixer le fût propre, ouvert et sec et lisser les bords par un spécialiste.|Corte. Nunca tras contener inflamables. Un especialista debe fijar el bidón limpio, abierto y seco y alisar los bordes.|Kukata. Usikate baada ya vitu vinavyowaka. Fundi afunge pipa safi, wazi na kavu na kulainisha kingo.'],
 [2,2,'Beknelde vingers. Scherm alle wielen af. Koppel de stroom los voor je iets aanraakt.|Trapped fingers. Guard all wheels. Disconnect power before touching parts.|Doigts coincés. Protège les roues. Coupe le courant avant de toucher les pièces.|Dedos atrapados. Cubre las ruedas. Desconecta antes de tocar piezas.|Vidole kunaswa. Funika magurudumu. Tenganisha umeme kabla ya kugusa sehemu.'],
 [2,1,'Slip bij zware was. Houd het wiel droog en test met minder was.|Slip with heavy loads. Keep the wheel dry and try less laundry.|Glissement sous forte charge. Garde la roue sèche et réduis la charge.|Patina con mucha carga. Mantén seca la rueda y reduce la carga.|Kuteleza kwa mzigo mkubwa. Kausha gurudumu na punguza nguo.'],
 [1,2,'Lek bij de ring. Test zonder stroom. Houd water weg van accu en motor.|Ring leak. Test without power. Keep water off battery and motor.|Fuite au joint. Teste hors tension. Protège batterie et moteur de l’eau.|Fuga en el aro. Prueba sin corriente. Aleja el agua de batería y motor.|Pete kuvuja. Jaribu bila umeme. Linda betri na mota dhidi ya maji.'],
 [1,1,'Uitglijden. Vang water op en droog de vloer meteen.|Falls. Catch spills and dry the floor at once.|Glissade. Recueille l’eau et sèche le sol aussitôt.|Resbalones. Recoge el agua y seca el suelo enseguida.|Kuanguka. Kinga maji na kausha sakafu mara moja.']
]){
  const box=voeg(risks,'section','');
  add('p',line,box);
  voeg(box,'small',tr('Kans|Likelihood|Probabilité|Probabilidad|Uwezekano')+' · '+tr(levels[chance])+' / '+tr('Ernst|Severity|Gravité|Gravedad|Madhara')+' · '+tr(levels[harm]));
}
add('h2','Wat raad je aan?|What do you recommend?|Que conseilles-tu ?|¿Qué recomiendas?|Unashauri nini?');
const questions=[
 ['Welke ton zou je bouwen?|Which drum would you build?|Quel tambour fabriquerais-tu ?|¿Qué tambor fabricarías?|Ungetengeneza pipa gani?',...names],
 ['Welke hoek zou je eerst testen?|Which angle would you test first?|Quel angle testerais-tu en premier ?|¿Qué ángulo probarías primero?|Ungejaribu pembe gani kwanza?','20°','30°'],
 ['Wat test je eerst bij slip?|What would you test first for slip?|Que tester en premier si ça glisse ?|¿Qué probarías primero si patina?|Ungejaribu nini kwanza likiteleza?',tr('Minder was|Less laundry|Moins de linge|Menos ropa|Nguo chache'),tr('Ander rubber|Different rubber|Autre caoutchouc|Otra goma|Mpira mwingine')],
 ['Hoeveel staal reserveer je voor één frame?|How much steel would you allow for one frame?|Combien d’acier prévoir pour un cadre ?|¿Cuánto acero reservarías para un bastidor?|Ungetenga chuma kiasi gani kwa fremu moja?','6 m','12 m'],
 ['Welke rand zou je eerst proberen?|Which rim would you try first?|Quel bord testerais-tu en premier ?|¿Qué borde probarías primero?|Ungejaribu ukingo gani kwanza?',tr('Klemring|Clamp|Collier|Abrazadera|Kibano'),tr('Ring met bouten|Bolted ring|Anneau boulonné|Aro con pernos|Pete yenye bolti')]
];
for(const [n,[line,a,b]] of questions.entries()){
  const form=voeg(artikel,'form','');
  const box=voeg(form,'section','');
  const title=add('h2',line,box);
  const choices=voeg(box,'div','','buttons');
  let chosen='',role=null,token=null;
  const label=voeg(box,'label',t[12]);
  const input=voeg(label,'textarea','');
  input.rows=3;
  input.maxLength=400;
  voeg(box,'b',t[13]);
  const roles=voeg(box,'div','','buttons');
  const send=knop(box,t[19],null);
  const msg=voeg(box,'p','');
  msg.setAttribute('role','status');
  function validate(){send.disabled=!chosen||role===null||!input.value.trim()}
  function buttons(parent,items,set){
    items.forEach((value,k)=>{
      const btn=knop(parent,value,()=>{
        for(const el of parent.children)el.setAttribute('aria-pressed',String(el===btn));
        set(k,value);
        validate();
      });
      btn.type='button';
      btn.setAttribute('aria-pressed','false');
    });
  }
  buttons(choices,[a,b,...t.slice(9,12)],(_,value)=>chosen=value);
  buttons(roles,t.slice(14,19),k=>role=k);
  input.oninput=validate;
  validate();
  form.onsubmit=async e=>{
    e.preventDefault();
    if(send.disabled)return;
    for(const el of form.elements)el.disabled=true;
    try{
      token ||= Array.from(crypto.getRandomValues(new Uint8Array(8)),v=>v.toString(16).padStart(2,'0')).join('');
      // Existing drum question, "Other". Preserve the specific subquestion in the text.
      await stuurAdvies(token,{scherm:'keuze-4',antwoord:4,rol:role,
        tekst:`[Ton ${n+1}] ${title.textContent} ${chosen} — ${input.value.trim()}`});
      box.replaceChildren(title,msg);
      msg.textContent=t[22];
    }catch{
      msg.textContent=t[23];
      for(const el of form.elements)el.disabled=false;
      validate();
    }
  };
}
add('h2','Hoe lees je de cijfers?|How to read the figures|Comment lire les chiffres ?|Cómo leer las cifras|Jinsi ya kusoma takwimu');
add('p','Bronnen voor de schattingen en berekeningen zijn het 3D-ontwerp, de handproef op papier en de kostenlijst voor Lagos. Nog niet gebouwd.|Estimates and calculations use the 3D design, hand test plan and Lagos cost list. Still unbuilt.|Estimations et calculs selon le plan 3D, le projet d’essai manuel et les coûts à Lagos. Machine à construire.|Estimaciones y cálculos según el diseño 3D, el plan de prueba manual y los costes de Lagos. Aún sin construir.|Makadirio na hesabu zinatokana na mchoro wa 3D, mpango wa jaribio la mkono na gharama za Lagos. Bado haijajengwa.');
const source=voeg(artikel,'a',tr('Lees het rekenscript|Read the calculation script|Voir le script de calcul|Ver el código de cálculo|Soma msimbo wa hesabu'));
source.href='ton-model.js';
const ask=tr('Nog vragen|Ask for price|Prix à demander|Pedir precio|Uliza bei');

function block(title,rows,note,extra){
  const panel=voeg(artikel,'details','');
  add('summary',title,panel);
  add('p',note,panel);
  if(extra)add('p',extra,panel);
  drums.forEach((group,n)=>{
    const table=voeg(panel,'table','');
    table.createCaption().textContent=names[n];
    const head=table.createTHead().insertRow();
    for(const word of ['Ton|Drum|Tambour|Tambor|Pipa',levels[0],'Gewoon|Usual|Courant|Normal|Kawaida',levels[2]])
      voeg(head,'th',tr(word)).scope='col';
    const body=table.createTBody();
    for(const line of rows.trim().split('\n')){
      const [key,unit,status,...words]=line.split(' ');
      const row=body.insertRow(), label=voeg(row,'th',tr(words.join(' '))+' · '+unit);
      label.scope='row';
      add('small',status==='S'?'Geschat|Estimated|Estimé|Estimado|Makadirio':'Berekend|Calculated|Calculé|Calculado|Hesabu',label);
      for(const d of group){
        const value=d[key];
        row.insertCell().textContent=value===null?(unit==='€'?ask:'—'):
          value.toLocaleString(talen[i],{minimumFractionDigits:unit==='€'?2:0,maximumFractionDigits:['steel','total','slide'].includes(key)?3:2});
      }
    }
  });
}
block('Maten en gewicht|Size and mass|Dimensions et masse|Medidas y masa|Vipimo na uzito',`
D mm S Binnenmaat|Inside diameter|Diamètre intérieur|Diámetro interior|Kipenyo cha ndani
B mm B Buitenmaat|Outside diameter|Diamètre extérieur|Diámetro exterior|Kipenyo cha nje
A mm S Opening|Opening|Ouverture|Abertura|Tundu
L mm S Lengte binnen|Inside length|Longueur intérieure|Largo interior|Urefu wa ndani
wall mm S Wand|Wall|Paroi|Pared|Ukuta
empty kg S Leeg|Empty|À vide|Vacío|Tupu
wet kg S Natte was|Wet clothes|Linge mouillé|Ropa mojada|Nguo zenye maji
fill L S Vrij water|Free water|Eau libre|Agua libre|Maji huru
m kg B Samen|Loaded|En charge|Con carga|Jumla
volume L B Hele cilinder|Full cylinder|Cylindre entier|Cilindro completo|Silinda nzima`,
'De aangegeven liters zijn de namen van de vaten. De rechte cilinder in de som mist ribbels en afgeronde hoeken.|The litre labels identify the original drums. The model omits ribs and rounded corners.|Les litres indiqués désignent les fûts d’origine. Le calcul ignore les nervures et les coins arrondis.|Los litros identifican los bidones originales. El modelo omite nervios y esquinas redondeadas.|Lita kwenye majina ni za mapipa ya awali. Hesabu haijumuishi mbavu wala pembe za mviringo.');
const waterLabel='Overloop|Overflow|Débordement|Rebose|Kufurika';
block('Water bij stilstand|Still water|Eau au repos|Agua en reposo|Maji yaliyotulia',
 [10,15,20,25,30].map(a=>a+'° L B '+waterLabel).join('\n'),
'Bij 20 graden kloppen 56,5 en 36,5 liter voor een lege, gladde ton. Was en golven laten minder ruimte. Begin de handproef met 20 liter. Bij 35 liter heeft de korte ton weinig ruimte over.|At 20 degrees, 56.5 and 36.5 litres check out for smooth empty drums. Clothes and waves reduce capacity. Start the hand trial with 20 litres. At 35 litres the short drum has little room left.|À 20 degrés, on retrouve 56,5 et 36,5 litres sans linge ni relief. Le linge et les vagues réduisent la marge. Commence à la main avec 20 litres. À 35 litres il reste peu de marge dans le fût court.|A 20 grados se confirman 56,5 y 36,5 litros sin ropa ni relieves. La ropa y las olas reducen el margen. Empieza a mano con 20 litros. Con 35 queda poco margen en el bidón corto.|Kwa nyuzi 20 tunapata lita 56.5 na 36.5 bila nguo wala mbavu. Nguo na mawimbi hupunguza nafasi. Anza kwa mkono na lita 20. Lita 35 huacha nafasi ndogo katika pipa fupi.',
`Verdeel de ton vanaf de opening in 4096 schijven. Tel de natte delen op. Gebruik meters in alle formules tenzij anders vermeld.|Split the drum into 4096 slices from the opening. Add the wet parts. Use metres throughout unless indicated.|Depuis l’ouverture, découpe en 4096 tranches et additionne les parties mouillées. Utilise les mètres sauf indication contraire.|Desde la abertura suma la parte mojada de 4096 secciones. Usa metros salvo indicación contraria.|Kuanzia tunduni, jumlisha sehemu zenye maji za vipande 4096. Tumia mita isiposemwa vingine.`);
block('Hoe snel draait de ton?|How fast does it turn?|À quelle vitesse tourne le tambour ?|¿A qué velocidad gira?|Pipa huzunguka kwa kasi gani?',`
wheel rpm S Wiel|Wheel|Roue|Rueda|Gurudumu
ratio × B Wiel per omloop|Wheel turns per turn|Tours de roue par tour|Vueltas de rueda por vuelta|Mizunguko ya gurudumu kwa mzunguko
rpm rpm B Wassen|Washing|Lavage|Lavado|Kufua
v m/s B Buitenrand|Outer rim|Bord extérieur|Borde exterior|Ukingo wa nje
critical rpm B Blijven plakken|Clinging speed|Seuil d’adhérence|Umbral de adherencia|Kasi ya kunata
fraction % B Deel van die grens|Share of limit|Part du seuil|Parte del límite|Sehemu ya kikomo`,
'Bij de grens blijft de was boven tegen de wand. Kijk bij de proef of de was nog valt.|At the limit the clothes stay against the wall at the top. Check that they still fall in the trial.|Au seuil, le linge reste contre la paroi en haut. Vérifie qu’il retombe pendant l’essai.|En el límite la ropa queda pegada arriba. Comprueba que caiga al probar.|Kwenye kikomo nguo hubaki ukutani juu. Hakikisha zinaanguka wakati wa jaribio.',
`Geschatte wieltoeren zonder slip. Bovenin geldt bij de grens dat de versnelling naar het midden gelijk is aan de zwaartekracht dwars op de as.|Estimated wheel speeds without slip. At the top the inward acceleration equals gravity across the axis at the limit.|Vitesses estimées sans glissement. Au seuil, l’accélération vers le centre égale la gravité perpendiculaire à l’axe.|Velocidades estimadas sin patinar. En el límite la aceleración hacia el centro iguala la gravedad perpendicular al eje.|Kasi za makadirio bila kuteleza. Kwenye kikomo, kasi ya kubadilika kuelekea katikati inalingana na mvuto unaokatiza mhimili.`);
block('Kracht en slip|Force and slip|Force et glissement|Fuerza y deslizamiento|Nguvu na kuteleza',`
slip % B Slip bij start vanaf dit deel van de straal|Startup slip threshold as share of radius|Seuil de patinage au départ en part du rayon|Umbral de deslizamiento al arrancar en parte del radio|Kikomo cha kuteleza mwanzoni kama sehemu ya nusukipenyo
${[10,20,30,40,50].map(p=>'spring'+p+' N B '+['Veer bij','Spring at','Ressort à','Resorte al','Springi kwa'].map(w=>w+' '+p+'%').join('|')).join('\n')}
roll N B Rolweerstand|Rolling resistance|Résistance au roulement|Resistencia a la rodadura|Upinzani wa magurudumu
F N B Draaien|Running|Rotation|Giro|Kuzunguka
start N B Starten|Starting|Départ|Arranque|Kuanza
grip N B Grip als het nat is|Wet grip|Adhérence humide|Agarre en mojado|Mshiko ukiwa na maji
margin N B Grip over bij start|Starting reserve|Marge au départ|Margen al arrancar|Akiba mwanzoni
torque N·m B Wiel tijdens draaien|Running torque|Couple en marche|Par de giro|Momenti wakati wa kuzunguka
launch N·m B Wiel bij start|Starting torque|Couple au départ|Par de arranque|Momenti mwanzoni
P W B Draaien|Running|Rotation|Giro|Kuzunguka
peak W B Einde aanloop|End of ramp|Fin du démarrage|Fin del arranque|Mwisho wa kuongeza kasi
current A B Draaien|Running|Rotation|Giro|Kuzunguka
surge A B Einde aanloop|End of ramp|Fin du démarrage|Fin del arranque|Mwisho wa kuongeza kasi`,
'Bij een negatieve marge slipt het wiel. Meet met een trekveer. Meet de piekstroom apart. Bij stilstand is het mechanisch vermogen nul, ook als er stroom loopt.|A negative reserve means slip. Test with a spring scale. Measure peak current separately. At rest mechanical power is zero even when current flows.|Une marge négative indique un glissement. Teste avec un peson. Mesure la pointe de courant séparément. À l’arrêt la puissance mécanique est nulle même sous courant.|Un margen negativo indica que patina. Prueba con un dinamómetro. Mide aparte la corriente máxima. En reposo la potencia mecánica es cero aunque circule corriente.|Akiba hasi inaonyesha kuteleza. Pima kwa mizani ya springi. Pima mkondo wa juu kando. Pipa likisimama nguvu ya mwendo ni sifuri hata umeme ukipita.',
`Proefaannames voor rolweerstand, verschuiving van de was als deel van de straal, aanlooptijd, natte wrijving, veerdruk en rendement. Reken voor de aanloop alle massa aan de buitenrand.|Trial assumptions for rolling resistance, load offset as a fraction of radius, ramp time, wet friction, spring force and efficiency. Put all mass at the rim for acceleration.|Hypothèses pour le roulement, le décalage du linge en fraction du rayon, la durée de départ, le frottement humide, le ressort et le rendement. Masse au bord pour le départ.|Supuestos de rodadura, desplazamiento de ropa como fracción del radio, tiempo, fricción húmeda, resorte y rendimiento. Toda la masa en el borde para acelerar.|Makadirio ya upinzani, umbali wa nguo kama sehemu ya nusukipenyo, muda, msuguano wa maji, nguvu ya springi na ufanisi. Uzito wote ukingoni wakati wa kuanza.`);
const forcePanel=artikel.lastElementChild;
add('p','Bij 150 N veerdruk en natte wrijving 0,15 / 0,30 / 0,45. Nodige druk bij de start naar boven afgerond. Een sterkere veer belast de wand meer. Twee aangedreven wielen kunnen de druk delen. Een riem verdeelt de druk over een groter vlak maar moet strak blijven. Vraag voor elk een prijs.|Assume 150 N spring force and wet friction 0.15 / 0.30 / 0.45. Required starting force rounded up. A stronger spring loads the wall more. Two driven wheels can share the load. A belt spreads pressure but needs tension. Obtain a quote for each.|Ressort de 150 N et frottement humide de 0,15 / 0,30 / 0,45. Effort requis au départ arrondi au supérieur. Un ressort plus fort charge la paroi. Deux roues motrices partagent la charge. Une courroie répartit la pression mais doit rester tendue. Demander les trois prix.|Resorte de 150 N y fricción húmeda de 0,15 / 0,30 / 0,45. Fuerza inicial redondeada hacia arriba. Un resorte más fuerte carga más la pared. Dos ruedas motrices comparten la carga. Una correa reparte la presión pero requiere tensión. Pide los tres precios.|Springi ya N 150 na msuguano wa unyevu 0,15 / 0,30 / 0,45. Nguvu ya kuanza imezungushwa juu. Springi kali huongeza mzigo ukutani. Magurudumu mawili ya kuendesha hugawana mzigo. Mkanda husambaza shinikizo lakini lazima ukazwe. Uliza bei ya kila njia.',forcePanel);
block('Accu en zon|Battery and sun|Batterie et soleil|Batería y sol|Betri na jua',`
wash min S Wassen|Wash|Lavage|Lavado|Kufua
minutes min B Met vullen en legen|Including filling and draining|Avec remplissage et vidange|Con llenado y vaciado|Pamoja na kujaza na kumwaga
timeLimit × B Grens door tijd|Time limit|Limite de temps|Límite por tiempo|Kikomo cha muda
Wh Wh B Per was|Per wash|Par lavage|Por lavado|Kwa kila fua
battery × B Per acculading|Per charge|Par charge|Por carga|Kwa chaji
solar Wh B Zonnige dag|Sunny day|Journée ensoleillée|Día soleado|Siku ya jua
cycles × B Wassen op zon|Solar washes|Lavages solaires|Lavados solares|Mizunguko kwa jua`,
'Schatting voor 8 uur met 5 minuten vullen en 5 legen. De laagste grens van tijd en energie telt, zonder slip. Kofi schat 28 Wh per was zonder uitsplitsing. Hier telt alleen draaien, gewoonlijk 33 W gedurende een halfuur, dus ongeveer 16 Wh. Meet een hele was aan de accu.|Assume 8 hours with 5 minutes each for filling and draining. Use the lower time or energy limit without slip. Kofi estimates 28 Wh per wash without a breakdown. Only rotation counts here, typically 33 W for half an hour or about 16 Wh. Measure a full cycle at the battery.|Sur 8 h, compter 5 min pour remplir et 5 pour vider. Retenir la plus basse limite de temps ou d’énergie sans patinage. Kofi estime 28 Wh par lavage sans détail. Ici seule la rotation compte, environ 33 W pendant une demi-heure soit 16 Wh environ. Mesurer un cycle complet à la batterie.|Estimamos 8 horas con 5 minutos para llenar y 5 para vaciar. Cuenta el menor límite de tiempo o energía sin deslizamiento. Kofi estima 28 Wh por lavado sin desglose. Aquí solo cuenta el giro, unos 33 W por media hora o unos 16 Wh. Mide un ciclo completo en la batería.|Tunakadiria saa 8 na dakika 5 kujaza na 5 kumwaga. Tumia kikomo kidogo cha muda au nishati bila kuteleza. Kofi anakadiria Wh 28 kwa kila fua bila maelezo ya vipengele. Hapa tunahesabu mzunguko tu, W 33 kwa nusu saa au karibu Wh 16. Pima kazi yote kwenye betri.');
block('Frame en steunrollen|Frame and rollers|Cadre et galets|Bastidor y rodillos|Fremu na magurudumu',`
roller N B Per rol dwars op de as|Per roller across axis|Par galet, perpendiculaire à l’axe|Por rodillo, perpendicular al eje|Kwa gurudumu kuvuka mhimili
beam N B Per dwarsbalk|Per crossbar|Par traverse|Por travesaño|Kwa boriti
stress MPa B Buigspanning|Bending stress|Contrainte de flexion|Tensión de flexión|Mkazo wa kupinda
axial N B Naar de lage kant|Down the slope|Vers le bas|Hacia abajo|Kuelekea chini
drag N B Extra weerstand blok|Block drag|Frottement du patin|Roce del bloque|Msuguano wa kizuizi
slide × B Nodige wrijving|Required friction|Frottement requis|Fricción necesaria|Msuguano unaohitajika
fullWater L S Volle proeflast met 20 kg was|Full test load with 20 kg laundry|Charge pleine avec 20 kg de linge|Carga completa con 20 kg de ropa|Mzigo kamili na kg 20 za nguo
full kg B Vol gewicht|Full mass|Masse totale|Masa llena|Uzito kamili
fullRoller N B Vol per rol|Full per roller|Plein par galet|Lleno por rodillo|Uzito kwa gurudumu likijaa
fullBeam N B Vol per balk|Full per beam|Plein par traverse|Lleno por viga|Mzigo kwa boriti likijaa
fullStress MPa B Vol buiging|Full bending stress|Flexion à plein|Flexión a plena carga|Mkazo likijaa
fullAxial N B Vol op drukrol|Full thrust|Poussée à plein|Empuje lleno|Msukumo likijaa
fullDrag N B Vol tegen blok|Full block drag|Frottement à plein|Roce lleno|Msuguano likijaa
fullTip kilo B Vol kantelen|Full tipping force|Basculement à plein|Vuelco lleno|Kupinduka likijaa
tipKg kilo B Kantelen|Tipping|Basculement|Vuelco|Kupinduka
tip N B Kantelgrens|Tipping force|Force de basculement|Fuerza de vuelco|Nguvu ya kupindua
steel m B Basis|Base|Base|Base|Msingi
total m B Met schoren en steun|With braces and mount|Avec renforts et support|Con refuerzos y soporte|Pamoja na viimarisho na tegemeo`,
'Eén staaf van 6 m volstaat voor beide ontwerpen afzonderlijk. Met dakbeugels uit dezelfde koker zijn er twee nodig. Test lassen, vloerbouten en onbalans.|One 6 m length suffices for either frame individually. Roof mounts from the same tube require a second length. Test welds, floor anchors and imbalance.|Une barre de 6 m suffit par cadre. Il en faut deux avec les supports de toit du même profil. Vérifie soudures, ancrages et déséquilibre.|Basta una barra de 6 m por bastidor. Con soportes de techo del mismo perfil hacen falta dos. Prueba soldaduras, anclajes y desequilibrio.|Fimbo moja ya mita 6 inatosha kwa kila fremu. Kwa vishikio vya paa vya aina hii zinahitajika mbili. Jaribu weldi, nanga za sakafu na kukosa usawa.',
`Alleen gewicht, stil en midden op vier rollen. Zonder veerkracht of schokken. Balk met puntlast in het midden. Duw horizontaal op 0,9 m zonder ankers. Onder de wrijvingsgrens schuift de ton omlaag, weg van de opening. Borg beide kanten.|Weight only, centred at rest on four rollers. No spring or impact. Centre load on a simple beam. Push horizontally at 0.9 m without anchors. Below the friction threshold the drum slides away from the opening. Secure both ends.|Poids seul, centré sur quatre galets au repos. Sans ressort ni choc. Charge centrale sur deux appuis. Poussée horizontale à 0,9 m sans ancrage. Sous le seuil de frottement le fût glisse à l’opposé de l’ouverture. Bloque les deux bouts.|Solo peso centrado sobre cuatro rodillos en reposo. Sin resorte ni impactos. Carga central en viga apoyada. Empuje horizontal a 0,9 m sin anclajes. Con poca fricción se desliza en sentido opuesto a la abertura. Asegura ambos extremos.|Uzito pekee katikati ya magurudumu manne bila mwendo, springi wala mshtuko. Mzigo katikati ya boriti. Sukuma kwa mlalo kwenye m 0.9 bila nanga. Msuguano ukipungua pipa huteleza mbali na tundu. Zuia ncha zote.`);
add('p','De kostenlijst noemt zes wielen. Het 3D-model toont een drukrol van 60 × 25 mm tegen de bodem. Vertrouw bij draaien niet op rolwrijving. Een vast blok aan de buitenrand geeft bij geschatte wrijving 0,20 extra weerstand van 20% van de kracht langs de as. Vol is alleen een rekenproef.|The cost list counts six wheels. The 3D design shows a 60 × 25 mm thrust roller at the base. Do not rely on roller friction during rotation. A fixed rim block adds 20% of axial force as drag at assumed friction 0.20. Full load is for calculation only.|La liste compte six roues. Le plan 3D montre un galet de butée de 60 × 25 mm au fond. Ne pas compter sur le frottement en rotation. Un patin fixe au bord ajoute 20 % de la poussée axiale pour un frottement estimé à 0,20. Pleine charge théorique uniquement.|La lista incluye seis ruedas. El diseño 3D muestra un rodillo axial de 60 × 25 mm en la base. No confíes en la fricción al girar. Un bloque fijo en el borde añade un 20 % del empuje axial con fricción estimada de 0,20. La carga completa es solo teórica.|Orodha ina magurudumu sita. Mchoro wa 3D unaonyesha gurudumu la kuzuia la mm 60 × 25 chini ya pipa. Usitegemee msuguano wakati wa kuzunguka. Kizuizi kisichozunguka pembeni huongeza ukinzani wa asilimia 20 ya msukumo wa mhimili kwa makadirio ya msuguano 0,20. Mzigo kamili ni wa hesabu tu.',artikel.lastElementChild);
block('Ring en bereik|Ring and reach|Anneau et portée|Aro y alcance|Pete na umbali wa kufikia',`
oval mm B Verschil in breedte|Diameter difference|Écart de diamètre|Diferencia de diámetros|Tofauti ya vipenyo
bolts × B Bouten voor proef|Trial bolts|Boulons d’essai|Pernos de prueba|Bolti za jaribio
drop cm B Omlaag vanaf onderrand|Below lower lip|Sous le bord inférieur|Bajo el borde inferior|Chini ya ukingo wa chini
reach cm B Tot verste lage punt|To far low point|Jusqu’au fond en bas|Hasta el fondo inferior|Hadi chini upande wa mbali`,
'De lange ton heeft een klemring. Test de korte met rubber, zonder motor, na 20 keer draaien met 35 liter als dat veilig past. Stop bij morsen. Eis geen druppels en minder dan 10 mm verschil. Laat twee mensen van verschillende lengte de laatste sok pakken.|The long drum has a clamp. Test the short one with a rubber seal by hand for 20 turns with 35 litres if safe. Stop on spills. Require no drips and less than 10 mm difference. Ask two people of different heights to reach the last sock.|Le grand modèle a un collier. Teste le court avec un joint en caoutchouc à la main sur 20 tours avec 35 litres si possible sans risque. Arrête si ça déborde. Aucune goutte et moins de 10 mm d’écart. Deux personnes de tailles différentes doivent essayer de saisir la dernière chaussette.|El largo tiene abrazadera. Prueba el corto con junta de goma a mano durante 20 vueltas con 35 litros si es seguro. Para si se derrama. Exige cero gotas y menos de 10 mm de diferencia. Dos personas de distinta estatura deben intentar sacar el último calcetín.|Pipa refu lina kibano. Jaribu fupi kwa pete ya mpira kwa mkono mizunguko 20 na lita 35 ikiwezekana kwa usalama. Acha maji yakimwagika. Pasitoke tone na tofauti iwe chini ya mm 10. Watu wawili wa urefu tofauti wajaribu kutoa soksi ya mwisho.',
`Vrije dunne ring met twee tegengestelde krachten. Grove schatting voor deze brede rand. Stijfheid en boutafstand zijn aannames. De som bewijst geen sterkte of afdichting. Reiken in rechte lijn vanaf de onderrand.|Free thin ring under opposed forces. Rough approximation for this wide rim. Stiffness and bolt spacing assumed. Strength and sealing remain unverified. Straight reach from lower lip.|Anneau mince libre sous forces opposées. Approximation grossière pour ce bord large. Rigidité et espacement supposés. Résistance et étanchéité à vérifier. Portée directe depuis le bord bas.|Aro fino libre con fuerzas opuestas. Aproximación para este borde ancho. Rigidez y separación supuestas. Resistencia y sellado por comprobar. Alcance recto desde el borde inferior.|Pete nyembamba huru yenye nguvu mbili kinzani. Ni kadirio tu kwa ukingo huu mpana. Ugumu na nafasi za bolti zinakadiriwa. Pima uimara na uvujaji. Pima moja kwa moja kutoka ukingo wa chini.`);
block('Wat kost één ton in Lagos?|What does one drum cost in Lagos?|Combien coûte un fût à Lagos ?|¿Cuánto cuesta un bidón en Lagos?|Pipa moja linagharimu kiasi gani Lagos?',`
work € S Mensen|People|Personnel|Personas|Watu
drum € S Vat|Drum|Fût|Bidón|Pipa
stock € S Staal|Steel|Acier|Acero|Chuma
freight € S Vervoer|Transport|Transport|Transporte|Usafiri
subtotal € B Deelsom¹|Partial sum¹|Somme partielle¹|Suma parcial¹|Jumla ya sehemu¹`,
'Nog vragen voor beide tonnen om prijzen voor de dop, blokkering en montage van het frame. Vraag voor de korte ook naar zagen, ring, bouten, rubber en vervoer. Vergelijk pas daarna de totalen.|Ask for drain cap, stop and frame assembly prices for both. Also ask about cutting, ring, bolts, rubber and transport for the short one. Then compare totals.|Demande le prix du bouchon, de la butée et du montage du cadre pour les deux. Pour le court, demande aussi la coupe, l’anneau, les boulons, le caoutchouc et le transport. Compare ensuite les totaux.|Pide precios del tapón, tope y montaje del bastidor para ambos. Para el corto pregunta también por corte, aro, pernos, goma y transporte. Después compara totales.|Ulizia bei za kifuniko cha kutolea maji, kizuizi na kuunganisha fremu kwa zote mbili. Kwa fupi ulizia pia kukata, pete, bolti, mpira na usafiri. Kisha linganisha jumla.',
`Dezelfde tijd geschat voor schoonmaken, deksel, ribben en ophalen. De staalprijs en de prijs van het korte vat variëren. De deelsom telt alleen deze posten, zonder de rest van de machine.|Assume equal time for cleaning, lid, ribs and collection. Steel and short drum prices vary. Partial sum covers only listed items, excluding the rest of the machine.|Même durée supposée pour nettoyage, couvercle, nervures et collecte. Les prix de l’acier et du fût court varient. Somme limitée aux postes indiqués, sans le reste de la machine.|Se supone el mismo tiempo para limpieza, tapa, nervios y recogida. Varían los precios del acero y del bidón corto. Suma de las partidas indicadas sin el resto de la máquina.|Muda sawa unakadiriwa kwa kusafisha, kifuniko, mbavu na kuchukua pipa. Bei za chuma na pipa fupi hubadilika. Jumla inahusu vipengele hivi pekee bila sehemu nyingine za mashine.`);
add('p','¹ Voor het korte vat telt vervoer nog niet mee. De prijs komt uit een advertentie in Lagos. Vraag nog naar een vat met bewezen voedselgebruik.|¹ Transport is excluded for the short drum. Its price comes from a Lagos advert. Ask for a quote with proof of food use.|¹ Transport exclu pour le fût court. Prix tiré d’une annonce à Lagos. Demande un devis avec preuve d’usage alimentaire.|¹ El bidón corto excluye el transporte. El precio procede de un anuncio de Lagos. Pide una oferta con prueba de uso alimentario.|¹ Usafiri haujahesabiwa kwa pipa fupi. Bei ni ya tangazo la Lagos. Ulizia bei yenye uthibitisho wa matumizi ya chakula.');
