"""python3 tests/alles.py [--snel] [--fotos MAP]. Linux, PHP en Playwright."""
import argparse
import ctypes
import errno
import itertools
import json
import re
import shutil
import socket
import subprocess
import sys
import time
from collections import defaultdict
from contextlib import contextmanager
from pathlib import Path
from urllib.parse import unquote, urlsplit

from playwright.sync_api import Error, sync_playwright

ROOT = Path(__file__).resolve().parents[1]
TALEN = ('nl', 'en', 'fr', 'es', 'sw')
FOUTEN = defaultdict(list)


def fout(plek, melding):
    FOUTEN[(str(melding).strip() or 'onbekende fout').splitlines()[0][:155]].append(str(plek))


def geen_verbind(server=False):
    """Linux seccomp, ook voor subprocessen van PHP. De server mag wel luisteren."""
    lib = ctypes.CDLL('libseccomp.so.2')
    lib.seccomp_init.restype = ctypes.c_void_p
    ctx = ctypes.c_void_p(lib.seccomp_init(0x7fff0000))  # SCMP_ACT_ALLOW
    blokkade = [b'connect', b'io_uring_setup']
    if not server:
        blokkade += [b'socket', b'sendto', b'sendmsg', b'sendmmsg']
    for naam in blokkade:
        nr = lib.seccomp_syscall_resolve_name(naam)
        if nr < 0 or lib.seccomp_rule_add(ctx, 0x50000 | errno.EPERM, nr, 0):
            raise RuntimeError('Netwerkfilter mislukt')
    if lib.seccomp_load(ctx):
        raise RuntimeError('Netwerkfilter niet actief')


def regel9():
    """Meld nieuwe en veranderde regels, ook bij gelijkblijvend aantal."""
    import hashlib
    from collections import Counter
    bestand = ROOT / 'tests' / 'regel9.txt'
    bekend = Counter(bestand.read_text().splitlines())
    patroon = re.compile(r'(?:innerHTML|outerHTML|srcdoc)\s*\+?=(?!=)|insertAdjacentHTML\s*\(|document\.writeln?\s*\(|createContextualFragment\s*\(')
    paden = [ROOT / 'index.html', ROOT / 'interface/lezen.js']
    for mapnaam in ('runners', 'lifestyle', 'posts', 'games', 'beheer'):
        paden.extend(p for p in (ROOT / mapnaam).rglob('*') if p.suffix in ('.html', '.js', '.mjs'))
    for pad in sorted(paden):
        for nr, regel in enumerate(pad.read_text().splitlines(), 1):
            if patroon.search(regel):
                sleutel = str(pad.relative_to(ROOT)) + ' ' + hashlib.sha256(re.sub(r'([?&]v=)\d+\.\d+', r'\1#', regel.strip()).encode()).hexdigest()[:16]
                bekend[sleutel] -= 1
                if bekend[sleutel] < 0:
                    fout(f'{pad.relative_to(ROOT)}:{nr}', 'Controleer regel 9 van AGENTS.md')


def php():
    bestanden = sorted(ROOT.rglob('*.php'))
    # tests/ en server/ gaan niet naar de website: code op de site mag daar niets uit lezen.
    for pad in bestanden:
        if pad.relative_to(ROOT).parts[0] not in ('tests', 'server') and re.search(r"['\"]/?(?:\.\./)*(?:tests|server)/", pad.read_text()):
            fout(str(pad.relative_to(ROOT)), 'Leest uit tests/ of server/, die map staat niet op de website')
    tests = [p for p in bestanden if ROOT / 'tests' in p.parents]
    for vlag, groep in [(['-l'], bestanden), ([], tests)]:
        for pad in groep:
            try:
                r = subprocess.run(['php', *vlag, str(pad)], cwd=ROOT, timeout=30,
                                   preexec_fn=geen_verbind, capture_output=True, text=True)
                if r.returncode or r.stderr or re.search(r'(?m)^(Warning|Fatal error|Parse error):', r.stdout):
                    fout(pad.relative_to(ROOT), (r.stderr or r.stdout).strip() or f'exit {r.returncode}')
            except subprocess.TimeoutExpired:
                fout(pad, 'PHP duurde langer dan 30 seconden')
    print(f'PHP {len(bestanden)} bestanden, {len(tests)} tests', flush=True)


@contextmanager
def server(root=ROOT):
    with socket.socket() as s:
        s.bind(('127.0.0.1', 0))
        adres = '127.0.0.1:' + str(s.getsockname()[1])
    with subprocess.Popen(['php', '-S', adres], cwd=root, stderr=subprocess.DEVNULL,
                          preexec_fn=lambda: geen_verbind(server=True)) as proc:
        try:
            for _ in range(100):
                if proc.poll() is not None:
                    raise RuntimeError('PHP-server gestopt')
                try:
                    with socket.create_connection(('127.0.0.1', int(adres.split(':')[1])), .1):
                        break
                except OSError:
                    time.sleep(.025)
            yield 'http://' + adres
        finally:
            proc.terminate()


METING = """() => {
 const fouten = [], breedte = innerWidth;
 const zichtbaar = e => e.checkVisibility({opacityProperty:true,visibilityProperty:true})
    && e.offsetWidth > 1 && e.offsetHeight > 1;
 const naam = e => e.id || e.className || e.innerText?.trim().slice(0,30) || e.tagName;
 if (document.documentElement.scrollWidth > breedte)
   fouten.push('pagina te breed ' + document.documentElement.scrollWidth);
 const paneel = ['#earncity','#panelfocus','#sitekaart'].map(s=>document.querySelector(s))
   .find(e=>e && zichtbaar(e)) || document.body;
 for (const e of paneel.querySelectorAll('button, [role=button], a.btn, a.advbtn, a.r2btn, a.pil, summary, input[type=submit], input[type=button], label.btn, h1,h2,h3,p,img,table,input,select,textarea')) {
   if (!zichtbaar(e)) continue;
   const r=e.getBoundingClientRect();
   if (e.matches('button,[role=button],a,summary,input[type=submit],input[type=button],label.btn') && r.height < 43.99)
     fouten.push('knop ' + naam(e) + ' ' + r.height.toFixed(1) + 'px');
   if (r.left < -1 || r.right > breedte+1) {
     let ouder=e.parentElement;
     while(ouder && getComputedStyle(ouder).overflowX==='visible') ouder=ouder.parentElement;
     if(!ouder || ouder===document.body || ouder===document.documentElement)
       fouten.push('buiten rand ' + naam(e));
   }
 }
 if (breedte===1460 && document.querySelector('#start3')?.offsetWidth && !location.hash) {
   const vakken = document.querySelectorAll('#voorjou,#stijlkaart,#pasaan,#intro,#hep-meer1,#hecontact,.he-contact-card,#heposts,.hep-kaart,.voetregel');
   for (const e of [...vakken].filter(zichtbaar)) {
     const r=e.getBoundingClientRect();
     if (Math.abs(r.left+r.width/2-breedte/2)>2) fouten.push('uit het midden: '+naam(e));
   }
   if ([...document.querySelectorAll('a[href*="privacy/"]')].filter(zichtbaar).length!==1)
     fouten.push('Privacy niet precies één keer zichtbaar');
   for (const e of document.querySelectorAll('.book :is(div,section,article,details,aside,p)')) {
     if (!zichtbaar(e) || e.closest('button,a,[role=button]')) continue;
     const s=getComputedStyle(e);
     if (s.backgroundColor==='rgba(0, 0, 0, 0)' && !parseFloat(s.borderLeftWidth)) continue;
     const r=e.getBoundingClientRect(), tekst=document.createRange(), boom=document.createTreeWalker(e,NodeFilter.SHOW_TEXT);
     for (let n=boom.nextNode(); n; n=boom.nextNode()) {
       if (!n.data.trim() || n.parentElement.closest('button,a,svg,[role=button]') || !n.parentElement.checkVisibility()) continue;
       tekst.selectNodeContents(n);
       if ([...tekst.getClientRects()].some(t=>t.width && Math.min(t.left-r.left,r.right-t.right,t.top-r.top,r.bottom-t.bottom)<12)) {
         fouten.push('tekst tegen rand: '+naam(e)); break;
       }
     }
   }
 }
 return [fouten,paneel.innerText,[...paneel.querySelectorAll('a[href]')].filter(zichtbaar).map(a=>a.href)];
}"""


def meet(p, plek, woorden):
    p.evaluate('() => document.fonts.ready.then(()=>true)')
    fouten, tekst, links = p.evaluate(METING)
    if not tekst.strip():
        fout(plek, 'leeg scherm')
    for melding in set(fouten):
        fout(plek, melding)
    for woord in set(woorden.findall(tekst)):
        fout(plek, 'verboden woord ' + woord)
    for href in set(links):
        url = urlsplit(href)
        if url.netloc not in (urlsplit(p.url).netloc, 'happyelectra.africa', 'www.happyelectra.africa'):
            continue
        pad = ROOT / unquote(url.path).lstrip('/')
        if pad.is_dir():
            pad /= 'index.html'
        if not pad.is_file():
            fout(plek, 'dode link ' + url.path)
        elif url.fragment and url.path == urlsplit(p.url).path:
            ok = p.evaluate("""h=>!!(document.getElementById(h)||document.getElementsByName(h).length
                ||window.__heRouter?.isRole?.(h) || window.__heRouter?.routes?.[h]
                ||(h==='donate' && window.__heRouter?.isRole('give-nl'))
                ||(h==='contact' && document.querySelector('#contactjump'))
                ||(h==='film' && window.__openFilm))""", unquote(url.fragment))
            if not ok:
                fout(plek, 'onbekend anker #' + url.fragment)


