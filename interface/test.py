#!/usr/bin/env python3
"""Test na het koppelen. Nodig: playwright met chromium.
   Start twee servers: de live-versie zonder deze map op 8811, de gekoppelde versie op 8812 (python3 -m http.server).
   python3 interface/test.py     Alles goed = elke regel begint met GOED."""
from playwright.sync_api import sync_playwright
import re
TXT="""()=>{const w=document.createTreeWalker(document.body,NodeFilter.SHOW_TEXT),r=[];while(w.nextNode()){const n=w.currentNode,e=n.parentElement;if(!e||e.closest('script,style,noscript,#hep,.hep-meer,.hop,.hop-h,.hop-l,#johnbar,.tts-wrap,.w30list'))continue;const s=n.textContent.replace(/\\s+/g,' ').trim();if(s)r.push(s)}return r.sort()}"""
KN="[...document.querySelectorAll('.book button')].filter(e=>e.checkVisibility()).length"
START="""()=>{const w=__wash,s=w.state();w.activate('scout');Object.assign(s,{role:'scout',blok:'scout',saved:null,skip:{},open:{267:'AB12'},editRij:undefined,mLock:undefined,t0:Date.now(),fromDC:'DC-T2',dcDeel:'compound',startRij:267,a:{244:0,267:0}});w.render()}"""
fout=0
def zeg(ok,t):
    global fout; fout+=0 if ok else 1; print('GOED ' if ok else 'FOUT ',t,flush=True)
with sync_playwright() as p:
    b=p.chromium.launch()
    def pag(port,taal='nl',prof=None,h='',w=360,hg=740):
        c=b.new_context(viewport={'width':w,'height':hg},is_mobile=w<1000,has_touch=w<1000,service_workers='block'); c.add_init_script("localStorage.setItem('he_telniet','1');localStorage.setItem('he_lang','%s');%s"%(taal,"localStorage.setItem('he_profiel_v1',JSON.stringify({v:1,h:'%s',l:%d,c:'auto',k:1}));localStorage.setItem('he_lees_v1',JSON.stringify({t:%d,q:1}))"%(prof[0],prof[1],1 if prof[1] else 0) if prof else '')); pg=c.new_page(); pg.fout=[]; pg.on('pageerror',lambda e:pg.fout.append(str(e)[:120])); pg.goto(f'http://127.0.0.1:{port}/index.html{h}'); pg.wait_for_timeout(1500); pg.evaluate("document.getElementById('johnbar')?.remove()"); return c,pg
    c,pg=pag(8811); R=pg.evaluate("Object.keys(__heRouter.routes)"); c.close()
    for t in('nl','en','fr'):
        n,anders=0,[]
        for r in R:
            for keer in range(3): # sommige schermen tellen of wisselen zelf: pas na drie keer anders is het echt anders
                x=[]
                for port in(8811,8812):
                    c,pg=pag(port,t,('vol',0),'#'+r); x.append([re.sub(r'\d\d:\d\d|(Speler|Player|Joueur) \d+|^0 pt$','',q) for q in pg.evaluate(TXT)]); e=pg.fout[:1]
                    c.close()
                if e: anders.append(r+' '+e[0])
                if x[0]==x[1]: break
            else: anders.append(r)
            n+=len(x[0])
        zeg(not anders,f'{t}: {n} teksten en bedragen op {len(R)} schermen gelijk {anders}')
    for h,mx in(('rustig',8),('gewoon',12)):
        c,pg=pag(8812,'nl',(h,0)); a=pg.evaluate(KN); zeg(a<=mx+1 and not pg.fout,f'stand {h}: {a} knoppen'); pg.tap('#hep-meer1'); pg.wait_for_timeout(200); zeg(pg.evaluate("document.querySelector('#intro').checkVisibility()&&document.querySelector('#hecontact').checkVisibility()"),f'stand {h}: Meer laat de rest zien'); c.close()
    c,pg=pag(8812,'es',('rustig',0)); zeg(not pg.evaluate("document.documentElement.hasAttribute('data-scherm')"),'Spaans (nog niet vertaald): scherm zoals het was'); c.close()
    for w,hg in((320,568),(360,640),(412,915),(740,360),(768,1024),(1366,768)):
        s=[]
        for h in('rustig','gewoon','vol'):
            for l in(0,2):
                c,pg=pag(8812,'nl',(h,l),'',w,hg); s.append(pg.evaluate("document.documentElement.scrollWidth-innerWidth")); c.close()
        zeg(max(s)<=0,f'{w} bij {hg}: niets schuift opzij')
    for l,een in(('nl','45 stappen'),('en','45 steps'),('fr','45 pas')):
        c,pg=pag(8812,l,None,'#data-collector/kumasi'); pg.evaluate("[...document.querySelectorAll('button')].find(b=>/naar de vragen|questions/i.test(b.textContent)&&b.checkVisibility())?.click()"); pg.wait_for_timeout(500); pg.evaluate(START); pg.wait_for_timeout(400)
        zeg(pg.evaluate("document.documentElement.dataset.oppad==='1'&&!!document.querySelector('.hop-h')&&Math.min(...[...document.querySelectorAll('#washwrap .opts button')].map(e=>e.getBoundingClientRect().height))>=56"),l+': op pad heeft grote knoppen en hulp'); pg.query_selector_all('#washwrap .opts button')[-1].tap(); pg.wait_for_timeout(400); i=pg.query_selector('#washwrap input.iv73in'); zeg(bool(i),l+': Zelf invullen geeft een invulvak')
        if i: i.fill('45'); pg.wait_for_timeout(100); zeg(pg.evaluate("__wash.state().open[268]")=='45' and pg.evaluate("document.querySelector('.hop-e').textContent")==een,l+': het getal is bewaard, met de eenheid')
        zeg(not pg.fout,l+': geen fouten in de browser'); c.close()
    b.close()
print('KLAAR' if not fout else f'{fout} keer FOUT')
