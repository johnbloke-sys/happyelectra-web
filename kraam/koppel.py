#!/usr/bin/env python3
"""Zet de map kraam/ vast aan de site en herstelt de weekprijs. Zelfde werkwijze als interface/koppel.py.
     python3 kraam/koppel.py              alleen kijken, er verandert niets
     python3 kraam/koppel.py --doe        koppelen + weekprijs + zin over de volgorde (alles akkoord John 25-12-2026)
   Eerst wordt alles gecontroleerd. Klopt er iets niet precies, dan verandert er niets. Twee keer draaien mag.
   Los van elkaar: 1 weekprijs  2 knoppen naar kraam/  3 teller  4 volgorde  5 twee vragen in de erf-tip (nog vertalen: Frans, Spaans, Swahili, Twi, Susu)  6 tekeningen in de prijslijst.
   Draai dit VOOR interface/koppel.py. Verwijder kraam/koppel.py daarna, voordat het live gaat: de server wist oude bestanden niet."""
import re,sys,pathlib
W=pathlib.Path(__file__).resolve().parent.parent
D={}; fout=[]; klaar=[]
def lees(p):
    if p not in D: D[p]=(W/p).read_bytes().decode('utf-8')
    return D[p]
def ruil(p,oud,nieuw,naam,n=1):
    t=lees(p)
    if t.count(nieuw)>=1 and t.count(oud)-(nieuw.count(oud)*t.count(nieuw))==0: klaar.append(naam+': stond er al'); return
    if t.count(oud)!=n: fout.append('%s: %d keer gevonden in %s, verwacht %d'%(naam,t.count(oud),p,n)); return
    D[p]=t.replace(oud,nieuw); klaar.append(naam+': %d keer'%n)