@contextmanager
def pagina(browser, basis, geval, plaats, taak=False, touch=False):
    breed, taal, thema, terug = geval
    ctx = browser.new_context(viewport={'width': breed, 'height': 844}, locale=taal, has_touch=touch,
                              color_scheme=thema, service_workers='block')
    ctx.set_default_timeout(10000)

    def filter_url(route):
        req = route.request
        pad = unquote(urlsplit(req.url).path).lower()
        if not req.url.startswith(basis + '/'):
            route.fulfill(status=204)
        elif '.php' in pad or req.method != 'GET' or pad.startswith('/wash/'):
            route.fulfill(json={'ok': True, 'binnen': False, 'start': False})
        else:
            route.continue_()

    ctx.route('**/*', filter_url)
    ctx.route_web_socket('**/*', lambda ws: ws.close())
    data = {'electraTheme': thema}
    if terug:
        data.update(wash_visitor_code='"TST1"', he_prof_v1=json.dumps(
            dict(a=1, n=15, l=2, k=dict(prijs=6, lopen=4, eten=3, drie=2))))
    if taak:
        data.update(wash_scoutcode='"TST1"', wash_wijk='"Test"')
    ctx.add_init_script('Object.assign(localStorage,' + json.dumps(data) + ')')
    p = ctx.new_page()
    p.on('pageerror', lambda e: fout(plaats[0], 'JavaScript ' + str(e)))
    p.on('console', lambda m: fout(plaats[0], 'console ' + m.text) if m.type == 'error' else None)
    p.on('requestfailed', lambda r: fout(plaats[0], f'{r.failure} {urlsplit(r.url).path}')
         if r.url.startswith(basis+'/') and r.failure != 'net::ERR_ABORTED' else None)
    p.on('response', lambda r: fout(plaats[0], f'{r.status} {urlsplit(r.url).path}') if r.status >= 400 else None)
    try:
        yield p
    finally:
        ctx.close()


def losse_iconen(browser, basis):
    plek = ['Losse pagina']
    with pagina(browser, basis, (1280,'nl','light',False), plek) as p:
        for pad in sorted(ROOT.rglob('*.html')):
            if 'startknop.js' not in pad.read_text(encoding='utf-8',errors='replace'):
                continue
            plek[0] = str(pad.relative_to(ROOT))
            p.goto(basis+'/'+plek[0], wait_until='domcontentloaded')
            p.locator('#he-start svg').wait_for(state='attached')
            # De machinebeelden, vaktekeningen, maan en filmbeelden zijn illustraties.
            for icoon in p.evaluate("""() => [...document.querySelectorAll(
                ':is(button,[role=button],a.btn,#he-startrij a) :is(svg,img,.hico)'
            )].filter(e=>!e.matches('img[src^="img/3d/"],img[width="96"][height="52"],.maanvak .mgroot,svg[viewBox="0 0 340 540"]')
              && e.getBoundingClientRect().width>60).map(e=>e.outerHTML.slice(0,90))"""):
                fout(plek[0], 'icoon breder dan 60 px '+icoon)


def tablet(browser, basis, fotos):
    for taal in TALEN:
        plek = ['Tablet ' + taal]
        with pagina(browser, basis, (1040, taal, 'light', False), plek) as p:
            p.add_init_script("speechSynthesis.getVoices=()=>['nl','en','fr','es','sw'].map(lang=>({lang}))")
            p.goto(f'{basis}/?lang={taal}', wait_until='domcontentloaded')
            p.locator('#eerst').click()
            p.locator('.tts-start .tts-btn').wait_for()
            for w in (600, 800, 1040, 1280, 1340):
                plek[0] = f'Tablet {taal} {w}'
                p.set_viewport_size(dict(width=w, height=960))
                for melding in p.evaluate(r"""() => {
                    const fouten=[], grootte=s=>getComputedStyle(document.querySelector(s)).fontSize;
                    if(grootte('.hsrij a')!==grootte('#hskies')) fouten.push('ongelijke letters');
                    if(!document.querySelector('.tts-start .tts-btn .hico').offsetWidth) fouten.push('geen luidspreker');
                    for(const b of document.querySelectorAll('button,.hsrij a')){
                        if(!b.offsetWidth) continue;
                        const walker=document.createTreeWalker(b,NodeFilter.SHOW_TEXT), r=new Range();
                        for(let n; n=walker.nextNode();){
                            if(parseFloat(getComputedStyle(n.parentElement).fontSize)===0) continue;
                            for(const m of n.data.matchAll(/[\p{L}\p{M}]+/gu)){
                                r.setStart(n,m.index); r.setEnd(n,m.index+m[0].length);
                                if(new Set([...r.getClientRects()].filter(x=>x.width).map(x=>x.top)).size>1)
                                    fouten.push('afgebroken woord '+m[0]);
                            }
                        }
                    }
                    return fouten;
                }"""):
                    fout(plek[0], melding)
                if fotos and taal=='nl' and w==1040:
                    p.screenshot(path=fotos/'tablet.png')


def schermen(browser, basis, geval, woorden, fotos):
    breed, taal, thema, terug = geval
    label = f'{breed}-{taal}-{thema}-' + ('terug' if terug else 'nieuw')
    plek = [label]
    with pagina(browser, basis, geval, plek) as p:
        for naam, pad, selector in [
            ('start', '/', '#start3' if terug else '#eerst'), ('contact', '', '#hecontact'),
            ('taken', '#earn', '#earncity'), ('rondkijken', '#look-around', 'body.hf-meer'),
            ('doneren', '#donate', '#roledia'), ('privacy', '/privacy/', '#taalknop'),
            ('voeding', '/lifestyle/', '#app'), ('lopen', '/runners/', '#app'),
            ('werkplaats', '/beheer/', 'input[type=password]')]:
            plek[0] = label + '/' + naam
            try:
                if pad.startswith('/'):
                    p.goto(f'{basis}{pad}?lang={taal}', wait_until='domcontentloaded')
                elif pad:
                    p.evaluate('h=>location.hash=h', pad)
                else:
                    p.locator('#contactjump').click()
                p.locator(selector).first.wait_for()
                # Werkplaats heeft alleen een Nederlandstalig inlogscherm.
                if naam != 'werkplaats':
                    p.wait_for_function('t => document.documentElement.lang === t', arg=taal)
                    actief = p.evaluate('''() => document.documentElement.dataset.theme ||
                        (matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light')''')
                    if actief != thema:
                        fout(plek[0], 'onverwacht thema ' + actief)
                p.wait_for_timeout(200)
                meet(p, plek[0], woorden)
                if fotos and naam == 'start':
                    p.screenshot(path=fotos / (label+'.png'))
                if naam == 'start' and not terug:
                    if p.locator('button:visible').count() > 8:
                        fout(label, 'meer dan acht knoppen bij aankomst')
                    p.locator('#regio2step .r2btn').last.click()
                    p.locator('#schrijf').wait_for()
                    if p.locator('button:visible').count() > 9:
                        fout(label, 'meer dan negen knoppen voor Nederland')
                    for w, h in [(800,1280), (1280,800)]:
                        p.set_viewport_size(dict(width=w, height=h))
                        if not p.evaluate("""() => [...document.querySelectorAll('#welkom .actie')].filter(e=>{
                            const r=e.getBoundingClientRect();return r.height>=44 && r.top>=0 && r.bottom<=innerHeight
                        }).length===4"""):
                            fout(label, f'vier keuzes niet in beeld bij {w}×{h}')
                    p.set_viewport_size(dict(width=breed, height=844))
                    meet(p, label+'/nederland', woorden)
                    if fotos:
                        p.screenshot(path=fotos / (label+'-nl.png'))
                    p.locator('#plek').click()
                    p.locator('#eerst').click()
                    p.locator('#voorouderen').wait_for()
                    meet(p, label+'/rondkijken', woorden)
                    p.set_viewport_size(dict(width=390, height=844))
                    if not p.evaluate("""() => {
                        const y=['lang-toggle','contactjump','zoekknop','snelset']
                            .map(id=>document.getElementById(id).getBoundingClientRect().top);
                        return Math.max(...y)-Math.min(...y)<2 && !document.getElementById('themaseg').offsetWidth
                    }"""):
                        fout(label, 'bovenste knoppen na Eerst rondkijken')
                    p.locator('#regio2step .r2btn').first.click()
                    p.locator('[data-stad=kigali]').wait_for()
                    p.set_viewport_size(dict(width=360,height=640))
                    if not p.evaluate("""() => {
                        const steden=[...document.querySelectorAll('#keuzes [data-stad]')];
                        return steden.length===8 && steden.every(b=>{
                            const r=b.getBoundingClientRect();
                            return r.top>=0 && r.bottom<=640 && r.height>=44;
                        })
                    }"""):
                        fout(label, 'acht steden niet in beeld bij 360×640')
                    if fotos:
                        p.screenshot(path=fotos/(label+'-steden.png'))
                    p.click('[data-stad=kigali]')
                    p.locator('[data-keuze=more]').wait_for()
                    for w in (320,360,390,800,1280,breed):
                        p.set_viewport_size(dict(width=w,height=844))
                        meet(p,label+f'/kigali-{w}',woorden)
                    if fotos:
                        p.screenshot(path=fotos/(label+'-kigali.png'),full_page=True)
                    p.click('[data-keuze=more]')
                    for w,h in [(600,960),(800,1280),(1280,800),(1340,800)]:
                        p.set_viewport_size(dict(width=w, height=h))
                        # Meer is al geopend. De rollen staan hier direct in beeld.
                        p.locator('#rolegroups').wait_for()
                        if not p.evaluate("""() => {
                            const [start,vraag,...rest]=['#start3','#regio2step','#filmbtn','#start3 .rij',
                                '#rolegroups','#heposts'].map(s=>document.querySelector(s).getBoundingClientRect());
                            return document.documentElement.scrollWidth<=innerWidth &&
                              (innerWidth<900 ? [vraag,...rest].every(r=>Math.abs(r.width-start.width)<=2 &&
                               Math.abs(r.x-start.x)<=2) : Math.abs(start.top-vraag.top)<=2 && vraag.left>=start.right)
                        }"""):
                            fout(label, f'indeling bij {w}×{h}')
                    p.set_viewport_size(dict(width=breed, height=844))
                if naam == 'start' and p.locator('[href*="scenarios"],[data-route*="scenarios"]').count():
                    fout(plek[0], 'ontwerpen staan buiten Wassen op start')
                if naam == 'start' and breed == 1460:
                    if terug:
                        p.locator('#voorjou').wait_for()
                        p.locator('#lijstinstel').click()
                        if fotos:
                            p.locator('#voorjou').screenshot(path=fotos/(label+'-lijst.png'))
                        p.locator('#lijstinstel').click()
                    meer = p.locator('#hep-meer1')
                    if meer.is_visible():
                        meer.click()
                        p.locator('.he-contact-card').wait_for()
                        meet(p, plek[0] + '/meer', woorden)
                        meer.click()
            except Error as e:
                fout(plek[0], f'{selector} {e}')


