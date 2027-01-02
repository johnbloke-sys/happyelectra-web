#!/usr/bin/env python3
"""Vaste test tegen lekken van andere steden, landen, markten, talen en munten (opdracht 145).

Gebruik:
  python3 tests/stad_lek_test.py            # alle 8 steden + vaste antwoorden Ama, Kofi, Zuri, Esy
  python3 tests/stad_lek_test.py --snel     # één wisselende stad + alle bots (< 60 sec)
  python3 tests/stad_lek_test.py --stad nairobi
"""
import argparse
import datetime
import json
import re
import subprocess
import sys
import time
from pathlib import Path
from playwright.sync_api import sync_playwright

ROOT = Path(__file__).resolve().parent.parent

STEDEN = {
    "kumasi":  {"stad": ["Kumasi"], "land": ["Ghana"], "markt": ["Suame", "Adum"], "taal": ["Twi"], "munt": ["GH₵", "cedi"]},
    "kitale":  {"stad": ["Kitale"], "land": ["Kenia", "Kenya"], "markt": ["Kitale Municipal Market"], "taal": [], "munt": ["KSh"]},
    "conakry": {"stad": ["Conakry"], "land": ["Guinee", "Guinea", "Guinée"], "markt": ["Marché Madina", "Madina"], "taal": ["Susu", "Soussou"], "munt": ["GNF"]},
    "dakar":   {"stad": ["Dakar"], "land": ["Senegal", "Sénégal"], "markt": ["Marché Sandaga", "Sandaga", "Pikine"], "taal": ["Wolof"], "munt": ["FCFA"]},
    "lagos":   {"stad": ["Lagos"], "land": ["Nigeria"], "markt": ["Alaba", "Mushin"], "taal": [], "munt": ["₦", "naira"]},
    "nairobi": {"stad": ["Nairobi"], "land": ["Kenia", "Kenya"], "markt": ["Luthuli", "Industrial Area"], "taal": [], "munt": ["KSh"]},
    "kampala": {"stad": ["Kampala"], "land": ["Oeganda", "Uganda"], "markt": ["Nakasero", "Katwe", "Ndeeba"], "taal": ["Luganda"], "munt": ["USh"]},
    "kigali":  {"stad": ["Kigali"], "land": ["Rwanda"], "markt": ["Nyabugogo", "Gakinjiro"], "taal": ["Kinyarwanda"], "munt": ["RWF"]},
}

# Schermen waar alle 8 steden met opzet samen staan (of kaart / taalkeuzemenu)
UITZONDERING_SCHERMEN = {"kaart", "map", "steden", "waar"}


def verboden_patronen(stad_id):
    eigen = STEDEN[stad_id]
    eigen_woorden = set(w.lower() for cat in eigen.values() for w in cat)
    verboden = []
    for andere_id, info in STEDEN.items():
        if andere_id == stad_id:
            continue
        for cat, woorden in info.items():
            for w in woorden:
                if w.lower() in eigen_woorden:
                    continue
                # Woordgrens voor letters, exact voor symbolen zoals ₦ of GH₵
                if re.match(r"^[A-Za-zÀ-ÿ]", w):
                    pat = re.compile(r"\b" + re.escape(w) + r"\b", re.IGNORECASE)
                else:
                    pat = re.compile(re.escape(w))
                verboden.append((andere_id, cat, w, pat))
    return verboden


def check_tekst(tekst, stad_id):
    hits = []
    for andere_id, cat, w, pat in verboden_patronen(stad_id):
        m = pat.search(tekst)
        if m:
            start = max(0, m.start() - 35)
            end = min(len(tekst), m.end() + 35)
            snippet = tekst[start:end].replace("\n", " ")
            hits.append(f"{andere_id}/{cat} '{w}' in: ...{snippet}...")
    return hits