ERF=""" [307.7,'scout','Verkoopt iemand eten bij de poort van deze binnenplaats?','Does anyone sell food at the gate of this compound?',[L('Ja, bijna elke dag','Yes, almost every day'),L('Ja, soms','Yes, sometimes'),L('Nee, maar iemand wil wel beginnen','No, but someone would like to start'),L('Nee','No'),AN],{i:L('Iemand die binnen kookt en buiten verkoopt, telt ook mee. Zeg altijd: er is niets toegezegd.','Someone who cooks inside and sells outside counts too. Always say: nothing has been promised.')}],
 [307.8,'scout','Heeft iemand op de binnenplaats een rijstkoker die bijna nooit aanstaat?','Does anyone in the compound have a rice cooker that is hardly ever used?',[L('Ja, één','Yes, one'),L('Ja, twee of meer','Yes, two or more'),L('Nee','No'),L('Weet ik niet','I do not know'),AN]],
"""
def main(a):
    I='index.html'; v=re.search(r'snel\.js\?v=([0-9.]+)',lees(I)); V=v.group(1) if v else None
    if not V: fout.append('versienummer niet gevonden')
    # 1. weekprijs: maand x 12 : 52 in plaats van maand : 4. Eerst de rekencontrole van de site zelf, anders geeft die alarm.
    ruil(I,'ok("Betaling per week = maand ÷ 4 ("+o.x.nl+")",near(o.x.p/4*4,o.x.p,1e-9))','ok("Betaling per week = maand × 12 ÷ 52 ("+o.x.nl+")",near(o.x.p*12/52*52,o.x.p*12,1e-6))','rekencontrole')
    n=lees(I).count('x.p/4')
    if n not in (0,12): fout.append('weekprijs: %d keer x.p/4, verwacht 12 of 0'%n)
    else: D[I]=lees(I).replace('x.p/4','x.p*12/52'); klaar.append('weekprijs in teksten: %d keer'%n)
    ruil(I,"mw=(x,k)=>mg(x/4,'koken',k,_wk)","mw=(x,k)=>mg(x*12/52,'koken',k,_wk)",'weekprijs prijslijst')
    ruil(I,"mg(0.02*365/12/4,'koken'","mg(0.02*365/52,'koken'",'weekprijs stalen pan')
    # 2. knoppen
    m=re.findall(r'<script src="modules\.js\?v=[0-9.]+"></script>',lees(I))
    if 'kraam/knop.js' in lees(I): klaar.append('knop: stond er al')
    elif len(m)!=1: fout.append('knop: regel van modules.js %d keer gevonden'%len(m))
    else: D[I]=lees(I).replace(m[0],m[0]+'\n<script defer src="kraam/knop.js?v=%s"></script>'%V); klaar.append('knop: 1 regel erbij')
    MA='window.HE_MOD={\n'
    if ' kraam:{' in lees('modules.js'): klaar.append('modules.js: stond er al')
    else: ruil('modules.js',MA,MA+" kraam:{aan:1,sinds:'%s',naam:'Eten verkopen: de weg naar de rekenpagina voor de eerste eetkraam',soort:'schakelaar'},\n"%V,'modules.js')
    # 3. teller: pas nu, anders telt de pagina als startscherm
    ruil('teller.js',r"/\/bedrijven\//.test(pad) ? 'bedrijven' :",r"/\/bedrijven\//.test(pad) ? 'bedrijven' : /\/kraam\//.test(pad) ? 'kraam' :",'teller.js')
    ruil('wash/teller.php',"'bedrijven' => 'Pagina voor bedrijven']","'bedrijven' => 'Pagina voor bedrijven', 'kraam' => 'Eten verkopen: rekenpagina']",'teller.php scherm')
    ruil('wash/teller.php',"'bedrijven' => 'Pagina voor bedrijven geopend']","'bedrijven' => 'Pagina voor bedrijven geopend', 'kraam' => 'Eten verkopen geopend']",'teller.php bezoek')
    if '../teller.js' in lees('kraam/index.html').split('</style>')[1]: klaar.append('teller op kraam: stond er al')
    else: ruil('kraam/index.html','</script>\n</body>','</script>\n<script src="../teller.js?v=%s"></script>\n</body>'%V,'teller op kraam')
    # 4. volgorde (akkoord John 25-12-2026, met zijn aanvulling: beginnen met wat de mensen daar interessant vinden)
    if 1:
        ruil(I,'Koken begint 3 maanden nadat de eerste wasmachine goed draait. Een volgend apparaat komt pas als het vorige goed loopt.','Koken mag eerder beginnen dan wassen met een machine. Een Alles-Koker kost veel minder om te bouwen, dus daarmee leren we elkaar kennen. We beginnen met wat de mensen op die plek zelf het interessantst vinden. Een volgend apparaat komt pas als het vorige goed loopt.','volgorde NL')
        ruil(I,'Cooking starts 3 months after the first washing machine runs well. A next device only comes when the previous one works well.','Cooking may start before washing with a machine. An All-Cooker costs much less to build, so it is how we get to know each other. We start with what the people in that place find most interesting. A next device only comes when the previous one works well.','volgorde EN')
    # 5. twee vragen erbij in de erf-tip (akkoord John 25-12-2026), voor de laatste vraag over de wijk
    if "[307.7,'scout'" in lees(I): klaar.append('erf-tip: stond er al')
    else: ruil(I," [308,'scout','In welke wijk ligt de binnenplaats?",ERF+" [308,'scout','In welke wijk ligt de binnenplaats?",'erf-tip')
    # 6. tekeningen in de prijslijst (akkoord John 25-12-2026)
    ruil(I,"st)=>'<tr><td><b>'+title+'</b><br>'+(st&&window.HE_STAND","st,pl)=>'<tr><td>'+(window.HE_PRIJS?window.HE_PRIJS(pl||st):'')+'<b>'+title+'</b><br>'+(st&&window.HE_STAND",'prijslijst')
    ruil(I,'"dapɛn biara kuruwa biara")))','"dapɛn biara kuruwa biara")),"","pan")','prijslijst stalen pan')
    if 'kraam/prijs.js' in lees(I): klaar.append('prijs.js: stond er al')
    elif 'kraam/knop.js' in lees(I): D[I]=re.sub(r'(<script defer src="kraam/knop\.js\?v=[0-9.]+"></script>)',lambda m:m[1]+'\n<script defer src="kraam/prijs.js?v=%s"></script>'%V,lees(I),count=1); klaar.append('prijs.js: 1 regel erbij')
    if fout: print('GESTOPT, er is niets veranderd:'); print('\n'.join(' - '+x for x in fout)); return 1
    print('\n'.join(' - '+x for x in klaar)); uit=[p for p,t in D.items() if t.encode('utf-8')!=(W/p).read_bytes()]
    if '--doe' in a:
        for p in uit: (W/p).write_bytes(D[p].encode('utf-8'))
    print(('Klaar. Veranderd: ' if '--doe' in a else 'Alles klopt. Te veranderen: ')+(', '.join(uit) or 'niets')); return 0
if __name__=='__main__': sys.exit(main(sys.argv[1:]))