def vergelijk_start(browser, basis, fotos, origineel):
    """Bewaar alleen bij de PR foto's van beide versies onder dezelfde omstandigheden."""
    for versie in ('voor', 'na'):
        with pagina(browser, basis, (360,'nl','light',False), [versie]) as p:
            if versie == 'voor':
                p.route(basis+'/?lang=nl', lambda route: route.fulfill(
                    content_type='text/html; charset=utf-8', body=origineel.read_bytes()))
            p.set_viewport_size(dict(width=360, height=640))
            p.goto(basis+'/?lang=nl')
            p.locator('#eerst').wait_for()
            p.screenshot(path=fotos/f'{versie}-start.png')
            p.locator('.r2btn').first.click()
            p.locator('#cityseg' if versie=='voor' else '.stadkeuze').wait_for()
            p.screenshot(path=fotos/f'{versie}-afrika.png')
            p.click('#cityseg [data-c=conakry]' if versie=='voor' else '[data-stad=conakry]')
            p.wait_for_timeout(300)
            p.screenshot(path=fotos/f'{versie}-conakry.png', full_page=True)


def startkeuzes(browser, basis, woorden, fotos):
    # Elke route begint met een leeg profiel. Controleer ook de bestemming na de tweede tik.
    gevallen = [('fr','conakry','startup','begin','#roledia'),
                ('en','nairobi','build',None,'body'),
                ('sw','kigali','machines','wash','#roledia'),
                ('nl',None,'older','opinion','body'),
                ('nl',None,'help','expert','body')]
    for taal, stad, eerste, tweede, doel in gevallen:
        label = 'start-' + (stad or eerste)
        with pagina(browser, basis, (360,taal,'light',False), [label]) as p:
            try:
                p.goto(f'{basis}/?lang={taal}', wait_until='domcontentloaded')
                p.locator('.r2btn').nth(0 if stad else 1).click()
                if stad:
                    p.locator(f'[data-stad={stad}]').click()
                p.locator('#keuzes [data-keuze=startup]' if stad else '#helpen').wait_for()
                if 'Kumasi' in p.inner_text('body'):
                    fout(label, 'verkeerde stad')
                if eerste in ('older','help'):
                    p.click('#oudere' if eerste=='older' else '#helpen')
                else:
                    p.click(f'[data-keuze={eerste}]')
                if tweede:
                    p.locator(f'[data-keuze={tweede}]').wait_for()
                    meet(p,label,woorden)
                    if fotos:
                        p.screenshot(path=fotos/(label+'.png'),full_page=True)
                    p.click(f'[data-keuze={tweede}]')
                pad = {'startup':'#data-collector/conakry','machines':'#wash/kigali',
                       'build':'/bedrijven/','older':'/ouderen/','help':'/experts/'}[eerste]
                p.wait_for_url('**'+pad+'**')
                p.locator(doel).wait_for()
                if 'Kumasi' in p.inner_text('body') or (eerste=='build' and 'stad=nairobi' not in p.url):
                    fout(label, 'verkeerde stad na tweede tik')
            except Error as e:
                fout(label,str(e))
    with pagina(browser, basis, (360,'fr','dark',False), ['direct']) as p:
        try:
            p.goto(basis+'/?lang=fr#enterprise',wait_until='domcontentloaded')
            for pad in ('wash','sewing','cooking','give','build','i-am-data-collector','data-collector','enterprise'):
                p.evaluate('pad=>location.hash=pad',pad)
                p.wait_for_function('pad=>document.body.dataset.deelstart===pad',arg=pad)
                if p.locator('.stadkeuze button:visible').count()!=8:
                    fout('direct',pad+' vraagt niet om een stad')
            p.click('[data-stad=conakry]')
            p.wait_for_url('**#enterprise/conakry')
            p.locator('#roledia').wait_for()
            if 'Kumasi' in p.inner_text('body'):
                fout('direct','Kumasi na keuze Conakry')
        except Error as e:
            fout('direct',str(e))


def aanmelden(browser, basis):
    plek = 'Aanmelden met een eerder ingevuld antwoord'
    with pagina(browser, basis, (390, 'nl', 'light', True), [plek], touch=True) as p:
        p.goto(basis+'/?lang=nl#data-collector/kumasi')
        p.locator('#rdgo').tap()
        q = p.locator('#washwrap')
        # Simuleer een hervatte aanmelding met een bewaard telefoonantwoord.
        p.evaluate('window.__wash.state().a[22]=0')
        for nummer, rij in enumerate([14, 21, 22, 23], 1):
            k = q.locator(f'.knob[data-rij="{rij}"]')
            k.wait_for()
            if q.locator('.wprogtop').inner_text().strip() != f'Vraag {nummer}':
                fout(plek, f'Verwacht vraag {nummer}')
            if rij == 22:
                q.locator('.qnavrow button').last.tap()
            elif rij != 23:
                k.locator('.opts [aria-pressed]').first.tap()


def erftip(browser, basis, breed, hoog, taal, stad='kumasi', poging=0):
    plek = f'Erf-tip {stad} {poging} {breed}×{hoog} {taal}'
    with pagina(browser, basis, (breed, taal, 'light', True), [plek], taak=True, touch=True) as p:
        p.set_viewport_size(dict(width=breed, height=hoog))
        p.goto(f'{basis}/?lang={taal}#i-am-data-collector/{stad}')
        p.locator('#rdgo').tap(timeout=10000)
        q = p.locator('#washwrap')
        def taak(code):
            q.locator('.trow').filter(has=p.locator('.tcode', has_text=re.compile(code+'$'))).tap(timeout=10000)
        taak('DC-T2')
        if q.locator('.tstart').count():
            fout(plek, 'Erf-bezoek open zonder passende tip')
        taak('DC-T0')
        # De juiste kaart moet direct na de tik open zijn, vóór scrollen of wachten.
        if q.locator('.tcompact').filter(has=p.locator('.tcode', has_text=re.compile('DC-T0$'))).locator('.tstart').count() != 1:
            fout(plek, 'Start ontbreekt direct na de tik op Erf-tip')
        omlaag = "window.scrollTo({top:document.body.scrollHeight,behavior:'instant'})"
        p.evaluate(omlaag)
        q.locator('.tstart').tap(timeout=10000)
        for rij in [300,301,302,303,304,305,306,307,307.1,307.5,307.6,307.8,308]:
            k = q.locator(f'.knob[data-rij="{rij}"]')
            k.wait_for()
            if poging:
                p.wait_for_timeout(1500)
            p.evaluate('new Promise(ok=>requestAnimationFrame(()=>requestAnimationFrame(()=>ok())))')
            maten = k.evaluate("""e=>{
                const rect=s=>document.querySelector('#washwrap '+s)?.getBoundingClientRect();
                return [rect('.focusbar').bottom,e.querySelector('.kintro,.ql').getBoundingClientRect().top,
                    e.querySelector('.ql').getBoundingClientRect().bottom,
                    Math.min(innerHeight,rect('.qnavrow button')?.top ?? innerHeight)];
            }""")
            balk, begin, einde, knop = maten
            if begin < balk or einde > knop:
                fout(plek, f'Vraag {rij} buiten beeld {maten}')
            if poging:
                return
            if rij != 308:
                p.evaluate(omlaag)
                k.locator('.opts [aria-pressed]').nth(2 if rij in (303,304,307) else 0).tap(timeout=10000)


