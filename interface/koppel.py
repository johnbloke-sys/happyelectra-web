#!/usr/bin/env python3
"""Zet de map interface/ vast aan de site. Gebruik:
     python3 interface/koppel.py           alleen kijken, er verandert niets
     python3 interface/koppel.py --doe     koppelen
     python3 interface/koppel.py --los     weer losmaken
   Eerst wordt alles gecontroleerd. Is er iets niet precies zoals verwacht, dan verandert er niets.
   Er komt per pagina één regel bij. Twee keer draaien mag: de tweede keer verandert er niets.
   In index.html herstelt dit ook één fout: na een tik op 'Zelf invullen' of 'Anders, namelijk' sprong de vragenlijst meteen
   door, en kon je niets invullen. Is die regel al hersteld, dan slaat het programma hem over."""
import re,sys,pathlib
W=pathlib.Path(__file__).resolve().parent.parent
PAG=['index.html','3d.html']+[d+'/index.html' for d in ('meedoen','bedrijven','milieu','pan','reizen','geefdoor','workshops','lifestyle','runners')]
PAG+=[p for p in ('kraam/index.html','ontwerp/index.html') if (W/p).exists()] # nieuwe pagina's van andere sessies, als ze er al zijn
VER=re.search(r'snel\.js\?v=([0-9.]+)',(W/'index.html').read_text(encoding='utf-8'))
def regel(p): return '<script src="%sinterface/profiel.js?v=%s"></script>'%('' if '/' not in p else '../',VER.group(1))
REG=re.compile(r'\n?<script src="(?:\.\./)?interface/profiel\.js\?v=[0-9.]+"></script>')
META=re.compile(r'<meta charset="?utf-?8"?\s*/?>',re.I)
OUD="   else { st.mLock=undefined; noteer(q,cur===a.k?undefined:a.k); }"
NIEUW="   else { st.mLock=(cur!==a.k&&isOpen(a.p))?q[0]:undefined; noteer(q,cur===a.k?undefined:a.k); }"
MOD='modules.js'; MODA='window.HE_MOD={\n'
MODN=""" standen:{aan:1,sinds:'%s',naam:'Startscherm in drie standen, Meer en één paneel voor de instellingen',soort:'schakelaar'},
 oppad:{aan:1,sinds:'%s',naam:'Scherm voor op pad en vaste hulp bij de vragen op een binnenplaats',soort:'schakelaar'},
"""
MODR=re.compile(r" (?:standen|oppad):\{aan:[01],sinds:'[0-9.]+',naam:'[^']*',soort:'schakelaar'\},\n")
AK='wash/ak.php'
AK1="  $A = new AkGesprek($G, $S, $L, $chat,"; AK1N="  if (isset($S['taal'])) $L = $S['taal']; // startcode van de site\n"
AK2="  if (preg_match('~^/start~', $vraag)) {"; AK2N="  if (($r = ak_start($vraag, $G, $S, $chat)) !== null) return $r; // startcode van de site\n"
AK3="function ak_map() {"; AK3N="require_once __DIR__ . '/ak_start.php';\n"
def main(a):
    fout,uit=[],{}
    if not VER: fout.append('index.html: versienummer niet gevonden')
    for p in PAG:
        f=W/p
        if not f.exists(): fout.append(p+': bestaat niet'); continue
        t=f.read_bytes().decode('utf-8'); kaal=REG.sub('',t)
        if '--los' in a: n=kaal
        else:
            m=META.findall(kaal[:4000])
            if len(m)!=1: fout.append('%s: %d keer meta charset gevonden, verwacht 1'%(p,len(m))); continue
            n=kaal.replace(m[0],m[0]+'\n'+regel(p),1)
        if p=='index.html' and '--los' not in a:
            if n.count(OUD)==1: n=n.replace(OUD,NIEUW)
            elif NIEUW not in n: print('LET OP index.html: de regel voor Zelf invullen is anders dan verwacht. Test met de hand: tik op Anders, namelijk. Komt er een invulvak?')
        if n!=t: uit[f]=n
    f=W/MOD
    if f.exists():
        t=f.read_bytes().decode('utf-8'); n=t
        if '--los' in a: n=MODR.sub('',t)
        elif not MODR.search(t):
            if t.count(MODA)!=1: fout.append('modules.js: begin van de lijst %d keer gevonden, verwacht 1'%t.count(MODA))
            else: n=t.replace(MODA,MODA+MODN%(VER.group(1),VER.group(1)),1)
        if n!=t: uit[f]=n
    f=W/AK
    if f.exists():
        t=f.read_bytes().decode('utf-8'); kaal=t.replace(AK1N,'').replace(AK2N,'').replace(AK3N,'')
        if '--los' in a or not (W/'wash/ak_start.php').exists(): n=kaal
        else:
            for x in (AK1,AK2,AK3):
                if kaal.count(x)!=1: fout.append('%s: ankerpunt %d keer gevonden: %s'%(AK,kaal.count(x),x[:50]))
            n=kaal.replace(AK1,AK1N+AK1,1).replace(AK2,AK2N+AK2,1).replace(AK3,AK3N+AK3,1)
        if n!=t: uit[f]=n
    for x in ('profiel.js','scherm.js','oppad.js','hulp.js'):
        if not (W/'interface'/x).exists(): fout.append('interface/%s ontbreekt'%x)
    if fout: print('GESTOPT, er is niets veranderd:'); print('\n'.join(' - '+x for x in fout)); return 1
    if '--doe' in a or '--los' in a:
        for f,n in uit.items(): f.write_bytes(n.encode('utf-8'))
        print('Klaar. Veranderd: %d bestanden'%len(uit))
    else: print('Alles klopt. Te veranderen: %d bestanden'%len(uit))
    for f in uit: print(' -',f.relative_to(W))
    return 0
if __name__=='__main__': sys.exit(main(sys.argv[1:]))