def check_bots():
    """Controleer vaste antwoorden van Ama, Kofi, Zuri en Esy op onbedoelde stad/land/munt-lekken."""
    php_code = r"""
    require_once 'wash/ak.php';
    require_once 'wash/zuri_tekst.php';
    require_once 'wash/esy_tekst.php';
    $uit = [];
    // Ama/Kofi vaste vragen (mogen bij vraag 'Welke steden?' wel alle 8 steden noemen)
    $vragen = [
      'Wat kost de wasmachine?', 'Hoeveel kost het huren?', 'Wat is Premium?', 'Kopen of huren?',
      'Wanneer begint het?', 'Hoe betaal ik?', 'Moet ik aanbetalen?', 'Zit onderhoud erin?',
      'Wat is Hi Happy Electra?', 'Hoe verdien ik?', 'Wat doet de Mama?', 'Wat is de ideale binnenplaats?',
      'Hoe werkt de wasmachine?', 'Wat is de Natte Kleding Pers?', 'Wat is de Solar Naai-Hub?',
      'Wat is de Alles-Beschermer?', 'Wat is de Alles-Koker?', 'Wat is de ZonTap?', 'Hoe snel word ik uitbetaald?'
    ];
    foreach (['nl', 'en', 'fr', 'es', 'sw'] as $L) {
      foreach ($vragen as $v) {
        $a = ak_vast_antwoord($v, $L);
        if ($a) $uit['ama_kofi:' . $L . ':' . $v] = $a;
      }
    }
    // Esy vaste teksten
    if (function_exists('esy_teksten')) {
      $et = esy_teksten();
      $uit['esy_tekst'] = json_encode($et, JSON_UNESCAPED_UNICODE);
    }
    // Zuri vaste teksten (algemene teksten; niet de stadsspecifieke taaltaken)
    if (function_exists('zuri_teksten')) {
      $zt = zuri_teksten();
      $uit['zuri_tekst'] = json_encode($zt, JSON_UNESCAPED_UNICODE);
    }
    echo json_encode($uit, JSON_UNESCAPED_UNICODE);
    """
    r = subprocess.run(["php", "-r", php_code], cwd=ROOT, capture_output=True, text=True, check=True)
    data = json.loads(r.stdout)
    fouten = []
    # Algemene vaste antwoorden mogen geen enkele specifieke stad/markt/munt noemen (tenzij alle 8 steden samen)
    alle_patronen = []
    for sid, info in STEDEN.items():
        for cat in ("stad", "markt", "munt"):
            for w in info[cat]:
                pat = re.compile(r"\b" + re.escape(w) + r"\b", re.IGNORECASE) if re.match(r"^[A-Za-zÀ-ÿ]", w) else re.compile(re.escape(w))
                alle_patronen.append((sid, cat, w, pat))
    for bron, tekst in data.items():
        if not tekst:
            continue
        # Als alle 8 steden samen genoemd worden (bv. lijst van 8 steden), is het opzettelijk
        steden_in_tekst = sum(1 for sid in STEDEN if re.search(r"\b" + re.escape(STEDEN[sid]["stad"][0]) + r"\b", tekst, re.I))
        if steden_in_tekst >= 6:
            continue
        for sid, cat, w, pat in alle_patronen:
            # Zuri taaltaken voor Dakar/Kigali mogen alleen op de eigen taalkaart; controleer algemene teksten
            m = pat.search(tekst)
            if m:
                start = max(0, m.start() - 30)
                end = min(len(tekst), m.end() + 30)
                fouten.append(f"Bot {bron} noemt {sid}/{cat} '{w}': ...{tekst[start:end]}...")
                break
    return fouten