def bezoek(p, stad, foto, woorden, plek):
    q = p.locator('#washwrap')
    p.locator('#rdgo').click()
    q.locator('.trow').filter(has=p.locator('.tcode', has_text=re.compile(r'DC-T2$'))).click()
    q.locator('.tstart').click()
    for nr in range(1, 26):
        if q.locator('.save button.primary:visible').count():
            q.locator('.save button.primary:visible').first.evaluate('e=>{e.click();e.click()}')
            break
        k = q.locator('.knob').last
        k.wait_for()
        meet(p, f'{plek}/vraag {nr}', woorden)
        if k.locator('input[type=file]').count():
            if foto:
                k.locator('input[type=file]').set_input_files(ROOT / 'icon-192.png')
            else:
                k.locator('input[type=file] ~ button').first.click()
            q.locator('.save button.primary').first.wait_for()
        elif k.locator('input').count():
            k.locator('input').first.fill('1234')
            k.locator('button.tvbtn').click()
        else:
            k.locator('[aria-pressed]').first.click()
    q.locator('.kgroen h3', has_text='Klaar').wait_for()
    p.wait_for_function("!document.body.classList.contains('kvnieuw')")
    vraag = p.locator('#taakvraag')
    vraag.wait_for()
    meet(p, plek+'/Klaar', woorden)
    if foto:
        vraag.get_by_text('Overslaan').click()
    else:
        with p.expect_request('**/wash/feedback.php') as melding:
            vraag.get_by_text('Ik snapte een vraag niet').click()
        data = melding.value.post_data_json
        if not re.fullmatch('[a-f0-9]{16}', data.pop('id', '')) or data != dict(
                app='taak', taak='DC-T2', stad=stad, antwoord='vraag', taal='nl'):
            fout(plek, 'Onjuiste of extra gegevens in taakmelding')
    vraag.wait_for(state='detached')
    opgeslagen = p.evaluate("""()=>{const lijst=JSON.parse(localStorage.wash_q);if(lijst.length!==1)return lijst.length;const r=lijst[0].rec;
        const a=r.antwoorden.find(x=>x.rij===274);
        return [r.stad,r.ticket,!!a,!!a?.foto]}""")
    if opgeslagen != [stad, 'DC-T2', True, foto]:
        fout(plek, f'onjuist opgeslagen {opgeslagen}')


def prijsproef(browser, basis):
    plek = 'Prijs in Kumasi'
    bron = (ROOT / 'index.html').read_text()
    slot = 'return dcErvenGekozen()<3;'
    if bron.count(slot) != 1:
        fout(plek, 'Controleer het slot van drie binnenplaatsen')
        return
    with pagina(browser, basis, (390, 'nl', 'light', True), [plek], taak=True) as p:
        p.route(basis+'/?lang=nl', lambda r: r.fulfill(
            content_type='text/html', body=bron.replace(slot, 'return false;')))
        p.goto(basis+'/?lang=nl#i-am-data-collector/kumasi')
        try:
            p.locator('#rdgo').click()
            q = p.locator('#washwrap')
            q.locator('.trow').filter(has=p.locator('.tcode', has_text='DC-T5b')).first.click()
            uitleg = q.locator('.marktreis').inner_text()
            if not all(x in uitleg for x in ('Deze ronde', 'Reis naar de markt', 'nog niet', 'twee rondes')):
                fout(plek, 'Ronde of reis ontbreekt voor de start')
            q.locator('.tstart').click()
            rij = q.locator('[data-bom="ZT01.1"]')
            rij.locator('.dcrowhead').click()
            prijs = rij.locator('input[inputmode=decimal]').first
            prijs.fill('20000')
            rij.locator('.dcrowhead').click()
            rij.locator('.dcrowhead').click()
            if prijs.input_value() != '20000':
                fout(plek, 'Concept kwijt')
            vragen = []

            def controle(d):
                vragen.append(d.message)
                if len(vragen) == 1:
                    d.dismiss()
                else:
                    d.accept()

            p.on('dialog', controle)
            p.context.set_offline(True)
            knop = rij.locator('.dcdrawer button.primary').last
            knop.click()
            knop.evaluate('e=>{e.click();e.click()}')
            if len(vragen) != 2 or p.evaluate('JSON.parse(localStorage.wash_q).length') != 1:
                fout(plek, 'Controle of dubbel opslaan mislukt')
            q.locator('.dcrowhead').nth(1).click()
            q.locator('.dcdrawer button.notr').last.click()
            if p.evaluate('JSON.parse(localStorage.wash_q).at(-1).rec.antwoorden[0].voorraad') != 'nee':
                fout(plek, 'Niet gevonden ontbreekt')
            if not p.evaluate('''()=>{
                const r=JSON.parse(localStorage.wash_q).map(x=>x.rec);
                return r.length===2 && r[0].marktreis===30 && !r[1].marktreis &&
                    r.every(x=>x.marktdag===x.einde.slice(0,10));
            }'''):
                fout(plek, 'Offline reis ontbreekt of dubbel')
            p.context.set_offline(False)
            p.wait_for_function('JSON.parse(localStorage.wash_q).every(x=>x.hetzner)')
            if not p.evaluate("""()=>Object.keys(HE_STEDEN.lijst).every(k=>
                Object.entries(HE_STEDEN.taken(k).fee).every(([t,v])=>{
                    const c=__DCSTAD[k], s=HE_STEDEN.lijst[k];
                    if(t==='DC-T5')return c.fee[t]===['a','b','c'].reduce((n,l)=>n+c.fee[t+l],0);
                    if(/^DC-T5[a-d]$/.test(t)){
                        const verschil=c.fee[t]+c.reis-v;
                        return c.reis===Math.ceil((HE_STEDEN.uur(k).vraag+s.vervoer)/s.rond-1e-9)*s.rond
                            && (verschil===0||verschil===s.rond);
                    }
                    return c.fee[t]===v;
                }))"""):
                fout(plek, 'Vergoeding wijkt af van steden.js')
        except Error as e:
            fout(plek, str(e))


def handproef(browser, basis, aan=False):
    # Alleen de lokale browserkopie krijgt een testhaak en eventueel de open stand.
    bron = (ROOT / 'index.html').read_text()
    schakelaar = 'const HANDPROEF_AAN = false;'
    if bron.count(schakelaar) != 1:
        fout('Handproef', 'De handproef moet standaard dicht zijn')
        return
    if aan:
        bron = bron.replace(schakelaar, 'const HANDPROEF_AAN = true;')
    bron = bron.replace('function handproef(', 'window.testKaart=handproef; function handproef(')
    for taal in ((*TALEN, 'tw', 'su') if aan else ('nl',)):
        plek = f'Handproef {taal} {aan}'
        with pagina(browser, basis, (390, taal, 'light', False), [plek]) as p:
            p.route(basis+'/?lang='+taal, lambda r: r.fulfill(content_type='text/html', body=bron))
            p.goto(basis+'/?lang='+taal)
            p.wait_for_function('typeof window.testKaart === "function"')
            if aan and taal in ('fr', 'es', 'sw', 'su'):
                p.wait_for_function('l=>!!window.__TRL?.[l]', arg=taal)
            for breed in (320, 390, 1460):
                p.set_viewport_size({'width': breed, 'height': 844})
                fouten = p.evaluate("""([taal,aan])=>{
                  const steden=Object.keys(HE_STEDEN.lijst);
                  const fouten=steden.length===8?[]:['steden'];
                  for(const stad of steden){
                    const kaart=testKaart(stad,taal);
                    if(!aan){
                      for(const l of ['nl','en','fr','es','sw','tw','su'])
                        if(testKaart(stad,l)) fouten.push(stad+' '+l);
                      continue;
                    }
                    if(!kaart){ fouten.push(stad); continue; }
                    document.body.append(kaart);
                    kaart.open=true;
                    const u=HE_STEDEN.uur(stad);
                    const bedragen=[240*u.vak,110*u.vraag,140*u.vraag];
                    const regels=kaart.querySelectorAll('b');
                    const taalcode=taal==='su'?'fr':taal==='tw'?'en':taal;
                    const veiligheid={nl:'Til nooit',en:'Never lift',fr:'Ne soulevez',es:'Nunca levantes',sw:'Usinyanyue'};
                    if(!kaart.querySelector('strong').textContent.startsWith(veiligheid[taalcode])
                       || !kaart.textContent.includes('18') || kaart.scrollWidth>kaart.clientWidth+1
                       || regels.length!==3 || bedragen.some((v,i)=>!regels[i].textContent.endsWith(
                           HE_STEDEN.lijst[stad].munt+' '+(v/60).toLocaleString(taalcode,{maximumFractionDigits:2}))))
                      fouten.push(stad);
                    kaart.remove();
                  }
                  return fouten;
                }""", [taal, aan])
                if fouten:
                    fout(plek, f'{breed} px {fouten}')
            if taal == 'nl':
                p.evaluate('window.__earnDC()')
                p.locator('[data-earncity=kitale]').first.click()
                p.locator('#roledia:visible').wait_for()
                if p.locator('#roledia #handproef').count() != int(aan):
                    fout(plek, 'Onjuiste zichtbaarheid bij Betaalde taken')


def ontwerpen(browser, basis, woorden, fotos, snel):
    for breed, thema, taal in itertools.product([320, 390, 1300, 1460], ['light', 'dark'], TALEN):
        label = f'ontwerpen {breed} {thema} {taal}'
        with pagina(browser, basis, (breed, taal, thema, False), [label]) as p:
            if breed == 390 and thema == 'light':
                p.goto(f'{basis}/?lang={taal}#wash/kumasi', wait_until='domcontentloaded')
                link = p.locator('#roledia a[href*="scenarios"]')
                link.wait_for()
                meet(p, label+' knop', woorden)
                if fotos and taal == 'nl':
                    link.scroll_into_view_if_needed()
                    p.screenshot(path=fotos/'knop.png')
                link.click()
                p.wait_for_url('**/scenarios/**')
            else:
                p.goto(f'{basis}/scenarios/?lang={taal}')
            if p.locator('meta[name=robots][content*="noindex"]').count():
                fout(label, 'noindex aanwezig')
            if p.locator('html').get_attribute('lang') != taal or p.locator('#home').get_attribute('href') != '../?lang='+taal:
                fout(label, 'taal of teruglink klopt niet')
            steden = p.locator('#stad option').evaluate_all('opts=>opts.map(o=>o.value)')
            if len(steden) != 9:
                fout(label, 'steden ontbreken')
            for stad in (steden[:2] if snel or taal != "nl" else steden):
                p.select_option('#stad', stad)
                for stap in range(1, 10):
                    plek = f'{label} {stad} {stap}'
                    meet(p, plek, woorden)
                    if p.locator('progress').evaluate('e=>[e.value,e.max]') != [stap, 9]:
                        fout(plek, 'onverwachte stap')
                    if 2 <= stap <= 5:
                        link = p.locator('article a.model')
                        doel = f'../3d.html?lang={taal}&ontwerp={"CBAD"[stap-2]}&stad={stad}#was'
                        if link.count() != 1 or link.get_attribute('href') != doel:
                            fout(plek, 'verkeerde 3D-link')
                    if stap in range(2, 8):
                        munt = p.evaluate("s=>s?HE_STEDEN.lijst[s].munt:'€'", stad)
                        if not p.evaluate("""m=>[...document.querySelectorAll('section')].every(s=>
                         s.innerText.includes(t('schatting')) && s.querySelector('small').innerText.includes(t('open',0).split('0').pop())
                         && [...s.querySelectorAll('b')].every(b=>b.textContent.startsWith(m)))""", munt):
                            fout(plek, 'onvolledige schatting')
                    if fotos and breed == 390 and thema == 'light' and not stad and taal == 'nl':
                        p.screenshot(path=fotos/f'ontwerp-{stap}.png', full_page=True)
                    p.locator('#verder').click()
                p.locator('#verder').click()
                p.locator('#terug').click()
                if not p.locator('#terug').is_hidden():
                    fout(label, 'terug werkt niet')


def knoppen3d(browser, basis, snel=True):
    """Ontwerplinks en vrije ruimte, los en in het scherm boven de startpagina (srcdoc)."""
    gevallen = [(390,'nl','light')] if snel else itertools.product((320,390,1300,1460), TALEN, ('light','dark'))
    for los,(breed,taal,thema) in itertools.product((True,False),gevallen):
        label = '3D-knoppen ' + ('los' if los else 'vanaf start')
        label += f' {breed} {taal} {thema}'
        with pagina(browser, basis, (breed, taal, thema, False), [label]) as p:
            p.set_default_timeout(60000)
            p.set_default_navigation_timeout(60000)
            if los:
                p.goto(f'{basis}/3d.html?lang={taal}#was')
                f = p
            else:
                p.goto(f'{basis}/?lang={taal}')
                p.wait_for_function('!!window.__open3d')
                p.evaluate("window.__open3d('was',true)")
                f = p.frame_locator('#d3ov iframe')
            f.locator('#tonexpert').wait_for()
            adressen = []
            if los:
                p.goto(f.locator('#tonexpert').evaluate('e=>e.href'))
                p.locator('#ontwerpen a').first.wait_for()
                adressen = p.locator('#ontwerpen a').evaluate_all('a=>a.map(e=>e.href)')
                if len(adressen) != 6:
                    fout(label, 'ontwerpen en frames bij vakmensen')
                p.goto(f'{basis}/3d.html?lang={taal}#was')
            for adres in [None, *adressen]:
                if adres:
                    p.goto(adres)
                f.locator('#water').wait_for()
                fouten = f.locator('#water').evaluate("""async water=>{
                  const doc=water.ownerDocument, win=doc.defaultView, {Box3,Vector3}=win.THREE, u=win.__UL;
                  const fouten=[], box=p=>new Box3().setFromObject(p);
                  const ontwerp=new URLSearchParams(win.location.search).get("ontwerp")||"C";
                  const i="CBAD".indexOf(ontwerp);
                  if(doc.querySelector("#framekeuze,#tonkeuze>button:not(#erfbeeld)")) fouten.push("ontwerpkeuze op 3D");
                  for(const verwacht of [false,true]){
                    if((water.getAttribute('aria-pressed')==='true')!==verwacht) fouten.push('water '+ontwerp);
                    const delen=win.__PARTS();
                    if(delen.some(p=>p.visible && p.userData.nm.startsWith('Kraan:'))!==verwacht)
                      fouten.push('kraan '+ontwerp);
                    if(doc.documentElement.scrollWidth>win.innerWidth+1) fouten.push('te breed '+ontwerp);
                    water.click();
                  }
                  if(i>1) return fouten;
                  const delen=win.__PARTS(), zoek=n=>delen.find(p=>p.userData.nm.startsWith(n));
                  const scene=delen[0].parent.parent, ton=zoek("Ton 120"), as=new Vector3(0,1,0).applyQuaternion(ton.quaternion);
                  u.open("werk"); u.pauze();
                  if(u.n()!==14) fouten.push("aantal stappen");
                  if(i===0){
                    const meet=n=>box(scene.getObjectByName(n)), pad=meet("deurpad"), deur=meet("voordeur");
                    const put=meet("gruisput"), buis=meet("gesloten-afvoer"), vloer=box(zoek("vloer"));
                    if(deur.max.x-deur.min.x<1000||pad.max.x-pad.min.x<1000) fouten.push("doorgang te smal");
                    pad.max.y=deur.max.y;
                    if(put.min.z-vloer.max.z<5000||put.max.y>=vloer.max.y) fouten.push("afstand of hoogte put");
                    const water=[];
                    scene.traverse(m=>{if(m.name==="watervoorraad") water.push(box(m))});
                    for(const b of [...delen.map(box),...water,put,buis]){
                      if(b.intersectsBox(pad)||b.intersectsBox(deur)) fouten.push("deur of pad bezet");
                    }
                    for(const p of delen.filter(p=>/^snoer[123]/.test(p.userData.nm))){
                      if([buis,put].some(b=>b.intersectsBox(box(p)))) fouten.push("snoer bij afvoer");
                      // Meet per driehoek. Eén doos rond alle bochten omvat ook de ruimte ertussen.
                      const g=p.geometry, positie=g.attributes.position;
                      for(let j=0;j<g.index.count;j+=3){
                        const deel=new Box3();
                        for(let k=j;k<j+3;k++) deel.expandByPoint(
                          new Vector3().fromBufferAttribute(positie,g.index.getX(k)).applyMatrix4(p.matrixWorld));
                        if(water.some(b=>b.intersectsBox(deel))){fouten.push("snoer bij voorraad");break;}
                      }
                    }
                    for(let stap=0;stap<14;stap++){
                      u.zet(stap,.65);
                      await new Promise(r=>win.requestAnimationFrame(r));
                      if(u.huidig()!==stap||!doc.getElementById("ul-tekst").textContent) fouten.push("stap "+stap);
                    }
                  }
                  u.zet(9,1);
                  await new Promise(r=>win.requestAnimationFrame(r));
                  const afstand=(a,b)=>a.distanceToPoint(b.clampPoint(a.getCenter(new Vector3()),new Vector3()));
                  const wielen=delen.filter(p=>p.userData.nm==="aandrijving");
                  if(wielen.length!==i+1||delen.filter(p=>p.userData.nm==="motor").length!==i+1) fouten.push("aantal motoren");
                  for(const w of wielen){
                    const v=w.position.clone().sub(ton.position), s=v.dot(as);
                    if(Math.abs(s)+w.userData.ly/2>ton.userData.ly/2 ||
                       Math.abs(v.addScaledVector(as,-s).length()-(ton.userData.lx+w.userData.lx)/2)>1e-6)
                      fouten.push("aandrijfwiel mist de ton");
                    // Evenwijdige cilinders kunnen elkaar raken als hun loopvlakken te dicht bij elkaar liggen.
                    for(const p of delen){
                      if(p===w||!/^(aandrijving|wiel$|PVC-rib|motor$)/.test(p.userData.nm)) continue;
                      const delta=p.position.clone().sub(w.position), langs=delta.dot(as);
                      if(Math.abs(langs)<=(p.userData.ly+w.userData.ly)/2 &&
                         delta.addScaledVector(as,-langs).length()<=(p.userData.lx+w.userData.lx)/2)
                        fouten.push("aandrijfwiel raakt "+p.userData.nm);
                    }
                  }
                  for(const naam of ["trechter","afvoerbuis"]){
                    const onderdeel=scene.getObjectByName(naam), a=box(onderdeel);
                    a.min.x-=onderdeel.userData.inschuiven;
                    for(const p of delen){
                      const n=p.userData.nm;
                      if(/^(Ton 120|PVC-rib|Deksel|Klemring)/.test(n)) continue;
                      const b=box(p);
                      if(a.intersectsBox(b)||(/^(motor$|aandrijving|snoer)/.test(n)&&afstand(a,b)<100))
                        fouten.push(ontwerp+" "+naam+" bij "+n);
                    }
                  }
                  if(delen.filter(p=>p.userData.nm==="wiel").length!==4) fouten.push("steunwielen");
                  // De kast is om de y-as gedraaid. De hand komt van de +x-kant.
                  const kast=zoek("bedien"), {rood,ring,klep,sl}=kast.knoppen;
                  const fase=(u,a,b)=>Math.max(0,Math.min(1,(u-a)/(b-a)));
                  for(const [stap,t,open] of [[3,0,false],[3,.14,true],[3,.29,true],
                         [4,.7,true],[4,1,false],[6,0,false],[6,1,false],[7,.5,true],[7,1,false]]){
                    kast.stand(stap,t,fase);
                    kast.updateMatrixWorld(true);
                    const knopBox=box(rood), voor=knopBox.max.x;
                    if((klep.rotation.x<0)!==open || stap===3&&sl.rotation.z!==0)
                      fouten.push("klep of sleutel in stap "+stap);
                    if(voor-box(ring).max.x<10) fouten.push("noodstop te laag");
                    const hand=knopBox.clone().expandByScalar(30);
                    hand.min.x=voor+.01; hand.max.x=voor+200;
                    kast.traverseVisible(obj=>{
                      if(!obj.isMesh||obj===rood) return;
                      const grens=box(obj);
                      if(grens.max.x>=voor||grens.intersectsBox(hand))
                        fouten.push("voor de noodstop in stap "+stap);
                      if(!obj.parent.userData.kastNaam||!obj.parent.userData.kastMaat)
                        fouten.push("naam of maat ontbreekt");
                    });
                    for(const p of delen) if(p!==kast&&box(p).intersectsBox(hand))
                      fouten.push("hand raakt "+p.userData.nm);
                  }
                  kast.herstel();
                  const mast=box(zoek("mast"));
                  if(!mast.intersectsBox(box(zoek("bedien").children[0]))||
                     !delen.some(p=>p.userData.nm==="koker"&&mast.intersectsBox(box(p))))
                    fouten.push("kastje los");
                  u.sluit(true);
                  return fouten;
                }""")
                for melding in fouten:
                    fout(label + ' ' + str(adres), melding)