def scan_steden(stad_lijst):
    fouten = []
    srv = subprocess.Popen(["python3", "-m", "http.server", "8145"], cwd=ROOT, stdout=subprocess.DEVNULL, stderr=subprocess.DEVNULL)
    time.sleep(0.8)
    try:
        with sync_playwright() as p:
            browser = p.chromium.launch()
            for stad_id in stad_lijst:
                ctx = browser.new_context(viewport={"width": 1280, "height": 900})
                page = ctx.new_page()
                page.route("**/*", lambda r: r.abort() if not r.request.url.startswith("http://127.0.0.1:8145") or "/wash/" in r.request.url else r.continue_())
                # Open startpagina en klik echte stadsknop in #cityseg
                page.goto("http://127.0.0.1:8145/index.html?lang=nl", wait_until="networkidle")
                page.evaluate(f"""() => {{
                    sessionStorage.setItem('he_stad_gekozen', '1');
                    const btn = document.querySelector('#cityseg button[data-city="{stad_id}"], #cityseg button[data-c="{stad_id}"]');
                    if (btn) btn.click();
                    else if (typeof setCity === 'function') setCity('{stad_id}');
                }}""")
                page.wait_for_timeout(150)

                # Test schermen op index.html via hash-routes
                for naam, h in [("start", ""), ("rondkijken", "#look-around"), ("taken", "#earn"), ("doneren", "#donate")]:
                    if h:
                        page.evaluate("h => { location.hash = h; }", h)
                        page.wait_for_timeout(200)
                    zichtbaar = page.evaluate("""() => {
                        const clone = document.body.cloneNode(true);
                        clone.querySelectorAll('select, option, script, style, [hidden], #cityseg, #earncity, #kaart, .kaart, #stad-menu, .steden-alle, .ecopts, #regio2step').forEach(e => e.remove());
                        return clone.innerText || '';
                    }""")
                    if sum(1 for s2 in STEDEN if re.search(r"\b" + re.escape(STEDEN[s2]["stad"][0]) + r"\b", zichtbaar, re.I)) >= 6:
                        continue
                    for hit in check_tekst(zichtbaar, stad_id):
                        fouten.append(f"[{stad_id}] index.html/{naam}: {hit}")
                        break

                # Losse pagina's
                for los in ["3d.html?lang=nl", "wasfilm.html?lang=nl", "privacy/index.html?lang=nl", "lifestyle/index.html?lang=nl", "runners/index.html?lang=nl"]:
                    page.goto(f"http://127.0.0.1:8145/{los}", wait_until="domcontentloaded")
                    page.wait_for_timeout(150)
                    txt = page.evaluate("""() => {
                        const clone = document.body.cloneNode(true);
                        clone.querySelectorAll('select, option, script, style, [hidden]').forEach(e => e.remove());
                        return clone.innerText || '';
                    }""")
                    if sum(1 for s2 in STEDEN if re.search(r"\b" + re.escape(STEDEN[s2]["stad"][0]) + r"\b", txt, re.I)) >= 6:
                        continue
                    for hit in check_tekst(txt, stad_id):
                        fouten.append(f"[{stad_id}] {los}: {hit}")
                        break
                ctx.close()
            browser.close()
    finally:
        srv.terminate()
    return fouten


def main():
    ap = argparse.ArgumentParser()
    ap.add_argument("--snel", action="store_true", help="Test 1 wisselende stad + bots (< 60s)")
    ap.add_argument("--stad", help="Test één specifieke stad")
    args = ap.parse_args()

    alle = list(STEDEN.keys())
    if args.stad:
        steden = [args.stad]
    elif args.snel:
        idx = datetime.date.today().toordinal() % len(alle)
        steden = [alle[idx]]
    else:
        steden = alle

    t0 = time.time()
    fouten = check_bots() + scan_steden(steden)
    dt = time.time() - t0
    if fouten:
        print(f"FOUTEN ({len(fouten)}) in {dt:.1f}s (steden: {', '.join(steden)}):")
        for f in fouten:
            print(" -", f)
        sys.exit(1)
    print(f"OK stad_lek_test.py: 0 lekken in {dt:.1f}s (steden: {', '.join(steden)} + bots Ama/Kofi/Zuri/Esy).")


if __name__ == "__main__":
    main()