def rondje(browser, basis, snel):
    for breed, taal, thema in itertools.product((320, 390), ['nl'] if snel else TALEN, ['light','dark']):
        plek = f'Nieuw {breed} {taal} {thema}'
        with pagina(browser, basis, (breed, taal, thema, False), [plek]) as p:
            p.goto(f'{basis}/nieuw/index.html?lang={taal}')
            aantal = p.evaluate('HE_NIEUW().length')
            if not aantal:
                fout(plek, 'Geen stappen')
            for stap in range(aantal):
                if stap:
                    p.locator('#verder').click()
                p.wait_for_function("i=>+sessionStorage.he_nieuw_stap===i", arg=stap)
                frame = p.locator('iframe').element_handle().content_frame()
                frame.wait_for_load_state('load')
                for deel in (p, frame):
                    if deel.evaluate('document.documentElement.scrollWidth>innerWidth+1'):
                        fout(plek, f'Stap {stap+1} te breed')


def feedbacklimiet():
    # Alleen een lokale kopie met tijdelijke opslag en zonder alarm.
    from tempfile import TemporaryDirectory
    from http.client import HTTPConnection
    with TemporaryDirectory() as tmp:
        shutil.copy(ROOT/'wash/feedback.php', tmp)
        (Path(tmp)/'alarm.php').write_text(
            '<?php function he_al_map($naam){return __DIR__;} function he_alarm(...$args){}')
        with server(tmp) as url:
            for n in range(1, 22):
                for expert, grens in [(True, 20), (False, 6)]:
                    if n > grens + 1:
                        continue
                    data = dict(id=f'{2*n+expert:016x}', app='hardlopen', soort='idee', tekst='test')
                    if expert:
                        data.update(app='experts', soort='expert', scherm='keuze-4', taal='nl', antwoord=4, rol=1)
                    conn = HTTPConnection(urlsplit(url).netloc, timeout=5)
                    conn.request('POST', '/feedback.php', json.dumps(data))
                    status = conn.getresponse().status
                    conn.close()
                    if status != (200 if n <= grens else 429):
                        fout('feedback', f"{data['app']} bericht {n} gaf {status}")


def zoeken(browser, basis, snel):
    woorden = json.loads((ROOT/'tests/zoekwoorden.json').read_text())
    doelen = {'worktoggle':'#workov','r2werk':'#earncity','ama':'#powerteam[open]',
              'contact':'#hecontact','bi-spel':'#panelfocus #bp-spel','geven':'#roledia','posts':'#heposts > *','app':'#workwrap .opscherm',
              'escape':'#escapebox','paygo':'[data-faq-id=paygo][open]','veilig':'#schokhulp',
              'instellingen':'#snelvak','bi-faq':'#panelfocus #bp-faq','bi-workshops':'#wsov',
              'bi-prijs':'#panelfocus #bp-prijs','handleiding':'#d3ov iframe'}
    geklikt = set()
    for i,(taal,groep) in enumerate(woorden.items()):
        geval = ((320,390,1460,1300,320)[i], taal, ('light','dark')[i%2], False)
        with pagina(browser,basis,geval,['Zoeken '+taal]) as p:
            def open_zoek():
                p.goto(basis+'/?lang='+taal+'&test='+str(time.monotonic()), wait_until='domcontentloaded')
                p.wait_for_function('!!document.querySelector("#zoekknop").onclick')
                p.evaluate('document.querySelector("#zoekknop").click()')
                p.wait_for_function('!!window.HE_ZOEK && !!document.querySelector("#skin")')
            if taal=='nl':
                p.add_init_script("localStorage.setItem('he_stad','kumasi')")
                p.goto(basis+'/privacy/?lang=nl')
                p.click('#he-zoek')
                p.wait_for_function('!!window.HE_ZOEK')
                p.fill('#skin','lagos')
                if 'lagos' in p.locator('.skuit').inner_text().lower():
                    fout('Zoeken','Andere stad gevonden')
            else:
                open_zoek()
            fouten = p.evaluate("""groep=>{
              const inp=document.querySelector('#skin'), fouten=[];
              function zoek(w){
                inp.value=w; inp.dispatchEvent(new Event('input'));
                return Array.from(document.querySelectorAll('.skuit button'),b=>b.dataset.resultaat);
              }
              for(const [doel,rij] of Object.entries(groep)) for(const w of rij.split('|')){
                const hits=zoek(w);
                if(hits[0]!==doel||hits.includes('beheer')||w==='pers'&&hits.includes('hl')||
                   w==='werkplaats'&&hits[1]!=='bi-workshops') fouten.push([w,doel,hits]);
              }
              if(zoek('zxqvzx').join()!=='ama,contact,overzicht') fouten.push('geen resultaat');
              return fouten;
            }""",groep)
            for melding in fouten:
                fout('Zoeken '+taal,str(melding))
            # Hergebruik het geopende scherm in de snelle test. De volledige
            # test klikt elke bestemming één keer aan, ook op losse pagina’s.
            steekproef = ('bi-prijs', 'ama', 'veilig', 'worktoggle', 'ls')[i]
            opnieuw = False
            for doel,rij in groep.items():
                if doel in geklikt or (snel and doel != steekproef):
                    continue
                try:
                    if opnieuw:
                        open_zoek()
                    opnieuw = True
                    p.fill('#skin',rij.split('|')[0])
                    p.locator('.skuit button').first.click()
                    if doel in doelen or doel.startswith('d3-'):
                        p.locator(doelen.get(doel,'#d3ov iframe')).first.wait_for()
                        if doel=='contact':
                            p.wait_for_function('document.querySelector("#hecontact").getBoundingClientRect().top<innerHeight')
                    else:
                        pad={'docent':'workshops/docent.html','ls':'lifestyle/','hl':'runners/'}.get(doel,doel+'/')
                        p.wait_for_url(basis+'/'+pad+'**',wait_until='domcontentloaded')
                    geklikt.add(doel)
                except Error as e:
                    fout('Klik '+taal+' '+doel,str(e)[:160])
    print('Zoeken',sum(len(r.split('|')) for g in woorden.values() for r in g.values()),
          'woorden,',len(geklikt),'bestemmingen',flush=True)


def taalproef(browser, basis, snel):
    schermen_lijst = [('start', '/index.html?lang={L}'), ('3d_was', '/3d.html?lang={L}#was'), ('wasfilm', '/wasfilm.html?lang={L}')]
    if not snel:
        schermen_lijst += [('contact', '/index.html?lang={L}#contact'), ('help', '/index.html?lang={L}#help')]
    vast = {
        'English', 'Español', 'Français', 'Nederlands', 'Susu', 'Swahili', 'Twi',
        'WhatsApp', 'Telegram', 'E-mail', 'Email', 'Contact', 'Normal', 'Letters',
        'Happy Electra', 'Hi Happy Electra', 'https://happyelectra.africa/', 'Fit & Fun',
        'John Loke', 'PayGo', 'Motor 24 V, Ø 100 × 200 mm',
    }
    js = r"""() => {
        const out = [], seen = new Set();
        const w = document.createTreeWalker(document.body, NodeFilter.SHOW_TEXT);
        for (let n; n = w.nextNode();) {
            const el = n.parentElement;
            if (!el || el.closest('#snelkeur,.snelkeur,details.sk,script,style,noscript')) continue;
            const s = getComputedStyle(el);
            if (s.display === 'none' || s.visibility === 'hidden' || el.offsetParent === null) continue;
            const t = n.nodeValue.trim().replace(/\s+/g, ' ');
            if (t.length < 6 || /^[0-9€$£.,:%+\-–—·•|▶▼▲◀✕✓→←()\[\]\/\s]+$/.test(t)) continue;
            if (/^Version\s+\d/.test(t) || /^\((Kenya|Guinea|Uganda|Ghana|Senegal|Nigeria|Rwanda)\)$/.test(t)) continue;
            if (!seen.has(t)) { seen.add(t); out.push(t); }
        }
        return out;
    }"""
    verzameld = {naam: {} for naam, _ in schermen_lijst}
    for taal in ('nl', 'en', 'fr', 'es', 'sw'):
        with pagina(browser, basis, (390, taal, 'light', False), ['Taal ' + taal]) as p:
            for naam, pad in schermen_lijst:
                try:
                    p.goto(basis + pad.format(L=taal), wait_until='domcontentloaded')
                    p.wait_for_timeout(350)
                    verzameld[naam][taal] = p.evaluate(js)
                except Error as e:
                    fout(f'Taal {taal} {naam}', str(e)[:120])
    for naam, per_taal in verzameld.items():
        nl_set = set(per_taal.get('nl', []))
        for taal in ('en', 'fr', 'es', 'sw'):
            for zin in per_taal.get(taal, []):
                if zin in nl_set and zin not in vast and 'Snel keuren' not in zin:
                    fout(f'Taal {taal} {naam}', f'onvertaald: {zin[:70]}')
    print('Talen', len(schermen_lijst), 'schermen, 4 talen', flush=True)


def taalwissel(browser, basis):
    """Wisselen van taal geeft precies dezelfde tekst als een vers geladen scherm."""
    tekst = """()=>{const o=[],w=document.createTreeWalker(document.body,NodeFilter.SHOW_TEXT);
        for(let n;n=w.nextNode();){const e=n.parentElement;
          if(!e||e.closest('script,style,#johnbar,select')||!e.getClientRects().length)continue;
          const t=n.data.trim().replace(/\\s+/g,' ');if(t.length>1)o.push(t)}return o}"""
    for van, naar in [('fr', 'nl'), ('es', 'en'), ('nl', 'sw')]:
        for route in ['', 'startup/nairobi', 'help', 'build-nl', 'wash/nairobi']:
            beeld = []
            for eerst in (naar, van):
                plek = f'Taal {van}-{naar} {route or "start"}'
                with pagina(browser, basis, (390, eerst, 'light', False), [plek]) as p:
                    try:
                        p.add_init_script("localStorage.he_film_beurt='0'")
                        p.goto(f'{basis}/?lang={eerst}#{route}')
                        p.wait_for_timeout(900)
                        if eerst != naar:
                            p.locator('#lang-'+naar).evaluate('e=>e.click()')
                            p.wait_for_timeout(1200)
                        beeld.append(p.evaluate(tekst))
                        if re.search(r'\{\w+\}', ' '.join(beeld[-1])):
                            fout(plek, 'niet ingevulde plek in de tekst')
                    except Error as e:
                        fout(plek, str(e))
            if len(beeld) == 2 and sorted(beeld[0]) != sorted(beeld[1]):
                fout(plek, 'talen door elkaar: '+str([t for t in beeld[1] if t not in beeld[0]][:3]))
    print('Taalwissel 3 talen, 5 schermen', flush=True)


def wasfilm_proef(browser, basis):
    with pagina(browser, basis, (760, 'nl', 'light', False), ['Wasfilm 3D']) as p:
        try:
            p.goto(f'{basis}/3d.html?lang=nl#was', wait_until='domcontentloaded')
            p.wait_for_timeout(400)
            if not p.locator('#wf-btn').is_visible():
                fout('Wasfilm 3D', 'knop Bekijk de film niet zichtbaar op 3d.html#was')
            p.goto(f'{basis}/3d.html?wasfilm=1#was', wait_until='load')
            p.wait_for_function('() => window.__WASFILM3D !== undefined', timeout=15000)
            p.wait_for_timeout(400)
            for i in range(21):
                res = p.evaluate('(i) => { window.__WASFILM3D.set(i, 0.6); return {b: window.__WASFILM3D.box3Check(), z: window.__WASFILM3D.zichtCheck(i)}; }', i)
                if res.get('b'):
                    fout(f'Wasfilm zin {i+1}', 'botsing: ' + ', '.join(res['b']))
                if res.get('z'):
                    fout(f'Wasfilm zin {i+1}', 'zicht: ' + ', '.join(res['z']))
        except Error as e:
            fout('Wasfilm 3D', str(e)[:160])
    print('Wasfilm 21 zinnen zicht + Box3', flush=True)


def losse_paginas_proef(browser, basis):
    paginas = [
        'bedrijven/', 'experts/', 'ouderen/', 'meedoen/', 'workshops/',
        'geefdoor/', 'kraam/', 'scenarios/', 'ontwerp/', '3d.html'
    ]
    sm = (ROOT / 'sitemap.xml').read_text(encoding='utf-8')
    for pad in ('/experts/', '/scenarios/'):
        if pad not in sm:
            fout('Sitemap', f'{pad} ontbreekt in sitemap.xml')
    with pagina(browser, basis, (390, 'nl', 'light', False), ['Losse paginas']) as p:
        for pad in paginas:
            try:
                p.goto(f'{basis}/{pad}?lang=nl', wait_until='domcontentloaded')
                p.wait_for_timeout(350)
                info = p.evaluate("""() => {
                    const t = (document.title || '').trim();
                    const md = document.querySelector('meta[name="description"]');
                    const d = md ? (md.getAttribute('content') || '').trim() : '';
                    const blok = document.querySelector('.he-sd-blok');
                    const weg = document.querySelector('.he-sd-weg');
                    const knoppen = weg ? Array.from(weg.querySelectorAll('a')).map(a => ({
                        txt: a.textContent.trim(),
                        href: a.getAttribute('href') || '',
                        h: Math.round(a.getBoundingClientRect().height)
                    })) : [];
                    return {
                        t, d,
                        kern: blok ? blok.textContent.trim() : '',
                        knoppen,
                        overflow: document.documentElement.scrollWidth > window.innerWidth + 2
                    };
                }""")
                if not info['t'] or info['t'] == 'Hi Happy Electra':
                    fout(f'Pagina {pad}', f'ontbrekende of te algemene titel: {info["t"]}')
                if not info['d'] or len(info['d']) > 155 or 'start-up' not in info['d'].lower():
                    fout(f'Pagina {pad}', f'omschrijving ongeldig ({len(info["d"])} tekens): {info["d"]}')
                if 'Er is nog geen start-up gestart' not in info['kern'] or 'start-up' not in info['kern'].lower():
                    fout(f'Pagina {pad}', 'mist verplichte start-up kernzin')
                if len(info['knoppen']) < 2:
                    fout(f'Pagina {pad}', 'mist knop volgende stap en/of Start onderaan')
                elif any(k['h'] < 44 for k in info['knoppen']):
                    fout(f'Pagina {pad}', f'knop onderaan lager dan 44px: {info["knoppen"]}')
                if info['overflow']:
                    fout(f'Pagina {pad}', 'horizontale overflow op 390px')
            except Error as e:
                fout(f'Pagina {pad}', str(e)[:140])
    print('Losse paginas', len(paginas), 'met titel, omschrijving, kern en volgende stap', flush=True)


def eerste_film_stem(browser, basis):
    with pagina(browser, basis, (390,'nl','light',False), ['Eerste film stem']) as p:
        p.goto(f'{basis}/film/eerste-indruk.html?lang=nl', wait_until='domcontentloaded')
        res = p.evaluate("""async () => {
            const F = window.HE_EERSTE_FILM;
            if (!F || !Array.isArray(F.zinnen) || !F.zinnen.length) return ['geen HE_EERSTE_FILM'];
            const fouten = [];
            for (const taal of ['nl', 'en']) {
                const resp = await fetch('stem-nieuw-' + taal + '.mp3');
                if (!resp.ok) { fouten.push(taal + ' mp3 status ' + resp.status); continue; }
                const arr = await resp.arrayBuffer();
                const ac = new (window.OfflineAudioContext || window.webkitOfflineAudioContext)(1, 44100, 44100);
                const buf = await ac.decodeAudioData(arr);
                const ch = buf.getChannelData(0);
                for (let i = 0; i < F.zinnen.length; i++) {
                    const z = F.zinnen[i], c = z[taal];
                    if (!c || typeof c.o !== 'number' || !(c.d > 0)) {
                        fouten.push(taal + ' zin ' + z.nr + ' mist stem');
                        continue;
                    }
                    if (c.o + c.d > buf.duration + 0.05) fouten.push(taal + ' zin ' + z.nr + ' buiten mp3');
                    if (z.start + c.d > z.eind + 0.02) fouten.push(taal + ' zin ' + z.nr + ' langer dan vak');
                    if (z.eind > F.duur + 0.02) fouten.push(taal + ' zin ' + z.nr + ' na duur');
                    const s0 = Math.max(0, Math.floor(c.o * buf.sampleRate));
                    const s1 = Math.min(ch.length, Math.floor((c.o + c.d) * buf.sampleRate));
                    let sum = 0;
                    for (let k = s0; k < s1; k++) sum += ch[k] * ch[k];
                    const rms = Math.sqrt(sum / Math.max(1, s1 - s0));
                    if (rms < 0.005) fouten.push(taal + ' zin ' + z.nr + ' klinkt stil (' + rms.toFixed(4) + ')');
                    if (i > 0) {
                        const prev = F.zinnen[i - 1], pc = prev[taal];
                        if (pc && pc.d > 0) {
                            const stilte = z.start - (prev.start + pc.d);
                            if (stilte < -0.02) fouten.push(taal + ' overlap tussen zin ' + prev.nr + ' en ' + z.nr);
                            if (stilte > 1.001) fouten.push(taal + ' stilte ' + stilte.toFixed(2) + 's tussen zin ' + prev.nr + ' en ' + z.nr);
                        }
                    }
                }
            }
            return fouten;
        }""")
        for f in res:
            fout('Eerste film stem', f)


def main():
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument('--snel', action='store_true')
    parser.add_argument('--fotos', type=Path)
    parser.add_argument('--vergelijk-start', type=Path)
    args = parser.parse_args()
    start = time.monotonic()
    regel9()
    php()
    feedbacklimiet()
    r_stad = subprocess.run([sys.executable, str(ROOT/'tests/stad_lek_test.py')] + (['--snel'] if args.snel else []),
                            cwd=ROOT, capture_output=True, text=True, timeout=180)
    if r_stad.returncode:
        fout('stad_lek_test', (r_stad.stdout or r_stad.stderr).strip())
    lijst = re.search(r'Schrijf nooit: ([^.]+)', (ROOT/'AGENTS.md').read_text())[1]
    woorden = re.compile(r'\b(?:'+'|'.join(map(re.escape, lijst.split(', ')))+r')\b', re.I)
    gevallen = list(itertools.product([320, 390, 1300, 1460], TALEN, ['light','dark'], [False, True]))
    if args.snel:
        gevallen = [(320,'nl','light',False), (390,'en','dark',True), (1300,'es','dark',False),
                    (1460,'fr','light',False), (1460,'sw','dark',True)]
    with server() as basis, sync_playwright() as pw:
        browser = pw.chromium.launch(executable_path=shutil.which('chromium'),
            args=['--host-resolver-rules=MAP * ~NOTFOUND, EXCLUDE 127.0.0.1', '--disable-background-networking',
                  '--proxy-server=http://127.0.0.1:1', '--proxy-bypass-list=127.0.0.1'])
        losse_iconen(browser, basis)
        tablet(browser, basis, args.fotos)
        startkeuzes(browser, basis, woorden, args.fotos)
        if args.fotos and args.vergelijk_start:
            vergelijk_start(browser, basis, args.fotos, args.vergelijk_start)
        eerste_film_stem(browser, basis)
        # Eerste film start zonder extra tik, de maanfilm met een zin vooraf, en in Nederland nooit de straatfilm.
        for beurt, vooraf, bestand in [('0',False,'eerste-indruk'), ('1',True,'film/index'), ('2',False,'eerste-indruk')]:
            with pagina(browser, basis, (390,'nl','light',False), ['film'+beurt]) as p:
                try:
                    p.add_init_script(f"localStorage.wash_startregio='nl';localStorage.he_film_beurt='{beurt}'")
                    p.goto(f'{basis}/?lang=nl#film', wait_until='domcontentloaded')
                    p.locator('#film-start, #film-frame').first.wait_for()
                    if bool(p.locator('#film-start').count()) != vooraf:
                        fout('film'+beurt, 'uitleg vooraf klopt niet')
                    if vooraf:
                        if args.fotos:
                            p.screenshot(path=args.fotos/'film.png')
                        p.locator('#film-start').click()
                    if bestand not in p.locator('#film-frame').get_attribute('src'):
                        fout('film'+beurt, 'verkeerde film')
                except Error as e:
                    fout('film'+beurt, str(e))
        for adres, doel in [('earn','#earncity'), ('donate','#roledia'),
                            ('rules','#panelfocus #bp-spel'), ('contact','#hecontact .he-contact-card')]:
            with pagina(browser, basis, (390,'nl','light',False), [adres]) as p:
                try:
                    p.goto(f'{basis}/?lang=nl#{adres}', wait_until='domcontentloaded')
                    p.locator(doel).wait_for()
                except Error as e:
                    fout(adres, str(e))
        zoeken(browser, basis, args.snel)
        taalwissel(browser, basis)
        taalproef(browser, basis, args.snel)
        wasfilm_proef(browser, basis)
        losse_paginas_proef(browser, basis)
        prijsproef(browser, basis)
        try:
            aanmelden(browser, basis)
        except Error as e:
            fout('Aanmelden', str(e))
        for breed, hoog, taal in [(360,640,'nl'), (390,844,'en'), (412,915,'fr'), (360,640,'sw'), (390,844,'es')]:
            try:
                erftip(browser, basis, breed, hoog, taal)
            except Error as e:
                fout(f'Erf-tip {breed} {taal}', str(e))
        for (breed, hoog), (stad, taal), poging in itertools.product(
                [(360,640), (390,844), (390,915), (412,915), (430,932)],
                [('lagos','en'), ('dakar','fr')], range(1,4)):
            try:
                erftip(browser, basis, breed, hoog, taal, stad, poging)
            except Error as e:
                fout(f'Erf-tip {stad} {breed}×{hoog} {poging}', str(e))
        rondje(browser, basis, args.snel)
        handproef(browser, basis)
        if not args.snel:
            handproef(browser, basis, aan=True)
        knoppen3d(browser, basis, args.snel)
        ontwerpen(browser, basis, woorden, args.fotos, args.snel)
        for geval in gevallen:
            schermen(browser, basis, geval, woorden, args.fotos)
            if not args.snel and geval[-1] and geval[2]=='dark':
                print('Gemeten', *geval[:2], flush=True)
        for stad, foto in itertools.product(['kumasi','kitale'], [False,True]):
            plek = stad + (' met foto' if foto else ' zonder foto')
            with pagina(browser, basis, (390,'nl','light',True), [plek], taak=True) as p:
                try:
                    tips = json.dumps([dict(stad=stad, oordeel='past', code='TEST')])
                    p.add_init_script('localStorage.wash_erftips='+json.dumps(tips))
                    p.goto(f'{basis}/?lang=nl#i-am-data-collector/{stad}')
                    bezoek(p, stad, foto, woorden, plek)
                except Error as e:
                    fout(plek, str(e))
        browser.close()
    for melding, plekken in sorted(FOUTEN.items()):
        print(f'FOUT {plekken[0]} {melding} ({len(plekken)}×)')
    print('FOUT' if FOUTEN else 'GOED', len(gevallen)*9, 'schermen, 4 erfbezoeken,',
          round(time.monotonic()-start), 'seconden')
    return int(bool(FOUTEN))


if __name__ == '__main__':
    raise SystemExit(main())
